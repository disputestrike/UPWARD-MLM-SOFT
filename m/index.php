<?php $ACTIVE='home'; $PTITLE='Daily Wellness, Made Clear'; require __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/reviews.php';
$best = products(" where product_id in (10,5,6,7) ");
$homeReviews = function_exists('recent_reviews') ? recent_reviews(3) : [];
$routineHref = storefront_enabled() ? '/m/quiz.php' : '/m/story.php';
$routineLabel = storefront_enabled() ? 'Take the routine quiz' : 'Why Upward';
?>
<?php
/* Full brand hero: rotates the two established Upward product lines. */
$slides = [
  ['img'=>'/m/assets/thrive.jpg','eb'=>'Capsules &middot; Daily foundation','h'=>'A clearer way to <em>feel your best.</em>','b'=>'Straightforward daily wellness, clear product information, and routines designed to be easier to understand and easier to keep.','url'=>'/m/collection.php?line=capsules','label'=>'Explore Capsules'],
  ['img'=>'/m/assets/acv.jpg','eb'=>'Gummies &middot; Everyday ritual','h'=>'Wellness you will <em>look forward to.</em>','b'=>'Explore a more approachable format for building a consistent daily routine—without an overwhelming wall of choices.','url'=>'/m/collection.php?line=gummies','label'=>'Explore Gummies'],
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
        <div class="cta2"><a href="<?= $s['url'] ?>" class="btn"><?= esc($s['label']) ?></a><a href="<?= $routineHref ?>" class="btn btn-out"><?= $routineLabel ?></a></div>
        <div class="rated"><span class="s">&#10003;</span> Clear information &middot; Practical routines &middot; No surprise renewals</div>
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
  <span>DAILY WELLNESS, <b>MADE CLEAR</b></span><span>·</span><span>STRAIGHTFORWARD PRODUCT INFORMATION</span><span>·</span><span>CUSTOMER SUPPORT</span><span>·</span><span>ROUTINES BUILT FOR CONSISTENCY</span><span>·</span>
  <span>DAILY WELLNESS, <b>MADE CLEAR</b></span><span>·</span><span>STRAIGHTFORWARD PRODUCT INFORMATION</span><span>·</span><span>CUSTOMER SUPPORT</span><span>·</span><span>ROUTINES BUILT FOR CONSISTENCY</span><span>·</span>
</div></div>

<?php if (concierge_enabled()): ?>
<section class="cgband reveal" id="concierge">
  <div class="wrap">
    <p class="eyebrow">✦ Your AI Wellness Concierge</p>
    <h2 class="h2">Not sure where to start?</h2>
    <p style="max-width:40rem;margin:.7rem auto 0">Tell us what you're actually dealing with — we'll craft an honest routine from our real products in seconds. No pressure, no miracle claims.</p>
    <div class="chips" id="chips"><button data-goal="energy">Low energy</button><button data-goal="weight">Lose weight</button><button data-goal="gut">Gut &amp; bloating</button><button data-goal="sleep">Sleep &amp; stress</button><button data-goal="joints">Joints &amp; mobility</button><button data-goal="immunity">Immunity</button><button data-goal="focus">Focus</button><button data-goal="reset">Full reset</button></div>
    <form class="cg-form" id="cgForm"><input id="cgInput" placeholder="e.g. I'm exhausted every afternoon and bloated after meals…" autocomplete="off"><button class="btn" type="submit" style="white-space:nowrap">Build my routine →</button></form>
    <div style="margin-top:.9rem"><a class="btn btn-out" href="/m/quiz.php">Take the 60-second quiz</a></div>
    <div class="cg-trust">Honest by design · clear product information · practical guidance · we'll tell you if you don't need it</div>
    <div id="cgResult" class="cg-result" hidden></div>
  </div>
</section>
<?php endif; ?>

<section class="reveal">
  <div class="wrap">
    <div class="sec-head"><p class="eyebrow">Start with your format</p><h2 class="h2">Meet the collection</h2><p class="d">Browse the full Upward family and choose the format that fits your routine.</p></div>
    <?php if ($best): ?>
      <div class="row"><?php foreach ($best as $p) pcard($p); ?></div>
      <div style="text-align:center;margin-top:42px"><a href="/m/shop.php" class="btn btn-out">Shop all products</a></div>
    <?php else: ?>
      <div class="line-grid">
        <a class="line-card" href="/m/collection.php?line=capsules" style="--lc:var(--forest)">
          <div class="lc-photo"><img src="/m/assets/thrive.jpg" alt="Explore Upward capsules" loading="lazy"></div>
          <div class="lc-body"><span class="lc-kicker">Daily essentials</span><h3>Capsules</h3><p>A focused format for a consistent routine</p><span class="lc-go">Explore capsules &rarr;</span></div>
        </a>
        <a class="line-card" href="/m/collection.php?line=gummies" style="--lc:var(--clay)">
          <div class="lc-photo"><img src="/m/assets/acv.jpg" alt="Explore Upward gummies" loading="lazy"></div>
          <div class="lc-body"><span class="lc-kicker">Easy everyday format</span><h3>Gummies</h3><p>A simple, approachable daily ritual</p><span class="lc-go">Explore gummies &rarr;</span></div>
        </a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="reveal" style="background:var(--bone)">
  <div class="wrap">
    <div class="sec-head"><p class="eyebrow">The Upward family</p><h2 class="h2">Shop by line</h2><p class="d">One mission &mdash; feel the lift &mdash; across every way you take care of yourself.</p></div>
    <div class="line-grid">
      <a class="line-card" href="/m/collection.php?line=capsules" style="--lc:var(--forest)">
        <div class="lc-photo"><img src="/m/assets/thrive.jpg" alt="Upward capsules" loading="lazy"></div>
        <div class="lc-body"><span class="lc-kicker">Upward</span><h3>Capsules</h3><p>A focused everyday format</p><span class="lc-go">Explore capsules &rarr;</span></div>
      </a>
      <a class="line-card" href="/m/collection.php?line=gummies" style="--lc:var(--clay)">
        <div class="lc-photo"><img src="/m/assets/acv.jpg" alt="Upward gummies" loading="lazy"></div>
        <div class="lc-body"><span class="lc-kicker">Upward</span><h3>Gummies</h3><p>An approachable everyday format</p><span class="lc-go">Explore gummies &rarr;</span></div>
      </a>
      <a class="line-card soon clinical" href="/m/collection.php?line=skincare">
        <div class="lc-photo lc-clinical"><span class="lc-mark">SK&middot;N</span></div>
        <div class="lc-body"><span class="lc-kicker">Future line</span><h3>Skincare</h3><p>A considered Upward extension</p><span class="lc-go soon-tag">Explore the vision &rarr;</span></div>
      </a>
      <a class="line-card soon shysh" href="/m/collection.php?line=shysh">
        <div class="lc-photo lc-shysh"><span class="lc-mark">SHYSH</span></div>
        <div class="lc-body"><span class="lc-kicker">Future line</span><h3>SHYSH</h3><p>A bodywear extension</p><span class="lc-go soon-tag">Explore the vision &rarr;</span></div>
      </a>
    </div>
  </div>
</section>

<?php if (count($homeReviews) >= 3): ?>
<section class="stars-band reveal"><div class="wrap">
  <div class="stars-head">What members are saying</div>
  <div class="rev3">
    <?php foreach ($homeReviews as $rv): $st = max(1, min(5, (int)round($rv['rating']))); ?>
    <div class="rcard"><div class="s"><?= str_repeat('&#9733;', $st).str_repeat('&#9734;', 5-$st) ?></div><?php if (!empty($rv['pname'])): ?><div class="pn"><?= esc($rv['pname']) ?></div><?php endif; ?><?php if (!empty($rv['title'])): ?><h4>&ldquo;<?= esc($rv['title']) ?>&rdquo;</h4><?php endif; ?><p><?= esc(mb_strimwidth((string)$rv['body'], 0, 160, '…')) ?></p><div class="by"><b><?= esc($rv['name'] ?: 'Verified member') ?></b>Verified buyer</div></div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php else: ?>
<section class="stars-band reveal"><div class="wrap">
  <div class="stars-head">The Upward standard</div>
  <div class="rev3">
    <div class="rcard"><div class="s" style="font-size:1.6rem">&#10003;</div><h4>Clarity first</h4><p>We want product information, directions, and limitations to be understandable before you make a decision.</p><div class="by"><b>Plain language</b>Less guesswork</div></div>
    <div class="rcard"><div class="s" style="font-size:1.6rem">&#8635;</div><h4>Built for consistency</h4><p>The best routine is one you can understand, remember, and realistically keep.</p><div class="by"><b>Practical by design</b>Made for real life</div></div>
    <div class="rcard"><div class="s" style="font-size:1.6rem">&#9825;</div><h4>Support without pressure</h4><p>Get help navigating the collection without surprise subscriptions or artificial urgency.</p><div class="by"><b>You stay in control</b>Always</div></div>
  </div>
</div></section>
<?php endif; ?>

<section class="revive-band reveal"><div class="wrap revive-in">
  <div class="revive-copy"><p class="eyebrow">Why Upward</p><h2 class="h2">Wellness should move life forward.</h2><p>We are building a brand around clarity, consistency, and the belief that taking care of yourself should feel empowering—not overwhelming.</p><a class="btn btn-wt" href="/m/story.php">Read our story &rarr;</a></div>
  <div class="revive-stat"><b>FEEL<br>THE LIFT</b><span>clearer choices<br>stronger routines</span></div>
</div></section>

<section class="reveal" style="padding:34px 0"><div class="wrap"><div class="disc">*These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease.</div></div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
