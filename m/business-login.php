<?php
declare(strict_types=1);
$PTITLE = 'Business Center Sign In';
$ACTIVE = 'business';
require_once __DIR__.'/inc/person_auth.php';
if (business_current_person()) { header('Location: /m/distributor.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
  elseif (!rate_limit(rate_key('business-login'), 12, 900)) $error = 'Too many attempts. Please wait before retrying.';
  else {
    [$ok,$message] = business_login((string)($_POST['login'] ?? ''), (string)($_POST['password'] ?? ''));
    if ($ok) { header('Location: /m/distributor.php'); exit; }
    $error = $message;
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section class="auth-section"><div class="auth-wrap"><div class="auth-card">
  <div class="eyebrow">Brand Partner access</div><h1>Upward Business Center</h1>
  <p class="sub">Your team, volume, rank, commissions, orders, and payout-ready balance in one place.</p>
  <?php if($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="field"><label for="business-login">Member ID or email</label><input id="business-login" name="login" autocomplete="username" required autofocus></div>
    <div class="field"><label for="business-password">Password</label><input id="business-password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn" type="submit">Sign in to Business Center</button>
  </form>
  <p class="auth-meta"><a href="/m/business-claim.php">First visit? Securely activate existing member access</a></p>
</div><aside class="auth-aside"><div class="eyebrow">Your original structure</div><h2>Preserved. Modernized. Auditable.</h2><ul>
  <li><span class="ck">&#10003;</span> Sponsor genealogy and binary placement</li>
  <li><span class="ck">&#10003;</span> Historical orders, PV/BV, ranks, wallets, and closes</li>
  <li><span class="ck">&#10003;</span> New immutable weekly statements and refund protection</li>
</ul></aside></div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
