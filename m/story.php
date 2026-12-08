<?php
/* Our Story. When a page with the slug "our-story" is published in admin (Content > Pages &
   policies), its title and text replace the built-in story below. */
require_once __DIR__.'/inc/content.php';
$ACTIVE='story';
$story = content_page('our-story');
$PTITLE = $story ? $story['title'] : 'Our Story';
$PDESC = 'Living Upward: the story of Upward, an American wellness company. One job per bottle, built by founders with years in the wellness industry, working with our scientists and team.';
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
  /* the plain facts of the company, in one strip under the headline: every figure is read from the catalogue and settings */
  $__country = country_current(); $__lo = null; $__hi = null; $__bottles = 0;
  foreach (products(" where status<>'0' and price>0 ") as $__p) {
    if (function_exists('product_is_pack') && product_is_pack($__p)) continue;
    $__bottles++; $__u = (float)price_unit($__p, 'retail', $__country)['local'];
    $__lo = $__lo === null ? $__u : min($__lo, $__u); $__hi = $__hi === null ? $__u : max($__hi, $__u);
  }
  $__cur = strtoupper((string)($__country['currency'] ?? 'USD'));
  $__storyFacts = array_values(array_filter([
    company_setting('legal_name', 'Upward Biotechnology International'),
    $__bottles > 0 ? $__bottles.' bottles, one job each' : '',
    ($__lo !== null && $__hi !== null) ? ($__lo < $__hi ? money_in($__lo, $__cur).' to '.money_in($__hi, $__cur) : money_in($__lo, $__cur)) : '',
    function_exists('free_shipping_line') ? (string)free_shipping_line($__country) : '',
    money_back_line() !== '' ? ucfirst(money_back_line()) : '',
    'Made in cGMP facilities',
  ]));
?>
<div class="pagehead<?= people_photo('story-hero') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Our Story</div><h1>Living upward.</h1>
  <p class="pagehead-lead">Most people expect to feel a little worse every year. Upward is for the ones who would rather go the other way.</p>
  <p class="pagehead-lead story-lead2">An American wellness company with one bottle for each goal, from healthy circulation to drive and stamina.<sup>&dagger;</sup></p>
  <p class="story-dare">Start with the one thing you want to change. <a href="/m/quiz.php">Find your bottle in 60 seconds</a>.</p></div><?= people_photo_html('story-hero', 'Two friends talking over coffee at a kitchen table') ?></div></div>

<?php if ($__storyFacts): ?>
<div class="story-facts" aria-label="Upward at a glance"><div class="wrap"><ul><?php foreach ($__storyFacts as $__sf): ?><li><?= esc($__sf) ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>

<section><div class="wrap story-wrap">
  <p class="eyebrow">Why we exist</p>
  <h2 class="h2">One bottle for the thing you're actually worried about.</h2>
  <p class="story-kicker">Most people have one thing on their mind.</p>
  <p class="lead">A number the doctor watches. A night that keeps interrupting itself. An afternoon that falls apart at three. They want the one bottle for it and a straight answer on why, without a shelf of bottles and a paragraph of hedging. That is the whole company.</p>
  <p class="lead">So every Upward bottle does one job. PressBalance helps keep your numbers in the healthy range, UroBalance is for comfortable days, GlucoseMax for steadier afternoons.<sup>&dagger;</sup> Each one is built around ingredients studied in people.</p>
</div></section>

<?php /* the people behind Upward, spoken of as a group: our founders, our scientists, our team (owner, 2026-12-03: no
   founder name or photo on the site) */ ?>
<section class="story-founder-sec" id="founders"><div class="wrap">
  <span id="founder" aria-hidden="true"></span>
  <div class="story-founder-copy">
    <p class="eyebrow">The people behind Upward</p>
    <?php if ($__founder): /* a page with the slug "founder-note" published in admin replaces the text below */ ?>
      <h2 class="h2"><?= esc($__founder['title']) ?></h2>
      <div class="legal-body story-note"><?= $__founder['body_html'] /* sanitised on save */ ?></div>
    <?php else: ?>
      <h2 class="h2">Built by people who know this industry from the inside.</h2>
      <p class="lead">Our founders spent years in the wellness industry, leading teams, building product lines and listening to the people who bought them. They learned what customers want from a bottle, and how rarely they get it.</p>
      <p class="lead">Upward is what they built next, with our scientists and our team. They measure it the way they did on day one: by the customer who gets the result they came for. The mission has not changed either. Impact a billion lives for good.</p>
    <?php endif; ?>
  </div>
  <div class="story-cols story-people">
    <div class="story-col"><h3>Our founders</h3><p>Years leading wellness companies and product lines. They set the standard every bottle meets: one job, studied ingredients, and a label you can read before you buy.</p></div>
    <div class="story-col"><h3>Our scientists</h3><p>They choose each ingredient for the one job its bottle does, from studies in people, and check each formula before its label is printed.</p></div>
    <div class="story-col"><h3>Our team</h3><p>They see every order through, from the batch report to your door, and they are the people who answer when you write to us.</p></div>
  </div>
</div></section>

<section class="story-band"><div class="wrap">
  <p class="eyebrow">Our mission</p>
  <h2 class="h2">Make the right bottle easy to find, easy to trust and easy to keep taking.</h2>
  <div class="story-cols">
    <div class="story-col"><h3>Easy to find</h3><p>Tell us what is bothering you. Sixty seconds later you have the one bottle built for it and the guide to read.</p></div>
    <div class="story-col"><h3>Easy to trust</h3><p>Clinically studied ingredients. Made in cGMP facilities<?= lab_tested_claim_ok() ? ' and third-party lab tested' : '' ?>. The full label sits one click from every price.</p></div>
    <div class="story-col"><h3>Easy to keep taking</h3><p>Simple directions on every label, and <?= money_back_days() > 0 ? (int)money_back_days().' days to feel it or your money back' : 'your money back if it is not for you' ?>.</p></div>
  </div>
</div></section>

<section><div class="wrap story-wrap">
  <p class="eyebrow">What we believe</p>
  <h2 class="h2">Six things we will not bend on.</h2>
  <ol class="story-values">
    <li><b>Every ingredient, named.</b> What is in the bottle is on the label, and every label is on the site before you buy.</li>
    <li><b>One bottle, one job.</b> One focused formula that does its job, built around clinically studied ingredients, instead of a stack that does a little of everything.</li>
    <li><b>Proof before promise.</b> Every study we cite is named and linked, every Supplement Facts panel is shown before you pay, and the guarantee sits underneath.</li>
    <li><b>Feel it, or we refund it.</b> <?= money_back_line() !== '' ? esc(ucfirst(money_back_line())) : 'A money-back guarantee' ?> on every product, counted from delivery.</li>
    <?php if (function_exists('mlm_shown') && mlm_shown()): ?><li><b>Recommended by people who take it.</b> The people who recommend Upward take it themselves and earn when they share it. Their terms are published, and so is the income disclosure.</li><?php else: ?><li><b>Recommended by people who take it.</b> Upward grows by word of mouth, from people who use it themselves.</li><?php endif; ?>
    <li><b>One standard, every country.</b> The same bottle and the same label, wherever you are.</li>
  </ol>
</div></section>

<section class="story-band" id="living-upward"><div class="wrap">
  <p class="eyebrow">Living upward</p>
  <h2 class="h2">Upward is a direction. It comes down to three habits.</h2>
  <div class="story-cols story-habits">
    <div class="story-col"><span class="story-num" aria-hidden="true">1</span><h3>Know your one thing</h3><p>Pick the concern you want to work on first. Sixty seconds on the quiz finds the bottle built for it.</p><a class="sd-link" href="/m/quiz.php">Find your bottle <span aria-hidden="true">&rarr;</span></a></div>
    <div class="story-col"><span class="story-num" aria-hidden="true">2</span><h3>Do one thing a day</h3><p>Take it the way the label says, at the same time each day, beside the coffee maker or the toothbrush. Small enough that you are still doing it in a month.</p><a class="sd-link" href="/m/shop.php">See the line <span aria-hidden="true">&rarr;</span></a></div>
    <?php $__challenge = function_exists('challenges_enabled') && challenges_enabled(); ?>
    <div class="story-col"><span class="story-num" aria-hidden="true">3</span><h3><?= $__challenge ? 'Give it thirty days, alongside others' : 'Give it a fair trial' ?></h3><p><?php if ($__challenge): ?>Join the free 30-day challenge, check in each day and see how others are doing.<?php else: ?>Follow the label and notice how you feel.<?php endif; ?><?= money_back_days() > 0 ? ' If the bottle is not for you, the '.(int)money_back_days().'-day guarantee covers it.' : '' ?></p><?php if ($__challenge): ?><a class="sd-link" href="/m/challenge.php">Join the challenge <span aria-hidden="true">&rarr;</span></a><?php endif; ?></div>
  </div>
</div></section>

<section class="story-band story-band-light" id="made"><div class="wrap">
  <p class="eyebrow">How a bottle gets made</p>
  <h2 class="h2">From the studies to your door, in four steps.</h2>
  <ol class="story-steps">
    <li><b>The formula</b><span>Built around clinically studied ingredients, each chosen for one job, and every one named on the label.</span></li>
    <li><b>The making</b><span>Made in cGMP facilities, with every amount verified against the formula before a label is printed.</span></li>
    <li><b>The label</b><span>The printed label goes on the product page word for word, so you can read it before you pay.</span></li>
    <li><b>The reports</b><span>Independent batch reports go on the <a href="/m/quality.php">Quality page</a> as each is released.</span></li>
  </ol>
</div></section>

<section><div class="wrap story-wrap">
  <p class="eyebrow">How we work</p>
  <h2 class="h2">A real person answers every message.</h2>
  <?php if ($__orders >= 100): /* the year and the count are read from the orders; a new shop says nothing until it has them */ ?><p class="lead"><?= esc(company_setting('legal_name', 'Upward Biotechnology International')) ?> has shipped since <?= (int)$__since ?>, more than <?= number_format($__orders) ?> orders so far.</p><?php endif; ?>
  <?php /* no street address and no home town on the site (owner, 2026-12-04): Seed, IM8 and UMZU give a form, an email and a phone */ ?>
  <p class="lead">Write to <?php if (company_setting('support_email', '') !== ''): ?><a href="mailto:<?= esc(company_setting('support_email', '')) ?>"><?= esc(company_setting('support_email', '')) ?></a> or use the <?php else: ?>us through the <?php endif; ?><a href="/m/contact.php">contact form</a>. Someone on our team replies within one business day.</p>
</div></section>

<section class="stars-band"><div class="wrap" style="text-align:center">
  <p class="sub">The promise</p><h2 class="h2">Feel the lift, or get your money back.</h2>
  <p class="lead" style="margin:10px auto 0;max-width:38rem"><?= money_back_days() > 0 ? 'Every bottle carries the '.(int)money_back_days().'-day money-back guarantee. If it is not right for you, tell us and we refund the product.' : 'If a product is not right for you, tell us.' ?> You never have to subscribe, and if you do, you can pause or cancel from your account.</p>
  <div class="mk-acts" style="margin-top:32px"><a class="btn" href="/m/quiz.php">Find your bottle in 60 seconds</a><a class="btn btn-out" href="/m/shop.php">Shop the line</a><a class="btn btn-out" href="/m/standard.php#labels">Read every label</a><?php if (function_exists('mlm_shown') && mlm_shown()): ?><a class="btn btn-out" href="/m/brand-partners.php">Become a Brand Partner</a><?php endif; ?></div>
</div></section>
<?php endif; ?>
<style>
.story-lead2{margin-top:10px;font-size:1.02rem;opacity:.9}
.story-dare{margin:16px 0 0;font-weight:600}.story-dare a{color:inherit;text-decoration:underline;text-underline-offset:4px}
.story-facts{background:var(--ink);color:#f3ebdc;padding:16px 0}
.story-facts ul{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;justify-content:center;gap:8px 26px;font-size:.92rem;font-weight:600;line-height:1.35}
.story-facts li{position:relative}.story-facts li+li::before{content:"";position:absolute;left:-14px;top:50%;width:4px;height:4px;border-radius:50%;background:var(--gold);transform:translateY(-50%)}
@media(max-width:640px){.story-facts ul{justify-content:flex-start;gap:6px 22px}}
.story-kicker{font-size:1.25rem;line-height:1.45;color:var(--ink);margin:0 0 14px;font-weight:500}
.story-num{display:flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:var(--ink);color:#fff;font-weight:700;font-size:.95rem;margin-bottom:12px}
.story-habits .sd-link{display:inline-block;margin-top:10px}
.story-founder-sec{padding:72px 0}
.story-founder-copy{max-width:820px}
.story-people{margin-top:36px}
.story-role{font-family:var(--mono);font-size:.82rem;letter-spacing:.08em;text-transform:uppercase;color:var(--gold-d);margin:-4px 0 16px}
.story-founder-copy .lead{max-width:60ch;margin:0 0 14px}
.story-wrap .lead a{color:inherit;text-decoration:underline;text-underline-offset:3px}
@media(max-width:880px){.story-founder-sec{padding:48px 0}.story-people{margin-top:28px}}
.story-values{counter-reset:v;list-style:none;margin:0;padding:0;display:grid;gap:14px}
.story-values li{position:relative;padding:16px 18px 16px 62px;background:var(--paper);border:1px solid var(--line);border-radius:14px;line-height:1.55;color:var(--muted)}
.story-values li b{display:block;color:var(--ink);font-family:var(--font-display);font-weight:600;font-size:1.15rem;margin-bottom:3px}
.story-values li::before{counter-increment:v;content:counter(v);position:absolute;left:18px;top:16px;width:30px;height:30px;border-radius:50%;background:var(--gold);color:#1c1a16;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:.9rem}
.story-band-light{background:var(--t-gold)}
.story-steps{list-style:none;margin:18px 0 0;padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.story-steps li{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:16px}.story-steps b{display:block;font-family:var(--font-display);font-weight:600;font-size:1.05rem;margin-bottom:4px}.story-steps span{font-size:.9rem;color:var(--muted);line-height:1.5}
@media(max-width:900px){.story-steps{grid-template-columns:1fr 1fr}}@media(max-width:520px){.story-steps{grid-template-columns:1fr}}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
