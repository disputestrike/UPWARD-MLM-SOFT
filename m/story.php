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
<?php else: ?>
<div class="pagehead<?= people_photo('story-hero') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Our Story</div><h1>Whole-person wellness, made clearer</h1></div><?= people_photo_html('story-hero', 'Two friends talking over coffee at a kitchen table') ?></div></div>
<section><div class="wrap" style="text-align:center">
  <p class="sub">Why Upward</p>
  <h2 class="h2">Less overwhelm. More momentum.</h2>
  <p class="lead" style="margin-top:1rem">The wellness aisle can feel like a wall of competing promises. Upward exists to make the experience easier to navigate: clearer information, more practical routines, and support that keeps the customer in control.</p>
  <div class="cols3" style="margin-top:42px">
    <div class="feat"><div class="ic">&#128269;</div><h3>Clarity First</h3><p>Product information, directions, and limitations should be understandable before anyone makes a decision.</p></div>
    <div class="feat"><div class="ic">&#8635;</div><h3>Built for Consistency</h3><p>We organize the experience around routines people can realistically understand, remember, and keep.</p></div>
    <div class="feat"><div class="ic">&#128172;</div><h3>Support Without Pressure</h3><p>Customers should be able to explore their options without artificial urgency or surprise renewals.</p></div>
  </div>
</div></section>
<section class="stars-band"><div class="wrap" style="text-align:center">
  <p class="sub">Our Philosophy</p><h2 class="h2">Understand &middot; Choose &middot; Keep Going</h2>
  <div class="steps" style="margin-top:36px">
    <div class="step"><div class="n">1</div><h3>Understand</h3><p>Start with clear information and an honest view of what fits your routine.</p></div>
    <div class="step"><div class="n">2</div><h3>Choose</h3><p>Compare formats without a maze of promotions, ranks, or hidden complexity.</p></div>
    <div class="step"><div class="n">3</div><h3>Keep Going</h3><p>Build a practical rhythm that supports consistency in everyday life.</p></div>
  </div>
  <div style="margin-top:42px"><a class="btn" href="/m/shop.php">Explore the collection</a> &nbsp; <a class="btn btn-out" href="/m/index.php">Back to home</a></div>
</div></section>
<?php endif; ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
