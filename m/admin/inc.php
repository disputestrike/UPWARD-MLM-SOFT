<?php
/* UPWARD admin backend — shared bootstrap.
   Pulls the storefront auth layer (session, db(), esc(), money(), csrf_token/csrf_ok).
   Every NON-LOGIN admin page must call admin_guard() as its first statement. */
require_once __DIR__.'/../inc/auth.php';
require_once __DIR__.'/../inc/totp.php';

/* Gate: only a logged-in admin (separate session flag, NOT a customer login) may proceed. */
function admin_guard(){
  if (empty($_SESSION['m_admin'])) { header('Location: /m/admin/index.php'); exit; }
  $now = time();
  $last = (int)($_SESSION['m_admin_last_seen'] ?? 0);
  $born = (int)($_SESSION['m_admin_authenticated_at'] ?? 0);
  if ($last < $now - 1800 || $born < $now - 43200) {
    unset($_SESSION['m_admin'], $_SESSION['m_admin_last_seen'], $_SESSION['m_admin_authenticated_at'], $_SESSION['m_admin_operator_id'], $_SESSION['m_admin_role'], $_SESSION['m_admin_email'], $_SESSION['m_admin_session_version']);
    header('Location: /m/admin/index.php?expired=1'); exit;
  }
  if (admin_operator_auth_requested()) {
    $operator = admin_operator_by_id((string)($_SESSION['m_admin_operator_id'] ?? ''));
    if (!$operator ||
        !hash_equals($operator['role'], (string)($_SESSION['m_admin_role'] ?? '')) ||
        !hash_equals($operator['email'], (string)($_SESSION['m_admin_email'] ?? '')) ||
        (int)($operator['session_version']??1) !== (int)($_SESSION['m_admin_session_version']??1)) {
      unset($_SESSION['m_admin'], $_SESSION['m_admin_last_seen'], $_SESSION['m_admin_authenticated_at'], $_SESSION['m_admin_operator_id'], $_SESSION['m_admin_role'], $_SESSION['m_admin_email'], $_SESSION['m_admin_session_version']);
      header('Location: /m/admin/index.php?revoked=1'); exit;
    }
    $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
    if ($script !== '' && !admin_operator_route_allowed($script, $operator['role'])) {
      http_response_code(403);
      header('Content-Type: text/plain; charset=utf-8');
      echo 'Your operator role does not permit this admin route.';
      exit;
    }
  }
  $_SESSION['m_admin_last_seen'] = $now;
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
    $operators[] = ['id'=>$id,'email'=>$email,'password_hash'=>$hash,'role'=>$role,'warehouse_scope'=>(string)($operator['warehouse_scope']??''),'session_version'=>1,'source'=>'environment'];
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
function admin_operators(){
  return array_merge(admin_operators_parse((string)(getenv('ADMIN_OPERATORS_JSON') ?: '')),admin_db_operators());
}
function admin_operator_auth_requested(){
  if(trim((string)(getenv('ADMIN_OPERATORS_JSON') ?: ''))!=='')return true;
  return count(admin_db_operators())>0;
}
function admin_operator_auth_configured(){ return count(admin_operators()) > 0; }
function admin_operator_by_id($id){
  $id = (string)$id;
  foreach (admin_operators() as $operator) {
    if (hash_equals($operator['id'], $id)) {
      unset($operator['password_hash']);
      return $operator;
    }
  }
  return null;
}
function admin_operator_verify($email,$candidate,$otp=''){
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
      $secret=totp_secret_decrypt((string)$operator['mfa_secret_encrypted']);
      if($secret!=='' && totp_verify($secret,$otp)){
        $touch=mysqli_prepare($db,'UPDATE m_admin_operators SET last_login_at=NOW() WHERE operator_id=?');
        mysqli_stmt_bind_param($touch,'s',$operator['id']); @mysqli_stmt_execute($touch);
        unset($operator['password_hash'],$operator['mfa_secret_encrypted']); $operator['source']='database'; return $operator;
      }
    }
  }
  return null;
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
    'fulfilment'=>['dashboard.php','readiness.php','orders.php','order-entry.php','warehouse.php','returns.php','operations.php'],
    'stockist'=>['dashboard.php','readiness.php','orders.php','warehouse.php','operations.php'],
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
  return '<span class="apill '.$cls.'">'.esc($status===''?'—':$status).'</span>';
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
    'Catalogue' => [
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
  echo '<nav class="adm-nav">';
  foreach (a_nav_sections() as $section => $items) {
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
