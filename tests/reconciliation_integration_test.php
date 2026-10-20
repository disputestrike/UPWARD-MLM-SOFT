<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=integration-test-secret-at-least-32-bytes');
putenv('PAYPAL_MERCHANT_ID=MERCHANT-TEST');
putenv('COMMISSIONS_ENABLED=0');

require_once __DIR__.'/../m/inc/pay.php';
require_once __DIR__.'/../m/inc/payments.php';

$failures = 0;
function reconciliation_check(string $name, bool $condition): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." — {$name}\n";
    if (!$condition) $failures++;
}
function reconciliation_scalar(mysqli $db, string $sql) {
    $result = mysqli_query($db, $sql);
    if (!$result) throw new RuntimeException('Fixture query failed: '.$db->error);
    $row = mysqli_fetch_row($result);
    return $row[0] ?? null;
}
function reconciliation_hash(array $payload): string {
    return hash('sha256', (string)json_encode($payload, JSON_UNESCAPED_SLASHES));
}
function reconciliation_capture_payload(string $providerOrderId, string $captureId, string $amount): array {
    return [
        'id'=>$providerOrderId,
        'status'=>'COMPLETED',
        'purchase_units'=>[[
            'payee'=>['merchant_id'=>'MERCHANT-TEST'],
            'payments'=>['captures'=>[[
                'id'=>$captureId,
                'status'=>'COMPLETED',
                'amount'=>['value'=>$amount,'currency_code'=>'USD'],
                'final_capture'=>true,
            ]]],
        ]],
    ];
}
function reconciliation_refund_resource(
    string $refundId,
    string $providerOrderId,
    string $captureId,
    string $amount
): array {
    return [
        'id'=>$refundId,
        'amount'=>['value'=>$amount,'currency_code'=>'USD'],
        'supplementary_data'=>['related_ids'=>[
            'order_id'=>$providerOrderId,
            'capture_id'=>$captureId,
        ]],
    ];
}

$db = orders_db();
if (!$db) {
    fwrite(STDERR, "FAIL — integration database unavailable\n");
    exit(1);
}
/* these checks exercise the engine with US fixtures; the country rule (no PV outside Brand Partner program countries) is
   tested in country_program_integration_test.php, so the US runs the program for the length of this test */
$programBefore = (int)(($r = $db->query("SELECT brand_partner_program FROM m_countries WHERE country_code='US'")) ? ($r->fetch_row()[0] ?? 0) : 0);
$db->query("UPDATE m_countries SET brand_partner_program=1 WHERE country_code='US'");
if (function_exists('countries_all')) countries_all(false, true);
if (!mysqli_query($db, "CREATE TABLE IF NOT EXISTS eshop_products (
    product_id INT NOT NULL PRIMARY KEY,
    product_name VARCHAR(190) NOT NULL DEFAULT '',
    price DECIMAL(14,2) NOT NULL DEFAULT 0,
    points DECIMAL(14,4) NOT NULL DEFAULT 0,
    bv DECIMAL(14,4) NOT NULL DEFAULT 0,
    qty INT NOT NULL DEFAULT 0,
    status VARCHAR(8) NOT NULL DEFAULT '1',
    sku VARCHAR(80) NOT NULL DEFAULT '',
    category VARCHAR(80) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    image VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
    throw new RuntimeException('Could not create inventory fixture.');
}
mysqli_query($db, "INSERT INTO eshop_products (product_id,product_name,price,points,bv,qty,status,sku,category,description,image)
    VALUES (900001,'Integration product',9.99,35,35,5,'1','INTEGRATION-900001','test','Integration fixture','')
    ON DUPLICATE KEY UPDATE product_name=VALUES(product_name),price=VALUES(price),points=VALUES(points),bv=VALUES(bv),qty=5,status='1'");

$customer = [
    'email'=>'integration@example.test',
    'name'=>'Integration Test',
    'phone'=>'',
    'address'=>'1 Test Way',
    'user_id'=>'',
];
$totals = [
    'items'=>[[
        'product_id'=>900001,
        'name'=>'Integration product',
        'qty'=>2,
        'price'=>9.99,
        'sub'=>0,
        'line'=>19.98,
        'unit_bv'=>35.0,
        'line_bv'=>70.0,
        'net_line_sales'=>19.98,
    ]],
    'subtotal'=>19.98,
    'commissionable_subtotal'=>19.98,
    'commissionable_bv'=>70.0,
    'savings'=>0,
    'qty_savings'=>0,
    'discount'=>0,
    'shipping'=>0,
    'tax'=>0,
    'tax_state'=>'',
    'total'=>19.98,
    'is_subscription'=>0,
    'code'=>'',
];

$failedIntent = payment_intent_create($totals, $customer);
reconciliation_check('intent creation reserves inventory', is_array($failedIntent));
reconciliation_check(
    'inventory drops while intent is held',
    (int)reconciliation_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900001') === 3
);
payment_intent_fail((string)$failedIntent['intent_ref'], 'integration_cancel');
reconciliation_check(
    'failed intent releases inventory exactly once',
    (int)reconciliation_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900001') === 5
);
payment_intent_fail((string)$failedIntent['intent_ref'], 'integration_cancel_replay');
reconciliation_check(
    'failed-intent replay does not double-release stock',
    (int)reconciliation_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900001') === 5
);

$intent = payment_intent_create($totals, $customer);
$providerOrderId = 'PAYPAL-ORDER-0001';
$captureId = 'PAYPAL-CAPTURE-0001';
reconciliation_check(
    'provider order attaches to immutable intent once',
    is_array($intent) && payment_intent_attach_provider_order((string)$intent['intent_ref'], $providerOrderId)
);
$capturePayload = reconciliation_capture_payload($providerOrderId, $captureId, '19.98');
$captureResult = payment_finalize_capture(
    $providerOrderId,
    $capturePayload,
    'browser:'.$captureId,
    'BROWSER.CAPTURE.COMPLETED',
    reconciliation_hash($capturePayload)
);
reconciliation_check('verified capture creates the paid order', !empty($captureResult['ok']));
$orderRef = (string)($captureResult['ref'] ?? '');
reconciliation_check(
    'captured reservation is consumed without another stock decrement',
    (int)reconciliation_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900001') === 3
);
reconciliation_check(
    'captured order has immutable payment state',
    reconciliation_scalar($db, "SELECT CONCAT(payment_status,':',stock_applied) FROM m_orders WHERE ref='".mysqli_real_escape_string($db, $orderRef)."'") === 'captured:1'
);
reconciliation_check(
    'verified capture records commissionable sales and BV snapshots',
    reconciliation_scalar($db, "SELECT CONCAT(commissionable_subtotal,':',commissionable_bv) FROM m_orders WHERE ref='".mysqli_real_escape_string($db, $orderRef)."'") === '19.98:70.0000'
);
reconciliation_check(
    'verified capture creates one deterministic compensation fact',
    reconciliation_scalar($db, "SELECT CONCAT(COUNT(*),':',SUM(commissionable_sales),':',SUM(commissionable_bv)) FROM m_compensation_events WHERE order_ref='".mysqli_real_escape_string($db, $orderRef)."'") === '1:19.98:70.0000'
);

$partial = reconciliation_refund_resource('PAYPAL-REFUND-0001', $providerOrderId, $captureId, '5.00');
$partialResult = payment_reconcile_refund(
    'WEBHOOK-REFUND-0001',
    'PAYMENT.CAPTURE.REFUNDED',
    $partial,
    reconciliation_hash($partial)
);
reconciliation_check('partial refund reconciles', ($partialResult['action'] ?? '') === 'refund_partial');
reconciliation_check(
    'partial refund records proportional commission and volume reversals',
    abs((float)reconciliation_scalar($db, "SELECT SUM(commissionable_sales) FROM m_compensation_events WHERE order_ref='".mysqli_real_escape_string($db, $orderRef)."'") - 14.98) < 0.001
      && abs((float)reconciliation_scalar($db, "SELECT SUM(bv) FROM m_volume_events WHERE source_participant_id LIKE 'EMAIL-%' AND source_event_ref IN (SELECT event_ref FROM m_compensation_events WHERE order_ref='".mysqli_real_escape_string($db, $orderRef)."')") - 52.4825) < 0.0001
);
reconciliation_check(
    'partial refund does not restock a retained order',
    (int)reconciliation_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900001') === 3
);

$secondPartial = reconciliation_refund_resource('PAYPAL-REFUND-0002', $providerOrderId, $captureId, '5.00');
$secondPartialResult = payment_reconcile_refund(
    'WEBHOOK-REFUND-0002',
    'PAYMENT.CAPTURE.REFUNDED',
    $secondPartial,
    reconciliation_hash($secondPartial)
);
reconciliation_check('a second partial refund remains partial', ($secondPartialResult['action'] ?? '') === 'refund_partial');
reconciliation_check(
    'sequential partial refunds reverse original proportional BV without geometric under-reversal',
    abs((float)reconciliation_scalar($db, "SELECT SUM(commissionable_sales) FROM m_compensation_events WHERE order_ref='".mysqli_real_escape_string($db, $orderRef)."'") - 9.98) < 0.001
      && abs((float)reconciliation_scalar($db, "SELECT SUM(bv) FROM m_volume_events WHERE source_participant_id LIKE 'EMAIL-%' AND source_event_ref IN (SELECT event_ref FROM m_compensation_events WHERE order_ref='".mysqli_real_escape_string($db, $orderRef)."')") - 34.9650) < 0.0001
);

/* gap 6 (audit 2026-10-18): a full refund also reverses the order's affiliate commission, a separate ledger */
mysqli_query($db, "DELETE FROM m_commissions WHERE order_ref='".mysqli_real_escape_string($db, $orderRef)."'");
mysqli_query($db, "INSERT INTO m_commissions (order_ref,referrer_id,referrer_type,partner_ref,base,rate,amount,currency,status) VALUES ('".mysqli_real_escape_string($db, $orderRef)."','REF-RECON','partner','PARTNER-RECON',19.98,0.1500,3.00,'USD','pending')");
$full = reconciliation_refund_resource('PAYPAL-REFUND-0003', $providerOrderId, $captureId, '9.98');
$fullHash = reconciliation_hash($full);
$fullResult = payment_reconcile_refund(
    'WEBHOOK-REFUND-0003',
    'PAYMENT.CAPTURE.REFUNDED',
    $full,
    $fullHash
);
reconciliation_check('cumulative exact refund becomes full', ($fullResult['action'] ?? '') === 'refund_full');
reconciliation_check(
    'full refund reverses the affiliate commission after the refund commits',
    reconciliation_scalar($db, "SELECT status FROM m_commissions WHERE order_ref='".mysqli_real_escape_string($db, $orderRef)."'") === 'reversed'
);
reconciliation_check(
    'full refund restores inventory in the reconciliation transaction',
    (int)reconciliation_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900001') === 5
);
reconciliation_check(
    'full refund records exact cumulative state',
    reconciliation_scalar($db, "SELECT CONCAT(payment_status,':',amount_refunded,':',stock_reversed) FROM m_orders WHERE ref='".mysqli_real_escape_string($db, $orderRef)."'") === 'refunded:19.98:1'
);
reconciliation_check(
    'full refund leaves zero commissionable sales and zero volume',
    abs((float)reconciliation_scalar($db, "SELECT SUM(commissionable_sales) FROM m_compensation_events WHERE order_ref='".mysqli_real_escape_string($db, $orderRef)."'")) < 0.001
      && abs((float)reconciliation_scalar($db, "SELECT SUM(bv) FROM m_volume_events WHERE source_participant_id LIKE 'EMAIL-%' AND source_event_ref IN (SELECT event_ref FROM m_compensation_events WHERE order_ref='".mysqli_real_escape_string($db, $orderRef)."')")) < 0.001
);

$duplicateResult = payment_reconcile_refund(
    'WEBHOOK-REFUND-0003',
    'PAYMENT.CAPTURE.REFUNDED',
    $full,
    $fullHash
);
reconciliation_check('refund webhook replay is idempotent', ($duplicateResult['action'] ?? '') === 'duplicate');
reconciliation_check(
    'refund replay does not double-restock',
    (int)reconciliation_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900001') === 5
);
$conflictResult = payment_reconcile_refund(
    'WEBHOOK-REFUND-0003',
    'PAYMENT.CAPTURE.REFUNDED',
    $full,
    hash('sha256', 'conflicting-payload')
);
reconciliation_check(
    'same provider event ID with different payload is quarantined',
    ($conflictResult['action'] ?? '') === 'manual_review'
);

$disputeResource = [
    'disputed_transactions'=>[['seller_transaction_id'=>$captureId]],
    'dispute_amount'=>['value'=>'19.98','currency_code'=>'USD'],
];
$disputeResult = payment_reconcile_dispute(
    'WEBHOOK-DISPUTE-0001',
    'CUSTOMER.DISPUTE.CREATED',
    $disputeResource,
    reconciliation_hash($disputeResource)
);
reconciliation_check('dispute event is linked for manual review', ($disputeResult['action'] ?? '') === 'manual_review');
reconciliation_check(
    'dispute moves payment into quarantined state',
    reconciliation_scalar($db, "SELECT payment_status FROM m_orders WHERE ref='".mysqli_real_escape_string($db, $orderRef)."'") === 'disputed'
);

/* Prove the complete distributor path: paid order identity -> sponsor -> personal
 * and binary volume facts. Weekly close consumes these same immutable facts. */
$networkDigest = hash('sha256', 'payment-network-integration');
mysqli_query($db, "DELETE FROM m_binary_closure WHERE member_id='PAY-BUYER'");
mysqli_query($db, "DELETE FROM m_sponsor_relationships WHERE member_id='PAY-BUYER'");
mysqli_query($db, "DELETE FROM m_people WHERE legacy_distributor_id IN ('PAY-BUYER','PAY-SPONSOR')");
foreach ([['PAY-BUYER','Buyer'],['PAY-SPONSOR','Sponsor']] as [$memberId,$displayName]) {
    $personRef = 'dist-'.substr(hash('sha256', $memberId), 0, 32);
    $email = strtolower($memberId).'@example.test';
    $emailHash = hash('sha256', $email);
    $stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,commission_eligible,status,source_record_sha256) VALUES (?,'distributor',?,?,?,?,1,'active',?)");
    $stmt->bind_param('ssssss', $personRef, $memberId, $email, $emailHash, $displayName, $networkDigest);
    $stmt->execute();
}
mysqli_query($db, "INSERT INTO m_sponsor_relationships (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status) VALUES ('PAY-BUYER','PAY-SPONSOR','payment-integration-sponsor','{$networkDigest}','active')");
mysqli_query($db, "INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES ('payment-integration-binary','PAY-BUYER','PAY-SPONSOR','L',1,'{$networkDigest}')");
$buyerPersonRef = (string)reconciliation_scalar($db, "SELECT person_ref FROM m_people WHERE legacy_distributor_id='PAY-BUYER'");
$distributorCustomer = [
    'email'=>'pay-buyer@example.test','name'=>'Distributor Buyer','phone'=>'','address'=>'2 Test Way',
    'user_id'=>'PAY-BUYER','purchaser_person_ref'=>$buyerPersonRef,
];
$distributorTotals = $totals;
$distributorTotals['items'][0]['qty'] = 1;
$distributorTotals['items'][0]['line'] = 9.99;
$distributorTotals['items'][0]['line_bv'] = 35.0;
$distributorTotals['items'][0]['net_line_sales'] = 9.99;
$distributorTotals['subtotal'] = 9.99;
$distributorTotals['commissionable_subtotal'] = 9.99;
$distributorTotals['commissionable_bv'] = 35.0;
$distributorTotals['total'] = 9.99;
$distributorIntent = payment_intent_create($distributorTotals, $distributorCustomer);
$distributorProviderOrder = 'PAYPAL-ORDER-DISTRIBUTOR-0001';
$distributorCapture = 'PAYPAL-CAPTURE-DISTRIBUTOR-0001';
payment_intent_attach_provider_order((string)$distributorIntent['intent_ref'], $distributorProviderOrder);
$distributorPayload = reconciliation_capture_payload($distributorProviderOrder, $distributorCapture, '9.99');
$distributorResult = payment_finalize_capture($distributorProviderOrder, $distributorPayload, 'browser:'.$distributorCapture, 'BROWSER.CAPTURE.COMPLETED', reconciliation_hash($distributorPayload));
$distributorOrderRef = (string)($distributorResult['ref'] ?? '');
reconciliation_check('distributor can place a verified paid order', !empty($distributorResult['ok']));
reconciliation_check('paid order preserves distributor and person identity', reconciliation_scalar($db, "SELECT CONCAT(user_id,':',purchaser_person_ref) FROM m_orders WHERE ref='".mysqli_real_escape_string($db, $distributorOrderRef)."'") === 'PAY-BUYER:'.$buyerPersonRef);
reconciliation_check('paid distributor order resolves its preserved sponsor', reconciliation_scalar($db, "SELECT sponsor_id FROM m_compensation_events WHERE order_ref='".mysqli_real_escape_string($db, $distributorOrderRef)."'") === 'PAY-SPONSOR');
reconciliation_check('paid distributor order creates personal and binary volume', reconciliation_scalar($db, "SELECT CONCAT(COUNT(*),':',SUM(bv)) FROM m_volume_events WHERE source_event_ref='".mysqli_real_escape_string($db, compensation_ref('SALE', $distributorOrderRef))."'") === '2:70.0000');

/* A capture ID cannot be replayed onto a second provider order. The second
 * intent must remain visible in manual review even though its financial
 * transaction is rolled back. */
$reusedIntent = payment_intent_create($distributorTotals, ['email'=>'capture-reuse@example.test','name'=>'Capture Reuse','phone'=>'','address'=>'3 Test Way','user_id'=>'']);
$reusedProviderOrder = 'PAYPAL-ORDER-REUSED-CAPTURE-0001';
payment_intent_attach_provider_order((string)$reusedIntent['intent_ref'], $reusedProviderOrder);
$reusedPayload = reconciliation_capture_payload($reusedProviderOrder, $distributorCapture, '9.99');
$reusedResult = payment_finalize_capture($reusedProviderOrder, $reusedPayload, 'browser:reused-capture-0001', 'BROWSER.CAPTURE.COMPLETED', reconciliation_hash($reusedPayload));
reconciliation_check('reused provider capture is rejected', empty($reusedResult['ok']) && ($reusedResult['code']??'') === 'provider_capture_reused');
reconciliation_check('reused provider capture quarantines the second intent', reconciliation_scalar($db, "SELECT CONCAT(status,':',failure_code) FROM m_payment_intents WHERE intent_ref='".mysqli_real_escape_string($db, (string)$reusedIntent['intent_ref'])."'") === 'manual_review:provider_capture_reused');
reconciliation_check('reused provider capture cannot create a second order', (int)reconciliation_scalar($db, "SELECT COUNT(*) FROM m_orders WHERE ref='".mysqli_real_escape_string($db, (string)$reusedIntent['order_ref'])."'") === 0);

$db->query("UPDATE m_countries SET brand_partner_program={$programBefore} WHERE country_code='US'");
echo $failures === 0
    ? "\nRECONCILIATION INTEGRATION PASS\n"
    : "\n{$failures} RECONCILIATION INTEGRATION FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
