<?php
/* Lifecycle worker. Run on Railway cron every ~15 min, either as a command
   (php m/cron.php) or via HTTP with ?key=CRON_SECRET. Generates lifecycle jobs
   (abandoned-cart always; replenishment/win-back when LIFECYCLE_SCANS=1) and
   sends everything queued via Resend. Safe to run repeatedly (idempotent). */
require __DIR__.'/inc/mailer.php';

$cli = (php_sapi_name() === 'cli');
if (!$cli) {
  $secret = getenv('CRON_SECRET');
  if (!$secret || !hash_equals($secret, (string)($_GET['key'] ?? ''))) { http_response_code(403); echo 'forbidden'; exit; }
  header('Content-Type: text/plain; charset=utf-8');
}

$log = ['Upward lifecycle cron @ '.date('c')];
lifecycle_generate($log);
mail_process_queue(50, $log);
echo implode("\n", $log)."\n";
