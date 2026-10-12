<?php
/* The ingredient guide: every ingredient in every Upward product, what it is and why it is there, with the
   Supplement Facts panel of each bottle. Read from the label transcriptions in database/seed. */
$ACTIVE = 'ingredients';
$PTITLE = 'Ingredients';
$PDESC = 'Every ingredient in every Upward product: what it is, how much is in a serving, and why it is in the bottle.';
require_once __DIR__.'/inc/header.php';
$buzz = buzz_ingredients();
$live = [];
foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $row) { $sku = facts_sku($row); if ($sku !== '') $live[$sku] = $row; }
$order = [];
foreach (product_lineup() as $entry) if (supplement_facts($entry['sku'])) $order[] = $entry['sku'];
foreach (array_keys(facts_all()) as $sku) if (!in_array($sku, $order, true)) $order[] = $sku;
?>
<div class="pagehead<?= people_photo('ingredients') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Ingredients</div><h1>Every ingredient, on the record</h1>
  <p class="pagehead-lead">What is in each Upward bottle, how much, and why it is there. The panels below are the Supplement Facts printed on the labels, word for word.</p></div>
  <?= people_photo_html('ingredients', 'A woman reading the label on a supplement bottle at her kitchen table') ?></div></div>

<section><div class="wrap">
  <?php if ($buzz): ?>
  <div class="mk-sec-head"><h2 id="buzz-h">Ingredients people are asking about</h2></div>
  <div class="buzz-grid" aria-labelledby="buzz-h">
    <?php foreach ($buzz as $b): ?>
    <div class="buzz-card">
      <h3><?= esc($b['name']) ?></h3>
      <p><?= esc($b['what']) ?></p>
      <p class="buzz-why"><?= esc($b['why']) ?></p>
      <p class="buzz-in">In <?php $__links = []; foreach ($b['in'] as $in) { $__p = $live[$in['sku']] ?? null; $__links[] = $__p ? '<a href="/m/product.php?id='.(int)$__p['product_id'].'#facts">'.esc($in['name']).'</a>' : '<a href="#'.esc(strtolower($in['name'])).'">'.esc($in['name']).'</a>'; } echo implode(', ', $__links); ?></p>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="mk-sec-head" style="margin-top:40px"><h2 id="byprod-h">Bottle by bottle</h2></div>
  <div class="ig-products" aria-labelledby="byprod-h">
  <?php foreach ($order as $sku): $f = supplement_facts($sku); $p = $live[$sku] ?? null; ?>
    <article class="ig-product" id="<?= esc(strtolower($f['name'])) ?>">
      <div class="ig-product-head">
        <div><h3><?= esc($f['name']) ?></h3><p class="ig-line"><?= esc($f['line']) ?> &middot; <?= esc($f['count']) ?>, <?= (int)$f['servings'] ?> servings</p><?= claims_html($f) ?></div>
        <?php if ($p): ?><a class="btn" href="/m/product.php?id=<?= (int)$p['product_id'] ?>">See <?= esc($f['name']) ?></a><?php endif; ?>
      </div>
      <?= highlights_html($sku, 3) ?>
      <details class="ig-more"><summary>Supplement Facts and every ingredient</summary>
        <div class="pd-facts-grid"><div><?= facts_panel_html($f) ?></div><div><?= ingredient_guide_html($sku) ?></div></div>
      </details>
    </article>
  <?php endforeach; ?>
  </div>
  <p class="pd-fda">†These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease. Ask your doctor before starting any supplement if you take medication, are pregnant or nursing, or have a medical condition.</p>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
