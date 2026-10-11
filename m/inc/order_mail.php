<?php
declare(strict_types=1);

require_once __DIR__.'/mailer.php';

function order_payment_link_email(mysqli $db, string $orderRef): bool
{
    $orderRef = strtoupper(trim($orderRef));
    if ($orderRef === '') return false;
    $stmt = mysqli_prepare($db, "SELECT ref,email,name,status,payment_status,total,currency FROM m_orders WHERE ref=? LIMIT 1");
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 's', $orderRef);
    if (!mysqli_stmt_execute($stmt)) return false;
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$order || !filter_var((string)$order['email'], FILTER_VALIDATE_EMAIL)) return false;
    /* Only an order that is still reserved AND unpaid gets a payment link (never a cancelled or paid one). */
    if (!in_array((string)$order['status'], ['reserved','pending'], true) || !in_array((string)$order['payment_status'], ['unpaid','pending','reserved'], true)) return false;
    $base = app_url();
    if ($base === '') return false;
    $link = $base.'/m/order.php?ref='.rawurlencode((string)$order['ref']);
    $amount = strtoupper((string)($order['currency'] ?? 'USD')).' '.number_format((float)($order['total'] ?? 0), 2);
    $body = '<p style="margin:0 0 14px">Your Upward order <b>'.esc($order['ref']).'</b> is reserved and waiting for payment.</p>'
        . '<p style="margin:0 0 14px">Amount due: <b>'.esc($amount).'</b>. Use the secure order page to choose an available payment method or upload proof where applicable.</p>';
    $html = email_layout('Complete your reserved order.', $body, ['label' => 'Pay for your order', 'url' => $link]);
    return mail_enqueue(
        (string)$order['email'],
        (string)($order['name'] ?? ''),
        'account_payment_link',
        'Complete payment for Upward order '.$order['ref'],
        $html,
        'payment-link:'.$order['ref']
    );
}
