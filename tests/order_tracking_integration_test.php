<?php
declare(strict_types=1);

/*
 * Launch fixes, package "tracking" (go-live audit 2026-11-12), against a real database. The
 * public pages are requested over HTTP from PHP's built-in server, so the real files, status
 * codes, redirects and cookies are exercised; admin pages run in a child process with an
 * operator session.
 *
 *  A. Contact us: posting the form through the real m/contact.php used to end in a fatal error
 *     (csrf_ok() was not loaded yet). The message must land in the email queue.
 *  B. An order marked shipped or delivered emails the customer from the Warehouse page exactly as
 *     it does from the Orders page (one function, order_shipment_recorded()), and an order the
 *     Orders page shipped or delivered cannot be shipped again from the Warehouse page.
 *  C. A guest can follow an order: a signed status link in the order emails and on the thank-you
 *     page, and an order-number-plus-email lookup behind "Track my order". The status page shows
 *     no street address, phone or email, and editing the link opens nothing.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if (strlen((string)getenv('APP_SECRET')) < 32) putenv('APP_SECRET=order-tracking-ci-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/operations_control.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function ot_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.substr(trim((string)preg_replace('/\s+/', ' ', $detail)), 0, 400).']')."\n";
    if (!$ok) $failures++;
}
function ot_scalar(mysqli $db, string $sql): mixed { $r = $db->query($sql); if (!$r) return null; $row = $r->fetch_row(); return $row[0] ?? null; }
function ot_order(mysqli $db, string $ref): array { $r = $db->query("SELECT * FROM m_orders WHERE ref='".$db->real_escape_string($ref)."'"); return ($r ? $r->fetch_assoc() : null) ?: []; }
function ot_mail(mysqli $db, string $flow, string $email): array
{
    $stmt = $db->prepare('SELECT subject,html,dedupe_key FROM m_email_queue WHERE flow=? AND to_email=? ORDER BY id');
    $stmt->bind_param('ss', $flow, $email); $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
/* The signed order-status link inside an email (hrefs are HTML-escaped there). */
function ot_status_link(string $html, string $ref): string
{
    return preg_match('~href="([^"]*/m/order-status\.php\?o='.preg_quote($ref, '~').'&amp;x=[0-9]+&amp;s=[a-f0-9]{64})"~', $html, $m) ? html_entity_decode($m[1]) : '';
}

/* ---------- admin pages: a child PHP process with an operator session ---------- */
$csrf = 'order-tracking-test-csrf';
$operatorsJson = (string)json_encode([['id' => 'OP-TRACK', 'email' => 'op-track@example.test', 'password_hash' => password_hash('order-tracking-operator', PASSWORD_BCRYPT, ['cost' => 4]), 'role' => 'admin']], JSON_UNESCAPED_SLASHES);
function ot_render(string $page, array $session, array $options = []): array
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
    $env = array_merge(getenv(), ['APP_ENV' => 'test', 'ADMIN_OPERATORS_JSON' => $operatorsJson]);
    $errorFile = tempnam(sys_get_temp_dir(), 'otrk');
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
$admin = ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => 'OP-TRACK',
    'm_admin_role' => 'admin', 'm_admin_email' => 'op-track@example.test', 'm_admin_session_version' => 1, 'm_csrf' => $csrf];

/* ---------- public pages: PHP's built-in server, one cookie jar per visitor ---------- */
$port = random_int(19100, 19900);
$serverLog = tempnam(sys_get_temp_dir(), 'otsv');
$server = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)], [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $serverLog, 'a']], $serverPipes, dirname(__DIR__), array_merge(getenv(), ['APP_ENV' => 'test']));
$up = false;
for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
register_shutdown_function(static function () use (&$server, $serverLog): void { if (is_resource($server)) { proc_terminate($server); proc_close($server); } @unlink($serverLog); });
/* $path is requested as given (query string included). Redirects are not followed. */
function ot_http(string $method, string $path, array &$jar, array $form = [], array $extraHeaders = []): array
{
    global $port;
    $headers = ['Accept: text/html'];
    if ($jar) $headers[] = 'Cookie: '.implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar));
    foreach ($extraHeaders as $line) $headers[] = $line;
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
function ot_csrf(string $html): string { return preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $m) ? $m[1] : ''; }
/* The path and query of a URL, so a link made for APP_URL can be requested from the test server. */
function ot_path(string $url): string { $p = parse_url($url); return (string)($p['path'] ?? '').(isset($p['query']) ? '?'.$p['query'] : ''); }
/* The order-status part of a page (between its own markers), so site-wide header and footer markup is not mistaken for it. */
function ot_status_section(string $html): string
{
    $start = strpos($html, 'id="order-status"');
    if ($start === false) return '';
    $end = strpos($html, '<!-- /order-status -->', $start);
    return $end === false ? substr($html, $start) : substr($html, $start, $end - $start);
}
ot_check('the test web server is running', $up);

/* ---------- fixtures ---------- */
$guestEmail = 'tracking-guest@example.test';
$otherEmail = 'tracking-other@example.test';
$refs = ['wh' => 'UP-7EAC0001', 'orders' => 'UP-7EAC0002', 'legacy' => 'UP-7EAC0003', 'reserved' => 'UP-7EAC0004', 'bank' => 'UP-7EAC0005', 'street' => 'UP-7EAC0006'];
$refList = "'".implode("','", $refs)."'";
$cleanup = static function () use ($db, $refList, $guestEmail, $otherEmail): void {
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref IN ({$refList})) x)");
    foreach (['m_order_state_events', 'm_fulfillment_actions', 'm_return_authorizations', 'm_bank_transfer_orders'] as $table) $db->query("DELETE FROM {$table} WHERE order_ref IN ({$refList})");
    $db->query("DELETE FROM m_orders WHERE ref IN ({$refList})");
    $db->query("DELETE FROM m_email_queue WHERE to_email IN ('{$guestEmail}','{$otherEmail}') OR (flow='account_contact_message' AND subject LIKE '%Tracking Tester%')");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE 'order-status:%' OR rkey LIKE 'contact-form:127.0.0.1' OR rkey LIKE 'contact-email:%'");
};
$cleanup();
$street = '14 Hidden Close, Flat 9';
$phone = '+2348012345678';
$insertOrder = static function (string $ref, string $email, string $status, string $payment, string $stage, string $location = '') use ($db, $street, $phone): int {
    $address = $street.', Ikeja Lagos 100271, Nigeria';
    $stmt = $db->prepare("INSERT INTO m_orders (ref,email,name,phone,address,subtotal,shipping,total,currency,amount_expected,amount_captured,status,payment_status,payment_provider,fulfillment_stage,fulfillment_location,country_code,ship_country,ship_state,stock_applied)
        VALUES (?,?,'Tola Guest',?,?,45000,2500,47500,'NGN',47500,?,?,?,'bank_transfer',?,?,'NG','NG','Lagos',0)");
    $captured = $payment === 'captured' ? 47500.0 : 0.0;
    $stmt->bind_param('ssssdssss', $ref, $email, $phone, $address, $captured, $status, $payment, $stage, $location);
    $stmt->execute();
    $id = (int)$db->insert_id;
    $db->query("INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ({$id},900101,'Tracking Test Bottle',1,45000)");
    return $id;
};
$whId = $insertOrder($refs['wh'], $guestEmail, 'processing', 'captured', 'label_created', 'TRK-WH');
$ordersId = $insertOrder($refs['orders'], $otherEmail, 'processing', 'captured', 'unassigned');
$insertOrder($refs['legacy'], $otherEmail, 'delivered', 'captured', 'unassigned');
$insertOrder($refs['reserved'], $guestEmail, 'reserved', 'unpaid', 'unassigned');
$insertOrder($refs['bank'], $guestEmail, 'reserved', 'unpaid', 'unassigned');
/* an address with no city in it, and a street line that ends in the state's name */
$insertOrder($refs['street'], $guestEmail, 'processing', 'captured', 'unassigned');
$db->query("UPDATE m_orders SET address='14 Hidden Close, Quiet Estate Road Lagos, Lagos 100271, Nigeria' WHERE ref='{$refs['street']}'");
$snapshot = $db->real_escape_string((string)json_encode(['bank_name' => 'Test Bank', 'account_name' => 'Upward Test', 'account_number' => '0123456789', 'bank_code' => '', 'instructions' => '']));
$db->query("INSERT INTO m_bank_transfer_orders (order_ref,payment_reference,bank_account_id,bank_snapshot_json,country_code,amount,currency,email,status,hold_expires_at)
    VALUES ('{$refs['bank']}','UPT-7EAC0005',1,'{$snapshot}','NG',47500,'NGN','{$guestEmail}','awaiting_payment',NOW()+INTERVAL 2 DAY)");

/* ================= A. Contact us through the real page ================= */
$support = company_setting('support_email');
$jar = [];
$form = ot_http('GET', '/m/contact.php', $jar);
$contactPost = ['csrf' => ot_csrf($form['body']), 'website' => '', 'name' => 'Tracking Tester', 'email' => 'tracking-contact@example.test', 'topic' => 'order',
    'order_ref' => $refs['wh'], 'message' => 'Posted through the real contact page: where is my order?'];
$sent = ot_http('POST', '/m/contact.php', $jar, $contactPost);
$contactMail = $db->query("SELECT to_email,message_kind,html FROM m_email_queue WHERE flow='account_contact_message' AND subject LIKE '%Tracking Tester%' ORDER BY id DESC LIMIT 1")->fetch_assoc() ?: [];
ot_check('posting Contact us through m/contact.php is accepted (it used to be a fatal error)', $form['status'] === 200 && $sent['status'] === 303 && str_contains($sent['location'], '/m/contact.php?sent=1'),
    'GET '.$form['status'].', POST '.$sent['status'].' '.$sent['location'].' '.$sent['body']);
ot_check('the message is queued to the support address with the sender and the order number', ($contactMail['to_email'] ?? '') === $support && ($contactMail['message_kind'] ?? '') === 'transactional'
    && str_contains((string)($contactMail['html'] ?? ''), 'tracking-contact@example.test') && str_contains((string)($contactMail['html'] ?? ''), $refs['wh']) && str_contains((string)($contactMail['html'] ?? ''), 'where is my order?'));
$thanks = ot_http('GET', '/m/contact.php?sent=1', $jar);
ot_check('the sender is told the message arrived', $thanks['status'] === 200 && str_contains($thanks['body'], 'We have received your message'));
$wrongToken = ot_http('POST', '/m/contact.php', $jar, ['csrf' => 'not-the-token'] + $contactPost);
ot_check('a wrong form token is refused with the form shown again, not an error page', $wrongToken['status'] === 200 && str_contains($wrongToken['body'], 'Your session expired'));
ot_check('the contact handler loads what it calls itself', (static function (): bool {
    $source = (string)file_get_contents(__DIR__.'/../m/inc/content.php');
    $start = strpos($source, 'function content_contact_submit(');
    $body = $start === false ? '' : substr($source, $start, 900);
    return str_contains($body, "require_once __DIR__.'/auth.php'") && str_contains($body, "require_once __DIR__.'/mailer.php'");
})());
/* "Ask to join" on the Brand Partner page opens Contact us with the Brand Partner topic chosen (Nigeria, where the program runs). */
$savedNg = $db->query("SELECT enabled,brand_partner_program FROM m_countries WHERE country_code='NG'")->fetch_assoc();
$db->query("UPDATE m_countries SET enabled=1,brand_partner_program=1 WHERE country_code='NG'");
$ngJar = [];
$preset = ot_http('GET', '/m/contact.php?topic=partner', $ngJar, [], ['CF-IPCountry: NG']);
ot_check('the "Ask to join" link opens the form with the Brand Partner topic chosen', $preset['status'] === 200 && preg_match('/<option value="partner" selected>/', $preset['body']) === 1);
$partnerSent = ot_http('POST', '/m/contact.php', $ngJar, ['csrf' => ot_csrf($preset['body']), 'topic' => 'partner', 'email' => 'tracking-join@example.test', 'message' => 'I would like to join as a Brand Partner in Lagos.'] + $contactPost, ['CF-IPCountry: NG']);
$partnerSubject = (string)ot_scalar($db, "SELECT subject FROM m_email_queue WHERE flow='account_contact_message' AND subject LIKE '%Tracking Tester%' ORDER BY id DESC LIMIT 1");
ot_check('an "Ask to join" message is queued under the Brand Partner subject', $partnerSent['status'] === 303 && str_contains($partnerSubject, 'Brand Partner'), $partnerSent['status'].' '.$partnerSubject);
$usJar = [];
$presetUs = ot_http('GET', '/m/contact.php?topic=partner', $usJar, [], ['CF-IPCountry: US']);
ot_check('outside the program countries the form offers no Brand Partner topic', $presetUs['status'] === 200 && !str_contains($presetUs['body'], '<option value="partner"'));
if ($savedNg) $db->query('UPDATE m_countries SET enabled='.(int)$savedNg['enabled'].',brand_partner_program='.(int)$savedNg['brand_partner_program']." WHERE country_code='NG'");
ot_check('"Track my order" in the footer and the chat panel opens the order lookup, not the sign-in page', substr_count($form['body'], 'href="/m/order-status.php">Track my order</a>') === 2 && !str_contains($form['body'], 'href="/m/account.php">Track my order'));

/* ================= B. Shipped and delivered: one function, both admin pages ================= */
ot_check('one function reports a shipped or delivered order', function_exists('order_shipment_recorded'));
ot_check('the Orders page and the Warehouse action both call it', str_contains((string)file_get_contents(__DIR__.'/../m/admin/orders.php'), 'order_shipment_recorded(')
    && substr_count((string)file_get_contents(__DIR__.'/../m/inc/operations_control.php'), 'order_shipment_recorded(') >= 2
    && !str_contains((string)file_get_contents(__DIR__.'/../m/admin/orders.php'), "'/m/order.php?ref='"));

/* Warehouse page: Ship */
[$shipOut, $shipErr] = ot_render('m/admin/warehouse.php', $admin, ['post' => ['csrf' => $csrf, 'order_ref' => $refs['wh'], 'warehouse_scope' => 'TRK-WH', 'carrier' => 'DHL', 'tracking_number' => 'TRK1234567890', 'act' => 'ship']]);
$wh = ot_order($db, $refs['wh']);
$shipMail = ot_mail($db, 'shipping', $guestEmail);
ot_check('Warehouse > Ship marks the order shipped with its carrier and tracking number', ($wh['status'] ?? '') === 'shipped' && $wh['fulfillment_stage'] === 'shipped' && $wh['carrier'] === 'DHL' && $wh['tracking_number'] === 'TRK1234567890' && !preg_match('/PHP (Fatal|Parse) error/', $shipErr), $shipErr.' '.strip_tags(substr($shipOut, -600)));
ot_check('Warehouse > Ship queues the shipped email (it used to send nothing)', count($shipMail) === 1 && str_contains($shipMail[0]['subject'], $refs['wh'].' has shipped'));
$shipHtml = (string)($shipMail[0]['html'] ?? '');
$shipLink = ot_status_link($shipHtml, $refs['wh']);
ot_check('the shipped email carries the carrier, the tracking number and the carrier link', str_contains($shipHtml, 'DHL') && str_contains($shipHtml, 'TRK1234567890') && str_contains($shipHtml, 'dhl.com') );
ot_check('its "Track your order" button is the signed status link, not the sign-in page', $shipLink !== '' && str_contains($shipHtml, 'Track your order') && !str_contains($shipHtml, '/m/order.php') && !str_contains($shipHtml, '/m/account.php'));
ot_check('the Warehouse page says the email was queued', str_contains($shipOut, 'Shipping email queued'));
[$shipAgainOut] = ot_render('m/admin/warehouse.php', $admin, ['post' => ['csrf' => $csrf, 'order_ref' => $refs['wh'], 'warehouse_scope' => 'TRK-WH', 'carrier' => 'DHL', 'tracking_number' => 'TRK-SECOND', 'act' => 'ship']]);
ot_check('a shipped order cannot be shipped a second time', str_contains($shipAgainOut, 'out of sequence') && ot_order($db, $refs['wh'])['tracking_number'] === 'TRK1234567890' && count(ot_mail($db, 'shipping', $guestEmail)) === 1);

/* Orders page: Shipped, then Delivered */
[$ordersOut, $ordersErr] = ot_render('m/admin/orders.php', $admin, ['get' => ['id' => $refs['orders']], 'post' => ['csrf' => $csrf, 'act' => 'status', 'oid' => (string)$ordersId, 'status' => 'shipped', 'carrier' => 'UPS', 'tracking_number' => '1ZTRACK0002']]);
$viaOrders = ot_order($db, $refs['orders']);
$ordersShipMail = ot_mail($db, 'shipping', $otherEmail);
ot_check('Orders > Shipped still emails the customer, with the same email', ($viaOrders['status'] ?? '') === 'shipped' && count($ordersShipMail) === 1 && str_contains($ordersShipMail[0]['html'], '1ZTRACK0002') && str_contains($ordersShipMail[0]['html'], 'ups.com')
    && ot_status_link($ordersShipMail[0]['html'], $refs['orders']) !== '' && str_contains($ordersOut, 'Shipping email queued') && !preg_match('/PHP (Fatal|Parse) error/', $ordersErr), $ordersErr);
ot_check('the same dedupe key as before, so an order is never told twice', ($ordersShipMail[0]['dedupe_key'] ?? '') === 'ship:'.$refs['orders'].':'.substr(md5('1ZTRACK0002'), 0, 6));
ot_check('shipping from the Orders page moves the warehouse stage too, with an audit entry', ($viaOrders['fulfillment_stage'] ?? '') === 'shipped'
    && (int)ot_scalar($db, "SELECT COUNT(*) FROM m_fulfillment_actions WHERE order_ref='{$refs['orders']}' AND action_type='ship' AND to_stage='shipped' AND actor_id='OP-TRACK'") === 1);
$assignShipped = fulfillment_stage_action($db, $refs['orders'], 'assign', 'OP-TRACK', 'TRK-WH');
ot_check('the Warehouse page will not start an order the Orders page already shipped', empty($assignShipped['ok']) && ot_order($db, $refs['orders'])['fulfillment_stage'] === 'shipped');
ot_render('m/admin/orders.php', $admin, ['get' => ['id' => $refs['orders']], 'post' => ['csrf' => $csrf, 'act' => 'status', 'oid' => (string)$ordersId, 'status' => 'delivered', 'carrier' => 'UPS', 'tracking_number' => '1ZTRACK0002']]);
$viaOrders = ot_order($db, $refs['orders']);
$ordersDeliveredMail = ot_mail($db, 'account_order_delivered', $otherEmail);
ot_check('Orders > Delivered emails the customer and moves the warehouse stage', ($viaOrders['status'] ?? '') === 'delivered' && $viaOrders['fulfillment_stage'] === 'delivered' && count($ordersDeliveredMail) === 1);
ot_check('the delivered email carries the status link', ot_status_link((string)($ordersDeliveredMail[0]['html'] ?? ''), $refs['orders']) !== '');
/* the audit's repro: after Orders > Delivered, walk the whole Warehouse sequence on the same order */
$reshipAccepted = '';
foreach (['assign', 'pick', 'pack', 'label', 'ship'] as $step) {
    $again = fulfillment_stage_action($db, $refs['orders'], $step, 'OP-TRACK', 'TRK-WH', ['carrier' => 'GIG', 'tracking_number' => 'GIG-SECOND-SHIP']);
    if (!empty($again['ok'])) $reshipAccepted .= $step.' ';
}
$afterReship = ot_order($db, $refs['orders']);
ot_check('a delivered order cannot be picked, packed and shipped again from the Warehouse page', $reshipAccepted === '' && $afterReship['status'] === 'delivered' && $afterReship['fulfillment_stage'] === 'delivered'
    && $afterReship['tracking_number'] === '1ZTRACK0002' && count(ot_mail($db, 'shipping', $otherEmail)) === 1, 'accepted: '.$reshipAccepted);
$db->query("INSERT INTO m_return_authorizations (rma_ref,order_ref,reason,status,requested_by,approved_by,approved_at) VALUES ('RMA-7EAC0002','{$refs['orders']}','Tracking test return','approved','OP-SUPPORT','OP-FINANCE',NOW())");
$returned = fulfillment_stage_action($db, $refs['orders'], 'return', 'OP-TRACK', 'TRK-WH');
ot_check('the Warehouse page can receive the return of an order the Orders page delivered', !empty($returned['ok']) && ot_order($db, $refs['orders'])['fulfillment_stage'] === 'returned', (string)($returned['message'] ?? ''));

/* An order delivered from the Orders page before this fix: status delivered, stage still unassigned. */
$legacyOk = true; $legacyNotes = '';
foreach (['assign', 'pick', 'pack', 'label', 'ship'] as $action) {
    $result = fulfillment_stage_action($db, $refs['legacy'], $action, 'OP-TRACK', 'TRK-WH', ['carrier' => 'GIG', 'tracking_number' => 'GIG-LEGACY']);
    if (!empty($result['ok'])) { $legacyOk = false; $legacyNotes .= $action.' was accepted. '; }
}
$legacy = ot_order($db, $refs['legacy']);
ot_check('an order delivered before this fix (stage never moved) is refused by the Warehouse page as well', $legacyOk && $legacy['status'] === 'delivered' && $legacy['tracking_number'] === '' && $legacy['fulfillment_stage'] === 'unassigned', $legacyNotes);

/* Warehouse page: Deliver */
[$deliverOut] = ot_render('m/admin/warehouse.php', $admin, ['post' => ['csrf' => $csrf, 'order_ref' => $refs['wh'], 'warehouse_scope' => 'TRK-WH', 'act' => 'deliver']]);
$deliveredMail = ot_mail($db, 'account_order_delivered', $guestEmail);
ot_check('Warehouse > Deliver queues the delivered email (it used to send nothing)', ot_order($db, $refs['wh'])['status'] === 'delivered' && count($deliveredMail) === 1 && str_contains($deliverOut, 'Delivery email queued'));
if (function_exists('order_shipment_recorded')) {
    $repeat = order_shipment_recorded($db, $refs['wh'], 'delivered', 'OP-TRACK');
    $wrong = order_shipment_recorded($db, $refs['reserved'], 'shipped', 'OP-TRACK');
    ot_check('reporting the same delivery twice emails once', !empty($repeat['ok']) && empty($repeat['emailed']) && count(ot_mail($db, 'account_order_delivered', $guestEmail)) === 1);
    ot_check('nothing is emailed for an order the database does not show as shipped', empty($wrong['ok']) && empty($wrong['emailed']) && count(ot_mail($db, 'shipping', $guestEmail)) === 1 && ot_order($db, $refs['reserved'])['fulfillment_stage'] === 'unassigned');
}

/* ================= C. Guest order status ================= */
$hasLink = function_exists('order_status_link');
$link = $hasLink ? order_status_link($refs['wh']) : '';
parse_str((string)parse_url($link, PHP_URL_QUERY), $q);
$q += ['o' => '', 'x' => '', 's' => ''];
ot_check('a signed status link is issued and verifies', $link !== '' && order_status_link_valid((string)$q['o'], (string)$q['x'], (string)$q['s']));
if ($hasLink) {
    ot_check('it is signed with the receipt-link code under its own purpose', hash_equals(notify_doc_signature('order-status', $refs['wh'], (int)$q['x']), (string)$q['s']) && !notify_doc_valid('receipt', (string)$q['o'], (string)$q['x'], (string)$q['s']));
    parse_str((string)parse_url(notify_doc_link('receipt', $refs['wh']), PHP_URL_QUERY), $receiptQ);
    ot_check('a receipt signature does not open the status page, another order does not verify, an expired link does not verify', !order_status_link_valid((string)$receiptQ['o'], (string)$receiptQ['x'], (string)$receiptQ['s'])
        && !order_status_link_valid($refs['orders'], (string)$q['x'], (string)$q['s'])
        && !order_status_link_valid($refs['wh'], (string)(time() - 10), notify_doc_signature('order-status', $refs['wh'], time() - 10)));
}

/* the link from the shipped email, opened signed out */
$guest = [];
$open = ot_http('GET', ot_path($shipLink !== '' ? $shipLink : '/m/order-status.php?o='.$refs['wh'].'&x=1&s=0'), $guest);
$view = ot_http('GET', $open['location'] !== '' ? ot_path($open['location']) : '/m/order-status.php', $guest);
$section = ot_status_section($view['body']);
ot_check('the emailed link opens the order status without signing in', $open['status'] === 303 && !str_contains($open['location'], 's=') && $view['status'] === 200 && $section !== '', 'open '.$open['status'].' '.$open['location'].' view '.$view['status']);
ot_check('it shows the order number, the status, the items and the total', str_contains($section, $refs['wh']) && str_contains($section, '<b>Delivered</b>') && str_contains($section, 'Tracking Test Bottle') && str_contains($section, '47,500'));
ot_check('it shows the carrier, the tracking number and the carrier link', str_contains($section, 'DHL') && str_contains($section, 'TRK1234567890') && str_contains($section, 'https://www.dhl.com/'));
ot_check('it shows the delivery city, state and country', str_contains($section, 'Ikeja, Lagos, Nigeria'));
ot_check('it shows no street address, postcode, phone or email', $section !== '' && !str_contains($view['body'], 'Hidden Close') && !str_contains($view['body'], 'Flat 9') && !str_contains($view['body'], '100271')
    && !str_contains($view['body'], '8012345678') && !str_contains($view['body'], $guestEmail));
ot_check('it is read-only: no form, no reorder, no payment or proof link', $section !== '' && !str_contains($section, '<form') && !str_contains($section, 'reorder.php') && !str_contains($section, 'payment-proof.php') && !str_contains($section, 'name="csrf"'));

/* tampering */
$probe = static function (string $path) use ($refs): array { $fresh = []; $r = ot_http('GET', $path, $fresh); return [$r['status'], $r['location'], ot_status_section($r['body']) !== '' || str_contains($r['body'], 'Tracking Test Bottle')]; };
$badSig = substr((string)$q['s'], 0, 63).(substr((string)$q['s'], -1) === '0' ? '1' : '0');
[$sigStatus, $sigLocation, $sigLeak] = $probe('/m/order-status.php?o='.$refs['wh'].'&x='.$q['x'].'&s='.$badSig);
ot_check('a changed signature is refused', $sigStatus === 404 && $sigLocation === '' && !$sigLeak, $sigStatus.' '.$sigLocation);
[$refStatus, $refLocation, $refLeak] = $probe('/m/order-status.php?o='.$refs['orders'].'&x='.$q['x'].'&s='.$q['s']);
ot_check('a changed order number is refused', $refStatus === 404 && $refLocation === '' && !$refLeak, $refStatus.' '.$refLocation);
[$expStatus, , $expLeak] = $probe('/m/order-status.php?o='.$refs['wh'].'&x='.((int)$q['x'] + 86400).'&s='.$q['s']);
ot_check('a changed expiry is refused', $expStatus === 404 && !$expLeak);
$other = ot_http('GET', '/m/order-status.php?o='.$refs['orders'], $guest);
ot_check('a visitor who opened one order cannot reach another by editing the address', $other['status'] === 200 && ot_status_section($other['body']) === '' && !str_contains($other['body'], '1ZTRACK0002') && str_contains($other['body'], 'name="email"'));
[$bareStatus, , $bareLeak] = $probe('/m/order-status.php?o='.$refs['wh']);
ot_check('the order number alone opens nothing', $bareStatus === 200 && !$bareLeak);

/* the lookup form */
$failSentence = 'We could not find an order with that order number and email address.';
$visitor = [];
$lookup = ot_http('GET', '/m/order-status.php', $visitor);
ot_check('"Track my order" shows a signed-out visitor a form asking for the order number and the email', $lookup['status'] === 200 && str_contains($lookup['body'], 'name="order"') && str_contains($lookup['body'], 'name="email"') && str_contains($lookup['body'], '/m/login.php'));
$token = ot_csrf($lookup['body']);
$alert = static function (string $html): string { return preg_match('~<div class="auth-alert"[^>]*>(.*?)</div>~s', $html, $m) ? trim($m[1]) : ''; };
$wrongEmail = ot_http('POST', '/m/order-status.php', $visitor, ['csrf' => $token, 'order' => $refs['wh'], 'email' => 'someone-else@example.test']);
$unknown = ot_http('POST', '/m/order-status.php', $visitor, ['csrf' => $token, 'order' => 'UP-00000000', 'email' => $guestEmail]);
$emailOnly = ot_http('POST', '/m/order-status.php', $visitor, ['csrf' => $token, 'order' => '', 'email' => $guestEmail]);
$otherOrder = ot_http('POST', '/m/order-status.php', $visitor, ['csrf' => $token, 'order' => $refs['orders'], 'email' => $guestEmail]);
ot_check('the right order number with the wrong email is refused', $wrongEmail['status'] === 200 && $wrongEmail['location'] === '' && str_contains($alert($wrongEmail['body']), $failSentence) && ot_status_section($wrongEmail['body']) === '');
ot_check('an order number that does not exist gets the very same answer', $alert($unknown['body']) !== '' && $alert($unknown['body']) === $alert($wrongEmail['body']) && $unknown['status'] === $wrongEmail['status']);
ot_check('an email alone never lists orders', $alert($emailOnly['body']) === $alert($wrongEmail['body']) && !str_contains($emailOnly['body'], $refs['wh']) && !str_contains($emailOnly['body'], $refs['reserved']));
ot_check('the email of one order does not open another customer\'s order', $alert($otherOrder['body']) === $alert($wrongEmail['body']) && $otherOrder['location'] === '');
$noToken = ot_http('POST', '/m/order-status.php', $visitor, ['csrf' => 'not-the-token', 'order' => $refs['wh'], 'email' => $guestEmail]);
ot_check('a lookup without the form token opens nothing', $noToken['location'] === '' && ot_status_section($noToken['body']) === '');
$right = ot_http('POST', '/m/order-status.php', $visitor, ['csrf' => $token, 'order' => ' '.strtolower($refs['wh']).' ', 'email' => ' '.strtoupper($guestEmail).' ']);
$shown = ot_http('GET', $right['location'] !== '' ? ot_path($right['location']) : '/m/order-status.php', $visitor);
ot_check('the right order number and email open the order status', $right['status'] === 303 && str_contains($right['location'], '/m/order-status.php?o='.$refs['wh']) && str_contains(ot_status_section($shown['body']), 'TRK1234567890'), $right['status'].' '.$right['location']);
$db->query("DELETE FROM m_rate WHERE rkey LIKE 'order-status:%'");
$blockedAt = 0;
for ($i = 1; $i <= 14 && $blockedAt === 0; $i++) {
    $try = ot_http('POST', '/m/order-status.php', $visitor, ['csrf' => $token, 'order' => 'UP-0000000'.($i % 10), 'email' => $guestEmail]);
    if ($try['status'] === 429) $blockedAt = $i;
}
$whileBlocked = ot_http('POST', '/m/order-status.php', $visitor, ['csrf' => $token, 'order' => $refs['wh'], 'email' => $guestEmail]);
ot_check('lookups are limited to ten per address in fifteen minutes', $blockedAt === 11, 'blocked at '.$blockedAt);
ot_check('while limited, even the right answer is refused, so the limit is not a way to test guesses', $whileBlocked['status'] === 429 && $whileBlocked['location'] === '' && ot_status_section($whileBlocked['body']) === '');
$db->query("DELETE FROM m_rate WHERE rkey LIKE 'order-status:%'");

/* the order page: signed-out visitors are sent to the lookup, the ownership rule is untouched */
$anon = [];
$orderPage = ot_http('GET', '/m/order.php?ref='.$refs['wh'], $anon);
ot_check('a signed-out visitor who opens an order link is taken to the lookup with the order number kept', in_array($orderPage['status'], [302, 303], true) && str_contains($orderPage['location'], '/m/order-status.php?o='.$refs['wh']), $orderPage['status'].' '.$orderPage['location']);
$orderSource = (string)file_get_contents(__DIR__.'/../m/order.php');
/* The pay mode at the top of the file ("Pay now" on a reserved order, go-live audit #33) accepts the signed order link, as
   the status page does. The order view below it does not: that is the part this check reads. */
$orderView = (string)substr($orderSource, (int)strpos($orderSource, "\$ref = strtoupper(trim((string)(\$_GET['ref']"));
ot_check('the order page still requires the account id or a verified email', str_contains($orderView, "(string)\$order['user_id'] === \$custId") && str_contains($orderView, 'customer_email_verified($custEmail)') && !str_contains($orderView, 'order_status_link_valid') && strlen($orderView) < strlen($orderSource));

ot_check('the order page, the shipped email and the status page share one carrier link', function_exists('order_carrier_track_url') && str_contains($orderSource, 'order_carrier_track_url(') && !str_contains($orderSource, 'function track_url')
    && order_carrier_track_url('USPS', '9400 1') === 'https://tools.usps.com/go/TrackConfirmAction?tLabels=9400%201'
    && order_carrier_track_url('ups ground', '1Z9') === 'https://www.ups.com/track?tracknum=1Z9'
    && order_carrier_track_url('FedEx', '77') === 'https://www.fedex.com/fedextrack/?trknbr=77'
    && order_carrier_track_url('DHL Express', 'JD01') === 'https://www.dhl.com/global-en/home/tracking.html?tracking-id=JD01'   /* the global page serves every country (audit #122) */
    && order_carrier_track_url('GIG Logistics', 'G-1') === 'https://giglogistics.com/track-shipment/'   /* GIG's own tracking page (audit #122) */
    && order_carrier_track_url('Kwik Delivery', 'K-1') === 'https://www.google.com/search?q=Kwik%20Delivery%20tracking%20K-1');

/* the thank-you page, as the guest who just checked out */
[$thankYou, $thankErr] = ot_render('m/thankyou.php', ['mlast_ref' => $refs['reserved']], ['get' => ['ref' => $refs['reserved']]]);
ot_check('the guest thank-you page offers the status link instead of "View in my account"', str_contains($thankYou, 'Tracking Test Bottle') && preg_match('~href="[^"]*/m/order-status\.php\?o='.$refs['reserved'].'&amp;x=[0-9]+&amp;s=[a-f0-9]{64}"~', $thankYou) === 1
    && !str_contains($thankYou, 'View in my account') && !str_contains($thankYou, 'Manage subscriptions') && !preg_match('/PHP (Fatal|Parse) error/', $thankErr), $thankErr);
$thankSource = (string)file_get_contents(__DIR__.'/../m/thankyou.php');
ot_check('a signed-in customer keeps "View in my account" on the thank-you page', str_contains($thankSource, 'View in my account') && str_contains($thankSource, 'Manage subscriptions'));

/* the order emails */
$totals = ['subtotal' => 45000, 'shipping' => 2500, 'tax' => 0, 'total' => 47500, 'currency' => 'NGN'];
$items = [['name' => 'Tracking Test Bottle', 'qty' => 1, 'line' => 45000]];
$db->query("DELETE FROM m_email_queue WHERE to_email='{$guestEmail}' AND flow IN ('order_reserved','order_confirmation','account_payment_link')");
queue_order_confirmation($guestEmail, 'Tola Guest', $refs['reserved'], $items, $totals, false);
$reservedMail = ot_mail($db, 'order_reserved', $guestEmail);
ot_check('the order-reserved email links to the order status, not the account sign-in', count($reservedMail) === 1 && ot_status_link($reservedMail[0]['html'], $refs['reserved']) !== '' && !str_contains($reservedMail[0]['html'], '/m/account.php'));
$db->query("DELETE FROM m_email_queue WHERE to_email='{$guestEmail}' AND flow='order_reserved'");
queue_order_confirmation($guestEmail, 'Tola Guest', $refs['reserved'], $items, $totals, true);
$paidMail = ot_mail($db, 'order_confirmation', $guestEmail);
ot_check('the order-confirmed email carries the status link next to the receipt', count($paidMail) === 1 && ot_status_link($paidMail[0]['html'], $refs['reserved']) !== '' && str_contains($paidMail[0]['html'], '/m/receipt.php'));
$db->query("DELETE FROM m_email_queue WHERE to_email='{$guestEmail}' AND flow='order_confirmation'");
bank_transfer_queue_reserved_email($db, $refs['bank']);
$bankReserved = ot_mail($db, 'order_reserved', $guestEmail);
ot_check('the bank-transfer reservation email carries the status link', count($bankReserved) === 1 && ot_status_link($bankReserved[0]['html'], $refs['bank']) !== '' && str_contains($bankReserved[0]['html'], 'payment-proof.php'));
bank_transfer_queue_paid_email($db, $refs['bank']);
$bankPaid = ot_mail($db, 'order_confirmation', $guestEmail);
ot_check('the payment-received email opens the order status, not the account sign-in', count($bankPaid) === 1 && ot_status_link($bankPaid[0]['html'], $refs['bank']) !== '' && !str_contains($bankPaid[0]['html'], '/m/account.php'));
order_payment_link_email($db, $refs['reserved']);
$payLink = ot_mail($db, 'account_payment_link', $guestEmail);
ot_check('the payment reminder carries the status link as well', count($payLink) === 1 && ot_status_link($payLink[0]['html'], $refs['reserved']) !== '');

/* a reserved order on the status page */
$reservedLink = $hasLink ? order_status_link($refs['bank']) : '';
$r1 = []; $reservedOpen = ot_http('GET', $reservedLink !== '' ? ot_path($reservedLink) : '/m/order-status.php', $r1);
$reservedView = ot_http('GET', $reservedOpen['location'] !== '' ? ot_path($reservedOpen['location']) : '/m/order-status.php', $r1);
$reservedSection = ot_status_section($reservedView['body']);
ot_check('a reserved order says nothing has been charged and offers no upload or payment action', str_contains($reservedSection, '<b>Reserved</b>') && str_contains($reservedSection, 'nothing has been charged') && !str_contains($reservedSection, 'payment-proof.php') && !str_contains($reservedSection, '0123456789'));

/* an address the page cannot read a city from */
$streetLink = $hasLink ? order_status_link($refs['street']) : '';
$s1 = []; $streetOpen = ot_http('GET', $streetLink !== '' ? ot_path($streetLink) : '/m/order-status.php', $s1);
$streetView = ot_http('GET', $streetOpen['location'] !== '' ? ot_path($streetOpen['location']) : '/m/order-status.php', $s1);
ot_check('an address with no city shows the state and country, never a piece of the street', str_contains(ot_status_section($streetView['body']), '>Lagos, Nigeria<')
    && !str_contains($streetView['body'], 'Quiet Estate') && !str_contains($streetView['body'], 'Hidden Close'));

$serverErrors = is_file($serverLog) ? (string)file_get_contents($serverLog) : '';
$ownFiles = '~(order-status\.php|order_mail\.php|operations_control\.php|m/contact\.php|inc/content\.php|m/thankyou\.php|m/order\.php|admin/warehouse\.php|admin/orders\.php)~';
$noise = [];
foreach (preg_split('/\R/', implode("\n", [$serverErrors, $shipErr, $ordersErr, $thankErr])) as $line) {
    if (preg_match('/PHP (Fatal|Parse) error|Uncaught/', $line) || (preg_match('/PHP (Warning|Notice|Deprecated)/', $line) && preg_match($ownFiles, $line))) $noise[] = $line;
}
ot_check('no page raised a PHP error, and the files of this package raised no warning or notice', !$noise, implode(' | ', array_slice($noise, 0, 3)));

$cleanup();
echo $failures === 0 ? "\nORDER TRACKING INTEGRATION PASS\n" : "\n{$failures} ORDER TRACKING FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
