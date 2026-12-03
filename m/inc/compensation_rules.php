<?php
declare(strict_types=1);

/*
 * Upward 40 Weekly (plan v4) — the rule set every weekly close runs on.
 *
 * All numbers are points (1 point = $1 of commission value = the payout country's
 * commission rate in local money). Defaults come from tools/plan_upward40_weekly_v4.json
 * and docs/BUILD-SPEC.md section 7. The owner edits every number in the Plan editor
 * (m/admin/plan-editor.php); a change is saved as a new plan version with a future
 * effective date and is activated only by a different admin. A close always runs on the
 * version in force when its week starts, so a calculated week never changes.
 */

const COMP_RULES_FAMILY = 'upward40';
const COMP_RULES_DEFAULT_VERSION = 'upward40-weekly-v4';
const COMP_STREAMS = [
    'customer' => 'Customer commission',
    'fast_start' => 'Fast Start',
    'mentorship' => 'Mentorship',
    'binary' => 'Team Binary',
    'unilevel' => 'Unilevel',
    'lifestyle' => 'Lifestyle Bonus',
    'leadership_match' => 'Leadership Match',
    'diamond_pool' => 'Diamond pool',
    'rank_award' => 'Rank award',
    'delivery_fee' => 'Stockist delivery fee',
    'clawback' => 'Refund clawback',
];

function comp_points(float $amount): float
{
    return round($amount + ($amount >= 0 ? 0.0000001 : -0.0000001), 2);
}

function comp_rules_default(): array
{
    $ranks = [
        // rank, name, LTV, STV, max-leg threshold, max-leg cap, own customers, binary weekly max, lifestyle %, lifestyle weekly cap, award
        [0, 'Brand Partner',              0,     0,     0,     0,     0, 4.5,    0.0,   0.0,    0],
        [1, 'Qualified Brand Partner',   20,    40,    20,    20,     0, 4.5,    0.0,   2.25,   0],
        [2, 'Star',                      60,   120,    60,    60,     0, 13.5,   0.045, 6.75,   36],
        [3, 'Manager',                  200,   400,   200,   200,     1, 45,     0.09,  22.5,   120],
        [4, 'Director',                 600,  1200,   600,   600,     1, 135,    0.135, 67.5,   360],
        [5, 'Executive',               1600,  3200,  1600,  1600,     2, 360,    0.18,  180,    960],
        [6, 'Diamond',                 4000,  8000,  4000,  4000,     2, 900,    0.21,  450,    2400],
        [7, 'Crown Diamond',          10000, 20000, 10000, 10000,     3, 2250,   0.225, 1125,   6000],
        [8, 'Upward Crown Ambassador', 24000, 50000, 25000, 25000,    3, 5625,   0.24,  2812.5, 15000],
    ];
    $rows = [];
    foreach ($ranks as [$rank, $name, $ltv, $stv, $thr, $cap, $customers, $binaryCap, $lifestyleRate, $lifestyleCap, $award]) {
        $rows[] = [
            'rank' => $rank, 'name' => $name, 'ltv' => (float)$ltv, 'stv' => (float)$stv,
            'max_leg_threshold' => (float)$thr, 'max_leg_cap' => (float)$cap, 'customers' => $customers,
            'binary_cap_weekly' => (float)$binaryCap, 'lifestyle_rate' => (float)$lifestyleRate,
            'lifestyle_cap_weekly' => (float)$lifestyleCap, 'award' => (float)$award,
        ];
    }
    return [
        'plan_family' => COMP_RULES_FAMILY,
        'name' => 'Upward 40 Weekly v4',
        'bottle_pv' => 25.0,
        'activity_pv' => 50.0,
        'cycle_days' => 28,
        'binary_tiers' => [['min_pv' => 50.0, 'rate' => 0.05], ['min_pv' => 100.0, 'rate' => 0.10]],
        'binary_leg_min' => 100.0,
        'binary_leg_window_weeks' => 4,
        'binary_carry_weeks' => 12,
        'customer_rate' => 0.20,
        'fast_start_rate' => 0.20,
        'mentorship_rates' => [0.20],
        'unilevel' => [
            ['min_rank' => 1, 'rate' => 0.10], ['min_rank' => 1, 'rate' => 0.10], ['min_rank' => 2, 'rate' => 0.07],
            ['min_rank' => 3, 'rate' => 0.05], ['min_rank' => 4, 'rate' => 0.05],
        ],
        'unilevel_compression' => false, /* the simulator pays fixed generations; compression is an editor option */
        'leadership_match' => [['min_rank' => 4, 'rate' => 0.10], ['min_rank' => 5, 'rate' => 0.05]],
        'ranks' => $rows,
        'rank_window_weeks' => 4,
        'rank_hold_weeks' => 12,
        'rank_pv_cap' => 100.0,
        'rank_pack_cap' => 50.0,
        'rank_customer_cycles' => 3,
        'award_installments' => 3,
        'award_installment_interval_weeks' => 4,
        'award_requires_rank_held' => true,
        'pool_rate' => 0.02,
        'pool_min_rank' => 6,
        'pool_min_qualifiers' => 3,
        'aggregate_cap' => 0.40,
        'aggregate_cap_basis' => 'sales',
        'compress_order' => ['pool', 'binary_top'],
        'compress_min_rank' => 4,
        'clawback_months' => 12,
    ];
}

/* Human labels for the simple (non-table) numbers, used by the Plan editor. */
function comp_rules_scalar_fields(): array
{
    return [
        'bottle_pv' => ['Points per bottle', 'points', 1, 1000],
        'activity_pv' => ['PV needed to be active each cycle (own + customers)', 'points', 0, 10000],
        'cycle_days' => ['Activity cycle length', 'days', 7, 90],
        'binary_leg_min' => ['Team Binary: each team needs at least', 'points over the window', 0, 100000],
        'binary_leg_window_weeks' => ['Team Binary leg-minimum window', 'weeks', 1, 26],
        'binary_carry_weeks' => ['Team Binary carry-forward expires after', 'weeks', 1, 104],
        'customer_rate' => ['Customer commission', 'rate (0.20 = 20%)', 0, 0.5],
        'fast_start_rate' => ['Fast Start (of pack PV)', 'rate', 0, 0.5],
        'rank_window_weeks' => ['Ranks are checked on the last', 'weeks', 1, 26],
        'rank_hold_weeks' => ['Promotion after qualifying this many weeks in a row', 'weeks', 1, 52],
        'rank_pv_cap' => ['Own PV counted toward rank, per cycle, at most', 'points', 0, 100000],
        'rank_pack_cap' => ['A pack counts toward rank at most', 'points', 0, 100000],
        'rank_customer_cycles' => ['"Own customers" = customers who ordered in the last', 'cycles', 1, 12],
        'award_installments' => ['Rank awards are paid in', 'installments', 1, 12],
        'award_installment_interval_weeks' => ['Weeks between rank-award installments', 'weeks', 1, 26],
        'pool_rate' => ['Diamond pool (of worldwide volume)', 'rate', 0, 0.10],
        'pool_min_rank' => ['Diamond pool shared by rank', 'and above', 1, 30],
        'pool_min_qualifiers' => ['Diamond pool paid only when at least', 'people qualify', 1, 1000],
        'aggregate_cap' => ['Total weekly pay never more than (40% rule)', 'rate of the week\'s sales', 0.05, 1.0],
        'compress_min_rank' => ['Binary trimmed under the 40% rule from rank', 'and above', 0, 30],
        'clawback_months' => ['Refund clawback taken from future earnings for', 'months', 1, 36],
    ];
}

function comp_rules_validate(array $rules): array
{
    $base = comp_rules_default();
    $num = static function (mixed $value, string $name, float $min, float $max): float {
        if (is_string($value)) $value = trim($value);
        if (!is_numeric($value)) throw new InvalidArgumentException($name.' must be a number.');
        $number = (float)$value;
        if (!is_finite($number) || $number < $min || $number > $max) {
            throw new InvalidArgumentException($name.' must be between '.$min.' and '.$max.'.');
        }
        return $number;
    };
    $int = static function (mixed $value, string $name, int $min, int $max) use ($num): int {
        $number = $num($value, $name, $min, $max);
        if (abs($number - round($number)) > 0.000001) throw new InvalidArgumentException($name.' must be a whole number.');
        return (int)round($number);
    };

    $out = ['plan_family' => COMP_RULES_FAMILY];
    $name = trim((string)($rules['name'] ?? $base['name']));
    if ($name === '' || mb_strlen($name) > 80) throw new InvalidArgumentException('Plan name must be 1-80 characters.');
    $out['name'] = $name;
    foreach (comp_rules_scalar_fields() as $key => [$label, , $min, $max]) {
        if (!array_key_exists($key, $rules)) throw new InvalidArgumentException('Missing plan rule: '.$label.'.');
        $isInt = in_array($key, ['cycle_days','binary_leg_window_weeks','binary_carry_weeks','rank_window_weeks','rank_hold_weeks','rank_customer_cycles','award_installments','award_installment_interval_weeks','pool_min_rank','pool_min_qualifiers','compress_min_rank','clawback_months'], true);
        $out[$key] = $isInt ? $int($rules[$key], $label, (int)$min, (int)$max) : $num($rules[$key], $label, (float)$min, (float)$max);
    }

    $tiers = $rules['binary_tiers'] ?? null;
    if (!is_array($tiers) || !$tiers || count($tiers) > 10) throw new InvalidArgumentException('Team Binary needs 1-10 PV tiers.');
    $out['binary_tiers'] = [];
    $lastMin = -1.0;
    foreach (array_values($tiers) as $index => $tier) {
        if (!is_array($tier)) throw new InvalidArgumentException('Invalid Team Binary tier.');
        $minPv = $num($tier['min_pv'] ?? null, 'Binary tier '.($index + 1).' PV', 0, 100000);
        if ($minPv <= $lastMin) throw new InvalidArgumentException('Team Binary tiers must rise in PV.');
        $lastMin = $minPv;
        $out['binary_tiers'][] = ['min_pv' => $minPv, 'rate' => $num($tier['rate'] ?? null, 'Binary tier '.($index + 1).' rate', 0, 0.5)];
    }

    $mentorship = $rules['mentorship_rates'] ?? null;
    if (!is_array($mentorship) || count($mentorship) > 5) throw new InvalidArgumentException('Mentorship takes 0-5 generations.');
    $out['mentorship_rates'] = [];
    foreach (array_values($mentorship) as $index => $rate) $out['mentorship_rates'][] = $num($rate, 'Mentorship generation '.($index + 1), 0, 1.0);

    $unilevel = $rules['unilevel'] ?? null;
    if (!is_array($unilevel) || count($unilevel) > 12) throw new InvalidArgumentException('Unilevel takes 0-12 generations.');
    $out['unilevel'] = [];
    foreach (array_values($unilevel) as $index => $gen) {
        if (!is_array($gen)) throw new InvalidArgumentException('Invalid unilevel generation.');
        $out['unilevel'][] = [
            'min_rank' => $int($gen['min_rank'] ?? null, 'Unilevel generation '.($index + 1).' rank', 0, 30),
            'rate' => $num($gen['rate'] ?? null, 'Unilevel generation '.($index + 1).' rate', 0, 0.5),
        ];
    }
    $out['unilevel_compression'] = !empty($rules['unilevel_compression']);

    $match = $rules['leadership_match'] ?? null;
    if (!is_array($match) || count($match) > 6) throw new InvalidArgumentException('Leadership Match takes 0-6 generations.');
    $out['leadership_match'] = [];
    foreach (array_values($match) as $index => $gen) {
        if (!is_array($gen)) throw new InvalidArgumentException('Invalid Leadership Match generation.');
        $out['leadership_match'][] = [
            'min_rank' => $int($gen['min_rank'] ?? null, 'Leadership Match generation '.($index + 1).' rank', 0, 30),
            'rate' => $num($gen['rate'] ?? null, 'Leadership Match generation '.($index + 1).' rate', 0, 0.5),
        ];
    }

    $ranks = $rules['ranks'] ?? null;
    if (!is_array($ranks) || count($ranks) < 2 || count($ranks) > 31) throw new InvalidArgumentException('The rank table needs 2-31 rows.');
    $out['ranks'] = [];
    foreach (array_values($ranks) as $index => $row) {
        if (!is_array($row)) throw new InvalidArgumentException('Invalid rank row.');
        $rankNo = $int($row['rank'] ?? $index, 'Rank number', 0, 30);
        if ($rankNo !== $index) throw new InvalidArgumentException('Ranks must be numbered 0, 1, 2 … in order.');
        $rankName = trim((string)($row['name'] ?? ''));
        if ($rankName === '' || mb_strlen($rankName) > 80) throw new InvalidArgumentException('Rank '.$index.' needs a name of 1-80 characters.');
        $label = 'Rank '.$index.' ('.$rankName.')';
        $out['ranks'][] = [
            'rank' => $rankNo,
            'name' => $rankName,
            'ltv' => $num($row['ltv'] ?? null, $label.' LTV', 0, 100000000),
            'stv' => $num($row['stv'] ?? null, $label.' STV', 0, 100000000),
            'max_leg_threshold' => $num($row['max_leg_threshold'] ?? null, $label.' max-leg threshold', 0, 100000000),
            'max_leg_cap' => $num($row['max_leg_cap'] ?? null, $label.' max-leg cap', 0, 100000000),
            'customers' => $int($row['customers'] ?? null, $label.' own customers', 0, 1000),
            'binary_cap_weekly' => $num($row['binary_cap_weekly'] ?? null, $label.' binary weekly max', 0, 10000000),
            'lifestyle_rate' => $num($row['lifestyle_rate'] ?? null, $label.' Lifestyle rate', 0, 0.5),
            'lifestyle_cap_weekly' => $num($row['lifestyle_cap_weekly'] ?? null, $label.' Lifestyle weekly cap', 0, 10000000),
            'award' => $num($row['award'] ?? null, $label.' rank award', 0, 10000000),
        ];
    }
    $maxRank = count($out['ranks']) - 1;
    foreach (['pool_min_rank', 'compress_min_rank'] as $key) {
        if ($out[$key] > $maxRank) throw new InvalidArgumentException(comp_rules_scalar_fields()[$key][0].' is above the highest rank.');
    }
    foreach (array_merge($out['unilevel'], $out['leadership_match']) as $gen) {
        if ($gen['min_rank'] > $maxRank) throw new InvalidArgumentException('A generation unlocks at a rank that does not exist.');
    }

    $out['award_requires_rank_held'] = !empty($rules['award_requires_rank_held']);
    $basis = (string)($rules['aggregate_cap_basis'] ?? 'sales');
    if (!in_array($basis, ['sales', 'cv'], true)) throw new InvalidArgumentException('The 40% rule basis must be sales or cv.');
    $out['aggregate_cap_basis'] = $basis;
    $order = $rules['compress_order'] ?? [];
    if (!is_array($order)) throw new InvalidArgumentException('Invalid trim order.');
    $out['compress_order'] = [];
    foreach ($order as $stream) {
        $stream = (string)$stream;
        if (!in_array($stream, ['pool', 'binary_top'], true) || in_array($stream, $out['compress_order'], true)) {
            throw new InvalidArgumentException('The trim order may list pool and binary_top once each.');
        }
        $out['compress_order'][] = $stream;
    }

    /* Fixed key order so the stored JSON and its digest are canonical. */
    $ordered = [];
    foreach (array_keys($base) as $key) $ordered[$key] = $out[$key];
    return $ordered;
}

function comp_rules_canonical(array $rules): string
{
    return json_encode(comp_rules_validate($rules), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

/* The version in force for a week starting at $startsAt. Stored versions from the
 * earlier plan format are ignored (they cannot run this engine). A stored version whose
 * digest does not match fails closed: the close refuses to run. */
function comp_rules_for_period(mysqli $db, string $startsAt): array
{
    $rules = comp_rules_default();
    $rules['version'] = COMP_RULES_DEFAULT_VERSION;
    $stmt = $db->prepare("SELECT plan_version,rules_json,rules_sha256 FROM m_compensation_plan_versions WHERE status='active' AND effective_from<=? ORDER BY effective_from DESC,id DESC LIMIT 20");
    if (!$stmt) return $rules;
    $stmt->bind_param('s', $startsAt);
    if (!$stmt->execute()) return $rules;
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $decoded = json_decode((string)$row['rules_json'], true);
        if (!is_array($decoded) || ($decoded['plan_family'] ?? '') !== COMP_RULES_FAMILY) continue;
        $validated = comp_rules_validate($decoded);
        $canonical = json_encode($validated, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (!hash_equals((string)$row['rules_sha256'], hash('sha256', $canonical))) throw new RuntimeException('compensation_plan_digest_mismatch');
        $validated['version'] = (string)$row['plan_version'];
        return $validated;
    }
    return $rules;
}

function comp_rules_current(mysqli $db): array
{
    return comp_rules_for_period($db, date('Y-m-d H:i:s'));
}

function comp_rank_row(array $rules, int $rank): array
{
    $ranks = $rules['ranks'];
    $rank = max(0, min(count($ranks) - 1, $rank));
    return $ranks[$rank];
}

function comp_rank_name(array $rules, int $rank): string
{
    return (string)comp_rank_row($rules, $rank)['name'];
}

function comp_binary_rate(array $rules, float $pv): float
{
    $rate = 0.0;
    foreach ($rules['binary_tiers'] as $tier) if ($pv + 0.0000001 >= (float)$tier['min_pv']) $rate = (float)$tier['rate'];
    return $rate;
}

/* Rank qualified on window volumes: the simulator's rank_for() plus the own-customer rule. */
function comp_rank_qualified(array $rules, float $ltv, float $team, float $maxLeg, int $customers): int
{
    $qualified = 0;
    foreach ($rules['ranks'] as $row) {
        if ((int)$row['rank'] === 0) continue;
        $stv = $maxLeg >= (float)$row['max_leg_threshold'] && (float)$row['max_leg_threshold'] > 0
            ? $team - ($maxLeg - (float)$row['max_leg_cap'])
            : $team;
        if ($ltv + 0.0000001 >= (float)$row['ltv'] && $stv + 0.0000001 >= (float)$row['stv']) $qualified = (int)$row['rank'];
    }
    while ($qualified > 0 && (int)comp_rank_row($rules, $qualified)['customers'] > $customers) $qualified--;
    return $qualified;
}

/* STV for a rank row: sponsor-team volume with the biggest leg counted at most the cap. */
function comp_rank_stv(array $row, float $team, float $maxLeg): float
{
    $thr = (float)$row['max_leg_threshold'];
    return $thr > 0 && $maxLeg >= $thr ? $team - ($maxLeg - (float)$row['max_leg_cap']) : $team;
}

/* Plan versions: drafts need a future effective time; a different admin activates them. */
function comp_plan_create_draft(mysqli $db, string $version, string $effectiveFrom, array $rules, string $operator): array
{
    $version = substr(trim($version), 0, 80);
    $operator = substr(trim($operator), 0, 110);
    $timestamp = strtotime($effectiveFrom);
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,79}$/', $version)) return [false, 'Use a 3-80 character plan version (letters, numbers, dot, dash, underscore).'];
    if ($operator === '') return [false, 'A named operator is required.'];
    if ($timestamp === false || $timestamp < time() + 3600) return [false, 'The effective time must be at least one hour in the future.'];
    try {
        $canonical = comp_rules_canonical($rules);
    } catch (Throwable $error) {
        return [false, 'Plan rules are invalid: '.$error->getMessage()];
    }
    $effective = date('Y-m-d H:i:s', $timestamp);
    $digest = hash('sha256', $canonical);
    $stmt = $db->prepare("INSERT INTO m_compensation_plan_versions (plan_version,effective_from,status,rules_json,rules_sha256,created_by) VALUES (?,?,'draft',?,?,?)");
    if (!$stmt) return [false, 'Plan storage is unavailable.'];
    $stmt->bind_param('sssss', $version, $effective, $canonical, $digest, $operator);
    if (!$stmt->execute()) return [false, $stmt->errno === 1062 ? 'That plan version already exists.' : 'The plan draft could not be saved.'];
    return [true, $version];
}

function comp_plan_decide(mysqli $db, int $id, string $operator, string $decision): array
{
    $operator = substr(trim($operator), 0, 110);
    if ($id <= 0 || $operator === '' || !in_array($decision, ['approve', 'reject'], true)) return [false, 'Invalid plan action.'];
    if (!$db->begin_transaction()) return [false, 'Could not start the plan decision.'];
    try {
        $stmt = $db->prepare('SELECT status,created_by,effective_from,rules_json,rules_sha256 FROM m_compensation_plan_versions WHERE id=? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) throw new RuntimeException('Plan lookup failed.');
        $plan = $stmt->get_result()->fetch_assoc();
        if (!$plan || (string)$plan['status'] !== 'draft') throw new RuntimeException('Only a draft plan can be decided.');
        if (hash_equals((string)$plan['created_by'], $operator)) throw new RuntimeException('A different admin must decide this plan version.');
        if ($decision === 'approve') {
            if (strtotime((string)$plan['effective_from']) < time() + 300) throw new RuntimeException('The effective time has passed; save a new draft.');
            $decoded = json_decode((string)$plan['rules_json'], true);
            if (!is_array($decoded)) throw new RuntimeException('Stored plan rules are unreadable.');
            $canonical = comp_rules_canonical($decoded);
            if (!hash_equals((string)$plan['rules_sha256'], hash('sha256', $canonical))) throw new RuntimeException('Stored plan digest does not match.');
            $update = $db->prepare("UPDATE m_compensation_plan_versions SET status='active',approved_by=?,approved_at=NOW() WHERE id=? AND status='draft'");
        } else {
            $update = $db->prepare("UPDATE m_compensation_plan_versions SET status='rejected',approved_by=?,retired_at=NOW() WHERE id=? AND status='draft'");
        }
        $update->bind_param('si', $operator, $id);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('Plan decision could not be saved.');
        $db->commit();
        return [true, $decision === 'approve' ? 'Plan version activated for its effective date.' : 'Plan draft rejected.'];
    } catch (Throwable $error) {
        $db->rollback();
        return [false, $error->getMessage()];
    }
}

/* The Fast Start cutover: nobody enrolled before it creates Fast Start or Mentorship pay. */
function comp_cutover_date(): string
{
    $value = function_exists('setting') ? trim((string)setting('comp.cutover_date', '')) : '';
    $ts = $value === '' ? false : strtotime($value);
    return $ts === false ? '' : date('Y-m-d H:i:s', $ts);
}

/* Weeks run Monday 00:00 to Monday 00:00, US Central time, converted to the app clock. */
function comp_week_bounds_containing(int $timestamp): array
{
    $tz = new DateTimeZone('America/Chicago');
    $local = (new DateTimeImmutable('@'.$timestamp))->setTimezone($tz);
    $start = $local->modify('monday this week')->setTime(0, 0, 0);
    if ($start > $local) $start = $start->modify('-7 days');
    $end = $start->modify('+7 days');
    $app = new DateTimeZone(date_default_timezone_get());
    return [$start->setTimezone($app)->format('Y-m-d H:i:s'), $end->setTimezone($app)->format('Y-m-d H:i:s')];
}

function comp_last_completed_week(?int $now = null): array
{
    $now ??= time();
    [$start] = comp_week_bounds_containing($now);
    return comp_week_bounds_containing(strtotime($start) - 3600);
}
