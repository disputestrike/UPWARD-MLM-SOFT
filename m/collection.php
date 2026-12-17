<?php
require_once __DIR__.'/inc/auth.php';   // pulls lib.php (db/products/$LINES) + session
global $LINES;
$key = $_GET['line'] ?? '';
if (!isset($LINES[$key])) { header('Location: /m/shop.php'); exit; }
$L = $LINES[$key];
$ACTIVE = $key; $PTITLE = $L['brand'].' '.$L['name'];
$items = (!$L['soon'] && !empty($L['where'])) ? array_slice(products($L['where']." order by rand() "), 0, 8) : [];

$__core = [['Clinically studied ingredients','Every formula is built on ingredients tested in published human trials.'],['Built for your goal','A focused formula for each goal, from healthy circulation to cellular energy.<sup>&dagger;</sup>'],lab_tested_claim_ok() ? ['Third-party lab tested','Made in cGMP facilities and tested by independent labs.'] : ['The full label, up front','Every ingredient, dose and warning beside the price.']];   /* the lab line only with a published report (owner, 2026-12-08) */
$BEN = [
  'capsules' => $__core,
  'gummies'  => [['A new format','A chewable way to build a daily ritual, for anyone who prefers it to capsules.'],['The Upward standard','Every Upward formula starts from clinically studied ingredients.'],['Built for real life','A focused collection designed around simplicity and consistency.']],
  'skincare' => [['The next Upward line','The Upward standard, brought to everyday skincare.'],['Clear from the start','Every product launches with its full ingredient list and clear directions.'],['Worth the wait','Each product goes on sale once its formula and testing are complete.']],
  'shysh'    => [['The next Upward line','Bodywear from the wider Upward family.'],['Comfort first','Fit, material, sizing and care, all spelled out at launch.'],['Worth the wait','Each piece goes on sale once its design and testing are complete.']],
];
$bens = $BEN[$key] ?? $__core;
require_once __DIR__.'/inc/header.php';
?>
<section class="line-hero<?= $L['soon']?' is-soon':'' ?>" style="--la:<?= esc($L['accent']) ?>;--lad:<?= esc($L['accentd']) ?>;--lt:<?= esc($L['tint']) ?>">
  <div class="wrap line-hero-in">
    <div class="lh-copy">
      <p class="eyebrow"><?= esc($L['brand']) ?><?= $L['soon']?' &middot; New line':'' ?></p>
      <h1><?= esc($L['name']) ?></h1>
      <p class="lead"><?= $L['tag'] ?></p>
      <?php if ($L['soon']): ?>
        <a class="btn" href="/m/story.php">Learn about Upward</a>
        <p class="lh-fine">This line is not currently for sale.</p>
      <?php else: ?>
        <div class="cta2"><a class="btn" href="#shop-<?= esc($key) ?>">Explore <?= esc($L['name']) ?></a><a class="btn btn-out" href="/m/story.php">Why Upward</a></div>
        <ul class="lh-icons"><li>Clinically studied ingredients</li><?php if (lab_tested_claim_ok()): ?><li>Third-party lab tested</li><?php endif; ?><?php if (money_back_days() > 0): ?><li><?= (int)money_back_days() ?>-day money-back guarantee</li><?php endif; ?></ul>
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
  <div class="sec-head"><p class="eyebrow">The collection</p><h2 class="h2">Shop <?= esc($L['name']) ?></h2><p class="d">Not sure where to start? The <a href="/m/quiz.php">60-second quiz</a> names the bottle built for your goal.</p></div>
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
    <p class="eyebrow">Why Upward</p>
    <h2 class="h2">Wellness should move life forward.</h2>
    <p>Clinically studied ingredients, one focused formula per goal<?= money_back_days() > 0 ? ', and a money-back guarantee on every bottle' : '' ?>.</p>
    <a class="btn btn-wt" href="/m/story.php">Read our story &rarr;</a>
  </div>
  <div class="revive-stat"><b>FEEL<br>THE LIFT</b><span>clearer choices<br>stronger routines</span></div>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
