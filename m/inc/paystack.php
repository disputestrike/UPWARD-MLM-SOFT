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
    $enabled = function_exists('setting') ? setting('payments.paystack_enabled', false) : false;
    if ($enabled !== true && $enabled !== 1 && $enabled !== '1') return 'Paystack is switched off in Payment settings.';
    return '';
}

function paystack_ready(): bool { return paystack_unavailable_reason() === ''; }

/* Whether a Smartship started in this country renews by itself. Only a card saved with Paystack can be charged again
   without the customer; elsewhere (PayPal, bank transfer) each renewal is reserved and the customer is emailed how to pay
   it, so no page may promise them an automatic card charge (audit 2026-10-18, gap 5). */
function smartship_renews_by_saved_card(array $country): bool
{
    $currency = strtoupper(trim((string)($country['currency'] ?? '')));
    return $currency !== '' && paystack_ready() && in_array($currency, paystack_currencies(), true);
}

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
    if (!$response['ok'] || !preg_match('~^https://([a-z0-9-]+\.)*paystack\.(co|com)/~i', $url)) {
        return ['ok'=>false, 'message'=>$response['message'] !== '' ? $response['message'] : 'paystack_initialize_failed'];
    }
    return ['ok'=>true, 'authorization_url'=>$url, 'access_code'=>(string)($response['data']['access_code'] ?? ''), 'reference'=>(string)($response['data']['reference'] ?? $reference)];
}

/* Verify a transaction by reference. Returns ['ok'=>bool,'data'=>array|null,'message'=>string,'status'=>HTTP status
   (0 when Paystack could not be reached)]. */
function paystack_verify(string $reference): array
{
    if (!preg_match('/^[A-Za-z0-9.=-]{6,100}$/', $reference)) return ['ok'=>false, 'data'=>null, 'message'=>'paystack_reference_invalid', 'status'=>400];
    $response = paystack_request('GET', '/transaction/verify/'.rawurlencode($reference));
    return ['ok'=>$response['ok'] && is_array($response['data']), 'data'=>$response['data'], 'message'=>$response['message'], 'raw'=>$response['raw'], 'status'=>(int)$response['status']];
}

/*
 * Ask Paystack about an attempt that is still open on our side, and settle it when it was in fact paid. Used before
 * an unpaid attempt is expired, and before a shopper's new attempt replaces it, so a payment whose webhook never
 * reached us is not lost and is not paid for twice (go-live audit 2026-11-12, #85 and #63).
 *   ['paid'=>true,'ref'=>order ref]  Paystack says paid and it is now the order
 *   ['review'=>true]                 Paystack says paid, and the payment is parked for a person
 *   ['pending'=>true]                Paystack still has it in progress, or could not be asked: do not close it yet
 *   []                               Paystack says it was not paid (abandoned, failed, never opened)
 */
function paystack_settle_if_paid(string $reference): array
{
    $verify = paystack_verify($reference);
    $data = is_array($verify['data'] ?? null) ? $verify['data'] : [];
    $status = strtolower((string)($data['status'] ?? ''));
    if (!$verify['ok']) {
        $http = (int)($verify['status'] ?? 0);
        /* 'unreachable' tells a caller working through a list not to wait on the same timeout for every entry */
        return ($http >= 400 && $http < 500 && $http !== 401 && $http !== 403 && $http !== 429) ? [] : ['pending'=>true, 'unreachable'=>true];
    }
    if ($status === 'success') {
        $hash = hash('sha256', (string)json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $result = payment_finalize_paystack($reference, $data, substr('verify:'.(string)($data['id'] ?? '').':'.substr($hash, 0, 16), 0, 127), 'PAYSTACK.VERIFY.SUCCESS', $hash);
        if (!empty($result['ok'])) return ['paid'=>true, 'ref'=>(string)$result['ref']];
        return !empty($result['retry']) ? ['pending'=>true] : ['review'=>true];
    }
    if (in_array($status, ['ongoing','pending','processing','queued'], true)) return ['pending'=>true];
    return [];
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
    if ($minor === null || $minor <= 0 || !preg_match('/^[A-Za-z0-9.=-]{1,100}$/', $transaction)) return ['ok'=>false, 'status'=>0, 'data'=>null, 'message'=>'paystack_refund_invalid'];
    $response = paystack_request('POST', '/refund', [
        'transaction' => $transaction,
        'amount' => $minor,
        'currency' => strtoupper($currency),
        'merchant_note' => substr($note, 0, 200),
    ]);
    return ['ok'=>$response['ok'] && is_array($response['data']), 'status'=>$response['status'], 'data'=>$response['data'], 'message'=>$response['message']];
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

/* ---- Checkout, settlement and saved cards --------------------------------------------------
   These need the order pipeline (m/inc/payments.php), loaded on first use so pages that only
   show Paystack's status do not pull it in. */

function paystack_order_pipeline(): void
{
    require_once __DIR__.'/payments.php';
}

/* Hold the stock, store the immutable intent (reference = intent ref) and start a Paystack
   transaction for the amount the provider must collect (total less any earnings part).
   Returns ['ok'=>true,'authorization_url','order_ref','reference'] or ['ok'=>false,'code']. */
function paystack_checkout_start(array $totals, array $customer, string $currency, ?array $earnings = null): array
{
    paystack_order_pipeline();
    if (!paystack_ready()) return ['ok'=>false, 'code'=>'paystack_unavailable'];
    $currency = strtoupper(trim($currency));
    if (!in_array($currency, paystack_currencies(), true)) return ['ok'=>false, 'code'=>'paystack_currency_unsupported'];
    /* one payment route per launch country (payment_method_allowed_in): a US order never goes to Paystack */
    $orderCountry = (string)($totals['country_code'] ?? '');
    if ($orderCountry !== '' && function_exists('payment_method_allowed_in') && !payment_method_allowed_in('paystack', $orderCountry)) return ['ok'=>false, 'code'=>'paystack_country_unsupported'];
    $callback = paystack_callback_url();
    if ($callback === '') return ['ok'=>false, 'code'=>'paystack_callback_unavailable'];
    $options = $earnings ? ['earnings'=>$earnings] : [];
    /* One open attempt per shopper: the attempt this session left open is closed first, so its stock is back on sale
       before this one holds the bag. If Paystack says the earlier attempt was paid after all, that payment is the
       order and no second payment starts. */
    $previousRef = (string)($_SESSION['m_open_intent'] ?? '');
    $replaced = payment_attempt_replace_previous();
    if (!empty($replaced['paid'])) return ['ok'=>false, 'code'=>'previous_attempt_paid', 'order_ref'=>(string)$replaced['paid']];
    $intent = payment_intent_create($totals, $customer, 'paystack', $currency, $options);
    if (!$intent) return ['ok'=>false, 'code'=>'intent_create_failed', 'reason'=>payment_intent_create_error()];
    $reference = (string)$intent['intent_ref'];
    payment_attempt_remember($reference);
    payment_attempt_link_successor($previousRef, $reference);
    $paysRef = strtoupper(trim((string)($totals['pays_order_ref'] ?? '')));   /* "Pay now" on a reserved order */
    $metadata = [
        'order_ref' => $paysRef !== '' ? $paysRef : (string)$intent['order_ref'],
        'intent_ref' => $reference,
        'earnings_applied' => number_format((float)($intent['earnings_amount'] ?? 0), 2, '.', ''),
        'cancel_action' => $callback.'?reference='.rawurlencode($reference),
    ];
    $started = paystack_initialize((string)$customer['email'], number_format((float)$intent['expected_amount'], 2, '.', ''), $currency, $reference, $callback, $metadata);
    if (!$started['ok']) {
        payment_intent_fail($reference, 'paystack_initialize_failed');
        return ['ok'=>false, 'code'=>(string)$started['message']];
    }
    if (!paystack_intent_attach($reference)) {
        payment_intent_fail($reference, 'paystack_attach_failed');
        return ['ok'=>false, 'code'=>'paystack_attach_failed'];
    }
    return ['ok'=>true, 'authorization_url'=>(string)$started['authorization_url'], 'order_ref'=>$paysRef !== '' ? $paysRef : (string)$intent['order_ref'], 'reference'=>$reference];
}

/* The Paystack reference is the intent ref; record it and wait for the charge. */
function paystack_intent_attach(string $reference): bool
{
    $db = orders_db();
    if (!$db || !preg_match('/^PI-[A-F0-9]{24}$/', $reference)) return false;
    $attach = mysqli_prepare($db, "UPDATE m_payment_intents SET provider_order_id=?,status='awaiting_capture' WHERE intent_ref=? AND provider='paystack' AND status='initiating' AND provider_order_id IS NULL");
    if (!$attach) return false;
    mysqli_stmt_bind_param($attach, 'ss', $reference, $reference);
    return mysqli_stmt_execute($attach) && mysqli_stmt_affected_rows($attach) === 1;
}

/* Mark the intent of a reference as failed (stock and earnings go back) when Paystack reports
   the transaction as failed or abandoned. If the money arrives after all, payment_finalize_paystack()
   takes the stock again and makes the order. */
function paystack_checkout_failed(string $reference, string $code): void
{
    paystack_order_pipeline();
    if (preg_match('/^PI-[A-F0-9]{24}$/', $reference)) payment_intent_fail($reference, substr($code, 0, 80));
}

/* Settle a successful Paystack transaction into the paid-order pipeline, exactly once.
   $data is the transaction object from /transaction/verify or a charge.success webhook.
   Returns ['ok'=>true,'ref','duplicate'] or ['ok'=>false,'code']. */
function payment_finalize_paystack(string $reference, array $data, string $eventId, string $eventType, string $payloadHash): array
{
    paystack_order_pipeline();
    $result = payment_finalize_paystack_run($reference, $data, $eventId, $eventType, $payloadHash);
    /* parked for a person: the owner and the customer are told, once (go-live audit 2026-11-12, #89) */
    if (empty($result['ok']) && empty($result['retry'])) payment_review_notify('paystack', $reference);
    return $result;
}

/* 'retry' in the answer means nothing was recorded and the same event must be sent again: the webhook answers with
   an error so Paystack resends it. That includes a database that cannot be reached and a lookup that could not run,
   which used to be answered "200, manual review" with nothing written (go-live audit 2026-11-12, #85). */
function payment_finalize_paystack_run(string $reference, array $data, string $eventId, string $eventType, string $payloadHash): array
{
    $db = orders_db();
    if (!preg_match('/^[A-Za-z0-9.=-]{6,100}$/', $reference)) return ['ok'=>false, 'code'=>'invalid_reference'];
    if (!$db) return ['ok'=>false, 'code'=>'database_unavailable', 'retry'=>true];
    $details = paystack_transaction_details($data);
    $eventDetails = [
        'order_id' => $reference,
        'capture_id' => $details['id'],
        'amount' => $details['amount_minor'] === null ? '' : number_format($details['amount_minor'] / 100, 2, '.', ''),
        'currency' => $details['currency'],
    ];
    /* "could not look" is not "no such checkout" */
    $found = payment_intent_lookup($db, $reference, 'paystack');
    if (empty($found['ok'])) return ['ok'=>false, 'code'=>'intent_lookup_failed', 'retry'=>true];
    if (!mysqli_begin_transaction($db)) return ['ok'=>false, 'code'=>'transaction_start_failed', 'retry'=>true];
    try {
        $intent = $found['row'] ? payment_intent_load($db, $reference, true, 'paystack') : null;
        if ($found['row'] && !$intent) throw new RuntimeException('intent_lock_failed');
        if (!$intent) {
            mysqli_rollback($db);
            if (!payment_record_unmatched_event($eventId, $eventType, $eventDetails, $payloadHash, 'intent_not_found', 'paystack')) return ['ok'=>false, 'code'=>'event_record_failed', 'retry'=>true];
            if ($details['status'] === 'success' && function_exists('owner_alert')) {
                @owner_alert('payment-unmatched:'.$reference, 'Payment to review: Paystack reference '.$reference,
                    'Paystack reports a successful payment'.($eventDetails['amount'] !== '' ? ' of '.$eventDetails['amount'].' '.$eventDetails['currency'] : '').' with reference '.$reference.', and no checkout on this site has that reference.'
                    ."\n\nIt is recorded in Admin > Payments to review. Look it up in the Paystack dashboard, then refund it or match it to an order.", '/m/admin/payment-review.php');
            }
            return ['ok'=>false, 'code'=>'intent_not_found'];
        }
        $intentId = (int)$intent['id'];
        $event = payment_event_insert_safe($db, $eventId, $eventType, $eventDetails, $payloadHash, 'paystack');
        if ($intent['status'] === 'captured') {
            if ($event['inserted']) payment_event_finish($db, (int)$event['id'], 'duplicate', 'already_captured');
            mysqli_commit($db);
            return ['ok'=>true, 'ref'=>(string)$intent['order_ref'], 'duplicate'=>true];
        }
        $quarantine = static function (string $code) use ($db, $intentId, $event): array {
            $stmt = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code=? WHERE id=? AND status<>'captured'");
            mysqli_stmt_bind_param($stmt, 'si', $code, $intentId);
            if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('paystack_quarantine_failed');
            if ($event['inserted']) payment_event_finish($db, (int)$event['id'], 'manual_review', $code);
            if (!mysqli_commit($db)) throw new RuntimeException('paystack_quarantine_commit_failed');
            return ['ok'=>false, 'code'=>$code];
        };
        if ($event['conflict']) return $quarantine('provider_event_conflict');
        if (!$event['inserted']) {
            mysqli_commit($db);
            return ['ok'=>false, 'code'=>'event_already_recorded'];
        }
        if ($intent['status'] === 'manual_review') {
            payment_event_finish($db, (int)$event['id'], 'manual_review', 'intent_already_quarantined');
            mysqli_commit($db);
            return ['ok'=>false, 'code'=>'intent_already_quarantined'];
        }
        [$valid, $code] = paystack_transaction_validate($details, $reference, (string)$intent['expected_amount'], (string)$intent['currency']);
        $stateReason = 'verified_paystack';
        if ($intent['status'] !== 'awaiting_capture') {
            /* The checkout was closed (it expired, or the shopper started again) and its stock went back on sale, and
               the money has arrived all the same. It becomes the order when the products are still in stock and the
               shopper has not paid again since; otherwise it is parked for a person, never dropped (#63). */
            if ($intent['status'] !== 'failed' || !$valid) return $quarantine($valid ? 'paid_after_intent_closed' : $code);
            if (payment_attempt_successor_paid($db, $intent)) return $quarantine('paid_twice_after_retry');
            if (pack_payment_not_first($intent)) return $quarantine('paid_after_another_pack');
            if (earnings_payment_for($db, (string)$intent['order_ref'], true)) return $quarantine('paid_after_intent_closed');   /* its earnings part was given back */
            if (!inventory_rehold_intent($db, $intentId)) return $quarantine('paid_after_intent_closed');
            $reopen = mysqli_prepare($db, "UPDATE m_payment_intents SET status='awaiting_capture',failure_code='' WHERE id=? AND status='failed'");
            mysqli_stmt_bind_param($reopen, 'i', $intentId);
            if (!mysqli_stmt_execute($reopen) || mysqli_stmt_affected_rows($reopen) !== 1) throw new RuntimeException('paystack_reopen_failed');
            $intent['status'] = 'awaiting_capture';
            $stateReason = 'verified_paystack_late';
        }
        if (!$valid) return $quarantine($code);
        if (pack_payment_not_first($intent)) return $quarantine('paid_after_another_pack');   /* Starter and Personal are a first pack, once (plan_shop.php) */
        /* "Pay now" on a reserved order: the order must still be open, or the money waits for a person */
        $snapshot = json_decode((string)$intent['cart_snapshot'], true);
        $paysRef = is_array($snapshot) ? (string)($snapshot['pays_order_ref'] ?? '') : '';
        if ($paysRef !== '' && !payment_reserved_order_open($db, $paysRef, true)) return $quarantine('reserved_order_not_payable');
        $owner = mysqli_prepare($db, "SELECT id FROM m_payment_intents WHERE provider='paystack' AND provider_capture_id=? AND id<>? LIMIT 1 FOR UPDATE");
        mysqli_stmt_bind_param($owner, 'si', $details['id'], $intentId);
        if (!mysqli_stmt_execute($owner)) throw new RuntimeException('paystack_capture_owner_lookup_failed');
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($owner))) return $quarantine('provider_capture_reused');

        $paymentEventId = (int)$event['id'];
        $settled = payment_intent_settle_tx($db, $intent, [
            'provider' => 'paystack',
            'captured' => number_format($details['amount_minor'] / 100, 2, '.', ''),
            'capture_id' => $details['id'],
            'provider_transaction_id' => $details['id'],
            'payment_reference' => $reference,
            'payment_event_id' => $paymentEventId,
            'state_reason' => $stateReason,
        ]);
        payment_event_finish($db, $paymentEventId, 'processed', $stateReason);
        if (!mysqli_commit($db)) throw new RuntimeException('paystack_commit_failed');
    } catch (Throwable $error) {
        @mysqli_rollback($db);
        /* Nothing was written; the same event may be processed again. */
        return ['ok'=>false, 'code'=>$error->getMessage(), 'retry'=>true];
    }
    $customer = $settled['customer'];
    paystack_store_authorization($db, $data, (string)($customer['email'] ?? ''), (string)($customer['user_id'] ?? ''), (string)($customer['purchaser_person_ref'] ?? ''), (string)$settled['order']['ref']);
    payment_after_settle($settled['order_input'], $settled['order'], $settled['cart'], !empty($settled['existing']));
    return ['ok'=>true, 'ref'=>(string)$settled['order']['ref'], 'duplicate'=>false];
}

/* Keep a reusable card authorisation for later Smartship charges. Only reusable card
   authorisations are kept; the code itself is never shown anywhere. */
function paystack_store_authorization(mysqli $db, array $data, string $email, string $userId, string $personRef, string $orderRef): bool
{
    $auth = is_array($data['authorization'] ?? null) ? $data['authorization'] : [];
    $code = (string)($auth['authorization_code'] ?? '');
    $email = strtolower(trim($email));
    if ($code === '' || !preg_match('/^AUTH_[A-Za-z0-9]{4,110}$/', $code) || empty($auth['reusable']) || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $signature = substr((string)preg_replace('/[^A-Za-z0-9_]/', '', (string)($auth['signature'] ?? '')), 0, 120);
    $cardType = substr(trim((string)($auth['card_type'] ?? $auth['brand'] ?? '')), 0, 40);
    $bank = substr(trim((string)($auth['bank'] ?? '')), 0, 120);
    $last4 = substr((string)preg_replace('/[^0-9]/', '', (string)($auth['last4'] ?? '')), 0, 4);
    $expMonth = substr((string)preg_replace('/[^0-9]/', '', (string)($auth['exp_month'] ?? '')), 0, 2);
    $expYear = substr((string)preg_replace('/[^0-9]/', '', (string)($auth['exp_year'] ?? '')), 0, 4);
    $channel = substr(trim((string)($auth['channel'] ?? $data['channel'] ?? '')), 0, 40);
    $currency = strtoupper(substr((string)($data['currency'] ?? ''), 0, 3));
    $userId = substr($userId, 0, 110);
    $personRef = substr($personRef, 0, 40);
    $stmt = mysqli_prepare($db, "INSERT INTO m_payment_authorizations
        (provider,email,user_id,person_ref,authorization_code,signature,card_type,bank,last4,exp_month,exp_year,channel,currency,reusable,status,source_order_ref,last_used_at)
        VALUES ('paystack',?,?,?,?,?,?,?,?,?,?,?,?,1,'active',?,NOW())
        ON DUPLICATE KEY UPDATE user_id=IF(VALUES(user_id)<>'',VALUES(user_id),user_id),person_ref=IF(VALUES(person_ref)<>'',VALUES(person_ref),person_ref),
          status='active',reusable=1,last_used_at=NOW()");
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 'sssssssssssss', $email, $userId, $personRef, $code, $signature, $cardType, $bank, $last4, $expMonth, $expYear, $channel, $currency, $orderRef);
    return mysqli_stmt_execute($stmt);
}

/* The newest active reusable authorisation saved under this signed-in account (customer user id
   or the Brand Partner's member ID). Never looked up by email alone: anyone can type an email at
   checkout, so an email match must not reach someone else's card. The code is never shown;
   card_type/last4/expiry are safe to display. */
function paystack_authorization_for(mysqli $db, string $email, string $userId = ''): ?array
{
    $userId = trim($userId);
    if ($userId === '') return null;
    $stmt = mysqli_prepare($db, "SELECT * FROM m_payment_authorizations WHERE provider='paystack' AND user_id=? AND status='active' AND reusable=1 ORDER BY last_used_at DESC,id DESC LIMIT 1");
    if ($stmt) mysqli_stmt_bind_param($stmt, 's', $userId);
    if (!$stmt || !mysqli_stmt_execute($stmt)) return null;
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
    if ($row && $row['exp_year'] !== '' && $row['exp_month'] !== '' && (int)$row['exp_year'] * 100 + (int)$row['exp_month'] < (int)date('Ym')) return null;
    return $row;
}

/* Charge a stored authorisation (Paystack /transaction/charge_authorization). $amount is in
   major units; $reference must be new and unique. Returns ['ok'=>bool,'status'=>string,
   'data'=>array|null,'message'=>string]; ok means Paystack reports the charge successful. */
function paystack_charge_authorization(string $authorizationCode, string $email, $amount, string $currency, string $reference, array $metadata = []): array
{
    $minor = paystack_minor_units($amount);
    $currency = strtoupper(trim($currency));
    if (!paystack_ready()) return ['ok'=>false, 'status'=>'unavailable', 'data'=>null, 'message'=>paystack_unavailable_reason(), 'http_status'=>0];
    if ($minor === null || $minor <= 0 || !preg_match('/^AUTH_[A-Za-z0-9]{4,110}$/', $authorizationCode) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[A-Za-z0-9.=-]{6,100}$/', $reference)) {
        return ['ok'=>false, 'status'=>'invalid', 'data'=>null, 'message'=>'paystack_charge_invalid', 'http_status'=>0];
    }
    $response = paystack_request('POST', '/transaction/charge_authorization', [
        'authorization_code' => $authorizationCode,
        'email' => strtolower($email),
        'amount' => $minor,
        'currency' => $currency,
        'reference' => $reference,
        'metadata' => $metadata,
    ]);
    $status = strtolower((string)($response['data']['status'] ?? ''));
    /* No transaction status in the reply: a 4xx is a refusal (nothing charged); a timeout or a 5xx
       is unknown, because the charge may have gone through, so the checkout stays open for the
       webhook instead of being failed and retried. */
    if ($status === '') $status = ((int)$response['status'] >= 400 && (int)$response['status'] < 500) ? 'failed' : 'unknown';
    return ['ok'=>$response['ok'] && $status === 'success', 'status'=>$status, 'data'=>$response['data'], 'message'=>$response['message'], 'http_status'=>$response['status']];
}

/* A complete order paid with the customer's saved card (Smartship and repeat orders): hold
   stock, charge the stored authorisation, settle through the paid-order pipeline.
   Returns ['ok'=>true,'ref'] or ['ok'=>false,'code','order_ref']. */
function paystack_pay_with_saved_authorization(array $totals, array $customer, string $currency): array
{
    paystack_order_pipeline();
    $db = orders_db();
    if (!$db || !paystack_ready()) return ['ok'=>false, 'code'=>'paystack_unavailable', 'order_ref'=>''];
    $authorization = paystack_authorization_for($db, (string)($customer['email'] ?? ''), (string)($customer['user_id'] ?? ''));
    if (!$authorization) return ['ok'=>false, 'code'=>'no_saved_card', 'order_ref'=>''];
    $intent = payment_intent_create($totals, $customer, 'paystack', $currency, ['no_hold_limit'=>true]);   /* charged at once, not an unpaid hold */
    if (!$intent) return ['ok'=>false, 'code'=>'intent_create_failed', 'order_ref'=>''];
    $reference = (string)$intent['intent_ref'];
    if (!paystack_intent_attach($reference)) {
        payment_intent_fail($reference, 'paystack_attach_failed');
        return ['ok'=>false, 'code'=>'paystack_attach_failed', 'order_ref'=>(string)$intent['order_ref']];
    }
    $charge = paystack_charge_authorization((string)$authorization['authorization_code'], (string)$authorization['email'], number_format((float)$intent['expected_amount'], 2, '.', ''), (string)$intent['currency'], $reference, ['order_ref'=>(string)$intent['order_ref'], 'intent_ref'=>$reference, 'saved_card'=>true]);
    if (!$charge['ok'] || !is_array($charge['data'])) {
        $status = (string)$charge['status'];
        $http = (int)($charge['http_status'] ?? 0);
        /* A definite decline releases the stock now; an unknown outcome waits for the webhook
           or the intent's expiry so a charge that did go through can still settle. */
        if (in_array($status, ['failed','invalid','unavailable'], true) || ($http >= 400 && $http < 500)) payment_intent_fail($reference, 'paystack_charge_'.$status);
        return ['ok'=>false, 'code'=>'paystack_charge_'.$status, 'order_ref'=>(string)$intent['order_ref']];
    }
    $hash = hash('sha256', (string)json_encode($charge['data'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    $result = payment_finalize_paystack($reference, $charge['data'], 'charge:'.(string)($charge['data']['id'] ?? $reference), 'PAYSTACK.CHARGE_AUTHORIZATION.SUCCESS', $hash);
    $mark = mysqli_prepare($db, 'UPDATE m_payment_authorizations SET last_used_at=NOW() WHERE id=?');
    if ($mark) {
        $authId = (int)$authorization['id'];
        mysqli_stmt_bind_param($mark, 'i', $authId);
        @mysqli_stmt_execute($mark);
    }
    return $result['ok'] ? ['ok'=>true, 'ref'=>(string)$result['ref']] : ['ok'=>false, 'code'=>(string)$result['code'], 'order_ref'=>(string)$intent['order_ref']];
}

/* Paystack refund webhooks. A refund is projected onto the order when Paystack accepts it
   (the money leaves the Paystack balance then). These events confirm or contradict that: a
   processed refund matching an executed refund is noted; a failed one, or a refund made
   outside the two-person flow (for example from the Paystack dashboard), goes to manual review. */
function paystack_reconcile_refund_event(string $event, array $data, string $payloadHash): array
{
    paystack_order_pipeline();
    $db = orders_db();
    if (!$db) return ['ok'=>false, 'action'=>'retry'];
    $reference = substr((string)($data['transaction_reference'] ?? ($data['transaction']['reference'] ?? '')), 0, 100);
    $refundId = substr((string)($data['id'] ?? ''), 0, 40);
    $amountMinor = is_numeric($data['amount'] ?? null) ? (int)$data['amount'] : null;
    $currency = strtoupper(substr((string)($data['currency'] ?? ''), 0, 3));
    $amount = $amountMinor === null ? '' : number_format($amountMinor / 100, 2, '.', '');
    $eventId = substr($event.':'.($refundId !== '' ? $refundId : $reference.':'.$amount).':'.substr($payloadHash, 0, 16), 0, 127);
    $details = ['order_id'=>$reference, 'capture_id'=>$refundId, 'amount'=>$amount, 'currency'=>$currency];
    if (!mysqli_begin_transaction($db)) return ['ok'=>false, 'action'=>'retry'];
    try {
        $recorded = payment_event_insert_safe($db, $eventId, strtoupper('PAYSTACK.'.$event), $details, $payloadHash, 'paystack');
        if ($recorded['conflict'] || !$recorded['inserted']) {
            mysqli_commit($db);
            return ['ok'=>true, 'action'=>'duplicate'];
        }
        $orderStmt = mysqli_prepare($db, "SELECT ref FROM m_orders WHERE payment_provider='paystack' AND payment_reference=? LIMIT 1");
        mysqli_stmt_bind_param($orderStmt, 's', $reference);
        mysqli_stmt_execute($orderStmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));
        if (!$order) {
            payment_event_finish($db, (int)$recorded['id'], 'manual_review', 'refund_order_not_found');
            mysqli_commit($db);
            return ['ok'=>true, 'action'=>'manual_review'];
        }
        $orderRef = (string)$order['ref'];
        $match = null;
        $actions = mysqli_prepare($db, "SELECT id,provider_ref,provider_amount,status FROM m_financial_actions WHERE order_ref=? AND refund_channel='paystack' AND status IN ('executed','executing','manual_review') ORDER BY id FOR UPDATE");
        mysqli_stmt_bind_param($actions, 's', $orderRef);
        mysqli_stmt_execute($actions);
        $rows = mysqli_stmt_get_result($actions);
        while ($row = mysqli_fetch_assoc($rows)) {
            if ($refundId !== '' && hash_equals((string)$row['provider_ref'], $refundId)) { $match = $row; break; }
            /* By amount only for a refund still executing with no Paystack id yet; otherwise an
               out-of-band dashboard refund of the same amount would be hidden. */
            if ($match === null && $amountMinor !== null && (string)$row['provider_ref'] === '' && (string)$row['status'] === 'executing'
                && payment_minor_units((string)$row['provider_amount']) === $amountMinor) $match = $row;
        }
        if ($event === 'refund.failed') {
            if ($match) {
                $matchId = (int)$match['id'];
                $flag = mysqli_prepare($db, "UPDATE m_financial_actions SET status='manual_review',execution_error='paystack_refund_failed: Paystack reports this refund failed after the order was reconciled as refunded.',row_version=row_version+1 WHERE id=?");
                mysqli_stmt_bind_param($flag, 'i', $matchId);
                mysqli_stmt_execute($flag);
            }
            payment_event_finish($db, (int)$recorded['id'], 'manual_review', 'paystack_refund_failed');
            mysqli_commit($db);
            return ['ok'=>true, 'action'=>'manual_review', 'ref'=>$orderRef];
        }
        if (!$match) {
            payment_event_finish($db, (int)$recorded['id'], 'manual_review', 'refund_outside_two_person_flow');
            mysqli_commit($db);
            return ['ok'=>true, 'action'=>'manual_review', 'ref'=>$orderRef];
        }
        payment_event_finish($db, (int)$recorded['id'], 'processed', $event === 'refund.processed' ? 'refund_settled' : 'refund_in_progress');
        mysqli_commit($db);
        return ['ok'=>true, 'action'=>'noted', 'ref'=>$orderRef];
    } catch (Throwable $error) {
        @mysqli_rollback($db);
        return ['ok'=>false, 'action'=>'retry'];
    }
}
