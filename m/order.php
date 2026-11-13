<?php
$PTITLE = 'Your Order';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/bank_transfer.php';
require_once __DIR__.'/inc/person_auth.php';
$bp = business_current_person();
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
$cancelled = in_array($status, ['cancelled','canceled','refunded'], true);
$nodes = ['Placed','Processing','Shipped','Delivered'];
$idx = 0;
if (in_array($status, ['processing','paid'], true)) $idx = 1;
elseif ($status === 'shipped') $idx = 2;
elseif ($status === 'delivered') $idx = 3;
elseif ($status === 'reserved') $idx = 0;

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
      <p style="color:var(--muted)"><?= $when ? 'Placed '.esc($when) : '' ?> &middot; <?= esc(ucfirst($status)) ?></p>
    </div>
    <div class="ord-actions" style="display:flex;gap:.5rem;flex-wrap:wrap">
      <a class="btn btn-out" href="/m/account.php">&larr; Account</a>
      <a class="btn btn-out" href="/m/reorder.php?ref=<?= rawurlencode($order['ref']) ?>">Reorder</a>
      <button class="btn btn-teal" type="button" onclick="window.print()">Print / save receipt</button>
    </div>
  </div>

  <?php if (!empty($bankTransfer['available']) && $status === 'reserved'): ?>
    <?= bank_transfer_instructions_html($bankTransfer) ?>
  <?php elseif ($status === 'reserved'): ?>
    <div class="ord-panel"><b>This order is reserved, nothing has been charged.</b>
      <p style="margin:.4rem 0 0">We email you a payment link as soon as online payment opens. A reservation is held for 7 days.<?php if (function_exists('current_user') && current_user()): ?> <a href="/m/reorder.php?ref=<?= esc(rawurlencode((string)$order['ref'])) ?>">Pay now</a> puts the same items back in your bag.<?php endif; ?></p></div>
  <?php endif; ?>
  <?php if ($cancelled): ?>
    <div class="ord-panel" style="text-align:center;color:var(--clay)"><b>This order was <?= esc($status) ?>.</b></div>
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
