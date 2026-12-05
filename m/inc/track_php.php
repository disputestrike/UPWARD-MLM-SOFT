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
/* analytics_gpc_signal() and analytics_consent_granted() live in inc/lib.php: the first-touch cookie needs them before
   any page code runs. */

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
   $event_source_url is the page URL the action happened on (optional); $props carries the products (capi_custom_data).
   $saved is for an event sent with no browser in front of it (a payment confirmed by PayPal or Paystack): the choice the
   shopper made on the cookie notice at checkout and the match data kept then (ad_purchase_saved_context), used instead
   of this request's cookies. Nothing is sent unless that choice was 'accepted'.
   Tests replace the network with $GLOBALS['upward_capi_transport'] = function (string $url, string $json): array {
   return [http status, body]; }. */
function capi_forward($name, $event_id, $email, $value, $currency, $event_source_url='', array $props=[], ?array $saved=null){
  if ($saved === null ? !analytics_consent_granted() : (string)($saved['consent'] ?? '') !== 'accepted') return 'skip:noconsent';
  if (in_array((string)$name, track_capi_skipped(), true)) return 'skip:browseronly';
  $pixel = tracking_id('META_PIXEL_ID');                    /* public: Admin > Switches > Values, or the server variable */
  $token = trim((string)getenv('META_CAPI_TOKEN'));          /* secret: the server variable only */
  if ($pixel === '' || $token === '') return 'skip:noenv';
  $event = capi_event($name, $event_id, $email, $value, $currency, $event_source_url, $props, $saved);
  $url = capi_endpoint((string)$pixel).'?access_token='.rawurlencode((string)$token);
  $payload = json_encode(['data' => [$event]]);

  $transport = $GLOBALS['upward_capi_transport'] ?? null;
  if (is_callable($transport)) {
    $reply = $transport($url, (string)$payload);
    $code = is_array($reply) ? (int)($reply[0] ?? 0) : 0;
    return ($code >= 200 && $code < 300) ? 'sent' : ('http'.$code);
  }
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

/* A Meta browser cookie (_fbp, _fbc) as Meta writes it: fb.1.<time>.<value>, letters, digits, dot, dash, underscore. */
function capi_cookie_value($value, int $max = 500): string {
  if (!is_scalar($value)) return '';
  $v = substr((string)preg_replace('/[^A-Za-z0-9._-]/', '', (string)$value), 0, $max);
  return preg_match('/^fb\.\d\.\d{10,13}\./', $v) ? $v : '';
}
/* The _fbc value Meta's pixel would have written for a click: fb.1.<unix milliseconds of the click>.<fbclid>. Used when the
   cookie is missing (an in-app browser that dropped it, a payment confirmed with no browser) but the fbclid is known. */
function capi_fbc_from_fbclid(string $fbclid, int $clickMs = 0): string {
  $fbclid = attribution_clean_click_id($fbclid);
  if ($fbclid === '') return '';
  if ($clickMs <= 0) $clickMs = (int)floor(microtime(true) * 1000);
  return 'fb.1.'.$clickMs.'.'.$fbclid;
}
/* The match signals this request carries: network address, browser, Meta's cookies, and the fbclid of this visit (the
   link's own, or the first touch's, with the time it was seen). */
function capi_match_from_request(): array {
  $a = function_exists('attribution') ? attribution() : [];
  $fbclid = attribution_clean_click_id($_GET['fbclid'] ?? '');
  $clickMs = 0;
  if ($fbclid === '') { $fbclid = attribution_clean_click_id($a['fbclid'] ?? ''); $clickMs = max(0, (int)($a['ts'] ?? 0)) * 1000; }
  return ['ip' => function_exists('client_ip') ? client_ip() : '', 'ua' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 512),
          'fbp' => capi_cookie_value($_COOKIE['_fbp'] ?? ''), 'fbc' => capi_cookie_value($_COOKIE['_fbc'] ?? ''), 'fbclid' => $fbclid, 'fbclid_ms' => $clickMs];
}

/* The one event object the Conversions API receives (no network: capi_forward sends it). $saved: see capi_forward. */
function capi_event($name, $event_id, $email, $value, $currency, $event_source_url='', array $props=[], ?array $saved=null): array {
  $match = $saved ?? capi_match_from_request();
  $user_data = [];
  $emHash = _capi_hash_email($email);
  if ($emHash) $user_data['em'] = [$emHash];   // Meta expects an array of hashes
  /* Best-effort additional match signals (improve match quality; all optional). */
  $ip = (string)($match['ip'] ?? '');
  if ($ip !== '' && $ip !== '0.0.0.0' && filter_var($ip, FILTER_VALIDATE_IP)) $user_data['client_ip_address'] = $ip;
  if (($ua = trim((string)($match['ua'] ?? ''))) !== '') $user_data['client_user_agent'] = $ua;
  if (($fbp = capi_cookie_value($match['fbp'] ?? '')) !== '') $user_data['fbp'] = $fbp;
  $fbc = capi_cookie_value($match['fbc'] ?? '');
  if ($fbc === '' && (string)($match['fbclid'] ?? '') !== '') $fbc = capi_fbc_from_fbclid((string)$match['fbclid'], (int)($match['fbclid_ms'] ?? 0));
  if ($fbc !== '') $user_data['fbc'] = $fbc;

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

  /* An event the browser sent (only ever with consent: m/track.php stops before this without it) also records its visit
     and where that visitor first came from, for the funnel by ad source (Admin > Growth numbers). A database without
     those columns yet (migration 070 not run) keeps the event without them. */
  $st = false;
  if ($src === 'web') {
    $visit = track_visit_id();
    $a = function_exists('attribution') ? attribution() : [];
    $us = substr((string)($a['source'] ?? ''), 0, 120); $uc = substr((string)($a['campaign'] ?? ''), 0, 120); $uco = substr((string)($a['content'] ?? ''), 0, 120);
    if ($visit !== '' && ($st = @mysqli_prepare($l, "insert into m_events
        (name,event_id,email,product_id,value,currency,props_json,source,visit_id,utm_source,utm_campaign,utm_content)
        values (?,?,?,?,?,?,?,?,?,?,?,?)"))) {
      mysqli_stmt_bind_param($st, 'sssidsssssss', $name, $eid, $email, $pid, $val, $cur, $pj, $src, $visit, $us, $uc, $uco);
    }
  }
  if (!$st) {
    $st = mysqli_prepare($l, "insert into m_events
        (name,event_id,email,product_id,value,currency,props_json,source)
        values (?,?,?,?,?,?,?,?)");
    if (!$st) return 0;
    mysqli_stmt_bind_param($st, 'sssidsss', $name, $eid, $email, $pid, $val, $cur, $pj, $src);
  }
  @mysqli_stmt_execute($st);
  return (int)mysqli_stmt_affected_rows($st) > 0 ? (int)mysqli_insert_id($l) : 0;
}

/* The visit an event belongs to: a random id kept in the session (never a cookie of its own), renewed after 30 minutes
   without an event, the way Google Analytics counts a session. Called only for an event the visitor consented to.
   The session is written only for a new visit or when the last mark is over 5 minutes old, so most beacons leave it
   byte-identical (lazy_write then only touches the timestamp) and cannot overwrite a checkout or bag change made by
   another request at the same moment (the session handler takes no lock). Once a request has closed its session
   (m/track.php does, before the Meta call), the id worked out earlier in that request is returned; '' if there was none. */
function track_visit_id(): string {
  static $last = '';
  if (session_status() !== PHP_SESSION_ACTIVE) return $last;
  $now = time();
  $v = $_SESSION['upw_visit'] ?? null;
  if (!is_array($v) || !preg_match('/^[a-f0-9]{32}$/', (string)($v['id'] ?? '')) || $now - (int)($v['at'] ?? 0) > 1800) {
    $v = ['id' => bin2hex(random_bytes(16)), 'at' => $now];
    $_SESSION['upw_visit'] = $v;
  } elseif ($now - (int)($v['at'] ?? 0) > 300) {
    $v['at'] = $now;
    $_SESSION['upw_visit'] = $v;
  }
  return $last = (string)$v['id'];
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

/* ---------- The Purchase of a paid order: one per order, from the thank-you page or the payment confirmation ----------
   The event id is 'Purchase-<order ref>' wherever it is sent from (the thank-you page's browser copy uses the same), so
   Meta keeps one. A payment confirmed by PayPal or Paystack (the webhook, or the shopper's browser coming back), or a
   bank transfer applied in Admin, sends the server copy at once through ad_purchase_signal(), with the choice and match
   data saved on the payment intent at checkout: a shopper whose in-app browser never reaches the thank-you page is
   still counted, and only when they accepted analytics and ads. The order row records that it was sent
   (m_orders.ad_purchase_at, ad_purchase_status), so it never goes twice, whichever of the two gets there first. */
function track_purchase_event_id(string $orderRef): string { return 'Purchase-'.$orderRef; }
/* value, currency, transaction_id and the products, for the browser copy, the server copy and m_events alike. */
function track_purchase_props(array $order, array $items): array {
  return ['value' => (float)($order['total'] ?? 0), 'currency' => (string)(($order['currency'] ?? '') ?: 'USD'), 'transaction_id' => (string)($order['ref'] ?? '')]
    + track_contents(array_map(static function ($it) { return ['product_id' => (int)$it['product_id'], 'qty' => (int)$it['qty'], 'price' => (float)$it['price'], 'name' => (string)$it['name']]; }, $items));
}
/* Claim the order's one server Purchase. true: this caller sends it. false: it was already claimed. null: the database
   has no such column yet (migration 068 not run), and the m_events check in track_server() is the only guard. */
function ad_purchase_claim(mysqli $l, string $orderRef): ?bool {
  $st = @mysqli_prepare($l, "UPDATE m_orders SET ad_purchase_at=NOW(),ad_purchase_status='claimed' WHERE ref=? AND ad_purchase_at IS NULL");
  if (!$st) return null;
  mysqli_stmt_bind_param($st, 's', $orderRef);
  if (!@mysqli_stmt_execute($st)) return null;
  return mysqli_stmt_affected_rows($st) === 1;
}
function ad_purchase_record(mysqli $l, string $orderRef, string $status): void {
  $st = @mysqli_prepare($l, 'UPDATE m_orders SET ad_purchase_status=? WHERE ref=?');
  if (!$st) return;
  $status = substr($status !== '' ? $status : 'done', 0, 40);
  mysqli_stmt_bind_param($st, 'ss', $status, $orderRef);
  @mysqli_stmt_execute($st);
}
/* The shopper's choice for this payment: what they chose on the cookie notice when the payment started (saved on the
   intent; Global Privacy Control counted as declined then). When the request in hand comes from their own browser
   (the session that started this payment), their choice now counts too: consent withdrawn since, or a Global Privacy
   Control signal, is a no. A webhook, the scheduler or an operator in Admin never stands in for the shopper. */
function ad_purchase_consent(array $intent): string {
  if ((string)($intent['ad_consent'] ?? '') !== 'accepted') return 'declined';
  $open = session_status() === PHP_SESSION_ACTIVE ? (string)($_SESSION['m_open_intent'] ?? '') : '';
  if ($open !== '' && hash_equals($open, (string)($intent['intent_ref'] ?? '')) && !analytics_consent_granted()) return 'declined';
  return 'accepted';
}
/* What capi_forward() sends for a payment confirmed with no browser: the choice above and, only when it is 'accepted',
   the address, browser and Meta cookies saved at checkout and the visit's fbclid with the time it was seen. */
function ad_purchase_saved_context(array $intent): array {
  $consent = ad_purchase_consent($intent);
  if ($consent !== 'accepted') return ['consent' => $consent];
  $snap = json_decode((string)($intent['attribution_snapshot'] ?? ''), true);
  $snap = is_array($snap) ? $snap : [];
  $fbclid = attribution_clean_click_id(($intent['fbclid'] ?? '') ?: ($snap['fbclid'] ?? ''));
  $seen = max(0, (int)($snap['ts'] ?? 0));
  if ($seen <= 0 && !empty($intent['created_at'])) $seen = (int)strtotime((string)$intent['created_at']);
  return ['consent' => 'accepted', 'ip' => (string)($intent['ad_client_ip'] ?? ''), 'ua' => (string)($intent['ad_user_agent'] ?? ''),
          'fbp' => (string)($intent['ad_fbp'] ?? ''), 'fbc' => (string)($intent['ad_fbc'] ?? ''), 'fbclid' => $fbclid, 'fbclid_ms' => $seen * 1000];
}
/* The server Purchase for an order whose payment was just confirmed. Returns what happened: 'sent', 'skip:noconsent',
   'skip:noenv', 'http<code>' (it went, the order records the answer), or why nothing was done: 'skip:unpaid',
   'skip:nochoice' (no intent with a saved choice, an earnings payment or an intent from before this change: the
   thank-you page decides, with the shopper's browser in front of it), 'skip:claimed' or 'skip:dup' (already sent).
   Never throws: a payment never waits on Meta. */
function ad_purchase_signal(string $orderRef): string {
  try {
    $orderRef = strtoupper(trim($orderRef));
    $l = events_db();
    if (!$l || !preg_match('/^UP-[A-F0-9]{8}$/', $orderRef)) return 'skip:nodb';
    $st = mysqli_prepare($l, 'SELECT * FROM m_orders WHERE ref=? LIMIT 1');
    if (!$st) return 'skip:nodb';
    mysqli_stmt_bind_param($st, 's', $orderRef); mysqli_stmt_execute($st);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$order || !in_array((string)$order['status'], ['paid','processing','shipped','out_for_delivery','delivered'], true)) return 'skip:unpaid';
    $st = mysqli_prepare($l, "SELECT * FROM m_payment_intents WHERE order_ref=? AND status='captured' ORDER BY id DESC LIMIT 1");
    if (!$st) return 'skip:nochoice';
    mysqli_stmt_bind_param($st, 's', $orderRef); mysqli_stmt_execute($st);
    $intent = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    if (!$intent || !in_array((string)($intent['ad_consent'] ?? ''), ['accepted', 'declined'], true)) return 'skip:nochoice';
    $claim = ad_purchase_claim($l, $orderRef);
    if ($claim === false) return 'skip:claimed';
    $eventId = track_purchase_event_id($orderRef);
    if (track_seen($l, $eventId, 'server')) { if ($claim) ad_purchase_record($l, $orderRef, 'skip:dup'); return 'skip:dup'; }
    $items = [];
    $res = mysqli_query($l, 'SELECT product_id,name,qty,price FROM m_order_items WHERE order_id='.(int)$order['id'].' ORDER BY id');
    while ($res && ($row = mysqli_fetch_assoc($res))) $items[] = $row;
    $props = track_purchase_props($order, $items);
    $base = function_exists('canonical_base_url') ? canonical_base_url() : '';
    $capi = capi_forward('Purchase', $eventId, (string)$order['email'], $props['value'], $props['currency'], $base !== '' ? $base.'/m/checkout.php' : '', $props, ad_purchase_saved_context($intent));
    track_insert($l, 'Purchase', $eventId, (string)$order['email'], null, $props['value'], $props['currency'], $props + ['sent_from' => 'payment'], 'server', $capi);
    if ($claim) ad_purchase_record($l, $orderRef, $capi);
    return $capi;
  } catch (Throwable $e) {
    return 'skip:error';
  }
}
