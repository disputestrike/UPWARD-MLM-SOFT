<?php
require_once __DIR__.'/inc/lib.php';
if (!impact_program_enabled()) {
  http_response_code(404);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Impact program information is not currently published.';
  exit;
}
$ACTIVE = 'revive'; $PTITLE = 'Upward Revive — Every Order Gives Back';
require_once __DIR__.'/inc/header.php';
?>
<section class="revive-hero">
  <div class="wrap revive-hero-in">
    <p class="eyebrow light">Upward Revive</p>
    <h1>We don&rsquo;t just lift you.<br><em>We lift each other.</em></h1>
    <p class="lead">Wellness shouldn&rsquo;t be a luxury. For every order you place, Upward funds a nutritious meal and plants a tree &mdash; turning your daily ritual into a quiet act of good. That&rsquo;s the lift, passed on.</p>
    <a class="btn btn-wt" href="/m/collection.php?line=capsules">Shop with purpose &rarr;</a>
  </div>
</section>

<section><div class="wrap">
  <div class="impact3">
    <div class="impact"><b>1 meal</b><span>funded with every order, through our nutrition partners</span></div>
    <div class="impact"><b>1 tree</b><span>planted for each purchase to restore land &amp; livelihoods</span></div>
    <div class="impact"><b>100%</b><span>of Revive pledges tracked and reported back to you</span></div>
  </div>
</div></section>

<section class="band" style="--la:#c0392b;--lad:#9c2c20">
  <div class="wrap">
    <div class="band-head"><p class="eyebrow light">How it works</p><h2 class="h2 light">Three steps. Real impact.</h2></div>
    <div class="steps revive-steps">
      <div class="step"><div class="n">1</div><h3>You feel the lift</h3><p>You take care of yourself with an Upward ritual &mdash; capsules, gummies, and more to come.</p></div>
      <div class="step"><div class="n">2</div><h3>We give the lift</h3><p>Every order funds a meal and plants a tree through vetted giving partners &mdash; automatically, at no extra cost to you.</p></div>
      <div class="step"><div class="n">3</div><h3>You see the lift</h3><p>We report our collective impact back to the community, so you can see exactly what your purchases built.</p></div>
    </div>
  </div>
</section>

<section><div class="wrap">
  <div class="sec-head"><p class="eyebrow">Our partners</p><h2 class="h2">Good company.</h2><p class="d">We&rsquo;re building Revive alongside organizations that have spent decades doing this well.</p></div>
  <div class="partners3">
    <div class="partner"><div class="pmark">&#127807;</div><h3>Nutrition relief</h3><p>Funding vitamins and meals for mothers and children who need them most.</p></div>
    <div class="partner"><div class="pmark">&#127794;</div><h3>Reforestation</h3><p>Planting trees that restore ecosystems and create jobs in vulnerable regions.</p></div>
    <div class="partner"><div class="pmark">&#9728;</div><h3>Community lift</h3><p>Backing local wellness and food-access programs in the communities we serve.</p></div>
  </div>
  <p class="disc" style="margin-top:34px">Partner programs are being finalized. Impact figures represent Upward Revive&rsquo;s giving commitments and will be reported transparently as the program scales.</p>
</div></section>

<section class="revive-cta"><div class="wrap">
  <h2>Feel the lift. Pass it on.</h2>
  <p>Every bottle is a small act of good. Start your ritual today.</p>
  <a class="btn btn-wt" href="/m/collection.php?line=capsules">Shop Upward</a>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
