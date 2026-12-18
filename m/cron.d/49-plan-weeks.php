<?php
/* REWARD PLAN WEEKS: runs on every pass of the scheduler, after job 47 (partner facts). Once a Monday 11 pm Lagos close
   has passed and the partner facts include everyone who signed up before it, the new pay engine works the week out from
   the shop's records and stores it beside the current engine (m/inc/plan_weeks.php); every pass also works out again any
   stored week a refund, a late Smartship or a payment recorded late has changed. Only while comp.engine is 'shadow' (or
   'live') and plan.first_close is set; the weeks are paid to nobody and shown to admins only. */
require_once __DIR__.'/../inc/lib.php';
require_once __DIR__.'/../inc/plan_weeks.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Reward Plan weeks: database unavailable'; return; }
    $log[] = plan_weeks_run($db, gmdate('Y-m-d H:i:s'))['line'];
};
