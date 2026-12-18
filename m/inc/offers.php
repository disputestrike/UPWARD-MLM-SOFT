<?php
/* AOV Offer Engine — read-only helpers over m_offers + eshop_products.
   Drives average-order-value lifts: "Pairs well with" (cross-sell), "Add to your
   order" (cart upsell), quantity breaks, and post-purchase cross-sell.

   Design rules:
   - SAFE WHEN EMPTY: every helper falls back to sensible related/random products
     so pages never error and never render a blank strip when m_offers has no rows.
   - READ-ONLY: nothing here mutates the cart, the order, or m_offers. Quantity-break
     discounts are *surfaced* (qty_break returns the rule); applying them to totals is
     left to checkout/cart math so this module stays a pure recommender.
   - Reuses the existing product helpers (product(), products(), pphoto(), money(), esc()). */

require_once __DIR__.'/lib.php';   // db(), esc(), money(), products(), product(), pphoto()

/* Does the m_offers table exist? Cached per request so an empty/missing table is cheap
   and never fatal. We never CREATE it here — the Foundation step owns the schema. */
function offers_table_ready(){
  static $ok = null;
  if ($ok !== null) return $ok;
  $l = db(); if (!$l) { $ok = false; return $ok; }
  $q = @mysqli_query($l, "SHOW TABLES LIKE 'm_offers'");
  $ok = ($q && mysqli_num_rows($q) > 0);
  return $ok;
}

/* Fetch active offer rows of a given type (optionally filtered by trigger product).
   Always returns an array; [] when the table is missing/empty. Prepared statement. */
function offer_type_normalize($type){
  $type = strtolower(trim((string)$type));
  $type = str_replace('-', '_', $type);
  if ($type === 'volume') $type = 'qty_break';
  return in_array($type, ['upsell','cross_sell','bundle','qty_break','routine'], true) ? $type : '';
}

function _offers_rows($type, $trigger = null){
  if (!offers_table_ready()) return [];
  $l = db(); if (!$l) return [];
  $type = offer_type_normalize($type);
  if ($type === '') return [];
  if ($trigger === null) {
    $st = mysqli_prepare($l, "select * from m_offers where active=1 and type=? order by id");
    if (!$st) return [];
    mysqli_stmt_bind_param($st, 's', $type);
  } else {
    $st = mysqli_prepare($l, "select * from m_offers where active=1 and type=? and trigger_product=? order by id");
    if (!$st) return [];
    $tp = (int)$trigger;
    mysqli_stmt_bind_param($st, 'si', $type, $tp);
  }
  if (!mysqli_stmt_execute($st)) return [];
  $res = mysqli_stmt_get_result($st);
  $out = [];
  if ($res) while ($r = mysqli_fetch_assoc($res)) $out[] = $r;
  return $out;
}

/* A pool of "real" sellable products, optionally excluding some IDs and/or limited
   to a different category than $notCategory. Used as the universal fallback. */
function _offer_pool($exclude = [], $limit = 3, $notCategory = null){
  $exclude = array_map('intval', (array)$exclude);
  $where = " where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' ";
  if ($exclude) $where .= " and product_id not in (".implode(',', $exclude).") ";
  if ($notCategory !== null && $notCategory !== '') {
    // numeric category column — keep it parameter-free but integer-safe
    $where .= " and category <> '".intval($notCategory)."' ";
  }
  return array_slice(products($where." order by rand() "), 0, max(1, (int)$limit));   /* cut after products() has left out what this shopper cannot buy, so a hidden pack never takes a place */
}

/* ---- CROSS-SELL (product page): products that pair with $pid ---------------- */
/* Returns up to 3 product rows. Configured cross_sell offers win; otherwise we
   suggest products from a *different* category (a sensible "pairs with" default). */
function cross_sell_for($pid){
  $pid = (int)$pid;
  $base = $pid ? product($pid) : null;
  $picked = [];           // product_id => row
  $exclude = $pid ? [$pid] : [];

  foreach (_offers_rows('cross_sell', $pid) as $row) {
    $tid = (int)$row['target_product'];
    if ($tid && $tid !== $pid && !isset($picked[$tid])) {
      $tp = product($tid);
      if ($tp && (float)$tp['price'] > 0) { $picked[$tid] = $tp; $exclude[] = $tid; }
    }
    if (count($picked) >= 3) break;
  }

  // Top up to 3 with related-but-different-category products (or random as last resort).
  if (count($picked) < 3) {
    $cat = $base['category'] ?? null;
    $need = 3 - count($picked);
    $pool = _offer_pool($exclude, $need, $cat);
    if (count($pool) < $need) {                    // category filter too tight? widen it.
      $pool = array_merge($pool, _offer_pool(array_merge($exclude, array_map(fn($p)=>(int)$p['product_id'],$pool)), $need - count($pool)));
    }
    foreach ($pool as $p) {
      $id = (int)$p['product_id'];
      if ($id !== $pid && !isset($picked[$id])) { $picked[$id] = $p; }
      if (count($picked) >= 3) break;
    }
  }
  return array_slice(array_values($picked), 0, 3);
}

/* ---- CART UPSELL: add-ons not already in the bag --------------------------- */
/* $cartItemIds: array of product IDs currently in the cart. Returns up to 2 rows
   that are NOT already in the cart. Prefers products configured as cross-sells of
   anything in the cart; falls back to popular/random non-cart products. */
function cart_upsells($cartItemIds){
  $inCart = array_values(array_unique(array_map('intval', (array)$cartItemIds)));
  $picked = [];           // product_id => row
  $exclude = $inCart;

  // 1) Cross-sell targets for items already in the cart (great "complete the set" picks).
  foreach ($inCart as $cid) {
    foreach (_offers_rows('cross_sell', $cid) as $row) {
      $tid = (int)$row['target_product'];
      if ($tid && !in_array($tid, $inCart, true) && !isset($picked[$tid])) {
        $tp = product($tid);
        if ($tp && (float)$tp['price'] > 0) { $picked[$tid] = $tp; $exclude[] = $tid; }
      }
      if (count($picked) >= 2) break 2;
    }
  }

  // 2) Top up with non-cart products.
  if (count($picked) < 2) {
    foreach (_offer_pool($exclude, 2 - count($picked)) as $p) {
      $id = (int)$p['product_id'];
      if (!in_array($id, $inCart, true) && !isset($picked[$id])) $picked[$id] = $p;
      if (count($picked) >= 2) break;
    }
  }
  return array_slice(array_values($picked), 0, 2);
}

/* ---- QUANTITY BREAK: bulk discount for a product --------------------------- */
/* Given a product and the qty the customer is considering, return the best-applying
   qty_break rule as ['min_qty'=>M,'discount_pct'=>D], or null if none applies.
   A rule with trigger_product=0 is a global break (applies to any product);
   a rule with trigger_product=$pid is product-specific (takes precedence). */
function qty_break($pid, $qty){
  if (!offers_table_ready() || !retail_offers_on()) return null;   /* no offers where the Reward Plan's shop rules hold (plan_shop.php) */
  $pid = (int)$pid; $qty = (int)$qty;
  if ($qty < 1) return null;
  $best = null;
  foreach (_offers_rows('qty_break') as $row) {
    $trig = (int)$row['trigger_product'];
    if ($trig !== 0 && $trig !== $pid) continue;          // not for this product
    $min = (int)$row['min_qty']; $disc = (int)$row['discount_pct'];
    if ($min < 1 || $disc <= 0 || $qty < $min) continue;  // threshold not met
    // Choose the strongest discount; tie-break on the higher min_qty (more specific).
    // Product-specific rule always beats a global one at equal discount.
    if ($best === null
        || $disc > $best['discount_pct']
        || ($disc === $best['discount_pct'] && $trig !== 0 && $best['_trigger'] === 0)
        || ($disc === $best['discount_pct'] && $min > $best['min_qty'])) {
      $best = ['min_qty'=>$min, 'discount_pct'=>$disc, '_trigger'=>$trig];
    }
  }
  if ($best === null) return null;
  unset($best['_trigger']);
  return $best;
}

/* The next quantity break a shopper could reach for this product (the smallest min_qty
   rule that applies to it), regardless of current qty. Used to nudge: "Buy N, save D%".
   Returns ['min_qty'=>M,'discount_pct'=>D] or null. */
function qty_break_next($pid){
  if (!offers_table_ready() || !retail_offers_on()) return null;
  $pid = (int)$pid;
  $best = null;
  foreach (_offers_rows('qty_break') as $row) {
    $trig = (int)$row['trigger_product'];
    if ($trig !== 0 && $trig !== $pid) continue;
    $min = (int)$row['min_qty']; $disc = (int)$row['discount_pct'];
    if ($min < 1 || $disc <= 0) continue;
    if ($best === null || $min < $best['min_qty'] || ($min === $best['min_qty'] && $disc > $best['discount_pct'])) {
      $best = ['min_qty'=>$min, 'discount_pct'=>$disc];
    }
  }
  return $best;
}

/* ---- ROUTINE SAVINGS: mix any products, the more you take the more you save ----------------
   m_offers rows of type 'routine' (min_qty = units in the bag, discount_pct = percent off). The
   units are counted across every product in the bag, so two different formulas count the same as
   two of one. Applied in the bag totals (orders.php) on retail-priced, non-Smartship lines only;
   Brand Partner prices already carry their own discount. Where a product also has a quantity break
   the larger saving applies, never both. No tiers for a visitor in a country where the Reward Plan's shop rules hold,
   unless the owner switches the offers on there (retail_offers_on() in plan_shop.php); an email asks for its reader's
   country instead (routine_statement_in()). */
function routine_tiers($refresh = false, ?array $country = null){
  static $tiers = null;
  if ($refresh) $tiers = null;
  if (!retail_offers_on($country)) return [];
  if ($tiers !== null) return $tiers;
  $tiers = [];
  foreach (_offers_rows('routine') as $row) {
    $min = (int)$row['min_qty']; $disc = (int)$row['discount_pct'];
    if ($min >= 2 && $disc > 0 && $disc <= 50) $tiers[$min] = max($disc, $tiers[$min] ?? 0);
  }
  ksort($tiers);
  return $tiers;
}
/* Percent off for this many units (0 when no tier is reached), in $country (the visitor's when null). */
function routine_pct($units, ?array $country = null){
  $best = 0;
  foreach (routine_tiers(false, $country) as $min => $disc) if ((int)$units >= $min) $best = max($best, $disc);
  return $best;
}
/* The next tier above this many units: ['need'=>units still to add, 'min_qty'=>.., 'discount_pct'=>..], or null. */
function routine_next($units){
  foreach (routine_tiers() as $min => $disc) if ((int)$units < $min) return ['need'=>$min-(int)$units,'min_qty'=>$min,'discount_pct'=>$disc];
  return null;
}
/* "Mix & save: any 2 bottles save 5%, 3 save 10%, 4 or more save 15%": the one statement of the saving, built from the
   tier settings (Admin > Offers), with every tier in it. The strip, the shop, the emails, the quiz and the Promotions
   policy all print this, so a changed tier changes everywhere (go-live audit 2026-11-12, #27 #137 #143 #148). */
function routine_statement(){
  $t = routine_tiers();
  if (!$t) return '';
  $parts = []; $first = array_key_first($t); $last = array_key_last($t);
  foreach ($t as $min => $disc) $parts[] = ($min === $first ? 'any '.$min.' bottles' : ($min === $last ? $min.' or more' : (string)$min)).' save '.$disc.'%';
  return 'Mix & save: '.implode(', ', $parts);
}
/* The statement for a reader in country $cc (an email, whoever's request or job is writing it): '' where the offers are
   off. A reader whose country is not known gets the statement, as before. */
function routine_statement_in(string $cc): string {
  $country = $cc !== '' ? country_get($cc) : null;
  return ($country && !retail_offers_on($country)) ? '' : routine_statement();
}
/* The same statement as a sentence, where there is room to say where it happens. */
function routine_line(){
  $s = routine_statement();
  return $s === '' ? '' : $s.'. Applied in your bag.';
}
/* What the bag says about Mix & save, from cart_compute()'s own count ($t['mix_units'] counts the bottles inside a pack
   too; $t['mix_loose_units'] are the single bottles that take the saving). It never promises a saving on a pack or on a
   Smartship line: with a pack in the bag it says the saving is on the single bottles, with a Smartship line on the
   bottles bought one-time. '' when there is nothing to say. */
function routine_nudge(array $t): string {
  if (!routine_tiers() || (function_exists('pricing_is_member_channel') && pricing_is_member_channel((string)($t['price_channel'] ?? '')))) return '';
  $units = (int)($t['mix_units'] ?? 0); $loose = (int)($t['mix_loose_units'] ?? 0);
  if ($units < 1) return '';
  $on = !empty($t['is_subscription']) ? (!empty($t['has_pack']) ? 'the single bottles you buy one-time' : 'the bottles you buy one-time')
      : (!empty($t['has_pack']) ? 'the single bottles in your bag' : 'every bottle in your bag');
  $next = routine_next($units); $pct = routine_pct($units);
  if ($next) return 'Add '.(int)$next['need'].' more bottle'.((int)$next['need'] === 1 ? '' : 's').' and save '.(int)$next['discount_pct'].'% on '.$on.'.'.(!empty($t['has_pack']) ? ' The bottles in your pack count; the pack keeps its own price.' : '');
  if ($pct <= 0) return '';
  if ($loose < 1) return !empty($t['has_pack']) ? 'Add a single bottle and it takes '.$pct.'% off: the bottles in your pack count toward Mix & save.' : '';
  return 'Mix & save is on: '.$pct.'% off '.$on.'.';
}

/* ---- PROMO CODES: admin-managed sitewide discount codes (m_promos) ---------
   kind: 'percent' (value = % off the discountable subtotal) or 'freeship'.
   Optional window (starts_at/ends_at) and min_subtotal gate. label = banner text. */
function promos_table_ready(){
  static $ok = null;
  if ($ok !== null) return $ok;
  if (!promotions_enabled()) return $ok = false;
  $l = db();
  if (!$l) return $ok = false;
  $query = mysqli_query($l, "SELECT 1 FROM information_schema.tables
    WHERE table_schema=DATABASE() AND table_name='m_promos' LIMIT 1");
  return $ok = (bool)($query && mysqli_fetch_row($query));
}
/* Whether a code gives anything to a shopper in $country (the visitor's when null). A percent-off code is an offer, so it
   is off where the Reward Plan's shop rules hold (retail_offers_on() in plan_shop.php); a free-delivery code lowers no
   bottle's price and works everywhere. */
function promo_works_in(?array $promo, ?array $country = null): bool {
  return $promo !== null && ((string)($promo['kind'] ?? '') === 'freeship' || retail_offers_on($country));
}
/* A valid promo by code (active + within any window) for this visitor, or null. Case-insensitive. */
function promo_lookup($code){
  if (!promos_table_ready()) return null; $l = db(); if (!$l) return null;
  $code = strtoupper(trim((string)$code)); if ($code === '') return null;
  $st = mysqli_prepare($l, "select * from m_promos where code=? and active=1
        and (starts_at is null or starts_at<=now()) and (ends_at is null or ends_at>=now()) limit 1");
  if (!$st) return null; mysqli_stmt_bind_param($st, 's', $code); mysqli_stmt_execute($st);
  $promo = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
  return promo_works_in($promo) ? $promo : null;
}
/* The promo to advertise in the sitewide banner (newest active, in-window, with a label). */
function active_promo(){
  if (!promos_table_ready()) return null; $l = db(); if (!$l) return null;
  $q = @mysqli_query($l, "select * from m_promos where active=1 and label<>''".(retail_offers_on() ? '' : " and kind='freeship'")."
        and (starts_at is null or starts_at<=now()) and (ends_at is null or ends_at>=now()) order by id desc limit 1");
  return ($q && ($r = mysqli_fetch_assoc($q))) ? $r : null;
}

/* The welcome offer: the promo code named in the WELCOME_OFFER_CODE switch value (Admin > Switches), when it is an
   active promo (Admin > Promos sets the percent). Blank the value to stop offering one. */
function welcome_offer(){
  if (!function_exists('ops_value') || !promotions_enabled()) return null;
  $code = strtoupper(trim((string)ops_value('WELCOME_OFFER_CODE')));
  return $code === '' ? null : promo_lookup($code);
}
/* "15% off your first order": the welcome offer in one phrase, from the promo's own value, so a changed percent changes
   on the pill, the sign-up boxes, the emails and the policy together. '' when no welcome offer is running. */
function welcome_offer_line(?array $offer = null): string {
  $offer = $offer ?? welcome_offer();
  if (!$offer) return '';
  if ((string)($offer['kind'] ?? '') === 'freeship') return 'free shipping on your first order';
  return (int)($offer['value'] ?? 0) > 0 ? (int)$offer['value'].'% off your first order' : '';
}
/* A first-order code is for people who have not bought before: true when this email (any letter case) or this account
   already has a paid order. $userId null means the signed-in account of this request, so every caller checks both.
   An unpaid reserved order that already carries this code counts too: otherwise one email could hold several reserved
   orders, each with the code (security review 2026-12-03). Only reserved orders count. A Paystack payment that failed
   leaves no order, so a shopper who tries again keeps the code. */
function promo_first_order_blocked($promo, $email, $userId = null){
  if (is_array($promo) && promo_personal_block_reason($promo, (string)$email, $userId) !== '') return true;
  if (!is_array($promo) || empty($promo['first_order_only'])) return false;
  $email = strtolower(trim((string)$email));
  if ($userId === null) {
    $partner = function_exists('pricing_partner_person') ? pricing_partner_person() : null;
    $user = function_exists('current_user') ? current_user() : null;
    $userId = (string)($partner['legacy_distributor_id'] ?? ($user['user_id'] ?? ''));
  }
  $userId = trim((string)$userId);
  if ($email === '' && $userId === '') return false;
  $code = strtoupper(trim((string)($promo['code'] ?? '')));
  $l = db(); if (!$l) return false;
  $st = mysqli_prepare($l, "SELECT 1 FROM m_orders WHERE ((payment_status IN ('captured','partially_refunded') AND amount_captured>0)
          OR (?<>'' AND status='reserved' AND payment_status='unpaid' AND UPPER(code)=?))
        AND ((?<>'' AND LOWER(email)=?) OR (?<>'' AND user_id=?)) LIMIT 1");
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 'ssssss', $code, $code, $email, $email, $userId, $userId); mysqli_stmt_execute($st);
  return (bool)mysqli_fetch_row(mysqli_stmt_get_result($st));
}
/* A personal code (a birthday gift: m_promos.assigned_email) works only with the address it was made for, and a single-use
   code only once. 'other_email' when the email at checkout is another one, 'used' when a paid order already carries the
   code or an unpaid reserved order holds it, '' when it may be used. With no email yet (the bag before checkout) only the
   use is checked; the payment step asks again with the email. */
function promo_personal_block_reason($promo, $email, $userId = null): string {
  if (!is_array($promo)) return '';
  $assigned = strtolower(trim((string)($promo['assigned_email'] ?? '')));
  $email = strtolower(trim((string)$email));
  if ($assigned !== '' && $email !== '' && !hash_equals($assigned, $email)) return 'other_email';
  if (empty($promo['single_use'])) return '';
  $code = strtoupper(trim((string)($promo['code'] ?? '')));
  $l = db();
  if ($code === '' || !$l) return '';
  $st = mysqli_prepare($l, "SELECT 1 FROM m_orders WHERE UPPER(code)=? AND ((payment_status IN ('captured','partially_refunded') AND amount_captured>0)
          OR (status='reserved' AND payment_status='unpaid')) LIMIT 1");
  if (!$st) return '';
  mysqli_stmt_bind_param($st, 's', $code); mysqli_stmt_execute($st);
  return mysqli_fetch_row(mysqli_stmt_get_result($st)) ? 'used' : '';
}
/* Every payment path asks this with the email typed at checkout, before it prices the order (checkout.php for Paystack,
   bank transfer and reserved orders; paypal.php for PayPal: go-live audit 2026-11-12, #88). When the code in the bag is a
   first-order code and this email or account has bought before, the code is taken out of the bag and the plain reason
   comes back; '' when the code may stay. */
function promo_first_order_refusal(string $email): string {
  $code = promotions_enabled() ? strtoupper(trim((string)($_SESSION['mcode'] ?? ''))) : '';
  if ($code === '') return '';
  $promo = promo_lookup($code);
  if (!$promo || !promo_first_order_blocked($promo, $email)) return '';
  unset($_SESSION['mcode']);
  $personal = promo_personal_block_reason($promo, $email);
  if ($personal === 'other_email') return 'Code '.$code.' belongs to a different email address. It has been removed; your bag is priced without it.';
  if ($personal === 'used') return 'Code '.$code.' has already been used. It has been removed; your bag is priced without it.';
  return 'Code '.$code.' is for a first order with us. It has been removed; your bag is priced without it.';
}

/* ---- Shared card renderer -------------------------------------------------- */
/* The cross-sell card is the shared product card, so it shows the shopper's own currency
   and price channel (it used to print the raw US-dollar price). */
function _offer_card($p){ ob_start(); pcard($p); return (string)ob_get_clean(); }

/* ---- RENDER: cross-sell block for the product page ------------------------- */
/* "Pairs well with" — a sec-head + .row grid of up to 3 cards. Empty string if there
   is genuinely nothing to show (only when the catalog itself is empty). */
function render_cross_sell($pid){
  $rows = cross_sell_for($pid);
  if (!$rows) return '';
  $cards = '';
  foreach ($rows as $p) $cards .= _offer_card($p);
  $cols = count($rows);
  return '<section class="stars-band offer-xsell"><div class="wrap">'
       . '<div class="sec-head"><p class="sub">Pairs well with</p><h2 class="h2">Complete your routine</h2></div>'
       . '<div class="row offer-row" style="grid-template-columns:repeat('.$cols.',minmax(0,1fr))">'.$cards.'</div>'
       . '</div></section>';
}

/* ---- RENDER: cart upsell strip --------------------------------------------- */
/* "Add to your order" — a slim strip of up to 2 add-on cards for the cart page.
   $cartItemIds: the IDs already in the bag (so we never re-suggest them). */
function render_cart_upsell($cartItemIds){
  $rows = cart_upsells($cartItemIds);
  if (!$rows) return '';
  $cards = '';
  foreach ($rows as $p) {
    $id = (int)$p['product_id']; $nm = esc($p['product_name']);
    $unit = price_unit($p, price_channel_current());   /* the price the bag will charge this shopper, in their currency */
    $cards .= '<div class="upsell-item">'
            . '<a class="upsell-pic cover" href="/m/product.php?id='.$id.'">'.img_html(pphoto($p), ['kind' => 'thumb', 'alt' => (string)$p['product_name'], 'sizes' => '80px', 'width' => 56, 'height' => 56]).'</a>'   /* a 56 px square: the 160 or 320 px square thumbnail round the bottle, not the 800 px photo (m/inc/images.php) */
            . '<div class="upsell-info"><a href="/m/product.php?id='.$id.'"><div class="upsell-nm">'.$nm.'</div></a>'
            . '<div class="upsell-price">'.esc(money_in((float)$unit['local'], (string)$unit['currency'])).'</div></div>'
            . '<a class="btn btn-out upsell-add" href="/m/add.php?id='.$id.'">Add</a>'
            . '</div>';
  }
  return '<div class="cart-upsell">'
       . '<div class="cart-upsell-head"><span class="sub">People pair it with</span><span class="cart-upsell-note">One tap to add</span></div>'
       . '<div class="cart-upsell-strip">'.$cards.'</div>'
       . '</div>';
}

/* ---- RENDER: post-purchase cross-sell (thank-you page) --------------------- */
/* "Complete your routine" cross-sell for the order just placed. $order may be the
   m_orders row (has id/email) — we exclude items already purchased when we can. */
function render_post_purchase($order){
  $bought = [];
  $l = db();
  $oid = (int)($order['id'] ?? 0);
  if ($oid && $l) {
    $q = @mysqli_query($l, "select product_id from m_order_items where order_id=".$oid);
    if ($q) while ($r = mysqli_fetch_assoc($q)) { $b = (int)$r['product_id']; if ($b) $bought[] = $b; }
  }

  // Prefer cross-sell targets of what they bought; fall back to fresh picks.
  $picked = [];
  foreach ($bought as $bid) {
    foreach (_offers_rows('cross_sell', $bid) as $row) {
      $tid = (int)$row['target_product'];
      if ($tid && !in_array($tid, $bought, true) && !isset($picked[$tid])) {
        $tp = product($tid);
        if ($tp && (float)$tp['price'] > 0) $picked[$tid] = $tp;
      }
      if (count($picked) >= 3) break 2;
    }
  }
  if (count($picked) < 3) {
    foreach (_offer_pool(array_merge($bought, array_keys($picked)), 3 - count($picked)) as $p) {
      $picked[(int)$p['product_id']] = $p;
      if (count($picked) >= 3) break;
    }
  }
  $rows = array_slice(array_values($picked), 0, 3);
  if (!$rows) return '';

  $cards = '';
  foreach ($rows as $p) $cards .= _offer_card($p);
  $cols = count($rows);
  /* The saving on the next order, in one line: the routine tiers, and Smartship when it is switched on. */
  $save = routine_line();
  /* the order's country (the visitor's when the order has none): the Smartship saving only where it applies there */
  $orderCountry = (is_array($order) && !empty($order['country_code']) && function_exists('country_get')) ? country_get((string)$order['country_code']) : null;
  if (function_exists('smartship_offered') && smartship_offered($orderCountry)) { $pct = smartship_display_percent($orderCountry); if ($pct) $save .= ' Or put a bottle on Smartship: '.rtrim(rtrim(number_format((float)$pct, 1), '0'), '.').'% off every delivery, pause or cancel any time.'; }
  return '<div class="ty-card offer-postpurchase">'
       . '<h3>Complete your routine</h3>'
       . ($save !== '' ? '<p class="offer-save">'.esc($save).'</p>' : '')
       . '<div class="row offer-row" style="grid-template-columns:repeat('.$cols.',minmax(0,1fr))">'.$cards.'</div>'
       . '</div>';
}
