<?php
declare(strict_types=1);
/* Pay for a pack reserved at enrollment. Open to the new Brand Partner (signed in, or with
   the signed link from their welcome email, before they have activated) and, read-only, to
   their sponsor. Bank transfer uses the PAYMENTS reservation (account, reference, proof
   upload); card payment goes through Paystack with the PAYMENTS functions. */
$PTITLE = 'Pay for your pack';
require_once __DIR__.'/inc/person_auth.php';
$db = db();
if (!$db) { http_response_code(503); exit('The Business Center is unavailable right now. Please try again shortly.'); }
$ref = strtoupper(trim((string)($_REQUEST['e'] ?? '')));
$linkExpires = trim((string)($_REQUEST['x'] ?? ''));
$linkSignature = strtolower(trim((string)($_REQUEST['s'] ?? '')));
$viaLink = $linkSignature !== '' && backoffice_pay_link_valid($ref, $linkExpires, $linkSignature);
$person = business_current_person();
$me = $person ? (string)$person['legacy_distributor_id'] : '';
$enrollment = backoffice_enrollment($db, $ref);
$isOwner = $enrollment && ($viaLink || ($me !== '' && hash_equals($me, (string)$enrollment['member_id'])));
$isSponsor = $enrollment && $me !== '' && hash_equals($me, (string)$enrollment['sponsor_id']);
if (!$enrollment || (!$isOwner && !$isSponsor)) {
    if (!$person && $linkSignature === '') { header('Location: /m/business-login.php'); exit; }
    http_response_code(404);
    $ACTIVE = 'business';
    require_once __DIR__.'/inc/header.php';
    echo backoffice_styles();
    echo '<main class="bo"><div class="wrap">'.backoffice_top('Pack payment').($person ? backoffice_nav('enroll', $person) : '')
        .'<div class="bo-err" role="alert">This payment page is not available. The link may have expired: sign in to the Business Center to pay for your pack, or ask your sponsor for a new link.</div>'
        .'<a class="btn btn-out" href="/m/business-login.php">Business Center sign-in</a></div></main>';
    require_once __DIR__.'/inc/footer.php';
    exit;
}
$actor = $isOwner ? ($me !== '' ? 'partner:'.$me : 'pay-link:'.(string)$enrollment['member_id']) : 'sponsor:'.$me;
$message = '';
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = (string)($_POST['act'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif (!rate_limit(rate_key('business-pay'), 20, 3600)) {
        $error = 'Too many attempts. Please wait a few minutes and try again.';
    } elseif ($act === 'paystack' && $isOwner) {
        $started = backoffice_pack_paystack_start($db, $enrollment, $actor);
        if ($started['ok']) {
            /* The thank-you page shows the order to the session that paid for it. */
            $_SESSION['mlast_ref'] = (string)$started['order_ref'];
            header('Location: '.$started['authorization_url'], true, 303);
            exit;
        }
        $error = (string)$started['message'];
    } elseif ($act === 'reserve' && ($isOwner || $isSponsor)) {
        $enrollment = backoffice_pack_reconcile($db, $enrollment, $actor);
        $reserve = backoffice_pack_reserve($db, $enrollment, $actor);
        if ($reserve['ok']) $message = (string)$reserve['message']; else $error = (string)$reserve['message'];
    } else {
        $error = 'That action is not available here.';
    }
    $enrollment = backoffice_enrollment($db, $ref) ?? $enrollment;
}
$view = backoffice_pack_view($db, $enrollment);
$enrollment = $view['enrollment'];
$order = $view['order'];
$status = (string)$enrollment['status'];
$currency = (string)($order['currency'] ?? $enrollment['currency']);
$fmt = static fn(float $amount): string => money_in($amount, $currency);
$name = (string)($view['person']['display_name'] ?? $enrollment['member_id']);
$hidden = '<input type="hidden" name="csrf" value="'.esc(csrf_token()).'"><input type="hidden" name="e" value="'.esc($ref).'">'
    .($viaLink ? '<input type="hidden" name="x" value="'.esc($linkExpires).'"><input type="hidden" name="s" value="'.esc($linkSignature).'">' : '');
$eventLabels = ['enrolled' => 'Enrolled', 'reserved' => 'Pack order reserved', 'payment_link_sent' => 'Payment link emailed', 'payment_link_failed' => 'Payment link email failed',
    'invite_sent' => 'Activation email sent', 'invite_failed' => 'Activation email failed', 'paystack_started' => 'Card payment started', 'paystack_closed' => 'Card payment not completed',
    'paystack_failed_to_start' => 'Card payment could not start', 'paid' => 'Paid', 'reservation_replaced' => 'Reservation replaced by the card payment',
    'reservation_cancel_failed' => 'Reservation could not be cancelled', 'reservation_lapsed' => 'Reservation released', 'duplicate_payment' => 'Paid twice: support will refund one'];
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top($isOwner ? 'Pay for your pack' : 'Pack order for '.$name, $isOwner ? 'Your first pack order, reserved at the member price.' : 'Member '.(string)$enrollment['member_id'].', enrolled by you.') ?>
  <?= $person ? backoffice_nav($isOwner ? 'orders' : 'enroll', $person) : '' ?>
  <?php if ($message): ?><div class="bo-ok" role="status"><?= esc($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>

  <?php if ($status === 'paid'): ?>
    <div class="bo-ok">This pack is paid<?= $order ? ' (order '.esc((string)$order['ref']).')' : '' ?>. <?= $isOwner ? 'It ships once the office has packed it; tracking appears under My orders.' : 'Their first cycle has started.' ?></div>
  <?php elseif ($status === 'no_order'): ?>
    <div class="bo-alert"><span>There is no reserved pack order right now<?= $order ? ': the reservation for order '.esc((string)$order['ref']).' was released before payment' : '' ?>. Reserve it again to pay.</span>
      <form method="post" action="/m/business-pay.php" data-busy="Reserving&hellip;"><?= $hidden ?><input type="hidden" name="act" value="reserve"><button class="btn btn-teal bo-sm" type="submit">Reserve the pack again</button></form></div>
  <?php endif; ?>

  <?php if ($order): ?>
  <section class="bo-card" aria-labelledby="ord-h"><h2 id="ord-h">Order <?= esc((string)$order['ref']) ?></h2>
    <?php foreach ($view['items'] as $item): ?><div class="bo-kv"><span><?= esc((string)$item['name']) ?> &times; <?= (int)$item['qty'] ?></span><b><?= esc($fmt((float)$item['price'] * (int)$item['qty'])) ?></b></div><?php endforeach; ?>
    <div class="bo-kv"><span>Delivery</span><span><?= (float)$order['shipping'] > 0 ? esc($fmt((float)$order['shipping'])) : 'Included' ?></span></div>
    <?php if ((float)$order['tax'] > 0): ?><div class="bo-kv"><span>VAT</span><span><?= esc($fmt((float)$order['tax'])) ?></span></div><?php endif; ?>
    <div class="bo-kv"><span><b>Total</b></span><b><?= esc($fmt((float)$order['total'])) ?></b></div>
    <div class="bo-kv"><span>PV</span><span><?= esc(number_format((float)$order['commissionable_bv'], 0)) ?></span></div>
    <div class="bo-kv"><span>Status</span><span class="bo-pill <?= esc(backoffice_pill_class((string)$order['status'])) ?>"><?= esc(backoffice_status_label((string)$order['status'])) ?></span></div>
    <?php if ($isOwner && $me !== '' && $status === 'paid'): ?><p style="margin-top:10px"><a href="/m/invoice.php?ref=<?= esc(rawurlencode((string)$order['ref'])) ?>">Printable invoice</a></p><?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($view['open']): ?>
    <section class="bo-card" aria-labelledby="pay-h"><h2 id="pay-h">How to pay</h2>
      <?php if ($view['intent'] && (string)$view['intent']['status'] === 'awaiting_capture' && (int)$view['intent']['live'] === 1): ?>
        <p class="bo-muted">A card payment was started. If you finished paying it is confirmed automatically within a few minutes; do not pay again by bank transfer.</p>
      <?php endif; ?>
      <?php if ($view['paystack'] && $isOwner): ?>
        <form method="post" action="/m/business-pay.php" data-busy="Opening Paystack&hellip;" style="margin-bottom:14px"><?= $hidden ?><input type="hidden" name="act" value="paystack">
          <button class="btn btn-teal" type="submit">Pay <?= esc($fmt((float)$order['total'])) ?> by card, bank or USSD</button>
          <p class="bo-muted bo-small">Secure payment through Paystack. You come straight back here.</p></form>
      <?php elseif ($view['paystack']): ?>
        <p class="bo-muted">They can pay by card through Paystack from their payment link or Business Center.</p>
      <?php endif; ?>
      <?php $cardLive = $view['intent'] && (string)$view['intent']['status'] === 'awaiting_capture' && (int)$view['intent']['live'] === 1; ?>
      <?php if (!empty($view['bank']['available']) && !$cardLive): ?>
        <?= bank_transfer_instructions_html($view['bank'], $isOwner) ?>
      <?php elseif (!$view['paystack']): ?>
        <p class="bo-empty">Online payment is not switched on for <?= esc((string)($view['country']['name'] ?? $currency)) ?> yet. The order stays reserved at this price; <a href="/m/business-support.php">contact support</a> to arrange payment.</p>
      <?php endif; ?>
    </section>
  <?php elseif ($view['proof_pending']): ?>
    <div class="bo-ok">We have the proof of your bank transfer and are checking it with the bank. We will email you when it is confirmed.</div>
  <?php endif; ?>

  <?php if ($isSponsor || ($isOwner && $me !== '')): ?>
  <section class="bo-card" aria-labelledby="hist-h"><h2 id="hist-h">History</h2>
    <?php if (!$view['events']): ?><p class="bo-empty">No steps recorded yet.</p>
    <?php else: ?><table class="bo-table"><thead><tr><th>When</th><th>Step</th><th>Order</th></tr></thead><tbody>
      <?php foreach ($view['events'] as $event): ?><tr><td data-label="When"><?= esc(backoffice_date((string)$event['created_at'], 'j M Y, H:i')) ?></td><td data-label="Step"><?= esc($eventLabels[(string)$event['event_type']] ?? (string)$event['event_type']) ?></td><td data-label="Order"><?= esc((string)$event['order_ref'] !== '' ? (string)$event['order_ref'] : '—') ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
    <?php if ($isSponsor && $status !== 'paid'): $share = backoffice_pay_link($ref); if ($share !== ''): ?>
      <label class="bo-muted" for="share-link">Payment link to share with <?= esc($name) ?></label>
      <div class="bo-copy"><input id="share-link" readonly value="<?= esc($share) ?>"><button class="btn btn-out bo-sm" type="button" data-copy="share-link">Copy</button></div>
    <?php endif; endif; ?>
  </section>
  <?php endif; ?>
  <?php if (!$person): ?><p class="bo-muted bo-small">Already activated your Business Center? <a href="/m/business-login.php">Sign in</a> to see your orders and team.</p><?php endif; ?>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
