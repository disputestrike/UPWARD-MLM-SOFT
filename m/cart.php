<?php $ACTIVE=''; $PTITLE='Your Bag'; require __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/offers.php';
require_once __DIR__.'/inc/orders.php';
$cart = $_SESSION['mcart'] ?? [];
$subs = subscriptions_enabled() ? ($_SESSION['msub'] ?? []) : [];
$items = []; $sub = 0; $pts = 0; $subSavings = 0;
$subscriptionPercent = subscription_discount_percent() ?? 0;
$subscriptionRate = subscription_discount_rate();
foreach ($cart as $id => $qty) {
  $p = product($id); if (!$p) continue;
  $isSub = isset($subs[$id]);
  $line = (float)$p['price'] * (int)$qty;
  if ($isSub) $subSavings += round($line * $subscriptionRate, 2);
  $sub += $line; $pts += ppoints($p) * (int)$qty;
  $items[] = ['p'=>$p, 'qty'=>(int)$qty, 'line'=>$line, 'sub'=>$isSub];
}
$net = $sub - $subSavings;
/* Pull discount/shipping/total from the single source of truth (cart_compute) so the
   ambassador "FRIEND" welcome discount — set when arriving via a ?ref= link or code — applies here too. */
$t = cart_compute();
$code = $t['code']; $disc = $t['discount']; $ship = $t['shipping']; $grand = $t['total']; $qsav = $t['qty_savings'] ?? 0;
$freeShippingThreshold = free_shipping_threshold();
?>
<div class="pagehead"><div class="wrap"><h1>Your Bag</h1></div></div>
<section><div class="wrap">
<?php if (!$items) { ?>
  <div class="empty"><h3>Your bag is empty</h3>
    <p style="margin:.6rem 0 1.4rem">Tell our concierge what you're working on, or browse the shop.</p>
    <a class="btn btn-teal" href="/m/quiz.php">Take the routine quiz</a> &nbsp; <a class="btn btn-out" href="/m/shop.php">Shop all</a>
  </div>
<?php } else { ?>
  <div class="cart-grid" style="display:grid;grid-template-columns:1.7fr .9fr;gap:34px;align-items:start">
    <div>
      <?php if($freeShippingThreshold !== null && $freeShippingThreshold > 0 && $net < $freeShippingThreshold): ?><div class="ship-bar">You're <b><?= money($freeShippingThreshold-$net) ?></b> away from free shipping<div class="track"><div class="fill" style="width:<?= min(100,(int)round($net/$freeShippingThreshold*100)) ?>%"></div></div></div>
      <?php elseif($freeShippingThreshold !== null && $freeShippingThreshold > 0): ?><div class="ship-bar">You've unlocked <b>free shipping</b><div class="track"><div class="fill" style="width:100%"></div></div></div><?php endif; ?>
      <?php foreach ($items as $it){ $p=$it['p']; $img=pimg($p); ?>
      <div class="citem">
        <a class="ci" href="/m/product.php?id=<?= (int)$p['product_id'] ?>"><?= $img ? '<img src="'.$img.'">' : pbottle($p['product_name'], ptint($p['product_id'])) ?></a>
        <div><a href="/m/product.php?id=<?= (int)$p['product_id'] ?>"><div class="nm"><?= esc($p['product_name']) ?></div></a><div style="color:var(--gray);font-size:.82rem">Qty <?= $it['qty'] ?></div><?php if($it['sub']): ?><div style="margin-top:.3rem"><span class="subtag">↻ Subscription<?= $subscriptionPercent > 0 ? ' · save '.esc(number_format($subscriptionPercent, 0)).'%' : '' ?></span></div><?php endif; ?></div>
        <div class="pr"><?= money($it['line']) ?></div>
        <a href="/m/add.php?remove=<?= (int)$p['product_id'] ?>" title="Remove" style="color:var(--gray);font-weight:700">✕</a>
      </div>
      <?php } ?>
    </div>
    <div><?= render_cart_upsell(array_keys($cart)) ?><div class="csum">
      <h3 style="font-family:'Fraunces';font-weight:600;font-size:1.3rem;margin-bottom:1rem">Summary</h3>
      <?php $sessCode = $_SESSION['mcode'] ?? '';
      $codeApplied = promotions_enabled() && $sessCode !== '' && function_exists('promo_lookup') && promo_lookup($sessCode);
      if($codeApplied): ?>
        <div class="code-applied"><span>✓ Code <?= esc($sessCode) ?> applied</span><a href="/m/add.php?clearcode=1">remove</a></div>
      <?php elseif(promotions_enabled()): ?>
        <form class="code-form" action="/m/add.php" method="get"><input name="code" placeholder="Discount code"><button type="submit">Apply</button></form>
        <?php if(isset($_SESSION['mcode_err'])){ echo '<div style="color:var(--clay);font-size:.8rem;margin:-.5rem 0 .9rem">That code is not currently valid.</div>'; unset($_SESSION['mcode_err']); } ?>
      <?php endif; ?>
      <div class="line"><span>Subtotal</span><b><?= money($sub) ?></b></div>
      <?php if($subSavings>0): ?><div class="line" style="color:var(--forest)"><span>Subscription savings (<?= esc(number_format($subscriptionPercent, 0)) ?>%)</span><b>−<?= money($subSavings) ?></b></div><?php endif; ?>
      <?php if($qsav>0): ?><div class="line" style="color:var(--forest)"><span>Bulk savings</span><b>−<?= money($qsav) ?></b></div><?php endif; ?>
      <?php if($disc>0): ?><div class="line" style="color:var(--clay)"><span>Discount (<?= esc($code) ?>)</span><b>−<?= money($disc) ?></b></div><?php endif; ?>
      <div class="line"><span>Shipping</span><b><?= $ship==0 ? 'FREE' : money($ship) ?></b></div>
      <div class="tot"><span>Total</span><span><?= money($grand) ?></span></div>
      <a class="btn btn-teal" style="width:100%;justify-content:center;margin-top:1.1rem" href="/m/checkout.php">Checkout</a>
      <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.5rem" href="/m/shop.php">Continue shopping</a>
      <p style="font-size:.76rem;color:var(--gray);margin-top:.9rem;text-align:center">&#128274; Payment is accepted only through the verified checkout flow.</p>
    </div></div>
  </div>
<?php } ?>
</div></section>
<script>if(window.upwEvent) window.upwEvent('ViewCart');</script>
<?php require __DIR__.'/inc/footer.php'; ?>
