<?php
declare(strict_types=1);

/*
 * The customer order pages, follow-up (2026-12-03), against a real database. The guest status page (m/order-status.php)
 * is requested over HTTP from PHP's built-in server; the signed-in order page (m/order.php) runs in a child PHP process
 * with a customer session.
 *
 *  A. The five-step bar: a paid or reserved order ticks "Order received" only; "Processing" is ticked from processing on.
 *     The same on both pages.
 *  B. "Buy again" on the status page, for an order this visitor proved: a POST with the form token that puts the order's
 *     products in the bag (product and quantity only, never Smartship), skips retired products and lines with no
 *     quantity, keeps the bag's limits (20 of one product, one pack), then goes to the bag. No button, and nothing added,
 *     for reserved, canceled, refunded or returned orders, an order this visitor did not prove, or a wrong token.
 *  C. While the order is paid, processing, shipped or out for delivery the page reloads itself after two minutes, and
 *     only while it is on screen. A delivered, reserved or closed order does not.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if (strlen((string)getenv('APP_SECRET')) < 32) putenv('APP_SECRET=order-pages-followup-ci-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/auth.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/order_mail.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function opf_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.substr(trim((string)preg_replace('/\s+/', ' ', $detail)), 0, 400).']')."\n";
    if (!$ok) $failures++;
}
function opf_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function opf_scalar(mysqli $db, string $sql): mixed { $r = $db->query($sql); if (!$r) return null; $row = $r->fetch_row(); return $row[0] ?? null; }

/* ---------- the signed-in order page: a child PHP process with a customer session ---------- */
function opf_render(string $page, array $session, array $get = []): array
{
    $root = dirname(__DIR__);
    $payload = base64_encode((string)json_encode(['root' => $root, 'file' => $root.'/'.$page, 'script' => '/'.$page, 'session' => $session, 'get' => $get]));
    $code = <<<'PHP'
$s = json_decode(base64_decode($argv[1]), true);
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['SCRIPT_NAME'] = $s['script']; $_SERVER['PHP_SELF'] = $s['script']; $_SERVER['REQUEST_URI'] = $s['script'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $s['get']; $_POST = [];
require $s['root'].'/m/inc/lib.php';
foreach ($s['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($s['file']));
require $s['file'];
PHP;
    $errorFile = tempnam(sys_get_temp_dir(), 'opfr');
    $process = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-r', $code, '--', $payload],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $errorFile, 'w']], $pipes, $root, array_merge(getenv(), ['APP_ENV' => 'test']));
    if (!is_resource($process)) return ['', 'could not start php'];
    fclose($pipes[0]);
    $output = (string)stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    proc_close($process);
    $errors = (string)file_get_contents($errorFile);
    @unlink($errorFile);
    return [$output, $errors];
}

/* ---------- public pages: PHP's built-in server, one cookie jar per visitor ---------- */
$port = random_int(20601, 21300);
$serverLog = tempnam(sys_get_temp_dir(), 'opfs');
$server = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)],
    [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $serverLog, 'a']], $serverPipes, dirname(__DIR__), array_merge(getenv(), ['APP_ENV' => 'test']));
$up = false;
for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
register_shutdown_function(static function () use (&$server, $serverLog): void { if (is_resource($server)) { proc_terminate($server); proc_close($server); } @unlink($serverLog); });
/* $path is requested as given (query string included). Redirects are not followed. */
function opf_http(string $method, string $path, array &$jar, array $form = []): array
{
    global $port;
    $headers = ['Accept: text/html'];
    if ($jar) $headers[] = 'Cookie: '.implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar));
    $options = ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 60];
    if ($method === 'POST') { $headers[] = 'Content-Type: application/x-www-form-urlencoded'; $options['content'] = http_build_query($form); }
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
function opf_path(string $url): string { $p = parse_url($url); return (string)($p['path'] ?? '').(isset($p['query']) ? '?'.$p['query'] : ''); }
/* The order-status part of a page (between its own markers), so site-wide header and footer markup is not mistaken for it. */
function opf_section(string $html): string
{
    $start = strpos($html, 'id="order-status"');
    if ($start === false) return '';
    $end = strpos($html, '<!-- /order-status -->', $start);
    return $end === false ? substr($html, $start) : substr($html, $start, $end - $start);
}
/* The steps of the five-step bar that are ticked, in order. */
function opf_ticked(string $html): array
{
    preg_match_all('~<div class="n (done)?\s*"><div class="dot">(?:&#10003;)?</div>([^<]+)</div>~', $html, $m, PREG_SET_ORDER);
    $ticked = [];
    foreach ($m as $node) if (($node[1] ?? '') === 'done') $ticked[] = trim($node[2]);
    return $ticked;
}
function opf_csrf(string $html): string { return preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : ''; }
/* What the web server keeps in this visitor's session (sessions live in m_sessions). */
function opf_session(mysqli $db, array $jar): array
{
    $id = (string)($jar['upward_session'] ?? '');
    $data = $id === '' ? '' : (string)opf_scalar($db, "SELECT data FROM m_sessions WHERE id='".$db->real_escape_string($id)."'");
    if ($data === '') return [];
    if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
    $saved = $_SESSION; $_SESSION = [];
    $ok = session_decode($data);
    $state = $_SESSION; $_SESSION = $saved;
    return $ok ? $state : [];
}
opf_check('the test web server is running', $up);

/* ---------- fixtures: products ---------- */
const OPF_DAILY = 940101; const OPF_SECOND = 940102; const OPF_RETIRED = 940103; const OPF_ZERO = 940104; const OPF_PACK_ONE = 940105; const OPF_PACK_TWO = 940106;
$productIds = implode(',', [OPF_DAILY, OPF_SECOND, OPF_RETIRED, OPF_ZERO, OPF_PACK_ONE, OPF_PACK_TWO]);
opf_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) opf_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");

/* ---------- fixtures: a customer account for the signed-in page ---------- */
$madeGuestTable = (int)opf_scalar($db, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='guest_registration'") === 0;
opf_sql($db, "CREATE TABLE IF NOT EXISTS guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, ref_id VARCHAR(110) NOT NULL DEFAULT '', nom_id VARCHAR(110) NOT NULL DEFAULT '',
  username VARCHAR(190) NOT NULL DEFAULT '', password VARCHAR(255) NOT NULL, first_name VARCHAR(80) NOT NULL DEFAULT '', last_name VARCHAR(80) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, telephone VARCHAR(60) NOT NULL DEFAULT '',
  admin_status VARCHAR(8) NOT NULL DEFAULT '0', user_status VARCHAR(8) NOT NULL DEFAULT '0', registration_date DATETIME NULL, reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront', dob DATE NULL,
  phone VARCHAR(32) NOT NULL DEFAULT '', phone_verified_at DATETIME NULL, UNIQUE KEY uq_guest_user_id (user_id), UNIQUE KEY uq_guest_email (email)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
/* an earlier test in the suite may leave this table behind with a plain id column: make it auto-numbered again */
$guestHave = []; $guestIdAuto = true; $guestCols = $db->query('SHOW COLUMNS FROM guest_registration');
while ($guestCols && ($guestCol = $guestCols->fetch_assoc())) { $guestHave[$guestCol['Field']] = true; if ($guestCol['Field'] === 'id') $guestIdAuto = stripos((string)$guestCol['Extra'], 'auto_increment') !== false; }
if (!$guestIdAuto) opf_sql($db, 'ALTER TABLE guest_registration MODIFY id BIGINT NOT NULL AUTO_INCREMENT');
foreach (['username' => "VARCHAR(190) NOT NULL DEFAULT ''", 'password' => "VARCHAR(255) NOT NULL DEFAULT ''", 'first_name' => "VARCHAR(80) NOT NULL DEFAULT ''", 'last_name' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) {
    if (!isset($guestHave[$col])) opf_sql($db, "ALTER TABLE guest_registration ADD COLUMN `{$col}` {$def}");
}
$customerId = 'OPF-CUST-1';
$customerEmail = 'opf-customer@example.test';
$customerHash = password_hash('opf-customer-password-1', PASSWORD_BCRYPT, ['cost' => 4]);

/* ---------- fixtures: orders ---------- */
$guestEmail = 'opf-guest@example.test';
$otherEmail = 'opf-other@example.test';
$refs = ['paid' => 'UP-0PF00001', 'processing' => 'UP-0PF00002', 'shipped' => 'UP-0PF00003', 'out_for_delivery' => 'UP-0PF00004', 'delivered' => 'UP-0PF00005',
    'reserved' => 'UP-0PF00006', 'cancelled' => 'UP-0PF00007', 'refunded' => 'UP-0PF00008', 'returned' => 'UP-0PF00009',
    'pack_one' => 'UP-0PF00010', 'pack_two' => 'UP-0PF00011', 'other' => 'UP-0PF00012', 'retired' => 'UP-0PF00013',
    'mine_paid' => 'UP-0PF00014', 'mine_processing' => 'UP-0PF00015', 'mine_reserved' => 'UP-0PF00016'];
$refList = "'".implode("','", $refs)."'";
$cleanup = static function () use ($db, $refList, $productIds, $guestEmail, $otherEmail, $customerId, $customerEmail): void {
    @$db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref IN ({$refList})) x)");
    foreach (['m_order_state_events', 'm_fulfillment_actions', 'm_return_authorizations', 'm_bank_transfer_orders'] as $table) @$db->query("DELETE FROM {$table} WHERE order_ref IN ({$refList})");
    @$db->query("DELETE FROM m_orders WHERE ref IN ({$refList})");
    @$db->query("DELETE FROM m_email_queue WHERE to_email IN ('{$guestEmail}','{$otherEmail}','{$customerEmail}')");
    @$db->query("DELETE FROM m_catalog_publications WHERE product_id IN ({$productIds})");
    @$db->query("DELETE FROM eshop_products WHERE product_id IN ({$productIds})");
    @$db->query("DELETE FROM guest_registration WHERE user_id='{$customerId}' OR email='{$customerEmail}'");
    @$db->query("DELETE FROM m_rate WHERE rkey LIKE 'order-status:%'");
    @$db->query("DELETE FROM m_sessions WHERE data LIKE '%UP-0PF000%'");
};
$cleanup();
opf_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
 (".OPF_DAILY.",'OPF Daily Bottle',30.00,25.00,25,25,200,'','A daily bottle.','Heart & Circulation','1','OPF-DAILY',0,0,0),
 (".OPF_SECOND.",'OPF Second Bottle',30.00,25.00,25,25,200,'','A second bottle.','Antioxidant Support','1','OPF-SECOND',0,0,0),
 (".OPF_RETIRED.",'OPF Retired Bottle',30.00,25.00,25,25,200,'','No longer sold.','Antioxidant Support','0','OPF-RETIRED',0,0,0),
 (".OPF_ZERO.",'OPF Zero Line Bottle',30.00,25.00,25,25,200,'','On sale, but the order line had no quantity.','Antioxidant Support','1','OPF-ZERO',0,0,0),
 (".OPF_PACK_ONE.",'OPF Pack One',80.00,70.00,75,75,20,'','A pack.','Packs','1','OPF-PACK-ONE',1,75,0),
 (".OPF_PACK_TWO.",'OPF Pack Two',80.00,70.00,75,75,20,'','Another pack.','Packs','1','OPF-PACK-TWO',1,75,0)");
if (function_exists('catalog_publications')) catalog_publications(true);
$stmt = $db->prepare("INSERT INTO guest_registration (user_id,username,password,first_name,last_name,email) VALUES (?,?,?,'Opal','Tester',?)");
$stmt->bind_param('ssss', $customerId, $customerEmail, $customerHash, $customerEmail);
opf_check('the fixture: a customer account', $stmt->execute(), $db->error);

$insert = static function (string $ref, string $status, array $lines, string $email, string $userId = '') use ($db): int {
    $payment = $status === 'reserved' ? 'unpaid' : 'captured';
    $captured = $payment === 'captured' ? 47500.0 : 0.0;
    $stage = in_array($status, ['shipped', 'out_for_delivery', 'delivered'], true) ? $status : 'unassigned';
    $address = '14 Palm Close, Ikeja Lagos 100271, Nigeria';
    $stmt = $db->prepare("INSERT INTO m_orders (ref,user_id,email,name,phone,address,subtotal,shipping,total,currency,amount_expected,amount_captured,status,payment_status,payment_provider,fulfillment_stage,fulfillment_location,country_code,ship_country,ship_state,stock_applied)
        VALUES (?,?,?,'Ada Repeat','+2348012345678',?,45000,2500,47500,'NGN',47500,?,?,?,'bank_transfer',?,'','NG','NG','Lagos',0)");
    $stmt->bind_param('ssssdsss', $ref, $userId, $email, $address, $captured, $status, $payment, $stage);
    if (!$stmt->execute()) throw new RuntimeException('order fixture failed: '.$db->error);
    $id = (int)$db->insert_id;
    foreach ($lines as [$productId, $name, $qty, $isSub]) {
        $item = $db->prepare('INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_sub) VALUES (?,?,?,?,15000,?)');
        $item->bind_param('iisii', $id, $productId, $name, $qty, $isSub);
        if (!$item->execute()) throw new RuntimeException('order item fixture failed: '.$db->error);
    }
    return $id;
};
$daily = [OPF_DAILY, 'OPF Daily Bottle', 1, 0];
/* the paid order: a Smartship line of two, a one-time line, a retired product, and a line with no quantity */
$paidId = $insert($refs['paid'], 'paid', [[OPF_DAILY, 'OPF Daily Bottle', 2, 1], [OPF_SECOND, 'OPF Second Bottle', 1, 0], [OPF_RETIRED, 'OPF Retired Bottle', 1, 0], [OPF_ZERO, 'OPF Zero Line Bottle', 0, 0]], $guestEmail);
foreach (['processing', 'shipped', 'out_for_delivery', 'delivered', 'reserved', 'cancelled', 'refunded', 'returned'] as $status) $insert($refs[$status], $status, [$daily], $guestEmail);
$insert($refs['pack_one'], 'delivered', [[OPF_PACK_ONE, 'OPF Pack One', 2, 0]], $guestEmail);
$insert($refs['pack_two'], 'delivered', [[OPF_PACK_TWO, 'OPF Pack Two', 3, 0], [OPF_DAILY, 'OPF Daily Bottle', 25, 0]], $guestEmail);
$insert($refs['other'], 'delivered', [$daily], $otherEmail);
$insert($refs['retired'], 'delivered', [[OPF_RETIRED, 'OPF Retired Bottle', 1, 0]], $guestEmail);
foreach (['mine_paid' => 'paid', 'mine_processing' => 'processing', 'mine_reserved' => 'reserved'] as $key => $status) $insert($refs[$key], $status, [$daily], $customerEmail, $customerId);

/* Open an order the way a guest does: the signed link from an email, which proves it to this visitor's session. */
$open = static function (string $ref, array &$jar): array {
    $first = opf_http('GET', opf_path(order_status_link($ref)), $jar);
    $view = opf_http('GET', $first['location'] !== '' ? opf_path($first['location']) : '/m/order-status.php', $jar);
    return $view + ['opened' => $first['status'] === 303];
};
$views = [];
foreach (['paid', 'processing', 'shipped', 'out_for_delivery', 'delivered', 'reserved', 'cancelled', 'refunded', 'returned', 'retired'] as $key) { $jar = []; $views[$key] = $open($refs[$key], $jar); }
opf_check('every fixture order opens on the status page from its signed link', !array_filter($views, static fn(array $v): bool => !$v['opened'] || $v['status'] !== 200 || opf_section($v['body']) === ''),
    implode(' ', array_map(static fn($k, $v) => $k.':'.$v['status'], array_keys($views), $views)));

/* ================= A. the five-step bar ================= */
$steps = ['Order received', 'Processing', 'Shipped', 'Out for delivery', 'Delivered'];
$expect = ['paid' => 1, 'reserved' => 1, 'processing' => 2, 'shipped' => 3, 'out_for_delivery' => 4, 'delivered' => 5];
foreach ($expect as $key => $count) {
    $got = opf_ticked(opf_section($views[$key]['body']));
    opf_check('status page, '.str_replace('_', ' ', $key).' order: ticks '.implode(', ', array_slice($steps, 0, $count)), $got === array_slice($steps, 0, $count), implode(', ', $got));
}
opf_check('status page: a paid order shows the five steps with "Processing" not ticked yet', count(opf_ticked(opf_section($views['paid']['body']))) === 1
    && preg_match('~class="n done"><div class="dot">&#10003;</div>Order received</div>\s*<div class="n "><div class="dot"></div>Processing</div>~', opf_section($views['paid']['body'])) === 1);
opf_check('status page: a closed order shows no steps', opf_ticked(opf_section($views['cancelled']['body'])) === [] && str_contains(opf_section($views['cancelled']['body']), 'This order was canceled'));

$customer = ['m_uid' => $customerId, 'customerr_id' => $customerId, 'login_time' => time(), 'm_last_seen' => time(), 'm_pwfp' => auth_password_fingerprint($customerHash), 'm_csrf' => 'opf-customer-csrf'];
$orderErrors = '';
foreach (['mine_paid' => 1, 'mine_reserved' => 1, 'mine_processing' => 2] as $key => $count) {
    [$html, $err] = opf_render('m/order.php', $customer, ['ref' => $refs[$key]]);
    $orderErrors .= $err;
    $got = opf_ticked($html);
    opf_check('signed-in order page, '.str_replace('mine_', '', $key).' order: ticks '.implode(', ', array_slice($steps, 0, $count)), str_contains($html, 'Order details') && $got === array_slice($steps, 0, $count), implode(', ', $got).' '.substr($err, 0, 300));
}

/* ================= B. Buy again ================= */
$hasButton = static function (array $view): bool { $s = opf_section($view['body']); return str_contains($s, 'name="act" value="buy_again"') && str_contains($s, '>Buy again</button>'); };
foreach (['paid', 'processing', 'shipped', 'out_for_delivery', 'delivered'] as $key) opf_check('"Buy again" is offered on a '.str_replace('_', ' ', $key).' order', $hasButton($views[$key]));
foreach (['reserved', 'cancelled', 'refunded', 'returned'] as $key) opf_check('no "Buy again" on a '.$key.' order', !$hasButton($views[$key]) && !str_contains($views[$key]['body'], 'buy_again'));
opf_check('no "Buy again" when nothing on the order is sold any more', !$hasButton($views['retired']) && !str_contains($views['retired']['body'], 'buy_again'));
$paidBody = $views['paid']['body'];
$paidForm = preg_match('~<form class="ord-buy-again" method="post" action="/m/order-status\.php">(.*?)</form>~s', opf_section($paidBody), $fm) ? $fm[1] : '';
opf_check('the button is a POST form with the session token and this order number', $paidForm !== '' && preg_match('/name="csrf" value="[a-f0-9]{32}"/', $paidForm) === 1 && str_contains($paidForm, 'name="ref" value="'.$refs['paid'].'"'));
opf_check('the button sits in the order\'s own section, once, and not in the site header', substr_count($paidBody, 'value="buy_again"') === 1 && !str_contains((string)substr($paidBody, 0, (int)strpos($paidBody, 'id="order-status"')), 'buy_again'));
opf_check('the status page has no link to the signed-in reorder, which can switch Smartship on', !str_contains($paidBody, 'reorder.php'));

/* a visitor who proved the paid order */
$buyer = [];
$buyerView = $open($refs['paid'], $buyer);
$token = opf_csrf(opf_section($buyerView['body']));
$wrongToken = opf_http('POST', '/m/order-status.php', $buyer, ['csrf' => 'not-the-token', 'act' => 'buy_again', 'ref' => $refs['paid']]);
opf_check('a wrong form token adds nothing and goes back to the order', $wrongToken['status'] === 303 && str_contains($wrongToken['location'], '/m/order-status.php?o='.$refs['paid']) && empty(opf_session($db, $buyer)['mcart']), $wrongToken['status'].' '.$wrongToken['location']);
$notProved = opf_http('POST', '/m/order-status.php', $buyer, ['csrf' => $token, 'act' => 'buy_again', 'ref' => $refs['other']]);
opf_check('an order this visitor has not proved adds nothing, even with the right token', $notProved['status'] === 303 && !str_contains($notProved['location'], 'cart.php') && empty(opf_session($db, $buyer)['mcart']), $notProved['status'].' '.$notProved['location']);
$asGet = opf_http('GET', '/m/order-status.php?o='.$refs['paid'].'&act=buy_again&ref='.$refs['paid'].'&csrf='.$token, $buyer);
opf_check('a link (GET) adds nothing', $asGet['status'] === 200 && empty(opf_session($db, $buyer)['mcart']), (string)$asGet['status']);
$orderBefore = $db->query("SELECT status,payment_status,total,(SELECT COUNT(*) FROM m_order_items WHERE order_id={$paidId}) AS item_lines FROM m_orders WHERE id={$paidId}")->fetch_assoc();
$bought = opf_http('POST', '/m/order-status.php', $buyer, ['csrf' => $token, 'act' => 'buy_again', 'ref' => $refs['paid']]);
$state = opf_session($db, $buyer);
$bag = array_map('intval', (array)($state['mcart'] ?? []));
ksort($bag);
opf_check('"Buy again" goes to the bag', $bought['status'] === 303 && $bought['location'] === '/m/cart.php', $bought['status'].' '.$bought['location']);
opf_check('the bag holds the order\'s products at the order\'s quantities', $bag === [OPF_DAILY => 2, OPF_SECOND => 1], json_encode($bag));
opf_check('a retired product and a line with no quantity are left out', !isset($bag[OPF_RETIRED]) && !isset($bag[OPF_ZERO]));
opf_check('a Smartship line comes back one-time: nothing Smartship is set', !array_key_exists('msub', $state) || $state['msub'] === [], json_encode($state['msub'] ?? null));
opf_check('the visitor can still see the order after buying again', isset($state['m_order_status'][$refs['paid']]));
$orderAfter = $db->query("SELECT status,payment_status,total,(SELECT COUNT(*) FROM m_order_items WHERE order_id={$paidId}) AS item_lines FROM m_orders WHERE id={$paidId}")->fetch_assoc();
opf_check('the order itself is not changed', $orderBefore == $orderAfter && ($orderAfter['status'] ?? '') === 'paid', json_encode([$orderBefore, $orderAfter]));
$cartPage = opf_http('GET', '/m/cart.php', $buyer);
/* the bag's own lines only: the page also suggests other bottles beside the bag */
preg_match_all('~<div class="citem">(.*?)class="citem-rm"~s', $cartPage['body'], $cartLines);
$cartNames = array_map(static fn(string $line): string => preg_match('~<div class="nm">([^<]+)</div>~', $line, $nm) ? $nm[1] : '', $cartLines[1] ?? []);
sort($cartNames);
opf_check('the bag page lists both bottles, one-time, and nothing else', $cartPage['status'] === 200 && $cartNames === ['OPF Daily Bottle', 'OPF Second Bottle'] && !str_contains(implode('', $cartLines[1] ?? []), 'class="subtag"'),
    $cartPage['status'].' '.json_encode($cartNames));
$again = opf_http('POST', '/m/order-status.php', $buyer, ['csrf' => $token, 'act' => 'buy_again', 'ref' => $refs['paid']]);
$bag = array_map('intval', (array)(opf_session($db, $buyer)['mcart'] ?? []));
opf_check('buying again a second time adds to what is in the bag', $again['location'] === '/m/cart.php' && ($bag[OPF_DAILY] ?? 0) === 4 && ($bag[OPF_SECOND] ?? 0) === 1 + 1, json_encode($bag));

/* closed and unpaid orders, proved by the same visitor */
$closedJar = [];
foreach (['reserved', 'cancelled', 'refunded', 'returned'] as $key) {
    $view = $open($refs[$key], $closedJar);
    $posted = opf_http('POST', '/m/order-status.php', $closedJar, ['csrf' => opf_csrf($view['body']), 'act' => 'buy_again', 'ref' => $refs[$key]]);
    opf_check('a hand-made "Buy again" on a '.$key.' order adds nothing', $posted['status'] === 303 && !str_contains($posted['location'], 'cart.php') && empty(opf_session($db, $closedJar)['mcart']), $posted['status'].' '.$posted['location']);
}

/* the bag's limits: one pack per bag, at quantity one; up to 20 of one product */
$packJar = [];
$packView = $open($refs['pack_one'], $packJar);
$packToken = opf_csrf(opf_section($packView['body']));
opf_http('POST', '/m/order-status.php', $packJar, ['csrf' => $packToken, 'act' => 'buy_again', 'ref' => $refs['pack_one']]);
$bag = array_map('intval', (array)(opf_session($db, $packJar)['mcart'] ?? []));
opf_check('a pack goes in at quantity one, whatever the order had', $bag === [OPF_PACK_ONE => 1], json_encode($bag));
$open($refs['pack_two'], $packJar);
opf_http('POST', '/m/order-status.php', $packJar, ['csrf' => $packToken, 'act' => 'buy_again', 'ref' => $refs['pack_two']]);
$bag = array_map('intval', (array)(opf_session($db, $packJar)['mcart'] ?? []));
ksort($bag);
opf_check('a second pack takes the place of the first, and 25 of one bottle is capped at 20', $bag === [OPF_DAILY => 20, OPF_PACK_TWO => 1], json_encode($bag));

/* ================= C. the page refreshes itself while the order is on its way ================= */
$refreshes = static fn(array $view): bool => str_contains($view['body'], '<script id="order-status-refresh">');
foreach (['paid', 'processing', 'shipped', 'out_for_delivery'] as $key) opf_check('a '.str_replace('_', ' ', $key).' order reloads itself', $refreshes($views[$key]));
foreach (['delivered', 'reserved', 'cancelled', 'refunded', 'returned'] as $key) opf_check('a '.$key.' order does not reload itself', !$refreshes($views[$key]));
$script = preg_match('~<script id="order-status-refresh">(.*?)</script>~s', $views['shipped']['body'], $sm) ? $sm[1] : '';
opf_check('it reloads after 120 seconds, and only while the page is on screen', str_contains($script, '120*1000') && str_contains($script, 'location.reload()') && str_contains($script, "document.visibilityState!=='hidden'") && str_contains($script, 'visibilitychange'), $script);
$lookupJar = [];
$lookup = opf_http('GET', '/m/order-status.php', $lookupJar);
opf_check('the lookup form does not reload itself', $lookup['status'] === 200 && str_contains($lookup['body'], 'name="email"') && !$refreshes($lookup));

/* ================= the existing lookup form still works beside the new button ================= */
$lookupJar = [];
$form = opf_http('GET', '/m/order-status.php', $lookupJar);
$found = opf_http('POST', '/m/order-status.php', $lookupJar, ['csrf' => opf_csrf($form['body']), 'order' => $refs['delivered'], 'email' => $guestEmail]);
opf_check('the order number and email lookup still opens the order', $found['status'] === 303 && str_contains($found['location'], '/m/order-status.php?o='.$refs['delivered']), $found['status'].' '.$found['location']);

$serverErrors = is_file($serverLog) ? (string)file_get_contents($serverLog) : '';
$noise = [];
foreach (preg_split('/\R/', $serverErrors."\n".$orderErrors) as $line) {
    if (preg_match('/PHP (Fatal|Parse) error|Uncaught/', $line) || (preg_match('/PHP (Warning|Notice|Deprecated)/', $line) && preg_match('~(order-status\.php|m/order\.php|m/cart\.php)~', $line))) $noise[] = $line;
}
opf_check('no page raised a PHP error, and the order pages raised no warning or notice', !$noise, implode(' | ', array_slice($noise, 0, 3)));

$cleanup();
if ($madeGuestTable) $db->query('DROP TABLE IF EXISTS guest_registration');
if (session_status() === PHP_SESSION_ACTIVE) session_abort();
echo $failures === 0 ? "\nORDER PAGES FOLLOW-UP INTEGRATION PASS\n" : "\n{$failures} ORDER PAGES FOLLOW-UP FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
