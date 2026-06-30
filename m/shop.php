<?php
$ACTIVE='shop';
$goal = preg_replace('/[^a-z]/','', strtolower($_GET['goal'] ?? ''));
require __DIR__.'/inc/header.php';
$PTITLE = isset($GOAL_LABELS[$goal]) ? $GOAL_LABELS[$goal] : 'Shop All';
$all = products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by price desc ");
$items = $all;
if (isset($GOAL_KW[$goal])) {
  $kw = $GOAL_KW[$goal];
  $items = array_values(array_filter($all, function($p) use ($kw){
    $n = strtolower($p['product_name']);
    foreach ($kw as $k) if (strpos($n,$k) !== false) return true; return false;
  }));
}
?>
<div class="pagehead"><div class="wrap">
  <div class="crumb"><a href="/m/index.php">Home</a> / Shop<?= $goal && isset($GOAL_LABELS[$goal]) ? ' / '.esc($GOAL_LABELS[$goal]) : '' ?></div>
  <h1><?= esc($PTITLE) ?></h1>
  <div class="filters">
    <a href="/m/shop.php" class="<?= !$goal?'on':'' ?>">All</a>
    <?php foreach ($GOAL_LABELS as $g=>$lab){ echo '<a href="/m/shop.php?goal='.$g.'" class="'.($goal===$g?'on':'').'">'.esc($lab).'</a>'; } ?>
  </div>
</div></div>
<section><div class="wrap">
  <p style="color:var(--gray);margin-bottom:22px;font-size:.9rem"><?= count($items) ?> products</p>
  <div class="row">
    <?php if ($items){ foreach ($items as $p) pcard($p); } else { echo '<p>No products match that goal yet — <a href="/m/shop.php" style="color:var(--teal-d);font-weight:700">view all products</a>.</p>'; } ?>
  </div>
</div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
