<?php
$PTITLE = 'Sign In';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/google_signin.php';   /* "Continue with Google" when GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET are set */
if (logged_in()) { header('Location: /m/account.php'); exit; }

$err = ''; $login = $_GET['e'] ?? '';
$next = $_GET['next'] ?? '';
$nextOk = preg_match('~^/m/[A-Za-z0-9_./?=&%-]*$~', $next) ? $next : '';
$nextQ = $nextOk ? ('?next='.urlencode($nextOk)) : '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $err = google_signin_error_message((string)($_GET['google'] ?? ''));   /* a Google sign-in that came back refused */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $err = 'Your session expired. Please try again.';
  } elseif (signin_waiting('login', (string)($_POST['login'] ?? ''))) {
    /* only wrong attempts are counted (12 from one address in 15 minutes, 5 for one login from that address in 5 minutes),
       so a busy office or mobile network is not stopped by people signing in correctly (audit 2026-11-12, #35) */
    $err = 'Too many attempts. Please wait a few minutes, then try again.'; $login = $_POST['login'] ?? '';
  } else {
    list($ok, $msg) = auth_login($_POST['login'] ?? '', $_POST['password'] ?? '');
    if ($ok) {
      /* the bag filled before signing in is saved for the account's address (only with its marketing consent) */
      @include_once __DIR__.'/inc/mailer.php';
      if (function_exists('snapshot_cart_for_user')) @snapshot_cart_for_user((string)$msg);
      $to = $nextOk ?: '/m/account.php';
      if ($nextOk === '' && !empty($_SESSION['mcart'])) $to = '/m/cart.php';
      header('Location: '.$to); exit;
    }
    if ($msg === AUTH_LOGIN_FAILED) signin_failed('login', (string)($_POST['login'] ?? ''));
    $err = $msg; $login = $_POST['login'] ?? '';
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section><div class="auth-wrap">
  <div class="auth-card">
    <h1>Welcome back</h1>
    <p class="sub">Sign in to track your orders and manage your account.</p>
    <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
    <?php if (($google = google_signin_button($nextOk)) !== ''): ?>
      <?= $google ?>
      <div class="auth-or" style="display:flex;align-items:center;gap:.75rem;margin:1rem 0;color:var(--muted);font-size:.82rem"><span style="flex:1;height:1px;background:var(--line)"></span>or sign in with your email<span style="flex:1;height:1px;background:var(--line)"></span></div>
    <?php endif; ?>
    <form method="post" action="/m/login.php<?= $nextQ ?>">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <div class="field"><label for="login">Email or username</label>
        <input id="login" name="login" type="text" autocomplete="username" value="<?= esc($login) ?>" required></div>
      <div class="field"><label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required></div>
      <button class="btn" type="submit">Sign in</button>
    </form>
    <p class="auth-meta"><a href="/m/forgot.php">Forgot your password?</a></p>
    <p class="auth-meta">New to Upward? <a href="/m/register.php<?= $nextQ ?>">Create an account &rarr;</a></p>
    <p class="auth-fine">By signing in you agree to our Terms &amp; Privacy Policy. These statements have not been evaluated by the FDA. Products are not intended to diagnose, treat, cure, or prevent any disease.</p>
  </div>
  <aside class="auth-aside">
    <div class="eyebrow">Members get more</div>
    <h2>Your wellness, on your terms.</h2>
    <ul>
      <?php if (smartship_offered()): ?><li><span class="ck">&#10003;</span> Manage approved recurring orders, notices, and cancellation online<?= (smartship_display_percent() ?? 0) > 0 ? ' · '.esc(number_format(smartship_display_percent(),0)).'% savings' : '' ?></li><?php endif; ?>
      <li><span class="ck">&#10003;</span> Review eligible order history and shipment status</li>
      <li><span class="ck">&#10003;</span> Manage saved account details securely</li>
      <?php if (concierge_enabled()): ?><li><span class="ck">&#10003;</span> Use the approved routine concierge with your saved preferences</li><?php endif; ?>
    </ul>
  </aside>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
