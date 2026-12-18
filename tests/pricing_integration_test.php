<?php
declare(strict_types=1);

/*
 * PRICING integration test (real MySQL): channel prices in dollars and local currency, packs,
 * the admin Pricing and Countries & rates saves (validation, audit, rate history), cart math
 * with country VAT and shipping, orders that freeze currency, country, rates, channel and
 * is_pack, retail-customer ownership from referral links, and admin role routes.
 * Creates every fixture it needs and removes its own fixed rows first.
 */
putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/auth.php';
require_once __DIR__.'/../m/admin/inc.php';

$db = db();
/* These totals are list prices without delivery zones; zones are tested in switches_shipping_integration_test.php. The
   zones are switched back to how they were when this test ends, however it ends, so the tests after it see them. */
$zonesBefore = []; $__z = $db ? @$db->query('SELECT id,active FROM m_shipping_zones') : false;
while ($__z && ($__row = $__z->fetch_assoc())) $zonesBefore[(int)$__row['id']] = (int)$__row['active'];
register_shutdown_function(static function () use ($db, $zonesBefore): void {
    foreach ($zonesBefore as $zoneId => $active) @$db->query('UPDATE m_shipping_zones SET active='.(int)$active.' WHERE id='.(int)$zoneId);
});
@$db->query("UPDATE m_shipping_zones SET active=0");
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0; $passes = 0;
function prt_check(string $name, bool $condition): void { global $failures, $passes; echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n"; if ($condition) $passes++; else $failures++; }
function prt_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function prt_scalar(mysqli $db, string $sql) { $q = $db->query($sql); $row = $q ? $q->fetch_row() : null; return $row ? $row[0] : null; }
function prt_column(mysqli $db, string $name, string $definition): void {
  $safe = $db->real_escape_string($name);
  if ((int)prt_scalar($db, "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND COLUMN_NAME='{$safe}'") === 0) prt_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$name}` {$definition}");
}
function prt_order(mysqli $db, string $ref): array { $stmt = $db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1'); $stmt->bind_param('s', $ref); $stmt->execute(); return $stmt->get_result()->fetch_assoc() ?: []; }
function prt_items(mysqli $db, string $ref): array { $stmt = $db->prepare('SELECT item.* FROM m_order_items item JOIN m_orders o ON o.id=item.order_id WHERE o.ref=? ORDER BY item.id'); $stmt->bind_param('s', $ref); $stmt->execute(); return $stmt->get_result()->fetch_all(MYSQLI_ASSOC); }
function prt_reset_session(): void { $_SESSION = []; }
/* An order exactly as checkout.php builds it from cart_compute() (no order-level pricing keys). */
function prt_checkout_order(array $t, string $email, string $status = 'reserved', array $extra = []): ?array {
  return create_order(array_merge(['email'=>$email,'name'=>'Pricing Test','phone'=>'','address'=>'1 Test Way','user_id'=>'','purchaser_person_ref'=>'',
    'items'=>$t['items'],'subtotal'=>$t['subtotal'],'commissionable_subtotal'=>$t['commissionable_subtotal'],'commissionable_bv'=>$t['commissionable_bv'],
    'discount'=>$t['discount'] + $t['savings'] + $t['qty_savings'],'shipping'=>$t['shipping'],'tax'=>$t['tax'],'tax_state'=>$t['tax_state'],'total'=>$t['total'],
    'code'=>$t['code'],'is_subscription'=>$t['is_subscription'],'source'=>'web','status'=>$status], $extra));
}

/* ---------- fixtures ---------- */
prt_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0)");
foreach (['price'=>'DECIMAL(14,2) NOT NULL DEFAULT 0','points'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','bv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image'=>"VARCHAR(190) NOT NULL DEFAULT ''",
  'description'=>'TEXT NULL','category'=>"VARCHAR(80) NOT NULL DEFAULT ''",'status'=>"VARCHAR(24) NOT NULL DEFAULT '0'",'sku'=>"VARCHAR(80) NOT NULL DEFAULT ''",
  'dp'=>'DOUBLE NOT NULL DEFAULT 0','is_pack'=>'TINYINT(1) NOT NULL DEFAULT 0','pack_pv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image_2'=>"VARCHAR(225) NOT NULL DEFAULT ''",
  'image_3'=>"VARCHAR(225) NOT NULL DEFAULT ''",'image_4'=>"VARCHAR(225) NOT NULL DEFAULT ''",'product_type'=>'INT NOT NULL DEFAULT 0'] as $name => $definition) prt_column($db, $name, $definition);

$emails = "'shopper@pricing.test','second@pricing.test','pack@pricing.test','legacy@pricing.test','partner@pricing.test','ambassador@pricing.test','badref@pricing.test','prc-sponsor@pricing.test','us@pricing.test'";
prt_sql($db, "DELETE item FROM m_order_items item JOIN m_orders o ON o.id=item.order_id WHERE o.email IN ({$emails})");
prt_sql($db, "DELETE FROM m_orders WHERE email IN ({$emails})");
prt_sql($db, "DELETE FROM m_customer_sponsors WHERE email IN ({$emails})");
prt_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN (900301,900302)");
prt_sql($db, "DELETE FROM eshop_products WHERE product_id IN (900301,900302)");
/* These totals are the list prices; the routine savings that migration 029 seeds are tested in trust_savings_integration_test.php. */
prt_sql($db, "UPDATE m_offers SET active=0 WHERE type='routine'");
register_shutdown_function(static function () use ($db) { @$db->query("UPDATE m_offers SET active=1 WHERE type='routine'"); });
prt_sql($db, "DELETE FROM m_account_credentials WHERE person_ref IN ('PRCPERSON-PARTNER')");
prt_sql($db, "DELETE FROM m_people WHERE legacy_distributor_id IN ('PRC-SPONSOR','PRC-SPONSOR2','PRC-INACTIVE','PRC-PARTNER')");
prt_sql($db, "DELETE FROM m_country_rate_history WHERE country_code IN ('XT') OR changed_by='pricing-test'");
prt_sql($db, "DELETE FROM m_countries WHERE country_code IN ('XT')");
prt_sql($db, "DELETE FROM m_settings WHERE setting_key LIKE 'pricing.%'");
prt_sql($db, "DELETE FROM m_settings_audit WHERE changed_by='pricing-test'");
prt_sql($db, "UPDATE m_settings SET value_json='\"US\"' WHERE setting_key='default_country'");
prt_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=7.5,enabled=1 WHERE country_code='NG'");
prt_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=0,enabled=1 WHERE country_code='US'");
/* Brand Partner prices and PV exist only where the Brand Partner program runs (go-live audit 2026-11-12, #59, #77, #80),
   so both countries this test prices in run it here; the switches are put back at the end. Retail-only countries are
   proven in tests/program_fix2_integration_test.php. */
$programBefore = [];
foreach (['NG', 'US'] as $programCode) $programBefore[$programCode] = (int)(($r = $db->query("SELECT brand_partner_program FROM m_countries WHERE country_code='{$programCode}'")) ? ($r->fetch_row()[0] ?? 0) : 0);
prt_sql($db, "UPDATE m_countries SET brand_partner_program=1 WHERE country_code IN ('NG','US')");
settings_all(true); countries_all(false, true);

prt_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (900301,'Pricing Bottle',60,50,25,25,50,'','Test product','capsules','1','TEST-900301',0,0,0),
  (900302,'Pricing Standard Pack',240,200,100,100,20,'','Test pack','capsules','1','TEST-900302',1,100,1)");
foreach ([900301, 900302] as $productId) {
  $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$productId}")->fetch_assoc();
  $digest = catalog_product_digest($row);
  $stmt = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'pricing-test',NOW())");
  $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
  $stmt->bind_param('idddis', $productId, $price, $points, $bv, $qty, $digest); $stmt->execute();
}
catalog_publications(true);

foreach ([['PRC-SPONSOR','active','prc-sponsor@pricing.test'],['PRC-SPONSOR2','active','prc-sponsor2@pricing.test'],['PRC-INACTIVE','inactive','prc-inactive@pricing.test'],['PRC-PARTNER','active','partner@pricing.test']] as [$memberId, $status, $email]) {
  $ref = $memberId === 'PRC-PARTNER' ? 'PRCPERSON-PARTNER' : 'PRCPERSON-'.substr(hash('sha256', $memberId), 0, 20);
  $hash = hash('sha256', $email); $source = hash('sha256', 'pricing-test|'.$memberId);
  $stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES (?,'distributor',?,?,?,?,?,?)");
  $stmt->bind_param('sssssss', $ref, $memberId, $email, $hash, $memberId, $status, $source); $stmt->execute();
}
$passwordHash = password_hash('not-used-in-this-test', PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at) VALUES ('PRCPERSON-PARTNER',?,'active',NOW())");
$stmt->bind_param('s', $passwordHash); $stmt->execute();

$us = country_get('US'); $ng = country_get('NG');
$bottle = product(900301); $pack = product(900302);
prt_check('fixtures: US and NG countries and both published products are available', $us && $ng && $bottle && $pack);
if (!$us || !$ng || !$bottle || !$pack) { echo "\n{$failures} PRICING FAILURE(S)\n"; exit(1); }

/* ---------- channel prices ---------- */
prt_check('default discounts: none for a partner online or on Smartship (Reward Plan, 17 December 2026), 10% customer Smartship',
  pricing_discount_percent('member_online') === 0.0 && pricing_discount_percent('member_smartship') === 0.0 && pricing_discount_percent('customer_smartship') === 10.0 && pricing_discount_percent('retail') === 0.0);
/* the sums below still prove the percentages: the owner can save one again. The bottle is $60 and $50 so that no figure
   here reaches the $30 lowest price of a program country, which tests/plan_shop_integration_test.php proves. */
prt_sql($db, "INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('pricing.online_discount_percent','5','pricing-test'),('pricing.smartship_discount_percent','10','pricing-test')");
settings_all(true);
/* the customer Smartship saving applies only once the owner has saved a percent, and only in the countries of
   pricing.customer_smartship_countries (the United States while never saved): until then customer Smartship is retail */
$expectUsd = ['retail'=>60.0,'customer_smartship'=>60.0,'member_placed'=>50.0,'member_online'=>47.5,'member_smartship'=>45.0];
$okUsd = true; foreach ($expectUsd as $channel => $usd) { $u = price_unit($bottle, $channel, $us); $okUsd = $okUsd && abs($u['usd'] - $usd) < 0.001 && abs($u['local'] - $usd) < 0.001 && $u['currency'] === 'USD' && abs($u['bv'] - 25) < 0.001; }
prt_check('price_unit in the US: $60 retail, $60 customer Smartship (no percent saved yet), $50 member, $47.50 online, $45 Smartship, 25 PV on every channel', $okUsd);
$expectNg = ['retail'=>90000.0,'customer_smartship'=>90000.0,'member_placed'=>75000.0,'member_online'=>71250.0,'member_smartship'=>67500.0];
$okNg = true; foreach ($expectNg as $channel => $local) { $u = price_unit($bottle, $channel, $ng); $okNg = $okNg && abs($u['local'] - $local) < 0.001 && $u['currency'] === 'NGN'; }
prt_check('price_unit in Nigeria at NGN1,500: 90,000 / 90,000 / 75,000 / 71,250 / 67,500', $okNg);
prt_check('money_local shows the Nigerian online member price as NGN35,625', money_local(23.75, $ng) === '₦35,625');
prt_check('an unknown channel is priced at retail (never undercharges)', abs(price_unit($bottle, 'staff_special', $us)['usd'] - 60) < 0.001);
prt_check('a pack carries its pack PV and is a pack', product_is_pack($pack) && !product_is_pack($bottle) && abs(price_unit($pack, 'member_online', $us)['bv'] - 100) < 0.001 && abs(price_unit($pack, 'member_online', $us)['usd'] - 190) < 0.001);
$noDp = $bottle; $noDp['dp'] = 0;
prt_check('a product without a member price falls back to retail for member channels', abs(price_unit($noDp, 'member_placed', $us)['usd'] - 60) < 0.001);

/* ---------- admin Pricing page ---------- */
$bad = pricing_settings_save($db, ['pricing.online_discount_percent'=>'60','pricing.smartship_discount_percent'=>'10','pricing.customer_smartship_discount_percent'=>'10'], 'pricing-test', 'test change');
prt_check('pricing save rejects a discount above 50%', !$bad['ok'] && pricing_discount_percent('member_online') === 5.0 && (int)prt_scalar($db, "SELECT COUNT(*) FROM m_settings WHERE setting_key LIKE 'pricing.%'") === 2);
$noReason = pricing_settings_save($db, ['pricing.online_discount_percent'=>'6','pricing.smartship_discount_percent'=>'12','pricing.customer_smartship_discount_percent'=>'8'], 'pricing-test', '');
prt_check('pricing save requires a reason', !$noReason['ok'] && pricing_discount_percent('member_online') === 5.0);
$noOperator = pricing_settings_save($db, ['pricing.online_discount_percent'=>'6','pricing.smartship_discount_percent'=>'12','pricing.customer_smartship_discount_percent'=>'8'], '', 'owner decision');
prt_check('pricing save requires a named operator', !$noOperator['ok']);
$good = pricing_settings_save($db, ['pricing.online_discount_percent'=>'6','pricing.smartship_discount_percent'=>'12','pricing.customer_smartship_discount_percent'=>'8'], 'pricing-test', 'owner decision 2026-10');
prt_check('pricing save stores the new percentages', $good['ok'] && pricing_discount_percent('member_online') === 6.0 && pricing_discount_percent('member_smartship') === 12.0 && pricing_discount_percent('customer_smartship') === 8.0);
prt_check('every pricing change is audited with operator and reason', (int)prt_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key LIKE 'pricing.%' AND changed_by='pricing-test' AND reason='owner decision 2026-10'") === 4);
prt_check('prices follow the saved percentages ($50 less 6% = $47)', abs(price_unit($bottle, 'member_online', $us)['usd'] - 47) < 0.001 && abs(price_unit($bottle, 'customer_smartship', $us)['usd'] - 55.2) < 0.001);
$again = pricing_settings_save($db, ['pricing.online_discount_percent'=>'6','pricing.smartship_discount_percent'=>'12','pricing.customer_smartship_discount_percent'=>'8'], 'pricing-test', 'no change');
prt_check('saving the same values writes no audit rows', $again['ok'] && $again['changed'] === [] && (int)prt_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE changed_by='pricing-test' AND reason='no change'") === 0);
$allow = pricing_settings_save($db, ['pricing.online_discount_percent'=>'5','pricing.smartship_discount_percent'=>'10','pricing.customer_smartship_discount_percent'=>'10','pricing.retail_member_price_allowed'=>true], 'pricing-test', 'member price trial');
prt_check('retail customers can be switched to the member price', $allow['ok'] && pricing_retail_member_price_allowed() && abs(price_unit($bottle, 'retail', $us)['usd'] - 50) < 0.001);
$restore = pricing_settings_save($db, ['pricing.online_discount_percent'=>'5','pricing.smartship_discount_percent'=>'10','pricing.customer_smartship_discount_percent'=>'10'], 'pricing-test', 'back to 5 and 10');
prt_check('switching it off restores retail pricing', $restore['ok'] && !pricing_retail_member_price_allowed() && abs(price_unit($bottle, 'retail', $us)['usd'] - 60) < 0.001);
/* owner, 14 December 2026: the customer Smartship saving is for the United States only; Nigeria sees none */
prt_check('with the customer percent saved at 10 and the country list never saved: US customer Smartship $54, Nigeria customer Smartship NGN 90,000 (retail), Nigeria member Smartship NGN 67,500',
  setting('pricing.customer_smartship_countries', null) === null && abs(price_unit($bottle, 'customer_smartship', $us)['usd'] - 54) < 0.001
  && abs(price_unit($bottle, 'customer_smartship', $ng)['local'] - 90000) < 0.001 && abs(price_unit($bottle, 'member_smartship', $ng)['local'] - 67500) < 0.001);

/* ---------- admin Countries & rates ---------- */
$xt = ['country_code'=>'XT','name'=>'Testland','currency'=>'TST','currency_symbol'=>'T$','sales_rate'=>'2','commission_rate'=>'1.5','payout_minimum_local'=>'100','shipping_flat_local'=>'10','free_shipping_threshold_local'=>'200','vat_rate'=>'5','enabled'=>'1','sort_order'=>'90'];
$add = pricing_country_save($db, $xt, 'pricing-test', 'opening Testland', true);
prt_check('a country can be added with every field', $add['ok'] && ($row = country_get('XT')) && (float)$row['sales_rate'] === 2.0 && (float)$row['commission_rate'] === 1.5 && (float)$row['vat_rate'] === 5.0 && (int)$row['enabled'] === 1 && $row['updated_by'] === 'pricing-test');
prt_check('adding a country writes its first rate history row', (int)prt_scalar($db, "SELECT COUNT(*) FROM m_country_rate_history WHERE country_code='XT' AND old_sales_rate IS NULL AND sales_rate=2 AND reason='opening Testland'") === 1);
$dup = pricing_country_save($db, $xt, 'pricing-test', 'again', true);
prt_check('a duplicate country code is refused', !$dup['ok']);
$noReason = pricing_country_save($db, array_merge($xt, ['sales_rate'=>'3']), 'pricing-test', '', false);
prt_check('a rate change without a reason is refused and nothing changes', !$noReason['ok'] && (float)country_get('XT')['sales_rate'] === 2.0 && (int)prt_scalar($db, "SELECT COUNT(*) FROM m_country_rate_history WHERE country_code='XT'") === 1);
$badCurrency = pricing_country_save($db, array_merge($xt, ['currency'=>'T1']), 'pricing-test', 'typo', false);
$badRate = pricing_country_save($db, array_merge($xt, ['commission_rate'=>'0']), 'pricing-test', 'typo', false);
prt_check('invalid currency codes and zero rates are refused', !$badCurrency['ok'] && !$badRate['ok']);
$rate = pricing_country_save($db, array_merge($xt, ['sales_rate'=>'3','commission_rate'=>'2']), 'pricing-test', 'new policy rates', false);
$hist = $db->query("SELECT * FROM m_country_rate_history WHERE country_code='XT' ORDER BY id DESC LIMIT 1")->fetch_assoc();
$changes = json_decode((string)($hist['changes_json'] ?? ''), true);
prt_check('a rate change writes history with the old and new rates, the operator and the reason',
  $rate['ok'] && (float)$hist['sales_rate'] === 3.0 && (float)$hist['old_sales_rate'] === 2.0 && (float)$hist['commission_rate'] === 2.0 && (float)$hist['old_commission_rate'] === 1.5
  && $hist['changed_by'] === 'pricing-test' && $hist['reason'] === 'new policy rates' && isset($changes['sales_rate'], $changes['commission_rate']) && !isset($changes['vat_rate']));
prt_check('orders priced after the change use the new sales rate', abs(price_unit($bottle, 'retail', country_get('XT'))['local'] - 180) < 0.001);
$disabledDefault = pricing_country_save($db, array_merge($xt, ['sales_rate'=>'3','commission_rate'=>'2','enabled'=>'','is_default'=>'1']), 'pricing-test', 'default test', false);
prt_check('a disabled country cannot be the default', !$disabledDefault['ok'] && setting('default_country') === 'US');
$makeDefault = pricing_country_save($db, array_merge($xt, ['sales_rate'=>'3','commission_rate'=>'2','is_default'=>'1']), 'pricing-test', 'Testland launch', false);
prt_check('a country can become the default (audited setting)', $makeDefault['ok'] && setting('default_country') === 'XT' && country_default()['country_code'] === 'XT'
  && (int)prt_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='default_country' AND changed_by='pricing-test' AND reason='Testland launch'") === 1);
$disableDefault = pricing_country_save($db, array_merge($xt, ['sales_rate'=>'3','commission_rate'=>'2','enabled'=>'']), 'pricing-test', 'closing', false);
prt_check('the default country cannot be disabled', !$disableDefault['ok'] && (int)country_get('XT')['enabled'] === 1);
$usDefault = pricing_country_save($db, ['country_code'=>'US','name'=>$us['name'],'currency'=>'USD','currency_symbol'=>'$','sales_rate'=>'1','commission_rate'=>'1','payout_minimum_local'=>$us['payout_minimum_local'],'shipping_flat_local'=>'0','free_shipping_threshold_local'=>'0','vat_rate'=>'0','enabled'=>'1','brand_partner_program'=>'1','sort_order'=>$us['sort_order'],'is_default'=>'1'], 'pricing-test', 'US default again', false);
prt_check('the default can be moved back to the United States', $usDefault['ok'] && setting('default_country') === 'US');

/* ---------- shopper channel ---------- */
prt_reset_session();
prt_check('a visitor shops on retail and customer Smartship', price_channel_current() === 'retail' && price_channel_current(true) === 'customer_smartship');
$_SESSION['m_person_ref'] = 'PRCPERSON-PARTNER'; $_SESSION['m_business_login_at'] = time(); $_SESSION['m_last_seen'] = time();
prt_check('a signed-in Business Center partner shops on member online and member Smartship', price_channel_current() === 'member_online' && price_channel_current(true) === 'member_smartship');
prt_check('a partner sees the online member price on product cards', pricing_display_price($bottle, false, $us) === '$47.50');

/* ---------- cart and orders: Nigeria, retail, VAT ---------- */
prt_reset_session();
$_SESSION['m_country'] = 'NG'; $_SESSION['mcart'] = [900301 => 2];
$t = cart_compute();
prt_check('the cart prices a Nigerian retail bag in naira with 7.5% VAT and no shipping set',
  $t['currency'] === 'NGN' && $t['country_code'] === 'NG' && abs($t['subtotal'] - 180000) < 0.01 && abs($t['tax'] - 13500) < 0.01 && $t['tax_state'] === 'VAT' && abs($t['shipping']) < 0.01 && abs($t['total'] - 193500) < 0.01 && $t['price_channel'] === 'retail' && abs($t['commissionable_bv'] - 50) < 0.001);
$order = prt_checkout_order($t, 'shopper@pricing.test');
$row = $order ? prt_order($db, $order['ref']) : [];
prt_check('the order freezes currency, country, both rates and the channel (checkout passes none of them)',
  $row && $row['currency'] === 'NGN' && $row['country_code'] === 'NG' && (float)$row['sales_rate'] === 1500.0 && (float)$row['commission_rate'] === 1000.0 && $row['price_channel'] === 'retail' && abs((float)$row['total'] - 193500) < 0.01 && abs((float)$row['tax'] - 13500) < 0.01);
$items = $order ? prt_items($db, $order['ref']) : [];
prt_check('order lines keep the naira unit price, PV, is_pack and channel', count($items) === 1 && abs((float)$items[0]['price'] - 90000) < 0.01 && (int)$items[0]['is_pack'] === 0 && $items[0]['price_channel'] === 'retail' && abs((float)$items[0]['line_bv'] - 50) < 0.001);
prt_sql($db, "UPDATE m_countries SET sales_rate=1600 WHERE country_code='NG'"); countries_all(false, true);
prt_check('a later rate change never rewrites a placed order', (float)prt_order($db, $order['ref'])['sales_rate'] === 1500.0);
prt_sql($db, "UPDATE m_countries SET sales_rate=1500 WHERE country_code='NG'"); countries_all(false, true);
prt_check('the confirmation email currency comes from the frozen order', order_currency_for($order['ref']) === 'NGN');

$ship = pricing_country_save($db, ['country_code'=>'NG','name'=>$ng['name'],'currency'=>'NGN','currency_symbol'=>$ng['currency_symbol'],'sales_rate'=>'1500','commission_rate'=>'1000','payout_minimum_local'=>$ng['payout_minimum_local'],'shipping_flat_local'=>'2500','free_shipping_threshold_local'=>'200000','vat_rate'=>'7.5','enabled'=>'1','brand_partner_program'=>'1','sort_order'=>$ng['sort_order']], 'pricing-test', 'Lagos courier rate', false);
$t = cart_compute();
prt_check('country flat shipping applies below the free-shipping threshold', $ship['ok'] && abs($t['shipping'] - 2500) < 0.01 && abs($t['total'] - 196000) < 0.01);
$_SESSION['mcart'] = [900301 => 4];
$t = cart_compute();
prt_check('shipping is free from the country threshold', abs($t['subtotal'] - 360000) < 0.01 && abs($t['shipping']) < 0.01);

/* ---------- packs: in a program country a pack is for a signed-in Brand Partner (m/inc/plan_shop.php) ---------- */
$_SESSION['mcart'] = [900302 => 1];
$officeView = $GLOBALS['upward_catalog_everything'] ?? false; $GLOBALS['upward_catalog_everything'] = false;   /* admin/inc.php is loaded above and the office sees every pack; a shopper does not */
$t = cart_compute();
prt_check('a pack is not sold to a visitor who is not a partner', $t['items'] === []);
$_SESSION['m_person_ref'] = 'PRCPERSON-PARTNER'; $_SESSION['m_business_login_at'] = time(); $_SESSION['m_last_seen'] = time();
$t = cart_compute();
$GLOBALS['upward_catalog_everything'] = $officeView;
$packOrder = prt_checkout_order($t, 'pack@pricing.test');
$packItems = $packOrder ? prt_items($db, $packOrder['ref']) : [];
prt_check('a pack line is stored with is_pack=1 and its pack PV', count($packItems) === 1 && (int)$packItems[0]['is_pack'] === 1 && abs((float)$packItems[0]['line_bv'] - 100) < 0.001 && abs((float)$packItems[0]['price'] - 285000) < 0.01);

/* ---------- partner in the US pays member online ---------- */
prt_reset_session();
$_SESSION['m_person_ref'] = 'PRCPERSON-PARTNER'; $_SESSION['m_business_login_at'] = time(); $_SESSION['m_last_seen'] = time();
$_SESSION['m_country'] = 'US'; $_SESSION['mcart'] = [900301 => 2];
putenv('SHIPPING_FLAT_RATE=6.50'); putenv('FREE_SHIPPING_THRESHOLD=150');
$t = cart_compute();
prt_check('a partner pays the online member price ($47.50 x 2)', $t['price_channel'] === 'member_online' && abs($t['subtotal'] - 95) < 0.001 && $t['currency'] === 'USD');
prt_check('a US-dollar country with no shipping set keeps the environment shipping rate', abs($t['shipping'] - 6.5) < 0.001);
putenv('SHIPPING_FLAT_RATE'); putenv('FREE_SHIPPING_THRESHOLD');
$partnerOrder = prt_checkout_order($t, 'partner@pricing.test', 'reserved', ['user_id'=>'PRC-PARTNER','purchaser_person_ref'=>'PRCPERSON-PARTNER']);
$partnerRow = $partnerOrder ? prt_order($db, $partnerOrder['ref']) : [];
prt_check('a partner order freezes the member_online channel and credits no retail sponsor', $partnerRow && $partnerRow['price_channel'] === 'member_online' && $partnerRow['compensation_sponsor_id'] === '' && $partnerRow['currency'] === 'USD');

/* ---------- legacy order without pricing context ---------- */
$legacy = create_order(['email'=>'legacy@pricing.test','name'=>'Legacy','items'=>[['product_id'=>900301,'name'=>'Pricing Bottle','qty'=>1,'price'=>30,'sub'=>0,'line'=>30,'unit_bv'=>25,'line_bv'=>25,'net_line_sales'=>30]],
  'subtotal'=>30,'commissionable_subtotal'=>30,'commissionable_bv'=>25,'discount'=>0,'shipping'=>0,'tax'=>0,'tax_state'=>'','total'=>30,'code'=>'','is_subscription'=>0,'source'=>'admin_reserved','status'=>'reserved']);
$legacyRow = $legacy ? prt_order($db, $legacy['ref']) : [];
prt_check('an order built from dollar catalogue prices is frozen as a US-dollar order at par', $legacyRow && $legacyRow['currency'] === 'USD' && $legacyRow['country_code'] === 'US' && (float)$legacyRow['sales_rate'] === 1.0 && $legacyRow['price_channel'] === 'retail');
$unknown = create_order(['email'=>'legacy@pricing.test','currency'=>'XXX','items'=>[['product_id'=>900301,'name'=>'x','qty'=>1,'price'=>1]],'subtotal'=>1,'total'=>1,'status'=>'reserved']);
prt_check('an order in a currency no country uses is refused', $unknown === null);

/* ---------- referral links and retail-customer ownership ---------- */
prt_reset_session();
prt_check('an unknown or inactive member ID is not remembered', !customer_sponsor_capture('NOBODY-123') && !customer_sponsor_capture('PRC-INACTIVE') && customer_sponsor_session() === '');
prt_check('an active member ID from a referral link is remembered', customer_sponsor_capture('PRC-SPONSOR') && customer_sponsor_session() === 'PRC-SPONSOR');
prt_check('the first referral of the visit is kept', customer_sponsor_capture('PRC-SPONSOR2') && customer_sponsor_session() === 'PRC-SPONSOR');
$_SESSION['m_country'] = 'US'; $_SESSION['mcart'] = [900301 => 1];
$t = cart_compute();
$refOrder = prt_checkout_order($t, 'second@pricing.test');
prt_check('a retail customer order is credited to the referring Brand Partner', $refOrder && prt_order($db, $refOrder['ref'])['compensation_sponsor_id'] === 'PRC-SPONSOR');
prt_check('the customer is recorded as that partner\'s customer, not yet locked', customer_sponsor_record('second@pricing.test') !== null && customer_sponsor_record('second@pricing.test')['sponsor_member_id'] === 'PRC-SPONSOR' && customer_sponsor_record('second@pricing.test')['locked_at'] === null);
prt_reset_session();
customer_sponsor_capture('PRC-SPONSOR2');
$_SESSION['m_country'] = 'US'; $_SESSION['mcart'] = [900301 => 1];
$t = cart_compute();
$paid = prt_checkout_order($t, 'second@pricing.test', 'paid');
prt_check('first touch: a later referral from another partner does not take the customer', $paid && prt_order($db, $paid['ref'])['compensation_sponsor_id'] === 'PRC-SPONSOR' && customer_sponsor_for('second@pricing.test') === 'PRC-SPONSOR');
prt_check('the first paid order locks the ownership', ($lock = customer_sponsor_record('second@pricing.test')) && $lock['locked_at'] !== null && $lock['locked_order_ref'] === $paid['ref']);
prt_reset_session();
prt_check('without a referral and without a recorded owner there is no sponsor', customer_sponsor_for('nobody@pricing.test') === null);
customer_sponsor_capture('PRC-SPONSOR');
customer_sponsor_attach('prc-sponsor@pricing.test', 'PRC-SPONSOR');
prt_check('a partner cannot become their own retail customer', customer_sponsor_record('prc-sponsor@pricing.test') === null);
customer_sponsor_attach('partner@pricing.test', '');
prt_check('a Brand Partner\'s email is never attached as a retail customer', customer_sponsor_record('partner@pricing.test') === null && customer_sponsor_for('partner@pricing.test') === null);
prt_reset_session();
$_SESSION['m_country'] = 'US'; $_SESSION['mcart'] = [900301 => 1];
$t = cart_compute();
$amb = prt_checkout_order($t, 'ambassador@pricing.test', 'reserved', ['ambassador_ref'=>'PRC-SPONSOR']);
$badAmb = prt_checkout_order($t, 'badref@pricing.test', 'reserved', ['ambassador_ref'=>'NOT-A-MEMBER']);
prt_check('a session referral carried in a payment snapshot still credits an active member', $amb && prt_order($db, $amb['ref'])['compensation_sponsor_id'] === 'PRC-SPONSOR');
prt_check('an arbitrary ?ref value is never written as the compensation sponsor', $badAmb && prt_order($db, $badAmb['ref'])['compensation_sponsor_id'] === '');
prt_reset_session();
pricing_request_hooks(['ref'=>'UP-1A2B3C4D']);
prt_check('an order reference in ?ref is not a referral', customer_sponsor_session() === '');
pricing_request_hooks(['ref'=>'PRC-SPONSOR2','shop_country'=>'NG']);
prt_check('?ref=<member id> on any page remembers the partner and ?shop_country picks the country', customer_sponsor_session() === 'PRC-SPONSOR2' && country_current()['country_code'] === 'NG');
pricing_request_hooks(['shop_country'=>'ZZ']);
prt_check('an unknown or disabled country choice is ignored', country_current()['country_code'] === 'NG');
prt_reset_session();
prt_check('the referral link points at /m/r.php?u=<member id>', str_ends_with(pricing_referral_link('PRC-SPONSOR'), '/m/r.php?u=PRC-SPONSOR'));

/* ---------- catalogue snapshot covers member price and pack PV ---------- */
$legacyRow = $db->query('SELECT * FROM eshop_products WHERE product_id=900301')->fetch_assoc();
$legacyDigest = catalog_product_digest_legacy($legacyRow);
$stmt = $db->prepare("UPDATE m_catalog_publications SET product_sha256=? WHERE product_id=900301"); $stmt->bind_param('s', $legacyDigest); $stmt->execute(); catalog_publications(true);
prt_check('a publication approved before member prices joined the snapshot stays on sale', product(900301) !== null);
$current = catalog_product_digest($legacyRow);
$stmt = $db->prepare("UPDATE m_catalog_publications SET product_sha256=? WHERE product_id=900301"); $stmt->bind_param('s', $current); $stmt->execute(); catalog_publications(true);
prt_sql($db, 'UPDATE eshop_products SET dp=20 WHERE product_id=900301');
prt_check('editing the member price outside admin takes the product off sale until republished', product(900301) === null);
prt_sql($db, 'UPDATE eshop_products SET dp=50 WHERE product_id=900301');
prt_check('restoring the approved member price puts it back', product(900301) !== null);

/* ---------- admin role routes ---------- */
prt_check('finance opens Countries & rates and Pricing', admin_operator_route_allowed('countries.php', 'finance') && admin_operator_route_allowed('pricing.php', 'finance'));
prt_check('support, marketing, fulfilment and viewer cannot open the pricing pages',
  !admin_operator_route_allowed('countries.php', 'support') && !admin_operator_route_allowed('pricing.php', 'marketing') && !admin_operator_route_allowed('pricing.php', 'fulfilment') && !admin_operator_route_allowed('countries.php', 'viewer'));
prt_check('products stay admin-only and the admin role opens every pricing page', !admin_operator_route_allowed('products.php', 'finance') && admin_operator_route_allowed('countries.php', 'admin') && admin_operator_route_allowed('products.php', 'admin'));
$nav = a_nav();
prt_check('the module adds Countries & rates and Pricing to the Money menu', isset($nav['Countries & rates'], $nav['Pricing']) && $nav['Countries & rates'][0] === '/m/admin/countries.php');

/* ---------- cleanup of rows that change shared state ---------- */
prt_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=7.5,enabled=1 WHERE country_code='NG'");
prt_sql($db, "DELETE FROM m_country_rate_history WHERE country_code='XT' OR changed_by='pricing-test'");
prt_sql($db, "DELETE FROM m_countries WHERE country_code='XT'");
prt_sql($db, "DELETE FROM m_settings WHERE setting_key LIKE 'pricing.%'");
prt_sql($db, "UPDATE m_settings SET value_json='\"US\"' WHERE setting_key='default_country'");
foreach ($programBefore as $programCode => $programValue) prt_sql($db, "UPDATE m_countries SET brand_partner_program={$programValue} WHERE country_code='{$programCode}'");
settings_all(true); countries_all(false, true);

echo $failures === 0 ? "\nPRICING INTEGRATION PASS ({$passes} checks)\n" : "\n{$failures} PRICING FAILURE(S), {$passes} passed\n";
exit($failures === 0 ? 0 : 1);
