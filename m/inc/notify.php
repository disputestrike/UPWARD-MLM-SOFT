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
    $name = function_exists('company_setting') ? company_setting('legal_name', 'Upward International LLC') : 'Upward International LLC';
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
    $payBits[] = '<b>Payment status:</b> '.esc(ucfirst(str_replace('_', ' ', $status)));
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
 * Build and queue one account email. $paragraphs are trusted HTML (use notify_fill for anything
 * with a customer's values). Returns false, never throws, when it could not queue.
 */
function notify_send(string $to, string $name, string $flow, string $subject, string $heading, array $paragraphs, ?array $cta, string $dedupe): bool
{
    try {
        if (strncmp($flow, 'account_', 8) !== 0 || !filter_var($to, FILTER_VALIDATE_EMAIL) || !function_exists('mail_enqueue') || !function_exists('email_layout')) return false;
        $first = notify_first_name($name);
        $body = '<p style="margin:0 0 14px">'.($first !== '' ? 'Hi '.esc($first).',' : 'Hello,').'</p>';
        foreach ($paragraphs as $paragraph) $body .= '<p style="margin:0 0 14px">'.$paragraph.'</p>';
        $body .= '<p style="margin:0 0 6px">The Upward team</p>';
        return (bool)mail_enqueue($to, $name, $flow, $subject, email_layout($heading, $body, $cta), $dedupe);
    } catch (Throwable $error) {
        if (function_exists('log_error')) @log_error('notify_failed', $flow.': '.$error->getMessage());
        return false;
    }
}

/* ---------- customer events ---------- */

/* The customer's order was marked delivered (called by admin when the status changes). */
function notify_order_delivered(mysqli $db, string $orderRef): bool
{
    $order = notify_order_load($db, $orderRef);
    if (!$order) return false;
    $first = $order['_items'][0] ?? null;
    $receipt = notify_doc_link('receipt', (string)$order['ref']);
    $paragraphs = [notify_fill('Your order {order_ref} is marked delivered.', ['order_ref' => $order['ref']])];
    $status = function_exists('order_status_link') ? order_status_link((string)$order['ref']) : '';   /* opens without signing in (m/inc/order_mail.php) */
    if ($status !== '') $paragraphs[] = 'You can check on this order at any time: <a href="'.esc($status).'">order status</a>.';
    if ($first && !empty($first['product_id'])) {
        $paragraphs[] = 'If you would like, tell others what you think of '.esc($first['name']).': <a href="'.esc(rtrim(canonical_base_url(), '/').'/m/product.php?id='.(int)$first['product_id']).'">write a review</a>.';
    }
    if ($receipt !== '') $paragraphs[] = 'Your receipt is here whenever you need it: <a href="'.esc($receipt).'">open receipt</a>.';
    return notify_send((string)$order['email'], (string)$order['name'], 'account_order_delivered', 'Your Upward order '.$order['ref'].' was delivered',
        'Your order was delivered', $paragraphs, $receipt !== '' ? ['label' => 'Open your receipt', 'url' => $receipt] : null, 'delivered:'.$order['ref']);
}

/* A bank-transfer proof was not accepted. */
function notify_proof_rejected(mysqli $db, string $orderRef, string $reason): bool
{
    $order = notify_order_load($db, $orderRef);
    if (!$order) return false;
    $link = '';
    if (function_exists('bank_transfer_proof_link')) $link = bank_transfer_proof_link((string)$order['ref'], time() + 3 * 86400);
    $paragraphs = [
        notify_fill('We could not accept the payment proof you sent for order {order_ref}.', ['order_ref' => $order['ref']]),
        notify_fill('Reason: {reason}', ['reason' => $reason !== '' ? $reason : 'it could not be matched to the order']),
        'You can send a new proof while the order is still reserved. The same bank details and payment reference apply.',
    ];
    return notify_send((string)$order['email'], (string)$order['name'], 'account_payment_proof_rejected', 'Please send a new payment proof for order '.$order['ref'],
        'We need a new payment proof', $paragraphs, $link !== '' ? ['label' => 'Upload a new proof', 'url' => $link] : null, 'proofrej:'.$order['ref'].':'.substr(md5($reason), 0, 8));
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
        $credit = notify_doc_link('credit-note', (string)$order['ref']);
        $method = notify_payment_label((string)$order['payment_provider']);
        $paragraphs = [
            notify_fill('We refunded {amount} for order {order_ref}.', ['amount' => money_in((float)$row['amount'], $currency), 'order_ref' => $order['ref']]),
            'It goes back to the way you paid'.($method !== '' ? ' ('.esc($method).')' : '').'. It can take 5 to 10 business days to show on your statement.',
        ];
        if ($credit !== '') $paragraphs[] = 'Your credit note: <a href="'.esc($credit).'">open credit note</a>.';
        if (notify_send((string)$order['email'], (string)$order['name'], 'account_refund_issued', 'Your Upward refund for order '.$order['ref'],
            'Your refund is on its way', $paragraphs, $credit !== '' ? ['label' => 'Open credit note', 'url' => $credit] : null, 'refund:'.(int)$row['id'])) $sent++;
    }
    return $sent;
}

/* The partner's country and money rules, for amounts in a partner email. */
function notify_partner_country(string $memberId): array
{
    $code = function_exists('country_for_member') ? country_for_member($memberId) : '';
    $country = $code !== '' ? country_get($code) : null;
    return $country && (int)$country['enabled'] === 1 ? $country : country_default();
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
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    while ($row = $res->fetch_assoc()) {
        $contact = notify_partner_contact($db, (string)$row['participant_id']);
        if (!$contact) continue;
        $country = notify_partner_country((string)$row['participant_id']);
        $points = (float)$row['gross_points'];
        $paragraphs = [
            notify_fill('Your statement for the week ending {week} is posted.', ['week' => comp_week_day((string)$row['week_ends_at'], true)]),
            notify_fill('It shows {points} points, which is {amount} at your country rate. Amounts held for the return period are shown on the statement.', ['points' => rtrim(rtrim(number_format($points, 2), '0'), '.'), 'amount' => notify_partner_money($country, $points)]),
        ];
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_statement_posted', 'Your Upward statement is posted',
            'Your weekly statement is posted', $paragraphs, ['label' => 'Open your statement', 'url' => $base.'/m/business-statements.php'], 'stmt:'.$row['participant_id'].':'.$row['period_ref'])) $sent++;
    }
    return $sent;
}

/* Payout requests: requested, approved, paid, rejected. Each status is emailed once. */
function notify_scan_payouts(mysqli $db): int
{
    $sent = 0;
    $words = ['requested' => 'received', 'approved' => 'approved', 'paid' => 'paid', 'rejected' => 'declined'];
    $res = $db->query("SELECT request_ref,participant_id,status,amount,currency,local_amount,local_currency,decision_note FROM m_compensation_payout_requests
        WHERE status IN ('requested','approved','paid','rejected') AND GREATEST(requested_at,COALESCE(approved_at,requested_at),COALESCE(paid_at,requested_at),COALESCE(rejected_at,requested_at))>=NOW()-INTERVAL 30 DAY ORDER BY id LIMIT 500");
    if (!$res) return 0;
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    while ($row = $res->fetch_assoc()) {
        $contact = notify_partner_contact($db, (string)$row['participant_id']);
        if (!$contact) continue;
        $local = (float)($row['local_amount'] ?? 0) > 0;
        $amount = money_in($local ? (float)$row['local_amount'] : (float)$row['amount'], $local ? (string)$row['local_currency'] : (string)$row['currency']);
        $status = (string)$row['status'];
        $paragraphs = [notify_fill('Your payout request {ref} for {amount} is now {state}.', ['ref' => $row['request_ref'], 'amount' => $amount, 'state' => $words[$status]])];
        if ($status === 'rejected' && trim((string)$row['decision_note']) !== '') $paragraphs[] = notify_fill('Note from our team: {note}', ['note' => $row['decision_note']]);
        if ($status === 'paid') $paragraphs[] = 'It was sent to the payout account on your profile. Banks can take a day or two to show it.';
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_payout_status', 'Your Upward payout request is '.$words[$status],
            'Payout '.$words[$status], $paragraphs, ['label' => 'Open payouts', 'url' => $base.'/m/business-payout.php'], 'payout:'.$row['request_ref'].':'.$status)) $sent++;
    }
    return $sent;
}

/* A partner moved up a rank. */
function notify_scan_ranks(mysqli $db): int
{
    $sent = 0;
    $res = $db->query('SELECT rank_event_ref,participant_id,achieved_rank FROM m_rank_events WHERE achieved_rank>previous_rank AND achieved_at>=NOW()-INTERVAL 10 DAY ORDER BY id LIMIT 500');
    if (!$res) return 0;
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    while ($row = $res->fetch_assoc()) {
        $contact = notify_partner_contact($db, (string)$row['participant_id']);
        if (!$contact) continue;
        $rank = function_exists('backoffice_rank_name') ? backoffice_rank_name((int)$row['achieved_rank']) : 'a new rank';
        $paragraphs = [notify_fill('You reached the rank {rank}.', ['rank' => $rank]), 'Your rank page shows what the next one asks for.'];
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_rank_achieved', 'You reached '.$rank.' at Upward',
            'You reached '.$rank, $paragraphs, ['label' => 'See your rank', 'url' => $base.'/m/business-ranks.php'], 'rank:'.$row['rank_event_ref'])) $sent++;
    }
    return $sent;
}

/* A new person joined a partner's team (first name and ID only). */
function notify_scan_team_joins(mysqli $db): int
{
    $sent = 0;
    $res = $db->query("SELECT r.member_id,r.sponsor_id,r.effective_at,p.display_name FROM m_sponsor_relationships r
        LEFT JOIN m_people p ON p.legacy_distributor_id=r.member_id AND p.account_kind='distributor'
        WHERE r.sponsor_id<>'' AND r.relationship_status='active' AND r.effective_at>=NOW()-INTERVAL 7 DAY ORDER BY r.id LIMIT 500");
    if (!$res) return 0;
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    while ($row = $res->fetch_assoc()) {
        $contact = notify_partner_contact($db, (string)$row['sponsor_id']);
        if (!$contact) continue;
        $paragraphs = [notify_fill('{name} ({id}) joined your team on {date}.', ['name' => notify_first_name((string)$row['display_name']) ?: 'A new Brand Partner', 'id' => $row['member_id'], 'date' => substr((string)$row['effective_at'], 0, 10)]),
            'You can see where they sit in your team tree.'];
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_team_enrolled', 'Someone joined your Upward team',
            'A new Brand Partner joined your team', $paragraphs, ['label' => 'Open your team tree', 'url' => $base.'/m/business-tree.php'], 'teamjoin:'.$row['member_id'])) $sent++;
    }
    return $sent;
}

/* A customer paid for an order through a partner's link (buyer's first name only). */
function notify_scan_team_orders(mysqli $db): int
{
    $sent = 0;
    $res = $db->query("SELECT ref,name,total,currency,commissionable_bv,compensation_sponsor_id FROM m_orders
        WHERE payment_status IN ('captured','paid') AND compensation_sponsor_id<>'' AND compensation_sponsor_id<>user_id AND commissionable_bv>0
          AND paid_at>=NOW()-INTERVAL 3 DAY ORDER BY id LIMIT 500");
    if (!$res) return 0;
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    while ($row = $res->fetch_assoc()) {
        $contact = notify_partner_contact($db, (string)$row['compensation_sponsor_id']);
        if (!$contact) continue;
        $paragraphs = [notify_fill('{name} paid for order {ref} through your link: {amount}, {pv} PV.', ['name' => notify_first_name((string)$row['name']) ?: 'A customer', 'ref' => $row['ref'],
            'amount' => money_in((float)$row['total'], (string)$row['currency']), 'pv' => rtrim(rtrim(number_format((float)$row['commissionable_bv'], 2), '0'), '.')]),
            'Your weekly statement shows what it counts for once the week closes.'];
        if (notify_send((string)$contact['canonical_email'], (string)$contact['display_name'], 'account_team_order', 'An order came through your Upward link',
            'An order came through your link', $paragraphs, ['label' => 'Open your orders', 'url' => $base.'/m/business-customers.php'], 'teamorder:'.$row['ref'])) $sent++;
    }
    return $sent;
}

/* Everything above, each isolated. Called from m/cron.d/50-notifications.php. */
function notify_run_scans(mysqli $db, array &$log): void
{
    foreach (['refunds', 'statements', 'payouts', 'ranks', 'team_joins', 'team_orders'] as $scan) {
        try {
            $count = ('notify_scan_'.$scan)($db);
            $log[] = 'Notifications '.$scan.': '.$count.' queued';
        } catch (Throwable $error) {
            $log[] = 'Notifications '.$scan.' failed: '.$error->getMessage();
        }
    }
}
