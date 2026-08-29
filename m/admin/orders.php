<?php
/* Admin orders — list newest first; ?id=<ref or numeric id> shows the line items. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/orders.php';

/* CSV export — stream before any HTML */
if (($_GET['export'] ?? '') === 'csv') {
  $l = db();
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="upward-orders-'.date('Ymd').'.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, ['ref','status','payment_status','email','name','member_id','subtotal','commissionable_sales','commissionable_bv','discount','shipping','tax','total','currency','provider','capture_id','carrier','tracking_number','subscription','source','utm_source','utm_campaign','paid_at','created_at']);
  if ($l && ($q = @mysqli_query($l, "SELECT ref,status,payment_status,email,name,user_id,subtotal,commissionable_subtotal,commissionable_bv,discount,shipping,tax,total,currency,payment_provider,paypal_capture_id,carrier,tracking_number,is_subscription,source,utm_source,utm_campaign,paid_at,created_at FROM m_orders ORDER BY id DESC"))) {
    while ($r = mysqli_fetch_assoc($q)) fputcsv($out, array_values($r));
  }
  fclose($out); exit;
}

$id = trim($_GET['id'] ?? '');
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['act']??'')==='status') {
  $canFulfil = admin_role_allows(['fulfilment','admin']) || !admin_operator_auth_requested();
  if (!$canFulfil) {
    http_response_code(403);
    $msg='Your operator role is read-only for fulfilment.';
  } elseif (csrf_ok($_POST['csrf']??'')) {
    $allowed=['reserved','processing','paid','shipped','delivered','cancelled','refunded'];
    $ns=in_array(($_POST['status']??''),$allowed,true)?$_POST['status']:''; $oid=(int)($_POST['oid']??0);
    $tn=trim($_POST['tracking_number']??''); $car=trim($_POST['carrier']??'');
    $statusUpdated=false;
    if($ns!=='' && $oid>0){ $l=db();
      $lock=mysqli_prepare($l,"SELECT ref,status FROM m_orders WHERE id=? LIMIT 1");
      mysqli_stmt_bind_param($lock,'i',$oid); mysqli_stmt_execute($lock);
      $existing=mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
      if(!$existing){
        $msg='Order not found.';
      } elseif(!order_transition_allowed($existing['status'],$ns)){
        $msg='Blocked: financial states are provider-controlled and fulfilment states cannot move backward.';
      } else {
        $shipd = ($ns==='shipped') ? date('Y-m-d H:i:s') : null;
        $st=mysqli_prepare($l,"UPDATE m_orders SET status=?,tracking_number=?,carrier=?,shipped_at=COALESCE(shipped_at,?),row_version=row_version+1 WHERE id=?");
        mysqli_stmt_bind_param($st,'ssssi',$ns,$tn,$car,$shipd,$oid);
        @mysqli_stmt_execute($st);
        $statusUpdated=true;
        $msg='Order updated to "'.$ns.'".';
        if($existing['status']!==$ns){
          $actorId=admin_operator_id() ?: 'legacy-admin';
          $audit=mysqli_prepare($l,"INSERT INTO m_order_state_events
            (order_ref,from_status,to_status,reason,actor_type,actor_id)
            VALUES (?,?,?,'fulfilment_update','admin',?)");
          mysqli_stmt_bind_param($audit,'ssss',$existing['ref'],$existing['status'],$ns,$actorId);
          @mysqli_stmt_execute($audit);
        }
      }
      if($statusUpdated && $ns==='shipped' && $tn!==''){ @include_once __DIR__.'/../inc/mailer.php';
        if(function_exists('mail_enqueue') && function_exists('email_layout')){
          $oq=mysqli_query($l,"SELECT ref,email,name FROM m_orders WHERE id=".(int)$oid." LIMIT 1"); $od=$oq?mysqli_fetch_assoc($oq):null;
          if($od && filter_var($od['email'],FILTER_VALIDATE_EMAIL)){
            $u=function_exists('app_url')?app_url():'';
            $body='<p>Great news'.($od['name']?(', '.esc(explode(' ',$od['name'])[0])):'').' &mdash; your Upward order <b>'.esc($od['ref']).'</b> is on its way!</p><p style="margin:10px 0"><b>Carrier:</b> '.esc($car).'<br><b>Tracking:</b> '.esc($tn).'</p>';
            $html=email_layout('Your order shipped &#128230;', $body, ['label'=>'Track your order','url'=>$u.'/m/order.php?ref='.rawurlencode($od['ref'])]);
            @mail_enqueue($od['email'],$od['name'],'shipping','Your Upward order '.$od['ref'].' has shipped',$html,'ship:'.$od['ref'].':'.substr(md5($tn),0,6));
            $msg.=' Shipping email queued.';
          }
        }
      }
    }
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
  $st = mysqli_prepare($l, "SELECT product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub FROM m_order_items WHERE order_id=? ORDER BY id ASC");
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
        <tr><td>Payment</td><td class="r"><?= a_pill($order['payment_status']) ?></td></tr>
        <tr><td>Provider capture</td><td class="r"><?= esc($order['paypal_capture_id']?:'—') ?></td></tr>
        <tr><td>Source</td><td class="r"><?= esc($order['source']) ?></td></tr>
        <tr><td>Subscription</td><td class="r"><?= ((int)$order['is_subscription'])? 'Yes' : 'No' ?></td></tr>
        <tr><td>Subtotal</td><td class="r"><?= money($order['subtotal']) ?></td></tr>
        <tr><td>Commissionable sales</td><td class="r"><?= money($order['commissionable_subtotal']) ?></td></tr>
        <tr><td>Commissionable BV</td><td class="r"><?= number_format((float)$order['commissionable_bv'],4) ?></td></tr>
        <tr><td>Discount<?= $order['code']? ' ('.esc($order['code']).')' : '' ?></td><td class="r">−<?= money($order['discount']) ?></td></tr>
        <tr><td>Shipping</td><td class="r"><?= ((float)$order['shipping']==0)? 'FREE' : money($order['shipping']) ?></td></tr>
        <tr class="grand"><td>Total</td><td class="r"><?= money($order['total']) ?></td></tr>
      </table>
    </div>
  </div>

  <div class="adm-panel">
    <h2 class="adm-panel-h">Fulfilment</h2>
    <?php if($msg) echo '<div class="auth-alert adm-ok" style="margin-bottom:.8rem">'.esc($msg).'</div>'; ?>
    <?php $canFulfil = admin_role_allows(['fulfilment','admin']) || !admin_operator_auth_requested(); ?>
    <?php if ($canFulfil): ?>
    <form method="post" action="/m/admin/orders.php?id=<?= esc($order['ref']) ?>" style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="status"><input type="hidden" name="oid" value="<?= (int)$order['id'] ?>">
      <label style="font-weight:600">Status</label>
      <select name="status" style="padding:.55rem .8rem;border:1px solid var(--line);border-radius:8px;font-family:inherit">
        <?php foreach(['reserved','processing','paid','shipped','delivered','cancelled','refunded'] as $s){ if($s===$order['status']||order_transition_allowed($order['status'],$s)) echo '<option value="'.$s.'"'.(($order['status']===$s)?' selected':'').'>'.ucfirst($s).'</option>'; } ?>
      </select>
      <input type="text" name="carrier" value="<?= esc($order['carrier']??'') ?>" placeholder="Carrier (UPS/USPS/FedEx)" style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit;width:170px">
      <input type="text" name="tracking_number" value="<?= esc($order['tracking_number']??'') ?>" placeholder="Tracking #" style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit;width:160px">
      <button class="btn btn-teal" type="submit">Update &amp; notify</button>
    </form>
    <?php else: ?>
      <p class="adm-empty">Your operator role has read-only order access.</p>
    <?php endif; ?>
  </div>

  <div class="adm-panel">
    <h2 class="adm-panel-h">Items</h2>
    <table class="adm-table">
      <thead><tr><th>Product</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Unit BV</th><th class="r">Line BV</th><th class="r">Net sales</th><th class="r">Line</th></tr></thead>
      <tbody>
      <?php if (!$items): ?>
        <tr><td colspan="7" class="adm-empty">No line items recorded for this order.</td></tr>
      <?php else: foreach ($items as $it): ?>
        <tr>
          <td><?= esc($it['name']) ?><?= ((int)$it['is_sub'])? ' <span class="apill ok">Subscribe &amp; Save</span>' : '' ?> <span class="adm-muted">#<?= (int)$it['product_id'] ?></span></td>
          <td class="r"><?= (int)$it['qty'] ?></td>
          <td class="r"><?= money($it['price']) ?></td>
          <td class="r"><?= number_format((float)$it['unit_bv'],4) ?></td><td class="r"><?= number_format((float)$it['line_bv'],4) ?></td><td class="r"><?= money($it['net_line_sales']) ?></td>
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
<p style="margin:-6px 0 16px"><a class="btn btn-out" href="?export=csv">Download operational order CSV</a> <a class="btn btn-teal" href="/m/admin/order-entry.php">Enter support order</a></p>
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
