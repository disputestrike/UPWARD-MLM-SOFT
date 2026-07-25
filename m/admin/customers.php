<?php
/* Read-only modern DTC customer view. Legacy genealogy and wallets are excluded. */
require_once __DIR__.'/inc.php';
admin_guard();

$db = db();
$email = strtolower(trim((string)($_GET['email'] ?? '')));
admin_head('Customers','customers');

if ($email !== '') {
  $customer = null;
  if ($db && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $stmt = mysqli_prepare($db, "SELECT email,first_name,last_name,source,stage,consent_status,suppressed,
        first_seen_at,last_seen_at,first_paid_at,last_paid_at,last_order_ref,paid_order_count,lifetime_value
      FROM m_crm_contacts WHERE email=? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $email);
    if (mysqli_stmt_execute($stmt)) $customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
  }
  if (!$customer) {
    admin_pagehead('Customer not found');
    echo '<p><a href="/m/admin/customers.php">&larr; Back to customers</a></p>';
    admin_foot();
    exit;
  }
  $orders = [];
  if ($db) {
    $stmt = mysqli_prepare($db, "SELECT ref,total,currency,status,payment_status,amount_captured,amount_refunded,created_at
      FROM m_orders WHERE LOWER(email)=? ORDER BY id DESC LIMIT 50");
    mysqli_stmt_bind_param($stmt, 's', $email);
    if (mysqli_stmt_execute($stmt)) {
      $result = mysqli_stmt_get_result($stmt);
      while ($row = mysqli_fetch_assoc($result)) $orders[] = $row;
    }
  }
  $name = trim((string)$customer['first_name'].' '.(string)$customer['last_name']);
  admin_pagehead($name ?: 'DTC customer', 'Customer activity from captured first-party commerce only.');
  ?>
  <p style="margin-bottom:1rem"><a href="/m/admin/customers.php">&larr; All DTC customers</a></p>
  <div class="dcols">
    <div class="dpanel"><h3>Customer summary</h3>
      <table class="dtable">
        <tr><th>Email</th><td><?= esc($customer['email']) ?></td></tr>
        <tr><th>Lifecycle stage</th><td><?= a_pill($customer['stage']) ?></td></tr>
        <tr><th>Consent</th><td><?= a_pill($customer['suppressed'] ? 'suppressed' : $customer['consent_status']) ?></td></tr>
        <tr><th>Source</th><td><?= esc($customer['source'] ?: 'unknown') ?></td></tr>
        <tr><th>Captured orders</th><td><?= number_format((int)$customer['paid_order_count']) ?></td></tr>
        <tr><th>Captured lifetime value</th><td><?= money($customer['lifetime_value']) ?></td></tr>
        <tr><th>First capture</th><td><?= esc($customer['first_paid_at'] ?: '—') ?></td></tr>
        <tr><th>Latest capture</th><td><?= esc($customer['last_paid_at'] ?: '—') ?></td></tr>
      </table>
    </div>
    <div class="dpanel"><h3>Privacy boundary</h3>
      <p class="adm-muted">This page is read-only. Consent changes flow through the signed customer action and suppression system. Financial changes flow through provider reconciliation and maker-checker controls.</p>
      <p class="adm-muted" style="margin-top:.8rem">Legacy genealogy, rank, BV, inherited wallets, and manual wallet adjustments are intentionally excluded.</p>
    </div>
  </div>
  <div class="dpanel" style="margin-top:1.4rem"><h3>DTC orders</h3>
    <table class="dtable"><tr><th>Reference</th><th>Total</th><th>Captured</th><th>Refunded</th><th>Payment</th><th>Created</th></tr>
      <?php if ($orders): foreach ($orders as $order): ?><tr>
        <td><a href="/m/admin/orders.php?id=<?= rawurlencode($order['ref']) ?>"><?= esc($order['ref']) ?></a></td>
        <td><?= esc($order['currency']).' '.number_format((float)$order['total'],2) ?></td>
        <td><?= money($order['amount_captured']) ?></td><td><?= money($order['amount_refunded']) ?></td>
        <td><?= a_pill($order['payment_status']) ?></td><td><?= esc($order['created_at']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="6">No captured DTC orders.</td></tr><?php endif; ?>
    </table>
  </div>
  <?php
} else {
  $query = trim((string)($_GET['q'] ?? ''));
  $customers = [];
  if ($db) {
    if ($query !== '') {
      $like = '%'.$query.'%';
      $stmt = mysqli_prepare($db, "SELECT email,first_name,last_name,source,stage,consent_status,suppressed,
          paid_order_count,lifetime_value,last_paid_at
        FROM m_crm_contacts
        WHERE email LIKE ? OR first_name LIKE ? OR last_name LIKE ?
        ORDER BY last_seen_at DESC LIMIT 300");
      mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
    } else {
      $stmt = mysqli_prepare($db, "SELECT email,first_name,last_name,source,stage,consent_status,suppressed,
          paid_order_count,lifetime_value,last_paid_at
        FROM m_crm_contacts ORDER BY last_seen_at DESC LIMIT 300");
    }
    if ($stmt && mysqli_stmt_execute($stmt)) {
      $result = mysqli_stmt_get_result($stmt);
      while ($row = mysqli_fetch_assoc($result)) $customers[] = $row;
    }
  }
  $total = (int)a_scalar("SELECT COUNT(*) FROM m_crm_contacts");
  admin_pagehead('DTC customers', $total.' canonical CRM contacts. Read-only and consent-aware.');
  ?>
  <form class="asearch" method="get"><input name="q" value="<?= esc($query) ?>" placeholder="Search name or email"><button class="btn btn-teal" type="submit">Search</button><?php if($query): ?><a class="btn btn-out" href="/m/admin/customers.php">Clear</a><?php endif; ?></form>
  <div class="dpanel">
    <table class="dtable"><tr><th>Name</th><th>Email</th><th>Stage</th><th>Consent</th><th>Captured orders</th><th>Captured LTV</th><th>Latest capture</th></tr>
      <?php if ($customers): foreach ($customers as $customer): ?><tr>
        <td><?= esc(trim($customer['first_name'].' '.$customer['last_name']) ?: '—') ?></td>
        <td><a href="/m/admin/customers.php?email=<?= rawurlencode($customer['email']) ?>"><?= esc($customer['email']) ?></a></td>
        <td><?= a_pill($customer['stage']) ?></td>
        <td><?= a_pill($customer['suppressed'] ? 'suppressed' : $customer['consent_status']) ?></td>
        <td><?= number_format((int)$customer['paid_order_count']) ?></td>
        <td><?= money($customer['lifetime_value']) ?></td>
        <td><?= esc($customer['last_paid_at'] ?: '—') ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="7">No matching CRM contacts.</td></tr><?php endif; ?>
    </table>
  </div>
  <?php
}
admin_foot();
