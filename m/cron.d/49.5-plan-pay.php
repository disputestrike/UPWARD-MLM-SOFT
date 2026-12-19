<?php
/* REWARD PLAN FRIDAY PAY, DRY RUN: runs on every pass of the scheduler, after job 49 (the weeks). Builds the dry-run pay
   batch of each stored close after the newest one built (m/inc/plan_pay.php): what that Friday would pay each partner,
   what waits and what is owed. Nothing is paid or sent; v4 keeps paying partners. Only while comp.engine is 'shadow'
   (or 'live') and plan.first_close is set. */
require_once __DIR__.'/../inc/lib.php';
require_once __DIR__.'/../inc/plan_pay.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Reward Plan pay: database unavailable'; return; }
    foreach (plan_pay_run($db, gmdate('Y-m-d H:i:s'))['lines'] as $line) $log[] = $line;
};
