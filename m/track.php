<?php
/* First-party event collector + Meta CAPI bridge (browser side).
   POST JSON {name, event_id, product_id, value, currency, props} from m/inc/events.js.
   - Inserts into m_events (source='web'), attaching the logged-in email when known.
   - Forwards to Meta CAPI with the SAME event_id (browser de-dup) when env is set.
   Always returns JSON {ok,event_id}; never errors the page (200 even on bad input). */
require_once __DIR__.'/inc/auth.php';        // db(), current_user(), session
require_once __DIR__.'/inc/track_php.php';   // events_db(), capi_forward(), track_insert(), track_event_id()
/* Brand, story, and challenge pages remain public while transactional commerce
   is paused, so consented first-party analytics cannot depend on the storefront
   checkout gate. This endpoint is still consent-, rate-, origin-, and size-gated. */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!analytics_consent_granted()) { http_response_code(204); exit; }
if (!rate_limit(rate_key('analytics'), 120, 60)) { http_response_code(429); echo json_encode(['ok'=>false]); exit; }
if (($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) { http_response_code(413); echo json_encode(['ok'=>false]); exit; }
$fetchSite = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
if ($fetchSite !== '' && !in_array($fetchSite, ['same-origin','same-site'], true)) {
  http_response_code(403); echo json_encode(['ok'=>false]); exit;
}

/* Read the JSON body (events.js posts application/json via fetch/sendBeacon). */
$raw  = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) $data = [];

/* The site's events (track_allowed_events() in inc/track_php.php); the old name BeginCheckout is read as InitiateCheckout. */
$name = track_event_name(isset($data['name']) ? (string)$data['name'] : '');
if ($name === '') {
  echo json_encode(['ok'=>false, 'event_id'=>null]);
  exit;
}

$event_id = !empty($data['event_id']) ? preg_replace('/[^A-Za-z0-9._:-]/', '', (string)$data['event_id']) : track_event_id($name);
$event_id = substr($event_id, 0, 64);
$product_id = isset($data['product_id']) ? max(0, (int)$data['product_id']) : null;
$value      = isset($data['value']) && is_numeric($data['value']) ? max(0, min(100000, (float)$data['value'])) : null;
$currency   = preg_match('/^[A-Z]{3}$/', (string)($data['currency'] ?? 'USD')) ? (string)$data['currency'] : 'USD';
$props      = isset($data['props']) && is_array($data['props']) ? $data['props'] : [];

/* Email comes from the session (first-party), never from the client payload. */
$email = '';
$u = current_user();
if ($u && !empty($u['email'])) $email = $u['email'];
/* Work out the visit, then let go of the session before the database and the Meta call (up to 6 seconds). The session
   handler takes no lock, so a session held open across that wait would be written back late and could undo a checkout
   or a bag change another request made meanwhile. $_SESSION stays readable after this. */
track_visit_id();
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

$l = events_db();
/* The same event twice (a refreshed thank-you page sends Purchase-<order> again): counted once, sent to Meta once. */
if ($l && track_seen($l, $event_id, 'web')) { echo json_encode(['ok'=>true, 'event_id'=>$event_id, 'dup'=>true]); exit; }

/* Forward to Meta CAPI first (so we can record its status), then persist. When the server already sent this event
   itself (the thank-you page sends Purchase on its own), Meta has it: the browser's copy is only logged. */
$srcUrl = function_exists('app_url') ? app_url().'/m/'.basename((string)(parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH) ?: '')) : '';
$capi = ($l && track_seen($l, $event_id, 'server')) ? 'skip:server' : capi_forward($name, $event_id, $email, $value, $currency, $srcUrl, $props);

if ($l) {
  track_insert($l, $name, $event_id, $email, $product_id, $value, $currency, $props, 'web', $capi);
}

echo json_encode(['ok'=>true, 'event_id'=>$event_id]);
