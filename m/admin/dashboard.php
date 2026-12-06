<?php
/* The owner's first page: sales, repeat customers, email, what is owed to partners and what needs attention. */
require_once __DIR__.'/inc.php';
admin_guard();

/* Paid orders and money, all time. A partly refunded order is counted once and its refund comes off once
   (reports_revenue_summary in inc/reports.php; go-live audit 2026-11-12, #41). */
$dbDash = db();
$revenue = $dbDash ? reports_revenue_summary($dbDash) : ['orders' => 0, 'captured_usd' => 0.0, 'refunded_usd' => 0.0, 'net_usd' => 0.0];
/* an order that was paid and not fully refunded: the same rule for the repeat-purchase figure and the sources table */
$paidSql = "amount_captured>0 AND payment_status IN ('captured','partially_refunded')";
/* A country-limited operator sees their countries' orders and money only (admin_country_scope() in inc.php); the
   company-wide figures with no country (email, partner balances) are left out for them. */
$scopeSql = admin_country_scope_sql('country_code');
$limited = admin_country_limited();
$marketable = (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts WHERE consent_status='granted' AND suppressed=0");
$customers = (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts WHERE paid_order_count>0");
$emailQueued = (int)a_scalar("SELECT COUNT(*) FROM m_email_queue WHERE status IN ('queued','processing')");
$emailFailed = (int)a_scalar("SELECT COUNT(*) FROM m_email_queue WHERE status='failed'");
$partnerLiability = (float)a_scalar("SELECT COALESCE(SUM(available+reserved),0) FROM m_partner_balances");
$openPayouts = (float)a_scalar("SELECT COALESCE(SUM(amount),0) FROM m_payout_requests WHERE status IN ('requested','approved')");
$fatalErrors = (int)a_scalar("SELECT COUNT(*) FROM m_errors WHERE created_at>=NOW()-INTERVAL 24 HOUR");
/* the counter opens the list of recorded errors, for the role that may open it (Admin > Errors) */
$errorsLink = !admin_operator_auth_requested() || admin_operator_role() === 'admin';
/* Paid orders not yet shipped, whatever their date: for the people who ship them (the fulfillment and admin roles, or
   the single legacy admin), the same rule Admin > Orders uses for its status box. A stockist sees only its own depot
   in Admin > Orders, so this all-depot count is not shown to it, nor to viewers. */
$canFulfil = admin_role_allows(['fulfilment','admin']) || !admin_operator_auth_requested();
$waitingToShip = ['paid' => 0, 'processing' => 0];
if ($canFulfil) {
  foreach (a_rows("SELECT status,COUNT(*) c FROM m_orders WHERE payment_status IN ('captured','partially_refunded') AND status IN ('paid','processing') AND {$scopeSql} GROUP BY status") as $waitingRow) {
    $waitingToShip[(string)$waitingRow['status']] = (int)$waitingRow['c'];
  }
}

$cohort = a_rows("SELECT COUNT(*) eligible,
    COALESCE(SUM(EXISTS(
      SELECT 1 FROM m_orders second_order
      WHERE second_order.email=first_order.email
        AND second_order.amount_captured>0 AND second_order.payment_status IN ('captured','partially_refunded')
        AND COALESCE(second_order.paid_at,second_order.created_at)>first_order.first_paid_at
        AND COALESCE(second_order.paid_at,second_order.created_at)<=DATE_ADD(first_order.first_paid_at,INTERVAL 60 DAY)
    )),0) repeated
  FROM (
    SELECT LOWER(email) email,MIN(COALESCE(paid_at,created_at)) first_paid_at
    FROM m_orders
    WHERE {$paidSql} AND email LIKE '%@%' AND {$scopeSql}
    GROUP BY LOWER(email)
  ) first_order
  WHERE first_order.first_paid_at<=NOW()-INTERVAL 60 DAY");
$eligible = (int)($cohort[0]['eligible'] ?? 0);
$repeated = (int)($cohort[0]['repeated'] ?? 0);
$secondPurchaseRate = $eligible > 0 ? 100 * $repeated / $eligible : 0.0;

$recent = a_rows("SELECT ref,total,currency,payment_status,status,created_at
  FROM m_orders WHERE {$scopeSql} ORDER BY id DESC LIMIT 8");
/* by first-touch source, campaign and ad click (reports_sales_by_source in inc/reports.php), inside the operator's countries */
$channels = $dbDash ? reports_sales_by_source($dbDash, "{$paidSql} AND {$scopeSql}", '(amount_captured-amount_refunded)/NULLIF(sales_rate,0)', 8) : [];
$journeys = a_rows("SELECT program_key,program_version,status,COUNT(*) contacts
  FROM m_lifecycle_enrollments GROUP BY program_key,program_version,status
  ORDER BY program_key,program_version,status");
$lowStock = $dbDash ? array_slice(reports_low_stock($dbDash), 0, 8) : [];   /* a pack is counted by the bottles that make it (#108) */
$salesCountry = $dbDash ? report_rows($dbDash, 'sales-country', ['from'=>date('Y-m-d', strtotime('-29 days')), 'to'=>date('Y-m-d')]) : [];

function dcard($label,$value,$sub=''){
  echo '<div class="dstat"><div class="dlab">'.esc($label).'</div><div class="dval">'.$value.'</div>'
    .($sub!==''?'<div class="dsub">'.esc($sub).'</div>':'').'</div>';
}

admin_head('Dashboard','dashboard');
admin_pagehead('Dashboard', $limited ? 'Sales, repeat customers and what needs attention in your countries. '.admin_country_scope_label().' Money is shown in US dollars: each order at the rate it was sold at.' : 'Sales, repeat customers, email and what needs attention. Money is shown in US dollars: each order at the rate it was sold at.');
?>
<?php /* while no email can leave the site the sign-in help pages tell people to write to support instead (go-live audit 2026-11-12, #15) */
@include_once __DIR__.'/../inc/mailer.php';
if (function_exists('mail_can_send') && !mail_can_send()) echo '<div class="auth-alert"><b>Email cannot be sent yet.</b> The email keys (RESEND_API_KEY, RESEND_FROM) or the sending switch (EMAIL_SENDING_ENABLED) are not set, so no password or setup link can reach anyone. Until they are, the sign-in pages tell customers and partners to write to '.esc(function_exists('company_setting') ? company_setting('support_email') : 'support').'.</div>'; ?>
<div class="dsec-label">At a glance</div>
<div class="dgrid">
  <?php dcard('Customers who bought again within 60 days', number_format($secondPurchaseRate,1).'%', $repeated.' of '.$eligible.' customers whose first order was 60 or more days ago. Target: 35%'); ?>
  <?php dcard('Paid orders', number_format((int)$revenue['orders']), 'All time'); ?>
  <?php if ($canFulfil): ?>
  <div class="dstat" id="waiting-to-ship"><div class="dlab">Waiting to ship</div><div class="dval"><?= number_format($waitingToShip['paid'] + $waitingToShip['processing']) ?></div>
    <div class="dsub">Paid, not shipped yet. <a href="/m/admin/orders.php?status=paid&amp;from=2000-01-01">Order received: <?= number_format($waitingToShip['paid']) ?></a>, <a href="/m/admin/orders.php?status=processing&amp;from=2000-01-01">Processing: <?= number_format($waitingToShip['processing']) ?></a></div></div>
  <?php endif; ?>
  <?php dcard('Sales after refunds', money($revenue['net_usd']), money($revenue['captured_usd']).' paid in, '.money($revenue['refunded_usd']).' refunded. All time'); ?>
  <?php dcard('Refunded', money($revenue['refunded_usd']), 'All time'); ?>
  <?php if (!$limited): ?>
  <?php dcard('People you can email', number_format($marketable), 'They agreed to marketing email. '.$customers.' people have bought'); ?>
  <?php dcard('Emails waiting to send', number_format($emailQueued), $emailFailed.' could not be delivered'); ?>
  <?php dcard('Owed to partners', money($partnerLiability), money($openPayouts).' in payout requests not yet paid'); ?>
  <?php endif; ?>
  <?php dcard('Page errors in the last 24 hours', $errorsLink ? '<a href="/m/admin/errors.php" style="color:inherit">'.number_format($fatalErrors).'</a>' : number_format($fatalErrors), $errorsLink ? 'Open the list in Admin > Errors' : ''); ?>
</div>

<div class="dpanel" style="margin-top:1.4rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap">
  <div><h3 style="margin-bottom:.2rem">Before you sell</h3><p class="adm-muted">The Launch checklist shows what is ready and what is missing. Nothing on this page turns a part of the business on: that is Admin &gt; Switches.</p></div>
  <?php if (!admin_operator_auth_requested() || admin_operator_route_allowed('launch.php', admin_operator_role())): ?><a class="btn btn-teal" href="/m/admin/launch.php">Open the Launch checklist</a><?php endif; ?>
</div>

<div class="dcols">
  <div class="dpanel">
    <h3>Latest orders</h3>
    <table class="dtable"><tr><th>Order</th><th>Total</th><th>Payment</th><th>Placed</th></tr>
      <?php if ($recent): foreach ($recent as $order): ?><tr>
        <td><a href="/m/admin/orders.php?id=<?= rawurlencode($order['ref']) ?>"><?= esc($order['ref']) ?></a></td>
        <td><?= esc(money_in((float)$order['total'], (string)($order['currency'] ?: 'USD'))) ?></td>
        <td><?= a_pill($order['payment_status']) ?></td><td><?= esc($order['created_at']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="4">No orders yet.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Where paid orders came from</h3>
    <table class="dtable"><tr><th>Source</th><th>Campaign</th><th>Ad click</th><th>Orders</th><th>Sales after refunds</th></tr>
      <?php if ($channels): foreach ($channels as $channel): ?><tr>
        <td><?= esc($channel['source']) ?></td><td><?= esc($channel['campaign']) ?></td><td><?= esc($channel['ad_click']) ?></td><td><?= number_format((int)$channel['orders']) ?></td><td><?= money($channel['revenue']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="5">No paid orders yet.</td></tr><?php endif; ?>
    </table>
  </div>
</div>

<div class="dcols">
  <div class="dpanel">
    <h3>Low stock</h3>
    <table class="dtable"><tr><th>Product</th><th>SKU</th><th>In stock</th></tr>
      <?php if ($lowStock): foreach ($lowStock as $item): ?><tr>
        <td><?= esc($item['product_name']) ?></td><td><?= esc($item['sku'] ?? '') ?></td><td><?= (int)$item['qty'] ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="3">Nothing is running low. A pack is counted by the bottles that make it.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel">
    <h3>Sales by country (30 days)</h3>
    <table class="dtable"><tr><th>Country</th><th>Orders</th><th>Currency</th><th>Total</th></tr>
      <?php if ($salesCountry): foreach (array_slice($salesCountry,0,8) as $row): ?><tr>
        <td><?= esc($row['country_code']) ?></td><td><?= number_format((int)$row['orders']) ?></td><td><?= esc($row['currency']) ?></td><td><?= money_in((float)$row['gross_total'], $row['currency']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="4">No paid orders in the last 30 days.</td></tr><?php endif; ?>
    </table>
  </div>
</div>

<?php if (!$limited): ?>
<div class="dpanel" style="margin-top:1.4rem">
  <h3>Automatic email series</h3>
  <table class="dtable"><tr><th>Series</th><th>Status</th><th>People</th></tr>
    <?php if ($journeys): foreach ($journeys as $journey): ?><tr>
      <td><?= esc($journey['program_key'].'_'.$journey['program_version']) ?></td>
      <td><?= a_pill($journey['status']) ?></td><td><?= number_format((int)$journey['contacts']) ?></td>
    </tr><?php endforeach; else: ?><tr><td colspan="3">Nobody is in an email series yet.</td></tr><?php endif; ?>
  </table>
</div>
<?php endif; ?>
<?php admin_foot(); ?>
