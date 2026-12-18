<?php
declare(strict_types=1);

/*
 * THE REWARD PLAN'S WEEKS (build step 5, 18 December 2026). Every Monday 11 pm Lagos time the new engine works the week
 * out from the shop's records (m/inc/plan_loader.php) and the week is stored (migration 20261218_101). Nothing is paid
 * from it: while comp.engine is 'shadow' the v4 engine keeps paying and these weeks are for comparison, shown to admins
 * only. comp.engine 'v4' (the default) means nothing runs here. 'live' changes nothing yet either: the weeks are still
 * stored as shadow until the switch is built (step 10).
 *
 * plan_weeks_run() does, in one run:
 *   1. Looks again at the stored weeks of the last 12 closes, at any older week a refund, or a shipping or delivery
 *      stamp on a refunded order, recorded since it was last read could change (a refund counts within 30 days of
 *      delivery, however late the delivery; a pack bought before the plan and refunded in full within its 30 days
 *      sends the run back to the week a partner joined in on it, and an order of a customer's before the plan refunded
 *      so to the first week, whose start names the customers who bought before the plan), and at any older week worked
 *      out from a week before it that no longer stands (a run that stopped half way). A refund recorded in the last
 *      PLAN_WEEKS_SEEN_MARGIN seconds before a run read the records counts as recorded after it, so one recorded while
 *      a run reads, or under a clock a little off, is not missed. When a week's order facts are no longer what was worked out (a refund
 *      inside the 30 days, a Smartship paid within 7 days of its due day that now counts in an earlier week, a payment
 *      recorded late), or it was worked out from a week before it that no longer stands, that week and every week after it are
 *      worked out again from the state before it, stored as new revisions, and the difference for each partner and way
 *      is stored as a correction, paid or taken back with the pay of the next close (plan_engine_settle()). A week
 *      worked out again keeps everything else it had: the partners who joined in it, as they joined (sponsor,
 *      placement, sign-up, old purchases, title), the switches, the proofs waiting at its close, and who each of its
 *      orders was matched to. Office moves, new sign-ups on a customer's email and email fixes made later never reach
 *      back into a closed week; only the order facts do, a refund within the 30 days of the pack bought before the
 *      plan that a partner's join rests on (plan_loader_frozen_bought()), and of a customer's orders before the plan
 *      (the first week starts from the customers who bought before the plan as they stand). The weeks older than the
 *      first one looked at again were read up to now too (nothing recorded since changes them), and say so (as_of).
 *   2. Works out every close since the last one stored, oldest first, up to the latest close that has passed, once the
 *      partner facts (job 47) include everyone who signed up before it.
 * Run twice with nothing new, it stores nothing. Each week is stored in its own transaction, so a stop half way leaves
 * every stored week whole, and the next run carries on from the last one.
 *
 * The plan starts at the setting plan.first_close (a Monday 22:00:00 UTC). Changing it, or the rules, after weeks are
 * stored stops the run with a message: plan_weeks_discard() (php bin/plan-weeks-discard.php --yes) empties the shadow
 * weeks to start again.
 */

require_once __DIR__.'/plan_loader.php';

const PLAN_WEEKS_RECHECK = 12;      // closes always looked at again (late Smartships, refunds of orders delivered on time)
const PLAN_WEEKS_MAX_NEW = 60;      // most new closes worked out in one run (a long stop is caught up over a few runs)
const PLAN_WEEKS_SEEN_MARGIN = 120; // seconds before a run's read in which a refund still counts as recorded after it

function plan_weeks_ready(mysqli $db): bool
{
    $q = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('m_plan_weeks','m_plan_week_lines','m_plan_corrections')");
    return $q && (int)$q->fetch_row()[0] === 3;
}

function plan_weeks_pack(array $value): string
{
    $out = gzcompress(json_encode($value, PLAN_LOADER_JSON), 6);
    if ($out === false) throw new RuntimeException('plan_weeks_pack_failed');
    return $out;
}

function plan_weeks_unpack(?string $blob): array
{
    if ($blob === null || $blob === '') throw new RuntimeException('plan_weeks_unpack_empty');
    $json = gzuncompress($blob);
    if ($json === false) throw new RuntimeException('plan_weeks_unpack_failed');
    $value = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($value)) throw new RuntimeException('plan_weeks_unpack_not_array');
    return $value;
}

/* The standing revision of every stored close, oldest first (no blobs). */
function plan_weeks_current(mysqli $db, string $family): array
{
    return plan_loader_rows($db, 'SELECT id, close_at, revision, rules_fingerprint, orders_digest, as_of, state_sha256, prev_state_sha256, paid_cents, line_count
        FROM m_plan_weeks WHERE plan_family=? AND is_current=1 ORDER BY close_at', 's', [$family]);
}

function plan_weeks_row(mysqli $db, int $id): array
{
    $rows = plan_loader_rows($db, 'SELECT * FROM m_plan_weeks WHERE id=?', 'i', [$id]);
    if (!$rows) throw new RuntimeException("plan_weeks_row_missing: {$id}");
    return $rows[0];
}

/* A stored week's pay lines, as the engine wrote them: [[who, way, cents, before_cut_cents, note], ...]. */
function plan_weeks_lines(mysqli $db, int $weekId): array
{
    $out = [];
    foreach (plan_loader_rows($db, 'SELECT participant_id, way, cents, before_cut_cents, note FROM m_plan_week_lines WHERE week_id=? ORDER BY id', 'i', [$weekId]) as $r) {
        $out[] = [(string)$r['participant_id'], (string)$r['way'], (int)$r['cents'], (int)$r['before_cut_cents'], (string)$r['note']];
    }
    return $out;
}

/* The engine state as stored (state_gz holds this JSON) and its fingerprint. */
function plan_weeks_state_json(array $state): string
{
    return json_encode($state, PLAN_LOADER_JSON);
}

/* The state the plan starts from: nobody yet, and the customers who bought before the plan, as the shop's records stand
   at $asOf (their next order counts as a reorder). */
function plan_weeks_start_state(mysqli $db, array $world, string $firstClose, string $asOf): array
{
    $state = plan_engine_state_new();
    $state['seen'] = plan_loader_customers_before($db, $world, $firstClose, $asOf);
    return $state;
}

/* The first week's start as stored, less the customers whose every order before the plan is now refunded in full within
   its 30 days (plan_loader_customers_standing): [state, its fingerprint]. Only ever takes away, so a sign-up on a
   customer's email or an email fixed later never reaches back into it. */
function plan_weeks_start_again(mysqli $db, int $weekId, string $firstClose, string $asOf): array
{
    $blob = plan_weeks_row($db, $weekId)['start_state_gz'];
    $state = plan_weeks_unpack($blob);
    $raw = (string)gzuncompress((string)$blob);
    $left = array_intersect_key($state['seen'], plan_loader_customers_standing($db, $firstClose, $asOf));
    if (count($left) === count($state['seen'])) return [$state, hash('sha256', $raw)];
    $state['seen'] = $left;
    return [$state, hash('sha256', plan_weeks_state_json($state))];
}

/* A refund recorded at $seen was recorded after a read up to $asOf, or so near it that the read may have missed it. */
function plan_weeks_seen_after(string $seen, string $asOf): bool
{
    return plan_engine_ts($seen) > plan_engine_ts($asOf) - PLAN_WEEKS_SEEN_MARGIN;
}

/*
 * Store one worked-out close as a new revision; the revision before it (if any) stops standing and lets its state go
 * (it keeps its input, its lines and, for the first week, its start, so the recount can work every revision out again),
 * and $corrections are written with it. $prevSha: the fingerprint of the state the close was worked out from; $asOf:
 * the time the shop's records were read up to; $payClose: the close whose pay carries the corrections. All or nothing.
 */
function plan_weeks_store(mysqli $db, string $family, array $input, array $result, array $loaded, string $fingerprint, string $reason, ?array $startState, array $corrections, string $payClose, string $prevSha, string $asOf): int
{
    $close = (string)$input['close_at'];
    $prev = plan_loader_rows($db, 'SELECT id, revision FROM m_plan_weeks WHERE plan_family=? AND close_at=? ORDER BY revision DESC LIMIT 1', 'ss', [$family, $close]);
    $revision = $prev ? (int)$prev[0]['revision'] + 1 : 1;
    $paid = 0;
    foreach ($result['lines'] as $line) $paid += (int)$line[2];
    $stateJson = plan_weeks_state_json($result['state']);
    $db->begin_transaction();
    try {
        if ($prev) {
            $off = $db->prepare('UPDATE m_plan_weeks SET is_current=0, state_gz=NULL WHERE plan_family=? AND close_at=? AND is_current=1');
            if (!$off) throw new RuntimeException('plan_weeks_retire_prepare_failed: '.$db->error);
            $off->bind_param('ss', $family, $close);
            if (!$off->execute()) throw new RuntimeException('plan_weeks_retire_failed: '.$off->error);
        }
        $insert = $db->prepare('INSERT INTO m_plan_weeks (plan_family,close_at,revision,is_current,status,reason,rules_fingerprint,orders_digest,as_of,
            input_gz,state_gz,state_sha256,prev_state_sha256,start_state_gz,summary_json,skipped_json,notes_json,paid_cents,line_count,calculated_at)
            VALUES (?,?,?,1,\'shadow\',?,?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
        if (!$insert) throw new RuntimeException('plan_weeks_insert_prepare_failed: '.$db->error);
        $digest = (string)$loaded['digest'];
        $inputGz = plan_weeks_pack($input);
        $stateGz = gzcompress($stateJson, 6);
        $stateSha = hash('sha256', $stateJson);
        $startGz = $startState !== null ? plan_weeks_pack($startState) : null;
        $summary = json_encode($result['summary'], PLAN_LOADER_JSON);
        $skipped = json_encode($loaded['skipped'] ?? [], PLAN_LOADER_JSON);
        $notes = json_encode($loaded['notes'] ?? [], PLAN_LOADER_JSON);
        $count = count($result['lines']);
        $reason = substr($reason, 0, 190);
        $null = null;
        $insert->bind_param('ssissssbbssbsssii', $family, $close, $revision, $reason, $fingerprint, $digest, $asOf, $null, $null, $stateSha, $prevSha, $null, $summary, $skipped, $notes, $paid, $count);
        $insert->send_long_data(7, $inputGz);
        $insert->send_long_data(8, $stateGz);
        if ($startGz !== null) $insert->send_long_data(11, $startGz);
        if (!$insert->execute()) throw new RuntimeException('plan_weeks_insert_failed: '.$insert->error);
        $weekId = (int)$db->insert_id;
        if ($startGz === null) {
            $clear = $db->prepare('UPDATE m_plan_weeks SET start_state_gz=NULL WHERE id=?');
            if (!$clear) throw new RuntimeException('plan_weeks_start_state_prepare_failed: '.$db->error);
            $clear->bind_param('i', $weekId);
            if (!$clear->execute()) throw new RuntimeException('plan_weeks_start_state_failed: '.$clear->error);
        }
        foreach (array_chunk($result['lines'], 500) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '(?,?,?,?,?,?)'));
            $args = [];
            foreach ($chunk as [$who, $way, $cents, $before, $note]) {
                array_push($args, $weekId, (string)$who, (string)$way, (int)$cents, (int)$before, substr((string)$note, 0, 190));
            }
            $lines = $db->prepare("INSERT INTO m_plan_week_lines (week_id,participant_id,way,cents,before_cut_cents,note) VALUES {$marks}");
            if (!$lines) throw new RuntimeException('plan_weeks_lines_prepare_failed: '.$db->error);
            $lines->bind_param(str_repeat('issiis', count($chunk)), ...$args);
            if (!$lines->execute()) throw new RuntimeException('plan_weeks_lines_failed: '.$lines->error);
        }
        if ($corrections) {
            $fix = $db->prepare('INSERT INTO m_plan_corrections (plan_family,for_close,pay_close,found_at,from_revision,to_revision,participant_id,way,cents) VALUES (?,?,?,?,?,?,?,?,?)');
            if (!$fix) throw new RuntimeException('plan_weeks_corrections_prepare_failed: '.$db->error);
            $from = $revision - 1;
            foreach ($corrections as $c) {
                $who = (string)$c['who']; $way = (string)$c['way']; $cents = (int)$c['cents'];
                $fix->bind_param('ssssiissi', $family, $close, $payClose, $asOf, $from, $revision, $who, $way, $cents);
                if (!$fix->execute()) throw new RuntimeException('plan_weeks_correction_failed: '.$fix->error);
            }
        }
        $db->commit();
        return $weekId;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

/* The job's lock, one per database (MySQL's named locks are server-wide; a server may hold more than one shop's database). */
function plan_weeks_lock_name(mysqli $db): string
{
    $q = $db->query('SELECT DATABASE()');
    $name = $q ? (string)($q->fetch_row()[0] ?? '') : '';
    return 'upward_plan_weeks.'.substr(hash('sha256', $name), 0, 32);
}

function plan_weeks_lock(mysqli $db, int $waitSeconds): bool
{
    $name = $db->real_escape_string(plan_weeks_lock_name($db));
    $q = $db->query("SELECT GET_LOCK('{$name}', ".max(0, $waitSeconds).') got');
    return $q && (int)($q->fetch_assoc()['got'] ?? 0) === 1;
}

function plan_weeks_unlock(mysqli $db): void
{
    $name = $db->real_escape_string(plan_weeks_lock_name($db));
    $db->query("DO RELEASE_LOCK('{$name}')");
}

/* Empty the shadow weeks of a plan family (to start again after plan.first_close or the rules changed): all of it or
   nothing, while no run is working. Returns the number of week revisions removed. */
function plan_weeks_discard(mysqli $db, string $family): int
{
    if (!plan_weeks_lock($db, 30)) throw new RuntimeException('a Reward Plan weeks run is working; try again in a minute');
    try {
        $ids = array_map(static fn ($r) => (int)$r['id'], plan_loader_rows($db, 'SELECT id FROM m_plan_weeks WHERE plan_family=? AND status=\'shadow\'', 's', [$family]));
        $db->begin_transaction();
        try {
            foreach (array_chunk($ids, 500) as $chunk) {
                if (!$db->query('DELETE FROM m_plan_week_lines WHERE week_id IN ('.implode(',', $chunk).')')) throw new RuntimeException('plan_weeks_discard_lines_failed: '.$db->error);
            }
            /* the corrections of the shadow weeks only, then the weeks */
            foreach (["DELETE FROM m_plan_corrections WHERE plan_family=? AND for_close IN (SELECT close_at FROM m_plan_weeks WHERE plan_family=? AND status='shadow')" => 2,
                "DELETE FROM m_plan_weeks WHERE plan_family=? AND status='shadow'" => 1] as $sql => $n) {
                $del = $db->prepare($sql);
                if (!$del) throw new RuntimeException('plan_weeks_discard_prepare_failed: '.$db->error);
                $del->bind_param(str_repeat('s', $n), ...array_fill(0, $n, $family));
                if (!$del->execute()) throw new RuntimeException('plan_weeks_discard_failed: '.$del->error);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
        return count($ids);
    } finally {
        plan_weeks_unlock($db);
    }
}

/* Who each order of a stored week was matched to: [ref => ['partner' => id] | ['behind' => id, 'customer' => key] | ['skip' => why]]. */
function plan_weeks_frozen_matches(array $storedInput, array $storedSkipped): array
{
    $out = [];
    foreach ($storedInput['orders'] ?? [] as $o) {
        $ref = (string)$o['ref'];
        if (isset($out[$ref])) continue;
        $out[$ref] = (string)$o['kind'] === 'customer' ? ['behind' => (string)$o['buyer'], 'customer' => (string)$o['customer']] : ['partner' => (string)$o['buyer']];
    }
    foreach ($storedSkipped as $s) {
        $ref = (string)($s['ref'] ?? '');
        $why = (string)($s['why'] ?? '');
        if ($ref !== '' && !isset($out[$ref]) && ($why === 'a customer order with no partner behind it' || str_starts_with($why, 'the email belongs to'))) $out[$ref] = ['skip' => $why];
    }
    return $out;
}

/*
 * The input to work a stored week out again from $before: its order facts read afresh ($facts when already read), each
 * order matched as it was (an order new to the week is matched from today's records), the partners who joined in it
 * joined again as they were (plus anyone an order now needs), and the stored week's switches and waiting proofs.
 */
function plan_weeks_again_input(mysqli $db, array $world, array $before, array $storedInput, array $storedSkipped, string $firstClose, array $rules, string $asOf, ?array $facts = null, array $storedNotes = []): array
{
    $close = (string)$storedInput['close_at'];
    $facts ??= plan_loader_order_facts($db, $close, $firstClose, $rules, $asOf);
    $rows = array_values($storedInput['partners'] ?? []);
    $refs = [];
    foreach ($rows as $p) foreach (['bought_before_ref', 'first_site_pack_ref'] as $k) if (isset($p[$k])) $refs[] = (string)$p[$k];
    $frozen = plan_loader_frozen_bought($world, $rows, plan_loader_refunded_in_full($db, $refs, $asOf), $firstClose);
    $rows = $frozen['rows'];
    $byId = [];
    foreach ($rows as $p) $byId[(string)$p['id']] = $p;
    $c = plan_loader_classify($facts, $world, $before, $rules, plan_weeks_frozen_matches($storedInput, $storedSkipped), $byId);
    $pending = [];
    foreach ($storedInput['pending'] ?? [] as $id => $at) $pending[(string)$id] = (string)$at;
    $people = plan_loader_partners($world, $before, $close, array_merge($c['buyers'], array_map('strval', array_keys($pending))), $firstClose, $rows);
    $joined = [];
    foreach ($people['partners'] as $p) $joined[(string)$p['id']] = true;
    $country = [];
    foreach ($storedInput['country'] ?? [] as $id => $flag) if (isset($before['p'][(string)$id])) $country[(string)$id] = $flag;
    $pending = array_filter($pending, static fn ($id) => isset($before['p'][(string)$id]) || isset($joined[(string)$id]), ARRAY_FILTER_USE_KEY);
    /* why a partner of the week joined as they did (without a link, or not on a pack bought before the plan): said when
       they joined, and still true, since they join as they did */
    $kept = array_filter(array_map('strval', $storedNotes), static function (string $n) use ($byId): bool {
        $id = strstr($n, ' ', true) ?: '';
        if (str_ends_with($id, "'s")) $id = substr($id, 0, -2);
        return isset($byId[$id]) && (bool)preg_match('/: joined (with no (parent|enroller)|as not bought|as bought on another pack|with Superstar from (their first pack in the plan|another site pack))$/', $n);
    });
    return [
        'week' => ['close_at' => $close, 'partners' => $people['partners'], 'country' => $country, 'orders' => $c['orders'], 'pending' => $pending],
        'skipped' => array_merge($facts['skipped'], $c['skipped']),
        'notes' => array_values(array_unique(array_merge($kept, $frozen['notes'], $people['notes'], $c['notes']))),
        'digest' => $facts['digest'],
    ];
}

/*
 * Where the re-check starts: the usual window ($from, the last 12 closes), or an older stored week that
 *   - a refund recorded since that week was last read could change, or a shipping or delivery stamp recorded since on
 *     an order with a refund (the 30 days run from delivery, else shipping, else payment, as the stamps stand; the shop
 *     stamps them when staff act). A refund can come long after its week. The order's week is the one it was paid in,
 *     or up to two before it for a Smartship paid late (within 7 days of its due day, which starts the evening before
 *     in UTC, so a payment in the last hour can be two closes on);
 *   - or was worked out from a week before it that no longer stands (a run that stopped half way through a rework that
 *     reached back past the window: the reworked weeks were read up to now, so nothing else would send the run back).
 */
function plan_weeks_recheck_from(mysqli $db, array $stored, int $from, string $nowUtc, array $rules): int
{
    if ($from <= 0) return 0;
    $older = array_slice($stored, 0, $from);
    $best = $from;
    for ($i = 1; $i < $from; $i++) {
        if (!hash_equals((string)$older[$i - 1]['state_sha256'], (string)$older[$i]['prev_state_sha256'])) { $best = $i; break; }
    }
    $since = plan_engine_utc(plan_engine_ts(min(array_map(static fn ($r) => (string)$r['as_of'], $older))) - PLAN_WEEKS_SEEN_MARGIN);
    $index = [];
    foreach ($stored as $i => $r) $index[(string)$r['close_at']] = $i;
    $before = plan_engine_utc(plan_engine_ts((string)$stored[$from]['close_at']) - 7 * 86400 + (PLAN_LOADER_LATE_SMARTSHIP_DAYS + 1) * 86400);
    foreach (plan_loader_rows($db, "SELECT o.paid_at, GREATEST(a.created_at, COALESCE(o.shipped_at, a.created_at), COALESCE(o.delivered_at, a.created_at)) seen
        FROM m_payment_adjustments a JOIN m_orders o ON o.ref=a.order_ref
        WHERE a.kind IN ('refund_full','refund_partial') AND a.created_at<=? AND o.paid_at IS NOT NULL AND o.paid_at<?
          AND GREATEST(a.created_at, COALESCE(o.shipped_at, a.created_at), COALESCE(o.delivered_at, a.created_at))>?",
        'sss', [$nowUtc, $before, $since]) as $r) {
        $i = $index[plan_engine_close_of((string)$r['paid_at'], $rules)] ?? null;
        if ($i === null) continue;
        foreach ([$i - 2, $i - 1, $i] as $j) {
            if ($j >= 0 && $j < $best && plan_weeks_seen_after((string)$r['seen'], (string)$older[$j]['as_of'])) $best = $j;
        }
    }
    return $best;
}

/*
 * The first stored week a partner joined in on a pack bought before the plan (bought_before_ref), or with Superstar from
 * one (first_site_pack_ref), that has since been refunded in full within its 30 days, recorded after that week was last
 * read: that week is worked out again whatever its own orders (plan_loader_frozen_bought()). Else the first week, when
 * such a refund of an order before the plan, recorded after it was last read, changes the customers it starts from.
 * null when there is none.
 */
function plan_weeks_bought_gone_from(mysqli $db, array $stored, string $first, string $nowUtc): ?int
{
    if (!$stored) return null;
    $firstOpen = plan_engine_utc(plan_engine_ts((string)$stored[0]['close_at']) - 7 * 86400);
    $since = plan_engine_utc(plan_engine_ts(min(array_map(static fn ($r) => (string)$r['as_of'], $stored))) - PLAN_WEEKS_SEEN_MARGIN);
    $seen = [];
    foreach (plan_loader_rows($db, "SELECT o.ref, MAX(GREATEST(a.created_at, COALESCE(o.shipped_at, a.created_at), COALESCE(o.delivered_at, a.created_at))) seen
        FROM m_payment_adjustments a JOIN m_orders o ON o.ref=a.order_ref
        WHERE a.kind IN ('refund_full','refund_partial') AND a.created_at<=? AND o.paid_at IS NOT NULL AND o.paid_at<?
        GROUP BY o.ref HAVING seen>?", 'sss', [$nowUtc, $firstOpen, $since]) as $r) {
        $seen[(string)$r['ref']] = (string)$r['seen'];
    }
    if (!$seen) return null;
    $gone = plan_loader_refunded_in_full($db, array_map('strval', array_keys($seen)), $nowUtc);
    if (!$gone) return null;
    /* the first week, when its start loses a customer */
    foreach ($gone as $ref => $yes) {
        if (!plan_weeks_seen_after($seen[(string)$ref], (string)$stored[0]['as_of'])) continue;
        [, $sha] = plan_weeks_start_again($db, (int)$stored[0]['id'], $first, $nowUtc);
        if (!hash_equals((string)$stored[0]['prev_state_sha256'], $sha)) return 0;
        break;
    }
    foreach ($stored as $i => $row) {
        $fresh = [];
        foreach ($gone as $ref => $yes) if (plan_weeks_seen_after($seen[(string)$ref], (string)$row['as_of'])) $fresh[(string)$ref] = true;
        if (!$fresh) continue;
        $input = plan_weeks_unpack((string)plan_weeks_row($db, (int)$row['id'])['input_gz']);
        foreach ($input['partners'] ?? [] as $p) {
            foreach (['bought_before_ref', 'first_site_pack_ref'] as $k) if (isset($p[$k]) && isset($fresh[(string)$p[$k]])) return $i;
        }
    }
    return null;
}

function plan_weeks_money_signed(int $cents): string
{
    return ($cents < 0 ? '-$' : '+$').plan_engine_money(abs($cents));
}

/*
 * The weekly job. $nowUtc: the time to run as ('Y-m-d H:i:s' UTC). Returns ['status' => off|waiting|skipped|ok|failed,
 * 'line' => one line for the scheduler's log, 'new' => closes worked out, 'again' => closes worked out again].
 */
function plan_weeks_run(mysqli $db, string $nowUtc, ?array $rules = null): array
{
    $rules ??= plan_engine_rules_default();
    $family = (string)$rules['plan_family'];
    $out = ['status' => 'ok', 'line' => '', 'new' => [], 'again' => []];
    if (plan_engine_mode() === 'v4') return ['status' => 'off', 'line' => 'Reward Plan weeks: off (comp.engine is v4)'] + $out;
    $first = plan_loader_first_close($rules);
    if ($first === null) {
        $raw = plan_loader_first_close_raw();
        if (trim($raw) !== '') return ['status' => 'failed', 'line' => 'Reward Plan weeks: not worked out (plan.first_close "'.substr($raw, 0, 40).'" is not a Monday 22:00:00 UTC, 11 pm in Lagos)'] + $out;
        return ['status' => 'waiting', 'line' => 'Reward Plan weeks: waiting for the setting plan.first_close (a Monday 22:00:00 UTC)'] + $out;
    }
    if (!plan_weeks_ready($db)) return ['status' => 'waiting', 'line' => 'Reward Plan weeks: waiting for migration 20261218_101'] + $out;
    $latest = plan_engine_utc(plan_engine_ts(plan_engine_close_of($nowUtc, $rules)) - 7 * 86400);
    if (plan_engine_ts($latest) < plan_engine_ts($first)) return ['status' => 'waiting', 'line' => "Reward Plan weeks: the first close is {$first}"] + $out;
    $payClose = plan_engine_close_of($nowUtc, $rules);

    if (!plan_weeks_lock($db, 0)) return ['status' => 'skipped', 'line' => 'Reward Plan weeks: another run is working; skipped'] + $out;
    $plus = 0;
    $minus = 0;
    $paid = 0;
    $skippedCount = 0;
    /* what this run stored, for its line (also when it stops half way: each stored week is whole) */
    $storedParts = static function () use (&$out, &$plus, &$minus, &$paid, &$skippedCount, $payClose): array {
        $parts = [];
        if ($out['new']) $parts[] = count($out['new']).' close(s) worked out ('.$out['new'][0].(count($out['new']) > 1 ? ' to '.end($out['new']) : '').'): $'.plan_engine_money(max(0, $paid)).' of pay'
            .($skippedCount ? ", {$skippedCount} order line(s) left out" : '');
        if ($out['again']) $parts[] = count($out['again']).' close(s) worked out again, corrections +$'.plan_engine_money($plus).' and -$'.plan_engine_money(-$minus)
            .' (net '.plan_weeks_money_signed($plus + $minus).', paid with the close of '.$payClose.')';
        return $parts;
    };
    try {
        $fingerprint = plan_engine_rules_fingerprint($rules);
        $stored = plan_weeks_current($db, $family);
        if ($stored && (string)$stored[0]['close_at'] !== $first) {
            throw new RuntimeException("plan.first_close is {$first} but the stored weeks start at {$stored[0]['close_at']}; discard the shadow weeks to start again (php bin/plan-weeks-discard.php --yes)");
        }
        foreach ($stored as $i => $row) {
            if ((string)$row['rules_fingerprint'] !== $fingerprint) throw new RuntimeException("the plan's rules changed after the close of {$row['close_at']} was worked out; discard the shadow weeks to start again (php bin/plan-weeks-discard.php --yes)");
            $want = plan_engine_utc(plan_engine_ts($first) + $i * 7 * 86400);
            if ((string)$row['close_at'] !== $want) throw new RuntimeException("the stored weeks skip the close of {$want}");
        }
        $missing = plan_loader_facts_missing($db, $latest);
        if ($missing > 0) throw new RuntimeException("partner facts are behind: {$missing} Brand Partner(s) who signed up before the close of {$latest} are not in them yet (job 47)");
        $world = plan_loader_world($db, $first, $rules, $nowUtc);

        /* 1. the stored weeks that can still change, looked at again */
        $n = count($stored);
        $from = plan_weeks_recheck_from($db, $stored, max(0, $n - PLAN_WEEKS_RECHECK), $nowUtc, $rules);
        $gone = plan_weeks_bought_gone_from($db, $stored, $first, $nowUtc);
        if ($gone !== null && $gone < $from) $from = $gone;
        $state = null;
        $stateSha = '';
        $again = false;
        $looked = [];
        $start0 = null;
        for ($i = $from; $i < $n; $i++) {
            $row = $stored[$i];
            if ($i === 0) {
                [$start0, $prevSha] = plan_weeks_start_again($db, (int)$row['id'], $first, $nowUtc);
            } else {
                $prevSha = (string)$stored[$i - 1]['state_sha256'];
            }
            $facts = plan_loader_order_facts($db, (string)$row['close_at'], $first, $rules, $nowUtc);
            $sameOrders = hash_equals((string)$row['orders_digest'], $facts['digest']);
            if (!$again) {
                if ($i !== $gone && $sameOrders && hash_equals((string)$row['prev_state_sha256'], $prevSha)) {
                    $looked[] = (int)$row['id'];
                    continue;
                }
                $again = true;
                if ($i === 0) {
                    $state = $start0;
                } else {
                    $state = plan_weeks_unpack(plan_weeks_row($db, (int)$stored[$i - 1]['id'])['state_gz']);
                }
                $stateSha = $prevSha;
                $why = !$sameOrders ? 'worked out again: its orders changed (a refund, a late Smartship or a payment recorded late)'
                    : ($i === 0 && !hash_equals((string)$row['prev_state_sha256'], $prevSha) ? 'worked out again: a customer\'s orders before the plan were refunded within 30 days'
                    : ($i === $gone ? 'worked out again: a pack bought before the plan that a partner joined on was refunded within 30 days'
                    : 'worked out again: the week before it no longer stands'));
            } else {
                $why = $sameOrders ? 'worked out again: the week before it changed' : 'worked out again: its orders changed (a refund, a late Smartship or a payment recorded late)';
            }
            $full = plan_weeks_row($db, (int)$row['id']);
            $skippedBefore = json_decode((string)$full['skipped_json'], true);
            $notesBefore = json_decode((string)$full['notes_json'], true);
            $loaded = plan_weeks_again_input($db, $world, $state, plan_weeks_unpack($full['input_gz']), is_array($skippedBefore) ? $skippedBefore : [], $first, $rules, $nowUtc, $facts,
                is_array($notesBefore) ? $notesBefore : []);
            $result = plan_engine_close($state, $loaded['week'], $rules);
            $fix = plan_engine_settle([['close_at' => $row['close_at'], 'lines' => plan_weeks_lines($db, (int)$row['id'])]],
                [['close_at' => $row['close_at'], 'lines' => $result['lines']]]);
            $start = $i === 0 ? $start0 : null;
            plan_weeks_store($db, $family, $loaded['week'], $result, $loaded, $fingerprint, $why, $start, $fix, $payClose, $stateSha, $nowUtc);
            foreach ($fix as $c) {
                if ((int)$c['cents'] > 0) $plus += (int)$c['cents']; else $minus += (int)$c['cents'];
            }
            $out['again'][] = (string)$row['close_at'];
            $state = $result['state'];
            $stateSha = hash('sha256', plan_weeks_state_json($state));
        }
        for ($i = 0; $i < $from; $i++) $looked[] = (int)$stored[$i]['id'];   // older than the re-check: nothing recorded since changes them
        if ($looked) {
            /* read up to now and unchanged: a refund already seen does not send the run back to these weeks again */
            $mark = $db->prepare('UPDATE m_plan_weeks SET as_of=? WHERE id IN ('.implode(',', $looked).') AND as_of<?');
            if (!$mark) throw new RuntimeException('plan_weeks_as_of_prepare_failed: '.$db->error);
            $mark->bind_param('ss', $nowUtc, $nowUtc);
            if (!$mark->execute()) throw new RuntimeException('plan_weeks_as_of_failed: '.$mark->error);
        }

        /* 2. the closes not worked out yet */
        $next = $stored ? plan_engine_ts((string)end($stored)['close_at']) + 7 * 86400 : plan_engine_ts($first);
        $startState = null;
        if (!$stored) {
            $startState = plan_weeks_start_state($db, $world, $first, $nowUtc);
            $state = $startState;
            $stateSha = hash('sha256', plan_weeks_state_json($state));
        } elseif ($state === null && $next <= plan_engine_ts($latest)) {
            $last = plan_weeks_row($db, (int)end($stored)['id']);
            $state = plan_weeks_unpack($last['state_gz']);
            $stateSha = (string)$last['state_sha256'];
        }
        for ($k = 0; $next <= plan_engine_ts($latest) && $k < PLAN_WEEKS_MAX_NEW; $next += 7 * 86400, $k++) {
            $close = plan_engine_utc($next);
            $loaded = plan_loader_week($db, $world, $state, $close, $first, $rules, $nowUtc);
            $result = plan_engine_close($state, $loaded['week'], $rules);
            plan_weeks_store($db, $family, $loaded['week'], $result, $loaded, $fingerprint, 'worked out at the close', $close === $first ? $startState : null, [], $payClose, $stateSha, $nowUtc);
            foreach ($result['lines'] as $line) $paid += (int)$line[2];
            $skippedCount += count($loaded['skipped']);
            $out['new'][] = $close;
            $state = $result['state'];
            $stateSha = hash('sha256', plan_weeks_state_json($state));
        }
        $parts = $storedParts();
        $out['line'] = 'Reward Plan weeks (shadow, paid to nobody): '.($parts ? implode('; ', $parts) : 'nothing new');
    } catch (Throwable $e) {
        $out['status'] = 'failed';
        $parts = $storedParts();
        $out['line'] = 'Reward Plan weeks: not worked out ('.$e->getMessage().')'.($parts ? '; stored before it stopped: '.implode('; ', $parts) : '');
    } finally {
        plan_weeks_unlock($db);
    }
    return $out;
}
