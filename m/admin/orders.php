<?php
/* Admin orders: searchable list, CSV, detail, fulfilment status, invoice link. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/orders.php';

/* A stockist is an outside depot partner. The list, the CSV and an order's detail show only orders routed to their own
   depot (the warehouse scope set in Admin > Admin users), never every customer's order (go-live audit 2026-11-12, #43). */
$depotOnly = admin_operator_role() === 'stockist';
$depot = $depotOnly ? admin_operator_warehouse_scope() : '';
if ($depotOnly && $depot === '') { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit('No depot is set for this stockist sign-in. An admin sets it in Admin > Admin users.'); }
$orderQuery = $depotOnly ? array_merge($_GET, ['location' => $depot]) : array_diff_key($_GET, ['location' => 1]);

if (($_GET['export'] ?? '') === 'csv') {
  $db = db();
  $cols = ['ref','created_at','email','name','status','payment_status','country_code','price_channel','currency','total','usd_total','source','is_subscription'];
  /* the file is named for the dates it covers, the same ones the page shows in its date boxes (go-live audit 2026-11-12, #40) */
  $filters = reports_orders_filters($orderQuery); $filters['per_page'] = 100;
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="upward-orders-'.$filters['from'].'-to-'.$filters['to'].'.csv"');
  $out = fopen('php://output', 'w'); fputcsv($out, $cols, ',', '"', '\\');
  if ($db) {
    $first = reports_orders_query($db, $filters);
    for ($page = 1; $page <= $first['pages']; $page++) {
      $filters['page'] = $page; $batch = $page === 1 ? $first : reports_orders_query($db, $filters);
      foreach (report_rows_display($batch['rows']) as $row) { $line = []; foreach ($cols as $col) $line[] = $row[$col] ?? ''; fputcsv($out, csv_safe_row($line), ',', '"', '\\'); }   /* US-dollar value to the cent, as in Reports */
    }
  }
  fclose($out); exit;
}

$id = trim((string)($_GET['id'] ?? ''));
$msg = ''; $msgOk = true;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'status') {
  $canFulfil = admin_role_allows(['fulfilment','admin']) || !admin_operator_auth_requested();
  if (!$canFulfil) { http_response_code(403); $msg = 'Your operator role is read-only for fulfillment.'; $msgOk = false; }
  elseif (csrf_ok($_POST['csrf'] ?? '')) {
    $allowed = order_admin_statuses();
    $ns = in_array(($_POST['status'] ?? ''), $allowed, true) ? (string)$_POST['status'] : '';
    $oid = (int)($_POST['oid'] ?? 0); $tn = trim((string)($_POST['tracking_number'] ?? '')); $car = trim((string)($_POST['carrier'] ?? ''));
    if ($ns !== '' && $oid > 0 && ($db = db()) && !admin_order_in_scope($db, '', $oid)) {
      /* an order from a country outside this operator's limit: refused on the server, the same answer as the page */
      http_response_code(404); $msg = 'Order not found.'; $msgOk = false;
    } elseif ($ns !== '' && $oid > 0) {
      $db = db();
      $result = $db ? order_fulfillment_update($db, $oid, $ns, $car, $tn, admin_operator_id() ?: 'legacy-admin') : ['ok'=>false,'message'=>'Database unavailable.'];
      $msg = (string)$result['message']; $msgOk = !empty($result['ok']);
      /* A shipped or delivered order is reported by one function, the same one the Warehouse page uses
         (order_shipment_recorded in m/inc/order_mail.php): it emails the customer and moves the warehouse stage to match. */
      if (!empty($result['ok']) && !empty($result['status_changed']) && in_array($ns, ['shipped','out_for_delivery','delivered'], true) && !empty($result['order']['ref'])) {
        $told = order_shipment_recorded($db, (string)$result['order']['ref'], $ns, admin_operator_id() ?: 'legacy-admin');
        if (!empty($told['emailed'])) $msg .= ['shipped'=>' Shipping email queued.','out_for_delivery'=>' Out-for-delivery email queued.','delivered'=>' Delivery email queued.'][$ns];
        if (!empty($told['texted'])) $msg .= ' Text message sent.';
      }
      /* a cancelled order: the customer is told, once per order (order_cancelled_email in m/inc/order_mail.php) */
      if (!empty($result['ok']) && !empty($result['status_changed']) && $ns==='cancelled' && !empty($result['order']['ref']) && function_exists('order_cancelled_email')
          && order_cancelled_email($db, (string)$result['order']['ref'], 'staff')) $msg .= ' The customer has been emailed.';
    } elseif ($oid > 0) {
      /* a status this page does not set, such as Returned (the Warehouse page sets it when the return comes in): nothing is saved */
      $msg = 'Nothing was changed. That status is not set on this page.'; $msgOk = false;
    }
  } else { $msg = 'Session expired - please retry.'; $msgOk = false; }
}
/* Correcting the delivery address, or the stockist a pickup order goes to, before it ships or is handed over (the old
   admin's edit address and change delivering stockist, owner 2026-12-18). The people who move orders may do it, in
   their own countries, with a reason; the audit trail keeps the old and new values. */
$act = (string)($_POST['act'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($act, ['address', 'stockist'], true)) {
  $canFulfil = admin_role_allows(['fulfilment','admin']) || !admin_operator_auth_requested();
  $oid = (int)($_POST['oid'] ?? 0); $db = db();
  if (!$canFulfil) { http_response_code(403); $msg = 'Your operator role is read-only for fulfillment.'; $msgOk = false; }
  elseif (!csrf_ok($_POST['csrf'] ?? '')) { $msg = 'Session expired - please retry.'; $msgOk = false; }
  elseif (!$db || $oid <= 0 || !admin_order_in_scope($db, '', $oid)) { http_response_code(404); $msg = 'Order not found.'; $msgOk = false; }
  elseif ($act === 'address') {
    $result = order_address_correct($db, $oid, $_POST, admin_operator_id() ?: 'legacy-admin', (string)($_POST['reason'] ?? ''));
    $msg = (string)$result['message']; $msgOk = !empty($result['ok']);
  } else {
    [$msgOk, $msg] = stockist_order_reroute($db, $oid, (string)($_POST['stockist_id'] ?? ''), admin_operator_id() ?: 'legacy-admin', (string)($_POST['reason'] ?? ''));
  }
}

admin_head('Orders', 'orders');

if ($id !== '') {
  $db = db(); $order = null;
  if ($db) {
    if (ctype_digit($id)) { $stmt = $db->prepare('SELECT * FROM m_orders WHERE id=? LIMIT 1'); $iid = (int)$id; $stmt->bind_param('i', $iid); }
    else { $stmt = $db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1'); $stmt->bind_param('s', $id); }
    $stmt->execute(); $order = $stmt->get_result()->fetch_assoc() ?: null;
    if ($order && $depotOnly && !hash_equals($depot, (string)($order['fulfillment_location'] ?? ''))) $order = null;   /* another depot's order, or one not routed yet */
    if ($order && !admin_country_allowed((string)($order['country_code'] ?? ''))) $order = null;   /* a country outside this operator's limit */
  }
  if (!$order) { admin_pagehead('Order not found'); echo '<div class="adm-panel"><p class="adm-empty">No order matches <b>'.esc($id).'</b>.</p><p style="margin-top:12px"><a class="btn btn-out" href="/m/admin/orders.php">Back to orders</a></p></div>'; admin_foot(); exit; }
  $items = [];
  $stmt = $db->prepare('SELECT product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub FROM m_order_items WHERE order_id=? ORDER BY id ASC');
  $oid = (int)$order['id']; $stmt->bind_param('i', $oid); $stmt->execute();
  $res = $stmt->get_result(); while ($row = $res->fetch_assoc()) $items[] = $row;
  $cur = $order['currency'] ?? 'USD';
  admin_pagehead('Order '.$order['ref'], 'Placed '.$order['created_at']);
  echo '<p style="margin:-8px 0 22px;display:flex;gap:.5rem;flex-wrap:wrap"><a class="btn btn-out" href="/m/admin/orders.php">Back to orders</a><a class="btn btn-teal" href="/m/invoice.php?ref='.rawurlencode($order['ref']).'" target="_blank" rel="noopener">Printable invoice</a>'
    .(in_array((string)$order['status'], ['paid','processing','shipped','out_for_delivery'], true) ? '<a class="btn btn-teal" href="/m/admin/label.php?ref='.rawurlencode($order['ref']).'" target="_blank" rel="noopener">Print shipping label</a>' : '').'</p>';
  ?>
  <div class="adm-cols">
    <div class="adm-panel"><h2 class="adm-panel-h">Customer</h2><table class="adm-table kv">
      <tr><td>Name</td><td class="r"><?= esc($order['name'] ?: '-') ?></td></tr>
      <tr><td>Email</td><td class="r"><?= esc($order['email']) ?></td></tr>
      <tr><td>Phone</td><td class="r"><?= esc($order['phone'] ?: '-') ?></td></tr>
      <tr><td>User ID</td><td class="r"><?= esc($order['user_id'] ?: 'guest') ?></td></tr>
      <tr><td>Address</td><td class="r"><?= nl2br(esc($order['address'] ?: '-')) ?></td></tr>
      <?php
      /* the stockist the buyer collects from (chosen at checkout), and the one that handed the order over */
      $pickupStockist = str_starts_with((string)($order['fulfillment_location'] ?? ''), 'stockist:') ? stockist_get($db, substr((string)$order['fulfillment_location'], strlen('stockist:'))) : null;
      $handedBy = (string)($order['fulfillment_stockist_id'] ?? '') !== '' ? stockist_for_member($db, (string)$order['fulfillment_stockist_id']) : null;
      if ($pickupStockist): ?><tr><td>Collect from</td><td class="r"><?= esc(trim((string)$pickupStockist['name'].', '.(string)$pickupStockist['city'], ', ')) ?></td></tr><?php endif; ?>
      <?php if ((string)($order['fulfillment_stockist_id'] ?? '') !== ''): ?><tr><td>Handed over by</td><td class="r"><?= esc($handedBy ? (string)$handedBy['name'] : 'Stockist') ?> <span class="adm-muted"><?= esc((string)$order['fulfillment_stockist_id']) ?></span></td></tr><?php endif; ?>
    </table>
    <?php if ($msg && in_array($act, ['address', 'stockist'], true)) echo '<div class="auth-alert'.($msgOk?' adm-ok':'').'" style="margin-top:.8rem">'.esc($msg).'</div>'; ?>
    <?php $canFulfil = admin_role_allows(['fulfilment','admin']) || !admin_operator_auth_requested(); $addressBlocker = order_address_blocker($order); ?>
    <?php if ($canFulfil && $addressBlocker === ''): ?>
    <details style="margin-top:.8rem"><summary style="cursor:pointer;font-weight:600">Correct the delivery address</summary>
      <form method="post" action="/m/admin/orders.php?id=<?= esc($order['ref']) ?>" style="display:grid;gap:.5rem;margin-top:.6rem">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="address"><input type="hidden" name="oid" value="<?= (int)$order['id'] ?>">
        <input type="text" name="address" maxlength="190" placeholder="Street address" required style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit">
        <input type="text" name="city" maxlength="120" placeholder="City" required style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit">
        <?php if (!function_exists('checkout_states_for')) require_once __DIR__.'/../inc/payments.php'; $orderCc = strtoupper((string)$order['country_code']); $states = checkout_states_for($orderCc); $stateNames = $orderCc === 'US' ? shipping_us_states() : []; ?>
        <?php if ($states): /* the same list checkout offers */ ?><select name="state" required style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit"><option value="">Choose a state</option><?php foreach ($states as $s): ?><option value="<?= esc($s) ?>"<?= $s === (string)($order['ship_state'] ?? '') ? ' selected' : '' ?>><?= esc($stateNames[$s] ?? $s) ?></option><?php endforeach; ?></select>
        <?php else: ?><input type="text" name="state" maxlength="80" value="<?= esc($order['ship_state'] ?? '') ?>" placeholder="State" required style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit"><?php endif; ?>
        <input type="text" name="zip" maxlength="20" placeholder="ZIP or postal code" style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit">
        <input type="text" name="reason" maxlength="255" placeholder="Reason (required)" required style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit">
        <p class="adm-muted" style="margin:0">The country stays <?= esc((string)(country_get((string)$order['country_code'])['name'] ?? ($order['country_code'] ?: '-'))) ?>. The price does not change.</p>
        <button class="btn btn-teal" type="submit">Save address</button>
      </form>
    </details>
    <?php elseif ($canFulfil): ?><p class="adm-muted" style="margin-top:.8rem"><?= esc($addressBlocker) ?></p><?php endif; ?>
    <?php if ($canFulfil && $pickupStockist && stockist_reroute_blocker($order) === ''): $otherStockists = array_filter(stockist_list($db, 'active', (string)$order['country_code']), static fn($s) => (string)$s['stockist_id'] !== (string)$pickupStockist['stockist_id']); ?>
    <details style="margin-top:.8rem"><summary style="cursor:pointer;font-weight:600">Change the pickup stockist</summary>
      <?php if (!$otherStockists): ?><p class="adm-muted" style="margin-top:.6rem">There is no other active stockist in this country.</p>
      <?php else: ?>
      <form method="post" action="/m/admin/orders.php?id=<?= esc($order['ref']) ?>" style="display:grid;gap:.5rem;margin-top:.6rem">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="stockist"><input type="hidden" name="oid" value="<?= (int)$order['id'] ?>">
        <select name="stockist_id" required style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit"><option value="">Choose a stockist</option><?php foreach ($otherStockists as $s): ?><option value="<?= esc((string)$s['stockist_id']) ?>"><?= esc(trim((string)$s['name'].', '.(string)$s['city'], ', ')) ?></option><?php endforeach; ?></select>
        <input type="text" name="reason" maxlength="255" placeholder="Reason (required)" required style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit">
        <p class="adm-muted" style="margin:0">Tell the buyer where to collect it now. The new stockist sends a pickup code at handover.</p>
        <button class="btn btn-teal" type="submit">Change stockist</button>
      </form>
      <?php endif; ?>
    </details>
    <?php endif; ?>
    </div>
    <div class="adm-panel"><h2 class="adm-panel-h">Summary</h2><table class="adm-table kv">
      <tr><td>Status</td><td class="r"><?= a_pill($order['status']) ?></td></tr>
      <tr><td>Payment</td><td class="r"><?= a_pill($order['payment_status']) ?></td></tr>
      <tr><td>Method / reference</td><td class="r"><?= esc(str_replace('_',' ',(string)($order['payment_provider'] ?? '')) ?: '—') ?><?php if (!empty($order['payment_reference'])): ?><br><code><?= esc($order['payment_reference']) ?></code><?php endif; ?></td></tr>
      <tr><td>Currency</td><td class="r"><?= esc($cur) ?></td></tr>
      <tr><td>Channel</td><td class="r"><?= esc($order['price_channel'] ?? 'retail') ?></td></tr>
      <tr><td>Provider capture</td><td class="r"><?= esc($order['paypal_capture_id'] ?: '-') ?></td></tr>
      <tr><td>Subtotal</td><td class="r"><?= money_in((float)$order['subtotal'], $cur) ?></td></tr>
      <tr><td>Commissionable sales</td><td class="r"><?= money_in((float)$order['commissionable_subtotal'], $cur) ?></td></tr>
      <tr><td>Commissionable BV</td><td class="r"><?= number_format((float)$order['commissionable_bv'],4) ?></td></tr>
      <tr><td>Discount<?= $order['code'] ? ' ('.esc($order['code']).')' : '' ?></td><td class="r">-<?= money_in((float)$order['discount'], $cur) ?></td></tr>
      <tr><td>Shipping</td><td class="r"><?= ((float)$order['shipping'] == 0) ? 'FREE' : money_in((float)$order['shipping'], $cur) ?></td></tr>
      <tr><td>VAT / tax</td><td class="r"><?= money_in((float)$order['tax'], $cur) ?></td></tr>
      <tr class="grand"><td>Total</td><td class="r"><?= money_in((float)$order['total'], $cur) ?></td></tr>
    </table></div>
  </div>
  <div class="adm-panel">
    <h2 class="adm-panel-h">Fulfillment</h2>
    <?php if ($msg && !in_array($act, ['address', 'stockist'], true)) echo '<div class="auth-alert'.($msgOk?' adm-ok':'').'" style="margin-bottom:.8rem">'.esc($msg).'</div>'; ?>
    <?php $canFulfil = admin_role_allows(['fulfilment','admin']) || !admin_operator_auth_requested(); ?>
    <?php if ($canFulfil): ?>
    <form method="post" action="/m/admin/orders.php?id=<?= esc($order['ref']) ?>" style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="status"><input type="hidden" name="oid" value="<?= (int)$order['id'] ?>">
      <label style="font-weight:600">Status</label>
      <select name="status" style="padding:.55rem .8rem;border:1px solid var(--line);border-radius:8px;font-family:inherit">
        <?php
        /* the statuses this order can move to, and always its own status, selected: Returned is not a status staff
           choose here, but the box still shows it instead of standing empty */
        $statusOptions = array_values(array_filter(order_admin_statuses(), static fn($s) => $s === $order['status'] || order_transition_allowed($order['status'], $s)));
        if (!in_array((string)$order['status'], $statusOptions, true)) array_unshift($statusOptions, (string)$order['status']);
        foreach ($statusOptions as $s) echo '<option value="'.esc($s).'"'.(((string)$order['status'] === $s) ? ' selected' : '').'>'.esc(order_status_label($s)).'</option>'; ?>
      </select>
      <input type="text" name="carrier" value="<?= esc($order['carrier'] ?? '') ?>" placeholder="Carrier" style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit;width:170px">
      <input type="text" name="tracking_number" value="<?= esc($order['tracking_number'] ?? '') ?>" placeholder="Tracking #" style="padding:.55rem .7rem;border:1px solid var(--line);border-radius:8px;font-family:inherit;width:160px">
      <button class="btn btn-teal" type="submit">Update and notify</button>
    </form>
    <?php else: ?><p class="adm-empty">Your operator role has read-only order access.</p><?php endif; ?>
  </div>
  <div class="adm-panel"><h2 class="adm-panel-h">Items</h2><table class="adm-table">
    <thead><tr><th>Product</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Unit BV</th><th class="r">Line BV</th><th class="r">Net sales</th><th class="r">Line</th></tr></thead><tbody>
    <?php if (!$items): ?><tr><td colspan="7" class="adm-empty">No line items recorded for this order.</td></tr>
    <?php else: foreach ($items as $it): ?><tr>
      <td><?= esc($it['name']) ?><?= ((int)$it['is_sub']) ? ' <span class="apill ok">Subscribe and Save</span>' : '' ?> <span class="adm-muted">#<?= (int)$it['product_id'] ?></span></td>
      <td class="r"><?= (int)$it['qty'] ?></td><td class="r"><?= money_in((float)$it['price'], $cur) ?></td>
      <td class="r"><?= number_format((float)$it['unit_bv'],4) ?></td><td class="r"><?= number_format((float)$it['line_bv'],4) ?></td>
      <td class="r"><?= money_in((float)$it['net_line_sales'], $cur) ?></td><td class="r"><?= money_in((float)$it['price'] * (int)$it['qty'], $cur) ?></td>
    </tr><?php endforeach; endif; ?></tbody></table></div>
  <?php admin_foot(); exit;
}

$db = db();
$query = $db ? reports_orders_query($db, $orderQuery) : ['rows'=>[], 'total'=>0, 'page'=>1, 'pages'=>1, 'per_page'=>25, 'filters'=>reports_orders_filters($orderQuery)];
$orders = $query['rows']; $filters = $query['filters'];
/* The list covers the dates in the two date boxes. With none chosen that is the last 30 days, and the page says so:
   the boxes used to look empty while older orders were quietly left out (go-live audit 2026-11-12, #40). */
$rangeText = date('j M Y', strtotime($filters['from'])).' to '.date('j M Y', strtotime($filters['to']));
$defaultDates = reports_orders_default_dates($orderQuery);
admin_pagehead('Orders', number_format((int)$query['total']).' matching order'.((int)$query['total'] === 1 ? '' : 's').' placed '.$rangeText.($defaultDates ? ' (the last 30 days). Change the dates to see older orders.' : '.'));
?>
<?php
/* The order stages with how many orders sit in each right now, whatever their date: a paid order from last month that
   has not shipped still needs work. Each count opens the list filtered to that stage. A stockist counts its own depot. */
$stageCounts = [];
if ($db) {
  $countSql = "SELECT status,COUNT(*) c FROM m_orders WHERE status IN ('paid','processing','shipped','out_for_delivery','delivered') AND ".admin_country_scope_sql('country_code').($depotOnly ? ' AND fulfillment_location=?' : '').' GROUP BY status';
  $countStmt = $db->prepare($countSql);
  if ($countStmt) {
    if ($depotOnly) $countStmt->bind_param('s', $depot);
    if ($countStmt->execute()) foreach ($countStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $countRow) $stageCounts[(string)$countRow['status']] = (int)$countRow['c'];
  }
}
?>
<div class="adm-panel" style="margin-bottom:1rem;display:flex;flex-wrap:wrap;gap:.5rem" id="order-stages">
  <?php foreach (['paid'=>'Order received','processing'=>'Processing','shipped'=>'Shipped','out_for_delivery'=>'Out for delivery','delivered'=>'Delivered'] as $stageKey => $stageName): ?>
    <a class="btn <?= $filters['status']===$stageKey ? 'btn-teal' : 'btn-out' ?>" href="?<?= esc(http_build_query(['status'=>$stageKey, 'from'=>'2000-01-01', 'to'=>date('Y-m-d')])) ?>"><?= esc($stageName) ?> <b><?= number_format($stageCounts[$stageKey] ?? 0) ?></b></a>
  <?php endforeach; ?>
</div>
<div class="adm-panel" style="margin-bottom:1rem">
  <form method="get" class="asearch" style="max-width:none;flex-wrap:wrap">
    <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="Ref, email, or name">
    <select name="status"><option value="">Any status</option><?php foreach (array_merge(order_admin_statuses(), ['returned']) as $s): ?><option value="<?= esc($s) ?>"<?= $filters['status']===$s?' selected':'' ?>><?= esc(order_status_label($s)) ?></option><?php endforeach; ?></select>
    <select name="payment_status"><option value="">Any payment</option><?php foreach (['unpaid','captured','partially_refunded','refunded','disputed'] as $s): ?><option value="<?= esc($s) ?>"<?= $filters['payment_status']===$s?' selected':'' ?>><?= esc(ucfirst(str_replace('_',' ',$s))) ?></option><?php endforeach; ?></select>
    <input type="text" name="country" value="<?= esc($filters['country']) ?>" placeholder="Country" style="max-width:90px">
    <input type="text" name="channel" value="<?= esc($filters['channel']) ?>" placeholder="Channel">
    <label>From <input type="date" name="from" value="<?= esc($filters['from']) ?>"></label>
    <label>To <input type="date" name="to" value="<?= esc($filters['to']) ?>"></label>
    <select name="per_page"><?php foreach ([25,50,100] as $n): ?><option value="<?= $n ?>"<?= (int)$filters['per_page']===$n?' selected':'' ?>><?= $n ?>/page</option><?php endforeach; ?></select>
    <button class="btn btn-teal" type="submit">Filter</button>
  </form>
</div>
<p style="margin:-6px 0 16px"><a class="btn btn-out" href="?<?= esc(http_build_query(array_merge($_GET, ['from'=>$filters['from'], 'to'=>$filters['to'], 'export'=>'csv']))) ?>">Download these orders (CSV, <?= esc($rangeText) ?>)</a> <a class="btn btn-teal" href="/m/admin/order-entry.php">Enter support order</a></p>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Ref</th><th>Customer</th><th>Source</th><th>Channel</th><th>Sub</th><th>Status</th><th>Payment</th><th class="r">Total</th><th class="r">When</th></tr></thead>
    <tbody>
    <?php if (!$orders): ?><tr><td colspan="9" class="adm-empty">No orders match between <?= esc($rangeText) ?>. An older order is outside these dates: move the From date back.</td></tr>
    <?php else: foreach ($orders as $o): ?><tr>
      <td><a class="adm-link" href="/m/admin/orders.php?id=<?= esc($o['ref']) ?>"><?= esc($o['ref']) ?></a></td>
      <td><?= esc($o['name'] ?: $o['email']) ?><br><span class="adm-muted"><?= esc($o['email']) ?></span></td>
      <td><?= esc($o['source']) ?></td><td><?= esc($o['price_channel']) ?></td><td><?= ((int)$o['is_subscription']) ? 'Yes' : '-' ?></td>
      <td><?= a_pill($o['status']) ?></td><td><?= a_pill($o['payment_status']) ?><?php if (!empty($o['payment_provider'])): ?><br><span class="adm-muted"><?= esc(str_replace('_',' ',$o['payment_provider'])) ?><?= !empty($o['payment_reference']) ? ' · '.esc($o['payment_reference']) : '' ?></span><?php endif; ?></td>
      <td class="r"><?= money_in((float)$o['total'], $o['currency'] ?? 'USD') ?></td><td class="r"><?= esc($o['created_at']) ?></td>
    </tr><?php endforeach; endif; ?>
    </tbody>
  </table>
  <p style="margin-top:1rem;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
    <?php $base = $_GET; unset($base['page']); ?>
    <?php if ((int)$query['page'] > 1): ?><a class="btn btn-out" href="?<?= esc(http_build_query($base + ['page'=>(int)$query['page']-1])) ?>">Previous</a><?php endif; ?>
    <span class="adm-muted">Page <?= (int)$query['page'] ?> of <?= (int)$query['pages'] ?></span>
    <?php if ((int)$query['page'] < (int)$query['pages']): ?><a class="btn btn-out" href="?<?= esc(http_build_query($base + ['page'=>(int)$query['page']+1])) ?>">Next</a><?php endif; ?>
  </p>
</div>
<?php admin_foot(); ?>
