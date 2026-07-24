<?php
/* Add / remove items in the modern store's session cart, then redirect. */
require __DIR__.'/inc/auth.php';          // session + current_user (for abandoned-cart snapshots)
public_storefront_guard();
@include __DIR__.'/inc/mailer.php';
@include_once __DIR__.'/inc/offers.php';  // promo_lookup() for admin-managed codes
$cart = $_SESSION['mcart'] ?? [];

$VALID_CODES = ['WELCOME10','UPWARD10','SAVE15','FREESHIP'];
if (isset($_GET['code'])) {
  $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_GET['code']));
  if (in_array($c, $VALID_CODES, true)) { $_SESSION['mcode'] = $c; unset($_SESSION['mcode_err']); }
  elseif ($c !== '' && function_exists('promo_lookup') && promo_lookup($c)) { $_SESSION['mcode'] = $c; unset($_SESSION['mcode_err']); }
  else {
    /* An ambassador's member ID doubles as a promo code: it attributes the sale's
       commission to them AND gives the friend an automatic welcome discount (cart_compute). */
    require_once __DIR__.'/inc/commission.php';
    if ($c !== '' && commission_user_type($c) !== '' && strcasecmp($c, (string)($_SESSION['m_uid'] ?? '')) !== 0) {
      $_SESSION['mref'] = $c; unset($_SESSION['mcode_err'], $_SESSION['mcode']);
    } else { $_SESSION['mcode_err'] = $c ?: '1'; unset($_SESSION['mcode']); }
  }
  header('Location: /m/cart.php'); exit;
}
if (isset($_GET['clearcode'])) { unset($_SESSION['mcode'], $_SESSION['mcode_err']); header('Location: /m/cart.php'); exit; }

if (isset($_GET['remove'])) {
  $rid = (int)$_GET['remove']; unset($cart[$rid]); unset($_SESSION['msub'][$rid]);
} elseif (isset($_GET['ids'])) {                       // concierge "add routine" (comma list)
  foreach (explode(',', $_GET['ids']) as $i) { $i=(int)$i; if ($i>0 && product($i)) $cart[$i] = ($cart[$i] ?? 0) + 1; }
} elseif (isset($_GET['id'])) {
  $i = (int)$_GET['id']; $q = max(1, (int)($_GET['qty'] ?? 1));
  if ($i > 0 && product($i)) {
    $cart[$i] = ($cart[$i] ?? 0) + $q;
    if (subscriptions_enabled() && isset($_GET['sub'])) { if ($_GET['sub'] === '1') $_SESSION['msub'][$i] = 1; else unset($_SESSION['msub'][$i]); }
    else unset($_SESSION['msub'][$i]);
  }
}

$_SESSION['mcart'] = $cart;
if (function_exists('snapshot_cart_if_known')) @snapshot_cart_if_known();
header('Location: /m/cart.php');
exit;
