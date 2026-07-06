<?php
$PTITLE = 'Thank You';
require __DIR__.'/inc/auth.php';
require __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/offers.php';
require_once __DIR__.'/inc/track_php.php';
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
/* Only reveal full order PII to the person who placed it (just-checked-out session) or the
   logged-in owner — order refs are short and must not leak email/name/items to anyone. */
$owns = (!empty($_SESSION['mlast_ref']) && $_SESSION['mlast_ref'] === $order['ref'])
     || ($cu && (string)($cu['user_id'] ?? '') !== '' && (string)$order['user_id'] === (string)($cu['user_id'] ?? ''))
     || ($cu && !empty($cu['email']) && strtolower($cu['email']) === strtolower($order['email']));
$paid = in_array(($order['status'] ?? ''), ['paid','processing','shipped','delivered'], true);
if (!$owns) {
  require __DIR__.'/inc/header.php';
  echo '<section class="ty-hero"><div class="wrap"><div class="ty-check">&#10003;</div><p class="eyebrow">Order '.esc($order['ref']).'</p><h1>Order received.</h1><p class="lead">'.($paid?'This order is confirmed.':'This order is reserved and awaiting payment.').' <a href="/m/login.php">Sign in</a> to view the full details.</p></div></section>';
  require __DIR__.'/inc/footer.php'; exit;
}
$refLink = ((!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http').'://'.($_SERVER['HTTP_HOST']??'localhost').'/m/register.php?ref='.rawurlencode($cu['user_id'] ?? $order['email']);
/* Server-side Purchase (Meta CAPI + first-party m_events). event_id keyed to the order ref
   so a page refresh de-dups instead of double-counting. Never breaks the page. */
@track_server('Purchase', [
  'event_id'       => 'Purchase-'.$order['ref'],
  'value'          => (float)$order['total'],
  'email'          => $order['email'],
  'transaction_id' => $order['ref'],
]);
require __DIR__.'/inc/header.php';
?>
<section class="ty-hero"><div class="wrap">
  <div class="ty-check">&#10003;</div>
  <p class="eyebrow">Order <?= esc($order['ref']) ?></p>
  <h1>Thank you<?= $order['name'] ? ', '.esc(explode(' ', $order['name'])[0]) : '' ?>.</h1>
  <?php if ($paid): ?>
  <p class="lead">Your order is confirmed and a receipt is on its way to <b><?= esc($order['email']) ?></b>. You just funded a meal and planted a tree, too. &#127807;</p>
  <?php else: ?>
  <p class="lead">Your order is <b>reserved</b> at this price &mdash; you haven&rsquo;t been charged yet. We&rsquo;ll email <b><?= esc($order['email']) ?></b> a secure link to complete payment, and your order ships as soon as it&rsquo;s paid.</p>
  <?php endif; ?>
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
    <?php if ((float)($order['tax'] ?? 0) > 0): ?><div class="line"><span>Sales tax<?= !empty($order['tax_state'])?' ('.esc($order['tax_state']).')':'' ?></span><b><?= money($order['tax']) ?></b></div><?php endif; ?>
    <div class="tot"><span>Total</span><span><?= money($order['total']) ?></span></div>
    <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:1rem" href="/m/account.php">View in my account</a>
  </div>
  <div class="ty-next">
    <div class="ty-card">
      <h3>Refer a friend, earn rewards</h3>
      <p>Share your link &mdash; your friend gets a welcome discount, and you earn cash commission to your wallet on every order they make.</p>
      <div class="reflink"><input id="refLink" value="<?= esc($refLink) ?>" readonly><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',1600)">Copy</button></div>
    </div>
    <div class="ty-card">
      <h3>Tell us how it goes</h3>
      <p>Leave a quick review to help other members &mdash; and put your essentials on autopilot to save 20% every order.</p>
      <div class="cta2" style="margin-top:.4rem">
        <?php $firstPid = (int)($items[0]['product_id'] ?? 0); ?>
        <a class="btn btn-out" href="<?= $firstPid ? '/m/review.php?id='.$firstPid : '/m/account.php' ?>">Leave a review</a>
        <a class="btn btn-teal" href="/m/subscription.php">Start a subscription</a>
      </div>
    </div>
    <?= render_post_purchase($order) ?>
  </div>
</div></div></section>
<script>
  if (window.upwEvent) upwEvent('Purchase', { value: <?= (float)$order['total'] ?>, currency: 'USD', transaction_id: <?= json_encode($order['ref']) ?>, num_items: <?= count($items) ?> });
</script>
<?php require __DIR__.'/inc/footer.php'; ?>
