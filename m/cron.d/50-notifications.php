<?php
declare(strict_types=1);

/* Account emails for events that happen inside database transactions: refunds, posted weekly
   statements, payout status, rank-ups, new team members and orders through a partner's link.
   Each event is queued once (its de-duplication key is built from the event), so running this
   every few minutes never sends twice. See m/inc/notify.php. */
return static function (array &$log): void {
    $db = db();
    if (!$db) {
        $log[] = 'Notifications: database unavailable';
        return;
    }
    notify_run_scans($db, $log);
};
