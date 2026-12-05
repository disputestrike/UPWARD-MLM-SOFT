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
 * Paystack and PayPal are stand-ins (tests/fixtures/checkout_gateway_stub.php in the web server, a transport here that
 * answers 404). Nothing reaches the network.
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
gap_check('(k) the confirmation email repeats the terms agreed to and says how to cancel', str_contains($startedMail, esc((string)($consent['text'] ?? 'none'))) && str_contains($startedMail, 'Cancel any time from your <a href="') && str_contains($startedMail, '/m/subscription.php">Smartship page</a>.'), substr(strip_tags($startedMail), 0, 300));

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

/* ---- clean up ---- */
if (is_resource($server)) { proc_terminate($server); proc_close($server); }
foreach ((array)glob($stubDir.'/*') as $file) @unlink((string)$file);
@rmdir($stubDir);
$sr = $db->query('SELECT token_key FROM m_checkout_submissions'); while ($sr && ($row = $sr->fetch_row())) if (!isset($submissionsBefore[(string)$row[0]])) $db->query('DELETE FROM m_checkout_submissions WHERE token_key='.gap_q($db, (string)$row[0]));
foreach ($zonesBefore as $zoneId => $active) $db->query('UPDATE m_shipping_zones SET active='.(int)$active.' WHERE id='.(int)$zoneId);
if ($createdUsers) $db->query('DROP TABLE guest_registration');
else foreach ($users as $user) $db->query('DELETE FROM guest_registration WHERE user_id='.gap_q($db, $user['id']));
$ssCleanup();
gap_restore($db);

echo $failures === 0 ? "\nCLOSE GAP INTEGRATION PASS\n" : "\n{$failures} CLOSE GAP INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
