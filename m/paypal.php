<?php
declare(strict_types=1);

/* PayPal checkout controller. A provider order can only be created after an
   immutable internal intent is stored. Capture finalization uses that snapshot,
   never mutable session/cart state. */
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/pay.php';
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/payments.php';
require_once __DIR__.'/inc/paypal_vault.php';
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
$action = (string)($_GET['action'] ?? '');
/* closing the PayPal window (action=cancel) gives stock back and is never refused for being one click too many */
if ($action !== 'cancel' && !rate_limit(rate_key('paypal'), 30, 3600)) {
  payment_json(['ok'=>false,'error'=>'Too many payment attempts from this connection in the last hour. '.payment_rate_wait_text(rate_key('paypal')).' Nothing has been charged.'], 429);
}

/* What every PayPal attempt does once its bag and customer are known: close the attempt this browser left open (its
   stock goes back on sale first), hold the stock, create the PayPal order for exactly the intent's amount. $vault asks
   PayPal to save the buyer's PayPal for Smartship renewals. */
function paypal_start_attempt(array $totals, array $customer, string $paypalReference='', bool $vault=false): void {
  if (($limit = payment_hold_limit_message($totals)) !== '') payment_json(['ok'=>false,'error'=>$limit], 422);
  $previousRef = (string)($_SESSION['m_open_intent'] ?? '');
  $replaced = payment_attempt_replace_previous();
  if (!empty($replaced['paid'])) payment_json(['ok'=>false,'error'=>'Your earlier payment went through, so this order is already paid.','paid_ref'=>(string)$replaced['paid']], 409);
  $intent = payment_intent_create($totals, $customer);
  if (!$intent) {
    /* says which item ran out, or which product is over the limit; always that nothing was charged */
    $why = payment_start_failure_message(payment_intent_create_error(), $totals);
    payment_json(['ok'=>false,'error'=>$why !== '' ? $why : 'We could not start the payment. Nothing has been charged. Please try again.'], $why !== '' ? 409 : 500);
  }
  payment_attempt_remember((string)$intent['intent_ref']);
  payment_attempt_link_successor($previousRef, (string)$intent['intent_ref']);

  $providerOrderId = paypal_create_order(
    $intent['expected_amount'],
    $paypalReference !== '' ? $paypalReference : $intent['order_ref'],
    $intent['idempotency_key'],
    $vault
  );
  if ($providerOrderId === '') {
    payment_intent_fail($intent['intent_ref'], 'provider_create_failed');
    payment_json(['ok'=>false,'error'=>'Could not start PayPal checkout. Nothing has been charged. Please try again.'], 502);
  }
  if (!payment_intent_attach_provider_order($intent['intent_ref'], $providerOrderId)) {
    payment_intent_fail($intent['intent_ref'], 'provider_attach_failed');
    payment_json(['ok'=>false,'error'=>'Could not secure the PayPal order. Nothing has been charged. Please try again.'], 500);
  }
  payment_json(['ok'=>true,'id'=>$providerOrderId]);
}

/* The shopper closed the PayPal window without paying. Only the session that started the attempt can close it, and
   only while it is still unpaid: the stock it held goes back on sale now, not when the hold runs out. */
if ($action === 'cancel') {
  $providerOrderId = trim((string)($_POST['order'] ?? ''));
  $db = orders_db();
  $intent = ($db && preg_match('/^[A-Za-z0-9_-]{8,80}$/', $providerOrderId)) ? payment_intent_load($db, $providerOrderId, false) : null;
  $mine = $intent && hash_equals((string)($_SESSION['m_open_intent'] ?? ''), (string)$intent['intent_ref']);
  if ($mine && in_array((string)$intent['status'], ['initiating','awaiting_capture'], true)) {
    payment_intent_fail((string)$intent['intent_ref'], 'paypal_window_closed');
    unset($_SESSION['m_open_intent']);
    payment_json(['ok'=>true,'released'=>true]);
  }
  payment_json(['ok'=>true,'released'=>false]);
}

/* "Pay now" on a reserved order (m/order.php): PayPal is asked for the total saved on THAT order, and the capture
   makes that order paid. No bag, no second order. */
if ($action === 'create' && trim((string)($_POST['pay_order'] ?? '')) !== '') {
  $db = orders_db();
  $order = $db ? payment_reserved_order_for_payer($db, (string)$_POST['pay_order'], trim((string)($_POST['x'] ?? '')), trim((string)($_POST['s'] ?? ''))) : null;
  if (!$order) payment_json(['ok'=>false,'error'=>'This order is no longer waiting for payment. Reload the page to see where it stands.'], 409);
  if (strtoupper((string)$order['currency']) !== paypal_currency()) payment_json(['ok'=>false,'error'=>'PayPal takes payment in '.paypal_currency().' only.'], 422);
  if (!payment_method_allowed_in('paypal', (string)($order['country_code'] ?? ''))) payment_json(['ok'=>false,'error'=>'PayPal is not offered for orders in this country. Choose the payment method shown on the order page.'], 422);
  $snapshot = payment_reserved_order_snapshot($db, $order);
  if (!$snapshot) payment_json(['ok'=>false,'error'=>'We could not read this order. Please contact us.'], 500);
  $packRefused = pack_reserved_refusal($snapshot[0]['items'], country_get((string)($order['country_code'] ?? '')), (string)$order['email'], (string)$order['user_id']);
  if ($packRefused !== '') payment_json(['ok'=>false,'error'=>$packRefused], 422);
  paypal_start_attempt($snapshot[0], $snapshot[1], (string)$order['ref']);
}

if ($action === 'create') {
  $current = current_user();
  $businessPerson = business_current_person();
  /* A bag with a Smartship line: an account and the ticked terms box first, the same rules as checkout.php, before any
     intent or PayPal order exists. */
  $smartshipBag = function_exists('subscriptions_enabled') && subscriptions_enabled() && function_exists('smartship_bag_lines') && smartship_bag_lines();
  if ($smartshipBag && !$current && !$businessPerson) payment_json(['ok'=>false,'error'=>'Smartship needs an account. Sign in or create one, or buy one-time instead.'], 422);
  if ($smartshipBag && (string)($_POST['smartship_consent'] ?? '') !== '1') payment_json(['ok'=>false,'error'=>'Please tick the box to agree to the Smartship terms, or buy one-time.'], 422);
  $email = strtolower(trim((string)($_POST['email'] ?? ($businessPerson['canonical_email'] ?? ($current['email'] ?? '')))));
  $name = trim((string)($_POST['fname'] ?? '').' '.(string)($_POST['lname'] ?? ''));
  $line1 = trim((string)($_POST['address'] ?? ''));
  $city = trim((string)($_POST['city'] ?? ''));
  $state = substr(trim((string)($_POST['state'] ?? '')), 0, 80);
  $zip = substr(trim((string)($_POST['zip'] ?? '')), 0, 20);
  $phone = substr(trim((string)($_POST['phone'] ?? '')), 0, 60);

  /* every field fits and is readable text, or the page is told which one is not (the same rule as checkout.php) */
  if (($fieldError = checkout_fields_error($_POST)) !== '') payment_json(['ok'=>false,'error'=>$fieldError], 422);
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
  /* A first-order code is checked against the email typed here before anything is priced, the same rule as
     checkout.php (go-live audit 2026-11-12, #88): the code leaves the bag and the page shows the total without it. */
  @include_once __DIR__.'/inc/offers.php';
  if (function_exists('promo_first_order_refusal') && ($codeRefused = promo_first_order_refusal($email)) !== '') payment_json(['ok'=>false,'error'=>$codeRefused.' Check the total, then press the PayPal button again.','total_changed'=>true], 409);
  $totals = checkout_quote(['state'=>$state, 'zip'=>$zip, 'city'=>$city], $fulfillment !== 'ship');
  if (empty($totals['items'])) payment_json(['ok'=>false,'error'=>'Your bag is empty.'], 422);
  /* the pack rules of a program country, the same check as checkout.php (inc/plan_shop.php) */
  $packRefused = pack_order_refusal($totals['items'], country_current(), $email, $businessPerson ? (string)$businessPerson['legacy_distributor_id'] : (string)($current['user_id'] ?? ''));
  if ($packRefused !== '') payment_json(['ok'=>false,'error'=>$packRefused], 422);
  if ($fulfillment !== 'ship') {
    $pickupOptions = function_exists('stockist_pickup_options') ? (array)stockist_pickup_options($shopCountryCode) : [];
    $pickupIds = array_map(static function ($o) { return 'stockist:'.(string)($o['stockist_id'] ?? ''); }, $pickupOptions);
    if (!in_array($fulfillment, $pickupIds, true)) payment_json(['ok'=>false,'error'=>'Choose a pickup location from the list.'], 422);
  }
  if (!empty($totals['shipping_unmatched'])) payment_json(['ok'=>false,'error'=>'We do not deliver to that address yet. Check the state and ZIP code.'], 422);
  /* PayPal is charged in its own currency only: a naira bag must never be sent as dollars. */
  $bagCurrency = function_exists('payment_totals_currency') ? payment_totals_currency($totals) : strtoupper((string)($totals['currency'] ?? 'USD'));
  if ($bagCurrency !== paypal_currency()) payment_json(['ok'=>false,'error'=>'PayPal takes payment in '.paypal_currency().' only. Choose another payment method for a '.$bagCurrency.' order.'], 422);
  if (!payment_method_allowed_in('paypal', $shopCountryCode)) payment_json(['ok'=>false,'error'=>'PayPal is not offered for orders in this country. Choose the payment method shown at checkout.'], 422);
  /* PayPal is asked for the amount the page showed, or for nothing. When the total worked out now is different (the
     address changed the delivery price, the bag changed in another tab), no intent and no PayPal order are created:
     the page is told why, shows the new total, and the shopper presses PayPal again. */
  $destinationName = $shopCountryCode === 'US' ? (string)(shipping_us_states()[$state] ?? $state) : $state;
  $totalChanged = checkout_total_changed($_POST['shown_total'] ?? null, $_POST['shown_shipping'] ?? null, $totals, $destinationName, $fulfillment !== 'ship', 'press the PayPal button again');
  if ($totalChanged !== '') payment_json(['ok'=>false,'error'=>$totalChanged,'total_changed'=>true], 409);
  $customer = [
    'email'=>$email,
    'name'=>text_cut($name, 190),
    'phone'=>$phone,
    'address'=>checkout_address_line($line1, $city, $state, $zip),   /* cut by characters; city, state and ZIP always kept */
    'line1'=>text_cut($line1, 190),
    'city'=>text_cut($city, 120),
    'state'=>$state,
    'zip'=>$zip,
    'fulfillment'=>$fulfillment === 'ship' ? '' : $fulfillment,
    'user_id'=>$businessPerson ? (string)$businessPerson['legacy_distributor_id'] : (string)($current['user_id'] ?? ''),
    'purchaser_person_ref'=>$businessPerson ? (string)$businessPerson['person_ref'] : '',
    'marketing'=>!empty($_POST['marketing']),
  ];
  if ($smartshipBag) $customer['smartship_consent'] = smartship_consent_record(smartship_bag_terms($totals, 'paypal'));
  /* Referral credit decided in the shopper's request, not in a later webhook without a session. */
  if (function_exists('order_compensation_sponsor')) {
    $totals['compensation_sponsor_id'] = order_compensation_sponsor($totals + ['ambassador_ref' => substr((string)($_SESSION['mref'] ?? ''), 0, 40)], $email, (string)$customer['user_id'], (string)$customer['purchaser_person_ref'], (string)($totals['price_channel'] ?? 'retail'));
  }
  /* a Smartship bag asks PayPal to save the buyer's PayPal for the renewals, once saved payments are checked */
  paypal_start_attempt($totals, $customer, '', !empty($totals['is_subscription']) && paypal_vault_ready());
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
  unset($_SESSION['m_open_intent']);
  /* "Pay now" on a reserved order paid that order: the bag in this session is something else and is left alone */
  $paidCart = json_decode((string)$intent['cart_snapshot'], true);
  if (is_array($paidCart) && (string)($paidCart['pays_order_ref'] ?? '') !== '') payment_json(['ok'=>true,'ref'=>$result['ref'],'duplicate'=>!empty($result['duplicate'])]);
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
