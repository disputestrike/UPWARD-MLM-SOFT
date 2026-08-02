<?php
declare(strict_types=1);

/*
 * Upward compensation plan calculator.
 *
 * This module preserves the rules evidenced by the original production
 * commission code and historical ledger while removing database writes,
 * random invoice numbers, hard-coded member exceptions, and public cron side
 * effects.  It is intentionally pure: callers calculate an award first, then
 * a separate transactional ledger service posts the approved result.
 */

const UPWARD_COMPENSATION_PLAN_VERSION = 'original-plan-modernized-2026-08-v1';

function compensation_money(float $amount): float
{
    return round($amount + 0.0000001, 2);
}
function compensation_plan_rules(): array
{
    return [
        'version' => UPWARD_COMPENSATION_PLAN_VERSION,
        'fast_start_rate' => 0.2223,
        'fast_mentorship_rates' => [1 => 0.20, 2 => 0.10, 3 => 0.05],
        'retail_rate' => 0.20,
        'binary_personal_volume_rates' => [
            ['min' => 25.0, 'max' => 49.999999, 'rate' => 0.04],
            ['min' => 50.0, 'max' => 99.999999, 'rate' => 0.06],
            ['min' => 100.0, 'max' => 199.999999, 'rate' => 0.10],
            ['min' => 200.0, 'max' => null, 'rate' => 0.14],
        ],
        'binary_caps' => [
            0 => 250.0,
            1 => 250.0,
            2 => 1000.0,
            3 => 1500.0,
            4 => 2000.0,
            5 => 3000.0,
            6 => 4000.0,
            7 => 6000.0,
            8 => 8000.0,
            9 => 12500.0,
            10 => 25000.0,
            11 => null,
            12 => null,
            13 => null,
            14 => null,
        ],
        'unilevel' => [
            1 => ['minimum_rank' => 3, 'rate' => 0.05],
            2 => ['minimum_rank' => 4, 'rate' => 0.05],
            3 => ['minimum_rank' => 5, 'rate' => 0.07],
            4 => ['minimum_rank' => 6, 'rate' => 0.05],
            5 => ['minimum_rank' => 7, 'rate' => 0.05],
            6 => ['minimum_rank' => 8, 'rate' => 0.05],
            7 => ['minimum_rank' => 9, 'rate' => 0.05],
            8 => ['minimum_rank' => 10, 'rate' => 0.05],
            9 => ['minimum_rank' => 11, 'rate' => 0.05],
            10 => ['minimum_rank' => 12, 'rate' => 0.05],
        ],
        'leadership_match' => [
            1 => ['minimum_rank' => 5, 'rate' => 0.10],
            2 => ['minimum_rank' => 9, 'rate' => 0.05],
        ],
        'rank_awards' => [
            2 => ['name' => 'Star', 'amount' => 25.0],
            3 => ['name' => 'Star Maker', 'amount' => 50.0],
            4 => ['name' => 'Manager', 'amount' => 100.0],
            5 => ['name' => 'Senior Manager', 'amount' => 250.0],
            6 => ['name' => 'Director', 'amount' => 1000.0],
            7 => ['name' => 'Senior Director', 'amount' => 1250.0],
            8 => ['name' => 'Executive', 'amount' => 2000.0],
            9 => ['name' => 'Senior Executive', 'amount' => 3000.0],
            10 => ['name' => 'Diamond', 'amount' => 6000.0],
            11 => ['name' => 'Blue Diamond', 'amount' => 10000.0],
            12 => ['name' => 'Black Diamond', 'amount' => 15000.0],
            13 => ['name' => 'Crown Diamond', 'amount' => 30000.0],
            14 => ['name' => 'Upward Crown Ambassador', 'amount' => 60000.0],
        ],
        'global_leadership_pool_rate' => 0.02,
        'global_leadership_weights' => [10 => 1, 11 => 2, 12 => 4, 13 => 6, 14 => 10],
    ];
}

function compensation_fast_start(float $commissionableVolume): float
{
    if ($commissionableVolume <= 0) return 0.0;
    return compensation_money($commissionableVolume * compensation_plan_rules()['fast_start_rate']);
}

function compensation_fast_mentorship(float $fastStartAward): array
{
    $awards = [];
    foreach (compensation_plan_rules()['fast_mentorship_rates'] as $level => $rate) {
        $awards[$level] = $fastStartAward > 0
            ? compensation_money($fastStartAward * $rate)
            : 0.0;
    }
    return $awards;
}

function compensation_retail(float $netMerchandiseSales): float
{
    if ($netMerchandiseSales <= 0) return 0.0;
    return compensation_money($netMerchandiseSales * compensation_plan_rules()['retail_rate']);
}

function compensation_binary_rate(float $personalVolume): float
{
    foreach (compensation_plan_rules()['binary_personal_volume_rates'] as $tier) {
        if ($personalVolume < $tier['min']) continue;
        if ($tier['max'] !== null && $personalVolume > $tier['max']) continue;
        return (float)$tier['rate'];
    }
    return 0.0;
}

function compensation_binary_cap(int $rank): ?float
{
    $caps = compensation_plan_rules()['binary_caps'];
    return array_key_exists($rank, $caps) ? $caps[$rank] : 0.0;
}

function compensation_binary(array $input): array
{
    $left = max(0.0, (float)($input['left_volume'] ?? 0));
    $right = max(0.0, (float)($input['right_volume'] ?? 0));
    $personal = max(0.0, (float)($input['personal_volume'] ?? 0));
    $rank = max(0, min(14, (int)($input['rank'] ?? 0)));
    $hasLeft = !empty($input['has_active_left_direct']);
    $hasRight = !empty($input['has_active_right_direct']);
    $qualified = $left >= 250.0 && $right >= 250.0 && $hasLeft && $hasRight;
    $rate = array_key_exists('rate_override', $input)
        ? max(0.0, min(0.50, (float)$input['rate_override']))
        : compensation_binary_rate($personal);

    if (!$qualified || $rate <= 0) {
        return [
            'qualified' => false,
            'matched_volume' => 0.0,
            'rate' => $rate,
            'gross' => 0.0,
            'award' => 0.0,
            'capped' => false,
            'left_carry' => compensation_money($left),
            'right_carry' => compensation_money($right),
        ];
    }

    $matched = min($left, $right);
    $gross = compensation_money($matched * $rate);
    $cap = compensation_binary_cap($rank);
    $award = $cap === null ? $gross : min($gross, $cap);

    return [
        'qualified' => true,
        'matched_volume' => compensation_money($matched),
        'rate' => $rate,
        'gross' => $gross,
        'award' => compensation_money($award),
        'capped' => $cap !== null && $gross > $cap,
        'left_carry' => compensation_money($left - $matched),
        'right_carry' => compensation_money($right - $matched),
    ];
}

function compensation_unilevel(float $volume, int $level, int $rank): array
{
    $rule = compensation_plan_rules()['unilevel'][$level] ?? null;
    $qualified = $rule !== null && $rank >= (int)$rule['minimum_rank'] && $volume > 0;
    $rate = $rule === null ? 0.0 : (float)$rule['rate'];
    return [
        'qualified' => $qualified,
        'rate' => $rate,
        'award' => $qualified ? compensation_money($volume * $rate) : 0.0,
    ];
}

function compensation_leadership_match(float $sourceAward, int $uplineLevel, int $uplineRank): array
{
    $rule = compensation_plan_rules()['leadership_match'][$uplineLevel] ?? null;
    $qualified = $rule !== null && $uplineRank >= (int)$rule['minimum_rank'] && $sourceAward > 0;
    $rate = $rule === null ? 0.0 : (float)$rule['rate'];
    return [
        'qualified' => $qualified,
        'rate' => $rate,
        'award' => $qualified ? compensation_money($sourceAward * $rate) : 0.0,
    ];
}

function compensation_rank_award(int $rank): array
{
    $award = compensation_plan_rules()['rank_awards'][$rank] ?? null;
    return $award === null
        ? ['qualified' => false, 'rank' => $rank, 'name' => '', 'award' => 0.0]
        : ['qualified' => true, 'rank' => $rank, 'name' => $award['name'], 'award' => (float)$award['amount']];
}

/* Allocate the two-percent monthly pool by rank shares and reconcile every
 * cent. $qualifiedRanks is rank_id => number of qualified members. */
function compensation_global_leadership_pool(float $businessVolume, array $qualifiedRanks): array
{
    $rules = compensation_plan_rules();
    $poolCents = (int)round(max(0.0, $businessVolume) * $rules['global_leadership_pool_rate'] * 100);
    $units = 0;
    foreach ($rules['global_leadership_weights'] as $rank => $weight) {
        $units += max(0, (int)($qualifiedRanks[$rank] ?? 0)) * $weight;
    }
    if ($poolCents <= 0 || $units <= 0) return ['pool' => 0.0, 'unit_value' => 0.0, 'by_rank' => []];

    $byRank = [];
    $allocated = 0;
    $eligibleRanks = [];
    foreach ($rules['global_leadership_weights'] as $rank => $weight) {
        $count = max(0, (int)($qualifiedRanks[$rank] ?? 0));
        if ($count > 0) $eligibleRanks[] = $rank;
    }
    foreach ($eligibleRanks as $index => $rank) {
        $count = (int)$qualifiedRanks[$rank];
        $rankUnits = $count * $rules['global_leadership_weights'][$rank];
        $isLast = $index === count($eligibleRanks) - 1;
        $rankCents = $isLast
            ? $poolCents - $allocated
            : (int)round($poolCents * $rankUnits / $units);
        $allocated += $rankCents;
        $byRank[$rank] = [
            'members' => $count,
            'weight_per_member' => $rules['global_leadership_weights'][$rank],
            'rank_total' => $rankCents / 100,
            'per_member' => compensation_money(($rankCents / 100) / $count),
        ];
    }

    return [
        'pool' => $poolCents / 100,
        'unit_value' => compensation_money(($poolCents / 100) / $units),
        'by_rank' => $byRank,
    ];
}
