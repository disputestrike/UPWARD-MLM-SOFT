<?php
declare(strict_types=1);

/*
 * Owner switches, delivery zones, launch setup and role access (real MySQL).
 *  - switches and approvals saved in the back end, a server variable still wins, every change audited
 *  - delivery priced by ZIP, state and city for the United States and Nigeria, in the bag totals
 *  - bin/launch-prepare.php: stock 500 once, publish once, never again over later admin changes
 *  - which admin roles can open the new pages
 * Creates every fixture it needs and removes it afterwards.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=switches-shipping-ci-secret-at-least-32-characters');
foreach (['STOREFRONT_ENABLED', 'CHECKOUT_ENABLED', 'COMMISSIONS_ENABLED', 'PRICING_APPROVAL_REF', 'SUBSCRIPTION_DISCOUNT_PERCENT', 'SHIPPING_FLAT_RATE'] as $n) putenv($n);
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/stock.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/admin/inc.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function ss_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function ss_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }

/* ---------- switches and approvals ---------- */
ss_check('the shop and checkout start on, and money out starts off', ops_flag('STOREFRONT_ENABLED') && ops_flag('CHECKOUT_ENABLED') && !ops_flag('COMMISSIONS_ENABLED') && !ops_flag('PAYOUTS_ENABLED') && !ops_flag('SUBSCRIPTIONS_ENABLED'));
ss_check('every approval starts as the owner approval', ops_ref('PRICING_APPROVAL_REF') === 'OWNER-APPROVED-2026-10-11' && ops_ref('CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF') === 'OWNER-APPROVED-2026-10-11');
$seed = require __DIR__.'/../database/seed/ops.php';
$names = []; foreach (ops_registry() as $items) foreach ($items as $i) $names[$i[0]] = $i[3];
$refs = array_column(ops_approvals(), 0); $vals = []; foreach (ops_values() as $v) $vals[$v[0]] = $v[3];
ss_check('the seed file matches the switches, approvals and values the page lists', $seed['switches'] === $names && $seed['approvals'] === $refs && $seed['values'] === $vals);
ss_check('a saved value is used by the code that used to read the server variable', (string)ops_value('SUBSCRIPTION_DISCOUNT_PERCENT') === '10' && approved_marketing_programs() !== [] && marketing_program_approved('brand_welcome', 'v1'));
putenv('STOREFRONT_ENABLED=0');
ss_check('a server variable that is set wins over the saved switch', !ops_flag('STOREFRONT_ENABLED') && ops_forced_by_server('STOREFRONT_ENABLED'));
putenv('STOREFRONT_ENABLED');
ss_check('without it the saved switch applies again', ops_flag('STOREFRONT_ENABLED') && !ops_forced_by_server('STOREFRONT_ENABLED'));
$changed = ops_save($db, 'COMMISSIONS_ENABLED', '1', 'switch-test', 'rehearsal');
ss_check('turning commissions on takes effect everywhere and is audited', $changed && commissions_enabled() && (int)$db->query("SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='ops.commissions_enabled' AND changed_by='switch-test' AND reason='rehearsal'")->fetch_row()[0] === 1);
ops_save($db, 'COMMISSIONS_ENABLED', '0', 'switch-test', 'rehearsal over');
ss_check('and off again', !commissions_enabled());
$bad = 0;
foreach ([['NOT_A_SWITCH', '1'], ['COMMISSIONS_ENABLED', 'maybe']] as [$n, $v]) { try { ops_save($db, $n, $v, 'switch-test'); } catch (InvalidArgumentException $e) { $bad++; } }
ss_check('an unknown name or a switch that is not on or off is refused', $bad === 2);
ops_save($db, 'CLAIMS_APPROVAL_REF', 'claims-memo <b>7</b> / 2026', 'switch-test', 'test');
ss_check('an approval reference is stored without markup characters', strpos(ops_ref('CLAIMS_APPROVAL_REF'), '<') === false && strpos(ops_ref('CLAIMS_APPROVAL_REF'), '>') === false && strpos(ops_ref('CLAIMS_APPROVAL_REF'), 'claims-memo') === 0);
ops_save($db, 'CLAIMS_APPROVAL_REF', 'OWNER-APPROVED-2026-10-11', 'switch-test', 'restore');

/* ---------- delivery zones ---------- */
ss_sql($db, "UPDATE m_shipping_zones SET active=1,per_extra_unit_local=0");
shipping_zones_for('US', true);
ss_check('as shipped, every US order is delivered free and every page says so', shipping_always_free('US') && !shipping_always_free('NG') && free_shipping_line(country_get('US')) === 'Free shipping on every order' && shipping_for_destination(country_get('US'), 39.99, 1, [])['estimated'] === false);
require_once __DIR__.'/support_us_zone_prices.php'; test_us_zone_prices($db);   /* the rest of this test prices zones that charge */

/* ---------- a price per country where it differs (m_product_country_prices) ---------- */
$cpProduct = ['product_id' => 987654, 'price' => 39.99, 'dp' => 25.00, 'bv' => 25, 'points' => 25];
ss_sql($db, "INSERT INTO m_product_country_prices (product_id,country_code,retail_usd,member_usd,updated_by) VALUES (987654,'NG',30.00,NULL,'test') ON DUPLICATE KEY UPDATE retail_usd=30.00, member_usd=NULL");
pricing_country_price(0, '', true);
$cpUs = price_unit($cpProduct, 'retail', country_get('US')); $cpNg = price_unit($cpProduct, 'retail', country_get('NG')); $cpNgMember = price_unit($cpProduct, 'member_placed', country_get('NG'));
ss_check('a country with its own retail price is priced from it; the others use the catalogue price', abs($cpUs['usd'] - 39.99) < 0.001 && abs($cpNg['usd'] - 30.00) < 0.001);
ss_check('a blank member price falls back to the catalogue member price, and the points never change', abs($cpNgMember['usd'] - 25.00) < 0.001 && (float)$cpNg['bv'] === (float)$cpUs['bv']);
ss_sql($db, 'DELETE FROM m_product_country_prices WHERE product_id=987654');
pricing_country_price(0, '', true);
 shipping_zones_for('US', true); shipping_zones_for('NG', true);
ss_check('the United States and Nigeria start with delivery zones', (int)$db->query("SELECT COUNT(*) FROM m_shipping_zones WHERE country_code='US' AND active=1")->fetch_row()[0] === 6 && (int)$db->query("SELECT COUNT(*) FROM m_shipping_zones WHERE country_code='NG' AND active=1")->fetch_row()[0] === 5);
ss_check('delivery is ready (so checkout can open) without the server shipping rate', shipping_zones_exist() && shipping_config_ready());
ss_check('US states read as codes from codes and names', shipping_us_state_code('Texas') === 'TX' && shipping_us_state_code(' tx ') === 'TX' && shipping_us_state_code('Narnia') === '' && shipping_state_key('NG', 'FCT') === 'federal capital territory');
$us = country_get('US'); $ng = country_get('NG');
$q = static fn(array $c, float $net, int $units, array $dest) => shipping_for_destination($c, $net, $units, $dest);
$r = $q($us, 60, 2, ['state' => 'TX', 'zip' => '75039', 'city' => 'Irving']);
ss_check('an Irving ZIP falls in the Dallas and Fort Worth zone', $r && $r['zone'] === 'Dallas and Fort Worth area' && abs($r['amount'] - 5.95) < 0.001 && !$r['estimated']);
$r = $q($us, 60, 2, ['state' => 'TX', 'zip' => '78701', 'city' => 'Austin']);
ss_check('an Austin ZIP is Texas, not Dallas', $r['zone'] === 'Texas and neighboring states' && abs($r['amount'] - 7.50) < 0.001);
$r = $q($us, 60, 2, ['state' => 'Texas', 'zip' => '76102', 'city' => 'Fort Worth']);
ss_check('a ZIP range (760 to 762) matches and a state typed as a name works', $r['zone'] === 'Dallas and Fort Worth area');
ss_check('Alaska, a coast state and a central state are priced by their zones', abs($q($us, 60, 2, ['state' => 'AK'])['amount'] - 16.0) < 0.001 && abs($q($us, 60, 2, ['state' => 'CA'])['amount'] - 11.5) < 0.001 && abs($q($us, 60, 2, ['state' => 'IL'])['amount'] - 9.5) < 0.001);
$r = $q($us, 60, 2, []);
ss_check('with no address the standard price is an estimate', $r['estimated'] && $r['zone'] === 'Rest of the United States' && abs($r['amount'] - 11.5) < 0.001);
ss_check('an order of $100 or more ships free in every zone', abs($q($us, 100, 2, ['state' => 'AK'])['amount']) < 0.001 && abs($q($us, 99.99, 2, ['state' => 'AK'])['amount'] - 16.0) < 0.001);
$r = $q($ng, 30000, 1, ['state' => 'Lagos', 'city' => 'Ikeja']);
ss_check('Lagos, Abuja (typed FCT) and Kano are priced separately in naira', abs($r['amount'] - 3000) < 0.001 && abs($q($ng, 30000, 1, ['state' => 'FCT'])['amount'] - 3500) < 0.001 && abs($q($ng, 30000, 1, ['state' => 'Kano'])['amount'] - 6500) < 0.001 && abs($q($ng, 150000, 1, ['state' => 'Kano'])['amount']) < 0.001);
ss_sql($db, "UPDATE m_shipping_zones SET per_extra_unit_local=1.5 WHERE country_code='US' AND name='Texas and neighboring states'"); shipping_zones_for('US', true);
ss_check('an extra price per unit after the first is added', abs($q($us, 60, 3, ['state' => 'TX', 'zip' => '78701'])['amount'] - 10.5) < 0.001);
ss_sql($db, "UPDATE m_shipping_zones SET per_extra_unit_local=0 WHERE country_code='US'"); shipping_zones_for('US', true);
ss_sql($db, "UPDATE m_shipping_zones SET active=0 WHERE country_code='US' AND match_kind='rest'"); shipping_zones_for('US', true);
$r = $q($us, 60, 2, ['state' => 'ZZ', 'zip' => '00000']);
ss_check('an address no zone covers is flagged so checkout can refuse it', $r['unmatched'] === true);
ss_sql($db, "UPDATE m_shipping_zones SET active=1 WHERE country_code='US' AND match_kind='rest'"); shipping_zones_for('US', true);
ss_check('the free-shipping line follows the zones', abs(pricing_free_shipping_threshold($us) - 100.0) < 0.001 && abs(pricing_free_shipping_threshold($ng) - 150000.0) < 0.001);

/* the bag totals */
ss_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0)");
foreach (['price'=>'DECIMAL(14,2) NOT NULL DEFAULT 0','points'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','bv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image'=>"VARCHAR(190) NOT NULL DEFAULT ''",
  'description'=>'TEXT NULL','category'=>"VARCHAR(80) NOT NULL DEFAULT ''",'status'=>"VARCHAR(24) NOT NULL DEFAULT '0'",'sku'=>"VARCHAR(80) NOT NULL DEFAULT ''",
  'dp'=>'DOUBLE NOT NULL DEFAULT 0','is_pack'=>'TINYINT(1) NOT NULL DEFAULT 0','pack_pv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image_2'=>"VARCHAR(225) NOT NULL DEFAULT ''",
  'image_3'=>"VARCHAR(225) NOT NULL DEFAULT ''",'image_4'=>"VARCHAR(225) NOT NULL DEFAULT ''",'product_type'=>'INT NOT NULL DEFAULT 0'] as $col => $definition) {
    $safe = $db->real_escape_string($col);
    if ((int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND COLUMN_NAME='{$safe}'")->fetch_row()[0] === 0) ss_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$definition}");
}
ss_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=0,enabled=1 WHERE country_code='US'");
ss_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=0,enabled=1 WHERE country_code='NG'");
settings_all(true); countries_all(false, true);
ss_sql($db, "UPDATE m_offers SET active=0 WHERE type='routine'"); routine_tiers(true);
ss_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN (900801,900802)");
ss_sql($db, "DELETE FROM eshop_products WHERE product_id IN (900801,900802) OR sku='UPW-PRESSBALANCE-60'");
ss_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (900801,'Ship Bottle A',30,25,25,25,500,'','Test product','capsules','1','TEST-900801',0,0,0)");
$row = $db->query("SELECT * FROM eshop_products WHERE product_id=900801")->fetch_assoc();
$stmt = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (900801,'published',30,25,25,500,?,'ship-test',NOW())");
$digest = catalog_product_digest($row); $stmt->bind_param('s', $digest); $stmt->execute(); catalog_publications(true);

$_SESSION = ['m_country' => 'US']; $_SESSION['mcart'] = [900801 => 2];
$t = cart_compute();
ss_check('a bag with no address shows the standard price as an estimate', abs($t['shipping'] - 11.5) < 0.001 && $t['shipping_estimated'] === true && $t['shipping_zone'] === 'Rest of the United States');
$t = cart_compute('TX', '75039', 'Irving');
ss_check('typing the address prices delivery by zone and the total follows', abs($t['shipping'] - 5.95) < 0.001 && $t['shipping_estimated'] === false && abs($t['total'] - 65.95) < 0.001);
$_SESSION['mship_to'] = ['state' => 'CA', 'zip' => '90210', 'city' => 'Beverly Hills'];
$t = cart_compute();
ss_check('the address from checkout is remembered for the bag', abs($t['shipping'] - 11.5) < 0.001 && $t['shipping_estimated'] === false);
unset($_SESSION['mship_to']);
$_SESSION = ['m_country' => 'NG', 'mcart' => [900801 => 1]];
$t = cart_compute('Lagos', '', 'Ikeja');
ss_check('a Nigerian bag is priced by state in naira', $t['currency'] === 'NGN' && abs($t['shipping'] - 3000) < 0.001 && $t['shipping_zone'] === 'Lagos');
$t = cart_compute('Kano');
ss_check('and a northern state costs more', abs($t['shipping'] - 6500) < 0.001);

/* ---------- launch setup ---------- */
$php = PHP_BINARY;
ss_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (900802,'PressBalance',30,25,25,25,3,'','A real label text.','capsules','0','UPW-PRESSBALANCE-60',0,0,0)");
ss_sql($db, "DELETE FROM m_settings WHERE setting_key LIKE 'launch.%'");
$out = (string)shell_exec(escapeshellarg($php).' '.escapeshellarg(__DIR__.'/../bin/launch-prepare.php').' 2>&1');
$p = $db->query("SELECT qty,status FROM eshop_products WHERE product_id=900802")->fetch_assoc();
$pub = (string)($db->query("SELECT publication_status FROM m_catalog_publications WHERE product_id=900802")->fetch_row()[0] ?? '');
ss_check('launch setup sets opening stock to 500 and publishes a ready product', $p && (int)$p['qty'] === 500 && (string)$p['status'] === '1' && $pub === 'published' && strpos($out, 'stocked 1, published 1') !== false);
ss_check('the stock change is in the ledger', (int)$db->query("SELECT COUNT(*) FROM m_stock_movements WHERE product_id=900802 AND operator='launch-setup' AND delta=497 AND qty_after=500")->fetch_row()[0] === 1);
ss_sql($db, "UPDATE eshop_products SET qty=42 WHERE product_id=900802");
ss_sql($db, "UPDATE m_catalog_publications SET publication_status='retired' WHERE product_id=900802");
shell_exec(escapeshellarg($php).' '.escapeshellarg(__DIR__.'/../bin/launch-prepare.php').' 2>&1');
$p = $db->query("SELECT qty FROM eshop_products WHERE product_id=900802")->fetch_assoc();
$pub = (string)$db->query("SELECT publication_status FROM m_catalog_publications WHERE product_id=900802")->fetch_row()[0];
ss_check('running it again leaves later admin choices alone (stock stays 42, a retired product stays retired)', (int)$p['qty'] === 42 && $pub === 'retired');

/* ---------- who can open what ---------- */
$can = static fn(string $page, string $role) => admin_operator_route_allowed($page, $role);
ss_check('admin opens every new page', $can('switches.php', 'admin') && $can('shipping.php', 'admin') && $can('lab-reports.php', 'admin') && $can('launch.php', 'admin'));
ss_check('finance and fulfilment manage shipping and the launch checklist, not switches', $can('shipping.php', 'finance') && $can('shipping.php', 'fulfilment') && $can('launch.php', 'finance') && !$can('switches.php', 'finance') && !$can('switches.php', 'fulfilment'));
ss_check('marketing manages lab reports and partner email only', $can('lab-reports.php', 'marketing') && $can('partner-email.php', 'marketing') && !$can('shipping.php', 'marketing') && !$can('payouts.php', 'marketing') && !$can('switches.php', 'marketing'));
ss_check('finance does not reach lab reports or partner email, support and viewer see no money pages', !$can('lab-reports.php', 'finance') && !$can('partner-email.php', 'finance') && !$can('payouts.php', 'support') && !$can('payouts.php', 'viewer') && !$can('shipping.php', 'viewer'));

/* ---------- clean up ---------- */
ss_sql($db, "UPDATE m_offers SET active=1 WHERE type='routine'"); routine_tiers(true);
ss_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN (900801,900802)");
ss_sql($db, "DELETE FROM m_stock_movements WHERE product_id IN (900801,900802)");
ss_sql($db, "DELETE FROM eshop_products WHERE product_id IN (900801,900802)");
ss_sql($db, "DELETE FROM m_settings WHERE setting_key LIKE 'launch.%'");
ss_sql($db, "UPDATE m_shipping_zones SET active=1,per_extra_unit_local=0 WHERE country_code IN ('US','NG')");

if ($failures) { echo "\nSWITCHES AND SHIPPING FAILURES: {$failures}\n"; exit(1); }
echo "\nSWITCHES AND SHIPPING INTEGRATION PASS\n";
