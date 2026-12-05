<?php
declare(strict_types=1);

/*
 * Payments package of the go-live fixes (go-live audit 2026-11-12): no payment is lost, no order is silently
 * cancelled, and unpaid holds cannot empty the store. One section per finding, numbered as in the audit.
 *
 * Paystack is replayed through paystack_http_set() and, for the pages, through the stand-in gateway
 * (tests/fixtures/checkout_gateway_stub.php). Nothing here reaches PayPal, Paystack or the email service.
 *
 * The test sets up what it needs (products, a Nigerian bank account, the payment switches, delivery zones) and puts
 * the switches and zones back when it ends: an earlier file in the suite switches every delivery zone off.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=payments-fix2-integration-secret-32-bytes');
putenv('COMMISSIONS_ENABLED=0');
putenv('PAYSTACK_SECRET_KEY=sk_test_payments_fix2_0001');
putenv('PAYSTACK_PUBLIC_KEY=pk_test_payments_fix2_0001');
putenv('OWNER_ALERT_EMAIL=owner-alerts@example.test');
foreach (['PAYPAL_CLIENT_ID', 'PAYPAL_SECRET', 'PAYPAL_WEBHOOK_ID', 'PAYPAL_MERCHANT_ID', 'PAYPAL_ENV', 'NEW_ORDER_ALERTS', 'TRUST_PROXY_HEADERS'] as $__name) putenv($__name);
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/pay.php';
require_once __DIR__.'/../m/inc/payments.php';
require_once __DIR__.'/../m/inc/paystack.php';
require_once __DIR__.'/../m/inc/bank_transfer.php';
require_once __DIR__.'/../m/inc/operations_control.php';
require_once __DIR__.'/../m/inc/cron_runner.php';
require_once __DIR__.'/../m/admin/inc.php';

$failures = 0; $passes = 0;
function fx2_check(string $name, bool $ok, string $detail = ''): void {
    global $failures, $passes;
    echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? " [{$detail}]" : '')."\n";
    if ($ok) $passes++; else $failures++;
}
function fx2_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function fx2_scalar(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException('query failed: '.$db->error.' :: '.$sql); $row = $r->fetch_row(); return $row[0] ?? null; }
function fx2_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function fx2_qty(mysqli $db, int $productId = 900481): int { return (int)fx2_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id='.$productId); }
function fx2_order(mysqli $db, string $ref): array { return $db->query('SELECT * FROM m_orders WHERE ref='.fx2_q($db, $ref))->fetch_assoc() ?: []; }
function fx2_intent(mysqli $db, string $intentRef): array { return $db->query('SELECT * FROM m_payment_intents WHERE intent_ref='.fx2_q($db, $intentRef))->fetch_assoc() ?: []; }
function fx2_mail(mysqli $db, string $dedupe): array { return $db->query('SELECT * FROM m_email_queue WHERE dedupe_key='.fx2_q($db, $dedupe))->fetch_all(MYSQLI_ASSOC); }
function fx2_owner_key(string $onceKey): string { return 'owner-alert:'.substr(hash('sha256', $onceKey), 0, 40); }
function fx2_text(string $html): string { return trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'))); }
function fx2_totals(int $qty, int $productId = 900481, string $name = 'Fix2 Bottle', float $unit = 30000.0, float $shipping = 5000.0): array {
    $line = $unit * $qty;
    return [
        'items'=>[['product_id'=>$productId, 'name'=>$name, 'qty'=>$qty, 'price'=>$unit, 'sub'=>0, 'line'=>$line, 'unit_bv'=>25.0, 'line_bv'=>25.0 * $qty, 'net_line_sales'=>$line]],
        'subtotal'=>$line, 'commissionable_subtotal'=>$line, 'commissionable_bv'=>25.0 * $qty, 'savings'=>0, 'qty_savings'=>0, 'discount'=>0,
        'shipping'=>$shipping, 'tax'=>0, 'tax_state'=>'', 'total'=>$line + $shipping, 'is_subscription'=>0, 'code'=>'', 'currency'=>'NGN', 'country_code'=>'NG',
    ];
}
$run = strtolower(bin2hex(random_bytes(3)));
function fx2_buyer(string $tag): array {
    global $run;
    return ['email'=>"fx2-{$tag}-{$run}@example.test", 'name'=>'Ada '.ucfirst($tag), 'phone'=>'0803'.str_pad((string)random_int(0, 9999999), 7, '0', STR_PAD_LEFT), 'address'=>'14 Marina Road, Lagos Lagos, Nigeria',
        'line1'=>'14 Marina Road', 'city'=>'Lagos', 'state'=>'Lagos', 'zip'=>'', 'country'=>'NG', 'fulfillment'=>'', 'user_id'=>'', 'purchaser_person_ref'=>''];
}
/* an order placed while no payment method was open: reserved, unpaid, no stock held */
function fx2_reserved_order(mysqli $db, string $email, int $daysOld, float $unit = 30000.0, float $shipping = 7000.0, string $currency = 'NGN', string $country = 'NG'): string {
    $ref = 'UP-'.strtoupper(bin2hex(random_bytes(4)));
    $total = $unit + $shipping;
    fx2_sql($db, 'INSERT INTO m_orders (ref,email,name,phone,address,subtotal,commissionable_subtotal,commissionable_bv,shipping,total,currency,country_code,sales_rate,commission_rate,source,status,payment_status,created_at) VALUES ('
        .fx2_q($db, $ref).','.fx2_q($db, $email).",'Ada Reserved','08030001111','14 Marina Road, Lagos Lagos, Nigeria',{$unit},{$unit},25,{$shipping},{$total},'{$currency}','{$country}',".($currency === 'NGN' ? '1500,1000' : '1,1').",'web','reserved','unpaid',NOW() - INTERVAL {$daysOld} DAY)");
    $orderId = (int)$db->insert_id;
    fx2_sql($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales) VALUES ({$orderId},900481,'Fix2 Bottle',1,{$unit},25,25,{$unit})");
    return $ref;
}
function fx2_proof(mysqli $db, string $orderRef, string $bankRef, string $fileSeed, string $amount): array {
    return payment_proof_record($db, $orderRef, 'guest:fx2@example.test', 'bank_transfer', $bankRef, $amount, 'Ada Buyer',
        ['file'=>'fx2-'.substr(md5($fileSeed), 0, 8).'.pdf', 'sha256'=>hash('sha256', $fileSeed), 'mime'=>'application/pdf', 'size'=>64]);
}

/* ---- Paystack, replayed (no network) ---- */
$GLOBALS['fx2_ps_log'] = []; $GLOBALS['fx2_verify'] = []; $GLOBALS['fx2_tx'] = 8200000 + random_int(1, 90000) * 10;
function fx2_txn(string $reference, int $amountKobo, string $email, string $status = 'success'): array {
    $GLOBALS['fx2_tx']++;
    return ['id'=>$GLOBALS['fx2_tx'], 'domain'=>'test', 'status'=>$status, 'reference'=>$reference, 'amount'=>$amountKobo, 'currency'=>'NGN', 'paid_at'=>gmdate('Y-m-d\TH:i:s.000\Z'),
        'channel'=>'bank_transfer', 'gateway_response'=>'Successful', 'customer'=>['email'=>$email], 'authorization'=>['reusable'=>false]];
}
function fx2_paid(string $reference, int $amountKobo, string $email): array {
    $data = fx2_txn($reference, $amountKobo, $email);
    $hash = hash('sha256', (string)json_encode($data));
    return payment_finalize_paystack($reference, $data, 'charge.success:'.$data['id'], 'PAYSTACK.CHARGE.SUCCESS', $hash);
}
paystack_http_set(static function (string $method, string $url, array $headers, ?string $body): array {
    $payload = $body === null ? [] : (json_decode($body, true) ?: []);
    $path = (string)parse_url($url, PHP_URL_PATH);
    $GLOBALS['fx2_ps_log'][] = ['method'=>$method, 'path'=>$path, 'payload'=>$payload];
    if ($path === '/transaction/initialize') return ['status'=>200, 'body'=>json_encode(['status'=>true, 'message'=>'Authorization URL created', 'data'=>['authorization_url'=>'https://checkout.paystack.com/'.strtolower(substr((string)$payload['reference'], 3, 12)), 'access_code'=>'acc', 'reference'=>$payload['reference']]])];
    if (str_starts_with($path, '/transaction/verify/')) {
        $reference = rawurldecode(substr($path, strlen('/transaction/verify/')));
        $data = $GLOBALS['fx2_verify'][$reference] ?? null;
        if ($data === 'unreachable') return ['status'=>0, 'body'=>''];
        return is_array($data) ? ['status'=>200, 'body'=>json_encode(['status'=>true, 'message'=>'Verification successful', 'data'=>$data])] : ['status'=>400, 'body'=>json_encode(['status'=>false, 'message'=>'Transaction reference not found'])];
    }
    return ['status'=>404, 'body'=>json_encode(['status'=>false, 'message'=>'Not found'])];
});
/* a fresh "browser": payment attempts are remembered per session */
function fx2_new_session(): void { if (session_status() !== PHP_SESSION_ACTIVE) @session_start(); $_SESSION = []; }
function fx2_start(array $totals, array $customer): array { return paystack_checkout_start($totals, $customer, 'NGN'); }

$db = orders_db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$needed = ['order_cancelled_email', 'owner_alert', 'paystack_settle_if_paid', 'payment_reserved_order_open', 'payment_hold_limit_message', 'stock_available_for_on_hand', 'scheduler_status', 'mail_retry_plan', 'checkout_fields_error', 'shipping_us_zip_state', 'bank_transfer_deadline_text', 'cron_lock_name', 'payment_rate_wait_text', 'product_sold_out'];
$missing = array_values(array_filter($needed, static fn($f) => !function_exists($f)));
fx2_check('the functions these fixes add exist', !$missing, implode(', ', $missing));
if ($missing) { echo "\n1 PAYMENTS FIX2 FAILURE(S)\n"; exit(1); }
fx2_check('migration 20261119_048 is applied', (int)fx2_scalar($db, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='m_bank_transfer_orders' AND column_name='client_key'") === 1
    && (int)fx2_scalar($db, "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='m_manual_payment_submissions' AND index_name='uq_manual_live_proof'") >= 1
    && (int)fx2_scalar($db, "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='m_manual_payment_submissions' AND index_name IN ('uq_manual_provider_transaction','uq_manual_proof_hash')") === 0);

/* ---------- fixtures ---------- */
fx2_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0)");
foreach (['price'=>'DECIMAL(14,2) NOT NULL DEFAULT 0', 'points'=>'DECIMAL(14,4) NOT NULL DEFAULT 0', 'bv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0', 'image'=>"VARCHAR(190) NOT NULL DEFAULT ''",
    'description'=>'TEXT NULL', 'category'=>"VARCHAR(80) NOT NULL DEFAULT ''", 'status'=>"VARCHAR(24) NOT NULL DEFAULT '0'", 'sku'=>"VARCHAR(80) NOT NULL DEFAULT ''",
    'dp'=>'DOUBLE NOT NULL DEFAULT 0', 'is_pack'=>'TINYINT(1) NOT NULL DEFAULT 0', 'pack_pv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0', 'image_2'=>"VARCHAR(225) NOT NULL DEFAULT ''",
    'image_3'=>"VARCHAR(225) NOT NULL DEFAULT ''", 'image_4'=>"VARCHAR(225) NOT NULL DEFAULT ''", 'product_type'=>'INT NOT NULL DEFAULT 0'] as $__name => $__definition) {
    $__q = $db->query("SHOW COLUMNS FROM eshop_products LIKE '".$db->real_escape_string($__name)."'");
    if (!$__q || $__q->num_rows === 0) fx2_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$__name}` {$__definition}");
}
fx2_sql($db, 'DELETE FROM m_catalog_publications WHERE product_id IN (900481,900482)');
fx2_sql($db, 'DELETE FROM eshop_products WHERE product_id IN (900481,900482)');
fx2_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
    (900481,'Fix2 Bottle',30,25,25,25,500,'','Test bottle','capsules','1','FX2-900481',0,0,0),
    (900482,'Fix2 Scarce',30,25,25,25,2,'','Test bottle','capsules','1','FX2-900482',0,0,0)");
foreach ([900481, 900482] as $__id) {
    $__row = $db->query("SELECT * FROM eshop_products WHERE product_id={$__id}")->fetch_assoc();
    $__digest = catalog_product_digest($__row);
    $__stmt = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'fx2-test',NOW())");
    $__price = (float)$__row['price']; $__points = (float)$__row['points']; $__bv = (float)$__row['bv']; $__qty = (int)$__row['qty'];
    $__stmt->bind_param('idddis', $__id, $__price, $__points, $__bv, $__qty, $__digest); $__stmt->execute();
}
catalog_publications(true);
fx2_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,enabled=1 WHERE country_code='NG'");
fx2_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,enabled=1 WHERE country_code='US'");
$settingBefore = [];
foreach (['payments.paystack_enabled', 'payments.bank_transfer_enabled', 'payments.paystack_currencies', 'payments.bank_transfer_hold_hours'] as $__key) $settingBefore[$__key] = setting($__key, null);
foreach (['payments.bank_transfer_enabled'=>true, 'payments.paystack_enabled'=>true, 'payments.paystack_currencies'=>['NGN', 'USD']] as $__key => $__value) setting_save($db, $__key, $__value, 'fx2-test', 'payments fix2 fixture');
fx2_sql($db, "DELETE FROM m_settings WHERE setting_key='payments.bank_transfer_hold_hours'");
settings_all(true); countries_all(false, true);
$ng = country_get('NG');
if (bank_account_for('NG', 'NGN') === null) {
    [, $__changeRef] = bank_account_propose($db, 'create', 0, ['country_code'=>'NG', 'currency'=>'NGN', 'bank_name'=>'Test Bank Nigeria', 'account_name'=>'Upward International LLC', 'account_number'=>'0123456789', 'bank_code'=>'058', 'instructions'=>'Use the payment reference as the narration.', 'sort_order'=>10], 'Company collection account', 'fx2-maker');
    $__changeId = (int)fx2_scalar($db, 'SELECT id FROM m_bank_account_changes WHERE change_ref='.fx2_q($db, (string)$__changeRef));
    bank_account_decide($db, $__changeId, 'approve', 'Checked against the bank letter', 'fx2-checker');
}
fx2_check('fixtures: Nigeria can pay by Paystack and bank transfer', $ng !== null && bank_account_for('NG', 'NGN') !== null && paystack_ready()
    && !array_diff(['paystack', 'bank_transfer'], array_column(payment_methods_for($ng, 35000, false), 'method')));

/* ================= 60, 62, 64: unpaid holds ================= */
fx2_check('60: a card attempt holds stock for 60 minutes and a bank transfer for 48 hours by default', payment_card_hold_minutes() === 60 && bank_transfer_hold_hours() === 48);
fx2_check('60: a hold carries at most 12 of one product', payment_hold_max_per_product() === 12 && payment_hold_limit_item(fx2_totals(12)) === null && (payment_hold_limit_item(fx2_totals(13))['qty'] ?? 0) === 13);
$limitMessage = payment_hold_limit_message(fx2_totals(13));
fx2_check('60: the message names the product and says what to do', str_contains($limitMessage, 'up to 12 of each product') && str_contains($limitMessage, '13 of Fix2 Bottle') && str_contains($limitMessage, 'Lower it to 12'), $limitMessage);
fx2_new_session();
$qty0 = fx2_qty($db);
$tooMany = payment_intent_create(fx2_totals(13), fx2_buyer('limit'), 'paystack', 'NGN');
fx2_check('60: the server refuses a card attempt with 13 of one product and holds nothing', $tooMany === null && payment_intent_create_error() === 'hold_quantity_limit' && fx2_qty($db) === $qty0);
$tooManyBank = bank_transfer_reserve(fx2_totals(13), fx2_buyer('limitbt'), $ng, 'NGN');
fx2_check('60: the server refuses a bank-transfer reservation with 13 of one product', empty($tooManyBank['ok']) && ($tooManyBank['code'] ?? '') === 'hold_quantity_limit' && fx2_qty($db) === $qty0, (string)($tooManyBank['code'] ?? ''));
$twelve = payment_intent_create(fx2_totals(12), fx2_buyer('twelve'), 'paystack', 'NGN');
fx2_check('60: twelve of one product is accepted', is_array($twelve) && fx2_qty($db) === $qty0 - 12);
$minutes = (int)fx2_scalar($db, 'SELECT TIMESTAMPDIFF(MINUTE,NOW(),expires_at) FROM m_payment_intents WHERE intent_ref='.fx2_q($db, (string)$twelve['intent_ref']));
fx2_check('60: the attempt expires in 60 minutes, not 3 hours', $minutes >= 58 && $minutes <= 60, (string)$minutes);
payment_intent_fail((string)$twelve['intent_ref'], 'fx2_cleanup');
fx2_check('62: a closed attempt gives its stock back at once', fx2_qty($db) === $qty0);

/* a new attempt from the same shopper replaces the previous open one */
fx2_new_session();
$retryBuyer = fx2_buyer('retry');
$first = fx2_start(fx2_totals(2), $retryBuyer);
$second = fx2_start(fx2_totals(2), $retryBuyer);
$firstRow = fx2_intent($db, (string)$first['reference']);
fx2_check('62: a second attempt from the same browser closes the first', !empty($first['ok']) && !empty($second['ok']) && $firstRow['status'] === 'failed' && $firstRow['failure_code'] === 'replaced_by:'.$second['reference'], $firstRow['status'].' '.$firstRow['failure_code']);
fx2_check('62: retrying holds the bag once, not twice', fx2_qty($db) === $qty0 - 2 && fx2_intent($db, (string)$second['reference'])['status'] === 'awaiting_capture', (string)fx2_qty($db));
payment_intent_fail((string)$second['reference'], 'fx2_cleanup');

/* bank transfer: 48 hours, two open per email, per phone and per network address */
$_SERVER['REMOTE_ADDR'] = '';
$mailBuyer = fx2_buyer('twomail');
$r1 = bank_transfer_reserve(fx2_totals(1), $mailBuyer, $ng, 'NGN');
$r2 = bank_transfer_reserve(fx2_totals(1), ['phone'=>'08035550001'] + $mailBuyer, $ng, 'NGN');
$r3 = bank_transfer_reserve(fx2_totals(1), ['phone'=>'08035550002'] + $mailBuyer, $ng, 'NGN');
fx2_check('64: a third open reservation for one email is refused', !empty($r1['ok']) && !empty($r2['ok']) && empty($r3['ok']) && ($r3['code'] ?? '') === 'too_many_open_reservations', (string)($r3['code'] ?? ''));
$holdHours = (float)fx2_scalar($db, 'SELECT TIMESTAMPDIFF(MINUTE,NOW(),hold_expires_at)/60 FROM m_bank_transfer_orders WHERE order_ref='.fx2_q($db, (string)$r1['ref']));
fx2_check('60: a bank-transfer reservation holds for 48 hours', $holdHours > 47.9 && $holdHours <= 48.0, (string)$holdHours);
$sharedPhone = '0807'.str_pad((string)random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
$p1 = bank_transfer_reserve(fx2_totals(1), ['phone'=>$sharedPhone] + fx2_buyer('ph1'), $ng, 'NGN');
$p2 = bank_transfer_reserve(fx2_totals(1), ['phone'=>'+234 '.substr($sharedPhone, 1, 3).' '.substr($sharedPhone, 4)] + fx2_buyer('ph2'), $ng, 'NGN');
$p3 = bank_transfer_reserve(fx2_totals(1), ['phone'=>$sharedPhone] + fx2_buyer('ph3'), $ng, 'NGN');
fx2_check('64: a third open reservation for one phone number is refused, and the code says it was the phone', !empty($p1['ok']) && !empty($p2['ok']) && ($p3['code'] ?? '') === 'too_many_open_reservations_phone', (string)($p3['code'] ?? ''));
$_SERVER['REMOTE_ADDR'] = '41.58.'.random_int(2, 250).'.'.random_int(2, 250);
$n1 = bank_transfer_reserve(fx2_totals(1), fx2_buyer('net1'), $ng, 'NGN');
$n2 = bank_transfer_reserve(fx2_totals(1), fx2_buyer('net2'), $ng, 'NGN');
$n3 = bank_transfer_reserve(fx2_totals(1), fx2_buyer('net3'), $ng, 'NGN');
fx2_check('60: a third open reservation from one network address is refused, whatever email and phone are typed', !empty($n1['ok']) && !empty($n2['ok']) && ($n3['code'] ?? '') === 'too_many_open_reservations_network', (string)($n3['code'] ?? ''));
fx2_check('60: the network address itself is not stored, only a one-way key', (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_bank_transfer_orders WHERE order_ref='.fx2_q($db, (string)$n1['ref'])." AND client_key REGEXP '^[a-f0-9]{40}$' AND client_key NOT LIKE '%41.58%'") === 1);
$_SERVER['REMOTE_ADDR'] = '102.89.'.random_int(2, 250).'.'.random_int(2, 250);
$n4 = bank_transfer_reserve(fx2_totals(1), fx2_buyer('net4'), $ng, 'NGN');
fx2_check('60: another network address is not held back by it', !empty($n4['ok']));
/* an address that is not a shopper's (unknown, or the server's own proxy) never becomes a shared key */
$proxyKeys = [];
foreach (['', 'not-an-address', '10.0.0.5', '100.64.0.9', '127.0.0.1', '192.168.1.20'] as $__address) { $_SERVER['REMOTE_ADDR'] = $__address; $proxyKeys[] = bank_transfer_client_key(); }
$_SERVER['REMOTE_ADDR'] = '10.0.0.5';
$x1 = bank_transfer_reserve(fx2_totals(1), fx2_buyer('prx1'), $ng, 'NGN'); $x2 = bank_transfer_reserve(fx2_totals(1), fx2_buyer('prx2'), $ng, 'NGN'); $x3 = bank_transfer_reserve(fx2_totals(1), fx2_buyer('prx3'), $ng, 'NGN');
fx2_check('60: an unknown or private address (the server\'s own proxy) is never counted, so it cannot stop the store at two orders', array_unique($proxyKeys) === [''] && !empty($x1['ok']) && !empty($x2['ok']) && !empty($x3['ok']), implode(',', $proxyKeys).' '.($x3['code'] ?? ''));
$_SERVER['REMOTE_ADDR'] = '';
$checkoutSource = (string)file_get_contents(__DIR__.'/../m/checkout.php');
fx2_check('64: the message about two waiting orders no longer tells the shopper to cancel one (there is no cancel button)', !str_contains($checkoutSource, 'Pay or cancel one of them first') && str_contains($checkoutSource, 'too_many_open_reservations_phone') && str_contains($checkoutSource, 'too_many_open_reservations_network') && str_contains($checkoutSource, "Pay one of them and upload your proof, or choose another way to pay."));
fx2_check('62: checkout tells the server when the PayPal window is closed', str_contains($checkoutSource, 'onCancel:function') && str_contains($checkoutSource, '/m/paypal.php?action=cancel'));

/* ================= 18, 57: nothing is cancelled silently ================= */
$job60 = require __DIR__.'/../m/cron.d/60-reserved-orders.php';
$job15 = require __DIR__.'/../m/cron.d/15-bank-transfer-expiry.php';
$btProof = bank_transfer_reserve(fx2_totals(1), fx2_buyer('btproof'), $ng, 'NGN');
$btOpen = bank_transfer_reserve(fx2_totals(1), fx2_buyer('btopen'), $ng, 'NGN');
$btYoung = bank_transfer_reserve(fx2_totals(1), fx2_buyer('btyoung'), $ng, 'NGN');
[$proofOk, $proofRef] = fx2_proof($db, (string)$btProof['ref'], 'NIBSS-FX2-'.$run.'-A', 'fx2-proof-a-'.$run, '35000.00');
fx2_check('18 fixture: three bank-transfer orders, one with a proof waiting', !empty($btProof['ok']) && !empty($btOpen['ok']) && !empty($btYoung['ok']) && $proofOk, (string)$proofRef);
/* proof waiting, placed 8 days ago, pay-by time long past; no proof, placed 8 days ago, hold extended by support; placed 3 days ago */
fx2_sql($db, 'UPDATE m_orders SET created_at=NOW() - INTERVAL 8 DAY WHERE ref IN ('.fx2_q($db, (string)$btProof['ref']).','.fx2_q($db, (string)$btOpen['ref']).')');
fx2_sql($db, 'UPDATE m_orders SET created_at=NOW() - INTERVAL 3 DAY WHERE ref='.fx2_q($db, (string)$btYoung['ref']));
fx2_sql($db, 'UPDATE m_bank_transfer_orders SET hold_expires_at=NOW() - INTERVAL 6 DAY WHERE order_ref='.fx2_q($db, (string)$btProof['ref']));
fx2_sql($db, 'UPDATE m_bank_transfer_orders SET hold_expires_at=NOW() + INTERVAL 1 DAY WHERE order_ref='.fx2_q($db, (string)$btOpen['ref']));
$plainOld = fx2_reserved_order($db, "fx2-plainold-{$run}@example.test", 8);
$plainProof = fx2_reserved_order($db, "fx2-plainproof-{$run}@example.test", 8);
$plainYoung = fx2_reserved_order($db, "fx2-plainyoung-{$run}@example.test", 3);
[$plainProofOk] = fx2_proof($db, $plainProof, 'NIBSS-FX2-'.$run.'-B', 'fx2-proof-b-'.$run, '37000.00');
$mailsTo = static fn(string $email): int => (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_email_queue WHERE to_email='.fx2_q($db, $email));
$youngMailsBefore = $mailsTo("fx2-btyoung-{$run}@example.test"); $plainYoungBefore = $mailsTo("fx2-plainyoung-{$run}@example.test");
$log = []; $job60($log); $job15($log); $job60($log); $job15($log);
fx2_check('18: a bank-transfer order with a proof waiting is still reserved after 8 days and both jobs', fx2_order($db, (string)$btProof['ref'])['status'] === 'reserved'
    && fx2_scalar($db, 'SELECT status FROM m_bank_transfer_orders WHERE order_ref='.fx2_q($db, (string)$btProof['ref'])) === 'proof_submitted', implode(' | ', $log));
fx2_check('18: its stock stays held for staff to apply the payment', (int)fx2_scalar($db, "SELECT COUNT(*) FROM m_inventory_reservations r JOIN m_bank_transfer_orders b ON b.payment_intent_id=r.payment_intent_id WHERE b.order_ref=".fx2_q($db, (string)$btProof['ref'])." AND r.status='held'") === 1);
fx2_check('18: a bank-transfer order whose hold support extended is not cancelled on day 7 by the reserved-orders job', fx2_order($db, (string)$btOpen['ref'])['status'] === 'reserved');
fx2_check('18: bank-transfer customers do not get the generic "pay for your order" reminder', $mailsTo("fx2-btyoung-{$run}@example.test") === $youngMailsBefore);
fx2_check('18: a reserved order with a proof waiting is not cancelled either', $plainProofOk && fx2_order($db, $plainProof)['status'] === 'reserved');
$cancelMail = fx2_mail($db, 'order-cancelled:'.$plainOld);
$cancelText = fx2_text((string)($cancelMail[0]['html'] ?? ''));
fx2_check('57: an unpaid reserved order is cancelled after 7 days and the customer is emailed once', fx2_order($db, $plainOld)['status'] === 'cancelled' && count($cancelMail) === 1 && $cancelMail[0]['to_email'] === "fx2-plainold-{$run}@example.test");
fx2_check('57: the email says what happened and how to order again', str_contains($cancelText, 'was not paid for within 7 days, so we have canceled it') && str_contains($cancelText, 'Nothing was charged') && str_contains($cancelText, 'To order again, add the products to your bag and check out'), $cancelText);
fx2_check('57: the cancellation is on the order history', (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_order_state_events WHERE order_ref='.fx2_q($db, $plainOld)." AND to_status='cancelled' AND reason='reserved_unpaid_7_days'") === 1);
$reminder = $db->query('SELECT html FROM m_email_queue WHERE to_email='.fx2_q($db, "fx2-plainyoung-{$run}@example.test").' ORDER BY id DESC LIMIT 1')->fetch_assoc();
fx2_check('57: the day-2 reminder opens the order pay page by a signed link, with no sign-in', $mailsTo("fx2-plainyoung-{$run}@example.test") === $plainYoungBefore + 1 && (bool)preg_match('#/m/order\.php\?pay=1&(amp;)?o='.preg_quote($plainYoung, '#').'&(amp;)?x=\d+&(amp;)?s=[a-f0-9]+#', (string)($reminder['html'] ?? '')));

/* the bank-transfer clock: no proof and the hold has passed */
fx2_sql($db, 'UPDATE m_bank_transfer_orders SET hold_expires_at=NOW() - INTERVAL 1 HOUR WHERE order_ref='.fx2_q($db, (string)$btYoung['ref']));
fx2_sql($db, 'UPDATE m_payment_intents i JOIN m_bank_transfer_orders b ON b.payment_intent_id=i.id SET i.expires_at=b.hold_expires_at WHERE b.order_ref='.fx2_q($db, (string)$btYoung['ref']));
$log = []; $job15($log); $job15($log);
$expiredMail = fx2_mail($db, 'bt-expired:'.$btYoung['ref']);
$expiredText = fx2_text((string)($expiredMail[0]['html'] ?? ''));
fx2_check('57: an expired bank-transfer reservation emails the customer once, in plain words', fx2_order($db, (string)$btYoung['ref'])['status'] === 'cancelled' && count($expiredMail) === 1
    && str_contains($expiredText, 'the order has been canceled and the reservation released') && str_contains($expiredText, 'Nothing was charged') && str_contains($expiredText, 'To order again'), $expiredText);
/* staff cancel a bank-transfer order (the Orders page sets the status; the job closes the reservation) */
fx2_sql($db, "UPDATE m_orders SET status='cancelled' WHERE ref=".fx2_q($db, (string)$btOpen['ref']));
$qtyBeforeStaff = fx2_qty($db);
bank_transfer_release_expired($db); bank_transfer_release_expired($db);
$staffMail = fx2_mail($db, 'order-cancelled:'.$btOpen['ref']);
$staffText = fx2_text((string)($staffMail[0]['html'] ?? ''));
fx2_check('57: an order cancelled by staff emails the customer once and gives the stock back once', count($staffMail) === 1 && fx2_qty($db) === $qtyBeforeStaff + 1 && str_contains($staffText, 'We have canceled your Upward order') && str_contains($staffText, 'If you already sent a bank transfer'), $staffText);
$paidRef = fx2_reserved_order($db, "fx2-paidnocancel-{$run}@example.test", 1);
fx2_sql($db, "UPDATE m_orders SET status='paid',payment_status='captured' WHERE ref=".fx2_q($db, $paidRef));
fx2_check('57: no "cancelled" email for an order that is not cancelled', order_cancelled_email($db, $paidRef, 'staff') === false && fx2_mail($db, 'order-cancelled:'.$paidRef) === []);
fx2_check('57: the admin Orders page queues the email when staff cancel', str_contains((string)file_get_contents(__DIR__.'/../m/admin/orders.php'), "order_cancelled_email(\$db, (string)\$result['order']['ref'], 'staff')"));

/* ================= 86: a rejected proof can be sent again ================= */
$submissionId = (int)fx2_scalar($db, 'SELECT id FROM m_manual_payment_submissions WHERE order_ref='.fx2_q($db, (string)$btProof['ref']).' ORDER BY id DESC LIMIT 1');
[$dupOk, $dupMessage] = fx2_proof($db, $plainProof, 'NIBSS-FX2-'.$run.'-A', 'fx2-proof-other-'.$run, '37000.00');
fx2_check('86: a bank reference that is being checked for one order cannot be reused for another', !$dupOk && str_contains((string)$dupMessage, 'already with us'), (string)$dupMessage);
[$rejectOk] = payment_proof_reject($db, $submissionId, 'fx2-checker', 'money not in the account yet');
$graceHours = (float)fx2_scalar($db, 'SELECT TIMESTAMPDIFF(MINUTE,NOW(),hold_expires_at)/60 FROM m_bank_transfer_orders WHERE order_ref='.fx2_q($db, (string)$btProof['ref']));
$intentHours = (float)fx2_scalar($db, 'SELECT TIMESTAMPDIFF(MINUTE,NOW(),i.expires_at)/60 FROM m_payment_intents i JOIN m_bank_transfer_orders b ON b.payment_intent_id=i.id WHERE b.order_ref='.fx2_q($db, (string)$btProof['ref']));
fx2_check('86: rejecting a proof after the pay-by time gives the customer at least a day to send another', $rejectOk && $graceHours > 23.9 && $intentHours > 23.9, $graceHours.' / '.$intentHours);
$log = []; $job15($log);
fx2_check('86: the order is not released on the next scheduled run', fx2_order($db, (string)$btProof['ref'])['status'] === 'reserved' && fx2_scalar($db, 'SELECT status FROM m_bank_transfer_orders WHERE order_ref='.fx2_q($db, (string)$btProof['ref'])) === 'awaiting_payment');
$rejectMail = $db->query('SELECT subject,html FROM m_email_queue WHERE to_email='.fx2_q($db, "fx2-btproof-{$run}@example.test")." AND flow='account_payment_proof_rejected' ORDER BY id DESC LIMIT 1")->fetch_assoc() ?: [];
$rejectText = fx2_text((string)($rejectMail['html'] ?? ''));
fx2_check('86: the email says the same receipt and reference can be sent again, and until when', str_contains($rejectText, 'send the same receipt and bank reference again') && str_contains($rejectText, 'Your order is still reserved until') && str_contains($rejectText, 'Lagos time'), $rejectText);
[$againOk, $againRef] = fx2_proof($db, (string)$btProof['ref'], 'NIBSS-FX2-'.$run.'-A', 'fx2-proof-a-'.$run, '35000.00');
fx2_check('86: the customer sends the same receipt and bank reference again and it is accepted', $againOk && fx2_scalar($db, 'SELECT status FROM m_bank_transfer_orders WHERE order_ref='.fx2_q($db, (string)$btProof['ref'])) === 'proof_submitted', (string)$againRef);

/* ================= 89, 42: the owner is told ================= */
$proofAlert = fx2_mail($db, fx2_owner_key('proof:'.$btProof['ref'].':'.$proofRef));
$proofAlertText = fx2_text((string)($proofAlert[0]['html'] ?? ''));
fx2_check('89: a new proof of payment emails the owner alert address', count($proofAlert) === 1 && $proofAlert[0]['to_email'] === 'owner-alerts@example.test' && $proofAlert[0]['flow'] === 'account_ops_alert'
    && str_contains((string)$proofAlert[0]['subject'], 'Bank transfer proof to check: order '.$btProof['ref']) && str_contains((string)$proofAlert[0]['html'], '/m/admin/manual-payments.php'), (string)($proofAlert[0]['subject'] ?? 'no alert'));
$proofBuyerRow = fx2_order($db, (string)$btProof['ref']);
fx2_check('89: the alert carries the order number and amount, and no address, phone or proof', str_contains($proofAlertText, (string)$btProof['ref']) && str_contains($proofAlertText, '35,000') && !str_contains($proofAlertText, 'Marina') && !str_contains($proofAlertText, (string)$proofBuyerRow['phone']) && !str_contains($proofAlertText, 'NIBSS') && !str_contains($proofAlertText, '.pdf'), $proofAlertText);
fx2_sql($db, 'UPDATE m_manual_payment_submissions SET submitted_at=NOW() - INTERVAL 25 HOUR WHERE order_ref='.fx2_q($db, $plainProof));
$log = []; $job15($log); $job15($log);
$waitingAlert = fx2_mail($db, fx2_owner_key('proofs-waiting:'.gmdate('Y-m-d')));
fx2_check('89: proofs waiting more than 24 hours remind the owner once a day', count($waitingAlert) === 1 && str_contains((string)$waitingAlert[0]['subject'], 'Payment proofs waiting more than 24 hours') && str_contains(implode("\n", $log), 'owner reminded'), implode(' | ', $log));

/* a payment that cannot become an order: parked, owner alerted, customer told */
fx2_new_session();
$reviewBuyer = fx2_buyer('review');
$reviewStart = fx2_start(fx2_totals(1), $reviewBuyer);
$parked = fx2_paid((string)$reviewStart['reference'], 3400000, $reviewBuyer['email']);   /* 34,000 paid, 35,000 due */
$reviewIntent = fx2_intent($db, (string)$reviewStart['reference']);
$reviewAlert = fx2_mail($db, fx2_owner_key('payment-review:'.$reviewIntent['order_ref'].':'.$reviewIntent['failure_code']));
$reviewCustomer = fx2_mail($db, 'payrev:'.$reviewIntent['order_ref']);
fx2_check('89: a payment of the wrong amount is parked for review, not made into an order', empty($parked['ok']) && $reviewIntent['status'] === 'manual_review' && fx2_order($db, (string)$reviewIntent['order_ref']) === [], (string)$reviewIntent['failure_code']);
fx2_check('89: the owner is alerted with a link to Payments to review', count($reviewAlert) === 1 && str_contains((string)$reviewAlert[0]['subject'], 'Payment to review: order '.$reviewIntent['order_ref']) && str_contains((string)$reviewAlert[0]['html'], '/m/admin/payment-review.php')
    && !str_contains((string)$reviewAlert[0]['html'], 'Marina') && !str_contains((string)$reviewAlert[0]['html'], $reviewBuyer['phone']));
fx2_check('89: the customer is told we are checking the payment and not to pay again', count($reviewCustomer) === 1 && $reviewCustomer[0]['to_email'] === $reviewBuyer['email'] && str_contains(fx2_text((string)$reviewCustomer[0]['html']), 'please do not pay again'));
fx2_paid((string)$reviewStart['reference'], 3400000, $reviewBuyer['email']);
fx2_check('89: a repeated notice from Paystack does not alert twice', count(fx2_mail($db, fx2_owner_key('payment-review:'.$reviewIntent['order_ref'].':'.$reviewIntent['failure_code']))) === 1 && count(fx2_mail($db, 'payrev:'.$reviewIntent['order_ref'])) === 1);

/* the new-order alert and its switch */
fx2_check('42: the "New order alerts" switch is in Admin > Switches and ships ON', ops_value('NEW_ORDER_ALERTS') === '1' && owner_new_order_alerts_on() && str_contains(json_encode(ops_registry()), 'NEW_ORDER_ALERTS'));
fx2_new_session();
$alertBuyer = fx2_buyer('neworder');
$alertStart = fx2_start(fx2_totals(1), $alertBuyer);
$alertPaid = fx2_paid((string)$alertStart['reference'], 3500000, $alertBuyer['email']);
$newOrderAlert = fx2_mail($db, fx2_owner_key('new-order:'.($alertPaid['ref'] ?? '')));
$newOrderText = fx2_text((string)($newOrderAlert[0]['html'] ?? ''));
fx2_check('42: a paid order sends the owner one short "new order" email', !empty($alertPaid['ok']) && count($newOrderAlert) === 1 && $newOrderAlert[0]['to_email'] === 'owner-alerts@example.test' && str_contains((string)$newOrderAlert[0]['subject'], 'New paid order '.$alertPaid['ref'])
    && str_contains((string)$newOrderAlert[0]['html'], '/m/admin/orders.php?q='.$alertPaid['ref']), (string)($newOrderAlert[0]['subject'] ?? 'no alert'));
fx2_check('42: it carries the order number and amount only', str_contains($newOrderText, '35,000') && !str_contains($newOrderText, 'Marina') && !str_contains($newOrderText, $alertBuyer['phone']) && !str_contains($newOrderText, $alertBuyer['email']), $newOrderText);
notify_scan_new_orders($db);
fx2_check('42: the scheduled safety net does not announce the same order again', count(fx2_mail($db, fx2_owner_key('new-order:'.$alertPaid['ref']))) === 1);
ops_save($db, 'NEW_ORDER_ALERTS', '0', 'fx2-test', 'payments fix2: switch off'); settings_all(true);
fx2_new_session();
$quietBuyer = fx2_buyer('quiet');
$quietStart = fx2_start(fx2_totals(1), $quietBuyer);
$quietPaid = fx2_paid((string)$quietStart['reference'], 3500000, $quietBuyer['email']);
notify_scan_new_orders($db);
fx2_check('42: with the switch off no new-order email is sent', !empty($quietPaid['ok']) && fx2_mail($db, fx2_owner_key('new-order:'.$quietPaid['ref'])) === []);
ops_save($db, 'NEW_ORDER_ALERTS', '1', 'fx2-test', 'payments fix2: switch back on'); settings_all(true);

/* ================= 85: Paystack is asked before an unpaid attempt is expired ================= */
$expire = static function (string $intentRef, string $ago = '5 MINUTE') use ($db): void {
    fx2_sql($db, "UPDATE m_payment_intents SET expires_at=NOW() - INTERVAL {$ago} WHERE intent_ref=".fx2_q($db, $intentRef));
    fx2_sql($db, "UPDATE m_inventory_reservations r JOIN m_payment_intents i ON i.id=r.payment_intent_id SET r.expires_at=i.expires_at WHERE i.intent_ref=".fx2_q($db, $intentRef));
};
fx2_new_session(); $lostBuyer = fx2_buyer('lostwebhook'); $lost = fx2_start(fx2_totals(1), $lostBuyer);
fx2_new_session(); $leftBuyer = fx2_buyer('abandoned'); $left = fx2_start(fx2_totals(1), $leftBuyer);
fx2_new_session(); $slowBuyer = fx2_buyer('inprogress'); $slow = fx2_start(fx2_totals(1), $slowBuyer);
fx2_new_session(); $downBuyer = fx2_buyer('unreachable'); $down = fx2_start(fx2_totals(1), $downBuyer);
fx2_new_session();
$qtyHeld = fx2_qty($db);
foreach ([$lost, $left, $slow, $down] as $__attempt) $expire((string)$__attempt['reference']);
$GLOBALS['fx2_verify'][(string)$lost['reference']] = fx2_txn((string)$lost['reference'], 3500000, $lostBuyer['email']);          /* paid; the webhook never reached us */
$GLOBALS['fx2_verify'][(string)$slow['reference']] = fx2_txn((string)$slow['reference'], 3500000, $slowBuyer['email'], 'ongoing'); /* the shopper is still on Paystack */
$GLOBALS['fx2_verify'][(string)$down['reference']] = 'unreachable';                                                             /* Paystack cannot be reached */
$log = [];
$releasedCount = payment_release_expired_intents(100, $log);
$lostIntent = fx2_intent($db, (string)$lost['reference']); $lostOrder = fx2_order($db, (string)$lostIntent['order_ref']);
fx2_check('85: an expiring attempt that Paystack says was paid becomes the order instead of being closed', $lostIntent['status'] === 'captured' && ($lostOrder['status'] ?? '') === 'paid' && ($lostOrder['payment_status'] ?? '') === 'captured' && (float)$lostOrder['amount_captured'] === 35000.0, $lostIntent['status']);
fx2_check('85: the run log says so', str_contains(implode("\n", $log), 'Paystack payment found for an expiring checkout: order '.$lostIntent['order_ref'].' is paid'), implode(' | ', $log));
fx2_check('85: the customer gets the order confirmation', count(fx2_mail($db, 'oc:'.$lostIntent['order_ref'])) === 1);
fx2_check('85: an attempt Paystack says was never paid is closed and its stock goes back', fx2_intent($db, (string)$left['reference'])['status'] === 'failed' && fx2_qty($db) === $qtyHeld + 1, (string)fx2_qty($db).' vs '.$qtyHeld);
fx2_check('85: an attempt still in progress at Paystack, or one Paystack cannot answer for, is left for the next run', fx2_intent($db, (string)$slow['reference'])['status'] === 'awaiting_capture' && fx2_intent($db, (string)$down['reference'])['status'] === 'awaiting_capture');
$expire((string)$slow['reference'], '25 HOUR'); $expire((string)$down['reference'], '25 HOUR');
payment_release_expired_intents(100);
fx2_check('85: after a day past its expiry such an attempt is closed, so a hold never lasts for good', fx2_intent($db, (string)$slow['reference'])['status'] === 'failed' && fx2_intent($db, (string)$down['reference'])['status'] === 'failed' && fx2_qty($db) === $qtyHeld + 3);
fx2_check('85: it is closed as unconfirmed (Paystack never said it was unpaid), unlike the one Paystack said was never paid', fx2_intent($db, (string)$slow['reference'])['failure_code'] === 'intent_expired_unconfirmed'
    && fx2_intent($db, (string)$down['reference'])['failure_code'] === 'intent_expired_unconfirmed' && fx2_intent($db, (string)$left['reference'])['failure_code'] === 'intent_expired',
    fx2_intent($db, (string)$slow['reference'])['failure_code'].' / '.fx2_intent($db, (string)$down['reference'])['failure_code'].' / '.fx2_intent($db, (string)$left['reference'])['failure_code']);
/* Paystack is down: the run asks once and leaves the rest for the next run, instead of waiting on a timeout for each */
$downAttempts = [];
foreach (['down1', 'down2', 'down3'] as $__tag) { fx2_new_session(); $downAttempts[] = fx2_start(fx2_totals(1), fx2_buyer($__tag)); }
fx2_new_session();
foreach ($downAttempts as $__attempt) { $expire((string)$__attempt['reference']); $GLOBALS['fx2_verify'][(string)$__attempt['reference']] = 'unreachable'; }
$verifyCalls = static fn(): int => count(array_filter($GLOBALS['fx2_ps_log'], static fn($c) => str_starts_with($c['path'], '/transaction/verify/')));
$verifiesBefore = $verifyCalls();
payment_release_expired_intents(100);
fx2_check('85: when Paystack cannot be reached the run asks once, and no attempt is closed on a guess', $verifyCalls() === $verifiesBefore + 1 && count(array_filter($downAttempts, static fn($a) => fx2_intent($db, (string)$a['reference'])['status'] === 'awaiting_capture')) === 3, (string)($verifyCalls() - $verifiesBefore));
foreach ($downAttempts as $__attempt) payment_intent_fail((string)$__attempt['reference'], 'fx2_cleanup');
$webhookSource = (string)file_get_contents(__DIR__.'/../m/paystack-webhook.php');
fx2_check('85: the webhook has no path that answers 200 for a failed lookup', str_contains((string)file_get_contents(__DIR__.'/../m/inc/paystack.php'), "'code'=>'database_unavailable', 'retry'=>true") && str_contains($webhookSource, "paystack_webhook_json(['ok'=>false, 'action'=>'retry'], 500)"));

/* ================= 63: a payment that arrives after its attempt closed ================= */
$qtyBeforeLate = fx2_qty($db);
$late = fx2_paid((string)$left['reference'], 3500000, $leftBuyer['email']);
$lateIntent = fx2_intent($db, (string)$left['reference']); $lateOrder = fx2_order($db, (string)$lateIntent['order_ref']);
fx2_check('63: a late payment becomes the order when the products are still in stock', !empty($late['ok']) && $lateIntent['status'] === 'captured' && ($lateOrder['status'] ?? '') === 'paid' && fx2_qty($db) === $qtyBeforeLate - 1, json_encode($late));
fx2_check('63: the order history says it was a late payment', (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_order_state_events WHERE order_ref='.fx2_q($db, (string)$lateIntent['order_ref'])." AND reason='verified_paystack_late'") === 1);
/* the products have gone in the meantime */
fx2_new_session(); $goneBuyer = fx2_buyer('stockgone');
$gone = fx2_start(fx2_totals(2, 900482, 'Fix2 Scarce'), $goneBuyer);
$expire((string)$gone['reference']); payment_release_expired_intents(100);
fx2_sql($db, 'UPDATE eshop_products SET qty=1 WHERE product_id=900482');
$goneResult = fx2_paid((string)$gone['reference'], 6500000, $goneBuyer['email']);
$goneIntent = fx2_intent($db, (string)$gone['reference']);
fx2_check('63: with the stock gone the late payment is parked for review, never dropped', empty($goneResult['ok']) && $goneIntent['status'] === 'manual_review' && $goneIntent['failure_code'] === 'paid_after_intent_closed' && fx2_qty($db, 900482) === 1 && fx2_order($db, (string)$goneIntent['order_ref']) === [], $goneIntent['status'].' '.$goneIntent['failure_code']);
fx2_check('63: the owner is alerted and the customer is emailed', count(fx2_mail($db, fx2_owner_key('payment-review:'.$goneIntent['order_ref'].':paid_after_intent_closed'))) === 1 && count(fx2_mail($db, 'payrev:'.$goneIntent['order_ref'])) === 1);
fx2_sql($db, 'UPDATE eshop_products SET qty=2 WHERE product_id=900482');
/* the shopper retried and paid the new attempt; then the first payment lands too */
fx2_new_session(); $twiceBuyer = fx2_buyer('paidtwice');
$attemptA = fx2_start(fx2_totals(1), $twiceBuyer);
$attemptB = fx2_start(fx2_totals(1), $twiceBuyer);
$paidB = fx2_paid((string)$attemptB['reference'], 3500000, $twiceBuyer['email']);
$paidA = fx2_paid((string)$attemptA['reference'], 3500000, $twiceBuyer['email']);
$intentA = fx2_intent($db, (string)$attemptA['reference']);
fx2_check('63: a first payment that lands after the retry was paid does not become a second order', !empty($paidB['ok']) && empty($paidA['ok']) && $intentA['status'] === 'manual_review' && $intentA['failure_code'] === 'paid_twice_after_retry'
    && (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.fx2_q($db, $twiceBuyer['email'])) === 1, $intentA['status'].' '.$intentA['failure_code']);
/* the shopper retries, but the first attempt was in fact paid: no second payment starts */
fx2_new_session(); $oneBuyer = fx2_buyer('alreadypaid');
$attemptC = fx2_start(fx2_totals(1), $oneBuyer);
$GLOBALS['fx2_verify'][(string)$attemptC['reference']] = fx2_txn((string)$attemptC['reference'], 3500000, $oneBuyer['email']);
$initialisesBefore = count(array_filter($GLOBALS['fx2_ps_log'], static fn($c) => $c['path'] === '/transaction/initialize'));
$attemptD = fx2_start(fx2_totals(1), $oneBuyer);
fx2_check('63: retrying after a payment that went through gives that order, and no second payment is started', empty($attemptD['ok']) && ($attemptD['code'] ?? '') === 'previous_attempt_paid' && fx2_order($db, (string)($attemptD['order_ref'] ?? ''))['status'] === 'paid'
    && count(array_filter($GLOBALS['fx2_ps_log'], static fn($c) => $c['path'] === '/transaction/initialize')) === $initialisesBefore && (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.fx2_q($db, $oneBuyer['email'])) === 1, json_encode($attemptD));

/* ================= 33: "Pay now" pays THAT order at its saved price ================= */
fx2_new_session();
$payEmail = "fx2-paynow-{$run}@example.test";
$payRef = fx2_reserved_order($db, $payEmail, 1, 30000.0, 7000.0);
fx2_sql($db, 'UPDATE eshop_products SET price=44 WHERE product_id=900481');   /* the price has gone up since the order was reserved */
$openOrder = payment_reserved_order_open($db, $payRef);
[$payTotals, $payCustomer] = payment_reserved_order_snapshot($db, (array)$openOrder) ?? [[], []];
fx2_check('33: the payment is built from the order as saved', $openOrder !== null && (float)($payTotals['total'] ?? 0) === 37000.0 && ($payTotals['pays_order_ref'] ?? '') === $payRef && (float)($payTotals['items'][0]['price'] ?? 0) === 30000.0 && ($payCustomer['email'] ?? '') === $payEmail);
$qtyBeforePay = fx2_qty($db);
$payStart = fx2_start($payTotals, $payCustomer);
$payInit = array_values(array_filter($GLOBALS['fx2_ps_log'], static fn($c) => $c['path'] === '/transaction/initialize' && ($c['payload']['reference'] ?? '') === ($payStart['reference'] ?? '')))[0]['payload'] ?? [];
fx2_check('33: Paystack is asked for the saved total, for that order number', !empty($payStart['ok']) && ($payStart['order_ref'] ?? '') === $payRef && ($payInit['amount'] ?? 0) === 3700000 && ($payInit['metadata']['order_ref'] ?? '') === $payRef, json_encode($payStart));
$payDone = fx2_paid((string)$payStart['reference'], 3700000, $payEmail);
$paidOrder = fx2_order($db, $payRef);
fx2_check('33: the payment makes THAT order paid', !empty($payDone['ok']) && ($payDone['ref'] ?? '') === $payRef && $paidOrder['status'] === 'paid' && $paidOrder['payment_status'] === 'captured' && (float)$paidOrder['amount_captured'] === 37000.0 && (float)$paidOrder['total'] === 37000.0, json_encode($payDone));
fx2_check('33: no second order is created', (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.fx2_q($db, $payEmail)) === 1 && (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.ref='.fx2_q($db, $payRef)) === 1);
fx2_check('33: the stock leaves once and the customer gets a receipt for that order', fx2_qty($db) === $qtyBeforePay - 1 && count(fx2_mail($db, 'oc-paid:'.$payRef)) === 1 && fx2_intent($db, (string)$payStart['reference'])['order_ref'] === $payRef);
fx2_check('33: a paid order cannot be paid a second time', payment_reserved_order_open($db, $payRef) === null);
$btNotPayNow = payment_reserved_order_open($db, (string)$btProof['ref']);
fx2_check('33: a bank-transfer reservation keeps its own page and reference', $btNotPayNow === null);
$orderSource = (string)file_get_contents(__DIR__.'/../m/order.php');
fx2_check('33: the order page no longer sends "Pay now" to the bag', !str_contains($orderSource, 'puts the same items back in your bag') && !(bool)preg_match('#reorder\.php\?ref=[^"]*"[^>]*>Pay now#', $orderSource) && str_contains($orderSource, '/m/order.php?pay=1&amp;ref='));
fx2_sql($db, 'UPDATE eshop_products SET price=30 WHERE product_id=900481');

/* ================= 61: sold out ================= */
fx2_check('61: a bottle at zero is sold out; a pack is left to the catalogue rule', product_sold_out(['product_id'=>900482, 'qty'=>0]) && !product_sold_out(['product_id'=>900482, 'qty'=>3]) && !product_sold_out(['product_id'=>1, 'qty'=>0, 'is_pack'=>1]));
$soldButton = sold_out_button('btn add');
fx2_check('61: the button reads "Sold out" and cannot be pressed', str_contains($soldButton, '>Sold out<') && !str_contains($soldButton, 'href') && str_contains($soldButton, 'aria-disabled="true"'));
fx2_check('61: the bag says which line cannot be supplied', str_contains(bag_stock_note(['qty'=>0], 1), 'Sold out. Remove it to check out.') && str_contains(bag_stock_note(['qty'=>2], 5), 'Only 2 left. Lower the quantity to check out.') && bag_stock_note(['qty'=>9], 2) === '');
fx2_sql($db, 'UPDATE eshop_products SET qty=0 WHERE product_id=900482');
$soldRow = $db->query('SELECT * FROM eshop_products WHERE product_id=900482')->fetch_assoc();
ob_start(); pcard($soldRow); $card = (string)ob_get_clean();
fx2_check('61: a sold-out bottle shows "Sold out" in place of "Add to bag" on its card', $card !== '' && str_contains($card, 'Sold out') && !str_contains($card, '/m/add.php?id=900482'), substr(fx2_text($card), 0, 200));
$liveRow = $db->query('SELECT * FROM eshop_products WHERE product_id=900481')->fetch_assoc();
ob_start(); pcard($liveRow); $liveCard = (string)ob_get_clean();
fx2_check('61: a bottle in stock keeps "Add to bag"', str_contains($liveCard, '/m/add.php?id=900481') && !str_contains($liveCard, 'Sold out'));
fx2_check('61: the feature cards, the bag and the drawer use the same rule', str_contains((string)file_get_contents(__DIR__.'/../m/inc/line_cards.php'), 'product_sold_out($row)') && str_contains((string)file_get_contents(__DIR__.'/../m/cart.php'), 'bag_stock_note(') && str_contains((string)file_get_contents(__DIR__.'/../m/inc/drawer.php'), 'bag_stock_note('));
fx2_new_session();
$soldTotals = fx2_totals(1, 900482, 'Fix2 Scarce');
$soldIntent = payment_intent_create($soldTotals, fx2_buyer('soldout'), 'paypal', 'USD');
$soldMessage = payment_start_failure_message(payment_intent_create_error(), $soldTotals);
fx2_check('61: a payment that fails for stock says which item ran out, and that nothing was charged', $soldIntent === null && payment_intent_create_error() === 'inventory_unavailable' && str_contains($soldMessage, 'Fix2 Scarce has just sold out') && str_contains($soldMessage, 'Nothing has been charged'), $soldMessage);
fx2_sql($db, 'UPDATE eshop_products SET qty=1 WHERE product_id=900482');
$shortMessage = payment_start_failure_message('inventory_unavailable', fx2_totals(2, 900482, 'Fix2 Scarce'));
fx2_check('61: when fewer are left than the bag asks for, it says how many', str_contains($shortMessage, 'Only 1 of Fix2 Scarce is left, and your bag has 2'), $shortMessage);
$soldBank = bank_transfer_reserve(fx2_totals(2, 900482, 'Fix2 Scarce'), fx2_buyer('soldbt'), $ng, 'NGN');
fx2_check('61: bank transfer reports the same reason', empty($soldBank['ok']) && in_array(($soldBank['code'] ?? ''), ['inventory_unavailable', 'inventory_reserve_race'], true), (string)($soldBank['code'] ?? ''));
fx2_check('61: the PayPal button shows the message the server sends', str_contains((string)file_get_contents(__DIR__.'/../m/paypal.php'), 'payment_start_failure_message(payment_intent_create_error(), $totals)') && !str_contains((string)file_get_contents(__DIR__.'/../m/paypal.php'), 'Could not initialize secure checkout.'));
fx2_sql($db, 'UPDATE eshop_products SET qty=2 WHERE product_id=900482');

/* ================= 65: on hand, held, available ================= */
fx2_new_session();
$heldBefore = stock_held($db, 900482);
$holdThree = payment_intent_create(['items'=>[['product_id'=>900482, 'name'=>'Fix2 Scarce', 'qty'=>2, 'price'=>30000.0, 'sub'=>0, 'line'=>60000.0, 'unit_bv'=>25.0, 'line_bv'=>50.0, 'net_line_sales'=>60000.0]]] + fx2_totals(2, 900482, 'Fix2 Scarce'), fx2_buyer('held'), 'paystack', 'NGN');
fx2_check('65: held units are counted per product', is_array($holdThree) && stock_held($db, 900482) === $heldBefore + 2 && (stock_held_map($db)[900482] ?? 0) === $heldBefore + 2 && fx2_qty($db, 900482) === 0);
$heldNow = stock_held($db, 900482);
$available = stock_available_for_on_hand($db, 900482, 50);
fx2_check('65: typing a shelf count of 50 with 2 held saves 48 available, not 50', $available === 50 - $heldNow, (string)$available);
fx2_sql($db, 'UPDATE eshop_products SET qty='.(int)$available.' WHERE product_id=900482');   /* what Admin > Products saves for a shelf count of 50 */
payment_intent_fail((string)$holdThree['intent_ref'], 'fx2_cleanup');
fx2_check('65: when the hold is released the site shows exactly the shelf count', fx2_qty($db, 900482) === 50 && stock_held($db, 900482) === $heldBefore, (string)fx2_qty($db, 900482));
$threw = '';
fx2_new_session(); $holdAgain = payment_intent_create(fx2_totals(5, 900482, 'Fix2 Scarce'), fx2_buyer('held2'), 'paystack', 'NGN');
try { stock_available_for_on_hand($db, 900482, 3); } catch (Throwable $e) { $threw = $e->getMessage(); }
fx2_check('65: a count lower than what is held is refused with the reason', str_contains($threw, 'held for unpaid orders') && str_contains($threw, 'cannot be lower than 5'), $threw);
payment_intent_fail((string)$holdAgain['intent_ref'], 'fx2_cleanup');
fx2_check('65: the admin screens show on hand, held and available', str_contains((string)file_get_contents(__DIR__.'/../m/admin/products.php'), 'stock_available_for_on_hand($db,$productId,(int)$input[\'stock\'])')
    && str_contains((string)file_get_contents(__DIR__.'/../m/admin/stock.php'), 'Held for unpaid orders') && str_contains((string)file_get_contents(__DIR__.'/../m/admin/stock.php'), 'Available to sell'));
fx2_sql($db, 'UPDATE eshop_products SET qty=2 WHERE product_id=900482');

/* ================= 66, 120: is the scheduler running? ================= */
fx2_sql($db, 'DELETE FROM m_cron_runs');
fx2_sql($db, "DELETE FROM m_email_queue WHERE dedupe_key LIKE 'owner-alert:%' AND subject LIKE '%scheduler%'");
fx2_check('66: with no run recorded the scheduler reads "never" and the Launch row is red', scheduler_status($db)['state'] === 'never' && scheduler_launch_row($db)[1] === false && str_contains(scheduler_launch_row($db)[2], 'It has not run yet'));
fx2_sql($db, "INSERT INTO m_cron_runs (trigger_source,started_at,finished_at,status,log_text,failures) VALUES ('scheduler',NOW() - INTERVAL 20 MINUTE,NOW() - INTERVAL 20 MINUTE,'ok','','')");
$okRow = scheduler_launch_row($db);
fx2_check('66: a run 20 minutes ago is green', scheduler_status($db)['state'] === 'ok' && scheduler_status($db)['minutes_ago'] === 20 && $okRow[1] === true && str_contains($okRow[0], 'last 45 minutes') && str_contains($okRow[2], 'Last ran 20 minutes ago'), $okRow[2]);
scheduler_watch($db);
fx2_check('66: no alert while it is running', (int)fx2_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE subject LIKE '%The scheduler has stopped%'") === 0);
fx2_sql($db, 'UPDATE m_cron_runs SET started_at=NOW() - INTERVAL 50 MINUTE,finished_at=NOW() - INTERVAL 50 MINUTE');
$lateRow = scheduler_launch_row($db);
fx2_check('66: more than 45 minutes without a run is red, with what to do', scheduler_status($db)['state'] === 'late' && $lateRow[1] === false && str_contains($lateRow[2], 'It has stopped') && str_contains($lateRow[2], 'CRON_IN_CONTAINER=1'), $lateRow[2]);
scheduler_watch($db); scheduler_watch($db); scheduler_watch($db);
fx2_check('66: the owner is alerted once for the stoppage, however often the page is opened', (int)fx2_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email='owner-alerts@example.test' AND subject LIKE '%The scheduler has stopped%'") === 1);
fx2_check('66: health.php and the Launch checklist report it', str_contains((string)file_get_contents(__DIR__.'/../health.php'), "'scheduler'=>['state'=>") && substr_count((string)file_get_contents(__DIR__.'/../m/admin/launch.php'), 'scheduler_launch_row($db)') === 1);
$lockName = cron_lock_name($db);
fx2_check('120: the scheduler lock is named for this database', $lockName === substr('upward_cron_run:'.(string)fx2_scalar($db, 'SELECT DATABASE()'), 0, 64) && $lockName !== 'upward_cron_run');
$other = mysqli_init(); $cfg = db_config();
$otherUp = @mysqli_real_connect($other, (string)(getenv('DB_HOST') ?: ''), (string)(getenv('DB_USER') ?: ''), (string)(getenv('DB_PASS') ?: ''), (string)(getenv('DB_NAME') ?: ''), (int)(getenv('DB_PORT') ?: 3306));
$gotLock = $otherUp ? (int)$other->query("SELECT GET_LOCK('".$other->real_escape_string($lockName)."',0)")->fetch_row()[0] : 0;
$skippedBefore = (int)fx2_scalar($db, "SELECT COUNT(*) FROM m_cron_runs WHERE status='skipped'");
$skipped = $gotLock === 1 ? cron_run_all('fx2-test') : ['status'=>'no second connection'];
fx2_check('120: a run skipped because another is in progress leaves a record', $skipped['status'] === 'skipped' && (int)fx2_scalar($db, "SELECT COUNT(*) FROM m_cron_runs WHERE status='skipped' AND trigger_source='fx2-test'") === $skippedBefore + 1, (string)$skipped['status']);
fx2_check('120: a skipped run does not count as the scheduler having run', scheduler_status($db)['state'] === 'late');
fx2_check('120: a copy of the site on another database is not locked out', $gotLock === 1 && (int)$other->query("SELECT IS_FREE_LOCK('upward_cron_run')")->fetch_row()[0] === 1 && (int)$other->query("SELECT IS_FREE_LOCK('upward_cron_run:some_other_database')")->fetch_row()[0] === 1);
if ($otherUp) { $other->query("DO RELEASE_LOCK('".$other->real_escape_string($lockName)."')"); $other->close(); }
fx2_sql($db, 'DELETE FROM m_cron_runs');

/* ================= 58: the email queue keeps trying, and never sends twice ================= */
$waits = []; $plan = [];
for ($n = 1; $n <= 13; $n++) { $plan[$n] = mail_retry_plan($n); $waits[] = $plan[$n][1]; }
fx2_check('58: a failing message is retried with growing waits for about a day, not 35 minutes', $plan[1] === ['queued', 5] && $plan[2] === ['queued', 10] && $plan[4][0] === 'queued' && $plan[12][0] === 'queued' && $plan[13] === ['failed', 0]
    && array_sum($waits) >= 22 * 60 && array_sum($waits) <= 24 * 60 && $waits[5] > $waits[4] && max($waits) <= 180, implode(',', $waits));
putenv('EMAIL_SENDING_ENABLED=1'); putenv('RESEND_API_KEY=re_test_fix2_0001'); putenv('RESEND_FROM=Upward <orders@example.test>');
$GLOBALS['fx2_mail_calls'] = []; $GLOBALS['fx2_mail_up'] = false;
$GLOBALS['upward_resend_transport'] = static function (string $to, string $subject, string $messageRef): array {
    $GLOBALS['fx2_mail_calls'][] = ['to'=>$to, 'ref'=>$messageRef, 'ok'=>$GLOBALS['fx2_mail_up']];
    return $GLOBALS['fx2_mail_up'] ? [true, 're_'.substr(md5($messageRef), 0, 12)] : [false, 'HTTP 503'];
};
$probeTo = "fx2-probe-{$run}@example.test";
/* an account or order email is tried at once when it is queued (mail_send_now); that try fails here too */
mail_enqueue($probeTo, 'Probe', 'account_fx2_probe', 'Probe message', '<p>Probe</p>', 'fx2-probe:'.$run);
$probe = static fn(): array => $db->query('SELECT * FROM m_email_queue WHERE dedupe_key='.fx2_q($db, 'fx2-probe:'.$run))->fetch_assoc() ?: [];
$due = static function () use ($db, $run): void { fx2_sql($db, 'UPDATE m_email_queue SET scheduled_at=NOW() - INTERVAL 1 MINUTE WHERE dedupe_key='.fx2_q($db, 'fx2-probe:'.$run)); };
$log = []; mail_process_queue(20, $log, ['account_fx2_probe']);
fx2_check('58: a failed send stays queued and waits five minutes', ($probe()['status'] ?? '') === 'queued' && (int)$probe()['attempts'] === 1 && (int)fx2_scalar($db, 'SELECT TIMESTAMPDIFF(SECOND,NOW(),scheduled_at) FROM m_email_queue WHERE dedupe_key='.fx2_q($db, 'fx2-probe:'.$run)) > 240);
fx2_sql($db, 'UPDATE m_email_queue SET attempts=5 WHERE dedupe_key='.fx2_q($db, 'fx2-probe:'.$run)); $due();
mail_process_queue(20, $log, ['account_fx2_probe']);
fx2_check('58: it is still being retried after the sixth failure (it used to be dropped after the fourth)', ($probe()['status'] ?? '') === 'queued' && (int)$probe()['attempts'] === 6 && $probe()['delivery_status'] === 'failed', (string)($probe()['status'] ?? ''));
$GLOBALS['fx2_mail_up'] = true; $due();
mail_process_queue(20, $log, ['account_fx2_probe']); $due(); mail_process_queue(20, $log, ['account_fx2_probe']);
$refs = array_values(array_unique(array_column(array_filter($GLOBALS['fx2_mail_calls'], static fn($c) => $c['to'] === $probeTo), 'ref')));
$probeCalls = array_values(array_filter($GLOBALS['fx2_mail_calls'], static fn($c) => $c['to'] === $probeTo));
fx2_check('58: when the service is back the message goes out once', ($probe()['status'] ?? '') === 'sent' && count($probeCalls) === 4 && count(array_filter($probeCalls, static fn($c) => $c['ok'])) === 1, count($probeCalls).' tries');
fx2_check('58: every try carries the same idempotency key, so the email service cannot deliver it twice', count($refs) === 1 && $refs[0] === $probe()['message_ref'] && $refs[0] !== '' && str_contains((string)file_get_contents(__DIR__.'/../m/inc/mailer.php'), "'Idempotency-Key: '.\$messageRef"));
fx2_sql($db, 'UPDATE m_email_queue SET attempts=12,status=\'queued\',sent_at=NULL WHERE dedupe_key='.fx2_q($db, 'fx2-probe:'.$run)); $due();
$GLOBALS['fx2_mail_up'] = false; mail_process_queue(20, $log, ['account_fx2_probe']);
fx2_check('58: after about a day of failures it is marked failed', ($probe()['status'] ?? '') === 'failed' && (int)$probe()['attempts'] === 13);
/* a backlog (sending was off, or the service was down) drains a batch at a time, fresh mail first */
$GLOBALS['fx2_mail_up'] = true; $GLOBALS['fx2_mail_calls'] = [];
putenv('EMAIL_SENDING_ENABLED=0');   /* sending is switched off: mail waits in the queue */
for ($i = 0; $i < MAIL_BACKLOG_BATCH + 10; $i++) mail_enqueue("fx2-old{$i}-{$run}@example.test", 'Old', 'account_fx2_backlog', 'Old message', '<p>Old</p>', "fx2-old:{$run}:{$i}");
fx2_sql($db, "UPDATE m_email_queue SET created_at=NOW() - INTERVAL 3 HOUR WHERE flow='account_fx2_backlog'");
for ($i = 0; $i < 3; $i++) mail_enqueue("fx2-new{$i}-{$run}@example.test", 'New', 'account_fx2_backlog', 'New message', '<p>New</p>', "fx2-new:{$run}:{$i}");
fx2_check('58: while sending is off nothing goes out and nothing is dropped', $GLOBALS['fx2_mail_calls'] === [] && (int)fx2_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_fx2_backlog' AND status='queued'") === MAIL_BACKLOG_BATCH + 13);
putenv('EMAIL_SENDING_ENABLED=1');   /* switched back on */
$log = []; [$sentNow] = mail_process_queue(200, $log, ['account_fx2_backlog']);
$firstThree = array_column(array_slice($GLOBALS['fx2_mail_calls'], 0, 3), 'to');
fx2_check('58: one run sends the fresh messages and one batch of the old ones', $sentNow === MAIL_BACKLOG_BATCH + 3 && (int)fx2_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_fx2_backlog' AND status='queued'") === 10, (string)$sentNow);
fx2_check('58: fresh messages go first and the log says how many older ones wait', count(array_filter($firstThree, static fn($to) => str_starts_with($to, 'fx2-new'))) === 3 && str_contains(implode("\n", $log), 'older messages still waiting=10'), implode(' | ', $log));
[$sentNext] = mail_process_queue(200, $log, ['account_fx2_backlog']);
fx2_check('58: the next run sends the rest', $sentNext === 10);
unset($GLOBALS['upward_resend_transport']); putenv('EMAIL_SENDING_ENABLED'); putenv('RESEND_API_KEY'); putenv('RESEND_FROM');

/* ================= 71, 133, 134: customer details ================= */
$longEmail = str_repeat('a', 60).'@'.str_repeat('b', 60).'.'.str_repeat('c', 60).'.example.test';   /* a valid address, 198 characters */
$emailError = checkout_fields_error(['email'=>$longEmail, 'fname'=>'Ada', 'lname'=>'Obi', 'address'=>'1 Marina', 'city'=>'Lagos', 'state'=>'Lagos', 'zip'=>'', 'phone'=>'08030000000']);
fx2_check('133: an email longer than the order can hold is refused by name before anything starts', filter_var($longEmail, FILTER_VALIDATE_EMAIL) !== false && str_contains($emailError, 'Your email address is too long') && str_contains($emailError, '190'), $emailError);
$longLine = 'Plot 7 '.str_repeat('Ẹ', 206);   /* 213 characters, 625 bytes */
$lineError = checkout_fields_error(['email'=>'a@example.test', 'fname'=>'Ada', 'lname'=>'Obi', 'address'=>$longLine, 'city'=>'Ikẹja', 'state'=>'Lagos', 'phone'=>'0803']);
fx2_check('134: an address line that is too long is refused by name, not cut silently', str_contains($lineError, 'Your address is too long: it has 213 characters and the most we can take is 190'), $lineError);
fx2_check('71: a long name, city and state are each named', str_contains(checkout_fields_error(['fname'=>str_repeat('é', 91)]), 'first name') && str_contains(checkout_fields_error(['city'=>str_repeat('ọ', 121)]), 'city') && str_contains(checkout_fields_error(['state'=>str_repeat('x', 81)]), 'state'));
fx2_check('71: fields that fit pass, counted in characters and not bytes', checkout_fields_error(['email'=>'ada@example.test', 'fname'=>str_repeat('Ẹ', 90), 'lname'=>'O’Brien', 'address'=>'Plot 7 '.str_repeat('Ẹ', 183), 'city'=>str_repeat('ọ', 120), 'state'=>'Lagos', 'zip'=>'100001', 'phone'=>'+234 803 000 0000']) === '');
fx2_check('71: unreadable bytes are refused with a message', str_contains(checkout_fields_error(['fname'=>"Ada\xE1\xBA"]), 'characters we could not read'));
$cut = text_cut(str_repeat('a', 189).'Ẹ’🙂', 190);
fx2_check('71: a cut never splits a letter, so the payment record always saves', mb_strlen($cut, 'UTF-8') === 190 && mb_check_encoding($cut, 'UTF-8') && json_encode(['name'=>$cut]) !== false && json_encode(['name'=>substr(str_repeat('a', 189).'Ẹ', 0, 190)]) === false);
$addressLine = checkout_address_line('Plot 7 '.str_repeat('Ọ', 183), 'Ikẹja', 'Lagos', '100271', 'Nigeria');
fx2_check('134: the saved address always ends with the city, state and country', str_ends_with($addressLine, ', Ikẹja Lagos 100271, Nigeria') && mb_strlen($addressLine, 'UTF-8') <= 1000 && mb_check_encoding($addressLine, 'UTF-8'), mb_substr($addressLine, -50));
fx2_new_session();
$unicodeBuyer = ['name'=>text_cut('Ọláyínká '.str_repeat('Ẹ', 200), 190), 'line1'=>text_cut('Plot 7 '.str_repeat('Ẹ', 183), 190), 'address'=>$addressLine] + fx2_buyer('unicode');
$unicodeReserve = bank_transfer_reserve(fx2_totals(1), $unicodeBuyer, $ng, 'NGN');
fx2_check('71: an order with accented letters at the length limit is reserved, with the whole address saved', !empty($unicodeReserve['ok']) && str_ends_with((string)fx2_order($db, (string)($unicodeReserve['ref'] ?? ''))['address'], 'Ikẹja Lagos 100271, Nigeria'), (string)($unicodeReserve['code'] ?? ''));
fx2_check('71: checkout and PayPal check the fields first and no longer cut by bytes', str_contains($checkoutSource, 'checkout_fields_error($_POST)') && !str_contains($checkoutSource, 'substr($name, 0, 190)') && !str_contains($checkoutSource, 'substr($address, 0, 1000)')
    && str_contains((string)file_get_contents(__DIR__.'/../m/paypal.php'), 'checkout_fields_error($_POST)') && str_contains($checkoutSource, 'name="email" type="email" autocomplete="email" maxlength="190"') && str_contains($checkoutSource, 'autocomplete="street-address" maxlength="190"'));

/* ================= 147, 138: delivery pricing ================= */
fx2_check('147: a ZIP code is matched to its state', shipping_us_zip_state('75201') === 'TX' && shipping_us_zip_state('96801') === 'HI' && shipping_us_zip_state('90210') === 'CA' && shipping_us_zip_state('10001') === 'NY' && shipping_us_zip_state('99501') === 'AK' && shipping_us_zip_state('75201-1234') === 'TX');
fx2_check('147: military and unknown ZIP codes belong to no state here (left as they were)', shipping_us_zip_state('09001') === '' && shipping_us_zip_state('96201') === '' && shipping_us_zip_state('ABCDE') === '' && shipping_us_zip_state('') === '');
$dallas = ['match_kind'=>'zip', 'match_values'=>'750-754, 760-762'];
fx2_check('147: the Dallas ZIP zone applies to a Texas address', shipping_zone_matches($dallas, ['state'=>'TX', 'zip'=>'75201', 'city'=>'Dallas'], 'US') && shipping_zone_matches($dallas, ['state'=>'Texas', 'zip'=>'75201'], 'US'));
fx2_check('147: a Dallas ZIP typed with Hawaii or California does not get the Dallas price', !shipping_zone_matches($dallas, ['state'=>'HI', 'zip'=>'75201'], 'US') && !shipping_zone_matches($dallas, ['state'=>'CA', 'zip'=>'75201'], 'US'));
fx2_check('147: with no state chosen yet the ZIP still gives the estimate', shipping_zone_matches($dallas, ['state'=>'', 'zip'=>'75201'], 'US'));
$zonesBefore = []; $__z = $db->query('SELECT id,active FROM m_shipping_zones'); while ($__z && ($__row = $__z->fetch_assoc())) $zonesBefore[(int)$__row['id']] = (int)$__row['active'];
fx2_sql($db, 'UPDATE m_shipping_zones SET active=1');
require_once __DIR__.'/support_us_zone_prices.php'; test_us_zone_prices($db);   /* this test compares zones that charge different amounts */
$usCountry = country_get('US');
$tx = shipping_for_destination($usCountry, 30.0, 1, ['state'=>'TX', 'zip'=>'75201', 'city'=>'Dallas']);
$hi = shipping_for_destination($usCountry, 30.0, 1, ['state'=>'HI', 'zip'=>'75201', 'city'=>'Honolulu']);
$hiReal = shipping_for_destination($usCountry, 30.0, 1, ['state'=>'HI', 'zip'=>'96801', 'city'=>'Honolulu']);
fx2_check('147: with the seeded zones, Hawaii with a Dallas ZIP pays the Hawaii price', $tx !== null && $hi !== null && $hiReal !== null && (float)$hi['amount'] === (float)$hiReal['amount'] && (float)$hi['amount'] > (float)$tx['amount'] && $hi['zone'] === $hiReal['zone'] && $hi['zone'] !== $tx['zone'], json_encode([$tx, $hi, $hiReal]));
$kano = shipping_for_destination($ng, 30000.0, 1, ['state'=>'Kano', 'zip'=>'', 'city'=>'Kano']);
$noState = shipping_for_destination($ng, 30000.0, 1, ['state'=>'', 'zip'=>'', 'city'=>'']);
$lagos = shipping_for_destination($ng, 30000.0, 1, ['state'=>'Lagos', 'zip'=>'', 'city'=>'Ikeja']);
fx2_check('138: a Nigerian state priced by the rest-of-country zone shows a firm price once the state is chosen', $kano !== null && $kano['estimated'] === false && $kano['unmatched'] === false && (float)$kano['amount'] > 0, json_encode($kano));
fx2_check('138: it is still an estimate before a state is chosen, and Lagos keeps its own price', ($noState['estimated'] ?? null) === true && ($lagos['estimated'] ?? null) === false && (float)$lagos['amount'] !== (float)$kano['amount'], json_encode([$noState, $lagos]));

/* ================= small ones ================= */
$css = (string)file_get_contents(__DIR__.'/../m/inc/theme.css');
fx2_check('73: checkout dropdowns are styled like the other fields and are 16px', (bool)preg_match('/\.co-grid \.field select\{[^}]*width:100%[^}]*font-size:1rem[^}]*\}/', $css) && str_contains($css, '.co-grid .field-row>.field{min-width:0}') && str_contains($checkoutSource, 'inputmode="numeric"'));
fx2_check('74: at phone widths the thank-you order summary scrolls with the page', (bool)preg_match('/@media\(max-width:880px\)\{\.ty-grid\{grid-template-columns:1fr\}\.ty-grid \.csum\{position:static\}\}/', $css));
fx2_check('135: a long email address wraps instead of widening the thank-you page', (bool)preg_match('/\.ty-hero \.lead\{[^}]*overflow-wrap:anywhere[^}]*\}/', $css) && str_contains($css, '.ty-grid>*{min-width:0}'));
$deadlineTs = gmmktime(18, 50, 0, 11, 14, 2026);
fx2_check('140: the pay-by time names its time zone', bank_transfer_deadline_text($deadlineTs, 'NG') === '14 Nov 2026, 19:50 Lagos time' && bank_transfer_deadline_text($deadlineTs, 'US') === '14 Nov 2026, 18:50 UTC' && bank_transfer_deadline_text($deadlineTs) === '14 Nov 2026, 18:50 UTC');
$instructions = bank_transfer_instructions(fx2_order($db, (string)$r1['ref']));
$panel = bank_transfer_instructions_html($instructions);
fx2_check('140: the thank-you and proof pages show it', !empty($instructions['available']) && str_contains($panel, 'Lagos time</b>') && str_ends_with((string)$instructions['deadline'], 'Lagos time'), fx2_text($panel));
fx2_check('141: the "Pay by bank transfer" heading has a valid style', str_contains($panel, '<h3 style="font-family:var(--font);margin:0 0 .4rem">Pay by bank transfer</h3>') && !str_contains($panel, '\\var('));
fx2_check('122: Nigerian carriers and DHL open the right tracking page', order_carrier_track_url('GIG Logistics', 'G123') === 'https://giglogistics.com/track-shipment/' && order_carrier_track_url('GIGL', 'G123') === 'https://giglogistics.com/track-shipment/'
    && str_starts_with(order_carrier_track_url('DHL', 'D1'), 'https://www.dhl.com/global-en/') && str_contains(order_carrier_track_url('USPS', '9400'), 'tools.usps.com') && !str_contains(order_carrier_track_url('Gigantic Freight', 'X1'), 'giglogistics'));
fx2_check('122: a returned order is shown as closed on the customer order page', str_contains($orderSource, "['cancelled','canceled','refunded','returned']"));
/* timed from when the bag was saved since the three reminders (ads funnel group 4); the behaviour is proved in
   tests/ads_funnel_integration_test.php section 12.6 */
fx2_check('124: the abandoned-bag scan ignores bags older than 7 days', (bool)preg_match("/c\.saved_at>NOW\(\)-INTERVAL 7 DAY\s+AND c\.saved_at<=NOW\(\)-INTERVAL \(CASE c\.reminded WHEN 0 THEN 2 /", (string)file_get_contents(__DIR__.'/../m/inc/mailer.php')));
$rateKey = 'checkout:fx2-'.$run;
fx2_sql($db, 'INSERT INTO m_rate (rkey,hits,reset_at) VALUES ('.fx2_q($db, $rateKey).',26,NOW() + INTERVAL 1500 SECOND)');
fx2_check('125: the "please wait" message says how long', payment_rate_wait_text($rateKey) === 'Please try again in about 25 minutes.' && payment_rate_wait_text('checkout:fx2-none-'.$run) === 'Please try again in about 60 minutes.', payment_rate_wait_text($rateKey));
fx2_check('125: checkout, PayPal and the Paystack return no longer say "wait a moment"', !str_contains($checkoutSource, 'Please wait a moment') && !str_contains((string)file_get_contents(__DIR__.'/../m/paypal.php'), 'Wait before trying again') && !str_contains((string)file_get_contents(__DIR__.'/../m/paystack-callback.php'), 'Please wait a moment')
    && strpos($checkoutSource, "rate_limit(rate_key('checkout'), 25, 3600)") > strpos($checkoutSource, 'checkout_total_changed($_POST['));
$doc = (string)file_get_contents(__DIR__.'/../docs/SECURE-CHECKOUT.md');
fx2_check('142: the secure-checkout document matches the code', !str_contains($doc, 'checkout remains disabled') && !str_contains($doc, 'does not call PayPal') && str_contains($doc, 'PAYPAL_MERCHANT_ID') && str_contains($doc, 'calls the provider') && (bool)preg_match('/\| `PAYPAL_CLIENT_ID`[^|]*`PAYPAL_MERCHANT_ID`/', (string)file_get_contents(__DIR__.'/../docs/GO-LIVE.md')));
fx2_check('90: the delivery address is not sent to PayPal (left as it was, and the document says so)', !str_contains((string)file_get_contents(__DIR__.'/../m/inc/pay.php'), 'SET_PROVIDED_ADDRESS') && str_contains($doc, 'not sent to PayPal'));

/* ================= the pages, through the stand-in gateway (tests/fixtures/checkout_gateway_stub.php) ================= */
function fx2_http(string $method, string $url, array $fields, array &$jar, array $headers = [], ?string $rawBody = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_HEADER=>true, CURLOPT_FOLLOWLOCATION=>false, CURLOPT_TIMEOUT=>60, CURLOPT_HTTPHEADER=>array_merge(['Expect:'], $headers)]);
    if ($jar) curl_setopt($ch, CURLOPT_COOKIE, implode('; ', array_map(static fn($k, $v) => $k.'='.$v, array_keys($jar), $jar)));
    if ($method === 'POST') { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody ?? http_build_query($fields)); }
    $raw = (string)curl_exec($ch);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $location = '';
    foreach (preg_split('/\r?\n/', substr($raw, 0, $headerSize)) as $line) {
        if (preg_match('/^Set-Cookie:\s*([^=;\s]+)=([^;]*)/i', $line, $m)) { if ($m[2] === '' || $m[2] === 'deleted') unset($jar[$m[1]]); else $jar[$m[1]] = $m[2]; }
        if (preg_match('/^Location:\s*(\S+)/i', $line, $m)) $location = $m[1];
    }
    return ['status'=>(int)curl_getinfo($ch, CURLINFO_HTTP_CODE), 'location'=>$location, 'body'=>(string)substr($raw, $headerSize)];
}
function fx2_server(int $port, array $env, bool $withStub) {
    $command = [PHP_BINARY, '-d', 'display_errors=0'];
    if ($withStub) { $command[] = '-d'; $command[] = 'auto_prepend_file='.__DIR__.'/fixtures/checkout_gateway_stub.php'; }
    array_push($command, '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__));
    $server = proc_open($command, [0=>['pipe', 'r'], 1=>['file', '/dev/null', 'a'], 2=>['file', '/dev/null', 'a']], $pipes, null, $env);
    for ($i = 0; $i < 60; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); return $server; } usleep(100000); }
    return $server;
}
$stubDir = sys_get_temp_dir().'/fx2-stub-'.$run; @mkdir($stubDir, 0777, true);
$stubCalls = static function (string $provider, string $call) use ($stubDir): array {
    $out = [];
    foreach ((array)@file($stubDir.'/calls.log', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) { $entry = json_decode((string)$line, true); if (is_array($entry) && $entry['provider'] === $provider && $entry['call'] === $call) $out[] = $entry; }
    return $out;
};
$port = random_int(20100, 20800);
$gateway = fx2_server($port, array_merge(getenv(), ['PHP_CLI_SERVER_WORKERS'=>'4', 'CHECKOUT_STUB_DIR'=>$stubDir, 'PAYPAL_CLIENT_ID'=>'test-client-id', 'PAYPAL_SECRET'=>'test-client-secret', 'PAYPAL_WEBHOOK_ID'=>'WH-TEST', 'PAYPAL_MERCHANT_ID'=>'MERCHANT-TEST', 'PAYPAL_ENV'=>'sandbox',
    'ADMIN_PASSWORD_HASH'=>password_hash('fx2-not-a-real-password', PASSWORD_DEFAULT)]), true);
$base = 'http://127.0.0.1:'.$port;
$local = static fn(string $url): string => $base.(string)parse_url($url, PHP_URL_PATH).(parse_url($url, PHP_URL_QUERY) ? '?'.parse_url($url, PHP_URL_QUERY) : '');
$stranger = [];
$health = fx2_http('GET', $base.'/health.php', [], $stranger);
$healthJson = (array)json_decode($health['body'], true);
fx2_check('66: health.php reports when the scheduler last ran, without failing the deploy check for it', $health['status'] === 200 && ($healthJson['ok'] ?? null) === true && in_array(($healthJson['scheduler']['state'] ?? ''), ['never', 'ok', 'late'], true) && array_key_exists('last_run_at', (array)($healthJson['scheduler'] ?? [])), $health['status'].' '.substr($health['body'], 0, 200));

/* 91: a guest who returns from Paystack in another browser */
$stranger = [];
$back = fx2_http('GET', $base.'/m/paystack-callback.php?reference='.$lost['reference'], [], $stranger);
parse_str((string)parse_url($back['location'], PHP_URL_QUERY), $backQuery);
fx2_check('91: a guest returning from Paystack in another browser is taken to their order by its signed link', $back['status'] === 303 && str_contains($back['location'], '/m/order-status.php?o='.$lostIntent['order_ref'].'&x=') && order_status_link_valid((string)$lostIntent['order_ref'], (string)($backQuery['x'] ?? ''), (string)($backQuery['s'] ?? '')), $back['status'].' '.$back['location']);
$statusPage = fx2_http('GET', $local($back['location']), [], $stranger);
for ($hop = 0; $hop < 3 && in_array($statusPage['status'], [302, 303], true); $hop++) $statusPage = fx2_http('GET', $local($statusPage['location']), [], $stranger);
fx2_check('91: that page shows the order, not "Order not found"', $statusPage['status'] === 200 && str_contains($statusPage['body'], (string)$lostIntent['order_ref']) && !str_contains($statusPage['body'], 'Order not found'), (string)$statusPage['status']);
/* 85: the return page for a closed attempt never says "nothing was taken" on a guess */
$closedPage = fx2_http('GET', $base.'/m/paystack-callback.php?reference='.$slow['reference'], [], $stranger);
$closedText = fx2_text($closedPage['body']);
fx2_check('85: the return page for a closed checkout tells the shopper what to do if money left their account', str_contains($closedText, 'This checkout has closed') && str_contains($closedText, 'If money has left your account, contact us with your bank receipt before paying again') && !str_contains($closedText, 'nothing was taken'), substr($closedText, 0, 300));
/* 63: the same page, when Paystack says the closed attempt was paid */
fx2_new_session(); $returnBuyer = fx2_buyer('latereturn');
$returnAttempt = fx2_start(fx2_totals(1), $returnBuyer);
payment_intent_fail((string)$returnAttempt['reference'], 'fx2_closed'); fx2_new_session();
file_put_contents($stubDir.'/paystack-verify-'.$returnAttempt['reference'].'.json', json_encode(fx2_txn((string)$returnAttempt['reference'], 3500000, $returnBuyer['email'])));
$lateReturn = fx2_http('GET', $base.'/m/paystack-callback.php?reference='.$returnAttempt['reference'], [], $stranger);
$returnIntent = fx2_intent($db, (string)$returnAttempt['reference']);
fx2_check('63: returning after the checkout closed with a payment Paystack confirms gives the order', $lateReturn['status'] === 303 && $returnIntent['status'] === 'captured' && str_contains($lateReturn['location'], '/m/order-status.php?o='.$returnIntent['order_ref']) && (fx2_order($db, (string)$returnIntent['order_ref'])['status'] ?? '') === 'paid'
    && count($stubCalls('paystack', 'verify')) >= 2, $lateReturn['status'].' '.$lateReturn['location'].' '.$returnIntent['status']);

/* 33 over the pages: "Pay now" with Paystack */
$pageEmail = "fx2-paypage-{$run}@example.test";
$pageRef = fx2_reserved_order($db, $pageEmail, 1, 30000.0, 7000.0);
$shopper = [];
$forged = fx2_http('GET', $base.'/m/order.php?pay=1&o='.$pageRef.'&x='.(time() + 86400).'&s='.str_repeat('a', 64), [], $shopper);
fx2_check('33: the pay page opens only with the signed link or the owner\'s account', in_array($forged['status'], [302, 303], true) && str_contains($forged['location'], '/m/order-status.php') && !str_contains($forged['body'], 'Pay for your order'), $forged['status'].' '.$forged['location']);
$payUrl = order_pay_url($pageRef);
$payPage = fx2_http('GET', $local($payUrl), [], $shopper);
$payText = fx2_text($payPage['body']);
fx2_check('33: the signed link from the email opens the order\'s pay page at its saved total', $payPage['status'] === 200 && str_contains($payText, 'Pay for your order') && str_contains($payText, 'This pays order '.$pageRef.' at the price it was reserved at') && (bool)preg_match('/Total to pay\s*₦37,000/u', $payText) && str_contains($payText, 'with card, bank or USSD'), $payPage['status'].' '.substr($payText, 0, 300));
$pageCsrf = preg_match('/name="csrf" value="([^"]+)"/', $payPage['body'], $m) ? $m[1] : '';
$ordersBefore = (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_orders');
$toPaystack = fx2_http('POST', $local($payUrl), ['csrf'=>$pageCsrf, 'act'=>'paystack'], $shopper);
$pageIntent = $db->query("SELECT * FROM m_payment_intents WHERE provider='paystack' AND cart_snapshot LIKE '%".$db->real_escape_string($pageRef)."%' ORDER BY id DESC LIMIT 1")->fetch_assoc() ?: [];
$pageInit = array_values(array_filter($stubCalls('paystack', 'initialize'), static fn($c) => $c['reference'] === ($pageIntent['intent_ref'] ?? '')));
fx2_check('33: paying sends the shopper to Paystack for exactly the saved total', $toPaystack['status'] === 303 && str_starts_with($toPaystack['location'], 'https://checkout.paystack.com/') && count($pageInit) === 1 && (int)$pageInit[0]['amount'] === 3700000 && $pageInit[0]['email'] === $pageEmail, $toPaystack['status'].' '.$toPaystack['location']);
file_put_contents($stubDir.'/paystack-verify-'.($pageIntent['intent_ref'] ?? 'none').'.json', json_encode(fx2_txn((string)($pageIntent['intent_ref'] ?? ''), 3700000, $pageEmail)));
$returned = fx2_http('GET', $base.'/m/paystack-callback.php?reference='.($pageIntent['intent_ref'] ?? ''), [], $shopper);
$pageOrder = fx2_order($db, $pageRef);
fx2_check('33: back from Paystack, THAT order is paid and no other order exists', $returned['status'] === 303 && str_contains($returned['location'], '/m/thankyou.php?ref='.$pageRef) && $pageOrder['status'] === 'paid' && (float)$pageOrder['amount_captured'] === 37000.0
    && (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_orders') === $ordersBefore && (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.fx2_q($db, $pageEmail)) === 1, $returned['status'].' '.$returned['location'].' '.$pageOrder['status']);
$again = fx2_http('GET', $local($payUrl), [], $shopper);
fx2_check('33: the pay link of a paid order shows where the order stands instead of a second payment', in_array($again['status'], [302, 303], true) && str_contains($again['location'], '/m/order-status.php?o='.$pageRef), $again['status'].' '.$again['location']);

/* 33 and 62 over the pages: "Pay now" with PayPal, closing the window, then paying */
$usdEmail = "fx2-paypal-{$run}@example.test";
$usdRef = fx2_reserved_order($db, $usdEmail, 1, 30.0, 5.95, 'USD', 'US');
$usdUrl = order_pay_url($usdRef); parse_str((string)parse_url($usdUrl, PHP_URL_QUERY), $usdQuery);
$buyerJar = [];
$usdPage = fx2_http('GET', $local($usdUrl), [], $buyerJar);
$usdCsrf = preg_match('/body\.append\(\'csrf\',"([^"]+)"\)/', $usdPage['body'], $m) ? $m[1] : '';
fx2_check('33: a US-dollar reserved order offers PayPal on its pay page', $usdPage['status'] === 200 && str_contains($usdPage['body'], 'id="paypal-buttons"') && $usdCsrf !== '' && (bool)preg_match('/Total to pay\s*\$35\.95/', fx2_text($usdPage['body'])), $usdPage['status'].' '.substr(fx2_text($usdPage['body']), 0, 200));
$payFields = ['csrf'=>$usdCsrf, 'pay_order'=>$usdRef, 'x'=>(string)($usdQuery['x'] ?? ''), 's'=>(string)($usdQuery['s'] ?? '')];
$qtyBeforePaypal = fx2_qty($db);
$created = fx2_http('POST', $base.'/m/paypal.php?action=create', $payFields, $buyerJar);
$createdJson = (array)json_decode($created['body'], true);
$ppCreate = array_values(array_filter($stubCalls('paypal', 'create'), static fn($c) => $c['id'] === ($createdJson['id'] ?? '')));
fx2_check('33: PayPal is asked for the total saved on that order, under its order number', $created['status'] === 200 && !empty($createdJson['id']) && count($ppCreate) === 1 && $ppCreate[0]['amount'] === '35.95' && $ppCreate[0]['reference_id'] === $usdRef && fx2_qty($db) === $qtyBeforePaypal - 1, $created['status'].' '.$created['body']);
$otherJar = [];
$otherPage = fx2_http('GET', $local($usdUrl), [], $otherJar);
$otherCsrf = preg_match('/body\.append\(\'csrf\',"([^"]+)"\)/', $otherPage['body'], $m) ? $m[1] : '';
$foreignCancel = (array)json_decode(fx2_http('POST', $base.'/m/paypal.php?action=cancel', ['csrf'=>$otherCsrf, 'order'=>(string)($createdJson['id'] ?? '')], $otherJar)['body'], true);
fx2_check('62: another browser cannot release someone else\'s attempt', $otherCsrf !== '' && ($foreignCancel['released'] ?? null) === false && fx2_qty($db) === $qtyBeforePaypal - 1, json_encode($foreignCancel));
$cancelled = fx2_http('POST', $base.'/m/paypal.php?action=cancel', ['csrf'=>$usdCsrf, 'order'=>(string)($createdJson['id'] ?? '')], $buyerJar);
$cancelledIntent = $db->query('SELECT status,failure_code FROM m_payment_intents WHERE provider_order_id='.fx2_q($db, (string)($createdJson['id'] ?? 'none')))->fetch_assoc() ?: [];
fx2_check('62: closing the PayPal window releases its hold at once', $cancelled['status'] === 200 && (((array)json_decode($cancelled['body'], true))['released'] ?? false) === true && fx2_qty($db) === $qtyBeforePaypal && ($cancelledIntent['status'] ?? '') === 'failed' && ($cancelledIntent['failure_code'] ?? '') === 'paypal_window_closed', $cancelled['body'].' '.json_encode($cancelledIntent));
$createdAgain = (array)json_decode(fx2_http('POST', $base.'/m/paypal.php?action=create', $payFields, $buyerJar)['body'], true);
$captured = fx2_http('POST', $base.'/m/paypal.php?action=capture', ['csrf'=>$usdCsrf, 'order'=>(string)($createdAgain['id'] ?? '')], $buyerJar);
$capturedJson = (array)json_decode($captured['body'], true);
$usdOrder = fx2_order($db, $usdRef);
fx2_check('33: the PayPal payment makes THAT order paid, once', !empty($capturedJson['ok']) && ($capturedJson['ref'] ?? '') === $usdRef && $usdOrder['status'] === 'paid' && (float)$usdOrder['amount_captured'] === 35.95 && $usdOrder['payment_provider'] === 'paypal'
    && (int)fx2_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE email='.fx2_q($db, $usdEmail)) === 1 && fx2_qty($db) === $qtyBeforePaypal - 1, $captured['status'].' '.$captured['body']);

/* 127: the thank-you page of an order that is no longer live (this browser has just paid $usdRef, so it may see it) */
$thanks = fx2_http('GET', $base.'/m/thankyou.php?ref='.$usdRef, [], $buyerJar);
fx2_check('127 fixture: a paid order shows the tick and "Thank you"', $thanks['status'] === 200 && str_contains($thanks['body'], 'class="ty-check"') && str_contains($thanks['body'], '<h1>Thank you'), (string)$thanks['status']);
fx2_sql($db, "UPDATE m_orders SET status='cancelled' WHERE ref=".fx2_q($db, $usdRef));
$closedThanks = fx2_http('GET', $base.'/m/thankyou.php?ref='.$usdRef, [], $buyerJar);
fx2_check('127: a cancelled order shows a plain heading and "Shop again", with no tick and no "Thank you"', $closedThanks['status'] === 200 && str_contains($closedThanks['body'], '<h1 data-ty="closed">This order was canceled.</h1>') && str_contains($closedThanks['body'], '>Shop again</a>')
    && !str_contains($closedThanks['body'], 'class="ty-check"') && !str_contains($closedThanks['body'], '<h1>Thank you'), substr(fx2_text($closedThanks['body']), 0, 200));
fx2_sql($db, "UPDATE m_orders SET status='refunded' WHERE ref=".fx2_q($db, $usdRef));
$refundedThanks = fx2_http('GET', $base.'/m/thankyou.php?ref='.$usdRef, [], $buyerJar);
fx2_check('127: a refunded order says so', str_contains($refundedThanks['body'], 'This order was refunded.') && !str_contains($refundedThanks['body'], 'class="ty-check"'));
if (is_resource($gateway)) { proc_terminate($gateway); proc_close($gateway); }

/* 85: the webhook when the database cannot be reached */
$downPort = $port + 1;
$downServer = fx2_server($downPort, array_merge(getenv(), ['PHP_CLI_SERVER_WORKERS'=>'2', 'DB_HOST'=>'127.0.0.1', 'DB_PORT'=>'1']), false);
$hookBody = (string)json_encode(['event'=>'charge.success', 'data'=>fx2_txn((string)$down['reference'], 3500000, $downBuyer['email'])], JSON_UNESCAPED_SLASHES);
$none = [];
$hook = fx2_http('POST', 'http://127.0.0.1:'.$downPort.'/m/paystack-webhook.php', [], $none, ['Content-Type: application/json', 'x-paystack-signature: '.hash_hmac('sha512', $hookBody, 'sk_test_payments_fix2_0001')], $hookBody);
fx2_check('85: with the database unreachable the Paystack webhook answers with an error, so Paystack sends it again', $hook['status'] >= 500 && (((array)json_decode($hook['body'], true))['ok'] ?? null) !== true, $hook['status'].' '.substr($hook['body'], 0, 200));
if (is_resource($downServer)) { proc_terminate($downServer); proc_close($downServer); }
$strayData = fx2_txn('PI-'.strtoupper(bin2hex(random_bytes(12))), 100000, 'nobody@example.test');
$stray = payment_finalize_paystack((string)$strayData['reference'], $strayData, 'charge.success:'.$strayData['id'], 'PAYSTACK.CHARGE.SUCCESS', hash('sha256', (string)json_encode($strayData)));
fx2_check('85: a signed event for a checkout this site never made is written down for review and the owner is told', empty($stray['ok']) && empty($stray['retry']) && ($stray['code'] ?? '') === 'intent_not_found'
    && (int)fx2_scalar($db, "SELECT COUNT(*) FROM m_payment_events WHERE provider='paystack' AND provider_order_id=".fx2_q($db, (string)$strayData['reference'])." AND outcome='manual_review'") === 1
    && count(fx2_mail($db, fx2_owner_key('payment-unmatched:'.$strayData['reference']))) === 1, json_encode($stray));

/* ---------- put things back ---------- */
foreach ($zonesBefore as $__id => $__active) $db->query('UPDATE m_shipping_zones SET active='.(int)$__active.' WHERE id='.(int)$__id);
foreach ($settingBefore as $__key => $__value) {
    if ($__value === null) { $db->query('DELETE FROM m_settings WHERE setting_key='.fx2_q($db, $__key)); continue; }
    try { setting_save($db, $__key, $__value, 'fx2-test', 'payments fix2 restore'); } catch (Throwable $e) { /* left as set */ }
}
paystack_http_set(null);

echo "\n".($failures === 0 ? "PAYMENTS FIX2 OK ({$passes} checks)" : "{$failures} PAYMENTS FIX2 FAILURE(S)")."\n";
exit($failures === 0 ? 0 : 1);
