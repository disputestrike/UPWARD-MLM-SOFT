<?php
declare(strict_types=1);

/*
 * Activity: 50 PV every 28 days, from the partner's own orders plus their customers' orders.
 *
 * Each Brand Partner has consecutive cycles of `cycle_days` (28) starting at their anchor:
 * their first qualifying order (own or a customer's, with PV, on or after the plan cutover).
 * Before any such order the anchor is the enrollment day, or the cutover for anyone enrolled
 * before it. A partner
 * is active during a cycle when they reached `activity_pv` (50) in that cycle or in the one
 * before it, so a Smartship every 28 days never leaves a gap. The binary rate follows the PV
 * of the qualifying cycle: 5% from 50 PV, 10% from 100 PV (plan tiers).
 */

require_once __DIR__.'/compensation_rules.php';

/* Partner IDs that are distributors, with their enrollment marker. Cached per request. */
function activity_distributors(mysqli $db, bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) return $cache;
    $cache = [];
    $q = $db->query("SELECT p.legacy_distributor_id id,p.status,p.commission_eligible,p.created_at,
        s.source_row_id,s.effective_at
        FROM m_people p LEFT JOIN m_sponsor_relationships s ON s.member_id=p.legacy_distributor_id
        WHERE p.account_kind='distributor' AND p.legacy_distributor_id IS NOT NULL AND p.legacy_distributor_id<>''");
    if ($q) while ($row = $q->fetch_assoc()) { $row['first_order_at'] = ''; $cache[(string)$row['id']] = $row; }
    /* First qualifying order per partner: owner = the buyer when a partner, else the customer's partner. */
    $cutover = comp_cutover_date();
    $from = $cutover !== '' ? $cutover : '1970-01-02 00:00:00';
    $st = $db->prepare("SELECT IF(p.legacy_distributor_id IS NULL,e.sponsor_id,e.purchaser_id) owner,MIN(e.occurred_at) first_at
        FROM m_compensation_events e LEFT JOIN m_people p ON p.legacy_distributor_id=e.purchaser_id AND p.account_kind='distributor'
        WHERE e.event_type='product_sale' AND e.commissionable_bv>0 AND e.occurred_at>=? GROUP BY owner");
    if ($st) {
        $st->bind_param('s', $from);
        if ($st->execute()) { $res = $st->get_result(); while ($r = $res->fetch_assoc()) if (isset($cache[(string)$r['owner']])) $cache[(string)$r['owner']]['first_order_at'] = (string)$r['first_at']; }
    }
    return $cache;
}

/* True when the person joined through the new system after the cutover (not a moved-over partner). */
function activity_is_new_enrollment(array $person, string $cutover): bool
{
    $source = (string)($person['source_row_id'] ?? '');
    if (strncmp($source, 'modern:', 7) !== 0) return false;
    $joined = (string)($person['effective_at'] ?? $person['created_at'] ?? '');
    return $cutover === '' || ($joined !== '' && strtotime($joined) >= strtotime($cutover));
}

function activity_anchor(array $person, string $cutover): string
{
    if ((string)($person['first_order_at'] ?? '') !== '') return date('Y-m-d H:i:s', strtotime((string)$person['first_order_at']));
    $joined = (string)($person['effective_at'] ?: ($person['created_at'] ?? ''));
    if ($cutover !== '' && ($joined === '' || !activity_is_new_enrollment($person, $cutover))) return $cutover;
    return $joined !== '' ? date('Y-m-d H:i:s', strtotime($joined)) : ($cutover ?: '2026-01-01 00:00:00');
}

/* [cycleStart, cycleEnd) containing $ts for a given anchor. */
function activity_cycle_bounds(string $anchor, int $ts, int $cycleDays): array
{
    $anchorTs = strtotime($anchor);
    $len = max(1, $cycleDays) * 86400;
    $k = (int)floor(($ts - $anchorTs) / $len);
    $start = $anchorTs + $k * $len;
    return [$start, $start + $len];
}

/*
 * Net PV a partner owns (own + customers') per order, as of $asOf, for orders placed in
 * [$from, $to). The owner of a retail customer's order is the order's Brand Partner.
 * Returns rows: order_ref, event_ref, owner, purchaser, is_customer, occurred_at, net_bv, pack_bv.
 */
function activity_owned_sales(mysqli $db, string $from, string $to, string $asOf, ?string $onlyOwner = null): array
{
    $distributors = activity_distributors($db);
    $stmt = $db->prepare(<<<'SQL'
SELECT sale.event_ref,sale.order_ref,sale.purchaser_id,sale.sponsor_id,sale.occurred_at,sale.commissionable_bv orig_bv,
       COALESCE(SUM(adj.commissionable_bv),0) net_bv,COALESCE(SUM(adj.commissionable_sales),0) net_sales
FROM m_compensation_events sale
JOIN m_compensation_events adj ON adj.order_ref=sale.order_ref AND adj.occurred_at < ?
WHERE sale.event_type='product_sale' AND sale.occurred_at>=? AND sale.occurred_at<?
GROUP BY sale.event_ref,sale.order_ref,sale.purchaser_id,sale.sponsor_id,sale.occurred_at,sale.commissionable_bv
ORDER BY sale.occurred_at,sale.event_ref
SQL);
    if (!$stmt) throw new RuntimeException('activity_sales_prepare_failed');
    $stmt->bind_param('sss', $asOf, $from, $to);
    if (!$stmt->execute()) throw new RuntimeException('activity_sales_lookup_failed');
    $result = $stmt->get_result();
    $rows = [];
    $orderRefs = [];
    while ($row = $result->fetch_assoc()) {
        $purchaser = (string)$row['purchaser_id'];
        $isPartner = isset($distributors[$purchaser]);
        $owner = $isPartner ? $purchaser : (string)$row['sponsor_id'];
        if ($owner === '' || !isset($distributors[$owner])) continue;
        if ($onlyOwner !== null && $owner !== $onlyOwner) continue;
        $row['owner'] = $owner;
        $row['is_customer'] = !$isPartner;
        $row['net_bv'] = max(0.0, (float)$row['net_bv']);
        $row['net_sales'] = max(0.0, (float)$row['net_sales']);
        $row['pack_bv'] = 0.0;
        $rows[(string)$row['order_ref']] = $row;
        $orderRefs[] = (string)$row['order_ref'];
    }
    if ($rows) {
        /* Pack PV on the order, scaled by how much of the order is still kept after refunds. */
        $hasPack = (bool)$db->query("SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='m_order_items' AND column_name='is_pack'")->fetch_row();
        if ($hasPack) {
            foreach (array_chunk($orderRefs, 500) as $chunk) {
                $in = implode(',', array_fill(0, count($chunk), '?'));
                $packs = $db->prepare("SELECT o.ref,COALESCE(SUM(CASE WHEN i.is_pack=1 THEN i.line_bv ELSE 0 END),0) pack_bv,COALESCE(SUM(i.line_bv),0) all_bv
                    FROM m_orders o JOIN m_order_items i ON i.order_id=o.id WHERE o.ref IN ($in) GROUP BY o.ref");
                $packs->bind_param(str_repeat('s', count($chunk)), ...$chunk);
                $packs->execute();
                $pr = $packs->get_result();
                while ($p = $pr->fetch_assoc()) {
                    $ref = (string)$p['ref'];
                    if (!isset($rows[$ref]) || (float)$p['pack_bv'] <= 0) continue;
                    $orig = max(0.0001, (float)$rows[$ref]['orig_bv']);
                    $kept = min(1.0, $rows[$ref]['net_bv'] / $orig);
                    $rows[$ref]['pack_bv'] = round(min((float)$p['pack_bv'], (float)$p['all_bv']) * $kept, 4);
                }
            }
        }
    }
    return array_values($rows);
}

/* Activity for one partner at a moment (default now). See activity_status_from_sales(). */
function activity_status(mysqli $db, string $memberId, ?string $asOf = null): array
{
    $rules = comp_rules_current($db);
    $asOfTs = $asOf === null ? time() : (int)strtotime($asOf);
    $asOfSql = date('Y-m-d H:i:s', $asOfTs);
    $people = activity_distributors($db);
    if (!isset($people[$memberId])) {
        return ['active'=>false,'cycle_start'=>'','cycle_end'=>'','active_until'=>'','days_left'=>0,'pv'=>0.0,'previous_pv'=>0.0,
            'pv_required'=>(float)$rules['activity_pv'],'binary_rate'=>0.0,'binary_qualified'=>false,'left_active_direct'=>false,'right_active_direct'=>false];
    }
    $cycleDays = (int)$rules['cycle_days'];
    $from = date('Y-m-d H:i:s', $asOfTs - 2 * $cycleDays * 86400 - 86400);
    $sales = activity_owned_sales($db, $from, date('Y-m-d H:i:s', $asOfTs + 1), date('Y-m-d H:i:s', $asOfTs + 1), $memberId);
    $status = activity_status_from_sales($rules, $people[$memberId], $sales, $asOfTs);
    [$left, $right] = activity_active_directs_by_leg($db, $memberId, $rules, $asOfTs);
    $status['left_active_direct'] = $left;
    $status['right_active_direct'] = $right;
    $status['binary_qualified'] = $status['active'] && $left && $right && $status['binary_rate'] > 0;
    return $status;
}

/* Pure calculation from a partner's owned sales; used by activity_status() and the weekly close. */
function activity_status_from_sales(array $rules, array $person, array $sales, int $asOfTs): array
{
    $cycleDays = (int)$rules['cycle_days'];
    $required = (float)$rules['activity_pv'];
    $anchor = activity_anchor($person, comp_cutover_date());
    [$curStart, $curEnd] = activity_cycle_bounds($anchor, $asOfTs, $cycleDays);
    $prevStart = $curStart - $cycleDays * 86400;
    $cur = 0.0; $prev = 0.0;
    foreach ($sales as $sale) {
        $ts = strtotime((string)$sale['occurred_at']);
        if ($ts > $asOfTs) continue;
        if ($ts >= $curStart && $ts < $curEnd) $cur += (float)$sale['net_bv'];
        elseif ($ts >= $prevStart && $ts < $curStart) $prev += (float)$sale['net_bv'];
    }
    $cur = round($cur, 4); $prev = round($prev, 4);
    $activeUntil = 0;
    if ($required <= 0 || $cur + 0.0000001 >= $required) $activeUntil = $curEnd + $cycleDays * 86400;
    elseif ($prev + 0.0000001 >= $required) $activeUntil = $curEnd;
    $qualifyingPv = max($cur, $prev);
    return [
        'active' => $activeUntil > $asOfTs,
        'cycle_start' => date('Y-m-d', $curStart),
        'cycle_end' => date('Y-m-d', $curEnd),
        'active_until' => $activeUntil > 0 ? date('Y-m-d', $activeUntil) : '',
        'days_left' => $activeUntil > $asOfTs ? (int)ceil(($activeUntil - $asOfTs) / 86400) : 0,
        'pv' => $cur,
        'previous_pv' => $prev,
        'pv_required' => $required,
        'binary_rate' => $activeUntil > $asOfTs ? comp_binary_rate($rules, $qualifyingPv) : 0.0,
        'binary_qualified' => false,
    ];
}

/* Whether the partner has a personally enrolled, active Brand Partner on the left and on the right. */
function activity_active_directs_by_leg(mysqli $db, string $memberId, array $rules, int $asOfTs): array
{
    $stmt = $db->prepare("SELECT s.member_id,b.leg FROM m_sponsor_relationships s
        JOIN m_binary_closure b ON b.member_id=s.member_id AND b.ancestor_id=s.sponsor_id
        WHERE s.sponsor_id=? AND s.relationship_status='active'");
    if (!$stmt) return [false, false];
    $stmt->bind_param('s', $memberId);
    $stmt->execute();
    $result = $stmt->get_result();
    $people = activity_distributors($db);
    $legs = ['L' => false, 'R' => false];
    $cycleDays = (int)$rules['cycle_days'];
    while ($row = $result->fetch_assoc()) {
        $direct = (string)$row['member_id'];
        $leg = (string)$row['leg'];
        if (!isset($legs[$leg]) || $legs[$leg] || !isset($people[$direct]) || (string)$people[$direct]['status'] !== 'active') continue;
        $from = date('Y-m-d H:i:s', $asOfTs - 2 * $cycleDays * 86400 - 86400);
        $sales = activity_owned_sales($db, $from, date('Y-m-d H:i:s', $asOfTs + 1), date('Y-m-d H:i:s', $asOfTs + 1), $direct);
        if (activity_status_from_sales($rules, $people[$direct], $sales, $asOfTs)['active']) $legs[$leg] = true;
    }
    return [$legs['L'], $legs['R']];
}
