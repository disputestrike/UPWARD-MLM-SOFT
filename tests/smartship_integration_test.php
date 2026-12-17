<?php
declare(strict_types=1);

/* SMARTSHIP wave 2 integration test. Uses recorded Paystack HTTP responses only; never calls Paystack. */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=smartship-integration-secret-at-least-32-bytes');
putenv('SUBSCRIPTIONS_ENABLED=1');
/* the Smartship saving is the Admin > Pricing percent the fixture saves below (pricing.customer_smartship_discount_percent) */
putenv('SUBSCRIPTION_APPROVAL_REF=test-smartship-approval');
putenv('SUBSCRIPTION_PRICING_APPROVAL_REF=test-smartship-pricing');
putenv('PAYSTACK_SECRET_KEY=sk_test_smartship_integration_0001');
putenv('PAYSTACK_PUBLIC_KEY=pk_test_smartship_integration_0001');
putenv('COMMISSIONS_ENABLED=0');

require_once __DIR__.'/../m/inc/smartship.php';
require_once __DIR__.'/../m/admin/inc.php';

$failures = 0;
function ss_check(string $name, bool $condition, string $detail = ''): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}".($condition || $detail === '' ? '' : ' ['.$detail.']')."\n";
    if (!$condition) $failures++;
}
function ss_q(mysqli $db, string $value): string { return "'".$db->real_escape_string($value)."'"; }
function ss_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException($db->error); }
function ss_scalar(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException($db->error); $row = $r->fetch_row(); return $row[0] ?? null; }
function ss_order(mysqli $db, string $ref): array { return $db->query('SELECT * FROM m_orders WHERE ref='.ss_q($db, $ref))->fetch_assoc() ?: []; }
function ss_d(int $offsetDays, string $time = ''): string { $d = date('Y-m-d', strtotime('today +'.$offsetDays.' days')); return $time === '' ? $d : $d.' '.$time; }
function ss_sub(mysqli $db, int $id): array { return $db->query('SELECT * FROM m_subscriptions WHERE id='.(int)$id)->fetch_assoc() ?: []; }

$GLOBALS['ss_paystack_mode'] = 'success';
$GLOBALS['ss_paystack_log'] = [];
$GLOBALS['ss_next_tx'] = 8100000;
paystack_http_set(static function (string $method, string $url, array $headers, ?string $body): array {
    $payload = $body === null ? [] : (json_decode($body, true) ?: []);
    $GLOBALS['ss_paystack_log'][] = ['url'=>$url, 'payload'=>$payload];
    $path = (string)parse_url($url, PHP_URL_PATH);
    /* Paystack's verify, when a test sets an answer: 'unreachable', or a transaction status ('ongoing', 'abandoned') */
    if (str_starts_with($path, '/transaction/verify/') && (string)($GLOBALS['ss_verify'] ?? '') !== '') {
        if ($GLOBALS['ss_verify'] === 'unreachable') return ['status'=>0, 'body'=>''];
        return ['status'=>200, 'body'=>json_encode(['status'=>true, 'message'=>'Verification successful', 'data'=>['status'=>(string)$GLOBALS['ss_verify'], 'reference'=>rawurldecode(substr($path, strlen('/transaction/verify/')))]])];
    }
    if ($path !== '/transaction/charge_authorization') return ['status'=>404, 'body'=>json_encode(['status'=>false, 'message'=>'Not found'])];
    if ($GLOBALS['ss_paystack_mode'] === 'timeout') return ['status'=>504, 'body'=>''];
    if ($GLOBALS['ss_paystack_mode'] === 'fail') {
        return ['status'=>400, 'body'=>json_encode(['status'=>false, 'message'=>'Declined', 'data'=>['status'=>'failed']])];
    }
    $GLOBALS['ss_next_tx']++;
    return ['status'=>200, 'body'=>json_encode(['status'=>true, 'message'=>'Charge attempted', 'data'=>[
        'id'=>$GLOBALS['ss_next_tx'],
        'domain'=>'test',
        'status'=>'success',
        'reference'=>(string)$payload['reference'],
        'amount'=>(int)$payload['amount'],
        'currency'=>(string)$payload['currency'],
        'paid_at'=>gmdate('Y-m-d\TH:i:s.000\Z'),
        'channel'=>'card',
        'gateway_response'=>'Successful',
        'customer'=>['email'=>(string)$payload['email']],
        'authorization'=>['authorization_code'=>'AUTH_smartship01','last4'=>'4081','exp_month'=>'12','exp_year'=>'2030','channel'=>'card','card_type'=>'visa','bank'=>'TEST BANK','reusable'=>true,'signature'=>'SIG_smartship01'],
    ]])];
});

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
/* These totals are list prices without delivery zones; zones are tested in switches_shipping_integration_test.php. Every
   zone is put back as it was when the test ends, so a test run after this one still has delivery prices (and checkout). */
$zonesBefore = []; $__z = @$db->query('SELECT id,active FROM m_shipping_zones'); while ($__z && ($__row = $__z->fetch_assoc())) $zonesBefore[(int)$__row['id']] = (int)$__row['active'];
@$db->query("UPDATE m_shipping_zones SET active=0");

/* The Smartship of a retail country (30 days, any weekday, tries on day 0, 2 and 4) is what this test walks through, in naira
   for Paystack: Nigeria's program is off while it runs and put back at the end. With the program on, the Reward Plan's
   28-day Smartship holds: plan_smartship_integration_test.php. */
$programBefore = (int)ss_scalar($db, "SELECT brand_partner_program FROM m_countries WHERE country_code='NG'");
$program = static function (int $on) use ($db): void { ss_exec($db, "UPDATE m_countries SET brand_partner_program={$on} WHERE country_code='NG'"); countries_all(false, true); };
ss_exec($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id INT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',price DECIMAL(14,2) NOT NULL DEFAULT 0,dp DECIMAL(14,2) NOT NULL DEFAULT 0,points DECIMAL(14,4) NOT NULL DEFAULT 0,bv DECIMAL(14,4) NOT NULL DEFAULT 0,qty INT NOT NULL DEFAULT 0,status VARCHAR(8) NOT NULL DEFAULT '1',sku VARCHAR(80) NOT NULL DEFAULT '',category VARCHAR(80) NOT NULL DEFAULT '',description TEXT NOT NULL,image VARCHAR(255) NOT NULL DEFAULT '',is_pack TINYINT(1) NOT NULL DEFAULT 0,pack_pv DECIMAL(14,4) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
ss_exec($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,status,sku,category,description,image,is_pack,pack_pv) VALUES
  (925001,'Smartship Bottle',30,25,25,25,200,'1','SS-925001','test','Smartship fixture','',0,0),
  (925002,'Smartship Second',40,30,30,30,200,'1','SS-925002','test','Smartship fixture two','',0,0)
  ON DUPLICATE KEY UPDATE price=VALUES(price),dp=VALUES(dp),bv=VALUES(bv),qty=200,status='1',is_pack=0");
ss_exec($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,shipping_flat_local=3000,free_shipping_threshold_local=0,vat_rate=7.5,enabled=1 WHERE country_code='NG'");
$program(0);
foreach ([
    'pricing.customer_smartship_discount_percent'=>10,
    'pricing.smartship_discount_percent'=>10,
    'payments.paystack_enabled'=>true,
    'payments.paystack_currencies'=>['NGN'],
    'payments.bank_transfer_enabled'=>true,
    'smartship.interval_days'=>30,
    'smartship.notice_days'=>3,
    'smartship.retry_days'=>'0,2,4',
] as $key => $value) setting_save($db, $key, $value, 'test-smartship-admin', 'smartship integration fixture');
ss_exec($db, "DELETE FROM m_bank_accounts WHERE country_code='NG' AND currency='NGN' AND created_by='test-smartship'");
ss_exec($db, "INSERT INTO m_bank_accounts (country_code,currency,bank_name,account_name,account_number,bank_code,instructions,status,sort_order,created_by,approved_by,approved_at) VALUES ('NG','NGN','Smartship Bank','Upward International LLC','0123456789','058','Use the payment reference.','active',1,'test-smartship','test-smartship-checker',NOW())");
ss_exec($db, "DELETE FROM m_payment_authorizations WHERE email LIKE 'smartship-%@example.test'");
ss_exec($db, "DELETE FROM m_email_queue WHERE to_email LIKE 'smartship-%@example.test'");
foreach (['buyer','fail','bank','notice','owner','other','partner','strict','interval','expire','abandon'] as $name) {
    ss_exec($db, "INSERT INTO m_payment_authorizations (provider,email,user_id,authorization_code,signature,last4,exp_month,exp_year,currency,reusable,status,last_used_at) VALUES ('paystack','smartship-{$name}@example.test','SS-".strtoupper($name)."','AUTH_smartship01','SIG_{$name}','4081','12','2030','NGN',1,'active',NOW())");
}

$customer = ['owner_kind'=>'customer','user_id'=>'SS-BUYER','email'=>'smartship-buyer@example.test','name'=>'Smartship Buyer'];
$created = smartship_create($db, $customer, [['product_id'=>925001,'qty'=>2]], 'paystack', ss_d(0), ['name'=>'Smartship Buyer','phone'=>'08030000000','address'=>'1 Marina','country_code'=>'NG']);
$sid = (int)($created['id'] ?? 0);
$priceAfterCreate = (float)(ss_sub($db, $sid)['price'] ?? 0);
ss_check('create writes a customer Smartship with line items', !empty($created['ok']) && $sid > 0 && (int)ss_scalar($db, "SELECT COUNT(*) FROM m_subscription_items WHERE subscription_id={$sid}") === 1);

$due = smartship_due($db, ss_d(0, '09:00:00'));
ss_check('due selection returns active subscriptions at or before now', in_array($sid, array_map(static fn($s) => (int)$s['id'], $due), true));

$totals = smartship_build_totals($db, ss_sub($db, $sid));
/* the customer Smartship saving applies in the United States only (pricing.customer_smartship_countries unsaved = ['US']),
   so a Nigerian customer's Smartship renews at the Nigerian retail price: 2 x NGN 45,000 */
ss_check('customer pricing uses NGN at the frozen country rate, at retail in Nigeria (no customer Smartship saving there)', $totals['currency'] === 'NGN' && $totals['price_channel'] === 'customer_smartship' && (float)$totals['items'][0]['price'] === 45000.0 && (float)$totals['shipping'] === 3000.0 && (float)$totals['tax'] === 6750.0, json_encode([$totals['items'][0]['price'] ?? null, $totals['tax'] ?? null]));

$buyerSubsBefore = (int)ss_scalar($db, "SELECT COUNT(*) FROM m_subscriptions WHERE user_id='SS-BUYER'");
$run = smartship_run_one($db, $sid, ss_d(0, '09:00:00'));
$paid = ss_order($db, (string)($run['order_ref'] ?? ''));
$after = ss_sub($db, $sid);
$charge = end($GLOBALS['ss_paystack_log']);
ss_check('successful Paystack renewal creates a paid order', !empty($run['ok']) && $paid && $paid['payment_provider'] === 'paystack' && $paid['payment_status'] === 'captured' && (float)$paid['amount_captured'] === 99750.0);
ss_check('successful renewal advances by the interval and resets failures', (int)$after['failure_count'] === 0 && substr((string)$after['next_run_at'], 0, 10) === ss_d(30));
ss_check('Paystack saved authorization was charged for the renewal total', ($charge['payload']['authorization_code'] ?? '') === 'AUTH_smartship01' && ($charge['payload']['amount'] ?? 0) === 9975000);
/* (a) the renewal settles through the real path (intent, order, after-settle) and is a delivery of this Smartship */
$buyerStarted = (int)ss_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_smartship_started' AND to_email='smartship-buyer@example.test'");
ss_check('a renewal starts no second Smartship: the buyer still has one, the renewal order is marked smartship, one started email', (int)ss_scalar($db, "SELECT COUNT(*) FROM m_subscriptions WHERE user_id='SS-BUYER'") === $buyerSubsBefore && $buyerSubsBefore === 1 && ($paid['source'] ?? '') === 'smartship' && $buyerStarted === 1, 'subs '.$buyerSubsBefore.' / source '.($paid['source'] ?? '').' / started '.$buyerStarted);
/* (f) the Smartship keeps what one delivery costs, delivery and tax included */
ss_check('the stored price is one delivery\'s total, after the Smartship is created and after a renewal', abs($priceAfterCreate - (float)$totals['total']) < 0.005 && abs((float)$after['price'] - (float)$totals['total']) < 0.005, $priceAfterCreate.' / '.$after['price'].' / '.$totals['total']);

$partner = ['owner_kind'=>'partner','person_ref'=>'UPP-SMARTSHIP-1','member_id'=>'SS-PARTNER','email'=>'smartship-owner@example.test','name'=>'Brand Partner Owner','user_id'=>'SS-PARTNER'];
$memberCreated = smartship_create($db, $partner, [['product_id'=>925001,'qty'=>1]], 'paystack', ss_d(0), ['name'=>'Brand Partner Owner','country_code'=>'NG']);
$program(1); $memberTotals = smartship_build_totals($db, ss_sub($db, (int)$memberCreated['id'])); $program(0);
ss_check('Brand Partner Smartship uses the member_smartship channel, at the $30 lowest bottle price of a program country (45,000 naira; m/inc/plan_shop.php)', $memberTotals['price_channel'] === 'member_smartship' && (float)$memberTotals['items'][0]['price'] === 45000.0);

$GLOBALS['ss_paystack_mode'] = 'fail';
$failed = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-FAIL','email'=>'smartship-fail@example.test','name'=>'Failure Buyer'], [['product_id'=>925001,'qty'=>1]], 'paystack', ss_d(0), ['name'=>'Failure Buyer','country_code'=>'NG']);
$failId = (int)$failed['id'];
$f1 = smartship_run_one($db, $failId, ss_d(0, '08:00:00'));
$fSub1 = ss_sub($db, $failId);
$f2 = smartship_run_one($db, $failId, ss_d(2, '08:00:00'));
$fSub2 = ss_sub($db, $failId);
$f3 = smartship_run_one($db, $failId, ss_d(4, '08:00:00'));
$fSub3 = ss_sub($db, $failId);
ss_check('failed charge retries on day 0 then plus 2 then plus 4', empty($f1['ok']) && substr((string)$fSub1['next_run_at'], 0, 10) === ss_d(2) && empty($f2['ok']) && substr((string)$fSub2['next_run_at'], 0, 10) === ss_d(4));
ss_check('failed charge pauses after the last retry and queues email', empty($f3['ok']) && smartship_clean_status((string)$fSub3['status']) === 'paused' && (int)ss_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='account_smartship_paused' AND to_email='smartship-fail@example.test'") >= 1);
$GLOBALS['ss_paystack_mode'] = 'success';

$bankCreated = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-BANK','email'=>'smartship-bank@example.test','name'=>'Bank Buyer'], [['product_id'=>925001,'qty'=>1]], 'bank_transfer', ss_d(0), ['name'=>'Bank Buyer','country_code'=>'NG']);
$bankRun = smartship_run_one($db, (int)$bankCreated['id'], ss_d(0, '08:00:00'));
$bankOrder = ss_order($db, (string)$bankRun['order_ref']);
ss_check('bank-transfer renewal creates a reserved order', !empty($bankRun['ok']) && $bankOrder['status'] === 'reserved' && $bankOrder['payment_status'] === 'unpaid' && $bankOrder['payment_reference'] !== '');
ss_check('bank-transfer renewal sends instructions email', (int)ss_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='order_reserved' AND to_email='smartship-bank@example.test' AND html LIKE '%0123456789%'") >= 1);
/* (b) the bank-transfer renewal is paid later: settling it starts nothing new */
$bankRef = (string)($bankRun['order_ref'] ?? '');
$bankSubsBefore = (int)ss_scalar($db, "SELECT COUNT(*) FROM m_subscriptions WHERE user_id='SS-BANK'");
$bankHeld = (int)ss_scalar($db, 'SELECT COUNT(*) FROM m_bank_transfer_orders WHERE order_ref='.ss_q($db, $bankRef));
$bankIntent = $db->query('SELECT cart_snapshot,customer_snapshot FROM m_payment_intents WHERE order_ref='.ss_q($db, $bankRef).' ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: [];
$bankCart = json_decode((string)($bankIntent['cart_snapshot'] ?? ''), true) ?: [];
$bankCustomer = json_decode((string)($bankIntent['customer_snapshot'] ?? ''), true) ?: [];
ss_exec($db, "UPDATE m_orders SET status='paid',payment_status='captured',amount_captured=total WHERE ref=".ss_q($db, $bankRef));
payment_after_settle(payment_order_input_from_snapshot($bankRef, $bankCart, $bankCustomer, [], 'bank_transfer', (float)$bankOrder['total'], 'paid'), ss_order($db, $bankRef), $bankCart, true);
ss_check('a bank-transfer renewal is marked smartship, keeps its transfer row, and once paid still leaves one Smartship', ($bankOrder['source'] ?? '') === 'smartship' && $bankHeld === 1 && !empty($bankCart['smartship_renewal_of']) && $bankSubsBefore === 1 && (int)ss_scalar($db, "SELECT COUNT(*) FROM m_subscriptions WHERE user_id='SS-BANK'") === 1, 'source '.($bankOrder['source'] ?? '').' / held '.$bankHeld.' / subs '.$bankSubsBefore);

$dupe = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-NOTICE','email'=>'smartship-notice@example.test','name'=>'Notice Buyer'], [['product_id'=>925001,'qty'=>1]], 'paystack', ss_d(9), ['name'=>'Notice Buyer','country_code'=>'NG']);
$dupeId = (int)$dupe['id'];
ss_exec($db, "INSERT IGNORE INTO m_smartship_runs (subscription_id,run_date,run_key,attempt_no,outcome) VALUES ({$dupeId},'".ss_d(9)."','{$dupeId}:".ss_d(9)."',1,'started')");
$dupeRun = smartship_run_one($db, $dupeId, ss_d(9, '08:00:00'));
ss_check('run key prevents a double run', !empty($dupeRun['ok']) && ($dupeRun['code'] ?? '') === 'duplicate_run');

/* the reminder goes out seven days ahead (smartship_notice_days(): never fewer than 7, whatever is stored) */
ss_exec($db, "UPDATE m_subscriptions SET next_run_at='".ss_d(16, '00:00:00')."',next_ship='".ss_d(16)."',status='active' WHERE id={$dupeId}");
$notices1 = smartship_send_notices($db, ss_d(9, '08:00:00'));
$notices2 = smartship_send_notices($db, ss_d(9, '09:00:00'));
ss_check('notices are sent once per scheduled date', $notices1 === 1 && $notices2 === 0 && (int)ss_scalar($db, "SELECT COUNT(*) FROM m_smartship_notices WHERE subscription_id={$dupeId} AND scheduled_date='".ss_d(16)."'") === 1);

$owner = ['owner_kind'=>'customer','user_id'=>'SS-NOTICE','email'=>'smartship-notice@example.test'];
$other = ['owner_kind'=>'customer','user_id'=>'SS-OTHER','email'=>'smartship-other@example.test'];
$skip = smartship_skip_next($db, $dupeId, $owner);
$change = smartship_change_items($db, $dupeId, $owner, [['product_id'=>925002,'qty'=>2]]);
$date = smartship_change_date($db, $dupeId, $owner, ss_d(42));
$pause = smartship_pause($db, $dupeId, $owner, 'Taking a break');
$resume = smartship_resume($db, $dupeId, $owner);
$cancel = smartship_cancel($db, $dupeId, $owner, 'No longer needed');
$refusal = smartship_pause($db, $dupeId, $other, 'Should fail');
ss_check('skip/change/pause/resume/cancel work for the owner', $skip['ok'] && $change['ok'] && $date['ok'] && $pause['ok'] && $resume['ok'] && $cancel['ok']);
ss_check('ownership refusal blocks another customer', empty($refusal['ok']));

ss_exec($db, "UPDATE m_subscriptions SET status='active',next_run_at='".ss_d(0, '00:00:00')."',next_ship='".ss_d(0)."',failure_count=0 WHERE id={$dupeId}");
$adminRetry = smartship_run_one($db, $dupeId, ss_d(0, '10:00:00'));
smartship_audit($db, $dupeId, 'admin_retry_requested', 'admin', 'test-smartship-finance', 'Manual retry from admin test');
ss_check('admin retry path can run a due subscription and is audited', !empty($adminRetry['ok']) && (int)ss_scalar($db, "SELECT COUNT(*) FROM m_smartship_audit WHERE subscription_id={$dupeId} AND action='admin_retry_requested'") >= 1);

ss_check('support and viewer may open Smartship admin read-only route', admin_operator_route_allowed('subscriptions.php', 'support') && admin_operator_route_allowed('subscriptions.php', 'viewer'));
ss_check('finance may act on Smartship admin route', admin_operator_route_allowed('subscriptions.php', 'finance'));

/* ---------- a charge with an unknown result is never charged twice ---------- */
$GLOBALS['ss_paystack_mode'] = 'timeout';
$unknown = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-OTHER','email'=>'smartship-other@example.test','name'=>'Unknown Result'], [['product_id'=>925001,'qty'=>1]], 'paystack', ss_d(0), ['name'=>'Unknown Result','country_code'=>'NG']);
$unknownId = (int)($unknown['id'] ?? 0);
$chargesBefore = count(array_filter($GLOBALS['ss_paystack_log'], static fn($c) => str_ends_with((string)$c['url'], '/transaction/charge_authorization')));
$u1 = smartship_run_one($db, $unknownId, ss_d(0, '08:00:00'));
$uSub = ss_sub($db, $unknownId);
ss_check('a timed-out charge waits for confirmation instead of retrying', !empty($u1['ok']) && ($u1['code'] ?? '') === 'pending_confirmation' && (int)$uSub['failure_count'] === 0 && substr((string)$uSub['next_run_at'], 0, 10) === ss_d(1));
$pendingOrder = (string)($u1['order_ref'] ?? '');
$intentRef = (string)ss_scalar($db, 'SELECT intent_ref FROM m_payment_intents WHERE order_ref='.ss_q($db, $pendingOrder));
$expected = (float)ss_scalar($db, 'SELECT expected_amount FROM m_payment_intents WHERE order_ref='.ss_q($db, $pendingOrder));
ss_check('the checkout of the unknown charge stays open for the webhook', $intentRef !== '' && !in_array((string)ss_scalar($db, 'SELECT status FROM m_payment_intents WHERE order_ref='.ss_q($db, $pendingOrder)), ['failed','captured'], true));
/* the webhook later reports the charge succeeded */
$GLOBALS['ss_next_tx']++;
$late = ['id'=>$GLOBALS['ss_next_tx'],'domain'=>'test','status'=>'success','reference'=>$intentRef,'amount'=>(int)round($expected * 100),'currency'=>'NGN',
    'paid_at'=>gmdate('Y-m-d\TH:i:s.000\Z'),'channel'=>'card','gateway_response'=>'Successful','customer'=>['email'=>'smartship-other@example.test'],
    'authorization'=>['authorization_code'=>'AUTH_smartship01','last4'=>'4081','exp_month'=>'12','exp_year'=>'2030','channel'=>'card','card_type'=>'visa','bank'=>'TEST BANK','reusable'=>true,'signature'=>'SIG_smartship01']];
$settledLate = payment_finalize_paystack($intentRef, $late, 'charge.success:'.$late['id'], 'PAYSTACK.CHARGE.SUCCESS', hash('sha256', json_encode($late)));
$GLOBALS['ss_paystack_mode'] = 'success';
$u2 = smartship_run_one($db, $unknownId, ss_d(1, '08:00:00'));
$chargesAfter = count(array_filter($GLOBALS['ss_paystack_log'], static fn($c) => str_ends_with((string)$c['url'], '/transaction/charge_authorization')));
ss_check('once the webhook confirms it, the renewal counts without a second charge', !empty($settledLate['ok']) && ($u2['code'] ?? '') === 'renewed' && ($u2['order_ref'] ?? '') === $pendingOrder && $chargesAfter === $chargesBefore + 1);
ss_check('the schedule advances from the original renewal date', substr((string)ss_sub($db, $unknownId)['next_run_at'], 0, 10) === ss_d(30));

/* ---------- an unknown charge that expires while Paystack never says it was unpaid is not charged again ---------- */
/* payment_release_expired_intents() fails a Paystack attempt a day past its expiry when Paystack still says it is in
   progress, or cannot be reached (failed, intent_expired_unconfirmed). It may have been charged: the next run must not
   charge the saved card again, and a late charge.success must not settle a second order. */
$chargeCount = static fn(): int => count(array_filter($GLOBALS['ss_paystack_log'], static fn($c) => str_ends_with((string)$c['url'], '/transaction/charge_authorization')));
$expireRenewal = static function (string $orderRef) use ($db): array {
    ss_exec($db, 'UPDATE m_payment_intents SET expires_at=NOW()-INTERVAL 25 HOUR WHERE order_ref='.ss_q($db, $orderRef));
    for ($i = 0; $i < 5 && (string)ss_scalar($db, 'SELECT status FROM m_payment_intents WHERE order_ref='.ss_q($db, $orderRef)) === 'awaiting_capture'; $i++) payment_release_expired_intents(200);
    return $db->query('SELECT * FROM m_payment_intents WHERE order_ref='.ss_q($db, $orderRef))->fetch_assoc() ?: [];
};
$GLOBALS['ss_paystack_mode'] = 'timeout';
$exp = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-EXPIRE','email'=>'smartship-expire@example.test','name'=>'Expired Unknown'], [['product_id'=>925001,'qty'=>1]], 'paystack', ss_d(0), ['name'=>'Expired Unknown','country_code'=>'NG']);
$expId = (int)($exp['id'] ?? 0);
$e1 = smartship_run_one($db, $expId, ss_d(0, '08:00:00'));
$eRef = (string)($e1['order_ref'] ?? '');
$GLOBALS['ss_verify'] = 'ongoing';
$eIntent = $expireRenewal($eRef);
$GLOBALS['ss_verify'] = '';
$GLOBALS['ss_paystack_mode'] = 'success';
$chargesBeforeE = $chargeCount();
$e2 = smartship_run_one($db, $expId, ss_d(1, '08:00:00'));
$eFlagged = $db->query('SELECT status,failure_code FROM m_payment_intents WHERE order_ref='.ss_q($db, $eRef))->fetch_assoc() ?: [];
ss_check('a Paystack renewal that expired with Paystack still saying "ongoing" is failed as unconfirmed, and the next run charges nothing',
    ($e1['code'] ?? '') === 'pending_confirmation' && $eRef !== '' && ($eIntent['status'] ?? '') === 'failed' && ($eIntent['failure_code'] ?? '') === 'intent_expired_unconfirmed'
    && ($e2['code'] ?? '') === 'pending_confirmation' && ($e2['order_ref'] ?? '') === $eRef && $chargeCount() === $chargesBeforeE, json_encode([$e1, $eIntent['failure_code'] ?? null, $e2]));
ss_check('it waits for a person: the payment moves to Payments to review (renewal_result_unknown) and Admin > Smartship flags it',
    !empty($e2['needs_review']) && ($eFlagged['status'] ?? '') === 'manual_review' && ($eFlagged['failure_code'] ?? '') === 'renewal_result_unknown' && smartship_needs_review_ref($db, $expId) === $eRef, json_encode($eFlagged));
$eRow = $db->query('SELECT intent_ref,expected_amount FROM m_payment_intents WHERE order_ref='.ss_q($db, $eRef))->fetch_assoc() ?: [];
$GLOBALS['ss_next_tx']++;
$eLate = ['id'=>$GLOBALS['ss_next_tx'],'domain'=>'test','status'=>'success','reference'=>(string)($eRow['intent_ref'] ?? ''),'amount'=>(int)round((float)($eRow['expected_amount'] ?? 0) * 100),'currency'=>'NGN',
    'paid_at'=>gmdate('Y-m-d\TH:i:s.000\Z'),'channel'=>'card','gateway_response'=>'Successful','customer'=>['email'=>'smartship-expire@example.test'],
    'authorization'=>['authorization_code'=>'AUTH_smartship01','last4'=>'4081','exp_month'=>'12','exp_year'=>'2030','channel'=>'card','card_type'=>'visa','bank'=>'TEST BANK','reusable'=>true,'signature'=>'SIG_expire']];
$eLateResult = payment_finalize_paystack((string)($eRow['intent_ref'] ?? ''), $eLate, 'charge.success:'.$eLate['id'], 'PAYSTACK.CHARGE.SUCCESS', hash('sha256', json_encode($eLate)));
$e3 = smartship_run_one($db, $expId, ss_d(2, '08:00:00'));
ss_check('a charge.success that arrives after that lands in manual review: no order is settled and the card is not charged again',
    empty($eLateResult['ok']) && ($eLateResult['code'] ?? '') === 'intent_already_quarantined' && (string)(ss_order($db, $eRef)['payment_status'] ?? '') !== 'captured'
    && ($e3['code'] ?? '') === 'pending_confirmation' && $chargeCount() === $chargesBeforeE, json_encode([$eLateResult, $e3]));
ss_exec($db, "UPDATE m_payment_intents SET status='review_closed',failure_code='renewal_result_unknown|closed' WHERE order_ref=".ss_q($db, $eRef)." AND status='manual_review'");   /* a person closes it in Payments to review */
$e4 = smartship_run_one($db, $expId, ss_d(3, '08:00:00'));
ss_check('once a person closes it, the next run charges the saved card once', ($e4['code'] ?? '') === 'renewed' && ($e4['order_ref'] ?? '') !== $eRef && $chargeCount() === $chargesBeforeE + 1 && smartship_needs_review_ref($db, $expId) === '', json_encode($e4));
/* a definite answer that it was never paid (abandoned) is a failure as before: the next run charges again */
$GLOBALS['ss_paystack_mode'] = 'timeout';
$ab = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-ABANDON','email'=>'smartship-abandon@example.test','name'=>'Abandoned Unknown'], [['product_id'=>925001,'qty'=>1]], 'paystack', ss_d(0), ['name'=>'Abandoned Unknown','country_code'=>'NG']);
$abId = (int)($ab['id'] ?? 0);
$a1 = smartship_run_one($db, $abId, ss_d(0, '08:00:00'));
$GLOBALS['ss_verify'] = 'abandoned';
$aIntent = $expireRenewal((string)($a1['order_ref'] ?? ''));
$GLOBALS['ss_verify'] = '';
$GLOBALS['ss_paystack_mode'] = 'success';
$chargesBeforeA = $chargeCount();
$a2 = smartship_run_one($db, $abId, ss_d(1, '08:00:00'));
ss_check('a renewal Paystack says was abandoned expires as intent_expired and the next run charges the card again', ($a1['code'] ?? '') === 'pending_confirmation'
    && ($aIntent['status'] ?? '') === 'failed' && ($aIntent['failure_code'] ?? '') === 'intent_expired' && ($a2['code'] ?? '') === 'renewed' && $chargeCount() === $chargesBeforeA + 1, json_encode([$a1, $aIntent['failure_code'] ?? null, $a2]));

/* ---------- packs never renew ---------- */
ss_exec($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,status,sku,category,description,image,is_pack,pack_pv) VALUES (925003,'Smartship Pack',120,100,100,100,50,'1','SS-925003','test','Pack fixture','',1,100) ON DUPLICATE KEY UPDATE is_pack=1,pack_pv=100,status='1'");
if (function_exists('catalog_publications')) {
    $packRow = $db->query('SELECT * FROM eshop_products WHERE product_id=925003')->fetch_assoc();
    $digest = catalog_product_digest($packRow);
    $stmt = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (925003,'published',120,100,100,50,?,'test',NOW()) ON DUPLICATE KEY UPDATE publication_status='published',product_sha256=VALUES(product_sha256)");
    $stmt->bind_param('s', $digest); $stmt->execute();
    catalog_publications(true);
}
ss_exec($db, "INSERT IGNORE INTO m_subscription_items (subscription_id,product_id,qty) VALUES ({$unknownId},925003,1)");
$withPack = smartship_build_totals($db, ss_sub($db, $unknownId));
ss_check('a pack on a Smartship is never renewed', !in_array(925003, array_map(static fn($i) => (int)$i['product_id'], $withPack['items']), true));
ss_exec($db, "DELETE FROM m_subscription_items WHERE subscription_id={$unknownId} AND product_id=925003");

/* ---------- a Smartship starts only from a paid checkout order ---------- */
ss_exec($db, "DELETE item FROM m_order_items item JOIN m_orders o ON o.id=item.order_id WHERE o.ref IN ('UP-SSSTART1','UP-SSSTART2')");
ss_exec($db, "DELETE FROM m_orders WHERE ref IN ('UP-SSSTART1','UP-SSSTART2')");
ss_exec($db, "DELETE FROM m_subscriptions WHERE source_order_ref IN ('UP-SSSTART1','UP-SSSTART2')");
foreach (['UP-SSSTART1' => 'captured', 'UP-SSSTART2' => 'unpaid'] as $ref => $paid) {
    ss_exec($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,payment_provider,total,currency,country_code,user_id) VALUES ('{$ref}','smartship-buyer@example.test','Smartship Buyer','".($paid === 'captured' ? 'paid' : 'reserved')."','{$paid}','paystack',40500,'NGN','NG','SS-BUYER')");
    $oid = (int)$db->insert_id;
    ss_exec($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_sub) VALUES ({$oid},925001,'Smartship Bottle',2,20250,1)");
}
$started = smartship_start_from_order($db, 'UP-SSSTART1');
$again = smartship_start_from_order($db, 'UP-SSSTART1');
$startedRow = $started ? ss_sub($db, (int)$started) : [];
ss_check('a paid checkout order with Smartship lines starts one Smartship, once', $started !== null && $again === null && (int)ss_scalar($db, "SELECT COUNT(*) FROM m_subscriptions WHERE source_order_ref='UP-SSSTART1'") === 1);
ss_check('it renews in the interval on the saved card of the buyer\'s own account', ($startedRow['payment_method'] ?? '') === 'paystack' && substr((string)($startedRow['next_run_at'] ?? ''), 0, 10) === ss_d(30) && (int)ss_scalar($db, 'SELECT SUM(qty) FROM m_subscription_items WHERE subscription_id='.(int)$started) === 2);
ss_check('an unpaid order starts nothing', smartship_start_from_order($db, 'UP-SSSTART2') === null);
ss_check('a Smartship started from an order stores one delivery\'s total as its price', $startedRow && abs((float)$startedRow['price'] - (float)smartship_build_totals($db, $startedRow)['total']) < 0.005, (string)($startedRow['price'] ?? ''));

/* ---------- (c) a renewal raises no warning (the undefined address in smartship_customer_from_subscription) ---------- */
$strict = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-STRICT','email'=>'smartship-strict@example.test','name'=>'Strict Buyer'], [['product_id'=>925001,'qty'=>1]], 'paystack', ss_d(0), ['name'=>'Strict Buyer','country_code'=>'NG']);
$strictError = '';
set_error_handler(static function (int $level, string $message, string $file = '', int $line = 0): bool {
    if (!(error_reporting() & $level)) return false;   /* an @-silenced call stays silent */
    if (!in_array($level, [E_WARNING, E_USER_WARNING], true)) return false;
    throw new ErrorException($message, 0, $level, $file, $line);
});
try { $strictRun = smartship_run_one($db, (int)($strict['id'] ?? 0), ss_d(0, '08:00:00')); }
catch (Throwable $error) { $strictRun = []; $strictError = $error->getMessage(); }
finally { restore_error_handler(); }
ss_check('a saved-card renewal under a handler that throws on every warning renews and raises nothing', $strictError === '' && ($strictRun['code'] ?? '') === 'renewed', $strictError !== '' ? $strictError : (string)($strictRun['code'] ?? '').' '.(string)($strictRun['error'] ?? ''));

/* ---------- (d) a Brand Partner pays the member Smartship price only where the program runs ---------- */
$program(1);
ss_check('a Brand Partner in the United States renews at the customer Smartship price; in Nigeria at the member price', !country_mlm('US') && smartship_channel_for(['owner_kind'=>'partner','person_ref'=>'UPP-SMARTSHIP-US','country_code'=>'US']) === 'customer_smartship'
    && smartship_channel_for(['owner_kind'=>'customer','person_ref'=>'UPP-SMARTSHIP-1','country_code'=>'NG']) === 'member_smartship');
$program(0);

/* ---------- (e) US sales tax on a renewal, the same rule as the bag ---------- */
require_once __DIR__.'/../m/inc/addresses.php';
putenv('TAX_STATE=TX'); putenv('TAX_RATE=8.25');
ss_exec($db, "DELETE FROM m_addresses WHERE email='smartship-tax@example.test'");
address_save('SS-TAX', 'smartship-tax@example.test', ['name'=>'Tax Buyer', 'line1'=>'1 Test Way', 'city'=>'Irving', 'state'=>'TX', 'zip'=>'75038', 'phone'=>'2145550199', 'is_default'=>1]);
$taxTotals = smartship_build_totals($db, ['id'=>0, 'user_id'=>'SS-TAX', 'email'=>'smartship-tax@example.test', 'owner_kind'=>'customer', 'person_ref'=>'', 'country_code'=>'US', 'product_id'=>925001, 'qty'=>2]);
ss_check('a US renewal to a Texas address carries Texas sales tax on its subtotal', $taxTotals['currency'] === 'USD' && (float)$taxTotals['subtotal'] > 0 && abs((float)$taxTotals['tax'] - round((float)$taxTotals['subtotal'] * 0.0825, 2)) < 0.005 && $taxTotals['tax_state'] === 'TX' && $taxTotals['tax_label'] === 'Sales tax'
    && abs((float)$taxTotals['total'] - round((float)$taxTotals['subtotal'] + (float)$taxTotals['shipping'] + (float)$taxTotals['tax'], 2)) < 0.005, $taxTotals['currency'].' '.$taxTotals['subtotal'].' tax '.$taxTotals['tax'].' '.$taxTotals['tax_state']);
putenv('TAX_STATE'); putenv('TAX_RATE');
ss_exec($db, "DELETE FROM m_addresses WHERE email='smartship-tax@example.test'");

/* ---------- (g) the subscriber chooses how often ---------- */
$intervalCreated = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-INTERVAL','email'=>'smartship-interval@example.test','name'=>'Interval Buyer'], [['product_id'=>925001,'qty'=>1]], 'paystack', ss_d(0), ['name'=>'Interval Buyer','country_code'=>'NG']);
$iid = (int)($intervalCreated['id'] ?? 0);
$intervalOwner = ['owner_kind'=>'customer','user_id'=>'SS-INTERVAL','email'=>'smartship-interval@example.test'];
$intervalStranger = ['owner_kind'=>'customer','user_id'=>'SS-STRANGER','email'=>'smartship-stranger@example.test'];
$every60 = smartship_change_interval($db, $iid, $intervalOwner, 60);
$every45 = smartship_change_interval($db, $iid, $intervalOwner, 45);
$strangerInterval = smartship_change_interval($db, $iid, $intervalStranger, 90);
$intervalRun = smartship_run_one($db, $iid, ss_d(0, '08:00:00'));
$intervalRow = ss_sub($db, $iid);
ss_check('every 60 days: the next renewal after this one is 60 days on', !empty($every60['ok']) && ($intervalRun['code'] ?? '') === 'renewed' && (int)$intervalRow['interval_days'] === 60 && substr((string)$intervalRow['next_run_at'], 0, 10) === ss_d(60), json_encode($intervalRun).' '.$intervalRow['next_run_at']);
ss_check('45 days is not one of the intervals offered and is refused', empty($every45['ok']) && ($every45['message'] ?? '') === 'Choose one of the delivery intervals offered.');
ss_check('another customer cannot change it', empty($strangerInterval['ok']) && ($strangerInterval['message'] ?? '') === 'Smartship not found.' && (int)$intervalRow['interval_days'] === 60);
ss_check('the change of interval is in the audit trail', (int)ss_scalar($db, "SELECT COUNT(*) FROM m_smartship_audit WHERE subscription_id={$iid} AND action='change_interval'") === 1);

/* ---------- (h) the emails: canceled once, a yearly note once, a reminder that names a new price ---------- */
$cancelCreated = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-CANCEL','email'=>'smartship-cancel@example.test','name'=>'Cancel Buyer'], [['product_id'=>925001,'qty'=>1]], 'bank_transfer', ss_d(5), ['name'=>'Cancel Buyer','country_code'=>'NG']);
$cancelOwner = ['owner_kind'=>'customer','user_id'=>'SS-CANCEL','email'=>'smartship-cancel@example.test'];
$cancel1 = smartship_cancel($db, (int)($cancelCreated['id'] ?? 0), $cancelOwner);
$cancel2 = smartship_cancel($db, (int)($cancelCreated['id'] ?? 0), $cancelOwner);
$cancelMail = $db->query("SELECT subject,html FROM m_email_queue WHERE flow='account_smartship_cancelled' AND to_email='smartship-cancel@example.test'")->fetch_all(MYSQLI_ASSOC);
ss_check('canceling queues one "canceled" email, even when it is pressed twice', !empty($cancel1['ok']) && count($cancelMail) === 1 && ($cancelMail[0]['subject'] ?? '') === 'Your Upward Smartship is canceled' && str_contains((string)($cancelMail[0]['html'] ?? ''), 'No more deliveries or charges.'), count($cancelMail).' rows');
$annualCreated = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-ANNUAL','email'=>'smartship-annual@example.test','name'=>'Annual Buyer'], [['product_id'=>925001,'qty'=>1]], 'bank_transfer', ss_d(5), ['name'=>'Annual Buyer','country_code'=>'NG']);
$annualId = (int)($annualCreated['id'] ?? 0);
ss_exec($db, "UPDATE m_subscriptions SET created_at='".date('Y-m-d 09:00:00', strtotime('today -1 year'))."' WHERE id={$annualId}");
$annual1 = smartship_send_annual_reminders($db, ss_d(0, '07:00:00'));
$annual2 = smartship_send_annual_reminders($db, ss_d(0, '08:00:00'));
$annualMail = $db->query("SELECT html FROM m_email_queue WHERE flow='account_smartship_annual' AND to_email='smartship-annual@example.test'")->fetch_all(MYSQLI_ASSOC);
ss_check('the yearly reminder goes once a year, however often the job runs', $annual1 >= 1 && $annual2 === 0 && count($annualMail) === 1 && str_contains((string)($annualMail[0]['html'] ?? ''), 'Smartship page</a>'), $annual1.'/'.$annual2.'/'.count($annualMail));
/* the anniversary is matched over the last 7 days: 29 February in a year without one, a day the job did not run, the turn
   of the year; one reminder per anniversary, also when one went out under the earlier key (the year it was sent) */
$annualSub = static function (string $tag, string $createdAt) use ($db): int {
    $made = smartship_create($db, ['owner_kind'=>'customer','user_id'=>'SS-ANNUAL-'.strtoupper($tag),'email'=>'smartship-annual-'.$tag.'@example.test','name'=>'Annual Buyer'], [['product_id'=>925001,'qty'=>1]], 'bank_transfer', ss_d(5), ['name'=>'Annual Buyer','country_code'=>'NG']);
    $id = (int)($made['id'] ?? 0);
    ss_exec($db, "UPDATE m_subscriptions SET created_at=".ss_q($db, $createdAt)." WHERE id={$id}");
    return $id;
};
$annualKeys = static fn(string $tag): array => array_column($db->query("SELECT dedupe_key FROM m_email_queue WHERE flow='account_smartship_annual' AND to_email=".ss_q($db, 'smartship-annual-'.$tag.'@example.test').' ORDER BY id')->fetch_all(MYSQLI_ASSOC), 'dedupe_key');
$leapId = $annualSub('leap', '2024-02-29 09:00:00');
smartship_send_annual_reminders($db, '2027-02-28 07:00:00');
smartship_send_annual_reminders($db, '2027-03-02 07:00:00');
ss_check('a Smartship started on 29 February gets its yearly reminder on 28 February in a year without a 29th, once', $annualKeys('leap') === ['smartship-annual:'.$leapId.':2027-02-28'], json_encode($annualKeys('leap')));
$missedDay = date('Y-m-d', strtotime('today -3 days'));
$missedId = $annualSub('missed', date('Y-m-d', strtotime($missedDay.' -1 year')).' 10:00:00');
smartship_send_annual_reminders($db, ss_d(0, '07:00:00'));
smartship_send_annual_reminders($db, ss_d(2, '07:00:00'));
ss_check('an anniversary on a day the job did not run is caught up within 7 days, and only once', $annualKeys('missed') === ['smartship-annual:'.$missedId.':'.$missedDay], json_encode($annualKeys('missed')));
$newYearId = $annualSub('newyear', '2024-12-30 09:00:00');
smartship_send_annual_reminders($db, '2025-12-30 07:00:00');
smartship_send_annual_reminders($db, '2026-01-02 07:00:00');
ss_check('across the turn of the year the anniversary is still reminded once (keyed by its date, not the year the job runs)', $annualKeys('newyear') === ['smartship-annual:'.$newYearId.':2025-12-30'], json_encode($annualKeys('newyear')));
$legacyId = $annualSub('legacy', '2025-06-10 09:00:00');
notify_send('smartship-annual-legacy@example.test', 'Annual Buyer', 'account_smartship_annual', 'Your Upward Smartship: a yearly reminder', 'Your Smartship, one year on', ['An earlier reminder.'], null, 'smartship-annual:'.$legacyId.':2026');
smartship_send_annual_reminders($db, '2026-06-12 07:00:00');
ss_check('a reminder already sent this year under the earlier key (the year) is not sent again', $annualKeys('legacy') === ['smartship-annual:'.$legacyId.':2026'], json_encode($annualKeys('legacy')));
ss_exec($db, "UPDATE m_subscriptions SET price=1 WHERE id={$annualId}");
$annualRow = ss_sub($db, $annualId);
$annualNext = (float)smartship_build_totals($db, $annualRow)['total'];
smartship_queue_notice($db, $annualRow, ss_d(7));
$noticeHtml = (string)ss_scalar($db, "SELECT html FROM m_email_queue WHERE flow='account_smartship_notice' AND to_email='smartship-annual@example.test' ORDER BY id DESC LIMIT 1");
ss_check('a reminder after a price change names the old and the new price, and links to cancel', str_contains($noticeHtml, 'Your price for this delivery changes from '.esc(money_in(1, 'NGN')).' to '.esc(money_in($annualNext, 'NGN')).'.') && str_contains($noticeHtml, '>Cancel</a>') && str_contains($noticeHtml, 'Your next Smartship order is scheduled for <b>'.date('M j, Y', strtotime(ss_d(7))).'</b>:'), substr(strip_tags($noticeHtml), 0, 400));
ss_check('the reminder is sent 7 days ahead even though 3 is stored', (int)setting('smartship.notice_days', 0) === 3 && smartship_notice_days() === 7);

/* put back what this test changed for the tests after it: the delivery zones, and no fixture bottles left on sale */
$program($programBefore);
foreach ($zonesBefore as $zoneId => $active) @$db->query('UPDATE m_shipping_zones SET active='.(int)$active.' WHERE id='.(int)$zoneId);
@$db->query('DELETE FROM m_catalog_publications WHERE product_id IN (925001,925002,925003)');
@$db->query('DELETE FROM eshop_products WHERE product_id IN (925001,925002,925003)');
if (function_exists('catalog_publications')) catalog_publications(true);
paystack_http_set(null);
echo $failures === 0 ? "\nSMARTSHIP INTEGRATION PASS\n" : "\n{$failures} SMARTSHIP INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
