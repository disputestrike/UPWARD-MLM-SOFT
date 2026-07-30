<?php
$ACTIVE='bundles';
$PTITLE='Supplement Bundles';
$PDESC='Explore targeted Upward supplement bundles for daily foundations, focus, hydration, movement, and habit-based goals.';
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
$showcase=array_values(array_filter(merchandising_catalog(),function($item){
  return in_array((int)$item['id'],[11,12,13,14,18,25],true);
}));
?>

<main>
  <section class="v2-pagehead">
    <div class="wrap v2-pagehead-grid">
      <div><p class="v2-kicker"><span></span> More of your routine, in one place.</p><h1>Targeted supplement bundles.</h1></div>
      <p>Explore curated combinations across daily foundations, focus, hydration, movement, and habit-based goals. Review every included product before purchase.</p>
    </div>
  </section>

  <section class="v2-catalog"><div class="wrap">
    <div class="v2-section-head">
      <div><p class="v2-kicker"><span></span> The Upward bundle collection</p><h2><?= $items?'Current bundle options.':'Preview the collection.' ?></h2></div>
      <p><?= $items?'Review current price, product information, and purchase terms for every available routine.':'These are real Upward product combinations. Purchasing appears only after pricing, inventory, fulfillment, and payment approvals are live.' ?></p>
    </div>

    <?php if($items): ?>
      <div class="row v2-product-row"><?php foreach($items as $product)pcard($product); ?></div>
    <?php else: ?>
      <div class="v3-product-grid">
        <?php foreach($showcase as $item): ?>
          <article class="v3-product-card">
            <a class="v3-product-image" href="/m/index.php#availability" aria-label="Check availability for <?= esc($item['name']) ?>">
              <img src="<?= esc($item['image']) ?>" alt="<?= esc($item['name']) ?>" loading="lazy">
            </a>
            <div class="v3-product-body">
              <p class="v3-product-meta"><span><?= esc($item['eyebrow']) ?></span></p>
              <h3><?= esc($item['name']) ?></h3>
              <p><?= esc($item['summary']) ?></p>
              <div class="v3-product-actions"><span>Product preview</span><a class="v3-details-link" href="/m/index.php#availability">Check availability &rarr;</a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <article class="v2-reset-intro" style="margin-top:clamp(3rem,7vw,6rem)">
      <div>
        <p class="v2-kicker light"><span></span> Optional accountability</p>
        <h2>Products are the collection. The challenge supports the routine.</h2>
        <p>The free challenge adds meal awareness, movement tracking, private progress, community, and an accountability buddy. No product purchase is required to participate.</p>
        <div class="v2-actions"><a class="btn v2-btn-light" href="/m/challenge-preview.php">Preview the challenge</a><a class="btn v2-btn-ghost" href="<?= esc($joinUrl) ?>">Join free</a></div>
      </div>
      <div class="v2-reset-art"><img src="/m/assets/challenge-accountability-hero.webp" alt="Friends supporting one another in the optional Upward challenge" loading="lazy"></div>
    </article>
  </div></section>
</main>

<?php require __DIR__.'/inc/footer.php'; ?>
