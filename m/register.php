<?php
$PTITLE = 'Create Account';
require __DIR__.'/inc/auth.php';
public_storefront_guard();
@include __DIR__.'/inc/mailer.php';   // for queue_welcome() once the mailer exists
require_once __DIR__.'/inc/partners.php';
if (logged_in()) { header('Location: /m/account.php'); exit; }

$err = '';
$d = ['first_name'=>'', 'last_name'=>'', 'email'=>'', 'phone'=>''];
$refCandidate = $_GET['ref'] ?? ($_POST['ref'] ?? '');
$refProfile = partner_profile_for_candidate($refCandidate);
$ref = '';
if ($refProfile && partner_capture_referral($refCandidate)) $ref = $refProfile['user_id'];
$next = $_GET['next'] ?? '';
$nextOk = preg_match('~^/m/[A-Za-z0-9_./?=&%-]*$~', $next) ? $next : '';
$nextQ = $nextOk ? ('?next='.urlencode($nextOk)) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $err = 'Your session expired. Please try again.';
  } elseif (!rate_limit(rate_key('register'), 8, 3600)) {
    $err = 'Too many sign-up attempts. Please wait a bit and try again.';
  } else {
    $d = [
      'first_name' => $_POST['first_name'] ?? '',
      'last_name'  => $_POST['last_name'] ?? '',
      'email'      => $_POST['email'] ?? '',
      'phone'      => $_POST['phone'] ?? '',
      'password'   => $_POST['password'] ?? '',
      'dob'        => $_POST['dob'] ?? '',
      'ref'        => $ref,
    ];
    list($ok, $msg) = auth_register($d);
    if ($ok) {
      $marketing = !empty($_POST['marketing']);
      if (function_exists('consent_record')) @consent_record($d['email'], $marketing, 'register');
      if ($marketing && function_exists('queue_welcome')) @queue_welcome($d['email'], $d['first_name'], 'register');
      if (function_exists('queue_verify')) @queue_verify($d['email'], $d['first_name']);
      $to = !empty($_SESSION['mcart']) ? '/m/cart.php' : ($nextOk ?: '/m/account.php?welcome=1');
      header('Location: '.$to); exit;
    }
    $err = $msg;
  }
}
require __DIR__.'/inc/header.php';
?>
<section><div class="auth-wrap">
  <div class="auth-card">
    <h1>Create your account</h1>
    <p class="sub">Create an Upward account to save your details and manage eligible orders.</p>
    <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
    <form method="post" action="/m/register.php<?= $nextQ ?>">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <?php if ($ref): ?><input type="hidden" name="ref" value="<?= esc($ref) ?>"><?php endif; ?>
      <div class="field-row">
        <div class="field"><label>First name</label><input name="first_name" type="text" autocomplete="given-name" value="<?= esc($d['first_name']) ?>"></div>
        <div class="field"><label>Last name</label><input name="last_name" type="text" autocomplete="family-name" value="<?= esc($d['last_name']) ?>"></div>
      </div>
      <div class="field"><label>Email</label><input name="email" type="email" autocomplete="email" value="<?= esc($d['email']) ?>" required></div>
      <div class="field"><label>Phone <span style="color:var(--muted);font-weight:400">(optional)</span></label><input name="phone" type="tel" autocomplete="tel" value="<?= esc($d['phone']) ?>"></div>
      <div class="field"><label>Password</label><input name="password" type="password" autocomplete="new-password" minlength="12" required>
        <span style="font-size:.76rem;color:var(--muted)">At least 12 characters.</span></div>
      <div class="field"><label>Birthday <span style="color:var(--muted);font-weight:400">(optional)</span></label><input name="dob" type="date" max="<?= date('Y-m-d') ?>"></div>
      <label style="display:flex;align-items:flex-start;gap:.5rem;margin:.2rem 0 1rem;font-size:.85rem;color:var(--muted);cursor:pointer">
        <input type="checkbox" name="marketing" value="1" style="margin-top:.2rem"> Email me Upward news and routine guidance. I can unsubscribe anytime.</label>
      <button class="btn" type="submit">Create account</button>
    </form>
    <p class="auth-meta">Already have an account? <a href="/m/login.php<?= $nextQ ?>">Sign in &rarr;</a></p>
    <p class="auth-fine">By creating an account you agree to our Terms &amp; Privacy Policy. These statements have not been evaluated by the FDA. Products are not intended to diagnose, treat, cure, or prevent any disease.</p>
  </div>
  <aside class="auth-aside">
    <div class="eyebrow"><?= $ref ? 'You were referred by an approved partner' : 'Why create an account' ?></div>
    <h2><?= $ref ? 'Welcome to Upward.' : 'Keep your Upward details together.' ?></h2>
    <ul>
      <li><span class="ck">&#10003;</span> Save account and contact details</li>
      <li><span class="ck">&#10003;</span> Review eligible order history</li>
      <li><span class="ck">&#10003;</span> Receive essential account updates</li>
      <li><span class="ck">&#10003;</span> Choose marketing email separately</li>
    </ul>
  </aside>
</div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
