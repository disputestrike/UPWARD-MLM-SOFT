<?php
declare(strict_types=1);

/*
 * The shop of the approved Reward Plan (owner, 2026-12-17) against a real MySQL: m/inc/plan_shop.php and everything that
 * asks it. Where the Brand Partner program runs no bottle is ever sold under $30 and no discount lowers points, whatever
 * mix of price list, channel, pack, quantity break, code and friend discount is in the bag; the offers are off until the
 * owner turns them on; Starter and Personal are a first pack, once; Standard and Premium can be bought again. A
 * retail-only country keeps the shop it had. Every fixture is made here and removed at the end.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
/* the friend discount needs the affiliate program switched on: only this test process sees these */
foreach (['PARTNER_PROGRAM_ENABLED' => '1', 'COMMISSIONS_ENABLED' => '1', 'PROMOTIONS_ENABLED' => '1', 'PARTNER_TERMS_VERSION' => 'pst-1', 'PARTNER_DISCLOSURE_VERSION' => 'pst-1', 'COMMISSION_RATE' => '10', 'AMBASSADOR_WELCOME' => '30'] as $k => $v) putenv($k.'='.$v);
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/auth.php';
require_once __DIR__.'/../m/inc/offers.php';
require_once __DIR__.'/../m/inc/partners.php';
require_once __DIR__.'/../m/inc/backoffice.php';
require_once __DIR__.'/../m/admin/inc.php';
/* m/admin/inc.php opens the whole catalogue for the office; this test shops like a visitor */
$officeSeesAll = catalog_sees_everything();
$GLOBALS['upward_catalog_everything'] = false;

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0; $passes = 0;
function ps_check(string $name, bool $ok, string $detail = ''): void { global $failures, $passes; echo ($ok ? 'PASS' : 'FAIL')." - {$name}".(!$ok && $detail !== '' ? " [{$detail}]" : '')."\n"; if ($ok) $passes++; else $failures++; }
function ps_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function ps_setting(mysqli $db, string $key, $value): void {
    if ($value === null) ps_sql($db, "DELETE FROM m_settings WHERE setting_key='".$db->real_escape_string($key)."'");
    else ps_sql($db, "REPLACE INTO m_settings (setting_key,value_json,updated_by) VALUES ('".$db->real_escape_string($key)."','".$db->real_escape_string((string)json_encode($value))."','pst')");
    settings_all(true);
}

/* ---------- keep what is there, then build the stage ---------- */
$keepCountries = []; $r = $db->query("SELECT * FROM m_countries WHERE country_code IN ('US','NG')"); while ($r && ($row = $r->fetch_assoc())) $keepCountries[$row['country_code']] = $row;
$keepOffers = []; $r = $db->query('SELECT id,active FROM m_offers'); while ($r && ($row = $r->fetch_assoc())) $keepOffers[(int)$row['id']] = (int)$row['active'];
$keepSettings = []; $r = $db->query("SELECT setting_key,value_json,updated_by FROM m_settings WHERE setting_key LIKE 'pricing.%' OR setting_key LIKE 'plan.%' OR setting_key='default_country'"); while ($r && ($row = $r->fetch_assoc())) $keepSettings[$row['setting_key']] = $row;
$bottles = [908001, 908002, 908003, 908004, 908005, 908006];
$packs = ['starter' => 908011, 'personal' => 908012, 'standard' => 908013, 'premium' => 908014, 'us' => 908015];
$bundle = 908016;
$all = implode(',', array_merge($bottles, array_values($packs), [$bundle]));
$clean = static function () use ($db, $all): void {
    foreach (["DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.email LIKE '%@planshop.test'",
        "DELETE FROM m_orders WHERE email LIKE '%@planshop.test'",
        "DELETE FROM m_account_credentials WHERE person_ref LIKE 'PSTREF-%'",
        "DELETE FROM m_people WHERE person_ref LIKE 'PSTREF-%'",
        "DELETE FROM m_partner_profiles WHERE partner_ref='PSTFRIEND'",
        "DELETE FROM m_legacy_record_versions WHERE run_ref='pst'",
        "DELETE FROM m_promos WHERE code LIKE 'PST%'",
        "DELETE FROM m_offers WHERE type IN ('routine','qty_break') AND discount_pct IN (41,42,43)",
        "DELETE FROM m_product_country_prices WHERE product_id IN ({$all})",
        "DELETE FROM m_pack_items WHERE pack_product_id IN ({$all})",
        "DELETE FROM m_catalog_publications WHERE product_id IN ({$all})",
        "DELETE FROM eshop_products WHERE product_id IN ({$all})",
        "DELETE FROM m_settings WHERE setting_key LIKE 'pack.9080%' OR setting_key LIKE 'bundle.9080%' OR setting_key LIKE 'plan.%'",
        "DELETE FROM m_settings_audit WHERE changed_by='pst' OR setting_key LIKE 'product.9080%'"] as $sql) $db->query($sql);
};
register_shutdown_function(static function () use ($db, $clean, $keepCountries, $keepOffers, $keepSettings, $officeSeesAll): void {
    $clean();
    foreach ($keepCountries as $code => $row) {
        $set = [];
        foreach (['sales_rate', 'commission_rate', 'vat_rate', 'enabled', 'brand_partner_program', 'shipping_flat_local', 'free_shipping_threshold_local'] as $column) if (array_key_exists($column, $row)) $set[] = "{$column}=".($row[$column] === null ? 'NULL' : (float)$row[$column]);
        $db->query('UPDATE m_countries SET '.implode(',', $set)." WHERE country_code='{$code}'");
    }
    foreach ($keepOffers as $id => $active) $db->query("UPDATE m_offers SET active={$active} WHERE id={$id}");
    $db->query("DELETE FROM m_settings WHERE setting_key LIKE 'pricing.%'");
    foreach ($keepSettings as $key => $row) $db->query("REPLACE INTO m_settings (setting_key,value_json,updated_by) VALUES ('".$db->real_escape_string($key)."','".$db->real_escape_string((string)$row['value_json'])."','".$db->real_escape_string((string)$row['updated_by'])."')");
    $GLOBALS['upward_catalog_everything'] = $officeSeesAll;
});
ps_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(190) NOT NULL DEFAULT '', description TEXT, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(24) NOT NULL DEFAULT '0', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) ps_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$def}");
$clean();
ps_sql($db, "DELETE FROM m_settings WHERE setting_key LIKE 'pricing.%'");
ps_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,vat_rate=7.5,enabled=1,brand_partner_program=1,shipping_flat_local=0,free_shipping_threshold_local=0 WHERE country_code='NG'");
ps_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,vat_rate=0,enabled=1,brand_partner_program=0 WHERE country_code='US'");
ps_sql($db, 'UPDATE m_offers SET active=0');
settings_all(true); countries_all(false, true);

/* bottle => [retail, member, points, Nigerian retail, Nigerian member]: 908002 has no Nigerian price, 908003 has one typed
   under the lowest price, 908004 sells above it */
$line = [908001 => [39.99, 25, 25, 36, 30], 908002 => [39.99, 25, 25, null, null], 908003 => [34.99, 25.19, 25, 28, 22], 908004 => [49.99, 40, 25, 69.9, 45.25], 908005 => [39.99, 25, 25, 36, 30], 908006 => [39.99, 25, 25, 36, 30]];
foreach ($line as $id => [$price, $dp, $pv, $ngRetail, $ngMember]) {
    ps_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES ({$id},'PST Bottle {$id}',{$price},{$dp},{$pv},{$pv},900,'','A bottle','9','1','PST-{$id}',0,0,0)");
    if ($ngRetail !== null) ps_sql($db, "INSERT INTO m_product_country_prices (product_id,country_code,retail_usd,member_usd,updated_by) VALUES ({$id},'NG',{$ngRetail},{$ngMember},'pst')");
}
$packSpec = ['starter' => ['Starter', 25, [908001]], 'personal' => ['Personal', 50, [908001, 908002]], 'standard' => ['Standard', 100, [908001, 908002, 908005, 908006]],
    'premium' => ['Premium', 150, [908001, 908002, 908003, 908004, 908005, 908006]], 'us' => ['US Starter', 50, [908001, 908002]]];
foreach ($packSpec as $key => [$name, $pv, $holds]) {
    $id = $packs[$key];
    $price = array_sum(array_map(static fn($b) => $line[$b][0], $holds)); $dp = array_sum(array_map(static fn($b) => $line[$b][1], $holds));
    ps_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES ({$id},'PST {$name} Pack',{$price},{$dp},{$pv},{$pv},0,'','A pack','Packs','1','PST-{$id}',1,{$pv},1)");
    foreach ($holds as $b) ps_sql($db, "INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES ({$id},{$b},1)");
}
ps_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES ({$bundle},'PST Duo',79.98,50,50,50,0,'','A bundle','Packs','1','PST-{$bundle}',1,0,3)");
foreach ([908001, 908002] as $b) ps_sql($db, "INSERT INTO m_pack_items (pack_product_id,product_id,qty) VALUES ({$bundle},{$b},1)");
ps_setting($db, 'bundle.'.$bundle, ['percent' => 60, 'starts_at' => '2026-01-01 00:00:00', 'ends_at' => '2036-01-01 00:00:00', 'zone' => 'America/Chicago']);
foreach (['starter' => ['program', true], 'personal' => ['program', true], 'us' => ['retail', false]] as $key => [$where, $first]) ps_setting($db, 'pack.'.$packs[$key], ['where' => $where, 'first_only' => $first]);
foreach (explode(',', $all) as $pid) {
    $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc(); $digest = catalog_product_digest($row);
    $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'pst',NOW())");
    $a = (int)$pid; $b = (float)$row['price']; $c = (float)$row['points']; $d = (float)$row['bv']; $e = (int)$row['qty'];
    $st->bind_param('idddis', $a, $b, $c, $d, $e, $digest); $st->execute();
}
catalog_publications(true);
foreach ($packs as $id) pack_items($id, true);
pack_items($bundle, true);
/* people: a partner who never bought, one who bought here, one who bought in the old system, one the old system shows with
   no pack, one whose first pack is waiting to be paid */
foreach (['NEW', 'PAID', 'OLD', 'OLDFREE', 'WAIT'] as $tag) {
    $email = strtolower($tag).'@planshop.test';
    ps_sql($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES ('PSTREF-{$tag}','distributor','PST-{$tag}','{$email}','".hash('sha256', $email)."','PST {$tag}','active','".hash('sha256', 'pst'.$tag)."')");
    ps_sql($db, "INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at) VALUES ('PSTREF-{$tag}','x','active',NOW())");
}
foreach (['OLD' => 1, 'OLDFREE' => 0] as $tag => $plan) ps_sql($db, "INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json) VALUES ('pst','user_registration','pst-{$tag}','PST-{$tag}','".hash('sha256', 'pstrec'.$tag)."','{\"user_plan\":\"{$plan}\"}')");
function ps_visit(string $country, string $tag = ''): void {
    $_SESSION = ['m_country' => $country];
    if ($tag !== '') $_SESSION += ['m_person_ref' => 'PSTREF-'.$tag, 'm_distributor_id' => 'PST-'.$tag, 'm_business_login_at' => time(), 'm_last_seen' => time()];
}
function ps_paid_pack(mysqli $db, string $tag, int $packId, string $status = 'paid', string $payment = 'captured'): void {
    $set = ['ref' => 'PST-'.$tag.'-'.$packId, 'email' => strtolower($tag).'@planshop.test', 'user_id' => 'PST-'.$tag, 'status' => $status, 'payment_status' => $payment, 'total' => '30'];
    ps_sql($db, 'INSERT INTO m_orders (`'.implode('`,`', array_keys($set))."`) VALUES ('".implode("','", $set)."')");
    ps_sql($db, 'INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_pack) VALUES ('.(int)$db->insert_id.",{$packId},'pack',1,30,1)");
}
$ng = country_get('NG'); $us = country_get('US');

/* ---------- 1. where the rules hold ---------- */
ps_check('the plan shop rules hold in Nigeria and nowhere the program does not run', plan_shop($ng) && !plan_shop($us));
ps_check('the lowest bottle price is $30, 45,000 naira, and there is none in a retail country', plan_bottle_floor_usd($ng) === 30.0 && plan_bottle_floor_local($ng) === 45000.0 && plan_bottle_floor_usd($us) === 0.0 && plan_bottle_floor_local($us) === 0.0);
ps_check('a rate that does not divide evenly rounds the lowest price up, never down', plan_bottle_floor_local(array_merge($ng, ['sales_rate' => 1500.017])) === 45001.0);
ps_check('the offers are off in Nigeria until switched on, and on in a retail country', !retail_offers_on($ng) && retail_offers_on($us));

/* ---------- 2. prices ---------- */
ps_visit('NG');
$low = [];
foreach ($bottles as $id) foreach (pricing_channels() as $channel) { $u = price_unit(product_row($id), $channel, $ng); if ($u['usd'] < 30 || $u['local'] < 45000 || (float)$u['bv'] !== 25.0) $low[] = $id.'/'.$channel.'='.$u['local']; }
ps_check('no bottle is under $30 (45,000 naira) on any channel in Nigeria, whatever its price list says, and each carries 25 points', $low === [], implode(' ', $low));
$ngn = static fn(int $id, string $channel): float => (float)price_unit(product_row($id), $channel, $ng)['local'];
ps_check('a customer pays $36 and a partner $30, on every partner channel', $ngn(908001, 'retail') === 54000.0 && $ngn(908001, 'member_online') === 45000.0 && $ngn(908001, 'member_smartship') === 45000.0 && $ngn(908001, 'member_placed') === 45000.0);
ps_check('a price above the lowest is left alone', $ngn(908004, 'retail') === 104850.0 && $ngn(908004, 'member_placed') === 67875.0);
ps_check('the packs cost $30 a bottle: Starter 45,000, Personal 90,000, Standard 180,000', $ngn($packs['starter'], 'member_online') === 45000.0 && $ngn($packs['personal'], 'member_online') === 90000.0 && $ngn($packs['standard'], 'member_online') === 180000.0);
$points = []; foreach (['starter', 'personal', 'standard', 'premium'] as $key) $points[] = (float)price_unit(product_row($packs[$key]), 'member_online', $ng)['bv'];
ps_check('the packs carry 25, 50, 100 and 150 points', $points === [25.0, 50.0, 100.0, 150.0]);
ps_visit('US');
ps_check('a US bottle keeps its own prices: retail $39.99 and $34.99, member $25', price_unit(product_row(908001), 'retail', $us)['usd'] === 39.99 && price_unit(product_row(908003), 'retail', $us)['usd'] === 34.99 && price_unit(product_row(908001), 'member_placed', $us)['usd'] === 25.0);
$percents = []; foreach (pricing_percent_settings() as $key => $meta) if ($meta['channel'] !== 'customer_smartship') $percents[$key] = '0';
$raised = pricing_settings_save($db, $percents + ['plan.bottle_floor_usd' => '33'], 'pst', 'raise the lowest price');
ps_check('the owner can raise the lowest price in Admin > Pricing, and the US does not move', $raised['ok'] && $ngn(908001, 'member_online') === 49500.0 && $ngn($packs['personal'], 'member_online') === 99000.0 && price_unit(product_row(908001), 'retail', $us)['usd'] === 39.99, (string)json_encode($raised));
$refused = pricing_settings_save($db, $percents + ['plan.bottle_floor_usd' => '29.99'], 'pst', 'try to go under');
ps_check('nobody can set it under $30, and nothing is saved', !$refused['ok'] && plan_bottle_floor_usd($ng) === 33.0);
ps_setting($db, 'plan.bottle_floor_usd', 12);
ps_check('a lower figure written straight into the settings is ignored', plan_bottle_floor_usd($ng) === 30.0);
ps_setting($db, 'plan.bottle_floor_usd', null);
[$okLow] = pricing_country_price_save($db, product_row(908001), $ng, 54000.0, 44999.0, 'pst');
[$okSame] = pricing_country_price_save($db, product_row(908001), $ng, 54000.0, 45000.0, 'pst');
ps_check('a country price under 45,000 naira is refused, 45,000 is accepted', !$okLow && $okSame);

/* ---------- 3. which packs a visitor sees ---------- */
$sees = static function (array $ids): array { $out = []; foreach ($ids as $k => $id) if (product($id)) $out[] = $k; return $out; };
ps_visit('NG');
ps_check('a shopper in Nigeria who is not a partner sees no pack', $sees($packs) === [], implode(',', $sees($packs)));
ps_check('and no dated bundle while the offers are off', product($bundle) === null);
ps_visit('NG', 'NEW');
ps_check('a signed-in partner in Nigeria sees the four plan packs, not the US Starter', $sees($packs) === ['starter', 'personal', 'standard', 'premium'], implode(',', $sees($packs)));
ps_visit('US');
ps_check('a US shopper sees Standard, Premium and the US Starter, and not the 1-bottle Starter or the Personal', $sees($packs) === ['standard', 'premium', 'us'], implode(',', $sees($packs)));
ps_check('and the dated bundle', product($bundle) !== null);
$feedIds = static fn(array $country): array => array_values(array_intersect(array_merge(array_values($packs), [$bundle]), array_map(static fn($row) => (int)$row['product_id'], products_for_shopper_in($country))));
ps_check('the product feed of a country lists that country\'s shop, whoever fetches it: no pack or bundle for Nigeria, the retail packs and the bundle for the US', $feedIds($ng) === [] && $feedIds($us) === [$packs['standard'], $packs['premium'], $packs['us'], $bundle]);
ps_check('the office and the jobs see every pack', catalog_everything(static fn() => $sees($packs)) === array_keys($packs));
$formPacks = static fn(array $country): array => array_values(array_filter(array_map(static fn($p) => (int)$p['product']['product_id'], backoffice_packs($country)), static fn($id) => $id >= 908000 && $id < 909000));
ps_check('the enroll form for Nigeria lists its own four packs, smallest first', $formPacks($ng) === [$packs['starter'], $packs['personal'], $packs['standard'], $packs['premium']], implode(',', $formPacks($ng)));
$person = ['name' => 'PST Person', 'email' => 'join@planshop.test', 'phone' => '+2348012345678', 'country_code' => 'NG', 'address' => '1 Test Way', 'city' => 'Lagos', 'state' => (string)(array_values(backoffice_states_for('NG'))[0] ?? 'Lagos'), 'zip' => '100001', 'placement' => 'auto', 'fulfillment' => 'ship'];
$join = backoffice_enroll_validate($db, 'PST-NEW', ['product_id' => $packs['starter']] + $person);
ps_check('an enrollment in Nigeria takes the 1-bottle Starter and refuses the US Starter', $join[0] === true && backoffice_enroll_validate($db, 'PST-NEW', ['product_id' => $packs['us']] + $person) === [false, 'Choose a pack.'], $join[0] ? '' : (string)$join[1]);

/* ---------- 4. first pack only, and packs bought again ---------- */
ps_paid_pack($db, 'PAID', $packs['personal']);
ps_paid_pack($db, 'WAIT', $packs['starter'], 'reserved', 'unpaid');
$may = static fn(string $key, string $tag): bool => pack_refusal(product_row($packs[$key]), $ng, strtolower($tag).'@planshop.test', 'PST-'.$tag) === '';
ps_check('a new partner may join with any of the four packs', $may('starter', 'NEW') && $may('personal', 'NEW') && $may('standard', 'NEW') && $may('premium', 'NEW'));
ps_check('a partner who bought a pack here may buy Standard and Premium again, never Starter or Personal', !$may('starter', 'PAID') && !$may('personal', 'PAID') && $may('standard', 'PAID') && $may('premium', 'PAID'));
ps_check('the same for a member who bought a pack in the old system', !$may('starter', 'OLD') && !$may('personal', 'OLD') && $may('standard', 'OLD'));
ps_check('a member the old system shows with no pack can still join with Starter or Personal', $may('starter', 'OLDFREE') && $may('personal', 'OLDFREE'));
ps_check('in a retail country a pack is still one per person', pack_refusal(product_row($packs['standard']), $us, 'paid@planshop.test', 'PST-PAID') !== '' && pack_refusal(product_row($packs['standard']), $us, 'new@planshop.test', 'PST-NEW') === '');
$orderLine = static fn(string $key): array => [['product_id' => $packs[$key], 'is_pack' => 1, 'name' => $key]];
ps_check('at payment, a second first pack is refused while one is waiting to be paid; Standard is not', pack_order_refusal($orderLine('personal'), $ng, 'wait@planshop.test', 'PST-WAIT') !== '' && pack_order_refusal($orderLine('standard'), $ng, 'wait@planshop.test', 'PST-WAIT') === '');
ps_check('at payment, a pack of another country is refused', pack_order_refusal($orderLine('us'), $ng, 'new@planshop.test', 'PST-NEW') !== '');
ps_check('a retail country\'s checkout is not changed by this check', pack_order_refusal($orderLine('starter'), $us, 'paid@planshop.test', 'PST-PAID') === '');

/* ---------- 5. the bag ---------- */
$qtyIn = static function (array $t): array { $out = []; foreach ($t['items'] as $i) $out[(int)$i['product_id']] = (int)$i['qty']; ksort($out); return $out; };
ps_visit('NG', 'NEW'); $_SESSION['mcart'] = [$packs['starter'] => 3];
$t = cart_compute();
ps_check('a first pack is one in the bag however many were asked for: 45,000 naira, 25 points', $qtyIn($t) === [$packs['starter'] => 1] && (float)$t['subtotal'] === 45000.0 && (float)$t['commissionable_bv'] === 25.0);
$_SESSION['mcart'] = [$packs['standard'] => 2, $packs['premium'] => 1];
$t = cart_compute();
ps_check('Standard twice beside Premium: 14 bottles, 350 points, each bottle at $30 or its own higher price', $qtyIn($t) === [$packs['standard'] => 2, $packs['premium'] => 1] && (float)$t['commissionable_bv'] === 350.0 && (float)$t['subtotal'] === 2 * 180000.0 + 5 * 45000.0 + 67875.0, (string)json_encode([$t['subtotal'], $t['commissionable_bv']]));
$_SESSION['mcart'] = [$packs['starter'] => 1, $packs['standard'] => 1];
ps_check('a first pack stands alone: the second pack is not priced', $qtyIn(cart_compute()) === [$packs['starter'] => 1]);
ps_visit('NG', 'PAID'); $_SESSION['mcart'] = [$packs['personal'] => 1, $packs['standard'] => 1, 908001 => 2];
ps_check('a partner past their first pack: the Personal is dropped, Standard and the bottles stay', $qtyIn(cart_compute()) === [908001 => 2, $packs['standard'] => 1]);
ps_check('and the bag says why', str_contains(pack_bag_note($_SESSION['mcart']), 'first pack only'));
ps_visit('NG'); $_SESSION['mcart'] = [$packs['standard'] => 1, 908001 => 1];
ps_check('a pack left in the bag of someone who is not a partner is not priced', $qtyIn(cart_compute()) === [908001 => 1]);
ps_visit('US'); $_SESSION['mcart'] = [$packs['standard'] => 3];
ps_check('a US bag still holds one pack, quantity one', $qtyIn(cart_compute()) === [$packs['standard'] => 1]);
ps_visit('NG', 'NEW');
$bag = pack_into_bag([$packs['standard'] => 1, 908001 => 2], product($packs['starter']), 5);
ps_check('adding a first pack takes the other pack out and keeps the bottles', $bag == [908001 => 2, $packs['starter'] => 1]);
$bag = pack_into_bag($bag, product($packs['premium']), 2);
ps_check('adding Premium takes the first pack out', $bag == [908001 => 2, $packs['premium'] => 2]);
ps_check('and Standard goes in beside it, adding up', pack_into_bag(pack_into_bag($bag, product($packs['standard']), 1), product($packs['standard']), 1) == [908001 => 2, $packs['premium'] => 2, $packs['standard'] => 2]);

/* ---------- 6. the offers are off ---------- */
ps_sql($db, "INSERT INTO m_offers (type,trigger_product,min_qty,discount_pct,active) VALUES ('routine',0,2,41,1),('routine',0,4,42,1),('qty_break',0,3,43,1)");
ps_sql($db, "INSERT INTO m_promos (code,kind,value,label,min_subtotal,active,first_order_only) VALUES ('PSTFIRST','percent',15,'',0,1,1),('PSTBIG','percent',60,'',0,1,0),('PSTSHIP','freeship',0,'',0,1,0)");
ps_sql($db, "INSERT INTO m_partner_profiles (partner_ref,user_id,status,terms_version,disclosure_version,terms_accepted_at,disclosure_accepted_at,approved_at) VALUES ('PSTFRIEND','PSTFRIEND','approved','pst-1','pst-1',NOW(),NOW(),NOW())");
routine_tiers(true, $us);
ps_visit('NG'); $_SESSION += ['mcart' => [908001 => 4, 908003 => 1], 'mcode' => 'PSTBIG', 'mref' => 'PSTFRIEND'];
$t = cart_compute();
ps_check('in Nigeria a customer pays the retail price: no Mix & save, no code, no friend discount', (float)$t['qty_savings'] === 0.0 && (float)$t['discount'] === 0.0 && (float)$t['subtotal'] === 4 * 54000.0 + 45000.0 && (float)$t['commissionable_bv'] === 125.0, (string)json_encode([$t['subtotal'], $t['qty_savings'], $t['discount']]));
ps_check('no page is told of a tier or a percent code there; a free-shipping code still works', routine_tiers(false, $ng) === [] && routine_statement_in('NG') === '' && promo_lookup('PSTFIRST') === null && promo_lookup('PSTSHIP') !== null);
ps_visit('US'); $_SESSION += ['mcart' => [908001 => 4], 'mref' => 'PSTFRIEND'];
$t = cart_compute();
$usMix = (float)$t['qty_savings']; $_SESSION['mcart'] = [908001 => 1]; $usFriend = (float)cart_compute()['discount'];   /* Mix & save and the friend discount never add up, so each is shown on its own bag */
ps_check('the same offers still run in the US', $usMix > 0 && $usFriend > 0 && routine_statement_in('US') !== '' && promo_lookup('PSTFIRST') !== null, (string)json_encode([$usMix, $usFriend, routine_statement_in('US')]));

/* ---------- 7. every mix: never under $30 a bottle, always 25 points ---------- */
$bottlesIn = [$bundle => 2]; foreach ($bottles as $id) $bottlesIn[$id] = 1; foreach ($packSpec as $key => [, , $holds]) $bottlesIn[$packs[$key]] = count($holds);
mt_srand(20261217);
$bad = []; $bags = 0; $saved = 0; $atFloor = 0; $sumBad = 0;
foreach ([false, true] as $offersOn) {
    ps_setting($db, 'plan.retail_offers', $offersOn);
    foreach (['', 'NEW', 'PAID', 'OLD'] as $who) foreach (['', 'PSTFIRST', 'PSTBIG', 'PSTSHIP'] as $code) foreach ([false, true] as $friend) for ($n = 0; $n < 12; $n++) {
        ps_visit('NG', $who);
        $cart = []; foreach ((array)array_rand($bottlesIn, mt_rand(1, 5)) as $id) $cart[$id] = mt_rand(1, 6);
        $_SESSION['mcart'] = $cart; if ($code !== '') $_SESSION['mcode'] = $code; if ($friend) $_SESSION['mref'] = 'PSTFRIEND';
        $t = cart_compute(); $bags++; $net = 0.0;
        foreach ($t['items'] as $i) {
            $units = $bottlesIn[(int)$i['product_id']] * (int)$i['qty']; $net += (float)$i['net_line_sales'];
            if ((float)$i['net_line_sales'] < 45000 * $units - 0.001) $bad[] = "{$who}/{$code}/{$i['product_id']}x{$i['qty']}={$i['net_line_sales']}";
            if (abs((float)$i['line_bv'] - 25 * $units) > 0.0001) $bad[] = "points {$i['product_id']}x{$i['qty']}={$i['line_bv']}";
            if (abs((float)$i['net_line_sales'] - 45000 * $units) < 0.001) $atFloor++;
        }
        $charged = (float)$t['subtotal'] - (float)$t['savings'] - (float)$t['qty_savings'] - (float)$t['discount'];
        if (abs($net - (float)$t['commissionable_subtotal']) > 0.01 || abs($charged - $net) > 0.01) $sumBad++;
        if ((float)$t['qty_savings'] + (float)$t['discount'] > 0) { $saved++; if (!$offersOn) $bad[] = 'a saving with the offers off'; }
    }
}
ps_check("{$bags} random bags in Nigeria, every buyer, code, friend discount and offer setting: no bottle under 45,000 naira and 25 points on every bottle", $bad === [], count($bad).': '.implode(' | ', array_slice($bad, 0, 4)));
ps_check('the lines of every one of those bags add up to what is charged', $sumBad === 0, $sumBad.' bags');
ps_check('the test did put discounts to work and did push bottles down to the lowest price', $saved > 40 && $atFloor > 100, "saved {$saved}, at the lowest {$atFloor}");
ps_visit('NG'); $_SESSION += ['mcart' => [908001 => 1], 'mcode' => 'PSTBIG'];
$t = cart_compute();
ps_check('a 60% code on a $36 bottle stops at $30', (float)$t['commissionable_subtotal'] === 45000.0 && (float)$t['discount'] === 9000.0);
$_SESSION['mcart'] = [908003 => 1];
$t = cart_compute();
ps_check('a code that can take nothing off says so', str_contains((string)$t['code_note'], 'already at their lowest price') && (float)$t['discount'] === 0.0);
ps_check('a 60% bundle stops at $30 a bottle', product($bundle) !== null && price_unit(product($bundle), 'retail', $ng)['local'] >= 90000.0);
ps_setting($db, 'plan.retail_offers', null);

/* ---------- 8. the pages ---------- */
$runner = sys_get_temp_dir().'/plan_shop_render_'.getmypid().'.php';
file_put_contents($runner, '<?php session_id("pst".getmypid()); session_start(); $_SESSION = json_decode((string)getenv("PS_SESSION"), true) ?: []; $_GET = json_decode((string)getenv("PS_GET"), true) ?: []; $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = (string)getenv("PS_URI"); $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; require (string)getenv("PS_SCRIPT");');
$render = static function (string $page, array $get, string $country, string $tag = '', array $cart = []) use ($runner): string {
    ps_visit($country, $tag); if ($cart) $_SESSION['mcart'] = $cart;
    putenv('PS_SCRIPT='.dirname(__DIR__).'/m/'.$page); putenv('PS_URI=/m/'.$page); putenv('PS_GET='.json_encode($get)); putenv('PS_SESSION='.json_encode($_SESSION));
    $out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($runner).' 2>&1', $out); return implode("\n", $out);
};
$clear = static fn(string $page): bool => $page !== '' && !preg_match('/Fatal error|Warning:|Uncaught/', $page);
$page = $render('bundles.php', [], 'NG');
ps_check('the packs page tells a shopper in Nigeria that packs are for Brand Partners, and how to join', $clear($page) && str_contains($page, 'Packs are for Brand Partners.') && str_contains($page, 'brand-partners.php#join') && !str_contains($page, 'PST Standard Pack'));
$page = $render('bundles.php', [], 'NG', 'NEW');
ps_check('the packs page shows a partner the four packs and says which are a first pack', $clear($page) && str_contains($page, 'PST Starter Pack') && str_contains($page, 'PST Personal Pack') && str_contains($page, 'PST Premium Pack') && str_contains($page, 'PST Starter Pack and PST Personal Pack are first packs: you join with one of them, once. PST Standard Pack and PST Premium Pack can be bought again') && !str_contains($page, 'PST US Starter'));
$page = $render('bundles.php', [], 'US');
ps_check('the US packs page is the retail one', $clear($page) && str_contains($page, 'PST US Starter Pack') && !str_contains($page, 'PST Personal Pack') && !str_contains($page, 'are first packs'));
$page = $render('product.php', ['id' => $packs['starter']], 'NG', 'NEW');
ps_check('a first pack says it is bought once', $clear($page) && str_contains($page, 'first pack only'));
$page = $render('product.php', ['id' => $packs['standard']], 'NG', 'NEW');
ps_check('Standard says it can be bought again, and can be added more than once', $clear($page) && str_contains($page, 'buy it again at any time') && str_contains($page, 'max="20"'));
$page = $render('cart.php', [], 'NG', 'PAID', [$packs['personal'] => 1, 908001 => 1]);
ps_check('the bag page tells a partner why the Personal Pack is not in the bag', $clear($page) && str_contains($page, 'first pack only'));
$ngTerms = $render('page.php', ['slug' => 'promotions'], 'NG'); $usTerms = $render('page.php', ['slug' => 'promotions'], 'US');
ps_check('the promotional details open with a line for Nigeria that the offers do not apply there, and not in the US', $clear($ngTerms) && $clear($usTerms) && str_contains($ngTerms, 'the price shown on each bottle is the price you pay') && !str_contains($usTerms, 'the price shown on each bottle is the price you pay'), substr(trim(strip_tags($ngTerms)), 0, 160));
@unlink($runner);

/* ---------- 9. the office ---------- */
ps_setting($db, 'pack.'.$packs['premium'], ['where' => 'nowhere', 'first_only' => 1]);
ps_check('a pack rule with a place that does not exist means every country', pack_rule(['product_id' => $packs['premium']]) === ['where' => 'all', 'first_only' => true]);
$orderEntry = (string)file_get_contents(__DIR__.'/../m/admin/order-entry.php'); $productsAdmin = (string)file_get_contents(__DIR__.'/../m/admin/products.php'); $pricingAdmin = (string)file_get_contents(__DIR__.'/../m/admin/pricing.php');
ps_check('office order entry asks the same pack rules', str_contains($orderEntry, 'pack_sold_in($product,$country)') && str_contains($orderEntry, "pack_order_refusal([['product_id'=>\$productId"));
ps_check('the pack rule, the lowest price and the offers switch are edited in the admin', str_contains($productsAdmin, 'name="pack_where"') && str_contains($pricingAdmin, 'name="plan_bottle_floor_usd"') && str_contains($pricingAdmin, 'name="plan_retail_offers"'));

echo $failures === 0 ? "\nPLAN SHOP PASS ({$passes})\n" : "\nPLAN SHOP FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
