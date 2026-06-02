<?php $ACTIVE='shop'; require __DIR__.'/inc/header.php';
$p = product((int)($_GET['id'] ?? 0));
if (!$p) { echo '<section><div class="wrap empty"><h3>Product not found</h3><p style="margin:.6rem 0 1rem">It may have been removed or renamed.</p><a class="btn" href="/m/shop.php">Back to Shop</a></div></section>'; require __DIR__.'/inc/footer.php'; exit; }
$img = pimg($p); $pts = (int)ppoints($p);
$related = products(" where product_id<>".(int)$p['product_id']." and price>0 and product_name<>'' and product_name<>'aa' order by rand() limit 4 ");
?>
<section><div class="wrap">
  <div style="font-size:.8rem;color:var(--gray);text-transform:uppercase;letter-spacing:.06em;margin-bottom:20px"><a href="/m/index.php">Home</a> / <a href="/m/shop.php">Shop</a> / <?= esc($p['product_name']) ?></div>
  <div class="pd">
    <div class="gal"><?= $img ? '<img src="'.$img.'" alt="'.esc($p['product_name']).'">' : pbottle($p['product_name'], ptint($p['product_id'])) ?></div>
    <div>
      <div class="clab">Upward · Premium Formula</div>
      <h1><?= esc($p['product_name']) ?></h1>
      <div class="rate">★★★★★ <span>4.8 (1,204 reviews)</span></div>
      <div class="price"><?= money($p['price']) ?></div>
      <div style="margin-top:.5rem;font-size:.85rem;color:var(--green);font-weight:700">↻ Subscribe &amp; save 20% — cancel anytime</div>
      <div class="desc"><?php $d = trim(strip_tags($p['description'] ?? '')); echo $d !== '' ? nl2br(esc($d)) : 'A premium, third-party-tested Upward formula — clean ingredients, made in the USA. Honest wellness you can actually feel.'; ?></div>
      <form action="/m/add.php" method="get" class="qty"><input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>"><label style="font-weight:700">Qty</label><input type="number" name="qty" value="1" min="1" max="20"><button class="btn btn-teal" type="submit">Add to Bag</button></form>
      <div class="trustrow"><span>✓ Third-party tested</span><span>✓ 30-day money-back</span><span>✓ Made in USA (GMP)</span></div>
      <p style="margin-top:1.2rem;font-size:.78rem;color:var(--gray)">*This statement has not been evaluated by the FDA. This product is not intended to diagnose, treat, cure, or prevent any disease.</p>
    </div>
  </div>
</div></section>
<?php if ($related) { ?>
<section class="stars-band" style="padding-top:0"><div class="wrap" style="padding:56px 0">
  <div class="sec-head"><p class="sub">You May Also Like</p><h2 class="h2">More from Upward</h2></div>
  <div class="row"><?php foreach ($related as $rp) pcard($rp); ?></div>
</div></section>
<?php } require __DIR__.'/inc/footer.php'; ?>
