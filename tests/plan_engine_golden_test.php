<?php
declare(strict_types=1);

/*
 * The new pay engine (m/inc/plan_engine.php) against the plan's simulator, to the cent.
 *
 * Each fixture in tests/fixtures/plan_engine/*.json.gz is one simulated business, written by
 * upward-plans/reward-plan-v5/engine/golden/export_golden.py: the team, every order in time order, and the pay the
 * simulator worked out for every (week, partner, way of earning) under the approved rules (config kBEST).
 *   expected_final = the approved rules as the plan document writes them (the reference engine with mentorship held
 *                    28 days for a free sign-up, and Lifestyle and the pool judged on the rank reached at an earlier
 *                    active close);
 *   expected_sim   = the simulator itself, which does not hold mentorship.
 * The engine must equal expected_final with the plan's rules, and expected_sim with mentorship holding switched off.
 * Every cell is compared, not only the totals. No database needed.
 *
 * A fixture may also hold {"teams": [...]}: random_teams.json.gz has 60 small random businesses (free sign-ups who join
 * late, people who stop buying, customers, very large orders, capped weeks) written by fuzz_golden.py, where
 * expected_sim is the reference engine with mentorship not held.
 *
 * The repo carries 9 of the 13 simulated businesses (W1 is the one where the cap cuts every week). PLAN_ENGINE_GOLDEN_DIR=<dir>
 * runs the fixtures in another folder: the full set of 13 lives in upward-plans/reward-plan-v5/engine/golden/out, and
 * all 13 plus 1,000 random businesses passed on 17 December 2026.
 */
require_once __DIR__.'/../m/inc/plan_engine.php';

$failures = 0;
function golden_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    if ($ok) { echo "PASS - {$name}\n"; return; }
    $failures++;
    echo "FAIL - {$name}".($detail !== '' ? " ({$detail})" : '')."\n";
}

/* Turn a fixture into weekly inputs: orders on the Tuesday of their week, sign-ups on that Tuesday too. */
function golden_weeks(array $fx): array
{
    $first = plan_engine_ts($fx['first_close']);
    $closeOf = static fn (int $wk): int => $first + ($wk - 1) * 7 * 86400;
    $weeks = [];
    for ($wk = 1; $wk <= (int)$fx['weeks']; $wk++) {
        $weeks[$wk] = ['close_at' => plan_engine_utc($closeOf($wk)), 'partners' => [], 'orders' => []];
    }
    foreach ($fx['partners'] as [$id, $e, $par, $side, $joinWeek]) {
        $weeks[1]['partners'][] = ['id' => (string)$id, 'enroller' => $e === null ? null : (string)$e,
            'parent' => $par === null ? null : (string)$par, 'side' => $side,
            'signup_at' => plan_engine_utc($closeOf((int)$joinWeek) - 7 * 86400 + 12 * 3600)];
    }
    $n = 0;
    foreach ($fx['orders'] as [$wk, $kind, $who, $cust, $price, $pts]) {
        $weeks[$wk]['orders'][] = ['ref' => 'G'.(++$n), 'kind' => $kind, 'buyer' => (string)$who, 'customer' => $cust,
            'price' => $price, 'points' => $pts, 'paid_at' => plan_engine_utc($closeOf((int)$wk) - 7 * 86400 + 14 * 3600)];
    }
    return array_values($weeks);
}

function golden_run(array $weeks, array $rules): array
{
    $state = plan_engine_state_new();
    $cells = [];
    $wk = 0;
    foreach ($weeks as $week) {
        $wk++;
        $r = plan_engine_close($state, $week, $rules);
        $state = $r['state'];
        foreach ($r['lines'] as [$who, $way, $cents]) {
            if ($cents !== 0) $cells[$wk."\t".$who."\t".$way] = ($cells[$wk."\t".$who."\t".$way] ?? 0) + $cents;
        }
    }
    return array_filter($cells);
}

function golden_expected(array $rows): array
{
    $cells = [];
    foreach ($rows as [$wk, $who, $way, $amount]) $cells[$wk."\t".$who."\t".$way] = plan_engine_cents($amount);
    return $cells;
}

function golden_compare(array $mine, array $want): array
{
    $diff = [];
    foreach ($want + $mine as $k => $_) {
        if (($mine[$k] ?? 0) !== ($want[$k] ?? 0)) $diff[$k] = [$mine[$k] ?? 0, $want[$k] ?? 0];
    }
    return $diff;
}

$dir = getenv('PLAN_ENGINE_GOLDEN_DIR') ?: __DIR__.'/fixtures/plan_engine';
$files = glob(rtrim($dir, '/\\').'/*.json.gz') ?: [];
sort($files);
golden_check('golden fixtures found', count($files) > 0, $dir);

$rules = plan_engine_rules_default();
$simRules = $rules;
$simRules['hold_mentorship'] = false;
$teams = 0;
foreach ($files as $file) {
  $data = json_decode((string)gzdecode((string)file_get_contents($file)), true);
  foreach (isset($data['teams']) ? $data['teams'] : [$data] as $fx) {
    $teams++;
    $name = (string)($fx['scenario'] ?? basename($file));
    $t0 = microtime(true);
    $weeks = golden_weeks($fx);
    $final = golden_expected($fx['expected_final']);
    $sim = golden_expected($fx['expected_sim']);
    $mine = golden_run($weeks, $rules);
    $d = golden_compare($mine, $final);
    $show = array_slice($d, 0, 4, true);
    golden_check(sprintf('%s: %d partners, %d orders, %d cells, $%s, equal to the approved rules in every cell',
        $name, count($fx['partners']), count($fx['orders']), count($final), plan_engine_money(array_sum($final))),
        !$d, count($d).' cells differ, e.g. '.json_encode($show));
    if ($sim !== $final) {
        $mineSim = golden_run($weeks, $simRules);
        $d = golden_compare($mineSim, $sim);
        golden_check(sprintf('%s: with mentorship not held (as the simulator pays), equal in every cell ($%s)', $name,
            plan_engine_money(array_sum($sim))), !$d, count($d).' cells differ, e.g. '.json_encode(array_slice($d, 0, 4, true)));
    } else {
        golden_check("{$name}: the simulator pays the same as the approved rules here", true);
    }
    echo sprintf("      (%.1f s, %.0f MB at most so far)\n", microtime(true) - $t0, memory_get_peak_usage() / 1e6);
  }
}
golden_check("{$teams} businesses checked", $teams > 0);

echo $failures === 0 ? "All plan engine golden checks passed.\n" : "{$failures} plan engine golden check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
