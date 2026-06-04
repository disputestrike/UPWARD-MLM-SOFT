<?php
/* Admin products — catalog / pricing / SKU editor.
   List eshop_products; ?id= edit form -> POST (csrf) UPDATE name, price, sku, description. */
require_once __DIR__.'/inc.php';
admin_guard();

$id   = (int)($_GET['id'] ?? 0);
$msg  = '';
$msgClass = 'ok';

/* -------- handle save -------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pid = (int)($_POST['product_id'] ?? 0);
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $msg = 'Session expired — please try saving again.'; $msgClass = 'bad';
  } elseif ($pid > 0) {
    $name = trim($_POST['product_name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $sku  = trim($_POST['sku'] ?? '');
    $desc = (string)($_POST['description'] ?? '');
    $l = db();
    $st = mysqli_prepare($l, "UPDATE eshop_products SET product_name=?, price=?, sku=?, description=? WHERE product_id=?");
    mysqli_stmt_bind_param($st, 'sdssi', $name, $price, $sku, $desc, $pid);
    if (mysqli_stmt_execute($st)) { $msg = 'Saved.'; }
    else { $msg = 'Could not save — please try again.'; $msgClass = 'bad'; }
    $id = $pid; /* stay on the edit screen */
  }
}

admin_head('Products', 'products');

if ($id > 0) {
  /* -------- edit one product -------- */
  $l = db(); $p = null;
  if ($l) {
    $st = mysqli_prepare($l, "SELECT product_id,product_name,price,sku,description FROM eshop_products WHERE product_id=? LIMIT 1");
    mysqli_stmt_bind_param($st, 'i', $id); mysqli_stmt_execute($st);
    $p = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
  }
  if (!$p) {
    admin_pagehead('Product not found');
    echo '<div class="adm-panel"><p class="adm-empty">No product with ID '.(int)$id.'.</p><p style="margin-top:12px"><a class="btn btn-out" href="/m/admin/products.php">← Back</a></p></div>';
    admin_foot(); exit;
  }
  admin_pagehead('Edit product #'.(int)$p['product_id'], 'Update the storefront name, price, SKU and description.');
  echo '<p style="margin:-8px 0 22px"><a class="adm-link" href="/m/admin/products.php">← All products</a></p>';
  if ($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.esc($msg).'</div>';
  $csrf = csrf_token();
  ?>
  <div class="adm-panel adm-form">
    <form method="post" action="/m/admin/products.php?id=<?= (int)$p['product_id'] ?>">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
      <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
      <label class="field"><span>Product name</span>
        <input type="text" name="product_name" value="<?= esc($p['product_name']) ?>" required></label>
      <div class="field-row">
        <label class="field"><span>Price (USD)</span>
          <input type="number" name="price" step="0.01" min="0" value="<?= esc(number_format((float)$p['price'],2,'.','')) ?>" required></label>
        <label class="field"><span>SKU</span>
          <input type="text" name="sku" value="<?= esc($p['sku'] ?? '') ?>" placeholder="e.g. UPW-THRV-30"></label>
      </div>
      <label class="field"><span>Description</span>
        <textarea name="description" rows="8"><?= esc($p['description']) ?></textarea></label>
      <div class="adm-form-actions">
        <button class="btn" type="submit">Save changes</button>
        <a class="btn btn-out" href="/m/product.php?id=<?= (int)$p['product_id'] ?>" target="_blank" rel="noopener">View on storefront ↗</a>
      </div>
    </form>
  </div>
  <?php
  admin_foot(); exit;
}

/* -------- list -------- */
$products = a_rows("SELECT product_id,product_name,price,sku FROM eshop_products WHERE product_name<>'' AND product_name<>'aa' ORDER BY product_id ASC");
admin_pagehead('Products', count($products).' items in the catalog. Click any row to edit pricing, SKU and copy.');
?>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>ID</th><th>Name</th><th>SKU</th><th class="r">Price</th><th class="r"></th></tr></thead>
    <tbody>
    <?php if (!$products): ?>
      <tr><td colspan="5" class="adm-empty">No products found.</td></tr>
    <?php else: foreach ($products as $p): ?>
      <tr>
        <td class="adm-muted"><?= (int)$p['product_id'] ?></td>
        <td><a class="adm-link" href="/m/admin/products.php?id=<?= (int)$p['product_id'] ?>"><?= esc($p['product_name']) ?></a></td>
        <td><?= $p['sku']!==null && $p['sku']!=='' ? esc($p['sku']) : '<span class="adm-muted">—</span>' ?></td>
        <td class="r"><?= money($p['price']) ?></td>
        <td class="r"><a class="adm-link" href="/m/admin/products.php?id=<?= (int)$p['product_id'] ?>">Edit</a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
