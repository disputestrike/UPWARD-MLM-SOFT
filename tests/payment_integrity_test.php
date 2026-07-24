<?php
declare(strict_types=1);

require_once __DIR__.'/../m/inc/payment_integrity.php';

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

echo $fails === 0 ? "\nPAYMENT INTEGRITY PASS\n" : "\n{$fails} PAYMENT INTEGRITY FAILURE(S)\n";
exit($fails === 0 ? 0 : 1);
