<?php
declare(strict_types=1);

require_once __DIR__.'/../m/inc/payment_integrity.php';
require_once __DIR__.'/../m/inc/orders.php';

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
