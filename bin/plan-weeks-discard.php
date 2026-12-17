<?php
declare(strict_types=1);

/*
 * Empties the Reward Plan's shadow weeks (m/inc/plan_weeks.php), so the weekly job starts again from plan.first_close.
 * Needed only after plan.first_close or the plan's rules were changed while weeks were stored: the job then stops with
 * "discard the shadow weeks to start again". Shadow weeks paid nobody, so nothing paid is touched. Waits for a running
 * job to finish; all of it or nothing. The admin view of the weeks (build step 7) will offer the same.
 *   php bin/plan-weeks-discard.php --yes
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = is_file(__DIR__.'/../m/inc/lib.php') ? (string)realpath(__DIR__.'/..') : '/var/www/html';
require_once $root.'/m/inc/lib.php';
require_once $root.'/m/inc/plan_weeks.php';
if (!in_array('--yes', $argv ?? [], true)) { echo "plan-weeks-discard: add --yes to empty the shadow weeks\n"; exit(2); }
$db = db();
if (!$db) { echo "plan-weeks-discard: no database\n"; exit(1); }
if (!plan_weeks_ready($db)) { echo "plan-weeks-discard: migration 20261218_101 has not run; nothing to discard\n"; exit(0); }
try {
    $n = plan_weeks_discard($db, (string)plan_engine_rules_default()['plan_family']);
    echo "plan-weeks-discard: {$n} shadow week revision(s) removed; the next run starts again from plan.first_close\n";
} catch (Throwable $e) {
    echo 'plan-weeks-discard: not done ('.$e->getMessage().")\n";
    exit(1);
}
