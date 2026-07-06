<?php
/* Railway healthcheck — always returns 200 and NEVER touches the database, so the
   service comes up green even before DB env/import is configured.
   ?deep=1 adds an env-PRESENCE report (✓/✗ only — never values) + a DB ping,
   so the operator can see at a glance which launch keys are still missing. */
http_response_code(200);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

if (($_GET['deep'] ?? '') !== '1') { echo 'ok'; exit; }

echo "ok\n\n-- env presence (never values) --\n";
$groups = [
  'REQUIRED FOR LAUNCH' => ['ADMIN_PASS','IMPORT_KEY','APP_SECRET','APP_URL'],
  'PAYMENTS'            => ['PAYPAL_CLIENT_ID','PAYPAL_SECRET','PAYPAL_ENV','PAYPAL_WEBHOOK_ID'],
  'EMAIL'               => ['RESEND_API_KEY','RESEND_FROM','CRON_SECRET'],
  'TAX'                 => ['TAX_STATE','TAX_RATE'],
  'MARKETING (optional)'=> ['GA4_ID','META_PIXEL_ID','META_CAPI_TOKEN','LIFECYCLE_SCANS'],
  'COMMISSION (defaults ok)' => ['COMMISSION_RATE','AMBASSADOR_WELCOME','PAYOUT_MIN'],
];
foreach ($groups as $label => $keys) {
  echo "[$label]\n";
  foreach ($keys as $k) {
    $v = getenv($k);
    echo '  '.($v !== false && $v !== '' ? "\xE2\x9C\x93" : "\xE2\x9C\x97").' '.$k."\n";
  }
}
echo "\n-- warnings --\n";
if ((getenv('PAYPAL_ENV') ?: 'sandbox') !== 'live' && getenv('PAYPAL_CLIENT_ID')) echo "! PAYPAL_ENV is not 'live' — captures hit the sandbox\n";
if (!getenv('ADMIN_PASS')) echo "! ADMIN_PASS unset — admin uses the public dev default\n";
if (!getenv('IMPORT_KEY')) echo "! IMPORT_KEY unset — seeder is guarded by the public default key\n";
if (!getenv('TAX_RATE')) echo "! tax engine dormant — no sales tax is charged\n";
echo "\n-- app+db --\n";
/* DB resolution lives in m/inc/lib.php; ping through the app itself (sitemap needs a working DB): */
$ping = @file_get_contents((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http').'://'.($_SERVER['HTTP_HOST'] ?? 'localhost').'/m/sitemap.php');
echo ($ping !== false && strpos((string)$ping, '<urlset') !== false) ? "\xE2\x9C\x93 app+db serving (sitemap renders)\n" : "\xE2\x9C\x97 app/db not verified via sitemap\n";
