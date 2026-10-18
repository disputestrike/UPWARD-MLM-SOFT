<?php
/* Lifecycle worker. Run on Railway cron every ~15 min, either as a command
   (php m/cron.php) or via authenticated HTTP POST. Generates lifecycle jobs
   (abandoned-cart always; replenishment/win-back when LIFECYCLE_SCANS=1) and
   sends everything queued via Resend. Safe to run repeatedly (idempotent). */

$cli = (php_sapi_name() === 'cli');
if (!$cli) {
  $secret = (string)(getenv('CRON_SECRET') ?: '');
  $provided = (string)($_SERVER['HTTP_X_CRON_SECRET'] ?? '');
  if ($_SERVER['REQUEST_METHOD'] !== 'POST' || strlen($secret) < 32 || !hash_equals($secret, $provided)) {
    http_response_code(403); echo 'forbidden'; exit;
  }
  header('Content-Type: text/plain; charset=utf-8');
}

/* One run at a time across every container and trigger (in-container scheduler, Railway cron,
   HTTP, Admin > Scheduled jobs); each run is recorded in m_cron_runs. */
require_once __DIR__.'/inc/cron_runner.php';
$run = cron_run_all($cli ? 'scheduler' : 'http');
echo implode("\n", $run['log'])."\n";
