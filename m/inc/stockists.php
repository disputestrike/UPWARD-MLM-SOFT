<?php
declare(strict_types=1);

/*
 * The stockist programme (the original software's franchise panel).
 *
 * A stockist is a Brand Partner approved to hold stock in a city:
 *   - buys stock from the company at the member price in their country's currency, paid by bank
 *     transfer or Paystack; finance records the payment and a DIFFERENT operator fulfils it, which
 *     moves company stock to the stockist in one transaction;
 *   - hands each paid order routed to them (m_orders.fulfillment_location = 'stockist:<id>') to its
 *     named buyer against a 6-digit code the buyer receives by SMS and email. The code is stored
 *     hashed, expires (setting stockist.handover_code_minutes) and allows 5 attempts. A confirmed
 *     handover takes the stock from the stockist, sets m_orders.fulfillment_stockist_id to the
 *     stockist's Brand Partner member ID (the weekly engine pays the delivery fee to that ID) and
 *     writes an m_fulfillment_actions row with action_type 'handover';
 *   - sells over the counter, moves stock to another stockist with admin approval and writes off
 *     damaged stock with a reason.
 * Stockist stock never goes below zero: every change locks the inventory row, and the table has a
 * CHECK constraint as a second guard.
 *
 * Interface for other packages: stockist_pickup_options(string $countryCode).
 * Optional providers (used when installed): price_unit() (PRICING), stock_movement_record_tx()
 * (REPORTS-STOCK), bank_transfer_instructions()/bank_account_for() and Paystack (PAYMENTS),
 * sms_send() (FIXES).
 */

const STOCKIST_HANDOVER_MAX_ATTEMPTS = 5;
const STOCKIST_HANDOVER_MAX_ISSUES = 5;
const STOCKIST_LINE_MAX_QTY = 10000;
const STOCKIST_MOVEMENT_REASONS = ['purchase', 'handover', 'sale', 'transfer_in', 'transfer_out', 'damage', 'adjust'];

/* ---- Settings and small helpers ---------------------------------------------------------- */

/* Checkout pickup and stock purchase requests stay off until an admin switches them on. */
function stockist_enabled(): bool
{
    $value = function_exists('setting') ? setting('stockist.enabled', false) : false;
    return $value === true || $value === 1 || $value === '1';
}

function stockist_handover_minutes(): int
{
    $value = function_exists('setting') ? setting('stockist.handover_code_minutes', 60) : 60;
    return is_numeric($value) ? max(5, min(10080, (int)$value)) : 60;
}

function stockist_ref(string $prefix): string
{
    return $prefix.'-'.strtoupper(bin2hex(random_bytes(6)));
}

/* Internal failures carry a 'stockist_' or 'stock_' code; people see a plain sentence instead. */
function stockist_error_message(Throwable $error, string $fallback = 'The change could not be saved. Nothing was changed.'): string
{
    $message = $error->getMessage();
    if ($message === '' || $error instanceof mysqli_sql_exception || str_starts_with($message, 'stockist_') || str_starts_with($message, 'stock_')) {
        return $fallback;
    }
    return $message;
}

function stockist_rows(mysqli_stmt $stmt): array
{
    if (!$stmt->execute()) throw new RuntimeException('stockist_query_failed');
    $rows = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    return $rows;
}

/* Product quantities from a form: [product_id => qty], positive whole numbers only, sorted by
   product so every multi-line operation locks rows in the same order. */
function stockist_clean_quantities(array $quantities): array
{
    $lines = [];
    foreach ($quantities as $productId => $qty) {
        $productId = (int)$productId;
        $qty = is_int($qty) ? $qty : (ctype_digit(trim((string)$qty)) ? (int)trim((string)$qty) : 0);
        if ($productId <= 0 || $qty <= 0) continue;
        $lines[$productId] = min(STOCKIST_LINE_MAX_QTY, ($lines[$productId] ?? 0) + $qty);
    }
    ksort($lines);
    return $lines;
}

/* ---- Stockist accounts ------------------------------------------------------------------- */

function stockist_get(mysqli $db, string $stockistId, bool $forUpdate = false): ?array
{
    if ($stockistId === '') return null;
    $stmt = $db->prepare('SELECT * FROM m_stockists WHERE stockist_id=? LIMIT 1'.($forUpdate ? ' FOR UPDATE' : ''));
    if (!$stmt) return null;
    $stmt->bind_param('s', $stockistId);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* The Brand Partner's current stockist record (pending, active or suspended), else the latest one. */
function stockist_for_member(mysqli $db, string $memberId): ?array
{
    if ($memberId === '') return null;
    $stmt = $db->prepare("SELECT * FROM m_stockists WHERE member_id=?
        ORDER BY (status IN ('pending','active','suspended')) DESC, created_at DESC, stockist_id DESC LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('s', $memberId);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/* The stockist panel is for a signed-in Business Center partner with an ACTIVE stockist record.
   Returns that record, or null. */
function stockist_panel_stockist(mysqli $db, ?array $person): ?array
{
    if (!$person || (string)($person['account_kind'] ?? '') !== 'distributor' || (string)($person['status'] ?? '') !== 'active') return null;
    $stockist = stockist_for_member($db, (string)($person['legacy_distributor_id'] ?? ''));
    return ($stockist && (string)$stockist['status'] === 'active') ? $stockist : null;
}

function stockist_country(array $stockist): ?array
{
    return function_exists('country_get') ? country_get((string)($stockist['country_code'] ?? '')) : null;
}

function stockist_member_active(mysqli $db, string $memberId): bool
{
    if ($memberId === '') return false;
    $stmt = $db->prepare("SELECT 1 FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' AND status='active' LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('s', $memberId);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

function stockist_apply(mysqli $db, array $person, array $input): array
{
    $memberId = (string)($person['legacy_distributor_id'] ?? '');
    $personRef = substr((string)($person['person_ref'] ?? ''), 0, 40);
    if ($memberId === '' || (string)($person['account_kind'] ?? '') !== 'distributor') return [false, 'Only a signed-in Brand Partner can apply.'];
    $name = substr(trim((string)($input['name'] ?? '')), 0, 190);
    $phone = substr(trim((string)($input['phone'] ?? '')), 0, 60);
    $email = strtolower(substr(trim((string)($input['email'] ?? $person['canonical_email'] ?? '')), 0, 190));
    $address = substr(trim((string)($input['address'] ?? '')), 0, 500);
    $city = substr(trim((string)($input['city'] ?? '')), 0, 120);
    $state = substr(trim((string)($input['state'] ?? '')), 0, 120);
    $countryCode = strtoupper(substr(trim((string)($input['country_code'] ?? '')), 0, 2));
    if (strlen($name) < 2) return [false, 'Enter the name buyers will see for your pickup point.'];
    if (!preg_match('/^[0-9+() .-]{7,60}$/', $phone)) return [false, 'Enter a phone number buyers can call.'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return [false, 'Enter a valid email address.'];
    if (strlen($address) < 5 || strlen($city) < 2) return [false, 'Enter the pickup address and city.'];
    $country = function_exists('country_get') ? country_get($countryCode) : null;
    if (!$country || (int)$country['enabled'] !== 1) return [false, 'Choose a country we sell in.'];

    $open = stockist_for_member($db, $memberId);
    if ($open && in_array((string)$open['status'], ['pending', 'active', 'suspended'], true)) {
        return [false, 'You already have a stockist application or account ('.$open['status'].').'];
    }
    $stockistId = stockist_ref('STK');
    $stmt = $db->prepare("INSERT INTO m_stockists (stockist_id,member_id,person_ref,name,phone,email,address,city,state,country_code,status)
        VALUES (?,?,?,?,?,?,?,?,?,?,'pending')");
    if (!$stmt) return [false, 'Applications are not available right now.'];
    $stmt->bind_param('ssssssssss', $stockistId, $memberId, $personRef, $name, $phone, $email, $address, $city, $state, $countryCode);
    if (!$stmt->execute()) {
        return [false, $stmt->errno === 1062 ? 'You already have a stockist application or account.' : 'Your application could not be saved.'];
    }
    return [true, $stockistId];
}

/* Admin decisions on a stockist account. Rejecting, suspending and closing need a reason. */
function stockist_decide(mysqli $db, string $stockistId, string $action, string $operator, string $note = ''): array
{
    $transitions = [
        'approve' => [['pending'], 'active'],
        'reject' => [['pending'], 'rejected'],
        'suspend' => [['active'], 'suspended'],
        'reactivate' => [['suspended'], 'active'],
        'close' => [['active', 'suspended'], 'closed'],
    ];
    $operator = substr(trim($operator), 0, 110);
    $note = substr(trim($note), 0, 500);
    if (!isset($transitions[$action])) return [false, 'Choose a valid decision.'];
    if ($operator === '') return [false, 'A named operator is required.'];
    if (in_array($action, ['reject', 'suspend', 'close'], true) && strlen($note) < 3) return [false, 'Give a reason for this decision.'];
    [$from, $to] = $transitions[$action];
    if (!$db->begin_transaction()) return [false, 'Could not start the decision.'];
    try {
        $stockist = stockist_get($db, $stockistId, true);
        if (!$stockist) throw new RuntimeException('Stockist not found.');
        if (!in_array((string)$stockist['status'], $from, true)) throw new RuntimeException('This stockist is '.$stockist['status'].'; that decision does not apply.');
        if ($to === 'active') {
            if (!stockist_member_active($db, (string)$stockist['member_id'])) throw new RuntimeException('Brand Partner '.$stockist['member_id'].' is not an active partner.');
            if (!stockist_country($stockist)) throw new RuntimeException('Country '.$stockist['country_code'].' is not set up in Countries & rates.');
        }
        if ($to === 'closed') {
            $stmt = $db->prepare('SELECT COALESCE(SUM(qty),0) FROM m_stockist_inventory WHERE stockist_id=?');
            if (!$stmt) throw new RuntimeException('stockist_inventory_unavailable');
            $stmt->bind_param('s', $stockistId);
            $stmt->execute();
            $units = (int)$stmt->get_result()->fetch_row()[0];
            if ($units > 0) throw new RuntimeException('Transfer or write off the '.$units.' units on hand before closing this stockist.');
            $stmt = $db->prepare("SELECT COUNT(*) FROM m_stockist_purchases WHERE stockist_id=? AND status='paid'");
            if (!$stmt) throw new RuntimeException('stockist_purchases_unavailable');
            $stmt->bind_param('s', $stockistId);
            $stmt->execute();
            if ((int)$stmt->get_result()->fetch_row()[0] > 0) throw new RuntimeException('Fulfill or settle the paid stock purchases before closing this stockist.');
        }
        $update = $db->prepare('UPDATE m_stockists SET status=?,decided_by=?,decided_at=NOW(),decision_note=? WHERE stockist_id=? AND status=?');
        if (!$update) throw new RuntimeException('stockist_update_unavailable');
        $current = (string)$stockist['status'];
        $update->bind_param('sssss', $to, $operator, $note, $stockistId, $current);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('stockist_update_failed');
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
        return [true, 'Stockist is now '.$to.'.'];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error)];
    }
}

function stockist_list(mysqli $db, string $status = '', string $countryCode = ''): array
{
    $sql = 'SELECT s.*,(SELECT COALESCE(SUM(i.qty),0) FROM m_stockist_inventory i WHERE i.stockist_id=s.stockist_id) units FROM m_stockists s WHERE 1=1';
    $types = '';
    $params = [];
    if ($status !== '') { $sql .= ' AND s.status=?'; $types .= 's'; $params[] = $status; }
    if ($countryCode !== '') { $sql .= ' AND s.country_code=?'; $types .= 's'; $params[] = $countryCode; }
    $sql .= " ORDER BY (s.status='pending') DESC, s.created_at DESC LIMIT 500";
    $stmt = $db->prepare($sql);
    if (!$stmt) return [];
    if ($types !== '') $stmt->bind_param($types, ...$params);
    try {
        return stockist_rows($stmt);
    } catch (Throwable $error) {
        return [];
    }
}

/* Checkout pickup choices (interface for PAYMENTS): active stockists in the shopper's country.
   Empty while the programme is switched off. */
function stockist_pickup_options(string $countryCode): array
{
    if (!stockist_enabled()) return [];
    $db = function_exists('db') ? db() : null;
    $countryCode = strtoupper(trim($countryCode));
    if (!$db || !preg_match('/^[A-Z]{2}$/', $countryCode)) return [];
    $stmt = $db->prepare("SELECT stockist_id,name,city FROM m_stockists WHERE country_code=? AND status='active' ORDER BY city,name,stockist_id");
    if (!$stmt) return [];
    $stmt->bind_param('s', $countryCode);
    try {
        $rows = stockist_rows($stmt);
    } catch (Throwable $error) {
        return [];
    }
    $options = [];
    foreach ($rows as $row) {
        $options[] = ['stockist_id' => (string)$row['stockist_id'], 'label' => (string)$row['name'], 'city' => (string)$row['city']];
    }
    return $options;
}

/* ---- Products and prices ------------------------------------------------------------------ */

function stockist_product(mysqli $db, int $productId): ?array
{
    if ($productId <= 0) return null;
    $stmt = $db->prepare('SELECT * FROM eshop_products WHERE product_id=? LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('i', $productId);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function stockist_product_name(mysqli $db, int $productId): string
{
    $product = stockist_product($db, $productId);
    $name = trim((string)($product['product_name'] ?? ''));
    return $name !== '' ? $name : 'product #'.$productId;
}

/* Unit price in the stockist's country currency. 'member_placed' (stock purchases, a Brand Partner
   at the counter) is the member price; 'retail' is the retail price. Uses the PRICING package's
   price_unit() when installed, else the catalogue price (dp for members) at the country's sales
   rate. Returns null when the product has no price for that channel: never a silent fallback. */
function stockist_unit_price(array $product, array $country, string $channel = 'member_placed'): ?array
{
    /* price_unit() falls back to retail when a product has no member price; stock purchases must not. */
    if ($channel !== 'retail' && (float)($product['dp'] ?? 0) <= 0 && (float)($product['wholesale_price'] ?? 0) <= 0) return null;
    if (function_exists('price_unit')) {
        $unit = price_unit($product, $channel, $country);
        $usd = round((float)($unit['usd'] ?? 0), 2);
        $local = round((float)($unit['local'] ?? 0), 2);
        $currency = strtoupper((string)($unit['currency'] ?? $country['currency']));
    } else {
        $usd = round((float)($channel === 'retail' ? ($product['price'] ?? 0) : ($product['dp'] ?? 0)), 2);
        $local = price_usd_to_local($usd, $country);
        $currency = strtoupper((string)$country['currency']);
    }
    if ($usd <= 0 || $local <= 0) return null;
    return ['usd' => $usd, 'local' => $local, 'currency' => $currency];
}

/* Products a stockist in $country can order: the published, sellable catalogue of that country, whatever the stockist would
   see there as a shopper (plan_shop.php). */
function stockist_purchasable_products(?array $country = null): array
{
    if (!function_exists('products')) return [];
    return array_values(array_filter(catalog_everything(static fn() => products(" where status<>'0' order by product_name")), static fn($row) => stockist_may_hold($row, $country)));
}

/* Whether a stockist in $country may buy and sell this product from stock. Where the Brand Partner program runs a pack is
   bought in the shop or through a sponsor, so the pack rules are asked and its points are counted: never over the counter. */
function stockist_may_hold(array $product, ?array $country): bool
{
    return !product_is_enrollment_pack($product) || (!plan_shop($country) && pack_sold_in($product, $country));
}

/* ---- Stock ------------------------------------------------------------------------------- */

function stockist_inventory(mysqli $db, string $stockistId): array
{
    $stmt = $db->prepare("SELECT i.product_id,i.qty,COALESCE(p.product_name,'') product_name,COALESCE(p.sku,'') sku
        FROM m_stockist_inventory i LEFT JOIN eshop_products p ON p.product_id=i.product_id
        WHERE i.stockist_id=? ORDER BY product_name,i.product_id");
    if (!$stmt) return [];
    $stmt->bind_param('s', $stockistId);
    try {
        return stockist_rows($stmt);
    } catch (Throwable $error) {
        return [];
    }
}

function stockist_on_hand(mysqli $db, string $stockistId, int $productId): int
{
    $stmt = $db->prepare('SELECT qty FROM m_stockist_inventory WHERE stockist_id=? AND product_id=? LIMIT 1');
    if (!$stmt) return 0;
    $stmt->bind_param('si', $stockistId, $productId);
    if (!$stmt->execute()) return 0;
    $row = $stmt->get_result()->fetch_row();
    return $row ? (int)$row[0] : 0;
}

/* Lock (creating at zero if needed) one stockist inventory row. Caller holds the transaction. */
function stockist_stock_lock_tx(mysqli $db, string $stockistId, int $productId): int
{
    $seed = $db->prepare('INSERT INTO m_stockist_inventory (stockist_id,product_id,qty) VALUES (?,?,0) ON DUPLICATE KEY UPDATE qty=qty');
    if (!$seed) throw new RuntimeException('stockist_inventory_unavailable');
    $seed->bind_param('si', $stockistId, $productId);
    if (!$seed->execute()) throw new RuntimeException('stockist_inventory_lock_failed');
    $lock = $db->prepare('SELECT qty FROM m_stockist_inventory WHERE stockist_id=? AND product_id=? FOR UPDATE');
    if (!$lock) throw new RuntimeException('stockist_inventory_unavailable');
    $lock->bind_param('si', $stockistId, $productId);
    if (!$lock->execute()) throw new RuntimeException('stockist_inventory_lock_failed');
    $row = $lock->get_result()->fetch_assoc();
    if (!$row) throw new RuntimeException('stockist_inventory_missing');
    return (int)$row['qty'];
}

/* Change one stockist's stock of one product inside the caller's transaction and log it.
   Refuses to go below zero. Returns the new quantity on hand. */
function stockist_stock_move_tx(mysqli $db, string $stockistId, int $productId, int $delta, string $reason, string $operator, string $reference, string $note = ''): int
{
    $operator = substr(trim($operator), 0, 110);
    if (!in_array($reason, STOCKIST_MOVEMENT_REASONS, true)) throw new InvalidArgumentException('stockist_movement_reason_invalid');
    if ($stockistId === '' || $productId <= 0 || $delta === 0 || $operator === '') throw new InvalidArgumentException('stockist_movement_invalid');
    $onHand = stockist_stock_lock_tx($db, $stockistId, $productId);
    $after = $onHand + $delta;
    if ($after < 0) {
        throw new RuntimeException('Not enough stock: '.stockist_product_name($db, $productId).' has '.$onHand.' on hand and '.(-$delta).' are needed.');
    }
    $update = $db->prepare('UPDATE m_stockist_inventory SET qty=? WHERE stockist_id=? AND product_id=?');
    if (!$update) throw new RuntimeException('stockist_inventory_unavailable');
    $update->bind_param('isi', $after, $stockistId, $productId);
    if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('stockist_inventory_update_failed');
    $reference = substr($reference, 0, 80);
    $note = substr(trim($note), 0, 255);
    $log = $db->prepare('INSERT INTO m_stockist_movements (stockist_id,product_id,delta,qty_after,reason,reference,note,operator) VALUES (?,?,?,?,?,?,?,?)');
    if (!$log) throw new RuntimeException('stockist_movement_unavailable');
    $log->bind_param('siiissss', $stockistId, $productId, $delta, $after, $reason, $reference, $note, $operator);
    if (!$log->execute()) throw new RuntimeException('stockist_movement_failed');
    return $after;
}

/* Take company stock inside the caller's transaction. Uses the REPORTS-STOCK movement log when it
   is installed (stock_movement_record_tx runs inside this transaction; stock_movement_record would
   open its own and silently commit ours, so it is never called here). */
function stockist_company_stock_take_tx(mysqli $db, int $productId, int $qty, string $operator, string $reference): void
{
    if ($productId <= 0 || $qty <= 0) throw new InvalidArgumentException('stockist_company_stock_invalid');
    $lock = $db->prepare('SELECT product_name,qty FROM eshop_products WHERE product_id=? LIMIT 1 FOR UPDATE');
    if (!$lock) throw new RuntimeException('stockist_catalogue_unavailable');
    $lock->bind_param('i', $productId);
    if (!$lock->execute()) throw new RuntimeException('stockist_catalogue_unavailable');
    $product = $lock->get_result()->fetch_assoc();
    if (!$product) throw new RuntimeException('Product #'.$productId.' is not in the catalog.');
    $onHand = (int)$product['qty'];
    if ($onHand < $qty) {
        $name = trim((string)$product['product_name']) ?: 'product #'.$productId;
        throw new RuntimeException('Not enough company stock: '.$name.' has '.$onHand.' on hand and '.$qty.' are needed.');
    }
    if (function_exists('stock_movement_record_tx')) {
        stock_movement_record_tx($db, $productId, -$qty, 'stockist_purchase', $operator, $reference);
        return;
    }
    $update = $db->prepare('UPDATE eshop_products SET qty=CAST(qty AS SIGNED)-? WHERE product_id=? AND CAST(qty AS SIGNED)>=?');
    if (!$update) throw new RuntimeException('stockist_catalogue_unavailable');
    $update->bind_param('iii', $qty, $productId, $qty);
    if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('stockist_company_stock_changed');
}

function stockist_damage_writeoff(mysqli $db, string $stockistId, int $productId, int $qty, string $reason, string $operator): array
{
    $reason = trim($reason);
    if ($qty <= 0 || $qty > STOCKIST_LINE_MAX_QTY) return [false, 'Enter how many units to write off.'];
    if (strlen($reason) < 3) return [false, 'Say what happened to the stock.'];
    $stockist = stockist_get($db, $stockistId);
    if (!$stockist || !in_array((string)$stockist['status'], ['active', 'suspended'], true)) return [false, 'Stockist not found.'];
    $ref = stockist_ref('SDM');
    if (!$db->begin_transaction()) return [false, 'Could not start the write-off.'];
    try {
        stockist_stock_move_tx($db, $stockistId, $productId, -$qty, 'damage', $operator, $ref, $reason);
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
        return [true, $ref];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error)];
    }
}

/* Admin correction of a stockist's count (for example after a stock take), with a reason. */
function stockist_adjust(mysqli $db, string $stockistId, int $productId, int $delta, string $reason, string $operator): array
{
    $reason = trim($reason);
    if ($delta === 0 || abs($delta) > STOCKIST_LINE_MAX_QTY) return [false, 'Enter the change in units (for example 5 or -2).'];
    if (strlen($reason) < 3) return [false, 'Give a reason for the adjustment.'];
    if (!stockist_get($db, $stockistId)) return [false, 'Stockist not found.'];
    if (!stockist_product($db, $productId)) return [false, 'Choose a product from the catalog.'];
    $ref = stockist_ref('SAJ');
    if (!$db->begin_transaction()) return [false, 'Could not start the adjustment.'];
    try {
        stockist_stock_move_tx($db, $stockistId, $productId, $delta, 'adjust', $operator, $ref, $reason);
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
        return [true, $ref];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error)];
    }
}

/* ---- Stock purchases --------------------------------------------------------------------- */

function stockist_paystack_available(string $currency): bool
{
    return function_exists('paystack_ready') && function_exists('paystack_initialize') && function_exists('paystack_verify')
        && function_exists('paystack_transaction_details') && function_exists('paystack_currencies')
        && paystack_ready() && in_array(strtoupper($currency), paystack_currencies(), true);
}

function stockist_purchase_create(mysqli $db, string $stockistId, array $quantities, string $method, string $note, string $requestedBy): array
{
    if (!stockist_enabled()) return [false, 'Stock purchases are not open yet.'];
    $requestedBy = substr(trim($requestedBy), 0, 110);
    $stockist = stockist_get($db, $stockistId);
    if (!$stockist || (string)$stockist['status'] !== 'active' || $requestedBy === '') return [false, 'An active stockist account is required.'];
    $country = stockist_country($stockist);
    if (!$country) return [false, 'Your country is not set up for pricing yet. Contact support.'];
    $currency = strtoupper((string)$country['currency']);
    if (!in_array($method, ['bank_transfer', 'paystack'], true)) return [false, 'Choose bank transfer or Paystack.'];
    if ($method === 'paystack' && !stockist_paystack_available($currency)) return [false, 'Paystack is not available for '.$currency.' right now. Choose bank transfer.'];
    $lines = stockist_clean_quantities($quantities);
    if (!$lines) return [false, 'Enter a quantity for at least one product.'];

    $items = [];
    $totalUsd = 0.0;
    $totalLocal = 0.0;
    foreach ($lines as $productId => $qty) {
        $product = stockist_product($db, $productId);
        if (!$product || !catalog_everything(static fn() => catalog_product_row_available($product)) || !stockist_may_hold($product, $country)) return [false, 'Product #'.$productId.' is not available to order.'];
        $price = stockist_unit_price($product, $country, 'member_placed');
        if (!$price) return [false, trim((string)$product['product_name']).' has no member price yet.'];
        $items[] = [$productId, substr((string)$product['product_name'], 0, 190), $qty, $price['usd'], $price['local']];
        $totalUsd += $price['usd'] * $qty;
        $totalLocal += $price['local'] * $qty;
    }
    $totalUsd = round($totalUsd, 2);
    $totalLocal = round($totalLocal, 2);
    $ref = stockist_ref('SPR');
    $countryCode = (string)$country['country_code'];
    $salesRate = (float)$country['sales_rate'];
    $note = substr(trim($note), 0, 500);
    if (!$db->begin_transaction()) return [false, 'Could not start the request.'];
    try {
        $insert = $db->prepare("INSERT INTO m_stockist_purchases
            (request_ref,stockist_id,status,country_code,currency,sales_rate,total_usd,total_local,payment_method,payment_reference,stockist_note,requested_by)
            VALUES (?,?,'requested',?,?,?,?,?,?,?,?,?)");
        if (!$insert) throw new RuntimeException('stockist_purchase_unavailable');
        $insert->bind_param('ssssdddssss', $ref, $stockistId, $countryCode, $currency, $salesRate, $totalUsd, $totalLocal, $method, $ref, $note, $requestedBy);
        if (!$insert->execute()) throw new RuntimeException('stockist_purchase_insert_failed');
        $line = $db->prepare('INSERT INTO m_stockist_purchase_items (request_ref,product_id,product_name,qty,unit_usd,unit_local) VALUES (?,?,?,?,?,?)');
        if (!$line) throw new RuntimeException('stockist_purchase_unavailable');
        foreach ($items as [$productId, $name, $qty, $unitUsd, $unitLocal]) {
            $line->bind_param('sisidd', $ref, $productId, $name, $qty, $unitUsd, $unitLocal);
            if (!$line->execute()) throw new RuntimeException('stockist_purchase_item_failed');
        }
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
        return [true, $ref];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error, 'Your request could not be saved.')];
    }
}

function stockist_purchase_get(mysqli $db, string $requestRef): ?array
{
    $stmt = $db->prepare('SELECT * FROM m_stockist_purchases WHERE request_ref=? LIMIT 1');
    if (!$stmt) return null;
    $stmt->bind_param('s', $requestRef);
    if (!$stmt->execute()) return null;
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function stockist_purchase_items(mysqli $db, string $requestRef): array
{
    $stmt = $db->prepare('SELECT product_id,product_name,qty,unit_usd,unit_local FROM m_stockist_purchase_items WHERE request_ref=? ORDER BY product_id');
    if (!$stmt) return [];
    $stmt->bind_param('s', $requestRef);
    try {
        return stockist_rows($stmt);
    } catch (Throwable $error) {
        return [];
    }
}

function stockist_purchases(mysqli $db, string $stockistId = '', string $status = '', int $limit = 200): array
{
    $sql = 'SELECT p.*,s.name stockist_name,s.member_id,s.city FROM m_stockist_purchases p JOIN m_stockists s ON s.stockist_id=p.stockist_id WHERE 1=1';
    $types = '';
    $params = [];
    if ($stockistId !== '') { $sql .= ' AND p.stockist_id=?'; $types .= 's'; $params[] = $stockistId; }
    if ($status !== '') { $sql .= ' AND p.status=?'; $types .= 's'; $params[] = $status; }
    $sql .= ' ORDER BY p.requested_at DESC, p.request_ref DESC LIMIT ?';
    $types .= 'i';
    $params[] = max(1, min(1000, $limit));
    $stmt = $db->prepare($sql);
    if (!$stmt) return [];
    $stmt->bind_param($types, ...$params);
    try {
        return stockist_rows($stmt);
    } catch (Throwable $error) {
        return [];
    }
}

/* How to pay for a request by bank transfer. Uses the PAYMENTS package when installed. */
function stockist_purchase_payment_instructions(array $request): array
{
    $info = [
        'available' => false,
        'payment_reference' => (string)$request['payment_reference'],
        'amount' => (float)$request['total_local'],
        'currency' => (string)$request['currency'],
        'bank_name' => '', 'account_name' => '', 'account_number' => '', 'bank_code' => '', 'instructions' => '',
    ];
    if (function_exists('bank_transfer_instructions')) {
        $bank = bank_transfer_instructions([
            'ref' => (string)$request['request_ref'],
            'total' => (float)$request['total_local'],
            'currency' => (string)$request['currency'],
            'country_code' => (string)$request['country_code'],
        ]);
        if (!empty($bank['available'])) {
            foreach (['bank_name', 'account_name', 'account_number', 'bank_code', 'instructions'] as $key) $info[$key] = (string)($bank[$key] ?? '');
            $info['available'] = $info['account_number'] !== '';
            if ($info['available']) return $info;
        }
    }
    if (function_exists('bank_account_for')) {
        $account = bank_account_for((string)$request['country_code'], (string)$request['currency']);
        if ($account) {
            foreach (['bank_name', 'account_name', 'account_number', 'bank_code', 'instructions'] as $key) $info[$key] = (string)($account[$key] ?? '');
            $info['available'] = $info['account_number'] !== '';
        }
    }
    return $info;
}

/* Finance records that the money arrived (bank transfer, or Paystack checked by hand). */
function stockist_purchase_confirm_payment(mysqli $db, string $requestRef, string $paidReference, string $operator): array
{
    $paidReference = substr(trim($paidReference), 0, 120);
    $operator = substr(trim($operator), 0, 110);
    if ($operator === '') return [false, 'A named operator is required.'];
    if (strlen($paidReference) < 4) return [false, 'Enter the bank or Paystack transaction reference.'];
    $stmt = $db->prepare("UPDATE m_stockist_purchases SET status='paid',paid_reference=?,paid_by=?,paid_at=NOW() WHERE request_ref=? AND status='requested'");
    if (!$stmt) return [false, 'Purchases are unavailable right now.'];
    $stmt->bind_param('sss', $paidReference, $operator, $requestRef);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) return [false, 'Only a requested purchase can be marked paid.'];
    return [true, 'Payment recorded. A different operator can now fulfill the request.'];
}

/* Start a Paystack payment for a request (PAYMENTS package). Returns [true, authorization URL]. */
function stockist_purchase_paystack_start(mysqli $db, string $requestRef, string $stockistId, string $email, string $callbackUrl): array
{
    $request = stockist_purchase_get($db, $requestRef);
    if (!$request || !hash_equals((string)$request['stockist_id'], $stockistId) || (string)$request['status'] !== 'requested' || (string)$request['payment_method'] !== 'paystack') {
        return [false, 'This request is not waiting for a Paystack payment.'];
    }
    if (!stockist_paystack_available((string)$request['currency'])) return [false, 'Paystack is not available right now. Pay by bank transfer instead.'];
    $country = country_get((string)($request['country_code'] ?? ''));
    $lines = $db->prepare('SELECT product_id,qty,unit_local FROM m_stockist_purchase_items WHERE request_ref=?');
    if (!$lines) return [false, 'Purchases are unavailable right now.'];
    $lines->bind_param('s', $requestRef); $lines->execute();
    foreach ($lines->get_result()->fetch_all(MYSQLI_ASSOC) as $line) {   /* a request from before a price rise is not paid at the old price (plan_shop.php) */
        $product = stockist_product($db, (int)$line['product_id']);
        if ($product && (float)$line['unit_local'] < plan_line_floor_local($product, 1, $country) - 0.005) return [false, 'Prices have changed since this request. Cancel it and make a new one.'];
    }
    $reference = $requestRef.'-'.strtoupper(bin2hex(random_bytes(3)));
    $stmt = $db->prepare("UPDATE m_stockist_purchases SET paystack_reference=? WHERE request_ref=? AND status='requested'");
    if (!$stmt) return [false, 'Purchases are unavailable right now.'];
    $stmt->bind_param('ss', $reference, $requestRef);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) return [false, 'This request is not waiting for payment.'];
    $result = paystack_initialize($email, (float)$request['total_local'], (string)$request['currency'], $reference, $callbackUrl, ['stockist_purchase' => $requestRef]);
    if (empty($result['ok']) || empty($result['authorization_url'])) return [false, 'Paystack could not start the payment. Try again or pay by bank transfer.'];
    return [true, (string)$result['authorization_url']];
}

/* Back from Paystack: verify with Paystack, then record the payment. */
function stockist_purchase_paystack_return(mysqli $db, string $reference): array
{
    if (!function_exists('paystack_verify') || !function_exists('paystack_transaction_details')) return [false, 'Paystack is not available.'];
    $verify = paystack_verify($reference);
    if (empty($verify['ok']) || !is_array($verify['data'] ?? null)) {
        return [false, 'We could not confirm this Paystack payment yet. If you were charged, finance will confirm it.'];
    }
    return stockist_purchase_paystack_apply($db, paystack_transaction_details($verify['data']));
}

/* Record a verified Paystack transaction ($details as paystack_transaction_details() returns it)
   against the request it was started for. The amount and currency must match exactly. */
function stockist_purchase_paystack_apply(mysqli $db, array $details): array
{
    $reference = (string)($details['reference'] ?? '');
    $transactionId = (string)($details['id'] ?? '');
    if ((string)($details['status'] ?? '') !== 'success' || $reference === '' || !preg_match('/^[0-9]{1,30}$/', $transactionId)) {
        return [false, 'Paystack has not confirmed this payment.'];
    }
    if (!$db->begin_transaction()) return [false, 'Could not record the payment.'];
    try {
        $stmt = $db->prepare("SELECT * FROM m_stockist_purchases WHERE paystack_reference=? AND paystack_reference<>'' LIMIT 1 FOR UPDATE");
        if (!$stmt) throw new RuntimeException('stockist_purchase_unavailable');
        $stmt->bind_param('s', $reference);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        if (!$request) throw new RuntimeException('No stock purchase is waiting for this Paystack payment.');
        $paidReference = 'paystack:'.$transactionId;
        if (in_array((string)$request['status'], ['paid', 'fulfilled'], true) && hash_equals((string)$request['paid_reference'], $paidReference)) {
            $db->commit();
            return [true, 'Payment already recorded.'];
        }
        if ((string)$request['status'] !== 'requested') throw new RuntimeException('This request is no longer waiting for payment. Contact support about the Paystack charge.');
        $expected = (int)round((float)$request['total_local'] * 100);
        if (!isset($details['amount_minor']) || (int)$details['amount_minor'] !== $expected || strtoupper((string)($details['currency'] ?? '')) !== strtoupper((string)$request['currency'])) {
            throw new RuntimeException('The Paystack amount does not match the request. Finance will review it.');
        }
        $update = $db->prepare("UPDATE m_stockist_purchases SET status='paid',paid_reference=?,paid_by='paystack',paid_at=NOW() WHERE request_ref=? AND status='requested'");
        if (!$update) throw new RuntimeException('stockist_purchase_unavailable');
        $requestRef = (string)$request['request_ref'];
        $update->bind_param('ss', $paidReference, $requestRef);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('stockist_purchase_update_failed');
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
        return [true, 'Payment confirmed. Your stock is released once an admin fulfills the request.'];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error, 'The payment could not be recorded. Finance will review it.')];
    }
}

/* Fulfil a paid request: company stock down, stockist stock up, in ONE transaction. The operator
   who recorded the payment cannot fulfil it (maker-checker). A short line refuses the whole request. */
function stockist_purchase_fulfil(mysqli $db, string $requestRef, string $operator): array
{
    $operator = substr(trim($operator), 0, 110);
    if ($operator === '') return [false, 'A named operator is required.'];
    if (!$db->begin_transaction()) return [false, 'Could not start fulfillment.'];
    try {
        $stmt = $db->prepare('SELECT * FROM m_stockist_purchases WHERE request_ref=? LIMIT 1 FOR UPDATE');
        if (!$stmt) throw new RuntimeException('stockist_purchase_unavailable');
        $stmt->bind_param('s', $requestRef);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        if (!$request) throw new RuntimeException('Purchase request not found.');
        if ((string)$request['status'] !== 'paid') throw new RuntimeException('Only a paid request can be fulfilled. This one is '.us_label((string)$request['status']).'.');
        if (hash_equals((string)$request['paid_by'], $operator)) throw new RuntimeException('Maker-checker: the operator who recorded the payment cannot also fulfill it.');
        $stockist = stockist_get($db, (string)$request['stockist_id']);
        if (!$stockist || (string)$stockist['status'] !== 'active') throw new RuntimeException('The stockist account is not active.');
        $items = stockist_purchase_items($db, $requestRef);
        if (!$items) throw new RuntimeException('This request has no products.');
        foreach ($items as $item) {
            $productId = (int)$item['product_id'];
            $qty = (int)$item['qty'];
            stockist_company_stock_take_tx($db, $productId, $qty, $operator, $requestRef);
            stockist_stock_move_tx($db, (string)$request['stockist_id'], $productId, $qty, 'purchase', $operator, $requestRef);
        }
        $update = $db->prepare("UPDATE m_stockist_purchases SET status='fulfilled',fulfilled_by=?,fulfilled_at=NOW() WHERE request_ref=? AND status='paid'");
        if (!$update) throw new RuntimeException('stockist_purchase_unavailable');
        $update->bind_param('ss', $operator, $requestRef);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('stockist_purchase_update_failed');
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
        return [true, 'Request fulfilled: company stock moved to '.$stockist['name'].'.'];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error, 'Fulfillment failed. No stock was moved.')];
    }
}

/* Reject a request with a reason. A paid request can only be rejected by an admin, who then
   returns the money outside this system. */
function stockist_purchase_reject(mysqli $db, string $requestRef, string $operator, string $note, bool $allowPaid = false): array
{
    $operator = substr(trim($operator), 0, 110);
    $note = substr(trim($note), 0, 500);
    if ($operator === '') return [false, 'A named operator is required.'];
    if (strlen($note) < 3) return [false, 'Give a reason for rejecting the request.'];
    $paidAllowed = $allowPaid ? 1 : 0;
    $stmt = $db->prepare("UPDATE m_stockist_purchases SET status='rejected',decided_by=?,decided_at=NOW(),decision_note=?
        WHERE request_ref=? AND (status='requested' OR (?=1 AND status='paid'))");
    if (!$stmt) return [false, 'Purchases are unavailable right now.'];
    $stmt->bind_param('sssi', $operator, $note, $requestRef, $paidAllowed);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) {
        return [false, $allowPaid ? 'Only a requested or paid request can be rejected.' : 'Only a requested purchase can be rejected here; a paid one needs an admin.'];
    }
    return [true, 'Request rejected.'];
}

/* The stockist withdraws its own request before payment is recorded. */
function stockist_purchase_cancel(mysqli $db, string $requestRef, string $stockistId, string $actor): array
{
    $actor = substr(trim($actor), 0, 110);
    $note = 'Canceled by the stockist';
    $stmt = $db->prepare("UPDATE m_stockist_purchases SET status='cancelled',decided_by=?,decided_at=NOW(),decision_note=? WHERE request_ref=? AND stockist_id=? AND status='requested'");
    if (!$stmt) return [false, 'Purchases are unavailable right now.'];
    $stmt->bind_param('ssss', $actor, $note, $requestRef, $stockistId);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) return [false, 'Only a request still waiting for payment can be canceled.'];
    return [true, 'Request canceled.'];
}

/* ---- Handover of routed orders ----------------------------------------------------------- */

/* Paid orders routed to this stockist at checkout, newest first, with their code status. */
function stockist_routed_orders(mysqli $db, string $stockistId, int $limit = 100): array
{
    $location = 'stockist:'.$stockistId;
    $limit = max(1, min(500, $limit));
    $stmt = $db->prepare("SELECT o.ref,o.name,o.email,o.phone,o.status,o.payment_status,o.fulfillment_location,o.fulfillment_stage,o.fulfillment_stockist_id,o.total,o.currency,o.created_at,
          (SELECT GROUP_CONCAT(CONCAT(i.qty,' x ',i.name) ORDER BY i.id SEPARATOR ', ') FROM m_order_items i WHERE i.order_id=o.id) items,
          c.expires_at code_expires_at,c.attempts code_attempts,c.issue_count code_issues,c.used_at code_used_at
        FROM m_orders o LEFT JOIN m_stockist_handover_codes c ON c.order_ref=o.ref AND c.stockist_id=?
        WHERE o.fulfillment_location=? ORDER BY o.id DESC LIMIT ?");
    if (!$stmt) return [];
    $stmt->bind_param('ssi', $stockistId, $location, $limit);
    try {
        return stockist_rows($stmt);
    } catch (Throwable $error) {
        return [];
    }
}

/* '' when the order can be handed over by this stockist, else the reason it cannot. */
function stockist_handover_blocker(array $order, string $stockistId): string
{
    if (!hash_equals('stockist:'.$stockistId, (string)$order['fulfillment_location'])) return 'This order is not routed to your stockist account.';
    if (!in_array((string)$order['payment_status'], ['captured', 'partially_refunded'], true)) return 'This order is not paid.';
    if ((string)$order['fulfillment_stockist_id'] !== '' || in_array((string)$order['fulfillment_stage'], ['out_for_delivery', 'delivered', 'returned'], true)) return 'This order has already been handed over.';
    if (in_array((string)$order['status'], ['cancelled', 'refunded', 'returned', 'out_for_delivery', 'delivered'], true)) return 'This order is '.us_label(str_replace('_', ' ', (string)$order['status'])).'.';
    return '';
}

/* Admin > Orders can send a pickup order to another stockist (the old admin's "change delivering stockist", owner
   2026-12-18). The stockist is chosen at checkout (fulfillment_location 'stockist:<id>') and stock leaves its shelf only
   at handover, so until then nothing moves but the routing. '' while it can change, else the reason it cannot. */
function stockist_reroute_blocker(array $order): string
{
    if (!str_starts_with((string)$order['fulfillment_location'], 'stockist:')) return 'This order is not collected from a stockist.';
    if ((string)$order['fulfillment_stockist_id'] !== '') return 'This order has already been handed over.';
    if (in_array((string)$order['status'], ['cancelled', 'refunded', 'returned', 'shipped', 'out_for_delivery', 'delivered'], true)) return 'This order is '.us_label(str_replace('_', ' ', (string)$order['status'])).'.';
    if (!in_array((string)$order['fulfillment_stage'], ['', 'unassigned', 'assigned'], true)) return 'This order is already being packed at its stockist.';
    return '';
}

/* Route a pickup order to another active stockist in the order's country, before handover, with a reason. The old and
   new stockist go to the audit trail in the same transaction. A code the buyer already has is deleted with its send
   count, so the new stockist starts afresh (stockist_handover_issue allows STOCKIST_HANDOVER_MAX_ISSUES per order). */
function stockist_order_reroute(mysqli $db, int $orderId, string $stockistId, string $operator, string $reason): array
{
    $operator = substr(trim($operator), 0, 110);
    $stockistId = trim($stockistId);
    $reason = trim($reason);
    if ($orderId <= 0 || $operator === '') return [false, 'Order not found.'];
    if ($stockistId === '') return [false, 'Choose a stockist.'];
    if (strlen($reason) < 3) return [false, 'Give a reason for the change.'];
    if (!$db->begin_transaction()) return [false, 'Could not start the change.'];
    try {
        $stmt = $db->prepare('SELECT id,ref,status,payment_status,country_code,fulfillment_location,fulfillment_stage,fulfillment_stockist_id FROM m_orders WHERE id=? LIMIT 1 FOR UPDATE');
        if (!$stmt) throw new RuntimeException('stockist_orders_unavailable');
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        if (!$order) throw new RuntimeException('Order not found.');
        $blocker = stockist_reroute_blocker($order);
        if ($blocker !== '') throw new RuntimeException($blocker);
        $from = substr((string)$order['fulfillment_location'], strlen('stockist:'));
        if (hash_equals($from, $stockistId)) throw new RuntimeException('This order already goes to that stockist.');
        $stockist = stockist_get($db, $stockistId);
        if (!$stockist || (string)$stockist['status'] !== 'active') throw new RuntimeException('Choose an active stockist.');
        if (strtoupper((string)$stockist['country_code']) !== strtoupper((string)$order['country_code'])) throw new RuntimeException('That stockist is in another country. Choose one in the order\'s country.');
        $location = 'stockist:'.$stockistId;
        $update = $db->prepare("UPDATE m_orders SET fulfillment_location=?,row_version=row_version+1 WHERE id=? AND fulfillment_location=? AND fulfillment_stockist_id=''");
        if (!$update) throw new RuntimeException('stockist_orders_unavailable');
        $current = (string)$order['fulfillment_location'];
        $update->bind_param('sis', $location, $orderId, $current);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('stockist_order_update_failed');
        $codes = $db->prepare('DELETE FROM m_stockist_handover_codes WHERE order_ref=? AND used_at IS NULL');
        $ref = (string)$order['ref'];
        if (!$codes || !$codes->bind_param('s', $ref) || !$codes->execute()) throw new RuntimeException('stockist_order_update_failed');
        if (!settings_audit_record($db, 'order.'.$orderId.'.stockist', ['stockist' => $from], ['stockist' => $stockistId], $operator, $reason)) throw new RuntimeException('stockist_audit_failed');
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error)];
    }
    return [true, 'This order now goes to '.(string)$stockist['name'].'. Tell the buyer to collect it there.'];
}

/* Send the buyer a new one-time code. The stockist never sees it. */
function stockist_handover_issue(mysqli $db, string $orderRef, string $stockistId, string $operator): array
{
    $orderRef = strtoupper(trim($orderRef));
    $operator = substr(trim($operator), 0, 110);
    if ($orderRef === '' || strlen($orderRef) > 24 || $operator === '') return [false, 'Choose an order.'];
    $stockist = stockist_get($db, $stockistId);
    if (!$stockist || (string)$stockist['status'] !== 'active') return [false, 'An active stockist account is required.'];
    $minutes = stockist_handover_minutes();
    $code = sprintf('%06d', random_int(0, 999999));
    $hash = password_hash($code, PASSWORD_DEFAULT);
    if (!$db->begin_transaction()) return [false, 'Could not start sending the code.'];
    try {
        $stmt = $db->prepare('SELECT id,ref,name,email,phone,status,payment_status,fulfillment_location,fulfillment_stage,fulfillment_stockist_id FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');
        if (!$stmt) throw new RuntimeException('stockist_orders_unavailable');
        $stmt->bind_param('s', $orderRef);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        if (!$order) throw new RuntimeException('Order not found.');
        $blocker = stockist_handover_blocker($order, $stockistId);
        if ($blocker !== '') throw new RuntimeException($blocker);
        if (trim((string)$order['email']) === '' && trim((string)$order['phone']) === '') throw new RuntimeException('This order has no buyer email or phone to send a code to. Contact support.');
        $existing = $db->prepare('SELECT issue_count FROM m_stockist_handover_codes WHERE order_ref=? LIMIT 1 FOR UPDATE');
        if (!$existing) throw new RuntimeException('stockist_codes_unavailable');
        $existing->bind_param('s', $orderRef);
        $existing->execute();
        $row = $existing->get_result()->fetch_assoc();
        if ($row && (int)$row['issue_count'] >= STOCKIST_HANDOVER_MAX_ISSUES) {
            throw new RuntimeException('This order has already had '.STOCKIST_HANDOVER_MAX_ISSUES.' codes. Ask support to check the buyer\'s contact details.');
        }
        $upsert = $db->prepare("INSERT INTO m_stockist_handover_codes (order_ref,stockist_id,code_hash,expires_at,attempts,issue_count,issued_by,issued_at,used_by,used_at)
            VALUES (?,?,?,DATE_ADD(NOW(),INTERVAL ? MINUTE),0,1,?,NOW(),'',NULL)
            ON DUPLICATE KEY UPDATE stockist_id=?,code_hash=?,expires_at=DATE_ADD(NOW(),INTERVAL ? MINUTE),attempts=0,issue_count=issue_count+1,issued_by=?,issued_at=NOW(),used_by='',used_at=NULL");
        if (!$upsert) throw new RuntimeException('stockist_codes_unavailable');
        $upsert->bind_param('sssisssis', $orderRef, $stockistId, $hash, $minutes, $operator, $stockistId, $hash, $minutes, $operator);
        if (!$upsert->execute()) throw new RuntimeException('stockist_code_save_failed');
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error, 'The code could not be created.')];
    }
    $channels = stockist_handover_send_code($order, $stockist, $code, $minutes);
    if (!$channels) return [false, 'The code could not be sent. Check the buyer\'s email and phone on the order, then try again.'];
    return [true, 'A new code was sent to the buyer by '.implode(' and ', $channels).'. It expires in '.$minutes.' minutes.'];
}

/* SMS (FIXES package, when installed) and transactional email. Returns the channels used. */
function stockist_handover_send_code(array $order, array $stockist, string $code, int $minutes): array
{
    $channels = [];
    $orderRef = (string)$order['ref'];
    $phone = trim((string)$order['phone']);
    if ($phone !== '' && function_exists('sms_send')) {
        $text = 'Upward: your pickup code for order '.$orderRef.' is '.$code.'. Give it to '.$stockist['name']
            .' only when you have your order. It expires in '.$minutes.' minutes.';
        try {
            /* Without a live provider sms_send() only logs the text and still returns true, so the stockist is told
               "by SMS" only when a text really went out. */
            if (sms_send($phone, $text, 'handover') && function_exists('sms_provider_live') && sms_provider_live()) $channels[] = 'SMS';
        } catch (Throwable $error) {
            /* Email below is still tried. */
        }
    }
    $email = trim((string)$order['email']);
    if ($email !== '') {
        require_once __DIR__.'/mailer.php';
        [$subject, $html] = stockist_handover_email($order, $stockist, $code, $minutes);
        $dedupe = 'stockist-handover:'.$orderRef.':'.bin2hex(random_bytes(8));
        if (mail_enqueue($email, (string)$order['name'], 'account_handover_code', $subject, $html, $dedupe)) {
            $channels[] = 'email';
        }
    }
    return $channels;
}

/* Returns the pickup code email subject and HTML from order and stockist details. */
function stockist_handover_email(array $order, array $stockist, string $code, int $minutes): array
{
    $orderRef = (string)$order['ref'];
    $place = trim((string)$stockist['name'].', '.(string)$stockist['city'], ', ');
    $html = email_render([
        'heading' => 'Your pickup code',
        'preheader' => 'Show this code when you collect your order.',
        'greeting' => email_first_name((string)$order['name']),
        'blocks' => [
            eui_p('Your order <b>'.esc($orderRef).'</b> is waiting for you at '.esc($place).'. Show this code when you collect order '.esc($orderRef).'.'),
            eui_code($code, 'Pickup code for order '.$orderRef),
            eui_p('Give the code to the stockist only once you have your order in hand. It works once and expires in '.(int)$minutes.' minutes. If you are not collecting an order, ignore this email.'),
            eui_p('Only share this code with the person collecting the order.'),
        ],
        'signoff' => true,
    ]);
    return ['Your Upward pickup code for order '.$orderRef, $html];
}

/* The buyer gives the stockist the code; a correct code hands the order over in one transaction:
   stockist stock down, m_orders.fulfillment_stockist_id = the stockist's member ID, the order
   delivered, and an m_fulfillment_actions 'handover' row (as operations_control.php records a
   fulfilment step). A wrong code counts an attempt; 5 wrong attempts lock the code. */
function stockist_handover_confirm(mysqli $db, string $orderRef, string $stockistId, string $code, string $operator): array
{
    $orderRef = strtoupper(trim($orderRef));
    $code = preg_replace('/\D/', '', $code) ?? '';
    $operator = substr(trim($operator), 0, 110);
    if ($orderRef === '' || $operator === '') return [false, 'Choose an order.'];
    if (!$db->begin_transaction()) return [false, 'Could not start the handover.'];
    try {
        $stmt = $db->prepare('SELECT *,(expires_at<=NOW()) expired FROM m_stockist_handover_codes WHERE order_ref=? LIMIT 1 FOR UPDATE');
        if (!$stmt) throw new RuntimeException('stockist_codes_unavailable');
        $stmt->bind_param('s', $orderRef);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row || !hash_equals((string)$row['stockist_id'], $stockistId)) throw new RuntimeException('No code has been sent for this order from your account. Send the buyer a code first.');
        if ($row['used_at'] !== null) throw new RuntimeException('This order has already been handed over.');
        if ((int)$row['attempts'] >= STOCKIST_HANDOVER_MAX_ATTEMPTS) throw new RuntimeException('Too many wrong codes. Send the buyer a new code.');
        if ((int)$row['expired'] === 1) throw new RuntimeException('This code has expired. Send the buyer a new code.');
        if (strlen($code) !== 6 || !password_verify($code, (string)$row['code_hash'])) {
            $miss = $db->prepare('UPDATE m_stockist_handover_codes SET attempts=attempts+1 WHERE order_ref=?');
            if (!$miss) throw new RuntimeException('stockist_codes_unavailable');
            $miss->bind_param('s', $orderRef);
            if (!$miss->execute() || !$db->commit()) throw new RuntimeException('stockist_attempt_save_failed');
            $left = STOCKIST_HANDOVER_MAX_ATTEMPTS - (int)$row['attempts'] - 1;
            return [false, $left > 0 ? 'That code is not right. '.$left.' '.($left === 1 ? 'attempt' : 'attempts').' left.' : 'That code is not right. No attempts left: send the buyer a new code.'];
        }

        $stockist = stockist_get($db, $stockistId);
        if (!$stockist || (string)$stockist['status'] !== 'active') throw new RuntimeException('An active stockist account is required.');
        $orderStmt = $db->prepare('SELECT id,ref,status,payment_status,fulfillment_location,fulfillment_stage,fulfillment_stockist_id FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');
        if (!$orderStmt) throw new RuntimeException('stockist_orders_unavailable');
        $orderStmt->bind_param('s', $orderRef);
        $orderStmt->execute();
        $order = $orderStmt->get_result()->fetch_assoc();
        if (!$order) throw new RuntimeException('Order not found.');
        $blocker = stockist_handover_blocker($order, $stockistId);
        if ($blocker !== '') throw new RuntimeException($blocker);

        $orderId = (int)$order['id'];
        $itemsStmt = $db->prepare('SELECT product_id,SUM(qty) qty FROM m_order_items WHERE order_id=? GROUP BY product_id ORDER BY product_id');
        if (!$itemsStmt) throw new RuntimeException('stockist_orders_unavailable');
        $itemsStmt->bind_param('i', $orderId);
        $items = stockist_rows($itemsStmt);
        if (!$items) throw new RuntimeException('This order has no items.');
        foreach ($items as $item) {
            if ((int)$item['product_id'] <= 0) throw new RuntimeException('This order has a line with no product. Contact support.');
            stockist_stock_move_tx($db, $stockistId, (int)$item['product_id'], -(int)$item['qty'], 'handover', $operator, $orderRef);
        }

        $memberId = (string)$stockist['member_id'];
        $update = $db->prepare("UPDATE m_orders SET fulfillment_stockist_id=?,fulfillment_stage='delivered',status='delivered',row_version=row_version+1 WHERE id=? AND fulfillment_stockist_id=''");
        if (!$update) throw new RuntimeException('stockist_orders_unavailable');
        $update->bind_param('si', $memberId, $orderId);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('stockist_order_update_failed');

        $actionRef = 'WH-'.strtoupper(bin2hex(random_bytes(8)));
        $scope = 'stockist:'.$stockistId;
        $fromStage = (string)$order['fulfillment_stage'];
        $note = 'Handed to the buyer by stockist '.$stockistId.'; buyer code confirmed';
        $audit = $db->prepare("INSERT INTO m_fulfillment_actions (action_ref,order_ref,warehouse_scope,action_type,from_stage,to_stage,note,actor_id) VALUES (?,?,?,'handover',?,'delivered',?,?)");
        if (!$audit) throw new RuntimeException('stockist_fulfilment_audit_unavailable');
        $audit->bind_param('ssssss', $actionRef, $orderRef, $scope, $fromStage, $note, $operator);
        if (!$audit->execute()) throw new RuntimeException('stockist_fulfilment_audit_failed');

        $used = $db->prepare('UPDATE m_stockist_handover_codes SET used_at=NOW(),used_by=? WHERE order_ref=? AND used_at IS NULL');
        if (!$used) throw new RuntimeException('stockist_codes_unavailable');
        $used->bind_param('ss', $operator, $orderRef);
        if (!$used->execute() || $used->affected_rows !== 1) throw new RuntimeException('stockist_code_use_failed');
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
        return [true, 'Order '.$orderRef.' handed over and marked delivered.'];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error, 'The handover could not be recorded. Nothing was changed.')];
    }
}

/* ---- Counter sales ----------------------------------------------------------------------- */

/* A walk-in sale from stockist stock. A Brand Partner buyer (valid member ID) pays the member
   price; anyone else pays retail. Counter sales are stockist records only: they create no order
   and no PV. */
function stockist_counter_sale(mysqli $db, string $stockistId, array $buyer, array $quantities, string $operator): array
{
    $operator = substr(trim($operator), 0, 110);
    $stockist = stockist_get($db, $stockistId);
    if (!$stockist || (string)$stockist['status'] !== 'active' || $operator === '') return [false, 'An active stockist account is required.'];
    $country = stockist_country($stockist);
    if (!$country) return [false, 'Your country is not set up for pricing yet. Contact support.'];
    $name = substr(trim((string)($buyer['name'] ?? '')), 0, 190);
    $phone = substr(trim((string)($buyer['phone'] ?? '')), 0, 60);
    $email = strtolower(substr(trim((string)($buyer['email'] ?? '')), 0, 190));
    $memberId = substr(trim((string)($buyer['member_id'] ?? '')), 0, 110);
    if (strlen($name) < 2) return [false, 'Enter the buyer\'s name.'];
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return [false, 'Enter a valid buyer email or leave it blank.'];
    $channel = 'retail';
    if ($memberId !== '') {
        if (!stockist_member_active($db, $memberId)) return [false, 'No active Brand Partner has the ID '.$memberId.'.'];
        $channel = 'member_placed';
    }
    $lines = stockist_clean_quantities($quantities);
    if (!$lines) return [false, 'Enter a quantity for at least one product.'];
    $items = [];
    $total = 0.0;
    foreach ($lines as $productId => $qty) {
        $product = stockist_product($db, $productId);
        if (!$product) return [false, 'Product #'.$productId.' is not in the catalog.'];
        if (!stockist_may_hold($product, $country)) return [false, trim((string)$product['product_name']).' is not sold at the counter. A Brand Partner buys a pack in the shop or through their sponsor.'];
        $price = stockist_unit_price($product, $country, $channel);
        if (!$price) return [false, trim((string)$product['product_name']).' has no price set.'];
        $items[] = [$productId, substr((string)$product['product_name'], 0, 190), $qty, $price['local']];
        $total += $price['local'] * $qty;
    }
    $total = round($total, 2);
    $currency = strtoupper((string)$country['currency']);
    $ref = stockist_ref('SCS');
    if (!$db->begin_transaction()) return [false, 'Could not start the sale.'];
    try {
        $sale = $db->prepare('INSERT INTO m_stockist_counter_sales (sale_ref,stockist_id,buyer_name,buyer_phone,buyer_email,buyer_member_id,price_channel,currency,total_local,operator) VALUES (?,?,?,?,?,?,?,?,?,?)');
        if (!$sale) throw new RuntimeException('stockist_sales_unavailable');
        $sale->bind_param('ssssssssds', $ref, $stockistId, $name, $phone, $email, $memberId, $channel, $currency, $total, $operator);
        if (!$sale->execute()) throw new RuntimeException('stockist_sale_insert_failed');
        $line = $db->prepare('INSERT INTO m_stockist_counter_sale_items (sale_ref,product_id,product_name,qty,unit_local) VALUES (?,?,?,?,?)');
        if (!$line) throw new RuntimeException('stockist_sales_unavailable');
        foreach ($items as [$productId, $productName, $qty, $unit]) {
            stockist_stock_move_tx($db, $stockistId, $productId, -$qty, 'sale', $operator, $ref);
            $line->bind_param('sisid', $ref, $productId, $productName, $qty, $unit);
            if (!$line->execute()) throw new RuntimeException('stockist_sale_item_failed');
        }
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
        return [true, $ref];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error, 'The sale could not be recorded. No stock was moved.')];
    }
}

/* ---- Transfers between stockists --------------------------------------------------------- */

function stockist_transfer_request(mysqli $db, string $fromId, string $toId, int $productId, int $qty, string $requestedBy, string $note = ''): array
{
    $requestedBy = substr(trim($requestedBy), 0, 110);
    $note = substr(trim($note), 0, 500);
    if ($fromId === '' || $toId === '' || hash_equals($fromId, $toId)) return [false, 'Choose a different stockist to send stock to.'];
    if ($qty <= 0 || $qty > STOCKIST_LINE_MAX_QTY) return [false, 'Enter how many units to transfer.'];
    if ($requestedBy === '') return [false, 'A named requester is required.'];
    $from = stockist_get($db, $fromId);
    $to = stockist_get($db, $toId);
    if (!$from || (string)$from['status'] !== 'active') return [false, 'An active stockist account is required.'];
    if (!$to || (string)$to['status'] !== 'active') return [false, 'The receiving stockist is not active.'];
    if ((string)$from['country_code'] !== (string)$to['country_code']) return [false, 'Transfers are only between stockists in the same country.'];
    if (!stockist_product($db, $productId)) return [false, 'Choose a product from the catalog.'];
    $onHand = stockist_on_hand($db, $fromId, $productId);
    if ($onHand < $qty) return [false, 'You have '.$onHand.' of '.stockist_product_name($db, $productId).' on hand.'];
    $ref = stockist_ref('STR');
    $stmt = $db->prepare("INSERT INTO m_stockist_transfers (transfer_ref,from_stockist_id,to_stockist_id,product_id,qty,status,note,requested_by) VALUES (?,?,?,?,?,'requested',?,?)");
    if (!$stmt) return [false, 'Transfers are unavailable right now.'];
    $stmt->bind_param('sssiiss', $ref, $fromId, $toId, $productId, $qty, $note, $requestedBy);
    if (!$stmt->execute()) return [false, 'The transfer request could not be saved.'];
    return [true, $ref];
}

/* Admin approval moves the stock in one transaction, or refuses if the sender is now short. */
function stockist_transfer_decide(mysqli $db, string $transferRef, string $action, string $operator, string $note = ''): array
{
    $operator = substr(trim($operator), 0, 110);
    $note = substr(trim($note), 0, 500);
    if (!in_array($action, ['approve', 'reject'], true)) return [false, 'Choose approve or reject.'];
    if ($operator === '') return [false, 'A named operator is required.'];
    if ($action === 'reject' && strlen($note) < 3) return [false, 'Give a reason for rejecting the transfer.'];
    if (!$db->begin_transaction()) return [false, 'Could not start the decision.'];
    try {
        $stmt = $db->prepare('SELECT * FROM m_stockist_transfers WHERE transfer_ref=? LIMIT 1 FOR UPDATE');
        if (!$stmt) throw new RuntimeException('stockist_transfers_unavailable');
        $stmt->bind_param('s', $transferRef);
        $stmt->execute();
        $transfer = $stmt->get_result()->fetch_assoc();
        if (!$transfer) throw new RuntimeException('Transfer not found.');
        if ((string)$transfer['status'] !== 'requested') throw new RuntimeException('This transfer is already '.$transfer['status'].'.');
        $status = 'rejected';
        if ($action === 'approve') {
            $fromId = (string)$transfer['from_stockist_id'];
            $toId = (string)$transfer['to_stockist_id'];
            $productId = (int)$transfer['product_id'];
            $qty = (int)$transfer['qty'];
            foreach ([$fromId, $toId] as $id) {
                $stockist = stockist_get($db, $id);
                if (!$stockist || (string)$stockist['status'] !== 'active') throw new RuntimeException('Both stockists must be active to move stock.');
            }
            /* Lock both rows in a fixed order so two opposite transfers cannot deadlock. */
            $order = [$fromId, $toId];
            sort($order, SORT_STRING);
            foreach ($order as $id) stockist_stock_lock_tx($db, $id, $productId);
            stockist_stock_move_tx($db, $fromId, $productId, -$qty, 'transfer_out', $operator, $transferRef);
            stockist_stock_move_tx($db, $toId, $productId, $qty, 'transfer_in', $operator, $transferRef);
            $status = 'approved';
        }
        $update = $db->prepare("UPDATE m_stockist_transfers SET status=?,decided_by=?,decided_at=NOW(),decision_note=? WHERE transfer_ref=? AND status='requested'");
        if (!$update) throw new RuntimeException('stockist_transfers_unavailable');
        $update->bind_param('ssss', $status, $operator, $note, $transferRef);
        if (!$update->execute() || $update->affected_rows !== 1) throw new RuntimeException('stockist_transfer_update_failed');
        if (!$db->commit()) throw new RuntimeException('stockist_commit_failed');
        return [true, 'Transfer '.$status.'.'];
    } catch (Throwable $error) {
        @$db->rollback();
        return [false, stockist_error_message($error, 'The transfer could not be decided. No stock was moved.')];
    }
}

function stockist_transfers(mysqli $db, string $stockistId = '', string $status = '', int $limit = 200): array
{
    $sql = "SELECT t.*,f.name from_name,f.city from_city,r.name to_name,r.city to_city,COALESCE(p.product_name,'') product_name
        FROM m_stockist_transfers t
        LEFT JOIN m_stockists f ON f.stockist_id=t.from_stockist_id
        LEFT JOIN m_stockists r ON r.stockist_id=t.to_stockist_id
        LEFT JOIN eshop_products p ON p.product_id=t.product_id WHERE 1=1";
    $types = '';
    $params = [];
    if ($stockistId !== '') { $sql .= ' AND (t.from_stockist_id=? OR t.to_stockist_id=?)'; $types .= 'ss'; $params[] = $stockistId; $params[] = $stockistId; }
    if ($status !== '') { $sql .= ' AND t.status=?'; $types .= 's'; $params[] = $status; }
    $sql .= ' ORDER BY t.requested_at DESC, t.transfer_ref DESC LIMIT ?';
    $types .= 'i';
    $params[] = max(1, min(1000, $limit));
    $stmt = $db->prepare($sql);
    if (!$stmt) return [];
    $stmt->bind_param($types, ...$params);
    try {
        return stockist_rows($stmt);
    } catch (Throwable $error) {
        return [];
    }
}

/* ---- Admin settings ---------------------------------------------------------------------- */

function stockist_settings_save(mysqli $db, array $input, string $operator, string $reason): array
{
    $operator = substr(trim($operator), 0, 110);
    $reason = trim($reason);
    if ($operator === '') return [false, 'A named operator is required.'];
    if (strlen($reason) < 3) return [false, 'Give a reason for the change.'];
    $minutes = filter_var($input['handover_code_minutes'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 5, 'max_range' => 10080]]);
    if ($minutes === false) return [false, 'The code lifetime must be between 5 and 10,080 minutes.'];
    $fee = $input['delivery_fee_points_per_bottle'] ?? null;
    if (!is_numeric($fee) || (float)$fee < 0 || (float)$fee > 100) return [false, 'The delivery fee must be between 0 and 100 points per bottle.'];
    try {
        setting_save($db, 'stockist.enabled', !empty($input['enabled']), $operator, $reason);
        setting_save($db, 'stockist.handover_code_minutes', (int)$minutes, $operator, $reason);
        setting_save($db, 'stockist.delivery_fee_points_per_bottle', round((float)$fee, 4), $operator, $reason);
    } catch (Throwable $error) {
        return [false, 'The settings could not be saved.'];
    }
    return [true, 'Stockist settings saved.'];
}

/* ---- Reports ----------------------------------------------------------------------------- */

function stockist_report_kinds(): array
{
    return [
        'inventory' => 'Stock on hand',
        'movements' => 'Stock movements',
        'purchases' => 'Stock purchases',
        'handovers' => 'Handovers',
        'sales' => 'Counter sales',
        'transfers' => 'Transfers',
    ];
}

/* One stockist's report rows for a date range (Y-m-d, inclusive). Column names are the CSV headers. */
function stockist_report_rows(mysqli $db, string $stockistId, string $kind, string $from, string $to): array
{
    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : date('Y-m-01');
    $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : date('Y-m-d');
    $start = $from.' 00:00:00';
    $end = date('Y-m-d', (int)strtotime($to.' +1 day')).' 00:00:00';
    $scope = 'stockist:'.$stockistId;
    switch ($kind) {
        case 'inventory':
            $rows = [];
            foreach (stockist_inventory($db, $stockistId) as $row) {
                $rows[] = ['product_id' => $row['product_id'], 'product' => $row['product_name'], 'sku' => $row['sku'], 'units_on_hand' => $row['qty']];
            }
            return $rows;
        case 'movements':
            $sql = "SELECT m.created_at date,m.product_id,COALESCE(p.product_name,'') product,m.delta change_units,m.qty_after units_after,
                    m.reason,m.reference,m.note,m.operator
                FROM m_stockist_movements m LEFT JOIN eshop_products p ON p.product_id=m.product_id
                WHERE m.stockist_id=? AND m.created_at>=? AND m.created_at<? ORDER BY m.id DESC";
            $params = [$stockistId, $start, $end];
            break;
        case 'purchases':
            $sql = "SELECT request_ref,requested_at,status,currency,total_local,payment_method,payment_reference,paid_reference,paid_at,fulfilled_at,
                    (SELECT COALESCE(SUM(i.qty),0) FROM m_stockist_purchase_items i WHERE i.request_ref=p.request_ref) units
                FROM m_stockist_purchases p WHERE stockist_id=? AND requested_at>=? AND requested_at<? ORDER BY requested_at DESC";
            $params = [$stockistId, $start, $end];
            break;
        case 'handovers':
            $sql = "SELECT f.order_ref,f.created_at handed_over_at,o.name buyer,o.currency,o.total,
                    (SELECT COALESCE(SUM(i.qty),0) FROM m_order_items i WHERE i.order_id=o.id) units,f.actor_id handed_over_by
                FROM m_fulfillment_actions f JOIN m_orders o ON o.ref=f.order_ref
                WHERE f.warehouse_scope=? AND f.action_type='handover' AND f.created_at>=? AND f.created_at<? ORDER BY f.id DESC";
            $params = [$scope, $start, $end];
            break;
        case 'sales':
            $sql = "SELECT sale_ref,created_at date,buyer_name,buyer_member_id,price_channel,currency,total_local,
                    (SELECT COALESCE(SUM(i.qty),0) FROM m_stockist_counter_sale_items i WHERE i.sale_ref=s.sale_ref) units,operator
                FROM m_stockist_counter_sales s WHERE stockist_id=? AND created_at>=? AND created_at<? ORDER BY created_at DESC";
            $params = [$stockistId, $start, $end];
            break;
        case 'transfers':
            $sql = "SELECT transfer_ref,requested_at,IF(from_stockist_id=?,'out','in') direction,IF(from_stockist_id=?,to_stockist_id,from_stockist_id) other_stockist,
                    product_id,qty units,status,decided_at,decision_note
                FROM m_stockist_transfers WHERE (from_stockist_id=? OR to_stockist_id=?) AND requested_at>=? AND requested_at<? ORDER BY requested_at DESC";
            $params = [$stockistId, $stockistId, $stockistId, $stockistId, $start, $end];
            break;
        default:
            return [];
    }
    $stmt = $db->prepare($sql);
    if (!$stmt) return [];
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    try {
        return stockist_rows($stmt);
    } catch (Throwable $error) {
        return [];
    }
}

/* CSV text with a header row. Cells that a spreadsheet would run as a formula are prefixed. */
function stockist_csv(array $rows): string
{
    if (!$rows) return '';
    $out = fopen('php://temp', 'r+');
    fputcsv($out, array_keys($rows[0]), ',', '"', '');
    foreach ($rows as $row) {
        $cells = [];
        foreach ($row as $value) {
            $value = (string)$value;
            if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value) && !is_numeric($value)) $value = "'".$value;
            $cells[] = $value;
        }
        fputcsv($out, $cells, ',', '"', '');
    }
    rewind($out);
    $csv = (string)stream_get_contents($out);
    fclose($out);
    return $csv;
}

function stockist_csv_send(string $filename, array $rows): never
{
    $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) ?: 'stockist-report.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Cache-Control: no-store, private');
    echo $rows ? stockist_csv($rows) : "no rows\n";
    exit;
}
