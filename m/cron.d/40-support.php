<?php
/* SUPPORT: close answered tickets whose Brand Partner has not replied within
   support.ticket_auto_close_days (0 = never). Idempotent; safe on every cron run. */
require_once __DIR__.'/../inc/lib.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Support auto-close: database unavailable'; return; }
    $days = support_settings()['ticket_auto_close_days'];
    if ($days <= 0) { $log[] = 'Support auto-close: switched off'; return; }
    $log[] = 'Support auto-close: '.support_ticket_auto_close($db).' ticket(s) closed after '.$days.' days without a reply';
};
