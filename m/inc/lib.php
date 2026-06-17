<?php
/* Shared library for the modern storefront (/m/): session, DB layer, product helpers.
   Extracted from header.php so auth/mailer/cron can reuse these WITHOUT emitting HTML. */
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
@ini_set('display_errors', 0);
/* Dev: never let the browser serve a stale page (root cause of "I see no changes") */
if (PHP_SAPI !== 'cli' && !headers_sent()) { header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); }
/* Ambassador attribution: remember a ?ref= link visit so the eventual sale pays the right referrer. */
if (PHP_SAPI !== 'cli' && !empty($_GET['ref'])) { $mref = preg_replace('~[^A-Za-z0-9_-]~', '', (string)$_GET['ref']); if ($mref !== '') $_SESSION['mref'] = substr($mref, 0, 40); }

/* --- self-contained DB layer (env-aware for Railway, Docker defaults) --- */
/* Resolve DB settings from ANY common env scheme: our DB_ vars, Railway's MYSQL_ vars,
   or a connection URL (DATABASE_URL / MYSQL_URL). Falls back to the local Docker defaults. */
function db_config() {
  static $c = null;
  if ($c !== null) return $c;
  $first = function() { foreach (func_get_args() as $k) { $v = getenv($k); if ($v !== false && $v !== '') return $v; } return null; };
  $url = $first('DB_URL', 'MYSQL_URL', 'DATABASE_URL');
  $u = $url ? @parse_url($url) : false; if (!is_array($u)) $u = [];
  $c = [
    'host' => $first('DB_HOST','MYSQLHOST','MYSQL_HOST') ?: ($u['host'] ?? null) ?: 'db',
    'user' => $first('DB_USER','MYSQLUSER','MYSQL_USER') ?: ($u['user'] ?? null) ?: 'root',
    'pass' => $first('DB_PASS','DB_PASSWORD','MYSQLPASSWORD','MYSQL_PASSWORD') ?: ($u['pass'] ?? null) ?: 'root@max05',
    'name' => $first('DB_NAME','MYSQLDATABASE','MYSQL_DATABASE') ?: (isset($u['path']) ? ltrim($u['path'],'/') : null) ?: 'upwardint24_upward',
    'port' => (int)($first('DB_PORT','MYSQLPORT','MYSQL_PORT') ?: ($u['port'] ?? null) ?: 3306),
  ];
  return $c;
}
function db() {
  static $l = null;
  if ($l === null) {
    $c = db_config();
    $l = @mysqli_connect($c['host'], $c['user'], $c['pass'], $c['name'], $c['port']);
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
function pimg($row){ $f=trim($row['image']??''); if($f!=='' && strtoupper($f)!=='N/A') return '/m/img.php?f='.rawurlencode($f); return ''; }
function ppoints($row){ $p=(float)($row['points']??0); return $p>0?$p:(float)($row['bv']??0); }
function ptint($id){ return 'tint'.((((int)$id)%6)+1); }
function pbottle($nm,$tint){ return '<div class="bottle '.$tint.'"><div class="cap"></div><div class="jar"></div><div class="label"><div class="t">Upward</div><div class="b">'.esc($nm).'</div><div class="r"></div></div></div>'; }
/* Real lifestyle photo as placeholder for every product (gummy-type -> ACV, else capsules -> Thrive). */
function pphoto($p){ $nm=strtolower($p['product_name']??'');
  if(strpos($nm,'gumm')!==false||strpos($nm,'vinegar')!==false||strpos($nm,'acv')!==false||strpos($nm,'innergy')!==false||strpos($nm,'infuze')!==false) return '/m/assets/acv.jpg';
  return '/m/assets/thrive.jpg'; }
function pcard($p){ $id=(int)$p['product_id']; $nm=esc($p['product_name']);
  echo '<div class="pcard"><a class="pic cover" href="/m/product.php?id='.$id.'"><img src="'.pphoto($p).'" alt="'.$nm.'" loading="lazy"></a>'
     .'<div class="pb"><a href="/m/product.php?id='.$id.'"><h3>'.$nm.'</h3></a>'
     .'<div class="rate"><span class="s">&#9733;&#9733;&#9733;&#9733;&#9733;</span> Member-rated</div>'
     .'<div class="price">'.money($p['price']).'</div>'
     .'<a class="btn btn-teal add" href="/m/add.php?id='.$id.'">Add to Bag</a></div></div>'; }

$GOAL_LABELS=['weight'=>'Weight Loss','energy'=>'Energy','gut'=>'Gut Health','sleep'=>'Sleep & Stress','joints'=>'Joints & Mobility','immunity'=>'Immunity','focus'=>'Focus','reset'=>'Bundles & Resets'];
$GOAL_KW=['weight'=>['therma','slim','weight','fat'],'energy'=>['onfire','innergy','cellife','thrive','mct','infuze','energy'],'gut'=>['probiotic','pb-30','detox','gut','cleanse'],'sleep'=>['rene','adaptogen','serene'],'joints'=>['joint','restore','sygnal','pain'],'immunity'=>['thrive','probiotic','immune'],'focus'=>['cellife','rene','focus','mind'],'reset'=>['bundle','reset','master','recharge','pack','hydrate']];

/* Product LINES — the new Upward family. Each line is a collection page (m/collection.php?line=key). */
$LINES = [
  'capsules' => ['key'=>'capsules','name'=>'Capsules','brand'=>'Upward','tag'=>'Adaptogenic daily essentials for steady energy, immunity &amp; calm.','accent'=>'#c0392b','accentd'=>'#9c2c20','tint'=>'#fbe7e2','img'=>'/m/assets/thrive.jpg','where'=>" where price>0 and product_name<>'' and product_name<>'aa' and lower(product_name) not like '%gumm%' ",'soon'=>false],
  'gummies'  => ['key'=>'gummies','name'=>'Gummies','brand'=>'Upward','tag'=>'Daily wellness, made delicious. All the benefits, none of the bite.','accent'=>'#d56a26','accentd'=>'#b1531a','tint'=>'#fbe9d8','img'=>'/m/assets/acv.jpg','where'=>" where price>0 and (lower(product_name) like '%gumm%' or lower(product_name) like '%vinegar%') ",'soon'=>false],
  'skincare' => ['key'=>'skincare','name'=>'Skincare','brand'=>'Upward','tag'=>'Clinical, ingredient-first skincare. Backed by science, kind to skin.','accent'=>'#41607080','accentd'=>'#3c5667','tint'=>'#e9f0f4','img'=>'','soon'=>true],
  'shysh'    => ['key'=>'shysh','name'=>'SHYSH','brand'=>'Snatchware','tag'=>'Sculpting bodywear that makes them say it. Confidence you can wear.','accent'=>'#9a8268','accentd'=>'#6b5a49','tint'=>'#efe7dd','img'=>'','soon'=>true],
];
