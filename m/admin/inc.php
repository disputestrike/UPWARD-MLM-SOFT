<?php
/* UPWARD admin backend — shared bootstrap.
   Pulls the storefront auth layer (session, db(), esc(), money(), csrf_token/csrf_ok).
   Every NON-LOGIN admin page must call admin_guard() as its first statement. */
require_once __DIR__.'/../inc/auth.php';

/* Gate: only a logged-in admin (separate session flag, NOT a customer login) may proceed. */
function admin_guard(){
  if (empty($_SESSION['m_admin'])) { header('Location: /m/admin/index.php'); exit; }
}

/* The shared admin password (env override; safe default for local dev). */
function admin_pass(){ $p = getenv('ADMIN_PASS'); return ($p !== false && $p !== '') ? $p : 'upward-admin-2026'; }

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
    'Orders'        => ['/m/admin/orders.php',        'orders'],
    'Products'      => ['/m/admin/products.php',       'products'],
    'Reviews'       => ['/m/admin/reviews.php',        'reviews'],
    'Claims'        => ['/m/admin/claims.php',         'claims'],
    'Offers'        => ['/m/admin/offers.php',         'offers'],
    'Subscriptions' => ['/m/admin/subscriptions.php',  'subscriptions'],
    'Leads'         => ['/m/admin/leads.php',          'leads'],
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
  echo '<a class="adm-logout" href="/m/admin/logout.php">Logout</a>';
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
