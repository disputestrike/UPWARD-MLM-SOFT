<?php
declare(strict_types=1);

/*
 * Receipts, credit notes and account emails.
 *
 *  - Signed document links: a customer (or guest) opens their receipt from an email without
 *    signing in. The link is an HMAC of the purpose, the order and an expiry, made with
 *    APP_SECRET; it opens that one document and nothing else.
 *  - One receipt/invoice/credit-note renderer, shared by invoice.php, receipt.php and
 *    credit-note.php.
 *  - notify_send(): the way every account email below is built and queued. Flow names start
 *    with account_, which makes them transactional (sent at once, never marketing). A failed
 *    email never fails the action that caused it.
 *  - Event emails. Events that happen inside a database transaction (refunds, weekly closes,
 *    payouts) are not emailed from inside it: notify_run_scans() runs from the scheduler after
 *    commit and queues each event once, de-duplicated by a key built from the event itself.
 */

/* ---------- signed document links ---------- */

function notify_doc_signature(string $purpose, string $orderRef, int $expires): string
{
    $secret = function_exists('bank_transfer_secret') ? bank_transfer_secret() : '';
    return $secret === '' ? '' : hash_hmac('sha256', 'doc|'.$purpose.'|'.strtoupper($orderRef).'|'.$expires, $secret);
}

/* A link to the receipt ('receipt') or credit note ('credit-note') of an order; '' when no
   secret is configured. Valid for a year by default. */
function notify_doc_link(string $purpose, string $orderRef, int $days = 365): string
{
    $page = $purpose === 'credit-note' ? 'credit-note.php' : 'receipt.php';
    $expires = time() + max(1, $days) * 86400;
    $signature = notify_doc_signature($purpose, $orderRef, $expires);
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    if ($signature === '' || $base === '') return '';
    return $base.'/m/'.$page.'?o='.rawurlencode(strtoupper($orderRef)).'&x='.$expires.'&s='.$signature;
}

function notify_doc_valid(string $purpose, string $orderRef, string $expires, string $signature): bool
{
    if (!preg_match('/^UP-[A-Z0-9]{8}$/', strtoupper($orderRef)) || !preg_match('/^[0-9]{9,11}$/', $expires) || !preg_match('/^[a-f0-9]{64}$/', $signature)) return false;
    if ((int)$expires < time()) return false;
    $expected = notify_doc_signature($purpose, $orderRef, (int)$expires);
    return $expected !== '' && hash_equals($expected, $signature);
}

/* ---------- receipt document ---------- */

function notify_order_load(mysqli $db, string $orderRef): ?array
{
    $sample = $GLOBALS['upward_email_sample_order'] ?? null;
    if (is_array($sample) && isset($sample['ref']) && strcasecmp((string)$sample['ref'], strtoupper(trim($orderRef))) === 0) return $sample;
    $stmt = $db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1');
    $ref = strtoupper(trim($orderRef));
    $stmt->bind_param('s', $ref);
    if (!$stmt->execute()) return null;
    $order = $stmt->get_result()->fetch_assoc();
    if (!$order) return null;
    $items = [];
    $it = $db->prepare('SELECT product_id,name,qty,price,unit_bv,line_bv,is_sub FROM m_order_items WHERE order_id=? ORDER BY id');
    $oid = (int)$order['id'];
    $it->bind_param('i', $oid);
    if ($it->execute()) { $res = $it->get_result(); while ($row = $res->fetch_assoc()) $items[] = $row; }
    $order['_items'] = $items;
    return $order;
}

/* "VAT" where VAT applies, else "Sales tax" with the state. */
function notify_tax_label(array $order): string
{
    $state = trim((string)($order['tax_state'] ?? ''));
    $country = strtoupper(trim((string)($order['country_code'] ?? '')));
    if ($state === 'VAT' || ($country !== '' && $country !== 'US')) return 'VAT';
    return 'Sales tax'.($state !== '' ? ' ('.$state.')' : '');
}

function notify_payment_label(string $provider): string
{
    $labels = ['paypal' => 'PayPal', 'paystack' => 'Paystack (card or transfer)', 'bank_transfer' => 'Bank transfer',
        'manual_verified' => 'Verified manual payment', 'earnings' => 'Earnings balance'];
    return $labels[$provider] ?? ($provider !== '' ? ucfirst(str_replace('_', ' ', $provider)) : '');
}

/*
 * The document as a full page. $mode: 'receipt' (opened from an email link), 'invoice' (signed in)
 * or 'credit-note'. $order carries its lines in '_items' (notify_order_load()).
 */
function receipt_document_html(array $order, string $mode = 'receipt'): string
{
    $currency = strtoupper((string)($order['currency'] ?: 'USD'));
    $m = static fn($v): string => esc(money_in((float)$v, $currency));
    $name = function_exists('company_setting') ? company_setting('legal_name', 'Upward Biotechnology International') : 'Upward Biotechnology International';
    $address = function_exists('company_setting') ? company_setting('address') : '';
    $support = function_exists('company_setting') ? company_setting('support_email') : '';
    $status = (string)($order['payment_status'] ?? '');
    $paid = !empty($order['paid_at']) || in_array($status, ['captured', 'paid', 'refunded', 'partially_refunded'], true);
    $refunded = (float)($order['amount_refunded'] ?? 0);
    $title = $mode === 'credit-note' ? 'Credit note' : ($mode === 'invoice' ? 'Invoice' : ($paid ? 'Receipt' : 'Order summary'));
    $reference = trim((string)($order['payment_reference'] ?? '')) ?: trim((string)($order['provider_transaction_id'] ?? ''));
    $date = (string)($order['paid_at'] ?: $order['created_at']);
    $pv = (float)($order['commissionable_bv'] ?? 0);
    $isPartnerOrder = trim((string)($order['purchaser_person_ref'] ?? '')) !== '' && $pv > 0;

    $rows = '';
    if ($mode !== 'credit-note') {
        foreach ((array)($order['_items'] ?? []) as $item) {
            $rows .= '<tr><td>'.esc($item['name']).(!empty($item['is_sub']) ? ' <span class="muted">Smartship</span>' : '').'</td><td class="r">'.(int)$item['qty'].'</td><td class="r">'.$m($item['price']).'</td><td class="r">'.$m((float)$item['price'] * (int)$item['qty']).'</td></tr>';
        }
    }
    $totals = '<tr><td>Subtotal</td><td class="r">'.$m($order['subtotal']).'</td></tr>';
    if ((float)$order['discount'] > 0) $totals .= '<tr><td>Discount'.(!empty($order['code']) ? ' ('.esc($order['code']).')' : '').'</td><td class="r">&minus;'.$m($order['discount']).'</td></tr>';
    $totals .= '<tr><td>Shipping</td><td class="r">'.((float)$order['shipping'] == 0 ? 'Free' : $m($order['shipping'])).'</td></tr>';
    if ((float)$order['tax'] > 0) $totals .= '<tr><td>'.esc(notify_tax_label($order)).'</td><td class="r">'.$m($order['tax']).'</td></tr>';
    $totals .= '<tr class="total"><td>Total</td><td class="r">'.$m($order['total']).'</td></tr>';
    if ($refunded > 0) $totals .= '<tr><td>Refunded</td><td class="r">&minus;'.$m($refunded).'</td></tr><tr class="total"><td>Net paid</td><td class="r">'.$m(max(0.0, (float)$order['total'] - $refunded)).'</td></tr>';

    $body = '';
    if ($mode === 'credit-note') {
        $body = '<table class="lines"><tbody><tr><td>Original order total</td><td class="r">'.$m($order['total']).'</td></tr>'
            .'<tr class="total"><td>Refunded to you</td><td class="r">'.$m($refunded).'</td></tr></tbody></table>'
            .'<p class="muted">Refunded to the original payment method'.(notify_payment_label((string)$order['payment_provider']) !== '' ? ' ('.esc(notify_payment_label((string)$order['payment_provider'])).')' : '').'. It can take 5 to 10 business days to show on your statement.</p>';
    } else {
        $body = '<table class="lines"><thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Unit</th><th class="r">Line</th></tr></thead><tbody>'.$rows.'</tbody></table>'
            .'<table class="totals"><tbody>'.$totals.'</tbody></table>';
    }

    $payBits = [];
    if (notify_payment_label((string)$order['payment_provider']) !== '') $payBits[] = '<b>Payment method:</b> '.esc(notify_payment_label((string)$order['payment_provider']));
    if ($reference !== '') $payBits[] = '<b>Payment reference:</b> '.esc($reference);
    $payBits[] = '<b>Payment status:</b> '.esc(us_label(ucfirst(str_replace('_', ' ', $status))));
    $payBits[] = '<b>Currency:</b> '.esc($currency);
    if ($isPartnerOrder && $mode !== 'credit-note') $payBits[] = '<b>PV earned:</b> '.esc(rtrim(rtrim(number_format($pv, 2), '0'), '.'));

    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
        .'<title>'.esc($title).' '.esc($order['ref']).' · '.esc($name).'</title><style>'
        .'body{font-family:Arial,Helvetica,sans-serif;color:#1c1a16;margin:0;background:#faf6ef;font-size:15px;line-height:1.5}'
        .'.page{max-width:820px;margin:24px auto;background:#fff;padding:34px;border:1px solid #e8e1d4;border-radius:10px}'
        .'.top{display:flex;justify-content:space-between;gap:20px;flex-wrap:wrap;border-bottom:3px solid #1c1a16;padding-bottom:16px;margin-bottom:18px}'
        .'.brand{font-size:22px;font-weight:700;color:#8a6420}.muted{color:#6b655c;font-size:13px}.r{text-align:right}'
        .'h1{margin:0;font-size:24px}.box{background:#faf6ef;border-radius:8px;padding:12px 14px;margin:0 0 16px}'
        .'table{width:100%;border-collapse:collapse;margin:0 0 14px}th{text-align:left;color:#6b655c;font-size:13px;border-bottom:1px solid #e8e1d4;padding:6px 4px}'
        .'td{padding:7px 4px;border-bottom:1px solid #eef0ed}.totals{max-width:380px;margin-left:auto}.total td{font-weight:700;font-size:16px;border-top:2px solid #1c1a16}'
        .'.actions{max-width:820px;margin:18px auto 0;text-align:right}.actions button{background:#1c1a16;color:#fff;border:0;border-radius:8px;padding:10px 18px;font-size:15px;font-weight:700;cursor:pointer}'
        .'@media print{body{background:#fff}.actions{display:none}.page{border:0;margin:0;padding:0}}'
        .'</style></head><body><div class="actions"><button onclick="window.print()">Print or save as PDF</button></div><main class="page">'
        .'<div class="top"><div><div class="brand">'.esc($name).'</div><div class="muted">'.nl2br(esc($address)).($support !== '' ? '<br>'.esc($support) : '').'</div></div>'
        .'<div class="r"><h1>'.esc($title).'</h1><div class="muted">Order '.esc($order['ref']).'</div><div class="muted">'.esc(substr($date, 0, 10)).'</div></div></div>'
        .'<div class="box"><b>Billed to</b><br>'.esc($order['name'] ?: $order['email']).'<br>'.esc($order['email']).($order['address'] ? '<br>'.nl2br(esc($order['address'])) : '').'</div>'
        .$body
        .'<div class="box">'.implode('<br>', $payBits).'</div>'
        .'<p class="muted">Questions about this order? '.($support !== '' ? 'Write to '.esc($support).' and quote the order number.' : 'Contact us and quote the order number.').'</p>'
        .'</main></body></html>';
}

/* ---------- sending ---------- */

function notify_first_name(string $name): string
{
    $first = trim((string)(preg_split('/\s+/', trim($name))[0] ?? ''));
    return mb_substr($first, 0, 40);
}

/* A sentence with {placeholders} filled by escaped values. The template itself is trusted text. */
function notify_fill(string $template, array $values): string
{
    $out = $template;
    foreach ($values as $key => $value) $out = str_replace('{'.$key.'}', esc((string)$value), $out);
    return $out;
}

/*
 * Build and queue one account email in the shared layout (m/inc/email_ui.php): heading, "Hi {first}," (or "Hi there,"),
 * the paragraphs, the button and "The Upward team". $paragraphs are trusted HTML (use notify_fill for anything with a
 * customer's values). $opts: preheader, eyebrow, cta2 (a text link under the button) and blocks (building blocks used as
 * the body in place of $paragraphs, for an email that needs rows or lists). Returns false, never throws, when it could
 * not queue.
 */
function notify_send(string $to, string $name, string $flow, string $subject, string $heading, array $paragraphs, ?array $cta, string $dedupe, array $opts = []): bool
{
    try {
        if (strncmp($flow, 'account_', 8) !== 0 || !filter_var($to, FILTER_VALIDATE_EMAIL) || !function_exists('mail_enqueue') || !function_exists('email_render')) return false;
        $blocks = isset($opts['blocks']) ? array_map('strval', (array)$opts['blocks']) : array_map(static fn($p): string => eui_p((string)$p), $paragraphs);
        $html = email_render([
            'heading' => $heading,
            'preheader' => (string)($opts['preheader'] ?? ''),
            'eyebrow' => (string)($opts['eyebrow'] ?? ''),
            'greeting' => email_first_name($name),
            'blocks' => $blocks,
            'cta' => $cta,
            'cta2' => is_array($opts['cta2'] ?? null) ? $opts['cta2'] : null,
            'signoff' => true,
        ]);
        return (bool)mail_enqueue($to, $name, $flow, $subject, $html, $dedupe);
    } catch (Throwable $error) {
        if (function_exists('log_error')) @log_error('notify_failed', $flow.': '.$error->getMessage());
        return false;
    }
}

/* ---------- customer events ---------- */

/* The customer's order was marked delivered (called by admin when the status changes). The email carries each
   product's directions as printed on its label (at most four products), one link to the review form for this order's
   first bottle (signed for this order, as feat/close-gap made it; the review request email follows weeks later), the
   order status and the receipt. */
function notify_order_delivered(mysqli $db, string $orderRef): bool
{
    $order = notify_order_load($db, $orderRef);
    if (!$order) return false;
    $ref = (string)$order['ref'];
    $receipt = notify_doc_link('receipt', $ref);
    $status = function_exists('order_status_link') ? order_status_link($ref) : '';   /* opens without signing in (m/inc/order_mail.php) */
    $uses = [];
    foreach ($order['_items'] as $item) {
        $pid = (int)($item['product_id'] ?? 0);
        if ($pid <= 0 || isset($uses[$pid]) || count($uses) >= 4) continue;
        $view = function_exists('email_product_view') ? email_product_view($pid, '') : [];
        $use = trim((string)($view['use'] ?? ''));
        if ($use === '') continue;
        $uses[$pid] = '<b>'.esc(trim((string)($view['name'] ?? '')) ?: (string)$item['name']).'</b><br>'.esc($use);
    }
    $blocks = [];
    if ($uses) {
        $blocks[] = eui_p(notify_fill('Your order {order_ref} was delivered. Here is how to take each product, as printed on its label:', ['order_ref' => $ref]));
        foreach ($uses as $html) $blocks[] = eui_p($html);
        $blocks[] = eui_p('Tip: keep the bottle where you will see it at the time the label gives.');
    } else {
        $blocks[] = eui_p(notify_fill('Your order {order_ref} was delivered. The directions are printed on every label.', ['order_ref' => $ref]));
    }
    /* the review form for this order's first bottle (a pack opens into its bottles), signed for this order */
    $first = $order['_items'][0] ?? null;
    if ($first && !empty($first['product_id'])) {
        if (!function_exists('review_link')) @include_once __DIR__.'/reviews.php';
        $reviewItems = function_exists('review_request_items') ? review_request_items($db, (int)($order['id'] ?? 0)) : [];
        $reviewLink = function_exists('review_link') ? review_link($ref, (int)($reviewItems[0]['pid'] ?? $first['product_id'])) : '';
        if ($reviewLink !== '') $blocks[] = eui_p('After a couple of weeks with it, tell others what you think: '.eui_link('write a review', $reviewLink).'.');
    }
    $blocks[] = eui_p('Anything missing or damaged? Reply to this email and we will put it right.');
    $links = [];
    if ($status !== '') $links[] = eui_link('Order status', $status);
    if ($receipt !== '') $links[] = eui_link('Receipt', $receipt);
    if ($links) $blocks[] = eui_p(implode(' &middot; ', $links));
    $view = $status !== '' ? $status : (function_exists('order_status_url') ? order_status_url($ref) : '');
    return notify_send((string)$order['email'], (string)$order['name'], 'account_order_delivered', 'Your Upward order '.$ref.' was delivered',
        'Your order arrived', [], $view !== '' ? ['label' => 'View your order', 'url' => $view] : null, 'delivered:'.$ref,
        ['preheader' => 'How to take what is in the box, straight from the label.', 'eyebrow' => 'Delivered', 'blocks' => $blocks]);
}

/* A bank-transfer proof was not accepted. The customer paid once, so the email says that the same receipt and bank
   reference can be uploaded again, and until when (the reservation's pay-by time, which a rejection moves to at least a
   day ahead). $key tells one rejection of an order from the next, so a second rejection is emailed too. */
function notify_proof_rejected(mysqli $db, string $orderRef, string $reason, string $key = ''): bool
{
    $order = notify_order_load($db, $orderRef);
    if (!$order) return false;
    $link = ''; $until = '';
    $info = function_exists('bank_transfer_instructions') ? bank_transfer_instructions($order) : ['available' => false];
    if (!empty($info['available']) && !empty($info['open'])) {
        $link = (string)$info['proof_url'];
        $until = (string)($info['deadline'] ?? '');
    } elseif (function_exists('bank_transfer_proof_link')) {
        $link = bank_transfer_proof_link((string)$order['ref'], time() + 3 * 86400);
    }
    $why = rtrim(trim($reason !== '' ? $reason : 'it could not be matched to a payment in our bank account'), '.');
    $paragraphs = [
        notify_fill('We could not accept the payment proof you sent for order {order_ref}.', ['order_ref' => $order['ref']]),
        notify_fill('Reason: {reason}.', ['reason' => $why]),
        'Your order is still reserved'.($until !== '' ? notify_fill(' until {until}', ['until' => $until]) : '').'. If your transfer went through, upload the same receipt and bank reference again. If something on it was wrong, upload the corrected one. The bank details and payment reference stay the same.',
    ];
    return notify_send((string)$order['email'], (string)$order['name'], 'account_payment_proof_rejected', 'Please send your payment proof again for order '.$order['ref'],
        'We need your payment proof again', $paragraphs, $link !== '' ? ['label' => 'Upload your proof', 'url' => $link] : null, 'proofrej:'.$order['ref'].':'.substr(md5($reason.'|'.$key), 0, 8),
        ['preheader' => 'Your order is still reserved. Here is what to send.']);
}

/* A payment arrived that could not be turned into an order by itself and is waiting for a person (Admin > Payments to
   review). The customer hears that the money reached us and that nothing more is needed from them. */
function notify_payment_under_review(string $email, string $name, string $orderRef, string $amountText): bool
{
    $paragraphs = [
        notify_fill('We received your payment of {amount} for order {order_ref}. Our team needs to check it before the order is confirmed. You do not need to do anything, and please do not pay again.', ['amount' => $amountText, 'order_ref' => $orderRef]),
        'We will email you as soon as it is confirmed. If the order cannot go ahead, the payment is refunded in full.',
    ];
    return notify_send($email, $name, 'account_payment_review', 'We are checking your payment for order '.$orderRef,
        'We are checking your payment', $paragraphs, null, 'payrev:'.$orderRef, ['preheader' => 'Your payment reached us. Please do not pay again.']);
}

/* ---------- owner alerts ---------- */

/* Where owner alerts go: OWNER_ALERT_EMAIL (Admin > Switches), else the support address. '' when neither is an email. */
function owner_alert_address(): string
{
    $to = function_exists('ops_value') ? ops_value('OWNER_ALERT_EMAIL') : '';
    if ($to === '' && function_exists('company_setting')) $to = (string)company_setting('support_email');
    return filter_var($to, FILTER_VALIDATE_EMAIL) ? (string)$to : '';
}

/*
 * One short email to the owner about something that needs a person. Same address, flow and layout as ops_alert()
 * (m/inc/lib.php). The difference is the key: ops_alert() allows one email per subject per hour, this one is queued
 * exactly once per $onceKey however often the code path runs (the email queue's own de-duplication).
 * An alert never carries a customer's street address, phone number or payment proof: the order number, the amount and
 * a link to the admin page are enough. $adminPath is a path on this site. Never throws.
 */
function owner_alert(string $onceKey, string $subject, string $body, string $adminPath = ''): bool
{
    try {
        $to = owner_alert_address();
        if ($to === '' || $onceKey === '') return false;
        if (!function_exists('mail_enqueue')) @include_once __DIR__.'/mailer.php';
        if (!function_exists('mail_enqueue') || !function_exists('email_render')) return false;
        $html = owner_alert_html($subject, $body, $adminPath);
        return (bool)mail_enqueue($to, 'Upward owner', 'account_ops_alert', '[Upward] '.$subject, $html, 'owner-alert:'.substr(hash('sha256', $onceKey), 0, 40));
    } catch (Throwable $error) {
        return false;
    }
}

/* Returns the owner alert HTML for a subject, body and optional admin link. */
function owner_alert_html(string $subject, string $body, string $adminPath = ''): string
{
    $base = function_exists('app_url') ? rtrim((string)app_url(), '/') : '';
    $cta = ($adminPath !== '' && $base !== '') ? ['label' => 'Open in admin', 'url' => $base.$adminPath] : null;
    /* the shared layout, without a greeting or sign-off: one paragraph per blank-line block of the body */
    $blocks = [];
    foreach (preg_split('/\n\s*\n/', trim($body)) as $part) if (trim($part) !== '') $blocks[] = eui_p(nl2br(esc(trim($part)), false));
    return email_render(['heading' => $subject, 'blocks' => $blocks, 'cta' => $cta]);
}

/* Money was taken but no order could be made from it (amount or merchant did not match, the payment came after its
   checkout closed and the stock had gone): it waits in Admin > Payments to review. */
function owner_alert_payment_review(string $orderRef, string $provider, string $code, float $amount, string $currency): bool
{
    $why = [
        'paid_after_intent_closed' => 'the payment arrived after its checkout had closed and the products were no longer in stock',
        'paid_after_another_pack' => 'it is for a first pack, which a person buys once, and this person already has a pack paid or waiting; it needs refunding',
        'paid_twice_after_retry' => 'the shopper paid, tried again and paid a second time; one of the two payments needs refunding',
        'captured_after_expiry' => 'the payment arrived after its checkout had expired',
        'amount_mismatch' => 'the amount paid is not the order total',
        'currency_mismatch' => 'the currency paid is not the order currency',
        'merchant_mismatch' => 'the payment names a different merchant account',
        'reserved_order_not_payable' => 'the reserved order it was for is no longer open',
    ][$code] ?? 'it could not be matched to the order ('.$code.')';
    $label = function_exists('notify_payment_label') ? notify_payment_label($provider) : $provider;
    $body = 'A '.($label !== '' ? $label.' ' : '').'payment of '.money_in($amount, $currency).' for order '.$orderRef.' has been received, but the order was not confirmed: '.$why.'.'
        ."\n\nIt is waiting in Admin > Payments to review. Check it with the payment provider, then confirm the order or refund the payment. The customer has been told we are checking it.";
    return owner_alert('payment-review:'.$orderRef.':'.$code, 'Payment to review: order '.$orderRef, $body, '/m/admin/payment-review.php');
}

/* A customer sent a proof of bank transfer: two people need to check it with the bank. */
function owner_alert_proof_submitted(string $orderRef, float $amount, string $currency, string $submissionRef = ''): bool
{
    $body = 'A customer says they have paid '.money_in($amount, $currency).' by bank transfer for order '.$orderRef.' and has sent a proof of payment.'
        ."\n\nOne person checks the bank account and marks it verified; a second person applies it. The order ships after that. The order is not canceled while the proof waits.";
    return owner_alert('proof:'.$orderRef.':'.$submissionRef, 'Bank transfer proof to check: order '.$orderRef, $body, '/m/admin/manual-payments.php');
}

/* Proofs that have waited more than a day: one reminder a day while any are waiting. Returns how many are waiting. */
function owner_alert_proofs_waiting(mysqli $db): int
{
    $res = $db->query("SELECT COUNT(*) n,MIN(submitted_at) oldest FROM m_manual_payment_submissions WHERE status IN ('submitted','verified') AND submitted_at < NOW() - INTERVAL 24 HOUR");
    $row = $res ? $res->fetch_assoc() : null;
    $count = (int)($row['n'] ?? 0);
    if ($count < 1) return 0;
    $body = $count.' proof'.($count === 1 ? '' : 's').' of payment '.($count === 1 ? 'has' : 'have').' waited more than 24 hours. The oldest was sent on '.substr((string)$row['oldest'], 0, 16).' UTC.'
        ."\n\nThese customers say they have paid and are waiting for their orders. Open Admin > Manual payments: one person verifies each transfer with the bank, a second person applies it.";
    owner_alert('proofs-waiting:'.gmdate('Y-m-d'), 'Payment proofs waiting more than 24 hours: '.$count, $body, '/m/admin/manual-payments.php');
    return $count;
}

/* Reviews waiting more than 48 hours for a decision in Admin > Reviews: one alert a day while any wait. Returns 1 when
   an alert was queued by this call, else 0. */
function owner_alert_reviews_waiting(mysqli $db): int
{
    $res = $db->query("SELECT COUNT(*) n,MIN(created_at) oldest FROM m_reviews WHERE status='pending' AND created_at < NOW() - INTERVAL 48 HOUR");
    $row = $res ? $res->fetch_assoc() : null;
    $count = (int)($row['n'] ?? 0);
    if ($count < 1) return 0;
    $body = $count.' customer review'.($count === 1 ? ' has' : 's have').' waited more than 48 hours for a decision. The oldest was written on '.substr((string)$row['oldest'], 0, 16).' UTC.'
        ."\n\nOpen Admin > Reviews. Approve each one, approve the rating only when it names a medical condition or medicine, or reject it for one of the listed reasons. A review is never rejected for its rating.";
    return owner_alert('reviews-waiting:'.gmdate('Y-m-d'), 'Reviews waiting more than 48 hours: '.$count, $body, '/m/admin/reviews.php') ? 1 : 0;
}
function notify_scan_reviews_waiting(mysqli $db): int
{
    return owner_alert_reviews_waiting($db);
}

/* The "New order alerts" switch (Admin > Switches). On unless it has been turned off. */
function owner_new_order_alerts_on(): bool
{
    return !function_exists('ops_value') || ops_value('NEW_ORDER_ALERTS') !== '0';
}

/* A short "new paid order" email, once per order: the order number, the amount and a link to the order in admin. */
function owner_alert_new_order(string $orderRef, float $amount, string $currency): bool
{
    if ($orderRef === '' || !owner_new_order_alerts_on()) return false;
    return owner_alert('new-order:'.$orderRef, 'New paid order '.$orderRef.': '.money_in($amount, $currency),
        'Order '.$orderRef.' is paid: '.money_in($amount, $currency).'. It is ready to pick, pack and ship.', '/m/admin/orders.php?q='.rawurlencode($orderRef));
}

/* The safety net for the alert above: any order paid in the last six hours that has not been announced yet, whichever
   way it was paid (card, bank transfer, a proof applied by staff, a Smartship renewal, earnings). */
function notify_scan_new_orders(mysqli $db): int
{
    if (!owner_new_order_alerts_on()) return 0;
    $sent = 0;
    $res = $db->query("SELECT ref,total,currency FROM m_orders WHERE payment_status='captured' AND paid_at>=NOW()-INTERVAL 6 HOUR ORDER BY id LIMIT 200");
    if (!$res) return 0;
    while ($row = $res->fetch_assoc()) {
        if (owner_alert_new_order((string)$row['ref'], (float)$row['total'], (string)($row['currency'] ?: 'USD'))) $sent++;
    }
    return $sent;
}

/* ---------- is the scheduler running? ---------- */

/* Minutes without a finished scheduler run before it counts as stopped. The scheduler runs every 15 minutes. */
const SCHEDULER_LATE_MINUTES = 45;

/*
 * When the scheduled jobs last ran (m_cron_runs; a run that was skipped because another was in progress does not
 * count). The scheduler releases unpaid stock holds, expires bank-transfer reservations and sends queued email, so
 * when it stops the shop slowly reads "Sold out" and nobody is told (go-live audit 2026-11-12, #66 and #120).
 * ['state' => ok|late|never|unknown, 'last_run_at' => 'Y-m-d H:i:s' (UTC) or '', 'minutes_ago' => int|null]
 */
function scheduler_status(?mysqli $db): array
{
    $unknown = ['state' => 'unknown', 'last_run_at' => '', 'minutes_ago' => null];
    if (!$db) return $unknown;
    try {
        $res = $db->query("SELECT MAX(finished_at) last_run,TIMESTAMPDIFF(MINUTE,MAX(finished_at),NOW()) mins FROM m_cron_runs WHERE status IN ('ok','failed')");
        if (!$res) return $unknown;
        $row = $res->fetch_assoc();
        if (!$row || $row['last_run'] === null) return ['state' => 'never', 'last_run_at' => '', 'minutes_ago' => null];
        $mins = max(0, (int)$row['mins']);
        return ['state' => $mins > SCHEDULER_LATE_MINUTES ? 'late' : 'ok', 'last_run_at' => (string)$row['last_run'], 'minutes_ago' => $mins];
    } catch (Throwable $error) {
        return $unknown;
    }
}

/* "12 minutes ago", "3 hours ago", "2 days ago". */
function scheduler_ago(int $minutes): string
{
    if ($minutes < 1) return 'less than a minute ago';
    if ($minutes < 120) return $minutes.' minute'.($minutes === 1 ? '' : 's').' ago';
    if ($minutes < 2880) return intdiv($minutes, 60).' hours ago';
    return intdiv($minutes, 1440).' days ago';
}

/* The Launch checklist row, as [label, ok, note]. */
function scheduler_launch_row(?mysqli $db): array
{
    $s = scheduler_status($db);
    $fix = ' Keep CRON_IN_CONTAINER=1 on the server (or add a Railway cron that runs "php m/cron.php" every 15 minutes), then check Admin > Scheduled jobs.';
    if ($s['state'] === 'ok') $note = 'Last ran '.scheduler_ago((int)$s['minutes_ago']).' ('.$s['last_run_at'].' UTC). It releases unpaid stock holds, closes unpaid bank-transfer orders and sends queued email.';
    elseif ($s['state'] === 'late') $note = 'Last ran '.scheduler_ago((int)$s['minutes_ago']).' ('.$s['last_run_at'].' UTC). It has stopped: unpaid holds are not being released and queued email is not going out.'.$fix;
    elseif ($s['state'] === 'never') $note = 'It has not run yet. Until it does, unpaid holds are never released and queued email is not sent.'.$fix;
    else $note = 'Could not read the run history (m_cron_runs). Run the database migrations.';
    return ['The scheduler has run in the last '.SCHEDULER_LATE_MINUTES.' minutes', $s['state'] === 'ok', $note];
}

/* Tell the owner, once, when the scheduler has stopped. Called from pages that are opened whether or not it runs
   (health.php, checkout): the scheduler cannot report its own silence. "Once" is per stoppage: the key is the time of
   the last run, so a scheduler that starts again and stops again is reported again. A scheduler that has never run is
   reported once holds are overdue, not on a fresh install that has simply not reached its first run. */
function scheduler_watch(?mysqli $db): array
{
    $s = scheduler_status($db);
    try {
        if ($s['state'] === 'late') {
            owner_alert('scheduler-stopped:'.$s['last_run_at'], 'The scheduler has stopped',
                'The scheduled jobs last ran '.scheduler_ago((int)$s['minutes_ago']).' ('.$s['last_run_at'].' UTC). They should run every 15 minutes.'
                ."\n\nWhile they are stopped, stock held for unpaid checkouts is not released (products drift to Sold out), unpaid bank-transfer orders are not closed and queued email is not sent."
                ."\n\nKeep CRON_IN_CONTAINER=1 on the server, or add a Railway cron that runs \"php m/cron.php\" every 15 minutes. Admin > Scheduled jobs shows each run and can run them now.", '/m/admin/scheduled-jobs.php');
        } elseif ($s['state'] === 'never' && $db) {
            $res = $db->query("SELECT COUNT(*) FROM m_payment_intents WHERE status IN ('initiating','awaiting_capture','awaiting_transfer') AND expires_at < NOW() - INTERVAL ".SCHEDULER_LATE_MINUTES." MINUTE");
            if ($res && (int)($res->fetch_row()[0] ?? 0) > 0) {
                owner_alert('scheduler-stopped:never', 'The scheduler has never run',
                    'Unpaid checkouts are past their hold time and nothing has released their stock, because the scheduled jobs have never run on this site.'
                    ."\n\nKeep CRON_IN_CONTAINER=1 on the server, or add a Railway cron that runs \"php m/cron.php\" every 15 minutes. Admin > Scheduled jobs can run them now.", '/m/admin/scheduled-jobs.php');
            }
        }
    } catch (Throwable $error) { /* watching never breaks the page that asked */ }
    return $s;
}

/* ---------- scans (run from the scheduler, after commit) ---------- */

/* Refunds recorded in the last two weeks. Each adjustment is emailed once. */
function notify_scan_refunds(mysqli $db): int
{
    $sent = 0;
    $res = $db->query("SELECT id,order_ref,amount,currency FROM m_payment_adjustments WHERE kind IN ('refund_full','refund_partial') AND created_at>=NOW()-INTERVAL 14 DAY ORDER BY id LIMIT 200");
    if (!$res) return 0;
    while ($row = $res->fetch_assoc()) {
        $order = notify_order_load($db, (string)$row['order_ref']);
        if (!$order) continue;
        $currency = (string)($row['currency'] ?: $order['currency']);
        $m = notify_refund_message($order, (float)$row['amount'], $currency);
        if (notify_send((string)$order['email'], (string)$order['name'], 'account_refund_issued', $m['subject'],
            $m['heading'], $m['paragraphs'], $m['cta'], 'refund:'.(int)$row['id'], $m['opts'])) $sent++;
    }
    return $sent;
}

/* Returns the refund message fields from an order and adjustment amount. */
function notify_refund_message(array $order, float $amount, string $currency): array
{
    $credit = notify_doc_link('credit-note', (string)$order['ref']);
    $method = notify_payment_label((string)$order['payment_provider']);
    $amount = money_in($amount, $currency);
    $paragraphs = [
        notify_fill('We refunded {amount} for order {order_ref}.', ['amount' => $amount, 'order_ref' => $order['ref']])
            .' It goes back to the way you paid'.($method !== '' ? ' ('.esc($method).')' : '').' and can take 5 to 10 business days to show on your statement.',
    ];
    if ($credit !== '') $paragraphs[] = 'Your credit note is ready.';
    return ['subject' => 'Your Upward refund for order '.$order['ref'], 'heading' => 'Your refund is on its way',
        'paragraphs' => $paragraphs, 'cta' => $credit !== '' ? ['label' => 'Open credit note', 'url' => $credit] : null,
        'opts' => ['preheader' => $amount.' is on its way back to you.']];
}

/* The partner's country and money rules, for amounts in a partner email. */
function notify_partner_country(string $memberId): array
{
    $code = function_exists('country_for_member') ? country_for_member($memberId) : '';
    $country = $code !== '' ? country_get($code) : null;
    return $country && (int)$country['enabled'] === 1 ? $country : country_default();
}

/* Program emails (statements, rank and team news, orders through a link) go only to a partner whose own country runs
   the Brand Partner program (go-live audit 2026-11-12, #128). Payout emails are about the partner's money and go to
   every partner. */
function notify_partner_in_program(string $memberId): bool
{
    return function_exists('country_member_in_program') && country_member_in_program($memberId);
}

function notify_partner_contact(mysqli $db, string $memberId): ?array
{
    $stmt = $db->prepare("SELECT display_name,canonical_email FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' AND status='active' LIMIT 1");
    $stmt->bind_param('s', $memberId);
    if (!$stmt->execute()) return null;
    $row = $stmt->get_result()->fetch_assoc();
    return $row && filter_var((string)$row['canonical_email'], FILTER_VALIDATE_EMAIL) ? $row : null;
}

function notify_partner_money(array $country, float $points): string
{
    return money_in(points_to_local($points, $country), (string)$country['currency']);
}

/* A weekly statement was posted: one email per partner with points that week. */
function notify_scan_statements(mysqli $db): int
{
    $sent = 0;
    $res = $db->query("SELECT w.participant_id,w.period_ref,w.week_ends_at,w.gross_points FROM m_comp_week_members w
        JOIN m_compensation_periods p ON p.period_ref=w.period_ref AND p.status='posted' AND p.posted_at>=NOW()-INTERVAL 10 DAY
        WHERE w.gross_points>0 ORDER BY w.id LIMIT 2000");
    if (!$res) return 0;
    while ($row = $res->fetch_assoc()) {
        if (!notify_partner_in_program((string)$row['participant_id'])) continue;
        $contact = notify_partner_contact($db, (string)$row['participant_id']);
        if (!$contact) continue;
        $country = notify_partner_country((string)$row['participant_id']);
        $m = notify_statement_message((string)$row['week_ends_at'], (float)$row['gross_points'], $country);
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_statement_posted', $m['subject'],
            $m['heading'], $m['paragraphs'], $m['cta'], 'stmt:'.$row['participant_id'].':'.$row['period_ref'], $m['opts'])) $sent++;
    }
    return $sent;
}

/* Returns the weekly statement message fields for a partner country. */
function notify_statement_message(string $weekEndsAt, float $points, array $country): array
{
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    $paragraphs = [
        notify_fill('Your statement for the week ending {week} is posted.', ['week' => comp_week_day($weekEndsAt, true, 'M j, Y')]),
        notify_fill('It shows {points} points, which is {amount} at your country rate. Amounts held for the return period are shown on the statement.', ['points' => rtrim(rtrim(number_format($points, 2), '0'), '.'), 'amount' => notify_partner_money($country, $points)]),
    ];
    return ['subject' => 'Your weekly Upward statement is ready', 'heading' => 'Your weekly statement is ready',
        'paragraphs' => $paragraphs, 'cta' => ['label' => 'Open your statement', 'url' => $base.'/m/business-statements.php'], 'opts' => []];
}

/* Payout requests: requested, approved, paid, rejected. Each status is emailed once. */
function notify_scan_payouts(mysqli $db): int
{
    $sent = 0;
    $res = $db->query("SELECT request_ref,participant_id,status,amount,currency,local_amount,local_currency,decision_note FROM m_compensation_payout_requests
        WHERE status IN ('requested','approved','paid','rejected') AND GREATEST(requested_at,COALESCE(approved_at,requested_at),COALESCE(paid_at,requested_at),COALESCE(rejected_at,requested_at))>=NOW()-INTERVAL 30 DAY ORDER BY id LIMIT 500");
    if (!$res) return 0;
    while ($row = $res->fetch_assoc()) {
        $contact = notify_partner_contact($db, (string)$row['participant_id']);
        if (!$contact) continue;
        $status = (string)$row['status'];
        $m = notify_payout_message($row);
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_payout_status', $m['subject'],
            $m['heading'], $m['paragraphs'], $m['cta'], 'payout:'.$row['request_ref'].':'.$status, $m['opts'])) $sent++;
    }
    return $sent;
}

/* Returns the payout status message fields from a request row. */
function notify_payout_message(array $row): array
{
    $words = ['requested' => 'received', 'approved' => 'approved', 'paid' => 'paid', 'rejected' => 'declined'];
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    $local = (float)($row['local_amount'] ?? 0) > 0;
    $amount = money_in($local ? (float)$row['local_amount'] : (float)$row['amount'], $local ? (string)$row['local_currency'] : (string)$row['currency']);
    $status = (string)$row['status'];
    $paragraphs = [notify_fill('Your payout request {ref} for {amount} is now {state}.', ['ref' => $row['request_ref'], 'amount' => $amount, 'state' => $words[$status]])];
    if ($status === 'rejected' && trim((string)$row['decision_note']) !== '') $paragraphs[] = notify_fill('Note from our team: {note}', ['note' => $row['decision_note']]);
    if ($status === 'paid') $paragraphs[] = 'It was sent to the payout account on your profile. Banks can take a day or two to show it.';
    return ['subject' => 'Your Upward payout request is '.$words[$status], 'heading' => 'Payout '.$words[$status],
        'paragraphs' => $paragraphs, 'cta' => ['label' => 'Open payouts', 'url' => $base.'/m/business-payout.php'], 'opts' => []];
}

/* A partner moved up a rank. */
function notify_scan_ranks(mysqli $db): int
{
    $sent = 0;
    $res = $db->query('SELECT rank_event_ref,participant_id,achieved_rank FROM m_rank_events WHERE achieved_rank>previous_rank AND achieved_at>=NOW()-INTERVAL 10 DAY ORDER BY id LIMIT 500');
    if (!$res) return 0;
    while ($row = $res->fetch_assoc()) {
        if (!notify_partner_in_program((string)$row['participant_id'])) continue;
        $contact = notify_partner_contact($db, (string)$row['participant_id']);
        if (!$contact) continue;
        $rank = function_exists('backoffice_rank_name') ? backoffice_rank_name((int)$row['achieved_rank']) : 'a new rank';
        $m = notify_rank_message($rank);
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_rank_achieved', $m['subject'],
            $m['heading'], $m['paragraphs'], $m['cta'], 'rank:'.$row['rank_event_ref'], $m['opts'])) $sent++;
    }
    return $sent;
}

/* Returns the rank achievement message fields for a rank name. */
function notify_rank_message(string $rank): array
{
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    return ['subject' => 'You reached '.$rank, 'heading' => 'You reached '.$rank,
        'paragraphs' => [notify_fill('Congratulations. You reached the rank {rank}.', ['rank' => $rank]), 'Your rank page shows what the next one asks for.'],
        'cta' => ['label' => 'See your rank', 'url' => $base.'/m/business-ranks.php'], 'opts' => []];
}

/* A new person joined a partner's team (first name and ID only). */
function notify_scan_team_joins(mysqli $db): int
{
    $sent = 0;
    $res = $db->query("SELECT r.member_id,r.sponsor_id,r.effective_at,p.display_name FROM m_sponsor_relationships r
        LEFT JOIN m_people p ON p.legacy_distributor_id=r.member_id AND p.account_kind='distributor'
        WHERE r.sponsor_id<>'' AND r.relationship_status='active' AND r.effective_at>=NOW()-INTERVAL 7 DAY ORDER BY r.id LIMIT 500");
    if (!$res) return 0;
    while ($row = $res->fetch_assoc()) {
        if (!notify_partner_in_program((string)$row['sponsor_id'])) continue;
        $contact = notify_partner_contact($db, (string)$row['sponsor_id']);
        if (!$contact) continue;
        $m = notify_team_join_message((string)$row['display_name'], (string)$row['member_id'], (string)$row['effective_at']);
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_team_enrolled', $m['subject'],
            $m['heading'], $m['paragraphs'], $m['cta'], 'teamjoin:'.$row['member_id'], $m['opts'])) $sent++;
    }
    return $sent;
}

/* Returns the new team member message fields from their plain details. */
function notify_team_join_message(string $displayName, string $memberId, string $effectiveAt): array
{
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    return ['subject' => 'A new Brand Partner joined your team', 'heading' => 'A new Brand Partner joined your team',
        'paragraphs' => [notify_fill('{name} ({id}) joined your team on {date}.', ['name' => notify_first_name($displayName) ?: 'A new Brand Partner', 'id' => $memberId, 'date' => email_date($effectiveAt)]),
            'You can see where they sit in your team tree.'],
        'cta' => ['label' => 'Open your team tree', 'url' => $base.'/m/business-tree.php'], 'opts' => []];
}

/* A customer paid for an order through a partner's link (buyer's first name only). The PV in the email is the PV on the
   order, which is 0 for an order outside a program country (order_insert()), so those orders are not announced. */
function notify_scan_team_orders(mysqli $db): int
{
    $sent = 0;
    $res = $db->query("SELECT ref,name,total,currency,commissionable_bv,compensation_sponsor_id FROM m_orders
        WHERE payment_status IN ('captured','paid') AND compensation_sponsor_id<>'' AND compensation_sponsor_id<>user_id AND commissionable_bv>0
          AND paid_at>=NOW()-INTERVAL 3 DAY ORDER BY id LIMIT 500");
    if (!$res) return 0;
    while ($row = $res->fetch_assoc()) {
        if (!notify_partner_in_program((string)$row['compensation_sponsor_id'])) continue;
        $contact = notify_partner_contact($db, (string)$row['compensation_sponsor_id']);
        if (!$contact) continue;
        $m = notify_team_order_message($row);
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_team_order', $m['subject'],
            $m['heading'], $m['paragraphs'], $m['cta'], 'teamorder:'.$row['ref'], $m['opts'])) $sent++;
    }
    return $sent;
}

/* Returns the team order message fields from an order row. */
function notify_team_order_message(array $row): array
{
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    return ['subject' => 'An order came through your link', 'heading' => 'An order came through your link',
        'paragraphs' => [notify_fill('{name} paid for order {ref} through your link: {amount}, {pv} PV.', ['name' => notify_first_name((string)$row['name']) ?: 'A customer', 'ref' => $row['ref'],
            'amount' => money_in((float)$row['total'], (string)$row['currency']), 'pv' => rtrim(rtrim(number_format((float)$row['commissionable_bv'], 2), '0'), '.')]),
            'Your weekly statement shows what it counts for once the week closes.'],
        'cta' => ['label' => 'Open your orders', 'url' => $base.'/m/business-customers.php'], 'opts' => []];
}

/* Everything above, each isolated. Called from m/cron.d/50-notifications.php. */
function notify_run_scans(mysqli $db, array &$log): void
{
    foreach (['refunds', 'statements', 'payouts', 'ranks', 'team_joins', 'team_orders', 'new_orders', 'reviews_waiting'] as $scan) {
        try {
            $count = ('notify_scan_'.$scan)($db);
            $log[] = 'Notifications '.$scan.': '.$count.' queued';
        } catch (Throwable $error) {
            $log[] = 'Notifications '.$scan.' failed: '.$error->getMessage();
        }
    }
}
