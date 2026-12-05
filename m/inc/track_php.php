<?php
/* Server-side events + Meta Conversions API (CAPI).
   Shared by m/track.php (browser beacon) and thankyou.php (de-duped server Purchase).
   - Logs every event to m_events (first-party, MySQL).
   - If META_PIXEL_ID + META_CAPI_TOKEN are set, forwards to Meta CAPI using the
     SAME event_id as the browser so Meta de-duplicates the two copies. No env => silent skip.
   - Never throws; callers (incl. the thank-you page) must never be broken by tracking. */
require_once __DIR__.'/lib.php';   // db(), esc() — session already started by lib

/* Lazily ensure the events table exists. The Foundation step already creates m_events;
   this CREATE IF NOT EXISTS only fires on a fresh install (e.g. Railway) and mirrors that
   exact schema so behavior is identical everywhere (mirrors mailer_db/orders_db pattern). */
function events_db(){
  return db();
}

/* Generate a server event_id when the caller doesn't supply one. Kept <=64 chars
   (m_events.event_id is varchar(64)) by capping the name prefix. */
function track_event_id($name){
  return substr((string)$name, 0, 32).'-srv-'.bin2hex(random_bytes(10));
}

/* Lowercase-trim then SHA-256, per Meta's user_data hashing spec. Empty => null. */
function _capi_hash_email($email){
  $e = strtolower(trim((string)$email));
  if ($e === '') return null;
  return hash('sha256', $e);
}
/* The browser sends the Global Privacy Control signal (the Sec-GPC: 1 header). */
function analytics_gpc_signal(): bool {
  return trim((string)($_SERVER['HTTP_SEC_GPC'] ?? '')) === '1';
}
/* Analytics and ads run only after the visitor pressed Accept on the cookie notice. A browser that sends the Global
   Privacy Control signal (Sec-GPC: 1) counts as declined, whatever the cookie says: the privacy policy promises it. */
function analytics_consent_granted(){
  if (analytics_gpc_signal()) return false;
  return (string)($_COOKIE['upw_consent'] ?? '') === 'accepted';
}

/* A public ad or analytics ID (GA4_ID, META_PIXEL_ID, GOOGLE_ADS_ID, GOOGLE_ADS_PURCHASE_LABEL, TIKTOK_PIXEL_ID): the
   server variable if set, else the value saved in Admin > Switches > Values (ops_value), in the shape the platform gives
   out, or '' when it is blank or not one (ops_tracking_id_normalize in inc/ops.php). The ID is printed into the page's
   script, so a malformed value, from Admin or from the server, turns that tracker off instead of reaching the page.
   The Conversions API access token is a secret and is never read here: it stays a server variable (META_CAPI_TOKEN). */
function tracking_id(string $name): string {
  $raw = function_exists('ops_value') ? ops_value($name) : trim((string)getenv($name));
  if (!function_exists('ops_tracking_id_normalize')) return '';
  return ops_tracking_id_normalize($name, (string)$raw);
}

/* ---------- One event vocabulary for the site, Meta and Google ----------
   The site's own names (m_events, upwEvent) are Meta's standard event names. Meta gets them as they are; Google
   Analytics 4 gets its recommended ecommerce names. The browser helper (upwTrack in analytics.php) reads these same
   lists, so the two sides cannot drift apart. */
function track_meta_standard_events(): array {
  return ['PageView','ViewContent','AddToCart','InitiateCheckout','AddPaymentInfo','Purchase','Lead','CompleteRegistration','Search'];
}
function track_ga4_names(): array {
  return ['PageView'=>'page_view','ViewContent'=>'view_item','ViewCart'=>'view_cart','AddToCart'=>'add_to_cart',
          'InitiateCheckout'=>'begin_checkout','AddPaymentInfo'=>'add_payment_info','Purchase'=>'purchase',
          'Lead'=>'generate_lead','CompleteRegistration'=>'sign_up','Search'=>'search'];
}
/* TikTok's standard event names for ours. PageView is ttq.page(); an event not listed here is not sent to TikTok. */
function track_tiktok_names(): array {
  return ['ViewContent'=>'ViewContent','AddToCart'=>'AddToCart','InitiateCheckout'=>'InitiateCheckout','AddPaymentInfo'=>'AddPaymentInfo',
          'Purchase'=>'CompletePayment','Lead'=>'SubmitForm','CompleteRegistration'=>'CompleteRegistration','Search'=>'Search'];
}
/* Every event the site sends to /m/track.php. Anything else is dropped there. */
function track_allowed_events(): array {
  return array_merge(track_meta_standard_events(), ['ViewCart','QuizStart','QuizStep','QuizComplete','Review']);
}
/* The site's name for an event, or '' when it is not one of ours. BeginCheckout is the old name for InitiateCheckout
   (a page cached before the change can still send it). */
function track_event_name($name): string {
  $name = (string)$name;
  $aliases = ['BeginCheckout' => 'InitiateCheckout'];
  if (isset($aliases[$name])) $name = $aliases[$name];
  return in_array($name, track_allowed_events(), true) ? $name : '';
}
/* Events that stay in the browser and our own table: a quiz answer is not worth a server call to Meta. */
function track_capi_skipped(): array { return ['QuizStep']; }

/* The id an ad platform knows a product by: its SKU, else its product number. A product catalog feed must use the same. */
function track_content_id(array $p): string {
  $sku = trim((string)($p['sku'] ?? ''));
  if ($sku !== '') return substr($sku, 0, 64);
  return (string)(int)($p['product_id'] ?? 0);
}
/* content_ids, contents, content_type and num_items for a list of lines. Each line: product_id, qty, price (unit, in the
   currency of the event) and optionally name and product (the row, when the caller has it). */
function track_contents(array $lines): array {
  static $rows = [];
  $ids = []; $contents = []; $count = 0;
  foreach ($lines as $line) {
    $pid = (int)($line['product_id'] ?? ($line['product']['product_id'] ?? 0));
    $qty = max(0, (int)($line['qty'] ?? 1));
    if ($pid <= 0 || $qty <= 0) continue;
    $row = $line['product'] ?? null;
    if (!is_array($row)) {
      if (!array_key_exists($pid, $rows)) $rows[$pid] = function_exists('product_row') ? product_row($pid) : null;
      $row = $rows[$pid] ?: ['product_id' => $pid];
    }
    $cid = track_content_id($row);
    $item = ['id' => $cid, 'quantity' => $qty, 'item_price' => round((float)($line['price'] ?? 0), 2)];
    $name = trim((string)($line['name'] ?? ($row['product_name'] ?? '')));
    if ($name !== '') $item['name'] = substr($name, 0, 120);
    if (!in_array($cid, $ids, true)) $ids[] = $cid;
    $contents[] = $item; $count += $qty;
  }
  return ['content_ids' => $ids, 'contents' => $contents, 'content_type' => 'product', 'num_items' => $count];
}
/* One product at one price: ViewContent and a single AddToCart. */
function track_product_payload(array $p, float $unitPrice, string $currency, int $qty = 1): array {
  $qty = max(1, $qty);
  return ['product_id' => (int)($p['product_id'] ?? 0), 'value' => round($unitPrice * $qty, 2), 'currency' => strtoupper($currency ?: 'USD'),
          'quantity' => $qty, 'content_name' => substr(trim((string)($p['product_name'] ?? '')), 0, 120)]
       + track_contents([['product' => $p, 'product_id' => (int)($p['product_id'] ?? 0), 'qty' => $qty, 'price' => $unitPrice]]);
}
/* What one add to the bag put in it ([product_id => quantity added]), priced as the bag prices it: the shopper's
   country, their channel, Smartship where the line is Smartship. Null when nothing was added. */
function track_cart_add_payload(array $added): ?array {
  $lines = []; $value = 0.0; $currency = ''; $first = null; $qty = 0;
  foreach ($added as $pid => $n) {
    $pid = (int)$pid; $n = (int)$n;
    if ($pid <= 0 || $n <= 0) continue;
    $p = function_exists('product') ? product($pid) : null;
    if (!$p) continue;
    $unit = price_unit($p, price_channel_current(!empty($_SESSION['msub'][$pid])), country_current());
    $lines[] = ['product' => $p, 'product_id' => $pid, 'qty' => $n, 'price' => (float)$unit['local']];
    $value += (float)$unit['local'] * $n; $currency = (string)$unit['currency']; $qty += $n;
    if ($first === null) $first = $p;
  }
  if (!$lines) return null;
  $payload = ['product_id' => (int)$first['product_id'], 'value' => round($value, 2), 'currency' => strtoupper($currency ?: 'USD'), 'quantity' => $qty];
  if (count($lines) === 1) $payload['content_name'] = substr(trim((string)($first['product_name'] ?? '')), 0, 120);
  return $payload + track_contents($lines);
}

/* An event for the next page the browser shows, when this request ends in a redirect (a sign-up, an add to the bag
   without the drawer). Kept in the session only with consent; the next page's footer sends it once. */
function track_queue_browser_event(string $name, array $props = [], string $event_id = ''): bool {
  if (!analytics_consent_granted() || track_event_name($name) === '' || session_status() !== PHP_SESSION_ACTIVE) return false;
  if ($event_id !== '') $props['event_id'] = substr(preg_replace('/[^A-Za-z0-9._:-]/', '', $event_id) ?? '', 0, 64);
  $q = is_array($_SESSION['upw_track_pending'] ?? null) ? $_SESSION['upw_track_pending'] : [];
  $q[] = ['name' => track_event_name($name), 'props' => $props];
  $_SESSION['upw_track_pending'] = array_slice($q, -10);
  return true;
}
/* The script that sends the waiting events, emptying the list. '' when nothing waits or consent is gone. */
function track_pending_events_script(): string {
  $q = is_array($_SESSION['upw_track_pending'] ?? null) ? $_SESSION['upw_track_pending'] : [];
  unset($_SESSION['upw_track_pending']);
  if (!$q || !analytics_consent_granted()) return '';
  $calls = '';
  foreach ($q as $e) {
    if (!is_array($e) || track_event_name($e['name'] ?? '') === '') continue;
    $calls .= 'upwEvent('.json_encode(track_event_name($e['name']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).','
            .json_encode(is_array($e['props'] ?? null) ? $e['props'] : (object)[], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).');';
  }
  return $calls === '' ? '' : '<script>try{if(window.upwEvent){'.$calls.'}}catch(e){}</script>';
}

/* The Graph API version the Conversions API is called on. Meta retires a version about two years after it ships, so it
   is a value in Admin > Switches (META_GRAPH_API_VERSION, or the server variable) and not a number in the code. */
const UPW_META_GRAPH_API_DEFAULT = 'v24.0';
function meta_graph_api_version(): string {
  $v = function_exists('ops_value') ? ops_value('META_GRAPH_API_VERSION') : (string)getenv('META_GRAPH_API_VERSION');
  $v = strtolower(trim((string)$v));
  if ($v !== '' && $v[0] !== 'v') $v = 'v'.$v;
  return preg_match('/^v\d{1,3}\.\d{1,2}$/', $v) ? $v : UPW_META_GRAPH_API_DEFAULT;
}
function capi_endpoint(string $pixel): string {
  return 'https://graph.facebook.com/'.meta_graph_api_version().'/'.rawurlencode($pixel).'/events';
}

/* custom_data for Meta: the money, and the products when the event names them. Only the fields Meta reads, each
   bounded, so nothing a browser posts can grow the call or carry anything else. */
function capi_custom_data(array $props, $value, $currency): array {
  $custom = [];
  if ($value !== null && $value !== '') { $custom['value'] = round((float)$value, 2); $custom['currency'] = strtoupper((string)($currency ?: 'USD')); }
  $clean = static function ($s, int $max): string { return substr(trim((string)preg_replace('/[\x00-\x1F\x7F]/', '', (string)$s)), 0, $max); };
  if (!empty($props['content_ids']) && is_array($props['content_ids'])) {
    $ids = [];
    foreach (array_slice($props['content_ids'], 0, 50) as $id) { if (is_scalar($id) && ($id = $clean($id, 64)) !== '') $ids[] = $id; }
    if ($ids) $custom['content_ids'] = array_values(array_unique($ids));
  }
  if (!empty($props['contents']) && is_array($props['contents'])) {
    $cs = [];
    foreach (array_slice($props['contents'], 0, 50) as $c) {
      if (!is_array($c) || !isset($c['id']) || !is_scalar($c['id']) || ($id = $clean($c['id'], 64)) === '') continue;
      $cs[] = ['id' => $id, 'quantity' => max(1, min(1000, (int)($c['quantity'] ?? 1))), 'item_price' => round(max(0, min(100000, (float)($c['item_price'] ?? 0))), 2)];
    }
    if ($cs) $custom['contents'] = $cs;
  }
  if (in_array($props['content_type'] ?? '', ['product', 'product_group'], true)) $custom['content_type'] = $props['content_type'];
  if (isset($props['content_name']) && is_scalar($props['content_name']) && ($n = $clean($props['content_name'], 120)) !== '') $custom['content_name'] = $n;
  if (isset($props['num_items']) && is_numeric($props['num_items'])) $custom['num_items'] = max(0, min(10000, (int)$props['num_items']));
  $order = $props['order_id'] ?? ($props['transaction_id'] ?? '');
  if (is_scalar($order) && ($order = substr((string)preg_replace('/[^A-Za-z0-9_-]/', '', (string)$order), 0, 40)) !== '') $custom['order_id'] = $order;
  if (isset($props['search_string']) && is_scalar($props['search_string']) && ($q = $clean($props['search_string'], 100)) !== '') $custom['search_string'] = $q;
  return $custom;
}

/* Forward one event to Meta CAPI. Returns a short status string ('sent','skip:noenv','http<code>','curl:<e>').
   $event_source_url is the page URL the action happened on (optional); $props carries the products (capi_custom_data). */
function capi_forward($name, $event_id, $email, $value, $currency, $event_source_url='', array $props=[]){
  if (!analytics_consent_granted()) return 'skip:noconsent';
  if (in_array((string)$name, track_capi_skipped(), true)) return 'skip:browseronly';
  $pixel = tracking_id('META_PIXEL_ID');                    /* public: Admin > Switches > Values, or the server variable */
  $token = trim((string)getenv('META_CAPI_TOKEN'));          /* secret: the server variable only */
  if ($pixel === '' || $token === '') return 'skip:noenv';
  $event = capi_event($name, $event_id, $email, $value, $currency, $event_source_url, $props);
  $url = capi_endpoint((string)$pixel).'?access_token='.rawurlencode((string)$token);
  $payload = json_encode(['data' => [$event]]);

  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 6,            // short: tracking must not stall the page
    CURLOPT_CONNECTTIMEOUT => 4,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => $payload,
  ]);
  $res = @curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $cerr = curl_error($ch);
  if ($res === false) return 'curl:'.substr($cerr, 0, 40);
  return ($code >= 200 && $code < 300) ? 'sent' : ('http'.$code);
}

/* The one event object the Conversions API receives (no network: capi_forward sends it). */
function capi_event($name, $event_id, $email, $value, $currency, $event_source_url='', array $props=[]): array {
  $user_data = [];
  $emHash = _capi_hash_email($email);
  if ($emHash) $user_data['em'] = [$emHash];   // Meta expects an array of hashes
  /* Best-effort additional match signals (improve match quality; all optional). */
  if (function_exists('client_ip'))        $user_data['client_ip_address']  = client_ip();
  if (!empty($_SERVER['HTTP_USER_AGENT'])) $user_data['client_user_agent']  = $_SERVER['HTTP_USER_AGENT'];
  if (!empty($_COOKIE['_fbp']))            $user_data['fbp']                = $_COOKIE['_fbp'];
  if (!empty($_COOKIE['_fbc']))            $user_data['fbc']                = $_COOKIE['_fbc'];

  $event = [
    'event_name'    => (string)$name,
    'event_id'      => (string)$event_id,   // SAME id as the browser -> de-dup
    'event_time'    => time(),
    'action_source' => 'website',
    'user_data'     => $user_data ?: (object)[],
  ];
  $base = function_exists('app_url') ? app_url() : '';
  if ($event_source_url !== '' && ($base === '' || strpos($event_source_url, $base) === 0)) $event['event_source_url'] = $event_source_url;
  $custom = capi_custom_data($props, $value, $currency);
  if ($custom) $event['custom_data'] = $custom;
  return $event;
}

/* Insert one row into m_events (matches the Foundation schema exactly). Returns the insert id or 0.
   The 9th arg ($capi_status) is accepted for API stability but not persisted — the shared
   table has no such column; CAPI status is returned to the caller instead. */
function track_insert($l, $name, $event_id, $email, $product_id, $value, $currency, $props, $source, $capi_status=null){
  $name   = substr((string)$name, 0, 60);
  $eid    = substr((string)$event_id, 0, 64);   // column is varchar(64)
  $email  = strtolower(trim((string)$email));
  $pid    = ($product_id === null || $product_id === '') ? 0 : (int)$product_id;
  $val    = ($value === null || $value === '') ? 0 : (float)$value;
  $cur    = substr((string)($currency ?: 'USD'), 0, 8);
  $pj     = is_string($props) ? $props : json_encode($props);
  if ($pj === false || $pj === null) $pj = '{}';
  $pj     = substr($pj, 0, 60000);
  $src    = substr((string)$source, 0, 10);

  $st = mysqli_prepare($l, "insert into m_events
        (name,event_id,email,product_id,value,currency,props_json,source)
        values (?,?,?,?,?,?,?,?)");
  if (!$st) return 0;
  mysqli_stmt_bind_param($st, 'sssidsss', $name, $eid, $email, $pid, $val, $cur, $pj, $src);
  @mysqli_stmt_execute($st);
  return (int)mysqli_stmt_affected_rows($st) > 0 ? (int)mysqli_insert_id($l) : 0;
}

/* True if an event with this id+source already exists (server-side de-dup guard,
   since the shared table carries no unique key). */
function track_seen($l, $event_id, $source){
  $st = mysqli_prepare($l, "select 1 from m_events where event_id=? and source=? limit 1");
  if (!$st) return false;
  $eid = substr((string)$event_id, 0, 64); $src = substr((string)$source, 0, 10);
  mysqli_stmt_bind_param($st, 'ss', $eid, $src); @mysqli_stmt_execute($st);
  return (bool)mysqli_fetch_row(mysqli_stmt_get_result($st));
}

/* PUBLIC: server-side event. Logs to m_events (source='server') and forwards to Meta CAPI.
   $arr keys (all optional): event_id, email, product_id, value, currency, event_source_url, plus any custom props.
   Returns ['ok'=>bool,'event_id'=>string,'capi'=>status]. Used by thankyou.php for a de-duped Purchase. */
function track_server($name, $arr = []){
  $arr = is_array($arr) ? $arr : [];
  $event_id = !empty($arr['event_id']) ? (string)$arr['event_id'] : track_event_id($name);
  $email    = $arr['email'] ?? '';
  if ($email === '' && function_exists('current_user')) { $u = current_user(); if ($u && !empty($u['email'])) $email = $u['email']; }
  $value    = $arr['value']    ?? null;
  $currency = $arr['currency'] ?? 'USD';
  $pid      = $arr['product_id'] ?? null;
  $srcUrl   = (string)($arr['event_source_url'] ?? '');

  $l = events_db();
  /* De-dup: if this exact server event was already logged, don't re-send to CAPI or re-insert. */
  if ($l && track_seen($l, $event_id, 'server')) {
    return ['ok'=>true, 'event_id'=>$event_id, 'capi'=>'skip:dup'];
  }

  $capi = capi_forward($name, $event_id, $email, $value, $currency, $srcUrl, $arr);
  $stored = $arr; unset($stored['email']);   /* the address has its own column; it is not copied into the props */
  if ($l) track_insert($l, $name, $event_id, $email, $pid, $value, $currency, $stored, 'server', $capi);

  return ['ok'=>true, 'event_id'=>$event_id, 'capi'=>$capi];
}
