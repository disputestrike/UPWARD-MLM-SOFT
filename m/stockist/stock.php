<?php
declare(strict_types=1);
require_once __DIR__.'/_guard.php';

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } else {
        [$ok, $result] = stockist_damage_writeoff($db, $stockistId, (int)($_POST['product_id'] ?? 0), (int)($_POST['qty'] ?? 0), (string)($_POST['reason'] ?? ''), $actor);
        if ($ok) $message = 'Write-off '.$result.' recorded.'; else $error = $result;
    }
}

$inventory = stockist_inventory($db, $stockistId);
$inStock = array_filter($inventory, static fn(array $row): bool => (int)$row['qty'] > 0);
$movements = array_slice(stockist_report_rows($db, $stockistId, 'movements', date('Y-m-d', strtotime('-90 days')), date('Y-m-d')), 0, 60);
$reasons = ['purchase' => 'Bought from Upward', 'handover' => 'Order handed over', 'sale' => 'Counter sale', 'transfer_in' => 'Transfer in', 'transfer_out' => 'Transfer out', 'damage' => 'Damage write-off', 'adjust' => 'Admin adjustment'];

$PTITLE = 'Stockist stock';
$ACTIVE = 'business';
require_once __DIR__.'/../inc/header.php';
?>
<main class="biz"><div class="wrap">
<?php stockist_panel_top($stockist, 'stock.php', 'Stock on hand', 'What you hold now, and every change to it.', $message, $error); ?>
<div class="biz-panels">
  <section class="biz-panel">
    <h2>On hand</h2>
    <table class="biz-table">
      <tr><th>Product</th><th>SKU</th><th class="biz-r">Units</th></tr>
      <?php if (!$inventory): ?>
        <tr><td colspan="3" class="biz-empty">No stock yet. Buy stock from Upward to start.</td></tr>
      <?php else: foreach ($inventory as $row): ?>
        <tr><td><?= esc($row['product_name'] ?: 'Product #'.$row['product_id']) ?></td><td><?= esc($row['sku']) ?></td><td class="biz-r"><?= number_format((int)$row['qty']) ?></td></tr>
      <?php endforeach; endif; ?>
    </table>
  </section>
  <section class="biz-panel">
    <h2>Write off damaged stock</h2>
    <?php if (!$inStock): ?>
      <p class="biz-empty">Nothing on hand to write off.</p>
    <?php else: ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <div class="field"><label>Product</label><select name="product_id"><?php foreach ($inStock as $row): ?><option value="<?= (int)$row['product_id'] ?>"><?= esc(($row['product_name'] ?: 'Product #'.$row['product_id']).' ('.(int)$row['qty'].' on hand)') ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Units</label><input type="number" name="qty" min="1" step="1" required></div>
        <div class="field"><label>What happened</label><input name="reason" maxlength="255" minlength="3" placeholder="For example: 2 bottles broken in delivery" required></div>
        <button class="btn btn-teal">Record write-off</button>
      </form>
      <p class="biz-empty" style="margin-top:10px">Write-offs reduce your stock and are kept on record with your reason.</p>
    <?php endif; ?>
  </section>
</div>
<section class="biz-panel" style="margin-top:18px">
  <h2>Changes in the last 90 days</h2>
  <table class="biz-table">
    <tr><th>Date</th><th>Product</th><th>Change</th><th class="biz-r">After</th><th>Reference</th></tr>
    <?php if (!$movements): ?>
      <tr><td colspan="5" class="biz-empty">No changes yet.</td></tr>
    <?php else: foreach ($movements as $row): ?>
      <tr>
        <td><?= esc($row['date']) ?></td>
        <td><?= esc($row['product'] ?: 'Product #'.$row['product_id']) ?></td>
        <td><?= esc(($row['change_units'] > 0 ? '+' : '').$row['change_units']) ?> <small><?= esc($reasons[$row['reason']] ?? $row['reason']) ?></small><?php if ($row['note'] !== ''): ?><br><small><?= esc($row['note']) ?></small><?php endif; ?></td>
        <td class="biz-r"><?= number_format((int)$row['units_after']) ?></td>
        <td><small><?= esc($row['reference']) ?></small></td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</section>
</div></main>
<?php require_once __DIR__.'/../inc/footer.php'; ?>
