<?php
declare(strict_types=1);

/*
 * The Upward Reward Plan (approved 17 December 2026): the rules the new pay engine (m/inc/plan_engine.php) runs on.
 *
 * Its own plan family, so nothing here touches the v4 rule versions or their stored fingerprints
 * (m/inc/compensation_rules.php). Every amount is in US dollars, every point is a plan point (25 a bottle).
 * The numbers are the final plan document's tables ("Upward Reward Plan: the approved plan", rev 166) and its
 * "Exact rules for the builder". plan_engine_rules_fingerprint() is stored with every week the engine works out,
 * so a week can always be re-run on the rules it was worked out on.
 *
 * Ranks are numbered 0 (no rank) to 8 (Upward Crown Ambassador). 2 is Star and 8 is Ambassador, as in v4.
 */

const PLAN_ENGINE_FAMILY = 'upward-reward-v5';
const PLAN_ENGINE_VERSION = 'upward-reward-v5-2026-12-17';
/* Ways of earning. The first four are never cut by the weekly cap. */
const PLAN_ENGINE_WAYS = [
    'FS' => 'Fast Start',
    'Mentorship' => 'Mentorship',
    'Retail' => 'Retail profit',
    'CustBonus' => 'Customer bonus',
    'Binary' => 'Team binary',
    'Unilevel' => 'Unilevel',
    'Match' => 'Leadership match',
    'Rank' => 'Rank award',
    'Superstar' => 'Superstar',
    'Lifestyle' => 'Lifestyle',
    'Pool' => 'Leadership pool',
];

function plan_engine_rules_default(): array
{
    return [
        'plan_family' => PLAN_ENGINE_FAMILY,
        'version' => PLAN_ENGINE_VERSION,
        /* The week: Monday 11 pm Lagos (22:00 UTC all year, no clock change) to the next Monday 11 pm. */
        'close_weekday' => 1,
        'close_time_utc' => '22:00:00',
        'lagos_utc_offset_hours' => 1,
        /* Own points: bought in the last 4 closes (28 days). 25 = binary at 4% and carry kept; 50 = active for
           everything; 100 = binary at 10%. */
        'own_points_closes' => 4,
        'binary_rates' => [[100, 10], [50, 6], [25, 4]],
        'active_points' => 50,
        'carry_points' => 25,
        'carry_closes' => 16,
        'binary_leg_minimum' => 250,
        /* A pack's points count half toward binary pay and in full toward rank and the 250 a side.
           A customer order: half its points are the partner's own, a fifth go up the binary tree, none up the
           enrollment line. */
        'pack_binary_share' => [1, 2],
        'customer_own_share' => [1, 2],
        'customer_binary_share' => [1, 5],
        /* Pay per point: Fast Start 20% of a pack's points in dollars, to the buyer's enroller ($5 a bottle);
           mentorship 20% of that, to the enroller's enroller ($1 a bottle); retail profit $6 a bottle of 25 points
           to the partner whose customer ordered. */
        'fast_start_per_point' => [1, 5],
        'mentorship_share' => [1, 5],
        'retail_per_point' => [6, 25],
        'sales_floor_per_point' => [30, 25],
        /* The Starter (1 bottle) and the Personal (2 bottles) are first packs only; a Standard or Premium can be bought
           again and pays Fast Start again. */
        'first_pack_only_points' => [25, 50],
        /* The 28-day hold for a free sign-up: day 28 counts (Lagos date). Mentorship is held the same way. */
        'hold_days' => 28,
        'hold_mentorship' => true,
        /* Ranks: [rank, name, smaller side, enrollment line, most the biggest leg adds, binary weekly maximum]. */
        'ranks' => [
            [0, 'No rank yet', 0, 0, 0, 250],
            [1, 'Brand Partner', 250, 250, 250, 250],
            [2, 'Star', 500, 1000, 500, 1000],
            [3, 'Manager', 3000, 4000, 3000, 2000],
            [4, 'Director', 7500, 10500, 7000, 4000],
            [5, 'Executive', 15000, 20000, 13000, 8000],
            [6, 'Diamond', 30000, 50000, 20000, 25000],
            [7, 'Crown Diamond', 50000, 300000, 50000, 30000],
            [8, 'Upward Crown Ambassador', 50000, 500000, 125000, 50000],
        ],
        /* Unilevel: generation => [rank needed, percent]. One line per generation per week, rounded once. */
        'unilevel' => [1 => [2, 5], 2 => [3, 5], 3 => [4, 7], 4 => [4, 5], 5 => [6, 5], 6 => [6, 5], 7 => [7, 5]],
        /* Leadership match on the unilevel of personal enrollees: level => [rank needed, percent]. */
        'match' => [1 => [4, 10], 2 => [6, 5]],
        /* Awards: paid once at the first active close at the rank. Diamond and up in two halves. */
        'awards' => [2 => 25, 3 => 100, 4 => 1000, 5 => 2000],
        'award_halves' => [6 => 3000, 7 => 15000, 8 => 30000],
        'superstar_ranks' => [2, 3],
        'superstar_closes' => 4,
        /* Lifestyle a month: rank => [amount, most a calendar year]. */
        'lifestyle' => [3 => [100, 6], 4 => [250, 12], 5 => [500, 12], 6 => [1000, 12], 7 => [2500, 12], 8 => [5000, 12]],
        /* Leadership pool: 2% of the week's points (customer orders left out), split by shares. */
        'pool_points_per_dollar' => 50,
        'pool_shares' => [6 => 1, 7 => 6, 8 => 10],
        /* Customer bonus on repeat customers' points in the month, worked out every week: [points from, percent]. */
        'customer_bonus' => [[200, 15], [100, 10], [0, 5]],
        /* The weekly cap: 45% of the week's sales. The first four ways are never cut; awards cut are owed. */
        'cap_percent' => 45,
        'never_cut' => ['FS', 'Mentorship', 'Retail', 'CustBonus'],
        'owed_when_cut' => ['Rank', 'Superstar', 'Lifestyle'],
        /* A partner whose own country's plan is off is not paid; the points under them still pass up. */
        'pay_partners_in_off_countries' => false,
    ];
}

/* The same rules give the same fingerprint whatever order their keys come back in (a MySQL JSON column sorts them). */
function plan_engine_rules_canonical(mixed $v): mixed
{
    if (!is_array($v)) return $v;
    if (!array_is_list($v)) ksort($v, SORT_STRING);
    return array_map('plan_engine_rules_canonical', $v);
}

function plan_engine_rules_fingerprint(array $rules): string
{
    return hash('sha256', (string)json_encode(plan_engine_rules_canonical($rules), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

/*
 * Which engine pays the week, from the admin setting comp.engine:
 *   v4     the current engine pays (the default, and the answer for anything not listed below);
 *   shadow the current engine pays and the new one works out the same weeks beside it, for comparison only;
 *   live   the new engine pays.
 * Nothing pays at all while COMMISSIONS_ENABLED is off, whatever this says.
 */
const PLAN_ENGINE_MODES = ['v4', 'shadow', 'live'];

function plan_engine_mode(): string
{
    $value = function_exists('setting') ? setting('comp.engine', 'v4') : 'v4';
    return is_string($value) && in_array($value, PLAN_ENGINE_MODES, true) ? $value : 'v4';
}
