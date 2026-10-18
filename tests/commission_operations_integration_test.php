<?php
declare(strict_types=1);

/*
 * The commission week as the office runs it (2026-10-18 walk-through: calculate, approve, post, mature, payout, Excel
 * file, record paid, all in the browser). What that run found, pinned here:
 *  - every scheduled-jobs run is recorded, and a run that finds another in progress skips without running anything;
 *  - a title carried over from the original software is the partner's title, even where an older import stored it only
 *    as legacy_title_rank (18 partners showed as plain Brand Partner);
 *  - a payout refusal says why: already approved, approved by you, or no payment reference.
 */
putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/cron_runner.php';
require_once __DIR__.'/../m/inc/compensation_operations.php';
require_once __DIR__.'/../m/inc/ranks.php';
mysqli_report(MYSQLI_REPORT_OFF);
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function co(string $name, bool $ok, string $detail = ''): void { global $failures; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $failures++; }

/* ---- scheduled jobs ---- */
$before = (int)$db->query('SELECT COUNT(*) FROM m_cron_runs')->fetch_row()[0];
cron_record_run($db, 'test:record', date('Y-m-d H:i:s'), 'ok', ['line one', 'line two'], []);
$row = $db->query("SELECT * FROM m_cron_runs WHERE trigger_source='test:record' ORDER BY id DESC LIMIT 1")->fetch_assoc();
co('a run is recorded with who started it, its status and its log', $row && $row['status'] === 'ok' && $row['log_text'] === "line one\nline two" && (int)$db->query('SELECT COUNT(*) FROM m_cron_runs')->fetch_row()[0] === $before + 1);
/* another connection holds the lock, as a scheduler run in progress would */
$other = new mysqli((string)(getenv('DB_HOST') ?: 'localhost'), (string)getenv('DB_USER'), (string)getenv('DB_PASS'), (string)getenv('DB_NAME'), (int)(getenv('DB_PORT') ?: 3306));
$held = !$other->connect_errno && (int)($other->query("SELECT GET_LOCK('upward_cron_run', 0)")->fetch_row()[0] ?? 0) === 1;
co('fixture: a second connection holds the run lock', $held);
if ($held) {
    $run = cron_run_all('test:overlap');
    co('a run that finds another in progress skips and runs nothing', $run['status'] === 'skipped' && count($run['log']) === 1);
    $other->query("DO RELEASE_LOCK('upward_cron_run')");
}
/* Codex review of bf10f2f: a job that catches its own error and only logs it must still fail the run */
$found = cron_failure_lines(['Weekly close: could not calculate the week ending 2026-10-11: deadlock', 'Smartship: notices=0 due=0 renewed=0 failed=0 duplicate=0',
    'Daily reconciliation: failed (critical 0)', 'Daily reconciliation: clean (critical 0)', 'Compensation: database unavailable.', 'Job 30-smartship.php failed: boom', 'Refund commissions reversed: 0']);
co('a weekly close that could not calculate, a missing database and a failed reconciliation fail the run; counts like failed=0 do not',
    $found === ['Weekly close: could not calculate the week ending 2026-10-11: deadlock', 'Daily reconciliation: failed (critical 0)', 'Compensation: database unavailable.'], json_encode($found));
$runner = (string)file_get_contents(__DIR__.'/../m/inc/cron_runner.php');
$addAt = strpos($runner, 'foreach (cron_failure_lines($log) as $line) $failures[] = $line;');
$statusAt = strpos($runner, "\$status = \$failures ? 'failed' : 'ok';");
co('the runner adds them to the failures before recording the run and alerting', $addAt !== false && $statusAt !== false && $addAt < $statusAt && $addAt < strpos($runner, "@ops_alert('Scheduled job failed'"));
$jobs = cron_job_list();
co('the admin page lists every job with a plain description', count($jobs) === count(glob(__DIR__.'/../m/cron.d/*.php')) && !array_filter($jobs, static fn($j) => trim($j['about']) === ''));
$db->query("DELETE FROM m_cron_runs WHERE trigger_source LIKE 'test:%'");

/* ---- carried-over titles ---- */
$db->query("DELETE FROM m_rank_status WHERE participant_id='T44LT'");
$db->query("INSERT INTO m_rank_status (participant_id,paid_as_rank,title_rank,legacy_title_rank,trail_json) VALUES ('T44LT',0,0,3,'[]')");
$status = rank_status($db, 'T44LT');
co('a title from the original software shows even when only legacy_title_rank holds it', (int)$status['title_rank'] === 3, json_encode($status['title_rank']));
co('the paid-as rank is still earned on the new plan', (int)$status['paid_as_rank'] === 0);
$engine = (string)file_get_contents(__DIR__.'/../m/inc/compensation_v2.php');
co('the weekly engine counts it as already held (never lowered, never paid again as a promotion)', str_contains($engine, "max((int)\$prev['title_rank'], (int)(\$prev['legacy_title_rank'] ?? 0))"));
$db->query("DELETE FROM m_rank_status WHERE participant_id='T44LT'");

/* ---- payout refusals say why ---- */
$who = 'T44PO';
$db->query("DELETE FROM m_compensation_payout_requests WHERE participant_id='{$who}'");
$db->query("DELETE FROM m_compensation_ledger WHERE participant_id='{$who}'");
$db->query("DELETE FROM m_compensation_balances WHERE participant_id='{$who}'");
$ok = $db->query("INSERT INTO m_compensation_balances (participant_id,held,available,reserved,currency) VALUES ('{$who}',0,0,10,'USD')")
   && $db->query("INSERT INTO m_compensation_payout_requests (request_ref,participant_id,amount,currency,status,requested_by,approved_by,approved_at) VALUES ('PAYREQ-{$who}','{$who}',10,'USD','approved','{$who}','op-a',NOW())");
co('fixture: an approved payout of 10 points', (bool)$ok, $db->error);
$id = (int)$db->query("SELECT id FROM m_compensation_payout_requests WHERE request_ref='PAYREQ-{$who}'")->fetch_row()[0];
[$r1, $m1] = compensation_payout_decide($db, $id, 'op-b', 'approve');
co('approving it again says it is already approved', !$r1 && $m1 === 'This payout request is already approved.', $m1);
[$r2, $m2] = compensation_payout_decide($db, $id, 'op-a', 'paid', '', 'BANKREF-1');
co('the approver cannot record the payment, and is told why', !$r2 && str_contains($m2, 'You approved this payout'), $m2);
[$r3, $m3] = compensation_payout_decide($db, $id, 'op-b', 'paid', '', 'AB');
co('a payment needs its bank reference, and says so', !$r3 && str_contains($m3, 'reference'), $m3);
[$r4] = compensation_payout_decide($db, $id, 'op-b', 'paid', 'paid from the file', 'BANKREF-1');
$bal = $db->query("SELECT reserved,lifetime_paid FROM m_compensation_balances WHERE participant_id='{$who}'")->fetch_assoc();
co('a second operator with the reference records it paid', $r4 && (float)$bal['reserved'] === 0.0 && (float)$bal['lifetime_paid'] === 10.0);
[$r5, $m5] = compensation_payout_decide($db, $id, 'op-c', 'paid', '', 'BANKREF-2');
co('a paid payout cannot be paid twice', !$r5 && $m5 === 'This payout request is already paid.', $m5);
$db->query("DELETE FROM m_compensation_payout_requests WHERE participant_id='{$who}'");
$db->query("DELETE FROM m_compensation_ledger WHERE participant_id='{$who}'");
$db->query("DELETE FROM m_compensation_balances WHERE participant_id='{$who}'");

echo $failures === 0 ? "\nCOMMISSION OPERATIONS PASS\n" : "\n{$failures} COMMISSION OPERATIONS FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
