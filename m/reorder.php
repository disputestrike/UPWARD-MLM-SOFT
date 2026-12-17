<?php
/* One-click reorder — rebuild the cart from a past order's items, then go to the cart. */
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/orders.php';
require_login('/m/account.php');
$cu = current_user();
$ref = $_GET['ref'] ?? '';
/* A reorder changes the bag and switches Smartship back on for lines that had it, so the link takes the session token
   (go-live audit 2026-11-12, #114). Without it nothing changes and the customer lands on the order, whose button has it. */
if (!csrf_ok((string)($_GET['t'] ?? ''))) {
  header('Location: '.(is_string($ref) && preg_match('/^[A-Za-z0-9-]{4,24}$/', $ref) ? '/m/order.php?ref='.rawurlencode($ref) : '/m/account.php'));
  exit;
}

$l = orders_db(); $order = null;
if ($ref && $l) {
  $st = mysqli_prepare($l, "select id,user_id,email from m_orders where ref=? limit 1");
  mysqli_stmt_bind_param($st, 's', $ref); mysqli_stmt_execute($st);
  $order = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
}
$own = $order && (((string)$order['user_id'] !== '' && (string)$order['user_id'] === (string)($cu['user_id'] ?? '')) || (strcasecmp((string)$order['email'], (string)($cu['email'] ?? '')) === 0 && customer_email_verified((string)($cu['email'] ?? ''))));
if ($own) {
  $q = mysqli_query($l, "select product_id,qty,is_sub from m_order_items where order_id=".(int)$order['id']);
  while ($r = mysqli_fetch_assoc($q)) {
    $pid = (int)$r['product_id']; if ($pid <= 0) continue;
    $row = product($pid);
    if (!$row) {                                        /* skip retired products; a pack this person may not have says why */
      if (($hidden = pack_hidden_note($pid)) !== '') $_SESSION['pack_refused'] = $hidden;
      continue;
    }
    if (plan_shop() && product_is_enrollment_pack($row)) {   /* a pack goes back in by the pack rules (inc/plan_shop.php) */
      $refused = pack_bag_refusal($row);
      if ($refused === '') $_SESSION['mcart'] = pack_into_bag((array)($_SESSION['mcart'] ?? []), $row, max(1, (int)$r['qty']));
      else $_SESSION['pack_refused'] = $refused;
      continue;
    }
    $_SESSION['mcart'][$pid] = ($_SESSION['mcart'][$pid] ?? 0) + max(1, (int)$r['qty']);
    if ((int)$r['is_sub']) $_SESSION['msub'][$pid] = 1;
  }
}
header('Location: /m/cart.php'); exit;
