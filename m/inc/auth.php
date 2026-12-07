<?php
/* Modern storefront auth — wraps the legacy guest_registration table but with
   prepared statements (no SQL injection) and bcrypt (with transparent upgrade
   of the legacy plaintext passwords on first successful login). */
require_once __DIR__.'/lib.php';

/* A visit from a tracked Upward email link (utm_source=email, utm_content = the message's random 12-character click
   token) marks the contact who got that email as engaged, once per session. It can never break a page. */
if (($_GET['utm_source'] ?? '') === 'email' && is_string($_GET['utm_content'] ?? null) && preg_match('/^[a-f0-9]{12}$/', (string)$_GET['utm_content'])) {
  $emailClickToken = (string)$_GET['utm_content'];
  if (session_status() === PHP_SESSION_ACTIVE && !isset($_SESSION['m_email_clicks'][$emailClickToken])) {
    try {
      if (!function_exists('email_record_click')) @include_once __DIR__.'/mailer.php';
      if (function_exists('email_record_click')) email_record_click($emailClickToken);
    } catch (Throwable $e) {
      /* engagement is a nicety; the page goes on */
    }
    if (count((array)($_SESSION['m_email_clicks'] ?? [])) >= 50) $_SESSION['m_email_clicks'] = [];
    $_SESSION['m_email_clicks'][$emailClickToken] = 1;
  }
  unset($emailClickToken);
}

/* Session lifetime for customers and Business Center partners alike: stay signed in while
   active, sign out after a period of inactivity (customers 30 minutes, partners 60) and
   always after 12 hours. Every page view refreshes the activity clock. Returns false when
   the session has expired. */
function session_activity_ok(): bool {
  static $checked = null;
  if ($checked !== null) return $checked;
  $now = time();
  $last = (int)($_SESSION['m_last_seen'] ?? 0);
  $customerBorn = (int)($_SESSION['login_time'] ?? 0);
  $businessBorn = (int)($_SESSION['m_business_login_at'] ?? 0);
  $born = max($customerBorn, $businessBorn);
  if ($born === 0) return $checked = true;               /* not signed in: nothing to expire */
  $idleLimit = $businessBorn > 0 ? 3600 : 1800;
  if (($last && $last < $now - $idleLimit) || $born < $now - 43200) return $checked = false;
  $_SESSION['m_last_seen'] = $now;
  return $checked = true;
}

/* What a session knows about WHO is using it: the sign-in itself, plus the pointers that open one person's order
   pages. An idle sign-out removes these and nothing else. */
const AUTH_IDENTITY_KEYS = ['m_uid', 'm_user', 'm_name', 'customer_name', 'customerr_id', 'guest', 'login_time', 'm_last_seen', 'm_pwfp',
  'm_person_ref', 'm_distributor_id', 'm_business_login_at', 'mlast_ref', 'm_order_status', 'm_checkout_earnings', 'm_lead_email'];

/* A customer or Brand Partner session that sat idle past its limit (or reached 12 hours) ends here: who they are goes,
   the bag stays (mcart, msub, mcode, mship_to), exactly as a guest's bag stays (go-live audit 2026-11-12, #46).
   Signing out by choice, and a password changed elsewhere, still clear everything (auth_logout). */
function auth_expire_identity(): void {
  /* the session id is kept on purpose: a new id here could race a second tab or a background request and lose the
     bag this function exists to keep. The next sign-in issues a new id (_auth_set_session, business_set_session). */
  foreach (AUTH_IDENTITY_KEYS as $key) unset($_SESSION[$key]);
}

/* The logged-in customer row, or null. Cached per request. */
function current_user(){
  static $u = false;
  if ($u !== false) return $u;
  if (!session_activity_ok()) {
    auth_expire_identity();
    $u = null;
    return $u;
  }
  $id = $_SESSION['m_uid'] ?? ($_SESSION['customerr_id'] ?? '');
  if ($id === '' || $id === null) { $u = null; return $u; }
  $l = db(); if (!$l) { $u = null; return $u; }
  $st = mysqli_prepare($l, "select * from guest_registration where user_id=? limit 1");
  mysqli_stmt_bind_param($st, 's', $id); mysqli_stmt_execute($st);
  $u = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
  if ($u && !auth_session_password_current($u)) { auth_logout(); $u = null; }   /* the password changed since this session signed in */
  /* the login was turned off (Admin > Customers) after this session signed in: the open session ends too, the same
     check auth_login() makes at sign-in (security review 2026-12-03) */
  if ($u && (string)($u['user_status'] ?? '0') !== '0') { auth_logout(); $u = null; }
  return $u;
}
function logged_in(){ return current_user() !== null; }
/* An email address proves who owns the orders placed under it only after its owner opened the verification link: anyone
   can register an account with someone else's address, so an unverified match must not reveal a guest's orders, address
   or phone (audit 2026-10-18, gap 4). Orders placed while signed in still match by user id. */
function customer_email_verified(string $email): bool {
  static $seen = [];
  $email = strtolower(trim($email));
  if ($email === '') return false;
  if (array_key_exists($email, $seen)) return $seen[$email];
  $l = db(); if (!$l) return false;
  $st = mysqli_prepare($l, "SELECT verified FROM m_email_verify WHERE email=? LIMIT 1");
  if (!$st) return $seen[$email] = false;
  mysqli_stmt_bind_param($st, 's', $email); mysqli_stmt_execute($st);
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  return $seen[$email] = ($row && (int)$row['verified'] === 1);
}
function require_login($next=''){ if(!logged_in()){ $q=$next?('?next='.urlencode($next)):''; header('Location: /m/login.php'.$q); exit; } }

/* Mirror both the new (m_*) and legacy session keys so the rest of the app
   continues to recognise the session. */
function _auth_set_session($row){
  if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
  $_SESSION['m_uid']         = $row['user_id'];
  $_SESSION['m_user']        = $row['username'] ?: ($row['email'] ?? '');
  $_SESSION['m_name']        = trim(($row['first_name']??'').' '.($row['last_name']??'')) ?: ($row['username'] ?? '');
  $_SESSION['customer_name'] = $row['username'] ?? ($row['email'] ?? '');
  $_SESSION['customerr_id']  = $row['user_id'];
  $_SESSION['guest']         = 'guest_purchase';
  $_SESSION['currency']      = 'USD';
  $_SESSION['rates']         = 1;
  $_SESSION['login_time']    = time();
  $_SESSION['m_last_seen']   = time();
  $hash = array_key_exists('password', $row) ? (string)$row['password'] : auth_password_hash_for((string)$row['user_id']);
  $_SESSION['m_pwfp']        = auth_password_fingerprint($hash);
}

/* A session remembers a fingerprint of the password it signed in with. When the password changes (a reset, a change in
   the account), every other session's fingerprint stops matching and that session is signed out on its next request
   (audit 2026-10-18, gap 10). The fingerprint is a hash of the stored hash, never the password. */
function auth_password_fingerprint(string $storedHash): string {
  return substr(hash('sha256', 'upward-session|'.$storedHash), 0, 24);
}
function auth_session_password_current(array $user): bool {
  $fp = auth_password_fingerprint((string)($user['password'] ?? ''));
  /* a session from before this check has no fingerprint: it signs in once more, rather than adopting whatever password is
     current (a stolen old session would otherwise survive a reset) */
  if (!isset($_SESSION['m_pwfp'])) return false;
  return hash_equals((string)$_SESSION['m_pwfp'], $fp);
}
function auth_password_hash_for(string $userId): string {
  if ($userId === '') return '';
  $l = db(); if (!$l) return '';
  $st = mysqli_prepare($l, "select password from guest_registration where user_id=? limit 1");
  if (!$st) return '';
  mysqli_stmt_bind_param($st, 's', $userId); mysqli_stmt_execute($st);
  $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  return (string)($r['password'] ?? '');
}

/* Authenticate by email / username / user_id + password. Returns [bool ok, string msg]. */
const AUTH_LOGIN_FAILED = 'The email or password is incorrect. Shopped with us before the new site? Old passwords do not carry over: use "Forgot your password?" below to set a new one.';

function auth_login($login, $password){
  $l = db(); if (!$l) return [false, 'Service temporarily unavailable. Please try again.'];
  $login = trim($login); $password = (string)$password;
  if ($login==='' || $password==='') return [false, 'Please enter your email and password.'];
  $st = mysqli_prepare($l, "select * from guest_registration where (email=? or username=? or user_id=?) order by id asc limit 1");
  mysqli_stmt_bind_param($st, 'sss', $login, $login, $login); mysqli_stmt_execute($st);
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if (!$row) return [false, AUTH_LOGIN_FAILED];
  if ((string)($row['user_status'] ?? '0') !== '0') return [false, AUTH_LOGIN_FAILED];

  $stored = (string)$row['password']; $ok = false;
  $info = password_get_info($stored);
  if (!empty($info['algo'])) {
    $ok = password_verify($password, $stored);
  }
  /* Exposed legacy plaintext/MD5 credentials are never accepted. Those users
     must complete the password-reset flow, and the message says so (for every failed
     sign-in, so it does not reveal which emails have an account). */
  if (!$ok) return [false, AUTH_LOGIN_FAILED];
  _auth_set_session($row);
  return [true, $row['user_id']];
}

/* ---- Sign-in limits (go-live audit 2026-11-12, #35 and #48) ----
   Wrong attempts are what is counted; a successful sign-in never is. Each wrong try counts twice:
     - against the network address: $addressMax wrong tries in 15 minutes (the limit that was already there), and
     - against this login ON this address: $idMax wrong tries, then a wait of $idWait seconds (5 minutes).
   No counter is shared by everyone who types the same email or member ID, so nobody can lock an account from
   somewhere else, and the wait is short instead of a lock on the account itself. */
function signin_limit_keys(string $scope, string $identifier): array {
  $identifier = strtolower(trim($identifier));
  return [rate_key($scope), $identifier === '' ? '' : $scope.'-id:'.substr(hash('sha256', $identifier.'|'.client_ip()), 0, 48)];
}
function signin_waiting(string $scope, string $identifier, int $addressMax = 12, int $idMax = 5): bool {
  [$addressKey, $idKey] = signin_limit_keys($scope, $identifier);
  return rate_limit_blocked($addressKey, $addressMax) || ($idKey !== '' && rate_limit_blocked($idKey, $idMax));
}
function signin_failed(string $scope, string $identifier, int $addressMax = 12, int $idMax = 5, int $idWait = 300): void {
  [$addressKey, $idKey] = signin_limit_keys($scope, $identifier);
  rate_limit($addressKey, $addressMax, 900);
  if ($idKey !== '') rate_limit($idKey, $idMax, $idWait);
}

/* ---- What a signed-in customer can change about their own account (go-live audit 2026-11-12, #31) ---- */

/* Name and phone. Returns [ok, message]. */
function auth_update_profile(string $userId, string $firstName, string $lastName, string $phone): array {
  $l = db(); if (!$l || $userId === '') return [false, 'Your details could not be saved right now. Please try again.'];
  $firstName = trim($firstName); $lastName = trim($lastName); $phone = trim($phone);
  if ($firstName === '') return [false, 'Please enter your first name.'];
  if (mb_strlen($firstName) > 80 || mb_strlen($lastName) > 80) return [false, 'Please keep each name to 80 characters or fewer.'];
  if ($phone !== '' && !preg_match('/^\+?[0-9][0-9 ().-]{5,30}$/', $phone)) return [false, 'Please enter a valid phone number, or leave it blank.'];
  $st = mysqli_prepare($l, "update guest_registration set first_name=?, last_name=?, telephone=? where user_id=?");
  if (!$st) return [false, 'Your details could not be saved right now. Please try again.'];
  mysqli_stmt_bind_param($st, 'ssss', $firstName, $lastName, $phone, $userId);
  if (!mysqli_stmt_execute($st)) return [false, 'Your details could not be saved right now. Please try again.'];
  if (!empty($_SESSION['m_uid']) && (string)$_SESSION['m_uid'] === $userId) $_SESSION['m_name'] = trim($firstName.' '.$lastName);
  return [true, 'Your details are saved.'];
}

/* Change the password of the signed-in customer. The current password is required. Every other session of the account
   ends on its next request (its password fingerprint stops matching, see auth_session_password_current); this session
   carries on with the new fingerprint. Wrong current passwords are limited like wrong sign-ins. Returns [ok, message]. */
function auth_change_password(string $userId, string $current, string $new, string $confirm): array {
  $l = db(); if (!$l || $userId === '') return [false, 'Your password could not be changed right now. Please try again.'];
  if (strlen($new) < 12) return [false, 'Please use at least 12 characters for your new password.'];
  if (strlen($new) > 200) return [false, 'Please use 200 characters or fewer for your new password.'];
  if (!hash_equals($new, $confirm)) return [false, 'The two new passwords do not match.'];
  if (hash_equals($new, $current)) return [false, 'Please choose a password different from your current one.'];
  if (signin_waiting('password-change', $userId)) return [false, 'Too many attempts. Please wait a few minutes, then try again.'];
  $stored = auth_password_hash_for($userId);
  $info = password_get_info($stored);
  if (empty($info['algo']) || !password_verify($current, $stored)) {
    signin_failed('password-change', $userId);
    return [false, 'Your current password is not correct.'];
  }
  $hash = password_hash($new, PASSWORD_DEFAULT);
  $st = mysqli_prepare($l, "update guest_registration set password=? where user_id=?");
  if (!$st) return [false, 'Your password could not be changed right now. Please try again.'];
  mysqli_stmt_bind_param($st, 'ss', $hash, $userId);
  if (!mysqli_stmt_execute($st)) return [false, 'Your password could not be changed right now. Please try again.'];
  $_SESSION['m_pwfp'] = auth_password_fingerprint($hash);
  return [true, 'Your password is changed. Other phones and browsers were signed out.'];
}

/* The NOT NULL / no-default columns we must supply when inserting. */
function _guest_required_cols($l){
  $cols = [];
  $q = @mysqli_query($l, "SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='guest_registration'
        AND IS_NULLABLE='NO' AND COLUMN_DEFAULT IS NULL
        AND EXTRA NOT LIKE '%auto_increment%'");
  if ($q) while ($r = mysqli_fetch_assoc($q)) $cols[$r['COLUMN_NAME']] = strtolower($r['DATA_TYPE']);
  return $cols;
}
function _col_blank($type){
  if (in_array($type, ['int','bigint','tinyint','smallint','mediumint','float','double','decimal'])) return '0';
  if ($type === 'date') return '1970-01-01';
  if ($type === 'datetime' || $type === 'timestamp') return date('Y-m-d H:i:s');
  return '';
}

/* Register a new customer. $d: email, password, first_name, last_name, phone, ref. Returns [ok, msg-or-userid]. */
function auth_register($d){
  $l = db(); if (!$l) return [false, 'Service temporarily unavailable. Please try again.'];
  $email = strtolower(trim($d['email'] ?? ''));
  $pw    = (string)($d['password'] ?? '');
  $fn    = trim($d['first_name'] ?? '');
  $ln    = trim($d['last_name'] ?? '');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return [false, 'Please enter a valid email address.'];
  if (function_exists('disposable_email') && disposable_email($email)) return [false, 'Please use a permanent (non-disposable) email address.'];
  if (strlen($pw) < 12) return [false, 'Please use at least 12 characters for your password.'];

  $st = mysqli_prepare($l, "select id from guest_registration where email=? limit 1");
  mysqli_stmt_bind_param($st, 's', $email); mysqli_stmt_execute($st);
  if (mysqli_fetch_assoc(mysqli_stmt_get_result($st))) return [false, 'An account with that email already exists — try signing in.'];

  list($ok, $uid) = auth_insert_customer($l, $email, password_hash($pw, PASSWORD_DEFAULT), $d);
  if (!$ok) return [false, $uid];

  _auth_set_session(['user_id'=>$uid, 'username'=>$email, 'first_name'=>$fn, 'last_name'=>$ln, 'email'=>$email]);
  return [true, $uid];
}

/* Write one new customer row: every required legacy column blank-filled, then the real values. $passwordHash '' makes an
   account with no password yet (made by "Continue with Google"): password sign-in cannot open it until its owner sets
   one with "Forgot your password?". $d: first_name, last_name, phone, ref, dob, source. Returns [ok, user_id or message]. */
function auth_insert_customer($l, string $email, string $passwordHash, array $d): array {
  $vals = [];
  foreach (_guest_required_cols($l) as $c => $t) $vals[$c] = _col_blank($t);
  /* The original numbering: country code + 6 digits (GH415964). Falls back to a random ID if that cannot be made. */
  try { $uid = member_id_new($l, (string)(function_exists('country_current') ? (country_current()['country_code'] ?? '') : '')); }
  catch (Throwable $idError) { $uid = 'UP'.strtoupper(substr(md5($email.microtime(true).mt_rand()), 0, 10)); }
  $now = date('Y-m-d H:i:s');
  $bd = null; $bdRaw = trim($d['dob'] ?? ''); if ($bdRaw !== '') { $ts = strtotime($bdRaw); if ($ts) $bd = date('Y-m-d', $ts); }
  $regFrom = in_array(($d['source'] ?? ''), ['challenge','storefront'], true) ? $d['source'] : 'storefront';
  $vals = array_merge($vals, [
    'user_id'           => $uid,
    'ref_id'            => trim($d['ref'] ?? ''),   // single-level affiliate referrer
    'nom_id'            => '',
    'username'          => $email,
    'password'          => $passwordHash,
    'first_name'        => trim($d['first_name'] ?? ''),
    'last_name'         => trim($d['last_name'] ?? ''),
    'email'             => $email,
    'telephone'         => trim($d['phone'] ?? ''),
    'admin_status'      => '0',   // 0 = approved
    'user_status'       => '0',   // 0 = active
    'registration_date' => $now,
    'reg_from'          => $regFrom,
  ]);
  /* Keep the schema-derived fallback for legacy NOT NULL date columns. For a
     nullable/defaulted column, omit an empty birthday instead of inserting an
     invalid empty date under strict MySQL mode. */
  if ($bd !== null) $vals['dob'] = $bd;
  $cols  = array_keys($vals);
  $place = implode(',', array_fill(0, count($cols), '?'));
  $types = str_repeat('s', count($cols));
  $sql   = "insert into guest_registration (`".implode('`,`', $cols)."`) values ($place)";
  $st    = mysqli_prepare($l, $sql);
  if (!$st) return [false, 'Could not create your account right now. Please try again.'];
  mysqli_stmt_bind_param($st, $types, ...array_values($vals));
  if (!mysqli_stmt_execute($st)) return [false, 'Could not create your account right now. Please try again.'];
  return [true, $uid];
}

function auth_logout(){
  $_SESSION = [];
  if (session_status() === PHP_SESSION_ACTIVE) {
    if (ini_get('session.use_cookies')) {
      $p = session_get_cookie_params();
      @setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    @session_destroy();
  }
}

/* CSRF */
function csrf_token(){ if (empty($_SESSION['m_csrf'])) $_SESSION['m_csrf'] = bin2hex(random_bytes(16)); return $_SESSION['m_csrf']; }
function csrf_ok($t){ return !empty($_SESSION['m_csrf']) && is_string($t) && hash_equals($_SESSION['m_csrf'], $t); }
