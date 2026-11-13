<?php
declare(strict_types=1);

/*
 * PayPal capture against a real MySQL, with PayPal's documented reply shapes (go-live audit 2026-11-12, payments #0).
 *
 * The capture call used to leave out "Prefer: return=representation", so PayPal answered with its minimal reply,
 * which has no purchase_units[].payee. The merchant check read a blank and every payment would have been captured,
 * parked as merchant_mismatch and left without an order. Here the whole finalize path runs on:
 *   - the minimal capture reply (no payee): PayPal is asked for the order, and the payment settles when that order
 *     pays our merchant, and is parked exactly as before when it pays someone else or PayPal cannot be reached;
 *   - the full representation: settles with no extra call;
 *   - the capture webhook as paypal-webhook.php hands it over (blank payee);
 *   - the refund webhook resource as PayPal documents it (its capture named only by the "up" link).
 * PayPal itself is a stand-in (paypal_http_set): no test calls the network. A sandbox payment is still needed.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=paypal-capture-integration-secret-32-bytes');
putenv('PAYPAL_MERCHANT_ID=MERCHANT-TEST');
putenv('PAYPAL_CLIENT_ID=test-client-id');
putenv('PAYPAL_SECRET=test-client-secret');
putenv('PAYPAL_ENV=sandbox');
putenv('COMMISSIONS_ENABLED=0');

require_once __DIR__.'/../m/inc/pay.php';
require_once __DIR__.'/../m/inc/payments.php';

$failures = 0;
function ppc_check(string $name, bool $condition, string $detail = ''): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL').' - '.$name.($condition || $detail === '' ? '' : ' ['.$detail.']')."\n";
    if (!$condition) $failures++;
}
function ppc_scalar(mysqli $db, string $sql) {
    $result = mysqli_query($db, $sql);
    if (!$result) throw new RuntimeException('Fixture query failed: '.$db->error);
    $row = mysqli_fetch_row($result);
    return $row[0] ?? null;
}
function ppc_hash(array $payload): string { return hash('sha256', (string)json_encode($payload, JSON_UNESCAPED_SLASHES)); }

/* PayPal's default (minimal) capture reply: reference_id, shipping and payments under purchase_units. No payee. */
function ppc_minimal(string $orderId, string $captureId, string $amount): array {
    return [
        'id'=>$orderId,
        'status'=>'COMPLETED',
        'payment_source'=>['paypal'=>['email_address'=>'buyer@example.test','account_id'=>'QYR5Z8XDVJNXQ']],
        'purchase_units'=>[[
            'reference_id'=>'UP-00000000',
            'shipping'=>['address'=>['address_line_1'=>'1 Test Way','admin_area_2'=>'Irving','admin_area_1'=>'TX','postal_code'=>'75038','country_code'=>'US']],
            'payments'=>['captures'=>[[
                'id'=>$captureId,
                'status'=>'COMPLETED',
                'amount'=>['currency_code'=>'USD','value'=>$amount],
                'seller_protection'=>['status'=>'ELIGIBLE'],
                'final_capture'=>true,
                'disbursement_mode'=>'INSTANT',
                'create_time'=>'2026-11-12T10:00:00Z',
                'update_time'=>'2026-11-12T10:00:00Z',
            ]]],
        ]],
        'payer'=>['email_address'=>'buyer@example.test','payer_id'=>'QYR5Z8XDVJNXQ'],
    ];
}
/* The full representation: the same order with intent, amount, payee and custom_id. Also what GET /v2/checkout/orders/{id} returns. */
function ppc_full(string $orderId, string $captureId, string $amount, string $merchantId): array {
    $order = ppc_minimal($orderId, $captureId, $amount);
    $order['intent'] = 'CAPTURE';
    $order['purchase_units'][0]['amount'] = ['currency_code'=>'USD','value'=>$amount];
    $order['purchase_units'][0]['payee'] = ['email_address'=>'merchant@example.test','merchant_id'=>$merchantId];
    $order['purchase_units'][0]['custom_id'] = 'UP-00000000';
    return $order;
}
/* What m/paypal-webhook.php hands to payment_finalize_capture() for a PAYMENT.CAPTURE.COMPLETED resource. */
function ppc_webhook_normalized(string $orderId, array $resource): array {
    return ['id'=>$orderId,'status'=>'COMPLETED','purchase_units'=>[['payee'=>['merchant_id'=>(string)($resource['payee']['merchant_id'] ?? '')],'payments'=>['captures'=>[$resource]]]]];
}

if (!function_exists('paypal_http_set') || !function_exists('paypal_order_fetch')) {
    echo "FAIL - PayPal calls cannot be replayed (paypal_http_set / paypal_order_fetch are missing)\n";
    exit(1);
}

/* ---- the stand-in for PayPal ---- */
$GLOBALS['ppc_orders'] = [];      /* order id => the order PayPal holds, or 'down' */
$GLOBALS['ppc_gets'] = [];        /* order ids asked for */
paypal_http_set(static function (string $method, string $url, array $headers, ?string $body): array {
    $path = (string)parse_url($url, PHP_URL_PATH);
    if ($path === '/v1/oauth2/token') return ['status'=>200,'body'=>json_encode(['access_token'=>'A21-test-token'])];
    if ($method === 'GET' && preg_match('#^/v2/checkout/orders/([A-Za-z0-9_-]+)$#', $path, $m)) {
        $GLOBALS['ppc_gets'][] = $m[1];
        $held = $GLOBALS['ppc_orders'][$m[1]] ?? null;
        if ($held === 'down') return ['status'=>0,'body'=>''];
        if ($held === null) return ['status'=>404,'body'=>json_encode(['name'=>'RESOURCE_NOT_FOUND'])];
        return ['status'=>200,'body'=>json_encode($held)];
    }
    return ['status'=>404,'body'=>'{}'];
});

$db = orders_db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }

/* ---- fixtures ---- */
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) throw new RuntimeException('Could not create the product fixture.');
mysqli_query($db, "INSERT INTO eshop_products (product_id,product_name,price,points,bv,qty,status,sku,category,description,image)
    VALUES (900031,'PayPal shape product',24.50,25,25,40,'1','PPSHAPE-900031','test','PayPal shape fixture','')
    ON DUPLICATE KEY UPDATE price=VALUES(price),qty=40,status='1'");
$qty = static fn(): int => (int)ppc_scalar($db, 'SELECT qty FROM eshop_products WHERE product_id=900031');
$customer = ['email'=>'paypal-shape@example.test','name'=>'Shape Test','phone'=>'2145550100','address'=>'1 Test Way, Irving TX 75038','line1'=>'1 Test Way','city'=>'Irving','state'=>'TX','zip'=>'75038','user_id'=>''];
$totals = [
    'items'=>[['product_id'=>900031,'name'=>'PayPal shape product','qty'=>1,'price'=>24.50,'sub'=>0,'line'=>24.50,'unit_bv'=>25.0,'line_bv'=>25.0,'net_line_sales'=>24.50]],
    'subtotal'=>24.50,'commissionable_subtotal'=>24.50,'commissionable_bv'=>25.0,'savings'=>0,'qty_savings'=>0,'discount'=>0,
    'shipping'=>5.95,'tax'=>0,'tax_state'=>'','total'=>30.45,'is_subscription'=>0,'code'=>'',
];
$run = strtoupper(bin2hex(random_bytes(3)));
$newIntent = static function (string $providerOrderId) use ($totals, $customer): array {
    $intent = payment_intent_create($totals, $customer);
    if (!is_array($intent) || !payment_intent_attach_provider_order((string)$intent['intent_ref'], $providerOrderId)) throw new RuntimeException('Could not prepare the intent fixture.');
    return $intent;
};
$intentRow = static fn(string $providerOrderId): array => mysqli_fetch_assoc(mysqli_query($db, "SELECT status,failure_code,order_ref FROM m_payment_intents WHERE provider='paypal' AND provider_order_id='".mysqli_real_escape_string($db, $providerOrderId)."'")) ?: [];
$orderCount = static fn(string $orderRef): int => (int)ppc_scalar($db, "SELECT COUNT(*) FROM m_orders WHERE ref='".mysqli_real_escape_string($db, $orderRef)."'");

/* ---- 1. minimal reply, PayPal's order pays our merchant: settles ---- */
$stock0 = $qty();
$o1 = 'PPSHAPE'.$run.'A1'; $c1 = 'PPCAP'.$run.'A1';
$i1 = $newIntent($o1);
$GLOBALS['ppc_orders'][$o1] = ppc_full($o1, $c1, '30.45', 'MERCHANT-TEST');
$p1 = ppc_minimal($o1, $c1, '30.45');
$r1 = payment_finalize_capture($o1, $p1, 'browser:'.$c1, 'BROWSER.CAPTURE.COMPLETED', ppc_hash($p1));
ppc_check('minimal capture reply settles once PayPal names our merchant for the order', !empty($r1['ok']) && empty($r1['duplicate']), (string)($r1['code'] ?? ''));
ppc_check('PayPal was asked for that order exactly once', $GLOBALS['ppc_gets'] === [$o1]);
$row1 = $intentRow($o1);
ppc_check('the intent is captured and the paid order exists', ($row1['status'] ?? '') === 'captured' && $orderCount((string)$i1['order_ref']) === 1
    && ppc_scalar($db, "SELECT CONCAT(status,':',payment_status,':',paypal_capture_id) FROM m_orders WHERE ref='".mysqli_real_escape_string($db, (string)$i1['order_ref'])."'") === 'paid:captured:'.$c1);
ppc_check('the amount on the order is the amount captured', abs((float)ppc_scalar($db, "SELECT amount_captured FROM m_orders WHERE ref='".mysqli_real_escape_string($db, (string)$i1['order_ref'])."'") - 30.45) < 0.005);
ppc_check('stock was taken once', $qty() === $stock0 - 1);

/* ---- 2. minimal reply, PayPal's order pays someone else: parked ---- */
$GLOBALS['ppc_gets'] = [];
$o2 = 'PPSHAPE'.$run.'B2'; $c2 = 'PPCAP'.$run.'B2';
$i2 = $newIntent($o2);
$GLOBALS['ppc_orders'][$o2] = ppc_full($o2, $c2, '30.45', 'SOMEONE-ELSE');
$p2 = ppc_minimal($o2, $c2, '30.45');
$r2 = payment_finalize_capture($o2, $p2, 'browser:'.$c2, 'BROWSER.CAPTURE.COMPLETED', ppc_hash($p2));
$row2 = $intentRow($o2);
ppc_check('a payment to another merchant is parked as merchant_mismatch', empty($r2['ok']) && ($r2['code'] ?? '') === 'merchant_mismatch' && ($row2['status'] ?? '') === 'manual_review' && ($row2['failure_code'] ?? '') === 'merchant_mismatch');
ppc_check('no order is written for it and its stock stays held', $orderCount((string)$i2['order_ref']) === 0 && $qty() === $stock0 - 2);
$again2 = payment_finalize_capture($o2, $p2, 'WH-'.$run.'-B2', 'PAYMENT.CAPTURE.COMPLETED', hash('sha256', 'webhook-'.$o2));
ppc_check('the webhook that follows finds it already parked and does not ask PayPal again', ($again2['code'] ?? '') === 'intent_already_quarantined' && $GLOBALS['ppc_gets'] === [$o2]);

/* ---- 3. minimal reply, PayPal cannot be reached: parked, after two tries ---- */
$GLOBALS['ppc_gets'] = [];
$o3 = 'PPSHAPE'.$run.'C3'; $c3 = 'PPCAP'.$run.'C3';
$i3 = $newIntent($o3);
$GLOBALS['ppc_orders'][$o3] = 'down';
$p3 = ppc_minimal($o3, $c3, '30.45');
$r3 = payment_finalize_capture($o3, $p3, 'browser:'.$c3, 'BROWSER.CAPTURE.COMPLETED', ppc_hash($p3));
$row3 = $intentRow($o3);
ppc_check('a payee that cannot be established is parked as merchant_mismatch', empty($r3['ok']) && ($r3['code'] ?? '') === 'merchant_mismatch' && ($row3['status'] ?? '') === 'manual_review' && $orderCount((string)$i3['order_ref']) === 0);
ppc_check('PayPal was tried twice before giving up', $GLOBALS['ppc_gets'] === [$o3, $o3]);

/* ---- 4. full representation: settles with no lookup ---- */
$GLOBALS['ppc_gets'] = [];
$o4 = 'PPSHAPE'.$run.'D4'; $c4 = 'PPCAP'.$run.'D4';
$i4 = $newIntent($o4);
$p4 = ppc_full($o4, $c4, '30.45', 'MERCHANT-TEST');
$r4 = payment_finalize_capture($o4, $p4, 'browser:'.$c4, 'BROWSER.CAPTURE.COMPLETED', ppc_hash($p4));
ppc_check('the full capture reply settles with no extra call to PayPal', !empty($r4['ok']) && $GLOBALS['ppc_gets'] === [] && ($intentRow($o4)['status'] ?? '') === 'captured');
$p4wrong = ppc_full('PPSHAPE'.$run.'E5', 'PPCAP'.$run.'E5', '30.45', 'SOMEONE-ELSE');
$i5 = $newIntent('PPSHAPE'.$run.'E5');
$GLOBALS['ppc_orders']['PPSHAPE'.$run.'E5'] = ppc_full('PPSHAPE'.$run.'E5', 'PPCAP'.$run.'E5', '30.45', 'MERCHANT-TEST');
$r5 = payment_finalize_capture('PPSHAPE'.$run.'E5', $p4wrong, 'browser:PPCAP'.$run.'E5', 'BROWSER.CAPTURE.COMPLETED', ppc_hash($p4wrong));
ppc_check('a full reply that names another merchant is parked, and no lookup can rescue it', ($r5['code'] ?? '') === 'merchant_mismatch' && $GLOBALS['ppc_gets'] === [] && $orderCount((string)$i5['order_ref']) === 0);

/* ---- 5. the capture webhook, as documented (no payee) ---- */
$GLOBALS['ppc_gets'] = [];
$resource1 = ['id'=>$c1,'status'=>'COMPLETED','amount'=>['currency_code'=>'USD','value'=>'30.45'],'final_capture'=>true,'supplementary_data'=>['related_ids'=>['order_id'=>$o1]]];
$w1 = ppc_webhook_normalized($o1, $resource1);
$rw1 = payment_finalize_capture($o1, $w1, 'WH-'.$run.'-A1', 'PAYMENT.CAPTURE.COMPLETED', hash('sha256', 'webhook-'.$o1));
ppc_check('the webhook after a settled browser capture is a duplicate and asks PayPal nothing', !empty($rw1['ok']) && !empty($rw1['duplicate']) && $GLOBALS['ppc_gets'] === [] && $orderCount((string)$i1['order_ref']) === 1);
$o6 = 'PPSHAPE'.$run.'F6'; $c6 = 'PPCAP'.$run.'F6';
$i6 = $newIntent($o6);
$GLOBALS['ppc_orders'][$o6] = ppc_full($o6, $c6, '30.45', 'MERCHANT-TEST');
$resource6 = ['id'=>$c6,'status'=>'COMPLETED','amount'=>['currency_code'=>'USD','value'=>'30.45'],'final_capture'=>true,'supplementary_data'=>['related_ids'=>['order_id'=>$o6]]];
$w6 = ppc_webhook_normalized($o6, $resource6);
$rw6 = payment_finalize_capture($o6, $w6, 'WH-'.$run.'-F6', 'PAYMENT.CAPTURE.COMPLETED', hash('sha256', 'webhook-'.$o6));
ppc_check('a capture webhook with no payee settles a waiting intent once PayPal names our merchant', !empty($rw6['ok']) && empty($rw6['duplicate']) && $GLOBALS['ppc_gets'] === [$o6] && ($intentRow($o6)['status'] ?? '') === 'captured');
$o7 = 'PPSHAPE'.$run.'G7'; $c7 = 'PPCAP'.$run.'G7';
$i7 = $newIntent($o7);
$GLOBALS['ppc_orders'][$o7] = ppc_full($o7, 'PPCAP'.$run.'ZZ', '30.45', 'MERCHANT-TEST');   /* PayPal's order does not list this capture */
$w7 = ppc_webhook_normalized($o7, ['id'=>$c7,'status'=>'COMPLETED','amount'=>['currency_code'=>'USD','value'=>'30.45'],'final_capture'=>true]);
$rw7 = payment_finalize_capture($o7, $w7, 'WH-'.$run.'-G7', 'PAYMENT.CAPTURE.COMPLETED', hash('sha256', 'webhook-'.$o7));
ppc_check('a capture PayPal does not list on that order is parked', ($rw7['code'] ?? '') === 'merchant_mismatch' && ($intentRow($o7)['status'] ?? '') === 'manual_review' && $orderCount((string)$i7['order_ref']) === 0);

/* ---- 6. the refund webhook, as documented (capture named only by the "up" link) ---- */
$refund = ['id'=>'PPREF'.$run.'A1','status'=>'COMPLETED','amount'=>['currency_code'=>'USD','value'=>'10.00'],
    'links'=>[['href'=>'https://api.paypal.com/v2/payments/refunds/PPREF'.$run.'A1','rel'=>'self','method'=>'GET'],['href'=>'https://api.paypal.com/v2/payments/captures/'.$c1,'rel'=>'up','method'=>'GET']]];
$rr = payment_reconcile_refund('WH-REFUND-'.$run.'-A1', 'PAYMENT.CAPTURE.REFUNDED', $refund, ppc_hash($refund));
ppc_check('a refund webhook in the documented shape is matched to its order', !empty($rr['ok']) && ($rr['action'] ?? '') === 'refund_partial' && ($rr['ref'] ?? '') === (string)$i1['order_ref'], (string)($rr['action'] ?? ''));
ppc_check('the refund is on the order', ppc_scalar($db, "SELECT CONCAT(payment_status,':',amount_refunded) FROM m_orders WHERE ref='".mysqli_real_escape_string($db, (string)$i1['order_ref'])."'") === 'partially_refunded:10.00');
$orphan = ['id'=>'PPREF'.$run.'ZZ','status'=>'COMPLETED','amount'=>['currency_code'=>'USD','value'=>'10.00'],'links'=>[['href'=>'https://api.paypal.com/v2/payments/refunds/PPREF'.$run.'ZZ','rel'=>'self','method'=>'GET']]];
$ro = payment_reconcile_refund('WH-REFUND-'.$run.'-ZZ', 'PAYMENT.CAPTURE.REFUNDED', $orphan, ppc_hash($orphan));
ppc_check('a refund that names no capture is still held for review', empty($ro['ok']) && ($ro['action'] ?? '') === 'manual_review');

paypal_http_set(null);
echo $failures === 0 ? "\nPAYPAL CAPTURE INTEGRATION PASS\n" : "\n{$failures} PAYPAL CAPTURE FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
