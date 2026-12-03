<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/stockists.php';

if (!admin_role_allows(['fulfilment', 'finance', 'admin'])) {
    http_response_code(403);
    exit('A named fulfillment, finance or admin operator is required.');
}
$db = db();
$operator = admin_operator_id();
$canConfirm = admin_role_allows(['finance', 'admin']);
$canFulfil = admin_role_allows(['fulfilment', 'admin']);
$isAdmin = admin_role_allows(['admin']);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $requestRef = (string)($_POST['request_ref'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } elseif ($action === 'confirm_payment') {
        if (!$canConfirm) $error = 'A finance or admin operator records payments.';
        else {
            [$ok, $result] = stockist_purchase_confirm_payment($db, $requestRef, (string)($_POST['paid_reference'] ?? ''), $operator);
            if ($ok) $message = $result; else $error = $result;
        }
    } elseif ($action === 'fulfil') {
        if (!$canFulfil) $error = 'A fulfillment or admin operator fulfills stock purchases.';
        else {
            [$ok, $result] = stockist_purchase_fulfil($db, $requestRef, $operator);
            if ($ok) $message = $result; else $error = $result;
        }
    } elseif ($action === 'reject') {
        [$ok, $result] = stockist_purchase_reject($db, $requestRef, $operator, (string)($_POST['note'] ?? ''), $isAdmin);
        if ($ok) $message = $result; else $error = $result;
    } else {
        $error = 'Choose a valid action.';
    }
}

$statuses = ['requested' => 'Waiting for payment', 'paid' => 'Paid, to fulfill', 'fulfilled' => 'Fulfilled', 'rejected' => 'Rejected', 'cancelled' => 'Canceled'];
$status = (string)($_GET['status'] ?? '');
if (!isset($statuses[$status])) $status = '';
$requests = stockist_purchases($db, '', $status, 300);

admin_head('Stockist purchases', 'stockist-purchases');
admin_pagehead('Stockist stock purchases', 'Stockists buy at the member price in their currency. Finance records the payment; a different operator fulfills it, which moves company stock to the stockist in one step.');
if ($message) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dpanel">
  <form class="asearch" method="get">
    <select name="status"><option value="">All requests</option><?php foreach ($statuses as $key => $label): ?><option value="<?= esc($key) ?>"<?= $status === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select>
    <button class="btn btn-teal">Filter</button>
  </form>
  <table class="dtable">
    <tr><th>Request</th><th>Stockist</th><th>Products</th><th class="r">Total</th><th>Payment</th><th>Status</th><th>Action</th></tr>
    <?php if (!$requests): ?>
      <tr><td colspan="7">No stock purchase requests.</td></tr>
    <?php else: foreach ($requests as $row): $sameOperator = $row['paid_by'] !== '' && hash_equals((string)$row['paid_by'], $operator); ?>
      <tr>
        <td><?= esc($row['request_ref']) ?><br><span class="adm-muted"><?= esc($row['requested_at']) ?></span></td>
        <td><a href="/m/admin/stockist-view.php?id=<?= rawurlencode((string)$row['stockist_id']) ?>"><?= esc($row['stockist_name']) ?></a><br><span class="adm-muted"><?= esc($row['member_id']) ?> &middot; <?= esc($row['city']) ?></span></td>
        <td><?php foreach (stockist_purchase_items($db, (string)$row['request_ref']) as $item): ?><?= (int)$item['qty'] ?> &times; <?= esc($item['product_name']) ?><br><?php endforeach; ?></td>
        <td class="r"><?= esc(money_in((float)$row['total_local'], (string)$row['currency'])) ?><br><span class="adm-muted"><?= money($row['total_usd']) ?> at <?= esc(rtrim(rtrim(number_format((float)$row['sales_rate'], 4, '.', ''), '0'), '.')) ?></span></td>
        <td><?= esc($row['payment_method'] === 'paystack' ? 'Paystack' : 'Bank transfer') ?><br><span class="adm-muted">Ref <?= esc($row['payment_reference']) ?></span><?php if ($row['paid_reference'] !== ''): ?><br><span class="adm-muted">Paid <?= esc($row['paid_reference']) ?> (<?= esc($row['paid_by']) ?>)</span><?php endif; ?><?php if ($row['stockist_note'] !== ''): ?><br><span class="adm-muted">Note: <?= esc($row['stockist_note']) ?></span><?php endif; ?></td>
        <td><?= a_pill($row['status']) ?><?php if ($row['fulfilled_by'] !== ''): ?><br><span class="adm-muted">Fulfilled by <?= esc($row['fulfilled_by']) ?></span><?php endif; ?><?php if ($row['decision_note'] !== ''): ?><br><span class="adm-muted"><?= esc($row['decision_note']) ?></span><?php endif; ?></td>
        <td>
          <?php if ($row['status'] === 'requested'): ?>
            <?php if ($canConfirm): ?>
              <form method="post" style="margin-bottom:6px">
                <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="request_ref" value="<?= esc($row['request_ref']) ?>">
                <input name="paid_reference" minlength="4" maxlength="120" placeholder="Bank or Paystack transaction ref" required>
                <button class="abtn ok" name="action" value="confirm_payment">Record payment received</button>
              </form>
            <?php endif; ?>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
              <input type="hidden" name="request_ref" value="<?= esc($row['request_ref']) ?>">
              <input name="note" maxlength="500" placeholder="Reason" required>
              <button class="abtn bad" name="action" value="reject">Reject</button>
            </form>
          <?php elseif ($row['status'] === 'paid'): ?>
            <?php if ($canFulfil): ?>
              <form method="post" style="margin-bottom:6px">
                <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="request_ref" value="<?= esc($row['request_ref']) ?>">
                <button class="abtn ok" name="action" value="fulfil"<?= $sameOperator ? ' disabled' : '' ?>>Fulfill: move stock</button>
                <?php if ($sameOperator): ?><br><span class="adm-muted">Different operator required: you recorded the payment.</span><?php endif; ?>
              </form>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="request_ref" value="<?= esc($row['request_ref']) ?>">
                <input name="note" maxlength="500" placeholder="Reason; refund the payment separately" required>
                <button class="abtn bad" name="action" value="reject">Reject paid request</button>
              </form>
            <?php endif; ?>
          <?php else: ?>&mdash;<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>
<?php admin_foot(); ?>
