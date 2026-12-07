<?php
declare(strict_types=1);

require_once __DIR__.'/mailer.php';

function order_payment_link_email(mysqli $db, string $orderRef): bool
{
    $orderRef = strtoupper(trim($orderRef));
    if ($orderRef === '') return false;
    $stmt = mysqli_prepare($db, "SELECT ref,email,name,status,payment_status,total,currency,created_at FROM m_orders WHERE ref=? LIMIT 1");
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 's', $orderRef);
    if (!mysqli_stmt_execute($stmt)) return false;
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$order || !filter_var((string)$order['email'], FILTER_VALIDATE_EMAIL)) return false;
    /* Only an order that is still reserved AND unpaid gets a payment link (never a cancelled or paid one). */
    if (!in_array((string)$order['status'], ['reserved','pending'], true) || !in_array((string)$order['payment_status'], ['unpaid','pending','reserved'], true)) return false;
    $base = app_url();
    if ($base === '') return false;
    [$subject, $html] = order_payment_link_build($order);
    return mail_enqueue(
        (string)$order['email'],
        (string)($order['name'] ?? ''),
        'account_payment_link',
        $subject,
        $html,
        'payment-link:'.$order['ref']
    );
}

/* Returns the payment link email subject and HTML from an order row. */
function order_payment_link_build(array $order): array
{
    /* the pay page of this order, opened by a signed link: no sign-in, and paying there pays this order at its saved
       price (go-live audit 2026-11-12, #33 and #57) */
    $link = order_pay_url((string)$order['ref']);
    $amount = function_exists('money_in') ? money_in((float)($order['total'] ?? 0), strtoupper((string)($order['currency'] ?: 'USD'))) : strtoupper((string)($order['currency'] ?? 'USD')).' '.number_format((float)($order['total'] ?? 0), 2);
    /* an order not paid within 7 days of being placed is canceled (the reserved orders job) */
    $placed = email_moment((string)($order['created_at'] ?? ''));
    $payBy = $placed ? email_date($placed->modify('+7 days')) : '';
    $rows = [['label' => 'Amount due', 'value' => $amount, 'total' => true]];
    if ($payBy !== '') $rows[] = ['label' => 'Pay by', 'value' => $payBy];
    $html = email_render([
        'heading' => 'Complete your order',
        'preheader' => 'Your order is held at the price you saw. Paying takes a few minutes.',
        'eyebrow' => 'Order '.$order['ref'],
        'greeting' => email_first_name((string)($order['name'] ?? '')),
        'blocks' => [
            eui_p('Your order <b>'.esc($order['ref']).'</b> is reserved at the price you saw and is waiting for payment.'),
            eui_rows($rows),
            eui_p('The button opens your order so you can pay securely. If it is not paid by '.($payBy !== '' ? esc($payBy) : '7 days after it was placed').', it is canceled and nothing is charged.'),
            order_status_email_line((string)$order['ref']),
        ],
        'cta' => ['label' => 'Pay for your order', 'url' => $link],
        'signoff' => true,
    ]);
    return ['Complete payment for Upward order '.$order['ref'], $html];
}

/* ---------- order status without signing in ---------- */

/*
 * A signed link to one order's status page (m/order-status.php), for order emails and the
 * thank-you page. Checkout creates no account, so this is how a guest follows an order. It is
 * signed the same way as the receipt and proof-of-payment links (notify_doc_signature():
 * HMAC-SHA256 with APP_SECRET over the purpose, the order and the expiry), so it opens that one
 * order and no other. '' when no secret or site address is configured.
 */
function order_status_link(string $orderRef, int $days = 365): string
{
    $orderRef = strtoupper(trim($orderRef));
    if (!preg_match('/^UP-[A-Z0-9]{8}$/', $orderRef) || !function_exists('notify_doc_signature')) return '';
    $expires = time() + max(1, $days) * 86400;
    $signature = notify_doc_signature('order-status', $orderRef, $expires);
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    if ($signature === '' || $base === '') return '';
    return $base.'/m/order-status.php?o='.rawurlencode($orderRef).'&x='.$expires.'&s='.$signature;
}

function order_status_link_valid(string $orderRef, string $expires, string $signature): bool
{
    return function_exists('notify_doc_valid') && notify_doc_valid('order-status', $orderRef, $expires, $signature);
}

/* Where "track your order" points: the signed link, or the order lookup form (order number and
   email) when no link can be signed. */
function order_status_url(string $orderRef): string
{
    $link = order_status_link($orderRef);
    if ($link !== '') return $link;
    return (function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '').'/m/order-status.php';
}

/* Where a reserved order is paid: the order page in pay mode, opened by the same signed link as order status, so a
   guest needs no account. Without a signed link it is the order page, which asks the customer to sign in. */
function order_pay_url(string $orderRef): string
{
    $link = order_status_link($orderRef);
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    if ($link === '') return $base.'/m/order.php?ref='.rawurlencode(strtoupper(trim($orderRef)));
    return str_replace('/m/order-status.php?', '/m/order.php?pay=1&', $link);
}

/* The sentence order emails carry so the customer can follow the order without an account. */
function order_status_email_line(string $orderRef): string
{
    $link = order_status_link($orderRef);
    if ($link === '') return '';
    return function_exists('eui_p')
        ? eui_p('You can check on this order at any time: '.eui_link('order status', $link).'.')
        : '<p style="margin:0 0 14px">You can check on this order at any time: <a href="'.esc($link).'" style="color:#8a6420">order status</a>.</p>';
}

/* The carrier's own tracking page for a parcel. Carriers whose tracking page takes the number in its address open on
   that parcel; the others open the carrier's tracking page, where the customer types the number shown beside the
   button. A carrier this list does not know opens a web search for it. */
function order_carrier_track_url(string $carrier, string $number): string
{
    $c = strtolower(trim($carrier)); $n = rawurlencode(trim($number));
    if (strpos($c, 'usps') !== false) return 'https://tools.usps.com/go/TrackConfirmAction?tLabels='.$n;
    if (strpos($c, 'ups') !== false) return 'https://www.ups.com/track?tracknum='.$n;
    if (strpos($c, 'fedex') !== false) return 'https://www.fedex.com/fedextrack/?trknbr='.$n;
    if (strpos($c, 'dhl') !== false) return 'https://www.dhl.com/global-en/home/tracking.html?tracking-id='.$n;   /* the global page serves every country */
    if (preg_match('/\bgigl?\b/', $c)) return 'https://giglogistics.com/track-shipment/';   /* GIG Logistics (Nigeria): the number is typed on their page */
    return 'https://www.google.com/search?q='.rawurlencode(trim($carrier).' tracking '.trim($number));
}

/* ---------- cancelled ---------- */

/*
 * "Your order was cancelled", queued once per order whoever cancelled it (go-live audit 2026-11-12, #57). $why is
 * 'unpaid' (the scheduled job closed a reservation nobody paid for within 7 days) or 'staff' (our team cancelled it).
 * Only a reserved order can be cancelled, and a reserved order has never been charged. A bank-transfer order also
 * says what to do when the money was already sent.
 */
function order_cancelled_email(mysqli $db, string $orderRef, string $why = 'staff'): bool
{
    $orderRef = strtoupper(trim($orderRef));
    if ($orderRef === '' || !function_exists('mail_enqueue') || !function_exists('email_layout')) return false;
    $stmt = mysqli_prepare($db, 'SELECT ref,email,name,status,payment_status,source,created_at FROM m_orders WHERE ref=? LIMIT 1');
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 's', $orderRef);
    if (!mysqli_stmt_execute($stmt)) return false;
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$order || (string)$order['status'] !== 'cancelled' || (string)$order['payment_status'] === 'captured' || !filter_var((string)$order['email'], FILTER_VALIDATE_EMAIL)) return false;
    $name = trim((string)($order['name'] ?? ''));
    $placed = !empty($order['created_at']) ? email_date((string)$order['created_at']) : '';
    $what = $why === 'unpaid'
        ? 'Your order <b>'.esc($order['ref']).'</b>'.($placed !== '' ? ', reserved on '.esc($placed).',' : '').' was not paid within 7 days, so we canceled it. Nothing was charged.'
        : 'We canceled your order <b>'.esc($order['ref']).'</b>'.($placed !== '' ? ', reserved on '.esc($placed) : '').'. Nothing was charged.';
    $blocks = [eui_p($what)];
    if ((string)$order['source'] === 'bank_transfer') {
        $blocks[] = eui_p('If you already sent a bank transfer for this order, reply to this email with your bank receipt and we will sort it out.');
    }
    $blocks[] = eui_p('Want it again? Add the products to your bag and check out in a few minutes.');
    $html = email_render([
        'heading' => 'Your order was canceled',
        'preheader' => $why === 'unpaid' ? 'It was not paid within 7 days, so we canceled it. Nothing was charged.' : 'Nothing was charged.',
        'eyebrow' => 'Order '.$order['ref'],
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Shop again', 'url' => app_url().'/m/shop.php'],
        'signoff' => true,
    ]);
    return (bool)mail_enqueue((string)$order['email'], $name, 'order_reserved', 'Your Upward order '.$order['ref'].' was canceled', $html, 'order-cancelled:'.$order['ref']);
}

/* ---------- shipped and delivered ---------- */

/* "Your order has shipped": the carrier, the tracking number, the carrier's tracking page and the
   order status link. $order is the saved m_orders row. Queued once per order and tracking number. */
function order_shipped_email(array $order): bool
{
    $email = (string)($order['email'] ?? ''); $ref = (string)($order['ref'] ?? '');
    if ($ref === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $name = trim((string)($order['name'] ?? ''));
    $carrier = trim((string)($order['carrier'] ?? '')); $tracking = trim((string)($order['tracking_number'] ?? ''));
    $blocks = [
        eui_p('Your order <b>'.esc($ref).'</b> has shipped.'),
        eui_rows(array_values(array_filter([
            $carrier !== '' ? ['label' => 'Carrier', 'value' => $carrier] : null,
            $tracking !== '' ? ['label' => 'Tracking number', 'value_html' => '<span style="font-family:'.EU_MONO.';font-weight:600">'.esc($tracking).'</span>'] : null,
        ]))),
    ];
    if ($tracking !== '') {
        $blocks[] = eui_p(eui_link('Follow the parcel with '.($carrier !== '' ? $carrier : 'the carrier'), order_carrier_track_url($carrier, $tracking)).'. The button below opens your order status.');
    }
    $eta = function_exists('email_order_eta') ? email_order_eta($ref, $order) : '';
    if ($eta !== '') $blocks[] = eui_p('Most orders arrive in '.esc($eta).'.');
    $html = email_render([
        'heading' => 'Your order is on its way',
        'preheader' => $tracking !== '' ? 'Tracking number '.$tracking.($carrier !== '' ? ' with '.$carrier : '').'.' : 'Your order has shipped.',
        'eyebrow' => 'Order '.$ref,
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Track your order', 'url' => order_status_url($ref)],
        'signoff' => true,
    ]);
    return (bool)mail_enqueue($email, $name, 'shipping', 'Your Upward order '.$ref.' has shipped', $html, 'ship:'.$ref.':'.substr(md5($tracking), 0, 6));
}

/* The parcel is with the courier for delivery today. Once per order. */
function order_out_for_delivery_email(array $order): bool
{
    $email = (string)($order['email'] ?? ''); $ref = (string)($order['ref'] ?? '');
    if ($ref === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $name = trim((string)($order['name'] ?? ''));
    $carrier = trim((string)($order['carrier'] ?? '')); $tracking = trim((string)($order['tracking_number'] ?? ''));
    $blocks = [eui_p('Your order <b>'.esc($ref).'</b> is out for delivery and should reach you today. Please keep your phone nearby in case the driver calls.')];
    if ($tracking !== '') {
        $blocks[] = eui_rows(array_values(array_filter([
            $carrier !== '' ? ['label' => 'Carrier', 'value' => $carrier] : null,
            ['label' => 'Tracking number', 'value_html' => '<span style="font-family:'.EU_MONO.';font-weight:600">'.esc($tracking).'</span>'],
        ])));
    }
    $html = email_render([
        'heading' => 'Arriving today',
        'preheader' => 'It should reach you today. Keep your phone nearby.',
        'eyebrow' => 'Order '.$ref,
        'greeting' => email_first_name($name),
        'blocks' => $blocks,
        'cta' => ['label' => 'Track your order', 'url' => order_status_url($ref)],
        'signoff' => true,
    ]);
    return (bool)mail_enqueue($email, $name, 'shipping', 'Your Upward order '.$ref.' is out for delivery', $html, 'ofd:'.$ref);
}

/* ---------- text messages for Nigerian orders ---------- */

const ORDER_SMS_MAX_LENGTH = 160;   /* one text message */

/* The text for a Nigerian order that shipped, is out for delivery or was delivered: one SMS (160 characters at most),
   plain characters only. It carries the plain order-status address, where the customer types the order number and email.
   The signed order-status link is never put in a text, because every text is kept in m_sms_log. A long carrier name or
   tracking number is left out before anything else, so the text always fits. '' for any other event. */
function order_shipment_sms_text(array $order, string $event): string
{
    $plain = static fn($value, int $max): string => rtrim(substr(trim((string)preg_replace('/\s+/', ' ', (string)preg_replace('/[^A-Za-z0-9\s.,:#\/()&+-]+/', '', (string)$value))), 0, $max), ' ,.');
    $ref = $plain($order['ref'] ?? '', 24);
    if ($ref === '') return '';
    $carrier = $plain($order['carrier'] ?? '', 40); $tracking = $plain($order['tracking_number'] ?? '', 60);
    $base = function_exists('canonical_base_url') ? rtrim(canonical_base_url(), '/') : '';
    $url = $base === '' ? '' : $base.'/m/order-status.php';
    $start = 'Upward: order '.$ref.' ';
    $options = [];
    if ($event === 'shipped') {
        $with = $carrier !== '' ? ' with '.$carrier : '';
        if ($tracking !== '') { $options[] = $start.'has shipped'.$with.', tracking '.$tracking.'.'; $options[] = $start.'has shipped. Tracking '.$tracking.'.'; }
        if ($with !== '') $options[] = $start.'has shipped'.$with.'.';
        $options[] = $start.'has shipped.';
        $track = 'Track: ';
    } elseif ($event === 'out_for_delivery') {
        if ($carrier !== '') $options[] = $start.'is out for delivery today with '.$carrier.'. Keep your phone nearby.';
        $options[] = $start.'is out for delivery today. Keep your phone nearby.';
        $options[] = $start.'is out for delivery today.';
        $track = 'Track: ';
    } elseif ($event === 'delivered') {
        $options[] = $start.'has been delivered. Thank you for your order.';
        $options[] = $start.'has been delivered.';
        $track = 'Order details: ';
    } else {
        return '';
    }
    /* the fullest wording that fits with the address, else the fullest that fits without it */
    if ($url !== '') foreach ($options as $text) if (strlen($text.' '.$track.$url) <= ORDER_SMS_MAX_LENGTH) return $text.' '.$track.$url;
    foreach ($options as $text) if (strlen($text) <= ORDER_SMS_MAX_LENGTH) return $text;
    return '';
}

/*
 * Texts a Nigerian customer that the order shipped, is out for delivery or was delivered, once per order and event.
 * Only when texts really go out (sms_provider_live(): SMS_PROVIDER=termii and TERMII_API_KEY set), the order ships to
 * Nigeria (ship_country, else country_code) and it has a phone number. Everyone else gets the email only. A text
 * already sent for this order and event is in m_sms_log, so it is not sent again. $order is the saved m_orders row.
 * Returns true when a text was sent now. A failed text is logged by sms_send() and changes nothing else.
 */
function order_shipment_sms(mysqli $db, array $order, string $event): bool
{
    if (!function_exists('sms_send') || !function_exists('sms_provider_live') || !sms_provider_live()) return false;
    $country = strtoupper(trim((string)($order['ship_country'] ?? ''))) ?: strtoupper(trim((string)($order['country_code'] ?? '')));
    $phone = trim((string)($order['phone'] ?? ''));
    if ($country !== 'NG' || $phone === '') return false;
    $to = sms_normalize_phone($phone);
    $text = order_shipment_sms_text($order, $event);
    if ($to === '' || $text === '') return false;
    $purpose = 'order_'.$event;
    $like = '% '.addcslashes((string)$order['ref'], '%_\\').' %';
    $seen = $db->prepare("SELECT 1 FROM m_sms_log WHERE phone=? AND purpose=? AND status='sent' AND message_redacted LIKE ? LIMIT 1");
    if (!$seen) return false;
    $seen->bind_param('sss', $to, $purpose, $like);
    if (!$seen->execute() || $seen->get_result()->fetch_row()) return false;
    return sms_send($phone, $text, $purpose);
}

/*
 * An order was marked shipped, out for delivery or delivered. Every tool that can do that (the Orders status box,
 * Warehouse control, the pickup counter) calls this one function once its change is saved, so the
 * customer hears the same thing whichever tool staff used:
 *  - it reads the order as saved and reports only what the row says (status, carrier, tracking
 *    number), so the email cannot disagree with the order;
 *  - when the Orders page made the change it moves the warehouse stage to match, so the Warehouse
 *    page does not offer that order for shipping again and can receive its return;
 *  - it queues the customer email, once per order (and per tracking number for a shipment);
 *  - a Nigerian customer also gets a text, once per order and event (order_shipment_sms), after the email.
 * $event is 'shipped', 'out_for_delivery' or 'delivered'. Returns ['ok'=>bool,'emailed'=>bool,'texted'=>bool]. A
 * failed email or text never undoes the status change, and a failed text never stops the email.
 */
function order_shipment_recorded(mysqli $db, string $orderRef, string $event, string $actor = ''): array
{
    $out = ['ok' => false, 'emailed' => false, 'texted' => false];
    $event = strtolower(trim($event)); $orderRef = strtoupper(trim($orderRef));
    if ($orderRef === '' || !in_array($event, ['shipped', 'out_for_delivery', 'delivered'], true)) return $out;
    $order = null;
    try {
        $stmt = $db->prepare('SELECT id,ref,email,name,phone,status,carrier,tracking_number,fulfillment_location,fulfillment_stage,country_code,ship_country FROM m_orders WHERE ref=? LIMIT 1');
        if (!$stmt) return $out;
        $stmt->bind_param('s', $orderRef);
        if (!$stmt->execute()) return $out;
        $order = $stmt->get_result()->fetch_assoc();
        if (!$order || (string)$order['status'] !== $event) return $out;
        $out['ok'] = true;
        /* the first time it is marked delivered, kept: the review request is timed from it (lifecycle_generate) */
        if ($event === 'delivered') {
            $delivered = $db->prepare('UPDATE m_orders SET delivered_at=COALESCE(delivered_at,NOW()) WHERE id=?');
            if ($delivered) { $deliveredId = (int)$order['id']; $delivered->bind_param('i', $deliveredId); $delivered->execute(); }
        }

        $stage = (string)$order['fulfillment_stage'];
        $earlier = ['', 'unassigned', 'assigned', 'picked', 'packed', 'label_created'];
        if ($event !== 'shipped') $earlier[] = 'shipped';
        if ($event === 'delivered') $earlier[] = 'out_for_delivery';
        if (in_array($stage, $earlier, true)) {
            $orderId = (int)$order['id'];
            $sync = $db->prepare('UPDATE m_orders SET fulfillment_stage=?,row_version=row_version+1 WHERE id=? AND status=? AND fulfillment_stage=?');
            if ($sync) {
                $sync->bind_param('siss', $event, $orderId, $event, $stage);
                if ($sync->execute() && $sync->affected_rows === 1) {
                    $audit = $db->prepare('INSERT INTO m_fulfillment_actions (action_ref,order_ref,warehouse_scope,action_type,from_stage,to_stage,carrier,tracking_number,note,actor_id) VALUES (?,?,?,?,?,?,?,?,?,?)');
                    if ($audit) {
                        $actionRef = 'WH-'.strtoupper(bin2hex(random_bytes(8)));
                        $savedRef = (string)$order['ref']; $scope = (string)$order['fulfillment_location']; $type = ['shipped' => 'ship', 'out_for_delivery' => 'out', 'delivered' => 'deliver'][$event];
                        $from = $stage === '' ? 'unassigned' : $stage; $carrier = (string)$order['carrier']; $tracking = (string)$order['tracking_number'];
                        $note = 'Marked '.$event.' on the Orders page'; $who = substr($actor !== '' ? $actor : 'legacy-admin', 0, 110);
                        $audit->bind_param('ssssssssss', $actionRef, $savedRef, $scope, $type, $from, $event, $carrier, $tracking, $note, $who);
                        $audit->execute();
                    }
                }
            }
        }

        if ($event === 'shipped') $out['emailed'] = order_shipped_email($order);
        elseif ($event === 'out_for_delivery') $out['emailed'] = order_out_for_delivery_email($order);
        else $out['emailed'] = function_exists('notify_order_delivered') && notify_order_delivered($db, (string)$order['ref']);
    } catch (Throwable $error) {
        error_log('order_shipment_recorded '.$orderRef.' '.$event.': '.$error->getMessage());
    }
    if ($out['ok'] && is_array($order)) {
        try {
            $out['texted'] = order_shipment_sms($db, $order, $event);
        } catch (Throwable $error) {
            error_log('order_shipment_sms '.$orderRef.' '.$event.': '.$error->getMessage());
        }
    }
    return $out;
}
