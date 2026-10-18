<?php
/* Modern storefront auth — wraps the legacy guest_registration table but with
   prepared statements (no SQL injection) and bcrypt (with transparent upgrade
   of the legacy plaintext passwords on first successful login). */
require_once __DIR__.'/lib.php';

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

/* The logged-in customer row, or null. Cached per request. */
function current_user(){
  static $u = false;
  if ($u !== false) return $u;
  if (!session_activity_ok()) {
    auth_logout();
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

  // Build a complete row: blank-fill every required column, then overlay the real values.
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
    'password'          => password_hash($pw, PASSWORD_DEFAULT),
    'first_name'        => $fn,
    'last_name'         => $ln,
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

  _auth_set_session(['user_id'=>$uid, 'username'=>$email, 'first_name'=>$fn, 'last_name'=>$ln, 'email'=>$email]);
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
