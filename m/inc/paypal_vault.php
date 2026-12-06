<?php
declare(strict_types=1);

/*
 * PayPal saved payments (Vault v3 payment tokens): how a United States Smartship renews.
 *
 *   paypal_vault_ready()           PayPal takes payments in dollars and the owner's "Check PayPal saved payments" (Admin >
 *                                  Payment settings) passed for the keys in use now. A switch from sandbox to live keys, or
 *                                  to another app, needs a new check. Until then the United States sees one-time only.
 *   paypal_vault_probe()           that check: asks PayPal for a setup token, which only an app with Vault can create
 *   paypal_store_vault()           keeps the vault id PayPal returns when a Smartship bag is paid with PayPal
 *   paypal_vault_for()             the saved PayPal of a signed-in account (never looked up by email)
 *   paypal_pay_with_saved_vault()  a renewal: one Orders v2 CAPTURE order paid by the vault id, settled like any capture
 *   paypal_vault_claim_capture()   the capture webhook of a renewal whose create call timed out
 *   paypal_vault_webhook()         VAULT.PAYMENT-TOKEN.CREATED and VAULT.PAYMENT-TOKEN.DELETED
 *
 * Every PayPal call goes through paypal_http() (m/inc/pay.php), so tests replay PayPal's replies and never reach the
 * network. Field names follow PayPal's "save PayPal during purchase" (Orders v2) and setup-token (Vault v3) guides and
 * still need one sandbox run with a Vault-enabled app before live use. The vault id is never shown to anyone.
 */
require_once __DIR__.'/pay.php';
require_once __DIR__.'/payments.php';

/* The first 16 hex characters of a hash of the client id: enough to tell one PayPal app from another, nothing more. */
function paypal_vault_client_hash(): string
{
    return substr(hash('sha256', (string)paypal_client_id()), 0, 16);
}

/* The saved check (['at','env','client']), or null when none was ever saved. */
function paypal_vault_verified(): ?array
{
    $saved = function_exists('setting') ? setting('payments.paypal_vault_verified', null) : null;
    return (is_array($saved) && !empty($saved['at'])) ? $saved : null;
}

/* 'current' (the check passed for the keys in use now), 'stale' (it passed for other keys or the other mode) or 'none'. */
function paypal_vault_check_state(): string
{
    $saved = paypal_vault_verified();
    if (!$saved) return 'none';
    $sameEnv = hash_equals((string)paypal_env(), (string)($saved['env'] ?? ''));
    $sameClient = paypal_client_id() !== '' && hash_equals(paypal_vault_client_hash(), (string)($saved['client'] ?? ''));
    return ($sameEnv && $sameClient) ? 'current' : 'stale';
}

function paypal_vault_ready(): bool
{
    if (!function_exists('payment_release_ready') || !payment_release_ready() || !paypal_ready() || paypal_currency() !== 'USD') return false;
    return paypal_vault_check_state() === 'current';
}

/* Ask PayPal whether this app may save PayPal accounts: POST /v3/vault/setup-tokens. A setup token nobody approves expires
   by itself and charges nothing. A 2xx reply with an id saves the check for these keys; anything else saves nothing and
   returns PayPal's error name. Returns ['ok','error','message']. */
function paypal_vault_probe(mysqli $db, string $operator): array
{
    if (!paypal_ready()) return ['ok'=>false, 'error'=>'NOT_CONFIGURED', 'message'=>'PAYPAL_CLIENT_ID and PAYPAL_SECRET are not both set.'];
    $token = paypal_token();
    if ($token === '') return ['ok'=>false, 'error'=>'AUTHENTICATION_FAILURE', 'message'=>'PayPal did not accept the keys, so nothing was checked.'];
    $back = rtrim((string)app_url(), '/').'/m/account.php';
    $body = json_encode(['payment_source'=>['paypal'=>['usage_type'=>'MERCHANT', 'experience_context'=>['return_url'=>$back, 'cancel_url'=>$back]]]], JSON_UNESCAPED_SLASHES);
    $reply = paypal_http('POST', paypal_api_base().'/v3/vault/setup-tokens',
        ['Content-Type: application/json', 'Authorization: Bearer '.$token, 'PayPal-Request-Id: '.bin2hex(random_bytes(16))], (string)$body, 25);
    $json = json_decode($reply['body'], true);
    if ($reply['status'] >= 200 && $reply['status'] < 300 && is_array($json) && !empty($json['id'])) {
        $record = ['at'=>gmdate('c'), 'env'=>(string)paypal_env(), 'client'=>paypal_vault_client_hash()];
        setting_save($db, 'payments.paypal_vault_verified', $record, $operator, 'PayPal saved payments check passed');
        return ['ok'=>true, 'error'=>'', 'message'=>'PayPal saved payments check passed ('.$record['env'].' keys). Smartship can now be offered in the United States.'];
    }
    $name = is_array($json) ? substr((string)preg_replace('/[^A-Z0-9_]/', '', strtoupper((string)($json['name'] ?? ''))), 0, 60) : '';
    if ($name === '') $name = $reply['status'] === 0 ? 'NO_RESPONSE' : 'HTTP_'.$reply['status'];
    return ['ok'=>false, 'error'=>$name, 'message'=>'PayPal refused the check ('.$name.'). Nothing was saved. Ask PayPal to enable Vault (save payment methods) on this app, then check again.'];
}

/* The vault PayPal reports in an order or capture reply (payment_source.paypal.attributes.vault), only when its status is
   VAULTED: ['id','customer_id'], else null. */
function paypal_vault_from_payload(array $payload): ?array
{
    $vault = $payload['payment_source']['paypal']['attributes']['vault'] ?? null;
    if (!is_array($vault)) return null;
    $id = (string)($vault['id'] ?? '');
    if (strtoupper((string)($vault['status'] ?? '')) !== 'VAULTED' || !preg_match('/^[A-Za-z0-9_-]{4,110}$/', $id)) return null;
    $customerId = substr((string)preg_replace('/[^A-Za-z0-9_-]/', '', (string)($vault['customer']['id'] ?? '')), 0, 120);
    return ['id'=>$id, 'customer_id'=>$customerId];
}

/* Keep the saved PayPal of a paid Smartship order, the same way paystack_store_authorization() keeps a card: provider
   'paypal', the vault id as the authorization code, PayPal's customer id as the signature. Only for a signed-in buyer
   (user_id), so it can only ever be used for that account. */
function paypal_store_vault(mysqli $db, array $capturePayload, array $customer, string $orderRef): bool
{
    $vault = paypal_vault_from_payload($capturePayload);
    $userId = substr(trim((string)($customer['user_id'] ?? '')), 0, 110);
    $email = strtolower(trim((string)($customer['email'] ?? '')));
    if (!$vault || $userId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $personRef = substr((string)($customer['purchaser_person_ref'] ?? ''), 0, 40);
    $orderRef = substr($orderRef, 0, 24);
    $stmt = mysqli_prepare($db, "INSERT INTO m_payment_authorizations
        (provider,email,user_id,person_ref,authorization_code,signature,channel,currency,reusable,status,source_order_ref,last_used_at)
        VALUES ('paypal',?,?,?,?,?,'paypal','USD',1,'active',?,NOW())
        ON DUPLICATE KEY UPDATE user_id=IF(VALUES(user_id)<>'',VALUES(user_id),user_id),person_ref=IF(VALUES(person_ref)<>'',VALUES(person_ref),person_ref),
          status='active',reusable=1,last_used_at=NOW()");
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 'ssssss', $email, $userId, $personRef, $vault['id'], $vault['customer_id'], $orderRef);
    return mysqli_stmt_execute($stmt);
}

/* The newest active saved PayPal of this signed-in account, or null. Never looked up by email: anyone can type an email. */
function paypal_vault_for(mysqli $db, string $userId): ?array
{
    $userId = trim($userId);
    if ($userId === '') return null;
    $stmt = mysqli_prepare($db, "SELECT * FROM m_payment_authorizations WHERE provider='paypal' AND user_id=? AND status='active' AND reusable=1 ORDER BY last_used_at DESC,id DESC LIMIT 1");
    if (!$stmt) return null;
    mysqli_stmt_bind_param($stmt, 's', $userId);
    if (!mysqli_stmt_execute($stmt)) return null;
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

/*
 * A Smartship renewal paid with the customer's saved PayPal. The same contract as paystack_pay_with_saved_authorization():
 *   ['ok'=>true,'code'=>'paid','ref','order_ref']   captured and settled
 *   ['ok'=>false,'code','order_ref'=>'']            nothing was charged (no saved PayPal, a definite refusal)
 *   ['ok'=>false,'code','order_ref'=>REF]           the result is not known yet (a timeout, a 5xx, a pending capture) or the
 *                                                   payment waits for a person; smartship_run_one() then waits and never
 *                                                   charges again for that renewal
 * The intent ref goes to PayPal as custom_id, so a capture webhook can still find this renewal when the create call timed
 * out before PayPal's order id came back (paypal_vault_claim_capture). The stock is held 12 hours for that webhook.
 */
function paypal_pay_with_saved_vault(array $totals, array $customer, string $currency): array
{
    $db = orders_db();
    if (!$db || !paypal_vault_ready()) return ['ok'=>false, 'code'=>'paypal_unavailable', 'order_ref'=>''];
    if (strtoupper(trim($currency)) !== 'USD') return ['ok'=>false, 'code'=>'paypal_currency_unsupported', 'order_ref'=>''];
    $vault = paypal_vault_for($db, (string)($customer['user_id'] ?? ''));
    if (!$vault) return ['ok'=>false, 'code'=>'no_saved_paypal', 'order_ref'=>''];
    $intent = payment_intent_create($totals, $customer, 'paypal', 'USD', ['no_hold_limit'=>true, 'expires_minutes'=>720]);   /* charged at once, not an unpaid hold */
    if (!$intent) return ['ok'=>false, 'code'=>'intent_create_failed', 'order_ref'=>''];
    $intentRef = (string)$intent['intent_ref'];
    $orderRef = (string)$intent['order_ref'];
    $token = paypal_token();
    if ($token === '') {   /* no order was sent, so nothing can have been charged */
        payment_intent_fail($intentRef, 'paypal_token_failed');
        return ['ok'=>false, 'code'=>'paypal_unavailable', 'order_ref'=>''];
    }
    $body = json_encode(['intent'=>'CAPTURE', 'purchase_units'=>[[
        'reference_id'=>$orderRef,
        'custom_id'=>$intentRef,
        'amount'=>['currency_code'=>'USD', 'value'=>number_format((float)$intent['expected_amount'], 2, '.', '')],
    ]], 'payment_source'=>['paypal'=>['vault_id'=>(string)$vault['authorization_code']]]], JSON_UNESCAPED_SLASHES);
    $reply = paypal_http('POST', paypal_api_base().'/v2/checkout/orders', [
        'Authorization: Bearer '.$token,
        'Content-Type: application/json',
        'PayPal-Request-Id: '.substr((string)$intent['idempotency_key'], 0, 108),
        'Prefer: return=representation',
    ], (string)$body, 25);
    $status = (int)$reply['status'];
    $unknown = ['ok'=>false, 'code'=>'payment_result_unknown', 'order_ref'=>$orderRef];
    if ($status === 0 || $status >= 500) return $unknown;   /* it may have gone through: wait for the webhook */
    if ($status >= 400) {   /* PayPal refused the order: nothing was charged, the stock goes back */
        payment_intent_fail($intentRef, 'paypal_declined');
        return ['ok'=>false, 'code'=>'paypal_declined', 'order_ref'=>''];
    }
    $order = json_decode($reply['body'], true);
    $providerOrderId = is_array($order) ? (string)($order['id'] ?? '') : '';
    if ($providerOrderId === '' || !payment_intent_attach_provider_order($intentRef, $providerOrderId)) return $unknown;
    $details = paypal_capture_details($order);
    if ($details['status'] === 'PENDING') return $unknown;   /* PayPal is still clearing it; PAYMENT.CAPTURE.COMPLETED settles it */
    if ($details['status'] !== 'COMPLETED' || $details['capture_id'] === '') {   /* PAYER_ACTION_REQUIRED, DECLINED, VOIDED: no money moved */
        payment_intent_fail($intentRef, substr('paypal_'.strtolower($details['status'] !== '' ? $details['status'] : 'not_captured'), 0, 80));
        return ['ok'=>false, 'code'=>'paypal_declined', 'order_ref'=>''];
    }
    $hash = hash('sha256', (string)json_encode($order, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    $result = payment_finalize_capture($providerOrderId, $order, 'vault:'.$details['capture_id'], 'VAULT.CHARGE.COMPLETED', $hash);
    $mark = mysqli_prepare($db, 'UPDATE m_payment_authorizations SET last_used_at=NOW() WHERE id=?');
    if ($mark) {
        $vaultRowId = (int)$vault['id'];
        mysqli_stmt_bind_param($mark, 'i', $vaultRowId);
        @mysqli_stmt_execute($mark);
    }
    if (!empty($result['ok'])) return ['ok'=>true, 'code'=>'paid', 'ref'=>(string)$result['ref'], 'order_ref'=>(string)$result['ref']];
    return ['ok'=>false, 'code'=>(string)($result['code'] ?? 'payment_result_unknown'), 'order_ref'=>$orderRef];
}

/* PAYMENT.CAPTURE.COMPLETED for an order id no intent knows: when it is a Smartship renewal whose create call timed out
   (custom_id is its intent ref, the intent is still waiting and has no PayPal order id), the order id is attached so the
   capture settles that renewal instead of being parked as unknown money. */
function paypal_vault_claim_capture(mysqli $db, array $resource, string $providerOrderId): bool
{
    $intentRef = (string)($resource['custom_id'] ?? '');
    if (!preg_match('/^PI-[A-F0-9]{24}$/', $intentRef) || !preg_match('/^[A-Za-z0-9_-]{8,80}$/', $providerOrderId)) return false;
    $stmt = mysqli_prepare($db, "SELECT cart_snapshot FROM m_payment_intents WHERE intent_ref=? AND provider='paypal' AND status='initiating' AND provider_order_id IS NULL LIMIT 1");
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 's', $intentRef);
    if (!mysqli_stmt_execute($stmt)) return false;
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $cart = $row ? json_decode((string)$row['cart_snapshot'], true) : null;
    if (!is_array($cart) || empty($cart['smartship_renewal_of'])) return false;   /* only renewals send their intent ref as custom_id */
    return payment_intent_attach_provider_order($intentRef, $providerOrderId);
}

/* The vault webhooks, after the signature check in m/paypal-webhook.php. Returns 'stored', 'revoked', 'ignored' or 'retry'
   (the database could not be asked, or the order's capture is still on its way here: PayPal is answered 503 and sends it again).
     VAULT.PAYMENT-TOKEN.CREATED  stores the token when resource.metadata.order_id is a paid Smartship order, for the buyer
                                  of that order (the order's own customer snapshot), as the capture reply would have
     VAULT.PAYMENT-TOKEN.DELETED  the customer or PayPal removed it: it is never charged again */
function paypal_vault_webhook(mysqli $db, string $eventType, array $resource): string
{
    $tokenId = (string)($resource['id'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]{4,110}$/', $tokenId)) return 'ignored';
    if ($eventType === 'VAULT.PAYMENT-TOKEN.DELETED') {
        $stmt = mysqli_prepare($db, "UPDATE m_payment_authorizations SET status='revoked' WHERE provider='paypal' AND authorization_code=?");
        if (!$stmt) return 'retry';
        mysqli_stmt_bind_param($stmt, 's', $tokenId);
        if (!mysqli_stmt_execute($stmt)) return 'retry';
        return mysqli_stmt_affected_rows($stmt) > 0 ? 'revoked' : 'ignored';
    }
    if ($eventType !== 'VAULT.PAYMENT-TOKEN.CREATED') return 'ignored';
    $orderId = (string)($resource['metadata']['order_id'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/', $orderId)) return 'ignored';
    $found = payment_intent_lookup($db, $orderId, 'paypal');
    if (empty($found['ok'])) return 'retry';
    $intent = $found['row'];
    /* the token can arrive before the capture is settled here: PayPal is answered 503 and sends it again later */
    if ($intent && in_array((string)$intent['status'], ['initiating', 'awaiting_capture'], true)) return 'retry';
    if (!$intent || (string)$intent['status'] !== 'captured') return 'ignored';
    $cart = json_decode((string)$intent['cart_snapshot'], true);
    $customer = json_decode((string)$intent['customer_snapshot'], true);
    if (!is_array($cart) || empty($cart['is_subscription']) || !is_array($customer)) return 'ignored';
    $payload = ['payment_source'=>['paypal'=>['attributes'=>['vault'=>['id'=>$tokenId, 'status'=>'VAULTED', 'customer'=>['id'=>(string)($resource['customer']['id'] ?? '')]]]]]];
    return paypal_store_vault($db, $payload, $customer, (string)$intent['order_ref']) ? 'stored' : 'ignored';
}
