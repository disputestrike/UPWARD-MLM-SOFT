<?php
/* EMAIL SERIES: starts the welcome follow-ups, quiz follow-ups, win-back, birthday notes, the monthly journal, the
   yearly list check, the first-purchase emails, the reorder reminders, the thank-you notes, the challenge check-ins,
   the Brand Partner question emails, partner onboarding and the partner birthday note when they are due, then sends
   each running series its next email. Marketing goes only to people who agreed to marketing email; the emails people
   asked for and the Brand Partner emails never go to an address that unsubscribed. Only while Reminders
   (LIFECYCLE_SCANS) is on. Idempotent: every email has its own dedupe key. */
require_once __DIR__.'/../inc/lib.php';
require_once __DIR__.'/../inc/mailer.php';

return static function (array &$log): void {
    if (!ops_flag('LIFECYCLE_SCANS')) { $log[] = 'email journeys: lifecycle scans OFF'; return; }
    $db = db();
    if (!$db) { $log[] = 'email journeys: database unavailable'; return; }
    journeys_scan($db, $log);
};
