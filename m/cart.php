<?php $ACTIVE=''; $PTITLE='Your Bag'; require_once __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/offers.php';
require_once __DIR__.'/inc/orders.php';
/* Every number on this page comes from cart_compute(): the shopper's country currency, their
   price channel (Brand Partners pay member prices), the country's shipping and VAT. */
$cart = $_SESSION['mcart'] ?? [];
$t = cart_compute();
$currency = $t['currency'];
$m = function($amount) use ($currency) { return esc(money_in((float)$amount, $currency)); };
$products = [];
foreach ($t['items'] as $it) { $p = product($it['product_id']); if ($p) $products[(int)$it['product_id']] = $p; }
$items = array_values(array_filter($t['items'], function($it) use ($products) { return isset($products[(int)$it['product_id']]); }));
$sub = $t['subtotal']; $subSavings = $t['savings']; $qsav = $t['qty_savings'] ?? 0;
$code = $t['code']; $disc = $t['discount']; $ship = $t['shipping']; $grand = $t['total'];
$net = $sub - $subSavings - $qsav;
$country = country_current();
$freeShippingThreshold = pricing_free_shipping_threshold($country);
$memberPricing = pricing_is_member_channel(price_channel_current());
$smartshipPercent = pricing_discount_percent(price_channel_current(true));
?>
<div class="pagehead"><div class="wrap"><h1>Your Bag</h1></div></div>
<section><div class="wrap">
<?php if (!$items) { ?>
  <div class="empty"><h3>Your bag is empty</h3>
    <p style="margin:.6rem 0 1.4rem">Not sure where to start? <a href="/m/quiz.php">Take the 60-second quiz.</a></p>
    <div class="mk-acts"><a class="btn btn-teal" href="/m/quiz.php">Take the routine quiz</a><a class="btn btn-out" href="/m/shop.php">Shop all</a></div>
  </div>
<?php } else { ?>
  <div class="cart-grid" style="display:grid;grid-template-columns:1.7fr .9fr;gap:34px;align-items:start">
    <div>
      <?php if (($__oneTimeNote = smartship_bag_note()) !== ''): /* a line changed from Smartship to one-time (a short-program bottle) says so once */ ?><div class="ship-bar" style="background:var(--paper)"><?= esc($__oneTimeNote) ?></div><?php endif; ?>
      <?php if($memberPricing): ?><div class="ship-bar" style="background:var(--paper)">Brand Partner pricing: you pay the member price<?= pricing_discount_percent('member_online') > 0 ? ' less '.esc(number_format(pricing_discount_percent('member_online'), 0)).'% for ordering online' : '' ?>.</div><?php endif; ?>
      <?php if($freeShippingThreshold !== null && $freeShippingThreshold > 0 && $net < $freeShippingThreshold): ?><div class="ship-bar">You're <b><?= $m($freeShippingThreshold-$net) ?></b> from free shipping<div class="track"><div class="fill" style="width:<?= min(100,(int)round($net/$freeShippingThreshold*100)) ?>%"></div></div></div>
      <?php elseif($freeShippingThreshold !== null && $freeShippingThreshold > 0): ?><div class="ship-bar">You've unlocked <b>free shipping</b><div class="track"><div class="fill" style="width:100%"></div></div></div><?php endif; ?>
      <?php foreach ($items as $it){ $p=$products[(int)$it['product_id']]; $img=pimg($p); ?>
      <div class="citem">
        <a class="ci" href="/m/product.php?id=<?= (int)$p['product_id'] ?>"><?= $img ? '<img src="'.esc($img).'" alt="">' : pbottle($p['product_name'], ptint($p['product_id'])) ?></a>
        <div><a href="/m/product.php?id=<?= (int)$p['product_id'] ?>"><div class="nm"><?= esc($p['product_name']) ?></div></a><div style="color:var(--gray);font-size:.82rem">Qty <?= (int)$it['qty'] ?> &middot; <?= $m($it['price']) ?> each<?= !empty($it['is_pack']) ? ' &middot; Pack' : '' ?></div><?php if($it['sub']): ?><div style="margin-top:.3rem"><span class="subtag">↻ Smartship<?= $smartshipPercent > 0 ? ' · save '.esc(number_format($smartshipPercent, 0)).'%' : '' ?></span></div><?php endif; ?></div>
        <div class="pr"><?= $m($it['line']) ?></div>
        <a href="/m/add.php?remove=<?= (int)$p['product_id'] ?>&amp;t=<?= esc(csrf_token()) ?>" title="Remove" aria-label="Remove <?= esc($p['product_name']) ?>" style="color:var(--gray);font-weight:700">✕</a>
      </div>
      <?php } ?>
    </div>
    <div><?= render_cart_upsell(array_keys($cart)) ?><div class="csum">
      <h3 style="font-family:var(--font);font-weight:600;font-size:1.3rem;margin-bottom:1rem">Summary</h3>
      <?php $sessCode = $_SESSION['mcode'] ?? '';
      $codeApplied = promotions_enabled() && $sessCode !== '' && function_exists('promo_lookup') && promo_lookup($sessCode);
      if($codeApplied): ?>
        <div class="code-applied"><span>✓ Code <?= esc($sessCode) ?> applied</span><a href="/m/add.php?clearcode=1">remove</a></div>
      <?php elseif(promotions_enabled()): ?>
        <form class="code-form" action="/m/add.php" method="get"><input name="code" placeholder="Discount code"><button type="submit">Apply</button></form>
        <?php if(isset($_SESSION['mcode_err'])){ echo '<div style="color:var(--clay);font-size:.8rem;margin:-.5rem 0 .9rem">That code is not currently valid.</div>'; unset($_SESSION['mcode_err']); } ?>
      <?php endif; ?>
      <?php if (!$memberPricing && function_exists('routine_next')):
        $__ru = 0; foreach ($items as $__it) { if (empty($__it['is_pack']) && empty($__it['sub'])) $__ru += (int)$__it['qty']; }
        $__rn = routine_next($__ru);
        if ($__ru >= 1 && $__rn): ?><div class="cart-save">Add <?= (int)$__rn['need'] ?> more bottle<?= (int)$__rn['need'] === 1 ? '' : 's' ?> and save <?= (int)$__rn['discount_pct'] ?>% on everything in your bag.</div>
        <?php elseif ($__ru >= 1 && routine_pct($__ru) > 0): ?><div class="cart-save">Your <?= (int)routine_pct($__ru) ?>% routine saving is on.</div><?php endif; endif; ?>
      <div class="line"><span>Subtotal</span><b><?= $m($sub) ?></b></div>
      <?php if($subSavings>0): ?><div class="line" style="color:var(--forest)"><span>Smartship savings (<?= esc(number_format($smartshipPercent, 0)) ?>%)</span><b>−<?= $m($subSavings) ?></b></div><?php endif; ?>
      <?php if($qsav>0): ?><div class="line" style="color:var(--forest)"><span>Savings</span><b>−<?= $m($qsav) ?></b></div><?php endif; ?>
      <?php if($disc>0): ?><div class="line" style="color:var(--clay)"><span>Discount (<?= esc($code) ?>)</span><b>−<?= $m($disc) ?></b></div><?php endif; ?>
      <div class="line"><span>Shipping<?= !empty($t['shipping_estimated']) ? ' (estimate)' : '' ?></span><b><?= $ship==0 ? 'FREE' : $m($ship) ?></b></div>
      <?php if (!empty($t['shipping_estimated'])): ?><p style="font-size:.78rem;color:var(--gray);margin:-.2rem 0 .5rem">Delivery is priced from your address at checkout.</p><?php endif; ?>
      <?php if((float)$t['tax']>0): ?><div class="line"><span><?= esc($t['tax_label']) ?><?= $t['tax_label']==='VAT' ? ' ('.esc(rtrim(rtrim(number_format((float)$t['vat_rate'],3),'0'),'.')).'%)' : '' ?></span><b><?= $m($t['tax']) ?></b></div><?php endif; ?>
      <div class="tot"><span>Total</span><span><?= $m($grand) ?></span></div>
      <p style="font-size:.76rem;color:var(--gray);margin:.4rem 0 0;text-align:right">Prices in <?= esc($country['name'].' · '.$currency) ?></p>
      <?php if (money_back_line() !== ''): ?><p style="font-size:.84rem;color:var(--forest-d);font-weight:600;margin:.7rem 0 0;text-align:right"><?= esc(money_back_line()) ?></p><?php endif; ?>
      <a class="btn btn-teal" style="width:100%;justify-content:center;margin-top:1.1rem" href="/m/checkout.php">Checkout</a>
      <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.5rem" href="/m/shop.php">Continue shopping</a>
      <p style="font-size:.76rem;color:var(--gray);margin-top:.9rem;text-align:center">&#128274; Secure checkout. Card details never touch our servers.</p>
    </div></div>
  </div>
<?php } ?>
</div></section>
<script>if(window.upwEvent) window.upwEvent('ViewCart');</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
