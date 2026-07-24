<?php
/* UPWARD admin backend — shared bootstrap.
   Pulls the storefront auth layer (session, db(), esc(), money(), csrf_token/csrf_ok).
   Every NON-LOGIN admin page must call admin_guard() as its first statement. */
require_once __DIR__.'/../inc/auth.php';

/* Gate: only a logged-in admin (separate session flag, NOT a customer login) may proceed. */
function admin_guard(){
  if (empty($_SESSION['m_admin'])) { header('Location: /m/admin/index.php'); exit; }
  $now = time();
  $last = (int)($_SESSION['m_admin_last_seen'] ?? 0);
  $born = (int)($_SESSION['m_admin_authenticated_at'] ?? 0);
  if ($last < $now - 1800 || $born < $now - 43200) {
    unset($_SESSION['m_admin'], $_SESSION['m_admin_last_seen'], $_SESSION['m_admin_authenticated_at']);
    header('Location: /m/admin/index.php?expired=1'); exit;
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

/* Tiny query helpers (read-only; all writes use prepared statements in the pages). */
function a_scalar($sql, $def=0){ $l=db(); if(!$l) return $def; $q=@mysqli_query($l,$sql); if(!$q) return $def; $r=mysqli_fetch_row($q); return ($r && $r[0]!==null)?$r[0]:$def; }
function a_rows($sql){ $out=[]; $l=db(); if(!$l) return $out; $q=@mysqli_query($l,$sql); if($q) while($x=mysqli_fetch_assoc($q)) $out[]=$x; return $out; }

/* Status pill colour map. */
function a_pill($status){
  $s = strtolower(trim((string)$status));
  $map = [
    'approved'=>'ok','active'=>'ok','sent'=>'ok','published'=>'ok','paid'=>'ok','resumed'=>'ok',
    'pending'=>'warn','queued'=>'warn','reserved'=>'warn','draft'=>'warn','paused'=>'warn','processing'=>'warn',
    'rejected'=>'bad','failed'=>'bad','cancelled'=>'bad','canceled'=>'bad','error'=>'bad','suppressed'=>'bad',
  ];
  $cls = $map[$s] ?? 'neu';
  return '<span class="apill '.$cls.'">'.esc($status===''?'—':$status).'</span>';
}

/* The admin nav — label => [href, active-key]. */
function a_nav(){
  return [
    'Dashboard'     => ['/m/admin/dashboard.php',     'dashboard'],
    'Finance'       => ['/m/admin/finance.php',        'finance'],
    'Customers'     => ['/m/admin/customers.php',     'customers'],
    'Affiliates'    => ['/m/admin/affiliates.php',    'affiliates'],
    'Commission'    => ['/m/admin/commission.php',     'commission'],
    'Payouts'       => ['/m/admin/payouts.php',         'payouts'],
    'Orders'        => ['/m/admin/orders.php',        'orders'],
    'Products'      => ['/m/admin/products.php',       'products'],
    'Reviews'       => ['/m/admin/reviews.php',        'reviews'],
    'Claims'        => ['/m/admin/claims.php',         'claims'],
    'Offers'        => ['/m/admin/offers.php',         'offers'],
    'Promos'        => ['/m/admin/promos.php',          'promos'],
    'Subscriptions' => ['/m/admin/subscriptions.php',  'subscriptions'],
    'Leads'         => ['/m/admin/leads.php',          'leads'],
    'Broadcast'     => ['/m/admin/broadcast.php',       'broadcast'],
    'Landing'       => ['/m/admin/landing.php',        'landing'],
  ];
}

/* Render <html><head> + left sidebar, then OPEN the <main> content region.
   $active matches the nav key (e.g. 'orders'); pages set it before calling. */
function admin_head($title, $active=''){
  $t = esc($title);
  echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
     . '<meta name="viewport" content="width=device-width, initial-scale=1">'
     . '<title>'.$t.' · Upward Admin</title>'
     . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
     . '<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">'
     . '<link rel="stylesheet" href="/m/inc/theme.css?v='.@filemtime(__DIR__.'/../inc/theme.css').'">'
     . '<style>'
     . '.dsec-label{font-size:.7rem;letter-spacing:.18em;text-transform:uppercase;color:var(--muted);font-weight:700;margin:1.4rem 0 .7rem}'
     . '.dgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px}'
     . '.dstat{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:18px}'
     . '.dlab{font-size:.72rem;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.04em}'
     . '.dval{font-family:Fraunces,serif;font-weight:600;font-size:1.85rem;color:var(--ink);line-height:1.1;margin-top:.2rem}'
     . '.dsub{font-size:.74rem;color:var(--muted);margin-top:.2rem}'
     . '.dcols{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:1.6rem}@media(max-width:900px){.dcols{grid-template-columns:1fr}}'
     . '.dpanel{background:var(--paper);border:1px solid var(--line);border-radius:14px;padding:20px}'
     . '.dpanel h3{font-family:Fraunces,serif;font-weight:600;font-size:1.1rem;margin-bottom:.8rem;color:var(--ink)}'
     . '.dtable{width:100%;border-collapse:collapse;font-size:.85rem}'
     . '.dtable th{text-align:left;color:var(--muted);font-weight:600;font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;padding:.4rem .5rem;border-bottom:1px solid var(--line)}'
     . '.dtable td{padding:.5rem .5rem;border-bottom:1px solid var(--line);color:var(--ink);vertical-align:top}'
     . '.dtable tr:last-child td{border-bottom:0}.dtable a{color:var(--forest);font-weight:600}'
     . '.asearch{display:flex;gap:.5rem;margin-bottom:1rem;max-width:460px;align-items:center}'
     . '.asearch input{flex:1;border:1px solid var(--line);border-radius:8px;padding:.6rem .8rem;font-family:inherit}'
     . '</style>'
     . '</head><body class="adm">';
  echo '<div class="adm-shell">';
  /* sidebar */
  echo '<aside class="adm-side">';
  echo '<a class="adm-brand" href="/m/admin/dashboard.php"><span class="adm-mark">▲</span><span>UPWARD<small>Admin</small></span></a>';
  echo '<nav class="adm-nav">';
  foreach (a_nav() as $label => $meta) {
    $on = ($active === $meta[1]) ? ' class="on"' : '';
    echo '<a href="'.esc($meta[0]).'"'.$on.'>'.esc($label).'</a>';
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
