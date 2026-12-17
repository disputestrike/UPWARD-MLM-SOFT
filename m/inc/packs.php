<?php
/* Packs. A pack is one product row (is_pack=1, product_type 1 or 2, pack PV) that ships as bottles. What is in it lives
   in m_pack_items (Admin > Products, on the pack). Nothing here invents contents: a pack with no items is not on sale,
   and a paid pack order takes its bottles out of stock rather than a separate "pack" count.
   A retail bundle (product type 3, product_is_bundle() in pricing.php) is a pack too, sold at a dated bundle price:
   see bundle_offer() below. */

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

/* The bottles in a pack: [['product_id'=>, 'qty'=>, 'row'=>product row], ...] in the order they were added. Every bottle
   is listed whether or not it is on sale today (product_row()), so a pack with a bottle off sale is off sale itself
   (pack_available()) instead of selling short, at a short price, with full pack PV (preview, 2026-12-04: the Standard
   Pack sold as GlucoseMax alone while three bottles waited to be republished). */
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
        $row = function_exists('product_row') ? product_row((int)$r['product_id']) : product((int)$r['product_id']);
        if (!$row) continue;   /* a bottle deleted from the catalog */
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
  $pct = function_exists('routine_pct') ? (int)routine_pct((int)$c['bottles'], $country) : 0;
  $total = 0.0;
  foreach ($c['items'] as $it) {
    $line = pricing_round((float)price_unit($it['row'], 'retail', $country)['local'] * (int)$it['qty']);
    $total += pack_line_after($line, $pct, (int)$it['qty'], $country);
  }
  return round($total, strtoupper((string)($country['currency'] ?? 'USD')) === 'USD' ? 2 : 0);
}

/* One bottle line after a percent off, in the country's currency. Where the Reward Plan's shop rules hold, the percent
   stops at the lowest price a bottle may be sold for (plan_bottle_floor_local() in plan_shop.php). */
function pack_line_after(float $line, float $pct, int $qty, ?array $country): float {
  if ($pct <= 0) return $line;
  $after = $line - round($line * $pct / 100, 2);
  $floor = function_exists('plan_bottle_floor_local') ? plan_bottle_floor_local($country) * max(1, $qty) : 0.0;
  return $floor > 0 ? max($after, min($line, $floor)) : $after;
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
    $total += pack_line_after($line, $pct, (int)$it['qty'], $country);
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
    $pct = function_exists('routine_pct') ? (int)routine_pct($bottles, $country) : 0;
  }
  /* a retail bundle inside its dates: its own percent off each bottle's retail price, or Mix & save if that is more */
  $bundle = function_exists('product_is_bundle') && product_is_bundle($pack);
  if ($bundle && !$memberChannel && retail_offers_on($country)) { $offer = bundle_offer($pack); if ($offer['live']) $pct = max($pct, (int)$offer['percent']); }
  $usd = 0.0; $local = 0.0; $listLocal = 0.0; $bv = 0.0;
  foreach ($items as $it) {
    $unit = price_unit($it['row'], $memberChannel ? $channel : 'retail', $country);   /* contents are bottles, never a pack */
    $qty = (int)$it['qty'];
    $lineLocal = pricing_round((float)$unit['local'] * $qty); $lineUsd = round((float)$unit['usd'] * $qty, 2);
    $local += pack_line_after($lineLocal, $pct, $qty, $country);
    $floorUsd = ($pct > 0 && function_exists('plan_bottle_floor_usd')) ? plan_bottle_floor_usd($country) * $qty : 0.0;   /* the dollar figure stops at the same floor */
    $usd += max($lineUsd - ($pct > 0 ? round($lineUsd * $pct / 100, 2) : 0.0), min($lineUsd, $floorUsd));
    $listLocal += $lineLocal; $bv += (float)$unit['bv'] * $qty;
  }
  $currency = strtoupper((string)($country['currency'] ?? 'USD'));
  $local = round($local, $currency === 'USD' ? 2 : 0);
  /* a Brand Partner never pays more for a live bundle than a shopper does: where the bundle price is below the member
     prices added up (Nigeria, at 25% off), the partner pays the bundle price */
  if ($bundle && $memberChannel && bundle_offer($pack)['live']) {
    $deal = pack_derived_unit($pack, 'retail', $country);
    if ($deal !== null && (float)$deal['local'] < $local) { $local = (float)$deal['local']; $usd = (float)$deal['usd']; }
  }
  /* a bundle carries no pack PV: its volume is its bottles' BV, cut in step with its price, as Mix & save cuts the BV of
     loose bottles (cart_compute()). Under the Reward Plan a discount never lowers points, so there it keeps them all. */
  $cut = ($listLocal > 0 && !(function_exists('plan_shop') && plan_shop($country))) ? min(1.0, $local / $listLocal) : 1.0;
  $unitBv = $bundle ? ($listLocal > 0 ? round($bv * $cut, 4) : 0.0) : pricing_product_bv($pack);
  return ['usd' => round($usd, 2), 'local' => $local, 'currency' => $currency, 'bv' => $unitBv, 'channel' => $channel];
}

/* A retail bundle's offer: the percent off each bottle's retail price and the window it runs in, from the setting
   'bundle.<id>' ({"percent":25,"starts_at":"2026-12-04 00:00","ends_at":"2026-12-25 23:59:59","zone":"America/Chicago"},
   Admin > Products, on the bundle). The times are read in the zone saved with them (US Central when none is), so the end
   time the site prints is the one the bag applies, whatever the server clock's zone. live: a percent from 1 to 60, an end
   time, and now inside the window. A bundle that is not live is not on sale (catalog_product_row_available()). */
function bundle_offer(array $pack): array {
  $raw = function_exists('setting') ? setting('bundle.'.(int)($pack['product_id'] ?? 0), null) : null;
  $raw = is_array($raw) ? $raw : [];
  $zoneName = trim((string)($raw['zone'] ?? '')) ?: 'America/Chicago';
  try { $zone = new DateTimeZone($zoneName); } catch (Throwable $e) { $zoneName = 'America/Chicago'; $zone = new DateTimeZone($zoneName); }
  $at = static function ($value) use ($zone): ?DateTimeImmutable {
    $value = trim((string)$value);
    if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', $value)) return null;
    try { return new DateTimeImmutable($value, $zone); } catch (Throwable $e) { return null; }
  };
  $pct = (int)($raw['percent'] ?? 0);
  $starts = $at($raw['starts_at'] ?? ''); $ends = $at($raw['ends_at'] ?? '');
  $now = bundle_now();
  $live = $pct >= 1 && $pct <= 60 && $ends !== null && $now <= $ends && ($starts === null || $now >= $starts) && ($starts === null || $starts < $ends);
  return ['percent' => $pct, 'starts' => $starts, 'ends' => $ends, 'zone' => $zoneName, 'live' => $live];
}

/* The clock bundle_offer() reads. Tests set $GLOBALS['upward_bundle_now'] to a DateTimeImmutable. */
function bundle_now(): DateTimeImmutable {
  $now = $GLOBALS['upward_bundle_now'] ?? null;
  return $now instanceof DateTimeImmutable ? $now : new DateTimeImmutable('now');
}

/* When a bundle's price ends, in words: "December 25 at 11:59 PM CST". '' when it has no end time. */
function bundle_ends_text(array $offer): string {
  $ends = $offer['ends'] ?? null;
  return $ends instanceof DateTimeImmutable ? $ends->format('F j').' at '.$ends->format('g:i A T') : '';
}

/* A saving with no cents printed when it has none: "$18", not "$18.00" (the hero and the top bar, as Seed prints them). */
function money_short(float $amount, string $currency): string {
  return (string)preg_replace('/\.00$/', '', money_in($amount, $currency));
}

/* The bottles in the new label design, the only ones a featured bundle may show (the hero art uses the real bottles).
   Tests set $GLOBALS['upward_new_design_skus'] to their own fixture SKUs. */
function new_design_skus(): array {
  $t = $GLOBALS['upward_new_design_skus'] ?? null;
  if (is_array($t)) return $t;
  return ['UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-CARDIOFLOW-60', 'UPW-CELLIFEIQ-60', 'UPW-UROBALANCE-60', 'UPW-PRIMEMAX-60'];
}

/* The dated bundle the site features while it is on sale (owner, 2026-12-04: a Christmas deal on the home page; Seed puts
   its season's offer in the hero and the top bar): the first retail bundle that is on sale now, whose bottles are all
   found and all in the new label design. The figures are the ones the bag charges: unit (the bundle's price in this
   country and channel), loose (the same bottles bought one by one in one bag), save (0 for a Brand Partner, who never sees
   a struck price), each (the price per bottle when it divides evenly). null outside the bundle's dates. */
function live_featured_bundle(): ?array {
  if (!function_exists('product_is_bundle') || !function_exists('products') || !function_exists('price_unit')) return null;
  static $memo = [];
  $channel = price_channel_current(); $country = function_exists('country_current') ? (country_current()['country_code'] ?? '') : '';
  $key = $channel.'|'.$country.'|'.intdiv((int)bundle_now()->format('U'), 60);
  if (array_key_exists($key, $memo)) return $memo[$key];
  $found = null;
  foreach (products(" where price>0 and status<>'0' and is_pack=1 and product_type=3 order by product_id ") as $b) {
    $offer = bundle_offer($b);
    if (!$offer['live'] || (function_exists('catalog_product_row_available') && !catalog_product_row_available($b))) continue;
    $c = pack_contents($b); $raw = 0; $l = db();
    $q = $l ? @mysqli_query($l, 'SELECT COUNT(*) FROM m_pack_items WHERE pack_product_id='.(int)$b['product_id']) : false;
    if ($q) $raw = (int)mysqli_fetch_row($q)[0];
    if (!$c['items'] || count($c['items']) !== $raw) continue;   /* every bottle in it is found */
    $ok = true; foreach ($c['items'] as $it) if (!in_array((string)($it['row']['sku'] ?? ''), new_design_skus(), true)) $ok = false;
    if (!$ok) continue;
    $u = price_unit($b, $channel); $loose = pack_loose_price($b);
    $member = pricing_is_member_channel($u['channel']);
    $save = (!$member && $loose > (float)$u['local'] + 0.009) ? round($loose - (float)$u['local'], 2) : 0.0;
    $dp = strtoupper((string)$u['currency']) === 'USD' ? 2 : 0; $each = round((float)$u['local'] / max(1, $c['bottles']), $dp);
    $found = ['row' => $b, 'c' => $c, 'offer' => $offer, 'unit' => $u, 'loose' => $loose, 'save' => $save, 'member' => $member,
      'each' => abs($each * $c['bottles'] - (float)$u['local']) < 0.005 ? $each : 0.0];
    break;
  }
  return $memo[$key] = $found;
}

/* The photo a bundle has of its real bottles together (the Christmas Trio's scene, as its product page leads with), or
   '' when it has none. */
function bundle_scene_url(array $row): string {
  $scene = ['UPW-BUNDLE-CHRISTMAS' => 'xmas-trio'][(string)($row['sku'] ?? '')] ?? '';
  $file = dirname(__DIR__).'/assets/products/'.$scene.'.webp';
  return ($scene !== '' && is_file($file)) ? '/m/assets/products/'.$scene.'.webp?v='.(int)@filemtime($file) : '';
}

/* A product's picture for a small square (the search suggestions, the menu): a bottle cropped to the bottle; a bundle with
   a photo of its bottles, that photo's square thumbnail; any other pack, its bottles side by side, up to three (the drawn
   pack picture is a 1000 px file, 130 to 190 KB, too heavy for a 48 px square). Loaded lazily (m/inc/images.php). */
function product_small_pic_html(array $p, string $sizes = '48px'): string {
  if (!function_exists('img_html')) return '';
  $scene = bundle_scene_url($p);
  if ($scene !== '') return img_html($scene, ['kind' => 'thumb', 'alt' => '', 'sizes' => $sizes, 'width' => 160, 'height' => 160]);
  if (function_exists('product_is_pack') && product_is_pack($p)) {
    $seen = []; $h = '';
    foreach (pack_contents($p)['items'] as $it) {
      $id = (int)($it['row']['product_id'] ?? 0); if ($id <= 0 || isset($seen[$id])) continue; $seen[$id] = true;
      $h .= img_html(pphoto($it['row']), ['kind' => 'tight', 'alt' => '', 'sizes' => '24px', 'width' => 160, 'height' => 264]);
      if (count($seen) === 3) break;
    }
    if ($h !== '') return '<span class="pic-stack">'.$h.'</span>';
  }
  return img_html(pphoto($p), ['kind' => 'tight', 'alt' => '', 'sizes' => $sizes, 'width' => 160, 'height' => 264]);
}

/* The season's bundle as one tile (the menu on a phone, the page-not-found page): its photo, name, the saving and end date
   the top bar states, and its price, all from live_featured_bundle(); nothing when no bundle is on sale. */
function featured_bundle_tile_html(?array $fb, string $class): string {
  if (!$fb) return '';
  $row = $fb['row']; $cur = (string)$fb['unit']['currency'];
  $when = ($fb['offer']['ends'] ?? null) instanceof DateTimeInterface ? ' until '.$fb['offer']['ends']->format('F j') : '';
  $note = ($fb['save'] > 0 ? 'Save '.money_short((float)$fb['save'], $cur) : (string)$fb['c']['bottles'].' bottles, one order').$when;
  return '<a class="'.esc($class).'" href="/m/product.php?id='.(int)$row['product_id'].'"><span class="deal-pic">'.product_small_pic_html($row, '96px').'</span>'
       .'<span class="deal-t"><b>'.esc((string)$row['product_name']).'</b><small>'.esc($note).'</small></span>'
       .'<span class="deal-p">'.esc(money_in((float)$fb['unit']['local'], $cur)).'</span></a>';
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

/* What a pack's retail price already holds: a pack costs its bottles less the Mix & save level they reach together
   (pack_derived_unit()), so its saving is in the price and pack_saving() is 0. This says so, so a pack never reads as
   having no saving: ['pct' => the Mix & save percent, 'bottles' => how many, 'each' => one bottle's share as money, only
   when the price splits evenly to the cent, else '']. null for a bundle (it has its own dated price), a pack with no
   contents, any price but retail, or no Mix & save level. $unit is the pack's price_unit(). */
function pack_mix_included(array $pack, array $unit): ?array {
  if (!function_exists('product_is_pack') || !product_is_pack($pack) || (function_exists('product_is_bundle') && product_is_bundle($pack))) return null;
  if ((string)($unit['channel'] ?? '') !== 'retail') return null;
  $c = pack_contents($pack); $n = (int)$c['bottles'];
  if (!$c['items'] || $n < 1) return null;
  @include_once __DIR__.'/offers.php';
  $pct = function_exists('routine_pct') ? (int)routine_pct($n) : 0;
  if ($pct <= 0) return null;
  $local = (float)($unit['local'] ?? 0); $each = round($local / $n, 2);
  return ['pct' => $pct, 'bottles' => $n, 'each' => ($local > 0 && abs($each * $n - $local) < 0.005) ? money_in($each, (string)($unit['currency'] ?? 'USD')) : ''];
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
    $row = function_exists('product_row') ? product_row($productId) : product($productId);   /* a bottle off sale today stays in the pack, which then waits off sale with it (pack_available()) */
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
    /* a bundle's line is stored with is_pack=0 (it is not a Brand Partner pack), and a pack or bundle may be off sale by
       the time of a refund or an approval: the stored row says what it is */
    if (!$isPack) { $row = function_exists('product_row') ? product_row($pid) : product($pid); $isPack = $row && function_exists('product_is_pack') && product_is_pack($row); }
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

/* Publish the packs the migrations add, once each: every bottle in the pack is on sale and the pack has the approvals a
   bottle needs. A pack someone has already decided about in the admin is left alone. $which picks the packs: the deploy
   (bin/launch-prepare.php) publishes the packs of every country; the packs of program countries wait for the scheduler
   (m/cron.d/48-program-packs.php), because the deploy runs while the code before it is still serving, and code from before
   the Reward Plan would sell them everywhere. Returns [how many were published, the packs that wait and why]. */
function packs_publish_once(mysqli $db, callable $which): array {
    $evidence = ['PRODUCT_APPROVAL_REF', 'CLAIMS_APPROVAL_REF', 'PRICING_APPROVAL_REF', 'FULFILLMENT_APPROVAL_REF'];
    $published = 0; $waiting = [];
    catalog_publications(true);   /* the bottles published a moment ago count */
    $packRows = $db->query("SELECT * FROM eshop_products WHERE is_pack=1 AND (sku LIKE 'UPW-PACK-%' OR sku='UPW-BUNDLE-CHRISTMAS') ORDER BY product_id");   /* the Christmas Trio of migration 067 only: a bundle added in the admin is published there, by a person (review 2026-12-04) */
    while ($packRows && ($row = $packRows->fetch_assoc())) {
        if (!$which($row)) continue;
        $pid = (int)$row['product_id'];
        $pubKey = 'launch.published.'.strtolower(str_replace('-', '_', (string)$row['sku']));
        if (setting($pubKey, '') === '1') continue;
        $pq = $db->prepare("SELECT publication_status FROM m_catalog_publications WHERE product_id=? LIMIT 1");
        $pq->bind_param('i', $pid); $pq->execute();
        $current = (string)($pq->get_result()->fetch_assoc()['publication_status'] ?? '');
        if ($current === 'published') { setting_save($db, $pubKey, '1', 'launch-setup', 'Already published'); continue; }
        if ($current !== '') continue;   /* someone has already decided about this pack in the admin (retired, draft): leave it */
        $missing = [];
        foreach ($evidence as $ref) if (ops_ref($ref) === '') $missing[] = $ref;
        if ((float)$row['price'] <= 0) $missing[] = 'price';
        if ((float)$row['dp'] <= 0) $missing[] = 'member price';
        if ((float)$row['bv'] <= 0) $missing[] = 'BV';
        if (trim((string)($row['description'] ?? '')) === '') $missing[] = 'label text';
        $items = pack_items($pid, true);
        if (!$items) $missing[] = 'its bottles';
        foreach ($items as $it) if (!catalog_product_row_available($it['row'])) $missing[] = (string)$it['row']['product_name'].' on sale';
        if ($missing) { $waiting[] = (string)$row['product_name'].' (needs '.implode(', ', $missing).')'; continue; }

        $row['status'] = '1';
        $digest = catalog_product_digest($row);
        $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $stock = (int)$row['qty']; $op = 'launch-setup';
        $db->begin_transaction();
        try {
            $on = $db->prepare("UPDATE eshop_products SET status='1' WHERE product_id=?"); $on->bind_param('i', $pid); $on->execute();
            $pub = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE publication_status='published',approved_price=VALUES(approved_price),approved_points=VALUES(approved_points),approved_bv=VALUES(approved_bv),approved_stock=VALUES(approved_stock),product_sha256=VALUES(product_sha256),published_by=VALUES(published_by),published_at=NOW(),retired_by='',retired_at=NULL");
            $pub->bind_param('idddiss', $pid, $price, $points, $bv, $stock, $digest, $op); $pub->execute();
            setting_save($db, $pubKey, '1', 'launch-setup', 'Published at launch');
            $db->commit();
        } catch (Throwable $e) { $db->rollback(); throw $e; }
        $published++;
    }
    return [$published, $waiting];
}
