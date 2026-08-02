<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
admin_guard();
admin_head('Network & migration','operations');
$lastRun = a_rows("SELECT run_ref,status,source_counts,target_counts,source_digest,target_digest,exception_count,started_at,completed_at
  FROM m_legacy_import_runs ORDER BY id DESC LIMIT 1");
$lastRun = $lastRun[0]??null;
$counts = [
  'Distributors'=>(int)a_scalar("SELECT COUNT(*) FROM m_people WHERE account_kind='distributor'"),
  'Retail customers'=>(int)a_scalar("SELECT COUNT(*) FROM m_people WHERE account_kind='retail_customer'"),
  'Preferred customers'=>(int)a_scalar("SELECT COUNT(*) FROM m_people WHERE account_kind='preferred_customer'"),
  'Sponsor paths'=>(int)a_scalar("SELECT COUNT(*) FROM m_sponsor_closure"),
  'Binary paths'=>(int)a_scalar("SELECT COUNT(*) FROM m_binary_closure"),
  'Historical orders'=>(int)a_scalar("SELECT COUNT(*) FROM m_legacy_orders"),
  'Historical items'=>(int)a_scalar("SELECT COUNT(*) FROM m_legacy_order_items"),
  'Historical shipments'=>(int)a_scalar("SELECT COUNT(*) FROM m_legacy_shipments"),
  'Financial entries'=>(int)a_scalar("SELECT COUNT(*) FROM m_legacy_financial_entries"),
  'Legacy balances'=>(int)a_scalar("SELECT COUNT(*) FROM m_legacy_balances"),
];
$periods=a_rows("SELECT period_ref,starts_at,ends_at,status,award_count,gross_awards,calculated_by,approved_by,posted_by FROM m_compensation_periods ORDER BY starts_at DESC LIMIT 20");
$recentOrders=a_rows("SELECT legacy_invoice_no,purchaser_id,channel,total_amount,total_bv,fulfillment_status,tracking_number,purchased_at FROM m_legacy_orders ORDER BY purchased_at DESC,id DESC LIMIT 30");
admin_pagehead('Network & migration','Protected source reconciliation, preserved structure, historical operations, and weekly-close evidence.');
?>
<div class="dgrid"><?php foreach($counts as $label=>$value): ?><div class="dstat"><div class="dlab"><?= esc($label) ?></div><div class="dval"><?= number_format($value) ?></div></div><?php endforeach; ?></div>
<div class="dcols">
  <section class="dpanel"><h3>Latest preservation run</h3><?php if(!$lastRun): ?><p class="adm-empty">No production preservation run has been applied. Do not enable compensation or retire legacy reads.</p><?php else: ?>
    <table class="dtable"><tr><td>Run</td><td><?= esc($lastRun['run_ref']) ?></td></tr><tr><td>Status</td><td><?= a_pill($lastRun['status']) ?></td></tr><tr><td>Exceptions</td><td><?= (int)$lastRun['exception_count'] ?></td></tr><tr><td>Source digest</td><td><code><?= esc(substr($lastRun['source_digest'],0,18)) ?>&hellip;</code></td></tr><tr><td>Target digest</td><td><code><?= esc(substr($lastRun['target_digest'],0,18)) ?>&hellip;</code></td></tr><tr><td>Completed</td><td><?= esc($lastRun['completed_at']?:'Running') ?></td></tr></table>
    <?php if($lastRun['source_digest']!==$lastRun['target_digest']||$lastRun['status']!=='reconciled'): ?><p style="color:#9b332b;font-weight:700;margin-top:12px">Cutover blocked: source and target are not reconciled.</p><?php else: ?><p style="color:var(--forest);font-weight:700;margin-top:12px">Source and shadow digests reconcile.</p><?php endif; ?>
  <?php endif; ?></section>
  <section class="dpanel"><h3>Operating controls</h3><p>No legacy table is updated or deleted by this system. New payment capture creates immutable sales/volume facts. Weekly awards require a calculator and a different approving operator. Refunds reverse the same order source before earnings mature.</p><p style="margin-top:12px"><a class="btn btn-teal" href="/m/admin/order-entry.php">Enter a reserved order</a> <a class="btn btn-out" href="/m/admin/orders.php">Modern orders</a></p></section>
</div>
<div class="dpanel" style="margin-top:18px"><h3>Weekly compensation periods</h3><table class="dtable"><thead><tr><th>Period</th><th>Window</th><th>Status</th><th class="r">Awards</th><th class="r">Gross</th><th>Control evidence</th></tr></thead><tbody><?php if(!$periods): ?><tr><td colspan="6" class="adm-empty">No period calculated yet.</td></tr><?php else:foreach($periods as $period): ?><tr><td><code><?= esc(substr($period['period_ref'],0,20)) ?>&hellip;</code></td><td><?= esc($period['starts_at']) ?><br><?= esc($period['ends_at']) ?></td><td><?= a_pill($period['status']) ?></td><td class="r"><?= number_format((int)$period['award_count']) ?></td><td class="r"><?= money($period['gross_awards']) ?></td><td>Calc: <?= esc($period['calculated_by']?:'—') ?><br>Approve: <?= esc($period['approved_by']?:'—') ?><br>Post: <?= esc($period['posted_by']?:'—') ?></td></tr><?php endforeach;endif; ?></tbody></table></div>
<div class="dpanel" style="margin-top:18px"><h3>Recent preserved orders</h3><table class="dtable"><thead><tr><th>Invoice</th><th>Customer / channel</th><th>Status / tracking</th><th class="r">BV</th><th class="r">Total</th><th class="r">Date</th></tr></thead><tbody><?php if(!$recentOrders): ?><tr><td colspan="6" class="adm-empty">Historical order read model is empty until preservation import completes.</td></tr><?php else:foreach($recentOrders as $order): ?><tr><td><?= esc($order['legacy_invoice_no']) ?></td><td><?= esc($order['purchaser_id']) ?><br><span class="adm-muted"><?= esc($order['channel']) ?></span></td><td><?= a_pill($order['fulfillment_status']) ?><br><span class="adm-muted"><?= esc($order['tracking_number']?:'No tracking recorded') ?></span></td><td class="r"><?= number_format((float)$order['total_bv'],2) ?></td><td class="r"><?= money($order['total_amount']) ?></td><td class="r"><?= esc($order['purchased_at']?:'&mdash;') ?></td></tr><?php endforeach;endif; ?></tbody></table></div>
<?php admin_foot(); ?>
