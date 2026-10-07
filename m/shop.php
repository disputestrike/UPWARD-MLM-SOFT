<?php
$ACTIVE = 'shop';
$goal = preg_replace('/[^a-z]/','',strtolower((string)($_GET['goal'] ?? '')));
require_once __DIR__.'/inc/auth.php';
$PTITLE = isset($GOAL_LABELS[$goal]) ? $GOAL_LABELS[$goal].' Supplements' : 'Shop Upward Supplements';
$PDESC = 'Explore the Upward supplement collection by goal, with current pricing and direct add-to-bag actions when ordering is available.';
$all = products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by price desc ");
/* The launch line first in its set order, then packs, then anything else (dearest first). */
$lineupOrder = array_flip(array_map(static fn($e) => strtolower($e['name']), product_lineup()));
usort($all, static function ($x, $y) use ($lineupOrder) {
  $rank = static function ($p) use ($lineupOrder) { $entry = product_lineup_entry($p); if ($entry) return $lineupOrder[strtolower($entry['name'])]; return (function_exists('product_is_pack') && product_is_pack($p)) ? 100 : 200; };
  return [$rank($x), -(float)$x['price']] <=> [$rank($y), -(float)$y['price']];
});
$items = $all;
if(isset($GOAL_LABELS[$goal])){
  $items=array_values(array_filter($all,function($product)use($goal){ return product_goal($product)===$goal; }));
}
/* Launch products not yet on sale are shown as previews, so the line is always visible. */
$liveSkus=[];
foreach($all as $product){ $entry=product_lineup_entry($product); if($entry)$liveSkus[$entry['sku']]=true; }
$previewItems=array_values(array_filter(product_lineup(),function($entry)use($goal,$liveSkus){
  return !isset($liveSkus[$entry['sku']]) && ($goal===''||$entry['goal']===$goal);
}));
require_once __DIR__.'/inc/header.php';
?>

<main>
  <section class="v2-pagehead">
    <div class="wrap">
      <div class="v2-pagehead-grid">
        <div>
          <p class="v2-kicker"><span></span> The Upward line</p>
          <h1><?= esc(isset($GOAL_LABELS[$goal]) ? $GOAL_LABELS[$goal] : 'Shop supplements') ?></h1>
        </div>
        <p>Compare only the products currently approved for public sale. Every product page separates current information from what still needs evidence.</p>
      </div>
      <nav class="v2-filterbar" aria-label="Filter products by goal">
        <a href="/m/shop.php" class="<?= $goal===''?'on':'' ?>">All approved</a>
        <?php foreach($GOAL_LABELS as $key=>$label): ?>
          <a href="/m/shop.php?goal=<?= esc($key) ?>" class="<?= $goal===$key?'on':'' ?>"><?= esc($label) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
  </section>

  <section class="v2-catalog"><div class="wrap">
    <div class="v2-catalog-meta">
      <span><?= $items ? count($items).' '.(count($items)===1?'product':'products').' available in this view' : 'Line preview &middot; ordering opens after verification' ?></span>
      <a href="/m/bundles.php">See packs &rarr;</a>
    </div>
    <?php if($items): ?>
      <div class="row v2-product-row"><?php foreach($items as $product)pcard($product); ?></div>
    <?php endif; ?>
    <?php if($previewItems): ?>
      <div class="v3-product-grid"<?= $items?' style="margin-top:2rem"':'' ?>>
        <?php foreach($previewItems as $item): ?>
          <article class="v3-product-card">
            <a class="v3-product-image" href="/m/index.php#availability" aria-label="Check availability for <?= esc($item['name']) ?>">
              <img src="<?= esc(product_label_svg($item['name'],$item['color'],'60 capsules')) ?>" alt="<?= esc($item['name']) ?>" loading="lazy">
              <span><?= esc($GOAL_LABELS[$item['goal']] ?? 'Upward') ?></span>
            </a>
            <div class="v3-product-body">
              <div class="v3-product-meta"><span>Coming soon</span></div>
              <h3><a href="/m/index.php#availability"><?= esc($item['name']) ?></a></h3>
              <p>Coming soon. The full label and details appear here when it goes on sale.</p>
              <div class="v3-product-actions"><a class="v3-details-link" href="/m/index.php#availability">Check availability &rarr;</a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if(!$items && !$previewItems): ?><div class="v2-catalog-empty"><div><h2>No products match this goal yet.</h2><p>Choose another goal to explore the Upward line.</p></div><a class="btn v2-btn-primary" href="/m/shop.php">View all products</a></div><?php endif; ?>
  </div></section>
</main>

<?php require_once __DIR__.'/inc/footer.php'; ?>
