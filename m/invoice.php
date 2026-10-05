<?php
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/person_auth.php';
require_once __DIR__.'/admin/inc.php';

$ref = trim((string)($_GET['ref'] ?? ''));
$db = db(); $order = null; $items = [];
if ($ref !== '' && $db) {
  $stmt = $db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1');
  $stmt->bind_param('s', $ref); $stmt->execute();
  $order = $stmt->get_result()->fetch_assoc() ?: null;
}
if (!$order || !invoice_order_allowed($order)) {
  http_response_code(404);
  echo 'Not found.';
  exit;
}
$stmt = $db->prepare('SELECT product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub FROM m_order_items WHERE order_id=? ORDER BY id');
$oid = (int)$order['id']; $stmt->bind_param('i', $oid); $stmt->execute();
$result = $stmt->get_result(); while ($row = $result->fetch_assoc()) $items[] = $row;
$currency = (string)($order['currency'] ?? 'USD');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Invoice <?= esc($order['ref']) ?> - Upward International LLC</title>
<style>
body{font-family:Arial,sans-serif;color:#1d2a23;margin:0;background:#f7f4ec}.page{max-width:860px;margin:28px auto;background:#fff;padding:36px;border:1px solid #e6dcc8}.top{display:flex;justify-content:space-between;gap:24px}.brand{font-size:24px;font-weight:700}.muted{color:#68746c;font-size:13px}.box{border:1px solid #e6dcc8;padding:14px;margin-top:20px}table{width:100%;border-collapse:collapse;margin-top:24px}th,td{padding:10px;border-bottom:1px solid #e6dcc8;text-align:left}th{font-size:12px;text-transform:uppercase;color:#68746c}.r{text-align:right}.total{font-weight:700;font-size:18px}.actions{margin:22px auto;max-width:860px}@media print{body{background:#fff}.page{margin:0;border:0}.actions{display:none}}
</style></head><body>
<div class="actions"><button onclick="window.print()">Print / save invoice</button></div>
<main class="page">
  <div class="top">
    <div><div class="brand">Upward International LLC</div><div class="muted">Printable invoice</div></div>
    <div class="r"><h1 style="margin:0;font-size:24px">Invoice</h1><div class="muted"><?= esc($order['ref']) ?></div><div class="muted"><?= esc($order['created_at']) ?></div></div>
  </div>
  <div class="box">
    <b>Bill to</b><br>
    <?= esc($order['name'] ?: $order['email']) ?><br>
    <?= esc($order['email']) ?><br>
    <?= nl2br(esc($order['address'] ?: '')) ?>
  </div>
  <table>
    <thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Unit</th><th class="r">Line</th></tr></thead>
    <tbody>
    <?php foreach ($items as $item): ?>
      <tr><td><?= esc($item['name']) ?> <span class="muted">#<?= (int)$item['product_id'] ?></span></td><td class="r"><?= (int)$item['qty'] ?></td><td class="r"><?= money_in((float)$item['price'], $currency) ?></td><td class="r"><?= money_in((float)$item['price'] * (int)$item['qty'], $currency) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <table style="max-width:420px;margin-left:auto">
    <tr><td>Subtotal</td><td class="r"><?= money_in((float)$order['subtotal'], $currency) ?></td></tr>
    <?php if ((float)$order['discount'] > 0): ?><tr><td>Discount<?= $order['code'] ? ' ('.esc($order['code']).')' : '' ?></td><td class="r">-<?= money_in((float)$order['discount'], $currency) ?></td></tr><?php endif; ?>
    <tr><td>Shipping</td><td class="r"><?= ((float)$order['shipping'] == 0) ? 'FREE' : money_in((float)$order['shipping'], $currency) ?></td></tr>
    <tr><td>VAT / tax<?= !empty($order['country_code']) ? ' ('.esc($order['country_code']).')' : '' ?></td><td class="r"><?= money_in((float)$order['tax'], $currency) ?></td></tr>
    <tr><td class="total">Total</td><td class="r total"><?= money_in((float)$order['total'], $currency) ?></td></tr>
  </table>
  <div class="box">
    <b>Payment status:</b> <?= esc($order['payment_status']) ?><br>
    <b>Order status:</b> <?= esc($order['status']) ?><br>
    <b>Currency:</b> <?= esc($currency) ?>
  </div>
</main>
</body></html>
