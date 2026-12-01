<?php
declare(strict_types=1);

require_once __DIR__.'/compensation_plan.php';
require_once __DIR__.'/compensation.php';
require_once __DIR__.'/compensation_v2.php';

function compensation_close_period_ref(string $startsAt, string $endsAt, string $planVersion = UPWARD_COMPENSATION_PLAN_VERSION): string
{
    return compensation_ref('WEEK', $planVersion, $startsAt, $endsAt);
}

function compensation_close_profile(mysqli $db, string $participantId, array &$cache): ?array
{
    if ($participantId === '') return null;
    if (array_key_exists($participantId, $cache)) return $cache[$participantId];
    $stmt = $db->prepare('SELECT account_kind,current_rank,commission_eligible,status FROM m_people WHERE legacy_distributor_id=? LIMIT 1');
    $stmt->bind_param('s', $participantId);
    if (!$stmt->execute()) throw new RuntimeException('close_profile_lookup_failed');
    $cache[$participantId] = $stmt->get_result()->fetch_assoc() ?: null;
    return $cache[$participantId];
}

function compensation_close_eligible(mysqli $db, string $participantId, array &$cache): bool
{
    $profile = compensation_close_profile($db, $participantId, $cache);
    return $profile
        && (string)$profile['account_kind'] === 'distributor'
        && (int)$profile['commission_eligible'] === 1
        && (string)$profile['status'] === 'active';
}

function compensation_close_rank(mysqli $db, string $participantId, array &$cache): int
{
    $profile = compensation_close_profile($db, $participantId, $cache);
    return $profile ? max(0, min(14, (int)$profile['current_rank'])) : 0;
}

function compensation_close_uplines(mysqli $db, string $memberId, int $limit): array
{
    $uplines = [];
    $seen = [$memberId => true];
    $current = $memberId;
    for ($level = 1; $level <= $limit; $level++) {
        $stmt = $db->prepare('SELECT sponsor_id FROM m_sponsor_relationships WHERE member_id=? LIMIT 1');
        $stmt->bind_param('s', $current);
        if (!$stmt->execute()) throw new RuntimeException('close_upline_lookup_failed');
        $row = $stmt->get_result()->fetch_assoc();
        $sponsor = trim((string)($row['sponsor_id'] ?? ''));
        if ($sponsor === '' || isset($seen[$sponsor])) break;
        $uplines[$level] = $sponsor;
        $seen[$sponsor] = true;
        $current = $sponsor;
    }
    return $uplines;
}

function compensation_close_add_award(
    array &$awards,
    string $periodRef,
    string $participantId,
    string $sourceEventRef,
    string $sourceParticipantId,
    string $bonusType,
    int $level,
    float $base,
    float $rate,
    float $amount,
    array $metadata = []
): void {
    $amount = compensation_money($amount);
    if ($participantId === '' || $amount <= 0) return;
    $awardRef = compensation_ref('AWD', $periodRef, $participantId, $sourceEventRef, $bonusType, (string)$level);
    $metadataJson = json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!is_string($metadataJson)) $metadataJson = '{}';
    $awards[$awardRef] = [
        'award_ref' => $awardRef,
        'participant_id' => $participantId,
        'source_event_ref' => $sourceEventRef,
        'source_participant_id' => $sourceParticipantId,
        'bonus_type' => $bonusType,
        'bonus_level' => $level,
        'base_amount' => $base,
        'rate' => $rate,
        'gross_amount' => $amount,
        'metadata_json' => $metadataJson,
        'metadata_sha256' => hash('sha256', $metadataJson),
    ];
}

/* Weekly close entry point: the Upward 40 engine (m/inc/compensation_v2.php). */
function compensation_close_calculate(mysqli $db, string $startsAt, string $endsAt, string $operator): array
{
    return compensation_v2_calculate($db, $startsAt, $endsAt, $operator);
}

/* The original plan's calculator, kept for reference and for replaying pre-launch periods. */
function compensation_close_calculate_v1(mysqli $db, string $startsAt, string $endsAt, string $operator): array
{
    $startTs = strtotime($startsAt);
    $endTs = strtotime($endsAt);
    if ($startTs === false || $endTs === false || $startTs >= $endTs) {
        throw new InvalidArgumentException('Invalid compensation period.');
    }
    $startsAt = date('Y-m-d H:i:s', $startTs);
    $endsAt = date('Y-m-d H:i:s', $endTs);
    $operator = substr(trim($operator), 0, 110);
    if ($operator === '') throw new InvalidArgumentException('Calculator identity is required.');
    $rules = compensation_plan_rules_for_period($db, $startsAt);
    $planVersion = (string)($rules['version'] ?? UPWARD_COMPENSATION_PLAN_VERSION);
    $periodRef = compensation_close_period_ref($startsAt, $endsAt, $planVersion);
    $profileCache = [];
    $awards = [];
    $sourceParts = [];

    $sales = $db->prepare(<<<'SQL'
SELECT sale.event_ref,sale.order_ref,sale.purchaser_id,sale.sponsor_id,sale.occurred_at,
       COALESCE(SUM(adjustment.commissionable_sales),0) net_sales,
       COALESCE(SUM(adjustment.commissionable_bv),0) net_bv
FROM m_compensation_events sale
JOIN m_compensation_events adjustment
  ON adjustment.order_ref=sale.order_ref AND adjustment.occurred_at < ?
WHERE sale.event_type='product_sale' AND sale.occurred_at>=? AND sale.occurred_at<?
GROUP BY sale.event_ref,sale.order_ref,sale.purchaser_id,sale.sponsor_id,sale.occurred_at
ORDER BY sale.event_ref
SQL);
    $sales->bind_param('sss', $endsAt, $startsAt, $endsAt);
    if (!$sales->execute()) throw new RuntimeException('close_sales_lookup_failed');
    $saleRows = $sales->get_result();
    while ($sale = $saleRows->fetch_assoc()) {
        $eventRef = (string)$sale['event_ref'];
        $purchaser = (string)$sale['purchaser_id'];
        $sponsor = (string)$sale['sponsor_id'];
        $netSales = max(0, (float)$sale['net_sales']);
        $netBv = max(0, (float)$sale['net_bv']);
        $sourceParts[] = implode('|', [$eventRef, $purchaser, $sponsor, number_format($netSales, 2, '.', ''), number_format($netBv, 4, '.', '')]);
        if ($netSales <= 0 && $netBv <= 0) continue;

        $purchaserProfile = compensation_close_profile($db, $purchaser, $profileCache);
        $purchaserKind = (string)($purchaserProfile['account_kind'] ?? 'retail_customer');
        if ($purchaserKind !== 'distributor' && compensation_close_eligible($db, $sponsor, $profileCache)) {
            $retail = compensation_retail($netSales, $rules);
            compensation_close_add_award($awards, $periodRef, $sponsor, $eventRef, $purchaser, 'retail', 0, $netSales, (float)$rules['retail_rate'], $retail);
        }

        if ($purchaserKind === 'distributor' && compensation_close_eligible($db, $sponsor, $profileCache)) {
            $prior = $db->prepare("SELECT COUNT(*) FROM m_compensation_events WHERE purchaser_id=? AND event_type='product_sale' AND occurred_at<?");
            $occurred = (string)$sale['occurred_at'];
            $prior->bind_param('ss', $purchaser, $occurred);
            if (!$prior->execute()) throw new RuntimeException('close_first_sale_lookup_failed');
            $isFirst = (int)$prior->get_result()->fetch_row()[0] === 0;
            if ($isFirst) {
                $fastStart = compensation_fast_start($netBv, $rules);
                compensation_close_add_award($awards, $periodRef, $sponsor, $eventRef, $purchaser, 'fast_start', 0, $netBv, (float)$rules['fast_start_rate'], $fastStart);
                $mentors = compensation_close_uplines($db, $sponsor, 3);
                foreach (compensation_fast_mentorship($fastStart, $rules) as $level => $amount) {
                    $mentor = (string)($mentors[$level] ?? '');
                    if (compensation_close_eligible($db, $mentor, $profileCache)) {
                        $rates = $rules['fast_mentorship_rates'];
                        compensation_close_add_award($awards, $periodRef, $mentor, $eventRef, $sponsor, 'fast_mentorship', (int)$level, $fastStart, (float)$rates[$level], $amount);
                    }
                }
            }
        }

        $uplines = compensation_close_uplines($db, $purchaser, 10);
        foreach ($uplines as $level => $upline) {
            if (!compensation_close_eligible($db, $upline, $profileCache)) continue;
            $rank = compensation_close_rank($db, $upline, $profileCache);
            $unilevel = compensation_unilevel($netBv, (int)$level, $rank, $rules);
            if (!$unilevel['qualified']) continue;
            compensation_close_add_award(
                $awards, $periodRef, $upline, $eventRef, $purchaser, 'unilevel', (int)$level,
                $netBv, (float)$unilevel['rate'], (float)$unilevel['award'], ['rank' => $rank]
            );
            $leaders = compensation_close_uplines($db, $upline, 2);
            foreach ($leaders as $leaderLevel => $leader) {
                if (!compensation_close_eligible($db, $leader, $profileCache)) continue;
                $leaderRank = compensation_close_rank($db, $leader, $profileCache);
                $match = compensation_leadership_match((float)$unilevel['award'], (int)$leaderLevel, $leaderRank, $rules);
                if ($match['qualified']) {
                    compensation_close_add_award(
                        $awards, $periodRef, $leader, $eventRef, $upline, 'leadership_match', (int)$leaderLevel,
                        (float)$unilevel['award'], (float)$match['rate'], (float)$match['award'], ['rank' => $leaderRank]
                    );
                }
            }
        }
    }

    $volume = $db->prepare(<<<'SQL'
SELECT participant_id,
       COALESCE(SUM(CASE WHEN volume_type='personal' THEN bv ELSE 0 END),0) personal_bv,
       COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='L' THEN bv ELSE 0 END),0) left_bv,
       COALESCE(SUM(CASE WHEN volume_type='binary' AND leg='R' THEN bv ELSE 0 END),0) right_bv
FROM m_volume_events
WHERE occurred_at>=? AND occurred_at<?
GROUP BY participant_id
ORDER BY participant_id
SQL);
    $volume->bind_param('ss', $startsAt, $endsAt);
    if (!$volume->execute()) throw new RuntimeException('close_volume_lookup_failed');
    $volumeRows = $volume->get_result();
    $carryRows = [];
    while ($volumeRow = $volumeRows->fetch_assoc()) {
        $participant = (string)$volumeRow['participant_id'];
        if (!compensation_close_eligible($db, $participant, $profileCache)) continue;
        $previous = $db->prepare(<<<'SQL'
SELECT carry.closing_left_bv,carry.closing_right_bv
FROM m_binary_carry carry JOIN m_compensation_periods period ON period.period_ref=carry.period_ref
WHERE carry.participant_id=? AND period.ends_at<=? AND period.status IN ('posted','closed')
ORDER BY period.ends_at DESC LIMIT 1
SQL);
        $previous->bind_param('ss', $participant, $startsAt);
        if (!$previous->execute()) throw new RuntimeException('close_carry_lookup_failed');
        $priorCarry = $previous->get_result()->fetch_assoc() ?: ['closing_left_bv' => 0, 'closing_right_bv' => 0];
        $openingLeft = max(0, (float)$priorCarry['closing_left_bv']);
        $openingRight = max(0, (float)$priorCarry['closing_right_bv']);
        $earnedLeft = max(0, (float)$volumeRow['left_bv']);
        $earnedRight = max(0, (float)$volumeRow['right_bv']);
        $personal = max(0, (float)$volumeRow['personal_bv']);
        $left = $openingLeft + $earnedLeft;
        $right = $openingRight + $earnedRight;

        $direct = $db->prepare(<<<'SQL'
SELECT leg,COUNT(*) members
FROM m_binary_positions position JOIN m_people person ON person.legacy_distributor_id=position.member_id
WHERE position.parent_id=? AND position.position_status='active' AND person.status='active' AND person.commission_eligible=1
GROUP BY leg
SQL);
        $direct->bind_param('s', $participant);
        if (!$direct->execute()) throw new RuntimeException('close_binary_direct_lookup_failed');
        $hasLeft = false; $hasRight = false;
        $directRows = $direct->get_result();
        while ($directRow = $directRows->fetch_assoc()) {
            if ((string)$directRow['leg'] === 'L' && (int)$directRow['members'] > 0) $hasLeft = true;
            if ((string)$directRow['leg'] === 'R' && (int)$directRow['members'] > 0) $hasRight = true;
        }
        $rank = compensation_close_rank($db, $participant, $profileCache);
        $binary = compensation_binary([
            'left_volume' => $left,
            'right_volume' => $right,
            'personal_volume' => $personal,
            'rank' => $rank,
            'has_active_left_direct' => $hasLeft,
            'has_active_right_direct' => $hasRight,
            'rules' => $rules,
        ]);
        if ((float)$binary['award'] > 0) {
            compensation_close_add_award(
                $awards, $periodRef, $participant, 'binary:'.$periodRef, $participant, 'binary', 0,
                (float)$binary['matched_volume'], (float)$binary['rate'], (float)$binary['award'],
                ['rank' => $rank, 'capped' => (bool)$binary['capped']]
            );
        }
        $carryRows[$participant] = [
            'opening_left' => $openingLeft, 'opening_right' => $openingRight,
            'earned_left' => $earnedLeft, 'earned_right' => $earnedRight,
            'consumed_left' => max(0, $left - (float)$binary['left_carry']),
            'consumed_right' => max(0, $right - (float)$binary['right_carry']),
            'closing_left' => (float)$binary['left_carry'], 'closing_right' => (float)$binary['right_carry'],
        ];
        $sourceParts[] = implode('|', ['binary', $participant, $personal, $left, $right, $rank, (int)$hasLeft, (int)$hasRight]);
    }

    $ranks = $db->prepare("SELECT rank_event_ref,participant_id,achieved_rank FROM m_rank_events WHERE status='verified' AND achieved_at>=? AND achieved_at<? ORDER BY rank_event_ref");
    $ranks->bind_param('ss', $startsAt, $endsAt);
    if (!$ranks->execute()) throw new RuntimeException('close_rank_events_lookup_failed');
    $rankRows = $ranks->get_result();
    while ($rankRow = $rankRows->fetch_assoc()) {
        $participant = (string)$rankRow['participant_id'];
        if (!compensation_close_eligible($db, $participant, $profileCache)) continue;
        $rank = (int)$rankRow['achieved_rank'];
        $award = compensation_rank_award($rank, $rules);
        if ($award['qualified']) {
            compensation_close_add_award(
                $awards, $periodRef, $participant, (string)$rankRow['rank_event_ref'], $participant,
                'rank_achievement', $rank, $rank, 1.0, (float)$award['award'], ['rank_name' => $award['name']]
            );
        }
        $sourceParts[] = 'rank|'.implode('|', array_values($rankRow));
    }

    ksort($awards, SORT_STRING);
    sort($sourceParts, SORT_STRING);
    $sourceDigest = hash('sha256', implode("\n", $sourceParts));
    $awardDigest = hash('sha256', json_encode($awards, JSON_UNESCAPED_SLASHES));
    $gross = compensation_money(array_sum(array_column($awards, 'gross_amount')));
    $holdRaw = getenv('COMPENSATION_HOLD_DAYS');
    $holdDays = max(0, min(120, (int)(($holdRaw === false || $holdRaw === '') ? 30 : $holdRaw)));
    $availableAt = date('Y-m-d H:i:s', $endTs + ($holdDays * 86400));

    if (!$db->begin_transaction()) throw new RuntimeException('close_transaction_start_failed');
    try {
        $existing = $db->prepare('SELECT status,source_digest,award_digest,gross_awards,award_count FROM m_compensation_periods WHERE period_ref=? LIMIT 1 FOR UPDATE');
        $existing->bind_param('s', $periodRef);
        if (!$existing->execute()) throw new RuntimeException('close_period_lookup_failed');
        $period = $existing->get_result()->fetch_assoc();
        if ($period) {
            if (!hash_equals((string)$period['source_digest'], $sourceDigest) || !hash_equals((string)$period['award_digest'], $awardDigest)) {
                throw new RuntimeException('close_period_source_changed');
            }
            $db->commit();
            return ['period_ref' => $periodRef, 'status' => $period['status'], 'award_count' => (int)$period['award_count'], 'gross_awards' => (float)$period['gross_awards'], 'replay' => true];
        }
        $insertPeriod = $db->prepare(<<<'SQL'
INSERT INTO m_compensation_periods
  (period_ref,period_type,starts_at,ends_at,plan_version,status,source_digest,award_digest,gross_awards,award_count,calculated_by,calculated_at)
VALUES (?,'weekly',?,?,?,'calculated',?,?,?,?,?,NOW())
SQL);
        $count = count($awards);
        $version = $planVersion;
        $insertPeriod->bind_param('ssssssdis', $periodRef, $startsAt, $endsAt, $version, $sourceDigest, $awardDigest, $gross, $count, $operator);
        if (!$insertPeriod->execute()) throw new RuntimeException('close_period_insert_failed');

        $awardInsert = $db->prepare(<<<'SQL'
INSERT INTO m_compensation_awards
  (award_ref,period_ref,participant_id,source_event_ref,source_participant_id,bonus_type,bonus_level,base_amount,rate,gross_amount,status,available_at,metadata_json,metadata_sha256)
VALUES (?,?,?,?,?,?,?,?,?,?,'calculated',?,?,?)
SQL);
        foreach ($awards as $award) {
            $awardInsert->bind_param(
                'ssssssidddsss',
                $award['award_ref'], $periodRef, $award['participant_id'], $award['source_event_ref'],
                $award['source_participant_id'], $award['bonus_type'], $award['bonus_level'],
                $award['base_amount'], $award['rate'], $award['gross_amount'], $availableAt,
                $award['metadata_json'], $award['metadata_sha256']
            );
            if (!$awardInsert->execute()) throw new RuntimeException('close_award_insert_failed');
        }
        $carryInsert = $db->prepare(<<<'SQL'
INSERT INTO m_binary_carry
  (participant_id,period_ref,opening_left_bv,opening_right_bv,earned_left_bv,earned_right_bv,
   consumed_left_bv,consumed_right_bv,closing_left_bv,closing_right_bv,calculation_sha256)
VALUES (?,?,?,?,?,?,?,?,?,?,?)
SQL);
        foreach ($carryRows as $participant => $carry) {
            $carryDigest = hash('sha256', json_encode($carry, JSON_UNESCAPED_SLASHES));
            $carryInsert->bind_param(
                'ssdddddddds',
                $participant, $periodRef, $carry['opening_left'], $carry['opening_right'], $carry['earned_left'],
                $carry['earned_right'], $carry['consumed_left'], $carry['consumed_right'], $carry['closing_left'],
                $carry['closing_right'], $carryDigest
            );
            if (!$carryInsert->execute()) throw new RuntimeException('close_carry_insert_failed');
        }
        if (!$db->commit()) throw new RuntimeException('close_commit_failed');
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
    return ['period_ref' => $periodRef, 'status' => 'calculated', 'award_count' => count($awards), 'gross_awards' => $gross, 'replay' => false];
}

function compensation_close_approve(mysqli $db, string $periodRef, string $operator): bool
{
    if (!compensation_v2_verify($db, $periodRef)[0]) return false;
    if (!$db->begin_transaction()) return false;
    try {
        $stmt = $db->prepare('SELECT status,calculated_by FROM m_compensation_periods WHERE period_ref=? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('s', $periodRef);
        if (!$stmt->execute()) throw new RuntimeException('approve_period_lookup_failed');
        $period = $stmt->get_result()->fetch_assoc();
        if (!$period || (string)$period['status'] !== 'calculated' || hash_equals((string)$period['calculated_by'], $operator)) {
            throw new RuntimeException('approve_separation_of_duties_failed');
        }
        $update = $db->prepare("UPDATE m_compensation_periods SET status='approved',approved_by=?,approved_at=NOW() WHERE period_ref=? AND status='calculated'");
        $update->bind_param('ss', $operator, $periodRef);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('approve_period_update_failed');
        $db->commit();
        return true;
    } catch (Throwable $error) {
        $db->rollback();
        return false;
    }
}

function compensation_close_post(mysqli $db, string $periodRef, string $operator): bool
{
    if (!compensation_v2_verify($db, $periodRef)[0]) return false;
    if (!$db->begin_transaction()) return false;
    try {
        $periodStmt = $db->prepare("SELECT status,approved_by FROM m_compensation_periods WHERE period_ref=? LIMIT 1 FOR UPDATE");
        $periodStmt->bind_param('s', $periodRef);
        if (!$periodStmt->execute()) throw new RuntimeException('post_period_lookup_failed');
        $period = $periodStmt->get_result()->fetch_assoc();
        if (!$period || (string)$period['status'] !== 'approved') throw new RuntimeException('post_period_not_approved');
        if (hash_equals((string)($period['approved_by'] ?? ''), $operator)) throw new RuntimeException('post_separation_of_duties_failed');
        $awards = $db->prepare("SELECT * FROM m_compensation_awards WHERE period_ref=? AND status='calculated' ORDER BY award_ref FOR UPDATE");
        $awards->bind_param('s', $periodRef);
        if (!$awards->execute()) throw new RuntimeException('post_awards_lookup_failed');
        $rows = $awards->get_result();
        while ($award = $rows->fetch_assoc()) {
            $amount = compensation_money((float)$award['gross_amount'] - (float)$award['reversed_amount']);
            $participant = (string)$award['participant_id'];
            $awardRef = (string)$award['award_ref'];
            if ($amount <= 0) {
                $mark = $db->prepare("UPDATE m_compensation_awards SET status='held' WHERE id=? AND status='calculated'");
                $awardId = (int)$award['id'];
                $mark->bind_param('i', $awardId);
                if (!$mark->execute() || $mark->affected_rows !== 1) throw new RuntimeException('post_award_update_failed');
                continue;
            }
            $entryRef = compensation_ref('LEDGER', $awardRef, 'held');
            $currency = 'USD';
            $ledger = $db->prepare(<<<'SQL'
INSERT INTO m_compensation_ledger
  (entry_ref,award_ref,period_ref,participant_id,event_type,amount,held_delta,available_delta,reserved_delta,liability_delta,currency,operator_id)
VALUES (?,?,?,?,'award_held',?,?,0,0,?,?,?)
SQL);
            $ledger->bind_param('ssssdddss', $entryRef, $awardRef, $periodRef, $participant, $amount, $amount, $amount, $currency, $operator);
            if (!$ledger->execute()) throw new RuntimeException('post_ledger_insert_failed');
            $balance = $db->prepare(<<<'SQL'
INSERT INTO m_compensation_balances (participant_id,held,available,reserved,lifetime_earned,currency)
VALUES (?, ?,0,0,?,?)
ON DUPLICATE KEY UPDATE held=held+VALUES(held),lifetime_earned=lifetime_earned+VALUES(lifetime_earned),row_version=row_version+1
SQL);
            $balance->bind_param('sdds', $participant, $amount, $amount, $currency);
            if (!$balance->execute()) throw new RuntimeException('post_balance_update_failed');
            $mark = $db->prepare("UPDATE m_compensation_awards SET status='held' WHERE id=? AND status='calculated'");
            $awardId = (int)$award['id'];
            $mark->bind_param('i', $awardId);
            if (!$mark->execute() || $mark->affected_rows !== 1) throw new RuntimeException('post_award_update_failed');
        }
        compensation_v2_apply_effects($db, $periodRef, $operator);
        $update = $db->prepare("UPDATE m_compensation_periods SET status='posted',posted_by=?,posted_at=NOW() WHERE period_ref=? AND status='approved'");
        $update->bind_param('ss', $operator, $periodRef);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('post_period_update_failed');
        $db->commit();
        return true;
    } catch (Throwable $error) {
        $db->rollback();
        return false;
    }
}

function compensation_mature_awards(mysqli $db, string $operator = 'system:maturity'): int
{
    if (!$db->begin_transaction()) return 0;
    $matured = 0;
    try {
        $stmt = $db->prepare("SELECT * FROM m_compensation_awards WHERE status='held' AND available_at<=NOW() ORDER BY id FOR UPDATE");
        if (!$stmt->execute()) throw new RuntimeException('maturity_awards_lookup_failed');
        $rows = $stmt->get_result();
        while ($award = $rows->fetch_assoc()) {
            $amount = max(0, (float)$award['gross_amount'] - (float)$award['reversed_amount']);
            $participant = (string)$award['participant_id'];
            $awardRef = (string)$award['award_ref'];
            if ($amount > 0) {
                $entryRef = compensation_ref('LEDGER', $awardRef, 'available');
                $currency = 'USD';
                $negative = -$amount;
                $ledger = $db->prepare(<<<'SQL'
INSERT INTO m_compensation_ledger
  (entry_ref,award_ref,period_ref,participant_id,event_type,amount,held_delta,available_delta,reserved_delta,liability_delta,currency,operator_id)
VALUES (?,?,?,?,'award_available',?,?,?,0,0,?,?)
SQL);
                $periodRef = (string)$award['period_ref'];
                $ledger->bind_param('ssssdddss', $entryRef, $awardRef, $periodRef, $participant, $amount, $negative, $amount, $currency, $operator);
                if (!$ledger->execute()) throw new RuntimeException('maturity_ledger_insert_failed');
                $balance = $db->prepare('UPDATE m_compensation_balances SET held=held-?,available=available+?,row_version=row_version+1 WHERE participant_id=? AND held>=?');
                $balance->bind_param('ddsd', $amount, $amount, $participant, $amount);
                if (!$balance->execute() || $balance->affected_rows !== 1) throw new RuntimeException('maturity_balance_update_failed');
            }
            $mark = $db->prepare("UPDATE m_compensation_awards SET status='available' WHERE id=? AND status='held'");
            $awardId = (int)$award['id'];
            $mark->bind_param('i', $awardId);
            if (!$mark->execute() || $mark->affected_rows !== 1) throw new RuntimeException('maturity_award_update_failed');
            $matured++;
        }
        $db->commit();
        return $matured;
    } catch (Throwable $error) {
        $db->rollback();
        return 0;
    }
}

/* ---------- the empty-week rule (go-live audit 2026-11-12, #130) ----------
   A week in which nothing happened has nothing for two people to check: no sale, no volume, no award, nothing owed and
   nothing recovered. The scheduler used to calculate such a week and then wait for one person to approve it and
   another to post it, so before the first sale (and in any quiet week after) every later week queued behind it.
   Now the scheduler closes an empty week itself. Any week with a sale, volume, an award, an instalment, a deferral,
   a clawback, a delivery fee or a promotion still waits for one person to approve it and a different person to post it. */

/* True when the stored week is calculated and nothing in it moves money or promotes anyone. The only thing an empty
   week may carry is the weekly rank bookkeeping (each partner's qualification trail gets this week appended) and
   carry that simply rolls forward. */
function compensation_close_week_is_empty(mysqli $db, string $periodRef): bool
{
    $stmt = $db->prepare('SELECT * FROM m_compensation_periods WHERE period_ref=? LIMIT 1');
    if (!$stmt) return false;
    $stmt->bind_param('s', $periodRef);
    if (!$stmt->execute()) return false;
    $period = $stmt->get_result()->fetch_assoc();
    if (!$period || (string)$period['status'] !== 'calculated') return false;
    foreach (['award_count', 'gross_awards', 'sales_points', 'volume_points', 'trimmed_points', 'deferred_points', 'clawback_points'] as $column) {
        if (abs((float)($period[$column] ?? 0)) > 0.00001) return false;
    }
    $none = static function (string $sql) use ($db, $periodRef): bool {
        $count = $db->prepare($sql);
        if (!$count) return false;
        $count->bind_param('s', $periodRef);
        if (!$count->execute()) return false;
        return (int)($count->get_result()->fetch_row()[0] ?? 1) === 0;
    };
    if (!$none('SELECT COUNT(*) FROM m_compensation_awards WHERE period_ref=?')) return false;
    if (!$none('SELECT COUNT(*) FROM m_comp_week_members WHERE period_ref=? AND (gross_points<>0 OR own_pv<>0 OR customer_pv<>0 OR left_pv<>0 OR right_pv<>0)')) return false;
    if (!$none('SELECT COUNT(*) FROM m_binary_carry WHERE period_ref=? AND (earned_left_bv<>0 OR earned_right_bv<>0 OR consumed_left_bv<>0 OR consumed_right_bv<>0)')) return false;
    $effects = $db->prepare('SELECT effect_type,payload_json FROM m_comp_period_effects WHERE period_ref=?');
    if (!$effects) return false;
    $effects->bind_param('s', $periodRef);
    if (!$effects->execute()) return false;
    $rows = $effects->get_result();
    while ($effect = $rows->fetch_assoc()) {
        if ((string)$effect['effect_type'] !== 'rank_status') return false;
        $payload = json_decode((string)$effect['payload_json'], true);
        if (!is_array($payload) || (int)($payload['title_rank'] ?? 0) > (int)($payload['previous_title'] ?? 0)) return false;   /* a promotion is for people to see */
    }
    return true;
}

/* Close one empty week without approval. It is checked against today's data first (a sale backdated into it since it
   was calculated keeps it for people), its rank bookkeeping is applied as posting would apply it, and the close is
   written to the audit trail. Returns false, and changes nothing, for any week that is not empty. */
function compensation_close_empty_week(mysqli $db, string $periodRef): bool
{
    if (strncmp($periodRef, 'WEEK2-', 6) !== 0 || !compensation_close_week_is_empty($db, $periodRef)) return false;
    if (!compensation_v2_verify($db, $periodRef)[0]) return false;
    if (!$db->begin_transaction()) return false;
    try {
        $operator = 'system:empty-week';
        $lock = $db->prepare('SELECT status,starts_at,ends_at FROM m_compensation_periods WHERE period_ref=? LIMIT 1 FOR UPDATE');
        $lock->bind_param('s', $periodRef);
        if (!$lock->execute()) throw new RuntimeException('empty_week_lookup_failed');
        $period = $lock->get_result()->fetch_assoc();
        if (!$period || (string)$period['status'] !== 'calculated' || !compensation_close_week_is_empty($db, $periodRef)) throw new RuntimeException('empty_week_changed');
        compensation_v2_apply_effects($db, $periodRef, $operator);
        $update = $db->prepare("UPDATE m_compensation_periods SET status='closed',closed_at=NOW() WHERE period_ref=? AND status='calculated'");
        $update->bind_param('s', $periodRef);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('empty_week_update_failed');
        $key = 'comp.empty_week_closed';
        $old = json_encode(['period_ref' => $periodRef, 'starts_at' => $period['starts_at'], 'ends_at' => $period['ends_at'], 'status' => 'calculated']);
        $new = json_encode(['status' => 'closed']);
        $reason = 'No sales, volume, awards or payments in this week: closed by the scheduler without approval.';
        $audit = $db->prepare('INSERT INTO m_settings_audit (setting_key,old_value_json,new_value_json,changed_by,reason) VALUES (?,?,?,?,?)');
        if (!$audit) throw new RuntimeException('empty_week_audit_failed');
        $audit->bind_param('sssss', $key, $old, $new, $operator, $reason);
        if (!$audit->execute()) throw new RuntimeException('empty_week_audit_failed');
        $db->commit();
        return true;
    } catch (Throwable $error) {
        $db->rollback();
        return false;
    }
}

/* The scheduler's weekly close (m/cron.d/20-compensation.php): calculate the next finished week as before, and close
   it at once when it is empty, so a run of quiet weeks is caught up (eight a run at most) and the first week with
   activity is the one left waiting for people. Returns the log line. */
function compensation_close_auto(mysqli $db, ?int $now = null): string
{
    $closed = [];
    $line = '';
    for ($i = 0; $i <= 8; $i++) {
        $line = compensation_v2_auto_close($db, $now);
        if ($i === 8) break;
        $query = $db->query("SELECT period_ref,ends_at,status FROM m_compensation_periods WHERE period_ref LIKE 'WEEK2-%' ORDER BY ends_at DESC LIMIT 1");
        $last = $query ? $query->fetch_assoc() : null;
        if (!$last || (string)$last['status'] !== 'calculated' || !compensation_close_empty_week($db, (string)$last['period_ref'])) break;
        $closed[] = substr((string)$last['ends_at'], 0, 10);
    }
    if (!$closed) return $line;
    return 'Weekly close: '.count($closed).' week'.(count($closed) === 1 ? '' : 's').' with no activity closed without approval (ending '.implode(', ', $closed).'). '.$line;
}
