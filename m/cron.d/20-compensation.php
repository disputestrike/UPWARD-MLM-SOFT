<?php
/* Compensation jobs: calculate each finished week (approval and posting stay with people; a week with no activity
   closes by itself, compensation_close_auto), release held pay that has cleared, and send activity reminders. */
require_once __DIR__.'/../inc/compensation_close.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Compensation: database unavailable.'; return; }
    $log[] = compensation_close_auto($db);
    if (commissions_enabled()) {
        $log[] = 'Compensation: '.compensation_mature_awards($db, 'system:maturity').' awards released to available balances.';
    }
    $log[] = 'Compensation: '.compensation_v2_activity_reminders($db).' activity reminders queued.';
};
