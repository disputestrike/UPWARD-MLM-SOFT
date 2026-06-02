<?php $ACTIVE=''; $PTITLE='Your Bag'; require __DIR__.'/inc/header.php';
$cart = $_SESSION['mcart'] ?? [];
$items = []; $sub = 0; $pts = 0;
foreach ($cart as $id => $qty) {
  $p = product($id); if (!$p) continue;
  $line = (float)$p['price'] * (int)$qty; $sub += $line; $pts += ppoints($p) * (int)$qty;
  $items[] = ['p'=>$p, 'qty'=>(int)$qty, 'line'=>$line];
}
$ship = ($sub >= 99 || $sub == 0) ? 0 : 6.95;
$VALID_CODES = ['WELCOME10'=>10,'UPWARD10'=>10,'SAVE15'=>15,'FREESHIP'=>0];
$code = $_SESSION['mcode'] ?? ''; $disc = 0;
if ($code === 'FREESHIP') { $ship = 0; }
elseif (isset($VALID_CODES[$code])) { $disc = round($sub * $VALID_CODES[$code] / 100, 2); }
$grand = max(0, $sub - $disc) + $ship;
?>
<div class="pagehead"><div class="wrap"><h1>Your Bag</h1></div></div>
<section><div class="wrap">
<?php if (!$items) { ?>
  <div class="empty"><h3>Your bag is empty</h3>
    <p style="margin:.6rem 0 1.4rem">Tell our concierge what you're working on, or browse the shop.</p>
    <a class="btn btn-teal" href="/m/index.php#concierge">✦ Find my routine</a> &nbsp; <a class="btn btn-out" href="/m/shop.php">Shop all</a>
  </div>
<?php } else { ?>
  <div class="cart-grid" style="display:grid;grid-template-columns:1.7fr .9fr;gap:34px;align-items:start">
    <div>
      <?php if($sub < 99): ?><div class="ship-bar">You're <b><?= money(99-$sub) ?></b> away from FREE shipping<div class="track"><div class="fill" style="width:<?= min(100,(int)round($sub/99*100)) ?>%"></div></div></div>
      <?php else: ?><div class="ship-bar">🎉 You've unlocked <b>FREE shipping!</b><div class="track"><div class="fill" style="width:100%"></div></div></div><?php endif; ?>
      <?php foreach ($items as $it){ $p=$it['p']; $img=pimg($p); ?>
      <div class="citem">
        <a class="ci" href="/m/product.php?id=<?= (int)$p['product_id'] ?>"><?= $img ? '<img src="'.$img.'">' : pbottle($p['product_name'], ptint($p['product_id'])) ?></a>
        <div><a href="/m/product.php?id=<?= (int)$p['product_id'] ?>"><div class="nm"><?= esc($p['product_name']) ?></div></a><div style="color:var(--gray);font-size:.82rem">Qty <?= $it['qty'] ?> · <?= (int)ppoints($p) ?> pts each</div></div>
        <div class="pr"><?= money($it['line']) ?></div>
        <a href="/m/add.php?remove=<?= (int)$p['product_id'] ?>" title="Remove" style="color:var(--gray);font-weight:700">✕</a>
      </div>
      <?php } ?>
    </div>
    <div><div class="csum">
      <h3 style="font-family:'Fraunces';font-weight:600;font-size:1.3rem;margin-bottom:1rem">Summary</h3>
      <?php if($code && isset($VALID_CODES[$code])): ?>
        <div class="code-applied"><span>✓ Code <?= esc($code) ?> applied</span><a href="/m/add.php?clearcode=1">remove</a></div>
      <?php else: ?>
        <form class="code-form" action="/m/add.php" method="get"><input name="code" placeholder="Discount code"><button type="submit">Apply</button></form>
        <?php if(isset($_SESSION['mcode_err'])){ echo '<div style="color:var(--clay);font-size:.8rem;margin:-.5rem 0 .9rem">That code isn\'t valid — try WELCOME10.</div>'; unset($_SESSION['mcode_err']); } ?>
      <?php endif; ?>
      <div class="line"><span>Subtotal</span><b><?= money($sub) ?></b></div>
      <?php if($disc>0): ?><div class="line" style="color:var(--clay)"><span>Discount (<?= esc($code) ?>)</span><b>−<?= money($disc) ?></b></div><?php endif; ?>
      <div class="line"><span>Shipping</span><b><?= $ship==0 ? 'FREE' : money($ship) ?></b></div>
      <div class="tot"><span>Total</span><span><?= money($grand) ?></span></div>
      <a class="btn btn-teal" style="width:100%;justify-content:center;margin-top:1.1rem" href="/checkout.php">Checkout</a>
      <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.5rem" href="/m/shop.php">Continue shopping</a>
      <p style="font-size:.76rem;color:var(--gray);margin-top:.9rem;text-align:center">🔒 Secure checkout · 30-day money-back guarantee</p>
    </div></div>
  </div>
<?php } ?>
</div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
