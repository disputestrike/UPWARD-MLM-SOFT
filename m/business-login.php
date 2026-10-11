<?php
declare(strict_types=1);
$PTITLE = 'Business Center Sign In';
$ACTIVE = 'business';
require_once __DIR__.'/inc/person_auth.php';
if (business_current_person()) { header('Location: /m/distributor.php'); exit; }
$error = ''; $setup = null; $setupSent = null; $login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $login = trim((string)($_POST['login'] ?? ''));
  if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
  elseif (($_POST['action'] ?? '') === 'setup') {
    /* One click: the setup link goes to the email already on the account. */
    $setup = business_needs_setup($login);
    if (!rate_limit(rate_key('business-setup'), 4, 3600)) $error = 'Too many setup emails were requested. Please wait an hour, or contact support.';
    elseif ($setup && $setup['email'] !== '') $setupSent = business_setup_send($setup['member_id']);
    else $error = 'We could not send a setup link for that account. Please contact support.';
  }
  elseif (!rate_limit(rate_key('business-login'), 12, 900)) $error = 'Too many attempts. Please wait before retrying.';
  else {
    [$ok,$message] = business_login($login, (string)($_POST['password'] ?? ''));
    if ($ok) { header('Location: /m/distributor.php'); exit; }
    /* A member carried over from the original system who has not set a new password yet gets
       told why, instead of a bare "incorrect password". */
    $setup = business_needs_setup($login);
    if (!$setup) $error = $message;
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section class="auth-section"><div class="auth-wrap"><div class="auth-card">
  <div class="eyebrow">Brand Partner access</div><h1>Upward Business Center</h1>
  <p class="sub">Your team, volume, rank, commissions, orders, and payout-ready balance in one place.</p>
  <?php if($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <?php if ($setupSent === true): ?>
    <div class="auth-setup ok" role="status"><b>Check your email.</b> We sent a setup link to <?= esc($setup['email_masked']) ?>. It works for one hour. Look in spam or promotions if you don't see it in a minute.</div>
  <?php elseif ($setupSent === false): ?>
    <div class="auth-alert">The setup email could not be sent just now. Please try again in a few minutes, or contact support.</div>
  <?php elseif ($setup): ?>
    <div class="auth-setup" role="status">
      <b>Welcome to the new Business Center<?= $setup['member_id'] !== '' ? ', '.esc($setup['member_id']) : '' ?>.</b>
      Your team, ranks and history are here. For your security, passwords from the old system don't carry over, so set a new one first.
      <?php if ($setup['email'] !== ''): ?>
        <form method="post" style="margin-top:.7rem"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="setup"><input type="hidden" name="login" value="<?= esc($setup['member_id']) ?>">
          <button class="btn" type="submit">Email a setup link to <?= esc($setup['email_masked']) ?></button></form>
      <?php else: ?>
        <p style="margin:.5rem 0 0">There is no email on this account. Please <a href="/m/contact.php">contact support</a> to get access.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="field"><label for="business-login">Member ID or email</label><input id="business-login" name="login" value="<?= esc($login) ?>" autocomplete="username" required<?= $login === '' ? ' autofocus' : '' ?>></div>
    <div class="field"><label for="business-password">Password</label><input id="business-password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn" type="submit">Sign in to Business Center</button>
  </form>
  <p class="auth-meta"><a href="/m/business-claim.php">Forgot your password, or first time on the new Business Center?</a><br><a href="/m/business-forgot-id.php">Forgot your member ID?</a></p>
  <style>.auth-setup{border:1px solid var(--line);border-left:5px solid var(--gold);border-radius:12px;padding:.9rem 1rem;margin:0 0 1rem;background:#fff;line-height:1.5}.auth-setup.ok{border-left-color:var(--gold);background:var(--t-gold)}.auth-setup .btn{width:100%;justify-content:center}</style>
</div><aside class="auth-aside"><?= people_photo_html('partners', 'A Brand Partner on a call at a cafe', 'people-photo') ?><div class="eyebrow">Your original structure</div><h2>Preserved. Modernized. Auditable.</h2><ul>
  <li><span class="ck">&#10003;</span> Sponsor genealogy and binary placement</li>
  <li><span class="ck">&#10003;</span> Historical orders, PV/BV, ranks, wallets, and closes</li>
  <li><span class="ck">&#10003;</span> New immutable weekly statements and refund protection</li>
</ul></aside></div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
