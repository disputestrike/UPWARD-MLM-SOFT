<?php
/* UPWARD admin backend — shared bootstrap.
   Pulls the storefront auth layer (session, db(), esc(), money(), csrf_token/csrf_ok).
   Every NON-LOGIN admin page must call admin_guard() as its first statement. */
require_once __DIR__.'/../inc/auth.php';
require_once __DIR__.'/../inc/totp.php';
$GLOBALS['upward_catalog_everything'] = true;   /* the office sees every country's packs and offers, not the operator's own country's (inc/plan_shop.php) */

/* Gate: only a logged-in admin (separate session flag, NOT a customer login) may proceed. */
function admin_guard(){
  if (empty($_SESSION['m_admin'])) { header('Location: /m/admin/index.php'); exit; }
  $now = time();
  $last = (int)($_SESSION['m_admin_last_seen'] ?? 0);
  $born = (int)($_SESSION['m_admin_authenticated_at'] ?? 0);
  if ($last < $now - 1800 || $born < $now - 43200) {
    unset($_SESSION['m_admin'], $_SESSION['m_admin_last_seen'], $_SESSION['m_admin_authenticated_at'], $_SESSION['m_admin_operator_id'], $_SESSION['m_admin_role'], $_SESSION['m_admin_email'], $_SESSION['m_admin_session_version'], $_SESSION['m_admin_mfa']);
    header('Location: /m/admin/index.php?expired=1'); exit;
  }
  $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
  $operator = null;
  if (admin_operator_auth_requested()) {
    $operator = admin_operator_by_id((string)($_SESSION['m_admin_operator_id'] ?? ''));
    if (!$operator ||
        !hash_equals($operator['role'], (string)($_SESSION['m_admin_role'] ?? '')) ||
        !hash_equals($operator['email'], (string)($_SESSION['m_admin_email'] ?? '')) ||
        (int)($operator['session_version']??1) !== (int)($_SESSION['m_admin_session_version']??1)) {
      unset($_SESSION['m_admin'], $_SESSION['m_admin_last_seen'], $_SESSION['m_admin_authenticated_at'], $_SESSION['m_admin_operator_id'], $_SESSION['m_admin_role'], $_SESSION['m_admin_email'], $_SESSION['m_admin_session_version'], $_SESSION['m_admin_mfa']);
      header('Location: /m/admin/index.php?revoked=1'); exit;
    }
  }
  /* On the live site a sign-in with no authenticator code opens Admin > Admin users and nothing else. */
  if (admin_session_setup_only() && !admin_setup_only_allows($script)) {
    $mayInvite = in_array(admin_operator_role(), ['admin', 'legacy'], true);
    if ($mayInvite && in_array((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['GET', 'HEAD'], true)) { header('Location: /m/admin/admin-users.php'); exit; }
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo admin_password_only_notice($mayInvite);
    exit;
  }
  if ($operator && $script !== '' && !admin_operator_route_allowed($script, $operator['role'])) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Your operator role does not permit this admin route.';
    exit;
  }
  $_SESSION['m_admin_last_seen'] = $now;
}

/* ---- Sign-ins without an authenticator code (go-live audit 2026-11-12, #9) ----
   Database operators (Admin > Admin users) always sign in with a password and an authenticator code. An operator in
   ADMIN_OPERATORS_JSON does too once it carries a "totp_secret". What is left, an ADMIN_OPERATORS_JSON operator with no
   secret and the single ADMIN_PASSWORD_HASH login, is a password alone. On the live site (APP_ENV=production) such a
   session opens Admin > Admin users only, so the owner can invite named operators who each add an authenticator;
   every other admin page refuses it. Local and test environments keep full access. */
function admin_session_has_mfa(): bool {
  if (isset($_SESSION['m_admin_mfa'])) return (bool)$_SESSION['m_admin_mfa'];
  /* a session that signed in before this flag existed: database operators have always needed a code */
  $operator = admin_operator_by_id((string)($_SESSION['m_admin_operator_id'] ?? ''));
  return $operator !== null && (string)($operator['source'] ?? '') === 'database';
}
function admin_session_setup_only(): bool {
  return app_is_production() && !empty($_SESSION['m_admin']) && !admin_session_has_mfa();
}
function admin_setup_only_allows(string $script): bool {
  return basename($script) === 'admin-users.php' && in_array(admin_operator_role(), ['admin', 'legacy'], true);
}
function admin_password_only_notice(bool $mayInvite = true): string {
  return $mayInvite
    ? 'You signed in with a password and no authenticator code. On the live site that opens Admin > Admin users only. Invite each person who needs the admin there: they choose their own password and add an authenticator app. Then sign out and sign in with that account.'
    : 'This sign-in has a password and no authenticator code, so it cannot open the admin on the live site. Ask an admin to invite you in Admin > Admin users; you will choose a password and add an authenticator app.';
}
/* Every sign-in that still works with a password alone. The Launch checklist row is red until this list is empty. */
function admin_password_only_signins(): array {
  $list = [];
  foreach (admin_operators_parse((string)(getenv('ADMIN_OPERATORS_JSON') ?: '')) as $operator) {
    if ((string)$operator['totp_secret'] === '') $list[] = $operator['email'].' (ADMIN_OPERATORS_JSON, no totp_secret)';
  }
  if (!admin_operator_auth_requested() && admin_password_configured()) $list[] = 'the single ADMIN_PASSWORD_HASH login';
  return $list;
}

/* Admin access is configured with a password_hash() value. There is no
   plaintext or development fallback. */
function admin_password_hash(){
  $hash = trim((string)(getenv('ADMIN_PASSWORD_HASH') ?: ''));
  $info = $hash === '' ? [] : password_get_info($hash);
  return !empty($info['algo']) ? $hash : '';
}
function admin_password_configured(){ return admin_password_hash() !== ''; }
function admin_password_verify($candidate){
  $hash = admin_password_hash();
  return $hash !== '' && is_string($candidate) && password_verify($candidate, $hash);
}

function admin_operators_parse($raw){
  $operators = [];
  $decoded = json_decode((string)$raw, true);
  if (!is_array($decoded)) return $operators;
  $seenIds = [];
  $seenEmails = [];
  foreach ($decoded as $operator) {
    if (!is_array($operator)) return [];
    $id = substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)($operator['id']??'')), 0, 110);
    $email = strtolower(trim((string)($operator['email']??'')));
    $hash = trim((string)($operator['password_hash']??''));
    $role = strtolower(trim((string)($operator['role']??'viewer')));
    $info = $hash === '' ? [] : password_get_info($hash);
    if ($id === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($info['algo'])) return [];
    if (isset($seenIds[$id]) || isset($seenEmails[$email])) return [];
    if (!in_array($role, ['viewer','support','fulfilment','stockist','finance','marketing','admin'], true)) return [];
    /* optional "totp_secret" (base32): when present this operator signs in with an authenticator code, exactly as a
       database operator does. A secret that is not usable invalidates the configuration, like any other bad field. */
    $totpRaw = trim((string)($operator['totp_secret']??''));
    $totp = $totpRaw === '' ? '' : totp_secret_normalize($totpRaw);
    if ($totpRaw !== '' && $totp === '') return [];
    $operators[] = ['id'=>$id,'email'=>$email,'password_hash'=>$hash,'role'=>$role,'warehouse_scope'=>(string)($operator['warehouse_scope']??''),'session_version'=>1,'source'=>'environment','totp_secret'=>$totp];
    $seenIds[$id] = true;
    $seenEmails[$email] = true;
  }
  return $operators;
}
function admin_operator_table_ready(){
  if(!class_exists('mysqli'))return false;
  $db=db(); if(!$db)return false;
  $q=@mysqli_query($db,"SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='m_admin_operators' LIMIT 1");
  return $q && (bool)mysqli_fetch_row($q);
}
function admin_db_operators(){
  if(!admin_operator_table_ready())return [];
  $rows=[]; $db=db();
  $q=@mysqli_query($db,"SELECT operator_id id,email,role,warehouse_scope,session_version,status FROM m_admin_operators WHERE status='active' ORDER BY id");
  if($q)while($row=mysqli_fetch_assoc($q)){$row['source']='database';$rows[]=$row;}
  return $rows;
}
/* Every operator who can sign in, for pages that list or count them. No password hash and no authenticator secret
   leaves this function. */
function admin_operators(){
  $environment = [];
  foreach (admin_operators_parse((string)(getenv('ADMIN_OPERATORS_JSON') ?: '')) as $operator) {
    unset($operator['password_hash'], $operator['totp_secret']);
    $environment[] = $operator;
  }
  return array_merge($environment,admin_db_operators());
}
function admin_operator_auth_requested(){
  if(trim((string)(getenv('ADMIN_OPERATORS_JSON') ?: ''))!=='')return true;
  return count(admin_db_operators())>0;
}
function admin_operator_auth_configured(){ return count(admin_operators()) > 0; }
function admin_operator_by_id($id){
  $id = (string)$id;
  foreach (admin_operators() as $operator) {
    if (hash_equals($operator['id'], $id)) return $operator;
  }
  return null;
}
/* Step 1 of a named sign-in: the operator whose email and password match, or null. The returned row still holds the
   authenticator secret ('totp_secret'), so it is for the sign-in code only; never store or print it. */
function admin_operator_password_match($email,$candidate){
  $email = strtolower(trim((string)$email));
  if (!is_string($candidate) || $candidate === '') return null;
  foreach (admin_operators_parse((string)(getenv('ADMIN_OPERATORS_JSON') ?: '')) as $operator) {
    if (hash_equals($operator['email'], $email) && password_verify($candidate, $operator['password_hash'])) {
      unset($operator['password_hash']);
      return $operator;
    }
  }
  if(admin_operator_table_ready()){
    $db=db(); $stmt=mysqli_prepare($db,"SELECT operator_id id,email,password_hash,role,warehouse_scope,mfa_secret_encrypted,session_version FROM m_admin_operators WHERE email=? AND status='active' LIMIT 1");
    mysqli_stmt_bind_param($stmt,'s',$email); @mysqli_stmt_execute($stmt);
    $operator=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if($operator && password_verify($candidate,(string)$operator['password_hash'])){
      $operator['totp_secret']=totp_secret_decrypt((string)$operator['mfa_secret_encrypted']);
      unset($operator['password_hash'],$operator['mfa_secret_encrypted']); $operator['source']='database';
      return $operator;
    }
  }
  return null;
}
/* A database operator always needs a code (one whose secret cannot be read cannot sign in); an ADMIN_OPERATORS_JSON
   operator needs one when it has a "totp_secret". */
function admin_operator_code_required(array $match): bool {
  return (string)($match['source'] ?? '') === 'database' || (string)($match['totp_secret'] ?? '') !== '';
}
/* Step 2: the six-digit code. Each code is accepted once: the time step it belongs to is remembered until it can no
   longer be valid, so a code read over a shoulder or replayed from a log does not work again (audit #116). */
function admin_operator_code_ok(array $match, $otp): bool {
  $secret = (string)($match['totp_secret'] ?? '');
  if ($secret === '') return false;
  $step = totp_verify_step($secret, (string)$otp);
  if ($step === null) return false;
  $usedKey = 'admin-code-used:'.substr(hash('sha256', (string)($match['source'] ?? '').'|'.(string)$match['id'].'|'.$step), 0, 48);
  return rate_limit($usedKey, 1, 180);   /* true the first time only; a code stays valid for at most 90 seconds */
}
/* The signed-in form of a matched operator: no secret, and 'mfa' says whether a code was checked. */
function admin_operator_finish(array $match, bool $mfa): array {
  if ($mfa && (string)($match['source'] ?? '') === 'database' && ($db = db())) {
    $touch=mysqli_prepare($db,'UPDATE m_admin_operators SET last_login_at=NOW() WHERE operator_id=?');
    if ($touch) { mysqli_stmt_bind_param($touch,'s',$match['id']); @mysqli_stmt_execute($touch); }
  }
  unset($match['totp_secret'], $match['password_hash'], $match['mfa_secret_encrypted']);
  $match['mfa'] = $mfa;
  return $match;
}
/* Email + password + code in one call. Returns the operator (with 'mfa' true or false) or null. */
function admin_operator_verify($email,$candidate,$otp=''){
  $match = admin_operator_password_match($email, $candidate);
  if (!$match) return null;
  if (!admin_operator_code_required($match)) return admin_operator_finish($match, false);
  return admin_operator_code_ok($match, $otp) ? admin_operator_finish($match, true) : null;
}
/* Admin sign-ins and failed attempts go to the audit trail the rest of the admin writes (m_member_audit, subject
   type "operator"). Never throws: a sign-in must not fail because the record could not be written. */
function admin_signin_audit(string $action, string $operatorId, array $detail): void {
  try {
    $db = db(); if (!$db) return;
    $subject = substr($operatorId !== '' ? $operatorId : 'unknown', 0, 190);
    $actor = substr($operatorId !== '' ? $operatorId : 'unknown', 0, 110);
    if (isset($detail['email'])) $detail['email'] = substr((string)$detail['email'], 0, 190);
    $detail['address'] = client_ip();
    $json = json_encode($detail, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
    $reason = $action === 'signin' ? 'Admin sign-in' : 'Admin sign-in refused';
    $stmt = @mysqli_prepare($db, 'INSERT INTO m_member_audit (subject_type,subject_id,action,detail_json,reason,operator_id) VALUES (\'operator\',?,?,?,?,?)');
    if (!$stmt) return;
    mysqli_stmt_bind_param($stmt, 'sssss', $subject, $action, $json, $reason, $actor);
    @mysqli_stmt_execute($stmt);
  } catch (Throwable $e) { /* the sign-in result stands */ }
}
function admin_operator_id(){ return (string)($_SESSION['m_admin_operator_id']??''); }
function admin_operator_role(){ return (string)($_SESSION['m_admin_role']??'legacy'); }
function admin_operator_warehouse_scope(){ $op=admin_operator_by_id(admin_operator_id()); return (string)($op['warehouse_scope']??''); }
function admin_role_allows($roles){
  $roles = is_array($roles) ? $roles : [$roles];
  return admin_operator_id() !== '' && in_array(admin_operator_role(), $roles, true);
}
function admin_operator_route_allowed($script, $role){
  $script = basename((string)$script);
  $role = strtolower((string)$role);
  if ($role === 'admin') return true;
  $routes = [
    'viewer'=>['dashboard.php','readiness.php','operations.php'],
    'support'=>['dashboard.php','readiness.php','orders.php','returns.php','challenges.php','operations.php'],
    'fulfilment'=>['dashboard.php','readiness.php','orders.php','order-entry.php','warehouse.php','label.php','returns.php','operations.php'],
    'stockist'=>['dashboard.php','readiness.php','orders.php','warehouse.php','label.php','operations.php'],
    'finance'=>['dashboard.php','readiness.php','finance.php','financial-actions.php','manual-payments.php','manual-proof.php','returns.php','reconciliation.php','compensation.php','payouts.php','orders.php','growth.php','operations.php','scheduled-jobs.php'],
    'marketing'=>['dashboard.php','readiness.php','crm.php','challenges.php','growth.php','press.php'],
  ];
  foreach (admin_modules() as $module) {
    foreach (($module['routes'] ?? []) as $moduleRole => $scripts) {
      if (!isset($routes[$moduleRole])) $routes[$moduleRole] = [];
      foreach ((array)$scripts as $moduleScript) $routes[$moduleRole][] = basename((string)$moduleScript);
    }
  }
  /* Per-page permissions narrow a role further when an admin has set them for this operator. */
  return in_array($script, $routes[$role]??[], true) && (!function_exists('members_operator_page_allowed') || members_operator_page_allowed(admin_operator_id(), $script));
}

/* ---- Country limits (Admin > Admin users, person by person or through a team) ----
   A named operator below the admin role can be limited to some countries. Every admin page that lists or changes
   orders, payments, refunds, returns, payouts, commissions, Smartships or Brand Partners applies the same limit: on
   screen, in its downloads and totals, and on every save. A record from another country reads "not found" and cannot
   be changed. No limit means every country; the admin role, the single setup login and operators configured in
   ADMIN_OPERATORS_JSON always see every country. A record with no country recorded is outside every limit, the rule
   Admin > Brand Partners already used. */
function admin_country_scope(): array {
  $id = admin_operator_id();
  if ($id === '' || admin_operator_role() === 'admin') return [];
  $scope = function_exists('members_operator_country_scope') ? members_operator_country_scope($id) : [];
  return array_values(array_filter($scope, static fn($code) => is_string($code) && preg_match('/^[A-Z]{2}$/', $code) === 1));
}
function admin_country_limited(): bool { return admin_country_scope() !== []; }
/* SQL for "this country column is inside the operator's limit"; '1=1' when there is no limit. The codes are two
   capital letters (checked above), so they are written into the SQL as literals and every query shape can use it.
   $column is always a column name chosen by the code, never input. */
function admin_country_scope_sql(string $column): string {
  $scope = admin_country_scope();
  return $scope ? $column." IN ('".implode("','", $scope)."')" : '1=1';
}
function admin_country_allowed(?string $code): bool {
  $scope = admin_country_scope();
  return !$scope || in_array(strtoupper(trim((string)$code)), $scope, true);
}
/* An order's country is the country it was sold in (m_orders.country_code). */
function admin_order_scope_sql(string $orderRefColumn): string {
  return admin_country_limited() ? 'EXISTS (SELECT 1 FROM m_orders scope_o WHERE scope_o.ref='.$orderRefColumn.' AND '.admin_country_scope_sql('scope_o.country_code').')' : '1=1';
}
/* A Brand Partner's country: the member profile country, else the country of their newest verified payout account
   (the rule support_person_visible() in m/inc/support.php uses). */
/* $memberIdColumn must name its table (alias.column) or be '?': inside these subqueries an unqualified name that is
   also a column of m_member_profiles, m_people or m_payout_profiles would bind to that inner table and match every row. */
function admin_member_country_sql(string $memberIdColumn): string {
  if ($memberIdColumn !== '?' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*\.[A-Za-z_][A-Za-z0-9_]*$/', $memberIdColumn) !== 1) throw new InvalidArgumentException('admin_member_country_sql needs alias.column, not '.$memberIdColumn);
  return "COALESCE(NULLIF((SELECT scope_p.country_code FROM m_member_profiles scope_p WHERE scope_p.member_id={$memberIdColumn} LIMIT 1),''),"
    ."(SELECT scope_v.country_code FROM m_people scope_pp JOIN m_payout_profiles scope_v ON scope_v.person_ref=scope_pp.person_ref AND scope_v.status='verified' "
    ."WHERE scope_pp.legacy_distributor_id={$memberIdColumn} ORDER BY scope_v.id DESC LIMIT 1))";
}
function admin_member_scope_sql(string $memberIdColumn): string {
  return admin_country_limited() ? admin_country_scope_sql(admin_member_country_sql($memberIdColumn)) : '1=1';
}
/* A Brand Partner payout request: the country it is paid in, else the partner's country. */
function admin_payout_scope_sql(string $countryColumn, string $memberIdColumn): string {
  return admin_country_limited() ? admin_country_scope_sql("COALESCE(NULLIF({$countryColumn},''),".admin_member_country_sql($memberIdColumn).')') : '1=1';
}
/* Single records, for the saves: true when the operator may see and change it. */
function admin_order_in_scope(mysqli $db, string $orderRef, int $orderId = 0): bool {
  if (!admin_country_limited()) return true;
  $stmt = $orderId > 0 ? $db->prepare('SELECT country_code FROM m_orders WHERE id=? LIMIT 1') : $db->prepare('SELECT country_code FROM m_orders WHERE ref=? LIMIT 1');
  if (!$stmt) return false;
  if ($orderId > 0) $stmt->bind_param('i', $orderId); else $stmt->bind_param('s', $orderRef);
  if (!$stmt->execute()) return false;
  $row = $stmt->get_result()->fetch_row();
  return $row !== null && admin_country_allowed((string)$row[0]);
}
function admin_member_in_scope(mysqli $db, string $memberId): bool {
  if (!admin_country_limited()) return true;
  if ($memberId === '') return false;
  $stmt = $db->prepare('SELECT '.admin_member_country_sql('?').' c');
  if (!$stmt) return false;
  $stmt->bind_param('ss', $memberId, $memberId);
  if (!$stmt->execute()) return false;
  $code = (string)(($stmt->get_result()->fetch_row() ?: [''])[0] ?? '');
  return $code !== '' && admin_country_allowed($code);
}
/* The plain-words line a limited operator sees in the sidebar and on pages whose totals cover their countries only. */
function admin_country_scope_label(): string {
  $scope = admin_country_scope();
  return $scope ? 'Your access covers '.implode(', ', $scope).' only.' : '';
}

/* Admin modules: every file in m/admin/modules/ returns
     ['items'=>[['section'=>'Money','label'=>'Countries & rates','href'=>'/m/admin/countries.php','key'=>'countries'], ...],
      'routes'=>['finance'=>['countries.php'], ...]]
   so a feature adds its menu entries and role permissions without editing this file.
   The admin role always has every route. */
function admin_modules(): array {
  static $modules = null;
  if ($modules !== null) return $modules;
  $modules = [];
  $files = glob(__DIR__.'/modules/*.php') ?: [];
  sort($files, SORT_STRING);
  foreach ($files as $file) {
    $module = require $file;
    if (is_array($module)) $modules[basename($file, '.php')] = $module;
  }
  return $modules;
}

/* Tiny query helpers (read-only; all writes use prepared statements in the pages). */
function a_scalar($sql, $def=0){ $l=db(); if(!$l) return $def; $q=@mysqli_query($l,$sql); if(!$q) return $def; $r=mysqli_fetch_row($q); return ($r && $r[0]!==null)?$r[0]:$def; }
function a_rows($sql){ $out=[]; $l=db(); if(!$l) return $out; $q=@mysqli_query($l,$sql); if($q) while($x=mysqli_fetch_assoc($q)) $out[]=$x; return $out; }

/* Status pill colour map. */
function a_pill($status){
  $s = strtolower(trim((string)$status));
  $map = [
    'approved'=>'ok','active'=>'ok','ready'=>'ok','healthy'=>'ok','pass'=>'ok','sent'=>'ok','published'=>'ok','paid'=>'ok','resumed'=>'ok',
    'pending'=>'warn','queued'=>'warn','reserved'=>'warn','draft'=>'warn','paused'=>'warn','processing'=>'warn','blocked'=>'warn','disabled'=>'warn',
    'rejected'=>'bad','failed'=>'bad','fail'=>'bad','cancelled'=>'bad','canceled'=>'bad','error'=>'bad','suppressed'=>'bad',
  ];
  $cls = $map[$s] ?? 'neu';
  return '<span class="apill '.$cls.'">'.esc($status===''?'—':us_label(str_replace('_', ' ', (string)$status))).'</span>';
}

/* The admin nav, grouped: section => [label => [href, active-key]]. Core pages are listed
   here; modules add theirs through admin_modules(). Filtered to what the role may open. */
function a_nav_sections(){
  $sections = [
    'Overview' => [
      'Dashboard'     => ['/m/admin/dashboard.php',     'dashboard'],
      'Release readiness' => ['/m/admin/readiness.php',  'readiness'],
      'Scheduled jobs' => ['/m/admin/scheduled-jobs.php', 'scheduled-jobs'],
    ],
    'Orders' => [
      'Orders'        => ['/m/admin/orders.php',        'orders'],
      'Enter order'   => ['/m/admin/order-entry.php',    'order-entry'],
      'Warehouse'     => ['/m/admin/warehouse.php',     'warehouse'],
      'Returns / RMA' => ['/m/admin/returns.php',       'returns'],
      'Subscriptions' => ['/m/admin/subscriptions.php',  'subscriptions'],
    ],
    'Catalog' => [
      'Products'      => ['/m/admin/products.php',       'products'],
      'Reviews'       => ['/m/admin/reviews.php',        'reviews'],
      'Claims'        => ['/m/admin/claims.php',         'claims'],
      'Offers'        => ['/m/admin/offers.php',         'offers'],
      'Promos'        => ['/m/admin/promos.php',          'promos'],
      'Landing'       => ['/m/admin/landing.php',        'landing'],
    ],
    'Money' => [
      'Finance'       => ['/m/admin/finance.php',        'finance'],
      'Manual payments' => ['/m/admin/manual-payments.php', 'manual-payments'],
      'Financial actions' => ['/m/admin/financial-actions.php', 'financial-actions'],
      'Reconciliation' => ['/m/admin/reconciliation.php', 'reconciliation'],
      'MLM compensation' => ['/m/admin/compensation.php', 'compensation'],
      'Payouts'       => ['/m/admin/payouts.php',         'payouts'],
      'Partner earnings' => ['/m/admin/commission.php',  'commission'],
    ],
    'People' => [
      'Customers'     => ['/m/admin/customers.php',     'customers'],
      'Partners'      => ['/m/admin/affiliates.php',    'affiliates'],
      'Add Brand Partner' => ['/m/admin/distributor-entry.php', 'distributor-entry'],
      'Network & migration' => ['/m/admin/operations.php', 'operations'],
      'Leads'         => ['/m/admin/leads.php',          'leads'],
      'CRM & lifecycle' => ['/m/admin/crm.php',          'crm'],
    ],
    'Marketing' => [
      'Broadcast'     => ['/m/admin/broadcast.php',       'broadcast'],
      'Challenges'     => ['/m/admin/challenges.php',   'challenges'],
      'Growth numbers' => ['/m/admin/growth.php',       'growth'],
      'Press logos'    => ['/m/admin/press.php',        'press'],
    ],
    'Settings' => [
      'Admin users'   => ['/m/admin/admin-users.php',   'admin-users'],
      'Audit log'     => ['/m/admin/audit.php',         'audit'],
    ],
  ];
  foreach (admin_modules() as $module) {
    foreach (($module['items'] ?? []) as $item) {
      $section = (string)($item['section'] ?? 'Settings');
      if (!isset($sections[$section])) $sections[$section] = [];
      $sections[$section][(string)$item['label']] = [(string)$item['href'], (string)$item['key']];
    }
  }
  if (!admin_operator_auth_requested() || admin_operator_role() === 'admin') return $sections;
  foreach ($sections as $section => $items) {
    $sections[$section] = array_filter($items, static function($meta){
      return admin_operator_route_allowed(basename($meta[0]), admin_operator_role());
    });
    if (!$sections[$section]) unset($sections[$section]);
  }
  return $sections;
}

/* Flat label => [href, active-key] view of the same navigation. */
function a_nav(){
  $flat = [];
  foreach (a_nav_sections() as $items) foreach ($items as $label => $meta) $flat[$label] = $meta;
  return $flat;
}

/* Render <html><head> + left sidebar, then OPEN the <main> content region.
   $active matches the nav key (e.g. 'orders'); pages set it before calling. */
function admin_head($title, $active=''){
  $t = esc($title);
  echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
     . '<meta name="viewport" content="width=device-width, initial-scale=1">'
     . '<title>'.$t.' · Upward Admin</title>'
     . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
     . '<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:ital,wght@0,400;0,600;0,700;0,800;1,700&display=swap" rel="stylesheet">'
     . '<link rel="stylesheet" href="/m/inc/theme.css?v='.@filemtime(__DIR__.'/../inc/theme.css').'">'
     . '<style>'
     . '.dsec-label{font-size:1rem;color:var(--ink);font-weight:800;margin:1.4rem 0 .7rem}'
     . '.dgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px}'
     . '.dstat{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:18px}'
     . '.dlab{font-size:.86rem;color:var(--muted);font-weight:700}'
     . '.dval{font-family:var(--font);font-weight:800;font-variant-numeric:tabular-nums;font-size:1.85rem;color:var(--ink);line-height:1.1;margin-top:.2rem}'
     . '.dsub{font-size:.82rem;color:var(--muted);margin-top:.2rem}'
     . '.dcols{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:1.6rem}@media(max-width:900px){.dcols{grid-template-columns:1fr}}'
     . '.dpanel{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:20px}'
     . '.dpanel h3{font-family:var(--font);font-weight:800;font-size:1.1rem;margin-bottom:.8rem;color:var(--ink)}'
     . '.dtable{width:100%;border-collapse:collapse;font-size:.85rem}'
     . '.dtable th{text-align:left;color:var(--muted);font-weight:700;font-size:.82rem;padding:.4rem .5rem;border-bottom:1px solid var(--line)}'
     . '.dtable td{padding:.5rem .5rem;border-bottom:1px solid var(--line);color:var(--ink);vertical-align:top}'
     . '.dtable tr:last-child td{border-bottom:0}.dtable a{color:var(--link);font-weight:700}'
     . '.asearch{display:flex;gap:.5rem;margin-bottom:1rem;max-width:460px;align-items:center}'
     . '.asearch input{flex:1;border:1px solid var(--line);border-radius:8px;padding:.6rem .8rem;font-family:inherit}'
     . '</style>'
     . '</head><body class="adm">';
  echo '<div class="adm-shell">';
  /* sidebar */
  echo '<aside class="adm-side">';
  echo '<a class="adm-brand" href="/m/admin/dashboard.php"><span class="adm-mark">&#9728;</span><span>Upward<small>Admin</small></span></a>';
  if (admin_country_limited()) echo '<p class="adm-scope" data-q="country-scope" style="font-size:.8rem;color:var(--muted);margin:.2rem .7rem .4rem">'.esc(admin_country_scope_label()).'</p>';
  echo '<nav class="adm-nav">';
  /* a sign-in with no authenticator code on the live site sees only the one page it can open */
  $navSections = admin_session_setup_only() ? ['Settings' => ['Admin users' => ['/m/admin/admin-users.php', 'admin-users']]] : a_nav_sections();
  foreach ($navSections as $section => $items) {
    echo '<div class="adm-nav-section" style="font-size:.82rem;color:var(--muted);font-weight:800;margin:1rem .7rem .3rem">'.esc($section).'</div>';
    foreach ($items as $label => $meta) {
      $on = ($active === $meta[1]) ? ' class="on"' : '';
      echo '<a href="'.esc($meta[0]).'"'.$on.'>'.esc($label).'</a>';
    }
  }
  echo '<form method="post" action="/m/admin/logout.php" style="margin:0">'
     . '<input type="hidden" name="csrf" value="'.esc(csrf_token()).'">'
     . '<button class="adm-logout" type="submit" style="border:0;background:transparent;width:100%;text-align:left;cursor:pointer">Logout</button>'
     . '</form>';
  echo '</nav>';
  echo '<a class="adm-store" href="/m/index.php" target="_blank" rel="noopener">View storefront ↗</a>';
  echo '</aside>';
  /* main */
  echo '<main class="adm-main">';
}

/* Standard page header inside <main>. */
function admin_pagehead($title, $sub=''){
  echo '<header class="adm-head"><h1>'.esc($title).'</h1>';
  if ($sub !== '') echo '<p>'.esc($sub).'</p>';
  echo '</header>';
}

function admin_foot(){
  echo '</main></div></body></html>';
}
