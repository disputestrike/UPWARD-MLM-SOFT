<?php
/* Shared library for the modern storefront (/m/): session, DB layer, product helpers.
   Extracted from header.php so auth/mailer/cron can reuse these WITHOUT emitting HTML. */

/*
 * The application consistently checks mysqli return values and handles
 * optional read models as unavailable. PHP 8.1+ changed mysqli's default to
 * exception mode, which can otherwise turn a missing optional table into a
 * truncated HTTP 200 response before our fail-safe branches run.
 */
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);

function app_env(){
  $v = strtolower(trim((string)(getenv('APP_ENV') ?: 'production')));
  return in_array($v, ['local','development','test','production'], true) ? $v : 'production';
}
function app_is_production(){ return app_env() === 'production'; }
function env_decimal($name, $minimum=0.0, $maximum=null){
  $raw = trim((string)(getenv($name) ?: ''));
  if ($raw === '' || !is_numeric($raw)) return null;
  $value = (float)$raw;
  if ($value < (float)$minimum || ($maximum !== null && $value > (float)$maximum)) return null;
  return $value;
}
function subscription_discount_percent(){ return env_decimal('SUBSCRIPTION_DISCOUNT_PERCENT', 0, 30); }
function subscription_discount_rate(){
  $percent = subscription_discount_percent();
  return $percent === null ? 0.0 : $percent / 100;
}
function shipping_flat_rate(){ return env_decimal('SHIPPING_FLAT_RATE', 0, 500); }
function free_shipping_threshold(){ return env_decimal('FREE_SHIPPING_THRESHOLD', 0, 10000); }
function shipping_config_ready(){
  return shipping_flat_rate() !== null
    && trim((string)(getenv('FULFILLMENT_APPROVAL_REF') ?: '')) !== '';
}
function shipping_for_subtotal($subtotal){
  $subtotal = max(0.0, (float)$subtotal);
  if ($subtotal <= 0) return 0.0;
  $flat = shipping_flat_rate();
  if ($flat === null) return 0.0;
  $threshold = free_shipping_threshold();
  if ($threshold !== null && $threshold > 0 && $subtotal >= $threshold) return 0.0;
  return round($flat, 2);
}
function subscriptions_enabled(){
  return (string)(getenv('SUBSCRIPTIONS_ENABLED') ?: '') === '1'
    && subscription_discount_percent() !== null
    && trim((string)(getenv('SUBSCRIPTION_APPROVAL_REF') ?: '')) !== ''
    && trim((string)(getenv('SUBSCRIPTION_PRICING_APPROVAL_REF') ?: '')) !== '';
}
function concierge_enabled(){ return (string)(getenv('CONCIERGE_ENABLED') ?: '') === '1'; }
function checkout_enabled(){
  return (string)(getenv('CHECKOUT_ENABLED') ?: '') === '1'
    && shipping_config_ready()
    && trim((string)(getenv('PRICING_APPROVAL_REF') ?: '')) !== '';
}
function payouts_enabled(){ return (string)(getenv('PAYOUTS_ENABLED') ?: '') === '1'; }
function commissions_enabled(){ return (string)(getenv('COMMISSIONS_ENABLED') ?: '') === '1'; }
function promotions_enabled(){ return (string)(getenv('PROMOTIONS_ENABLED') ?: '') === '1'; }
function impact_program_enabled(){ return (string)(getenv('IMPACT_PROGRAM_ENABLED') ?: '') === '1'; }
function public_product_ids(){
  $raw = trim((string)(getenv('PUBLIC_PRODUCT_IDS') ?: ''));
  if ($raw === '') return [];
  $ids = [];
  foreach (explode(',', $raw) as $value) {
    $value = trim($value);
    if ($value !== '' && ctype_digit($value) && (int)$value > 0) $ids[(int)$value] = true;
  }
  return array_keys($ids);
}
function catalog_product_digest($row){
  if(!is_array($row)) return '';
  $snapshot=[
    'product_id'=>(int)($row['product_id']??0),'product_name'=>trim((string)($row['product_name']??'')),
    'price'=>number_format((float)($row['price']??0),2,'.',''),'points'=>number_format((float)($row['points']??0),4,'.',''),
    'bv'=>number_format((float)($row['bv']??0),4,'.',''),'qty'=>(int)($row['qty']??0),
    'status'=>(string)($row['status']??'0'),'sku'=>trim((string)($row['sku']??'')),
    'category'=>trim((string)($row['category']??'')),'description'=>(string)($row['description']??''),'image'=>trim((string)($row['image']??'')),
  ];
  return hash('sha256',json_encode($snapshot,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
}
function catalog_publications($refresh=false){
  if($refresh||!isset($GLOBALS['upward_catalog_publications'])){
    $GLOBALS['upward_catalog_publications']=[];$l=db();
    if($l){$q=@mysqli_query($l,"SELECT product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256 FROM m_catalog_publications");if($q)while($row=mysqli_fetch_assoc($q))$GLOBALS['upward_catalog_publications'][(int)$row['product_id']]=$row;}
  }
  return $GLOBALS['upward_catalog_publications'];
}
function catalog_publication($id){$rows=catalog_publications();return $rows[(int)$id]??null;}
function catalog_product_allowed($id){
  $ids = public_product_ids();
  $publication=catalog_publication((int)$id);
  if($publication)return $publication['publication_status']==='published';
  if (!$ids && !app_is_production()) return true;
  return in_array((int)$id, $ids, true);
}
function catalog_product_row_available($row){
  if (!is_array($row) || !catalog_product_allowed($row['product_id']??0)) return false;
  $name = strtolower(trim((string)($row['product_name']??'')));
  $publication=catalog_publication((int)($row['product_id']??0));
  $publishedValid=!$publication||$publication['publication_status']!=='published'||hash_equals((string)$publication['product_sha256'],catalog_product_digest($row));
  return $publishedValid&&(string)($row['status']??'0') !== '0' && (float)($row['price']??0) > 0 && $name !== '' && $name !== 'aa';
}
function catalog_gate_ready(){
  if(count(public_product_ids())>0)return true;
  foreach(catalog_publications() as $row)if($row['publication_status']==='published')return true;
  return false;
}
function storefront_enabled(){
  if (!app_is_production()) return true;
  return (string)(getenv('STOREFRONT_ENABLED') ?: '') === '1' && catalog_gate_ready();
}
function public_storefront_guard(){
  if (storefront_enabled()) return;
  http_response_code(503);
  header('Retry-After: 3600');
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Upward is temporarily unavailable while we complete security and compliance upgrades.';
  exit;
}
function canonical_base_url(){
  $base = rtrim(trim((string)(getenv('APP_URL') ?: '')), '/');
  $parts = $base === '' ? false : @parse_url($base);
  if (is_array($parts) && !empty($parts['host']) && in_array(strtolower((string)($parts['scheme'] ?? '')), ['http','https'], true)) return $base;
  return app_is_production() ? '' : 'http://localhost:8080';
}
function request_is_https(){
  if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
  return strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}
function client_ip(){
  $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
  if ((getenv('TRUST_PROXY_HEADERS') ?: '') === '1') {
    $forwarded = (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
    if (strpos($forwarded, ',') !== false) $forwarded = trim(explode(',', $forwarded)[0]);
    if (filter_var($forwarded, FILTER_VALIDATE_IP)) $ip = $forwarded;
  }
  return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

if (session_status() !== PHP_SESSION_ACTIVE) {
  @ini_set('session.use_strict_mode', '1');
  @ini_set('session.use_only_cookies', '1');
  if (!headers_sent()) {
    @session_name('upward_session');
    @session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'secure'=>request_is_https(),'samesite'=>'Lax']);
  }
  @session_start();
}
@ini_set('display_errors', 0);
/* Dev: never let the browser serve a stale page (root cause of "I see no changes") */
if (PHP_SAPI !== 'cli' && !headers_sent()) { header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0'); }
/* Ambassador attribution: remember a ?ref= link visit so the eventual sale pays the right referrer. */
if (PHP_SAPI !== 'cli' && !empty($_GET['ref'])) { $mref = preg_replace('~[^A-Za-z0-9_-]~', '', (string)$_GET['ref']); if ($mref !== '') $_SESSION['mref'] = substr($mref, 0, 40); }

/* First-touch marketing attribution: remember HOW a visitor first arrived (UTM tags +
   external referrer + landing page) so every order/lead can be credited to the channel
   that drove it. First meaningful touch wins — never overwritten once set this session. */
if (PHP_SAPI !== 'cli' && empty($_SESSION['m_attr'])) {
  $clean = function($v){ return substr(preg_replace('~[^\w .,\-/+|@:]~u', '', (string)$v), 0, 120); };
  $utm = [];
  foreach (['utm_source','utm_medium','utm_campaign','utm_content','utm_term'] as $k) { if (!empty($_GET[$k])) $utm[$k] = $clean($_GET[$k]); }
  $extRef = substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 300);
  $host = $_SERVER['HTTP_HOST'] ?? '';
  if ($extRef !== '' && $host !== '' && stripos($extRef, $host) !== false) $extRef = ''; // ignore same-site
  if ($utm || $extRef !== '') {
    $_SESSION['m_attr'] = [
      'source'   => $utm['utm_source']   ?? ($extRef !== '' ? 'referral' : ''),
      'medium'   => $utm['utm_medium']   ?? '',
      'campaign' => $utm['utm_campaign'] ?? '',
      'content'  => $utm['utm_content']  ?? '',
      'term'     => $utm['utm_term']     ?? '',
      'referrer' => $extRef,
      'landing'  => substr((string)($_SERVER['REQUEST_URI'] ?? ''), 0, 200),
    ];
  }
}
function attribution(){ return $_SESSION['m_attr'] ?? []; }

/* Fatal-error tracker: any fatal on any page is recorded to m_errors so the operator
   SEES breakage instead of hearing about it from customers. Never throws, never blocks. */
if (PHP_SAPI !== 'cli') register_shutdown_function(function(){
  $e = error_get_last();
  if (!$e || !in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) return;
  try {
    $l = db(); if (!$l) return;
    $st = @mysqli_prepare($l, "INSERT INTO m_errors (url,message,file,line) VALUES (?,?,?,?)");
    if ($st) {
      $u = substr((string)($_SERVER['REQUEST_URI'] ?? 'cli'), 0, 300);
      $m = substr((string)$e['message'], 0, 500); $f = substr((string)$e['file'], 0, 300); $ln = (int)$e['line'];
      mysqli_stmt_bind_param($st, 'sssi', $u, $m, $f, $ln); @mysqli_stmt_execute($st);
    }
  } catch (\Throwable $t) { /* never break the page over logging */ }
});

/* --- self-contained DB layer (env-aware for Railway, Docker defaults) --- */
/* Resolve DB settings from common env schemes. Production has no credential
   defaults: a missing connection setting makes db() return null. */
function db_config() {
  static $c = null;
  if ($c !== null) return $c;
  $first = function() { foreach (func_get_args() as $k) { $v = getenv($k); if ($v !== false && $v !== '') return $v; } return null; };
  $url = $first('DB_URL', 'MYSQL_URL', 'DATABASE_URL');
  $u = $url ? @parse_url($url) : false; if (!is_array($u)) $u = [];
  $local = !app_is_production();
  $c = [
    'host' => $first('DB_HOST','MYSQLHOST','MYSQL_HOST') ?: ($u['host'] ?? null) ?: ($local ? 'db' : ''),
    'user' => $first('DB_USER','MYSQLUSER','MYSQL_USER') ?: ($u['user'] ?? null) ?: ($local ? 'root' : ''),
    'pass' => $first('DB_PASS','DB_PASSWORD','MYSQLPASSWORD','MYSQL_PASSWORD') ?: ($u['pass'] ?? null) ?: ($local ? 'upward-local-only' : ''),
    'name' => $first('DB_NAME','MYSQLDATABASE','MYSQL_DATABASE') ?: (isset($u['path']) ? ltrim($u['path'],'/') : null) ?: ($local ? 'upward_local' : ''),
    'port' => (int)($first('DB_PORT','MYSQLPORT','MYSQL_PORT') ?: ($u['port'] ?? null) ?: 3306),
  ];
  $c['configured'] = $c['host'] !== '' && $c['user'] !== '' && $c['pass'] !== '' && $c['name'] !== '';
  return $c;
}
function db() {
  static $l = null;
  if ($l === null) {
    // A misbuilt PHP runtime must fail closed instead of throwing a fatal error
    // on a public request or deterministic test before database readiness can be
    // reported. The production image installs mysqli; this protects every other
    // environment that does not.
    if (!function_exists('mysqli_connect')) { $l = false; return null; }
    $c = db_config();
    if (empty($c['configured'])) { $l = false; return null; }
    $l = @mysqli_connect($c['host'], $c['user'], $c['pass'], $c['name'], $c['port']);
    if ($l) @mysqli_set_charset($l, 'utf8mb4');
  }
  return $l ?: null;
}
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n){ return '$'.number_format((float)$n, 2); }
/* Block throwaway/disposable email domains at signup + capture (anti-fraud, list hygiene). */
function disposable_email($email){
  $at = strrchr((string)$email, '@'); if ($at === false) return false;
  $d = strtolower(substr($at, 1)); if ($d === '') return false;
  static $bad = ['mailinator.com','guerrillamail.com','guerrillamail.info','sharklasers.com','grr.la','10minutemail.com','10minutemail.net','tempmail.com','temp-mail.org','throwawaymail.com','yopmail.com','trashmail.com','getnada.com','nada.email','dispostable.com','fakeinbox.com','maildrop.cc','mailnesia.com','mintemail.com','mailcatch.com','spambox.us','tempinbox.com','emailondeck.com','mohmal.com','tempr.email','discard.email','spam4.me','mvrht.net','minuteinbox.com','1secmail.com','1secmail.org','wegwerfmail.de','einrot.com','fakemail.net','tmpmail.org','inboxkitten.com','luxusmail.org','tmpeml.com','mailtemp.io','burnermail.io','trbvm.com'];
  return in_array($d, $bad, true);
}

/* ---- Rate limiting (anti-abuse / anti-fraud) ------------------------------
   Fixed-window counter in MySQL. rate_limit() returns true while UNDER the
   limit and false once the window's hits exceed $max. Fails OPEN (returns
   true) if the DB is unavailable, so a DB blip never locks out real users. */
function rate_key($scope){
  return substr($scope.':'.client_ip(), 0, 160);
}
function rate_limit($key, $max=10, $window=900){
  $l = db(); if (!$l) return !app_is_production();
  $k = substr((string)$key, 0, 160); $window = max(1,(int)$window);
  // Reset the counter when the window has elapsed, otherwise increment it.
  $st = mysqli_prepare($l, "INSERT INTO m_rate (rkey,hits,reset_at) VALUES (?,1, NOW()+INTERVAL ? SECOND)
        ON DUPLICATE KEY UPDATE
          hits     = IF(reset_at < NOW(), 1, hits+1),
          reset_at = IF(reset_at < NOW(), NOW()+INTERVAL ? SECOND, reset_at)");
  if (!$st) return !app_is_production();
  mysqli_stmt_bind_param($st, 'sii', $k, $window, $window);
  if (!mysqli_stmt_execute($st)) return !app_is_production();
  $e = mysqli_real_escape_string($l, $k);
  $q = mysqli_query($l, "SELECT hits FROM m_rate WHERE rkey='$e'");
  $hits = ($q && ($r = mysqli_fetch_row($q))) ? (int)$r[0] : 0;
  return $hits <= (int)$max;
}

function products($where=''){ $r=[]; $l=db(); if(!$l) return $r;
  $q=@mysqli_query($l, "select product_id,product_name,price,points,bv,image,description,category,status from eshop_products ".$where);
  if($q) while($x=mysqli_fetch_assoc($q)) if(catalog_product_row_available($x)) $r[]=$x; return $r; }
function product($id){ $l=db(); if(!$l) return null; $id=(int)$id;
  if(!catalog_product_allowed($id)) return null;
  $q=@mysqli_query($l, "select * from eshop_products where product_id=$id limit 1");
  $row=$q?mysqli_fetch_assoc($q):null; return catalog_product_row_available($row)?$row:null; }
function pimg($row){ $f=trim($row['image']??''); if($f!=='' && strtoupper($f)!=='N/A') return '/m/img.php?f='.rawurlencode($f); return ''; }
function ppoints($row){ $p=(float)($row['points']??0); return $p>0?$p:(float)($row['bv']??0); }
function ptint($id){ return 'tint'.((((int)$id)%6)+1); }
function pbottle($nm,$tint){ return '<div class="bottle '.$tint.'"><div class="cap"></div><div class="jar"></div><div class="label"><div class="t">Upward</div><div class="b">'.esc($nm).'</div><div class="r"></div></div></div>'; }
/* Real lifestyle photo as placeholder for every product (gummy-type -> ACV, else capsules -> Thrive). */
function public_product_asset($id){
  $assets=[
    11=>'/m/assets/catalog/focus-bundle.png',
    12=>'/m/assets/catalog/reset-recharge-bundle.png',
    13=>'/m/assets/catalog/master-bundle.png',
    14=>'/m/assets/catalog/weight-reset-bundle.png',
    18=>'/m/assets/catalog/joint-bundle.png',
    25=>'/m/assets/catalog/hydrate-bundle.png',
  ];
  return $assets[(int)$id]??'';
}
function merchandising_catalog(){
  return [
    ['id'=>13,'name'=>'Upward Master Bundle','eyebrow'=>'Complete routine','summary'=>'The broadest Upward bundle for customers who prefer several supplement categories in one organized purchase.','goals'=>['all','foundations'],'image'=>public_product_asset(13)],
    ['id'=>12,'name'=>'Reset & Recharge Bundle','eyebrow'=>'Four-piece routine','summary'=>'A multi-product routine designed to make a full-day supplement selection easier to understand.','goals'=>['all','foundations','energy'],'image'=>public_product_asset(12)],
    ['id'=>11,'name'=>'Focus Bundle','eyebrow'=>'Two-product routine','summary'=>'A focused two-product option for customers browsing daily foundations and focus-oriented routines.','goals'=>['all','focus','foundations'],'image'=>public_product_asset(11)],
    ['id'=>14,'name'=>'30-Day Reset Bundle','eyebrow'=>'Challenge companion','summary'=>'A four-product option that can accompany the free challenge but is never required for participation.','goals'=>['all','weight','foundations'],'image'=>public_product_asset(14)],
    ['id'=>18,'name'=>'Joint Bundle','eyebrow'=>'Two-product routine','summary'=>'A paired option for customers exploring the joints and mobility category.','goals'=>['all','joints'],'image'=>public_product_asset(18)],
    ['id'=>25,'name'=>'Hydrate Bundle','eyebrow'=>'Hydration routine','summary'=>'An electrolyte-led bundle for customers looking to simplify a hydration-focused routine.','goals'=>['all','energy'],'image'=>public_product_asset(25)],
  ];
}
function pphoto($p){ $asset=public_product_asset($p['product_id']??0); if($asset!=='') return $asset;
  $img=pimg($p); if($img!=='') return $img;   /* real product photo from DB (img.php proxy) when present */
  $nm=strtolower($p['product_name']??'');
  if(strpos($nm,'gumm')!==false||strpos($nm,'vinegar')!==false||strpos($nm,'acv')!==false||strpos($nm,'innergy')!==false||strpos($nm,'infuze')!==false) return '/m/assets/acv.jpg';
  return '/m/assets/thrive.jpg'; }
/* Per-product brand colour (matches the real bottle line-up) for branded accents. */
function pcolor($p){ $n=strtolower(is_array($p)?($p['product_name']??''):(string)$p);
  $map=['thrive'=>'#c0392b','onfire'=>'#e0a021','max detox'=>'#5a8a3c','detox'=>'#5a8a3c','therma'=>'#e8772e','pb-30'=>'#5b3b8c','probiotic'=>'#5b3b8c','serene'=>'#2c2c2c','rene'=>'#2c2c2c','apple cider'=>'#e8772e','vinegar'=>'#e8772e','digestion'=>'#e8772e','acv'=>'#e8772e','daily nutrition'=>'#c0392b','multivitamin'=>'#c0392b','boost'=>'#6b4a2b','recovery'=>'#6b4a2b','calm'=>'#dca63f','ashwagandha'=>'#dca63f','balance'=>'#dca63f','sleep'=>'#5b3b8c','melatonin'=>'#5b3b8c','immunity'=>'#4e8b3a','elderberry'=>'#4e8b3a','women'=>'#d6608f','energy'=>'#2f6fb0','caffeine'=>'#2f6fb0','blood pressure'=>'#c0392b','glucose'=>'#2f8f7f','cholesterol'=>'#e8772e','infuze'=>'#d56a26','innergy'=>'#2f6fb0','livevital'=>'#4e8b3a','cellife'=>'#2f8f7f','focus'=>'#5b3b8c','sygnal'=>'#5b3b8c','restore'=>'#2f8f7f','joint'=>'#2f8f7f'];
  foreach($map as $k=>$v) if(strpos($n,$k)!==false) return $v; return '#c0392b'; }
function ptint_hex($hex,$amt=0.12){ $hex=ltrim((string)$hex,'#'); if(strlen($hex)<6)$hex='c0392b'; $r=hexdec(substr($hex,0,2));$g=hexdec(substr($hex,2,2));$b=hexdec(substr($hex,4,2));
  $r=round($r*$amt+255*(1-$amt));$g=round($g*$amt+255*(1-$amt));$b=round($b*$amt+255*(1-$amt)); return sprintf('#%02x%02x%02x',$r,$g,$b); }
function pcard($p){ $id=(int)$p['product_id']; $nm=esc($p['product_name']); $pc=pcolor($p); $pt=ptint_hex($pc);
  echo '<div class="pcard" style="--pc:'.$pc.';--pct:'.$pt.'"><a class="pic cover" href="/m/product.php?id='.$id.'"><img src="'.pphoto($p).'" alt="'.$nm.'" loading="lazy"></a>'
     .'<div class="pb"><a href="/m/product.php?id='.$id.'"><h3>'.$nm.'</h3></a>'
     .'<div class="rate"><span style="color:var(--gold-d)">&#10003;</span> Review product details</div>'
     .'<div class="price">'.money($p['price']).'</div>'
     .'<a class="btn add" href="/m/add.php?id='.$id.'">Add to Bag</a></div></div>'; }

$GOAL_LABELS=['weight'=>'Weight & Habits','energy'=>'Energy','gut'=>'Digestion & Gut','sleep'=>'Sleep & Stress','joints'=>'Joints & Mobility','immunity'=>'Immune Support','focus'=>'Focus','reset'=>'Daily Foundations'];
$GOAL_KW=['weight'=>['therma','slim','weight','fat'],'energy'=>['onfire','innergy','cellife','thrive','mct','infuze','energy'],'gut'=>['probiotic','pb-30','detox','gut','cleanse'],'sleep'=>['rene','adaptogen','serene'],'joints'=>['joint','restore','sygnal','pain'],'immunity'=>['thrive','probiotic','immune'],'focus'=>['cellife','rene','focus','mind'],'reset'=>['bundle','reset','master','recharge','pack','hydrate']];

/* Product LINES — the new Upward family. Each line is a collection page (m/collection.php?line=key). */
$LINES = [
  'capsules' => ['key'=>'capsules','name'=>'Capsules','brand'=>'Upward','tag'=>'A focused, familiar format for building an everyday routine.','accent'=>'#c0392b','accentd'=>'#9c2c20','tint'=>'#fbe7e2','img'=>'/m/assets/thrive.jpg','where'=>" where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' and lower(product_name) not like '%gumm%' ",'soon'=>false],
  'gummies'  => ['key'=>'gummies','name'=>'Gummies','brand'=>'Upward','tag'=>'An approachable format for building an everyday routine.','accent'=>'#d56a26','accentd'=>'#b1531a','tint'=>'#fbe9d8','img'=>'/m/assets/acv.jpg','where'=>" where price>0 and status<>'0' and (lower(product_name) like '%gumm%' or lower(product_name) like '%vinegar%') ",'soon'=>false],
  'skincare' => ['key'=>'skincare','name'=>'Skincare','brand'=>'Upward','tag'=>'A future extension of the Upward approach to clarity and consistency.','accent'=>'#41607080','accentd'=>'#3c5667','tint'=>'#e9f0f4','img'=>'','soon'=>true],
  'shysh'    => ['key'=>'shysh','name'=>'SHYSH','brand'=>'Snatchware','tag'=>'A future bodywear extension within the Upward family.','accent'=>'#9a8268','accentd'=>'#6b5a49','tint'=>'#efe7dd','img'=>'','soon'=>true],
];
