<?php
$PTITLE = 'Thank You';
require __DIR__.'/inc/auth.php';
require __DIR__.'/inc/orders.php';
$ref = $_GET['ref'] ?? '';
$l = orders_db(); $order = null; $items = [];
if ($ref && $l) {
  $st = mysqli_prepare($l, "select * from m_orders where ref=? limit 1");
  mysqli_stmt_bind_param($st, 's', $ref); mysqli_stmt_execute($st);
  $order = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if ($order) { $q = mysqli_query($l, "select * from m_order_items where order_id=".(int)$order['id']); while ($r = mysqli_fetch_assoc($q)) $items[] = $r; }
}
if (!$order) { require __DIR__.'/inc/header.php'; echo '<section><div class="wrap empty"><h3>Order not found</h3><p style="margin:.6rem 0 1.2rem">We couldn\'t find that order.</p><a class="btn" href="/m/shop.php">Continue shopping</a></div></section>'; require __DIR__.'/inc/footer.php'; exit; }
$cu = current_user();
$refLink = ((!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http').'://'.($_SERVER['HTTP_HOST']??'localhost').'/m/register.php?ref='.rawurlencode($cu['user_id'] ?? $order['email']);
$cross = products(" where price>0 and product_name<>'' and product_name<>'aa' order by rand() limit 3 ");
require __DIR__.'/inc/header.php';
?>
<section class="ty-hero"><div class="wrap">
  <div class="ty-check">&#10003;</div>
  <p class="eyebrow">Order <?= esc($order['ref']) ?></p>
  <h1>Thank you<?= $order['name'] ? ', '.esc(explode(' ', $order['name'])[0]) : '' ?>.</h1>
  <p class="lead">Your order is confirmed and a receipt is on its way to <b><?= esc($order['email']) ?></b>. You just funded a meal and planted a tree, too. &#127807;</p>
</div></section>

<section style="padding-top:0"><div class="wrap"><div class="ty-grid">
  <div class="csum">
    <h3 style="font-family:'Fraunces';font-weight:600;font-size:1.25rem;margin-bottom:1rem">Order summary</h3>
    <?php foreach ($items as $it): ?>
      <div class="acct-row"><span><?= esc($it['name']) ?> &times; <?= (int)$it['qty'] ?><?= $it['is_sub']?' <span class="subtag" style="font-size:.6rem">&#8635; Sub</span>':'' ?></span><b><?= money($it['price']*$it['qty']) ?></b></div>
    <?php endforeach; ?>
    <div class="line" style="margin-top:.7rem"><span>Subtotal</span><b><?= money($order['subtotal']) ?></b></div>
    <?php if ($order['discount']>0): ?><div class="line" style="color:var(--forest)"><span>Savings</span><b>&minus;<?= money($order['discount']) ?></b></div><?php endif; ?>
    <div class="line"><span>Shipping</span><b><?= $order['shipping']==0?'FREE':money($order['shipping']) ?></b></div>
    <div class="tot"><span>Total</span><span><?= money($order['total']) ?></span></div>
    <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:1rem" href="/m/account.php">View in my account</a>
  </div>
  <div class="ty-next">
    <div class="ty-card">
      <h3>Refer a friend, earn rewards</h3>
      <p>Share your link &mdash; they get a welcome offer, you earn points toward credit.</p>
      <div class="reflink"><input id="refLink" value="<?= esc($refLink) ?>" readonly><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',1600)">Copy</button></div>
    </div>
    <div class="ty-card">
      <h3>Complete your routine</h3>
      <div class="row" style="grid-template-columns:repeat(3,1fr)"><?php foreach ($cross as $p) pcard($p); ?></div>
    </div>
  </div>
</div></div></section>
<script>
  if (window.upwTrack) upwTrack('Purchase', { value: <?= (float)$order['total'] ?>, currency: 'USD', transaction_id: <?= json_encode($order['ref']) ?>, num_items: <?= count($items) ?> });
</script>
<?php require __DIR__.'/inc/footer.php'; ?>
