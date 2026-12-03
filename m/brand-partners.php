<?php
/* The public Brand Partner page: what the program is, how a partner earns in plain words, how to join, and the
   two documents that matter (the agreement and the income disclosure). No earnings figures are quoted here;
   the income disclosure page is the only place figures appear, and only once a statement is published. */
$ACTIVE = 'business';
$PTITLE = 'Become a Brand Partner';
$PDESC = 'How the Upward Brand Partner program works: what you sell, how you earn, how to join, and where the agreement and income disclosure live.';
require_once __DIR__.'/inc/lib.php';
if (!mlm_shown()) {
    /* the site shows no MLM outside program countries (owner 2026-10-19): a retail visitor is sent to the shop */
    header('X-Robots-Tag: noindex');
    header('Location: /m/shop.php', true, 302);
    exit;
}
require_once __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/compensation_rules.php';   /* the activity rule printed below is read from the plan in force */
$n = brand_numbers();
$plan = content_page('compensation-plan');
$mb = money_back_days();
/* What joining costs: the packs a sponsor enrolls with, at the price enrollment charges in the visitor's country
   (go-live audit 2026-11-12, #78). */
$joinCountry = country_current();
if (!country_mlm((string)$joinCountry['country_code'])) { foreach (countries_all(true) as $c) if (country_mlm((string)$c['country_code'])) { $joinCountry = $c; break; } }
$joinPacks = [];
if (function_exists('backoffice_packs')) foreach (backoffice_packs($joinCountry) as $pack) {
    if (function_exists('pack_available') && !pack_available($pack['product'])) continue;
    $joinPacks[] = (string)$pack['product']['product_name'].' '.money_in((float)$pack['unit']['local'], (string)$pack['unit']['currency']);
}
$joinPackText = count($joinPacks) > 1 ? implode(', ', array_slice($joinPacks, 0, -1)).' or '.end($joinPacks) : implode('', $joinPacks);
?>
<div class="pagehead<?= people_photo('partners') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Brand Partners</div><h1>Share what you take. Get paid for it.</h1>
  <p class="pagehead-lead">Upward does not buy celebrities or ads. <?= $n['partners'] >= 100 ? number_format($n['partners']).' Brand Partners' : 'Brand Partners' ?> who use the products recommend them to the people around them, and earn when those people buy.</p>
  <div class="mk-acts" style="margin-top:16px"><a class="btn" href="#join">How to join</a><a class="btn btn-out" href="/m/business-login.php">Already a partner? Sign in</a></div></div>
  <?= people_photo_html('partners', 'A Brand Partner on a call at a cafe') ?></div></div>

<section><div class="wrap story-wrap">
  <p class="eyebrow">How it works</p>
  <h2 class="h2">Three ways a Brand Partner earns</h2>
  <div class="story-cols" style="margin-top:18px">
    <div class="story-col"><h3>1. Retail profit</h3><p>You buy at the partner price and sell at the retail price. When a customer orders through your link, you earn a customer commission on the points (PV) of that order.</p></div>
    <div class="story-col"><h3>2. Team volume</h3><p>Every product carries a points value (PV). When the people you introduce, and the people they introduce, buy products, their volume counts toward your team commissions. Statements are issued weekly and every line of them can be audited in your Business Center.</p></div>
    <div class="story-col"><h3>3. Ranks</h3><p>Ranks are earned on your own and your team's volume. A higher rank unlocks a larger share of the plan. No rank is bought, and nobody is paid for recruiting alone: money moves only when products are sold.</p></div>
  </div>
  <?php if ($plan): ?><p style="margin-top:18px">The complete plan, with the percentages and the qualification rules, is in the <a href="/m/page.php?slug=compensation-plan">compensation plan</a>.</p><?php endif; ?>
</div></section>

<section class="story-band"><div class="wrap story-wrap">
  <p class="eyebrow">What you need to know first</p>
  <h2 class="h2">Said plainly</h2>
  <ul class="bp-plain">
    <li><b>This is a business, not a salary.</b> Most people who join earn little or nothing; what you earn depends on what is sold. Our <a href="/m/income-disclosure.php">income disclosure</a> says what to expect, and it is the only place we publish earnings figures.</li>
    <li><b>Joining means buying one pack.</b> The pack is a product order, not an investment<?= $mb > 0 ? ', and it has the same '.$mb.'-day money-back guarantee as any order' : '' ?>. The packs and their prices are under <a href="#join">How to join</a>.</li>
    <?php $__bpRules = function_exists('comp_rules_default') ? comp_rules_default() : []; $__bpDb = function_exists('db') ? db() : null;
          if ($__bpDb && function_exists('comp_rules_current')) { try { $__bpRules = comp_rules_current($__bpDb) ?: $__bpRules; } catch (Throwable $e) {} }
          $__bpPv = (float)($__bpRules['activity_pv'] ?? 50); $__bpDays = (int)($__bpRules['cycle_days'] ?? 28); ?>
    <li><b>Being paid takes product volume, not recruiting.</b> To be paid in a <?= (int)$__bpDays ?>-day cycle you need <?= esc(rtrim(rtrim(number_format($__bpPv, 1), '0'), '.')) ?> PV in it, from your own orders, your customers' orders, or both. Customer orders alone can keep you active.</li>
    <li><b>Customers can send it back.</b> <?= $mb > 0 ? 'Every customer has '.$mb.' days to return a product for a refund; commissions on a refunded order are reversed.' : 'Commissions on a refunded order are reversed.' ?></li>
    <li><b>Claims are limited to the label.</b> Partners describe products with the words on the label and this site; nothing about diseases, cures or guaranteed results. That protects you as much as it protects customers.</li>
    <li><b>The agreement is short and public.</b> You read and accept the <a href="/m/legal.php?doc=partner-agreement">Brand Partner Agreement</a> once, in your Business Center, before your first commission.</li>
  </ul>
</div></section>

<section id="join"><div class="wrap story-wrap">
  <p class="eyebrow">How to join</p>
  <h2 class="h2">Two ways in</h2>
  <div class="story-cols" style="grid-template-columns:1fr 1fr;margin-top:18px">
    <div class="story-col"><h3>Someone introduced you</h3><p>Ask the Brand Partner who told you about Upward to enroll you from their Business Center. You choose your pack, get an activation email with the link to pay for it, set your password and you are placed in their team.</p></div>
    <div class="story-col"><h3>You found us on your own</h3><p><a href="/m/contact.php?topic=partner">Tell us where you are</a> and we connect you with a Brand Partner in your area, or enroll you directly.</p></div>
  </div>
  <p style="margin-top:18px"><b>Joining means buying one pack.</b> <?= $joinPackText !== '' ? 'The packs are '.esc($joinPackText).', plus delivery and tax where they apply. ' : '' ?>The pack is paid before it ships.</p>
  <div class="mk-acts" style="margin-top:22px"><a class="btn" href="/m/contact.php?topic=partner">Ask to join</a><a class="btn btn-out" href="/m/business-claim.php">Already enrolled? Set up your access</a></div>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
