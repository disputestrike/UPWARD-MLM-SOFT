<?php
declare(strict_types=1);

/*
 * The Reward Plan's shadow weeks, written out without names for the independent recount (build step 6, the parallel
 * run). bin/plan-weeks-export.php writes the file; tools/plan_recount/recount.py works every week out again on its own
 * and compares every partner, line and carried balance to the cent (tools/plan_recount/FORMAT.md describes the file).
 *
 * What goes in: every stored close, oldest first: its standing revision as the engine was given it (who joined, the
 * country switches, waiting proofs, the orders counted), the pay lines it wrote, the week's totals, the orders left out
 * and why, and what the engine carries into the next close (carry, held money, owed awards, ranks, the month's
 * counts); every earlier revision of the close with the revision of the close before it that it stood on, and the
 * corrections between them; the customers who had bought before the plan; and the shop's own records of every paid
 * order from the first week on (times, lines, refunds, Smartship due dates, proofs), so the recount can judge on its
 * own which orders and lines count, and at what price and points. Every member ID becomes P000001 and on, every
 * customer C000001 and on, every order number O000001 and on, in the order they first appear, so the same records
 * always give the same file. No name, email, real ID, order number or free-text note is written. The table that turns
 * the codes back into IDs is written only when asked for, to a file of its own, for staff looking into a difference.
 *
 * It also checks the shop's own records against the weeks, with its own queries: every paid order with points from the
 * plan's first week on is counted in one standing week or listed there as left out, every order a week counts is still
 * a paid order with points, and no order is counted in two weeks; each week stands on the one before it; what was first
 * worked out plus the corrections since equals each week as it stands. It holds the weeks job's lock while it reads, so
 * a week worked out again half way through cannot mix two revisions. Read only: it never writes to the database.
 */

require_once __DIR__.'/plan_weeks.php';

const PLAN_EXPORT_FORMAT = 'upward-plan-recount/2';

/* A code for each real key, in the order keys are first seen. */
final class PlanExportCodes
{
    public array $map = [];
    private int $n = 0;

    public function __construct(private string $prefix)
    {
    }

    public function code(string $key): string
    {
        if ($key === '') return '';
        return $this->map[$key] ??= sprintf('%s%06d', $this->prefix, ++$this->n);
    }

    public function has(string $key): bool
    {
        return isset($this->map[$key]);
    }
}

/*
 * The whole export. Returns ['export' => the file's content, 'map' => [partners, customers, orders] real key => code,
 * 'problems' => what the checks found (an empty list when everything is accounted for)]. Throws when the weeks job
 * holds its lock for longer than $waitSeconds.
 */
function plan_export_build(mysqli $db, ?array $rules = null, int $waitSeconds = 60): array
{
    if (!plan_weeks_lock($db, $waitSeconds)) throw new RuntimeException('the weeks job is working weeks out; try again in a minute');
    try {
        return plan_export_read($db, $rules ?? plan_engine_rules_default());
    } finally {
        plan_weeks_unlock($db);
    }
}

function plan_export_read(mysqli $db, array $rules): array
{
    $family = (string)$rules['plan_family'];
    $P = new PlanExportCodes('P');
    $C = new PlanExportCodes('C');
    $O = new PlanExportCodes('O');
    $problems = [];
    $weeks = [];
    $stored = plan_weeks_current($db, $family);
    $firstClose = $stored ? (string)$stored[0]['close_at'] : null;

    /* the customers who had bought before the plan: week 1's start, codes in key order (they are hashes) */
    $seen = [];
    if ($stored) {
        $row = plan_weeks_row($db, (int)$stored[0]['id']);
        if ($row['start_state_gz'] === null) {
            $problems[] = 'the first week keeps no start (the customers who bought before the plan)';
        } else {
            $raw = (string)gzuncompress((string)$row['start_state_gz']);
            if (hash('sha256', $raw) !== (string)$row['prev_state_sha256']) $problems[] = 'the first week does not stand on its own start';
            $start = plan_weeks_unpack((string)$row['start_state_gz']);
            $keys = array_map('strval', array_keys($start['seen'] ?? []));
            sort($keys, SORT_STRING);
            foreach ($keys as $k) $seen[] = $C->code($k);
        }
    }

    $refWeek = [];         // order number => the close whose standing week counts or lists it
    $prevSha = null;
    $prevRevs = [];        // the close before: state fingerprint => its revision (every revision kept)
    foreach ($stored as $i => $meta) {
        $row = plan_weeks_row($db, (int)$meta['id']);
        $close = (string)$row['close_at'];
        if ($i > 0 && (string)$row['prev_state_sha256'] !== $prevSha) $problems[] = "the week of {$close} does not stand on the week before it";
        if ($i > 0 && plan_engine_ts($close) !== plan_engine_ts((string)$stored[$i - 1]['close_at']) + 7 * 86400) $problems[] = "a close is missing before {$close}";
        $prevSha = (string)$row['state_sha256'];
        if ((string)$row['rules_fingerprint'] !== plan_engine_rules_fingerprint($rules)) $problems[] = "the week of {$close} was worked out on other rules";

        $refs = [];
        $week = plan_export_revision($db, $row, $P, $C, $O, $refs);
        foreach (array_keys($refs) as $ref) {
            $ref = (string)$ref;
            if ($ref === '') continue;
            if (isset($refWeek[$ref]) && $refWeek[$ref] !== $close) $problems[] = 'order '.$O->code($ref)." is in the weeks of {$refWeek[$ref]} and {$close}";
            $refWeek[$ref] = $close;
        }

        /* every revision of the close: the earlier ones with the revision of the close before that they stood on */
        $revs = plan_loader_rows($db, 'SELECT id, revision, state_sha256, prev_state_sha256 FROM m_plan_weeks WHERE plan_family=? AND close_at=? ORDER BY revision', 'ss', [$family, $close]);
        $startSha = (string)$stored[0]['prev_state_sha256'];
        $earlier = [];
        foreach ($revs as $r) {
            if ((int)$r['revision'] >= (int)$row['revision']) continue;
            $prev = (string)$r['prev_state_sha256'];
            $old = plan_weeks_row($db, (int)$r['id']);
            $own = null;          // the first week: the start this revision stood on (the customers who had bought before)
            if ($i === 0 && $old['start_state_gz'] !== null) {
                if (hash('sha256', (string)gzuncompress((string)$old['start_state_gz'])) !== $prev) $problems[] = "revision {$r['revision']} of the first week does not stand on its own start";
                $keys = array_map('strval', array_keys(plan_weeks_unpack((string)$old['start_state_gz'])['seen'] ?? []));
                sort($keys, SORT_STRING);
                $own = array_map(static fn ($k) => $C->code($k), $keys);
            }
            $on = $i === 0 ? ($own !== null || $prev === $startSha ? 'start' : null) : ($prevRevs[$prev] ?? null);
            $unused = [];
            $earlier[] = ['revision' => (int)$r['revision'], 'stands_on' => $on] + ($i === 0 ? ['start_customers_seen' => $own ?? ($on === 'start' ? $seen : null)] : [])
                + plan_export_revision($db, $old, $P, $C, $O, $unused);
        }
        $fixes = [];
        if ((int)$row['revision'] > 1) {
            if (($earlier[0]['revision'] ?? 0) !== 1) $problems[] = "the week of {$close} keeps no first revision";
            foreach (plan_loader_rows($db, 'SELECT from_revision, to_revision, participant_id, way, cents, pay_close FROM m_plan_corrections
                WHERE plan_family=? AND for_close=? ORDER BY to_revision, id', 'ss', [$family, $close]) as $c) {
                $fixes[] = [(int)$c['from_revision'], (int)$c['to_revision'], $P->code((string)$c['participant_id']), (string)$c['way'], (int)$c['cents'], (string)$c['pay_close']];
            }
            /* first worked out + every correction since = the week as it stands, per partner and way */
            $sum = [];
            foreach (($earlier[0]['revision'] ?? 0) === 1 ? $earlier[0]['lines'] : [] as $l) $sum[$l[0]."\t".$l[1]] = ($sum[$l[0]."\t".$l[1]] ?? 0) + $l[2];
            foreach ($fixes as $f) $sum[$f[2]."\t".$f[3]] = ($sum[$f[2]."\t".$f[3]] ?? 0) + $f[4];
            $now = [];
            foreach ($week['lines'] as $l) $now[$l[0]."\t".$l[1]] = ($now[$l[0]."\t".$l[1]] ?? 0) + $l[2];
            if (array_filter($sum) != array_filter($now)) $problems[] = "the week of {$close}: what was first worked out plus the corrections is not the week as it stands";
        } elseif ((int)plan_loader_rows($db, 'SELECT COUNT(*) n FROM m_plan_corrections WHERE plan_family=? AND for_close=?', 'ss', [$family, $close])[0]['n'] > 0) {
            $problems[] = "the week of {$close} has corrections but was never worked out again";
        }
        $prevRevs = [];        // the first revision with each state: it stood before any revision worked out from that state
        foreach ($revs as $r) $prevRevs[(string)$r['state_sha256']] ??= (int)$r['revision'];

        $paid = 0;
        foreach ($week['lines'] as $l) $paid += $l[2];
        if ($paid !== (int)$row['paid_cents'] || count($week['lines']) !== (int)$row['line_count']) $problems[] = "the week of {$close}: its total or line count does not match its lines";
        $weeks[] = ['close_at' => $close, 'revision' => (int)$row['revision']] + $week + [
            'after' => plan_export_after(plan_weeks_unpack((string)$row['state_gz']), (string)$firstClose, $P, $C, $O),
            'earlier' => $earlier,
            'corrections' => $fixes,
        ];
    }

    $lastClose = $stored ? (string)end($stored)['close_at'] : null;
    $orders = $stored ? plan_export_orders_check($db, (string)$firstClose, (string)$lastClose, $refWeek, $O, $problems)
        : ['paid' => 0, 'in_weeks' => 0, 'later' => 0, 'missing' => 0, 'in_weeks_only' => 0];
    $records = $stored ? plan_export_order_records($db, (string)$firstClose, (string)$lastClose, $O) : [];
    $export = [
        'format' => PLAN_EXPORT_FORMAT,
        'family' => $family,
        'rules_fingerprint' => plan_engine_rules_fingerprint($rules),
        'rules' => $rules,
        'first_close' => $firstClose,
        'last_close' => $lastClose,
        'closes' => count($weeks),
        'read_up_to' => $stored ? max(array_map(static fn ($w) => $w['read_up_to'], $weeks)) : null,
        'start' => ['customers_seen' => $seen],
        'weeks' => $weeks,
        'order_records' => $records,
        'checks' => ['orders' => $orders, 'problems' => $problems],
    ];
    return ['export' => $export, 'map' => ['partners' => $P->map, 'customers' => $C->map, 'orders' => $O->map], 'problems' => $problems];
}

/* One stored revision of a close, coded: what the engine was given, what it wrote, and what was left out. $refs gets the
   real order numbers it counts or lists. */
function plan_export_revision(mysqli $db, array $row, PlanExportCodes $P, PlanExportCodes $C, PlanExportCodes $O, array &$refs): array
{
    $close = (string)$row['close_at'];
    $input = plan_weeks_unpack((string)$row['input_gz']);
    $partners = [];
    foreach ($input['partners'] ?? [] as $p) {
        $out = [];
        foreach ($p as $k => $v) {
            $out[$k] = match (true) {
                $v === null => null,
                in_array($k, ['id', 'enroller', 'parent'], true) => $P->code((string)$v),
                in_array($k, ['bought_before_ref', 'first_site_pack_ref'], true) => $O->code((string)$v),
                default => $v,
            };
        }
        $partners[] = $out;
    }
    $country = [];
    foreach ($input['country'] ?? [] as $id => $on) $country[$P->code((string)$id)] = $on;
    $pending = [];
    foreach ($input['pending'] ?? [] as $id => $at) $pending[$P->code((string)$id)] = $at;
    $orders = [];
    foreach ($input['orders'] ?? [] as $o) {
        $ref = (string)($o['ref'] ?? '');
        $out = ['ref' => $O->code($ref)];
        foreach ($o as $k => $v) {
            if ($k === 'ref') continue;
            $out[$k] = match ($k) { 'buyer' => $P->code((string)$v), 'customer' => $C->code((string)$v), default => $v };
        }
        $orders[] = $out;
        $refs[$ref] = true;
    }
    $skipped = [];
    foreach (json_decode((string)$row['skipped_json'], true) ?: [] as $s) {
        $ref = (string)($s['ref'] ?? '');
        $skipped[] = ['ref' => $O->code($ref), 'why' => (string)($s['why'] ?? '')];
        $refs[$ref] = true;
    }
    $summary = json_decode((string)$row['summary_json'], true) ?: [];
    return [
        'reason' => (string)$row['reason'],
        'read_up_to' => (string)$row['as_of'],
        'input' => ['close_at' => $close, 'partners' => $partners, 'country' => (object)$country, 'orders' => $orders, 'pending' => (object)$pending],
        'lines' => plan_export_lines(plan_weeks_lines($db, (int)$row['id']), $P, $O),
        'summary' => array_intersect_key($summary, array_flip(['week', 'month', 'month_end', 'sales_hundredth_cents', 'sales', 'points', 'customer_points',
            'never_cut_cents', 'cuttable_cents', 'before_cut_cents', 'paid_cents', 'cut', 'factor'])),
        'skipped' => $skipped,
        'notes' => count(json_decode((string)$row['notes_json'], true) ?: []),
    ];
}

/* Pay lines with their codes: an order number in a note, and the partner in a match line's "ID gen g". */
function plan_export_lines(array $lines, PlanExportCodes $P, PlanExportCodes $O): array
{
    $out = [];
    foreach ($lines as [$who, $way, $cents, $before, $note]) {
        $note = (string)$note;
        if ($O->has($note)) {
            $note = $O->code($note);
        } elseif ($way === 'Match' && preg_match('/^(.+) gen (\d+)$/', $note, $m)) {
            $note = $P->code($m[1]).' gen '.$m[2];
        } elseif (in_array($way, ['FS', 'Mentorship', 'Retail'], true) && $note !== '') {
            $note = $O->code($note);       // an order the week did not count (held money from an earlier week)
        }
        $out[] = [$P->code((string)$who), (string)$way, (int)$cents, (int)$before, $note];
    }
    return $out;
}

/*
 * What the engine carries out of a close into the next one (its state), coded, in plan terms and whole numbers:
 * points in thousandths of a point, money in cents, a week as the time of its close. Every map is keyed by code in
 * code order, and nothing empty or zero is written.
 */
function plan_export_after(array $st, string $firstClose, PlanExportCodes $P, PlanExportCodes $C, PlanExportCodes $O): array
{
    $closeOf = static fn (int $wk): string => plan_engine_utc(plan_engine_ts($firstClose) + ($wk - 1) * 7 * 86400);
    $by = static function (array $a, callable $f) use ($P): object {
        $o = [];
        foreach ($a as $id => $v) {
            $x = $f($v);
            if ($x === null || $x === [] || $x === 0) continue;
            $o[$P->code((string)$id)] = $x;
        }
        ksort($o, SORT_STRING);
        return (object)$o;
    };
    $keyed = static function (array $a, callable $f) use ($P): object {      // "id|rest" => value
        $o = [];
        foreach ($a as $k => $v) {
            [$id, $rest] = explode('|', (string)$k, 2);
            $x = $f($v);
            if ($x === null || $x === 0) continue;
            $o[$P->code($id).'|'.$rest] = $x;
        }
        ksort($o, SORT_STRING);
        return (object)$o;
    };
    $note = static fn (string $n): string => $n === '' ? '' : $O->code($n);
    $held = static function (array $list) use ($note): ?array {
        $o = [];
        foreach ($list as [$cents, $n]) $o[] = [(int)$cents, $note((string)$n)];
        usort($o, static fn ($a, $b) => [$a[1], $a[0]] <=> [$b[1], $b[0]]);
        return $o ?: null;
    };
    $bought = array_map(static fn ($id) => $P->code((string)$id), array_keys($st['bought'] ?? []));
    sort($bought, SORT_STRING);
    $seen = array_map(static fn ($k) => $C->code((string)$k), array_keys($st['seen'] ?? []));
    sort($seen, SORT_STRING);
    $off = [];
    foreach ($st['p'] ?? [] as $id => $p) if (empty($p['on'])) $off[] = $P->code((string)$id);
    sort($off, SORT_STRING);
    return [
        'bought' => $bought,
        'country_off' => $off,
        'superstar_from' => $by($st['fpw'] ?? [], static fn ($w) => $w === null ? 'old' : $closeOf((int)$w)),
        'hold_until' => $by($st['p'] ?? [], static fn ($p) => $p['dl'] ?? null),
        'enrolled_bought' => $by($st['kb'] ?? [], static fn ($s) => array_filter(['left' => (int)($s['left'] ?? 0), 'right' => (int)($s['right'] ?? 0)]) ?: null),
        'own' => $by($st['own'] ?? [], static function ($byWeek) use ($closeOf) {
            $o = [];
            foreach ($byWeek as $wk => $v) if ((int)$v !== 0) $o[$closeOf((int)$wk)] = (int)$v;
            ksort($o, SORT_STRING);
            return $o ?: null;
        }),
        'carry' => $by($st['carry'] ?? [], static function ($sides) use ($closeOf) {
            $o = [];                   // each side's entries in the order binary uses them: [close, pay, full]
            foreach (['left', 'right'] as $s) {
                $l = [];
                foreach ($sides[$s] ?? [] as [$wk, $pay, $full]) $l[] = [$closeOf((int)$wk), (int)$pay, (int)$full];
                if ($l) $o[$s] = $l;
            }
            return $o ?: null;
        }),
        'held' => $by($st['held'] ?? [], $held),
        'held_mentorship' => $by($st['heldm'] ?? [], $held),
        'customers_seen' => $seen,
        'month_customer_points' => $by($st['mcust'] ?? [], static fn ($v) => (int)$v),
        'month_customer_bonus_paid' => $by($st['cbpaid'] ?? [], static fn ($v) => (int)$v),
        'reached' => $by($st['reached'] ?? [], static fn ($v) => (int)$v),
        'title' => $by($st['title'] ?? [], static fn ($v) => (int)$v),
        'second_half_month' => $keyed($st['halves'] ?? [], static fn ($v) => (string)$v),
        'month_levels' => $by($st['mlevels'] ?? [], static fn ($l) => array_map('intval', $l) ?: null),
        'lifestyle_paid' => $keyed($st['lived'] ?? [], static fn ($v) => (int)$v),
        'owed' => $by($st['owed'] ?? [], static function ($ways) {
            $o = array_filter(array_map('intval', $ways));
            ksort($o, SORT_STRING);
            return $o ?: null;
        }),
    ];
}

/*
 * The shop's own records of every order that can fall in a stored week: paid from the first week's open, before the
 * last close plus the days a late Smartship still counts back, in a status the plan counts, with a line that has
 * points. As the records stand now: a refund keeps its own time, a delivery or shipping stamp does not.
 */
function plan_export_order_records(mysqli $db, string $firstClose, string $lastClose, PlanExportCodes $O): array
{
    $open = plan_engine_utc(plan_engine_ts($firstClose) - 7 * 86400);
    $until = plan_engine_utc(plan_engine_ts($lastClose) + (PLAN_LOADER_LATE_SMARTSHIP_DAYS + 1) * 86400);
    $rows = plan_loader_rows($db, "SELECT o.ref, o.paid_at, o.delivered_at, o.shipped_at, o.commissionable_subtotal, o.sales_rate, i.is_pack, i.line_bv, i.net_line_sales
        FROM m_orders o JOIN m_order_items i ON i.order_id=o.id
        WHERE o.paid_at>=? AND o.paid_at<? AND o.payment_status IN (".plan_loader_paid_sql().") AND i.line_bv>0
        ORDER BY o.paid_at, o.ref, i.id", 'ss', [$open, $until]);
    $byRef = [];
    foreach ($rows as $r) {
        $ref = (string)$r['ref'];
        $byRef[$ref] ??= ['paid_at' => (string)$r['paid_at'], 'delivered_at' => $r['delivered_at'] === null ? null : (string)$r['delivered_at'],
            'shipped_at' => $r['shipped_at'] === null ? null : (string)$r['shipped_at'], 'subtotal' => (string)$r['commissionable_subtotal'],
            'sales_rate' => (string)$r['sales_rate'], 'smartship_due' => null, 'refunds' => [], 'proof_applied' => null, 'lines' => []];
        $byRef[$ref]['lines'][] = [(int)$r['is_pack'] === 1, (string)$r['line_bv'], (string)$r['net_line_sales']];
    }
    $refs = array_map('strval', array_keys($byRef));
    if ($refs) {
        if ((int)plan_loader_rows($db, "SELECT COUNT(*) n FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='m_smartship_runs' AND column_name='due_date'")[0]['n'] > 0) {
            foreach (plan_loader_in($db, 'SELECT order_ref, MIN(due_date) due FROM m_smartship_runs WHERE due_date IS NOT NULL AND order_ref IN (?) GROUP BY order_ref', $refs) as $r) {
                $byRef[(string)$r['order_ref']]['smartship_due'] = substr((string)$r['due'], 0, 10);
            }
        }
        foreach (plan_loader_in($db, "SELECT order_ref, kind, amount, created_at FROM m_payment_adjustments WHERE kind IN ('refund_full','refund_partial') AND order_ref IN (?) ORDER BY created_at, id", $refs) as $r) {
            $byRef[(string)$r['order_ref']]['refunds'][] = [(string)$r['kind'], (string)$r['amount'], (string)$r['created_at']];
        }
        foreach (plan_loader_applied_proofs($db, $refs) as $ref => $ts) $byRef[(string)$ref]['proof_applied'] = plan_engine_utc((int)$ts);
    }
    $out = [];
    foreach ($byRef as $ref => $r) $out[] = ['ref' => $O->code((string)$ref)] + $r;
    return $out;
}

/*
 * The shop's own records against the weeks: every order paid from the first week's open with a line that has points,
 * in a status the plan counts, is counted or listed in one standing week, or was paid after the last close (a week not
 * worked out yet); and every order a standing week counts or lists is still such an order. Anything else is a problem.
 */
function plan_export_orders_check(mysqli $db, string $firstClose, string $lastClose, array $refWeek, PlanExportCodes $O, array &$problems): array
{
    $open = plan_engine_utc(plan_engine_ts($firstClose) - 7 * 86400);
    $rows = plan_loader_rows($db, "SELECT o.ref, MIN(o.paid_at) paid_at FROM m_orders o JOIN m_order_items i ON i.order_id=o.id
        WHERE o.paid_at>=? AND o.payment_status IN (".plan_loader_paid_sql().") AND i.line_bv>0 GROUP BY o.ref ORDER BY MIN(o.paid_at), o.ref", 's', [$open]);
    $in = 0; $later = 0; $missing = [];
    foreach ($rows as $r) {
        $ref = (string)$r['ref'];
        if (isset($refWeek[$ref])) { $in++; continue; }
        if (plan_engine_ts((string)$r['paid_at']) >= plan_engine_ts($lastClose)) { $later++; continue; }
        $missing[] = $O->code($ref);
    }
    if ($missing) $problems[] = count($missing).' paid order(s) with points are in no week: '.implode(', ', array_slice($missing, 0, 20));
    $shop = [];
    foreach ($rows as $r) $shop[(string)$r['ref']] = true;
    $gone = array_map(static fn ($ref) => $O->code((string)$ref), array_keys(array_diff_key($refWeek, $shop)));
    if ($gone) $problems[] = count($gone).' order(s) in the weeks are no longer paid orders with points in the shop: '.implode(', ', array_slice($gone, 0, 20));
    return ['paid' => count($rows), 'in_weeks' => $in, 'later' => $later, 'missing' => count($missing), 'in_weeks_only' => count($gone)];
}

/* The file's content: one JSON document with its keys in a fixed order. Its sha256 (of the JSON, not of the gzip around
   it) names this one export in the recount's report and in the code table written with it. Two runs give the same text
   only while nothing moves (the job stamps how far it has read on every pass, and the order counts grow with every
   sale), so the two people who sign recount the one file, by its sha256, rather than exporting again. */
function plan_export_json(array $export): string
{
    return json_encode($export, PLAN_LOADER_JSON);
}
