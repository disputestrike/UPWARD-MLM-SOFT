<?php
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
@ini_set('display_errors', 0);

/* --- self-contained DB layer (env-aware for Railway, Docker defaults) --- */
function db() {
  static $l = null;
  if ($l === null) {
    $l = @mysqli_connect(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'root',
                         getenv('DB_PASS') ?: 'root@max05', getenv('DB_NAME') ?: 'upwardint24_upward');
    if ($l) @mysqli_set_charset($l, 'utf8mb4');
  }
  return $l;
}
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n){ return '$'.number_format((float)$n, 2); }
function products($where=''){ $r=[]; $l=db(); if(!$l) return $r;
  $q=@mysqli_query($l, "select product_id,product_name,price,points,bv,image,description,category from eshop_products ".$where);
  if($q) while($x=mysqli_fetch_assoc($q)) $r[]=$x; return $r; }
function product($id){ $l=db(); if(!$l) return null; $id=(int)$id;
  $q=@mysqli_query($l, "select * from eshop_products where product_id=$id limit 1"); return $q?mysqli_fetch_assoc($q):null; }
function pimg($row){ $f=trim($row['image']??''); if($f!=='' && strtoupper($f)!=='N/A') return '/cmsadmin/product_images/'.rawurlencode($f); return ''; }
function ppoints($row){ $p=(float)($row['points']??0); return $p>0?$p:(float)($row['bv']??0); }
function ptint($id){ return 'tint'.((((int)$id)%6)+1); }
function pbottle($nm,$tint){ return '<div class="bottle '.$tint.'"><div class="cap"></div><div class="jar"></div><div class="label"><div class="t">Upward</div><div class="b">'.esc($nm).'</div><div class="r"></div></div></div>'; }
function pcard($p){ $id=(int)$p['product_id']; $nm=esc($p['product_name']); $img=pimg($p);
  $pic = $img ? '<img src="'.$img.'" alt="'.$nm.'" loading="lazy">' : pbottle($p['product_name'], ptint($id));
  echo '<div class="pcard"><a class="pic" href="/m/product.php?id='.$id.'">'.$pic.'</a>'
     .'<div class="pb"><a href="/m/product.php?id='.$id.'"><h3>'.$nm.'</h3></a>'
     .'<div class="rate"><span class="s">★★★★★</span> 4.8</div>'
     .'<div class="price">'.money($p['price']).'</div>'
     .'<a class="btn btn-teal add" href="/m/add.php?id='.$id.'">Add to Bag</a></div></div>'; }

$GOAL_LABELS=['weight'=>'Weight Loss','energy'=>'Energy','gut'=>'Gut Health','sleep'=>'Sleep & Stress','joints'=>'Joints & Mobility','immunity'=>'Immunity','focus'=>'Focus','reset'=>'Bundles & Resets'];
$GOAL_KW=['weight'=>['therma','slim','weight','fat'],'energy'=>['onfire','innergy','cellife','thrive','mct','infuze','energy'],'gut'=>['probiotic','pb-30','detox','gut','cleanse'],'sleep'=>['rene','adaptogen','serene'],'joints'=>['joint','restore','sygnal','pain'],'immunity'=>['thrive','probiotic','immune'],'focus'=>['cellife','rene','focus','mind'],'reset'=>['bundle','reset','master','recharge','pack','hydrate']];

$cartCount = array_sum(array_map('intval', $_SESSION['mcart'] ?? []));
$ACTIVE = $ACTIVE ?? '';
$PTITLE = $PTITLE ?? '';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $PTITLE ? esc($PTITLE).' · ' : '' ?>Upward Biotechnology International</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/m/inc/theme.css">
</head>
<body>
<div class="promo">FREE SHIPPING OVER <b>$99</b> &nbsp;•&nbsp; 30-DAY MONEY-BACK GUARANTEE &nbsp;•&nbsp; HONEST RECOMMENDATIONS, ALWAYS</div>
<header>
  <div class="wrap bar">
    <a href="/m/index.php" class="logo"><span class="sq">▲</span>UPWARD</a>
    <nav class="nav">
      <a href="/m/shop.php" class="<?= $ACTIVE==='shop'?'on':'' ?>">Shop</a>
      <a href="/m/shop.php?goal=weight">Weight Loss</a>
      <a href="/m/shop.php?goal=energy">Energy</a>
      <a href="/m/bundles.php" class="<?= $ACTIVE==='bundles'?'on':'' ?>">Bundles</a>
      <a href="/m/story.php" class="<?= $ACTIVE==='story'?'on':'' ?>">Our Story</a>
      <a href="/m/refer.php" class="<?= $ACTIVE==='refer'?'on':'' ?>">Refer &amp; Earn</a>
    </nav>
    <div class="hicons">
      <a href="/m/shop.php" title="Search"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="9" r="6"/><path d="M20 20l-5-5"/></svg></a>
      <a href="/login.php" title="Account"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="6" r="4"/><path d="M3 19c0-4 3.5-6 7-6s7 2 7 6"/></svg></a>
      <a href="/m/cart.php" class="cart" title="Cart"><svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 4h2l2 12h10l2-8H6"/><circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/></svg><b id="cartCount"><?= (int)$cartCount ?></b></a>
      <button class="hamb"><svg width="26" height="26" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h18M4 13h18M4 19h18"/></svg></button>
    </div>
  </div>
  <div class="subbar"><div class="wrap"><span><a href="/login.php">Sign In</a> &nbsp;|&nbsp; <a href="/register.php">Register</a></span><span><a href="/register.php">Subscribe &amp; Save <span class="amber">20%</span> on every order →</a></span></div></div>
</header>
