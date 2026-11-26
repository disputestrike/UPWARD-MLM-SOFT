<?php
declare(strict_types=1);

/*
 * Go-live fixes, package "security" (audit 2026-11-12), against a real database. Pages are requested over HTTP from
 * PHP's built-in server, so the real files, status codes, redirects, cookies and rate limits are exercised. Each
 * section names the audit finding it proves. Every account, order and address here is made by this test with
 * @example.test emails and removed at the end; nothing shared is locked or changed.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if (strlen((string)getenv('APP_SECRET')) < 32) putenv('APP_SECRET=security-fix2-ci-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');
require_once __DIR__.'/../m/inc/auth.php';
require_once __DIR__.'/../m/inc/totp.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function sx(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.substr(trim((string)preg_replace('/\s+/', ' ', $detail)), 0, 400).']')."\n";
    if (!$ok) $failures++;
}
function sx_scalar(mysqli $db, string $sql): mixed { $r = $db->query($sql); if (!$r) return null; $row = $r->fetch_row(); return $row[0] ?? null; }

/* the public pages and the launch checklist read the products table, which a fresh test database does not have (same definition as the checkout tests) */
$db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");

/* ---------- web servers: PHP's built-in server, one per environment under test ---------- */
$sxServers = [];
function sx_server(array $env): int
{
    global $sxServers;
    $port = random_int(19100, 19900);
    while (isset($sxServers[$port])) $port = random_int(19100, 19900);
    $log = tempnam(sys_get_temp_dir(), 'sxsv');
    $base = getenv();
    foreach (['ADMIN_OPERATORS_JSON', 'ADMIN_PASSWORD_HASH', 'TRUST_PROXY_HEADERS'] as $drop) unset($base[$drop]);
    $process = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)],
        [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $log, 'a']], $pipes, dirname(__DIR__), array_merge($base, ['TRUST_PROXY_HEADERS' => '1'], $env));
    $up = false;
    for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
    $sxServers[$port] = ['process' => $process, 'log' => $log];
    if (!$up) sx('a test web server started', false);
    return $port;
}
register_shutdown_function(static function (): void {
    global $sxServers;
    foreach ($sxServers as $server) { if (is_resource($server['process'])) { proc_terminate($server['process']); proc_close($server['process']); } @unlink($server['log']); }
});
/* One request. $ip is sent as the visitor's address (the servers trust the proxy header). Redirects are not followed. */
function sx_http(int $port, string $method, string $path, array &$jar, array $form = [], string $ip = '198.51.100.1', array $extraHeaders = []): array
{
    $headers = ['Accept: text/html', 'X-Forwarded-For: '.$ip];
    if ($jar) $headers[] = 'Cookie: '.implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar));
    foreach ($extraHeaders as $line) $headers[] = $line;
    $options = ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 60];
    if ($method === 'POST') {
        if (isset($form['__json'])) { $headers[] = 'Content-Type: application/json'; $options['content'] = (string)json_encode($form['__json']); }
        else { $headers[] = 'Content-Type: application/x-www-form-urlencoded'; $options['content'] = http_build_query($form); }
    }
    $options['header'] = implode("\r\n", $headers)."\r\n";
    $body = @file_get_contents('http://127.0.0.1:'.$port.$path, false, stream_context_create(['http' => $options]));
    $lines = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
    $status = 0; $location = '';
    foreach ($lines as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $status = (int)$m[1];
        elseif (stripos($line, 'Location:') === 0) $location = trim(substr($line, 9));
        elseif (stripos($line, 'Set-Cookie:') === 0 && preg_match('/^\s*([^=;\s]+)=([^;]*)/', substr($line, 11), $c)) $jar[$c[1]] = $c[2];
    }
    return ['status' => $status, 'location' => $location, 'body' => (string)$body];
}
/* The last lines a test server logged: shown beside a failed check, so a 500 explains itself. */
function sx_log(int $port): string { global $sxServers; $lines = @file($sxServers[$port]['log'] ?? '') ?: []; return implode(' | ', array_map('trim', array_slice(array_filter($lines, static fn($l) => stripos($l, 'error') !== false || stripos($l, 'warning') !== false), -3))); }
function sx_csrf(string $html): string { return preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : ''; }
/* GET a form page, then POST it with that page's token. */
function sx_post(int $port, string $formPage, string $postTo, array &$jar, array $form, string $ip = '198.51.100.1'): array
{
    $page = sx_http($port, 'GET', $formPage, $jar, [], $ip);
    return sx_http($port, 'POST', $postTo, $jar, ['csrf' => sx_csrf($page['body'])] + $form, $ip);
}
function sx_admin_signin(int $port, string $email, string $password, string $code, string $ip, ?array &$jar = null): array
{
    $jar = [];
    $form = ['pass' => $password];
    if ($email !== '') $form += ['email' => $email, 'mfa_code' => $code];
    return sx_post($port, '/m/admin/index.php', '/m/admin/index.php', $jar, $form, $ip);
}

/* =====================================================================================================
 * A. Admin sign-in: #9 (authenticator code on the live site), #45 (lockouts), #116 (record, one use per code)
 * ===================================================================================================== */
$hash = static fn(string $password): string => password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
$secrets = ['owner' => totp_generate_secret(), 'second' => totp_generate_secret(), 'third' => totp_generate_secret(), 'capped' => totp_generate_secret()];
$operators = (string)json_encode([
    ['id' => 'sx-owner', 'email' => 'sx-owner@example.test', 'password_hash' => $hash('sx-owner-password-1'), 'role' => 'admin', 'totp_secret' => $secrets['owner']],
    ['id' => 'sx-second', 'email' => 'sx-second@example.test', 'password_hash' => $hash('sx-second-password-1'), 'role' => 'admin', 'totp_secret' => $secrets['second']],
    ['id' => 'sx-third', 'email' => 'sx-third@example.test', 'password_hash' => $hash('sx-third-password-1'), 'role' => 'admin', 'totp_secret' => $secrets['third']],
    ['id' => 'sx-capped', 'email' => 'sx-capped@example.test', 'password_hash' => $hash('sx-capped-password-1'), 'role' => 'admin', 'totp_secret' => $secrets['capped']],
    ['id' => 'sx-plain', 'email' => 'sx-plain@example.test', 'password_hash' => $hash('sx-plain-password-1'), 'role' => 'admin'],
    ['id' => 'sx-plain-finance', 'email' => 'sx-plain-finance@example.test', 'password_hash' => $hash('sx-finance-password-1'), 'role' => 'finance'],
], JSON_UNESCAPED_SLASHES);
$adminCleanup = static function () use ($db): void {
    $db->query("DELETE FROM m_rate WHERE rkey LIKE 'admin-login:203.0.113.%' OR rkey LIKE 'admin-login-id:%' OR rkey LIKE 'admin-code-%'");
    $db->query("DELETE FROM m_member_audit WHERE subject_type='operator' AND (subject_id LIKE 'sx-%' OR detail_json LIKE '%sx-%@example.test%' OR detail_json LIKE '%203.0.113.%')");
};
$adminCleanup();
/* a code that is certainly wrong right now */
$wrongCodeFor = static function (string $secret): string {
    $valid = [totp_code($secret, time() - 60), totp_code($secret, time() - 30), totp_code($secret), totp_code($secret, time() + 30), totp_code($secret, time() + 60)];
    do { $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); } while (in_array($code, $valid, true));
    return $code;
};

$test = sx_server(['APP_ENV' => 'test', 'ADMIN_OPERATORS_JSON' => $operators]);

/* #45 */
$statuses = [];
for ($i = 1; $i <= 5; $i++) { $r = sx_admin_signin($test, 'sx-owner@example.test', 'not-the-password-'.$i, '', '203.0.113.10'); $statuses[] = $r['status'].(strpos($r['body'], 'Incorrect credentials.') !== false ? ':incorrect' : ''); }
sx('#45 five wrong admin passwords from one address are each answered "Incorrect credentials."', $statuses === array_fill(0, 5, '200:incorrect'), implode(',', $statuses));
$r = sx_admin_signin($test, 'sx-owner@example.test', 'not-the-password-6', '', '203.0.113.10');
sx('#45 the sixth from that address is told to wait', $r['status'] === 429 && strpos($r['body'], 'Too many attempts') !== false, (string)$r['status']);
$r = sx_admin_signin($test, 'sx-owner@example.test', 'sx-owner-password-1', totp_code($secrets['owner']), '203.0.113.11');
sx('#45 a stranger\'s wrong passwords from another address do not keep the owner out', $r['status'] === 302 && $r['location'] === '/m/admin/dashboard.php', $r['status'].' '.$r['location']);
$r = sx_admin_signin($test, 'sx-second@example.test', 'sx-second-password-1', totp_code($secrets['second']), '203.0.113.10');
sx('#45 during the wait, a correct password with a valid authenticator code still signs in from the same address', $r['status'] === 302 && $r['location'] === '/m/admin/dashboard.php', $r['status'].' '.$r['location']);
$r = sx_admin_signin($test, 'sx-plain@example.test', 'sx-plain-password-1', '', '203.0.113.10');
sx('#45 during the wait, a password with no code is not tried', $r['status'] === 429);
$r = sx_admin_signin($test, 'sx-second@example.test', 'sx-second-password-1', $wrongCodeFor($secrets['second']), '203.0.113.10');
sx('#45 during the wait, a correct password with a wrong code is refused', $r['status'] === 429);
$allIn = true;
for ($i = 1; $i <= 7; $i++) { $r = sx_admin_signin($test, 'sx-plain@example.test', 'sx-plain-password-1', '', '203.0.113.12'); if ($r['status'] !== 302) $allIn = false; }
sx('#45 seven correct sign-ins in a row from one address all succeed, and none is counted', $allIn
    && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_rate WHERE rkey='admin-login:203.0.113.12'") === 0);
sx('#45 no counter is shared by every visitor: the email counter is keyed on email and address', (int)sx_scalar($db, "SELECT COUNT(*) FROM m_rate WHERE rkey LIKE 'admin-login-email:%'") === 0
    && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_rate WHERE rkey LIKE 'admin-login-id:%'") >= 1);

/* #116: one use per code, and the record */
$code = totp_code($secrets['third']);
$first = sx_admin_signin($test, 'sx-third@example.test', 'sx-third-password-1', $code, '203.0.113.14');
$again = sx_admin_signin($test, 'sx-third@example.test', 'sx-third-password-1', $code, '203.0.113.15');
sx('#116 an authenticator code signs in once', $first['status'] === 302, (string)$first['status']);
sx('#116 the same code is refused the second time, while it is still inside its window', $again['status'] === 200 && strpos($again['body'], 'Incorrect credentials.') !== false, (string)$again['status']);
$row = $db->query("SELECT detail_json,operator_id FROM m_member_audit WHERE subject_type='operator' AND subject_id='sx-third' AND action='signin' ORDER BY id DESC LIMIT 1")->fetch_assoc();
sx('#116 the sign-in is in the audit trail with who, how and from where', $row && $row['operator_id'] === 'sx-third' && strpos((string)$row['detail_json'], 'password and authenticator code') !== false && strpos((string)$row['detail_json'], '203.0.113.14') !== false, json_encode($row));
$row = $db->query("SELECT detail_json FROM m_member_audit WHERE subject_type='operator' AND subject_id='sx-third' AND action='signin_failed' ORDER BY id DESC LIMIT 1")->fetch_assoc();
sx('#116 the refused attempt is recorded too, with the reason', $row && strpos((string)$row['detail_json'], 'wrong authenticator code') !== false && strpos((string)$row['detail_json'], '203.0.113.15') !== false, json_encode($row));
sx('#116 a wrong password for an unknown email is recorded without inventing an operator', (int)sx_scalar($db, "SELECT COUNT(*) FROM m_member_audit WHERE subject_type='operator' AND subject_id='unknown' AND action='signin_failed' AND detail_json LIKE '%sx-owner@example.test%'") >= 5);

/* #45/#116: codes cannot be guessed without limit by someone who has the password */
for ($i = 0; $i < 10; $i++) sx_admin_signin($test, 'sx-capped@example.test', 'sx-capped-password-1', $wrongCodeFor($secrets['capped']), '203.0.113.'.(30 + intdiv($i, 4)));
$r = sx_admin_signin($test, 'sx-capped@example.test', 'sx-capped-password-1', totp_code($secrets['capped']), '203.0.113.40');
sx('#45 after ten wrong codes sent with the right password, that operator waits, whatever address the next try comes from', $r['status'] === 429, (string)$r['status']);

/* #9: the live site */
$live = sx_server(['APP_ENV' => 'production', 'APP_URL' => 'https://upward.example.test', 'ADMIN_OPERATORS_JSON' => $operators]);
$jar = [];
$r = sx_admin_signin($live, 'sx-plain@example.test', 'sx-plain-password-1', '', '203.0.113.50', $jar);
sx('#9 live site: a password-only admin is sent to Admin users, not the dashboard', $r['status'] === 302 && $r['location'] === '/m/admin/admin-users.php', $r['status'].' '.$r['location']);
$page = sx_http($live, 'GET', '/m/admin/admin-users.php', $jar, [], '203.0.113.50');
sx('#9 live site: Admin users opens for it and says why nothing else does', $page['status'] === 200 && strpos($page['body'], 'You signed in with a password and no authenticator code.') !== false && strpos($page['body'], 'Invite operator') !== false, (string)$page['status']);
sx('#9 live site: its menu shows only Admin users', strpos($page['body'], '/m/admin/orders.php') === false && strpos($page['body'], '/m/admin/payouts.php') === false);
$refused = [];
foreach (['dashboard.php', 'orders.php', 'payouts.php', 'products.php', 'customers.php', 'switches.php', 'launch.php', 'reports.php', 'members.php'] as $script) {
    $get = sx_http($live, 'GET', '/m/admin/'.$script, $jar, [], '203.0.113.50');
    if (!($get['status'] === 302 && $get['location'] === '/m/admin/admin-users.php')) $refused[] = $script.':GET:'.$get['status'];
    $post = sx_http($live, 'POST', '/m/admin/'.$script, $jar, ['csrf' => sx_csrf($page['body']), 'act' => 'status'], '203.0.113.50');
    if (!($post['status'] === 403 && strpos($post['body'], 'no authenticator code') !== false)) $refused[] = $script.':POST:'.$post['status'];
}
sx('#9 live site: every other admin page refuses a password-only session (GET goes back to Admin users, POST is 403)', $refused === [], implode(' ', $refused));
$jar = [];
$r = sx_admin_signin($live, 'sx-plain-finance@example.test', 'sx-finance-password-1', '', '203.0.113.51', $jar);
$page = sx_http($live, 'GET', '/m/admin/admin-users.php', $jar, [], '203.0.113.51');
$money = sx_http($live, 'GET', '/m/admin/finance.php', $jar, [], '203.0.113.51');
sx('#9 live site: a password-only operator who cannot invite opens nothing and is told to ask an admin', $page['status'] === 403 && strpos($page['body'], 'Ask an admin to invite you') !== false && $money['status'] === 403, $page['status'].' '.$money['status']);
$jar = [];
$r = sx_admin_signin($live, 'sx-owner@example.test', 'sx-owner-password-1', totp_code($secrets['owner'], time() + 30), '203.0.113.52', $jar);
$dash = sx_http($live, 'GET', '/m/admin/dashboard.php', $jar, [], '203.0.113.52');
sx('#9 live site: an operator with an authenticator code gets the whole admin', $r['status'] === 302 && $r['location'] === '/m/admin/dashboard.php' && $dash['status'] === 200 && strpos($dash['body'], '/m/admin/orders.php') !== false, $r['status'].' '.$dash['status']);
$r = sx_admin_signin($live, 'sx-owner@example.test', 'sx-owner-password-1', '', '203.0.113.53');
sx('#9 live site: that operator\'s password alone is refused', $r['status'] === 200 && strpos($r['body'], 'Incorrect credentials.') !== false);
$launch = sx_http($live, 'GET', '/m/admin/launch.php', $jar, [], '203.0.113.52');
$rowAt = strpos($launch['body'], 'Every admin sign-in needs an authenticator code');
$rowHtml = $rowAt === false ? '' : substr($launch['body'], max(0, $rowAt - 100), 900);
sx('#9 Launch checklist: the authenticator row is red and names the password-only sign-ins', $launch['status'] === 200 && $rowAt !== false && strpos($rowHtml, 'apill warn') !== false
    && strpos($rowHtml, 'sx-plain@example.test') !== false && strpos($rowHtml, 'sx-owner@example.test') === false, $launch['status'].' '.strip_tags($rowHtml).' '.sx_log($live));
$allCoded = (string)json_encode(array_values(array_filter(json_decode($operators, true), static fn($o) => isset($o['totp_secret']))), JSON_UNESCAPED_SLASHES);
$liveCoded = sx_server(['APP_ENV' => 'production', 'APP_URL' => 'https://upward.example.test', 'ADMIN_OPERATORS_JSON' => $allCoded]);
$jar = [];
sx_admin_signin($liveCoded, 'sx-second@example.test', 'sx-second-password-1', totp_code($secrets['second'], time() + 30), '203.0.113.54', $jar);
$launch = sx_http($liveCoded, 'GET', '/m/admin/launch.php', $jar, [], '203.0.113.54');
$rowAt = strpos($launch['body'], 'Every admin sign-in needs an authenticator code');
$rowHtml = $rowAt === false ? '' : substr($launch['body'], max(0, $rowAt - 100), 500);
sx('#9 Launch checklist: the row turns green once no operator can sign in with a password alone', $launch['status'] === 200 && $rowAt !== false && strpos($rowHtml, 'apill ok') !== false, $launch['status'].' '.strip_tags($rowHtml).' '.sx_log($liveCoded));

/* #9/#38: the single shared password on the live site is a setup login. It needs a site with no named operators. */
$db->query("UPDATE m_admin_operators SET status='sx-paused' WHERE status='active'");
register_shutdown_function(static function () use ($db): void { @$db->query("UPDATE m_admin_operators SET status='active' WHERE status='sx-paused'"); });
$legacyLive = sx_server(['APP_ENV' => 'production', 'APP_URL' => 'https://upward.example.test', 'ADMIN_PASSWORD_HASH' => $hash('sx-shared-password-1')]);
$jar = [];
$r = sx_admin_signin($legacyLive, '', 'sx-shared-password-1', '', '203.0.113.60', $jar);
$page = sx_http($legacyLive, 'GET', '/m/admin/admin-users.php', $jar, [], '203.0.113.60');
$dash = sx_http($legacyLive, 'GET', '/m/admin/dashboard.php', $jar, [], '203.0.113.60');
$save = sx_http($legacyLive, 'POST', '/m/admin/products.php', $jar, ['csrf' => sx_csrf($page['body'])], '203.0.113.60');
sx('#9/#38 live site: the single shared password opens Admin users (to invite named operators) and nothing else', $r['status'] === 302 && $r['location'] === '/m/admin/admin-users.php'
    && $page['status'] === 200 && strpos($page['body'], 'Invite operator') !== false && strpos($page['body'], 'no authenticator code') !== false
    && $dash['status'] === 302 && $dash['location'] === '/m/admin/admin-users.php' && $save['status'] === 403, $r['status'].' '.$page['status'].' '.$dash['status'].' '.$save['status']);
/* #45: in single-password mode there is no email, so there must be no counter that every visitor shares */
for ($i = 1; $i <= 6; $i++) $r = sx_admin_signin($legacyLive, '', 'wrong-shared-'.$i, '', '203.0.113.61');
$blocked = $r['status'];
$r = sx_admin_signin($legacyLive, '', 'sx-shared-password-1', '', '203.0.113.62');
sx('#45 single-password mode: six wrong passwords from one address stop that address only; the owner signs in from another', $blocked === 429 && $r['status'] === 302, $blocked.' '.$r['status']);
$db->query("UPDATE m_admin_operators SET status='active' WHERE status='sx-paused'");
$adminCleanup();

/* =====================================================================================================
 * Fixtures for the customer and Brand Partner sections
 * ===================================================================================================== */
require_once __DIR__.'/../m/inc/person_auth.php';
require_once __DIR__.'/../m/inc/smartship.php';
require_once __DIR__.'/../m/inc/addresses.php';
require_once __DIR__.'/../m/inc/mailer.php';
$madeGuestTable = (int)sx_scalar($db, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guest_registration'") === 0;
$db->query("CREATE TABLE IF NOT EXISTS guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '',
  username VARCHAR(190) NOT NULL DEFAULT '', password VARCHAR(255) NOT NULL, first_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '',
  admin_status VARCHAR(8) NOT NULL DEFAULT '0', user_status VARCHAR(8) NOT NULL DEFAULT '0', registration_date DATETIME NULL, reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront', dob DATE NULL,
  phone VARCHAR(32) NOT NULL DEFAULT '', phone_verified_at DATETIME NULL, UNIQUE KEY uq_guest_user_id (user_id), UNIQUE KEY uq_guest_email (email)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
/* An earlier test in the suite (members, legacy preservation) leaves this table behind with fewer columns, and the
   CREATE above then changes nothing. Add whatever is missing so sign-up works whichever test ran first. */
$sxHave = []; $sxIdAuto = true; $sxCols = $db->query('SHOW COLUMNS FROM guest_registration');
while ($sxCols && ($sxCol = $sxCols->fetch_assoc())) { $sxHave[$sxCol['Field']] = true; if ($sxCol['Field'] === 'id') $sxIdAuto = stripos((string)$sxCol['Extra'], 'auto_increment') !== false; }
/* the legacy-preservation test's copy has an id that does not number itself, so only one account could be added */
if (!$sxIdAuto) $db->query('ALTER TABLE guest_registration MODIFY id BIGINT NOT NULL AUTO_INCREMENT');
foreach (['ref_id' => "VARCHAR(110) NOT NULL DEFAULT ''", 'nom_id' => "VARCHAR(110) NOT NULL DEFAULT ''", 'username' => "VARCHAR(190) NOT NULL DEFAULT ''", 'password' => "VARCHAR(255) NOT NULL DEFAULT ''",
    'first_name' => "VARCHAR(80) NOT NULL DEFAULT ''", 'last_name' => "VARCHAR(80) NOT NULL DEFAULT ''", 'telephone' => "VARCHAR(60) NOT NULL DEFAULT ''", 'admin_status' => "VARCHAR(8) NOT NULL DEFAULT '0'",
    'user_status' => "VARCHAR(8) NOT NULL DEFAULT '0'", 'registration_date' => 'DATETIME NULL', 'reg_from' => "VARCHAR(40) NOT NULL DEFAULT 'storefront'", 'dob' => 'DATE NULL',
    'phone' => "VARCHAR(32) NOT NULL DEFAULT ''", 'phone_verified_at' => 'DATETIME NULL'] as $sxName => $sxDef) {
    if (!isset($sxHave[$sxName])) $db->query('ALTER TABLE guest_registration ADD COLUMN '.$sxName.' '.$sxDef);
}
$sxRefs = "'UP-5EC00001','UP-5EC00002','UP-5EC00003','UP-5EC00004','UP-5EC00005'";
$custCleanup = static function () use ($db, $sxRefs): void {
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref IN ({$sxRefs})) x)");
    @$db->query("DELETE FROM m_fulfillment_actions WHERE order_ref IN ({$sxRefs})");
    $db->query("DELETE FROM m_orders WHERE ref IN ({$sxRefs})");
    foreach (['m_subscriptions' => 'email', 'm_addresses' => 'email', 'm_email_verify' => 'email', 'm_marketing_consent_events' => 'email', 'm_email_queue' => 'to_email', 'm_leads' => 'email', 'm_crm_contacts' => 'email', 'm_email_suppressions' => 'email'] as $table => $column) {
        @$db->query("DELETE FROM {$table} WHERE {$column} LIKE 'sx-%@example.test'");
    }
    @$db->query("DELETE FROM guest_registration WHERE email LIKE 'sx-%@example.test'");
    $db->query("DELETE FROM m_account_credentials WHERE person_ref LIKE 'SXREF-%'");
    $db->query("DELETE FROM m_people WHERE person_ref LIKE 'SXREF-%'");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE '%:203.0.113.%' OR rkey LIKE 'login-id:%' OR rkey LIKE 'business-login-id:%' OR rkey LIKE 'password-change-id:%'");
    $db->query("DELETE FROM m_sessions WHERE data LIKE '%SX-IDLE%'");
};
$custCleanup();
/* an account made the way the site makes one; registering signs this process in, which the test does not want */
$account = static function (string $email, string $first = 'Sx'): string {
    [$ok, $userId] = @auth_register(['email' => $email, 'password' => 'sx-customer-password-1', 'first_name' => $first, 'last_name' => 'Tester', 'source' => 'storefront']);
    $_SESSION = [];
    if (!$ok) sx('test account '.$email.' was created', false, (string)$userId);
    return (string)$userId;
};
$verifyRow = static function (string $email, int $verified, string $token = 'sx-token', string $age = 'NOW()') use ($db): void {
    $db->query("DELETE FROM m_email_verify WHERE email='{$email}'");
    $db->query("INSERT INTO m_email_verify (email,token,verified,created_at,verified_at) VALUES ('{$email}','{$token}',{$verified},{$age},".($verified ? 'NOW()' : 'NULL').")");
};
$customerSignin = static function (int $port, string $login, string $password, string $ip, ?array &$jar = null): array {
    $jar = [];
    return sx_post($port, '/m/login.php', '/m/login.php', $jar, ['login' => $login, 'password' => $password], $ip);
};

/* =====================================================================================================
 * B. An email match needs a VERIFIED email: #6 (Smartship), #47 (thank-you page)
 * ===================================================================================================== */
$victim = 'sx-victim@example.test';
$stmt = $db->prepare("INSERT INTO m_orders (ref,user_id,email,name,phone,address,subtotal,shipping,total,currency,amount_expected,amount_captured,status,payment_status,payment_provider,country_code)
  VALUES ('UP-5EC00001','',?,'Vicky Victim','2145550100','1 Test Way, Irving TX 75038',30,5.95,35.95,'USD',35.95,0,'reserved','pending','','US')");
$stmt->bind_param('s', $victim); $stmt->execute();
$orderId = (int)$db->insert_id;
$db->query("INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ({$orderId},900777,'Security Test Bottle',1,30)");
$subInsert = "INSERT INTO m_subscriptions (user_id,email,product_id,qty,interval_days,price,status,next_ship,provider,owner_kind,member_id,person_ref,name,phone,address,country_code,currency,payment_method,next_run_at,created_by,updated_at)
  VALUES ('%s','{$victim}',900777,1,30,27,'active',CURDATE()+INTERVAL 20 DAY,'paystack','customer','','','Vicky Victim','','1 Test Way','NG','NGN','paystack',NOW()+INTERVAL 20 DAY,'sx-test',NOW())";
$db->query(sprintf($subInsert, ''));
$subId = (int)$db->insert_id;
sx('fixture: a guest order and a guest Smartship exist for the same email', $orderId > 0 && $subId > 0, $db->error);
$intruderId = $account($victim, 'Intruder');           /* anyone can register with that address */
$verifyRow($victim, 0);
$unverifiedActor = ['owner_kind' => 'customer', 'user_id' => $intruderId, 'email' => $victim, 'email_verified' => customer_email_verified($victim)];
sx('#6 an account with the guest\'s email, not verified, does not own the guest\'s Smartship', smartship_owned($db, $subId, $unverifiedActor) === null);
$paused = smartship_pause($db, $subId, $unverifiedActor, 'test');
$cancelled = smartship_cancel($db, $subId, $unverifiedActor, 'test');
sx('#6 and cannot pause or cancel it', empty($paused['ok']) && empty($cancelled['ok']) && sx_scalar($db, "SELECT status FROM m_subscriptions WHERE id={$subId}") === 'active');
sx('#6 an actor that does not say the email is verified is matched by account only', smartship_owned($db, $subId, ['owner_kind' => 'customer', 'user_id' => $intruderId, 'email' => $victim]) === null);
sx('#6 the Smartship page passes the verified state of the signed-in customer\'s email', strpos((string)file_get_contents(__DIR__.'/../m/subscription.php'), "'email_verified'=>customer_email_verified((string)(\$cu['email'] ?? ''))") !== false);
$jar = [];
$r = $customerSignin($test, $victim, 'sx-customer-password-1', '203.0.113.65', $jar);
$ty = sx_http($test, 'GET', '/m/thankyou.php?ref=UP-5EC00001', $jar, [], '203.0.113.65');
sx('#47 the thank-you page refuses that unverified account: no name, no items, no total', $r['status'] === 302 && $ty['status'] === 404 && strpos($ty['body'], 'Order not found') !== false
    && strpos($ty['body'], 'Vicky') === false && strpos($ty['body'], 'Security Test Bottle') === false && strpos($ty['body'], '35.95') === false, $r['status'].' '.$ty['status'].' '.sx_log($test));
$db->query("UPDATE m_email_verify SET verified=1, verified_at=NOW() WHERE email='{$victim}'");
$ty = sx_http($test, 'GET', '/m/thankyou.php?ref=UP-5EC00001', $jar, [], '203.0.113.65');
sx('#47 once the email is verified the same account sees the order', $ty['status'] === 200 && strpos($ty['body'], 'Security Test Bottle') !== false, (string)$ty['status'].' '.sx_log($test));
$verifiedActor = ['owner_kind' => 'customer', 'user_id' => $intruderId, 'email' => $victim, 'email_verified' => true];
sx('#6 once the email is verified the account owns the guest Smartship', (int)(smartship_owned($db, $subId, $verifiedActor)['id'] ?? 0) === $subId);
$db->query(sprintf($subInsert, $db->real_escape_string($intruderId)));
$ownSubId = (int)$db->insert_id;
sx('#6 a Smartship started by the account itself needs no verified email', (int)(smartship_owned($db, $ownSubId, ['owner_kind' => 'customer', 'user_id' => $intruderId, 'email' => $victim, 'email_verified' => false])['id'] ?? 0) === $ownSubId);

/* =====================================================================================================
 * C. Customer sign-in limits: #35
 * ===================================================================================================== */
$custA = 'sx-cust-a@example.test'; $custB = 'sx-cust-b@example.test';
$account($custA); $account($custB);
$seen = [];
for ($i = 1; $i <= 5; $i++) { $r = $customerSignin($test, $custA, 'wrong-password-'.$i, '203.0.113.70'); $seen[] = strpos($r['body'], 'The email or password is incorrect') !== false ? 'incorrect' : (string)$r['status']; }
sx('#35 five wrong passwords for one account from one address are each answered "incorrect"', $seen === array_fill(0, 5, 'incorrect'), implode(',', $seen).' '.sx_log($test));
$r = $customerSignin($test, $custA, 'sx-customer-password-1', '203.0.113.70');
sx('#35 then that login waits on that address (a short wait, not a lock on the account)', $r['status'] === 200 && strpos($r['body'], 'Too many attempts') !== false, (string)$r['status']);
$r = $customerSignin($test, $custA, 'sx-customer-password-1', '203.0.113.71');
sx('#35 the same account signs in from another address: a stranger cannot lock it', $r['status'] === 302, (string)$r['status']);
$r = $customerSignin($test, $custB, 'sx-customer-password-1', '203.0.113.70');
sx('#35 someone else at the first address signs in with their own correct password', $r['status'] === 302, (string)$r['status']);
$waitSeconds = (int)sx_scalar($db, "SELECT MAX(TIMESTAMPDIFF(SECOND, NOW(), reset_at)) FROM m_rate WHERE rkey LIKE 'login-id:%'");
sx('#35 the wait for one login is five minutes at most', $waitSeconds > 0 && $waitSeconds <= 300, (string)$waitSeconds);
$db->query("UPDATE m_rate SET reset_at=NOW()-INTERVAL 1 SECOND WHERE rkey LIKE 'login-id:%'");
$r = $customerSignin($test, $custA, 'sx-customer-password-1', '203.0.113.70');
sx('#35 after the wait the correct password signs in from the first address', $r['status'] === 302, (string)$r['status']);
$allIn = true;
for ($i = 1; $i <= 14; $i++) { $r = $customerSignin($test, $custB, 'sx-customer-password-1', '203.0.113.72'); if ($r['status'] !== 302) $allIn = false; }
sx('#35 fourteen correct sign-ins from one address all succeed (they used to be counted, and the 13th refused)', $allIn && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_rate WHERE rkey='login:203.0.113.72'") === 0);
for ($i = 1; $i <= 12; $i++) $customerSignin($test, 'sx-nobody-'.$i.'@example.test', 'wrong-password', '203.0.113.73');
$r = $customerSignin($test, $custB, 'sx-customer-password-1', '203.0.113.73');
sx('#35 the per-address limit is kept: after 12 wrong attempts from one address, that address waits', $r['status'] === 200 && strpos($r['body'], 'Too many attempts') !== false, (string)$r['status']);

/* =====================================================================================================
 * D. Brand Partner sign-in: #48
 * ===================================================================================================== */
$bpRef = 'SXREF-BP1'; $bpId = 'SX-BP1'; $bpEmail = 'sx-bp1@example.test';
$stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,current_rank,commission_eligible,status,source_record_sha256) VALUES (?,'distributor',?,?,?,'Sx Partner',0,1,'active',?)");
$emailHash = hash('sha256', $bpEmail); $digest = hash('sha256', $bpId);
$stmt->bind_param('sssss', $bpRef, $bpId, $bpEmail, $emailHash, $digest); $stmt->execute();
$bpHash = $hash('sx-partner-password-1');
$db->query("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at,password_changed_at) VALUES ('{$bpRef}','{$bpHash}','active',NOW(),NOW())");
$partnerSignin = static function (int $port, string $login, string $password, string $ip): array {
    $jar = [];
    return sx_post($port, '/m/business-login.php', '/m/business-login.php', $jar, ['login' => $login, 'password' => $password], $ip);
};
$seen = [];
for ($i = 1; $i <= 8; $i++) { $r = $partnerSignin($test, $bpId, 'wrong-password-'.$i, '203.0.113.80'); $seen[] = strpos($r['body'], 'The ID/email or password is incorrect') !== false ? 'incorrect' : (string)$r['status']; }
$r = $partnerSignin($test, $bpId, 'wrong-password-9', '203.0.113.80');
sx('#48 eight wrong passwords against a member ID from one address, then that address waits', $seen === array_fill(0, 8, 'incorrect') && strpos($r['body'], 'Too many attempts') !== false, implode(',', $seen).' '.sx_log($test));
$cred = $db->query("SELECT failed_attempts,locked_until FROM m_account_credentials WHERE person_ref='{$bpRef}'")->fetch_assoc();
sx('#48 the account itself is not locked or marked by those attempts', (int)$cred['failed_attempts'] === 0 && $cred['locked_until'] === null, (string)json_encode($cred));
$r = $partnerSignin($test, $bpId, 'sx-partner-password-1', '203.0.113.81');
sx('#48 the partner signs in from their own address straight away', $r['status'] === 302 && $r['location'] === '/m/distributor.php', $r['status'].' '.$r['location']);
$r = $partnerSignin($test, $bpEmail, 'wrong-by-email', '203.0.113.80');
sx('#48 the wait follows the member, whether the ID or the email is typed', strpos($r['body'], 'Too many attempts') !== false);
$allIn = true;
for ($i = 1; $i <= 14; $i++) { $r = $partnerSignin($test, $bpId, 'sx-partner-password-1', '203.0.113.82'); if ($r['status'] !== 302) $allIn = false; }
sx('#48 fourteen correct partner sign-ins from one address all succeed and are not counted', $allIn && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_rate WHERE rkey='business-login:203.0.113.82'") === 0);

/* =====================================================================================================
 * E. An idle sign-out keeps the bag: #46
 * ===================================================================================================== */
$old = time() - 4000;   /* past the 30-minute customer limit and the 60-minute partner limit */
$bag = 'mcart|a:1:{i:900777;i:2;}msub|a:1:{i:900777;i:1;}mcode|s:7:"SX-IDLE";mship_to|a:1:{s:4:"city";s:6:"Irving";}';
$idle = static function (string $identity, string $page) use ($db, $test, $bag): string {
    $jar = [];
    sx_http($test, 'GET', '/m/login.php', $jar, [], '203.0.113.90');                 /* a real session row and cookie */
    $sid = $db->real_escape_string((string)($jar['upward_session'] ?? ''));
    $data = $db->real_escape_string($identity.$bag);
    $db->query("UPDATE m_sessions SET data='{$data}' WHERE id='{$sid}'");
    sx_http($test, 'GET', $page, $jar, [], '203.0.113.90');                         /* the first page view after the idle limit */
    return (string)sx_scalar($db, "SELECT data FROM m_sessions WHERE id='{$sid}'");
};
$after = $idle('m_uid|s:8:"SX-IDLE1";customerr_id|s:8:"SX-IDLE1";login_time|i:'.$old.';m_last_seen|i:'.$old.';m_pwfp|s:4:"abcd";mlast_ref|s:11:"UP-5EC00001";', '/m/login.php');
sx('#46 customer idle past 30 minutes: the sign-in is gone', $after !== '' && strpos($after, 'm_uid|') === false && strpos($after, 'customerr_id|') === false && strpos($after, 'login_time|') === false && strpos($after, 'mlast_ref|') === false, $after);
sx('#46 and the bag, Smartship choice, code and delivery address are still there', strpos($after, 'mcart|a:1:{i:900777;i:2;}') !== false && strpos($after, 'msub|') !== false && strpos($after, 'mcode|s:7:"SX-IDLE"') !== false && strpos($after, 'mship_to|') !== false, $after);
$after = $idle('m_person_ref|s:9:"SXREF-BP1";m_distributor_id|s:6:"SX-BP1";m_business_login_at|i:'.$old.';m_last_seen|i:'.$old.';', '/m/business-login.php');
sx('#46 Brand Partner idle past 60 minutes: the sign-in is gone and the bag stays', $after !== '' && strpos($after, 'm_person_ref|') === false && strpos($after, 'm_business_login_at|') === false && strpos($after, 'mcart|a:1:{i:900777;i:2;}') !== false && strpos($after, 'mcode|') !== false, $after);
$fresh = time();   /* signed in just now (after the fixture's password was set, or the session would end for that reason) */
$after = $idle('m_person_ref|s:9:"SXREF-BP1";m_distributor_id|s:6:"SX-BP1";m_business_login_at|i:'.$fresh.';m_last_seen|i:'.$fresh.';', '/m/login.php');
sx('#46 a session that is not idle keeps its sign-in', strpos($after, 'm_person_ref|s:9:"SXREF-BP1"') !== false && strpos($after, 'mcart|') !== false, $after);

/* =====================================================================================================
 * F. Account basics: #31 (name, phone, password, marketing email), #32 (why orders are hidden), #105 (the
 *    confirmation link), #114 (sign out and reorder take the session token)
 * ===================================================================================================== */
$db->query('DELETE FROM eshop_products WHERE product_id=900777');
$db->query("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (900777,'Security Test Bottle',30.00,25.00,25,25,60,'','A bottle','Heart & Circulation','1','SX-BOTTLE',0,0,0)");
$me = 'sx-me@example.test';
$stmt = $db->prepare("INSERT INTO m_orders (ref,user_id,email,name,phone,address,subtotal,shipping,total,currency,amount_expected,amount_captured,status,payment_status,payment_provider,country_code)
  VALUES ('UP-5EC00002','',?,'Mia Guest','2145550100','1 Test Way, Irving TX 75038',30,5.95,35.95,'USD',35.95,35.95,'paid','captured','paypal','US')");
$stmt->bind_param('s', $me); $stmt->execute();                       /* ordered as a guest, before the account existed */
$meId = $account($me, 'Mia');
$stmt = $db->prepare("INSERT INTO m_orders (ref,user_id,email,name,phone,address,subtotal,shipping,total,currency,amount_expected,amount_captured,status,payment_status,payment_provider,country_code)
  VALUES ('UP-5EC00003',?,?,'Mia Tester','2145550100','1 Test Way, Irving TX 75038',30,5.95,35.95,'USD',35.95,35.95,'paid','captured','paypal','US')");
$stmt->bind_param('ss', $meId, $me); $stmt->execute();               /* ordered while signed in */
$ownOrderId = (int)$db->insert_id;
$db->query("INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_sub) VALUES ({$ownOrderId},900777,'Security Test Bottle',2,30,1)");
$bagOf = static function (array $jar) use ($db): string { return (string)sx_scalar($db, "SELECT data FROM m_sessions WHERE id='".$db->real_escape_string((string)($jar['upward_session'] ?? ''))."'"); };
$flashOf = static function (int $port, array &$jar, string $ip): string { $page = sx_http($port, 'GET', '/m/account.php', $jar, [], $ip); return $page['body']; };

$jarA = []; $jarB = [];
$customerSignin($test, $me, 'sx-customer-password-1', '203.0.113.100', $jarA);
$customerSignin($test, $me, 'sx-customer-password-1', '203.0.113.101', $jarB);       /* the same customer on a second device */
$acct = sx_http($test, 'GET', '/m/account.php', $jarA, [], '203.0.113.100');
sx('the account page opens for a signed-in customer', $acct['status'] === 200 && strpos($acct['body'], 'Change name or phone') !== false, $acct['status'].' '.sx_log($test));

/* #32 */
sx('#32 an account whose email is not confirmed is told why earlier orders are missing, with a "Send the link again" button', strpos($acct['body'], 'Those orders appear here once you confirm your email') !== false
    && strpos($acct['body'], 'Send the link again') !== false && strpos($acct['body'], 'UP-5EC00002') === false && strpos($acct['body'], 'UP-5EC00003') !== false);
$r = sx_http($test, 'POST', '/m/account.php', $jarA, ['csrf' => sx_csrf($acct['body']), 'do' => 'resendverify'], '203.0.113.100');
$sent = $db->query("SELECT token,verified FROM m_email_verify WHERE email='{$me}'")->fetch_assoc();
sx('#32 the button sends a fresh link', $r['status'] === 200 && strpos($r['body'], 'We sent the link again') !== false && $sent && strlen((string)$sent['token']) >= 32 && (int)$sent['verified'] === 0
    && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email='{$me}' AND flow='verify'") === 1, $r['status'].' '.json_encode($sent).' '.sx_log($test));

/* #105 */
$none = [];
$link = '/m/verify.php?e='.rawurlencode($me).'&t='.rawurlencode((string)($sent['token'] ?? ''));
$r = sx_http($test, 'GET', '/m/verify.php?e='.rawurlencode($me).'&t='.str_repeat('0', 48), $none, [], '203.0.113.102');
sx('#105 a wrong token confirms nothing', strpos($r['body'], 'Link expired or invalid') !== false && (int)sx_scalar($db, "SELECT verified FROM m_email_verify WHERE email='{$me}'") === 0);
$first = sx_http($test, 'GET', $link, $none, [], '203.0.113.102');
$second = sx_http($test, 'GET', $link, $none, [], '203.0.113.102');
$after = $db->query("SELECT token,verified FROM m_email_verify WHERE email='{$me}'")->fetch_assoc();
sx('#105 the confirmation link works the first time', strpos($first['body'], 'Email verified!') !== false && (int)$after['verified'] === 1, sx_log($test));
sx('#105 and not a second time: the token is cleared when it is used', strpos($second['body'], 'Link expired or invalid') !== false && strpos($second['body'], 'Email verified!') === false && (string)$after['token'] === '');
$r = sx_http($test, 'GET', '/m/verify.php?e='.rawurlencode($me).'&t=', $none, [], '203.0.113.102');
sx('#105 an empty token never matches the cleared one', strpos($r['body'], 'Link expired or invalid') !== false);
$account('sx-old@example.test'); $account('sx-recent@example.test');
$verifyRow('sx-old@example.test', 0, 'sx-old-token', 'NOW() - INTERVAL 8 DAY');
$verifyRow('sx-recent@example.test', 0, 'sx-recent-token', 'NOW() - INTERVAL 6 DAY');
$r = sx_http($test, 'GET', '/m/verify.php?e=sx-old%40example.test&t=sx-old-token', $none, [], '203.0.113.102');
sx('#105 a link older than 7 days no longer works', strpos($r['body'], 'Link expired or invalid') !== false && (int)sx_scalar($db, "SELECT verified FROM m_email_verify WHERE email='sx-old@example.test'") === 0);
$r = sx_http($test, 'GET', '/m/verify.php?e=sx-recent%40example.test&t=sx-recent-token', $none, [], '203.0.113.102');
sx('#105 a link 6 days old still works', strpos($r['body'], 'Email verified!') !== false && (int)sx_scalar($db, "SELECT verified FROM m_email_verify WHERE email='sx-recent@example.test'") === 1);

/* #32, after confirming */
$acct = sx_http($test, 'GET', '/m/account.php', $jarA, [], '203.0.113.100');
sx('#32 once the email is confirmed the earlier guest order shows beside the account\'s own, and the notice is gone', strpos($acct['body'], 'Those orders appear here once you confirm your email') === false && strpos($acct['body'], 'Send the link again') === false
    && strpos($acct['body'], 'UP-5EC00003') !== false && strpos($acct['body'], 'UP-5EC00002') !== false);
$r = sx_http($test, 'POST', '/m/account.php', $jarA, ['csrf' => sx_csrf($acct['body']), 'do' => 'resendverify'], '203.0.113.100');
sx('#32 asking for the link again after confirming does not un-confirm the email', (int)sx_scalar($db, "SELECT verified FROM m_email_verify WHERE email='{$me}'") === 1 && strpos($r['body'], 'already confirmed') !== false);
/* someone else's order never shows: not by a different account id, not by a different email */
$db->query("UPDATE m_orders SET user_id='SX-SOMEONE-ELSE', email='sx-someone-else@example.test' WHERE ref='UP-5EC00003'");
$acct = sx_http($test, 'GET', '/m/account.php', $jarA, [], '203.0.113.100');
sx('#32 the list holds this customer\'s orders only', strpos($acct['body'], 'UP-5EC00002') !== false && strpos($acct['body'], 'UP-5EC00003') === false, sx_log($test));
$stmt = $db->prepare("UPDATE m_orders SET user_id=?, email=? WHERE ref='UP-5EC00003'");
$stmt->bind_param('ss', $meId, $me); $stmt->execute();

/* #31: name and phone */
$post = static function (array $form, array &$jar, string $ip) use ($test): array {
    $page = sx_http($test, 'GET', '/m/account.php', $jar, [], $ip);
    return sx_http($test, 'POST', '/m/account.php', $jar, ['csrf' => sx_csrf($page['body'])] + $form, $ip);
};
$r = $post(['do' => 'profile', 'first_name' => 'Maya', 'last_name' => 'Stone', 'phone' => '+1 214 555 0199'], $jarA, '203.0.113.100');
$row = $db->query("SELECT first_name,last_name,telephone FROM guest_registration WHERE user_id='".$db->real_escape_string($meId)."'")->fetch_assoc();
$body = $flashOf($test, $jarA, '203.0.113.100');
sx('#31 a signed-in customer changes their name and phone', $r['status'] === 302 && $row === ['first_name' => 'Maya', 'last_name' => 'Stone', 'telephone' => '+1 214 555 0199']
    && strpos($body, 'Your details are saved.') !== false && strpos($body, 'Hi, Maya') !== false, $r['status'].' '.json_encode($row).' '.sx_log($test));
$post(['do' => 'profile', 'first_name' => 'Maya', 'last_name' => 'Stone', 'phone' => 'call me'], $jarA, '203.0.113.100');
$body = $flashOf($test, $jarA, '203.0.113.100');
sx('#31 a phone that is not a phone number is refused and nothing changes', strpos($body, 'Please enter a valid phone number') !== false
    && sx_scalar($db, "SELECT telephone FROM guest_registration WHERE user_id='".$db->real_escape_string($meId)."'") === '+1 214 555 0199');
$r = sx_http($test, 'POST', '/m/account.php', $jarA, ['csrf' => 'not-the-token', 'do' => 'profile', 'first_name' => 'Hacked', 'last_name' => 'Name', 'phone' => ''], '203.0.113.100');
sx('#31 a change without the session token is refused', sx_scalar($db, "SELECT first_name FROM guest_registration WHERE user_id='".$db->real_escape_string($meId)."'") === 'Maya');

/* #31: marketing email on or off */
$unconfirmedJar = [];
$customerSignin($test, 'sx-old@example.test', 'sx-customer-password-1', '203.0.113.103', $unconfirmedJar);
$post(['do' => 'marketing', 'marketing' => 'on'], $unconfirmedJar, '203.0.113.103');
$body = $flashOf($test, $unconfirmedJar, '203.0.113.103');
sx('#31 marketing email cannot be switched on for an address that is not confirmed', strpos($body, 'Please confirm your email first') !== false && !consent_ok('sx-old@example.test'));
$post(['do' => 'marketing', 'marketing' => 'on'], $jarA, '203.0.113.100');
$body = $flashOf($test, $jarA, '203.0.113.100');
sx('#31 a customer switches marketing email on', consent_ok($me) && strpos($body, 'Emails about offers and news are on.') !== false && strpos($body, 'Turn these emails off') !== false, sx_log($test));
$post(['do' => 'marketing', 'marketing' => 'off'], $jarA, '203.0.113.100');
$body = $flashOf($test, $jarA, '203.0.113.100');
sx('#31 and off again', !consent_ok($me) && strpos($body, 'Emails about offers and news are off.') !== false && strpos($body, 'Turn these emails on') !== false);
$post(['do' => 'marketing', 'marketing' => 'on'], $jarA, '203.0.113.100');
sx('#31 and back on after switching off (the unsubscribe link alone could not do that)', consent_ok($me));

/* #31: password */
$hashBefore = (string)sx_scalar($db, "SELECT password FROM guest_registration WHERE user_id='".$db->real_escape_string($meId)."'");
$post(['do' => 'password', 'current_password' => 'not-my-password', 'new_password' => 'sx-brand-new-password-2', 'confirm_password' => 'sx-brand-new-password-2'], $jarA, '203.0.113.100');
$body = $flashOf($test, $jarA, '203.0.113.100');
sx('#31 the password does not change without the current password', strpos($body, 'Your current password is not correct.') !== false
    && (string)sx_scalar($db, "SELECT password FROM guest_registration WHERE user_id='".$db->real_escape_string($meId)."'") === $hashBefore);
$post(['do' => 'password', 'current_password' => 'sx-customer-password-1', 'new_password' => 'short', 'confirm_password' => 'short'], $jarA, '203.0.113.100');
$body = $flashOf($test, $jarA, '203.0.113.100');
sx('#31 a new password under 12 characters is refused', strpos($body, 'at least 12 characters') !== false
    && (string)sx_scalar($db, "SELECT password FROM guest_registration WHERE user_id='".$db->real_escape_string($meId)."'") === $hashBefore);
$post(['do' => 'password', 'current_password' => 'sx-customer-password-1', 'new_password' => 'sx-brand-new-password-2', 'confirm_password' => 'sx-brand-new-password-3'], $jarA, '203.0.113.100');
$body = $flashOf($test, $jarA, '203.0.113.100');
sx('#31 two different new passwords are refused', strpos($body, 'The two new passwords do not match.') !== false);
$stillB = sx_http($test, 'GET', '/m/account.php', $jarB, [], '203.0.113.101');
$post(['do' => 'password', 'current_password' => 'sx-customer-password-1', 'new_password' => 'sx-brand-new-password-2', 'confirm_password' => 'sx-brand-new-password-2'], $jarA, '203.0.113.100');
$body = $flashOf($test, $jarA, '203.0.113.100');
$hashAfter = (string)sx_scalar($db, "SELECT password FROM guest_registration WHERE user_id='".$db->real_escape_string($meId)."'");
sx('#31 with the current password, the password changes and this session carries on', strpos($body, 'Your password is changed.') !== false && $hashAfter !== $hashBefore && password_verify('sx-brand-new-password-2', $hashAfter), sx_log($test));
$goneB = sx_http($test, 'GET', '/m/account.php', $jarB, [], '203.0.113.101');
sx('#31 every other session of that account is ended', $stillB['status'] === 200 && $goneB['status'] === 302 && strpos($goneB['location'], '/m/login.php') === 0, $stillB['status'].' '.$goneB['status'].' '.$goneB['location']);
$r = $customerSignin($test, $me, 'sx-customer-password-1', '203.0.113.104');
$oldRefused = strpos($r['body'], 'The email or password is incorrect') !== false;
$r = $customerSignin($test, $me, 'sx-brand-new-password-2', '203.0.113.104');
sx('#31 the old password no longer signs in and the new one does', $oldRefused && $r['status'] === 302);

/* #114 */
$bagBefore = $bagOf($jarA);
$r = sx_http($test, 'GET', '/m/reorder.php?ref=UP-5EC00003', $jarA, [], '203.0.113.100');
sx('#114 a reorder link without the session token changes nothing and lands on the order', $r['status'] === 302 && $r['location'] === '/m/order.php?ref=UP-5EC00003' && strpos($bagOf($jarA), 'mcart|') === false && strpos($bagBefore, 'mcart|') === false, $r['status'].' '.$r['location']);
$acct = sx_http($test, 'GET', '/m/account.php', $jarA, [], '203.0.113.100');
$reorderLink = preg_match('~href="(/m/reorder\.php\?ref=UP-5EC00003&amp;t=[a-f0-9]+)"~', $acct['body'], $m) ? html_entity_decode($m[1]) : '';
$logoutLink = preg_match('~href="(/m/logout\.php\?t=[a-f0-9]+)"~', $acct['body'], $m) ? $m[1] : '';
sx('#114 the account page\'s own Reorder and Sign out links carry the token', $reorderLink !== '' && $logoutLink !== '' && strpos($acct['body'], 'href="/m/logout.php"') === false, $reorderLink.' '.$logoutLink);
$r = sx_http($test, 'GET', $reorderLink, $jarA, [], '203.0.113.100');
usleep(300000);
$bag = $bagOf($jarA);
sx('#114 the site\'s own Reorder link fills the bag and keeps Smartship on the line that had it', $r['status'] === 302 && $r['location'] === '/m/cart.php' && strpos($bag, 'mcart|a:1:{i:900777;i:2;}') !== false && strpos($bag, 'msub|a:1:{i:900777;i:1;}') !== false, $r['status'].' '.$r['location'].' '.$bag);
$r = sx_http($test, 'GET', '/m/logout.php', $jarA, [], '203.0.113.100');
$still = sx_http($test, 'GET', '/m/account.php', $jarA, [], '203.0.113.100');
sx('#114 /m/logout.php without the token signs nobody out; it asks with one button', $r['status'] === 200 && strpos($r['body'], 'Sign out of Upward?') !== false && $still['status'] === 200 && strpos($bagOf($jarA), 'mcart|a:1:{i:900777;i:2;}') !== false, $r['status'].' '.$still['status']);
$r = sx_http($test, 'GET', '/m/logout.php?t='.str_repeat('a', 32), $jarA, [], '203.0.113.100');
$still = sx_http($test, 'GET', '/m/account.php', $jarA, [], '203.0.113.100');
sx('#114 a made-up token signs nobody out either', $r['status'] === 200 && $still['status'] === 200);
$r = sx_http($test, 'GET', $logoutLink, $jarA, [], '203.0.113.100');
$gone = sx_http($test, 'GET', '/m/account.php', $jarA, [], '203.0.113.100');
sx('#114 the site\'s own Sign out link signs out', $r['status'] === 302 && $r['location'] === '/m/index.php' && $gone['status'] === 302 && strpos($gone['location'], '/m/login.php') === 0, $r['status'].' '.$gone['status']);
$jarC = [];
$customerSignin($test, $me, 'sx-brand-new-password-2', '203.0.113.105', $jarC);
$confirm = sx_http($test, 'GET', '/m/logout.php', $jarC, [], '203.0.113.105');
$r = sx_http($test, 'POST', '/m/logout.php', $jarC, ['csrf' => sx_csrf($confirm['body'])], '203.0.113.105');
$gone = sx_http($test, 'GET', '/m/account.php', $jarC, [], '203.0.113.105');
sx('#114 the one-button confirmation signs out', $r['status'] === 302 && $gone['status'] === 302, $r['status'].' '.$gone['status']);

/* #106: links and words that do not apply to this customer */
$jarD = [];
$customerSignin($test, $me, 'sx-brand-new-password-2', '203.0.113.106', $jarD);
$acct = sx_http($test, 'GET', '/m/account.php', $jarD, [], '203.0.113.106');
$head = preg_match('~<div class="wrap acct-head">(.*?)</div>~s', $acct['body'], $m) ? $m[1] : '';
sx('#106 the account greeting names what this customer has, and promises no rewards', $head !== '' && strpos($head, 'Manage your orders') !== false && stripos($head, 'reward') === false, $head);
$loginPage = sx_http($test, 'GET', '/m/login.php', $none, [], '203.0.113.107');
sx('#106 the sign-in and confirmation pages promise no rewards either', strpos($loginPage['body'], 'Sign in to track your orders and manage your account.') !== false && stripos($loginPage['body'], '&amp; rewards') === false
    && stripos((string)file_get_contents(__DIR__.'/../m/verify.php'), 'reward') === false);
$tyPaid = sx_http($test, 'GET', '/m/thankyou.php?ref=UP-5EC00003', $jarD, [], '203.0.113.106');
sx('#106 thank-you page, paid order with no Smartship: a review is asked for, and there is no Smartship link', $tyPaid['status'] === 200 && strpos($tyPaid['body'], 'Leave a review') !== false && strpos($tyPaid['body'], 'Manage subscriptions') === false, $tyPaid['status'].' '.sx_log($test));
$db->query("UPDATE m_orders SET is_subscription=1 WHERE ref='UP-5EC00003'");
$tySub = sx_http($test, 'GET', '/m/thankyou.php?ref=UP-5EC00003', $jarD, [], '203.0.113.106');
sx('#106 thank-you page, paid order with Smartship: the Smartship link shows (while Smartship is switched on)', (strpos($tySub['body'], 'Manage subscriptions') !== false) === subscriptions_enabled());
$db->query("UPDATE m_orders SET is_subscription=0, status='reserved', payment_status='pending', amount_captured=0 WHERE ref='UP-5EC00003'");
$tyUnpaid = sx_http($test, 'GET', '/m/thankyou.php?ref=UP-5EC00003', $jarD, [], '203.0.113.106');
sx('#106 thank-you page, order reserved and not paid: no review is asked for yet, and no Smartship link', $tyUnpaid['status'] === 200 && strpos($tyUnpaid['body'], 'Security Test Bottle') !== false
    && strpos($tyUnpaid['body'], 'Leave a review') === false && strpos($tyUnpaid['body'], 'Manage subscriptions') === false, (string)$tyUnpaid['status']);
$db->query("UPDATE m_orders SET status='paid', payment_status='captured', amount_captured=35.95 WHERE ref='UP-5EC00003'");

/* =====================================================================================================
 * G. Roles: #43 (a stockist sees its own depot's orders and cannot add website stock), #112 (the read-only viewer
 *    cannot open or download lists of names and emails)
 * ===================================================================================================== */
$roleOps = (string)json_encode([
    ['id' => 'sx-admin', 'email' => 'sx-admin@example.test', 'password_hash' => $hash('sx-role-password-1'), 'role' => 'admin'],
    ['id' => 'sx-stockist', 'email' => 'sx-stockist@example.test', 'password_hash' => $hash('sx-role-password-1'), 'role' => 'stockist', 'warehouse_scope' => 'SX-DEPOT-1'],
    ['id' => 'sx-stockist-nodepot', 'email' => 'sx-stockist-nodepot@example.test', 'password_hash' => $hash('sx-role-password-1'), 'role' => 'stockist'],
    ['id' => 'sx-fulfil', 'email' => 'sx-fulfil@example.test', 'password_hash' => $hash('sx-role-password-1'), 'role' => 'fulfilment'],
    ['id' => 'sx-viewer', 'email' => 'sx-viewer@example.test', 'password_hash' => $hash('sx-role-password-1'), 'role' => 'viewer'],
], JSON_UNESCAPED_SLASHES);
$roles = sx_server(['APP_ENV' => 'test', 'ADMIN_OPERATORS_JSON' => $roleOps]);
$routed = $db->prepare("INSERT INTO m_orders (ref,user_id,email,name,phone,address,subtotal,shipping,total,currency,amount_expected,amount_captured,status,payment_status,payment_provider,country_code,fulfillment_location)
  VALUES (?,'',?,?,'2145550111','9 Depot Road, Irving TX 75038',30,5.95,35.95,'USD',35.95,35.95,'paid','captured','paypal','US',?)");
foreach ([['UP-5EC00004', 'sx-depot1@example.test', 'Dora Depotone', 'SX-DEPOT-1'], ['UP-5EC00005', 'sx-depot2@example.test', 'Olga Othertwo', 'SX-DEPOT-2']] as [$oRef, $oEmail, $oName, $oDepot]) {
    $routed->bind_param('ssss', $oRef, $oEmail, $oName, $oDepot); $routed->execute();
}
$as = static function (string $who, string $ip) use ($roles): array { $jar = []; sx_admin_signin($roles, 'sx-'.$who.'@example.test', 'sx-role-password-1', '', $ip, $jar); return $jar; };
$stockist = $as('stockist', '203.0.113.110'); $fulfil = $as('fulfil', '203.0.113.111'); $viewer = $as('viewer', '203.0.113.112'); $adminJar = $as('admin', '203.0.113.113'); $noDepot = $as('stockist-nodepot', '203.0.113.114');
$get = static function (array &$jar, string $path, string $ip) use ($roles): array { return sx_http($roles, 'GET', $path, $jar, [], $ip); };

/* #43 */
$list = $get($stockist, '/m/admin/orders.php', '203.0.113.110');
sx('#43 a stockist\'s order list holds the orders routed to its own depot only', $list['status'] === 200 && strpos($list['body'], 'UP-5EC00004') !== false && strpos($list['body'], 'Dora Depotone') !== false
    && strpos($list['body'], 'UP-5EC00005') === false && strpos($list['body'], 'Olga Othertwo') === false && strpos($list['body'], 'sx-me@example.test') === false && strpos($list['body'], 'Vicky Victim') === false, $list['status'].' '.sx_log($roles));
$csv = $get($stockist, '/m/admin/orders.php?export=csv', '203.0.113.110');
sx('#43 and so does its CSV download', $csv['status'] === 200 && strpos($csv['body'], 'sx-depot1@example.test') !== false && strpos($csv['body'], 'sx-depot2@example.test') === false && strpos($csv['body'], 'sx-me@example.test') === false && strpos($csv['body'], 'sx-victim@example.test') === false);
$other = $get($stockist, '/m/admin/orders.php?location=SX-DEPOT-2&export=csv', '203.0.113.110');
$search = $get($stockist, '/m/admin/orders.php?q=Olga', '203.0.113.110');
sx('#43 asking for another depot, or searching for another depot\'s customer, returns nothing of theirs', strpos($other['body'], 'sx-depot2@example.test') === false && strpos($other['body'], 'sx-depot1@example.test') !== false && strpos($search['body'], 'Olga Othertwo') === false);
$own = $get($stockist, '/m/admin/orders.php?id=UP-5EC00004', '203.0.113.110');
$foreign = $get($stockist, '/m/admin/orders.php?id=UP-5EC00005', '203.0.113.110');
$unrouted = $get($stockist, '/m/admin/orders.php?id=UP-5EC00002', '203.0.113.110');
sx('#43 it opens its own depot\'s order, and not another depot\'s or an unrouted one', strpos($own['body'], 'Dora Depotone') !== false && strpos($foreign['body'], 'Order not found') !== false && strpos($foreign['body'], 'Olga Othertwo') === false
    && strpos($foreign['body'], '9 Depot Road') === false && strpos($unrouted['body'], 'Order not found') !== false && strpos($unrouted['body'], 'Mia Guest') === false, sx_log($roles));
$invOwn = $get($stockist, '/m/invoice.php?ref=UP-5EC00004', '203.0.113.110');
$invForeign = $get($stockist, '/m/invoice.php?ref=UP-5EC00005', '203.0.113.110');
sx('#43 the same for invoices', $invOwn['status'] === 200 && strpos($invOwn['body'], 'Dora Depotone') !== false && $invForeign['status'] === 404 && strpos($invForeign['body'], 'Olga') === false, $invOwn['status'].' '.$invForeign['status'].' '.sx_log($roles));
$r = $get($noDepot, '/m/admin/orders.php', '203.0.113.114');
sx('#43 a stockist sign-in with no depot set sees no orders at all', $r['status'] === 403 && strpos($r['body'], 'No depot is set') !== false && strpos($r['body'], 'UP-5EC') === false, (string)$r['status']);
$wh = $get($stockist, '/m/admin/warehouse.php', '203.0.113.110');
sx('#43 the Warehouse page lists a stockist\'s own depot only: no unrouted order, no other customer\'s email', $wh['status'] === 200 && strpos($wh['body'], 'UP-5EC00004') !== false && strpos($wh['body'], 'UP-5EC00005') === false
    && strpos($wh['body'], 'UP-5EC00002') === false && strpos($wh['body'], 'sx-me@example.test') === false && strpos($wh['body'], 'sx-depot2@example.test') === false, $wh['status'].' '.sx_log($roles));
$claim = sx_http($roles, 'POST', '/m/admin/warehouse.php', $stockist, ['csrf' => sx_csrf($wh['body']), 'order_ref' => 'UP-5EC00002', 'act' => 'assign'], '203.0.113.110');
sx('#43 a stockist cannot route an unrouted order to its own depot', strpos($claim['body'], 'This order is not routed to your depot.') !== false
    && (string)sx_scalar($db, "SELECT fulfillment_location FROM m_orders WHERE ref='UP-5EC00002'") === '', (string)sx_scalar($db, "SELECT fulfillment_location FROM m_orders WHERE ref='UP-5EC00002'"));
$ownStep = sx_http($roles, 'POST', '/m/admin/warehouse.php', $stockist, ['csrf' => sx_csrf($wh['body']), 'order_ref' => 'UP-5EC00004', 'act' => 'assign'], '203.0.113.110');
sx('#43 it still works on an order routed to its depot', strpos($ownStep['body'], 'This order is not routed to your depot.') === false
    && (string)sx_scalar($db, "SELECT fulfillment_stage FROM m_orders WHERE ref='UP-5EC00004'") === 'assigned', (string)sx_scalar($db, "SELECT CONCAT(fulfillment_location,'/',fulfillment_stage) FROM m_orders WHERE ref='UP-5EC00004'").' '.sx_log($roles));
$r = $get($noDepot, '/m/admin/warehouse.php', '203.0.113.114');
sx('#43 a stockist sign-in with no depot set opens no Warehouse list', $r['status'] === 403 && strpos($r['body'], 'UP-5EC') === false, (string)$r['status']);
$whAll = $get($fulfil, '/m/admin/warehouse.php?warehouse_scope=SX-DEPOT-1', '203.0.113.111');
$route = sx_http($roles, 'POST', '/m/admin/warehouse.php', $fulfil, ['csrf' => sx_csrf($whAll['body']), 'order_ref' => 'UP-5EC00002', 'warehouse_scope' => 'SX-DEPOT-1', 'act' => 'assign'], '203.0.113.111');
$whNow = $get($stockist, '/m/admin/warehouse.php', '203.0.113.110');
sx('#43 the fulfilment role still sees unrouted orders there and routes one to the depot, and then the stockist sees it', strpos($whAll['body'], 'UP-5EC00002') !== false
    && (string)sx_scalar($db, "SELECT fulfillment_location FROM m_orders WHERE ref='UP-5EC00002'") === 'SX-DEPOT-1' && strpos($whNow['body'], 'UP-5EC00002') !== false, sx_log($roles));
$db->query("UPDATE m_orders SET fulfillment_location='', fulfillment_stage='unassigned' WHERE ref='UP-5EC00002'");
$all = $get($fulfil, '/m/admin/orders.php', '203.0.113.111');
sx('#43 the fulfilment role still sees every order', strpos($all['body'], 'UP-5EC00004') !== false && strpos($all['body'], 'UP-5EC00005') !== false && strpos($all['body'], 'UP-5EC00002') !== false);
$stockPage = $get($stockist, '/m/admin/stock.php', '203.0.113.110');
$r = sx_http($roles, 'POST', '/m/admin/stock.php', $stockist, ['csrf' => sx_csrf($stockPage['body']), 'act' => 'receive', 'product_id' => 900777, 'qty' => 500, 'supplier' => 'sx', 'reference' => 'SX-GOODS'], '203.0.113.110');
sx('#43 a stockist cannot add to the website stock', $stockPage['status'] === 200 && strpos($stockPage['body'], 'name="act" value="receive"') === false && strpos($r['body'], 'Your role cannot receive stock.') !== false
    && (int)sx_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900777') === 60, $stockPage['status'].' '.sx_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900777').' '.sx_log($roles));
$stockPage = $get($fulfil, '/m/admin/stock.php', '203.0.113.111');
$r = sx_http($roles, 'POST', '/m/admin/stock.php', $fulfil, ['csrf' => sx_csrf($stockPage['body']), 'act' => 'receive', 'product_id' => 900777, 'qty' => 5, 'supplier' => 'sx', 'reference' => 'SX-GOODS'], '203.0.113.111');
sx('#43 the fulfilment role still records goods in', strpos($r['body'], 'Goods-in stock receipt recorded.') !== false && (int)sx_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900777') === 65, sx_log($roles));

/* #9: on the live site a password-only session opens no invoice either */
$jar = [];
sx_admin_signin($live, 'sx-plain@example.test', 'sx-plain-password-1', '', '203.0.113.56', $jar);
$inv = sx_http($live, 'GET', '/m/invoice.php?ref=UP-5EC00004', $jar, [], '203.0.113.56');
$jar = [];
sx_admin_signin($live, 'sx-owner@example.test', 'sx-owner-password-1', totp_code($secrets['owner']), '203.0.113.57', $jar);
$invOk = sx_http($live, 'GET', '/m/invoice.php?ref=UP-5EC00004', $jar, [], '203.0.113.57');
sx('#9 live site: a password-only admin session opens no customer invoice; an admin signed in with a code does', $inv['status'] === 404 && strpos($inv['body'], 'Dora') === false && $invOk['status'] === 200, $inv['status'].' '.$invOk['status'].' '.sx_log($live));

/* #112 */
$index = $get($viewer, '/m/admin/reports.php', '203.0.113.112');
sx('#112 the viewer\'s report list offers totals and no list of people', $index['status'] === 200 && strpos($index['body'], 'Sales by day') !== false && strpos($index['body'], 'Sales by country') !== false
    && strpos($index['body'], 'Orders list') === false && strpos($index['body'], 'Joining report') === false && strpos($index['body'], 'Brand Partner sales') === false, $index['status'].' '.sx_log($roles));
$refusedReports = [];
foreach (['orders', 'joining', 'partner-sales'] as $type) foreach (['', '&csv=1'] as $suffix) {
    $r = $get($viewer, '/m/admin/report.php?type='.$type.$suffix, '203.0.113.112');
    if ($r['status'] !== 403 || strpos($r['body'], '@example.test') !== false || strpos($r['body'], 'Dora') !== false || strpos($r['body'], 'Sx Partner') !== false) $refusedReports[] = $type.$suffix.':'.$r['status'];
}
sx('#112 the viewer cannot open or download the Orders list, the Joining report or Brand Partner sales', $refusedReports === [], implode(' ', $refusedReports));
$totals = $get($viewer, '/m/admin/report.php?type=sales-day&csv=1', '203.0.113.112');
$country = $get($viewer, '/m/admin/report.php?type=sales-country', '203.0.113.112');
sx('#112 the viewer still opens and downloads the totals reports', $totals['status'] === 200 && strpos($totals['body'], 'day,orders,currency') !== false && $country['status'] === 200, $totals['status'].' '.$country['status'].' '.sx_log($roles));
$adminCsv = $get($adminJar, '/m/admin/report.php?type=orders&csv=1', '203.0.113.113');
sx('#112 the admin role still downloads the Orders list with names and emails', $adminCsv['status'] === 200 && strpos($adminCsv['body'], 'sx-depot1@example.test') !== false && strpos($adminCsv['body'], 'Dora Depotone') !== false);
$db->query("INSERT INTO m_compensation_periods (period_ref,starts_at,ends_at,plan_version) VALUES ('WEEK2-SX-TEST',NOW()-INTERVAL 7 DAY,NOW(),'sx-test')");
$db->query("INSERT INTO m_compensation_awards (award_ref,period_ref,participant_id,bonus_type,gross_amount) VALUES ('SX-AWARD-1','WEEK2-SX-TEST','SX-BP1','customer',12.50)");
$weekViewer = $get($viewer, '/m/admin/commission-reports.php?period=WEEK2-SX-TEST&csv=period', '203.0.113.112');
$weekAdmin = $get($adminJar, '/m/admin/commission-reports.php?period=WEEK2-SX-TEST&csv=period', '203.0.113.113');
sx('#112 the viewer\'s weekly commission download carries member IDs without names; the admin\'s has both', $weekViewer['status'] === 200 && strpos($weekViewer['body'], 'SX-BP1') !== false && strpos($weekViewer['body'], 'Sx Partner') === false
    && strpos($weekAdmin['body'], 'Sx Partner') !== false, $weekViewer['status'].' '.substr($weekViewer['body'], 0, 200).' '.sx_log($roles));
@$db->query("DELETE FROM m_compensation_awards WHERE award_ref='SX-AWARD-1'");
@$db->query("DELETE FROM m_compensation_periods WHERE period_ref='WEEK2-SX-TEST'");
@$db->query("DELETE FROM m_stock_movements WHERE product_id=900777");
$db->query('DELETE FROM eshop_products WHERE product_id=900777');
$adminCleanup();

/* =====================================================================================================
 * H. Smaller ones: #104 (the address book), #115 (the email sign-up), #119 (the picture endpoint)
 * ===================================================================================================== */
/* #104 (needs the store open in the United States and Nigeria, whatever an earlier test file left; put back below) */
$countriesWere = [];
$res = $db->query("SELECT country_code,enabled FROM m_countries WHERE country_code IN ('US','NG')");
while ($res && ($c = $res->fetch_assoc())) $countriesWere[$c['country_code']] = (int)$c['enabled'];
$db->query("UPDATE m_countries SET enabled=1 WHERE country_code IN ('US','NG')");
countries_all(false, true);
$addrEmail = 'sx-recent@example.test';
$addrUid = (string)sx_scalar($db, "SELECT user_id FROM guest_registration WHERE email='{$addrEmail}'");
$addrJar = [];
$customerSignin($test, $addrEmail, 'sx-customer-password-1', '203.0.113.120', $addrJar);
$page = sx_http($test, 'GET', '/m/addresses.php', $addrJar, [], '203.0.113.120');
sx('#104 the address form asks for the country, from the countries the store is open in', $page['status'] === 200 && strpos($page['body'], 'name="country"') !== false
    && strpos($page['body'], '<option value="NG"') !== false && strpos($page['body'], '<option value="US"') !== false, $page['status'].' '.sx_log($test));
$saveAddress = static function (array $fields) use ($test, &$addrJar): array {
    $page = sx_http($test, 'GET', '/m/addresses.php', $addrJar, [], '203.0.113.120');
    return sx_http($test, 'POST', '/m/addresses.php', $addrJar, ['csrf' => sx_csrf($page['body']), 'action' => 'save', 'id' => 0, 'label' => 'Home', 'name' => 'Sx Tester', 'phone' => '08030000000'] + $fields, '203.0.113.120');
};
$r = $saveAddress(['country' => 'NG', 'line1' => '12 Admiralty Way', 'city' => 'Lekki', 'state' => 'Lagos', 'zip' => '']);
$row = $db->query("SELECT country,zip,city FROM m_addresses WHERE email='{$addrEmail}' AND line1='12 Admiralty Way'")->fetch_assoc();
sx('#104 a Nigerian address saves without a ZIP, under Nigeria', strpos($r['body'], 'Address saved.') !== false && $row === ['country' => 'NG', 'zip' => '', 'city' => 'Lekki'], json_encode($row).' '.sx_log($test));
sx('#104 the saved address shows its country', strpos($r['body'], 'Nigeria') !== false && strpos($r['body'], '12 Admiralty Way') !== false);
$r = $saveAddress(['country' => 'US', 'line1' => '1 Test Way', 'city' => 'Irving', 'state' => 'TX', 'zip' => '']);
sx('#104 a United States address still needs its ZIP', strpos($r['body'], 'Please fill in the street address, city and ZIP code.') !== false
    && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_addresses WHERE email='{$addrEmail}' AND line1='1 Test Way'") === 0);
$r = $saveAddress(['country' => 'US', 'line1' => '1 Test Way', 'city' => 'Irving', 'state' => 'TX', 'zip' => '75038']);
sx('#104 and saves under the United States with it', sx_scalar($db, "SELECT country FROM m_addresses WHERE email='{$addrEmail}' AND line1='1 Test Way'") === 'US');
$r = $saveAddress(['country' => 'NG', 'line1' => '12 Admiralty Way', 'city' => 'Ikeja', 'state' => 'Lagos', 'zip' => '']);
sx('#104 the same street in another city is a second address, not a duplicate of the first', (int)sx_scalar($db, "SELECT COUNT(*) FROM m_addresses WHERE email='{$addrEmail}' AND line1='12 Admiralty Way'") === 2);
$_SESSION['m_country'] = 'NG';                       /* a shopper in Nigeria: checkout saves the delivery address with no country field */
$savedId = address_save($addrUid, $addrEmail, ['name' => 'Sx Tester', 'line1' => '4 Checkout Close', 'city' => 'Abuja', 'state' => 'FCT', 'zip' => '', 'phone' => '08030000001']);
sx('#104 an address saved at checkout by a shopper in Nigeria is stored as Nigeria, not US', $savedId > 0 && sx_scalar($db, "SELECT country FROM m_addresses WHERE id=".(int)$savedId) === 'NG');
unset($_SESSION['m_country']);
sx('#104 a country the store is not open in is not stored: the shopper\'s own country is', address_country_code('FR') === 'US' && address_country_code('ng') === 'NG' && address_postal_required('US') && !address_postal_required('NG'));
foreach ($countriesWere as $code => $was) $db->query("UPDATE m_countries SET enabled=".(int)$was." WHERE country_code='".$db->real_escape_string($code)."'");
countries_all(false, true);

/* #115 */
$leadJar = []; $otherJar = [];
$page = sx_http($test, 'GET', '/m/login.php', $leadJar, [], '203.0.113.121');
$leadToken = sx_csrf($page['body']);
$otherToken = sx_csrf(sx_http($test, 'GET', '/m/login.php', $otherJar, [], '203.0.113.122')['body']);
sx('#115 the site\'s own sign-up forms send the visitor\'s session token', $leadToken !== '' && substr_count($page['body'], 'csrf:'.json_encode($leadToken)) >= 1, sx_log($test));
$signup = static function (string $email, string $token, array &$jar, string $ip = '203.0.113.121') use ($test): array {
    $r = sx_http($test, 'POST', '/m/lead.php', $jar, ['__json' => ['email' => $email, 'source' => 'footer', 'csrf' => $token, 'marketing_consent' => 1]], $ip);
    return [$r['status'], (array)json_decode($r['body'], true)];
};
[$status, $json] = $signup('sx-lead-none@example.test', '', $leadJar);
[$status2, $json2] = $signup('sx-lead-none@example.test', $otherToken, $leadJar);
sx('#115 a sign-up without the visitor\'s own token records nothing', $status === 403 && $status2 === 403 && empty($json['ok']) && empty($json2['ok'])
    && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_leads WHERE email='sx-lead-none@example.test'") === 0 && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_marketing_consent_events WHERE email='sx-lead-none@example.test'") === 0, $status.' '.$status2);
[$status, $json] = $signup('sx-lead-1@example.test', $leadToken, $leadJar);
sx('#115 the site\'s own form still signs a visitor up', $status === 200 && !empty($json['ok']) && consent_ok('sx-lead-1@example.test'), $status.' '.json_encode($json).' '.sx_log($test));
for ($i = 2; $i <= 8; $i++) $signup('sx-lead-'.$i.'@example.test', $leadToken, $leadJar);
[$status, $json] = $signup('sx-lead-9@example.test', $leadToken, $leadJar);
sx('#115 the ninth sign-up in an hour from one address is refused, and the message says why', $status === 429 && strpos((string)($json['error'] ?? ''), 'a lot of sign-ups from one connection') !== false
    && strpos((string)($json['error'] ?? ''), 'unavailable') === false && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_leads WHERE email='sx-lead-9@example.test'") === 0, $status.' '.json_encode($json));
[$status, $json] = $signup('sx-lead-10@example.test', $otherToken, $otherJar, '203.0.113.122');
sx('#115 a visitor at another address is not affected', $status === 200 && !empty($json['ok']));
$r = sx_http($test, 'POST', '/m/free.php', $leadJar, ['email' => 'sx-free-1@example.test', 'marketing_consent' => 1], '203.0.113.123');
sx('#115 the guide sign-up page needs the token too', strpos($r['body'], 'Your session expired') !== false && (int)sx_scalar($db, "SELECT COUNT(*) FROM m_leads WHERE email='sx-free-1@example.test'") === 0, $r['status'].' '.sx_log($test));

/* #119 */
$imgDir = sys_get_temp_dir().'/upward-product-images';
@mkdir($imgDir, 0777, true);
file_put_contents($imgDir.'/sx-pixel.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
$imgTest = sx_server(['APP_ENV' => 'test', 'UPLOAD_DIR' => '']);
$imgLive = sx_server(['APP_ENV' => 'production', 'APP_URL' => 'https://upward.example.test', 'UPLOAD_DIR' => '']);
$none = [];
$pic = sx_http($imgTest, 'GET', '/m/img.php?f=sx-pixel.png', $none);
$missing = sx_http($imgTest, 'GET', '/m/img.php?f=sx-missing.png', $none);
$livePic = sx_http($imgLive, 'GET', '/m/img.php?f=sx-pixel.png', $none);
sx('#119 with no UPLOAD_DIR set, a picture is served from the development folder instead of a fatal error', $pic['status'] === 200 && strncmp($pic['body'], "\x89PNG", 4) === 0 && $missing['status'] === 404, $pic['status'].' '.$missing['status'].' '.sx_log($imgTest));
sx('#119 on the live site with no UPLOAD_DIR the answer is a plain 404, not a crash', $livePic['status'] === 404 && sx_log($imgLive) === '', $livePic['status'].' '.sx_log($imgLive));
sx('#119 the picture endpoint calls no site-library function it has not loaded', !preg_match('/\b(app_is_production|app_env|db|esc)\s*\(/', php_strip_whitespace(__DIR__.'/../m/img.php')));   /* comments stripped */
@unlink($imgDir.'/sx-pixel.png');

/* ==== more sections are added above this line ==== */
$custCleanup();
if ($madeGuestTable) $db->query('DROP TABLE IF EXISTS guest_registration');

echo $failures === 0 ? "\nSECURITY FIX2 INTEGRATION PASS\n" : "\n{$failures} SECURITY FIX2 FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
