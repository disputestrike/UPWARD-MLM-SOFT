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

if (!checkout_enabled()) {
  http_response_code(503);
  header('Retry-After: 3600');
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Checkout is temporarily unavailable while payment verification is being upgraded.';
  exit;
}

$cart = $_SESSION['mcart'] ?? [];
if (!$cart) { header('Location: /m/cart.php'); exit; }
$subs = subscriptions_enabled() ? ($_SESSION['msub'] ?? []) : [];
$isSubOrder = !empty($subs);
$cu = current_user();
$businessPerson = business_current_person();
$buyerId = $businessPerson ? (string)$businessPerson['legacy_distributor_id'] : (string)($cu['user_id'] ?? '');
$buyerPersonRef = $businessPerson ? (string)$businessPerson['person_ref'] : '';
$addr = $cu ? address_default($cu['user_id'] ?? '', $cu['email'] ?? '') : null;
$db = orders_db();
$err = ''; $notice = '';

/* Country: prices, currency and payment methods follow the shopper's country. Choosing a
   different country here re-prices the bag before anything is charged. */
$countries = countries_all(true);
$shopCountry = country_current();
$pickupOptions = function_exists('stockist_pickup_options') ? (array)stockist_pickup_options((string)$shopCountry['country_code']) : [];

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && csrf_ok($_POST['csrf'] ?? '')) {
  $postedCountry = strtoupper(trim((string)($_POST['country'] ?? '')));
  if ($postedCountry !== '' && $postedCountry !== (string)$shopCountry['country_code'] && isset($countries[$postedCountry])) {
    country_set_current($postedCountry);
    $shopCountry = country_current();
    $pickupOptions = function_exists('stockist_pickup_options') ? (array)stockist_pickup_options((string)$shopCountry['country_code']) : [];
    $notice = 'Prices are now shown for '.$shopCountry['name'].'. Check your total and payment method, then place your order.';
    $post = false;   /* re-price only; nothing is ordered on a country change */
  } elseif (($_POST['act'] ?? '') === 'country') {
    $post = false;
  }
}

/* The delivery address typed so far prices delivery; a US state typed as a name ("Texas") is read as its code. */
$postedState = trim((string)($_POST['state'] ?? ''));
if ((string)$shopCountry['country_code'] === 'US' && ($__code = shipping_us_state_code($postedState)) !== '') { $postedState = $__code; $_POST['state'] = $__code; }
$postedZip = trim((string)($_POST['zip'] ?? '')); $postedCity = trim((string)($_POST['city'] ?? ''));
if ($postedState !== '' || $postedZip !== '' || $postedCity !== '') $_SESSION['mship_to'] = ['state'=>$postedState, 'zip'=>$postedZip, 'city'=>$postedCity];
$t = cart_compute($postedState, $postedZip, $postedCity);
if (empty($t['items'])) { header('Location: /m/cart.php'); exit; }
$currency = payment_totals_currency($t);
$orderCountry = payment_order_country($t);
$countryCode = (string)$shopCountry['country_code'];
$states = checkout_states_for($countryCode);
$isPartner = $businessPerson !== null;
$methods = payment_methods_for($orderCountry, (float)$t['total'], $isPartner);
$methodKeys = array_column($methods, 'method');
$earningsQuote = ($isPartner && in_array('earnings', $methodKeys, true) && $db)
  ? earnings_checkout_quote($db, $buyerId, $orderCountry, (float)$t['total'], $currency) : null;
$earningsUsable = $earningsQuote && (float)$earningsQuote['apply_local'] > 0;
$placeMethods = array_values(array_filter($methods, static function ($m) { return in_array($m['method'], ['paystack','bank_transfer'], true); }));
$fmt = static function ($amount) use ($currency) { return money_in((float)$amount, $currency); };

if ($post) {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $err = 'Your session expired. Please try again.'; }
  elseif (!rate_limit(rate_key('checkout'), 25, 3600)) { $err = 'Too many attempts. Please wait a moment and try again.'; }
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
    $fulfillment = (string)($_POST['fulfillment'] ?? 'ship');
    $pickupIds = array_map(static function ($o) { return 'stockist:'.(string)($o['stockist_id'] ?? ''); }, $pickupOptions);
    $method = !empty($_POST['reserve']) ? 'reserve' : (string)($_POST['method'] ?? '');
    $applyEarnings = !empty($_POST['apply_earnings']) && $earningsUsable;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid email address.';
    elseif (promotions_enabled() && (string)($_SESSION['mcode'] ?? '') !== '' && function_exists('promo_first_order_blocked') && function_exists('promo_lookup') && promo_first_order_blocked(promo_lookup((string)$_SESSION['mcode']), $email)) { $err = 'Code '.strtoupper((string)$_SESSION['mcode']).' is for a first order with us. It has been removed; your bag is priced without it.'; unset($_SESSION['mcode']); }
    elseif ($first === '' || $last === '' || $line1 === '' || $city === '' || $state === '') $err = 'Complete your name and delivery address.';
    elseif ($states && !in_array($state, $states, true)) $err = 'Choose your state from the list.';
    elseif ($countryCode === 'US' && $zip === '') $err = 'Enter your ZIP code.';
    elseif ($fulfillment === 'ship' && !empty($t['shipping_unmatched'])) $err = 'We do not deliver to that address yet. Check the state and ZIP code, or choose a pickup location.';
    elseif (strlen((string)$phoneDigits) < 7 || strlen((string)$phoneDigits) > 15) $err = 'Enter a phone number we can reach you on for delivery.';
    elseif ($fulfillment !== 'ship' && !in_array($fulfillment, $pickupIds, true)) $err = 'Choose a pickup location from the list.';
    elseif (!empty($_POST['apply_earnings']) && !$earningsUsable) $err = 'There is no earnings balance available to use on this order.';
    else {
      $address = trim($line1.', '.$city.' '.$state.' '.$zip, ', ').', '.$shopCountry['name'];
      $customer = [
        'email'=>$email, 'name'=>substr($name, 0, 190), 'phone'=>substr($phone, 0, 60),
        'address'=>substr($address, 0, 1000), 'line1'=>substr($line1, 0, 190), 'city'=>substr($city, 0, 120),
        'state'=>substr($state, 0, 80), 'zip'=>substr($zip, 0, 20), 'country'=>$countryCode,
        'fulfillment'=>$fulfillment === 'ship' ? '' : $fulfillment,
        'user_id'=>$buyerId, 'purchaser_person_ref'=>$buyerPersonRef, 'marketing'=>!empty($_POST['marketing']),
      ];
      /* The referring Brand Partner is decided here, in the shopper's request: a Paystack webhook
         that settles the order later has no session. */
      if (function_exists('order_compensation_sponsor')) {
        $t['compensation_sponsor_id'] = order_compensation_sponsor($t + ['ambassador_ref' => substr((string)($_SESSION['mref'] ?? ''), 0, 40)], $email, $buyerId, $buyerPersonRef, (string)($t['price_channel'] ?? 'retail'));
      }
      /* Collected from a stockist: no delivery charge. */
      if ($fulfillment !== 'ship' && (float)($t['shipping'] ?? 0) > 0) { $t['total'] = round((float)$t['total'] - (float)$t['shipping'], 2); $t['shipping'] = 0.0; }
      $quote = null;
      if ($applyEarnings) {
        $quote = earnings_checkout_quote($db, $buyerId, $orderCountry, (float)$t['total'], $currency);
        if ($quote) $quote['person_ref'] = $buyerPersonRef;
        if (!$quote || (float)$quote['apply_local'] <= 0) $err = 'Your earnings balance changed and is no longer available. Choose another way to pay.';
      }
      $finish = static function (string $ref) use ($cu, $addr, $email, $customer) {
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
        header('Location: /m/thankyou.php?ref='.urlencode($ref), true, 303);
        exit;
      };
      $failures = [
        'inventory_unavailable'=>'Some items in your bag just sold out. Update your bag and try again.',
        'bank_account_missing'=>'Bank transfer is not available for this country yet. Choose another way to pay.',
        'earnings_balance_insufficient'=>'Your earnings balance changed. Review the amount and try again.',
        'too_many_open_reservations'=>'You already have two bank-transfer orders waiting for payment. Pay or cancel one of them first.',
      ];
      if ($err === '' && $quote && !empty($quote['covers_total'])) {
        $result = earnings_pay_order_in_full($t, $customer, $quote, $currency);
        if (!empty($result['ok'])) $finish((string)$result['ref']);
        $err = $failures[$result['code'] ?? ''] ?? 'We could not pay this order from your earnings. Nothing was taken; please try again.';
      } elseif ($err === '' && $method === 'paystack' && in_array('paystack', $methodKeys, true)) {
        $started = paystack_checkout_start($t, $customer, $currency, $quote);
        if (!empty($started['ok'])) {
          $_SESSION['m_paystack_ref'] = (string)$started['reference'];
          if ($cu && function_exists('address_save')) @address_save($cu['user_id'] ?? '', $email, ['name'=>$customer['name'],'line1'=>$customer['line1'],'city'=>$customer['city'],'state'=>$customer['state'],'zip'=>$customer['zip'],'phone'=>$customer['phone'],'is_default'=>$addr ? 0 : 1]);
          header('Location: '.$started['authorization_url'], true, 303);
          exit;
        }
        $err = ($started['code'] ?? '') === 'intent_create_failed'
          ? 'Some items may have just sold out, or the payment could not be prepared. Check your bag and try again.'
          : 'We could not start the Paystack payment. Nothing was taken; please try again or choose another method.';
      } elseif ($err === '' && $method === 'bank_transfer' && in_array('bank_transfer', $methodKeys, true)) {
        $result = bank_transfer_reserve($t, $customer, $orderCountry, $currency, $quote);
        if (!empty($result['ok'])) $finish((string)$result['ref']);
        $err = $failures[$result['code'] ?? ''] ?? 'We could not reserve your order. Nothing was taken; please try again.';
      } elseif ($err === '' && $method === 'reserve' && !in_array('bank_transfer', $methodKeys, true) && !$quote) {
        /* No way to pay online yet: reserve at this price, no stock held, no charge. */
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
    }
  }
}

$items = $t['items']; $sub = $t['subtotal']; $subSavings = $t['savings']; $qsav = $t['qty_savings'] ?? 0;
$disc = $t['discount']; $ship = $t['shipping']; $grand = $t['total']; $code = $t['code'];
$val = static function (string $key, string $default = '') { return isset($_POST[$key]) ? (string)$_POST[$key] : $default; };
$selectedMethod = $val('method', $placeMethods[0]['method'] ?? '');
$selectedFulfillment = $val('fulfillment', 'ship');
require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/cart.php">Bag</a> / Checkout</div><h1>Checkout</h1></div></div>
<section><div class="wrap">
  <?php if ($err): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem"><?= esc($err) ?></div><?php endif; ?>
  <?php if ($notice): ?><div class="auth-alert adm-ok" style="max-width:none;margin-bottom:1rem"><?= esc($notice) ?></div><?php endif; ?>
  <form method="post" action="/m/checkout.php" class="co-grid" id="checkout-form">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <div class="co-main">
      <div class="co-block">
        <h3>Contact</h3>
        <div class="field"><label>Email (for your receipt &amp; tracking)</label><input name="email" type="email" autocomplete="email" value="<?= esc($val('email', (string)($businessPerson['canonical_email'] ?? ($cu['email'] ?? '')))) ?>" required></div>
        <div class="field"><label>Phone <span style="color:var(--muted);font-weight:400">(for delivery updates)</span></label><input name="phone" type="tel" autocomplete="tel" value="<?= esc($val('phone', (string)($cu['telephone'] ?? ($addr['phone'] ?? ($businessPerson['phone'] ?? ''))))) ?>" required minlength="7" maxlength="30"></div>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:.2rem 0 0;font-size:.84rem;color:var(--muted);cursor:pointer">
          <input type="checkbox" name="marketing" value="1" style="margin-top:.2rem"<?= !empty($_POST['marketing']) ? ' checked' : '' ?>> Email me offers, wellness tips &amp; replenishment reminders. Unsubscribe anytime.</label>
      </div>
      <div class="co-block">
        <h3>Delivery</h3>
        <?php if ($addr): ?><p style="font-size:.84rem;color:var(--forest);margin:-.3rem 0 .8rem">&#10003; Prefilled from your saved address &mdash; <a href="/m/addresses.php" style="color:var(--forest);font-weight:600;text-decoration:underline">change</a>.</p><?php endif; ?>
        <div class="field"><label>Country</label>
          <select name="country" id="co-country" autocomplete="country">
            <?php foreach ($countries as $c): ?><option value="<?= esc($c['country_code']) ?>"<?= $c['country_code'] === $countryCode ? ' selected' : '' ?>><?= esc($c['name']) ?> (<?= esc($c['currency']) ?>)</option><?php endforeach; ?>
          </select>
          <noscript><button class="btn btn-out" type="submit" name="act" value="country" style="margin-top:.4rem">Update prices for this country</button></noscript>
        </div>
        <div class="field-row">
          <div class="field"><label>First name</label><input name="fname" autocomplete="given-name" value="<?= esc($val('fname', (string)($cu['first_name'] ?? ''))) ?>" required></div>
          <div class="field"><label>Last name</label><input name="lname" autocomplete="family-name" value="<?= esc($val('lname', (string)($cu['last_name'] ?? ''))) ?>" required></div>
        </div>
        <div class="field"><label>Address</label><input name="address" autocomplete="street-address" value="<?= esc($val('address', trim(($addr['line1'] ?? '').(($addr['line2'] ?? '') !== '' ? ', '.$addr['line2'] : '')))) ?>" required></div>
        <div class="field-row">
          <div class="field"><label>City</label><input name="city" autocomplete="address-level2" value="<?= esc($val('city', (string)($addr['city'] ?? ''))) ?>" required></div>
          <div class="field"><label>State</label>
            <?php if ($states): $chosenState = $val('state', (string)($addr['state'] ?? '')); ?>
              <select name="state" autocomplete="address-level1" required><option value="">Choose a state</option>
                <?php if ($countryCode === 'US' && ($__c = shipping_us_state_code((string)$chosenState)) !== '') $chosenState = $__c; $__names = $countryCode === 'US' ? shipping_us_states() : []; ?>
                <?php foreach ($states as $s): ?><option value="<?= esc($s) ?>"<?= $s === $chosenState ? ' selected' : '' ?>><?= esc($__names[$s] ?? $s) ?></option><?php endforeach; ?>
              </select>
            <?php else: ?>
              <input name="state" autocomplete="address-level1" value="<?= esc($val('state', (string)($addr['state'] ?? ''))) ?>" required>
            <?php endif; ?>
          </div>
        </div>
        <div class="field"><label><?= $countryCode === 'US' ? 'ZIP' : 'Postal code <span style="color:var(--muted);font-weight:400">(if you have one)</span>' ?></label><input name="zip" autocomplete="postal-code" value="<?= esc($val('zip', (string)($addr['zip'] ?? ''))) ?>"<?= $countryCode === 'US' ? ' required' : '' ?>></div>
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
        <?php if ($earningsUsable): ?>
          <div style="border:1px solid var(--line);border-radius:12px;padding:14px 16px;margin-bottom:1rem">
            <label style="display:flex;gap:.6rem;align-items:flex-start;cursor:pointer">
              <input type="checkbox" name="apply_earnings" value="1" id="co-earnings" style="margin-top:.25rem"<?= !empty($_POST['apply_earnings']) ? ' checked' : '' ?>>
              <span><b>Use my earnings balance</b><br><span style="color:var(--muted);font-size:.88rem">Available: <?= esc($fmt($earningsQuote['available_local'])) ?> (<?= esc(number_format((float)$earningsQuote['available_points'], 2)) ?> points at <?= esc($fmt($earningsQuote['commission_rate'])) ?> a point).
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
          <button class="btn btn-teal" type="submit" style="width:100%;justify-content:center;font-size:1rem;padding:1.05rem;margin-top:.4rem">Place order &mdash; <?= esc($fmt($grand)) ?></button>
        <?php elseif ($earningsUsable && !empty($earningsQuote['covers_total'])): ?>
          <button class="btn btn-teal" type="submit" style="width:100%;justify-content:center;font-size:1rem;padding:1.05rem">Pay <?= esc($fmt($grand)) ?> from my earnings</button>
        <?php endif; ?>
        <?php if (in_array('paypal', $methodKeys, true)): ?>
          <p class="co-paynote" style="margin-top:1rem"><?= $placeMethods ? 'Or pay' : 'Pay' ?> securely with <b>PayPal</b> or any major card &mdash; no account required.<?= $earningsUsable ? ' PayPal cannot be combined with your earnings balance.' : '' ?></p>
          <div id="paypal-buttons"></div>
          <div id="pp-err" class="auth-alert" style="display:none;margin-top:.7rem"></div>
        <?php endif; ?>
        <?php if (!in_array('bank_transfer', $methodKeys, true)): ?>
          <?php if (!$methods): ?>
            <p class="co-paynote">&#128274; Online payment is opening shortly. Reserve your order now at this price &mdash; <b>you won&rsquo;t be charged yet</b>. We&rsquo;ll email you a secure link to complete payment, then it ships.</p>
            <button class="btn btn-teal" type="submit" name="reserve" value="1" style="width:100%;justify-content:center;font-size:1rem;padding:1.05rem">Reserve my order &mdash; <?= esc($fmt($grand)) ?></button>
          <?php endif; ?>
        <?php endif; ?>
        <p class="auth-fine">By placing your order you agree to our <a href="/m/legal.php?doc=terms">Terms</a>, <a href="/m/legal.php?doc=shipping">Shipping policy</a> and <a href="/m/legal.php?doc=returns">Returns &amp; guarantee</a>. Your card statement will show <b><?= esc(company_setting('statement')) ?></b>. These statements have not been evaluated by the FDA.</p>
      </div>
    </div>
    <aside class="co-side">
      <div class="csum">
        <h3 style="font-family:var(--font);font-weight:600;font-size:1.3rem;margin-bottom:1rem">Your order</h3>
        <?php foreach ($items as $it): ?>
          <div class="acct-row"><span><?= esc($it['name']) ?> &times; <?= (int)$it['qty'] ?><?= $it['sub']?' <span class="subtag" style="font-size:.6rem">&#8635; Sub</span>':'' ?></span><b><?= esc($fmt($it['line'])) ?></b></div>
        <?php endforeach; ?>
        <div class="line" style="margin-top:.8rem"><span>Subtotal</span><b><?= esc($fmt($sub)) ?></b></div>
        <?php if ($subSavings>0): ?><div class="line" style="color:var(--forest)"><span>Subscribe &amp; Save</span><b>&minus;<?= esc($fmt($subSavings)) ?></b></div><?php endif; ?>
        <?php if ($qsav>0): ?><div class="line" style="color:var(--forest)"><span>Savings</span><b>&minus;<?= esc($fmt($qsav)) ?></b></div><?php endif; ?>
        <?php if ($disc>0): ?><div class="line" style="color:var(--clay)"><span>Discount (<?= esc($code) ?>)</span><b>&minus;<?= esc($fmt($disc)) ?></b></div><?php endif; ?>
        <div class="line"><span>Shipping<?= !empty($t['shipping_zone']) && empty($t['shipping_estimated']) ? ' ('.esc($t['shipping_zone']).')' : (!empty($t['shipping_estimated']) ? ' (estimate)' : '') ?></span><b><?= $ship==0?'FREE':esc($fmt($ship)) ?></b></div>
        <?php if (!empty($t['shipping_estimated'])): ?><p style="font-size:.78rem;color:var(--muted);margin:-.2rem 0 .5rem">Enter your state<?= $countryCode === 'US' ? ' and ZIP code' : ' and city' ?> to see your exact delivery price.</p><?php endif; ?>
        <?php if (!empty($t['shipping_eta']) && empty($t['shipping_estimated'])): ?><p style="font-size:.78rem;color:var(--muted);margin:-.2rem 0 .5rem">Delivery: <?= esc($t['shipping_eta']) ?></p><?php endif; ?>
        <?php if ((float)($t['tax'] ?? 0) > 0): ?><div class="line"><span>Tax<?= !empty($t['tax_state']) ? ' ('.esc($t['tax_state']).')' : '' ?></span><b><?= esc($fmt($t['tax'])) ?></b></div><?php elseif (function_exists('tax_rate_for') && (float)getenv('TAX_RATE') > 0): ?><div class="line" style="color:var(--muted);font-size:.85rem"><span>Sales tax (<?= esc(strtoupper((string)getenv('TAX_STATE'))) ?> addresses)</span><b>added at confirmation</b></div><?php endif; ?>
        <div class="tot"><span>Total</span><span><?= esc($fmt($grand)) ?></span></div>
        <p style="font-size:.78rem;color:var(--muted);margin-top:.9rem">Secure checkout<?= money_back_line() !== '' ? ' &middot; '.esc(money_back_line()) : '' ?><?= impact_program_enabled() ? ' &middot; every order gives back via Upward Revive' : '' ?>.</p>
      </div>
    </aside>
  </form>
</div></section>
<script>
(function(){var s=document.getElementById('co-country');if(!s)return;s.addEventListener('change',function(){var f=document.getElementById('checkout-form'),a=document.createElement('input');a.type='hidden';a.name='act';a.value='country';f.appendChild(a);f.noValidate=true;f.submit();});})();
</script>
<?php if (shipping_zones_for($countryCode)): ?>
<script>
/* Delivery is priced from the address: when the state, ZIP or city changes, ask the server for the new totals and swap in the summary (nothing is ordered). */
(function(){var f=document.getElementById('checkout-form');if(!f)return;var busy=false,again=false;
function requote(){if(busy){again=true;return;}busy=true;var fd=new FormData(f);fd.set('act','country');
fetch(location.pathname+location.search,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.text();}).then(function(html){var d=new DOMParser().parseFromString(html,'text/html'),n=d.querySelector('aside'),o=document.querySelector('aside');if(n&&o)o.innerHTML=n.innerHTML;}).catch(function(){}).then(function(){busy=false;if(again){again=false;requote();}});}
['state','zip','city'].forEach(function(n){var e=f.elements[n];if(e)e.addEventListener('change',requote);});})();
</script>
<?php endif; ?>
<?php if (in_array('paypal', $methodKeys, true)): ?>
<script src="https://www.paypal.com/sdk/js?client-id=<?= esc(paypal_client_id()) ?>&currency=<?= esc(paypal_currency()) ?>"></script>
<script>
if(window.paypal){paypal.Buttons({
  style:{color:'gold',shape:'pill',label:'paypal',height:48},
  createOrder:function(){
    var form=document.getElementById('checkout-form'), body=new FormData(form);
    return fetch('/m/paypal.php?action=create',{method:'POST',body:body,credentials:'same-origin'})
      .then(function(r){return r.json().then(function(d){if(!r.ok||!d.id)throw new Error(d.error||'Could not start payment.');return d.id;});});
  },
  onApprove:function(data){
    var body=new FormData();
    body.append('csrf',(document.querySelector('input[name=csrf]')||{}).value||'');
    body.append('order',data.orderID||'');
    return fetch('/m/paypal.php?action=capture',{method:'POST',body:body,credentials:'same-origin'})
      .then(function(r){return r.json();})
      .then(function(d){
        if(d.ok){location.href='/m/thankyou.php?ref='+encodeURIComponent(d.ref);}
        else{var e=document.getElementById('pp-err');e.style.display='block';e.textContent=d.error||'Payment could not be completed.';}
      });
  },
  onError:function(){var e=document.getElementById('pp-err');if(e){e.style.display='block';e.textContent='Payment error — please try again.';}}
}).render('#paypal-buttons');}
</script>
<?php endif; ?>
<script>try{ if(window.upwEvent) upwEvent('BeginCheckout',{value:<?= json_encode((float)$grand) ?>,currency:<?= json_encode((string)($t['currency'] ?? '')) ?>,num_items:<?= (int)array_sum(array_column($items, 'qty')) ?>}); }catch(e){}</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
