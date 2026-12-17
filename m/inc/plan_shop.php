<?php
/*
 * The shop rules of the Reward Plan the owner approved on 17 December 2026.
 *
 * They hold only where the Brand Partner program runs (country_mlm() in countries.php: Nigeria today). Everywhere else
 * the shop is the retail shop it has always been, and nothing in this file changes a price, a pack or an offer there.
 *
 *   1. No bottle is sold for less than $30, whatever the price list, the channel or the offer (plan_bottle_floor_usd()).
 *      price_unit(), the packs, cart_compute() and the price forms in Admin all ask here.
 *   2. Every bottle carries 25 points (checked when a product is published), and a discount never lowers them.
 *   3. Mix & save, quantity breaks, percent-off codes, the friend discount and dated bundles are off, unless the owner
 *      switches them on in Admin > Pricing. With them on, rule 1 still stops a bottle at $30 and rule 2 still holds.
 *   4. A pack can be sold in the program countries only, outside them only, or everywhere, and can be a first pack only
 *      (pack_rule(), set on the pack in Admin > Products). In a program country the packs are for Brand Partners.
 */

/* The lowest price a bottle may be sold for, in US dollars. The owner can raise it in Admin > Pricing, never go below it
   ("The lowest cost we can sell a bottle is $30, no matter what"). */
const PLAN_BOTTLE_FLOOR_USD = 30.0;
const PLAN_BOTTLE_FLOOR_MAX_USD = 500.0;
/* The points every bottle carries. */
const PLAN_BOTTLE_POINTS = 25.0;

/* Whether the Reward Plan's shop rules apply in $country (the visitor's country when null). */
function plan_shop(?array $country = null): bool
{
    $country = $country ?: (function_exists('country_current') ? country_current() : null);
    return function_exists('country_mlm') && country_mlm(strtoupper(trim((string)($country['country_code'] ?? ''))));
}

/* The lowest price of one bottle in $country, in US dollars; 0.0 where there is none (every retail-only country). */
function plan_bottle_floor_usd(?array $country = null): float
{
    if (!plan_shop($country)) return 0.0;
    return round(setting_float('plan.bottle_floor_usd', PLAN_BOTTLE_FLOOR_USD, PLAN_BOTTLE_FLOOR_USD, PLAN_BOTTLE_FLOOR_MAX_USD), 2);
}

/* The same in the country's own currency. Rounded up, so rounding a local price never lands a bottle under the floor. */
function plan_bottle_floor_local(?array $country = null): float
{
    $country = $country ?: country_current();
    $floor = plan_bottle_floor_usd($country);
    if ($floor <= 0) return 0.0;
    $local = round($floor * (float)($country['sales_rate'] ?? 0), 6);
    return strtoupper((string)($country['currency'] ?? '')) === 'USD' ? ceil(round($local * 100, 4)) / 100 : ceil($local);
}

/* The lowest a bag line may come to after its discounts, in the country's currency: every bottle in it at the lowest
   bottle price. 0.0 where there is no lowest price. */
function plan_line_floor_local(array $product, int $qty, ?array $country = null): float
{
    $each = plan_bottle_floor_local($country);
    if ($each <= 0) return 0.0;
    $bottles = product_is_pack($product) ? (int)pack_contents($product)['bottles'] : 1;
    return $each * max(1, $bottles) * max(1, $qty);
}

/* What a percent-off code (or the friend discount) takes off each line of a bag in a program country: the percent of what
   the line costs after its own saving, stopping at the line's lowest price. A dated bundle is already an offer, so
   nothing more comes off it; packs only when $packs. $net and $floor are keyed like $items. */
function plan_line_cuts(array $items, array $net, array $floor, float $pct, bool $packs, int $decimals): array
{
    $cuts = [];
    foreach ($items as $i => $item) {
        $off = !empty($item['is_bundle']) || (!empty($item['is_pack']) && !$packs) ? 0.0 : round($net[$i] * max(0.0, $pct) / 100, $decimals);
        $cuts[$i] = min($off, max(0.0, round($net[$i] - $floor[$i], $decimals)));
    }
    return $cuts;
}

/* Whether the retail offers (Mix & save, quantity breaks, percent-off codes, the friend discount, dated bundles) run in
   $country. Always where the program does not run; where it does, only when the owner has switched them on. The admin
   pages see the offers as they are set, whatever country the operator sits in. */
function retail_offers_on(?array $country = null): bool
{
    if ($country === null && catalog_sees_everything()) return true;
    if (!plan_shop($country)) return true;
    return setting('plan.retail_offers', false) === true;
}

/* ---------- which packs are sold where ---------- */

/* Admin pages and jobs look at the whole catalogue; a visitor sees the packs of the country they shop in. */
function catalog_sees_everything(): bool
{
    return !empty($GLOBALS['upward_catalog_everything']);
}

function catalog_everything(callable $read)
{
    $before = $GLOBALS['upward_catalog_everything'] ?? false;
    $GLOBALS['upward_catalog_everything'] = true;
    try { return $read(); } finally { $GLOBALS['upward_catalog_everything'] = $before; }
}

function pack_rule_places(): array
{
    return ['all' => 'Every country', 'program' => 'Only where the Brand Partner program runs', 'retail' => 'Only where it does not (retail countries)'];
}

/* A pack's own rule, from the setting pack.<id>: where it is sold and whether it is a first pack only (one of them, once,
   as the pack a person joins with). A pack with no rule saved is sold everywhere and can be bought again. */
function pack_rule(array $pack): array
{
    $raw = function_exists('setting') ? setting('pack.'.(int)($pack['product_id'] ?? 0), null) : null;
    $raw = is_array($raw) ? $raw : [];
    $where = (string)($raw['where'] ?? 'all');
    return ['where' => isset(pack_rule_places()[$where]) ? $where : 'all', 'first_only' => !empty($raw['first_only'])];
}

/* Whether this enrollment pack belongs to the shop of $country. A bottle and a retail bundle are not packs in this sense. */
function pack_sold_in(array $pack, ?array $country = null): bool
{
    if (!product_is_enrollment_pack($pack)) return true;
    $where = pack_rule($pack)['where'];
    return $where === 'all' || ($where === 'program') === plan_shop($country);
}

/* Whether a visitor may see and buy this row in the country they shop in: the pack belongs to that country's shop, and
   where the program runs a pack is for a signed-in Brand Partner (it is how a person joins, at the partner price). A
   dated retail bundle is an offer, so it follows the offers switch. */
function catalog_row_for_visitor(array $row): bool
{
    if (!product_is_pack($row) || catalog_sees_everything()) return true;
    if (product_is_bundle($row)) return retail_offers_on();
    if (!pack_sold_in($row)) return false;
    return !plan_shop() || pricing_member_prices();
}

/* The rows an ordinary shopper of $country can buy, whoever asks (the product feeds for Google and Meta name a country, and
   are fetched from anywhere): no partner packs where the program runs, no bundle where the offers are off. */
function products_for_shopper_in(array $country, string $where = ''): array
{
    return array_values(array_filter(catalog_everything(static fn() => products($where)), static function (array $row) use ($country): bool {
        if (!product_is_pack($row)) return true;
        return product_is_bundle($row) ? retail_offers_on($country) : (!plan_shop($country) && pack_sold_in($row, $country));
    }));
}

/* A product list without the first packs the signed-in partner can no longer buy (they have had a pack), so no page, search
   or suggestion offers one. product() still finds it, to say why. Only where the program runs. */
function pack_rows_offered(array $rows): array
{
    if (catalog_sees_everything() || !plan_shop()) return $rows;
    $bought = null;
    return array_values(array_filter($rows, static function (array $row) use (&$bought): bool {
        if (!product_is_enrollment_pack($row) || !pack_rule($row)['first_only']) return true;
        if ($bought === null) { [$email, $memberId] = pack_buyer(); $bought = pack_bought_before($email, $memberId); }
        return !$bought;
    }));
}

/* "1 bottle", "4 bottles". */
function bottles_text(int $count): string
{
    return $count.' bottle'.($count === 1 ? '' : 's');
}

/* A signed-in Brand Partner shopping where the program runs, whose own country does not run it: no packs, and signing in
   or joining again is not the answer. */
function pack_partner_elsewhere(): bool
{
    return plan_shop() && !pricing_member_prices() && pricing_partner_person() !== null;
}

/* The packs of a list that are a first pack only, and the others, by name, smallest first: "Starter Pack and Personal Pack". */
function pack_names_by_rule(array $rows): array
{
    usort($rows, static fn($a, $b) => (float)($a['pack_pv'] ?? 0) <=> (float)($b['pack_pv'] ?? 0));
    $names = ['first' => [], 'repeat' => []];
    foreach ($rows as $row) if (product_is_enrollment_pack($row)) $names[pack_rule($row)['first_only'] ? 'first' : 'repeat'][] = (string)$row['product_name'];
    $join = static function (array $list): string { $last = array_pop($list); return $list ? implode(', ', $list).' and '.$last : (string)$last; };
    return ['first' => $join($names['first']), 'repeat' => $join($names['repeat']), 'first_count' => count($names['first']), 'repeat_count' => count($names['repeat'])];
}

/* An enrollment pack on sale in $country, whatever country the person asking is in (a sponsor, the office, a payment
   link opened abroad), or null. */
function pack_for_country(int $productId, ?array $country): ?array
{
    $pack = catalog_everything(static fn() => product($productId));
    return ($pack && product_is_enrollment_pack($pack) && pack_sold_in($pack, $country)) ? $pack : null;
}

/* ---------- who may buy which pack ---------- */

/* Whether this person has ever bought a pack: here (a paid order that was not fully refunded), or in the old system (the
   plan on their old registration record, kept by the import). */
function pack_bought_before(string $email, string $memberId = ''): bool
{
    /* by member ID when there is one: in the old records several partners can share one email address */
    $here = $memberId !== '' ? pricing_buyer_has_paid_pack('', $memberId) || pack_bought_as_shopper($email, $memberId) : pricing_buyer_has_paid_pack($email);
    return $here || pack_bought_in_old_system($memberId);
}

/* A paid pack on this partner's email from before they had a member ID (a guest order, or an account that is not a Brand
   Partner's). An order that carries another partner's ID is that partner's, even on a shared email address. */
function pack_bought_as_shopper(string $email, string $memberId): bool
{
    $db = function_exists('db') ? db() : null;
    $email = strtolower(trim($email));
    if (!$db || $email === '') return false;
    $stmt = $db->prepare("SELECT DISTINCT o.user_id FROM m_orders o JOIN m_order_items i ON i.order_id=o.id
        WHERE i.is_pack=1 AND o.payment_status IN ('captured','partially_refunded') AND LOWER(o.email)=?");
    if (!$stmt) return false;
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return false;
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $buyer = trim((string)$row['user_id']);
        if ($buyer === '' || $buyer === $memberId) return true;
        $partner = $db->prepare('SELECT 1 FROM m_people WHERE legacy_distributor_id=? LIMIT 1');
        if (!$partner) continue;
        $partner->bind_param('s', $buyer);
        if ($partner->execute() && !$partner->get_result()->fetch_row()) return true;
    }
    return false;
}

function pack_bought_in_old_system(string $memberId): bool
{
    static $cache = [];
    $memberId = trim($memberId);
    if ($memberId === '') return false;
    if (isset($cache[$memberId])) return $cache[$memberId];
    $db = function_exists('db') ? db() : null;
    if (!$db) return false;
    $stmt = @$db->prepare("SELECT 1 FROM m_legacy_record_versions WHERE subject_id=? AND source_table='user_registration'
        AND CAST(JSON_UNQUOTE(JSON_EXTRACT(payload_json,'$.user_plan')) AS UNSIGNED)>0 LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('s', $memberId);
    if (!$stmt->execute()) return false;
    return $cache[$memberId] = (bool)$stmt->get_result()->fetch_row();
}

/* A pack this person has already asked for and may still pay: an unpaid reserved order, or an open card payment. The one
   this browser left open counts too: checkout closes it first (payment_attempt_replace_previous()), and it is still here
   only when Paystack has it in hand. Two first packs must not both be paid. */
function pack_waiting_for_payment(string $email, string $memberId = ''): bool
{
    $db = function_exists('db') ? db() : null;
    $email = strtolower(trim($email));
    if (!$db || ($email === '' && $memberId === '')) return false;
    $stmt = $db->prepare("SELECT 1 FROM m_orders o JOIN m_order_items i ON i.order_id=o.id
        WHERE i.is_pack=1 AND o.status='reserved' AND o.payment_status='unpaid' AND ((?<>'' AND o.user_id=?) OR (?='' AND LOWER(o.email)=?)) LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('ssss', $memberId, $memberId, $memberId, $email);
    if (!$stmt->execute()) return false;
    if ($stmt->get_result()->fetch_row()) return true;
    $open = $db->prepare("SELECT 1 FROM m_payment_intents WHERE status IN ('initiating','awaiting_capture') AND expires_at>NOW()
        AND JSON_CONTAINS(JSON_EXTRACT(cart_snapshot,'$.items[*].is_pack'),'1')
        AND ((?<>'' AND JSON_UNQUOTE(JSON_EXTRACT(customer_snapshot,'$.user_id'))=?) OR (?='' AND LOWER(JSON_UNQUOTE(JSON_EXTRACT(customer_snapshot,'$.email')))=?)) LIMIT 1");
    if (!$open) return false;
    $open->bind_param('ssss', $memberId, $memberId, $memberId, $email);
    if (!$open->execute()) return false;
    return (bool)$open->get_result()->fetch_row();
}

/* Why this person may not buy this pack in $country, in plain words; '' when they may.
     Where the program runs: a first pack (Starter, Personal) only as the pack a person joins with, once; any other pack
     again and again. Everywhere else: one pack per person, as it has always been. */
function pack_refusal(array $pack, ?array $country, string $email, string $memberId = ''): string
{
    if (!product_is_enrollment_pack($pack)) return '';
    $name = (string)($pack['product_name'] ?? 'This pack');
    if (!pack_sold_in($pack, $country)) return $name.' is not sold in this country.';
    if (!plan_shop($country)) return pricing_buyer_has_paid_pack($email, $memberId) ? 'One pack per person: this buyer already has one.' : '';
    if (!pack_rule($pack)['first_only']) return '';
    if (pack_bought_before($email, $memberId)) return $name.' is a first pack only. After the first pack, buy Standard, Premium or single bottles.';
    return '';
}

/* How many of one pack a bag may hold: a first pack one; any other pack as many as a bottle where the program runs; one
   everywhere else. */
function pack_max_quantity(array $pack, ?array $country = null): int
{
    return (plan_shop($country) && !pack_rule($pack)['first_only']) ? 20 : 1;
}

/* Whether two packs may share a bag. Where the program runs, Standard and Premium may, in any number; a first pack stands
   alone. Everywhere else a bag holds one pack. */
function packs_may_share_bag(array $one, array $other, ?array $country = null): bool
{
    return plan_shop($country) && !pack_rule($one)['first_only'] && !pack_rule($other)['first_only'];
}

/* The packs a bag may hold, product id => how many, in the bag's order: whatever was put in the session, only these are
   priced and sold (cart_compute()). $blocked = this buyer already has a pack, which closes the packs of a retail-only
   country; where the program runs each pack answers for itself (pack_refusal()). */
function bag_packs(array $cart, ?array $country, bool $blocked, string $email, string $memberId = ''): array
{
    $kept = []; $rows = [];
    foreach ($cart as $id => $qty) {
        $qty = (int)$qty;
        $pack = $qty > 0 ? product((int)$id) : null;
        if (!$pack || !product_is_enrollment_pack($pack)) continue;
        if (!plan_shop($country)) {
            if ($kept || $blocked) continue;
            $kept[(int)$id] = 1;
            continue;
        }
        if (pack_refusal($pack, $country, $email, $memberId) !== '') continue;
        foreach ($rows as $other) if (!packs_may_share_bag($other, $pack, $country)) continue 2;
        $rows[] = $pack;
        $kept[(int)$id] = min($qty, pack_max_quantity($pack, $country));
    }
    return $kept;
}

/* Why this order may not be placed, by its packs, checked again when the shopper pays: '' when it may. The email and the
   account are the ones on the order. A first pack is also refused while another order with a pack waits for payment, so
   one person cannot pay for two first packs; checkout asks that part ($waiting) once the form is known not to be a
   second copy of itself. */
function pack_order_refusal(array $items, ?array $country, string $email, string $memberId = '', bool $waiting = true): string
{
    if (!plan_shop($country)) return '';
    foreach ($items as $item) {
        if (empty($item['is_pack'])) continue;
        $pack = pack_for_country((int)$item['product_id'], $country);
        if (!$pack) return (string)($item['name'] ?? 'That pack').' is not on sale here today. Take it out of your bag to go on.';
        $refused = pack_refusal($pack, $country, $email, $memberId);
        if ($refused !== '') return $refused;
        if ($waiting && pack_rule($pack)['first_only'] && pack_waiting_for_payment($email, $memberId)) {
            return 'You already have a pack waiting for payment. Finish that payment, or let it lapse, before you order '.(string)$pack['product_name'].'.';
        }
    }
    return '';
}

/* Why a reserved order may no longer be paid: a first pack, when the person has bought a pack since they reserved it. ''
   when it may. Asked as the payment starts, never once the money has arrived. */
function pack_reserved_refusal(array $items, ?array $country, string $email, string $memberId = ''): string
{
    if (!plan_shop($country)) return '';
    foreach ($items as $item) {
        if (empty($item['is_pack'])) continue;
        $pack = pack_for_country((int)$item['product_id'], $country);
        if ($pack && pack_rule($pack)['first_only'] && pack_bought_before($email, $memberId)) {
            return 'You have bought a pack since this order was reserved, and '.(string)$pack['product_name'].' is a first pack only. Nothing is due on this order. Buy Standard, Premium or single bottles instead.';
        }
    }
    return '';
}

/* Whether these order lines hold a first pack, where the program runs. */
function pack_lines_hold_first(array $items, ?array $country): bool
{
    if (!$country || !plan_shop($country)) return false;
    foreach ($items as $item) if (!empty($item['is_pack']) && pack_rule(['product_id' => (int)($item['product_id'] ?? 0)])['first_only']) return true;
    return false;
}

/* Whether a card payment that has just arrived ($intent, a row of m_payment_intents) would give one person a second first
   pack: they have paid for a pack since they opened it, or, when its checkout was closed or had run out, they have another
   one waiting. The money is then kept for a person to refund, and no order is made. A bank transfer asks the same before
   the office applies it. */
function pack_payment_not_first(array $intent): bool
{
    $cart = json_decode((string)($intent['cart_snapshot'] ?? ''), true);
    $customer = json_decode((string)($intent['customer_snapshot'] ?? ''), true);
    if (!is_array($cart) || !is_array($customer)) return false;
    if (!pack_lines_hold_first((array)($cart['items'] ?? []), country_get((string)($cart['country_code'] ?? '')))) return false;
    $email = (string)($customer['email'] ?? ''); $memberId = (string)($customer['user_id'] ?? '');
    if (pack_bought_before($email, $memberId)) return true;
    if ((string)($cart['pays_order_ref'] ?? '') !== '' || (string)($intent['provider'] ?? '') === 'bank_transfer') return false;   /* the waiting order is this one */
    $over = (string)($intent['status'] ?? '') === 'failed';
    if (!$over && ($db = db()) && ($stmt = $db->prepare('SELECT 1 FROM m_payment_intents WHERE intent_ref=? AND expires_at<=NOW()'))) {
        $ref = (string)($intent['intent_ref'] ?? '');
        $stmt->bind_param('s', $ref);
        $over = $stmt->execute() && (bool)$stmt->get_result()->fetch_row();
    }
    return $over && pack_waiting_for_payment($email, $memberId);
}

/* The pack that takes the place of one no longer sold in $country: the pack there with the same points (the 2-bottle
   Starter of before the Reward Plan is today's Personal Pack). null when there is none. */
function pack_replacement(int $productId, ?array $country): ?array
{
    $was = catalog_everything(static fn() => product($productId));
    if (!$was || !product_is_enrollment_pack($was)) return null;
    foreach (catalog_everything(static fn() => products()) as $row) {
        if (product_is_enrollment_pack($row) && pack_sold_in($row, $country) && abs((float)$row['pack_pv'] - (float)$was['pack_pv']) < 0.0001) return $row;
    }
    return null;
}

/* Who is buying, for the pack rules: [email, member ID] of the signed-in partner, else of the signed-in account. */
function pack_buyer(): array
{
    $partner = pricing_partner_person();
    $user = function_exists('current_user') ? current_user() : null;
    return [(string)($partner['canonical_email'] ?? ($user['email'] ?? '')), (string)($partner['legacy_distributor_id'] ?? ($user['user_id'] ?? ''))];
}

/* Why the signed-in buyer may not put this pack in their bag, '' when they may. Only where the Reward Plan's shop rules
   hold; the bag of a retail-only country works as it always has. */
function pack_bag_refusal(array $pack): string
{
    if (!plan_shop()) return '';
    [$email, $memberId] = pack_buyer();
    return pack_refusal($pack, country_current(), $email, $memberId);
}

/* The line the bag shows once when a pack was not added, or is no longer one this buyer may have. */
function pack_bag_note(array $cart): string
{
    $note = (string)($_SESSION['pack_refused'] ?? '');
    unset($_SESSION['pack_refused']);
    if ($note === '') foreach (array_keys($cart) as $id) if (($note = pack_hidden_note((int)$id)) !== '') break;
    return $note;
}

/* Why this pack is not in the bag or on the page of the person asking, in plain words: it is sold elsewhere, they are not
   signed in as a Brand Partner, or it is a first pack they can no longer buy. '' for anything else, and everywhere the
   program does not run. */
function pack_hidden_note(int $productId): string
{
    if (!plan_shop()) return '';
    $pack = catalog_everything(static fn() => product($productId));
    if (!$pack || !product_is_enrollment_pack($pack)) return '';
    if (pack_sold_in($pack, country_current()) && !pricing_member_prices()) {
        if (pack_partner_elsewhere()) return (string)$pack['product_name'].' is for Brand Partners whose own country runs the program. Yours does not run it yet.';
        return (string)$pack['product_name'].' is for Brand Partners. Sign in to your Business Center to buy it.';
    }
    return pack_bag_refusal($pack);
}

/* ---------- 25 points a bottle ---------- */

/* What is wrong with a product's points under the Reward Plan, '' when nothing is: every bottle carries 25, and a pack 25
   for each bottle in it. Asked before a product is published, while the program runs in any open country. A pack sold only
   in retail countries keeps its own figure. $where = the place a pack is about to be given, before it is saved. */
function plan_points_problem(array $row, ?string $where = null): string
{
    $runs = false;
    foreach (countries_all(true) as $country) $runs = $runs || plan_shop($country);
    if (!$runs || (product_is_pack($row) && !product_is_enrollment_pack($row))) return '';
    $points = rtrim(rtrim(number_format(PLAN_BOTTLE_POINTS, 2), '0'), '.');
    if (!product_is_pack($row)) {
        return abs((float)($row['bv'] ?? 0) - PLAN_BOTTLE_POINTS) < 0.0001 && abs((float)($row['points'] ?? 0) - PLAN_BOTTLE_POINTS) < 0.0001
            ? '' : 'Every bottle carries '.$points.' points in the Reward Plan: set PV and BV to '.$points.', save, then publish.';
    }
    if (($where ?? pack_rule($row)['where']) === 'retail') return '';
    $bottles = (int)pack_contents($row)['bottles'];
    $due = PLAN_BOTTLE_POINTS * $bottles;
    return $bottles < 1 || abs((float)($row['pack_pv'] ?? 0) - $due) < 0.0001
        ? '' : 'A pack of '.$bottles.' bottle'.($bottles === 1 ? '' : 's').' carries '.number_format($due, 0).' points in the Reward Plan ('.$points.' a bottle): set its pack PV to '.number_format($due, 0).' first.';
}

/* Put a pack in a bag (product id => quantity): the packs that cannot stay beside it are taken out, and it goes in at the
   quantity asked for, up to what one bag may hold. Returns the bag. */
function pack_into_bag(array $cart, array $pack, int $qty): array
{
    $id = (int)$pack['product_id'];
    foreach (array_keys($cart) as $other) {
        if ((int)$other === $id) continue;
        $row = product((int)$other);
        if ($row && product_is_enrollment_pack($row) && !packs_may_share_bag($pack, $row)) unset($cart[$other]);
    }
    $max = pack_max_quantity($pack);
    $cart[$id] = $max === 1 ? 1 : min($max, (int)($cart[$id] ?? 0) + max(1, $qty));
    return $cart;
}

/* ---------- the settings page ---------- */

/* Read and check the two plan settings of Admin > Pricing. Returns [values, problem]. */
function plan_shop_settings_input(array $input): array
{
    $values = [];
    if (array_key_exists('plan.bottle_floor_usd', $input)) {
        $raw = trim((string)$input['plan.bottle_floor_usd']);
        if ($raw === '' || !is_numeric($raw)) return [[], 'The lowest price of a bottle must be a number.'];
        $value = round((float)$raw, 2);
        if ($value < PLAN_BOTTLE_FLOOR_USD || $value > PLAN_BOTTLE_FLOOR_MAX_USD) {
            return [[], 'The lowest price of a bottle can be raised, but never set below $'.number_format(PLAN_BOTTLE_FLOOR_USD, 2).' (or above $'.number_format(PLAN_BOTTLE_FLOOR_MAX_USD, 0).').'];
        }
        $values['plan.bottle_floor_usd'] = $value;
    }
    if (array_key_exists('plan.retail_offers', $input)) $values['plan.retail_offers'] = !empty($input['plan.retail_offers']);
    return [$values, ''];
}
