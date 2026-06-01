<?php
/* Add / remove items in the modern store's session cart, then redirect. */
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
$cart = $_SESSION['mcart'] ?? [];

if (isset($_GET['remove'])) {
  unset($cart[(int)$_GET['remove']]);
} elseif (isset($_GET['ids'])) {                       // concierge "add routine" (comma list)
  foreach (explode(',', $_GET['ids']) as $i) { $i=(int)$i; if ($i>0) $cart[$i] = ($cart[$i] ?? 0) + 1; }
} elseif (isset($_GET['id'])) {
  $i = (int)$_GET['id']; $q = max(1, (int)($_GET['qty'] ?? 1));
  if ($i > 0) $cart[$i] = ($cart[$i] ?? 0) + $q;
}

$_SESSION['mcart'] = $cart;
header('Location: /m/cart.php');
exit;
