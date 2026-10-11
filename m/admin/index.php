<?php
/* Admin login. ADMIN_PASSWORD_HASH must contain a password_hash() output. */
require_once __DIR__.'/inc.php';

if (!empty($_SESSION['m_admin'])) { header('Location: /m/admin/dashboard.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $err = 'Your session expired. Please try again.';
  } elseif (admin_operator_auth_requested() && !admin_operator_auth_configured()) {
    http_response_code(503);
    $err = 'Named operator access is invalid or has no valid operators.';
  } elseif (!admin_operator_auth_requested() && !admin_password_configured()) {
    http_response_code(503);
    $err = 'Admin access is not configured.';
  } elseif (!rate_limit(rate_key('admin-login'), 5, 900) || !rate_limit('admin-login-email:'.substr(hash('sha256', strtolower(trim((string)($_POST['email'] ?? '')))), 0, 32), 8, 900)) {
    http_response_code(429);
    $err = 'Too many attempts. Please wait and try again.';
  } else {
    $pass = (string)($_POST['pass'] ?? '');
    $operator = admin_operator_auth_requested()
      ? admin_operator_verify($_POST['email']??'', $pass, $_POST['mfa_code']??'')
      : null;
    $legacy = !admin_operator_auth_requested() && $pass !== '' && admin_password_verify($pass);
    if ($operator || $legacy) {
      session_regenerate_id(true);
      $_SESSION['m_admin'] = true;
      $_SESSION['m_admin_authenticated_at'] = time();
      $_SESSION['m_admin_last_seen'] = time();
      if ($operator) {
        $_SESSION['m_admin_operator_id'] = $operator['id'];
        $_SESSION['m_admin_role'] = $operator['role'];
        $_SESSION['m_admin_email'] = $operator['email'];
        $_SESSION['m_admin_session_version'] = (int)($operator['session_version']??1);
      } else {
        unset($_SESSION['m_admin_operator_id'], $_SESSION['m_admin_email']);
        $_SESSION['m_admin_role'] = 'legacy';
      }
      header('Location: /m/admin/dashboard.php'); exit;
    }
    $err = 'Incorrect credentials.';
  }
}
$csrf = csrf_token();
if (admin_operator_auth_requested() && !admin_operator_auth_configured() && $err === '') {
  http_response_code(503);
  $err = 'Named operator access is invalid or has no valid operators.';
} elseif (!admin_operator_auth_requested() && !admin_password_configured() && $err === '') {
  http_response_code(503);
  $err = 'Admin access is not configured.';
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · Upward Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:ital,wght@0,400;0,600;0,700;0,800;1,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/m/inc/theme.css?v=<?= @filemtime(__DIR__.'/../inc/theme.css') ?>">
</head><body class="adm adm-login">
<div class="adm-login-wrap">
  <div class="adm-login-card">
    <div class="adm-login-brand"><span class="adm-mark">&#9728;</span> Upward <small>Admin</small></div>
    <h1>Sign in</h1>
    <p class="adm-login-sub">Staff access only. This area is for managing the Upward store.</p>
    <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
    <form method="post" action="/m/admin/index.php" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
      <?php if (admin_operator_auth_requested()): ?>
      <label class="field">
        <span>Operator email</span>
        <input type="email" name="email" autocomplete="username" required>
      </label>
      <label class="field">
        <span>Authenticator code <small>(named database users)</small></span>
        <input type="text" name="mfa_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code">
      </label>
      <?php endif; ?>
      <label class="field">
        <span>Admin password</span>
        <input type="password" name="pass" autocomplete="current-password" autofocus required>
      </label>
      <button class="btn" type="submit">Sign in</button>
    </form>
    <a class="adm-login-back" href="/m/index.php">← Back to storefront</a>
  </div>
</div>
</body></html>
