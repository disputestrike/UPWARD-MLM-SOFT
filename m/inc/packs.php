<?php
/* Packs. A pack is one product row (is_pack=1, product_type 1 or 2, pack PV) that ships as bottles. What is in it lives
   in m_pack_items (Admin > Products, on the pack). Nothing here invents contents: a pack with no items is not on sale,
   and a paid pack order takes its bottles out of stock rather than a separate "pack" count. */

function packs_on_sale(): bool {
  static $onSale = null;
  if ($onSale !== null) return $onSale;
  $onSale = false;
  foreach (products(" where price>0 and status<>'0' and is_pack=1 ") as $product) {
    if (function_exists('catalog_product_row_available') && !catalog_product_row_available($product)) continue;
    $onSale = true;
    break;
  }
  return $onSale;
}

function pack_items_table_exists(): bool {
  static $exists = null;
  if ($exists !== null) return $exists;
  $l = db(); $exists = false;
  if ($l) { $r = @mysqli_query($l, "SHOW TABLES LIKE 'm_pack_items'"); $exists = $r && mysqli_num_rows($r) > 0; }
  return $exists;
}

/* The bottles in a pack: [['product_id'=>, 'qty'=>, 'row'=>product row], ...] in the order they were added. */
function pack_items(int $packId, bool $refresh = false): array {
  static $cache = [];
  if (!$refresh && isset($cache[$packId])) return $cache[$packId];
  $items = [];
  $l = db();
  if ($l && $packId > 0 && pack_items_table_exists()) {
    $st = mysqli_prepare($l, 'SELECT i.product_id, i.qty FROM m_pack_items i WHERE i.pack_product_id=? ORDER BY i.id');
    if ($st) {
      mysqli_stmt_bind_param($st, 'i', $packId); mysqli_stmt_execute($st);
      $res = mysqli_stmt_get_result($st);
      while ($res && ($r = mysqli_fetch_assoc($res))) {
        $row = product((int)$r['product_id']);
        if (!$row) continue;
        $items[] = ['product_id' => (int)$r['product_id'], 'qty' => max(1, (int)$r['qty']), 'row' => $row];
      }
    }
  }
  return $cache[$packId] = $items;
}

/* What the pack holds, priced: how many bottles, what they cost bought one by one (retail, USD) and the names. */
function pack_contents(array $pack): array {
  $items = pack_items((int)($pack['product_id'] ?? 0));
  $bottles = 0; $retail = 0.0; $names = [];
  foreach ($items as $it) { $bottles += $it['qty']; $retail += (float)($it['row']['price'] ?? 0) * $it['qty']; $names[] = (string)$it['row']['product_name'].($it['qty'] > 1 ? ' ×'.$it['qty'] : ''); }
  return ['items' => $items, 'bottles' => $bottles, 'retail_usd' => round($retail, 2), 'names' => $names];
}

/* What the bottles in a pack cost bought loose, in one bag of that size: retail prices in the shopper's currency, less
   the Mix & save tier that many bottles reach, worked out line by line as the bag does (cart_compute()). 0.0 for a
   pack with no contents. Every "you keep", "instead of" and struck-through price on a pack is measured against this,
   never against the list prices added up, so the site claims no saving the bag does not give (go-live audit
   2026-11-12, #21). */
function pack_loose_price(array $pack, ?array $country = null): float {
  $c = pack_contents($pack);
  if (!$c['items'] || !function_exists('price_unit')) return 0.0;
  $country = $country ?: country_current();
  @include_once __DIR__.'/offers.php';
  $pct = function_exists('routine_pct') ? (int)routine_pct((int)$c['bottles']) : 0;
  $total = 0.0;
  foreach ($c['items'] as $it) {
    $line = pricing_round((float)price_unit($it['row'], 'retail', $country)['local'] * (int)$it['qty']);
    $total += $line - ($pct > 0 ? round($line * $pct / 100, 2) : 0.0);
  }
  return round($total, strtoupper((string)($country['currency'] ?? 'USD')) === 'USD' ? 2 : 0);
}

/* What the bottles in a pack cost at one Mix & save level (a percent), in the shopper's currency: each bottle line at
   its retail price less that percent, rounded line by line exactly as the bag rounds single bottles (cart_compute()),
   so a pack and the same bottles bought loose always come to the same cent. 0.0 for a pack with no contents. */
function pack_price_at_tier(array $pack, ?array $country, int $pct): float {
  $items = pack_items((int)($pack['product_id'] ?? 0));
  if (!$items || !function_exists('price_unit')) return 0.0;
  $country = $country ?: country_current();
  $total = 0.0;
  foreach ($items as $it) {
    $line = pricing_round((float)price_unit($it['row'], 'retail', $country)['local'] * (int)$it['qty']);
    $total += $line - ($pct > 0 ? round($line * $pct / 100, 2) : 0.0);
  }
  return round($total, strtoupper((string)($country['currency'] ?? 'USD')) === 'USD' ? 2 : 0);
}

/* The price of a pack, worked out from what is in it (owner, 1 December 2026). A pack is its bottles sold together, so
   it costs what they cost, in every country and at every price level:
     retail   each bottle at its retail price in that country, less the Mix & save level that many bottles reach
              (two bottles 5%, four or more 15% today), which is what the same bottles cost loose in one bag;
     member   each bottle at its member price for that channel, added up.
   When a bottle's price changes, or a country has its own price for it, the pack follows by itself; a pack can never be
   left at an old price, and never costs more than its bottles. Points do not come from here: a pack keeps the pack PV
   set on it, so what the compensation plan pays on a pack does not move with retail prices. Returns null for a pack
   with no contents yet, which sells at the price typed on it, as before. Same shape as price_unit(). */
function pack_derived_unit(array $pack, string $channel, ?array $country = null): ?array {
  $items = pack_items((int)($pack['product_id'] ?? 0));
  if (!$items || !function_exists('price_unit')) return null;
  $country = $country ?: country_current();
  $memberChannel = in_array($channel, ['member_placed', 'member_online', 'member_smartship'], true);
  $pct = 0;
  if (!$memberChannel) {
    @include_once __DIR__.'/offers.php';
    $bottles = 0; foreach ($items as $it) $bottles += (int)$it['qty'];
    $pct = function_exists('routine_pct') ? (int)routine_pct($bottles) : 0;
  }
  $usd = 0.0; $local = 0.0;
  foreach ($items as $it) {
    $unit = price_unit($it['row'], $memberChannel ? $channel : 'retail', $country);   /* contents are bottles, never a pack */
    $qty = (int)$it['qty'];
    $lineLocal = pricing_round((float)$unit['local'] * $qty); $lineUsd = round((float)$unit['usd'] * $qty, 2);
    $local += $lineLocal - ($pct > 0 ? round($lineLocal * $pct / 100, 2) : 0.0);
    $usd += $lineUsd - ($pct > 0 ? round($lineUsd * $pct / 100, 2) : 0.0);
  }
  $currency = strtoupper((string)($country['currency'] ?? 'USD'));
  return ['usd' => round($usd, 2), 'local' => round($local, $currency === 'USD' ? 2 : 0), 'currency' => $currency, 'bv' => pricing_product_bv($pack), 'channel' => $channel];
}

/* What a shopper keeps by taking the pack instead of those bottles loose (retail price channel): 0.0 when the pack is
   not cheaper, and then no page prints a saving for it. */
function pack_saving(array $pack, ?array $country = null): float {
  if (!function_exists('price_unit')) return 0.0;
  $country = $country ?: country_current();
  $loose = pack_loose_price($pack, $country);
  $price = (float)price_unit($pack, 'retail', $country)['local'];
  return ($loose > 0 && $loose > $price + 0.009) ? round($loose - $price, 2) : 0.0;
}

function pack_contents_label(array $pack): string {
  $c = pack_contents($pack);
  return $c['names'] ? implode(', ', $c['names']) : '';
}

/* The photo files that make a pack's picture: each bottle's own photo, once for every bottle of it in the pack (nine at
   most), in the order the contents were added. A bottle of the line uses its supplied photo; any other bottle uses the
   photo uploaded for it. [] when the pack has no contents or none of its bottles has a photo on disk. */
function pack_art_files(array $pack): array {
  $files = [];
  $uploads = rtrim((string)(getenv('UPLOAD_DIR') ?: ''), '/\\');
  if ($uploads === '' && function_exists('app_is_production') && !app_is_production()) $uploads = sys_get_temp_dir().'/upward-product-images';
  foreach (pack_items((int)($pack['product_id'] ?? 0)) as $it) {
    $row = $it['row']; $file = '';
    $entry = function_exists('product_lineup_entry') ? product_lineup_entry($row) : null;
    if ($entry && !empty($entry['slug'])) { $candidate = dirname(__DIR__).'/assets/products/'.basename((string)$entry['slug']).'.jpg'; if (is_file($candidate)) $file = $candidate; }
    if ($file === '' && $uploads !== '') { $name = basename(trim((string)($row['image'] ?? ''))); if ($name !== '' && is_file($uploads.'/'.$name)) $file = $uploads.'/'.$name; }
    if ($file === '') continue;
    for ($n = 0; $n < (int)$it['qty'] && count($files) < 9; $n++) $files[] = $file;
  }
  return $files;
}

/* Changes whenever the contents or one of the photos change, so the picture's address can be kept for a year. */
function pack_art_stamp(array $files): string {
  $parts = ['layout-2'];   /* raise this when m/pack-art.php draws differently, so kept pictures are redrawn */
  foreach ($files as $file) $parts[] = basename($file).':'.(int)@filemtime($file).':'.(int)@filesize($file);
  return substr(hash('sha256', implode('|', $parts)), 0, 12);
}

/* The address of a pack's picture (m/pack-art.php draws every bottle in the pack), or '' when it cannot be drawn. */
function pack_art_url(array $pack): string {
  if (!function_exists('imagecreatetruecolor') || !function_exists('imagecreatefromstring')) return '';
  $files = pack_art_files($pack);
  return $files ? '/m/pack-art.php?id='.(int)($pack['product_id'] ?? 0).'&v='.pack_art_stamp($files) : '';
}

/* A pack with contents is on sale while every bottle in it is on sale with enough stock for one pack. A pack whose
   contents have not been set yet sells on its own stock count, as it always did. */
function pack_available(array $pack): bool {
  $items = pack_items((int)($pack['product_id'] ?? 0));
  if (!$items) return (int)($pack['qty'] ?? 0) > 0;
  foreach ($items as $it) {
    $row = $it['row'];
    if ((string)($row['status'] ?? '0') === '0' || (float)($row['price'] ?? 0) <= 0) return false;
    if (function_exists('catalog_product_row_available') && !catalog_product_row_available($row)) return false;
    if ((int)($row['qty'] ?? 0) < $it['qty']) return false;
  }
  return true;
}

/* How many of this pack the bottles in stock could make. */
function pack_stock(array $pack): int {
  $items = pack_items((int)($pack['product_id'] ?? 0));
  if (!$items) return max(0, (int)($pack['qty'] ?? 0));
  $n = PHP_INT_MAX;
  foreach ($items as $it) $n = min($n, intdiv(max(0, (int)($it['row']['qty'] ?? 0)), $it['qty']));
  return $n === PHP_INT_MAX ? 0 : $n;
}

/* Replace a pack's contents: product_id => qty (0 removes). Bottles only, never another pack. */
function pack_items_save(mysqli $db, int $packId, array $items): void {
  if ($packId <= 0 || !pack_items_table_exists()) return;
  $del = $db->prepare('DELETE FROM m_pack_items WHERE pack_product_id=?');
  if (!$del) throw new RuntimeException('pack contents could not be cleared');
  $del->bind_param('i', $packId); $del->execute();
  $ins = $db->prepare('INSERT INTO m_pack_items (pack_product_id, product_id, qty) VALUES (?,?,?)');
  if (!$ins) throw new RuntimeException('pack contents could not be saved');
  foreach ($items as $productId => $qty) {
    $productId = (int)$productId; $qty = (int)$qty;
    if ($productId <= 0 || $qty <= 0 || $productId === $packId) continue;
    $row = product($productId);
    if (!$row || (function_exists('product_is_pack') && product_is_pack($row))) continue;
    $qty = min($qty, 50);
    $ins->bind_param('iii', $packId, $productId, $qty);
    if (!$ins->execute()) throw new RuntimeException('pack contents could not be saved');
  }
  pack_items($packId, true);
}

/* Order lines as stock lines: a pack line becomes its bottles (qty × bottles), everything else stays as it is.
   Returns product_id => qty, sorted by product id so locks are taken in one order. */
function pack_sale_lines(array $lines): array {
  $out = [];
  foreach ($lines as $line) {
    $pid = (int)($line['product_id'] ?? 0); $qty = (int)($line['qty'] ?? 0);
    if ($pid <= 0 || $qty <= 0) continue;
    $isPack = !empty($line['is_pack']);
    if (!$isPack) { $row = product($pid); $isPack = $row && function_exists('product_is_pack') && product_is_pack($row); }
    $items = $isPack ? pack_items($pid) : [];
    if ($items) { foreach ($items as $it) $out[$it['product_id']] = ($out[$it['product_id']] ?? 0) + $it['qty'] * $qty; }
    else $out[$pid] = ($out[$pid] ?? 0) + $qty;
  }
  ksort($out, SORT_NUMERIC);
  return $out;
}

/* The same for a product_id => qty map (what the stock code already builds): packs become their bottles. */
function pack_expand_map(array $map): array {
  $lines = [];
  foreach ($map as $pid => $qty) $lines[] = ['product_id' => (int)$pid, 'qty' => (int)$qty];
  return pack_sale_lines($lines);
}
