<?php
declare(strict_types=1);

require_once __DIR__.'/compensation_plan.php';
require_once __DIR__.'/compensation.php';

function compensation_payout_min(): float
{
    $configured = env_decimal('COMPENSATION_PAYOUT_MIN', 1, 1000000);
    return $configured ?? 50.0;
}

function compensation_plan_create_draft(mysqli $db, string $version, string $effectiveFrom, string $rulesJson, string $operator): array
{
    $version = substr(trim($version), 0, 80);
    $operator = substr(trim($operator), 0, 110);
    $timestamp = strtotime($effectiveFrom);
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{2,79}$/', $version)) return [false, 'Use a 3-80 character plan version.'];
    if ($operator === '') return [false, 'A named operator is required.'];
    if ($timestamp === false || $timestamp < time() + 3600) return [false, 'The effective time must be at least one hour in the future.'];
    try {
        $decoded = json_decode($rulesJson, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) throw new InvalidArgumentException('Rules must be a JSON object.');
        $rules = compensation_plan_validate($decoded);
        $canonical = json_encode($rules, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (Throwable $error) {
        return [false, 'Plan rules are invalid: '.$error->getMessage()];
    }
    $effective = date('Y-m-d H:i:s', $timestamp);
    $digest = hash('sha256', $canonical);
    $stmt = $db->prepare("INSERT INTO m_compensation_plan_versions (plan_version,effective_from,status,rules_json,rules_sha256,created_by) VALUES (?,?,'draft',?,?,?)");
    if (!$stmt) return [false, 'Plan storage is unavailable.'];
    $stmt->bind_param('sssss', $version, $effective, $canonical, $digest, $operator);
    if (!$stmt->execute()) return [false, $stmt->errno === 1062 ? 'That plan version already exists.' : 'The plan draft could not be saved.'];
    return [true, $version];
}

function compensation_plan_approve(mysqli $db, int $id, string $operator): bool
{
    $operator = substr(trim($operator), 0, 110);
    if ($id <= 0 || $operator === '' || !$db->begin_transaction()) return false;
    try {
        $stmt = $db->prepare('SELECT status,created_by,effective_from,rules_json,rules_sha256 FROM m_compensation_plan_versions WHERE id=? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) throw new RuntimeException('plan_lookup_failed');
        $plan = $stmt->get_result()->fetch_assoc();
        if (!$plan || (string)$plan['status'] !== 'draft' || hash_equals((string)$plan['created_by'], $operator)) throw new RuntimeException('plan_separation_failed');
        if (strtotime((string)$plan['effective_from']) < time() + 300) throw new RuntimeException('plan_effective_time_passed');
        $json = (string)$plan['rules_json'];
        $decoded = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        $rules = compensation_plan_validate(is_array($decoded) ? $decoded : []);
        $canonical = json_encode($rules, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (!hash_equals((string)$plan['rules_sha256'], hash('sha256', $canonical))) throw new RuntimeException('plan_digest_failed');
        $update = $db->prepare("UPDATE m_compensation_plan_versions SET status='active',approved_by=?,approved_at=NOW() WHERE id=? AND status='draft'");
        $update->bind_param('si', $operator, $id);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('plan_approval_failed');
        $db->commit();
        return true;
    } catch (Throwable $error) {
        $db->rollback();
        return false;
    }
}

/*
 * Where and how a Brand Partner is paid. With the support module present, payouts go only to
 * a verified bank account in the partner's own name, in that account's country, converted
 * from points at the country's commission rate. Without it, the earlier email destination in
 * the default country is used.
 */
function compensation_payout_context(mysqli $db, string $participantId): array
{
    $profile = null; $needsProfile = function_exists('payout_profile_verified');
    if ($needsProfile) {
        $st = $db->prepare("SELECT person_ref FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' LIMIT 1");
        $st->bind_param('s', $participantId); $st->execute();
        $personRef = (string)($st->get_result()->fetch_assoc()['person_ref'] ?? '');
        if ($personRef !== '') $profile = payout_profile_verified($db, $personRef);
    }
    $country = null;
    if ($profile && !empty($profile['country_code']) && function_exists('country_get')) $country = country_get((string)$profile['country_code']);
    if (!$country) $country = function_exists('country_default') ? country_default() : ['country_code' => 'US', 'currency' => 'USD', 'commission_rate' => 1, 'payout_minimum_local' => 0];
    $rate = max(0.0001, (float)$country['commission_rate']);
    $minLocal = (float)($country['payout_minimum_local'] ?? 0);
    $minPoints = $minLocal > 0 ? round($minLocal / $rate, 2) : compensation_payout_min();
    return ['profile' => $profile, 'needs_profile' => $needsProfile, 'country' => $country, 'rate' => $rate,
        'currency' => strtoupper((string)$country['currency']), 'min_points' => $minPoints];
}

function compensation_payout_request(mysqli $db, string $participantId, float $amount, string $destinationEmail, string $requestedBy): array
{
    $participantId = substr(trim($participantId), 0, 110);
    $destinationEmail = strtolower(trim($destinationEmail));
    $requestedBy = substr(trim($requestedBy), 0, 110);
    $amount = compensation_money($amount);
    if ($participantId === '' || $requestedBy === '') return [false, 'Invalid payout request.'];
    $context = compensation_payout_context($db, $participantId);
    $profile = $context['profile'];
    if ($context['needs_profile'] && !$profile) return [false, 'Add your bank account and have it verified before requesting a payout.'];
    if (!$profile && !filter_var($destinationEmail, FILTER_VALIDATE_EMAIL)) return [false, 'Invalid payout request.'];
    if ((string)$context['country']['country_code'] === 'US' && empty($profile['tax_id_last4'])) {
        $ytd = $db->prepare("SELECT COALESCE(SUM(local_amount),0) FROM m_compensation_payout_requests WHERE participant_id=? AND status IN ('approved','paid') AND YEAR(requested_at)=YEAR(NOW())");
        $ytd->bind_param('s', $participantId); $ytd->execute();
        $paidThisYear = (float)($ytd->get_result()->fetch_row()[0] ?? 0);
        if ($paidThisYear + $amount * (float)$context['rate'] >= 600.0) return [false, 'US payouts of $600 or more in a year need your taxpayer number (SSN or EIN) on your payout account. Add it under Payout account, then request again.'];
    }
    if ($amount < $context['min_points']) return [false, 'The minimum payout is '.number_format($context['min_points'], 2).' points.'];
    $rate = (float)$context['rate'];
    $localAmount = round($amount * $rate, 2);
    $localCurrency = (string)$context['currency'];
    $countryCode = (string)$context['country']['country_code'];
    $bankName = (string)($profile['bank_name'] ?? ''); $bankCode = (string)($profile['bank_code'] ?? '');
    $accountName = (string)($profile['account_name'] ?? ''); $accountNumber = (string)($profile['account_number'] ?? '');
    if (!$db->begin_transaction()) return [false, 'Could not start payout reservation.'];
    try {
        $balanceStmt = $db->prepare('SELECT available,currency FROM m_compensation_balances WHERE participant_id=? LIMIT 1 FOR UPDATE');
        $balanceStmt->bind_param('s', $participantId);
        if (!$balanceStmt->execute()) throw new RuntimeException('payout_balance_lookup_failed');
        $balance = $balanceStmt->get_result()->fetch_assoc();
        $openClaw = compensation_open_clawbacks($db, $participantId) + compensation_pending_refund_exposure($db, $participantId);   /* open clawbacks and refunds the close has not booked yet */
        if (!$balance || (float)$balance['available'] - $openClaw + 0.0001 < $amount) throw new RuntimeException($openClaw > 0 ? 'The requested amount exceeds the balance available after open refund recoveries.' : 'The requested amount exceeds the available balance.');
        $currency = strtoupper((string)$balance['currency']);
        $requestRef = compensation_ref('PAYREQ', $participantId, $requestedBy, bin2hex(random_bytes(12)));
        $insert = $db->prepare("INSERT INTO m_compensation_payout_requests (request_ref,participant_id,amount,currency,destination_email,status,requested_by,
            points_amount,country_code,commission_rate,local_amount,local_currency,bank_name,bank_code,account_name,account_number)
            VALUES (?,?,?,?,?,'requested',?,?,?,?,?,?,?,?,?,?)");
        $insert->bind_param('ssdsssdsddsssss', $requestRef, $participantId, $amount, $currency, $destinationEmail, $requestedBy,
            $amount, $countryCode, $rate, $localAmount, $localCurrency, $bankName, $bankCode, $accountName, $accountNumber);
        if (!$insert->execute()) throw new RuntimeException('payout_request_insert_failed');
        $balanceUpdate = $db->prepare('UPDATE m_compensation_balances SET available=available-?,reserved=reserved+?,row_version=row_version+1 WHERE participant_id=? AND available>=?');
        $balanceUpdate->bind_param('ddsd', $amount, $amount, $participantId, $amount);
        if (!$balanceUpdate->execute() || $balanceUpdate->affected_rows !== 1) throw new RuntimeException('payout_reservation_failed');
        $entryRef = compensation_ref('LEDGER', $requestRef, 'reserved');
        $empty = '';
        $zero = 0.0;
        $negative = -$amount;
        $ledger = $db->prepare("INSERT INTO m_compensation_ledger (entry_ref,award_ref,period_ref,participant_id,event_type,amount,held_delta,available_delta,reserved_delta,liability_delta,currency,related_entry_ref,operator_id) VALUES (?,?,?,?,'payout_reserved',?,?,?,?,?,?,?,?)");
        $ledger->bind_param('ssssdddddsss', $entryRef, $empty, $empty, $participantId, $amount, $zero, $negative, $amount, $zero, $currency, $empty, $requestedBy);
        if (!$ledger->execute()) throw new RuntimeException('payout_reservation_ledger_failed');
        $db->commit();
        return [true, $requestRef];
    } catch (Throwable $error) {
        $db->rollback();
        $message = $error->getMessage();
        return [false, str_starts_with($message, 'payout_') ? 'The payout request could not be reserved.' : $message];
    }
}

/* The request's bank account is still the partner's verified payout account (same account number and bank). */
function compensation_payout_account_still_verified(mysqli $db, string $participantId, array $request): bool
{
    if (!function_exists('payout_profile_verified') && is_file(__DIR__.'/kyc.php')) require_once __DIR__.'/kyc.php';
    if (!function_exists('payout_profile_verified')) return false;
    $st = $db->prepare("SELECT person_ref FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' LIMIT 1");
    $st->bind_param('s', $participantId); $st->execute();
    $personRef = (string)($st->get_result()->fetch_row()[0] ?? '');
    $profile = $personRef !== '' ? payout_profile_verified($db, $personRef) : null;
    if (!$profile) return false;
    $norm = static fn($v): string => strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', (string)$v));
    return $norm($profile['account_number'] ?? '') === $norm($request['account_number'] ?? '')
        && $norm($profile['bank_code'] ?? '') === $norm($request['bank_code'] ?? '');
}

function compensation_payout_decide(mysqli $db, int $id, string $operator, string $decision, string $note = '', string $providerRef = ''): array
{
    $operator = substr(trim($operator), 0, 110);
    $decision = strtolower(trim($decision));
    $note = substr(trim($note), 0, 500);
    $providerRef = substr(trim($providerRef), 0, 190);
    if ($id <= 0 || $operator === '' || !in_array($decision, ['approve','reject','paid'], true) || !$db->begin_transaction()) return [false, 'Invalid payout action.'];
    try {
        $stmt = $db->prepare('SELECT * FROM m_compensation_payout_requests WHERE id=? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) throw new RuntimeException('payout_lookup_failed');
        $request = $stmt->get_result()->fetch_assoc();
        if (!$request) throw new RuntimeException('Payout request not found.');
        $status = (string)$request['status'];
        $participant = (string)$request['participant_id'];
        $amount = (float)$request['amount'];
        $currency = (string)$request['currency'];
        $requestRef = (string)$request['request_ref'];
        if ($decision !== 'reject') {
            /* a refund since the request may have taken the earnings behind it: approve and pay only what is still covered (gap 7) */
            $covered = $db->prepare('SELECT available FROM m_compensation_balances WHERE participant_id=? LIMIT 1 FOR UPDATE');
            $covered->bind_param('s', $participant);
            $covered->execute();
            $stillAvailable = (float)($covered->get_result()->fetch_row()[0] ?? 0);
            $exposure = compensation_open_clawbacks($db, $participant) + compensation_pending_refund_exposure($db, $participant);
            if ($stillAvailable + $amount - $exposure + 0.0001 < $amount) throw new RuntimeException('A refund since this request leaves it not fully covered. Reject it, or wait for the weekly close to settle the refund.');
        }
        if ($status === 'paid' || $status === 'rejected' || ($decision === 'approve' && $status === 'approved')) throw new RuntimeException('This payout request is already '.$status.'.');
        /* the bank account is checked again at approval and at payment, not only when the partner asked: an account
           withdrawn or replaced since then must not be paid (council review 2026-10-19) */
        if ($decision !== 'reject' && (string)$request['account_number'] !== '' && !compensation_payout_account_still_verified($db, $participant, $request)) {
            throw new RuntimeException('The partner\'s payout account was changed or withdrawn after this request. Release it so they can request again to their verified account.');
        }
        if ($decision === 'approve') {
            if ($status !== 'requested' || hash_equals((string)$request['requested_by'], $operator)) throw new RuntimeException('A different named operator must approve this request.');
            $update = $db->prepare("UPDATE m_compensation_payout_requests SET status='approved',approved_by=?,decision_note=?,approved_at=NOW(),row_version=row_version+1 WHERE id=? AND status='requested'");
            $update->bind_param('ssi', $operator, $note, $id);
        } elseif ($decision === 'reject') {
            if (!in_array($status, ['requested','approved'], true)) throw new RuntimeException('Only an open payout can be rejected.');
            /* once it is in a payout file it may already have been sent: release only when the bank returned or refused it,
               with that written down (council review 2026-10-19: release after payment let the partner withdraw twice) */
            if ((string)$request['batch_ref'] !== '' && mb_strlen(trim($note)) < 15) {
                throw new RuntimeException('This payout is in payout file '.$request['batch_ref'].' and may already be paid. Release it only if the bank returned or refused the transfer, and say so in the note (at least 15 characters).');
            }
            $update = $db->prepare("UPDATE m_compensation_payout_requests SET status='rejected',rejected_by=?,decision_note=?,rejected_at=NOW(),row_version=row_version+1 WHERE id=? AND status IN ('requested','approved')");
            $update->bind_param('ssi', $operator, $note, $id);
            $balance = $db->prepare('UPDATE m_compensation_balances SET reserved=reserved-?,available=available+?,row_version=row_version+1 WHERE participant_id=? AND reserved>=?');
            $balance->bind_param('ddsd', $amount, $amount, $participant, $amount);
            if (!$balance->execute() || $balance->affected_rows !== 1) throw new RuntimeException('payout_release_failed');
            compensation_payout_ledger($db, $requestRef, $participant, 'payout_released', $amount, $amount, -$amount, 0.0, $currency, $operator);
        } else {
            if ($status !== 'approved') throw new RuntimeException('Only an approved payout can be recorded as paid.');
            if (hash_equals((string)$request['approved_by'], $operator)) throw new RuntimeException('You approved this payout, so a different named operator records the payment.');
            if (strlen($providerRef) < 6) throw new RuntimeException('Enter the bank or transfer reference for this payment (at least 6 characters).');
            $dupe = $db->prepare("SELECT request_ref FROM m_compensation_payout_requests WHERE provider_ref=? AND id<>? AND status='paid' LIMIT 1");
            $dupe->bind_param('si', $providerRef, $id); $dupe->execute();
            if ($dupe->get_result()->fetch_row()) throw new RuntimeException('That bank reference is already recorded on another payout. Each payment has its own reference.');
            $update = $db->prepare("UPDATE m_compensation_payout_requests SET status='paid',paid_by=?,provider='external_csv',provider_ref=?,decision_note=?,paid_at=NOW(),row_version=row_version+1 WHERE id=? AND status='approved'");
            $update->bind_param('sssi', $operator, $providerRef, $note, $id);
            $balance = $db->prepare('UPDATE m_compensation_balances SET reserved=reserved-?,lifetime_paid=lifetime_paid+?,row_version=row_version+1 WHERE participant_id=? AND reserved>=?');
            $balance->bind_param('ddsd', $amount, $amount, $participant, $amount);
            if (!$balance->execute() || $balance->affected_rows !== 1) throw new RuntimeException('payout_paid_balance_failed');
            compensation_payout_ledger($db, $requestRef, $participant, 'payout_paid', $amount, 0.0, -$amount, -$amount, $currency, $operator);
        }
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('payout_status_update_failed');
        $db->commit();
        return [true, $requestRef];
    } catch (Throwable $error) {
        $db->rollback();
        return [false, $error->getMessage()];
    }
}

function compensation_payout_ledger(mysqli $db, string $requestRef, string $participant, string $eventType, float $amount, float $availableDelta, float $reservedDelta, float $liabilityDelta, string $currency, string $operator): void
{
    $entryRef = compensation_ref('LEDGER', $requestRef, $eventType);
    $empty = '';
    $zero = 0.0;
    $stmt = $db->prepare('INSERT INTO m_compensation_ledger (entry_ref,award_ref,period_ref,participant_id,event_type,amount,held_delta,available_delta,reserved_delta,liability_delta,currency,related_entry_ref,operator_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->bind_param('sssssdddddsss', $entryRef, $empty, $empty, $participant, $eventType, $amount, $zero, $availableDelta, $reservedDelta, $liabilityDelta, $currency, $empty, $operator);
    if (!$stmt->execute()) throw new RuntimeException('payout_ledger_failed');
}

/* Refund recoveries still open against a partner (created at a weekly close, recovered from later pay). They are
   taken off what the partner can withdraw or spend, so a refund cannot be out-run by an early payout. */
/* Earnings already available to withdraw whose sale has since been refunded, where the weekly close has not yet turned
   the refund into a clawback (audit 2026-10-18, gap 7). Without this, a refund (or a chargeback months later) left the
   earnings withdrawable until the next close. Computed exactly as the close will compute the clawback: each available
   award on the refunded sale, scaled by the refunded share of its volume. A refund that already has its clawback is
   left out: compensation_open_clawbacks() counts that one. */
function compensation_pending_refund_exposure(mysqli $db, string $participantId): float
{
    if ($participantId === '') return 0.0;
    $st = $db->prepare("SELECT a.gross_amount,a.reversed_amount,r.commissionable_bv rbv,s.commissionable_bv sbv
        FROM m_compensation_events r
        JOIN m_compensation_events s ON s.event_ref=r.related_event_ref AND s.event_type='product_sale'
        JOIN m_compensation_awards a ON a.source_event_ref=s.event_ref
        JOIN m_compensation_periods p ON p.period_ref=a.period_ref AND p.status IN ('posted','closed')
        WHERE r.event_type IN ('refund_full','refund_partial') AND a.participant_id=? AND a.status='available'
          AND NOT EXISTS (SELECT 1 FROM m_comp_clawbacks c WHERE c.source_event_ref=r.event_ref AND c.source_award_ref=a.award_ref)");
    if (!$st) return 0.0;
    $st->bind_param('s', $participantId);
    if (!$st->execute()) return 0.0;
    $total = 0.0;
    $res = $st->get_result();
    while ($row = $res->fetch_assoc()) {
        $fraction = min(1.0, abs((float)$row['rbv']) / max(0.0001, (float)$row['sbv']));
        $total += max(0.0, ((float)$row['gross_amount'] - (float)$row['reversed_amount']) * $fraction);
    }
    return round($total, 2);
}

function compensation_open_clawbacks(mysqli $db, string $participantId): float
{
    if ($participantId === '') return 0.0;
    $q = $db->query("SHOW TABLES LIKE 'm_comp_clawbacks'");
    if (!$q || $q->num_rows === 0) return 0.0;
    $st = $db->prepare("SELECT COALESCE(SUM(amount-recovered),0) FROM m_comp_clawbacks WHERE participant_id=? AND status='open'");
    if (!$st) return 0.0;
    $st->bind_param('s', $participantId);
    if (!$st->execute()) return 0.0;
    return max(0.0, round((float)($st->get_result()->fetch_row()[0] ?? 0), 2));
}
