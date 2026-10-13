<?php
/* Explicit-consent email capture endpoint. Schema is migration-owned. */
header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');
require_once __DIR__.'/inc/mailer.php';
@include_once __DIR__.'/inc/offers.php';
public_storefront_guard();

$body = json_decode((string)file_get_contents('php://input'), true);
$body = is_array($body) ? $body : [];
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
if (!$l || !rate_limit(rate_key('email_capture'), 8, 3600)) {
  http_response_code(503);
  echo json_encode(['ok'=>false,'error'=>'Email signup is unavailable right now.']);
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
if (!mysqli_stmt_execute($stmt) || !consent_record($email, true, $source)) {
  http_response_code(503);
  echo json_encode(['ok'=>false,'error'=>'Email signup is unavailable right now.']);
  exit;
}
$_SESSION['m_lead_email'] = $email;
queue_welcome($email, '', $source);
$offer = function_exists('welcome_offer') ? welcome_offer() : null;
$code = $offer ? strtoupper((string)$offer['code']) : '';
echo json_encode(['ok'=>true, 'code'=>$code, 'percent'=>$offer ? (int)$offer['value'] : 0,
  'message'=>$code !== '' ? 'Your code is '.$code.': '.(int)$offer['value'].'% off your first bottle. It is in your inbox too.' : 'You are in. Watch your inbox.']);
