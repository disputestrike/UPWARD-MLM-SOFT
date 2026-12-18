<?php $ACTIVE=''; $PTITLE='Your Bag'; require_once __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/offers.php';
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/drawer.php';   /* bag_qty_control(): the same quantity control as the drawer */
require_once __DIR__.'/inc/track_php.php';   /* track_contents(): ViewCart carries the bag's products */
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
$country = country_current();
/* Free shipping is measured on what is paid for the products after every saving and code; the bar reads the same figure
   cart_compute() priced delivery on, so it cannot say "free" while delivery is charged, or the other way round. */
$freeShip = free_shipping_progress($t);
$memberPricing = pricing_is_member_channel(price_channel_current());
$smartshipPercent = pricing_channel_percent(price_channel_current(true), $country);   /* 0 for a customer where the Smartship saving does not apply (pricing.php) */
/* a one-time line that could be on Smartship gets a switch: a bottle (not a pack or bundle) whose label allows a schedule,
   where Smartship is offered. It reads "Subscribe & save 10%" where the Smartship saving applies, "Switch to Smartship"
   where it does not (no saving is named there) */
$smartshipCan = smartship_offered();
$smartshipSwitch = static function (array $it, array $p) use ($smartshipCan): bool {
  return $smartshipCan && empty($it['sub']) && empty($it['is_pack']) && empty($it['is_bundle']) && !product_is_pack($p) && smartship_eligible($p);
};
?>
<div class="pagehead"><div class="wrap"><h1>Your Bag</h1></div></div>
<section><div class="wrap">
<?php if (($__packNote = pack_bag_note($cart)) !== ''): /* a pack this buyer may not have says why */ ?><div class="ship-bar" style="background:var(--paper)" role="status"><?= esc($__packNote) ?><?php if (plan_shop() && !pricing_member_prices() && !pack_partner_elsewhere()): ?> <a href="/m/business-login.php">Sign in</a><?php endif; ?></div><?php endif; ?>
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
      <?php if ($freeShip && !$freeShip['free']): ?><div class="ship-bar">You're <b><?= $m($freeShip['short']) ?></b> from free shipping<span style="color:var(--gray)"> (orders of <?= $m($freeShip['over']) ?> or more, after savings and codes)</span><div class="track"><div class="fill" style="width:<?= (int)$freeShip['pct'] ?>%"></div></div></div>
      <?php elseif ($freeShip): ?><div class="ship-bar">You've unlocked <b>free shipping</b><div class="track"><div class="fill" style="width:100%"></div></div></div><?php endif; ?>
      <?php foreach ($items as $it){ $p=$products[(int)$it['product_id']]; $img=pphoto($p); /* the same picture as the shop and the product page */ ?>
      <div class="citem">
        <a class="ci" href="/m/product.php?id=<?= (int)$p['product_id'] ?>"><?= $img ? img_html($img, ['kind' => 'tight', 'sizes' => '(max-width: 560px) 46px, 42px', 'width' => 80, 'height' => 80]) : pbottle($p['product_name'], ptint($p['product_id'])) ?></a>
        <div><a href="/m/product.php?id=<?= (int)$p['product_id'] ?>"><div class="nm"><?= esc($p['product_name']) ?></div></a><div style="color:var(--gray);font-size:.82rem"><?= $m($it['price']) ?> each<?= !empty($it['is_pack']) ? ' &middot; Pack' : (!empty($it['is_bundle']) ? ' &middot; Bundle' : '') ?></div><?= bag_qty_control($it, (string)$p['product_name']) ?><?= function_exists('bag_stock_note') ? bag_stock_note($p, (int)$it['qty']) : '' ?><?php if($it['sub']): ?><div style="margin-top:.3rem"><span class="subtag">↻ Smartship<?= $smartshipPercent > 0 ? ' · save '.esc(number_format($smartshipPercent, 0)).'%' : '' ?></span> <a class="textlink" style="font-size:.82rem" href="/m/add.php?subset=<?= (int)$p['product_id'] ?>&amp;sub=0&amp;t=<?= esc(csrf_token()) ?>">Switch to one-time</a></div><?php elseif ($smartshipSwitch($it, $p)): ?><div style="margin-top:.3rem"><a class="textlink" style="font-size:.82rem" href="/m/add.php?subset=<?= (int)$p['product_id'] ?>&amp;sub=1&amp;t=<?= esc(csrf_token()) ?>"><?= $smartshipPercent > 0 ? 'Subscribe &amp; save '.esc(number_format($smartshipPercent, 0)).'%' : 'Switch to Smartship' ?></a></div><?php endif; ?></div>
        <div class="pr"><?= $m($it['line']) ?></div>
        <a href="/m/add.php?remove=<?= (int)$p['product_id'] ?>&amp;t=<?= esc(csrf_token()) ?>" title="Remove" aria-label="Remove <?= esc($p['product_name']) ?>" class="citem-rm" style="color:var(--gray);font-weight:700;display:inline-flex;align-items:center;justify-content:center;min-width:44px;min-height:44px">✕</a>
      </div>
      <?php } ?>
    </div>
    <div class="cart-side"><?= render_cart_upsell(array_keys($cart)) ?><div class="csum">
      <h3 style="font-family:var(--font);font-weight:600;font-size:1.3rem;margin-bottom:1rem">Summary</h3>
      <?php $sessCode = $_SESSION['mcode'] ?? '';
      $codeApplied = promotions_enabled() && $sessCode !== '' && function_exists('promo_lookup') && promo_lookup($sessCode);
      if($codeApplied): ?>
        <div class="code-applied"><span><?= (string)($t['code_note'] ?? '') !== '' ? 'Code '.esc(strtoupper((string)$sessCode)).' entered' : '✓ Code '.esc($sessCode).' applied' /* never "applied" beside the line that says why it takes nothing off */ ?></span><a href="/m/add.php?clearcode=1">remove</a></div>
      <?php elseif(promotions_enabled()): ?>
        <form class="code-form" action="/m/add.php" method="get"><input name="code" placeholder="Discount code"><button type="submit">Apply</button></form>
        <?php if(isset($_SESSION['mcode_err'])){ echo '<div style="color:var(--clay);font-size:.8rem;margin:-.5rem 0 .9rem">That code is not currently valid.</div>'; unset($_SESSION['mcode_err']); } ?>
      <?php endif; ?>
      <?php if ($codeApplied && (string)($t['code_note'] ?? '') !== ''): /* a code that takes nothing off this bag says why */ ?><div style="color:var(--clay);font-size:.8rem;margin:-.5rem 0 .9rem"><?= esc((string)$t['code_note']) ?></div><?php endif; ?>
      <?php /* what Mix & save does for this bag, from cart_compute()'s own count; it never promises a saving on a pack */
      $__nudge = function_exists('routine_nudge') ? routine_nudge($t) : '';
      if ($__nudge !== ''): ?><div class="cart-save"><?= esc($__nudge) ?></div><?php endif; ?>
      <div class="line"><span>Subtotal</span><b><?= $m($sub) ?></b></div>
      <?php if($subSavings>0): ?><div class="line" style="color:var(--forest)"><span>Smartship saving (<?= esc(number_format($smartshipPercent, 0)) ?>%)</span><b>−<?= $m($subSavings) ?></b></div><?php endif; ?>
      <?php if($qsav>0): ?><div class="line" style="color:var(--forest)"><span>Mix &amp; save</span><b>−<?= $m($qsav) ?></b></div><?php endif; ?>
      <?php if($disc>0): ?><div class="line" style="color:var(--clay)"><span>Discount (<?= esc($code) ?>)</span><b>−<?= $m($disc) ?></b></div><?php endif; ?>
      <div class="line"><span>Shipping<?= !empty($t['shipping_estimated']) ? ' (estimate)' : '' ?></span><b><?= $ship==0 ? 'FREE' : $m($ship) ?></b></div>
      <?php if (!empty($t['shipping_estimated'])): ?><p style="font-size:.78rem;color:var(--gray);margin:-.2rem 0 .5rem">Delivery is priced from your address at checkout.</p><?php endif; ?>
      <?php if((float)$t['tax']>0): ?><div class="line"><span><?= esc($t['tax_label']) ?><?= $t['tax_label']==='VAT' ? ' ('.esc(rtrim(rtrim(number_format((float)$t['vat_rate'],3),'0'),'.')).'%)' : '' ?></span><b><?= $m($t['tax']) ?></b></div><?php endif; ?>
      <div class="tot"><span>Total</span><span><?= $m($grand) ?></span></div>
      <?php if (money_back_line() !== ''): ?><p style="font-size:.84rem;color:var(--forest-d);font-weight:600;margin:.7rem 0 0;text-align:right"><?= esc(money_back_line()) ?></p><?php endif; ?>
      <a class="btn btn-teal" style="width:100%;justify-content:center;margin-top:1.1rem" href="/m/checkout.php">Checkout</a>
      <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.5rem" href="/m/shop.php">Continue shopping</a>
      <p style="font-size:.76rem;color:var(--gray);margin-top:.9rem;text-align:center">&#128274; Secure checkout. Card details never touch our servers.</p>
    </div></div>
  </div>
<?php } ?>
</div></section>
<?php if ($items): ?><script>if(window.upwEvent) window.upwEvent('ViewCart',<?= json_encode(['value' => round((float)$grand, 2), 'currency' => (string)$currency]
  + track_contents(array_map(static function ($it) { return ['product_id' => (int)$it['product_id'], 'qty' => (int)$it['qty'], 'price' => (float)$it['price'], 'name' => (string)$it['name']]; }, $items)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);</script><?php endif; ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
