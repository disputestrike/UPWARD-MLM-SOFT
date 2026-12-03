<?php
declare(strict_types=1);
/* The Brand Partner Agreement: read it, tick the box, carry on. Shown once per version. */
$PTITLE = 'Brand Partner Agreement';
$ACTIVE = 'business';
require_once __DIR__.'/inc/person_auth.php';
require_once __DIR__.'/inc/content.php';
business_require_login();
$person = business_current_person();
$db = db();
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '/m/distributor.php');
if (!preg_match('~^/m/[A-Za-z0-9_./?&=%-]*$~', $next) || str_contains($next, 'business-agreement')) $next = '/m/distributor.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif (empty($_POST['accept'])) $error = 'Check the box to accept the agreement.';
    elseif (!bp_agreement_record($db, (string)$person['person_ref'], (string)$person['legacy_distributor_id'])) $error = 'Your acceptance could not be saved. Please try again.';
    else { header('Location: '.$next, true, 303); exit; }
}
$page = content_page_or_builtin('partner-agreement');
$accepted = bp_agreement_accepted($db, (string)$person['person_ref']);
require_once __DIR__.'/inc/header.php';
?>
<section><div class="wrap" style="max-width:820px">
  <div class="crumb"><a href="/m/distributor.php">Business Center</a> / Agreement</div>
  <h1>Brand Partner Agreement</h1>
  <p class="sub">Version <?= esc(bp_agreement_version()) ?>. <?= $accepted ? 'You have accepted this version.' : 'Please read it and accept it to continue to your Business Center.' ?></p>
  <?php if ($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <div class="legal-body" style="border:1px solid var(--line);border-radius:14px;padding:18px 22px;max-height:60vh;overflow:auto;margin:14px 0">
    <?= $page ? $page['body_html'] : '<p>The agreement text has not been published yet. Please contact support.</p>' ?>
  </div>
  <?php if (!$accepted): ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="next" value="<?= esc($next) ?>">
    <label style="display:flex;gap:.6rem;align-items:flex-start;margin:0 0 14px"><input type="checkbox" name="accept" value="1" required style="margin-top:.25rem"> <span>I have read the Brand Partner Agreement and I accept it, including the rules on product claims, earnings claims and disclosure.</span></label>
    <button class="btn" type="submit">Accept and continue</button>
  </form>
  <?php else: ?>
  <a class="btn" href="<?= esc($next) ?>">Back to the Business Center</a>
  <?php endif; ?>
</div></section>
<?= content_body_css() ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
