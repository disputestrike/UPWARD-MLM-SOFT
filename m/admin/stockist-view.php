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
$canAdjust = admin_role_allows(['fulfilment', 'admin']);
$stockistId = (string)($_GET['id'] ?? $_POST['stockist_id'] ?? '');
$stockist = stockist_get($db, $stockistId);
if (!$stockist) {
    http_response_code(404);
    exit('Stockist not found.');
}

$kinds = stockist_report_kinds();
$kind = (string)($_GET['report'] ?? 'movements');
if (!isset($kinds[$kind])) $kind = 'movements';
$from = (string)($_GET['from'] ?? date('Y-m-01'));
$to = (string)($_GET['to'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');
if (($_GET['csv'] ?? '') === '1') {
    stockist_csv_send('stockist-'.$stockistId.'-'.$kind.'-'.$from.'-'.$to.'.csv', stockist_report_rows($db, $stockistId, $kind, $from, $to));
}

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $productId = (int)($_POST['product_id'] ?? 0);
    $reason = (string)($_POST['reason'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } elseif (!$canAdjust) {
        $error = 'A fulfillment or admin operator changes stockist stock.';
    } elseif ($action === 'adjust') {
        [$ok, $result] = stockist_adjust($db, $stockistId, $productId, (int)($_POST['delta'] ?? 0), $reason, $operator);
        if ($ok) $message = 'Adjustment '.$result.' recorded.'; else $error = $result;
    } elseif ($action === 'damage') {
        [$ok, $result] = stockist_damage_writeoff($db, $stockistId, $productId, (int)($_POST['qty'] ?? 0), $reason, $operator);
        if ($ok) $message = 'Write-off '.$result.' recorded.'; else $error = $result;
    } else {
        $error = 'Choose a valid action.';
    }
}

$inventory = stockist_inventory($db, $stockistId);
$catalogue = a_rows("SELECT product_id,product_name FROM eshop_products WHERE status<>'0' ORDER BY product_name");
$rows = stockist_report_rows($db, $stockistId, $kind, $from, $to);
$csvUrl = '/m/admin/stockist-view.php?'.http_build_query(['id' => $stockistId, 'report' => $kind, 'from' => $from, 'to' => $to, 'csv' => '1']);

admin_head('Stockist '.$stockist['name'], 'stockists');
admin_pagehead($stockist['name'], $stockist['stockist_id'].' · Brand Partner '.$stockist['member_id'].' · '.$stockist['city'].', '.$stockist['country_code']);
if ($message) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dgrid">
  <div class="dstat"><div class="dlab">Status</div><div class="dval" style="font-size:1.2rem"><?= a_pill($stockist['status']) ?></div></div>
  <div class="dstat"><div class="dlab">Units on hand</div><div class="dval"><?= number_format(array_sum(array_map(static fn(array $row): int => (int)$row['qty'], $inventory))) ?></div></div>
  <div class="dstat"><div class="dlab">Contact</div><div class="dsub"><?= esc($stockist['phone']) ?><br><?= esc($stockist['email']) ?></div></div>
  <div class="dstat"><div class="dlab">Pickup address</div><div class="dsub"><?= esc($stockist['address']) ?><br><?= esc(trim($stockist['city'].', '.$stockist['state'], ', ')) ?></div></div>
</div>

<div class="dcols">
  <section class="dpanel">
    <h3>Stock on hand</h3>
    <table class="dtable">
      <tr><th>Product</th><th>SKU</th><th class="r">Units</th></tr>
      <?php if (!$inventory): ?>
        <tr><td colspan="3">No stock.</td></tr>
      <?php else: foreach ($inventory as $row): ?>
        <tr><td><?= esc($row['product_name'] ?: 'Product #'.$row['product_id']) ?></td><td><?= esc($row['sku']) ?></td><td class="r"><?= number_format((int)$row['qty']) ?></td></tr>
      <?php endforeach; endif; ?>
    </table>
  </section>
  <section class="dpanel">
    <h3>Correct the count or write off damage</h3>
    <?php if (!$canAdjust): ?>
      <p class="adm-muted">A fulfillment or admin operator can change stockist stock.</p>
    <?php else: ?>
      <form method="post" style="margin-bottom:14px">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <input type="hidden" name="stockist_id" value="<?= esc($stockistId) ?>">
        <input type="hidden" name="action" value="adjust">
        <label>Product</label><select name="product_id"><?php foreach ($catalogue as $product): ?><option value="<?= (int)$product['product_id'] ?>"><?= esc($product['product_name']) ?></option><?php endforeach; ?></select>
        <label>Change in units (for example 6 or -2)</label><input type="number" name="delta" step="1" required>
        <label>Reason</label><input name="reason" maxlength="255" minlength="3" placeholder="For example: stock take 5 Oct, 2 found" required>
        <button class="btn btn-out">Record adjustment</button>
      </form>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <input type="hidden" name="stockist_id" value="<?= esc($stockistId) ?>">
        <input type="hidden" name="action" value="damage">
        <label>Product</label><select name="product_id"><?php foreach ($inventory as $row): if ((int)$row['qty'] <= 0) continue; ?><option value="<?= (int)$row['product_id'] ?>"><?= esc(($row['product_name'] ?: 'Product #'.$row['product_id']).' ('.(int)$row['qty'].' on hand)') ?></option><?php endforeach; ?></select>
        <label>Units damaged</label><input type="number" name="qty" min="1" step="1" required>
        <label>What happened</label><input name="reason" maxlength="255" minlength="3" required>
        <button class="btn btn-out">Record write-off</button>
      </form>
      <p class="adm-muted">Stock can never go below zero. Every change is kept with your name and reason.</p>
    <?php endif; ?>
  </section>
</div>

<div class="dpanel" style="margin-top:18px">
  <h3>Reports</h3>
  <form class="asearch" method="get" style="max-width:none;flex-wrap:wrap">
    <input type="hidden" name="id" value="<?= esc($stockistId) ?>">
    <select name="report"><?php foreach ($kinds as $key => $label): ?><option value="<?= esc($key) ?>"<?= $key === $kind ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select>
    <input type="date" name="from" value="<?= esc($from) ?>" style="flex:0">
    <input type="date" name="to" value="<?= esc($to) ?>" style="flex:0">
    <button class="btn btn-teal">Show</button>
    <a class="btn btn-out" href="<?= esc($csvUrl) ?>">Download CSV</a>
  </form>
  <div style="overflow-x:auto">
    <table class="dtable">
      <?php if (!$rows): ?>
        <tr><td>Nothing for these dates.</td></tr>
      <?php else: ?>
        <tr><?php foreach (array_keys($rows[0]) as $heading): ?><th><?= esc(str_replace('_', ' ', (string)$heading)) ?></th><?php endforeach; ?></tr>
        <?php foreach ($rows as $row): ?>
          <tr><?php foreach ($row as $value): ?><td><?= esc((string)$value) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </table>
  </div>
</div>
<p style="margin-top:14px"><a class="adm-link" href="/m/admin/stockists.php">&larr; All stockists</a></p>
<?php admin_foot(); ?>
