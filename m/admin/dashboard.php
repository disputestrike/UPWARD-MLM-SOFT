<?php
/* Plan A operating dashboard: modern DTC, retention, consent, and liabilities. */
require_once __DIR__.'/inc.php';
admin_guard();

$capturedOrders = (int)a_scalar("SELECT COUNT(*) FROM m_orders WHERE payment_status='captured' AND amount_captured>0");
$capturedRevenue = (float)a_scalar("SELECT COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) FROM m_orders WHERE payment_status='captured'");
$refunds = (float)a_scalar("SELECT COALESCE(SUM(amount_refunded/NULLIF(sales_rate,0)),0) FROM m_orders");
$marketable = (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts WHERE consent_status='granted' AND suppressed=0");
$customers = (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts WHERE paid_order_count>0");
$emailQueued = (int)a_scalar("SELECT COUNT(*) FROM m_email_queue WHERE status IN ('queued','processing')");
$emailFailed = (int)a_scalar("SELECT COUNT(*) FROM m_email_queue WHERE status='failed'");
$partnerLiability = (float)a_scalar("SELECT COALESCE(SUM(available+reserved),0) FROM m_partner_balances");
$openPayouts = (float)a_scalar("SELECT COALESCE(SUM(amount),0) FROM m_payout_requests WHERE status IN ('requested','approved')");
$fatalErrors = (int)a_scalar("SELECT COUNT(*) FROM m_errors WHERE created_at>=NOW()-INTERVAL 24 HOUR");

$cohort = a_rows("SELECT COUNT(*) eligible,
    COALESCE(SUM(EXISTS(
      SELECT 1 FROM m_orders second_order
      WHERE second_order.email=first_order.email
        AND second_order.payment_status='captured'
        AND second_order.amount_captured>0
        AND COALESCE(second_order.paid_at,second_order.created_at)>first_order.first_paid_at
        AND COALESCE(second_order.paid_at,second_order.created_at)<=DATE_ADD(first_order.first_paid_at,INTERVAL 60 DAY)
    )),0) repeated
  FROM (
    SELECT LOWER(email) email,MIN(COALESCE(paid_at,created_at)) first_paid_at
    FROM m_orders
    WHERE payment_status='captured' AND amount_captured>0 AND email LIKE '%@%'
    GROUP BY LOWER(email)
  ) first_order
  WHERE first_order.first_paid_at<=NOW()-INTERVAL 60 DAY");
$eligible = (int)($cohort[0]['eligible'] ?? 0);
$repeated = (int)($cohort[0]['repeated'] ?? 0);
$secondPurchaseRate = $eligible > 0 ? 100 * $repeated / $eligible : 0.0;

$recent = a_rows("SELECT ref,total,currency,payment_status,status,created_at
  FROM m_orders ORDER BY id DESC LIMIT 8");
$channels = a_rows("SELECT COALESCE(NULLIF(utm_source,''),'direct') source,
    COUNT(*) orders,COALESCE(SUM(amount_captured/NULLIF(sales_rate,0)),0) revenue
  FROM m_orders WHERE payment_status='captured'
  GROUP BY COALESCE(NULLIF(utm_source,''),'direct') ORDER BY revenue DESC LIMIT 8");
$journeys = a_rows("SELECT program_key,program_version,status,COUNT(*) contacts
  FROM m_lifecycle_enrollments GROUP BY program_key,program_version,status
  ORDER BY program_key,program_version,status");
$dbDash = db();
$lowStock = $dbDash ? array_slice(stock_low_items($dbDash), 0, 8) : [];
$salesCountry = $dbDash ? report_rows($dbDash, 'sales-country', ['from'=>date('Y-m-d', strtotime('-29 days')), 'to'=>date('Y-m-d')]) : [];

function dcard($label,$value,$sub=''){
  echo '<div class="dstat"><div class="dlab">'.esc($label).'</div><div class="dval">'.$value.'</div>'
    .($sub!==''?'<div class="dsub">'.esc($sub).'</div>':'').'</div>';
}

admin_head('Dashboard','dashboard');
admin_pagehead('Plan A dashboard','One audience, one evidence gate, one primary KPI: 60-day second purchase.');
?>
<div class="dsec-label">North-star scorecard</div>
<div class="dgrid">
  <?php dcard('60-day second purchase', number_format($secondPurchaseRate,1).'%', $repeated.' of '.$eligible.' eligible customers · internal scale gate 35%'); ?>
  <?php dcard('Captured orders', number_format($capturedOrders)); ?>
  <?php dcard('Captured revenue (US$ value)', money($capturedRevenue)); ?>
  <?php dcard('Refunded', money($refunds)); ?>
  <?php dcard('Marketable contacts', number_format($marketable), $customers.' captured-order customers'); ?>
  <?php dcard('Email outbox', number_format($emailQueued), $emailFailed.' terminal failures'); ?>
  <?php dcard('Partner liability', money($partnerLiability), money($openPayouts).' reserved/open payouts'); ?>
  <?php dcard('Fatal errors · 24h', number_format($fatalErrors)); ?>
</div>

<div class="dpanel" style="margin-top:1.4rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
  <div><h3 style="margin-bottom:.2rem">Release control</h3><p class="adm-muted">Evidence and activation are tracked separately. No dashboard action can enable revenue or messaging.</p></div>
  <a class="btn btn-teal" href="/m/admin/readiness.php">Open readiness matrix</a>
</div>

<div class="dcols">
  <div class="dpanel">
    <h3>Recent DTC orders</h3>
    <table class="dtable"><tr><th>Reference</th><th>Total</th><th>Payment</th><th>Created</th></tr>
      <?php if ($recent): foreach ($recent as $order): ?><tr>
        <td><a href="/m/admin/orders.php?id=<?= rawurlencode($order['ref']) ?>"><?= esc($order['ref']) ?></a></td>
        <td><?= esc($order['currency']).' '.number_format((float)$order['total'],2) ?></td>
        <td><?= a_pill($order['payment_status']) ?></td><td><?= esc($order['created_at']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="4">No DTC orders.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Captured acquisition channels</h3>
    <table class="dtable"><tr><th>Source</th><th>Orders</th><th>Captured revenue</th></tr>
      <?php if ($channels): foreach ($channels as $channel): ?><tr>
        <td><?= esc($channel['source']) ?></td><td><?= number_format((int)$channel['orders']) ?></td><td><?= money($channel['revenue']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="3">No captured channel data.</td></tr><?php endif; ?>
    </table>
  </div>
</div>

<div class="dcols">
  <div class="dpanel">
    <h3>Low-stock alert</h3>
    <table class="dtable"><tr><th>Product</th><th>SKU</th><th>Qty</th></tr>
      <?php if ($lowStock): foreach ($lowStock as $item): ?><tr>
        <td><?= esc($item['product_name']) ?></td><td><?= esc($item['sku'] ?? '') ?></td><td><?= (int)$item['qty'] ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="3">No products are under the stock threshold.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Sales by country (30 days)</h3>
    <table class="dtable"><tr><th>Country</th><th>Orders</th><th>Currency</th><th>Total</th></tr>
      <?php if ($salesCountry): foreach (array_slice($salesCountry,0,8) as $row): ?><tr>
        <td><?= esc($row['country_code']) ?></td><td><?= number_format((int)$row['orders']) ?></td><td><?= esc($row['currency']) ?></td><td><?= money_in((float)$row['gross_total'], $row['currency']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="4">No captured sales in the last 30 days.</td></tr><?php endif; ?>
    </table>
  </div>
</div>

<div class="dpanel" style="margin-top:1.4rem">
  <h3>Lifecycle enrollments</h3>
  <table class="dtable"><tr><th>Program</th><th>Status</th><th>Contacts</th></tr>
    <?php if ($journeys): foreach ($journeys as $journey): ?><tr>
      <td><?= esc($journey['program_key'].'_'.$journey['program_version']) ?></td>
      <td><?= a_pill($journey['status']) ?></td><td><?= number_format((int)$journey['contacts']) ?></td>
    </tr><?php endforeach; else: ?><tr><td colspan="3">No lifecycle enrollments.</td></tr><?php endif; ?>
  </table>
</div>
<?php admin_foot(); ?>
