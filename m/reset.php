<?php
$PTITLE = 'Set a New Password';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/mailer.php';
$l = mailer_db();
$token = (string)($_GET['t'] ?? ($_POST['t'] ?? ''));
$err = ''; $ok = false; $valid = false; $email = '';

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
  $tokenHash = hash('sha256', $token);
  $st = mysqli_prepare($l, "select email, expires_at, used from m_pw_resets where token=? order by id desc limit 1");
  mysqli_stmt_bind_param($st, 's', $tokenHash); mysqli_stmt_execute($st);
  $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if ($r && !$r['used'] && strtotime($r['expires_at']) > time()) { $valid = true; $email = $r['email']; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $err = 'Your session expired. Please try again.'; }
  else {
    $pw = (string)($_POST['password'] ?? '');
    if (strlen($pw) < 12) { $err = 'Please use at least 12 characters.'; }
    else {
      $h = password_hash($pw, PASSWORD_DEFAULT);
      $up = mysqli_prepare($l, "update guest_registration set password=? where email=?");
      mysqli_stmt_bind_param($up, 'ss', $h, $email); @mysqli_stmt_execute($up);
      $us = mysqli_prepare($l, "update m_pw_resets set used=1 where email=?");
      mysqli_stmt_bind_param($us, 's', $email); @mysqli_stmt_execute($us);
      auth_logout();
      $ok = true;
    }
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section><div class="auth-wrap">
  <div class="auth-card">
    <?php if ($ok): ?>
      <h1>Password updated</h1>
      <p class="sub">All set. You can now sign in with your new password.</p>
      <a class="btn" style="width:100%;justify-content:center" href="/m/login.php">Sign in</a>
    <?php elseif (!$valid): ?>
      <h1>Link expired</h1>
      <p class="sub">This reset link is invalid or has expired. Request a fresh one below.</p>
      <a class="btn" style="width:100%;justify-content:center" href="/m/forgot.php">Request a new link</a>
    <?php else: ?>
      <h1>Choose a new password</h1>
      <p class="sub">For <b><?= esc($email) ?></b>. Make it at least 12 characters.</p>
      <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
      <form method="post" action="/m/reset.php">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="t" value="<?= esc($token) ?>">
        <div class="field"><label>New password</label><input name="password" type="password" autocomplete="new-password" minlength="12" required autofocus></div>
        <button class="btn" type="submit">Update password</button>
      </form>
    <?php endif; ?>
  </div>
  <aside class="auth-aside">
    <div class="eyebrow">Almost there</div>
    <h2>One strong password, and you are back in.</h2>
    <ul>
      <li><span class="ck">&#10003;</span> Stored hashed with bcrypt</li>
      <li><span class="ck">&#10003;</span> This link works once, then retires</li>
    </ul>
  </aside>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
