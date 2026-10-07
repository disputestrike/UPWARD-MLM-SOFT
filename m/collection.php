<?php
require_once __DIR__.'/inc/auth.php';   // pulls lib.php (db/products/$LINES) + session
global $LINES;
$key = $_GET['line'] ?? '';
if (!isset($LINES[$key])) { header('Location: /m/shop.php'); exit; }
$L = $LINES[$key];
$ACTIVE = $key; $PTITLE = $L['brand'].' '.$L['name'];
$items = (!$L['soon'] && !empty($L['where'])) ? products($L['where']." order by rand() limit 8") : [];

$BEN = [
  'capsules' => [['Straightforward format','A familiar format for people who prefer a simple, repeatable daily step.'],['Clear presentation','Review the product label, directions, and limitations before you decide.'],['Easy to organize','A focused collection designed to make comparison less overwhelming.']],
  'gummies'  => [['Approachable format','A different way to build a daily ritual when capsules are not your preference.'],['Clear presentation','Review the product label, directions, and limitations before you decide.'],['Built for real life','A focused collection designed around simplicity and consistency.']],
  'skincare' => [['A considered extension','We are exploring how Upward clarity can translate to everyday skincare.'],['Customer in control','Any future offer must make its use, limitations, and terms easy to understand.'],['No launch shortcuts','Products become saleable only after their quality and content evidence is approved.']],
  'shysh'    => [['A considered extension','We are exploring a future bodywear line within the broader Upward family.'],['Comfort matters','Fit, material, sizing, and care information must be clear before launch.'],['No launch shortcuts','Products become saleable only after their quality and content evidence is approved.']],
];
$bens = $BEN[$key] ?? [['Clear choices','Straightforward information.'],['Made for routines','A practical everyday experience.'],['Feel the lift','Less overwhelm, more momentum.']];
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
        <ul class="lh-icons"><li>Clear information</li><li>Practical formats</li><li>No surprise renewal</li></ul>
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
    <p class="eyebrow">Why Upward</p>
    <h2 class="h2">Wellness should move life forward.</h2>
    <p>We are building around clarity, consistency, and support without pressure.</p>
    <a class="btn btn-wt" href="/m/story.php">Read our story &rarr;</a>
  </div>
  <div class="revive-stat"><b>FEEL<br>THE LIFT</b><span>clearer choices<br>stronger routines</span></div>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
