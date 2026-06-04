<?php
/* Admin dashboard — REAL metrics only (COUNT/SUM over live tables). Zero when empty. */
require_once __DIR__.'/inc.php';
admin_guard();

/* ---- Orders ---- */
$ordCount   = (int)   a_scalar("SELECT COUNT(*) FROM m_orders");
$revenue    = (float) a_scalar("SELECT COALESCE(SUM(total),0) FROM m_orders");
$aov        = $ordCount > 0 ? $revenue / $ordCount : 0.0;
$subOrders  = (int)   a_scalar("SELECT COUNT(*) FROM m_orders WHERE is_subscription=1");
$byStatus   = a_rows("SELECT COALESCE(NULLIF(status,''),'reserved') AS status, COUNT(*) c, COALESCE(SUM(total),0) t FROM m_orders GROUP BY status ORDER BY c DESC");
$bySource   = a_rows("SELECT COALESCE(NULLIF(source,''),'web') AS source, COUNT(*) c, COALESCE(SUM(total),0) t FROM m_orders GROUP BY source ORDER BY c DESC");
$recent     = a_rows("SELECT ref,email,total,status,source,created_at FROM m_orders ORDER BY id DESC LIMIT 8");

/* ---- Subscriptions / Leads ---- */
$subsActive = (int) a_scalar("SELECT COUNT(*) FROM m_subscriptions WHERE status='active'");
$subsTotal  = (int) a_scalar("SELECT COUNT(*) FROM m_subscriptions");
$leads      = (int) a_scalar("SELECT COUNT(*) FROM m_leads");

/* ---- Email queue (by status) ---- */
$emailByStatus = a_rows("SELECT COALESCE(NULLIF(status,''),'queued') AS status, COUNT(*) c FROM m_email_queue GROUP BY status ORDER BY c DESC");
$emailTotal    = (int) a_scalar("SELECT COUNT(*) FROM m_email_queue");

/* ---- Moderation backlogs ---- */
$reviewsPending = (int) a_scalar("SELECT COUNT(*) FROM m_reviews WHERE status='pending'");
$reviewsTotal   = (int) a_scalar("SELECT COUNT(*) FROM m_reviews");
$claimsPending  = (int) a_scalar("SELECT COUNT(*) FROM m_claims WHERE status='pending'");
$claimsTotal    = (int) a_scalar("SELECT COUNT(*) FROM m_claims");

/* ---- Catalog ---- */
$prodCount = (int)   a_scalar("SELECT COUNT(*) FROM eshop_products WHERE price>0 AND product_name<>'' AND product_name<>'aa'");
$priceMin  = (float) a_scalar("SELECT MIN(price) FROM eshop_products WHERE price>0");
$priceMax  = (float) a_scalar("SELECT MAX(price) FROM eshop_products WHERE price>0");
$offersOn  = (int)   a_scalar("SELECT COUNT(*) FROM m_offers WHERE active=1");

admin_head('Dashboard', 'dashboard');
admin_pagehead('Dashboard', 'Live numbers across the Upward store. Every figure is a real query — nothing is hard-coded.');
?>

<section class="adm-stats">
  <div class="adm-stat"><span class="adm-stat-k">Orders</span><b><?= number_format($ordCount) ?></b><span class="adm-stat-s"><?= number_format($subOrders) ?> with subscription</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Revenue</span><b><?= money($revenue) ?></b><span class="adm-stat-s">reserved + paid</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Avg order value</span><b><?= money($aov) ?></b><span class="adm-stat-s">across all orders</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Active subscriptions</span><b><?= number_format($subsActive) ?></b><span class="adm-stat-s"><?= number_format($subsTotal) ?> total</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Leads captured</span><b><?= number_format($leads) ?></b><span class="adm-stat-s">email list</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Emails queued/sent</span><b><?= number_format($emailTotal) ?></b><span class="adm-stat-s">lifecycle engine</span></div>
  <div class="adm-stat <?= $reviewsPending>0?'flag':'' ?>"><span class="adm-stat-k">Reviews pending</span><b><?= number_format($reviewsPending) ?></b><span class="adm-stat-s"><?= number_format($reviewsTotal) ?> total · <a href="/m/admin/reviews.php">moderate</a></span></div>
  <div class="adm-stat <?= $claimsPending>0?'flag':'' ?>"><span class="adm-stat-k">Claims pending</span><b><?= number_format($claimsPending) ?></b><span class="adm-stat-s"><?= number_format($claimsTotal) ?> total · <a href="/m/admin/claims.php">review</a></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Products</span><b><?= number_format($prodCount) ?></b><span class="adm-stat-s"><?= $priceMax>0 ? money($priceMin).'–'.money($priceMax) : 'no priced items' ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Active offers</span><b><?= number_format($offersOn) ?></b><span class="adm-stat-s"><a href="/m/admin/offers.php">manage</a></span></div>
</section>

<div class="adm-cols">
  <div class="adm-panel">
    <h2 class="adm-panel-h">Orders by status</h2>
    <table class="adm-table">
      <thead><tr><th>Status</th><th class="r">Orders</th><th class="r">Revenue</th></tr></thead>
      <tbody>
      <?php if (!$byStatus): ?>
        <tr><td colspan="3" class="adm-empty">No orders yet.</td></tr>
      <?php else: foreach ($byStatus as $r): ?>
        <tr><td><?= a_pill($r['status']) ?></td><td class="r"><?= number_format((int)$r['c']) ?></td><td class="r"><?= money($r['t']) ?></td></tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <div class="adm-panel">
    <h2 class="adm-panel-h">Orders by source</h2>
    <table class="adm-table">
      <thead><tr><th>Source</th><th class="r">Orders</th><th class="r">Revenue</th></tr></thead>
      <tbody>
      <?php if (!$bySource): ?>
        <tr><td colspan="3" class="adm-empty">No orders yet.</td></tr>
      <?php else: foreach ($bySource as $r): ?>
        <tr><td><?= esc($r['source']) ?></td><td class="r"><?= number_format((int)$r['c']) ?></td><td class="r"><?= money($r['t']) ?></td></tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <div class="adm-panel">
    <h2 class="adm-panel-h">Email queue</h2>
    <table class="adm-table">
      <thead><tr><th>Status</th><th class="r">Count</th></tr></thead>
      <tbody>
      <?php if (!$emailByStatus): ?>
        <tr><td colspan="2" class="adm-empty">No emails queued yet.</td></tr>
      <?php else: foreach ($emailByStatus as $r): ?>
        <tr><td><?= a_pill($r['status']) ?></td><td class="r"><?= number_format((int)$r['c']) ?></td></tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="adm-panel">
  <div class="adm-panel-bar"><h2 class="adm-panel-h">Recent orders</h2><a class="adm-link" href="/m/admin/orders.php">All orders →</a></div>
  <table class="adm-table">
    <thead><tr><th>Ref</th><th>Email</th><th>Source</th><th>Status</th><th class="r">Total</th><th class="r">When</th></tr></thead>
    <tbody>
    <?php if (!$recent): ?>
      <tr><td colspan="6" class="adm-empty">No orders yet — they’ll appear here the moment a checkout completes.</td></tr>
    <?php else: foreach ($recent as $o): ?>
      <tr>
        <td><a class="adm-link" href="/m/admin/orders.php?id=<?= esc($o['ref']) ?>"><?= esc($o['ref']) ?></a></td>
        <td><?= esc($o['email']) ?></td>
        <td><?= esc($o['source']) ?></td>
        <td><?= a_pill($o['status']) ?></td>
        <td class="r"><?= money($o['total']) ?></td>
        <td class="r"><?= esc($o['created_at']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php admin_foot(); ?>
