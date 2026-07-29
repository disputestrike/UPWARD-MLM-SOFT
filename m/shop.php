<?php
$ACTIVE = 'shop';
$goal = preg_replace('/[^a-z]/','',strtolower((string)($_GET['goal'] ?? '')));
require_once __DIR__.'/inc/auth.php';
$PTITLE = isset($GOAL_LABELS[$goal]) ? $GOAL_LABELS[$goal].' Products' : 'Shop Approved Products';
$PDESC = 'Explore Upward products by goal with current pricing, label-first information, and no required connection to challenge participation.';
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
require __DIR__.'/inc/header.php';
?>

<main>
  <section class="v2-pagehead">
    <div class="wrap">
      <div class="v2-pagehead-grid">
        <div>
          <p class="v2-kicker"><span></span> Goal first. Format second.</p>
          <h1><?= esc(isset($GOAL_LABELS[$goal]) ? $GOAL_LABELS[$goal] : 'Find your starting point') ?></h1>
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
      <span><?= count($items) ?> <?= count($items)===1?'product':'products' ?> available in this view</span>
      <a href="/m/challenge-preview.php">Not ready to shop? Preview the free challenge →</a>
    </div>
    <?php if($items): ?>
      <div class="row v2-product-row"><?php foreach($items as $product)pcard($product); ?></div>
    <?php else: ?>
      <div class="v2-catalog-empty">
        <div><h2>No approved products match this goal yet.</h2><p>Upward does not publish placeholder inventory or make a product purchasable before its product, pricing, inventory, fulfillment, and claims gates are complete. You can still join the free challenge without buying anything.</p></div>
        <a class="btn v2-btn-primary" href="/m/challenges.php">Explore free challenges</a>
      </div>
    <?php endif; ?>
  </div></section>
</main>

<?php require __DIR__.'/inc/footer.php'; ?>
