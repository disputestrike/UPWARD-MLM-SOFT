<?php
/* Admin finance — the money picture in one place: real revenue vs reserved, AOV,
   30-day trend, channel revenue, commission liability, payouts, subscription run-rate.
   Read-only aggregates over m_orders / m_commissions / m_payout_requests / m_subscriptions. */
require_once __DIR__.'/inc.php';
admin_guard();

$revPaid    = (float)a_scalar("SELECT COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) FROM m_orders WHERE amount_captured>0");
$nPaid      = (int)  a_scalar("SELECT COUNT(*) FROM m_orders WHERE amount_captured>0");
$revReserved= (float)a_scalar("SELECT IFNULL(SUM(total/NULLIF(sales_rate,0)),0) FROM m_orders WHERE status IN ('reserved','awaiting_payment')");
$nReserved  = (int)  a_scalar("SELECT COUNT(*) FROM m_orders WHERE status IN ('reserved','awaiting_payment')");
$revRefund  = (float)a_scalar("SELECT COALESCE(SUM(amount_refunded/NULLIF(sales_rate,0)),0) FROM m_orders");
$aov        = $nPaid > 0 ? $revPaid / $nPaid : 0;
$rev30      = (float)a_scalar("SELECT COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) FROM m_orders WHERE amount_captured>0 AND COALESCE(paid_at,created_at) >= (NOW() - INTERVAL 30 DAY)");

$commPend   = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='pending'");
$commEarn   = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='earned'");
$commRev    = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='reversed'");

$payoutReq  = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_payout_requests WHERE status IN ('requested','approved')");
$nPayoutReq = (int)  a_scalar("SELECT COUNT(*) FROM m_payout_requests WHERE status IN ('requested','approved')");

$taxCollected = (float)a_scalar("SELECT COALESCE(SUM(tax/NULLIF(sales_rate,0)),0) FROM m_orders WHERE amount_captured>0");
$errors7d = (int)a_scalar("SELECT COUNT(*) FROM m_errors WHERE created_at >= (NOW() - INTERVAL 7 DAY)");
$subActive  = (int)  a_scalar("SELECT COUNT(*) FROM m_subscriptions WHERE status='active'");
$subRunRate = (float)a_scalar("SELECT COALESCE(SUM(price*qty),0) FROM m_subscriptions WHERE status='active'");

$byDay = a_rows("SELECT DATE(COALESCE(paid_at,created_at)) d, COUNT(*) n, COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) rev FROM m_orders
  WHERE amount_captured>0 AND COALESCE(paid_at,created_at) >= (NOW() - INTERVAL 30 DAY) GROUP BY DATE(COALESCE(paid_at,created_at)) ORDER BY d DESC LIMIT 30");
$byChan = a_rows("SELECT CASE WHEN utm_source IS NULL OR utm_source='' THEN 'direct' ELSE utm_source END src,
  COUNT(*) n, COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) rev FROM m_orders WHERE amount_captured>0 GROUP BY src ORDER BY rev DESC LIMIT 10");
$topProducts = a_rows("SELECT oi.name, SUM(oi.qty) qty, IFNULL(SUM(oi.qty*oi.price/NULLIF(o.sales_rate,0)),0) rev
  FROM m_order_items oi JOIN m_orders o ON o.id=oi.order_id AND o.amount_captured>0
  GROUP BY oi.name ORDER BY rev DESC LIMIT 10");
$dbFin = db();
$lowStock = $dbFin ? array_slice(stock_low_items($dbFin), 0, 8) : [];
$salesCountry = $dbFin ? report_rows($dbFin, 'sales-country', ['from'=>date('Y-m-d', strtotime('-29 days')), 'to'=>date('Y-m-d')]) : [];

function fcard($label,$val,$sub=''){ echo '<div class="dstat"><div class="dlab">'.esc($label).'</div><div class="dval">'.$val.'</div>'.($sub!==''?'<div class="dsub">'.esc($sub).'</div>':'').'</div>'; }

admin_head('Finance','finance');
admin_pagehead('Finance','Provider-captured amounts, recorded refunds, liabilities, and the channels that drive them.');
?>
<div class="dstats">
  <?php /* Amounts are US-dollar values: each order's own currency at its frozen sales rate. Per-country figures are in Reports. */ ?>
  <?php fcard('Gross captured', money($revPaid), $nPaid.' captured orders'); ?>
  <?php fcard('Last 30 days', money($rev30)); ?>
  <?php fcard('Avg order value', money($aov)); ?>
  <?php fcard('Reserved (unpaid)', money($revReserved), $nReserved.' orders — not collected'); ?>
  <?php fcard('Provider refunds', money($revRefund)); ?>
</div>
<div class="dstats" style="margin-top:14px">
  <?php fcard('Partner commission liability', money($commEarn), 'immutable ledger · atomic balance projection'); ?>
  <?php fcard('Commission pending', money($commPend), 'earns when orders are paid'); ?>
  <?php fcard('Commission reversed', money($commRev)); ?>
  <?php fcard('Payout requests open', money($payoutReq), $nPayoutReq.' requests to fulfil'); ?>
  <?php fcard('Tax / VAT collected', money($taxCollected), (getenv('TAX_RATE') ? strtoupper((string)getenv('TAX_STATE')).' @ '.getenv('TAX_RATE').'%' : 'tax engine dormant — set TAX_STATE/TAX_RATE')); ?>
  <?php fcard('Fatal errors (7d)', $errors7d === 0 ? '0 ✓' : (string)$errors7d, $errors7d === 0 ? 'no fatals recorded' : 'investigate m_errors'); ?>
  <?php fcard('Subscription run-rate', money($subRunRate).'/mo', $subActive.' active subscriptions'); ?>
</div>

<div class="dcols" style="margin-top:1.4rem">
  <div class="dpanel">
    <h3>Captured revenue by channel</h3>
    <table class="dtable"><tr><th>Source</th><th class="r">Orders</th><th class="r">Revenue</th></tr>
    <?php if($byChan): foreach($byChan as $c): ?>
      <tr><td><?= esc($c['src']) ?></td><td class="r"><?= (int)$c['n'] ?></td><td class="r"><?= money($c['rev']) ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="3">No paid orders yet.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Top products by revenue</h3>
    <table class="dtable"><tr><th>Product</th><th class="r">Units</th><th class="r">Revenue</th></tr>
    <?php if($topProducts): foreach($topProducts as $p): ?>
      <tr><td><?= esc($p['name']) ?></td><td class="r"><?= (int)$p['qty'] ?></td><td class="r"><?= money($p['rev']) ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="3">No paid orders yet.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
<div class="dpanel" style="margin-top:1.4rem">
  <h3>Captured revenue by day (last 30)</h3>
  <table class="dtable"><tr><th>Date</th><th class="r">Orders</th><th class="r">Revenue</th></tr>
  <?php if($byDay): foreach($byDay as $d): ?>
    <tr><td><?= esc($d['d']) ?></td><td class="r"><?= (int)$d['n'] ?></td><td class="r"><?= money($d['rev']) ?></td></tr>
  <?php endforeach; else: ?><tr><td colspan="3">No paid orders in the last 30 days.</td></tr><?php endif; ?>
  </table>
</div>
<div class="dcols">
  <div class="dpanel">
    <h3>Sales by country (last 30)</h3>
    <table class="dtable"><tr><th>Country</th><th class="r">Orders</th><th>Currency</th><th class="r">Sales</th><th class="r">VAT</th></tr>
    <?php if($salesCountry): foreach(array_slice($salesCountry,0,8) as $row): ?>
      <tr><td><?= esc($row['country_code']) ?></td><td class="r"><?= (int)$row['orders'] ?></td><td><?= esc($row['currency']) ?></td><td class="r"><?= money_in((float)$row['gross_total'], $row['currency']) ?></td><td class="r"><?= money_in((float)$row['tax_total'], $row['currency']) ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="5">No country sales in the last 30 days.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Low-stock alert</h3>
    <table class="dtable"><tr><th>Product</th><th>SKU</th><th class="r">Qty</th></tr>
    <?php if($lowStock): foreach($lowStock as $item): ?>
      <tr><td><?= esc($item['product_name']) ?></td><td><?= esc($item['sku'] ?? '') ?></td><td class="r"><?= (int)$item['qty'] ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="3">No products are under the stock threshold.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
<?php admin_foot(); ?>
