<?php
declare(strict_types=1);

/* PayPal checkout controller. A provider order can only be created after an
   immutable internal intent is stored. Capture finalization uses that snapshot,
   never mutable session/cart state. */
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/pay.php';
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/payments.php';
require_once __DIR__.'/inc/person_auth.php';

public_storefront_guard();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
@ini_set('display_errors', '0');

function payment_json(array $payload, int $status=200): void {
  http_response_code($status);
  echo json_encode($payload, JSON_UNESCAPED_SLASHES);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  payment_json(['ok'=>false,'error'=>'Method not allowed.'], 405);
}
if (!payment_release_ready()) {
  payment_json(['ok'=>false,'error'=>'Checkout is temporarily unavailable.'], 503);
}
if (!csrf_ok($_POST['csrf'] ?? '')) {
  payment_json(['ok'=>false,'error'=>'Your session expired. Refresh and try again.'], 403);
}
if (!rate_limit(rate_key('paypal'), 30, 3600)) {
  payment_json(['ok'=>false,'error'=>'Too many attempts. Wait before trying again.'], 429);
}

$action = (string)($_GET['action'] ?? '');

if ($action === 'create') {
  $current = current_user();
  $businessPerson = business_current_person();
  $email = strtolower(trim((string)($_POST['email'] ?? ($businessPerson['canonical_email'] ?? ($current['email'] ?? '')))));
  $name = trim((string)($_POST['fname'] ?? '').' '.(string)($_POST['lname'] ?? ''));
  $line1 = trim((string)($_POST['address'] ?? ''));
  $city = trim((string)($_POST['city'] ?? ''));
  $state = substr(trim((string)($_POST['state'] ?? '')), 0, 80);
  $zip = substr(trim((string)($_POST['zip'] ?? '')), 0, 20);
  $phone = substr(trim((string)($_POST['phone'] ?? '')), 0, 60);

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    payment_json(['ok'=>false,'error'=>'Enter a valid email address.'], 422);
  }
  if ($name === '' || $line1 === '' || $city === '' || $state === '' || $zip === '') {
    payment_json(['ok'=>false,'error'=>'Complete the shipping address before paying.'], 422);
  }
  /* The same address rules as checkout.php: the state must be one of the country's states (a US state typed as a
     name becomes its code) and delivery must have a zone, or the order is priced at the wrong delivery charge. */
  $shopCountryCode = (string)(country_current()['country_code'] ?? '');
  if ($shopCountryCode === 'US' && ($stateCode = shipping_us_state_code($state)) !== '') $state = $stateCode;
  $stateList = checkout_states_for($shopCountryCode);
  if ($stateList) {
    $match = null;
    foreach ($stateList as $candidate) if (strcasecmp($candidate, $state) === 0) { $match = $candidate; break; }
    if ($match === null) payment_json(['ok'=>false,'error'=>'Choose your state from the list.'], 422);
    $state = $match;
  }
  $state = substr($state, 0, 80);

  $phoneDigits = preg_replace('/\D/', '', $phone);
  if (strlen((string)$phoneDigits) < 7 || strlen((string)$phoneDigits) > 15) payment_json(['ok'=>false,'error'=>'Enter a phone number we can reach you on for delivery.'], 422);
  /* The same quote the checkout page shows (checkout_quote in inc/orders.php). Collected from a stockist: no delivery
     charge, the same rule as checkout.php. */
  $fulfillment = (string)($_POST['fulfillment'] ?? 'ship');
  $totals = checkout_quote(['state'=>$state, 'zip'=>$zip, 'city'=>$city], $fulfillment !== 'ship');
  if (empty($totals['items'])) payment_json(['ok'=>false,'error'=>'Your bag is empty.'], 422);
  if ($fulfillment !== 'ship') {
    $pickupOptions = function_exists('stockist_pickup_options') ? (array)stockist_pickup_options($shopCountryCode) : [];
    $pickupIds = array_map(static function ($o) { return 'stockist:'.(string)($o['stockist_id'] ?? ''); }, $pickupOptions);
    if (!in_array($fulfillment, $pickupIds, true)) payment_json(['ok'=>false,'error'=>'Choose a pickup location from the list.'], 422);
  }
  if (!empty($totals['shipping_unmatched'])) payment_json(['ok'=>false,'error'=>'We do not deliver to that address yet. Check the state and ZIP code.'], 422);
  /* PayPal is charged in its own currency only: a naira bag must never be sent as dollars. */
  $bagCurrency = function_exists('payment_totals_currency') ? payment_totals_currency($totals) : strtoupper((string)($totals['currency'] ?? 'USD'));
  if ($bagCurrency !== paypal_currency()) payment_json(['ok'=>false,'error'=>'PayPal takes payment in '.paypal_currency().' only. Choose another payment method for a '.$bagCurrency.' order.'], 422);
  /* PayPal is asked for the amount the page showed, or for nothing. When the total worked out now is different (the
     address changed the delivery price, the bag changed in another tab), no intent and no PayPal order are created:
     the page is told why, shows the new total, and the shopper presses PayPal again. */
  $destinationName = $shopCountryCode === 'US' ? (string)(shipping_us_states()[$state] ?? $state) : $state;
  $totalChanged = checkout_total_changed($_POST['shown_total'] ?? null, $_POST['shown_shipping'] ?? null, $totals, $destinationName, $fulfillment !== 'ship', 'press the PayPal button again');
  if ($totalChanged !== '') payment_json(['ok'=>false,'error'=>$totalChanged,'total_changed'=>true], 409);
  $customer = [
    'email'=>$email,
    'name'=>substr($name, 0, 190),
    'phone'=>$phone,
    'address'=>substr(trim($line1.', '.$city.' '.$state.' '.$zip, ', '), 0, 1000),
    'line1'=>substr($line1, 0, 190),
    'city'=>substr($city, 0, 120),
    'state'=>$state,
    'zip'=>$zip,
    'fulfillment'=>$fulfillment === 'ship' ? '' : $fulfillment,
    'user_id'=>$businessPerson ? (string)$businessPerson['legacy_distributor_id'] : (string)($current['user_id'] ?? ''),
    'purchaser_person_ref'=>$businessPerson ? (string)$businessPerson['person_ref'] : '',
    'marketing'=>!empty($_POST['marketing']),
  ];
  /* Referral credit decided in the shopper's request, not in a later webhook without a session. */
  if (function_exists('order_compensation_sponsor')) {
    $totals['compensation_sponsor_id'] = order_compensation_sponsor($totals + ['ambassador_ref' => substr((string)($_SESSION['mref'] ?? ''), 0, 40)], $email, (string)$customer['user_id'], (string)$customer['purchaser_person_ref'], (string)($totals['price_channel'] ?? 'retail'));
  }
  $intent = payment_intent_create($totals, $customer);
  if (!$intent) payment_json(['ok'=>false,'error'=>'Could not initialize secure checkout.'], 500);

  $providerOrderId = paypal_create_order(
    $intent['expected_amount'],
    $intent['order_ref'],
    $intent['idempotency_key']
  );
  if ($providerOrderId === '') {
    payment_intent_fail($intent['intent_ref'], 'provider_create_failed');
    payment_json(['ok'=>false,'error'=>'Could not start PayPal checkout.'], 502);
  }
  if (!payment_intent_attach_provider_order($intent['intent_ref'], $providerOrderId)) {
    payment_intent_fail($intent['intent_ref'], 'provider_attach_failed');
    payment_json(['ok'=>false,'error'=>'Could not secure the PayPal order.'], 500);
  }

  payment_json(['ok'=>true,'id'=>$providerOrderId]);
}

if ($action === 'capture') {
  $providerOrderId = trim((string)($_POST['order'] ?? ''));
  if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/', $providerOrderId)) {
    payment_json(['ok'=>false,'error'=>'Invalid PayPal order.'], 422);
  }
  $db = orders_db();
  $intent = $db ? payment_intent_load($db, $providerOrderId, false) : null;
  if (!$intent) payment_json(['ok'=>false,'error'=>'Secure payment intent not found.'], 409);
  if ($intent['status'] === 'captured') {
    payment_json(['ok'=>true,'ref'=>$intent['order_ref'],'duplicate'=>true]);
  }
  if ($intent['status'] === 'manual_review') {
    payment_json(['ok'=>false,'pending'=>true,'error'=>'This payment requires support review. Do not retry.'], 202);
  }
  if ($intent['status'] === 'failed' || strtotime((string)$intent['expires_at']) < time()) {
    payment_intent_fail((string)$intent['intent_ref'], 'intent_expired_before_capture');
    payment_json(['ok'=>false,'error'=>'This checkout session expired. Return to your bag and try again.'], 409);
  }

  [$captured, $providerPayload] = paypal_capture_order(
    $providerOrderId,
    (string)$intent['idempotency_key'].':capture'
  );
  if (!$captured || !is_array($providerPayload)) {
    payment_json(['ok'=>false,'error'=>'Payment could not be completed.'], 502);
  }
  $details = paypal_capture_details($providerPayload);
  $captureId = (string)($details['capture_id'] ?: $providerOrderId);
  $payloadHash = hash(
    'sha256',
    (string)json_encode($providerPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
  );
  $result = payment_finalize_capture(
    $providerOrderId,
    $providerPayload,
    'browser:'.$captureId,
    'BROWSER.CAPTURE.COMPLETED',
    $payloadHash
  );
  if (empty($result['ok'])) {
    payment_json([
      'ok'=>false,
      'pending'=>true,
      'error'=>'Payment is being reconciled. Do not retry this charge; support can confirm it.',
    ], 202);
  }

  $_SESSION['mlast_ref'] = $result['ref'];
  $customer = json_decode((string)$intent['customer_snapshot'], true);
  if (is_array($customer)) {
    $email = strtolower((string)($customer['email']??''));
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $_SESSION['m_lead_email'] = $email;
      if (function_exists('consent_record')) {
        @consent_record($email, !empty($customer['marketing']), 'checkout');
      }
    }
  }
  unset($_SESSION['mcart'], $_SESSION['msub'], $_SESSION['mcode'], $_SESSION['mtax_state']);
  payment_json(['ok'=>true,'ref'=>$result['ref'],'duplicate'=>!empty($result['duplicate'])]);
}

payment_json(['ok'=>false,'error'=>'Unknown action.'], 404);
