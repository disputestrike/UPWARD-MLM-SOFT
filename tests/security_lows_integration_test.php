<?php
declare(strict_types=1);

/*
 * The low-severity findings of the security review of 2026-12-03, against a real database. Pages are requested over
 * HTTP from PHP's built-in server (one server per setup under test); the Payouts admin page is rendered in a child
 * PHP process with an operator session.
 *
 *  1. A customer whose storefront login is turned off in Admin > Customers is signed out on the next request; the open
 *     session ends and does not come back when the login is turned on again.
 *  2. A first-order code cannot be kept on several unpaid reserved orders: a reserved, unpaid order that carries the
 *     code counts as a first order for that email or account, and checkout refuses a hand-made "reserve" post
 *     whenever Paystack, PayPal or bank transfer is offered.
 *  3. Only codes that match nothing count toward the promo-code limit: 20 misses from one address block that address,
 *     while a real code applied many times from one address is never blocked.
 *  4. Referral cash-outs: a PayPal address other than the account email must be verified, every request is emailed to
 *     the account's own address, and Admin > Payouts flags a request whose PayPal address differs from the partner's
 *     last paid one.
 *
 * Every account, order, promo, product and partner row here is made by this test with lowsec-* names and @example.test
 * emails, and removed at the end.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if (strlen((string)getenv('APP_SECRET')) < 32) putenv('APP_SECRET=security-lows-ci-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');
/* the partner program, as the payout pages see it (the storefront servers below are started without these) */
$partnerEnv = ['COMMISSIONS_ENABLED' => '1', 'PARTNER_PROGRAM_ENABLED' => '1', 'PARTNER_TERMS_VERSION' => 'lowsec-terms-v1',
    'PARTNER_DISCLOSURE_VERSION' => 'lowsec-disclosure-v1', 'COMMISSION_RATE' => '0.15', 'PAYOUTS_ENABLED' => '1', 'PAYOUT_MIN' => '10'];
$controlled = array_merge(array_keys($partnerEnv), ['PROMOTIONS_ENABLED', 'TRUST_PROXY_HEADERS', 'ADMIN_OPERATORS_JSON', 'ADMIN_PASSWORD_HASH', 'PAYMENT_CURRENCY',
    'PAYSTACK_SECRET_KEY', 'PAYSTACK_PUBLIC_KEY', 'PAYPAL_CLIENT_ID', 'PAYPAL_SECRET', 'PAYPAL_WEBHOOK_ID', 'PAYPAL_MERCHANT_ID', 'PAYPAL_ENV']);
foreach ($controlled as $name) putenv($name);
foreach ($partnerEnv as $name => $value) putenv($name.'='.$value);
putenv('PROMOTIONS_ENABLED=1');
/* checkout opens only with these switches; set them on the test servers so a switch another test left off in the
   shared database cannot close checkout here */
$checkoutEnv = ['CHECKOUT_ENABLED' => '1', 'PRICING_APPROVAL_REF' => 'lowsec-pricing', 'FULFILLMENT_APPROVAL_REF' => 'lowsec-fulfillment', 'SHIPPING_FLAT_RATE' => '5'];
require_once __DIR__.'/../m/inc/auth.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/commission.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function ls_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.substr(trim((string)preg_replace('/\s+/', ' ', $detail)), 0, 400).']')."\n";
    if (!$ok) $failures++;
}
function ls_scalar(mysqli $db, string $sql): mixed { $r = $db->query($sql); if (!$r) return null; $row = $r->fetch_row(); return $row[0] ?? null; }
function ls_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }

/* ---------- web servers: PHP's built-in server, one per setup ---------- */
$lsServers = [];
function ls_server(array $env): int
{
    global $lsServers, $controlled;
    $port = random_int(20700, 21400);
    while (isset($lsServers[$port])) $port = random_int(20700, 21400);
    $log = tempnam(sys_get_temp_dir(), 'lssv');
    $base = getenv();
    foreach ($controlled as $drop) unset($base[$drop]);
    $process = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-d', 'display_errors=0', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)],
        [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $log, 'a']], $pipes, dirname(__DIR__), array_merge($base, ['APP_ENV' => 'test', 'TRUST_PROXY_HEADERS' => '1'], $env));
    $up = false;
    for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
    $lsServers[$port] = ['process' => $process, 'log' => $log];
    ls_check('a test web server started', $up);
    return $port;
}
register_shutdown_function(static function (): void {
    global $lsServers;
    foreach ($lsServers as $server) { if (is_resource($server['process'])) { proc_terminate($server['process']); proc_close($server['process']); } @unlink($server['log']); }
});
/* One request from $ip (the servers trust the proxy header), as a visitor in the United States. Redirects are not followed. */
function ls_http(int $port, string $method, string $path, array &$jar, array $form = [], string $ip = '203.0.113.200'): array
{
    $headers = ['Accept: text/html', 'X-Forwarded-For: '.$ip, 'CF-IPCountry: US'];
    if ($jar) $headers[] = 'Cookie: '.implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar));
    $options = ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 90];
    if ($method === 'POST') { $headers[] = 'Content-Type: application/x-www-form-urlencoded'; $options['content'] = http_build_query($form); }
    $options['header'] = implode("\r\n", $headers)."\r\n";
    $body = @file_get_contents('http://127.0.0.1:'.$port.$path, false, stream_context_create(['http' => $options]));
    $lines = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
    $status = 0; $location = '';
    foreach ($lines as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $status = (int)$m[1];
        elseif (stripos($line, 'Location:') === 0) $location = trim(substr($line, 9));
        elseif (stripos($line, 'Set-Cookie:') === 0 && preg_match('/^\s*([^=;\s]+)=([^;]*)/', substr($line, 11), $c)) {
            if ($c[2] === '' || $c[2] === 'deleted') unset($jar[$c[1]]); else $jar[$c[1]] = $c[2];
        }
    }
    return ['status' => $status, 'location' => $location, 'body' => (string)$body];
}
function ls_log(int $port): string { global $lsServers; $lines = @file($lsServers[$port]['log'] ?? '') ?: []; return implode(' | ', array_map('trim', array_slice(array_filter($lines, static fn($l) => stripos($l, 'error') !== false || stripos($l, 'warning') !== false), -3))); }
function ls_field(string $html, string $name): string { return preg_match('/<input[^>]*\sname="'.preg_quote($name, '/').'"[^>]*?\svalue="([^"]*)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : ''; }
function ls_alert(string $html): string
{
    $out = [];
    if (preg_match_all('/<div class="auth-alert[^"]*"[^>]*>(.*?)<\/div>/s', $html, $all)) foreach ($all[1] as $a) $out[] = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($a), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    return implode(' | ', array_filter($out));
}
function ls_signin(int $port, string $login, string $password, string $ip, ?array &$jar = null): array
{
    $jar = [];
    $page = ls_http($port, 'GET', '/m/login.php', $jar, [], $ip);
    return ls_http($port, 'POST', '/m/login.php', $jar, ['csrf' => ls_field($page['body'], 'csrf'), 'login' => $login, 'password' => $password], $ip);
}

/* ---------- admin pages: a child PHP process with an operator session ---------- */
$csrf = 'security-lows-test-csrf';
$operatorsJson = (string)json_encode([
    ['id' => 'OP-LS-FIN', 'email' => 'op-ls-fin@example.test', 'password_hash' => password_hash('security-lows-operator', PASSWORD_BCRYPT, ['cost' => 4]), 'role' => 'finance'],
], JSON_UNESCAPED_SLASHES);
function ls_render(string $page, array $session, array $env = []): array
{
    global $operatorsJson, $controlled;
    $root = dirname(__DIR__);
    $payload = base64_encode((string)json_encode(['root' => $root, 'file' => $root.'/'.$page, 'script' => '/'.$page, 'session' => $session]));
    $code = <<<'PHP'
$s = json_decode(base64_decode($argv[1]), true);
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['SCRIPT_NAME'] = $s['script']; $_SERVER['PHP_SELF'] = $s['script']; $_SERVER['REQUEST_URI'] = $s['script'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = []; $_POST = [];
require $s['root'].'/m/inc/lib.php';
foreach ($s['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($s['file']));
require $s['file'];
PHP;
    $base = getenv();
    foreach ($controlled as $drop) unset($base[$drop]);
    $errorFile = tempnam(sys_get_temp_dir(), 'lsrn');
    $process = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-r', $code, '--', $payload],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $errorFile, 'w']], $pipes, $root, array_merge($base, ['APP_ENV' => 'test', 'ADMIN_OPERATORS_JSON' => $operatorsJson], $env));
    if (!is_resource($process)) return ['', 'could not start php'];
    fclose($pipes[0]);
    $output = (string)stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    proc_close($process);
    $errors = (string)file_get_contents($errorFile);
    @unlink($errorFile);
    return [$output, $errors];
}
$finance = ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => 'OP-LS-FIN',
    'm_admin_role' => 'finance', 'm_admin_email' => 'op-ls-fin@example.test', 'm_admin_session_version' => 1, 'm_csrf' => $csrf];

/* ---------- fixtures ---------- */
/* the public pages read the products table and sign-up writes the customer table, which a fresh test database does not
   have (same definitions as the checkout and security tests) */
$db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) $db->query("ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
$madeGuestTable = (int)ls_scalar($db, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guest_registration'") === 0;
$db->query("CREATE TABLE IF NOT EXISTS guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '',
  username VARCHAR(190) NOT NULL DEFAULT '', password VARCHAR(255) NOT NULL, first_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '',
  admin_status VARCHAR(8) NOT NULL DEFAULT '0', user_status VARCHAR(8) NOT NULL DEFAULT '0', registration_date DATETIME NULL, reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront', dob DATE NULL,
  phone VARCHAR(32) NOT NULL DEFAULT '', phone_verified_at DATETIME NULL, UNIQUE KEY uq_guest_user_id (user_id), UNIQUE KEY uq_guest_email (email)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
/* an earlier test in the suite may leave this table behind with fewer columns: add what sign-up needs */
$have = []; $idAuto = true; $gc = $db->query('SHOW COLUMNS FROM guest_registration');
while ($gc && ($col = $gc->fetch_assoc())) { $have[$col['Field']] = true; if ($col['Field'] === 'id') $idAuto = stripos((string)$col['Extra'], 'auto_increment') !== false; }
if (!$idAuto) $db->query('ALTER TABLE guest_registration MODIFY id BIGINT NOT NULL AUTO_INCREMENT');
foreach (['ref_id' => "VARCHAR(110) NOT NULL DEFAULT ''", 'nom_id' => "VARCHAR(110) NOT NULL DEFAULT ''", 'username' => "VARCHAR(190) NOT NULL DEFAULT ''", 'password' => "VARCHAR(255) NOT NULL DEFAULT ''",
    'first_name' => "VARCHAR(80) NOT NULL DEFAULT ''", 'last_name' => "VARCHAR(80) NOT NULL DEFAULT ''", 'telephone' => "VARCHAR(60) NOT NULL DEFAULT ''", 'admin_status' => "VARCHAR(8) NOT NULL DEFAULT '0'",
    'user_status' => "VARCHAR(8) NOT NULL DEFAULT '0'", 'registration_date' => 'DATETIME NULL', 'reg_from' => "VARCHAR(40) NOT NULL DEFAULT 'storefront'", 'dob' => 'DATE NULL',
    'phone' => "VARCHAR(32) NOT NULL DEFAULT ''", 'phone_verified_at' => 'DATETIME NULL'] as $name => $def) {
    if (!isset($have[$name])) $db->query('ALTER TABLE guest_registration ADD COLUMN '.$name.' '.$def);
}
$product = 900461;
$fnRefs = "'UP-10E5A001','UP-10E5A002','UP-10E5A003','UP-10E5A004','UP-10E5A005'";
$ips = "'203.0.113.150','203.0.113.151','203.0.113.152','203.0.113.160','203.0.113.161','203.0.113.162','203.0.113.163','203.0.113.170','203.0.113.171','203.0.113.172'";
$cleanup = static function () use ($db, $product, $ips): void {
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE email LIKE 'lowsec-%@example.test') x)");
    @$db->query("DELETE FROM m_order_state_events WHERE order_ref IN (SELECT ref FROM (SELECT ref FROM m_orders WHERE email LIKE 'lowsec-%@example.test') x)");
    $db->query("DELETE FROM m_orders WHERE email LIKE 'lowsec-%@example.test'");
    $profiles = "SELECT id FROM (SELECT id FROM m_partner_profiles WHERE partner_ref='PLOWSEC1') x";
    foreach (['m_payout_requests', 'm_partner_ledger', 'm_partner_balances'] as $table) $db->query("DELETE FROM {$table} WHERE partner_profile_id IN ({$profiles})");
    $db->query("DELETE FROM m_partner_profiles WHERE partner_ref='PLOWSEC1'");
    foreach (['m_email_queue' => 'to_email', 'm_email_verify' => 'email', 'm_crm_contacts' => 'email', 'm_customer_admin_profiles' => 'email', 'm_addresses' => 'email',
              'm_marketing_consent_events' => 'email', 'm_leads' => 'email', 'm_carts' => 'email'] as $table => $column) {
        @$db->query("DELETE FROM {$table} WHERE {$column} LIKE 'lowsec-%@example.test'");
    }
    @$db->query("DELETE FROM guest_registration WHERE email LIKE 'lowsec-%@example.test'");
    $db->query("DELETE FROM m_promos WHERE code IN ('LOWSECFIRST','LOWSECOK','LOWSECANY')");
    $db->query("DELETE FROM eshop_products WHERE product_id={$product}");
    $like = [];
    foreach (explode(',', str_replace("'", '', $ips)) as $ip) $like[] = "rkey LIKE '%:".$ip."'";
    $db->query('DELETE FROM m_rate WHERE '.implode(' OR ', $like)." OR rkey LIKE 'login-id:%'");
};
$cleanup();
$db->query("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES ({$product},'LOWSEC Bottle',30.00,25.00,25,25,60,'','A bottle','Heart & Circulation','1','LOWSEC-A',0,0,0)");
$db->query("INSERT INTO m_promos (code,kind,value,label,min_subtotal,active,first_order_only) VALUES ('LOWSECFIRST','percent',15,'',0,1,1),('LOWSECOK','percent',5,'',0,1,0),('LOWSECANY','percent',10,'',0,1,0)");
ls_check('fixtures: a product and three promo codes', (int)ls_scalar($db, "SELECT COUNT(*) FROM m_promos WHERE code LIKE 'LOWSEC%'") === 3 && (int)ls_scalar($db, "SELECT COUNT(*) FROM eshop_products WHERE product_id={$product}") === 1, $db->error);
/* an account made the way the site makes one; registering signs this process in, which the test does not want */
$account = static function (string $email, string $first): string {
    [$ok, $userId] = @auth_register(['email' => $email, 'password' => 'lowsec-customer-password-1', 'first_name' => $first, 'last_name' => 'Tester', 'source' => 'storefront']);
    $_SESSION = [];
    if (!$ok) ls_check('test account '.$email.' was created', false, (string)$userId);
    return (string)$userId;
};

$store = ls_server(['PROMOTIONS_ENABLED' => '1'] + $checkoutEnv);

/* =====================================================================================================
 * 1. A login turned off in Admin > Customers ends the session that is already open
 * ===================================================================================================== */
$offEmail = 'lowsec-off@example.test';
$offId = $account($offEmail, 'Ola');
$db->query("INSERT IGNORE INTO m_crm_contacts (email,first_name,last_name,source,stage) VALUES (".ls_q($db, $offEmail).",'Ola','Tester','storefront','customer')");
$signed = ls_signin($store, $offEmail, 'lowsec-customer-password-1', '203.0.113.151', $jar);
$a1 = ls_http($store, 'GET', '/m/account.php', $jar, [], '203.0.113.151');
$a2 = ls_http($store, 'GET', '/m/account.php', $jar, [], '203.0.113.151');
ls_check('a signed-in customer whose login is on stays signed in from page to page', $signed['status'] === 302 && $a1['status'] === 200 && $a2['status'] === 200 && str_contains($a2['body'], 'Ola'),
    $signed['status'].' '.$a1['status'].' '.$a2['status'].' '.ls_log($store));
$openSession = $jar;
[$offOk, $offMsg] = customer_admin_save($db, $offEmail, ['login_enabled' => '0'], 'OP-LS-ADMIN', 'Security test: turn the login off');
ls_check('Admin > Customers turns the login off', $offOk && (string)ls_scalar($db, 'SELECT user_status FROM guest_registration WHERE email='.ls_q($db, $offEmail)) === '1', $offMsg);
$after = ls_http($store, 'GET', '/m/account.php', $jar, [], '203.0.113.151');
ls_check('#1 the next request from that open session is signed out and sent to sign in', $after['status'] === 302 && str_contains($after['location'], '/m/login.php') && !str_contains($after['body'], 'Ola'),
    $after['status'].' '.$after['location'].' '.ls_log($store));
[$onOk] = customer_admin_save($db, $offEmail, ['login_enabled' => '1'], 'OP-LS-ADMIN', 'Security test: turn the login back on');
$replayed = $openSession;
$back = ls_http($store, 'GET', '/m/account.php', $replayed, [], '203.0.113.151');
ls_check('#1 the session was ended, not paused: turning the login back on does not reopen it', $onOk && $back['status'] === 302 && str_contains($back['location'], '/m/login.php'), $back['status'].' '.$back['location']);
$again = ls_signin($store, $offEmail, 'lowsec-customer-password-1', '203.0.113.151', $jar2);
$a3 = ls_http($store, 'GET', '/m/account.php', $jar2, [], '203.0.113.151');
ls_check('#1 with the login on again the customer signs in as usual', $again['status'] === 302 && $a3['status'] === 200, $again['status'].' '.$a3['status']);
$authSrc = (string)file_get_contents(__DIR__.'/../m/inc/auth.php');
ls_check('#1 current_user() makes the same user_status check as sign-in', str_contains($authSrc, "if (\$u && (string)(\$u['user_status'] ?? '0') !== '0') { auth_logout(); \$u = null; }"));

/* =====================================================================================================
 * 2. A first-order code and unpaid reserved orders
 * ===================================================================================================== */
$first = promo_lookup('LOWSECFIRST');
$insertOrder = static function (string $ref, string $email, string $userId, string $status, string $payment, string $code) use ($db): void {
    $stmt = $db->prepare("INSERT INTO m_orders (ref,user_id,email,name,phone,address,subtotal,shipping,total,currency,amount_expected,amount_captured,status,payment_status,payment_provider,country_code,code)
      VALUES (?,?,?,'Lowsec Tester','2145550100','1 Test Way, Irving TX 75038',30,0,25.50,'USD',25.50,0,?,?,'','US',?)");
    $stmt->bind_param('ssssss', $ref, $userId, $email, $status, $payment, $code);
    $stmt->execute();
};
$insertOrder('UP-10E5A001', 'lowsec-fn-a@example.test', '', 'reserved', 'unpaid', 'LOWSECFIRST');
$insertOrder('UP-10E5A002', 'lowsec-fn-b@example.test', '', 'reserved', 'unpaid', 'LOWSECOK');
$insertOrder('UP-10E5A003', 'lowsec-fn-c@example.test', '', 'reserved', 'pending', 'LOWSECFIRST');
$insertOrder('UP-10E5A004', 'lowsec-fn-d@example.test', '', 'cancelled', 'unpaid', 'LOWSECFIRST');
$insertOrder('UP-10E5A005', 'lowsec-fn-e@example.test', 'LOWSEC-USER-1', 'reserved', 'unpaid', 'lowsecfirst');
ls_check('fixture: five orders for the first-order checks', (int)ls_scalar($db, "SELECT COUNT(*) FROM m_orders WHERE ref IN ({$fnRefs})") === 5, $db->error);
ls_check('#2 a new email may use the first-order code', is_array($first) && !promo_first_order_blocked($first, 'lowsec-fn-new@example.test', ''));
ls_check('#2 an email holding an unpaid reserved order with the code is refused, in any letter case', promo_first_order_blocked($first, 'lowsec-fn-a@example.test', '') && promo_first_order_blocked($first, 'LOWSEC-FN-A@EXAMPLE.TEST', ''));
ls_check('#2 so is the account holding one, under another email (whatever case the code was saved in)', promo_first_order_blocked($first, 'lowsec-fn-other@example.test', 'LOWSEC-USER-1'));
ls_check('#2 a reserved order with a different code does not count', !promo_first_order_blocked($first, 'lowsec-fn-b@example.test', ''));
ls_check('#2 only unpaid reserved orders count: a payment still pending, or an order that lapsed, does not', !promo_first_order_blocked($first, 'lowsec-fn-c@example.test', '') && !promo_first_order_blocked($first, 'lowsec-fn-d@example.test', ''));
ls_check('#2 a code that is not first-order-only is never refused', !promo_first_order_blocked(promo_lookup('LOWSECANY'), 'lowsec-fn-a@example.test', ''));
ls_check('#2 a promo with no code never matches orders saved without one', !promo_first_order_blocked(['first_order_only' => 1, 'code' => ''], 'lowsec-fn-a@example.test', ''));

/* checkout over HTTP: a guest bag with one bottle and a code, priced for Irving TX */
$checkoutPage = static function (int $port, array &$jar, string $ip, string $code): array {
    global $product;
    ls_http($port, 'GET', '/m/add.php?id='.$product, $jar, [], $ip);
    if ($code !== '') ls_http($port, 'GET', '/m/add.php?code='.$code, $jar, [], $ip);
    $page = ls_http($port, 'GET', '/m/checkout.php', $jar, [], $ip);
    $quoted = ls_http($port, 'POST', '/m/checkout.php', $jar, ['csrf' => ls_field($page['body'], 'csrf'), 'act' => 'country', 'state' => 'TX', 'zip' => '75038', 'city' => 'Irving'], $ip);
    return ['first' => $page, 'body' => $quoted['body'], 'status' => $quoted['status']];
};
$orderForm = static fn(array $page, string $email): array => ['csrf' => ls_field($page['body'], 'csrf'), 'checkout_token' => ls_field($page['body'], 'checkout_token'), 'email' => $email,
    'fname' => 'Lowsec', 'lname' => 'Tester', 'address' => '1 Test Way', 'city' => 'Irving', 'state' => 'TX', 'zip' => '75038', 'phone' => '2145550100', 'reserve' => '1',
    'shown_total' => ls_field($page['body'], 'shown_total'), 'shown_shipping' => ls_field($page['body'], 'shown_shipping')];

$buyer = 'lowsec-first@example.test';
$s1 = []; $p1 = $checkoutPage($store, $s1, '203.0.113.170', 'LOWSECFIRST');
$placed = ls_http($store, 'POST', '/m/checkout.php', $s1, $orderForm($p1, $buyer), '203.0.113.170');
$firstOrder = $db->query('SELECT ref,code,status,payment_status,discount FROM m_orders WHERE email='.ls_q($db, $buyer))->fetch_all(MYSQLI_ASSOC);
ls_check('#2 where no way to pay is offered yet, a shopper reserves an order with the code (the reserve path still works)', $placed['status'] === 303 && count($firstOrder) === 1
    && strtoupper((string)$firstOrder[0]['code']) === 'LOWSECFIRST' && $firstOrder[0]['status'] === 'reserved' && $firstOrder[0]['payment_status'] === 'unpaid' && (float)$firstOrder[0]['discount'] > 0,
    $placed['status'].' '.$placed['location'].' '.ls_alert($placed['body']).' '.json_encode($firstOrder).' '.ls_log($store));
$s2 = []; $p2 = $checkoutPage($store, $s2, '203.0.113.171', 'LOWSECFIRST');
$second = ls_http($store, 'POST', '/m/checkout.php', $s2, $orderForm($p2, $buyer), '203.0.113.171');
ls_check('#2 a second reserved order with the code for that email is refused in a new session, and nothing is ordered', $second['status'] === 200 && str_contains(ls_alert($second['body']), 'Code LOWSECFIRST is for a first order with us')
    && (int)ls_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.ls_q($db, $buyer)) === 1, $second['status'].' '.ls_alert($second['body']));
ls_http($store, 'GET', '/m/add.php?id='.$product, $s1, [], '203.0.113.170');
ls_http($store, 'GET', '/m/add.php?code=LOWSECFIRST', $s1, [], '203.0.113.170');
$bag = ls_http($store, 'GET', '/m/cart.php', $s1, [], '203.0.113.170');
ls_check('#2 the bag of the shopper who reserved says the code is not applied', str_contains($bag['body'], 'LOWSECFIRST is for a first order with us, so it is not applied'), substr(strip_tags($bag['body']), 0, 200));

$paypal = ls_server(['PAYPAL_CLIENT_ID' => 'lowsec-client-id', 'PAYPAL_SECRET' => 'lowsec-client-secret', 'PAYPAL_WEBHOOK_ID' => 'WH-LOWSEC', 'PAYPAL_MERCHANT_ID' => 'LOWSECMERCHANT', 'PAYPAL_ENV' => 'sandbox'] + $checkoutEnv);
$s3 = []; $p3 = $checkoutPage($paypal, $s3, '203.0.113.172', '');
ls_check('with PayPal offered, checkout shows the PayPal buttons and no reserve button', str_contains($p3['body'], 'id="paypal-buttons"') && !str_contains($p3['body'], 'name="reserve"'), $p3['status'].' '.ls_log($paypal));
$handMade = ls_http($paypal, 'POST', '/m/checkout.php', $s3, $orderForm($p3, 'lowsec-handmade@example.test'), '203.0.113.172');
ls_check('#2 a hand-made reserve post is refused while PayPal is offered: no order, and the page asks how to pay', $handMade['status'] === 200 && $handMade['location'] === ''
    && str_contains(ls_alert($handMade['body']), 'Choose how you would like to pay.') && (int)ls_scalar($db, "SELECT COUNT(*) FROM m_orders WHERE email='lowsec-handmade@example.test'") === 0,
    $handMade['status'].' '.$handMade['location'].' '.ls_alert($handMade['body']).' '.ls_log($paypal));
$checkoutSrc = (string)file_get_contents(__DIR__.'/../m/checkout.php');
ls_check('#2 the reserve path is refused for Paystack, PayPal or bank transfer, and not for a partner who can only pay from earnings', str_contains($checkoutSrc, "\$method === 'reserve' && !array_intersect(['paystack','paypal','bank_transfer'], \$methodKeys) && !\$quote")
    && !str_contains($checkoutSrc, "\$method === 'reserve' && !in_array('bank_transfer'"));

/* =====================================================================================================
 * 3. Only codes that match nothing count toward the promo-code limit
 * ===================================================================================================== */
$hits = static fn(string $key): int => (int)ls_scalar($db, 'SELECT COALESCE(MAX(hits),0) FROM m_rate WHERE rkey='.ls_q($db, $key).' AND reset_at>=NOW()');
$applied = static fn(string $body, string $code): bool => str_contains($body, 'class="code-applied"') && str_contains($body, $code);
$good = []; ls_http($store, 'GET', '/m/add.php?id='.$product, $good, [], '203.0.113.160');
$allBack = true;
for ($i = 1; $i <= 30; $i++) { $r = ls_http($store, 'GET', '/m/add.php?code=lowsecok', $good, [], '203.0.113.160'); if ($r['status'] !== 302 || !str_ends_with($r['location'], '/m/cart.php')) $allBack = false; }
$cart = ls_http($store, 'GET', '/m/cart.php', $good, [], '203.0.113.160');
ls_check('#3 a real code applied 30 times from one address is never blocked and nothing is counted', $allBack && $applied($cart['body'], 'LOWSECOK') && $hits('promo-miss:203.0.113.160') === 0
    && (int)ls_scalar($db, "SELECT COUNT(*) FROM m_rate WHERE rkey='promo-code:203.0.113.160'") === 0, substr(strip_tags($cart['body']), 0, 200).' '.ls_log($store));

$guess = []; ls_http($store, 'GET', '/m/add.php?id='.$product, $guess, [], '203.0.113.161');
for ($i = 1; $i <= 20; $i++) ls_http($store, 'GET', '/m/add.php?code=NOPE'.$i, $guess, [], '203.0.113.161');
$miss = ls_http($store, 'GET', '/m/cart.php', $guess, [], '203.0.113.161');
ls_check('#3 each code that matches nothing counts once against the address', $hits('promo-miss:203.0.113.161') === 20 && str_contains($miss['body'], 'That code is not currently valid.'));
ls_http($store, 'GET', '/m/add.php?code=LOWSECOK', $guess, [], '203.0.113.161');
$blocked = ls_http($store, 'GET', '/m/cart.php', $guess, [], '203.0.113.161');
ls_check('#3 after 20 misses that address is blocked, even for a real code, and the wait is not lengthened', !$applied($blocked['body'], 'LOWSECOK') && str_contains($blocked['body'], 'That code is not currently valid.')
    && $hits('promo-miss:203.0.113.161') === 20, (string)$hits('promo-miss:203.0.113.161'));
$wait = (int)ls_scalar($db, "SELECT TIMESTAMPDIFF(SECOND, NOW(), reset_at) FROM m_rate WHERE rkey='promo-miss:203.0.113.161'");
ls_check('#3 the wait is one hour at most', $wait > 0 && $wait <= 3600, (string)$wait);

$near = []; ls_http($store, 'GET', '/m/add.php?id='.$product, $near, [], '203.0.113.162');
for ($i = 1; $i <= 19; $i++) ls_http($store, 'GET', '/m/add.php?code=MISS'.$i, $near, [], '203.0.113.162');
ls_http($store, 'GET', '/m/add.php?code=LOWSECOK', $near, [], '203.0.113.162');
ls_check('#3 19 misses do not block: the next real code still applies', $applied(ls_http($store, 'GET', '/m/cart.php', $near, [], '203.0.113.162')['body'], 'LOWSECOK') && $hits('promo-miss:203.0.113.162') === 19);
$other = []; ls_http($store, 'GET', '/m/add.php?id='.$product, $other, [], '203.0.113.163');
ls_http($store, 'GET', '/m/add.php?code=LOWSECOK', $other, [], '203.0.113.163');
ls_check('#3 another address is not affected by the blocked one', $applied(ls_http($store, 'GET', '/m/cart.php', $other, [], '203.0.113.163')['body'], 'LOWSECOK'));

/* =====================================================================================================
 * 4. Referral cash-outs: where the money may go, the email to the owner, the admin flag
 * ===================================================================================================== */
$partnerEmail = 'lowsec-partner@example.test';
$partnerId = $account($partnerEmail, 'Pat');
$db->query("INSERT INTO m_partner_profiles (partner_ref,user_id,partner_type,status,terms_version,disclosure_version,terms_accepted_at,disclosure_accepted_at,approved_by,approved_at)
  VALUES ('PLOWSEC1',".ls_q($db, $partnerId).",'affiliate','approved','lowsec-terms-v1','lowsec-disclosure-v1',NOW(),NOW(),'lowsec-op',NOW())");
$profileId = (int)$db->insert_id;
$db->query("INSERT INTO m_partner_balances (partner_profile_id,partner_ref,available,reserved,lifetime_earned) VALUES ({$profileId},'PLOWSEC1',100,0,100)");
ls_check('fixture: an approved referral partner with 100.00 available', $profileId > 0 && is_array(partner_profile_for_user($partnerId)), $db->error);
$requests = static fn(): array => $db->query("SELECT id,request_ref,paypal_email,amount,status FROM m_payout_requests WHERE partner_profile_id={$profileId} ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$notices = static fn(): array => $db->query("SELECT to_email,flow,subject,html,dedupe_key FROM m_email_queue WHERE flow='payout' AND (to_email LIKE 'lowsec-%@example.test') ORDER BY id")->fetch_all(MYSQLI_ASSOC);

ls_check('#4 the account email is always an allowed destination, in any letter case', partner_payout_destination_ok($partnerEmail, 'LowSec-Partner@Example.test'));
ls_check('#4 a typed address nobody verified is not', !partner_payout_destination_ok($partnerEmail, 'lowsec-stranger@example.test'));
ls_check('#4 partner_payout_request() itself refuses it, so no other caller can skip the rule', partner_payout_request($partnerId, $partnerEmail, 'lowsec-stranger@example.test', 10.00) === null && $requests() === []
    && abs((float)ls_scalar($db, "SELECT available FROM m_partner_balances WHERE partner_profile_id={$profileId}") - 100.0) < 0.001);

$payouts = ls_server($partnerEnv);
$signedPartner = ls_signin($payouts, $partnerEmail, 'lowsec-customer-password-1', '203.0.113.150', $pjar);
$form = ls_http($payouts, 'GET', '/m/payout.php', $pjar, [], '203.0.113.150');
ls_check('the partner signs in and opens Cash out', $signedPartner['status'] === 302 && $form['status'] === 200 && str_contains($form['body'], 'name="paypal_email"'), $signedPartner['status'].' '.$form['status'].' '.ls_log($payouts));
$cashOut = static function (string $paypalEmail, string $amount) use ($payouts, &$pjar): array {
    $page = ls_http($payouts, 'GET', '/m/payout.php', $pjar, [], '203.0.113.150');
    return ls_http($payouts, 'POST', '/m/payout.php', $pjar, ['csrf' => ls_field($page['body'], 'csrf'), 'paypal_email' => $paypalEmail, 'amount' => $amount], '203.0.113.150');
};
$stranger = $cashOut('lowsec-stranger@example.test', '20');
ls_check('#4 Cash out refuses a PayPal address that is not the account email and not verified, and says why', $stranger['status'] === 200 && str_contains(ls_alert($stranger['body']), 'Cash-outs go to the PayPal account for your sign-in email, '.$partnerEmail)
    && !str_contains(ls_alert($stranger['body']), 'write to')
    && $requests() === [] && $notices() === [], ls_alert($stranger['body']).' '.ls_log($payouts));
$db->query("INSERT INTO m_email_verify (email,token,verified,created_at,verified_at) VALUES ('lowsec-pending@example.test','lowsec-token',0,NOW(),NULL)");
$pending = $cashOut('lowsec-pending@example.test', '20');
ls_check('#4 an address whose verification link was never opened is refused too', str_contains(ls_alert($pending['body']), 'Cash-outs go to the PayPal account for your sign-in email') && $requests() === []);
/* anyone can open an account and verify its email, so a verified address that is another account's sign-in is refused */
$otherEmail = 'lowsec-other-account@example.test';
$account($otherEmail, 'Oz');
$db->query("INSERT INTO m_email_verify (email,token,verified,created_at,verified_at) VALUES (".ls_q($db, $otherEmail).",'',1,NOW(),NOW())");
ls_check('#4 a verified address that is the sign-in email of another account is refused', !partner_payout_destination_ok($partnerEmail, strtoupper($otherEmail)));
$toOther = $cashOut($otherEmail, '20');
ls_check('#4 and Cash out refuses it', str_contains(ls_alert($toOther['body']), 'Cash-outs go to the PayPal account for your sign-in email') && $requests() === [], ls_alert($toOther['body']));

$own = $cashOut('LowSec-Partner@Example.test', '20');
$rows = $requests(); $mail = $notices();
ls_check('#4 a cash-out to the account email goes through', str_contains(ls_alert($own['body']), 'Cash-out request received') && count($rows) === 1 && $rows[0]['paypal_email'] === $partnerEmail, ls_alert($own['body']).' '.json_encode($rows));
ls_check('#4 the account email is told about the request: amount, PayPal address, what to do if it was not them', count($mail) === 1 && $mail[0]['to_email'] === $partnerEmail && $mail[0]['dedupe_key'] === 'payout-request:'.($rows[0]['request_ref'] ?? '')
    && str_contains((string)$mail[0]['html'], '$20.00') && str_contains((string)$mail[0]['html'], $partnerEmail) && str_contains((string)$mail[0]['html'], 'If you did not make it, change your password now'), json_encode($mail));

$alt = 'lowsec-paypal-alt@example.test';
$db->query("INSERT INTO m_email_verify (email,token,verified,created_at,verified_at) VALUES (".ls_q($db, $alt).",'',1,NOW(),NOW())");
$toAlt = $cashOut($alt, '15');
$rows = $requests(); $mail = $notices();
ls_check('#4 a verified PayPal address that is not the account email is allowed', str_contains(ls_alert($toAlt['body']), 'Cash-out request received') && count($rows) === 2 && $rows[1]['paypal_email'] === $alt, ls_alert($toAlt['body']));
ls_check('#4 and that request is emailed to the account email, not to the new address', count($mail) === 2 && $mail[1]['to_email'] === $partnerEmail && str_contains((string)$mail[1]['html'], $alt)
    && str_contains((string)$mail[1]['html'], '$15.00') && (int)ls_scalar($db, 'SELECT COUNT(*) FROM m_email_queue WHERE to_email='.ls_q($db, $alt)) === 0, json_encode(array_column($mail, 'to_email')));

/* before anything is paid, a request to an address other than the account email is flagged too */
[$adminBefore, $adminBeforeErr] = ls_render('m/admin/payouts.php', $finance, ['PAYOUTS_ENABLED' => '1']);
$altBefore = '';
foreach (preg_split('~<tr>~', $adminBefore) ?: [] as $chunk) if (str_contains($chunk, (string)$rows[1]['request_ref'])) $altBefore = (string)strstr($chunk, '</tr>', true);
$ownBefore = '';
foreach (preg_split('~<tr>~', $adminBefore) ?: [] as $chunk) if (str_contains($chunk, (string)$rows[0]['request_ref'])) $ownBefore = (string)strstr($chunk, '</tr>', true);
ls_check('#4 Admin > Payouts flags a first cash-out to an address that is not the account email, and names the account email', $altBefore !== ''
    && str_contains($altBefore, 'data-q="payout-new-destination">Not the account email') && str_contains($altBefore, 'the account email is '.$partnerEmail)
    && $ownBefore !== '' && !str_contains($ownBefore, 'payout-new-destination'), $adminBeforeErr.' '.substr(strip_tags($altBefore ?: $adminBefore), 0, 300));

/* the first request was paid to the account email; the second names another address; a third goes back to the first */
$db->query("UPDATE m_payout_requests SET status='paid',approved_by='OP-LS-A',paid_by='OP-LS-B',provider_ref='LOWSEC-PAY-0001',paid_at=NOW() WHERE id=".(int)$rows[0]['id']);
$third = partner_payout_request($partnerId, $partnerEmail, $partnerEmail, 10.00);
$rows = $requests();
ls_check('#4 every request is emailed, whichever page or function makes it', is_array($third) && count($notices()) === 3);
[$admin, $adminErr] = ls_render('m/admin/payouts.php', $finance, ['PAYOUTS_ENABLED' => '1']);
$rowHtml = static function (string $ref) use ($admin): string {
    foreach (preg_split('~<tr>~', $admin) ?: [] as $chunk) if (str_contains($chunk, $ref)) return (string)strstr($chunk, '</tr>', true);
    return '';
};
$paidRow = $rowHtml((string)$rows[0]['request_ref']); $altRow = $rowHtml((string)$rows[1]['request_ref']); $sameRow = $rowHtml((string)$rows[2]['request_ref']);
ls_check('#4 Admin > Payouts flags the request to an address the partner was never paid at, and names the last paid one', $altRow !== '' && str_contains($altRow, 'data-q="payout-new-destination">New PayPal address')
    && str_contains($altRow, 'Last paid to '.$partnerEmail), $adminErr.' '.substr(strip_tags($altRow ?: $admin), 0, 300));
ls_check('#4 and does not flag a request to the address last paid, or the first paid request', $sameRow !== '' && $paidRow !== '' && !str_contains($sameRow, 'New PayPal address') && !str_contains($paidRow, 'New PayPal address'),
    substr(strip_tags($sameRow.' / '.$paidRow), 0, 300));

$cleanup();
if ($madeGuestTable) $db->query('DROP TABLE IF EXISTS guest_registration');

echo $failures === 0 ? "SECURITY LOWS PASS\n" : "SECURITY LOWS FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
