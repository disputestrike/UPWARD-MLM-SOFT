<?php
declare(strict_types=1);

/*
 * Upward 40 weekly close, end to end, on a small fixed network over five fixed weeks.
 * Every expected number is worked out by hand from the plan (docs/BUILD-SPEC.md §7):
 *
 *   A (moved-over partner)  sponsors B (left) and C (right);  B sponsors D (B's left).
 *   Customer X belongs to B. Cutover 2026-01-05; B, C, D joined 2026-02-02 (new enrollments).
 *   1 bottle = 25 PV. Commission rate NGN1,000 per point unless stated.
 */

putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/compensation_close.php';
require_once __DIR__.'/../m/inc/ranks.php';
mysqli_report(MYSQLI_REPORT_OFF);
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function c2(string $name, bool $ok, string $detail = ''): void { global $failures; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $failures++; }
function c2q(mysqli $db, string $sql) { $r = $db->query($sql); if (!$r) throw new RuntimeException($db->error.' :: '.$sql); $row = $r->fetch_row(); return $row[0] ?? null; }
function c2near($a, float $b): bool { return abs((float)$a - $b) < 0.005; }

$ids = ['T40A', 'T40B', 'T40C', 'T40D', 'T41P', 'T41Q', 'T41R', 'T41S', 'T41P2', 'T41P3'];
$weeks = [['2026-03-02 00:00:00','2026-03-09 00:00:00'], ['2026-03-09 00:00:00','2026-03-16 00:00:00'], ['2026-03-16 00:00:00','2026-03-23 00:00:00'],
          ['2026-03-23 00:00:00','2026-03-30 00:00:00'], ['2026-03-30 00:00:00','2026-04-06 00:00:00'],
          ['2026-04-06 00:00:00','2026-04-13 00:00:00'], ['2026-04-13 00:00:00','2026-04-20 00:00:00'], ['2026-04-20 00:00:00','2026-04-27 00:00:00']];

/* ---- clean any earlier run ---- */
$in = "'".implode("','", $ids)."'";
$periods = [];
$res = $db->query("SELECT period_ref FROM m_compensation_periods WHERE period_ref LIKE 'WEEK2-%' AND starts_at>='2026-03-02' AND starts_at<'2026-05-01'");
while ($r = $res->fetch_row()) $periods[] = "'".$db->real_escape_string($r[0])."'";
if ($periods) {
    $pin = implode(',', $periods);
    foreach (['m_compensation_awards','m_binary_carry','m_comp_week_members','m_comp_period_effects','m_compensation_ledger','m_compensation_periods'] as $t) $db->query("DELETE FROM {$t} WHERE period_ref IN ({$pin})");
}
foreach (['m_rank_status','m_comp_award_installments','m_comp_deferrals','m_comp_clawbacks','m_rank_overrides','m_rank_events','m_compensation_balances'] as $t) $db->query("DELETE FROM {$t} WHERE participant_id IN ({$in})");
$db->query("DELETE FROM m_compensation_ledger WHERE participant_id IN ({$in})");
$db->query("DELETE FROM m_compensation_events WHERE order_ref LIKE 'UP-C2%'");
$db->query("DELETE FROM m_fulfillment_actions WHERE order_ref LIKE 'UP-C2%'");
$db->query("DELETE FROM m_comp_delivery_fees WHERE order_ref LIKE 'UP-C2%'");
$db->query("DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.ref LIKE 'UP-C2%'");
$db->query("DELETE FROM m_orders WHERE ref LIKE 'UP-C2%'");
foreach (['m_binary_closure','m_sponsor_closure','m_binary_positions','m_sponsor_relationships'] as $t) $db->query("DELETE FROM {$t} WHERE member_id IN ({$in})");
$db->query("DELETE FROM m_people WHERE legacy_distributor_id IN ({$in})");
setting_save($db, 'comp.cutover_date', '2026-01-05 00:00:00', 'test:compensation-v2', 'fixture');
setting_save($db, 'comp.hold_days', 0, 'test:compensation-v2', 'fixture');

/* ---- network ---- */
$h = hash('sha256', 'c2-fixture');
foreach ($ids as $id) {
    $ref = 'PR-'.$id; $email = strtolower($id).'@example.test'; $eh = hash('sha256', $email);
    $st = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,phone,current_rank,commission_eligible,status,source_record_sha256) VALUES (?,'distributor',?,?,?,?,'',0,1,'active',?)");
    $st->bind_param('ssssss', $ref, $id, $email, $eh, $id, $h); $st->execute();
}
$rel = static function (string $m, string $s, string $src, string $at) use ($db, $h): void {
    $st = $db->prepare("INSERT INTO m_sponsor_relationships (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status,effective_at) VALUES (?,?,?,?,'active',?)");
    $st->bind_param('sssss', $m, $s, $src, $h, $at); $st->execute();
};
$rel('T40A', 'COMPANY', 'legacy-user:T40A', '2025-06-01 00:00:00');
$rel('T40B', 'T40A', 'modern:T40B', '2026-02-02 00:00:00');
$rel('T40C', 'T40A', 'modern:T40C', '2026-02-02 00:00:00');
$rel('T40D', 'T40B', 'modern:T40D', '2026-02-02 00:00:00');
$pos = static function (string $m, string $p, string $leg) use ($db, $h): void {
    $src = 'fixture:'.$m;
    $st = $db->prepare("INSERT INTO m_binary_positions (member_id,parent_id,leg,source_row_id,source_record_sha256,position_status,effective_at) VALUES (?,?,?,?,?,'active','2026-02-02')");
    $st->bind_param('sssss', $m, $p, $leg, $src, $h); $st->execute();
};
$pos('T40B', 'T40A', 'L'); $pos('T40C', 'T40A', 'R'); $pos('T40D', 'T40B', 'L');
$clo = static function (string $m, string $a, string $leg, int $d) use ($db, $h): void {
    $src = 'fixture:'.$m.':'.$a;
    $st = $db->prepare('INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES (?,?,?,?,?,?)');
    $st->bind_param('ssssis', $src, $m, $a, $leg, $d, $h); $st->execute();
};
$clo('T40B', 'T40A', 'L', 1); $clo('T40C', 'T40A', 'R', 1); $clo('T40D', 'T40B', 'L', 1); $clo('T40D', 'T40A', 'L', 2);

/* ---- sales ---- */
$n = 0;
$sale = static function (string $purchaser, string $sponsor, float $bv, bool $pack, float $sales, string $at, float $rate = 1000.0) use ($db, &$n): string {
    $n++;
    $ref = sprintf('UP-C2%06X', $n);
    $email = 'c2-'.$n.'@example.test';
    $st = $db->prepare("INSERT INTO m_orders (ref,email,subtotal,commissionable_subtotal,commissionable_bv,total,currency,status,payment_status,commission_rate,sales_rate,country_code) VALUES (?,?,?,?,?,?,'NGN','paid','captured',?,1500,'NG')");
    $st->bind_param('ssddddd', $ref, $email, $sales, $sales, $bv, $sales, $rate); $st->execute();
    $oid = (int)$db->insert_id;
    $isPack = $pack ? 1 : 0;
    $it = $db->prepare("INSERT INTO m_order_items (order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub,is_pack) VALUES (?,1,'Fixture',1,?,?,?,?,0,?)");
    $it->bind_param('iddddi', $oid, $sales, $bv, $bv, $sales, $isPack); $it->execute();
    $event = compensation_ref('SALE', $ref);
    compensation_insert_event_tx($db, $event, $ref, $purchaser, $sponsor, 'product_sale', $sales, $bv, 'NGN', '', hash('sha256', $event), $at);
    return $ref;
};
$refund = static function (string $orderRef, float $bv, float $sales, string $at) use ($db): void {
    $saleRef = compensation_ref('SALE', $orderRef);
    $row = $db->query("SELECT purchaser_id,sponsor_id FROM m_compensation_events WHERE event_ref='".$db->real_escape_string($saleRef)."'")->fetch_assoc();
    $event = compensation_ref('REFUND', $orderRef, 'c2');
    compensation_insert_event_tx($db, $event, $orderRef, (string)$row['purchaser_id'], (string)$row['sponsor_id'], 'refund_full', -$sales, -$bv, 'NGN', $saleRef, hash('sha256', $event), $at);
};

/* Week 1 */
$sale('T40B', 'T40A', 50, true, 71250, '2026-03-03 10:00:00');
$sale('T40C', 'T40A', 50, true, 71250, '2026-03-03 11:00:00');
$sale('T40D', 'T40B', 100, true, 142500, '2026-03-04 10:00:00');
$sale('T40A', 'COMPANY', 100, false, 150000, '2026-03-04 12:00:00');
$xOrder = $sale('EMAIL-T40X', 'T40B', 25, false, 45000, '2026-03-05 09:00:00');

$awardsOf = static function (string $periodRef) use ($db): array {
    $out = [];
    $r = $db->query("SELECT participant_id,bonus_type,SUM(gross_amount) g,SUM(reversed_amount) rv FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."' GROUP BY participant_id,bonus_type");
    while ($x = $r->fetch_assoc()) $out[$x['participant_id'].':'.$x['bonus_type']] = [round((float)$x['g'], 2), round((float)$x['rv'], 2)];
    ksort($out);
    return $out;
};
$close = static function (int $w, string $calc = 'system:test') use ($db, $weeks): array { return compensation_close_calculate($db, $weeks[$w][0], $weeks[$w][1], $calc); };
$approvePost = static function (string $ref) use ($db): bool { return compensation_close_approve($db, $ref, 'OP-APPROVER') && compensation_close_post($db, $ref, 'OP-POSTER'); };

try {
    /* ---------- week 1 ---------- */
    $w1 = $close(0);
    $a1 = $awardsOf($w1['period_ref']);
    c2('week 1: customer commission 20% of the customer order to its Brand Partner', ($a1['T40B:customer'][0] ?? 0) == 5.00);
    c2('week 1: Fast Start 20% of B and C packs to A, of D pack to B', ($a1['T40A:fast_start'][0] ?? 0) == 20.00 && ($a1['T40B:fast_start'][0] ?? 0) == 20.00);
    c2('week 1: Mentorship 20% of D Fast Start to A', ($a1['T40A:mentorship'][0] ?? 0) == 4.00);
    c2('week 1: no binary while a team is under the 100-point minimum', !isset($a1['T40A:binary']) && !isset($a1['T40B:binary']));
    c2('week 1: no unilevel at rank 0', !isset($a1['T40A:unilevel']));
    c2('week 1: total 49 points', c2near($w1['gross_awards'], 49.00), (string)$w1['gross_awards']);
    $p1 = $db->query("SELECT sales_points,volume_points,cap_points FROM m_compensation_periods WHERE period_ref='{$w1['period_ref']}'")->fetch_assoc();
    c2('week 1: 40% rule limit = 40% of sales in points (480 -> 192)', c2near($p1['sales_points'], 480) && c2near($p1['cap_points'], 192) && c2near($p1['volume_points'], 325));
    c2('replaying an unchanged week returns the stored result', !empty($close(0)['replay']));
    c2('the calculator cannot approve its own week', !compensation_close_approve($db, $w1['period_ref'], 'system:test'));
    $blocked = false; try { $close(1); } catch (Throwable $e) { $blocked = str_contains($e->getMessage(), 'previous week'); }
    c2('a week cannot be calculated before the previous one is posted', $blocked);
    c2('a different admin approves and another posts week 1', $approvePost($w1['period_ref']));
    $rs = $db->query("SELECT paid_as_rank,title_rank,trail_json FROM m_rank_status WHERE participant_id='T40A'")->fetch_assoc();
    c2('week 1 posting sets A paid-as Qualified Brand Partner (rank 1), title still 0', (int)$rs['paid_as_rank'] === 1 && (int)$rs['title_rank'] === 0 && $rs['trail_json'] === '[1]');
    c2('m_people.current_rank follows the paid-as rank', (int)c2q($db, "SELECT current_rank FROM m_people WHERE legacy_distributor_id='T40A'") === 1);
    $carryA = $db->query("SELECT closing_left_bv,closing_right_bv FROM m_binary_carry WHERE participant_id='T40A' AND period_ref='{$w1['period_ref']}'")->fetch_assoc();
    c2('week 1 carry for A: left 175, right 50', c2near($carryA['closing_left_bv'], 175) && c2near($carryA['closing_right_bv'], 50));

    /* ---------- week 2: binary capped at the rank max, unilevel unlocked, a refund on week 1 ---------- */
    $sale('T40D', 'T40B', 50, false, 67500, '2026-03-10 10:00:00');
    $sale('T40C', 'T40A', 50, false, 71250, '2026-03-11 10:00:00');
    $refund($xOrder, 25, 45000, '2026-03-12 10:00:00');
    $w2 = $close(1);
    $discard = compensation_v2_discard($db, $w2['period_ref'], 'OP-AUDIT', 'fixture discard and recalculate');
    $w2 = $close(1);
    c2('a calculated week can be discarded and recalculated', $discard[0] && !$w2['replay']);
    $a2 = $awardsOf($w2['period_ref']);
    c2('week 2: A binary 10% of 100 matched = 10, capped at the rank-1 weekly max 4.50', ($a2['T40A:binary'][0] ?? 0) == 4.50);
    c2('week 2: A unilevel 10% of C (generation 1) and of D (generation 2) = 10', ($a2['T40A:unilevel'][0] ?? 0) == 10.00);
    c2('week 2: total 14.50', c2near($w2['gross_awards'], 14.50), (string)$w2['gross_awards']);
    $claw = $db->query("SELECT payload_json FROM m_comp_period_effects WHERE period_ref='{$w2['period_ref']}' AND effect_type='clawback_create'")->fetch_row();
    $clawP = $claw ? json_decode($claw[0], true) : [];
    c2('week 2: the refunded customer order creates a 5.00 clawback on B', ($clawP['participant_id'] ?? '') === 'T40B' && (float)($clawP['amount'] ?? 0) == 5.00);
    c2('week 2 posts', $approvePost($w2['period_ref']));
    $carryA = $db->query("SELECT closing_left_bv,closing_right_bv,closing_buckets_json FROM m_binary_carry WHERE participant_id='T40A' AND period_ref='{$w2['period_ref']}'")->fetch_assoc();
    c2('week 2 carry: matched volume used up on both legs, the rest carried (left 100, right 0)', c2near($carryA['closing_left_bv'], 100) && c2near($carryA['closing_right_bv'], 0));
    c2('clawback is open after posting', (string)c2q($db, "SELECT status FROM m_comp_clawbacks WHERE participant_id='T40B'") === 'open');

    /* ---------- week 3: the clawback is recovered from B's new pay ---------- */
    $sale('T40B', 'T40A', 50, false, 71250, '2026-03-18 10:00:00');
    $sale('EMAIL-T40X2', 'T40B', 25, false, 45000, '2026-03-18 11:00:00');
    $w3 = $close(2);
    $extra = $sale('T40C', 'T40A', 25, false, 37500, '2026-03-19 10:00:00');
    $changed = false; try { $close(2); } catch (Throwable $e) { $changed = $e->getMessage() === 'close_period_source_changed'; }
    c2('a stored week refuses changed inputs instead of silently differing', $changed);
    $db->query("DELETE FROM m_compensation_events WHERE order_ref='{$extra}'");
    $db->query("DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.ref='{$extra}'");
    $db->query("DELETE FROM m_orders WHERE ref='{$extra}'");
    c2('with the inputs restored the stored week replays', !empty($close(2)['replay']));
    $a3 = $awardsOf($w3['period_ref']);
    c2('week 3: B earns 5.00 customer commission and all 5.00 goes to the clawback', ($a3['T40B:customer'] ?? [0, 0]) === [5.00, 5.00]);
    c2('week 3: A unilevel 10% of B (50) and of B\'s customer (25) = 7.50', ($a3['T40A:unilevel'][0] ?? 0) == 7.50);
    c2('week 3 posts', $approvePost($w3['period_ref']));
    c2('the clawback is recovered', (string)c2q($db, "SELECT status FROM m_comp_clawbacks WHERE participant_id='T40B'") === 'recovered');

    /* ---------- week 4: the 40% rule cuts, the rank award waits ---------- */
    $insRef = compensation_ref('INST', 'T40A', '1', 'fixture');
    $db->query("INSERT INTO m_comp_award_installments (installment_ref,participant_id,award_rank,installment_no,installments_total,amount,due_at,status,created_period_ref) VALUES ('{$insRef}','T40A',1,1,1,30.00,'2026-03-25 00:00:00','scheduled','fixture')");
    $sale('T40C', 'T40A', 25, false, 37500, '2026-03-24 10:00:00', 25000.0);   /* 1.5 points of sales: limit 0.60 */
    $w4 = $close(3);
    $a4 = $awardsOf($w4['period_ref']);
    $p4 = $db->query("SELECT cap_points,trimmed_points,deferred_points FROM m_compensation_periods WHERE period_ref='{$w4['period_ref']}'")->fetch_assoc();
    c2('week 4: commissions over the limit are cut to the 40% limit (2.50 -> 0.60)', ($a4['T40A:unilevel'][0] ?? 0) == 0.60 && c2near($p4['cap_points'], 0.60) && c2near($p4['trimmed_points'], 1.90));
    c2('week 4: no room left, so the 30-point rank award is deferred, not cancelled', !isset($a4['T40A:rank_award']) && c2near($p4['deferred_points'], 30.00));
    c2('week 4 posts', $approvePost($w4['period_ref']));
    c2('the deferral is open', c2near(c2q($db, "SELECT remaining_amount FROM m_comp_deferrals WHERE participant_id='T40A' AND status='open'"), 30.00));

    /* ---------- week 5: the deferral is paid; A reaches Star ---------- */
    $sale('T40A', 'COMPANY', 100, false, 150000, '2026-03-31 10:00:00');
    $w5 = $close(4);
    $a5 = $awardsOf($w5['period_ref']);
    c2('week 5: the deferred rank award is paid from this week\'s room', ($a5['T40A:rank_award'][0] ?? 0) == 30.00);
    c2('week 5 posts', $approvePost($w5['period_ref']));
    c2('the deferral is paid off', (string)c2q($db, "SELECT status FROM m_comp_deferrals WHERE participant_id='T40A'") === 'paid');
    $rs = rank_status($db, 'T40A');
    c2('A qualifies as Star this week (paid-as 2), title waits for 12 weeks', $rs['paid_as_rank'] === 2 && $rs['paid_as_name'] === 'Star' && $rs['title_rank'] === 0 && ($rs['next']['rank'] ?? 0) === 3);
    c2('rank ladder lists the plan ranks', count(rank_ladder()) === 9 && rank_ladder()[8]['name'] === 'Upward Crown Ambassador');

    /* ---------- balances ---------- */
    compensation_mature_awards($db, 'test:maturity');
    $bal = static fn(string $id) => round((float)c2q($db, "SELECT available FROM m_compensation_balances WHERE participant_id='{$id}'"), 2);
    c2('A available balance = 24 + 14.50 + 7.50 + 0.60 + 30 = 76.60', $bal('T40A') == 76.60, (string)$bal('T40A'));
    c2('B available balance = 25 (week 3 pay went to the clawback)', $bal('T40B') == 25.00, (string)$bal('T40B'));

    /* ---------- activity ---------- */
    $act = activity_status($db, 'T40B', '2026-03-20 12:00:00');
    c2('activity: cycles start at the first order (3 March); 125 PV this cycle (own 100 + customer 25), active until the end of the next cycle', $act['active'] && c2near($act['pv'], 125) && $act['cycle_start'] === '2026-03-03' && $act['active_until'] === '2026-04-28' && c2near($act['binary_rate'], 0.10));
    $none = activity_status($db, 'T40D', '2026-05-30 12:00:00');
    c2('activity: no orders for two cycles means inactive', !$none['active'] && $none['days_left'] === 0);

    /* ---------- rank override: two people ---------- */
    [$okReq, $ovrRef] = rank_override_request($db, 'T40C', 3, 'Fixture recognition override for testing', 'OP-RANK-1');
    $ovrId = (int)c2q($db, "SELECT id FROM m_rank_overrides WHERE override_ref='".$db->real_escape_string((string)$ovrRef)."'");
    c2('the requester cannot approve their own rank override', $okReq && !rank_override_decide($db, $ovrId, 'OP-RANK-1', 'approve')[0]);
    c2('a different admin approves; the rank becomes a floor', rank_override_decide($db, $ovrId, 'OP-RANK-2', 'approve')[0] && rank_status($db, 'T40C')['paid_as_rank'] === 3);
    c2('rank override needs a real reason', !rank_override_request($db, 'T40C', 2, 'short', 'OP-RANK-1')[0]);

    /* ================= second network: Lifestyle, Leadership Match, pool, trim order, promotion, delivery fee =================
       P (Diamond by override) sponsors Q (Director, left) and R (Star, right); Q sponsors S (Q's left).
       P2 and P3 are Diamonds on their own, so three people share the pool. All moved-over partners. */
    foreach (['T41P' => 'COMPANY', 'T41Q' => 'T41P', 'T41R' => 'T41P', 'T41S' => 'T41Q', 'T41P2' => 'COMPANY', 'T41P3' => 'COMPANY'] as $id => $sp) {
        $ref = 'PR-'.$id; $email = strtolower($id).'@example.test'; $eh = hash('sha256', $email);
        $st = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,phone,current_rank,commission_eligible,status,source_record_sha256) VALUES (?,'distributor',?,?,?,?,'',0,1,'active',?)");
        $st->bind_param('ssssss', $ref, $id, $email, $eh, $id, $h); $st->execute();
        $rel($id, $sp, 'legacy-user:'.$id, '2025-06-01 00:00:00');
    }
    $pos('T41Q', 'T41P', 'L'); $pos('T41R', 'T41P', 'R'); $pos('T41S', 'T41Q', 'L');
    $clo('T41Q', 'T41P', 'L', 1); $clo('T41R', 'T41P', 'R', 1); $clo('T41S', 'T41Q', 'L', 1); $clo('T41S', 'T41P', 'L', 2);
    foreach (['T41P' => 6, 'T41Q' => 4, 'T41R' => 2, 'T41P2' => 6, 'T41P3' => 6] as $id => $rank) {
        $db->query("INSERT INTO m_rank_status (participant_id,paid_as_rank,title_rank,trail_json,override_rank) VALUES ('{$id}',0,0,'[]',{$rank})");
    }

    /* week 6 */
    $sale('T41S', 'T41Q', 100, false, 150000, '2026-04-07 10:00:00');
    $sale('T41Q', 'T41P', 50, false, 75000, '2026-04-07 11:00:00');
    $sale('T41R', 'T41P', 200, false, 300000, '2026-04-07 12:00:00');
    $sale('T41P', 'COMPANY', 50, false, 75000, '2026-04-07 13:00:00');
    $sale('T41P2', 'COMPANY', 50, false, 75000, '2026-04-07 14:00:00');
    $sale('T41P3', 'COMPANY', 50, false, 75000, '2026-04-07 15:00:00');
    $w6 = $close(5);
    $a6 = $awardsOf($w6['period_ref']);
    c2('week 6: unilevel Q 10% of S; P 10% of Q and R (generation 1) and of S (generation 2)', ($a6['T41Q:unilevel'][0] ?? 0) == 10.00 && ($a6['T41P:unilevel'][0] ?? 0) == 35.00);
    c2('week 6: Leadership Match 10% of the Director-level sponsor chain unilevel to P', ($a6['T41P:leadership_match'][0] ?? 0) == 1.00);
    c2('week 6: Lifestyle is differential (Q 13.5% of S and own; P only the rate above whoever was paid below)', ($a6['T41Q:lifestyle'][0] ?? 0) == 20.25 && ($a6['T41P:lifestyle'][0] ?? 0) == 54.75);
    c2('week 6: Lifestyle capped at the rank weekly max (R 9.00 -> 6.75)', ($a6['T41R:lifestyle'][0] ?? 0) == 6.75);
    c2('week 6: P binary 5% of 150 matched (P has 50 PV this cycle)', ($a6['T41P:binary'][0] ?? 0) == 7.50);
    c2('week 6: Diamond pool 2% of 500 PV shared by three Diamonds', ($a6['T41P:diamond_pool'][0] ?? 0) == 3.33 && ($a6['T41P2:diamond_pool'][0] ?? 0) == 3.33 && ($a6['T41P3:diamond_pool'][0] ?? 0) == 3.33);
    c2('week 6 posts', $approvePost($w6['period_ref']));

    /* week 7: limit set so the pool is trimmed away first, then half of P's binary */
    $sale('T41S', 'T41Q', 100, false, 150000, '2026-04-14 10:00:00');
    $sale('T41R', 'T41P', 100, false, 38750, '2026-04-14 11:00:00');
    $w7 = $close(6);
    $a7 = $awardsOf($w7['period_ref']);
    $p7 = $db->query("SELECT cap_points,trimmed_points FROM m_compensation_periods WHERE period_ref='{$w7['period_ref']}'")->fetch_assoc();
    c2('week 7: the 40% rule trims the Diamond pool first', !isset($a7['T41P:diamond_pool']) && !isset($a7['T41P2:diamond_pool']));
    c2('week 7: then binary at Director and above (P 5.00 -> 2.50); everything else untouched', ($a7['T41P:binary'][0] ?? 0) == 2.50 && ($a7['T41Q:unilevel'][0] ?? 0) == 10.00 && ($a7['T41R:lifestyle'][0] ?? 0) == 4.50);
    c2('week 7: trimmed 6.50 to land exactly on the 75.50 limit', c2near($p7['trimmed_points'], 6.50) && c2near($p7['cap_points'], 75.50), json_encode($p7));
    c2('week 7 posts', $approvePost($w7['period_ref']));

    /* week 8: P has qualified as Star 11 weeks running; the 12th promotes and pays the first of 3 instalments.
       S's order is handed over by stockist Q: 2 bottles x 1 point. */
    $db->query("UPDATE m_rank_status SET trail_json='[2,2,2,2,2,2,2,2,2,2,2]',title_rank=0 WHERE participant_id='T41P'");
    $sale('T41P', 'COMPANY', 50, false, 75000, '2026-04-21 10:00:00');
    $handed = $sale('T41S', 'T41Q', 50, false, 75000, '2026-04-21 11:00:00');
    $db->query("UPDATE m_orders SET fulfillment_stockist_id='T41Q' WHERE ref='{$handed}'");
    $db->query("INSERT INTO m_fulfillment_actions (action_ref,order_ref,action_type,actor_id,created_at) VALUES ('FA-C2-1','{$handed}','deliver','T41Q','2026-04-22 09:00:00')");
    $w8 = $close(7);
    $a8 = $awardsOf($w8['period_ref']);
    c2('week 8: promotion to Star after 12 weeks pays the first third of the 36-point award', ($a8['T41P:rank_award'][0] ?? 0) == 12.00);
    c2('week 8: stockist delivery fee 1 point per bottle handed over', ($a8['T41Q:delivery_fee'][0] ?? 0) == 2.00);
    c2('week 8 posts', $approvePost($w8['period_ref']));
    $inst = $db->query("SELECT GROUP_CONCAT(CONCAT(installment_no,':',status,':',amount) ORDER BY installment_no) FROM m_comp_award_installments WHERE participant_id='T41P' AND award_rank=2")->fetch_row()[0];
    c2('three instalments of 12.00: the first paid, two scheduled', $inst === '1:paid:12.00,2:scheduled:12.00,3:scheduled:12.00', (string)$inst);
    c2('the promotion is recorded as a rank event', (int)c2q($db, "SELECT COUNT(*) FROM m_rank_events WHERE participant_id='T41P' AND achieved_rank=2") === 1);
    c2('the delivery fee is recorded once for the order', (int)c2q($db, "SELECT COUNT(*) FROM m_comp_delivery_fees WHERE order_ref='{$handed}'") === 1);
    $statement = compensation_member_statement($db, 'T41P', 12);
    c2('the partner statement lists weeks and streams, newest first', count($statement) === 3 && ($statement[0]['streams']['rank_award'] ?? 0) == 12.00);
} catch (Throwable $e) {
    c2('engine scenario ran: '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine(), false);
}

echo $failures === 0 ? "\nCOMPENSATION V2 INTEGRATION PASS\n" : "\n{$failures} COMPENSATION V2 FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
