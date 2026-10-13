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
  $where .= " order by rand() limit ".max(1, (int)$limit);
  return products($where);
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
  if (!offers_table_ready()) return null;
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
  if (!offers_table_ready()) return null;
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
   the larger saving applies, never both. */
function routine_tiers($refresh = false){
  static $tiers = null;
  if ($refresh) $tiers = null;
  if ($tiers !== null) return $tiers;
  $tiers = [];
  foreach (_offers_rows('routine') as $row) {
    $min = (int)$row['min_qty']; $disc = (int)$row['discount_pct'];
    if ($min >= 2 && $disc > 0 && $disc <= 50) $tiers[$min] = max($disc, $tiers[$min] ?? 0);
  }
  ksort($tiers);
  return $tiers;
}
/* Percent off for this many units (0 when no tier is reached). */
function routine_pct($units){
  $best = 0;
  foreach (routine_tiers() as $min => $disc) if ((int)$units >= $min) $best = max($best, $disc);
  return $best;
}
/* The next tier above this many units: ['need'=>units still to add, 'min_qty'=>.., 'discount_pct'=>..], or null. */
function routine_next($units){
  foreach (routine_tiers() as $min => $disc) if ((int)$units < $min) return ['need'=>$min-(int)$units,'min_qty'=>$min,'discount_pct'=>$disc];
  return null;
}
/* "Mix any 2 and save 5%, 3 save 10%, 4 or more save 15%": the one line shown wherever the saving is offered. */
function routine_line(){
  $t = routine_tiers();
  if (!$t) return '';
  $parts = []; $last = array_key_last($t);
  foreach ($t as $min => $disc) $parts[] = ($min === $last && count($t) > 1 ? $min.' or more' : (string)$min).' save '.$disc.'%';
  return 'Mix any products: '.implode(', ', $parts).'. Applied in your bag.';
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
/* A valid promo by code (active + within any window), or null. Case-insensitive. */
function promo_lookup($code){
  if (!promos_table_ready()) return null; $l = db(); if (!$l) return null;
  $code = strtoupper(trim((string)$code)); if ($code === '') return null;
  $st = mysqli_prepare($l, "select * from m_promos where code=? and active=1
        and (starts_at is null or starts_at<=now()) and (ends_at is null or ends_at>=now()) limit 1");
  if (!$st) return null; mysqli_stmt_bind_param($st, 's', $code); mysqli_stmt_execute($st);
  return mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
}
/* The promo to advertise in the sitewide banner (newest active, in-window, with a label). */
function active_promo(){
  if (!promos_table_ready()) return null; $l = db(); if (!$l) return null;
  $q = @mysqli_query($l, "select * from m_promos where active=1 and label<>''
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
/* A first-order code is for people who have not bought before: true when this email already has a paid order. */
function promo_first_order_blocked($promo, $email){
  if (!is_array($promo) || empty($promo['first_order_only'])) return false;
  $email = strtolower(trim((string)$email)); if ($email === '') return false;
  $l = db(); if (!$l) return false;
  $st = mysqli_prepare($l, "SELECT 1 FROM m_orders WHERE email=? AND payment_status='captured' AND amount_captured>0 LIMIT 1");
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 's', $email); mysqli_stmt_execute($st);
  return (bool)mysqli_fetch_row(mysqli_stmt_get_result($st));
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
  return '<section class="stars-band offer-xsell" style="padding-top:0"><div class="wrap" style="padding:56px 0">'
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
    $cards .= '<div class="upsell-item">'
            . '<a class="upsell-pic cover" href="/m/product.php?id='.$id.'"><img src="'.esc(pphoto($p)).'" alt="'.$nm.'" loading="lazy"></a>'
            . '<div class="upsell-info"><a href="/m/product.php?id='.$id.'"><div class="upsell-nm">'.$nm.'</div></a>'
            . '<div class="upsell-price">'.money($p['price']).'</div></div>'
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
  if (function_exists('subscriptions_enabled') && subscriptions_enabled()) { $pct = subscription_discount_percent(); if ($pct) $save .= ' Or put a bottle on Smartship: '.rtrim(rtrim(number_format((float)$pct, 1), '0'), '.').'% off every delivery, pause or cancel any time.'; }
  return '<div class="ty-card offer-postpurchase">'
       . '<h3>Complete your routine</h3>'
       . ($save !== '' ? '<p class="offer-save">'.esc($save).'</p>' : '')
       . '<div class="row offer-row" style="grid-template-columns:repeat('.$cols.',minmax(0,1fr))">'.$cards.'</div>'
       . '</div>';
}
