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

$name = isset($data['name']) ? (string)$data['name'] : '';
$allowed = ['PageView','ViewContent','AddToCart','BeginCheckout','Purchase','Lead','QuizStart','QuizComplete','Search'];
if (!in_array($name, $allowed, true)) {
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

/* Forward to Meta CAPI first (so we can record its status), then persist. */
$srcUrl = function_exists('app_url') ? app_url().'/m/'.basename((string)(parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH) ?: '')) : '';
$capi = capi_forward($name, $event_id, $email, $value, $currency, $srcUrl);

$l = events_db();
if ($l) {
  track_insert($l, $name, $event_id, $email, $product_id, $value, $currency, $props, 'web', $capi);
}

echo json_encode(['ok'=>true, 'event_id'=>$event_id]);
