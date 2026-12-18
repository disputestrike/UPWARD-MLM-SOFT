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
  $raw = ops_value($name);   /* the server variable, else the value saved in Admin > Switches; "0" is a real value (free shipping) */
  if ($raw === '' || !is_numeric($raw)) return null;
  $value = (float)$raw;
  if ($value < (float)$minimum || ($maximum !== null && $value > (float)$maximum)) return null;
  return $value;
}
/* The customer Smartship percent the owner saved in Admin > Pricing (pricing.customer_smartship_discount_percent), or null
   while it has not been saved or is 0, in every country. It is the Smartship release gate's figure (subscriptions_enabled()
   below), which never depends on a visitor's country, so a Nigerian visitor, the renewal job and partners' Smartship are
   never switched off by where the saving applies. What a shopper is charged and shown is country by country:
   smartship_display_percent($country) and price_unit() on the customer_smartship channel, which take the percent off only
   where customer_smartship_saving_applies() (pricing.php: the United States unless the owner saves other countries).
   The SUBSCRIPTION_DISCOUNT_PERCENT value is no longer read. */
function subscription_discount_percent(){
  if (!function_exists('pricing_discount_saved') || !function_exists('pricing_discount_percent')) return null;
  if (!pricing_discount_saved('customer_smartship')) return null;
  $percent = pricing_discount_percent('customer_smartship');
  return $percent > 0 ? (float)$percent : null;
}
/* The customer Smartship saving shown to a shopper or reader in $country (the visitor's country when null): the saved
   percent where the saving applies there, else null, so a page or email prints no saving (no "save 10%", no struck-through
   price) where none is charged. Pass the order's country: the Smartship's own country for its emails, the reader's for
   other emails. */
function smartship_display_percent(?array $country = null){
  if (!function_exists('customer_smartship_saving_applies') || !customer_smartship_saving_applies($country)) return null;
  return subscription_discount_percent();
}
function subscription_discount_rate(?array $country = null){
  $percent = smartship_display_percent($country);
  return $percent === null ? 0.0 : $percent / 100;
}
function shipping_flat_rate(){ return env_decimal('SHIPPING_FLAT_RATE', 0, 500); }
function free_shipping_threshold(){ return env_decimal('FREE_SHIPPING_THRESHOLD', 0, 10000); }
function shipping_config_ready(){
  return (shipping_flat_rate() !== null || (function_exists('shipping_zones_exist') && shipping_zones_exist()))
    && ops_ref('FULFILLMENT_APPROVAL_REF') !== '';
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
  return ops_flag('SUBSCRIPTIONS_ENABLED')
    && subscription_discount_percent() !== null
    && ops_ref('SUBSCRIPTION_APPROVAL_REF') !== ''
    && ops_ref('SUBSCRIPTION_PRICING_APPROVAL_REF') !== '';
}
function concierge_enabled(){ return ops_flag('CONCIERGE_ENABLED'); }
function checkout_enabled(){
  return ops_flag('CHECKOUT_ENABLED')
    && shipping_config_ready()
    && ops_ref('PRICING_APPROVAL_REF') !== '';
}
function payouts_enabled(){ return ops_flag('PAYOUTS_ENABLED'); }
function commissions_enabled(){ return ops_flag('COMMISSIONS_ENABLED'); }
function promotions_enabled(){ return ops_flag('PROMOTIONS_ENABLED'); }
function impact_program_enabled(){ return ops_flag('IMPACT_PROGRAM_ENABLED'); }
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
/* Live stock (qty) is deliberately NOT in the snapshot: it moves with every sale, and a
   digest that included it hid each product from the site after its first order. The
   stock level approved at publication is kept in m_catalog_publications.approved_stock. */
function catalog_product_digest($row){
  if(!is_array($row)) return '';
  $snapshot=[
    'product_id'=>(int)($row['product_id']??0),'product_name'=>trim((string)($row['product_name']??'')),
    'price'=>number_format((float)($row['price']??0),2,'.',''),'points'=>number_format((float)($row['points']??0),4,'.',''),
    'bv'=>number_format((float)($row['bv']??0),4,'.',''),
    'status'=>(string)($row['status']??'0'),'sku'=>trim((string)($row['sku']??'')),
    'category'=>trim((string)($row['category']??'')),'description'=>(string)($row['description']??''),'image'=>trim((string)($row['image']??'')),
  ];
  /* The member price and pack PV are reviewed with the rest wherever the catalogue has them. */
  if(array_key_exists('dp',$row)) $snapshot['dp']=number_format((float)$row['dp'],2,'.','');
  if(array_key_exists('is_pack',$row)) $snapshot['is_pack']=(string)(int)$row['is_pack'];
  if(array_key_exists('pack_pv',$row)) $snapshot['pack_pv']=number_format((float)$row['pack_pv'],4,'.','');
  /* a retail bundle is reviewed as one: turning a pack into a bundle, or back, needs publishing again (only type 3 is
     added, so every other product keeps the digest it was published with) */
  if((int)($row['product_type']??0)===3) $snapshot['product_type']='3';
  return hash('sha256',json_encode($snapshot,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
}
/* Publications approved before member prices and packs joined the snapshot keep their
   original digest until the product is next saved and republished. */
function catalog_product_digest_legacy($row){
  if(!is_array($row)) return '';
  unset($row['dp'],$row['is_pack'],$row['pack_pv']);
  return catalog_product_digest($row);
}
function catalog_publication_digest_matches($publication,$row){
  $stored=(string)($publication['product_sha256']??'');
  return $stored!==''&&(hash_equals($stored,catalog_product_digest($row))||hash_equals($stored,catalog_product_digest_legacy($row)));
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
  $publishedValid=!$publication||$publication['publication_status']!=='published'||catalog_publication_digest_matches($publication,$row);
  if($publishedValid&&function_exists('catalog_row_for_visitor')&&!catalog_row_for_visitor($row)) return false;   /* a pack of another country's shop, or one for Brand Partners only (plan_shop.php) */
  if($publishedValid&&function_exists('product_is_pack')&&product_is_pack($row)&&function_exists('pack_available')&&!pack_available($row)) return false;   /* a pack sells only while every bottle in it is in stock */
  if($publishedValid&&function_exists('product_is_bundle')&&product_is_bundle($row)&&function_exists('bundle_offer')&&!bundle_offer($row)['live']) return false;   /* a bundle sells only inside its dates */
  return $publishedValid&&(string)($row['status']??'0') !== '0' && (float)($row['price']??0) > 0 && $name !== '' && $name !== 'aa';
}
function catalog_gate_ready(){
  if(count(public_product_ids())>0)return true;
  foreach(catalog_publications() as $row)if($row['publication_status']==='published')return true;
  return false;
}
function storefront_enabled(){
  if (!app_is_production()) return true;
  return ops_flag('STOREFRONT_ENABLED') && catalog_gate_ready();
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
/* The visitor's address. Behind a proxy (Railway: TRUST_PROXY_HEADERS=1) the proxy APPENDS the real client to
   whatever X-Forwarded-For the client itself sent, so the trustworthy address is the LAST one, never the first.
   Behind Cloudflare set TRUST_PROXY_HEADERS=cloudflare and the CF-Connecting-IP header is used. */
/* Is $ip inside the CIDR block $cidr (IPv4 or IPv6)? */
function ip_in_cidr(string $ip, string $cidr): bool {
  [$net, $bits] = array_pad(explode('/', $cidr, 2), 2, '');
  $a = @inet_pton($ip); $b = @inet_pton($net);
  if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;
  $bits = $bits === '' ? strlen($a) * 8 : (int)$bits;
  $bytes = intdiv($bits, 8); $rest = $bits % 8;
  if (strncmp($a, $b, $bytes) !== 0) return false;
  if ($rest === 0) return true;
  $mask = (0xFF << (8 - $rest)) & 0xFF;
  return (ord($a[$bytes]) & $mask) === (ord($b[$bytes]) & $mask);
}
/* Cloudflare's published edge ranges (cloudflare.com/ips). CF-Connecting-IP is believed only from these, so a request
   sent straight to the origin cannot choose its own address and slip past every rate limit (security review 2026-12-03). */
function cloudflare_edge_ip(string $ip): bool {
  static $ranges = ['173.245.48.0/20','103.21.244.0/22','103.22.200.0/22','103.31.4.0/22','141.101.64.0/18','108.162.192.0/18',
    '190.93.240.0/20','188.114.96.0/20','197.234.240.0/22','198.41.128.0/17','162.158.0.0/15','104.16.0.0/13','104.24.0.0/14',
    '172.64.0.0/13','131.0.72.0/22','2400:cb00::/32','2606:4700::/32','2803:f800::/32','2405:b500::/32','2405:8100::/32',
    '2a06:98c0::/29','2c0f:f248::/32'];
  foreach ($ranges as $cidr) if (ip_in_cidr($ip, $cidr)) return true;
  return false;
}
/* A public internet address: not private, loopback, link-local or reserved, and not the carrier-grade NAT block
   (100.64.0.0/10) hosting platforms use for their own internal hops. */
function client_ip_public($ip): bool {
  $ip = trim((string)$ip);
  if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;
  return !ip_in_cidr($ip, '100.64.0.0/10');
}
/* The visitor's address. Behind Railway the edge names the visitor in X-Real-IP (docs.railway.com, Specs & Limits:
   "X-Real-IP for identifying client's remote IP"), while the last X-Forwarded-For entry and the socket can be an
   internal hop. Reading only those made every visitor one address on the live site: a shopper in Nigeria saw dollars
   because the country lookup never found Nigeria, and every visitor shared one sign-in rate limit (2026-12-14). */
function client_ip(){
  $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
  $trust = strtolower(trim((string)(getenv('TRUST_PROXY_HEADERS') ?: '')));
  if ($trust !== '' && $trust !== '0') {
    /* the hop that connected to us: the last address the platform's proxy appended, or the socket itself; internal
       hops appended after it (private or platform addresses) are stepped over */
    $hop = $ip;
    $xff = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
    if ($xff !== '') {
      $parts = array_values(array_filter(array_map('trim', explode(',', $xff)), 'strlen'));
      if ($parts) {
        $hop = (string)end($parts);
        for ($i = count($parts) - 1; $i >= 0; $i--) {
          if (client_ip_public($parts[$i])) { $hop = $parts[$i]; break; }
          if (!filter_var($parts[$i], FILTER_VALIDATE_IP)) break;   /* a value that is not an address ends the walk */
        }
      }
    }
    $forwarded = $hop;
    $viaCloudflare = false;
    if ($trust === 'cloudflare') {
      $cf = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
      if ($cf !== '' && filter_var($hop, FILTER_VALIDATE_IP) && cloudflare_edge_ip($hop)) { $forwarded = $cf; $viaCloudflare = true; }
    }
    /* Railway's own header for the visitor, when the request did not come through Cloudflare (behind Cloudflare it
       names a Cloudflare edge) */
    if (!$viaCloudflare) {
      $real = trim((string)($_SERVER['HTTP_X_REAL_IP'] ?? ''));
      if (client_ip_public($real)) $forwarded = $real;
    }
    if (filter_var($forwarded, FILTER_VALIDATE_IP)) $ip = $forwarded;
  }
  return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/* One address for the site. A visitor who reaches the www twin of the APP_URL host (www.example.com when APP_URL
   names example.com, or the other way round) is sent to the APP_URL host for good, so links, sign-in cookies and
   payment return pages all use one name. Any other host is left alone: Railway's health check arrives as
   healthcheck.railway.app, and staging copies have names of their own. Only GET and HEAD are redirected; a POST
   to the twin host is served as it is. */
function canonical_host_redirect_target($appUrl, $host, $uri) {
  $p = @parse_url((string)$appUrl);
  if (!is_array($p) || empty($p['host']) || strtolower((string)($p['scheme'] ?? '')) !== 'https') return '';
  $want = strtolower((string)$p['host']);
  $have = strtolower(preg_replace('/:\d+$/', '', trim((string)$host)));
  if ($have === '' || $have === $want) return '';
  $bare = function ($h) { return strncmp($h, 'www.', 4) === 0 ? substr($h, 4) : $h; };
  if ($bare($have) !== $bare($want) || $bare($want) === '') return '';
  $path = (string)$uri;
  if ($path === '' || $path[0] !== '/') $path = '/';
  return 'https://'.$want.(isset($p['port']) ? ':'.(int)$p['port'] : '').$path;
}
if (PHP_SAPI !== 'cli' && app_is_production() && in_array(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')), ['GET', 'HEAD'], true)) {
  $__canon = canonical_host_redirect_target(getenv('APP_URL') ?: '', $_SERVER['HTTP_HOST'] ?? '', $_SERVER['REQUEST_URI'] ?? '/');
  if ($__canon !== '' && !headers_sent()) { header('Location: '.$__canon, true, 301); header('Cache-Control: no-store'); exit; }
  unset($__canon);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
  @ini_set('session.use_strict_mode', '1');
  @ini_set('session.use_only_cookies', '1');
  @include_once __DIR__.'/sessions.php';   /* sessions in the database once m_sessions exists */
  if (function_exists('sessions_db_install')) sessions_db_install();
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
if (PHP_SAPI !== 'cli' && !empty($_GET['ref'])) { $mref = preg_replace('~[^A-Za-z0-9_-]~', '', (string)$_GET['ref']); if ($mref !== '' && stripos($mref, 'UP-') !== 0) $_SESSION['mref'] = substr($mref, 0, 40); } /* UP-… is an order reference (thank-you, order and invoice links), not a referral */

/* The browser sends the Global Privacy Control signal (the Sec-GPC: 1 header). */
function analytics_gpc_signal(): bool {
  return trim((string)($_SERVER['HTTP_SEC_GPC'] ?? '')) === '1';
}
/* Analytics and ads run only after the visitor pressed Accept on the cookie notice. A browser that sends the Global
   Privacy Control signal (Sec-GPC: 1) counts as declined, whatever the cookie says: the privacy policy promises it.
   Here (not in inc/track_php.php) because the first-touch block below needs it before any page code runs. */
function analytics_consent_granted(){
  if (analytics_gpc_signal()) return false;
  return (string)($_COOKIE['upw_consent'] ?? '') === 'accepted';
}

/* ---------- First-touch marketing attribution ----------
   How a visitor first arrived (UTM tags, external referrer, landing page, the time, and the click id an ad platform
   adds to the link: fbclid Meta, gclid/gbraid/wbraid Google, ttclid TikTok, msclkid Microsoft), so every order, lead
   and payment can be credited to the channel that earned it. The first meaningful touch wins and is never overwritten.
   Before consent it lives in the session only. Once the visitor accepts analytics and ads, it is also kept for 90 days
   in upw_attr, a first-party cookie signed with APP_SECRET (HttpOnly, Secure, SameSite=Lax), so a visitor who comes
   back later, or whose in-app browser lost the session, is still credited. A visitor who declines, withdraws consent
   or sends Global Privacy Control has the cookie removed, and it is never read for them. */
const UPW_ATTR_COOKIE = 'upw_attr';
const UPW_ATTR_DAYS = 90;
function attribution_click_id_keys(): array { return ['fbclid', 'gclid', 'gbraid', 'wbraid', 'ttclid', 'msclkid']; }
/* A click id as the platform writes it (letters, digits, - _ . ~), at most 255 characters; '' for anything else. */
function attribution_clean_click_id($value): string {
  if (!is_scalar($value)) return '';
  return substr((string)preg_replace('/[^A-Za-z0-9._~-]/', '', (string)$value), 0, 255);
}
/* The click ids an attribution array carries, by name, only those present. */
function attribution_click_ids(array $a): array {
  $out = [];
  foreach (attribution_click_id_keys() as $k) { $v = attribution_clean_click_id($a[$k] ?? ''); if ($v !== '') $out[$k] = $v; }
  return $out;
}
/* This request's first touch, or [] when it carries none (no UTM tag, no outside referrer, no click id). */
function attribution_from_request(array $get, array $server): array {
  $clean = static function ($v) { return is_scalar($v) ? substr((string)preg_replace('~[^\w .,\-/+|@:]~u', '', (string)$v), 0, 120) : ''; };
  $utm = [];
  foreach (['utm_source','utm_medium','utm_campaign','utm_content','utm_term'] as $k) { if (!empty($get[$k]) && ($v = $clean($get[$k])) !== '') $utm[$k] = $v; }
  $clicks = attribution_click_ids($get);
  $extRef = substr((string)($server['HTTP_REFERER'] ?? ''), 0, 300);
  $host = (string)($server['HTTP_HOST'] ?? '');
  if ($extRef !== '' && $host !== '' && stripos($extRef, $host) !== false) $extRef = ''; // ignore same-site
  if (!$utm && $extRef === '' && !$clicks) return [];
  return [
    'source'   => $utm['utm_source']   ?? ($extRef !== '' ? 'referral' : ''),
    'medium'   => $utm['utm_medium']   ?? '',
    'campaign' => $utm['utm_campaign'] ?? '',
    'content'  => $utm['utm_content']  ?? '',
    'term'     => $utm['utm_term']     ?? '',
    'referrer' => $extRef,
    'landing'  => substr((string)($server['REQUEST_URI'] ?? ''), 0, 200),
    'ts'       => time(),
  ] + $clicks;
}
function attribution_cookie_secret(): string {
  $secret = (string)(getenv('APP_SECRET') ?: '');
  return strlen($secret) >= 32 ? $secret : '';
}
function attribution_b64url(string $raw): string { return rtrim(strtr(base64_encode($raw), '+/', '-_'), '='); }
/* Only the fields the cookie may hold, each cleaned and bounded the way the first-touch block writes them. */
function attribution_cookie_fields(array $a): array {
  $out = [];
  foreach (['source' => 120, 'medium' => 120, 'campaign' => 120, 'content' => 120, 'term' => 120, 'referrer' => 300, 'landing' => 200] as $k => $max) {
    $v = $a[$k] ?? '';
    $out[$k] = is_scalar($v) ? substr((string)preg_replace('/[\x00-\x1F\x7F]/', '', (string)$v), 0, $max) : '';
  }
  $out['ts'] = max(0, (int)($a['ts'] ?? 0));
  return $out + attribution_click_ids($a);
}
/* The cookie's value: base64url(JSON) "." base64url(HMAC-SHA256), or '' without APP_SECRET (nothing unsigned is kept). */
function attribution_cookie_encode(array $a): string {
  $secret = attribution_cookie_secret();
  if ($secret === '') return '';
  $fields = attribution_cookie_fields($a);
  if (strlen((string)json_encode($fields, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) > 2400) $fields['referrer'] = '';   /* a browser keeps about 4 KB a cookie */
  $json = json_encode($fields, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  if ($json === false || strlen($json) > 2700) return '';
  $body = attribution_b64url($json);
  return $body.'.'.attribution_b64url(hash_hmac('sha256', UPW_ATTR_COOKIE.'|'.$body, $secret, true));
}
/* The attribution a cookie holds, or null when it is not one this site signed, was changed, or is past 90 days. */
function attribution_cookie_decode(string $raw): ?array {
  $secret = attribution_cookie_secret();
  if ($secret === '' || strlen($raw) > 4000 || !preg_match('/^([A-Za-z0-9_-]+)\.([A-Za-z0-9_-]{43})$/', $raw, $m)) return null;
  if (!hash_equals(attribution_b64url(hash_hmac('sha256', UPW_ATTR_COOKIE.'|'.$m[1], $secret, true)), $m[2])) return null;
  $data = json_decode((string)base64_decode(strtr($m[1], '-_', '+/'), true), true);
  if (!is_array($data)) return null;
  $a = attribution_cookie_fields($data);
  if ($a['ts'] <= 0 || $a['ts'] < time() - UPW_ATTR_DAYS * 86400 || $a['ts'] > time() + 300) return null;
  return $a;
}
/* setcookie() options for upw_attr: 90 days, the whole site, HttpOnly, SameSite=Lax, Secure on HTTPS and always in production. */
function attribution_cookie_options(int $expires): array {
  return ['expires' => $expires, 'path' => '/', 'secure' => request_is_https() || app_is_production(), 'httponly' => true, 'samesite' => 'Lax'];
}
function attribution_cookie_write(array $a): bool {
  if (headers_sent() || !analytics_consent_granted()) return false;
  $value = attribution_cookie_encode($a);
  if ($value === '') return false;
  $_COOKIE[UPW_ATTR_COOKIE] = $value;
  return setcookie(UPW_ATTR_COOKIE, $value, attribution_cookie_options(time() + UPW_ATTR_DAYS * 86400));
}
function attribution_cookie_forget(): void {
  unset($_COOKIE[UPW_ATTR_COOKIE]);
  if (!headers_sent()) setcookie(UPW_ATTR_COOKIE, '', attribution_cookie_options(time() - 86400));
}
/* Runs once per request, before any page code (see below). */
function attribution_capture(): void {
  $consent = analytics_consent_granted();
  $raw = (string)($_COOKIE[UPW_ATTR_COOKIE] ?? '');
  $kept = ($consent && $raw !== '') ? attribution_cookie_decode($raw) : null;
  if ($raw !== '' && !$kept) attribution_cookie_forget();   /* declined, withdrawn, GPC, or not a cookie this site signed */
  if (empty($_SESSION['m_attr']) && $kept) $_SESSION['m_attr'] = $kept;   /* a later visit: the first touch comes back */
  if (empty($_SESSION['m_attr'])) { $touch = attribution_from_request($_GET, $_SERVER); if ($touch) $_SESSION['m_attr'] = $touch; }
  if ($consent && !$kept && !empty($_SESSION['m_attr']) && is_array($_SESSION['m_attr'])) attribution_cookie_write($_SESSION['m_attr']);
}
if (PHP_SAPI !== 'cli') attribution_capture();
function attribution(){ return is_array($_SESSION['m_attr'] ?? null) ? $_SESSION['m_attr'] : []; }
/* Write the visit's ad click ids onto one row: an order (by id), a lead (by email) or a payment intent (by id). Kept
   apart from the UTM columns on purpose: a database where migration 068 has not run yet loses only these. */
function attribution_save_click_ids(mysqli $l, string $table, string $keyColumn, $key, ?array $a = null): bool {
  $allowed = ['m_orders' => 'id', 'm_leads' => 'email', 'm_payment_intents' => 'id'];
  if (($allowed[$table] ?? '') !== $keyColumn) return false;
  $clicks = attribution_click_ids($a ?? attribution());
  if (!$clicks) return false;
  $sets = implode(',', array_map(static function ($k) { return '`'.$k.'`=?'; }, array_keys($clicks)));
  $st = @mysqli_prepare($l, 'UPDATE `'.$table.'` SET '.$sets.' WHERE `'.$keyColumn.'`=?');
  if (!$st) return false;
  $values = array_values($clicks); $values[] = $keyColumn === 'id' ? (int)$key : (string)$key;
  mysqli_stmt_bind_param($st, str_repeat('s', count($clicks)).($keyColumn === 'id' ? 'i' : 's'), ...$values);
  return (bool)@mysqli_stmt_execute($st);
}
/* A new lead's utm_content (the ad within the campaign), for the funnel by ad source. Its own statement, for the same
   reason as the click ids: a database where migration 070 has not run yet loses only this. */
function attribution_save_lead_content(mysqli $l, string $email, ?array $a = null): bool {
  $content = substr((string)(($a ?? attribution())['content'] ?? ''), 0, 120);
  if ($content === '' || $email === '') return false;
  $st = @mysqli_prepare($l, 'UPDATE m_leads SET utm_content=? WHERE email=?');
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 'ss', $content, $email);
  return (bool)@mysqli_stmt_execute($st);
}

/* Tell the owner something broke: one email per subject per hour, to OWNER_ALERT_EMAIL (Admin > Switches)
   or the support address. Never throws. */
function ops_alert(string $subject, string $body): bool {
  try {
    $to = function_exists('ops_value') ? ops_value('OWNER_ALERT_EMAIL') : '';
    if ($to === '' && function_exists('company_setting')) $to = (string)company_setting('support_email');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $alertKey = 'ops-alert:'.substr(hash('sha256', $subject), 0, 24);
    /* read before writing: during an error storm every failing request lands here, and a write on this one row each time
       made all of them queue behind each other (seen in the 2026-10-18 load test). Once this hour's email is queued,
       later errors stop at a plain read that takes no lock. */
    if (rate_limit_blocked($alertKey, 1)) return false;
    if (!rate_limit($alertKey, 1, 3600)) return false;
    @include_once __DIR__.'/mailer.php';
    if (!function_exists('mail_enqueue') || !function_exists('email_layout')) return false;
    $html = email_layout($subject, '<p style="white-space:pre-wrap">'.esc($body).'</p>', null);
    /* an account_* flow is transactional: no consent needed, sent at once when delivery is on */
    $ok = mail_enqueue($to, 'Upward owner', 'account_ops_alert', '[Upward] '.$subject, $html, 'ops-alert:'.substr(hash('sha256', $subject.date('YmdH')), 0, 24));
    return (bool)$ok;
  } catch (Throwable $e) { return false; }
}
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
      @ops_alert('Site error on '.$u, "A page failed with a fatal error.\n\nPage: {$u}\nError: {$m}\nFile: {$f}:{$ln}\n\nRecent errors are listed on the admin dashboard.");
    }
  } catch (\Throwable $t) { /* never break the page over logging */ }
});

/* --- self-contained DB layer (env-aware for Railway, Docker defaults) --- */
/* Resolve DB settings from common env schemes. Production has no credential
   defaults: a missing connection setting makes db() return null. */
/* Is the database schema installed and current? A migration counts as applied when its version (the file name up to
   the second underscore, 20261203_061 for 20261203_061_label_directions.php) has a row in schema_migrations, which
   bin/migrate.php writes. On 2026-12-03 production ran for hours on a connected but empty database because Railway
   no longer reads railway.json for new services, so the pre-deploy step never ran; health.php and the scheduler now say so instead of reporting healthy.
   Returns ['installed' => bool, 'pending' => int, 'total' => int]. */
function schema_status($db) {
  $want = [];
  foreach (glob(__DIR__.'/../../database/migrations/*.php') ?: [] as $file) {
    if (preg_match('/^(\d{8}_\d{3})_/', basename($file), $m)) $want[$m[1]] = true;
  }
  $total = count($want);
  $have = null;
  if ($db instanceof mysqli) {
    try {
      $q = @mysqli_query($db, 'SELECT version FROM schema_migrations');
      if ($q) { $have = []; while ($row = mysqli_fetch_row($q)) $have[(string)$row[0]] = true; }
    } catch (Throwable $e) { $have = null; }
  }
  if ($have === null) return ['installed' => false, 'pending' => $total, 'total' => $total];
  $pending = count(array_diff_key($want, $have));
  return ['installed' => $total > 0 && $pending === 0, 'pending' => $pending, 'total' => $total];
}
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
/* A spreadsheet cell that cannot run as a formula when opened in Excel: text starting = + - @ (or a tab or return) gets a leading apostrophe.
   Numbers (including negatives) and a lone dash are left alone. */
function csv_safe_cell($v){ $t=is_float($v)?number_format($v,2,'.',''):(string)$v; if($t!==''&&strpbrk($t[0],"=+-@\t\r")!==false&&!is_numeric($t)&&trim($t,'-')!=='') $t="'".$t; return $t; }
function csv_safe_row(array $row): array { return array_map('csv_safe_cell',$row); }
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
/* A stored status or role as an American reader sees it. The stored words never change (some are British:
   "cancelled", "fulfilment"); only what is printed does. Wrap a stored value with this wherever it is echoed as words. */
function us_label($s){ return strtr((string)$s, ['cancelled'=>'canceled','Cancelled'=>'Canceled','fulfilment'=>'fulfillment','Fulfilment'=>'Fulfillment']); }
function money($n){ return '$'.number_format((float)$n, 2); }
/* A commission week's first or last day as the plan counts it (Monday to Sunday, US Central). Weeks are stored as UTC
   boundaries, so the end is Monday 05:00 UTC: shown as stored it reads as Monday, the day after the week ended. */
function comp_week_day(string $boundary, bool $isEnd, string $format = 'j M Y'): string {
  $ts = strtotime(trim($boundary));
  if ($boundary === '' || $ts === false) return '';
  return (new DateTimeImmutable('@'.($isEnd ? $ts - 1 : $ts)))->setTimezone(new DateTimeZone('America/Chicago'))->format($format);
}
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
/* True when $key has already used its $max hits in the current window. A plain read, no write and no lock: callers
   on hot paths check this first and only call rate_limit() when the action might still be allowed. */
function rate_limit_blocked($key, $max=10): bool {
  $l = db(); if (!$l) return false;
  $st = mysqli_prepare($l, "SELECT hits FROM m_rate WHERE rkey=? AND reset_at>=NOW() LIMIT 1");
  if (!$st) return false;
  $k = substr((string)$key, 0, 160);
  mysqli_stmt_bind_param($st, 's', $k);
  if (!mysqli_stmt_execute($st)) return false;
  $row = mysqli_fetch_row(mysqli_stmt_get_result($st));
  return $row !== null && (int)$row[0] >= (int)$max;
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
  /* Every column: member price, pack and photo columns exist only where the catalogue has them. */
  $q=@mysqli_query($l, "select * from eshop_products ".$where);
  if($q) while($x=mysqli_fetch_assoc($q)) if(catalog_product_row_available($x)) $r[]=$x;
  return function_exists('pack_rows_offered')?pack_rows_offered($r):$r; }   /* never a first pack to a partner who has had one (plan_shop.php) */
function product($id){ $l=db(); if(!$l) return null; $id=(int)$id;
  if(!catalog_product_allowed($id)) return null;
  $q=@mysqli_query($l, "select * from eshop_products where product_id=$id limit 1");
  $row=$q?mysqli_fetch_assoc($q):null; return catalog_product_row_available($row)?$row:null; }
/* A product row as stored, on sale or not (retired, unpublished, out of its dates, out of stock). For stock moves and a
   pack's contents only, which must still find a bottle or a pack after it leaves the shop: a refund in January puts a
   Christmas bundle's bottles back, and a pack with a bottle off sale is itself off sale instead of selling short. Never
   for selling: product() decides what is on sale. */
function product_row($id){ $id=(int)$id; if($id<=0) return null; $l=db(); if(!$l) return null;
  $q=@mysqli_query($l, "select * from eshop_products where product_id=$id limit 1");
  $row=$q?mysqli_fetch_assoc($q):null; return $row?:null; }
/* Only link a photo that is actually on disk: a DB filename whose file was lost (no volume, wiped on redeploy)
   would render as a broken image instead of the branded fallback. Mirrors img.php's directory resolution. */
function pimg($row){ $f=trim($row['image']??''); if($f==='' || strtoupper($f)==='N/A') return '';
  $dir=rtrim((string)(getenv('UPLOAD_DIR')?:''),'/\\'); if($dir==='' && !app_is_production()) $dir=sys_get_temp_dir().'/upward-product-images';
  if($dir==='' || !is_file($dir.'/'.basename($f))) return '';
  return '/m/img.php?f='.rawurlencode($f); }
function ppoints($row){ $p=(float)($row['points']??0); return $p>0?$p:(float)($row['bv']??0); }
function ptint($id){ return 'tint'.((((int)$id)%6)+1); }
function pbottle($nm,$tint){ return '<div class="bottle '.$tint.'"><div class="cap"></div><div class="jar"></div><div class="label"><div class="t">Upward</div><div class="b">'.esc($nm).'</div><div class="r"></div></div></div>'; }
/* The Upward line: nine capsules, in the order the site presents them (the six newer formulas, then MaxDetox, Thrive and OnFire).
   Each owns one outcome (brand platform rule: one product, one promise). This list holds
   identity, goal and colour only. Live price, stock, availability and every word of product
   copy come from the catalogue, so no health claim is written in code: a product says what
   its approved description says, and nothing before it is published. A product added later
   in admin needs no code change: once published it appears in the shop, and its goal comes
   from its Category field. */
function product_lineup(){
  /* count and servings are what is printed on each bottle (two capsules a serving). The artwork in
     m/assets/products/<slug>.jpg is the supplied pack photography. Colours are each pack's own. */
  return [
    ['sku'=>'UPW-PRESSBALANCE-60','name'=>'PressBalance','goal'=>'pressure','color'=>'#1c2b57','slug'=>'pressbalance','count'=>60,'servings'=>30],
    ['sku'=>'UPW-GLUCOSEMAX-60','name'=>'GlucoseMax','goal'=>'sugar','color'=>'#2e5b3e','slug'=>'glucosemax','count'=>30,'servings'=>15],
    ['sku'=>'UPW-CARDIOFLOW-60','name'=>'CardioFlow','goal'=>'heart','color'=>'#6b1f2a','slug'=>'cardioflow','count'=>60,'servings'=>30],
    ['sku'=>'UPW-CELLIFEIQ-60','name'=>'CellifeIQ','goal'=>'cellular','color'=>'#b8862b','slug'=>'cellifeiq','count'=>30,'servings'=>15],
    ['sku'=>'UPW-UROBALANCE-60','name'=>'UroBalance','goal'=>'urinary','color'=>'#1d6b6e','slug'=>'urobalance','count'=>60,'servings'=>30],
    ['sku'=>'UPW-PRIMEMAX-60','name'=>'PrimeMax','goal'=>'men','color'=>'#2e2c2a','slug'=>'primemax','count'=>60,'servings'=>30],
    ['sku'=>'UPW-MAXDETOX-60','name'=>'MaxDetox','goal'=>'cleanse','color'=>'#2f5233','slug'=>'maxdetox','count'=>60,'servings'=>0],
    ['sku'=>'UPW-THRIVE-60','name'=>'Thrive','goal'=>'daily','color'=>'#c4161c','slug'=>'thrive','count'=>60,'servings'=>0],
    ['sku'=>'UPW-ONFIRE-60','name'=>'OnFire','goal'=>'metabolism','color'=>'#e8a900','slug'=>'onfire','count'=>60,'servings'=>0],
  ];
}
/* "60 capsules" for a launch product, '' for anything else. */
function product_lineup_count($entry,$cap=false){ if(!$entry||empty($entry['count'])) return ''; return (int)$entry['count'].($cap?' Capsules':' capsules'); }
/* The supplied artwork for a launch product ('' when the file is not there): kind '' is the
   bottle-and-box photo, 'info' is the full information sheet. */
function product_lineup_art($entry,$kind=''){
  if(!$entry||empty($entry['slug'])) return '';
  $file='/m/assets/products/'.$entry['slug'].($kind!==''?'-'.$kind:'').'.jpg';
  $disk=dirname(__DIR__).'/assets/products/'.basename($file);
  /* ?v= is the file's change time, so a replaced picture is fetched again instead of served from a visitor's cache */
  return is_file($disk) ? $file.'?v='.(int)@filemtime($disk) : '';
}
function product_lineup_entry($p){
  $sku=trim((string)(is_array($p)?($p['sku']??''):''));$name=strtolower(trim((string)(is_array($p)?($p['product_name']??''):$p)));
  foreach(product_lineup() as $entry){
    if($sku!==''&&strcasecmp($sku,$entry['sku'])===0) return $entry;
    if($name!==''&&$name===strtolower($entry['name'])) return $entry;
  }
  return null;
}
/* A product's one goal: the admin Category field first (a goal key or label), then the
   launch line, then keywords in its name. '' when it fits none of the goals. */
function product_goal($p){
  global $GOAL_LABELS,$GOAL_KW;
  $category=strtolower(trim((string)($p['category']??'')));
  foreach($GOAL_LABELS as $key=>$label) if($category!==''&&($category===$key||$category===strtolower($label))) return $key;
  $entry=product_lineup_entry($p); if($entry) return $entry['goal'];
  $haystack=strtolower((string)($p['product_name']??'').' '.$category);
  foreach($GOAL_KW as $key=>$keywords) foreach($keywords as $keyword)
    if($keyword!==''&&preg_match('/(?<![a-z])'.preg_quote($keyword,'/').'(?![a-z])/',$haystack)) return $key;
  return '';
}
/* A product description as safe HTML. The owner writes plain text in Admin > Products and may use:
     ## Heading        a section title (Ingredients, Directions, Warnings)
     - item            a bullet (also * item)
     **bold**          bold words
     a blank line      a new paragraph
   Everything else is shown as typed; any HTML is escaped, never run. */
function product_description_html($text){
  $text=trim(strip_tags((string)$text));   /* lines are split on any kind of line break below */
  if($text==='') return '';
  $inline=static function($line){ return preg_replace('/\*\*(.+?)\*\*/u','<strong>$1</strong>',esc($line)); };
  $out=[];$para=[];$list=[];
  $flushPara=static function() use (&$out,&$para,$inline){ if($para){ $out[]='<p>'.implode('<br>',array_map($inline,$para)).'</p>'; $para=[]; } };
  $flushList=static function() use (&$out,&$list,$inline){ if($list){ $out[]='<ul>'.implode('',array_map(static function($i) use ($inline){ return '<li>'.$inline($i).'</li>'; },$list)).'</ul>'; $list=[]; } };
  foreach((preg_split('/\R/u',$text) ?: []) as $raw){
    $line=trim($raw);
    if($line===''){ $flushPara(); $flushList(); continue; }
    if(preg_match('/^#{1,3}\s+(.+)$/u',$line,$m)){ $flushPara(); $flushList(); $out[]='<h3>'.$inline($m[1]).'</h3>'; continue; }
    if(preg_match('/^[-*]\s+(.+)$/u',$line,$m)){ $flushPara(); $list[]=$m[1]; continue; }
    $flushList(); $para[]=$line;
  }
  $flushPara(); $flushList();
  return implode('',$out);
}
/* First sentence of the product's own approved description, for cards. Section titles and
   bullets are skipped: the card shows the first real sentence. */
function product_summary($p){
  $plain=[];
  foreach(preg_split('/\R/u',html_entity_decode(strip_tags((string)($p['description']??'')),ENT_QUOTES,'UTF-8')) as $ln){
    $ln=trim($ln); if($ln===''||preg_match('/^(#{1,3}\s|[-*]\s)/u',$ln)) continue; $plain[]=str_replace('**','',$ln);
  }
  $text=trim(preg_replace('/\s+/',' ',implode(' ',$plain)));
  if($text==='') return '';
  if(preg_match('/^(.{20,200}?[.!?][*†]?)(\s|$)/u',$text,$m)) return $m[1];   /* "support.*" ends a sentence too */
  return mb_strimwidth($text,0,160,'…');
}
/* The homepage grid: the launch line in order, then any other published product. A launch
   product that is not yet published is a preview (row null); a product added later in admin
   appears by itself once it is published (entry null). */
function storefront_cards(array $liveProducts){
  $cards=[];$shown=[];
  foreach(product_lineup() as $entry){
    $row=null;
    foreach($liveProducts as $candidate){ $match=product_lineup_entry($candidate); if($match&&$match['sku']===$entry['sku']){ $row=$candidate; break; } }
    if($row) $shown[(int)$row['product_id']]=true;
    $cards[]=['entry'=>$entry,'row'=>$row];
  }
  foreach($liveProducts as $candidate) if(!isset($shown[(int)$candidate['product_id']])) $cards[]=['entry'=>null,'row'=>$candidate];
  return $cards;
}
/* A labelled bottle drawn in the product's colour, on a transparent background so it sits on
   whatever tile it is placed on. Used until a real photo is uploaded, so no product is ever
   shown with another product's picture. */
function product_label_svg($name,$color,$detail=''){
  $color=preg_match('/^#[0-9a-fA-F]{6}$/',(string)$color)?$color:'#0b8fd6';$name=htmlspecialchars((string)$name,ENT_QUOTES|ENT_XML1,'UTF-8');
  $svg="<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 480 600'>"
     ."<rect x='178' y='92' width='124' height='56' rx='10' fill='#1d2730'/><rect x='140' y='140' width='200' height='360' rx='34' fill='#ffffff' stroke='".$color."' stroke-width='4'/>"
     ."<rect x='140' y='238' width='200' height='168' fill='".$color."'/><text x='240' y='292' text-anchor='middle' font-family='Arial,sans-serif' font-size='18' letter-spacing='4' fill='#ffffff'>UPWARD</text>"
     ."<text x='240' y='340' text-anchor='middle' font-family='Arial,sans-serif' font-size='26' font-weight='700' fill='#ffffff'>".$name."</text>"
     .($detail!==''?"<text x='240' y='376' text-anchor='middle' font-family='Arial,sans-serif' font-size='15' fill='#ffffff'>".htmlspecialchars((string)$detail,ENT_QUOTES|ENT_XML1,'UTF-8')."</text>":'')."</svg>";
  return 'data:image/svg+xml;charset=utf-8,'.rawurlencode($svg);
}
function pphoto($p){
  $entry=product_lineup_entry($p);
  $art=product_lineup_art($entry);
  $img=pimg($p);
  /* A photo uploaded in the new admin (upw_...) always wins. A photo carried over from the old system on one
     of the nine products does not: the supplied pictures replace it (the old one can show an old label or,
     for CellifeIQ, the previous formula). Any other product keeps whatever photo it has. */
  if($img!=='' && !($entry && $art!=='' && strncmp(basename(trim((string)($p['image']??''))),'upw_',4)!==0)) return $img;
  if($art!=='') return $art;   /* the supplied pack photography */
  /* A pack's picture is its own bottles, every one of them, drawn from its contents (m/pack-art.php). The supplied
     group photo shows three bottles whatever is in the pack, so it is only the fallback. */
  if(function_exists('product_is_pack')&&product_is_pack($p)&&function_exists('pack_art_url')&&($__packArt=pack_art_url($p))!=='') return $__packArt;
  /* A pack with no photo of its own shows the supplied group picture, not a drawn placeholder. */
  if(function_exists('product_is_pack')&&product_is_pack($p)&&is_file(dirname(__DIR__).'/assets/products/pack.jpg')) return '/m/assets/products/pack.jpg?v='.(int)@filemtime(dirname(__DIR__).'/assets/products/pack.jpg');
  return product_label_svg($p['product_name']??'Upward',pcolor($p),product_lineup_count($entry)); }
/* Per-product brand colour for branded accents: the launch line's colour, else a default. */
function pcolor($p){ $entry=product_lineup_entry($p); return $entry?$entry['color']:'#0b8fd6'; }
function ptint_hex($hex,$amt=0.12){ $hex=ltrim((string)$hex,'#'); if(strlen($hex)<6)$hex='c0392b'; $r=hexdec(substr($hex,0,2));$g=hexdec(substr($hex,2,2));$b=hexdec(substr($hex,4,2));
  $r=round($r*$amt+255*(1-$amt));$g=round($g*$amt+255*(1-$amt));$b=round($b*$amt+255*(1-$amt)); return sprintf('#%02x%02x%02x',$r,$g,$b); }
/* A product card at the shopper's price: their country's currency, their price channel.
   Retail-store layout: photo on a light tile, a descriptive title, approved-review stars when
   there are any, the live promo code, the price (a partner also sees retail struck through and
   the PV), then Add to bag. Nothing on the card is invented: no counts, badges or ratings
   that the catalogue and approved reviews do not hold. */
function pcard($p,array $opt=[]){ $id=(int)$p['product_id']; $nm=esc($p['product_name']); $pc=pcolor($p); $pt=ptint_hex($pc);
  static $promo=false; if($promo===false) $promo=(function_exists('active_promo')&&storefront_enabled())?active_promo():null;
  $unit=price_unit($p,price_channel_current()); $member=pricing_is_member_channel($unit['channel']);
  $retail=$member?price_unit($p,'retail'):null;
  $goal=product_goal($p); $goalLabel=$GLOBALS['GOAL_LABELS'][$goal]??'';
  $pack=function_exists('product_is_pack')&&product_is_pack($p); $bundle=$pack&&function_exists('product_is_bundle')&&product_is_bundle($p);
  $altArt=(!$pack&&product_lineup_entry($p))?(string)product_lineup_art(product_lineup_entry($p),'pack'):''; if($altArt===pphoto($p)) $altArt='';
  $out=(!$pack&&function_exists('product_outcome'))?product_outcome(facts_sku($p)):['outcome'=>''];
  /* a pack: how many bottles, which ones, and what they cost one by one */
  $pk=($pack&&function_exists('pack_contents'))?pack_contents($p):null; $sepLocal=0.0;
  if($pk&&$pk['bottles']>0){ $out=['outcome'=>bottles_text((int)$pk['bottles']).', one order','promise'=>bottles_text((int)$pk['bottles']).'. One order.']; $sepLocal=function_exists('pack_loose_price')?pack_loose_price($p):0.0;   /* the same bottles loose in one bag, after Mix & save (inc/packs.php): no struck-through price the bag does not give */ }
  /* what the hover shows: the promise, three label claims, the button (UMZU-style reveal on the tile) */
  $pov=''; $touch='';
  if($pk&&$pk['bottles']>0){
    $pov='<div class="pov" aria-hidden="true"><b>'.esc($out['promise']).'</b><ul>'.implode('',array_map(static fn($n)=>'<li>'.esc($n).'</li>',array_slice($pk['names'],0,6))).'</ul><span class="pov-actions"><a class="btn pov-more" href="/m/product.php?id='.$id.'">Learn more</a><a class="btn pov-add" href="/m/add.php?id='.$id.'">Add to bag</a></span></div>'; }
  elseif(!$pack&&$out['outcome']!==''){ $f0=function_exists('supplement_facts')?supplement_facts(facts_sku($p)):null; $claims=$f0?array_slice(array_values(array_filter((array)($f0['claims']??[]))),0,3):[];
    $touch=$claims?'<ul class="ptouch">'.implode('',array_map(static fn($c)=>'<li>'.esc($c).'<sup>&dagger;</sup></li>',$claims)).'</ul>':'';
    $pov='<div class="pov" aria-hidden="true"><b>'.esc(($out['promise']??'')!==''?$out['promise']:$out['outcome']).'<sup>&dagger;</sup></b>'
        .($claims?'<ul>'.implode('',array_map(static fn($c)=>'<li>'.esc($c).'<sup>&dagger;</sup></li>',$claims)).'</ul>':'')
        .'<span class="pov-actions"><a class="btn pov-more" href="/m/product.php?id='.$id.'">Learn more</a>'.((function_exists('product_sold_out')&&product_sold_out($p))?sold_out_button('btn pov-add'):'<a class="btn pov-add" href="/m/add.php?id='.$id.'">Add to bag</a>').'</span></div>'; }
  /* a bottle's count as its printed label says it ("60 Tablets" for Thrive); the line's capsule count only where no label is on file */
  $entry0=product_lineup_entry($p); $fcount=($entry0&&!$pack&&function_exists('supplement_facts')&&function_exists('facts_sku'))?trim((string)(supplement_facts(facts_sku($p))['count']??'')):'';
  $count=$entry0?($fcount!==''?ucwords($fcount):product_lineup_count($entry0,true)):(($pk&&$pk['names'])?implode(', ',$pk['names']):'');
  $title=$nm.($goalLabel!==''&&!$pack&&$out['outcome']===''?', '.esc($goalLabel):'').($out['outcome']===''&&$count!==''?', '.$count:'');
  if(!function_exists('reviews_summary')) @include_once __DIR__.'/reviews.php';   /* every page with cards shows approved-review stars (one query a page) */
  $rev=function_exists('reviews_summary')?reviews_summary($id):null;
  $pv=(float)$unit['bv'];
  $ppd=(!$pack&&function_exists('price_per_day'))?price_per_day((float)$unit['local'],supplement_facts(facts_sku($p)),(string)$unit['currency']):'';
  /* a pack (not a bundle) at the retail price: Mix & save is already in its price, so the card says so (inc/packs.php) */
  $pmix=($pack&&function_exists('pack_mix_included'))?pack_mix_included($p,$unit):null;
  /* the picture: the bottle cropped to the bottle, sized for the card (m/inc/images.php); the first card of a page that
     asks for it ($PCARD_LCP, the shop) loads first, every other card lazily */
  static $cardN=0; $lead=($cardN++===0)&&!empty($GLOBALS['PCARD_LCP']); $ph=pphoto($p);
  /* a pack's picture is a square drawn by m/pack-art.php and fills more of the card than a bottle: drawn 39% of a phone or
     tablet, 26% of a laptop, 316 px from 1240 px (the shop, measured), so its own sizes pick its smaller copies */
  $isPackArt=strncmp($ph,'/m/pack-art.php?',16)===0;
  $pic=img_html($ph,['kind'=>'tight','alt'=>(string)$p['product_name'],'class'=>strncmp($ph,'data:',5)!==0?'ph':'','priority'=>$lead,'width'=>800,'height'=>800,
    'sizes'=>$isPackArt?(string)($opt['pack_sizes']??'(min-width: 1240px) 320px, (min-width: 981px) 26vw, 39vw'):(string)($opt['sizes']??'(min-width: 1100px) 200px, (min-width: 700px) 28vw, calc((100vw - 34px) * .6)')]);
  echo '<div class="pcard" style="--pc:'.$pc.';--pct:'.$pt.'"><a class="pic cover" href="/m/product.php?id='.$id.'">'.$pic.($pack?'<span class="pbadge">'.($bundle?'Bundle':'Pack').'</span>':'').'</a>'.$pov
     .'<div class="pb"><a class="pname" href="/m/product.php?id='.$id.'"><h3>'.$title.'</h3></a>'
     .($out['outcome']!==''?'<div class="pout">'.esc($out['outcome']).($pack?'':'<sup>&dagger;</sup>').'</div>':'')
     .($out['outcome']!==''&&$count!==''?'<div class="pcount">'.esc($count).'</div>':'').$touch
     .($rev?'<div class="prev" title="'.esc(number_format($rev['avg'],1)).' out of 5"><span class="s" aria-hidden="true">'.str_repeat('&#9733;',max(0,min(5,(int)floor($rev['avg']+0.5)))).str_repeat('&#9734;',5-max(0,min(5,(int)floor($rev['avg']+0.5)))).'</span> '.(int)$rev['count'].($rev['count']===1?' review':' reviews').'</div>':'')
     .($member&&$pv>0?'<div class="pmeta">'.esc(rtrim(rtrim(number_format($pv,2),'0'),'.')).' PV'.(($retail&&$retail['local']>$unit['local'])?' &middot; Brand Partner price':'').'</div>':'')
     .($promo&&!$bundle?'<div class="ppromo">'.esc($promo['label']).': code '.esc(strtoupper((string)$promo['code'])).'</div>':'')
     .'<div class="price">'.esc(money_in($unit['local'],$unit['currency'])).($retail&&$retail['local']>$unit['local']?' <s>'.esc(money_in($retail['local'],$retail['currency'])).'</s>':(($pk&&!$member&&$sepLocal>(float)$unit['local']+0.009)?' <s>'.esc(money_in($sepLocal,$unit['currency'])).'</s>':'')).'</div>'
     .($ppd!==''?'<div class="pday">'.esc($ppd).'</div>':'')
     .($pmix?'<div class="pday">Mix &amp; save '.(int)$pmix['pct'].'% included'.($pmix['each']!==''?' &middot; '.esc($pmix['each']).' a bottle':'').'</div>':'')
     .((function_exists('product_sold_out')&&product_sold_out($p))?sold_out_button('btn add'):'<a class="btn add" href="/m/add.php?id='.$id.'">Add to bag</a>').'</div></div>'; }   /* a sold-out bottle says so in place of Add to bag (audit 2026-11-12, #61) */

/* The words a product is found by in the site search: its name, goal, category and approved summary and, for a bottle,
   every ingredient its printed label names (the search box says "bottles, ingredients, goals"). One source for the
   results page (m/shop.php) and the suggestions under the search box (m/inc/header.php), so what the suggestions show
   as the shopper types is what the results page lists (mobile build, 2026-12-07). */
function product_search_text(array $p): string {
  $parts=[(string)($p['product_name']??''),$GLOBALS['GOAL_LABELS'][product_goal($p)]??'',(string)($p['category']??''),product_summary($p)];
  $sku=function_exists('facts_sku')?facts_sku($p):''; $f=($sku!==''&&function_exists('supplement_facts'))?supplement_facts($sku):null;
  foreach((array)($f['rows']??[]) as $r) if(is_array($r)&&trim((string)($r['n']??''))!=='') $parts[]=trim((string)$r['n']);
  return implode(' ',array_filter($parts,static fn($s)=>$s!==''));
}

$GOAL_LABELS=['pressure'=>'Healthy Blood Pressure','sugar'=>'Healthy Blood Sugar','heart'=>'Heart & Circulation','cellular'=>'Antioxidant Support','urinary'=>'Urinary Comfort','men'=>"Men's Vitality",'cleanse'=>'Cleanse & Digestive Support','daily'=>'Daily Nutrition','metabolism'=>'Weight Loss & Metabolism'];
$GOAL_KW=['pressure'=>['pressbalance','blood pressure'],'sugar'=>['glucosemax','glucose','blood sugar'],'heart'=>['cardioflow','cardio','heart','circulation'],'cellular'=>['cellifeiq','cellife','antioxidant'],'urinary'=>['urobalance','urinary','bladder'],'men'=>['primemax',"men's"],'cleanse'=>['maxdetox','detox','cleanse','colon'],'daily'=>['thrive','multivitamin','mineral'],'metabolism'=>['onfire','fat burner','metabolic','metabolism']];

/* Product LINES. Each line is a collection page (m/collection.php?line=key). */
$LINES = [
  'capsules' => ['key'=>'capsules','name'=>'Capsules','brand'=>'Upward','tag'=>'Nine focused formulas. One job each.','accent'=>'#0b8fd6','accentd'=>'#0a4f73','tint'=>'#e6f2fa','img'=>product_label_svg('The Upward line','#0b8fd6'),'where'=>" where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' and lower(product_name) not like '%gumm%' ",'soon'=>false],
  'gummies'  => ['key'=>'gummies','name'=>'Gummies','brand'=>'Upward','tag'=>'An approachable format for building an everyday routine.','accent'=>'#d56a26','accentd'=>'#b1531a','tint'=>'#fbe9d8','img'=>'','soon'=>true],
  'skincare' => ['key'=>'skincare','name'=>'Skincare','brand'=>'Upward','tag'=>'A future extension of the Upward approach to clarity and consistency.','accent'=>'#41607080','accentd'=>'#3c5667','tint'=>'#e9f0f4','img'=>'','soon'=>true],
  'shysh'    => ['key'=>'shysh','name'=>'SHYSH','brand'=>'Snatchware','tag'=>'A future bodywear extension within the Upward family.','accent'=>'#9a8268','accentd'=>'#6b5a49','tint'=>'#efe7dd','img'=>'','soon'=>true],
];

/* Admin-editable settings and Country Management. New shared modules are required here. */
require_once __DIR__.'/settings.php';
require_once __DIR__.'/countries.php';
/* MODULE REQUIRES — add one line per new shared library below this marker. */
require_once __DIR__.'/support.php';
require_once __DIR__.'/kyc.php';
require_once __DIR__.'/ranks.php';
require_once __DIR__.'/activity.php';
require_once __DIR__.'/pricing.php';
require_once __DIR__.'/plan_shop.php';   /* the Reward Plan's shop rules: the lowest bottle price, which packs are sold where and to whom */
require_once __DIR__.'/plan_smartship.php';   /* and its Smartship: every 28 days, charged Tuesday to Saturday */
require_once __DIR__.'/paystack.php';
require_once __DIR__.'/bank_transfer.php';
require_once __DIR__.'/members.php';
require_once __DIR__.'/stock.php';
require_once __DIR__.'/reports.php';
require_once __DIR__.'/content.php';
require_once __DIR__.'/sms.php';
require_once __DIR__.'/otp.php';
require_once __DIR__.'/claims.php';
require_once __DIR__.'/order_mail.php';
require_once __DIR__.'/stockists.php';
require_once __DIR__.'/share.php';
require_once __DIR__.'/notify.php';
require_once __DIR__.'/member_ids.php';
require_once __DIR__.'/ops.php';
require_once __DIR__.'/images.php';
/* People photos: m/assets/people/<slug>.webp. '' until the photo has been added, so every slot is optional. */
function people_photo(string $slug): string {
  $f = __DIR__.'/../assets/people/'.$slug.'.webp';
  return is_file($f) ? '/m/assets/people/'.$slug.'.webp?v='.(int)@filemtime($f) : '';
}
function people_photo_html(string $slug, string $alt, string $cls = 'pagehead-photo', int $w = 1536, int $h = 1024, bool $eager = false): string {
  $u = people_photo($slug); if ($u === '') return '';
  return '<div class="'.esc($cls).'"><img src="'.esc($u).'" alt="'.esc($alt).'" width="'.$w.'" height="'.$h.'"'.($eager ? ' fetchpriority="high"' : ' loading="lazy"').'></div>';
}
require_once __DIR__.'/trust.php';
require_once __DIR__.'/facts.php';
require_once __DIR__.'/learn.php';
require_once __DIR__.'/agreement.php';
require_once __DIR__.'/shipping.php';
require_once __DIR__.'/smartship.php';
require_once __DIR__.'/backoffice.php';
require_once __DIR__.'/packs.php';
