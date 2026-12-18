<?php
declare(strict_types=1);

require_once __DIR__.'/payments.php';
require_once __DIR__.'/paystack.php';
require_once __DIR__.'/bank_transfer.php';
require_once __DIR__.'/paypal_vault.php';

/* Whether a bottle may be sent on Smartship. A bottle whose label sets a short program (a few days of use, then weeks
   before repeating: product_program() in facts.php) is never sent on a schedule; it is sold one-time only. Every path
   that can put a bottle on Smartship asks here: the bag, an order's Smartship lines, a Smartship made or changed on the
   account page, and each renewal. */
function smartship_eligible(array $product): bool
{
    return !(function_exists('product_program') && product_program($product) !== null);
}

/* How a Smartship in $country renews by itself, chosen per country: 'paystack' (a card saved with Paystack, Nigeria),
   'paypal' (a PayPal account saved with PayPal Vault, the United States, only once the owner's "Check PayPal saved
   payments" passed for the keys in use: paypal_vault_ready() in paypal_vault.php), or '' (no way to renew there yet).
   The country's one payment route (payment_method_allowed_in) still decides, so a route never crosses countries. */
function smartship_renewal_method(array $country): string
{
    $code = strtoupper(trim((string)($country['country_code'] ?? '')));
    $currency = strtoupper(trim((string)($country['currency'] ?? '')));
    if (smartship_renews_by_saved_card($country) && payment_method_allowed_in('paystack', $code)) return 'paystack';
    if ($currency === 'USD' && paypal_vault_ready() && payment_method_allowed_in('paypal', $code)) return 'paypal';
    return '';
}

/* The renewal route of a country in a few words, for Admin > Switches and the readiness page. */
function smartship_route_phrase(array $country): string
{
    $method = smartship_renewal_method($country);
    if ($method === 'paystack') return 'Paystack saved card';
    if ($method === 'paypal') return 'PayPal saved payments';
    $code = strtoupper(trim((string)($country['country_code'] ?? '')));
    if (strtoupper((string)($country['currency'] ?? '')) === 'USD' && payment_method_allowed_in('paypal', $code) && !payment_method_allowed_in('paystack', $code)) return 'waiting for PayPal saved payments';
    if (payment_method_allowed_in('paystack', $code)) return 'waiting for Paystack';
    return 'no way to renew yet';
}

/* 'Nigeria: Paystack saved card. United States: waiting for PayPal saved payments.' for every enabled country. */
function smartship_routes_text(): string
{
    $parts = [];
    foreach ((function_exists('countries_all') ? countries_all(true) : []) as $country) {
        $parts[] = (string)($country['name'] ?? $country['country_code'] ?? '').': '.smartship_route_phrase($country).'.';
    }
    return implode(' ', $parts);
}

/* Whether Smartship is offered to a shopper in $country (the visitor's country when null). It is offered only where a
   renewal can really be charged: the switch is on and the country has a renewal route (smartship_renewal_method():
   Paystack saved card in Nigeria, PayPal saved payments in the United States once checked). Without one, nothing there
   offers Smartship (go-live audit 2026-11-12, #87). Every page that shows a Smartship option, price or button, and every
   server path that can start one (the bag, add.php, an order's Smartship lines, the account page), asks here. */
function smartship_offered(?array $country = null): bool
{
    if (!function_exists('subscriptions_enabled') || !subscriptions_enabled()) return false;
    $country = $country ?: (function_exists('country_current') ? country_current() : null);
    return is_array($country) && smartship_renewal_method($country) !== '';
}

/* Why Smartship cannot be started here, in plain words, for the shopper. */
function smartship_unoffered_text(?array $country = null): string
{
    $country = $country ?: (function_exists('country_current') ? country_current() : null);
    $name = trim((string)($country['name'] ?? ''));
    return 'Smartship is not available'.($name !== '' ? ' in '.$name : '').' yet.';
}

/* Why a bottle is not on Smartship, in plain words, for the shopper. */
function smartship_refusal_text(array $product): string
{
    $program = function_exists('product_program') ? product_program($product) : null;
    $name = trim((string)($product['product_name'] ?? '')) ?: 'This bottle';
    return $name.' is not sent on Smartship. Its label sets a short program'.($program ? ': '.lcfirst(program_rule($program)) : '.');
}

/* The bag's Smartship lines (product id => 1) as the bag, the checkout and the order use them. A line that cannot be on
   Smartship (the bottle's label sets a short program, or Smartship is not offered to this shopper) is dropped from the
   session here, so it is priced and ordered as a one-time line however it got there (an old order put back in the bag, a
   hand-made request, a change of country), and the bag says so once (smartship_bag_note()). */
function smartship_bag_lines(): array
{
    $subs = (isset($_SESSION['msub']) && is_array($_SESSION['msub'])) ? $_SESSION['msub'] : [];
    $offered = smartship_offered();
    foreach (array_keys($subs) as $id) {
        $product = function_exists('product') ? product((int)$id) : null;
        if ($offered && (!$product || smartship_eligible($product))) continue;
        unset($subs[$id], $_SESSION['msub'][$id]);
        if ($product) $_SESSION['msub_dropped'][(int)$id] = $offered ? 1 : 'country';
    }
    return $subs;
}

/* The message for bag lines that smartship_bag_lines() changed to one-time; shown once, '' when there is none. */
function smartship_bag_note(): string
{
    $dropped = (isset($_SESSION['msub_dropped']) && is_array($_SESSION['msub_dropped'])) ? $_SESSION['msub_dropped'] : [];
    unset($_SESSION['msub_dropped']);
    $notes = []; $names = [];
    foreach ($dropped as $id => $why) {
        $product = function_exists('product') ? product((int)$id) : null;
        if (!$product) continue;
        if ($why === 'country') $names[] = (string)$product['product_name'];
        else $notes[] = smartship_refusal_text($product).' It is in your bag as a one-time purchase.';
    }
    if ($names) $notes[] = smartship_unoffered_text().' '.implode(' and ', $names).' '.(count($names) === 1 ? 'is' : 'are').' in your bag as a one-time purchase.';
    return implode(' ', $notes);
}

/* Days between Smartship deliveries in $country (the visitor's when null): 28 where the Reward Plan runs
   (plan_smartship.php), elsewhere 30 (Admin setting smartship.interval_days). Every page prints this number, and the
   renewal job uses it, so the offer and the engine cannot disagree (go-live audit 2026-11-12, #4). */
function smartship_interval_days(?array $country = null): int
{
    if (plan_shop($country)) return PLAN_SMARTSHIP_DAYS;
    $value = setting('smartship.interval_days', 30);
    return is_numeric($value) ? max(1, min(365, (int)$value)) : 30;
}

/* How many bottles one Smartship delivery needs so the supply lasts until the next one: 1 for a bottle whose label
   holds a full interval of servings, 2 for a 15-serving bottle on a 30-day interval. The product page selects this
   many when Smartship is chosen and says why (go-live audit 2026-11-12, #23). */
function smartship_default_qty(array $product): int
{
    $sku = function_exists('facts_sku') ? facts_sku($product) : '';
    $facts = ($sku !== '' && function_exists('supplement_facts')) ? supplement_facts($sku) : null;
    $servings = (int)($facts['servings'] ?? 0);
    if ($servings <= 0) return 1;
    return max(1, min(3, (int)ceil(smartship_interval_days() / $servings)));
}

/* Days before a renewal that the reminder goes out: at least 7 (auto-renewal laws ask for a reminder well before the
   charge), at most 30. Migration 025 stored 3; the floor makes that 7 without a migration. */
function smartship_notice_days(): int
{
    $value = setting('smartship.notice_days', 7);
    return is_numeric($value) ? max(7, min(30, (int)$value)) : 7;
}

/* The days between deliveries of one Smartship: its own, else its country's. */
function smartship_interval_of(array $subscription): int
{
    return max(1, (int)(($subscription['interval_days'] ?? 0) ?: smartship_interval_days(smartship_country_for($subscription))));
}

/* The delivery intervals a subscriber may choose on their Smartship page (Admin setting smartship.interval_choices,
   '30,60,90' by default; each 7 to 180 days). Where the Reward Plan runs: every 28 days for a Brand Partner, whose points
   are counted over 28 days, and 28, 56 or 84 for a customer. */
function smartship_interval_choices(?array $subscription = null): array
{
    if ($subscription !== null && plan_shop(smartship_country_for($subscription))) {
        return smartship_channel_for($subscription) === 'member_smartship' ? [PLAN_SMARTSHIP_DAYS] : [PLAN_SMARTSHIP_DAYS, 2 * PLAN_SMARTSHIP_DAYS, 3 * PLAN_SMARTSHIP_DAYS];
    }
    $raw = setting('smartship.interval_choices', '30,60,90');
    $parts = is_array($raw) ? $raw : preg_split('/[,\s]+/', (string)$raw, -1, PREG_SPLIT_NO_EMPTY);
    $days = [];
    foreach ((array)$parts as $part) if (is_numeric($part)) $days[] = max(7, min(180, (int)$part));
    $days = array_values(array_unique($days));
    sort($days, SORT_NUMERIC);
    return $days ?: [30, 60, 90];
}

/* The words for how a Smartship is paid, in each renewal sentence: the saved card, a bank transfer, or PayPal. */
function smartship_terms_payment(string $method): string
{
    if ($method === 'paypal') return 'charged to your PayPal account';
    if ($method === 'bank_transfer') return 'reserved for you each time, with an email on how to pay by bank transfer';
    return 'charged to the card you pay with today';
}

/* The Smartship terms, one sentence the buyer agrees to beside the order button. The same string is shown at checkout,
   kept as the consent record and repeated in the started email. $amount is what the bottles cost each delivery (before
   delivery and tax), $firstDate the first renewal date. */
function smartship_terms_text(float $amount, string $currency, int $days, string $method, string $firstDate, string $dayText = ''): string
{
    $ts = strtotime($firstDate) ?: strtotime('today +'.max(1, $days).' days');
    return 'Smartship renews automatically every '.max(1, $days).' days at '.money_in($amount, $currency).' for these bottles, plus any delivery charge and tax, '
        .smartship_terms_payment($method).', until you cancel. '.($dayText !== '' ? $dayText.' ' : '').'Skip, pause or cancel online any time from your account; cancel before '.date('F j, Y', $ts).' to stop the next delivery.';
}

/* What the Smartship lines of a bag (cart_compute() or checkout_quote()) cost each delivery at the Smartship price,
   before delivery and tax: what a renewal charges for the bottles. 0 when the bag has no Smartship line. */
function smartship_bag_amount(array $totals): float
{
    $country = function_exists('country_current') ? country_current() : null;
    $amount = 0.0;
    foreach ((array)($totals['items'] ?? []) as $item) {
        if (empty($item['sub'])) continue;
        $product = product((int)$item['product_id']);
        if (!$product) continue;
        $unit = price_unit($product, (string)($item['price_channel'] ?? 'customer_smartship'), $country);
        $amount += pricing_round((float)$unit['local'] * (int)$item['qty']);
    }
    return pricing_round($amount);
}

/* The terms sentence for a bag at checkout, for the way the buyer pays now (a card payment renews on that card, anything
   else by bank transfer, PayPal by PayPal). */
function smartship_bag_terms(array $totals, string $method): string
{
    $method = in_array($method, ['paystack', 'paypal'], true) ? $method : 'bank_transfer';
    $country = country_current();
    $days = smartship_interval_days($country);
    return smartship_terms_text(smartship_bag_amount($totals), (string)($totals['currency'] ?? 'USD'), $days, $method, smartship_first_renewal($country), plan_smartship_day_text($country));
}

/* The first renewal of a Smartship that starts today in $country (Y-m-d): one interval on, on a day renewals run there. */
function smartship_first_renewal(?array $country): string
{
    return plan_smartship_day(date('Y-m-d', strtotime('today +'.smartship_interval_days($country).' days')), $country);
}

/* The consent record kept with the order: when, the exact terms, their hash and a keyed hash of the network address
   (never the address itself). It travels in the payment intent's customer snapshot to smartship_start_from_order(). */
function smartship_consent_record(string $terms): array
{
    $ip = function_exists('client_ip') ? (string)client_ip() : '';
    $secret = function_exists('_app_secret') ? (string)_app_secret() : '';
    return ['at' => gmdate('c'), 'text' => $terms, 'sha256' => hash('sha256', $terms), 'ip_hash' => hash('sha256', $ip.'|'.$secret)];
}

/* How this Smartship is paid, for the customer: 'Card ending 4081', 'Bank transfer' or 'PayPal'. */
function smartship_payment_text(mysqli $db, array $subscription): string
{
    $method = (string)($subscription['payment_method'] ?? 'paystack');
    if ($method === 'bank_transfer') return 'Bank transfer';
    if ($method === 'paypal') return 'PayPal';
    $auth = paystack_authorization_for($db, '', (string)($subscription['user_id'] ?? ''));
    $last4 = $auth ? (string)($auth['last4'] ?? '') : '';
    return $last4 !== '' ? 'Card ending '.$last4 : 'Saved card';
}

/* The bottles on a Smartship as 'Name x 2' lines (plain text). */
function smartship_lines_text(mysqli $db, array $subscription): array
{
    $out = [];
    foreach (smartship_items($db, $subscription) as $line) {
        $product = product((int)$line['product_id']);
        if ($product) $out[] = (string)$product['product_name'].' x '.(int)$line['qty'];
    }
    return $out;
}

/* The days, counted from the renewal date, a payment is tried: 0, 2 and 4, or 0, 1 and 2 where the Reward Plan runs. */
const SMARTSHIP_PLAN_RETRY_DAYS = [0, 1, 2];   /* the last try is in before the week closes (plan_smartship.php) */
function smartship_retry_days(?array $country = null): array
{
    if ($country !== null && plan_shop($country)) return SMARTSHIP_PLAN_RETRY_DAYS;
    $raw = setting('smartship.retry_days', '0,2,4');
    $parts = is_array($raw) ? $raw : preg_split('/[,\s]+/', (string)$raw, -1, PREG_SPLIT_NO_EMPTY);
    $days = [];
    foreach ((array)$parts as $part) {
        if (is_numeric($part)) $days[] = max(0, min(30, (int)$part));
    }
    $days = array_values(array_unique($days));
    sort($days, SORT_NUMERIC);
    return $days ?: [0, 2, 4];
}

function smartship_now_sql(?string $now = null): string
{
    $ts = $now ? strtotime($now) : time();
    return date('Y-m-d H:i:s', $ts ?: time());
}

function smartship_date_sql(?string $date = null): string
{
    $ts = $date ? strtotime($date) : time();
    return date('Y-m-d', $ts ?: time());
}

function smartship_clean_status(string $status): string
{
    $status = strtolower(trim($status));
    if ($status === 'canceled') $status = 'cancelled';
    return in_array($status, ['active', 'paused', 'cancelled'], true) ? $status : 'active';
}

function smartship_country_for(array $subscription): array
{
    $country = function_exists('country_get') ? country_get((string)($subscription['country_code'] ?? '')) : null;
    return $country ?: country_default();
}

/* The price channel of a renewal. A Brand Partner pays the member Smartship price only where the program runs in the
   Smartship's own country, the rule pricing_member_prices() applies at checkout; everywhere else a partner pays the
   customer Smartship price like any shopper (a US partner never renews at the member price). */
function smartship_channel_for(array $subscription): string
{
    $isPartner = (string)($subscription['owner_kind'] ?? '') === 'partner' || (string)($subscription['person_ref'] ?? '') !== '';
    $programRuns = function_exists('country_mlm') ? country_mlm((string)($subscription['country_code'] ?? '')) : true;
    return $isPartner && $programRuns ? 'member_smartship' : 'customer_smartship';
}

function smartship_subscription(mysqli $db, int $subscriptionId, bool $forUpdate = false): ?array
{
    $sql = 'SELECT * FROM m_subscriptions WHERE id=? LIMIT 1'.($forUpdate ? ' FOR UPDATE' : '');
    $stmt = $db->prepare($sql);
    if (!$stmt) return null;
    $stmt->bind_param('i', $subscriptionId);
    if (!$stmt->execute()) return null;
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) return null;
    $row['status'] = smartship_clean_status((string)$row['status']);
    return $row;
}

function smartship_items(mysqli $db, array $subscription): array
{
    $id = (int)$subscription['id'];
    $stmt = $db->prepare('SELECT product_id,qty FROM m_subscription_items WHERE subscription_id=? ORDER BY id');
    $rows = [];
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) $rows[] = $row;
        }
    }
    if (!$rows && (int)($subscription['product_id'] ?? 0) > 0) {
        $rows[] = ['product_id' => (int)$subscription['product_id'], 'qty' => max(1, (int)($subscription['qty'] ?? 1))];
    }
    return $rows;
}

function smartship_build_totals(mysqli $db, array $subscription): array
{
    $country = smartship_country_for($subscription);
    $channel = smartship_channel_for($subscription);
    $currency = strtoupper((string)$country['currency']);
    $countryCode = strtoupper((string)$country['country_code']);
    $salesRate = (float)$country['sales_rate'];
    $commissionRate = (float)$country['commission_rate'];
    $items = [];
    $subtotal = 0.0;
    $bv = 0.0;
    foreach (smartship_items($db, $subscription) as $line) {
        $product = product((int)$line['product_id']);
        $qty = max(1, min(20, (int)$line['qty']));
        if (!$product || $qty <= 0 || product_is_pack($product) || !smartship_eligible($product)) continue;   /* a pack is never Smartship, nor is a bottle whose label sets a short program */
        $unit = price_unit($product, $channel, $country);
        $lineLocal = pricing_round((float)$unit['local'] * $qty);
        $lineBv = round((float)$unit['bv'] * $qty, 4);
        $items[] = [
            'product_id' => (int)$product['product_id'],
            'name' => (string)$product['product_name'],
            'qty' => $qty,
            'price' => (float)$unit['local'],
            'sub' => 1,
            'line' => $lineLocal,
            'unit_bv' => (float)$unit['bv'],
            'line_bv' => $lineBv,
            'net_line_sales' => $lineLocal,
            'is_pack' => product_is_pack($product) ? 1 : 0,
            'unit_usd' => (float)$unit['usd'],
            'price_channel' => $channel,
            'currency' => $currency,
            'country_code' => $countryCode,
            'sales_rate' => $salesRate,
            'commission_rate' => $commissionRate,
        ];
        $subtotal += $lineLocal;
        $bv += $lineBv;
    }
    $subtotal = pricing_round($subtotal);
    if (!$items || $subtotal <= 0) throw new RuntimeException('smartship_items_missing');
    /* Delivery by zone where the country has zones, to the subscriber's saved address (else the country's standard price). */
    @include_once __DIR__.'/addresses.php';
    $saved = function_exists('address_default') ? (address_default((string)($subscription['user_id'] ?? ''), (string)($subscription['email'] ?? '')) ?: []) : [];
    $dest = ['state' => (string)($saved['state'] ?? ''), 'zip' => (string)($saved['zip'] ?? ''), 'city' => (string)($saved['city'] ?? '')];
    $units = 0; foreach ($items as $it) $units += (int)($it['qty'] ?? 1);
    $zoned = function_exists('shipping_for_destination') ? shipping_for_destination($country, $subtotal, max(1, $units), $dest) : null;
    if ($zoned !== null) $shipping = (float)$zoned['amount'];
    else {
        $shipping = pricing_shipping_for($country, $subtotal);
        if ($shipping === null) $shipping = pricing_country_uses_env_shipping($country) ? shipping_for_subtotal($subtotal) : 0.0;
    }
    /* The country's VAT, else (dollar orders only) the home-state sales tax, the same rule as cart_compute(). */
    $vatRate = pricing_vat_rate($country);
    $tax = 0.0; $taxState = ''; $taxLabel = 'Sales tax';
    if ($vatRate > 0) { $tax = round($subtotal * $vatRate / 100, 2); $taxState = 'VAT'; $taxLabel = 'VAT'; }
    elseif ($currency === 'USD' && function_exists('tax_rate_for')) {
        $rate = (float)tax_rate_for($dest['state']);
        if ($rate > 0) { $tax = round($subtotal * $rate / 100, 2); $taxState = strtoupper(trim($dest['state'])); }
    }
    return [
        'items' => $items,
        'subtotal' => $subtotal,
        'commissionable_subtotal' => $subtotal,
        'commissionable_bv' => round($bv, 4),
        'savings' => 0,
        'qty_savings' => 0,
        'discount' => 0,
        'shipping' => pricing_round((float)$shipping),
        'tax' => $tax,
        'tax_state' => $taxState,
        'tax_label' => $taxLabel,
        'vat_rate' => $vatRate,
        'total' => pricing_round($subtotal + (float)$shipping + $tax),
        'is_subscription' => 1,
        'code' => '',
        'currency' => $currency,
        'country_code' => $countryCode,
        'sales_rate' => $salesRate,
        'commission_rate' => $commissionRate,
        'price_channel' => $channel,
        /* marks the order as a renewal of this Smartship: it travels in the intent's cart snapshot to settlement, where
           the order is written with source 'smartship' and so never starts a second Smartship (smartship_start_from_order) */
        'smartship_renewal_of' => (int)($subscription['id'] ?? 0),
    ];
}

/* Store what one delivery costs on the Smartship (m_subscriptions.price): delivery and tax included, from
   smartship_build_totals() unless the caller already has the total. The reminder compares it with the next delivery's
   total and says when the price changes; Admin > Finance adds it up. Never throws. */
function smartship_store_price(mysqli $db, int $subscriptionId, ?float $total = null): void
{
    try {
        if ($total === null) {
            $subscription = smartship_subscription($db, $subscriptionId);
            if (!$subscription) return;
            $total = (float)smartship_build_totals($db, $subscription)['total'];
        }
        $stmt = $db->prepare('UPDATE m_subscriptions SET price=? WHERE id=?');
        if (!$stmt) return;
        $stmt->bind_param('di', $total, $subscriptionId);
        @$stmt->execute();
    } catch (Throwable $error) {
        /* a Smartship with no bottle that can renew keeps its last price */
    }
}

function smartship_customer_from_subscription(array $subscription): array
{
    @include_once __DIR__.'/addresses.php';
    $saved = function_exists('address_default') ? (address_default((string)($subscription['user_id'] ?? ''), (string)($subscription['email'] ?? '')) ?: []) : [];
    return [
        'email' => strtolower((string)$subscription['email']),
        'name' => (string)($subscription['name'] ?? ''),
        'phone' => (string)($subscription['phone'] ?? ''),
        'address' => (string)($subscription['address'] ?? ''),
        'country' => (string)($subscription['country_code'] ?? ''),
        'state' => (string)($saved['state'] ?? ''),
        'fulfillment' => '',
        'user_id' => (string)($subscription['user_id'] ?? ''),
        'purchaser_person_ref' => (string)($subscription['person_ref'] ?? ''),
        'ambassador_ref' => (string)($subscription['member_id'] ?? ''),
    ];
}

function smartship_due(mysqli $db, ?string $now = null, int $limit = 100): array
{
    $limit = max(1, min(500, $limit));
    $nowSql = smartship_now_sql($now);
    $stmt = $db->prepare("SELECT * FROM m_subscriptions WHERE status='active' AND COALESCE(next_run_at, CONCAT(next_ship,' 00:00:00'))<=? ORDER BY COALESCE(next_run_at, CONCAT(next_ship,' 00:00:00')),id LIMIT {$limit}");
    if (!$stmt) return [];
    $stmt->bind_param('s', $nowSql);
    if (!$stmt->execute()) return [];
    $rows = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $row['status'] = smartship_clean_status((string)$row['status']);
        $rows[] = $row;
    }
    return $rows;
}

/* 'paid' when this Smartship was charged on $date, 'busy' when a try that day is still running or waiting for its
   payment's result, '' when the day is free (no try, or only tries that ended without a charge). */
function smartship_day_taken(mysqli $db, int $subscriptionId, string $date): string
{
    $stmt = $db->prepare("SELECT MAX(outcome='success'),MAX(outcome IN ('started','pending','waiting','manual_review')) FROM m_smartship_runs WHERE subscription_id=? AND run_date=?");
    if (!$stmt) return '';
    $stmt->bind_param('is', $subscriptionId, $date);
    if (!$stmt->execute()) return '';
    [$paid, $busy] = $stmt->get_result()->fetch_row() ?: [0, 0];
    return (int)$paid ? 'paid' : ((int)$busy ? 'busy' : '');
}

/* The key for another try on a day that already had one ('<id>:<date>:<n>'), or '' when that day must not be tried again:
   a try on it is still running or waiting for its payment's result, or one was paid. */
function smartship_retry_run_key(mysqli $db, int $subscriptionId, string $runDate): string
{
    $stmt = $db->prepare('SELECT outcome FROM m_smartship_runs WHERE subscription_id=? AND run_date=?');
    if (!$stmt) return '';
    $stmt->bind_param('is', $subscriptionId, $runDate);
    if (!$stmt->execute()) return '';
    $outcomes = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'outcome');
    if (!$outcomes) return '';
    foreach ($outcomes as $outcome) if (!in_array((string)$outcome, ['failed', 'held', 'paused', 'duplicate'], true)) return '';
    return $subscriptionId.':'.$runDate.':'.(count($outcomes) + 1);
}

function smartship_run_mark(mysqli $db, int $runId, string $outcome, string $orderRef = '', string $error = ''): void
{
    $outcome = substr($outcome, 0, 32);
    $orderRef = substr($orderRef, 0, 24);
    $error = substr($error, 0, 500);
    $stmt = $db->prepare('UPDATE m_smartship_runs SET outcome=?,order_ref=?,error=? WHERE id=?');
    if (!$stmt) throw new RuntimeException('smartship_run_mark_prepare');
    $stmt->bind_param('sssi', $outcome, $orderRef, $error, $runId);
    if (!$stmt->execute()) throw new RuntimeException('smartship_run_mark_failed');
}

function smartship_audit(mysqli $db, int $subscriptionId, string $action, string $actorType, string $actorId, string $reason = '', ?array $before = null, ?array $after = null): void
{
    $beforeJson = $before === null ? null : json_encode($before, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $afterJson = $after === null ? null : json_encode($after, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $action = substr($action, 0, 40);
    $actorType = substr($actorType, 0, 24);
    $actorId = substr($actorId, 0, 110);
    $reason = substr(trim($reason), 0, 500);
    $stmt = $db->prepare('INSERT INTO m_smartship_audit (subscription_id,action,actor_type,actor_id,reason,before_json,after_json) VALUES (?,?,?,?,?,?,?)');
    if (!$stmt) return;
    $stmt->bind_param('issssss', $subscriptionId, $action, $actorType, $actorId, $reason, $beforeJson, $afterJson);
    @$stmt->execute();
}

/* The Smartship paused after its last renewal attempt failed (copy: docs/email-after-merge.md, section B, Paused). The
   reason sentence says what happened, in plain words: a bottle out of stock or a Smartship not paid by a saved card was
   never charged, and a card or PayPal payment that did not go through charged nothing. */
function smartship_paused_message(array $subscription, string $reason): array
{
    $byPaypal = (string)($subscription['payment_method'] ?? '') === 'paypal';
    if (!smartship_pays_by_card($subscription)) {
        $why = 'We could not set up your next Smartship order, so your Smartship is paused. Nothing was charged';
        $help = 'You can order any bottle one-time from the shop, or cancel the Smartship from your Smartship page.';
    } elseif (smartship_failure_is_stock($reason)) {
        $why = 'Your next Smartship delivery was held because a bottle is out of stock, so your Smartship is paused. Nothing was charged';
        $help = 'You can swap the bottle, change the date or cancel from your Smartship page.';
    } else {
        $why = ($byPaypal ? 'Your PayPal payment' : 'Your card payment').' did not go through after the scheduled retry attempts, so your Smartship is paused. Nothing was charged';
        $help = $byPaypal ? 'Check the payment method in your PayPal account, then resume.' : 'To use a different card, pay for any order with it while signed in, and Smartship uses that card next time.';
    }
    return [
        'subject' => 'Your Smartship is paused',
        'heading' => 'Your Smartship is paused',
        'preheader' => 'Nothing is charged until you resume it.',
        'blocks' => [eui_p(esc($why).', and nothing will be until you resume it.'), eui_p(esc($help)), eui_p('You can resume it any time from your account.')],
        'cta' => ['label' => 'Resume Smartship', 'url' => app_url().'/m/subscription.php'],
    ];
}

function smartship_queue_paused_email(array $subscription, string $reason): bool
{
    if (!function_exists('notify_send')) return false;
    $email = strtolower((string)$subscription['email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $m = smartship_paused_message($subscription, $reason);
    return notify_send($email, (string)($subscription['name'] ?? ''), 'account_smartship_paused', $m['subject'], $m['heading'], [], $m['cta'],
        'smartship-paused:'.(int)$subscription['id'].':'.date('YmdHis'), ['preheader' => $m['preheader'], 'blocks' => $m['blocks']]);
}

/* Is this Smartship renewed by charging a saved payment method (a Paystack card or a saved PayPal)? Anything else (bank
   transfer) is an order the customer pays themselves, so no email about it may say a charge was tried. */
function smartship_pays_by_card(array $subscription): bool
{
    return in_array((string)($subscription['payment_method'] ?? 'paystack'), ['paystack', 'paypal'], true);
}

/* The Smartship charge failed and will be tried again: tell the customer before it pauses (copy:
   docs/email-after-merge.md, section B, Retry). A Smartship that is not paid by a saved card (one started in a country
   with no card renewal, such as the United States before go-live audit 2026-11-12 #87) was never charged, nor was one
   held for a bottle out of stock, and their emails say so. $amount is what the renewal tried to charge and $triedOn the
   day it tried, when known. */
function smartship_retry_message(array $subscription, string $nextRetry, string $reason = '', ?float $amount = null, string $triedOn = ''): array
{
    $base = function_exists('app_url') ? app_url() : '';
    $manage = ['label' => 'Manage my Smartship', 'url' => $base.'/m/subscription.php'];
    $again = notify_fill('We will try again on {date}.', ['date' => email_date(substr($nextRetry, 0, 10))]);
    /* a bottle out of stock: nothing was tried on the card */
    if (smartship_failure_is_stock($reason)) {
        return ['subject' => 'Your next Smartship delivery is on hold', 'heading' => 'Your next delivery is on hold', 'preheader' => 'A bottle is out of stock. Nothing was charged.',
            'blocks' => [eui_p('This delivery was held because a bottle is out of stock. Nothing was charged. '.$again),
                eui_p('If it still cannot ship, your Smartship pauses. You can swap the bottle, skip, or cancel from your Smartship page.')], 'cta' => $manage];
    }
    if (!smartship_pays_by_card($subscription)) {
        return ['subject' => 'Your next Smartship order is not set up yet', 'heading' => 'Your next order is not set up yet', 'preheader' => 'Nothing was charged.',
            'blocks' => [eui_p('We could not set up your next Smartship order for payment. Nothing was charged. '.$again),
                eui_p('If it still cannot be set up, your Smartship pauses. You can order any bottle one-time from the shop at any time.')], 'cta' => $manage];
    }
    $currency = (string)($subscription['currency'] ?? '') ?: (string)(smartship_country_for($subscription)['currency'] ?? 'USD');
    $byPaypal = (string)($subscription['payment_method'] ?? '') === 'paypal';
    $what = ($amount !== null && $amount > 0 ? esc(money_in($amount, $currency)).' ' : '').($byPaypal ? 'to your PayPal account' : 'to your card');
    $when = $triedOn !== '' ? ' on '.esc(email_date($triedOn)) : '';
    return ['subject' => 'We could not charge your Smartship', 'heading' => 'Please check your payment', 'preheader' => 'We will try again on '.email_date(substr($nextRetry, 0, 10)).'.',
        'blocks' => [
            eui_p('We tried to charge '.$what.' for your Smartship'.$when.' and the payment did not go through. Nothing was charged. '.$again),
            eui_p('To keep your delivery on time, update your payment method. '.($byPaypal ? 'Check the payment method in your PayPal account.' : 'To use a different card, pay for any order with it while signed in, and Smartship uses that card next time.')),
            eui_p('If it keeps failing, your Smartship pauses. Nothing is lost and you can restart it any time.'),
        ], 'cta' => $manage];
}

function smartship_queue_retry_email(array $subscription, string $nextRetry, string $reason = '', ?float $amount = null, string $triedOn = ''): bool
{
    $m = smartship_retry_message($subscription, $nextRetry, $reason, $amount, $triedOn);
    return notify_send(strtolower((string)$subscription['email']), (string)($subscription['name'] ?? ''), 'account_smartship_retry', $m['subject'], $m['heading'], [], $m['cta'],
        'smartship-retry:'.(int)$subscription['id'].':'.substr($nextRetry, 0, 10), ['preheader' => $m['preheader'], 'blocks' => $m['blocks']]);
}

/* Did the renewal fail because a bottle was out of stock (no charge was tried)? */
function smartship_failure_is_stock(string $reason): bool
{
    return in_array($reason, ['inventory_unavailable', 'hold_quantity_limit'], true);
}

/* The facts every Smartship email repeats, as trusted HTML paragraphs: the bottles, what one delivery costs, how often,
   the date and how it is paid. $total overrides the amount (the reminder's next total). */
function smartship_email_facts(mysqli $db, array $subscription, ?float $total = null, string $dateLabel = 'Next renewal'): array
{
    $paragraphs = [];
    $lines = smartship_lines_text($db, $subscription);
    if ($lines) $paragraphs[] = 'Bottles: '.esc(implode(', ', $lines)).'.';
    if ($total === null) {
        try { $total = (float)smartship_build_totals($db, $subscription)['total']; } catch (Throwable $error) { $total = null; }
    }
    $currency = (string)($subscription['currency'] ?? '') ?: (string)(smartship_country_for($subscription)['currency'] ?? 'USD');
    $days = smartship_interval_of($subscription);
    if ($total !== null && $total > 0) $paragraphs[] = notify_fill('Each delivery: {amount}, delivery and tax included, every {days} days.', ['amount' => money_in($total, $currency), 'days' => $days]);
    else $paragraphs[] = notify_fill('A delivery every {days} days.', ['days' => $days]);
    $next = (string)(($subscription['next_run_at'] ?? '') ?: ($subscription['next_ship'] ?? ''));
    if ($next !== '') $paragraphs[] = notify_fill($dateLabel.': {date}.', ['date' => date('F j, Y', strtotime($next))]);
    $paragraphs[] = notify_fill('Payment: {payment}.', ['payment' => smartship_payment_text($db, $subscription)]);
    return $paragraphs;
}

/* The renewal sentence for an existing Smartship (the consent text when the buyer agreed to it at checkout). */
function smartship_subscription_terms(mysqli $db, array $subscription): string
{
    $ref = (string)($subscription['source_order_ref'] ?? '');
    if ($ref !== '' && ($consent = smartship_order_consent($db, $ref))) return (string)$consent['text'];
    $subtotal = 0.0;
    try { $subtotal = (float)smartship_build_totals($db, $subscription)['subtotal']; } catch (Throwable $error) { $subtotal = 0.0; }
    $currency = (string)($subscription['currency'] ?? '') ?: (string)(smartship_country_for($subscription)['currency'] ?? 'USD');
    $days = smartship_interval_of($subscription);
    $next = (string)(($subscription['next_run_at'] ?? '') ?: ($subscription['next_ship'] ?? '') ?: date('Y-m-d', strtotime('today +'.$days.' days')));
    return smartship_terms_text($subtotal, $currency, $days, (string)($subscription['payment_method'] ?? 'paystack'), $next, plan_smartship_day_text(smartship_country_for($subscription)));
}

/* One Smartship delivery as its emails show it: the bottles with their amounts, delivery, tax and the total, in the
   Smartship's currency (smartship_build_totals() unless the caller has the totals). null when it cannot be priced. */
function smartship_email_order(mysqli $db, array $subscription, ?array $totals = null): ?array
{
    if ($totals === null) {
        try { $totals = smartship_build_totals($db, $subscription); } catch (Throwable $error) { return null; }
    }
    $lines = [];
    foreach ((array)($totals['items'] ?? []) as $item) $lines[] = ['name' => (string)$item['name'], 'qty' => (int)$item['qty'], 'amount' => (float)$item['line']];
    if (!$lines) return null;
    return ['lines' => $lines, 'shipping' => (float)($totals['shipping'] ?? 0), 'tax' => (float)($totals['tax'] ?? 0), 'tax_label' => (string)($totals['tax_label'] ?? 'Tax'),
        'total' => (float)($totals['total'] ?? 0), 'currency' => strtoupper((string)($totals['currency'] ?? 'USD'))];
}

/* The bottles and the total of one delivery as email blocks. */
function smartship_email_order_blocks(array $order): array
{
    $currency = (string)$order['currency'];
    $rows = [];
    $rows[] = ['label' => 'Delivery', 'value' => (float)$order['shipping'] > 0 ? money_in((float)$order['shipping'], $currency) : 'Free'];
    if ((float)$order['tax'] > 0) $rows[] = ['label' => (string)$order['tax_label'], 'value' => money_in((float)$order['tax'], $currency)];
    $rows[] = ['label' => 'Total', 'value' => money_in((float)$order['total'], $currency), 'total' => true];
    return [eui_lines((array)$order['lines'], $currency), eui_rows($rows)];
}

/* "GlucoseMax (2 bottles) and CardioFlow (1 bottle)" */
function smartship_email_items_phrase(array $lines): string
{
    $parts = [];
    foreach ($lines as $line) $parts[] = (string)$line['name'].' ('.(int)$line['qty'].' bottle'.((int)$line['qty'] === 1 ? '' : 's').')';
    if (count($parts) < 2) return (string)($parts[0] ?? 'your bottles');
    return implode(', ', array_slice($parts, 0, -1)).' and '.end($parts);
}

/* The Smartship-is-set-up email (copy: docs/email-after-merge.md, section B, Started), plus what the auto-renewal rules
   ask the confirmation to repeat: what one delivery costs, the first date, how it is paid, the terms agreed to and how
   to cancel. The interval, the saving and the notice days come from the Smartship and Pricing settings. */
function smartship_started_message(array $subscription, ?array $order, string $terms, string $payment): array
{
    $manage = (function_exists('app_url') ? app_url() : '').'/m/subscription.php';
    $days = smartship_interval_of($subscription);
    /* the saving in the Smartship's own country (none outside the countries where the customer saving applies) */
    $pct = smartship_channel_for($subscription) === 'customer_smartship' && function_exists('smartship_display_percent') ? (float)(smartship_display_percent(smartship_country_for($subscription)) ?? 0) : 0.0;
    $items = $order ? smartship_email_items_phrase((array)$order['lines']) : 'your bottles';
    $blocks = [eui_p(esc('Your Smartship is set up. Every '.$days.' days we send '.$items.($pct > 0 ? ' at '.rtrim(rtrim(number_format($pct, 1), '0'), '.').'% off' : '')
        .', and we email you '.smartship_notice_days().' days before each one.'))];
    $rows = [];
    if ($order && (float)$order['total'] > 0) $rows[] = ['label' => 'Each delivery, with delivery and tax', 'value' => money_in((float)$order['total'], (string)$order['currency'])];
    $next = (string)(($subscription['next_run_at'] ?? '') ?: ($subscription['next_ship'] ?? ''));
    if ($next !== '') $rows[] = ['label' => 'First Smartship order', 'value' => email_date($next)];
    if ($payment !== '') $rows[] = ['label' => 'Payment', 'value' => $payment];
    if ($rows) $blocks[] = eui_rows($rows);
    if ($terms !== '') $blocks[] = eui_note(esc($terms));
    $blocks[] = eui_p('Pause, skip or cancel online any time from your '.eui_link('Smartship page', $manage).'.');
    return ['subject' => 'Your Smartship is set up', 'heading' => 'Smartship is on', 'preheader' => 'Every '.$days.' days, with an email before each one.',
        'blocks' => $blocks, 'cta' => ['label' => 'Manage my Smartship', 'url' => $manage]];
}

/* A Smartship has just been set up: what it sends, what it costs, when, how it is paid, the terms, and how to cancel. */
function smartship_queue_started_email(mysqli $db, int $subscriptionId): bool
{
    $subscription = smartship_subscription($db, $subscriptionId);
    if (!$subscription) return false;
    $m = smartship_started_message($subscription, smartship_email_order($db, $subscription), smartship_subscription_terms($db, $subscription), smartship_payment_text($db, $subscription));
    return notify_send(strtolower((string)$subscription['email']), (string)($subscription['name'] ?? ''), 'account_smartship_started',
        $m['subject'], $m['heading'], [], $m['cta'], 'smartship-started:'.$subscriptionId, ['preheader' => $m['preheader'], 'blocks' => $m['blocks']]);
}

/* The Smartship was canceled (by its owner or by staff): say so, once a day at most. */
function smartship_queue_cancelled_email(array $subscription): bool
{
    $base = function_exists('app_url') ? app_url() : '';
    return notify_send(strtolower((string)($subscription['email'] ?? '')), (string)($subscription['name'] ?? ''), 'account_smartship_cancelled',
        'Your Upward Smartship is canceled', 'Your Smartship is canceled',
        ['Your Smartship is canceled. No more deliveries or charges.', 'You can restart it any time from your account.'],
        ['label' => 'Go to my account', 'url' => $base.'/m/account.php'], 'smartship-cancelled:'.(int)($subscription['id'] ?? 0).':'.date('Y-m-d'));
}

/* The yearly reminder's words: what the Smartship sends, what it costs, when and how it is paid, the terms and how to
   cancel. */
function smartship_annual_paragraphs(mysqli $db, array $subscription): array
{
    $manage = (function_exists('app_url') ? app_url() : '').'/m/subscription.php';
    return array_merge(['A yearly note about your Smartship, which is still active.'], smartship_email_facts($db, $subscription), [
        esc(smartship_subscription_terms($db, $subscription)),
        'Cancel any time from your <a href="'.esc($manage).'">Smartship page</a>.',
    ]);
}

/* Once a year, on the day it started, every active Smartship gets a reminder of what it is and how to cancel it.
   Anniversaries of the last 7 days are matched, so a day the job did not run is caught up; one started on 29 February has
   its anniversary on 28 February in other years. One reminder per anniversary (the dedupe key names its date). */
function smartship_send_annual_reminders(mysqli $db, ?string $now = null): int
{
    $today = smartship_date_sql($now);
    $anniversaries = [];   /* the month-day a Smartship started => the date of its anniversary in the last 7 days */
    for ($back = 6; $back >= 0; $back--) {
        $day = date('Y-m-d', strtotime($today.' -'.$back.' days'));
        $anniversaries[substr($day, 5, 5)] = $day;
        if (substr($day, 5, 5) === '02-28' && !checkdate(2, 29, (int)substr($day, 0, 4))) $anniversaries['02-29'] = $day;
    }
    $cutoff = date('Y-m-d H:i:s', strtotime($today.' -300 days'));
    $monthDays = array_map('strval', array_keys($anniversaries));
    $marks = implode(',', array_fill(0, count($monthDays), '?'));
    $stmt = $db->prepare("SELECT * FROM m_subscriptions WHERE status='active' AND DATE_FORMAT(created_at,'%m-%d') IN ({$marks}) AND created_at<? ORDER BY id LIMIT 2000");
    if (!$stmt) return 0;
    $params = array_merge($monthDays, [$cutoff]);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    if (!$stmt->execute()) return 0;
    $base = function_exists('app_url') ? app_url() : '';
    $manage = $base.'/m/subscription.php';
    $sent = 0;
    $result = $stmt->get_result();
    while ($subscription = $result->fetch_assoc()) {
        $anniversary = (string)($anniversaries[substr((string)$subscription['created_at'], 5, 5)] ?? '');
        if ($anniversary === '') continue;
        $id = (int)$subscription['id'];
        /* a reminder sent before this rule was keyed by the year of the day it went, which is the anniversary's year */
        if (function_exists('mail_dedupe_exists') && mail_dedupe_exists('smartship-annual:'.$id.':'.substr($anniversary, 0, 4))) continue;
        if (notify_send(strtolower((string)$subscription['email']), (string)($subscription['name'] ?? ''), 'account_smartship_annual',
            'Your Upward Smartship: a yearly reminder', 'Your Smartship, one year on', smartship_annual_paragraphs($db, $subscription),
            ['label' => 'Manage Smartship', 'url' => $manage], 'smartship-annual:'.$id.':'.$anniversary)) $sent++;
    }
    return $sent;
}

/* A Smartship order was paid but no payment method could be saved for its renewals: the order was one-time. */
function smartship_queue_not_started_email(string $email, string $name, string $provider, string $orderRef): bool
{
    $base = function_exists('app_url') ? rtrim((string)app_url(), '/') : '';
    return notify_send($email, $name, 'account_smartship_not_started', 'Your Upward order is one-time', 'Smartship was not set up',
        [($provider === 'paypal' ? 'We could not save your PayPal for Smartship' : 'We could not save your payment method for Smartship').', so this order was one-time. You can start Smartship again from your account.'],
        ['label' => 'Go to my account', 'url' => $base.'/m/account.php'], 'smartship-not-started:'.$orderRef);
}

/* When the next try of a failed renewal runs (null: no try left, it pauses). Where the program runs ($now given), never
   before the day after the try that just failed: after the job was down, each try still leaves a day to fix the card,
   and its email names a day still ahead. */
function smartship_failure_next_date(string $scheduled, int $failureCount, ?array $country = null, ?string $now = null): ?string
{
    $retries = smartship_retry_days($country);
    if ($failureCount >= count($retries)) return null;
    $previousOffset = $retries[$failureCount - 1] ?? 0;
    $nextOffset = $retries[$failureCount];
    $delta = max(0, $nextOffset - $previousOffset);
    $next = date('Y-m-d H:i:s', strtotime(smartship_date_sql($scheduled).' +'.$delta.' days'));
    if ($now !== null && plan_shop($country)) $next = max($next, date('Y-m-d', strtotime(smartship_date_sql($now).' +1 day')).' 00:00:00');
    return $next;
}

/* The Smartship consent the buyer gave at checkout for this order (['at','text','sha256','ip_hash']), read from the
   newest payment intent's customer snapshot; null when there is none. */
function smartship_order_consent(mysqli $db, string $orderRef): ?array
{
    /* newest first: a reserved order later paid with "Pay now" has a second payment whose snapshot was rebuilt from the
       order, so the consent may sit on the first one */
    $stmt = $db->prepare('SELECT customer_snapshot FROM m_payment_intents WHERE order_ref=? ORDER BY id DESC LIMIT 10');
    if (!$stmt) return null;
    $stmt->bind_param('s', $orderRef);
    if (!$stmt->execute()) return null;
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $customer = json_decode((string)$row['customer_snapshot'], true);
        $consent = is_array($customer) ? ($customer['smartship_consent'] ?? null) : null;
        if (is_array($consent) && !empty($consent['sha256'])) return $consent;
    }
    return null;
}

/*
 * Start a Smartship from a paid order that had Smartship lines (checkout "Subscribe & Save").
 * Runs at the paid moment for every payment route; once per order (unique source_order_ref).
 * A saved card or saved PayPal is used only when it belongs to the buyer's signed-in account;
 * otherwise the renewals are paid by bank transfer where the country takes it, and nothing
 * starts where it does not. Returns the new subscription id, or null.
 */
function smartship_start_from_order(mysqli $db, string $orderRef): ?int
{
    if (!function_exists('subscriptions_enabled') || !subscriptions_enabled()) return null;
    $stmt = $db->prepare("SELECT id,ref,email,name,phone,address,user_id,purchaser_person_ref,country_code,currency,payment_provider,payment_status,source FROM m_orders WHERE ref=? LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('s', $orderRef);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    if (!$order || !in_array((string)$order['payment_status'], ['captured', 'partially_refunded'], true)) return null;
    /* A renewal order is a delivery of a Smartship that already exists: it never starts another one, or deliveries and
       charges would double every cycle. */
    if ((string)($order['source'] ?? '') === 'smartship') return null;
    /* No Smartship starts in a country where a renewal cannot be charged, whatever the order's lines say. */
    $orderCountry = function_exists('country_get') ? country_get((string)$order['country_code']) : null;
    if (!$orderCountry || !smartship_offered($orderCountry)) return null;
    $orderId = (int)$order['id'];
    $items = $db->prepare('SELECT product_id,SUM(qty) qty FROM m_order_items WHERE order_id=? AND is_sub=1 AND COALESCE(is_pack,0)=0 GROUP BY product_id ORDER BY product_id');
    if (!$items) return null;
    $items->bind_param('i', $orderId);
    $items->execute();
    $lines = [];
    $res = $items->get_result();
    while ($row = $res->fetch_assoc()) {
        $lineProduct = product((int)$row['product_id']);
        if ($lineProduct && !smartship_eligible($lineProduct)) continue;   /* a short-program bottle never starts a Smartship, whatever the order line says */
        $lines[(int)$row['product_id']] = max(1, min(20, (int)$row['qty']));
    }
    if (!$lines) return null;
    $userId = (string)$order['user_id'];
    $personRef = (string)$order['purchaser_person_ref'];
    $owner = $personRef !== '' ? 'partner' : 'customer';
    $memberId = $owner === 'partner' ? $userId : '';
    /* Renewals use what this order saved for the buyer's own account: the Paystack card, or the PayPal account PayPal
       saved (paypal_store_vault, just before this runs). Otherwise bank transfer, only where the country takes it. Where
       it does not (the United States), nothing starts and the buyer is told the order was one-time. */
    $provider = (string)$order['payment_provider'];
    if ($provider === 'paystack' && $userId !== '' && paystack_authorization_for($db, '', $userId)) $method = 'paystack';
    elseif ($provider === 'paypal' && $userId !== '' && paypal_vault_for($db, $userId)) $method = 'paypal';
    elseif (payment_method_allowed_in('bank_transfer', (string)$order['country_code'])) $method = 'bank_transfer';
    else {
        error_log('smartship_not_started_no_saved_payment order='.$orderRef.' provider='.$provider);
        smartship_queue_not_started_email(strtolower((string)$order['email']), (string)$order['name'], $provider, $orderRef);
        return null;
    }
    $interval = smartship_interval_days($orderCountry);
    $nextRun = smartship_first_renewal($orderCountry).' 00:00:00';
    $nextShip = substr($nextRun, 0, 10);
    $firstProduct = (int)array_key_first($lines);
    $firstQty = (int)$lines[$firstProduct];
    $email = strtolower((string)$order['email']);
    $name = (string)$order['name']; $phone = (string)$order['phone']; $address = (string)$order['address'];
    $countryCode = (string)$order['country_code']; $currency = (string)$order['currency'];
    if (!$db->begin_transaction()) return null;
    try {
        $ins = $db->prepare("INSERT IGNORE INTO m_subscriptions (user_id,email,product_id,qty,interval_days,price,status,next_ship,provider,owner_kind,member_id,person_ref,name,phone,address,country_code,currency,payment_method,next_run_at,created_by,source_order_ref,updated_at)
            VALUES (?,?,?,?,?,0,'active',?,'smartship',?,?,?,?,?,?,?,?,?,?,'checkout',?,NOW())");
        if (!$ins) throw new RuntimeException('smartship_start_prepare');
        $ins->bind_param('ssiiisssssssssss'.'s', $userId, $email, $firstProduct, $firstQty, $interval, $nextShip, $owner, $memberId, $personRef, $name, $phone, $address, $countryCode, $currency, $method, $nextRun, $orderRef);
        if (!$ins->execute()) throw new RuntimeException('smartship_start_failed');
        if ($ins->affected_rows !== 1) { $db->commit(); return null; }   /* already started from this order */
        $subscriptionId = (int)$db->insert_id;
        foreach ($lines as $productId => $qty) {
            $item = $db->prepare('INSERT INTO m_subscription_items (subscription_id,product_id,qty) VALUES (?,?,?)');
            $item->bind_param('iii', $subscriptionId, $productId, $qty);
            if (!$item->execute()) throw new RuntimeException('smartship_start_item_failed');
        }
        /* The kept consent record: the terms the buyer agreed to at checkout (text, its hash, when, a hash of the
           address), from the customer snapshot of the payment that paid this order. */
        $created = ['lines' => $lines, 'payment_method' => $method];
        $consent = smartship_order_consent($db, $orderRef);
        if ($consent) $created['smartship_consent'] = $consent;
        smartship_audit($db, $subscriptionId, 'created', 'system', 'checkout', 'Started from paid order '.$orderRef, null, $created);
        if (!$db->commit()) throw new RuntimeException('smartship_start_commit');
        smartship_store_price($db, $subscriptionId);
        smartship_queue_started_email($db, $subscriptionId);
        return $subscriptionId;
    } catch (Throwable $error) {
        @$db->rollback();
        throw $error;
    }
}

/* The outcome of an earlier renewal whose payment result was not known at the time, for every provider: 'paid' once the
   order is captured (the Paystack webhook, or PayPal's capture webhook, which finds a timed-out PayPal renewal by its
   custom_id: paypal_vault_claim_capture), 'failed' once the intent failed or a person closed it in Payments to review,
   else 'pending' (still waiting, or parked for a person, so it is never charged again).
   A PayPal renewal that expired is not a failure: payment_release_expired_intents() fails it after 12 hours without
   asking PayPal, and a renewal whose create call got no answer may have been charged. Nor is a Paystack renewal that
   release job failed while Paystack still said it was in progress, or could not be reached (intent_expired_unconfirmed).
   Either stays 'pending' and waits for a person (smartship_pending_flag_review() puts it in Payments to review; Admin >
   Smartship flags it); a late capture or charge.success lands in manual review. */
function smartship_pending_outcome(mysqli $db, string $orderRef): string
{
    if ($orderRef === '') return 'failed';
    $st = $db->prepare('SELECT payment_status FROM m_orders WHERE ref=? LIMIT 1');
    $st->bind_param('s', $orderRef); $st->execute();
    $order = $st->get_result()->fetch_assoc();
    if ($order && in_array((string)$order['payment_status'], ['captured', 'partially_refunded'], true)) return 'paid';
    $st = $db->prepare('SELECT status,provider,failure_code FROM m_payment_intents WHERE order_ref=? LIMIT 1');
    $st->bind_param('s', $orderRef); $st->execute();
    $intent = $st->get_result()->fetch_assoc();
    if (!$intent) return 'failed';
    if (smartship_intent_unanswered($intent)) return 'pending';
    if (in_array((string)$intent['status'], ['failed', 'review_closed'], true)) return 'failed';
    return 'pending';
}

/* A renewal payment that expired with no answer from the provider: a PayPal one (status failed, failure_code
   intent_expired, failed without asking PayPal) or a Paystack one Paystack never called unpaid (failure_code
   intent_expired_unconfirmed). It may have been charged, so only a person may settle it. */
function smartship_intent_unanswered(array $intent): bool
{
    if ((string)($intent['status'] ?? '') !== 'failed') return false;
    $provider = (string)($intent['provider'] ?? ''); $code = (string)($intent['failure_code'] ?? '');
    return ($provider === 'paypal' && $code === 'intent_expired') || ($provider === 'paystack' && $code === 'intent_expired_unconfirmed');
}
/* The same test in SQL, for the intent table alias $alias (chosen by the code, never input). */
function smartship_intent_unanswered_sql(string $alias): string
{
    return "({$alias}.status='failed' AND (({$alias}.provider='paypal' AND {$alias}.failure_code='intent_expired') OR ({$alias}.provider='paystack' AND {$alias}.failure_code='intent_expired_unconfirmed')))";
}

/* An earlier renewal waiting on a payment only a person can settle: a renewal that expired unanswered is moved to
   manual review (failure_code renewal_result_unknown), so it is listed in Admin > Payments to review, where finance checks
   the provider and closes it; closing it lets the next run charge again. True when the renewal's payment is waiting for a
   person there (manual_review), for whatever reason it was parked. */
function smartship_pending_flag_review(mysqli $db, string $orderRef): bool
{
    if ($orderRef === '') return false;
    $flag = $db->prepare("UPDATE m_payment_intents flag_i SET flag_i.status='manual_review',flag_i.failure_code='renewal_result_unknown'
        WHERE flag_i.order_ref=? AND ".smartship_intent_unanswered_sql('flag_i'));
    if ($flag) { $flag->bind_param('s', $orderRef); @$flag->execute(); }
    $st = $db->prepare("SELECT 1 FROM m_payment_intents WHERE order_ref=? AND status='manual_review' LIMIT 1");
    if (!$st) return false;
    $st->bind_param('s', $orderRef);
    if (!$st->execute()) return false;
    return (bool)$st->get_result()->fetch_row();
}

/* SQL for "this Smartship has a renewal waiting for a person": an earlier renewal still pending whose payment is in manual
   review, or a renewal that expired unanswered and has not been moved there yet. $subscriptionIdColumn is a column
   name chosen by the code, never input. */
function smartship_needs_review_sql(string $subscriptionIdColumn): string
{
    return "EXISTS (SELECT 1 FROM m_smartship_runs review_r JOIN m_payment_intents review_i ON review_i.order_ref=review_r.order_ref
        WHERE review_r.subscription_id={$subscriptionIdColumn} AND review_r.outcome='pending' AND review_r.order_ref<>''
          AND (review_i.status='manual_review' OR ".smartship_intent_unanswered_sql('review_i')."))";
}

/* The order ref of this Smartship's renewal that waits for a person, or ''. */
function smartship_needs_review_ref(mysqli $db, int $subscriptionId): string
{
    $st = $db->prepare("SELECT review_r.order_ref FROM m_smartship_runs review_r JOIN m_payment_intents review_i ON review_i.order_ref=review_r.order_ref
        WHERE review_r.subscription_id=? AND review_r.outcome='pending' AND review_r.order_ref<>''
          AND (review_i.status='manual_review' OR ".smartship_intent_unanswered_sql('review_i').")
        ORDER BY review_r.id DESC LIMIT 1");
    if (!$st) return '';
    $st->bind_param('i', $subscriptionId);
    if (!$st->execute()) return '';
    return (string)(($st->get_result()->fetch_row() ?: [''])[0] ?? '');
}

/* The scheduled date a renewal belongs to, before any retry moved it (no drift after a retry). Where the program runs, a
   retry reads the day its first try was set for, so the answer does not depend on the retry days in force now (the program
   switch sets them) nor on how late the try ran (the job was down, or the renewal waited for a payment's result). That
   first try is always this renewal's: failure_count is above 0 only after a failed try, and every move by the customer, an
   admin or a price hold, and every paid renewal, sets it back to 0, so the next try is a first try again. Where the program
   does not run, dates are worked out exactly as before the plan (back from the retry day by the retry days), except a retry
   that sits exactly where the program's own retry days put it: the program was switched off between two tries. */
function smartship_scheduled_base(array $subscription, string $nowSql, ?mysqli $db = null): string
{
    $at = smartship_date_sql((string)($subscription['next_run_at'] ?: $subscription['next_ship'] ?: $nowSql));
    $failures = (int)($subscription['failure_count'] ?? 0);
    if ($failures <= 0) return $at;
    $country = smartship_country_for($subscription);
    if ($db && ($first = $db->prepare('SELECT run_date FROM m_smartship_runs WHERE subscription_id=? AND attempt_no=1 ORDER BY id DESC LIMIT 1'))) {
        $id = (int)($subscription['id'] ?? 0);
        $first->bind_param('i', $id);
        if ($first->execute() && ($row = $first->get_result()->fetch_row()) && (string)$row[0] !== '' && ($firstDay = smartship_date_sql((string)$row[0])) <= $at) {
            $planDay = date('Y-m-d', strtotime($firstDay.' +'.SMARTSHIP_PLAN_RETRY_DAYS[min($failures, count(SMARTSHIP_PLAN_RETRY_DAYS) - 1)].' days'));
            if (plan_shop($country) || $at === $planDay) return $firstDay;
        }
    }
    $retries = smartship_retry_days($country);
    $offset = (int)($retries[min($failures, count($retries) - 1)] ?? 0);
    return date('Y-m-d', strtotime($at.' -'.$offset.' days'));
}

/* Advance a subscription after a paid renewal, from its scheduled date. */
function smartship_advance(mysqli $db, array $subscription, string $nowSql): string
{
    $interval = smartship_interval_of($subscription);
    $country = smartship_country_for($subscription);
    $base = smartship_scheduled_base($subscription, $nowSql, $db);
    $nextRun = date('Y-m-d H:i:s', strtotime($base.' +'.$interval.' days'));
    if (plan_shop($country)) {
        /* Where the program runs, the next renewal is always more than the notice period away, so its reminder goes out
           first (smartship_send_notices() reminds a renewal exactly that many days ahead). A renewal charged late (the job
           was down, or a payment's result came weeks later) moves on one rhythm at a time until it is: never a day gone,
           never today, never a charge days after the last one with no reminder. Elsewhere the date is as before. */
        $remindBy = date('Y-m-d', strtotime(smartship_date_sql($nowSql).' +'.smartship_notice_days().' days'));
        for ($step = 1; $step <= 60; $step++) {
            $nextRun = plan_smartship_day(date('Y-m-d H:i:s', strtotime($base.' +'.($interval * $step).' days')), $country).' 00:00:00';
            if (smartship_date_sql($nextRun) > $remindBy) break;
        }
    }
    $legacyNext = date('Y-m-d', strtotime($nextRun));
    $id = (int)$subscription['id'];
    /* a paid renewal: the next one is measured against its own reminder (quoted_total, plan_smartship_quoted()) */
    $update = $db->prepare("UPDATE m_subscriptions SET next_run_at=?,next_ship=?,failure_count=0,paused_reason='',quoted_total=NULL,updated_at=NOW() WHERE id=?");
    if (!$update) throw new RuntimeException('smartship_success_update_prepare');
    $update->bind_param('ssi', $nextRun, $legacyNext, $id);
    if (!$update->execute()) throw new RuntimeException('smartship_success_update_failed');
    return $nextRun;
}

function smartship_run_one(mysqli $db, int $subscriptionId, ?string $now = null): array
{
    $nowSql = smartship_now_sql($now);
    $runId = 0;
    $subscription = null;
    if (!$db->begin_transaction()) return ['ok' => false, 'code' => 'transaction_start_failed'];
    try {
        $subscription = smartship_subscription($db, $subscriptionId, true);
        if (!$subscription || $subscription['status'] !== 'active') {
            $db->rollback();
            return ['ok' => true, 'code' => 'not_active'];
        }
        $scheduledAt = (string)($subscription['next_run_at'] ?: (($subscription['next_ship'] ?? '') !== '' ? $subscription['next_ship'].' 00:00:00' : $nowSql));
        if (strtotime($scheduledAt) > strtotime($nowSql)) {
            $db->rollback();
            return ['ok' => true, 'code' => 'not_due'];
        }
        $runDate = smartship_date_sql($scheduledAt);
        $runKey = $subscriptionId.':'.$runDate;
        $attemptNo = (int)$subscription['failure_count'] + 1;
        /* the day this renewal was due, whichever try this is: the Reward Plan measures a late payment from it */
        $dueDate = smartship_date_sql(smartship_scheduled_base($subscription, $nowSql, $db));
        $insert = $db->prepare("INSERT IGNORE INTO m_smartship_runs (subscription_id,run_date,run_key,attempt_no,outcome,due_date) VALUES (?,?,?,?,'started',?)");
        if (!$insert) throw new RuntimeException('smartship_run_insert_prepare');
        $insert->bind_param('issis', $subscriptionId, $runDate, $runKey, $attemptNo, $dueDate);
        if (!$insert->execute()) throw new RuntimeException('smartship_run_insert_failed');
        if ($insert->affected_rows !== 1) {
            /* The day already had a try. When every try that day ended without a charge in flight (it failed, waited for a
               new reminder, paused, or was closed as a duplicate) and the renewal is back on that day (the customer moved
               the date there, or resumed), this is a new try under its own key. A try still running or waiting for its
               payment's result, or one that was paid, stays the only one: a card is never charged twice for one day. */
            $runKey = smartship_retry_run_key($db, $subscriptionId, $runDate);
            if ($runKey === '') {
                $db->commit();
                return ['ok' => true, 'code' => 'duplicate_run'];
            }
            $insert->bind_param('issis', $subscriptionId, $runDate, $runKey, $attemptNo, $dueDate);
            if (!$insert->execute()) throw new RuntimeException('smartship_run_insert_failed');
            if ($insert->affected_rows !== 1) {
                $db->commit();
                return ['ok' => true, 'code' => 'duplicate_run'];
            }
        }
        $runId = (int)$db->insert_id;
        $firstDue = plan_smartship_due_date($db, $subscriptionId, $runId, $dueDate, smartship_interval_of($subscription));
        if ($firstDue !== $dueDate && ($keep = $db->prepare('UPDATE m_smartship_runs SET due_date=? WHERE id=?'))) { $keep->bind_param('si', $firstDue, $runId); $keep->execute(); }
        if (!$db->commit()) throw new RuntimeException('smartship_run_commit_failed');
    } catch (Throwable $error) {
        @$db->rollback();
        return ['ok' => false, 'code' => $error->getMessage()];
    }

    /* An earlier renewal whose Paystack or PayPal result was unknown is resolved first, so a card
       or PayPal account is never charged twice for the same renewal. */
    $pendingQ = $db->prepare("SELECT id,order_ref,run_date FROM m_smartship_runs WHERE subscription_id=? AND outcome='pending' AND id<>? ORDER BY id DESC LIMIT 1");
    $pendingQ->bind_param('ii', $subscriptionId, $runId);
    $pendingQ->execute();
    $pending = $pendingQ->get_result()->fetch_assoc();
    if ($pending) {
        $outcome = smartship_pending_outcome($db, (string)$pending['order_ref']);
        if ($outcome === 'paid') {
            smartship_run_mark($db, (int)$pending['id'], 'success', (string)$pending['order_ref'], '');
            $base = $subscription; $base['next_run_at'] = substr((string)$pending['run_date'], 0, 10).' 00:00:00'; $base['failure_count'] = 0;
            $nextRun = smartship_advance($db, $base, $nowSql);
            smartship_store_price($db, $subscriptionId);
            smartship_run_mark($db, $runId, 'duplicate', (string)$pending['order_ref'], 'earlier renewal confirmed paid');
            return ['ok' => true, 'code' => 'renewed', 'order_ref' => (string)$pending['order_ref'], 'run_id' => (int)$pending['id'], 'next_run_at' => $nextRun];
        }
        if ($outcome === 'pending') {
            /* waiting for a person (Payments to review), not for PayPal or Paystack: the run says so, and Admin > Smartship
               flags the Smartship (smartship_needs_review_sql) until the payment is settled or closed there */
            $review = smartship_pending_flag_review($db, (string)$pending['order_ref']);
            $later = date('Y-m-d H:i:s', strtotime($nowSql.' +1 day'));
            $st = $db->prepare('UPDATE m_subscriptions SET next_run_at=?,updated_at=NOW() WHERE id=?');
            $st->bind_param('si', $later, $subscriptionId); $st->execute();
            smartship_run_mark($db, $runId, $review ? 'manual_review' : 'waiting', (string)$pending['order_ref'], $review
                ? 'earlier renewal payment needs review: check it with the provider, then close it in Payments to review'
                : 'earlier renewal payment not yet confirmed');
            return ['ok' => true, 'code' => 'pending_confirmation', 'order_ref' => (string)$pending['order_ref'], 'run_id' => $runId, 'needs_review' => $review];
        }
        smartship_run_mark($db, (int)$pending['id'], 'failed', (string)$pending['order_ref'], 'payment did not complete');
    }

    try {
        $totals = smartship_build_totals($db, $subscription);
        $customer = smartship_customer_from_subscription($subscription);
        $country = smartship_country_for($subscription);
        $method = (string)($subscription['payment_method'] ?? 'paystack');
        try {
            $heldTo = plan_smartship_hold($db, $subscription, (float)$totals['total'], $nowSql);   /* it costs more than the customer was told (plan_smartship.php) */
        } catch (Throwable $holdError) {
            /* the price check could not be recorded: nothing was tried on the card, so this is no declined payment and
               nobody is told it was; the next run tries again under a new key */
            smartship_run_mark($db, $runId, 'failed', '', 'price check failed: '.substr($holdError->getMessage(), 0, 200));
            return ['ok' => false, 'code' => 'hold_check_failed', 'run_id' => $runId];
        }
        if ($heldTo !== '') {
            smartship_run_mark($db, $runId, 'held', '', 'the price is higher than the customer was told; new reminder sent, renewal moved to '.$heldTo);
            return ['ok' => true, 'code' => 'held_for_notice', 'run_id' => $runId, 'next_run_at' => $heldTo.' 00:00:00'];
        }
        if ($method === 'bank_transfer') $result = bank_transfer_reserve($totals, $customer, $country, (string)$totals['currency']);
        elseif ($method === 'paypal') $result = paypal_pay_with_saved_vault($totals, $customer, (string)$totals['currency']);
        else $result = paystack_pay_with_saved_authorization($totals, $customer, (string)$totals['currency']);
        if (empty($result['ok'])) {
            /* A charge whose result is unknown (timeout, provider error) is not retried: it may
               have gone through. It waits for the webhook or the checkout's expiry. */
            $failedOrder = (string)($result['order_ref'] ?? '');
            if ($method !== 'bank_transfer' && $failedOrder !== '' && smartship_pending_outcome($db, $failedOrder) === 'pending') {
                $later = date('Y-m-d H:i:s', strtotime($nowSql.' +1 day'));
                $st = $db->prepare('UPDATE m_subscriptions SET next_run_at=?,updated_at=NOW() WHERE id=?');
                $st->bind_param('si', $later, $subscriptionId); $st->execute();
                smartship_run_mark($db, $runId, 'pending', $failedOrder, (string)($result['code'] ?? 'payment_result_unknown'));
                return ['ok' => true, 'code' => 'pending_confirmation', 'order_ref' => $failedOrder, 'run_id' => $runId];
            }
            $failCode = (string)($result['code'] ?? 'smartship_payment_failed');
            /* a saved-card renewal that could not hold its bottles: out of stock, nothing was tried on the card */
            if ($failCode === 'intent_create_failed' && function_exists('payment_intent_create_error') && smartship_failure_is_stock(payment_intent_create_error())) $failCode = payment_intent_create_error();
            throw new RuntimeException($failCode);
        }
        $orderRef = (string)($result['ref'] ?? '');
        $nextRun = smartship_advance($db, $subscription, $nowSql);
        smartship_store_price($db, $subscriptionId, (float)$totals['total']);
        smartship_run_mark($db, $runId, 'success', $orderRef, '');
        smartship_audit($db, $subscriptionId, 'renewed', 'system', 'cron:smartship', 'Automatic renewal', $subscription, ['order_ref' => $orderRef, 'next_run_at' => $nextRun]);
        return ['ok' => true, 'code' => 'renewed', 'order_ref' => $orderRef, 'run_id' => $runId];
    } catch (Throwable $error) {
        $errorCode = substr($error->getMessage(), 0, 500);
        $failureCount = (int)($subscription['failure_count'] ?? 0) + 1;
        $nextRetry = smartship_failure_next_date((string)($subscription['next_run_at'] ?: $nowSql), $failureCount, smartship_country_for($subscription), $nowSql);
        if ($nextRetry === null) {
            $paused = 'Renewal failed after retry attempts: '.$errorCode;
            $status = 'paused';
            $legacyNext = smartship_date_sql($nowSql);
            $stmt = $db->prepare("UPDATE m_subscriptions SET status=?,failure_count=?,paused_reason=?,updated_at=NOW() WHERE id=?");
            if ($stmt) {
                $stmt->bind_param('sisi', $status, $failureCount, $paused, $subscriptionId);
                @$stmt->execute();
            }
            smartship_run_mark($db, $runId, 'paused', '', $errorCode);
            smartship_audit($db, $subscriptionId, 'paused', 'system', 'cron:smartship', $paused, $subscription, ['status' => 'paused', 'failure_count' => $failureCount]);
            smartship_queue_paused_email($subscription, $errorCode);
            return ['ok' => false, 'code' => 'paused_after_retries', 'error' => $errorCode, 'run_id' => $runId];
        }
        $legacyNext = smartship_date_sql($nextRetry);
        $stmt = $db->prepare('UPDATE m_subscriptions SET next_run_at=?,next_ship=?,failure_count=?,updated_at=NOW() WHERE id=?');
        if ($stmt) {
            $stmt->bind_param('ssii', $nextRetry, $legacyNext, $failureCount, $subscriptionId);
            @$stmt->execute();
        }
        smartship_run_mark($db, $runId, 'failed', '', $errorCode);
        smartship_audit($db, $subscriptionId, 'failed', 'system', 'cron:smartship', $errorCode, $subscription, ['next_run_at' => $nextRetry, 'failure_count' => $failureCount]);
        smartship_queue_retry_email($subscription, $nextRetry, $errorCode, isset($totals['total']) ? (float)$totals['total'] : null, smartship_date_sql($nowSql));
        return ['ok' => false, 'code' => 'retry_scheduled', 'error' => $errorCode, 'next_run_at' => $nextRetry, 'run_id' => $runId];
    }
}

function smartship_run_due(mysqli $db, ?string $now = null, int $limit = 100): array
{
    $stats = ['due' => 0, 'renewed' => 0, 'failed' => 0, 'duplicate' => 0, 'held' => 0];   /* held: waits for a new reminder (plan_smartship_hold()) */
    foreach (smartship_due($db, $now, $limit) as $subscription) {
        $stats['due']++;
        $result = smartship_run_one($db, (int)$subscription['id'], $now);
        if (($result['code'] ?? '') === 'duplicate_run') $stats['duplicate']++;
        elseif (!empty($result['ok']) && ($result['code'] ?? '') === 'renewed') $stats['renewed']++;
        elseif (($result['code'] ?? '') === 'held_for_notice') $stats['held']++;
        elseif (empty($result['ok'])) $stats['failed']++;
    }
    return $stats;
}

function smartship_notice_links(int $subscriptionId): array
{
    $base = app_url().'/m/subscription.php';
    return [
        'skip' => $base.'?sid='.$subscriptionId.'#sub-'.$subscriptionId,
        'change' => $base.'?sid='.$subscriptionId.'#sub-'.$subscriptionId,
        'pause' => $base.'?sid='.$subscriptionId.'#sub-'.$subscriptionId,
        'cancel' => $base.'?sid='.$subscriptionId.'#sub-'.$subscriptionId,
    ];
}

/* The reminder before a renewal (copy: docs/email-after-merge.md, section B, Notice): the date, the bottles and the
   total, a line when the price differs from the last delivery's ($oldPrice, m_subscriptions.price), how it is paid, and
   links to skip, change, pause or cancel before it runs. The renewal runs on the scheduled date, so a change is in time
   any time before it. */
function smartship_notice_message(array $subscription, string $scheduledDate, ?array $order, string $payment, float $oldPrice, array $links, string $rhythm = ''): array
{
    $date = email_date($scheduledDate);
    $blocks = [eui_p('Your next Smartship order is scheduled for <b>'.esc($date).'</b>:')];
    if ($order) {
        $blocks = array_merge($blocks, smartship_email_order_blocks($order));
        $next = (float)$order['total'];
        if ($oldPrice > 0 && abs($oldPrice - $next) >= 0.005) {
            $blocks[] = eui_p('<b>'.notify_fill('Your price for this delivery changes from {old} to {new}.', ['old' => money_in($oldPrice, (string)$order['currency']), 'new' => money_in($next, (string)$order['currency'])]).'</b>');
        }
    } else {
        $blocks[] = eui_p(notify_fill('A delivery every {days} days.', ['days' => smartship_interval_of($subscription)]));
    }
    if ($rhythm !== '') $blocks[] = eui_p('<b>'.esc($rhythm).'</b>');   /* the days between deliveries change (plan_smartship_move_rhythm()) */
    if ($payment !== '') $blocks[] = eui_p(notify_fill('Payment: {payment}.', ['payment' => $payment]));
    $blocks[] = eui_p(notify_fill('Want a change? Swap products, change the date, skip one or pause any time before {cutoff}.', ['cutoff' => $date]));
    $blocks[] = eui_p(eui_link('Skip next', $links['skip']).' &nbsp;|&nbsp; '.eui_link('Change items or date', $links['change']).' &nbsp;|&nbsp; '.eui_link('Pause', $links['pause']).' &nbsp;|&nbsp; '.eui_link('Cancel', $links['cancel']));
    return ['subject' => 'Your Smartship renews on '.$date, 'heading' => 'Your next Smartship is coming', 'preheader' => 'Change, skip or pause before '.$date.'.',
        'blocks' => $blocks, 'cta' => ['label' => 'Manage my Smartship', 'url' => $links['change']]];
}

function smartship_queue_notice(mysqli $db, array $subscription, string $scheduledDate, string $rhythm = ''): bool
{
    if (!function_exists('notify_send')) return false;
    $email = strtolower((string)$subscription['email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $order = smartship_email_order($db, $subscription);
    $m = smartship_notice_message($subscription, $scheduledDate, $order, smartship_payment_text($db, $subscription),
        (float)($subscription['price'] ?? 0), smartship_notice_links((int)$subscription['id']), $rhythm);
    $sent = notify_send($email, (string)($subscription['name'] ?? ''), 'account_smartship_notice', $m['subject'], $m['heading'], [], $m['cta'],
        'smartship-notice:'.(int)$subscription['id'].':'.$scheduledDate, ['preheader' => $m['preheader'], 'blocks' => $m['blocks']]);
    /* what this reminder says it costs counts only once the reminder is on its way (plan_smartship_hold()) */
    if ($sent && $order) plan_smartship_quote_save($db, (int)$subscription['id'], $scheduledDate, (float)$order['total']);
    return $sent;
}

function smartship_send_notices(mysqli $db, ?string $now = null, int $limit = 200): int
{
    $noticeDate = date('Y-m-d', strtotime(smartship_date_sql($now).' +'.smartship_notice_days().' days'));
    $limit = max(1, min(500, $limit));
    $stmt = $db->prepare("SELECT * FROM m_subscriptions WHERE status='active' AND DATE(COALESCE(next_run_at, CONCAT(next_ship,' 00:00:00')))=? ORDER BY id LIMIT {$limit}");
    if (!$stmt) return 0;
    $stmt->bind_param('s', $noticeDate);
    if (!$stmt->execute()) return 0;
    $sent = 0;
    $result = $stmt->get_result();
    while ($subscription = $result->fetch_assoc()) if (smartship_notify($db, $subscription, $noticeDate)) $sent++;
    return $sent;
}

/* Send the reminder for one renewal, once per Smartship and date. */
function smartship_notify(mysqli $db, array $subscription, string $scheduledDate): bool
{
    $id = (int)$subscription['id'];
    $key = $id.':'.$scheduledDate;
    $email = strtolower((string)$subscription['email']);
    $insert = $db->prepare('INSERT IGNORE INTO m_smartship_notices (subscription_id,scheduled_date,notice_key,email) VALUES (?,?,?,?)');
    if (!$insert) return false;
    $insert->bind_param('isss', $id, $scheduledDate, $key, $email);
    if (!$insert->execute() || $insert->affected_rows !== 1) return false;
    $sent = smartship_queue_notice($db, $subscription, $scheduledDate, plan_smartship_rhythm_text($subscription));
    if ($sent) plan_smartship_move_rhythm($db, $subscription);   /* the rhythm moves once the reminder that says so has gone */
    return $sent;
}

/* Does this customer account have a Smartship that is not cancelled? The account page keeps its Smartship card for such a
   customer even where a new Smartship is not offered, so an existing one can always be managed or cancelled. */
function smartship_account_has(string $userId): bool
{
    $db = function_exists('db') ? db() : null;
    if (!$db || $userId === '') return false;
    $stmt = $db->prepare("SELECT 1 FROM m_subscriptions WHERE owner_kind='customer' AND user_id=? AND status NOT IN ('cancelled','canceled') LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('s', $userId);
    return $stmt->execute() && (bool)$stmt->get_result()->fetch_row();
}

function smartship_owner_clause(array $actor): array
{
    $owner = (string)($actor['owner_kind'] ?? 'customer');
    if ($owner === 'partner') return ['owner_kind=? AND person_ref=?', 'ss', ['partner', (string)($actor['person_ref'] ?? '')]];
    /* The same rule as m/order.php: the account that started it, or an account whose VERIFIED email matches. Anyone can
       register with someone else's address, so an email match counts only when the page says the email is verified
       (go-live audit 2026-11-12, #6). An actor that does not say so matches by account only. */
    $email = !empty($actor['email_verified']) ? strtolower((string)($actor['email'] ?? '')) : '';
    return ['owner_kind=? AND ((user_id<>"" AND user_id=?) OR (?<>"" AND email=?))', 'ssss', ['customer', (string)($actor['user_id'] ?? ''), $email, $email]];
}

function smartship_owned(mysqli $db, int $subscriptionId, array $actor, bool $forUpdate = false): ?array
{
    [$clause, $types, $params] = smartship_owner_clause($actor);
    $sql = 'SELECT * FROM m_subscriptions WHERE id=? AND '.$clause.' LIMIT 1'.($forUpdate ? ' FOR UPDATE' : '');
    $stmt = $db->prepare($sql);
    if (!$stmt) return null;
    $types = 'i'.$types;
    $params = array_merge([$subscriptionId], $params);
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function smartship_create(mysqli $db, array $actor, array $lines, string $paymentMethod, string $nextDate, array $profile = []): array
{
    $owner = (string)($actor['owner_kind'] ?? 'customer') === 'partner' ? 'partner' : 'customer';
    $email = strtolower((string)($actor['email'] ?? $profile['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['ok' => false, 'message' => 'A valid email is required.'];
    $cleanLines = [];
    foreach ($lines as $line) {
        $productId = (int)($line['product_id'] ?? 0);
        $qty = max(0, min(100, (int)($line['qty'] ?? 0)));
        $lineProduct = ($productId > 0 && $qty > 0) ? product($productId) : null;
        if ($lineProduct && !smartship_eligible($lineProduct)) return ['ok' => false, 'message' => smartship_refusal_text($lineProduct).' Order it one-time from its product page.'];
        if ($lineProduct) $cleanLines[$productId] = ($cleanLines[$productId] ?? 0) + $qty;
    }
    if (!$cleanLines) return ['ok' => false, 'message' => 'Choose at least one product.'];
    $paymentMethod = in_array($paymentMethod, ['paystack', 'paypal', 'bank_transfer'], true) ? $paymentMethod : 'paystack';
    if ($paymentMethod === 'paystack' && !paystack_authorization_for($db, $email, (string)($actor['user_id'] ?? ''))) {
        return ['ok' => false, 'message' => 'Paystack Smartship needs a saved card from a previous Paystack order.'];
    }
    if ($paymentMethod === 'paypal' && !paypal_vault_for($db, (string)($actor['user_id'] ?? ''))) {
        return ['ok' => false, 'message' => 'Smartship by PayPal needs your PayPal saved from an earlier Smartship order. Choose Subscribe & save on a product page and pay with PayPal while signed in.'];
    }
    $country = country_get((string)($profile['country_code'] ?? '')) ?: country_current();
    if (!smartship_offered($country)) return ['ok' => false, 'message' => smartship_unoffered_text($country).' Every bottle can be ordered one-time from the shop.'];
    /* one payment route per country: a United States Smartship renews through PayPal, a Nigerian one never does */
    if (!payment_method_allowed_in($paymentMethod, (string)$country['country_code'])) return ['ok' => false, 'message' => 'That way of paying is not offered for Smartship in '.(string)($country['name'] ?? 'this country').'.'];
    $nextRun = plan_smartship_day_from(date('Y-m-d', max(strtotime('today'), strtotime($nextDate) ?: time())), $country, date('Y-m-d')).' 00:00:00';
    $nextShip = date('Y-m-d', strtotime($nextRun));
    $interval = smartship_interval_days($country);
    $memberId = (string)($actor['member_id'] ?? '');
    $personRef = (string)($actor['person_ref'] ?? '');
    $name = substr(trim((string)($profile['name'] ?? $actor['name'] ?? '')), 0, 190);
    $phone = substr(trim((string)($profile['phone'] ?? '')), 0, 60);
    $address = trim((string)($profile['address'] ?? ''));
    $userId = (string)($actor['user_id'] ?? '');
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not start Smartship.'];
    try {
        $firstProduct = (int)array_key_first($cleanLines);
        $firstQty = (int)$cleanLines[$firstProduct];
        $countryCode = (string)$country['country_code'];
        $currency = (string)$country['currency'];
        $stmt = $db->prepare("INSERT INTO m_subscriptions (user_id,email,product_id,qty,interval_days,price,status,next_ship,provider,owner_kind,member_id,person_ref,name,phone,address,country_code,currency,payment_method,next_run_at,created_by,updated_at)
            VALUES (?,?,?,?,0,0,'active',?,'smartship',?,?,?,?,?,?,?,?,?,?,?,NOW())");
        if (!$stmt) throw new RuntimeException('smartship_create_prepare');
        $stmt->bind_param('sssissssssssssss', $userId, $email, $firstProduct, $firstQty, $nextShip, $owner, $memberId, $personRef, $name, $phone, $address, $countryCode, $currency, $paymentMethod, $nextRun, $userId);
        if (!$stmt->execute()) throw new RuntimeException('smartship_create_failed');
        $subscriptionId = (int)$db->insert_id;
        $intervalUpdate = $db->prepare('UPDATE m_subscriptions SET interval_days=? WHERE id=?');
        $intervalUpdate->bind_param('ii', $interval, $subscriptionId);
        $intervalUpdate->execute();
        foreach ($cleanLines as $productId => $qty) {
            $item = $db->prepare('INSERT INTO m_subscription_items (subscription_id,product_id,qty) VALUES (?,?,?)');
            $item->bind_param('iii', $subscriptionId, $productId, $qty);
            if (!$item->execute()) throw new RuntimeException('smartship_item_failed');
        }
        smartship_audit($db, $subscriptionId, 'created', $owner, $userId ?: $personRef ?: $email, 'Customer created Smartship', null, ['lines' => $cleanLines]);
        if (!$db->commit()) throw new RuntimeException('smartship_create_commit');
        smartship_store_price($db, $subscriptionId);
        smartship_queue_started_email($db, $subscriptionId);
        return ['ok' => true, 'id' => $subscriptionId, 'message' => 'Smartship created.'];
    } catch (Throwable $error) {
        @$db->rollback();
        return ['ok' => false, 'message' => 'Smartship could not be created: '.$error->getMessage()];
    }
}

function smartship_skip_next(mysqli $db, int $subscriptionId, array $actor): array
{
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not skip this Smartship.'];
    try {
        $sub = smartship_owned($db, $subscriptionId, $actor, true);
        if (!$sub) throw new RuntimeException('Smartship not found.');
        $base = smartship_date_sql((string)($sub['next_run_at'] ?: $sub['next_ship'] ?: 'today'));
        $next = plan_smartship_day($base.' +'.smartship_interval_of($sub).' days', smartship_country_for($sub)).' 00:00:00';
        $nextShip = date('Y-m-d', strtotime($next));
        $stmt = $db->prepare('UPDATE m_subscriptions SET next_run_at=?,next_ship=?,failure_count=0,updated_at=NOW() WHERE id=?');
        $stmt->bind_param('ssi', $next, $nextShip, $subscriptionId);
        $stmt->execute();
        smartship_audit($db, $subscriptionId, 'skip_next', (string)$actor['owner_kind'], (string)($actor['user_id'] ?? $actor['person_ref'] ?? ''), 'Skipped next renewal', $sub, ['next_run_at' => $next]);
        $db->commit();
        return ['ok' => true, 'message' => 'Next Smartship skipped.'.plan_smartship_gap_text($sub, $base, $nextShip)];
    } catch (Throwable $error) {
        @$db->rollback();
        return ['ok' => false, 'message' => $error->getMessage()];
    }
}

function smartship_change_items(mysqli $db, int $subscriptionId, array $actor, array $lines): array
{
    $clean = [];
    foreach ($lines as $line) {
        $productId = (int)($line['product_id'] ?? 0);
        $qty = max(0, min(100, (int)($line['qty'] ?? 0)));
        $lineProduct = ($productId > 0 && $qty > 0) ? product($productId) : null;
        if ($lineProduct && !smartship_eligible($lineProduct)) return ['ok' => false, 'message' => smartship_refusal_text($lineProduct).' Order it one-time from its product page.'];
        if ($lineProduct) $clean[$productId] = ($clean[$productId] ?? 0) + $qty;
    }
    if (!$clean) return ['ok' => false, 'message' => 'Choose at least one product.'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not change items.'];
    try {
        $sub = smartship_owned($db, $subscriptionId, $actor, true);
        if (!$sub) throw new RuntimeException('Smartship not found.');
        $delete = $db->prepare('DELETE FROM m_subscription_items WHERE subscription_id=?');
        $delete->bind_param('i', $subscriptionId);
        $delete->execute();
        foreach ($clean as $productId => $qty) {
            $item = $db->prepare('INSERT INTO m_subscription_items (subscription_id,product_id,qty) VALUES (?,?,?)');
            $item->bind_param('iii', $subscriptionId, $productId, $qty);
            $item->execute();
        }
        $firstProduct = (int)array_key_first($clean);
        $firstQty = (int)$clean[$firstProduct];
        $update = $db->prepare('UPDATE m_subscriptions SET product_id=?,qty=?,updated_at=NOW() WHERE id=?');
        $update->bind_param('iii', $firstProduct, $firstQty, $subscriptionId);
        $update->execute();
        smartship_audit($db, $subscriptionId, 'change_items', (string)$actor['owner_kind'], (string)($actor['user_id'] ?? $actor['person_ref'] ?? ''), 'Changed Smartship items', $sub, ['lines' => $clean]);
        $db->commit();
        plan_smartship_requote($db, $subscriptionId);   /* a reminder already sent no longer holds the renewal at the old cost */
        return ['ok' => true, 'message' => 'Smartship items updated.'];
    } catch (Throwable $error) {
        @$db->rollback();
        return ['ok' => false, 'message' => $error->getMessage()];
    }
}

function smartship_change_date(mysqli $db, int $subscriptionId, array $actor, string $date): array
{
    $ts = strtotime($date);
    if (!$ts || $ts < strtotime('today')) return ['ok' => false, 'message' => 'Choose today or a future date.'];
    $sub = smartship_owned($db, $subscriptionId, $actor);
    $country = $sub ? smartship_country_for($sub) : null;
    $nextShip = $sub ? plan_smartship_day_from(date('Y-m-d', $ts), $country, date('Y-m-d')) : date('Y-m-d', $ts);
    /* a day this Smartship was already charged on, or whose payment is still being confirmed, cannot be its next one */
    if ($sub && ($taken = smartship_day_taken($db, $subscriptionId, $nextShip)) !== '') {
        return ['ok' => false, 'message' => ($taken === 'paid' ? 'This Smartship was already charged on '.date('l, M j', strtotime($nextShip)).'.' : 'A payment for '.date('l, M j', strtotime($nextShip)).' is still being confirmed.').' Choose a later date.'];
    }
    $next = $nextShip.' 00:00:00';
    [$ok, $message] = smartship_update_status_or_date($db, $subscriptionId, $actor, '', '', ['next_run_at' => $next, 'next_ship' => $nextShip]);
    $gap = $ok ? plan_smartship_gap_text($sub, smartship_date_sql((string)($sub['next_run_at'] ?: $sub['next_ship'] ?: 'today')), $nextShip) : '';
    if ($ok && $nextShip !== date('Y-m-d', $ts)) return ['ok' => true, 'message' => 'Smartship date updated to '.date('l, M j', strtotime($nextShip)).'. '.plan_smartship_day_text($country).$gap];
    return ['ok' => $ok, 'message' => $ok ? 'Smartship date updated.'.$gap : $message];
}

function smartship_update_status_or_date(mysqli $db, int $subscriptionId, array $actor, string $status, string $reason, array $fields = []): array
{
    if (!$db->begin_transaction()) return [false, 'Could not update Smartship.'];
    try {
        $sub = smartship_owned($db, $subscriptionId, $actor, true);
        if (!$sub) throw new RuntimeException('Smartship not found.');
        $sets = [];
        $types = '';
        $params = [];
        if ($status !== '') {
            $sets[] = 'status=?';
            $types .= 's';
            $params[] = $status;
            if ($status === 'paused') {
                $sets[] = 'paused_reason=?';
                $types .= 's';
                $params[] = $reason;
            } elseif ($status === 'active') {
                $sets[] = "paused_reason=''";
            } elseif ($status === 'cancelled') {
                $sets[] = 'paused_reason=?';
                $types .= 's';
                $params[] = $reason;
                $sets[] = 'cancel_reason=?';
                $types .= 's';
                $params[] = $reason;
                $sets[] = 'canceled_at=NOW()';
            }
        }
        foreach ($fields as $field => $value) {
            if (!in_array($field, ['next_run_at', 'next_ship', 'payment_method'], true)) continue;
            $sets[] = $field.'=?';
            $types .= 's';
            $params[] = (string)$value;
        }
        if (!$sets) throw new RuntimeException('Nothing changed.');
        $sets[] = 'failure_count=0';
        $sets[] = 'updated_at=NOW()';
        $sql = 'UPDATE m_subscriptions SET '.implode(',', $sets).' WHERE id=?';
        $types .= 'i';
        $params[] = $subscriptionId;
        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        if (!$stmt->execute()) throw new RuntimeException('Smartship update failed.');
        $action = $status !== '' ? $status : (array_key_exists('payment_method', $fields) ? 'change_payment' : 'change_date');
        smartship_audit($db, $subscriptionId, $action, (string)$actor['owner_kind'], (string)($actor['user_id'] ?? $actor['person_ref'] ?? ''), $reason, $sub, array_merge(['status' => $status], $fields));
        $db->commit();
        return [true, 'Updated.'];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, $error->getMessage()];
    }
}

function smartship_pause(mysqli $db, int $subscriptionId, array $actor, string $reason = 'Paused by owner'): array
{
    [$ok, $message] = smartship_update_status_or_date($db, $subscriptionId, $actor, 'paused', $reason);
    return ['ok' => $ok, 'message' => $ok ? 'Smartship paused.' : $message];
}

/* The next renewal date (Y-m-d) of a paused Smartship when it is resumed. The date already on it is kept while it is
   still ahead: that is the scheduled date, or the one the customer chose with "Change next date" or a skip. When it has
   passed, the next renewal is one interval after the last paid renewal (the start of the Smartship when there is none
   yet), and never sooner than tomorrow (go-live audit 2026-11-12, #30). */
function smartship_resume_date(mysqli $db, array $subscription, ?string $now = null): string
{
    $today = smartship_date_sql($now);
    $tomorrow = date('Y-m-d', strtotime($today.' +1 day'));
    $kept = (string)($subscription['next_run_at'] ?: ($subscription['next_ship'] ?? ''));
    if ($kept !== '' && smartship_date_sql($kept) > $today) return smartship_date_sql($kept);
    $id = (int)($subscription['id'] ?? 0);
    $last = '';
    $stmt = $db->prepare("SELECT MAX(run_date) FROM m_smartship_runs WHERE subscription_id=? AND outcome='success'");
    if ($stmt) { $stmt->bind_param('i', $id); if ($stmt->execute()) $last = (string)($stmt->get_result()->fetch_row()[0] ?? ''); }
    if ($last === '') $last = (string)($subscription['created_at'] ?? '');
    $due = $last !== '' ? date('Y-m-d', strtotime(smartship_date_sql($last).' +'.smartship_interval_of($subscription).' days')) : $tomorrow;
    return plan_smartship_day_from(max($due, $tomorrow), smartship_country_for($subscription), $tomorrow);
}

function smartship_resume(mysqli $db, int $subscriptionId, array $actor): array
{
    $sub = smartship_owned($db, $subscriptionId, $actor);
    if (!$sub) return ['ok' => false, 'message' => 'Smartship not found.'];
    $date = smartship_resume_date($db, $sub);
    [$ok, $message] = smartship_update_status_or_date($db, $subscriptionId, $actor, 'active', 'Resumed by owner', ['next_run_at' => $date.' 00:00:00', 'next_ship' => $date]);
    return ['ok' => $ok, 'message' => $ok ? 'Smartship resumed. Your next renewal is on '.date('M j, Y', strtotime($date)).'.' : $message];
}

/* Cancelling asks for nothing: no reason, no call, no form (go-live audit 2026-11-12, #102). A reason, when one is
   given, is kept with the cancellation. */
function smartship_cancel(mysqli $db, int $subscriptionId, array $actor, string $reason = ''): array
{
    $reason = trim($reason);
    if ($reason === '') $reason = 'Canceled by owner';
    [$ok, $message] = smartship_update_status_or_date($db, $subscriptionId, $actor, 'cancelled', $reason);
    if ($ok && ($sub = smartship_subscription($db, $subscriptionId))) smartship_queue_cancelled_email($sub);
    return ['ok' => $ok, 'message' => $ok ? 'Smartship canceled.' : $message];
}

/* Change how often a Smartship delivers, to one of smartship_interval_choices(). The next renewal date stays; the one
   after it follows the new interval (smartship_advance and skip read interval_days). */
function smartship_change_interval(mysqli $db, int $subscriptionId, array $actor, int $days): array
{
    $now = smartship_owned($db, $subscriptionId, $actor);
    if ($now && !in_array($days, smartship_interval_choices($now), true)) return ['ok' => false, 'message' => 'Choose one of the delivery intervals offered.'];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not change the delivery interval.'];
    try {
        $sub = smartship_owned($db, $subscriptionId, $actor, true);
        if (!$sub) throw new RuntimeException('Smartship not found.');
        $stmt = $db->prepare('UPDATE m_subscriptions SET interval_days=?,updated_at=NOW() WHERE id=?');
        $stmt->bind_param('ii', $days, $subscriptionId);
        if (!$stmt->execute()) throw new RuntimeException('Smartship update failed.');
        smartship_audit($db, $subscriptionId, 'change_interval', (string)$actor['owner_kind'], (string)($actor['user_id'] ?? $actor['person_ref'] ?? ''), 'Changed delivery interval', ['interval_days' => (int)$sub['interval_days']], ['interval_days' => $days]);
        $db->commit();
        return ['ok' => true, 'message' => 'Smartship now delivers every '.$days.' days.'];
    } catch (Throwable $error) {
        @$db->rollback();
        return ['ok' => false, 'message' => $error->getMessage()];
    }
}

/* May this Smartship be paid by bank transfer instead of the saved card (and back)? Only where both routes exist for
   its country (Nigeria today). */
function smartship_payment_choice_offered(array $subscription): bool
{
    $code = (string)($subscription['country_code'] ?? '');
    $bank = !function_exists('payment_method_allowed_in') || payment_method_allowed_in('bank_transfer', $code);
    $country = function_exists('country_get') ? country_get($code) : null;
    return $bank && $country && function_exists('bank_transfer_enabled') && bank_transfer_enabled() && smartship_renews_by_saved_card($country);
}

/* Switch a Smartship between the saved card and bank transfer. The card is offered only when the account has one. */
function smartship_change_payment(mysqli $db, int $subscriptionId, array $actor, string $method): array
{
    if (!in_array($method, ['paystack', 'bank_transfer'], true)) return ['ok' => false, 'message' => 'Choose card or bank transfer.'];
    $sub = smartship_owned($db, $subscriptionId, $actor);
    if (!$sub) return ['ok' => false, 'message' => 'Smartship not found.'];
    if (!smartship_payment_choice_offered($sub)) return ['ok' => false, 'message' => 'This Smartship can only be paid the way it is paid now.'];
    if ($method === 'paystack' && !paystack_authorization_for($db, '', (string)$sub['user_id'])) return ['ok' => false, 'message' => 'There is no saved card on your account. Pay for any order by card while signed in, then choose card here.'];
    [$ok, $message] = smartship_update_status_or_date($db, $subscriptionId, $actor, '', 'Changed payment method', ['payment_method' => $method]);
    return ['ok' => $ok, 'message' => $ok ? ($method === 'paystack' ? 'Smartship is now paid by your saved card.' : 'Smartship is now paid by bank transfer.') : $message];
}

/* Does this visitor own a Smartship that is active or paused? Their Smartship page then always opens, even with the
   Smartship switch off, so it can be managed and canceled. */
function smartship_actor_has(mysqli $db, array $actor): bool
{
    [$clause, $types, $params] = smartship_owner_clause($actor);
    $stmt = $db->prepare('SELECT 1 FROM m_subscriptions WHERE '.$clause." AND status IN ('active','paused') LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param($types, ...$params);
    return $stmt->execute() && (bool)$stmt->get_result()->fetch_row();
}

function smartship_admin_status(mysqli $db, int $subscriptionId, string $action, string $reason, string $operator): array
{
    $operator = trim($operator);
    $reason = trim($reason);
    if ($operator === '' || !in_array($action, ['pause', 'resume', 'cancel'], true)) return ['ok' => false, 'message' => 'Invalid admin action.'];
    if ($reason === '') return ['ok' => false, 'message' => 'A reason is required.'];
    $sub = smartship_subscription($db, $subscriptionId);
    if (!$sub) return ['ok' => false, 'message' => 'Smartship not found.'];
    $actor = ['owner_kind' => (string)$sub['owner_kind'], 'user_id' => (string)$sub['user_id'], 'email' => (string)$sub['email'], 'person_ref' => (string)$sub['person_ref']];
    if ($action === 'resume') return smartship_admin_resume($db, $subscriptionId, $reason, $operator);
    $status = $action === 'cancel' ? 'cancelled' : 'paused';
    [$ok, $message] = smartship_update_status_or_date($db, $subscriptionId, $actor, $status, $reason);
    if ($ok) smartship_audit($db, $subscriptionId, 'admin_'.$action, 'admin', $operator, $reason, $sub, ['status' => $status]);
    if ($ok && $status === 'cancelled') smartship_queue_cancelled_email($sub);
    return ['ok' => $ok, 'message' => $ok ? ucfirst($action).' saved.' : $message];
}

function smartship_admin_resume(mysqli $db, int $subscriptionId, string $reason, string $operator): array
{
    $sub = smartship_subscription($db, $subscriptionId);
    if (!$sub) return ['ok' => false, 'message' => 'Smartship not found.'];
    $actor = ['owner_kind' => (string)$sub['owner_kind'], 'user_id' => (string)$sub['user_id'], 'email' => (string)$sub['email'], 'person_ref' => (string)$sub['person_ref']];
    $date = smartship_resume_date($db, $sub);   /* the same rule as the customer's own Resume */
    [$ok, $message] = smartship_update_status_or_date($db, $subscriptionId, $actor, 'active', $reason, ['next_run_at' => $date.' 00:00:00', 'next_ship' => $date]);
    if ($ok) smartship_audit($db, $subscriptionId, 'admin_resume', 'admin', $operator, $reason, $sub, ['status' => 'active']);
    return ['ok' => $ok, 'message' => $ok ? 'Resume saved.' : $message];
}
