<?php $ACTIVE='bundles'; $PTITLE='Bundles & Resets'; require __DIR__.'/inc/header.php';
$all = products(" where product_name<>'' and status<>'0' and price>0 order by price desc ");
$kw = ['bundle','reset','master','recharge','pack','hydrate','starter','club'];
$items = array_values(array_filter($all, function($p) use ($kw){ $n=strtolower($p['product_name']); foreach($kw as $k) if(strpos($n,$k)!==false) return true; return false; }));
?>
<div class="pagehead"><div class="wrap">
  <div class="crumb"><a href="/m/index.php">Home</a> / Bundles</div>
  <h1>Bundles &amp; Resets</h1>
  <p style="color:var(--gray);margin-top:.5rem">Curated systems for every goal — save up to 28% vs. buying separately.</p>
</div></div>
<section><div class="wrap"><div class="row"><?php if ($items) { foreach ($items as $p) pcard($p); } else { echo '<p>No bundles found right now — <a href="/m/shop.php" style="color:var(--teal-d);font-weight:700">view all products</a>.</p>'; } ?></div></div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
