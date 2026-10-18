<?php
/* Smartship, explained on one page: what it saves, how it works in five steps, how to manage it, the questions.
   Linked from the footer and the product page while subscriptions are switched on. */
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
@include_once __DIR__.'/inc/offers.php';
@include_once __DIR__.'/inc/trust.php';
$pct = function_exists('subscription_discount_percent') ? subscription_discount_percent() : null;
$pctText = $pct ? rtrim(rtrim(number_format((float)$pct, 1), '0'), '.') : '';
$on = subscriptions_enabled();
$mb = function_exists('money_back_line') ? money_back_line() : '';
@include_once __DIR__.'/inc/paystack.php';
/* the wording follows what renewal really does in this visitor's country (gap 5) */
$cardRenews = function_exists('smartship_renews_by_saved_card') && function_exists('country_current') && smartship_renews_by_saved_card(country_current());
$ACTIVE = '';
$PTITLE = 'Smartship: save on every delivery';
$PDESC = 'Smartship delivers your bottle every 30 days at '.($pctText !== '' ? $pctText.'% off' : 'a saving').', with a reminder before each delivery and the freedom to pause, skip or cancel online any time.';
require_once __DIR__.'/inc/header.php';
?>
<section class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / Smartship</div><h1>Never run out. Never pay full price.</h1>
<p class="pagehead-lead">Smartship delivers your bottle every 30 days<?= $pctText !== '' ? ' at '.esc($pctText).'% off' : '' ?>, reminds you before each delivery, and lets you pause, skip or cancel online any time.</p></div></section>
<section><div class="wrap" style="max-width:900px">
  <?php if (!$on): ?><p class="lead" style="background:var(--t-gold);border:1px solid var(--line);border-radius:12px;padding:14px 16px">Smartship is not switched on yet. Every bottle is available as a one-time purchase, and the routine saving still applies in your bag.</p><?php endif; ?>
  <div class="ss-grid">
    <div class="ss-card"><h3>Save on every order</h3><p><?= $pctText !== '' ? esc($pctText).'% off today and on every delivery, for as long as you stay.' : 'A saving on every delivery, for as long as you stay.' ?> The routine saving on one-time orders is separate; Smartship carries its own.</p></div>
    <div class="ss-card"><h3>A reminder first</h3><p>You get an email before each delivery ships. Skip it, move it, or change the bottle in one tap.</p></div>
    <div class="ss-card"><h3>Pause or cancel online</h3><p>No calls, no forms. Your account shows every delivery; pause, skip or cancel from there, any time.</p></div>
    <div class="ss-card"><h3>The guarantee still applies</h3><p><?= $mb !== '' ? esc(ucfirst($mb)).' on your first bottle, Smartship or not.' : 'Our money-back guarantee applies to your first bottle, Smartship or not.' ?></p></div>
  </div>
  <h2 class="h2" style="margin:40px 0 14px">How to start</h2>
  <ol class="ss-steps">
    <li><b>Pick your bottle.</b> Each one does one job; the quiz finds yours in sixty seconds.</li>
    <li><b>Choose your supply.</b> One, two or three bottles; the price for each is shown before you add it.</li>
    <li><b>Leave Smartship selected.</b> It is the first option on the product page, with the saving shown.</li>
    <li><b>Check out once.</b> <?= $cardRenews ? 'Pay by card while signed in and your card is charged each time a delivery ships, at the Smartship price. Pay any other way and we email you the order and how to pay it before each delivery.' : 'Before each delivery we email you the order and how to pay it, at the Smartship price. It ships once it is paid.' ?></li>
    <li><b>Manage it from your account.</b> <a href="/m/subscription.php">Your Smartship page</a> lists every delivery with pause, skip and cancel.</li>
  </ol>
  <h2 class="h2" style="margin:40px 0 14px">Questions</h2>
  <details class="faq-item"><summary>Do I save on every order or just the first?</summary><div class="faq-answer"><p>Every order, for as long as the Smartship stays active.</p></div></details>
  <details class="faq-item"><summary>Can I change the bottle?</summary><div class="faq-answer"><p>Yes. Cancel the one you have and start another from its product page, or email us and we will swap it for you.</p></div></details>
  <?php if ($cardRenews): ?><details class="faq-item"><summary>When is my card charged?</summary><div class="faq-answer"><p>If you paid by card while signed in, on the day each delivery ships, at the Smartship price shown on your account; the reminder email arrives before that. If you paid another way, or as a guest, we email you the order and how to pay it a few days before each delivery.</p></div></details>
  <?php else: ?><details class="faq-item"><summary>How do I pay for each delivery?</summary><div class="faq-answer"><p>A few days before each delivery we email you the order at the Smartship price and how to pay it. Nothing is charged automatically, and the delivery ships once it is paid.</p></div></details><?php endif; ?>
  <details class="faq-item"><summary>What if I want to stop?</summary><div class="faq-answer"><p>Cancel from your account any time. Deliveries already shipped follow the <a href="/m/legal.php?doc=returns">returns and guarantee policy</a>.</p></div></details>
  <div class="mk-acts" style="margin-top:30px"><a class="btn" href="/m/shop.php">Pick your bottle</a><a class="btn btn-out" href="/m/quiz.php">Find your bottle in 60 seconds</a></div>
</div></section>
<style>
.ss-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}@media(max-width:700px){.ss-grid{grid-template-columns:1fr}}
.ss-card{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:18px 20px}.ss-card h3{font-family:var(--font-display);font-weight:600;font-size:1.15rem;margin:0 0 6px}.ss-card p{margin:0;color:var(--muted);line-height:1.55}
.ss-steps{padding-left:1.2rem;display:grid;gap:10px;line-height:1.55}.ss-steps b{color:var(--ink)}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
