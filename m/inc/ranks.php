<?php
declare(strict_types=1);

/*
 * Ranks under the Upward 40 plan. The weekly close works ranks out (compensation_v2.php);
 * this file reads them for the Business Center and admin, and handles admin overrides.
 *
 *   paid-as rank  the rank qualified for in the latest closed week; it sets rates and caps
 *   title         the highest rank held for rank_hold_weeks (12) weeks in a row; it drives
 *                 rank awards and recognition. A moved-over partner's old title is kept
 *                 separately as their legacy title and is shown, but does not pay.
 */

require_once __DIR__.'/compensation_rules.php';
require_once __DIR__.'/compensation.php';

function rank_ladder(?array $rules = null): array
{
    $rules ??= (function_exists('db') && db()) ? comp_rules_current(db()) : comp_rules_default();
    $out = [];
    foreach ($rules['ranks'] as $row) {
        $out[] = ['rank' => (int)$row['rank'], 'name' => (string)$row['name'], 'ltv' => (float)$row['ltv'], 'stv' => (float)$row['stv'],
            'customers' => (int)$row['customers'], 'binary_cap_weekly' => (float)$row['binary_cap_weekly'],
            'lifestyle_rate' => (float)$row['lifestyle_rate'], 'lifestyle_cap_weekly' => (float)$row['lifestyle_cap_weekly'], 'award' => (float)$row['award']];
    }
    return $out;
}

function rank_status(mysqli $db, string $memberId): array
{
    $rules = comp_rules_current($db);
    $maxRank = count($rules['ranks']) - 1;
    $st = $db->prepare('SELECT * FROM m_rank_status WHERE participant_id=? LIMIT 1');
    $st->bind_param('s', $memberId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc() ?: null;
    $paid = $row ? (int)$row['paid_as_rank'] : 0;
    if ($row && $row['override_rank'] !== null) $paid = max($paid, (int)$row['override_rank']);
    $paid = max(0, min($maxRank, $paid));
    $title = $row ? max(0, min($maxRank, max((int)$row['title_rank'], (int)$row['legacy_title_rank']))) : 0; /* a title from the original software is kept */
    $legacy = $row ? (int)$row['legacy_title_rank'] : 0;
    $trail = $row ? (json_decode((string)$row['trail_json'], true) ?: []) : [];

    $wk = $db->prepare('SELECT * FROM m_comp_week_members WHERE participant_id=? ORDER BY week_ends_at DESC LIMIT 1');
    $wk->bind_param('s', $memberId);
    $wk->execute();
    $last = $wk->get_result()->fetch_assoc() ?: null;

    $nextRank = min($maxRank, max($paid, $title) + 1);
    $next = null;
    if ($nextRank > max($paid, $title) || ($nextRank === $maxRank && $paid < $maxRank)) {
        $row2 = comp_rank_row($rules, $nextRank);
        $weeksAtNext = 0;
        foreach (array_reverse($trail) as $r) { if ((int)$r >= $nextRank) $weeksAtNext++; else break; }
        $next = ['rank' => $nextRank, 'name' => (string)$row2['name'],
            'ltv' => [round((float)($last['ltv'] ?? 0), 2), (float)$row2['ltv']],
            'stv' => [round((float)($last['stv'] ?? 0), 2), (float)$row2['stv']],
            'customers' => [(int)($last['own_customers'] ?? 0), (int)$row2['customers']],
            'weeks' => [$weeksAtNext, (int)$rules['rank_hold_weeks']]];
    }
    return [
        'paid_as_rank' => $paid, 'paid_as_name' => comp_rank_name($rules, $paid),
        'title_rank' => $title, 'title_name' => comp_rank_name($rules, $title),
        'legacy_title_rank' => $legacy,
        'weeks_at_or_above_next' => $next ? $next['weeks'][0] : 0,
        'last_week_ends_at' => (string)($row['last_week_ends_at'] ?? ''),
        'override_rank' => $row && $row['override_rank'] !== null ? (int)$row['override_rank'] : null,
        'next' => $next,
    ];
}

/* Admin override: a floor under the paid-as rank and title until cleared. Two people. */
function rank_override_request(mysqli $db, string $memberId, ?int $rank, string $reason, string $operator): array
{
    $memberId = substr(trim($memberId), 0, 110); $reason = substr(trim($reason), 0, 500); $operator = substr(trim($operator), 0, 110);
    $rules = comp_rules_current($db);
    $maxRank = count($rules['ranks']) - 1;
    if ($memberId === '' || $operator === '' || mb_strlen($reason) < 10) return [false, 'Member, operator and a reason of at least 10 characters are required.'];
    if ($rank !== null && ($rank < 0 || $rank > $maxRank)) return [false, 'That rank does not exist in the plan.'];
    $exists = $db->prepare("SELECT 1 FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' LIMIT 1");
    $exists->bind_param('s', $memberId); $exists->execute();
    if (!$exists->get_result()->fetch_row()) return [false, 'Brand Partner not found.'];
    $cur = $db->prepare('SELECT paid_as_rank FROM m_rank_status WHERE participant_id=?');
    $cur->bind_param('s', $memberId); $cur->execute();
    $previous = (int)(($cur->get_result()->fetch_assoc()['paid_as_rank'] ?? 0));
    $requested = $rank === null ? 9999 : $rank;   /* 9999 = clear the override */
    $ref = compensation_ref('RANKOVR', $memberId, (string)$requested, $operator, bin2hex(random_bytes(6)));
    $st = $db->prepare("INSERT INTO m_rank_overrides (override_ref,participant_id,previous_rank,requested_rank,reason,status,requested_by) VALUES (?,?,?,?,?,'requested',?)");
    $st->bind_param('ssiiss', $ref, $memberId, $previous, $requested, $reason, $operator);
    if (!$st->execute()) return [false, 'The override request could not be saved.'];
    return [true, $ref];
}

function rank_override_decide(mysqli $db, int $id, string $operator, string $decision, string $note = ''): array
{
    $operator = substr(trim($operator), 0, 110); $note = substr(trim($note), 0, 500);
    if ($id <= 0 || $operator === '' || !in_array($decision, ['approve', 'reject'], true)) return [false, 'Invalid override action.'];
    if (!$db->begin_transaction()) return [false, 'Could not start.'];
    try {
        $st = $db->prepare('SELECT * FROM m_rank_overrides WHERE id=? LIMIT 1 FOR UPDATE');
        $st->bind_param('i', $id); $st->execute();
        $o = $st->get_result()->fetch_assoc();
        if (!$o || (string)$o['status'] !== 'requested') throw new RuntimeException('Only an open request can be decided.');
        if (hash_equals((string)$o['requested_by'], $operator)) throw new RuntimeException('A different admin must decide this override.');
        $status = $decision === 'approve' ? 'approved' : 'rejected';
        $u = $db->prepare('UPDATE m_rank_overrides SET status=?,decided_by=?,decision_note=?,decided_at=NOW() WHERE id=? AND status=\'requested\'');
        $u->bind_param('sssi', $status, $operator, $note, $id);
        if (!$u->execute() || $u->affected_rows !== 1) throw new RuntimeException('Decision could not be saved.');
        if ($decision === 'approve') {
            $member = (string)$o['participant_id'];
            $rank = (int)$o['requested_rank'];
            if ($rank === 9999) {
                $r = $db->prepare('UPDATE m_rank_status SET override_rank=NULL WHERE participant_id=?');
                $r->bind_param('s', $member);
            } else {
                $empty = '[]';
                $r = $db->prepare('INSERT INTO m_rank_status (participant_id,paid_as_rank,title_rank,trail_json,override_rank) VALUES (?,0,0,?,?) ON DUPLICATE KEY UPDATE override_rank=VALUES(override_rank)');
                $r->bind_param('ssi', $member, $empty, $rank);
            }
            if (!$r->execute()) throw new RuntimeException('Rank status could not be updated.');
        }
        $db->commit();
        return [true, $decision === 'approve' ? 'Override approved. It applies from the next weekly close.' : 'Override rejected.'];
    } catch (Throwable $error) {
        $db->rollback();
        return [false, $error->getMessage()];
    }
}

/* Partners at or above a title, newest promotions first. */
function rank_achievers(mysqli $db, int $minRank = 1, int $limit = 200): array
{
    $limit = max(1, min(1000, $limit));
    $st = $db->prepare("SELECT e.participant_id,e.achieved_rank,e.achieved_at,p.display_name FROM m_rank_events e
        LEFT JOIN m_people p ON p.legacy_distributor_id=e.participant_id
        WHERE e.achieved_rank>=? AND e.rank_event_ref LIKE 'RANK2-%' ORDER BY e.achieved_at DESC,e.achieved_rank DESC LIMIT {$limit}");
    $st->bind_param('i', $minRank); $st->execute();
    $rows = [];
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    return $rows;
}

/* How many partners hold each paid-as rank and each title. */
function rank_counts(mysqli $db): array
{
    $rules = comp_rules_current($db);
    $out = [];
    foreach ($rules['ranks'] as $row) $out[(int)$row['rank']] = ['name' => (string)$row['name'], 'paid_as' => 0, 'title' => 0];
    $q = $db->query('SELECT paid_as_rank r,COUNT(*) n FROM m_rank_status GROUP BY paid_as_rank');
    if ($q) while ($r = $q->fetch_assoc()) if (isset($out[(int)$r['r']])) $out[(int)$r['r']]['paid_as'] = (int)$r['n'];
    $q = $db->query('SELECT GREATEST(title_rank,legacy_title_rank) r,COUNT(*) n FROM m_rank_status GROUP BY GREATEST(title_rank,legacy_title_rank)');
    if ($q) while ($r = $q->fetch_assoc()) if (isset($out[(int)$r['r']])) $out[(int)$r['r']]['title'] = (int)$r['n'];
    return $out;
}
