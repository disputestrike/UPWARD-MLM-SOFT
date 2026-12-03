<?php
$PTITLE = 'Reset Password';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/mailer.php';
$done = false; $err = '';
/* while the site cannot send email no reset link is issued, and the page says so in place of "check your inbox"
   (go-live audit 2026-11-12, #15) */
$mailOk = function_exists('mail_can_send') && mail_can_send();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $err = 'Your session expired. Please try again.'; }
  else {
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $err = 'Please enter a valid email address.'; }
    elseif (!rate_limit(rate_key('forgot'), 5, 3600)) { $err = 'Too many requests. Please wait a while, then try again.'; }
    else {
      $l = mailer_db();
      /* a lookup that cannot run sends nothing, and the page answers as it always does (it never says whether an
         account exists) instead of stopping with an error */
      $st = $l ? @mysqli_prepare($l, "select first_name from guest_registration where email=? limit 1") : false;
      $row = null;
      if ($st) { mysqli_stmt_bind_param($st, 's', $email); if (@mysqli_stmt_execute($st)) $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null; }
      if ($row && $mailOk) {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $exp = date('Y-m-d H:i:s', time() + 3600);
        $invalidate = mysqli_prepare($l, "update m_pw_resets set used=1 where email=? and used=0");
        if ($invalidate) { mysqli_stmt_bind_param($invalidate, 's', $email); @mysqli_stmt_execute($invalidate); }
        $ins = mysqli_prepare($l, "insert into m_pw_resets (email,token,expires_at) values (?,?,?)");
        mysqli_stmt_bind_param($ins, 'sss', $email, $tokenHash, $exp); @mysqli_stmt_execute($ins);
        queue_password_reset($email, $row['first_name'], app_url().'/m/reset.php?t='.$token);
      }
      $done = true; // always succeed (do not reveal whether the email exists)
    }
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section><div class="auth-wrap">
  <div class="auth-card">
    <?php if ($done && !$mailOk): ?>
      <h1>Reset your password</h1>
      <p class="sub"><?= mail_unavailable_notice() ?></p>
      <a class="btn" style="width:100%;justify-content:center" href="/m/login.php">Back to sign in</a>
    <?php elseif ($done): ?>
      <h1>Check your inbox</h1>
      <p class="sub">If an account exists for that email, we just sent a link to reset your password. It expires in one hour.</p>
      <a class="btn" style="width:100%;justify-content:center" href="/m/login.php">Back to sign in</a>
    <?php else: ?>
      <h1>Reset your password</h1>
      <p class="sub">Enter your email and we will send you a secure link to choose a new one.</p>
      <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
      <?php if (!$mailOk): ?><div class="auth-alert"><?= mail_unavailable_notice() ?></div><?php endif; ?>
      <form method="post" action="/m/forgot.php">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="field"><label for="forgotEmail">Email</label><input id="forgotEmail" name="email" type="email" autocomplete="email" required autofocus></div>
        <button class="btn" type="submit">Send reset link</button>
      </form>
      <p class="auth-meta"><a href="/m/login.php">Back to sign in</a></p>
    <?php endif; ?>
  </div>
  <aside class="auth-aside">
    <div class="eyebrow">Secure by design</div>
    <h2>We will never email your password.</h2>
    <ul>
      <li><span class="ck">&#10003;</span> Reset links are single-use and expire in 1 hour</li>
      <li><span class="ck">&#10003;</span> Passwords are stored hashed with bcrypt &mdash; never in plain text</li>
      <li><span class="ck">&#10003;</span> We never reveal whether an email is registered</li>
    </ul>
  </aside>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
