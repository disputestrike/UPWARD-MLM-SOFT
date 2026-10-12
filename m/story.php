<?php
/* Our Story. When a page with the slug "our-story" is published in admin (Content > Pages &
   policies), its title and text replace the built-in story below. */
require_once __DIR__.'/inc/content.php';
$ACTIVE='story';
$story = content_page('our-story');
$PTITLE = $story ? $story['title'] : 'Our Story';
require_once __DIR__.'/inc/header.php';
if ($story): ?>
<div class="pagehead<?= people_photo('story-hero') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Our Story</div><h1><?= esc($story['title']) ?></h1></div><?= people_photo_html('story-hero', 'Two friends talking over coffee at a kitchen table') ?></div></div>
<section><div class="wrap" style="max-width:820px">
  <div class="legal-body"><?= $story['body_html'] /* sanitised on save */ ?></div>
  <div style="margin-top:36px"><a class="btn" href="/m/shop.php">Explore the collection</a> &nbsp; <a class="btn btn-out" href="/m/index.php">Back to home</a></div>
</div></section>
<?= content_body_css() ?>
<?php else:
  $__n = brand_numbers(); $__since = $__n['since'] ?: 2023; $__orders = $__n['orders']; $__partners = $__n['partners'];
  $__founder = content_page('founder-note');
?>
<div class="pagehead<?= people_photo('story-hero') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Our Story</div><h1>One bottle for the thing you are actually worried about.</h1>
  <p class="pagehead-lead">Upward is an American wellness company in Irving, Texas. We make nine focused supplements, print the whole label beside the price, and pay the people who share them.</p></div><?= people_photo_html('story-hero', 'Two friends talking over coffee at a kitchen table') ?></div></div>

<section><div class="wrap story-wrap">
  <p class="eyebrow">Why we exist</p>
  <h2 class="h2">The supplement aisle sells you a cabinet. You wanted one bottle.</h2>
  <p class="lead">Most people who buy a supplement are not chasing longevity. They have a number their doctor watches, a night they keep getting up, an afternoon slump, a father who had heart trouble. They want to know what to take, how much is in it, and that it will not be a waste of money. That is the whole company.</p>
  <p class="lead">So each Upward formula has one job: blood pressure, blood sugar, the heart, cells, urinary comfort, men&rsquo;s vitality, a short cleanse, daily nutrition or energy. Each is built around a few ingredients at the doses the research used, not a 90-ingredient list with a pinch of everything. And every label is on the site in full, before you pay.</p>
</div></section>

<section class="story-band"><div class="wrap">
  <div class="story-cols">
    <div class="story-col"><h3>The label is the proof</h3><p>Every ingredient, its amount per serving, the directions and the warnings are on each product page, the way they are printed on the bottle. Batch lab reports are published on the <a href="/m/quality.php">Quality page</a> as they come in. We do not use words like &ldquo;clinically proven&rdquo; unless we can show you the study.</p></div>
    <div class="story-col"><h3>One bottle, one job</h3><p>Nattokinase and aged garlic for the heart. Dihydroberberine and gymnema for blood sugar. Glutathione, NAC and NMN for cells. Tongkat ali and ashwagandha for men. You can read what each one is and why it is there in the <a href="/m/ingredients.php">ingredient guide</a>.</p></div>
    <div class="story-col"><h3>People, not ads</h3><p>We do not pay celebrities. The people who recommend Upward are <?= $__partners > 0 ? number_format($__partners) : 'the' ?> Brand Partners who take the products themselves, and they earn when they share them. Since <?= (int)$__since ?>, <?= $__orders > 0 ? number_format($__orders).' orders have' : 'our orders have' ?> gone to their customers, friends and families.</p></div>
  </div>
</div></section>

<?php if ($__founder): ?>
<section><div class="wrap story-wrap">
  <p class="eyebrow">A note from the founder</p>
  <h2 class="h2"><?= esc($__founder['title']) ?></h2>
  <div class="legal-body story-note"><?= $__founder['body_html'] /* sanitised on save */ ?></div>
</div></section>
<?php endif; ?>

<section class="stars-band"><div class="wrap" style="text-align:center">
  <p class="sub">The promise</p><h2 class="h2">Feel the lift, or get your money back.</h2>
  <p class="lead" style="margin:10px auto 0;max-width:38rem"><?= money_back_days() > 0 ? 'Take any product for up to '.(int)money_back_days().' days. If it is not right for you, tell us and we refund the product.' : 'If a product is not right for you, tell us.' ?> No subscription is required to buy, and the ones you choose can be paused or cancelled from your account.</p>
  <div style="margin-top:32px"><a class="btn" href="/m/shop.php">Shop the line</a> &nbsp; <a class="btn btn-out" href="/m/brand-partners.php">Become a Brand Partner</a></div>
</div></section>
<?php endif; ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
