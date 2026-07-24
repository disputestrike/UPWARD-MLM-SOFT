<?php
$PTITLE = 'Sign In';
require __DIR__.'/inc/auth.php';
public_storefront_guard();
if (logged_in()) { header('Location: /m/account.php'); exit; }

$err = ''; $login = $_GET['e'] ?? '';
$next = $_GET['next'] ?? '';
$nextOk = preg_match('~^/m/[A-Za-z0-9_./?=&%-]*$~', $next) ? $next : '';
$nextQ = $nextOk ? ('?next='.urlencode($nextOk)) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $err = 'Your session expired. Please try again.';
  } elseif (!rate_limit(rate_key('login'), 12, 900)) {
    $err = 'Too many attempts. Please wait a few minutes, then try again.';
  } else {
    list($ok, $msg) = auth_login($_POST['login'] ?? '', $_POST['password'] ?? '');
    if ($ok) {
      $to = $nextOk ?: '/m/account.php';
      if (!empty($_SESSION['mcart'])) $to = '/m/cart.php';
      header('Location: '.$to); exit;
    }
    $err = $msg; $login = $_POST['login'] ?? '';
  }
}
require __DIR__.'/inc/header.php';
?>
<section><div class="auth-wrap">
  <div class="auth-card">
    <h1>Welcome back</h1>
    <p class="sub">Sign in to track orders, manage your subscription &amp; rewards.</p>
    <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
    <form method="post" action="/m/login.php<?= $nextQ ?>">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <div class="field"><label>Email or username</label>
        <input name="login" type="text" autocomplete="username" value="<?= esc($login) ?>" required></div>
      <div class="field"><label>Password</label>
        <input name="password" type="password" autocomplete="current-password" required></div>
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
      <li><span class="ck">&#10003;</span> Subscribe &amp; Save 20% on every order &mdash; skip or cancel anytime</li>
      <li><span class="ck">&#10003;</span> Free shipping over $99 and a 30-day money-back guarantee</li>
      <li><span class="ck">&#10003;</span> Refer friends &mdash; earn real cash commission</li>
      <li><span class="ck">&#10003;</span> Your AI concierge remembers what actually works for you</li>
    </ul>
  </aside>
</div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
