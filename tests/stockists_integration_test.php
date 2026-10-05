<?php
declare(strict_types=1);

/*
 * STOCKIST package integration test (real MySQL). Creates every fixture it needs, cleans its own
 * fixed IDs first, and does not depend on any other test having run.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=stockist-integration-secret-at-least-32-bytes');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/stockists.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/admin/inc.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;

function stockist_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function stockist_exec(mysqli $db, string $sql): void
{
    if (!$db->query($sql)) throw new RuntimeException($db->error.' in: '.$sql);
}
function stockist_value(mysqli $db, string $sql)
{
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException($db->error.' in: '.$sql);
    $row = $result->fetch_row();
    return $row[0] ?? null;
}
function stockist_q(mysqli $db, string $value): string
{
    return "'".$db->real_escape_string($value)."'";
}
function stockist_qty(mysqli $db, string $stockistId, int $productId): int
{
    return (int)stockist_value($db, 'SELECT COALESCE(MAX(qty),0) FROM m_stockist_inventory WHERE stockist_id='.stockist_q($db, $stockistId).' AND product_id='.$productId);
}
function company_qty(mysqli $db, int $productId): int
{
    return (int)stockist_value($db, 'SELECT qty FROM eshop_products WHERE product_id='.$productId);
}
function latest_code(mysqli $db, string $email): string
{
    $html = (string)stockist_value($db, "SELECT html FROM m_email_queue WHERE to_email=".stockist_q($db, $email)." AND flow='account_handover_code' ORDER BY id DESC LIMIT 1");
    return preg_match('/letter-spacing:6px[^>]*>(\d{6})</', $html, $match) ? $match[1] : '';
}
function wrong_code(string $code): string
{
    return $code === '000000' ? '111111' : '000000';
}

/* Run a page in a separate PHP process with the given session, as a web request would. */
function stockist_render(string $page, array $session, array $options = []): array
{
    $root = dirname(__DIR__);
    $payload = base64_encode((string)json_encode([
        'root' => $root,
        'file' => $root.'/'.$page,
        'script' => '/'.$page,
        'session' => $session,
        'get' => $options['get'] ?? [],
        'post' => $options['post'] ?? [],
        'method' => isset($options['post']) ? 'POST' : 'GET',
    ]));
    $code = <<<'PHP'
$s = json_decode(base64_decode($argv[1]), true);
$_SERVER['REQUEST_METHOD'] = $s['method'];
$_SERVER['SCRIPT_NAME'] = $s['script'];
$_SERVER['PHP_SELF'] = $s['script'];
$_SERVER['REQUEST_URI'] = $s['script'];
$_GET = $s['get'];
$_POST = $s['post'];
require $s['root'].'/m/inc/lib.php';
foreach ($s['session'] as $key => $value) $_SESSION[$key] = $value;
chdir(dirname($s['file']));
require $s['file'];
PHP;
    $env = array_merge(getenv(), ['APP_ENV' => 'test'], $options['env'] ?? []);
    $errorFile = tempnam(sys_get_temp_dir(), 'stkt');
    $command = [PHP_BINARY, '-d', 'error_reporting=E_ALL', '-d', 'log_errors=1', '-d', 'html_errors=0', '-r', $code, '--', $payload];
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $errorFile, 'w']], $pipes, $root, $env);
    if (!is_resource($process)) return ['', 'could not start php'];
    fclose($pipes[0]);
    $output = (string)stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    proc_close($process);
    $errors = (string)file_get_contents($errorFile);
    @unlink($errorFile);
    return [$output, $errors];
}
/* No fatal error anywhere, and no warning or notice raised by this package's files. */
function stockist_render_clean(string $errors): bool
{
    if (preg_match('/PHP (Fatal|Parse) error/i', $errors)) return false;
    foreach (preg_split('/\R/', $errors) as $line) {
        if (preg_match('/PHP (Warning|Notice|Deprecated)/i', $line) && preg_match('~(stockist|warehouse\.php)~i', $line)) return false;
    }
    return true;
}

/* ---- Fixtures ---------------------------------------------------------------------------- */

$members = ['STKT-M1', 'STKT-M2', 'STKT-M3', 'STKT-M4', 'STKT-GHOST'];
$memberList = implode(',', array_map(static fn(string $m): string => stockist_q($db, $m), $members));
$orderRefs = ['STKT-O1', 'STKT-O2', 'STKT-O3', 'STKT-O4'];
$orderList = implode(',', array_map(static fn(string $r): string => stockist_q($db, $r), $orderRefs));
$productIds = [917001, 917002, 917003];
$productList = implode(',', $productIds);

/* Clean fixed IDs first. */
$oldStockists = [];
$result = $db->query("SELECT stockist_id FROM m_stockists WHERE member_id IN ({$memberList})");
while ($row = $result->fetch_row()) $oldStockists[] = stockist_q($db, (string)$row[0]);
if ($oldStockists) {
    $list = implode(',', $oldStockists);
    stockist_exec($db, "DELETE FROM m_stockist_movements WHERE stockist_id IN ({$list})");
    stockist_exec($db, "DELETE FROM m_stockist_inventory WHERE stockist_id IN ({$list})");
    stockist_exec($db, "DELETE FROM m_stockist_purchase_items WHERE request_ref IN (SELECT request_ref FROM m_stockist_purchases WHERE stockist_id IN ({$list}))");
    stockist_exec($db, "DELETE FROM m_stockist_purchases WHERE stockist_id IN ({$list})");
    stockist_exec($db, "DELETE FROM m_stockist_transfers WHERE from_stockist_id IN ({$list}) OR to_stockist_id IN ({$list})");
    stockist_exec($db, "DELETE FROM m_stockist_handover_codes WHERE stockist_id IN ({$list})");
    stockist_exec($db, "DELETE FROM m_stockist_counter_sale_items WHERE sale_ref IN (SELECT sale_ref FROM m_stockist_counter_sales WHERE stockist_id IN ({$list}))");
    stockist_exec($db, "DELETE FROM m_stockist_counter_sales WHERE stockist_id IN ({$list})");
    stockist_exec($db, "DELETE FROM m_stockists WHERE stockist_id IN ({$list})");
}
stockist_exec($db, "DELETE FROM m_stockist_handover_codes WHERE order_ref IN ({$orderList})");
stockist_exec($db, "DELETE FROM m_fulfillment_actions WHERE order_ref IN ({$orderList})");
stockist_exec($db, "DELETE FROM m_order_items WHERE order_id IN (SELECT id FROM m_orders WHERE ref IN ({$orderList}))");
stockist_exec($db, "DELETE FROM m_orders WHERE ref IN ({$orderList})");
stockist_exec($db, "DELETE FROM m_email_queue WHERE to_email LIKE 'stkt-%@example.test'");
stockist_exec($db, "DELETE FROM m_account_credentials WHERE person_ref LIKE 'STKT-P%'");
stockist_exec($db, "DELETE FROM m_people WHERE legacy_distributor_id IN ({$memberList})");
@$db->query("DELETE FROM m_stock_movements WHERE product_id IN ({$productList})");
stockist_exec($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$productList})");

/* The test's own catalogue rows. A fresh database has no legacy catalogue, so the table is created
   here if needed (test only; the application never creates tables). */
stockist_exec($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id INT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$columns = [
    'price' => 'DECIMAL(14,2) NOT NULL DEFAULT 0', 'dp' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
    'points' => 'DECIMAL(14,4) NOT NULL DEFAULT 0', 'bv' => 'DECIMAL(14,4) NOT NULL DEFAULT 0',
    'status' => "VARCHAR(24) NOT NULL DEFAULT '0'", 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''",
    'image' => "VARCHAR(190) NOT NULL DEFAULT ''", 'description' => 'TEXT NULL', 'category' => "VARCHAR(80) NOT NULL DEFAULT ''",
];
foreach ($columns as $name => $definition) {
    $exists = (int)stockist_value($db, "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND COLUMN_NAME=".stockist_q($db, $name));
    if ($exists === 0) stockist_exec($db, "ALTER TABLE eshop_products ADD COLUMN `{$name}` {$definition}");
}
stockist_exec($db, "DELETE FROM eshop_products WHERE product_id IN ({$productList})");
stockist_exec($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,status,sku,image,description,category) VALUES
    (917001,'Stockist Test Capsules',30,25,25,25,20,'1','STKT-917001','','Stockist fixture','test'),
    (917002,'Stockist Test Scarce',30,25,25,25,1,'1','STKT-917002','','Stockist fixture','test'),
    (917003,'Stockist Test No Member Price',30,0,25,25,10,'1','STKT-917003','','Stockist fixture','test')");
catalog_publications(true);

stockist_exec($db, "INSERT IGNORE INTO m_countries (country_code,name,currency,currency_symbol,sales_rate,commission_rate,enabled,sort_order,updated_by) VALUES
    ('NG','Nigeria','NGN','N',1500,1000,1,20,'stockist-test'),('US','United States','USD','$',1,1,1,10,'stockist-test')");
countries_all(false, true);
$ng = country_get('NG');
$ngRate = (float)$ng['sales_rate'];

$people = [
    ['STKT-M1', 'STKT-P1', 'Ada Stockist', 'stkt-m1@example.test'],
    ['STKT-M2', 'STKT-P2', 'Bayo Stockist', 'stkt-m2@example.test'],
    ['STKT-M3', 'STKT-P3', 'Chidi Partner', 'stkt-m3@example.test'],
    ['STKT-M4', 'STKT-P4', 'Dana Stockist', 'stkt-m4@example.test'],
];
$insertPerson = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,commission_eligible,status,source_record_sha256) VALUES (?,'distributor',?,?,?,?,1,'active',?)");
$insertCredential = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at) VALUES (?,?,'active',NOW())");
$credentialHash = password_hash('stockist-test-password', PASSWORD_BCRYPT, ['cost' => 4]);
foreach ($people as [$memberId, $personRef, $name, $email]) {
    $emailHash = hash('sha256', $email);
    $digest = hash('sha256', 'stockist-test|'.$memberId);
    $insertPerson->bind_param('ssssss', $personRef, $memberId, $email, $emailHash, $name, $digest);
    $insertPerson->execute();
    $insertCredential->bind_param('ss', $personRef, $credentialHash);
    $insertCredential->execute();
}
function person_row(mysqli $db, string $memberId): array
{
    $stmt = $db->prepare('SELECT * FROM m_people WHERE legacy_distributor_id=? LIMIT 1');
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: [];
}
$p1 = person_row($db, 'STKT-M1');
$p2 = person_row($db, 'STKT-M2');
$p3 = person_row($db, 'STKT-M3');
$p4 = person_row($db, 'STKT-M4');
setting_save($db, 'stockist.enabled', false, 'stockist-test', 'test starts with the programme off');

/* ---- Applications and approval ------------------------------------------------------------ */

$application = ['name' => 'Ada Pickup Point', 'phone' => '08030000101', 'email' => 'stkt-m1@example.test', 'address' => '12 Allen Avenue', 'city' => 'Lagos', 'state' => 'Lagos', 'country_code' => 'NG'];
[$ok, $stockistA] = stockist_apply($db, $p1, $application);
stockist_check('a Brand Partner can apply and the application is pending', $ok && stockist_value($db, 'SELECT status FROM m_stockists WHERE stockist_id='.stockist_q($db, (string)$stockistA)) === 'pending');
[$dupOk, $dupMessage] = stockist_apply($db, $p1, $application);
stockist_check('a second open application from the same Brand Partner is refused', !$dupOk && str_contains($dupMessage, 'already'));
[$badOk] = stockist_apply($db, $p3, array_merge($application, ['country_code' => 'ZZ']));
stockist_check('an application needs a country we sell in', !$badOk);
stockist_check('a pending stockist cannot use the panel', stockist_panel_stockist($db, $p1) === null);
[$approved, $approveMessage] = stockist_decide($db, (string)$stockistA, 'approve', 'OP-FULFIL');
$panelA = stockist_panel_stockist($db, $p1);
stockist_check('admin approval activates the stockist and opens the panel', $approved && $panelA !== null && $panelA['stockist_id'] === $stockistA);

stockist_exec($db, "INSERT INTO m_stockists (stockist_id,member_id,name,phone,email,address,city,country_code,status) VALUES ('STK-STKTGHOST','STKT-GHOST','Ghost Point','0800','ghost@example.test','1 Nowhere','Lagos','NG','pending')");
[$ghostOk, $ghostMessage] = stockist_decide($db, 'STK-STKTGHOST', 'approve', 'OP-FULFIL');
stockist_check('approval is refused when the applicant is not an active Brand Partner', !$ghostOk && str_contains($ghostMessage, 'not an active partner'));
[$rejectNoNote] = stockist_decide($db, 'STK-STKTGHOST', 'reject', 'OP-FULFIL');
[$rejectOk] = stockist_decide($db, 'STK-STKTGHOST', 'reject', 'OP-FULFIL', 'Not a Brand Partner');
stockist_check('rejecting needs a reason and then records it', !$rejectNoNote && $rejectOk && stockist_value($db, "SELECT decision_note FROM m_stockists WHERE stockist_id='STK-STKTGHOST'") === 'Not a Brand Partner');

[, $stockistB] = stockist_apply($db, $p2, array_merge($application, ['name' => 'Bayo Pickup', 'email' => 'stkt-m2@example.test', 'city' => 'Abuja', 'state' => 'FCT']));
stockist_decide($db, (string)$stockistB, 'approve', 'OP-FULFIL');
[, $stockistUS] = stockist_apply($db, $p4, array_merge($application, ['name' => 'Dana Pickup', 'email' => 'stkt-m4@example.test', 'city' => 'Irving', 'state' => 'TX', 'country_code' => 'US', 'phone' => '+1 214 555 0100']));
stockist_decide($db, (string)$stockistUS, 'approve', 'OP-FULFIL');
$stockistA = (string)$stockistA;
$stockistB = (string)$stockistB;
$stockistUS = (string)$stockistUS;

/* ---- Pickup options and the programme switch ---------------------------------------------- */

stockist_check('no pickup options while the programme is switched off', stockist_pickup_options('NG') === []);
[$closedOk, $closedMessage] = stockist_purchase_create($db, $stockistA, [917001 => 2], 'bank_transfer', '', 'partner:STKT-M1');
stockist_check('no stock purchase requests while the programme is switched off', !$closedOk && str_contains($closedMessage, 'not open'));
[$noReason] = stockist_settings_save($db, ['enabled' => '1', 'handover_code_minutes' => '60', 'delivery_fee_points_per_bottle' => '1'], 'OP-ADMIN', '');
[$settingsOk] = stockist_settings_save($db, ['enabled' => '1', 'handover_code_minutes' => '60', 'delivery_fee_points_per_bottle' => '1'], 'OP-ADMIN', 'Launch stockist pickup');
stockist_check('switching the programme on needs a reason and is audited', !$noReason && $settingsOk && stockist_enabled()
    && (int)stockist_value($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='stockist.enabled' AND changed_by='OP-ADMIN' AND reason='Launch stockist pickup'") >= 1);
$ngOptions = stockist_pickup_options('NG');
$ngIds = array_column($ngOptions, 'stockist_id');
$usIds = array_column(stockist_pickup_options('US'), 'stockist_id');
$optionA = array_values(array_filter($ngOptions, static fn(array $o): bool => $o['stockist_id'] === $stockistA))[0] ?? [];
stockist_check('pickup options list active stockists in the shopper\'s country only', in_array($stockistA, $ngIds, true) && in_array($stockistB, $ngIds, true)
    && !in_array($stockistUS, $ngIds, true) && in_array($stockistUS, $usIds, true) && !in_array($stockistA, $usIds, true));
stockist_check('each pickup option carries stockist_id, label and city', ($optionA['label'] ?? '') === 'Ada Pickup Point' && ($optionA['city'] ?? '') === 'Lagos'
    && preg_match('/^stockist:[A-Za-z0-9_-]{1,70}$/', 'stockist:'.$stockistA) === 1);
stockist_decide($db, $stockistB, 'suspend', 'OP-FULFIL', 'Stock check');
stockist_check('a suspended stockist leaves the pickup list and loses the panel', !in_array($stockistB, array_column(stockist_pickup_options('NG'), 'stockist_id'), true) && stockist_panel_stockist($db, $p2) === null);
stockist_decide($db, $stockistB, 'reactivate', 'OP-FULFIL');

/* ---- Stock purchases ------------------------------------------------------------------------ */

[$ok, $purchase1] = stockist_purchase_create($db, $stockistA, [917001 => 2, 917002 => '0'], 'bank_transfer', 'First order', 'partner:STKT-M1');
$request = stockist_purchase_get($db, (string)$purchase1) ?? [];
$unitMember = price_usd_to_local(25.0, $ng);
stockist_check('a purchase request is priced at the member price in the stockist\'s currency', $ok && $request['currency'] === 'NGN'
    && (float)$request['total_local'] === round($unitMember * 2, 2) && (float)$request['total_usd'] === 50.0 && (float)$request['sales_rate'] === $ngRate
    && (float)$request['total_local'] !== round(price_usd_to_local(30.0, $ng) * 2, 2));
stockist_check('at the owner\'s Nigeria rate that is NGN 75,000 for two bottles', $ngRate !== 1500.0 || (float)$request['total_local'] === 75000.0);
[$noPriceOk, $noPriceMessage] = stockist_purchase_create($db, $stockistA, [917003 => 1], 'bank_transfer', '', 'partner:STKT-M1');
stockist_check('a product without a member price cannot be ordered', !$noPriceOk && str_contains($noPriceMessage, 'no member price'));
[$paystackOk, $paystackMessage] = stockist_purchase_create($db, $stockistA, [917001 => 1], 'paystack', '', 'partner:STKT-M1');
stockist_check('Paystack is refused while it is not set up', !$paystackOk && str_contains($paystackMessage, 'Paystack is not available'));
$pay = stockist_purchase_payment_instructions($request);
stockist_check('bank transfer instructions carry the request reference and amount', $pay['payment_reference'] === $purchase1 && (float)$pay['amount'] === (float)$request['total_local']);

[$earlyOk] = stockist_purchase_fulfil($db, (string)$purchase1, 'OP-FULFIL');
stockist_check('an unpaid request cannot be fulfilled', !$earlyOk && company_qty($db, 917001) === 20);
[$paidOk] = stockist_purchase_confirm_payment($db, (string)$purchase1, 'GTB-TRX-0001', 'OP-FINANCE');
stockist_check('finance records the payment', $paidOk && stockist_value($db, 'SELECT status FROM m_stockist_purchases WHERE request_ref='.stockist_q($db, (string)$purchase1)) === 'paid');
[$sameOk, $sameMessage] = stockist_purchase_fulfil($db, (string)$purchase1, 'OP-FINANCE');
stockist_check('the operator who recorded the payment cannot fulfil it', !$sameOk && str_contains($sameMessage, 'Maker-checker') && company_qty($db, 917001) === 20);
[$fulfilOk, $fulfilMessage] = stockist_purchase_fulfil($db, (string)$purchase1, 'OP-FULFIL');
stockist_check('fulfilment moves company stock to the stockist', $fulfilOk && company_qty($db, 917001) === 18 && stockist_qty($db, $stockistA, 917001) === 2
    && stockist_value($db, 'SELECT status FROM m_stockist_purchases WHERE request_ref='.stockist_q($db, (string)$purchase1)) === 'fulfilled'
    && (int)stockist_value($db, "SELECT COUNT(*) FROM m_stockist_movements WHERE reason='purchase' AND reference=".stockist_q($db, (string)$purchase1)) === 1);
[$againOk] = stockist_purchase_fulfil($db, (string)$purchase1, 'OP-FULFIL-2');
stockist_check('a fulfilled request cannot move stock twice', !$againOk && company_qty($db, 917001) === 18 && stockist_qty($db, $stockistA, 917001) === 2);

[, $shortRef] = stockist_purchase_create($db, $stockistA, [917001 => 3, 917002 => 5], 'bank_transfer', '', 'partner:STKT-M1');
stockist_purchase_confirm_payment($db, (string)$shortRef, 'GTB-TRX-0002', 'OP-FINANCE');
[$shortOk, $shortMessage] = stockist_purchase_fulfil($db, (string)$shortRef, 'OP-FULFIL');
stockist_check('fulfilment is refused when company stock is short', !$shortOk && str_contains($shortMessage, 'Not enough company stock'));
stockist_check('a refused fulfilment leaves nothing half-done', company_qty($db, 917001) === 18 && company_qty($db, 917002) === 1
    && stockist_qty($db, $stockistA, 917001) === 2 && stockist_qty($db, $stockistA, 917002) === 0
    && stockist_value($db, 'SELECT status FROM m_stockist_purchases WHERE request_ref='.stockist_q($db, (string)$shortRef)) === 'paid'
    && (int)stockist_value($db, 'SELECT COUNT(*) FROM m_stockist_movements WHERE reference='.stockist_q($db, (string)$shortRef)) === 0);
[$rejectPaidNo] = stockist_purchase_reject($db, (string)$shortRef, 'OP-FINANCE', 'Not enough stock');
[$rejectPaidYes] = stockist_purchase_reject($db, (string)$shortRef, 'OP-ADMIN', 'Not enough stock; refund sent', true);
stockist_check('only an admin can reject a paid request', !$rejectPaidNo && $rejectPaidYes);

[, $paystackRef] = stockist_purchase_create($db, $stockistA, [917001 => 6], 'bank_transfer', '', 'partner:STKT-M1');
$paystackRef = (string)$paystackRef;
$attempt = $paystackRef.'-ABC123';
stockist_exec($db, "UPDATE m_stockist_purchases SET payment_method='paystack',paystack_reference=".stockist_q($db, $attempt).' WHERE request_ref='.stockist_q($db, $paystackRef));
$minor = (int)round((float)stockist_value($db, 'SELECT total_local FROM m_stockist_purchases WHERE request_ref='.stockist_q($db, $paystackRef)) * 100);
[$wrongAmountOk] = stockist_purchase_paystack_apply($db, ['status' => 'success', 'reference' => $attempt, 'id' => '5550001', 'amount_minor' => $minor - 100, 'currency' => 'NGN']);
[$paystackPaid] = stockist_purchase_paystack_apply($db, ['status' => 'success', 'reference' => $attempt, 'id' => '5550001', 'amount_minor' => $minor, 'currency' => 'NGN']);
[$paystackReplay] = stockist_purchase_paystack_apply($db, ['status' => 'success', 'reference' => $attempt, 'id' => '5550001', 'amount_minor' => $minor, 'currency' => 'NGN']);
stockist_check('a verified Paystack payment must match the amount exactly, and is recorded once', !$wrongAmountOk && $paystackPaid && $paystackReplay
    && stockist_value($db, 'SELECT CONCAT(status,\'|\',paid_by,\'|\',paid_reference) FROM m_stockist_purchases WHERE request_ref='.stockist_q($db, $paystackRef)) === 'paid|paystack|paystack:5550001');
[$paystackFulfil] = stockist_purchase_fulfil($db, $paystackRef, 'OP-FULFIL');
stockist_check('a Paystack-paid request is fulfilled by an operator', $paystackFulfil && company_qty($db, 917001) === 12 && stockist_qty($db, $stockistA, 917001) === 8);

/* ---- Handover of routed orders --------------------------------------------------------------- */

function stockist_order(mysqli $db, string $ref, string $email, string $location, string $paymentStatus, int $qty): void
{
    $status = $paymentStatus === 'captured' ? 'paid' : 'reserved';
    $name = 'Buyer '.$ref;
    $phone = '';
    $total = 30.0 * $qty;
    $stmt = $db->prepare("INSERT INTO m_orders (ref,email,name,phone,address,subtotal,total,currency,amount_expected,amount_captured,payment_provider,payment_status,paid_at,status,fulfillment_location,fulfillment_stage,country_code)
        VALUES (?,?,?,?,'Lagos',?,?,'NGN',?,?,'manual',?,IF(?='captured',NOW(),NULL),?,?,'unassigned','NG')");
    $captured = $paymentStatus === 'captured' ? $total : 0.0;
    $stmt->bind_param('ssssddddssss', $ref, $email, $name, $phone, $total, $total, $total, $captured, $paymentStatus, $paymentStatus, $status, $location);
    if (!$stmt->execute()) throw new RuntimeException($stmt->error);
    $orderId = (int)$db->insert_id;
    $item = $db->prepare("INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES (?,917001,'Stockist Test Capsules',?,30)");
    $item->bind_param('ii', $orderId, $qty);
    $item->execute();
}
stockist_order($db, 'STKT-O1', 'stkt-buyer1@example.test', 'stockist:'.$stockistA, 'captured', 2);
stockist_order($db, 'STKT-O2', 'stkt-buyer2@example.test', 'stockist:'.$stockistA, 'unpaid', 1);
stockist_order($db, 'STKT-O3', 'stkt-buyer3@example.test', 'stockist:'.$stockistB, 'captured', 1);
stockist_order($db, 'STKT-O4', 'stkt-buyer4@example.test', 'stockist:'.$stockistA, 'captured', 50);

[$unpaidOk, $unpaidMessage] = stockist_handover_issue($db, 'STKT-O2', $stockistA, 'partner:STKT-M1');
stockist_check('no code for an unpaid order', !$unpaidOk && str_contains($unpaidMessage, 'not paid'));
[$elsewhereOk, $elsewhereMessage] = stockist_handover_issue($db, 'STKT-O3', $stockistA, 'partner:STKT-M1');
stockist_check('no code for an order routed to another stockist', !$elsewhereOk && str_contains($elsewhereMessage, 'not routed'));
[$issueOk, $issueMessage] = stockist_handover_issue($db, 'STKT-O1', $stockistA, 'partner:STKT-M1');
$code = latest_code($db, 'stkt-buyer1@example.test');
$stored = (string)stockist_value($db, "SELECT code_hash FROM m_stockist_handover_codes WHERE order_ref='STKT-O1'");
stockist_check('a paid routed order gets a 6-digit code emailed to the buyer (account_handover_code)', $issueOk && str_contains($issueMessage, 'email') && strlen($code) === 6);
stockist_check('the code is stored hashed, never in clear', $stored !== '' && !str_contains($stored, $code) && password_verify($code, $stored));

[$wrongOk, $wrongMessage] = stockist_handover_confirm($db, 'STKT-O1', $stockistA, wrong_code($code), 'partner:STKT-M1');
stockist_check('a wrong code is refused and counted', !$wrongOk && str_contains($wrongMessage, 'not right')
    && (int)stockist_value($db, "SELECT attempts FROM m_stockist_handover_codes WHERE order_ref='STKT-O1'") === 1
    && stockist_qty($db, $stockistA, 917001) === 8 && stockist_value($db, "SELECT fulfillment_stockist_id FROM m_orders WHERE ref='STKT-O1'") === '');
stockist_exec($db, "UPDATE m_stockist_handover_codes SET expires_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE order_ref='STKT-O1'");
[$expiredOk, $expiredMessage] = stockist_handover_confirm($db, 'STKT-O1', $stockistA, $code, 'partner:STKT-M1');
stockist_check('an expired code is refused, even when it is right', !$expiredOk && str_contains($expiredMessage, 'expired') && stockist_qty($db, $stockistA, 917001) === 8);

stockist_handover_issue($db, 'STKT-O1', $stockistA, 'partner:STKT-M1');
$code = latest_code($db, 'stkt-buyer1@example.test');
stockist_check('a new code resets the attempts', (int)stockist_value($db, "SELECT attempts FROM m_stockist_handover_codes WHERE order_ref='STKT-O1'") === 0
    && (int)stockist_value($db, "SELECT issue_count FROM m_stockist_handover_codes WHERE order_ref='STKT-O1'") === 2);
$lastMessage = '';
for ($i = 0; $i < STOCKIST_HANDOVER_MAX_ATTEMPTS; $i++) [, $lastMessage] = stockist_handover_confirm($db, 'STKT-O1', $stockistA, wrong_code($code), 'partner:STKT-M1');
[$lockedOk, $lockedMessage] = stockist_handover_confirm($db, 'STKT-O1', $stockistA, $code, 'partner:STKT-M1');
stockist_check('after 5 wrong codes even the right code is refused', str_contains($lastMessage, 'No attempts left') && !$lockedOk && str_contains($lockedMessage, 'Too many wrong codes') && stockist_qty($db, $stockistA, 917001) === 8);

stockist_handover_issue($db, 'STKT-O1', $stockistA, 'partner:STKT-M1');
$code = latest_code($db, 'stkt-buyer1@example.test');
[$handOk, $handMessage] = stockist_handover_confirm($db, 'STKT-O1', $stockistA, $code, 'partner:STKT-M1');
$order1 = $db->query("SELECT status,fulfillment_stage,fulfillment_stockist_id FROM m_orders WHERE ref='STKT-O1'")->fetch_assoc();
stockist_check('the right code takes the order\'s stock from the stockist', $handOk && stockist_qty($db, $stockistA, 917001) === 6
    && (int)stockist_value($db, "SELECT COUNT(*) FROM m_stockist_movements WHERE reason='handover' AND reference='STKT-O1' AND delta=-2") === 1);
stockist_check('handover sets fulfillment_stockist_id to the stockist\'s Brand Partner ID and marks the order delivered', $order1['fulfillment_stockist_id'] === 'STKT-M1'
    && $order1['status'] === 'delivered' && $order1['fulfillment_stage'] === 'delivered');
stockist_check('handover writes the fulfilment action the weekly engine pays the delivery fee on', (int)stockist_value($db, "SELECT COUNT(*) FROM m_fulfillment_actions WHERE order_ref='STKT-O1' AND action_type='handover' AND to_stage='delivered' AND warehouse_scope=".stockist_q($db, 'stockist:'.$stockistA)) === 1
    && (int)stockist_value($db, "SELECT COUNT(*) FROM m_orders o JOIN m_people p ON p.legacy_distributor_id=o.fulfillment_stockist_id AND p.account_kind='distributor'
        WHERE o.ref='STKT-O1' AND o.payment_status IN ('captured','partially_refunded')
          AND EXISTS (SELECT 1 FROM m_fulfillment_actions f WHERE f.order_ref=o.ref AND f.action_type IN ('deliver','handover'))") === 1);
[$replayOk, $replayMessage] = stockist_handover_confirm($db, 'STKT-O1', $stockistA, $code, 'partner:STKT-M1');
stockist_check('a used code cannot hand the order over twice', !$replayOk && str_contains($replayMessage, 'already been handed over') && stockist_qty($db, $stockistA, 917001) === 6);

stockist_handover_issue($db, 'STKT-O4', $stockistA, 'partner:STKT-M1');
$code4 = latest_code($db, 'stkt-buyer4@example.test');
[$bigOk, $bigMessage] = stockist_handover_confirm($db, 'STKT-O4', $stockistA, $code4, 'partner:STKT-M1');
stockist_check('handover is refused when the stockist lacks the stock, and nothing changes', !$bigOk && str_contains($bigMessage, 'Not enough stock')
    && stockist_qty($db, $stockistA, 917001) === 6 && stockist_value($db, "SELECT fulfillment_stockist_id FROM m_orders WHERE ref='STKT-O4'") === ''
    && stockist_value($db, "SELECT used_at FROM m_stockist_handover_codes WHERE order_ref='STKT-O4'") === null);
for ($i = 0; $i < STOCKIST_HANDOVER_MAX_ISSUES - 1; $i++) stockist_handover_issue($db, 'STKT-O4', $stockistA, 'partner:STKT-M1');
[$capOk, $capMessage] = stockist_handover_issue($db, 'STKT-O4', $stockistA, 'partner:STKT-M1');
stockist_check('codes per order are capped', !$capOk && str_contains($capMessage, 'already had'));

/* ---- Counter sales --------------------------------------------------------------------------- */

$salesBefore = (int)stockist_value($db, 'SELECT COUNT(*) FROM m_stockist_counter_sales WHERE stockist_id='.stockist_q($db, $stockistA));
[$retailOk, $retailRef] = stockist_counter_sale($db, $stockistA, ['name' => 'Walk In', 'phone' => '0802'], [917001 => 1], 'partner:STKT-M1');
$retailTotal = (float)stockist_value($db, 'SELECT total_local FROM m_stockist_counter_sales WHERE sale_ref='.stockist_q($db, (string)$retailRef));
stockist_check('a walk-in counter sale is priced at retail and takes the stock', $retailOk && $retailTotal === price_usd_to_local(30.0, $ng) && stockist_qty($db, $stockistA, 917001) === 5);
[$memberOk, $memberRef] = stockist_counter_sale($db, $stockistA, ['name' => 'Chidi Partner', 'member_id' => 'STKT-M3'], [917001 => 1], 'partner:STKT-M1');
stockist_check('a Brand Partner at the counter pays the member price', $memberOk
    && stockist_value($db, 'SELECT CONCAT(price_channel,\'|\',total_local) FROM m_stockist_counter_sales WHERE sale_ref='.stockist_q($db, (string)$memberRef)) === 'member_placed|'.number_format(price_usd_to_local(25.0, $ng), 2, '.', '')
    && stockist_qty($db, $stockistA, 917001) === 4);
[$unknownOk] = stockist_counter_sale($db, $stockistA, ['name' => 'Someone', 'member_id' => 'NO-SUCH-ID'], [917001 => 1], 'partner:STKT-M1');
[$overOk, $overMessage] = stockist_counter_sale($db, $stockistA, ['name' => 'Big Buyer'], [917001 => 99], 'partner:STKT-M1');
stockist_check('counter sales refuse an unknown Brand Partner ID and overselling, recording nothing', !$unknownOk && !$overOk && str_contains($overMessage, 'Not enough stock')
    && stockist_qty($db, $stockistA, 917001) === 4
    && (int)stockist_value($db, 'SELECT COUNT(*) FROM m_stockist_counter_sales WHERE stockist_id='.stockist_q($db, $stockistA)) === $salesBefore + 2);

/* ---- Transfers, damage, never negative ------------------------------------------------------- */

[$trOk, $transfer1] = stockist_transfer_request($db, $stockistA, $stockistB, 917001, 2, 'partner:STKT-M1');
stockist_check('a transfer request moves nothing until approved', $trOk && stockist_qty($db, $stockistA, 917001) === 4 && stockist_qty($db, $stockistB, 917001) === 0);
[$approveOk] = stockist_transfer_decide($db, (string)$transfer1, 'approve', 'OP-FULFIL');
stockist_check('an approved transfer moves the stock between stockists', $approveOk && stockist_qty($db, $stockistA, 917001) === 2 && stockist_qty($db, $stockistB, 917001) === 2
    && (int)stockist_value($db, 'SELECT COUNT(*) FROM m_stockist_movements WHERE reference='.stockist_q($db, (string)$transfer1)." AND reason IN ('transfer_out','transfer_in')") === 2);
[$crossOk] = stockist_transfer_request($db, $stockistA, $stockistUS, 917001, 1, 'partner:STKT-M1');
[$tooManyOk] = stockist_transfer_request($db, $stockistA, $stockistB, 917001, 3, 'partner:STKT-M1');
stockist_check('transfers stay in one country and cannot ask for more than is on hand', !$crossOk && !$tooManyOk);
[, $transfer2] = stockist_transfer_request($db, $stockistA, $stockistB, 917001, 2, 'partner:STKT-M1');
[$noReasonDamage] = stockist_damage_writeoff($db, $stockistA, 917001, 1, '', 'partner:STKT-M1');
[$damageOk, $damageRef] = stockist_damage_writeoff($db, $stockistA, 917001, 1, 'Broken seal', 'partner:STKT-M1');
stockist_check('a damage write-off needs a reason and records it', !$noReasonDamage && $damageOk && stockist_qty($db, $stockistA, 917001) === 1
    && stockist_value($db, "SELECT note FROM m_stockist_movements WHERE reason='damage' AND reference=".stockist_q($db, (string)$damageRef)) === 'Broken seal');
[$belowOk, $belowMessage] = stockist_transfer_decide($db, (string)$transfer2, 'approve', 'OP-FULFIL');
stockist_check('approving a transfer that would go below zero is refused and moves nothing', !$belowOk && str_contains($belowMessage, 'Not enough stock')
    && stockist_qty($db, $stockistA, 917001) === 1 && stockist_qty($db, $stockistB, 917001) === 2
    && stockist_value($db, 'SELECT status FROM m_stockist_transfers WHERE transfer_ref='.stockist_q($db, (string)$transfer2)) === 'requested');
[$rejectNoNoteOk] = stockist_transfer_decide($db, (string)$transfer2, 'reject', 'OP-FULFIL');
[$rejectTransferOk] = stockist_transfer_decide($db, (string)$transfer2, 'reject', 'OP-FULFIL', 'Sender is short');
stockist_check('rejecting a transfer needs a reason', !$rejectNoNoteOk && $rejectTransferOk);

$negativeRefused = false;
$db->begin_transaction();
try {
    stockist_stock_move_tx($db, $stockistA, 917001, -999, 'adjust', 'test', 'negative');
    $db->commit();
} catch (Throwable $error) {
    $db->rollback();
    $negativeRefused = str_contains($error->getMessage(), 'Not enough stock');
}
$constraintHeld = !@$db->query('UPDATE m_stockist_inventory SET qty=-1 WHERE stockist_id='.stockist_q($db, $stockistA).' AND product_id=917001');
stockist_check('stockist stock never goes negative (row lock check and database constraint)', $negativeRefused && $constraintHeld && stockist_qty($db, $stockistA, 917001) === 1);
[$adjustOk] = stockist_adjust($db, $stockistA, 917001, 3, 'Stock take found 3', 'OP-FULFIL');
[$adjustBadOk] = stockist_adjust($db, $stockistA, 917001, -100, 'Typo', 'OP-FULFIL');
stockist_check('admin count corrections need a reason and cannot go below zero', $adjustOk && !$adjustBadOk && stockist_qty($db, $stockistA, 917001) === 4);
[$closeOk, $closeMessage] = stockist_decide($db, $stockistA, 'close', 'OP-FULFIL', 'Moving away');
stockist_check('a stockist with stock on hand cannot be closed', !$closeOk && str_contains($closeMessage, 'units on hand'));

/* ---- Reports and CSV ------------------------------------------------------------------------- */

stockist_counter_sale($db, $stockistA, ['name' => '=HYPERLINK("http://x")'], [917001 => 1], 'partner:STKT-M1');
$today = date('Y-m-d');
$movementReasons = array_unique(array_column(stockist_report_rows($db, $stockistA, 'movements', $today, $today), 'reason'));
stockist_check('the movements report shows every kind of stock change', !array_diff(['purchase', 'handover', 'sale', 'transfer_out', 'damage', 'adjust'], $movementReasons));
$handoverRows = stockist_report_rows($db, $stockistA, 'handovers', $today, $today);
stockist_check('the handovers report lists the handed-over order and no code data', count($handoverRows) === 1 && $handoverRows[0]['order_ref'] === 'STKT-O1' && !isset($handoverRows[0]['code_hash']));
stockist_check('the purchases, sales, transfers and stock reports return rows', count(stockist_report_rows($db, $stockistA, 'purchases', $today, $today)) >= 3
    && count(stockist_report_rows($db, $stockistA, 'sales', $today, $today)) === 3 && count(stockist_report_rows($db, $stockistA, 'transfers', $today, $today)) === 2
    && (int)(stockist_report_rows($db, $stockistA, 'inventory', $today, $today)[0]['units_on_hand'] ?? -1) === 3);
$csv = stockist_csv(stockist_report_rows($db, $stockistA, 'sales', $today, $today));
stockist_check('the CSV has a header row and neutralises spreadsheet formulas', str_starts_with($csv, 'sale_ref,date,buyer_name') && str_contains($csv, "'=HYPERLINK") && !preg_match('/(^|,)"?=HYPERLINK/m', $csv));

/* ---- Permissions and pages ------------------------------------------------------------------- */

stockist_check('a Brand Partner who is not a stockist has no panel access', stockist_panel_stockist($db, $p3) === null);
$csrf = 'stockist-test-csrf-token';
$partner = static fn(string $personRef): array => ['m_person_ref' => $personRef, 'm_business_login_at' => time(), 'm_last_seen' => time(), 'm_csrf' => $csrf];
[$out3, $err3] = stockist_render('m/stockist/index.php', $partner('STKT-P3'));
stockist_check('the panel page refuses a signed-in partner who is not a stockist', str_contains($out3, 'not an active stockist') && !str_contains($out3, 'Units on hand') && str_contains($out3, '</html>') && stockist_render_clean($err3));
[$outGuest] = stockist_render('m/stockist/index.php', []);
stockist_check('the panel page shows nothing to a visitor who is not signed in', !str_contains($outGuest, 'Units on hand') && !str_contains($outGuest, 'Ada Pickup Point'));
[$out1, $err1] = stockist_render('m/stockist/index.php', $partner('STKT-P1'));
stockist_check('the panel opens for the active stockist', str_contains($out1, 'Units on hand') && str_contains($out1, 'Ada Pickup Point') && str_contains($out1, '</html>') && stockist_render_clean($err1));
$pagesOk = true;
foreach (['orders', 'stock', 'purchase', 'sales', 'transfers', 'reports', 'apply'] as $page) {
    [$out, $err] = stockist_render('m/stockist/'.$page.'.php', $partner('STKT-P1'));
    if (!str_contains($out, '</html>') || !stockist_render_clean($err)) { $pagesOk = false; echo "  page {$page}: ".substr(trim($err), 0, 400)."\n"; }
}
stockist_check('every stockist panel page renders for the stockist without errors', $pagesOk);
[$outOrders] = stockist_render('m/stockist/orders.php', $partner('STKT-P1'));
$latest4 = latest_code($db, 'stkt-buyer4@example.test');
stockist_check('the orders page lists routed orders and never shows a code', str_contains($outOrders, 'STKT-O4') && $latest4 !== '' && !str_contains($outOrders, $latest4));
$salesCount = (int)stockist_value($db, 'SELECT COUNT(*) FROM m_stockist_counter_sales WHERE stockist_id='.stockist_q($db, $stockistA));
[$outCsrf] = stockist_render('m/stockist/sales.php', $partner('STKT-P1'), ['post' => ['csrf' => 'wrong', 'buyer_name' => 'Forged', 'qty' => ['917001' => '1']]]);
stockist_check('a panel POST without the CSRF token changes nothing', str_contains($outCsrf, 'session expired')
    && (int)stockist_value($db, 'SELECT COUNT(*) FROM m_stockist_counter_sales WHERE stockist_id='.stockist_q($db, $stockistA)) === $salesCount);
$beforePageSale = stockist_qty($db, $stockistA, 917001);
[$outSale] = stockist_render('m/stockist/sales.php', $partner('STKT-P1'), ['post' => ['csrf' => $csrf, 'buyer_name' => 'Page Buyer', 'qty' => ['917001' => '1']]]);
stockist_check('a panel POST with the CSRF token records the sale', str_contains($outSale, 'recorded') && stockist_qty($db, $stockistA, 917001) === $beforePageSale - 1);

$operatorHash = password_hash('stockist-operator-password', PASSWORD_BCRYPT, ['cost' => 4]);
$operatorsJson = (string)json_encode([
    ['id' => 'OP-ADMIN', 'email' => 'op-admin@example.test', 'password_hash' => $operatorHash, 'role' => 'admin'],
    ['id' => 'OP-FIN', 'email' => 'op-fin@example.test', 'password_hash' => $operatorHash, 'role' => 'finance'],
    ['id' => 'OP-VIEW', 'email' => 'op-view@example.test', 'password_hash' => $operatorHash, 'role' => 'viewer'],
], JSON_UNESCAPED_SLASHES);
$admin = static fn(string $id, string $role): array => [
    'm_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $id,
    'm_admin_role' => $role, 'm_admin_email' => strtolower($id).'@example.test', 'm_admin_session_version' => 1, 'm_csrf' => $csrf,
];
$adminEnv = ['env' => ['ADMIN_OPERATORS_JSON' => $operatorsJson]];
$adminPages = [
    ['m/admin/stockists.php', [], 'Programme settings'],
    ['m/admin/stockist-view.php', ['id' => $stockistA], 'Correct the count'],
    ['m/admin/stockist-purchases.php', [], 'Stockist stock purchases'],
    ['m/admin/stockist-transfers.php', ['status' => 'all'], 'Stockist transfers'],
    ['m/admin/warehouse.php', [], 'Buyer collects from the stockist'],
];
$adminOk = true;
foreach ($adminPages as [$page, $get, $needle]) {
    [$out, $err] = stockist_render($page, $admin('OP-ADMIN', 'admin'), $adminEnv + ['get' => $get]);
    if (!str_contains($out, $needle) || !str_contains($out, '</html>') || !stockist_render_clean($err)) { $adminOk = false; echo "  admin page {$page}: ".substr(trim($err), 0, 400)."\n"; }
}
stockist_check('every stockist admin page renders for an admin without errors', $adminOk);
[$outViewer] = stockist_render('m/admin/stockists.php', $admin('OP-VIEW', 'viewer'), $adminEnv);
stockist_check('a viewer operator cannot open the stockist admin pages', str_contains($outViewer, 'does not permit') && !str_contains($outViewer, 'Programme settings'));
[$outFinTransfers] = stockist_render('m/admin/stockist-transfers.php', $admin('OP-FIN', 'finance'), $adminEnv);
stockist_check('finance cannot open stockist transfers', str_contains($outFinTransfers, 'does not permit'));
[, $finFulfilRef] = stockist_purchase_create($db, $stockistA, [917001 => 1], 'bank_transfer', '', 'partner:STKT-M1');
stockist_purchase_confirm_payment($db, (string)$finFulfilRef, 'GTB-TRX-0009', 'OP-OTHER');
[$outFinFulfil] = stockist_render('m/admin/stockist-purchases.php', $admin('OP-FIN', 'finance'), $adminEnv + ['post' => ['csrf' => $csrf, 'action' => 'fulfil', 'request_ref' => (string)$finFulfilRef]]);
stockist_check('finance can see stock purchases but cannot fulfil them', str_contains($outFinFulfil, 'A fulfilment or admin operator fulfils')
    && stockist_value($db, 'SELECT status FROM m_stockist_purchases WHERE request_ref='.stockist_q($db, (string)$finFulfilRef)) === 'paid');
[$outSettings] = stockist_render('m/admin/stockists.php', $admin('OP-FIN', 'finance'), $adminEnv + ['post' => ['csrf' => $csrf, 'action' => 'settings', 'enabled' => '', 'handover_code_minutes' => '60', 'delivery_fee_points_per_bottle' => '1', 'reason' => 'try']]);
settings_all(true);
stockist_check('only an admin can change stockist settings', str_contains($outSettings, 'Only an admin') && stockist_enabled());
[$outWarehouse] = stockist_render('m/admin/warehouse.php', $admin('OP-ADMIN', 'admin'), $adminEnv + ['post' => ['csrf' => $csrf, 'order_ref' => 'STKT-O4', 'act' => 'deliver', 'warehouse_scope' => 'stockist:'.$stockistA]]);
stockist_check('the warehouse page cannot bypass the buyer-code handover', str_contains($outWarehouse, 'collected from a stockist')
    && stockist_value($db, "SELECT fulfillment_stage FROM m_orders WHERE ref='STKT-O4'") === 'unassigned');
stockist_check('admin routes: fulfilment and finance get only their stockist pages', admin_operator_route_allowed('stockist-transfers.php', 'fulfilment')
    && admin_operator_route_allowed('stockist-purchases.php', 'finance') && !admin_operator_route_allowed('stockist-transfers.php', 'finance')
    && !admin_operator_route_allowed('stockists.php', 'viewer') && !admin_operator_route_allowed('stockists.php', 'stockist'));

setting_save($db, 'stockist.enabled', false, 'stockist-test', 'test finished');

echo $failures === 0 ? "\nSTOCKISTS INTEGRATION PASS\n" : "\n{$failures} STOCKISTS INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
