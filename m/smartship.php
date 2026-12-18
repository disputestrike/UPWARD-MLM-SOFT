<?php
/* Smartship, explained on one page: what it saves (only in a country where the customer Smartship saving applies), how it
   works in five steps, how to manage it, the questions.
   Linked from the footer and the product page while subscriptions are switched on. */
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
@include_once __DIR__.'/inc/offers.php';
@include_once __DIR__.'/inc/trust.php';
/* the saving only where it applies in this visitor's country (smartship_display_percent(): the United States unless the
   owner saves others); elsewhere the page says what Smartship does and names no saving */
$pct = function_exists('smartship_display_percent') ? smartship_display_percent() : null;
$pctText = $pct ? rtrim(rtrim(number_format((float)$pct, 1), '0'), '.') : '';
$on = function_exists('smartship_offered') && smartship_offered();   /* offered to this visitor: switched on, and a country where a renewal can be charged */
if (!$on) { header('Location: /m/shop.php', true, 302); exit; }
$every = function_exists('smartship_interval_days') ? (int)smartship_interval_days() : 30;
$mb = function_exists('money_back_line') ? money_back_line() : '';
@include_once __DIR__.'/inc/paystack.php';
/* the wording follows what renewal really does in this visitor's country (gap 5) */
$cardRenews = function_exists('smartship_renews_by_saved_card') && function_exists('country_current') && smartship_renews_by_saved_card(country_current());
$paypalRenews = function_exists('smartship_renewal_method') && function_exists('country_current') && smartship_renewal_method(country_current()) === 'paypal';   /* the United States: the saved PayPal account */
$cardRenews = $cardRenews && !$paypalRenews;
$ACTIVE = '';
$mixOn = retail_offers_on();   /* Mix & save is named only where it runs (inc/plan_shop.php) */
/* the browser title and the search description make the offer only to a visitor who can take it */
$PTITLE = $on ? ($pctText !== '' ? 'Smartship: save on every delivery' : 'Smartship: never run out') : 'Smartship';
$PDESC = $on ? 'Smartship delivers your bottle every '.$every.' days'.($pctText !== '' ? ' at '.$pctText.'% off' : '').', with a reminder before each delivery and the freedom to pause, skip or cancel online any time.'
  : 'Every Upward bottle is available as a one-time purchase'.($mixOn ? ', and Mix & save applies in your bag.' : '.');
require_once __DIR__.'/inc/header.php';
?>
<section class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / Smartship</div><h1><?= $on ? ($pctText !== '' ? 'Never run out. Never pay full price.' : 'Never run out.') : 'Smartship' ?></h1>
<?php if ($on): ?><p class="pagehead-lead">Smartship delivers your bottle every <?= $every ?> days<?= $pctText !== '' ? ' at '.esc($pctText).'% off' : '' ?>, reminds you before each delivery, and lets you pause, skip or cancel online any time.</p><?php endif; ?></div></section>
<section><div class="wrap" style="max-width:900px">
  <?php if (!$on): ?><p class="lead" style="background:var(--t-gold);border:1px solid var(--line);border-radius:12px;padding:14px 16px"><?= esc(function_exists('smartship_unoffered_text') ? smartship_unoffered_text() : 'Smartship is not available yet.') ?> Every bottle is available as a one-time purchase<?= $mixOn ? ', and Mix &amp; save still applies in your bag' : '' ?>.</p>
  <div class="mk-acts" style="margin-top:22px"><a class="btn" href="/m/shop.php">Shop the line</a></div>
  <?php else: /* everything below describes starting a Smartship, so it shows only where one can be started */ ?>
  <div class="ss-grid">
    <?php if ($pctText !== ''): ?><div class="ss-card"><h3>Save on every order</h3><p><?= esc($pctText) ?>% off today and on every delivery, for as long as you stay.<?= $mixOn ? ' Mix &amp; save on one-time orders is separate; Smartship carries its own saving.' : '' ?></p></div>
    <?php else: ?><div class="ss-card"><h3>Delivered on schedule</h3><p>Your bottle arrives every <?= $every ?> days, so you never have to remember to reorder. Change the bottle or the date from your account.</p></div><?php endif; ?>
    <div class="ss-card"><h3>A reminder first</h3><p>You get an email before each delivery ships. Skip it, move it, or change the bottle in one tap.</p></div>
    <div class="ss-card"><h3>Pause or cancel online</h3><p>No calls, no forms. Your account shows every delivery; pause, skip or cancel from there, any time.</p></div>
    <div class="ss-card"><h3>The guarantee still applies</h3><p><?= $mb !== '' ? esc(ucfirst($mb)).' on every product, counted from delivery, Smartship or not.' : 'The returns policy applies to every delivery, Smartship or not.' ?></p></div>
  </div>
  <h2 class="h2" style="margin:40px 0 14px">How to start</h2>
  <ol class="ss-steps">
    <li><b>Pick your bottle.</b> Each one does one job; the quiz finds yours in sixty seconds.</li>
    <li><b>Choose your supply.</b> One, two or three bottles; the price for each is shown before you add it.<?php $__two = []; foreach (products(" where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' order by product_id ") as $__sp) { if (product_is_pack($__sp) || !smartship_eligible($__sp) || smartship_default_qty($__sp) < 2) continue; if (function_exists('catalog_product_row_available') && !catalog_product_row_available($__sp)) continue; $__two[] = (string)$__sp['product_name']; }
      if ($__two): ?> <?= esc(implode(' and ', $__two)) ?> hold<?= count($__two) === 1 ? 's' : '' ?> fewer than <?= $every ?> servings, so Smartship starts <?= count($__two) === 1 ? 'it' : 'them' ?> at enough bottles per delivery to last the <?= $every ?> days.<?php endif; ?></li>
    <li><b>Leave Smartship selected.</b> It is the first option on the product page<?= $pctText !== '' ? ', with the saving shown' : '' ?>.</li>
    <li><b>Check out once.</b> <?= $paypalRenews ? 'Pay with your PayPal account while signed in. Each delivery is charged to the same PayPal account when it ships, at the Smartship price.' : ($cardRenews ? 'Pay by card while signed in and your card is charged each time a delivery ships, at the Smartship price. Pay any other way and we email you the order and how to pay it before each delivery.' : 'Before each delivery we email you the order and how to pay it, at the Smartship price. It ships once it is paid.') ?></li>
    <li><b>Manage it from your account.</b> <a href="/m/subscription.php">Your Smartship page</a> lists every delivery with pause, skip and cancel.</li>
  </ol>
  <h2 class="h2" style="margin:40px 0 14px">Questions</h2>
  <?php if ($pctText !== ''): ?><details class="faq-item"><summary>Do I save on every order or just the first?</summary><div class="faq-answer"><p>Every order, for as long as the Smartship stays active.</p></div></details><?php endif; ?>
  <details class="faq-item"><summary>Can I change the bottle?</summary><div class="faq-answer"><p>Yes. Swap or add bottles from your Smartship page.</p></div></details>
  <?php if ($paypalRenews): ?><details class="faq-item"><summary>When is my PayPal account charged?</summary><div class="faq-answer"><p>On the day each delivery ships, at the Smartship price shown on your account. The reminder email arrives before that.</p></div></details><?php endif; ?>
  <?php if ($cardRenews): ?><details class="faq-item"><summary>When is my card charged?</summary><div class="faq-answer"><p>If you paid by card while signed in, on the day each delivery ships, at the Smartship price shown on your account; the reminder email arrives before that. If you paid another way, or as a guest, we email you the order and how to pay it a few days before each delivery.</p></div></details>
  <?php elseif (!$paypalRenews): ?><details class="faq-item"><summary>How do I pay for each delivery?</summary><div class="faq-answer"><p>A few days before each delivery we email you the order at the Smartship price and how to pay it. Nothing is charged automatically, and the delivery ships once it is paid.</p></div></details><?php endif; ?>
  <details class="faq-item"><summary>What if I want to stop?</summary><div class="faq-answer"><p>Cancel from your account any time. Deliveries already shipped follow the <a href="/m/legal.php?doc=returns">returns and guarantee policy</a>.</p></div></details>
  <div class="mk-acts" style="margin-top:30px"><a class="btn" href="/m/shop.php">Pick your bottle</a><a class="btn btn-out" href="/m/quiz.php">Find your bottle in 60 seconds</a></div>
  <?php endif; ?>
</div></section>
<style>
.ss-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}@media(max-width:700px){.ss-grid{grid-template-columns:1fr}}
.ss-card{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:18px 20px}.ss-card h3{font-family:var(--font-display);font-weight:600;font-size:1.15rem;margin:0 0 6px}.ss-card p{margin:0;color:var(--muted);line-height:1.55}
.ss-steps{padding-left:1.2rem;display:grid;gap:10px;line-height:1.55}.ss-steps b{color:var(--ink)}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
