<?php
/* Lifecycle worker. Run on Railway cron every ~15 min, either as a command
   (php m/cron.php) or via authenticated HTTP POST. Generates lifecycle jobs
   (abandoned-cart always; replenishment/win-back when LIFECYCLE_SCANS=1) and
   sends everything queued via Resend. Safe to run repeatedly (idempotent). */
require_once __DIR__.'/inc/mailer.php';
require_once __DIR__.'/inc/pay.php';
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/payments.php';
require_once __DIR__.'/inc/reconciliation.php';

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
   HTTP): a second run that starts while one is going exits at once. */
$cronLockDb = function_exists('db') ? db() : null;
$cronLock = $cronLockDb ? $cronLockDb->query("SELECT GET_LOCK('upward_cron_run', 0) AS got") : false;
if (!$cronLock || (int)($cronLock->fetch_assoc()['got'] ?? 0) !== 1) {
  echo "Upward cron: another run is in progress; skipped.
";
  exit(0);
}

$log = ['Upward lifecycle cron @ '.date('c')];
$released = payment_release_expired_intents(100);
$log[] = 'Expired payment intents released: '.$released;
$reconciliation = reconciliation_run();
$log[] = 'Daily reconciliation: '.($reconciliation['status']??'failed').' (critical '.(int)($reconciliation['critical_count']??0).')';
lifecycle_generate($log);
/* Scheduled jobs: every m/cron.d/*.php returns a callable(array &$log): void. Each job is
   isolated, so one failing job never stops the others or the email queue. */
$cronJobs = glob(__DIR__.'/cron.d/*.php') ?: [];
sort($cronJobs, SORT_STRING);
foreach ($cronJobs as $cronJobFile) {
  try {
    $cronJob = require $cronJobFile;
    if (is_callable($cronJob)) $cronJob($log);
  } catch (Throwable $cronError) {
    $log[] = 'Job '.basename($cronJobFile).' failed: '.$cronError->getMessage();
    if (function_exists('log_error')) @log_error('cron_job_failed', basename($cronJobFile).': '.$cronError->getMessage());
  }
}
mail_process_queue(100, $log);
echo implode("\n", $log)."\n";
