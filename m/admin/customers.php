<?php
/* Retail (DTC) customers: list and detail with editable contact details.
   Editing covers name, phone, admin notes and whether the storefront login is enabled; every
   change needs a reason and is audited. Consent changes still flow through the signed customer
   action and suppression system, money through provider reconciliation and maker-checker.
   Legacy genealogy, wallets and BV are not shown or editable here. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/members.php';
members_page_guard();

$db = db();
$email = strtolower(trim((string)($_GET['email'] ?? '')));
$canEdit = members_can([]);

if ($db) {
  $posted = customer_admin_handle_post($db);
  if ($posted !== null) {
    members_flash($posted);
    $back = strtolower(trim((string)($_POST['email'] ?? '')));
    header('Location: /m/admin/customers.php'.($back !== '' ? '?email='.rawurlencode($back) : ''));
    exit;
  }
}
$flash = members_flash();

if ($email !== '') {
  $customer = ($db && filter_var($email, FILTER_VALIDATE_EMAIL)) ? customer_admin_get($db, $email) : null;
  admin_head('Customers','customers');
  echo members_admin_styles();
  if (!$customer) {
    admin_pagehead('Customer not found');
    echo '<p><a href="/m/admin/customers.php">&larr; Back to customers</a></p>';
    admin_foot();
    exit;
  }
  $orders = [];
  $stmt = mysqli_prepare($db, "SELECT ref,total,currency,status,payment_status,amount_captured,amount_refunded,created_at
    FROM m_orders WHERE LOWER(email)=? ORDER BY id DESC LIMIT 50");
  mysqli_stmt_bind_param($stmt, 's', $email);
  if (mysqli_stmt_execute($stmt)) {
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) $orders[] = $row;
  }
  $login = customer_login_account($db, $email);
  $owner = null;
  if (function_exists('customer_sponsor_for')) {
    try { $owner = customer_sponsor_for($email, (string)($login['user_id'] ?? '')); } catch (Throwable $e) { $owner = null; }
  }
  $audit = members_audit_rows($db, 'customer', $email, 30);
  $name = trim((string)$customer['first_name'].' '.(string)$customer['last_name']);
  admin_pagehead($name ?: 'DTC customer', 'Customer activity from captured first-party commerce.');
  if ($flash) echo '<div class="auth-alert'.($flash[0] ? ' adm-ok' : '').'">'.esc($flash[1]).'</div>';
  ?>
  <p style="margin-bottom:1rem"><a href="/m/admin/customers.php">&larr; All DTC customers</a></p>
  <div class="dcols">
    <div class="dpanel"><h3>Customer summary</h3>
      <table class="dtable">
        <tr><th>Email</th><td><?= esc($customer['email']) ?></td></tr>
        <tr><th>Phone</th><td><?= esc($customer['admin_phone'] ?: ($login['telephone'] ?? '') ?: '—') ?></td></tr>
        <tr><th>Storefront login</th><td><?= $login ? a_pill((string)$login['user_status'] === '0' ? 'active' : 'disabled') : '<span class="adm-muted">No storefront account</span>' ?></td></tr>
        <tr><th>Brand Partner</th><td><?= function_exists('customer_sponsor_for') ? ($owner ? '<a href="/m/admin/member.php?id='.rawurlencode((string)$owner).'">'.esc((string)$owner).'</a>' : 'None') : '<span class="adm-muted">Customer ownership is not installed in this build</span>' ?></td></tr>
        <tr><th>Lifecycle stage</th><td><?= a_pill($customer['stage']) ?></td></tr>
        <tr><th>Consent</th><td><?= a_pill($customer['suppressed'] ? 'suppressed' : $customer['consent_status']) ?></td></tr>
        <tr><th>Source</th><td><?= esc($customer['source'] ?: 'unknown') ?></td></tr>
        <tr><th>Captured orders</th><td><?= number_format((int)$customer['paid_order_count']) ?></td></tr>
        <tr><th>Captured lifetime value</th><td><?= money($customer['lifetime_value']) ?></td></tr>
        <tr><th>First capture</th><td><?= esc($customer['first_paid_at'] ?: '—') ?></td></tr>
        <tr><th>Latest capture</th><td><?= esc($customer['last_paid_at'] ?: '—') ?></td></tr>
        <tr><th>Admin notes</th><td style="white-space:pre-wrap"><?= esc((string)($customer['admin_notes'] ?? '') ?: '—') ?></td></tr>
      </table>
    </div>
    <div class="dpanel"><h3>Edit customer</h3>
      <?php if (!$canEdit): ?>
        <p class="adm-muted">Only the admin role can edit customer details.</p>
      <?php else: ?>
      <form method="post" class="mform" action="/m/admin/customers.php?email=<?= rawurlencode($customer['email']) ?>">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="email" value="<?= esc($customer['email']) ?>">
        <label>First name<input name="first_name" maxlength="120" value="<?= esc($customer['first_name']) ?>"></label>
        <label>Last name<input name="last_name" maxlength="120" value="<?= esc($customer['last_name']) ?>"></label>
        <label>Phone<input name="phone" maxlength="60" value="<?= esc($customer['admin_phone'] ?: ($login['telephone'] ?? '')) ?>"></label>
        <?php if ($login): ?><label style="flex-direction:row;align-items:center;gap:.5rem"><input type="hidden" name="login_present" value="1"><input type="checkbox" name="login_enabled" value="1"<?= (string)$login['user_status'] === '0' ? ' checked' : '' ?>> Storefront login enabled</label><?php endif; ?>
        <label class="wide">Admin notes<textarea name="notes" rows="3" maxlength="4000"><?= esc((string)($customer['admin_notes'] ?? '')) ?></textarea></label>
        <label class="wide">Reason for the change<input name="reason" required minlength="3" maxlength="500" placeholder="For example: customer called to correct their name"></label>
        <div class="wide"><button class="btn btn-teal" type="submit">Save customer</button></div>
      </form>
      <p class="mnote">Consent is changed only by the customer's own signed actions. Refunds and order money go through Financial actions.</p>
      <?php endif; ?>
    </div>
  </div>
  <div class="dpanel" style="margin-top:1.4rem"><h3>DTC orders</h3>
    <table class="dtable"><tr><th>Reference</th><th>Total</th><th>Captured</th><th>Refunded</th><th>Payment</th><th>Created</th></tr>
      <?php if ($orders): foreach ($orders as $order): ?><tr>
        <td><a href="/m/admin/orders.php?id=<?= rawurlencode($order['ref']) ?>"><?= esc($order['ref']) ?></a></td>
        <td><?= esc($order['currency']).' '.number_format((float)$order['total'],2) ?></td>
        <td><?= esc($order['currency']).' '.number_format((float)$order['amount_captured'],2) ?></td><td><?= esc($order['currency']).' '.number_format((float)$order['amount_refunded'],2) ?></td>
        <td><?= a_pill($order['payment_status']) ?></td><td><?= esc($order['created_at']) ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="6">No captured DTC orders.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="dpanel" style="margin-top:1.4rem"><h3>Change history</h3>
    <table class="dtable"><tr><th>When</th><th>Change</th><th>Reason</th><th>Operator</th></tr>
      <?php if ($audit): foreach ($audit as $row): ?><tr><td><?= esc($row['created_at']) ?></td><td><code style="font-size:.72rem;overflow-wrap:anywhere"><?= esc((string)$row['detail_json']) ?></code></td><td><?= esc($row['reason']) ?></td><td><?= esc($row['operator_id']) ?></td></tr>
      <?php endforeach; else: ?><tr><td colspan="4">No admin changes recorded.</td></tr><?php endif; ?>
    </table>
  </div>
  <?php
} else {
  $query = trim((string)($_GET['q'] ?? ''));
  $page = max(1, (int)($_GET['page'] ?? 1));
  $perPage = 50;
  $customers = [];
  $total = 0;
  if ($db) {
    $where = '';
    $types = '';
    $values = [];
    if ($query !== '') {
      $like = members_like($query);
      $where = ' WHERE c.email LIKE ? OR c.first_name LIKE ? OR c.last_name LIKE ? OR a.phone LIKE ?';
      $types = 'ssss';
      $values = [$like, $like, $like, $like];
    }
    $from = ' FROM m_crm_contacts c LEFT JOIN m_customer_admin_profiles a ON a.email=c.email';
    $count = $db->prepare('SELECT COUNT(*)'.$from.$where);
    if ($count) {
      network_bind($count, $types, $values);
      $count->execute();
      $total = (int)$count->get_result()->fetch_row()[0];
    }
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;
    $stmt = $db->prepare('SELECT c.email,c.first_name,c.last_name,c.source,c.stage,c.consent_status,c.suppressed,
        c.paid_order_count,c.lifetime_value,c.last_paid_at,COALESCE(a.phone,\'\') admin_phone'.$from.$where." ORDER BY c.last_seen_at DESC LIMIT {$perPage} OFFSET {$offset}");
    if ($stmt) {
      network_bind($stmt, $types, $values);
      if ($stmt->execute()) $customers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
  }
  $pages = max(1, (int)ceil($total / $perPage));
  admin_head('Customers','customers');
  echo members_admin_styles();
  admin_pagehead('DTC customers', number_format($total).' customer'.($total === 1 ? '' : 's').($query !== '' ? ' match' : '').'. Open a customer to edit contact details.');
  if ($flash) echo '<div class="auth-alert'.($flash[0] ? ' adm-ok' : '').'">'.esc($flash[1]).'</div>';
  ?>
  <form class="asearch" method="get"><input name="q" value="<?= esc($query) ?>" placeholder="Search name, email or phone"><button class="btn btn-teal" type="submit">Search</button><?php if($query): ?><a class="btn btn-out" href="/m/admin/customers.php">Clear</a><?php endif; ?></form>
  <div class="dpanel">
    <table class="dtable"><tr><th>Name</th><th>Email</th><th>Phone</th><th>Stage</th><th>Consent</th><th>Captured orders</th><th>Captured LTV</th><th>Latest capture</th></tr>
      <?php if ($customers): foreach ($customers as $customer): ?><tr>
        <td><?= esc(trim($customer['first_name'].' '.$customer['last_name']) ?: '—') ?></td>
        <td><a href="/m/admin/customers.php?email=<?= rawurlencode($customer['email']) ?>"><?= esc($customer['email']) ?></a></td>
        <td><?= esc($customer['admin_phone'] ?: '—') ?></td>
        <td><?= a_pill($customer['stage']) ?></td>
        <td><?= a_pill($customer['suppressed'] ? 'suppressed' : $customer['consent_status']) ?></td>
        <td><?= number_format((int)$customer['paid_order_count']) ?></td>
        <td><?= money($customer['lifetime_value']) ?></td>
        <td><?= esc($customer['last_paid_at'] ?: '—') ?></td>
      </tr><?php endforeach; else: ?><tr><td colspan="8">No matching customers.</td></tr><?php endif; ?>
    </table>
    <?= members_pager(array_filter(['q' => $query]), $page, $pages, '/m/admin/customers.php') ?>
  </div>
  <?php
}
admin_foot();
