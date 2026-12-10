<?php
declare(strict_types=1);

/*
 * Closing the gaps (gap plan, December 2026), against a real MySQL and the real pages over HTTP. One section per group.
 * Each section uses its own fixture prefix and puts back every server variable and setting it changed.
 *
 * smartship core (fixture prefix gapss-, products 931201 and 931202):
 *   (i)  the Smartship saving is one figure, the customer Smartship percent saved in Admin > Pricing; Smartship stays
 *        off until it is saved, whatever SUBSCRIPTION_DISCOUNT_PERCENT says, and saving the Pricing page for another
 *        reason never sets it from the code default;
 *   (j)  the product page offers Subscribe & save first, with the price a day and the renewal line, only where it is
 *        switched on, and never for a short-program bottle;
 *   (k)  checkout: a guest is asked for an account and nothing is ordered; a signed-in buyer sees the terms beside the
 *        button, must tick the unticked box (checkout and PayPal both refuse without it), and the exact terms are kept
 *        with the payment and copied to the Smartship's audit trail when a (stand-in) Paystack charge settles;
 *   (l)  a line switches between Smartship and one-time with one link, keeping its quantity, only with the session token;
 *   (m)  with the switch off, an owner still opens their Smartship page and cancels online; anyone else gets a 404.
 *
 * smartship paypal (fixture prefix gappp-, the same two products): a United States Smartship renews through PayPal saved
 * payments (Vault v3 payment tokens), and only once the owner's check passed:
 *   (e)  before the check the United States sees one-time only; after it Smartship is offered there; new keys (another
 *        client id, the other mode) need a new check; one payment route per country still holds;
 *   (g)  "Check PayPal saved payments": a refusal saves nothing, a pass saves the date, the mode and a hash of the client id;
 *        Admin > Payment settings, Switches and the launch checklist say where each country stands;
 *   (h)  a Smartship bag asks PayPal to save the PayPal account (store_in_vault ON_SUCCESS); a one-time bag never does;
 *   (i)  a Smartship bag pays with a PayPal account only (no guest card, no Pay Later), and the page says so;
 *   (a)  paying a Smartship bag with PayPal while signed in keeps the vault id for that account and starts the Smartship
 *        on PayPal; the vault id never reaches the browser; when PayPal saves nothing the order stays one-time and the
 *        buyer is told by email;
 *   (b)  a renewal posts one CAPTURE order paid by the vault id, for the renewal total, with the intent's idempotency key,
 *        and settles as a Smartship order without starting another Smartship;
 *   (c)  PayPal refusing the renewal fails the payment, schedules the retry and tells the buyer about PayPal (not a card);
 *   (d)  a timeout charges nothing twice: the renewal waits, the next run posts nothing, the capture webhook (found by its
 *        custom_id) settles it, and the run after that counts it as paid;
 *   (f)  the vault webhooks: a forged signature is refused, CREATED keeps the token for the buyer of that Smartship order,
 *        DELETED revokes it and the next renewal posts nothing to PayPal.
 *
 * admin rbac (fixture prefix gaprb-): teams, country limits everywhere, the audit log. Pages are rendered in a separate
 * PHP process as a signed-in database operator, with the real admin_guard(), routes, page lists and CSRF:
 *   (a)  a finance operator limited to Nigeria sees the Nigerian order and not the US one in Orders (list, detail, CSV),
 *        the invoice, a report, the dashboard and Financial actions, and cannot request a refund on the US order;
 *   (b)  the same operator sees and approves the Nigerian Brand Partner payout and cannot see or approve the US one (the
 *        list, the POST, the payout file); referral payouts and the weekly run are not theirs; the admin role sees all;
 *   (c)  a team: created with its role, pages and countries, a person put on it takes them (role change ends sessions),
 *        editing the team changes its member's access at once, the member cannot get a role or pages outside it, and
 *        moves orders in the team's countries only;
 *   (d)  admin-only pages (Switches, Admin users, Audit log) refuse a team member;
 *   (e)  Admin > Audit log lists a sign-in and the team changes, filters by person, downloads a CSV, hides secrets, and
 *        refuses anyone but the admin role.
 *
 * google signin (fixture prefix gapgo-, product 931401): "Continue with Google" for shoppers, through a stand-in token
 * endpoint (tests/fixtures/google_token_stub.php, reached under APP_ENV=test through GOOGLE_OAUTH_TOKEN_URL):
 *   (a)  the button shows on Sign in and Create account only with GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET set;
 *   (b)  the start sends PKCE S256, a state, a nonce, openid email profile and <APP_URL>/m/google-callback.php, no secret;
 *   (c)  a state this browser did not start, a reused or missing one, Cancel at Google, another nonce, another audience,
 *        an expired token and an unverified email are each refused, with the page saying why, and make no account;
 *   (d)  a new Google account opens a shopper account with no password, its email confirmed and no marketing consent,
 *        a new session id, CompleteRegistration once, and never the Business Center;
 *   (e)  a known Google account signs in to its own account; (f) an existing account on the same email is linked (its
 *        password cleared when that email was never confirmed); (g) the bag stays; (h) with phone codes required
 *        Google makes no account and says why; (i) a turned-off login stays off; (j) the callback is rate limited;
 *   (k)  every sign-in and refusal is in the audit log, without a secret, code or token; the launch checklist row is optional.
 *
 * pdp first screen (fixture prefix gappd-, products 931501-931511): the product page's first screen, rendered in its own PHP
 * process (gap_rb_page) for a visitor, a returning buyer and a Brand Partner:
 *   (a)  every bottle opens with its outcome headline and three label benefits, each with its dagger, above the price;
 *        the pitch moves under the button to open the Benefits block;
 *   (b)  one welcome offer by the price and Mix & save stated once under the supply ladder; the header leaves its pill
 *        and the trust strip's Mix & save statement off on product pages only;
 *   (c)  CellifeIQ, MaxDetox (no ladder, the weight line with its condition) and Thrive each show their own lines;
 *   (d)  a pack says Mix & save is already in its price (with a bottle price only when it splits to the cent), on its
 *        page, its card and the Packs page, with no struck price;
 *   (e)  a Brand Partner sees neither the offer nor Mix & save; (f) a shopper with a paid order is not offered the
 *        first-order code; (g) the home page and the shop keep their header, and the Thrive card reads "60 Tablets".
 *
 * Paystack and PayPal are stand-ins (tests/fixtures/checkout_gateway_stub.php in the web server and the admin pages, a
 * transport here that replays PayPal's documented replies). Nothing reaches the network.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if ((string)getenv('APP_SECRET') === '') putenv('APP_SECRET=close-gap-integration-secret-at-least-32-bytes');
putenv('COMMISSIONS_ENABLED=0');

require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/smartship.php';
require_once __DIR__.'/../m/inc/payments.php';
require_once __DIR__.'/../m/inc/paystack.php';
require_once __DIR__.'/../m/inc/addresses.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function gap_check(string $name, bool $condition, string $detail = ''): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL').' - '.$name.($condition || $detail === '' ? '' : ' ['.$detail.']')."\n";
    if (!$condition) $failures++;
}
function gap_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function gap_scalar(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException('query failed: '.$db->error.' :: '.$sql); $row = $r->fetch_row(); return $row[0] ?? null; }
function gap_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function gap_between(string $html, string $from, string $to): string { $a = strpos($html, $from); if ($a === false) return ''; $b = strpos($html, $to, $a + strlen($from)); return $b === false ? substr($html, $a) : substr($html, $a, $b - $a); }

/* Server variables and settings a section changes, each remembered once and put back by gap_restore(). */
$GLOBALS['gap_env_keep'] = [];
$GLOBALS['gap_setting_keep'] = [];
function gap_env(string $name, ?string $value): void {
    if (!array_key_exists($name, $GLOBALS['gap_env_keep'])) $GLOBALS['gap_env_keep'][$name] = getenv($name);
    putenv($value === null ? $name : $name.'='.$value);
}
function gap_setting(mysqli $db, string $key, $value): void {
    if (!array_key_exists($key, $GLOBALS['gap_setting_keep'])) {
        $r = $db->query('SELECT value_json FROM m_settings WHERE setting_key='.gap_q($db, $key));
        $row = $r ? $r->fetch_row() : null;
        $GLOBALS['gap_setting_keep'][$key] = $row ? (string)$row[0] : null;
    }
    if ($value === null) $db->query('DELETE FROM m_settings WHERE setting_key='.gap_q($db, $key));
    else setting_save($db, $key, $value, 'test-close-gap', 'close gap integration fixture');
    settings_all(true);
}
function gap_restore(mysqli $db): void {
    foreach ($GLOBALS['gap_setting_keep'] as $key => $json) {
        if ($json === null) $db->query('DELETE FROM m_settings WHERE setting_key='.gap_q($db, $key));
        else $db->query('INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('.gap_q($db, $key).','.gap_q($db, $json).",'test-close-gap') ON DUPLICATE KEY UPDATE value_json=VALUES(value_json)");
    }
    foreach ($GLOBALS['gap_env_keep'] as $name => $value) putenv($value === false ? $name : $name.'='.$value);
    $GLOBALS['gap_setting_keep'] = []; $GLOBALS['gap_env_keep'] = [];
    settings_all(true);
}
register_shutdown_function(static function () use ($db): void { gap_restore($db); });

/* A tiny browser: one cookie jar per visitor. */
function gap_request(string $method, string $url, array $fields, array &$jar): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HEADER=>true, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_TIMEOUT=>90, CURLOPT_HTTPHEADER=>['Expect:']]);
    if ($jar) curl_setopt($ch, CURLOPT_COOKIE, implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar)));
    if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields)); }
    $raw = (string)curl_exec($ch);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $location = '';
    foreach (preg_split('/\r?\n/', substr($raw, 0, $headerSize)) as $line) {
        if (preg_match('/^Set-Cookie:\s*([^=;\s]+)=([^;]*)/i', $line, $m)) { if ($m[2] === '' || $m[2] === 'deleted') unset($jar[$m[1]]); else $jar[$m[1]] = $m[2]; }
        if (preg_match('/^Location:\s*(\S+)/i', $line, $m)) $location = $m[1];
    }
    return ['status'=>(int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'location'=>$location, 'body'=>(string)substr($raw, $headerSize)];
}
/* What a checkout page carries: its form fields and the alert it shows. */
function gap_page(string $html): array {
    $field = static fn(string $name): string => preg_match('/<input[^>]*\sname="'.preg_quote($name, '/').'"[^>]*?\svalue="([^"]*)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
    $alerts = [];
    if (preg_match_all('/<div class="auth-alert[^"]*"[^>]*>(.*?)<\/div>/s', $html, $all)) foreach ($all[1] as $a) { $text = trim(html_entity_decode(strip_tags($a), ENT_QUOTES | ENT_HTML5, 'UTF-8')); if ($text !== '') $alerts[] = $text; }
    return ['csrf'=>$field('csrf'), 'token'=>$field('checkout_token'), 'shown_total'=>$field('shown_total'), 'shown_shipping'=>$field('shown_shipping'), 'alert'=>implode(' | ', $alerts)];
}

/* ================================================= smartship core ================================================= */
echo "-- smartship core\n";
$run = strtolower(bin2hex(random_bytes(3)));
const GAP_SS_DAILY = 931201; const GAP_SS_DETOX = 931202;
gap_env('SUBSCRIPTIONS_ENABLED', '1');
gap_env('SUBSCRIPTION_DISCOUNT_PERCENT', '10');   /* the old variable: it no longer sets or switches on anything */
gap_env('SUBSCRIPTION_APPROVAL_REF', 'test-close-gap-approval');
gap_env('SUBSCRIPTION_PRICING_APPROVAL_REF', 'test-close-gap-pricing');
gap_env('PAYSTACK_SECRET_KEY', 'sk_test_close_gap_0001');
gap_env('PAYSTACK_PUBLIC_KEY', 'pk_test_close_gap_0001');

/* ---- (i) one discount percent, saved by the owner in Admin > Pricing ---- */
gap_setting($db, 'pricing.customer_smartship_discount_percent', null);
gap_check('(i) with the switch, the approval refs and SUBSCRIPTION_DISCOUNT_PERCENT=10 but no saved Pricing percent, Smartship is off', !pricing_discount_saved('customer_smartship') && subscription_discount_percent() === null && smartship_display_percent() === null && !subscriptions_enabled());
gap_setting($db, 'pricing.customer_smartship_discount_percent', 15);
gap_check('(i) once 15 is saved in Admin > Pricing, Smartship is on at 15%', pricing_discount_saved('customer_smartship') && subscriptions_enabled() && subscription_discount_percent() === 15.0 && smartship_display_percent() === 15.0, var_export(subscription_discount_percent(), true));
gap_setting($db, 'pricing.customer_smartship_discount_percent', null);
gap_setting($db, 'pricing.online_discount_percent', 5);
gap_setting($db, 'pricing.smartship_discount_percent', 10);
gap_setting($db, 'pricing.retail_member_price_allowed', false);
$pricingSave = pricing_settings_save($db, ['pricing.online_discount_percent'=>'6', 'pricing.smartship_discount_percent'=>'11', 'pricing.customer_smartship_discount_percent'=>''], 'test-close-gap', 'close gap fixture');
gap_check('(i) saving the Pricing page with the customer field blank saves the other two percents and leaves Smartship unset', !empty($pricingSave['ok']) && !pricing_discount_saved('customer_smartship') && (float)setting('pricing.online_discount_percent', 0) === 6.0 && (float)setting('pricing.smartship_discount_percent', 0) === 11.0 && !subscriptions_enabled(), json_encode($pricingSave));
gap_setting($db, 'pricing.customer_smartship_discount_percent', 15);
$blankAfter = pricing_settings_save($db, ['pricing.online_discount_percent'=>'6', 'pricing.smartship_discount_percent'=>'11', 'pricing.customer_smartship_discount_percent'=>''], 'test-close-gap', 'close gap fixture');
gap_check('(i) once saved, the customer percent is required like the others', empty($blankAfter['ok']) && ($blankAfter['message'] ?? '') === 'Customer Smartship discount must be a number.' && subscription_discount_percent() === 15.0);
$adminPricing = (string)file_get_contents(__DIR__.'/../m/admin/pricing.php');
$adminSwitches = (string)file_get_contents(__DIR__.'/../m/admin/switches.php');
$adminReadiness = (string)file_get_contents(__DIR__.'/../m/admin/readiness.php');
gap_check('(i) the admin pages say where the one percent is set', str_contains($adminPricing, 'Not saved yet. Smartship stays off until you enter and save a percent.') && str_contains($adminPricing, 'placeholder="Not set"')
    && str_contains($adminSwitches, '<b>Smartship saving</b>: set in <a href="/m/admin/pricing.php">Admin &gt; Pricing</a> (now ') && str_contains($adminReadiness, "'Customer Smartship discount saved in Admin > Pricing'"));

/* ---- fixtures: a daily bottle and a short-program bottle on their real labels, Paystack ready for Nigeria ---- */
gap_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) gap_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
$ssIds = GAP_SS_DAILY.','.GAP_SS_DETOX;
$ssCleanup = static function () use ($db, $ssIds): void {
    $subs = "SELECT id FROM (SELECT id FROM m_subscriptions WHERE email LIKE 'gapss-%@example.test') s";
    $orders = "SELECT id FROM (SELECT id FROM m_orders WHERE email LIKE 'gapss-%@example.test') o";
    foreach (["DELETE FROM m_subscription_items WHERE subscription_id IN ({$subs})", "DELETE FROM m_smartship_audit WHERE subscription_id IN ({$subs})", "DELETE FROM m_smartship_runs WHERE subscription_id IN ({$subs})",
              "DELETE FROM m_smartship_notices WHERE subscription_id IN ({$subs})", "DELETE FROM m_subscriptions WHERE email LIKE 'gapss-%@example.test'",
              "DELETE FROM m_order_items WHERE order_id IN ({$orders})", "DELETE FROM m_orders WHERE email LIKE 'gapss-%@example.test'",
              "DELETE FROM m_payment_intents WHERE customer_snapshot LIKE '%gapss-%@example.test%'", "DELETE FROM m_payment_authorizations WHERE email LIKE 'gapss-%@example.test'",
              "DELETE FROM m_email_queue WHERE to_email LIKE 'gapss-%@example.test'", "DELETE FROM m_addresses WHERE email LIKE 'gapss-%@example.test'",
              "DELETE FROM m_catalog_publications WHERE product_id IN ({$ssIds})", "DELETE FROM eshop_products WHERE product_id IN ({$ssIds})"] as $sql) @$db->query($sql);
};
$ssCleanup();
gap_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
 (".GAP_SS_DAILY.",'GAPSS Daily',30.00,25.00,25,25,60,'','A daily bottle.','Heart & Circulation','1','UPW-CARDIOFLOW-60',0,0,0),
 (".GAP_SS_DETOX.",'GAPSS Cleanse',35.78,30.00,25,25,60,'','A short cleanse.','Cleanse & Digestive Support','1','UPW-MAXDETOX-60',0,0,0)");
if (function_exists('catalog_publications')) catalog_publications(true);
gap_setting($db, 'payments.paystack_enabled', true);
gap_setting($db, 'payments.paystack_currencies', ['NGN']);
gap_setting($db, 'payments.bank_transfer_enabled', false);
gap_setting($db, 'smartship.interval_days', 30);
gap_setting($db, 'ops.subscriptions_enabled', '1');   /* the web server has no SUBSCRIPTIONS_ENABLED variable: this switch decides there */
/* checkout opens only with delivery prices: every seeded zone on for this section (a test before it may have switched them
   off), each put back as it was at the end */
$zonesBefore = []; $zr = $db->query('SELECT id,active FROM m_shipping_zones'); while ($zr && ($row = $zr->fetch_assoc())) $zonesBefore[(int)$row['id']] = (int)$row['active'];
gap_sql($db, 'UPDATE m_shipping_zones SET active=1');
$ng = country_get('NG');
$dailyRow = product(GAP_SS_DAILY);
gap_check('(fixture) Nigeria pays by Paystack here, so Smartship is offered there; the daily bottle may be on Smartship and the cleanse may not', $ng && smartship_offered($ng) && $dailyRow && smartship_eligible($dailyRow) && ($detoxRow = product(GAP_SS_DETOX)) && !smartship_eligible($detoxRow));
$termsAmount = money_in(pricing_round((float)price_unit($dailyRow ?: [], 'customer_smartship', $ng ?: country_default())['local']), 'NGN');

/* two customer accounts: the Smartship owner and a stranger */
$createdUsers = false;
if ((int)gap_scalar($db, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='guest_registration'") === 0) {
    $createdUsers = true;
    gap_sql($db, "CREATE TABLE guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '', username VARCHAR(190) NOT NULL DEFAULT '', password VARCHAR(255) NOT NULL, first_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '', admin_status VARCHAR(8) NOT NULL DEFAULT '0', user_status VARCHAR(8) NOT NULL DEFAULT '0', registration_date DATETIME NULL, reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront', UNIQUE KEY uq_guest_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
$users = [];
foreach (['owner', 'stranger'] as $who) {
    $users[$who] = ['id'=>'GAPSS'.strtoupper($who).strtoupper($run), 'email'=>'gapss-'.$who.'-'.$run.'@example.test', 'password'=>'Gap-'.bin2hex(random_bytes(6))];
    $hash = password_hash($users[$who]['password'], PASSWORD_DEFAULT);
    $insert = $db->prepare("INSERT INTO guest_registration (user_id,username,password,first_name,last_name,email,telephone,registration_date) VALUES (?,?,?,'Gap',?,?,'',NOW())");
    $last = ucfirst($who);
    $insert->bind_param('sssss', $users[$who]['id'], $users[$who]['email'], $hash, $last, $users[$who]['email']);
    $insert->execute();
}

/* the web server, with the Paystack and PayPal stand-ins */
$stubDir = sys_get_temp_dir().'/close_gap_stub_'.getmypid();
@mkdir($stubDir, 0700, true);
$port = random_int(20100, 20900);
$serverEnv = array_merge(getenv(), ['PHP_CLI_SERVER_WORKERS'=>'4', 'CHECKOUT_STUB_DIR'=>$stubDir,
    'PAYPAL_CLIENT_ID'=>'test-client-id', 'PAYPAL_SECRET'=>'test-client-secret', 'PAYPAL_WEBHOOK_ID'=>'WH-TEST', 'PAYPAL_MERCHANT_ID'=>'MERCHANT-TEST', 'PAYPAL_ENV'=>'sandbox']);
unset($serverEnv['SUBSCRIPTIONS_ENABLED'], $serverEnv['SUBSCRIPTION_DISCOUNT_PERCENT']);
$server = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-d', 'auto_prepend_file='.__DIR__.'/fixtures/checkout_gateway_stub.php', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)], [0=>['pipe', 'r'], 1=>['file', '/dev/null', 'a'], 2=>['file', '/dev/null', 'a']], $pipes, null, $serverEnv);
$up = false;
for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
gap_check('(fixture) the test web server is running', $up);
$base = 'http://127.0.0.1:'.$port;
$submissionsBefore = [];
$sr = $db->query('SELECT token_key FROM m_checkout_submissions'); while ($sr && ($row = $sr->fetch_row())) $submissionsBefore[(string)$row[0]] = true;
$token = static function (array $response): string { return preg_match('/name="t" value="([^"]*)"/', $response['body'], $m) ? $m[1] : ''; };
$login = static function (array $user) use ($base): array {
    $jar = [];
    $page = gap_request('GET', $base.'/m/login.php', [], $jar);
    $csrf = preg_match('/name="csrf" value="([^"]*)"/', $page['body'], $m) ? $m[1] : '';
    $done = gap_request('POST', $base.'/m/login.php', ['csrf'=>$csrf, 'login'=>$user['email'], 'password'=>$user['password']], $jar);
    $jar['__status'] = (string)$done['status'];
    return $jar;
};

/* ---- (j) the product page ---- */
$visitor = [];
$dailyPage = gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=NG', [], $visitor);
$dailyBuy = gap_between($dailyPage['body'], 'id="buyForm"', '</form>');
gap_check('(j) in Nigeria the daily bottle offers Subscribe & save 15%, chosen first, with its price a day and the renewal line', $dailyPage['status'] === 200 && str_contains($dailyBuy, 'Subscribe &amp; save 15%') && str_contains($dailyBuy, 'name="sub" value="1" checked')
    && str_contains($dailyBuy, 'class="popt-day"') && str_contains($dailyBuy, ' a day') && str_contains($dailyBuy, 'Renews every 30 days until you cancel. Cancel online any time.') && str_contains($dailyBuy, 'Smartship, delivered every 30 days'), 'status '.$dailyPage['status'].' '.substr(strip_tags($dailyBuy), 0, 300));
$detoxPage = gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DETOX.'&shop_country=NG', [], $visitor);
$detoxBuy = gap_between($detoxPage['body'], 'id="buyForm"', '</form>');
gap_check('(j) the short-program bottle has no Subscribe option, only one-time', $detoxPage['status'] === 200 && $detoxBuy !== '' && !str_contains($detoxBuy, 'name="sub" value="1"') && !str_contains($detoxBuy, 'Subscribe &amp; save') && str_contains($detoxBuy, '<input type="hidden" name="sub" value="0">'));
gap_setting($db, 'ops.subscriptions_enabled', '0');
$offPage = gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=NG', [], $visitor);
$offBuy = gap_between($offPage['body'], 'id="buyForm"', '</form>');
gap_check('(j) with the Smartship switch off the page has only the hidden one-time choice', $offPage['status'] === 200 && $offBuy !== '' && !str_contains($offBuy, 'name="sub" value="1"') && !str_contains($offBuy, 'Subscribe &amp; save') && str_contains($offBuy, '<input type="hidden" name="sub" value="0">'));
gap_setting($db, 'ops.subscriptions_enabled', '1');

/* ---- (k) checkout ---- */
$intents = static fn(): int => (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_payment_intents');
$orders = static fn(): int => (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_orders');
$orderFields = static fn(array $page, string $email, array $extra = []): array => $extra + ['csrf'=>$page['csrf'], 'checkout_token'=>$page['token'], 'country'=>'NG', 'email'=>$email, 'fname'=>'Gap', 'lname'=>'Smartship',
    'address'=>'1 Marina', 'city'=>'Ikeja', 'state'=>'Lagos', 'zip'=>'', 'phone'=>'0803'.random_int(1000000, 9999999), 'method'=>'paystack', 'shown_total'=>$page['shown_total'], 'shown_shipping'=>$page['shown_shipping']];
$guest = [];
$guestToken = $token(gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=NG', [], $guest));
gap_request('GET', $base.'/m/add.php?id='.GAP_SS_DAILY.'&sub=1&t='.rawurlencode($guestToken), [], $guest);
$guestCheckout = gap_request('GET', $base.'/m/checkout.php', [], $guest);
gap_check('(k) a guest with a Smartship line is asked for an account, with no way to pay and a one-time way out', $guestCheckout['status'] === 200 && str_contains($guestCheckout['body'], 'Smartship needs an account') && str_contains($guestCheckout['body'], 'So you can skip, pause or cancel online any time.')
    && str_contains($guestCheckout['body'], '/m/add.php?subset=all&amp;sub=0&amp;t=') && !str_contains($guestCheckout['body'], '<button class="btn btn-teal co-submit"') && !str_contains($guestCheckout['body'], '<input type="checkbox" name="smartship_consent"'), 'status '.$guestCheckout['status']);
$intentsBefore = $intents(); $ordersBefore = $orders();
$guestPost = gap_request('POST', $base.'/m/checkout.php', $orderFields(gap_page($guestCheckout['body']), 'gapss-guest-'.$run.'@example.test', ['smartship_consent'=>'1']), $guest);
gap_check('(k) a guest\'s posted Smartship order is refused: no payment, no order', $guestPost['status'] === 200 && str_contains(gap_page($guestPost['body'])['alert'], 'Smartship needs an account. Sign in or create one, or buy one-time instead.') && $intents() === $intentsBefore && $orders() === $ordersBefore, gap_page($guestPost['body'])['alert']);

$owner = $login($users['owner']);
gap_check('(fixture) the owner signs in', ($owner['__status'] ?? '') === '302');
unset($owner['__status']);
$ownerToken = $token(gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=NG', [], $owner));
gap_request('GET', $base.'/m/add.php?id='.GAP_SS_DAILY.'&sub=1&t='.rawurlencode($ownerToken), [], $owner);
$first = gap_page(gap_request('GET', $base.'/m/checkout.php', [], $owner)['body']);
$quoted = gap_request('POST', $base.'/m/checkout.php', ['csrf'=>$first['csrf'], 'act'=>'country', 'country'=>'NG', 'state'=>'Lagos', 'city'=>'Ikeja', 'zip'=>''], $owner);
$quote = gap_page($quoted['body']);
$termsText = 'Smartship renews automatically every 30 days at '.$termsAmount.' for these bottles, plus any delivery charge and tax, charged to the card you pay with today, until you cancel.';
$termsAt = strpos($quoted['body'], esc($termsText));
$buttonAt = strpos($quoted['body'], '<span data-q="place-label">Place order');
gap_check('(k) the terms, with the amount and the 30 days, sit beside the order button, above it', $termsAt !== false && $buttonAt !== false && $termsAt < $buttonAt && str_contains($quoted['body'], 'Skip, pause or cancel online any time from your account; cancel before '.date('F j, Y', strtotime('today +30 days')).' to stop the next delivery.'), substr(strip_tags(gap_between($quoted['body'], 'co-smartship-terms', '</div>')), 0, 400));
gap_check('(k) the consent box is unticked', (bool)preg_match('/<input type="checkbox" name="smartship_consent" value="1" required[^>]*>/', $quoted['body'], $box) && !str_contains($box[0] ?? '', 'checked') && str_contains($quoted['body'], 'I agree to the Smartship terms above.'));
$intentsBefore = $intents();
$noConsent = gap_request('POST', $base.'/m/checkout.php', $orderFields($quote, $users['owner']['email']), $owner);
gap_check('(k) signed in but without the box ticked: the page says so and no payment starts', $noConsent['status'] === 200 && str_contains(gap_page($noConsent['body'])['alert'], 'Please tick the box to agree to the Smartship terms, or buy one-time.') && $intents() === $intentsBefore, $noConsent['status'].' '.gap_page($noConsent['body'])['alert']);
$paypalNoConsent = gap_request('POST', $base.'/m/paypal.php?action=create', $orderFields($quote, $users['owner']['email'], ['method'=>'']), $owner);
gap_check('(k) PayPal create without the box ticked is refused with the same words, before anything starts', $paypalNoConsent['status'] === 422 && ((array)json_decode($paypalNoConsent['body'], true))['error'] === 'Please tick the box to agree to the Smartship terms, or buy one-time.' && $intents() === $intentsBefore, $paypalNoConsent['status'].' '.$paypalNoConsent['body']);
$quote = gap_page($noConsent['body']);
$withConsent = gap_request('POST', $base.'/m/checkout.php', $orderFields($quote, $users['owner']['email'], ['smartship_consent'=>'1']), $owner);
$intent = $db->query("SELECT intent_ref,order_ref,expected_amount,currency,customer_snapshot FROM m_payment_intents WHERE provider='paystack' AND customer_snapshot LIKE ".gap_q($db, '%'.$users['owner']['email'].'%').' ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: [];
$consent = (array)((json_decode((string)($intent['customer_snapshot'] ?? ''), true) ?: [])['smartship_consent'] ?? []);
gap_check('(k) with the box ticked the payment starts, and keeps the exact terms, their hash, the time and a hashed address', $withConsent['status'] === 303 && str_starts_with($withConsent['location'], 'https://checkout.paystack.com/stub') && $intent
    && (bool)preg_match('/^[a-f0-9]{64}$/', (string)($consent['sha256'] ?? '')) && hash('sha256', (string)($consent['text'] ?? '')) === ($consent['sha256'] ?? '') && str_starts_with((string)($consent['text'] ?? ''), $termsText)
    && (bool)preg_match('/^[a-f0-9]{64}$/', (string)($consent['ip_hash'] ?? '')) && (string)($consent['at'] ?? '') !== '', $withConsent['status'].' '.$withConsent['location'].' '.json_encode($consent));
/* Paystack (a stand-in) reports the charge paid: the order is paid and the Smartship starts with the consent on record */
paystack_http_set(static fn(string $method, string $url, array $headers, ?string $body): array => ['status'=>404, 'body'=>json_encode(['status'=>false, 'message'=>'Not found'])]);
$charge = ['id'=>random_int(8200000, 8299999), 'domain'=>'test', 'status'=>'success', 'reference'=>(string)($intent['intent_ref'] ?? ''), 'amount'=>(int)round((float)($intent['expected_amount'] ?? 0) * 100), 'currency'=>'NGN',
    'paid_at'=>gmdate('Y-m-d\TH:i:s.000\Z'), 'channel'=>'card', 'gateway_response'=>'Successful', 'customer'=>['email'=>$users['owner']['email']],
    'authorization'=>['authorization_code'=>'AUTH_gapss01', 'last4'=>'4081', 'exp_month'=>'12', 'exp_year'=>'2030', 'channel'=>'card', 'card_type'=>'visa', 'bank'=>'TEST BANK', 'reusable'=>true, 'signature'=>'SIG_gapss01']];
$settled = (string)($intent['intent_ref'] ?? '') !== '' ? payment_finalize_paystack((string)$intent['intent_ref'], $charge, 'charge.success:'.$charge['id'], 'PAYSTACK.CHARGE.SUCCESS', hash('sha256', json_encode($charge))) : [];
paystack_http_set(null);
$paidOrderRef = (string)($intent['order_ref'] ?? '');
$startedId = (int)gap_scalar($db, 'SELECT COALESCE(MAX(id),0) FROM m_subscriptions WHERE source_order_ref='.gap_q($db, $paidOrderRef));
$createdAudit = json_decode((string)gap_scalar($db, "SELECT after_json FROM m_smartship_audit WHERE action='created' AND subscription_id={$startedId} ORDER BY id DESC LIMIT 1"), true) ?: [];
gap_check('(k) once Paystack confirms the charge the Smartship starts, and its audit trail holds the same consent', !empty($settled['ok']) && $startedId > 0 && ($createdAudit['smartship_consent']['sha256'] ?? '') === ($consent['sha256'] ?? 'none') && ($createdAudit['smartship_consent']['text'] ?? '') === ($consent['text'] ?? 'none'), json_encode($settled).' sub '.$startedId);
$startedMail = (string)gap_scalar($db, "SELECT html FROM m_email_queue WHERE flow='account_smartship_started' AND to_email=".gap_q($db, $users['owner']['email']).' ORDER BY id DESC LIMIT 1');
/* the copy is docs/email-after-merge.md (Started); the link to the Smartship page carries the email's click tags */
gap_check('(k) the confirmation email repeats the terms agreed to and says how to cancel', str_contains($startedMail, esc((string)($consent['text'] ?? 'none'))) && str_contains($startedMail, 'Pause, skip or cancel online any time from your <a href="')
    && preg_match('~/m/subscription\.php(\?[^"]*)?" style="[^"]*">Smartship page</a>\.~', $startedMail) === 1, substr(strip_tags($startedMail), 0, 300));

/* ---- (l) one link switches a line between Smartship and one-time ---- */
$bag = [];
$bagToken = $token(gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=NG', [], $bag));
gap_request('GET', $base.'/m/add.php?id='.GAP_SS_DAILY.'&qty=2&sub=1&t='.rawurlencode($bagToken), [], $bag);
$lineIs = static function () use ($base, &$bag): string {
    $page = gap_request('GET', $base.'/m/cart.php', [], $bag)['body'];
    $qty = preg_match('/<b aria-live="polite">Qty (\d+)<\/b>/', $page, $m) ? $m[1] : '?';
    $kind = str_contains($page, 'subset='.GAP_SS_DAILY.'&amp;sub=0') ? 'smartship' : (str_contains($page, 'subset='.GAP_SS_DAILY.'&amp;sub=1') ? 'one-time' : 'none');
    return $kind.' x'.$qty;
};
$asAdded = $lineIs();
$switched = gap_request('GET', $base.'/m/add.php?subset='.GAP_SS_DAILY.'&sub=0&t='.rawurlencode($bagToken), [], $bag);
$afterSwitch = $lineIs();
gap_check('(l) "Switch to one-time" makes the line one-time and keeps its quantity', $asAdded === 'smartship x2' && $switched['status'] === 302 && $afterSwitch === 'one-time x2', $asAdded.' -> '.$afterSwitch);
gap_request('GET', $base.'/m/add.php?subset='.GAP_SS_DAILY.'&sub=1', [], $bag);
$noToken = $lineIs();
gap_request('GET', $base.'/m/add.php?subset='.GAP_SS_DAILY.'&sub=1&t='.rawurlencode($bagToken), [], $bag);
$backOn = $lineIs();
gap_check('(l) without the session token the switch is refused; with it, Subscribe & save puts the line back on Smartship', $noToken === 'one-time x2' && $backOn === 'smartship x2', $noToken.' / '.$backOn);
gap_request('GET', $base.'/m/add.php?subset=all&sub=0&t='.rawurlencode($bagToken), [], $bag);
$allOff = $lineIs();
gap_check('(l) "Buy one-time instead" makes every line one-time', $allOff === 'one-time x2', $allOff);

/* ---- (m) with the switch off an owner still manages and cancels online ---- */
$nextDay = date('Y-m-d', strtotime('today +10 days'));
$ownerSub = $db->prepare("INSERT INTO m_subscriptions (user_id,email,product_id,qty,interval_days,price,status,next_ship,provider,owner_kind,member_id,person_ref,name,phone,address,country_code,currency,payment_method,next_run_at,created_by,updated_at)
    VALUES (?,?,?,1,30,0,'active',?,'smartship','customer','','','Gap Owner','','1 Marina','NG','NGN','bank_transfer',?,'test-close-gap',NOW())");
$dailyId = GAP_SS_DAILY; $nextRun = $nextDay.' 00:00:00';
$ownerSub->bind_param('ssiss', $users['owner']['id'], $users['owner']['email'], $dailyId, $nextDay, $nextRun);
$ownerSub->execute();
$ownerSubId = (int)$db->insert_id;
gap_sql($db, "INSERT INTO m_subscription_items (subscription_id,product_id,qty) VALUES ({$ownerSubId},".GAP_SS_DAILY.",1)");
gap_setting($db, 'ops.subscriptions_enabled', '0');
$ownerPage = gap_request('GET', $base.'/m/subscription.php', [], $owner);
gap_check('(m) with the Smartship switch off, the owner\'s Smartship page still opens', $ownerPage['status'] === 200 && str_contains($ownerPage['body'], 'id="sub-'.$ownerSubId.'"'), 'status '.$ownerPage['status']);
$ownerCsrf = preg_match('/name="csrf" value="([^"]*)"/', $ownerPage['body'], $m) ? $m[1] : '';
$cancelled = gap_request('POST', $base.'/m/subscription.php', ['csrf'=>$ownerCsrf, 'action'=>'cancel', 'id'=>(string)$ownerSubId], $owner);
gap_check('(m) and the owner cancels it online', $cancelled['status'] === 302 && smartship_clean_status((string)gap_scalar($db, "SELECT status FROM m_subscriptions WHERE id={$ownerSubId}")) === 'cancelled'
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_smartship_cancelled' AND to_email=".gap_q($db, $users['owner']['email'])) === 1, 'status '.$cancelled['status']);
$stranger = $login($users['stranger']);
unset($stranger['__status']);
$strangerPage = gap_request('GET', $base.'/m/subscription.php', [], $stranger);
$nobody = [];
$guestPage = gap_request('GET', $base.'/m/subscription.php', [], $nobody);
gap_check('(m) a signed-in stranger and a guest get a 404', $strangerPage['status'] === 404 && $guestPage['status'] === 404, $strangerPage['status'].' / '.$guestPage['status']);

/* ================================================= smartship paypal ================================================= */
echo "\n-- smartship paypal\n";
$ppCleanup = static function () use ($db): void {
    $subs = "SELECT id FROM (SELECT id FROM m_subscriptions WHERE email LIKE 'gappp-%@example.test') s";
    $orders = "SELECT id FROM (SELECT id FROM m_orders WHERE email LIKE 'gappp-%@example.test') o";
    $intents = "SELECT id FROM (SELECT id FROM m_payment_intents WHERE customer_snapshot LIKE '%gappp-%@example.test%') i";
    $paypalOrders = "SELECT provider_order_id FROM (SELECT provider_order_id FROM m_payment_intents WHERE customer_snapshot LIKE '%gappp-%@example.test%' AND provider_order_id IS NOT NULL) p";
    foreach (["DELETE FROM m_subscription_items WHERE subscription_id IN ({$subs})", "DELETE FROM m_smartship_audit WHERE subscription_id IN ({$subs})", "DELETE FROM m_smartship_runs WHERE subscription_id IN ({$subs})",
              "DELETE FROM m_smartship_notices WHERE subscription_id IN ({$subs})", "DELETE FROM m_subscriptions WHERE email LIKE 'gappp-%@example.test'",
              "DELETE FROM m_order_items WHERE order_id IN ({$orders})", "DELETE FROM m_orders WHERE email LIKE 'gappp-%@example.test'",
              "DELETE FROM m_payment_events WHERE provider='paypal' AND (event_id LIKE 'WH-GAPPP-%' OR provider_order_id IN ({$paypalOrders}))",
              "DELETE FROM m_inventory_reservations WHERE payment_intent_id IN ({$intents})", "DELETE FROM m_payment_intents WHERE customer_snapshot LIKE '%gappp-%@example.test%'",
              "DELETE FROM m_payment_authorizations WHERE email LIKE 'gappp-%@example.test'", "DELETE FROM m_email_queue WHERE to_email LIKE 'gappp-%@example.test'",
              "DELETE FROM m_addresses WHERE email LIKE 'gappp-%@example.test'"] as $sql) @$db->query($sql);
};
$ppCleanup();
gap_env('PAYPAL_CLIENT_ID', 'test-client-id');   /* the same keys the web server has */
gap_env('PAYPAL_SECRET', 'test-client-secret');
gap_env('PAYPAL_WEBHOOK_ID', 'WH-TEST');
gap_env('PAYPAL_MERCHANT_ID', 'MERCHANT-TEST');
gap_env('PAYPAL_ENV', 'sandbox');
gap_env('PAYMENT_CURRENCY', null);
gap_setting($db, 'payments.paypal_vault_verified', null);
gap_setting($db, 'ops.subscriptions_enabled', '1');
@unlink($stubDir.'/paypal-vault-refused');

/* PayPal, replayed in this process: every call is kept; a renewal order is answered as PayPal documents a vault payment
   (COMPLETED at once), a refusal (422 INSTRUMENT_DECLINED) or no answer in time (504) */
$pp = ['calls'=>[], 'setup'=>201, 'order'=>'completed'];
paypal_http_set(static function (string $method, string $url, array $headers, ?string $body) use (&$pp): array {
    $path = (string)parse_url($url, PHP_URL_PATH);
    $pp['calls'][] = ['method'=>$method, 'path'=>$path, 'headers'=>$headers, 'body'=>(string)$body];
    if ($path === '/v1/oauth2/token') return ['status'=>200, 'body'=>json_encode(['access_token'=>'A21-close-gap-token', 'token_type'=>'Bearer', 'expires_in'=>32400])];
    if ($method === 'POST' && $path === '/v3/vault/setup-tokens') {
        return $pp['setup'] === 201 ? ['status'=>201, 'body'=>json_encode(['id'=>'5C991763VB2781612', 'status'=>'CREATED', 'customer'=>['id'=>'CUSTOMERSETUP1']])]
            : ['status'=>403, 'body'=>json_encode(['name'=>'NOT_AUTHORIZED', 'message'=>'Authorization failed due to insufficient permissions.'])];
    }
    if ($method === 'POST' && $path === '/v2/checkout/orders') {
        if ($pp['order'] === 'timeout') return ['status'=>504, 'body'=>''];
        if ($pp['order'] === 'declined') return ['status'=>422, 'body'=>json_encode(['name'=>'UNPROCESSABLE_ENTITY', 'details'=>[['issue'=>'INSTRUMENT_DECLINED', 'description'=>'The instrument presented was either declined by the processor or bank.']]])];
        $sent = (array)json_decode((string)$body, true);
        $unit = (array)($sent['purchase_units'][0] ?? []);
        $amount = (array)($unit['amount'] ?? []);
        $reply = ['id'=>'VR'.strtoupper(bin2hex(random_bytes(7))), 'status'=>'COMPLETED', 'purchase_units'=>[[
            'reference_id'=>(string)($unit['reference_id'] ?? ''), 'custom_id'=>(string)($unit['custom_id'] ?? ''), 'amount'=>$amount,
            'payee'=>['email_address'=>'merchant@example.test', 'merchant_id'=>'MERCHANT-TEST'],
            'payments'=>['captures'=>[['id'=>'CAP'.strtoupper(bin2hex(random_bytes(7))), 'status'=>'COMPLETED', 'amount'=>$amount, 'final_capture'=>true]]]]]];
        if (isset($sent['payment_source']['paypal']['vault_id'])) $reply['payment_source'] = ['paypal'=>['attributes'=>['vault'=>['id'=>(string)$sent['payment_source']['paypal']['vault_id'], 'status'=>'VAULTED']]]];
        return ['status'=>201, 'body'=>json_encode($reply)];
    }
    return ['status'=>404, 'body'=>json_encode(['name'=>'RESOURCE_NOT_FOUND'])];
});
$ppPosts = static function (string $path) use (&$pp): array { return array_values(array_filter($pp['calls'], static fn(array $c): bool => $c['method'] === 'POST' && $c['path'] === $path)); };
$ppHeader = static function (array $call, string $name): string { foreach ($call['headers'] as $h) if (stripos($h, $name.':') === 0) return trim(substr($h, strlen($name) + 1)); return ''; };
/* the web server's PayPal stand-in writes each call to calls.log */
$stubCalls = static function (string $call) use ($stubDir): array {
    $out = [];
    foreach ((array)@file($stubDir.'/calls.log', FILE_IGNORE_NEW_LINES) as $line) { $entry = json_decode((string)$line, true); if (is_array($entry) && ($entry['provider'] ?? '') === 'paypal' && ($entry['call'] ?? '') === $call) $out[] = $entry; }
    return $out;
};
/* a PayPal webhook, signed (or not) the way the stand-in's verify-webhook-signature checks */
$ppWebhook = static function (array $event, string $signature) use ($base): array {
    $body = (string)json_encode($event, JSON_UNESCAPED_SLASHES);
    $ch = curl_init($base.'/m/paypal-webhook.php');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$body, CURLOPT_TIMEOUT=>90, CURLOPT_HTTPHEADER=>['Content-Type: application/json', 'Expect:',
        'PAYPAL-AUTH-ALGO: SHA256withRSA', 'PAYPAL-CERT-URL: https://api-m.sandbox.paypal.com/v1/notifications/certs/CERT-close-gap', 'PAYPAL-TRANSMISSION-ID: '.bin2hex(random_bytes(8)),
        'PAYPAL-TRANSMISSION-SIG: '.$signature, 'PAYPAL-TRANSMISSION-TIME: '.gmdate('Y-m-d\TH:i:s\Z')]]);
    $raw = (string)curl_exec($ch);
    return ['status'=>(int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'json'=>(array)(json_decode($raw, true) ?: []), 'body'=>$raw];
};
$ppIntent = static fn(string $orderRef): array => ($db->query('SELECT intent_ref,idempotency_key,status,failure_code,provider_order_id,expected_amount,currency FROM m_payment_intents WHERE order_ref='.gap_q($db, $orderRef).' ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: []);
$us = country_get('US') ?: [];
$ng = country_get('NG') ?: [];
gap_check('(fixture) PayPal takes dollar payments here (keys, webhook id, merchant id) and Nigeria still renews by Paystack', payment_release_ready() && ($us['currency'] ?? '') === 'USD' && smartship_renewal_method($ng) === 'paystack', payment_paypal_unavailable_reason());

/* ---- (e) before the owner's check: one-time only in the United States ---- */
$usGuest = [];
$usBefore = gap_between(gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=US', [], $usGuest)['body'], 'id="buyForm"', '</form>');
gap_check('(e) before the check the United States has no renewal route, Smartship is not offered and the product page sells one-time only', paypal_vault_check_state() === 'none' && !paypal_vault_ready() && smartship_renewal_method($us) === '' && !smartship_offered($us)
    && smartship_route_phrase($us) === 'waiting for PayPal saved payments' && $usBefore !== '' && !str_contains($usBefore, 'name="sub" value="1"') && str_contains($usBefore, '<input type="hidden" name="sub" value="0">'), substr(strip_tags($usBefore), 0, 200));

/* ---- (g) the check: a refusal saves nothing, a pass saves the date, the mode and a hash of the client id ---- */
$pp['setup'] = 403;
$refused = paypal_vault_probe($db, 'test-close-gap');
settings_all(true);
gap_check('(g) PayPal refusing the check (403 NOT_AUTHORIZED) saves nothing and says so', empty($refused['ok']) && ($refused['error'] ?? '') === 'NOT_AUTHORIZED' && paypal_vault_verified() === null && !smartship_offered($us)
    && ($refused['message'] ?? '') === 'PayPal refused the check (NOT_AUTHORIZED). Nothing was saved. Ask PayPal to enable Vault (save payment methods) on this app, then check again.', json_encode($refused));
$pp['setup'] = 201; $pp['calls'] = [];
$passed = paypal_vault_probe($db, 'test-close-gap');
settings_all(true);
$setupCall = $ppPosts('/v3/vault/setup-tokens')[0] ?? ['headers'=>[], 'body'=>''];
$setupBody = (array)json_decode((string)$setupCall['body'], true);
$saved = paypal_vault_verified() ?: [];
gap_check('(g) a pass saves when, which mode and a hash of the client id (never the id or the secret)', !empty($passed['ok']) && ($saved['env'] ?? '') === 'sandbox' && ($saved['client'] ?? '') === substr(hash('sha256', 'test-client-id'), 0, 16)
    && (string)($saved['at'] ?? '') !== '' && !str_contains((string)json_encode($saved), 'test-client') && ($passed['message'] ?? '') === 'PayPal saved payments check passed (sandbox keys). Smartship can now be offered in the United States.', json_encode($passed).' '.json_encode($saved));
gap_check('(g) the check asks PayPal for a merchant setup token, with a request id and the bearer token, and nothing else', ($setupBody['payment_source']['paypal']['usage_type'] ?? '') === 'MERCHANT'
    && ($setupBody['payment_source']['paypal']['experience_context']['return_url'] ?? '') === rtrim((string)app_url(), '/').'/m/account.php' && (bool)preg_match('/^[a-f0-9]{32}$/', $ppHeader($setupCall, 'PayPal-Request-Id'))
    && $ppHeader($setupCall, 'Authorization') === 'Bearer A21-close-gap-token' && count($ppPosts('/v2/checkout/orders')) === 0, json_encode($setupBody));

/* ---- (e) after the check ---- */
gap_check('(e) once checked, the United States renews by PayPal saved payments and Smartship is offered there; Nigeria still by Paystack', paypal_vault_ready() && smartship_renewal_method($us) === 'paypal' && smartship_offered($us)
    && smartship_route_phrase($us) === 'PayPal saved payments' && smartship_renewal_method($ng) === 'paystack' && smartship_offered($ng));
gap_env('PAYPAL_CLIENT_ID', 'another-client-id');
$otherClient = [paypal_vault_check_state(), smartship_offered($us)];
gap_env('PAYPAL_CLIENT_ID', 'test-client-id');
gap_env('PAYPAL_ENV', 'live');
$otherMode = [paypal_vault_check_state(), smartship_offered($us)];
gap_env('PAYPAL_ENV', 'sandbox');
gap_check('(e) keys for another PayPal app, or the other mode, need a new check: until then the United States is one-time only', $otherClient === ['stale', false] && $otherMode === ['stale', false] && paypal_vault_check_state() === 'current' && smartship_offered($us), json_encode([$otherClient, $otherMode]));
$usAfter = gap_between(gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=US', [], $usGuest)['body'], 'id="buyForm"', '</form>');
gap_check('(e) the product page now offers Subscribe & save in the United States', str_contains($usAfter, 'name="sub" value="1"') && str_contains($usAfter, 'Subscribe &amp; save 15%'), substr(strip_tags($usAfter), 0, 200));

/* ---- (h) what a PayPal order asks for ---- */
$pp['calls'] = [];
$withVault = paypal_create_order(30, 'GAPPP-REF-1', 'gappp-request-1', true);
$plain = paypal_create_order(30, 'GAPPP-REF-2', 'gappp-request-2');
$orderPosts = $ppPosts('/v2/checkout/orders');
$vaultBody = (array)json_decode((string)($orderPosts[0]['body'] ?? ''), true);
$plainBody = (array)json_decode((string)($orderPosts[1]['body'] ?? ''), true);
gap_check('(h) a Smartship order asks PayPal to save the PayPal account on success, for merchant-started renewals; a plain order never does', $withVault !== '' && $plain !== ''
    && ($vaultBody['payment_source']['paypal']['attributes']['vault'] ?? null) === ['store_in_vault'=>'ON_SUCCESS', 'usage_type'=>'MERCHANT', 'customer_type'=>'CONSUMER']
    && ($vaultBody['payment_source']['paypal']['experience_context']['return_url'] ?? '') === rtrim((string)app_url(), '/').'/m/checkout.php' && !array_key_exists('payment_source', $plainBody), json_encode([$vaultBody, $plainBody]));

/* ---- a signed-in United States buyer pays a Smartship bag with PayPal ---- */
$vaultId = 'VT'.strtoupper($run).'GAPPP';
$vaultCustomer = 'CUS'.strtoupper($run);
file_put_contents($stubDir.'/paypal-vault-id', $vaultId);
file_put_contents($stubDir.'/paypal-vault-customer', $vaultCustomer);
$users['ppus'] = ['id'=>'GAPPPUS'.strtoupper($run), 'email'=>'gappp-us-'.$run.'@example.test', 'password'=>'Gap-'.bin2hex(random_bytes(6))];
$ppHash = password_hash($users['ppus']['password'], PASSWORD_DEFAULT);
$insert = $db->prepare("INSERT INTO guest_registration (user_id,username,password,first_name,last_name,email,telephone,registration_date) VALUES (?,?,?,'Gap','Paypal',?,'',NOW())");
$insert->bind_param('ssss', $users['ppus']['id'], $users['ppus']['email'], $ppHash, $users['ppus']['email']);
$insert->execute();
$buyer = $login($users['ppus']);
gap_check('(fixture) the United States buyer signs in', ($buyer['__status'] ?? '') === '302');
unset($buyer['__status']);
$usFields = static fn(array $page, string $email, array $extra = []): array => $extra + ['csrf'=>$page['csrf'], 'checkout_token'=>$page['token'], 'country'=>'US', 'email'=>$email, 'fname'=>'Gap', 'lname'=>'Paypal',
    'address'=>'100 Main St', 'city'=>'Irving', 'state'=>'TX', 'zip'=>'75038', 'phone'=>'214555'.random_int(1000, 9999), 'method'=>'', 'shown_total'=>$page['shown_total'], 'shown_shipping'=>$page['shown_shipping']];
$usQuoteFor = static function () use ($base, &$buyer): array {
    $first = gap_page(gap_request('GET', $base.'/m/checkout.php', [], $buyer)['body']);
    return gap_request('POST', $base.'/m/checkout.php', ['csrf'=>$first['csrf'], 'act'=>'country', 'country'=>'US', 'state'=>'TX', 'city'=>'Irving', 'zip'=>'75038'], $buyer);
};
$buyerToken = $token(gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=US', [], $buyer));
gap_request('GET', $base.'/m/add.php?id='.GAP_SS_DAILY.'&sub=1&t='.rawurlencode($buyerToken), [], $buyer);
$ssCheckout = $usQuoteFor();
$ssQuote = gap_page($ssCheckout['body']);
gap_check('(i) a Smartship bag pays with a PayPal account only: no guest card, no Pay Later, and the page says renewals use the same PayPal account', $ssCheckout['status'] === 200 && str_contains($ssCheckout['body'], '&disable-funding=card,paylater"')
    && str_contains($ssCheckout['body'], 'Pay with your PayPal account. Smartship renews through the same PayPal account.') && !str_contains($ssCheckout['body'], 'any major card. No PayPal account needed.')
    && str_contains($ssCheckout['body'], esc('charged to your PayPal account, until you cancel.')) && $ssQuote['shown_total'] !== '', 'status '.$ssCheckout['status'].' '.$ssQuote['alert']);
$created = gap_request('POST', $base.'/m/paypal.php?action=create', $usFields($ssQuote, $users['ppus']['email'], ['smartship_consent'=>'1']), $buyer);
$createdJson = (array)json_decode($created['body'], true);
$ppOrderId = (string)($createdJson['id'] ?? '');
$stubCreate = $stubCalls('create'); $stubCreate = $stubCreate ? end($stubCreate) : [];
gap_check('(h) over the real page, the Smartship bag\'s PayPal order asks PayPal to save the PayPal account', $created['status'] === 200 && $ppOrderId !== '' && ($stubCreate['id'] ?? '') === $ppOrderId
    && ($stubCreate['store_in_vault'] ?? '') === 'ON_SUCCESS' && ($stubCreate['usage_type'] ?? '') === 'MERCHANT', $created['status'].' '.$created['body'].' '.json_encode($stubCreate));
$captured = gap_request('POST', $base.'/m/paypal.php?action=capture', ['csrf'=>$ssQuote['csrf'], 'order'=>$ppOrderId], $buyer);
$capturedJson = (array)json_decode($captured['body'], true);
$ppRef = (string)($capturedJson['ref'] ?? '');
$vaultRow = $db->query("SELECT user_id,authorization_code,signature,status,reusable,currency,source_order_ref FROM m_payment_authorizations WHERE provider='paypal' AND email=".gap_q($db, $users['ppus']['email']))->fetch_all(MYSQLI_ASSOC);
$ppSub = $db->query('SELECT id,payment_method,country_code,currency,status,user_id FROM m_subscriptions WHERE source_order_ref='.gap_q($db, $ppRef))->fetch_assoc() ?: [];
$ppSid = (int)($ppSub['id'] ?? 0);
gap_check('(a) once PayPal captures, the vault id is kept for that signed-in account (with PayPal\'s customer id) and the Smartship starts on PayPal in dollars', !empty($capturedJson['ok']) && $ppRef !== '' && count($vaultRow) === 1
    && ($vaultRow[0]['user_id'] ?? '') === $users['ppus']['id'] && ($vaultRow[0]['authorization_code'] ?? '') === $vaultId && ($vaultRow[0]['signature'] ?? '') === $vaultCustomer && ($vaultRow[0]['status'] ?? '') === 'active'
    && (int)($vaultRow[0]['reusable'] ?? 0) === 1 && ($vaultRow[0]['source_order_ref'] ?? '') === $ppRef && $ppSid > 0 && ($ppSub['payment_method'] ?? '') === 'paypal' && ($ppSub['country_code'] ?? '') === 'US' && ($ppSub['currency'] ?? '') === 'USD',
    $captured['status'].' '.$captured['body'].' '.json_encode($vaultRow).' '.json_encode($ppSub));
$ownPage = gap_request('GET', $base.'/m/subscription.php', [], $buyer);
gap_check('(a) the vault id never reaches the browser: not in the payment reply, not on the Smartship page, which says PayPal', !str_contains($captured['body'], $vaultId) && $ownPage['status'] === 200 && str_contains($ownPage['body'], 'id="sub-'.$ppSid.'"')
    && !str_contains($ownPage['body'], $vaultId) && !str_contains($ownPage['body'], $vaultCustomer), 'status '.$ownPage['status']);

/* a one-time bag from the same buyer: cards and Pay Later stay, and PayPal is never asked to save anything */
$oneToken = $token(gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=US', [], $buyer));
gap_request('GET', $base.'/m/add.php?id='.GAP_SS_DAILY.'&sub=0&t='.rawurlencode($oneToken), [], $buyer);
$oneCheckout = $usQuoteFor();
$oneQuote = gap_page($oneCheckout['body']);
gap_check('(i) a one-time bag keeps PayPal\'s card and Pay Later buttons and the usual words, with no dash in the note', $oneCheckout['status'] === 200 && !str_contains($oneCheckout['body'], 'disable-funding') && str_contains($oneCheckout['body'], 'securely with <b>PayPal</b> or any major card. No PayPal account needed.')
    && !str_contains($oneCheckout['body'], 'any major card &mdash;') && !str_contains($oneCheckout['body'], 'no account required') && !str_contains($oneCheckout['body'], 'Smartship renews through the same PayPal account.'), 'status '.$oneCheckout['status'].' '.$oneQuote['alert']);
$oneCreated = gap_request('POST', $base.'/m/paypal.php?action=create', $usFields($oneQuote, $users['ppus']['email']), $buyer);
$oneId = (string)(((array)json_decode($oneCreated['body'], true))['id'] ?? '');
$oneStub = $stubCalls('create'); $oneStub = $oneStub ? end($oneStub) : [];
gap_check('(h) the one-time bag\'s PayPal order carries no payment_source: nothing is saved', $oneCreated['status'] === 200 && $oneId !== '' && ($oneStub['id'] ?? '') === $oneId && ($oneStub['payment_source'] ?? true) === false && ($oneStub['store_in_vault'] ?? 'x') === '', $oneCreated['body'].' '.json_encode($oneStub));
gap_request('POST', $base.'/m/paypal.php?action=cancel', ['csrf'=>$oneQuote['csrf'], 'order'=>$oneId], $buyer);

/* ---- (e) one payment route per country, for a Smartship started from the account page ---- */
$ppActor = ['owner_kind'=>'customer', 'email'=>$users['ppus']['email'], 'user_id'=>$users['ppus']['id']];
$ppProfile = static fn(string $code): array => ['country_code'=>$code, 'email'=>$users['ppus']['email'], 'name'=>'Gap Paypal', 'phone'=>'2145550100', 'address'=>'100 Main St, Irving, TX 75038'];
$usBank = smartship_create($db, $ppActor, [['product_id'=>GAP_SS_DAILY, 'qty'=>1]], 'bank_transfer', date('Y-m-d', strtotime('+10 days')), $ppProfile('US'));
$ngPaypal = smartship_create($db, $ppActor, [['product_id'=>GAP_SS_DAILY, 'qty'=>1]], 'paypal', date('Y-m-d', strtotime('+10 days')), $ppProfile('NG'));
gap_check('(e) a United States Smartship cannot renew by bank transfer and a Nigerian one cannot renew by PayPal', empty($usBank['ok']) && ($usBank['message'] ?? '') === 'That way of paying is not offered for Smartship in '.(string)($us['name'] ?? '').'.'
    && empty($ngPaypal['ok']) && ($ngPaypal['message'] ?? '') === 'That way of paying is not offered for Smartship in '.(string)($ng['name'] ?? '').'.' && (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_subscriptions WHERE email='.gap_q($db, $users['ppus']['email'])) === 1, json_encode([$usBank, $ngPaypal]));

/* ---- (b) a renewal paid by the saved PayPal ---- */
$ppRow = smartship_subscription($db, $ppSid) ?: [];
$renewAt = substr((string)($ppRow['next_run_at'] ?? ''), 0, 10);
$expectTotal = $ppRow ? (float)smartship_build_totals($db, $ppRow)['total'] : -1.0;
$pp['order'] = 'completed'; $pp['calls'] = [];
$renewed = smartship_run_one($db, $ppSid, $renewAt.' 08:00:00');
$renewPosts = $ppPosts('/v2/checkout/orders');
$renewBody = (array)json_decode((string)($renewPosts[0]['body'] ?? ''), true);
$renewIntent = $ppIntent((string)($renewed['order_ref'] ?? ''));
$renewOrder = $db->query('SELECT payment_status,source,payment_provider,currency FROM m_orders WHERE ref='.gap_q($db, (string)($renewed['order_ref'] ?? '')))->fetch_assoc() ?: [];
gap_check('(b) the renewal posts one CAPTURE order paid by the vault id, for the renewal total, under the intent\'s idempotency key and its intent ref', ($renewed['code'] ?? '') === 'renewed' && count($renewPosts) === 1
    && ($renewBody['intent'] ?? '') === 'CAPTURE' && ($renewBody['payment_source'] ?? null) === ['paypal'=>['vault_id'=>$vaultId]] && ($renewBody['purchase_units'][0]['amount'] ?? null) === ['currency_code'=>'USD', 'value'=>number_format($expectTotal, 2, '.', '')]
    && ($renewBody['purchase_units'][0]['reference_id'] ?? '') === ($renewed['order_ref'] ?? 'none') && ($renewBody['purchase_units'][0]['custom_id'] ?? '') === ($renewIntent['intent_ref'] ?? 'none')
    && $ppHeader($renewPosts[0] ?? ['headers'=>[]], 'PayPal-Request-Id') === ($renewIntent['idempotency_key'] ?? 'none') && $ppHeader($renewPosts[0] ?? ['headers'=>[]], 'Prefer') === 'return=representation', json_encode($renewed).' '.json_encode($renewBody));
gap_check('(b) it settles as a paid Smartship order through PayPal, starts no second Smartship and adds no second saved PayPal', ($renewIntent['status'] ?? '') === 'captured' && ($renewOrder['payment_status'] ?? '') === 'captured' && ($renewOrder['source'] ?? '') === 'smartship'
    && ($renewOrder['payment_provider'] ?? '') === 'paypal' && ($renewOrder['currency'] ?? '') === 'USD' && (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_subscriptions WHERE email='.gap_q($db, $users['ppus']['email'])) === 1
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_payment_authorizations WHERE provider='paypal' AND email=".gap_q($db, $users['ppus']['email'])) === 1, json_encode($renewIntent).' '.json_encode($renewOrder));

/* ---- (c) PayPal refuses the renewal ---- */
$ppRow = smartship_subscription($db, $ppSid) ?: [];
$declineAt = substr((string)($ppRow['next_run_at'] ?? ''), 0, 10);
$pp['order'] = 'declined'; $pp['calls'] = [];
$declined = smartship_run_one($db, $ppSid, $declineAt.' 08:00:00');
$declinedIntent = $db->query('SELECT status,failure_code FROM m_payment_intents WHERE customer_snapshot LIKE '.gap_q($db, '%'.$users['ppus']['email'].'%').' ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: [];
$retryMail = (string)gap_scalar($db, "SELECT html FROM m_email_queue WHERE flow='account_smartship_retry' AND to_email=".gap_q($db, $users['ppus']['email']).' ORDER BY id DESC LIMIT 1');
gap_check('(c) a refused renewal (422) fails the payment, schedules the retry and tells the buyer it was their PayPal account, not a card', ($declined['code'] ?? '') === 'retry_scheduled' && ($declined['error'] ?? '') === 'paypal_declined' && count($ppPosts('/v2/checkout/orders')) === 1
    && ($declinedIntent['status'] ?? '') === 'failed' && ($declinedIntent['failure_code'] ?? '') === 'paypal_declined' && preg_match('~We tried to charge \S+ to your PayPal account for your Smartship on [A-Z][a-z]{2} \d{1,2}, \d{4} and the payment did not go through\. Nothing was charged\.~', $retryMail) === 1
    && str_contains($retryMail, 'Check the payment method in your PayPal account.') && !str_contains($retryMail, 'charge your card'), json_encode($declined).' '.json_encode($declinedIntent));

/* ---- (d) no answer in time: never charged twice ---- */
$ppRow = smartship_subscription($db, $ppSid) ?: [];
$timeoutAt = substr((string)($ppRow['next_run_at'] ?? ''), 0, 10);
$pp['order'] = 'timeout'; $pp['calls'] = [];
$waiting = smartship_run_one($db, $ppSid, $timeoutAt.' 08:00:00');
$pendingRef = (string)($waiting['order_ref'] ?? '');
$pendingIntent = $ppIntent($pendingRef);
$stillWaiting = smartship_run_one($db, $ppSid, date('Y-m-d', strtotime($timeoutAt.' +1 day')).' 09:00:00');
gap_check('(d) PayPal not answering (504) leaves the renewal waiting, and the next run posts nothing to PayPal', ($waiting['code'] ?? '') === 'pending_confirmation' && $pendingRef !== '' && ($pendingIntent['status'] ?? '') === 'initiating' && array_key_exists('provider_order_id', $pendingIntent) && $pendingIntent['provider_order_id'] === null
    && ($stillWaiting['code'] ?? '') === 'pending_confirmation' && ($stillWaiting['order_ref'] ?? '') === $pendingRef && count($ppPosts('/v2/checkout/orders')) === 1, json_encode([$waiting, $stillWaiting, $pendingIntent]));
$lateOrderId = 'VR'.strtoupper(bin2hex(random_bytes(7)));
$captureEvent = ['id'=>'WH-GAPPP-'.strtoupper(bin2hex(random_bytes(6))), 'event_type'=>'PAYMENT.CAPTURE.COMPLETED', 'resource_type'=>'capture', 'create_time'=>gmdate('Y-m-d\TH:i:s\Z'),
    'resource'=>['id'=>'CAP'.strtoupper(bin2hex(random_bytes(7))), 'status'=>'COMPLETED', 'amount'=>['currency_code'=>'USD', 'value'=>number_format((float)($pendingIntent['expected_amount'] ?? 0), 2, '.', '')], 'final_capture'=>true,
        'custom_id'=>(string)($pendingIntent['intent_ref'] ?? ''), 'payee'=>['email_address'=>'merchant@example.test', 'merchant_id'=>'MERCHANT-TEST'], 'supplementary_data'=>['related_ids'=>['order_id'=>$lateOrderId]]]];
$lateHook = $ppWebhook($captureEvent, 'stub-valid-signature');
$lateIntent = $ppIntent($pendingRef);
gap_check('(d) PayPal\'s capture webhook finds the renewal by its custom_id and settles it', $lateHook['status'] === 200 && ($lateHook['json']['action'] ?? '') === 'settled' && ($lateHook['json']['ref'] ?? '') === $pendingRef
    && ($lateIntent['status'] ?? '') === 'captured' && ($lateIntent['provider_order_id'] ?? '') === $lateOrderId, $lateHook['status'].' '.$lateHook['body'].' '.json_encode($lateIntent));
$counted = smartship_run_one($db, $ppSid, date('Y-m-d', strtotime($timeoutAt.' +2 days')).' 10:00:00');
$ppRow = smartship_subscription($db, $ppSid) ?: [];
gap_check('(d) the run after that counts the renewal as paid, without posting to PayPal again, and moves to the next delivery', ($counted['code'] ?? '') === 'renewed' && ($counted['order_ref'] ?? '') === $pendingRef && count($ppPosts('/v2/checkout/orders')) === 1
    && strtotime((string)($ppRow['next_run_at'] ?? '')) > strtotime($timeoutAt.' +20 days') && (int)($ppRow['failure_count'] ?? -1) === 0, json_encode($counted).' '.($ppRow['next_run_at'] ?? ''));

/* ---- the admin pages, for (d2) and (g): a child PHP process with a named admin operator, PayPal answered by the stand-in ---- */
$ppOperators = (string)json_encode([['id'=>'OP-GAPPP-ADMIN', 'email'=>'op-gappp-admin@example.test', 'password_hash'=>password_hash('gappp-operator', PASSWORD_BCRYPT, ['cost'=>4]), 'role'=>'admin']], JSON_UNESCAPED_SLASHES);
$ppCsrf = 'close-gap-paypal-admin-csrf';
$ppAdmin = static function (string $page, array $post = [], array $get = []) use ($ppOperators, $ppCsrf, $stubDir): array {
    $root = dirname(__DIR__);
    $payload = base64_encode((string)json_encode(['root'=>$root, 'file'=>$root.'/'.$page, 'script'=>'/'.$page, 'post'=>$post, 'get'=>$get, 'method'=>$post ? 'POST' : 'GET',
        'session'=>['m_admin'=>1, 'm_admin_last_seen'=>time(), 'm_admin_authenticated_at'=>time(), 'm_admin_operator_id'=>'OP-GAPPP-ADMIN', 'm_admin_role'=>'admin',
            'm_admin_email'=>'op-gappp-admin@example.test', 'm_admin_session_version'=>1, 'm_csrf'=>$ppCsrf]]));
    $code = <<<'PHP'
$s = json_decode(base64_decode($argv[1]), true);
$_SERVER['REQUEST_METHOD'] = $s['method']; $_SERVER['SCRIPT_NAME'] = $s['script']; $_SERVER['PHP_SELF'] = $s['script']; $_SERVER['REQUEST_URI'] = $s['script'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $s['get']; $_POST = $s['post'];
require $s['root'].'/tests/fixtures/checkout_gateway_stub.php';
require $s['root'].'/m/inc/lib.php';
foreach ($s['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($s['file']));
require $s['file'];
PHP;
    $env = array_merge(getenv(), ['APP_ENV'=>'test', 'ADMIN_OPERATORS_JSON'=>$ppOperators, 'CHECKOUT_STUB_DIR'=>$stubDir]);
    $errorFile = (string)tempnam(sys_get_temp_dir(), 'gappp');
    $process = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-r', $code, '--', $payload], [0=>['pipe', 'r'], 1=>['pipe', 'w'], 2=>['file', $errorFile, 'w']], $pipes, $root, $env);
    if (!is_resource($process)) return ['', 'could not start php'];
    fclose($pipes[0]);
    $output = (string)stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    proc_close($process);
    $errors = (string)file_get_contents($errorFile);
    @unlink($errorFile);
    return [$output, $errors];
};

/* ---- (d2) no answer, and the checkout expires before any capture arrives: never charged again, flagged for a person ---- */
/* payment_release_expired_intents() fails an expired PayPal renewal (failed, intent_expired) without asking PayPal, and a
   renewal whose create call got no answer may have been charged: the next run must not charge the saved PayPal again */
$ppRow = smartship_subscription($db, $ppSid) ?: [];
$expireAt = substr((string)($ppRow['next_run_at'] ?? ''), 0, 10);
$pp['order'] = 'timeout'; $pp['calls'] = [];
$unanswered = smartship_run_one($db, $ppSid, $expireAt.' 08:00:00');
$unansweredRef = (string)($unanswered['order_ref'] ?? '');
gap_sql($db, 'UPDATE m_payment_intents SET expires_at=NOW()-INTERVAL 1 MINUTE WHERE order_ref='.gap_q($db, $unansweredRef));
payment_release_expired_intents(200);
$expiredIntent = $ppIntent($unansweredRef);
$pp['order'] = 'completed';
$afterExpiry = smartship_run_one($db, $ppSid, date('Y-m-d', strtotime($expireAt.' +1 day')).' 09:00:00');
$againAfter = smartship_run_one($db, $ppSid, date('Y-m-d', strtotime($expireAt.' +2 days')).' 09:00:00');
gap_check('(d2) PayPal never answered and the renewal expired (failed, intent_expired): the next runs charge the saved PayPal nothing', $unansweredRef !== '' && ($unanswered['code'] ?? '') === 'pending_confirmation'
    && ($expiredIntent['status'] ?? '') === 'failed' && ($expiredIntent['failure_code'] ?? '') === 'intent_expired'
    && ($afterExpiry['code'] ?? '') === 'pending_confirmation' && ($afterExpiry['order_ref'] ?? '') === $unansweredRef && ($againAfter['code'] ?? '') === 'pending_confirmation'
    && count($ppPosts('/v2/checkout/orders')) === 1, json_encode([$unanswered, $expiredIntent, $afterExpiry, $againAfter]));
$flaggedIntent = $ppIntent($unansweredRef);
$flagRun = $db->query('SELECT outcome,order_ref,error FROM m_smartship_runs WHERE id='.(int)($afterExpiry['run_id'] ?? 0))->fetch_assoc() ?: [];
gap_check('(d2) it waits for a person: the payment moves to Payments to review (renewal_result_unknown) and the run is marked manual_review', !empty($afterExpiry['needs_review'])
    && ($flaggedIntent['status'] ?? '') === 'manual_review' && ($flaggedIntent['failure_code'] ?? '') === 'renewal_result_unknown' && ($flagRun['outcome'] ?? '') === 'manual_review'
    && ($flagRun['order_ref'] ?? '') === $unansweredRef && smartship_needs_review_ref($db, $ppSid) === $unansweredRef, json_encode([$flaggedIntent, $flagRun]));
[$ssQueue, $ssQueueErr] = $ppAdmin('m/admin/subscriptions.php', [], ['f' => 'failed']);
$ssQueueRow = gap_between($ssQueue, $users['ppus']['email'], '</tr>');
[$reviewPage, $reviewPageErr] = $ppAdmin('m/admin/payment-review.php');
gap_check('(d2) Admin > Smartship lists it in the failed queue with "payment needs review" and a link to Payments to review, which explains it', $ssQueueRow !== '' && str_contains($ssQueueRow, 'payment needs review')
    && str_contains($ssQueueRow, $unansweredRef) && str_contains($ssQueueRow, 'href="/m/admin/payment-review.php"')
    && str_contains($reviewPage, (string)($flaggedIntent['intent_ref'] ?? 'none')) && str_contains($reviewPage, 'A Smartship renewal sent to PayPal got no answer'), substr(trim(strip_tags($ssQueueErr.' '.$reviewPageErr.' '.$ssQueueRow)), 0, 300));
$lateOrderId2 = 'VR'.strtoupper(bin2hex(random_bytes(7)));
$lateEvent2 = ['id'=>'WH-GAPPP-'.strtoupper(bin2hex(random_bytes(6))), 'event_type'=>'PAYMENT.CAPTURE.COMPLETED', 'resource_type'=>'capture', 'create_time'=>gmdate('Y-m-d\TH:i:s\Z'),
    'resource'=>['id'=>'CAP'.strtoupper(bin2hex(random_bytes(7))), 'status'=>'COMPLETED', 'amount'=>['currency_code'=>'USD', 'value'=>number_format((float)($flaggedIntent['expected_amount'] ?? 0), 2, '.', '')], 'final_capture'=>true,
        'custom_id'=>(string)($flaggedIntent['intent_ref'] ?? ''), 'payee'=>['email_address'=>'merchant@example.test', 'merchant_id'=>'MERCHANT-TEST'], 'supplementary_data'=>['related_ids'=>['order_id'=>$lateOrderId2]]]];
$lateHook2 = $ppWebhook($lateEvent2, 'stub-valid-signature');
gap_check('(d2) a capture that arrives after that lands in manual review: no order is settled and nothing is charged', $lateHook2['status'] === 202 && ($lateHook2['json']['action'] ?? '') === 'manual_review'
    && ($ppIntent($unansweredRef)['status'] ?? '') === 'manual_review' && (string)gap_scalar($db, 'SELECT payment_status FROM m_orders WHERE ref='.gap_q($db, $unansweredRef)) !== 'captured'
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_payment_events WHERE provider='paypal' AND event_id=".gap_q($db, $lateEvent2['id'])." AND outcome='manual_review'") === 1, $lateHook2['status'].' '.$lateHook2['body']);
/* the person checks PayPal and closes it: only then does the Smartship renew again */
[$closedPage] = $ppAdmin('m/admin/payment-review.php', ['csrf'=>$ppCsrf, 'intent_id'=>(string)gap_scalar($db, 'SELECT id FROM m_payment_intents WHERE order_ref='.gap_q($db, $unansweredRef)), 'reason'=>'Checked PayPal: refunded the late capture, renewal can run again']);
$pp['calls'] = [];
$afterClose = smartship_run_one($db, $ppSid, date('Y-m-d', strtotime($expireAt.' +3 days')).' 09:00:00');
[$ssAfter] = $ppAdmin('m/admin/subscriptions.php', [], ['f' => 'failed']);
gap_check('(d2) once a person closes it in Payments to review, the next run charges the saved PayPal once and the flag is gone', str_contains($closedPage, 'Closed '.(string)($flaggedIntent['intent_ref'] ?? 'none'))
    && ($ppIntent($unansweredRef)['status'] ?? '') === 'review_closed' && ($afterClose['code'] ?? '') === 'renewed' && count($ppPosts('/v2/checkout/orders')) === 1
    && smartship_needs_review_ref($db, $ppSid) === '' && !str_contains(gap_between($ssAfter, $users['ppus']['email'], '</tr>'), 'payment needs review')
    && (string)gap_scalar($db, "SELECT outcome FROM m_smartship_runs WHERE subscription_id={$ppSid} AND order_ref=".gap_q($db, $unansweredRef)." ORDER BY id ASC LIMIT 1") === 'failed', json_encode($afterClose));

/* ---- (f) the vault webhooks ---- */
$tokenEvent = static fn(string $type, array $resource): array => ['id'=>'WH-GAPPP-'.strtoupper(bin2hex(random_bytes(6))), 'event_type'=>$type, 'resource_type'=>'payment_token', 'create_time'=>gmdate('Y-m-d\TH:i:s\Z'), 'resource'=>$resource];
$vaultStatus = static fn(): string => (string)gap_scalar($db, "SELECT GROUP_CONCAT(status ORDER BY id) FROM m_payment_authorizations WHERE provider='paypal' AND email=".gap_q($db, $users['ppus']['email']));
$forged = $ppWebhook($tokenEvent('VAULT.PAYMENT-TOKEN.DELETED', ['id'=>$vaultId]), 'forged-signature');
gap_check('(f) a vault webhook with a forged signature is refused and changes nothing', $forged['status'] === 401 && $vaultStatus() === 'active', $forged['status'].' '.$vaultStatus());
gap_sql($db, "DELETE FROM m_payment_authorizations WHERE provider='paypal' AND email=".gap_q($db, $users['ppus']['email']));   /* as if the capture reply had not named the vault */
$createdHook = $ppWebhook($tokenEvent('VAULT.PAYMENT-TOKEN.CREATED', ['id'=>$vaultId, 'customer'=>['id'=>$vaultCustomer], 'metadata'=>['order_id'=>$ppOrderId],
    'payment_source'=>['paypal'=>['email_address'=>'buyer@example.test', 'usage_type'=>'MERCHANT']]]), 'stub-valid-signature');
$restored = $db->query("SELECT user_id,authorization_code,signature,status,source_order_ref FROM m_payment_authorizations WHERE provider='paypal' AND email=".gap_q($db, $users['ppus']['email']))->fetch_assoc() ?: [];
gap_check('(f) VAULT.PAYMENT-TOKEN.CREATED for a paid Smartship order keeps the token for that order\'s signed-in buyer', $createdHook['status'] === 200 && ($createdHook['json']['action'] ?? '') === 'stored' && ($restored['user_id'] ?? '') === $users['ppus']['id']
    && ($restored['authorization_code'] ?? '') === $vaultId && ($restored['signature'] ?? '') === $vaultCustomer && ($restored['status'] ?? '') === 'active' && ($restored['source_order_ref'] ?? '') === $ppRef, $createdHook['status'].' '.$createdHook['body'].' '.json_encode($restored));
$deletedHook = $ppWebhook($tokenEvent('VAULT.PAYMENT-TOKEN.DELETED', ['id'=>$vaultId]), 'stub-valid-signature');
$ppRow = smartship_subscription($db, $ppSid) ?: [];
$pp['order'] = 'completed'; $pp['calls'] = [];
$afterRevoke = smartship_run_one($db, $ppSid, substr((string)($ppRow['next_run_at'] ?? ''), 0, 10).' 08:00:00');
gap_check('(f) VAULT.PAYMENT-TOKEN.DELETED revokes it, and the next renewal posts nothing to PayPal', $deletedHook['status'] === 200 && ($deletedHook['json']['action'] ?? '') === 'revoked' && $vaultStatus() === 'revoked' && paypal_vault_for($db, $users['ppus']['id']) === null
    && ($afterRevoke['code'] ?? '') === 'retry_scheduled' && ($afterRevoke['error'] ?? '') === 'no_saved_paypal' && count($ppPosts('/v2/checkout/orders')) === 0, $deletedHook['body'].' '.json_encode($afterRevoke));
$noSaved = gap_request('GET', $base.'/m/subscription.php', [], $buyer);
gap_check('(f) with no saved PayPal the account page explains how to start a Smartship instead of offering a form', $noSaved['status'] === 200 && str_contains($noSaved['body'], 'Smartship renews through your PayPal account. To start one, choose Subscribe &amp; save on a <a href="/m/shop.php">product page</a> and pay with PayPal while signed in.')
    && !str_contains($noSaved['body'], '<option value="paypal" selected>Saved PayPal</option>'), 'status '.$noSaved['status']);

/* ---- (a) PayPal takes a Smartship payment but saves nothing: the order stays one-time and the buyer is told ---- */
touch($stubDir.'/paypal-vault-not-saved');
$subsBefore = (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_subscriptions WHERE email='.gap_q($db, $users['ppus']['email']));
$againToken = $token(gap_request('GET', $base.'/m/product.php?id='.GAP_SS_DAILY.'&shop_country=US', [], $buyer));
gap_request('GET', $base.'/m/add.php?id='.GAP_SS_DAILY.'&sub=1&t='.rawurlencode($againToken), [], $buyer);
$againQuote = gap_page($usQuoteFor()['body']);
$againCreated = gap_request('POST', $base.'/m/paypal.php?action=create', $usFields($againQuote, $users['ppus']['email'], ['smartship_consent'=>'1']), $buyer);
$againId = (string)(((array)json_decode($againCreated['body'], true))['id'] ?? '');
$earlyToken = $ppWebhook($tokenEvent('VAULT.PAYMENT-TOKEN.CREATED', ['id'=>'VTEARLY'.strtoupper($run), 'customer'=>['id'=>$vaultCustomer], 'metadata'=>['order_id'=>$againId]]), 'stub-valid-signature');
gap_check('(f) a VAULT.PAYMENT-TOKEN.CREATED that arrives before its order is captured is answered 503, so PayPal sends it again, and keeps nothing yet', $againId !== '' && $earlyToken['status'] === 503
    && ($earlyToken['json']['action'] ?? '') === 'retry' && paypal_vault_for($db, $users['ppus']['id']) === null, $earlyToken['status'].' '.$earlyToken['body']);
$againCaptured = gap_request('POST', $base.'/m/paypal.php?action=capture', ['csrf'=>$againQuote['csrf'], 'order'=>$againId], $buyer);
$againRef = (string)(((array)json_decode($againCaptured['body'], true))['ref'] ?? '');
$notStartedMail = (string)gap_scalar($db, "SELECT html FROM m_email_queue WHERE flow='account_smartship_not_started' AND to_email=".gap_q($db, $users['ppus']['email']).' ORDER BY id DESC LIMIT 1');
gap_check('(a) when PayPal saves nothing, the order is paid one-time, no Smartship starts (no bank transfer in the United States) and the buyer is told', $againId !== '' && $againRef !== ''
    && (string)gap_scalar($db, 'SELECT payment_status FROM m_orders WHERE ref='.gap_q($db, $againRef)) === 'captured' && (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_subscriptions WHERE source_order_ref='.gap_q($db, $againRef)) === 0
    && (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_subscriptions WHERE email='.gap_q($db, $users['ppus']['email'])) === $subsBefore && paypal_vault_for($db, $users['ppus']['id']) === null
    && str_contains($notStartedMail, 'We could not save your PayPal for Smartship, so this order was one-time. You can start Smartship again from your account.'), $againCreated['body'].' '.$againCaptured['body'].' '.substr(strip_tags($notStartedMail), 0, 200));
@unlink($stubDir.'/paypal-vault-not-saved');

/* ---- (g) the admin pages (the $ppAdmin helper is defined above, before (d2)) ---- */
gap_setting($db, 'payments.paypal_vault_verified', null);
[$settingsBefore, $settingsErr] = $ppAdmin('m/admin/payment-settings.php');
gap_check('(g) Admin > Payment settings: not checked yet, the United States one-time only, and the check button', str_contains($settingsBefore, '<span class="apill warn">not checked</span> The United States is offered one-time purchase only until this check passes.')
    && str_contains($settingsBefore, '<input type="hidden" name="act" value="paypal_vault_check">') && str_contains($settingsBefore, 'Check PayPal saved payments</button>') && !str_contains($settingsBefore, 'test-client-secret'), substr(trim(strip_tags($settingsErr)), 0, 300));
[$settingsPost, $postErr] = $ppAdmin('m/admin/payment-settings.php', ['csrf'=>$ppCsrf, 'act'=>'paypal_vault_check']);
settings_all(true);
[$settingsAfter] = $ppAdmin('m/admin/payment-settings.php');
gap_check('(g) pressing the button asks PayPal, says it passed, saves it, and the row shows when and with which keys', str_contains($settingsPost, 'PayPal saved payments check passed (sandbox keys). Smartship can now be offered in the United States.') && paypal_vault_check_state() === 'current'
    && (string)(paypal_vault_verified()['at'] ?? '') !== '' && str_contains($settingsAfter, '<span class="apill ok">checked</span> on '.esc((string)(paypal_vault_verified()['at'] ?? 'none')).' with the sandbox keys.') && count($stubCalls('setup-token')) >= 1, substr(trim(strip_tags($postErr)), 0, 300));
[$switchesPage, $switchesErr] = $ppAdmin('m/admin/switches.php');
[$readinessPage, $readinessErr] = $ppAdmin('m/admin/readiness.php');
gap_check('(g) Admin > Switches says how each country renews, and the launch checklist checks a route per country and the scheduler', str_contains($switchesPage, esc((string)($us['name'] ?? '')).': PayPal saved payments.') && str_contains($switchesPage, esc((string)($ng['name'] ?? '')).': Paystack saved card.')
    && str_contains($readinessPage, 'Renewal route for each enabled country') && str_contains($readinessPage, 'Scheduler ran in the last hour'), substr(trim(strip_tags($switchesErr.' '.$readinessErr)), 0, 300));
[$smartshipAdmin, $smartshipAdminErr] = $ppAdmin('m/admin/subscriptions.php');
$ppAdminRow = gap_between($smartshipAdmin, $users['ppus']['email'], '</tr>');
gap_check('(g) Admin > Smartship names the PayPal Smartship as paid by PayPal saved payments, not Paystack', $ppAdminRow !== '' && str_contains($ppAdminRow, 'PayPal saved payments') && !str_contains($ppAdminRow, 'Paystack'), substr(trim(strip_tags($smartshipAdminErr ?: $ppAdminRow)), 0, 300));
paypal_http_set(null);

/* ---- clean up ---- */
if (is_resource($server)) { proc_terminate($server); proc_close($server); }
foreach ((array)glob($stubDir.'/*') as $file) @unlink((string)$file);
@rmdir($stubDir);
$sr = $db->query('SELECT token_key FROM m_checkout_submissions'); while ($sr && ($row = $sr->fetch_row())) if (!isset($submissionsBefore[(string)$row[0]])) $db->query('DELETE FROM m_checkout_submissions WHERE token_key='.gap_q($db, (string)$row[0]));
foreach ($zonesBefore as $zoneId => $active) $db->query('UPDATE m_shipping_zones SET active='.(int)$active.' WHERE id='.(int)$zoneId);
if ($createdUsers) $db->query('DROP TABLE guest_registration');
else foreach ($users as $user) $db->query('DELETE FROM guest_registration WHERE user_id='.gap_q($db, $user['id']));
$ppCleanup();
gap_check('(cleanup) the smartship paypal rows are gone', (int)gap_scalar($db, "SELECT COUNT(*) FROM m_payment_intents WHERE customer_snapshot LIKE '%gappp-%@example.test%'") === 0 && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_payment_authorizations WHERE email LIKE 'gappp-%@example.test'") === 0);
$ssCleanup();
gap_restore($db);

/* ================================================== admin rbac ================================================== */
echo "-- admin rbac\n";
/* Render one admin page (path under m/) in its own PHP process as a signed-in operator: the real admin_guard(), role
   routes, page lists, country limits and CSRF. PHP warnings and fatals are written into the output with a PHP-ERROR /
   PHP-FATAL marker. */
function gap_rb_page(string $path, array $get, array $post, array $session, bool $validCsrf = true): string
{
    $root = dirname(__DIR__);
    $config = base64_encode((string)json_encode(['root' => $root, 'page' => $root.'/m/'.$path, 'script' => '/m/'.$path, 'get' => $get, 'post' => $post,
        'session' => $session, 'csrf' => $validCsrf], JSON_UNESCAPED_SLASHES));
    $code = <<<'PHP'
putenv('APP_ENV=test');
error_reporting(E_ALL);
set_error_handler(static function (int $no, string $message, string $file, int $line): bool { echo PHP_EOL.'PHP-ERROR: '.$message.' @ '.basename($file).':'.$line.PHP_EOL; return true; });
register_shutdown_function(static function (): void { $e = error_get_last(); if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) echo PHP_EOL.'PHP-FATAL: '.$e['message'].' @ '.basename($e['file']).':'.$e['line'].PHP_EOL; });
$c = json_decode(base64_decode($argv[1]), true);
$_GET = $c['get']; $_POST = $c['post']; $_REQUEST = $_GET + $_POST;
$_SERVER['REQUEST_METHOD'] = $c['post'] ? 'POST' : 'GET';
$_SERVER['SCRIPT_NAME'] = $c['script']; $_SERVER['PHP_SELF'] = $c['script']; $_SERVER['REQUEST_URI'] = $c['script'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
require $c['root'].'/m/inc/auth.php';
foreach ($c['session'] as $k => $v) $_SESSION[$k] = $v;
if ($c['post']) $_POST['csrf'] = $c['csrf'] ? csrf_token() : 'not-the-token';
chdir(dirname($c['page']));
try { require $c['page']; } catch (Throwable $e) { echo PHP_EOL.'PHP-FATAL: '.get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine().PHP_EOL; }
PHP;
    $out = [];
    exec(escapeshellarg(PHP_BINARY).' -d display_errors=0 -r '.escapeshellarg($code).' '.escapeshellarg($config).' 2>&1', $out);
    return implode(PHP_EOL, $out);
}
function gap_rb_clean(string $html): bool { return $html !== '' && preg_match('/PHP-(ERROR|FATAL)|Fatal error|Warning:|Notice:|Deprecated:/', $html) !== 1; }
function gap_rb_snip(string $html): string {
    if (preg_match('/PHP-(ERROR|FATAL)[^\r\n]*/', $html, $m)) return $m[0];
    $text = trim((string)preg_replace('/\s+/', ' ', strip_tags($html)));
    return $text === '' ? '(no output)' : substr($text, 0, 300);
}

$rb = strtoupper(bin2hex(random_bytes(3)));
$rbOrderNg = 'GAPRBNG'.$rb; $rbOrderUs = 'GAPRBUS'.$rb;
$rbMemberNg = 'GAPRB-NG-'.$rb; $rbMemberUs = 'GAPRB-US-'.$rb;
$rbOps = ['admin' => 'OP-GAPRB-ADM-'.$rb, 'fin' => 'OP-GAPRB-FIN-'.$rb, 'ship' => 'OP-GAPRB-SHIP-'.$rb, 'admng' => 'OP-GAPRB-ADMNG-'.$rb];
$rbCleanup = static function () use ($db): void {
    foreach (["DELETE FROM m_order_state_events WHERE order_ref LIKE 'GAPRB%'", "DELETE FROM m_financial_actions WHERE order_ref LIKE 'GAPRB%'", "DELETE FROM m_orders WHERE ref LIKE 'GAPRB%'",
              "DELETE FROM m_compensation_payout_requests WHERE request_ref LIKE 'GAPRB-%'", "DELETE FROM m_member_profiles WHERE member_id LIKE 'GAPRB-%'",
              "DELETE FROM m_payout_requests WHERE request_ref LIKE 'GAPRB-%'", "DELETE FROM m_member_audit WHERE operator_id LIKE 'OP-GAPRB-%' OR subject_id LIKE 'OP-GAPRB-%'",
              "DELETE FROM m_member_audit WHERE subject_type='team' AND subject_id IN (SELECT id FROM (SELECT id FROM m_admin_teams WHERE name LIKE 'GAPRB %') t)",
              "DELETE FROM m_member_audit WHERE action='signin_failed' AND detail_json LIKE '%gaprb-stranger-%'", "DELETE FROM m_settings_audit WHERE setting_key='ops.gaprb_audit_probe'",
              "DELETE FROM m_admin_teams WHERE name LIKE 'GAPRB %'", "DELETE FROM m_admin_operators WHERE operator_id LIKE 'OP-GAPRB-%'",
              "DELETE FROM m_rank_overrides WHERE participant_id LIKE 'GAPRB-%'", "DELETE FROM m_rank_status WHERE participant_id LIKE 'GAPRB-%'",
              "DELETE FROM m_people WHERE legacy_distributor_id LIKE 'GAPRB-%'", "DELETE FROM m_compensation_plan_versions WHERE plan_version LIKE 'gaprb-plan-%'"] as $sql) @$db->query($sql);
};
$rbCleanup();
gap_env('ADMIN_OPERATORS_JSON', null);
gap_env('PAYOUTS_ENABLED', '1');
gap_check('(fixture) migration 075: the teams table and the team column exist', members_team_ready($db)
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='m_admin_teams' AND column_name IN ('name','role','warehouse_scope','page_permissions','country_scope','status')") === 6);
gap_check('(fixture) Nigeria and the United States are in Countries & rates', members_valid_country($db, 'NG') && members_valid_country($db, 'US'));

/* operators: an admin, a finance operator limited to Nigeria, a viewer who will join a team, an admin with NG ticked */
foreach ([['admin', 'admin', ''], ['fin', 'finance', 'NG'], ['ship', 'viewer', ''], ['admng', 'admin', 'NG']] as [$key, $role, $scope]) {
    $id = $rbOps[$key]; $email = strtolower($id).'@example.test';
    $st = $db->prepare("INSERT INTO m_admin_operators (operator_id,email,password_hash,role,warehouse_scope,status,mfa_secret_encrypted,session_version,invited_by,country_scope) VALUES (?,?,'set',?,'','active','',1,'test-close-gap',?)");
    $st->bind_param('ssss', $id, $email, $role, $scope); $st->execute();
}
$rbSession = static function (string $operatorId) use ($db): array {
    members_operator_row($db, $operatorId, true);
    $r = $db->query('SELECT operator_id,email,role,session_version FROM m_admin_operators WHERE operator_id='.gap_q($db, $operatorId))->fetch_assoc();
    return ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $r['operator_id'], 'm_admin_role' => $r['role'],
        'm_admin_email' => $r['email'], 'm_admin_session_version' => (int)$r['session_version']];
};
$asAdmin = $rbSession($rbOps['admin']);
$asFin = $rbSession($rbOps['fin']);

/* two paid orders, one Nigerian and one American; two Brand Partners and a payout request each */
foreach ([[$rbOrderNg, 'NG', 'NGN', 45000], [$rbOrderUs, 'US', 'USD', 60]] as [$ref, $cc, $cur, $amt]) {
    gap_sql($db, 'INSERT INTO m_orders (ref,email,name,status,payment_status,subtotal,total,currency,amount_expected,amount_captured,country_code,sales_rate,commission_rate,paid_at,created_at,payment_provider)
        VALUES ('.gap_q($db, $ref).','.gap_q($db, 'gaprb-'.strtolower($cc).'-'.$rb.'@example.test').",'Gaprb Buyer','paid','captured',{$amt},{$amt},".gap_q($db, $cur).",{$amt},{$amt},".gap_q($db, $cc).",1,1,NOW(),NOW(),'paystack')");
}
foreach ([[$rbMemberNg, 'NG'], [$rbMemberUs, 'US']] as [$member, $cc]) {
    gap_sql($db, 'INSERT INTO m_member_profiles (member_id,country_code) VALUES ('.gap_q($db, $member).','.gap_q($db, $cc).')');
    gap_sql($db, "INSERT INTO m_compensation_payout_requests (request_ref,participant_id,amount,currency,status,requested_by,country_code,local_amount,local_currency) VALUES ("
        .gap_q($db, 'GAPRB-PAY-'.$cc.'-'.$rb).','.gap_q($db, $member).",10,'USD','requested',".gap_q($db, $member).','.gap_q($db, $cc).",10,'USD')");
}
$payNg = (int)gap_scalar($db, "SELECT id FROM m_compensation_payout_requests WHERE request_ref='GAPRB-PAY-NG-{$rb}'");
$payUs = (int)gap_scalar($db, "SELECT id FROM m_compensation_payout_requests WHERE request_ref='GAPRB-PAY-US-{$rb}'");

/* ---- (a) orders, invoice, report, dashboard, refunds ---- */
$o = gap_rb_page('admin/orders.php', ['from' => date('Y-m-d', strtotime('-2 days')), 'to' => date('Y-m-d')], [], $asFin);
gap_check('(a) Orders list for the Nigeria-limited finance operator: the Nigerian order, not the US one, and the sidebar says so', gap_rb_clean($o) && str_contains($o, $rbOrderNg) && !str_contains($o, $rbOrderUs) && str_contains($o, 'Your access covers NG only.'), gap_rb_snip($o));
$o = gap_rb_page('admin/orders.php', ['id' => $rbOrderUs], [], $asFin);
$oNg = gap_rb_page('admin/orders.php', ['id' => $rbOrderNg], [], $asFin);
gap_check('(a) order page: the US order answers "Order not found", the Nigerian one opens', gap_rb_clean($o) && str_contains($o, 'Order not found') && !str_contains($o, 'gaprb-us-') && str_contains($oNg, 'Order '.$rbOrderNg), gap_rb_snip($o));
$o = gap_rb_page('admin/orders.php', ['export' => 'csv', 'from' => date('Y-m-d', strtotime('-2 days')), 'to' => date('Y-m-d')], [], $asFin);
gap_check('(a) Orders CSV carries the Nigerian order only', str_contains($o, $rbOrderNg) && !str_contains($o, $rbOrderUs) && str_starts_with(trim($o), 'ref,created_at'), gap_rb_snip($o));
$o = gap_rb_page('invoice.php', ['ref' => $rbOrderUs], [], $asFin);
$oNg = gap_rb_page('invoice.php', ['ref' => $rbOrderNg], [], $asFin);
gap_check('(a) the US invoice does not open for them; the Nigerian one does', trim($o) === 'Not found.' && !str_contains($oNg, 'Not found.') && str_contains($oNg, $rbOrderNg), gap_rb_snip($o).' / '.gap_rb_snip($oNg));
$o = gap_rb_page('admin/report.php', ['type' => 'orders', 'from' => date('Y-m-d', strtotime('-2 days')), 'to' => date('Y-m-d'), 'csv' => '1'], [], $asFin);
$oc = gap_rb_page('admin/report.php', ['type' => 'sales-country', 'from' => date('Y-m-d', strtotime('-2 days')), 'to' => date('Y-m-d')], [], $asFin);
gap_check('(a) Reports: the orders report and sales by country cover Nigeria only', str_contains($o, $rbOrderNg) && !str_contains($o, $rbOrderUs) && gap_rb_clean($oc) && str_contains($oc, '<td>NG</td>') && !str_contains($oc, '<td>US</td>'), gap_rb_snip($oc));
$o = gap_rb_page('admin/dashboard.php', [], [], $asFin);
gap_check('(a) Dashboard: their countries\' latest orders, the line that says so, and no company-wide email figures', gap_rb_clean($o) && str_contains($o, $rbOrderNg) && !str_contains($o, $rbOrderUs) && str_contains($o, 'in your countries. Your access covers NG only.') && !str_contains($o, 'People you can email'), gap_rb_snip($o));
$o = gap_rb_page('admin/growth.php', [], [], $asFin);
$oAll = gap_rb_page('admin/growth.php', [], [], $asAdmin);
gap_check('(a) Growth numbers cover every country: the limited operator sees only a line saying so (no totals, no funnel by ad source); the admin sees the page', gap_rb_clean($o)
    && str_contains($o, 'data-q="growth-limited"') && str_contains($o, 'Your access covers NG only.') && !str_contains($o, 'funnel-by-source') && !str_contains($o, 'Average order value') && !str_contains($o, 'LTV : CAC')
    && gap_rb_clean($oAll) && str_contains($oAll, 'funnel-by-source') && str_contains($oAll, 'Average order value') && !str_contains($oAll, 'data-q="growth-limited"'), gap_rb_snip($o).' / '.gap_rb_snip($oAll));
$o = gap_rb_page('admin/financial-actions.php', [], ['act' => 'request', 'order_ref' => $rbOrderUs, 'amount' => '10', 'reason' => 'Close gap scope test refund'], $asFin);
gap_check('(a) a refund request on the US order is refused on the server ("Order not found") and nothing is recorded', str_contains($o, 'Order not found.') && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_financial_actions WHERE order_ref='{$rbOrderUs}'") === 0, gap_rb_snip($o));
$o = gap_rb_page('admin/orders.php', ['from' => date('Y-m-d', strtotime('-2 days')), 'to' => date('Y-m-d')], [], $rbSession($rbOps['admng']));
gap_check('(a) the admin role sees every country, even with Nigeria ticked for that person', gap_rb_clean($o) && str_contains($o, $rbOrderNg) && str_contains($o, $rbOrderUs) && !str_contains($o, 'Your access covers'), gap_rb_snip($o));

/* ---- (b) Brand Partner payouts ---- */
$o = gap_rb_page('admin/compensation.php', [], [], $asFin);
gap_check('(b) Compensation lists the Nigerian payout request and not the US one; the weekly run is not theirs', gap_rb_clean($o) && str_contains($o, 'GAPRB-PAY-NG-'.$rb) && !str_contains($o, 'GAPRB-PAY-US-'.$rb) && str_contains($o, 'The weekly run and plan versions are done by an operator without a country limit.'), gap_rb_snip($o));
$o = gap_rb_page('admin/compensation.php', [], ['action' => 'approve_payout', 'payout_id' => (string)$payUs, 'note' => 'scope test'], $asFin);
gap_check('(b) approving the US payout is refused on the server ("Payout not found") and it stays requested', str_contains($o, 'Payout not found.') && (string)gap_scalar($db, "SELECT status FROM m_compensation_payout_requests WHERE id={$payUs}") === 'requested', gap_rb_snip($o));
$o = gap_rb_page('admin/compensation.php', [], ['action' => 'approve_payout', 'payout_id' => (string)$payNg, 'note' => 'scope test'], $asFin);
gap_check('(b) the Nigerian payout is approved by the same operator', (string)gap_scalar($db, "SELECT status FROM m_compensation_payout_requests WHERE id={$payNg}") === 'approved' && (string)gap_scalar($db, "SELECT approved_by FROM m_compensation_payout_requests WHERE id={$payNg}") === $rbOps['fin'], gap_rb_snip($o));
$o = gap_rb_page('admin/compensation.php', [], ['action' => 'calculate', 'week' => '2026-11-23 06:00:00|2026-11-30 06:00:00'], $asFin);
gap_check('(b) the weekly run is refused for a country-limited operator', str_contains($o, 'The weekly run and plan versions cover every country.'), gap_rb_snip($o));
gap_sql($db, "UPDATE m_compensation_payout_requests SET status='approved',approved_by='OP-GAPRB-OTHER',approved_at=NOW() WHERE id={$payUs}");
$o = gap_rb_page('admin/compensation.php', [], ['action' => 'export_payouts'], $asFin);
$batchNg = (string)gap_scalar($db, "SELECT batch_ref FROM m_compensation_payout_requests WHERE id={$payNg}");
gap_check('(b) the payout file they create holds the Nigerian payout only; the US one stays out of it', $batchNg !== '' && (string)gap_scalar($db, "SELECT batch_ref FROM m_compensation_payout_requests WHERE id={$payUs}") === '', gap_rb_snip($o));
$oAdmin = gap_rb_page('admin/compensation.php', ['download_batch' => $batchNg, 'format' => 'csv'], [], $asAdmin);
$o = gap_rb_page('admin/payouts.php', [], ['decision' => 'approve', 'id' => '1', 'note' => 'x'], $asFin);
gap_check('(b) the payout file downloads for the admin; referral payouts (no country) are not decided by a limited operator', str_contains($oAdmin, 'GAPRB-PAY-NG-'.$rb) && str_contains($o, 'Payout not found.') && str_contains($o, 'Referral payout requests record no country'), gap_rb_snip($o));
$oAdmin = gap_rb_page('admin/compensation.php', [], [], $asAdmin);
gap_check('(b) the admin role sees both payout requests', gap_rb_clean($oAdmin) && str_contains($oAdmin, 'GAPRB-PAY-NG-'.$rb) && str_contains($oAdmin, 'GAPRB-PAY-US-'.$rb), gap_rb_snip($oAdmin));

/* ---- (b2) rank overrides: a Nigeria-limited finance operator sees and decides Nigerian Brand Partners only ---- */
foreach ([[$rbMemberNg, 'NG'], [$rbMemberUs, 'US']] as [$member, $cc]) {
    gap_sql($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,display_name,source_record_sha256) VALUES (".gap_q($db, 'PGAPRB'.$cc.$rb).",'distributor',".gap_q($db, $member).','.gap_q($db, 'Gaprb Partner '.$cc).','.gap_q($db, hash('sha256', $member)).')');
    gap_sql($db, "INSERT INTO m_rank_overrides (override_ref,participant_id,previous_rank,requested_rank,reason,status,requested_by) VALUES (".gap_q($db, 'GAPRB-OVR-'.$cc.'-'.$rb).','.gap_q($db, $member).",0,2,'Close gap scope test override','requested','OP-GAPRB-OTHER')");
}
$ovrNg = (int)gap_scalar($db, "SELECT id FROM m_rank_overrides WHERE override_ref='GAPRB-OVR-NG-{$rb}'");
$ovrUs = (int)gap_scalar($db, "SELECT id FROM m_rank_overrides WHERE override_ref='GAPRB-OVR-US-{$rb}'");
$o = gap_rb_page('admin/ranks.php', [], [], $asFin);
gap_check('(b2) Ranks lists the Nigerian override waiting for approval and not the US one', gap_rb_clean($o) && str_contains($o, $rbMemberNg) && !str_contains($o, $rbMemberUs), gap_rb_snip($o));
$o = gap_rb_page('admin/ranks.php', ['member' => $rbMemberUs], [], $asFin);
$oNg = gap_rb_page('admin/ranks.php', ['member' => $rbMemberNg], [], $asFin);
gap_check('(b2) looking up the US Brand Partner says "Brand Partner not found." and shows no rank; the Nigerian one opens', gap_rb_clean($o) && str_contains($o, 'Brand Partner not found.') && !str_contains($o, 'paid as <b>')
    && str_contains($oNg, '<b>'.$rbMemberNg.'</b>: paid as'), gap_rb_snip($o));
$o = gap_rb_page('admin/ranks.php', [], ['action' => 'request', 'member_id' => $rbMemberUs, 'rank' => '3', 'reason' => 'Close gap scope test request'], $asFin);
gap_check('(b2) requesting an override for the US Brand Partner is refused on the server and nothing is recorded', str_contains($o, 'Brand Partner not found.')
    && (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_rank_overrides WHERE participant_id='.gap_q($db, $rbMemberUs).' AND requested_by='.gap_q($db, $rbOps['fin'])) === 0, gap_rb_snip($o));
$o = gap_rb_page('admin/ranks.php', [], ['action' => 'decide', 'override_id' => (string)$ovrUs, 'decision' => 'approve', 'note' => 'scope test'], $asFin);
gap_check('(b2) approving the US override is refused on the server and it stays requested, with no rank floor set', str_contains($o, 'Brand Partner not found.')
    && (string)gap_scalar($db, "SELECT status FROM m_rank_overrides WHERE id={$ovrUs}") === 'requested' && gap_scalar($db, 'SELECT override_rank FROM m_rank_status WHERE participant_id='.gap_q($db, $rbMemberUs)) === null, gap_rb_snip($o));
$o = gap_rb_page('admin/ranks.php', [], ['action' => 'decide', 'override_id' => (string)$ovrNg, 'decision' => 'approve', 'note' => 'scope test'], $asFin);
$oAdmin = gap_rb_page('admin/ranks.php', [], [], $asAdmin);
gap_check('(b2) the Nigerian override is approved by the same operator; the admin role sees both Brand Partners', (string)gap_scalar($db, "SELECT status FROM m_rank_overrides WHERE id={$ovrNg}") === 'approved'
    && (string)gap_scalar($db, "SELECT decided_by FROM m_rank_overrides WHERE id={$ovrNg}") === $rbOps['fin'] && str_contains($oAdmin, $rbMemberNg) && str_contains($oAdmin, $rbMemberUs), gap_rb_snip($o));

/* ---- (b3) the plan editor: plan versions and plan settings cover every country, so a limited operator changes nothing ---- */
require_once __DIR__.'/../m/inc/compensation_close.php';   /* comp_plan_create_draft(), comp_rules_current() */
[$planOk, $planVersion] = comp_plan_create_draft($db, 'gaprb-plan-'.strtolower($rb), date('Y-m-d H:i:s', strtotime('+30 days')), comp_rules_current($db), 'OP-GAPRB-OTHER');
$planId = (int)gap_scalar($db, 'SELECT id FROM m_compensation_plan_versions WHERE plan_version='.gap_q($db, (string)$planVersion));
$planSettings = static fn(): string => (string)json_encode([setting('comp.cutover_date', ''), setting('comp.hold_days', ''), setting('stockist.delivery_fee_points_per_bottle', '')]);
settings_all(true); $settingsBefore = $planSettings();
$limitedLine = 'Plan versions and plan settings cover every country. An operator without a country limit does them.';
$o = gap_rb_page('admin/plan-editor.php', [], [], $asFin);
gap_check('(b3) the plan editor says so for a Nigeria-limited operator and shows neither the plan form, the approve button nor the settings form', gap_rb_clean($o) && str_contains($o, $limitedLine)
    && !str_contains($o, 'value="save_draft"') && !str_contains($o, 'name="action" value="settings"') && !str_contains($o, 'name="action" value="decide"') && str_contains($o, 'gaprb-plan-'), gap_rb_snip($o));
$o = gap_rb_page('admin/plan-editor.php', [], ['action' => 'settings', 'cutover_date' => '2027-01-04T00:00', 'hold_days' => '77', 'delivery_fee' => '9', 'reason' => 'Close gap scope test'], $asFin);
settings_all(true);
gap_check('(b3) posting the plan settings is refused on the server: the cutover, hold days and delivery fee are unchanged and nothing is audited', str_contains($o, $limitedLine) && $planSettings() === $settingsBefore
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE changed_by=".gap_q($db, $rbOps['fin'])." AND setting_key IN ('comp.cutover_date','comp.hold_days','stockist.delivery_fee_points_per_bottle')") === 0, gap_rb_snip($o).' '.$planSettings());
$o = gap_rb_page('admin/plan-editor.php', [], ['action' => 'decide', 'plan_id' => (string)$planId, 'decision' => 'approve'], $asFin);
$oPreview = gap_rb_page('admin/plan-editor.php', [], ['action' => 'save_draft', 'plan_version' => 'gaprb-plan-x'.strtolower($rb), 'effective_from' => date('Y-m-d\TH:i', strtotime('+40 days')), 'name' => 'Gaprb plan'], $asFin);
gap_check('(b3) approving a plan version and saving a draft are refused on the server; the draft stays a draft', $planOk && $planId > 0 && str_contains($o, $limitedLine) && str_contains($oPreview, $limitedLine)
    && (string)gap_scalar($db, "SELECT status FROM m_compensation_plan_versions WHERE id={$planId}") === 'draft'
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_compensation_plan_versions WHERE plan_version=".gap_q($db, 'gaprb-plan-x'.strtolower($rb))) === 0, gap_rb_snip($o));
$oAdmin = gap_rb_page('admin/plan-editor.php', [], [], $asAdmin);
gap_check('(b3) an operator without a country limit still has the plan form, the approve button and the settings form', gap_rb_clean($oAdmin) && !str_contains($oAdmin, $limitedLine)
    && str_contains($oAdmin, 'value="save_draft"') && str_contains($oAdmin, 'name="action" value="settings"') && str_contains($oAdmin, 'name="action" value="decide"'), gap_rb_snip($oAdmin));
gap_sql($db, "DELETE FROM m_compensation_plan_versions WHERE plan_version LIKE 'gaprb-plan-%'");

/* ---- (c) teams ---- */
$selectableAll = ['orders.php', 'warehouse.php', 'returns.php', 'order-entry.php', 'finance.php', 'switches.php', 'label.php'];
[$okAdminTeam, $msgAdminTeam] = members_team_save($db, 0, ['name' => 'GAPRB Admins', 'role' => 'admin'], $selectableAll, $rbOps['admin']);
[$okTeam, $msgTeam, $teamId] = members_team_save($db, 0, ['name' => 'GAPRB Shipping - Nigeria', 'role' => 'fulfilment', 'pages' => ['orders.php', 'warehouse.php', 'finance.php', 'switches.php'], 'countries' => ['NG']], $selectableAll, $rbOps['admin']);
$team = members_team_get($db, (int)$teamId);
gap_check('(c) a team cannot carry the admin role; a fulfilment team keeps only pages its role allows (finance and Switches dropped)', !$okAdminTeam && $okTeam && $team
    && members_operator_pages(['page_permissions' => (string)$team['page_permissions']]) === ['orders.php', 'warehouse.php'] && (string)$team['country_scope'] === 'NG', $msgAdminTeam.' / '.$msgTeam);
$svBefore = (int)gap_scalar($db, 'SELECT session_version FROM m_admin_operators WHERE operator_id='.gap_q($db, $rbOps['ship']));
$o = gap_rb_page('admin/admin-users.php', [], ['act' => 'team_assign', 'operator_id' => $rbOps['ship'], 'team_id' => (string)$teamId], $asAdmin);
$shipRow = members_operator_row($db, $rbOps['ship'], true);
gap_check('(c) put on the team in Admin users, the person takes its role, pages and countries, and their sessions end (new role)', (int)($shipRow['team_id'] ?? 0) === (int)$teamId && $shipRow['role'] === 'fulfilment'
    && members_operator_pages($shipRow) === ['orders.php', 'warehouse.php'] && $shipRow['country_scope'] === 'NG' && (int)$shipRow['session_version'] === $svBefore + 1, gap_rb_snip($o));
gap_check('(c) the team and the assignment are in the audit trail', (int)gap_scalar($db, "SELECT COUNT(*) FROM m_member_audit WHERE subject_type='team' AND subject_id='".(int)$teamId."' AND action='team_created'") === 1
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_member_audit WHERE subject_type='operator' AND subject_id=".gap_q($db, $rbOps['ship'])." AND action='team_assigned'") === 1);
$asShip = $rbSession($rbOps['ship']);
$o = gap_rb_page('admin/admin-users.php', ['access' => $rbOps['ship']], [], $asAdmin);
gap_check('(c) Admin users shows the team, its members and that the person\'s access comes from it', gap_rb_clean($o) && str_contains($o, 'GAPRB Shipping - Nigeria') && str_contains($o, 'Team: GAPRB Shipping - Nigeria') && str_contains($o, 'so their role, pages and countries come from the team'), gap_rb_snip($o));
gap_check('(c) on a team, the person\'s own role and access cannot be set', members_operator_set_role($db, $rbOps['ship'], 'finance', '', $rbOps['admin'])[0] === false
    && members_operator_access_save($db, $rbOps['ship'], ['returns.php'], ['US'], $selectableAll, $rbOps['admin'])[0] === false);
$o = gap_rb_page('admin/orders.php', ['from' => date('Y-m-d', strtotime('-2 days')), 'to' => date('Y-m-d')], [], $asShip);
$oRet = gap_rb_page('admin/returns.php', [], [], $asShip);
gap_check('(c) the team member sees Nigerian orders only, and Returns (a fulfilment page not on the team\'s list) is refused', gap_rb_clean($o) && str_contains($o, $rbOrderNg) && !str_contains($o, $rbOrderUs) && str_contains($oRet, 'does not permit this admin route'), gap_rb_snip($o).' / '.gap_rb_snip($oRet));
$ngId = (int)gap_scalar($db, "SELECT id FROM m_orders WHERE ref='{$rbOrderNg}'"); $usId = (int)gap_scalar($db, "SELECT id FROM m_orders WHERE ref='{$rbOrderUs}'");
$o = gap_rb_page('admin/orders.php', ['id' => $rbOrderUs], ['act' => 'status', 'oid' => (string)$usId, 'status' => 'processing', 'carrier' => '', 'tracking_number' => ''], $asShip);
$oNg = gap_rb_page('admin/orders.php', ['id' => $rbOrderNg], ['act' => 'status', 'oid' => (string)$ngId, 'status' => 'processing', 'carrier' => '', 'tracking_number' => ''], $asShip);
gap_check('(c) the team member cannot move the US order (server refuses, still paid) and moves the Nigerian one', (string)gap_scalar($db, "SELECT status FROM m_orders WHERE id={$usId}") === 'paid'
    && (string)gap_scalar($db, "SELECT status FROM m_orders WHERE id={$ngId}") === 'processing', gap_rb_snip($o).' / '.gap_rb_snip($oNg));
$svMember = (int)gap_scalar($db, 'SELECT session_version FROM m_admin_operators WHERE operator_id='.gap_q($db, $rbOps['ship']));
$o = gap_rb_page('admin/admin-users.php', [], ['act' => 'team_save', 'team_id' => (string)$teamId, 'name' => 'GAPRB Shipping - United States', 'role' => 'fulfilment', 'warehouse_scope' => '', 'pages' => ['orders.php', 'returns.php'], 'countries' => ['US']], $asAdmin);
$shipRow = members_operator_row($db, $rbOps['ship'], true);
gap_check('(c) editing the team in Admin users changes its member at once: pages and countries follow, and the same role keeps their session', $shipRow['country_scope'] === 'US' && members_operator_pages($shipRow) === ['orders.php', 'returns.php']
    && (int)$shipRow['session_version'] === $svMember && str_contains($o, '1 person on it now has its access.')
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_member_audit WHERE subject_type='operator' AND subject_id=".gap_q($db, $rbOps['ship'])." AND action='team_access_applied'") === 1, gap_rb_snip($o));
$asShip = $rbSession($rbOps['ship']);
$o = gap_rb_page('admin/orders.php', ['from' => date('Y-m-d', strtotime('-2 days')), 'to' => date('Y-m-d')], [], $asShip);
$oRet = gap_rb_page('admin/returns.php', [], [], $asShip);
gap_check('(c) after the edit the member sees the US order and not the Nigerian one, and Returns opens', gap_rb_clean($o) && str_contains($o, $rbOrderUs) && !str_contains($o, $rbOrderNg) && gap_rb_clean($oRet) && str_contains($oRet, 'Returns and RMA'), gap_rb_snip($o).' / '.gap_rb_snip($oRet));
[$okRoleTeam] = members_team_save($db, (int)$teamId, ['name' => 'GAPRB Shipping - United States', 'role' => 'support', 'pages' => ['orders.php'], 'countries' => ['US']], $selectableAll, $rbOps['admin']);
gap_check('(c) a new team role reaches its member and ends their sessions', $okRoleTeam && members_operator_row($db, $rbOps['ship'], true)['role'] === 'support' && (int)members_operator_row($db, $rbOps['ship'], true)['session_version'] === $svMember + 1);
$asShip = $rbSession($rbOps['ship']);

/* ---- (d) admin-only pages refuse a team member ---- */
$refused = [];
foreach (['admin/switches.php', 'admin/admin-users.php', 'admin/audit.php', 'admin/site-settings.php'] as $page) {
    $o = gap_rb_page($page, [], [], $asShip);
    if (!(str_contains($o, 'does not permit this admin route') || str_contains($o, 'Admin role required'))) $refused[] = $page.': '.gap_rb_snip($o);
}
gap_check('(d) Switches, Admin users, Audit log and Site settings refuse a team member', $refused === [], implode(' | ', $refused));

/* ---- (e) the audit log ---- */
admin_signin_audit('signin', $rbOps['admin'], ['email' => strtolower($rbOps['admin']).'@example.test', 'with' => 'password and authenticator code']);
admin_signin_audit('signin_failed', 'unknown', ['email' => 'gaprb-stranger-'.strtolower($rb).'@example.test', 'why' => 'wrong password or code']);
gap_setting($db, 'ops.gaprb_audit_probe', 'on');
$o = gap_rb_page('admin/audit.php', ['person' => strtolower($rbOps['admin']).'@example.test'], [], $asAdmin);
gap_check('(e) the audit log lists the admin\'s sign-in, filtered by that person', gap_rb_clean($o) && str_contains($o, 'Signed in') && str_contains($o, strtolower($rbOps['admin']).'@example.test') && str_contains($o, 'password and authenticator code'), gap_rb_snip($o));
$o = gap_rb_page('admin/audit.php', ['action' => 'signin_failed'], [], $asAdmin);
gap_check('(e) a refused sign-in shows with its email and reason', gap_rb_clean($o) && str_contains($o, 'gaprb-stranger-'.strtolower($rb).'@example.test') && str_contains($o, 'Sign-in refused'), gap_rb_snip($o));
$o = gap_rb_page('admin/audit.php', ['area' => 'access', 'person' => $rbOps['ship']], [], $asAdmin);
$rowsHtml = gap_between($o, '<tbody>', '</tbody>');
gap_check('(e) team changes and assignments are listed under Admin users and teams', gap_rb_clean($o) && str_contains($rowsHtml, 'team assigned') && str_contains($rowsHtml, 'team access applied') && str_contains($rowsHtml, 'GAPRB Shipping'), gap_rb_snip($o));
$o = gap_rb_page('admin/audit.php', ['area' => 'access', 'action' => 'team_created'], [], $asAdmin);
gap_check('(e) a team being created is listed with its name', gap_rb_clean($o) && str_contains(gap_between($o, '<tbody>', '</tbody>'), 'GAPRB Shipping - Nigeria'), gap_rb_snip($o));
$o = gap_rb_page('admin/audit.php', ['area' => 'settings'], [], $asAdmin);
$rowsHtml = gap_between($o, '<tbody>', '</tbody>');
gap_check('(e) setting changes are listed with the old and new value', gap_rb_clean($o) && str_contains($rowsHtml, 'ops.gaprb_audit_probe') && str_contains($rowsHtml, 'Setting changed') && str_contains($rowsHtml, 'from unset to'), gap_rb_snip($o));
$csv = gap_rb_page('admin/audit.php', ['csv' => '1', 'area' => 'signin'], [], $asAdmin);
gap_check('(e) the CSV carries the sign-ins', str_starts_with(trim($csv), 'when,who,area,action,subject,detail,reason') && str_contains($csv, ',signin,') && str_contains($csv, strtolower($rbOps['admin']).'@example.test'), substr($csv, 0, 200));
$all = gap_rb_page('admin/audit.php', ['csv' => '1'], [], $asAdmin);
gap_check('(e) no password hash or authenticator secret in the audit log', !str_contains($all, 'password_hash') && !str_contains($all, 'mfa_secret') && !preg_match('/\$2y\$/', $all));
gap_sql($db, 'INSERT INTO m_member_audit (subject_type,subject_id,action,detail_json,reason,operator_id) VALUES (\'operator\','.gap_q($db, $rbOps['ship']).",'gaprb_probe',"
    .gap_q($db, (string)json_encode(['password' => 'hunter2-gaprb', 'api_key' => 'sk-gaprb-probe', 'tax_id' => '123-45-gaprb', 'reset' => ['token' => 'tok-gaprb'], 'note' => 'kept-gaprb'])).",'probe',".gap_q($db, $rbOps['admin']).')');
$probe = gap_rb_page('admin/audit.php', ['csv' => '1', 'action' => 'gaprb_probe'], [], $asAdmin);
gap_check('(e) values named like a password, key, tax ID or token are shown as [hidden]; ordinary values stay', str_contains($probe, 'kept-gaprb') && str_contains($probe, '[hidden]')
    && !str_contains($probe, 'hunter2-gaprb') && !str_contains($probe, 'sk-gaprb-probe') && !str_contains($probe, '123-45-gaprb') && !str_contains($probe, 'tok-gaprb'), substr($probe, 0, 300));
$o = gap_rb_page('admin/audit.php', [], [], $asFin);
gap_check('(e) the audit log refuses a finance operator', str_contains($o, 'does not permit this admin route') || str_contains($o, 'Admin role required'), gap_rb_snip($o));

/* ---- clean up ---- */
$rbCleanup();
gap_restore($db);
gap_check('(cleanup) the admin rbac rows are gone', (int)gap_scalar($db, "SELECT COUNT(*) FROM m_admin_operators WHERE operator_id LIKE 'OP-GAPRB-%'") === 0 && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_orders WHERE ref LIKE 'GAPRB%'") === 0
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_admin_teams WHERE name LIKE 'GAPRB %'") === 0);

/* ================================================= google signin ================================================= */
echo "-- google signin\n";
require_once __DIR__.'/../m/inc/google_signin.php';
require_once __DIR__.'/../m/inc/launch.php';
require_once __DIR__.'/../m/inc/mailer.php';
$go = strtolower(bin2hex(random_bytes(3)));
$goClient = 'gapgo-client-'.$go.'.apps.googleusercontent.com';
$goSecret = 'GOCSPX-gapgo-'.bin2hex(random_bytes(10));
$goDir = sys_get_temp_dir().'/close_gap_google_'.getmypid();
@mkdir($goDir, 0700, true);
@unlink($goDir.'/calls.log');
$goSince = (string)gap_scalar($db, 'SELECT NOW() - INTERVAL 2 SECOND');
const GAP_GO_BOTTLE = 931401;
$goCreatedUsers = false;
if ((int)gap_scalar($db, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='guest_registration'") === 0) {
    $goCreatedUsers = true;
    gap_sql($db, "CREATE TABLE guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '', username VARCHAR(190) NOT NULL DEFAULT '', password VARCHAR(255) NOT NULL, first_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '', admin_status VARCHAR(8) NOT NULL DEFAULT '0', user_status VARCHAR(8) NOT NULL DEFAULT '0', registration_date DATETIME NULL, reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront', dob DATE NULL, UNIQUE KEY uq_guest_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
gap_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$goCleanup = static function () use ($db, $goSince): void {
    foreach (["DELETE FROM m_oauth_identities WHERE provider='google' AND subject LIKE 'gapgo-%'",
              "DELETE FROM m_email_verify WHERE email LIKE 'gapgo-%@example.test'",
              "DELETE FROM m_marketing_consent_events WHERE email LIKE 'gapgo-%@example.test'",
              "DELETE FROM m_customer_sponsors WHERE email LIKE 'gapgo-%@example.test'",
              "DELETE FROM m_member_audit WHERE subject_type='customer' AND action IN ('google_signin','google_signin_failed') AND created_at>=".gap_q($db, $goSince),
              "DELETE FROM m_carts WHERE email LIKE 'gapgo-%@example.test'",
              "DELETE FROM m_rate WHERE rkey LIKE 'google-callback:%'",
              "DELETE FROM guest_registration WHERE email LIKE 'gapgo-%@example.test'",
              'DELETE FROM m_catalog_publications WHERE product_id='.GAP_GO_BOTTLE, 'DELETE FROM eshop_products WHERE product_id='.GAP_GO_BOTTLE] as $sql) @$db->query($sql);
};
$goCleanup();
gap_check('(fixture) migration 076: m_oauth_identities exists with one row per provider + subject', (int)gap_scalar($db, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='m_oauth_identities' AND column_name IN ('provider','subject','user_id','email','created_at','last_used_at')") === 6
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='m_oauth_identities' AND index_name='uq_oauth_provider_subject' AND non_unique=0") === 2);

/* the claims Google checks we make, in this process */
gap_env('GOOGLE_CLIENT_ID', $goClient);
$okClaims = ['iss' => 'https://accounts.google.com', 'aud' => $goClient, 'azp' => $goClient, 'sub' => 'gapgo-sub-x', 'email' => 'gapgo-x@example.test', 'email_verified' => true, 'exp' => time() + 600, 'nonce' => 'n-1'];
gap_check('(claims) a good set passes; iss accounts.google.com without https passes too', google_id_token_problem($okClaims, 'n-1') === '' && google_id_token_problem(['iss' => 'accounts.google.com'] + $okClaims, 'n-1') === '');
gap_check('(claims) another issuer, another audience, an expired token, another nonce and an unverified email are each refused',
    google_id_token_problem(['iss' => 'https://accounts.google.com.evil.test'] + $okClaims, 'n-1') === 'iss' && google_id_token_problem(['aud' => 'other.apps.googleusercontent.com'] + $okClaims, 'n-1') === 'aud'
    && google_id_token_problem(['aud' => [$goClient, 'other'], 'azp' => 'other'] + $okClaims, 'n-1') === 'aud' && google_id_token_problem(['exp' => time() - 1] + $okClaims, 'n-1') === 'exp'
    && google_id_token_problem($okClaims, 'n-2') === 'nonce' && google_id_token_problem(['email_verified' => false] + $okClaims, 'n-1') === 'unverified'
    && google_id_token_problem(['email_verified' => 'false'] + $okClaims, 'n-1') === 'unverified' && google_id_token_problem(null, 'n-1') === 'malformed');
gap_env('GOOGLE_OAUTH_TOKEN_URL', 'http://127.0.0.1:1/token');
gap_env('APP_ENV', 'production');
gap_check('(claims) outside APP_ENV=test the token endpoint is always Google\'s own', google_endpoint('token') === 'https://oauth2.googleapis.com/token' && google_endpoint('auth') === 'https://accounts.google.com/o/oauth2/v2/auth');
gap_env('APP_ENV', 'test');
gap_check('(claims) under APP_ENV=test a stand-in endpoint can be set', google_endpoint('token') === 'http://127.0.0.1:1/token');

/* ---- the launch checklist row (optional, never blocking) ---- */
gap_env('GOOGLE_CLIENT_ID', null); gap_env('GOOGLE_CLIENT_SECRET', null);
$row = launch_row_google_signin();
gap_check('(launch) without the two values the row is optional and says where to create the client and which values to set', $row[1] === 'optional' && str_contains($row[0], 'Google sign-in')
    && str_contains($row[2], 'APIs & Services > OAuth consent screen') && str_contains($row[2], 'app name Upward') && str_contains($row[2], 'openid, email and profile')
    && str_contains($row[2], 'Credentials > Create OAuth client ID > Web application') && str_contains($row[2], 'https://livingupward.com/m/google-callback.php')
    && str_contains($row[2], 'GOOGLE_CLIENT_ID') && str_contains($row[2], 'GOOGLE_CLIENT_SECRET') && str_contains($row[2], 'You can launch without it.'), json_encode($row));
gap_env('GOOGLE_CLIENT_ID', $goClient);
$half = launch_row_google_signin();
gap_env('GOOGLE_CLIENT_SECRET', $goSecret);
$full = launch_row_google_signin();
gap_check('(launch) half a pair is a warning; both set is ready; the secret is never shown', $half[1] === 'warn' && str_contains($half[2], 'GOOGLE_CLIENT_SECRET is not') && $full[1] === true
    && !str_contains(json_encode([$half, $full]), $goSecret) && !str_contains(json_encode([$half, $full]), $goClient), json_encode([$half[1], $full[1]]));
gap_env('GOOGLE_CLIENT_ID', null); gap_env('GOOGLE_CLIENT_SECRET', null);
$goOp = 'OP-GAPGO-ADM-'.strtoupper($go);
$st = $db->prepare("INSERT INTO m_admin_operators (operator_id,email,password_hash,role,warehouse_scope,status,mfa_secret_encrypted,session_version,invited_by,country_scope) VALUES (?,?,'set','admin','','active','',1,'test-close-gap','')");
$goOpEmail = strtolower($goOp).'@example.test';
$st->bind_param('ss', $goOp, $goOpEmail); $st->execute();
$launchPage = gap_rb_page('admin/launch.php', [], [], $rbSession($goOp));
$launchRow = gap_between($launchPage, 'Google sign-in for shoppers (optional)', '</tr>');
gap_check('(launch) Admin > Launch checklist shows the row as optional, with the instructions', gap_rb_clean($launchPage) && $launchRow !== '' && str_contains(gap_between($launchPage, '<tr><td style="width:110px"><span class="apill neu">optional</span></td><td><code>Google sign-in', '</tr>'), 'OAuth consent screen'), gap_rb_snip($launchPage));
$db->query('DELETE FROM m_admin_operators WHERE operator_id='.gap_q($db, $goOp));
$db->query('DELETE FROM m_member_audit WHERE operator_id='.gap_q($db, $goOp).' OR subject_id='.gap_q($db, $goOp));

/* ---- two web servers (with and without Google) and the stand-in token endpoint ---- */
$goProcs = [];
$goServe = static function (array $command, array $env) use (&$goProcs, $goDir): string {
    $port = random_int(21000, 21900);
    $command = str_replace('{port}', (string)$port, $command);
    $proc = proc_open($command, [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $goDir.'/server-'.count($goProcs).'.log', 'a']], $pipes, dirname(__DIR__), $env);
    $goProcs[] = $proc;
    for ($i = 0; $i < 60; $i++) { $s = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($s) { fclose($s); return 'http://127.0.0.1:'.$port; } usleep(100000); }
    return '';
};
$baseEnv = getenv();
foreach (['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET', 'GOOGLE_OAUTH_TOKEN_URL', 'GOOGLE_OAUTH_AUTH_URL', 'SUBSCRIPTIONS_ENABLED', 'SUBSCRIPTION_DISCOUNT_PERCENT', 'TRUST_PROXY_HEADERS'] as $drop) unset($baseEnv[$drop]);
$baseEnv['APP_ENV'] = 'test';
$stubBase = $goServe([PHP_BINARY, '-S', '127.0.0.1:{port}', __DIR__.'/fixtures/google_token_stub.php'], array_merge($baseEnv, ['GOOGLE_STUB_DIR' => $goDir, 'GOOGLE_CLIENT_ID' => $goClient, 'GOOGLE_CLIENT_SECRET' => $goSecret]));
$goBase = $goServe([PHP_BINARY, '-d', 'display_errors=0', '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-S', '127.0.0.1:{port}', '-t', dirname(__DIR__)], array_merge($baseEnv, ['PHP_CLI_SERVER_WORKERS' => '2', 'GOOGLE_CLIENT_ID' => $goClient, 'GOOGLE_CLIENT_SECRET' => $goSecret, 'GOOGLE_OAUTH_TOKEN_URL' => $stubBase.'/token']));
$plainBase = $goServe([PHP_BINARY, '-d', 'display_errors=0', '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-S', '127.0.0.1:{port}', '-t', dirname(__DIR__)], $baseEnv);
gap_check('(fixture) the stand-in token endpoint and both web servers are running', $stubBase !== '' && $goBase !== '' && $plainBase !== '');
$goCalls = static function () use ($goDir): array { $log = @file($goDir.'/calls.log', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []; return array_map(static fn($l) => json_decode($l, true) ?: [], $log); };
$goStart = static function (array &$jar, string $next = '', string $from = 'login') use (&$goBase): array {
    $r = gap_request('GET', $goBase.'/m/google-start.php?'.http_build_query(array_filter(['from' => $from, 'next' => $next])), [], $jar);
    $params = []; parse_str((string)parse_url($r['location'], PHP_URL_QUERY), $params);
    return ['status' => $r['status'], 'location' => $r['location'], 'params' => $params];
};
/* Google sends the browser back with a code; the stand-in endpoint will answer that code with these claims */
$goFinish = static function (array &$jar, array $start, array $claims, array $query = []) use (&$goBase, $goDir, $goClient): array {
    $code = 'gapgo-code-'.bin2hex(random_bytes(6));
    $claims += ['iss' => 'https://accounts.google.com', 'aud' => $goClient, 'azp' => $goClient, 'iat' => time(), 'exp' => time() + 3600, 'nonce' => (string)($start['params']['nonce'] ?? ''), 'email_verified' => true];
    file_put_contents($goDir.'/code-'.$code.'.json', json_encode(['challenge' => (string)($start['params']['code_challenge'] ?? ''), 'redirect_uri' => (string)($start['params']['redirect_uri'] ?? ''), 'claims' => $claims]));
    return gap_request('GET', $goBase.'/m/google-callback.php?'.http_build_query($query + ['state' => (string)($start['params']['state'] ?? ''), 'code' => $code, 'scope' => 'email profile openid']), [], $jar);
};
$goAlert = static function (array &$jar, string $location) use (&$goBase): string { return gap_page(gap_request('GET', $goBase.$location, [], $jar)['body'])['alert']; };
$goSignedIn = static function (array &$jar) use (&$goBase): array { $r = gap_request('GET', $goBase.'/m/account.php', [], $jar); return ['in' => $r['status'] === 200, 'body' => $r['body']]; };
$goUsers = static fn(string $email): int => (int)gap_scalar($db, 'SELECT COUNT(*) FROM guest_registration WHERE email='.gap_q($db, $email));

/* ---- (a) the button: only with both values on the server ---- */
$v = [];
$plainLogin = gap_request('GET', $plainBase.'/m/login.php', [], $v);
$plainRegister = gap_request('GET', $plainBase.'/m/register.php', [], $v);
$plainStart = gap_request('GET', $plainBase.'/m/google-start.php?from=register', [], $v);
gap_check('(a) without GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET, Sign in and Create account show no Google button, and the start page goes back',
    $plainLogin['status'] === 200 && $plainRegister['status'] === 200 && !str_contains($plainLogin['body'], 'google-start.php') && !str_contains($plainRegister['body'], 'google-start.php')
    && !str_contains($plainLogin['body'], 'Continue with Google') && str_contains($plainLogin['body'], 'name="password"') && $plainStart['status'] === 302 && $plainStart['location'] === '/m/register.php', 'start '.$plainStart['status'].' '.$plainStart['location']);
$v = [];
$goLogin = gap_request('GET', $goBase.'/m/login.php?next=%2Fm%2Fcheckout.php', [], $v);
$goRegister = gap_request('GET', $goBase.'/m/register.php', [], $v);
gap_check('(a) with both set, Sign in and Create account show "Continue with Google" (the sign-in keeps ?next), and the secret is not in either page',
    str_contains($goLogin['body'], 'href="/m/google-start.php?from=login&amp;next=%2Fm%2Fcheckout.php"') && str_contains($goLogin['body'], 'Continue with Google') && str_contains($goLogin['body'], 'or sign in with your email')
    && str_contains($goRegister['body'], 'href="/m/google-start.php?from=register"') && !str_contains($goLogin['body'].$goRegister['body'], $goSecret), substr(strip_tags(gap_between($goLogin['body'], '<h1>', '</form>')), 0, 300));

/* ---- (b) the start: PKCE S256, state and nonce, the right scopes and redirect URI, no secret ---- */
$j = [];
$s = $goStart($j);
$p = $s['params'];
$wantRedirect = rtrim((string)getenv('APP_URL'), '/').'/m/google-callback.php';
gap_check('(b) the start sends the browser to Google with code + PKCE S256, a state, a nonce, openid email profile and <APP_URL>/m/google-callback.php',
    $s['status'] === 302 && str_starts_with($s['location'], 'https://accounts.google.com/o/oauth2/v2/auth?') && ($p['client_id'] ?? '') === $goClient && ($p['response_type'] ?? '') === 'code'
    && ($p['scope'] ?? '') === 'openid email profile' && ($p['redirect_uri'] ?? '') === $wantRedirect && ($p['code_challenge_method'] ?? '') === 'S256'
    && preg_match('/^[A-Za-z0-9_-]{43}$/', (string)($p['code_challenge'] ?? '')) === 1 && preg_match('/^[a-f0-9]{32}$/', (string)($p['state'] ?? '')) === 1
    && preg_match('/^[a-f0-9]{32}$/', (string)($p['nonce'] ?? '')) === 1 && !str_contains($s['location'], $goSecret) && !isset($p['client_secret']), $s['location']);

/* ---- (c) refusals ---- */
$callsBefore = count($goCalls());
$r = $goFinish($j, $s, ['sub' => 'gapgo-sub-state-'.$go, 'email' => 'gapgo-state-'.$go.'@example.test'], ['state' => 'not-the-state-'.$go]);
gap_check('(c) a state this browser did not start is refused before any token request, and nobody is signed in', $r['status'] === 302 && $r['location'] === '/m/login.php?google=state'
    && count($goCalls()) === $callsBefore && !$goSignedIn($j)['in'] && $goUsers('gapgo-state-'.$go.'@example.test') === 0, $r['status'].' '.$r['location']);
gap_check('(c) the sign-in page says so', str_contains($goAlert($j, '/m/login.php?google=state'), 'could not match that Google sign-in to this browser'));
$fresh = [];
$r = $goFinish($fresh, $s, ['sub' => 'gapgo-sub-state-'.$go, 'email' => 'gapgo-state-'.$go.'@example.test']);
gap_check('(c) another browser bringing back this browser\'s state gets "expired" (it has no sign-in in progress)', $r['location'] === '/m/login.php?google=expired' && count($goCalls()) === $callsBefore, $r['location']);
$r = $goFinish($j, $s, [], ['error' => 'access_denied', 'code' => '']);
gap_check('(c) "Cancel" at Google comes back as cancelled, and the page says so', $r['location'] === '/m/login.php?google=cancelled' && str_contains($goAlert($j, $r['location']), 'Google sign-in was canceled.'), $r['location']);
$r = $goFinish($j, $s, ['sub' => 'gapgo-sub-state-'.$go, 'email' => 'gapgo-state-'.$go.'@example.test']);
gap_check('(c) a state is used once: the same one again is refused', $r['location'] === '/m/login.php?google=expired' && count($goCalls()) === $callsBefore, $r['location']);

$s = $goStart($j);
$r = $goFinish($j, $s, ['sub' => 'gapgo-sub-nonce-'.$go, 'email' => 'gapgo-nonce-'.$go.'@example.test', 'nonce' => 'not-the-nonce']);
$calls = $goCalls(); $last = end($calls) ?: [];
gap_check('(c) an ID token with another nonce is refused; no account is made', $r['location'] === '/m/login.php?google=failed' && $goUsers('gapgo-nonce-'.$go.'@example.test') === 0 && !$goSignedIn($j)['in'], $r['location']);
gap_check('(c) the code went to the token endpoint server to server: authorization_code, our client id, the secret, the redirect URI, a PKCE verifier, form-encoded',
    ($last['grant_type'] ?? '') === 'authorization_code' && ($last['client_id'] ?? '') === $goClient && ($last['secret_matched'] ?? false) === true && ($last['redirect_uri'] ?? '') === $wantRedirect
    && (int)($last['verifier_length'] ?? 0) >= 43 && str_starts_with((string)($last['content_type'] ?? ''), 'application/x-www-form-urlencoded'), json_encode($last));
$s = $goStart($j);
$r = $goFinish($j, $s, ['sub' => 'gapgo-sub-aud-'.$go, 'email' => 'gapgo-aud-'.$go.'@example.test', 'aud' => 'someone-else.apps.googleusercontent.com', 'azp' => 'someone-else.apps.googleusercontent.com']);
gap_check('(c) an ID token for another client (aud) is refused; no account is made', $r['location'] === '/m/login.php?google=failed' && $goUsers('gapgo-aud-'.$go.'@example.test') === 0, $r['location']);
$s = $goStart($j);
$r = $goFinish($j, $s, ['sub' => 'gapgo-sub-exp-'.$go, 'email' => 'gapgo-exp-'.$go.'@example.test', 'exp' => time() - 5]);
gap_check('(c) an expired ID token is refused', $r['location'] === '/m/login.php?google=failed' && $goUsers('gapgo-exp-'.$go.'@example.test') === 0, $r['location']);
$s = $goStart($j, '', 'register');
$r = $goFinish($j, $s, ['sub' => 'gapgo-sub-unv-'.$go, 'email' => 'gapgo-unverified-'.$go.'@example.test', 'email_verified' => false]);
gap_check('(c) an email Google has not verified is refused, back on Create account, with the reason', $r['location'] === '/m/register.php?google=unverified' && $goUsers('gapgo-unverified-'.$go.'@example.test') === 0
    && str_contains($goAlert($j, $r['location']), 'not verified with Google'), $r['location']);

/* ---- (d) a new shopper account: no password, email confirmed, no marketing consent ---- */
$newEmail = 'gapgo-new-'.$go.'@example.test'; $newSub = 'gapgo-sub-new-'.$go;
$j = ['upw_consent' => 'accepted'];
gap_request('GET', $goBase.'/m/login.php', [], $j);
$sessionBefore = (string)($j['upward_session'] ?? '');
$s = $goStart($j);
$r = $goFinish($j, $s, ['sub' => $newSub, 'email' => strtoupper($newEmail), 'given_name' => 'Newbie'.$go, 'family_name' => 'Google', 'name' => 'Newbie'.$go.' Google']);
$newRow = $db->query('SELECT * FROM guest_registration WHERE email='.gap_q($db, $newEmail))->fetch_assoc() ?: [];
$identity = $db->query("SELECT * FROM m_oauth_identities WHERE provider='google' AND subject=".gap_q($db, $newSub))->fetch_assoc() ?: [];
gap_check('(d) a Google account nobody has seen opens a new shopper account and lands on the account page', $r['status'] === 302 && $r['location'] === '/m/account.php?welcome=1' && $newRow
    && $goUsers($newEmail) === 1 && (string)$newRow['first_name'] === 'Newbie'.$go && (string)$newRow['last_name'] === 'Google' && (string)$newRow['user_status'] === '0', $r['status'].' '.$r['location']);
gap_check('(d) the account has no password, and the link to it is kept (provider, subject, account, email, when)', $newRow && (string)$newRow['password'] === '' && $identity
    && (string)$identity['user_id'] === (string)$newRow['user_id'] && (string)$identity['email'] === $newEmail && (string)$identity['created_at'] !== '' && (string)$identity['last_used_at'] !== '');
gap_check('(d) the email is marked confirmed, and no marketing consent is recorded', (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_email_verify WHERE verified=1 AND email='.gap_q($db, $newEmail)) === 1
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_marketing_consent_events WHERE action='granted' AND email=".gap_q($db, $newEmail)) === 0 && !consent_ok($newEmail));
gap_check('(d) the session id is new after sign-in (session_regenerate_id), as with a password', $sessionBefore !== '' && (string)($j['upward_session'] ?? '') !== '' && (string)($j['upward_session'] ?? '') !== $sessionBefore);
$acct = $goSignedIn($j);
gap_check('(d) signed in: the account page opens, fires CompleteRegistration (method google) once, and offers a password by email instead of "Change password"', $acct['in']
    && str_contains($acct['body'], 'Newbie'.$go) && substr_count($acct['body'], 'upwEvent("CompleteRegistration"') === 1 && str_contains($acct['body'], '"method":"google"')
    && str_contains($acct['body'], 'You sign in with Google.') && !str_contains($acct['body'], 'name="current_password"'), gap_rb_snip($acct['body']));
$again = $goSignedIn($j);
gap_check('(d) the event is sent once', $again['in'] && !str_contains($again['body'], 'upwEvent("CompleteRegistration"'));
$bc = gap_request('GET', $goBase.'/m/business-orders.php', [], $j);
gap_check('(d) a Google sign-in never opens the Business Center', $bc['status'] === 302 && str_contains($bc['location'], '/m/business-login.php'), $bc['status'].' '.$bc['location']);

/* ---- (e) the same Google account again: signs in, nothing new is made, even with a changed email ---- */
$j2 = [];
$s = $goStart($j2);
$r = $goFinish($j2, $s, ['sub' => $newSub, 'email' => 'gapgo-renamed-'.$go.'@example.test', 'given_name' => 'Renamed']);
$identity2 = $db->query("SELECT * FROM m_oauth_identities WHERE provider='google' AND subject=".gap_q($db, $newSub))->fetch_assoc() ?: [];
$acct = $goSignedIn($j2);
gap_check('(e) a known Google account signs in to its own account; no second account, and its new email is noted on the link', $r['location'] === '/m/account.php' && $acct['in'] && str_contains($acct['body'], 'Newbie'.$go)
    && $goUsers('gapgo-renamed-'.$go.'@example.test') === 0 && $goUsers($newEmail) === 1 && (string)($identity2['user_id'] ?? '') === (string)$newRow['user_id'] && (string)($identity2['email'] ?? '') === 'gapgo-renamed-'.$go.'@example.test'
    && !str_contains($acct['body'], 'upwEvent("CompleteRegistration"'), $r['location']);

/* ---- (f) an existing shopper account on the same email: linked, then signed in ---- */
$linkEmail = 'gapgo-linked-'.$go.'@example.test'; $linkId = 'GAPGOL'.strtoupper($go); $linkPassword = 'Gapgo-'.bin2hex(random_bytes(6));
$hash = password_hash($linkPassword, PASSWORD_DEFAULT);
$st = $db->prepare("INSERT INTO guest_registration (user_id,username,password,first_name,last_name,email,telephone,registration_date) VALUES (?,?,?,?,'Shopper',?,'',NOW())");
$linkFirst = 'Linked'.$go;
$st->bind_param('sssss', $linkId, $linkEmail, $hash, $linkFirst, $linkEmail); $st->execute();
gap_sql($db, 'INSERT INTO m_email_verify (email,token,verified,created_at,verified_at) VALUES ('.gap_q($db, $linkEmail).",'gapgo-token-linked',1,NOW(),NOW())");
$j3 = [];
$s = $goStart($j3, '/m/checkout.php');
$r = $goFinish($j3, $s, ['sub' => 'gapgo-sub-linked-'.$go, 'email' => $linkEmail, 'given_name' => 'Somebody']);
$acct = $goSignedIn($j3);
gap_check('(f) a new Google account on an existing shopper\'s verified email links to that account and signs in (to ?next)', $r['location'] === '/m/checkout.php' && $acct['in'] && str_contains($acct['body'], $linkFirst)
    && (string)gap_scalar($db, "SELECT user_id FROM m_oauth_identities WHERE provider='google' AND subject=".gap_q($db, 'gapgo-sub-linked-'.$go)) === $linkId && $goUsers($linkEmail) === 1, $r['location']);
$jp = [];
$pg = gap_request('GET', $goBase.'/m/login.php', [], $jp);
$pw = gap_request('POST', $goBase.'/m/login.php', ['csrf' => gap_page($pg['body'])['csrf'], 'login' => $linkEmail, 'password' => $linkPassword], $jp);
gap_check('(f) its password still works (the email was already confirmed)', $pw['status'] === 302 && password_verify($linkPassword, (string)gap_scalar($db, 'SELECT password FROM guest_registration WHERE user_id='.gap_q($db, $linkId))), $pw['status'].' '.$pw['location']);
$hijEmail = 'gapgo-early-'.$go.'@example.test'; $hijId = 'GAPGOE'.strtoupper($go);
$st = $db->prepare("INSERT INTO guest_registration (user_id,username,password,first_name,last_name,email,telephone,registration_date) VALUES (?,?,?,'Early','Bird',?,'',NOW())");
$st->bind_param('ssss', $hijId, $hijEmail, $hash, $hijEmail); $st->execute();
$j4 = [];
$s = $goStart($j4);
$r = $goFinish($j4, $s, ['sub' => 'gapgo-sub-early-'.$go, 'email' => $hijEmail]);
gap_check('(f) an account whose email was never confirmed is linked too, and its password is cleared (whoever registered the address first keeps no way in)', $r['location'] === '/m/account.php'
    && (string)gap_scalar($db, 'SELECT password FROM guest_registration WHERE user_id='.gap_q($db, $hijId)) === '' && $goSignedIn($j4)['in']
    && (int)gap_scalar($db, 'SELECT COUNT(*) FROM m_email_verify WHERE verified=1 AND email='.gap_q($db, $hijEmail)) === 1, $r['location']);

/* ---- (g) the bag stays through the sign-in ---- */
gap_sql($db, 'INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES ('.GAP_GO_BOTTLE.",'GAPGO Bag Bottle',30.00,25.00,25,25,60,'','A daily bottle.','Heart & Circulation','1','UPW-CARDIOFLOW-60',0,0,0)");
if (function_exists('catalog_publications')) catalog_publications(true);
$j5 = [];
gap_request('GET', $goBase.'/m/add.php?id='.GAP_GO_BOTTLE, [], $j5);
$bagBefore = gap_request('GET', $goBase.'/m/cart.php', [], $j5);
$s = $goStart($j5);
$r = $goFinish($j5, $s, ['sub' => $newSub, 'email' => $newEmail]);
$bagAfter = gap_request('GET', $goBase.'/m/cart.php', [], $j5);
gap_check('(g) with something in the bag, a Google sign-in goes to the bag and the bag is still there', str_contains($bagBefore['body'], 'GAPGO Bag Bottle') && $r['location'] === '/m/cart.php'
    && str_contains($bagAfter['body'], 'GAPGO Bag Bottle') && $goSignedIn($j5)['in'], $r['location'].' before:'.(int)str_contains($bagBefore['body'], 'GAPGO Bag Bottle'));

/* ---- (h) phone codes required: Google signs in and links, but makes no account, and says why ---- */
gap_setting($db, 'auth.require_phone_otp', '1');
$j6 = [];
$regOtp = gap_request('GET', $goBase.'/m/register.php', [], $j6);
$s = $goStart($j6);
$r = $goFinish($j6, $s, ['sub' => 'gapgo-sub-otp-'.$go, 'email' => 'gapgo-otp-'.$go.'@example.test']);
gap_check('(h) with phone codes required, a new Google account makes no shopper account, and the page says why', $r['location'] === '/m/login.php?google=phone_required' && $goUsers('gapgo-otp-'.$go.'@example.test') === 0
    && str_contains($goAlert($j6, $r['location']), 'New accounts need a phone number confirmed by text, which Google sign-in cannot do.'), $r['location']);
gap_check('(h) Create account offers no Google button while phone codes are required', $regOtp['status'] === 200 && !str_contains($regOtp['body'], 'google-start.php'));
$s = $goStart($j6);
$r = $goFinish($j6, $s, ['sub' => 'gapgo-sub-linked-'.$go, 'email' => $linkEmail]);
gap_check('(h) a known Google account still signs in', $r['location'] === '/m/account.php' && $goSignedIn($j6)['in'], $r['location']);
gap_setting($db, 'auth.require_phone_otp', null);

/* ---- (i) a login turned off in Admin > Customers stays off ---- */
gap_sql($db, "UPDATE guest_registration SET user_status='1' WHERE user_id=".gap_q($db, $linkId));
$j7 = [];
$s = $goStart($j7);
$r = $goFinish($j7, $s, ['sub' => 'gapgo-sub-linked-'.$go, 'email' => $linkEmail]);
gap_check('(i) a turned-off account cannot sign in with Google', $r['location'] === '/m/login.php?google=disabled' && !$goSignedIn($j7)['in'], $r['location']);
gap_sql($db, "UPDATE guest_registration SET user_status='0' WHERE user_id=".gap_q($db, $linkId));

/* ---- (j) the callback is rate limited per address ---- */
$refusedSoFar = (int)gap_scalar($db, "SELECT COUNT(*) FROM m_member_audit WHERE subject_type='customer' AND action='google_signin_failed' AND created_at>=".gap_q($db, $goSince));
gap_check('(j) only refusals count toward the limit: the address has as many counted as there were refusals, none for the sign-ins that worked',
    $refusedSoFar >= 9 && (int)gap_scalar($db, "SELECT COALESCE(MAX(hits),0) FROM m_rate WHERE rkey='google-callback:127.0.0.1'") === $refusedSoFar, 'refusals '.$refusedSoFar);
gap_sql($db, "INSERT INTO m_rate (rkey,hits,reset_at) VALUES ('google-callback:127.0.0.1',30,NOW()+INTERVAL 900 SECOND) ON DUPLICATE KEY UPDATE hits=30,reset_at=NOW()+INTERVAL 900 SECOND");
$j8 = [];
$s = $goStart($j8);
$callsBefore = count($goCalls());
$r = $goFinish($j8, $s, ['sub' => $newSub, 'email' => $newEmail]);
gap_check('(j) past 30 refusals in 15 minutes from one address, the callback waits: no token request, nobody signed in', $r['location'] === '/m/login.php?google=busy' && count($goCalls()) === $callsBefore && !$goSignedIn($j8)['in'], $r['location']);
$db->query("DELETE FROM m_rate WHERE rkey='google-callback:127.0.0.1'");

/* ---- (k) the audit log ---- */
$audit = [];
$ar = $db->query("SELECT subject_id,action,detail_json,operator_id FROM m_member_audit WHERE subject_type='customer' AND action IN ('google_signin','google_signin_failed') AND created_at>=".gap_q($db, $goSince));
while ($ar && ($row = $ar->fetch_assoc())) $audit[] = $row;
$whys = array_map(static fn($a) => (string)(json_decode($a['detail_json'], true)['why'] ?? ''), array_filter($audit, static fn($a) => $a['action'] === 'google_signin_failed'));
$hows = array_map(static fn($a) => (string)(json_decode($a['detail_json'], true)['how'] ?? ''), array_filter($audit, static fn($a) => $a['action'] === 'google_signin'));
gap_check('(k) every refusal is in the audit log with its reason', !array_diff(['state_mismatch', 'no_sign_in_in_progress', 'cancelled_at_google', 'id_token_nonce', 'id_token_aud', 'id_token_exp', 'id_token_unverified', 'phone_code_required', 'account_disabled'], $whys), implode(',', $whys));
gap_check('(k) every sign-in is in the audit log: created, known and linked, with the customer as the actor', in_array('created', $hows, true) && in_array('known', $hows, true) && in_array('linked', $hows, true)
    && (bool)array_filter($audit, static fn($a) => $a['action'] === 'google_signin' && $a['operator_id'] === 'customer:'.(string)$newRow['user_id'] && $a['subject_id'] === $newEmail), implode(',', $hows));
$auditText = json_encode($audit);
gap_check('(k) no secret, code or token is written to the audit log', !str_contains($auditText, $goSecret) && !str_contains($auditText, 'gapgo-code-') && !str_contains($auditText, 'ya29.') && !str_contains($auditText, 'stub-signature'));

$serverErrors = [];
foreach (glob($goDir.'/server-*.log') ?: [] as $logFile) foreach (@file($logFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) if (preg_match('/PHP (Warning|Notice|Deprecated|Fatal error|Parse error)/', $line)) $serverErrors[] = $line;
gap_check('(k) the pages logged no PHP warning, notice or error along the way', $serverErrors === [], implode(' | ', array_slice(array_unique($serverErrors), 0, 5)));

/* ---- clean up ---- */
foreach ($goProcs as $proc) { if (is_resource($proc)) { proc_terminate($proc); proc_close($proc); } }
$goCleanup();
if ($goCreatedUsers) $db->query('DROP TABLE guest_registration');
array_map('unlink', glob($goDir.'/*') ?: []); @rmdir($goDir);
gap_restore($db);
gap_check('(cleanup) the google signin rows are gone', (int)gap_scalar($db, "SELECT COUNT(*) FROM m_oauth_identities WHERE subject LIKE 'gapgo-%'") === 0 && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_email_verify WHERE email LIKE 'gapgo-%'") === 0
    && (int)gap_scalar($db, 'SELECT COUNT(*) FROM eshop_products WHERE product_id='.GAP_GO_BOTTLE) === 0);

/* ================================================ pdp first screen ================================================ */
echo "-- pdp first screen\n";
require_once __DIR__.'/../m/inc/auth.php';
require_once __DIR__.'/../m/inc/offers.php';
const GAP_PD_PRESS = 931501; const GAP_PD_CELL = 931502; const GAP_PD_DETOX = 931503; const GAP_PD_THRIVE = 931504; const GAP_PD_PACK4 = 931510; const GAP_PD_PACK2 = 931511;
$pdIds = implode(',', [GAP_PD_PRESS, GAP_PD_CELL, GAP_PD_DETOX, GAP_PD_THRIVE, GAP_PD_PACK4, GAP_PD_PACK2]);
$pdBuyerEmail = 'gappd-buyer@example.test'; $pdBuyerId = 'GAPPDBUYER'; $pdPartnerRef = 'GAPPD-PERSON-PARTNER';
$pdCleanup = static function () use ($db, $pdIds, $pdBuyerEmail, $pdPartnerRef): void {
    foreach (["DELETE FROM m_pack_items WHERE pack_product_id IN ({$pdIds}) OR product_id IN ({$pdIds})", "DELETE FROM m_catalog_publications WHERE product_id IN ({$pdIds})", "DELETE FROM eshop_products WHERE product_id IN ({$pdIds})",
              "DELETE FROM m_orders WHERE ref LIKE 'GAPPD-%'", "DELETE FROM m_account_credentials WHERE person_ref=".gap_q($db, $pdPartnerRef), "DELETE FROM m_people WHERE person_ref=".gap_q($db, $pdPartnerRef)] as $sql) @$db->query($sql);
    if ((int)gap_scalar($db, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='guest_registration'") > 0) @$db->query('DELETE FROM guest_registration WHERE email='.gap_q($db, $pdBuyerEmail));
};
$pdCleanup();

/* ---- fixtures: four bottles on their real labels (MaxDetox carries its approved 064 text, CellifeIQ and PressBalance their
   outcome-page text from 097), a 4-bottle and a 2-bottle pack, Mix & save at 2/3/4 bottles = 5/10/15%, WELCOME15 live and
   first-order only ---- */
$pdCopy = require __DIR__.'/../database/seed/product_copy_064.php';
foreach ((array)((require __DIR__.'/../database/seed/product_copy_097.php')['text'] ?? []) as $pdSku => $pdText) if (in_array($pdSku, ['UPW-CELLIFEIQ-60', 'UPW-PRESSBALANCE-60'], true)) $pdCopy['text'][$pdSku] = $pdText;
$pdIns = $db->prepare("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (?,?,?,?,25,25,?,'',?,?,'1',?,?,0,?)");
foreach ([[GAP_PD_PRESS, 'GAPPD Press', 39.99, 33.00, 50, (string)$pdCopy['text']['UPW-PRESSBALANCE-60'], 'Healthy Blood Pressure', 'UPW-PRESSBALANCE-60', 0, 0],
          [GAP_PD_CELL, 'GAPPD Cell', 39.99, 33.00, 50, (string)$pdCopy['text']['UPW-CELLIFEIQ-60'], 'Antioxidant Support', 'UPW-CELLIFEIQ-60', 0, 0],
          [GAP_PD_DETOX, 'GAPPD Detox', 35.78, 30.00, 50, (string)$pdCopy['text']['UPW-MAXDETOX-60'], 'Cleanse & Digestive Support', 'UPW-MAXDETOX-60', 0, 0],
          [GAP_PD_THRIVE, 'GAPPD Thrive', 30.00, 25.00, 50, 'A daily multivitamin.', 'Daily Nutrition', 'UPW-THRIVE-60', 0, 0],
          [GAP_PD_PACK4, 'GAPPD Four Pack', 150.00, 120.00, 0, 'Four bottles.', 'Packs', 'GAPPD-PACK4', 1, 1],
          [GAP_PD_PACK2, 'GAPPD Two Pack', 70.00, 55.00, 0, 'Two bottles.', 'Packs', 'GAPPD-PACK2', 1, 1]] as [$pid, $name, $price, $dp, $qty, $desc, $cat, $sku, $isPack, $type]) {
    $pdIns->bind_param('isddisssii', $pid, $name, $price, $dp, $qty, $desc, $cat, $sku, $isPack, $type);
    if (!$pdIns->execute()) throw new RuntimeException('pdp fixture failed: '.$db->error);
}
pack_items_save($db, GAP_PD_PACK4, [GAP_PD_PRESS => 2, GAP_PD_CELL => 2]);   /* 4 bottles at 39.99 less 15%: 33.99 each, 135.96 */
pack_items_save($db, GAP_PD_PACK2, [GAP_PD_THRIVE => 1, GAP_PD_DETOX => 1]); /* 30.00 and 35.78 less 5%: 62.49, which does not split evenly */
if (function_exists('catalog_publications')) catalog_publications(true);
$pdOffers = []; $r = $db->query("SELECT id,active FROM m_offers WHERE type='routine'"); while ($r && ($row = $r->fetch_assoc())) $pdOffers[(int)$row['id']] = (int)$row['active'];
gap_sql($db, "UPDATE m_offers SET active=1 WHERE type='routine'"); routine_tiers(true);
$pdPromo = $db->query("SELECT value,active,first_order_only,kind FROM m_promos WHERE code='WELCOME15'")->fetch_assoc();
gap_sql($db, "UPDATE m_promos SET value=15,active=1,first_order_only=1,kind='percent' WHERE code='WELCOME15'");
gap_setting($db, 'ops.welcome_offer_code', 'WELCOME15');
gap_setting($db, 'ops.promotions_enabled', '1');
gap_env('WELCOME_OFFER_CODE', null); gap_env('PROMOTIONS_ENABLED', null);
$pdNgProgram = (int)gap_scalar($db, "SELECT brand_partner_program FROM m_countries WHERE country_code='NG'");
gap_sql($db, "UPDATE m_countries SET brand_partner_program=1 WHERE country_code='NG'"); countries_all(false, true);
$pdUs = country_get('US');
$pdPack4 = product(GAP_PD_PACK4); $pdPack2 = product(GAP_PD_PACK2);
$pdU4 = $pdPack4 ? price_unit($pdPack4, 'retail', $pdUs) : ['local' => 0]; $pdU2 = $pdPack2 ? price_unit($pdPack2, 'retail', $pdUs) : ['local' => 0];
gap_check('(fixture) Mix & save is 2/3/4 bottles = 5/10/15%, WELCOME15 is the 15% first-order welcome offer, and the packs cost their bottles less Mix & save',
    routine_tiers() === [2 => 5, 3 => 10, 4 => 15] && welcome_offer_line() === '15% off your first order' && !empty(welcome_offer()['first_order_only'])
    && abs((float)$pdU4['local'] - 135.96) < 0.001 && abs((float)$pdU2['local'] - 62.49) < 0.001 && pack_saving($pdPack4, $pdUs) === 0.0,
    json_encode(['tiers' => routine_tiers(), 'welcome' => welcome_offer_line(), 'pack4' => $pdU4['local'], 'pack2' => $pdU2['local']]));

/* the renderer marks every PHP warning and fatal (PHP-ERROR, PHP-FATAL); the page text itself may say "Notice:" (Thrive's label does) */
$pdClean = static fn(string $html): bool => $html !== '' && preg_match('/PHP-(ERROR|FATAL)|Fatal error/', $html) !== 1;
$pdPage = static fn(int $id, array $session = []): string => gap_rb_page('product.php', ['id' => $id], [], $session + ['m_country' => 'US']);
$pdHero = static fn(string $html): string => gap_between($html, '<body>', '<section class="pd-banner');   /* the strip, the header and the buy column */

/* ---- PressBalance: the outcome headline and five benefits, then the price, the one offer, the button ---- */
$press = $pdPage(GAP_PD_PRESS);
$pressOut = product_outcome('UPW-PRESSBALANCE-60');
$head = esc((string)$pressOut['pd_head']);
gap_check('(a) the PressBalance page renders cleanly', $pdClean($press) && str_contains($press, '<h1>GAPPD Press</h1>'), gap_rb_snip($press));
gap_check('(a) its outcome headline shows once, with its dagger', substr_count($press, $head) === 1 && str_contains($press, '<p class="pd-outcome">'.$head.'<sup>&dagger;</sup></p>'));
$points = gap_between($press, '<ul class="pd-points">', '</ul>');
preg_match_all('~<li>(.*?)</li>~s', $points, $pli);
gap_check('(a) five benefits under it, each a label claim ending in its dagger', count($pli[0]) === 5 && !array_filter($pli[0], static fn($li) => !str_ends_with($li, '<sup>&dagger;</sup></li>'))
    && str_contains($points, 'with 400 mg of aged garlic (4 mg SAC) and 300 mg of hibiscus<sup>&dagger;</sup>'), $points);
$pos = []; foreach (['h1' => '<h1>GAPPD Press</h1>', 'outcome' => 'class="pd-outcome"', 'points' => 'class="pd-points"', 'price' => 'class="price"', 'button' => 'id="addBtn"', 'pitch' => 'class="pd-pitch"', 'benefits' => '<h2>Benefits</h2>'] as $k => $needle) $pos[$k] = strpos($press, $needle);
$ordered = !in_array(false, $pos, true); $prev = -1; foreach ($pos as $at) { if ($at === false || $at <= $prev) { $ordered = false; break; } $prev = $at; }
gap_check('(a) in order: name, headline, benefits, price, button, then the pitch opening the Benefits block', $ordered && substr_count($press, 'class="pd-pitch"') === 1, json_encode($pos));
$pressHero = $pdHero($press);
$woAt = strpos($pressHero, '15% off your first order');
gap_check('(b) the welcome offer is stated once on the first screen, between the price and the supply ladder, with a link that opens the sign-up box',
    substr_count($pressHero, '15% off your first order') === 1 && $woAt !== false && $woAt > (int)strpos($pressHero, 'class="price"') && $woAt < (int)strpos($pressHero, 'id="ladder"')
    && str_contains($pressHero, '<p class="pd-offer">New here? Take <b>15% off your first order</b>. <a href="#footLead" class="js-join">Get the code</a></p>'), substr_count($pressHero, '15% off your first order').' at '.var_export($woAt, true));
/* the link works as the header pill does: it opens the sign-up popup when the footer prints one (that depends on the
   visitor's country being ready for checkout, which earlier suites in a full run change) and otherwise jumps to the
   footer's sign-up box, which is always there */
gap_check('(b) the header leaves its welcome pill off on the product page; the sign-up box the link opens is still in the footer', !str_contains($press, 'id="joinPill"') && str_contains($press, 'id="footLead"'));
gap_check('(b) Mix & save is stated once on the page, under the supply ladder', substr_count($press, 'Mix &amp; save: any 2 bottles') === 1
    && str_contains($press, '<p class="pd-mix">Mix &amp; save: any 2 bottles save 5%, 3 save 10%, 4 or more save 15%. Applied in your bag.</p>') && strpos($press, 'class="pd-mix"') > strpos($press, 'id="ladder"'));
$trust = gap_between($press, '<div class="mk-trust"', '</div></div>');
gap_check('(b) the trust strip keeps orders, the guarantee and free shipping, and drops only the Mix & save statement here', $trust === '' || (!str_contains($trust, 'Mix &amp; save') && (str_contains($trust, 'money-back') || str_contains($trust, 'shipping') || str_contains($trust, 'orders shipped'))), strip_tags($trust));

/* ---- CellifeIQ, MaxDetox and Thrive: their own first screens ---- */
$cell = $pdPage(GAP_PD_CELL);
$cellPts = gap_between($cell, '<ul class="pd-points">', '</ul>');
gap_check('(c) CellifeIQ opens with its eyebrow, its own headline, five benefits with the branded forms, and never a glutathione amount', $pdClean($cell)
    && str_contains($cell, '<div class="clab">Skin · Energy · Cell renewal</div>') && str_contains($cell, '<p class="pd-outcome">'.esc((string)product_outcome('UPW-CELLIFEIQ-60')['pd_head']).'<sup>&dagger;</sup></p>')
    && substr_count($cellPts, '<li>') === 5 && substr_count($cellPts, '<sup>&dagger;</sup></li>') === 5 && str_contains($cellPts, 'Opitac® and Emothion®') && stripos($cell, ' mg of glutathione') === false, gap_rb_snip($cell));
gap_check('(c) CellifeIQ draws its outcome page: the premium ingredients, five outcome sections with both figures, the five-stage timeline and its pitch from the 097 text',
    str_contains($cell, '<section class="pd-key"') && substr_count($cell, '<article class="pd-does-item"') === 5 && str_contains($cell, 'id="fig-renewal"') && str_contains($cell, 'id="fig-relay"')
    && substr_count(gap_between($cell, '<ol class="expect-steps pd-timeline">', '</ol>'), '<li>') === 5 && str_contains($cell, 'the only one with FDA GRAS-notified status') && !str_contains($cell, '<section class="pd-story"'), gap_rb_snip($cell));
$detox = $pdPage(GAP_PD_DETOX);
$detoxPts = gap_between($detox, '<ul class="pd-points">', '</ul>');
gap_check('(c) MaxDetox: its outcome headline (approved 2026-12-08), five benefits, the weight-loss one last with its condition, and still no supply ladder',
    $pdClean($detox) && str_contains($detox, '<p class="pd-outcome">Regular mornings and a lighter feel: a seven-night herbal cleanse timed to work overnight.<sup>&dagger;</sup></p>') && substr_count($detoxPts, '<li>') === 5
    && str_ends_with($detoxPts, '<li>Supports weight loss as part of a diet and exercise program<sup>&dagger;</sup></li>') && !str_contains($detox, 'id="ladder"') && str_contains($detox, 'A program of up to 7 days'), gap_rb_snip($detox));
gap_check('(c) MaxDetox states Mix & save once by its button, since its one-time bottles take it too', substr_count($detox, 'Mix &amp; save: any 2 bottles') === 1 && str_contains($detox, 'class="pd-mix"'));
$thrive = $pdPage(GAP_PD_THRIVE);
/* Thrive's outcome page (approved 2026-12-08): its eyebrow, its own headline and five benefits */
$thrivePts = gap_between($thrive, '<ul class="pd-points">', '</ul>');
gap_check('(c) Thrive: its eyebrow, its headline and five benefits; a product with no description keeps its pitch where it was', $pdClean($thrive)
    && str_contains($thrive, '<div class="clab">'.pd_rich((string)product_outcome('UPW-THRIVE-60')['eyebrow']).'</div>') && str_contains($thrive, '<p class="pd-outcome">'.esc((string)product_outcome('UPW-THRIVE-60')['pd_head']).'<sup>&dagger;</sup></p>')
    && substr_count($thrivePts, '<li>') === 5 && substr_count($thrivePts, '<sup>&dagger;</sup></li>') === 5 && !str_contains($thrive, '<h2>Benefits</h2>') && str_contains($thrive, '<p class="pd-pitch">A daily multivitamin.<sup>&dagger;</sup></p>'), gap_rb_snip($thrive));
gap_check('(c) with the benefits up top, the label claim chips are not printed again under them', !str_contains($thrive, 'class="pd-claims"') && !str_contains($press, 'class="pd-claims"'));

/* ---- packs: Mix & save is already in the price, said so; no offer, no benefits list, no struck price ---- */
$pack4 = $pdPage(GAP_PD_PACK4);
gap_check('(d) the 4-bottle pack page says Mix & save 15% is already in its price, with the bottle price it splits into',
    $pdClean($pack4) && str_contains($pack4, '<p class="pd-perday"><b>Mix &amp; save 15% is already in this price</b> &middot; 4 bottles at $33.99 each</p>'), gap_rb_snip($pack4));
gap_check('(d) the pack page has no first-screen benefits, no welcome offer, no struck price and no "so you keep"', !str_contains($pack4, 'class="pd-points"') && !str_contains($pack4, 'class="pd-offer"')
    && !str_contains($pack4, 'class="pd-was"') && !str_contains($pack4, 'so you keep') && !str_contains($pack4, 'id="joinPill"'));
$pack2 = $pdPage(GAP_PD_PACK2);
gap_check('(d) the 2-bottle pack shows 5%, and no per-bottle price because 62.49 does not split evenly', $pdClean($pack2) && str_contains($pack2, '<p class="pd-perday"><b>Mix &amp; save 5% is already in this price</b></p>') && !str_contains($pack2, 'bottles at '), gap_rb_snip($pack2));
$bundlesPage = gap_rb_page('bundles.php', [], [], ['m_country' => 'US']);
$card4 = gap_between($bundlesPage, 'GAPPD Four Pack</h3>', '</div></div>'); $card2 = gap_between($bundlesPage, 'GAPPD Two Pack</h3>', '</div></div>');
gap_check('(d) on the Packs page the cards say Mix & save is included (with the bottle price only where it splits evenly), and the page says it once',
    $pdClean($bundlesPage) && str_contains($card4, '<div class="pday">Mix &amp; save 15% included &middot; $33.99 a bottle</div>') && str_contains($card2, '<div class="pday">Mix &amp; save 5% included</div>') && !str_contains($card4, '<s>')
    && str_contains($bundlesPage, 'A pack costs what its bottles cost together in one bag, with Mix &amp; save already taken off. Its bottles also count toward Mix &amp; save on any single bottles you add.'), gap_rb_snip($bundlesPage).' | '.strip_tags($card4));

/* ---- a Brand Partner at member prices: no welcome offer, no Mix & save ---- */
$pdHash = hash('sha256', 'gappd-partner@example.test');
$st = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES (?,'distributor','GAPPD-PARTNER','gappd-partner@example.test',?,'GAPPD Partner','active',?)");
$pdSource = hash('sha256', 'close-gap|pdp|partner'); $st->bind_param('sss', $pdPartnerRef, $pdHash, $pdSource); $st->execute();
$pdPw = password_hash('not-used-in-this-test', PASSWORD_DEFAULT);
$st = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at) VALUES (?,?,'active',NOW())"); $st->bind_param('ss', $pdPartnerRef, $pdPw); $st->execute();
$partnerSession = ['m_person_ref' => $pdPartnerRef, 'm_business_login_at' => time(), 'm_last_seen' => time(), 'm_country' => 'NG'];
$member = $pdPage(GAP_PD_PRESS, $partnerSession);
gap_check('(e) at Brand Partner prices the page shows the member price and neither the welcome offer nor Mix & save', $pdClean($member) && str_contains($member, 'Brand Partner price') && !str_contains($member, 'class="pd-offer"')
    && !str_contains($member, 'class="pd-mix"') && !str_contains($member, 'Mix &amp; save: any') && str_contains($member, 'class="pd-points"'), gap_rb_snip($member));
$memberPack = $pdPage(GAP_PD_PACK4, $partnerSession);
gap_check('(e) a pack at Brand Partner prices does not claim Mix & save', $pdClean($memberPack) && !str_contains($memberPack, 'is already in this price'), gap_rb_snip($memberPack));

/* ---- a signed-in shopper who has bought before: no welcome offer ---- */
$pdCreatedUsers = false;
if ((int)gap_scalar($db, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='guest_registration'") === 0) {
    $pdCreatedUsers = true;
    gap_sql($db, "CREATE TABLE guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '', username VARCHAR(190) NOT NULL DEFAULT '', password VARCHAR(255) NOT NULL, first_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '', admin_status VARCHAR(8) NOT NULL DEFAULT '0', user_status VARCHAR(8) NOT NULL DEFAULT '0', registration_date DATETIME NULL, reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront', UNIQUE KEY uq_guest_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
$pdBuyerHash = password_hash('Gap-'.bin2hex(random_bytes(6)), PASSWORD_DEFAULT);
$st = $db->prepare("INSERT INTO guest_registration (user_id,username,password,first_name,last_name,email,telephone,registration_date) VALUES (?,?,?,'Gap','Returning',?,'',NOW())");
$st->bind_param('ssss', $pdBuyerId, $pdBuyerEmail, $pdBuyerHash, $pdBuyerEmail); $st->execute();
$buyerSession = ['m_uid' => $pdBuyerId, 'customerr_id' => $pdBuyerId, 'login_time' => time(), 'm_last_seen' => time(), 'm_pwfp' => auth_password_fingerprint($pdBuyerHash)];
$newBuyer = $pdPage(GAP_PD_PRESS, $buyerSession);
gap_check('(f) signed in with no order yet, the shopper still sees the welcome offer', $pdClean($newBuyer) && str_contains($newBuyer, 'Sign out') && str_contains($newBuyer, 'class="pd-offer"'), gap_rb_snip($newBuyer));
gap_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,total,amount_captured,sales_rate,currency,paid_at,created_at,price_channel) VALUES ('GAPPD-1',".gap_q($db, $pdBuyerEmail).",'Gap Returning','paid','captured',39.99,39.99,1,'USD',NOW(),NOW(),'retail')");
$returning = $pdPage(GAP_PD_PRESS, $buyerSession);
gap_check('(f) once that shopper has a paid order, the page offers no first-order code', $pdClean($returning) && str_contains($returning, 'Sign out') && !str_contains($returning, 'class="pd-offer"') && !str_contains($pdHero($returning), 'off your first order'), gap_rb_snip($returning));

/* ---- the home page and the shop keep their header as it was; the shop card reads the label's count ---- */
$home = gap_rb_page('index.php', [], [], ['m_country' => 'US']);
$homeTrust = gap_between($home, '<div class="mk-trust"', '</div></div>');
gap_check('(g) the home page keeps its welcome pill and the trust strip\'s Mix & save statement, and has no product-page offer line', $pdClean($home) && str_contains($home, 'id="joinPill"')
    && str_contains($homeTrust, 'Mix &amp; save: any 2 bottles save 5%, 3 save 10%, 4 or more save 15%') && !str_contains($home, 'class="pd-offer"') && !str_contains($home, 'class="pd-mix"'), gap_rb_snip($home));
$shop = gap_rb_page('shop.php', [], [], ['m_country' => 'US']);
$thriveCard = gap_between($shop, 'GAPPD Thrive</h3>', '</div></div>');
gap_check('(g) the shop keeps its welcome pill and Mix & save statement, and the Thrive card reads "60 Tablets", as its label does',
    $pdClean($shop) && str_contains($shop, 'id="joinPill"') && str_contains(gap_between($shop, '<div class="mk-trust"', '</div></div>'), 'Mix &amp; save: any 2 bottles') && str_contains($thriveCard, '<div class="pcount">60 Tablets</div>') && !str_contains($thriveCard, 'Capsules'), gap_rb_snip($shop).' | '.strip_tags($thriveCard));
$pressCard = gap_between($shop, 'GAPPD Press</h3>', '</div></div>');
gap_check('(g) a capsule bottle\'s card still reads its capsule count', str_contains($pressCard, '<div class="pcount">60 Capsules</div>'), strip_tags($pressCard));

/* ---- clean up ---- */
$pdCleanup();
if ($pdCreatedUsers) $db->query('DROP TABLE guest_registration');
foreach ($pdOffers as $id => $active) $db->query("UPDATE m_offers SET active={$active} WHERE id={$id}");
routine_tiers(true);
if ($pdPromo) $db->query("UPDATE m_promos SET value=".(int)$pdPromo['value'].",active=".(int)$pdPromo['active'].",first_order_only=".(int)$pdPromo['first_order_only'].",kind=".gap_q($db, (string)$pdPromo['kind'])." WHERE code='WELCOME15'");
$db->query("UPDATE m_countries SET brand_partner_program={$pdNgProgram} WHERE country_code='NG'"); countries_all(false, true);
gap_restore($db);
gap_check('(cleanup) the pdp first screen rows are gone', (int)gap_scalar($db, "SELECT COUNT(*) FROM eshop_products WHERE product_id IN ({$pdIds})") === 0 && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_pack_items WHERE pack_product_id IN ({$pdIds})") === 0
    && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_orders WHERE ref LIKE 'GAPPD-%'") === 0 && (int)gap_scalar($db, "SELECT COUNT(*) FROM m_people WHERE person_ref=".gap_q($db, $pdPartnerRef)) === 0);

echo $failures === 0 ? "\nCLOSE GAP INTEGRATION PASS\n" : "\n{$failures} CLOSE GAP INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
