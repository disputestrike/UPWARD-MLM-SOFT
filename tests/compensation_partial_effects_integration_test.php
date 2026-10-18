<?php
declare(strict_types=1);

/*
 * Partial effects of the weekly close (audit 2026-10-18, gap 3): paying part of a deferred rank award, or recovering part
 * of a clawback, must leave the rest open. MySQL applies a single-table SET list left to right, so a status written after
 * the amount it depends on sees the NEW amount: a half-paid deferral was marked paid (the partner never got the rest) and a
 * half-recovered clawback was marked recovered (the company never recovered the rest).
 */

putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/compensation_close.php';
mysqli_report(MYSQLI_REPORT_OFF);
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function pe(string $name, bool $ok, string $detail = ''): void { global $failures; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $failures++; }
function pe_row(mysqli $db, string $sql): array { $r = $db->query($sql); return $r ? ($r->fetch_assoc() ?: []) : []; }

$who = 'T42PE'; $period = 'WEEK2-PARTIAL-TEST';
$db->query("DELETE FROM m_comp_deferrals WHERE participant_id='{$who}'");
$db->query("DELETE FROM m_comp_clawbacks WHERE participant_id='{$who}'");

$ok = $db->query("INSERT INTO m_comp_deferrals (deferral_ref,participant_id,source_ref,bonus_type,original_amount,remaining_amount,status,created_period_ref) VALUES ('DEF-{$who}','{$who}','AWARD-{$who}','rank_award',100,100,'open','{$period}')")
   && $db->query("INSERT INTO m_comp_clawbacks (clawback_ref,participant_id,source_type,source_award_ref,source_event_ref,amount,expires_at,created_period_ref) VALUES ('CLAW-{$who}','{$who}','refund','AWARD-{$who}','EVENT-{$who}',100,DATE_ADD(NOW(), INTERVAL 1 YEAR),'{$period}')");
pe('test rows created', (bool)$ok, $db->error);

try {
    comp_deferral_consume_tx($db, "DEF-{$who}", 50.0, $period);
    $d = pe_row($db, "SELECT remaining_amount,status FROM m_comp_deferrals WHERE deferral_ref='DEF-{$who}'");
    pe('paying 50 of a 100 deferral leaves 50 open', abs((float)($d['remaining_amount'] ?? -1) - 50) < 0.005 && ($d['status'] ?? '') === 'open', json_encode($d));
    comp_deferral_consume_tx($db, "DEF-{$who}", 50.0, $period);
    $d = pe_row($db, "SELECT remaining_amount,status FROM m_comp_deferrals WHERE deferral_ref='DEF-{$who}'");
    pe('paying the last 50 closes it as paid', abs((float)($d['remaining_amount'] ?? -1)) < 0.005 && ($d['status'] ?? '') === 'paid', json_encode($d));
} catch (Throwable $e) { pe('deferral payments ran: '.$e->getMessage(), false); }

try {
    comp_clawback_recover_tx($db, "CLAW-{$who}", 50.0);
    $c = pe_row($db, "SELECT recovered,status FROM m_comp_clawbacks WHERE clawback_ref='CLAW-{$who}'");
    pe('recovering 50 of a 100 clawback leaves it open with 50 recovered', abs((float)($c['recovered'] ?? -1) - 50) < 0.005 && ($c['status'] ?? '') === 'open', json_encode($c));
    comp_clawback_recover_tx($db, "CLAW-{$who}", 50.0);
    $c = pe_row($db, "SELECT recovered,status FROM m_comp_clawbacks WHERE clawback_ref='CLAW-{$who}'");
    pe('recovering the last 50 closes it as recovered', abs((float)($c['recovered'] ?? -1) - 100) < 0.005 && ($c['status'] ?? '') === 'recovered', json_encode($c));
} catch (Throwable $e) { pe('clawback recoveries ran: '.$e->getMessage(), false); }

$db->query("DELETE FROM m_comp_deferrals WHERE participant_id='{$who}'");
$db->query("DELETE FROM m_comp_clawbacks WHERE participant_id='{$who}'");

echo $failures === 0 ? "\nCOMPENSATION PARTIAL EFFECTS PASS\n" : "\n{$failures} COMPENSATION PARTIAL EFFECTS FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
