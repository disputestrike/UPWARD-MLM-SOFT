<?php
/* REWARD PLAN WEEKS: every Monday 11 pm Lagos time, once partner facts are fresh (job 47), the new pay engine works the
   week out from the shop's records and stores it beside the current engine (m/inc/plan_weeks.php), and works out again
   any of the last 12 weeks a refund or a late Smartship has changed. Only while comp.engine is 'shadow' (or 'live') and
   plan.first_close is set; the weeks are paid to nobody and shown to admins only. */
require_once __DIR__.'/../inc/lib.php';
require_once __DIR__.'/../inc/plan_weeks.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Reward Plan weeks: database unavailable'; return; }
    $log[] = plan_weeks_run($db, gmdate('Y-m-d H:i:s'))['line'];
};
