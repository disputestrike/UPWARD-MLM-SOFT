<?php
declare(strict_types=1);

require_once __DIR__.'/orders.php';
require_once __DIR__.'/payment_integrity.php';
require_once __DIR__.'/compensation.php';

/*
 * The paid-order pipeline shared by every payment method.
 *
 *   PayPal         payment_intent_create -> provider order -> payment_finalize_capture
 *   Paystack       payment_intent_create -> paystack_checkout_start -> payment_finalize_paystack
 *   Bank transfer  bank_transfer_reserve (order + stock hold) -> proof -> two-person apply
 *   Earnings       earnings_pay_order_in_full, or a partial amount reserved alongside one of
 *                  the methods above and consumed when that method settles
 *
 * A provider payment settles through payment_intent_settle_tx(): one transaction that
 * writes the order, consumes the stock hold, records compensation facts and the audit
 * events. Refunds project through payment_refund_project_tx() the same way for every method.
 *
 * Unpaid holds (go-live audit 2026-11-12, #60 and #62). Starting a payment takes the bag's stock off
 * sale until it is paid or released. A card attempt (PayPal, Paystack) holds for
 * payment_card_hold_minutes() (60); a bank-transfer reservation for bank_transfer_hold_hours() (48).
 * A hold never carries more than payment_hold_max_per_product() (12) of one product, and a new
 * attempt from the same browser session closes that session's previous open one first
 * (payment_attempt_replace_previous), so retrying does not stack holds.
 */

function payment_currency(): string {
  return function_exists('paypal_currency') ? paypal_currency() : 'USD';
}

/* Why PayPal cannot take payments right now, or '' when it can. Plain words for admin. Checkout offers PayPal only
   when this is '', and the launch checklist shows the same answer. */
function payment_paypal_unavailable_reason(): string {
  if (!checkout_enabled()) return 'Checkout is switched off.';
  if (!function_exists('paypal_ready') || !paypal_ready()) return 'PAYPAL_CLIENT_ID and PAYPAL_SECRET are not both set.';
  if (trim((string)(getenv('PAYPAL_WEBHOOK_ID') ?: '')) === '') return 'PAYPAL_WEBHOOK_ID is not set.';
  if (trim((string)(getenv('PAYPAL_MERCHANT_ID') ?: '')) === '') return 'PAYPAL_MERCHANT_ID is not set.';
  if (app_is_production() && paypal_env() !== 'live') return 'PAYPAL_ENV is not live.';
  return '';
}

function payment_release_ready(): bool {
  return payment_paypal_unavailable_reason() === '';
}

/* Owner switches in Payment settings. Stored as JSON booleans; anything else is off. */
function payment_setting_flag(string $key): bool {
  if (!function_exists('setting')) return false;
  $value = setting($key, false);
  return $value === true || $value === 1 || $value === '1';
}

/* The currency a cart's totals are expressed in. Carts priced per country carry 'currency';
   carts without it are in US dollars (catalogue prices). */
function payment_totals_currency(array $totals): string {
  $currency = strtoupper(trim((string)($totals['currency'] ?? '')));
  return preg_match('/^[A-Z]{3}$/', $currency) ? $currency : 'USD';
}

/* The country an order is placed in, as an m_countries row whose currency is the totals'
   currency: the cart's own country when it names one, else the shopper's country when its
   currency matches, else the first enabled country using that currency. */
function payment_order_country(array $totals): array {
  $currency = payment_totals_currency($totals);
  $named = strtoupper(trim((string)($totals['country_code'] ?? '')));
  if ($named !== '' && function_exists('country_get')) {
    $country = country_get($named);
    if ($country && strtoupper((string)$country['currency']) === $currency) return $country;
  }
  $current = function_exists('country_current') ? country_current() : null;
  if ($current && strtoupper((string)$current['currency']) === $currency) return $current;
  if (function_exists('countries_all')) {
    foreach (countries_all(true) as $country) if (strtoupper((string)$country['currency']) === $currency) return $country;
  }
  $fallback = function_exists('country_fallback') ? country_fallback() : ['country_code'=>'US','currency'=>'USD','commission_rate'=>'1','sales_rate'=>'1'];
  $fallback['currency'] = $currency;
  return $fallback;
}

/* States offered as a list at checkout. Nigeria: the 36 states and the FCT. Other countries
   type their state or region. */
function checkout_states_for(string $countryCode): array {
  if (strtoupper($countryCode) === 'US') return array_keys(shipping_us_states());   /* two-letter codes; checkout shows the names */
  if (strtoupper($countryCode) !== 'NG') return [];
  return ['Abia','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu',
    'Federal Capital Territory','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo',
    'Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'];
}

/* ---- One payment route per launch country ------------------------------------------------
   The United States and Nigeria are kept completely apart (owner, 2026-12-02): a US order is paid in dollars through
   PayPal and nothing else; a Nigerian order is paid in naira through Paystack, bank transfer or (for a Brand Partner)
   their earnings, and never through PayPal. The rule is by country, on top of the currency rules, so a wrong tick in
   Admin > Payment settings cannot cross the two. A country not listed here keeps the currency rules alone.
   Checked where the methods are listed (payment_methods_for) and again where each payment starts. */
function payment_method_allowed_in(string $method, string $countryCode): bool {
  static $routes = ['US' => ['paypal'], 'NG' => ['paystack', 'bank_transfer', 'earnings']];
  $countryCode = strtoupper(trim($countryCode));
  return !isset($routes[$countryCode]) || in_array($method, $routes[$countryCode], true);
}

/* ---- Payment methods offered at checkout ------------------------------------------------
   $country is the order country (an m_countries row); its currency is the order currency.
   Returns the methods that can take this order right now, in display order. */
function payment_methods_for(array $country, float $total, bool $isPartner): array {
  $currency = strtoupper(trim((string)($country['currency'] ?? '')));
  $countryCode = strtoupper(trim((string)($country['country_code'] ?? '')));
  if ($total <= 0 || !preg_match('/^[A-Z]{3}$/', $currency)) return [];
  $methods = [];
  if (function_exists('paystack_ready') && paystack_ready() && in_array($currency, paystack_currencies(), true)) {
    $methods[] = ['method'=>'paystack','label'=>'Pay with card, bank or USSD','description'=>'Secure payment through Paystack. You are sent to Paystack to pay and brought straight back.','currency'=>$currency];
  }
  if ($currency === 'USD' && strtoupper(payment_currency()) === 'USD' && payment_release_ready()) {
    $methods[] = ['method'=>'paypal','label'=>'PayPal or card','description'=>'Pay with PayPal or any major card. No PayPal account needed.','currency'=>$currency];
  }
  if (function_exists('bank_transfer_enabled') && bank_transfer_enabled() && function_exists('bank_account_for') && bank_account_for($countryCode, $currency)) {
    $hours = function_exists('bank_transfer_hold_hours') ? bank_transfer_hold_hours() : 48;
    $methods[] = ['method'=>'bank_transfer','label'=>'Pay by bank transfer','description'=>'We reserve your order and show the account and a payment reference. Transfer within '.$hours.' hours and upload your proof of payment.','currency'=>$currency];
  }
  if ($isPartner && earnings_checkout_enabled()) {
    $methods[] = ['method'=>'earnings','label'=>'Pay from my earnings','description'=>'Use your available Brand Partner earnings balance for all or part of this order.','currency'=>$currency];
  }
  return array_values(array_filter($methods, static fn(array $m): bool => payment_method_allowed_in((string)$m['method'], $countryCode)));
}

/* ---- Launch checklist: getting paid -----------------------------------------------------------
   The "Getting paid" rows of Admin > Launch checklist, as [label, ok, note]. Every row asks what checkout asks when
   it decides which methods to offer: paystack_unavailable_reason(), payment_paypal_unavailable_reason(),
   bank_transfer_enabled() with bank_account_for(), and payment_methods_for() for each country that can buy. The
   checklist therefore cannot be green while checkout offers no way to pay (go-live audit 2026-11-12, payments #1).
   $countries are the enabled m_countries rows. */
function launch_payment_rows(array $countries): array {
  $paystackWhy = function_exists('paystack_unavailable_reason') ? paystack_unavailable_reason() : 'Paystack is not available on this server.';
  $paypalWhy = payment_paypal_unavailable_reason();
  /* the checklist is for going live: sandbox keys keep this row red on every server, as before */
  if ($paypalWhy === '' && function_exists('paypal_env') && paypal_env() !== 'live') $paypalWhy = 'PAYPAL_ENV is not live.';
  $bankOn = function_exists('bank_transfer_enabled') && bank_transfer_enabled();
  $labels = ['paystack'=>'Paystack', 'paypal'=>'PayPal', 'bank_transfer'=>'bank transfer'];
  $bankCountries = []; $covered = []; $uncovered = [];
  foreach ($countries as $country) {
    $code = strtoupper(trim((string)($country['country_code'] ?? ''))); $currency = strtoupper(trim((string)($country['currency'] ?? '')));
    $name = trim((string)($country['name'] ?? '')) ?: $code;
    if (function_exists('bank_account_for') && bank_account_for($code, $currency)) $bankCountries[] = $name;
    $offered = [];
    foreach (payment_methods_for($country, 1.0, false) as $method) if (isset($labels[$method['method']])) $offered[] = $labels[$method['method']];
    if ($offered) $covered[] = $name.' ('.implode(', ', $offered).')'; else $uncovered[] = $name;
  }
  if (!$bankOn) $bankWhy = '"Pay by bank transfer" is switched off in Payment settings.';
  elseif (!$bankCountries) $bankWhy = 'No approved bank account for a country that can buy. Add one in Payment settings; a second operator approves it.';
  else $bankWhy = 'Approved account for '.implode(', ', $bankCountries).'.';
  if (!$countries) $coverWhy = 'No country is approved to buy yet (Admin > Countries & rates).';
  elseif ($uncovered) $coverWhy = 'No way to pay in '.implode(', ', $uncovered).': shoppers there can only reserve an order.'.($covered ? ' Working: '.implode('; ', $covered).'.' : '');
  else $coverWhy = implode('; ', $covered).'.';
  return [
    ['Paystack: PAYSTACK_SECRET_KEY and PAYSTACK_PUBLIC_KEY (live), and "Offer Paystack" on in Payment settings', $paystackWhy === '', $paystackWhy !== '' ? $paystackWhy : 'Card and transfer payments in Nigeria (and Ghana, Côte d\'Ivoire).'],
    ['PayPal: PAYPAL_CLIENT_ID, PAYPAL_SECRET, PAYPAL_WEBHOOK_ID, PAYPAL_MERCHANT_ID, PAYPAL_ENV=live', $paypalWhy === '', $paypalWhy !== '' ? $paypalWhy : 'US dollar payments.'],
    ['Bank transfer: switched on, with an approved bank account (Admin > Payment settings)', $bankOn && (bool)$bankCountries, $bankWhy],
    ['Every country that can buy has a way to pay', (bool)$countries && !$uncovered, $coverWhy],
  ];
}

/* ---- Limits on unpaid holds -------------------------------------------------------------- */

/* Minutes an unpaid PayPal or Paystack attempt keeps its stock (setting payments.card_hold_minutes, default 60). */
function payment_card_hold_minutes(): int {
  $minutes = function_exists('setting') ? setting('payments.card_hold_minutes', 60) : 60;
  return is_numeric($minutes) ? max(15, min(720, (int)$minutes)) : 60;
}

/* The most of one product an unpaid hold may carry (setting payments.hold_max_per_product, default 12). */
function payment_hold_max_per_product(): int {
  $max = function_exists('setting') ? setting('payments.hold_max_per_product', 12) : 12;
  return is_numeric($max) ? max(1, min(100, (int)$max)) : 12;
}

/* The first bag line over the limit, as ['name','qty','max'], or null when the bag fits. Lines of the same product
   count together. */
function payment_hold_limit_item(array $totals): ?array {
  $max = payment_hold_max_per_product();
  $perProduct = [];
  foreach ((array)($totals['items'] ?? []) as $item) {
    $productId = (int)($item['product_id'] ?? 0);
    $perProduct[$productId] = ($perProduct[$productId] ?? 0) + (int)($item['qty'] ?? 0);
    if ($perProduct[$productId] > $max) return ['name'=>(string)($item['name'] ?? 'one product'), 'qty'=>$perProduct[$productId], 'max'=>$max];
  }
  return null;
}

/* What the shopper is told when a bag line is over the limit; '' when the bag fits. */
function payment_hold_limit_message(array $totals): string {
  $over = payment_hold_limit_item($totals);
  if ($over === null) return '';
  $support = function_exists('company_setting') ? trim((string)company_setting('support_email')) : '';
  return 'One order can hold up to '.$over['max'].' of each product, and your bag has '.$over['qty'].' of '.$over['name'].'. Lower it to '.$over['max'].' in your bag to pay now.'
    .($support !== '' ? ' For a larger order, write to '.$support.'.' : '');
}

/* Which bag line cannot be supplied right now, as plain words for the shopper, or '' when every line is in stock.
   Read without locks, after a hold failed for stock, so the page can say which item ran out (audit #61). A pack is
   checked through its bottles. */
function payment_stock_shortfall_message(array $totals): string {
  $db = orders_db();
  if (!$db) return '';
  $need = []; $names = [];
  foreach ((array)($totals['items'] ?? []) as $item) {
    $line = [(int)($item['product_id'] ?? 0) => (int)($item['qty'] ?? 0)];
    $expanded = function_exists('pack_expand_map') ? pack_expand_map($line) : $line;
    foreach ($expanded as $productId => $qty) {
      $need[$productId] = ($need[$productId] ?? 0) + (int)$qty;
      $names[$productId][(string)($item['name'] ?? '')] = true;
    }
  }
  foreach ($need as $productId => $qty) {
    $stmt = mysqli_prepare($db, 'SELECT product_name,CAST(qty AS SIGNED) available FROM eshop_products WHERE product_id=? LIMIT 1');
    if (!$stmt) return '';
    mysqli_stmt_bind_param($stmt, 'i', $productId);
    if (!mysqli_stmt_execute($stmt)) return '';
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $available = max(0, (int)($row['available'] ?? 0));
    if ($available >= $qty) continue;
    $bottle = trim((string)($row['product_name'] ?? '')) ?: 'One item';
    $lines = array_keys($names[$productId] ?? []);
    $inPack = count($lines) > 0 && stripos((string)$lines[0], $bottle) === false;   /* the bag line is a pack that contains this bottle */
    $what = $inPack ? $bottle.' (in '.$lines[0].')' : $bottle;
    if ($available === 0) return $what.' has just sold out. Remove it from your bag to go on with the rest of your order.';
    return 'Only '.$available.' of '.$what.' '.($available === 1 ? 'is' : 'are').' left, and your bag has '.$qty.'. Lower the quantity in your bag to go on.';
  }
  return '';
}

/* "Please try again in about N minutes." for a rate limit that has been reached: m_rate holds when its window ends
   (go-live audit 2026-11-12, #125: "wait a moment" could mean an hour). */
function payment_rate_wait_text(string $key): string {
  $minutes = 60;
  $db = orders_db();
  $stmt = $db ? mysqli_prepare($db, 'SELECT GREATEST(1,CEIL(TIMESTAMPDIFF(SECOND,NOW(),reset_at)/60)) FROM m_rate WHERE rkey=? AND reset_at>=NOW() LIMIT 1') : null;
  if ($stmt) {
    $k = substr($key, 0, 160);
    mysqli_stmt_bind_param($stmt, 's', $k);
    if (mysqli_stmt_execute($stmt) && ($row = mysqli_fetch_row(mysqli_stmt_get_result($stmt)))) $minutes = max(1, min(60, (int)$row[0]));
  }
  return 'Please try again in about '.$minutes.' minute'.($minutes === 1 ? '' : 's').'.';
}

/* ---- One open card attempt per browser session -------------------------------------------- */

/* Remember the attempt this session has just started. */
function payment_attempt_remember(string $intentRef): void {
  if (session_status() === PHP_SESSION_ACTIVE && preg_match('/^PI-[A-F0-9]{24}$/', $intentRef)) $_SESSION['m_open_intent'] = $intentRef;
}

/* The open (unpaid, not yet closed) attempt this session started earlier, or null. */
function payment_attempt_previous(): ?array {
  $ref = (string)($_SESSION['m_open_intent'] ?? '');
  $db = orders_db();
  if (!$db || !preg_match('/^PI-[A-F0-9]{24}$/', $ref)) return null;
  $stmt = mysqli_prepare($db, "SELECT id,intent_ref,order_ref,provider,provider_order_id,status FROM m_payment_intents WHERE intent_ref=? AND provider IN ('paypal','paystack') LIMIT 1");
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $ref);
  if (!mysqli_stmt_execute($stmt)) return null;
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  return ($row && in_array((string)$row['status'], ['initiating','awaiting_capture'], true)) ? $row : null;
}

/*
 * Before a new card attempt starts: close the one this session left open, so its stock goes back on sale and the new
 * attempt is the only hold (audit #62). A Paystack attempt is first checked with Paystack: when it was in fact paid,
 * it becomes the order and no second payment is started (audit #63).
 * Returns ['paid' => order ref] when the earlier attempt turned out to be paid, else [] (nothing open, or closed).
 */
function payment_attempt_replace_previous(): array {
  $previous = payment_attempt_previous();
  if (!$previous) return [];
  $ref = (string)$previous['intent_ref'];
  if ((string)$previous['provider'] === 'paystack' && (string)$previous['status'] === 'awaiting_capture' && function_exists('paystack_settle_if_paid')) {
    $paid = paystack_settle_if_paid($ref);
    if (!empty($paid['paid'])) { unset($_SESSION['m_open_intent']); return ['paid'=>(string)$paid['ref']]; }
    if (!empty($paid['pending'])) return [];   /* Paystack still has it in hand or could not be asked: leave it to settle or expire */
  }
  payment_intent_fail($ref, 'replaced_by_new_attempt');
  unset($_SESSION['m_open_intent']);
  return [];
}

/* Record which attempt took over from a closed one, so a late payment for the old attempt can tell whether the
   shopper has since paid the new one. */
function payment_attempt_link_successor(string $closedRef, string $newRef): void {
  $db = orders_db();
  if (!$db || !preg_match('/^PI-[A-F0-9]{24}$/', $closedRef) || !preg_match('/^PI-[A-F0-9]{24}$/', $newRef)) return;
  $code = 'replaced_by:'.$newRef;
  $stmt = mysqli_prepare($db, "UPDATE m_payment_intents SET failure_code=? WHERE intent_ref=? AND status='failed' AND failure_code='replaced_by_new_attempt'");
  if ($stmt) { mysqli_stmt_bind_param($stmt, 'ss', $code, $closedRef); @mysqli_stmt_execute($stmt); }
}

/* Has an attempt that replaced this closed one (directly or through later retries) been paid? */
function payment_attempt_successor_paid(mysqli $db, array $intent): bool {
  $code = (string)($intent['failure_code'] ?? '');
  for ($step = 0; $step < 12 && preg_match('/^replaced_by:(PI-[A-F0-9]{24})$/', $code, $m); $step++) {
    $stmt = mysqli_prepare($db, 'SELECT status,failure_code FROM m_payment_intents WHERE intent_ref=? LIMIT 1');
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, 's', $m[1]);
    if (!mysqli_stmt_execute($stmt)) return false;
    $next = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$next) return false;
    if (in_array((string)$next['status'], ['captured','manual_review'], true)) return true;
    $code = (string)$next['failure_code'];
  }
  return false;
}

function inventory_hold_for_intent(mysqli $db, int $intentId, array $items, bool $enforceLimit=true): void {
  $combined = [];
  /* The limit is for holds a shopper can leave unpaid. A saved card charged at once and "Pay now" on an order that
     already exists pass false. */
  $holdMax = $enforceLimit ? payment_hold_max_per_product() : 100;
  foreach ($items as $item) {
    $productId = (int)($item['product_id'] ?? 0);
    $qty = (int)($item['qty'] ?? 0);
    if ($productId <= 0 || $qty <= 0 || $qty > 100) {
      throw new RuntimeException('inventory_item_invalid');
    }
    $combined[$productId] = ($combined[$productId] ?? 0) + $qty;
    if ($combined[$productId] > 100) throw new RuntimeException('inventory_quantity_invalid');
    if ($combined[$productId] > $holdMax) throw new RuntimeException('hold_quantity_limit');   /* the page checks first and names the item */
  }
  if (!$combined) throw new RuntimeException('inventory_empty');
  ksort($combined, SORT_NUMERIC);
    if (function_exists('pack_expand_map')) $combined = pack_expand_map($combined);   /* a pack is its bottles in stock terms */

  foreach ($combined as $productId=>$qty) {
    $lock = mysqli_prepare($db, 'SELECT CAST(qty AS SIGNED) available FROM eshop_products WHERE product_id=? LIMIT 1 FOR UPDATE');
    if (!$lock) throw new RuntimeException('inventory_prepare_failed');
    mysqli_stmt_bind_param($lock, 'i', $productId);
    if (!mysqli_stmt_execute($lock)) throw new RuntimeException('inventory_lock_failed');
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
    if (!$product || (int)$product['available'] < $qty) {
      throw new RuntimeException('inventory_unavailable');
    }
    $decrement = mysqli_prepare($db, 'UPDATE eshop_products SET qty=CAST(qty AS SIGNED)-? WHERE product_id=? AND CAST(qty AS SIGNED)>=?');
    mysqli_stmt_bind_param($decrement, 'iii', $qty, $productId, $qty);
    if (!mysqli_stmt_execute($decrement) || mysqli_stmt_affected_rows($decrement) !== 1) {
      throw new RuntimeException('inventory_reserve_race');
    }
    if (function_exists('stock_movement_log_tx')) stock_movement_log_tx($db, $productId, -$qty, 'checkout_hold', 'system:checkout', 'intent:'.$intentId);
    $reserve = mysqli_prepare($db, "INSERT INTO m_inventory_reservations
      (payment_intent_id,product_id,qty,status,expires_at)
      SELECT ?,?,?,'held',expires_at FROM m_payment_intents WHERE id=?");
    mysqli_stmt_bind_param($reserve, 'iiii', $intentId, $productId, $qty, $intentId);
    if (!mysqli_stmt_execute($reserve)) throw new RuntimeException('inventory_reservation_insert_failed');
  }
}

function inventory_release_intent(mysqli $db, int $intentId): void {
  $select = mysqli_prepare($db, "SELECT id,product_id,qty FROM m_inventory_reservations
    WHERE payment_intent_id=? AND status='held' ORDER BY product_id FOR UPDATE");
  mysqli_stmt_bind_param($select, 'i', $intentId);
  if (!mysqli_stmt_execute($select)) throw new RuntimeException('inventory_release_lock_failed');
  $rows = mysqli_stmt_get_result($select);
  while ($row = mysqli_fetch_assoc($rows)) {
    $productId = (int)$row['product_id'];
    $qty = (int)$row['qty'];
    $restore = mysqli_prepare($db, 'UPDATE eshop_products SET qty=CAST(qty AS SIGNED)+? WHERE product_id=?');
    mysqli_stmt_bind_param($restore, 'ii', $qty, $productId);
    if (!mysqli_stmt_execute($restore) || mysqli_stmt_affected_rows($restore) !== 1) {
      throw new RuntimeException('inventory_release_failed');
    }
    if (function_exists('stock_movement_log_tx')) stock_movement_log_tx($db, $productId, $qty, 'checkout_hold_released', 'system:checkout', 'intent:'.$intentId);
    $reservationId = (int)$row['id'];
    $released = mysqli_prepare($db, "UPDATE m_inventory_reservations
      SET status='released',released_at=NOW() WHERE id=? AND status='held'");
    mysqli_stmt_bind_param($released, 'i', $reservationId);
    if (!mysqli_stmt_execute($released) || mysqli_stmt_affected_rows($released) !== 1) {
      throw new RuntimeException('inventory_release_claim_failed');
    }
  }
}

/* Take back the stock of an attempt whose hold was released (it expired or was closed), inside the caller's
   transaction, because its payment has arrived after all. All or nothing: true when every product was still in
   stock and is held again, false (nothing changed) when any is short. */
function inventory_rehold_intent(mysqli $db, int $intentId): bool {
  $select = mysqli_prepare($db, "SELECT id,product_id,qty FROM m_inventory_reservations WHERE payment_intent_id=? AND status='released' ORDER BY product_id FOR UPDATE");
  if (!$select) throw new RuntimeException('inventory_rehold_prepare_failed');
  mysqli_stmt_bind_param($select, 'i', $intentId);
  if (!mysqli_stmt_execute($select)) throw new RuntimeException('inventory_rehold_lock_failed');
  $rows = [];
  $result = mysqli_stmt_get_result($select);
  while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;
  if (!$rows) return false;
  foreach ($rows as $row) {   /* lock every product and check before anything moves */
    $productId = (int)$row['product_id'];
    $lock = mysqli_prepare($db, 'SELECT CAST(qty AS SIGNED) available FROM eshop_products WHERE product_id=? LIMIT 1 FOR UPDATE');
    if (!$lock) throw new RuntimeException('inventory_rehold_prepare_failed');
    mysqli_stmt_bind_param($lock, 'i', $productId);
    if (!mysqli_stmt_execute($lock)) throw new RuntimeException('inventory_rehold_lock_failed');
    $product = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
    if (!$product || (int)$product['available'] < (int)$row['qty']) return false;
  }
  foreach ($rows as $row) {
    $productId = (int)$row['product_id']; $qty = (int)$row['qty']; $reservationId = (int)$row['id'];
    $decrement = mysqli_prepare($db, 'UPDATE eshop_products SET qty=CAST(qty AS SIGNED)-? WHERE product_id=? AND CAST(qty AS SIGNED)>=?');
    mysqli_stmt_bind_param($decrement, 'iii', $qty, $productId, $qty);
    if (!mysqli_stmt_execute($decrement) || mysqli_stmt_affected_rows($decrement) !== 1) throw new RuntimeException('inventory_rehold_race');
    if (function_exists('stock_movement_log_tx')) stock_movement_log_tx($db, $productId, -$qty, 'checkout_hold_late_payment', 'system:checkout', 'intent:'.$intentId);
    $held = mysqli_prepare($db, "UPDATE m_inventory_reservations SET status='held',released_at=NULL WHERE id=? AND status='released'");
    mysqli_stmt_bind_param($held, 'i', $reservationId);
    if (!mysqli_stmt_execute($held) || mysqli_stmt_affected_rows($held) !== 1) throw new RuntimeException('inventory_rehold_claim_failed');
  }
  return true;
}

function inventory_consume_intent(mysqli $db, int $intentId): void {
  $consume = mysqli_prepare($db, "UPDATE m_inventory_reservations
    SET status='consumed',consumed_at=NOW()
    WHERE payment_intent_id=? AND status='held'");
  mysqli_stmt_bind_param($consume, 'i', $intentId);
  if (!mysqli_stmt_execute($consume) || mysqli_stmt_affected_rows($consume) < 1) {
    throw new RuntimeException('inventory_reservation_missing');
  }
}

/* What a server Purchase needs when PayPal or Paystack confirms this payment later, with no browser in front of it
   (ad_purchase_signal in inc/track_php.php): the shopper's choice on the cookie notice now ('accepted', or 'declined'
   when they declined, have not chosen, or send Global Privacy Control) and, only when they accepted, Meta's browser
   cookies (_fbp, _fbc), their network address and browser. The visit's ad click ids go on the intent as they go on
   the order. Best effort: a database without these columns (migration 068 not run yet) loses only them, never the
   payment. $shopper false (a Smartship renewal, charged by the scheduler or by an operator's Retry in Admin, never in
   the customer's own visit): 'declined' and nothing from this request, whose cookies and browser are not the customer's. */
function payment_intent_ad_context(bool $shopper = true): array {
  $accepted = $shopper && function_exists('analytics_consent_granted') && analytics_consent_granted();
  if (!$accepted) return ['consent'=>'declined', 'fbp'=>null, 'fbc'=>null, 'ip'=>null, 'ua'=>null];
  $cookie = static function (string $name, int $max): ?string {
    $value = substr((string)preg_replace('/[^A-Za-z0-9._-]/', '', (string)($_COOKIE[$name] ?? '')), 0, $max);
    return preg_match('/^fb\.\d\.\d{10,13}\./', $value) ? $value : null;
  };
  $ip = function_exists('client_ip') ? (string)client_ip() : '';
  $ua = trim(substr((string)preg_replace('/[\x00-\x1F\x7F]/', '', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 512));
  return ['consent'=>'accepted', 'fbp'=>$cookie('_fbp', 255), 'fbc'=>$cookie('_fbc', 512),
    'ip'=>($ip !== '' && $ip !== '0.0.0.0') ? $ip : null, 'ua'=>$ua !== '' ? $ua : null];
}
function payment_intent_save_ad_context(mysqli $db, int $intentId, array $attribution, bool $shopper = true): void {
  $ctx = payment_intent_ad_context($shopper);
  $stmt = @mysqli_prepare($db, 'UPDATE m_payment_intents SET ad_consent=?,ad_fbp=?,ad_fbc=?,ad_client_ip=?,ad_user_agent=? WHERE id=?');
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'sssssi', $ctx['consent'], $ctx['fbp'], $ctx['fbc'], $ctx['ip'], $ctx['ua'], $intentId);
    @mysqli_stmt_execute($stmt);
  }
  if (function_exists('attribution_save_click_ids')) attribution_save_click_ids($db, 'm_payment_intents', 'id', $intentId, $attribution);
}

/* Store an immutable intent and hold its stock inside the caller's transaction.
   $options: expected_amount (the amount the provider must collect; default the cart total),
   order_ref, status (default 'initiating'), expires_hours (bank transfer) or expires_minutes
   (default payment_card_hold_minutes(), 60), earnings (a quote from earnings_checkout_quote()
   plus participant_id/person_ref; that part is reserved here). */
function payment_intent_insert_tx(mysqli $db, array $totals, array $customer, string $provider, string $currency, array $options=[]): array {
  if (empty($totals['items']) || !is_array($totals['items'])) throw new RuntimeException('intent_items_missing');
  if (!in_array($provider, ['paypal','paystack','bank_transfer'], true)) throw new RuntimeException('intent_provider_invalid');
  $totalMinor = payment_minor_units($totals['total'] ?? null);
  if ($totalMinor === null || $totalMinor <= 0) throw new RuntimeException('intent_total_invalid');
  $earnings = is_array($options['earnings'] ?? null) ? $options['earnings'] : null;
  $earningsMinor = $earnings ? (payment_minor_units($earnings['apply_local'] ?? null) ?? -1) : 0;
  if ($earningsMinor < 0 || $earningsMinor >= $totalMinor) throw new RuntimeException('intent_earnings_invalid');
  $expectedMinor = array_key_exists('expected_amount', $options) ? payment_minor_units($options['expected_amount']) : $totalMinor - $earningsMinor;
  if ($expectedMinor === null || $expectedMinor <= 0 || $expectedMinor + $earningsMinor !== $totalMinor) throw new RuntimeException('intent_expected_invalid');
  $currency = strtoupper(trim($currency));
  if (!preg_match('/^[A-Z]{3}$/', $currency)) throw new RuntimeException('intent_currency_invalid');
  $email = strtolower(trim((string)($customer['email'] ?? '')));
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('intent_email_invalid');

  $intentRef = 'PI-'.strtoupper(bin2hex(random_bytes(12)));
  $orderRef = strtoupper(trim((string)($options['order_ref'] ?? ''))) ?: order_ref();
  $idempotencyKey = hash('sha256', $intentRef.'|'.$orderRef.'|'.bin2hex(random_bytes(16)));
  $customer['email'] = $email;
  if (!isset($customer['ambassador_ref'])) $customer['ambassador_ref'] = substr((string)($_SESSION['mref'] ?? ''), 0, 40);
  $status = (string)($options['status'] ?? 'initiating');
  if (!in_array($status, ['initiating','awaiting_transfer'], true)) throw new RuntimeException('intent_status_invalid');
  $holdMinutes = isset($options['expires_hours'])
    ? max(1, min(336, (int)$options['expires_hours'])) * 60
    : max(5, min(720, (int)($options['expires_minutes'] ?? payment_card_hold_minutes())));

  $cartJson = json_encode($totals, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  $customerJson = json_encode($customer, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  /* A Smartship renewal (smartship_build_totals) is not started in the customer's visit: the request's visit
     attribution, cookie choice and browser belong to no one (the scheduler) or to the operator who pressed Retry. */
  $shopper = empty($totals['smartship_renewal_of']);
  $attribution = ($shopper && function_exists('attribution')) ? attribution() : [];
  $attributionJson = json_encode($attribution, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  if ($cartJson === false || $customerJson === false || $attributionJson === false) throw new RuntimeException('intent_snapshot_invalid');

  $expected = $expectedMinor / 100;
  $stmt = mysqli_prepare($db, "INSERT INTO m_payment_intents
    (intent_ref,order_ref,provider,idempotency_key,expected_amount,currency,cart_snapshot,customer_snapshot,attribution_snapshot,status,expires_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,DATE_ADD(NOW(),INTERVAL ? MINUTE))");
  if (!$stmt) throw new RuntimeException('intent_prepare_failed');
  mysqli_stmt_bind_param($stmt, 'ssssdsssssi', $intentRef, $orderRef, $provider, $idempotencyKey, $expected, $currency, $cartJson, $customerJson, $attributionJson, $status, $holdMinutes);
  if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('intent_insert_failed');
  $intentId = (int)mysqli_insert_id($db);
  payment_intent_save_ad_context($db, $intentId, $attribution, $shopper);
  inventory_hold_for_intent($db, $intentId, $totals['items'], empty($options['no_hold_limit']) && empty($totals['pays_order_ref']));
  if ($earnings) earnings_reserve_tx($db, $orderRef, $earnings, $currency);

  return [
    'id' => $intentId,
    'intent_ref' => $intentRef,
    'order_ref' => $orderRef,
    'provider' => $provider,
    'idempotency_key' => $idempotencyKey,
    'expected_amount' => $expected,
    'earnings_amount' => $earningsMinor / 100,
    'currency' => $currency,
  ];
}

/* $provider is 'paypal' (default, USD) or 'paystack'; $currency overrides the PayPal
   currency for providers that charge the order's own currency. */
function payment_intent_create(array $totals, array $customer, string $provider='paypal', string $currency='', array $options=[]): ?array {
  $db = orders_db();
  if (!$db || empty($totals['items']) || !is_array($totals['items'])) return null;
  if (!in_array($provider, ['paypal','paystack'], true)) return null;
  $currency = strtoupper(trim($currency));
  if ($currency === '') $currency = payment_currency();
  $GLOBALS['upward_intent_create_error'] = '';
  if (!mysqli_begin_transaction($db)) { $GLOBALS['upward_intent_create_error'] = 'transaction_start_failed'; return null; }
  try {
    $intent = payment_intent_insert_tx($db, $totals, $customer, $provider, $currency, $options);
    if (!mysqli_commit($db)) throw new RuntimeException('intent_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    $GLOBALS['upward_intent_create_error'] = $error->getMessage();
    return null;
  }
  return $intent;
}

/* Why the last payment_intent_create() returned null ('' when it did not): 'inventory_unavailable',
   'hold_quantity_limit', 'intent_snapshot_invalid', ... */
function payment_intent_create_error(): string {
  $code = (string)($GLOBALS['upward_intent_create_error'] ?? '');
  return $code === 'inventory_reserve_race' ? 'inventory_unavailable' : $code;
}

/* What the shopper is told when a card payment could not be prepared. $totals is the bag it was for. Always says
   that nothing was charged, and names the item when stock is the reason (audit #61). */
function payment_start_failure_message(string $code, array $totals): string {
  if ($code === 'hold_quantity_limit') { $message = payment_hold_limit_message($totals); if ($message !== '') return $message; }
  if (in_array($code, ['inventory_unavailable','inventory_reserve_race'], true)) {
    $which = payment_stock_shortfall_message($totals);
    return ($which !== '' ? $which : 'An item in your bag has just sold out. Check your bag, then try again.').' Nothing has been charged.';
  }
  if ($code === 'intent_snapshot_invalid') return 'We could not read part of your name or address. Type it again without symbols or emoji, then try again. Nothing has been charged.';
  return '';
}

function payment_intent_attach_provider_order(string $intentRef, string $providerOrderId): bool {
  $db = orders_db();
  $providerOrderId = trim($providerOrderId);
  if (!$db || !preg_match('/^[A-Za-z0-9_-]{8,80}$/', $providerOrderId)) return false;
  $stmt = mysqli_prepare($db, "UPDATE m_payment_intents
    SET provider_order_id=?,status='awaiting_capture'
    WHERE intent_ref=? AND provider='paypal' AND status='initiating' AND provider_order_id IS NULL");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'ss', $providerOrderId, $intentRef);
  return mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
}

function payment_intent_fail(string $intentRef, string $failureCode): void {
  $db = orders_db();
  if (!$db || !mysqli_begin_transaction($db)) return;
  $failureCode = substr($failureCode, 0, 80);
  try {
    $lock = mysqli_prepare($db, 'SELECT id,order_ref,status FROM m_payment_intents WHERE intent_ref=? LIMIT 1 FOR UPDATE');
    mysqli_stmt_bind_param($lock, 's', $intentRef);
    if (!mysqli_stmt_execute($lock)) throw new RuntimeException('intent_fail_lock');
    $intent = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
    if (!$intent || in_array($intent['status'], ['captured','manual_review','failed'], true)) {
      mysqli_rollback($db);
      return;
    }
    $intentId = (int)$intent['id'];
    inventory_release_intent($db, $intentId);
    earnings_release_tx($db, (string)$intent['order_ref'], 'intent_failed');
    $stmt = mysqli_prepare($db, "UPDATE m_payment_intents SET status='failed',failure_code=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'si', $failureCode, $intentId);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('intent_fail_update');
    mysqli_commit($db);
  } catch (Throwable $error) {
    @mysqli_rollback($db);
  }
}

/* The intent lookup that tells a failed query from a missing row: ['ok' => false] when the query could not run, else
   ['ok' => true, 'row' => the intent or null]. A webhook must not treat "could not look" as "no such order". */
function payment_intent_lookup(mysqli $db, string $providerOrderId, string $provider='paypal'): array {
  $stmt = mysqli_prepare($db, "SELECT * FROM m_payment_intents WHERE provider=? AND provider_order_id=? LIMIT 1");
  if (!$stmt) return ['ok'=>false, 'row'=>null];
  mysqli_stmt_bind_param($stmt, 'ss', $provider, $providerOrderId);
  if (!mysqli_stmt_execute($stmt)) return ['ok'=>false, 'row'=>null];
  $result = mysqli_stmt_get_result($stmt);
  if ($result === false) return ['ok'=>false, 'row'=>null];
  return ['ok'=>true, 'row'=>(mysqli_fetch_assoc($result) ?: null)];
}

function payment_intent_load(mysqli $db, string $providerOrderId, bool $forUpdate=false, string $provider='paypal'): ?array {
  $sql = "SELECT * FROM m_payment_intents WHERE provider=? AND provider_order_id=? LIMIT 1";
  if ($forUpdate) $sql .= ' FOR UPDATE';
  $stmt = mysqli_prepare($db, $sql);
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 'ss', $provider, $providerOrderId);
  if (!mysqli_stmt_execute($stmt)) return null;
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  return $row ?: null;
}

/* Releases stock (and any earnings reserved with it) for PayPal and Paystack intents that
   were never paid. Bank-transfer holds have their own longer clock (bank_transfer_release_expired).
   A Paystack attempt is not closed on the clock alone: Paystack is asked first whether it was paid
   (the webhook may never have reached us; go-live audit 2026-11-12, #85). Paid: it becomes the order.
   Still in progress at Paystack, or Paystack cannot be reached: it is left for the next run, for at
   most a day past its expiry, and then failed as 'intent_expired_unconfirmed' (Paystack never said it
   was unpaid; a Smartship renewal in that state waits for a person: smartship_intent_unanswered).
   $log, when given, receives one line per attempt that turned out paid. */
function payment_release_expired_intents(int $limit=50, ?array &$log=null): int {
  $db = orders_db();
  if (!$db) return 0;
  $limit = max(1, min(200, $limit));
  $result = mysqli_query($db, "SELECT id,provider,provider_order_id,status,(expires_at<NOW()-INTERVAL 1 DAY) long_overdue FROM m_payment_intents
    WHERE status IN ('initiating','awaiting_capture') AND expires_at<NOW()
    ORDER BY id LIMIT {$limit}");
  if (!$result) return 0;
  $ids = [];
  $unconfirmed = [];   /* intent id => true: sent to Paystack, and Paystack never said it was unpaid */
  $canAskPaystack = function_exists('paystack_settle_if_paid') && function_exists('paystack_secret_key') && paystack_secret_key() !== '';
  $paystackDown = false;   /* once Paystack has not answered, the rest of this run's attempts wait for the next run */
  while ($row = mysqli_fetch_assoc($result)) {
    if ((string)$row['provider'] === 'paystack' && (string)$row['status'] === 'awaiting_capture' && (string)$row['provider_order_id'] !== '') {
      if ($canAskPaystack) {
        $asked = $paystackDown ? ['pending'=>true] : paystack_settle_if_paid((string)$row['provider_order_id']);
        if (!empty($asked['unreachable'])) $paystackDown = true;
        if (!empty($asked['paid'])) { if (is_array($log)) $log[] = 'Paystack payment found for an expiring checkout: order '.(string)$asked['ref'].' is paid'; continue; }
        if (!empty($asked['review'])) continue;   /* paid, and parked for a person */
        if (!empty($asked['pending']) && (int)$row['long_overdue'] !== 1) continue;
        if (!empty($asked['pending'])) $unconfirmed[(int)$row['id']] = true;
      } else {
        $unconfirmed[(int)$row['id']] = true;   /* Paystack could not be asked */
      }
    }
    $ids[] = (int)$row['id'];
  }
  $releasedCount = 0;

  foreach ($ids as $intentId) {
    if (!mysqli_begin_transaction($db)) continue;
    try {
      $lock = mysqli_prepare($db, "SELECT order_ref,status FROM m_payment_intents
        WHERE id=? AND status IN ('initiating','awaiting_capture') AND expires_at<NOW()
        LIMIT 1 FOR UPDATE");
      mysqli_stmt_bind_param($lock, 'i', $intentId);
      if (!mysqli_stmt_execute($lock)) throw new RuntimeException('expiry_lock_failed');
      $intent = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
      if (!$intent) {
        mysqli_rollback($db);
        continue;
      }
      inventory_release_intent($db, $intentId);
      earnings_release_tx($db, (string)$intent['order_ref'], 'intent_expired');
      $expiredCode = !empty($unconfirmed[$intentId]) ? 'intent_expired_unconfirmed' : 'intent_expired';
      $expire = mysqli_prepare($db, "UPDATE m_payment_intents
        SET status='failed',failure_code=? WHERE id=?");
      mysqli_stmt_bind_param($expire, 'si', $expiredCode, $intentId);
      if (!mysqli_stmt_execute($expire)) throw new RuntimeException('expiry_update_failed');
      mysqli_commit($db);
      $releasedCount++;
    } catch (Throwable $error) {
      @mysqli_rollback($db);
    }
  }
  return $releasedCount;
}

function payment_event_insert_safe(
  mysqli $db,
  string $eventId,
  string $eventType,
  array $details,
  string $payloadHash,
  string $provider='paypal'
): array {
  $eventId = substr(trim($eventId), 0, 127);
  $eventType = substr(trim($eventType), 0, 80);
  $provider = substr(trim($provider), 0, 32);
  $providerOrderId = substr((string)($details['order_id'] ?? ''), 0, 80);
  $captureId = substr((string)($details['capture_id'] ?? ''), 0, 80);
  $amountMinor = payment_minor_units($details['amount'] ?? '');
  $amount = ($amountMinor ?? 0) / 100;
  $currency = substr(strtoupper((string)($details['currency'] ?? '')), 0, 3);
  if ($eventId === '' || $eventType === '' || $provider === '' || !preg_match('/^[a-f0-9]{64}$/', $payloadHash)) {
    return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
  }

  $stmt = mysqli_prepare($db, "INSERT IGNORE INTO m_payment_events
    (provider,event_id,event_type,provider_order_id,provider_capture_id,amount,currency,payload_sha256)
    VALUES (?,?,?,?,?,?,?,?)");
  if (!$stmt) return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
  mysqli_stmt_bind_param(
    $stmt,
    'sssssdss',
    $provider,
    $eventId,
    $eventType,
    $providerOrderId,
    $captureId,
    $amount,
    $currency,
    $payloadHash
  );
  if (!mysqli_stmt_execute($stmt)) return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
  $inserted = mysqli_stmt_affected_rows($stmt) === 1;
  $id = $inserted ? (int)mysqli_insert_id($db) : 0;
  $conflict = false;
  if (!$inserted) {
    $lookup = mysqli_prepare($db, "SELECT id,event_type,payload_sha256 FROM m_payment_events WHERE provider=? AND event_id=? LIMIT 1");
    if (!$lookup) return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
    mysqli_stmt_bind_param($lookup, 'ss', $provider, $eventId);
    if (!mysqli_stmt_execute($lookup)) return ['id'=>0, 'inserted'=>false, 'conflict'=>true];
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
    $id = (int)($existing['id'] ?? 0);
    $conflict = !$existing
      || !hash_equals((string)$existing['event_type'], $eventType)
      || !hash_equals((string)$existing['payload_sha256'], $payloadHash);
  }
  return ['id'=>$id, 'inserted'=>$inserted, 'conflict'=>$conflict];
}

function payment_event_finish(mysqli $db, int $eventId, string $outcome, string $detailCode=''): void {
  if ($eventId <= 0) throw new RuntimeException('payment_event_id_invalid');
  $outcome = substr($outcome, 0, 40);
  $detailCode = substr($detailCode, 0, 80);
  $stmt = mysqli_prepare($db, 'UPDATE m_payment_events SET outcome=?,detail_code=?,processed_at=NOW() WHERE id=?');
  if (!$stmt) throw new RuntimeException('payment_event_finish_prepare');
  mysqli_stmt_bind_param($stmt, 'ssi', $outcome, $detailCode, $eventId);
  if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) {
    throw new RuntimeException('payment_event_finish_failed');
  }
}

/* Delivery details chosen at checkout that order_insert() does not carry: destination
   country and state, and pickup from a stockist ('stockist:<id>'). */
function payment_order_apply_checkout_fields_tx(mysqli $db, int $orderId, array $customer): void {
  $country = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)($customer['country'] ?? '')), 0, 2));
  $state = function_exists('text_cut') ? text_cut(trim((string)($customer['state'] ?? '')), 80) : mb_substr(trim((string)($customer['state'] ?? '')), 0, 80, 'UTF-8');
  $fulfillment = (string)($customer['fulfillment'] ?? '');
  $location = preg_match('/^stockist:[A-Za-z0-9_-]{1,70}$/', $fulfillment) ? $fulfillment : '';
  if ($orderId <= 0) throw new RuntimeException('checkout_fields_order_invalid');
  if ($country === '' && $state === '' && $location === '') return;
  $stmt = mysqli_prepare($db, "UPDATE m_orders SET
      ship_country=CASE WHEN ?<>'' THEN ? ELSE ship_country END,
      ship_state=CASE WHEN ?<>'' THEN ? ELSE ship_state END,
      fulfillment_location=CASE WHEN ?<>'' AND fulfillment_location='' THEN ? ELSE fulfillment_location END
    WHERE id=?");
  if (!$stmt) throw new RuntimeException('checkout_fields_prepare_failed');
  mysqli_stmt_bind_param($stmt, 'ssssssi', $country, $country, $state, $state, $location, $location, $orderId);
  if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('checkout_fields_update_failed');
}

/* The order_insert() input for a settled intent, from its immutable snapshots. Pricing
   fields the cart carries (currency, country, rates, channel) pass through unchanged. */
function payment_order_input_from_snapshot(string $orderRef, array $cart, array $customer, array $attribution, string $source, float $total, string $status='paid'): array {
  $input = [
    'ref'=>$orderRef,
    'email'=>(string)($customer['email']??''),
    'name'=>(string)($customer['name']??''),
    'phone'=>(string)($customer['phone']??''),
    'address'=>(string)($customer['address']??''),
    'user_id'=>(string)($customer['user_id']??''),
    'purchaser_person_ref'=>(string)($customer['purchaser_person_ref']??''),
    'ambassador_ref'=>(string)($customer['ambassador_ref']??''),
    'items'=>$cart['items']??[],
    'subtotal'=>(float)($cart['subtotal']??0),
    'commissionable_subtotal'=>(float)($cart['commissionable_subtotal']??0),
    'commissionable_bv'=>(float)($cart['commissionable_bv']??0),
    'discount'=>(float)($cart['discount']??0)+(float)($cart['savings']??0)+(float)($cart['qty_savings']??0),
    'shipping'=>(float)($cart['shipping']??0),
    'tax'=>(float)($cart['tax']??0),
    'tax_state'=>(string)($cart['tax_state']??''),
    'total'=>$total,
    'code'=>(string)($cart['code']??''),
    'is_subscription'=>(int)($cart['is_subscription']??0),
    'source'=>$source,
    'status'=>$status,
    'attribution'=>$attribution,
  ];
  foreach (['currency','country_code','sales_rate','commission_rate','price_channel','compensation_sponsor_id'] as $key) {
    if (array_key_exists($key, $cart) && !array_key_exists($key, $input)) $input[$key] = $cart[$key];
  }
  /* a Smartship renewal (smartship_build_totals) is written as source 'smartship', so it never starts another Smartship */
  if (!empty($cart['smartship_renewal_of'])) $input['source'] = 'smartship';
  return $input;
}

/* ---- "Pay now" on a reserved order ---------------------------------------------------------
   A reserved order (placed while no payment method was open) is paid as itself: the payment is
   started for the total saved on the order, and when it settles THAT order becomes paid. No second
   order is made and today's prices play no part (go-live audit 2026-11-12, #33). The intent's cart
   snapshot carries 'pays_order_ref'; payment_intent_settle_tx() reads it. Bank-transfer
   reservations are not paid this way: they hold their own stock and reference. */

/* The order when it can still be paid this way: reserved, unpaid, not a bank-transfer reservation and with no
   payment of its own recorded. null otherwise. */
function payment_reserved_order_open(mysqli $db, string $orderRef, bool $forUpdate=false): ?array {
  $orderRef = strtoupper(trim($orderRef));
  if (!preg_match('/^UP-[A-F0-9]{8}$/', $orderRef)) return null;
  $stmt = mysqli_prepare($db, "SELECT o.* FROM m_orders o WHERE o.ref=? AND o.status='reserved' AND o.payment_status='unpaid'
    AND NOT EXISTS (SELECT 1 FROM m_bank_transfer_orders b WHERE b.order_ref=o.ref)
    AND NOT EXISTS (SELECT 1 FROM m_payment_intents i WHERE i.order_ref=o.ref) LIMIT 1".($forUpdate ? ' FOR UPDATE' : ''));
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $orderRef);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

/* [$totals, $customer] for a payment of a reserved order, built from the order as saved: its lines at their saved
   prices, its saved discount, delivery, tax and total. null when the order has no lines. */
function payment_reserved_order_snapshot(mysqli $db, array $order): ?array {
  $orderId = (int)($order['id'] ?? 0);
  $stmt = mysqli_prepare($db, 'SELECT product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub,is_pack,price_channel FROM m_order_items WHERE order_id=? ORDER BY id');
  if (!$stmt || $orderId <= 0) return null;
  mysqli_stmt_bind_param($stmt, 'i', $orderId);
  if (!mysqli_stmt_execute($stmt)) return null;
  $currency = strtoupper((string)($order['currency'] ?: 'USD'));
  $items = [];
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $qty = (int)$row['qty']; $price = (float)$row['price'];
    $items[] = ['product_id'=>(int)$row['product_id'], 'name'=>(string)$row['name'], 'qty'=>$qty, 'price'=>$price, 'sub'=>(int)$row['is_sub'], 'line'=>round($price * $qty, 2),
      'unit_bv'=>(float)$row['unit_bv'], 'line_bv'=>(float)$row['line_bv'], 'net_line_sales'=>(float)$row['net_line_sales'], 'is_pack'=>(int)$row['is_pack'], 'price_channel'=>(string)$row['price_channel'],
      'currency'=>$currency, 'country_code'=>(string)$order['country_code'], 'sales_rate'=>(float)$order['sales_rate'], 'commission_rate'=>(float)$order['commission_rate']];
  }
  if (!$items) return null;
  $totals = ['items'=>$items, 'subtotal'=>(float)$order['subtotal'], 'commissionable_subtotal'=>(float)$order['commissionable_subtotal'], 'commissionable_bv'=>(float)$order['commissionable_bv'],
    'savings'=>0.0, 'qty_savings'=>0.0, 'discount'=>(float)$order['discount'], 'shipping'=>(float)$order['shipping'], 'tax'=>(float)$order['tax'], 'tax_state'=>(string)$order['tax_state'],
    'total'=>(float)$order['total'], 'is_subscription'=>(int)$order['is_subscription'], 'code'=>(string)$order['code'], 'currency'=>$currency, 'country_code'=>(string)$order['country_code'],
    'sales_rate'=>(float)$order['sales_rate'], 'commission_rate'=>(float)$order['commission_rate'], 'price_channel'=>(string)$order['price_channel'], 'pays_order_ref'=>(string)$order['ref']];
  $customer = ['email'=>strtolower((string)$order['email']), 'name'=>(string)$order['name'], 'phone'=>(string)$order['phone'], 'address'=>(string)$order['address'],
    'user_id'=>(string)$order['user_id'], 'purchaser_person_ref'=>(string)$order['purchaser_person_ref'], 'ambassador_ref'=>'', 'pay_now'=>true];   /* no 'marketing' key: this payment never asked */
  return [$totals, $customer];
}

/* May this visitor pay this reserved order? Yes with the signed order link from the order's emails ($expires and
   $signature, see order_status_link()), or signed in as the account that placed it. Returns the open order or null. */
function payment_reserved_order_for_payer(mysqli $db, string $orderRef, string $expires='', string $signature=''): ?array {
  $order = payment_reserved_order_open($db, $orderRef);
  if (!$order) return null;
  if ($signature !== '' && function_exists('order_status_link_valid') && order_status_link_valid((string)$order['ref'], $expires, strtolower($signature))) return $order;
  $user = function_exists('current_user') ? current_user() : null;
  $userId = (string)($user['user_id'] ?? ''); $userEmail = (string)($user['email'] ?? '');
  if ($userId !== '' && hash_equals((string)$order['user_id'], $userId)) return $order;
  if ($userEmail !== '' && strcasecmp((string)$order['email'], $userEmail) === 0 && function_exists('customer_email_verified') && customer_email_verified($userEmail)) return $order;
  $partner = function_exists('business_current_person') ? business_current_person() : null;
  $partnerId = (string)($partner['legacy_distributor_id'] ?? '');
  if ($partnerId !== '' && hash_equals((string)$order['user_id'], $partnerId)) return $order;
  return null;
}

/* Write the paid order for a verified provider payment inside the caller's transaction.
   The intent row must already be locked. $payment: provider, captured (provider part, major
   units), capture_id, paypal_order_id, paypal_capture_id, provider_transaction_id,
   payment_reference, payment_event_id, state_reason. */
function payment_intent_settle_tx(mysqli $db, array $intent, array $payment): array {
  $cart = json_decode((string)$intent['cart_snapshot'], true);
  $customer = json_decode((string)$intent['customer_snapshot'], true);
  $attribution = json_decode((string)$intent['attribution_snapshot'], true);
  if (!is_array($cart) || !is_array($customer) || !is_array($attribution)) {
    throw new RuntimeException('snapshot_invalid');
  }
  $orderRef = (string)$intent['order_ref'];
  $provider = (string)$payment['provider'];
  $earnings = earnings_payment_for($db, $orderRef, true);
  if ($earnings && $earnings['status'] !== 'reserved') throw new RuntimeException('earnings_reservation_not_held');
  $earningsMinor = $earnings ? (payment_minor_units((string)$earnings['local_amount']) ?? 0) : 0;
  $expectedMinor = payment_minor_units((string)$intent['expected_amount']) ?? 0;
  $total = ($expectedMinor + $earningsMinor) / 100;

  $paysRef = strtoupper(trim((string)($cart['pays_order_ref'] ?? '')));
  $existing = null;
  if ($paysRef !== '') {
    /* "Pay now" on a reserved order: the payment pays that order, as saved. */
    $existing = payment_reserved_order_open($db, $paysRef, true);
    if (!$existing || $earnings || payment_minor_units((string)$existing['total']) !== $expectedMinor) throw new RuntimeException('reserved_order_not_payable');
    $orderRef = (string)$existing['ref'];
    $orderInput = payment_order_input_from_snapshot($orderRef, $cart, $customer, $attribution, $provider, $total);
    $order = ['id'=>(int)$existing['id'], 'ref'=>$orderRef, 'currency'=>(string)$existing['currency'], 'sales_rate'=>(float)$existing['sales_rate']];
  } else {
    $orderInput = payment_order_input_from_snapshot($orderRef, $cart, $customer, $attribution, $provider, $total);
    $order = order_insert($db, $orderInput, $orderRef);
    if (!$order) throw new RuntimeException('order_insert_failed');
  }
  $intentId = (int)$intent['id'];
  inventory_consume_intent($db, $intentId);

  $capturedMinor = payment_minor_units($payment['captured'] ?? '') ?? 0;
  $amountCaptured = ($capturedMinor + $earningsMinor) / 100;
  $currency = (string)$intent['currency'];
  $paypalOrderId = (string)($payment['paypal_order_id'] ?? '');
  $paypalCaptureId = (string)($payment['paypal_capture_id'] ?? '');
  $transactionId = isset($payment['provider_transaction_id']) && $payment['provider_transaction_id'] !== '' ? (string)$payment['provider_transaction_id'] : null;
  $reference = substr((string)($payment['payment_reference'] ?? ''), 0, 190);
  $orderId = (int)$order['id'];
  $orderUpdate = mysqli_prepare($db, "UPDATE m_orders SET
    status='paid',currency=?,amount_expected=?,amount_captured=?,payment_provider=?,
    payment_status='captured',paypal_order_id=?,paypal_capture_id=?,provider_transaction_id=?,payment_reference=?,paid_at=NOW(),stock_applied=1,row_version=row_version+1
    WHERE id=? AND payment_status<>'captured'");
  if (!$orderUpdate) throw new RuntimeException('order_payment_update_failed');
  mysqli_stmt_bind_param($orderUpdate, 'sddsssssi', $currency, $total, $amountCaptured, $provider, $paypalOrderId, $paypalCaptureId, $transactionId, $reference, $orderId);
  if (!mysqli_stmt_execute($orderUpdate)) throw new RuntimeException('order_payment_update_failed');
  if (mysqli_stmt_affected_rows($orderUpdate) !== 1) throw new RuntimeException($existing ? 'reserved_order_not_payable' : 'order_payment_update_failed');
  if (!$existing) payment_order_apply_checkout_fields_tx($db, $orderId, $customer);
  if ($earnings) earnings_consume_tx($db, $orderRef, 'payment:'.$provider);
  compensation_capture_order_tx($db, (string)$order['ref']);

  $captureId = (string)($payment['capture_id'] ?? '');
  $captured = $capturedMinor / 100;
  /* the intent now names the order it paid (for "Pay now" that is the reserved order, not the intent's own ref) */
  $intentUpdate = mysqli_prepare($db, "UPDATE m_payment_intents SET
    order_ref=?,provider_capture_id=?,captured_amount=?,status='captured',failure_code='',captured_at=NOW()
    WHERE id=?");
  mysqli_stmt_bind_param($intentUpdate, 'ssdi', $orderRef, $captureId, $captured, $intentId);
  if (!mysqli_stmt_execute($intentUpdate)) throw new RuntimeException('intent_capture_update_failed');

  $paymentEventId = (int)($payment['payment_event_id'] ?? 0);
  $reason = substr((string)($payment['state_reason'] ?? 'verified_capture'), 0, 80);
  $fromStatus = $existing ? 'reserved' : '';
  $state = mysqli_prepare($db, "INSERT INTO m_order_state_events
    (order_ref,from_status,to_status,reason,actor_type,payment_event_id)
    VALUES (?,?,'paid',?,'payment',?)");
  mysqli_stmt_bind_param($state, 'sssi', $orderRef, $fromStatus, $reason, $paymentEventId);
  if (!mysqli_stmt_execute($state)) throw new RuntimeException('state_event_insert_failed');

  return ['order'=>$order, 'order_input'=>$orderInput, 'cart'=>$cart, 'customer'=>$customer, 'existing'=>(bool)$existing];
}

/* A payment is waiting for a person (its intent is in manual review): tell the owner and tell the customer, once
   each (go-live audit 2026-11-12, #89). Called after the transaction that parked it; never throws. */
function payment_review_notify(string $provider, string $providerOrderId): void {
  try {
    $db = orders_db();
    if (!$db || $providerOrderId === '') return;
    $intent = payment_intent_load($db, $providerOrderId, false, $provider);
    if (!$intent || (string)$intent['status'] !== 'manual_review') return;
    $cart = json_decode((string)$intent['cart_snapshot'], true);
    $customer = json_decode((string)$intent['customer_snapshot'], true);
    $orderRef = strtoupper(trim((string)(is_array($cart) ? ($cart['pays_order_ref'] ?? '') : ''))) ?: (string)$intent['order_ref'];
    $amount = (float)$intent['expected_amount']; $currency = (string)$intent['currency'];
    if (function_exists('owner_alert_payment_review')) owner_alert_payment_review($orderRef, $provider, (string)$intent['failure_code'], $amount, $currency);
    $email = is_array($customer) ? strtolower((string)($customer['email'] ?? '')) : '';
    if (function_exists('notify_payment_under_review') && filter_var($email, FILTER_VALIDATE_EMAIL)) {
      notify_payment_under_review($email, (string)($customer['name'] ?? ''), $orderRef, money_in($amount, $currency));
    }
  } catch (Throwable $error) { /* an alert never changes what happened to the payment */ }
}

/* Side effects after a refund commits (audit 2026-10-18, gap 6). A full refund reverses the order's affiliate commission
   (its own ledger, m_partner_ledger, separate from the MLM volume the refund projection already reversed). It runs after
   the commit because commission_reverse() opens its own transaction, which inside the refund's would commit it early.
   Idempotent: a replayed refund event cannot reverse twice. A partial refund leaves the commission as earned. */
function payment_after_refund(string $orderRef, bool $isFull): void {
  if (!$isFull || $orderRef === '') return;
  @include_once __DIR__.'/commission.php';
  if (!function_exists('commission_reverse')) return;
  try { commission_reverse($orderRef); }
  catch (Throwable $e) { error_log('commission_reverse failed for '.$orderRef.': '.$e->getMessage()); }
}

/* Side effects after a paid order commits: pending entitlements, partner attribution,
   the confirmation email and abandoned-cart recovery. Never affects the payment. */
function payment_after_settle(array $orderInput, array $order, array $cart, bool $existing=false): void {
  if (!$existing) order_post_create($orderInput, $order);   /* a reserved order had this done when it was placed */
  if (function_exists('owner_alert_new_order')) @owner_alert_new_order((string)$order['ref'], (float)($orderInput['total'] ?? 0), (string)($order['currency'] ?? ($cart['currency'] ?? 'USD')));
  if (function_exists('smartship_start_from_order') && ($ssDb = orders_db())) { try { smartship_start_from_order($ssDb, (string)$order['ref']); } catch (Throwable $e) { if (function_exists('log_error')) @log_error('smartship_start_failed', $e->getMessage()); } }
  @include_once __DIR__.'/commission.php';
  if (function_exists('commission_capture')) @commission_capture($order['ref']);
  if (filter_var($orderInput['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
    /* a reserved order already used the order's usual email key for its "reserved" email */
    @queue_order_confirmation($orderInput['email'], $orderInput['name'], $order['ref'], $cart['items'] ?? [], $cart, true, $existing ? 'oc-paid:'.$order['ref'] : null);
    $mailer = mailer_db();
    if ($mailer) {
      $recovered = mysqli_prepare($mailer, "UPDATE m_carts SET status='recovered' WHERE email=?");
      if ($recovered) {
        mysqli_stmt_bind_param($recovered, 's', $orderInput['email']);
        @mysqli_stmt_execute($recovered);
      }
    }
  }
  payment_after_paid_signal((string)$order['ref']);
}

/* The server Purchase for a confirmed payment (Meta Conversions API, once per order, only with the consent saved at
   checkout): ad_purchase_signal() in inc/track_php.php. Called after the payment's transaction commits; never throws. */
function payment_after_paid_signal(string $orderRef): void {
  try {
    @include_once __DIR__.'/track_php.php';
    if (function_exists('ad_purchase_signal')) ad_purchase_signal($orderRef);
  } catch (Throwable $error) { /* tracking never changes what happened to the payment */ }
}

function payment_finalize_capture(
  string $providerOrderId,
  array $capturePayload,
  string $eventId,
  string $eventType,
  string $payloadHash
): array {
  $result = payment_finalize_capture_run($providerOrderId, $capturePayload, $eventId, $eventType, $payloadHash);
  /* parked for a person: the owner and the customer are told, once */
  if (empty($result['ok']) && !in_array((string)($result['code'] ?? ''), ['database_unavailable','invalid_provider_order','provider_order_mismatch','transaction_start_failed'], true)) {
    payment_review_notify('paypal', $providerOrderId);
  }
  return $result;
}

function payment_finalize_capture_run(
  string $providerOrderId,
  array $capturePayload,
  string $eventId,
  string $eventType,
  string $payloadHash
): array {
  $db = orders_db();
  if (!$db) return ['ok'=>false,'code'=>'database_unavailable'];   /* a passing failure: the webhook answers 503 and PayPal retries */
  if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/', $providerOrderId)) {
    return ['ok'=>false,'code'=>'invalid_provider_order'];
  }
  $details = paypal_capture_details($capturePayload);
  if (!hash_equals($providerOrderId, (string)$details['order_id'])) {
    return ['ok'=>false,'code'=>'provider_order_mismatch'];
  }
  /* A capture that arrives without a payee (PayPal's minimal capture reply, a capture webhook without one) is not
     judged on a blank: PayPal is asked for the order itself, which names the payee, and the merchant check below runs
     on that. Asked before the transaction so no row lock waits on the network, and only while the intent is still
     waiting for this capture. When PayPal cannot say, the payee stays empty and the check parks the payment as before. */
  if ($details['merchant_id'] === '' && function_exists('paypal_order_fetch')) {
    $waiting = payment_intent_lookup($db, $providerOrderId);
    /* a lookup that could not run is not "already settled": PayPal is still asked */
    if (empty($waiting['ok']) || (string)($waiting['row']['status'] ?? '') === 'awaiting_capture') {
      $capturePayload = paypal_capture_with_order_payee($capturePayload, paypal_order_fetch($providerOrderId));
      $details = paypal_capture_details($capturePayload);
    }
  }

  if (!mysqli_begin_transaction($db)) return ['ok'=>false,'code'=>'transaction_start_failed'];
  try {
    $intent = payment_intent_load($db, $providerOrderId, true);
    if (!$intent) throw new RuntimeException('intent_not_found');

    $event = payment_event_insert_safe($db, $eventId, $eventType, $details, $payloadHash);
    if ($event['conflict']) {
      $conflicted = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code='provider_event_conflict' WHERE id=?");
      if (!$conflicted) throw new RuntimeException('provider_event_conflict_prepare');
      $intentId = (int)$intent['id'];
      mysqli_stmt_bind_param($conflicted, 'i', $intentId);
      if (!mysqli_stmt_execute($conflicted)) throw new RuntimeException('provider_event_conflict_update');
      if (!mysqli_commit($db)) throw new RuntimeException('provider_event_conflict_commit');
      return ['ok'=>false,'code'=>'provider_event_conflict'];
    }
    if ($intent['status'] === 'captured') {
      if ($event['inserted']) {
        payment_event_finish($db, (int)$event['id'], 'duplicate', 'already_captured');
      }
      mysqli_commit($db);
      return ['ok'=>true,'ref'=>$intent['order_ref'],'duplicate'=>true];
    }
    if ($intent['status'] === 'manual_review') {
      if ($event['inserted']) {
        payment_event_finish($db, (int)$event['id'], 'manual_review', 'intent_already_quarantined');
      }
      mysqli_commit($db);
      return ['ok'=>false,'code'=>'intent_already_quarantined'];
    }
    if ($intent['status'] !== 'awaiting_capture') {
      $unexpected = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code='unexpected_capture_state' WHERE id=?");
      if (!$unexpected) throw new RuntimeException('unexpected_capture_state_prepare');
      $intentId = (int)$intent['id'];
      mysqli_stmt_bind_param($unexpected, 'i', $intentId);
      if (!mysqli_stmt_execute($unexpected)) throw new RuntimeException('unexpected_capture_state_update');
      if ($event['inserted']) {
        payment_event_finish($db, (int)$event['id'], 'manual_review', 'unexpected_capture_state');
      }
      mysqli_commit($db);
      return ['ok'=>false,'code'=>'unexpected_capture_state'];
    }

    /* A provider capture is globally single-use. Check ownership before any
       order, inventory, or compensation writes. Without this preflight the
       unique-key failure occurred late and the transaction rollback also
       rolled back the second intent's manual-review status. */
    $captureId = (string)$details['capture_id'];
    $captureOwner = mysqli_prepare($db, "SELECT id,order_ref FROM m_payment_intents WHERE provider='paypal' AND provider_capture_id=? AND id<>? LIMIT 1 FOR UPDATE");
    if (!$captureOwner) throw new RuntimeException('capture_owner_prepare_failed');
    $intentId = (int)$intent['id'];
    mysqli_stmt_bind_param($captureOwner, 'si', $captureId, $intentId);
    if (!mysqli_stmt_execute($captureOwner)) throw new RuntimeException('capture_owner_lookup_failed');
    $existingCapture = mysqli_fetch_assoc(mysqli_stmt_get_result($captureOwner));
    if ($existingCapture) {
      $quarantine = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code='provider_capture_reused' WHERE id=?");
      if (!$quarantine) throw new RuntimeException('capture_reuse_quarantine_prepare_failed');
      mysqli_stmt_bind_param($quarantine, 'i', $intentId);
      if (!mysqli_stmt_execute($quarantine)) throw new RuntimeException('capture_reuse_quarantine_failed');
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'provider_capture_reused');
      if (!mysqli_commit($db)) throw new RuntimeException('capture_reuse_quarantine_commit_failed');
      return ['ok'=>false,'code'=>'provider_capture_reused'];
    }
    if (strtotime((string)$intent['expires_at']) < time()) {
      /* Provider money already moved. Preserve the inventory hold and quarantine
         the event; never release stock or pretend the charge did not happen. */
      $expired = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code='captured_after_expiry' WHERE id=?");
      mysqli_stmt_bind_param($expired, 'i', $intentId);
      mysqli_stmt_execute($expired);
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'captured_after_expiry');
      mysqli_commit($db);
      return ['ok'=>false,'code'=>'captured_after_expiry'];
    }

    [$valid, $code] = payment_capture_validate(
      $details,
      (string)$intent['expected_amount'],
      (string)$intent['currency'],
      trim((string)(getenv('PAYPAL_MERCHANT_ID') ?: ''))
    );
    if (!$valid) {
      $failed = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code=? WHERE id=?");
      mysqli_stmt_bind_param($failed, 'si', $code, $intentId);
      mysqli_stmt_execute($failed);
      payment_event_finish($db, (int)$event['id'], 'manual_review', $code);
      mysqli_commit($db);
      return ['ok'=>false,'code'=>$code];
    }

    $paymentEventId = (int)$event['id'];
    $settled = payment_intent_settle_tx($db, $intent, [
      'provider'=>'paypal',
      'captured'=>(string)$details['amount'],
      'capture_id'=>$captureId,
      'paypal_order_id'=>$providerOrderId,
      'paypal_capture_id'=>$captureId,
      'payment_event_id'=>$paymentEventId,
      'state_reason'=>'verified_capture',
    ]);
    payment_event_finish($db, $paymentEventId, 'processed', 'verified_capture');

    if (!mysqli_commit($db)) throw new RuntimeException('capture_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    /* Defensive recovery for any future late unique-key conflict. This update
       intentionally runs after rollback so quarantine cannot disappear with
       the failed financial transaction. */
    if (isset($intent['id']) && in_array($error->getMessage(), ['order_payment_update_failed','intent_capture_update_failed','reserved_order_not_payable'], true)) {
      $recover = mysqli_prepare($db, "UPDATE m_payment_intents SET status='manual_review',failure_code=? WHERE id=? AND status='awaiting_capture'");
      if ($recover) {
        $recoverId = (int)$intent['id'];
        $recoverCode = $error->getMessage() === 'reserved_order_not_payable' ? 'reserved_order_not_payable' : 'provider_capture_conflict';
        mysqli_stmt_bind_param($recover, 'si', $recoverCode, $recoverId);
        @mysqli_stmt_execute($recover);
      }
    }
    return ['ok'=>false,'code'=>$error->getMessage()];
  }

  /* A Smartship bag paid with PayPal: keep the saved PayPal (vault id) the reply carries, before payment_after_settle()
     starts the Smartship, which renews through it. Browser and webhook captures both pass here. Never fails the capture.
     A renewal already pays with the saved PayPal: nothing new to keep. */
  if (!empty($settled['cart']['is_subscription']) && empty($settled['cart']['smartship_renewal_of']) && function_exists('paypal_store_vault')) {
    try { paypal_store_vault($db, $capturePayload, (array)$settled['customer'], (string)$settled['order']['ref']); }
    catch (Throwable $error) { error_log('paypal_store_vault failed for order '.(string)$settled['order']['ref'].': '.$error->getMessage()); }
  }
  payment_after_settle($settled['order_input'], $settled['order'], $settled['cart'], !empty($settled['existing']));
  return ['ok'=>true,'ref'=>$settled['order']['ref'],'duplicate'=>false];
}

function payment_record_unmatched_event(
  string $eventId,
  string $eventType,
  array $details,
  string $payloadHash,
  string $detailCode,
  string $provider='paypal'
): bool {
  $db = orders_db();
  if (!$db || !mysqli_begin_transaction($db)) return false;
  try {
    $event = payment_event_insert_safe($db, $eventId, $eventType, $details, $payloadHash, $provider);
    if ($event['conflict']) {
      mysqli_rollback($db);
      return false;
    }
    if (!$event['inserted']) {
      mysqli_commit($db);
      return true;
    }
    payment_event_finish($db, (int)$event['id'], 'manual_review', $detailCode);
    mysqli_commit($db);
    return true;
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return false;
  }
}

/* Project a validated refund onto a locked order inside the caller's transaction: the
   adjustment row, order totals and status, the state event, stock (full refunds), the
   compensation reversal and, for orders paid partly from earnings, the earnings part. */
function payment_refund_project_tx(
  mysqli $db,
  array $order,
  string $provider,
  string $eventId,
  string $adjustmentId,
  float $refund,
  string $currency,
  bool $isFull,
  int $paymentEventId,
  array $options=[]
): string {
  $orderRef = (string)$order['ref'];
  $kind = $isFull ? 'refund_full' : 'refund_partial';
  $adjustment = mysqli_prepare($db, "INSERT INTO m_payment_adjustments
    (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,outcome)
    VALUES (?,?,?,?,?,?,?,'recorded')");
  if (!$adjustment) throw new RuntimeException('refund_adjustment_prepare_failed');
  mysqli_stmt_bind_param($adjustment, 'sssssds', $orderRef, $provider, $eventId, $adjustmentId, $kind, $refund, $currency);
  if (!mysqli_stmt_execute($adjustment)) throw new RuntimeException('refund_adjustment_insert_failed');

  $paymentStatus = $isFull ? 'refunded' : 'partially_refunded';
  $orderStatus = $isFull ? 'refunded' : (string)$order['status'];
  $update = mysqli_prepare($db, 'UPDATE m_orders SET
    amount_refunded=amount_refunded+?,payment_status=?,status=?,row_version=row_version+1
    WHERE id=?');
  $rowId = (int)$order['id'];
  mysqli_stmt_bind_param($update, 'dssi', $refund, $paymentStatus, $orderStatus, $rowId);
  if (!mysqli_stmt_execute($update)) throw new RuntimeException('refund_order_update_failed');

  $reason = substr((string)($options['reason'] ?? 'provider_refund'), 0, 80);
  $actorType = substr((string)($options['actor_type'] ?? 'payment'), 0, 32);
  $actorId = substr((string)($options['actor_id'] ?? ''), 0, 110);
  $state = mysqli_prepare($db, "INSERT INTO m_order_state_events
    (order_ref,from_status,to_status,reason,actor_type,actor_id,payment_event_id)
    VALUES (?,?,?,?,?,?,?)");
  $fromStatus = (string)$order['status'];
  mysqli_stmt_bind_param($state, 'ssssssi', $orderRef, $fromStatus, $orderStatus, $reason, $actorType, $actorId, $paymentEventId);
  if (!mysqli_stmt_execute($state)) throw new RuntimeException('refund_state_event_failed');
  if ($isFull && payment_refund_restock_due($order)) inventory_restock_tx($db, $order);   /* shipped goods return to stock when received */
  compensation_reverse_order_tx($db, $order, $refund, $adjustmentId, $isFull);
  $earningsPart = round((float)($options['earnings_part'] ?? 0), 2);
  if ($earningsPart > 0) earnings_return_tx($db, $orderRef, $earningsPart, $adjustmentId, $actorId !== '' ? $actorId : 'system');
  return $kind;
}

function payment_reconcile_refund(
  string $eventId,
  string $eventType,
  array $resource,
  string $payloadHash
): array {
  $db = orders_db();
  $captureId = substr(paypal_refund_capture_id($resource), 0, 80);   /* related_ids, else the refund's "up" link */
  $orderId = substr((string)($resource['supplementary_data']['related_ids']['order_id'] ?? ''), 0, 80);
  $adjustmentId = substr((string)($resource['id'] ?? ''), 0, 80);
  $amount = (string)($resource['amount']['value'] ?? '');
  $currency = strtoupper((string)($resource['amount']['currency_code'] ?? ''));
  $details = [
    'order_id'=>$orderId,
    'capture_id'=>$captureId,
    'amount'=>$amount,
    'currency'=>$currency,
  ];
  if (!$db || $captureId === '' || $adjustmentId === '') {
    payment_record_unmatched_event($eventId, $eventType, $details, $payloadHash, 'refund_identifiers_missing');
    return ['ok'=>false,'action'=>'manual_review'];
  }
  if (!mysqli_begin_transaction($db)) return ['ok'=>false,'action'=>'retry'];

  try {
    $event = payment_event_insert_safe($db, $eventId, $eventType, $details, $payloadHash);
    if ($event['conflict']) {
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review'];
    }
    if (!$event['inserted']) {
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'duplicate'];
    }
    $orderStmt = mysqli_prepare($db, 'SELECT * FROM m_orders WHERE payment_provider=\'paypal\' AND paypal_capture_id=? LIMIT 1 FOR UPDATE');
    mysqli_stmt_bind_param($orderStmt, 's', $captureId);
    if (!mysqli_stmt_execute($orderStmt)) throw new RuntimeException('refund_order_lookup_failed');
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));
    if (!$order) {
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'refund_order_not_found');
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review'];
    }

    /* The synchronous refund response and the later signed webhook carry
       different event IDs but the same provider refund ID. Treat the provider
       adjustment as the immutable idempotency key so money is projected once. */
    $appliedStmt = mysqli_prepare($db, "SELECT id FROM m_payment_adjustments WHERE provider='paypal' AND provider_adjustment_id=? LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($appliedStmt, 's', $adjustmentId);
    if (!mysqli_stmt_execute($appliedStmt)) throw new RuntimeException('refund_adjustment_lookup_failed');
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($appliedStmt))) {
      payment_event_finish($db, (int)$event['id'], 'duplicate', 'refund_adjustment_already_applied');
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'duplicate','ref'=>(string)$order['ref']];
    }

    [$valid, $code, $isFull] = payment_refund_validate(
      (string)$order['amount_captured'],
      (string)$order['amount_refunded'],
      $amount,
      (string)$order['currency'],
      $currency
    );
    if (!$valid) {
      payment_event_finish($db, (int)$event['id'], 'manual_review', $code);
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review'];
    }

    $refundMinor = payment_minor_units($amount);
    $refund = ($refundMinor ?? 0) / 100;
    $orderRef = (string)$order['ref'];
    $paymentEventId = (int)$event['id'];
    $kind = payment_refund_project_tx($db, $order, 'paypal', $eventId, $adjustmentId, $refund, $currency, $isFull, $paymentEventId);
    payment_event_finish($db, $paymentEventId, 'processed', $kind);
    if (!mysqli_commit($db)) throw new RuntimeException('refund_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return ['ok'=>false,'action'=>'retry'];
  }

  payment_after_refund($orderRef, (bool)$isFull);
  return ['ok'=>true,'action'=>$kind,'ref'=>$orderRef];
}

/* Record a refund that did not come through PayPal: a Paystack refund the provider accepted,
   a bank refund an operator sent, or earnings returned to a Brand Partner. $adjustmentId is
   the idempotency key (provider refund id, or a reference derived from the financial action);
   $earningsPart is the share returned to the earnings balance. */
function payment_refund_apply(
  mysqli $db,
  string $orderRef,
  string $provider,
  string $adjustmentId,
  string $eventId,
  string $eventType,
  string $amount,
  string $currency,
  float $earningsPart,
  string $actorId,
  string $payloadHash=''
): array {
  $adjustmentId = substr(trim($adjustmentId), 0, 80);
  $currency = strtoupper(trim($currency));
  if ($orderRef === '' || $adjustmentId === '' || !in_array($provider, ['paystack','bank_transfer','manual_verified','earnings'], true)) {
    return ['ok'=>false,'action'=>'manual_review','code'=>'refund_identifiers_missing'];
  }
  $details = ['order_id'=>$orderRef,'capture_id'=>$adjustmentId,'amount'=>$amount,'currency'=>$currency];
  if ($payloadHash === '') $payloadHash = hash('sha256', implode('|', [$orderRef, $provider, $adjustmentId, $amount, $currency, number_format($earningsPart, 2, '.', '')]));
  if (!mysqli_begin_transaction($db)) return ['ok'=>false,'action'=>'retry','code'=>'transaction_start_failed'];
  try {
    $event = payment_event_insert_safe($db, $eventId, $eventType, $details, $payloadHash, $provider);
    if ($event['conflict']) {
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review','code'=>'provider_event_conflict'];
    }
    if (!$event['inserted']) {
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'duplicate','ref'=>$orderRef];
    }
    $orderStmt = mysqli_prepare($db, 'SELECT * FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');
    mysqli_stmt_bind_param($orderStmt, 's', $orderRef);
    if (!mysqli_stmt_execute($orderStmt)) throw new RuntimeException('refund_order_lookup_failed');
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));
    if (!$order || !hash_equals((string)$order['payment_provider'], $provider)) {
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'refund_order_not_found');
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review','code'=>'refund_order_not_found'];
    }
    $appliedStmt = mysqli_prepare($db, 'SELECT id FROM m_payment_adjustments WHERE provider=? AND provider_adjustment_id=? LIMIT 1 FOR UPDATE');
    mysqli_stmt_bind_param($appliedStmt, 'ss', $provider, $adjustmentId);
    if (!mysqli_stmt_execute($appliedStmt)) throw new RuntimeException('refund_adjustment_lookup_failed');
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($appliedStmt))) {
      payment_event_finish($db, (int)$event['id'], 'duplicate', 'refund_adjustment_already_applied');
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'duplicate','ref'=>$orderRef];
    }
    [$valid, $code, $isFull] = payment_refund_validate((string)$order['amount_captured'], (string)$order['amount_refunded'], $amount, (string)$order['currency'], $currency);
    if (!$valid) {
      payment_event_finish($db, (int)$event['id'], 'manual_review', $code);
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review','code'=>$code];
    }
    $refund = (payment_minor_units($amount) ?? 0) / 100;
    $paymentEventId = (int)$event['id'];
    $kind = payment_refund_project_tx($db, $order, $provider, $eventId, $adjustmentId, $refund, $currency, $isFull, $paymentEventId, [
      'reason'=>'refund_'.$provider,
      'actor_type'=>'admin',
      'actor_id'=>$actorId,
      'earnings_part'=>$earningsPart,
    ]);
    payment_event_finish($db, $paymentEventId, 'processed', $kind);
    if (!mysqli_commit($db)) throw new RuntimeException('refund_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return ['ok'=>false,'action'=>'retry','code'=>$error->getMessage()];
  }
  payment_after_refund($orderRef, (bool)$isFull);
  return ['ok'=>true,'action'=>$kind,'ref'=>$orderRef];
}

/* How a refund of $amount splits between the payment method and the earnings balance.
   The card/bank part is refunded first; the earnings part only once that is used up. */
function payment_refund_split(mysqli $db, array $order, string $amount): ?array {
  $requested = payment_minor_units($amount);
  $captured = payment_minor_units((string)$order['amount_captured']);
  $refunded = payment_minor_units((string)$order['amount_refunded']);
  if ($requested === null || $captured === null || $refunded === null || $requested <= 0) return null;
  $earnings = earnings_payment_for($db, (string)$order['ref']);
  $earningsTotal = 0; $earningsReturned = 0;
  if ($earnings && in_array($earnings['status'], ['applied','partially_returned','returned'], true)) {
    $earningsTotal = payment_minor_units((string)$earnings['local_amount']) ?? 0;
    $earningsReturned = payment_minor_units((string)$earnings['local_returned']) ?? 0;
  }
  $providerTotal = $captured - $earningsTotal;
  $providerRefunded = max(0, $refunded - $earningsReturned);
  $providerAvailable = max(0, $providerTotal - $providerRefunded);
  $earningsAvailable = max(0, $earningsTotal - $earningsReturned);
  if ($requested > $providerAvailable + $earningsAvailable) return null;
  $providerPart = min($requested, $providerAvailable);
  $earningsPart = $requested - $providerPart;
  return ['provider'=>$providerPart / 100, 'earnings'=>$earningsPart / 100, 'provider_minor'=>$providerPart, 'earnings_minor'=>$earningsPart];
}

/* Execute an approved refund for an order not paid through PayPal. The executing operator
   must differ from the requester. Paystack: refunded through the API. Bank transfer and
   manually verified payments: the operator records the reference of the bank refund they
   sent. The earnings part goes back to the Brand Partner's balance. */
function payment_refund_execute_action(mysqli $db, int $actionId, string $operatorId, string $manualReference=''): array {
  $operatorId = substr(trim($operatorId), 0, 110);
  $manualReference = substr(trim($manualReference), 0, 190);
  if ($actionId <= 0 || $operatorId === '') return ['ok'=>false,'message'=>'Financial action not found.'];
  $action = null; $order = null; $split = null; $provider = '';
  if (!mysqli_begin_transaction($db)) return ['ok'=>false,'message'=>'Could not start refund execution.'];
  try {
    $stmt = mysqli_prepare($db, "SELECT * FROM m_financial_actions WHERE id=? AND status='approved' LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'i', $actionId);
    mysqli_stmt_execute($stmt);
    $action = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$action) throw new RuntimeException('Only an approved action can be executed.');
    if (hash_equals((string)$action['requested_by'], $operatorId)) throw new RuntimeException('Maker-checker blocked: the requester cannot execute the refund.');
    $orderStmt = mysqli_prepare($db, 'SELECT * FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');
    $orderRef = (string)$action['order_ref'];
    mysqli_stmt_bind_param($orderStmt, 's', $orderRef);
    mysqli_stmt_execute($orderStmt);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));
    if (!$order) throw new RuntimeException('Order not found.');
    $provider = (string)$order['payment_provider'];
    if ($provider === 'paypal') throw new RuntimeException('PayPal orders are refunded through PayPal execution.');
    if (!in_array($provider, ['paystack','bank_transfer','manual_verified','earnings'], true)) throw new RuntimeException('This order has no refundable payment method.');
    $busy = mysqli_prepare($db, "SELECT COUNT(*) n FROM m_financial_actions WHERE order_ref=? AND status='executing' AND id<>?");
    $busyRef = (string)$order['ref'];
    mysqli_stmt_bind_param($busy, 'si', $busyRef, $actionId);
    mysqli_stmt_execute($busy);
    if ((int)(mysqli_fetch_assoc(mysqli_stmt_get_result($busy))['n'] ?? 0) > 0) throw new RuntimeException('Another refund on this order is being executed. Finish it first.');
    $split = payment_refund_split($db, $order, (string)$action['requested_amount']);
    if (!$split) throw new RuntimeException('The refund exceeds what is left to refund on this order.');
    if ($split['provider_minor'] > 0 && $provider === 'paystack') {
      if (!function_exists('paystack_secret_key') || paystack_secret_key() === '') throw new RuntimeException('PAYSTACK_SECRET_KEY is required before a Paystack refund can run.');
      if (!preg_match('/^[0-9]{1,30}$/', (string)($order['provider_transaction_id'] ?? ''))) throw new RuntimeException('Order has no Paystack transaction to refund.');
    }
    if ($split['provider_minor'] > 0 && in_array($provider, ['bank_transfer','manual_verified'], true) && strlen(manual_reference_normalize($manualReference)) < 6) {
      throw new RuntimeException('Send the bank refund first, then enter its bank reference (at least 6 letters or digits).');
    }
    $channel = $split['provider_minor'] > 0 ? ($provider === 'paystack' ? 'paystack' : 'manual') : 'earnings';
    $providerAmount = $split['provider'];
    $earningsAmount = $split['earnings'];
    $claim = mysqli_prepare($db, "UPDATE m_financial_actions SET status='executing',executed_by=?,execution_attempts=execution_attempts+1,execution_error='',refund_channel=?,provider_amount=?,earnings_amount=?,manual_refund_reference=?,row_version=row_version+1 WHERE id=? AND status='approved'");
    mysqli_stmt_bind_param($claim, 'ssddsi', $operatorId, $channel, $providerAmount, $earningsAmount, $manualReference, $actionId);
    mysqli_stmt_execute($claim);
    if (mysqli_stmt_affected_rows($claim) !== 1) throw new RuntimeException('Refund execution was already claimed.');
    if (!mysqli_commit($db)) throw new RuntimeException('Could not claim the refund.');
  } catch (Throwable $e) {
    @mysqli_rollback($db);
    return ['ok'=>false,'message'=>$e->getMessage()];
  }

  $actionRef = (string)$action['action_ref'];
  $currency = (string)$action['currency'];
  $amount = number_format((float)$action['requested_amount'], 2, '.', '');
  $providerRef = '';
  if ($split['provider_minor'] > 0 && $provider === 'paystack') {
    $response = paystack_refund((string)$order['provider_transaction_id'], number_format($split['provider'], 2, '.', ''), $currency, 'Upward refund '.$actionRef);
    $refundId = (string)($response['data']['id'] ?? '');
    if (!$response['ok'] || !preg_match('/^[0-9]{1,30}$/', $refundId)) {
      $status = (int)($response['status'] ?? 0);
      $detail = substr('paystack: '.($response['message'] ?: 'refund_failed'), 0, 500);
      if ($status >= 400 && $status < 500) {
        /* Paystack refused the request: nothing moved, so the action may be retried. */
        $restore = mysqli_prepare($db, "UPDATE m_financial_actions SET status='approved',execution_error=?,row_version=row_version+1 WHERE id=? AND status='executing'");
        mysqli_stmt_bind_param($restore, 'si', $detail, $actionId);
        mysqli_stmt_execute($restore);
        return ['ok'=>false,'message'=>'Paystack refused the refund; nothing moved: '.$detail];
      }
      $review = mysqli_prepare($db, "UPDATE m_financial_actions SET status='manual_review',execution_error=?,row_version=row_version+1 WHERE id=? AND status='executing'");
      $unknown = 'provider_outcome_unknown: '.$detail;
      mysqli_stmt_bind_param($review, 'si', $unknown, $actionId);
      mysqli_stmt_execute($review);
      return ['ok'=>false,'message'=>'Paystack did not confirm the refund. Check the Paystack dashboard before doing anything else. Do not retry.'];
    }
    $providerRef = $refundId;
    $adjustmentId = 'PSR-'.$refundId;
    $eventId = 'refund:'.$refundId;
    $eventType = 'PAYSTACK.REFUND.ACCEPTED';
  } elseif ($split['provider_minor'] > 0) {
    $providerRef = $manualReference;
    $adjustmentId = 'MAN-'.$actionRef;
    $eventId = 'manual-refund:'.$actionRef;
    $eventType = 'MANUAL.REFUND.SENT';
  } else {
    $providerRef = 'earnings:'.$actionRef;
    $adjustmentId = 'EARN-'.$actionRef;
    $eventId = 'earnings-refund:'.$actionRef;
    $eventType = 'EARNINGS.REFUND.RETURNED';
  }
  $result = payment_refund_apply($db, (string)$order['ref'], $provider, $adjustmentId, $eventId, $eventType, $amount, $currency, (float)$split['earnings'], $operatorId);
  if (in_array((string)($result['action'] ?? ''), ['refund_full','refund_partial','duplicate'], true)) {
    $done = mysqli_prepare($db, "UPDATE m_financial_actions SET status='executed',provider_ref=?,executed_at=NOW(),execution_error='',row_version=row_version+1 WHERE id=? AND status='executing'");
    mysqli_stmt_bind_param($done, 'si', $providerRef, $actionId);
    mysqli_stmt_execute($done);
    $parts = [];
    if ($split['provider_minor'] > 0) $parts[] = ($provider === 'paystack' ? 'Paystack refunded ' : 'bank refund recorded for ').money_in((float)$split['provider'], $currency);
    if ($split['earnings_minor'] > 0) $parts[] = money_in((float)$split['earnings'], $currency).' returned to the Brand Partner earnings balance';
    return ['ok'=>true,'message'=>'Refund executed: '.implode('; ', $parts).'. Order, stock and compensation were reconciled.'];
  }
  $review = mysqli_prepare($db, "UPDATE m_financial_actions SET status='manual_review',provider_ref=?,execution_error=?,row_version=row_version+1 WHERE id=? AND status='executing'");
  $error = substr('reconciliation_failed: '.(string)($result['code'] ?? ''), 0, 500);
  mysqli_stmt_bind_param($review, 'ssi', $providerRef, $error, $actionId);
  mysqli_stmt_execute($review);
  return ['ok'=>false,'message'=>($provider === 'paystack' ? 'Paystack accepted the refund, but' : 'The refund was recorded, but').' local reconciliation needs manual review. Do not retry.'];
}

function manual_reference_normalize(string $value): string {
  return strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', trim($value)));
}

function payment_reconcile_dispute(
  string $eventId,
  string $eventType,
  array $resource,
  string $payloadHash
): array {
  $db = orders_db();
  $captureId = substr((string)(
    $resource['disputed_transactions'][0]['seller_transaction_id']
    ?? $resource['supplementary_data']['related_ids']['capture_id']
    ?? ''
  ), 0, 80);
  $details = [
    'order_id'=>'',
    'capture_id'=>$captureId,
    'amount'=>(string)($resource['dispute_amount']['value'] ?? ''),
    'currency'=>(string)($resource['dispute_amount']['currency_code'] ?? ''),
  ];
  if (!$db || !mysqli_begin_transaction($db)) return ['ok'=>false,'action'=>'retry'];
  try {
    $event = payment_event_insert_safe($db, $eventId, $eventType, $details, $payloadHash);
    if ($event['conflict']) {
      mysqli_commit($db);
      return ['ok'=>false,'action'=>'manual_review'];
    }
    if (!$event['inserted']) {
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'duplicate'];
    }
    if ($captureId === '') {
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'dispute_capture_missing');
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'manual_review'];
    }
    $orderStmt = mysqli_prepare($db, 'SELECT id,ref,payment_status FROM m_orders WHERE payment_provider=\'paypal\' AND paypal_capture_id=? LIMIT 1 FOR UPDATE');
    if (!$orderStmt) throw new RuntimeException('dispute_order_prepare_failed');
    mysqli_stmt_bind_param($orderStmt, 's', $captureId);
    if (!mysqli_stmt_execute($orderStmt)) throw new RuntimeException('dispute_order_lookup_failed');
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($orderStmt));
    if (!$order) {
      payment_event_finish($db, (int)$event['id'], 'manual_review', 'dispute_order_not_found');
      mysqli_commit($db);
      return ['ok'=>true,'action'=>'manual_review'];
    }
    $rowId = (int)$order['id'];
    $update = mysqli_prepare($db, "UPDATE m_orders SET payment_status='disputed',row_version=row_version+1 WHERE id=?");
    if (!$update) throw new RuntimeException('dispute_order_update_prepare_failed');
    mysqli_stmt_bind_param($update, 'i', $rowId);
    if (!mysqli_stmt_execute($update)) throw new RuntimeException('dispute_order_update_failed');
    $detailCode = $eventType === 'CUSTOMER.DISPUTE.RESOLVED'
      ? 'dispute_resolved_review'
      : 'dispute_open';
    payment_event_finish($db, (int)$event['id'], 'manual_review', $detailCode);
    mysqli_commit($db);
    return ['ok'=>true,'action'=>'manual_review','ref'=>$order['ref']];
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return ['ok'=>false,'action'=>'retry'];
  }
}

/* ---- Pay from earnings --------------------------------------------------------------------
   A signed-in Business Center partner may spend their available commission balance
   (m_compensation_balances, in points) on an order. Points convert to the order currency at
   the order country's commission rate. No second operator is needed for self-spend; every
   movement is written to m_compensation_ledger and m_earnings_payments, and a refund returns
   the earnings part to the balance. */

function earnings_checkout_enabled(): bool {
  return payment_setting_flag('payments.earnings_checkout_enabled');
}

function earnings_available_points(mysqli $db, string $participantId): float {
  if ($participantId === '') return 0.0;
  $stmt = mysqli_prepare($db, 'SELECT available FROM m_compensation_balances WHERE participant_id=? LIMIT 1');
  if (!$stmt) return 0.0;
  mysqli_stmt_bind_param($stmt, 's', $participantId);
  if (!mysqli_stmt_execute($stmt)) return 0.0;
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  @include_once __DIR__.'/compensation_operations.php';
  $open = function_exists('compensation_open_clawbacks') ? compensation_open_clawbacks($db, $participantId) : 0.0;
  /* earnings behind a sale refunded since the last close cannot pay for an order either (audit 2026-10-18, gap 7) */
  if (function_exists('compensation_pending_refund_exposure')) $open += compensation_pending_refund_exposure($db, $participantId);
  return max(0.0, round((float)($row['available'] ?? 0) - $open, 2));
}

/* What the partner's balance can pay on an order of $total in $currency. The order currency
   must be the country's currency, because the commission rate is local money per point.
   Returns null when earnings cannot be used. */
function earnings_home_country(mysqli $db, string $participantId): string {
  $st = $db->prepare("SELECT person_ref FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' LIMIT 1");
  if ($st) {
    $st->bind_param('s', $participantId); $st->execute();
    $personRef = (string)($st->get_result()->fetch_assoc()['person_ref'] ?? '');
    if ($personRef !== '' && function_exists('payout_profile_verified')) {
      $profile = payout_profile_verified($db, $personRef);
      if ($profile && !empty($profile['country_code'])) return strtoupper((string)$profile['country_code']);
    }
  }
  $t = $db->query("SHOW TABLES LIKE 'm_member_profiles'");
  if ($t && $t->num_rows > 0) {
    $st = $db->prepare('SELECT country_code FROM m_member_profiles WHERE member_id=? LIMIT 1');
    if ($st) { $st->bind_param('s', $participantId); $st->execute(); $c = strtoupper((string)($st->get_result()->fetch_assoc()['country_code'] ?? '')); if (preg_match('/^[A-Z]{2}$/', $c)) return $c; }
  }
  return '';
}

function earnings_checkout_quote(mysqli $db, string $participantId, array $country, float $total, string $currency): ?array {
  $participantId = substr(trim($participantId), 0, 110);
  $currency = strtoupper(trim($currency));
  $rate = round((float)($country['commission_rate'] ?? 0), 4);
  $totalMinor = payment_minor_units(number_format($total, 2, '.', ''));
  if (!earnings_checkout_enabled() || $participantId === '' || $rate <= 0 || $totalMinor === null || $totalMinor <= 0) return null;
  if ($currency === '' || strtoupper((string)($country['currency'] ?? '')) !== $currency) return null;
  /* Points convert at each country's commission rate, so earnings pay only for orders in the
     partner's home country (verified payout account, else the member profile); unknown = no. */
  $home = earnings_home_country($db, $participantId);
  if ($home === '' || strtoupper((string)($country['country_code'] ?? '')) !== $home) return null;
  $availablePoints = earnings_available_points($db, $participantId);
  $availablePointsCents = (int)round($availablePoints * 100);
  /* local minor units = points cents x rate; floor so the balance is never overstated. */
  $availableMinor = (int)floor($availablePointsCents * $rate + 1e-6);
  $applyMinor = min($totalMinor, $availableMinor);
  $applyPointsCents = $applyMinor > 0 ? (int)ceil($applyMinor / $rate - 1e-6) : 0;
  if ($applyPointsCents > $availablePointsCents) {
    $applyPointsCents = $availablePointsCents;
    $applyMinor = (int)floor($applyPointsCents * $rate + 1e-6);
  }
  return [
    'participant_id' => $participantId,
    'country_code' => strtoupper((string)($country['country_code'] ?? '')),
    'commission_rate' => $rate,
    'currency' => $currency,
    'available_points' => $availablePoints,
    'available_local' => $availableMinor / 100,
    'apply_local' => $applyMinor / 100,
    'apply_points' => $applyPointsCents / 100,
    'remainder' => ($totalMinor - $applyMinor) / 100,
    'covers_total' => $applyMinor === $totalMinor && $applyMinor > 0,
  ];
}

function earnings_payment_for(mysqli $db, string $orderRef, bool $forUpdate=false): ?array {
  $sql = 'SELECT * FROM m_earnings_payments WHERE order_ref=? LIMIT 1'.($forUpdate ? ' FOR UPDATE' : '');
  $stmt = mysqli_prepare($db, $sql);
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $orderRef);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

/* One balance movement plus its immutable ledger row. Deltas are in points. */
function earnings_ledger_tx(mysqli $db, string $entryRef, string $participantId, string $eventType, float $amount, float $availableDelta, float $reservedDelta, float $liabilityDelta, float $paidDelta, string $operator, string $related=''): void {
  $balance = mysqli_prepare($db, 'SELECT currency FROM m_compensation_balances WHERE participant_id=? LIMIT 1 FOR UPDATE');
  mysqli_stmt_bind_param($balance, 's', $participantId);
  if (!mysqli_stmt_execute($balance)) throw new RuntimeException('earnings_balance_lock_failed');
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($balance));
  if (!$row) throw new RuntimeException('earnings_balance_missing');
  $update = mysqli_prepare($db, 'UPDATE m_compensation_balances SET available=available+?,reserved=reserved+?,lifetime_paid=lifetime_paid+?,row_version=row_version+1
    WHERE participant_id=? AND available+?>=-0.0001 AND reserved+?>=-0.0001');
  mysqli_stmt_bind_param($update, 'dddsdd', $availableDelta, $reservedDelta, $paidDelta, $participantId, $availableDelta, $reservedDelta);
  if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) throw new RuntimeException('earnings_balance_insufficient');
  $currency = strtoupper((string)$row['currency']) ?: 'USD';
  $empty = '';
  $zero = 0.0;
  $operator = substr($operator, 0, 110);
  $ledger = mysqli_prepare($db, 'INSERT INTO m_compensation_ledger (entry_ref,award_ref,period_ref,participant_id,event_type,amount,held_delta,available_delta,reserved_delta,liability_delta,currency,related_entry_ref,operator_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
  mysqli_stmt_bind_param($ledger, 'sssssdddddsss', $entryRef, $empty, $empty, $participantId, $eventType, $amount, $zero, $availableDelta, $reservedDelta, $liabilityDelta, $currency, $related, $operator);
  if (!mysqli_stmt_execute($ledger)) throw new RuntimeException('earnings_ledger_insert_failed');
}

/* Hold the quoted points for an order that the remainder method will settle later. */
/* The quote may be older than a refund: spend only what is still covered, checked under the balance row's lock (inside
   the caller's transaction) so two spends at the same moment cannot both pass. Used by every way earnings are spent:
   part of an order (earnings_reserve_tx) and a whole order (earnings_pay_order_in_full) (security review 2026-12-03). */
function earnings_assert_covered_tx(mysqli $db, string $participant, float $points): void {
  $lock = mysqli_prepare($db, 'SELECT available FROM m_compensation_balances WHERE participant_id=? LIMIT 1 FOR UPDATE');
  if (!$lock) throw new RuntimeException('earnings_balance_lock_failed');
  mysqli_stmt_bind_param($lock, 's', $participant);
  if (!mysqli_stmt_execute($lock)) throw new RuntimeException('earnings_balance_lock_failed');
  $lockedAvailable = (float)((mysqli_fetch_row(mysqli_stmt_get_result($lock)) ?: [0])[0] ?? 0);
  @include_once __DIR__.'/compensation_operations.php';
  $covered = $lockedAvailable
    - (function_exists('compensation_open_clawbacks') ? compensation_open_clawbacks($db, $participant) : 0.0)
    - (function_exists('compensation_pending_refund_exposure') ? compensation_pending_refund_exposure($db, $participant) : 0.0);
  if ($points > $covered + 0.0001) throw new RuntimeException('earnings_quote_stale');
}

function earnings_reserve_tx(mysqli $db, string $orderRef, array $quote, string $currency): void {
  $participant = (string)($quote['participant_id'] ?? '');
  $points = round((float)($quote['apply_points'] ?? 0), 2);
  $local = round((float)($quote['apply_local'] ?? 0), 2);
  $rate = (float)($quote['commission_rate'] ?? 0);
  $personRef = substr((string)($quote['person_ref'] ?? ''), 0, 40);
  if ($participant === '' || $points <= 0 || $local <= 0 || $rate <= 0 || strtoupper((string)($quote['currency'] ?? '')) !== strtoupper($currency)) {
    throw new RuntimeException('earnings_quote_invalid');
  }
  earnings_assert_covered_tx($db, $participant, $points);
  $entryRef = compensation_ref('LEDGER', 'EARNPAY', $orderRef, 'reserved');
  earnings_ledger_tx($db, $entryRef, $participant, 'earnings_checkout_reserved', $points, -$points, $points, 0.0, 0.0, 'member:'.$participant, $orderRef);
  $insert = mysqli_prepare($db, "INSERT INTO m_earnings_payments (order_ref,participant_id,person_ref,points,commission_rate,local_amount,currency,status) VALUES (?,?,?,?,?,?,?,'reserved')");
  mysqli_stmt_bind_param($insert, 'sssddds', $orderRef, $participant, $personRef, $points, $rate, $local, $currency);
  if (!mysqli_stmt_execute($insert)) throw new RuntimeException('earnings_payment_insert_failed');
}

/* The remainder was paid: the reserved points are spent. */
function earnings_consume_tx(mysqli $db, string $orderRef, string $actor): float {
  $row = earnings_payment_for($db, $orderRef, true);
  if (!$row || $row['status'] !== 'reserved') throw new RuntimeException('earnings_reservation_not_held');
  $points = round((float)$row['points'], 2);
  $entryRef = compensation_ref('LEDGER', 'EARNPAY', $orderRef, 'applied');
  earnings_ledger_tx($db, $entryRef, (string)$row['participant_id'], 'earnings_checkout_applied', $points, 0.0, -$points, -$points, $points, $actor, $orderRef);
  $id = (int)$row['id'];
  $update = mysqli_prepare($db, "UPDATE m_earnings_payments SET status='applied' WHERE id=? AND status='reserved'");
  mysqli_stmt_bind_param($update, 'i', $id);
  if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) throw new RuntimeException('earnings_apply_failed');
  return (float)$row['local_amount'];
}

/* The order was never paid: reserved points go back to the available balance. No-op when
   nothing is reserved for the order. */
function earnings_release_tx(mysqli $db, string $orderRef, string $reason): void {
  $row = earnings_payment_for($db, $orderRef, true);
  if (!$row || $row['status'] !== 'reserved') return;
  $points = round((float)$row['points'], 2);
  $entryRef = compensation_ref('LEDGER', 'EARNPAY', $orderRef, 'released');
  earnings_ledger_tx($db, $entryRef, (string)$row['participant_id'], 'earnings_checkout_released', $points, $points, -$points, 0.0, 0.0, 'system:'.substr($reason, 0, 60), $orderRef);
  $id = (int)$row['id'];
  $update = mysqli_prepare($db, "UPDATE m_earnings_payments SET status='released' WHERE id=? AND status='reserved'");
  mysqli_stmt_bind_param($update, 'i', $id);
  if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) throw new RuntimeException('earnings_release_failed');
}

/* A refund returns $local (order currency) of the earnings part to the balance. */
function earnings_return_tx(mysqli $db, string $orderRef, float $local, string $adjustmentId, string $actor): void {
  $row = earnings_payment_for($db, $orderRef, true);
  if (!$row || !in_array($row['status'], ['applied','partially_returned'], true)) throw new RuntimeException('earnings_payment_not_returnable');
  $localMinor = payment_minor_units(number_format($local, 2, '.', '')) ?? 0;
  $totalMinor = payment_minor_units((string)$row['local_amount']) ?? 0;
  $returnedMinor = payment_minor_units((string)$row['local_returned']) ?? 0;
  if ($localMinor <= 0 || $returnedMinor + $localMinor > $totalMinor) throw new RuntimeException('earnings_return_exceeds_payment');
  $pointsTotal = (int)round((float)$row['points'] * 100);
  $pointsReturned = (int)round((float)$row['points_returned'] * 100);
  $remainingPoints = $pointsTotal - $pointsReturned;
  $points = $returnedMinor + $localMinor === $totalMinor
    ? $remainingPoints
    : min($remainingPoints, (int)round($localMinor / (float)$row['commission_rate']));
  $points = max(0, $points) / 100;
  $entryRef = compensation_ref('LEDGER', 'EARNPAY', $orderRef, 'returned', $adjustmentId);
  earnings_ledger_tx($db, $entryRef, (string)$row['participant_id'], 'earnings_checkout_returned', $points, $points, 0.0, $points, -$points, $actor, $orderRef);
  $full = $returnedMinor + $localMinor === $totalMinor;
  $status = $full ? 'returned' : 'partially_returned';
  $localValue = $localMinor / 100;
  $id = (int)$row['id'];
  $update = mysqli_prepare($db, 'UPDATE m_earnings_payments SET local_returned=local_returned+?,points_returned=points_returned+?,status=? WHERE id=?');
  mysqli_stmt_bind_param($update, 'ddsi', $localValue, $points, $status, $id);
  if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) throw new RuntimeException('earnings_return_update_failed');
}

/* The whole order is paid from earnings: one transaction writes the paid order, takes the
   stock, spends the points and records compensation facts and the audit trail. */
function earnings_pay_order_in_full(array $totals, array $customer, array $quote, string $currency): array {
  $db = orders_db();
  if (!$db) return ['ok'=>false,'code'=>'database_unavailable'];
  $currency = strtoupper(trim($currency));
  $totalMinor = payment_minor_units($totals['total'] ?? null);
  if (empty($quote['covers_total']) || $totalMinor === null || payment_minor_units($quote['apply_local'] ?? null) !== $totalMinor || strtoupper((string)$quote['currency']) !== $currency) {
    return ['ok'=>false,'code'=>'earnings_do_not_cover_total'];
  }
  $participant = (string)$quote['participant_id'];
  $points = round((float)$quote['apply_points'], 2);
  $orderRef = order_ref();
  $customer['email'] = strtolower(trim((string)($customer['email'] ?? '')));
  if (!isset($customer['ambassador_ref'])) $customer['ambassador_ref'] = substr((string)($_SESSION['mref'] ?? ''), 0, 40);
  $attribution = function_exists('attribution') ? attribution() : [];
  $total = $totalMinor / 100;
  $orderInput = payment_order_input_from_snapshot($orderRef, $totals, $customer, is_array($attribution) ? $attribution : [], 'earnings', $total);
  if (!mysqli_begin_transaction($db)) return ['ok'=>false,'code'=>'transaction_start_failed'];
  try {
    $order = order_insert($db, $orderInput, $orderRef);
    if (!$order) throw new RuntimeException('order_insert_failed');
    $orderId = (int)$order['id'];
    $combined = [];
    foreach (($totals['items'] ?? []) as $item) {
      $productId = (int)($item['product_id'] ?? 0); $qty = (int)($item['qty'] ?? 0);
      if ($productId <= 0 || $qty <= 0 || $qty > 100) throw new RuntimeException('inventory_item_invalid');
      $combined[$productId] = ($combined[$productId] ?? 0) + $qty;
    }
    if (!$combined) throw new RuntimeException('inventory_empty');
    ksort($combined, SORT_NUMERIC);
    if (function_exists('pack_expand_map')) $combined = pack_expand_map($combined);   /* a pack is its bottles in stock terms */
    foreach ($combined as $productId => $qty) {
      $decrement = mysqli_prepare($db, 'UPDATE eshop_products SET qty=CAST(qty AS SIGNED)-? WHERE product_id=? AND CAST(qty AS SIGNED)>=?');
      mysqli_stmt_bind_param($decrement, 'iii', $qty, $productId, $qty);
      if (!mysqli_stmt_execute($decrement) || mysqli_stmt_affected_rows($decrement) !== 1) throw new RuntimeException('inventory_unavailable');
      if (function_exists('stock_movement_log_tx')) stock_movement_log_tx($db, (int)$productId, -$qty, 'sale', 'system:earnings', $orderRef);
    }
    earnings_assert_covered_tx($db, $participant, $points);
    $entryRef = compensation_ref('LEDGER', 'EARNPAY', $orderRef, 'applied');
    earnings_ledger_tx($db, $entryRef, $participant, 'earnings_checkout_applied', $points, -$points, 0.0, -$points, $points, 'member:'.$participant, $orderRef);
    $rate = (float)$quote['commission_rate'];
    $personRef = substr((string)($quote['person_ref'] ?? ''), 0, 40);
    $insert = mysqli_prepare($db, "INSERT INTO m_earnings_payments (order_ref,participant_id,person_ref,points,commission_rate,local_amount,currency,status) VALUES (?,?,?,?,?,?,?,'applied')");
    mysqli_stmt_bind_param($insert, 'sssddds', $orderRef, $participant, $personRef, $points, $rate, $total, $currency);
    if (!mysqli_stmt_execute($insert)) throw new RuntimeException('earnings_payment_insert_failed');
    $reference = 'EARN-'.$orderRef;
    $update = mysqli_prepare($db, "UPDATE m_orders SET currency=?,amount_expected=?,amount_captured=?,payment_provider='earnings',payment_status='captured',payment_reference=?,paid_at=NOW(),stock_applied=1 WHERE id=?");
    mysqli_stmt_bind_param($update, 'sddsi', $currency, $total, $total, $reference, $orderId);
    if (!mysqli_stmt_execute($update)) throw new RuntimeException('order_payment_update_failed');
    payment_order_apply_checkout_fields_tx($db, $orderId, $customer);
    $eventRef = 'earnings:'.$orderRef;
    $details = ['order_id'=>$orderRef, 'capture_id'=>$entryRef, 'amount'=>number_format($total, 2, '.', ''), 'currency'=>$currency];
    $event = payment_event_insert_safe($db, $eventRef, 'EARNINGS.PAYMENT.APPLIED', $details, hash('sha256', $orderRef.'|'.$participant.'|'.number_format($points, 2, '.', '')), 'earnings');
    if (!$event['inserted']) throw new RuntimeException('earnings_event_conflict');
    $paymentEventId = (int)$event['id'];
    $actor = substr('member:'.$participant, 0, 110);
    $state = mysqli_prepare($db, "INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,actor_type,actor_id,payment_event_id) VALUES (?,'','paid','earnings_payment','member',?,?)");
    mysqli_stmt_bind_param($state, 'ssi', $orderRef, $actor, $paymentEventId);
    if (!mysqli_stmt_execute($state)) throw new RuntimeException('state_event_insert_failed');
    compensation_capture_order_tx($db, $orderRef);
    payment_event_finish($db, $paymentEventId, 'processed', 'earnings_applied');
    if (!mysqli_commit($db)) throw new RuntimeException('earnings_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return ['ok'=>false,'code'=>$error->getMessage()];
  }
  payment_after_settle($orderInput, $order, $totals);
  return ['ok'=>true,'ref'=>$orderRef];
}
