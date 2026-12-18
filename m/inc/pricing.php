<?php
/*
 * Pricing: what a shopper pays, in their own currency, by price channel.
 *
 * Catalogue prices are US dollars (eshop_products.price = retail, dp = member price).
 * A line's dollar price depends on the channel:
 *   retail              retail price (or the member price when the owner allows it)
 *   customer_smartship  the retail-customer price less pricing.customer_smartship_discount_percent, in the countries of
 *                       pricing.customer_smartship_countries only (the United States unless the owner saves others);
 *                       elsewhere the retail-customer price
 *   member_placed       dp, placed for a Brand Partner by the office, a stockist or by phone
 *   member_online       dp less pricing.online_discount_percent (a partner ordering online; 0 under the Reward Plan)
 *   member_smartship    dp less pricing.smartship_discount_percent (0 under the Reward Plan)
 * Where the Brand Partner program runs, no bottle is priced under the plan's lowest price ($30, plan_shop.php).
 * The local amount is that dollar price times the country's sales rate (countries.php).
 * Packs (is_pack=1) carry their own PV in pack_pv.
 *
 * Retail-customer ownership: a referral link (/m/r.php?u=<member id>, or ?ref=<member id> on
 * any page) remembers the Brand Partner in the session. When that customer orders, the first
 * referral recorded for their email owns them (m_customer_sponsors) and the ownership is locked
 * by their first paid order. Retail orders carry that member ID in m_orders.compensation_sponsor_id.
 */

/* ---------- channels and the owner's percentages ---------- */

function pricing_channels(): array
{
    return ['retail', 'customer_smartship', 'member_placed', 'member_online', 'member_smartship'];
}

function pricing_channel_label(string $channel): string
{
    $labels = [
        'retail' => 'Retail',
        'customer_smartship' => 'Customer Smartship',
        'member_placed' => 'Brand Partner, placed for them',
        'member_online' => 'Brand Partner, online',
        'member_smartship' => 'Brand Partner Smartship',
    ];
    return $labels[$channel] ?? $channel;
}

function pricing_is_member_channel(string $channel): bool
{
    return in_array($channel, ['member_placed', 'member_online', 'member_smartship'], true);
}

/* The setting key, default and bounds for every owner-editable percentage. */
function pricing_percent_settings(): array
{
    return [
        'pricing.online_discount_percent' => ['label' => 'Brand Partner online discount', 'default' => 0.0, 'channel' => 'member_online',
            'help' => 'Taken off the member price when a signed-in Brand Partner orders online. The approved plan has none: the partner price is the price. No bottle goes under the lowest price below.'],
        'pricing.smartship_discount_percent' => ['label' => 'Brand Partner Smartship discount', 'default' => 0.0, 'channel' => 'member_smartship',
            'help' => 'Taken off the member price on a Brand Partner\'s Smartship order. The approved plan has none. No bottle goes under the lowest price below.'],
        'pricing.customer_smartship_discount_percent' => ['label' => 'Customer Smartship discount', 'default' => 10.0, 'channel' => 'customer_smartship',
            'help' => 'Taken off the retail price on a retail customer\'s Smartship order, in the countries ticked below.'],
    ];
}

/* Whether the owner has saved this channel's percent in Admin > Pricing (the code default alone does not count). The
   customer Smartship percent is the one figure for Smartship: the price charged, every page and email that prints the
   saving, and the release gate (subscription_discount_percent() in lib.php) all read it, and Smartship stays off until it
   is saved. */
function pricing_discount_saved(string $channel): bool
{
    $all = function_exists('settings_all') ? settings_all() : [];
    foreach (pricing_percent_settings() as $key => $meta) {
        if ($meta['channel'] === $channel) return array_key_exists($key, $all) && is_numeric($all[$key]);
    }
    return false;
}

function pricing_discount_percent(string $channel): float
{
    foreach (pricing_percent_settings() as $key => $meta) {
        if ($meta['channel'] === $channel) return round(setting_float($key, (float)$meta['default'], 0.0, 50.0), 2);
    }
    return 0.0;
}

/* The countries where the customer Smartship saving applies (owner, 14 December 2026: "the 10% off Smart Ship is on the US
   side only ... Nigerian side don't see that"): the ISO codes saved in Admin > Pricing (pricing.customer_smartship_countries),
   ['US'] while never saved. An empty list is allowed: the saving then applies nowhere. Smartship itself is not limited by
   this list; a Smartship outside it is priced at retail. */
function pricing_customer_smartship_countries(): array
{
    $value = function_exists('setting') ? setting('pricing.customer_smartship_countries', null) : null;
    if (!is_array($value)) return ['US'];
    $codes = [];
    foreach ($value as $code) {
        $code = strtoupper(trim((string)$code));
        if (preg_match('/^[A-Z]{2}$/', $code)) $codes[$code] = true;
    }
    return array_keys($codes);
}

/* Whether the customer Smartship saving applies to an order in $country (the visitor's country when null): the owner has
   saved a customer Smartship percent above 0 and the country is in the list above. The country is the order's: the
   visitor's for pages, the bag and checkout, the Smartship's own country for renewals and Smartship emails, the reader's
   for other emails. The price charged (price_unit), every page and email that prints the saving
   (smartship_display_percent() in lib.php) and the renewals all ask here, so they cannot disagree. The Smartship release
   gate (subscriptions_enabled()) does not: it reads the saved percent alone and never depends on a country. */
function customer_smartship_saving_applies(?array $country = null): bool
{
    if (!function_exists('subscription_discount_percent') || subscription_discount_percent() === null) return false;
    $country = $country ?: (function_exists('country_current') ? country_current() : null);
    $code = strtoupper(trim((string)($country['country_code'] ?? '')));
    return $code !== '' && in_array($code, pricing_customer_smartship_countries(), true);
}

/* The percent a channel takes off in $country: the customer Smartship percent only where its saving applies (0 elsewhere,
   so the customer Smartship price is the retail price there), every other channel its saved or default percent. */
function pricing_channel_percent(string $channel, ?array $country = null): float
{
    if ($channel === 'customer_smartship') return customer_smartship_saving_applies($country) ? pricing_discount_percent('customer_smartship') : 0.0;
    return pricing_discount_percent($channel);
}

/* Whether retail customers buy at the member price. Off unless the owner switches it on. */
function pricing_retail_member_price_allowed(): bool
{
    return setting('pricing.retail_member_price_allowed', false) === true;
}

/* ---------- product facts ---------- */

function pricing_product_retail_usd(array $product): float
{
    $price = (float)($product['price'] ?? 0);
    if ($price <= 0) $price = (float)($product['rp'] ?? 0);
    return max(0.0, $price);
}

/* The member price: dp, else the legacy wholesale price, else retail (never below zero). */
function pricing_product_member_usd(array $product): float
{
    $dp = (float)($product['dp'] ?? 0);
    if ($dp > 0) return $dp;
    $wholesale = (float)($product['wholesale_price'] ?? 0);
    if ($wholesale > 0) return $wholesale;
    return pricing_product_retail_usd($product);
}

function product_is_pack(array $product): bool
{
    return (int)($product['is_pack'] ?? 0) === 1;
}

/* A retail bundle (product type 3; owner, 4 December 2026: "a Christmas deal ... bundle some products"): a pack sold to
   shoppers at a dated bundle price (bundle_offer() in packs.php). It is priced, pictured and stocked from its bottles like
   any pack, but none of the Brand Partner pack rules touch it: it is not an enrollment pack, carries no pack PV, earns no
   Fast Start, is not limited to one per person, and its order line is stored as is_pack=0. */
function product_is_bundle(array $product): bool
{
    return product_is_pack($product) && (int)($product['product_type'] ?? 0) === 3;
}

/* A pack that joins someone to the Brand Partner program (activation or upgrade pack): every pack except a bundle. */
function product_is_enrollment_pack(array $product): bool
{
    return product_is_pack($product) && !product_is_bundle($product);
}

/* One pack per person: true when this buyer already has a paid order containing a pack. */
function pricing_buyer_has_paid_pack(string $email, string $userId = ''): bool
{
    $db = function_exists('db') ? db() : null;
    $email = strtolower(trim($email));
    if (!$db || ($email === '' && $userId === '')) return false;
    $stmt = $db->prepare("SELECT 1 FROM m_orders o JOIN m_order_items i ON i.order_id=o.id
        WHERE i.is_pack=1 AND o.payment_status IN ('captured','partially_refunded') AND ((?<>'' AND o.user_id=?) OR (?<>'' AND LOWER(o.email)=?)) LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('ssss', $userId, $userId, $email, $email);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

function product_pack_pv(array $product): float
{
    return product_is_enrollment_pack($product) ? max(0.0, (float)($product['pack_pv'] ?? 0)) : 0.0;
}

/* PV carried by one unit: a pack's pack PV, else the product's BV. */
function pricing_product_bv(array $product): float
{
    $packPv = product_pack_pv($product);
    if ($packPv > 0) return $packPv;
    return max(0.0, (float)($product['bv'] ?? 0));
}

/* ---------- prices ---------- */

/* One unit of $product on $channel in $country (the shopper's country when null). */
/* The price a country is sold at when it differs from the catalogue's: ['retail_usd'=>?float,'member_usd'=>?float] in
   US dollars (converted at the country's sales rate like any other price), or null when the country has none. */
function pricing_country_price(int $productId, string $countryCode, bool $refresh = false): ?array
{
    static $all = null;
    if ($all === null || $refresh) {
        $all = [];
        $db = function_exists('db') ? db() : null;
        $res = $db ? @$db->query('SELECT product_id,country_code,retail_usd,member_usd FROM m_product_country_prices') : false;   /* false before the migration has run */
        while ($res && ($row = $res->fetch_assoc())) {
            $all[(int)$row['product_id'].':'.strtoupper((string)$row['country_code'])] = [
                'retail_usd' => $row['retail_usd'] !== null && (float)$row['retail_usd'] > 0 ? (float)$row['retail_usd'] : null,
                'member_usd' => $row['member_usd'] !== null && (float)$row['member_usd'] > 0 ? (float)$row['member_usd'] : null,
            ];
        }
    }
    return $all[$productId.':'.strtoupper($countryCode)] ?? null;
}

/* Set or clear a country's own price for a product, typed in that country's currency (what its shoppers see). It is
   stored in US dollars at the country's sales rate, to six places, so the amount typed is the amount shown. A blank
   (null) price uses the catalogue price converted at the sales rate. Written to the price history with who and when.
   Returns [ok, message]. A pack is priced from its bottles everywhere and has no price of its own. */
function pricing_country_price_save(mysqli $db, array $product, array $country, ?float $retailLocal, ?float $memberLocal, string $operator): array
{
    $productId = (int)($product['product_id'] ?? 0);
    $code = strtoupper((string)($country['country_code'] ?? ''));
    $rate = (float)($country['sales_rate'] ?? 0);
    $name = (string)($country['name'] ?? $code);
    if ($productId <= 0 || !preg_match('/^[A-Z]{2}$/', $code) || $rate <= 0) return [false, 'This country has no sales rate yet. Set it in Admin > Countries first.'];
    if (product_is_pack($product)) return [false, 'A pack is priced from its bottles in every country. Change the bottles\' prices instead.'];
    foreach ([$retailLocal, $memberLocal] as $value) if ($value !== null && $value <= 0) return [false, 'Enter a price above zero for '.$name.', or leave the box blank.'];
    $retailUsd = $retailLocal === null ? null : round($retailLocal / $rate, 6);
    $memberUsd = $memberLocal === null ? null : round($memberLocal / $rate, 6);
    /* where the Reward Plan's shop rules hold, a price under the lowest bottle price is refused, not quietly raised */
    $floorLocal = plan_bottle_floor_local($country);
    foreach (['retail' => $retailLocal, 'member' => $memberLocal] as $kind => $value) {
        if ($floorLocal > 0 && $value !== null && $value < $floorLocal - 0.000001) {
            return [false, 'In '.$name.' no bottle is sold for less than '.money_in($floorLocal, (string)$country['currency']).' ($'.number_format(plan_bottle_floor_usd($country), 2).'). The '.$kind.' price was not saved.'];
        }
    }
    $effectiveRetail = $retailUsd ?? pricing_product_retail_usd($product);
    $effectiveMember = $memberUsd ?? pricing_product_member_usd($product);
    if ($effectiveMember > $effectiveRetail + 0.000001) return [false, 'In '.$name.' the member price would be higher than the retail price. Nothing was saved.'];
    $before = pricing_country_price($productId, $code, true);
    $beforeLocal = $before ? ['retail' => $before['retail_usd'] === null ? null : price_usd_to_local($before['retail_usd'], $country), 'member' => $before['member_usd'] === null ? null : price_usd_to_local($before['member_usd'], $country)] : null;
    $afterLocal = ($retailUsd === null && $memberUsd === null) ? null : ['retail' => $retailLocal, 'member' => $memberLocal];
    if ($beforeLocal == $afterLocal) return [true, ''];
    if ($afterLocal === null) {
        $stmt = $db->prepare('DELETE FROM m_product_country_prices WHERE product_id=? AND country_code=?');
        if (!$stmt) return [false, 'Country prices are not available yet. Run the database migrations.'];
        $stmt->bind_param('is', $productId, $code);
    } else {
        $stmt = $db->prepare('INSERT INTO m_product_country_prices (product_id,country_code,retail_usd,member_usd,updated_by) VALUES (?,?,?,?,?)
            ON DUPLICATE KEY UPDATE retail_usd=VALUES(retail_usd),member_usd=VALUES(member_usd),updated_by=VALUES(updated_by)');
        if (!$stmt) return [false, 'Country prices are not available yet. Run the database migrations.'];
        $stmt->bind_param('isdds', $productId, $code, $retailUsd, $memberUsd, $operator);
    }
    if (!$stmt->execute()) return [false, 'The price for '.$name.' could not be saved.'];
    if (function_exists('settings_audit_record') && !settings_audit_record($db, 'product.'.$productId.'.country.'.strtolower($code), $beforeLocal, $afterLocal ?? ['retail' => null, 'member' => null], $operator, 'Price in '.$name.' ('.strtoupper((string)$country['currency']).')')) {
        return [false, 'The change could not be recorded, so it was not kept.'];
    }
    pricing_country_price($productId, $code, true);
    return [true, $afterLocal === null ? $name.' now uses the catalogue price.' : 'Price in '.$name.' saved.'];
}

function price_unit(array $product, string $channel, ?array $country = null): array
{
    $country = $country ?: country_current();
    if (!in_array($channel, pricing_channels(), true)) $channel = 'retail';
    /* A pack that has contents costs what its bottles cost: see pack_derived_unit() in packs.php. The price typed on the
       pack itself is used only while the pack has no contents. */
    if (product_is_pack($product) && function_exists('pack_derived_unit') && ($__derived = pack_derived_unit($product, $channel, $country)) !== null) return $__derived;
    /* a country can be priced from its own dollar prices (m_product_country_prices); points and BV never change */
    $own = pricing_country_price((int)($product['product_id'] ?? 0), (string)($country['country_code'] ?? ''));
    $member = ($own && $own['member_usd'] !== null) ? (float)$own['member_usd'] : pricing_product_member_usd($product);
    $retail = ($own && $own['retail_usd'] !== null) ? (float)$own['retail_usd'] : pricing_product_retail_usd($product);
    $retailBase = pricing_retail_member_price_allowed() ? $member : $retail;
    switch ($channel) {
        case 'customer_smartship': $usd = $retailBase * (1 - pricing_channel_percent('customer_smartship', $country) / 100); break;   /* off only where the saving applies */
        case 'member_placed':      $usd = $member; break;
        case 'member_online':      $usd = $member * (1 - pricing_discount_percent('member_online') / 100); break;
        case 'member_smartship':   $usd = $member * (1 - pricing_discount_percent('member_smartship') / 100); break;
        default:                   $usd = $retailBase;
    }
    /* A country with its own price was typed in its own currency and stored to six places: its local amount is worked
       out before the dollar figure is rounded to cents, so ₦47,500 typed is ₦47,500 shown. Everywhere else the amount
       is worked out from the rounded dollar figure, as always. */
    $exact = max(0.0, $usd);
    /* where the Reward Plan's shop rules hold, no bottle costs less than the plan's lowest price, whatever its price list
       says and whatever the channel takes off (plan_shop.php); a product with no price stays off sale */
    $floor = $exact > 0 ? plan_bottle_floor_usd($country) : 0.0;
    $exact = max($exact, $floor);
    $usd = round($exact, 2);
    $local = price_usd_to_local($own ? $exact : $usd, $country);
    if ($floor > 0) $local = max($local, plan_bottle_floor_local($country));
    return [
        'usd' => $usd,
        'local' => $local,
        'currency' => strtoupper((string)$country['currency']),
        'bv' => pricing_product_bv($product),
        'channel' => $channel,
    ];
}

/* The signed-in Business Center partner (same checks as business_current_person()). */
function pricing_partner_person(): ?array
{
    static $cache = [];
    $ref = trim((string)($_SESSION['m_person_ref'] ?? ''));
    if ($ref === '') return null;
    if (function_exists('session_activity_ok') && !session_activity_ok()) return null;
    if (array_key_exists($ref, $cache)) return $cache[$ref];
    $db = function_exists('db') ? db() : null;
    if (!$db) return null;
    $stmt = $db->prepare("SELECT person.person_ref,person.legacy_distributor_id,person.canonical_email
        FROM m_people person JOIN m_account_credentials credentials ON credentials.person_ref=person.person_ref
        WHERE person.person_ref=? AND person.account_kind='distributor' AND person.status='active' AND credentials.status='active' LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('s', $ref);
    if (!$stmt->execute()) return null;
    $row = $stmt->get_result()->fetch_assoc();
    return $cache[$ref] = ($row ?: null);
}

/* Brand Partner prices apply only where the program runs: the signed-in partner's own country runs it (mlm_shown())
   and so does the country they are shopping in. Everywhere else a partner pays the retail price, with the retail
   offers, like any other shopper (go-live audit 2026-11-12, #80). */
function pricing_member_prices(): bool
{
    if (!pricing_partner_person()) return false;
    if (!function_exists('mlm_shown') || !function_exists('country_mlm')) return true;
    return mlm_shown() && country_mlm((string)(country_current()['country_code'] ?? ''));
}

function price_channel_current(bool $subscription = false): string
{
    if (pricing_member_prices()) return $subscription ? 'member_smartship' : 'member_online';
    return $subscription ? 'customer_smartship' : 'retail';
}

/* Round an amount in a currency: cents for every currency (whole units come from the rates). */
function pricing_round(float $amount): float
{
    return round($amount, 2);
}

function money_local(float $usd, ?array $country = null): string
{
    $country = $country ?: country_current();
    return money_in(price_usd_to_local($usd, $country), (string)$country['currency']);
}

/* The price a shopper sees on a product card or page, on their channel. */
function pricing_display_price(array $product, bool $subscription = false, ?array $country = null): string
{
    $country = $country ?: country_current();
    $unit = price_unit($product, price_channel_current($subscription), $country);
    return money_in($unit['local'], $unit['currency']);
}

/* ---------- country shipping and VAT ---------- */

/* A country uses its own shipping once the owner has set either number. A US-dollar country
   at par with neither set keeps the SHIPPING_FLAT_RATE / FREE_SHIPPING_THRESHOLD environment
   values, so an existing dollar deployment charges the same shipping as before. */
function pricing_country_shipping_configured(array $country): bool
{
    return (float)($country['shipping_flat_local'] ?? 0) > 0 || (float)($country['free_shipping_threshold_local'] ?? 0) > 0;
}

function pricing_country_uses_env_shipping(array $country): bool
{
    return !pricing_country_shipping_configured($country)
        && strtoupper((string)($country['currency'] ?? '')) === 'USD'
        && abs((float)($country['sales_rate'] ?? 0) - 1.0) < 0.00001;
}

/* The country's shipping for a cart worth $netLocal, or null when the country has no
   shipping set (cart_compute() then applies the environment rate to a dollar country at par). */
function pricing_shipping_for(array $country, float $netLocal): ?float
{
    /* A country with delivery zones uses its standard ("rest of the country") price where no address is known. */
    if (function_exists('shipping_for_destination') && ($zoned = shipping_for_destination($country, $netLocal, 1, [])) !== null) return $zoned['amount'];
    if (!pricing_country_shipping_configured($country)) return null;
    if ($netLocal <= 0) return 0.0;
    $free = (float)$country['free_shipping_threshold_local'];
    if ($free > 0 && $netLocal >= $free) return 0.0;
    return pricing_round(max(0.0, (float)$country['shipping_flat_local']));
}

function pricing_free_shipping_threshold(array $country): ?float
{
    if (function_exists('shipping_free_from') && shipping_zones_for((string)($country['country_code'] ?? ''))) return shipping_free_from((string)$country['country_code']);
    if (pricing_country_shipping_configured($country)) {
        $free = (float)$country['free_shipping_threshold_local'];
        return ($free > 0 && (float)$country['shipping_flat_local'] > 0) ? $free : null;
    }
    if (pricing_country_uses_env_shipping($country)) return free_shipping_threshold();
    return null;
}

/* "Free shipping on orders of $100.00 or more": the one line every page prints, '' when the country has none. The amount
   is measured on what the shopper pays for the products after every saving and code, before delivery and tax; the bag,
   the drawer and checkout all take that figure from cart_compute() (go-live audit 2026-11-12, #100). */
function free_shipping_line(?array $country = null): string
{
    $country = $country ?: country_current();
    if (function_exists('shipping_always_free') && shipping_always_free((string)($country['country_code'] ?? ''))) return 'Free shipping on every order';
    $over = pricing_free_shipping_threshold($country);
    if ($over === null || $over <= 0) return '';
    return 'Free shipping on orders of '.money_in((float)$over, (string)$country['currency']).' or more';
}

/* The bag's free-shipping bar from cart_compute()'s own figures, so the message and the delivery charge can never
   disagree: ['over'=>the order value that ships free, 'short'=>what is still missing, 'pct'=>0-100, 'free'=>bool].
   null when this bag has no free-shipping level. */
function free_shipping_progress(array $t): ?array
{
    $over = (float)($t['free_shipping_over'] ?? 0);
    if ($over <= 0 || empty($t['items'])) return null;
    $paid = (float)($t['products_total'] ?? 0);
    $free = $paid >= $over || (float)($t['shipping'] ?? 0) <= 0;
    return ['over' => $over, 'short' => $free ? 0.0 : round($over - $paid, 2), 'pct' => $free ? 100 : max(0, min(99, (int)floor($paid / $over * 100))), 'free' => $free];
}

/* VAT percent added to the discounted product total (never to shipping). */
function pricing_vat_rate(array $country): float
{
    return max(0.0, min(100.0, (float)($country['vat_rate'] ?? 0)));
}

/* The frozen pricing context for an order: currency, country, both rates and the channel.
   Cart orders carry it on every line (cart_compute); explicit values win; an order built
   from plain dollar catalogue prices (no context) is a US-dollar order at par. */
function pricing_order_context(array $order): array
{
    $items = is_array($order['items'] ?? null) ? array_values($order['items']) : [];
    $first = is_array($items[0] ?? null) ? $items[0] : [];
    $code = strtoupper(trim((string)($order['country_code'] ?? ($first['country_code'] ?? ''))));
    $currency = strtoupper(trim((string)($order['currency'] ?? ($first['currency'] ?? ''))));
    $country = $code !== '' ? country_get($code) : null;
    if ($currency === '') $currency = $country ? strtoupper((string)$country['currency']) : 'USD';
    if (!$country) {
        foreach (countries_all() as $row) {
            if (strtoupper((string)$row['currency']) === $currency && ($currency !== 'USD' || abs((float)$row['sales_rate'] - 1.0) < 0.00001)) { $country = $row; break; }
        }
    }
    if (!$country && $currency === 'USD') $country = country_fallback();
    if (!$country) throw new RuntimeException('pricing_country_unknown');
    if ($code === '') $code = strtoupper((string)$country['country_code']);
    $salesRate = (float)($order['sales_rate'] ?? ($first['sales_rate'] ?? $country['sales_rate']));
    $commissionRate = (float)($order['commission_rate'] ?? ($first['commission_rate'] ?? $country['commission_rate']));
    $channel = (string)($order['price_channel'] ?? '');
    if ($channel === '') {
        foreach ($items as $item) if (is_array($item) && empty($item['sub']) && !empty($item['price_channel'])) { $channel = (string)$item['price_channel']; break; }
    }
    if ($channel === '' && !empty($first['price_channel'])) $channel = (string)$first['price_channel'];
    if ($channel === '') $channel = 'retail';
    if (!preg_match('/^[A-Z]{2}$/', $code) || !preg_match('/^[A-Z]{3}$/', $currency)) throw new RuntimeException('pricing_context_invalid');
    if ($salesRate <= 0 || $commissionRate <= 0) throw new RuntimeException('pricing_rate_invalid');
    if (!in_array($channel, pricing_channels(), true)) throw new RuntimeException('pricing_channel_invalid');
    return ['country_code' => $code, 'currency' => $currency, 'sales_rate' => $salesRate, 'commission_rate' => $commissionRate, 'price_channel' => $channel];
}

/* ---------- referral links and retail-customer ownership ---------- */

function pricing_clean_member_id(string $candidate): string
{
    return substr(preg_replace('/[^A-Za-z0-9_.-]/', '', $candidate), 0, 110);
}

/* An active Brand Partner's member ID exactly as stored, or null. */
function pricing_member_lookup(string $candidate): ?string
{
    $candidate = pricing_clean_member_id($candidate);
    $db = function_exists('db') ? db() : null;
    if ($candidate === '' || !$db) return null;
    $stmt = $db->prepare("SELECT legacy_distributor_id FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' AND status='active' LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('s', $candidate);
    if (!$stmt->execute()) return null;
    $row = $stmt->get_result()->fetch_assoc();
    return $row ? (string)$row['legacy_distributor_id'] : null;
}

/* Remember a referral in the session. The first valid referral of the session is kept. */
function customer_sponsor_capture(string $candidate): bool
{
    $memberId = pricing_member_lookup($candidate);
    if ($memberId === null) return false;
    if (empty($_SESSION['m_sponsor_ref'])) {
        $_SESSION['m_sponsor_ref'] = $memberId;
        $_SESSION['m_sponsor_ref_at'] = time();
    }
    return true;
}

function customer_sponsor_session(): string
{
    return pricing_clean_member_id((string)($_SESSION['m_sponsor_ref'] ?? ''));
}

/* True when the email or user ID belongs to a Brand Partner (a partner is never a retail customer). */
function pricing_identity_is_partner(string $email, string $userId = ''): bool
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return false;
    $email = strtolower(trim($email));
    $userId = pricing_clean_member_id($userId);
    $stmt = $db->prepare("SELECT 1 FROM m_people WHERE account_kind='distributor' AND ((canonical_email<>'' AND canonical_email=?) OR (?<>'' AND legacy_distributor_id=?)) LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('sss', $email, $userId, $userId);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

/* Record the session referral as this customer's owner (first touch: never overwritten). */
/* How long a referral that has not led to a paid order keeps the customer (days). */
if (!defined('CUSTOMER_SPONSOR_WINDOW_DAYS')) define('CUSTOMER_SPONSOR_WINDOW_DAYS', 30);

function customer_sponsor_attach(string $email, string $userId = ''): void
{
    $email = strtolower(trim($email));
    $userId = pricing_clean_member_id($userId);
    $sponsor = customer_sponsor_session();
    $db = function_exists('db') ? db() : null;
    if ($sponsor === '' || !$db || !filter_var($email, FILTER_VALIDATE_EMAIL)) return;
    if (strcasecmp($sponsor, $userId) === 0 || pricing_identity_is_partner($email, $userId)) return;
    if (pricing_member_lookup($sponsor) === null) return;
    /* First touch per account too: an account that already has an owner keeps it. */
    if ($userId !== '' && ($existing = customer_sponsor_record('', $userId)) && strcasecmp((string)$existing['email'], $email) !== 0) return;
    /* An email typed at checkout or on sign-up is not proof that the person behind it was referred: anyone can type
       anyone's address. A claim that never led to a paid order lapses after the referral window, and the next referral
       takes it (security review 2026-12-03). The assignments run in order, so first_touch_at is reset last. */
    $stmt = $db->prepare("INSERT INTO m_customer_sponsors (email,user_id,sponsor_member_id,source) VALUES (?,?,?,'referral_link')
        ON DUPLICATE KEY UPDATE
          sponsor_member_id=IF(locked_at IS NULL AND first_touch_at < NOW() - INTERVAL ".CUSTOMER_SPONSOR_WINDOW_DAYS." DAY, VALUES(sponsor_member_id), sponsor_member_id),
          user_id=IF(user_id='',VALUES(user_id),user_id),
          first_touch_at=IF(locked_at IS NULL AND first_touch_at < NOW() - INTERVAL ".CUSTOMER_SPONSOR_WINDOW_DAYS." DAY, NOW(), first_touch_at)");
    if (!$stmt) return;
    $stmt->bind_param('sss', $email, $userId, $sponsor);
    $stmt->execute();
}

/* Lock ownership at the customer's first paid order credited to the owner. */
function customer_sponsor_lock(mysqli $db, string $email, string $orderRef): void
{
    $email = strtolower(trim($email));
    $stmt = $db->prepare('UPDATE m_customer_sponsors SET locked_at=NOW(),locked_order_ref=? WHERE email=? AND locked_at IS NULL');
    if (!$stmt) throw new RuntimeException('customer_sponsor_lock_prepare');
    $stmt->bind_param('ss', $orderRef, $email);
    if (!$stmt->execute()) throw new RuntimeException('customer_sponsor_lock_failed');
}

function customer_sponsor_record(string $email, string $userId = ''): ?array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return null;
    $email = strtolower(trim($email));
    $userId = pricing_clean_member_id($userId);
    /* A signed-in customer is found by account first, so a different email cannot move them to another owner. */
    if ($userId !== '') {
        $stmt = $db->prepare('SELECT * FROM m_customer_sponsors WHERE user_id=? AND (locked_at IS NOT NULL OR first_touch_at >= NOW() - INTERVAL '.CUSTOMER_SPONSOR_WINDOW_DAYS.' DAY) ORDER BY id LIMIT 1');   /* a lapsed, never-paid claim is no owner */
        if ($stmt) {
            $stmt->bind_param('s', $userId);
            if ($stmt->execute() && ($row = $stmt->get_result()->fetch_assoc())) return $row;
        }
    }
    if ($email !== '') {
        $stmt = $db->prepare('SELECT * FROM m_customer_sponsors WHERE email=? AND (locked_at IS NOT NULL OR first_touch_at >= NOW() - INTERVAL '.CUSTOMER_SPONSOR_WINDOW_DAYS.' DAY) LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $email);
            if ($stmt->execute() && ($row = $stmt->get_result()->fetch_assoc())) return $row;
        }
    }
    return null;
}

/* The Brand Partner who owns this retail customer: the recorded owner, else this session's
   referral. Null for a partner's own purchases and when nobody referred the customer. */
function customer_sponsor_for(string $email, string $userId = ''): ?string
{
    $email = strtolower(trim($email));
    $userId = pricing_clean_member_id($userId);
    $row = customer_sponsor_record($email, $userId);
    if ($row) {
        $sponsor = (string)$row['sponsor_member_id'];
        if (strcasecmp($sponsor, $userId) === 0) return null;
        if ($row['locked_at'] === null && ($db = db())) {
            /* A paid order credited to the owner locks the ownership, even one finalised
               outside this request (a payment webhook or an operator applying a payment). */
            $stmt = $db->prepare("SELECT ref FROM m_orders WHERE LOWER(email)=? AND compensation_sponsor_id=? AND (payment_status IN ('captured','paid') OR status IN ('paid','processing','shipped','out_for_delivery','delivered')) ORDER BY id LIMIT 1");
            if ($stmt) {
                $owner = (string)$row['email'];
                $stmt->bind_param('ss', $owner, $sponsor);
                if ($stmt->execute() && ($paid = $stmt->get_result()->fetch_assoc())) {
                    try { customer_sponsor_lock($db, $owner, (string)$paid['ref']); } catch (Throwable $error) { /* the next lookup retries */ }
                }
            }
        }
        return $sponsor;
    }
    $sponsor = customer_sponsor_session();
    if ($sponsor === '' || strcasecmp($sponsor, $userId) === 0) return null;
    if ($email !== '' && pricing_identity_is_partner($email, $userId)) return null;
    return pricing_member_lookup($sponsor);
}

/* The referral link a Brand Partner shares. */
function pricing_referral_link(string $memberId): string
{
    $base = function_exists('canonical_base_url') ? canonical_base_url() : '';
    return $base.'/m/r.php?u='.rawurlencode(pricing_clean_member_id($memberId));
}

/* ---------- admin writes (validated, audited) ---------- */

/* Save the Pricing page. Every change goes through setting_save() (audited with the reason). */
function pricing_settings_save(mysqli $db, array $input, string $operator, string $reason): array
{
    $operator = trim($operator);
    $reason = trim($reason);
    if ($operator === '') return ['ok' => false, 'message' => 'A named operator is required to change prices.'];
    if (strlen($reason) < 3) return ['ok' => false, 'message' => 'Give a reason for the change (at least 3 characters).'];
    $values = [];
    foreach (pricing_percent_settings() as $key => $meta) {
        $raw = trim((string)($input[$key] ?? ''));
        /* The customer Smartship percent is the owner's own choice: while it has never been saved, a blank field is
           accepted and nothing is saved for it (saving the page for another reason must not set it from the default).
           Once saved, it is required like the others. */
        if ($raw === '' && $meta['channel'] === 'customer_smartship' && !pricing_discount_saved('customer_smartship')) continue;
        if ($raw === '' || !is_numeric($raw)) return ['ok' => false, 'message' => $meta['label'].' must be a number.'];
        $value = round((float)$raw, 2);
        if ($value < 0 || $value > 50) return ['ok' => false, 'message' => $meta['label'].' must be between 0 and 50 percent.'];
        $values[$key] = $value;
    }
    $values['pricing.retail_member_price_allowed'] = !empty($input['pricing.retail_member_price_allowed']);
    /* the Reward Plan's lowest bottle price and the retail-offers switch (plan_shop.php), when the caller sends them */
    [$planValues, $planProblem] = plan_shop_settings_input($input);
    if ($planProblem !== '') return ['ok' => false, 'message' => $planProblem.' Nothing was saved.'];
    $values += $planValues;
    /* The countries where the customer Smartship saving applies: changed only when the caller sends the list (the Pricing
       page always does, an empty list included). Every code must be an enabled country. */
    if (array_key_exists('pricing.customer_smartship_countries', $input)) {
        $raw = $input['pricing.customer_smartship_countries'];
        if (!is_array($raw)) return ['ok' => false, 'message' => 'Choose the countries for the customer Smartship saving from the list.'];
        $enabled = function_exists('countries_all') ? countries_all(true) : [];
        $codes = [];
        foreach ($raw as $code) {
            $code = strtoupper(trim((string)$code));
            if ($code === '') continue;
            if (!preg_match('/^[A-Z]{2}$/', $code) || !isset($enabled[$code])) return ['ok' => false, 'message' => 'The customer Smartship saving can only apply in an enabled country. '.$code.' is not one. Nothing was saved.'];
            $codes[$code] = true;
        }
        $codes = array_keys($codes);
        sort($codes, SORT_STRING);
        $values['pricing.customer_smartship_countries'] = $codes;
    }
    /* A value is a change when it differs from what is stored; a default never saved before
       is written the first time the owner confirms it, so the audit shows who set it. */
    $stored = settings_all(true);
    $changed = [];
    foreach ($values as $key => $value) {
        if (!array_key_exists($key, $stored) || json_encode($stored[$key]) !== json_encode($value)) $changed[$key] = $value;
    }
    if (!$changed) return ['ok' => true, 'message' => 'No changes to save.', 'changed' => []];
    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not start the change.'];
    try {
        foreach ($changed as $key => $value) setting_save($db, $key, $value, $operator, $reason);
        if (!$db->commit()) throw new RuntimeException('pricing_settings_commit_failed');
    } catch (Throwable $error) {
        @$db->rollback();
        settings_all(true);
        return ['ok' => false, 'message' => 'The prices could not be saved. Nothing was changed.'];
    }
    settings_all(true);
    return ['ok' => true, 'message' => 'Pricing saved.', 'changed' => array_keys($changed)];
}

/* Add or edit a country. Any change needs a reason and writes m_country_rate_history with
   the rates now in force, the previous rates and every changed field. */
/*
 * A country's commission rate turns Brand Partner points into money they can spend or be paid. Where the program runs
 * (or is being switched on), a change to it waits for a second finance or admin person: one admin alone could otherwise
 * raise it, let a partner pay for goods with the inflated balance and set it back (security review 2026-12-03). The
 * request is kept in the setting pricing.pending_commission.<cc>; pricing_commission_rate_decide() applies or drops it.
 */
function pricing_commission_rate_pending(string $code): ?array
{
    $value = function_exists('setting') ? setting('pricing.pending_commission.'.strtolower($code), null) : null;
    return is_array($value) && isset($value['rate'], $value['by']) ? $value : null;
}

function pricing_commission_rate_decide(mysqli $db, string $code, string $operator, bool $approve): array
{
    $code = strtoupper(trim($code));
    $pending = pricing_commission_rate_pending($code);
    if (!$pending) return ['ok' => false, 'message' => 'No commission rate change is waiting for '.$code.'.'];
    if (trim($operator) === '' || strcasecmp(trim($operator), (string)$pending['by']) === 0) {
        return ['ok' => false, 'message' => 'A different finance or admin person must decide a commission rate change.'];
    }
    if ($approve) {
        $row = countries_all(false, true)[$code] ?? null;
        if (!$row) return ['ok' => false, 'message' => 'Country '.$code.' was not found.'];
        $input = ['country_code' => $code, 'commission_rate' => (string)$pending['rate']];
        foreach (['name', 'currency', 'currency_symbol', 'sales_rate', 'payout_minimum_local', 'shipping_flat_local', 'free_shipping_threshold_local', 'vat_rate', 'sort_order'] as $field) $input[$field] = (string)($row[$field] ?? '');
        if ((int)($row['enabled'] ?? 0) === 1) $input['enabled'] = '1';
        if ((int)($row['brand_partner_program'] ?? 0) === 1) $input['brand_partner_program'] = '1';
        if (strtoupper((string)setting('default_country', 'US')) === $code) $input['is_default'] = '1';
        $result = pricing_country_save($db, $input, $operator, substr('Approved the commission rate '.$pending['by'].' asked for: '.(string)($pending['reason'] ?? ''), 0, 255), false, true);
        if (empty($result['ok'])) return $result;
    }
    setting_save($db, 'pricing.pending_commission.'.strtolower($code), '', $operator, ($approve ? 'Approved' : 'Rejected').' the commission rate change '.$pending['by'].' asked for');
    return ['ok' => true, 'message' => $approve ? 'Commission rate for '.$code.' is now '.$pending['rate'].'.' : 'The commission rate change for '.$code.' was rejected. Nothing changed.'];
}

function pricing_country_save(mysqli $db, array $input, string $operator, string $reason, bool $isNew, bool $commissionApproved = false): array
{
    $operator = trim($operator);
    $reason = trim($reason);
    $code = strtoupper(trim((string)($input['country_code'] ?? '')));
    if ($operator === '') return ['ok' => false, 'message' => 'A named operator is required to change a country.'];
    if (!preg_match('/^[A-Z]{2}$/', $code)) return ['ok' => false, 'message' => 'Country code must be two letters (ISO 3166), for example NG.'];
    $name = trim((string)($input['name'] ?? ''));
    $currency = strtoupper(trim((string)($input['currency'] ?? '')));
    $symbol = trim((string)($input['currency_symbol'] ?? ''));
    if ($name === '' || mb_strlen($name) > 80) return ['ok' => false, 'message' => 'Country name is required (up to 80 characters).'];
    if (!preg_match('/^[A-Z]{3}$/', $currency)) return ['ok' => false, 'message' => 'Currency must be a three-letter code, for example NGN.'];
    if (mb_strlen($symbol) > 8) return ['ok' => false, 'message' => 'Currency symbol can be at most 8 characters.'];
    $numbers = [
        'sales_rate' => ['Sales rate', 0.0001, 1000000],
        'commission_rate' => ['Commission rate', 0.0001, 1000000],
        'payout_minimum_local' => ['Payout minimum', 0, 1000000000],
        'shipping_flat_local' => ['Flat shipping', 0, 1000000000],
        'free_shipping_threshold_local' => ['Free-shipping threshold', 0, 1000000000],
        'vat_rate' => ['VAT', 0, 100],
    ];
    $values = ['name' => $name, 'currency' => $currency, 'currency_symbol' => $symbol];
    foreach ($numbers as $field => [$label, $min, $max]) {
        $raw = trim((string)($input[$field] ?? ''));
        if ($raw === '' || !is_numeric($raw)) return ['ok' => false, 'message' => $label.' must be a number.'];
        $value = (float)$raw;
        if ($value < $min || $value > $max) return ['ok' => false, 'message' => $label.' must be between '.$min.' and '.number_format((float)$max, 0, '.', ',').'.'];
        $values[$field] = $value;
    }
    $values['enabled'] = !empty($input['enabled']) ? 1 : 0;
    $values['brand_partner_program'] = !empty($input['brand_partner_program']) ? 1 : 0;
    /* A country listed from the world list carries placeholder rates of 1 and 1. Approving it like that
       would sell at $1 = 1 unit of local currency, so the rates must be set first (a US-dollar
       currency legitimately stays at 1). */
    if ($values['enabled'] === 1 && $currency !== 'USD' && abs($values['sales_rate'] - 1.0) < 0.00005 && abs($values['commission_rate'] - 1.0) < 0.00005) {
        return ['ok' => false, 'message' => 'Set the sales rate and the commission rate for '.$name.' before approving it. 1 and 1 are placeholders. For example Nigeria sells at 1500 and pays commission at 1000.'];
    }
    $values['sort_order'] = max(0, min(100000, (int)($input['sort_order'] ?? 100)));
    $makeDefault = !empty($input['is_default']);
    $currentDefault = strtoupper((string)setting('default_country', 'US'));
    if ($makeDefault && $values['enabled'] !== 1) return ['ok' => false, 'message' => 'The default country must be enabled.'];
    if (!$makeDefault && $currentDefault === $code && $values['enabled'] !== 1) return ['ok' => false, 'message' => 'This is the default country. Choose another default before disabling it.'];
    if (strlen($reason) < 3) return ['ok' => false, 'message' => 'Give a reason for the change (at least 3 characters).'];

    if (!$db->begin_transaction()) return ['ok' => false, 'message' => 'Could not start the change.'];
    try {
        $lock = $db->prepare('SELECT * FROM m_countries WHERE country_code=? LIMIT 1 FOR UPDATE');
        if (!$lock) throw new RuntimeException('country_lock_prepare');
        $lock->bind_param('s', $code);
        if (!$lock->execute()) throw new RuntimeException('country_lock_failed');
        $existing = $lock->get_result()->fetch_assoc();
        if ($isNew && $existing) throw new DomainException('A country with code '.$code.' already exists. Edit it instead.');
        if (!$isNew && !$existing) throw new DomainException('Country '.$code.' was not found.');
        /* a new commission rate where the program runs waits for a second person; everything else saves now */
        $pendingCommission = null;
        if ($existing && !$commissionApproved && abs((float)$existing['commission_rate'] - $values['commission_rate']) >= 0.00005
            && ((int)($existing['brand_partner_program'] ?? 0) === 1 || $values['brand_partner_program'] === 1)) {
            $pendingCommission = $values['commission_rate'];
            $values['commission_rate'] = (float)$existing['commission_rate'];
        }

        $changes = [];
        foreach ($values as $field => $value) {
            $old = $existing[$field] ?? null;
            $same = $old !== null && (is_float($value) ? abs((float)$old - $value) < 0.00005 : (string)$old === (string)$value);
            if (!$same) $changes[$field] = ['old' => $old, 'new' => $value];
        }
        $defaultChanged = $makeDefault && $currentDefault !== $code;
        if ($defaultChanged) $changes['default_country'] = ['old' => $currentDefault, 'new' => $code];
        if ($pendingCommission !== null) {
            setting_save($db, 'pricing.pending_commission.'.strtolower($code), ['rate' => $pendingCommission, 'by' => $operator, 'at' => date('Y-m-d H:i:s'), 'reason' => substr($reason, 0, 200)], $operator, 'Commission rate change requested: '.substr($reason, 0, 200));
            if (!$changes) {
                if (!$db->commit()) throw new RuntimeException('country_commit_failed');
                settings_all(true);
                return ['ok' => true, 'message' => 'The new commission rate for '.$code.' waits for a second finance or admin person to approve it.', 'changes' => ['commission_rate_pending' => $pendingCommission]];
            }
        }
        if (!$changes) { $db->rollback(); return ['ok' => true, 'message' => 'No changes to save.', 'changes' => []]; }

        if ($existing) {
            $update = $db->prepare('UPDATE m_countries SET name=?,currency=?,currency_symbol=?,sales_rate=?,commission_rate=?,payout_minimum_local=?,
                shipping_flat_local=?,free_shipping_threshold_local=?,vat_rate=?,enabled=?,brand_partner_program=?,sort_order=?,updated_by=? WHERE country_code=?');
            if (!$update) throw new RuntimeException('country_update_prepare');
            $update->bind_param('sssddddddiiiss', $values['name'], $values['currency'], $values['currency_symbol'], $values['sales_rate'], $values['commission_rate'],
                $values['payout_minimum_local'], $values['shipping_flat_local'], $values['free_shipping_threshold_local'], $values['vat_rate'],
                $values['enabled'], $values['brand_partner_program'], $values['sort_order'], $operator, $code);
            if (!$update->execute()) throw new RuntimeException('country_update_failed');
        } else {
            $insert = $db->prepare('INSERT INTO m_countries (country_code,name,currency,currency_symbol,sales_rate,commission_rate,payout_minimum_local,
                shipping_flat_local,free_shipping_threshold_local,vat_rate,enabled,brand_partner_program,sort_order,updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            if (!$insert) throw new RuntimeException('country_insert_prepare');
            $insert->bind_param('ssssddddddiiis', $code, $values['name'], $values['currency'], $values['currency_symbol'], $values['sales_rate'], $values['commission_rate'],
                $values['payout_minimum_local'], $values['shipping_flat_local'], $values['free_shipping_threshold_local'], $values['vat_rate'],
                $values['enabled'], $values['brand_partner_program'], $values['sort_order'], $operator);
            if (!$insert->execute()) throw new RuntimeException('country_insert_failed');
        }

        $json = json_encode($changes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) throw new RuntimeException('country_changes_encode');
        $oldSales = $existing ? (float)$existing['sales_rate'] : null;
        $oldCommission = $existing ? (float)$existing['commission_rate'] : null;
        $history = $db->prepare('INSERT INTO m_country_rate_history (country_code,sales_rate,commission_rate,old_sales_rate,old_commission_rate,changes_json,changed_by,reason) VALUES (?,?,?,?,?,?,?,?)');
        if (!$history) throw new RuntimeException('country_history_prepare');
        $shortReason = substr($reason, 0, 255);
        $history->bind_param('sddddsss', $code, $values['sales_rate'], $values['commission_rate'], $oldSales, $oldCommission, $json, $operator, $shortReason);
        if (!$history->execute()) throw new RuntimeException('country_history_failed');

        if ($defaultChanged) setting_save($db, 'default_country', $code, $operator, $reason);
        if (!$db->commit()) throw new RuntimeException('country_commit_failed');
    } catch (DomainException $error) {
        @$db->rollback();
        return ['ok' => false, 'message' => $error->getMessage()];
    } catch (Throwable $error) {
        @$db->rollback();
        settings_all(true);
        return ['ok' => false, 'message' => 'The country could not be saved. Nothing was changed.'];
    }
    countries_all(false, true);
    settings_all(true);
    return ['ok' => true, 'message' => ($isNew ? 'Country '.$code.' added.' : 'Country '.$code.' saved.'), 'changes' => $changes];
}

function pricing_country_history(string $code = '', int $limit = 50): array
{
    $db = function_exists('db') ? db() : null;
    if (!$db) return [];
    $limit = max(1, min(500, $limit));
    $rows = [];
    if ($code !== '') {
        $stmt = $db->prepare("SELECT * FROM m_country_rate_history WHERE country_code=? ORDER BY id DESC LIMIT {$limit}");
        if (!$stmt) return [];
        $stmt->bind_param('s', $code);
        if (!$stmt->execute()) return [];
        $result = $stmt->get_result();
    } else {
        $result = @mysqli_query($db, "SELECT * FROM m_country_rate_history ORDER BY id DESC LIMIT {$limit}");
    }
    if ($result) while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
    return $rows;
}

/* ---------- request hooks: country choice and referral links ---------- */

/* ?shop_country=NG (the header selector) and ?ref=<member id> on any page. An order reference
   (UP-XXXXXXXX, used by thank-you and invoice links) is never treated as a referral. */
function pricing_request_hooks(array $query): void
{
    if (isset($query['shop_country']) && is_string($query['shop_country'])) country_set_current($query['shop_country']);
    if (!empty($query['ref']) && is_string($query['ref']) && !preg_match('/^UP-[A-F0-9]{8}$/i', $query['ref'])) customer_sponsor_capture($query['ref']);
}

if (PHP_SAPI !== 'cli') pricing_request_hooks($_GET);
