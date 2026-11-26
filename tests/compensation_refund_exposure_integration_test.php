<?php
declare(strict_types=1);

/*
 * Earnings behind a refunded sale cannot be withdrawn while the refund waits for the weekly close (audit 2026-10-18,
 * gap 7). Payout requests subtract open clawbacks AND refunds the close has not booked yet; approval and payment check
 * again, because a refund can land after the request.
 */

putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/compensation_operations.php';
mysqli_report(MYSQLI_REPORT_OFF);
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function rx(string $name, bool $ok, string $detail = ''): void { global $failures; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $failures++; }

$who = 'T43RX'; $period = 'WEEK2-EXPOSURE-TEST'; $sale = 'EV-SALE-'.$who; $refund = 'EV-REFUND-'.$who; $award = 'AW-'.$who;
$clean = static function () use ($db, $who, $period, $sale, $refund, $award): void {
    $db->query("DELETE FROM m_comp_clawbacks WHERE participant_id='{$who}'");
    $db->query("DELETE FROM m_compensation_awards WHERE award_ref='{$award}'");
    $db->query("DELETE FROM m_compensation_events WHERE event_ref IN ('{$sale}','{$refund}')");
    $db->query("DELETE FROM m_compensation_periods WHERE period_ref='{$period}'");
};
$clean();
$digest = str_repeat('a', 64);
$ok = $db->query("INSERT INTO m_compensation_periods (period_ref,plan_version,starts_at,ends_at,status) VALUES ('{$period}','test','2026-01-05 00:00:00','2026-01-12 00:00:00','posted')")
   && $db->query("INSERT INTO m_compensation_events (event_ref,event_type,occurred_at,source_digest,order_ref,commissionable_bv) VALUES ('{$sale}','product_sale','2026-01-06 10:00:00','{$digest}','UP-{$who}',50)")
   && $db->query("INSERT INTO m_compensation_events (event_ref,event_type,occurred_at,source_digest,order_ref,commissionable_bv,related_event_ref) VALUES ('{$refund}','refund_full',NOW(),'{$digest}','UP-{$who}',-50,'{$sale}')")
   && $db->query("INSERT INTO m_compensation_awards (award_ref,bonus_type,gross_amount,participant_id,period_ref,status,source_event_ref,reversed_amount) VALUES ('{$award}','binary',40,'{$who}','{$period}','available','{$sale}',0)");
rx('fixture: a posted award on a sale that was refunded after the close', (bool)$ok, $db->error);

rx('a full refund the close has not booked puts the whole available award at risk', abs(compensation_pending_refund_exposure($db, $who) - 40.0) < 0.005, (string)compensation_pending_refund_exposure($db, $who));
/* the same earnings cannot pay for an order at checkout either */
require_once __DIR__.'/../m/inc/payments.php';
$db->query("DELETE FROM m_compensation_balances WHERE participant_id='{$who}'");
$db->query("INSERT INTO m_compensation_balances (participant_id,available,currency) VALUES ('{$who}',40,'NGN')");
rx('earnings checkout cannot spend them while the refund waits for the close', earnings_available_points($db, $who) < 0.005, (string)earnings_available_points($db, $who));
$db->query("DELETE FROM m_compensation_balances WHERE participant_id='{$who}'");
$db->query("UPDATE m_compensation_events SET commissionable_bv=-25 WHERE event_ref='{$refund}'");
rx('a half refund puts half of it at risk', abs(compensation_pending_refund_exposure($db, $who) - 20.0) < 0.005, (string)compensation_pending_refund_exposure($db, $who));
$db->query("INSERT INTO m_comp_clawbacks (clawback_ref,participant_id,source_type,source_award_ref,source_event_ref,amount,expires_at,created_period_ref) VALUES ('CLAW-{$who}','{$who}','refund','{$award}','{$refund}',20,DATE_ADD(NOW(), INTERVAL 1 YEAR),'{$period}')");
rx('once the close books the clawback it is not counted twice', compensation_pending_refund_exposure($db, $who) < 0.005 && abs(compensation_open_clawbacks($db, $who) - 20.0) < 0.005);
rx('another partner is not affected', compensation_pending_refund_exposure($db, 'T43RX-OTHER') < 0.005);

$src = (string)file_get_contents(__DIR__.'/../m/inc/compensation_operations.php');
rx('payout requests, approvals and payments all subtract it', substr_count($src, 'compensation_pending_refund_exposure($db, $') >= 2
    && strpos($src, "A refund since this request leaves it not fully covered.") !== false);

$clean();
echo $failures === 0 ? "\nCOMPENSATION REFUND EXPOSURE PASS\n" : "\n{$failures} COMPENSATION REFUND EXPOSURE FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
