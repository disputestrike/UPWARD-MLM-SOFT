<?php
$ACTIVE='bundles';
$PTITLE='Packs';
$PDESC='Upward packs combine products from the line in one order.';
require_once __DIR__.'/inc/header.php';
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
      <div><p class="v2-kicker"><span></span> More of the line, in one order.</p><h1>Packs.</h1></div>
      <p>A pack combines products from the Upward line in one order. Review every included product before purchase.</p>
    </div>
  </section>

  <section class="v2-catalog"><div class="wrap">
    <div class="v2-section-head">
      <div><p class="v2-kicker"><span></span> Upward packs</p><h2><?= $items?'Current packs.':'Coming soon.' ?></h2></div>
      <p><?= $items?'Review current price, product information, and purchase terms for every pack.':'Packs go on sale once their pricing, inventory, fulfillment, and payment approvals are live.' ?></p>
    </div>

    <?php if($items): ?>
      <div class="row v2-product-row"><?php foreach($items as $product)pcard($product); ?></div>
    <?php else: ?>
      <div class="v2-catalog-empty"><div><h2>No packs are on sale yet.</h2><p>Packs appear here as soon as they are published. Each product in the line can be bought on its own today.</p></div><a class="btn v2-btn-primary" href="/m/shop.php">Shop the line</a></div>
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

<?php require_once __DIR__.'/inc/footer.php'; ?>
