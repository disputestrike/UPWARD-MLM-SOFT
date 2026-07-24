<?php
/* Admin login. ADMIN_PASSWORD_HASH must contain a password_hash() output. */
require_once __DIR__.'/inc.php';

if (!empty($_SESSION['m_admin'])) { header('Location: /m/admin/dashboard.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $err = 'Your session expired. Please try again.';
  } elseif (!admin_password_configured()) {
    http_response_code(503);
    $err = 'Admin access is not configured.';
  } elseif (!rate_limit(rate_key('admin-login'), 5, 900)) {
    http_response_code(429);
    $err = 'Too many attempts. Please wait and try again.';
  } else {
    $pass = (string)($_POST['pass'] ?? '');
    if ($pass !== '' && admin_password_verify($pass)) {
      session_regenerate_id(true);
      $_SESSION['m_admin'] = true;
      $_SESSION['m_admin_authenticated_at'] = time();
      $_SESSION['m_admin_last_seen'] = time();
      header('Location: /m/admin/dashboard.php'); exit;
    }
    $err = 'Incorrect password.';
  }
}
$csrf = csrf_token();
if (!admin_password_configured() && $err === '') {
  http_response_code(503);
  $err = 'Admin access is not configured.';
}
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
