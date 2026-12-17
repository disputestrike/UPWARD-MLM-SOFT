<?php
declare(strict_types=1);

/*
 * Offers say one thing, and the bag charges exactly that (go-live audit 2026-11-12, offers package), against a real
 * MySQL: the welcome code's scope and its one-use rule on every payment path, packs beside single bottles, free
 * shipping measured on what is paid for the products, the Mix & save statement and labels, Smartship only where a
 * renewal can be charged, its 30-day interval, resume and cancel, and the bag's quantity control.
 * It sets up every country, delivery zone, setting and product it needs and puts them back afterwards, so it passes
 * after tests that switch delivery zones off.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=offers-integration-secret-at-least-32-characters');
putenv('PROMOTIONS_ENABLED=1');
putenv('SUBSCRIPTIONS_ENABLED=1');
/* the Smartship saving is the Admin > Pricing percent saved below (pricing.customer_smartship_discount_percent) */
putenv('SUBSCRIPTION_APPROVAL_REF=test-offers-approval');
putenv('SUBSCRIPTION_PRICING_APPROVAL_REF=test-offers-pricing');
putenv('PAYSTACK_SECRET_KEY=sk_test_offers_integration_0001');
putenv('PAYSTACK_PUBLIC_KEY=pk_test_offers_integration_0001');
foreach (['WELCOME_OFFER_CODE', 'MONEY_BACK_DAYS', 'TAX_STATE', 'TAX_RATE'] as $n) putenv($n);
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/drawer.php';
require_once __DIR__.'/../m/inc/mailer.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function of_check(string $name, bool $condition): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n"; if (!$condition) $failures++; }
function of_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function of_near(float $a, float $b): bool { return abs($a - $b) < 0.005; }
$root = dirname(__DIR__);
$src = static fn(string $p): string => (string)file_get_contents($root.'/'.$p);

/* ---------- fixtures: put back at the end ---------- */
$keepCountries = []; $r = $db->query("SELECT country_code,sales_rate,commission_rate,shipping_flat_local,free_shipping_threshold_local,vat_rate,enabled FROM m_countries WHERE country_code IN ('US','NG')");
while ($r && ($row = $r->fetch_assoc())) $keepCountries[$row['country_code']] = $row;
$keepZones = []; $r = $db->query("SELECT id FROM m_shipping_zones WHERE active=1"); while ($r && ($row = $r->fetch_row())) $keepZones[] = (int)$row[0];
$keepSettings = [];
foreach (['smartship.interval_days', 'payments.paystack_enabled', 'payments.paystack_currencies', 'pricing.customer_smartship_discount_percent'] as $k) {
    $q = $db->query("SELECT value_json FROM m_settings WHERE setting_key='".$db->real_escape_string($k)."'"); $v = $q ? $q->fetch_row() : null; $keepSettings[$k] = $v ? (string)$v[0] : null;
}
$keepOffers = []; $r = $db->query("SELECT id,active FROM m_offers"); while ($r && ($row = $r->fetch_assoc())) $keepOffers[(int)$row['id']] = (int)$row['active'];
$keepPromo = $db->query("SELECT value,active,first_order_only,kind FROM m_promos WHERE code='WELCOME15'")->fetch_assoc();

of_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=0,enabled=1 WHERE country_code='US'");
of_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,vat_rate=7.5,enabled=1 WHERE country_code='NG'");
of_sql($db, "UPDATE m_shipping_zones SET active=0");
of_sql($db, "DELETE FROM m_shipping_zones WHERE name LIKE 'OFFERS-TEST%'");
of_sql($db, "INSERT INTO m_shipping_zones (country_code,name,match_kind,match_values,rate_local,per_extra_unit_local,free_over_local,eta_text,sort_order,active) VALUES ('US','OFFERS-TEST rest','rest','',11.50,0,100,'',900,1),('NG','OFFERS-TEST rest NG','rest','',6500,0,150000,'',900,1)");
of_sql($db, "UPDATE m_offers SET active=0 WHERE type<>'routine'");
of_sql($db, "UPDATE m_offers SET active=1 WHERE type='routine'");
of_sql($db, "UPDATE m_promos SET value=15,active=1,first_order_only=1,kind='percent' WHERE code='WELCOME15'");
foreach (['payments.paystack_enabled' => true, 'payments.paystack_currencies' => ['NGN'], 'pricing.customer_smartship_discount_percent' => 10] as $k => $v) setting_save($db, $k, $v, 'offers-test', 'offers integration fixture');
of_sql($db, "DELETE FROM m_settings WHERE setting_key='smartship.interval_days'");
settings_all(true); countries_all(false, true); shipping_zones_for('US', true); routine_tiers(true);

$ids = [900801, 900802, 900803, 900804, 900805, 900811, 900812, 900813];
$idList = implode(',', $ids);
/* the legacy catalogue table is not migration-owned: make it here when this file runs first on a fresh database */
of_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) of_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
of_sql($db, "DELETE FROM m_pack_items WHERE pack_product_id IN ({$idList})");
of_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$idList})");
of_sql($db, "DELETE FROM eshop_products WHERE product_id IN ({$idList})");
of_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (900801,'Offers Bottle A',30,25,25,25,500,'','Test bottle','capsules','1','OFT-900801',0,0,0),
  (900802,'Offers Bottle B',30,25,25,25,500,'','Test bottle','capsules','1','OFT-900802',0,0,0),
  (900803,'Offers Bottle C',30,25,25,25,500,'','Test bottle','capsules','1','OFT-900803',0,0,0),
  (900804,'Offers Bottle D',35.78,25,25,25,500,'','Test bottle','capsules','1','OFT-900804',0,0,0),
  (900805,'Offers Fifteen',30,25,25,25,500,'','Test bottle with the 15-serving label','capsules','1','UPW-GLUCOSEMAX-60',0,0,0),
  (900811,'Offers Pack Two',57,50,50,50,0,'','Test pack','capsules','1','OFT-900811',1,50,1),
  (900812,'Offers Pack Four',102,100,100,100,0,'','Test pack','capsules','1','OFT-900812',1,100,1),
  (900813,'Offers Pack Cheap',50,50,50,50,0,'','Test pack','capsules','1','OFT-900813',1,50,1)");
of_sql($db, "INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES (900811,900801,1),(900811,900802,1),(900812,900801,2),(900812,900802,1),(900812,900803,1),(900813,900801,1),(900813,900802,1)");
foreach ($ids as $pid) {
    $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();
    $digest = catalog_product_digest($row); $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
    $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'offers:test',NOW())");
    $st->bind_param('idddis', $pid, $price, $points, $bv, $qty, $digest); $st->execute();
}
catalog_publications(true);
foreach ([900811, 900812, 900813] as $pid) pack_items($pid, true);
of_sql($db, "DELETE FROM m_orders WHERE ref LIKE 'OFT-TEST-%'");
$bag = static function (array $cart, string $code = '', array $subs = [], string $country = 'US'): array {
    $_SESSION = ['m_country' => $country, 'mcart' => $cart];
    if ($code !== '') $_SESSION['mcode'] = $code;
    if ($subs) $_SESSION['msub'] = $subs;
    return cart_compute();
};
$line = static function (array $t, int $pid): array { foreach ($t['items'] as $it) if ((int)$it['product_id'] === $pid) return $it; return []; };

/* ---------- #21: a pack beside single bottles ---------- */
$t = $bag([900812 => 1, 900804 => 1]);
$loose = $bag([900801 => 2, 900802 => 1, 900803 => 1, 900804 => 1]);
of_check('the 4 bottles in a pack count toward Mix & save: a single bottle beside it takes 15% (35.78 -> 30.41)', of_near((float)$t['qty_savings'], 5.37) && (int)$t['mix_units'] === 5 && (int)$t['mix_loose_units'] === 1);
of_check('pack + bottle costs what the same five bottles cost loose in one bag', of_near((float)$t['products_total'], (float)$loose['products_total']) && of_near((float)$t['products_total'], 132.41));
of_check('the pack keeps its own price and its volume: 102.00 and 100 PV, not cut by the saving on the bottle beside it', of_near((float)$line($t, 900812)['net_line_sales'], 102.00) && of_near((float)$line($t, 900812)['line_bv'], 100.0) && of_near((float)$line($t, 900804)['net_line_sales'], 30.41));
$t = $bag([900811 => 1, 900803 => 1]);
$loose3 = $bag([900801 => 1, 900802 => 1, 900803 => 1]);
of_check('a 2-bottle pack and one bottle reach the 3-bottle tier, and the pack takes it too: 81.00, what the same three bottles cost loose', of_near((float)$t['products_total'], 81.00) && of_near((float)$t['products_total'], (float)$loose3['products_total']) && of_near((float)$t['qty_savings'], 6.00));
of_check('the pack line then costs 54.00 and keeps its 50 PV: Mix & save does not cut the points of a pack', of_near((float)$line($t, 900811)['net_line_sales'], 54.00) && of_near((float)$line($t, 900811)['line_bv'], 50.0));
$t = $bag([900812 => 1]);
of_check('a pack alone takes no saving', of_near((float)$t['qty_savings'], 0.0) && of_near((float)$t['total'] - (float)$t['shipping'], 102.00));
$p4 = product(900812); $p2 = product(900811); $pc = product(900813);
of_check('what a pack\'s bottles cost loose is the bag\'s own figure: 102.00 for four, 57.00 for two', of_near(pack_loose_price($p4), 102.00) && of_near(pack_loose_price($p2), 57.00));
of_check('a pack costs what its bottles cost, whatever price is typed on it: the pack typed at 50.00 sells at 57.00, and none claims a saving', of_near((float)price_unit($pc, 'retail', country_get('US'))['local'], 57.00) && of_near(pack_saving($p4), 0.0) && of_near(pack_saving($p2), 0.0) && of_near(pack_saving($pc), 0.0));
of_check('for a Brand Partner the pack is its bottles at the member price (2 x 25.00), and its points are the pack PV set on it', of_near((float)price_unit($p2, 'member_placed', country_get('US'))['usd'], 50.00) && of_near((float)price_unit($p2, 'retail', country_get('US'))['bv'], 50.0) && of_near((float)price_unit($p2, 'member_placed', country_get('US'))['bv'], 50.0));
/* a price change goes live when the product is published again (its publication record must match the row) */
$reprice = static function (float $price) use ($db): void {
    of_sql($db, 'UPDATE eshop_products SET price='.number_format($price, 2, '.', '').' WHERE product_id=900801');
    $row = $db->query('SELECT * FROM eshop_products WHERE product_id=900801')->fetch_assoc(); $digest = catalog_product_digest($row);
    $st = $db->prepare('UPDATE m_catalog_publications SET approved_price=?,product_sha256=? WHERE product_id=900801'); $st->bind_param('ds', $price, $digest); $st->execute();
    catalog_publications(true); pack_items(900811, true); pack_items(900812, true); pack_items(900813, true);
};
$reprice(39.99);
of_check('when a bottle goes to 39.99 the packs holding it follow by themselves: 66.49 for two (37.99 + 28.50), though 57.00 is still typed on the pack', of_near((float)price_unit(product(900811), 'retail', country_get('US'))['local'], 66.49) && of_near(pack_loose_price(product(900811)), 66.49) && of_near((float)$db->query('SELECT price FROM eshop_products WHERE product_id=900811')->fetch_row()[0], 57.00));
$tUp = $bag([900811 => 1]); $looseUp = $bag([900801 => 1, 900802 => 1]);
of_check('and the bag charges that price: the pack alone costs what its two bottles cost loose', of_near((float)$tUp['products_total'], 66.49) && of_near((float)$tUp['products_total'], (float)$looseUp['products_total']));
$reprice(30.00);
ob_start(); pcard($p4); pcard($pc); $cardsHtml = (string)ob_get_clean();
of_check('a pack card strikes through no price: a pack costs what its bottles cost', strpos($cardsHtml, '<s>$120.00</s>') === false && strpos($cardsHtml, '<s>$60.00</s>') === false && strpos($cardsHtml, '<s>$57.00</s>') === false);
$t = $bag([900812 => 1, 900804 => 1]); $nudge = routine_nudge($t);
$t2 = $bag([900811 => 1, 900803 => 1]); $nudge2 = routine_nudge($t2);
of_check('with a pack in the bag the nudge says the saving is on the single bottles, never "everything"', strpos($nudge, 'the single bottles in your bag') !== false && strpos($nudge2, 'save 15% on the single bottles in your bag') !== false && stripos($nudge.$nudge2, 'everything') === false);
$t = $bag([900801 => 1]);
of_check('one bottle: the nudge names the next tier in plain words', routine_nudge($t) === 'Add 1 more bottle and save 5% on every bottle in your bag.');
of_check('the bag and the drawer both print that one nudge, and neither says "everything in your bag"', strpos($src('m/cart.php'), 'routine_nudge($t)') !== false && strpos($src('m/inc/drawer.php'), 'routine_nudge($t)') !== false && stripos($src('m/cart.php').$src('m/inc/drawer.php'), 'everything in your bag') === false);
of_check('the home page shows no Smartship price on a pack and claims "Bundle + save" only when the pack is cheaper', strpos($src('m/index.php'), '!product_is_pack($row) && smartship_eligible($row)') !== false && strpos($src('m/index.php'), "\$duoSaves ? 'Bundle + save' : 'Packs'") !== false && strpos($src('m/product.php'), 'pack_loose_price($p, $shopCountry)') !== false);

/* ---------- #26: the welcome code ---------- */
of_check('the welcome offer is one phrase built from the code\'s own percent', welcome_offer_line() === '15% off your first order');
of_sql($db, "UPDATE m_promos SET value=20 WHERE code='WELCOME15'");
of_check('a changed percent changes the phrase', welcome_offer_line() === '20% off your first order');
of_sql($db, "UPDATE m_promos SET value=15 WHERE code='WELCOME15'");
/* the welcome emails print it from m/inc/email_tpl_leads.php since the welcome series (feat/emails group 2) */
$said = ''; foreach (['m/inc/header.php', 'm/inc/footer.php', 'm/lead.php', 'm/blog.php', 'm/inc/email_tpl_leads.php'] as $f) if (strpos($src($f), 'welcome_offer_line(') === false) $said .= $f.' ';
of_check('the pill, the sign-up box, the exit box, the sign-up reply, the blog and the emails all print that phrase', $said === '');
$firstBottle = '';
foreach (array_merge(glob($root.'/m/*.php') ?: [], glob($root.'/m/inc/*.php') ?: []) as $f) { $body = (string)file_get_contents($f); if (preg_match('/off your first bottle|on your first bottle|to your first bottle/i', $body)) $firstBottle .= basename($f).' '; }
of_check('no page says "first bottle" for the welcome offer or the guarantee any more', $firstBottle === '');
$t = $bag([900801 => 2, 900802 => 1, 900803 => 1], 'WELCOME15');
of_check('four single bottles with the code: 15% Mix & save, then 15% off what is left (120.00 -> 102.00 -> 86.70)', of_near((float)$t['qty_savings'], 18.00) && of_near((float)$t['discount'], 15.30) && of_near((float)$t['products_total'], 86.70));
$t = $bag([900812 => 1], 'WELCOME15');
of_check('the code takes nothing off a pack, and the bag says why', of_near((float)$t['discount'], 0.0) && of_near((float)$t['products_total'], 102.00) && strpos((string)$t['code_note'], 'does not apply to packs') !== false);
$t = $bag([900812 => 1, 900801 => 2], 'WELCOME15');
of_check('pack + two bottles with the code: 15% off the bottles only, after their Mix & save (60.00 -> 51.00 -> 43.35); the pack stays 102.00', of_near((float)$t['qty_savings'], 9.00) && of_near((float)$t['discount'], 7.65) && of_near((float)$t['products_total'], 145.35) && of_near((float)$line($t, 900812)['net_line_sales'], 102.00) && of_near((float)$line($t, 900812)['line_bv'], 100.0) && of_near((float)$line($t, 900801)['net_line_sales'], 43.35));

/* ---------- #88: one use per customer, by email (any case) and by account, on every payment path ---------- */
$promo = promo_lookup('WELCOME15');
of_sql($db, "INSERT INTO m_orders (ref,email,name,user_id,status,payment_status,total,amount_captured,sales_rate,currency,paid_at,created_at,price_channel) VALUES ('OFT-TEST-1','Offers-Buyer@Example.test','Offers Buyer','OFT-USER-1','paid','captured',30,30,1,'USD',NOW(),NOW(),'retail')");
of_check('a new email with no account may use it', !promo_first_order_blocked($promo, 'offers-new@example.test', ''));
of_check('an email that has bought is refused whatever its letter case', promo_first_order_blocked($promo, 'offers-buyer@example.test', '') && promo_first_order_blocked($promo, 'OFFERS-BUYER@EXAMPLE.TEST', ''));
of_check('an account that has bought is refused under a different email', promo_first_order_blocked($promo, 'offers-other@example.test', 'OFT-USER-1'));
$_SESSION = ['m_country' => 'US', 'mcart' => [900801 => 1], 'mcode' => 'WELCOME15'];
of_check('a payment path asking with a new email keeps the code', promo_first_order_refusal('offers-new@example.test') === '' && ($_SESSION['mcode'] ?? '') === 'WELCOME15');
$why = promo_first_order_refusal('Offers-Buyer@example.test');
of_check('a payment path asking with an email that has bought gets the plain reason, and the code leaves the bag', strpos($why, 'is for a first order with us') !== false && !isset($_SESSION['mcode']) && of_near((float)cart_compute()['discount'], 0.0));
$paypal = $src('m/paypal.php');
of_check('PayPal asks before it prices the order, as checkout does for every other way to pay', ($a = strpos($paypal, 'promo_first_order_refusal($email)')) !== false && $a < strpos($paypal, '$totals = checkout_quote(') && strpos($src('m/checkout.php'), 'promo_first_order_blocked(') !== false);
$_SESSION = ['m_country' => 'US', 'mcart' => [900801 => 1], 'mcode' => 'WELCOME15', 'm_lead_email' => 'offers-buyer@example.test'];
$t = cart_compute();
of_check('the bag itself gives nothing to an email it knows has bought, and says so', of_near((float)$t['discount'], 0.0) && strpos((string)$t['code_note'], 'first order') !== false);

/* ---------- #88 over HTTP: the real PayPal endpoint, against the stand-in for PayPal ----------
   A web server with PayPal keys; its calls to PayPal go to tests/fixtures/checkout_gateway_stub.php, which logs what
   PayPal was asked for. A new email pays with the code; an email that has bought is refused before anything is priced,
   the code leaves the bag, and the next press is asked for the full price. */
function of_http(string $method, string $url, array $fields, array &$jar): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 90, CURLOPT_HTTPHEADER => ['Expect:']]);
    if ($jar) curl_setopt($ch, CURLOPT_COOKIE, implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar)));
    if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields)); }
    $raw = (string)curl_exec($ch); $size = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    foreach (preg_split('/\r?\n/', substr($raw, 0, $size)) as $h) if (preg_match('/^Set-Cookie:\s*([^=;\s]+)=([^;]*)/i', $h, $m)) { if ($m[2] === '' || $m[2] === 'deleted') unset($jar[$m[1]]); else $jar[$m[1]] = $m[2]; }
    return ['status' => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'body' => (string)substr($raw, $size)];
}
function of_field(string $html, string $name): string { return preg_match('/<input[^>]*\sname="'.preg_quote($name, '/').'"[^>]*?\svalue="([^"]*)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : ''; }
$stubDir = sys_get_temp_dir().'/offers-stub-'.getmypid(); @mkdir($stubDir, 0700, true);
$stubCreates = static function () use ($stubDir): array {
    $out = [];
    foreach ((array)@file($stubDir.'/calls.log', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { $e = json_decode((string)$l, true); if (is_array($e) && ($e['provider'] ?? '') === 'paypal' && ($e['call'] ?? '') === 'create') $out[] = (string)$e['amount']; }
    return $out;
};
$port = random_int(20100, 20900);
$serverEnv = array_merge(getenv(), ['PHP_CLI_SERVER_WORKERS' => '4', 'CHECKOUT_STUB_DIR' => $stubDir, 'CHECKOUT_ENABLED' => '1', 'PRICING_APPROVAL_REF' => 'test-offers-pricing', 'FULFILLMENT_APPROVAL_REF' => 'test-offers-fulfilment',
    'PAYPAL_CLIENT_ID' => 'test-client-id', 'PAYPAL_SECRET' => 'test-client-secret', 'PAYPAL_WEBHOOK_ID' => 'WH-TEST', 'PAYPAL_MERCHANT_ID' => 'MERCHANT-TEST', 'PAYPAL_ENV' => 'sandbox']);
$server = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-d', 'auto_prepend_file='.__DIR__.'/fixtures/checkout_gateway_stub.php', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)], [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', '/dev/null', 'a']], $serverPipes, null, $serverEnv);
$serverUp = false;
for ($i = 0; $i < 60 && !$serverUp; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $serverUp = true; } else usleep(100000); }
$web = 'http://127.0.0.1:'.$port;
/* one shopper: a bottle and the welcome code in the bag, the checkout page priced for Texas, then the PayPal button */
$shopper = static function (string $email) use ($web): array {
    $jar = [];
    of_http('GET', $web.'/m/add.php?id=900801', [], $jar);
    of_http('GET', $web.'/m/add.php?code=WELCOME15', [], $jar);
    $csrf = of_field(of_http('GET', $web.'/m/checkout.php', [], $jar)['body'], 'csrf');
    $quote = static function () use ($web, $csrf, &$jar): array {
        $html = of_http('POST', $web.'/m/checkout.php', ['csrf' => $csrf, 'act' => 'country', 'country' => 'US', 'state' => 'TX', 'zip' => '75038', 'city' => 'Irving'], $jar)['body'];
        return ['token' => of_field($html, 'checkout_token'), 'total' => of_field($html, 'shown_total'), 'shipping' => of_field($html, 'shown_shipping')];
    };
    $press = static function (array $page) use ($web, $csrf, $email, &$jar): array {
        $r = of_http('POST', $web.'/m/paypal.php?action=create', ['csrf' => $csrf, 'checkout_token' => $page['token'], 'country' => 'US', 'email' => $email, 'fname' => 'Offers', 'lname' => 'Shopper', 'address' => '1 Test Way', 'city' => 'Irving', 'state' => 'TX', 'zip' => '75038', 'phone' => '2145550100', 'shown_total' => $page['total'], 'shown_shipping' => $page['shipping']], $jar);
        return ['status' => $r['status'], 'json' => (array)json_decode($r['body'], true)];
    };
    return [$quote, $press];
};
[$newQuote, $newPress] = $shopper('offers-paypal-new@example.test');
$newPage = $newQuote(); $newPaid = $newPress($newPage);
of_check('PayPal, a new email: the page shows 37.00 (30.00 less 15%, plus 11.50 delivery) and PayPal is asked for exactly that', $serverUp && $newPage['total'] === '37.00' && $newPaid['status'] === 200 && (string)($newPaid['json']['id'] ?? '') !== '' && $stubCreates() === ['37.00']);
[$oldQuote, $oldPress] = $shopper('OFFERS-BUYER@example.test');
$oldPage = $oldQuote(); $oldRefused = $oldPress($oldPage);
of_check('PayPal, an email that has bought: the press is refused with the plain reason and PayPal is asked for nothing', $oldPage['total'] === '37.00' && $oldRefused['status'] === 409 && !empty($oldRefused['json']['total_changed']) && strpos((string)($oldRefused['json']['error'] ?? ''), 'Code WELCOME15 is for a first order with us. It has been removed') !== false && $stubCreates() === ['37.00']);
$oldPage2 = $oldQuote(); $oldPaid = $oldPress($oldPage2);
of_check('the code has left that bag: the page now shows 41.50 and the next press asks PayPal for 41.50', $oldPage2['total'] === '41.50' && $oldPaid['status'] === 200 && $stubCreates() === ['37.00', '41.50']);
/* #87 #23 #149 on the real product page: a 15-serving bottle, seen from the United States and from Nigeria */
$usJar = []; $usProduct = of_http('GET', $web.'/m/product.php?id=900805&shop_country=US', [], $usJar)['body'];
$ngJar = []; $ngProduct = of_http('GET', $web.'/m/product.php?id=900805&shop_country=NG', [], $ngJar)['body'];
of_check('a US visitor is offered no Smartship on the product page: no option, no price, no "Start my Smartship", and the button adds to the bag', strpos($usProduct, 'id="buyForm"') !== false && stripos($usProduct, 'Smartship') === false && strpos($usProduct, 'name="sub" value="1"') === false && preg_match('~id="addBtn"[^>]*>Add to bag<~', $usProduct) === 1);
of_check('the 15-serving bottle is a 15-day supply on the ladder and is never "tried for 30 days" on one bottle', preg_match('~<b>1 bottle</b><span class="days">15 days</span>~', $usProduct) === 1 && preg_match('~<b>2 bottles</b><span class="days">30 days</span>~', $usProduct) === 1 && strpos($usProduct, 'Try Offers Fifteen for 30 days') === false && strpos($usProduct, 'The bottle holds 15 servings, so 30 days takes 2 bottles.') !== false && stripos($usProduct, 'before it runs out') === false);
/* the customer Smartship saving applies in the United States only (owner, 14 December 2026): Nigeria is offered Smartship
   with no saving named */
/* where the Reward Plan runs (Nigeria), Smartship comes every 28 days (owner, 2026-12-17; plan_smartship.php) */
of_check('a Nigerian visitor is offered Smartship every 28 days, with no saving named, and it is still the pre-selected option (owner decision, #149)', strpos($ngProduct, 'name="sub" value="1" checked') !== false && strpos($ngProduct, '<b>Smartship</b>') !== false && strpos($ngProduct, 'Delivered every 28 days') !== false && strpos($ngProduct, 'Subscribe &amp; save') === false && strpos($ngProduct, 'Renews every 28 days until you cancel. Cancel online any time.') !== false && strpos($ngProduct, 'data-sub="Start my Smartship"') !== false);
of_check('for the 15-serving bottle Smartship starts at 2 bottles per delivery, selected by default, and the page says so in plain words', strpos($ngProduct, 'data-subqty="2"') !== false && strpos($ngProduct, 'name="qty" value="2" checked') !== false && strpos($ngProduct, 'name="qty" value="1" checked') === false
    && strpos($ngProduct, 'This bottle holds 15 servings, so Smartship sends 2 bottles per delivery to last the 28 days.') !== false && strpos($ngProduct, 'Smartship sends 2 bottles every 28 days, so you do not run out.') !== false && stripos($ngProduct, 'before it runs out') === false);
if (is_resource($server)) { proc_terminate($server); proc_close($server); }
foreach ((array)glob($stubDir.'/*') as $f) @unlink((string)$f);
@rmdir($stubDir);
of_sql($db, "DELETE FROM m_inventory_reservations WHERE product_id IN ({$idList})");
of_sql($db, "DELETE FROM m_payment_intents WHERE customer_snapshot LIKE '%offers-paypal-new@example.test%' OR customer_snapshot LIKE '%offers-buyer@example.test%'");
if (function_exists('stock_movement_log_tx')) @$db->query("DELETE FROM m_stock_movements WHERE product_id IN ({$idList})");

/* ---------- #100: free shipping is measured on what is paid for the products ---------- */
$t = $bag([900804 => 2, 900801 => 1]); $bar = free_shipping_progress($t);
of_check('a 101.56 subtotal that is 91.40 after Mix & save pays delivery, and the bar says 8.60 to go', of_near((float)$t['subtotal'], 101.56) && of_near((float)$t['products_total'], 91.40) && of_near((float)$t['shipping'], 11.50) && $bar && !$bar['free'] && of_near((float)$bar['short'], 8.60));
$t = $bag([900801 => 2, 900802 => 1, 900803 => 1]); $bar = free_shipping_progress($t);
of_check('four bottles at 102.00 after Mix & save ship free, and the bar says so', of_near((float)$t['products_total'], 102.00) && of_near((float)$t['shipping'], 0.0) && $bar && $bar['free']);
$t = $bag([900801 => 2, 900802 => 1, 900803 => 1], 'WELCOME15'); $bar = free_shipping_progress($t);
of_check('the same four bottles at 86.70 after the code pay delivery: a code no longer ships an order under the line free', of_near((float)$t['products_total'], 86.70) && of_near((float)$t['shipping'], 11.50) && of_near((float)$t['total'], 98.20) && $bar && !$bar['free'] && of_near((float)$bar['short'], 13.30));
$html = cart_drawer_html();
of_check('the drawer prints the same figures: 13.30 from free shipping and the 11.50 delivery', strpos($html, '<b>$13.30</b> from free shipping') !== false && strpos($html, '$11.50') !== false && strpos($html, '$98.20') !== false);
$_SESSION = ['m_country' => 'US'];
of_check('free shipping is one line on every page', free_shipping_line() === 'Free shipping on orders of $100.00 or more');
$over = ''; foreach (['m/inc/header.php', 'm/index.php', 'm/product.php', 'm/cart.php', 'm/inc/drawer.php'] as $f) if (stripos($src($f), 'Free shipping over') !== false) $over .= $f.' ';
of_check('no page still says "Free shipping over"', $over === '');
of_check('the Shipping policy and the FAQ say what the amount is measured on', strpos(content_free_shipping_line(), 'US orders of $100.00 or more') !== false && strpos(content_free_shipping_line(), 'counted after savings and codes') !== false);

/* ---------- #27 #137 #143 #148: one statement of the tiers, one name for each saving ---------- */
of_check('the Mix & save statement names every tier, from the tier settings', routine_statement() === 'Mix & save: any 2 bottles save 5%, 3 save 10%, 4 or more save 15%' && routine_line() === routine_statement().'. Applied in your bag.');
of_check('the strip prints that statement, not a shortened one', strpos($src('m/inc/header.php'), 'routine_statement()') !== false && strpos($src('m/inc/header.php'), "'Mix any '") === false);
$_SESSION = ['m_country' => 'US', 'mcart' => [900801 => 1, 900802 => 1]];
$html = cart_drawer_html();
of_check('the drawer calls the saving Mix & save', strpos($html, '<span>Mix &amp; save</span>') !== false && strpos($html, '<span>Savings</span>') === false);
of_check('the bag, checkout and the order email use the same two names', strpos($src('m/cart.php'), '<span>Mix &amp; save</span>') !== false && strpos($src('m/cart.php'), 'Smartship saving (') !== false && strpos($src('m/checkout.php'), '<span>Mix &amp; save</span>') !== false && strpos($src('m/checkout.php'), '<span>Smartship saving</span>') !== false
    && strpos($src('m/checkout.php'), 'Subscribe &amp; Save') === false && strpos($src('m/inc/orders.php'), "'label'=>'Mix & save'") !== false && strpos($src('m/inc/orders.php'), "'label'=>'Smartship saving'") !== false);
of_check('the product page no longer labels a rung "Most chosen"', strpos($src('m/product.php'), 'Most chosen') === false);
$builtin = content_builtin_pages();
$promoPage = content_render((string)$builtin['promotions']['body_html']);
of_check('the Promotions policy states the welcome offer, the tiers and the pack rule in the site\'s own words', strpos($promoPage, 'The welcome code gives 15% off your first order') !== false && strpos($promoPage, 'Mix &amp; save: any 2 bottles save 5%, 3 save 10%, 4 or more save 15%') !== false && strpos($promoPage, 'It does not apply to packs') !== false && strpos($promoPage, 'The bottles inside a pack count toward the number of bottles') !== false && strpos($promoPage, 'every 30 days') !== false && strpos($promoPage, '{{') === false);
of_check('the Returns policy keeps the guarantee from delivery and promises the reply time the rest of the site does', strpos((string)$builtin['returns']['body_html'], 'within {{money_back_days}} days of delivery') !== false && strpos((string)$builtin['returns']['body_html'], 'We reply within one business day') !== false);
$stored = $db->query("SELECT body_html,updated_by FROM m_content_pages WHERE slug='promotions'")->fetch_assoc();
of_check('the migration brought the stored Promotions page to that text', $stored && trim((string)$stored['body_html']) === trim((string)$builtin['promotions']['body_html']));

/* ---------- #22: one guarantee ---------- */
$guar = ''; foreach (['m/story.php', 'm/smartship.php'] as $f) if (stripos($src($f), 'first bottle') !== false || stripos($src($f), 'no questions asked') !== false) $guar .= $f.' ';
of_check('the Story and Smartship pages state the guarantee as the policy does: every product, from delivery', $guar === '' && strpos($src('m/story.php'), "on every product, counted from delivery") !== false && strpos($src('m/smartship.php'), "on every product, counted from delivery") !== false);

/* ---------- #4 #87: Smartship every 30 days, and only where a renewal can be charged ---------- */
of_check('Smartship renews every 30 days when no other number is set', smartship_interval_days() === 30);
of_check('every page prints the interval from that one number', strpos($src('m/product.php'), "Smartship, delivered every <?= \$__every ?> days") !== false && strpos($src('m/product.php'), 'every 30 days') === false && strpos($src('m/smartship.php'), 'every 30 days') === false && strpos($src('m/subscription.php'), '28-day') === false);
$us = country_get('US'); $ng = country_get('NG');
of_check('Smartship is offered in Nigeria (saved card by Paystack) and not in the United States (PayPal has no renewal route)', smartship_offered($ng) && !smartship_offered($us));
putenv('SUBSCRIPTIONS_ENABLED=0');
of_check('switched off, it is offered nowhere', !smartship_offered($ng));
putenv('SUBSCRIPTIONS_ENABLED=1');
$t = $bag([900801 => 1], '', [900801 => 1], 'US');
$note = smartship_bag_note();
of_check('a hand-made Smartship line in a US bag is priced one-time and the bag says so in plain words', of_near((float)$t['savings'], 0.0) && (int)$t['is_subscription'] === 0 && (int)$line($t, 900801)['sub'] === 0 && empty($_SESSION['msub']) && strpos($note, 'Smartship is not available in United States yet.') !== false && strpos($note, 'Offers Bottle A is in your bag as a one-time purchase.') !== false);
$t = $bag([900801 => 1], '', [900801 => 1], 'NG');
of_check('the same line in a Nigerian bag is a Smartship line at the Smartship price, which is the retail price there (no customer Smartship saving in Nigeria)', (int)$t['is_subscription'] === 1 && (int)$line($t, 900801)['sub'] === 1 && of_near((float)$t['savings'], 0.0) && ($line($t, 900801)['price_channel'] ?? '') === 'customer_smartship');
$actor = ['owner_kind' => 'customer', 'user_id' => 'OFT-USER-2', 'email' => 'offers-ss@example.test', 'email_verified' => true, 'name' => 'Offers Smartship'];
of_sql($db, "DELETE FROM m_subscriptions WHERE email='offers-ss@example.test'");
$refused = smartship_create($db, $actor, [['product_id' => 900801, 'qty' => 1]], 'bank_transfer', date('Y-m-d', strtotime('+30 days')), ['name' => 'Offers Smartship', 'country_code' => 'US']);
of_check('the account page cannot start a Smartship for the United States, and says why', empty($refused['ok']) && strpos((string)$refused['message'], 'Smartship is not available in United States yet.') !== false && (int)$db->query("SELECT COUNT(*) FROM m_subscriptions WHERE email='offers-ss@example.test'")->fetch_row()[0] === 0);
$created = smartship_create($db, $actor, [['product_id' => 900801, 'qty' => 1]], 'bank_transfer', date('Y-m-d', strtotime('+30 days')), ['name' => 'Offers Smartship', 'country_code' => 'NG']);
$sid = (int)($created['id'] ?? 0);
of_check('it can start one for Nigeria, on the 28-day interval', !empty($created['ok']) && $sid > 0 && (int)$db->query("SELECT interval_days FROM m_subscriptions WHERE id={$sid}")->fetch_row()[0] === 28);
$surfaces = ''; foreach (['m/product.php', 'm/index.php', 'm/add.php', 'm/inc/offers.php', 'm/smartship.php', 'm/account.php', 'm/login.php', 'm/inc/quiz_engine.php', 'm/subscription.php', 'm/inc/mailer.php'] as $f) if (strpos($src($f), 'smartship_offered(') === false) $surfaces .= $f.' ';
of_check('every page and server path that shows or starts Smartship asks the one helper', $surfaces === '' && strpos($src('m/inc/smartship.php'), 'function smartship_offered(') !== false);

/* ---------- #87: no email about an unpaid-by-card renewal says a charge was tried ---------- */
of_sql($db, "DELETE FROM m_email_queue WHERE to_email IN ('offers-retry-bank@example.test','offers-retry-card@example.test')");
smartship_queue_retry_email(['id' => 990001, 'email' => 'offers-retry-bank@example.test', 'name' => 'Bank', 'payment_method' => 'bank_transfer', 'currency' => 'USD'], date('Y-m-d', strtotime('+2 days')).' 00:00:00');
smartship_queue_retry_email(['id' => 990002, 'email' => 'offers-retry-card@example.test', 'name' => 'Card', 'payment_method' => 'paystack', 'currency' => 'NGN'], date('Y-m-d', strtotime('+2 days')).' 00:00:00');
$bankMail = (string)($db->query("SELECT CONCAT(subject,' ',html) FROM m_email_queue WHERE to_email='offers-retry-bank@example.test' ORDER BY id DESC LIMIT 1")->fetch_row()[0] ?? '');
$cardMail = (string)($db->query("SELECT CONCAT(subject,' ',html) FROM m_email_queue WHERE to_email='offers-retry-card@example.test' ORDER BY id DESC LIMIT 1")->fetch_row()[0] ?? '');
of_check('a renewal that is not paid by a saved card: the email says nothing was charged, never that a charge was tried', $bankMail !== '' && stripos($bankMail, 'Nothing was charged') !== false && stripos($bankMail, 'tried to charge') === false && stripos($bankMail, 'payment did not go through') === false);
of_check('a saved-card renewal keeps its own email', $cardMail !== '' && stripos($cardMail, 'tried to charge') !== false);

/* ---------- #23: a bottle with fewer servings than the interval ---------- */
of_check('a 15-serving bottle starts Smartship at 2 bottles per delivery; a 30-serving bottle at 1', smartship_default_qty(['product_name' => 'GlucoseMax', 'sku' => 'UPW-GLUCOSEMAX-60']) === 2 && smartship_default_qty(['product_name' => 'CellifeIQ', 'sku' => 'UPW-CELLIFEIQ-60']) === 2 && smartship_default_qty(['product_name' => 'CardioFlow', 'sku' => 'UPW-CARDIOFLOW-60']) === 1);
of_check('the product page selects that many when Smartship is chosen and says so; it no longer promises "the next one before it runs out" for every bottle', strpos($src('m/product.php'), 'data-subqty="<?= (int)$__subQty ?>"') !== false && strpos($src('m/product.php'), 'so Smartship sends <?= (int)$__subQty ?> bottles per delivery to last the <?= $__every ?> days.') !== false && strpos($src('m/product.php'), 'servings; Smartship sends the next one before it runs out.') === false);

/* ---------- #30: resume keeps the date the customer chose ---------- */
/* Nigeria charges Tuesday to Saturday: a Sunday or Monday becomes the Saturday before (plan_smartship_day()) */
$satBefore = static function (string $day): string { $n = (int)date('N', strtotime($day)); return $n === 7 ? date('Y-m-d', strtotime($day.' -1 day')) : ($n === 1 ? date('Y-m-d', strtotime($day.' -2 days')) : $day); };
$chosen = date('Y-m-d', strtotime('+45 days')); while (in_array((int)date('N', strtotime($chosen)), [7, 1], true)) $chosen = date('Y-m-d', strtotime($chosen.' +1 day'));
smartship_change_date($db, $sid, $actor, $chosen); smartship_pause($db, $sid, $actor, 'test pause');
$resumed = smartship_resume($db, $sid, $actor);
$after = $db->query("SELECT status,next_run_at FROM m_subscriptions WHERE id={$sid}")->fetch_assoc();
of_check('resume keeps a chosen date that is still ahead, and says the date', !empty($resumed['ok']) && $after['status'] === 'active' && substr((string)$after['next_run_at'], 0, 10) === $chosen && strpos((string)$resumed['message'], date('M j, Y', strtotime($chosen))) !== false);
of_sql($db, "UPDATE m_subscriptions SET status='paused',next_run_at=DATE_SUB(CURDATE(), INTERVAL 5 DAY),next_ship=DATE_SUB(CURDATE(), INTERVAL 5 DAY),created_at=DATE_SUB(NOW(), INTERVAL 80 DAY) WHERE id={$sid}");
of_sql($db, "DELETE FROM m_smartship_runs WHERE subscription_id={$sid}");
of_sql($db, "INSERT INTO m_smartship_runs (subscription_id,run_date,run_key,attempt_no,outcome) VALUES ({$sid},DATE_SUB(CURDATE(), INTERVAL 10 DAY),'{$sid}:oft-recent',1,'success')");
$sub = $db->query("SELECT * FROM m_subscriptions WHERE id={$sid}")->fetch_assoc();
of_check('a passed date: the next renewal is 28 days after the last paid one (18 days from today, or the Saturday before), not tomorrow', smartship_resume_date($db, $sub) === $satBefore(date('Y-m-d', strtotime('+18 days'))), smartship_resume_date($db, $sub));
of_sql($db, "UPDATE m_smartship_runs SET run_date=DATE_SUB(CURDATE(), INTERVAL 40 DAY) WHERE subscription_id={$sid}");
of_check('a last paid renewal more than 28 days back: tomorrow', smartship_resume_date($db, $sub) === date('Y-m-d', strtotime('+1 day')));
of_sql($db, "DELETE FROM m_smartship_runs WHERE subscription_id={$sid}");
of_sql($db, "UPDATE m_subscriptions SET created_at=DATE_SUB(NOW(), INTERVAL 3 DAY) WHERE id={$sid}");
$sub = $db->query("SELECT * FROM m_subscriptions WHERE id={$sid}")->fetch_assoc();
of_check('no paid renewal yet: 28 days from the start of the Smartship (or the Saturday before)', smartship_resume_date($db, $sub) === $satBefore(date('Y-m-d', strtotime('+25 days'))), smartship_resume_date($db, $sub));

/* ---------- #102: cancelling asks for no reason ---------- */
$cancel = smartship_cancel($db, $sid, $actor, '');
$row = $db->query("SELECT status,cancel_reason FROM m_subscriptions WHERE id={$sid}")->fetch_assoc();
of_check('a Smartship is cancelled with no reason given', !empty($cancel['ok']) && smartship_clean_status((string)$row['status']) === 'cancelled');
of_check('the cancel form has no reason box', strpos($src('m/subscription.php'), 'name="reason"') === false && (string)$row['cancel_reason'] === 'Canceled by owner');

/* ---------- the migration: 28 becomes 30, next dates stay, an edited policy is left alone ---------- */
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}
$migration = require __DIR__.'/../database/migrations/20261119_046_offers_say_one_thing.php';
$keepPage = $db->query("SELECT body_html,current_version,updated_by FROM m_content_pages WHERE slug='returns'")->fetch_assoc();
of_sql($db, "INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('smartship.interval_days','28','offers-test') ON DUPLICATE KEY UPDATE value_json='28'");
of_sql($db, "UPDATE m_subscriptions SET status='active',interval_days=28,next_run_at='2027-01-07 00:00:00',next_ship='2027-01-07' WHERE id={$sid}");
of_sql($db, "UPDATE m_content_pages SET body_html='<p>An operator wrote this.</p>' WHERE slug='returns'");
($migration['up'])($db); ($migration['up'])($db);
settings_all(true);
$row = $db->query("SELECT interval_days,next_run_at FROM m_subscriptions WHERE id={$sid}")->fetch_assoc();
of_check('the migration moves the setting and existing Smartships from 28 to 30 days', (int)setting('smartship.interval_days', 0) === 30 && (int)$row['interval_days'] === 30);
of_check('and leaves the next date each customer was given', (string)$row['next_run_at'] === '2027-01-07 00:00:00');
of_check('a policy page an operator has edited is left alone', (string)$db->query("SELECT body_html FROM m_content_pages WHERE slug='returns'")->fetch_row()[0] === '<p>An operator wrote this.</p>');
$st = $db->prepare("UPDATE m_content_pages SET body_html=?,current_version=?,updated_by=? WHERE slug='returns'");
$kb = (string)$keepPage['body_html']; $kv = (int)$keepPage['current_version']; $ku = (string)$keepPage['updated_by']; $st->bind_param('sis', $kb, $kv, $ku); $st->execute();

/* ---------- #75 #132 #72: the bag's quantity control, tap sizes, nothing over the drawer ---------- */
$_SESSION = ['m_country' => 'US', 'mcart' => [900801 => 2, 900812 => 1]];
$html = cart_drawer_html();
of_check('the drawer has one-fewer and one-more controls for a bottle, with the session token', preg_match('~href="/m/add\.php\?set=900801&amp;qty=1&amp;t=[A-Za-z0-9_-]+" aria-label="One fewer Offers Bottle A"~', $html) === 1 && preg_match('~href="/m/add\.php\?set=900801&amp;qty=3&amp;t=[A-Za-z0-9_-]+" aria-label="One more Offers Bottle A"~', $html) === 1 && strpos($html, 'Qty 2') !== false);
of_check('a pack has no quantity control (one pack per person)', strpos($html, 'set=900812') === false);
of_check('the bag page uses the same control and a 44px Remove', strpos($src('m/cart.php'), 'bag_qty_control($it') !== false && strpos($src('m/cart.php'), 'min-width:44px;min-height:44px') !== false);
$runner = sys_get_temp_dir().'/offers_add_'.getmypid().'.php';
file_put_contents($runner, '<?php $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = "/m/add.php"; $_SERVER["REMOTE_ADDR"] = "198.51.100.11"; $_SERVER["HTTP_HOST"] = "upward.test"; require dirname((string)getenv("OF_SCRIPT"))."/inc/auth.php"; $_SESSION["m_country"] = "US"; $_SESSION["mcart"] = json_decode((string)getenv("OF_CART"), true) ?: []; $_GET = json_decode((string)getenv("OF_GET"), true) ?: []; if (!empty($_GET["t"])) $_GET["t"] = csrf_token(); ob_start(); register_shutdown_function(function () { $out = (string)ob_get_clean(); echo "CART=".json_encode($_SESSION["mcart"] ?? null)."\nDROPPED=".json_encode($_SESSION["msub_dropped"] ?? null)."\nMSUB=".json_encode($_SESSION["msub"] ?? null)."\n".$out; }); require (string)getenv("OF_SCRIPT");');
function of_add(array $cart, array $get): string { global $runner; putenv('OF_SCRIPT='.dirname(__DIR__).'/m/add.php'); putenv('OF_CART='.json_encode($cart)); putenv('OF_GET='.json_encode($get)); $out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($runner).' 2>&1', $out); return implode("\n", $out); }
function of_cart(string $out): array { return preg_match('/^CART=(.*)$/m', $out, $m) ? (array)json_decode($m[1], true) : []; }
$c = of_cart(of_add([900801 => 2, 900812 => 1], ['set' => 900801, 'qty' => 5, 't' => 1, 'ajax' => 1]));
of_check('add.php?set= changes the quantity of a line in the bag', (int)($c[900801] ?? 0) === 5);
$c = of_cart(of_add([900801 => 2], ['set' => 900801, 'qty' => 99, 't' => 1, 'ajax' => 1])); $c0 = of_cart(of_add([900801 => 2], ['set' => 900801, 'qty' => 0, 't' => 1, 'ajax' => 1]));
of_check('the server keeps it between 1 and 20', (int)($c[900801] ?? 0) === 20 && (int)($c0[900801] ?? 0) === 1);
$c = of_cart(of_add([900801 => 2], ['set' => 900801, 'qty' => 5, 'ajax' => 1]));
of_check('without the session token nothing changes', (int)($c[900801] ?? 0) === 2);
$c = of_cart(of_add([900801 => 2, 900812 => 1], ['set' => 900812, 'qty' => 3, 't' => 1, 'ajax' => 1])); $cn = of_cart(of_add([900801 => 2], ['set' => 900802, 'qty' => 3, 't' => 1, 'ajax' => 1]));
of_check('a pack stays at one, and a product that is not in the bag is not added', (int)($c[900812] ?? 0) === 1 && !isset($cn[900802]));
$out = of_add([], ['id' => 900801, 'qty' => 1, 'sub' => '1', 't' => 1, 'ajax' => 1]);
of_check('a hand-made Smartship add from the United States is added one-time, with the plain message in the drawer', (int)(of_cart($out)[900801] ?? 0) === 1 && preg_match('/^MSUB=(null|\[\])$/m', $out) === 1 && strpos($out, 'Smartship is not available in United States yet.') !== false);
@unlink($runner);
$footer = $src('m/inc/footer.php');
of_check('the drawer sits above the bottom menu bar, the chat button and the cookie notice', strpos($footer, '.bag-drawer:not(#_){z-index:400}') !== false && strpos($footer, 'z-index:300') !== false);
of_check('quantity buttons and Remove are 44px to tap', strpos($footer, 'width:44px;height:44px') !== false && strpos($footer, '.bag-rm:not(#_){display:inline-flex;align-items:center;justify-content:flex-end;min-width:44px;min-height:44px}') !== false);

/* ---------- #20: the offer pill opens the sign-up box ---------- */
of_check('the pill\'s click handler un-hides the box AND adds the class that makes it visible', preg_match('~#joinPill,\.js-join[^\n]*m\.hidden=false;[^\n]*m\.classList\.add\(\'in\'\)~', $footer) === 1);
of_check('without scripts the pill lands on the footer sign-up form, which exists', strpos($src('m/inc/header.php'), 'href="#footLead" id="joinPill"') !== false && strpos($footer, 'id="footLead"') !== false);

/* ---------- put everything back ---------- */
$_SESSION = [];
of_sql($db, "DELETE FROM m_subscription_items WHERE subscription_id IN (SELECT id FROM m_subscriptions WHERE email='offers-ss@example.test')");
of_sql($db, "DELETE FROM m_smartship_audit WHERE subscription_id IN (SELECT id FROM m_subscriptions WHERE email='offers-ss@example.test')");
of_sql($db, "DELETE FROM m_subscriptions WHERE email='offers-ss@example.test'");
of_sql($db, "DELETE FROM m_email_queue WHERE to_email IN ('offers-retry-bank@example.test','offers-retry-card@example.test','offers-ss@example.test')");
of_sql($db, "DELETE FROM m_orders WHERE ref LIKE 'OFT-TEST-%'");
of_sql($db, "DELETE FROM m_pack_items WHERE pack_product_id IN ({$idList})");
of_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$idList})");
of_sql($db, "DELETE FROM eshop_products WHERE product_id IN ({$idList})");
of_sql($db, "DELETE FROM m_shipping_zones WHERE name LIKE 'OFFERS-TEST%'");
if ($keepZones) of_sql($db, 'UPDATE m_shipping_zones SET active=1 WHERE id IN ('.implode(',', $keepZones).')');
foreach ($keepCountries as $code => $c) of_sql($db, "UPDATE m_countries SET sales_rate=".(float)$c['sales_rate'].",commission_rate=".(float)$c['commission_rate'].",shipping_flat_local=".(float)$c['shipping_flat_local'].",free_shipping_threshold_local=".(float)$c['free_shipping_threshold_local'].",vat_rate=".(float)$c['vat_rate'].",enabled=".(int)$c['enabled']." WHERE country_code='".$db->real_escape_string($code)."'");
foreach ($keepOffers as $id => $active) of_sql($db, "UPDATE m_offers SET active={$active} WHERE id={$id}");
if ($keepPromo) of_sql($db, "UPDATE m_promos SET value=".(int)$keepPromo['value'].",active=".(int)$keepPromo['active'].",first_order_only=".(int)$keepPromo['first_order_only'].",kind='".$db->real_escape_string((string)$keepPromo['kind'])."' WHERE code='WELCOME15'");
foreach ($keepSettings as $k => $json) {
    $key = $db->real_escape_string($k);
    if ($json === null) of_sql($db, "DELETE FROM m_settings WHERE setting_key='{$key}'");
    else of_sql($db, "INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('{$key}','".$db->real_escape_string($json)."','offers-test') ON DUPLICATE KEY UPDATE value_json=VALUES(value_json)");
}

echo $failures === 0 ? "\nOFFERS PASS\n" : "\nOFFERS FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
