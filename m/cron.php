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
$cronFailures = [];
foreach ($cronJobs as $cronJobFile) {
  try {
    $cronJob = require $cronJobFile;
    if (is_callable($cronJob)) $cronJob($log);
  } catch (Throwable $cronError) {
    $log[] = 'Job '.basename($cronJobFile).' failed: '.$cronError->getMessage();
    $cronFailures[] = basename($cronJobFile).': '.$cronError->getMessage();
  }
}
mail_process_queue(100, $log);
/* The owner hears about it: failed jobs, and email that has been failing for more than an hour. */
if ($cronLockDb && function_exists('ops_alert')) {
  $stuck = $cronLockDb->query("SELECT COUNT(*) FROM m_email_queue WHERE status='failed' AND COALESCE(claimed_at,created_at) < NOW() - INTERVAL 1 HOUR");
  $stuckCount = $stuck ? (int)$stuck->fetch_row()[0] : 0;
  if ($cronFailures) @ops_alert('Scheduled job failed', "These scheduled jobs failed on the last run:\n\n".implode("\n", $cronFailures)."\n\nThey run again every 15 minutes; if this repeats, check the admin dashboard and the server log.");
  if ($stuckCount > 0) @ops_alert('Email is not going out', "{$stuckCount} email(s) have been failing for over an hour. Check the email keys on the server (RESEND_API_KEY, RESEND_FROM) and Admin > Dashboard.");
}
echo implode("\n", $log)."\n";
