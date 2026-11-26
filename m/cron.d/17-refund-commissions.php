<?php
declare(strict_types=1);

/* Affiliate commissions of fully refunded orders (audit 2026-10-18). A full refund reverses the order's affiliate
   commission right after the refund commits (payment_after_refund); if that step failed (a deadlock, the process
   stopping in between), a replayed refund event returns early as a duplicate and would never try again. This sweep
   finds every fully refunded order whose commission is still pending or earned and reverses it. commission_reverse()
   is idempotent, so running it every 15 minutes is safe. */
return static function (array &$log): void {
    require_once __DIR__.'/../inc/lib.php';
    @include_once __DIR__.'/../inc/commission.php';
    $db = db();
    if (!$db || !function_exists('commission_reverse')) {
        $log[] = 'Refund commissions: '.(!$db ? 'database unavailable' : 'commission module not loaded');
        return;
    }
    $q = @$db->query("SELECT c.order_ref FROM m_commissions c JOIN m_orders o ON o.ref=c.order_ref
        WHERE o.payment_status='refunded' AND c.status IN ('pending','earned') ORDER BY c.id LIMIT 200");
    if (!$q) { $log[] = 'Refund commissions: lookup failed'; return; }
    $reversed = 0; $failed = 0;
    while ($row = $q->fetch_row()) {
        $result = commission_reverse((string)$row[0]);
        if (is_array($result) && (string)($result['status'] ?? '') === 'reversed') $reversed++; else $failed++;
    }
    $log[] = 'Refund commissions reversed: '.$reversed.($failed > 0 ? ' (failed: '.$failed.', retried next run)' : '');
};
