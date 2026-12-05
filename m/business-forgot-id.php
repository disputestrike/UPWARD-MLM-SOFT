<?php
declare(strict_types=1);
/*
 * Forgot your member ID? Enter the email on your account; we email every Brand Partner ID registered to
 * that address (some people have more than one, and some old accounts share an address). The page
 * answers the same way whether or not the address is known, so it cannot be used to find out who is a
 * partner. The IDs go only to the inbox on file.
 */
$PTITLE = 'Find your member ID';
$ACTIVE = 'business';
require_once __DIR__.'/inc/person_auth.php';
$sent = false; $error = '';
/* no program wording outside a program country (#79); no "check your inbox" while no email can be sent (#15) */
$program = function_exists('mlm_shown') && mlm_shown();
if (!$program) header('X-Robots-Tag: noindex');
$mailOk = function_exists('mail_can_send') && mail_can_send();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter the email address on your account.';
    elseif (!rate_limit(rate_key('business-forgot-id'), 4, 3600)) $error = 'Too many requests. Please wait an hour, or contact support.';
    else {
        {
            $rows = $mailOk ? business_member_ids_for_email($email) : [];
            if ($rows) {
                $one = count($rows) === 1;
                $lines = array_map(static fn($r) => email_mono((string)$r['member_id']).(trim((string)$r['display_name']) !== '' ? ' ('.esc(notify_first_name((string)$r['display_name'])).')' : ''), $rows);
                $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
                notify_send($email, (string)$rows[0]['display_name'], 'account_member_ids', 'Your Upward member ID',
                    $one ? 'Your member ID' : 'Your member IDs', [],
                    ['label' => 'Go to sign in', 'url' => $base.'/m/business-login.php'], 'memberids:'.hash('sha256', $email).':'.date('YmdH'),
                    ['preheader' => $one ? 'The member ID linked to this email.' : 'The member IDs linked to this email.', 'blocks' => [
                        eui_p($one ? 'Here is the member ID linked to this email:' : 'Here are the member IDs linked to this email:'),
                        eui_p(implode('<br>', $lines)),
                        eui_p('Use '.($one ? 'it' : 'one').' with your password to sign in to the Business Center. If you have not set a password yet, or forgot it, use the link on the sign-in page and we will email you a new one. If you did not ask for this, you can ignore this email.'),
                    ]]);
            }
        }
        $sent = true;
    }
}
require_once __DIR__.'/inc/header.php';
?>
<section class="auth-section"><div class="auth-wrap"><div class="auth-card">
<?php if ($sent && !$mailOk): ?>
  <h1>Find your member ID</h1>
  <p class="sub"><?= mail_unavailable_notice() ?></p>
  <a class="btn" href="/m/business-login.php">Back to sign in</a>
<?php elseif ($sent): ?>
  <h1>Check your inbox</h1>
  <p class="sub">If that address is on <?= $program ? 'a Brand Partner account' : 'an account' ?>, we have emailed the member ID(s) on it. It can take a minute. Look in spam or promotions too.</p>
  <a class="btn" href="/m/business-login.php">Back to sign in</a>
<?php else: ?>
  <div class="eyebrow"><?= $program ? 'Brand Partners' : 'Members' ?></div><h1>Find your member ID</h1>
  <p class="sub">Enter the email address on your account and we will email you your member ID.</p>
  <?php if ($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <?php if (!$mailOk): ?><div class="auth-alert"><?= mail_unavailable_notice() ?></div><?php endif; ?>
  <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
    <div class="field"><label for="fid-email">Email on your account</label><input id="fid-email" name="email" type="email" autocomplete="email" required autofocus></div>
    <button class="btn" type="submit">Email me my member ID</button>
  </form>
  <p class="auth-meta"><a href="/m/business-login.php">Back to sign in</a> &middot; <a href="/m/contact.php">Still stuck? Contact us</a></p>
<?php endif; ?>
</div></div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
