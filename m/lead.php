<?php
/* Explicit-consent email capture endpoint. Schema is migration-owned. */
header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/mailer.php';
@include_once __DIR__.'/inc/offers.php';
public_storefront_guard();

$body = json_decode((string)file_get_contents('php://input'), true);
$body = is_array($body) ? $body : [];
/* The sign-up records marketing consent, so it takes the visitor's own session token: another site cannot sign people up
   through a visitor's browser (go-live audit 2026-11-12, #115). The site's own forms send it (m/inc/footer.php). */
if (!csrf_ok((string)($body['csrf'] ?? ($_POST['csrf'] ?? '')))) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'Please reload the page and try again.']);
  exit;
}
$email = email_normalize($body['email'] ?? ($_POST['email'] ?? ''));
$source = substr(trim((string)($body['source'] ?? ($_POST['source'] ?? 'email_capture'))), 0, 60);
$consent = !empty($body['marketing_consent']) || !empty($_POST['marketing_consent']);

if ($email === '') {
  http_response_code(422);
  echo json_encode(['ok'=>false,'error'=>'Please enter a valid email address.']);
  exit;
}
if (function_exists('disposable_email') && disposable_email($email)) {
  http_response_code(422);
  echo json_encode(['ok'=>false,'error'=>'Please use a permanent email address.']);
  exit;
}
if (!$consent) {
  http_response_code(422);
  echo json_encode(['ok'=>false,'error'=>'Please confirm that you want Upward marketing email.']);
  exit;
}
$l = db();
if (!$l) {
  http_response_code(503);
  echo json_encode(['ok'=>false,'error'=>'Email signup is unavailable right now.']);
  exit;
}
/* eight sign-ups an hour from one network address; the answer says so instead of sounding like an outage */
if (!rate_limit(rate_key('email_capture'), 8, 3600)) {
  http_response_code(429);
  echo json_encode(['ok'=>false,'error'=>'That is a lot of sign-ups from one connection. Please try again in an hour.']);
  exit;
}
$attr = function_exists('attribution') ? attribution() : [];
$aSource = substr((string)($attr['source'] ?? ''), 0, 120); $aMedium = substr((string)($attr['medium'] ?? ''), 0, 120); $aCampaign = substr((string)($attr['campaign'] ?? ''), 0, 120);
$aRef = substr((string)($attr['referrer'] ?? ''), 0, 300); $aLanding = substr((string)($attr['landing'] ?? ''), 0, 200);
/* the first touch is kept: a later sign-up from the same address never overwrites where it first came from */
$stmt = mysqli_prepare($l, "INSERT INTO m_leads (email,source,code,utm_source,utm_medium,utm_campaign,referrer,landing,created_at,updated_at)
  VALUES (?,?, '',?,?,?,?,?,NOW(),NOW())
  ON DUPLICATE KEY UPDATE source=VALUES(source),updated_at=NOW()");
if (!$stmt) {
  http_response_code(503);
  echo json_encode(['ok'=>false,'error'=>'Email signup is unavailable right now.']);
  exit;
}
mysqli_stmt_bind_param($stmt, 'sssssss', $email, $source, $aSource, $aMedium, $aCampaign, $aRef, $aLanding);
$saved = mysqli_stmt_execute($stmt);
$newLead = $saved && mysqli_stmt_affected_rows($stmt) === 1;   /* 1 = a new address; 2 or 0 = one we already had */
if (!$saved || !consent_record($email, true, $source)) {
  http_response_code(503);
  echo json_encode(['ok'=>false,'error'=>'Email signup is unavailable right now.']);
  exit;
}
/* the ad click ids of the same first touch, only for a new address, as for the UTM columns */
if ($newLead) { attribution_save_click_ids($l, 'm_leads', 'email', $email, $attr); attribution_save_lead_content($l, $email, $attr); }
$_SESSION['m_lead_email'] = $email;
snapshot_cart_if_known($email);   /* a bag already filled is saved for this address now, so its reminder can follow */
queue_welcome($email, '', $source);
$offer = function_exists('welcome_offer') ? welcome_offer() : null;
$code = $offer ? strtoupper((string)$offer['code']) : '';
echo json_encode(['ok'=>true, 'code'=>$code, 'percent'=>$offer ? (int)$offer['value'] : 0,
  'message'=>$code !== '' ? 'Your code is '.$code.': '.welcome_offer_line($offer).'. It is in your inbox too.' : 'You are in. Watch your inbox.']);
