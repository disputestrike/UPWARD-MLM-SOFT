<?php
declare(strict_types=1);
require_once __DIR__.'/_guard.php';

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } else {
        $buyer = [
            'name' => (string)($_POST['buyer_name'] ?? ''),
            'phone' => (string)($_POST['buyer_phone'] ?? ''),
            'email' => (string)($_POST['buyer_email'] ?? ''),
            'member_id' => (string)($_POST['buyer_member_id'] ?? ''),
        ];
        $quantities = is_array($_POST['qty'] ?? null) ? $_POST['qty'] : [];
        [$ok, $result] = stockist_counter_sale($db, $stockistId, $buyer, $quantities, $actor);
        if ($ok) $message = 'Sale '.$result.' recorded and taken from your stock.'; else $error = $result;
    }
}

$country = stockist_country($stockist);
$lines = [];
foreach (stockist_inventory($db, $stockistId) as $row) {
    if ((int)$row['qty'] <= 0) continue;
    $product = stockist_product($db, (int)$row['product_id']);
    $retail = ($product && $country) ? stockist_unit_price($product, $country, 'retail') : null;
    $member = ($product && $country) ? stockist_unit_price($product, $country, 'member_placed') : null;
    $lines[] = ['row' => $row, 'retail' => $retail, 'member' => $member];
}
$sales = array_slice(stockist_report_rows($db, $stockistId, 'sales', date('Y-m-d', strtotime('-90 days')), date('Y-m-d')), 0, 40);

$PTITLE = 'Counter sales';
$ACTIVE = 'business';
require_once __DIR__.'/../inc/header.php';
?>
<main class="biz"><div class="wrap">
<?php stockist_panel_top($stockist, 'sales.php', 'Counter sales', 'Record a walk-in sale from your stock. A Brand Partner who gives their ID pays the member price; everyone else pays retail.', $message, $error); ?>
<div class="biz-panels">
  <section class="biz-panel">
    <h2>New sale</h2>
    <?php if (!$lines): ?>
      <p class="biz-empty">You have no stock to sell.</p>
    <?php else: ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <div class="field"><label>Buyer name</label><input name="buyer_name" maxlength="190" required></div>
        <div class="field"><label>Buyer phone (optional)</label><input name="buyer_phone" maxlength="60"></div>
        <div class="field"><label>Buyer email (optional)</label><input type="email" name="buyer_email" maxlength="190"></div>
        <div class="field"><label>Brand Partner ID (only if the buyer is a Brand Partner)</label><input name="buyer_member_id" maxlength="110"></div>
        <table class="biz-table">
          <tr><th>Product</th><th class="biz-r">Retail</th><th class="biz-r">Member</th><th class="biz-r">Units</th></tr>
          <?php foreach ($lines as $line): $row = $line['row']; ?>
            <tr>
              <td><?= esc($row['product_name'] ?: 'Product #'.$row['product_id']) ?><br><small><?= number_format((int)$row['qty']) ?> on hand</small></td>
              <td class="biz-r"><?= $line['retail'] ? esc(money_in((float)$line['retail']['local'], $line['retail']['currency'])) : '&mdash;' ?></td>
              <td class="biz-r"><?= $line['member'] ? esc(money_in((float)$line['member']['local'], $line['member']['currency'])) : '&mdash;' ?></td>
              <td class="biz-r"><input type="number" name="qty[<?= (int)$row['product_id'] ?>]" min="0" max="<?= (int)$row['qty'] ?>" step="1" value="0" style="max-width:6rem"></td>
            </tr>
          <?php endforeach; ?>
        </table>
        <button class="btn btn-teal" style="margin-top:12px">Record sale</button>
      </form>
      <p class="biz-empty" style="margin-top:10px">Counter sales are kept in your stockist records. They do not create an online order or PV.</p>
    <?php endif; ?>
  </section>
  <section class="biz-panel">
    <h2>Recent sales</h2>
    <table class="biz-table">
      <tr><th>Sale</th><th>Buyer</th><th class="biz-r">Total</th></tr>
      <?php if (!$sales): ?>
        <tr><td colspan="3" class="biz-empty">No counter sales in the last 90 days.</td></tr>
      <?php else: foreach ($sales as $sale): ?>
        <tr>
          <td><?= esc($sale['sale_ref']) ?><br><small><?= esc($sale['date']) ?></small></td>
          <td><?= esc($sale['buyer_name']) ?><?php if ($sale['buyer_member_id'] !== ''): ?><br><small>Brand Partner <?= esc($sale['buyer_member_id']) ?></small><?php endif; ?></td>
          <td class="biz-r"><?= esc(money_in((float)$sale['total_local'], (string)$sale['currency'])) ?><br><small><?= (int)$sale['units'] ?> units</small></td>
        </tr>
      <?php endforeach; endif; ?>
    </table>
  </section>
</div>
</div></main>
<?php require_once __DIR__.'/../inc/footer.php'; ?>
