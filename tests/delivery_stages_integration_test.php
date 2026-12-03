<?php
declare(strict_types=1);

/*
 * The delivery stages and shipping labels (owner's brief, 2026-12-03), against a real database:
 *
 *  A. An order moves Order received > Processing > Shipped > Out for delivery > Delivered. "Out for delivery" is a real
 *     status, may be skipped, and cannot move backward.
 *  B. Marking an order out for delivery, from Admin > Orders or the Warehouse page, emails the customer once and moves
 *     the warehouse stage; delivered still follows from either shipped or out for delivery.
 *  C. Admin > Orders shows the five stages with their counts; the customer's status page shows five steps.
 *  D. A printable 4 x 6 shipping label: from, to, phone, order number and tracking number with barcodes, and pieces
 *     (the owner dropped the "paid, collect no money" line, 2026-12-03). Unpaid or closed orders get no label; a stockist prints only its own depot's orders; the
 *     Nigerian ship-from address is used for Nigerian orders; everything printed is escaped.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
if (strlen((string)getenv('APP_SECRET')) < 32) putenv('APP_SECRET=delivery-stages-ci-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/operations_control.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/order_mail.php';
require_once __DIR__.'/../m/inc/backoffice.php';
require_once __DIR__.'/../m/inc/payment_integrity.php';
mysqli_report(MYSQLI_REPORT_OFF);

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function ds_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.substr(trim((string)preg_replace('/\s+/', ' ', $detail)), 0, 400).']')."\n";
    if (!$ok) $failures++;
}
function ds_order(mysqli $db, string $ref): array { $r = $db->query("SELECT * FROM m_orders WHERE ref='".$db->real_escape_string($ref)."'"); return ($r ? $r->fetch_assoc() : null) ?: []; }
function ds_mail(mysqli $db, string $email, string $like): array
{
    $stmt = $db->prepare('SELECT subject,html,dedupe_key,flow FROM m_email_queue WHERE to_email=? AND subject LIKE ? ORDER BY id');
    $stmt->bind_param('ss', $email, $like); $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* ---------- admin pages: a child PHP process with an operator session ---------- */
$csrf = 'delivery-stages-test-csrf';
$hash = password_hash('delivery-stages-operator', PASSWORD_BCRYPT, ['cost' => 4]);
$operatorsJson = (string)json_encode([
    ['id' => 'OP-DS-ADMIN', 'email' => 'op-ds-admin@example.test', 'password_hash' => $hash, 'role' => 'admin'],
    ['id' => 'OP-DS-DEPOT', 'email' => 'op-ds-depot@example.test', 'password_hash' => $hash, 'role' => 'stockist', 'warehouse_scope' => 'DS-OTHER-DEPOT'],
    ['id' => 'OP-DS-VIEW', 'email' => 'op-ds-view@example.test', 'password_hash' => $hash, 'role' => 'viewer'],
], JSON_UNESCAPED_SLASHES);
function ds_render(string $page, array $session, array $options = []): array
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
    $errorFile = tempnam(sys_get_temp_dir(), 'dstg');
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
$admin = $session('OP-DS-ADMIN', 'admin');

/* ---------- public pages: PHP's built-in server ---------- */
$port = random_int(19901, 20600);
$serverLog = tempnam(sys_get_temp_dir(), 'dssv');
$server = proc_open([PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)],
    [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'a'], 2 => ['file', $serverLog, 'a']], $serverPipes, dirname(__DIR__), array_merge(getenv(), ['APP_ENV' => 'test']));
$up = false;
for ($i = 0; $i < 60 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
register_shutdown_function(static function () use (&$server, $serverLog): void { if (is_resource($server)) { proc_terminate($server); proc_close($server); } @unlink($serverLog); });
function ds_http(string $path, array &$jar): array
{
    global $port;
    $headers = ['Accept: text/html'];
    if ($jar) $headers[] = 'Cookie: '.implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar));
    $context = stream_context_create(['http' => ['method' => 'GET', 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 60, 'header' => implode("\r\n", $headers)."\r\n"]]);
    $body = @file_get_contents('http://127.0.0.1:'.$port.$path, false, $context);
    $lines = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
    $status = 0; $location = '';
    foreach ($lines as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $status = (int)$m[1];
        elseif (stripos($line, 'Location:') === 0) $location = trim(substr($line, 9));
        elseif (stripos($line, 'Set-Cookie:') === 0 && preg_match('/^\s*([^=;\s]+)=([^;]*)/', substr($line, 11), $c)) $jar[$c[1]] = $c[2];
    }
    return ['status' => $status, 'location' => $location, 'body' => (string)$body];
}
function ds_path(string $url): string { $p = parse_url($url); return (string)($p['path'] ?? '').(isset($p['query']) ? '?'.$p['query'] : ''); }
ds_check('the test web server is running', $up);

/* ---------- fixtures ---------- */
$email = 'delivery-stages@example.test';
$refs = ['orders' => 'UP-D5A60001', 'wh' => 'UP-D5A60002', 'skip' => 'UP-D5A60003', 'unpaid' => 'UP-D5A60004', 'us' => 'UP-D5A60005', 'closed' => 'UP-D5A60006'];
$refList = "'".implode("','", $refs)."'";
$savedShipFrom = [(string)setting('content.company.ship_from_ng', ''), (string)setting('content.company.ship_phone_ng', '')];
$cleanup = static function () use ($db, $refList, $email): void {
    $db->query("DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM (SELECT id FROM m_orders WHERE ref IN ({$refList})) x)");
    foreach (['m_order_state_events', 'm_fulfillment_actions'] as $table) $db->query("DELETE FROM {$table} WHERE order_ref IN ({$refList})");
    $db->query("DELETE FROM m_orders WHERE ref IN ({$refList})");
    $db->query("DELETE FROM m_email_queue WHERE to_email='{$email}'");
    $db->query("DELETE FROM m_rate WHERE rkey LIKE 'order-status:%'");
};
$cleanup();
$insert = static function (string $ref, string $status, string $payment, string $stage, string $location, string $country, string $name, string $address, string $carrier = '', string $tracking = '') use ($db, $email): int {
    $currency = $country === 'NG' ? 'NGN' : 'USD'; $state = $country === 'NG' ? 'Lagos' : 'TX';
    $captured = $payment === 'captured' ? 47500.0 : 0.0;
    $stmt = $db->prepare("INSERT INTO m_orders (ref,email,name,phone,address,subtotal,shipping,total,currency,amount_expected,amount_captured,status,payment_status,payment_provider,fulfillment_stage,fulfillment_location,country_code,ship_country,ship_state,stock_applied,carrier,tracking_number)
        VALUES (?,?,?,'+2348012345678',?,45000,2500,47500,?,47500,?,?,?,'bank_transfer',?,?,?,?,?,0,?,?)");
    $stmt->bind_param('sssssdsssssssss', $ref, $email, $name, $address, $currency, $captured, $status, $payment, $stage, $location, $country, $country, $state, $carrier, $tracking);
    $stmt->execute();
    $id = (int)$db->insert_id;
    $db->query("INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES ({$id},900201,'Delivery Test Bottle',2,22500),({$id},900202,'Delivery Test Two',1,0)");
    return $id;
};
$ordersId = $insert($refs['orders'], 'shipped', 'captured', 'shipped', '', 'NG', 'Ada Delivery', '14 Palm Close, Ikeja Lagos 100271, Nigeria', 'GIG', 'GIG123456789');
$insert($refs['wh'], 'shipped', 'captured', 'shipped', 'DS-WH', 'NG', 'Bola <b>Rider</b>', '2 Marina Road, Lagos Island Lagos 101001, Nigeria', 'Kwik', 'KWK-55501');
$skipId = $insert($refs['skip'], 'shipped', 'captured', 'shipped', '', 'NG', 'Chidi Skip', '9 Allen Avenue, Ikeja Lagos 100271, Nigeria', 'GIG', 'GIG000111');
$insert($refs['unpaid'], 'reserved', 'unpaid', 'unassigned', '', 'NG', 'Dayo Unpaid', '1 Unpaid Street, Lagos, Nigeria');
$insert($refs['us'], 'processing', 'captured', 'packed', 'DS-WH', 'US', 'Erin Texas', '400 Main St, Dallas TX 75201, United States');
$insert($refs['closed'], 'delivered', 'captured', 'delivered', '', 'NG', 'Funmi Closed', '5 Closed Road, Lagos, Nigeria', 'GIG', 'GIG999');

/* ================= A. the status machine ================= */
ds_check('shipped can move to out for delivery, and out for delivery to delivered', order_transition_allowed('shipped', 'out_for_delivery') && order_transition_allowed('out_for_delivery', 'delivered'));
ds_check('out for delivery is optional: shipped can still move straight to delivered', order_transition_allowed('shipped', 'delivered'));
ds_check('nothing moves backward or skips ahead to out for delivery', !order_transition_allowed('out_for_delivery', 'shipped') && !order_transition_allowed('processing', 'out_for_delivery')
    && !order_transition_allowed('delivered', 'out_for_delivery') && !order_transition_allowed('paid', 'out_for_delivery'));
ds_check('the stage has plain names for staff and partners', order_status_label('out_for_delivery') === 'Out for delivery' && backoffice_status_label('out_for_delivery') === 'Out for delivery'
    && backoffice_pill_class('out_for_delivery') === 'ok' && order_status_label('cancelled') === 'Canceled');
ds_check('a parcel out for delivery has left the shelf: a refund before its return does not restock it', payment_refund_restock_due(['status' => 'out_for_delivery', 'fulfillment_stage' => 'shipped']) === false
    && payment_refund_restock_due(['status' => 'processing', 'fulfillment_stage' => 'out_for_delivery']) === false);
ds_check('the status fits the order status column', strlen('out_for_delivery') <= 20);

/* ================= B. out for delivery from Admin > Orders and from the Warehouse page ================= */
[$out, $err] = ds_render('m/admin/orders.php', $admin, ['get' => ['id' => $refs['orders']], 'post' => ['csrf' => $csrf, 'act' => 'status', 'oid' => (string)$ordersId, 'status' => 'out_for_delivery', 'carrier' => 'GIG', 'tracking_number' => 'GIG123456789']]);
$row = ds_order($db, $refs['orders']);
$mail = ds_mail($db, $email, '%'.$refs['orders'].' is out for delivery');
ds_check('Admin > Orders marks a shipped order out for delivery and says the email is queued', ($row['status'] ?? '') === 'out_for_delivery' && str_contains($out, 'Out-for-delivery email queued.'), $err.' '.substr(strip_tags($out), 0, 300));
ds_check('the customer gets one out-for-delivery email with the order number, carrier, tracking number and a tracking link', count($mail) === 1 && ($mail[0]['flow'] ?? '') === 'shipping'
    && str_contains((string)$mail[0]['html'], 'GIG123456789') && str_contains((string)$mail[0]['html'], 'should reach you today') && str_contains((string)$mail[0]['html'], 'order-status.php'), json_encode($mail));
ds_check('the warehouse stage moves with it, and the change is in the audit trail', ($row['fulfillment_stage'] ?? '') === 'out_for_delivery'
    && (int)$db->query("SELECT COUNT(*) FROM m_order_state_events WHERE order_ref='{$refs['orders']}' AND from_status='shipped' AND to_status='out_for_delivery'")->fetch_row()[0] === 1
    && (int)$db->query("SELECT COUNT(*) FROM m_fulfillment_actions WHERE order_ref='{$refs['orders']}' AND action_type='out' AND to_stage='out_for_delivery'")->fetch_row()[0] === 1);
order_shipment_recorded($db, $refs['orders'], 'out_for_delivery', 'OP-DS-ADMIN');
ds_check('telling the customer twice sends one email', count(ds_mail($db, $email, '%'.$refs['orders'].' is out for delivery')) === 1);
[$out2] = ds_render('m/admin/orders.php', $admin, ['get' => ['id' => $refs['orders']], 'post' => ['csrf' => $csrf, 'act' => 'status', 'oid' => (string)$ordersId, 'status' => 'delivered', 'carrier' => 'GIG', 'tracking_number' => 'GIG123456789']]);
$row = ds_order($db, $refs['orders']);
ds_check('from out for delivery it is marked delivered, the warehouse stage follows and the delivery email goes', ($row['status'] ?? '') === 'delivered' && ($row['fulfillment_stage'] ?? '') === 'delivered' && str_contains($out2, 'Delivery email queued.'), substr(strip_tags($out2), 0, 300));

$skipResult = order_fulfillment_update($db, $skipId, 'delivered', 'GIG', 'GIG000111', 'OP-DS-ADMIN');
ds_check('an order can still go from shipped straight to delivered', !empty($skipResult['ok']) && ds_order($db, $refs['skip'])['status'] === 'delivered');
$back = order_fulfillment_update($db, $skipId, 'out_for_delivery', 'GIG', 'GIG000111', 'OP-DS-ADMIN');
ds_check('a delivered order cannot be set back to out for delivery', empty($back['ok']) && ds_order($db, $refs['skip'])['status'] === 'delivered');

$early = fulfillment_stage_action($db, $refs['us'], 'out', 'OP-DS-ADMIN', 'DS-WH');
ds_check('the Warehouse page refuses "out for delivery" before the parcel has shipped', empty($early['ok']) && ds_order($db, $refs['us'])['status'] === 'processing', json_encode($early));
[$whOut, $whErr] = ds_render('m/admin/warehouse.php', $admin, ['post' => ['csrf' => $csrf, 'order_ref' => $refs['wh'], 'warehouse_scope' => 'DS-WH', 'act' => 'out']]);
$whRow = ds_order($db, $refs['wh']);
ds_check('the Warehouse page records "out for delivery": status, stage and email', ($whRow['status'] ?? '') === 'out_for_delivery' && ($whRow['fulfillment_stage'] ?? '') === 'out_for_delivery'
    && str_contains($whOut, 'Out-for-delivery email queued.') && count(ds_mail($db, $email, '%'.$refs['wh'].' is out for delivery')) === 1, $whErr.' '.json_encode([$whRow['status'] ?? '', $whRow['fulfillment_stage'] ?? '']));
ds_check('the Warehouse page offers the step by name', str_contains($whOut, '<option value="out">Out for delivery</option>'));
$whDeliver = fulfillment_stage_action($db, $refs['wh'], 'deliver', 'OP-DS-ADMIN', 'DS-WH');
ds_check('the Warehouse page delivers an order that was out for delivery', !empty($whDeliver['ok']) && ds_order($db, $refs['wh'])['status'] === 'delivered', json_encode($whDeliver));
$db->query("UPDATE m_orders SET status='out_for_delivery',fulfillment_stage='out_for_delivery' WHERE ref='{$refs['wh']}'");

/* ================= C. the five stages, for staff and for the customer ================= */
[$list, $listErr] = ds_render('m/admin/orders.php', $admin);
$stages = (string)(preg_match('~<div[^>]*id="order-stages"[^>]*>(.*?)</div>~s', $list, $m) ? $m[1] : '');
ds_check('Admin > Orders shows the five stages in order with their counts', $stages !== '' && preg_match('~Order received.*Processing.*Shipped.*Out for delivery <b>\d+</b>.*Delivered~s', $stages) === 1
    && preg_match('~Out for delivery <b>([0-9,]+)</b>~', $stages, $c) === 1 && (int)str_replace(',', '', $c[1]) >= 1, $listErr.' '.$stages);
ds_check('each stage opens the list filtered to it, and the filter offers Out for delivery and Returned', str_contains($stages, 'status=out_for_delivery') && str_contains($list, '<option value="out_for_delivery"') && str_contains($list, '<option value="returned"'));
[$filtered] = ds_render('m/admin/orders.php', $admin, ['get' => ['status' => 'out_for_delivery', 'from' => '2000-01-01', 'to' => date('Y-m-d')]]);
ds_check('the filtered list shows the order out for delivery with a readable pill', str_contains($filtered, $refs['wh']) && str_contains($filtered, '>out for delivery</span>') && !str_contains($filtered, $refs['skip']));

$jar = [];
$open = ds_http(ds_path(order_status_url($refs['wh'])), $jar);
$view = ds_http($open['location'] !== '' ? ds_path($open['location']) : '/m/order-status.php', $jar);
$section = (string)substr($view['body'], (int)strpos($view['body'], 'id="order-status"'));
ds_check('the customer status page shows five steps with "Out for delivery" reached and "Delivered" not yet', $view['status'] === 200
    && preg_match('~Order received</div>.*Processing</div>.*Shipped</div>.*class="n done"><div class="dot">&#10003;</div>Out for delivery</div>\s*<div class="n "><div class="dot"></div>Delivered</div>~s', $section) === 1
    && str_contains($section, '<b>Out for delivery</b>'), 'open '.$open['status'].' view '.$view['status'].' '.substr(strip_tags($section), 0, 300));

/* ================= D. the shipping label ================= */
ds_check('the barcode matches Code 128 set B worked out independently (ReportLab table)', implode('', code128_widths('UP-7EAC0001')) === '2112142131313131211221323121311321131113231313211231221231221231221232214112122331112'
    && implode('', code128_widths('GIG 123456789')) === '2112142113132313112113132122221232212232112211322212312132122231123121313112223211221123312331112');
ds_check('text a barcode cannot carry gives no barcode', code128_widths('') === [] && code128_widths("caf\u{e9}") === [] && code128_svg("A\nB") === '');

setting_save($db, 'content.company.ship_from_ng', '', 'OP-DS-ADMIN', 'delivery stages test');
setting_save($db, 'content.company.ship_phone_ng', '', 'OP-DS-ADMIN', 'delivery stages test');
settings_all(true);
[$label, $labelErr] = ds_render('m/admin/label.php', $admin, ['get' => ['ref' => $refs['wh']]]);
ds_check('a label has the sender, the receiver, the phone, the order and tracking numbers with barcodes and pieces', $labelErr === ''
    && str_contains($label, '@page{size:4in 6in') && str_contains($label, esc(company_setting('legal_name')))
    && str_contains($label, 'Bola &lt;b&gt;Rider&lt;/b&gt;') && !str_contains($label, '<b>Rider</b>')
    && str_contains($label, '2 Marina Road<br>') && str_contains($label, 'Lagos Island Lagos 101001<br>') && str_contains($label, 'Tel +2348012345678')
    && str_contains($label, '>'.$refs['wh'].'</div>') && str_contains($label, 'aria-label="Barcode '.$refs['wh'].'"')
    && str_contains($label, 'Kwik KWK-55501') && str_contains($label, 'aria-label="Barcode KWK-55501"') && str_contains($label, 'Pieces: <b>3</b>') && !str_contains($label, 'Collect no money') && !str_contains($label, 'PAID IN FULL'),
    $labelErr.' '.substr(strip_tags($label), 0, 400));

ds_check('with nothing set in Site settings, a Nigerian label ships from 104 Obafemi Awolowo Street, Ikeja (owner, 2026-12-03)',
    str_contains($label, '104 Obafemi Awolowo Street, Ikeja, Lagos, Nigeria') && !str_contains($label, esc(company_setting('address'))));
setting_save($db, 'content.company.ship_from_ng', '7 Depot Road, Ikeja, Lagos', 'OP-DS-ADMIN', 'delivery stages test');
setting_save($db, 'content.company.ship_phone_ng', '+234 800 000 0000', 'OP-DS-ADMIN', 'delivery stages test');
settings_all(true);
[$batch, $batchErr] = ds_render('m/admin/label.php', $admin, ['get' => ['refs' => $refs['wh'].','.$refs['us'].','.$refs['unpaid'].','.$refs['closed'].',UP-NOSUCH1']]);
$nigerian = (string)substr($batch, (int)strpos($batch, 'aria-label="Shipping label '.$refs['wh'].'"'), 3000);
$american = (string)substr($batch, (int)strpos($batch, 'aria-label="Shipping label '.$refs['us'].'"'), 3000);
ds_check('several labels print at once, one per page', substr_count($batch, '<section class="label"') === 2 && str_contains($batch, 'Print 2 labels'), $batchErr);
ds_check('a Nigerian order ships from the Nigerian address in Site settings; an American one from the company address', str_contains($nigerian, '7 Depot Road, Ikeja, Lagos') && str_contains($nigerian, 'Tel +234 800 000 0000')
    && !str_contains($american, '7 Depot Road') && str_contains($american, esc(company_setting('address'))));
ds_check('an order with no tracking number yet still gets a label that says to add it', str_contains($american, 'Add the carrier and tracking number on the order'));
ds_check('unpaid, delivered and unknown orders get no label, and the page says why', str_contains($batch, $refs['unpaid'].': not paid, so no label') && str_contains($batch, $refs['closed'].': Delivered, so no label')
    && str_contains($batch, 'UP-NOSUCH1: no such order') && !str_contains($batch, 'Dayo Unpaid') && !str_contains($batch, 'Funmi Closed'));

[$depotLabel] = ds_render('m/admin/label.php', $session('OP-DS-DEPOT', 'stockist'), ['get' => ['ref' => $refs['wh']]]);
ds_check('a stockist cannot print a label for an order outside its depot', str_contains($depotLabel, $refs['wh'].': no such order') && !str_contains($depotLabel, 'Marina Road'));
[$viewerLabel] = ds_render('m/admin/label.php', $session('OP-DS-VIEW', 'viewer'), ['get' => ['ref' => $refs['wh']]]);
ds_check('a viewer sign-in cannot open labels', !str_contains($viewerLabel, 'Marina Road') && !str_contains($viewerLabel, '<section class="label"'));

[$detail] = ds_render('m/admin/orders.php', $admin, ['get' => ['id' => $refs['us']]]);
ds_check('Admin > Orders offers "Print shipping label" on a paid order', str_contains($detail, 'href="/m/admin/label.php?ref='.$refs['us'].'"'));
[$detailClosed] = ds_render('m/admin/orders.php', $admin, ['get' => ['id' => $refs['closed']]]);
ds_check('and not on a delivered one', !str_contains($detailClosed, '/m/admin/label.php'));
[$whList] = ds_render('m/admin/warehouse.php', $admin, ['get' => ['warehouse_scope' => 'DS-WH']]);
ds_check('the Warehouse page prints every packed order in one click', str_contains($whList, 'Print labels for 1 packed order') && str_contains($whList, '/m/admin/label.php?refs='.$refs['us']));

[$settings, $settingsErr] = ds_render('m/admin/site-settings.php', $admin);
ds_check('Site settings has the Nigerian ship-from address and phone', str_contains($settings, 'name="ship_from_ng"') && str_contains($settings, 'value="7 Depot Road, Ikeja, Lagos"') && str_contains($settings, 'name="ship_phone_ng"'), $settingsErr);

setting_save($db, 'content.company.ship_from_ng', $savedShipFrom[0], 'OP-DS-ADMIN', 'delivery stages test');
setting_save($db, 'content.company.ship_phone_ng', $savedShipFrom[1], 'OP-DS-ADMIN', 'delivery stages test');
$cleanup();

echo $failures === 0 ? "DELIVERY STAGES PASS\n" : "DELIVERY STAGES FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
