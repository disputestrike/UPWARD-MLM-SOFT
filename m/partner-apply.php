<?php
$PTITLE = 'Apply to Upward Partners';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/partners.php';
require_login('/m/partner-apply.php');
$user = current_user();
$profile = $user ? partner_application_for_user($user['user_id'] ?? '') : null;
/* no partner program pages outside program countries; someone who already applied still sees their application (audit 2026-11-12, #79) */
if (!$profile && !mlm_shown()) { header('X-Robots-Tag: noindex'); header('Location: /m/shop.php', true, 302); exit; }
$applicationsOpen = partner_applications_enabled();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!$applicationsOpen) {
    $error = 'Partner applications are not open.';
  } elseif (!csrf_ok($_POST['csrf'] ?? '')) {
    $error = 'Your session expired. Please retry.';
  } elseif (!rate_limit(rate_key('partner-application'), 3, 86400)) {
    $error = 'An application was recently submitted. Please wait before trying again.';
  } elseif (($_POST['terms_accept'] ?? '') !== '1' || ($_POST['disclosure_accept'] ?? '') !== '1') {
    $error = 'You must accept both the current partner terms and disclosure policy.';
  } else {
    $applied = partner_apply((string)($user['user_id'] ?? ''), (string)($user['email'] ?? ''));
    if ($applied) {
      $profile = $applied;
      $message = 'Application recorded. Partner attribution stays inactive until written review and approval.';
    } else {
      $error = 'The application could not be recorded.';
    }
  }
}

require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / Partners</div><h1>Upward partner application</h1></div></div>
<section><div class="wrap" style="max-width:760px">
  <?php if ($message): ?><div class="auth-alert" style="background:#edf6ee;color:#15573e;border-color:#bfe0c8"><?= esc($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <div class="acct-card">
    <p class="eyebrow">Approval only</p>
    <h2 class="h2" style="font-size:2rem">Disclosure comes before attribution.</h2>
    <p style="color:var(--muted);line-height:1.7">A customer account, legacy distributor record, or sponsor relationship does not create a commission entitlement. Applications use the current legal versions, and every approval is recorded by a named operator.</p>
    <?php if ($profile): ?>
      <div class="acct-row" style="margin-top:1rem"><span>Application</span><b><?= esc(ucfirst((string)$profile['status'])) ?></b></div>
      <div class="acct-row"><span>Terms version</span><b><?= esc($profile['terms_version']) ?></b></div>
      <div class="acct-row"><span>Disclosure version</span><b><?= esc($profile['disclosure_version']) ?></b></div>
      <?php if ($profile['status'] === 'approved'): ?><a class="btn btn-teal" href="/m/refer.php" style="margin-top:1rem">Open partner account</a><?php endif; ?>
    <?php elseif (!$applicationsOpen): ?>
      <p style="margin-top:1rem"><b>Applications are currently closed.</b> Upward will open them only after the partner agreement, disclosure policy, economics, tax, and operating controls are approved.</p>
    <?php else: ?>
      <form method="post" action="/m/partner-apply.php" style="display:grid;gap:1rem;margin-top:1.2rem">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <label style="display:flex;gap:.65rem;align-items:flex-start"><input type="checkbox" name="terms_accept" value="1" required><span>I have read and accept partner terms <b><?= esc(partner_terms_version()) ?></b>, including eligibility, reversals, suspension, and prohibited conduct. <a href="/m/legal.php?doc=terms">Read terms</a>.</span></label>
        <label style="display:flex;gap:.65rem;align-items:flex-start"><input type="checkbox" name="disclosure_accept" value="1" required><span>I have read and accept disclosure policy <b><?= esc(partner_disclosure_version()) ?></b> and will clearly disclose my Upward relationship. <a href="/m/legal.php?doc=partner-disclosure">Read disclosure policy</a>.</span></label>
        <button class="btn btn-teal" type="submit">Submit for review</button>
      </form>
    <?php endif; ?>
  </div>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
