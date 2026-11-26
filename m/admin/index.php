<?php
/* Admin login. ADMIN_PASSWORD_HASH must contain a password_hash() output. */
require_once __DIR__.'/inc.php';

if (!empty($_SESSION['m_admin'])) { header('Location: '.(admin_session_setup_only() ? '/m/admin/admin-users.php' : '/m/admin/dashboard.php')); exit; }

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
  } else {
    /* Wrong attempts are what is counted, never successful sign-ins (go-live audit 2026-11-12, #45):
         - 5 wrong attempts from one network address in 15 minutes, and
         - 8 wrong attempts for one email from that address in 15 minutes. The email counter is keyed on the email AND
           the address, and is skipped when no email is posted, so no counter is shared by every visitor: a stranger
           sending wrong passwords from somewhere else cannot keep the owner out.
       During a wait, a correct password together with a valid authenticator code still signs in. Guessing codes with
       a known password is capped per operator (10 wrong codes in 15 minutes); only someone who already holds the
       password can reach that cap. A password-only sign-in waits the 15 minutes out. */
    $named = admin_operator_auth_requested();
    $pass = (string)($_POST['pass'] ?? '');
    $email = $named ? strtolower(trim((string)($_POST['email'] ?? ''))) : '';
    $addressKey = rate_key('admin-login');
    $emailKey = $email !== '' ? 'admin-login-id:'.substr(hash('sha256', $email.'|'.client_ip()), 0, 48) : '';
    $waiting = rate_limit_blocked($addressKey, 5) || ($emailKey !== '' && rate_limit_blocked($emailKey, 8));
    $operator = null; $legacy = false; $failed = ''; $matchId = '';
    if ($named) {
      $match = admin_operator_password_match($email, $pass);
      if (!$match) $failed = 'wrong email or password';
      else {
        $matchId = (string)$match['id'];
        if (!admin_operator_code_required($match)) {
          if (!$waiting) $operator = admin_operator_finish($match, false);
        } else {
          $codeKey = 'admin-code-fail:'.substr(hash('sha256', (string)$match['source'].'|'.$matchId), 0, 48);
          if (rate_limit_blocked($codeKey, 10)) $waiting = true;
          elseif (admin_operator_code_ok($match, $_POST['mfa_code'] ?? '')) $operator = admin_operator_finish($match, true);
          else { rate_limit($codeKey, 10, 900); $failed = 'wrong authenticator code'; }
        }
      }
    } elseif (!$waiting) {
      $legacy = $pass !== '' && admin_password_verify($pass);
      if (!$legacy) $failed = 'wrong password';
    }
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
        $_SESSION['m_admin_mfa'] = !empty($operator['mfa']);
      } else {
        unset($_SESSION['m_admin_operator_id'], $_SESSION['m_admin_email']);
        $_SESSION['m_admin_role'] = 'legacy';
        $_SESSION['m_admin_mfa'] = false;
      }
      admin_signin_audit('signin', $operator ? (string)$operator['id'] : 'legacy-admin', ['email' => $operator ? $operator['email'] : '', 'with' => !empty($operator['mfa']) ? 'password and authenticator code' : 'password only']);
      header('Location: '.(admin_session_setup_only() ? '/m/admin/admin-users.php' : '/m/admin/dashboard.php')); exit;
    }
    if ($waiting) {
      http_response_code(429);
      $err = 'Too many attempts. Please wait and try again.';
    } else {
      rate_limit($addressKey, 5, 900);
      if ($emailKey !== '') rate_limit($emailKey, 8, 900);
      admin_signin_audit('signin_failed', $matchId, ['email' => $email, 'why' => $failed]);
      $err = 'Incorrect credentials.';
    }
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
        <span>Authenticator code <small>(six digits from your authenticator app)</small></span>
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
