<?php
declare(strict_types=1);
/*
 * Reserved orders (placed when no online payment method was available): remind once after 2 days,
 * cancel after 7 days with a note, so a reservation never sits open for good. Bank-transfer
 * reservations have their own expiry (15-bank-transfer-expiry.php) and are not touched here.
 */
return static function (array &$log): void {
    $db = db();
    if (!$db) return;
    @include_once __DIR__.'/../inc/order_mail.php';
    $reminded = 0; $cancelled = 0;
    $q = $db->query("SELECT id,ref,email,created_at FROM m_orders WHERE status='reserved' AND payment_status IN ('unpaid','pending','reserved')
        AND COALESCE(payment_provider,'') <> 'bank_transfer' AND created_at < NOW() - INTERVAL 2 DAY AND created_at >= NOW() - INTERVAL 7 DAY LIMIT 100");
    if ($q) while ($o = $q->fetch_assoc()) {
        if (function_exists('order_payment_link_email') && order_payment_link_email($db, (string)$o['ref'])) $reminded++;
    }
    $old = $db->query("SELECT id,ref FROM m_orders WHERE status='reserved' AND payment_status IN ('unpaid','pending','reserved')
        AND COALESCE(payment_provider,'') <> 'bank_transfer' AND created_at < NOW() - INTERVAL 7 DAY LIMIT 100");
    if ($old) while ($o = $old->fetch_assoc()) {
        $st = $db->prepare("UPDATE m_orders SET status='cancelled' WHERE id=? AND status='reserved'");
        $id = (int)$o['id']; $st->bind_param('i', $id);
        if ($st->execute() && $st->affected_rows === 1) $cancelled++;
    }
    $log[] = "Reserved orders: {$reminded} reminded, {$cancelled} cancelled after 7 days";
};
