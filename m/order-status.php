<?php
/*
 * Order status without signing in ("Track my order").
 *
 * Checkout creates no account, so most customers have nothing to sign in to. This page shows one
 * order, read-only, to a visitor who proves the order is theirs in one of two ways:
 *   1. the signed link from an order email or the thank-you page (order_status_link() in
 *      inc/order_mail.php: HMAC with APP_SECRET, the same signing as the receipt link), or
 *   2. the order number AND the email used at checkout, typed into the form below.
 * Either one is remembered in the visitor's session for two hours and the browser is sent on to a
 * plain address (?o=<order number>), so the signature never sits in the address bar, in analytics
 * or in a Referer header. Changing the order number in that address opens nothing: only orders
 * this session has proved are shown.
 *
 * It shows the order number, status, items, totals, carrier and tracking number, and the delivery
 * city, state and country. It never shows the street address, phone or email. Its one button,
 * "Buy again", puts the order's products back in this visitor's bag as one-time lines: it never
 * starts Smartship (that needs the signed-in reorder, m/reorder.php) and changes nothing on the
 * order. While the order is on its way the page reloads itself every two minutes. Signed-in
 * customers keep their own pages (account.php, order.php); the ownership rule there is not
 * touched by this page.
 */
$PTITLE = 'Track my order';
$PDESC = 'See where your Upward order is with your order number and the email you used at checkout.';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/orders.php';

const ORDER_STATUS_NOT_FOUND = 'We could not find an order with that order number and email address. Please check both and try again.';
const ORDER_STATUS_LOOKUPS = 10;      /* lookups allowed per address ... */
const ORDER_STATUS_WINDOW = 900;      /* ... in this many seconds */
const ORDER_STATUS_REMEMBER = 7200;   /* how long a proved order stays open in this session */
/* "Buy again" is offered on a paid order that is still open. A reserved order is not paid yet (its own link pays it), and a
   canceled, refunded or returned order is closed. */
const ORDER_STATUS_BUY_AGAIN = ['paid', 'processing', 'shipped', 'out_for_delivery', 'delivered'];
/* The page reloads itself every two minutes while the order is on its way, so a customer who leaves it open sees it move. */
const ORDER_STATUS_REFRESH = ['paid', 'processing', 'shipped', 'out_for_delivery'];
const ORDER_STATUS_REFRESH_SECONDS = 120;

/* An order number as typed: any case, with or without spaces, "#" or the UP- prefix. '' when it cannot be one. */
function order_status_ref_clean($raw): string
{
    $ref = strtoupper((string)preg_replace('/[\s#]+/', '', is_string($raw) ? $raw : ''));
    if (preg_match('/^[A-Z0-9]{8}$/', $ref)) $ref = 'UP-'.$ref;
    return preg_match('/^[A-Z0-9-]{4,24}$/', $ref) ? $ref : '';
}

/* Where the order is going, without the street: city, state, country. Checkout saves the address as
   "street, City State ZIP, Country" (PayPal leaves the country off), so the city is whatever sits in
   front of the state in one of the last two parts. Nothing else is read: the part before the first
   comma is always street, and a "city" with a digit in it could be one too and is left out. */
function order_status_destination(array $order): string
{
    $state = trim((string)($order['ship_state'] ?? ''));
    $code = strtoupper(trim((string)($order['ship_country'] ?? ''))) ?: strtoupper(trim((string)($order['country_code'] ?? '')));
    $country = ($code !== '' && function_exists('country_get')) ? (string)(country_get($code)['name'] ?? '') : '';
    $city = '';
    if ($state !== '') {
        foreach (array_reverse(array_slice(array_slice(explode(',', (string)($order['address'] ?? '')), 1), -2)) as $part) {
            if (preg_match('/^\s*(.+?)\s+'.preg_quote($state, '/').'(?:\s+[A-Za-z0-9 -]{1,12})?\s*$/iu', $part, $m)) { $city = trim($m[1]); break; }
        }
        if ($city !== '' && (preg_match('/\d/', $city) || mb_strlen($city) > 60)) $city = '';
    }
    return implode(', ', array_filter([$city, $state, $country], static function ($part) { return $part !== ''; }));
}

/* "Buy again": the products of one order that can be bought today, as product id => quantity. Only the product and the
   quantity are read, so a Smartship line comes back as a one-time line. A retired or unavailable product is left out by
   the same product() check m/reorder.php uses, and so is a line with no quantity. */
function order_status_buy_again_lines(mysqli $db, int $orderId): array
{
    $lines = [];
    $stmt = $db->prepare('SELECT product_id,qty FROM m_order_items WHERE order_id=? ORDER BY id');
    if (!$stmt) return [];
    $stmt->bind_param('i', $orderId);
    if (!$stmt->execute()) return [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $pid = (int)$row['product_id']; $qty = (int)$row['qty'];
        if ($pid <= 0 || $qty <= 0 || !product($pid)) continue;   /* skip retired products, as m/reorder.php does */
        $lines[$pid] = min(20, ($lines[$pid] ?? 0) + $qty);
    }
    return $lines;
}

/* Adds those lines to a bag the way m/add.php adds a product: up to 20 of one product, and one pack per bag, so a pack
   goes in at quantity one and takes the place of any other pack (pack_into_bag(); where the Brand Partner program runs,
   Standard and Premium add up and a first pack already used is left out). The Smartship choices ($_SESSION['msub']) are not read
   or written. */
function order_status_bag_add(array $cart, array $lines): array
{
    foreach ($lines as $pid => $qty) {
        $pid = (int)$pid; $qty = (int)$qty;
        $row = $qty > 0 ? product($pid) : null;
        if (!$row) continue;
        if (product_is_enrollment_pack($row)) {   /* a retail bundle goes back in like a bottle */
            $refused = pack_bag_refusal($row);
            if ($refused === '') $cart = pack_into_bag($cart, $row, $qty);
            else $_SESSION['pack_refused'] = $refused;   /* the bag page says why */
            continue;
        }
        $cart[$pid] = min(20, (int)($cart[$pid] ?? 0) + $qty);
    }
    return $cart;
}

$db = db();
$loadOrder = static function (string $ref) use ($db): ?array {
    if (!$db || $ref === '') return null;
    $stmt = $db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('s', $ref);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
};

/* Orders this browser has proved are its own (signed link, or order number plus email), with the time each one lapses. */
$proved = [];
foreach ((array)($_SESSION['m_order_status'] ?? []) as $provedRef => $until) if ((int)$until > time()) $proved[(string)$provedRef] = (int)$until;
$remember = static function (string $ref) use (&$proved): void {
    unset($proved[$ref]);
    $proved[$ref] = time() + ORDER_STATUS_REMEMBER;
    $proved = array_slice($proved, -5, null, true);
    $_SESSION['m_order_status'] = $proved;
};

$ref = order_status_ref_clean($_GET['o'] ?? '');
$expires = is_string($_GET['x'] ?? null) ? $_GET['x'] : '';
$signature = is_string($_GET['s'] ?? null) ? $_GET['s'] : '';
$error = ''; $order = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['act'] ?? '') === 'buy_again') {
    /* "Buy again" on an order this session has proved. It fills the bag and nothing else: product and quantity only, so
       it never switches Smartship on (re-enrolling Smartship is why m/reorder.php needs a sign-in and a token). Without
       the form token, or for an order this session has not proved, nothing changes and the visitor is sent back. */
    public_storefront_guard();
    $buyRef = order_status_ref_clean($_POST['ref'] ?? '');
    $buyOrder = (csrf_ok($_POST['csrf'] ?? '') && $buyRef !== '' && isset($proved[$buyRef])) ? $loadOrder($buyRef) : null;
    $buyStatus = $buyOrder ? strtolower(trim((string)$buyOrder['status'])) : '';
    $buyLines = ($buyOrder && in_array($buyStatus, ORDER_STATUS_BUY_AGAIN, true)) ? order_status_buy_again_lines($db, (int)$buyOrder['id']) : [];
    if (!$buyLines) {
        header('Location: /m/order-status.php'.($buyRef !== '' ? '?o='.rawurlencode($buyRef) : ''), true, 303);
        exit;
    }
    $_SESSION['mcart'] = order_status_bag_add((array)($_SESSION['mcart'] ?? []), $buyLines);
    header('Location: /m/cart.php', true, 303);
    exit;
} elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    /* The form: the order number AND the checkout email must both match. Every miss gets the same sentence, whether or
       not the order number exists, and an email alone never finds anything. */
    $ref = order_status_ref_clean($_POST['order'] ?? '');
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif (!rate_limit(rate_key('order-status'), ORDER_STATUS_LOOKUPS, ORDER_STATUS_WINDOW)) {
        http_response_code(429);
        $error = 'Too many attempts. Please wait 15 minutes, then try again.';
    } else {
        $found = ($ref !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) ? $loadOrder($ref) : null;
        if ($found && hash_equals(strtolower(trim((string)$found['email'])), $email)) {
            $remember((string)$found['ref']);
            header('Location: /m/order-status.php?o='.rawurlencode((string)$found['ref']), true, 303);
            exit;
        }
        $error = ORDER_STATUS_NOT_FOUND;
    }
} elseif ($signature !== '' || $expires !== '') {
    /* The signed link from an email or the thank-you page. It names one order; a changed order number, expiry or
       signature does not verify. */
    $found = ($ref !== '' && order_status_link_valid($ref, $expires, $signature)) ? $loadOrder($ref) : null;
    if ($found) {
        $remember((string)$found['ref']);
        header('Location: /m/order-status.php?o='.rawurlencode((string)$found['ref']), true, 303);
        exit;
    }
    http_response_code(404);
    $error = 'This link has expired or is not valid. Enter your order number and email address to see your order.';
    $ref = '';
} elseif ($ref !== '' && isset($proved[$ref])) {
    $order = $loadOrder($ref);
} elseif ($ref === '' && logged_in()) {
    header('Location: /m/account.php');   /* signed-in customers: their orders, as before */
    exit;
}

header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

if (!$order) {
    $signIn = '/m/login.php?next='.urlencode($ref !== '' ? '/m/order.php?ref='.$ref : '/m/account.php');
    require_once __DIR__.'/inc/header.php';
    ?>
<section><div class="auth-wrap" style="grid-template-columns:minmax(0,1fr);max-width:540px">
  <div class="auth-card">
    <h1>Track my order</h1>
    <p style="color:var(--muted);font-size:.95rem;line-height:1.5;margin-bottom:1.5rem"><?= ($ref !== '' && $error === '')
      ? 'To open order '.esc($ref).', enter the email address you used at checkout.'
      : 'Enter the order number from your confirmation email and the email address you used at checkout.' ?></p>
    <?php if ($error !== ''): ?><div class="auth-alert" role="alert"><?= esc($error) ?></div><?php endif; ?>
    <form method="post" action="/m/order-status.php">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <div class="field"><label for="os-order">Order number</label>
        <input id="os-order" name="order" type="text" placeholder="UP-XXXXXXXX" autocomplete="off" autocapitalize="characters" maxlength="24" value="<?= esc($ref) ?>" required></div>
      <div class="field"><label for="os-email">Email used at checkout</label>
        <input id="os-email" name="email" type="email" autocomplete="email" maxlength="190" required></div>
      <button class="btn" type="submit">Show my order</button>
    </form>
    <?php if (!logged_in()): ?><p class="auth-meta">Have an account? <a href="<?= esc($signIn) ?>">Sign in</a> to see all your orders.</p><?php endif; ?>
    <p class="auth-meta">Can't find your order number? <a href="/m/contact.php">Contact us</a> and we will look it up.</p>
  </div>
</div></section>
    <?php
    require_once __DIR__.'/inc/footer.php';
    exit;
}

/* ---- one order, read-only ---- */
$items = [];
$itemStmt = $db->prepare('SELECT name,qty,price,is_sub FROM m_order_items WHERE order_id=? ORDER BY id');
if ($itemStmt) {
    $orderId = (int)$order['id'];
    $itemStmt->bind_param('i', $orderId);
    if ($itemStmt->execute()) $items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
$cur = (string)($order['currency'] ?: 'USD');
$fmt = static function ($amount) use ($cur) { return money_in((float)$amount, $cur); };
$status = strtolower(trim((string)$order['status']));
$labels = ['reserved'=>'Reserved', 'paid'=>'Paid', 'processing'=>'Processing', 'shipped'=>'Shipped', 'out_for_delivery'=>'Out for delivery', 'delivered'=>'Delivered',
    'cancelled'=>'Canceled', 'canceled'=>'Canceled', 'refunded'=>'Refunded', 'returned'=>'Returned'];
$statusLabel = $labels[$status] ?? us_label(ucfirst($status));
$closed = in_array($status, ['cancelled', 'canceled', 'refunded', 'returned'], true);
$nodes = ['Order received', 'Processing', 'Shipped', 'Out for delivery', 'Delivered'];
/* a paid order has been received and is not being worked on yet: only "Order received" is ticked until it is processing */
$idx = ['reserved'=>0, 'paid'=>0, 'processing'=>1, 'shipped'=>2, 'out_for_delivery'=>3, 'delivered'=>4][$status] ?? 0;
$buyAgain = storefront_enabled() && in_array($status, ORDER_STATUS_BUY_AGAIN, true) && order_status_buy_again_lines($db, (int)$order['id']);
$refresh = in_array($status, ORDER_STATUS_REFRESH, true);
$when = !empty($order['created_at']) ? date('M j, Y', strtotime((string)$order['created_at'])) : '';
$tracking = trim((string)($order['tracking_number'] ?? ''));
$carrier = trim((string)($order['carrier'] ?? ''));
$pickup = strncmp((string)($order['fulfillment_location'] ?? ''), 'stockist:', 9) === 0;
$destination = order_status_destination($order);
$bank = ($status === 'reserved' && function_exists('bank_transfer_instructions')) ? bank_transfer_instructions($order) : ['available' => false];
$PTITLE = 'Order '.$order['ref'];
require_once __DIR__.'/inc/header.php';
?>
<style>
.ord-wrap{max-width:880px;margin:0 auto;padding:30px 20px 70px}
.ord-head{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:6px}
.ord-time{display:flex;justify-content:space-between;margin:24px 0 30px;position:relative}
.ord-time::before{content:"";position:absolute;top:13px;left:7%;right:7%;height:3px;background:var(--line)}
.ord-time .n{position:relative;text-align:center;flex:1;font-size:.78rem;color:var(--muted)}
.ord-time .n .dot{width:28px;height:28px;border-radius:50%;background:#fff;border:3px solid var(--line);margin:0 auto 8px;display:grid;place-items:center;color:#fff;font-size:.8rem}
.ord-time .n.done .dot{background:var(--forest);border-color:var(--forest)}
.ord-time .n.done{color:var(--ink);font-weight:600}
.ord-panel{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:24px;margin-bottom:18px}
.ord-row{display:flex;justify-content:space-between;gap:16px;padding:.5rem 0;border-bottom:1px solid var(--line);font-size:.94rem}.ord-row:last-child{border-bottom:0}
</style>
<section id="order-status"><div class="ord-wrap">
  <div class="ord-head">
    <div>
      <p class="eyebrow">Order <?= esc($order['ref']) ?></p>
      <h1 style="font-family:var(--font);font-weight:500;font-size:2rem;color:var(--ink)">Order status</h1>
      <p style="color:var(--muted)"><?= $when !== '' ? 'Placed '.esc($when).' &middot; ' : '' ?><b><?= esc($statusLabel) ?></b></p>
    </div>
    <?php if ($buyAgain): ?>
    <form class="ord-buy-again" method="post" action="/m/order-status.php">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="buy_again"><input type="hidden" name="ref" value="<?= esc($order['ref']) ?>">
      <button class="btn btn-teal" type="submit">Buy again</button>
    </form>
    <?php endif; ?>
  </div>

  <?php if ($status === 'reserved'): ?>
    <div class="ord-panel"><b>This order is reserved and nothing has been charged.</b>
      <p style="margin:.4rem 0 0"><?php if (!empty($bank['available']) && !empty($bank['open'])): ?>Pay by bank transfer with the account details in your reservation email. Your order ships once the payment is confirmed.<?php else: ?>We email you a payment link as soon as online payment opens.<?php if (function_exists('order_pay_url')): ?> <a href="<?= esc(order_pay_url((string)$order['ref'])) ?>" style="font-weight:600;text-decoration:underline">Pay for this order now</a>.<?php endif; ?><?php endif; ?></p></div>
  <?php endif; ?>
  <?php if ($closed): ?>
    <div class="ord-panel" style="text-align:center;color:var(--clay)"><b>This order was <?= esc(strtolower($statusLabel)) ?>.</b></div>
  <?php else: ?>
    <div class="ord-time">
      <?php foreach ($nodes as $i => $node): ?>
        <div class="n <?= $i <= $idx ? 'done' : '' ?>"><div class="dot"><?= $i <= $idx ? '&#10003;' : '' ?></div><?= esc($node) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($tracking !== ''): ?>
    <div class="ord-panel">
      <h3 style="font-family:var(--font);margin-bottom:.6rem">Tracking</h3>
      <div class="ord-row"><span>Carrier</span><b><?= esc($carrier !== '' ? $carrier : '-') ?></b></div>
      <div class="ord-row"><span>Tracking number</span><b><?= esc($tracking) ?></b></div>
      <div style="margin-top:.9rem"><a class="btn btn-teal" href="<?= esc(order_carrier_track_url($carrier, $tracking)) ?>" target="_blank" rel="noopener noreferrer">Track shipment &#8599;</a></div>
    </div>
  <?php elseif (!$closed && !$pickup): ?>
    <div class="ord-panel" style="color:var(--muted)">The carrier and tracking number appear here as soon as your order ships. We email them to you too.</div>
  <?php endif; ?>

  <div class="ord-panel">
    <h3 style="font-family:var(--font);margin-bottom:.8rem">Items</h3>
    <?php foreach ($items as $it): ?>
      <div class="ord-row"><span><?= esc($it['name']) ?> &times; <?= (int)$it['qty'] ?><?= !empty($it['is_sub']) ? ' <span class="subtag" style="font-size:.6rem">&#8635; Subscription</span>' : '' ?></span><b><?= esc($fmt((float)$it['price'] * (int)$it['qty'])) ?></b></div>
    <?php endforeach; ?>
    <div class="ord-row" style="margin-top:.6rem"><span>Subtotal</span><b><?= esc($fmt($order['subtotal'])) ?></b></div>
    <?php if ((float)$order['discount'] > 0): ?><div class="ord-row" style="color:var(--clay)"><span>Discount</span><b>&minus;<?= esc($fmt($order['discount'])) ?></b></div><?php endif; ?>
    <div class="ord-row"><span>Shipping</span><b><?= ((float)$order['shipping'] == 0) ? 'FREE' : esc($fmt($order['shipping'])) ?></b></div>
    <?php if ((float)($order['tax'] ?? 0) > 0): ?><div class="ord-row"><span><?= esc(notify_tax_label($order)) ?></span><b><?= esc($fmt($order['tax'])) ?></b></div><?php endif; ?>
    <div class="ord-row" style="font-family:var(--font);font-weight:600;font-size:1.1rem;color:var(--ink)"><span>Total</span><b><?= esc($fmt($order['total'])) ?></b></div>
    <?php if ((float)($order['amount_refunded'] ?? 0) > 0): ?><div class="ord-row" style="color:var(--clay)"><span>Refunded</span><b><?= esc($fmt($order['amount_refunded'])) ?></b></div><?php endif; ?>
  </div>

  <div class="ord-panel">
    <h3 style="font-family:var(--font);margin-bottom:.6rem"><?= $pickup ? 'Pickup' : 'Delivery' ?></h3>
    <?php if ($pickup): ?>
      <p style="color:var(--ink)">You collect this order from your stockist.</p>
    <?php else: ?>
      <p style="color:var(--ink)"><?= esc($destination !== '' ? $destination : 'The address you gave at checkout.') ?></p>
      <p style="color:var(--muted);font-size:.88rem;margin-top:.4rem">For your privacy this page leaves out the street address.</p>
    <?php endif; ?>
    <p style="color:var(--muted);font-size:.88rem;margin-top:.6rem">A question about this order? <a href="/m/contact.php?topic=order" style="color:var(--forest);font-weight:600">Contact us</a> with the order number.</p>
  </div>
  <?php if ($refresh): /* inc/header.php has no way to add a tag to <head>, so this does the work of a meta refresh: reload after
     two minutes, but only while the page is on screen. A tab in the background reloads when it is opened again. */ ?>
  <script id="order-status-refresh">(function(){var wait=<?= (int)ORDER_STATUS_REFRESH_SECONDS ?>*1000;function shown(){return document.visibilityState!=='hidden';}
  setTimeout(function(){if(shown()){location.reload();return;}document.addEventListener('visibilitychange',function(){if(shown())location.reload();});},wait);})();</script>
  <?php endif; ?>
</div></section><!-- /order-status -->
<?php require_once __DIR__.'/inc/footer.php'; ?>
