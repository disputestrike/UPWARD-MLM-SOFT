<?php
declare(strict_types=1);
$PTITLE = 'Activate Business Access';
$ACTIVE = 'business';
require_once __DIR__.'/inc/person_auth.php';
$token = strtolower(trim((string)($_GET['t'] ?? $_POST['t'] ?? '')));
$sent = false; $done = false; $error = '';
/* Outside a program country the page carries no program wording (go-live audit 2026-11-12, #79). While the site
   cannot send email no link is issued and the page says so, in place of "check your inbox" (#15). */
$program = function_exists('mlm_shown') && mlm_shown();
if (!$program) header('X-Robots-Tag: noindex');
$mailOk = function_exists('mail_can_send') && mail_can_send();
$tokenDead = ($token !== '' && $_SERVER['REQUEST_METHOD'] !== 'POST' && !business_claim_token_valid($token));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token !== '') {
  if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
  elseif ((string)($_POST['password'] ?? '') !== (string)($_POST['confirm'] ?? '')) $error = 'The passwords do not match.';
  elseif (empty($_POST['agree'])) $error = 'Please read and accept the Brand Partner Agreement.';
  else { [$done,$error] = business_claim_complete($token, (string)($_POST['password'] ?? '')); if($done){ $p = business_current_person(); if ($p && ($db = db())) bp_agreement_record($db, (string)$p['person_ref'], (string)$p['legacy_distributor_id']); header('Location: /m/distributor.php?welcome=1');exit;} }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
  elseif (!rate_limit(rate_key('business-claim'), 4, 3600)) $error = 'Too many requests. Please wait before retrying.';
  else { if ($mailOk) business_claim_request((string)($_POST['member_id'] ?? ''), (string)($_POST['email'] ?? '')); $sent = true; }
}
require_once __DIR__.'/inc/header.php';
?>
<section class="auth-section"><div class="auth-wrap"><div class="auth-card">
<?php if($tokenDead): ?>
  <div class="eyebrow"><?= $program ? 'Existing Brand Partners' : 'Existing members' ?></div><h1>This link has expired</h1>
  <p class="sub">A setup link works once and lasts a limited time. Ask for a new one and we will email it to the address on your account.</p>
  <a class="btn" href="/m/business-claim.php">Get a new link</a> <a class="btn btn-out" href="/m/business-login.php">Back to sign in</a>
<?php elseif($token!==''): ?>
  <div class="eyebrow">Verified activation</div><h1>Create secure access</h1><p class="sub">Choose a new password. Your legacy password is never copied or accepted.</p>
  <?php if($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="t" value="<?= esc($token) ?>">
    <div class="field"><label for="claim-password">New password</label><input id="claim-password" name="password" type="password" minlength="12" autocomplete="new-password" required></div>
    <div class="field"><label for="claim-confirm">Confirm password</label><input id="claim-confirm" name="confirm" type="password" minlength="12" autocomplete="new-password" required></div>
    <label style="display:flex;gap:.6rem;align-items:flex-start;margin:0 0 14px;font-weight:400"><input type="checkbox" name="agree" value="1" required style="margin-top:.25rem"> <span>I have read and accept the <a href="/m/legal.php?doc=partner-agreement" target="_blank" rel="noopener">Brand Partner Agreement</a>.</span></label>
    <button class="btn" type="submit">Activate Business Center</button>
  </form>
<?php elseif($sent && !$mailOk): ?>
  <h1>Set your password</h1><p class="sub"><?= mail_unavailable_notice() ?></p><a class="btn" href="/m/business-login.php">Back to sign in</a>
<?php elseif($sent): ?>
  <h1>Check your inbox</h1><p class="sub">If the member ID and email match an existing <?= $program ? 'Brand Partner' : 'account' ?>, a one-hour activation link is on its way.</p><a class="btn" href="/m/business-login.php">Back to sign in</a>
<?php else: ?>
  <div class="eyebrow"><?= $program ? 'Existing Brand Partners' : 'Existing members' ?></div><h1>Activate Business Center</h1><p class="sub">First time since the move? Enter your original member ID and the email on your account, and we email you a link to set your password.</p>
  <?php if($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <?php if (!$mailOk): ?><div class="auth-alert"><?= mail_unavailable_notice() ?></div><?php endif; ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="field"><label for="claim-member-id">Original member ID</label><input id="claim-member-id" name="member_id" required autofocus></div>
    <div class="field"><label for="claim-email">Email on the account</label><input id="claim-email" name="email" type="email" autocomplete="email" required></div>
    <button class="btn" type="submit">Send secure activation link</button>
    <p class="auth-meta" style="margin-top:.8rem"><a href="/m/business-forgot-id.php">I do not know my member ID</a></p>
  </form>
<?php endif; ?>
</div><aside class="auth-aside"><div class="eyebrow">No destructive merge</div><h2>Your account stays yours.</h2><ul><li><span class="ck">&#10003;</span> Email ownership is verified</li><li><span class="ck">&#10003;</span> <?= $program ? 'Customer and Brand Partner profiles are not silently combined' : 'Your shop account and your member account stay separate' ?></li><li><span class="ck">&#10003;</span> Original member ID and tree position remain unchanged</li></ul></aside></div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
