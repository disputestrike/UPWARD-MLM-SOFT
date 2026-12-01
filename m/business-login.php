<?php
declare(strict_types=1);
$PTITLE = 'Business Center Sign In';
$ACTIVE = 'business';
require_once __DIR__.'/inc/person_auth.php';
if (business_current_person()) { header('Location: /m/distributor.php'); exit; }
$error = ''; $offerSetup = false; $setupSent = false; $login = '';
/* Outside a program country the page carries no program wording; a carried-over partner can still sign in here. */
$program = function_exists('mlm_shown') && mlm_shown();
if (!$program) header('X-Robots-Tag: noindex');
$mailOk = function_exists('mail_can_send') && mail_can_send();
$supportEmail = function_exists('company_setting') ? company_setting('support_email') : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $login = trim((string)($_POST['login'] ?? ''));
  if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
  elseif (($_POST['action'] ?? '') === 'setup') {
    /* One click: the setup link goes to the email already on the account. The answer is the same whether or not the
       ID or email is known, so the page cannot be used to find out who has an account (audit 2026-11-12, #67). While
       the site cannot send email no link is issued, and the page says so (#15). */
    if (!rate_limit(rate_key('business-setup'), 4, 3600)) $error = 'Too many setup emails were requested. Please wait an hour, or contact support.';
    elseif ($login === '') $error = 'Enter your member ID or email first.';
    else {
      if ($mailOk && ($setup = business_needs_setup($login)) && $setup['email'] !== '') business_setup_send($setup['member_id']);
      $setupSent = true;
    }
  }
  else {
    /* the sign-in limits live in business_login(): wrong attempts only, per address and per member on that address */
    [$ok,$message] = business_login($login, (string)($_POST['password'] ?? ''));
    if ($ok) { header('Location: /m/distributor.php'); exit; }
    /* Every failed sign-in gets the same answer and the same way forward: a member carried over from the original
       system has no password here yet, and is told how to set one. */
    $error = $message; $offerSetup = true;
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section class="auth-section"><div class="auth-wrap"><div class="auth-card">
  <div class="eyebrow"><?= $program ? 'Brand Partner access' : 'Member access' ?></div><h1>Upward Business Center</h1>
  <p class="sub"><?= $program ? 'Your team, volume, rank, commissions, orders, and payout-ready balance in one place.' : 'Sign in with your member ID or email to open your account.' ?></p>
  <?php if($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <?php if (!$mailOk && ($setupSent || $offerSetup)): ?>
    <div class="auth-setup" role="status"><?= mail_unavailable_notice() ?></div>
  <?php elseif ($setupSent): ?>
    <div class="auth-setup ok" role="status"><b>Check your email.</b> If that member ID or email is on an account that has not set a password here yet, we sent a setup link to the email address on the account. It works for one hour. Look in spam or promotions if you don't see it in a minute.<?php if ($supportEmail !== ''): ?> If nothing arrives, write to <a href="mailto:<?= esc($supportEmail) ?>"><?= esc($supportEmail) ?></a>.<?php endif; ?></div>
  <?php elseif ($offerSetup): ?>
    <div class="auth-setup" role="status">
      <b>First time since the move?</b> Passwords from the old site do not carry over, so set a new one first. We email a setup link to the address on your account.
      <form method="post" style="margin-top:.7rem"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="setup"><input type="hidden" name="login" value="<?= esc($login) ?>">
        <button class="btn" type="submit">Set your password</button></form>
    </div>
  <?php endif; ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="field"><label for="business-login">Member ID or email</label><input id="business-login" name="login" value="<?= esc($login) ?>" autocomplete="username" required<?= $login === '' ? ' autofocus' : '' ?>></div>
    <div class="field"><label for="business-password">Password</label><input id="business-password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn" type="submit">Sign in to Business Center</button>
  </form>
  <p class="auth-meta"><a href="/m/business-claim.php"><b>First time since the move? Set your password</b></a><br><a href="/m/business-claim.php">Forgot your password?</a><br><a href="/m/business-forgot-id.php">Forgot your member ID?</a></p>
  <style>.auth-setup{border:1px solid var(--line);border-left:5px solid var(--gold);border-radius:12px;padding:.9rem 1rem;margin:0 0 1rem;background:#fff;line-height:1.5}.auth-setup.ok{border-left-color:var(--gold);background:var(--t-gold)}.auth-setup .btn{width:100%;justify-content:center}</style>
</div><aside class="auth-aside"><?php if ($program): ?><?= people_photo_html('partners', 'A Brand Partner on a call at a cafe', 'people-photo') ?><div class="eyebrow">Your original structure</div><h2>Preserved. Modernized. Auditable.</h2><ul>
  <li><span class="ck">&#10003;</span> Sponsor genealogy and binary placement</li>
  <li><span class="ck">&#10003;</span> Historical orders, PV/BV, ranks, wallets, and closes</li>
  <li><span class="ck">&#10003;</span> New immutable weekly statements and refund protection</li>
</ul><?php else: ?><div class="eyebrow">Your account</div><h2>Your records came with you.</h2><ul>
  <li><span class="ck">&#10003;</span> Your member ID is the same</li>
  <li><span class="ck">&#10003;</span> Your account and order history are kept</li>
  <li><span class="ck">&#10003;</span> You choose a new password the first time you sign in</li>
</ul><?php endif; ?></aside></div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
