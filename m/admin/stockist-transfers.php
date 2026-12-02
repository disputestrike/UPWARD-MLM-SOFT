<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/stockists.php';

if (!admin_role_allows(['fulfilment', 'admin'])) {
    http_response_code(403);
    exit('A named fulfillment or admin operator is required.');
}
$db = db();
$operator = admin_operator_id();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } else {
        [$ok, $result] = stockist_transfer_decide($db, (string)($_POST['transfer_ref'] ?? ''), (string)($_POST['decision'] ?? ''), $operator, (string)($_POST['note'] ?? ''));
        if ($ok) $message = $result; else $error = $result;
    }
}

$statuses = ['requested' => 'Waiting for approval', 'approved' => 'Approved', 'rejected' => 'Rejected'];
$status = (string)($_GET['status'] ?? 'requested');
if (!isset($statuses[$status])) $status = '';
$transfers = stockist_transfers($db, '', $status, 300);

admin_head('Stockist transfers', 'stockist-transfers');
admin_pagehead('Stockist transfers', 'Stock moving between stockists in the same country. Approval moves the stock in one step, and is refused if the sender no longer has enough.');
if ($message) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dpanel">
  <form class="asearch" method="get">
    <select name="status"><option value="all">All transfers</option><?php foreach ($statuses as $key => $label): ?><option value="<?= esc($key) ?>"<?= $status === $key ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select>
    <button class="btn btn-teal">Filter</button>
  </form>
  <table class="dtable">
    <tr><th>Transfer</th><th>From</th><th>To</th><th>Product</th><th class="r">Units</th><th>Status</th><th>Decision</th></tr>
    <?php if (!$transfers): ?>
      <tr><td colspan="7">No transfers.</td></tr>
    <?php else: foreach ($transfers as $row): ?>
      <tr>
        <td><?= esc($row['transfer_ref']) ?><br><span class="adm-muted"><?= esc($row['requested_at']) ?></span><?php if ($row['note'] !== ''): ?><br><span class="adm-muted"><?= esc($row['note']) ?></span><?php endif; ?></td>
        <td><a href="/m/admin/stockist-view.php?id=<?= rawurlencode((string)$row['from_stockist_id']) ?>"><?= esc($row['from_name'] ?: $row['from_stockist_id']) ?></a><br><span class="adm-muted"><?= esc($row['from_city']) ?> &middot; <?= number_format(stockist_on_hand($db, (string)$row['from_stockist_id'], (int)$row['product_id'])) ?> on hand</span></td>
        <td><a href="/m/admin/stockist-view.php?id=<?= rawurlencode((string)$row['to_stockist_id']) ?>"><?= esc($row['to_name'] ?: $row['to_stockist_id']) ?></a><br><span class="adm-muted"><?= esc($row['to_city']) ?></span></td>
        <td><?= esc($row['product_name'] ?: 'Product #'.$row['product_id']) ?></td>
        <td class="r"><?= number_format((int)$row['qty']) ?></td>
        <td><?= a_pill($row['status']) ?><?php if ($row['decided_by'] !== ''): ?><br><span class="adm-muted"><?= esc($row['decided_by']) ?></span><?php endif; ?><?php if ($row['decision_note'] !== ''): ?><br><span class="adm-muted"><?= esc($row['decision_note']) ?></span><?php endif; ?></td>
        <td>
          <?php if ($row['status'] === 'requested'): ?>
            <form method="post" style="display:flex;gap:6px;flex-wrap:wrap">
              <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
              <input type="hidden" name="transfer_ref" value="<?= esc($row['transfer_ref']) ?>">
              <input name="note" maxlength="500" placeholder="Note (needed to reject)">
              <button class="abtn ok" name="decision" value="approve">Approve</button>
              <button class="abtn bad" name="decision" value="reject">Reject</button>
            </form>
          <?php else: ?>&mdash;<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>
<?php admin_foot(); ?>
