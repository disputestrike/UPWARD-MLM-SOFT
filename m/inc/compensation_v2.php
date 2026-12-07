<?php
declare(strict_types=1);

/*
 * Weekly close for the Upward 40 plan.
 *
 * compensation_v2_calculate() reads the week's sales and the network, works out every pay
 * stream, applies the 40% rule, decides rank awards, ranks and clawbacks, and stores the
 * result as a CALCULATED period: awards, binary carry, one row per partner, and the list of
 * changes posting will make (m_comp_period_effects). It never changes live state, so a
 * calculated week can be discarded and recalculated without trace. Posting (after approval
 * by a different person) credits the awards and applies the effects.
 *
 * All money is in points: 1 point = $1 of commission value = the payout country's
 * commission rate in local money. Sales are converted to points with each order's frozen
 * commission rate, so the 40% rule compares like with like in every country.
 *
 * Streams, in the order computed: customer commission, Fast Start, Mentorship, Team Binary,
 * Unilevel, Leadership Match, Lifestyle Bonus (differential), Diamond pool, stockist delivery
 * fee. Then the 40% rule: trim the Diamond pool, then binary earned at the compress rank and
 * above; only if still over, scale every commission. Rank awards are paid from what is left
 * under the limit; the rest is deferred in order and never cancelled.
 */

require_once __DIR__.'/compensation_plan.php';
require_once __DIR__.'/compensation.php';
require_once __DIR__.'/compensation_rules.php';
require_once __DIR__.'/activity.php';

const COMP2_COMMISSION_STREAMS = ['customer','fast_start','mentorship','binary','unilevel','leadership_match','lifestyle','diamond_pool','delivery_fee'];

function comp2_period_ref(string $startsAt, string $endsAt, string $version): string
{
    return compensation_ref('WEEK2', $version, $startsAt, $endsAt);
}

function comp2_hold_days(): int
{
    $value = function_exists('setting') ? setting('comp.hold_days', null) : null;
    if ($value === null || $value === '') {
        $raw = getenv('COMPENSATION_HOLD_DAYS');
        $value = ($raw === false || $raw === '') ? 0 : $raw;
    }
    return max(0, min(120, (int)$value));
}

/* Network maps: sponsor of each partner, binary parent/leg, and personally enrolled partners by binary leg. */
function comp2_network(mysqli $db): array
{
    $sponsor = []; $parent = []; $directs = [];
    $q = $db->query("SELECT member_id,sponsor_id FROM m_sponsor_relationships WHERE relationship_status='active'");
    if ($q) while ($r = $q->fetch_assoc()) if ((string)$r['sponsor_id'] !== (string)$r['member_id']) $sponsor[(string)$r['member_id']] = (string)$r['sponsor_id'];
    $q = $db->query("SELECT member_id,parent_id,leg FROM m_binary_positions WHERE position_status='active'");
    if ($q) while ($r = $q->fetch_assoc()) $parent[(string)$r['member_id']] = [(string)$r['parent_id'], (string)$r['leg']];
    $q = $db->query("SELECT s.sponsor_id,s.member_id,b.leg FROM m_sponsor_relationships s
        JOIN m_binary_closure b ON b.member_id=s.member_id AND b.ancestor_id=s.sponsor_id
        WHERE s.relationship_status='active'");
    if ($q) while ($r = $q->fetch_assoc()) $directs[(string)$r['sponsor_id']][] = [(string)$r['member_id'], (string)$r['leg']];
    return ['sponsor' => $sponsor, 'parent' => $parent, 'directs' => $directs];
}

/* Walk up a chain map, guarding against loops and absurd depth. */
function comp2_up(array $map, string $id): string
{
    $next = $map[$id] ?? '';
    return is_array($next) ? (string)$next[0] : (string)$next;
}

function comp2_award(array &$awards, string $periodRef, string $participant, string $source, string $sourceParticipant, string $type, int $level, float $base, float $rate, float $amount, array $meta = []): void
{
    if ($participant === '' || $amount <= 0.0000001) return;
    $ref = compensation_ref('AWD2', $periodRef, $participant, $source, $type, (string)$level);
    if (isset($awards[$ref])) { $awards[$ref]['raw'] += $amount; return; }
    $awards[$ref] = ['award_ref'=>$ref,'participant_id'=>$participant,'source_event_ref'=>$source,'source_participant_id'=>$sourceParticipant,
        'bonus_type'=>$type,'bonus_level'=>$level,'base_amount'=>round($base, 4),'rate'=>round($rate, 6),'raw'=>$amount,'factor'=>1.0,'meta'=>$meta,'reversed'=>0.0];
}

/* Carry buckets: [[weekEndsAt, amount], ...] oldest first. A leg holds either positive carry
   or a deficit (negative buckets) left by a refund larger than its carry, never both. */
function comp2_bucket_take(array &$buckets, float $amount): void
{
    foreach ($buckets as $i => [$at, $value]) {
        if ($amount <= 0.0000001) break;
        if ($value <= 0) continue;
        $take = min($value, $amount);
        $buckets[$i][1] = round($value - $take, 4);
        $amount -= $take;
    }
    $buckets = array_values(array_filter($buckets, static fn($b) => abs($b[1]) > 0.0000001));
}

/* Add a week's leg volume: positive volume fills any deficit first (oldest first); negative
   volume uses up carry first and leaves the rest as a deficit, so refunded volume that was
   already matched is never matched again. */
function comp2_bucket_add(array &$buckets, string $at, float $amount): void
{
    $amount = round($amount, 4);
    if ($amount > 0) {
        foreach ($buckets as $i => [$when, $value]) {
            if ($amount <= 0.0000001) break;
            if ($value >= 0) continue;
            $fill = min(-$value, $amount);
            $buckets[$i][1] = round($value + $fill, 4);
            $amount -= $fill;
        }
        $buckets = array_values(array_filter($buckets, static fn($b) => abs($b[1]) > 0.0000001));
        if ($amount > 0.0000001) $buckets[] = [$at, round($amount, 4)];
    } elseif ($amount < 0) {
        $need = -$amount;
        $have = 0.0; foreach ($buckets as [$when, $value]) if ($value > 0) $have += $value;
        comp2_bucket_take($buckets, $need);
        if ($need - $have > 0.0000001) $buckets[] = [$at, -round($need - $have, 4)];
    }
}

function comp2_bucket_sum(array $buckets): float
{
    return round(array_sum(array_map(static fn($b) => (float)$b[1], $buckets)), 4);
}

/* Digest of everything a week changes besides awards: effects, carry and member rows.
   Floats are rounded so summation order cannot change it. */
function comp2_outcome_digest(array $effects, array $carryRows, array $weekRows): string
{
    $norm = static function ($v) use (&$norm) {
        if (is_float($v)) return round($v, 4);
        if (is_array($v)) { $o = []; foreach ($v as $k => $x) $o[$k] = $norm($x); return $o; }
        return $v;
    };
    $e = array_map(static fn($x) => json_encode($norm($x), JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION), $effects);
    sort($e, SORT_STRING);
    ksort($carryRows, SORT_STRING); ksort($weekRows, SORT_STRING);
    return hash('sha256', json_encode([$e, $norm($carryRows), $norm($weekRows)], JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION));
}

/*
 * Re-run a stored week against today's data before it is approved or posted. Refuses when
 * anything the week would pay or change differs from what was calculated (a backdated
 * order or refund, a placement change, a new adjustment). Plan versions cannot change for a
 * past week, so the re-run always lands on the same stored period and writes nothing.
 */
function compensation_v2_verify(mysqli $db, string $periodRef): array
{
    if (strncmp($periodRef, 'WEEK2-', 6) !== 0) return [true, 'Not an Upward 40 week.'];
    $st = $db->prepare('SELECT starts_at,ends_at,status FROM m_compensation_periods WHERE period_ref=? LIMIT 1');
    $st->bind_param('s', $periodRef); $st->execute();
    $period = $st->get_result()->fetch_assoc();
    if (!$period) return [false, 'Week not found.'];
    if (!in_array((string)$period['status'], ['calculated', 'approved'], true)) return [false, 'Only a calculated or approved week can be verified.'];
    try {
        $result = compensation_v2_calculate($db, (string)$period['starts_at'], (string)$period['ends_at'], 'system:verify');
    } catch (Throwable $error) {
        if ($error->getMessage() === 'close_period_source_changed') return [false, 'The data behind this week changed after it was calculated (a late order or refund, a placement change or an adjustment). Discard the week and calculate it again.'];
        return [false, 'The week could not be verified: '.$error->getMessage()];
    }
    if (($result['period_ref'] ?? '') !== $periodRef || empty($result['replay'])) return [false, 'The week no longer matches how it was calculated. Discard it and calculate again.'];
    return [true, 'Week verified against current data.'];
}

/* Weeks must be closed in order: the previous Upward 40 week must be posted first. */
function comp2_assert_sequence(mysqli $db, string $startsAt, string $periodRef): void
{
    $stmt = $db->prepare("SELECT period_ref,ends_at,status FROM m_compensation_periods WHERE period_ref LIKE 'WEEK2-%' AND period_ref<>? AND starts_at<? ORDER BY ends_at DESC LIMIT 1");
    $stmt->bind_param('ss', $periodRef, $startsAt);
    $stmt->execute();
    $last = $stmt->get_result()->fetch_assoc();
    if (!$last) return;
    if (!in_array((string)$last['status'], ['posted','closed'], true)) throw new RuntimeException('Post the previous week ('.substr((string)$last['ends_at'], 0, 10).') before calculating this one.');
    if (strtotime((string)$last['ends_at']) !== strtotime($startsAt)) throw new RuntimeException('Weeks must be closed in order with no gap; the last closed week ended '.$last['ends_at'].'.');
}

/*
 * Calculate one week [startsAt, endsAt). Idempotent: recalculating with unchanged inputs
 * returns the stored period; changed inputs on a stored period fail with source_changed
 * (discard the calculated period first).
 */
function compensation_v2_calculate(mysqli $db, string $startsAt, string $endsAt, string $operator): array
{
    $startTs = strtotime($startsAt); $endTs = strtotime($endsAt);
    if ($startTs === false || $endTs === false || $startTs >= $endTs) throw new InvalidArgumentException('Invalid compensation period.');
    $startsAt = date('Y-m-d H:i:s', $startTs); $endsAt = date('Y-m-d H:i:s', $endTs);
    $operator = substr(trim($operator), 0, 110);
    if ($operator === '') throw new InvalidArgumentException('Calculator identity is required.');
    $rules = comp_rules_for_period($db, $startsAt);
    $version = (string)$rules['version'];
    $periodRef = comp2_period_ref($startsAt, $endsAt, $version);
    comp2_assert_sequence($db, $startsAt, $periodRef);

    $T = $endTs - 1;
    $people = activity_distributors($db, true);
    /* Only partners who had joined by the end of the week take part in it. */
    $people = array_filter($people, static fn(array $p): bool => (string)($p['effective_at'] ?? '') === '' || strtotime((string)$p['effective_at']) < $endTs);
    ksort($people, SORT_STRING);
    $cutover = comp_cutover_date();
    $net = comp2_network($db);
    $sponsor = $net['sponsor'];
    $source = [];

    /* Rank in force: the paid-as rank at the start of the week (rank- and rate-based terms
       use the rank in force when the sale happened). */
    $rankStatus = [];
    $q = $db->query('SELECT * FROM m_rank_status');
    if ($q) while ($r = $q->fetch_assoc()) $rankStatus[(string)$r['participant_id']] = $r;
    $maxRank = count($rules['ranks']) - 1;
    $rankIn = static function (string $id) use ($rankStatus, $maxRank): int {
        if (!isset($rankStatus[$id])) return 0;
        $r = (int)$rankStatus[$id]['paid_as_rank'];
        if ($rankStatus[$id]['override_rank'] !== null) $r = max($r, (int)$rankStatus[$id]['override_rank']);
        return max(0, min($maxRank, $r));
    };

    /* Sales: this week (net as of week end), the activity horizon, the rank window, the customer window. */
    $cycle = (int)$rules['cycle_days'];
    $horizon = min($startTs, $T - 2 * $cycle * 86400 - 86400,
        $endTs - (int)$rules['rank_window_weeks'] * 7 * 86400,
        $endTs - (int)$rules['rank_customer_cycles'] * $cycle * 86400);
    $allSales = activity_owned_sales($db, date('Y-m-d H:i:s', $horizon), $endsAt, $endsAt);
    $orderRates = [];
    if ($allSales) {
        $refs = array_values(array_unique(array_map(static fn($s) => (string)$s['order_ref'], $allSales)));
        foreach (array_chunk($refs, 500) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $st = $db->prepare("SELECT ref,commission_rate FROM m_orders WHERE ref IN ($in)");
            $st->bind_param(str_repeat('s', count($chunk)), ...$chunk);
            $st->execute();
            $res = $st->get_result();
            while ($o = $res->fetch_assoc()) $orderRates[(string)$o['ref']] = max(0.0001, (float)$o['commission_rate']);
        }
    }
    $byOwner = []; $week = [];
    foreach ($allSales as $sale) {
        $byOwner[(string)$sale['owner']][] = $sale;
        $ts = strtotime((string)$sale['occurred_at']);
        if ($ts >= $startTs && $ts < $endTs) $week[] = $sale;
    }
    usort($week, static fn($a, $b) => [$a['occurred_at'], $a['event_ref']] <=> [$b['occurred_at'], $b['event_ref']]);

    /* Activity and eligibility at the end of the week. */
    $status = []; $eligible = [];
    foreach ($people as $id => $person) {
        $s = activity_status_from_sales($rules, $person, $byOwner[$id] ?? [], $T);
        $status[$id] = $s;
        $eligible[$id] = $s['active'] && (string)$person['status'] === 'active' && (int)$person['commission_eligible'] === 1;
    }
    $hasLeg = [];
    foreach ($net['directs'] as $sp => $list) foreach ($list as [$child, $leg]) if (!empty($eligible[$child])) $hasLeg[$sp][$leg] = true;

    /* This week's volume. */
    $vol = []; $pbv = []; $custV = []; $cv = 0.0; $salesPoints = 0.0;
    foreach ($week as $sale) {
        $o = (string)$sale['owner']; $v = (float)$sale['net_bv'];
        $vol[$o] = ($vol[$o] ?? 0) + $v; $cv += $v;
        if ($sale['is_customer']) $custV[$o] = ($custV[$o] ?? 0) + $v; else $pbv[$o] = ($pbv[$o] ?? 0) + $v;
        $salesPoints += (float)$sale['net_sales'] / ($orderRates[(string)$sale['order_ref']] ?? 1.0);
        $source[] = 'sale|'.$sale['event_ref'].'|'.$o.'|'.number_format($v, 4, '.', '').'|'.number_format((float)$sale['net_sales'], 2, '.', '').'|'.number_format((float)$sale['pack_bv'], 4, '.', '');
    }
    $cv = round($cv, 4); $salesPoints = round($salesPoints, 2);

    /* Refunds this week on sales from weeks already closed: negative leg volume and clawbacks. */
    $late = [];
    $st = $db->prepare("SELECT r.event_ref,r.order_ref,r.commissionable_bv rbv,s.event_ref sale_ref,s.commissionable_bv sbv,s.purchaser_id,s.sponsor_id
        FROM m_compensation_events r JOIN m_compensation_events s ON s.event_ref=r.related_event_ref AND s.event_type='product_sale'
        WHERE r.event_type IN ('refund_full','refund_partial') AND r.occurred_at>=? AND r.occurred_at<? AND s.occurred_at<? ORDER BY r.event_ref");
    $st->bind_param('sss', $startsAt, $endsAt, $startsAt);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) {
        $purchaser = (string)$r['purchaser_id'];
        $owner = isset($people[$purchaser]) ? $purchaser : (string)$r['sponsor_id'];
        if ($owner === '' || !isset($people[$owner])) continue;
        $r['owner'] = $owner;
        $late[] = $r;
        $source[] = 'refund|'.$r['event_ref'].'|'.$r['sale_ref'].'|'.$r['rbv'];
    }

    $awards = [];

    /* 1. Customer commission. */
    foreach ($week as $sale) {
        $o = (string)$sale['owner'];
        if ($sale['is_customer'] && !empty($eligible[$o])) {
            comp2_award($awards, $periodRef, $o, (string)$sale['event_ref'], (string)$sale['purchaser_id'], 'customer', 0, (float)$sale['net_bv'], (float)$rules['customer_rate'], (float)$rules['customer_rate'] * (float)$sale['net_bv']);
        }
    }

    /* 2-3. Fast Start and Mentorship: a newly enrolled partner's first pack order only. */
    $hadPack = [];
    $st = $db->prepare("SELECT DISTINCT e.purchaser_id FROM m_compensation_events e JOIN m_orders o ON o.ref=e.order_ref JOIN m_order_items i ON i.order_id=o.id
        WHERE e.event_type='product_sale' AND e.occurred_at<? AND i.is_pack=1");
    if ($st) { $st->bind_param('s', $startsAt); $st->execute(); $res = $st->get_result(); while ($r = $res->fetch_assoc()) $hadPack[(string)$r['purchaser_id']] = true; }
    foreach ($week as $sale) {
        $buyer = (string)$sale['purchaser_id'];
        if ($sale['is_customer'] || (float)$sale['pack_bv'] <= 0 || isset($hadPack[$buyer])) continue;
        $hadPack[$buyer] = true;                                   /* one pack per person */
        if (!isset($people[$buyer]) || !activity_is_new_enrollment($people[$buyer], $cutover)) continue;
        $enroller = $sponsor[$buyer] ?? '';
        $fs = (float)$rules['fast_start_rate'] * (float)$sale['pack_bv'];
        if ($enroller !== '' && !empty($eligible[$enroller])) comp2_award($awards, $periodRef, $enroller, (string)$sale['event_ref'], $buyer, 'fast_start', 0, (float)$sale['pack_bv'], (float)$rules['fast_start_rate'], $fs);
        $g = $enroller !== '' ? ($sponsor[$enroller] ?? '') : '';
        foreach ($rules['mentorship_rates'] as $i => $rate) {
            if ($g === '') break;
            if (!empty($eligible[$g])) comp2_award($awards, $periodRef, $g, (string)$sale['event_ref'], $buyer, 'mentorship', $i + 1, $fs, (float)$rate, (float)$rate * $fs);
            $g = $sponsor[$g] ?? '';
        }
    }

    /* 4. Team Binary with aged carry. */
    $legVol = [];
    $addLegs = static function (string $owner, float $v) use (&$legVol, $net): void {
        $cur = $owner; $seen = [];
        while (isset($net['parent'][$cur]) && !isset($seen[$cur])) {
            $seen[$cur] = true;
            [$p, $leg] = $net['parent'][$cur];
            if ($p === '' || $p === $cur) break;
            $legVol[$p][$leg] = ($legVol[$p][$leg] ?? 0) + $v;
            $cur = $p;
        }
    };
    foreach ($week as $sale) $addLegs((string)$sale['owner'], (float)$sale['net_bv']);
    foreach ($late as $r) $addLegs((string)$r['owner'], (float)$r['rbv']);           /* rbv is negative */

    $openCarry = [];
    /* Every partner holding carry gets a carry row every week, so the latest posted week has them all. */
    $st = $db->prepare("SELECT c.participant_id,c.closing_left_bv,c.closing_right_bv,c.closing_buckets_json,p.ends_at FROM m_binary_carry c
        JOIN m_compensation_periods p ON p.period_ref=c.period_ref
        WHERE p.period_ref=(SELECT p2.period_ref FROM m_compensation_periods p2 WHERE p2.ends_at<=? AND p2.status IN ('posted','closed') ORDER BY p2.ends_at DESC LIMIT 1)");
    $st->bind_param('s', $startsAt);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) {
        $b = json_decode((string)($r['closing_buckets_json'] ?? ''), true);
        if (!is_array($b) || !isset($b['L'], $b['R'])) $b = ['L' => [[(string)$r['ends_at'], (float)$r['closing_left_bv']]], 'R' => [[(string)$r['ends_at'], (float)$r['closing_right_bv']]]];
        $openCarry[(string)$r['participant_id']] = $b;
    }
    $carryRows = [];
    $expireBefore = $endTs - (int)$rules['binary_carry_weeks'] * 7 * 86400;
    /* A refund deficit is filled by later volume for as long as clawbacks run. */
    $deficitExpireBefore = (int)strtotime('-'.(int)$rules['clawback_months'].' months', $endTs);
    /* Each team needs binary_leg_min points of unmatched volume earned in the last
       binary_leg_window_weeks weeks (this week included); matching then uses all carry. */
    $windowFromTs = $endTs - max(1, (int)$rules['binary_leg_window_weeks']) * 7 * 86400 + 43200;
    $recent = static function (array $buckets) use ($windowFromTs): float {
        $t = 0.0; foreach ($buckets as [$at, $amt]) if ((float)$amt > 0 && strtotime((string)$at) > $windowFromTs) $t += (float)$amt;
        return round($t, 4);
    };
    foreach (array_unique(array_merge(array_keys($legVol), array_keys($openCarry))) as $a) {
        if (!isset($people[$a])) continue;
        $b = $openCarry[$a] ?? ['L' => [], 'R' => []];
        $opening = ['L' => comp2_bucket_sum($b['L']), 'R' => comp2_bucket_sum($b['R'])];
        $expired = ['L' => 0.0, 'R' => 0.0];
        foreach (['L', 'R'] as $leg) {
            $kept = [];
            foreach ($b[$leg] as [$at, $amt]) {
                $amt = (float)$amt;
                if (strtotime((string)$at) <= ($amt < 0 ? $deficitExpireBefore : $expireBefore)) { if ($amt > 0) $expired[$leg] += $amt; }
                else $kept[] = [(string)$at, $amt];
            }
            $b[$leg] = $kept;
            $add = (float)($legVol[$a][$leg] ?? 0);
            if (abs($add) > 0.0000001) comp2_bucket_add($b[$leg], $endsAt, $add);
        }
        $left = comp2_bucket_sum($b['L']); $right = comp2_bucket_sum($b['R']);
        $windowLeft = $recent($b['L']); $windowRight = $recent($b['R']);
        $rate = (float)$status[$a]['binary_rate'];
        $rank = $rankIn($a);
        $consumed = 0.0;
        if (!empty($eligible[$a]) && $rate > 0 && !empty($hasLeg[$a]['L']) && !empty($hasLeg[$a]['R'])
            && $left > 0.0000001 && $right > 0.0000001
            && $windowLeft + 0.0000001 >= (float)$rules['binary_leg_min'] && $windowRight + 0.0000001 >= (float)$rules['binary_leg_min']) {
            $matched = min($left, $right);
            $gross = $rate * $matched;
            $cap = (float)comp_rank_row($rules, $rank)['binary_cap_weekly'];
            $amount = $cap > 0 ? min($gross, $cap) : $gross;
            comp2_award($awards, $periodRef, $a, 'binary:'.$periodRef, $a, 'binary', 0, $matched, $rate, $amount, ['rank' => $rank, 'cap' => $cap, 'capped' => $gross > $amount, 'flushed' => round($gross - $amount, 2)]);
            comp2_bucket_take($b['L'], $matched); comp2_bucket_take($b['R'], $matched);  /* volume over the max is used up */
            $consumed = $matched;
        }
        $carryRows[$a] = ['opening_left' => $opening['L'], 'opening_right' => $opening['R'],
            'earned_left' => round((float)($legVol[$a]['L'] ?? 0), 4), 'earned_right' => round((float)($legVol[$a]['R'] ?? 0), 4),
            'consumed_left' => round($consumed, 4), 'consumed_right' => round($consumed, 4),
            'closing_left' => comp2_bucket_sum($b['L']), 'closing_right' => comp2_bucket_sum($b['R']),
            'expired_left' => round($expired['L'], 4), 'expired_right' => round($expired['R'], 4), 'buckets' => $b];
        $source[] = 'carry|'.$a.'|'.json_encode($openCarry[$a] ?? []);
    }

    /* 5-6. Unilevel and Leadership Match, per sale up the enrollment tree. */
    $uni = $rules['unilevel']; $match = $rules['leadership_match'];
    foreach ($week as $sale) {
        $v = (float)$sale['net_bv'];
        if ($v <= 0) continue;
        $src = (string)$sale['event_ref']; $o = (string)$sale['owner'];
        $u = $sponsor[$o] ?? ''; $lvl = 0; $guard = 0; $seenUp = [$o => true];
        while ($u !== '' && !isset($seenUp[$u]) && $lvl < count($uni) && $guard++ < 500) {
            $seenUp[$u] = true;
            $gen = $uni[$lvl];
            $qualifies = !empty($eligible[$u]) && $rankIn($u) >= (int)$gen['min_rank'];
            if ($qualifies) {
                $a = (float)$gen['rate'] * $v;
                comp2_award($awards, $periodRef, $u, $src, $o, 'unilevel', $lvl + 1, $v, (float)$gen['rate'], $a);
                $g = $sponsor[$u] ?? '';
                foreach ($match as $gi => $mg) {
                    if ($g === '') break;
                    if (!empty($eligible[$g]) && $rankIn($g) >= (int)$mg['min_rank']) comp2_award($awards, $periodRef, $g, $src, $u, 'leadership_match', ($lvl + 1) * 10 + $gi + 1, $a, (float)$mg['rate'], (float)$mg['rate'] * $a);
                    $g = $sponsor[$g] ?? '';
                }
            }
            $u = $sponsor[$u] ?? '';
            if ($qualifies || empty($rules['unilevel_compression'])) $lvl++;
        }
    }

    /* 7. Lifestyle Bonus: differential team bonus, the buyer's own volume included; weekly cap by rank. */
    $maxLife = 0.0;
    foreach ($rules['ranks'] as $row) $maxLife = max($maxLife, (float)$row['lifestyle_rate']);
    $life = [];
    if ($maxLife > 0) {
        foreach ($week as $sale) {
            $v = (float)$sale['net_bv'];
            if ($v <= 0) continue;
            $u = (string)$sale['owner']; $paid = 0.0; $guard = 0;
            while ($u !== '' && $paid < $maxLife && $guard++ < 500) {
                if (!empty($eligible[$u])) {
                    $r = (float)comp_rank_row($rules, $rankIn($u))['lifestyle_rate'];
                    if ($r > $paid) { $life[$u][(string)$sale['event_ref']] = ['amount' => ($life[$u][(string)$sale['event_ref']]['amount'] ?? 0) + ($r - $paid) * $v, 'rate' => $r - $paid, 'base' => $v, 'from' => (string)$sale['owner']]; $paid = $r; }
                }
                $u = $sponsor[$u] ?? '';
            }
        }
        foreach ($life as $u => $items) {
            $total = array_sum(array_column($items, 'amount'));
            $cap = (float)comp_rank_row($rules, $rankIn($u))['lifestyle_cap_weekly'];
            $factor = ($cap > 0 && $total > $cap) ? $cap / $total : 1.0;
            foreach ($items as $src => $it) comp2_award($awards, $periodRef, $u, $src, $it['from'], 'lifestyle', 0, $it['base'], $it['rate'], $it['amount'] * $factor, $factor < 1 ? ['cap' => $cap, 'cap_factor' => round($factor, 6)] : []);
        }
    }

    /* 8. Diamond pool. */
    $quals = [];
    foreach ($people as $id => $person) if (!empty($eligible[$id]) && $rankIn($id) >= (int)$rules['pool_min_rank']) $quals[] = $id;
    sort($quals, SORT_STRING);
    if ($quals && (float)$rules['pool_rate'] > 0 && count($quals) >= (int)$rules['pool_min_qualifiers'] && $cv > 0) {
        $share = (float)$rules['pool_rate'] * $cv / count($quals);
        foreach ($quals as $id) comp2_award($awards, $periodRef, $id, 'pool:'.$periodRef, $id, 'diamond_pool', 0, $cv, (float)$rules['pool_rate'], $share, ['qualifiers' => count($quals)]);
    }

    /* 9. Stockist delivery fee: once per order handed over by a stockist this week. */
    $feePerBottle = function_exists('setting') ? max(0.0, (float)setting('stockist.delivery_fee_points_per_bottle', 1)) : 1.0;
    $bottlePv = max(0.0001, (float)$rules['bottle_pv']);
    $feeOrders = [];
    if ($feePerBottle > 0) {
        $st = $db->prepare("SELECT o.ref,o.fulfillment_stockist_id,
              (SELECT COALESCE(SUM(e.commissionable_bv),0) FROM m_compensation_events e WHERE e.order_ref=o.ref AND e.occurred_at<?) bv
            FROM m_orders o
            WHERE o.fulfillment_stockist_id<>'' AND o.payment_status IN ('captured','partially_refunded')
              AND EXISTS (SELECT 1 FROM m_fulfillment_actions f WHERE f.order_ref=o.ref AND f.action_type IN ('deliver','handover') AND f.created_at>=? AND f.created_at<?)
              AND NOT EXISTS (SELECT 1 FROM m_comp_delivery_fees d WHERE d.order_ref=o.ref)
            ORDER BY o.ref");
        if ($st) {
            $st->bind_param('sss', $endsAt, $startsAt, $endsAt);
            $st->execute();
            $res = $st->get_result();
            while ($r = $res->fetch_assoc()) {
                $stockist = (string)$r['fulfillment_stockist_id'];
                $bottles = (int)round(max(0.0, (float)$r['bv']) / $bottlePv);
                if ($bottles <= 0 || !isset($people[$stockist]) || (string)$people[$stockist]['status'] !== 'active') continue;
                $points = $feePerBottle * $bottles;
                comp2_award($awards, $periodRef, $stockist, 'delivery:'.$r['ref'], $stockist, 'delivery_fee', 0, $bottles, $feePerBottle, $points, ['order_ref' => (string)$r['ref']]);
                $feeOrders[] = ['order_ref' => (string)$r['ref'], 'stockist_id' => $stockist, 'bottles' => $bottles, 'points' => compensation_money($points)];
                $source[] = 'fee|'.$r['ref'].'|'.$stockist.'|'.$bottles;
            }
        }
    }

    /* The 40% rule on commissions. */
    $basis = (string)$rules['aggregate_cap_basis'] === 'cv' ? $cv : $salesPoints;
    $limit = round((float)$rules['aggregate_cap'] * $basis, 2);
    $commission = static function () use (&$awards): float { $t = 0.0; foreach ($awards as $a) $t += $a['raw'] * $a['factor']; return $t; };
    $before = $commission(); $trimmed = 0.0; $cut = 1.0;
    if ($before > $limit) {
        $excess = $before - $limit;
        foreach ($rules['compress_order'] as $stream) {
            if ($excess <= 0.0000001) break;
            $refs = [];
            foreach ($awards as $ref => $a) {
                if ($stream === 'pool' && $a['bonus_type'] === 'diamond_pool') $refs[] = $ref;
                if ($stream === 'binary_top' && $a['bonus_type'] === 'binary' && $rankIn($a['participant_id']) >= (int)$rules['compress_min_rank']) $refs[] = $ref;
            }
            $avail = 0.0; foreach ($refs as $ref) $avail += $awards[$ref]['raw'] * $awards[$ref]['factor'];
            if ($avail <= 0) continue;
            $take = min($excess, $avail); $f = 1 - $take / $avail;
            foreach ($refs as $ref) { $awards[$ref]['factor'] *= $f; $awards[$ref]['meta']['trimmed'] = true; }
            $excess -= $take; $trimmed += $take;
        }
        $now = $commission();
        if ($now > $limit + 0.005 && $now > 0) {
            $cut = $limit / $now;
            foreach ($awards as $ref => $a) $awards[$ref]['factor'] *= $cut;
        }
    }
    $paidCommission = $commission();
    $headroom = max(0.0, $limit - $paidCommission);

    /* Ranks for this week (applied when the week is posted). */
    $windowStart = $endTs - (int)$rules['rank_window_weeks'] * 7 * 86400;
    $custStart = $endTs - (int)$rules['rank_customer_cycles'] * $cycle * 86400;
    $own = []; $hadPackW = []; $custW = []; $customers = [];
    foreach ($allSales as $sale) {
        $ts = strtotime((string)$sale['occurred_at']); $o = (string)$sale['owner']; $v = (float)$sale['net_bv'];
        if ($ts >= $windowStart && $ts < $endTs) {
            if ($sale['is_customer']) $custW[$o] = ($custW[$o] ?? 0) + $v;
            else { $own[$o] = ($own[$o] ?? 0) + $v; if ((float)$sale['pack_bv'] > 0) $hadPackW[$o] = true; }
        }
        if ($sale['is_customer'] && $v > 0 && $ts >= $custStart && $ts < $endTs) $customers[$o][(string)$sale['purchaser_id']] = true;
    }
    $rvol = [];
    foreach ($people as $id => $person) {
        $o = (float)($own[$id] ?? 0);
        $o = !empty($hadPackW[$id]) ? min($o, (float)$rules['rank_pack_cap']) : min($o, (float)$rules['rank_pv_cap']);
        $r = $o + (float)($custW[$id] ?? 0);
        if ($r > 0) $rvol[$id] = $r;
    }
    $rankLeg = []; $team = []; $legval = [];
    foreach ($rvol as $id => $v) {
        $cur = $id; $seen = [];
        while (isset($net['parent'][$cur]) && !isset($seen[$cur])) { $seen[$cur] = true; [$p, $leg] = $net['parent'][$cur]; if ($p === '' || $p === $cur) break; $rankLeg[$p][$leg] = ($rankLeg[$p][$leg] ?? 0) + $v; $cur = $p; }
        $child = $id; $s = $sponsor[$id] ?? ''; $seen = [];
        while ($s !== '' && !isset($seen[$s])) { $seen[$s] = true; $team[$s] = ($team[$s] ?? 0) + $v; $legval[$s][$child] = ($legval[$s][$child] ?? 0) + $v; $child = $s; $s = $sponsor[$s] ?? ''; }
    }
    $hold = (int)$rules['rank_hold_weeks'];
    $weekRows = []; $effects = []; $promotions = [];
    foreach ($people as $id => $person) {
        $ltv = min((float)($rankLeg[$id]['L'] ?? 0), (float)($rankLeg[$id]['R'] ?? 0));
        $teamV = (float)($team[$id] ?? 0);
        $maxLeg = isset($legval[$id]) ? max($legval[$id]) : 0.0;
        $custCount = count($customers[$id] ?? []);
        $qualified = comp_rank_qualified($rules, $ltv, $teamV, $maxLeg, $custCount);
        $prev = $rankStatus[$id] ?? null;
        $override = $prev && $prev['override_rank'] !== null ? (int)$prev['override_rank'] : null;
        $paidAs = $override !== null ? max($qualified, min($maxRank, $override)) : $qualified;
        $trail = $prev ? (json_decode((string)$prev['trail_json'], true) ?: []) : [];
        $trail[] = $qualified;
        $trail = array_slice($trail, -$hold);
        $held = count($trail) >= $hold ? min($trail) : 0;
        /* the title carried over from the original software counts as already held: never shown lower, never paid again as a promotion */
        $prevTitle = $prev ? max((int)$prev['title_rank'], (int)($prev['legacy_title_rank'] ?? 0)) : 0;
        $title = max($prevTitle, $held);
        if ($override !== null) $title = max($title, min($maxRank, $override));
        for ($rk = $prevTitle + 1; $rk <= $held; $rk++) {
            $amount = (float)comp_rank_row($rules, $rk)['award'];
            if ($amount > 0) $promotions[] = [$id, $rk, $amount];
        }
        $weekGross = 0.0;
        $weekRows[$id] = ['active' => $status[$id]['active'] ? 1 : 0, 'cycle_pv' => $status[$id]['pv'], 'binary_rate' => $status[$id]['binary_rate'],
            'binary_qualified' => (!empty($eligible[$id]) && !empty($hasLeg[$id]['L']) && !empty($hasLeg[$id]['R']) && $status[$id]['binary_rate'] > 0) ? 1 : 0,
            'own_pv' => round((float)($pbv[$id] ?? 0), 4), 'customer_pv' => round((float)($custV[$id] ?? 0), 4),
            'left_pv' => round((float)($legVol[$id]['L'] ?? 0), 4), 'right_pv' => round((float)($legVol[$id]['R'] ?? 0), 4),
            'ltv' => round($ltv, 4), 'stv' => round(comp_rank_stv(comp_rank_row($rules, min($maxRank, $qualified + 1)), $teamV, $maxLeg), 4),
            'own_customers' => $custCount, 'qualified_rank' => $qualified, 'paid_as_rank' => $paidAs, 'title_rank' => $title, 'gross' => $weekGross];
        /* Every partner with a rank record gets this week appended, so the promotion trail stays consecutive. */
        if ($prev || $qualified > 0 || isset($rvol[$id]) || isset($vol[$id])) {
            $effects[] = ['rank_status', $id, ['participant_id' => $id, 'paid_as_rank' => $paidAs, 'title_rank' => $title, 'previous_title' => $prevTitle, 'trail' => array_values($trail), 'week_ends_at' => $endsAt]];
        }
        $source[] = 'rank|'.$id.'|'.($prev ? $prev['paid_as_rank'].'|'.$prev['title_rank'].'|'.$prev['trail_json'].'|'.$prev['override_rank'] : '-').'|'.(int)$eligible[$id];
    }

    /* Rank awards: open deferrals first (oldest first), then instalments due this week, then new promotions. */
    $due = [];
    $q = $db->query("SELECT * FROM m_comp_deferrals WHERE status='open' AND remaining_amount>0 ORDER BY id");
    if ($q) while ($d = $q->fetch_assoc()) { $due[] = ['kind' => 'deferral', 'ref' => (string)$d['deferral_ref'], 'participant' => (string)$d['participant_id'], 'amount' => (float)$d['remaining_amount'], 'rank' => 0]; $source[] = 'deferral|'.$d['deferral_ref'].'|'.$d['remaining_amount']; }
    $st = $db->prepare("SELECT * FROM m_comp_award_installments WHERE status='scheduled' AND due_at<? ORDER BY due_at,id");
    $st->bind_param('s', $endsAt); $st->execute(); $res = $st->get_result();
    while ($ins = $res->fetch_assoc()) {
        $id = (string)$ins['participant_id'];
        $source[] = 'installment|'.$ins['installment_ref'];
        $holds = !$rules['award_requires_rank_held'] || ((int)($weekRows[$id]['paid_as_rank'] ?? 0) >= (int)$ins['award_rank'] && !empty($eligible[$id]));
        if (!$holds) { $effects[] = ['installment_outcome', (string)$ins['installment_ref'], ['installment_ref' => (string)$ins['installment_ref'], 'status' => 'forfeited']]; continue; }
        $due[] = ['kind' => 'installment', 'ref' => (string)$ins['installment_ref'], 'participant' => $id, 'amount' => (float)$ins['amount'], 'rank' => (int)$ins['award_rank']];
    }
    $n = max(1, (int)$rules['award_installments']);
    $interval = (int)$rules['award_installment_interval_weeks'] * 7 * 86400;
    foreach ($promotions as [$id, $rk, $amount]) {
        $per = round($amount / $n, 2);
        for ($k = 1; $k <= $n; $k++) {
            $part = $k === $n ? round($amount - $per * ($n - 1), 2) : $per;
            $ref = compensation_ref('INST', $id, (string)$rk, (string)$k);
            $dueAt = date('Y-m-d H:i:s', $endTs - 1 + ($k - 1) * $interval);
            $effects[] = ['installment_create', $ref, ['installment_ref' => $ref, 'participant_id' => $id, 'award_rank' => $rk, 'installment_no' => $k, 'installments_total' => $n, 'amount' => $part, 'due_at' => $dueAt]];
            if ($k === 1) $due[] = ['kind' => 'installment', 'ref' => $ref, 'participant' => $id, 'amount' => $part, 'rank' => $rk];
        }
    }
    $deferred = 0.0; $awardPaid = 0.0;
    foreach ($due as $item) {
        $pay = round(min($item['amount'], $headroom), 2);
        if ($pay > 0) {
            comp2_award($awards, $periodRef, $item['participant'], $item['ref'], $item['participant'], 'rank_award', $item['rank'], $item['amount'], 1.0, $pay, ['from' => $item['kind']]);
            $headroom -= $pay; $awardPaid += $pay;
        }
        $rest = round($item['amount'] - $pay, 2);
        if ($item['kind'] === 'deferral') {
            if ($pay > 0) $effects[] = ['deferral_consume', $item['ref'], ['deferral_ref' => $item['ref'], 'amount' => $pay]];
        } else {
            $effects[] = ['installment_outcome', $item['ref'], ['installment_ref' => $item['ref'], 'status' => $rest > 0 ? ($pay > 0 ? 'partly_deferred' : 'deferred') : 'paid', 'paid' => $pay]];
            if ($rest > 0) {
                $dref = compensation_ref('DEFER', $item['ref']);
                $effects[] = ['deferral_create', $dref, ['deferral_ref' => $dref, 'participant_id' => $item['participant'], 'source_ref' => $item['ref'], 'amount' => $rest]];
                $deferred += $rest;
            }
        }
    }

    /* Clawbacks: create for this week's late refunds, recover open ones from this week's pay. */
    $claws = [];
    $q = $db->query("SELECT * FROM m_comp_clawbacks WHERE status='open' ORDER BY id");
    if ($q) while ($c = $q->fetch_assoc()) {
        if (strtotime((string)$c['expires_at']) <= $T) { $effects[] = ['clawback_expire', (string)$c['clawback_ref'], ['clawback_ref' => (string)$c['clawback_ref']]]; continue; }
        $claws[] = ['ref' => (string)$c['clawback_ref'], 'participant' => (string)$c['participant_id'], 'open' => round((float)$c['amount'] - (float)$c['recovered'], 2)];
        $source[] = 'clawback|'.$c['clawback_ref'].'|'.$c['recovered'];
    }
    $expires = date('Y-m-d H:i:s', strtotime('+'.(int)$rules['clawback_months'].' months', $endTs));
    foreach ($late as $r) {
        $fraction = min(1.0, abs((float)$r['rbv']) / max(0.0001, (float)$r['sbv']));
        $st = $db->prepare("SELECT a.award_ref,a.participant_id,a.gross_amount,a.reversed_amount FROM m_compensation_awards a JOIN m_compensation_periods p ON p.period_ref=a.period_ref
            WHERE a.source_event_ref=? AND a.status IN ('held','available') AND p.status IN ('posted','closed') ORDER BY a.award_ref");
        $saleRef = (string)$r['sale_ref'];
        $st->bind_param('s', $saleRef); $st->execute(); $res = $st->get_result();
        while ($a = $res->fetch_assoc()) {
            $amount = round(((float)$a['gross_amount'] - (float)$a['reversed_amount']) * $fraction, 2);
            if ($amount <= 0) continue;
            $cref = compensation_ref('CLAW', (string)$a['award_ref'], (string)$r['event_ref']);
            $effects[] = ['clawback_create', $cref, ['clawback_ref' => $cref, 'participant_id' => (string)$a['participant_id'], 'source_award_ref' => (string)$a['award_ref'], 'source_event_ref' => (string)$r['event_ref'], 'amount' => $amount, 'expires_at' => $expires]];
            $claws[] = ['ref' => $cref, 'participant' => (string)$a['participant_id'], 'open' => $amount];
        }
    }
    /* Whole cents within the 40% limit: rounding each trimmed award separately can push the week a few cents over it
       (council review 2026-10-19), so when that happens the cents are allocated by largest remainder instead. */
    $cents = comp2_award_cents($awards, $limit);
    $byMember = [];
    foreach ($awards as $ref => $a) $byMember[$a['participant_id']][] = $ref;
    $recovered = 0.0;
    foreach ($claws as $c) {
        $id = $c['participant'];
        if (empty($byMember[$id]) || $c['open'] <= 0) continue;
        $avail = 0.0;
        foreach ($byMember[$id] as $ref) $avail += $cents[$ref] - $awards[$ref]['reversed'];
        $take = round(min($c['open'], $avail), 2);
        if ($take <= 0) continue;
        $left = $take;
        foreach ($byMember[$id] as $ref) {
            $room = $cents[$ref] - $awards[$ref]['reversed'];
            $x = round(min($room, $left), 2);
            if ($x <= 0) continue;
            $awards[$ref]['reversed'] = round($awards[$ref]['reversed'] + $x, 2);
            $left = round($left - $x, 2);
            if ($left <= 0) break;
        }
        $effects[] = ['clawback_recover', $c['ref'], ['clawback_ref' => $c['ref'], 'amount' => $take]];
        $recovered += $take;
    }
    /* Finalise awards. */
    $final = []; $streams = [];
    foreach ($awards as $ref => $a) {
        $gross = $cents[$ref];
        if ($gross <= 0) continue;
        $meta = $a['meta'];
        if ($a['factor'] < 0.9999999) $meta['factor'] = round($a['factor'], 6);
        if ($a['reversed'] > 0) $meta['clawback_recovered'] = $a['reversed'];
        $metaJson = json_encode($meta ?: new stdClass(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $final[$ref] = $a + ['gross_amount' => $gross, 'metadata_json' => $metaJson, 'metadata_sha256' => hash('sha256', (string)$metaJson)];
        $streams[$a['bonus_type']] = round(($streams[$a['bonus_type']] ?? 0) + $gross, 2);
        if (isset($weekRows[$a['participant_id']])) $weekRows[$a['participant_id']]['gross'] = round($weekRows[$a['participant_id']]['gross'] + $gross - $a['reversed'], 2);
    }
    ksort($final, SORT_STRING);
    /* The delivery-fee record holds what was paid after the 40% rule (0 when cut), so an
       order's fee is decided once. */
    foreach ($feeOrders as $fee) {
        $feeRef = compensation_ref('AWD2', $periodRef, $fee['stockist_id'], 'delivery:'.$fee['order_ref'], 'delivery_fee', '0');
        $fee['points'] = isset($final[$feeRef]) ? $final[$feeRef]['gross_amount'] : 0.0;
        $effects[] = ['delivery_fee', $fee['order_ref'], $fee + ['period_ref' => $periodRef]];
    }
    sort($source, SORT_STRING);
    $sourceDigest = hash('sha256', $version."\n".implode("\n", $source));
    $awardDigest = hash('sha256', json_encode(array_map(static fn($a) => [$a['award_ref'], $a['participant_id'], $a['bonus_type'], $a['gross_amount'], $a['reversed']], $final), JSON_UNESCAPED_SLASHES));
    $gross = compensation_money(array_sum(array_column($final, 'gross_amount')));
    $availableAt = date('Y-m-d H:i:s', $endTs + comp2_hold_days() * 86400);
    $outcomeDigest = comp2_outcome_digest($effects, $carryRows, $weekRows);
    $summary = ['plan' => $version, 'streams' => $streams, 'sales_points' => $salesPoints, 'volume_points' => $cv, 'limit' => $limit,
        'commission_before_rule' => round($before, 2), 'trimmed' => round($trimmed, 2), 'cut_factor' => round($cut, 6),
        'rank_awards_paid' => round($awardPaid, 2), 'deferred' => round($deferred, 2), 'clawback_recovered' => round($recovered, 2),
        'partners' => count($people), 'active_partners' => count(array_filter($eligible)), 'promotions' => count($promotions), 'outcome_digest' => $outcomeDigest];

    if (!$db->begin_transaction()) throw new RuntimeException('close_transaction_start_failed');
    try {
        $existing = $db->prepare('SELECT status,source_digest,award_digest,gross_awards,award_count,summary_json FROM m_compensation_periods WHERE period_ref=? LIMIT 1 FOR UPDATE');
        $existing->bind_param('s', $periodRef);
        $existing->execute();
        $period = $existing->get_result()->fetch_assoc();
        if ($period) {
            $storedOutcome = (string)(json_decode((string)($period['summary_json'] ?? ''), true)['outcome_digest'] ?? '');
            if (!hash_equals((string)$period['source_digest'], $sourceDigest) || !hash_equals((string)$period['award_digest'], $awardDigest)
                || !hash_equals($storedOutcome, $outcomeDigest)) throw new RuntimeException('close_period_source_changed');
            $db->commit();
            return ['period_ref' => $periodRef, 'status' => (string)$period['status'], 'award_count' => (int)$period['award_count'], 'gross_awards' => (float)$period['gross_awards'], 'replay' => true, 'summary' => $summary];
        }
        $ins = $db->prepare("INSERT INTO m_compensation_periods (period_ref,period_type,starts_at,ends_at,plan_version,status,source_digest,award_digest,gross_awards,award_count,calculated_by,calculated_at,
            sales_points,volume_points,cap_points,trimmed_points,deferred_points,clawback_points,summary_json)
            VALUES (?,'weekly',?,?,?,'calculated',?,?,?,?,?,NOW(),?,?,?,?,?,?,?)");
        $count = count($final);
        $summaryJson = json_encode($summary, JSON_UNESCAPED_SLASHES);
        $trimmedPoints = round($trimmed + ($before - $trimmed) * (1 - $cut), 2);
        $deferredPoints = round($deferred, 2); $recoveredPoints = round($recovered, 2);
        $ins->bind_param('ssssssdisdddddds', $periodRef, $startsAt, $endsAt, $version, $sourceDigest, $awardDigest, $gross, $count, $operator,
            $salesPoints, $cv, $limit, $trimmedPoints, $deferredPoints, $recoveredPoints, $summaryJson);
        if (!$ins->execute()) throw new RuntimeException('close_period_insert_failed');
        $aw = $db->prepare("INSERT INTO m_compensation_awards (award_ref,period_ref,participant_id,source_event_ref,source_participant_id,bonus_type,bonus_level,base_amount,rate,gross_amount,status,available_at,metadata_json,metadata_sha256,reversed_amount)
            VALUES (?,?,?,?,?,?,?,?,?,?,'calculated',?,?,?,?)");
        foreach ($final as $a) {
            $aw->bind_param('ssssssidddsssd', $a['award_ref'], $periodRef, $a['participant_id'], $a['source_event_ref'], $a['source_participant_id'], $a['bonus_type'], $a['bonus_level'],
                $a['base_amount'], $a['rate'], $a['gross_amount'], $availableAt, $a['metadata_json'], $a['metadata_sha256'], $a['reversed']);
            if (!$aw->execute()) throw new RuntimeException('close_award_insert_failed');
        }
        $carry = $db->prepare("INSERT INTO m_binary_carry (participant_id,period_ref,opening_left_bv,opening_right_bv,earned_left_bv,earned_right_bv,consumed_left_bv,consumed_right_bv,closing_left_bv,closing_right_bv,calculation_sha256,closing_buckets_json,expired_left_bv,expired_right_bv)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        foreach ($carryRows as $id => $c) {
            $buckets = json_encode($c['buckets'], JSON_UNESCAPED_SLASHES);
            $digest = hash('sha256', json_encode($c, JSON_UNESCAPED_SLASHES));
            $carry->bind_param('ssddddddddssdd', $id, $periodRef, $c['opening_left'], $c['opening_right'], $c['earned_left'], $c['earned_right'], $c['consumed_left'], $c['consumed_right'],
                $c['closing_left'], $c['closing_right'], $digest, $buckets, $c['expired_left'], $c['expired_right']);
            if (!$carry->execute()) throw new RuntimeException('close_carry_insert_failed');
        }
        $wm = $db->prepare("INSERT INTO m_comp_week_members (period_ref,participant_id,week_ends_at,active,cycle_pv,binary_rate,binary_qualified,own_pv,customer_pv,left_pv,right_pv,ltv,stv,own_customers,qualified_rank,paid_as_rank,title_rank,gross_points)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        foreach ($weekRows as $id => $w) {
            if (!$w['active'] && $w['gross'] <= 0 && $w['own_pv'] <= 0 && $w['customer_pv'] <= 0 && $w['left_pv'] == 0 && $w['right_pv'] == 0 && $w['qualified_rank'] === 0 && !isset($rankStatus[$id])) continue;
            $wm->bind_param('sssiddiddddddiiiid', $periodRef, $id, $endsAt, $w['active'], $w['cycle_pv'], $w['binary_rate'], $w['binary_qualified'], $w['own_pv'], $w['customer_pv'],
                $w['left_pv'], $w['right_pv'], $w['ltv'], $w['stv'], $w['own_customers'], $w['qualified_rank'], $w['paid_as_rank'], $w['title_rank'], $w['gross']);
            if (!$wm->execute()) throw new RuntimeException('close_week_member_insert_failed');
        }
        $ef = $db->prepare('INSERT INTO m_comp_period_effects (period_ref,seq,effect_type,target_ref,payload_json) VALUES (?,?,?,?,?)');
        foreach ($effects as $seq => [$type, $target, $payload]) {
            $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $s = $seq + 1;
            $ef->bind_param('sisss', $periodRef, $s, $type, $target, $json);
            if (!$ef->execute()) throw new RuntimeException('close_effect_insert_failed');
        }
        if (!$db->commit()) throw new RuntimeException('close_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
    return ['period_ref' => $periodRef, 'status' => 'calculated', 'award_count' => count($final), 'gross_awards' => $gross, 'replay' => false, 'summary' => $summary];
}

/* Apply a posted week's effects. Runs inside the posting transaction. */
function compensation_v2_apply_effects(mysqli $db, string $periodRef, string $operator): void
{
    $st = $db->prepare('SELECT id,effect_type,target_ref,payload_json FROM m_comp_period_effects WHERE period_ref=? AND applied_at IS NULL ORDER BY seq FOR UPDATE');
    $st->bind_param('s', $periodRef);
    $st->execute();
    $res = $st->get_result();
    $rules = null;
    while ($e = $res->fetch_assoc()) {
        $p = json_decode((string)$e['payload_json'], true) ?: [];
        switch ((string)$e['effect_type']) {
            case 'rank_status':
                $id = (string)$p['participant_id']; $trail = json_encode(array_values($p['trail']));
                $paid = (int)$p['paid_as_rank']; $title = (int)$p['title_rank']; $week = (string)$p['week_ends_at'];
                $u = $db->prepare("INSERT INTO m_rank_status (participant_id,paid_as_rank,title_rank,trail_json,last_period_ref,last_week_ends_at) VALUES (?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE paid_as_rank=VALUES(paid_as_rank),title_rank=VALUES(title_rank),trail_json=VALUES(trail_json),last_period_ref=VALUES(last_period_ref),last_week_ends_at=VALUES(last_week_ends_at)");
                $u->bind_param('siisss', $id, $paid, $title, $trail, $periodRef, $week);
                if (!$u->execute()) throw new RuntimeException('effect_rank_status_failed');
                $pp = $db->prepare('UPDATE m_people SET current_rank=? WHERE legacy_distributor_id=?');
                $pp->bind_param('is', $paid, $id); $pp->execute();
                for ($rk = (int)$p['previous_title'] + 1; $rk <= $title; $rk++) {
                    $ref = compensation_ref('RANK2', $id, (string)$rk);
                    $prevRank = $rk - 1; $evidence = hash('sha256', $periodRef.'|'.$id.'|'.$rk);
                    $re = $db->prepare("INSERT IGNORE INTO m_rank_events (rank_event_ref,participant_id,previous_rank,achieved_rank,status,evidence_sha256,achieved_at) VALUES (?,?,?,?,'verified',?,?)");
                    $re->bind_param('ssiiss', $ref, $id, $prevRank, $rk, $evidence, $week);
                    $re->execute();
                }
                break;
            case 'installment_create':
                $i = $db->prepare("INSERT IGNORE INTO m_comp_award_installments (installment_ref,participant_id,award_rank,installment_no,installments_total,amount,due_at,status,created_period_ref) VALUES (?,?,?,?,?,?,?,'scheduled',?)");
                $i->bind_param('ssiiidss', $p['installment_ref'], $p['participant_id'], $p['award_rank'], $p['installment_no'], $p['installments_total'], $p['amount'], $p['due_at'], $periodRef);
                if (!$i->execute()) throw new RuntimeException('effect_installment_create_failed');
                break;
            case 'installment_outcome':
                $i = $db->prepare('UPDATE m_comp_award_installments SET status=?,decided_period_ref=? WHERE installment_ref=?');
                $statusOut = (string)$p['status'];
                $i->bind_param('sss', $statusOut, $periodRef, $p['installment_ref']);
                if (!$i->execute()) throw new RuntimeException('effect_installment_outcome_failed');
                break;
            case 'deferral_create':
                $d = $db->prepare("INSERT IGNORE INTO m_comp_deferrals (deferral_ref,participant_id,source_ref,bonus_type,original_amount,remaining_amount,status,created_period_ref) VALUES (?,?,?,'rank_award',?,?,'open',?)");
                $d->bind_param('sssdds', $p['deferral_ref'], $p['participant_id'], $p['source_ref'], $p['amount'], $p['amount'], $periodRef);
                if (!$d->execute()) throw new RuntimeException('effect_deferral_create_failed');
                break;
            case 'deferral_consume':
                comp_deferral_consume_tx($db, (string)$p['deferral_ref'], (float)$p['amount'], (string)$periodRef);
                break;
            case 'clawback_create':
                $c = $db->prepare("INSERT IGNORE INTO m_comp_clawbacks (clawback_ref,participant_id,source_type,source_award_ref,source_event_ref,amount,expires_at,created_period_ref) VALUES (?,?,'refund',?,?,?,?,?)");
                $c->bind_param('ssssdss', $p['clawback_ref'], $p['participant_id'], $p['source_award_ref'], $p['source_event_ref'], $p['amount'], $p['expires_at'], $periodRef);
                if (!$c->execute()) throw new RuntimeException('effect_clawback_create_failed');
                break;
            case 'clawback_recover':
                comp_clawback_recover_tx($db, (string)$p['clawback_ref'], (float)$p['amount']);
                break;
            case 'clawback_expire':
                $c = $db->prepare("UPDATE m_comp_clawbacks SET status='expired' WHERE clawback_ref=? AND status='open'");
                $c->bind_param('s', $p['clawback_ref']); $c->execute();
                break;
            case 'delivery_fee':
                $f = $db->prepare('INSERT INTO m_comp_delivery_fees (order_ref,stockist_id,bottles,points,period_ref) VALUES (?,?,?,?,?)');
                $f->bind_param('ssids', $p['order_ref'], $p['stockist_id'], $p['bottles'], $p['points'], $periodRef);
                if (!$f->execute()) throw new RuntimeException('effect_delivery_fee_failed');
                break;
            default:
                throw new RuntimeException('effect_unknown_type');
        }
        $mark = $db->prepare('UPDATE m_comp_period_effects SET applied_at=NOW() WHERE id=?');
        $eid = (int)$e['id'];
        $mark->bind_param('i', $eid); $mark->execute();
    }
}

/* Remove a calculated (not yet approved) week so it can be recalculated. Audited. */
function compensation_v2_discard(mysqli $db, string $periodRef, string $operator, string $reason): array
{
    $operator = substr(trim($operator), 0, 110); $reason = substr(trim($reason), 0, 255);
    if ($operator === '' || strlen($reason) < 5) return [false, 'A named operator and a reason are required.'];
    if (!$db->begin_transaction()) return [false, 'Could not start.'];
    try {
        $st = $db->prepare('SELECT status,starts_at,ends_at FROM m_compensation_periods WHERE period_ref=? LIMIT 1 FOR UPDATE');
        $st->bind_param('s', $periodRef); $st->execute();
        $period = $st->get_result()->fetch_assoc();
        if (!$period || (string)$period['status'] !== 'calculated') throw new RuntimeException('Only a calculated week that is not yet approved can be discarded.');
        foreach (['m_compensation_awards', 'm_binary_carry', 'm_comp_week_members', 'm_comp_period_effects', 'm_compensation_periods'] as $table) {
            $d = $db->prepare("DELETE FROM {$table} WHERE period_ref=?");
            $d->bind_param('s', $periodRef);
            if (!$d->execute()) throw new RuntimeException('discard_failed');
        }
        $old = json_encode(['period_ref' => $periodRef, 'starts_at' => $period['starts_at'], 'ends_at' => $period['ends_at']]);
        $new = json_encode(['discarded' => true]);
        $key = 'comp.period_discarded';
        $a = $db->prepare('INSERT INTO m_settings_audit (setting_key,old_value_json,new_value_json,changed_by,reason) VALUES (?,?,?,?,?)');
        $a->bind_param('sssss', $key, $old, $new, $operator, $reason); $a->execute();
        $db->commit();
        return [true, 'Week discarded; it can be calculated again.'];
    } catch (Throwable $error) {
        $db->rollback();
        return [false, $error->getMessage()];
    }
}

/* Per-week, per-stream statement for one partner (Business Center and admin). */
function compensation_member_statement(mysqli $db, string $memberId, int $weeks = 12): array
{
    $weeks = max(1, min(104, $weeks));
    $st = $db->prepare("SELECT p.period_ref,p.starts_at,p.ends_at,p.status,a.bonus_type,SUM(a.gross_amount) gross,SUM(a.reversed_amount) reversed
        FROM m_compensation_awards a JOIN m_compensation_periods p ON p.period_ref=a.period_ref
        WHERE a.participant_id=? AND p.status IN ('approved','posted','closed') GROUP BY p.period_ref,p.starts_at,p.ends_at,p.status,a.bonus_type ORDER BY p.ends_at DESC");
    $st->bind_param('s', $memberId); $st->execute();
    $res = $st->get_result();
    $out = [];
    while ($r = $res->fetch_assoc()) {
        $ref = (string)$r['period_ref'];
        if (!isset($out[$ref])) {
            if (count($out) >= $weeks) break;
            $out[$ref] = ['period_ref' => $ref, 'starts_at' => (string)$r['starts_at'], 'ends_at' => (string)$r['ends_at'], 'status' => (string)$r['status'], 'streams' => [], 'gross' => 0.0, 'clawback' => 0.0, 'net' => 0.0];
        }
        $g = (float)$r['gross']; $rv = (float)$r['reversed'];
        $out[$ref]['streams'][(string)$r['bonus_type']] = round(($out[$ref]['streams'][(string)$r['bonus_type']] ?? 0) + $g, 2);
        $out[$ref]['gross'] = round($out[$ref]['gross'] + $g, 2);
        $out[$ref]['clawback'] = round($out[$ref]['clawback'] + $rv, 2);
        $out[$ref]['net'] = round($out[$ref]['gross'] - $out[$ref]['clawback'], 2);
    }
    return array_values($out);
}

/*
 * Automatic weekly close (run by m/cron.d/20-compensation.php). Calculates the next week
 * after the latest Upward 40 week, or the last completed week when none exist yet, once that
 * week has ended. It never approves or posts: a person does that. Returns a log line.
 */
function compensation_v2_auto_close(mysqli $db, ?int $now = null): string
{
    $now ??= time();
    $q = $db->query("SELECT period_ref,ends_at,status FROM m_compensation_periods WHERE period_ref LIKE 'WEEK2-%' ORDER BY ends_at DESC LIMIT 1");
    $last = $q ? $q->fetch_assoc() : null;
    if ($last) {
        if (!in_array((string)$last['status'], ['posted', 'closed'], true)) return 'Weekly close: waiting for the week ending '.substr((string)$last['ends_at'], 0, 10).' to be approved and posted.';
        $start = (string)$last['ends_at'];
        [, $end] = comp_week_bounds_containing((int)strtotime($start) + 3600); /* calendar week, DST-safe */
    } else {
        /* the first week: the week of the first sale since the cutover, so sales made before the scheduler first ran
           are never skipped (council review 2026-10-19); with no sales yet, the last completed week */
        $cutover = comp_cutover_date();
        $from = $cutover !== '' ? $cutover : '1970-01-02 00:00:00';
        $st = $db->prepare("SELECT MIN(occurred_at) FROM m_compensation_events WHERE event_type='product_sale' AND occurred_at>=?");
        $first = '';
        if ($st) { $st->bind_param('s', $from); if ($st->execute()) $first = (string)($st->get_result()->fetch_row()[0] ?? ''); }
        [$start, $end] = comp2_first_week($first, $now);
    }
    if (strtotime($end) > $now) return 'Weekly close: the week ending '.substr($end, 0, 10).' has not ended yet.';
    try {
        $result = compensation_v2_calculate($db, $start, $end, 'system:weekly-close');
        return 'Weekly close: calculated week ending '.substr($end, 0, 10).' ('.$result['award_count'].' awards, '.number_format((float)$result['gross_awards'], 2).' points) and waiting for approval.';
    } catch (Throwable $error) {
        return 'Weekly close: could not calculate the week ending '.substr($end, 0, 10).': '.$error->getMessage();
    }
}

/* Activity reminders 7 and 2 days before a partner's active status lapses, once per cycle each. None is sent while
   commissions are switched off, and only a partner whose own country runs the program gets one (go-live audit
   2026-11-12, #83 and #128). */
function compensation_v2_activity_reminders(mysqli $db, ?int $now = null): int
{
    if (!function_exists('mail_enqueue')) return 0;
    if (!function_exists('commissions_enabled') || !commissions_enabled()) return 0;
    $now ??= time();
    $rules = comp_rules_current($db);
    $sent = 0;
    $people = activity_distributors($db, true);
    $cycle = (int)$rules['cycle_days'];
    $from = date('Y-m-d H:i:s', $now - 2 * $cycle * 86400 - 86400);
    $sales = activity_owned_sales($db, $from, date('Y-m-d H:i:s', $now + 1), date('Y-m-d H:i:s', $now + 1));
    $byOwner = [];
    foreach ($sales as $s) $byOwner[(string)$s['owner']][] = $s;
    $contacts = [];
    $q = $db->query("SELECT legacy_distributor_id id,canonical_email,display_name FROM m_people WHERE account_kind='distributor' AND status='active' AND canonical_email<>''");
    if ($q) while ($r = $q->fetch_assoc()) $contacts[(string)$r['id']] = $r;
    foreach ($people as $id => $person) {
        if (!isset($contacts[$id]) || (string)$person['status'] !== 'active') continue;
        if (function_exists('country_member_in_program') && !country_member_in_program((string)$id)) continue;
        $st = activity_status_from_sales($rules, $person, $byOwner[$id] ?? [], $now);
        if (!$st['active'] || $st['pv'] + 0.0000001 >= $st['pv_required']) continue;
        if (!in_array($st['days_left'], [7, 2], true)) continue;
        $need = max(0.0, $st['pv_required'] - $st['pv']);
        $name = (string)$contacts[$id]['display_name'];
        $days = (int)$st['days_left'];
        [$subject, $html] = compensation_v2_activity_reminder_email($name, $days, (float)$st['pv'], (float)$st['pv_required'], $need, (string)$st['active_until']);
        $key = 'activity-reminder:'.$id.':'.$st['cycle_start'].':'.$st['days_left'];
        if (mail_enqueue((string)$contacts[$id]['canonical_email'], $name, 'account_activity_reminder', $subject, $html, $key)) $sent++;
    }
    return $sent;
}

/* Returns the activity reminder subject and HTML from cycle figures and dates. */
function compensation_v2_activity_reminder_email(string $name, int $days, float $pv, float $pvRequired, float $need, string $activeUntil): array
{
    $until = email_date($activeUntil);
    $base = rtrim((string)app_url(), '/');
    $html = email_render([
        'heading' => $days.' days left in your activity cycle',
        'preheader' => 'Your activity cycle ends '.$until.'.',
        'greeting' => email_first_name($name),
        'blocks' => [
            eui_p('Your current activity cycle ends on <b>'.esc($until).'</b>.'),
            eui_p('So far this cycle you have <b>'.esc(number_format($pv, 0)).' of '.esc(number_format($pvRequired, 0)).' PV</b>. '
                .'Another '.esc(number_format($need, 0)).' PV from your own orders or your customers\' orders keeps you active.'),
            eui_p('You can see where you stand any time in your Business Center, and order from the '.eui_link('shop', $base.'/m/shop.php').'.'),
        ],
        'cta' => ['label' => 'Open the Business Center', 'url' => $base.'/m/business-login.php'],
        'signoff' => true,
        'kind' => 'transactional',
    ]);
    return ['Your Upward activity: '.$days.' days left', $html];
}


/* A partial payment of a deferred rank award and a partial recovery of a clawback (weekly close effects): the rest stays open. */
function comp_deferral_consume_tx(mysqli $db, string $deferralRef, float $amount, string $periodRef): void
{
    /* status first: MySQL applies a single-table SET list left to right, so a status written after the amount would read the
       NEW amount and close a half-paid deferral (audit 2026-10-18; tests/compensation_partial_effects_integration_test.php) */
    $d = $db->prepare("UPDATE m_comp_deferrals SET status=IF(remaining_amount-?<=0.004,'paid','open'),remaining_amount=GREATEST(0,remaining_amount-?),last_period_ref=? WHERE deferral_ref=? AND status='open'");
    $d->bind_param('ddss', $amount, $amount, $periodRef, $deferralRef);
    if (!$d->execute() || $d->affected_rows !== 1) throw new RuntimeException('effect_deferral_consume_failed');
}

function comp_clawback_recover_tx(mysqli $db, string $clawbackRef, float $amount): void
{
    /* status first, for the same reason: it must compare against what was recovered BEFORE this recovery */
    $c = $db->prepare("UPDATE m_comp_clawbacks SET status=IF(amount-(recovered+?)<=0.004,'recovered','open'),recovered=LEAST(amount,recovered+?) WHERE clawback_ref=? AND status='open'");
    $c->bind_param('dds', $amount, $amount, $clawbackRef);
    if (!$c->execute() || $c->affected_rows !== 1) throw new RuntimeException('effect_clawback_recover_failed');
}


/* Award amounts in whole cents. Normally each is rounded on its own; when that would take the week over the 40% limit
   (trimmed awards each rounding up), every award is floored to the cent and the cents left under the limit go to the
   largest remainders, ties by award reference, so the stored total never exceeds the limit and the result is the same
   on every recalculation. Returns [award_ref => amount]. */
function comp2_award_cents(array $awards, float $limit): array
{
    $exact = []; $rounded = [];
    foreach ($awards as $ref => $a) { $exact[$ref] = max(0.0, (float)$a['raw'] * (float)$a['factor']); $rounded[$ref] = compensation_money($exact[$ref]); }
    if (array_sum($rounded) <= $limit + 0.0000001) return $rounded;
    $floors = []; $rest = [];
    foreach ($exact as $ref => $x) { $c = (int)floor($x * 100 + 0.0000001); $floors[$ref] = $c; $rest[$ref] = $x * 100 - $c; }
    $left = (int)floor($limit * 100 + 0.0000001) - array_sum($floors);
    if ($left > 0) {
        $order = array_keys($rest);
        usort($order, static fn($a, $b) => ($rest[$b] <=> $rest[$a]) ?: strcmp((string)$a, (string)$b));
        foreach ($order as $ref) { if ($left <= 0 || $rest[$ref] <= 0.0000001) break; $floors[$ref]++; $left--; }
    }
    return array_map(static fn(int $c): float => round($c / 100, 2), $floors);
}

/* The first week the scheduler calculates: the week of $firstSale (the first sale since the cutover) once that week has
   ended, else the last completed week. */
function comp2_first_week(string $firstSale, int $now): array
{
    $ts = $firstSale !== '' ? strtotime($firstSale) : false;
    if ($ts !== false) {
        [$start, $end] = comp_week_bounds_containing($ts);
        if (strtotime($end) <= $now) return [$start, $end];
    }
    return comp_last_completed_week($now);
}
