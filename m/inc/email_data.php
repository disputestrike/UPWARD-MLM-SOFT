<?php
/*
 * The facts an email prints, each from its one source: names, dates and times in the reader's zone, money in their
 * currency, the label's own directions, a product's promise and price, whether a welcome code may be offered, and the
 * send-time settings from Admin > Emails > Settings. Nothing here invents a number: a price, a code or a country that
 * cannot be found comes back empty, and the email leaves that line out.
 */

/* ---------- settings (Admin > Emails > Settings) ---------- */

function email_setting(string $key, $default = null)
{
    return function_exists('setting') ? setting('email.'.$key, $default) : $default;
}

/* Every setting the Settings tab shows: label, type (select, int, code: blank or a code from Admin > Promos, readonly: shown,
   never saved from the form), choices or range, default and a line of help. */
function email_settings_schema(): array
{
    return [
        'heading_font' => ['label' => 'Heading font', 'type' => 'select', 'options' => ['sans' => 'DM Sans, like the site', 'serif' => 'Georgia (serif)'], 'default' => 'sans',
            'help' => 'The font of each email\'s main heading. Body text is always DM Sans.'],
        'zone_default' => ['label' => 'Time zone for people whose country we do not know', 'type' => 'select',
            'options' => ['America/Chicago' => 'Central (Chicago)', 'America/New_York' => 'Eastern (New York)', 'America/Denver' => 'Mountain (Denver)', 'America/Los_Angeles' => 'Pacific (Los Angeles)'],
            'default' => 'America/Chicago', 'help' => 'Nigeria, Ghana, the UK and Canada use their own time.'],
        'send_hour' => ['label' => 'Morning send hour', 'type' => 'int', 'min' => 7, 'max' => 11, 'default' => 9,
            'help' => 'Marketing that waits for the morning goes out at this hour in the reader\'s time.'],
        'quiet_start' => ['label' => 'Quiet hours start', 'type' => 'int', 'min' => 19, 'max' => 23, 'default' => 21,
            'help' => 'From this hour marketing email waits for the morning in the reader\'s time. The welcome email, the bag reminders and the review request still go when they are due.'],
        'quiet_end' => ['label' => 'Quiet hours end', 'type' => 'int', 'min' => 6, 'max' => 9, 'default' => 8,
            'help' => 'Quiet hours end at this hour the next morning.'],
        'cap_day' => ['label' => 'Marketing emails per person per day', 'type' => 'int', 'min' => 0, 'max' => 3, 'default' => 1,
            'help' => '0 means no daily limit. Order and account emails never count.'],
        'cap_week' => ['label' => 'Marketing emails per person per week', 'type' => 'int', 'min' => 0, 'max' => 7, 'default' => 3,
            'help' => '0 means no weekly limit. The welcome email, the bag reminders, the review request and the birthday note always go out, and they count.'],
        'birthday_gift_kind' => ['label' => 'Birthday gift', 'type' => 'select',
            'options' => ['none' => 'No gift, just the note', 'percent' => 'A percent off their next order', 'freeship' => 'Free shipping on their next order'], 'default' => 'none',
            'help' => 'Each person gets their own code. It works once, and only with their email address.'],
        'birthday_gift_value' => ['label' => 'Birthday gift percent', 'type' => 'int', 'min' => 1, 'max' => 30, 'default' => 10,
            'help' => 'Used when the gift is a percent off.'],
        'birthday_gift_days' => ['label' => 'Days the birthday code works', 'type' => 'int', 'min' => 7, 'max' => 60, 'default' => 14,
            'help' => 'Counted from the birthday, to the end of that day in the reader\'s time.'],
        'winback_offer_code' => ['label' => 'Win-back code (blank = none)', 'type' => 'code', 'default' => '',
            'help' => 'A code from Admin > Promos for the first win-back email. First-order and personal codes cannot be used here.'],
        'pp_week1_days' => ['label' => 'Week-one email, days after delivery', 'type' => 'int', 'min' => 5, 'max' => 14, 'default' => 7,
            'help' => 'First purchase to habit: the week-one email goes this many days after the order reached the customer.'],
        'pp_month1_days' => ['label' => 'First-month email, days after delivery', 'type' => 'int', 'min' => 14, 'max' => 35, 'default' => 21,
            'help' => 'First purchase to habit: the first-month email goes this many days after the order reached the customer.'],
        'reorder_lead_days' => ['label' => 'First reorder reminder, days before a bottle runs out', 'type' => 'int', 'min' => 3, 'max' => 14, 'default' => 7,
            'help' => 'Counted from when the order arrived and the label serving, so the bottle arrives before the last one is empty.'],
        'reorder_late_days' => ['label' => 'Second reorder reminder, days after a bottle runs out', 'type' => 'int', 'min' => 1, 'max' => 14, 'default' => 3,
            'help' => 'Sent only when the second reminder is switched on and nothing was reordered.'],
        'partner_onboarding_from' => ['label' => 'Brand Partner onboarding emails start with partners who joined after', 'type' => 'readonly', 'default' => '',
            'help' => 'Set once by migration 092, so the partners who joined before it never get the onboarding emails.'],
        'journal_last_issue' => ['label' => 'Last Upward Journal issue', 'type' => 'readonly', 'default' => '',
            'help' => 'Set by the email series job when an issue goes out. The next issue has the posts published after it.'],
    ];
}

/* A setting from the schema, checked: a value outside its choices or range falls back to its default. */
function email_setting_value(string $key)
{
    $field = email_settings_schema()[$key] ?? null;
    if (!$field) return email_setting($key);
    $value = email_setting($key, $field['default']);
    if ($field['type'] === 'readonly') return is_scalar($value) ? (string)$value : (string)$field['default'];
    if ($field['type'] === 'code') {
        $code = strtoupper(trim(is_scalar($value) ? (string)$value : ''));
        return preg_match('/^[A-Z0-9]{1,40}$/', $code) ? $code : '';
    }
    if ($field['type'] === 'select') return isset($field['options'][(string)$value]) ? (string)$value : $field['default'];
    if (!is_numeric($value)) return $field['default'];
    $value = (int)$value;
    return ($value < $field['min'] || $value > $field['max']) ? $field['default'] : $value;
}

/* ---------- people ---------- */

/* "Ada" from "ada okafor" or "ADA": the first word, title-cased only when it is all lower or all upper case. */
function email_first_name(string $name): string
{
    $name = trim(preg_replace('/\s+/u', ' ', $name));
    if ($name === '') return '';
    $first = explode(' ', $name)[0];
    if (strpos($first, '@') !== false) return '';
    if ($first === mb_strtolower($first, 'UTF-8') || $first === mb_strtoupper($first, 'UTF-8')) {
        $first = mb_convert_case(mb_strtolower($first, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }
    return $first;
}

/* "a***@g***.com": enough to recognise an address without showing it. */
function email_mask(string $email): string
{
    $email = strtolower(trim($email));
    $at = strrpos($email, '@');
    if ($at === false || $at === 0) return '***';
    $local = substr($email, 0, $at);
    $domain = substr($email, $at + 1);
    $dot = strrpos($domain, '.');
    $tld = $dot === false ? '' : substr($domain, $dot);
    return substr($local, 0, 1).'***@'.($domain !== '' ? substr($domain, 0, 1).'***' : '').$tld;
}

/* An Upward Brand Partner: a person record with this address whose account is a distributor's. */
function email_is_partner(string $email): bool
{
    $email = strtolower(trim($email));
    $db = function_exists('db') ? db() : null;
    if (!$db || $email === '') return false;
    $stmt = @$db->prepare("SELECT 1 FROM m_people WHERE canonical_email=? AND account_kind='distributor' LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

/* This address has a paid order (any letter case). */
function email_has_paid_order(string $email): bool
{
    $email = strtolower(trim($email));
    $db = function_exists('db') ? db() : null;
    if (!$db || $email === '') return false;
    $stmt = @$db->prepare("SELECT 1 FROM m_orders WHERE LOWER(email)=? AND payment_status IN ('captured','partially_refunded','refunded') AND amount_captured>0 LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

/* The country of a person: their contact record, else their latest order, else '' (unknown: leave prices out). */
function email_contact_country(string $email): string
{
    $email = strtolower(trim($email));
    $db = function_exists('db') ? db() : null;
    if (!$db || $email === '') return '';
    $stmt = @$db->prepare("SELECT country_code FROM m_crm_contacts WHERE email=? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $email);
        if ($stmt->execute()) {
            $code = strtoupper(trim((string)($stmt->get_result()->fetch_row()[0] ?? '')));
            if (preg_match('/^[A-Z]{2}$/', $code)) return $code;
        }
    }
    $stmt = @$db->prepare("SELECT country_code FROM m_orders WHERE LOWER(email)=? AND country_code<>'' ORDER BY id DESC LIMIT 1");
    if (!$stmt) return '';
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return '';
    $code = strtoupper(trim((string)($stmt->get_result()->fetch_row()[0] ?? '')));
    return preg_match('/^[A-Z]{2}$/', $code) ? $code : '';
}

/* ---------- time ---------- */

/* The reader's time zone from their country; the Settings default (Central) when it is unknown. */
function email_country_zone(string $cc): string
{
    $zones = ['NG' => 'Africa/Lagos', 'GH' => 'Africa/Accra', 'GB' => 'Europe/London', 'CA' => 'America/Toronto'];
    $cc = strtoupper(trim($cc));
    return $zones[$cc] ?? (string)email_setting_value('zone_default');
}

/* The database's own clock zone: the queue compares scheduled_at with MySQL NOW(), so every time stored is in it. */
function email_db_zone(): DateTimeZone
{
    static $zone = null;
    if ($zone instanceof DateTimeZone) return $zone;
    $offset = 0;
    $db = function_exists('db') ? db() : null;
    if ($db) {
        $q = @mysqli_query($db, 'SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), NOW())');
        if ($q && ($row = mysqli_fetch_row($q))) $offset = (int)round(((int)$row[0]) / 900) * 900;
    }
    $abs = abs($offset);
    return $zone = new DateTimeZone(sprintf('%s%02d:%02d', $offset < 0 ? '-' : '+', intdiv($abs, 3600), intdiv($abs % 3600, 60)));
}

function email_now(): DateTimeImmutable
{
    return new DateTimeImmutable('now', email_db_zone());
}

/* A database time ("2026-12-12 15:00:00") or a Unix time, as a moment. */
function email_moment($when): ?DateTimeImmutable
{
    if ($when instanceof DateTimeImmutable) return $when;
    if ($when instanceof DateTime) return DateTimeImmutable::createFromMutable($when);
    if (is_int($when) || (is_string($when) && ctype_digit($when))) return (new DateTimeImmutable('@'.(int)$when))->setTimezone(email_db_zone());
    $when = trim((string)$when);
    if ($when === '') return null;
    try { return new DateTimeImmutable($when, email_db_zone()); } catch (Throwable $e) { return null; }
}

/* "Dec 12, 2026" */
function email_date($when): string
{
    $m = email_moment($when);
    return $m ? $m->format('M j, Y') : '';
}

/* "9:00 AM CT" in the given zone. */
function email_time($when, string $zone = 'America/Chicago'): string
{
    $m = email_moment($when);
    if (!$m) return '';
    try { $tz = new DateTimeZone($zone); } catch (Throwable $e) { $tz = new DateTimeZone('America/Chicago'); $zone = 'America/Chicago'; }
    $local = $m->setTimezone($tz);
    $abbr = ['America/Chicago' => 'CT', 'Africa/Lagos' => 'WAT'][$zone] ?? $local->format('T');
    return $local->format('g:i A').' '.$abbr;
}

/* The lifetime sentence of a one-time sign-in link, from the seconds the token was issued for (never guessed). */
function email_link_lifetime_line(int $seconds): string
{
    $hours = max(1, (int)round($seconds / 3600));
    return 'This link works once and expires in '.$hours.' '.($hours === 1 ? 'hour' : 'hours').'. If it has expired, ask for a new one on the sign-in page.';
}

/* A member ID, order reference or code set in the mono face so it reads character by character. */
function email_mono(string $text, bool $bold = true): string
{
    return '<span style="font-family:'.(defined('EU_MONO') ? EU_MONO : 'monospace').';font-weight:'.($bold ? '700' : '500').';letter-spacing:.04em">'.esc($text).'</span>';
}

/* Quiet hours as [start, end, morning send hour]; start == end means none. Tests pin them through
   $GLOBALS['upward_email_quiet_hours'] (same idea as the email transport hook); nothing in the application sets it. */
function email_quiet_hours(): array
{
    $pinned = $GLOBALS['upward_email_quiet_hours'] ?? null;
    if (is_array($pinned) && count($pinned) === 3) return array_map('intval', array_values($pinned));
    return [(int)email_setting_value('quiet_start'), (int)email_setting_value('quiet_end'), (int)email_setting_value('send_hour')];
}

/* Is this moment inside quiet hours in the reader's zone? */
function email_in_quiet_hours(string $cc, ?DateTimeImmutable $at = null): bool
{
    [$start, $end] = email_quiet_hours();
    if ($start === $end) return false;
    $hour = (int)($at ?? email_now())->setTimezone(new DateTimeZone(email_country_zone($cc)))->format('G');
    return $start > $end ? ($hour >= $start || $hour < $end) : ($hour >= $start && $hour < $end);
}

/* When a message for this country may go out, in the database's zone. Instant flows go now. Anything else due inside
   quiet hours moves to the morning send hour (never earlier than the end of quiet hours). */
function email_next_send_at(string $cc, ?DateTimeImmutable $due = null, bool $instant = false): DateTimeImmutable
{
    $db = email_db_zone();
    $due = $due ?? email_now();
    if ($instant || !email_in_quiet_hours($cc, $due)) return $due->setTimezone($db);
    [$start, $end, $sendHour] = email_quiet_hours();
    $local = $due->setTimezone(new DateTimeZone(email_country_zone($cc)));
    $hour = (int)$local->format('G');
    $morning = max($sendHour, $end);
    $day = ($start > $end && $hour >= $start) ? $local->modify('+1 day') : $local;
    return $day->setTime($morning, 0, 0)->setTimezone($db);
}

/* "3 to 5 business days": the delivery time of the shipping zone an order goes to, from the order's own totals when
   checkout stored it, else from its country and state; '' when no zone gives one (the email then says nothing). */
function email_order_eta(string $ref, array $totals = []): string
{
    $eta = trim((string)($totals['shipping_eta'] ?? ''));
    if ($eta !== '') return $eta;
    $db = function_exists('db') ? db() : null;
    if (!$db || $ref === '' || !function_exists('shipping_zone_for')) return '';
    $stmt = @$db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1');
    if (!$stmt) return '';
    $stmt->bind_param('s', $ref);
    if (!$stmt->execute()) return '';
    $order = $stmt->get_result()->fetch_assoc();
    if (!$order) return '';
    $cc = strtoupper(trim((string)($order['ship_country'] ?? '') ?: (string)($order['country_code'] ?? '')));
    if ($cc === '') return '';
    $zone = shipping_zone_for($cc, ['state' => (string)($order['ship_state'] ?? '')]);
    return $zone ? trim((string)($zone['eta_text'] ?? '')) : '';
}

/* ---------- money and products ---------- */

function email_money(float $amount, string $currency): string
{
    return money_in($amount, $currency);
}

/* How many days an order line lasts, one serving a day: the label's servings times the quantity (30 a bottle when the
   label gives none). A short-program bottle lasts its program. */
function email_supply_days(array $product, int $qty): int
{
    $qty = max(1, $qty);
    $program = function_exists('product_program') ? product_program($product) : null;
    if ($program) return (int)$program['max_days'];
    $sku = function_exists('facts_sku') ? facts_sku($product) : '';
    $facts = $sku !== '' && function_exists('supplement_facts') ? supplement_facts($sku) : null;
    $servings = (int)($facts['servings'] ?? 0);
    return ($servings > 0 ? $servings : 30) * $qty;
}

/* The label's own directions for a product, plus the program rule for a short-program bottle when the label does not
   already state its day limit. (OnFire's label already ends with its diet and exercise sentence.) '' when the label is
   not on file. */
function email_label_use(array $product): string
{
    $sku = function_exists('facts_sku') ? facts_sku($product) : '';
    $facts = $sku !== '' && function_exists('supplement_facts') ? supplement_facts($sku) : null;
    $use = trim((string)($facts['use'] ?? ''));
    if ($use === '') return '';
    $program = function_exists('product_program') ? product_program($product) : null;
    if ($program && stripos($use, (int)$program['max_days'].' days') === false) $use .= ' '.program_rule($program);
    return $use;
}

/* What an email shows of a product: name, page, photo, its one promise and outcome, the retail price in the reader's
   currency ('' when the country is unknown, not open, or the price is 0) and the label's directions. */
function email_product_view(int $pid, string $cc): array
{
    $view = ['id' => $pid, 'name' => '', 'url' => '', 'img' => '', 'promise' => '', 'outcome' => '', 'price_text' => '', 'use' => '', 'sku' => '', 'slug' => ''];
    $onSale = function_exists('product') ? product($pid) : null;
    $row = $onSale ?: (function_exists('product_row') ? product_row($pid) : null);
    if (!$row) return $view;
    $base = function_exists('app_url') ? (string)app_url() : '';
    $entry = function_exists('product_lineup_entry') ? product_lineup_entry($row) : null;
    $sku = function_exists('facts_sku') ? facts_sku($row) : '';
    if ($sku === '' && $entry) $sku = (string)$entry['sku'];
    $view['name'] = trim((string)($row['product_name'] ?? ($entry['name'] ?? '')));
    $view['url'] = $base.'/m/product.php?id='.(int)$row['product_id'];
    $view['sku'] = $sku;
    $view['slug'] = (string)($entry['slug'] ?? '');
    if ($entry && is_file(dirname(__DIR__).'/assets/products/'.$entry['slug'].'.jpg')) $view['img'] = $base.'/m/assets/products/'.$entry['slug'].'.jpg';
    elseif (function_exists('pimg') && ($photo = pimg($row)) !== '') $view['img'] = $base.$photo;
    if ($sku !== '' && function_exists('product_outcome')) {
        $outcome = product_outcome($sku);
        $view['promise'] = trim((string)$outcome['promise']);
        $view['outcome'] = trim((string)$outcome['outcome']);
    }
    $view['use'] = email_label_use($row);
    /* the retail price, never a partner's: an email is read away from the site, so the channel is fixed to retail
       (pricing_display_price() would read the session of whoever happens to send it) */
    $country = ($onSale && $cc !== '' && function_exists('country_get')) ? country_get($cc) : null;
    if ($country && (int)($country['enabled'] ?? 0) === 1 && function_exists('price_unit')) {
        $unit = price_unit($onSale, 'retail', $country);
        if ((float)$unit['local'] > 0) $view['price_text'] = money_in((float)$unit['local'], (string)$unit['currency']);
    }
    return $view;
}

/* The welcome code this person may be offered: the live welcome promo, or null when there is none, promotions are off,
   the address has bought before (the code is for a first order), or the address is a Brand Partner's. */
function email_welcome_code_for(string $email): ?array
{
    @include_once __DIR__.'/offers.php';
    if (!function_exists('welcome_offer') || !function_exists('promotions_enabled') || !promotions_enabled()) return null;
    $promo = welcome_offer();
    if (!$promo) return null;
    $cc = email_contact_country($email);
    if ($cc !== '' && !promo_works_in($promo, country_get($cc))) return null;   /* the reader's country does not take the code (plan_shop.php) */
    if (promo_first_order_blocked($promo, $email, '')) return null;
    if (email_is_partner($email)) return null;
    return $promo;
}

/* The Brand Partner member id on this address ('' when the address is not a partner's). */
function email_partner_member_id(string $email): string
{
    $email = strtolower(trim($email));
    $db = function_exists('db') ? db() : null;
    if (!$db || $email === '') return '';
    $stmt = @$db->prepare("SELECT legacy_distributor_id FROM m_people WHERE canonical_email=? AND account_kind='distributor' AND legacy_distributor_id IS NOT NULL ORDER BY id LIMIT 1");
    if (!$stmt) return '';
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return '';
    return trim((string)($stmt->get_result()->fetch_row()[0] ?? ''));
}

/* ---------- orders and Smartship ---------- */

/* The order row for a reference (null when there is none). */
function email_order_row(string $ref): ?array
{
    $ref = strtoupper(trim($ref));
    $db = function_exists('db') ? db() : null;
    if (!$db || $ref === '') return null;
    $stmt = @$db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('s', $ref);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* When an order reached the customer: the first 'delivered' step recorded for it (the Orders page, a stockist
   handover), else the moment it was first marked delivered (m_orders.delivered_at, kept by order_shipment_recorded()
   since feat/close-gap), else five days after it shipped, else null (not shipped yet). $order needs its ref; shipped_at
   and delivered_at are read from the order when they are not given. */
function email_order_delivered_at(array $order): ?DateTimeImmutable
{
    $ref = strtoupper(trim((string)($order['ref'] ?? '')));
    $db = function_exists('db') ? db() : null;
    if ($db && $ref !== '') {
        $stmt = @$db->prepare("SELECT MIN(created_at) FROM m_fulfillment_actions WHERE order_ref=? AND to_stage='delivered'");
        if ($stmt) {
            $stmt->bind_param('s', $ref);
            if ($stmt->execute()) {
                $at = email_moment((string)($stmt->get_result()->fetch_row()[0] ?? ''));
                if ($at) return $at;
            }
        }
    }
    if ((!array_key_exists('shipped_at', $order) || !array_key_exists('delivered_at', $order)) && $ref !== '') $order = $order + (email_order_row($ref) ?? []);
    $delivered = email_moment((string)($order['delivered_at'] ?? ''));
    if ($delivered) return $delivered;
    $shipped = email_moment((string)($order['shipped_at'] ?? ''));
    return $shipped ? $shipped->modify('+5 days') : null;
}

/* The products of this order that the same address had in no earlier paid order, dearest line first. $order needs its
   ref (or id, email and paid_at). */
function email_first_time_products(array $order): array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    if (empty($order['id']) || !array_key_exists('email', $order)) $order = email_order_row((string)($order['ref'] ?? '')) ?? [];
    $id = (int)($order['id'] ?? 0);
    $email = strtolower(trim((string)($order['email'] ?? '')));
    $paid = (string)(($order['paid_at'] ?? '') ?: ($order['created_at'] ?? ''));
    if ($id <= 0 || $email === '' || $paid === '') return [];
    $lines = $db->query('SELECT product_id, MAX(price) price, MIN(id) first FROM m_order_items WHERE order_id='.$id.' AND product_id>0 GROUP BY product_id ORDER BY price DESC, first');
    if (!$lines) return [];
    $earlier = @$db->prepare("SELECT 1 FROM m_orders o JOIN m_order_items oi ON oi.order_id=o.id
        WHERE LOWER(o.email)=? AND o.id<>? AND oi.product_id=? AND o.payment_status IN ('captured','partially_refunded','refunded') AND o.amount_captured>0
          AND (COALESCE(o.paid_at,o.created_at)<? OR (COALESCE(o.paid_at,o.created_at)=? AND o.id<?)) LIMIT 1");
    if (!$earlier) return [];
    $out = [];
    while ($line = $lines->fetch_assoc()) {
        $pid = (int)$line['product_id'];
        $earlier->bind_param('siissi', $email, $id, $pid, $paid, $paid, $id);
        if ($earlier->execute() && !$earlier->get_result()->fetch_row()) $out[] = $pid;
    }
    return $out;
}

/* This address has an active Smartship that sends this product (a line of the Smartship, or its main product). */
function email_smartship_has(string $email, int $pid): bool
{
    $email = strtolower(trim($email));
    $db = function_exists('db') ? db() : null;
    if (!$db || $email === '' || $pid <= 0) return false;
    $stmt = @$db->prepare("SELECT 1 FROM m_subscriptions s WHERE LOWER(s.email)=? AND s.status='active'
        AND (s.product_id=? OR EXISTS (SELECT 1 FROM m_subscription_items i WHERE i.subscription_id=s.id AND i.product_id=?)) LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('sii', $email, $pid, $pid);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

/* A paid order of this address, newer than the order $ref, holds this product. */
function email_reordered_since(string $email, int $pid, string $ref): bool
{
    $db = function_exists('db') ? db() : null;
    $email = strtolower(trim($email));
    $order = email_order_row($ref);
    if (!$db || $email === '' || $pid <= 0 || !$order) return false;
    $id = (int)$order['id'];
    $paid = (string)(($order['paid_at'] ?? '') ?: ($order['created_at'] ?? ''));
    $stmt = @$db->prepare("SELECT 1 FROM m_orders o JOIN m_order_items oi ON oi.order_id=o.id
        WHERE LOWER(o.email)=? AND o.id<>? AND oi.product_id=? AND o.payment_status IN ('captured','partially_refunded') AND o.amount_captured>0
          AND (COALESCE(o.paid_at,o.created_at)>? OR (COALESCE(o.paid_at,o.created_at)=? AND o.id>?)) LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('siissi', $email, $id, $pid, $paid, $paid, $id);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

/* The Smartship sentence for a reader's country, or '' where Smartship is not offered (smartship_offered()): the
   interval and the saving come from the Smartship and Pricing settings; the saving is named only where it applies in that
   country (smartship_display_percent()), elsewhere the sentence says only what Smartship does. */
function email_smartship_line(string $cc): string
{
    @include_once __DIR__.'/smartship.php';
    $country = ($cc !== '' && function_exists('country_get')) ? country_get($cc) : null;
    if (!$country || !function_exists('smartship_offered') || !smartship_offered($country)) return '';
    $pct = function_exists('smartship_display_percent') ? (float)(smartship_display_percent($country) ?? 0) : 0.0;   /* the saving only where it applies in the reader's country */
    $days = function_exists('smartship_interval_days') ? smartship_interval_days($country) : 30;
    if ($pct <= 0) return 'Never run out: Smartship sends it every '.$days.' days, with a reminder before each one. Pause or cancel online any time.';
    return 'Never run out: Smartship sends it every '.$days.' days at '.rtrim(rtrim(number_format($pct, 1), '0'), '.').'% off, with a reminder before each one. Pause or cancel online any time.';
}

/* ---------- the footer line that says why this email came ---------- */

/* $unsubscribe is the person's own unsubscribe link ('' for an order or account email). */
function email_footer_notice(string $flow, string $kind, string $to, string $unsubscribe): string
{
    $link = $unsubscribe !== '' ? ' <a href="'.esc($unsubscribe).'" style="color:#ecd27a;text-decoration:underline">Unsubscribe</a>.' : '';
    if ($kind === 'transactional') return 'You are getting this email because of your Upward order or account.';
    if ($kind === 'requested') {
        $notice = trim((string)(email_flow($flow)['notice'] ?? ''));
        return ($notice !== '' ? $notice : 'You asked us for this email.').$link;
    }
    if ($kind === 'partner') {
        $member = email_partner_member_id($to);
        $inProgram = $member !== '' && function_exists('country_member_in_program') && country_member_in_program($member);
        return ($inProgram ? 'You are getting this because you are an Upward Brand Partner.' : 'You are getting this because you have an Upward account.').$link;
    }
    /* a marketing email that can reach people who never signed up (the review request, under REVIEW_REQUEST_COUNTRIES)
       says why it came in its own registry notice */
    $notice = trim((string)(email_flow($flow)['notice'] ?? ''));
    if ($notice !== '') return $notice.$link;
    return 'You are getting this because you signed up for Upward email.'.$link;
}

/* ---------- link tags ---------- */

/* Adds utm_source=email, utm_medium, utm_campaign and utm_content (the message's random click token) to every link to
   this site, so a visit from an email is counted and marks the reader as engaged. Never tagged: the sign-in and setup
   emails (their links carry one-time tokens), pages that open a document or an account with a signed link, and any
   link whose query already carries a token. First-touch attribution stores the landing address, and it must never
   store a token. A #fragment stays at the end. */
function email_tag_links(string $html, string $flow, string $kind, string $token, string $campaign = ''): string
{
    if (!preg_match('/^[a-f0-9]{12}$/', $token)) return $html;
    if (defined('MAIL_LINK_FLOWS') && in_array($flow, MAIL_LINK_FLOWS, true)) return $html;
    $base = function_exists('app_url') ? rtrim((string)app_url(), '/') : '';
    if ($base === '') return $html;
    $medium = $flow === 'broadcast' ? 'campaign' : (in_array($kind, ['marketing', 'requested', 'partner'], true) ? 'lifecycle' : 'transactional');
    $slug = trim(preg_replace('/[^a-z0-9_-]+/', '-', strtolower($campaign)), '-');
    $name = $slug !== '' ? $slug : $flow;
    $skipPages = '~/(reset|verify|business-claim|unsubscribe|unsub|receipt|credit-note|order-status|payment-proof|order|pay|business-pay|paypal|stay|birthday)\.php$~i';
    $skipKeys = ['t', 's', 'k', 'x', 'o', 'token', 'sig'];
    return (string)preg_replace_callback('~(<a\b[^>]*?\bhref=)(["\'])([^"\']*)\2~i', static function (array $m) use ($base, $medium, $name, $token, $skipPages, $skipKeys): string {
        $raw = html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (stripos($raw, $base.'/') !== 0 && strcasecmp($raw, $base) !== 0) return $m[0];
        $parts = parse_url($raw);
        if ($parts === false) return $m[0];
        if (preg_match($skipPages, (string)($parts['path'] ?? ''))) return $m[0];
        parse_str((string)($parts['query'] ?? ''), $query);
        foreach ($skipKeys as $key) if (array_key_exists($key, $query)) return $m[0];
        foreach (array_keys($query) as $key) if (stripos((string)$key, 'utm_') === 0) return $m[0];
        $fragment = '';
        $hash = strpos($raw, '#');
        if ($hash !== false) { $fragment = substr($raw, $hash); $raw = substr($raw, 0, $hash); }
        $tags = 'utm_source=email&utm_medium='.rawurlencode($medium).'&utm_campaign='.rawurlencode($name).'&utm_content='.$token;
        $url = $raw.(strpos($raw, '?') === false ? '?' : (substr($raw, -1) === '?' || substr($raw, -1) === '&' ? '' : '&')).$tags.$fragment;
        return $m[1].$m[2].htmlspecialchars($url, ENT_QUOTES, 'UTF-8').$m[2];
    }, $html);
}

/* ---------- truths confirmed just before sending ----------
   A message's check_ref is a '|' list of rules ("nobuy|promo:WELCOME15|stock:12"). Each rule is a function
   email_check_<rule>(array $message, string $arg): string returning '' when the email may go, or the reason it may not.
   Later groups add rules by adding functions. The promo rule does not stop the email: it takes the ended code out. */

/* ['ok' => bool, 'reason' => string, 'html' => the HTML to send]. An unknown rule fails closed. */
function email_send_checks(array $message): array
{
    $html = (string)($message['html'] ?? '');
    foreach (preg_split('/\|/', (string)($message['check_ref'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $rule) {
        $rule = trim($rule);
        if ($rule === '') continue;
        [$name, $arg] = array_pad(explode(':', $rule, 2), 2, '');
        $name = strtolower(trim($name));
        if ($name === 'promo') {
            $ended = email_check_promo($message, trim($arg));
            if ($ended === '') continue;
            if (!empty(email_flow((string)($message['flow'] ?? ''))['code_required'])) return ['ok' => false, 'reason' => $ended, 'html' => $html];
            $html = (string)preg_replace('~<!--eu:code-->.*?<!--/eu:code-->~s', '', $html);
            continue;
        }
        $fn = 'email_check_'.preg_replace('/[^a-z0-9_]/', '', $name);
        if ($name === '' || !function_exists($fn)) return ['ok' => false, 'reason' => 'unknown rule '.$name, 'html' => $html];
        $reason = (string)$fn($message, trim($arg));
        if ($reason !== '') return ['ok' => false, 'reason' => $reason, 'html' => $html];
    }
    return ['ok' => true, 'reason' => '', 'html' => $html];
}

/* nobuy: the person has paid for an order since this email was queued. */
function email_check_nobuy(array $message, string $arg): string
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return 'database unavailable';
    $email = strtolower(trim((string)($message['to_email'] ?? '')));
    $since = (string)($message['created_at'] ?? '');
    $stmt = @$db->prepare("SELECT 1 FROM m_orders WHERE LOWER(email)=? AND payment_status IN ('captured','partially_refunded') AND amount_captured>0
        AND COALESCE(paid_at,created_at)>=? LIMIT 1");
    if (!$stmt) return 'orders unreadable';
    $stmt->bind_param('ss', $email, $since);
    if (!$stmt->execute()) return 'orders unreadable';
    return $stmt->get_result()->fetch_row() ? 'bought since it was queued' : '';
}

/* promo:CODE: the code has ended, or it is a first-order code and this address has bought. */
function email_check_promo(array $message, string $code): string
{
    @include_once __DIR__.'/offers.php';
    if ($code === '' || !function_exists('promo_lookup')) return 'no code';
    $promo = promo_lookup($code);
    if (!$promo) return 'code '.strtoupper($code).' has ended';
    $cc = email_contact_country((string)($message['to_email'] ?? ''));
    if ($cc !== '' && !promo_works_in($promo, country_get($cc))) return 'code '.strtoupper($code).' does not apply in '.$cc;
    if (promo_first_order_blocked($promo, (string)($message['to_email'] ?? ''), '')) return 'code '.strtoupper($code).' is for a first order';
    return '';
}

/* stock:PID: the product is off sale, priced 0 or sold out (a pack: one of its bottles is). */
function email_check_stock(array $message, string $arg): string
{
    $pid = (int)$arg;
    $p = $pid > 0 && function_exists('product') ? product($pid) : null;
    if (!$p || (string)($p['status'] ?? '1') === '0') return 'product '.$pid.' is not on sale';
    if ((float)($p['price'] ?? 0) <= 0) return 'product '.$pid.' has no price';
    if (function_exists('product_is_pack') && product_is_pack($p)) {
        @include_once __DIR__.'/packs.php';
        return (function_exists('pack_available') && pack_available($p)) ? '' : 'pack '.$pid.' is sold out';
    }
    return (int)($p['qty'] ?? 0) > 0 ? '' : 'product '.$pid.' is sold out';
}

/* partner:MEMBERID: the Brand Partner's country does not run the program. */
function email_check_partner(array $message, string $memberId): string
{
    return (function_exists('country_member_in_program') && country_member_in_program($memberId)) ? '' : 'partner '.$memberId.' is not in a program country';
}

/* order:REF: the order was refunded, canceled or released. */
function email_check_order(array $message, string $ref): string
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return 'database unavailable';
    $ref = strtoupper(trim($ref));
    $stmt = @$db->prepare('SELECT status,payment_status FROM m_orders WHERE ref=? LIMIT 1');
    if (!$stmt) return 'orders unreadable';
    $stmt->bind_param('s', $ref);
    if (!$stmt->execute()) return 'orders unreadable';
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) return 'order '.$ref.' not found';
    if (in_array((string)$row['status'], ['cancelled', 'released', 'expired', 'refunded'], true) || (string)$row['payment_status'] === 'refunded') return 'order '.$ref.' was '.((string)$row['payment_status'] === 'refunded' ? 'refunded' : $row['status']);
    return '';
}

/* reorder:PID:REF: the person has paid for a newer order (than REF) that holds the product. */
function email_check_reorder(array $message, string $arg): string
{
    [$pid, $ref] = array_pad(explode(':', $arg, 2), 2, '');
    if ((int)$pid <= 0 || trim($ref) === '') return 'reorder check incomplete';
    return email_reordered_since((string)($message['to_email'] ?? ''), (int)$pid, trim($ref)) ? 'product '.(int)$pid.' was reordered' : '';
}

/* smartship:PID: an active Smartship already sends the product. */
function email_check_smartship(array $message, string $arg): string
{
    return email_smartship_has((string)($message['to_email'] ?? ''), (int)$arg) ? 'product '.(int)$arg.' is on an active Smartship' : '';
}

/* interest:EMAIL: the person who asked about the Brand Partner program became a Brand Partner, or their question is no
   longer open (staff closed it). Checked for the address the message goes to. */
function email_check_interest(array $message, string $arg): string
{
    $email = strtolower(trim((string)($message['to_email'] ?? '')));
    if ($email === '') $email = strtolower(trim($arg));
    if (email_is_partner($email)) return 'already a Brand Partner';
    $db = function_exists('db') ? db() : null;
    if (!$db) return 'database unavailable';
    $stmt = @$db->prepare('SELECT status FROM m_partner_interest WHERE email=? ORDER BY id DESC LIMIT 1');
    if (!$stmt) return 'partner questions unreadable';
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return 'partner questions unreadable';
    $status = $stmt->get_result()->fetch_row()[0] ?? null;
    if ($status === null) return 'no partner question on file';
    return (string)$status === 'new' ? '' : 'partner question is '.$status;
}

/* How many test sends this operator has left this hour (mail_send_test() allows 20). */
function email_test_sends_left(string $operatorRef): int
{
    $db = function_exists('db') ? db() : null;
    $operatorRef = substr(trim($operatorRef), 0, 110);
    if (!$db || $operatorRef === '') return 0;
    $stmt = @$db->prepare('SELECT hits FROM m_rate WHERE rkey=? AND reset_at>=NOW() LIMIT 1');
    if (!$stmt) return 0;
    $key = substr('email-test:'.$operatorRef, 0, 160);
    $stmt->bind_param('s', $key);
    if (!$stmt->execute()) return 0;
    $hits = (int)($stmt->get_result()->fetch_row()[0] ?? 0);
    return max(0, 20 - $hits);
}

/* bundle:PID: the bundle's dated price has ended or not started, or the bundle is off sale (a campaign built around
   the Christmas Trio never goes out after the Trio ends). */
function email_check_bundle(array $message, string $arg): string
{
    @include_once __DIR__.'/pricing.php';
    @include_once __DIR__.'/packs.php';
    $pid = (int)$arg;
    $row = $pid > 0 && function_exists('product_row') ? product_row($pid) : null;
    if (!$row || !function_exists('product_is_bundle') || !product_is_bundle($row) || !function_exists('bundle_offer')) return 'bundle '.$pid.' not found';
    if ((string)($row['status'] ?? '1') === '0' || (float)($row['price'] ?? 0) <= 0) return 'bundle '.$pid.' is not on sale';
    return bundle_offer($row)['live'] ? '' : 'bundle '.$pid.' offer has ended';
}

/* campaign:ID: the campaign was canceled or stopped (back to a draft) after this email was queued, or its code or
   bundle is no longer live. */
function email_check_campaign(array $message, string $arg): string
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return 'database unavailable';
    $id = (int)$arg;
    $stmt = @$db->prepare('SELECT status, promo_code, bundle_product_id FROM m_email_campaigns WHERE id=? LIMIT 1');
    if (!$stmt) return 'campaigns unreadable';
    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) return 'campaigns unreadable';
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) return 'campaign '.$id.' not found';
    if (!in_array((string)$row['status'], ['sending', 'sent'], true)) return 'campaign '.$id.' is '.$row['status'];
    $code = strtoupper(trim((string)($row['promo_code'] ?? '')));
    if ($code !== '') {
        @include_once __DIR__.'/offers.php';
        if (!function_exists('promo_lookup') || !promo_lookup($code)) return 'code '.$code.' has ended';
    }
    if ((int)($row['bundle_product_id'] ?? 0) > 0) return email_check_bundle($message, (string)(int)$row['bundle_product_id']);
    return '';
}

/* ---------- engagement ---------- */

/* A tracked email link was opened: mark the contact who got that email as engaged. The token is random (step 5 of the
   email foundations), so the address never appears in the link. Two steps with a bound address, so the two tables'
   collations never have to match. */
function email_record_click(string $token): void
{
    if (!preg_match('/^[a-f0-9]{12}$/', $token)) return;
    $db = function_exists('db') ? db() : null;
    if (!$db) return;
    $find = @$db->prepare('SELECT to_email FROM m_email_queue WHERE click_token=? LIMIT 1');
    if (!$find) return;
    $find->bind_param('s', $token);
    if (!$find->execute()) return;
    $email = (string)($find->get_result()->fetch_row()[0] ?? '');
    if ($email === '') return;
    email_mark_engaged($email);
}

/* The contact opened or clicked an email. That also answers the yearly list check: a contact waiting on it ('asked') or
   whose marketing email stopped ('sunset') is back to normal. */
function email_mark_engaged(string $email): void
{
    $email = strtolower(trim($email));
    $db = function_exists('db') ? db() : null;
    if (!$db || $email === '') return;
    $stmt = @$db->prepare("UPDATE m_crm_contacts SET last_engaged_at=NOW(),
        sunset_status=IF(sunset_status IN ('asked','sunset'),'',sunset_status) WHERE email=?");
    if (!$stmt) return;
    $stmt->bind_param('s', $email);
    @$stmt->execute();
}
