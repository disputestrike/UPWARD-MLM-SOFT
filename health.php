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

$operatorRaw = trim((string)(getenv('ADMIN_OPERATORS_JSON') ?: ''));
if ($operatorRaw !== '') {
  $decoded = json_decode($operatorRaw, true);
  $valid = is_array($decoded) && count($decoded) > 0;
  $seenIds = [];
  $seenEmails = [];
  foreach ($valid ? $decoded : [] as $operator) {
    $id = is_array($operator)
      ? substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)($operator['id']??'')), 0, 110)
      : '';
    $email = is_array($operator) ? strtolower(trim((string)($operator['email']??''))) : '';
    $hash = is_array($operator) ? trim((string)($operator['password_hash']??'')) : '';
    $role = is_array($operator) ? strtolower(trim((string)($operator['role']??''))) : '';
    $hashInfo = $hash === '' ? [] : password_get_info($hash);
    if ($id === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($hashInfo['algo']) ||
        !in_array($role, ['viewer','support','fulfilment','stockist','finance','marketing','admin'], true) ||
        isset($seenIds[$id]) || isset($seenEmails[$email])) {
      $valid = false;
      break;
    }
    $seenIds[$id] = true;
    $seenEmails[$email] = true;
  }
  $checks['admin_auth'] = $valid;
} else {
  $dbOperators = 0;
  if ($l) {
    $query = @mysqli_query($l, "SELECT COUNT(*) FROM m_admin_operators WHERE status='active'");
    $row = $query ? mysqli_fetch_row($query) : null;
    $dbOperators = (int)($row[0]??0);
  }
  if ($dbOperators > 0) $checks['admin_auth'] = true;
  else {
    $adminHash = trim((string)(getenv('ADMIN_PASSWORD_HASH') ?: ''));
    $hashInfo = $adminHash === '' ? [] : password_get_info($adminHash);
    $checks['admin_auth'] = !empty($hashInfo['algo']);
  }
}

$ok = !in_array(false, $checks, true);
http_response_code($ok ? 200 : 503);
echo json_encode(['ok'=>$ok, 'checks'=>$checks], JSON_UNESCAPED_SLASHES);
