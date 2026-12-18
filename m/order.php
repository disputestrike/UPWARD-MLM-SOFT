<?php
$PTITLE = 'Your Order';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/bank_transfer.php';
require_once __DIR__.'/inc/person_auth.php';
$bp = business_current_person();

/* ---------- "Pay now" on a reserved order (go-live audit 2026-11-12, #33) ----------
   /m/order.php?pay=1 with the signed order link from the order's emails (o, x, s: no sign-in needed), or with ref=
   for the signed-in account that placed the order. Paying here pays THIS order at the price saved on it; it never
   makes a second order and never reads the bag. Bank-transfer reservations keep their own page and instructions. */
if (!empty($_REQUEST['pay'])) {
  require_once __DIR__.'/inc/pay.php';
  require_once __DIR__.'/inc/payments.php';
  require_once __DIR__.'/inc/paystack.php';
  $payRef = strtoupper(trim((string)($_REQUEST['o'] ?? ($_REQUEST['ref'] ?? ''))));
  $payX = trim((string)($_REQUEST['x'] ?? '')); $payS = strtolower(trim((string)($_REQUEST['s'] ?? '')));
  $payDb = orders_db();
  $payOrder = $payDb ? payment_reserved_order_for_payer($payDb, $payRef, $payX, $payS) : null;
  if (!$payOrder) {
    /* paid already, cancelled, a bank-transfer order, or not this visitor's: show where the order stands instead */
    $signed = $payS !== '' && order_status_link_valid($payRef, $payX, $payS);
    if ($signed) header('Location: /m/order-status.php?o='.rawurlencode($payRef).'&x='.rawurlencode($payX).'&s='.rawurlencode($payS));
    elseif ($bp || logged_in()) header('Location: /m/order.php?ref='.rawurlencode($payRef));
    else header('Location: /m/order-status.php'.(preg_match('/^[A-Z0-9-]{4,24}$/', $payRef) ? '?o='.rawurlencode($payRef) : ''));
    exit;
  }
  $payRef = (string)$payOrder['ref'];
  $payCur = strtoupper((string)($payOrder['currency'] ?: 'USD'));
  $payCountry = country_get((string)$payOrder['country_code']) ?: ['country_code'=>(string)$payOrder['country_code'], 'currency'=>$payCur];
  $payCountry['currency'] = $payCur;   /* the order's own currency, as saved */
  $payMethods = array_column(payment_methods_for($payCountry, (float)$payOrder['total'], false), null, 'method');
  $paySelf = '/m/order.php?pay=1&'.($payS !== '' ? 'o='.rawurlencode($payRef).'&x='.rawurlencode($payX).'&s='.rawurlencode($payS) : 'ref='.rawurlencode($payRef));
  $payErr = '';
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['act'] ?? '') === 'paystack') {
    if (!csrf_ok($_POST['csrf'] ?? '')) $payErr = 'Your session expired. Please try again.';
    elseif (!isset($payMethods['paystack'])) $payErr = 'Card payment is not open for this order yet.';
    elseif (!rate_limit(rate_key('order-pay'), 20, 3600)) $payErr = 'Too many payment attempts from this connection in the last hour. '.payment_rate_wait_text(rate_key('order-pay')).' Nothing was charged.';
    else {
      $snapshot = payment_reserved_order_snapshot($payDb, $payOrder);
      $packRefused = $snapshot ? pack_reserved_refusal($snapshot[0]['items'], $payCountry, (string)$payOrder['email'], (string)$payOrder['user_id']) : '';
      $started = $packRefused !== '' ? ['ok'=>false, 'code'=>'pack_refused'] : ($snapshot ? paystack_checkout_start($snapshot[0], $snapshot[1], $payCur) : ['ok'=>false, 'code'=>'order_unreadable']);
      if (!empty($started['ok'])) {
        $_SESSION['m_paystack_ref'] = (string)$started['reference'];
        header('Location: '.$started['authorization_url'], true, 303);
        exit;
      }
      if (($started['code'] ?? '') === 'previous_attempt_paid') { header('Location: '.$paySelf, true, 303); exit; }   /* it is paid now: the page says so */
      $payErr = $packRefused ?: (($started['code'] ?? '') === 'intent_create_failed' ? payment_start_failure_message((string)($started['reason'] ?? ''), $snapshot[0]) : '')
        ?: 'We could not start the payment. Nothing was charged. Please try again in a moment.';
    }
  }
  $payItems = [];
  $q = mysqli_query($payDb, 'select name,qty,price from m_order_items where order_id='.(int)$payOrder['id'].' order by id');
  if ($q) while ($r = mysqli_fetch_assoc($q)) $payItems[] = $r;
  $payMoney = static function ($amount) use ($payCur) { return money_in((float)$amount, $payCur); };
  $payBank = isset($payMethods['bank_transfer']) ? bank_account_for((string)$payOrder['country_code'], $payCur) : null;
  $payProof = $payBank ? bank_transfer_proof_link($payRef, time() + 7 * 86400) : '';
  $PTITLE = 'Pay for order '.$payRef;
  require_once __DIR__.'/inc/header.php';
  ?>
<section id="order-pay"><div class="wrap" style="max-width:640px;padding-top:30px;padding-bottom:70px">
  <p class="eyebrow">Order <?= esc($payRef) ?></p>
  <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">Pay for your order</h1>
  <p style="color:var(--muted);margin:.3rem 0 1.2rem">This pays order <?= esc($payRef) ?> at the price it was reserved at. Nothing has been charged so far.</p>
  <?php if ($payErr !== ''): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem" role="alert"><?= esc($payErr) ?></div><?php endif; ?>
  <div class="csum" style="position:static;margin-bottom:18px">
    <?php foreach ($payItems as $it): ?><div class="acct-row"><span><?= esc($it['name']) ?> &times; <?= (int)$it['qty'] ?></span><b><?= esc($payMoney((float)$it['price'] * (int)$it['qty'])) ?></b></div><?php endforeach; ?>
    <?php if ((float)$payOrder['discount'] > 0): ?><div class="line" style="margin-top:.6rem"><span>Savings</span><b>&minus;<?= esc($payMoney($payOrder['discount'])) ?></b></div><?php endif; ?>
    <div class="line"><span>Shipping</span><b><?= (float)$payOrder['shipping'] == 0 ? 'FREE' : esc($payMoney($payOrder['shipping'])) ?></b></div>
    <?php if ((float)($payOrder['tax'] ?? 0) > 0): ?><div class="line"><span><?= esc(notify_tax_label($payOrder)) ?></span><b><?= esc($payMoney($payOrder['tax'])) ?></b></div><?php endif; ?>
    <div class="tot"><span>Total to pay</span><span data-pay-total><?= esc($payMoney($payOrder['total'])) ?></span></div>
  </div>
  <?php if (isset($payMethods['paystack'])): ?>
    <form method="post" action="<?= esc($paySelf) ?>" style="margin-bottom:14px">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="paystack">
      <button class="btn btn-teal" type="submit" style="width:100%;justify-content:center;font-size:1rem;padding:1.05rem">Pay <?= esc($payMoney($payOrder['total'])) ?> with card, bank or USSD</button>
      <p class="auth-fine" style="margin-top:.5rem">Secure payment through Paystack. You are sent to Paystack to pay and brought straight back.</p>
    </form>
  <?php endif; ?>
  <?php if (isset($payMethods['paypal'])): ?>
    <p class="co-paynote">Pay securely with <b>PayPal</b> or any major card. No PayPal account needed.</p>
    <div id="paypal-buttons"></div>
    <div id="pp-err" class="auth-alert" style="display:none;margin-top:.7rem" role="alert"></div>
    <noscript><div class="auth-alert" style="margin-top:.7rem">PayPal needs JavaScript. Turn it on in your browser, then reload this page to pay.</div></noscript>
  <?php endif; ?>
  <?php if ($payBank): ?>
    <div class="ord-panel" style="background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:22px;margin-top:14px">
      <h3 style="font-family:var(--font);margin:0 0 .4rem">Or pay by bank transfer</h3>
      <p style="margin:0 0 .6rem;color:var(--muted)">Transfer exactly <b><?= esc($payMoney($payOrder['total'])) ?></b> and write <b><?= esc($payRef) ?></b> in the transfer narration, then upload your receipt. We confirm the payment with the bank and ship your order.</p>
      <div class="acct-row"><span>Bank</span><b><?= esc($payBank['bank_name']) ?></b></div>
      <div class="acct-row"><span>Account name</span><b><?= esc($payBank['account_name']) ?></b></div>
      <div class="acct-row"><span>Account number</span><b><?= esc($payBank['account_number']) ?></b></div>
      <?php if ((string)$payBank['bank_code'] !== ''): ?><div class="acct-row"><span>Bank code</span><b><?= esc($payBank['bank_code']) ?></b></div><?php endif; ?>
      <a class="btn btn-out" style="margin-top:.8rem" href="<?= esc($payProof !== '' ? $payProof : '/m/payment-proof.php') ?>">I have paid: upload proof</a>
    </div>
  <?php endif; ?>
  <?php if (!$payMethods): ?>
    <div class="auth-alert" style="max-width:none">Online payment is not open for this order yet. We will email <?= esc($payOrder['email']) ?> as soon as it is. Your order stays reserved for 7 days from the day it was placed.</div>
  <?php endif; ?>
</div></section>
<?php if (isset($payMethods['paypal'])): ?>
<script src="https://www.paypal.com/sdk/js?client-id=<?= esc(paypal_client_id()) ?>&currency=<?= esc(paypal_currency()) ?>"></script>
<script>
(function(){
  var box=document.getElementById('pp-err'),told=false,stage='';
  function say(m){if(!box)return;box.textContent=m;box.style.display=m?'block':'none';told=!!m;}
  if(!window.paypal){say('PayPal did not load, so you cannot pay on this page yet. Check your connection, turn off any ad or content blocker for this site, then reload the page. Nothing has been charged.');return;}
  function post(action,fields){var body=new FormData();body.append('csrf',<?= json_encode(csrf_token()) ?>);for(var k in fields)body.append(k,fields[k]);
    return fetch('/m/paypal.php?action='+action,{method:'POST',body:body,credentials:'same-origin'});}
  paypal.Buttons({
    style:{color:'gold',shape:'pill',label:'paypal',height:48},
    createOrder:function(){
      say('');stage='create';
      return post('create',{pay_order:<?= json_encode($payRef) ?>,x:<?= json_encode($payX) ?>,s:<?= json_encode($payS) ?>})
        .then(function(r){return r.json().catch(function(){return {};}).then(function(d){
          if(d.paid_ref||(!d.id&&r.status===409&&!d.error)){location.reload();throw new Error('already_paid');}
          if(!r.ok||!d.id){say(d.error||'We could not start the PayPal payment. Nothing has been charged. Please try again.');throw new Error(d.error||'create_failed');}
          return d.id;
        });});
    },
    onApprove:function(data){
      stage='capture';
      return post('capture',{order:data.orderID||''}).then(function(r){return r.json();}).then(function(d){
        if(d.ok){location.href='/m/thankyou.php?ref='+encodeURIComponent(d.ref);}
        else{say(d.error||'Payment could not be completed.');}
      });
    },
    onCancel:function(data){
      post('cancel',{order:(data&&data.orderID)||''}).catch(function(){});
      say('PayPal was closed before the payment was made, so nothing was charged. Press the PayPal button when you are ready.');
    },
    onError:function(){
      if(told)return;
      say(stage==='capture'
        ?'We could not confirm your payment from this page. Do not pay again. Check your email for the order confirmation, or contact us and we will confirm it.'
        :'PayPal could not start the payment, and nothing has been charged. Please try again, or reload the page.');
    }
  }).render('#paypal-buttons').catch(function(){say('PayPal did not load. Reload the page to try again. Nothing has been charged.');});
})();
</script>
<?php endif; ?>
  <?php
  require_once __DIR__.'/inc/footer.php';
  exit;
}
$ref = strtoupper(trim((string)($_GET['ref'] ?? '')));
/* Checkout creates no account, so a signed-out visitor following an order link goes to the order lookup (order number
   plus the checkout email) with the number kept; that page also offers sign-in back to this order. Who may see an order
   on THIS page is unchanged: the account that placed it, or an account whose verified email matches. */
if (!$bp && !logged_in() && preg_match('/^[A-Z0-9-]{4,24}$/', $ref)) { header('Location: /m/order-status.php?o='.rawurlencode($ref)); exit; }
if (!$bp) require_login('/m/account.php');
$cu = current_user();

$l = orders_db(); $order = null; $items = [];
if ($ref && $l) {
  $st = mysqli_prepare($l, "select * from m_orders where ref=? limit 1");
  mysqli_stmt_bind_param($st, 's', $ref); mysqli_stmt_execute($st);
  $order = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
}
$custId = (string)($cu['user_id'] ?? ''); $custEmail = (string)($cu['email'] ?? ''); $partnerId = (string)($bp['legacy_distributor_id'] ?? '');
$own = $order && (($custId !== '' && (string)$order['user_id'] === $custId)
    || ($custEmail !== '' && strcasecmp((string)$order['email'], $custEmail) === 0 && customer_email_verified($custEmail))
    || ($partnerId !== '' && (string)$order['user_id'] === $partnerId));
if (!$order || !$own) {
  require_once __DIR__.'/inc/header.php';
  $lookup = preg_match('/^[A-Z0-9-]{4,24}$/', $ref) ? '/m/order-status.php?o='.rawurlencode($ref) : '/m/order-status.php';   /* an order placed as a guest: order number plus checkout email */
  echo '<section><div class="wrap empty"><h3>Order not found</h3><p style="margin:.6rem 0 1.2rem">We couldn\'t find that order on your account.</p><a class="btn" href="/m/account.php">Back to account</a> <a class="btn btn-out" href="'.esc($lookup).'">Find it by order number and email</a></div></section>';
  require_once __DIR__.'/inc/footer.php'; exit;
}
$q = mysqli_query($l, "select * from m_order_items where order_id=".(int)$order['id']); while ($r = mysqli_fetch_assoc($q)) $items[] = $r;
$cur = (string)($order['currency'] ?: 'USD');
$fmt = static function ($amount) use ($cur) { return money_in((float)$amount, $cur); };
$bankTransfer = bank_transfer_instructions($order);
$payLabels = ['paypal'=>'PayPal','paystack'=>'Paystack','bank_transfer'=>'Bank transfer','manual_verified'=>'Verified manual payment','earnings'=>'Earnings balance'];

/* status timeline */
$status = strtolower(trim($order['status']));
$cancelled = in_array($status, ['cancelled','canceled','refunded','returned'], true);   /* a returned order is closed, like a refunded one */
$nodes = ['Order received','Processing','Shipped','Out for delivery','Delivered'];
$idx = 0;   /* reserved and paid: only "Order received" is ticked; "Processing" waits for the order to be processing */
if ($status === 'processing') $idx = 1;
elseif ($status === 'shipped') $idx = 2;
elseif ($status === 'out_for_delivery') $idx = 3;
elseif ($status === 'delivered') $idx = 4;

/* carrier tracking link: order_carrier_track_url() in inc/order_mail.php, shared with the shipped email and the guest status page */
$when = !empty($order['created_at']) ? date('M j, Y', strtotime($order['created_at'])) : '';
require_once __DIR__.'/inc/header.php';
?>
<style>
.ord-wrap{max-width:880px;margin:0 auto;padding:30px 20px 70px}
.ord-head{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:6px}
.ord-time{display:flex;justify-content:space-between;margin:24px 0 30px;position:relative}
.ord-time::before{content:"";position:absolute;top:13px;left:7%;right:7%;height:3px;background:var(--line)}
.ord-time .n{position:relative;text-align:center;flex:1;font-size:.78rem;color:var(--muted)}
.ord-time .n .dot{width:28px;height:28px;border-radius:50%;background:#fff;border:3px solid var(--line);margin:0 auto 8px;display:grid;place-items:center;color:#fff;font-size:.8rem}
.ord-time .n.done .dot{background:var(--forest);border-color:var(--forest)}
.ord-time .n.done{color:var(--ink);font-weight:600}
.ord-panel{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:24px;margin-bottom:18px}
.ord-row{display:flex;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid var(--line);font-size:.94rem}.ord-row:last-child{border-bottom:0}
@media print{header,footer,.promo,.subbar,.marq,.fab,.ord-actions{display:none!important}.ord-panel{break-inside:avoid}}
</style>
<section><div class="ord-wrap">
  <div class="ord-head">
    <div>
      <p class="eyebrow">Order <?= esc($order['ref']) ?></p>
      <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">Order details</h1>
      <p style="color:var(--muted)"><?= $when ? 'Placed '.esc($when) : '' ?> &middot; <?= esc(us_label(ucfirst(str_replace('_', ' ', $status)))) ?></p>
    </div>
    <div class="ord-actions" style="display:flex;gap:.5rem;flex-wrap:wrap">
      <a class="btn btn-out" href="/m/account.php">&larr; Account</a>
      <a class="btn btn-out" href="/m/reorder.php?ref=<?= rawurlencode($order['ref']) ?>&amp;t=<?= esc(csrf_token()) ?>">Reorder</a>
      <button class="btn btn-teal" type="button" onclick="window.print()">Print / save receipt</button>
    </div>
  </div>

  <?php if (!empty($bankTransfer['available']) && $status === 'reserved'): ?>
    <?= bank_transfer_instructions_html($bankTransfer) ?>
  <?php elseif ($status === 'reserved'): ?>
    <?php /* "Pay now" pays THIS order at its saved price (the pay mode at the top of this file); it never refills the bag */
      require_once __DIR__.'/inc/payments.php';
      $canPayNow = $l && payment_reserved_order_open($l, (string)$order['ref']) !== null; ?>
    <div class="ord-panel"><b>This order is reserved, nothing has been charged.</b>
      <p style="margin:.4rem 0 0">It is held at this price for 7 days from the day it was placed. <?= $canPayNow ? 'Paying below pays this order as it stands.' : 'We email you as soon as it can be paid online.' ?></p>
      <?php if ($canPayNow): ?><a class="btn btn-teal" style="margin-top:.8rem" href="/m/order.php?pay=1&amp;ref=<?= esc(rawurlencode((string)$order['ref'])) ?>">Pay now</a><?php endif; ?></div>
  <?php endif; ?>
  <?php if ($cancelled): ?>
    <div class="ord-panel" style="text-align:center;color:var(--clay)"><b>This order was <?= esc(us_label($status)) ?>.</b></div>
  <?php else: ?>
    <div class="ord-time">
      <?php foreach ($nodes as $i=>$n): ?>
        <div class="n <?= $i<=$idx?'done':'' ?>"><div class="dot"><?= $i<=$idx?'&#10003;':'' ?></div><?= esc($n) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($order['tracking_number'])): ?>
    <div class="ord-panel">
      <h3 style="font-family:var(--font);margin-bottom:.6rem">Tracking</h3>
      <div class="ord-row"><span>Carrier</span><b><?= esc($order['carrier'] ?: '—') ?></b></div>
      <div class="ord-row"><span>Tracking number</span><b><?= esc($order['tracking_number']) ?></b></div>
      <div style="margin-top:.9rem"><a class="btn btn-teal" href="<?= esc(order_carrier_track_url((string)$order['carrier'], (string)$order['tracking_number'])) ?>" target="_blank" rel="noopener">Track shipment &#8599;</a></div>
    </div>
  <?php elseif (!$cancelled): ?>
    <div class="ord-panel" style="color:var(--muted)">A tracking number will appear here as soon as your order ships — we'll email it to you too.</div>
  <?php endif; ?>

  <div class="ord-panel">
    <h3 style="font-family:var(--font);margin-bottom:.8rem">Items</h3>
    <?php foreach ($items as $it): ?>
      <div class="ord-row"><span><?= esc($it['name']) ?> &times; <?= (int)$it['qty'] ?><?= !empty($it['is_sub'])?' <span class="subtag" style="font-size:.6rem">&#8635; Subscription</span>':'' ?></span><b><?= esc($fmt((float)$it['price']*(int)$it['qty'])) ?></b></div>
    <?php endforeach; ?>
    <div class="ord-row" style="margin-top:.6rem"><span>Subtotal</span><b><?= esc($fmt($order['subtotal'])) ?></b></div>
    <?php if((float)$order['discount']>0): ?><div class="ord-row" style="color:var(--clay)"><span>Discount<?= $order['code']?' ('.esc($order['code']).')':'' ?></span><b>&minus;<?= esc($fmt($order['discount'])) ?></b></div><?php endif; ?>
    <div class="ord-row"><span>Shipping</span><b><?= ((float)$order['shipping']==0)?'FREE':esc($fmt($order['shipping'])) ?></b></div>
    <?php if ((float)($order['tax'] ?? 0) > 0): ?><div class="ord-row"><span><?= esc(notify_tax_label($order)) ?></span><b><?= esc($fmt($order['tax'])) ?></b></div><?php endif; ?>
    <div class="ord-row" style="font-family:var(--font);font-weight:600;font-size:1.1rem;color:var(--ink)"><span>Total</span><b><?= esc($fmt($order['total'])) ?></b></div>
    <?php if (!empty($order['payment_provider'])): ?><div class="ord-row"><span>Paid by</span><b><?= esc($payLabels[$order['payment_provider']] ?? $order['payment_provider']) ?></b></div><?php endif; ?>
    <?php $__ref = trim((string)($order['payment_reference'] ?? '')) ?: trim((string)($order['provider_transaction_id'] ?? '')); if ($__ref !== ''): ?><div class="ord-row"><span>Payment reference</span><b><?= esc($__ref) ?></b></div><?php endif; ?>
    <?php if ($bp && (float)($order['commissionable_bv'] ?? 0) > 0): ?><div class="ord-row"><span>PV earned</span><b><?= esc(rtrim(rtrim(number_format((float)$order['commissionable_bv'], 2), '0'), '.')) ?></b></div><?php endif; ?>
    <?php if ((float)($order['amount_refunded'] ?? 0) > 0): ?><div class="ord-row" style="color:var(--clay)"><span>Refunded</span><b><?= esc($fmt($order['amount_refunded'])) ?></b></div><?php endif; ?>
    <?php $__rc = notify_doc_link('receipt', (string)$order['ref']); $__cn = (float)($order['amount_refunded'] ?? 0) > 0 ? notify_doc_link('credit-note', (string)$order['ref']) : ''; if ($__rc !== ''): ?><div class="ord-row"><span>Documents</span><b><a href="<?= esc($__rc) ?>">Receipt</a><?= $__cn !== '' ? ' &middot; <a href="'.esc($__cn).'">Credit note</a>' : '' ?></b></div><?php endif; ?>
  </div>

  <div class="ord-panel">
    <h3 style="font-family:var(--font);margin-bottom:.6rem">Shipping to</h3>
    <p style="color:var(--ink)"><?= esc($order['name'] ?: $cu['first_name']) ?><br><?= nl2br(esc($order['address'] ?: '—')) ?></p>
    <p style="color:var(--muted);font-size:.88rem;margin-top:.6rem">Receipt for <?= esc($order['email']) ?>. Questions? Reply to your confirmation email or visit support.</p>
  </div>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
