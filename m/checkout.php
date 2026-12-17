<?php
$PTITLE = 'Checkout';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/content.php';
public_storefront_guard();
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/pay.php';
require_once __DIR__.'/inc/payments.php';
require_once __DIR__.'/inc/paystack.php';
require_once __DIR__.'/inc/bank_transfer.php';
require_once __DIR__.'/inc/addresses.php';
require_once __DIR__.'/inc/person_auth.php';
require_once __DIR__.'/inc/track_php.php';   /* track_contents(): the products InitiateCheckout and AddPaymentInfo carry */

if (!checkout_enabled()) {
  http_response_code(503);
  header('Retry-After: 3600');
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Checkout is temporarily unavailable while payment verification is being upgraded.';
  exit;
}

$db = orders_db();
/* Unpaid holds are released by the scheduler. If it has stopped, the owner is told once (scheduler_watch in
   m/inc/notify.php); the shopper sees nothing. */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && function_exists('scheduler_watch')) scheduler_watch($db);

/* One order per Place order click. The form carries a one-time token; a second POST of the same form (a double
   click, a resubmitted page) is sent where the first one went instead of placing another order. This is checked
   before the bag, because by then the first request has emptied it. */
$followSubmission = static function (array $done): void {
  $kind = (string)($done['result_kind'] ?? ''); $ref = (string)($done['result_ref'] ?? ''); $url = (string)($done['result_url'] ?? '');
  $paystack = $kind === 'paystack' && preg_match('~^https://([a-z0-9-]+\.)*paystack\.(co|com)/~i', $url);
  $order = $kind === 'order' && preg_match('/^UP-[A-F0-9]{8}$/', $ref);
  if (!$paystack && !$order) return;
  /* The request that placed the order has already saved the session (bag emptied, order remembered). This request's
     copy is older, so it is dropped rather than written over that one. */
  if (session_status() === PHP_SESSION_ACTIVE) session_abort();
  header('Location: '.($paystack ? $url : '/m/thankyou.php?ref='.urlencode($ref)), true, 303);
  exit;
};
$checkoutToken = strtolower(trim((string)($_POST['checkout_token'] ?? '')));
$submissionKey = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') !== 'country' && csrf_ok($_POST['csrf'] ?? '')) {
  $submissionKey = checkout_submission_key($checkoutToken, csrf_token());
  $earlier = $submissionKey !== '' ? checkout_submission_get($db, $submissionKey) : null;
  if ($earlier && (string)$earlier['status'] !== 'done' && empty($_SESSION['mcart'])) $earlier = checkout_submission_wait($db, $submissionKey);
  if ($earlier && (string)$earlier['status'] === 'done') $followSubmission($earlier);
}

$cart = $_SESSION['mcart'] ?? [];
if (!$cart) { header('Location: /m/cart.php'); exit; }
$subs = subscriptions_enabled() ? smartship_bag_lines() : [];   /* never a short-program bottle (inc/smartship.php), so a stale flag cannot mark the order as Smartship */
$isSubOrder = !empty($subs);
$cu = current_user();
$businessPerson = business_current_person();
$buyerId = $businessPerson ? (string)$businessPerson['legacy_distributor_id'] : (string)($cu['user_id'] ?? '');
$buyerPersonRef = $businessPerson ? (string)$businessPerson['person_ref'] : '';
$addr = $cu ? address_default($cu['user_id'] ?? '', $cu['email'] ?? '') : null;
$err = ''; $notice = '';
/* Smartship needs an account, so it can be skipped, paused or canceled online: a guest with a Smartship line is asked to
   sign in, create an account or buy one-time, and the order is refused below before any payment exists. */
$smartshipGuest = $isSubOrder && !$cu && !$businessPerson;
$smartshipConsentMessage = 'Please tick the box to agree to the Smartship terms, or buy one-time.';

/* Country: prices, currency and payment methods follow the shopper's country, which the site works out from where
   they are (or, for a signed-in Brand Partner, from their profile). It is shown on this page and never chosen here
   (owner, 2026-12-02): the United States pays in dollars, Nigeria in naira, and the two are never mixed. */
$shopCountry = country_current();
$pickupOptions = function_exists('stockist_pickup_options') ? (array)stockist_pickup_options((string)$shopCountry['country_code']) : [];

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$post = $isPost;
if ($post && csrf_ok($_POST['csrf'] ?? '')) {
  /* a posted country is ignored: this page cannot change it. act=country only means "price the order again" (the page
     asks for that when the state, ZIP, city or pickup choice changes); nothing is ordered. */
  if (($_POST['act'] ?? '') === 'country') $post = false;
}
$countryCode = (string)$shopCountry['country_code'];
$states = checkout_states_for($countryCode);

/* What the three delivery fields hold prices delivery. On a POST that is what was typed. On the first load it is the
   best address known: the saved address of a signed-in shopper, else the destination typed earlier in this session.
   The same values prefill the fields, so the price shown is always the price for the address shown. */
if ($isPost) {
  $fieldState = trim((string)($_POST['state'] ?? '')); $fieldZip = trim((string)($_POST['zip'] ?? '')); $fieldCity = trim((string)($_POST['city'] ?? ''));
} else {
  $known = $addr ? ['state'=>(string)($addr['state'] ?? ''), 'zip'=>(string)($addr['zip'] ?? ''), 'city'=>(string)($addr['city'] ?? '')] : shipping_session_destination();
  $fieldState = trim($known['state']); $fieldZip = trim($known['zip']); $fieldCity = trim($known['city']);
}
/* A US state typed as a name ("Texas") is read as its code. A state that is not one of this country's states (left
   over from another country) prices nothing: the list then shows "Choose a state". */
if ($countryCode === 'US' && ($__code = shipping_us_state_code($fieldState)) !== '') { $fieldState = $__code; if ($isPost) $_POST['state'] = $__code; }
$destState = $fieldState;
if ($states && !in_array($destState, $states, true)) {
  $destState = '';
  foreach ($states as $__candidate) if (strcasecmp($__candidate, $fieldState) === 0) { $destState = $__candidate; if (!$isPost) $fieldState = $__candidate; break; }
}
$dest = ['state'=>$destState, 'zip'=>$fieldZip, 'city'=>$fieldCity];
if ($dest['state'] !== '' || $dest['zip'] !== '' || $dest['city'] !== '') $_SESSION['mship_to'] = $dest;
/* The shopper emptied all three fields: the address typed earlier is forgotten too, or the quote would fall back to
   it and show a firm price for an address that is no longer on the page. */
elseif ($isPost && csrf_ok($_POST['csrf'] ?? '')) unset($_SESSION['mship_to']);
$destName = $countryCode === 'US' ? (string)(shipping_us_states()[$destState] ?? $destState) : $destState;

/* Collected from a stockist: no delivery charge. */
$pickupIds = array_map(static function ($o) { return 'stockist:'.(string)($o['stockist_id'] ?? ''); }, $pickupOptions);
$fulfillment = (string)($_POST['fulfillment'] ?? 'ship');
$pickup = $fulfillment !== 'ship' && in_array($fulfillment, $pickupIds, true);

/* One quote. The summary, the button, the total posted back with the form and the order all read $t. */
$t = checkout_quote($dest, $pickup);
if (empty($t['items'])) { header('Location: /m/cart.php'); exit; }
$currency = payment_totals_currency($t);
$orderCountry = payment_order_country($t);
$isPartner = $businessPerson !== null;
$methods = payment_methods_for($orderCountry, (float)$t['total'], $isPartner);
$methodKeys = array_column($methods, 'method');
$earningsQuote = ($isPartner && in_array('earnings', $methodKeys, true) && $db)
  ? earnings_checkout_quote($db, $buyerId, $orderCountry, (float)$t['total'], $currency) : null;
$earningsUsable = $earningsQuote && (float)$earningsQuote['apply_local'] > 0;
$placeMethods = array_values(array_filter($methods, static function ($m) { return in_array($m['method'], ['paystack','bank_transfer'], true); }));
$fmt = static function ($amount) use ($currency) { return money_in((float)$amount, $currency); };
$keepToken = false;

if ($post) {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $err = 'Your session expired. Please try again.'; }
  else {
    $email = strtolower(trim((string)($_POST['email'] ?? ($businessPerson['canonical_email'] ?? ($cu['email'] ?? '')))));
    $first = trim((string)($_POST['fname'] ?? '')); $last = trim((string)($_POST['lname'] ?? ''));
    $name = trim($first.' '.$last);
    $line1 = trim((string)($_POST['address'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $state = trim((string)($_POST['state'] ?? ''));
    $zip = trim((string)($_POST['zip'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $phoneDigits = preg_replace('/\D/', '', $phone);
    $method = !empty($_POST['reserve']) ? 'reserve' : (string)($_POST['method'] ?? '');
    $applyEarnings = !empty($_POST['apply_earnings']) && $earningsUsable;
    /* every field fits and is readable text, or the page says which one is not, before anything is ordered */
    if ($smartshipGuest) $err = 'Smartship needs an account. Sign in or create one, or buy one-time instead.';
    elseif (($__field = checkout_fields_error($_POST)) !== '') $err = $__field;
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid email address.';
    elseif (promotions_enabled() && (string)($_SESSION['mcode'] ?? '') !== '' && function_exists('promo_first_order_blocked') && function_exists('promo_lookup') && promo_first_order_blocked(promo_lookup((string)$_SESSION['mcode']), $email)) {
      $err = 'Code '.strtoupper((string)$_SESSION['mcode']).' is for a first order with us. It has been removed; your bag is priced without it.'; unset($_SESSION['mcode']);
      $t = checkout_quote($dest, $pickup);   /* the page shown next carries the total without the code */
    }
    elseif ($first === '' || $last === '' || $line1 === '' || $city === '' || $state === '') $err = 'Complete your name and delivery address.';
    elseif ($states && !in_array($state, $states, true)) $err = 'Choose your state from the list.';
    elseif ($countryCode === 'US' && $zip === '') $err = 'Enter your ZIP code.';
    elseif ($fulfillment === 'ship' && !empty($t['shipping_unmatched'])) $err = 'We do not deliver to that address yet. Check the state and ZIP code, or choose a pickup location.';
    elseif (strlen((string)$phoneDigits) < 7 || strlen((string)$phoneDigits) > 15) $err = 'Enter a phone number we can reach you on for delivery.';
    elseif ($fulfillment !== 'ship' && !in_array($fulfillment, $pickupIds, true)) $err = 'Choose a pickup location from the list.';
    elseif (!empty($_POST['apply_earnings']) && !$earningsUsable) $err = 'There is no earnings balance available to use on this order.';
    /* a first pack once, checked against the account and the email on this order (inc/plan_shop.php) */
    elseif (($__packs = pack_order_refusal($t['items'], $orderCountry, $email, $buyerId, false)) !== '') $err = $__packs;
    /* The order must cost what the page showed. If the total worked out now is different (the address changed the
       delivery price, the bag changed in another tab), nothing is ordered and no payment starts: the page comes back
       with the new total and says why. */
    elseif (($__changed = checkout_total_changed($_POST['shown_total'] ?? null, $_POST['shown_shipping'] ?? null, $t, $destName, $pickup)) !== '') $err = $__changed;
    elseif ($submissionKey === '') $err = 'This page was out of date. Check your order below, then place it again.';
    /* the unticked Smartship box must be ticked by the buyer: no payment starts without it */
    elseif ($isSubOrder && (string)($_POST['smartship_consent'] ?? '') !== '1') $err = $smartshipConsentMessage;
    /* an unpaid hold carries at most 12 of one product: said here, with the product named, before a payment starts */
    elseif (in_array($method, ['paystack','bank_transfer'], true) && ($__limit = payment_hold_limit_message($t)) !== '') $err = $__limit;
    /* counted last, so only attempts that reach payment use up the allowance */
    elseif (!rate_limit(rate_key('checkout'), 25, 3600)) $err = 'Too many order attempts from this connection in the last hour. '.payment_rate_wait_text(rate_key('checkout')).' Nothing was ordered or charged.';
    else {
      /* cut by characters, never bytes; the city, state and country are always part of the saved address */
      $address = checkout_address_line($line1, $city, $state, $zip, (string)$shopCountry['name']);
      $customer = [
        'email'=>$email, 'name'=>text_cut($name, 190), 'phone'=>text_cut($phone, 60),
        'address'=>$address, 'line1'=>text_cut($line1, 190), 'city'=>text_cut($city, 120),
        'state'=>text_cut($state, 80), 'zip'=>text_cut($zip, 20), 'country'=>$countryCode,
        'fulfillment'=>$fulfillment === 'ship' ? '' : $fulfillment,
        'user_id'=>$buyerId, 'purchaser_person_ref'=>$buyerPersonRef, 'marketing'=>!empty($_POST['marketing']),
      ];
      /* the consent record: the exact Smartship terms shown beside the button for this way of paying, kept in the
         payment's customer snapshot and copied to the Smartship's audit trail when it starts */
      if ($isSubOrder) $customer['smartship_consent'] = smartship_consent_record(smartship_bag_terms($t, $method));
      /* The referring Brand Partner is decided here, in the shopper's request: a Paystack webhook
         that settles the order later has no session. */
      if (function_exists('order_compensation_sponsor')) {
        $t['compensation_sponsor_id'] = order_compensation_sponsor($t + ['ambassador_ref' => substr((string)($_SESSION['mref'] ?? ''), 0, 40)], $email, $buyerId, $buyerPersonRef, (string)($t['price_channel'] ?? 'retail'));
      }
      $quote = null;
      if ($applyEarnings) {
        $quote = earnings_checkout_quote($db, $buyerId, $orderCountry, (float)$t['total'], $currency);
        if ($quote) $quote['person_ref'] = $buyerPersonRef;
        if (!$quote || (float)$quote['apply_local'] <= 0) $err = 'Your earnings balance changed and is no longer available. Choose another way to pay.';
      }
      /* Claim the form's token. Another request already holding it is placing this same order: wait for it and go
         where it goes. If it failed and gave the token back, this request takes over. */
      $claimedKey = '';
      if ($err === '') {
        $claim = checkout_submission_claim($db, $submissionKey);
        for ($__turn = 0; $claim === 'duplicate' && $__turn < 2; $__turn++) {
          $__other = checkout_submission_wait($db, $submissionKey);
          if ($__other === null) { $claim = checkout_submission_claim($db, $submissionKey); continue; }
          if ((string)$__other['status'] === 'done') $followSubmission($__other);
          break;
        }
        if ($claim === 'duplicate') { $err = 'Your order is still being placed. Wait a moment, then press the button again. It will not be placed twice. If this message is still here after a minute, check your email for your order confirmation. If there is none, reload this page and place the order again.'; $keepToken = true; }
        elseif ($claim === 'claimed') $claimedKey = $submissionKey;
        else error_log('checkout: m_checkout_submissions is unavailable, so this order has no double-submit guard (run the database migrations)');
      }
      $closedAttempt = '';
      /* The order (or the Paystack payment) exists: save the session first, then record where the shopper goes, so
         a waiting duplicate is only released once the bag is emptied and the order is remembered. */
      $placed = static function (string $kind, string $ref, string $url = '') use ($db, &$claimedKey): void {
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if ($claimedKey !== '') checkout_submission_finish($db, $claimedKey, $kind, $ref, $url);
      };
      $finish = static function (string $ref) use ($cu, $addr, $email, $customer, $placed) {
        $_SESSION['mlast_ref'] = $ref;
        if ($cu && function_exists('address_save')) {
          @address_save($cu['user_id'] ?? '', $email, ['name'=>$customer['name'],'line1'=>$customer['line1'],'city'=>$customer['city'],'state'=>$customer['state'],'zip'=>$customer['zip'],'phone'=>$customer['phone'],'is_default'=>$addr ? 0 : 1]);
        }
        if (function_exists('consent_record')) @consent_record($email, !empty($customer['marketing']), 'checkout');
        $_SESSION['m_lead_email'] = $email;
        $mailer = mailer_db();
        if ($mailer) { $st = mysqli_prepare($mailer, "UPDATE m_carts SET status='recovered' WHERE email=?"); mysqli_stmt_bind_param($st, 's', $email); @mysqli_stmt_execute($st); }
        if (function_exists('queue_welcome')) @queue_welcome($email, $customer['name'], 'checkout');
        unset($_SESSION['mcart'], $_SESSION['msub'], $_SESSION['mcode'], $_SESSION['mtax_state']);
        $placed('order', $ref);
        header('Location: /m/thankyou.php?ref='.urlencode($ref), true, 303);
        exit;
      };
      /* Two unpaid bank-transfer orders are the most one shopper can hold. The message says which match was found
         (email, phone or connection) and what the shopper can do: pay one, wait for it to lapse, pay another way, or
         write to us. There is no cancel button, so none is promised. */
      $__support = trim((string)company_setting('support_email'));
      $__lapse = ' An unpaid order is released '.bank_transfer_hold_hours().' hours after it is placed.'.($__support !== '' ? ' To cancel one sooner, write to '.$__support.'.' : '');
      $__payOne = ' Pay one of them and upload your proof, or choose another way to pay.';
      $failures = [
        'bank_account_missing'=>'Bank transfer is not available for this country yet. Choose another way to pay.',
        'bank_transfer_country_unsupported'=>'Bank transfer is not available for this country. Choose another way to pay.',
        'earnings_balance_insufficient'=>'Your earnings balance changed. Review the amount and try again.',
        'earnings_quote_stale'=>'Your earnings balance changed. Review the amount and try again.',
        'too_many_open_reservations'=>'You already have two bank-transfer orders waiting for payment.'.$__payOne.$__lapse,
        'too_many_open_reservations_phone'=>'Two bank-transfer orders with this phone number are already waiting for payment.'.$__payOne.$__lapse,
        'too_many_open_reservations_network'=>'Two bank-transfer orders placed from this internet connection are already waiting for payment.'.$__payOne.$__lapse,
      ];
      /* a stock failure names the item that ran out; a bag over the per-product limit names the product */
      $failureMessage = static function (string $code) use ($failures, $t): string { return $failures[$code] ?? payment_start_failure_message($code, $t); };
      /* One first pack, paid once (inc/plan_shop.php). Whatever the way of paying, the card attempt this browser left open is
         closed first; if Paystack still has it in hand, or a pack is waiting anywhere else, this one does not start. Asked
         here and not with the checks above, so a form sent twice follows its first copy instead of being refused by it. */
      if ($err === '' && pack_lines_hold_first($t['items'], $orderCountry)) {
        $closedAttempt = (string)($_SESSION['m_open_intent'] ?? '');
        $__earlier = payment_attempt_replace_previous();
        if (preg_match('/^UP-[A-F0-9]{8}$/', (string)($__earlier['paid'] ?? ''))) $finish((string)$__earlier['paid']);   /* it was paid after all: that payment is the order */
        $err = pack_order_refusal($t['items'], $orderCountry, $email, $buyerId);
      }
      if ($err === '' && $quote && !empty($quote['covers_total'])) {
        $result = earnings_pay_order_in_full($t, $customer, $quote, $currency);
        if (!empty($result['ok'])) $finish((string)$result['ref']);
        $err = $failureMessage((string)($result['code'] ?? '')) ?: 'We could not pay this order from your earnings. Nothing was taken; please try again.';
      } elseif ($err === '' && $method === 'paystack' && in_array('paystack', $methodKeys, true)) {
        $started = paystack_checkout_start($t, $customer, $currency, $quote);
        if (!empty($started['ok'])) {
          $_SESSION['m_paystack_ref'] = (string)$started['reference'];
          if ($closedAttempt !== '') payment_attempt_link_successor($closedAttempt, (string)$started['reference']);
          if ($cu && function_exists('address_save')) @address_save($cu['user_id'] ?? '', $email, ['name'=>$customer['name'],'line1'=>$customer['line1'],'city'=>$customer['city'],'state'=>$customer['state'],'zip'=>$customer['zip'],'phone'=>$customer['phone'],'is_default'=>$addr ? 0 : 1]);
          $placed('paystack', (string)$started['reference'], (string)$started['authorization_url']);
          header('Location: '.$started['authorization_url'], true, 303);
          exit;
        }
        /* the earlier Paystack payment from this browser went through after all: that payment is the order */
        if (($started['code'] ?? '') === 'previous_attempt_paid' && preg_match('/^UP-[A-F0-9]{8}$/', (string)($started['order_ref'] ?? ''))) $finish((string)$started['order_ref']);
        $err = ($started['code'] ?? '') === 'intent_create_failed'
          ? (payment_start_failure_message((string)($started['reason'] ?? ''), $t) ?: 'We could not prepare the payment. Nothing was charged. Check your bag and try again.')
          : 'We could not start the Paystack payment. Nothing was taken; please try again or choose another method.';
      } elseif ($err === '' && $method === 'bank_transfer' && in_array('bank_transfer', $methodKeys, true)) {
        $result = bank_transfer_reserve($t, $customer, $orderCountry, $currency, $quote);
        if (!empty($result['ok'])) $finish((string)$result['ref']);
        $err = $failureMessage((string)($result['code'] ?? '')) ?: 'We could not reserve your order. Nothing was taken; please try again.';
      } elseif ($err === '' && $method === 'reserve' && !array_intersect(['paystack','paypal','bank_transfer'], $methodKeys) && !$quote) {
        /* No way to pay online yet: reserve at this price, no stock held, no charge. Refused whenever Paystack, PayPal or
           bank transfer is offered, not only when the button is hidden: a hand-made reserve=1 post could otherwise hold
           unpaid orders that each keep a first-order code (security review 2026-12-03). */
        $o = create_order(['email'=>$email,'name'=>$customer['name'],'phone'=>$customer['phone'],'address'=>$customer['address'],
          'user_id'=>$buyerId,'purchaser_person_ref'=>$buyerPersonRef,'items'=>$t['items'],'subtotal'=>$t['subtotal'],'commissionable_subtotal'=>$t['commissionable_subtotal'],'commissionable_bv'=>$t['commissionable_bv'],'discount'=>$t['discount'] + $t['savings'] + ($t['qty_savings'] ?? 0),
          'shipping'=>$t['shipping'],'tax'=>$t['tax'],'tax_state'=>$t['tax_state'],'total'=>$t['total'],'code'=>$t['code'],'is_subscription'=>$isSubOrder ? 1 : 0,'source'=>'web']
          + array_intersect_key($t, array_flip(['currency','country_code','sales_rate','commission_rate','price_channel'])));
        if ($o) {
          try { payment_order_apply_checkout_fields_tx($db, (int)$o['id'], $customer); } catch (Throwable $ignored) {}
          @queue_order_confirmation($email, $customer['name'], $o['ref'], $t['items'], ['subtotal'=>$t['subtotal'],'savings'=>$t['savings'],'discount'=>$t['discount'] + ($t['qty_savings'] ?? 0),'shipping'=>$t['shipping'],'tax'=>$t['tax'],'tax_state'=>$t['tax_state'],'total'=>$t['total']], false);
          $finish((string)$o['ref']);
        }
        $err = 'We could not place your order. Please try again.';
      } elseif ($err === '') {
        $err = $quote ? 'Choose how to pay the rest of this order.' : 'Choose how you would like to pay.';
      }
      /* Every path that placed an order has left the page by now. Nothing was ordered: give the token back. */
      if ($claimedKey !== '') checkout_submission_release($db, $claimedKey);
    }
  }
}

$items = $t['items']; $sub = $t['subtotal']; $subSavings = $t['savings']; $qsav = $t['qty_savings'] ?? 0;
$disc = $t['discount']; $ship = $t['shipping']; $grand = $t['total']; $code = $t['code'];
/* Is the total firm? Not while delivery is still an estimate (no state yet) or the address has no delivery zone. */
$shipUnmatched = !$pickup && !empty($t['shipping_unmatched']);
$shipEstimated = checkout_quote_is_estimate($t, $dest, $pickup);
$totalFirm = !$shipEstimated && !$shipUnmatched;
$buttonAmount = $totalFirm ? ' &middot; '.esc($fmt($grand)) : '';
$formToken = ($keepToken && preg_match('/^[a-f0-9]{32}$/', $checkoutToken)) ? $checkoutToken : checkout_token_new();
$val = static function (string $key, string $default = '') { return isset($_POST[$key]) ? (string)$_POST[$key] : $default; };
$firstOf = static function (...$values): string { foreach ($values as $v) { $v = trim((string)($v ?? '')); if ($v !== '') return $v; } return ''; };
$selectedMethod = $val('method', $placeMethods[0]['method'] ?? '');
$selectedFulfillment = $val('fulfillment', 'ship');
$req = ' <span class="co-req" aria-hidden="true">*</span>';
/* The total, and what it includes, directly above the first button. Shown at phone widths, where the order summary
   sits below the payment block. Printed once. */
$totalLineShown = false;
$totalLine = static function () use (&$totalLineShown, $shipEstimated, $shipUnmatched, $pickup, $ship, $grand, $fmt, $countryCode): string {
  if ($totalLineShown) return '';
  $totalLineShown = true;
  if ($shipUnmatched) $html = '<span>Total</span><span class="co-total-note">We do not deliver to that address yet. Check the state'.($countryCode === 'US' ? ' and ZIP code' : ' and city').'.</span>';
  elseif ($shipEstimated) $html = '<span>Estimated total</span><b>'.esc($fmt($grand)).'</b><span class="co-total-note">Delivery is priced once you enter your state'.($countryCode === 'US' ? ' and ZIP code' : ' and city').'.</span>';
  else $html = '<span>Total</span><b>'.esc($fmt($grand)).'</b><span class="co-total-note">'.($pickup ? 'Pickup order, no delivery charge.' : ($ship == 0 ? 'Includes free delivery.' : 'Includes '.esc($fmt($ship)).' delivery.')).'</span>';
  return '<p class="co-total-line" data-q="total-line">'.$html.'</p>';
};
/* The Smartship terms beside the order button, with an unticked box the buyer must tick (auto-renewal laws: the terms
   next to the button, consent given separately). One sentence per way of paying; the one for the chosen way shows, and
   the server keeps the sentence for the way actually used (smartship_bag_terms). Printed once. */
$termsShown = false;
$termsBlock = static function () use (&$termsShown, $isSubOrder, $t, $placeMethods, $methodKeys, $selectedMethod, $earningsUsable): string {
  if ($termsShown || !$isSubOrder) return '';
  $termsShown = true;
  $ways = array_column($placeMethods, 'method');
  if (in_array('paypal', $methodKeys, true)) $ways[] = 'paypal';
  if (!$ways || $earningsUsable) $ways[] = 'bank_transfer';
  $ways = array_values(array_unique($ways));
  $show = in_array($selectedMethod, $ways, true) ? $selectedMethod : $ways[0];
  $html = '<div class="co-terms" id="co-smartship-terms" style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;margin:.6rem 0;font-size:.88rem;line-height:1.5">';
  foreach ($ways as $way) $html .= '<p data-terms-for="'.esc($way).'" style="margin:0 0 .6rem"'.($way === $show ? '' : ' hidden').'>'.esc(smartship_bag_terms($t, $way)).'</p>';
  $html .= '<label style="display:flex;gap:.55rem;align-items:flex-start;font-weight:600;cursor:pointer"><input type="checkbox" name="smartship_consent" value="1" required style="margin-top:.2rem;width:auto"> I agree to the Smartship terms above.</label></div>';
  return $html;
};
$CHECKOUT_MODE = true;   /* the page frame keeps the logo, "Secure checkout" and the bag only (m/inc/header.php); the form below is unchanged */
require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/cart.php">Bag</a> / Checkout</div><h1>Checkout</h1></div></div>
<section><div class="wrap">
  <?php if ($err): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem" role="alert"><?= esc($err) ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="auth-alert adm-ok" style="max-width:none;margin-bottom:1rem"><?= esc($notice) ?></div><?php endif; ?>
  <form method="post" action="/m/checkout.php" class="co-grid" id="checkout-form">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="checkout_token" value="<?= esc($formToken) ?>">
    <span data-q="shown" hidden><input type="hidden" name="shown_total" value="<?= esc(number_format((float)$grand, 2, '.', '')) ?>"><input type="hidden" name="shown_shipping" value="<?= esc(number_format((float)$ship, 2, '.', '')) ?>"></span>
    <div class="co-main">
      <div class="co-block">
        <h3>Contact</h3>
        <p class="co-reqnote">Fields marked <span class="co-req" aria-hidden="true">*</span> are required.</p>
        <div class="field"><label>Email (for your receipt &amp; tracking)<?= $req ?></label><input name="email" type="email" autocomplete="email" maxlength="190" value="<?= esc($val('email', (string)($businessPerson['canonical_email'] ?? ($cu['email'] ?? '')))) ?>" required></div>
        <div class="field"><label>Phone number<?= $req ?> <span style="color:var(--muted);font-weight:400">(the courier needs it to deliver)</span></label><input name="phone" type="tel" autocomplete="tel" value="<?= esc($val('phone', $firstOf($cu['telephone'] ?? '', $addr['phone'] ?? '', $businessPerson['phone'] ?? ''))) ?>" required minlength="7" maxlength="30"></div>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:.2rem 0 0;font-size:.84rem;color:var(--muted);cursor:pointer">
          <input type="checkbox" name="marketing" value="1" style="margin-top:.2rem"<?= !empty($_POST['marketing']) ? ' checked' : '' ?>> Email me offers, wellness tips &amp; replenishment reminders. Unsubscribe anytime.</label>
      </div>
      <div class="co-block">
        <h3>Delivery</h3>
        <?php if ($addr): ?><p style="font-size:.84rem;color:var(--forest);margin:-.3rem 0 .8rem">&#10003; Prefilled from your saved address &middot; <a href="/m/addresses.php" style="color:var(--forest);font-weight:600;text-decoration:underline">change</a>.</p><?php endif; ?>
        <div class="field"><label>Country</label>
          <p id="co-country" data-country="<?= esc($countryCode) ?>" style="margin:0;padding:.7rem .9rem;border:1px solid var(--line);border-radius:10px;background:var(--bone,#f6f1e7);color:var(--ink);font-weight:600"><?= esc((string)$shopCountry['name']) ?></p>
        </div>
        <div class="field-row">
          <div class="field"><label>First name<?= $req ?></label><input name="fname" autocomplete="given-name" maxlength="90" value="<?= esc($val('fname', (string)($cu['first_name'] ?? ''))) ?>" required></div>
          <div class="field"><label>Last name<?= $req ?></label><input name="lname" autocomplete="family-name" maxlength="90" value="<?= esc($val('lname', (string)($cu['last_name'] ?? ''))) ?>" required></div>
        </div>
        <div class="field"><label>Address<?= $req ?></label><input name="address" autocomplete="street-address" maxlength="190" value="<?= esc($val('address', trim(($addr['line1'] ?? '').(($addr['line2'] ?? '') !== '' ? ', '.$addr['line2'] : '')))) ?>" required></div>
        <div class="field-row">
          <div class="field"><label>City<?= $req ?></label><input name="city" autocomplete="address-level2" maxlength="120" value="<?= esc($val('city', $fieldCity)) ?>" required></div>
          <div class="field"><label>State<?= $req ?></label>
            <?php if ($states): $chosenState = $val('state', $fieldState); ?>
              <select name="state" autocomplete="address-level1" required><option value="">Choose a state</option>
                <?php if ($countryCode === 'US' && ($__c = shipping_us_state_code((string)$chosenState)) !== '') $chosenState = $__c; $__names = $countryCode === 'US' ? shipping_us_states() : []; ?>
                <?php foreach ($states as $s): ?><option value="<?= esc($s) ?>"<?= $s === $chosenState ? ' selected' : '' ?>><?= esc($__names[$s] ?? $s) ?></option><?php endforeach; ?>
              </select>
            <?php else: ?>
              <input name="state" autocomplete="address-level1" maxlength="80" value="<?= esc($val('state', $fieldState)) ?>" required>
            <?php endif; ?>
          </div>
        </div>
        <div class="field"><label><?= $countryCode === 'US' ? 'ZIP'.$req : 'Postal code <span style="color:var(--muted);font-weight:400">(optional)</span>' ?></label><input name="zip" autocomplete="postal-code" maxlength="20" value="<?= esc($val('zip', $fieldZip)) ?>"<?= $countryCode === 'US' ? ' required inputmode="numeric"' : '' ?>></div>
        <?php if ($pickupOptions): ?>
          <div class="field"><label>How would you like to receive it?</label>
            <label style="display:flex;gap:.5rem;align-items:center;font-weight:400"><input type="radio" name="fulfillment" value="ship"<?= $selectedFulfillment === 'ship' ? ' checked' : '' ?>> Deliver to my address</label>
            <?php foreach ($pickupOptions as $option): $pickupValue = 'stockist:'.(string)($option['stockist_id'] ?? ''); ?>
              <label style="display:flex;gap:.5rem;align-items:center;font-weight:400"><input type="radio" name="fulfillment" value="<?= esc($pickupValue) ?>"<?= $selectedFulfillment === $pickupValue ? ' checked' : '' ?>> Pick up from <?= esc((string)($option['label'] ?? 'stockist')) ?><?= !empty($option['city']) ? ', '.esc((string)$option['city']) : '' ?></label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="co-block co-pay">
        <h3>Payment</h3>
        <?php if ($smartshipGuest): /* no pay controls for a guest Smartship: an account first, or one-time */ ?>
          <div class="co-smartship-guest" style="border:1px solid var(--line);border-radius:12px;padding:14px 16px">
            <h4 style="margin:0 0 .3rem">Smartship needs an account</h4>
            <p style="margin:0 0 .8rem;color:var(--muted)">So you can skip, pause or cancel online any time.</p>
            <div class="mk-acts" style="display:flex;gap:.6rem;flex-wrap:wrap">
              <a class="btn btn-teal" href="/m/login.php?next=/m/checkout.php">Sign in</a>
              <a class="btn btn-out" href="/m/register.php?next=/m/checkout.php">Create account</a>
              <?php if (!function_exists('google_signin_button')) require_once __DIR__.'/inc/google_signin.php'; echo google_signin_button('/m/checkout.php', 'login', false); /* only with GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET set */ ?>
              <a class="btn btn-out" href="/m/add.php?subset=all&amp;sub=0&amp;t=<?= esc(csrf_token()) ?>">Buy one-time instead</a>
            </div>
          </div>
        <?php else: ?>
        <?php if ($earningsUsable): ?>
          <div style="border:1px solid var(--line);border-radius:12px;padding:14px 16px;margin-bottom:1rem">
            <label style="display:flex;gap:.6rem;align-items:flex-start;cursor:pointer">
              <input type="checkbox" name="apply_earnings" value="1" id="co-earnings" style="margin-top:.25rem"<?= !empty($_POST['apply_earnings']) ? ' checked' : '' ?>>
              <span data-q="earnings"><b>Use my earnings balance</b><br><span style="color:var(--muted);font-size:.88rem">Available: <?= esc($fmt($earningsQuote['available_local'])) ?> (<?= esc(number_format((float)$earningsQuote['available_points'], 2)) ?> points at <?= esc($fmt($earningsQuote['commission_rate'])) ?> a point).
              <?php if (!empty($earningsQuote['covers_total'])): ?>Your earnings cover this order in full.<?php else: ?><?= esc($fmt($earningsQuote['apply_local'])) ?> comes from your earnings; you pay the remaining <?= esc($fmt($earningsQuote['remainder'])) ?> by Paystack or bank transfer below.<?php endif; ?></span></span>
            </label>
          </div>
        <?php endif; ?>
        <?php if ($placeMethods): ?>
          <div id="co-methods">
          <?php foreach ($placeMethods as $m): ?>
            <label style="display:flex;gap:.6rem;align-items:flex-start;border:1px solid var(--line);border-radius:12px;padding:12px 14px;margin-bottom:.6rem;cursor:pointer">
              <input type="radio" name="method" value="<?= esc($m['method']) ?>" style="margin-top:.25rem"<?= $selectedMethod === $m['method'] ? ' checked' : '' ?>>
              <span><b><?= esc($m['label']) ?></b><br><span style="color:var(--muted);font-size:.86rem"><?= esc($m['description']) ?></span></span>
            </label>
          <?php endforeach; ?>
          </div>
          <?= $termsBlock() ?>
          <?= $totalLine() ?>
          <button class="btn btn-teal co-submit" type="submit" style="width:100%;justify-content:center;font-size:1rem;padding:1.05rem;margin-top:.4rem"><span data-q="place-label">Place order<?= $buttonAmount ?></span></button>
        <?php elseif ($earningsUsable && !empty($earningsQuote['covers_total'])): ?>
          <?= $termsBlock() ?>
          <?= $totalLine() ?>
          <button class="btn btn-teal co-submit" type="submit" style="width:100%;justify-content:center;font-size:1rem;padding:1.05rem"><span data-q="earnings-label">Pay<?= $totalFirm ? ' '.esc($fmt($grand)) : '' ?> from my earnings</span></button>
        <?php endif; ?>
        <?php if (in_array('paypal', $methodKeys, true)): ?>
          <?= $termsBlock() ?>
          <?= $totalLine() ?>
          <p class="co-paynote" style="margin-top:1rem"><?php if ($isSubOrder): /* a guest card cannot be saved for renewals: a Smartship bag pays with a PayPal account */ ?>Pay with your PayPal account. Smartship renews through the same PayPal account.<?php else: ?><?= $placeMethods ? 'Or pay' : 'Pay' ?> securely with <b>PayPal</b> or any major card. No PayPal account needed.<?php endif; ?><?= $earningsUsable ? ' PayPal cannot be combined with your earnings balance.' : '' ?></p>
          <div id="paypal-buttons"></div>
          <div id="pp-err" class="auth-alert" style="display:none;margin-top:.7rem" role="alert"></div>
          <noscript><div class="auth-alert" style="margin-top:.7rem">PayPal needs JavaScript. Turn it on in your browser, then reload this page to pay.</div></noscript>
        <?php endif; ?>
        <?php if (!in_array('bank_transfer', $methodKeys, true)): ?>
          <?php if (!$methods): ?>
            <p class="co-paynote">&#128274; Online payment is opening shortly. Reserve your order now at this price: <b>you won&rsquo;t be charged yet</b>. We&rsquo;ll email you a secure link to complete payment, then it ships.</p>
            <?= $termsBlock() ?>
            <?= $totalLine() ?>
            <button class="btn btn-teal co-submit" type="submit" name="reserve" value="1" style="width:100%;justify-content:center;font-size:1rem;padding:1.05rem"><span data-q="reserve-label">Reserve my order<?= $buttonAmount ?></span></button>
          <?php endif; ?>
        <?php endif; ?>
        <?php endif; /* $smartshipGuest */ ?>
        <p class="auth-fine">By placing your order you agree to our <a href="/m/legal.php?doc=terms">Terms</a>, <a href="/m/legal.php?doc=shipping">Shipping policy</a> and <a href="/m/legal.php?doc=returns">Returns &amp; guarantee</a>.<?php if (array_intersect($methodKeys, ['paypal', 'paystack'])): /* only where a card or PayPal can be used: not on a reserved or bank-transfer order (go-live audit #136) */ ?> If you pay by card or PayPal, your statement will show <b><?= esc(company_setting('statement')) ?></b>.<?php endif; ?> These statements have not been evaluated by the FDA.</p>
      </div>
    </div>
    <aside class="co-side">
      <div class="csum" data-q="summary">
        <h3 style="font-family:var(--font);font-weight:600;font-size:1.3rem;margin-bottom:1rem">Your order</h3>
        <?php foreach ($items as $it): $__ip = product((int)$it['product_id']); /* each line with its picture, 48 px (mobile build, 2026-12-07) */ ?>
          <div class="acct-row co-li"><span class="co-li-n"><?php if ($__ip): ?><span class="co-li-pic"><?= product_small_pic_html($__ip, '44px') ?></span><?php endif; ?><span><?= esc($it['name']) ?> &times; <?= (int)$it['qty'] ?><?= $it['sub']?' <span class="subtag" style="font-size:.6rem">&#8635; Sub</span>':'' ?></span></span><b><?= esc($fmt($it['line'])) ?></b></div>
        <?php endforeach; ?>
        <div class="line" style="margin-top:.8rem"><span>Subtotal</span><b><?= esc($fmt($sub)) ?></b></div>
        <?php if ($subSavings>0): ?><div class="line" style="color:var(--forest)"><span>Smartship saving</span><b>&minus;<?= esc($fmt($subSavings)) ?></b></div><?php endif; ?>
        <?php if ($qsav>0): ?><div class="line" style="color:var(--forest)"><span>Mix &amp; save</span><b>&minus;<?= esc($fmt($qsav)) ?></b></div><?php endif; ?>
        <?php if ($disc>0): ?><div class="line" style="color:var(--clay)"><span>Discount (<?= esc($code) ?>)</span><b>&minus;<?= esc($fmt($disc)) ?></b></div><?php endif; ?>
        <?php
          $shipLabel = 'Shipping';
          if ($pickup) $shipLabel .= ' (pickup)';
          elseif ($shipEstimated) $shipLabel .= ' (estimate)';
          elseif (!$shipUnmatched && !empty($t['shipping_zone']) && empty($t['shipping_estimated'])) $shipLabel .= ' ('.esc($t['shipping_zone']).')';
          $shipAmount = $shipUnmatched ? 'Not available' : ($pickup ? 'No charge' : ($ship == 0 ? 'FREE' : esc($fmt($ship))));
        ?>
        <div class="line"><span><?= $shipLabel ?></span><b><?= $shipAmount ?></b></div>
        <?php if ($shipUnmatched): ?><p style="font-size:.78rem;color:var(--clay);margin:-.2rem 0 .5rem">We do not deliver to that address yet. Check the state<?= $countryCode === 'US' ? ' and ZIP code' : ' and city' ?>.</p>
        <?php elseif ($shipEstimated): ?><p style="font-size:.78rem;color:var(--muted);margin:-.2rem 0 .5rem">Enter your state<?= $countryCode === 'US' ? ' and ZIP code' : ' and city' ?> to see your exact delivery price.</p>
        <?php elseif (!$pickup && !empty($t['shipping_eta'])): ?><p style="font-size:.78rem;color:var(--muted);margin:-.2rem 0 .5rem">Delivery: <?= esc($t['shipping_eta']) ?></p><?php endif; ?>
        <?php if ((float)($t['tax'] ?? 0) > 0): ?><div class="line"><span>Tax<?= !empty($t['tax_state']) ? ' ('.esc($t['tax_state']).')' : '' ?></span><b><?= esc($fmt($t['tax'])) ?></b></div><?php elseif (function_exists('tax_rate_for') && (float)getenv('TAX_RATE') > 0): ?><div class="line" style="color:var(--muted);font-size:.85rem"><span>Sales tax (<?= esc(strtoupper((string)getenv('TAX_STATE'))) ?> addresses)</span><b>added at confirmation</b></div><?php endif; ?>
        <div class="tot"><span><?= $shipEstimated ? 'Estimated total' : ($shipUnmatched ? 'Total before delivery' : 'Total') ?></span><span><?= esc($fmt($grand)) ?></span></div>
        <p style="font-size:.78rem;color:var(--muted);margin-top:.9rem">Secure checkout<?= money_back_line() !== '' ? ' &middot; '.esc(money_back_line()) : '' ?><?= impact_program_enabled() ? ' &middot; every order gives back via Upward Revive' : '' ?>.</p>
      </div>
    </aside>
  </form>
</div></section>
<script>
(function(){
  var f=document.getElementById('checkout-form');if(!f)return;
  var each=function(list,fn){Array.prototype.forEach.call(list,fn);};

  /* One quote for everything. When the state, ZIP, city or pickup choice changes, the server prices the order again
     (nothing is ordered) and every figure on the page is replaced from that one reply: the order summary, the amount
     on the button, the total above it and the total posted back with the form. */
  var busy=false,again=false;
  function swap(html){var d=new DOMParser().parseFromString(html,'text/html');
    each(d.querySelectorAll('[data-q]'),function(n){var o=document.querySelector('[data-q="'+n.getAttribute('data-q')+'"]');if(o)o.innerHTML=n.innerHTML;});}
  function requote(){if(busy){again=true;return;}busy=true;var fd=new FormData(f);fd.set('act','country');
    fetch(location.pathname+location.search,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.text();}).then(swap).catch(function(){}).then(function(){busy=false;if(again){again=false;requote();}});}
  window.upwCheckoutRequote=requote;
  ['state','zip','city'].forEach(function(n){var e=f.elements[n];if(e&&e.addEventListener)e.addEventListener('change',requote);});
  each(f.querySelectorAll('input[name=fulfillment]'),function(e){e.addEventListener('change',requote);});
  /* the Smartship terms follow the way of paying chosen (a card renews on that card, a bank transfer by bank transfer) */
  each(f.querySelectorAll('input[name=method]'),function(e){e.addEventListener('change',function(){if(!e.checked)return;var ps=f.querySelectorAll('[data-terms-for]'),hit=false;each(ps,function(p){if(p.getAttribute('data-terms-for')===e.value)hit=true;});if(hit)each(ps,function(p){p.hidden=p.getAttribute('data-terms-for')!==e.value;});});});

  /* Abandoned checkout: once the email is filled in and "Email me offers" is ticked, the bag is saved for that address
     (m/save-bag.php), so a reminder can bring the shopper back if they leave. Nothing is sent without the tick; unticking
     it takes back what was saved. */
  (function(){
    var em=f.elements.email,mk=f.elements.marketing,tk=f.elements.csrf,last='';
    if(!em||!mk||!tk||!window.fetch||!window.FormData)return;
    function post(email,on){var fd=new FormData();fd.append('csrf',tk.value);fd.append('email',email);fd.append('marketing_consent',on?'1':'0');
      fetch('/m/save-bag.php',{method:'POST',body:fd,credentials:'same-origin',keepalive:true}).catch(function(){});}
    function saveBag(){var v=String(em.value||'').trim().toLowerCase();
      if(!mk.checked){if(last){post(last,false);last='';}return;}
      if(!v||v===last||(em.checkValidity&&!em.checkValidity()))return;
      last=v;post(v,true);}
    em.addEventListener('blur',saveBag);em.addEventListener('change',saveBag);mk.addEventListener('change',saveBag);
    if(mk.checked&&em.value)saveBag();
  })();

  /* One order per click: the first submit shows "Placing your order" and later clicks do nothing. The buttons are
     disabled a moment later, not at once, so the clicked button's own value still goes with the form. */
  var sent=false;
  f.addEventListener('submit',function(e){
    if(sent){e.preventDefault();return;}
    sent=true;
    var all=f.querySelectorAll('.co-submit'),b=(e.submitter&&e.submitter.classList&&e.submitter.classList.contains('co-submit'))?e.submitter:all[0];
    if(b){var l=b.querySelector('span')||b;b.setAttribute('data-label',l.innerHTML);l.textContent='Placing your order…';b.setAttribute('aria-busy','true');}
    setTimeout(function(){each(all,function(x){x.disabled=true;});},0);
  });
  /* Back from the next page: the button works again. */
  window.addEventListener('pageshow',function(e){if(!e.persisted)return;sent=false;
    each(f.querySelectorAll('.co-submit'),function(x){x.disabled=false;x.removeAttribute('aria-busy');var l=x.querySelector('span')||x,old=x.getAttribute('data-label');if(old!==null){l.innerHTML=old;x.removeAttribute('data-label');}});});
})();
</script>
<?php if (in_array('paypal', $methodKeys, true)): ?>
<script src="https://www.paypal.com/sdk/js?client-id=<?= esc(paypal_client_id()) ?>&currency=<?= esc(paypal_currency()) ?><?= $isSubOrder ? '&disable-funding=card,paylater' : '' /* Smartship: only a PayPal account can be saved for the renewals */ ?>"></script>
<script>
(function(){
  var form=document.getElementById('checkout-form'),box=document.getElementById('pp-err'),told=false,stage='';
  function say(m){if(!box)return;box.textContent=m;box.style.display=m?'block':'none';told=!!m;}
  var notLoaded='PayPal did not load, so you cannot pay on this page yet. Check your connection, turn off any ad or content blocker for this site, then reload the page. Nothing has been charged.';
  if(!window.paypal){say(notLoaded);return;}
  function fieldName(el){var w=el.closest?el.closest('.field'):null,l=w?w.querySelector('label'):null,t=l?l.textContent:'';
    t=t.replace(/\(.*?\)/g,'').replace(/\*/g,'').replace(/\s+/g,' ').trim();if(!t)return 'details';
    return /^[A-Z][a-z]/.test(t)?t.charAt(0).toLowerCase()+t.slice(1):t;}
  paypal.Buttons({
    style:{color:'gold',shape:'pill',label:'paypal',height:48},
    /* The PayPal buttons sit outside the form's own check, so the form is checked here before PayPal opens. */
    onClick:function(data,actions){
      say('');stage='';
      var bad=form.querySelector('input:invalid,select:invalid,textarea:invalid');
      if(bad){say(bad.name==='smartship_consent'?<?= json_encode($smartshipConsentMessage) ?>:'Fill in your '+fieldName(bad)+' before you pay.');if(form.reportValidity)form.reportValidity();try{bad.focus();}catch(e){}return actions.reject();}
      if(window.upwAddPaymentInfo)window.upwAddPaymentInfo('paypal');
      return actions.resolve();
    },
    createOrder:function(){
      stage='create';
      return fetch('/m/paypal.php?action=create',{method:'POST',body:new FormData(form),credentials:'same-origin'})
        .then(function(r){return r.json().catch(function(){return {};}).then(function(d){
          /* an earlier payment from this browser went through after all: that is the order */
          if(d.paid_ref){location.href='/m/thankyou.php?ref='+encodeURIComponent(d.paid_ref);throw new Error('already_paid');}
          if(!r.ok||!d.id){
            /* the server says exactly what is wrong (a missing phone, a state, an address we do not deliver to, the
               item that sold out) */
            say(d.error||'We could not start the PayPal payment. Nothing has been charged. Please try again.');
            if(d.total_changed&&window.upwCheckoutRequote)window.upwCheckoutRequote();
            throw new Error(d.error||'create_failed');
          }
          return d.id;
        });});
    },
    onApprove:function(data){
      stage='capture';
      var body=new FormData();
      body.append('csrf',(document.querySelector('input[name=csrf]')||{}).value||'');
      body.append('order',data.orderID||'');
      return fetch('/m/paypal.php?action=capture',{method:'POST',body:body,credentials:'same-origin'})
        .then(function(r){return r.json();})
        .then(function(d){
          if(d.ok){location.href='/m/thankyou.php?ref='+encodeURIComponent(d.ref);}
          else{say(d.error||'Payment could not be completed.');}
        });
    },
    /* The shopper closed PayPal without paying: the products held for this attempt go back on sale at once, and the
       page says where things stand. */
    onCancel:function(data){
      var body=new FormData();
      body.append('csrf',(document.querySelector('input[name=csrf]')||{}).value||'');
      body.append('order',(data&&data.orderID)||'');
      fetch('/m/paypal.php?action=cancel',{method:'POST',body:body,credentials:'same-origin'}).catch(function(){});
      say('PayPal was closed before the payment was made, so nothing was charged. Your bag is as you left it. Press the PayPal button when you are ready.');
    },
    onError:function(){
      if(told)return;
      say(stage==='capture'
        ?'We could not confirm your payment from this page. Do not pay again. Check your email for the order confirmation, or contact us and we will confirm it.'
        :'PayPal could not start the payment, and nothing has been charged. Please try again, or reload the page.');
    }
  }).render('#paypal-buttons').catch(function(){say(notLoaded);});
})();
</script>
<?php endif; ?>
<?php
/* InitiateCheckout (Meta) / begin_checkout (Google) when the page opens, not again when a placed order comes back with a
   message. AddPaymentInfo once, when the shopper picks how to pay: a payment choice, the PayPal button, or placing the
   order with the method already chosen. Both carry the bag's products. */
$checkoutTrack = ['value' => round((float)$grand, 2), 'currency' => (string)$currency]
  + track_contents(array_map(static function ($it) { return ['product_id' => (int)$it['product_id'], 'qty' => (int)$it['qty'], 'price' => (float)$it['price'], 'name' => (string)$it['name']]; }, $items));
?>
<script>(function(){try{
  var base=<?= json_encode($checkoutTrack, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,picked=false;
  <?php if (!$isPost): ?>if(window.upwEvent)upwEvent('InitiateCheckout',base);<?php endif; ?>
  window.upwAddPaymentInfo=function(method){if(picked||!method||!window.upwEvent)return;picked=true;var p={},k;for(k in base)if(Object.prototype.hasOwnProperty.call(base,k))p[k]=base[k];p.payment_type=String(method);upwEvent('AddPaymentInfo',p);};
  var f=document.getElementById('checkout-form');if(!f)return;
  f.addEventListener('change',function(e){var t=e.target;if(t&&t.name==='method'&&t.checked)window.upwAddPaymentInfo(t.value);});
  f.addEventListener('submit',function(){var c=f.querySelector('input[name=method]:checked'),en=f.querySelector('input[name=apply_earnings]:checked');if(c)window.upwAddPaymentInfo(c.value);else if(en)window.upwAddPaymentInfo('earnings');});
}catch(e){}})();</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
