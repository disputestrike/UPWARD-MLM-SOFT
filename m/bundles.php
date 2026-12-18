<?php
$ACTIVE='bundles';
$PTITLE='Packs';
$PDESC='Upward packs: several bottles of the line in one order, at one price.';
require_once __DIR__.'/inc/header.php';
/* where the Brand Partner program runs a pack is how a person joins, so a shopper who is not a partner is told so and the
   packs show to a signed-in partner (inc/plan_shop.php) */
$planPacks=plan_shop(); $packsForPartners=$planPacks && !pricing_member_prices(); $partnerElsewhere=pack_partner_elsewhere();
$packNote=$planPacks?pack_bag_note([]):'';   /* why the pack they asked for is not here */
$all=products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by price desc ");
$keywords=['bundle','reset','master','recharge','pack','hydrate','starter','club'];
$items=array_values(array_filter($all,function($product)use($keywords){
  if(function_exists('product_is_pack')&&product_is_pack($product))return true;   /* every pack and bundle on sale, whatever its name (a live bundle turns the Packs link on) */
  $name=strtolower((string)$product['product_name']);
  foreach($keywords as $keyword)if(strpos($name,$keyword)!==false)return true;
  return false;
}));
usort($items,function($a,$b){ $ab=function_exists('product_is_bundle')&&product_is_bundle($a); $bb=function_exists('product_is_bundle')&&product_is_bundle($b); return $ab===$bb ? 0 : ($ab ? -1 : 1); });   /* a dated bundle first */
$__pn=pack_names_by_rule($items);
$packRuleLine=($__pn['first_count']?' '.$__pn['first'].($__pn['first_count']>1?' are first packs: you join with one of them, once.':' is a first pack: you join with it, once.'):'')
  .($__pn['repeat_count']?' '.$__pn['repeat'].' can be bought again at any time.':'');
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
    <?php if($packNote!==''): ?><div class="ship-bar" style="background:var(--paper);margin-bottom:18px" role="status"><?= esc($packNote) ?></div><?php endif; ?>
    <div class="v2-section-head">
      <div><p class="v2-kicker"><span></span> Upward packs</p><h2><?= $items?'The packs.':($packsForPartners?'Packs are for Brand Partners.':'Packs are coming.') ?></h2></div>
      <?php /* a pack costs its bottles less the Mix & save level they reach together (pack_derived_unit()): said once here, at
         the retail price only (a Brand Partner pays member prices, which carry no Mix & save) */
      $__packMixNote = $items && function_exists('routine_tiers') && routine_tiers() && !pricing_member_prices(); ?>
      <p><?= !$items ? ($packsForPartners ? 'A pack is how a Brand Partner joins, at the partner price. Every bottle is also sold on its own.' : 'Until then, every bottle is sold on its own.') : esc($planPacks && !$__packMixNote
        ? 'Each pack lists the bottles in it, at the partner price.'.$packRuleLine
        : ($__packMixNote
        ? 'A pack costs what its bottles cost together in one bag, with Mix & save already taken off. Its bottles also count toward Mix & save on any single bottles you add.'
        : 'Each pack lists the bottles in it. The bottles inside count toward Mix & save for any single bottles in the same bag.')) ?></p>
    </div>

    <?php if($items): ?>
      <div class="mk-grid"><?php foreach($items as $product)pcard($product); ?></div>
    <?php elseif($partnerElsewhere): ?>
      <div class="v2-catalog-empty"><div><h2>Your country does not run the program yet.</h2><p>Packs are sold to Brand Partners whose own country runs the Brand Partner program. You can buy every bottle on its own.</p></div><a class="btn v2-btn-primary" href="/m/shop.php">Shop the line</a></div>
    <?php elseif($packsForPartners): ?>
      <div class="v2-catalog-empty"><div><h2>Join with a pack.</h2><p>See the packs, what they cost and how to join. Already a partner? Sign in and the packs show here.</p></div><div class="mk-acts"><a class="btn v2-btn-primary" href="/m/brand-partners.php#join">How to join</a><a class="btn btn-out" href="/m/business-login.php">Sign in</a></div></div>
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
