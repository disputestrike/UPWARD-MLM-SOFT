<?php $ACTIVE='home'; $PTITLE='Whole-Body Wellness, Backed by Science'; require __DIR__.'/inc/header.php';
$best = products(" where product_id in (10,5,6,7) ");
?>
<?php
/* Hero — REAL product photography (UPWARD flagship lines): rotates Capsules + Gummies. */
$slides = [
  ['img'=>'/m/assets/thrive.jpg','eb'=>'Capsules &middot; Daily foundation','h'=>'Energy that <em>lasts</em> all day.','b'=>'THRIVE — adaptogenic daily support for steady energy, immunity and calm. Science-backed essentials, so you rise higher every day.','url'=>'/m/product.php?id=10','label'=>'Shop Thrive'],
  ['img'=>'/m/assets/acv.jpg','eb'=>'Gummies &middot; Digestion','h'=>'Digestion, made <em>easy</em>.','b'=>'Apple Cider Vinegar gummies — all the benefits, none of the bite. Clean, vegan and third-party tested. Feel the lift.','url'=>'/m/collection.php?line=gummies','label'=>'Shop the Gummies'],
];
?>
<section class="hero">
  <div class="wrap hero-slider">
    <?php foreach ($slides as $i=>$s): ?>
    <div class="hslide<?= $i===0?' on':'' ?>">
      <div class="hs-copy">
        <p class="eyebrow"><?= $s['eb'] ?></p>
        <h1><?= $s['h'] ?></h1>
        <p class="lead"><?= esc($s['b']) ?></p>
        <div class="cta2"><a href="<?= $s['url'] ?>" class="btn"><?= esc($s['label']) ?></a><a href="#concierge" class="btn btn-out">&#10038; Find my routine</a></div>
        <div class="rated"><span class="s">&#9733;&#9733;&#9733;&#9733;&#9733;</span> Loved by our members</div>
      </div>
      <div class="hero-art"><div class="hero-photo-frame"><img src="<?= $s['img'] ?>" alt="<?= esc($s['label']) ?>" loading="eager"></div></div>
    </div>
    <?php endforeach; ?>
    <div class="hdots"><?php foreach ($slides as $i=>$s): ?><button class="<?= $i===0?'on':'' ?>" data-i="<?= $i ?>" aria-label="Featured <?= $i+1 ?>"></button><?php endforeach; ?></div>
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
    <div style="margin-top:.9rem"><a class="btn btn-out" href="/m/quiz.php">Take the 60-second quiz</a></div>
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
    <div class="sec-head"><p class="eyebrow">The Upward family</p><h2 class="h2">Shop by line</h2><p class="d">One mission &mdash; feel the lift &mdash; across every way you take care of yourself.</p></div>
    <div class="line-grid">
      <a class="line-card" href="/m/collection.php?line=capsules" style="--lc:var(--forest)">
        <div class="lc-photo"><img src="/m/assets/thrive.jpg" alt="Upward capsules" loading="lazy"></div>
        <div class="lc-body"><span class="lc-kicker">Upward</span><h3>Capsules</h3><p>Adaptogenic daily essentials</p><span class="lc-go">Shop capsules &rarr;</span></div>
      </a>
      <a class="line-card" href="/m/collection.php?line=gummies" style="--lc:var(--clay)">
        <div class="lc-photo"><img src="/m/assets/acv.jpg" alt="Upward gummies" loading="lazy"></div>
        <div class="lc-body"><span class="lc-kicker">Upward</span><h3>Gummies</h3><p>Daily wellness, made delicious</p><span class="lc-go">Shop gummies &rarr;</span></div>
      </a>
      <a class="line-card soon clinical" href="/m/collection.php?line=skincare">
        <div class="lc-photo lc-clinical"><span class="lc-mark">SK&middot;N</span></div>
        <div class="lc-body"><span class="lc-kicker">New line</span><h3>Skincare</h3><p>Clinical, ingredient-first</p><span class="lc-go soon-tag">Coming soon &rarr;</span></div>
      </a>
      <a class="line-card soon shysh" href="/m/collection.php?line=shysh">
        <div class="lc-photo lc-shysh"><span class="lc-mark">SHYSH</span></div>
        <div class="lc-body"><span class="lc-kicker">Bodywear</span><h3>SHYSH</h3><p>Snatchware that makes them say it</p><span class="lc-go soon-tag">Coming soon &rarr;</span></div>
      </a>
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

<section class="revive-band reveal"><div class="wrap revive-in">
  <div class="revive-copy"><p class="eyebrow">Upward Revive</p><h2 class="h2">Every order lifts someone else.</h2><p>For every purchase, we fund a nutritious meal and plant a tree through our giving partners. Wellness that lifts you &mdash; and others.</p><a class="btn btn-wt" href="/m/revive.php">See our impact &rarr;</a></div>
  <div class="revive-stat"><b>1&nbsp;+&nbsp;1</b><span>a meal &amp; a tree<br>with every order</span></div>
</div></section>

<section class="reveal" style="padding:34px 0"><div class="wrap"><div class="disc">*These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</div></div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
