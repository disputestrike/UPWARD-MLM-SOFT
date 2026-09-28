<?php
declare(strict_types=1);

/*
 * Paystack (card, bank, USSD and transfer payments; NGN and the other currencies the
 * merchant account supports).
 *
 * Keys come from the environment only: PAYSTACK_SECRET_KEY and PAYSTACK_PUBLIC_KEY.
 * A secret key starting sk_test_ runs in test mode, sk_live_ in live mode. Production
 * refuses test keys. Nothing here prints or logs a key.
 *
 * The HTTP layer is injectable (paystack_http_set) so tests replay recorded Paystack
 * responses and no test ever calls the network.
 */

function paystack_secret_key(): string { return trim((string)(getenv('PAYSTACK_SECRET_KEY') ?: '')); }
function paystack_public_key(): string { return trim((string)(getenv('PAYSTACK_PUBLIC_KEY') ?: '')); }
function paystack_api_base(): string { return 'https://api.paystack.co'; }

/* 'live', 'test' or 'disabled' (no or unrecognised key). */
function paystack_mode(): string
{
    $key = paystack_secret_key();
    if (str_starts_with($key, 'sk_live_')) return 'live';
    if (str_starts_with($key, 'sk_test_')) return 'test';
    return 'disabled';
}

/* Why Paystack cannot take payments right now, or '' when it can. Plain words for admin. */
function paystack_unavailable_reason(): string
{
    $mode = paystack_mode();
    if ($mode === 'disabled') return 'PAYSTACK_SECRET_KEY is not set (or is not a Paystack secret key).';
    if (paystack_public_key() === '') return 'PAYSTACK_PUBLIC_KEY is not set.';
    $public = paystack_public_key();
    if (($mode === 'live' && !str_starts_with($public, 'pk_live_')) || ($mode === 'test' && !str_starts_with($public, 'pk_test_'))) {
        return 'The public and secret keys are not from the same Paystack mode.';
    }
    if ($mode === 'test' && function_exists('app_is_production') && app_is_production()) {
        return 'Test keys are refused on the production site. Set live keys to take real payments.';
    }
    if (!function_exists('setting') || !setting('payments.paystack_enabled', false)) return 'Paystack is switched off in Payment settings.';
    return '';
}

function paystack_ready(): bool { return paystack_unavailable_reason() === ''; }

/* Currencies the admin allows for Paystack. Paystack only charges currencies enabled on the
   merchant account, so the owner lists them in Payment settings. */
function paystack_currencies(): array
{
    $raw = function_exists('setting') ? setting('payments.paystack_currencies', ['NGN']) : ['NGN'];
    $out = [];
    foreach ((array)$raw as $currency) {
        $currency = strtoupper(trim((string)$currency));
        if (in_array($currency, paystack_supported_currencies(), true)) $out[$currency] = true;
    }
    return array_keys($out);
}

function paystack_supported_currencies(): array { return ['NGN', 'USD', 'GHS', 'ZAR', 'KES', 'XOF', 'EGP']; }

/* Paystack amounts are integers in the currency's subunit (kobo, cents, pesewas). */
function paystack_minor_units($amount): ?int
{
    return function_exists('payment_minor_units') ? payment_minor_units($amount) : null;
}

/* ---- HTTP (injectable) ------------------------------------------------------------------
   The transport is callable(string $method, string $url, array $headers, ?string $body): array
   returning ['status'=>int, 'body'=>string] (status 0 on a transport failure). */
function paystack_http_set(?callable $transport): void
{
    $GLOBALS['upward_paystack_http'] = $transport;
}

function paystack_http_default(string $method, string $url, array $headers, ?string $body): array
{
    if (!function_exists('curl_init')) return ['status'=>0, 'body'=>''];
    $ch = curl_init($url);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CUSTOMREQUEST => $method,
    ];
    if ($body !== null) $options[CURLOPT_POSTFIELDS] = $body;
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($response === false) return ['status'=>0, 'body'=>''];
    return ['status'=>$status, 'body'=>(string)$response];
}

/* One Paystack API call. Returns ['ok'=>bool,'status'=>int,'data'=>array|null,'message'=>string,'raw'=>array|null]. */
function paystack_request(string $method, string $path, ?array $payload = null): array
{
    $secret = paystack_secret_key();
    if ($secret === '') return ['ok'=>false, 'status'=>0, 'data'=>null, 'message'=>'paystack_not_configured', 'raw'=>null];
    $body = null;
    if ($payload !== null) {
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($body === false) return ['ok'=>false, 'status'=>0, 'data'=>null, 'message'=>'paystack_payload_invalid', 'raw'=>null];
    }
    $headers = ['Authorization: Bearer '.$secret, 'Content-Type: application/json', 'Accept: application/json'];
    $transport = $GLOBALS['upward_paystack_http'] ?? null;
    $result = is_callable($transport)
        ? $transport($method, paystack_api_base().$path, $headers, $body)
        : paystack_http_default($method, paystack_api_base().$path, $headers, $body);
    $status = (int)($result['status'] ?? 0);
    $decoded = json_decode((string)($result['body'] ?? ''), true);
    if ($status === 0) return ['ok'=>false, 'status'=>0, 'data'=>null, 'message'=>'paystack_transport_error', 'raw'=>null];
    if (!is_array($decoded)) return ['ok'=>false, 'status'=>$status, 'data'=>null, 'message'=>'paystack_invalid_response', 'raw'=>null];
    $ok = $status >= 200 && $status < 300 && ($decoded['status'] ?? false) === true;
    $message = substr(preg_replace('/[^\w .,:\'-]/u', '', (string)($decoded['message'] ?? '')), 0, 200);
    return ['ok'=>$ok, 'status'=>$status, 'data'=>is_array($decoded['data'] ?? null) ? $decoded['data'] : null, 'message'=>$message, 'raw'=>$decoded];
}

/* Start a transaction. $amount is in major units (e.g. 45000.00 NGN). */
function paystack_initialize(string $email, $amount, string $currency, string $reference, string $callbackUrl, array $metadata = []): array
{
    $minor = paystack_minor_units($amount);
    $currency = strtoupper($currency);
    if ($minor === null || $minor <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[A-Za-z0-9.=-]{6,100}$/', $reference)) {
        return ['ok'=>false, 'message'=>'paystack_initialize_invalid'];
    }
    $response = paystack_request('POST', '/transaction/initialize', [
        'email' => $email,
        'amount' => $minor,
        'currency' => $currency,
        'reference' => $reference,
        'callback_url' => $callbackUrl,
        'metadata' => $metadata,
    ]);
    $url = (string)($response['data']['authorization_url'] ?? '');
    if (!$response['ok'] || !preg_match('~^https://[a-z0-9.-]*paystack\.(co|com)/~i', $url)) {
        return ['ok'=>false, 'message'=>$response['message'] !== '' ? $response['message'] : 'paystack_initialize_failed'];
    }
    return ['ok'=>true, 'authorization_url'=>$url, 'access_code'=>(string)($response['data']['access_code'] ?? ''), 'reference'=>(string)($response['data']['reference'] ?? $reference)];
}

/* Verify a transaction by reference. Returns ['ok'=>bool,'data'=>array|null,'message'=>string]. */
function paystack_verify(string $reference): array
{
    if (!preg_match('/^[A-Za-z0-9.=-]{6,100}$/', $reference)) return ['ok'=>false, 'data'=>null, 'message'=>'paystack_reference_invalid'];
    $response = paystack_request('GET', '/transaction/verify/'.rawurlencode($reference));
    return ['ok'=>$response['ok'] && is_array($response['data']), 'data'=>$response['data'], 'message'=>$response['message'], 'raw'=>$response['raw']];
}

/* Normalise a Paystack transaction (verify response or charge.success data). */
function paystack_transaction_details(array $data): array
{
    return [
        'id' => (string)($data['id'] ?? ''),
        'reference' => (string)($data['reference'] ?? ''),
        'status' => strtolower((string)($data['status'] ?? '')),
        'amount_minor' => is_numeric($data['amount'] ?? null) ? (int)$data['amount'] : null,
        'currency' => strtoupper((string)($data['currency'] ?? '')),
        'domain' => strtolower((string)($data['domain'] ?? '')),
        'paid_at' => (string)($data['paid_at'] ?? $data['paidAt'] ?? ''),
        'email' => strtolower((string)($data['customer']['email'] ?? '')),
        'gateway_response' => substr((string)($data['gateway_response'] ?? ''), 0, 120),
    ];
}

/* Exact checks before a Paystack charge can pay an order. Returns [bool, code]. */
function paystack_transaction_validate(array $details, string $expectedReference, $expectedAmount, string $expectedCurrency): array
{
    if ($details['status'] !== 'success') return [false, 'paystack_not_successful'];
    if ($details['reference'] === '' || !hash_equals($expectedReference, $details['reference'])) return [false, 'paystack_reference_mismatch'];
    if ($details['id'] === '' || !preg_match('/^[0-9]{1,30}$/', $details['id'])) return [false, 'paystack_transaction_id_missing'];
    $expectedMinor = paystack_minor_units($expectedAmount);
    if ($expectedMinor === null || $details['amount_minor'] === null || $expectedMinor !== $details['amount_minor']) return [false, 'amount_mismatch'];
    if ($details['currency'] === '' || $details['currency'] !== strtoupper(trim($expectedCurrency))) return [false, 'currency_mismatch'];
    $mode = paystack_mode();
    if ($details['domain'] !== '' && $mode !== 'disabled' && $details['domain'] !== $mode) return [false, 'paystack_mode_mismatch'];
    return [true, 'verified'];
}

/* Refund all or part of a transaction. $transaction is the Paystack transaction id or reference. */
function paystack_refund(string $transaction, $amount, string $currency, string $note = ''): array
{
    $minor = paystack_minor_units($amount);
    if ($minor === null || $minor <= 0 || !preg_match('/^[A-Za-z0-9.=-]{1,100}$/', $transaction)) return ['ok'=>false, 'data'=>null, 'message'=>'paystack_refund_invalid'];
    $response = paystack_request('POST', '/refund', [
        'transaction' => $transaction,
        'amount' => $minor,
        'currency' => strtoupper($currency),
        'merchant_note' => substr($note, 0, 200),
    ]);
    return ['ok'=>$response['ok'] && is_array($response['data']), 'data'=>$response['data'], 'message'=>$response['message']];
}

function paystack_fetch_refund(string $refundId): array
{
    if (!preg_match('/^[0-9]{1,30}$/', $refundId)) return ['ok'=>false, 'data'=>null, 'message'=>'paystack_refund_id_invalid'];
    $response = paystack_request('GET', '/refund/'.$refundId);
    return ['ok'=>$response['ok'] && is_array($response['data']), 'data'=>$response['data'], 'message'=>$response['message']];
}

/* x-paystack-signature is HMAC-SHA512 of the raw request body with the secret key. */
function paystack_webhook_signature_valid(string $rawBody, string $signature): bool
{
    $secret = paystack_secret_key();
    $signature = strtolower(trim($signature));
    if ($secret === '' || $rawBody === '' || !preg_match('/^[a-f0-9]{128}$/', $signature)) return false;
    return hash_equals(hash_hmac('sha512', $rawBody, $secret), $signature);
}

function paystack_callback_url(): string
{
    $base = function_exists('canonical_base_url') ? canonical_base_url() : '';
    return $base === '' ? '' : $base.'/m/paystack-callback.php';
}

function paystack_webhook_url(): string
{
    $base = function_exists('canonical_base_url') ? canonical_base_url() : '';
    return $base === '' ? '' : $base.'/m/paystack-webhook.php';
}
