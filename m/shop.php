<?php
$ACTIVE = 'shop';
$goal = preg_replace('/[^a-z]/','',strtolower((string)($_GET['goal'] ?? '')));
require_once __DIR__.'/inc/auth.php';
$PTITLE = isset($GOAL_LABELS[$goal]) ? $GOAL_LABELS[$goal].' Supplements' : 'Shop Upward Supplements';
$PDESC = 'Explore the Upward supplement collection by goal, with current pricing and direct add-to-bag actions when ordering is available.';
$all = products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by price desc ");
$items = $all;
if(isset($GOAL_KW[$goal])){
  $keywords=$GOAL_KW[$goal];
  $items=array_values(array_filter($all,function($product)use($keywords){
    $name=strtolower((string)$product['product_name']);
    foreach($keywords as $keyword)if(strpos($name,$keyword)!==false)return true;
    return false;
  }));
}
$previewItems=merchandising_catalog();
$previewGoalMap=['reset'=>'foundations','energy'=>'energy','focus'=>'focus','joints'=>'joints','weight'=>'weight'];
if(isset($previewGoalMap[$goal])){
  $previewGoal=$previewGoalMap[$goal];
  $previewItems=array_values(array_filter($previewItems,function($item)use($previewGoal){
    return in_array($previewGoal,$item['goals'],true);
  }));
}elseif($goal!==''){
  $previewItems=[];
}
require __DIR__.'/inc/header.php';
?>

<main>
  <section class="v2-pagehead">
    <div class="wrap">
      <div class="v2-pagehead-grid">
        <div>
          <p class="v2-kicker"><span></span> The Upward supplement collection</p>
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
      <span><?= $items ? count($items).' '.(count($items)===1?'product':'products').' available in this view' : 'Collection preview &middot; ordering opens after verification' ?></span>
      <a href="/m/bundles.php">Explore targeted bundles &rarr;</a>
    </div>
    <?php if($items): ?>
      <div class="row v2-product-row"><?php foreach($items as $product)pcard($product); ?></div>
    <?php else: ?>
      <div class="v3-product-grid">
        <?php foreach($previewItems as $item): ?>
          <article class="v3-product-card">
            <a class="v3-product-image" href="/m/index.php#availability" aria-label="Check availability for <?= esc($item['name']) ?>">
              <img src="<?= esc($item['image']) ?>" alt="<?= esc($item['name']) ?>" loading="lazy">
              <span><?= esc($item['eyebrow']) ?></span>
            </a>
            <div class="v3-product-body">
              <div class="v3-product-meta"><span>Product preview</span></div>
              <h3><a href="/m/index.php#availability"><?= esc($item['name']) ?></a></h3>
              <p><?= esc($item['summary']) ?></p>
              <div class="v3-product-actions"><a class="v3-details-link" href="/m/index.php#availability">Check availability &rarr;</a></div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if(!$previewItems): ?><div class="v2-catalog-empty"><div><h2>No products match this goal yet.</h2><p>Choose another goal to explore the Upward collection.</p></div><a class="btn v2-btn-primary" href="/m/shop.php">View all products</a></div><?php endif; ?>
    <?php endif; ?>
  </div></section>
</main>

<?php require __DIR__.'/inc/footer.php'; ?>
