<?php
declare(strict_types=1);

/*
 * Hand-made cases for the new pay engine (m/inc/plan_engine.php): every rule the golden teams cannot show
 * (fable/CODE-MAP.md section 3), and the rules the plan adds on top of the simulator: old members, partners whose
 * country is off, refunds and late Smartships (worked out again with plan_engine_rerun and settled), the 28-day hold
 * by the Lagos date and bank-transfer proofs, the exact week cut-off, the cap's exact factor, and the inputs the engine
 * refuses. No database needed.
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
    return ['id' => $id, 'enroller' => $e, 'parent' => $par, 'side' => $side, 'signup_at' => $x['signup_at'] ?? at(1, 1),
        'country_on' => $x['country_on'] ?? true] + $x;
}
function O(string $ref, string $kind, string $buyer, $points, int $k, ?string $price = null, ?string $cust = null, ?string $paidAt = null): array
{
    $price ??= plan_engine_money(intdiv(plan_engine_points((string)$points) * 6 + 49, 5 * 10));   // $1.20 a point, cents rounded up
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
pe_check('... and $90 of sales: every order at the price paid', $r['summary']['sales'] === '90.00');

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
$diamondSpecs = function (array $hitWeeks): array {
    $specs = [];
    for ($k = 1; $k <= 8; $k++) $specs[] = ['orders' => []];
    $specs[0]['partners'] = [P('D'), P('L', 'D', 'D', 'left'), P('R', 'D', 'D', 'right'), P('M', 'D', 'L', 'left')];
    $specs[0]['orders'] = [O('d', 'pack', 'D', 50, 1, '60'), O('l', 'pack', 'L', 15000, 1), O('r', 'pack', 'R', 30000, 1), O('m', 'pack', 'M', 15000, 1)];
    $specs[4]['orders'][] = O('d5', 'reorder', 'D', 50, 5, '60');
    foreach ($hitWeeks as $k) {
        foreach (['L' => 15000, 'R' => 30000, 'M' => 15000] as $who => $pts) $specs[$k - 1]['orders'][] = O("{$who}{$k}", 'reorder', $who, $pts, $k);
    }
    return filler($specs);
};
$diamond = static fn (array $hitWeeks): array => run($diamondSpecs($hitWeeks));
$r = $diamond([5, 6]);
pe_check('Diamond: first half $3,000 at the first active hit (4 January)', cents($r[0], 'D', 'Rank') === 300000);
pe_check('second half $3,000 at the last close of February: Diamond at 2 active closes, active at the last',
    cents($r[7], 'D', 'Rank') === 300000 && $r[7]['summary']['close_at'] === '2027-02-22 22:00:00');
pe_check('... and February\'s Lifestyle at Diamond, $1,000', cents($r[7], 'D', 'Lifestyle') === 100000);
$r = $diamond([2, 5, 6]);
pe_check('the close that first reaches Diamond does not count for Lifestyle: reached 4 January and hit again 11 January is one counted close, no January Lifestyle',
    total($r[3], 'Lifestyle') === 0 && cents($r[7], 'D', 'Lifestyle') === 100000);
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
$amounts = []; foreach ($r as $w) if (cents($w, 'X', 'Lifestyle')) $amounts[] = cents($w, 'X', 'Lifestyle');
pe_check('Director Lifestyle $250 every month of 2027 (12), and again in January 2028 (a new calendar year)',
    count($paid) === 13 && $paid[0] === '2027-01' && $paid[12] === '2028-01' && count(array_unique($paid)) === 13
    && $amounts === array_fill(0, 13, 25000), json_encode([$paid, $amounts]));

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
pe_check('... the Star award and Superstar cut ($50) are owed, each under its own way; the unilevel and binary cut are not',
    ($r[1]['state']['owed']['E'] ?? null) === ['Rank' => 2500, 'Superstar' => 2500], json_encode($r[1]['state']['owed']));
pe_check('the owed $50 is paid in the next week with room, as Rank and Superstar',
    cents($r[2], 'E', 'Rank') === 2500 && cents($r[2], 'E', 'Superstar') === 2500 && !$r[2]['state']['owed']);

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
pe_check('... their enroller gets no mentorship on the Fast Start A is not paid; the points under them pass up to the binary above',
    cents($r[0], 'Z', 'Mentorship') === 0 && cents($r[0], 'Z', 'Binary') === 3000, json_encode($r[0]['lines']));
$on = $rules; $on['pay_partners_in_off_countries'] = true;
pe_check('with the rule switched on they are paid', cents(run([['partners' => $tree, 'orders' => $orders]], $on)[0], 'A', 'FS') === 12000);
$r = run([['partners' => $tree, 'orders' => $orders], ['country' => ['A' => true], 'orders' => [O('b2', 'pack', 'B', 100, 2)]]]);
pe_check('when their country is switched on they are paid from that week, and Z the mentorship on it',
    cents($r[1], 'A', 'FS') === 2000 && cents($r[1], 'Z', 'Mentorship') === 400);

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
    settled($settle, 'B', 'Retail') === -1200 && settled($settle, 'B', 'CustBonus') === -125 && settled($settle, 'B', 'FS') === -500
    && !isset($again['state']['bought']['B']));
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

/* ---------------------------------------------------------------- 21. Diamond and Crown in halves, Lifestyle, pool shares */
/* D reaches Diamond on 4 January with five personal enrollees buying 15,000 points each (three on the left, two on
   the right). In $crownWeeks the five buy 70,000 points each (Crown). D buys 50 points in $dWeeks. */
$crown = function (array $crownWeeks, array $dWeeks, int $weeks): array {
    $specs = [];
    for ($k = 1; $k <= $weeks; $k++) $specs[] = ['orders' => []];
    $bb = ['bought_before' => true];
    $specs[0]['partners'] = [P('D'), P('A1', 'D', 'D', 'left', $bb), P('A2', 'D', 'D', 'right', $bb), P('A3', 'D', 'A1', 'left', $bb),
        P('A4', 'D', 'A2', 'left', $bb), P('A5', 'D', 'A3', 'left', $bb)];
    $specs[0]['orders'][] = O('d', 'pack', 'D', 50, 1, '60');
    for ($i = 1; $i <= 5; $i++) $specs[0]['orders'][] = O("a{$i}", 'reorder', "A{$i}", 15000, 1);
    foreach ($dWeeks as $k) $specs[$k - 1]['orders'][] = O("d{$k}", 'reorder', 'D', 50, $k, '60');
    foreach ($crownWeeks as $k) {
        for ($i = 1; $i <= 5; $i++) $specs[$k - 1]['orders'][] = O("a{$i}w{$k}", 'reorder', "A{$i}", 70000, $k);
    }
    return run(filler($specs));
};
$poolNote = static function (array $res, string $who): ?string {
    foreach ($res['lines'] as $x) if ($x[0] === $who && $x[1] === 'Pool') return $x[4];
    return null;
};
$r = $crown([5, 6, 9, 10], [5, 9, 13], 13);
pe_check('Diamond reached on 4 January: the first half, $3,000', cents($r[0], 'D', 'Rank') === 300000);
pe_check('Crown first hit on 1 February: the Crown first half, $15,000', cents($r[4], 'D', 'Rank') === 1500000 && ($r[4]['state']['reached']['D'] ?? 0) === 7);
pe_check('... the pool counts the rank reached before the close: 1 share (Diamond) that week, 6 shares (Crown) the week after',
    $poolNote($r[4], 'D') === '1 of 1 shares' && $poolNote($r[5], 'D') === '6 of 6 shares', $poolNote($r[4], 'D').' / '.$poolNote($r[5], 'D'));
pe_check('Diamond\'s second half on 22 February ($3,000): the two Crown closes count as closes at Diamond', cents($r[7], 'D', 'Rank') === 300000);
pe_check('... and February\'s Lifestyle at Diamond ($1,000): the first Crown close counts at the rank already reached', cents($r[7], 'D', 'Lifestyle') === 100000);
pe_check('Crown second half on 29 March (2 active closes at Crown, active at the last): $15,000', cents($r[12], 'D', 'Rank') === 1500000);
pe_check('... and March\'s Lifestyle at Crown, $2,500', cents($r[12], 'D', 'Lifestyle') === 250000);
$r = $crown([5, 6], [4], 8);
pe_check('not active at the last close of February (the 25 January order ran out): the Diamond second half is gone, and no Lifestyle',
    cents($r[4], 'D', 'Rank') === 1500000 && cents($r[7], 'D', 'Rank') === 0 && cents($r[7], 'D', 'Lifestyle') === 0 && !isset($r[7]['state']['halves']['D|6']));

/* Lifestyle counts the rank reached at an earlier active close, never a title won while not active. */
$specs = [];
for ($k = 1; $k <= 8; $k++) $specs[] = ['orders' => []];
$specs[0]['partners'] = [P('D'), P('L', 'D', 'D', 'left'), P('R', 'D', 'D', 'right'), P('M', 'D', 'L', 'left')];
$specs[0]['orders'] = [O('d', 'pack', 'D', 25, 1, '30'), O('l', 'pack', 'L', 15000, 1), O('r', 'pack', 'R', 30000, 1), O('m', 'pack', 'M', 15000, 1)];
$specs[4]['orders'][] = O('d5', 'reorder', 'D', 50, 5, '60');
foreach ([5, 6] as $k) foreach (['L' => 15000, 'R' => 30000, 'M' => 15000] as $who => $pts) $specs[$k - 1]['orders'][] = O("{$who}{$k}", 'reorder', $who, $pts, $k);
$r = run(filler($specs));
pe_check('Diamond hit on 4 January with 25 own points: the title, but no award and not reached', ($r[0]['state']['title']['D'] ?? 0) === 6
    && !isset($r[0]['state']['reached']['D']) && cents($r[0], 'D', 'Rank') === 0);
pe_check('... the first active close at Diamond (1 February) pays the first half and does not count for Lifestyle: one counted close in February, no Lifestyle',
    cents($r[4], 'D', 'Rank') === 300000 && total($r[7], 'Lifestyle') === 0);

/* ---------------------------------------------------------------- 22. the pool split, rounded down; a capped week */
$unit = static function (string $n): array {
    $bb = ['bought_before' => true];
    return [P("D{$n}"), P("L{$n}", "D{$n}", "D{$n}", 'left', $bb), P("R{$n}", "D{$n}", "D{$n}", 'right', $bb), P("M{$n}", "D{$n}", "L{$n}", 'left', $bb)];
};
$legOrders = static function (string $n, int $k): array {
    return [O("l{$n}w{$k}", 'reorder', "L{$n}", 15000, $k), O("r{$n}w{$k}", 'reorder', "R{$n}", 30000, $k), O("m{$n}w{$k}", 'reorder', "M{$n}", 15000, $k)];
};
$w1 = ['partners' => [P('Q', null, null, null, ['bought_before' => true])], 'orders' => []];
$w2 = ['orders' => [O('q2', 'reorder', 'Q', 60001, 2)]];
foreach (['1', '2', '3'] as $n) {
    $w1['partners'] = array_merge($w1['partners'], $unit($n));
    $w1['orders'] = array_merge($w1['orders'], [O("d{$n}", 'pack', "D{$n}", 50, 1, '60')], $legOrders($n, 1));
    $w2['orders'] = array_merge($w2['orders'], $legOrders($n, 2));
}
$poolRun = run([$w1, $w2]);
pe_check('three Diamonds at 1 share each split 2% of 240,001 points ($4,800.02): $1,600.00 each, rounded down',
    cents($poolRun[1], 'D1', 'Pool') === 160000 && cents($poolRun[1], 'D2', 'Pool') === 160000 && cents($poolRun[1], 'D3', 'Pool') === 160000
    && total($poolRun[1], 'Pool') === 480000, json_encode([cents($poolRun[1], 'D1', 'Pool'), total($poolRun[1], 'Pool')]));
$again = plan_engine_rerun(plan_engine_state_new(), [['close_at' => cl(1)] + $w1,
    ['close_at' => cl(2), 'orders' => array_values(array_filter($w2['orders'], static fn ($o) => $o['ref'] !== 'q2'))]], $rules);
$settle = plan_engine_settle(ws($poolRun), $again['weeks']);
pe_check('refund of 60,001 of those points: 180,000 points split three ways, each Diamond gives back $400.00 of pool',
    settled($settle, 'D1', 'Pool') === -40000 && settled($settle, 'D2', 'Pool') === -40000 && settled($settle, 'D3', 'Pool') === -40000, json_encode($settle));
pe_check('a rerun gives each week its lines, summary and state, and the state after the last week',
    isset($again['weeks'][1]['summary']['close_at'], $again['weeks'][1]['state']['week']) && $again['weeks'][1]['state'] === $again['state']
    && $again['weeks'][0]['close_at'] === cl(1));

/* A capped week: a free sign-up's $200,000 of held Fast Start is released, so the lines never cut pass 45% on their own. */
$w1c = $w1; $w2c = $w2;
$w1c['partners'][] = P('H', 'Q', null, null, ['signup_at' => at(1, 1)]);
$w1c['partners'][] = P('H1', 'H');
$w1c['orders'][] = O('h1', 'pack', 'H1', 1000000, 1);
$w1c['orders'][] = O('c1', 'customer', 'D1', 25, 1, '36', 'cD1');
$w2c['orders'][] = O('h', 'pack', 'H', 100, 2);
$w2c['orders'][] = O('c2', 'customer', 'D1', 25, 2, '36', 'cD1');
$r = run([$w1c, $w2c]);
$lineFor = static function (array $res, string $who, string $way): ?array {
    foreach ($res['lines'] as $x) if ($x[0] === $who && $x[1] === $way) return $x;
    return null;
};
$pool = $lineFor($r[1], 'D1', 'Pool'); $ret = $lineFor($r[1], 'D1', 'Retail'); $cb = $lineFor($r[1], 'D1', 'CustBonus');
pe_check('a capped week: the pool is cut, and pool money cut is not owed',
    $r[1]['summary']['cut'] && $pool !== null && $pool[3] > 0 && $pool[2] < $pool[3] && !$r[1]['state']['owed'], json_encode([$pool, $r[1]['state']['owed']]));
pe_check('... retail profit ($6) and the customer bonus ($1.25) are paid in full',
    $ret !== null && $ret[2] === 600 && $ret[3] === 600 && $cb !== null && $cb[2] === 125 && $cb[3] === 125, json_encode([$ret, $cb]));

/* ---------------------------------------------------------------- 23. the cut at the exact factor */
$tree = [P('Q', null, null, null, ['bought_before' => true]), P('A', null, null, null, ['bought_before' => true]),
    P('BL', 'Q', 'A', 'left', ['bought_before' => true]), P('BR', 'Q', 'A', 'right', ['bought_before' => true]),
    P('L0', 'A', 'BL', 'left', ['bought_before' => true]), P('R0', 'A', 'BR', 'left')];
$r = run([['partners' => $tree, 'orders' => [O('a', 'reorder', 'A', 100, 1), O('bl', 'reorder', 'BL', 2100, 1), O('br', 'reorder', 'BR', 2100, 1)]],
    ['orders' => [O('r0', 'pack', 'R0', 100, 2, '120'), O('q', 'reorder', 'Q', '66.66', 2, '80')]]]);
pe_check('a $200 week with $20 of Fast Start: room $70 for a $210 binary, a factor of exactly 1/3, pays $70.00 (28 digits would pay $69.99)',
    $r[1]['summary']['sales'] === '200.00' && cents($r[1], 'A', 'FS') === 2000 && cents($r[1], 'A', 'Binary') === 7000
    && $r[1]['summary']['factor'] === '70000000/210000000', json_encode([$r[1]['summary'], $r[1]['lines']]));

/* ---------------------------------------------------------------- 24. the binary weekly maximum at every rank */
foreach ([1 => [200, 25000], 2 => [600, 100000], 3 => [2500, 200000], 4 => [6000, 400000], 5 => [11000, 800000],
    6 => [35000, 2500000], 7 => [250000, 3000000], 8 => [400000, 5000000]] as $rank => [$leg, $max]) {
    $bb = ['bought_before' => true];
    $tree = [P('Q', null, null, null, $bb), P('A', null, null, null, $bb), P('L0', 'A', 'A', 'left', $bb), P('R0', 'A', 'A', 'right', $bb),
        P('BL', 'Q', 'L0', 'left', $bb), P('BR', 'Q', 'R0', 'left', $bb)];
    $r = run([['partners' => $tree, 'orders' => [O('a', 'reorder', 'A', 100, 1), O('l0', 'reorder', 'L0', $leg, 1), O('r0', 'reorder', 'R0', $leg, 1),
        O('bl', 'reorder', 'BL', 600000, 1), O('br', 'reorder', 'BR', 600000, 1)]]])[0];
    pe_check("binary weekly maximum at rank {$rank}: $".plan_engine_money($max).' (10% of a smaller side of 600,000 points or more would be $60,000 or more)',
        ($r['partners']['A']['rank'] ?? -1) === $rank && cents($r, 'A', 'Binary') === $max,
        json_encode([$r['partners']['A']['rank'] ?? null, cents($r, 'A', 'Binary')]));
}

/* ---------------------------------------------------------------- 25. countries switched off */
$r = run([
    ['partners' => [P('C', null, null, null, ['bought_before' => true])], 'orders' => [O('c', 'reorder', 'C', 50, 1),
        O('k0', 'customer', 'C', 25, 1, '36', 'cust'), O('k1', 'customer', 'C', 50, 1, '72', 'cust')]],
    ['country' => ['C' => false], 'orders' => [O('k2', 'customer', 'C', 50, 2, '72', 'cust')]],
    ['country' => ['C' => true], 'orders' => [O('k3', 'customer', 'C', 25, 3, '36', 'cust')]],
]);
pe_check('customer bonus while the country is on: 5% of 50 repeat points, $2.50', cents($r[0], 'C', 'CustBonus') === 250);
pe_check('... switched off the next week: no retail profit and no customer bonus (100 points make 10%, $7.50 more)',
    cents($r[1], 'C', 'CustBonus') === 0 && cents($r[1], 'C', 'Retail') === 0);
pe_check('... back on: 10% of 125 points less what was due while off, $2.50, not $10.00 (the $7.50 is lost, not saved up)',
    cents($r[2], 'C', 'CustBonus') === 250, (string)cents($r[2], 'C', 'CustBonus'));
$tree = [P('G', null, null, null, ['bought_before' => true]), P('A', 'G', 'G', 'left', ['bought_before' => true, 'country_on' => false]),
    P('X', 'G', 'A', 'left'), P('R', 'G', 'G', 'right')];
$orders = [O('g', 'reorder', 'G', 50, 1), O('a', 'reorder', 'A', 50, 1), O('x', 'reorder', 'X', 5000, 1), O('rr', 'reorder', 'R', 8000, 1)];
for ($i = 1; $i <= 100; $i++) {
    [$par, $side] = match (true) { $i === 1 => ['A', 'right'], $i === 51 => ['B1', 'right'], default => ['B'.($i - 1), 'left'] };
    $tree[] = P("B{$i}", 'A', $par, $side, ['bought_before' => true]);
    $orders[] = O("b{$i}", 'reorder', "B{$i}", 25, 1, '30');
}
$r = run([['partners' => $tree, 'orders' => $orders]]);
pe_check('the Director above a partner whose country is off gets no match on the unilevel that partner is not paid',
    cents($r[0], 'A', 'Unilevel') === 0 && cents($r[0], 'G', 'Match') === 0 && ($r[0]['partners']['G']['rank'] ?? 0) === 4);
$tree = [P('Z', null, null, null, ['bought_before' => true]), P('E', 'Z', 'Z', 'left', ['signup_at' => at(1, 1)]),
    P('L', 'E', 'E', 'left'), P('R', 'E', 'E', 'right')];
$r = run([['partners' => $tree, 'orders' => [O('l', 'pack', 'L', 5000, 1), O('r', 'pack', 'R', 5000, 1)]],
    ['orders' => [O('e', 'pack', 'E', 50, 2, '60'), O('l2', 'reorder', 'L', 500, 2), O('r2', 'reorder', 'R', 500, 2)]],
    ['country' => ['E' => false], 'orders' => [O('z', 'reorder', 'Z', 2500, 3)]],
    ['country' => ['E' => true], 'orders' => [O('z4', 'reorder', 'Z', 2500, 4)]]]);
pe_check('award money owed from a capped week waits while the partner\'s country is off',
    cents($r[2], 'E', 'Rank') === 0 && cents($r[2], 'E', 'Superstar') === 0 && ($r[2]['state']['owed']['E'] ?? null) === ['Rank' => 2500, 'Superstar' => 2500]);
pe_check('... and is paid, under its own ways, the week it is switched back on',
    cents($r[3], 'E', 'Rank') === 2500 && cents($r[3], 'E', 'Superstar') === 2500 && !$r[3]['state']['owed']);

/* ---------------------------------------------------------------- 26. orders are worked out in the order they were paid */
$fs = null;
try {
    $fs = cents(run([['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('B', 'Z')],
        'orders' => [O('std', 'pack', 'B', 100, 1, null, null, at(1, 30)), O('st', 'pack', 'B', 25, 1, '30', null, at(1, 28))]]])[0], 'Z', 'FS');
} catch (PlanEngineInputError) {
}
pe_check('a Starter at 2 am and a Standard at 4 am, sent the other way round: both are taken, Fast Start $5 + $20', $fs === 2500, var_export($fs, true));
$r = run([['partners' => [P('C', null, null, null, ['bought_before' => true])],
    'orders' => [O('c', 'reorder', 'C', 50, 1), O('k2', 'customer', 'C', 100, 1, '144', 'cust', at(1, 30)), O('k1', 'customer', 'C', 25, 1, '36', 'cust', at(1, 28))]]])[0];
pe_check('a customer\'s first order is the one paid first, whatever the list order: 10% of the 100-point repeat, $10',
    cents($r, 'C', 'CustBonus') === 1000, (string)cents($r, 'C', 'CustBonus'));

/* ---------------------------------------------------------------- 27. very large sides (past 64 bits in the working) */
$r = run([['partners' => [P('Q', null, null, null, ['bought_before' => true]), P('A', null, null, null, ['bought_before' => true]),
    P('L0', 'A', 'A', 'left'), P('L1', 'Q', 'L0', 'left'), P('R0', 'A', 'A', 'right')],
    'orders' => [O('a', 'reorder', 'A', 100, 1), O('l0', 'pack', 'L0', 6400000, 1), O('l1', 'pack', 'L1', 6400000, 1), O('r0', 'pack', 'R0', 500, 1)]]])[0];
$left = $r['state']['carry']['A']['left'] ?? [];
pe_check('two packs of 6,400,000 points on one side make one entry; after 250 points are matched the rest is kept exactly (6,399,750 pay points, 12,799,500 full)',
    count($left) === 1 && $left[0][1] === 6399750000 && $left[0][2] === 12799500000 && cents($r, 'A', 'Binary') === 2500,
    json_encode([$left, cents($r, 'A', 'Binary')]));

/* ---------------------------------------------------------------- 28. inputs the engine refuses */
$st0 = plan_engine_state_new();
$join = static fn (array $p) => plan_engine_close($st0, ['close_at' => cl(1), 'partners' => [$p]], $rules);
pe_check('an id with | in it, an empty id or an id that is not text or a whole number is refused',
    throws(fn () => $join(P('A|B'))) && throws(fn () => $join(['id' => '', 'country_on' => true, 'signup_at' => at(1)]))
    && throws(fn () => $join(['id' => ['A'], 'country_on' => true, 'signup_at' => at(1)])));
pe_check('a whole-number id is taken (the site\'s member numbers)', !throws(fn () => $join(['id' => 1042, 'country_on' => true, 'signup_at' => at(1)])));
pe_check('country_on is required, and must be true or false (the text "false" is refused)',
    throws(fn () => $join(['id' => 'A', 'signup_at' => at(1)])) && throws(fn () => $join(P('A', null, null, null, ['country_on' => 'false']))));
pe_check('bought_before must be true or false', throws(fn () => $join(P('A', null, null, null, ['bought_before' => 'yes']))));
pe_check('a title is a whole number 0 to 8', throws(fn () => $join(P('A', null, null, null, ['title' => 9])))
    && throws(fn () => $join(P('A', null, null, null, ['title' => 2.5]))) && !throws(fn () => $join(P('A', null, null, null, ['title' => '3']))));
pe_check('a partner who has not bought needs a sign-up date; one who has bought does not',
    throws(fn () => $join(['id' => 'A', 'country_on' => true])) && !throws(fn () => $join(['id' => 'A', 'country_on' => true, 'bought_before' => true])));
pe_check('a country switch must be true or false', throws(fn () => plan_engine_close(run([['partners' => [P('A')]]])[0]['state'],
    ['close_at' => cl(2), 'country' => ['A' => 'no']], $rules)));
$one = run([['partners' => [P('A', null, null, null, ['bought_before' => true])]]])[0]['state'];
$order = static fn (array $o) => plan_engine_close($one, ['close_at' => cl(2), 'orders' => [$o]], $rules);
pe_check('points with 3 decimals, points of 10 digits, and an order with no points are refused',
    throws(fn () => $order(O('x', 'reorder', 'A', '25.125', 2, '31'))) && throws(fn () => $order(O('x', 'reorder', 'A', '1000000000', 2, '1200000000')))
    && throws(fn () => $order(O('x', 'reorder', 'A', '0', 2, '30'))) && !throws(fn () => $order(O('x', 'reorder', 'A', '25.25', 2, '30.30'))));
pe_check('a price under $30 for 25 points is refused for every kind of order, a customer order too',
    throws(fn () => $order(O('x', 'reorder', 'A', 25, 2, '29.99'))) && throws(fn () => $order(O('x', 'customer', 'A', 25, 2, '29.99', 'c')))
    && throws(fn () => $order(O('x', 'pack', 'A', 100, 2, '119.99'))) && !throws(fn () => $order(O('x', 'reorder', 'A', 25, 2, '30'))));
pe_check('an unknown kind of order is refused', throws(fn () => $order(O('x', 'gift', 'A', 25, 2, '30'))));
pe_check('a Starter or a Personal from a partner who has bought is refused; a Standard or a Premium is taken',
    throws(fn () => $order(O('x', 'pack', 'A', 25, 2, '30'))) && throws(fn () => $order(O('x', 'pack', 'A', 50, 2, '60')))
    && !throws(fn () => $order(O('x', 'pack', 'A', 100, 2))) && !throws(fn () => $order(O('x', 'pack', 'A', 150, 2))));
pe_check('activated_at is for a pack only, and cannot be after the payment',
    throws(fn () => $order(['activated_at' => at(2, 1)] + O('x', 'reorder', 'A', 25, 2, '30')))
    && throws(fn () => $order(['activated_at' => at(2, 30)] + O('x', 'pack', 'A', 100, 2))));
pe_check('a pending proof for an unknown partner, or uploaded at or after the close, is refused',
    throws(fn () => plan_engine_close($one, ['close_at' => cl(2), 'pending' => ['NOPE' => at(2)]], $rules))
    && throws(fn () => plan_engine_close($one, ['close_at' => cl(2), 'pending' => ['A' => cl(2)]], $rules)));
$broken = $one;
unset($broken['owed']);
pe_check('a saved state with a part missing is refused', throws(fn () => plan_engine_close($broken, ['close_at' => cl(2)], $rules)));
pe_check('settle refuses two lists that are not the same weeks',
    throws(fn () => plan_engine_settle([['close_at' => cl(1), 'lines' => []]], [['close_at' => cl(2), 'lines' => []]])));
$shuffled = array_reverse($rules, true);
$shuffled['lifestyle'] = array_reverse($rules['lifestyle'], true);
pe_check('the rules fingerprint does not depend on the order of the keys (a JSON column may sort them)',
    plan_engine_rules_fingerprint($shuffled) === plan_engine_rules_fingerprint($rules)
    && plan_engine_rules_fingerprint(json_decode((string)json_encode($rules), true)) === plan_engine_rules_fingerprint($rules));

/* ---------------------------------------------------------------- 29. a bank-transfer proof uploaded inside the 28 days */
/* E signs up on 5 January (their 28 days end with 2 February in Lagos); X's pack holds $20 of Fast Start for them. */
$proof = function (?string $activated, ?string $paidAt, array $pending = []): array {
    $specs = array_fill(0, 7, ['orders' => []]);
    $specs[0] = ['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('E', 'Z', null, null, ['signup_at' => '2027-01-05 10:00:00']), P('X', 'E')],
        'orders' => [O('x', 'pack', 'X', 100, 1)]];
    foreach ($pending as $k => $at) $specs[$k - 1]['pending'] = ['E' => $at];
    if ($paidAt !== null) {
        $k = 0;
        while (cl(++$k) <= $paidAt);
        $o = O('e', 'pack', 'E', 25, $k, '30', null, $paidAt);
        if ($activated !== null) $o['activated_at'] = $activated;
        $specs[$k - 1]['orders'][] = $o;
    }
    return run(filler($specs));
};
$r = $proof('2027-02-02 18:00:00', '2027-02-04 09:00:00');
pe_check('a proof uploaded on day 28 and applied on day 30: the held Fast Start ($20) and the mentorship on it ($4) are paid',
    cents($r[5], 'E', 'FS') === 2000 && cents($r[5], 'Z', 'Mentorship') === 400, json_encode($r[5]['lines']));
$r = $proof(null, '2027-02-04 09:00:00');
pe_check('... paid on day 30 with no proof in time: cancelled', cents($r[5], 'E', 'FS') === 0);
$r = $proof('2027-02-01 12:00:00', '2027-02-09 10:00:00', [5 => '2027-02-01 12:00:00', 6 => '2027-02-01 12:00:00']);
pe_check('a proof uploaded on day 27 and still waiting at the 8 February close keeps the hold; applied the next week, it pays',
    isset($r[5]['state']['held']['E']) && cents($r[6], 'E', 'FS') === 2000);
$r = $proof('2027-02-01 12:00:00', '2027-02-09 10:00:00');
pe_check('... without the waiting proof sent to that close the hold is cancelled there', !isset($r[5]['state']['held']['E']) && cents($r[6], 'E', 'FS') === 0);
$r = $proof(null, null, [6 => '2027-02-04 10:00:00']);
pe_check('a proof uploaded after the 28 days does not keep the hold', !isset($r[5]['state']['held']['E']));

/* ---------------------------------------------------------------- 30. the 28 days for held mentorship */
$specs = array_fill(0, 6, ['orders' => []]);
$specs[0] = ['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('G', 'Z', null, null, ['signup_at' => at(1, 1)]),
    P('E', 'G', null, null, ['bought_before' => true]), P('X', 'E')], 'orders' => [O('x', 'pack', 'X', 100, 1)]];
$specs[5]['orders'][] = O('g', 'pack', 'G', 25, 6, '30');
$r = run(filler($specs));
pe_check('mentorship held for a free sign-up is kept to the end of their 28 days (the 25 January close) and cancelled at the next close',
    ($r[0]['state']['heldm']['G'][0][0] ?? 0) === 400 && isset($r[3]['state']['heldm']['G']) && !isset($r[4]['state']['heldm']['G']));
pe_check('... buying after that pays them nothing for it', cents($r[5], 'G', 'Mentorship') === 0 && cents($r[5], 'G', 'FS') === 0);
$specs = array_fill(0, 6, ['orders' => []]);
$specs[0] = ['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('G', 'Z', null, null, ['signup_at' => '2027-01-05 10:00:00']),
    P('E', 'G', null, null, ['signup_at' => '2027-01-05 10:00:00']), P('X', 'E')], 'orders' => [O('x', 'pack', 'X', 100, 1)]];
$specs[2]['orders'][] = O('e', 'pack', 'E', 25, 3, '30');
$specs[5]['orders'][] = O('g', 'pack', 'G', 25, 6, '30', null, '2027-02-02 23:00:00');
$r = run(filler($specs));
pe_check('a free sign-up with $4 of mentorship held buys at 00:00 on day 29 in Lagos, before the next close: the mentorship is cancelled with the hold',
    ($r[4]['state']['heldm']['G'][0][0] ?? 0) === 400 && cents($r[5], 'G', 'Mentorship') === 0 && cents($r[5], 'G', 'FS') === 0 && !isset($r[5]['state']['heldm']['G']));

/* ---------------------------------------------------------------- 31. refunds of the other ways of earning */
$tree = [P('G', null, null, null, ['bought_before' => true]), P('A', 'G', 'G', 'left', ['bought_before' => true]),
    P('X', 'G', 'A', 'left'), P('R', 'G', 'G', 'right')];
$orders = [O('g', 'reorder', 'G', 50, 1), O('a', 'reorder', 'A', 50, 1), O('x', 'reorder', 'X', 5000, 1), O('rr', 'reorder', 'R', 8000, 1)];
for ($i = 1; $i <= 100; $i++) {
    [$par, $side] = match (true) { $i === 1 => ['A', 'right'], $i === 51 => ['B1', 'right'], default => ['B'.($i - 1), 'left'] };
    $tree[] = P("B{$i}", 'A', $par, $side, ['bought_before' => true]);
    $orders[] = O("b{$i}", 'reorder', "B{$i}", 25, 1, '30');
}
$paidRun = run([['partners' => $tree, 'orders' => $orders]]);
$again = plan_engine_rerun(plan_engine_state_new(), [['close_at' => cl(1), 'partners' => $tree,
    'orders' => array_values(array_filter($orders, static fn ($o) => $o['ref'] !== 'b100'))]], $rules);
$settle = plan_engine_settle(ws($paidRun), $again['weeks']);
pe_check('refund of one bottle in generation 1: A gives back $1.25 of unilevel and the Director above $0.12 of match ($12.50 to $12.38)',
    settled($settle, 'A', 'Unilevel') === -125 && settled($settle, 'G', 'Match') === -12, json_encode($settle));
$specs = $diamondSpecs([5, 6]);
$paid = run($specs);
$noLeft = $specs;
$noLeft[5]['orders'] = array_values(array_filter($specs[5]['orders'], static fn ($o) => $o['ref'] !== 'L6' && $o['ref'] !== 'M6'));
$again = plan_engine_rerun(plan_engine_state_new(), array_map(static fn ($s, $i) => ['close_at' => cl($i + 1)] + $s, $noLeft, array_keys($noLeft)), $rules);
$settle = plan_engine_settle(ws($paid), $again['weeks']);
pe_check('refund of the left side\'s orders on 8 February: D is not Diamond that week, so the $3,000 second half, the $1,000 Lifestyle and that week\'s pool come back',
    settled($settle, 'D', 'Rank') === -300000 && settled($settle, 'D', 'Lifestyle') === -100000
    && cents($paid[5], 'D', 'Pool') > 0 && settled($settle, 'D', 'Pool') === -cents($paid[5], 'D', 'Pool'), json_encode($settle));
$w = [['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('G', 'Z', null, null, ['signup_at' => at(1, 1)]),
    P('E', 'G', null, null, ['signup_at' => at(1, 1)]), P('X', 'E')], 'orders' => [O('x', 'pack', 'X', 100, 1, '120')]],
    ['orders' => [O('e', 'pack', 'E', 25, 2, '30')]], ['orders' => [O('g', 'pack', 'G', 25, 3, '30')]]];
$paidRun = run($w);
$noE = $w;
$noE[1]['orders'] = [];
$again = plan_engine_rerun(plan_engine_state_new(), array_map(static fn ($s, $i) => ['close_at' => cl($i + 1)] + $s, $noE, array_keys($noE)), $rules);
$settle = plan_engine_settle(ws($paidRun), $again['weeks']);
pe_check('refund of the pack that released a held Fast Start: E\'s $20, G\'s $5 Fast Start and $4 mentorship, and Z\'s $1 come back, nothing else',
    settled($settle, 'E', 'FS') === -2000 && settled($settle, 'G', 'FS') === -500 && settled($settle, 'G', 'Mentorship') === -400
    && settled($settle, 'Z', 'Mentorship') === -100 && count($settle) === 4, json_encode($settle));

/* ---------------------------------------------------------------- 32. ranks, the pool and Lifestyle while a country is off */
$r = run([
    ['partners' => [P('S', null, null, null, ['country_on' => false]), P('L', 'S', 'S', 'left'), P('R', 'S', 'S', 'right')],
        'orders' => [O('s', 'pack', 'S', 50, 1, '60'), O('l', 'pack', 'L', 500, 1), O('r', 'pack', 'R', 500, 1)]],
    ['country' => ['S' => true], 'orders' => [O('l2', 'reorder', 'L', 500, 2), O('r2', 'reorder', 'R', 500, 2)]],
]);
pe_check('a Star hit while the country is off is a title only: no award, not reached',
    cents($r[0], 'S', 'Rank') === 0 && !isset($r[0]['state']['reached']['S']) && ($r[0]['state']['title']['S'] ?? 0) === 2);
pe_check('... hit again once it is on: the $25 award and the $25 Superstar are paid then', cents($r[1], 'S', 'Rank') === 2500 && cents($r[1], 'S', 'Superstar') === 2500);
$w2off = ['country' => ['D3' => false]] + $w2;
$r = run([$w1, $w2off]);
pe_check('a Diamond whose country is off takes no pool share: the other two split 2% of 240,001 points, $2,400.01 each',
    cents($r[1], 'D1', 'Pool') === 240001 && cents($r[1], 'D2', 'Pool') === 240001 && cents($r[1], 'D3', 'Pool') === 0,
    json_encode([cents($r[1], 'D1', 'Pool'), cents($r[1], 'D3', 'Pool')]));
$specs = $diamondSpecs([5, 6]);
$specs[6]['country'] = ['D' => false];
$r = run($specs);
$livedD = array_filter(array_keys($r[7]['state']['lived']), static fn ($k) => str_starts_with((string)$k, 'D|'));
pe_check('switched off before the last close of February: no Diamond second half, no Lifestyle, and none of the year\'s Lifestyle months used',
    cents($r[7], 'D', 'Rank') === 0 && cents($r[7], 'D', 'Lifestyle') === 0 && !$livedD);

/* ---------------------------------------------------------------- 32. held money and the off-country rule */
$r = run([
    ['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('E', 'Z', null, null, ['signup_at' => at(1, 1), 'country_on' => false]), P('X', 'E')],
        'orders' => [O('x', 'pack', 'X', 100, 1)]],
    ['country' => ['E' => true], 'orders' => [O('e', 'pack', 'E', 25, 2, '30')]],
]);
pe_check('a free sign-up whose country is off has no Fast Start held on a recruit\'s pack: switched on and buying inside the 28 days, nothing is paid for it (a partner who has bought loses it that week too)',
    !isset($r[0]['state']['held']['E']) && cents($r[1], 'E', 'FS') === 0 && cents($r[1], 'Z', 'Mentorship') === 0, json_encode($r[1]['lines']));
$r = run([
    ['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('G', 'Z', null, null, ['signup_at' => at(1, 1), 'country_on' => false]),
        P('E', 'G', null, null, ['bought_before' => true]), P('X', 'E')], 'orders' => [O('x', 'pack', 'X', 100, 1)]],
    ['country' => ['G' => true], 'orders' => [O('g', 'pack', 'G', 25, 2, '30')]],
]);
pe_check('... and no mentorship is held for a free sign-up whose country is off: E is paid the $20 Fast Start, G nothing then or after',
    cents($r[0], 'E', 'FS') === 2000 && !isset($r[0]['state']['heldm']['G']) && cents($r[1], 'G', 'Mentorship') === 0);

/* ---------------------------------------------------------------- 33. a recruit buys between a proof and its apply */
$specs = array_fill(0, 6, ['orders' => []]);
$specs[0] = ['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('E', 'Z', null, null, ['signup_at' => '2027-01-05 10:00:00']), P('X', 'E'), P('F', 'E')],
    'orders' => [O('x', 'pack', 'X', 100, 1)]];
$specs[5]['orders'][] = O('f', 'pack', 'F', 100, 6, null, null, '2027-02-03 10:00:00');
$o = O('e', 'pack', 'E', 25, 6, '30', null, '2027-02-04 09:00:00');
$o['activated_at'] = '2027-02-02 18:00:00';
$specs[5]['orders'][] = $o;
$r = run(filler($specs));
pe_check('E\'s recruit buys on day 29, between E\'s proof (day 28) and staff applying it (day 30) in the same week: E is paid Fast Start on both packs ($40) and Z the mentorship on them ($8)',
    cents($r[5], 'E', 'FS') === 4000 && cents($r[5], 'Z', 'Mentorship') === 800, json_encode($r[5]['lines']));
unset($specs[5]['orders'][1]['activated_at']);
$r = run(filler($specs));
pe_check('... with no proof before the deadline, neither is paid', cents($r[5], 'E', 'FS') === 0 && cents($r[5], 'Z', 'Mentorship') === 0);

/* ---------------------------------------------------------------- 34. a proof waiting at the close keeps held mentorship */
$specs = array_fill(0, 7, ['orders' => []]);
$specs[0] = ['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('G', 'Z', null, null, ['signup_at' => '2027-01-05 10:00:00']),
    P('E', 'G', null, null, ['bought_before' => true]), P('X', 'E')], 'orders' => [O('x', 'pack', 'X', 100, 1)]];
$specs[5]['pending'] = ['G' => '2027-02-01 12:00:00'];
$o = O('g', 'pack', 'G', 25, 7, '30', null, '2027-02-09 10:00:00');
$o['activated_at'] = '2027-02-01 12:00:00';
$specs[6]['orders'][] = $o;
$r = run(filler($specs));
pe_check('G\'s $4 of held mentorship is kept at the 8 February close while G\'s proof (day 27) waits, and paid when it is applied',
    ($r[5]['state']['heldm']['G'][0][0] ?? 0) === 400 && cents($r[6], 'G', 'Mentorship') === 400);
unset($specs[5]['pending']);
$r = run(filler($specs));
pe_check('... without the waiting proof sent to that close it is cancelled there', !isset($r[5]['state']['heldm']['G']) && cents($r[6], 'G', 'Mentorship') === 0);

/* ---------------------------------------------------------------- 35. paying back owed money */
$two = run([['partners' => [P('Q', null, null, null, ['bought_before' => true]), P('E', null, null, null, ['bought_before' => true]),
    P('F', null, null, null, ['bought_before' => true, 'country_on' => false])], 'orders' => []]])[0]['state'];
$st = $two;
$st['owed'] = ['E' => ['Superstar' => 1350, 'Lifestyle' => 500, 'Rank' => 1350]];
$r = run([['orders' => [O('q', 'reorder', 'Q', 25, 2, '30')]]], null, $st)[0];
$sorted = $st;
ksort($sorted['owed']['E']);
$r2 = run([['orders' => [O('q', 'reorder', 'Q', 25, 2, '30')]]], null, $sorted)[0];
pe_check('owed money paid back in part is taken Rank first, then Superstar, then Lifestyle, whatever order the saved state lists it in: $13.50 of room pays $13.50 of Rank',
    cents($r, 'E', 'Rank') === 1350 && cents($r, 'E', 'Superstar') === 0 && $r['lines'] === $r2['lines']
    && ($r['state']['owed']['E'] ?? null) === ['Superstar' => 1350, 'Lifestyle' => 500], json_encode($r['lines']));
$st = $two;
$st['owed'] = ['F' => ['Rank' => 1350], 'E' => ['Rank' => 1350]];
$r = run([['orders' => [O('q', 'reorder', 'Q', 25, 2, '30')]]], null, $st)[0];
pe_check('only partners whose country is on share the room: E is paid the whole $13.50, and F (off) keeps $13.50 owed',
    cents($r, 'E', 'Rank') === 1350 && cents($r, 'F', 'Rank') === 0 && ($r['state']['owed']['F'] ?? null) === ['Rank' => 1350]);

/* ---------------------------------------------------------------- 36. the rank table, cell by cell, as the plan document prints it */
/* rank => [smaller side, enrollment line, most the biggest leg adds, binary maximum $, last unilevel generation, match %,
            award $, Superstar $, award half $, Lifestyle a month $, pool shares] */
$doc = [
    0 => [0, 0, 0, 250, 0, [], 0, 0, 0, 0, 0],
    1 => [250, 250, 250, 250, 0, [], 0, 0, 0, 0, 0],
    2 => [500, 1000, 500, 1000, 1, [], 25, 25, 0, 0, 0],
    3 => [3000, 4000, 3000, 2000, 2, [], 100, 100, 0, 100, 0],
    4 => [7500, 10500, 7000, 4000, 4, [10], 1000, 0, 0, 250, 0],
    5 => [15000, 20000, 13000, 8000, 4, [10], 2000, 0, 0, 500, 0],
    6 => [30000, 50000, 20000, 25000, 6, [10, 5], 0, 0, 3000, 1000, 1],
    7 => [50000, 300000, 50000, 30000, 7, [10, 5], 0, 0, 15000, 2500, 6],
    8 => [50000, 500000, 125000, 50000, 7, [10, 5], 0, 0, 30000, 5000, 10],
];
$mine = [];
foreach ($rules['ranks'] as [$rk, , $sm, $en, $leg, $max]) {
    $gen = 0;
    foreach ($rules['unilevel'] as $g => [$need]) if ($rk >= $need) $gen = max($gen, $g);
    $mt = [];
    foreach ($rules['match'] as [$need, $pct]) if ($rk >= $need) $mt[] = $pct;
    $mine[$rk] = [$sm, $en, $leg, $max, $gen, $mt, $rules['awards'][$rk] ?? 0, in_array($rk, $rules['superstar_ranks'], true) ? ($rules['awards'][$rk] ?? 0) : 0,
        $rules['award_halves'][$rk] ?? 0, $rules['lifestyle'][$rk][0] ?? 0, $rules['pool_shares'][$rk] ?? 0];
}
pe_check('the rules hold the plan document\'s rank table cell for cell (thresholds, binary maximum, generations, match, awards, halves, Lifestyle, pool shares)',
    $mine === $doc, json_encode(array_diff_assoc(array_map('json_encode', $mine), array_map('json_encode', $doc))));
pe_check('Lifestyle is paid at most 6 times a year at Manager and 12 at every rank above',
    array_map(static fn ($x) => $x[1], $rules['lifestyle']) === [3 => 6, 4 => 12, 5 => 12, 6 => 12, 7 => 12, 8 => 12]);

/* ---------------------------------------------------------------- 37. rules read in order must be lists; amounts too large to work out */
$keyed = $rules;
$keyed['binary_rates'] = [2 => $rules['binary_rates'][2], 0 => $rules['binary_rates'][0], 1 => $rules['binary_rates'][1]];
$keyedOwed = $rules;
$keyedOwed['owed_when_cut'] = ['b' => 'Superstar', 'a' => 'Rank', 'c' => 'Lifestyle'];
pe_check('rules whose order decides pay (binary rates, owed ways, ...) are refused unless they are lists, so a sorted copy can never share a fingerprint with them',
    throws(fn () => plan_engine_close(plan_engine_state_new(), ['close_at' => cl(1)], $keyed))
    && throws(fn () => plan_engine_close(plan_engine_state_new(), ['close_at' => cl(1)], $keyedOwed)));
$big = [];
for ($i = 1; $i <= 1000; $i++) $big[] = O('big'.$i, 'reorder', 'Q', 25, 1, '9999999999.99');   // each under the $10 billion an order may be
pe_check('a week whose sales (1,000 orders of $9,999,999,999.99) could not be worked out in whole numbers is refused, not paid',
    throws(fn () => run([['partners' => [P('Q', null, null, null, ['bought_before' => true])], 'orders' => $big]])));
pe_check('a * b / c past 64 bits is refused, not cut to the largest number', throws(fn () => plan_engine_muldiv_floor(PHP_INT_MAX, 4, 2))
    && plan_engine_muldiv_floor(PHP_INT_MAX, 3, 4) === intdiv(PHP_INT_MAX, 4) * 3 + intdiv((PHP_INT_MAX % 4) * 3, 4));

/* ---------------------------------------------------------------- 38. a part refund keeps a repeat Standard a pack; Superstar for partners who bought before */
$rep = fn (array $o2) => run([['partners' => [P('Z', null, null, null, ['bought_before' => true]), P('A', 'Z', 'Z', 'left')], 'orders' => [O('z1', 'reorder', 'Z', 25, 1), O('a1', 'pack', 'A', 100, 1, '120')]],
    ['orders' => [O('z2', 'reorder', 'Z', 25, 2), $o2]]]);   // Z buys a bottle each week, so Z is active and keeps binary points
$r = $rep(O('a2', 'pack', 'A', 50, 2, '60') + ['sold_points' => '100']);
pe_check('a repeat Standard cut to 50 points by a part refund (sold_points 100) is still a pack: $10 Fast Start, and 25 binary pay points (half)',
    cents($r[1], 'Z', 'FS') === 1000 && ($r[1]['partners']['Z']['carry_left'] ?? 0) - ($r[0]['partners']['Z']['carry_left'] ?? 0) === 25000,
    json_encode([$r[1]['lines'], $r[0]['partners']['Z']['carry_left'] ?? null, $r[1]['partners']['Z']['carry_left'] ?? null]));
pe_check('... without sold_points the same 50-point pack is refused (a Personal is a first pack only); sold_points on a reorder or under the points is refused',
    throws(fn () => $rep(O('a2', 'pack', 'A', 50, 2, '60')))
    && throws(fn () => $rep(O('a2', 'reorder', 'A', 50, 2, '60') + ['sold_points' => '100']))
    && throws(fn () => $rep(O('a2', 'pack', 'A', 100, 2, '120') + ['sold_points' => '50'])));
$starB = function (array $x, int $hitWeek, bool $packInWeek2 = false): array {
    $specs = [];
    for ($k = 1; $k <= 5; $k++) $specs[] = ['orders' => []];
    $specs[0]['partners'] = [P('S', null, null, null, ['bought_before' => true] + $x), P('L', 'S', 'S', 'left'), P('R', 'S', 'S', 'right')];
    $specs[0]['orders'][] = O('s', 'reorder', 'S', 50, 1, '60');
    if ($packInWeek2) $specs[1]['orders'][] = O('s2', 'pack', 'S', 100, 2, '120');
    $specs[$hitWeek - 1]['orders'][] = O('l', 'pack', 'L', 500, $hitWeek);
    $specs[$hitWeek - 1]['orders'][] = O('r', 'pack', 'R', 500, $hitWeek);
    return run($specs);
};
$r = $starB(['first_site_pack_at' => at(0)], 3);
pe_check('bought before, first pack on this site in the week before the plan (first_site_pack_at): Star at the 3rd close pays the award and Superstar',
    cents($r[2], 'S', 'Rank') === 2500 && cents($r[2], 'S', 'Superstar') === 2500, json_encode($r[2]['lines']));
$r = $starB(['first_site_pack_at' => at(0)], 4);
pe_check('... Star at the 4th close (the 5th counting the week of that pack): the award, no Superstar',
    cents($r[3], 'S', 'Rank') === 2500 && cents($r[3], 'S', 'Superstar') === 0);
$r = $starB(['first_site_pack_next' => true], 5, true);
pe_check('bought in the old system, first pack on this site in week 2 (first_site_pack_next): Star at the 5th close pays Superstar',
    cents($r[4], 'S', 'Rank') === 2500 && cents($r[4], 'S', 'Superstar') === 2500, json_encode($r[4]['lines']));
$r = $starB([], 3, true);
pe_check('... a partner who bought before and is sent neither field gets no Superstar from a pack in the plan (as before)',
    cents($r[2], 'S', 'Rank') === 2500 && cents($r[2], 'S', 'Superstar') === 0);
pe_check('first_site_pack_at or first_site_pack_next only for a partner who bought before, not both, and the pack before the close',
    throws(fn () => run([['partners' => [P('S', null, null, null, ['first_site_pack_next' => true])]]]))
    && throws(fn () => run([['partners' => [P('S', null, null, null, ['bought_before' => true, 'first_site_pack_at' => at(0), 'first_site_pack_next' => true])]]]))
    && throws(fn () => run([['partners' => [P('S', null, null, null, ['bought_before' => true, 'first_site_pack_at' => cl(1)])]]])));

echo $failures === 0 ? "All plan engine checks passed.\n" : "{$failures} plan engine check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
