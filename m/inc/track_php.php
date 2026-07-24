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
  static $ready = false; $l = db(); if (!$l) return null;
  if ($ready) return $l;
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) DEFAULT NULL,
    event_id VARCHAR(64) DEFAULT NULL,
    email VARCHAR(190) DEFAULT '',
    product_id INT DEFAULT 0,
    value DECIMAL(10,2) DEFAULT 0.00,
    currency VARCHAR(8) DEFAULT 'USD',
    props_json TEXT,
    source VARCHAR(10) DEFAULT 'web',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY k_n (name), KEY k_e (email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $ready = true; return $l;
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
function analytics_consent_granted(){
  return (string)($_COOKIE['upw_consent'] ?? '') === 'accepted';
}

/* Forward one event to Meta CAPI. Returns a short status string ('sent','skip:noenv','http<code>','curl:<e>').
   $event_source_url is the page URL the action happened on (optional). */
function capi_forward($name, $event_id, $email, $value, $currency, $event_source_url=''){
  if (!analytics_consent_granted()) return 'skip:noconsent';
  $pixel = getenv('META_PIXEL_ID'); $token = getenv('META_CAPI_TOKEN');
  if (!$pixel || !$token) return 'skip:noenv';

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
  $custom = [];
  if ($value !== null && $value !== '') { $custom['value'] = (float)$value; $custom['currency'] = $currency ?: 'USD'; }
  if ($custom) $event['custom_data'] = $custom;

  $url = 'https://graph.facebook.com/v18.0/'.rawurlencode($pixel).'/events?access_token='.rawurlencode($token);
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
  $res = @curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $cerr = curl_error($ch); curl_close($ch);
  if ($res === false) return 'curl:'.substr($cerr, 0, 40);
  return ($code >= 200 && $code < 300) ? 'sent' : ('http'.$code);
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

  $capi = capi_forward($name, $event_id, $email, $value, $currency, $srcUrl);
  if ($l) track_insert($l, $name, $event_id, $email, $pid, $value, $currency, $arr, 'server', $capi);

  return ['ok'=>true, 'event_id'=>$event_id, 'capi'=>$capi];
}
