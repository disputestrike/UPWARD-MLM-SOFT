<?php
$PTITLE = 'Create Account';
require __DIR__.'/inc/auth.php';
public_storefront_guard();
@include __DIR__.'/inc/mailer.php';   // for queue_welcome() once the mailer exists
if (logged_in()) { header('Location: /m/account.php'); exit; }

$err = '';
$d = ['first_name'=>'', 'last_name'=>'', 'email'=>'', 'phone'=>''];
$ref  = $_GET['ref'] ?? ($_POST['ref'] ?? '');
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
    <p class="sub">Join Upward &mdash; unlock Subscribe &amp; Save, rewards, and your personal concierge.</p>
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
        <span style="font-size:.76rem;color:var(--muted)">At least 8 characters.</span></div>
      <div class="field"><label>Birthday <span style="color:var(--muted);font-weight:400">(optional — we&rsquo;ll send a gift)</span></label><input name="dob" type="date" max="2025-12-31"></div>
      <label style="display:flex;align-items:flex-start;gap:.5rem;margin:.2rem 0 1rem;font-size:.85rem;color:var(--muted);cursor:pointer">
        <input type="checkbox" name="marketing" value="1" style="margin-top:.2rem"> Email me wellness tips &amp; exclusive offers. You can unsubscribe anytime.</label>
      <button class="btn" type="submit">Create account</button>
    </form>
    <p class="auth-meta">Already have an account? <a href="/m/login.php<?= $nextQ ?>">Sign in &rarr;</a></p>
    <p class="auth-fine">By creating an account you agree to our Terms &amp; Privacy Policy. These statements have not been evaluated by the FDA. Products are not intended to diagnose, treat, cure, or prevent any disease.</p>
  </div>
  <aside class="auth-aside">
    <div class="eyebrow"><?= $ref ? 'You were referred by a friend' : 'Why create an account' ?></div>
    <h2><?= $ref ? 'Welcome &mdash; your perks are waiting.' : 'A smarter way to feel your best.' ?></h2>
    <ul>
      <li><span class="ck">&#10003;</span> Subscribe &amp; Save 20% &mdash; never run out, skip or cancel anytime</li>
      <li><span class="ck">&#10003;</span> Reorder in one tap &amp; track every shipment</li>
      <li><span class="ck">&#10003;</span> Earn real cash commission on every friend you refer</li>
      <li><span class="ck">&#10003;</span> Honest, personalized guidance from your AI concierge</li>
    </ul>
  </aside>
</div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
