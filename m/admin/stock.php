<?php
require_once __DIR__.'/inc.php';
admin_guard();

$db = db();
$msg = ''; $ok = true;
/* Goods in adds to the stock the website sells from. A stockist is an outside depot partner: they see the stock and its
   movements, and cannot add to it (go-live audit 2026-11-12, #43). */
$canGoods = admin_role_allows(['fulfilment','admin']) || !admin_operator_auth_requested();
$canAdjust = admin_role_allows(['admin','finance']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $msg = 'Session expired. Please retry.'; $ok = false; }
  elseif (!$db) { $msg = 'Database unavailable.'; $ok = false; }
  else {
    try {
      $operator = admin_operator_id() ?: 'legacy-admin';
      if (($_POST['act'] ?? '') === 'receive') {
        if (!$canGoods) throw new RuntimeException('Your role cannot receive stock.');
        stock_receive($db, (int)($_POST['product_id'] ?? 0), (int)($_POST['qty'] ?? 0), (string)($_POST['supplier'] ?? ''), (string)($_POST['batch'] ?? ''), (string)($_POST['expiry'] ?? ''), $operator, (string)($_POST['reference'] ?? ''), (string)($_POST['note'] ?? ''));
        $msg = 'Goods-in stock receipt recorded.';
      } elseif (($_POST['act'] ?? '') === 'adjust') {
        if (!$canAdjust) throw new RuntimeException('Your role cannot adjust stock.');
        stock_adjust($db, (int)($_POST['product_id'] ?? 0), (int)($_POST['delta'] ?? 0), (string)($_POST['reason'] ?? ''), $operator, (string)($_POST['reference'] ?? ''));
        $msg = 'Stock adjustment recorded.';
      }
    } catch (Throwable $error) {
      $msg = $error->getMessage() === 'stock_below_zero' ? 'Stock cannot be adjusted below zero.' : $error->getMessage();
      $ok = false;
    }
  }
}

$products = a_rows("SELECT product_id,product_name,sku,qty FROM eshop_products WHERE product_name<>'' AND product_name<>'aa' ORDER BY product_name");
$low = $db ? stock_low_items($db) : [];
$held = $db ? stock_held_map($db) : [];   /* units set aside for unpaid orders, per product */
$reason = substr(trim((string)($_GET['reason'] ?? '')), 0, 80);
$productId = (int)($_GET['product_id'] ?? 0);
$where = ['1=1']; $types = ''; $params = [];
if ($reason !== '') { $where[] = 'm.reason LIKE ?'; $types .= 's'; $params[] = '%'.$reason.'%'; }
if ($productId > 0) { $where[] = 'm.product_id=?'; $types .= 'i'; $params[] = $productId; }
$movements = [];
if ($db) $movements = reports_rows($db, 'SELECT m.created_at,m.product_id,p.product_name,m.delta,m.qty_after,m.reason,m.reference,m.supplier,m.batch,m.expiry,m.operator FROM m_stock_movements m LEFT JOIN eshop_products p ON p.product_id=m.product_id WHERE '.implode(' AND ', $where).' ORDER BY m.id DESC LIMIT 200', $types, $params);

admin_head('Stock','stock');
admin_pagehead('Stock','Receive goods, record controlled adjustments, and review movement history.');
if ($msg) echo '<div class="auth-alert'.($ok?' adm-ok':'').'">'.esc($msg).'</div>';
?>
<div class="adm-cols">
  <div class="adm-panel">
    <h2 class="adm-panel-h">Goods in</h2>
    <?php if ($canGoods): ?>
    <form method="post" style="display:grid;gap:.7rem">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="receive">
      <select name="product_id" required><option value="">Product</option><?php foreach ($products as $p): ?><option value="<?= (int)$p['product_id'] ?>"><?= esc($p['product_name'].' (#'.$p['product_id'].')') ?></option><?php endforeach; ?></select>
      <input type="number" name="qty" min="1" step="1" placeholder="Quantity" required>
      <input type="text" name="supplier" placeholder="Supplier">
      <input type="text" name="batch" placeholder="Batch">
      <input type="date" name="expiry" placeholder="Expiry">
      <input type="text" name="reference" placeholder="Reference">
      <input type="text" name="note" placeholder="Note">
      <button class="btn btn-teal" type="submit">Record goods in</button>
    </form>
    <?php else: ?><p class="adm-empty">Your role cannot receive stock.</p><?php endif; ?>
  </div>
  <div class="adm-panel">
    <h2 class="adm-panel-h">Adjustment</h2>
    <?php if ($canAdjust): ?>
    <form method="post" style="display:grid;gap:.7rem">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="adjust">
      <select name="product_id" required><option value="">Product</option><?php foreach ($products as $p): ?><option value="<?= (int)$p['product_id'] ?>"><?= esc($p['product_name'].' (#'.$p['product_id'].')') ?></option><?php endforeach; ?></select>
      <input type="number" name="delta" step="1" placeholder="+/- quantity" required>
      <input type="text" name="reason" placeholder="Required reason" required>
      <input type="text" name="reference" placeholder="Reference">
      <button class="btn btn-teal" type="submit">Record adjustment</button>
    </form>
    <?php else: ?><p class="adm-empty">Admin or finance role required for adjustments.</p><?php endif; ?>
  </div>
</div>

<div class="adm-panel" style="margin-top:1.4rem">
  <h2 class="adm-panel-h">Stock now</h2>
  <p class="adm-muted" style="margin:0 0 .6rem">On hand is the unsold stock on the shelf. Held is set aside for checkouts and bank-transfer orders that are not paid yet: it comes back when a hold is released and leaves for good when the order is paid. Available is what the site can sell right now (on hand less held).</p>
  <table class="adm-table" data-stock="now"><thead><tr><th>Product</th><th>SKU</th><th class="r">On hand</th><th class="r">Held for unpaid orders</th><th class="r">Available to sell</th></tr></thead><tbody>
  <?php if (!$products): ?><tr><td colspan="5" class="adm-empty">No products.</td></tr><?php else: foreach ($products as $p): $heldUnits = (int)($held[(int)$p['product_id']] ?? 0); ?>
    <tr><td><?= esc($p['product_name']) ?> <span class="adm-muted">#<?= (int)$p['product_id'] ?></span></td><td><?= esc($p['sku'] ?? '') ?></td><td class="r"><?= number_format((int)$p['qty'] + $heldUnits) ?></td><td class="r"><?= number_format($heldUnits) ?></td><td class="r"><?= number_format((int)$p['qty']) ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>

<div class="adm-panel" style="margin-top:1.4rem">
  <h2 class="adm-panel-h">Low stock</h2>
  <table class="adm-table"><thead><tr><th>Product</th><th>SKU</th><th class="r">Available</th><th class="r">Threshold</th></tr></thead><tbody>
  <?php if (!$low): ?><tr><td colspan="4" class="adm-empty">No low-stock items.</td></tr><?php else: foreach ($low as $item): ?>
    <tr><td><?= esc($item['product_name']) ?> <span class="adm-muted">#<?= (int)$item['product_id'] ?></span></td><td><?= esc($item['sku'] ?? '') ?></td><td class="r"><?= (int)$item['qty'] ?></td><td class="r"><?= (int)$item['threshold'] ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>

<div class="adm-panel" style="margin-top:1.4rem">
  <h2 class="adm-panel-h">Movement history</h2>
  <form method="get" class="asearch" style="max-width:none;flex-wrap:wrap">
    <select name="product_id"><option value="0">All products</option><?php foreach ($products as $p): ?><option value="<?= (int)$p['product_id'] ?>"<?= $productId===(int)$p['product_id']?' selected':'' ?>><?= esc($p['product_name']) ?></option><?php endforeach; ?></select>
    <input type="text" name="reason" value="<?= esc($reason) ?>" placeholder="Reason contains">
    <button class="btn btn-teal" type="submit">Filter</button>
  </form>
  <table class="adm-table"><thead><tr><th>When</th><th>Product</th><th class="r">Delta</th><th class="r">After</th><th>Reason</th><th>Reference</th><th>Supplier</th><th>Batch</th><th>Expiry</th><th>Operator</th></tr></thead><tbody>
  <?php if (!$movements): ?><tr><td colspan="10" class="adm-empty">No stock movements.</td></tr><?php else: foreach ($movements as $m): ?>
    <tr><td><?= esc($m['created_at']) ?></td><td><?= esc(($m['product_name'] ?: 'Product').' #'.$m['product_id']) ?></td><td class="r"><?= (int)$m['delta'] ?></td><td class="r"><?= (int)$m['qty_after'] ?></td><td><?= esc($m['reason']) ?></td><td><?= esc($m['reference']) ?></td><td><?= esc($m['supplier']) ?></td><td><?= esc($m['batch']) ?></td><td><?= esc($m['expiry']) ?></td><td><?= esc($m['operator']) ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>
<?php admin_foot(); ?>
