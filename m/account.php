<?php
$PTITLE = 'My Account';
require __DIR__.'/inc/auth.php';
require_login('/m/account.php');
$cu = current_user();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$refLink = $scheme.'://'.$host.'/m/register.php?ref='.rawurlencode($cu['user_id']);

$name = trim(($cu['first_name'] ?? '').' '.($cu['last_name'] ?? '')) ?: ($cu['username'] ?? 'there');
$since = '';
if (!empty($cu['registration_date'])) { $t = strtotime($cu['registration_date']); if ($t) $since = date('M Y', $t); }
$welcome = isset($_GET['welcome']);
require __DIR__.'/inc/header.php';
?>
<div class="wrap acct-head">
  <h1><?= $welcome ? 'Welcome to Upward, '.esc($cu['first_name'] ?: 'friend').'!' : 'Hi, '.esc($cu['first_name'] ?: $name) ?></h1>
  <p><?= $welcome ? 'Your account is ready. Here\'s everything in one place.' : 'Manage your orders, subscription, and rewards.' ?></p>
</div>
<section><div class="wrap">
  <div class="acct-grid">

    <div class="acct-card">
      <h3>Profile</h3>
      <div class="acct-row"><span>Name</span><b><?= esc($name) ?></b></div>
      <div class="acct-row"><span>Email</span><b><?= esc($cu['email']) ?></b></div>
      <?php if (!empty($cu['telephone'])): ?><div class="acct-row"><span>Phone</span><b><?= esc($cu['telephone']) ?></b></div><?php endif; ?>
      <?php if ($since): ?><div class="acct-row"><span>Member since</span><b><?= esc($since) ?></b></div><?php endif; ?>
      <div class="acct-row"><span>Customer ID</span><b><?= esc($cu['user_id']) ?></b></div>
    </div>

    <div class="acct-card">
      <h3>Subscribe &amp; Save</h3>
      <p style="color:var(--muted);font-size:.92rem;margin-bottom:.4rem">Put your essentials on autopilot and save <b style="color:var(--forest)">20%</b> on every order. Skip, swap, or cancel anytime &mdash; no commitment.</p>
      <a class="btn" style="width:100%;justify-content:center;margin-top:.6rem" href="/m/shop.php">Start a subscription</a>
    </div>

    <div class="acct-card">
      <h3>Refer &amp; Earn</h3>
      <p style="color:var(--muted);font-size:.92rem;margin-bottom:.2rem">Share your link. Friends get a welcome offer, you earn points toward credit.</p>
      <div class="reflink">
        <input id="refLink" value="<?= esc($refLink) ?>" readonly>
        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',1600)">Copy</button>
      </div>
      <p style="margin-top:.7rem;font-size:.85rem"><a href="/m/refer.php" style="color:var(--forest);font-weight:600">How rewards work &rarr;</a></p>
    </div>

    <div class="acct-card">
      <h3>Recent orders</h3>
      <p style="color:var(--muted);font-size:.92rem">You have no orders yet.</p>
      <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.8rem" href="/m/shop.php">Browse the shop</a>
    </div>

  </div>
  <p style="padding-bottom:60px"><a href="/m/logout.php" style="color:var(--muted)">Sign out</a></p>
</div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
