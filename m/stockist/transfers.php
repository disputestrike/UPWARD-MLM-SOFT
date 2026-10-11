<?php
declare(strict_types=1);
require_once __DIR__.'/_guard.php';

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } else {
        [$ok, $result] = stockist_transfer_request(
            $db,
            $stockistId,
            (string)($_POST['to_stockist_id'] ?? ''),
            (int)($_POST['product_id'] ?? 0),
            (int)($_POST['qty'] ?? 0),
            $actor,
            (string)($_POST['note'] ?? '')
        );
        if ($ok) $message = 'Transfer request '.$result.' sent to Upward for approval. Your stock moves only once it is approved.'; else $error = $result;
    }
}

$receivers = array_values(array_filter(
    stockist_list($db, 'active', (string)$stockist['country_code']),
    static fn(array $row): bool => (string)$row['stockist_id'] !== $stockistId
));
$inStock = array_filter(stockist_inventory($db, $stockistId), static fn(array $row): bool => (int)$row['qty'] > 0);
$transfers = stockist_transfers($db, $stockistId, '', 60);

$PTITLE = 'Stockist transfers';
$ACTIVE = 'business';
require_once __DIR__.'/../inc/header.php';
?>
<main class="biz"><div class="wrap">
<?php stockist_panel_top($stockist, 'transfers.php', 'Transfers', 'Send stock to another stockist in your country. Upward approves each transfer before any stock moves.', $message, $error); ?>
<div class="biz-panels">
  <section class="biz-panel">
    <h2>Request a transfer</h2>
    <?php if (!$receivers): ?>
      <p class="biz-empty">There is no other active stockist in your country.</p>
    <?php elseif (!$inStock): ?>
      <p class="biz-empty">You have no stock to transfer.</p>
    <?php else: ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <div class="field"><label>Send to</label><select name="to_stockist_id"><?php foreach ($receivers as $row): ?><option value="<?= esc($row['stockist_id']) ?>"><?= esc($row['name'].', '.$row['city']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Product</label><select name="product_id"><?php foreach ($inStock as $row): ?><option value="<?= (int)$row['product_id'] ?>"><?= esc(($row['product_name'] ?: 'Product #'.$row['product_id']).' ('.(int)$row['qty'].' on hand)') ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Units</label><input type="number" name="qty" min="1" step="1" required></div>
        <div class="field"><label>Note (optional)</label><input name="note" maxlength="500"></div>
        <button class="btn btn-teal">Request transfer</button>
      </form>
    <?php endif; ?>
  </section>
  <section class="biz-panel">
    <h2>Transfer history</h2>
    <table class="biz-table">
      <tr><th>Transfer</th><th>Product</th><th>Status</th></tr>
      <?php if (!$transfers): ?>
        <tr><td colspan="3" class="biz-empty">No transfers yet.</td></tr>
      <?php else: foreach ($transfers as $row): $outgoing = (string)$row['from_stockist_id'] === $stockistId; ?>
        <tr>
          <td><?= esc($row['transfer_ref']) ?><br><small><?= $outgoing ? 'To '.esc($row['to_name']) : 'From '.esc($row['from_name']) ?></small></td>
          <td><?= (int)$row['qty'] ?> &times; <?= esc($row['product_name'] ?: 'Product #'.$row['product_id']) ?></td>
          <td><span class="biz-pill"><?= esc($row['status']) ?></span><?php if ($row['decision_note'] !== ''): ?><br><small><?= esc($row['decision_note']) ?></small><?php endif; ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </table>
  </section>
</div>
</div></main>
<?php require_once __DIR__.'/../inc/footer.php'; ?>
