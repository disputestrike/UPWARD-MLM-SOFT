<?php
/* First-party event collector + Meta CAPI bridge (browser side).
   POST JSON {name, event_id, product_id, value, currency, props} from m/inc/events.js.
   - Inserts into m_events (source='web'), attaching the logged-in email when known.
   - Forwards to Meta CAPI with the SAME event_id (browser de-dup) when env is set.
   Always returns JSON {ok,event_id}; never errors the page (200 even on bad input). */
require __DIR__.'/inc/auth.php';        // db(), current_user(), session
require __DIR__.'/inc/track_php.php';   // events_db(), capi_forward(), track_insert(), track_event_id()

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

/* Read the JSON body (events.js posts application/json via fetch/sendBeacon). */
$raw  = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) $data = [];

$name = isset($data['name']) ? (string)$data['name'] : '';
if ($name === '' || strlen($name) > 60) {
  echo json_encode(['ok'=>false, 'event_id'=>null]);
  exit;
}

$event_id = !empty($data['event_id']) ? (string)$data['event_id'] : track_event_id($name);
$product_id = $data['product_id'] ?? null;
$value      = $data['value'] ?? null;
$currency   = $data['currency'] ?? 'USD';
$props      = isset($data['props']) && is_array($data['props']) ? $data['props'] : [];

/* Email comes from the session (first-party), never from the client payload. */
$email = '';
$u = current_user();
if ($u && !empty($u['email'])) $email = $u['email'];

/* Forward to Meta CAPI first (so we can record its status), then persist. */
$srcUrl = '';
if (!empty($_SERVER['HTTP_REFERER'])) $srcUrl = $_SERVER['HTTP_REFERER'];
$capi = capi_forward($name, $event_id, $email, $value, $currency, $srcUrl);

$l = events_db();
if ($l) {
  track_insert($l, $name, $event_id, $email, $product_id, $value, $currency, $props, 'web', $capi);
}

echo json_encode(['ok'=>true, 'event_id'=>$event_id]);
