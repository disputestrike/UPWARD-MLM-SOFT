<?php $ACTIVE='home'; $PTITLE='Whole-Body Wellness, Backed by Science'; require __DIR__.'/inc/header.php';
$best = products(" where product_id in (10,5,6,7) ");
?>
<section class="hero" style="padding:0">
  <div class="left"><div class="flav"><div class="a">Thrive</div><div class="b">daily</div><div class="a" style="font-size:1.9rem">Multivitamin</div><div class="pack"><div class="pl">Upward<br>Thrive</div></div></div></div>
  <div class="right">
    <div class="sub">Clinically-Informed Nutrition</div>
    <h1>One routine.<br>Whole-body results.</h1>
    <p>Foundational vitamins, minerals, and adaptogens in one daily formula — engineered to fuel your energy, focus, and resilience.</p>
    <div class="cta2"><a href="/m/shop.php" class="btn btn-wt">Shop Now</a><a href="#concierge" class="btn btn-teal">✦ Find my routine</a></div>
  </div>
</section>

<section class="cgband" id="concierge">
  <div class="wrap">
    <p class="sub">✦ Your AI Wellness Concierge</p>
    <h2 class="h2">Not sure where to start?</h2>
    <p style="color:#c4d6f2;max-width:40rem;margin:.5rem auto 0">Tell us what you're actually dealing with — we'll build an honest routine from our real products in seconds. No pressure, no miracle claims.</p>
    <div class="chips" id="chips"><button data-goal="energy">Low energy</button><button data-goal="weight">Lose weight</button><button data-goal="gut">Gut &amp; bloating</button><button data-goal="sleep">Sleep &amp; stress</button><button data-goal="joints">Joints &amp; mobility</button><button data-goal="immunity">Immunity</button><button data-goal="focus">Focus</button><button data-goal="reset">Full reset</button></div>
    <form class="cg-form" id="cgForm"><input id="cgInput" placeholder="e.g. I'm exhausted every afternoon and bloated after meals…" autocomplete="off"><button class="btn btn-teal" type="submit" style="white-space:nowrap">Build my routine →</button></form>
    <div class="cg-trust">🔒 Honest by design · third-party tested · 30-day money-back · we'll tell you if you don't need it</div>
    <div id="cgResult" class="cg-result" hidden></div>
  </div>
</section>

<div class="trust" style="border-top:1px solid var(--line);border-bottom:1px solid var(--line)"><div class="wrap" style="display:grid;grid-template-columns:repeat(3,1fr);gap:24px;padding:28px 24px">
  <div><b style="font-weight:800;text-transform:uppercase;font-size:.85rem;display:block">Science-Backed</b><span style="color:var(--gray);font-size:.85rem">Research-driven, third-party-tested formulas.</span></div>
  <div><b style="font-weight:800;text-transform:uppercase;font-size:.85rem;display:block">Made in the USA</b><span style="color:var(--gray);font-size:.85rem">GMP-certified facilities. Clean ingredients.</span></div>
  <div><b style="font-weight:800;text-transform:uppercase;font-size:.85rem;display:block">30-Day Guarantee</b><span style="color:var(--gray);font-size:.85rem">Love it or your money back — no hassle.</span></div>
</div></div>

<section>
  <div class="wrap">
    <div class="sec-head"><p class="sub">Customer Favorites</p><h2 class="h2">Bestsellers</h2><p class="d">The essentials our members reorder every month.</p></div>
    <div class="row"><?php foreach($best as $p) pcard($p); ?></div>
    <div style="text-align:center;margin-top:32px"><a href="/m/shop.php" class="btn">Shop All Products</a></div>
  </div>
</section>

<section class="stars-band" style="padding-top:0;padding-bottom:0">
  <div class="wrap" style="padding:56px 0">
    <div class="sec-head"><p class="sub">Find Your Fit</p><h2 class="h2">Shop by Goal</h2></div>
    <div class="row">
      <a class="pcard" href="/m/shop.php?goal=weight" style="text-decoration:none"><div class="pic" style="background:linear-gradient(160deg,#e23b5a,#a51d3a)"></div><div class="pb"><h3 style="min-height:auto">Weight Loss</h3><div style="color:var(--gray);font-size:.85rem">Slim down, clean energy</div></div></a>
      <a class="pcard" href="/m/shop.php?goal=energy" style="text-decoration:none"><div class="pic" style="background:linear-gradient(160deg,#f5a623,#d97e00)"></div><div class="pb"><h3 style="min-height:auto">Energy &amp; Focus</h3><div style="color:var(--gray);font-size:.85rem">Fuel that keeps up</div></div></a>
      <a class="pcard" href="/m/shop.php?goal=gut" style="text-decoration:none"><div class="pic" style="background:linear-gradient(160deg,#0fb3b9,#0b6e72)"></div><div class="pb"><h3 style="min-height:auto">Gut Health</h3><div style="color:var(--gray);font-size:.85rem">Probiotics &amp; cleanse</div></div></a>
      <a class="pcard" href="/m/bundles.php" style="text-decoration:none"><div class="pic" style="background:linear-gradient(160deg,#16265c,#0fb3b9)"></div><div class="pb"><h3 style="min-height:auto">Bundles</h3><div style="color:var(--gray);font-size:.85rem">Save up to 28%</div></div></a>
    </div>
  </div>
</section>

<section class="stars-band"><div class="wrap">
  <div class="stars-head">★ So Many Stars ★</div>
  <div class="rev3">
    <div class="rcard"><div class="s">★★★★★</div><div class="pn">Upward Thrive</div><h4>Highly recommend!</h4><p>"Clean energy and no crash — the concierge nailed exactly what I needed. Member for life."</p><div class="by"><b>Paula D.</b>Verified Upward Member</div></div>
    <div class="rcard"><div class="s">★★★★★</div><div class="pn">PB-30 Probiotics</div><h4>Less bloat in a week</h4><p>"Honest recommendations, no upsell on stuff I didn't need. That's why I trust them."</p><div class="by"><b>V. Smith</b>Verified Upward Member</div></div>
    <div class="rcard"><div class="s">★★★★★</div><div class="pn">30-Day RESET</div><h4>Worth every penny</h4><p>"More energy, less bloat — and it told me to skip a product I was about to buy."</p><div class="by"><b>Cheryl O.</b>Verified Upward Member</div></div>
  </div>
</div></section>

<section style="padding:30px 0"><div class="wrap"><div class="disc">*These statements have not been evaluated by the Food and Drug Administration. These products are not intended to diagnose, treat, cure, or prevent any disease. Income from the Upward opportunity varies; most participants earn modest or no income. See our Income Disclosure.</div></div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
