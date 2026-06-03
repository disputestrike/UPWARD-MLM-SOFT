<?php
/* Shared library for the modern storefront (/m/): session, DB layer, product helpers.
   Extracted from header.php so auth/mailer/cron can reuse these WITHOUT emitting HTML. */
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
@ini_set('display_errors', 0);
/* Dev: never let the browser serve a stale page (root cause of "I see no changes") */
if (PHP_SAPI !== 'cli' && !headers_sent()) { header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); }

/* --- self-contained DB layer (env-aware for Railway, Docker defaults) --- */
function db() {
  static $l = null;
  if ($l === null) {
    $port = getenv('DB_PORT'); $port = ($port !== false && $port !== '') ? (int)$port : 3306;
    $l = @mysqli_connect(getenv('DB_HOST') ?: 'db', getenv('DB_USER') ?: 'root',
                         getenv('DB_PASS') ?: 'root@max05', getenv('DB_NAME') ?: 'upwardint24_upward', $port);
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
     .'<div class="rate"><span class="s">&#9733;&#9733;&#9733;&#9733;&#9733;</span> 4.8</div>'
     .'<div class="price">'.money($p['price']).'</div>'
     .'<a class="btn btn-teal add" href="/m/add.php?id='.$id.'">Add to Bag</a></div></div>'; }

$GOAL_LABELS=['weight'=>'Weight Loss','energy'=>'Energy','gut'=>'Gut Health','sleep'=>'Sleep & Stress','joints'=>'Joints & Mobility','immunity'=>'Immunity','focus'=>'Focus','reset'=>'Bundles & Resets'];
$GOAL_KW=['weight'=>['therma','slim','weight','fat'],'energy'=>['onfire','innergy','cellife','thrive','mct','infuze','energy'],'gut'=>['probiotic','pb-30','detox','gut','cleanse'],'sleep'=>['rene','adaptogen','serene'],'joints'=>['joint','restore','sygnal','pain'],'immunity'=>['thrive','probiotic','immune'],'focus'=>['cellife','rene','focus','mind'],'reset'=>['bundle','reset','master','recharge','pack','hydrate']];
