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
$held = !$other->connect_errno && (int)($other->query("SELECT GET_LOCK('".$other->real_escape_string(cron_lock_name($db))."', 0)")->fetch_row()[0] ?? 0) === 1;   /* the lock is named for this database (cron_lock_name) */
co('fixture: a second connection holds the run lock', $held);
if ($held) {
    $run = cron_run_all('test:overlap');
    co('a run that finds another in progress skips and runs nothing', $run['status'] === 'skipped' && count($run['log']) === 1);
    $other->query("DO RELEASE_LOCK('".$other->real_escape_string(cron_lock_name($db))."')");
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

/* ---- council review 2026-10-19: what could pay twice or pay the wrong account ---- */
$person = 'UPP-T44PO';
$db->query("DELETE FROM m_payout_profiles WHERE person_ref='{$person}'");
$db->query("DELETE FROM m_people WHERE person_ref='{$person}'");
$db->query("UPDATE m_compensation_balances SET reserved=40 WHERE participant_id='{$who}'");
$fx = $db->query("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,display_name,status,source_record_sha256) VALUES ('{$person}','distributor','{$who}','Council Test','active',REPEAT('c',64))")
   && $db->query("INSERT INTO m_payout_profiles (profile_ref,person_ref,country_code,bank_name,bank_code,account_name,account_number,status) VALUES ('PP-T44PO','{$person}','NG','Test Bank','058','Council Test','0123456780','verified')");
co('fixture: a partner with a verified bank account', (bool)$fx, $db->error);
$mk = static function (string $ref, string $status, string $batch, string $account, string $approvedBy = 'op-a') use ($db, $who): int {
    $db->query("INSERT INTO m_compensation_payout_requests (request_ref,participant_id,amount,currency,status,requested_by,approved_by,approved_at,batch_ref,bank_code,account_number)
        VALUES ('{$ref}','{$who}',10,'USD','{$status}','{$who}','".($status === 'approved' ? $approvedBy : '')."',".($status === 'approved' ? 'NOW()' : 'NULL').",'{$batch}','058','{$account}')");
    return (int)$db->insert_id;
};
/* a reused bank reference */
$dup = $mk('PAYREQ-T44-DUP', 'approved', '', '0123456780');
[$d1, $dm] = compensation_payout_decide($db, $dup, 'op-b', 'paid', '', 'BANKREF-1');
co('a bank reference already recorded on another payout is refused', !$d1 && str_contains($dm, 'already recorded on another payout'), $dm);
[$d2] = compensation_payout_decide($db, $dup, 'op-b', 'paid', '', 'BANKREF-2');
co('the same payout with its own reference is recorded', $d2);
/* an exported payout may already have been sent */
$exp = $mk('PAYREQ-T44-EXP', 'approved', 'BATCH-00000000000000AA', '0123456780');
[$e1, $em] = compensation_payout_decide($db, $exp, 'op-b', 'reject', 'mistake');
co('a payout in a payout file is not released without the bank having returned it', !$e1 && str_contains($em, 'may already be paid'), $em);
[$e2] = compensation_payout_decide($db, $exp, 'op-b', 'reject', 'Bank returned the transfer: account dormant');
co('it is released when the note says the bank returned it', $e2);
/* the bank account is checked again when paying */
$acct = $mk('PAYREQ-T44-ACC', 'approved', '', '0123456780');
$db->query("UPDATE m_payout_profiles SET status='revoked' WHERE person_ref='{$person}'");
[$a1, $am] = compensation_payout_decide($db, $acct, 'op-b', 'paid', '', 'BANKREF-3');
co('a payout to an account withdrawn after the request is refused', !$a1 && str_contains($am, 'changed or withdrawn'), $am);
$db->query("UPDATE m_payout_profiles SET status='verified',account_number='9999999999' WHERE person_ref='{$person}'");
[$a2, $am2] = compensation_payout_decide($db, $acct, 'op-b', 'paid', '', 'BANKREF-3');
co('so is a payout to an account the partner has since replaced', !$a2 && str_contains($am2, 'changed or withdrawn'), $am2);
$db->query("UPDATE m_payout_profiles SET account_number='0123-456-780' WHERE person_ref='{$person}'");
[$a3] = compensation_payout_decide($db, $acct, 'op-b', 'paid', '', 'BANKREF-3');
co('the still-verified account is paid (spaces and dashes ignored)', $a3);
$adminSrc = (string)file_get_contents(__DIR__.'/../m/admin/compensation.php');
co('a payout file downloaded again still lists the rows already paid, with their bank reference', str_contains($adminSrc, "request.status IN ('approved','paid')") && str_contains($adminSrc, "'Status','Bank reference'"));
$db->query("DELETE FROM m_payout_profiles WHERE person_ref='{$person}'");
$db->query("DELETE FROM m_people WHERE person_ref='{$person}'");
$db->query("DELETE FROM m_compensation_payout_requests WHERE participant_id='{$who}'");
$db->query("DELETE FROM m_compensation_ledger WHERE participant_id='{$who}'");
$db->query("DELETE FROM m_compensation_balances WHERE participant_id='{$who}'");

/* ---- the 40% limit in whole cents, and the first week ---- */
require_once __DIR__.'/../m/inc/compensation_v2.php';
$three = ['a' => ['raw' => 0.02, 'factor' => 1 / 3], 'b' => ['raw' => 0.02, 'factor' => 1 / 3], 'c' => ['raw' => 0.02, 'factor' => 1 / 3]];
$cents = comp2_award_cents($three, 0.02);
co('three trimmed awards of 0.0067 under a 0.02 limit pay 0.02 in total, not 0.03', abs(array_sum($cents) - 0.02) < 0.0001 && $cents === ['a' => 0.01, 'b' => 0.01, 'c' => 0.0], json_encode($cents));
$under = ['x' => ['raw' => 10.004, 'factor' => 1.0], 'y' => ['raw' => 5.006, 'factor' => 1.0]];
co('a week under the limit keeps ordinary rounding', comp2_award_cents($under, 100.0) === ['x' => 10.0, 'y' => 5.01]);
co('the same inputs always give the same cents', comp2_award_cents($three, 0.02) === $cents);
$now = strtotime('2026-11-04 12:00:00 UTC');
[$fs] = comp2_first_week('2026-10-14 10:00:00', $now);
[$ls] = comp_last_completed_week($now);
co('the first week calculated is the week of the first sale, not only the last completed week', $fs === comp_week_bounds_containing(strtotime('2026-10-14 10:00:00'))[0] && $fs !== $ls, $fs.' vs '.$ls);
co('with no sales yet it is the last completed week', comp2_first_week('', $now)[0] === $ls);
co('a first sale in a week that has not ended waits for the last completed week', comp2_first_week('2026-11-03 10:00:00', $now)[0] === $ls);

echo $failures === 0 ? "\nCOMMISSION OPERATIONS PASS\n" : "\n{$failures} COMMISSION OPERATIONS FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
