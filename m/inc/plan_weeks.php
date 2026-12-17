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
 *   1. Looks again at the stored weeks of the last 12 closes: when a week's orders are no longer what was worked out (a
 *      refund inside the 30 days, a Smartship paid within 7 days of its due day that now counts in an earlier week), or
 *      it was worked out from a week before it that no longer stands (a run that stopped half way through step 1),
 *      that week and every week after it are worked out again from the state before it, stored as new revisions, and
 *      the difference for each partner and way is stored as a correction, to be paid or taken back at the latest close
 *      (plan_engine_settle()). The partners, the tree and the country switches of a week worked out again stay as
 *      they were: only its orders change.
 *   2. Works out every close since the last one stored, oldest first, up to the latest close that has passed.
 * Run twice with nothing new, it stores nothing. Each week is stored in its own transaction, so a stop half way leaves
 * every stored week whole, and the next run carries on from the last one.
 *
 * The plan starts at the setting plan.first_close (a Monday 22:00:00 UTC). Changing it, or the rules, after weeks are
 * stored stops the run with a message: plan_weeks_discard() empties the shadow weeks to start again.
 */

require_once __DIR__.'/plan_loader.php';

const PLAN_WEEKS_RECHECK = 12;      // closes looked at again each run (refunds within 30 days of delivery, late Smartships)
const PLAN_WEEKS_MAX_NEW = 60;      // most new closes worked out in one run (a long stop is caught up over a few runs)

function plan_weeks_ready(mysqli $db): bool
{
    $q = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('m_plan_weeks','m_plan_week_lines','m_plan_corrections')");
    return $q && (int)$q->fetch_row()[0] === 3;
}

function plan_weeks_pack(array $value): string
{
    $out = gzcompress(json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 6);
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
    return plan_loader_rows($db, 'SELECT id, close_at, revision, rules_fingerprint, orders_digest, paid_cents, line_count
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
    return json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

function plan_weeks_digest(array $orders): string
{
    return hash('sha256', json_encode($orders, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

/* The state the plan starts from: nobody yet, and the customers who bought before the plan (their next order counts). */
function plan_weeks_start_state(mysqli $db, array $world, string $firstClose): array
{
    $state = plan_engine_state_new();
    $state['seen'] = plan_loader_customers_before($db, $world, $firstClose);
    return $state;
}

/*
 * Store one worked-out close as a new revision; the revision before it (if any) stops standing, and $corrections are
 * written with it. $prevSha: the fingerprint of the state the close was worked out from. All or nothing.
 */
function plan_weeks_store(mysqli $db, string $family, array $input, array $result, array $loaded, string $fingerprint, string $reason, ?array $startState, array $corrections, string $foundClose, string $prevSha): int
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
            $off = $db->prepare('UPDATE m_plan_weeks SET is_current=0 WHERE plan_family=? AND close_at=? AND is_current=1');
            $off->bind_param('ss', $family, $close);
            if (!$off->execute()) throw new RuntimeException('plan_weeks_retire_failed: '.$off->error);
        }
        $insert = $db->prepare('INSERT INTO m_plan_weeks (plan_family,close_at,revision,is_current,status,reason,rules_fingerprint,orders_digest,
            input_gz,state_gz,state_sha256,prev_state_sha256,start_state_gz,summary_json,skipped_json,notes_json,paid_cents,line_count,calculated_at)
            VALUES (?,?,?,1,\'shadow\',?,?,?,?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
        if (!$insert) throw new RuntimeException('plan_weeks_insert_prepare_failed: '.$db->error);
        $digest = plan_weeks_digest($input['orders'] ?? []);
        $inputGz = plan_weeks_pack($input);
        $stateGz = gzcompress($stateJson, 6);
        $stateSha = hash('sha256', $stateJson);
        $startGz = $startState !== null ? plan_weeks_pack($startState) : null;
        $summary = json_encode($result['summary'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $skipped = json_encode($loaded['skipped'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $notes = json_encode($loaded['notes'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $count = count($result['lines']);
        $reason = substr($reason, 0, 190);
        $null = null;
        $insert->bind_param('ssisssbbssbsssii', $family, $close, $revision, $reason, $fingerprint, $digest, $null, $null, $stateSha, $prevSha, $null, $summary, $skipped, $notes, $paid, $count);
        $insert->send_long_data(6, $inputGz);
        $insert->send_long_data(7, $stateGz);
        if ($startGz !== null) $insert->send_long_data(10, $startGz);
        if (!$insert->execute()) throw new RuntimeException('plan_weeks_insert_failed: '.$insert->error);
        $weekId = (int)$db->insert_id;
        if ($startGz === null) {
            $clear = $db->prepare('UPDATE m_plan_weeks SET start_state_gz=NULL WHERE id=?');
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
            $fix = $db->prepare('INSERT INTO m_plan_corrections (plan_family,for_close,found_close,from_revision,to_revision,participant_id,way,cents) VALUES (?,?,?,?,?,?,?,?)');
            if (!$fix) throw new RuntimeException('plan_weeks_corrections_prepare_failed: '.$db->error);
            $from = $revision - 1;
            foreach ($corrections as $c) {
                $who = (string)$c['who']; $way = (string)$c['way']; $cents = (int)$c['cents'];
                $fix->bind_param('sssiissi', $family, $close, $foundClose, $from, $revision, $who, $way, $cents);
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

/* Empty the shadow weeks of a plan family (to start again after plan.first_close or the rules changed). */
function plan_weeks_discard(mysqli $db, string $family): int
{
    $ids = array_map(static fn ($r) => (int)$r['id'], plan_loader_rows($db, 'SELECT id FROM m_plan_weeks WHERE plan_family=? AND status=\'shadow\'', 's', [$family]));
    $db->begin_transaction();
    try {
        foreach (array_chunk($ids, 500) as $chunk) $db->query('DELETE FROM m_plan_week_lines WHERE week_id IN ('.implode(',', $chunk).')');
        $del = $db->prepare("DELETE FROM m_plan_weeks WHERE plan_family=? AND status='shadow'");
        $del->bind_param('s', $family);
        $del->execute();
        $fix = $db->prepare('DELETE FROM m_plan_corrections WHERE plan_family=?');
        $fix->bind_param('s', $family);
        $fix->execute();
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    return count($ids);
}

/*
 * The input to work a stored week out again: its orders loaded afresh (state $before decides who has bought), its
 * partners worked out again from $before (someone an order now needs may join earlier), each with the country switch
 * the stored week had, and the stored week's country switches and waiting proofs.
 */
function plan_weeks_again_input(mysqli $db, array $world, array $before, array $stored, string $firstClose, array $rules, string $asOf): array
{
    $close = (string)$stored['close_at'];
    $o = plan_loader_orders($db, $world, $before, $close, $firstClose, $rules, $asOf);
    $pending = [];
    foreach ($stored['pending'] ?? [] as $id => $at) $pending[(string)$id] = (string)$at;
    $people = plan_loader_partners($world, $before, $close, array_merge($o['buyers'], array_keys($pending)), $firstClose);
    $wasOn = [];
    foreach ($stored['partners'] ?? [] as $p) $wasOn[(string)$p['id']] = $p['country_on'];
    foreach ($people['partners'] as $i => $p) {
        if (array_key_exists((string)$p['id'], $wasOn)) $people['partners'][$i]['country_on'] = $wasOn[(string)$p['id']];
    }
    $country = [];
    foreach ($stored['country'] ?? [] as $id => $flag) if (isset($before['p'][(string)$id])) $country[(string)$id] = $flag;
    $pending = array_filter($pending, static fn ($id) => isset($before['p'][(string)$id]) || in_array((string)$id, array_map(static fn ($p) => (string)$p['id'], $people['partners']), true), ARRAY_FILTER_USE_KEY);
    return [
        'week' => ['close_at' => $close, 'partners' => $people['partners'], 'country' => $country, 'orders' => $o['orders'], 'pending' => $pending],
        'skipped' => $o['skipped'],
        'notes' => array_merge($world['notes'], $o['notes']),
    ];
}

/* The job's lock, one per database (MySQL's named locks are server-wide; a server may hold more than one shop's database). */
function plan_weeks_lock_name(mysqli $db): string
{
    $q = $db->query('SELECT DATABASE()');
    $name = $q ? (string)($q->fetch_row()[0] ?? '') : '';
    return 'upward_plan_weeks.'.substr(hash('sha256', $name), 0, 32);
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
    if ($first === null) return ['status' => 'waiting', 'line' => 'Reward Plan weeks: waiting for the setting plan.first_close (a Monday 22:00:00 UTC)'] + $out;
    if (!plan_weeks_ready($db)) return ['status' => 'waiting', 'line' => 'Reward Plan weeks: waiting for migration 20261218_101'] + $out;
    $latest = plan_engine_utc(plan_engine_ts(plan_engine_close_of($nowUtc, $rules)) - 7 * 86400);
    if (plan_engine_ts($latest) < plan_engine_ts($first)) return ['status' => 'waiting', 'line' => "Reward Plan weeks: the first close is {$first}"] + $out;

    $lockName = $db->real_escape_string(plan_weeks_lock_name($db));
    $lock = $db->query("SELECT GET_LOCK('{$lockName}', 0) got");
    if (!$lock || (int)($lock->fetch_assoc()['got'] ?? 0) !== 1) return ['status' => 'skipped', 'line' => 'Reward Plan weeks: another run is working; skipped'] + $out;
    try {
        $fingerprint = plan_engine_rules_fingerprint($rules);
        $stored = plan_weeks_current($db, $family);
        if ($stored && (string)$stored[0]['close_at'] !== $first) {
            throw new RuntimeException("plan.first_close is {$first} but the stored weeks start at {$stored[0]['close_at']}; discard the shadow weeks to start again");
        }
        foreach ($stored as $i => $row) {
            if ((string)$row['rules_fingerprint'] !== $fingerprint) throw new RuntimeException("the plan's rules changed after the close of {$row['close_at']} was worked out; discard the shadow weeks to start again");
            $want = plan_engine_utc(plan_engine_ts($first) + $i * 7 * 86400);
            if ((string)$row['close_at'] !== $want) throw new RuntimeException("the stored weeks skip the close of {$want}");
        }
        $world = plan_loader_world($db, $first, $rules);

        /* 1. the last closes, looked at again */
        $state = null;
        $stateSha = '';
        $from = max(0, count($stored) - PLAN_WEEKS_RECHECK);
        $again = false;
        $why = '';
        $corrected = 0;
        for ($i = $from; $i < count($stored); $i++) {
            $row = plan_weeks_row($db, (int)$stored[$i]['id']);
            if ($state === null) {
                if ($i === 0) {
                    $blob = (string)$row['start_state_gz'];
                    $state = plan_weeks_unpack($blob);
                    $stateSha = hash('sha256', (string)gzuncompress($blob));
                } else {
                    $before = plan_weeks_row($db, (int)$stored[$i - 1]['id']);
                    $state = plan_weeks_unpack($before['state_gz']);
                    $stateSha = (string)$before['state_sha256'];
                }
            }
            $storedInput = plan_weeks_unpack($row['input_gz']);
            if (!$again) {
                $o = plan_loader_orders($db, $world, $state, (string)$row['close_at'], $first, $rules, $nowUtc);
                $sameOrders = plan_weeks_digest($o['orders']) === (string)$row['orders_digest'];
                $sameStart = hash_equals((string)$row['prev_state_sha256'], $stateSha);
                if ($sameOrders && $sameStart) {
                    $state = plan_weeks_unpack($row['state_gz']);
                    $stateSha = (string)$row['state_sha256'];
                    continue;
                }
                $again = true;
                $why = $sameOrders ? 'worked out again: the week before it no longer stands' : 'worked out again: the orders changed (a refund or a late Smartship)';
            }
            $loaded = plan_weeks_again_input($db, $world, $state, $storedInput, $first, $rules, $nowUtc);
            $result = plan_engine_close($state, $loaded['week'], $rules);
            $fix = plan_engine_settle([['close_at' => $row['close_at'], 'lines' => plan_weeks_lines($db, (int)$row['id'])]],
                [['close_at' => $row['close_at'], 'lines' => $result['lines']]]);
            foreach ($fix as $c) $corrected += (int)$c['cents'];
            $start = $i === 0 ? plan_weeks_unpack($row['start_state_gz']) : null;
            plan_weeks_store($db, $family, $loaded['week'], $result, $loaded, $fingerprint, $why, $start, $fix, $latest, $stateSha);
            $out['again'][] = (string)$row['close_at'];
            $state = $result['state'];
            $stateSha = hash('sha256', plan_weeks_state_json($state));
        }

        /* 2. the closes not worked out yet */
        $next = $stored ? plan_engine_ts((string)end($stored)['close_at']) + 7 * 86400 : plan_engine_ts($first);
        $startState = null;
        if (!$stored) {
            $startState = plan_weeks_start_state($db, $world, $first);
            $state = $startState;
            $stateSha = hash('sha256', plan_weeks_state_json($state));
        }
        $skippedCount = 0;
        $paid = 0;
        for ($n = 0; $next <= plan_engine_ts($latest) && $n < PLAN_WEEKS_MAX_NEW; $next += 7 * 86400, $n++) {
            $close = plan_engine_utc($next);
            $loaded = plan_loader_week($db, $world, $state, $close, $first, $rules, $nowUtc);
            $result = plan_engine_close($state, $loaded['week'], $rules);
            plan_weeks_store($db, $family, $loaded['week'], $result, $loaded, $fingerprint, 'worked out at the close', $close === $first ? $startState : null, [], $latest, $stateSha);
            foreach ($result['lines'] as $line) $paid += (int)$line[2];
            $skippedCount += count($loaded['skipped']);
            $out['new'][] = $close;
            $state = $result['state'];
            $stateSha = hash('sha256', plan_weeks_state_json($state));
        }
        $parts = [];
        if ($out['new']) $parts[] = count($out['new']).' close(s) worked out ('.$out['new'][0].(count($out['new']) > 1 ? ' to '.end($out['new']) : '').'): $'.plan_engine_money(max(0, $paid)).' of pay'
            .($skippedCount ? ", {$skippedCount} order line(s) left out" : '');
        if ($out['again']) $parts[] = count($out['again']).' close(s) worked out again, corrections '.($corrected < 0 ? '-$'.plan_engine_money(-$corrected) : '$'.plan_engine_money($corrected));
        $out['line'] = 'Reward Plan weeks (shadow, paid to nobody): '.($parts ? implode('; ', $parts) : 'nothing new');
    } catch (Throwable $e) {
        $out['status'] = 'failed';
        $out['line'] = 'Reward Plan weeks: not worked out ('.$e->getMessage().')';
    } finally {
        $db->query("DO RELEASE_LOCK('{$lockName}')");
    }
    return $out;
}
