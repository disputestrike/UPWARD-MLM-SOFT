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
<div class="pagehead<?= people_photo('story-hero') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Our Story</div><h1>One bottle for the thing you're actually worried about.</h1>
  <p class="pagehead-lead">Upward is an American wellness company in Irving, Texas. One job per bottle, every ingredient named on the label, and the people who share it paid for it.</p></div><?= people_photo_html('story-hero', 'Two friends talking over coffee at a kitchen table') ?></div></div>

<section><div class="wrap story-wrap">
  <p class="eyebrow">Why we exist</p>
  <h2 class="h2">Most people are not chasing longevity. They have one thing on their mind.</h2>
  <p class="lead">A number the doctor watches. A night that keeps interrupting itself. An afternoon that falls apart at three. They want to know what to take, how much, and why, without a shelf of bottles and a paragraph of hedging. That is the whole company.</p>
  <p class="lead">So every Upward bottle does one job, is built around a few ingredients at the amounts the studies used, and prints every amount on the label where you can read it. Then we show you the label before you buy.</p>
</div></section>

<section class="story-band"><div class="wrap">
  <p class="eyebrow">Our mission</p>
  <h2 class="h2">Make the right bottle easy to find, easy to trust and easy to keep taking.</h2>
  <div class="story-cols">
    <div class="story-col"><h3>Easy to find</h3><p>Tell us what is bothering you. Sixty seconds later you have the one bottle built for it, the printed dose, and the guide to read.</p></div>
    <div class="story-col"><h3>Easy to trust</h3><p>The label is the proof. Every amount is on it, the Supplement Facts are on every product page, and the batch reports go on the Quality page as each is released.</p></div>
    <div class="story-col"><h3>Easy to keep taking</h3><p>One serving a day, a reminder before each delivery, pause or cancel in one tap, and <?= money_back_days() > 0 ? (int)money_back_days().' days to feel it or your money back' : 'your money back if it is not for you' ?>.</p></div>
  </div>
</div></section>

<section><div class="wrap story-wrap">
  <p class="eyebrow">What we believe</p>
  <h2 class="h2">Six things we will not bend on.</h2>
  <ol class="story-values">
    <li><b>If it is not on the label, it is not in the ad.</b> The amount we print is the amount we say. No "proprietary blend" where it matters, no claim the label does not carry.</li>
    <li><b>One bottle, one job.</b> We would rather sell you one bottle that does its job than a stack that does a little of everything.</li>
    <li><b>Proof before promise.</b> The amounts the research used, the study links on every ingredient page, the lab report when it is published, and the guarantee underneath.</li>
    <li><b>Feel it, or we refund it.</b> <?= money_back_days() > 0 ? (int)money_back_days().'-day money-back guarantee' : 'A money-back guarantee' ?> on your first bottle, no questions asked.</li>
    <?php if (function_exists('mlm_shown') && mlm_shown()): ?><li><b>People, not celebrities.</b> The people who recommend Upward take it themselves and earn when they share it. Their terms are published, and so is the income disclosure.</li><?php else: ?><li><b>People, not celebrities.</b> Upward is recommended by people who take it themselves, not by paid celebrities.</li><?php endif; ?>
    <li><b>One standard, every country.</b> The same bottle, the same label and the same price in your own currency, wherever you are.</li>
  </ol>
</div></section>

<section class="story-band story-band-light" id="made"><div class="wrap">
  <p class="eyebrow">How a bottle gets made</p>
  <h2 class="h2">From the studies to your door, in five steps.</h2>
  <ol class="story-steps">
    <li><b>The formula</b><span>Each ingredient at the amount the published research used, chosen for one job. Nothing is added to pad the label.</span></li>
    <li><b>The making</b><span>Made in cGMP facilities, with every amount verified against the formula before a label is printed.</span></li>
    <li><b>The label</b><span>The printed label is transcribed to the product page: every ingredient, the amount per serving, the directions and the warnings.</span></li>
    <li><b>The approvals</b><span>A bottle goes on sale only after the product, its claims, its price and its fulfilment have each been approved and the approval is recorded.</span></li>
    <li><b>The reports</b><span>Independent batch reports go on the <a href="/m/quality.php">Quality page</a> as each is released. Until one is published, we do not claim it.</span></li>
  </ol>
</div></section>

<section><div class="wrap story-wrap">
  <p class="eyebrow">How we work</p>
  <h2 class="h2">A small team in Irving, Texas, that answers its own email.</h2>
  <p class="lead">Upward International LLC has shipped since <?= (int)$__since ?><?= $__orders >= 100 ? ', more than '.number_format($__orders).' orders so far' : '' ?>. The label team reads every claim before it goes on a page. Support replies within one business day. When we do not know something, the page says so instead of guessing, and when a report is not published yet, we do not pretend it is.</p>
  <div class="mk-acts"><a class="btn" href="/m/quiz.php">Find your bottle in 60 seconds</a><a class="btn btn-out" href="/m/ingredients.php">Read every label</a></div>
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
  <div class="mk-acts" style="margin-top:32px"><a class="btn" href="/m/shop.php">Shop the line</a><?php if (function_exists('mlm_shown') && mlm_shown()): ?><a class="btn btn-out" href="/m/brand-partners.php">Become a Brand Partner</a><?php endif; ?></div>
</div></section>
<?php endif; ?>
<style>
.story-values{counter-reset:v;list-style:none;margin:0;padding:0;display:grid;gap:14px}
.story-values li{position:relative;padding:16px 18px 16px 62px;background:var(--paper);border:1px solid var(--line);border-radius:14px;line-height:1.55;color:var(--muted)}
.story-values li b{display:block;color:var(--ink);font-family:var(--font-display);font-weight:600;font-size:1.15rem;margin-bottom:3px}
.story-values li::before{counter-increment:v;content:counter(v);position:absolute;left:18px;top:16px;width:30px;height:30px;border-radius:50%;background:var(--gold);color:#1c1a16;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:.9rem}
.story-band-light{background:var(--t-gold)}
.story-steps{list-style:none;margin:18px 0 0;padding:0;display:grid;grid-template-columns:repeat(5,1fr);gap:14px}
.story-steps li{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:16px}.story-steps b{display:block;font-family:var(--font-display);font-weight:600;font-size:1.05rem;margin-bottom:4px}.story-steps span{font-size:.9rem;color:var(--muted);line-height:1.5}
@media(max-width:900px){.story-steps{grid-template-columns:1fr 1fr}}@media(max-width:520px){.story-steps{grid-template-columns:1fr}}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
