<?php
/* Admin orders — list newest first; ?id=<ref or numeric id> shows the line items. */
require_once __DIR__.'/inc.php';
admin_guard();

$id = trim($_GET['id'] ?? '');
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['act']??'')==='status') {
  if (csrf_ok($_POST['csrf']??'')) {
    $allowed=['reserved','processing','paid','shipped','delivered','cancelled','refunded'];
    $ns=in_array(($_POST['status']??''),$allowed,true)?$_POST['status']:''; $oid=(int)($_POST['oid']??0);
    if($ns!=='' && $oid>0){ $l=db(); $st=mysqli_prepare($l,"UPDATE m_orders SET status=? WHERE id=?"); mysqli_stmt_bind_param($st,'si',$ns,$oid); @mysqli_stmt_execute($st); $msg='Status updated to "'.$ns.'".'; }
  } else { $msg='Session expired — please retry.'; }
}

admin_head('Orders', 'orders');

if ($id !== '') {
  /* -------- single order detail -------- */
  $l = db();
  $order = null;
  if ($l) {
    if (ctype_digit($id)) {
      $st = mysqli_prepare($l, "SELECT * FROM m_orders WHERE id=? LIMIT 1");
      $iid = (int)$id; mysqli_stmt_bind_param($st, 'i', $iid);
    } else {
      $st = mysqli_prepare($l, "SELECT * FROM m_orders WHERE ref=? LIMIT 1");
      mysqli_stmt_bind_param($st, 's', $id);
    }
    mysqli_stmt_execute($st);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
  }

  if (!$order) {
    admin_pagehead('Order not found');
    echo '<div class="adm-panel"><p class="adm-empty">No order matches <b>'.esc($id).'</b>.</p><p style="margin-top:12px"><a class="btn btn-out" href="/m/admin/orders.php">← Back to orders</a></p></div>';
    admin_foot(); exit;
  }

  $items = [];
  $st = mysqli_prepare($l, "SELECT product_id,name,qty,price,is_sub FROM m_order_items WHERE order_id=? ORDER BY id ASC");
  $oid = (int)$order['id']; mysqli_stmt_bind_param($st, 'i', $oid); mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st); while ($x = mysqli_fetch_assoc($res)) $items[] = $x;

  admin_pagehead('Order '.$order['ref'], 'Placed '.$order['created_at']);
  echo '<p style="margin:-8px 0 22px"><a class="adm-link" href="/m/admin/orders.php">← All orders</a></p>';
  ?>
  <div class="adm-cols">
    <div class="adm-panel">
      <h2 class="adm-panel-h">Customer</h2>
      <table class="adm-table kv">
        <tr><td>Name</td><td class="r"><?= esc($order['name'] ?: '—') ?></td></tr>
        <tr><td>Email</td><td class="r"><?= esc($order['email']) ?></td></tr>
        <tr><td>Phone</td><td class="r"><?= esc($order['phone'] ?: '—') ?></td></tr>
        <tr><td>User ID</td><td class="r"><?= esc($order['user_id'] ?: 'guest') ?></td></tr>
        <tr><td>Address</td><td class="r"><?= nl2br(esc($order['address'] ?: '—')) ?></td></tr>
      </table>
    </div>
    <div class="adm-panel">
      <h2 class="adm-panel-h">Summary</h2>
      <table class="adm-table kv">
        <tr><td>Status</td><td class="r"><?= a_pill($order['status']) ?></td></tr>
        <tr><td>Source</td><td class="r"><?= esc($order['source']) ?></td></tr>
        <tr><td>Subscription</td><td class="r"><?= ((int)$order['is_subscription'])? 'Yes' : 'No' ?></td></tr>
        <tr><td>Subtotal</td><td class="r"><?= money($order['subtotal']) ?></td></tr>
        <tr><td>Discount<?= $order['code']? ' ('.esc($order['code']).')' : '' ?></td><td class="r">−<?= money($order['discount']) ?></td></tr>
        <tr><td>Shipping</td><td class="r"><?= ((float)$order['shipping']==0)? 'FREE' : money($order['shipping']) ?></td></tr>
        <tr class="grand"><td>Total</td><td class="r"><?= money($order['total']) ?></td></tr>
      </table>
    </div>
  </div>

  <div class="adm-panel">
    <h2 class="adm-panel-h">Fulfilment</h2>
    <?php if($msg) echo '<div class="auth-alert adm-ok" style="margin-bottom:.8rem">'.esc($msg).'</div>'; ?>
    <form method="post" action="/m/admin/orders.php?id=<?= esc($order['ref']) ?>" style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="status"><input type="hidden" name="oid" value="<?= (int)$order['id'] ?>">
      <label style="font-weight:600">Order status</label>
      <select name="status" style="padding:.55rem .8rem;border:1px solid var(--line);border-radius:8px;font-family:inherit">
        <?php foreach(['reserved','processing','paid','shipped','delivered','cancelled','refunded'] as $s){ echo '<option value="'.$s.'"'.(($order['status']===$s)?' selected':'').'>'.ucfirst($s).'</option>'; } ?>
      </select>
      <button class="btn btn-teal" type="submit">Update status</button>
    </form>
  </div>

  <div class="adm-panel">
    <h2 class="adm-panel-h">Items</h2>
    <table class="adm-table">
      <thead><tr><th>Product</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Line</th></tr></thead>
      <tbody>
      <?php if (!$items): ?>
        <tr><td colspan="4" class="adm-empty">No line items recorded for this order.</td></tr>
      <?php else: foreach ($items as $it): ?>
        <tr>
          <td><?= esc($it['name']) ?><?= ((int)$it['is_sub'])? ' <span class="apill ok">Subscribe &amp; Save</span>' : '' ?> <span class="adm-muted">#<?= (int)$it['product_id'] ?></span></td>
          <td class="r"><?= (int)$it['qty'] ?></td>
          <td class="r"><?= money($it['price']) ?></td>
          <td class="r"><?= money((float)$it['price'] * (int)$it['qty']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php
  admin_foot(); exit;
}

/* -------- list view -------- */
$orders = a_rows("SELECT id,ref,email,name,total,status,source,is_subscription,created_at FROM m_orders ORDER BY id DESC LIMIT 300");
admin_pagehead('Orders', count($orders).' most recent (newest first).');
?>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Ref</th><th>Customer</th><th>Source</th><th>Sub</th><th>Status</th><th class="r">Total</th><th class="r">When</th></tr></thead>
    <tbody>
    <?php if (!$orders): ?>
      <tr><td colspan="7" class="adm-empty">No orders yet.</td></tr>
    <?php else: foreach ($orders as $o): ?>
      <tr>
        <td><a class="adm-link" href="/m/admin/orders.php?id=<?= esc($o['ref']) ?>"><?= esc($o['ref']) ?></a></td>
        <td><?= esc($o['name'] ?: $o['email']) ?><br><span class="adm-muted"><?= esc($o['email']) ?></span></td>
        <td><?= esc($o['source']) ?></td>
        <td><?= ((int)$o['is_subscription'])? '✓' : '—' ?></td>
        <td><?= a_pill($o['status']) ?></td>
        <td class="r"><?= money($o['total']) ?></td>
        <td class="r"><?= esc($o['created_at']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
