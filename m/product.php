<?php $ACTIVE='shop'; require __DIR__.'/inc/header.php';
$p = product((int)($_GET['id'] ?? 0));
if (!$p) { echo '<section><div class="wrap empty"><h3>Product not found</h3><p style="margin:.6rem 0 1rem">It may have been removed or renamed.</p><a class="btn" href="/m/shop.php">Back to Shop</a></div></section>'; require __DIR__.'/inc/footer.php'; exit; }
$img = pphoto($p); $pts = (int)ppoints($p);
$related = products(" where product_id<>".(int)$p['product_id']." and price>0 and product_name<>'' and product_name<>'aa' order by rand() limit 4 ");
?>
<section><div class="wrap">
  <div style="font-size:.8rem;color:var(--gray);text-transform:uppercase;letter-spacing:.06em;margin-bottom:20px"><a href="/m/index.php">Home</a> / <a href="/m/shop.php">Shop</a> / <?= esc($p['product_name']) ?></div>
  <div class="pd">
    <div class="gal cover"><img src="<?= esc($img) ?>" alt="<?= esc($p['product_name']) ?>" loading="eager"></div>
    <div>
      <div class="clab">Upward · Premium Formula</div>
      <h1><?= esc($p['product_name']) ?></h1>
      <div class="rate">★★★★★ <span>4.8 (1,204 reviews)</span></div>
      <div class="price"><?= money($p['price']) ?></div>
      <div class="desc"><?php $d = trim(strip_tags($p['description'] ?? '')); echo $d !== '' ? nl2br(esc($d)) : 'A premium, third-party-tested Upward formula — clean ingredients, made in the USA. Honest wellness you can actually feel.'; ?></div>
      <form action="/m/add.php" method="get" class="buybox" id="buyForm">
        <input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>">
        <div class="popt">
          <label class="popt-row">
            <input type="radio" name="sub" value="0" checked>
            <span class="popt-main"><b>One-time purchase</b><span class="popt-note">Ships once</span></span>
            <span class="popt-price"><?= money($p['price']) ?></span>
          </label>
          <label class="popt-row popt-best">
            <input type="radio" name="sub" value="1">
            <span class="popt-main"><b>Subscribe &amp; Save <span class="badge20">20% OFF</span></b><span class="popt-note">Delivered every 30 days · skip or cancel anytime</span></span>
            <span class="popt-price"><span class="was"><?= money($p['price']) ?></span><?= money($p['price']*0.8) ?></span>
          </label>
        </div>
        <div class="qty"><label style="font-weight:700">Qty</label><input type="number" name="qty" value="1" min="1" max="20"><button class="btn btn-teal" type="submit" id="addBtn">Add to Bag</button></div>
      </form>
      <div class="trustrow"><span>✓ Third-party tested</span><span>✓ 30-day money-back</span><span>✓ Made in USA (GMP)</span></div>
      <p style="margin-top:1.2rem;font-size:.78rem;color:var(--gray)">*This statement has not been evaluated by the FDA. This product is not intended to diagnose, treat, cure, or prevent any disease.</p>
    </div>
  </div>
</div></section>

<section class="band reveal" style="--la:#c0392b;--lad:#9c2c20">
  <div class="wrap">
    <div class="band-head"><p class="eyebrow light">Why you&rsquo;ll love it</p><h2 class="h2 light">Honest wellness, made to feel.</h2></div>
    <div class="cols3">
      <div class="band-card"><h3>Real doses</h3><p>Clinically-informed amounts of ingredients that actually do something &mdash; no fairy dust, no filler.</p></div>
      <div class="band-card"><h3>Third-party tested</h3><p>Every batch verified for purity and potency, made in the USA in a GMP-certified facility.</p></div>
      <div class="band-card"><h3>Feel the lift</h3><p>Formulated to support your body, mind and momentum &mdash; so you can rise higher, every day.</p></div>
    </div>
  </div>
</section>

<section class="reveal"><div class="wrap">
  <div class="sec-head"><p class="eyebrow">Real reviews</p><h2 class="h2">Loved by members</h2></div>
  <div class="rev3">
    <div class="rcard"><div class="s">&#9733;&#9733;&#9733;&#9733;&#9733;</div><h4>"I feel the difference."</h4><p>Two weeks in and my afternoons aren&rsquo;t a struggle anymore. Clean energy, no crash.</p><div class="by"><b>Dana R.</b>Verified member</div></div>
    <div class="rcard"><div class="s">&#9733;&#9733;&#9733;&#9733;&#9733;</div><h4>"Finally, something honest."</h4><p>No wild claims &mdash; just a product that works and a brand that tells it straight.</p><div class="by"><b>Marcus T.</b>Verified member</div></div>
    <div class="rcard"><div class="s">&#9733;&#9733;&#9733;&#9733;&#9733;</div><h4>"Part of my routine now."</h4><p>Easy to take, and I love that every order gives back. Subscribed and not looking back.</p><div class="by"><b>Priya N.</b>Verified member</div></div>
  </div>
</div></section>

<?php if ($related) { ?>
<section class="stars-band" style="padding-top:0"><div class="wrap" style="padding:56px 0">
  <div class="sec-head"><p class="sub">You May Also Like</p><h2 class="h2">More from Upward</h2></div>
  <div class="row"><?php foreach ($related as $rp) pcard($rp); ?></div>
</div></section>
<?php } ?>
<div class="stickybar" id="stickyBar"><div class="wrap">
  <div class="sb-info"><b><?= esc($p['product_name']) ?></b><span id="sbPrice"><?= money($p['price']) ?></span></div>
  <button class="btn btn-teal" type="button" id="sbAdd">Add to Bag</button>
</div></div>
<script>
(function(){
  var f=document.getElementById('buyForm'); if(!f) return;
  var bar=document.getElementById('stickyBar'), sbP=document.getElementById('sbPrice'), sbA=document.getElementById('sbAdd');
  var pOne=<?= json_encode(money($p['price'])) ?>, pSub=<?= json_encode(money($p['price']*0.8)) ?>;
  function isSub(){var r=f.querySelector('input[name=sub]:checked');return r&&r.value==='1';}
  function sync(){ if(sbP) sbP.textContent=isSub()?pSub:pOne; }
  f.addEventListener('change',sync); sync();
  if(sbA) sbA.addEventListener('click',function(){ f.submit(); });
  if(bar && 'IntersectionObserver' in window){
    new IntersectionObserver(function(es){es.forEach(function(e){bar.classList.toggle('show',!e.isIntersecting);});},{threshold:0}).observe(f);
  }
})();
</script>
<?php require __DIR__.'/inc/footer.php'; ?>
