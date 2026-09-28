<?php
$PTITLE = 'Checkout';
require __DIR__.'/inc/auth.php';
public_storefront_guard();
require __DIR__.'/inc/orders.php';
require __DIR__.'/inc/pay.php';
require __DIR__.'/inc/payments.php';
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

$t = cart_compute();
$items = $t['items']; $sub = $t['subtotal']; $subSavings = $t['savings']; $net = $sub - $subSavings;
$code = $t['code']; $disc = $t['discount']; $ship = $t['shipping']; $grand = $t['total']; $qsav = $t['qty_savings'] ?? 0;
$isSubOrder = !empty($subs);
$cu = current_user();
$businessPerson = business_current_person();
$buyerId = $businessPerson ? (string)$businessPerson['legacy_distributor_id'] : (string)($cu['user_id'] ?? '');
$buyerPersonRef = $businessPerson ? (string)$businessPerson['person_ref'] : '';
$addr = $cu ? address_default($cu['user_id'] ?? '', $cu['email'] ?? '') : null;
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $err = 'Your session expired. Please try again.'; }
  elseif (!rate_limit(rate_key('checkout'), 25, 3600)) { $err = 'Too many attempts. Please wait a moment and try again.'; }
  else {
    $email = strtolower(trim($_POST['email'] ?? ($businessPerson['canonical_email'] ?? ($cu['email'] ?? ''))));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $err = 'Please enter a valid email address.'; }
    else {
      $name = trim(($_POST['fname'] ?? '').' '.($_POST['lname'] ?? ''));
      $address = trim(($_POST['address'] ?? '').', '.($_POST['city'] ?? '').' '.($_POST['state'] ?? '').' '.($_POST['zip'] ?? ''), ', ');
      /* recompute WITH the destination state so home-state sales tax applies (no-op when TAX_RATE unset) */
      $tx = cart_compute(trim($_POST['state'] ?? ''));
      $disc=$tx['discount']; $ship=$tx['shipping']; $grand=$tx['total']; $qsav=$tx['qty_savings'];
      $o = create_order(['email'=>$email,'name'=>$name,'phone'=>trim($_POST['phone'] ?? ''),'address'=>$address,
        'user_id'=>$buyerId,'purchaser_person_ref'=>$buyerPersonRef,'items'=>$tx['items'],'subtotal'=>$tx['subtotal'],'commissionable_subtotal'=>$tx['commissionable_subtotal'],'commissionable_bv'=>$tx['commissionable_bv'],'discount'=>$disc + $subSavings + $qsav,
        'shipping'=>$ship,'tax'=>$tx['tax'],'tax_state'=>$tx['tax_state'],'total'=>$grand,'code'=>$code,'is_subscription'=>$isSubOrder?1:0,'source'=>'web']);
      if ($o) {
        $_SESSION['mlast_ref'] = $o['ref'];   // lets the buyer view their own order on thankyou.php
        /* Logged-in buyers: remember this shipping address for one-tap next time (deduped). */
        if ($cu && function_exists('address_save')) {
          @address_save($cu['user_id'] ?? '', $email, ['name'=>$name,'line1'=>trim($_POST['address'] ?? ''),
            'city'=>trim($_POST['city'] ?? ''),'state'=>trim($_POST['state'] ?? ''),'zip'=>trim($_POST['zip'] ?? ''),
            'phone'=>trim($_POST['phone'] ?? ''),'is_default'=> $addr ? 0 : 1]);
        }
        if (function_exists('consent_record')) @consent_record($email, !empty($_POST['marketing']), 'checkout');
        @queue_order_confirmation($email, $name, $o['ref'], $items, ['subtotal'=>$sub,'savings'=>$subSavings,'discount'=>$disc + $qsav,'shipping'=>$ship,'tax'=>$tx['tax'],'tax_state'=>$tx['tax_state'],'total'=>$grand], false);
        $_SESSION['m_lead_email'] = $email;
        $l = mailer_db(); if ($l) { $st = mysqli_prepare($l, "update m_carts set status='recovered' where email=?"); mysqli_stmt_bind_param($st, 's', $email); @mysqli_stmt_execute($st); }
        if (function_exists('queue_welcome')) @queue_welcome($email, $name, 'checkout');
        unset($_SESSION['mcart'], $_SESSION['msub'], $_SESSION['mcode']);
        header('Location: /m/thankyou.php?ref='.urlencode($o['ref'])); exit;
      } else { $err = 'We could not place your order. Please try again.'; }
    }
  }
}
require __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/cart.php">Bag</a> / Checkout</div><h1>Checkout</h1></div></div>
<section><div class="wrap">
  <?php if ($err): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem"><?= esc($err) ?></div><?php endif; ?>
  <form method="post" action="/m/checkout.php" class="co-grid">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="co-main">
      <div class="co-block">
        <h3>Contact</h3>
        <div class="field"><label>Email (for your receipt &amp; tracking)</label><input name="email" type="email" autocomplete="email" value="<?= esc($businessPerson['canonical_email'] ?? ($cu['email'] ?? '')) ?>" required></div>
        <label style="display:flex;align-items:flex-start;gap:.5rem;margin:.2rem 0 0;font-size:.84rem;color:var(--muted);cursor:pointer">
          <input type="checkbox" name="marketing" value="1" style="margin-top:.2rem"> Email me offers, wellness tips &amp; replenishment reminders. Unsubscribe anytime.</label>
      </div>
      <div class="co-block">
        <h3>Shipping address</h3>
        <?php if ($addr): ?><p style="font-size:.84rem;color:var(--forest);margin:-.3rem 0 .8rem">&#10003; Prefilled from your saved address &mdash; <a href="/m/addresses.php" style="color:var(--forest);font-weight:600;text-decoration:underline">change</a>.</p><?php endif; ?>
        <div class="field-row">
          <div class="field"><label>First name</label><input name="fname" autocomplete="given-name" value="<?= esc($cu['first_name'] ?? '') ?>" required></div>
          <div class="field"><label>Last name</label><input name="lname" autocomplete="family-name" value="<?= esc($cu['last_name'] ?? '') ?>" required></div>
        </div>
        <div class="field"><label>Address</label><input name="address" autocomplete="street-address" value="<?= esc(trim(($addr['line1'] ?? '').(($addr['line2'] ?? '') !== '' ? ', '.$addr['line2'] : ''))) ?>" required></div>
        <div class="field-row">
          <div class="field"><label>City</label><input name="city" autocomplete="address-level2" value="<?= esc($addr['city'] ?? '') ?>" required></div>
          <div class="field"><label>State</label><input name="state" autocomplete="address-level1" value="<?= esc($addr['state'] ?? '') ?>" required></div>
          <div class="field"><label>ZIP</label><input name="zip" autocomplete="postal-code" value="<?= esc($addr['zip'] ?? '') ?>" required></div>
        </div>
        <div class="field"><label>Phone <span style="color:var(--muted);font-weight:400">(for delivery updates)</span></label><input name="phone" type="tel" autocomplete="tel" value="<?= esc($cu['telephone'] ?? ($addr['phone'] ?? '')) ?>"></div>
      </div>
      <div class="co-block co-pay">
        <h3>Payment</h3>
        <?php if (payment_release_ready()): ?>
          <p class="co-paynote">Pay securely with <b>PayPal</b> or any major card &mdash; no account required.</p>
          <div id="paypal-buttons"></div>
          <div id="pp-err" class="auth-alert" style="display:none;margin-top:.7rem"></div>
          <p style="margin-top:.9rem;font-size:.82rem;color:var(--muted)">Prefer to reserve and pay later? <button type="submit" name="reserve" value="1" style="background:none;border:0;color:var(--forest);font-weight:700;cursor:pointer;text-decoration:underline;padding:0;font-family:inherit">Reserve this order</button></p>
        <?php else: ?>
          <p class="co-paynote">&#128274; Card &amp; <b>PayPal</b> checkout is opening shortly. Reserve your order now at this price &mdash; <b>you won&rsquo;t be charged yet</b>. We&rsquo;ll email you a secure link to complete payment, then it ships.</p>
          <button class="btn btn-teal" type="submit" style="width:100%;justify-content:center;font-size:1rem;padding:1.05rem">Reserve my order &mdash; <?= money($grand) ?></button>
        <?php endif; ?>
        <p class="auth-fine">By placing your order you agree to our Terms &amp; Privacy Policy. These statements have not been evaluated by the FDA.</p>
      </div>
    </div>
    <aside class="co-side">
      <div class="csum">
        <h3 style="font-family:'Fraunces';font-weight:600;font-size:1.3rem;margin-bottom:1rem">Your order</h3>
        <?php foreach ($items as $it): ?>
          <div class="acct-row"><span><?= esc($it['name']) ?> &times; <?= (int)$it['qty'] ?><?= $it['sub']?' <span class="subtag" style="font-size:.6rem">&#8635; Sub</span>':'' ?></span><b><?= money($it['line']) ?></b></div>
        <?php endforeach; ?>
        <div class="line" style="margin-top:.8rem"><span>Subtotal</span><b><?= money($sub) ?></b></div>
        <?php if ($subSavings>0): ?><div class="line" style="color:var(--forest)"><span>Subscribe &amp; Save</span><b>&minus;<?= money($subSavings) ?></b></div><?php endif; ?>
        <?php if ($qsav>0): ?><div class="line" style="color:var(--forest)"><span>Bulk savings</span><b>&minus;<?= money($qsav) ?></b></div><?php endif; ?>
        <?php if ($disc>0): ?><div class="line" style="color:var(--clay)"><span>Discount (<?= esc($code) ?>)</span><b>&minus;<?= money($disc) ?></b></div><?php endif; ?>
        <div class="line"><span>Shipping</span><b><?= $ship==0?'FREE':money($ship) ?></b></div>
        <?php if (function_exists('tax_rate_for') && (float)getenv('TAX_RATE') > 0): ?><div class="line" style="color:var(--muted);font-size:.85rem"><span>Sales tax (<?= esc(strtoupper((string)getenv('TAX_STATE'))) ?> addresses)</span><b>added at confirmation</b></div><?php endif; ?>
        <div class="tot"><span>Total</span><span><?= money($grand) ?></span></div>
        <p style="font-size:.78rem;color:var(--muted);margin-top:.9rem">&#128274; Secure checkout &middot; 30-day money-back<?= impact_program_enabled() ? ' &middot; every order gives back via Upward Revive' : '' ?>.</p>
      </div>
    </aside>
  </form>
</div></section>
<?php if (payment_release_ready()): ?>
<script src="https://www.paypal.com/sdk/js?client-id=<?= esc(paypal_client_id()) ?>&currency=<?= esc(paypal_currency()) ?>"></script>
<script>
if(window.paypal){paypal.Buttons({
  style:{color:'gold',shape:'pill',label:'paypal',height:48},
  createOrder:function(){
    var form=document.querySelector('.co-grid'), body=new FormData(form);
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
        if(d.ok){if(window.upwTrack)upwTrack('Purchase',{});location.href='/m/thankyou.php?ref='+encodeURIComponent(d.ref);}
        else{var e=document.getElementById('pp-err');e.style.display='block';e.textContent=d.error||'Payment could not be completed.';}
      });
  },
  onError:function(){var e=document.getElementById('pp-err');if(e){e.style.display='block';e.textContent='Payment error — please try again.';}}
}).render('#paypal-buttons');}
</script>
<?php endif; ?>
<script>if(window.upwEvent) window.upwEvent('BeginCheckout',{value:<?= (float)$grand ?>});</script>
<?php require __DIR__.'/inc/footer.php'; ?>
