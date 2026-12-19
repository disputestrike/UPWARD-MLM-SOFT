<?php
declare(strict_types=1);

/*
 * The Reward Plan's shadow weeks on admin screens (build step 7, m/admin/plan-weeks.php): each stored week, a partner's
 * statement for one week, and a preview of the back office cards. Read only, admins only; partners see none of it yet.
 *
 * Every figure comes from what step 5 stored (m_plan_weeks, m_plan_week_lines, m_plan_corrections). The figures at the
 * close that a week does not keep (own points, the binary rate they gave, the rank hit, carry used and cleared) come
 * from working the week out again from the stored state before it and its stored input, and are shown only when that
 * gives back the stored lines and a state with the stored fingerprint (plan_screens_again()). Points print through
 * plan_engine_points_text() (12.5 stays 12.5), money through plan_engine_money(), from whole numbers only.
 *
 * The plan_screens_load_* functions read the database; the rest take rows and state and return arrays, so tests can
 * call them directly.
 */

require_once __DIR__.'/plan_weeks.php';

function plan_screens_usd(int $cents): string
{
    return ($cents < 0 ? '-$' : '$').plan_engine_money(abs($cents));
}

/* Millionths of a dollar as dollars, exactly (the cap, 45% of the week's sales, can end in half a cent). */
function plan_screens_usd_micro(int $micro): string
{
    $rest = $micro % 10000;
    return plan_screens_usd(intdiv($micro, 10000)).($rest === 0 ? '' : rtrim(str_pad((string)$rest, 4, '0', STR_PAD_LEFT), '0'));
}

/* A UTC close as Lagos time: "Mon 21 Dec 2026, 11 pm". */
function plan_screens_lagos(string $utc, array $rules): string
{
    return gmdate('D j M Y, g a', plan_engine_ts($utc) + 3600 * (int)$rules['lagos_utc_offset_hours']);
}

function plan_screens_rank_name(int $rank, array $rules): string
{
    foreach ($rules['ranks'] as [$r, $name]) if ((int)$r === $rank) return (string)$name;
    return 'Rank '.$rank;
}

function plan_screens_way_label(string $way): string
{
    return PLAN_ENGINE_WAYS[$way] ?? $way;
}

/* A share of the rules ([1, 5]) as a percent ("20%"), when it is a whole percent. */
function plan_screens_percent(array $share): string
{
    [$n, $d] = array_map('intval', $share);
    return $d > 0 && (100 * $n) % $d === 0 ? intdiv(100 * $n, $d).'%' : '';
}

/* The cents a $1.00 line that can be cut was paid in a capped week: floor(100 x room / cuttable), the engine's own cut.
   null in a week the cap did not cut. */
function plan_screens_cents_on_dollar(array $summary): ?int
{
    if (empty($summary['cut']) || !preg_match('/^(\d+)\/(\d+)$/', (string)($summary['factor'] ?? ''), $m) || (int)$m[2] <= 0) return null;
    return plan_engine_muldiv_floor(100, (int)$m[1], (int)$m[2]);
}

/* The time of close number $wk (1 = the first close). */
function plan_screens_close_of(string $firstClose, int $wk): string
{
    return plan_engine_utc(plan_engine_ts($firstClose) + ($wk - 1) * 7 * 86400);
}

/* True when a stored week was worked out with these rules. Figures read from the rules (the cap, the rates) are shown
   only then. */
function plan_screens_same_rules(array $row, array $rules): bool
{
    return hash_equals(plan_engine_rules_fingerprint($rules), (string)($row['rules_fingerprint'] ?? ''));
}

/*
 * One stored week for its page, from its row and the lines the operator may see ([[who, way, cents, before, note], ...]):
 * the week's own figures, and totals per way and per partner of those lines. The cap is null when the week was worked
 * out with other rules.
 */
function plan_screens_week(array $row, array $lines, array $rules): array
{
    $s = json_decode((string)$row['summary_json'], true) ?: [];
    $hc = (int)($s['sales_hundredth_cents'] ?? 0);
    $same = plan_screens_same_rules($row, $rules);
    $ways = [];
    $partners = [];
    $paid = 0;
    $before = 0;
    foreach ($lines as [$who, $way, $cents, $bc]) {
        $ways[$way] ??= ['label' => plan_screens_way_label((string)$way), 'lines' => 0, 'before' => 0, 'paid' => 0];
        $ways[$way]['lines']++;
        $ways[$way]['before'] += (int)$bc;
        $ways[$way]['paid'] += (int)$cents;
        $partners[(string)$who] ??= ['id' => (string)$who, 'before' => 0, 'paid' => 0];
        $partners[(string)$who]['before'] += (int)$bc;
        $partners[(string)$who]['paid'] += (int)$cents;
        $paid += (int)$cents;
        $before += (int)$bc;
    }
    $order = array_flip(array_keys(PLAN_ENGINE_WAYS));
    uksort($ways, static fn ($a, $b) => [$order[$a] ?? 99, $a] <=> [$order[$b] ?? 99, $b]);
    $partners = array_values($partners);
    usort($partners, static fn ($a, $b) => [$b['paid'], $a['id']] <=> [$a['paid'], $b['id']]);
    return [
        'id' => (int)$row['id'],
        'close_at' => (string)$row['close_at'],
        'lagos' => plan_screens_lagos((string)$row['close_at'], $rules),
        'revision' => (int)$row['revision'],
        'current' => (int)$row['is_current'] === 1,
        'status' => (string)$row['status'],
        'reason' => (string)$row['reason'],
        'sales_cents' => intdiv($hc, 100),
        'cap_percent' => $same ? (int)$rules['cap_percent'] : null,
        'cap_micro' => $same ? $hc * (int)$rules['cap_percent'] : null,
        'cut' => !empty($s['cut']),
        'cents_on_dollar' => plan_screens_cents_on_dollar($s),
        'before_cut_cents' => (int)($s['before_cut_cents'] ?? 0),
        'paid_cents' => (int)$row['paid_cents'],
        'ways' => $ways,
        'partners' => $partners,
        'lines_before' => $before,
        'lines_paid' => $paid,
    ];
}

/*
 * One partner's statement for a week: their lines ([[who, way, cents, before, note], ...] as stored), the week's summary
 * and the engine input it was worked out from (for who bought the order a Fast Start, mentorship or retail line is on).
 * Each line: what it is for, from whom when the engine says so, points, rate, earned (before the cut), cut, paid, and
 * star when it is a line the cap cut in a capped week. The week's sentence says the cap only when a line is marked.
 * $shown(id) says whether the operator may see another partner's ID (a country-limited operator sees only their
 * countries'); null shows every ID. $sameRules false (the week was worked out with other rules) leaves out the rates
 * read from the rules.
 */
function plan_screens_statement(array $lines, array $summary, array $input, array $rules, ?callable $shown = null, bool $sameRules = true): array
{
    $see = static fn (string $id): bool => $shown === null || $shown($id);
    $orders = [];
    foreach ($input['orders'] ?? [] as $o) $orders[(string)$o['ref']][(string)$o['kind']] = $o;
    $never = array_flip($rules['never_cut']);
    $cut = !empty($summary['cut']);
    $out = [];
    $earned = 0;
    $paid = 0;
    foreach ($lines as [, $way, $cents, $before, $note]) {
        $way = (string)$way;
        $note = (string)$note;
        $label = plan_screens_way_label($way);
        $from = '';
        $points = '';
        $rate = '';
        if ($note === 'owed from a capped week') {
            $label .= ', owed from a capped week';
        } elseif (in_array($way, ['FS', 'Mentorship', 'Retail'], true)) {
            $o = $orders[$note][$way === 'Retail' ? 'customer' : 'pack'] ?? null;
            if ($way === 'Retail') $from = 'Customer order '.$note;
            elseif (!$o) $from = 'Order '.$note;
            elseif ($see((string)$o['buyer'])) $from = (string)$o['buyer'].', order '.$note;
            if ($o) $points = plan_engine_points_text(plan_engine_points((string)$o['points']));
            if ($sameRules) $rate = match ($way) {
                'FS' => plan_screens_percent($rules['fast_start_per_point']),
                'Mentorship' => plan_screens_percent($rules['mentorship_share']).' of Fast Start',
                default => '$'.(int)$rules['retail_per_point'][0].' per '.(int)$rules['retail_per_point'][1].' points',
            };
        } elseif ($way === 'Binary' && preg_match('/^(\d+)% of ([0-9.]+)$/', $note, $m)) {
            $rate = $m[1].'%';
            $points = $m[2];
            /* the engine pays no more than the rank's binary weekly maximum */
            try { if ((int)$before < plan_engine_div_up(plan_engine_points($m[2]) * (int)$m[1], 1000)) $label .= ', weekly maximum'; } catch (Throwable $e) { /* points the note cannot give */ }
        } elseif ($way === 'CustBonus' && preg_match('/^([0-9.]+) points$/', $note, $m)) {
            $label .= ', repeat customers this month';
            $points = $m[1];
            /* the tier the engine pays these points at */
            if ($sameRules) {
                try {
                    $mp = plan_engine_points($m[1]);
                    foreach ($rules['customer_bonus'] as [$tier, $pct]) if ($tier > 0 ? $mp >= $tier * 1000 : $mp > 0) { $rate = (int)$pct.'%'; break; }
                } catch (Throwable $e) { /* points the note cannot give */ }
            }
        } elseif (in_array($way, ['Rank', 'Superstar', 'Lifestyle'], true) && preg_match('/^rank (\d+)( first half| second half)?$/', $note, $m)) {
            $label .= ': '.plan_screens_rank_name((int)$m[1], $rules).(isset($m[2]) && $m[2] !== '' ? ','.$m[2] : '');
        } elseif ($way === 'Unilevel' && preg_match('/^gen (\d+)$/', $note, $m)) {
            $label .= ', generation '.$m[1];
            $rate = $sameRules && isset($rules['unilevel'][(int)$m[1]]) ? (int)$rules['unilevel'][(int)$m[1]][1].'%' : '';
        } elseif ($way === 'Match' && preg_match('/^(.+) gen (\d+)$/', $note, $m)) {
            $label .= ', generation '.$m[2];
            if ($see($m[1])) $from = $m[1];
        } elseif ($way === 'Pool' && $note !== '') {
            $label .= ', '.$note;
        }
        $out[] = ['way' => $way, 'label' => $label, 'from' => $from, 'points' => $points, 'rate' => $rate,
            'before' => (int)$before, 'cut' => (int)$before - (int)$cents, 'paid' => (int)$cents, 'star' => $cut && !isset($never[$way])];
        $earned += (int)$before;
        $paid += (int)$cents;
    }
    $cents = array_filter($out, static fn ($l) => $l['star']) ? plan_screens_cents_on_dollar($summary) : null;
    return [
        'lines' => $out,
        'earned' => $earned,
        'paid' => $paid,
        'cents_on_dollar' => $cents,
        'sentence' => 'Earned '.plan_screens_usd($earned).'. '
            .($cents !== null ? 'The weekly cap was reached: lines marked * were paid at '.$cents.' cents on the dollar. ' : '')
            .'Paid '.plan_screens_usd($paid).'.',
    ];
}

/*
 * The week worked out again from the stored state before it and its stored input. Returns the engine's result only when
 * it gives back the stored lines, line for line, and a state with the stored fingerprint; else null, and nothing that
 * depends on it is shown.
 */
function plan_screens_again(?array $before, array $input, array $rules, array $storedLines, string $stateSha): ?array
{
    if ($before === null || $stateSha === '') return null;
    try {
        $r = plan_engine_close($before, $input, $rules);
    } catch (Throwable $e) {
        return null;
    }
    $lines = array_map(static fn ($l) => [(string)$l[0], (string)$l[1], (int)$l[2], (int)$l[3], substr((string)$l[4], 0, 190)], $r['lines']);
    if ($lines !== $storedLines) return null;
    return hash_equals($stateSha, hash('sha256', plan_weeks_state_json($r['state']))) ? $r : null;
}

/* Carry that goes at one of the next $weeks closes unless matched first: [[side, pay points, full points, close it goes at], ...]. */
function plan_screens_expiring(array $state, string $who, array $rules, string $firstClose, int $weeks = 4): array
{
    $wk = (int)$state['week'];
    $out = [];
    foreach (PLAN_ENGINE_SIDES as $side) {
        foreach ($state['carry'][$who][$side] ?? [] as [$w, $pay, $full]) {
            $goes = (int)$w + (int)$rules['carry_closes'];
            if ($goes <= $wk + $weeks) $out[] = [$side, (int)$pay, (int)$full, plan_screens_close_of($firstClose, $goes)];
        }
    }
    return $out;
}

/* What the statement shows about the close, from the week worked out again (plan_screens_again()). */
function plan_screens_close_figures(array $again, string $who, array $rules, string $firstClose): array
{
    $f = $again['partners'][$who] ?? [];
    return [
        'own' => (int)($f['own_points'] ?? 0),
        'rate' => (int)($f['rate'] ?? 0),
        'rank' => (int)($f['rank'] ?? 0),
        'title' => (int)($f['title'] ?? ($again['state']['title'][$who] ?? 0)),
        'used' => (int)($f['binary_used'] ?? 0),
        'left' => (int)($f['carry_left'] ?? 0),
        'right' => (int)($f['carry_right'] ?? 0),
        'cleared' => !empty($f['cleared']),
        'expiring' => plan_screens_expiring($again['state'], $who, $rules, $firstClose),
    ];
}

/* Closes after $closeAt whose Lagos date falls in $month ('YYYY-MM'). */
function plan_screens_closes_left(string $closeAt, string $month, array $rules): int
{
    $n = 0;
    for ($t = plan_engine_ts($closeAt) + 7 * 86400; ; $t += 7 * 86400) {
        $m = substr(plan_engine_lagos_date($t, $rules), 0, 7);
        if ($m > $month) return $n;
        if ($m === $month) $n++;
    }
}

/*
 * The back office cards the state after a close can fill, for one partner. $earned: ['before' => cents, 'paid' => cents,
 * 'weeks' => n] over the standing shadow weeks.
 */
function plan_screens_cards(array $state, string $who, array $rules, string $firstClose, array $earned): array
{
    $closeAt = (string)$state['last_close'];
    $month = substr(plan_engine_lagos_date(plan_engine_ts($closeAt), $rules), 0, 7);
    $bought = isset($state['bought'][$who]);
    $own = $bought ? array_sum(array_map('intval', $state['own'][$who] ?? [])) : 0;
    $rate = 0;
    foreach ($rules['binary_rates'] as [$from, $pct]) if ($own >= $from * 1000) { $rate = (int)$pct; break; }
    $marks = [];
    foreach (array_reverse($rules['binary_rates']) as [$from, $pct]) $marks[] = [(int)$from * 1000, (int)$pct];
    $unpaid = [];
    foreach (PLAN_ENGINE_SIDES as $side) {
        $pay = 0; $full = 0;
        foreach ($state['carry'][$who][$side] ?? [] as $b) { $pay += (int)$b[1]; $full += (int)$b[2]; }
        $unpaid[$side] = ['pay' => $pay, 'full' => $full];
    }
    $title = (int)($state['title'][$who] ?? 0);
    $next = null;
    foreach ($rules['ranks'] as [$r, $name, $small, $line]) {
        if ((int)$r === $title + 1) $next = ['rank' => (int)$r, 'name' => (string)$name, 'small' => (int)$small * 1000, 'line' => (int)$line * 1000];
    }
    $halves = [];
    foreach ($state['halves'] as $key => $due) {
        [$id, $r] = explode('|', (string)$key);
        if ($id !== $who) continue;
        $have = (string)$due === $month ? count(array_filter($state['mlevels'][$who] ?? [], static fn ($x) => (int)$x >= (int)$r)) : 0;
        $halves[] = ['rank' => (int)$r, 'name' => plan_screens_rank_name((int)$r, $rules), 'cents' => (int)$rules['award_halves'][(int)$r] * 100,
            'month' => (string)$due, 'have' => $have, 'need' => 2 /* the engine's own count: two active closes in the month */, 'closes_left' => plan_screens_closes_left($closeAt, (string)$due, $rules)];
    }
    $year = substr($month, 0, 4);
    $lived = [];
    foreach ($state['lived'] as $key => $n) {
        [$id, $r, $y] = explode('|', (string)$key);
        if ($id === $who && $y === $year && (int)$n > 0) $lived[] = ['rank' => (int)$r, 'name' => plan_screens_rank_name((int)$r, $rules), 'paid' => (int)$n, 'most' => (int)$rules['lifestyle'][(int)$r][1]];
    }
    $cpts = (int)($state['mcust'][$who] ?? 0);
    $crate = 0;
    $cnext = null;
    foreach ($rules['customer_bonus'] as [$from, $pct]) {
        if ($from > 0 ? $cpts >= $from * 1000 : $cpts > 0) { $crate = (int)$pct; break; }
        $cnext = ['from' => (int)$from * 1000, 'rate' => (int)$pct];      // the lowest tier above, after the loop
    }
    return [
        'close_at' => $closeAt,
        'month' => $month,
        'points' => ['own' => $own, 'rate' => $rate, 'marks' => $marks, 'bought' => $bought],
        'expiring' => plan_screens_expiring($state, $who, $rules, $firstClose),
        'unpaid' => $unpaid,
        'leg_minimum' => (int)$rules['binary_leg_minimum'] * 1000,
        'rank' => ['title' => $title, 'reached' => (int)($state['reached'][$who] ?? 0), 'next' => $next],
        'halves' => $halves,
        /* the engine counts a month's active closes at the lowest Lifestyle rank or above, and pays on the second */
        'lifestyle' => ['from' => min(array_keys($rules['lifestyle'])), 'need' => 2, 'closes' => count($state['mlevels'][$who] ?? []), 'levels' => array_map('intval', $state['mlevels'][$who] ?? []), 'paid' => $lived],
        'customers' => ['points' => $cpts, 'rate' => $crate, 'next' => $cnext, 'paid' => (int)($state['cbpaid'][$who] ?? 0)],
        'earned' => $earned,
    ];
}

/* ------------------------------------------------------------------ reads */

/* The standing weeks, newest first, with what the lines the operator may see add up to. $scope(column) gives the SQL
   that keeps a partner column inside the operator's countries. */
function plan_screens_load_weeks(mysqli $db, string $family, callable $scope): array
{
    return plan_loader_rows($db, 'SELECT w.id, w.close_at, w.revision, w.status, w.summary_json, w.paid_cents,
            (SELECT COUNT(DISTINCT l.participant_id) FROM m_plan_week_lines l WHERE l.week_id=w.id AND l.cents>0 AND '.$scope('l.participant_id').') partners,
            (SELECT COALESCE(SUM(l.cents),0) FROM m_plan_week_lines l WHERE l.week_id=w.id AND '.$scope('l.participant_id').') lines_paid,
            (SELECT COUNT(*) FROM m_plan_corrections c WHERE c.plan_family=w.plan_family AND c.for_close=w.close_at AND '.$scope('c.participant_id').') fixes,
            (SELECT COALESCE(SUM(c.cents),0) FROM m_plan_corrections c WHERE c.plan_family=w.plan_family AND c.for_close=w.close_at AND '.$scope('c.participant_id').') fixes_net
        FROM m_plan_weeks w WHERE w.plan_family=? AND w.is_current=1 ORDER BY w.close_at DESC', 's', [$family]);
}

/* One week's lines the operator may see: [[who, way, cents, before, note], ...] in the engine's order. */
function plan_screens_load_lines(mysqli $db, int $weekId, callable $scope, ?string $who = null): array
{
    $sql = 'SELECT l.participant_id, l.way, l.cents, l.before_cut_cents, l.note FROM m_plan_week_lines l WHERE l.week_id=? AND '.$scope('l.participant_id');
    $rows = $who === null ? plan_loader_rows($db, $sql.' ORDER BY l.id', 'i', [$weekId]) : plan_loader_rows($db, $sql.' AND l.participant_id=? ORDER BY l.id', 'is', [$weekId, $who]);
    return array_map(static fn ($r) => [(string)$r['participant_id'], (string)$r['way'], (int)$r['cents'], (int)$r['before_cut_cents'], (string)$r['note']], $rows);
}

/* Every revision of a close, newest first (no blobs). */
function plan_screens_load_revisions(mysqli $db, string $family, string $closeAt): array
{
    return plan_loader_rows($db, 'SELECT id, revision, is_current, reason, calculated_at FROM m_plan_weeks WHERE plan_family=? AND close_at=? ORDER BY revision DESC', 'ss', [$family, $closeAt]);
}

/* The state a stored revision was worked out from, while it is still kept: the first week's own start, or the state of the
   standing week before it when that is the state it stood on. null otherwise (an older revision). */
function plan_screens_load_state_before(mysqli $db, array $row, string $family): ?array
{
    $prev = plan_loader_rows($db, 'SELECT id, state_sha256 FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND is_current=1', 'ss',
        [$family, plan_engine_utc(plan_engine_ts((string)$row['close_at']) - 7 * 86400)]);
    if (!$prev) {
        if ($row['start_state_gz'] === null) return null;
        $raw = gzuncompress((string)$row['start_state_gz']);
        return $raw !== false && hash_equals((string)$row['prev_state_sha256'], hash('sha256', $raw)) ? plan_weeks_unpack((string)$row['start_state_gz']) : null;
    }
    if (!hash_equals((string)$prev[0]['state_sha256'], (string)$row['prev_state_sha256'])) return null;
    $state = plan_weeks_row($db, (int)$prev[0]['id'])['state_gz'];
    return $state === null ? null : plan_weeks_unpack((string)$state);
}

/* A partner's corrections that change this close or are paid with it, with the reason of the revision that found them. */
function plan_screens_load_corrections(mysqli $db, string $family, string $who, string $closeAt): array
{
    return plan_loader_rows($db, 'SELECT c.for_close, c.pay_close, c.from_revision, c.to_revision, c.way, c.cents, COALESCE(w.reason, \'\') reason
        FROM m_plan_corrections c LEFT JOIN m_plan_weeks w ON w.plan_family=c.plan_family AND w.close_at=c.for_close AND w.revision=c.to_revision
        WHERE c.plan_family=? AND c.participant_id=? AND (c.for_close=? OR c.pay_close=?) ORDER BY c.for_close, c.to_revision, c.id', 'ssss', [$family, $who, $closeAt, $closeAt]);
}

/* A partner's standing weeks with lines, newest first: [[id, close_at, before, paid], ...]. */
function plan_screens_load_partner_weeks(mysqli $db, string $family, string $who): array
{
    return plan_loader_rows($db, 'SELECT w.id, w.close_at, SUM(l.before_cut_cents) before_cents, SUM(l.cents) paid
        FROM m_plan_weeks w JOIN m_plan_week_lines l ON l.week_id=w.id AND l.participant_id=?
        WHERE w.plan_family=? AND w.is_current=1 GROUP BY w.id, w.close_at ORDER BY w.close_at DESC', 'ss', [$who, $family]);
}
