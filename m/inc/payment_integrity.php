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

/* The merchant a PayPal order pays: purchase_units[0].payee.merchant_id of an order representation
   (GET /v2/checkout/orders/{id}, or a capture reply asked for with "Prefer: return=representation"). '' when absent. */
function paypal_order_payee_merchant(array $order): string {
    return trim((string)($order['purchase_units'][0]['payee']['merchant_id'] ?? ''));
}

/* PayPal's default capture reply (Prefer: return=minimal) and some capture webhooks carry no payee. This completes
   such a capture payload from the order PayPal itself returns for the same order id. Only the payee is taken, and only
   when that order has the same id and lists the same capture. Anything else returns the payload unchanged, so
   payment_capture_validate() still answers merchant_mismatch and the payment is parked for review. A payload that
   already names a payee is never touched: a wrong merchant stays a wrong merchant. */
function paypal_capture_with_order_payee(array $capturePayload, ?array $order): array {
    $details = paypal_capture_details($capturePayload);
    if ($details['merchant_id'] !== '' || $order === null) return $capturePayload;
    if ($details['order_id'] === '' || !hash_equals($details['order_id'], (string)($order['id'] ?? ''))) return $capturePayload;
    $merchant = paypal_order_payee_merchant($order);
    if ($merchant === '' || $details['capture_id'] === '') return $capturePayload;
    $listed = false;
    foreach ((array)($order['purchase_units'][0]['payments']['captures'] ?? []) as $capture) {
        if (is_array($capture) && hash_equals($details['capture_id'], (string)($capture['id'] ?? ''))) { $listed = true; break; }
    }
    if (!$listed) return $capturePayload;
    $capturePayload['purchase_units'][0]['payee']['merchant_id'] = $merchant;
    return $capturePayload;
}

/* The capture a PayPal refund belongs to. A refund webhook (PAYMENT.CAPTURE.REFUNDED) names it in
   supplementary_data.related_ids when PayPal sends that block; the documented refund resource carries only its
   links, where rel "up" is /v2/payments/captures/{capture id}. '' when neither is there. */
function paypal_refund_capture_id(array $resource): string {
    $related = trim((string)($resource['supplementary_data']['related_ids']['capture_id'] ?? ''));
    if ($related !== '') return $related;
    foreach ((array)($resource['links'] ?? []) as $link) {
        if (!is_array($link) || strtolower((string)($link['rel'] ?? '')) !== 'up') continue;
        $path = (string)parse_url((string)($link['href'] ?? ''), PHP_URL_PATH);
        if (preg_match('#^/v2/payments/captures/([A-Za-z0-9_-]{8,80})$#', $path, $m)) return $m[1];
    }
    return '';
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

/* A capture finalize that failed either left a durable record (the intent is in manual review, or the event can never
   settle: a bad order id, a mismatch) or failed for a passing reason (a deadlock, a write that did not commit) and rolled
   everything back. Only the first kind may be acknowledged to PayPal: acknowledging the second stops PayPal's retries and
   loses the capture (audit 2026-10-18, gap 8). */
/* A full refund puts the goods back into saleable stock only when they are physically back: the order never left the
   warehouse, or its return has been received. A shipped or delivered order refunded before its return arrives is
   restocked when the warehouse receives the return (audit 2026-10-18, gap 11). */
function payment_refund_restock_due(array $order): bool
{
    $stage = (string)($order['fulfillment_stage'] ?? '');
    if ($stage === 'returned') return true;
    $left = in_array((string)($order['status'] ?? ''), ['shipped', 'out_for_delivery', 'delivered'], true) || in_array($stage, ['shipped', 'out_for_delivery', 'delivered'], true);
    return !$left;
}

function payment_finalize_is_terminal(string $code): bool
{
    return in_array($code, [
        'invalid_provider_order', 'provider_order_mismatch', 'intent_not_found',
        'provider_event_conflict', 'intent_already_quarantined', 'unexpected_capture_state',
        'provider_capture_reused', 'captured_after_expiry',
        'amount_mismatch', 'capture_not_completed', 'capture_not_final', 'currency_mismatch', 'merchant_mismatch',
        'missing_provider_capture', 'missing_provider_order',
    ], true);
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
