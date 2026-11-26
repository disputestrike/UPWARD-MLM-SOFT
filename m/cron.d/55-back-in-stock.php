<?php
/* BACK IN STOCK: emails each shopper who asked to hear when a sold-out product returned, once it can be bought again.
   One email per request (notified_at marks it sent); requests older than 180 days are dropped unsent. Idempotent. */
require_once __DIR__.'/../inc/lib.php';
require_once __DIR__.'/../inc/mailer.php';
@include_once __DIR__.'/../inc/packs.php';
@include_once __DIR__.'/../inc/pricing.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Back in stock: database unavailable'; return; }
    $res = @$db->query('SELECT id, product_id, email FROM m_stock_alerts WHERE notified_at IS NULL ORDER BY id LIMIT 500');
    if (!$res) { $log[] = 'Back in stock: not set up yet (migration pending)'; return; }
    $sent = 0; $waiting = 0; $products = [];
    $mark = $db->prepare('UPDATE m_stock_alerts SET notified_at=NOW() WHERE id=?');
    while ($row = $res->fetch_assoc()) {
        $pid = (int)$row['product_id'];
        if (!array_key_exists($pid, $products)) {
            $p = product($pid);
            $ok = $p && ($p['status'] ?? '1') !== '0' && (float)$p['price'] > 0;
            if ($ok && function_exists('product_is_pack') && product_is_pack($p) && function_exists('pack_available')) $ok = pack_available($p);
            elseif ($ok) $ok = (int)($p['qty'] ?? 0) > 0;
            $products[$pid] = $ok ? $p : null;
        }
        $p = $products[$pid];
        if (!$p) { $waiting++; continue; }
        /* the dedupe key carries the request id, so asking again after a later sell-out sends again */
        if (!queue_back_in_stock($row['email'], (string)$p['product_name'], $pid, (int)$row['id'])) { $waiting++; continue; }
        $id = (int)$row['id'];
        $mark->bind_param('i', $id);
        $mark->execute();
        $sent++;
    }
    $db->query('DELETE FROM m_stock_alerts WHERE created_at < NOW() - INTERVAL 180 DAY');
    $log[] = 'Back in stock: '.$sent.' notice(s) queued, '.$waiting.' still waiting';
};
