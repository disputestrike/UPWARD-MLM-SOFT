<?php
$ACTIVE='bundles';
$PTITLE='Packs';
$PDESC='Upward packs: several bottles of the line in one order, at one price.';
require_once __DIR__.'/inc/header.php';
$all=products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by price desc ");
$keywords=['bundle','reset','master','recharge','pack','hydrate','starter','club'];
$items=array_values(array_filter($all,function($product)use($keywords){
  if(function_exists('product_is_pack')&&product_is_pack($product))return true;   /* every pack and bundle on sale, whatever its name (a live bundle turns the Packs link on) */
  $name=strtolower((string)$product['product_name']);
  foreach($keywords as $keyword)if(strpos($name,$keyword)!==false)return true;
  return false;
}));
usort($items,function($a,$b){ $ab=function_exists('product_is_bundle')&&product_is_bundle($a); $bb=function_exists('product_is_bundle')&&product_is_bundle($b); return $ab===$bb ? 0 : ($ab ? -1 : 1); });   /* a dated bundle first */
$joinUrl=challenge_enrollment_enabled()
  ? (logged_in()?'/m/challenge-enroll.php?challenge=reset-transformation-30':'/m/challenge-access.php?next='.urlencode('/m/challenge-enroll.php?challenge=reset-transformation-30'))
  : '/m/challenges.php';
?>

<main>
  <section class="v2-pagehead">
    <div class="wrap v2-pagehead-grid">
      <div><p class="v2-kicker"><span></span> More bottles, one order.</p><h1>Stock the shelf once.</h1></div>
      <p>A pack puts more than one bottle of the line in one order, so a household or a routine with several bottles is one checkout, not three. Every bottle in a pack has its own label page.</p>
    </div>
  </section>

  <section class="v2-catalog"><div class="wrap">
    <div class="v2-section-head">
      <div><p class="v2-kicker"><span></span> Upward packs</p><h2><?= $items?'The packs.':'Packs are coming.' ?></h2></div>
      <?php /* a pack costs its bottles less the Mix & save level they reach together (pack_derived_unit()): said once here, at
         the retail price only (a Brand Partner pays member prices, which carry no Mix & save) */
      $__packMixNote = $items && function_exists('routine_tiers') && routine_tiers() && !pricing_member_prices(); ?>
      <p><?= !$items ? 'Until then, every bottle is sold on its own.' : esc($__packMixNote
        ? 'A pack costs what its bottles cost together in one bag, with Mix & save already taken off. Its bottles also count toward Mix & save on any single bottles you add.'
        : 'Each pack lists the bottles in it. The bottles inside count toward Mix & save for any single bottles in the same bag.') ?></p>
    </div>

    <?php if($items): ?>
      <div class="mk-grid"><?php foreach($items as $product)pcard($product); ?></div>
    <?php else: ?>
      <div class="v2-catalog-empty"><div><h2>No packs are on sale yet.</h2><p>Every bottle is sold on its own today.</p></div><a class="btn v2-btn-primary" href="/m/shop.php">Shop the line</a></div>
    <?php endif; ?>

    <article class="v2-reset-intro" style="margin-top:clamp(3rem,7vw,6rem)">
      <div>
        <p class="v2-kicker light"><span></span> Optional accountability</p>
        <h2>The bottles are the routine. The challenge keeps you on it.</h2>
        <p>Thirty days of meals logged, daily movement, a cohort and a buddy. Free, with nothing to buy, and your numbers stay private unless you share them.</p>
        <div class="v2-actions"><a class="btn v2-btn-light" href="/m/challenge-preview.php">Preview the challenge</a><a class="btn v2-btn-ghost" href="<?= esc($joinUrl) ?>">Join free</a></div>
      </div>
      <div class="v2-reset-art"><img src="/m/assets/challenge-accountability-hero.webp" alt="Friends supporting one another in the optional Upward challenge" loading="lazy"></div>
    </article>
  </div></section>
</main>

<?php require_once __DIR__.'/inc/footer.php'; ?>
