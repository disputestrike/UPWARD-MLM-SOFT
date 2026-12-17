<?php
declare(strict_types=1);

/*
 * Retail bundles against a real MySQL (owner, 4 December 2026: "do a Christmas deal ... bundle some products"). A bundle
 * is a pack for its price, picture and stock (product type 3), with none of the Brand Partner pack rules:
 *   - its price comes from its bottles: the offer's percent off each bottle's retail price, in every country, and never
 *     more than the same bottles bought loose in one bag;
 *   - a Brand Partner never pays more for it than a shopper does;
 *   - it is on sale only inside its dates, read in the zone saved with them; outside them it is off sale, yet a refund
 *     still puts its bottles back;
 *   - it is no enrollment pack: no pack PV, any number of them, beside a pack or not;
 *   - no promo code or friend discount comes off it, and the bag says so;
 *   - a bottle off sale takes the bundle off sale rather than selling it short.
 * It sets up every country, setting and product it needs and puts them back afterwards.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/packs.php';
@include_once __DIR__.'/../m/inc/offers.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function bd_check(string $name, bool $condition): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n"; if (!$condition) $failures++; }
function bd_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function bd_near(float $a, float $b): bool { return abs($a - $b) < 0.005; }
$root = dirname(__DIR__);
$src = static fn(string $p): string => (string)file_get_contents($root.'/'.$p);
$chicago = new DateTimeZone('America/Chicago');
$at = static fn(string $when, ?DateTimeZone $zone = null): DateTimeImmutable => new DateTimeImmutable($when, $zone ?: $chicago);

/* ---------- the Christmas Trio from migration 067, when the database holds its three bottles ---------- */
$skus = ['UPW-CELLIFEIQ-60', 'UPW-GLUCOSEMAX-60', 'UPW-CARDIOFLOW-60'];
$hadCatalogue = $db->query("SHOW TABLES LIKE 'eshop_products'")->num_rows > 0;   /* the legacy catalogue is not migration-owned: a fresh database has none */
$complete = 0; $r = $hadCatalogue ? $db->query("SELECT sku, MAX(price>0 AND dp>0) AS ok FROM eshop_products WHERE is_pack=0 AND sku IN ('".implode("','", $skus)."') GROUP BY sku") : false;
while ($r && ($row = $r->fetch_assoc())) $complete += (int)$row['ok'];
$trio = $hadCatalogue ? $db->query("SELECT * FROM eshop_products WHERE sku='UPW-BUNDLE-CHRISTMAS'")->fetch_assoc() : null;
if ($complete === 3) {
    $tid = (int)($trio['product_id'] ?? 0);
    $items = []; $r = $db->query("SELECT p.sku FROM m_pack_items i JOIN eshop_products p ON p.product_id=i.product_id WHERE i.pack_product_id={$tid} AND i.qty=1 ORDER BY p.sku");
    while ($r && ($row = $r->fetch_row())) $items[] = (string)$row[0];
    $offer = $db->query("SELECT value_json FROM m_settings WHERE setting_key='bundle.{$tid}'")->fetch_row();
    $offer = $offer ? json_decode((string)$offer[0], true) : [];
    $sorted = $skus; sort($sorted);
    bd_check('migration 067 adds the Christmas Trio as a draft retail bundle: type 3, no pack PV, its three bottles',
        $trio && (int)$trio['is_pack'] === 1 && (int)$trio['product_type'] === 3 && (float)$trio['pack_pv'] === 0.0 && (string)$trio['status'] === '0' && $items === $sorted);
    bd_check('its offer is 25% off each bottle until December 25, 11:59 PM US Central',
        (int)($offer['percent'] ?? 0) === 25 && ($offer['ends_at'] ?? '') === '2026-12-25 23:59:59' && ($offer['zone'] ?? '') === 'America/Chicago');
} else {
    bd_check('migration 067 adds nothing while the line is not complete', !$trio);
}

/* ---------- fixtures: put back at the end ---------- */
$keepCountries = []; $r = $db->query("SELECT country_code,sales_rate,commission_rate,shipping_flat_local,free_shipping_threshold_local,vat_rate,enabled,brand_partner_program FROM m_countries WHERE country_code IN ('US','NG')");
while ($r && ($row = $r->fetch_assoc())) $keepCountries[$row['country_code']] = $row;
$keepOffers = []; $r = $db->query("SELECT id,active FROM m_offers"); while ($r && ($row = $r->fetch_assoc())) $keepOffers[(int)$row['id']] = (int)$row['active'];
$keepPromo = $db->query("SELECT value,active,first_order_only,kind FROM m_promos WHERE code='WELCOME15'")->fetch_assoc();
bd_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,vat_rate=0,enabled=1 WHERE country_code='US'");
/* bundles are a retail offer: off where the Brand Partner program runs (m/inc/plan_shop.php, tested in
   plan_shop_integration_test.php). The naira sums here are a retail country's, so the program is off for this test. */
bd_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,vat_rate=7.5,enabled=1,brand_partner_program=0 WHERE country_code='NG'");
bd_sql($db, "UPDATE m_offers SET active=0 WHERE type<>'routine'");
bd_sql($db, "UPDATE m_offers SET active=1 WHERE type='routine'");
bd_sql($db, "UPDATE m_promos SET value=15,active=1,first_order_only=1,kind='percent' WHERE code='WELCOME15'");
countries_all(false, true); routine_tiers(true);

bd_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) bd_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
$ids = [900901, 900902, 900903, 900904, 900905, 900910, 900911, 900912];
$idList = implode(',', $ids);
bd_sql($db, "DELETE FROM m_pack_items WHERE pack_product_id IN ({$idList})");
bd_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$idList})");
bd_sql($db, "DELETE FROM eshop_products WHERE product_id IN ({$idList})");
bd_sql($db, "DELETE FROM m_settings WHERE setting_key IN ('bundle.900910','bundle.900911')");
/* three bottles at 39.99 (member 25.00), two more with a member price of 36.00, a bundle of each kind (pack PV typed on
   the first one, which a bundle must ignore) and a Brand Partner pack */
bd_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (900901,'Bundle Bottle A',39.99,25,25,25,500,'','Test bottle','capsules','1','BDT-900901',0,0,0),
  (900902,'Bundle Bottle B',39.99,25,25,25,500,'','Test bottle','capsules','1','BDT-900902',0,0,0),
  (900903,'Bundle Bottle C',39.99,25,25,25,500,'','Test bottle','capsules','1','BDT-900903',0,0,0),
  (900904,'Bundle Bottle D',39.99,36,25,25,500,'','Test bottle','capsules','1','BDT-900904',0,0,0),
  (900905,'Bundle Bottle E',39.99,36,25,25,500,'','Test bottle','capsules','1','BDT-900905',0,0,0),
  (900910,'Bundle Trio',119.97,75,75,75,0,'','Test bundle','Packs','1','BDT-900910',1,50,3),
  (900911,'Bundle Duo',79.98,72,50,50,0,'','Test bundle','Packs','1','BDT-900911',1,0,3),
  (900912,'Bundle Starter Pack',79.98,50,50,50,0,'','Test pack','Packs','1','BDT-900912',1,50,1)");
bd_sql($db, "INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES (900910,900901,1),(900910,900902,1),(900910,900903,1),(900911,900904,1),(900911,900905,1),(900912,900901,1),(900912,900902,1)");
foreach ($ids as $pid) {
    $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();
    $digest = catalog_product_digest($row); $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
    $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'bundle:test',NOW())");
    $st->bind_param('idddis', $pid, $price, $points, $bv, $qty, $digest); $st->execute();
}
$offer = ['percent' => 25, 'starts_at' => '2026-12-04 00:00:00', 'ends_at' => '2026-12-25 23:59:59', 'zone' => 'America/Chicago'];
setting_save($db, 'bundle.900910', $offer, 'bundle-test', 'bundle integration fixture');
setting_save($db, 'bundle.900911', $offer, 'bundle-test', 'bundle integration fixture');
settings_all(true); catalog_publications(true);
foreach ([900910, 900911, 900912] as $pid) pack_items($pid, true);
$row = static fn(int $pid): array => $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();
$bag = static function (array $cart, string $code = '', string $country = 'US'): array {
    $_SESSION = ['m_country' => $country, 'mcart' => $cart];
    if ($code !== '') $_SESSION['mcode'] = $code;
    return cart_compute();
};
$line = static function (array $t, int $pid): array { foreach ($t['items'] as $it) if ((int)$it['product_id'] === $pid) return $it; return []; };
$US = country_get('US'); $NG = country_get('NG');

/* ---------- what a bundle is ---------- */
$trioRow = $row(900910); $starterRow = $row(900912);
bd_check('a type-3 pack is a retail bundle and no enrollment pack; a type-1 pack is an enrollment pack',
    product_is_bundle($trioRow) && !product_is_enrollment_pack($trioRow) && product_is_pack($trioRow) && product_is_enrollment_pack($starterRow) && !product_is_bundle($starterRow));
bd_check('a bundle carries no pack PV, even with one typed on it', product_pack_pv($trioRow) === 0.0 && product_pack_pv($starterRow) === 50.0);

/* ---------- inside its dates ---------- */
$GLOBALS['upward_bundle_now'] = $at('2026-12-10 12:00:00');
$o = bundle_offer($trioRow);
bd_check('inside its dates the offer is live and its end reads in US Central', $o['live'] && $o['percent'] === 25 && bundle_ends_text($o) === 'December 25 at 11:59 PM CST');
bd_check('it is on sale', catalog_product_row_available($trioRow) && product(900910) !== null);
$us = price_unit($trioRow, 'retail', $US);
bd_check('US retail: 25% off each 39.99 bottle, 3 x 29.99 = 89.97, though 119.97 is typed on it', bd_near((float)$us['local'], 89.97));
bd_check('the struck price is the same bottles loose in one bag (107.97 after Mix & save), so the saving is 18.00', bd_near(pack_loose_price($trioRow, $US), 107.97) && bd_near(pack_saving($trioRow, $US), 18.00));
$ng = price_unit($trioRow, 'retail', $NG); $ngLoose = pack_loose_price($trioRow, $NG);
bd_check('Nigeria: the bundle is cheaper than the same bottles loose, in whole naira', (float)$ng['local'] > 0 && (float)$ng['local'] < $ngLoose && (float)$ng['local'] === round((float)$ng['local']) && $ng['currency'] === 'NGN');
$ngList = 0.0; $ngBv = 0.0;
foreach ([900901, 900902, 900903] as $pid) { $u = price_unit($row($pid), 'retail', $NG); $ngList += pricing_round((float)$u['local']); $ngBv += (float)$u['bv']; }
bd_check('its volume is its bottles\' BV cut in step with its price, as Mix & save cuts loose bottles', bd_near((float)$ng['bv'], round($ngBv * (float)$ng['local'] / $ngList, 4)) && (float)$ng['bv'] < $ngBv);
bd_check('a Brand Partner pays the member prices added up when that is less (3 x 25.00 = 75.00)', bd_near((float)price_unit($trioRow, 'member_placed', $US)['local'], 75.00));
$duoRow = $row(900911);
bd_check('and never more than a shopper: the Duo\'s member prices (72.00) are capped at its bundle price (59.98)',
    bd_near((float)price_unit($duoRow, 'retail', $US)['local'], 59.98) && bd_near((float)price_unit($duoRow, 'member_placed', $US)['local'], 59.98) && bd_near((float)price_unit($duoRow, 'member_online', $US)['local'], 59.98));
bd_check('in Nigeria too, no member channel pays more than retail', (float)price_unit($trioRow, 'member_placed', $NG)['local'] <= (float)$ng['local'] && (float)price_unit($duoRow, 'member_placed', $NG)['local'] <= (float)price_unit($duoRow, 'retail', $NG)['local']);

/* ---------- the bag ---------- */
$t = $bag([900910 => 1]);
$l = $line($t, 900910);
bd_check('alone in the bag it costs 89.97, as a bundle line that is not a pack line', bd_near((float)$t['products_total'], 89.97) && (int)$l['is_bundle'] === 1 && (int)$l['is_pack'] === 0 && (int)$t['has_pack'] === 0);
$t = $bag([900910 => 2]);
bd_check('two of them for gifts: 179.94, no one-pack limit', bd_near((float)$t['products_total'], 179.94) && (int)$line($t, 900910)['qty'] === 2);
$t = $bag([900910 => 1], 'WELCOME15');
bd_check('a promo code takes nothing off a bundle, and the bag says why', bd_near((float)$t['discount'], 0.0) && strpos((string)$t['code_note'], 'does not apply to a bundle') !== false);
$t = $bag([900910 => 1, 900901 => 1], 'WELCOME15');
bd_check('beside it a loose bottle reaches 4 bottles (15% off, 33.99) and the code comes off that bottle only (5.10): 118.86',
    (int)$t['mix_units'] === 4 && bd_near((float)$line($t, 900901)['line'], 39.99) && bd_near((float)$t['discount'], 5.10) && bd_near((float)$t['products_total'], 118.86));
bd_check('so the bundle line keeps its full 89.97 and the bottle line carries the code (28.89)', bd_near((float)$line($t, 900910)['net_line_sales'], 89.97) && bd_near((float)$line($t, 900901)['net_line_sales'], 28.89));
$loose = $bag([900901 => 1, 900902 => 1, 900903 => 1], 'WELCOME15');
bd_check('the bundle beats the same three bottles loose with the welcome code (91.77)', bd_near((float)$loose['products_total'], 91.77) && (float)$loose['products_total'] > 89.97);
$t = $bag([900912 => 1, 900910 => 2]);
bd_check('beside a Brand Partner pack both stay in the bag: the pack once, the bundles twice', (int)$line($t, 900912)['qty'] === 1 && (int)$line($t, 900912)['is_pack'] === 1 && (int)$line($t, 900910)['qty'] === 2);
$t = $bag([900912 => 1, 900910 => 1]);
$loose5 = $bag([900901 => 2, 900902 => 2, 900903 => 1]);
bd_check('a Starter Pack beside the bundle reaches the 5-bottle level (15%): 67.98, what its two bottles cost loose in that bag', bd_near((float)$line($t, 900912)['net_line_sales'], 67.98) && (int)$t['mix_units'] === 5 && bd_near((float)$loose5['products_total'], 5 * 33.99));
setting_save($db, 'bundle.900911', ['percent' => 5] + $offer, 'bundle-test', 'bundle integration fixture'); settings_all(true);
$t = $bag([900911 => 2], '', 'NG'); $l = $line($t, 900911);
$dU = price_unit($row(900904), 'retail', $NG); $eU = price_unit($row(900905), 'retail', $NG);
$listNg = pricing_round((float)$dU['local']) + pricing_round((float)$eU['local']); $bvNg = (float)$dU['bv'] + (float)$eU['bv'];
bd_check('two 5% bundles reach the 4-bottle level (15%) and are topped up to it', (int)$t['mix_units'] === 4 && (float)$t['qty_savings'] > 0 && abs((float)$l['net_line_sales'] - 2 * pack_price_at_tier($duoRow, $NG, 15)) < 1.0);
bd_check('and their BV is cut in step with the price they are sold at', $bvNg > 0 && abs((float)$l['line_bv'] - $bvNg * (float)$l['net_line_sales'] / $listNg) < 0.01);
setting_save($db, 'bundle.900911', $offer, 'bundle-test', 'bundle integration fixture'); settings_all(true);
$t = $bag([900910 => 1], '', 'NG');
bd_check('in Nigeria the bag charges the bundle price', bd_near((float)$line($t, 900910)['line'], (float)$ng['local']));

/* ---------- the dates ---------- */
$GLOBALS['upward_bundle_now'] = $at('2026-12-03 23:59:59');
bd_check('before it starts it is off sale', !bundle_offer($trioRow)['live'] && !catalog_product_row_available($trioRow) && product(900910) === null);
$GLOBALS['upward_bundle_now'] = $at('2026-12-26 05:59:59', new DateTimeZone('UTC'));
bd_check('11:59:59 PM Central on December 25 is still inside it, whatever the server clock\'s zone', bundle_offer($trioRow)['live']);
$GLOBALS['upward_bundle_now'] = $at('2026-12-26 06:00:00', new DateTimeZone('UTC'));
bd_check('a second later it is off sale', !bundle_offer($trioRow)['live'] && product(900910) === null);
$t = $bag([900910 => 1]);
bd_check('and a bag holding it drops it', !$line($t, 900910));
$GLOBALS['upward_bundle_now'] = $at('2027-01-20 10:00:00');
bd_check('a refund after the offer ended still puts its bottles back, not the bundle row', pack_sale_lines([['product_id' => 900910, 'qty' => 2, 'is_pack' => 0]]) === [900901 => 2, 900902 => 2, 900903 => 2] && pack_expand_map([900910 => 1]) === [900901 => 1, 900902 => 1, 900903 => 1]);
$GLOBALS['upward_bundle_now'] = $at('2026-12-10 12:00:00');
foreach ([['percent' => 61] + $offer, ['percent' => 0] + $offer, ['ends_at' => ''] + $offer, ['starts_at' => '2026-12-26 00:00:00'] + $offer] as $bad) {
    setting_save($db, 'bundle.900910', $bad, 'bundle-test', 'bundle integration fixture'); settings_all(true);
    if (bundle_offer($trioRow)['live']) { bd_check('an offer over 60%, at 0%, with no end or starting after it ends is never live', false); break; }
}
bd_check('an offer over 60%, at 0%, with no end or starting after it ends is never live (checked above)', true);
setting_save($db, 'bundle.900910', $offer, 'bundle-test', 'bundle integration fixture'); settings_all(true);

/* ---------- a bottle off sale ---------- */
bd_sql($db, 'UPDATE eshop_products SET status=0 WHERE product_id=900903');
pack_items(900910, true);
bd_check('a bottle taken off sale takes the bundle off sale instead of selling two bottles at a three-bottle price', count(pack_items(900910)) === 3 && !pack_available($trioRow) && product(900910) === null);
bd_sql($db, 'UPDATE eshop_products SET status=1 WHERE product_id=900903');
pack_items(900910, true);
bd_check('back on sale with the bottle', pack_available($trioRow) && product(900910) !== null);

/* ---------- the bag's stock note (review 2026-12-04) ---------- */
@include_once __DIR__.'/../m/inc/stock.php';
bd_check('the bag warns when more bundles are asked for than their bottles can make (500 of each)', function_exists('bag_stock_note') && bag_stock_note($trioRow, 500) === '' && strpos(bag_stock_note($trioRow, 501), 'Only 500 left') !== false && bag_stock_note($starterRow, 1) === '');

/* ---------- the pages and the admin ---------- */
bd_check('the home page shows the bundle slide only for a live offer whose bottles all carry the new design', strpos($src('m/inc/packs.php'), "if (!\$offer['live']") !== false && strpos($src('m/inc/packs.php'), 'new_design_skus(), true)') !== false && strpos($src('m/index.php'), 'live_featured_bundle()') !== false && strpos($src('m/index.php'), ' inert>') !== false);
bd_check('a Brand Partner sees a struck retail price and the "Brand Partner price" label only when the member price is lower', strpos($src('m/product.php'), "if (\$memberPricing && (float)\$retailUnit['local'] > (float)\$unit['local'] + 0.009)") !== false);
bd_check('the hero slides pause on hover and on keyboard focus apart, so leaving with the pointer never moves a focused slide', strpos($src('m/index.php'), 'if(!hov&&!foc&&!document.hidden)') !== false);
bd_check('the product page says the bundle price ends and codes do not apply', strpos($src('m/product.php'), 'Promo codes do not apply to a bundle.') !== false);
bd_check('Admin > Products keeps the percent between 1 and 60 and asks for an end date', strpos($src('m/admin/products.php'), 'function product_bundle_validate') !== false && strpos($src('m/admin/products.php'), "3=>'Retail bundle") !== false);
bd_check('bin/launch-prepare.php publishes the Christmas Trio with the packs, and never a bundle an admin added', strpos($src('bin/launch-prepare.php'), 'packs_publish_once(') !== false && strpos($src('m/inc/packs.php'), "sku='UPW-BUNDLE-CHRISTMAS'") !== false && strpos($src('m/inc/packs.php'), "UPW-BUNDLE-%") === false);
pack_items_save($db, 900911, [900904 => 1, 900905 => 1]);
bd_sql($db, 'UPDATE eshop_products SET status=0 WHERE product_id=900905');
pack_items_save($db, 900911, [900904 => 1, 900905 => 1]);
bd_check('saving a bundle keeps a bottle that is off sale today, and the bundle waits off sale with it', count(pack_items(900911, true)) === 2 && !pack_available($duoRow));
bd_sql($db, 'UPDATE eshop_products SET status=1 WHERE product_id=900905'); pack_items(900911, true);
bd_check('the Packs page lists every pack and bundle on sale, a bundle first, whatever its name', strpos($src('m/bundles.php'), "if(function_exists('product_is_pack')&&product_is_pack(\$product))return true;") !== false);
bd_check('adding a bundle never removes a pack from the bag', strpos($src('m/add.php'), 'if (product_is_enrollment_pack($p))') !== false);

/* ---------- the featured bundle: the hero's second slide and the top bar (Seed puts its season's offer in both) ---------- */
$GLOBALS['upward_new_design_skus'] = ['BDT-900901', 'BDT-900902', 'BDT-900903'];
$GLOBALS['upward_bundle_now'] = $at('2026-12-10 12:00:00');
$_SESSION = ['m_country' => 'US'];
$fb = live_featured_bundle();
bd_check('inside its dates the featured bundle is the Trio, at the price the bag charges, with the saving against the same bottles loose', is_array($fb) && (int)$fb['row']['product_id'] === 900910 && abs((float)$fb['unit']['local'] - 89.97) < 0.005 && abs($fb['loose'] - 107.97) < 0.005 && abs($fb['save'] - 18.0) < 0.005 && abs($fb['each'] - 29.99) < 0.005);
bd_check('a saving prints without cents when it has none ($18), and with them when it has ($18.50)', money_short(18.0, 'USD') === '$18' && money_short(18.5, 'USD') === '$18.50');
$GLOBALS['upward_new_design_skus'] = ['BDT-900901', 'BDT-900902'];
$GLOBALS['upward_bundle_now'] = $at('2026-12-10 12:01:00');
bd_check('a bundle with a bottle outside the new design is never featured', live_featured_bundle() === null);
$GLOBALS['upward_new_design_skus'] = ['BDT-900901', 'BDT-900902', 'BDT-900903'];
$GLOBALS['upward_bundle_now'] = $at('2026-12-26 06:00:00', new DateTimeZone('UTC'));
bd_check('after its end the featured bundle is gone, so the hero and the top bar are as before', live_featured_bundle() === null);
unset($GLOBALS['upward_new_design_skus']);
bd_check('the top bar leads with the featured bundle while it is on sale, and keeps every link it had', strpos($src('m/inc/header.php'), "live_featured_bundle()") !== false && strpos($src('m/inc/header.php'), 'mk-pill mk-pill-deal') !== false && strpos($src('m/inc/header.php'), 'Packs: the line together') !== false && strpos($src('m/inc/header.php'), '<a class="mk-pill" href="#footLead" id="joinPill">') !== false);
bd_check('with the deal up, no rule hides a top-bar link at any width (the bar wraps instead)', strpos($src('m/inc/upward.css'), '.mk-pill-2') === false && strpos($src('m/inc/upward.css'), '.mk-pill-deal~.mk-strip-link') === false && strpos($src('m/inc/upward.css'), '.mk-strip:has(.mk-pill-deal) .mk-strip-in{flex-wrap:wrap') !== false);
bd_check('the hero headline names the benefits and the saving; the slide tabs carry words', strpos($src('m/index.php'), "'h' => 'Support healthy cells, blood sugar and circulation, with %s off this Christmas.'") !== false && strpos($src('m/index.php'), '<span class="mk-sr">Slide 2: </span>') !== false);
bd_check('the home bottle strip keeps every card it had (the bundle too), and "from $x a day" comes from a daily bottle', strpos($src('m/index.php'), "product_is_bundle(\$c['row'])) continue;") === false && strpos($src('m/index.php'), '!product_program($f)') !== false);
bd_check('a pack or bundle page shows the saving at the price and suggests only bottles that are not in it', strpos($src('m/product.php'), 'class="pd-badge"') !== false && strpos($src('m/product.php'), "!in_array((int)\$r['product_id'], \$__inPack, true)") !== false);

/* ---------- put everything back ---------- */
unset($GLOBALS['upward_bundle_now']);
$_SESSION = [];
bd_sql($db, "DELETE FROM m_pack_items WHERE pack_product_id IN ({$idList})");
bd_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN ({$idList})");
bd_sql($db, "DELETE FROM eshop_products WHERE product_id IN ({$idList})");
bd_sql($db, "DELETE FROM m_settings WHERE setting_key IN ('bundle.900910','bundle.900911')");
foreach ($keepCountries as $code => $c) bd_sql($db, "UPDATE m_countries SET sales_rate=".(float)$c['sales_rate'].",commission_rate=".(float)$c['commission_rate'].",vat_rate=".(float)$c['vat_rate'].",enabled=".(int)$c['enabled'].",brand_partner_program=".(int)$c['brand_partner_program']." WHERE country_code='".$db->real_escape_string((string)$code)."'");
foreach ($keepOffers as $id => $active) bd_sql($db, "UPDATE m_offers SET active={$active} WHERE id={$id}");
if ($keepPromo) bd_sql($db, "UPDATE m_promos SET value=".(int)$keepPromo['value'].",active=".(int)$keepPromo['active'].",first_order_only=".(int)$keepPromo['first_order_only'].",kind='".$db->real_escape_string((string)$keepPromo['kind'])."' WHERE code='WELCOME15'");

echo $failures === 0 ? "\nBUNDLE PASS\n" : "\nBUNDLE FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
