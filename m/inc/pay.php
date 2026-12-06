<?php
/* Payment providers. PRIMARY = PayPal. Stripe is intentionally KEPT IN RESERVE for future use (do not delete). */
require_once __DIR__.'/lib.php';

function pay_provider(){ return getenv('PAYMENT_PROVIDER') ?: 'paypal'; }

/* ---------------- PayPal (active checkout) ---------------- */
function paypal_client_id(){ return getenv('PAYPAL_CLIENT_ID') ?: ''; }
function paypal_secret(){ return getenv('PAYPAL_SECRET') ?: ''; }
function paypal_env(){ return getenv('PAYPAL_ENV') ?: 'sandbox'; }
function paypal_merchant_id(){ return trim((string)(getenv('PAYPAL_MERCHANT_ID') ?: '')); }
function paypal_webhook_id(){ return trim((string)(getenv('PAYPAL_WEBHOOK_ID') ?: '')); }
function paypal_currency(){
  $currency = strtoupper(trim((string)(getenv('PAYMENT_CURRENCY') ?: 'USD')));
  return preg_match('/^[A-Z]{3}$/', $currency) ? $currency : 'USD';
}
function paypal_api_base(){ return paypal_env() === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com'; }
function paypal_ready(){ return paypal_client_id() !== '' && paypal_secret() !== ''; }

/* ---- HTTP (injectable) ------------------------------------------------------------------
   The token, capture and order-lookup calls go through paypal_http(). The transport is
   callable(string $method, string $url, array $headers, ?string $body): ['status'=>int,'body'=>string]
   (status 0 on a transport failure). Tests replay PayPal's documented replies through paypal_http_set();
   nothing in the application sets it. */
function paypal_http_set(?callable $transport): void { $GLOBALS['upward_paypal_http'] = $transport; }
function paypal_http(string $method, string $url, array $headers, ?string $body=null, int $timeout=25, string $basicAuth=''): array {
  $transport = $GLOBALS['upward_paypal_http'] ?? null;
  if (is_callable($transport)) {
    $result = $transport($method, $url, $headers, $body);
    return ['status'=>(int)($result['status'] ?? 0), 'body'=>(string)($result['body'] ?? '')];
  }
  if (!function_exists('curl_init')) return ['status'=>0, 'body'=>''];
  $ch = curl_init($url);
  $options = [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>$timeout, CURLOPT_HTTPHEADER=>$headers];
  if ($method === 'POST') { $options[CURLOPT_POST] = true; $options[CURLOPT_POSTFIELDS] = (string)$body; }
  if ($basicAuth !== '') $options[CURLOPT_USERPWD] = $basicAuth;
  curl_setopt_array($ch, $options);
  $response = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  if ($response === false) return ['status'=>0, 'body'=>''];
  return ['status'=>$status, 'body'=>(string)$response];
}

function paypal_token(){
  if (!paypal_ready()) return '';
  $r = paypal_http('POST', paypal_api_base().'/v1/oauth2/token', ['Accept: application/json'], 'grant_type=client_credentials', 20, paypal_client_id().':'.paypal_secret());
  $j = json_decode($r['body'], true);
  return ($r['status'] > 0 && $r['status'] < 300 && !empty($j['access_token'])) ? $j['access_token'] : '';
}
/* Create a PayPal order for an amount. PayPal-Request-Id makes retries safe. Only the order id is read from the
   reply, and PayPal's minimal create reply (id, status, links) carries it, so this call needs no fuller reply.
   $vault (a Smartship bag, once PayPal saved payments are checked: paypal_vault_ready() in paypal_vault.php) asks PayPal
   to save the buyer's PayPal when the payment succeeds ("save PayPal during purchase"); the capture reply then carries
   payment_source.paypal.attributes.vault, which payment_finalize_capture_run() keeps for the renewals. */
function paypal_create_order($amount, $ref, $requestId='', bool $vault=false){
  $t = paypal_token(); if (!$t) return '';
  $order = ['intent'=>'CAPTURE','purchase_units'=>[[
    'reference_id'=>$ref,
    'custom_id'=>$ref,
    'amount'=>['currency_code'=>paypal_currency(),'value'=>number_format((float)$amount,2,'.','')]
  ]]];
  if ($vault) {
    $back = (function_exists('app_url') ? rtrim((string)app_url(), '/') : '').'/m/checkout.php';
    $order['payment_source'] = ['paypal'=>[
      'attributes'=>['vault'=>['store_in_vault'=>'ON_SUCCESS','usage_type'=>'MERCHANT','customer_type'=>'CONSUMER']],
      'experience_context'=>['return_url'=>$back,'cancel_url'=>$back],
    ]];
  }
  $payload = json_encode($order);
  $headers = ['Content-Type: application/json','Authorization: Bearer '.$t];
  if ($requestId !== '') $headers[] = 'PayPal-Request-Id: '.substr((string)$requestId, 0, 108);
  $r = paypal_http('POST', paypal_api_base().'/v2/checkout/orders', $headers, (string)$payload, 25);
  $j = json_decode($r['body'], true);
  return ($r['status'] > 0 && $r['status'] < 300 && is_array($j) && !empty($j['id'])) ? (string)$j['id'] : '';
}
/* Capture a PayPal order. Returns [bool ok, array|string detail].
   "Prefer: return=representation" asks PayPal for the whole order in the reply. Without it PayPal answers with its
   minimal reply, which has the capture but not purchase_units[].payee, and the merchant check then has nothing to
   read (go-live audit 2026-11-12: every payment would have been captured and parked for review). */
function paypal_capture_order($orderId, $requestId=''){
  if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/', (string)$orderId)) return [false, 'invalid_order_id'];
  $t = paypal_token(); if (!$t) return [false, 'no_token'];
  $headers = ['Content-Type: application/json','Authorization: Bearer '.$t,'Prefer: return=representation'];
  if ($requestId !== '') $headers[] = 'PayPal-Request-Id: '.substr((string)$requestId, 0, 108);
  $r = paypal_http('POST', paypal_api_base().'/v2/checkout/orders/'.rawurlencode($orderId).'/capture', $headers, '{}', 25);
  $j = json_decode($r['body'], true);
  if ($r['status'] > 0 && $r['status'] < 300 && !empty($j['status']) && $j['status'] === 'COMPLETED') return [true, $j];
  return [false, $r['body']];
}

/* The order as PayPal holds it (GET /v2/checkout/orders/{id}). This reply always carries purchase_units[].payee, so it
   settles who was paid when a capture reply or a capture webhook arrives without one. Read-only; tried twice when
   PayPal cannot be reached. Returns the order, or null when PayPal did not answer with this order. */
function paypal_order_fetch($orderId): ?array {
  $orderId = (string)$orderId;
  if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/', $orderId)) return null;
  for ($attempt = 0; $attempt < 2; $attempt++) {
    $t = paypal_token(); if (!$t) continue;
    $r = paypal_http('GET', paypal_api_base().'/v2/checkout/orders/'.rawurlencode($orderId), ['Content-Type: application/json','Authorization: Bearer '.$t], null, 20);
    if ($r['status'] === 0 || $r['status'] >= 500) continue;
    $j = json_decode($r['body'], true);
    return ($r['status'] < 300 && is_array($j) && hash_equals($orderId, (string)($j['id'] ?? ''))) ? $j : null;
  }
  return null;
}

/* Execute a capture refund. PayPal-Request-Id makes a retry of the same
   approved financial action idempotent. Returns [ok, decoded response|code]. */
function paypal_refund_capture($captureId, $amount, $currency, $requestId=''){
  if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/', (string)$captureId)) return [false, 'invalid_capture_id'];
  $minor = function_exists('payment_minor_units') ? payment_minor_units((string)$amount) : null;
  $currency = strtoupper(trim((string)$currency));
  if ($minor === null || $minor <= 0 || !preg_match('/^[A-Z]{3}$/', $currency)) return [false, 'invalid_refund_amount'];
  $token = paypal_token();
  if (!$token) return [false, 'no_token'];
  $payload = json_encode(['amount'=>[
    'value'=>number_format($minor / 100, 2, '.', ''),
    'currency_code'=>$currency,
  ]], JSON_UNESCAPED_SLASHES);
  $headers = ['Content-Type: application/json','Authorization: Bearer '.$token];
  if ($requestId !== '') $headers[] = 'PayPal-Request-Id: '.substr((string)$requestId, 0, 108);
  $ch = curl_init(paypal_api_base().'/v2/payments/captures/'.rawurlencode((string)$captureId).'/refund');
  curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>30,
    CURLOPT_HTTPHEADER=>$headers, CURLOPT_POSTFIELDS=>$payload]);
  $response = curl_exec($ch);
  $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $curlError = curl_error($ch);
  if ($response === false) return [false, $curlError !== '' ? 'provider_transport_error' : 'provider_empty_response'];
  $decoded = json_decode((string)$response, true);
  if ($http < 300 && is_array($decoded) && !empty($decoded['id']) && in_array((string)($decoded['status']??''), ['COMPLETED','PENDING'], true)) {
    return [true, $decoded];
  }
  return [false, is_array($decoded) ? ($decoded['name']??'provider_refund_failed') : 'provider_refund_failed'];
}

/* ---------------- Stripe — RESERVE (future). Kept on purpose; not the active provider. ----------------
   Activate later by setting STRIPE_SECRET_KEY and switching PAYMENT_PROVIDER=stripe. */
function stripe_secret(){ return getenv('STRIPE_SECRET_KEY') ?: ''; }
function stripe_ready(){ return stripe_secret() !== ''; }
// (Stripe Checkout Session creation intentionally left as a reserved stub for the future provider switch.)
