<?php
declare(strict_types=1);

/*
 * Hand-made cases for the new pay engine (m/inc/plan_engine.php): every rule the golden teams cannot show
 * (fable/CODE-MAP.md section 3), and the rules the plan adds on top of the simulator: old members, partners whose
 * country is off, refunds and late Smartships (worked out again with plan_engine_rerun and settled), the 28-day hold
 * by the Lagos date, and the exact week cut-off. No database needed.
 */
require_once __DIR__.'/../m/inc/plan_engine.php';

$failures = 0;
function pe_check(string $name, bool $ok, string $detail = ''): void
{
    global $failures;
    if ($ok) { echo "PASS - {$name}\n"; return; }
    $failures++;
    echo "FAIL - {$name}".($detail !== '' ? " ({$detail})" : '')."\n";
}

const PE_T0 = '2027-01-04 22:00:00';      // the first close in these tests (a Monday, 11 pm in Lagos)

function cl(int $k): string { return plan_engine_utc(plan_engine_ts(PE_T0) + ($k - 1) * 7 * 86400); }
/* A time inside week k: $hours after the week opened (the previous Monday 22:00 UTC). */
function at(int $k, int $hours = 24): string { return plan_engine_utc(plan_engine_ts(cl($k)) - 7 * 86400 + $hours * 3600); }
function P(string $id, ?string $e = null, ?string $par = null, ?string $side = null, array $x = []): array
{
    return ['id' => $id, 'enroller' => $e, 'parent' => $par, 'side' => $side, 'signup_at' => $x['signup_at'] ?? at(1, 1)] + $x;
}
function O(string $ref, string $kind, string $buyer, $points, int $k, ?string $price = null, ?string $cust = null, ?string $paidAt = null): array
{
    $price ??= plan_engine_money(intdiv(plan_engine_points((string)$points) * 6, 5 * 10));   // $1.20 a point
    return ['ref' => $ref, 'kind' => $kind, 'buyer' => $buyer, 'customer' => $cust, 'price' => $price,
        'points' => (string)$points, 'paid_at' => $paidAt ?? at($k)];
}
/* Run consecutive weeks from $state (a fresh one by default). Each spec: partners, orders, country. */
function run(array $specs, ?array $rules = null, ?array $state = null): array
{
    $rules ??= plan_engine_rules_default();
    $state ??= plan_engine_state_new();
    $out = [];
    foreach ($specs as $spec) {
        $k = $state['week'] + 1;
        $r = plan_engine_close($state, ['close_at' => cl($k)] + $spec, $rules);
        $state = $r['state'];
        $out[] = $r;
    }
    return $out;
}
function cents(array $res, string $who, string $way): int
{
    $c = 0;
    foreach ($res['lines'] as $x) if ($x[0] === $who && $x[1] === $way) $c += $x[2];
    return $c;
}
function total(array $res, string $way): int
{
    $c = 0;
    foreach ($res['lines'] as $x) if ($x[1] === $way) $c += $x[2];
    return $c;
}
function ws(array $results): array
{
    return array_map(static fn ($r) => ['close_at' => $r['summary']['close_at'], 'lines' => $r['lines']], $results);
}
function settled(array $settle, string $who, string $way): int
{
    $c = 0;
    foreach ($settle as $s) if ($s['who'] === $who && $s['way'] === $way) $c += $s['cents'];
    return $c;
}
function throws(callable $f): bool
{
    try { $f(); } catch (PlanEngineInputError) { return true; }
    return false;
}

$rules = plan_engine_rules_default();

/* ---------------------------------------------------------------- 1. the week cut-off */
pe_check('an order at exactly 11:00:00 pm Lagos (22:00:00 UTC) belongs to the new week',
    plan_engine_close_of('2027-01-11 22:00:00', $rules) === '2027-01-18 22:00:00');
pe_check('one second earlier it belongs to the week that closes then',
    plan_engine_close_of('2027-01-11 21:59:59', $rules) === '2027-01-11 22:00:00');
pe_check('a Sunday order belongs to the coming Monday close', plan_engine_close_of('2027-01-10 15:00:00', $rules) === '2027-01-11 22:00:00');
$base = run([['partners' => [P('A')]]]);
$st = $base[0]['state'];
pe_check('the close refuses an order paid at the closing second',
    throws(fn () => plan_engine_close($st, ['close_at' => cl(2), 'orders' => [O('x', 'pack', 'A', 25, 2, '30', null, cl(2))]], $rules)));
pe_check('the next close takes it',
    !throws(fn () => plan_engine_close(plan_engine_close($st, ['close_at' => cl(2)], $rules)['state'],
        ['close_at' => cl(3), 'orders' => [O('x', 'pack', 'A', 25, 3, '30', null, cl(2))]], $rules)));
pe_check('the close refuses an order from the week before', throws(fn () => plan_engine_close($st,
    ['close_at' => cl(2), 'orders' => [O('x', 'pack', 'A', 25, 2, '30', null, '2027-01-04 21:00:00')]], $rules)));
pe_check('a close must be a Monday 22:00 UTC', throws(fn () => plan_engine_close(plan_engine_state_new(), ['close_at' => '2027-01-05 22:00:00'], $rules)));
pe_check('closes cannot skip a week', throws(fn () => plan_engine_close($st, ['close_at' => cl(3)], $rules)));
pe_check('an unknown partner or a taken leg is refused',
    throws(fn () => plan_engine_close($st, ['close_at' => cl(2), 'partners' => [P('B', 'Q')]], $rules))
    && throws(fn () => plan_engine_close($st, ['close_at' => cl(2), 'partners' => [P('B', 'A', 'A', 'left'), P('C', 'A', 'A', 'left')]], $rules)));

/* ---------------------------------------------------------------- 2. own points 24.99, 25, 49.99, 50, 100 */
foreach ([['24.99', 0, false, 0], ['25', 4, false, 600], ['49.99', 4, false, 600], ['50', 6, true, 900], ['100', 10, true, 1500]] as [$own, $rate, $active, $binary]) {
    $r = run([[
        'partners' => [P('A', null, null, null, ['bought_before' => true]), P('L', 'A', 'A', 'left'), P('R', 'A', 'A', 'right')],
        'orders' => [O('a', 'reorder', 'A', $own, 1), O('l', 'pack', 'L', 400, 1), O('r', 'pack', 'R', 300, 1)],
    ]])[0];
    $f = $r['partners']['A'] ?? [];
    pe_check("{$own} own points: binary at {$rate}% pays $".plan_engine_money($binary).', '.($active ? 'active' : 'not active')
        .', the 50 unpaid points on the left '.($rate ? 'kept' : 'cleared'),
        cents($r, 'A', 'Binary') === $binary && ($f['rate'] ?? -1) === $rate && ($f['active'] ?? null) === $active
        && ($f['cleared'] ?? null) === ($rate === 0) && ($f['carry_left'] ?? -1) === ($rate === 0 ? 0 : 50000)
        && ($rate === 0 ? !isset($r['state']['carry']['A']) : array_sum(array_column($r['state']['carry']['A']['left'], 1)) === 50000),
        json_encode($f).' binary '.cents($r, 'A', 'Binary'));
    pe_check("{$own} own points: Fast Start is paid whatever the points ($80 + $60)", cents($r, 'A', 'FS') === 14000);
}

/* ---------------------------------------------------------------- 3. a Starter and a reorder bottle in one order */
$r = run([[
    'partners' => [P('A', null, null, null, ['bought_before' => true]), P('B', 'A', 'A', 'left')],
    'orders' => [O('X1', 'pack', 'B', 25, 1, '30'), O('X1', 'reorder', 'B', 25, 1, '30'), O('a', 'reorder', 'A', 25, 1)],
]])[0];
pe_check('Starter plus a bottle in one order: Fast Start on the Starter only ($5)', cents($r, 'A', 'FS') === 500);
pe_check('... the enroller\'s left side gets 12.5 + 25 = 37.5 binary points and 50 points toward the 250',
    ($r['partners']['A']['carry_left'] ?? 0) === 37500 && array_sum(array_column($r['state']['carry']['A']['left'] ?? [], 2)) === 50000,
    json_encode($r['state']['carry']['A'] ?? null));
pe_check('... and $60 of sales', $r['summary']['sales'] === '90.00');

/* ---------------------------------------------------------------- 4. 250 a side on full pack points */
$tree = [P('A', null, null, null, ['bought_before' => true])];
$orders = [O('a', 'reorder', 'A', 25, 1)];
foreach (['L' => 'left', 'R' => 'right'] as $p => $side) {
    $parent = 'A';
    for ($i = 1; $i <= 10; $i++) {
        $tree[] = P("{$p}{$i}", 'A', $parent, $side);
        $parent = "{$p}{$i}";
        $side = 'left';
        if (!($p === 'R' && $i === 10)) $orders[] = O("{$p}{$i}", 'pack', "{$p}{$i}", 25, 1, '30');
    }
}
$r = run([['partners' => $tree, 'orders' => $orders], ['orders' => [O('R10', 'pack', 'R10', 25, 2, '30')]]]);
pe_check('9 Starters on one side: 225 full points, no binary yet, the points are kept', cents($r[0], 'A', 'Binary') === 0
    && ($r[0]['partners']['A']['carry_left'] ?? 0) === 125000);
pe_check('the 10th Starter opens it: 125 binary points a side pay $5 at 4% (the plan\'s example)', cents($r[1], 'A', 'Binary') === 500,
    (string)cents($r[1], 'A', 'Binary'));

/* ---------------------------------------------------------------- 5. carry at 16 and 17 closes */
$weeks = function (int $rWeek): array {
    $specs = [];
    for ($k = 1; $k <= 17; $k++) {
        $spec = ['orders' => []];
        if ($k === 1) {
            $spec['partners'] = [P('A', null, null, null, ['bought_before' => true]), P('L', 'A', 'A', 'left'), P('R', 'A', 'A', 'right')];
            $spec['orders'][] = O('l', 'pack', 'L', 2000, 1);
            $spec['orders'][] = O('r', 'pack', 'R', 1, 1, '30');
        }
        if ($k % 4 === 1) $spec['orders'][] = O("a{$k}", 'reorder', 'A', 25, $k, '30');
        if ($k === $rWeek) $spec['orders'][] = O('r2', 'reorder', 'R', 300, $k);
        $specs[] = $spec;
    }
    return run($specs);
};
$r = $weeks(16);
pe_check('points from week 1 still count at the 16th close: 300.5 matched at 4% = $12.02', cents($r[15], 'A', 'Binary') === 1202,
    (string)cents($r[15], 'A', 'Binary'));
$r = $weeks(17);
pe_check('... and are gone at the 17th: no binary, nothing left on the left', cents($r[16], 'A', 'Binary') === 0
    && ($r[16]['partners']['A']['carry_left'] ?? 0) === 0 && ($r[15]['partners']['A']['carry_left'] ?? 0) === 1000000);

/* ---------------------------------------------------------------- 6. customer bonus at 99, 100, 199, 200 and 400 */
$tree = []; $orders = [];
foreach ([99 => 495, 100 => 1000, 199 => 1990, 200 => 3000, 400 => 6000] as $pts => $want) {
    $tree[] = P("C{$pts}", null, null, null, ['bought_before' => true]);
    $orders[] = O("p{$pts}", 'reorder', "C{$pts}", 50, 1);
    $orders[] = O("f{$pts}", 'customer', "C{$pts}", 25, 1, '36', "cust{$pts}");
    $orders[] = O("g{$pts}", 'customer', "C{$pts}", $pts, 1, plan_engine_money($pts * 144), "cust{$pts}");
}
$r = run([['partners' => $tree, 'orders' => $orders],
    ['orders' => [O('h', 'customer', 'C99', 1, 2, '1.44', 'cust99'), O('q', 'reorder', 'C99', 50, 2)]]]);
foreach ([99 => 495, 100 => 1000, 199 => 1990, 200 => 3000, 400 => 6000] as $pts => $want) {
    pe_check("customer bonus on {$pts} repeat points: $".plan_engine_money($want).' (first orders do not count)', cents($r[0], "C{$pts}", 'CustBonus') === $want,
        (string)cents($r[0], "C{$pts}", 'CustBonus'));
}
pe_check('the next week 1 more point makes 100: 10% of the month, less the $4.95 paid = $5.05', cents($r[1], 'C99', 'CustBonus') === 505,
    (string)cents($r[1], 'C99', 'CustBonus'));
pe_check('retail profit $6 a 25-point bottle on every customer order', cents($r[0], 'C100', 'Retail') === 600 + 2400);

/* Sales from a partner outside the team, so a week with no team orders still has room under the 45% cap. */
function filler(array $specs): array
{
    foreach ($specs as $i => &$spec) {
        if ($i === 0) $spec['partners'][] = P('Q', null, null, null, ['bought_before' => true]);
        $spec['orders'][] = O('q'.($i + 1), 'reorder', 'Q', 50000, $i + 1);
    }
    return $specs;
}

/* ---------------------------------------------------------------- 7. Superstar on the 4th and 5th close */
$star = function (int $hitWeek): array {
    $specs = [];
    for ($k = 1; $k <= 5; $k++) $specs[] = ['orders' => []];
    $specs[0]['partners'] = [P('S'), P('L', 'S', 'S', 'left'), P('R', 'S', 'S', 'right')];
    $specs[0]['orders'][] = O('s', 'pack', 'S', 50, 1, '60');
    $specs[4]['orders'][] = O('s5', 'reorder', 'S', 50, 5, '60');
    $specs[$hitWeek - 1]['orders'][] = O('l', 'pack', 'L', 500, $hitWeek);
    $specs[$hitWeek - 1]['orders'][] = O('r', 'pack', 'R', 500, $hitWeek);
    return run($specs);
};
$r = $star(4);
pe_check('Star at the 4th close from the first pack: $25 award and $25 Superstar',
    cents($r[3], 'S', 'Rank') === 2500 && cents($r[3], 'S', 'Superstar') === 2500);
$r = $star(5);
pe_check('Star at the 5th close: the award, no Superstar', cents($r[4], 'S', 'Rank') === 2500 && cents($r[4], 'S', 'Superstar') === 0);

/* ---------------------------------------------------------------- 8. Diamond's second half, won and lost */
$diamond = function (array $hitWeeks): array {
    $specs = [];
    for ($k = 1; $k <= 8; $k++) $specs[] = ['orders' => []];
    $specs[0]['partners'] = [P('D'), P('L', 'D', 'D', 'left'), P('R', 'D', 'D', 'right'), P('M', 'D', 'L', 'left')];
    $specs[0]['orders'] = [O('d', 'pack', 'D', 50, 1, '60'), O('l', 'pack', 'L', 15000, 1), O('r', 'pack', 'R', 30000, 1), O('m', 'pack', 'M', 15000, 1)];
    $specs[4]['orders'][] = O('d5', 'reorder', 'D', 50, 5, '60');
    foreach ($hitWeeks as $k) {
        foreach (['L' => 15000, 'R' => 30000, 'M' => 15000] as $who => $pts) $specs[$k - 1]['orders'][] = O("{$who}{$k}", 'reorder', $who, $pts, $k);
    }
    return run(filler($specs));
};
$r = $diamond([5, 6]);
pe_check('Diamond: first half $3,000 at the first active hit (4 January)', cents($r[0], 'D', 'Rank') === 300000);
pe_check('second half $3,000 at the last close of February: Diamond at 2 active closes, active at the last',
    cents($r[7], 'D', 'Rank') === 300000 && $r[7]['summary']['close_at'] === '2027-02-22 22:00:00');
pe_check('... and February\'s Lifestyle at Diamond, $1,000 (January\'s first hit did not count)', cents($r[7], 'D', 'Lifestyle') === 100000
    && total($r[3], 'Lifestyle') === 0);
$r = $diamond([5]);
pe_check('only 1 active close at Diamond in February: the second half is gone', cents($r[7], 'D', 'Rank') === 0 && !$r[7]['state']['halves']);

/* ---------------------------------------------------------------- 9. Lifestyle: 6 a year at Manager, 12 at Director */
$life = function (int $legPts, int $weeks): array {
    $specs = [];
    $k = 0;
    $seen = [];
    for ($i = 1; $i <= $weeks; $i++) {
        $close = cl($i);
        $month = substr($close, 0, 7);
        $seen[$month] = ($seen[$month] ?? 0) + 1;
        $spec = ['orders' => []];
        if ($i === 1) {
            $spec['partners'] = [P('X'), P('L', 'X', 'X', 'left'), P('R', 'X', 'X', 'right')];
            $spec['orders'] = [O('x', 'pack', 'X', 50, 1, '60'), O('l', 'pack', 'L', 25, 1, '30'), O('r', 'pack', 'R', 25, 1, '30')];
        } elseif ($i % 4 === 1) {
            $spec['orders'][] = O("x{$i}", 'reorder', 'X', 50, $i, '60');
        }
        if ($seen[$month] <= ($i <= 3 ? 3 : 2)) {
            $spec['orders'][] = O("l{$i}", 'reorder', 'L', $legPts, $i);
            $spec['orders'][] = O("r{$i}", 'reorder', 'R', $legPts, $i);
        }
        $specs[] = $spec;
    }
    return run(filler($specs));
};
$r = $life(3000, 31);
$paid = []; foreach ($r as $w) if (cents($w, 'X', 'Lifestyle')) $paid[] = substr($w['summary']['close_at'], 0, 7);
pe_check('Manager Lifestyle $100 is paid 6 times in a calendar year, then stops (January to June, not July)',
    $paid === ['2027-01', '2027-02', '2027-03', '2027-04', '2027-05', '2027-06'] && cents($r[4], 'X', 'Lifestyle') === 0 && total($r[3], 'Lifestyle') === 10000,
    json_encode($paid));
$r = $life(7500, 57);
$paid = []; foreach ($r as $w) if (cents($w, 'X', 'Lifestyle')) $paid[] = substr($w['summary']['close_at'], 0, 7);
pe_check('Director Lifestyle $250 every month of 2027 (12), and again in January 2028 (a new calendar year)',
    count($paid) === 13 && $paid[0] === '2027-01' && $paid[12] === '2028-01' && count(array_unique($paid)) === 13, json_encode($paid));

/* ---------------------------------------------------------------- 10. a 5-close month */
$r = run(array_fill(0, 13, []));
$ends = []; foreach ($r as $w) if ($w['summary']['month_end']) $ends[] = $w['summary']['close_at'];
pe_check('month ends: January 25, February 22, March 29 (March has 5 closes)',
    $ends === ['2027-01-25 22:00:00', '2027-02-22 22:00:00', '2027-03-29 22:00:00'], json_encode($ends));
pe_check('a week belongs to the month of its closing Monday (1 March 2027 is in March)', $r[8]['summary']['month'] === '2027-03');

/* ---------------------------------------------------------------- 11. the 28-day hold, by the Lagos date */
pe_check('signing up on Tuesday 5 January (Lagos) holds until the end of Tuesday 2 February in Lagos',
    plan_engine_hold_deadline('2027-01-05 10:00:00', $rules) === '2027-02-02 23:00:00');
pe_check('signing up at 23:30 UTC on 4 January is 5 January in Lagos',
    plan_engine_hold_deadline('2027-01-04 23:30:00', $rules) === '2027-02-02 23:00:00');
$hold = function (?string $paidAt): array {
    $specs = array_fill(0, 6, ['orders' => []]);
    $specs[0] = ['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('G', 'Z', null, null, ['signup_at' => '2027-01-05 10:00:00']),
        P('E', 'G', null, null, ['signup_at' => '2027-01-05 10:00:00']), P('X', 'E')], 'orders' => [O('x', 'pack', 'X', 100, 1, '120')]];
    $specs[3]['partners'] = [P('G2', 'Z', null, null, ['signup_at' => at(4, 1)]), P('E2', 'G2', null, null, ['signup_at' => at(4, 1)]), P('X2', 'E2')];
    $specs[3]['orders'][] = O('x2', 'pack', 'X2', 100, 4, '120');
    $specs[4]['orders'][] = O('e2', 'pack', 'E2', 25, 5, '30');
    if ($paidAt !== null) {
        $k = 0; while (cl(++$k) <= $paidAt);
        $specs[$k - 1]['orders'][] = O('e', 'pack', 'E', 25, $k, '30', null, $paidAt);
    }
    return run($specs);
};
$r = $hold('2027-02-02 22:59:59');
pe_check('a free sign-up who buys on day 28 (23:59:59 in Lagos) gets the held Fast Start ($20) at that close',
    cents($r[5], 'E', 'FS') === 2000 && total($r[0], 'FS') === 0, (string)cents($r[5], 'E', 'FS'));
pe_check('... the mentorship on it was owed to their enroller G, who has not bought either and whose own 28 days ended with it: lost',
    cents($r[5], 'G', 'Mentorship') === 0 && !isset($r[5]['state']['heldm']['G']));
pe_check('a free sign-up\'s enroller still inside their own 28 days has the $4 mentorship held for them',
    cents($r[4], 'E2', 'FS') === 2000 && cents($r[4], 'G2', 'Mentorship') === 0 && ($r[4]['state']['heldm']['G2'][0][0] ?? 0) === 400);
$r = $hold('2027-02-02 23:00:00');
pe_check('one second later is day 29 in Lagos: the Fast Start is cancelled', total($r[5], 'FS') === 0 && !isset($r[5]['state']['held']['E']));
$r = $hold(null);
pe_check('never bought: the hold is still there at the 1 February close and gone at the 8 February close',
    isset($r[4]['state']['held']['E']) && !isset($r[5]['state']['held']['E']));
$r = run([['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('G', 'Z', null, null, ['signup_at' => at(1, 1)]),
    P('E', 'G', null, null, ['signup_at' => at(1, 1)]), P('X', 'E')], 'orders' => [O('x', 'pack', 'X', 100, 1, '120')]],
    ['orders' => [O('e', 'pack', 'E', 25, 2, '30')]], ['orders' => [O('g', 'pack', 'G', 25, 3, '30')]]]);
pe_check('held mentorship: G is paid the $4 on X\'s pack and $5 Fast Start on E\'s Starter when G buys',
    cents($r[2], 'G', 'Mentorship') === 400 && cents($r[2], 'G', 'FS') === 500 && cents($r[2], 'Z', 'Mentorship') === 100);
$noHold = $rules; $noHold['hold_mentorship'] = false;
$r2 = run([['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('G', 'Z', null, null, ['signup_at' => at(1, 1)]),
    P('E', 'G', null, null, ['signup_at' => at(1, 1)]), P('X', 'E')], 'orders' => [O('x', 'pack', 'X', 100, 1, '120')]],
    ['orders' => [O('e', 'pack', 'E', 25, 2, '30')]], ['orders' => [O('g', 'pack', 'G', 25, 3, '30')]]], $noHold);
pe_check('... with mentorship holding off (the simulator), that $4 is lost', cents($r2[2], 'G', 'Mentorship') === 0);

/* ---------------------------------------------------------------- 12. the cap, protected lines over 45%, owed awards */
$tree = [P('Z', null, null, null, ['bought_before' => true]), P('E', 'Z', 'Z', 'left', ['signup_at' => at(1, 1)]),
    P('L', 'E', 'E', 'left'), P('R', 'E', 'E', 'right')];
$orders = [O('l', 'pack', 'L', 5000, 1), O('r', 'pack', 'R', 5000, 1)];
$r = run([['partners' => $tree, 'orders' => $orders],
    ['orders' => [O('e', 'pack', 'E', 50, 2, '60'), O('l2', 'reorder', 'L', 500, 2), O('r2', 'reorder', 'R', 500, 2)]],
    ['orders' => [O('z', 'reorder', 'Z', 2500, 3)]]]);
pe_check('a free sign-up buys a pack and $2,000 of held Fast Start is released in a $1,260 week: the protected lines alone pass 45%',
    cents($r[1], 'E', 'FS') === 200000 && $r[1]['summary']['cut'] && $r[1]['summary']['never_cut_cents'] > 56700);
pe_check('... they are paid in full, and everything that can be cut is cut to $0',
    cents($r[1], 'E', 'Rank') === 0 && cents($r[1], 'E', 'Superstar') === 0 && cents($r[1], 'E', 'Unilevel') === 0
    && total($r[1], 'Binary') === 0 && cents($r[1], 'Z', 'Mentorship') === 40000, json_encode($r[1]['lines']));
pe_check('... the Star award and Superstar cut ($50) are owed; the unilevel and binary cut are not',
    ($r[1]['state']['owed']['E'] ?? 0) === 5000);
pe_check('the owed $50 is paid in the next week with room', cents($r[2], 'E', 'Rank') === 5000 && !$r[2]['state']['owed']);

/* ---------------------------------------------------------------- 13. the same week run twice */
$r = run([['partners' => $tree, 'orders' => $orders]]);
$again = plan_engine_close(plan_engine_state_new(), ['close_at' => cl(1), 'partners' => $tree, 'orders' => $orders], $rules);
pe_check('the same week run twice gives the same lines and the same state', $again['lines'] === $r[0]['lines'] && $again['state'] === $r[0]['state']);
$saved = json_decode((string)json_encode($r[0]['state']), true);
$next = ['close_at' => cl(2), 'orders' => [O('e', 'pack', 'E', 50, 2, '60')]];
pe_check('a state saved as JSON and read back gives the same next week',
    plan_engine_close($saved, $next, $rules)['lines'] === plan_engine_close($r[0]['state'], $next, $rules)['lines']);

/* ---------------------------------------------------------------- 14. rank, awards and activity */
$r = run([
    ['partners' => [P('S'), P('L', 'S', 'S', 'left'), P('R', 'S', 'S', 'right')],
        'orders' => [O('s', 'pack', 'S', 25, 1, '30'), O('l', 'pack', 'L', 500, 1), O('r', 'pack', 'R', 500, 1)]],
    ['orders' => [O('s2', 'reorder', 'S', 25, 2, '30'), O('l2', 'reorder', 'L', 500, 2), O('r2', 'reorder', 'R', 500, 2)]],
]);
pe_check('Star hit with 25 own points: the title, no award', cents($r[0], 'S', 'Rank') === 0 && ($r[0]['state']['title']['S'] ?? 0) === 2
    && !isset($r[0]['state']['reached']['S']));
pe_check('hit again with 50: the award and the Superstar', cents($r[1], 'S', 'Rank') === 2500 && cents($r[1], 'S', 'Superstar') === 2500);
$r = run([['partners' => [P('A', null, null, null, ['bought_before' => true]), P('L', 'A', 'A', 'left'), P('M', 'L', 'A', 'right')],
    'orders' => [O('a', 'reorder', 'A', 100, 1), O('l', 'pack', 'L', 1000, 1), O('m', 'pack', 'M', 1000, 1)]]]);
pe_check('no binary without a personally enrolled buyer on each side', cents($r[0], 'A', 'Binary') === 0);
$r = run([['partners' => [P('Q', null, null, null, ['bought_before' => true]), P('A', 'Q', 'Q', 'left', ['bought_before' => true]),
    P('L0', 'A', 'A', 'left'), P('R0', 'A', 'A', 'right'), P('BL', 'Q', 'L0', 'left'), P('BR', 'Q', 'R0', 'left')],
    'orders' => [O('a', 'reorder', 'A', 100, 1), O('l0', 'pack', 'L0', 1, 1, '30'), O('r0', 'pack', 'R0', 1, 1, '30'),
        O('bl', 'pack', 'BL', 20000, 1), O('br', 'pack', 'BR', 20000, 1)]]]);
pe_check('binary weekly maximum with no rank: $250 (10,000.5 points at 10% would be $1,000.05), and the rest is used up',
    ($r[0]['partners']['A']['rank'] ?? 9) === 0 && cents($r[0], 'A', 'Binary') === 25000 && ($r[0]['partners']['A']['carry_left'] ?? 1) === 0,
    json_encode($r[0]['partners']['A'] ?? null));

/* ---------------------------------------------------------------- 15. unilevel rounded once per generation */
$tree = [P('G', null, null, null, ['bought_before' => true]), P('A', 'G', 'G', 'left', ['bought_before' => true]),
    P('X', 'G', 'A', 'left'), P('R', 'G', 'G', 'right')];
$orders = [O('g', 'reorder', 'G', 50, 1), O('a', 'reorder', 'A', 50, 1), O('x', 'reorder', 'X', 5000, 1), O('rr', 'reorder', 'R', 8000, 1)];
for ($i = 1; $i <= 100; $i++) {
    [$par, $side] = match (true) { $i === 1 => ['A', 'right'], $i === 51 => ['B1', 'right'], default => ['B'.($i - 1), 'left'] };
    $tree[] = P("B{$i}", 'A', $par, $side, ['bought_before' => true]);
    $orders[] = O("b{$i}", 'reorder', "B{$i}", 25, 1, '30');
}
$r = run([['partners' => $tree, 'orders' => $orders]]);
pe_check('100 one-bottle orders in generation 1: one unilevel line of $125.00', cents($r[0], 'A', 'Unilevel') === 12500
    && count(array_filter($r[0]['lines'], static fn ($x) => $x[0] === 'A' && $x[1] === 'Unilevel')) === 1);
pe_check('... and the Director above gets a $12.50 match on it (rounding per order would make $13.00)',
    ($r[0]['partners']['G']['rank'] ?? 0) === 4 && count(array_filter($r[0]['lines'], static fn ($x) => $x[0] === 'G' && $x[1] === 'Match' && $x[2] === 1250)) === 1,
    json_encode(array_values(array_filter($r[0]['lines'], static fn ($x) => $x[0] === 'G'))));

/* ---------------------------------------------------------------- 16. the leadership pool */
$specs = [];
for ($k = 1; $k <= 2; $k++) {
    $specs[] = ['orders' => [O("l{$k}", 'reorder', 'L', 15000, $k), O("r{$k}", 'reorder', 'R', 30000, $k), O("m{$k}", 'reorder', 'M', 15000, $k),
        O("c{$k}", 'customer', 'L', 50, $k, '72', 'cust')]];
}
$specs[0]['partners'] = [P('D'), P('L', 'D', 'D', 'left', ['bought_before' => true]), P('R', 'D', 'D', 'right', ['bought_before' => true]),
    P('M', 'D', 'L', 'left', ['bought_before' => true])];
$specs[0]['orders'][] = O('d', 'pack', 'D', 50, 1, '60');
$r = run($specs);
pe_check('pool: nothing at the close where Diamond is first reached', total($r[0], 'Pool') === 0 && cents($r[0], 'D', 'Rank') === 300000);
pe_check('the second active close at Diamond takes the whole 2% of 60,000 points, customer orders left out: $1,200',
    cents($r[1], 'D', 'Pool') === 120000, (string)cents($r[1], 'D', 'Pool'));

/* ---------------------------------------------------------------- 17. old members and countries that are off */
$r = run([['partners' => [P('O', null, null, null, ['bought_before' => true, 'title' => 3]), P('L', 'O', 'O', 'left'), P('R', 'O', 'O', 'right')],
    'orders' => [O('o', 'reorder', 'O', 50, 1), O('l', 'pack', 'L', 500, 1), O('r', 'pack', 'R', 500, 1)]]]);
pe_check('an old buyer is paid Fast Start at once, with no points this week', cents($r[0], 'O', 'FS') === 20000);
pe_check('an old Manager who hits Star gets no award and no Superstar', ($r[0]['partners']['O']['rank'] ?? 0) === 2
    && cents($r[0], 'O', 'Rank') === 0 && cents($r[0], 'O', 'Superstar') === 0);
$r = run([['partners' => [P('F', null, null, null, ['signup_at' => '2023-05-01 10:00:00', 'hold_from' => at(1, 1)]), P('N', 'F')],
    'orders' => [O('n', 'pack', 'N', 50, 1, '60')]], ['orders' => [O('f', 'pack', 'F', 25, 2, '30')]]]);
pe_check('an old partner who never bought gets 28 days from the switch: the Fast Start is held, then paid',
    total($r[0], 'FS') === 0 && cents($r[1], 'F', 'FS') === 1000);
$r = run([['partners' => [P('F', null, null, null, ['signup_at' => '2023-05-01 10:00:00']), P('N', 'F')], 'orders' => [O('n', 'pack', 'N', 50, 1, '60')]],
    ['orders' => [O('f', 'pack', 'F', 25, 2, '30')]]]);
pe_check('without a fresh start the old sign-up date has long passed: nothing is held', total($r[1], 'FS') === 0);
$tree = [P('Z', null, null, null, ['bought_before' => true]), P('A', 'Z', 'Z', 'left', ['bought_before' => true, 'country_on' => false]),
    P('B', 'A', 'A', 'left'), P('Y', 'Z', 'Z', 'right')];
$orders = [O('z', 'reorder', 'Z', 100, 1), O('b', 'pack', 'B', 600, 1), O('y', 'pack', 'Y', 600, 1)];
$r = run([['partners' => $tree, 'orders' => $orders]]);
pe_check('a partner whose country is off is not paid (A\'s $120 Fast Start)', cents($r[0], 'A', 'FS') === 0);
pe_check('... their enroller is paid the mentorship, and the points under them pass up to the binary above',
    cents($r[0], 'Z', 'Mentorship') === 2400 && cents($r[0], 'Z', 'Binary') === 3000, json_encode($r[0]['lines']));
$on = $rules; $on['pay_partners_in_off_countries'] = true;
pe_check('with the rule switched on they are paid', cents(run([['partners' => $tree, 'orders' => $orders]], $on)[0], 'A', 'FS') === 12000);
$r = run([['partners' => $tree, 'orders' => $orders], ['country' => ['A' => true], 'orders' => [O('b2', 'pack', 'B', 25, 2, '30')]]]);
pe_check('when their country is switched on they are paid from that week', cents($r[1], 'A', 'FS') === 500);

/* ---------------------------------------------------------------- 18. refunds: the weeks worked out again */
$w = [
    ['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('A', 'Z', null, null, ['bought_before' => true]),
        P('B', 'A', 'A', 'left'), P('C', 'A', 'A', 'right'), P('K', 'B', 'B', 'left')],
        'orders' => [O('a', 'reorder', 'A', 100, 1), O('b', 'pack', 'B', 300, 1), O('c', 'pack', 'C', 300, 1),
            O('k1', 'customer', 'B', 25, 1, '36', 'cK'), O('k2', 'customer', 'B', 25, 1, '36', 'cK'), O('bb', 'reorder', 'B', 50, 1)]],
    ['orders' => [O('k', 'pack', 'K', 25, 2, '30')]],
];
$paidRun = run($w);
$noB = $w;
$noB[0]['orders'] = array_values(array_filter($w[0]['orders'], static fn ($o) => $o['ref'] !== 'b'));
$again = plan_engine_rerun(plan_engine_state_new(), array_map(static fn ($s, $i) => ['close_at' => cl($i + 1)] + $s, $noB, array_keys($noB)), $rules);
$settle = plan_engine_settle(ws($paidRun), $again['weeks']);
pe_check('refund of B\'s pack: the $60 Fast Start and Z\'s $12 mentorship come back', settled($settle, 'A', 'FS') === -6000 && settled($settle, 'Z', 'Mentorship') === -1200,
    json_encode($settle));
pe_check('... A\'s binary is worked out without its points (the $15 comes back)', settled($settle, 'A', 'Binary') === -cents($paidRun[0], 'A', 'Binary')
    && cents($paidRun[0], 'A', 'Binary') === 1500);
pe_check('... B has never bought a pack again: no retail, no customer bonus, and K\'s Fast Start is not B\'s',
    settled($settle, 'B', 'Retail') === -1200 && settled($settle, 'B', 'FS') === -500 && !isset($again['state']['bought']['B']));
$noK2 = $w;
$noK2[0]['orders'] = array_values(array_filter($w[0]['orders'], static fn ($o) => $o['ref'] !== 'k2'));
$again = plan_engine_rerun(plan_engine_state_new(), array_map(static fn ($s, $i) => ['close_at' => cl($i + 1)] + $s, $noK2, array_keys($noK2)), $rules);
$settle = plan_engine_settle(ws($paidRun), $again['weeks']);
pe_check('refund of a customer reorder: the $6 retail profit and the customer bonus on it come back',
    settled($settle, 'B', 'Retail') === -600 && settled($settle, 'B', 'CustBonus') === -cents($paidRun[0], 'B', 'CustBonus')
    && cents($paidRun[0], 'B', 'CustBonus') === 125, json_encode($settle));
$s = run([
    ['partners' => [P('S'), P('L', 'S', 'S', 'left'), P('R', 'S', 'S', 'right')],
        'orders' => [O('s', 'pack', 'S', 50, 1, '60'), O('l', 'pack', 'L', 500, 1), O('r', 'pack', 'R', 500, 1)]],
]);
$again = plan_engine_rerun(plan_engine_state_new(), [['close_at' => cl(1), 'partners' => [P('S'), P('L', 'S', 'S', 'left'), P('R', 'S', 'S', 'right')],
    'orders' => [O('s', 'pack', 'S', 50, 1, '60'), O('l', 'pack', 'L', 500, 1), O('r', 'pack', 'R', 250, 1)]]], $rules);
$settle = plan_engine_settle(ws($s), $again['weeks']);
pe_check('a partial refund that drops S below Star: the rank is counted again and the $25 award and $25 Superstar come back',
    settled($settle, 'S', 'Rank') === -2500 && settled($settle, 'S', 'Superstar') === -2500 && !isset($again['state']['reached']['S']));

/* ---------------------------------------------------------------- 19. a Smartship paid late, inside its 7 days */
$specs = filler([
    ['partners' => [P('A', null, null, null, ['bought_before' => true]), P('L', 'A', 'A', 'left'), P('R', 'A', 'A', 'right')],
        'orders' => [O('l', 'pack', 'L', 1000, 1), O('r', 'pack', 'R', 600, 1)]],
    ['orders' => []],
]);
$paidRun = run($specs);
pe_check('the Smartship due Saturday failed: at the Monday close A has no own points, no binary, and the carry is cleared',
    cents($paidRun[0], 'A', 'Binary') === 0 && !isset($paidRun[0]['state']['carry']['A']));
$late = $specs;
$late[0]['orders'][] = O('ss', 'reorder', 'A', 50, 1, '60', null, '2027-01-02 09:00:00');
$again = plan_engine_rerun(plan_engine_state_new(), array_map(static fn ($s, $i) => ['close_at' => cl($i + 1)] + $s, $late, array_keys($late)), $rules);
$settle = plan_engine_settle(ws($paidRun), $again['weeks']);
pe_check('paid on Tuesday, it counts from its due date: the week is worked out again and the next close pays it: $18 binary, $80 unilevel, the $25 Star award',
    settled($settle, 'A', 'Binary') === 1800 && settled($settle, 'A', 'Unilevel') === 8000 && settled($settle, 'A', 'Rank') === 2500
    && count($settle) === 3, json_encode($settle));
pe_check('... and the 200 unpaid points the late payment saved are still there after the next close',
    array_sum(array_column($again['state']['carry']['A']['left'] ?? [], 1)) === 200000 && !isset($paidRun[1]['state']['carry']['A']));

/* ---------------------------------------------------------------- 20. which engine pays */
pe_check('with no settings loaded the current engine pays', plan_engine_mode() === 'v4');
require_once __DIR__.'/../m/inc/settings.php';
$GLOBALS['upward_settings_cache'] = [];
pe_check('with comp.engine not saved the current engine pays', plan_engine_mode() === 'v4');
foreach (['shadow' => 'shadow', 'live' => 'live', 'v4' => 'v4', 'LIVE' => 'v4', ' live' => 'v4', '' => 'v4'] as $saved => $want) {
    $GLOBALS['upward_settings_cache'] = ['comp.engine' => $saved];
    pe_check("comp.engine saved as '{$saved}' means {$want}", plan_engine_mode() === $want);
}
$GLOBALS['upward_settings_cache'] = ['comp.engine' => true];
pe_check('a saved value that is not text means v4', plan_engine_mode() === 'v4');
pe_check('the rules fingerprint is the same for the same rules and changes with any rule',
    plan_engine_rules_fingerprint($rules) === plan_engine_rules_fingerprint(plan_engine_rules_default())
    && plan_engine_rules_fingerprint($rules) !== plan_engine_rules_fingerprint(['cap_percent' => 46] + $rules));

echo $failures === 0 ? "All plan engine checks passed.\n" : "{$failures} plan engine check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
