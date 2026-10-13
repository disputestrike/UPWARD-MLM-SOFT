<?php
declare(strict_types=1);

/*
 * Synthetic demo data for a local or staging database, so every page has something real to
 * show: the six launch capsules and three packs (published), Nigeria as the default country
 * with a bank account, a Brand Partner team with orders and three posted commission weeks, a
 * retail customer, a stockist and an announcement. Refuses to run in production.
 *
 *   php tools/dev_seed.php          (after php bin/migrate.php)
 *
 * Demo sign-ins (local only):
 *   Business Center   UP1001 / demo-partner-2026 (UP1002, the demo stockist, same password)
 *   Customer account  customer@demo.test / demo-customer-2026
 */
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/payments.php';
require_once __DIR__.'/../m/inc/compensation_close.php';
require_once __DIR__.'/../m/inc/network.php';
require_once __DIR__.'/../m/inc/auth.php';

if (app_is_production()) { fwrite(STDERR, "Refused: dev_seed never runs in production.\n"); exit(1); }
$db = db();
if (!$db) { fwrite(STDERR, "Database unavailable.\n"); exit(1); }
$say = static function (string $line): void { echo $line, "\n"; };
$q = static function (string $sql) use ($db): void { if (!$db->query($sql)) throw new RuntimeException($db->error.' :: '.$sql); };
if ((int)($db->query("SELECT COUNT(*) FROM m_people WHERE legacy_distributor_id='UP1001'")->fetch_row()[0] ?? 0) > 0) { $say('Demo data already present; nothing to do.'); exit(0); }

$op = 'demo:seed';
$now = time();

/* ---------- settings ---------- */
setting_save($db, 'default_country', 'US', $op, 'demo data: one global brand; visitors see their own country by location');
setting_save($db, 'comp.cutover_date', date('Y-m-d 00:00:00', strtotime('-60 days', $now)), $op, 'demo data');
setting_save($db, 'comp.hold_days', 0, $op, 'demo data');
setting_save($db, 'payments.bank_transfer_enabled', true, $op, 'demo data');
setting_save($db, 'payments.earnings_checkout_enabled', true, $op, 'demo data');
setting_save($db, 'stockist.enabled', true, $op, 'demo data');
$q("UPDATE m_countries SET sales_rate=1500,commission_rate=1000,vat_rate=7.5,shipping_flat_local=3000,free_shipping_threshold_local=150000,enabled=1 WHERE country_code='NG'");
$q("INSERT INTO m_bank_accounts (country_code,currency,bank_name,account_name,account_number,bank_code,instructions,status,sort_order,created_by,approved_by,approved_at)
   VALUES ('NG','NGN','Demo Bank','Upward International LLC','0123456789','058','Use your payment reference as the transfer narration.','active',1,'demo:seed','demo:checker',NOW())");
settings_all(true); countries_all(false, true);
$say('settings: Nigeria default, bank account, stockists on');

/* ---------- catalogue ---------- */
/* A fresh database has no legacy catalogue table (production inherits it from the old system). */
$q("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0,
    price DECIMAL(14,2) NOT NULL DEFAULT 0,points DECIMAL(14,4) NOT NULL DEFAULT 0,bv DECIMAL(14,4) NOT NULL DEFAULT 0,image VARCHAR(190) NOT NULL DEFAULT '',
    description TEXT NULL,category VARCHAR(80) NOT NULL DEFAULT '',status VARCHAR(24) NOT NULL DEFAULT '0',sku VARCHAR(80) NOT NULL DEFAULT '',dp DOUBLE NOT NULL DEFAULT 0,
    is_pack TINYINT(1) NOT NULL DEFAULT 0,pack_pv DECIMAL(14,4) NOT NULL DEFAULT 0,image_2 VARCHAR(225) NOT NULL DEFAULT '',image_3 VARCHAR(225) NOT NULL DEFAULT '',
    image_4 VARCHAR(225) NOT NULL DEFAULT '',product_type INT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$products = [
    [9101, 'PressBalance', 'Healthy Blood Pressure', '#2F6F8F'],
    [9102, 'GlucoseMax', 'Healthy Blood Sugar', '#B5651D'],
    [9103, 'CardioFlow', 'Heart & Circulation', '#A23B3B'],
    [9104, 'CellifeIQ', 'Antioxidant Support', '#4E7D3A'],
    [9105, 'UroBalance', 'Urinary Comfort', '#5B5EA6'],
    [9106, 'PrimeMax', "Men's Vitality", '#3B3B3B'],
    [9107, 'MaxDetox', 'Cleanse & Digestive Support', '#5A7F3A', 35.78, 25.19, 15.0, 100],
    [9108, 'Thrive', 'Daily Nutrition', '#8A6420', 79.90, 55.23, 40.0, 100],
    [9109, 'OnFire', 'Metabolism & Energy', '#B5431D', 69.90, 45.25, 30.0, 100],
];
$insertProduct = $db->prepare("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type)
    VALUES (?,?,?,?,?,?,?,'',?,?,'1',?,?,?,?)");
$lineupSku = []; foreach (product_lineup() as $entry) $lineupSku[$entry['name']] = $entry['sku'];
foreach ($products as $product) {
    [$id, $name, $goal] = $product;
    $price = (float)($product[4] ?? 30.0); $dp = (float)($product[5] ?? 25.0); $pv = (float)($product[6] ?? 25.0); $qty = (int)($product[7] ?? 500);
    $desc = $name.' dietary supplement. Take as directed on the label.'; $sku = $lineupSku[$name] ?? 'UPW-'.$id; $pack = 0; $packPv = 0.0; $type = 0;
    $insertProduct->bind_param('isddddissssidi', $id, $name, $price, $dp, $pv, $pv, $qty, $desc, $goal, $sku, $pack, $packPv, $type);
    $insertProduct->execute();
}
/* the packs: contents, prices and stock are set by tools/dev_seed_lineup.php (run at the end) from the routine tiers */
foreach ([[9201, 'Starter Pack', 57.0, 50.0, 50.0], [9202, 'Standard Pack', 102.0, 100.0, 100.0], [9203, 'Premium Pack', 153.0, 150.0, 150.0]] as [$id, $name, $price, $dp, $pv]) {
    $desc = $name.': '.(int)($pv / 25).' bottles of the line in one order.'; $goal = 'Packs'; $sku = 'UPW-'.$id; $pack = 1; $type = 1; $qty = 0;
    $insertProduct->bind_param('isddddissssidi', $id, $name, $price, $dp, $pv, $pv, $qty, $desc, $goal, $sku, $pack, $pv, $type);
    $insertProduct->execute();
}
foreach (array_merge(array_column($products, 0), [9201, 9202, 9203]) as $productId) {
    $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$productId}")->fetch_assoc();
    $digest = catalog_product_digest($row);
    $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'demo:seed',NOW())");
    $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
    $st->bind_param('idddis', $productId, $price, $points, $bv, $qty, $digest); $st->execute();
}
catalog_publications(true);
$say('catalogue: 6 capsules + 3 packs published');

/* ---------- Brand Partner team ---------- */
$hash = hash('sha256', 'demo-seed');
$st = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,phone,current_rank,commission_eligible,status,link_status,source_record_sha256)
    VALUES ('UPP-DEMO1001','distributor','UP1001','ada.okafor@demo.test',SHA2('ada.okafor@demo.test',256),'Ada Okafor','08030001001',0,1,'active','source_verified',?)");
$st->bind_param('s', $hash); $st->execute();
$joined = date('Y-m-d H:i:s', strtotime('-50 days', $now));
$st = $db->prepare("INSERT INTO m_sponsor_relationships (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status,effective_at) VALUES ('UP1001','COMPANY','legacy-user:UP1001',?,'active',?)");
$st->bind_param('ss', $hash, $joined); $st->execute();
$team = [
    ['UP1002', 'Chidi Eze', 'UP1001', 'auto_L'], ['UP1003', 'Funke Adeyemi', 'UP1001', 'auto_R'],
    ['UP1004', 'Musa Bello', 'UP1002', 'auto'], ['UP1005', 'Ngozi Nwosu', 'UP1002', 'auto'],
    ['UP1006', 'Tunde Bakare', 'UP1003', 'auto'], ['UP1007', 'Amaka Obi', 'UP1003', 'auto'],
];
foreach ($team as [$id, $name, $sponsor, $placement]) {
    [$ok, $msg] = network_enroll_distributor($db, ['member_id' => $id, 'email' => strtolower(str_replace(' ', '.', $name)).'@demo.test', 'name' => $name, 'phone' => '0803000'.substr($id, -4),
        'sponsor_id' => $sponsor, 'placement' => $placement, 'country_code' => 'NG'], $op);
    if (!$ok) throw new RuntimeException('enroll '.$id.': '.$msg);
}
/* joined before the demo weeks (enrollment stamps today) */
$q("UPDATE m_sponsor_relationships SET effective_at='{$joined}',source_row_id=CONCAT('modern:',member_id) WHERE member_id IN ('UP1002','UP1003','UP1004','UP1005','UP1006','UP1007')");
$q("UPDATE m_people SET created_at='{$joined}' WHERE legacy_distributor_id LIKE 'UP100%'");
if (($t = $db->query("SHOW TABLES LIKE 'm_member_profiles'")) && $t->num_rows > 0) {
    foreach (array_merge(['UP1001'], array_column($team, 0)) as $id) $q("INSERT INTO m_member_profiles (member_id,city,state,country_code) VALUES ('{$id}','Lagos','Lagos','NG') ON DUPLICATE KEY UPDATE country_code='NG'");
}
$pw = password_hash('demo-partner-2026', PASSWORD_DEFAULT);
$st = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at) VALUES ('UPP-DEMO1001',?,'active',NOW())");
$st->bind_param('s', $pw); $st->execute();
/* UP1002 (the demo stockist) signs in with the same password */
$chidiRef = (string)$db->query("SELECT person_ref FROM m_people WHERE legacy_distributor_id='UP1002'")->fetch_row()[0];
$st = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at) VALUES (?,?,'active',NOW())");
$st->bind_param('ss', $chidiRef, $pw); $st->execute();
$say('team: UP1001 Ada Okafor with 6 Brand Partners (sign in UP1001 / demo-partner-2026)');

/* ---------- retail customer ---------- */
/* Customer accounts live in the legacy guest_registration table (production inherits it). */
$q("CREATE TABLE IF NOT EXISTS guest_registration (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,user_id VARCHAR(110) NOT NULL,ref_id VARCHAR(110) NOT NULL DEFAULT '',
    nom_id VARCHAR(110) NOT NULL DEFAULT '',username VARCHAR(190) NOT NULL DEFAULT '',password VARCHAR(255) NOT NULL,first_name VARCHAR(80) NOT NULL DEFAULT '',
    last_name VARCHAR(80) NOT NULL DEFAULT '',email VARCHAR(190) NOT NULL,telephone VARCHAR(60) NOT NULL DEFAULT '',admin_status VARCHAR(8) NOT NULL DEFAULT '0',
    user_status VARCHAR(8) NOT NULL DEFAULT '0',registration_date DATETIME NULL,reg_from VARCHAR(40) NOT NULL DEFAULT 'storefront',dob DATE NULL,
    phone VARCHAR(32) NOT NULL DEFAULT '',phone_verified_at DATETIME NULL,UNIQUE KEY uq_guest_user_id (user_id),UNIQUE KEY uq_guest_email (email),KEY k_guest_phone (phone)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
[$ok, $customerId] = auth_register(['email' => 'customer@demo.test', 'password' => 'demo-customer-2026', 'first_name' => 'Kemi', 'last_name' => 'Lawal']);
if (!$ok) throw new RuntimeException('customer: '.$customerId);
$q("INSERT INTO m_customer_sponsors (email,user_id,sponsor_member_id,source,locked_at) VALUES ('customer@demo.test','".$db->real_escape_string((string)$customerId)."','UP1001','referral_link',NOW())");
$say('customer: customer@demo.test / demo-customer-2026, owned by UP1001');

/* ---------- orders (paid, in naira, over the last 5 weeks) ---------- */
$n = 0;
$order = static function (string $buyer, string $buyerName, string $email, string $userId, string $personRef, string $sponsor, int $productId, int $qty, string $channel, int $daysAgo) use ($db, &$n): string {
    $n++;
    $p = $db->query("SELECT * FROM eshop_products WHERE product_id={$productId}")->fetch_assoc();
    $usd = $channel === 'retail' ? (float)$p['price'] : (float)$p['dp'];
    $unit = round($usd * 1500, 2); $line = round($unit * $qty, 2); $bv = (float)$p['bv'] * $qty; $vat = round($line * 0.075, 2); $ship = 3000.0;
    $total = $line + $vat + $ship;
    $ref = sprintf('UP-DEMO%04d', $n);
    $at = date('Y-m-d H:i:s', strtotime('-'.$daysAgo.' days 10:00'));
    $sponsorCol = $personRef === '' ? $sponsor : '';
    $st = $db->prepare("INSERT INTO m_orders (ref,email,name,phone,address,subtotal,commissionable_subtotal,commissionable_bv,shipping,tax,total,currency,status,payment_status,payment_provider,payment_reference,
        amount_expected,amount_captured,commission_rate,sales_rate,country_code,price_channel,user_id,purchaser_person_ref,compensation_sponsor_id,stock_applied,paid_at,created_at)
        VALUES (?,?,?,'08030000000','12 Allen Avenue, Ikeja, Lagos',?,?,?,?,?,?,'NGN','delivered','captured','bank_transfer',?,?,?,1000,1500,'NG',?,?,?,?,1,?,?)");
    $payRef = 'DEMO-'.$n;
    $st->bind_param('sssddddddsddssssss', $ref, $email, $buyerName, $line, $line, $bv, $ship, $vat, $total, $payRef, $total, $total, $channel, $userId, $personRef, $sponsorCol, $at, $at);
    $st->execute();
    $oid = (int)$db->insert_id;
    $isPack = (int)$p['is_pack'];
    $it = $db->prepare("INSERT INTO m_order_items (order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub,is_pack,price_channel) VALUES (?,?,?,?,?,?,?,?,0,?,?)");
    $unitBv = (float)$p['bv'];
    $it->bind_param('iisiddddis', $oid, $productId, $p['product_name'], $qty, $unit, $unitBv, $bv, $line, $isPack, $channel);
    $it->execute();
    $event = compensation_ref('SALE', $ref);
    compensation_insert_event_tx($db, $event, $ref, $buyer, $sponsor, 'product_sale', $line, $bv, 'NGN', '', hash('sha256', $event), $at);
    return $ref;
};
$sponsorOf = ['UP1001' => 'COMPANY', 'UP1002' => 'UP1001', 'UP1003' => 'UP1001', 'UP1004' => 'UP1002', 'UP1005' => 'UP1002', 'UP1006' => 'UP1003', 'UP1007' => 'UP1003'];
$names = ['UP1001' => 'Ada Okafor', 'UP1002' => 'Chidi Eze', 'UP1003' => 'Funke Adeyemi', 'UP1004' => 'Musa Bello', 'UP1005' => 'Ngozi Nwosu', 'UP1006' => 'Tunde Bakare', 'UP1007' => 'Amaka Obi'];
$packs = ['UP1002' => 9202, 'UP1003' => 9203, 'UP1004' => 9201, 'UP1005' => 9202, 'UP1006' => 9201, 'UP1007' => 9202];
foreach ($packs as $id => $pack) {
    $personRef = (string)$db->query("SELECT person_ref FROM m_people WHERE legacy_distributor_id='{$id}'")->fetch_row()[0];
    $order($id, $names[$id], strtolower(str_replace(' ', '.', $names[$id])).'@demo.test', $id, $personRef, $sponsorOf[$id], $pack, 1, 'member_placed', 22);
}
$capsules = array_column($products, 0);
foreach ($names as $id => $name) {
    $personRef = (string)$db->query("SELECT person_ref FROM m_people WHERE legacy_distributor_id='{$id}'")->fetch_row()[0];
    $email = $id === 'UP1001' ? 'ada.okafor@demo.test' : strtolower(str_replace(' ', '.', $name)).'@demo.test';
    foreach ([21, 12, 5] as $k => $days) $order($id, $name, $email, $id, $personRef, $sponsorOf[$id], $capsules[($k + (int)substr($id, -1)) % 6], 2 + $k % 2, 'member_online', $days);
}
foreach ([18, 9, 3] as $k => $days) $order((string)$customerId, 'Kemi Lawal', 'customer@demo.test', (string)$customerId, '', 'UP1001', $capsules[$k], 2, 'retail', $days);
$say('orders: '.$n.' paid orders in naira (packs, partner reorders, customer orders)');

/* ---------- three posted commission weeks ---------- */
[$lastStart] = comp_last_completed_week($now);
$starts = [date('Y-m-d H:i:s', strtotime($lastStart.' -14 days')), date('Y-m-d H:i:s', strtotime($lastStart.' -7 days')), $lastStart];
foreach ($starts as $start) {
    [$s, $e] = comp_week_bounds_containing((int)strtotime($start) + 3600);
    $week = compensation_close_calculate($db, $s, $e, 'demo:calculator');
    if (!compensation_close_approve($db, (string)$week['period_ref'], 'demo:approver')) throw new RuntimeException('approve '.$week['period_ref']);
    if (!compensation_close_post($db, (string)$week['period_ref'], 'demo:poster')) throw new RuntimeException('post '.$week['period_ref']);
    $say('week '.substr($s, 0, 10).': '.$week['award_count'].' awards, '.number_format((float)$week['gross_awards'], 2).' points, posted');
}
compensation_mature_awards($db, 'demo:maturity');

/* ---------- stockist, announcement, ticket ---------- */
if (function_exists('stockist_apply')) {
    $chidi = $db->query("SELECT * FROM m_people WHERE legacy_distributor_id='UP1002'")->fetch_assoc();
    [$ok, $sid] = stockist_apply($db, $chidi, ['name' => 'Chidi Eze Stores', 'phone' => '08030001002', 'address' => '4 Awolowo Road', 'city' => 'Ikeja', 'state' => 'Lagos', 'country_code' => 'NG']);
    if ($ok) {
        stockist_decide($db, (string)$sid, 'approve', 'demo:admin', 'demo data');
        foreach ($capsules as $productId) stockist_adjust($db, (string)$sid, $productId, 20, 'Opening stock (demo data)', 'demo:admin');
        $say('stockist: Chidi Eze Stores with 20 of each capsule');
    } else $say('stockist: '.$sid);
}
if (function_exists('announcement_save')) {
    $a = announcement_save($db, 0, ['title' => 'Welcome to the new Business Center', 'body' => 'Your rank, your 28-day activity and your weekly statements are now on your home page. Payouts go to a verified bank account in your own name.', 'pinned' => 1], 'demo:admin');
    if (!empty($a['id'])) announcement_set_status($db, (int)$a['id'], 'published', 'demo:admin');
}
if (function_exists('support_ticket_open')) support_ticket_open($db, 'UPP-DEMO1001', 'Payouts', 'When is my first payout?', 'I can see my available balance. How long before I can request a payout?');
$say('done');
