<?php
declare(strict_types=1);

require_once __DIR__.'/../m/inc/payment_integrity.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/pay.php';

$fails = 0;
function payment_check(string $name, bool $condition): void {
    global $fails;
    echo ($condition ? 'PASS' : 'FAIL')." — {$name}\n";
    if (!$condition) $fails++;
}

payment_check('minor units: whole dollars', payment_minor_units('19') === 1900);
payment_check('minor units: one decimal', payment_minor_units('19.9') === 1990);
payment_check('minor units: exact cents', payment_minor_units('19.09') === 1909);
payment_check('minor units: rejects fractions of a cent', payment_minor_units('19.091') === null);
payment_check('minor units: rejects negative money', payment_minor_units('-1.00') === null);
payment_check('minor units: rejects exponent notation', payment_minor_units('1e2') === null);

$payload = [
    'id'=>'PAYPAL-ORDER-1',
    'status'=>'COMPLETED',
    'purchase_units'=>[[
        'payee'=>['merchant_id'=>'MERCHANT-123'],
        'payments'=>['captures'=>[[
            'id'=>'CAPTURE-123',
            'status'=>'COMPLETED',
            'final_capture'=>true,
            'amount'=>['value'=>'49.95','currency_code'=>'USD'],
        ]]],
    ]],
];
$details = paypal_capture_details($payload);
[$ok, $code] = payment_capture_validate($details, '49.95', 'USD', 'MERCHANT-123');
payment_check('verified capture passes exact amount/currency/merchant', $ok && $code === 'verified');

$wrongAmount = $details;
$wrongAmount['amount'] = '49.94';
[, $amountCode] = payment_capture_validate($wrongAmount, '49.95', 'USD', 'MERCHANT-123');
payment_check('one-cent mismatch is rejected', $amountCode === 'amount_mismatch');

$wrongCurrency = $details;
$wrongCurrency['currency'] = 'CAD';
[, $currencyCode] = payment_capture_validate($wrongCurrency, '49.95', 'USD', 'MERCHANT-123');
payment_check('wrong currency is rejected', $currencyCode === 'currency_mismatch');

$wrongMerchant = $details;
$wrongMerchant['merchant_id'] = 'OTHER-MERCHANT';
[, $merchantCode] = payment_capture_validate($wrongMerchant, '49.95', 'USD', 'MERCHANT-123');
payment_check('wrong merchant is rejected', $merchantCode === 'merchant_mismatch');

$notFinal = $details;
$notFinal['final_capture'] = false;
[, $finalCode] = payment_capture_validate($notFinal, '49.95', 'USD', 'MERCHANT-123');
payment_check('non-final capture is rejected', $finalCode === 'capture_not_final');

$notComplete = $details;
$notComplete['status'] = 'PENDING';
[, $statusCode] = payment_capture_validate($notComplete, '49.95', 'USD', 'MERCHANT-123');
payment_check('pending capture is rejected', $statusCode === 'capture_not_completed');

/* ---- PayPal's real reply shapes (go-live audit 2026-11-12, payments #0) -------------------------------------
   The check above writes payee in by hand, which is how the missing "Prefer: return=representation" slipped
   through. These use the shapes PayPal documents for Orders v2: the MINIMAL capture reply (the default; it has
   reference_id, shipping and payments under purchase_units, and no payee, amount or custom_id), the FULL
   representation, the order returned by GET /v2/checkout/orders/{id}, and the capture and refund webhook resources. */
function paypal_shape_minimal_capture(string $orderId, string $captureId, string $amount): array {
    return [
        'id'=>$orderId,
        'status'=>'COMPLETED',
        'payment_source'=>['paypal'=>['name'=>['given_name'=>'Test','surname'=>'Buyer'],'email_address'=>'buyer@example.test','account_id'=>'QYR5Z8XDVJNXQ']],
        'purchase_units'=>[[
            'reference_id'=>'UP-0A1B2C3D',
            'shipping'=>['address'=>['address_line_1'=>'1 Test Way','admin_area_2'=>'Irving','admin_area_1'=>'TX','postal_code'=>'75038','country_code'=>'US']],
            'payments'=>['captures'=>[[
                'id'=>$captureId,
                'status'=>'COMPLETED',
                'amount'=>['currency_code'=>'USD','value'=>$amount],
                'seller_protection'=>['status'=>'ELIGIBLE','dispute_categories'=>['ITEM_NOT_RECEIVED','UNAUTHORIZED_TRANSACTION']],
                'final_capture'=>true,
                'disbursement_mode'=>'INSTANT',
                'seller_receivable_breakdown'=>['gross_amount'=>['currency_code'=>'USD','value'=>$amount],'paypal_fee'=>['currency_code'=>'USD','value'=>'1.94'],'net_amount'=>['currency_code'=>'USD','value'=>'48.01']],
                'create_time'=>'2026-11-12T10:00:00Z',
                'update_time'=>'2026-11-12T10:00:00Z',
                'links'=>[['href'=>'https://api-m.paypal.com/v2/payments/captures/'.$captureId,'rel'=>'self','method'=>'GET']],
            ]]],
        ]],
        'payer'=>['name'=>['given_name'=>'Test','surname'=>'Buyer'],'email_address'=>'buyer@example.test','payer_id'=>'QYR5Z8XDVJNXQ'],
        'links'=>[['href'=>'https://api-m.paypal.com/v2/checkout/orders/'.$orderId,'rel'=>'self','method'=>'GET']],
    ];
}
/* return=representation, and GET /v2/checkout/orders/{id}: the same order with intent, amount, payee and custom_id. */
function paypal_shape_full_order(string $orderId, string $captureId, string $amount, string $merchantId): array {
    $order = paypal_shape_minimal_capture($orderId, $captureId, $amount);
    $order['intent'] = 'CAPTURE';
    $order['purchase_units'][0]['amount'] = ['currency_code'=>'USD','value'=>$amount];
    $order['purchase_units'][0]['payee'] = ['email_address'=>'merchant@example.test','merchant_id'=>$merchantId];
    $order['purchase_units'][0]['custom_id'] = 'UP-0A1B2C3D';
    $order['purchase_units'][0]['payments']['captures'][0]['custom_id'] = 'UP-0A1B2C3D';
    return $order;
}

$minimal = paypal_shape_minimal_capture('5O190127TN364715T', '3C679366HH908993F', '49.95');
$minimalDetails = paypal_capture_details($minimal);
payment_check('minimal capture reply: order, capture, amount, currency and final flag are all read', $minimalDetails['order_id'] === '5O190127TN364715T' && $minimalDetails['capture_id'] === '3C679366HH908993F' && $minimalDetails['status'] === 'COMPLETED' && $minimalDetails['amount'] === '49.95' && $minimalDetails['currency'] === 'USD' && $minimalDetails['final_capture'] === true);
payment_check('minimal capture reply: it names no payee', $minimalDetails['merchant_id'] === '');
[, $minimalCode] = payment_capture_validate($minimalDetails, '49.95', 'USD', 'MERCHANT-123');
payment_check('minimal capture reply: a blank payee never passes the merchant check by itself', $minimalCode === 'merchant_mismatch');

$full = paypal_shape_full_order('5O190127TN364715T', '3C679366HH908993F', '49.95', 'MERCHANT-123');
[$fullShapeOk, $fullShapeCode] = payment_capture_validate(paypal_capture_details($full), '49.95', 'USD', 'MERCHANT-123');
payment_check('full capture reply (return=representation) verifies', $fullShapeOk && $fullShapeCode === 'verified');
[, $fullShapeWrong] = payment_capture_validate(paypal_capture_details(paypal_shape_full_order('5O190127TN364715T', '3C679366HH908993F', '49.95', 'SOMEONE-ELSE')), '49.95', 'USD', 'MERCHANT-123');
payment_check('full capture reply paid to another merchant is rejected', $fullShapeWrong === 'merchant_mismatch');

$completed = function_exists('paypal_capture_with_order_payee');
payment_check('a capture with no payee can be completed from the order PayPal returns', $completed);
if ($completed) {
    [$lookupOk, $lookupCode] = payment_capture_validate(paypal_capture_details(paypal_capture_with_order_payee($minimal, $full)), '49.95', 'USD', 'MERCHANT-123');
    payment_check('minimal reply + order lookup naming our merchant verifies', $lookupOk && $lookupCode === 'verified');
    [, $lookupWrong] = payment_capture_validate(paypal_capture_details(paypal_capture_with_order_payee($minimal, paypal_shape_full_order('5O190127TN364715T', '3C679366HH908993F', '49.95', 'SOMEONE-ELSE'))), '49.95', 'USD', 'MERCHANT-123');
    payment_check('minimal reply + order lookup naming another merchant is still a mismatch', $lookupWrong === 'merchant_mismatch');
    [, $lookupNone] = payment_capture_validate(paypal_capture_details(paypal_capture_with_order_payee($minimal, null)), '49.95', 'USD', 'MERCHANT-123');
    payment_check('minimal reply + no answer from PayPal is still a mismatch', $lookupNone === 'merchant_mismatch');
    [, $lookupOther] = payment_capture_validate(paypal_capture_details(paypal_capture_with_order_payee($minimal, paypal_shape_full_order('9XX99999XX999999X', '3C679366HH908993F', '49.95', 'MERCHANT-123'))), '49.95', 'USD', 'MERCHANT-123');
    payment_check('a payee is not taken from a different order', $lookupOther === 'merchant_mismatch');
    [, $lookupOtherCapture] = payment_capture_validate(paypal_capture_details(paypal_capture_with_order_payee($minimal, paypal_shape_full_order('5O190127TN364715T', '0AA00000AA000000A', '49.95', 'MERCHANT-123'))), '49.95', 'USD', 'MERCHANT-123');
    payment_check('a payee is not taken from an order that does not list this capture', $lookupOtherCapture === 'merchant_mismatch');
    $noPayeeOrder = $full; unset($noPayeeOrder['purchase_units'][0]['payee']);
    [, $lookupNoPayee] = payment_capture_validate(paypal_capture_details(paypal_capture_with_order_payee($minimal, $noPayeeOrder)), '49.95', 'USD', 'MERCHANT-123');
    payment_check('an order lookup with no payee is still a mismatch', $lookupNoPayee === 'merchant_mismatch');
    $wrongFull = paypal_shape_full_order('5O190127TN364715T', '3C679366HH908993F', '49.95', 'SOMEONE-ELSE');
    payment_check('a reply that names a payee is never overwritten by a lookup', paypal_capture_details(paypal_capture_with_order_payee($wrongFull, $full))['merchant_id'] === 'SOMEONE-ELSE');
    [, $lookupAmount] = payment_capture_validate(paypal_capture_details(paypal_capture_with_order_payee(paypal_shape_minimal_capture('5O190127TN364715T', '3C679366HH908993F', '49.94'), $full)), '49.95', 'USD', 'MERCHANT-123');
    payment_check('the amount still comes from the capture itself, not the lookup', $lookupAmount === 'amount_mismatch');
}

/* The calls themselves, against a stand-in for PayPal that answers the way PayPal documents: minimal unless the
   request carries "Prefer: return=representation". No network. */
if (function_exists('paypal_http_set')) {
    putenv('PAYPAL_CLIENT_ID=test-client-id'); putenv('PAYPAL_SECRET=test-client-secret'); putenv('PAYPAL_ENV=sandbox');
    $paypalCalls = [];
    $paypalFail = 0;
    paypal_http_set(static function (string $method, string $url, array $headers, ?string $body) use (&$paypalCalls, &$paypalFail): array {
        $path = (string)parse_url($url, PHP_URL_PATH);
        $paypalCalls[] = ['method'=>$method,'path'=>$path,'headers'=>$headers,'body'=>$body,'host'=>(string)parse_url($url, PHP_URL_HOST)];
        if ($path === '/v1/oauth2/token') return ['status'=>200,'body'=>json_encode(['access_token'=>'A21-test-token','token_type'=>'Bearer','expires_in'=>32400])];
        if ($method === 'POST' && preg_match('#^/v2/checkout/orders/([A-Z0-9]+)/capture$#', $path, $m)) {
            $wantsFull = in_array('Prefer: return=representation', $headers, true);
            return ['status'=>201,'body'=>json_encode($wantsFull ? paypal_shape_full_order($m[1], '3C679366HH908993F', '49.95', 'MERCHANT-123') : paypal_shape_minimal_capture($m[1], '3C679366HH908993F', '49.95'))];
        }
        if ($method === 'GET' && preg_match('#^/v2/checkout/orders/([A-Z0-9]+)$#', $path, $m)) {
            if ($paypalFail > 0) { $paypalFail--; return ['status'=>0,'body'=>'']; }
            if ($m[1] === 'UNKNOWNORDER0001') return ['status'=>404,'body'=>json_encode(['name'=>'RESOURCE_NOT_FOUND'])];
            return ['status'=>200,'body'=>json_encode(paypal_shape_full_order($m[1] === 'SWAPPEDORDER0001' ? 'ANOTHERORDER0001' : $m[1], '3C679366HH908993F', '49.95', 'MERCHANT-123'))];
        }
        return ['status'=>404,'body'=>'{}'];
    });
    [$capturedOk, $capturedReply] = paypal_capture_order('5O190127TN364715T', 'idem-key:capture');
    $captureCall = $paypalCalls[count($paypalCalls) - 1] ?? [];
    payment_check('the capture call asks PayPal for the full representation', in_array('Prefer: return=representation', (array)($captureCall['headers'] ?? []), true));
    payment_check('the capture call keeps its idempotency key and bearer token', in_array('PayPal-Request-Id: idem-key:capture', (array)($captureCall['headers'] ?? []), true) && in_array('Authorization: Bearer A21-test-token', (array)($captureCall['headers'] ?? []), true) && ($captureCall['method'] ?? '') === 'POST' && ($captureCall['host'] ?? '') === 'api-m.sandbox.paypal.com');
    [$capturedValid, $capturedCode] = $capturedOk && is_array($capturedReply) ? payment_capture_validate(paypal_capture_details($capturedReply), '49.95', 'USD', 'MERCHANT-123') : [false, 'capture_failed'];
    payment_check('what PayPal answers to that call passes the merchant check', $capturedValid && $capturedCode === 'verified');
    $fetched = paypal_order_fetch('5O190127TN364715T');
    $fetchCall = $paypalCalls[count($paypalCalls) - 1] ?? [];
    payment_check('the order lookup is a GET of /v2/checkout/orders/{id} and returns the payee', ($fetchCall['method'] ?? '') === 'GET' && ($fetchCall['path'] ?? '') === '/v2/checkout/orders/5O190127TN364715T' && is_array($fetched) && paypal_order_payee_merchant($fetched) === 'MERCHANT-123');
    $paypalFail = 1;
    payment_check('the order lookup tries once more when PayPal cannot be reached', is_array(paypal_order_fetch('5O190127TN364715T')));
    $paypalFail = 2;
    payment_check('the order lookup gives up after two failures', paypal_order_fetch('5O190127TN364715T') === null);
    $paypalFail = 0;
    payment_check('an unknown order, a different order in the reply, and a malformed id all give nothing', paypal_order_fetch('UNKNOWNORDER0001') === null && paypal_order_fetch('SWAPPEDORDER0001') === null && paypal_order_fetch('../../v1/oauth2/token') === null);
    paypal_http_set(null);
    putenv('PAYPAL_CLIENT_ID'); putenv('PAYPAL_SECRET'); putenv('PAYPAL_ENV');
} else {
    payment_check('the capture call asks PayPal for the full representation', false);
}

/* The capture webhook resource as PayPal documents it: no payee. The webhook hands finalize a blank merchant, and
   finalize asks PayPal for the order (tests/paypal_capture_integration_test.php settles one end to end). */
$webhookCapture = ['id'=>'WH-58D329510W468432D-8HN650336L201105X','event_type'=>'PAYMENT.CAPTURE.COMPLETED','resource_type'=>'capture','resource'=>[
    'id'=>'3C679366HH908993F','status'=>'COMPLETED','amount'=>['currency_code'=>'USD','value'=>'49.95'],'final_capture'=>true,'disbursement_mode'=>'INSTANT',
    'seller_protection'=>['status'=>'ELIGIBLE'],'custom_id'=>'UP-0A1B2C3D',
    'supplementary_data'=>['related_ids'=>['order_id'=>'5O190127TN364715T']],
    'links'=>[['href'=>'https://api.paypal.com/v2/payments/captures/3C679366HH908993F','rel'=>'self','method'=>'GET'],['href'=>'https://api.paypal.com/v2/checkout/orders/5O190127TN364715T','rel'=>'up','method'=>'GET']],
]];
$webhookDetails = paypal_webhook_capture_details($webhookCapture);
payment_check('capture webhook: order, capture, amount and currency are read from the documented resource', $webhookDetails['order_id'] === '5O190127TN364715T' && $webhookDetails['capture_id'] === '3C679366HH908993F' && $webhookDetails['amount'] === '49.95' && $webhookDetails['currency'] === 'USD' && $webhookDetails['merchant_id'] === '');
payment_check('finalize asks PayPal for the order when a capture names no payee', strpos((string)file_get_contents(__DIR__.'/../m/inc/payments.php'), 'paypal_capture_with_order_payee($capturePayload, paypal_order_fetch($providerOrderId))') !== false);

/* The refund webhook resource as PayPal documents it: its capture is named only by the "up" link. */
$refundResource = ['id'=>'1Y107995YT783435V','status'=>'COMPLETED','amount'=>['currency_code'=>'USD','value'=>'10.00'],
    'links'=>[['href'=>'https://api.paypal.com/v2/payments/refunds/1Y107995YT783435V','rel'=>'self','method'=>'GET'],['href'=>'https://api.paypal.com/v2/payments/captures/3C679366HH908993F','rel'=>'up','method'=>'GET']]];
if (function_exists('paypal_refund_capture_id')) {
    payment_check('refund webhook: the capture is read from the "up" link when related_ids is absent', paypal_refund_capture_id($refundResource) === '3C679366HH908993F');
    payment_check('refund webhook: related_ids wins when PayPal sends it', paypal_refund_capture_id($refundResource + ['supplementary_data'=>['related_ids'=>['capture_id'=>'RELATEDCAPTURE01']]]) === 'RELATEDCAPTURE01');
    payment_check('refund webhook: no capture is invented from other links', paypal_refund_capture_id(['id'=>'X','links'=>[['href'=>'https://api.paypal.com/v2/payments/refunds/1Y107995YT783435V','rel'=>'self'],['href'=>'https://api.paypal.com/v2/checkout/orders/5O190127TN364715T','rel'=>'up']]]) === '' && paypal_refund_capture_id([]) === '');
} else {
    payment_check('refund webhook: the capture is read from the "up" link when related_ids is absent', false);
}

[$refundOk, $refundCode, $refundFull] = payment_refund_validate('49.95', '0.00', '10.00', 'USD', 'USD');
payment_check('partial refund inside captured amount passes', $refundOk && $refundCode === 'verified' && !$refundFull);

[$fullOk, , $isFull] = payment_refund_validate('49.95', '10.00', '39.95', 'USD', 'USD');
payment_check('cumulative exact refund is marked full', $fullOk && $isFull);

[, $overCode] = payment_refund_validate('49.95', '10.00', '40.00', 'USD', 'USD');
payment_check('refund above captured amount is rejected', $overCode === 'refund_exceeds_capture');

[, $refundCurrencyCode] = payment_refund_validate('49.95', '0.00', '10.00', 'USD', 'CAD');
payment_check('refund currency mismatch is rejected', $refundCurrencyCode === 'refund_currency_mismatch');

[$requestValid] = financial_refund_request_validate('49.95', '10.00', '5.00', '34.95');
payment_check('financial request may use exact available balance', $requestValid);

[, $requestOverCode] = financial_refund_request_validate('49.95', '10.00', '5.00', '34.96');
payment_check('financial request accounts for other open approvals', $requestOverCode === 'financial_amount_exceeds_available');

[$differentOperators] = financial_maker_checker_validate('finance-1', 'finance-2');
payment_check('different maker and checker pass', $differentOperators);

[, $sameOperatorCode] = financial_maker_checker_validate('finance-1', 'finance-1');
payment_check('same maker and checker are rejected', $sameOperatorCode === 'maker_checker_same_operator');

payment_check('fulfillment may move paid to processing', order_transition_allowed('paid', 'processing'));
payment_check('fulfillment may move processing to shipped', order_transition_allowed('processing', 'shipped'));
payment_check('manual paid transition is blocked', !order_transition_allowed('reserved', 'paid'));
payment_check('manual refund transition is blocked', !order_transition_allowed('paid', 'refunded'));
payment_check('delivered order cannot move backward', !order_transition_allowed('delivered', 'processing'));

/* gap 11 (audit 2026-10-18): a full refund restocks only goods that are physically back */
payment_check('a refunded order that never shipped goes back to stock', payment_refund_restock_due(['status' => 'paid', 'fulfillment_stage' => 'packed']));
payment_check('a refunded order that shipped or was delivered does not, yet', !payment_refund_restock_due(['status' => 'shipped', 'fulfillment_stage' => 'shipped']) && !payment_refund_restock_due(['status' => 'delivered', 'fulfillment_stage' => 'delivered']));
payment_check('a refunded order whose return was received does', payment_refund_restock_due(['status' => 'delivered', 'fulfillment_stage' => 'returned']));

/* gap 8 (audit 2026-10-18): only a durable outcome is acknowledged to PayPal; a passing failure answers 503 so PayPal retries */
payment_check('a parked or never-settleable capture is terminal', payment_finalize_is_terminal('amount_mismatch') && payment_finalize_is_terminal('intent_already_quarantined') && payment_finalize_is_terminal('captured_after_expiry'));
payment_check('a rolled-back failure is not terminal', !payment_finalize_is_terminal('capture_commit_failed') && !payment_finalize_is_terminal('transaction_start_failed') && !payment_finalize_is_terminal('order_payment_update_failed') && !payment_finalize_is_terminal(''));
payment_check('a missing database is a passing failure, not an unknown order', !payment_finalize_is_terminal('database_unavailable'));
$webhookSrc = (string)file_get_contents(__DIR__.'/../m/paypal-webhook.php');
payment_check('the webhook retries when the database or the intent lookup fails, and acknowledges an unmatched capture only once recorded', strpos($webhookSrc, "if (empty(\$lookup['ok'])) webhook_json(['ok'=>false,'action'=>'retry'], 503);") !== false && strpos($webhookSrc, '$recorded ? 202 : 503') !== false);
$paymentsSrc = (string)file_get_contents(__DIR__.'/../m/inc/payments.php');
payment_check('the earnings reservation re-checks coverage under the balance row lock', strpos($paymentsSrc, "SELECT available FROM m_compensation_balances WHERE participant_id=? LIMIT 1 FOR UPDATE');") !== false && strpos($paymentsSrc, "if (\$points > \$covered + 0.0001) throw new RuntimeException('earnings_quote_stale');") !== false);
payment_check('the webhook answers 503 for a passing failure', strpos((string)file_get_contents(__DIR__.'/../m/paypal-webhook.php'), "webhook_json(['ok'=>false,'action'=>'retry'], 503);") !== false);

echo $fails === 0 ? "\nPAYMENT INTEGRITY PASS\n" : "\n{$fails} PAYMENT INTEGRITY FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
