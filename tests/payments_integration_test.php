<?php
declare(strict_types=1);

/* PAYMENTS package against a real MySQL: bank transfer end to end (two-person bank accounts,
   reservation with stock hold, signed guest proof links, two-person verification, expiry),
   Paystack (recorded HTTP responses, webhook signature over real HTTP, idempotent settlement,
   saved cards, refunds), pay from earnings (full and partial, returned on refund), refunds for
   every non-PayPal method through the two-person flow, and admin permissions. */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=payments-integration-secret-at-least-32-bytes');
putenv('COMMISSIONS_ENABLED=0');
putenv('PAYSTACK_SECRET_KEY=sk_test_payments_integration_0001');
putenv('PAYSTACK_PUBLIC_KEY=pk_test_payments_integration_0001');

require_once __DIR__.'/../m/inc/pay.php';
require_once __DIR__.'/../m/inc/payments.php';
require_once __DIR__.'/../m/inc/paystack.php';
require_once __DIR__.'/../m/inc/bank_transfer.php';
require_once __DIR__.'/../m/inc/operations_control.php';
require_once __DIR__.'/../m/admin/inc.php';

$failures = 0;
function pay_check(string $name, bool $condition): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function pay_scalar(mysqli $db, string $sql) {
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException('Fixture query failed: '.$db->error);
    $row = $result->fetch_row();
    return $row[0] ?? null;
}
function pay_exec(mysqli $db, string $sql): void {
    if (!$db->query($sql)) throw new RuntimeException('Fixture statement failed: '.$db->error);
}
function pay_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function pay_qty(mysqli $db): int { return (int)pay_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900015'); }
function pay_order(mysqli $db, string $ref): array { return $db->query('SELECT * FROM m_orders WHERE ref='.pay_q($db, $ref))->fetch_assoc() ?: []; }
function pay_balance(mysqli $db, string $participant): array { return $db->query('SELECT available,reserved FROM m_compensation_balances WHERE participant_id='.pay_q($db, $participant))->fetch_assoc() ?: ['available'=>null,'reserved'=>null]; }
function pay_totals(int $qty, float $unit, float $shipping): array {
    $line = $unit * $qty;
    return [
        'items'=>[['product_id'=>900015,'name'=>'Payments product','qty'=>$qty,'price'=>$unit,'sub'=>0,'line'=>$line,'unit_bv'=>25.0,'line_bv'=>25.0 * $qty,'net_line_sales'=>$line]],
        'subtotal'=>$line,'commissionable_subtotal'=>$line,'commissionable_bv'=>25.0 * $qty,'savings'=>0,'qty_savings'=>0,'discount'=>0,
        'shipping'=>$shipping,'tax'=>0,'tax_state'=>'','total'=>$line + $shipping,'is_subscription'=>0,'code'=>'','currency'=>'NGN','country_code'=>'NG',
    ];
}
function pay_action(mysqli $db, string $orderRef, float $amount, string $currency): int {
    $ref = 'FA-'.strtoupper(bin2hex(random_bytes(10)));
    $reason = 'Integration refund for '.$orderRef;
    $stmt = $db->prepare("INSERT INTO m_financial_actions (action_ref,order_ref,action_type,requested_amount,currency,reason,status,requested_by,approved_by,approved_at) VALUES (?,?,'refund_request',?,?,?,'approved','test-pay-maker','test-pay-checker',NOW())");
    $stmt->bind_param('ssdss', $ref, $orderRef, $amount, $currency, $reason);
    $stmt->execute();
    return (int)$db->insert_id;
}

/* ---- Recorded Paystack responses (no network) ------------------------------------------- */
$GLOBALS['paystack_log'] = [];
$GLOBALS['paystack_next_tx'] = 7100000 + random_int(1, 99999) * 10;
$GLOBALS['paystack_refund_mode'] = 'accept';
function paystack_fake_transaction(string $reference, int $amount, string $email): array {
    $GLOBALS['paystack_next_tx']++;
    return ['id'=>$GLOBALS['paystack_next_tx'],'domain'=>'test','status'=>'success','reference'=>$reference,'amount'=>$amount,'currency'=>'NGN',
        'paid_at'=>gmdate('Y-m-d\TH:i:s.000\Z'),'channel'=>'card','gateway_response'=>'Successful','customer'=>['email'=>$email],
        'authorization'=>['authorization_code'=>'AUTH_payintegration01','bin'=>'408408','last4'=>'4081','exp_month'=>'12','exp_year'=>'2030','channel'=>'card','card_type'=>'visa','bank'=>'TEST BANK','country_code'=>'NG','brand'=>'visa','reusable'=>true,'signature'=>'SIG_payintegration01']];
}
paystack_http_set(static function (string $method, string $url, array $headers, ?string $body): array {
    $payload = $body === null ? [] : (json_decode($body, true) ?: []);
    $GLOBALS['paystack_log'][] = ['method'=>$method,'url'=>$url,'payload'=>$payload,'auth'=>in_array('Authorization: Bearer '.paystack_secret_key(), $headers, true)];
    $path = (string)parse_url($url, PHP_URL_PATH);
    if ($path === '/transaction/initialize') {
        return ['status'=>200,'body'=>json_encode(['status'=>true,'message'=>'Authorization URL created','data'=>['authorization_url'=>'https://checkout.paystack.com/'.strtolower(substr((string)$payload['reference'], 3, 12)),'access_code'=>'acc_'.substr((string)$payload['reference'], 3, 8),'reference'=>$payload['reference']]])];
    }
    if (str_starts_with($path, '/transaction/verify/')) {
        $reference = rawurldecode(substr($path, strlen('/transaction/verify/')));
        $data = $GLOBALS['paystack_verify'][$reference] ?? null;
        return $data ? ['status'=>200,'body'=>json_encode(['status'=>true,'message'=>'Verification successful','data'=>$data])] : ['status'=>400,'body'=>json_encode(['status'=>false,'message'=>'Transaction reference not found'])];
    }
    if ($path === '/transaction/charge_authorization') {
        return ['status'=>200,'body'=>json_encode(['status'=>true,'message'=>'Charge attempted','data'=>paystack_fake_transaction((string)$payload['reference'], (int)$payload['amount'], (string)$payload['email'])])];
    }
    if ($path === '/refund') {
        if ($GLOBALS['paystack_refund_mode'] === 'reject') return ['status'=>400,'body'=>json_encode(['status'=>false,'message'=>'Refund amount exceeds transaction amount'])];
        if ($GLOBALS['paystack_refund_mode'] === 'timeout') return ['status'=>0,'body'=>''];
        return ['status'=>200,'body'=>json_encode(['status'=>true,'message'=>'Refund has been queued for processing','data'=>['id'=>random_int(3000000, 3999999),'status'=>'pending','amount'=>(int)$payload['amount'],'currency'=>'NGN','transaction'=>['id'=>(int)$payload['transaction']],'fully_deducted'=>true,'domain'=>'test']])];
    }
    return ['status'=>404,'body'=>json_encode(['status'=>false,'message'=>'Not found'])];
});

$db = orders_db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }

/* ---- Fixtures --------------------------------------------------------------------------- */
pay_exec($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id INT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',price DECIMAL(14,2) NOT NULL DEFAULT 0,points DECIMAL(14,4) NOT NULL DEFAULT 0,bv DECIMAL(14,4) NOT NULL DEFAULT 0,qty INT NOT NULL DEFAULT 0,status VARCHAR(8) NOT NULL DEFAULT '1',sku VARCHAR(80) NOT NULL DEFAULT '',category VARCHAR(80) NOT NULL DEFAULT '',description TEXT NOT NULL,image VARCHAR(255) NOT NULL DEFAULT '') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
pay_exec($db, "INSERT INTO eshop_products (product_id,product_name,price,points,bv,qty,status,sku,category,description,image) VALUES (900015,'Payments product',25,25,25,50,'1','PAYMENTS-900015','test','Payments fixture','') ON DUPLICATE KEY UPDATE qty=50,status='1'");
pay_exec($db, "DELETE FROM m_bank_account_changes WHERE requested_by LIKE 'test-pay-%'");
pay_exec($db, "DELETE FROM m_bank_accounts WHERE created_by LIKE 'test-pay-%'");
pay_exec($db, "DELETE FROM m_bank_accounts WHERE country_code='NG' AND currency='NGN'");
pay_exec($db, "DELETE FROM m_people WHERE legacy_distributor_id='PAY-EARN-1'");
$earnPerson = 'UPP-'.strtoupper(substr(hash('sha256', "distributor\0PAY-EARN-1"), 0, 24));
$stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,commission_eligible,status,source_record_sha256) VALUES (?,'distributor','PAY-EARN-1','pay-earn@example.test',?,'Earnings Partner',1,'active',?)");
$emailHash = hash('sha256', 'pay-earn@example.test'); $digest = hash('sha256', 'payments-fixture');
$stmt->bind_param('sss', $earnPerson, $emailHash, $digest); $stmt->execute();
pay_exec($db, "INSERT INTO m_compensation_balances (participant_id,available,reserved,currency) VALUES ('PAY-EARN-1',100,0,'USD') ON DUPLICATE KEY UPDATE available=100,reserved=0");
/* Earnings pay only for orders in the partner's home country (here Nigeria, from the member profile). */
if (($profiles = $db->query("SHOW TABLES LIKE 'm_member_profiles'")) && $profiles->num_rows > 0) {
    pay_exec($db, "INSERT INTO m_member_profiles (member_id,country_code) VALUES ('PAY-EARN-1','NG') ON DUPLICATE KEY UPDATE country_code='NG'");
}
$ng = country_get('NG');
pay_check('Nigeria is seeded at commission rate 1000', $ng !== null && (float)$ng['commission_rate'] === 1000.0 && $ng['currency'] === 'NGN');
foreach (['payments.bank_transfer_enabled'=>true,'payments.paystack_enabled'=>true,'payments.earnings_checkout_enabled'=>true,'payments.bank_transfer_hold_hours'=>72,'payments.paystack_currencies'=>['NGN','USD']] as $key => $value) {
    setting_save($db, $key, $value, 'test-pay-admin', 'payments integration fixture');
}
$buyer = ['email'=>'pay-buyer@example.test','name'=>'Ada Buyer','phone'=>'08030000000','address'=>'1 Marina, Lagos','line1'=>'1 Marina','city'=>'Lagos','state'=>'Lagos','zip'=>'','country'=>'NG','fulfillment'=>'','user_id'=>'','purchaser_person_ref'=>''];
$partner = ['email'=>'pay-earn@example.test','name'=>'Earnings Partner','phone'=>'08030000001','address'=>'2 Allen Ave, Ikeja','line1'=>'2 Allen Ave','city'=>'Ikeja','state'=>'Lagos','zip'=>'','country'=>'NG','fulfillment'=>'','user_id'=>'PAY-EARN-1','purchaser_person_ref'=>$earnPerson];

/* ---- Checkout helpers ------------------------------------------------------------------- */
pay_check('Nigerian states list has the 36 states and the FCT, the US list has the states as codes', count(checkout_states_for('NG')) === 37 && in_array('Lagos', checkout_states_for('NG'), true) && in_array('TX', checkout_states_for('US'), true) && count(checkout_states_for('US')) >= 51 && checkout_states_for('GH') === []);
pay_check('order country follows the cart currency', payment_order_country(pay_totals(1, 37500, 7500))['country_code'] === 'NG' && payment_totals_currency(['total'=>1]) === 'USD');

/* ---- Bank accounts: two-person ---------------------------------------------------------- */
[$proposed, $changeRef] = bank_account_propose($db, 'create', 0, ['country_code'=>'NG','currency'=>'NGN','bank_name'=>'Test Bank Nigeria','account_name'=>'Upward International LLC','account_number'=>'0123456789','bank_code'=>'058','instructions'=>'Use the payment reference as the narration.','sort_order'=>10], 'Company collection account', 'test-pay-maker');
pay_check('a new bank account is only a proposal', $proposed && bank_account_for('NG', 'NGN') === null);
$methodsBefore = array_column(payment_methods_for($ng, 45000, false), 'method');
pay_check('bank transfer is not offered before an account is approved', !in_array('bank_transfer', $methodsBefore, true));
$changeId = (int)pay_scalar($db, 'SELECT id FROM m_bank_account_changes WHERE change_ref='.pay_q($db, (string)$changeRef));
[$selfApproved] = bank_account_decide($db, $changeId, 'approve', '', 'test-pay-maker');
pay_check('the proposer cannot approve their own bank account', !$selfApproved && bank_account_for('NG', 'NGN') === null);
[$approved] = bank_account_decide($db, $changeId, 'approve', 'Checked against the bank letter', 'test-pay-checker');
$account = bank_account_for('NG', 'NGN');
pay_check('a second operator puts the account live', $approved && $account !== null && $account['approved_by'] === 'test-pay-checker');
[$updateProposed, $updateRef] = bank_account_propose($db, 'update', (int)$account['id'], ['country_code'=>'NG','currency'=>'NGN','bank_name'=>'Test Bank Nigeria','account_name'=>'Upward International LLC','account_number'=>'0123456780','bank_code'=>'058','instructions'=>'Use the payment reference as the narration.','sort_order'=>10], 'Account number corrected', 'test-pay-maker');
pay_check('an account change stays pending until approved', $updateProposed && bank_account_for('NG', 'NGN')['account_number'] === '0123456789');
$updateId = (int)pay_scalar($db, 'SELECT id FROM m_bank_account_changes WHERE change_ref='.pay_q($db, (string)$updateRef));
bank_account_decide($db, $updateId, 'approve', 'Confirmed', 'test-pay-checker');
pay_check('the approved change is what customers see', bank_account_for('NG', 'NGN')['account_number'] === '0123456780');

/* ---- Payment methods -------------------------------------------------------------------- */
$methods = array_column(payment_methods_for($ng, 45000, true), 'method');
pay_check('partner in Nigeria sees Paystack, bank transfer and earnings', $methods === ['paystack','bank_transfer','earnings']);
pay_check('a retail customer is not offered earnings', !in_array('earnings', array_column(payment_methods_for($ng, 45000, false), 'method'), true));
putenv('PAYSTACK_SECRET_KEY');
pay_check('without keys Paystack is disabled with a clear reason', !paystack_ready() && str_contains(paystack_unavailable_reason(), 'PAYSTACK_SECRET_KEY') && !in_array('paystack', array_column(payment_methods_for($ng, 45000, true), 'method'), true));
pay_check('without keys Paystack checkout refuses to start', (paystack_checkout_start(pay_totals(1, 37500, 7500), $buyer, 'NGN')['code'] ?? '') === 'paystack_unavailable');
putenv('PAYSTACK_SECRET_KEY=sk_test_payments_integration_0001');
pay_check('Paystack keys from different modes are refused', (function () { putenv('PAYSTACK_PUBLIC_KEY=pk_live_mismatch'); $reason = paystack_unavailable_reason(); putenv('PAYSTACK_PUBLIC_KEY=pk_test_payments_integration_0001'); return str_contains($reason, 'same Paystack mode'); })());

/* ---- Bank transfer reservation ---------------------------------------------------------- */
$qtyStart = pay_qty($db);
$pickupBuyer = $buyer; $pickupBuyer['fulfillment'] = 'stockist:STK-1';
$reserved = bank_transfer_reserve(pay_totals(2, 37500, 7500), $pickupBuyer, $ng, 'NGN');
$btRef = (string)($reserved['ref'] ?? '');
$btOrder = pay_order($db, $btRef);
pay_check('bank transfer reserves the order', !empty($reserved['ok']) && ($btOrder['status'] ?? '') === 'reserved' && $btOrder['payment_status'] === 'unpaid' && $btOrder['currency'] === 'NGN' && (float)$btOrder['total'] === 82500.0);
pay_check('reservation holds the stock', pay_qty($db) === $qtyStart - 2);
pay_check('reservation has a unique readable payment reference', (bool)preg_match('/^UPW[A-HJ-NP-Z2-9]{8}$/', (string)($reserved['payment_reference'] ?? '')) && $btOrder['payment_reference'] === $reserved['payment_reference']);
pay_check('checkout delivery fields are stored on the order', $btOrder['ship_country'] === 'NG' && $btOrder['ship_state'] === 'Lagos' && $btOrder['fulfillment_location'] === 'stockist:STK-1');
pay_check('the reserved-order email carries the bank details', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='order_reserved' AND to_email='pay-buyer@example.test' AND html LIKE '%0123456780%' AND html LIKE ".pay_q($db, '%'.$reserved['payment_reference'].'%')." AND html LIKE '%payment-proof.php%'") === 1);
$info = bank_transfer_instructions($btOrder);
pay_check('instructions show the frozen account, amount and reference', $info['available'] && $info['account_number'] === '0123456780' && $info['account_name'] === 'Upward International LLC' && (float)$info['amount'] === 82500.0 && $info['payment_reference'] === $reserved['payment_reference']);
pay_check('payment reference is unique per order', (int)pay_scalar($db, 'SELECT COUNT(*) FROM m_bank_transfer_orders WHERE payment_reference='.pay_q($db, (string)$reserved['payment_reference'])) === 1);
parse_str((string)parse_url((string)$info['proof_url'], PHP_URL_QUERY), $link);
pay_check('guest proof link is signed and valid until the hold ends', isset($link['o'], $link['x'], $link['s']) && bank_transfer_proof_link_valid((string)$link['o'], (string)$link['x'], (string)$link['s']) && abs((int)$link['x'] - (time() + 72 * 3600)) < 300);
pay_check('a tampered signature is refused', !bank_transfer_proof_link_valid((string)$link['o'], (string)$link['x'], str_repeat('0', 64)));
pay_check('a link moved to another order is refused', !bank_transfer_proof_link_valid('UP-00000000', (string)$link['x'], (string)$link['s']));
pay_check('a link with a stretched expiry is refused', !bank_transfer_proof_link_valid((string)$link['o'], (string)((int)$link['x'] + 3600), (string)$link['s']));
$expiredAt = time() - 60;
pay_check('an expired link is refused even with a valid signature', !bank_transfer_proof_link_valid($btRef, (string)$expiredAt, bank_transfer_proof_signature($btRef, $expiredAt)));

$proof = ['file'=>'payments-fixture-1.pdf','sha256'=>hash('sha256', 'payments-proof-'.$btRef),'mime'=>'application/pdf','size'=>64];
[$wrongAmount] = payment_proof_record($db, $btRef, 'guest:pay-buyer@example.test', 'bank_transfer', 'NIBSS-REF-000111', '80000.00', 'Ada Buyer', $proof);
pay_check('proof with a different amount is refused', !$wrongAmount);
[$recorded, $submissionRef] = payment_proof_record($db, $btRef, 'guest:pay-buyer@example.test', 'bank_transfer', 'NIBSS-REF-000111', '82500.00', 'Ada Buyer', $proof);
pay_check('guest proof is recorded and the reservation shows it', $recorded && pay_scalar($db, 'SELECT status FROM m_bank_transfer_orders WHERE order_ref='.pay_q($db, $btRef)) === 'proof_submitted');
$submissionId = (int)pay_scalar($db, 'SELECT id FROM m_manual_payment_submissions WHERE submission_ref='.pay_q($db, (string)$submissionRef));
[$verified] = payment_proof_verify($db, $submissionId, 'test-pay-verifier', 'bank_portal', 'BANK-PORTAL-7781', 'Seen in the statement');
pay_check('first operator verifies against the bank', $verified);
$selfApply = bank_transfer_apply_verified_payment($db, $submissionId, 'test-pay-verifier');
pay_check('the verifier cannot apply the same payment', empty($selfApply['ok']) && pay_order($db, $btRef)['status'] === 'reserved');
$qtyBeforeApply = pay_qty($db);
$applied = bank_transfer_apply_verified_payment($db, $submissionId, 'test-pay-applier');
$btPaid = pay_order($db, $btRef);
pay_check('a second operator applies the payment', !empty($applied['ok']) && $btPaid['status'] === 'paid' && $btPaid['payment_status'] === 'captured' && $btPaid['payment_provider'] === 'bank_transfer');
pay_check('applying consumes the held stock without taking it twice', pay_qty($db) === $qtyBeforeApply && (int)$btPaid['stock_applied'] === 1 && (int)pay_scalar($db, "SELECT COUNT(*) FROM m_inventory_reservations r JOIN m_payment_intents i ON i.id=r.payment_intent_id WHERE i.order_ref=".pay_q($db, $btRef)." AND r.status='consumed'") === 1);
pay_check('bank-transfer payment records compensation once', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_compensation_events WHERE order_ref=".pay_q($db, $btRef)." AND event_type='product_sale'") === 1);
pay_check('bank-transfer payment is audited', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_order_state_events WHERE order_ref=".pay_q($db, $btRef)." AND to_status='paid' AND actor_id='test-pay-applier'") === 1 && pay_scalar($db, 'SELECT status FROM m_bank_transfer_orders WHERE order_ref='.pay_q($db, $btRef)) === 'paid');
pay_check('bank-transfer totals reconcile', abs((float)$btPaid['amount_captured'] - (float)$btPaid['amount_expected']) < 0.005 && (float)$btPaid['amount_captured'] === 82500.0);
$replay = bank_transfer_apply_verified_payment($db, $submissionId, 'test-pay-third');
pay_check('applying the same payment again changes nothing', empty($replay['ok']) && pay_qty($db) === $qtyBeforeApply);

/* ---- Bank transfer expiry --------------------------------------------------------------- */
$qtyBeforeExpiry = pay_qty($db);
$toExpire = bank_transfer_reserve(pay_totals(1, 37500, 7500), $buyer, $ng, 'NGN');
$withProof = bank_transfer_reserve(pay_totals(1, 37500, 7500), $buyer, $ng, 'NGN');
payment_proof_record($db, (string)$withProof['ref'], 'guest:pay-buyer@example.test', 'bank_transfer', 'NIBSS-REF-000222', '45000.00', 'Ada Buyer', ['file'=>'payments-fixture-2.pdf','sha256'=>hash('sha256', 'payments-proof-'.$withProof['ref']),'mime'=>'application/pdf','size'=>64]);
pay_exec($db, 'UPDATE m_bank_transfer_orders SET hold_expires_at=DATE_SUB(NOW(),INTERVAL 1 HOUR) WHERE order_ref IN ('.pay_q($db, (string)$toExpire['ref']).','.pay_q($db, (string)$withProof['ref']).')');
$job = require __DIR__.'/../m/cron.d/15-bank-transfer-expiry.php';
$log = [];
$job($log);
pay_check('the scheduled job releases expired reservations', is_callable($job) && str_contains(implode("\n", $log), 'Bank-transfer reservations released'));
pay_check('an expired reservation cancels the order', pay_order($db, (string)$toExpire['ref'])['status'] === 'cancelled' && pay_scalar($db, 'SELECT status FROM m_bank_transfer_orders WHERE order_ref='.pay_q($db, (string)$toExpire['ref'])) === 'expired');
pay_check('a reservation with proof under review is not released', pay_order($db, (string)$withProof['ref'])['status'] === 'reserved');
pay_check('released stock goes back exactly once', pay_qty($db) === $qtyBeforeExpiry - 1);
bank_transfer_release_expired($db);
pay_check('running the release again changes nothing', pay_qty($db) === $qtyBeforeExpiry - 1);
pay_check('the customer is told the reservation was released', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE dedupe_key=".pay_q($db, 'bt-expired:'.$toExpire['ref'])) === 1);
[$extended] = bank_transfer_extend_hold($db, (string)$withProof['ref'], 24, 'test-pay-support');
pay_check('support can extend an open reservation', $extended && (int)pay_scalar($db, 'SELECT hold_expires_at>NOW() FROM m_bank_transfer_orders WHERE order_ref='.pay_q($db, (string)$withProof['ref'])) === 1);

/* ---- Paystack: initialise, webhook over HTTP, verify, replay ----------------------------- */
$qtyBeforePaystack = pay_qty($db);
$started = paystack_checkout_start(pay_totals(1, 37500, 7500), $buyer, 'NGN');
$psRef = (string)($started['reference'] ?? '');
$initialise = $GLOBALS['paystack_log'][count($GLOBALS['paystack_log']) - 1] ?? [];
pay_check('Paystack checkout starts with the intent as reference', !empty($started['ok']) && str_starts_with((string)$started['authorization_url'], 'https://checkout.paystack.com/') && preg_match('/^PI-[A-F0-9]{24}$/', $psRef) === 1);
pay_check('initialise sends the amount in kobo with the secret key', ($initialise['payload']['amount'] ?? 0) === 4500000 && ($initialise['payload']['currency'] ?? '') === 'NGN' && !empty($initialise['auth']) && ($initialise['payload']['callback_url'] ?? '') === 'http://upward.test/m/paystack-callback.php');
pay_check('Paystack checkout holds the stock', pay_qty($db) === $qtyBeforePaystack - 1 && pay_scalar($db, 'SELECT status FROM m_payment_intents WHERE intent_ref='.pay_q($db, $psRef)) === 'awaiting_capture');

$charge = paystack_fake_transaction($psRef, 4500000, 'pay-buyer@example.test');
$body = json_encode(['event'=>'charge.success','data'=>$charge], JSON_UNESCAPED_SLASHES);
pay_check('webhook signature: HMAC-SHA512 of the body is accepted', paystack_webhook_signature_valid($body, hash_hmac('sha512', $body, 'sk_test_payments_integration_0001')));
pay_check('webhook signature: a changed body is refused', !paystack_webhook_signature_valid(str_replace('4500000', '4500001', $body), hash_hmac('sha512', $body, 'sk_test_payments_integration_0001')));
pay_check('webhook signature: another key or no signature is refused', !paystack_webhook_signature_valid($body, hash_hmac('sha512', $body, 'sk_test_other')) && !paystack_webhook_signature_valid($body, ''));

$port = random_int(18100, 18900);
$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:'.$port, '-t', dirname(__DIR__)], [0=>['pipe','r'], 1=>['file','/dev/null','a'], 2=>['file','/dev/null','a']], $pipes);
$up = false;
for ($i = 0; $i < 50 && !$up; $i++) { $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2); if ($socket) { fclose($socket); $up = true; } else usleep(100000); }
$post = static function (string $payload, string $signature) use ($port): array {
    $context = stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\nx-paystack-signature: {$signature}\r\n",'content'=>$payload,'ignore_errors'=>true,'timeout'=>20]]);
    $response = @file_get_contents('http://127.0.0.1:'.$port.'/m/paystack-webhook.php', false, $context);
    $status = 0;
    $headers = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : ($http_response_header ?? []);
    foreach ($headers as $line) if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) $status = (int)$m[1];
    return [$status, json_decode((string)$response, true) ?: []];
};
pay_check('test web server for the webhook is running', $up);
[$badStatus] = $post($body, hash_hmac('sha512', $body, 'sk_test_other'));
pay_check('webhook with an invalid signature gets 401 and changes nothing', $badStatus === 401 && pay_scalar($db, 'SELECT status FROM m_payment_intents WHERE intent_ref='.pay_q($db, $psRef)) === 'awaiting_capture');
[$goodStatus, $goodBody] = $post($body, hash_hmac('sha512', $body, 'sk_test_payments_integration_0001'));
$psOrderRef = (string)pay_scalar($db, 'SELECT order_ref FROM m_payment_intents WHERE intent_ref='.pay_q($db, $psRef));
$psOrder = pay_order($db, $psOrderRef);
pay_check('signed charge.success settles the order', $goodStatus === 200 && ($goodBody['action'] ?? '') === 'settled' && ($psOrder['status'] ?? '') === 'paid' && $psOrder['payment_provider'] === 'paystack');
pay_check('Paystack order keeps the transaction id, reference and amount', $psOrder['provider_transaction_id'] === (string)$charge['id'] && $psOrder['payment_reference'] === $psRef && (float)$psOrder['amount_captured'] === 45000.0 && $psOrder['currency'] === 'NGN');
pay_check('Paystack settlement consumes the held stock once', pay_qty($db) === $qtyBeforePaystack - 1 && (int)$psOrder['stock_applied'] === 1);
pay_check('Paystack settlement records compensation and audit', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_compensation_events WHERE order_ref=".pay_q($db, $psOrderRef)." AND event_type='product_sale'") === 1 && (int)pay_scalar($db, "SELECT COUNT(*) FROM m_order_state_events WHERE order_ref=".pay_q($db, $psOrderRef)." AND reason='verified_paystack'") === 1);
pay_check('the reusable card authorisation is kept for Smartship', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_payment_authorizations WHERE provider='paystack' AND email='pay-buyer@example.test' AND authorization_code='AUTH_payintegration01' AND reusable=1 AND last4='4081'") === 1);
[$replayStatus, $replayBody] = $post($body, hash_hmac('sha512', $body, 'sk_test_payments_integration_0001'));
pay_check('a replayed webhook is a duplicate', $replayStatus === 200 && ($replayBody['action'] ?? '') === 'duplicate' && (int)pay_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE ref='.pay_q($db, $psOrderRef)) === 1 && pay_qty($db) === $qtyBeforePaystack - 1);
$GLOBALS['paystack_verify'][$psRef] = $charge;
$verify = paystack_verify($psRef);
$verifyHash = hash('sha256', (string)json_encode($verify['data']));
$browser = payment_finalize_paystack($psRef, (array)$verify['data'], 'verify:'.$charge['id'].':'.substr($verifyHash, 0, 16), 'PAYSTACK.VERIFY.SUCCESS', $verifyHash);
pay_check('the browser return after the webhook is a no-op', !empty($browser['ok']) && !empty($browser['duplicate']) && $browser['ref'] === $psOrderRef);
$unknownBody = json_encode(['event'=>'charge.success','data'=>paystack_fake_transaction('PI-'.str_repeat('A', 24), 100000, 'stranger@example.test')], JSON_UNESCAPED_SLASHES);
[$unknownStatus, $unknownResult] = $post($unknownBody, hash_hmac('sha512', $unknownBody, 'sk_test_payments_integration_0001'));
pay_check('a charge for an unknown reference is held for review', $unknownStatus === 200 && ($unknownResult['action'] ?? '') === 'manual_review' && (int)pay_scalar($db, "SELECT COUNT(*) FROM m_payment_events WHERE provider='paystack' AND provider_order_id='PI-".str_repeat('A', 24)."' AND outcome='manual_review'") === 1);
if (is_resource($server)) { proc_terminate($server); proc_close($server); }

$mismatch = paystack_checkout_start(pay_totals(1, 37500, 7500), $buyer, 'NGN');
$short = paystack_fake_transaction((string)$mismatch['reference'], 4000000, 'pay-buyer@example.test');
$shortResult = payment_finalize_paystack((string)$mismatch['reference'], $short, 'charge.success:'.$short['id'], 'PAYSTACK.CHARGE.SUCCESS', hash('sha256', json_encode($short)));
pay_check('an underpaid Paystack charge is quarantined, not settled', empty($shortResult['ok']) && ($shortResult['code'] ?? '') === 'amount_mismatch' && pay_scalar($db, 'SELECT status FROM m_payment_intents WHERE intent_ref='.pay_q($db, (string)$mismatch['reference'])) === 'manual_review' && (int)pay_scalar($db, 'SELECT COUNT(*) FROM m_orders WHERE ref='.pay_q($db, (string)$mismatch['order_ref'])) === 0);
$failedStart = paystack_checkout_start(pay_totals(1, 37500, 7500), $buyer, 'NGN');
$qtyHeld = pay_qty($db);
paystack_checkout_failed((string)$failedStart['reference'], 'paystack_failed');
pay_check('a declined Paystack payment releases its stock', pay_qty($db) === $qtyHeld + 1 && pay_scalar($db, 'SELECT status FROM m_payment_intents WHERE intent_ref='.pay_q($db, (string)$failedStart['reference'])) === 'failed');

/* ---- Saved card (Smartship) ------------------------------------------------------------- */
/* Saved cards are used only for the signed-in account they were saved under, never by email alone. */
pay_check('a saved card is not charged for a guest matched only by email', empty(paystack_pay_with_saved_authorization(pay_totals(1, 37500, 7500), $buyer, 'NGN')['ok']));
pay_exec($db, "UPDATE m_payment_authorizations SET user_id='PAY-BUYER-ACCOUNT' WHERE email='pay-buyer@example.test'");
$saved = paystack_pay_with_saved_authorization(pay_totals(1, 37500, 7500), ['user_id' => 'PAY-BUYER-ACCOUNT'] + $buyer, 'NGN');
$chargeCall = null;
foreach ($GLOBALS['paystack_log'] as $call) if (str_ends_with((string)$call['url'], '/transaction/charge_authorization')) $chargeCall = $call;
pay_check('a saved card is charged without the customer', !empty($saved['ok']) && pay_order($db, (string)$saved['ref'])['payment_provider'] === 'paystack' && ($chargeCall['payload']['authorization_code'] ?? '') === 'AUTH_payintegration01' && ($chargeCall['payload']['amount'] ?? 0) === 4500000);
$direct = paystack_charge_authorization('AUTH_payintegration01', 'pay-buyer@example.test', '100.00', 'NGN', 'SMARTSHIP-TEST-'.bin2hex(random_bytes(4)));
pay_check('paystack_charge_authorization reports a successful charge', $direct['ok'] && $direct['status'] === 'success');

/* ---- Paystack refunds through the two-person flow ---------------------------------------- */
$GLOBALS['paystack_refund_mode'] = 'accept';
$partialId = pay_action($db, $psOrderRef, 15000, 'NGN');
$byRequester = payment_refund_execute_action($db, $partialId, 'test-pay-maker');
pay_check('the requester cannot execute their own refund', empty($byRequester['ok']) && str_contains((string)$byRequester['message'], 'requester cannot execute'));
$qtyBeforeRefund = pay_qty($db);
$partial = payment_refund_execute_action($db, $partialId, 'test-pay-executor');
$refundCall = $GLOBALS['paystack_log'][count($GLOBALS['paystack_log']) - 1];
$afterPartial = pay_order($db, $psOrderRef);
pay_check('a partial Paystack refund goes through the API', !empty($partial['ok']) && str_ends_with((string)$refundCall['url'], '/refund') && ($refundCall['payload']['amount'] ?? 0) === 1500000 && ($refundCall['payload']['transaction'] ?? '') === (string)$charge['id']);
pay_check('a partial refund updates the order without restocking', $afterPartial['payment_status'] === 'partially_refunded' && (float)$afterPartial['amount_refunded'] === 15000.0 && pay_qty($db) === $qtyBeforeRefund);
pay_check('the refund is recorded once with the provider reference', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_payment_adjustments WHERE order_ref=".pay_q($db, $psOrderRef)." AND provider='paystack'") === 1 && pay_scalar($db, "SELECT status FROM m_financial_actions WHERE id={$partialId}") === 'executed' && pay_scalar($db, "SELECT refund_channel FROM m_financial_actions WHERE id={$partialId}") === 'paystack');
/* 15,000 refunded of 37,500 product money (the 7,500 delivery charge carries no volume): 40% of the sale is reversed, 22,500 remains */
pay_check('a partial refund reverses compensation in proportion to the product money, not the delivery charge', abs((float)pay_scalar($db, 'SELECT SUM(commissionable_sales) FROM m_compensation_events WHERE order_ref='.pay_q($db, $psOrderRef)) - 22500.0) < 0.01);
$again = payment_refund_execute_action($db, $partialId, 'test-pay-executor');
pay_check('an executed refund cannot run twice', empty($again['ok']) && (float)pay_order($db, $psOrderRef)['amount_refunded'] === 15000.0);
$GLOBALS['paystack_refund_mode'] = 'reject';
$rejectedId = pay_action($db, $psOrderRef, 30000, 'NGN');
$rejected = payment_refund_execute_action($db, $rejectedId, 'test-pay-executor');
pay_check('a refund Paystack refuses can be retried later', empty($rejected['ok']) && pay_scalar($db, "SELECT status FROM m_financial_actions WHERE id={$rejectedId}") === 'approved');
$GLOBALS['paystack_refund_mode'] = 'timeout';
$unknown = payment_refund_execute_action($db, $rejectedId, 'test-pay-executor');
pay_check('a refund with no answer from Paystack goes to manual review', empty($unknown['ok']) && pay_scalar($db, "SELECT status FROM m_financial_actions WHERE id={$rejectedId}") === 'manual_review' && (float)pay_order($db, $psOrderRef)['amount_refunded'] === 15000.0);
pay_exec($db, "UPDATE m_financial_actions SET status='rejected' WHERE id={$rejectedId}");
$GLOBALS['paystack_refund_mode'] = 'accept';
$fullId = pay_action($db, $psOrderRef, 30000, 'NGN');
$full = payment_refund_execute_action($db, $fullId, 'test-pay-executor');
$afterFull = pay_order($db, $psOrderRef);
pay_check('the rest refunds the order in full and restocks', !empty($full['ok']) && $afterFull['payment_status'] === 'refunded' && $afterFull['status'] === 'refunded' && (int)$afterFull['stock_reversed'] === 1 && pay_qty($db) === $qtyBeforeRefund + 1);
pay_check('a full refund leaves no commissionable sales', abs((float)pay_scalar($db, 'SELECT SUM(commissionable_sales) FROM m_compensation_events WHERE order_ref='.pay_q($db, $psOrderRef))) < 0.01);
pay_check('refund totals reconcile with adjustments', abs((float)$afterFull['amount_refunded'] - (float)pay_scalar($db, 'SELECT SUM(amount) FROM m_payment_adjustments WHERE order_ref='.pay_q($db, $psOrderRef))) < 0.005);
$fullProviderRef = (string)pay_scalar($db, "SELECT provider_ref FROM m_financial_actions WHERE id={$fullId}");
$processed = paystack_reconcile_refund_event('refund.processed', ['id'=>$fullProviderRef,'transaction_reference'=>$psRef,'amount'=>3000000,'currency'=>'NGN','status'=>'processed'], hash('sha256', 'processed-'.$fullProviderRef));
pay_check('refund.processed for an executed refund is noted', ($processed['action'] ?? '') === 'noted');
$outside = paystack_reconcile_refund_event('refund.processed', ['transaction_reference'=>$psRef,'amount'=>123400,'currency'=>'NGN','status'=>'processed'], hash('sha256', 'outside-'.$psRef));
pay_check('a refund made outside the two-person flow is flagged', ($outside['action'] ?? '') === 'manual_review');
$failedEvent = paystack_reconcile_refund_event('refund.failed', ['id'=>$fullProviderRef,'transaction_reference'=>$psRef,'amount'=>3000000,'currency'=>'NGN','status'=>'failed'], hash('sha256', 'failed-'.$fullProviderRef));
pay_check('refund.failed puts the refund back in front of finance', ($failedEvent['action'] ?? '') === 'manual_review' && pay_scalar($db, "SELECT status FROM m_financial_actions WHERE id={$fullId}") === 'manual_review');

/* ---- Bank-transfer refund (manual) ------------------------------------------------------- */
$manualId = pay_action($db, $btRef, 37500, 'NGN');
$noReference = payment_refund_execute_action($db, $manualId, 'test-pay-executor', '');
pay_check('a bank refund needs the reference of the transfer sent', empty($noReference['ok']) && pay_scalar($db, "SELECT status FROM m_financial_actions WHERE id={$manualId}") === 'approved');
$manual = payment_refund_execute_action($db, $manualId, 'test-pay-executor', 'GTB-REFUND-55120');
$btAfter = pay_order($db, $btRef);
pay_check('a bank refund is recorded and reconciled', !empty($manual['ok']) && $btAfter['payment_status'] === 'partially_refunded' && (float)$btAfter['amount_refunded'] === 37500.0 && pay_scalar($db, "SELECT manual_refund_reference FROM m_financial_actions WHERE id={$manualId}") === 'GTB-REFUND-55120');

/* ---- Pay from earnings ------------------------------------------------------------------- */
$quote = earnings_checkout_quote($db, 'PAY-EARN-1', $ng, 45000, 'NGN');
pay_check('earnings convert at the country commission rate', $quote !== null && (float)$quote['available_local'] === 100000.0 && (float)$quote['apply_points'] === 45.0 && !empty($quote['covers_total']));
pay_check('earnings cannot pay an order in another currency', earnings_checkout_quote($db, 'PAY-EARN-1', $ng, 45000, 'USD') === null);
$quote['person_ref'] = $earnPerson;
$qtyBeforeEarnings = pay_qty($db);
$earned = earnings_pay_order_in_full(pay_totals(1, 37500, 7500), $partner, $quote, 'NGN');
$earnOrderRef = (string)($earned['ref'] ?? '');
$earnOrder = pay_order($db, $earnOrderRef);
pay_check('a partner pays an order in full from earnings', !empty($earned['ok']) && $earnOrder['status'] === 'paid' && $earnOrder['payment_provider'] === 'earnings' && (float)$earnOrder['amount_captured'] === 45000.0);
pay_check('the balance is reduced by the points spent', (float)pay_balance($db, 'PAY-EARN-1')['available'] === 55.0 && pay_qty($db) === $qtyBeforeEarnings - 1);
pay_check('earnings spend is in the ledger', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_compensation_ledger WHERE participant_id='PAY-EARN-1' AND event_type='earnings_checkout_applied' AND related_entry_ref=".pay_q($db, $earnOrderRef)." AND available_delta=-45") === 1 && pay_scalar($db, 'SELECT status FROM m_earnings_payments WHERE order_ref='.pay_q($db, $earnOrderRef)) === 'applied');
pay_check('an earnings order records compensation', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_compensation_events WHERE order_ref=".pay_q($db, $earnOrderRef)." AND event_type='product_sale'") === 1);
$earnRefundId = pay_action($db, $earnOrderRef, 45000, 'NGN');
$earnRefund = payment_refund_execute_action($db, $earnRefundId, 'test-pay-executor');
pay_check('refunding an earnings order returns the points', !empty($earnRefund['ok']) && (float)pay_balance($db, 'PAY-EARN-1')['available'] === 100.0 && pay_scalar($db, 'SELECT status FROM m_earnings_payments WHERE order_ref='.pay_q($db, $earnOrderRef)) === 'returned');
pay_check('the earnings refund restocks and reverses the order', pay_order($db, $earnOrderRef)['payment_status'] === 'refunded' && pay_qty($db) === $qtyBeforeEarnings && (int)pay_scalar($db, "SELECT COUNT(*) FROM m_compensation_ledger WHERE participant_id='PAY-EARN-1' AND event_type='earnings_checkout_returned' AND related_entry_ref=".pay_q($db, $earnOrderRef)) === 1);

$big = pay_totals(4, 37500, 0);
$partialQuote = earnings_checkout_quote($db, 'PAY-EARN-1', $ng, 150000, 'NGN');
$partialQuote['person_ref'] = $earnPerson;
pay_check('a balance smaller than the order covers part of it', (float)$partialQuote['apply_local'] === 100000.0 && (float)$partialQuote['remainder'] === 50000.0 && empty($partialQuote['covers_total']));
$mixedBank = bank_transfer_reserve($big, $partner, $ng, 'NGN', $partialQuote);
$balanceReserved = pay_balance($db, 'PAY-EARN-1');
pay_check('bank transfer of the rest reserves the earnings part', !empty($mixedBank['ok']) && (float)$mixedBank['amount'] === 50000.0 && (float)$balanceReserved['available'] === 0.0 && (float)$balanceReserved['reserved'] === 100.0);
pay_check('the email and page show only the amount still to transfer', (float)bank_transfer_instructions(['ref'=>$mixedBank['ref']])['amount'] === 50000.0 && (float)bank_transfer_instructions(['ref'=>$mixedBank['ref']])['earnings_applied'] === 100000.0);
pay_exec($db, 'UPDATE m_bank_transfer_orders SET hold_expires_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE order_ref='.pay_q($db, (string)$mixedBank['ref']));
bank_transfer_release_expired($db);
$balanceReleased = pay_balance($db, 'PAY-EARN-1');
pay_check('an expired reservation gives the reserved earnings back', (float)$balanceReleased['available'] === 100.0 && (float)$balanceReleased['reserved'] === 0.0 && pay_scalar($db, 'SELECT status FROM m_earnings_payments WHERE order_ref='.pay_q($db, (string)$mixedBank['ref'])) === 'released');

$partialQuote = earnings_checkout_quote($db, 'PAY-EARN-1', $ng, 150000, 'NGN');
$partialQuote['person_ref'] = $earnPerson;
$mixedPaystack = paystack_checkout_start($big, $partner, 'NGN', $partialQuote);
$mixedInit = $GLOBALS['paystack_log'][count($GLOBALS['paystack_log']) - 1];
pay_check('Paystack collects only the remainder', !empty($mixedPaystack['ok']) && ($mixedInit['payload']['amount'] ?? 0) === 5000000);
$mixedCharge = paystack_fake_transaction((string)$mixedPaystack['reference'], 5000000, 'pay-earn@example.test');
$mixedResult = payment_finalize_paystack((string)$mixedPaystack['reference'], $mixedCharge, 'charge.success:'.$mixedCharge['id'], 'PAYSTACK.CHARGE.SUCCESS', hash('sha256', json_encode($mixedCharge)));
$mixedOrder = pay_order($db, (string)$mixedPaystack['order_ref']);
pay_check('settling the remainder spends the reserved earnings', !empty($mixedResult['ok']) && (float)$mixedOrder['amount_captured'] === 150000.0 && (float)$mixedOrder['total'] === 150000.0 && (float)pay_balance($db, 'PAY-EARN-1')['reserved'] === 0.0 && pay_scalar($db, 'SELECT status FROM m_earnings_payments WHERE order_ref='.pay_q($db, (string)$mixedPaystack['order_ref'])) === 'applied');
$split = payment_refund_split($db, $mixedOrder, '60000.00');
pay_check('a refund takes the card part first, then earnings', $split !== null && (float)$split['provider'] === 50000.0 && (float)$split['earnings'] === 10000.0);
$mixedRefundId = pay_action($db, (string)$mixedPaystack['order_ref'], 60000, 'NGN');
$mixedRefund = payment_refund_execute_action($db, $mixedRefundId, 'test-pay-executor');
$mixedCall = $GLOBALS['paystack_log'][count($GLOBALS['paystack_log']) - 1];
pay_check('the mixed refund pays the card part through Paystack and returns the rest to earnings', !empty($mixedRefund['ok']) && ($mixedCall['payload']['amount'] ?? 0) === 5000000 && (float)pay_balance($db, 'PAY-EARN-1')['available'] === 10.0);
$restId = pay_action($db, (string)$mixedPaystack['order_ref'], 90000, 'NGN');
$calls = count($GLOBALS['paystack_log']);
$rest = payment_refund_execute_action($db, $restId, 'test-pay-executor');
pay_check('the last refund returns the remaining earnings without calling Paystack', !empty($rest['ok']) && count($GLOBALS['paystack_log']) === $calls && (float)pay_balance($db, 'PAY-EARN-1')['available'] === 100.0 && pay_order($db, (string)$mixedPaystack['order_ref'])['payment_status'] === 'refunded');
$overRefund = pay_action($db, (string)$mixedPaystack['order_ref'], 1, 'NGN');
pay_check('nothing can be refunded past the amount paid', empty(payment_refund_execute_action($db, $overRefund, 'test-pay-executor')['ok']));
setting_save($db, 'payments.earnings_checkout_enabled', false, 'test-pay-admin', 'payments integration: flag off');
pay_check('with the flag off earnings are not offered or usable', earnings_checkout_quote($db, 'PAY-EARN-1', $ng, 45000, 'NGN') === null && !in_array('earnings', array_column(payment_methods_for($ng, 45000, true), 'method'), true));

/* ---- Reconciliation over this test's orders ---------------------------------------------- */
$refs = array_filter([$btRef, $psOrderRef, $earnOrderRef, (string)$mixedPaystack['order_ref'], (string)($saved['ref'] ?? '')]);
$in = implode(',', array_map(static function ($ref) use ($db) { return pay_q($db, $ref); }, $refs));
pay_check('every paid order reconciles: captured equals expected', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_orders WHERE ref IN ({$in}) AND ABS(amount_captured-amount_expected)>0.004") === 0);
pay_check('every refund total equals its recorded adjustments', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_orders o WHERE o.ref IN ({$in}) AND ABS(o.amount_refunded-COALESCE((SELECT SUM(a.amount) FROM m_payment_adjustments a WHERE a.order_ref=o.ref),0))>0.004") === 0);
pay_check('no stock hold is left behind for settled or released orders', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_inventory_reservations r JOIN m_payment_intents i ON i.id=r.payment_intent_id WHERE r.status='held' AND i.status IN ('captured','failed') AND r.product_id=900015") === 0);

/* ---- Permissions -------------------------------------------------------------------------- */
pay_check('finance and admin can open payment settings', admin_operator_route_allowed('payment-settings.php', 'finance') && admin_operator_route_allowed('payment-settings.php', 'admin'));
pay_check('support, fulfilment, stockist, marketing and viewer cannot', !admin_operator_route_allowed('payment-settings.php', 'support') && !admin_operator_route_allowed('payment-settings.php', 'fulfilment') && !admin_operator_route_allowed('payment-settings.php', 'stockist') && !admin_operator_route_allowed('payment-settings.php', 'marketing') && !admin_operator_route_allowed('payment-settings.php', 'viewer'));
pay_check('refund and proof queues stay finance-only', admin_operator_route_allowed('financial-actions.php', 'finance') && !admin_operator_route_allowed('financial-actions.php', 'support') && !admin_operator_route_allowed('manual-payments.php', 'fulfilment') && !admin_operator_route_allowed('manual-proof.php', 'marketing'));
$menu = [];
foreach (admin_modules() as $module) foreach (($module['items'] ?? []) as $item) $menu[] = $item['href'];
pay_check('payment settings is registered in the admin menu', in_array('/m/admin/payment-settings.php', $menu, true));
pay_check('payment setting changes are audited with who and why', (int)pay_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='payments.earnings_checkout_enabled' AND changed_by='test-pay-admin' AND reason<>''") >= 1);

foreach (['payments.bank_transfer_enabled','payments.paystack_enabled','payments.earnings_checkout_enabled'] as $key) setting_save($db, $key, false, 'test-pay-admin', 'payments integration: reset');
paystack_http_set(null);

echo $failures === 0 ? "\nPAYMENTS INTEGRATION PASS\n" : "\n{$failures} PAYMENTS INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
