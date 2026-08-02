<?php
declare(strict_types=1);

require_once __DIR__.'/../m/inc/compensation_plan.php';

function sim_assert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
    echo "PASS: {$message}\n";
}

function sim_equal(float $actual, float $expected, string $message): void
{
    sim_assert(abs($actual - $expected) < 0.001, $message.' ('.number_format($actual, 2).')');
}

/* Synthetic member IDs only. No production writes and no production PII. */
$awards = [];
$post = static function (string $awardRef, string $member, string $type, float $amount) use (&$awards): void {
    if (isset($awards[$awardRef])) return; // immutable award-ref idempotency
    $awards[$awardRef] = ['member' => $member, 'type' => $type, 'amount' => compensation_money($amount)];
};

$activationBv = 220.0;
$fastStart = compensation_fast_start($activationBv);
$mentorship = compensation_fast_mentorship($fastStart);
$post('W31-ACT-001-FAST', 'SPONSOR_A', 'fast_start', $fastStart);
$post('W31-ACT-001-M1', 'MENTOR_1', 'fast_mentorship_l1', $mentorship[1]);
$post('W31-ACT-001-M2', 'MENTOR_2', 'fast_mentorship_l2', $mentorship[2]);
$post('W31-ACT-001-M3', 'MENTOR_3', 'fast_mentorship_l3', $mentorship[3]);

$retail = compensation_retail(265.48);
$post('W31-RET-001', 'SPONSOR_A', 'retail', $retail);

$binaryA = compensation_binary([
    'left_volume' => 1500,
    'right_volume' => 900,
    'personal_volume' => 220,
    'rank' => 4,
    'has_active_left_direct' => true,
    'has_active_right_direct' => true,
]);
$post('W31-BIN-A', 'SPONSOR_A', 'binary', $binaryA['award']);

$binaryMentor = compensation_binary([
    'left_volume' => 800,
    'right_volume' => 500,
    'personal_volume' => 55,
    'rank' => 2,
    'has_active_left_direct' => true,
    'has_active_right_direct' => true,
]);
$post('W31-BIN-M1', 'MENTOR_1', 'binary', $binaryMentor['award']);

$unilevelTotal = 0.0;
for ($level = 1; $level <= 10; $level++) {
    $result = compensation_unilevel(220, $level, 12);
    $unilevelTotal = compensation_money($unilevelTotal + $result['award']);
    $post('W31-UNI-A-L'.$level, 'SPONSOR_A', 'unilevel_l'.$level, $result['award']);
}
$leadership1 = compensation_leadership_match($unilevelTotal, 1, 5);
$leadership2 = compensation_leadership_match($unilevelTotal, 2, 9);
$post('W31-LEAD-M1', 'MENTOR_1', 'leadership_match_l1', $leadership1['award']);
$post('W31-LEAD-M2', 'MENTOR_2', 'leadership_match_l2', $leadership2['award']);

$rankAward = compensation_rank_award(4);
$post('W31-RANK-A-4', 'SPONSOR_A', 'rank_achievement', $rankAward['award']);

/* Replaying the exact weekly close cannot duplicate an immutable award ref. */
$beforeReplay = count($awards);
$post('W31-BIN-A', 'SPONSOR_A', 'binary', $binaryA['award']);
sim_assert(count($awards) === $beforeReplay, 'weekly award replay is idempotent');

$totals = [];
$types = [];
foreach ($awards as $award) {
    $totals[$award['member']] = compensation_money(($totals[$award['member']] ?? 0) + $award['amount']);
    $types[$award['type']] = compensation_money(($types[$award['type']] ?? 0) + $award['amount']);
}
$weeklyTotal = compensation_money(array_sum($totals));

sim_equal($fastStart, 48.91, '22.23% fast-start is calculated from commissionable BV');
sim_equal($mentorship[1], 9.78, 'level-one mentorship receives 20% of fast-start');
sim_equal($mentorship[2], 4.89, 'level-two mentorship receives 10% of fast-start');
sim_equal($mentorship[3], 2.45, 'level-three mentorship receives 5% of fast-start');
sim_equal($retail, 53.10, 'retail referral receives 20% of net merchandise sales');
sim_equal($binaryA['award'], 126.00, 'qualified 200+ PV member receives 14% of weaker binary leg');
sim_equal($binaryA['left_carry'], 600.00, 'binary unmatched left volume carries forward');
sim_equal($binaryA['right_carry'], 0.00, 'matched right volume is consumed');
sim_equal($binaryMentor['award'], 30.00, '50-99.99 personal PV binary tier pays 6%');
sim_equal($unilevelTotal, 114.40, 'rank-qualified ten-level unilevel schedule totals correctly');
sim_equal($leadership1['award'], 11.44, 'qualified first leadership generation receives 10%');
sim_equal($leadership2['award'], 5.72, 'qualified second leadership generation receives 5%');
sim_equal($rankAward['award'], 100.00, 'Manager rank achievement award is preserved');
sim_equal($totals['SPONSOR_A'], 442.41, 'Sponsor A weekly awards land in Sponsor A balance');
sim_equal($totals['MENTOR_1'], 51.22, 'Mentor 1 weekly awards land in Mentor 1 balance');
sim_equal($totals['MENTOR_2'], 10.61, 'Mentor 2 weekly awards land in Mentor 2 balance');
sim_equal($totals['MENTOR_3'], 2.45, 'Mentor 3 weekly award lands in Mentor 3 balance');
sim_equal($weeklyTotal, 506.69, 'every weekly award reconciles to the member totals');

$unqualified = compensation_binary([
    'left_volume' => 1000,
    'right_volume' => 1000,
    'personal_volume' => 220,
    'rank' => 4,
    'has_active_left_direct' => true,
    'has_active_right_direct' => false,
]);
sim_equal($unqualified['award'], 0.0, 'binary is blocked without one active direct in each leg');
sim_equal($unqualified['left_carry'], 1000.0, 'unqualified binary volume is not consumed');

$capped = compensation_binary([
    'left_volume' => 5000,
    'right_volume' => 5000,
    'personal_volume' => 220,
    'rank' => 1,
    'has_active_left_direct' => true,
    'has_active_right_direct' => true,
]);
sim_equal($capped['gross'], 700.0, 'binary gross is calculated before rank cap');
sim_equal($capped['award'], 250.0, 'rank-one binary award respects the original $250 cap');
sim_assert($capped['capped'] === true, 'binary cap is explicitly recorded');

$pool = compensation_global_leadership_pool(100000.0, [10 => 1, 11 => 1, 12 => 1, 13 => 1, 14 => 1]);
sim_equal($pool['pool'], 2000.0, 'global leadership pool is 2% of monthly business volume');
sim_equal(array_sum(array_column($pool['by_rank'], 'rank_total')), 2000.0, 'global pool allocations reconcile to the cent');

echo "\nWEEKLY MOCK RESULT\n";
echo "Plan version: ".UPWARD_COMPENSATION_PLAN_VERSION."\n";
echo "Synthetic commissionable activity: activation BV 220; retail sale $265.48; two binary centers; ten unilevel levels; one rank achievement.\n";
foreach ($totals as $member => $amount) {
    echo str_pad($member, 14)." $".number_format($amount, 2)."\n";
}
echo str_pad('TOTAL', 14)." $".number_format($weeklyTotal, 2)."\n";
echo "Awards posted: ".count($awards)." unique immutable award references\n";
echo "SIMULATION PASSED\n";
