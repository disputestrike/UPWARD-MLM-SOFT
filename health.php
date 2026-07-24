<?php
/* Readiness check: production is healthy only when core configuration and the
   database are available. No environment inventory or host-header self-request
   is exposed to anonymous callers. */
require_once __DIR__.'/m/inc/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$checks = [
  'database' => false,
  'app_url' => false,
  'app_secret' => false,
  'admin_auth' => false,
];

$cfg = db_config();
$l = db();
$checks['database'] = !empty($cfg['configured']) && $l && @mysqli_ping($l);

$appUrl = trim((string)(getenv('APP_URL') ?: ''));
$parts = $appUrl === '' ? false : @parse_url($appUrl);
$checks['app_url'] = is_array($parts)
  && in_array(strtolower((string)($parts['scheme'] ?? '')), app_is_production() ? ['https'] : ['http','https'], true)
  && !empty($parts['host']);

$checks['app_secret'] = strlen((string)(getenv('APP_SECRET') ?: '')) >= 32;

$adminHash = trim((string)(getenv('ADMIN_PASSWORD_HASH') ?: ''));
$hashInfo = $adminHash === '' ? [] : password_get_info($adminHash);
$checks['admin_auth'] = !empty($hashInfo['algo']);

$ok = !in_array(false, $checks, true);
http_response_code($ok ? 200 : 503);
echo json_encode(['ok'=>$ok, 'checks'=>$checks], JSON_UNESCAPED_SLASHES);
