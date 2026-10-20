<?php
declare(strict_types=1);

/*
 * Transactional bridge from verified commerce to the compensation engine.
 * It records sale/refund and volume facts only. Weekly award calculation is a
 * separate deterministic close, so payment capture never waits on a tree run.
 */

function compensation_ref(string $prefix, string ...$parts): string
{
    return $prefix.'-'.strtoupper(substr(hash('sha256', implode("\0", $parts)), 0, 48));
}

function compensation_participant_id(array $order): string
{
    $userId = trim((string)($order['user_id'] ?? ''));
    if ($userId !== '') return $userId;
    $email = strtolower(trim((string)($order['email'] ?? '')));
    return $email !== '' ? 'EMAIL-'.strtoupper(substr(hash('sha256', $email), 0, 32)) : '';
}

function compensation_resolve_sponsor(mysqli $db, array $order, string $participantId): string
{
    $candidate = trim((string)($order['compensation_sponsor_id'] ?? ''));
    if ($candidate !== '' && strcasecmp($candidate, $participantId) !== 0) return $candidate;
    if ($participantId === '') return '';
    $stmt = $db->prepare('SELECT sponsor_id FROM m_sponsor_relationships WHERE member_id=? LIMIT 1');
    if (!$stmt) return '';
    $stmt->bind_param('s', $participantId);
    if (!$stmt->execute()) return '';
    $row = $stmt->get_result()->fetch_assoc();
    $sponsor = trim((string)($row['sponsor_id'] ?? ''));
    return strcasecmp($sponsor, $participantId) === 0 ? '' : $sponsor;
}

function compensation_insert_event_tx(
    mysqli $db,
    string $eventRef,
    string $orderRef,
    string $purchaserId,
    string $sponsorId,
    string $eventType,
    float $sales,
    float $bv,
    string $currency,
    string $relatedEventRef,
    string $sourceDigest,
    string $occurredAt
): bool {
    $stmt = $db->prepare(<<<'SQL'
INSERT IGNORE INTO m_compensation_events
  (event_ref,order_ref,purchaser_id,sponsor_id,event_type,commissionable_sales,commissionable_bv,currency,
   status,related_event_ref,source,source_digest,occurred_at)
VALUES (?,?,?,?,?,?,?,?,'captured',?,'modern_order',?,?)
SQL);
    if (!$stmt) throw new RuntimeException('compensation_event_prepare_failed');
    $stmt->bind_param(
        'sssssddssss',
        $eventRef, $orderRef, $purchaserId, $sponsorId, $eventType, $sales, $bv, $currency,
        $relatedEventRef, $sourceDigest, $occurredAt
    );
    if (!$stmt->execute()) throw new RuntimeException('compensation_event_insert_failed');
    if ($stmt->affected_rows === 1) return true;

    $existing = $db->prepare('SELECT source_digest FROM m_compensation_events WHERE event_ref=? LIMIT 1');
    $existing->bind_param('s', $eventRef);
    if (!$existing->execute()) throw new RuntimeException('compensation_event_replay_lookup_failed');
    $row = $existing->get_result()->fetch_assoc();
    if (!$row || !hash_equals((string)$row['source_digest'], $sourceDigest)) {
        throw new RuntimeException('compensation_event_idempotency_conflict');
    }
    return false;
}

function compensation_insert_volume_tx(
    mysqli $db,
    string $eventRef,
    string $participantId,
    string $sourceParticipantId,
    string $volumeType,
    string $leg,
    int $depth,
    float $bv,
    string $relatedVolumeRef,
    string $occurredAt
): void {
    if ($participantId === '' || abs($bv) < 0.00005) return;
    $volumeRef = compensation_ref('VOL', $eventRef, $participantId, $volumeType, $leg, (string)$depth);
    $status = $bv < 0 ? 'reversed' : 'captured';
    $stmt = $db->prepare(<<<'SQL'
INSERT IGNORE INTO m_volume_events
  (volume_ref,source_event_ref,participant_id,source_participant_id,volume_type,leg,depth,bv,status,
   related_volume_ref,occurred_at)
VALUES (?,?,?,?,?,?,?,?,?,?,?)
SQL);
    if (!$stmt) throw new RuntimeException('volume_event_prepare_failed');
    $stmt->bind_param(
        'ssssssidsss',
        $volumeRef, $eventRef, $participantId, $sourceParticipantId, $volumeType, $leg, $depth, $bv,
        $status, $relatedVolumeRef, $occurredAt
    );
    if (!$stmt->execute()) throw new RuntimeException('volume_event_insert_failed');
}

function compensation_capture_order_tx(mysqli $db, string $orderRef): void
{
    $stmt = $db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');
    if (!$stmt) throw new RuntimeException('compensation_order_prepare_failed');
    $stmt->bind_param('s', $orderRef);
    if (!$stmt->execute()) throw new RuntimeException('compensation_order_lookup_failed');
    $order = $stmt->get_result()->fetch_assoc();
    if (!$order || (string)$order['payment_status'] !== 'captured') {
        throw new RuntimeException('compensation_order_not_captured');
    }
    $participant = compensation_participant_id($order);
    $sponsor = compensation_resolve_sponsor($db, $order, $participant);
    $sales = round(max(0, (float)$order['commissionable_subtotal']), 2);
    $bv = round(max(0, (float)$order['commissionable_bv']), 4);
    /* a sale in a country without the Brand Partner program (retail only: the US and everywhere but Nigeria at launch)
       earns no PV and no commission for anyone, wherever the partner whose link it came through lives */
    $orderCountry = strtoupper(trim((string)($order['country_code'] ?? '')));
    if ($orderCountry !== '' && function_exists('country_get') && country_get($orderCountry) !== null && !country_mlm($orderCountry)) { $sales = 0.0; $bv = 0.0; }
    $currency = strtoupper((string)$order['currency']);
    $occurredAt = (string)($order['paid_at'] ?: date('Y-m-d H:i:s'));
    $eventRef = compensation_ref('SALE', $orderRef);
    $digest = hash('sha256', implode('|', [$orderRef, $participant, $sponsor, number_format($sales, 2, '.', ''), number_format($bv, 4, '.', ''), $currency]));
    $inserted = compensation_insert_event_tx(
        $db, $eventRef, $orderRef, $participant, $sponsor, 'product_sale', $sales, $bv,
        $currency, '', $digest, $occurredAt
    );
    if (!$inserted || $bv <= 0) return;

    compensation_insert_volume_tx($db, $eventRef, $participant, $participant, 'personal', '', 0, $bv, '', $occurredAt);
    if ($participant === '') return;
    $closure = $db->prepare('SELECT ancestor_id,leg,depth FROM m_binary_closure WHERE member_id=? ORDER BY depth,ancestor_id');
    if (!$closure) throw new RuntimeException('binary_volume_prepare_failed');
    $closure->bind_param('s', $participant);
    if (!$closure->execute()) throw new RuntimeException('binary_volume_lookup_failed');
    $rows = $closure->get_result();
    while ($row = $rows->fetch_assoc()) {
        compensation_insert_volume_tx(
            $db,
            $eventRef,
            trim((string)$row['ancestor_id']),
            $participant,
            'binary',
            trim((string)$row['leg']),
            max(0, (int)$row['depth']),
            $bv,
            '',
            $occurredAt
        );
    }
}

function compensation_reverse_order_tx(
    mysqli $db,
    array $order,
    float $refundAmount,
    string $adjustmentId,
    bool $isFull
): void {
    $orderRef = trim((string)($order['ref'] ?? ''));
    if ($orderRef === '' || $adjustmentId === '') throw new RuntimeException('compensation_refund_identity_missing');
    $saleRef = compensation_ref('SALE', $orderRef);
    $saleStmt = $db->prepare("SELECT * FROM m_compensation_events WHERE event_ref=? AND event_type='product_sale' LIMIT 1 FOR UPDATE");
    $saleStmt->bind_param('s', $saleRef);
    if (!$saleStmt->execute()) throw new RuntimeException('compensation_sale_lookup_failed');
    $sale = $saleStmt->get_result()->fetch_assoc();
    if (!$sale) return;

    $netStmt = $db->prepare('SELECT COALESCE(SUM(commissionable_sales),0) sales,COALESCE(SUM(commissionable_bv),0) bv FROM m_compensation_events WHERE order_ref=?');
    $netStmt->bind_param('s', $orderRef);
    if (!$netStmt->execute()) throw new RuntimeException('compensation_refund_net_failed');
    $net = $netStmt->get_result()->fetch_assoc();
    $remainingSales = max(0, (float)($net['sales'] ?? 0));
    $remainingBv = max(0, (float)($net['bv'] ?? 0));
    if ($remainingSales <= 0 && $remainingBv <= 0) return;

    /* Shipping and tax carry no volume: the refund is measured against the product money that was commissioned. */
    $base = (float)($order['commissionable_subtotal'] ?? 0);
    if ($base <= 0) $base = (float)($order['amount_captured'] ?? 0);
    $captured = max(0.01, $base);
    $ratio = min(1.0, max(0.0, $refundAmount / $captured));
    $salesReversal = $isFull ? $remainingSales : min($remainingSales, round((float)$sale['commissionable_sales'] * $ratio, 2));
    $bvReversal = $isFull ? $remainingBv : min($remainingBv, round((float)$sale['commissionable_bv'] * $ratio, 4));
    $eventRef = compensation_ref('REFUND', $orderRef, $adjustmentId);
    $sales = -$salesReversal;
    $bv = -$bvReversal;
    $occurredAt = date('Y-m-d H:i:s');
    $digest = hash('sha256', implode('|', [$eventRef, number_format($sales, 2, '.', ''), number_format($bv, 4, '.', ''), $isFull ? 'full' : 'partial']));
    $inserted = compensation_insert_event_tx(
        $db,
        $eventRef,
        $orderRef,
        (string)$sale['purchaser_id'],
        (string)$sale['sponsor_id'],
        $isFull ? 'refund_full' : 'refund_partial',
        $sales,
        $bv,
        (string)$sale['currency'],
        $saleRef,
        $digest,
        $occurredAt
    );
    if (!$inserted || $bvReversal <= 0) return;

    $volume = $db->prepare(<<<'SQL'
SELECT participant_id,source_participant_id,volume_type,leg,depth,
       COALESCE(SUM(bv),0) remaining_bv,
       MAX(CASE WHEN source_event_ref=? THEN volume_ref ELSE '' END) original_ref
FROM m_volume_events
WHERE source_participant_id=?
  AND source_event_ref IN (SELECT event_ref FROM m_compensation_events WHERE order_ref=?)
GROUP BY participant_id,source_participant_id,volume_type,leg,depth
HAVING remaining_bv > 0
SQL);
    $purchaser = (string)$sale['purchaser_id'];
    $volume->bind_param('sss', $saleRef, $purchaser, $orderRef);
    if (!$volume->execute()) throw new RuntimeException('compensation_refund_volume_lookup_failed');
    $rows = $volume->get_result();
    while ($row = $rows->fetch_assoc()) {
        $remaining = max(0, (float)$row['remaining_bv']);
        /* Every propagated row represents the same sale BV at a different
         * participant/leg. Reverse the sale's proportional BV on each row;
         * multiplying the already-reduced remainder would under-reverse a
         * sequence of partial refunds. */
        $reverse = $isFull ? $remaining : min($remaining, $bvReversal);
        compensation_insert_volume_tx(
            $db,
            $eventRef,
            (string)$row['participant_id'],
            (string)$row['source_participant_id'],
            (string)$row['volume_type'],
            (string)$row['leg'],
            (int)$row['depth'],
            -$reverse,
            (string)$row['original_ref'],
            $occurredAt
        );
    }
}
