<?php
/* Email verification confirm page (double opt-in). /m/verify.php?e=email&t=token */
$PTITLE = 'Verify Email';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/mailer.php';
$e = strtolower(trim($_GET['e'] ?? '')); $t = trim($_GET['t'] ?? ''); $ok = false;
$l = db();
if ($l && $e !== '' && $t !== '') {
  $st = mysqli_prepare($l, "SELECT token FROM m_email_verify WHERE email=? LIMIT 1");
  if ($st) { mysqli_stmt_bind_param($st, 's', $e); mysqli_stmt_execute($st);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if ($row && hash_equals((string)$row['token'], $t)) {
      $up = mysqli_prepare($l, "UPDATE m_email_verify SET verified=1, verified_at=NOW() WHERE email=?");
      mysqli_stmt_bind_param($up, 's', $e); @mysqli_stmt_execute($up); $ok = true;
    }
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section><div class="wrap empty" style="padding:80px 20px;text-align:center;max-width:540px;margin:0 auto">
  <?php if ($ok): ?>
    <div style="width:64px;height:64px;border-radius:50%;background:var(--forest);color:#fff;display:grid;place-items:center;font-size:1.8rem;margin:0 auto 1.2rem">&#10003;</div>
    <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">Email verified!</h1>
    <p style="color:var(--muted);margin:.6rem 0 1.4rem">Thanks &mdash; your email is confirmed. You're all set to shop, subscribe, and earn rewards.</p>
    <a class="btn" href="<?= logged_in() ? '/m/account.php' : '/m/shop.php' ?>">Continue</a>
  <?php else: ?>
    <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">Link expired or invalid</h1>
    <p style="color:var(--muted);margin:.6rem 0 1.4rem">That verification link didn't work or has already been used. Sign in and we'll send a fresh one.</p>
    <a class="btn btn-out" href="/m/login.php">Sign in</a>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
