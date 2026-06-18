<?php
/* Admin dashboard — the WHOLE business: the existing MLM engine + the new D2C store. Real COUNT/SUM only. */
require __DIR__.'/inc.php'; admin_guard();

$customers    = (int)a_scalar("SELECT COUNT(*) FROM guest_registration");
$affiliates   = (int)a_scalar("SELECT COUNT(*) FROM user_registration");
$referred     = (int)a_scalar("SELECT COUNT(*) FROM guest_registration WHERE ref_id<>'' AND ref_id IS NOT NULL");
$referrers    = (int)a_scalar("SELECT COUNT(DISTINCT ref_id) FROM guest_registration WHERE ref_id<>'' AND ref_id IS NOT NULL");
$autoships    = (int)a_scalar("SELECT COUNT(*) FROM cart_autoship WHERE status='1'");
$legacyOrders = (int)a_scalar("SELECT COUNT(*) FROM guest_eshop_purchase_detail");
$legacySales  = (float)a_scalar("SELECT IFNULL(SUM(price),0) FROM guest_eshop_purchase_detail");
$custWallet   = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM guest_e_wallet");
$commRecords  = (int)a_scalar("SELECT COUNT(*) FROM level_income_binary");

$newOrders  = (int)a_scalar("SELECT COUNT(*) FROM m_orders");
$newRevenue = (float)a_scalar("SELECT IFNULL(SUM(total),0) FROM m_orders");
$leads      = (int)a_scalar("SELECT COUNT(*) FROM m_leads");
$revPending = (int)a_scalar("SELECT COUNT(*) FROM m_reviews WHERE status='pending'");
$claimsPend = (int)a_scalar("SELECT COUNT(*) FROM m_claims WHERE status='pending'");
$commEarned = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='earned'");
$commPend   = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='pending'");
$emailQ     = a_rows("SELECT status, COUNT(*) c FROM m_email_queue GROUP BY status");

$topRef = a_rows("SELECT g.ref_id, COUNT(*) n,
  (SELECT CONCAT(first_name,' ',last_name) FROM guest_registration r WHERE r.user_id=g.ref_id COLLATE utf8mb3_general_ci LIMIT 1) cnm,
  (SELECT CONCAT(first_name,' ',last_name) FROM user_registration u WHERE u.user_id=g.ref_id COLLATE utf8mb3_general_ci LIMIT 1) dnm
  FROM guest_registration g WHERE g.ref_id<>'' AND g.ref_id IS NOT NULL GROUP BY g.ref_id ORDER BY n DESC LIMIT 8");
$recent = a_rows("SELECT ref,email,total,status FROM m_orders ORDER BY id DESC LIMIT 8");
$channels = a_rows("SELECT CASE WHEN utm_source IS NULL OR utm_source='' THEN 'direct' ELSE utm_source END src,
  COUNT(*) n, IFNULL(SUM(total),0) rev FROM m_orders GROUP BY src ORDER BY rev DESC LIMIT 8");

function dcard($label,$val,$sub=''){ echo '<div class="dstat"><div class="dlab">'.esc($label).'</div><div class="dval">'.$val.'</div>'.($sub!==''?'<div class="dsub">'.esc($sub).'</div>':'').'</div>'; }

admin_head('Dashboard','dashboard');
admin_pagehead('Dashboard','One business: your existing members + the new direct-to-consumer store.');
?>
<div class="dsec-label">Your network (existing MLM engine)</div>
<div class="dgrid">
  <?php dcard('Customers', number_format($customers), $referred.' referred · '.$referrers.' sponsors'); ?>
  <?php dcard('Affiliates / Distributors', number_format($affiliates)); ?>
  <?php dcard('Active autoship subs', number_format($autoships)); ?>
  <?php dcard('Legacy order lines', number_format($legacyOrders), money($legacySales).' lifetime'); ?>
  <?php dcard('Customer e-wallet', money($custWallet)); ?>
  <?php dcard('Commission records', number_format($commRecords)); ?>
</div>
<div class="dsec-label">New direct-to-consumer store</div>
<div class="dgrid">
  <?php dcard('New orders', number_format($newOrders)); ?>
  <?php dcard('New revenue', money($newRevenue)); ?>
  <?php dcard('Referral commission', money($commEarned), money($commPend).' pending'); ?>
  <?php dcard('Email leads', number_format($leads)); ?>
  <?php dcard('Reviews pending', number_format($revPending)); ?>
  <?php dcard('Claims pending', number_format($claimsPend)); ?>
  <?php $eq=[]; foreach($emailQ as $r) $eq[]=$r['status'].':'.$r['c']; dcard('Email queue', $eq?implode(' / ',$eq):'0'); ?>
</div>
<div class="dcols">
  <div class="dpanel">
    <h3>Top referrers — your affiliate leaders</h3>
    <table class="dtable"><tr><th>Sponsor</th><th>Name</th><th>Referred</th></tr>
    <?php if($topRef): foreach($topRef as $r): ?>
      <tr><td><a href="/m/admin/customers.php?id=<?= urlencode($r['ref_id']) ?>"><?= esc($r['ref_id']) ?></a></td><td><?= esc(trim($r['cnm']) ?: trim($r['dnm']) ?: '—') ?></td><td><b><?= (int)$r['n'] ?></b></td></tr>
    <?php endforeach; else: ?><tr><td colspan="3">No referral data.</td></tr><?php endif; ?>
    </table>
    <a class="btn btn-out" href="/m/admin/customers.php" style="margin-top:.9rem">All customers &rarr;</a>
  </div>
  <div class="dpanel">
    <h3>Recent new (D2C) orders</h3>
    <table class="dtable"><tr><th>Ref</th><th>Email</th><th>Total</th><th>Status</th></tr>
    <?php if($recent): foreach($recent as $o): ?>
      <tr><td><?= esc($o['ref']) ?></td><td><?= esc($o['email']) ?></td><td><?= money($o['total']) ?></td><td><?= a_pill($o['status']) ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="4">No new orders yet — D2C orders land here as the store sells.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Top marketing channels</h3>
    <table class="dtable"><tr><th>Source</th><th>Orders</th><th>Revenue</th></tr>
    <?php if($channels): foreach($channels as $c): ?>
      <tr><td><?= esc($c['src']) ?></td><td><?= (int)$c['n'] ?></td><td><?= money($c['rev']) ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="3">No channel data yet — orders from UTM-tagged links appear here.</td></tr><?php endif; ?>
    </table>
    <p style="margin-top:.7rem;font-size:.8rem;color:#8a8275">Tag ad links with <code>?utm_source=facebook&amp;utm_campaign=spring</code> to see what drives revenue.</p>
  </div>
</div>
<?php admin_foot(); ?>
