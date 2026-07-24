<?php
/* PayPal Smart Buttons backend: create + capture an order, then persist it and fire the confirmation email. */
require __DIR__.'/inc/auth.php';     // session + lib
require __DIR__.'/inc/pay.php';
require __DIR__.'/inc/orders.php';
public_storefront_guard();
header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', 0);

if (!checkout_enabled()) {
  http_response_code(503);
  echo json_encode(['ok'=>false,'error'=>'Checkout is temporarily unavailable.']);
  exit;
}

$action = $_GET['action'] ?? '';
if (!paypal_ready()) { echo json_encode(['ok'=>false,'error'=>'PayPal is not configured yet.']); exit; }

/* Destination state for home-state sales tax: captured at create (from the checkout form),
   reused at capture so the charged and stored amounts always match. */
if ($action === 'create') $_SESSION['mtax_state'] = substr(strtoupper(trim((string)($_POST['state'] ?? ''))), 0, 8);
$t = cart_compute($_SESSION['mtax_state'] ?? '');
if (!$t['items']) { echo json_encode(['ok'=>false,'error'=>'Your bag is empty.']); exit; }

if ($action === 'create') {
  $ref = 'PP-'.strtoupper(bin2hex(random_bytes(3)));
  $id = paypal_create_order($t['total'], $ref);
  echo json_encode($id ? ['id'=>$id] : ['ok'=>false,'error'=>'Could not start PayPal checkout.']);
  exit;
}

if ($action === 'capture') {
  $ppOid = trim((string)($_GET['order'] ?? ''));
  /* Idempotency: if this PayPal order was already captured and saved, return that order —
     a double-click / retry / refresh must never create a second order. */
  if ($ppOid !== '' && ($lx = orders_db())) {
    $stx = mysqli_prepare($lx, "SELECT ref FROM m_orders WHERE paypal_order_id=? LIMIT 1");
    if ($stx) { mysqli_stmt_bind_param($stx, 's', $ppOid); mysqli_stmt_execute($stx);
      if ($ex = mysqli_fetch_assoc(mysqli_stmt_get_result($stx))) { echo json_encode(['ok'=>true,'ref'=>$ex['ref']]); exit; } }
  }
  list($ok, $d) = paypal_capture_order($ppOid);
  if (!$ok) { echo json_encode(['ok'=>false,'error'=>'Payment could not be completed.']); exit; }
  $cu = current_user();
  $payer = is_array($d) ? ($d['payer'] ?? []) : [];
  $email = strtolower($payer['email_address'] ?? ($cu['email'] ?? ($_SESSION['m_lead_email'] ?? '')));
  $name = trim(($payer['name']['given_name'] ?? '').' '.($payer['name']['surname'] ?? '')) ?: trim(($cu['first_name'] ?? '').' '.($cu['last_name'] ?? ''));
  $addr = '';
  $ship = $d['purchase_units'][0]['shipping']['address'] ?? [];
  if ($ship) $addr = trim(($ship['address_line_1'] ?? '').' '.($ship['admin_area_2'] ?? '').' '.($ship['admin_area_1'] ?? '').' '.($ship['postal_code'] ?? ''));

  /* Source of truth: the amount PayPal ACTUALLY captured (never the mutable session). */
  $cap = $d['purchase_units'][0]['payments']['captures'][0] ?? [];
  $capturedAmt = isset($cap['amount']['value']) ? (float)$cap['amount']['value'] : (float)$t['total'];
  $captureId   = (string)($cap['id'] ?? '');

  $o = create_order(['email'=>$email,'name'=>$name,'address'=>$addr,'user_id'=>$cu['user_id'] ?? '',
    'items'=>$t['items'],'subtotal'=>$t['subtotal'],'discount'=>$t['discount']+$t['savings']+($t['qty_savings']??0),
    'shipping'=>$t['shipping'],'tax'=>$t['tax']??0,'tax_state'=>$t['tax_state']??'','total'=>$capturedAmt,'code'=>$t['code'],'is_subscription'=>$t['is_subscription'],'source'=>'paypal']);
  if (!$o) { echo json_encode(['ok'=>false,'error'=>'Order could not be saved.']); exit; }
  $_SESSION['mlast_ref'] = $o['ref'];

  $l = orders_db(); if ($l) {
    $st = mysqli_prepare($l, "update m_orders set status='paid', paypal_order_id=?, paypal_capture_id=? where ref=?");
    mysqli_stmt_bind_param($st,'sss',$ppOid,$captureId,$o['ref']); @mysqli_stmt_execute($st);
  }
  /* Payment confirmed -> credit the referrer's real e-wallet (flips pending commission to earned). */
  if (function_exists('commission_capture')) @commission_capture($o['ref']);
  if (function_exists('inventory_apply'))   @inventory_apply($o['ref']);   // decrement stock exactly once
  if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    @queue_order_confirmation($email, $name, $o['ref'], $t['items'], $t);
    $_SESSION['m_lead_email'] = $email;
    $l2 = mailer_db(); if ($l2) { $st2 = mysqli_prepare($l2, "update m_carts set status='recovered' where email=?"); mysqli_stmt_bind_param($st2,'s',$email); @mysqli_stmt_execute($st2); }
  }
  unset($_SESSION['mcart'], $_SESSION['msub'], $_SESSION['mcode']);
  echo json_encode(['ok'=>true,'ref'=>$o['ref']]);
  exit;
}
echo json_encode(['ok'=>false,'error'=>'Unknown action.']);
