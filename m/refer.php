<?php
$PTITLE = 'Become an Upward Ambassador';
require __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/commission.php';
$cu = current_user();
$rate = round(commission_rate()*100);
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$link = $cu ? $scheme.'://'.$host.'/m/register.php?ref='.rawurlencode($cu['user_id']) : '';
$amb  = $cu ? commission_customer_stats($cu['user_id'], $cu['email'] ?? '') : ['referred'=>0,'earned'=>0,'pending'=>0,'wallet'=>0];
require __DIR__.'/inc/header.php';
?>
<section class="line-hero" style="--accent:var(--forest)">
  <div class="wrap">
    <p class="eyebrow">Upward Ambassadors</p>
    <h1>Share what you love.<br>Earn every time.</h1>
    <p class="lead" style="max-width:42rem">You already tell friends about Upward. Now get paid for it. Earn <b><?= $rate ?>% commission</b> on every order your friends place through your link &mdash; for as long as they keep ordering. No inventory, no quotas, no catch.</p>
    <?php if ($cu): ?>
      <div class="reflink" style="max-width:30rem;margin-top:1rem"><input id="refLink" value="<?= esc($link) ?>" readonly><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy your link',1600)">Copy your link</button></div>
      <p style="margin-top:.6rem;font-size:.88rem;color:var(--muted)">Prefer a code? Friends can enter <b style="color:var(--ink);letter-spacing:.03em"><?= esc($cu['user_id']) ?></b> at checkout for their welcome discount &mdash; you still earn.</p>
    <?php else: ?>
      <div class="cta2" style="margin-top:1rem"><a class="btn" href="/m/register.php">Create your free account &rarr;</a><a class="btn btn-out" href="/m/login.php?next=%2Fm%2Frefer.php">Sign in</a></div>
    <?php endif; ?>
  </div>
</section>

<?php if ($cu): ?>
<section style="padding-top:0"><div class="wrap">
  <div class="amb-board">
    <div class="amb-cell"><b><?= (int)$amb['referred'] ?></b><span>friends referred</span></div>
    <div class="amb-cell"><b style="color:var(--forest)"><?= money($amb['earned']) ?></b><span>commission earned</span></div>
    <div class="amb-cell"><b style="color:var(--clay)"><?= money($amb['pending']) ?></b><span>pending (next payout)</span></div>
    <div class="amb-cell"><b><?= money($amb['wallet']) ?></b><span>wallet balance</span></div>
  </div>
  <p style="text-align:center;color:var(--muted);font-size:.86rem;margin-top:.8rem">Earnings move from <b>pending</b> to <b>earned</b> once an order clears its 30-day return window, then settle to your wallet &mdash; redeemable as store credit or PayPal cash.</p>
</div></section>
<?php endif; ?>

<section class="reveal"><div class="wrap">
  <div class="sec-head"><p class="eyebrow">How it works</p><h2 class="h2">Three steps to your first payout</h2></div>
  <div class="line-grid" style="grid-template-columns:repeat(3,1fr)">
    <div class="acct-card"><h3>1 &middot; Share your link</h3><p style="color:var(--muted)">Grab your personal link or code and post it, text it, or hand it to a friend. Every visit is tracked to you for 30 days.</p></div>
    <div class="acct-card"><h3>2 &middot; They save</h3><p style="color:var(--muted)">Your friend gets a warm welcome offer on their first order &mdash; real products, honest guidance, the full Upward experience.</p></div>
    <div class="acct-card"><h3>3 &middot; You earn</h3><p style="color:var(--muted)">You earn <?= $rate ?>% of every order they place &mdash; the first one and every reorder after. It lands in your wallet automatically.</p></div>
  </div>
</div></section>

<section class="reveal" style="background:var(--bone)"><div class="wrap">
  <div class="sec-head"><p class="eyebrow">Grow your earnings</p><h2 class="h2">The more you share, the more you make</h2><p class="d">Top ambassadors unlock higher rates and bonuses &mdash; the same engine that pays our distributor network, now open to every customer.</p></div>
  <div class="line-grid" style="grid-template-columns:repeat(3,1fr)">
    <div class="acct-card"><div class="eyebrow">Member</div><h3><?= $rate ?>% commission</h3><p style="color:var(--muted)">Every customer starts here. Share your link, earn on every order.</p></div>
    <div class="acct-card"><div class="eyebrow">Ambassador</div><h3>20% + perks</h3><p style="color:var(--muted)">Refer consistently and unlock a higher rate, free product drops, and your own discount code.</p></div>
    <div class="acct-card"><div class="eyebrow">Leader</div><h3>Team commission</h3><p style="color:var(--muted)">Bring other ambassadors on board and earn an override on their sales, too &mdash; build a real income.</p></div>
  </div>
  <p style="text-align:center;color:var(--muted);font-size:.82rem;margin-top:1rem">Tier upgrades are reviewed by our team. Commission is paid on product subtotal, excluding shipping and tax. Refunded orders reverse their commission.</p>
</div></section>

<section class="reveal"><div class="wrap" style="text-align:center">
  <h2 class="h2">Ready to feel the lift &mdash; and share it?</h2>
  <div class="cta2" style="justify-content:center;margin-top:1rem">
    <?php if ($cu): ?><a class="btn" href="/m/account.php">Go to your dashboard &rarr;</a><a class="btn btn-out" href="/m/shop.php">Shop the range</a>
    <?php else: ?><a class="btn" href="/m/register.php">Become an ambassador &rarr;</a><?php endif; ?>
  </div>
</div></section>

<style>
.amb-board{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-top:-10px}
.amb-cell{background:#fff;border:1px solid var(--line);border-radius:14px;padding:18px;text-align:center}
.amb-cell b{display:block;font-family:Fraunces,serif;font-size:1.7rem;color:var(--ink);line-height:1.1}
.amb-cell span{font-size:.74rem;color:var(--muted)}
@media(max-width:760px){.amb-board{grid-template-columns:repeat(2,1fr)}.line-grid{grid-template-columns:1fr !important}}
</style>
<?php require __DIR__.'/inc/footer.php'; ?>
