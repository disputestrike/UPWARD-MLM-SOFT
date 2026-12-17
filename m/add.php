<?php
/* Add / remove items in the modern store's session cart, then redirect. */
require_once __DIR__.'/inc/auth.php';          // session + current_user (for abandoned-cart snapshots)
public_storefront_guard();
@include_once __DIR__.'/inc/mailer.php';
@include_once __DIR__.'/inc/offers.php';  // promo_lookup() for admin-managed codes
require_once __DIR__.'/inc/track_php.php';  // track_cart_add_payload(): the AddToCart event for what was really added
$cart = $_SESSION['mcart'] ?? [];
$added = [];   /* product_id => how many this request put in the bag (a full line or a pack already there adds nothing) */

if (isset($_GET['code'])) {
  /* Codes cannot be guessed at speed: after 20 codes that matched nothing in an hour, one address waits (security review
     2026-12-03). Only misses count, so shoppers who share one mobile network address and type real codes are never
     stopped. */
  if (function_exists('rate_limit_blocked') && rate_limit_blocked(rate_key('promo-miss'), 20)) { $_SESSION['mcode_err'] = '1'; unset($_SESSION['mcode']); header('Location: /m/cart.php'); exit; }
  $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_GET['code']));
  if (promotions_enabled() && $c !== '' && function_exists('promo_lookup') && promo_lookup($c)) { $_SESSION['mcode'] = $c; unset($_SESSION['mcode_err']); }
  else {
    /* Only a currently approved partner code can create attribution. */
    require_once __DIR__.'/inc/partners.php';
    if ($c !== '' && partner_capture_referral($c)) {
      unset($_SESSION['mcode_err'], $_SESSION['mcode']);
    } else {
      /* neither a promo nor a partner code: this is the try that counts toward the limit above */
      if (function_exists('rate_limit')) rate_limit(rate_key('promo-miss'), 20, 3600);
      $_SESSION['mcode_err'] = $c ?: '1'; unset($_SESSION['mcode']);
    }
  }
  header('Location: /m/cart.php'); exit;
}
if (isset($_GET['clearcode'])) { unset($_SESSION['mcode'], $_SESSION['mcode_err']); header('Location: /m/cart.php'); exit; }

/* Packs: one pack per person, so a bag holds at most one pack, quantity one. Adding a
   different pack replaces the one already in the bag. Where the Brand Partner program runs, a first pack stands alone and
   is refused to someone who has had a pack; Standard and Premium add up like bottles (inc/plan_shop.php). */
$addToCart = function(array &$cart, int $id, int $qty) {
  $p = product($id);
  if (!$p) { if (($hidden = pack_hidden_note($id)) !== '') $_SESSION['pack_refused'] = $hidden; return false; }
  if (product_is_enrollment_pack($p)) {   /* a retail bundle is not a Brand Partner pack: it adds like a bottle */
    $refused = pack_bag_refusal($p);
    if ($refused !== '') { $_SESSION['pack_refused'] = $refused; return false; }
    $before = $cart;
    $cart = pack_into_bag($cart, $p, $qty);
    foreach (array_diff_key($before, $cart) as $gone => $was) unset($_SESSION['msub'][$gone]);
    return true;
  }
  $cart[$id] = min(20, ($cart[$id] ?? 0) + $qty);   /* up to 20 of one product, the same limit the bag applies */
  return true;
};

/* Removing a line or switching Smartship on carries the session token: a link on another site must not change a shopper's
   bag or start a subscription intent (audit 2026-10-18, gap 14). A plain add-to-bag link needs none. */
$tokenOk = csrf_ok((string)($_GET['t'] ?? ''));
$redirect = '/m/cart.php';
if (isset($_GET['subset'])) {
  /* Switch a line in the bag between Smartship and one-time, without touching its quantity: ?subset=<id>&sub=1|0, or
     ?subset=all&sub=0 to make every line one-time (checkout's "Buy one-time instead"). It carries the session token like a
     remove. Turning Smartship on asks the same questions as an add: a bottle that may be on Smartship, a shopper it is
     offered to, never a pack or bundle. The shopper goes back to the page they came from. */
  $subset = (string)$_GET['subset']; $wantSub = (string)($_GET['sub'] ?? '') === '1';
  if ($tokenOk) {
    if ($subset === 'all') { if (!$wantSub) unset($_SESSION['msub']); }
    elseif (ctype_digit($subset) && isset($cart[(int)$subset])) {
      $sid = (int)$subset; $srow = product($sid);
      if (!$wantSub) unset($_SESSION['msub'][$sid]);
      elseif ($srow && !product_is_pack($srow) && smartship_eligible($srow) && smartship_offered()) $_SESSION['msub'][$sid] = 1;
    }
  }
  $back = (string)($_SERVER['HTTP_REFERER'] ?? '');
  $backPath = (string)(parse_url($back, PHP_URL_PATH) ?? '');
  $backHost = (string)(parse_url($back, PHP_URL_HOST) ?? '');
  $ownHost = (string)(parse_url((string)($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: (string)($_SERVER['HTTP_HOST'] ?? ''));
  if (strncmp($backPath, '/m/', 3) === 0 && $backPath !== '/m/add.php' && ($backHost === '' || strcasecmp($backHost, preg_replace('/:\d+$/', '', $ownHost)) === 0)) {
    $query = (string)(parse_url($back, PHP_URL_QUERY) ?? '');
    $redirect = $backPath.($query !== '' ? '?'.$query : '');
  }
} elseif (isset($_GET['remove'])) {
  $rid = (int)$_GET['remove']; if ($tokenOk) { unset($cart[$rid]); unset($_SESSION['msub'][$rid]); }
} elseif (isset($_GET['set'])) {
  /* The bag's and the drawer's quantity control (go-live audit 2026-11-12, #75): set a line that is already in the bag to
     1 to 20, the same limit an add applies. It carries the session token like a remove. A pack stays at one (one pack
     per person; Standard and Premium can be more than one where the program runs), a product that is not in the bag is not added, and taking a line out is the Remove control's job. */
  $sid = (int)$_GET['set']; $srow = $sid > 0 ? product($sid) : null;
  if ($tokenOk && $srow && isset($cart[$sid]) && (!product_is_enrollment_pack($srow) || pack_max_quantity($srow) > 1)) $cart[$sid] = max(1, min(20, (int)($_GET['qty'] ?? 1)));
} elseif (isset($_GET['restore'])) {
  /* The button in an abandoned-bag email (inc/mailer.php, bag_restore_url()): a signed link that puts the saved bag back
     in whatever browser opens it. Only what is still on sale comes back, a line already in this bag is left as it is,
     and nothing about the person is set from the link. It sends no AddToCart: nothing new was chosen. */
  if (function_exists('bag_restore_items')) foreach (bag_restore_items((int)$_GET['restore'], (string)($_GET['t'] ?? '')) as $rid => $rq) {
    if (!isset($cart[$rid])) $addToCart($cart, (int)$rid, (int)$rq);
  }
} elseif (isset($_GET['ids'])) {                       // concierge "add routine" (comma list)
  foreach (explode(',', (string)$_GET['ids']) as $i) { $i=(int)$i; $before = (int)($cart[$i] ?? 0); if ($i>0 && $addToCart($cart, $i, 1)) $added[$i] = ($added[$i] ?? 0) + max(0, (int)$cart[$i] - $before); }
} elseif (isset($_GET['id'])) {
  $i = (int)$_GET['id']; $q = max(1, min(20, (int)($_GET['qty'] ?? 1)));
  $row = $i > 0 ? product($i) : null;
  /* A bottle whose label sets a short program (smartship_eligible() in inc/smartship.php) is never sent on Smartship. A
     request to add one as a Smartship line is refused here on the server: nothing is added, any Smartship choice left on
     the line is cleared, and its product page says why. A hand-made link cannot start a monthly delivery of it. */
  if ($row && ($_GET['sub'] ?? '') === '1' && !smartship_eligible($row)) {
    unset($_SESSION['msub'][$i]);
    $_SESSION['msub_refused'] = ['id' => $i, 'at' => time()];
    if (isset($_GET['ajax'])) {   /* the drawer script treats this as "not added" and loads the page below instead */
      http_response_code(409);
      header('Content-Type: application/json; charset=utf-8');
      header('Cache-Control: no-store');
      echo json_encode(['ok' => false, 'count' => array_sum(array_map('intval', $cart)), 'message' => smartship_refusal_text($row).' Nothing was added to your bag.'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
      exit;
    }
    header('Location: /m/product.php?id='.$i.'#buyForm');
    exit;
  }
  $before = (int)($cart[$i] ?? 0);
  if ($i > 0 && $addToCart($cart, $i, $q)) {
    $added[$i] = max(0, (int)$cart[$i] - $before);
    $packLine = product_is_pack($row ?: []);   /* a pack is a one-time order, never Smartship */
    /* only a request carrying the token changes the line's Smartship choice (on or off); a plain add-to-bag link leaves it
       as it was. A pack, a short-program bottle, or a shopper Smartship is not offered to (smartship_offered() in
       inc/smartship.php: switched off, or a country where a renewal cannot be charged), is always a one-time line. A
       hand-made Smartship request from such a shopper is added one-time, and the bag says so in plain words. */
    if ($packLine || !smartship_offered() || ($row && !smartship_eligible($row))) {
      if (!$packLine && $row && smartship_eligible($row) && (($_GET['sub'] ?? '') === '1' || isset($_SESSION['msub'][$i]))) $_SESSION['msub_dropped'][$i] = 'country';
      unset($_SESSION['msub'][$i]);
    }
    elseif (isset($_GET['sub']) && $tokenOk) { if ($_GET['sub'] === '1') $_SESSION['msub'][$i] = 1; else unset($_SESSION['msub'][$i]); }
  }
}

$_SESSION['mcart'] = $cart;
if (function_exists('snapshot_cart_if_known')) @snapshot_cart_if_known();
/* AddToCart is sent once per add, after it succeeded, with what was added: the drawer sends it from this reply; a plain
   add (no script, or the sticky bar's button) leaves it for the bag page to send. A quantity change or a remove sends none. */
$addEvent = track_cart_add_payload($added);
if (isset($_GET['ajax'])) {   /* the bag drawer: the same numbers as the bag page, without leaving the page */
  require_once __DIR__.'/inc/drawer.php';
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode(['count' => array_sum(array_map('intval', $cart)), 'html' => cart_drawer_html(), 'added' => $addEvent], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  exit;
}
if ($addEvent) track_queue_browser_event('AddToCart', $addEvent);
header('Location: '.$redirect);
exit;
