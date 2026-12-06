<?php
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/operations_control.php';

if (!admin_role_allows(['fulfilment', 'stockist', 'admin'])) {
    http_response_code(403);
    exit('Fulfillment, stockist, or admin role required.');
}
$db = db();
$operator = admin_operator_id();
$role = admin_operator_role();
$scope = $role === 'stockist'
    ? admin_operator_warehouse_scope()
    : substr(trim((string)($_POST['warehouse_scope'] ?? $_GET['warehouse_scope'] ?? '')), 0, 80);
/* A stockist is an outside depot partner: this page shows them, and lets them work on, only the orders already routed
   to their own depot. Routing an order to a depot is a fulfilment or admin step (go-live audit 2026-11-12, #43). */
$depotOnly = $role === 'stockist';
if ($depotOnly && $scope === '') { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('No depot is set for this stockist sign-in. An admin sets it in Admin > Admin users.'); }
$actions = ['assign','pick','pack','label','ship','out','deliver','return','issue_pickup','redeem_pickup'];
$actionNames = ['out' => 'Out for delivery'];
$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please retry.';
    } else {
        $orderRef = strtoupper(trim((string)($_POST['order_ref'] ?? '')));
        $act = (string)($_POST['act'] ?? '');
        /* An order the buyer collects from a stockist is handed over in the stockist panel against
           the buyer's code, which also records the stockist for the delivery fee. Warehouse steps
           would skip both, so only re-assigning it to a warehouse is allowed here. */
        $location = '';
        $lookup = $db->prepare('SELECT fulfillment_location FROM m_orders WHERE ref=? LIMIT 1');
        if ($lookup) {
            $lookup->bind_param('s', $orderRef);
            $lookup->execute();
            $location = (string)($lookup->get_result()->fetch_row()[0] ?? '');
        }
        if (!in_array($act, $actions, true)) {
            $result = ['ok' => false, 'message' => 'Choose a valid action.'];
        } elseif (!admin_order_in_scope($db, $orderRef)) {
            $result = ['ok' => false, 'message' => 'Order not found.'];   /* a country outside this operator's limit */
        } elseif ($depotOnly && !hash_equals($scope, $location)) {
            $result = ['ok' => false, 'message' => 'This order is not routed to your depot. A fulfillment or admin operator routes orders to a depot.'];
        } elseif (str_starts_with($location, 'stockist:') && $act !== 'assign') {
            $result = ['ok' => false, 'message' => 'This order is collected from a stockist. The stockist hands it over in the stockist panel with the buyer\'s code.'];
        } elseif ($act === 'issue_pickup') {
            $result = pickup_issue($db, $orderRef, $operator, $scope);
        } elseif ($act === 'redeem_pickup') {
            $result = pickup_redeem($db, $orderRef, (string)($_POST['pickup_code'] ?? ''), $operator, $scope);
        } else {
            $result = fulfillment_stage_action($db, $orderRef, $act, $operator, $scope, $_POST);
        }
        if ($result['ok']) $msg = $result['message']; else $error = $result['message'];
    }
}

$sql = 'SELECT ref,email,status,payment_status,fulfillment_location,fulfillment_stage,carrier,tracking_number,created_at FROM m_orders';
$rows = [];
if ($scope !== '') {
    /* fulfilment and admin see the chosen warehouse's orders and the ones not routed yet; a stockist sees its own depot's */
    $stmt = $db->prepare($sql.($depotOnly ? ' WHERE fulfillment_location=?' : " WHERE (fulfillment_location=? OR fulfillment_location='')").' AND '.admin_country_scope_sql('country_code').' ORDER BY id DESC LIMIT 200');
    if ($stmt) {
        $stmt->bind_param('s', $scope);
        if ($stmt->execute()) $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
} else {
    $rows = a_rows($sql.' WHERE '.admin_country_scope_sql('country_code').' ORDER BY id DESC LIMIT 200');
}

admin_head('Warehouse', 'warehouse');
admin_pagehead('Warehouse control', 'Sequential pick, pack, label, ship, deliver, return, and one-time pickup redemption with a warehouse-scoped audit trail.');
if ($msg) echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-panel">
  <form method="post" style="display:grid;grid-template-columns:1.2fr 1fr 1fr 1fr 1fr auto;gap:.5rem;align-items:end">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <label class="field"><span>Order</span><input name="order_ref" required></label>
    <label class="field"><span>Warehouse</span><input name="warehouse_scope" value="<?= esc($scope) ?>" <?= $role === 'stockist' ? 'readonly' : '' ?> required></label>
    <label class="field"><span>Carrier</span><input name="carrier"></label>
    <label class="field"><span>Tracking</span><input name="tracking_number"></label>
    <label class="field"><span>Pickup code</span><input name="pickup_code"></label>
    <label class="field"><span>Action</span>
      <select name="act"><?php foreach ($actions as $a) echo '<option value="'.esc($a).'">'.esc($actionNames[$a] ?? ucwords(str_replace('_', ' ', $a))).'</option>'; ?></select>
    </label>
    <button class="btn btn-teal">Record</button>
  </form>
</div>
<?php
/* one click prints a label for every paid order packed or waiting for its label in this list */
$labelRefs = [];
foreach ($rows as $row) {
    if (in_array((string)$row['payment_status'], ['captured', 'partially_refunded'], true) && !str_starts_with((string)$row['fulfillment_location'], 'stockist:')
        && in_array(fulfillment_effective_stage((string)$row['fulfillment_stage'], (string)$row['status']), ['packed', 'label_created'], true)) $labelRefs[] = (string)$row['ref'];
}
$labelRefs = array_slice($labelRefs, 0, 50);
if ($labelRefs): ?>
<p style="margin:0 0 1rem"><a class="btn btn-teal" href="/m/admin/label.php?refs=<?= esc(rawurlencode(implode(',', $labelRefs))) ?>" target="_blank" rel="noopener">Print labels for <?= count($labelRefs) ?> packed order<?= count($labelRefs) === 1 ? '' : 's' ?></a></p>
<?php endif; ?>
<div class="adm-panel">
  <table class="adm-table">
    <tr><th>Order</th><th>Payment</th><th>Warehouse</th><th>Stage</th><th>Shipment</th><th>Label</th></tr>
    <?php foreach ($rows as $row): $location = (string)$row['fulfillment_location']; ?>
      <tr>
        <td><a class="adm-link" href="/m/admin/orders.php?id=<?= rawurlencode($row['ref']) ?>"><?= esc($row['ref']) ?></a><br><span class="adm-muted"><?= esc($row['email']) ?></span></td>
        <td><?= a_pill($row['payment_status']) ?></td>
        <td>
          <?php if (str_starts_with($location, 'stockist:')): ?>
            <a class="adm-link" href="/m/admin/stockist-view.php?id=<?= rawurlencode(substr($location, 9)) ?>"><?= esc($location) ?></a><br><span class="adm-muted">Buyer collects from the stockist</span>
          <?php else: ?>
            <?= esc($location ?: 'Unassigned') ?>
          <?php endif; ?>
        </td>
        <td><?= a_pill(fulfillment_effective_stage((string)$row['fulfillment_stage'], (string)$row['status'])) ?></td><?php /* an order shipped or delivered from the Orders page shows as that here too */ ?>
        <td><?= esc(trim($row['carrier'].' '.$row['tracking_number'])) ?></td>
        <td><?php if (in_array((string)$row['payment_status'], ['captured', 'partially_refunded'], true) && !str_starts_with($location, 'stockist:') && in_array((string)$row['status'], ['paid', 'processing', 'shipped', 'out_for_delivery'], true)): ?><a class="adm-link" href="/m/admin/label.php?ref=<?= rawurlencode($row['ref']) ?>" target="_blank" rel="noopener">Print</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_foot();
