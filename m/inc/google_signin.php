<?php
/*
 * "Continue with Google" for SHOPPERS (gap plan, December 2026). Only storefront accounts (guest_registration) are opened
 * here: never the Business Center (m_people) and never the admin.
 *
 * Offered only when the server has both GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET (Railway). The secret is used only in
 * the server-to-server token request below: it is never printed, logged or sent to the browser.
 *
 * The flow is OAuth 2.0 authorization code with PKCE (S256):
 *   m/google-start.php     google_signin_begin(): a random state (CSRF), nonce and PKCE verifier kept in the session
 *                          (up to three sign-ins in progress, ten minutes each), then off to Google with the scopes
 *                          openid email profile and the redirect URI <APP_URL>/m/google-callback.php.
 *   m/google-callback.php  google_signin_callback(): the state must be one this session started (each is used once);
 *                          the code is exchanged for tokens at https://oauth2.googleapis.com/token with the verifier and
 *                          the secret; the ID token's claims are checked: iss is Google, aud is our client id, exp is in
 *                          the future, the nonce is ours, email_verified is true. The ID token comes straight from
 *                          Google's token endpoint over TLS, which Google documents as enough for this server flow
 *                          without checking its signature; the claims are still checked.
 *
 * Which account opens:
 *   - a Google account linked before (m_oauth_identities, provider + subject): that account;
 *   - else a shopper account on the same email (Google says it is verified): linked, then signed in. If that account's
 *     email had never been confirmed, its password is cleared, so whoever may have registered the address before its
 *     owner cannot keep a way in (the owner sets a new password with "Forgot your password?");
 *   - else a new shopper account with no password (set one later with "Forgot your password?"), its email marked as
 *     confirmed and NO marketing consent recorded. While Site settings require a phone code at sign-up
 *     (auth.require_phone_otp), Google does not create accounts: it only signs in to and links existing ones.
 *
 * The sign-in itself is the password sign-in's (_auth_set_session: a new session id, login_time, m_last_seen), so the bag
 * stays and the 30-minute idle and 12-hour limits apply. Every sign-in and every refusal is written to the audit log
 * (Admin > Audit log, Brand Partners and customers). The callback is rate limited per address.
 *
 * Tests only (APP_ENV=test): GOOGLE_OAUTH_AUTH_URL and GOOGLE_OAUTH_TOKEN_URL replace Google's two endpoints. In any
 * other environment Google's own addresses are always used.
 */
require_once __DIR__.'/auth.php';
require_once __DIR__.'/partners.php';    /* partner_profile_for_candidate(): the partner whose link brought a new shopper */
require_once __DIR__.'/track_php.php';   /* track_queue_browser_event(): CompleteRegistration for a new account */

const GOOGLE_AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
const GOOGLE_TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
const GOOGLE_ID_TOKEN_ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];
const GOOGLE_SIGNIN_FLOW_SECONDS = 600;

function google_client_id(): string { return trim((string)(getenv('GOOGLE_CLIENT_ID') ?: '')); }
function google_client_secret(): string { return trim((string)(getenv('GOOGLE_CLIENT_SECRET') ?: '')); }
function google_redirect_uri(): string {
  $base = rtrim(canonical_base_url(), '/');
  return $base === '' ? '' : $base.'/m/google-callback.php';
}
/* The button shows, and the flow runs, only with both values on the server and a site address to come back to. */
function google_signin_available(): bool {
  return google_client_id() !== '' && google_client_secret() !== '' && google_redirect_uri() !== '';
}
function google_endpoint(string $which): string {
  $default = $which === 'token' ? GOOGLE_TOKEN_ENDPOINT : GOOGLE_AUTH_ENDPOINT;
  if (app_env() !== 'test') return $default;
  $override = trim((string)(getenv($which === 'token' ? 'GOOGLE_OAUTH_TOKEN_URL' : 'GOOGLE_OAUTH_AUTH_URL') ?: ''));
  return preg_match('~^https?://[^\s]+$~i', $override) ? $override : $default;
}

function google_b64url(string $bytes): string { return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '='); }
function google_b64url_decode(string $text): string {
  $text = strtr($text, '-_', '+/');
  if (strlen($text) % 4) $text .= str_repeat('=', 4 - strlen($text) % 4);
  $bytes = base64_decode($text, true);
  return $bytes === false ? '' : $bytes;
}
/* The same rule the sign-in page uses for ?next=: a page of this shop, nothing else. */
function google_next_ok(string $next): string { return preg_match('~^/m/[A-Za-z0-9_./?=&%-]*$~', $next) ? $next : ''; }

/* The sign-ins this session has in progress, without the expired ones. */
function google_signin_flows(): array {
  $flows = is_array($_SESSION['m_google_oauth'] ?? null) ? $_SESSION['m_google_oauth'] : [];
  return array_filter($flows, static fn($f) => is_array($f) && (int)($f['at'] ?? 0) >= time() - GOOGLE_SIGNIN_FLOW_SECONDS);
}

/* Start a sign-in: remember its state, nonce and PKCE verifier in the session and return Google's address to send the
   browser to. $from is the page to come back to with an error ('login' or 'register'). */
function google_signin_begin(string $next = '', string $from = 'login'): string {
  $state = bin2hex(random_bytes(16));
  $nonce = bin2hex(random_bytes(16));
  $verifier = google_b64url(random_bytes(48));   /* 64 characters, within PKCE's 43 to 128 */
  $flows = google_signin_flows();
  $flows[hash('sha256', $state)] = ['nonce' => $nonce, 'verifier' => $verifier, 'next' => google_next_ok($next),
    'from' => $from === 'register' ? 'register' : 'login', 'at' => time()];
  $_SESSION['m_google_oauth'] = array_slice($flows, -3, null, true);
  return google_endpoint('auth').'?'.http_build_query([
    'client_id' => google_client_id(),
    'redirect_uri' => google_redirect_uri(),
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'nonce' => $nonce,
    'code_challenge' => google_b64url(hash('sha256', $verifier, true)),
    'code_challenge_method' => 'S256',
    'prompt' => 'select_account',
  ], '', '&', PHP_QUERY_RFC3986);
}

/* The code for tokens, server to server. Returns ['ok'=>true,'id_token'=>...] or ['ok'=>false,'error'=>short reason].
   Nothing from the reply or the request (the secret, the code, the tokens) is logged. */
function google_token_request(string $code, string $verifier): array {
  if (!function_exists('curl_init')) return ['ok' => false, 'error' => 'transport'];
  $ch = curl_init(google_endpoint('token'));
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => google_redirect_uri(),
      'client_id' => google_client_id(), 'client_secret' => google_client_secret(), 'code_verifier' => $verifier]),
    CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
  ]);
  $body = curl_exec($ch);
  $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  unset($ch);
  if (!is_string($body) || $body === '') return ['ok' => false, 'error' => 'transport'];
  $reply = json_decode($body, true);
  if ($status !== 200 || !is_array($reply)) {
    $error = is_array($reply) && is_string($reply['error'] ?? null) ? preg_replace('/[^a-z_]/', '', strtolower($reply['error'])) : '';
    return ['ok' => false, 'error' => $error !== '' ? substr($error, 0, 40) : 'http_'.$status];
  }
  $idToken = is_string($reply['id_token'] ?? null) ? $reply['id_token'] : '';
  return $idToken === '' ? ['ok' => false, 'error' => 'no_id_token'] : ['ok' => true, 'id_token' => $idToken];
}

/* The claims inside an ID token (its middle part), or null when it is not one. */
function google_id_token_claims(string $jwt): ?array {
  $parts = explode('.', $jwt);
  if (count($parts) !== 3 || $parts[1] === '') return null;
  $claims = json_decode(google_b64url_decode($parts[1]), true);
  return is_array($claims) ? $claims : null;
}

/* '' when the claims are acceptable, else what is wrong: malformed, iss, aud, exp, nonce, sub, email or unverified. */
function google_id_token_problem(?array $claims, string $nonce, ?int $now = null): string {
  if (!$claims) return 'malformed';
  $now = $now ?? time();
  $client = google_client_id();
  if (!in_array((string)($claims['iss'] ?? ''), GOOGLE_ID_TOKEN_ISSUERS, true)) return 'iss';
  $aud = $claims['aud'] ?? '';
  if (is_array($aud)) {
    if ($client === '' || !in_array($client, $aud, true) || (count($aud) > 1 && (string)($claims['azp'] ?? '') !== $client)) return 'aud';
  } elseif (!is_string($aud) || $client === '' || !hash_equals($client, $aud)) return 'aud';
  if (!is_numeric($claims['exp'] ?? null) || (int)$claims['exp'] <= $now) return 'exp';
  if ($nonce === '' || !is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce'])) return 'nonce';
  $sub = $claims['sub'] ?? '';
  if (!is_string($sub) || $sub === '' || strlen($sub) > 255) return 'sub';
  if (!filter_var(strtolower(trim((string)($claims['email'] ?? ''))), FILTER_VALIDATE_EMAIL)) return 'email';
  $verified = $claims['email_verified'] ?? false;
  if ($verified !== true && $verified !== 'true') return 'unverified';
  return '';
}

/* What the sign-in page says for each refusal (the callback sends ?google=<code>). */
function google_signin_error_message(string $code): string {
  $messages = [
    'cancelled' => 'Google sign-in was canceled. You can try again, or sign in with your email.',
    'expired' => 'That Google sign-in took too long or was started in another window. Please try again.',
    'state' => 'We could not match that Google sign-in to this browser, so nobody was signed in. Please try again.',
    'unverified' => 'Your Google account\'s email address is not verified with Google yet. Verify it with Google, or sign in with your email and password.',
    'phone_required' => 'New accounts need a phone number confirmed by text, which Google sign-in cannot do. Create your account with your email and phone first. After that, Continue with Google signs you in.',
    'disabled' => 'This account cannot sign in right now. Please contact support.',
    'busy' => 'Too many attempts. Please wait a few minutes, then try again.',
    'unavailable' => 'Google sign-in is not available right now. Please sign in with your email and password.',
    'failed' => 'Google sign-in did not work this time. Please try again, or sign in with your email and password.',
  ];
  return $messages[$code] ?? '';
}

/* Sign-ins and refusals in the audit trail the admin reads (m_member_audit, subject type "customer"). Never throws: the
   sign-in result stands whether or not the row could be written. Never holds a code, token or secret. */
function google_signin_audit(string $action, string $email, array $detail, string $actor): void {
  try {
    $db = db(); if (!$db) return;
    if ($email !== '') $detail['email'] = substr($email, 0, 190);   /* Admin > Audit log finds a person by "email" */
    $detail['address'] = client_ip();
    $json = json_encode($detail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
    $subject = substr($email !== '' ? $email : 'unknown', 0, 190);
    $actor = substr($actor, 0, 110);
    $reason = $action === 'google_signin' ? 'Shopper signed in with Google' : 'Google sign-in refused';
    $stmt = @mysqli_prepare($db, "INSERT INTO m_member_audit (subject_type,subject_id,action,detail_json,reason,operator_id) VALUES ('customer',?,?,?,?,?)");
    if (!$stmt) return;
    mysqli_stmt_bind_param($stmt, 'sssss', $subject, $action, $json, $reason, $actor);
    @mysqli_stmt_execute($stmt);
  } catch (Throwable $e) { /* the sign-in result stands */ }
}

function google_customer_row(mysqli $db, string $column, string $value): ?array {
  $sql = $column === 'user_id' ? 'SELECT * FROM guest_registration WHERE user_id=? ORDER BY id ASC LIMIT 1' : 'SELECT * FROM guest_registration WHERE email=? ORDER BY id ASC LIMIT 1';
  $stmt = mysqli_prepare($db, $sql);
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $value);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

/* Google proved the person controls this address: the same mark the "Confirm email" link sets. */
function google_mark_email_verified(mysqli $db, string $email): void {
  $token = bin2hex(random_bytes(24));
  $stmt = mysqli_prepare($db, 'INSERT INTO m_email_verify (email,token,verified,created_at,verified_at) VALUES (?,?,1,NOW(),NOW())
    ON DUPLICATE KEY UPDATE verified=1,verified_at=COALESCE(verified_at,NOW())');
  if (!$stmt) return;
  mysqli_stmt_bind_param($stmt, 'ss', $email, $token);
  @mysqli_stmt_execute($stmt);
}

function google_link_identity(mysqli $db, string $subject, string $userId, string $email): bool {
  $stmt = mysqli_prepare($db, "INSERT INTO m_oauth_identities (provider,subject,user_id,email,created_at,last_used_at) VALUES ('google',?,?,?,NOW(),NOW())");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'sss', $subject, $userId, $email);
  return (bool)@mysqli_stmt_execute($stmt);
}

/* The shopper account these (already checked) claims open: ['ok'=>true,'row'=>...,'how'=>known|linked|created] or
   ['ok'=>false,'error'=>code]. */
function google_signin_account(mysqli $db, array $claims): array {
  $subject = (string)$claims['sub'];
  $email = strtolower(trim((string)$claims['email']));

  /* 1. a Google account linked before */
  $stmt = mysqli_prepare($db, "SELECT user_id FROM m_oauth_identities WHERE provider='google' AND subject=? LIMIT 1");
  if (!$stmt) return ['ok' => false, 'error' => 'failed', 'why' => 'identities_unavailable'];
  mysqli_stmt_bind_param($stmt, 's', $subject);
  mysqli_stmt_execute($stmt);
  $linked = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  if ($linked) {
    $row = google_customer_row($db, 'user_id', (string)$linked['user_id']);
    if ($row) {
      if ((string)($row['user_status'] ?? '0') !== '0') return ['ok' => false, 'error' => 'disabled', 'why' => 'account_disabled', 'user_id' => (string)$row['user_id']];
      $touch = mysqli_prepare($db, "UPDATE m_oauth_identities SET last_used_at=NOW(),email=? WHERE provider='google' AND subject=?");
      if ($touch) { mysqli_stmt_bind_param($touch, 'ss', $email, $subject); @mysqli_stmt_execute($touch); }
      return ['ok' => true, 'row' => $row, 'how' => 'known'];
    }
    /* the account it opened is gone: forget the link and carry on as a new Google account */
    $drop = mysqli_prepare($db, "DELETE FROM m_oauth_identities WHERE provider='google' AND subject=?");
    if ($drop) { mysqli_stmt_bind_param($drop, 's', $subject); @mysqli_stmt_execute($drop); }
  }

  /* 2. a shopper account on the same (verified) email: link it */
  $row = google_customer_row($db, 'email', $email);
  if ($row) {
    $userId = (string)$row['user_id'];
    if ((string)($row['user_status'] ?? '0') !== '0') return ['ok' => false, 'error' => 'disabled', 'why' => 'account_disabled', 'user_id' => $userId];
    $cleared = false;
    if ((string)($row['password'] ?? '') !== '' && !customer_email_verified($email)) {
      $clear = mysqli_prepare($db, "UPDATE guest_registration SET password='' WHERE user_id=?");
      if (!$clear) return ['ok' => false, 'error' => 'failed', 'why' => 'password_clear_failed', 'user_id' => $userId];
      mysqli_stmt_bind_param($clear, 's', $userId);
      if (!mysqli_stmt_execute($clear)) return ['ok' => false, 'error' => 'failed', 'why' => 'password_clear_failed', 'user_id' => $userId];
      $row['password'] = '';
      $cleared = true;
    }
    if (!google_link_identity($db, $subject, $userId, $email)) return ['ok' => false, 'error' => 'failed', 'why' => 'link_failed', 'user_id' => $userId];
    google_mark_email_verified($db, $email);
    return ['ok' => true, 'row' => $row, 'how' => 'linked', 'password_cleared' => $cleared];
  }

  /* 3. a new shopper account, unless sign-up needs a phone code Google cannot give */
  if (function_exists('setting') && setting('auth.require_phone_otp', '0') === '1') return ['ok' => false, 'error' => 'phone_required', 'why' => 'phone_code_required'];
  if (function_exists('disposable_email') && disposable_email($email)) return ['ok' => false, 'error' => 'failed', 'why' => 'disposable_email'];
  $clean = static fn($v): string => substr(trim(preg_replace('/[\x00-\x1F\x7F<>]/u', '', (string)$v) ?? ''), 0, 80);
  $first = $clean($claims['given_name'] ?? ''); $last = $clean($claims['family_name'] ?? '');
  if ($first === '' && $last === '') $first = $clean($claims['name'] ?? '');
  $partner = partner_profile_for_candidate((string)($_SESSION['mref'] ?? ''));
  list($ok, $userId) = auth_insert_customer($db, $email, '', ['first_name' => $first, 'last_name' => $last, 'ref' => $partner ? (string)$partner['user_id'] : '']);
  if (!$ok) return ['ok' => false, 'error' => 'failed', 'why' => 'create_failed'];
  if (!google_link_identity($db, $subject, (string)$userId, $email)) {
    $undo = mysqli_prepare($db, "DELETE FROM guest_registration WHERE user_id=? AND password=''");
    if ($undo) { mysqli_stmt_bind_param($undo, 's', $userId); @mysqli_stmt_execute($undo); }
    return ['ok' => false, 'error' => 'failed', 'why' => 'link_failed'];
  }
  google_mark_email_verified($db, $email);
  /* The Brand Partner whose referral link brought this shopper owns them (first touch), as on the sign-up form. */
  if (function_exists('customer_sponsor_attach')) customer_sponsor_attach($email, (string)$userId);
  $row = google_customer_row($db, 'user_id', (string)$userId);
  return $row ? ['ok' => true, 'row' => $row, 'how' => 'created'] : ['ok' => false, 'error' => 'failed', 'why' => 'create_failed'];
}

/* Google sent the browser back (the callback's query string). Returns ['ok'=>true,'how'=>...,'user_id'=>...,'next'=>...]
   with the shopper signed in, or ['ok'=>false,'error'=>code,'from'=>'login'|'register','next'=>...]. */
function google_signin_callback(array $query): array {
  /* Refusals are what is counted, as for password sign-ins (signin_failed in inc/auth.php): 30 from one address in 15
     minutes, then that address waits. A sign-in that works is never counted, so many shoppers behind one mobile network
     address are not stopped. Each counted refusal is written to the audit log; a refusal while waiting is not. */
  $fail = static function (string $code, array $flow, array $detail = [], string $email = ''): array {
    if ($code !== 'busy' && $code !== 'unavailable') {
      rate_limit(rate_key('google-callback'), 30, 900);
      google_signin_audit('google_signin_failed', $email, ['why' => $detail['why'] ?? $code] + $detail, 'visitor');
    }
    return ['ok' => false, 'error' => $code, 'from' => (string)($flow['from'] ?? 'login'), 'next' => (string)($flow['next'] ?? '')];
  };
  if (!google_signin_available()) return $fail('unavailable', []);
  if (rate_limit_blocked(rate_key('google-callback'), 30)) return $fail('busy', []);

  /* the state must be one this session started; each is used once, matched or not used again */
  $state = is_string($query['state'] ?? null) ? $query['state'] : '';
  $pending = is_array($_SESSION['m_google_oauth'] ?? null) ? $_SESSION['m_google_oauth'] : [];
  $key = $state !== '' ? hash('sha256', $state) : '';
  $flow = $key !== '' && is_array($pending[$key] ?? null) ? $pending[$key] : null;
  if ($flow === null) return $fail($pending ? 'state' : 'expired', [], ['why' => $pending ? 'state_mismatch' : 'no_sign_in_in_progress']);
  unset($_SESSION['m_google_oauth'][$key]);
  if ((int)($flow['at'] ?? 0) < time() - GOOGLE_SIGNIN_FLOW_SECONDS) return $fail('expired', $flow, ['why' => 'state_expired']);
  if (isset($query['error'])) {
    $error = is_string($query['error']) ? substr(preg_replace('/[^a-z_]/', '', strtolower($query['error'])) ?? '', 0, 40) : '';
    return $fail($error === 'access_denied' ? 'cancelled' : 'failed', $flow, ['why' => $error === 'access_denied' ? 'cancelled_at_google' : 'google_error_'.$error]);
  }
  $code = is_string($query['code'] ?? null) ? $query['code'] : '';
  if ($code === '' || strlen($code) > 2048) return $fail('failed', $flow, ['why' => 'no_code']);

  $token = google_token_request($code, (string)$flow['verifier']);
  if (!$token['ok']) return $fail($token['error'] === 'invalid_grant' ? 'expired' : 'failed', $flow, ['why' => 'token_'.$token['error']]);
  $claims = google_id_token_claims($token['id_token']);
  $email = $claims ? strtolower(trim((string)($claims['email'] ?? ''))) : '';
  $problem = google_id_token_problem($claims, (string)$flow['nonce']);
  if ($problem !== '') return $fail($problem === 'unverified' ? 'unverified' : 'failed', $flow, ['why' => 'id_token_'.$problem], filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '');

  $db = db();
  if (!$db) return $fail('failed', $flow, ['why' => 'database_unavailable'], $email);
  $account = google_signin_account($db, $claims);
  if (!$account['ok']) return $fail((string)$account['error'], $flow, array_filter(['why' => $account['why'] ?? '', 'user_id' => $account['user_id'] ?? '']), $email);

  $row = $account['row'];
  $userId = (string)$row['user_id'];
  _auth_set_session($row);   /* a new session id, login_time and m_last_seen, exactly as a password sign-in; the bag stays */
  if ($account['how'] === 'created') {
    /* CompleteRegistration (Meta) / sign_up (Google) on the page the new account lands on; one id per account, as on the form */
    track_queue_browser_event('CompleteRegistration', ['method' => 'google', 'status' => true], 'CompleteRegistration-'.substr(hash('sha256', $userId), 0, 20));
  }
  google_signin_audit('google_signin', (string)$row['email'], array_filter(['how' => $account['how'], 'user_id' => $userId,
    'password_cleared' => !empty($account['password_cleared']) ? 'yes, the email had never been confirmed' : '']), 'customer:'.$userId);
  return ['ok' => true, 'how' => $account['how'], 'user_id' => $userId, 'next' => (string)($flow['next'] ?? ''), 'from' => (string)($flow['from'] ?? 'login')];
}

/* The "Continue with Google" button, or '' when Google sign-in is not set up. $block makes it full width. */
function google_signin_button(string $next = '', string $from = 'login', bool $block = true): string {
  if (!google_signin_available()) return '';
  $query = ['from' => $from === 'register' ? 'register' : 'login'];
  if (google_next_ok($next) !== '') $query['next'] = $next;
  $logo = '<svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" focusable="false">'
    .'<path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>'
    .'<path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>'
    .'<path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>'
    .'<path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>';
  $style = 'display:'.($block ? 'flex;width:100%' : 'inline-flex').';align-items:center;justify-content:center;gap:.6rem;padding:.75rem 1.1rem;'
    .'background:#fff;color:#1f1f1f;border:1px solid #747775;border-radius:999px;font-weight:600;font-size:.95rem;text-decoration:none;box-sizing:border-box';
  return '<a class="google-signin" href="/m/google-start.php?'.esc(http_build_query($query)).'" style="'.$style.'">'.$logo.'<span>Continue with Google</span></a>';
}
