<?php
/* EMAIL SERIES: starts the welcome follow-ups, quiz follow-ups, win-back, birthday notes, the monthly journal and the
   yearly list check when they are due, then sends each running series its next email. Only to people who agreed to
   marketing email, and only while Reminders (LIFECYCLE_SCANS) is on. Idempotent: every email has its own dedupe key. */
require_once __DIR__.'/../inc/lib.php';
require_once __DIR__.'/../inc/mailer.php';

return static function (array &$log): void {
    if (!ops_flag('LIFECYCLE_SCANS')) { $log[] = 'email journeys: lifecycle scans OFF'; return; }
    $db = db();
    if (!$db) { $log[] = 'email journeys: database unavailable'; return; }
    journeys_scan($db, $log);
};
