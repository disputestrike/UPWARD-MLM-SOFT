<?php
declare(strict_types=1);

/*
 * Operations follow-ups (2026-12-03), against a real database:
 *
 *  A. A Nigerian order that ships, goes out for delivery or is delivered gets a text, once per event, only when texts
 *     really go out (SMS_PROVIDER=termii and TERMII_API_KEY). The text fits one SMS, carries the plain order-status
 *     address and never the signed link, and a failed text neither undoes the status change nor stops the email.
 *     Every text in this test goes to a stand-in Termii on 127.0.0.1 (TERMII_BASE_URL), never the real one.
 *  B. A stockist is told the pickup code went "by SMS" only when a text really went out; sms_send() still returns
 *     true for the log driver.
 *  C. The Launch checklist has a "Text messages (Nigeria)" row: a warning, not a blocker.
 *  D. Admin > Orders shows a returned order's status in the status box instead of an empty box.
 *  E. The dashboard shows "Waiting to ship" to the people who ship orders, and not to viewers or stockists.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if (strlen((string)getenv('APP_SECRET')) < 32) putenv('APP_SECRET=ops-sms-followup-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');
foreach (['SMS_PROVIDER', 'TERMII_API_KEY', 'TERMII_BASE_URL', 'TERMII_SENDER_ID'] as $smsVar) putenv($smsVar);
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/order_mail.php';
require_once __DIR__.'/../m/inc/sms.php';
require_once __DIR__.'/../m/inc/stockists.php';
require_once __DIR__.'/../m/inc/launch.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function os_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.substr(trim((string)preg_replace('/\s+/', ' ', $detail)), 0, 500).']')."\n";
    if (!$ok) $failures++;
}
function os_order(mysqli $db, string $ref): array { $r = $db->query("SELECT * FROM m_orders WHERE ref='".$db->real_escape_string($ref)."'"); return ($r ? $r->fetch_assoc() : null) ?: []; }
function os_scalar(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row[0] ?? null; }
function os_sms(mysqli $db, string $phone): array
{
    $stmt = $db->prepare('SELECT purpose,provider,status,provider_ref,error,message_redacted FROM m_sms_log WHERE phone=? ORDER BY id');
    $stmt->bind_param('s', $phone); $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
function os_mail_count(mysqli $db, string $email, string $like): int
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM m_email_queue WHERE to_email=? AND subject LIKE ?');
    $stmt->bind_param('ss', $email, $like); $stmt->execute();
    return (int)$stmt->get_result()->fetch_row()[0];
}

/* ---------- the stand-in Termii: PHP's built-in server with a router that records each request ---------- */
$fakeLog = (string)tempnam(sys_get_temp_dir(), 'ftrm');
$fakeErr = (string)tempnam(sys_get_temp_dir(), 'ftre');
$router = sys_get_temp_dir().'/ops-sms-stand-in-termii-'.bin2hex(random_bytes(4)).'.php';
file_put_contents($router, <<<'PHP'
<?php
$body = (string)file_get_contents('php://input');
$data = json_decode($body, true);
file_put_contents((string)getenv('FAKE_TERMII_LOG'), json_encode(['path' => (string)parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH), 'method' => (string)$_SERVER['REQUEST_METHOD'], 'body' => is_array($data) ? $data : $body])."\n", FILE_APPEND | LOCK_EX);
header('Content-Type: application/json');
if (is_array($data) && ($data['to'] ?? '') === '+2348055500099') { http_response_code(500); echo json_encode(['message' => 'Stand-in failure']); return true; }
echo json_encode(['message_id' => 'stand-in-'.bin2hex(random_bytes(4)), 'message' => 'Successfully Sent', 'balance' => 100, 'user' => 'Stand-in']);
return true;
PHP);
$fakePort = random_int(21301, 22000);
$fake = proc_open([PHP_BINARY, '-S', '127.0.0.1:'.$fakePort, $router], [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $fakeErr, 'a']],
    $fakePipes, sys_get_temp_dir(), array_merge(getenv(), ['FAKE_TERMII_LOG' => $fakeLog]));
$fakeUp = false;
for ($i = 0; $i < 60 && !$fakeUp; $i++) { $socket = @fsockopen('127.0.0.1', $fakePort, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $fakeUp = true; } else usleep(100000); }
function os_fake(string $to = ''): array
{
    global $fakeLog;
    $rows = [];
    foreach (file($fakeLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $row = json_decode($line, true);
        if (is_array($row) && ($to === '' || (is_array($row['body']) && ($row['body']['to'] ?? '') === $to))) $rows[] = $row;
    }
    return $rows;
}
$termiiEnv = ['SMS_PROVIDER' => 'termii', 'TERMII_API_KEY' => 'stand-in-key-not-real', 'TERMII_BASE_URL' => 'http://127.0.0.1:'.$fakePort];
/* the SMS settings of this process, for functions called here rather than in a page */
function os_sms_env(array $env): void
{
    foreach (['SMS_PROVIDER', 'TERMII_API_KEY', 'TERMII_BASE_URL'] as $name) putenv(isset($env[$name]) ? $name.'='.$env[$name] : $name);
}

/* ---------- admin pages: a child PHP process with an operator session ---------- */
$csrf = 'ops-sms-followup-test-csrf';
$hash = password_hash('ops-sms-operator', PASSWORD_BCRYPT, ['cost' => 4]);
$operatorsJson = (string)json_encode([
    ['id' => 'OP-OS-ADMIN', 'email' => 'op-os-admin@example.test', 'password_hash' => $hash, 'role' => 'admin'],
    ['id' => 'OP-OS-SHIP', 'email' => 'op-os-ship@example.test', 'password_hash' => $hash, 'role' => 'fulfilment'],
    ['id' => 'OP-OS-VIEW', 'email' => 'op-os-view@example.test', 'password_hash' => $hash, 'role' => 'viewer'],
    ['id' => 'OP-OS-DEPOT', 'email' => 'op-os-depot@example.test', 'password_hash' => $hash, 'role' => 'stockist', 'warehouse_scope' => 'OS-DEPOT'],
], JSON_UNESCAPED_SLASHES);
function os_render(string $page, array $session, array $options = []): array
{
    global $operatorsJson;
    $root = dirname(__DIR__);
    $payload = base64_encode((string)json_encode(['root' => $root, 'file' => $root.'/'.$page, 'script' => '/'.$page, 'session' => $session,
        'get' => $options['get'] ?? [], 'post' => $options['post'] ?? [], 'method' => isset($options['post']) ? 'POST' : 'GET']));
    $code = <<<'PHP'
$s = json_decode(base64_decode($argv[1]), true);
$_SERVER['REQUEST_METHOD'] = $s['method']; $_SERVER['SCRIPT_NAME'] = $s['script']; $_SERVER['PHP_SELF'] = $s['script']; $_SERVER['REQUEST_URI'] = $s['script'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
$_GET = $s['get']; $_POST = $s['post'];
require $s['root'].'/m/inc/lib.php';
foreach ($s['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($s['file']));
require $s['file'];
PHP;
    $env = getenv();
    foreach (['SMS_PROVIDER', 'TERMII_API_KEY', 'TERMII_BASE_URL'] as $name) unset($env[$name]);
    $env = array_merge($env, ['APP_ENV' => 'test', 'ADMIN_OPERATORS_JSON' => $operatorsJson], $options['env'] ?? []);
    $errorFile = (string)tempnam(sys_get_temp_dir(), 'ossr');
    $process = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-r', $code, '--', $payload],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $errorFile, 'w']], $pipes, $root, $env);
    if (!is_resource($process)) return ['', 'could not start php'];
    fclose($pipes[0]);
    $output = (string)stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    proc_close($process);
    $errors = (string)file_get_contents($errorFile);
    @unlink($errorFile);
    return [$output, $errors];
}
$session = static fn(string $id, string $role): array => ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $id,
    'm_admin_role' => $role, 'm_admin_email' => strtolower($id).'@example.test', 'm_admin_session_version' => 1, 'm_csrf' => $csrf];
$admin = $session('OP-OS-ADMIN', 'admin');
function os_alert(string $html): string { return preg_match('~<div class="auth-alert[^"]*"[^>]*>(.*?)</div>~s', $html, $m) ? html_entity_decode(strip_tags($m[1]), ENT_QUOTES) : ''; }

/* ---------- public pages: PHP's built-in server ---------- */
$port = random_int(20601, 21300);
$serverLog = (string)tempnam(sys_get_temp_dir(), 'ossv');
$server = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)],
    [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $serverLog, 'a']], $serverPipes, dirname(__DIR__), array_merge(getenv(), ['APP_ENV' => 'test']));
$up = false;
for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
register_shutdown_function(static function () use (&$server, &$fake, $serverLog, $fakeLog, $fakeErr, $router): void {
    foreach ([$server, $fake] as $process) if (is_resource($process)) { proc_terminate($process); proc_close($process); }
    foreach ([$serverLog, $fakeLog, $fakeErr, $router] as $file) @unlink($file);
});
function os_http(string $path): array
{
    global $port;
    $context = stream_context_create(['http' => ['method' => 'GET', 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 60, 'header' => "Accept: text/html\r\n"]]);
    $body = @file_get_contents('http://127.0.0.1:'.$port.$path, false, $context);
    $lines = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
    $status = 0;
    foreach ($lines as $line) if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $status = (int)$m[1];
    return ['status' => $status, 'body' => (string)$body];
}
os_check('the test web server and the stand-in Termii are running', $up && $fakeUp);

/* ---------- fixtures ---------- */
$email = 'ops-sms@example.test';
$handoverEmail = 'ops-sms-handover@example.test';
$refs = ['off' => 'UP-5M5F0001', 'ng' => 'UP-5M5F0002', 'fail' => 'UP-5M5F0003', 'us' => 'UP-5M5F0004', 'nophone' => 'UP-5M5F0005',
    'shipng' => 'UP-5M5F0006', 'shipus' => 'UP-5M5F0007', 'returned' => 'UP-5M5F0008',
    'w1' => 'UP-5M5FW001', 'w2' => 'UP-5M5FW002', 'w3' => 'UP-5M5FW003', 'w4' => 'UP-5M5FW004', 'w5' => 'UP-5M5FW005'];
$phones = ['off' => '+2348055500010', 'ng' => '+2348055500001', 'fail' => '+2348055500099', 'us' => '+12145550100', 'shipng' => '+2348055500002',
    'shipus' => '+2348055500005', 'returned' => '+2348055500004', 'handover' => '+2348055500003'];
$refList = "'".implode("','", $refs)."'";
$phoneList = "'".implode("','", $phones)."'";
$cleanup = static function () use ($db, $refList, $phoneList, $email, $handoverEmail): void {
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref IN ({$refList})) x)");
    foreach (['m_order_state_events', 'm_fulfillment_actions'] as $table) $db->query("DELETE FROM {$table} WHERE order_ref IN ({$refList})");
    $db->query("DELETE FROM m_orders WHERE ref IN ({$refList})");
    $db->query("DELETE FROM m_email_queue WHERE to_email IN ('{$email}','{$handoverEmail}')");
    $db->query("DELETE FROM m_sms_log WHERE phone IN ({$phoneList})");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE 'order-status:%'");
};
$cleanup();
$insert = static function (string $ref, string $status, string $payment, string $phone, string $country, string $shipCountry) use ($db, $email): int {
    $currency = $country === 'NG' ? 'NGN' : 'USD'; $state = $shipCountry === 'NG' ? 'Lagos' : 'TX';
    $captured = in_array($payment, ['captured', 'partially_refunded', 'refunded'], true) ? 47500.0 : 0.0;
    $stage = in_array($status, ['shipped', 'out_for_delivery', 'delivered', 'returned'], true) ? $status : ($status === 'processing' ? 'packed' : 'unassigned');
    $name = 'Ops Sms '.substr($ref, -4); $address = '14 Palm Close, Ikeja Lagos 100271, Nigeria'; $location = ''; $carrier = ''; $tracking = '';
    $stmt = $db->prepare("INSERT INTO m_orders (ref,email,name,phone,address,subtotal,shipping,total,currency,amount_expected,amount_captured,status,payment_status,payment_provider,fulfillment_stage,fulfillment_location,country_code,ship_country,ship_state,stock_applied,carrier,tracking_number)
        VALUES (?,?,?,?,?,45000,2500,47500,?,47500,?,?,?,'bank_transfer',?,?,?,?,?,0,?,?)");
    $stmt->bind_param('ssssssdsssssssss', $ref, $email, $name, $phone, $address, $currency, $captured, $status, $payment, $stage, $location, $country, $shipCountry, $state, $carrier, $tracking);
    if (!$stmt->execute()) throw new RuntimeException('order fixture failed: '.$stmt->error);
    return (int)$db->insert_id;
};
$ids = [];
$ids['off'] = $insert($refs['off'], 'processing', 'captured', '0805 550 0010', 'NG', 'NG');
$ids['ng'] = $insert($refs['ng'], 'processing', 'captured', '+234 805 550 0001', 'NG', 'NG');
$ids['fail'] = $insert($refs['fail'], 'processing', 'captured', '+2348055500099', 'NG', 'NG');
$ids['us'] = $insert($refs['us'], 'processing', 'captured', '+1 214 555 0100', 'US', 'US');
$ids['nophone'] = $insert($refs['nophone'], 'processing', 'captured', '', 'NG', 'NG');
$ids['shipng'] = $insert($refs['shipng'], 'processing', 'captured', '08055500002', 'US', 'NG');
$ids['shipus'] = $insert($refs['shipus'], 'processing', 'captured', '08055500005', 'NG', 'US');
$ids['returned'] = $insert($refs['returned'], 'returned', 'captured', '08055500004', 'NG', 'NG');
$base = rtrim(canonical_base_url(), '/');
$statusPage = $base.'/m/order-status.php';
$post = static fn(string $key, string $status, string $carrier = 'GIG', string $tracking = ''): array => ['get' => ['id' => $refs[$key]],
    'post' => ['csrf' => $csrf, 'act' => 'status', 'oid' => (string)$ids[$key], 'status' => $status, 'carrier' => $carrier, 'tracking_number' => $tracking !== '' ? $tracking : 'GIG'.substr($refs[$key], -4).'77']];

/* ================= A. the text itself ================= */
$shipText = order_shipment_sms_text(['ref' => $refs['ng'], 'carrier' => 'GIG', 'tracking_number' => 'GIG55500001'], 'shipped');
os_check('the shipped text names the order, the carrier, the tracking number and the plain order-status address', $shipText === 'Upward: order '.$refs['ng'].' has shipped with GIG, tracking GIG55500001. Track: '.$statusPage, $shipText);
$long = order_shipment_sms_text(['ref' => $refs['ng'], 'carrier' => str_repeat('Carrier ', 12), 'tracking_number' => str_repeat('TRACK1', 30)], 'shipped');
$odd = order_shipment_sms_text(['ref' => $refs['ng'], 'carrier' => "GIG <b>L\u{f6}gistics</b>", 'tracking_number' => "GIG\u{2013}123"], 'out_for_delivery');
$texts = [$shipText, $long, $odd, order_shipment_sms_text(['ref' => $refs['ng']], 'out_for_delivery'), order_shipment_sms_text(['ref' => $refs['ng']], 'delivered')];
$fits = true; foreach ($texts as $text) if ($text === '' || strlen($text) > 160 || !preg_match('/^[\x20-\x7E]+$/', $text)) $fits = false;
os_check('every text fits one SMS (160 characters) in plain characters, even with a very long carrier and tracking number', $fits && str_contains($long, $refs['ng']) && str_ends_with($long, $statusPage), json_encode($texts));
os_check('out for delivery and delivered have their own wording', str_contains($texts[3], 'is out for delivery today') && str_contains($texts[4], 'has been delivered') && order_shipment_sms_text(['ref' => $refs['ng']], 'cancelled') === '');
$signed = order_status_link($refs['ng']);
$noSigned = $signed !== ''; foreach ($texts as $text) if (str_contains($text, '?') || str_contains($text, 's=') || str_contains($text, (string)parse_url($signed, PHP_URL_QUERY))) $noSigned = false;
os_check('no text carries the signed order-status link (it is kept in the SMS log)', $noSigned);
os_check('the log keeps the address of any link without its query string', sms_redact_message('Open https://shop.example.test/m/order-status.php?o=UP-1&x=2&s=abc now', 'general') === 'Open https://shop.example.test/m/order-status.php now'
    && sms_redact_message('Your code is 123456', 'otp') === 'Your code is [redacted]');
$page = os_http('/m/order-status.php');
os_check('the plain address in the text opens the lookup form (order number and email)', $page['status'] === 200 && str_contains($page['body'], 'name="order"') && str_contains($page['body'], 'name="email"'), (string)$page['status']);

os_sms_env([]);
os_check('the Termii address: the standard one, the base URL from the Termii dashboard, and never a plain-http or odd address',
    sms_termii_endpoint() === 'https://api.ng.termii.com/api/sms/send'
    && (putenv('TERMII_BASE_URL=https://v3.api.termii.com/') && sms_termii_endpoint() === 'https://v3.api.termii.com/api/sms/send')
    && (putenv('TERMII_BASE_URL=http://example.com') && sms_termii_endpoint() === 'https://api.ng.termii.com/api/sms/send')
    && (putenv('TERMII_BASE_URL=https://evil.example/path?x=1') && sms_termii_endpoint() === 'https://api.ng.termii.com/api/sms/send')
    && (putenv('TERMII_BASE_URL=http://127.0.0.1:'.$fakePort) && sms_termii_endpoint() === 'http://127.0.0.1:'.$fakePort.'/api/sms/send'));
os_sms_env([]);
os_check('the Termii route is generic unless TERMII_CHANNEL says dnd; anything else falls back to generic',
    sms_termii_channel() === 'generic'
    && (putenv('TERMII_CHANNEL=DND') && sms_termii_channel() === 'dnd')
    && (putenv('TERMII_CHANNEL=whatsapp') && sms_termii_channel() === 'generic'));
putenv('TERMII_CHANNEL');
os_sms_env([]);
os_check('texts count as sent only with SMS_PROVIDER=termii and TERMII_API_KEY', !sms_provider_live()
    && (os_sms_env(['SMS_PROVIDER' => 'log']) || true) && !sms_provider_live()
    && (os_sms_env(['SMS_PROVIDER' => 'Termii']) || true) && !sms_provider_live()
    && (os_sms_env(['SMS_PROVIDER' => 'Termii', 'TERMII_API_KEY' => 'k']) || true) && sms_provider_live());
os_sms_env([]);

/* ================= E. the dashboard: Waiting to ship ================= */
$waitingSql = "SELECT COUNT(*) FROM m_orders WHERE payment_status IN ('captured','partially_refunded') AND status IN ('paid','processing')";
$card = static function (string $html): ?int {
    if (!preg_match('~<div class="dstat" id="waiting-to-ship"><div class="dlab">Waiting to ship</div><div class="dval">([0-9,]+)</div>~', $html, $m)) return null;
    return (int)str_replace(',', '', $m[1]);
};
[$dash0, $dashErr0] = os_render('m/admin/dashboard.php', $admin);
$before = $card($dash0);
$insert($refs['w1'], 'paid', 'captured', '', 'NG', 'NG');
$insert($refs['w2'], 'processing', 'partially_refunded', '', 'US', 'US');
$insert($refs['w3'], 'paid', 'unpaid', '', 'NG', 'NG');
$insert($refs['w4'], 'shipped', 'captured', '', 'NG', 'NG');
$insert($refs['w5'], 'processing', 'refunded', '', 'US', 'US');
[$dash1, $dashErr1] = os_render('m/admin/dashboard.php', $admin);
$after = $card($dash1);
os_check('the dashboard counts paid orders not yet shipped: received or processing, paid or partly refunded', $before !== null && $after !== null && $after - $before === 2 && $after === (int)os_scalar($db, $waitingSql),
    $dashErr0.$dashErr1.' '.json_encode([$before, $after, os_scalar($db, $waitingSql)]));
$waitingCard = (string)(preg_match('~<div class="dstat" id="waiting-to-ship">.*?</div></div>~s', $dash1, $m) ? $m[0] : '');
os_check('the card opens Admin > Orders on each of the two stages, from the first order on', str_contains($waitingCard, 'href="/m/admin/orders.php?status=paid&amp;from=2000-01-01"')
    && str_contains($waitingCard, 'href="/m/admin/orders.php?status=processing&amp;from=2000-01-01"'), $waitingCard);
[$dashShip] = os_render('m/admin/dashboard.php', $session('OP-OS-SHIP', 'fulfilment'));
os_check('a fulfillment sign-in sees the card', $card($dashShip) === $after);
[$dashView] = os_render('m/admin/dashboard.php', $session('OP-OS-VIEW', 'viewer'));
[$dashDepot] = os_render('m/admin/dashboard.php', $session('OP-OS-DEPOT', 'stockist'));
os_check('a viewer and a stockist get the dashboard without the all-depot count', str_contains($dashView, 'Paid orders') && str_contains($dashDepot, 'Paid orders')
    && !str_contains($dashView, 'waiting-to-ship') && !str_contains($dashDepot, 'waiting-to-ship') && !str_contains($dashDepot, 'Waiting to ship'));
$dbOperators = (int)(os_scalar($db, "SELECT COUNT(*) FROM m_admin_operators WHERE status='active'") ?? 0);
if ($dbOperators === 0) {
    [$dashLegacy, $legacyErr] = os_render('m/admin/dashboard.php', ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_csrf' => $csrf], ['env' => ['ADMIN_OPERATORS_JSON' => '']]);
    os_check('the single legacy admin (no named operators) sees the card', $card($dashLegacy) === $after, $legacyErr.' '.substr(strip_tags($dashLegacy), 0, 200));
}

/* ================= D. Admin > Orders: a returned order keeps its status in the box ================= */
$select = static fn(string $html): string => (string)(preg_match('~<select name="status"[^>]*>(.*?)</select>~s', $html, $m) ? $m[1] : '');
[$returnedPage, $returnedErr] = os_render('m/admin/orders.php', $admin, ['get' => ['id' => $refs['returned']]]);
$box = $select($returnedPage);
os_check('a returned order shows Returned, selected, instead of an empty status box', trim($box) === '<option value="returned" selected>Returned</option>', $returnedErr.' '.$box);
[$returnedPost] = os_render('m/admin/orders.php', $admin, $post('returned', 'returned'));
os_check('sending the box back as it is changes nothing and says so; Returned is still not a status this page sets', !in_array('returned', order_admin_statuses(), true)
    && os_alert($returnedPost) === 'Nothing was changed. That status is not set on this page.' && (os_order($db, $refs['returned'])['status'] ?? '') === 'returned'
    && (int)os_scalar($db, "SELECT COUNT(*) FROM m_order_state_events WHERE order_ref='{$refs['returned']}'") === 0, os_alert($returnedPost));
[$paidPage] = os_render('m/admin/orders.php', $admin, ['get' => ['id' => $refs['w1']]]);
os_check('a paid order still offers its own status and the next one only', trim($select($paidPage)) === '<option value="paid" selected>Paid</option><option value="processing">Processing</option>', $select($paidPage));

/* ================= A. texts from Admin > Orders ================= */
/* no provider: nothing is sent or logged, the email still goes */
[$offOut, $offErr] = os_render('m/admin/orders.php', $admin, $post('off', 'shipped'));
os_check('with SMS_PROVIDER unset a Nigerian order ships with its email and no text', (os_order($db, $refs['off'])['status'] ?? '') === 'shipped' && str_contains(os_alert($offOut), 'Shipping email queued.')
    && !str_contains(os_alert($offOut), 'Text message') && os_sms($db, $phones['off']) === [] && os_fake($phones['off']) === [], $offErr.' '.os_alert($offOut));
[$logOut] = os_render('m/admin/orders.php', $admin, array_merge($post('off', 'out_for_delivery'), ['env' => ['SMS_PROVIDER' => 'log']]));
[$nokeyOut] = os_render('m/admin/orders.php', $admin, array_merge($post('off', 'delivered'), ['env' => ['SMS_PROVIDER' => 'termii', 'TERMII_BASE_URL' => $termiiEnv['TERMII_BASE_URL']]]));
os_check('with the log driver, or termii without TERMII_API_KEY, no order text is sent or logged either', (os_order($db, $refs['off'])['status'] ?? '') === 'delivered'
    && str_contains(os_alert($logOut), 'Out-for-delivery email queued.') && str_contains(os_alert($nokeyOut), 'Delivery email queued.')
    && !str_contains(os_alert($logOut).os_alert($nokeyOut), 'Text message') && os_sms($db, $phones['off']) === [] && os_fake($phones['off']) === [], os_alert($logOut).' | '.os_alert($nokeyOut));

/* Termii set up: one text per event */
[$ngOut, $ngErr] = os_render('m/admin/orders.php', $admin, array_merge($post('ng', 'shipped', 'GIG', 'GIG55500001'), ['env' => $termiiEnv]));
$sent = os_fake($phones['ng']); $log = os_sms($db, $phones['ng']);
os_check('Admin > Orders marks a Nigerian order shipped and says both the email and the text went', (os_order($db, $refs['ng'])['status'] ?? '') === 'shipped'
    && str_contains(os_alert($ngOut), 'Shipping email queued.') && str_contains(os_alert($ngOut), 'Text message sent.') && os_mail_count($db, $email, '%'.$refs['ng'].' has shipped') === 1, $ngErr.' '.os_alert($ngOut));
os_check('Termii gets one text to the normalized phone, from Upward, with the shipped wording', count($sent) === 1 && $sent[0]['path'] === '/api/sms/send' && $sent[0]['method'] === 'POST'
    && ($sent[0]['body']['sms'] ?? '') === $shipText && ($sent[0]['body']['api_key'] ?? '') === 'stand-in-key-not-real' && ($sent[0]['body']['from'] ?? '') === 'Upward', json_encode($sent));
os_check('the SMS log has it once: purpose order_shipped, sent through termii, the text in full', count($log) === 1 && $log[0]['purpose'] === 'order_shipped' && $log[0]['provider'] === 'termii'
    && $log[0]['status'] === 'sent' && str_starts_with((string)$log[0]['provider_ref'], 'stand-in-') && $log[0]['message_redacted'] === $shipText, json_encode($log));
os_sms_env($termiiEnv);
$again = order_shipment_recorded($db, $refs['ng'], 'shipped', 'OP-OS-ADMIN');
os_sms_env([]);
os_check('telling the customer twice sends one text', $again['ok'] === true && $again['texted'] === false && count(os_fake($phones['ng'])) === 1 && count(os_sms($db, $phones['ng'])) === 1, json_encode($again));
[$ofdOut] = os_render('m/admin/orders.php', $admin, array_merge($post('ng', 'out_for_delivery', 'GIG', 'GIG55500001'), ['env' => $termiiEnv]));
[$delOut] = os_render('m/admin/orders.php', $admin, array_merge($post('ng', 'delivered', 'GIG', 'GIG55500001'), ['env' => $termiiEnv]));
$sent = os_fake($phones['ng']); $log = os_sms($db, $phones['ng']);
os_check('out for delivery and delivered each send one text of their own', str_contains(os_alert($ofdOut), 'Text message sent.') && str_contains(os_alert($delOut), 'Text message sent.')
    && count($sent) === 3 && array_column($log, 'purpose') === ['order_shipped', 'order_out_for_delivery', 'order_delivered'] && array_unique(array_column($log, 'status')) === ['sent']
    && ($sent[1]['body']['sms'] ?? '') === 'Upward: order '.$refs['ng'].' is out for delivery today with GIG. Keep your phone nearby. Track: '.$statusPage
    && ($sent[2]['body']['sms'] ?? '') === 'Upward: order '.$refs['ng'].' has been delivered. Thank you for your order. Order details: '.$statusPage, json_encode([os_alert($ofdOut), os_alert($delOut), array_column(array_column($sent, 'body'), 'sms')]));

/* only Nigerian orders with a phone, judged by where the order ships */
[$usOut] = os_render('m/admin/orders.php', $admin, array_merge($post('us', 'shipped', 'UPS', '1ZOPSSMS0001'), ['env' => $termiiEnv]));
[$noPhoneOut] = os_render('m/admin/orders.php', $admin, array_merge($post('nophone', 'shipped'), ['env' => $termiiEnv]));
[$shipUsOut] = os_render('m/admin/orders.php', $admin, array_merge($post('shipus', 'shipped'), ['env' => $termiiEnv]));
os_check('an American order, a Nigerian order without a phone, and an order shipping out of Nigeria get the email and no text', str_contains(os_alert($usOut), 'Shipping email queued.')
    && str_contains(os_alert($noPhoneOut), 'Shipping email queued.') && str_contains(os_alert($shipUsOut), 'Shipping email queued.')
    && !str_contains(os_alert($usOut).os_alert($noPhoneOut).os_alert($shipUsOut), 'Text message')
    && os_sms($db, $phones['us']) === [] && os_sms($db, $phones['shipus']) === [] && count(os_fake()) === 3, json_encode([os_alert($usOut), os_alert($noPhoneOut), os_alert($shipUsOut)]));
[$shipNgOut] = os_render('m/admin/orders.php', $admin, array_merge($post('shipng', 'shipped'), ['env' => $termiiEnv]));
os_check('an order shipping to Nigeria is texted even when it was placed from another country', str_contains(os_alert($shipNgOut), 'Text message sent.') && count(os_fake($phones['shipng'])) === 1
    && (os_sms($db, $phones['shipng'])[0]['purpose'] ?? '') === 'order_shipped', os_alert($shipNgOut));

/* a text that fails */
[$failOut, $failErr] = os_render('m/admin/orders.php', $admin, array_merge($post('fail', 'shipped'), ['env' => $termiiEnv]));
$failLog = os_sms($db, $phones['fail']);
os_check('a failed text leaves the order shipped and the email queued, and is logged as failed', (os_order($db, $refs['fail'])['status'] ?? '') === 'shipped'
    && (os_order($db, $refs['fail'])['fulfillment_stage'] ?? '') === 'shipped' && str_contains(os_alert($failOut), 'Shipping email queued.') && !str_contains(os_alert($failOut), 'Text message')
    && os_mail_count($db, $email, '%'.$refs['fail'].' has shipped') === 1 && count($failLog) === 1 && $failLog[0]['status'] === 'failed' && str_starts_with((string)$failLog[0]['error'], 'http500'),
    $failErr.' '.os_alert($failOut).' '.json_encode($failLog));

/* nothing signed was ever logged or sent */
$logged = $db->query("SELECT message_redacted FROM m_sms_log WHERE phone IN ({$phoneList})")->fetch_all(MYSQLI_ASSOC);
$clean = $logged !== [];
foreach (array_column($logged, 'message_redacted') as $text) if (str_contains((string)$text, '?') || str_contains((string)$text, '&s=') || str_contains((string)$text, 'x=')) $clean = false;
foreach (os_fake() as $request) if (str_contains((string)($request['body']['sms'] ?? ''), '?')) $clean = false;
os_check('no signed link is in the SMS log or in any text sent', $clean, json_encode(array_column($logged, 'message_redacted')));

/* ================= B. the pickup code is "by SMS" only when a text went out ================= */
$handOrder = ['ref' => 'UP-5M5F0009', 'phone' => '0805 550 0003', 'email' => $handoverEmail, 'name' => 'Handover Buyer'];
$depot = ['name' => 'Ikeja Test Depot', 'city' => 'Ikeja'];
os_sms_env([]);
$noProvider = stockist_handover_send_code($handOrder, $depot, '482913', 60);
$handLog = os_sms($db, $phones['handover']);
os_check('with SMS_PROVIDER unset the code goes by email only, and the stockist is not told "SMS"', $noProvider === ['email']
    && count($handLog) === 1 && $handLog[0]['provider'] === 'log' && $handLog[0]['status'] === 'logged' && !str_contains((string)$handLog[0]['message_redacted'], '482913'), json_encode([$noProvider, $handLog]));
os_check('with no email either, nothing counts as sent (the stockist is asked to check the order)', stockist_handover_send_code(array_merge($handOrder, ['email' => '']), $depot, '482913', 60) === []);
os_check('sms_send() still returns true for the log driver (phone codes rely on it)', sms_send($phones['handover'], 'Plain check text', 'general') === true
    && (os_sms($db, $phones['handover'])[2]['status'] ?? '') === 'logged');
os_sms_env($termiiEnv);
$live = stockist_handover_send_code($handOrder, $depot, '482913', 60);
$liveFail = stockist_handover_send_code(array_merge($handOrder, ['phone' => $phones['fail']]), $depot, '482913', 60);
os_sms_env([]);
$handLog = os_sms($db, $phones['handover']);
os_check('with Termii set up the code goes by SMS and email, and the log hides the code', $live === ['SMS', 'email'] && count(os_fake($phones['handover'])) === 1
    && (end($handLog)['provider'] ?? '') === 'termii' && (end($handLog)['status'] ?? '') === 'sent' && !str_contains((string)(end($handLog)['message_redacted'] ?? ''), '482913'), json_encode([$live, $handLog]));
os_check('a text Termii refuses is not counted: email only', $liveFail === ['email'], json_encode($liveFail));

/* ================= C. the Launch checklist row ================= */
os_sms_env([]);
$off = launch_row_sms();
os_sms_env(['SMS_PROVIDER' => 'termii']);
$noKey = launch_row_sms();
os_sms_env(['SMS_PROVIDER' => 'termii', 'TERMII_API_KEY' => 'k']);
$on = launch_row_sms();
os_sms_env([]);
os_check('the Text messages row is a warning until Termii is set up, and says what to set', $off[0] === 'Text messages (Nigeria)' && $off[1] === 'warn'
    && str_contains($off[2], 'Set SMS_PROVIDER=termii and TERMII_API_KEY') && str_contains($off[2], 'customers get email only') && str_contains($off[2], 'You can launch without it'), json_encode($off));
os_check('termii without its key is still a warning and names the missing key; with both it is ready', $noKey[1] === 'warn' && str_starts_with($noKey[2], 'SMS_PROVIDER is termii, but TERMII_API_KEY is not set.') && $on[1] === true, json_encode([$noKey, $on]));
/* when sign-up requires a texted phone code, no SMS means nobody can open an account: the row blocks launch */
settings_all();
$otpBefore = $GLOBALS['upward_settings_cache']['auth.require_phone_otp'] ?? null;
$GLOBALS['upward_settings_cache']['auth.require_phone_otp'] = '1';
$otpOff = launch_row_sms();
os_sms_env(['SMS_PROVIDER' => 'termii', 'TERMII_API_KEY' => 'k']);
$otpOn = launch_row_sms();
os_sms_env([]);
if ($otpBefore === null) unset($GLOBALS['upward_settings_cache']['auth.require_phone_otp']); else $GLOBALS['upward_settings_cache']['auth.require_phone_otp'] = $otpBefore;
os_check('with phone codes required at sign-up, the row blocks launch until Termii is set up, and says why', $otpOff[1] === false
    && str_contains($otpOff[2], 'nobody can open an account') && str_contains($otpOff[2], 'turn off the phone code requirement') && $otpOn[1] === true, json_encode([$otpOff, $otpOn]));
/* the checklist lists the catalog: a database without the old product table gets an empty one for this page only */
$madeProducts = !$db->query('SELECT 1 FROM eshop_products LIMIT 1');
if ($madeProducts) $db->query("CREATE TABLE eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
[$launchPage, $launchErr] = os_render('m/admin/launch.php', $admin);
os_check('the Launch checklist shows the row as a warning, not blocked', (bool)preg_match('~<span class="apill neu">warning</span></td><td><code>Text messages \(Nigeria\)</code>~', $launchPage)
    && !preg_match('~blocked</span></td><td><code>Text messages~i', $launchPage), $launchErr.' '.substr(strip_tags($launchPage), 0, 200));
[$launchLive] = os_render('m/admin/launch.php', $admin, ['env' => $termiiEnv]);
os_check('and as ready once Termii is set up', (bool)preg_match('~<span class="apill ok">[^<]+</span></td><td><code>Text messages \(Nigeria\)</code>~', $launchLive));
if ($madeProducts) $db->query('DROP TABLE IF EXISTS eshop_products');

$cleanup();
echo $failures === 0 ? "OPS SMS FOLLOWUP PASS\n" : "OPS SMS FOLLOWUP FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
