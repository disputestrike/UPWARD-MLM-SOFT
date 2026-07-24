<?php
declare(strict_types=1);

/* Pure payment-integrity helpers. Kept free of sessions, DB, and network calls
   so exact money/currency/merchant rules are independently unit-testable. */

function payment_minor_units($value): ?int {
    if (is_int($value)) return $value * 100;
    if (is_float($value)) $value = number_format($value, 2, '.', '');
    $value = trim((string)$value);
    if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) return null;
    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
    $fraction = str_pad($fraction, 2, '0');
    if (strlen($whole) > 12) return null;
    return ((int)$whole * 100) + (int)substr($fraction, 0, 2);
}

function paypal_capture_details(array $payload): array {
    $unit = $payload['purchase_units'][0] ?? [];
    $capture = $unit['payments']['captures'][0] ?? [];
    return [
        'order_id' => (string)($payload['id'] ?? ''),
        'capture_id' => (string)($capture['id'] ?? ''),
        'status' => strtoupper((string)($capture['status'] ?? $payload['status'] ?? '')),
        'amount' => (string)($capture['amount']['value'] ?? ''),
        'currency' => strtoupper((string)($capture['amount']['currency_code'] ?? '')),
        'merchant_id' => (string)($unit['payee']['merchant_id'] ?? ''),
        'final_capture' => !array_key_exists('final_capture', $capture) || $capture['final_capture'] === true,
    ];
}

function paypal_webhook_capture_details(array $event): array {
    $resource = $event['resource'] ?? [];
    return [
        'order_id' => (string)($resource['supplementary_data']['related_ids']['order_id'] ?? ''),
        'capture_id' => (string)($resource['id'] ?? ''),
        'status' => strtoupper((string)($resource['status'] ?? '')),
        'amount' => (string)($resource['amount']['value'] ?? ''),
        'currency' => strtoupper((string)($resource['amount']['currency_code'] ?? '')),
        'merchant_id' => (string)($resource['payee']['merchant_id'] ?? ''),
        'final_capture' => !array_key_exists('final_capture', $resource) || $resource['final_capture'] === true,
    ];
}

function payment_capture_validate(
    array $details,
    $expectedAmount,
    string $expectedCurrency,
    string $expectedMerchantId
): array {
    if (($details['status'] ?? '') !== 'COMPLETED') return [false, 'capture_not_completed'];
    if (trim((string)($details['order_id'] ?? '')) === '') return [false, 'missing_provider_order'];
    if (trim((string)($details['capture_id'] ?? '')) === '') return [false, 'missing_provider_capture'];
    if (($details['final_capture'] ?? false) !== true) return [false, 'capture_not_final'];

    $expectedMinor = payment_minor_units($expectedAmount);
    $capturedMinor = payment_minor_units($details['amount'] ?? '');
    if ($expectedMinor === null || $capturedMinor === null || $expectedMinor !== $capturedMinor) {
        return [false, 'amount_mismatch'];
    }

    $currency = strtoupper(trim((string)($details['currency'] ?? '')));
    if ($currency === '' || $currency !== strtoupper(trim($expectedCurrency))) {
        return [false, 'currency_mismatch'];
    }

    $merchant = trim((string)($details['merchant_id'] ?? ''));
    if ($expectedMerchantId === '' || !hash_equals($expectedMerchantId, $merchant)) {
        return [false, 'merchant_mismatch'];
    }

    return [true, 'verified'];
}

function payment_refund_validate(
    $capturedAmount,
    $alreadyRefunded,
    $newRefund,
    string $orderCurrency,
    string $refundCurrency
): array {
    $captured = payment_minor_units($capturedAmount);
    $refunded = payment_minor_units($alreadyRefunded);
    $incoming = payment_minor_units($newRefund);
    if ($captured === null || $refunded === null || $incoming === null || $incoming <= 0) {
        return [false, 'refund_amount_invalid', false];
    }
    if (strtoupper(trim($orderCurrency)) !== strtoupper(trim($refundCurrency))) {
        return [false, 'refund_currency_mismatch', false];
    }
    if ($refunded + $incoming > $captured) {
        return [false, 'refund_exceeds_capture', false];
    }
    return [true, 'verified', $refunded + $incoming === $captured];
}

function financial_refund_request_validate(
    $capturedAmount,
    $alreadyRefunded,
    $openRequests,
    $requestedAmount
): array {
    $captured = payment_minor_units($capturedAmount);
    $refunded = payment_minor_units($alreadyRefunded);
    $open = payment_minor_units($openRequests);
    $requested = payment_minor_units($requestedAmount);
    if ($captured === null || $refunded === null || $open === null ||
        $requested === null || $requested <= 0) {
        return [false, 'financial_amount_invalid'];
    }
    if ($requested > ($captured - $refunded - $open)) {
        return [false, 'financial_amount_exceeds_available'];
    }
    return [true, 'verified'];
}

function financial_maker_checker_validate(string $requestedBy, string $decidedBy): array {
    $requestedBy = trim($requestedBy);
    $decidedBy = trim($decidedBy);
    if ($requestedBy === '' || $decidedBy === '') return [false, 'operator_identity_missing'];
    if (hash_equals($requestedBy, $decidedBy)) return [false, 'maker_checker_same_operator'];
    return [true, 'verified'];
}
