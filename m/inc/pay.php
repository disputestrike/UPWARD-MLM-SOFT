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

function paypal_token(){
  if (!paypal_ready()) return '';
  $ch = curl_init(paypal_api_base().'/v1/oauth2/token');
  curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20,
    CURLOPT_USERPWD=>paypal_client_id().':'.paypal_secret(),
    CURLOPT_HTTPHEADER=>['Accept: application/json'], CURLOPT_POSTFIELDS=>'grant_type=client_credentials']);
  $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode((string)$r, true);
  return ($code < 300 && !empty($j['access_token'])) ? $j['access_token'] : '';
}
/* Create a PayPal order for an amount. PayPal-Request-Id makes retries safe. */
function paypal_create_order($amount, $ref, $requestId=''){
  $t = paypal_token(); if (!$t) return '';
  $payload = json_encode(['intent'=>'CAPTURE','purchase_units'=>[[
    'reference_id'=>$ref,
    'custom_id'=>$ref,
    'amount'=>['currency_code'=>paypal_currency(),'value'=>number_format((float)$amount,2,'.','')]
  ]]]);
  $headers = ['Content-Type: application/json','Authorization: Bearer '.$t];
  if ($requestId !== '') $headers[] = 'PayPal-Request-Id: '.substr((string)$requestId, 0, 108);
  $ch = curl_init(paypal_api_base().'/v2/checkout/orders');
  curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>25,
    CURLOPT_HTTPHEADER=>$headers, CURLOPT_POSTFIELDS=>$payload]);
  $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode((string)$r, true);
  return ($code < 300 && !empty($j['id'])) ? $j['id'] : '';
}
/* Capture a PayPal order. Returns [bool ok, array|string detail]. */
function paypal_capture_order($orderId, $requestId=''){
  if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/', (string)$orderId)) return [false, 'invalid_order_id'];
  $t = paypal_token(); if (!$t) return [false, 'no_token'];
  $headers = ['Content-Type: application/json','Authorization: Bearer '.$t];
  if ($requestId !== '') $headers[] = 'PayPal-Request-Id: '.substr((string)$requestId, 0, 108);
  $ch = curl_init(paypal_api_base().'/v2/checkout/orders/'.rawurlencode($orderId).'/capture');
  curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>25,
    CURLOPT_HTTPHEADER=>$headers, CURLOPT_POSTFIELDS=>'{}']);
  $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode((string)$r, true);
  if ($code < 300 && !empty($j['status']) && $j['status'] === 'COMPLETED') return [true, $j];
  return [false, (string)$r];
}

/* ---------------- Stripe — RESERVE (future). Kept on purpose; not the active provider. ----------------
   Activate later by setting STRIPE_SECRET_KEY and switching PAYMENT_PROVIDER=stripe. */
function stripe_secret(){ return getenv('STRIPE_SECRET_KEY') ?: ''; }
function stripe_ready(){ return stripe_secret() !== ''; }
// (Stripe Checkout Session creation intentionally left as a reserved stub for the future provider switch.)
