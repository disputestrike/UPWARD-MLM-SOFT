<?php
$PTITLE = 'Create Account';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
@include_once __DIR__.'/inc/mailer.php';   // for queue_welcome() once the mailer exists
require_once __DIR__.'/inc/partners.php';
require_once __DIR__.'/inc/otp.php';
require_once __DIR__.'/inc/track_php.php';   // track_queue_browser_event(): CompleteRegistration after the redirect
require_once __DIR__.'/inc/google_signin.php';   // "Continue with Google" when GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET are set
if (logged_in()) { header('Location: /m/account.php'); exit; }

$err = '';
$info = '';
$otpSent = false;
$d = ['first_name'=>'', 'last_name'=>'', 'email'=>'', 'phone'=>''];
$refCandidate = $_GET['ref'] ?? ($_POST['ref'] ?? '');
$refProfile = partner_profile_for_candidate($refCandidate);
$ref = '';
if ($refProfile && partner_capture_referral($refCandidate)) $ref = $refProfile['user_id'];
$next = $_GET['next'] ?? '';
$nextOk = preg_match('~^/m/[A-Za-z0-9_./?=&%-]*$~', $next) ? $next : '';
$nextQ = $nextOk ? ('?next='.urlencode($nextOk)) : '';
$otpRequired = function_exists('setting') && setting('auth.require_phone_otp', '0') === '1';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $err = google_signin_error_message((string)($_GET['google'] ?? ''));   // a Google sign-in that came back refused

function register_phone_taken(mysqli $db, string $phone): bool {
  $st = mysqli_prepare($db, 'SELECT 1 FROM m_verified_phones WHERE phone=? LIMIT 1');
  if (!$st) return true;
  mysqli_stmt_bind_param($st, 's', $phone);
  mysqli_stmt_execute($st);
  return (bool)mysqli_fetch_row(mysqli_stmt_get_result($st));
}

function register_mark_phone(mysqli $db, string $userId, string $phone, bool $verified): bool {
  if ($phone === '' || $userId === '') return false;
  if ($verified) {
    $ins = mysqli_prepare($db, 'INSERT INTO m_verified_phones (phone,user_id,verified_at) VALUES (?,?,NOW())');
    if (!$ins) return false;
    mysqli_stmt_bind_param($ins, 'ss', $phone, $userId);
    if (!mysqli_stmt_execute($ins)) return false;
    $st = mysqli_prepare($db, 'UPDATE guest_registration SET phone=?,telephone=?,phone_verified_at=NOW() WHERE user_id=?');
    if ($st) { mysqli_stmt_bind_param($st, 'sss', $phone, $phone, $userId); mysqli_stmt_execute($st); }
    return true;
  } else {
    $st = mysqli_prepare($db, 'UPDATE guest_registration SET phone=?,telephone=? WHERE user_id=?');
    if ($st) { mysqli_stmt_bind_param($st, 'sss', $phone, $phone, $userId); mysqli_stmt_execute($st); }
    return true;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [
    'first_name' => $_POST['first_name'] ?? '',
    'last_name'  => $_POST['last_name'] ?? '',
    'email'      => $_POST['email'] ?? '',
    'phone'      => $_POST['phone'] ?? '',
    'password'   => $_POST['password'] ?? '',
    'dob'        => $_POST['dob'] ?? '',
    'ref'        => $ref,
  ];
  $phone = trim((string)$d['phone']) !== '' ? sms_normalize_phone((string)$d['phone']) : '';
  $action = (string)($_POST['action'] ?? 'register');
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $err = 'Your session expired. Please try again.';
  } elseif (!rate_limit(rate_key('register'), 8, 3600)) {
    $err = 'Too many sign-up attempts. Please wait a bit and try again.';
  } elseif ($otpRequired && $phone === '') {
    $err = 'Please enter a valid phone number so we can verify it.';
  } elseif (!$otpRequired && trim((string)$d['phone']) !== '' && $phone === '') {
    $err = 'Please enter a valid phone number or leave it blank.';
  } elseif ($phone !== '' && db() && register_phone_taken(db(), $phone)) {
    $err = 'That phone number is already verified on another account. Please sign in or use a different number.';
  } elseif ($otpRequired && $action === 'send_otp') {
    $l = db();
    if (!$l) $err = 'Service temporarily unavailable. Please try again.';
    elseif (!otp_issue($l, $phone, 'phone_register')) $err = 'We could not send a verification code right now. Please try again shortly.';
    else { $otpSent = true; $info = 'We sent a six-digit code to '.esc($phone).'. Enter it below to create your account.'; $d['phone'] = $phone; }
  } else {
    if ($phone !== '') $d['phone'] = $phone;
    if ($otpRequired) {
      $l = db();
      $code = trim((string)($_POST['otp_code'] ?? ''));
      if (!$l || !otp_verify($l, $phone, 'phone_register', $code)) {
        $err = 'That verification code is incorrect or expired.';
        $otpSent = true;
      }
    }
    if ($err === '') {
    list($ok, $msg) = auth_register($d);
    if ($ok) {
      if ($phone !== '' && ($l = db()) && !register_mark_phone($l, $msg, $phone, $otpRequired)) {
        auth_logout();
        $err = 'That phone number was just verified on another account. Please sign in or use a different number.';
        $otpSent = $otpRequired;
      } else {
      $marketing = !empty($_POST['marketing']);
      if (function_exists('consent_record')) @consent_record($d['email'], $marketing, 'register');
      if ($marketing && function_exists('snapshot_cart_if_known')) @snapshot_cart_if_known($d['email'], (string)$d['first_name']);   /* the bag filled before signing up */
      /* The Brand Partner whose referral link brought this shopper owns them (first touch). */
      if (function_exists('customer_sponsor_attach')) customer_sponsor_attach($d['email'], (string)$msg);
      if ($marketing && function_exists('queue_welcome')) @queue_welcome($d['email'], $d['first_name'], 'register');
      if (function_exists('queue_verify')) @queue_verify($d['email'], $d['first_name']);
      /* CompleteRegistration (Meta) / sign_up (Google) on the page the new account lands on; one id per account */
      track_queue_browser_event('CompleteRegistration', ['method' => 'email', 'status' => true], 'CompleteRegistration-'.substr(hash('sha256', (string)$msg), 0, 20));
      $to =!empty($_SESSION['mcart']) ? '/m/cart.php' : ($nextOk ?: '/m/account.php?welcome=1');
      header('Location: '.$to); exit;
      }
    }
    if ($err === '') $err = $msg;
    }
  }
}
require_once __DIR__.'/inc/header.php';
?>
<section><div class="auth-wrap">
  <div class="auth-card">
    <h1>Create your account</h1>
    <p class="sub">Create an Upward account to save your details and manage eligible orders.</p>
    <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
    <?php if ($info): ?><div class="auth-alert adm-ok"><?= $info ?></div><?php endif; ?>
    <?php /* while sign-up needs a phone code, Google cannot open new accounts, so it is offered on the sign-in page only */
    if (!$otpRequired && ($google = google_signin_button($nextOk, 'register')) !== ''): ?>
      <?= $google ?>
      <div class="auth-or" style="display:flex;align-items:center;gap:.75rem;margin:1rem 0;color:var(--muted);font-size:.82rem"><span style="flex:1;height:1px;background:var(--line)"></span>or create an account with your email<span style="flex:1;height:1px;background:var(--line)"></span></div>
    <?php endif; ?>
    <form method="post" action="/m/register.php<?= $nextQ ?>">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="<?= $otpRequired && !$otpSent ? 'send_otp' : 'register' ?>">
      <?php if ($ref): ?><input type="hidden" name="ref" value="<?= esc($ref) ?>"><?php endif; ?>
      <div class="field-row">
        <div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" type="text" autocomplete="given-name" value="<?= esc($d['first_name']) ?>"></div>
        <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" type="text" autocomplete="family-name" value="<?= esc($d['last_name']) ?>"></div>
      </div>
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" value="<?= esc($d['email']) ?>" required></div>
      <div class="field"><label for="phone">Phone <span style="color:var(--muted);font-weight:400"><?= $otpRequired ? '(verification required)' : '(optional)' ?></span></label><input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= esc($d['phone']) ?>" <?= $otpRequired?'required':'' ?>></div>
      <?php if ($otpRequired && $otpSent): ?><div class="field"><label for="otp_code">Verification code</label><input id="otp_code" name="otp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></div><?php endif; ?>
      <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
        <span style="font-size:.76rem;color:var(--muted)">At least 12 characters.</span></div>
      <div class="field"><label for="dob">Birthday <span style="color:var(--muted);font-weight:400">(optional)</span></label><input id="dob" name="dob" type="date" max="<?= date('Y-m-d') ?>"></div>
      <label style="display:flex;align-items:flex-start;gap:.5rem;margin:.2rem 0 1rem;font-size:.85rem;color:var(--muted);cursor:pointer">
        <input type="checkbox" name="marketing" value="1" style="margin-top:.2rem"> Email me Upward news and routine guidance. I can unsubscribe anytime.</label>
      <button class="btn" type="submit"><?= $otpRequired && !$otpSent ? 'Send verification code' : 'Create account' ?></button>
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
<?php require_once __DIR__.'/inc/footer.php'; ?>
