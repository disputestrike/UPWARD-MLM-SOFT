<?php
/* Admin finance — the money picture in one place: real revenue vs reserved, AOV,
   30-day trend, channel revenue, commission liability, payouts, subscription run-rate.
   Read-only aggregates over m_orders / m_commissions / m_payout_requests / m_subscriptions. */
require_once __DIR__.'/inc.php';
admin_guard();
/* a country-limited operator sees their countries' figures only (admin_country_scope() in inc.php) */
$sc = admin_country_scope_sql('country_code');
$scO = admin_country_scope_sql('o.country_code');

$revPaid    = (float)a_scalar("SELECT COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) FROM m_orders WHERE amount_captured>0 AND {$sc}");
$nPaid      = (int)  a_scalar("SELECT COUNT(*) FROM m_orders WHERE amount_captured>0 AND {$sc}");
$revReserved= (float)a_scalar("SELECT IFNULL(SUM(total/NULLIF(sales_rate,0)),0) FROM m_orders WHERE status IN ('reserved','awaiting_payment') AND {$sc}");
$nReserved  = (int)  a_scalar("SELECT COUNT(*) FROM m_orders WHERE status IN ('reserved','awaiting_payment') AND {$sc}");
$revRefund  = (float)a_scalar("SELECT COALESCE(SUM(amount_refunded/NULLIF(sales_rate,0)),0) FROM m_orders WHERE {$sc}");
$aov        = $nPaid > 0 ? $revPaid / $nPaid : 0;
$rev30      = (float)a_scalar("SELECT COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) FROM m_orders WHERE amount_captured>0 AND COALESCE(paid_at,created_at) >= (NOW() - INTERVAL 30 DAY) AND {$sc}");

$commPend   = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='pending' AND ".admin_order_scope_sql('order_ref'));
$commEarn   = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='earned' AND ".admin_order_scope_sql('order_ref'));
$commRev    = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='reversed' AND ".admin_order_scope_sql('order_ref'));

/* referral payout requests carry no country, so a country-limited operator does not see them */
$payoutReq  = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_payout_requests WHERE status IN ('requested','approved')".(admin_country_limited() ? ' AND 1=0' : ''));
$nPayoutReq = (int)  a_scalar("SELECT COUNT(*) FROM m_payout_requests WHERE status IN ('requested','approved')".(admin_country_limited() ? ' AND 1=0' : ''));

$taxCollected = (float)a_scalar("SELECT COALESCE(SUM(tax/NULLIF(sales_rate,0)),0) FROM m_orders WHERE amount_captured>0 AND {$sc}");
$errors7d = (int)a_scalar("SELECT COUNT(*) FROM m_errors WHERE created_at >= (NOW() - INTERVAL 7 DAY)");
$subActive  = (int)  a_scalar("SELECT COUNT(*) FROM m_subscriptions WHERE status='active' AND {$sc}");
/* m_subscriptions.price is what one delivery costs, delivery and tax included (smartship_store_price), in the
   Smartship's own currency: one figure per currency, never added across currencies */
$subRunRates = a_rows("SELECT currency, COALESCE(SUM(price),0) total FROM m_subscriptions WHERE status='active' AND {$sc} GROUP BY currency ORDER BY currency");
$subRunRateText = $subRunRates ? implode(' + ', array_map(static fn($r) => money_in((float)$r['total'], (string)($r['currency'] ?: 'USD')), $subRunRates)) : money(0);

$byDay = a_rows("SELECT DATE(COALESCE(paid_at,created_at)) d, COUNT(*) n, COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) rev FROM m_orders
  WHERE amount_captured>0 AND COALESCE(paid_at,created_at) >= (NOW() - INTERVAL 30 DAY) AND {$sc} GROUP BY DATE(COALESCE(paid_at,created_at)) ORDER BY d DESC LIMIT 30");
/* by first-touch source, campaign and ad click (reports_sales_by_source in inc/reports.php), inside the operator's countries */
$byChan = ($dbChan = db()) ? reports_sales_by_source($dbChan, "amount_captured>0 AND {$sc}", 'amount_captured/NULLIF(sales_rate,0)', 10) : [];
$topProducts = a_rows("SELECT oi.name, SUM(oi.qty) qty, IFNULL(SUM(oi.qty*oi.price/NULLIF(o.sales_rate,0)),0) rev
  FROM m_order_items oi JOIN m_orders o ON o.id=oi.order_id AND o.amount_captured>0 AND {$scO}
  GROUP BY oi.name ORDER BY rev DESC LIMIT 10");
$dbFin = db();
$lowStock = $dbFin ? array_slice(reports_low_stock($dbFin), 0, 8) : [];   /* a pack is counted by the bottles that make it */
$errorsLink = !admin_operator_auth_requested() || admin_operator_role() === 'admin';
$taxState = strtoupper(trim((string)(getenv('TAX_STATE') ?: ''))); $taxRate = (float)(getenv('TAX_RATE') ?: 0);
$salesCountry = $dbFin ? report_rows($dbFin, 'sales-country', ['from'=>date('Y-m-d', strtotime('-29 days')), 'to'=>date('Y-m-d')]) : [];

function fcard($label,$val,$sub=''){ echo '<div class="dstat"><div class="dlab">'.esc($label).'</div><div class="dval">'.$val.'</div>'.($sub!==''?'<div class="dsub">'.esc($sub).'</div>':'').'</div>'; }

admin_head('Finance','finance');
admin_pagehead('Finance','Money paid in, refunds, what is owed to partners, and where sales come from. In US dollars: each order at the rate it was sold at.'.(admin_country_limited() ? ' '.admin_country_scope_label() : ''));
?>
<div class="dstats">
  <?php /* Amounts are US-dollar values: each order's own currency at its frozen sales rate. Per-country figures are in Reports. */ ?>
  <?php fcard('Paid in, before refunds', money($revPaid), $nPaid.' paid orders, all time'); ?>
  <?php fcard('Last 30 days', money($rev30)); ?>
  <?php fcard('Avg order value', money($aov)); ?>
  <?php fcard('Reserved, not paid yet', money($revReserved), $nReserved.' orders waiting for payment'); ?>
  <?php fcard('Refunded', money($revRefund), 'All time'); ?>
</div>
<div class="dstats" style="margin-top:14px">
  <?php fcard('Commission owed to partners', money($commEarn), 'Earned and not yet paid out'); ?>
  <?php fcard('Commission pending', money($commPend), 'Becomes earned when the orders are paid'); ?>
  <?php fcard('Commission reversed', money($commRev)); ?>
  <?php fcard('Payout requests open', money($payoutReq), $nPayoutReq.' waiting to be paid'); ?>
  <?php fcard('Tax / VAT collected', money($taxCollected), ($taxState !== '' && $taxRate > 0) ? 'US sales tax: '.rtrim(rtrim(number_format($taxRate, 3), '0'), '.').'% on orders shipped to '.$taxState : 'No US sales tax is charged. VAT follows each country (Countries & rates)'); ?>
  <?php fcard('Page errors in the last 7 days', $errors7d === 0 ? '0' : ($errorsLink ? '<a href="/m/admin/errors.php" style="color:inherit">'.$errors7d.'</a>' : (string)$errors7d), $errors7d === 0 ? 'None recorded' : ($errorsLink ? 'Open the list in Admin > Errors' : 'An admin can open the list in Admin > Errors')); ?>
  <?php fcard('Smartship each delivery', esc($subRunRateText), $subActive.' active Smartship orders'); ?>
</div>

<div class="dcols" style="margin-top:1.4rem">
  <div class="dpanel">
    <h3>Sales by source</h3>
    <table class="dtable"><tr><th>Source</th><th>Campaign</th><th>Ad click</th><th class="r">Orders</th><th class="r">Revenue</th></tr>
    <?php if($byChan): foreach($byChan as $c): ?>
      <tr><td><?= esc($c['source']) ?></td><td><?= esc($c['campaign']) ?></td><td><?= esc($c['ad_click']) ?></td><td class="r"><?= (int)$c['orders'] ?></td><td class="r"><?= money($c['revenue']) ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="5">No paid orders yet.</td></tr><?php endif; ?>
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
  <h3>Sales by day (last 30 days)</h3>
  <table class="dtable"><tr><th>Date</th><th class="r">Orders</th><th class="r">Revenue</th></tr>
  <?php if($byDay): foreach($byDay as $d): ?>
    <tr><td><?= esc($d['d']) ?></td><td class="r"><?= (int)$d['n'] ?></td><td class="r"><?= money($d['rev']) ?></td></tr>
  <?php endforeach; else: ?><tr><td colspan="3">No paid orders in the last 30 days.</td></tr><?php endif; ?>
  </table>
</div>
<div class="dcols">
  <div class="dpanel">
    <h3>Sales by country (last 30 days)</h3>
    <table class="dtable"><tr><th>Country</th><th class="r">Orders</th><th>Currency</th><th class="r">Sales</th><th class="r">VAT</th></tr>
    <?php if($salesCountry): foreach(array_slice($salesCountry,0,8) as $row): ?>
      <tr><td><?= esc($row['country_code']) ?></td><td class="r"><?= (int)$row['orders'] ?></td><td><?= esc($row['currency']) ?></td><td class="r"><?= money_in((float)$row['gross_total'], $row['currency']) ?></td><td class="r"><?= money_in((float)$row['tax_total'], $row['currency']) ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="5">No country sales in the last 30 days.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Low stock</h3>
    <table class="dtable"><tr><th>Product</th><th>SKU</th><th class="r">In stock</th></tr>
    <?php if($lowStock): foreach($lowStock as $item): ?>
      <tr><td><?= esc($item['product_name']) ?></td><td><?= esc($item['sku'] ?? '') ?></td><td class="r"><?= (int)$item['qty'] ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="3">Nothing is running low. A pack is counted by the bottles that make it.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
<?php admin_foot(); ?>
