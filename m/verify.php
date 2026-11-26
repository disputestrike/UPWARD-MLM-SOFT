<?php
/* Email verification confirm page (double opt-in). /m/verify.php?e=email&t=token */
$PTITLE = 'Verify Email';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/mailer.php';
$e = strtolower(trim($_GET['e'] ?? '')); $t = trim($_GET['t'] ?? ''); $ok = false;
$l = db();
/* A link works once, and for 7 days from when it was sent (go-live audit 2026-11-12, #105). Using it confirms the email and
   clears the token in one statement, so a second click, a forwarded copy or an old email no longer opens anything. */
const VERIFY_LINK_DAYS = 7;
if ($l && $e !== '' && $t !== '') {
  $st = mysqli_prepare($l, "SELECT token, verified, (created_at > NOW() - INTERVAL ".VERIFY_LINK_DAYS." DAY) AS fresh FROM m_email_verify WHERE email=? LIMIT 1");
  if ($st) { mysqli_stmt_bind_param($st, 's', $e); mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if ($row && (string)$row['token'] !== '' && (int)$row['verified'] === 0 && (int)$row['fresh'] === 1 && hash_equals((string)$row['token'], $t)) {
      $up = mysqli_prepare($l, "UPDATE m_email_verify SET verified=1, verified_at=NOW(), token='' WHERE email=? AND token=? AND verified=0");
      if ($up) { mysqli_stmt_bind_param($up, 'ss', $e, $t); $ok = @mysqli_stmt_execute($up) && mysqli_stmt_affected_rows($up) === 1; }
    }
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section><div class="wrap empty" style="text-align:center;max-width:540px;margin:0 auto">
  <?php if ($ok): ?>
    <div style="width:64px;height:64px;border-radius:50%;background:var(--forest);color:#fff;display:grid;place-items:center;font-size:1.8rem;margin:0 auto 1.2rem">&#10003;</div>
    <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">Email verified!</h1>
    <p style="color:var(--muted);margin:.6rem 0 1.4rem">Thank you. Your email is confirmed, and orders placed with it now show in your account.</p>
    <a class="btn" href="<?= logged_in() ? '/m/account.php' : '/m/shop.php' ?>">Continue</a>
  <?php else: ?>
    <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">Link expired or invalid</h1>
    <p style="color:var(--muted);margin:.6rem 0 1.4rem">A confirmation link works once, for <?= VERIFY_LINK_DAYS ?> days. If you have already confirmed your email, you are all set. If not, sign in and choose &ldquo;Send the link again&rdquo; on your account page.</p>
    <a class="btn btn-out" href="/m/login.php">Sign in</a>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
