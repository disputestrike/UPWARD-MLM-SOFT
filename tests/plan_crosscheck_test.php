<?php
declare(strict_types=1);

/*
 * The PHP engine against the approved plan and the plan simulator (BUILD-SPEC 5 ENGINE item 9).
 * 1. The engine's built-in plan equals tools/plan_upward40_weekly_v4.json, number by number.
 * 2. Rank qualification and binary rates give the simulator's answers on a grid of inputs
 *    (tests/fixtures/sim_crosscheck.json, written by tools/sim_crosscheck_fixture.py).
 * No database needed.
 */
require_once __DIR__.'/../m/inc/compensation_rules.php';

$failures = 0;
function crosscheck(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    if ($ok) { echo "PASS - {$name}\n"; return; }
    $failures++;
    echo "FAIL - {$name}".($detail !== '' ? " ({$detail})" : '')."\n";
}
function near(float $a, float $b): bool { return abs($a - $b) < 0.005; }

$plan = json_decode((string)file_get_contents(__DIR__.'/../tools/plan_upward40_weekly_v4.json'), true);
$fixture = json_decode((string)file_get_contents(__DIR__.'/fixtures/sim_crosscheck.json'), true);
/* Validation needs mbstring (always in the production image; some local PHP builds lack it). */
$rules = function_exists('mb_strlen') ? comp_rules_validate(comp_rules_default()) : comp_rules_default();
$byRank = [];
foreach ($rules['ranks'] as $row) $byRank[(int)$row['rank']] = $row;

crosscheck('plan file and simulator fixture load', is_array($plan) && is_array($fixture) && count($fixture['ranks'] ?? []) > 1000);

/* 1. Built-in plan equals the approved plan file. */
crosscheck('Fast Start rate', near($rules['fast_start_rate'], (float)$plan['fast_start_rate']));
crosscheck('Mentorship rates', array_map('floatval', $rules['mentorship_rates']) == array_map('floatval', $plan['mentorship_rates']));
crosscheck('customer commission = plan retail rate', near($rules['customer_rate'], (float)$plan['retail_rate']));
crosscheck('activity PV per cycle', near($rules['activity_pv'], (float)$plan['active_min_pv']));
crosscheck('binary tiers', array_map(static fn($t) => [(float)$t['min_pv'], (float)$t['rate']], $rules['binary_tiers']) == array_map(static fn($t) => [(float)$t[0], (float)$t[1]], $plan['binary_tiers']));
crosscheck('binary leg minimum', near($rules['binary_leg_min'], (float)$plan['binary_leg_min']));
$caps = true; foreach ($plan['binary_caps_weekly'] as $rank => $cap) $caps = $caps && near((float)$byRank[(int)$rank]['binary_cap_weekly'], (float)$cap);
crosscheck('binary weekly max by rank', $caps);
crosscheck('unilevel generations and unlock ranks', array_map(static fn($g) => [(int)$g['min_rank'], (float)$g['rate']], $rules['unilevel']) == array_map(static fn($g) => [(int)$g[0], (float)$g[1]], $plan['unilevel']));
crosscheck('unilevel pays fixed generations by default, like the simulator', empty($rules['unilevel_compression']));
crosscheck('Leadership Match', array_map(static fn($g) => [(int)$g['min_rank'], (float)$g['rate']], $rules['leadership_match']) == array_map(static fn($g) => [(int)$g[0], (float)$g[1]], $plan['leadership_match']));
$ladder = true;
foreach ($plan['rank_ladder'] as [$rank, $name, $ltv, $stv, $thr, $cap]) {
    $row = $byRank[(int)$rank] ?? null;
    $ladder = $ladder && $row && $row['name'] === $name && near($row['ltv'], $ltv) && near($row['stv'], $stv) && near($row['max_leg_threshold'], $thr) && near($row['max_leg_cap'], $cap);
}
crosscheck('rank ladder (names, LTV, STV, max-leg rule)', $ladder && count($plan['rank_ladder']) === count($rules['ranks']) - 1);
$customers = true; foreach ($plan['rank_customer_req'] as $rank => $need) $customers = $customers && (int)$byRank[(int)$rank]['customers'] === (int)$need;
crosscheck('own customers required by rank', $customers);
$awards = true; foreach ($plan['rank_awards'] as $rank => $award) $awards = $awards && near((float)$byRank[(int)$rank]['award'], (float)$award);
crosscheck('rank awards', $awards);
crosscheck('rank awards paid in 3 instalments', count(array_unique(array_values($plan['rank_award_installments']))) === 1 && (int)$rules['award_installments'] === (int)array_values($plan['rank_award_installments'])[0]);
$life = true; foreach ($plan['team_bonus_rates'] as $rank => $rate) $life = $life && near((float)$byRank[(int)$rank]['lifestyle_rate'], (float)$rate);
foreach ($plan['team_bonus_caps_weekly'] as $rank => $cap) $life = $life && near((float)$byRank[(int)$rank]['lifestyle_cap_weekly'], (float)$cap);
crosscheck('Lifestyle Bonus rates and weekly caps', $life);
crosscheck('rank PV caps (own 100, pack 50)', near($rules['rank_pv_cap'], (float)$plan['rank_pv_cap']) && near($rules['rank_pack_cap'], (float)$plan['rank_pack_cap']));
crosscheck('Diamond pool', near($rules['pool_rate'], (float)$plan['pool_rate']) && (int)$rules['pool_min_rank'] === (int)$plan['pool_min_rank'] && (int)$rules['pool_min_qualifiers'] === (int)$plan['pool_min_qualifiers']);
crosscheck('40% rule trim order', $rules['compress_order'] === $plan['compress_order'] && (int)$rules['compress_min_rank'] === (int)$plan['compress_min_rank']);
crosscheck('40% rule on sales (= 0.56 of CV at the plan price mix)', near($rules['aggregate_cap'], 0.40) && $rules['aggregate_cap_basis'] === 'sales' && near((float)$plan['aggregate_cap_all'], 0.56));

/* 2. Same answers as the simulator. */
$rankMismatch = [];
foreach ($fixture['ranks'] as [$lesser, $team, $maxleg, $expected]) {
    $got = comp_rank_qualified($rules, (float)$lesser, (float)$team, (float)$maxleg, 99);
    if ($got !== (int)$expected) $rankMismatch[] = "{$lesser}/{$team}/{$maxleg}: sim {$expected}, php {$got}";
}
crosscheck('rank qualification matches the simulator on '.count($fixture['ranks']).' cases', !$rankMismatch, implode('; ', array_slice($rankMismatch, 0, 5)));
$rateMismatch = [];
foreach ($fixture['binary_rates'] as [$pv, $expected]) {
    $got = comp_binary_rate($rules, (float)$pv);
    if (!near($got, (float)$expected)) $rateMismatch[] = "{$pv}: sim {$expected}, php {$got}";
}
crosscheck('binary rate matches the simulator on '.count($fixture['binary_rates']).' cases', !$rateMismatch, implode('; ', $rateMismatch));

echo $failures === 0 ? "\nPLAN CROSS-CHECK PASS\n" : "\n{$failures} PLAN CROSS-CHECK FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
