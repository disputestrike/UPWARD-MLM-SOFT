<?php
require __DIR__.'/inc/auth.php';   // pulls lib.php (db/products/$LINES) + session
global $LINES;
$key = $_GET['line'] ?? '';
if (!isset($LINES[$key])) { header('Location: /m/shop.php'); exit; }
$L = $LINES[$key];
$ACTIVE = $key; $PTITLE = $L['brand'].' '.$L['name'];
$items = (!$L['soon'] && !empty($L['where'])) ? products($L['where']." order by rand() limit 8") : [];

$BEN = [
  'capsules' => [['Adaptogenic core','Ashwagandha, rhodiola, ginseng &amp; eleuthero — the herbs that help your body handle stress and find steady energy.'],['Real, honest doses','No fairy dust. Clinically-informed amounts, third-party tested, made in the USA.'],['Easy to live with','Two small capsules a day. Easy to take, easy to keep — so the results actually compound.']],
  'gummies'  => [['All the benefit, none of the bite','Apple Cider Vinegar without the harsh taste — a daily ritual you&rsquo;ll actually look forward to.'],['Clean &amp; vegan','Non-GMO, gelatin-free, gluten-free. Organic where it counts, third-party lab tested.'],['Digestion &amp; vitality','Crafted to support digestion, metabolism and everyday energy — the gentle way.']],
  'skincare' => [['Ingredient-first','Clinical actives at concentrations that matter — named on the front, nothing to hide.'],['Kind to skin','Fragrance-free, barrier-respecting formulas designed for daily use on every skin type.'],['Backed by science','Formulated with dermatology in mind and tested for real, visible results.']],
  'shysh'    => [['Sculpt &amp; smooth','Second-skin bodywear engineered to shape, support and disappear under anything.'],['All-day comfort','Breathable, seamless and soft enough to forget you&rsquo;re wearing it.'],['Confidence, on','The kind of fit that changes how you carry yourself — bodywear that makes them say it.']],
];
$bens = $BEN[$key] ?? [['Real ingredients','Honest formulas, third-party tested.'],['Made with care','Premium quality, made in the USA.'],['Feel the lift','Wellness you can actually feel.']];
require __DIR__.'/inc/header.php';
?>
<section class="line-hero<?= $L['soon']?' is-soon':'' ?>" style="--la:<?= esc($L['accent']) ?>;--lad:<?= esc($L['accentd']) ?>;--lt:<?= esc($L['tint']) ?>">
  <div class="wrap line-hero-in">
    <div class="lh-copy">
      <p class="eyebrow"><?= esc($L['brand']) ?><?= $L['soon']?' &middot; New line':'' ?></p>
      <h1><?= esc($L['name']) ?></h1>
      <p class="lead"><?= $L['tag'] ?></p>
      <?php if ($L['soon']): ?>
        <form class="lh-capture" method="post" action="/m/free.php">
          <input type="hidden" name="source" value="line-<?= esc($key) ?>">
          <input name="email" type="email" placeholder="Email me when it launches" required>
          <button class="btn" type="submit">Notify me</button>
        </form>
        <p class="lh-fine">Be first in line. No spam — just the drop.</p>
      <?php else: ?>
        <div class="cta2"><a class="btn" href="#shop-<?= esc($key) ?>">Shop <?= esc($L['name']) ?></a><a class="btn btn-out" href="/m/quiz.php">Take the routine quiz</a></div>
        <ul class="lh-icons"><li>Third-party tested</li><li>Made in the USA</li><li>Clean ingredients</li></ul>
      <?php endif; ?>
    </div>
    <div class="lh-art">
      <?php if ($L['img']): ?>
        <div class="lh-frame"><img src="<?= esc($L['img']) ?>" alt="<?= esc($L['brand'].' '.$L['name']) ?>"></div>
      <?php else: ?>
        <div class="lh-soon-badge"><span><?= esc($L['name']) ?></span><small>Coming soon</small></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if (!$L['soon'] && $items): ?>
<section id="shop-<?= esc($key) ?>"><div class="wrap">
  <div class="sec-head"><p class="eyebrow">The collection</p><h2 class="h2">Shop <?= esc($L['name']) ?></h2><p class="d">Use the routine quiz if you are not sure where to start, then review the label and ask a health professional when appropriate.</p></div>
  <div class="row"><?php foreach ($items as $p) pcard($p); ?></div>
  <div style="text-align:center;margin-top:36px"><a class="btn btn-out" href="/m/shop.php">Shop all products &rarr;</a></div>
</div></section>
<?php elseif (!$L['soon']): ?>
<section id="shop-<?= esc($key) ?>"><div class="wrap" style="text-align:center;padding:34px 0">
  <div class="sec-head"><p class="eyebrow">The collection</p><h2 class="h2">New <?= esc($L['name']) ?> drops landing soon</h2><p class="d">We&rsquo;re curating this line. Meanwhile, explore everything Upward has to offer.</p></div>
  <a class="btn" href="/m/shop.php">Shop all products &rarr;</a>
</div></section>
<?php endif; ?>

<section class="band reveal" style="--la:<?= esc($L['accent']) ?>;--lad:<?= esc($L['accentd']) ?>">
  <div class="wrap">
    <div class="band-head"><p class="eyebrow light">Why <?= esc($L['name']) ?></p><h2 class="h2 light">Built to feel the lift.</h2></div>
    <div class="cols3">
      <?php foreach ($bens as $b): ?>
      <div class="band-card"><h3><?= $b[0] ?></h3><p><?= $b[1] ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="revive-band reveal"><div class="wrap revive-in">
  <div class="revive-copy">
    <p class="eyebrow">Upward Revive</p>
    <h2 class="h2">Every order lifts someone else.</h2>
    <p>For every purchase, we fund a nutritious meal and plant a tree through our giving partners. Feel the lift — and pass it on.</p>
    <a class="btn btn-wt" href="/m/revive.php">See our impact &rarr;</a>
  </div>
  <div class="revive-stat"><b>1</b><span>meal + 1 tree<br>with every order</span></div>
</div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
