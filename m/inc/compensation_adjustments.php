<?php
declare(strict_types=1);

/*
 * Manual point adjustments (the original admin's wallet credit/debit, made safe):
 * one admin requests with a reason, a different admin approves. A credit adds to the
 * available balance; a debit takes what is available and turns any remainder into a
 * clawback recovered from future pay, so a balance never goes negative. Every step is in
 * the ledger.
 */

require_once __DIR__.'/compensation.php';
require_once __DIR__.'/compensation_plan.php';

function compensation_adjustment_request(mysqli $db, string $memberId, float $points, string $reason, string $operator): array
{
    $memberId = substr(trim($memberId), 0, 110); $reason = substr(trim($reason), 0, 500); $operator = substr(trim($operator), 0, 110);
    $points = compensation_money($points);
    if ($memberId === '' || $operator === '' || abs($points) < 0.01 || abs($points) > 1000000) return [false, 'Member, a non-zero amount up to 1,000,000 points and an operator are required.'];
    if (mb_strlen($reason) < 10) return [false, 'Give a reason of at least 10 characters.'];
    $st = $db->prepare("SELECT 1 FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' LIMIT 1");
    $st->bind_param('s', $memberId); $st->execute();
    if (!$st->get_result()->fetch_row()) return [false, 'Brand Partner not found.'];
    $ref = compensation_ref('ADJ', $memberId, (string)$points, $operator, bin2hex(random_bytes(8)));
    $ins = $db->prepare("INSERT INTO m_comp_adjustments (adjustment_ref,participant_id,points,reason,status,requested_by) VALUES (?,?,?,?,'requested',?)");
    $ins->bind_param('ssdss', $ref, $memberId, $points, $reason, $operator);
    if (!$ins->execute()) return [false, 'The adjustment could not be saved.'];
    return [true, $ref];
}

function compensation_adjustment_decide(mysqli $db, int $id, string $operator, string $decision, string $note = ''): array
{
    $operator = substr(trim($operator), 0, 110); $note = substr(trim($note), 0, 500);
    if ($id <= 0 || $operator === '' || !in_array($decision, ['approve', 'reject'], true)) return [false, 'Invalid adjustment action.'];
    if (!$db->begin_transaction()) return [false, 'Could not start.'];
    try {
        $st = $db->prepare('SELECT * FROM m_comp_adjustments WHERE id=? LIMIT 1 FOR UPDATE');
        $st->bind_param('i', $id); $st->execute();
        $a = $st->get_result()->fetch_assoc();
        if (!$a || (string)$a['status'] !== 'requested') throw new RuntimeException('Only an open request can be decided.');
        if (hash_equals((string)$a['requested_by'], $operator)) throw new RuntimeException('A different admin must decide this adjustment.');
        $member = (string)$a['participant_id']; $points = (float)$a['points']; $ref = (string)$a['adjustment_ref'];
        $appliedAvailable = 0.0; $appliedClaw = 0.0;
        if ($decision === 'approve') {
            $empty = ''; $zero = 0.0; $currency = 'USD';
            $bal = $db->prepare('INSERT INTO m_compensation_balances (participant_id,held,available,reserved,lifetime_earned,currency) VALUES (?,0,0,0,0,?) ON DUPLICATE KEY UPDATE participant_id=participant_id');
            $bal->bind_param('ss', $member, $currency); $bal->execute();
            $lock = $db->prepare('SELECT available FROM m_compensation_balances WHERE participant_id=? FOR UPDATE');
            $lock->bind_param('s', $member); $lock->execute();
            $available = (float)($lock->get_result()->fetch_assoc()['available'] ?? 0);
            if ($points > 0) {
                $appliedAvailable = $points;
                $u = $db->prepare('UPDATE m_compensation_balances SET available=available+?,lifetime_earned=lifetime_earned+?,row_version=row_version+1 WHERE participant_id=?');
                $u->bind_param('dds', $points, $points, $member);
                if (!$u->execute()) throw new RuntimeException('Balance update failed.');
                $entry = compensation_ref('LEDGER', $ref, 'credit');
                $l = $db->prepare("INSERT INTO m_compensation_ledger (entry_ref,award_ref,period_ref,participant_id,event_type,amount,held_delta,available_delta,reserved_delta,liability_delta,currency,related_entry_ref,operator_id) VALUES (?,?,?,?,'adjustment_credit',?,?,?,?,?,?,?,?)");
                $l->bind_param('ssssdddddsss', $entry, $empty, $empty, $member, $points, $zero, $points, $zero, $points, $currency, $ref, $operator);
                if (!$l->execute()) throw new RuntimeException('Ledger entry failed.');
            } else {
                $debit = -$points;
                $appliedAvailable = round(min($debit, max(0.0, $available)), 2);
                $appliedClaw = round($debit - $appliedAvailable, 2);
                if ($appliedAvailable > 0) {
                    $u = $db->prepare('UPDATE m_compensation_balances SET available=available-?,lifetime_reversed=lifetime_reversed+?,row_version=row_version+1 WHERE participant_id=? AND available>=?');
                    $u->bind_param('ddsd', $appliedAvailable, $appliedAvailable, $member, $appliedAvailable);
                    if (!$u->execute() || $u->affected_rows !== 1) throw new RuntimeException('Balance update failed.');
                    $entry = compensation_ref('LEDGER', $ref, 'debit');
                    $neg = -$appliedAvailable;
                    $l = $db->prepare("INSERT INTO m_compensation_ledger (entry_ref,award_ref,period_ref,participant_id,event_type,amount,held_delta,available_delta,reserved_delta,liability_delta,currency,related_entry_ref,operator_id) VALUES (?,?,?,?,'adjustment_debit',?,?,?,?,?,?,?,?)");
                    $l->bind_param('ssssdddddsss', $entry, $empty, $empty, $member, $appliedAvailable, $zero, $neg, $zero, $neg, $currency, $ref, $operator);
                    if (!$l->execute()) throw new RuntimeException('Ledger entry failed.');
                }
                if ($appliedClaw > 0) {
                    $cref = compensation_ref('CLAW', $ref);
                    $expires = date('Y-m-d H:i:s', strtotime('+12 months'));
                    $c = $db->prepare("INSERT INTO m_comp_clawbacks (clawback_ref,participant_id,source_type,source_award_ref,amount,expires_at,note) VALUES (?,?,'adjustment',?,?,?,?)");
                    $c->bind_param('sssdss', $cref, $member, $ref, $appliedClaw, $expires, $a['reason']);
                    if (!$c->execute()) throw new RuntimeException('Clawback could not be recorded.');
                }
            }
        }
        $status = $decision === 'approve' ? 'approved' : 'rejected';
        $u = $db->prepare("UPDATE m_comp_adjustments SET status=?,decided_by=?,decision_note=?,applied_available=?,applied_clawback=?,decided_at=NOW() WHERE id=? AND status='requested'");
        $u->bind_param('sssddi', $status, $operator, $note, $appliedAvailable, $appliedClaw, $id);
        if (!$u->execute() || $u->affected_rows !== 1) throw new RuntimeException('Decision could not be saved.');
        $db->commit();
        if ($decision === 'reject') return [true, 'Adjustment rejected.'];
        return [true, $points > 0 ? 'Credit applied to the available balance.' : ($appliedClaw > 0 ? 'Debit applied; '.number_format($appliedClaw, 2).' points will be recovered from future pay.' : 'Debit applied.')];
    } catch (Throwable $error) {
        $db->rollback();
        return [false, $error->getMessage()];
    }
}
