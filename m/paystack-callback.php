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
    if ($ownSession) {
        $_SESSION['mlast_ref'] = $orderRef;
        $customer = json_decode((string)$intent['customer_snapshot'], true);
        if (is_array($customer)) {
            $email = strtolower((string)($customer['email'] ?? ''));
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['m_lead_email'] = $email;
                if (function_exists('consent_record')) @consent_record($email, !empty($customer['marketing']), 'checkout');
            }
        }
        unset($_SESSION['mcart'], $_SESSION['msub'], $_SESSION['mcode'], $_SESSION['mtax_state'], $_SESSION['m_paystack_ref'], $_SESSION['m_checkout_earnings']);
    }
    header('Location: /m/thankyou.php?ref='.rawurlencode($orderRef), true, 303);
    exit;
}

$title = 'We could not find that payment';
$message = 'This payment link is not recognised. If money left your account, contact support with your bank receipt and we will trace it.';
$retry = false;
if ($intent) {
    $orderRef = (string)$intent['order_ref'];
    if ($intent['status'] === 'captured') paystack_callback_success($orderRef, $intent, $ownSession);
    if ($intent['status'] === 'manual_review') {
        $title = 'Your payment is being checked';
        $message = 'Paystack reported a payment for order '.$orderRef.' that needs a quick manual check before we confirm it. Do not pay again; we will email you.';
    } elseif ($intent['status'] === 'failed') {
        $title = 'This checkout has closed';
        $message = 'The checkout for order '.$orderRef.' expired or was cancelled, and nothing was taken. Return to your bag to try again.';
        $retry = true;
    } elseif (!rate_limit(rate_key('paystack-callback'), 30, 3600)) {
        $title = 'Please wait a moment';
        $message = 'Too many checks in a short time. Your payment, if made, will still be confirmed automatically.';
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
  <?php if ($retry): ?><a class="btn btn-teal" href="/m/checkout.php">Back to checkout</a><?php endif; ?>
  <a class="btn btn-out" href="/m/shop.php">Continue shopping</a>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
