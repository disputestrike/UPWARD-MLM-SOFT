<?php
$ACTIVE='bundles';
$PTITLE='Reset Routines';
$PDESC='Start with the free Upward 30-Day Weight & Habit Reset, then review optional approved products separately.';
require __DIR__.'/inc/header.php';
$all=products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by price desc ");
$keywords=['bundle','reset','master','recharge','pack','hydrate','starter','club'];
$items=array_values(array_filter($all,function($product)use($keywords){
  $name=strtolower((string)$product['product_name']);
  foreach($keywords as $keyword)if(strpos($name,$keyword)!==false)return true;
  return false;
}));
$joinUrl=challenge_enrollment_enabled()
  ? (logged_in()?'/m/challenge-enroll.php?challenge=reset-transformation-30':'/m/challenge-access.php?next='.urlencode('/m/challenge-enroll.php?challenge=reset-transformation-30'))
  : '/m/challenges.php';
?>

<main>
  <section class="v2-pagehead">
    <div class="wrap v2-pagehead-grid">
      <div><p class="v2-kicker"><span></span> Challenge first. Products optional.</p><h1>Build your reset routine.</h1></div>
      <p>Begin with the structure—meal awareness, movement, tracking, and accountability. Add a product only when its current information fits your own decision.</p>
    </div>
  </section>

  <section class="v2-catalog"><div class="wrap">
    <article class="v2-reset-intro">
      <div>
        <p class="v2-kicker light"><span></span> The Upward 30-Day Weight &amp; Habit Reset</p>
        <h2>A complete digital experience, free to join.</h2>
        <p>Daily check-ins, a flexible food guide, movement tracking, private measurements, community, an accountability buddy, and optional moderated public results.</p>
        <div class="v2-actions"><a class="btn v2-btn-light" href="/m/challenge-preview.php">See every screen</a><a class="btn v2-btn-ghost" href="<?= esc($joinUrl) ?>">Join free</a></div>
      </div>
      <div class="v2-reset-art"><img src="/m/assets/challenge-accountability-hero.webp" alt="Friends supporting one another in the Upward challenge" loading="eager"></div>
    </article>

    <div class="v2-section-head">
      <div><p class="v2-kicker"><span></span> Optional product routines</p><h2><?= $items?'Current reset options.':'No invented bundles.' ?></h2></div>
      <p><?= $items?'Review the current price, product information, and purchase terms for each approved routine.':'A bundle appears here only after its products, price, inventory, fulfillment, and claims have passed their separate approval gates.' ?></p>
    </div>

    <?php if($items): ?>
      <div class="row v2-product-row"><?php foreach($items as $product)pcard($product); ?></div>
    <?php else: ?>
      <div class="v2-catalog-empty">
        <div><h2>The free reset is ready. Product bundles remain evidence-gated.</h2><p>You can use the entire challenge without a purchase. Approved product routines will appear here when their exact contents and economics are ready—never because a marketing page needs something to sell.</p></div>
        <a class="btn btn-out" href="/m/shop.php">Review approved products</a>
      </div>
    <?php endif; ?>
  </div></section>
</main>

<?php require __DIR__.'/inc/footer.php'; ?>
