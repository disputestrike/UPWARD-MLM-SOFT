<?php
declare(strict_types=1);
/*
 * Reserved orders (placed when no online payment method was available): remind once after 2 days, cancel after 7 days
 * and email the customer, so a reservation never sits open for good.
 *
 * Two kinds of order are never touched here (go-live audit 2026-11-12, #18):
 *  - a bank-transfer reservation. It has its own hold and expiry (15-bank-transfer-expiry.php). It is recognised by its
 *    row in m_bank_transfer_orders or its source, because payment_provider stays empty until the payment is applied;
 *  - an order with a proof of payment waiting for staff. The customer says they paid, so it waits for a person.
 */
return static function (array &$log): void {
    $db = db();
    if (!$db) return;
    @include_once __DIR__.'/../inc/order_mail.php';
    $reminded = 0; $cancelled = 0; $emailed = 0;
    $open = "o.status='reserved' AND o.payment_status IN ('unpaid','pending','reserved')
        AND COALESCE(o.payment_provider,'') <> 'bank_transfer' AND COALESCE(o.source,'') <> 'bank_transfer'
        AND NOT EXISTS (SELECT 1 FROM m_bank_transfer_orders b WHERE b.order_ref=o.ref)
        AND NOT EXISTS (SELECT 1 FROM m_manual_payment_submissions s WHERE s.order_ref=o.ref AND s.status IN ('submitted','verified'))";
    $q = $db->query("SELECT o.id,o.ref,o.email,o.created_at FROM m_orders o WHERE {$open}
        AND o.created_at < NOW() - INTERVAL 2 DAY AND o.created_at >= NOW() - INTERVAL 7 DAY LIMIT 100");
    if ($q) while ($o = $q->fetch_assoc()) {
        if (function_exists('order_payment_link_email') && order_payment_link_email($db, (string)$o['ref'])) $reminded++;
    }
    $old = $db->query("SELECT o.id,o.ref FROM m_orders o WHERE {$open} AND o.created_at < NOW() - INTERVAL 7 DAY LIMIT 100");
    if ($old) while ($o = $old->fetch_assoc()) {
        /* the same conditions again on the row itself, so a proof that arrived a moment ago still stops the cancel */
        $st = $db->prepare("UPDATE m_orders o SET o.status='cancelled',o.row_version=o.row_version+1 WHERE o.id=? AND {$open}");
        if (!$st) continue;
        $id = (int)$o['id']; $st->bind_param('i', $id);
        if (!$st->execute() || $st->affected_rows !== 1) continue;
        $cancelled++;
        $ref = (string)$o['ref'];
        $ev = $db->prepare("INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,actor_type,actor_id) VALUES (?,'reserved','cancelled','reserved_unpaid_7_days','system','cron:reserved-orders')");
        if ($ev) { $ev->bind_param('s', $ref); $ev->execute(); }
        if (function_exists('order_cancelled_email') && order_cancelled_email($db, $ref, 'unpaid')) $emailed++;
    }
    $log[] = "Reserved orders: {$reminded} reminded, {$cancelled} cancelled after 7 days, {$emailed} told by email";
};
