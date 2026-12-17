<?php
declare(strict_types=1);

/*
 * The Upward Reward Plan pay engine (step 4 of the build, 17 December 2026).
 *
 * One plain function with no database: last week's state and this week's partners and orders go in; the pay lines
 * and the new state come out. plan_engine_close() never reads the clock, the settings or the database, so the same
 * input always gives the same output, and a week can be worked out again at any time (a refund, or a Smartship paid
 * inside its 7 days, is handled by working the weeks out again with plan_engine_rerun() and paying or taking back the
 * difference with plan_engine_settle()).
 *
 * It sits beside the v4 engine (m/inc/compensation_v2.php) and pays nobody by itself. The setting comp.engine
 * (v4 / shadow / live, default v4) and COMMISSIONS_ENABLED decide later whether anything it works out is ever posted.
 *
 * Units inside: points in thousandths of a point, money in cents, the week's sales in hundredths of a cent, all
 * whole numbers. The weekly cap's cut is floor(before x room / cuttable), worked out exactly (bcmath when a product
 * passes 64 bits): the document's "same exact factor ... rounded down to the cent". The simulator works the factor to
 * 28 significant digits, which can pay 1 cent less when the exact figure is a whole cent; the golden teams never hit
 * that. Every payment is rounded to the cent on its own, half up; pool shares and cut lines round down.
 *
 * Proven against the simulator (upward-plans/reward-plan-v5/calib/K/plan8_sim.py, config kBEST) on the golden teams
 * in tests/fixtures/plan_engine: every partner, every week, every way of earning, to the cent
 * (tests/plan_engine_golden_test.php), plus the hand-made cases in tests/plan_engine_test.php.
 */

require_once __DIR__.'/plan_engine_rules.php';

const PLAN_ENGINE_SIDES = ['left', 'right'];

final class PlanEngineInputError extends InvalidArgumentException
{
}

function plan_engine_state_new(): array
{
    return [
        'family' => PLAN_ENGINE_FAMILY,
        'week' => 0,              // closes worked out so far
        'last_close' => null,     // UTC 'Y-m-d H:i:s' of the last close
        'p' => [],                // id => [e enroller, par parent, s side, ks side under the enroller, dl hold deadline, on]
        'slot' => [],             // "parent|side" => id
        'bought' => [],           // id => true once a pack is bought (old buyers from the start)
        'fpw' => [],              // id => week of the first pack bought on the new site (Superstar); null: bought before
                                  // the plan in the old system, and their first pack on this site will set it
        'kb' => [],               // id => [left => n, right => n] personal enrollees who bought, by side
        'own' => [],              // id => [week => own points]
        'carry' => [],            // id => [left => [[week, pay points, full points], ...], right => [...]]
        'held' => [],             // id => [Fast Start cents, ...] held for a free sign-up
        'heldm' => [],            // id => [mentorship cents, ...] held for a free sign-up
        'seen' => [],             // customer id => true once they ordered
        'mcust' => [],            // id => repeat customers' points this month
        'cbpaid' => [],           // id => customer bonus cents paid this month
        'reached' => [],          // id => highest rank hit at an active close (old titles count)
        'title' => [],            // id => highest rank hit at any close (shown as the title)
        'halves' => [],           // "id|rank" => 'YYYY-MM' the month whose last close decides the second half
        'mlevels' => [],          // id => [level, ...] this month's active closes at a rank already reached
        'lived' => [],            // "id|rank|year" => Lifestyle payments made
        'owed' => [],             // id => [way => award cents cut by the cap and still owed]
    ];
}

/* ------------------------------------------------------------------ whole-number helpers */

/* Points as the plan keeps them (2 decimals at most, under a billion) in thousandths of a point. */
function plan_engine_points(string|int|float $v): int
{
    $s = trim((string)$v);
    if (!preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/', $s, $m)) throw new PlanEngineInputError("bad points: {$s}");
    return (int)$m[1] * 1000 + (int)str_pad($m[2] ?? '', 3, '0');
}

/* Dollars and cents (under ten billion dollars) in cents. */
function plan_engine_cents(string|int|float $v): int
{
    $s = trim((string)$v);
    if (!preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/', $s, $m)) throw new PlanEngineInputError("bad amount: {$s}");
    return (int)$m[1] * 100 + (int)str_pad($m[2] ?? '', 2, '0');
}

/* A flag from the loader: true or false (or 1 or 0); anything else is refused, so 'false' is never read as yes. */
function plan_engine_flag(mixed $v, string $what): bool
{
    if ($v === true || $v === 1 || $v === '1') return true;
    if ($v === false || $v === 0 || $v === '0') return false;
    throw new PlanEngineInputError("{$what} must be true or false");
}

/* A partner id: a non-empty string or whole number without '|' (it joins keys inside the state). */
function plan_engine_id(mixed $v, string $what): string
{
    if (!is_string($v) && !is_int($v)) throw new PlanEngineInputError("{$what} must be a string or a whole number");
    $id = (string)$v;
    if ($id === '' || str_contains($id, '|')) throw new PlanEngineInputError("{$what} is empty or contains '|': {$id}");
    return $id;
}

function plan_engine_money(int $cents): string
{
    $sign = $cents < 0 ? '-' : '';
    $c = abs($cents);
    return $sign.intdiv($c, 100).'.'.str_pad((string)($c % 100), 2, '0', STR_PAD_LEFT);
}

function plan_engine_points_text(int $mp): string
{
    $s = intdiv($mp, 1000).'.'.str_pad((string)($mp % 1000), 3, '0', STR_PAD_LEFT);
    return rtrim(rtrim($s, '0'), '.');
}

/* num / den rounded half up (num >= 0, den > 0). */
function plan_engine_div_up(int $num, int $den): int
{
    return intdiv(2 * $num + $den, 2 * $den);
}

/* num * a / b that must come out whole (a pack's half points, a customer's fifth). */
function plan_engine_exact(int $num, int $a, int $b): int
{
    $x = $num * $a;
    if ($x % $b !== 0) throw new PlanEngineInputError('points do not divide exactly; use whole or half points');
    return intdiv($x, $b);
}

/* a * b / c rounded down, exactly, for whole numbers a, b >= 0 and c > 0 (bcmath once the product passes 64 bits). */
function plan_engine_muldiv_floor(int $a, int $b, int $c): int
{
    if ($a < 0 || $b < 0 || $c <= 0) throw new LogicException('plan_engine_muldiv_floor needs a, b >= 0 and c > 0');
    if ($a === 0 || $b === 0) return 0;
    if ($a <= intdiv(PHP_INT_MAX, $b)) return intdiv($a * $b, $c);
    $q = bcdiv(bcmul((string)$a, (string)$b, 0), (string)$c, 0);
    if (bccomp($q, (string)PHP_INT_MAX, 0) > 0) throw new PlanEngineInputError('an amount is too large to work out');
    return (int)$q;
}

/* a * b / c that must come out whole (the full points left in a carry entry after part of it is matched). */
function plan_engine_muldiv_exact(int $a, int $b, int $c): int
{
    $q = plan_engine_muldiv_floor($a, $b, $c);
    $whole = $b === 0 || $a <= intdiv(PHP_INT_MAX, $b)
        ? $q * $c === $a * $b
        : bccomp(bcmul((string)$q, (string)$c, 0), bcmul((string)$a, (string)$b, 0), 0) === 0;
    if (!$whole) throw new LogicException('carry points do not divide exactly');
    return $q;
}

/* a / b === c / d for whole numbers a, c >= 0 and b, d > 0, without 64-bit overflow. */
function plan_engine_same_ratio(int $a, int $b, int $c, int $d): bool
{
    if ($a <= intdiv(PHP_INT_MAX, $d) && $c <= intdiv(PHP_INT_MAX, $b)) return $a * $d === $c * $b;
    return bccomp(bcmul((string)$a, (string)$d, 0), bcmul((string)$c, (string)$b, 0), 0) === 0;
}

/* ------------------------------------------------------------------ dates */

function plan_engine_ts(string $utc): int
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $utc, new DateTimeZone('UTC'));
    if (!$d || $d->format('Y-m-d H:i:s') !== $utc) throw new PlanEngineInputError("bad time: {$utc}");
    return $d->getTimestamp();
}

function plan_engine_utc(int $ts): string
{
    return gmdate('Y-m-d H:i:s', $ts);
}

/* Lagos date of a UTC time ('Y-m-d'); Nigeria keeps UTC+1 all year. */
function plan_engine_lagos_date(int $ts, array $rules): string
{
    return gmdate('Y-m-d', $ts + 3600 * (int)$rules['lagos_utc_offset_hours']);
}

/* The close a UTC time belongs to: a week runs from Monday 22:00:00 UTC up to, not including, the next. */
function plan_engine_close_of(string $paidAtUtc, array $rules): string
{
    $ts = plan_engine_ts($paidAtUtc);
    [$h, $i, $s] = array_map('intval', explode(':', $rules['close_time_utc']));
    $day = gmdate('Y-m-d', $ts);
    $dow = (int)gmdate('N', $ts);
    $close = plan_engine_ts($day.' '.$rules['close_time_utc']) + 86400 * ((int)$rules['close_weekday'] - $dow);
    while ($close <= $ts) $close += 7 * 86400;
    while ($close - 7 * 86400 > $ts) $close -= 7 * 86400;
    return plan_engine_utc($close);
}

/* The end of a free sign-up's 28 days: the start of day 29 in Lagos, as UTC. Day 28 counts. */
function plan_engine_hold_deadline(string $fromUtc, array $rules): string
{
    $date = plan_engine_lagos_date(plan_engine_ts($fromUtc), $rules);
    $start = plan_engine_ts($date.' 00:00:00') - 3600 * (int)$rules['lagos_utc_offset_hours'];
    return plan_engine_utc($start + 86400 * ((int)$rules['hold_days'] + 1));
}

/* ------------------------------------------------------------------ the tree */

function plan_engine_join(array &$st, array $p, array $rules, int $wk, int $closeTs): void
{
    $id = plan_engine_id($p['id'] ?? '', 'partner id');
    if (isset($st['p'][$id])) throw new PlanEngineInputError("partner joined twice: {$id}");
    $e = isset($p['enroller']) ? plan_engine_id($p['enroller'], "{$id}: enroller") : null;
    $par = isset($p['parent']) ? plan_engine_id($p['parent'], "{$id}: parent") : null;
    $side = $p['side'] ?? null;
    if (!array_key_exists('country_on', $p)) throw new PlanEngineInputError("{$id}: country_on is required");
    $on = plan_engine_flag($p['country_on'], "{$id}: country_on");
    $boughtBefore = isset($p['bought_before']) && plan_engine_flag($p['bought_before'], "{$id}: bought_before");
    $title = $p['title'] ?? 0;
    if (is_string($title) && preg_match('/^\d$/', $title)) $title = (int)$title;
    if (!is_int($title) || $title < 0 || $title > 8) throw new PlanEngineInputError("{$id}: title must be a whole number 0 to 8");
    $holdFrom = $p['hold_from'] ?? $p['signup_at'] ?? null;
    if ($holdFrom === null && !$boughtBefore) {
        throw new PlanEngineInputError("{$id}: signup_at (or hold_from) is required for a partner who has not bought");
    }
    if ($e !== null && !isset($st['p'][$e])) throw new PlanEngineInputError("{$id}: enroller {$e} unknown");
    if ($par !== null) {
        if (!isset($st['p'][$par])) throw new PlanEngineInputError("{$id}: parent {$par} unknown");
        if (!in_array($side, PLAN_ENGINE_SIDES, true)) throw new PlanEngineInputError("{$id}: side must be left or right");
        if (isset($st['slot'][$par.'|'.$side])) throw new PlanEngineInputError("{$id}: {$par} {$side} is taken");
        $st['slot'][$par.'|'.$side] = $id;
    } elseif ($side !== null) {
        throw new PlanEngineInputError("{$id}: a side needs a parent");
    }
    $ks = null;                        // the side of the enroller's binary team this partner is in, if any
    if ($e !== null) {
        $cur = $id; $curPar = $par; $curSide = $side;
        while ($curPar !== null) {
            if ($curPar === $e) { $ks = $curSide; break; }
            $cur = $curPar;
            $curPar = $st['p'][$cur]['par'];
            $curSide = $st['p'][$cur]['s'];
        }
    }
    $st['p'][$id] = [
        'e' => $e, 'par' => $par, 's' => $side, 'ks' => $ks,
        'dl' => $holdFrom !== null ? plan_engine_hold_deadline((string)$holdFrom, $rules) : null,
        'on' => $on,
    ];
    if ($title > 0) { $st['reached'][$id] = $title; $st['title'][$id] = $title; }
    if ($boughtBefore) plan_engine_mark_bought($st, $id, null);
    /* Superstar counts from the first pack bought on this site. For a partner who bought before the plan: when it came
       before they join (first_site_pack_at), or their first pack in the plan when they have not bought one here yet. */
    if (isset($p['first_site_pack_at']) || !empty($p['first_site_pack_next'])) {
        if (!$boughtBefore) throw new PlanEngineInputError("{$id}: first_site_pack_at and first_site_pack_next are for a partner who bought before");
        if (isset($p['first_site_pack_at'])) {
            if (!empty($p['first_site_pack_next'])) throw new PlanEngineInputError("{$id}: first_site_pack_at or first_site_pack_next, not both");
            $at = plan_engine_ts((string)$p['first_site_pack_at']);
            if ($at >= $closeTs) throw new PlanEngineInputError("{$id}: first_site_pack_at is not before this close");
            $st['fpw'][$id] = $wk - intdiv($closeTs - plan_engine_ts(plan_engine_close_of(plan_engine_utc($at), $rules)), 7 * 86400);
        } else {
            $st['fpw'][$id] = null;
        }
    }
}

function plan_engine_mark_bought(array &$st, string $id, ?int $week): void
{
    if (isset($st['bought'][$id])) return;
    $st['bought'][$id] = true;
    if ($week !== null) $st['fpw'][$id] = $week;
    $p = $st['p'][$id];
    if ($p['e'] !== null && $p['ks'] !== null) {
        $st['kb'][$p['e']][$p['ks']] = ($st['kb'][$p['e']][$p['ks']] ?? 0) + 1;
    }
}

/*
 * Unpaid points arrive in the order they were bought and are used oldest first. A new entry is merged into the last
 * one when both arrived the same week at the same ratio of full points to pay points: used in order, that pays and
 * leaves exactly what separate entries would.
 */
function plan_engine_carry_add(?array &$side, int $week, int $pay, int $full): void
{
    if ($side) {
        $i = count($side) - 1;
        if ($side[$i][0] === $week && plan_engine_same_ratio($side[$i][2], $side[$i][1], $full, $pay)) {
            $side[$i][1] += $pay;
            $side[$i][2] += $full;
            return;
        }
    }
    $side[] = [$week, $pay, $full];
}

/* ------------------------------------------------------------------ the weekly close */

/*
 * $week = [
 *   'close_at' => 'Y-m-d 22:00:00' (UTC, a Monday; one week after the last close),
 *   'partners' => [[id, enroller, parent, side, signup_at, country_on, hold_from?, bought_before?, title?], ...]
 *                 (keyed arrays; new partners, an enroller and parent must already be in). country_on is required
 *                 (true or false); signup_at, or hold_from, is required unless bought_before is true. Ids are strings
 *                 or whole numbers without '|'; title is 0 to 8. For a partner who bought before, Superstar counts
 *                 from their first pack on this site: first_site_pack_at when it came before this close, or
 *                 first_site_pack_next => true when they have not bought one here yet (their first pack sets it).
 *   'country' => [id => bool, ...] (changes to a partner's country switch),
 *   'orders' => [[ref, kind pack|reorder|customer, buyer, customer?, price, points, paid_at, activated_at?], ...];
 *               a customer order's buyer is the partner whose customer ordered. They are worked out in paid_at order
 *               (orders paid in the same second keep their list order, so a Starter and a reorder bottle in one
 *               order can be sent as two lines with one ref). Every order carries points (2 decimals at most) and a
 *               price of at least $30 for every 25 points; the week's sales are the prices paid. A pack of 25 or 50
 *               points (the Starter and the Personal) is a first pack only. activated_at, on a pack only, is when the
 *               buyer's bank-transfer proof was uploaded: the 28-day hold is judged on it ("a proof uploaded before
 *               the deadline counts"), while paid_at (when staff applied the transfer) decides the week.
 *               sold_points, on a pack only, is its points as sold when a part refund took some off: a Standard or
 *               Premium cut to 25 or 50 points is still bought again freely (the first-pack-only check reads it).
 *   'pending' => [id => proof uploaded at, ...] partners whose pack is waiting for a bank transfer to be applied,
 *               with a proof uploaded before the close. Their held Fast Start and mentorship are kept past the
 *               28 days while the proof was uploaded in time; sent every week until the order is paid or refused.
 * ]
 * Returns ['lines' => [[who, way, cents, before_cut_cents, note], ...], 'state' => ..., 'summary' => ...,
 *          'partners' => [id => figures for the statement]].
 *
 * A partner whose own country is off (and pay_partners_in_off_countries is false) is paid nothing, and the points
 * under them still pass up. What they would have earned that week is lost: Fast Start, mentorship, retail, customer
 * bonus, binary, unilevel, pool, Lifestyle, a second award half, and the mentorship and match on their unpaid Fast
 * Start and unilevel. What can be paid only once or a few times is not used up while off: a rank hit while off is
 * not "reached" (its award and Superstar wait for a hit while on), the Lifestyle count counts only payments made, and
 * they take no pool shares. Award money owed from a capped week waits until their country is on again.
 */
function plan_engine_close(array $state, array $week, array $rules): array
{
    if (($state['family'] ?? '') !== PLAN_ENGINE_FAMILY || ($rules['plan_family'] ?? '') !== PLAN_ENGINE_FAMILY) {
        throw new PlanEngineInputError('state or rules are not this plan family');
    }
    foreach (plan_engine_state_new() as $key => $_) {
        if (!array_key_exists($key, $state)) throw new PlanEngineInputError("the saved state has no {$key}");
    }
    /* Rules read in order (first or last match wins, owed money paid back way by way) must be lists, so the
       fingerprint, which sorts keyed arrays, can never be the same for two rules that pay differently. */
    foreach (['ranks', 'binary_rates', 'customer_bonus', 'owed_when_cut', 'never_cut'] as $key) {
        if (!is_array($rules[$key] ?? null) || !array_is_list($rules[$key])) throw new PlanEngineInputError("rules: {$key} must be a list");
    }
    $st = $state;
    $closeAt = (string)($week['close_at'] ?? '');
    $closeTs = plan_engine_ts($closeAt);
    if (plan_engine_close_of(plan_engine_utc($closeTs - 1), $rules) !== $closeAt) {
        throw new PlanEngineInputError("{$closeAt} is not a weekly close time");
    }
    if ($st['last_close'] !== null && plan_engine_ts($st['last_close']) + 7 * 86400 !== $closeTs) {
        throw new PlanEngineInputError("{$closeAt} does not follow the last close {$st['last_close']}");
    }
    $wk = $st['week'] + 1;
    $openTs = $closeTs - 7 * 86400;

    foreach ($week['partners'] ?? [] as $p) plan_engine_join($st, $p, $rules, $wk, $closeTs);
    foreach ($week['country'] ?? [] as $id => $flag) {
        if (!isset($st['p'][(string)$id])) throw new PlanEngineInputError("country switch for unknown partner {$id}");
        $st['p'][(string)$id]['on'] = plan_engine_flag($flag, "country switch for {$id}");
    }
    $pendingTs = [];
    foreach ($week['pending'] ?? [] as $id => $at) {
        $id = (string)$id;
        if (!isset($st['p'][$id])) throw new PlanEngineInputError("pending proof for unknown partner {$id}");
        $ts = plan_engine_ts((string)$at);
        if ($ts >= $closeTs) throw new PlanEngineInputError("pending proof for {$id} was uploaded after the close");
        $pendingTs[$id] = $ts;
    }
    $orders = [];
    foreach (array_values($week['orders'] ?? []) as $i => $o) {
        if (!is_array($o)) throw new PlanEngineInputError('an order must be a keyed array');
        $orders[] = [plan_engine_ts((string)($o['paid_at'] ?? '')), $i, $o];
    }
    usort($orders, static fn (array $x, array $y): int => [$x[0], $x[1]] <=> [$y[0], $y[1]]);
    /* A pack applied this week whose proof was uploaded earlier counts as a waiting proof from the upload, so a recruit's
       pack paid between the upload and the apply keeps its held money until the buyer's own pack releases it. */
    foreach ($orders as [$t, , $o]) {
        if (($o['kind'] ?? '') !== 'pack' || !isset($o['activated_at'])) continue;
        $who = (string)($o['buyer'] ?? '');
        $act = plan_engine_ts((string)$o['activated_at']);
        if (isset($st['p'][$who]) && $act <= $t && (!isset($pendingTs[$who]) || $act < $pendingTs[$who])) $pendingTs[$who] = $act;
    }

    $payOff = !empty($rules['pay_partners_in_off_countries']);
    $P = &$st['p'];
    $isOn = static function (string $w) use (&$P, $payOff): bool { return $payOff || $P[$w]['on']; };
    /* A free sign-up's 28 days are still open at $t, or a proof uploaded inside them is waiting to be applied. */
    $holdOpen = static function (string $w, int $t) use (&$P, $pendingTs): bool {
        if ($P[$w]['dl'] === null) return false;
        $d = plan_engine_ts($P[$w]['dl']);
        return $t < $d || (isset($pendingTs[$w]) && $pendingTs[$w] < $d);
    };
    $ups = [];      // placement ancestors with the side, nearest first (worked out once per close)
    $upsOf = static function (string $w) use (&$P, &$ups): array {
        if (isset($ups[$w])) return $ups[$w];
        $out = [];
        $cur = $w;
        while (($par = $P[$cur]['par']) !== null) { $out[] = [$par, $P[$cur]['s']]; $cur = $par; }
        return $ups[$w] = $out;
    };
    $lines = [];     // enrollment ancestors, nearest first
    $lineOf = static function (string $w) use (&$P, &$lines): array {
        if (isset($lines[$w])) return $lines[$w];
        $out = [];
        $cur = $P[$w]['e'];
        while ($cur !== null) { $out[] = $cur; $cur = $P[$cur]['e']; }
        return $lines[$w] = $out;
    };

    [$pbN, $pbD] = $rules['pack_binary_share'];
    [$coN, $coD] = $rules['customer_own_share'];
    [$cbN, $cbD] = $rules['customer_binary_share'];
    [$fsN, $fsD] = $rules['fast_start_per_point'];
    [$mN, $mD] = $rules['mentorship_share'];
    [$rtN, $rtD] = $rules['retail_per_point'];
    [$sfN, $sfD] = $rules['sales_floor_per_point'];
    $holdM = !empty($rules['hold_mentorship']);

    $sales = 0;                       // hundredths of a cent
    $points = 0; $cpoints = 0;
    $pay = [];                        // [who, way, cents, note]
    $new = []; $gens = []; $stv = []; $legs = []; $retail = [];

    /* Fast Start to $e; mentorship to $e's enroller only on Fast Start that is actually paid ($e's country is on). */
    $fastStart = static function (string $e, int $amt, int $t, string $note) use (&$pay, &$st, $mN, $mD, $holdM, $isOn, $holdOpen): void {
        $pay[] = [$e, 'FS', $amt, $note];
        $g = $st['p'][$e]['e'];
        if ($g === null || !$isOn($e)) return;
        $m = plan_engine_div_up($amt * $mN, $mD);
        if (isset($st['bought'][$g])) {
            $pay[] = [$g, 'Mentorship', $m, $note];
        } elseif ($holdM && $isOn($g) && $holdOpen($g, $t)) {
            $st['heldm'][$g][] = [$m, $note];
        }
    };
    $firstOnly = array_map(static fn ($x): int => plan_engine_points((string)$x), $rules['first_pack_only_points'] ?? []);

    foreach ($orders as [$t, , $o]) {
        $ref = (string)($o['ref'] ?? '');
        $kind = (string)($o['kind'] ?? '');
        $who = (string)($o['buyer'] ?? '');
        if (!isset($P[$who])) throw new PlanEngineInputError("order {$ref}: unknown partner {$who}");
        if ($t < $openTs || $t >= $closeTs) throw new PlanEngineInputError("order {$ref} was paid outside this week");
        if ($kind !== 'pack' && $kind !== 'reorder' && $kind !== 'customer') {
            throw new PlanEngineInputError("order {$ref}: unknown kind {$kind}");
        }
        $price = plan_engine_cents($o['price'] ?? '');
        $pts = plan_engine_points($o['points'] ?? '');
        if ($pts <= 0) throw new PlanEngineInputError("order {$ref}: an order needs points");
        if ($price * 1000 * $sfD < $pts * 100 * $sfN) {
            throw new PlanEngineInputError("order {$ref}: \$".plan_engine_money($price).' is under the plan floor for '
                .plan_engine_points_text($pts).' points');
        }
        $actTs = $t;                  // the time the 28-day hold is judged on
        if (isset($o['activated_at'])) {
            if ($kind !== 'pack') throw new PlanEngineInputError("order {$ref}: activated_at is for a pack only");
            $actTs = plan_engine_ts((string)$o['activated_at']);
            if ($actTs > $t) throw new PlanEngineInputError("order {$ref}: activated_at is after paid_at");
        }
        if ($sales > intdiv(PHP_INT_MAX, 100) - $price * 100) throw new PlanEngineInputError('the week\'s sales are too large to work out');
        $sales += $price * 100;
        if ($kind === 'customer') {
            $cust = (string)($o['customer'] ?? '');
            if ($cust === '') throw new PlanEngineInputError("order {$ref}: a customer order needs the customer");
            $points += $pts;
            $cpoints += $pts;
            $st['own'][$who][$wk] = ($st['own'][$who][$wk] ?? 0) + plan_engine_exact($pts, $coN, $coD);
            $retail[] = [$who, $pts, $ref];
            $bp = plan_engine_exact($pts, $cbN, $cbD);
            foreach ($upsOf($who) as [$a, $s]) {
                plan_engine_carry_add($st['carry'][$a][$s], $wk, $bp, $bp);
                $new[$a][$s] = ($new[$a][$s] ?? 0) + $bp;
            }
            if (isset($st['seen'][$cust])) $st['mcust'][$who] = ($st['mcust'][$who] ?? 0) + $pts;
            $st['seen'][$cust] = true;
            continue;
        }
        $sold = $pts;                 // a pack's points as sold: a part refund keeps a Standard or Premium what it was
        if (isset($o['sold_points'])) {
            if ($kind !== 'pack') throw new PlanEngineInputError("order {$ref}: sold_points is for a pack only");
            $sold = plan_engine_points($o['sold_points']);
            if ($sold < $pts) throw new PlanEngineInputError("order {$ref}: sold_points is less than points");
        }
        if ($kind === 'pack' && isset($st['bought'][$who]) && in_array($sold, $firstOnly, true)) {
            throw new PlanEngineInputError("order {$ref}: a pack of ".plan_engine_points_text($sold)
                ." points is a first pack only, and {$who} has bought one");
        }
        $points += $pts;
        $st['own'][$who][$wk] = ($st['own'][$who][$wk] ?? 0) + $pts;
        if ($kind === 'pack') {
            if (array_key_exists($who, $st['fpw']) && $st['fpw'][$who] === null) $st['fpw'][$who] = $wk;
            if (!isset($st['bought'][$who])) {
                plan_engine_mark_bought($st, $who, $wk);
                $dl = $P[$who]['dl'];
                $inTime = $dl !== null && $actTs < plan_engine_ts($dl);
                $held = $st['held'][$who] ?? [];
                $heldM = $st['heldm'][$who] ?? [];
                unset($st['held'][$who], $st['heldm'][$who]);
                if ($inTime) {
                    foreach ($held as [$amt, $note]) $fastStart($who, $amt, $actTs, $note);
                    foreach ($heldM as [$amt, $note]) $pay[] = [$who, 'Mentorship', $amt, $note];
                }
            }
            $stv[$who] = ($stv[$who] ?? 0) + $pts;
            $e = $P[$who]['e'];
            if ($e !== null) {
                $amt = plan_engine_div_up($pts * 100 * $fsN, 1000 * $fsD);
                if (isset($st['bought'][$e])) {
                    $fastStart($e, $amt, $actTs, $ref);
                } elseif ($isOn($e) && $holdOpen($e, $actTs)) {
                    $st['held'][$e][] = [$amt, $ref];
                }
            }
        }
        $bp = $kind === 'pack' ? plan_engine_exact($pts, $pbN, $pbD) : $pts;
        foreach ($upsOf($who) as [$a, $s]) {
            plan_engine_carry_add($st['carry'][$a][$s], $wk, $bp, $pts);
            $new[$a][$s] = ($new[$a][$s] ?? 0) + $pts;
        }
        $below = $who;
        foreach ($lineOf($who) as $g => $a) {
            $gens[$a][$g + 1] = ($gens[$a][$g + 1] ?? 0) + $pts;
            $stv[$a] = ($stv[$a] ?? 0) + $pts;
            $legs[$a][$below] = ($legs[$a][$below] ?? 0) + $pts;
            $below = $a;
        }
    }

    /* ------------------------------------------------------------ the close */
    $own = [];
    $span = (int)$rules['own_points_closes'];
    foreach ($st['own'] as $w => $byWeek) {
        foreach ($byWeek as $k => $v) if ($k <= $wk - $span) unset($st['own'][$w][$k]);
        if (!$st['own'][$w]) { unset($st['own'][$w]); continue; }
        $own[$w] = array_sum($st['own'][$w]);
    }
    $o28 = static fn (string $w): int => isset($st['bought'][$w]) ? ($own[$w] ?? 0) : 0;
    $activeMp = (int)$rules['active_points'] * 1000;
    $carryMp = (int)$rules['carry_points'] * 1000;
    $full = static fn (string $w): bool => isset($st['bought'][$w]) && ($own[$w] ?? 0) >= $activeMp;

    foreach ($retail as [$w, $pts, $ref]) {
        if (isset($st['bought'][$w])) $pay[] = [$w, 'Retail', plan_engine_div_up($pts * 100 * $rtN, 1000 * $rtD), $ref];
    }
    /* Held money whose 28 days are over is cancelled, unless a proof uploaded inside them is waiting to be applied. */
    foreach (['held', 'heldm'] as $k) {
        foreach (array_keys($st[$k]) as $w) {
            if (!$holdOpen((string)$w, $closeTs)) unset($st[$k][$w]);
        }
    }
    $oldest = $wk - (int)$rules['carry_closes'];
    $cleared = [];
    foreach (array_keys($st['carry']) as $w) {
        if (isset($st['bought'][$w]) && $o28((string)$w) >= $carryMp) {
            foreach (PLAN_ENGINE_SIDES as $s) {
                if (!isset($st['carry'][$w][$s])) continue;
                $st['carry'][$w][$s] = array_values(array_filter($st['carry'][$w][$s], static fn ($b) => $b[0] > $oldest));
                if (!$st['carry'][$w][$s]) unset($st['carry'][$w][$s]);
            }
            if (!$st['carry'][$w]) unset($st['carry'][$w]);
        } else {
            $cleared[$w] = true;
            unset($st['carry'][$w]);
        }
    }

    /* Rank hit this week. */
    $hit = [];
    $ranks = $rules['ranks'];
    foreach ($st['bought'] as $w => $_) {
        $w = (string)$w;
        $small = isset($new[$w]) ? min($new[$w]['left'] ?? 0, $new[$w]['right'] ?? 0) : 0;
        $big = isset($legs[$w]) ? max($legs[$w]) : 0;
        $h = 0;
        foreach ($ranks as [$r, , $needSmall, $needStv, $legCap]) {
            if ($r === 0) continue;
            if ($small >= $needSmall * 1000 && ($stv[$w] ?? 0) - max($big - $legCap * 1000, 0) >= $needStv * 1000) $h = $r;
        }
        $hit[$w] = $h;
    }
    $hitOf = static fn (string $w): int => $hit[$w] ?? 0;

    /* Unilevel and leadership match. */
    foreach ($hit as $w => $h) {
        $w = (string)$w;
        if (!$h || !$full($w)) continue;
        foreach ($rules['unilevel'] as $g => [$need, $pct]) {
            $v = $gens[$w][$g] ?? 0;
            if ($h < $need || !$v) continue;
            $pay[] = [$w, 'Unilevel', plan_engine_div_up($v * $pct, 1000), 'gen '.$g];
            if (!$isOn($w)) continue;     // no match on unilevel that is not paid
            foreach (array_slice($lineOf($w), 0, count($rules['match'])) as $i => $a) {
                [$mNeed, $mPct] = $rules['match'][$i + 1];
                if ($hitOf($a) >= $mNeed && $full($a)) {
                    $pay[] = [$a, 'Match', plan_engine_div_up($v * $pct * $mPct, 100000), $w.' gen '.$g];
                }
            }
        }
    }

    /* Rank awards and the month's counts. */
    $lagos = plan_engine_lagos_date($closeTs, $rules);
    $month = substr($lagos, 0, 7);
    $last = substr(plan_engine_lagos_date($closeTs + 7 * 86400, $rules), 0, 7) !== $month;
    [$y, $mo] = array_map('intval', explode('-', $month));
    $nextMonth = $mo === 12 ? sprintf('%04d-01', $y + 1) : sprintf('%04d-%02d', $y, $mo + 1);
    $reachedBefore = $st['reached'];
    $super = array_flip($rules['superstar_ranks']);
    foreach ($hit as $w => $h) {
        $w = (string)$w;
        $act = $full($w);
        $lvl = min($h, $reachedBefore[$w] ?? 0);
        if ($act && $lvl >= 3) $st['mlevels'][$w][] = $lvl;
        if ($h >= 2 && $act && $isOn($w) && $h > ($st['reached'][$w] ?? 0)) {
            $st['reached'][$w] = $h;
            if (isset($rules['award_halves'][$h])) {
                $pay[] = [$w, 'Rank', $rules['award_halves'][$h] * 100, 'rank '.$h.' first half'];
                $st['halves'][$w.'|'.$h] = $nextMonth;
            } else {
                $pay[] = [$w, 'Rank', $rules['awards'][$h] * 100, 'rank '.$h];
                if (isset($super[$h]) && isset($st['fpw'][$w]) && $wk <= $st['fpw'][$w] + (int)$rules['superstar_closes'] - 1) {
                    $pay[] = [$w, 'Superstar', $rules['awards'][$h] * 100, 'rank '.$h];
                }
            }
        }
        if ($h > ($st['title'][$w] ?? 0)) $st['title'][$w] = $h;
    }
    if ($last) {
        foreach ($st['halves'] as $key => $due) {
            if ($due !== $month) continue;
            [$w, $r] = explode('|', (string)$key);
            $r = (int)$r;
            $n = count(array_filter($st['mlevels'][$w] ?? [], static fn ($x) => $x >= $r));
            if ($n >= 2 && $full($w) && $isOn($w)) $pay[] = [$w, 'Rank', $rules['award_halves'][$r] * 100, 'rank '.$r.' second half'];
            unset($st['halves'][$key]);
        }
        $year = substr($month, 0, 4);
        foreach ($st['mlevels'] as $w => $lv) {
            $w = (string)$w;
            if (count($lv) < 2 || !$full($w) || !$isOn($w)) continue;
            rsort($lv);
            $r = 0;
            foreach ($rules['lifestyle'] as $rank => $_) if ($rank <= $lv[1]) $r = max($r, $rank);
            if (!$r) continue;
            [$amount, $most] = $rules['lifestyle'][$r];
            $key = $w.'|'.$r.'|'.$year;
            if (($st['lived'][$key] ?? 0) < $most) {
                $st['lived'][$key] = ($st['lived'][$key] ?? 0) + 1;
                $pay[] = [$w, 'Lifestyle', $amount * 100, 'rank '.$r];
            }
        }
        $st['mlevels'] = [];
    }

    /* Leadership pool: shares of the highest rank already reached at an earlier active close and hit again now. */
    $q = [];
    foreach ($hit as $w => $h) {
        $w = (string)$w;
        $lvl = min($h, $reachedBefore[$w] ?? 0);
        if (isset($rules['pool_shares'][$lvl]) && $full($w) && $isOn($w)) $q[$w] = $rules['pool_shares'][$lvl];
    }
    if ($q) {
        $base = $points - $cpoints;
        $tot = array_sum($q);
        $den = 10 * (int)$rules['pool_points_per_dollar'] * $tot;
        foreach ($q as $w => $sh) $pay[] = [(string)$w, 'Pool', intdiv($base * $sh, $den), $sh.' of '.$tot.' shares'];
    }

    /* Team binary. */
    $maxw = [];
    foreach ($ranks as [$r, , , , , $max]) $maxw[$r] = $max * 100;
    $legMin = (int)$rules['binary_leg_minimum'] * 1000;
    $used = [];
    foreach ($st['bought'] as $w => $_) {
        $w = (string)$w;
        $op = $o28($w);
        if ($op < $carryMp || !isset($st['carry'][$w])) continue;
        $L = $R = $TL = $TR = 0;
        foreach ($st['carry'][$w]['left'] ?? [] as $b) { $L += $b[1]; $TL += $b[2]; }
        foreach ($st['carry'][$w]['right'] ?? [] as $b) { $R += $b[1]; $TR += $b[2]; }
        if ($TL < $legMin || $TR < $legMin) continue;
        if (empty($st['kb'][$w]['left']) || empty($st['kb'][$w]['right'])) continue;
        $rate = 0;
        foreach ($rules['binary_rates'] as [$from, $pct]) if ($op >= $from * 1000) { $rate = $pct; break; }
        $m = min($L, $R);
        $pay[] = [$w, 'Binary', min(plan_engine_div_up($m * $rate, 1000), $maxw[$hitOf($w)]), $rate.'% of '.plan_engine_points_text($m)];
        $used[$w] = $m;
        foreach (PLAN_ENGINE_SIDES as $s) {
            $use = $m;
            $keep = [];
            foreach ($st['carry'][$w][$s] ?? [] as $b) {
                $t = min($use, $b[1]);
                $use -= $t;
                if ($b[1] > $t) $keep[] = [$b[0], $b[1] - $t, plan_engine_muldiv_exact($b[2], $b[1] - $t, $b[1])];
            }
            if ($keep) $st['carry'][$w][$s] = $keep; else unset($st['carry'][$w][$s]);
        }
        if (!$st['carry'][$w]) unset($st['carry'][$w]);
    }

    /* Customer bonus: the month so far, less what this month already paid. */
    foreach ($st['mcust'] as $w => $pts) {
        $w = (string)$w;
        $rate = 0;
        foreach ($rules['customer_bonus'] as [$from, $pct]) {
            if ($from > 0 ? $pts >= $from * 1000 : $pts > 0) { $rate = $pct; break; }
        }
        $due = plan_engine_div_up($pts * $rate, 1000) - ($st['cbpaid'][$w] ?? 0);
        if ($due > 0 && $full($w)) {
            /* While the country is off the week's bonus is lost, not saved up for the week it is switched on. */
            if ($isOn($w)) $pay[] = [$w, 'CustBonus', $due, plan_engine_points_text($pts).' points'];
            $st['cbpaid'][$w] = ($st['cbpaid'][$w] ?? 0) + $due;
        }
    }
    if ($last) { $st['mcust'] = []; $st['cbpaid'] = []; }

    /* A partner whose country is off is not paid. */
    if (!$payOff) {
        $pay = array_values(array_filter($pay, static fn ($x) => $P[$x[0]]['on']));
    }

    /*
     * The weekly cap: 45% of the week's sales. In a cut week every payment that can be cut is multiplied by the same
     * exact factor, room / cuttable, and rounded down to the cent: floor(before x room / cuttable), worked out
     * exactly. Award money cut is owed, by way of earning, and paid back in a later week with room.
     */
    $safe = array_flip($rules['never_cut']);
    $owedWays = array_flip($rules['owed_when_cut']);
    $a = 0; $b = 0;
    foreach ($pay as $x) { if (isset($safe[$x[1]])) $a += $x[2]; else $b += $x[2]; }
    if ($sales > intdiv(PHP_INT_MAX, max((int)$rules['cap_percent'], 1)) || $a > intdiv(PHP_INT_MAX, 10000) || $b > intdiv(PHP_INT_MAX, 10000)) {
        throw new PlanEngineInputError('the week\'s sales or pay are too large to work out');
    }
    $roomMicro = max($sales * (int)$rules['cap_percent'] - $a * 10000, 0);   // millionths of a dollar
    $factor = null;
    $out = [];
    foreach ($pay as $x) $out[] = [$x[0], $x[1], $x[2], $x[2], $x[3]];
    if ($b * 10000 > $roomMicro) {
        $factor = $roomMicro.'/'.($b * 10000);
        foreach ($out as &$x) {
            if (isset($safe[$x[1]])) continue;
            $x[2] = plan_engine_muldiv_floor($x[3], $roomMicro, $b * 10000);
            if (isset($owedWays[$x[1]]) && $x[3] > $x[2]) {
                $st['owed'][$x[0]][$x[1]] = ($st['owed'][$x[0]][$x[1]] ?? 0) + $x[3] - $x[2];
            }
        }
        unset($x);
    } elseif ($st['owed']) {
        /* Only partners whose country is on are paid back; the others keep what they are owed until it is on. Each
           partner's share of the room is worked out on their whole balance, then taken from their ways in the order of
           owed_when_cut (Rank, Superstar, Lifestyle), so every line keeps the way it was earned and the split does not
           depend on how the state was stored. */
        $freeMicro = $roomMicro - $b * 10000;
        $tot = 0;
        foreach ($st['owed'] as $w => $ways) if ($isOn((string)$w)) $tot += array_sum($ways);
        foreach (array_keys($st['owed']) as $w) {
            $w = (string)$w;
            if (!$isOn($w)) continue;
            $owe = array_sum($st['owed'][$w]);
            $amt = $freeMicro >= $tot * 10000 ? $owe : plan_engine_muldiv_floor($owe, $freeMicro, $tot * 10000);
            foreach ($rules['owed_when_cut'] as $way) {
                $c = $st['owed'][$w][$way] ?? 0;
                if ($c <= 0) continue;
                if ($amt <= 0) break;
                $take = min($amt, $c);
                $out[] = [$w, (string)$way, $take, $take, 'owed from a capped week'];
                $amt -= $take;
                $st['owed'][$w][$way] -= $take;
                if ($st['owed'][$w][$way] === 0) unset($st['owed'][$w][$way]);
            }
            if (!$st['owed'][$w]) unset($st['owed'][$w]);
        }
    }
    $out = array_values(array_filter($out, static fn ($x) => $x[2] !== 0 || $x[3] !== 0));

    /* Figures each statement shows. */
    $partners = [];
    foreach ($st['bought'] as $w => $_) {
        $w = (string)$w;
        $op = $o28($w);
        $L = $R = 0;
        foreach ($st['carry'][$w]['left'] ?? [] as $bk) $L += $bk[1];
        foreach ($st['carry'][$w]['right'] ?? [] as $bk) $R += $bk[1];
        if (!$op && !$hitOf($w) && !$L && !$R && !isset($used[$w])) continue;
        $rate = 0;
        foreach ($rules['binary_rates'] as [$from, $pct]) if ($op >= $from * 1000) { $rate = $pct; break; }
        $partners[$w] = ['own_points' => $op, 'rate' => $rate, 'active' => $full($w), 'rank' => $hitOf($w),
            'title' => $st['title'][$w] ?? 0, 'binary_used' => $used[$w] ?? 0, 'carry_left' => $L, 'carry_right' => $R,
            'cleared' => isset($cleared[$w])];
    }

    $paid = 0; $before = 0;
    foreach ($out as $x) { $paid += $x[2]; $before += $x[3]; }
    $st['week'] = $wk;
    $st['last_close'] = $closeAt;
    return [
        'lines' => $out,
        'state' => $st,
        'partners' => $partners,
        'summary' => [
            'week' => $wk, 'close_at' => $closeAt, 'month' => $month, 'month_end' => $last,
            'sales_hundredth_cents' => $sales, 'sales' => plan_engine_money(intdiv($sales, 100)),
            'points' => $points, 'customer_points' => $cpoints,
            'never_cut_cents' => $a, 'cuttable_cents' => $b, 'before_cut_cents' => $before, 'paid_cents' => $paid,
            'cut' => $factor !== null, 'factor' => $factor,       // room / cuttable, both in millionths of a dollar
            'rules' => plan_engine_rules_fingerprint($rules),
        ],
    ];
}

/*
 * Work several weeks out in a row from a saved state (a refund or a late Smartship changes one of them). Each week
 * comes back with its lines, summary and the state after it, so the saved weeks can be replaced.
 */
function plan_engine_rerun(array $state, array $weeks, array $rules): array
{
    $out = [];
    foreach ($weeks as $week) {
        $r = plan_engine_close($state, $week, $rules);
        $out[] = ['close_at' => $r['summary']['close_at'], 'lines' => $r['lines'], 'summary' => $r['summary'], 'state' => $r['state']];
        $state = $r['state'];
    }
    return ['weeks' => $out, 'state' => $state];
}

/* Pay per (week, partner, way): [close_at => [who => [way => cents]]]. */
function plan_engine_cells(array $weeks): array
{
    $cells = [];
    foreach ($weeks as $wk) {
        foreach ($wk['lines'] as [$who, $way, $cents]) {
            $cells[$wk['close_at']][$who][$way] = ($cells[$wk['close_at']][$who][$way] ?? 0) + $cents;
        }
    }
    return $cells;
}

/*
 * What to pay or take back after weeks were worked out again: for every week, partner and way, the new figure less
 * what was paid. Positive lines are paid at the next close, negative lines are taken back from the next pay, both
 * after the cap (the cap runs before clawbacks). Both lists must hold the same weeks: what was paid for a week is its
 * lines plus any earlier settle lines for it, which the caller keeps.
 */
function plan_engine_settle(array $paidWeeks, array $newWeeks): array
{
    $closes = static fn (array $weeks): array => array_map(static fn ($w) => (string)($w['close_at'] ?? ''), array_values($weeks));
    if ($closes($paidWeeks) !== $closes($newWeeks)) {
        throw new PlanEngineInputError('settle compares the same weeks, in the same order, on both sides');
    }
    $old = plan_engine_cells($paidWeeks);
    $new = plan_engine_cells($newWeeks);
    $out = [];
    foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $close) {
        $who = array_unique(array_merge(array_keys($old[$close] ?? []), array_keys($new[$close] ?? [])));
        foreach ($who as $w) {
            $ways = array_unique(array_merge(array_keys($old[$close][$w] ?? []), array_keys($new[$close][$w] ?? [])));
            foreach ($ways as $way) {
                $d = ($new[$close][$w][$way] ?? 0) - ($old[$close][$w][$way] ?? 0);
                if ($d !== 0) $out[] = ['week' => $close, 'who' => (string)$w, 'way' => $way, 'cents' => $d];
            }
        }
    }
    return $out;
}
