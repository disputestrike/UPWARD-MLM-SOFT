<?php
declare(strict_types=1);

/*
 * The customer Smartship saving applies in the United States only (owner, 14 December 2026: "the 10% off Smart Ship is on
 * the US side only, on the US website, and only applicable to the US business. Nigerian side don't see that."), against a
 * real MySQL. The countries are the setting pricing.customer_smartship_countries (['US'] while never saved, edited in
 * Admin > Pricing). This test holds one rule everywhere: the price a page shows, the price the bag and checkout charge and
 * the renewal price agree, country by country; the Smartship release gate and the Brand Partner Smartship price do not
 * move; a Nigerian page or email names no saving and a US one names 10%; the list is saved with an operator and a reason.
 * It sets up every country, setting, zone and product it needs and puts them back when it ends.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if ((string)getenv('APP_SECRET') === '') putenv('APP_SECRET=us-smartship-test-secret-at-least-32-bytes');
putenv('SUBSCRIPTIONS_ENABLED=1');
putenv('SUBSCRIPTION_APPROVAL_REF=test-us-smartship-approval');
putenv('SUBSCRIPTION_PRICING_APPROVAL_REF=test-us-smartship-pricing');
putenv('COMMISSIONS_ENABLED=0');
/* Nigeria renews by a card saved with Paystack; the United States by PayPal saved payments (smartship_renewal_method()).
   Nothing here calls Paystack or PayPal. */
putenv('PAYSTACK_SECRET_KEY=sk_test_us_smartship_0001');
putenv('PAYSTACK_PUBLIC_KEY=pk_test_us_smartship_0001');
putenv('PAYPAL_CLIENT_ID=test-us-smartship-client');
putenv('PAYPAL_SECRET=test-us-smartship-secret');
putenv('PAYPAL_WEBHOOK_ID=WH-US-SMARTSHIP');
putenv('PAYPAL_MERCHANT_ID=MERCHANT-US-SMARTSHIP');
putenv('PAYPAL_ENV=sandbox');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/smartship.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/content.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0; $passes = 0;
function us_check(string $name, bool $condition, string $detail = ''): void { global $failures, $passes; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".($condition || $detail === '' ? '' : ' ['.$detail.']')."\n"; if ($condition) $passes++; else $failures++; }
function us_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function us_scalar(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException($db->error.' :: '.$sql); $row = $r->fetch_row(); return $row[0] ?? null; }
function us_reload(): void { settings_all(true); countries_all(false, true); }
if (!function_exists('migration_table_exists')) {   /* bin/migrate.php's helper, for running migration 097 here */
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}

/* ---------- fixtures, every one put back at the end ---------- */
const USSM_BOTTLE = 930601;
$keys = ['pricing.customer_smartship_discount_percent', 'pricing.customer_smartship_countries', 'pricing.smartship_discount_percent', 'pricing.online_discount_percent',
    'pricing.retail_member_price_allowed', 'payments.paypal_vault_verified', 'payments.paystack_enabled', 'payments.paystack_currencies', 'smartship.interval_days'];
$keepSettings = [];
foreach ($keys as $key) { $v = $db->query("SELECT value_json FROM m_settings WHERE setting_key='".$db->real_escape_string($key)."'"); $row = $v ? $v->fetch_row() : null; $keepSettings[$key] = $row ? (string)$row[0] : null; }
$keepCountries = []; $r = $db->query("SELECT * FROM m_countries WHERE country_code IN ('US','NG','XU')");
while ($r && ($row = $r->fetch_assoc())) $keepCountries[(string)$row['country_code']] = $row;
$keepZones = []; $r = $db->query('SELECT id,active FROM m_shipping_zones'); while ($r && ($row = $r->fetch_assoc())) $keepZones[(int)$row['id']] = (int)$row['active'];
$runner = sys_get_temp_dir().'/us_smartship_page_'.getmypid().'.php';
$cleanup = static function () use ($db): void {
    $subs = "SELECT id FROM (SELECT id FROM m_subscriptions WHERE email LIKE 'ussm-%@example.test') s";
    foreach (["DELETE FROM m_subscription_items WHERE subscription_id IN ({$subs})", "DELETE FROM m_smartship_audit WHERE subscription_id IN ({$subs})",
              "DELETE FROM m_subscriptions WHERE email LIKE 'ussm-%@example.test'", "DELETE FROM m_email_queue WHERE to_email LIKE 'ussm-%@example.test'",
              "DELETE FROM m_payment_authorizations WHERE email LIKE 'ussm-%@example.test'", "DELETE FROM m_settings_audit WHERE changed_by='ussm-test'",
              'DELETE FROM m_catalog_publications WHERE product_id='.USSM_BOTTLE, 'DELETE FROM eshop_products WHERE product_id='.USSM_BOTTLE] as $sql) @$db->query($sql);
};
register_shutdown_function(static function () use ($db, $keepSettings, $keepCountries, $keepZones, $cleanup, $runner): void {
    $cleanup();
    foreach ($keepSettings as $key => $json) {
        $k = $db->real_escape_string($key);
        if ($json === null) $db->query("DELETE FROM m_settings WHERE setting_key='{$k}'");
        else $db->query("INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('{$k}','".$db->real_escape_string($json)."','ussm-test') ON DUPLICATE KEY UPDATE value_json=VALUES(value_json)");
    }
    foreach ($keepCountries as $code => $row) {
        $sets = [];
        foreach (['sales_rate', 'commission_rate', 'shipping_flat_local', 'free_shipping_threshold_local', 'vat_rate', 'enabled', 'brand_partner_program'] as $col) $sets[] = $col."='".$db->real_escape_string((string)$row[$col])."'";
        $db->query('UPDATE m_countries SET '.implode(',', $sets)." WHERE country_code='".$db->real_escape_string($code)."'");
    }
    if (!isset($keepCountries['XU'])) $db->query("DELETE FROM m_countries WHERE country_code='XU'");
    foreach ($keepZones as $zoneId => $active) $db->query('UPDATE m_shipping_zones SET active='.(int)$active.' WHERE id='.(int)$zoneId);
    if (function_exists('catalog_publications')) catalog_publications(true);
    @unlink($runner);
});
$cleanup();

us_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=7.5,enabled=1,brand_partner_program=1 WHERE country_code='NG'");
us_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,enabled=1,brand_partner_program=0 WHERE country_code='US'");
/* a disabled country, to prove the list refuses it */
us_sql($db, "INSERT INTO m_countries (country_code,name,currency,currency_symbol,sales_rate,commission_rate,payout_minimum_local,shipping_flat_local,free_shipping_threshold_local,vat_rate,enabled,brand_partner_program,sort_order)
  VALUES ('XU','Ussmland','XUS','X',2,2,0,0,0,0,0,0,999) ON DUPLICATE KEY UPDATE enabled=0");
/* PayPal takes payments only while checkout is open, and checkout opens only with delivery prices: every zone on */
us_sql($db, 'UPDATE m_shipping_zones SET active=1');
us_sql($db, "DELETE FROM m_settings WHERE setting_key IN ('pricing.customer_smartship_countries','smartship.interval_days')");
foreach (['pricing.customer_smartship_discount_percent' => 10, 'pricing.retail_member_price_allowed' => false, 'pricing.smartship_discount_percent' => 10, 'pricing.online_discount_percent' => 5,
    'payments.paystack_enabled' => true, 'payments.paystack_currencies' => ['NGN'],
    'payments.paypal_vault_verified' => ['at' => gmdate('c'), 'env' => 'sandbox', 'client' => substr(hash('sha256', 'test-us-smartship-client'), 0, 16)]] as $key => $value) setting_save($db, $key, $value, 'ussm-test', 'us smartship fixture');
us_reload();

us_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(190) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(24) NOT NULL DEFAULT '0')");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) us_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
/* the $30 retail / $25 member bottle of tests/pricing_integration_test.php, on a real 30-serving label (CardioFlow) */
us_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (".USSM_BOTTLE.",'USSM Bottle',30.00,25.00,25,25,200,'','A daily bottle.','Heart & Circulation','1','UPW-CARDIOFLOW-60',0,0,0)");
$row = $db->query('SELECT * FROM eshop_products WHERE product_id='.USSM_BOTTLE)->fetch_assoc();
$stmt = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'ussm-test',NOW())");
$pid = USSM_BOTTLE; $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty']; $digest = catalog_product_digest($row);
$stmt->bind_param('idddis', $pid, $price, $points, $bv, $qty, $digest); $stmt->execute();
if (function_exists('catalog_publications')) catalog_publications(true);

$us = country_get('US'); $ng = country_get('NG'); $bottle = product(USSM_BOTTLE);
us_check('fixture: the bottle is on sale, Smartship is switched on and offered in Nigeria (Paystack) and the United States (PayPal saved payments)',
    $us && $ng && $bottle && subscriptions_enabled() && smartship_offered($ng) && smartship_offered($us),
    'PayPal: '.(payment_paypal_unavailable_reason() ?: 'ready').', vault: '.paypal_vault_check_state());
if (!$us || !$ng || !$bottle) { echo "\n{$failures} US SMARTSHIP FAILURE(S)\n"; exit(1); }

/* ---------- 1. the price: 10% saved, the list never saved (= the United States only) ---------- */
$u = static fn(string $channel, array $country): array => price_unit($bottle, $channel, $country);
us_check('the list is the United States while it was never saved', setting('pricing.customer_smartship_countries', null) === null && pricing_customer_smartship_countries() === ['US']);
us_check('US customer Smartship is $27.00 ($30 less 10%)', abs($u('customer_smartship', $us)['usd'] - 27.0) < 0.001 && abs($u('customer_smartship', $us)['local'] - 27.0) < 0.001, json_encode($u('customer_smartship', $us)));
us_check('Nigeria customer Smartship is the Nigerian retail price, NGN 45,000 (no saving there), still on the customer_smartship channel',
    abs($u('customer_smartship', $ng)['local'] - 45000.0) < 0.001 && abs($u('retail', $ng)['local'] - 45000.0) < 0.001 && $u('customer_smartship', $ng)['channel'] === 'customer_smartship', json_encode($u('customer_smartship', $ng)));
us_check('Nigeria Brand Partner Smartship stops at the $30 lowest bottle price, NGN 45,000, whatever percent is saved (Reward Plan, m/inc/plan_shop.php)', abs($u('member_smartship', $ng)['local'] - 45000.0) < 0.001 && abs($u('member_online', $ng)['local'] - 45000.0) < 0.001);
us_check('one function decides: the saving applies in the United States and not in Nigeria', customer_smartship_saving_applies($us) && !customer_smartship_saving_applies($ng)
    && pricing_channel_percent('customer_smartship', $us) === 10.0 && pricing_channel_percent('customer_smartship', $ng) === 0.0 && pricing_channel_percent('member_smartship', $ng) === 10.0);
us_check('the saving shown follows the same rule: 10 for the United States, none for Nigeria', smartship_display_percent($us) === 10.0 && smartship_display_percent($ng) === null && subscription_discount_rate($ng) === 0.0 && abs(subscription_discount_rate($us) - 0.1) < 0.0001);

/* ---------- 2. the gate never depends on the visitor's country ---------- */
$_SESSION = ['m_country' => 'NG'];
us_check('a Nigerian visitor: the Smartship gate stays on, Smartship is still offered in Nigeria, and no saving is shown to them',
    country_current()['country_code'] === 'NG' && subscriptions_enabled() && subscription_discount_percent() === 10.0 && smartship_offered($ng) && smartship_offered() && smartship_display_percent() === null);
/* the bag and checkout (cart_compute(), the visitor's country) charge what the page shows */
$_SESSION['mcart'] = [USSM_BOTTLE => 1]; $_SESSION['msub'] = [USSM_BOTTLE => 1];
$ngBag = cart_compute();
us_check('a Nigerian bag with a Smartship line: still a Smartship line, at NGN 45,000, with no Smartship saving', (int)$ngBag['is_subscription'] === 1 && (int)($ngBag['items'][0]['sub'] ?? 0) === 1
    && abs((float)$ngBag['items'][0]['line'] - 45000.0) < 0.001 && abs((float)$ngBag['savings']) < 0.001 && ($ngBag['items'][0]['price_channel'] ?? '') === 'customer_smartship', json_encode([$ngBag['items'][0] ?? null, $ngBag['savings'] ?? null]));
$_SESSION = ['m_country' => 'US', 'mcart' => [USSM_BOTTLE => 1], 'msub' => [USSM_BOTTLE => 1]];
$usBag = cart_compute();
us_check('a US bag with the same line: $30.00 less a $3.00 Smartship saving', (int)$usBag['is_subscription'] === 1 && abs((float)$usBag['items'][0]['line'] - 30.0) < 0.001 && abs((float)$usBag['savings'] - 3.0) < 0.001
    && abs(smartship_bag_amount($usBag) - 27.0) < 0.001, json_encode([$usBag['items'][0] ?? null, $usBag['savings'] ?? null]));
$_SESSION = [];

/* ---------- 3. renewals price in the Smartship's own country ---------- */
$sub = static fn(string $kind, string $cc, string $who): array => ['id' => 0, 'owner_kind' => $kind, 'person_ref' => $kind === 'partner' ? 'UPP-USSM-'.$cc : '', 'user_id' => 'USSM-'.$who,
    'email' => 'ussm-'.strtolower($who).'@example.test', 'name' => 'USSM '.$who, 'country_code' => $cc, 'currency' => $cc === 'NG' ? 'NGN' : 'USD', 'product_id' => USSM_BOTTLE, 'qty' => 1,
    'interval_days' => 30, 'payment_method' => $cc === 'NG' ? 'paystack' : 'paypal', 'next_run_at' => date('Y-m-d', strtotime('+30 days')).' 00:00:00', 'price' => 0, 'source_order_ref' => ''];
$ngCustomer = smartship_build_totals($db, $sub('customer', 'NG', 'NGCUST'));
$ngPartner = smartship_build_totals($db, $sub('partner', 'NG', 'NGPART'));
$usCustomer = smartship_build_totals($db, $sub('customer', 'US', 'USCUST'));
us_check('a Nigerian customer renewal prices at retail: NGN 45,000 on customer_smartship', $ngCustomer['price_channel'] === 'customer_smartship' && abs((float)$ngCustomer['items'][0]['price'] - 45000.0) < 0.001, json_encode($ngCustomer['items'][0] ?? null));
us_check('a Nigerian Brand Partner renewal prices at the member Smartship price: NGN 45,000', $ngPartner['price_channel'] === 'member_smartship' && abs((float)$ngPartner['items'][0]['price'] - 45000.0) < 0.001, json_encode($ngPartner['items'][0] ?? null));
us_check('a US customer renewal prices at the discounted price: $27.00', $usCustomer['price_channel'] === 'customer_smartship' && abs((float)$usCustomer['items'][0]['price'] - 27.0) < 0.001, json_encode($usCustomer['items'][0] ?? null));
/* a renewal is worked out again each time (smartship_build_totals()); a price that moved since the last delivery is named
   in the reminder before the charge: a Nigerian customer Smartship stored at the old discounted delivery total is told */
$noticeOrder = smartship_email_order($db, $sub('customer', 'NG', 'NGCUST'));
$notice = smartship_notice_message($sub('customer', 'NG', 'NGCUST'), date('Y-m-d', strtotime('+7 days')), $noticeOrder, 'Card ending 4081', 40500.0 + (float)$ngCustomer['shipping'] + round(40500 * 0.075, 2), smartship_notice_links(1));
$noticeHtml = implode('', array_map(static fn($b) => is_string($b) ? $b : json_encode($b), $notice['blocks']));
us_check('the reminder before a renewal names the change from the old discounted total to the retail total', strpos($noticeHtml, 'Your price for this delivery changes from') !== false
    && strpos($noticeHtml, esc(money_in((float)$ngCustomer['total'], 'NGN'))) !== false, substr(strip_tags($noticeHtml), 0, 400));

/* ---------- 4. emails: the saving only where it applies, in the reader's or the Smartship's country ---------- */
$ngLine = email_smartship_line('NG'); $usLine = email_smartship_line('US');
us_check('the Smartship sentence in a Nigerian email names no saving and says what Smartship does', $ngLine !== '' && strpos($ngLine, '%') === false && strpos($ngLine, 'every 28 days') !== false && stripos($ngLine, 'off') === false, $ngLine);
us_check('the same sentence in a US email names 10% off', strpos($usLine, 'every 30 days at 10% off') !== false, $usLine);
$ngStarted = smartship_started_message($sub('customer', 'NG', 'NGCUST'), $noticeOrder, '', 'Card ending 4081');
$usStarted = smartship_started_message($sub('customer', 'US', 'USCUST'), smartship_email_order($db, $sub('customer', 'US', 'USCUST')), '', 'PayPal');
$blocksText = static fn(array $m): string => implode('', array_map(static fn($b) => is_string($b) ? $b : json_encode($b), $m['blocks']));
us_check('the Smartship-is-set-up email: no saving for a Nigerian customer, 10% off for a US customer', strpos($blocksText($ngStarted), '% off') === false && strpos($blocksText($ngStarted), 'Your Smartship is set up. Every 30 days we send') !== false
    && strpos($blocksText($usStarted), 'at 10% off') !== false);
$ngHowto = (string)(email_tpl_welcome_howto('Ada', '', 'NG')[1] ?? ''); $usHowto = (string)(email_tpl_welcome_howto('Ada', '', 'US')[1] ?? '');
us_check('the welcome how-to email: no Smartship saving for a Nigerian reader, 10% off every delivery for a US reader', strpos($ngHowto, '% off every delivery') === false && strpos($usHowto, '10% off every delivery') !== false);
us_check('the promotions policy names the saving where it applies: the United States', content_smartship_saving_line() === 'Smartship orders in the United States save 10% on every delivery, for as long as the Smartship stays active. ', content_smartship_saving_line());

/* ---------- 5. pages, rendered in a child process as a visitor gets them ---------- */
file_put_contents($runner, '<?php $_GET = json_decode((string)getenv("USSM_GET"), true) ?: []; $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = "/m/".basename((string)getenv("USSM_SCRIPT")); $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; $_SERVER["HTTP_HOST"] = "upward.test"; require_once '.var_export(dirname(__DIR__).'/m/inc/auth.php', true).'; pricing_request_hooks($_GET); require (string)getenv("USSM_SCRIPT");');   /* ?shop_country= as a web request applies it (pricing_request_hooks() runs only outside the command line) */
$page = static function (string $script, array $get) use ($runner): string { putenv('USSM_SCRIPT='.dirname(__DIR__).'/m/'.$script); putenv('USSM_GET='.json_encode($get)); $out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($runner).' 2>&1', $out); return implode("\n", $out); };
$between = static function (string $html, string $from, string $to): string { $a = strpos($html, $from); if ($a === false) return ''; $b = strpos($html, $to, $a + strlen($from)); return $b === false ? substr($html, $a) : substr($html, $a, $b - $a); };
$ngProduct = $page('product.php', ['id' => USSM_BOTTLE, 'shop_country' => 'NG']);
$usProduct = $page('product.php', ['id' => USSM_BOTTLE, 'shop_country' => 'US']);
$ngBuy = $between($ngProduct, '<h1>USSM Bottle</h1>', '</div></section>'); $usBuy = $between($usProduct, '<h1>USSM Bottle</h1>', '</div></section>');
us_check('both product pages render', $ngBuy !== '' && $usBuy !== '' && strpos($ngProduct.$usProduct, 'Fatal error') === false && strpos($ngProduct.$usProduct, 'Warning:') === false, substr($ngProduct, 0, 300));
$ngPopt = $between($ngBuy, '<div class="popt">', 'One-time purchase');
us_check('the Nigerian product page offers Smartship with no saving: no "Subscribe & save", no "save 10%" on a Smartship rung, no struck-through price, NGN 45,000',
    strpos($ngBuy, 'name="sub" value="1"') !== false && strpos($ngPopt, '<b>Smartship</b>') !== false && strpos($ngPopt, 'Delivered every 28 days') !== false
    && stripos($ngBuy, 'Subscribe &amp; save') === false && strpos($ngBuy, 'data-sub="save') === false && strpos($ngPopt, '%') === false && strpos($ngPopt, '<span class="was"></span>') !== false && strpos($ngPopt, '₦45,000') !== false,
    substr(strip_tags($ngPopt), 0, 400));
us_check('the US product page offers Subscribe & save 10% at $27.00, with $30.00 struck through', strpos($usBuy, '<b>Subscribe &amp; save 10%</b>') !== false && strpos($usBuy, 'Save 10% on every delivery') !== false
    && strpos($usBuy, '<span class="was">$30.00</span>$27.00') !== false);
$ngSmartship = $page('smartship.php', ['shop_country' => 'NG']); $usSmartship = $page('smartship.php', ['shop_country' => 'US']);
$ngMain = $between($ngSmartship, '<section class="pagehead">', '<style>');
us_check('the Nigerian Smartship page explains Smartship with no saving and no "full price" claim', $ngMain !== '' && strpos($ngSmartship, '<title>Smartship: never run out') !== false && strpos($ngMain, 'Never run out.') !== false
    && strpos($ngMain, '%') === false && stripos($ngMain, 'full price') === false && stripos($ngMain, 'Save on every order') === false && stripos($ngMain, 'Do I save') === false && strpos($ngMain, 'Delivered on schedule') !== false, substr(strip_tags($ngMain), 0, 300));
us_check('the US Smartship page names 10% off', strpos($usSmartship, 'every 30 days at 10% off') !== false && strpos($usSmartship, 'Never run out. Never pay full price.') !== false);

/* ---------- 6. Admin > Pricing: the list, saved with an operator and a reason ---------- */
$base = ['pricing.online_discount_percent' => '5', 'pricing.smartship_discount_percent' => '10', 'pricing.customer_smartship_discount_percent' => '10'];
$unknown = pricing_settings_save($db, $base + ['pricing.customer_smartship_countries' => ['US', 'ZZ']], 'ussm-test', 'unknown country');
$disabled = pricing_settings_save($db, $base + ['pricing.customer_smartship_countries' => ['US', 'XU']], 'ussm-test', 'disabled country');
us_reload();
us_check('an unknown or a disabled country is refused and nothing is saved', empty($unknown['ok']) && empty($disabled['ok']) && strpos((string)$unknown['message'], 'ZZ is not one') !== false
    && setting('pricing.customer_smartship_countries', null) === null && (int)us_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='pricing.customer_smartship_countries' AND changed_by='ussm-test'") === 0);
$noReason = pricing_settings_save($db, $base + ['pricing.customer_smartship_countries' => ['US', 'NG']], 'ussm-test', '');
us_check('the list is not saved without a reason', empty($noReason['ok']) && setting('pricing.customer_smartship_countries', null) === null);
$both = pricing_settings_save($db, $base + ['pricing.customer_smartship_countries' => ['ng', 'US', 'NG']], 'ussm-test', 'owner trial: both countries');
us_reload();
us_check('saving the list in Admin > Pricing is audited with the operator and the reason', !empty($both['ok']) && $both['changed'] === ['pricing.customer_smartship_countries'] && setting('pricing.customer_smartship_countries') === ['NG', 'US']
    && (int)us_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='pricing.customer_smartship_countries' AND changed_by='ussm-test' AND reason='owner trial: both countries' AND new_value_json='[\"NG\",\"US\"]'") === 1,
    json_encode([$both, setting('pricing.customer_smartship_countries')]));
us_check('with Nigeria on the list, the saving still stops at the lowest bottle price there: $30 less 10% is sold at NGN 45,000', abs($u('customer_smartship', $ng)['local'] - 45000.0) < 0.001);
us_sql($db, "INSERT INTO m_product_country_prices (product_id,country_code,retail_usd,member_usd,updated_by) VALUES (".USSM_BOTTLE.",'NG',36.00,30.00,'ussm-test')"); pricing_country_price(0, '', true);
us_check('with Nigeria on the list, a Nigerian customer gets the saving everywhere at once: $36 less 10% is NGN 48,600 on the page, the renewal and the display',
    abs($u('customer_smartship', $ng)['local'] - 48600.0) < 0.001 && abs((float)smartship_build_totals($db, $sub('customer', 'NG', 'NGCUST'))['items'][0]['price'] - 48600.0) < 0.001 && smartship_display_percent($ng) === 10.0);
us_sql($db, 'DELETE FROM m_product_country_prices WHERE product_id='.USSM_BOTTLE); pricing_country_price(0, '', true);
$again = pricing_settings_save($db, $base + ['pricing.customer_smartship_countries' => ['US', 'NG']], 'ussm-test', 'same list');
us_check('saving the same list again writes nothing', !empty($again['ok']) && $again['changed'] === []);
$untouched = pricing_settings_save($db, $base, 'ussm-test', 'percent only');
us_reload();
us_check('a save that does not send the list leaves it as it is', !empty($untouched['ok']) && setting('pricing.customer_smartship_countries') === ['NG', 'US']);
$none = pricing_settings_save($db, $base + ['pricing.customer_smartship_countries' => []], 'ussm-test', 'no country gets it');
us_reload();
us_check('an empty list is allowed and gives no customer Smartship saving anywhere', !empty($none['ok']) && setting('pricing.customer_smartship_countries') === []
    && abs($u('customer_smartship', $us)['usd'] - 30.0) < 0.001 && abs($u('customer_smartship', $ng)['local'] - 45000.0) < 0.001 && smartship_display_percent($us) === null && smartship_display_percent($ng) === null
    && content_smartship_saving_line() === '' && strpos(email_smartship_line('US'), '%') === false);
us_check('with the empty list the gate, Smartship in both countries and the partner price stay as they were', subscriptions_enabled() && smartship_offered($ng) && smartship_offered($us)
    && abs($u('member_smartship', $ng)['local'] - 45000.0) < 0.001);
$src = (string)file_get_contents(dirname(__DIR__).'/m/admin/pricing.php');
us_check('the Pricing page sends the list on every save (none ticked = none) and says plainly which countries get the saving', strpos($src, 'name="customer_smartship_countries_sent" value="1"') !== false
    && strpos($src, 'name="pricing_customer_smartship_countries[]"') !== false && strpos($src, "'The saving now applies in: '") !== false && strpos($src, "'The saving now applies in no country.'") !== false);
/* back to the owner's rule for the rest of the run */
pricing_settings_save($db, $base + ['pricing.customer_smartship_countries' => ['US']], 'ussm-test', 'back to the United States');
us_reload();
us_check('back to the United States only: $27.00 there, NGN 45,000 in Nigeria', abs($u('customer_smartship', $us)['usd'] - 27.0) < 0.001 && abs($u('customer_smartship', $ng)['local'] - 45000.0) < 0.001);

/* ---------- 7. the Promotions policy on a site seeded before this change (migration 097) ---------- */
$builtinPromo = trim((string)content_builtin_pages()['promotions']['body_html']);
$oldPromo = str_replace('{{smartship_saving_line}}A Smartship can be paused', 'The Smartship saving applies to every delivery for as long as the Smartship stays active, and a Smartship can be paused', $builtinPromo);
$promoRow = $db->query("SELECT id,body_html,current_version FROM m_content_pages WHERE slug='promotions'")->fetch_assoc();
us_check('the policy text 046 left (the text before this change) is the one 097 looks for', $oldPromo !== $builtinPromo && hash('sha256', $oldPromo) === '44b37fc2cc25eae471fdd0e7a218cd269a3b6bc1b2e8b18bb3e8c9e92b4977f3' && $promoRow);
if ($promoRow) {
    $promoId = (int)$promoRow['id']; $promoVersion = (int)$promoRow['current_version'];
    $setPromo = $db->prepare('UPDATE m_content_pages SET body_html=?,current_version=? WHERE id=?');
    $setPromo->bind_param('sii', $oldPromo, $promoVersion, $promoId); $setPromo->execute();
    $migration = require dirname(__DIR__).'/database/migrations/20261214_097_us_only_smartship_saving_policy.php';
    ($migration['up'])($db); ($migration['up'])($db);
    $after = $db->query('SELECT body_html,current_version,updated_by FROM m_content_pages WHERE id='.$promoId)->fetch_assoc();
    $versions = (int)us_scalar($db, "SELECT COUNT(*) FROM m_content_page_versions WHERE page_id={$promoId} AND saved_by='migration:097'");
    $shown = content_render((string)$after['body_html']);
    us_check('097 brings a page still reading as 046 left it to the new text, once, with a version, and it names the saving where it applies',
        (string)$after['body_html'] === $builtinPromo && (int)$after['current_version'] === $promoVersion + 1 && $versions === 1 && $after['updated_by'] === 'migration:097'
        && strpos($shown, 'Smartship orders in the United States save 10% on every delivery') !== false && strpos($shown, 'The Smartship saving applies') === false && strpos($shown, '{{') === false, json_encode([$after['current_version'], $versions]));
    $edited = $oldPromo.'<p>Owner note.</p>';
    $setPromo->bind_param('sii', $edited, $promoVersion, $promoId); $setPromo->execute();
    ($migration['up'])($db);
    us_check('a Promotions page the owner edited is left alone', (string)us_scalar($db, 'SELECT body_html FROM m_content_pages WHERE id='.$promoId) === $edited);
    $back = (string)$promoRow['body_html'];
    $setPromo->bind_param('sii', $back, $promoVersion, $promoId); $setPromo->execute();
    $db->query("DELETE FROM m_content_page_versions WHERE page_id={$promoId} AND saved_by='migration:097' AND version_no>{$promoVersion}");
}

echo $failures === 0 ? "\nUS SMARTSHIP INTEGRATION PASS ({$passes} checks)\n" : "\n{$failures} US SMARTSHIP FAILURE(S), {$passes} passed\n";
exit($failures === 0 ? 0 : 1);
