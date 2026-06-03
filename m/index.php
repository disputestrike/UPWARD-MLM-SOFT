<?php $ACTIVE='home'; $PTITLE='Whole-Body Wellness, Backed by Science'; require __DIR__.'/inc/header.php';
$best = products(" where product_id in (10,5,6,7) ");
?>
<?php
/* Adaptive hero: rotates through real featured products, each with its own bottle, benefit copy, price + link. */
$heroCopy = [
  10 => ['eb'=>'Your daily foundation',   'h'=>'Energy that <em>lasts</em> all day.',    'b'=>'Fill the small gaps that quietly drain you — and show up with more for the people and the work you love.',       'tint'=>'tint1'],
  5  => ['eb'=>'Weight &amp; metabolism', 'h'=>'Feel <em>lighter</em> — like you again.','b'=>'Gentle, steady metabolism support. No jitters, no crash, no crash diets — just feeling good in your own skin.',    'tint'=>'tint5'],
  6  => ['eb'=>'Gut &amp; digestion',     'h'=>'A calmer gut, a <em>clearer</em> you.',  'b'=>'Ease the bloat that hijacks your day, so you can stop thinking about your stomach and start enjoying your meals.', 'tint'=>'tint2'],
  7  => ['eb'=>'Energy &amp; focus',      'h'=>'Beat the <em>2 p.m.</em> wall.',         'b'=>'Clean, steady fuel for hours of focus — the afternoon slump doesn\'t get to win today.',                         'tint'=>'tint3'],
];
$slides = [];
foreach ([10,5,6,7] as $hid) {
  $hp = product($hid);
  if ($hp) { $c = $heroCopy[$hid] ?? ['eb'=>'Premium formula','h'=>esc($hp['product_name']),'b'=>'Clean, third-party-tested wellness you can actually feel.','tint'=>ptint($hid)]; $slides[] = ['p'=>$hp,'c'=>$c]; }
}
if (!$slides) { $slides[] = ['p'=>['product_id'=>0,'product_name'=>'Thrive Advance','price'=>0], 'c'=>$heroCopy[10]]; }
?>
<section class="hero">
  <span class="blob a"></span><span class="blob b"></span>
  <div class="wrap hero-slider">
    <?php foreach ($slides as $i=>$s): $p=$s['p']; $c=$s['c']; $pid=(int)$p['product_id']; ?>
    <div class="hslide<?= $i===0?' on':'' ?>">
      <div class="hs-copy">
        <p class="eyebrow"><?= $c['eb'] ?></p>
        <h1><?= $c['h'] ?></h1>
        <p class="lead"><?= esc($c['b']) ?></p>
        <div class="cta2"><a href="<?= $pid ? ('/m/product.php?id='.$pid) : '/m/shop.php' ?>" class="btn">Shop <?= esc($p['product_name']) ?></a><a href="#concierge" class="btn btn-out">✦ Find my routine</a></div>
        <div class="rated"><span class="s">★★★★★</span> 4.8 from 12,400+ members</div>
      </div>
      <div class="hero-art">
        <div class="ring"></div>
        <?php $hImg = pimg($p); echo $hImg ? '<img class="hero-photo" src="'.esc($hImg).'" alt="'.esc($p['product_name']).'" loading="eager">' : pbottle($p['product_name'], $c['tint']); ?>
        <div class="chip c1"><span class="d">★</span> <?= $p['price']>0 ? money($p['price']).' · ' : '' ?>Bestseller</div>
        <div class="chip c2">No jitters &middot; no junk</div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (count($slides) > 1): ?>
    <div class="hdots"><?php foreach ($slides as $i=>$s): ?><button class="<?= $i===0?'on':'' ?>" data-i="<?= $i ?>" aria-label="Featured product <?= $i+1 ?>"></button><?php endforeach; ?></div>
    <?php endif; ?>
  </div>
</section>
<?php if (count($slides) > 1): ?>
<script>
(function(){
  var slides=[].slice.call(document.querySelectorAll('.hero .hslide'));
  var dots=[].slice.call(document.querySelectorAll('.hero .hdots button'));
  if(slides.length<2) return;
  var i=0,t=null;
  function go(n){ slides[i].classList.remove('on'); if(dots[i])dots[i].classList.remove('on'); i=(n+slides.length)%slides.length; slides[i].classList.add('on'); if(dots[i])dots[i].classList.add('on'); }
  function start(){ stop(); t=setInterval(function(){ go(i+1); },7800); }
  function stop(){ if(t){ clearInterval(t); t=null; } }
  dots.forEach(function(d){ d.addEventListener('click',function(){ go(+d.getAttribute('data-i')); start(); }); });
  var hero=document.querySelector('.hero'); if(hero){ hero.addEventListener('mouseenter',stop); hero.addEventListener('mouseleave',start); }
  start();
})();
</script>
<?php endif; ?>

<div class="marq"><div class="track">
  <span>FREE SHIPPING OVER <b>$99</b></span><span>·</span><span>THIRD-PARTY TESTED</span><span>·</span><span>MADE IN THE USA</span><span>·</span><span>30-DAY MONEY-BACK</span><span>·</span><span>SUBSCRIBE &amp; SAVE <b>20%</b></span><span>·</span>
  <span>FREE SHIPPING OVER <b>$99</b></span><span>·</span><span>THIRD-PARTY TESTED</span><span>·</span><span>MADE IN THE USA</span><span>·</span><span>30-DAY MONEY-BACK</span><span>·</span><span>SUBSCRIBE &amp; SAVE <b>20%</b></span><span>·</span>
</div></div>

<section class="cgband reveal" id="concierge">
  <div class="wrap">
    <p class="eyebrow">✦ Your AI Wellness Concierge</p>
    <h2 class="h2">Not sure where to start?</h2>
    <p style="max-width:40rem;margin:.7rem auto 0">Tell us what you're actually dealing with — we'll craft an honest routine from our real products in seconds. No pressure, no miracle claims.</p>
    <div class="chips" id="chips"><button data-goal="energy">Low energy</button><button data-goal="weight">Lose weight</button><button data-goal="gut">Gut &amp; bloating</button><button data-goal="sleep">Sleep &amp; stress</button><button data-goal="joints">Joints &amp; mobility</button><button data-goal="immunity">Immunity</button><button data-goal="focus">Focus</button><button data-goal="reset">Full reset</button></div>
    <form class="cg-form" id="cgForm"><input id="cgInput" placeholder="e.g. I'm exhausted every afternoon and bloated after meals…" autocomplete="off"><button class="btn" type="submit" style="white-space:nowrap">Build my routine →</button></form>
    <div class="cg-trust">Honest by design · third-party tested · 30-day money-back · we'll tell you if you don't need it</div>
    <div id="cgResult" class="cg-result" hidden></div>
  </div>
</section>

<section class="reveal">
  <div class="wrap">
    <div class="sec-head"><p class="eyebrow">Customer favorites</p><h2 class="h2">Bestsellers</h2><p class="d">The daily essentials our members reorder, month after month.</p></div>
    <div class="row"><?php foreach ($best as $p) pcard($p); ?></div>
    <div style="text-align:center;margin-top:42px"><a href="/m/shop.php" class="btn btn-out">Shop all products</a></div>
  </div>
</section>

<section class="reveal" style="background:var(--bone)">
  <div class="wrap">
    <div class="sec-head"><p class="eyebrow">Find your fit</p><h2 class="h2">Shop by goal</h2></div>
    <div class="row">
      <a class="pcard" href="/m/shop.php?goal=weight"><div class="pic"><?= pbottle('Weight Loss','tint5') ?></div><div class="pb"><h3 style="min-height:auto">Weight Loss</h3><div style="color:var(--muted);font-size:.88rem">Slim down, clean energy</div></div></a>
      <a class="pcard" href="/m/shop.php?goal=energy"><div class="pic"><?= pbottle('Energy & Focus','tint2') ?></div><div class="pb"><h3 style="min-height:auto">Energy &amp; Focus</h3><div style="color:var(--muted);font-size:.88rem">Fuel that keeps up</div></div></a>
      <a class="pcard" href="/m/shop.php?goal=gut"><div class="pic"><?= pbottle('Gut Health','tint1') ?></div><div class="pb"><h3 style="min-height:auto">Gut Health</h3><div style="color:var(--muted);font-size:.88rem">Probiotics &amp; cleanse</div></div></a>
      <a class="pcard" href="/m/bundles.php"><div class="pic"><?= pbottle('Bundles','tint3') ?></div><div class="pb"><h3 style="min-height:auto">Bundles</h3><div style="color:var(--muted);font-size:.88rem">Curated, save up to 28%</div></div></a>
    </div>
  </div>
</section>

<section class="stars-band reveal"><div class="wrap">
  <div class="stars-head">Loved by thousands</div>
  <div class="rev3">
    <div class="rcard"><div class="s">★★★★★</div><div class="pn">Upward Thrive</div><h4>"Clean energy, no crash."</h4><p>The concierge nailed exactly what I needed — it felt like it actually listened. Member for life.</p><div class="by"><b>Paula D.</b>Verified member</div></div>
    <div class="rcard"><div class="s">★★★★★</div><div class="pn">PB-30 Probiotics</div><h4>"Less bloat in a week."</h4><p>Honest recommendations, no upsell on stuff I didn't need. That's why I keep coming back.</p><div class="by"><b>V. Smith</b>Verified member</div></div>
    <div class="rcard"><div class="s">★★★★★</div><div class="pn">30-Day RESET</div><h4>"Worth every penny."</h4><p>More energy, less bloat — and it even told me to skip a product I was about to buy.</p><div class="by"><b>Cheryl O.</b>Verified member</div></div>
  </div>
</div></section>

<section class="reveal" style="padding:34px 0"><div class="wrap"><div class="disc">*These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</div></div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
