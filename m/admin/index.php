<?php
/* Admin login. Already authenticated -> straight to dashboard.
   POST 'pass' compared with hash_equals against ADMIN_PASS (env) or dev default. */
require_once __DIR__.'/inc.php';

if (!empty($_SESSION['m_admin'])) { header('Location: /m/admin/dashboard.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $err = 'Your session expired. Please try again.';
  } else {
    $pass = (string)($_POST['pass'] ?? '');
    if ($pass !== '' && hash_equals(admin_pass(), $pass)) {
      session_regenerate_id(true);
      $_SESSION['m_admin'] = true;
      header('Location: /m/admin/dashboard.php'); exit;
    }
    $err = 'Incorrect password.';
  }
}
$csrf = csrf_token();
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · Upward Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/m/inc/theme.css?v=<?= @filemtime(__DIR__.'/../inc/theme.css') ?>">
</head><body class="adm adm-login">
<div class="adm-login-wrap">
  <div class="adm-login-card">
    <div class="adm-login-brand"><span class="adm-mark">▲</span> UPWARD <small>Admin</small></div>
    <h1>Sign in</h1>
    <p class="adm-login-sub">Staff access only. This area is for managing the Upward store.</p>
    <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
    <form method="post" action="/m/admin/index.php" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
      <label class="field">
        <span>Admin password</span>
        <input type="password" name="pass" autofocus required>
      </label>
      <button class="btn" type="submit">Sign in</button>
    </form>
    <a class="adm-login-back" href="/m/index.php">← Back to storefront</a>
  </div>
</div>
</body></html>
