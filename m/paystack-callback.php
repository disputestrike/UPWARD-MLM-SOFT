<?php
declare(strict_types=1);

/* Return from Paystack. Paystack sends the customer here with ?reference= (and ?trxref=).
   The transaction is verified server to server and settled through the paid-order pipeline;
   the browser's word is never taken for it. The webhook settles the same payment if the
   customer never comes back, and whichever arrives second is a no-op. */
$PTITLE = 'Payment';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/payments.php';
require_once __DIR__.'/inc/paystack.php';

$reference = strtoupper(trim((string)($_GET['reference'] ?? ($_GET['trxref'] ?? ''))));
$db = orders_db();
$intent = ($db && preg_match('/^PI-[A-F0-9]{24}$/', $reference)) ? payment_intent_load($db, $reference, false, 'paystack') : null;
$ownSession = $intent && hash_equals((string)($_SESSION['m_paystack_ref'] ?? ''), $reference);

function paystack_callback_success(string $orderRef, array $intent, bool $ownSession): void
{
    /* Bank apps and in-app browsers often hand the return link to another browser, which has no session and, for a
       guest, no account. That visitor holds the payment reference, so they are taken to the order through its signed
       order-status link instead of a thank-you page that would answer "Order not found" (audit 2026-11-12, #91). */
    if (!$ownSession && !(function_exists('current_user') && current_user()) && function_exists('order_status_link') && ($status = order_status_link($orderRef)) !== '') {
        header('Location: '.$status, true, 303);
        exit;
    }
    if ($ownSession) {
        $_SESSION['mlast_ref'] = $orderRef;
        $customer = json_decode((string)$intent['customer_snapshot'], true);
        if (is_array($customer)) {
            $email = strtolower((string)($customer['email'] ?? ''));
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['m_lead_email'] = $email;
                /* only a checkout asked the marketing question; "Pay now" on a reserved order did not, and must not read as a withdrawal */
                if (function_exists('consent_record') && array_key_exists('marketing', $customer) && empty($customer['pay_now'])) @consent_record($email, !empty($customer['marketing']), 'checkout');
            }
        }
        /* "Pay now" on a reserved order paid that order: the bag in this session is something else and is kept */
        $paidCart = json_decode((string)$intent['cart_snapshot'], true);
        if (is_array($paidCart) && (string)($paidCart['pays_order_ref'] ?? '') !== '') unset($_SESSION['m_paystack_ref'], $_SESSION['m_open_intent']);
        else unset($_SESSION['mcart'], $_SESSION['msub'], $_SESSION['mcode'], $_SESSION['mtax_state'], $_SESSION['m_paystack_ref'], $_SESSION['m_checkout_earnings'], $_SESSION['m_open_intent']);
    }
    header('Location: /m/thankyou.php?ref='.rawurlencode($orderRef), true, 303);
    exit;
}

$title = 'We could not find that payment';
$message = 'This payment link is not recognized. If money left your account, contact support with your bank receipt and we will trace it.';
$retry = false;
$retryUrl = '/m/checkout.php'; $retryLabel = 'Back to checkout';
if ($intent) {
    $orderRef = (string)$intent['order_ref'];
    /* "Pay now" on a reserved order: the customer knows the order by its own number, and tries again from its pay page */
    $paysCart = json_decode((string)$intent['cart_snapshot'], true);
    if (is_array($paysCart) && preg_match('/^UP-[A-F0-9]{8}$/', (string)($paysCart['pays_order_ref'] ?? ''))) {
        $orderRef = (string)$paysCart['pays_order_ref'];
        $retryUrl = function_exists('order_pay_url') ? order_pay_url($orderRef) : '/m/order.php?ref='.rawurlencode($orderRef);
        $retryLabel = 'Back to your order';
    }
    if ($intent['status'] === 'captured') paystack_callback_success($orderRef, $intent, $ownSession);
    if ($intent['status'] === 'manual_review') {
        $title = 'Your payment is being checked';
        $message = 'Paystack reported a payment for order '.$orderRef.' that needs a quick manual check before we confirm it. Do not pay again; we will email you.';
    } elseif (!rate_limit(rate_key('paystack-callback'), 30, 3600)) {
        $title = 'Please wait a few minutes';
        $message = 'This page has been checked many times in the last hour, so it is paused for up to an hour. Your payment, if made, is still confirmed automatically and we email you when it is.';
    } elseif ($intent['status'] === 'failed') {
        /* The checkout was closed on our side. Paystack is asked all the same: a payment that landed late becomes the
           order (or is parked for a person), and the page never says "nothing was taken" on a guess. */
        $late = paystack_settle_if_paid($reference);
        if (!empty($late['paid'])) paystack_callback_success((string)$late['ref'], $intent, $ownSession);
        if (!empty($late['review'])) {
            $title = 'Your payment is being checked';
            $message = 'We received your payment for order '.$orderRef.'. It needs a check by our team before we confirm it. Do not pay again; we will email you.';
        } else {
            $title = 'This checkout has closed';
            $message = 'The checkout for order '.$orderRef.' expired or was closed before a payment was confirmed. Return to your bag to try again. If money has left your account, contact us with your bank receipt before paying again and we will trace it.';
            $retry = true;
        }
    } else {
        $verify = paystack_verify($reference);
        $data = is_array($verify['data'] ?? null) ? $verify['data'] : [];
        $status = strtolower((string)($data['status'] ?? ''));
        if ($verify['ok'] && $status === 'success') {
            $hash = hash('sha256', (string)json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $result = payment_finalize_paystack($reference, $data, substr('verify:'.(string)($data['id'] ?? '').':'.substr($hash, 0, 16), 0, 127), 'PAYSTACK.VERIFY.SUCCESS', $hash);
            if (!empty($result['ok'])) paystack_callback_success((string)$result['ref'], $intent, $ownSession);
            $title = 'Your payment is being confirmed';
            $message = 'Paystack received your payment for order '.$orderRef.'. We are confirming it now; do not pay again. You will get an email as soon as it is confirmed.';
        } elseif ($verify['ok'] && $status === 'failed') {
            paystack_checkout_failed($reference, 'paystack_failed');
            $title = 'The payment did not go through';
            $message = 'Paystack declined the payment for order '.$orderRef.'. Nothing was taken. You can try again with another card or method.';
            $retry = true;
        } elseif ($verify['ok'] && $status === 'abandoned') {
            /* left unpaid: the products go back on sale now instead of staying held until the checkout expires */
            paystack_checkout_failed($reference, 'paystack_abandoned');
            $title = 'The payment was not completed';
            $message = 'The payment for order '.$orderRef.' was not completed and nothing was charged. Your bag is as you left it: return to checkout to try again.';
            $retry = true;
        } elseif ($verify['ok']) {
            $title = 'The payment was not completed';
            $message = 'The payment for order '.$orderRef.' was not completed. If you finished paying, it will be confirmed automatically within a few minutes. Otherwise return to your bag to try again.';
            $retry = true;
        } else {
            $title = 'We could not reach Paystack';
            $message = 'We could not confirm the payment for order '.$orderRef.' just now. If you paid, it will be confirmed automatically; do not pay again. Refresh this page in a minute to check.';
        }
    }
}
require_once __DIR__.'/inc/header.php';
?>
<section><div class="wrap empty" style="max-width:640px">
  <h3><?= esc($title) ?></h3>
  <p style="margin:.6rem 0 1.2rem"><?= esc($message) ?></p>
  <?php if ($retry): ?><a class="btn btn-teal" href="<?= esc($retryUrl) ?>"><?= esc($retryLabel) ?></a><?php endif; ?>
  <a class="btn btn-out" href="/m/shop.php">Continue shopping</a>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
