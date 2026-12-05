<?php
$PTITLE = 'Thank You';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/offers.php';
require_once __DIR__.'/inc/track_php.php';
require_once __DIR__.'/inc/partners.php';
require_once __DIR__.'/inc/bank_transfer.php';
require_once __DIR__.'/inc/person_auth.php';
$ref = strtoupper(trim((string)($_GET['ref'] ?? '')));
$l = orders_db(); $order = null; $items = [];
if ($ref && $l) {
  $st = mysqli_prepare($l, "select * from m_orders where ref=? limit 1");
  mysqli_stmt_bind_param($st, 's', $ref); mysqli_stmt_execute($st);
  $order = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if ($order) { $q = mysqli_query($l, "select * from m_order_items where order_id=".(int)$order['id']); while ($r = mysqli_fetch_assoc($q)) $items[] = $r; }
}
if (!$order) { require_once __DIR__.'/inc/header.php'; echo '<section><div class="wrap empty"><h3>Order not found</h3><p style="margin:.6rem 0 1.2rem">We couldn\'t find that order.</p><a class="btn" href="/m/shop.php">Continue shopping</a></div></section>'; require_once __DIR__.'/inc/footer.php'; exit; }
$cu = current_user();
/* Only reveal full order PII to the person who placed it (just-checked-out session) or the
   logged-in owner — order refs are short and must not leak email/name/items to anyone. */
$owns = (!empty($_SESSION['mlast_ref']) && $_SESSION['mlast_ref'] === $order['ref'])
     || ($cu && (string)($cu['user_id'] ?? '') !== '' && (string)$order['user_id'] === (string)($cu['user_id'] ?? ''))
     || ($cu && !empty($cu['email']) && strtolower($cu['email']) === strtolower($order['email']) && customer_email_verified((string)$cu['email']))   /* by email only once verified, as on m/order.php (audit 2026-11-12, #47) */
     || (function_exists('business_current_person') && ($tyPartner = business_current_person()) && (string)($tyPartner['legacy_distributor_id'] ?? '') !== '' && (string)$order['user_id'] === (string)$tyPartner['legacy_distributor_id']);
$paid = in_array(($order['status'] ?? ''), ['paid','processing','shipped','out_for_delivery','delivered'], true);
$bankTransfer = bank_transfer_instructions($order);
$cur = (string)($order['currency'] ?: 'USD');
$fmt = static function ($amount) use ($cur) { return money_in((float)$amount, $cur); };
if (!$owns) {
  http_response_code(404);
  require_once __DIR__.'/inc/header.php';
  echo '<section><div class="wrap empty"><h3>Order not found</h3><p style="margin:.6rem 0 1.2rem">Sign in to the account that placed the order to view it.</p><a class="btn" href="/m/login.php">Sign in</a></div></section>';
  require_once __DIR__.'/inc/footer.php'; exit;
}
$partnerProfile = $cu ? partner_profile_for_user($cu['user_id'] ?? '') : null;
$refLink = $partnerProfile ? canonical_base_url().'/m/register.php?ref='.rawurlencode($partnerProfile['partner_ref']) : '';
/* Server-side Purchase (Meta CAPI + first-party m_events). event_id keyed to the order ref
   so a page refresh de-dups instead of double-counting. Never breaks the page. The products go with it
   (content_ids, contents, num_items), the same as the browser copy below. The payment confirmation usually sent it
   already (ad_purchase_signal in inc/track_php.php): the order records that, and this page then sends nothing. */
$purchaseEventId = track_purchase_event_id((string)$order['ref']);
$purchaseProps = track_purchase_props($order, $items);
if ($paid) {
  $tyClaim = ad_purchase_claim($l, (string)$order['ref']);
  if ($tyClaim !== false) {
    $tySent = @track_server('Purchase', ['event_id' => $purchaseEventId, 'email' => $order['email']] + $purchaseProps);
    if ($tyClaim) ad_purchase_record($l, (string)$order['ref'], (string)($tySent['capi'] ?? ''));
  }
}
/* The browser copy is sent once per order: a refresh of this page, after the browser already sent it, sends nothing.
   It is also the Google Ads purchase conversion (send_to GOOGLE_ADS_ID/GOOGLE_ADS_PURCHASE_LABEL, value, currency,
   transaction_id) and TikTok's CompletePayment, both sent by upwTrack in inc/analytics.php, only for a paid order. */
$purchaseInBrowser = $paid && !(($__evl = events_db()) && track_seen($__evl, $purchaseEventId, 'web'));
require_once __DIR__.'/inc/header.php';
?>
<?php /* A cancelled, expired or refunded order gets a plain heading and a way to order again: no green tick, no
   "Thank you" (go-live audit 2026-11-12, #127). */
$tyClosed = in_array((string)($order['status'] ?? ''), ['cancelled','canceled','refunded'], true); ?>
<section class="ty-hero"><div class="wrap">
  <?php if ($tyClosed): $tyRefunded = (string)$order['status'] === 'refunded'; ?>
  <p class="eyebrow">Order <?= esc($order['ref']) ?></p>
  <h1 data-ty="closed">This order was <?= $tyRefunded ? 'refunded' : 'canceled' ?>.</h1>
  <p class="lead"><?= $tyRefunded ? 'The refund goes back to the way you paid.' : 'Nothing was charged for it.' ?> To order again, add the products to your bag and check out.</p>
  <p style="margin-top:1.2rem"><a class="btn btn-teal" href="/m/shop.php">Shop again</a></p>
  <?php else: ?>
  <div class="ty-check">&#10003;</div>
  <p class="eyebrow">Order <?= esc($order['ref']) ?></p>
  <h1>Thank you<?= $order['name'] ? ', '.esc(explode(' ', $order['name'])[0]) : '' ?>.</h1>
  <?php endif; ?>
  <?php if ($tyClosed): ?>
  <?php elseif ($paid): ?>
  <p class="lead">Your order is confirmed and a receipt is on its way to <b><?= esc($order['email']) ?></b>.</p>
  <?php elseif (!empty($bankTransfer['available']) && $bankTransfer['open']): ?>
  <p class="lead">Your order is <b>reserved</b> and nothing has been charged. Pay by bank transfer using the details below; we&rsquo;ve also emailed them to <b><?= esc($order['email']) ?></b>. Your order ships as soon as the payment is confirmed.</p>
  <?php elseif (in_array(($order['status'] ?? ''), ['cancelled','refunded'], true)): ?>
  <p class="lead">This order is <?= esc($order['status']) ?>.</p>
  <?php else: ?>
  <p class="lead">Your order is <b>reserved</b> at this price &mdash; you haven&rsquo;t been charged yet. We&rsquo;ll email <b><?= esc($order['email']) ?></b> a secure link to complete payment, and your order ships as soon as it&rsquo;s paid.</p>
  <?php endif; ?>
</div></section>
<?php if (!empty($bankTransfer['available']) && !$paid): ?>
<section style="padding-top:0"><div class="wrap" style="max-width:760px"><?= bank_transfer_instructions_html($bankTransfer) ?></div></section>
<?php endif; ?>

<section style="padding-top:0"><div class="wrap"><div class="ty-grid">
  <div class="csum">
    <h3 style="font-family:var(--font);font-weight:600;font-size:1.25rem;margin-bottom:1rem">Order summary</h3>
    <?php foreach ($items as $it): ?>
      <div class="acct-row"><span><?= esc($it['name']) ?> &times; <?= (int)$it['qty'] ?><?= $it['is_sub']?' <span class="subtag" style="font-size:.6rem">&#8635; Sub</span>':'' ?></span><b><?= esc($fmt((float)$it['price']*(int)$it['qty'])) ?></b></div>
    <?php endforeach; ?>
    <div class="line" style="margin-top:.7rem"><span>Subtotal</span><b><?= esc($fmt($order['subtotal'])) ?></b></div>
    <?php if ($order['discount']>0): ?><div class="line" style="color:var(--forest)"><span>Savings</span><b>&minus;<?= esc($fmt($order['discount'])) ?></b></div><?php endif; ?>
    <div class="line"><span>Shipping</span><b><?= (float)$order['shipping']==0?'FREE':esc($fmt($order['shipping'])) ?></b></div>
    <?php if ((float)($order['tax'] ?? 0) > 0): ?><div class="line"><span><?= esc(notify_tax_label($order)) ?></span><b><?= esc($fmt($order['tax'])) ?></b></div><?php endif; ?>
    <div class="tot"><span>Total</span><span><?= esc($fmt($order['total'])) ?></span></div>
    <?php $tyGuest = !$cu && !(function_exists('business_current_person') && business_current_person());   /* checkout creates no account: a guest gets the signed order-status link, not account links */ ?>
    <?php if ($tyGuest): ?><a class="btn btn-out" style="width:100%;justify-content:center;margin-top:1rem" href="<?= esc(order_status_url((string)$order['ref'])) ?>">Track this order</a>
    <?php else: ?><a class="btn btn-out" style="width:100%;justify-content:center;margin-top:1rem" href="/m/account.php">View in my account</a><?php endif; ?>
  </div>
  <div style="border:1px solid var(--line);border-radius:14px;padding:18px 20px;margin-top:16px">
    <h3 style="font-size:1.05rem;margin-bottom:.3rem">Know someone who might like Upward?</h3>
    <p style="color:var(--muted);font-size:.92rem;margin:0">Send them the link.</p>
    <?php $__tyUrl = share_url('/m/index.php'); echo share_buttons($__tyUrl, share_message('Have a look at Upward:', $__tyUrl), 'Upward'); ?>
  </div>
  <div class="ty-next">
    <?php if ($partnerProfile): ?><div class="ty-card">
      <h3>Your approved partner link</h3>
      <p>Use this link only under the current partner terms and disclosure policy.</p>
      <div class="reflink"><input id="refLink" value="<?= esc($refLink) ?>" readonly><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',1600)">Copy</button></div>
    </div><?php endif; ?>
    <?php /* A review is asked for once the order is paid, not on a reservation that has not been paid or delivered; the
       Smartship link shows only when this order had Smartship (go-live audit 2026-11-12, #106). */
    if ($paid): ?><div class="ty-card">
      <h3>Tell us how it goes</h3>
      <p>Leave a factual review to help Upward improve. Avoid medical or treatment claims.</p>
      <div class="cta2" style="margin-top:.4rem">
        <?php $firstPid = (int)($items[0]['product_id'] ?? 0); ?>
        <a class="btn btn-out" href="<?= $firstPid ? '/m/review.php?id='.$firstPid : '/m/account.php' ?>">Leave a review</a>
        <?php if (subscriptions_enabled() && !empty($order['is_subscription'])): ?><a class="btn btn-teal" href="/m/subscription.php">Manage subscriptions</a><?php endif; ?>
      </div>
    </div><?php endif; ?>
    <?= render_post_purchase($order) ?>
  </div>
</div></div></section>
<?php if ($purchaseInBrowser): ?>
<script>if (window.upwEvent) upwEvent('Purchase', <?= json_encode(['event_id' => $purchaseEventId] + $purchaseProps, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);</script>
<?php endif; ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
