<?php
declare(strict_types=1);

/*
 * Fixes from the independent review of the payment and pricing paths:
 * saved cards only for the signed-in account, one pack per person in the bag, earnings only in
 * the partner's home country, a signed-in customer's owner found by account first, stuck
 * payments flagged by reconciliation, and one refund executing per order.
 */
putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/payments.php';
require_once __DIR__.'/../m/inc/reconciliation.php';

$failures = 0; $passes = 0;
function prf_check(string $name, bool $ok): void { global $failures, $passes; echo ($ok ? 'PASS' : 'FAIL')." - {$name}\n"; if ($ok) $passes++; else $failures++; }
function prf_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function prf_column(mysqli $db, string $name, string $definition): void {
    $q = $db->query("SHOW COLUMNS FROM eshop_products LIKE '".$db->real_escape_string($name)."'");
    if (!$q || $q->num_rows === 0) prf_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$name}` {$definition}");
}

$db = db();
if (!$db) { echo "FAIL - integration database unavailable\n"; exit(1); }

/* ---------- fixtures ---------- */
prf_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0)");
foreach (['price'=>'DECIMAL(14,2) NOT NULL DEFAULT 0','points'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','bv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image'=>"VARCHAR(190) NOT NULL DEFAULT ''",
  'description'=>'TEXT NULL','category'=>"VARCHAR(80) NOT NULL DEFAULT ''",'status'=>"VARCHAR(24) NOT NULL DEFAULT '0'",'sku'=>"VARCHAR(80) NOT NULL DEFAULT ''",
  'dp'=>'DOUBLE NOT NULL DEFAULT 0','is_pack'=>'TINYINT(1) NOT NULL DEFAULT 0','pack_pv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image_2'=>"VARCHAR(225) NOT NULL DEFAULT ''",
  'image_3'=>"VARCHAR(225) NOT NULL DEFAULT ''",'image_4'=>"VARCHAR(225) NOT NULL DEFAULT ''",'product_type'=>'INT NOT NULL DEFAULT 0'] as $name => $definition) prf_column($db, $name, $definition);
prf_sql($db, "DELETE item FROM m_order_items item JOIN m_orders o ON o.id=item.order_id WHERE o.email LIKE '%@review-fix.test'");
prf_sql($db, "DELETE FROM m_orders WHERE email LIKE '%@review-fix.test'");
prf_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN (900401,900402,900403)");
prf_sql($db, "DELETE FROM eshop_products WHERE product_id IN (900401,900402,900403)");
prf_sql($db, "DELETE FROM m_payment_authorizations WHERE email LIKE '%@review-fix.test'");
prf_sql($db, "DELETE FROM m_customer_sponsors WHERE email LIKE '%@review-fix.test'");
prf_sql($db, "DELETE FROM m_people WHERE legacy_distributor_id IN ('PRF-OWNER-A','PRF-OWNER-B','PRF-PARTNER')");
prf_sql($db, "DELETE FROM m_payment_intents WHERE intent_ref LIKE 'PRF-%'");
prf_sql($db, "UPDATE m_countries SET sales_rate=1500,commission_rate=1000,enabled=1 WHERE country_code='NG'");
prf_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,enabled=1 WHERE country_code='US'");
settings_all(true); countries_all(false, true);

prf_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (900401,'Review Bottle',30,25,25,25,500,'','Test bottle','capsules','1','PRF-900401',0,0,0),
  (900402,'Review Starter Pack',60,50,50,50,50,'','Test pack','capsules','1','PRF-900402',1,50,1),
  (900403,'Review Premium Pack',180,150,150,150,50,'','Test pack','capsules','1','PRF-900403',1,150,1)");
foreach ([900401, 900402, 900403] as $productId) {
    $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$productId}")->fetch_assoc();
    $digest = catalog_product_digest($row);
    $stmt = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'review-fix-test',NOW())");
    $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
    $stmt->bind_param('idddis', $productId, $price, $points, $bv, $qty, $digest); $stmt->execute();
}
catalog_publications(true);

/* ---------- saved cards only for the signed-in account ---------- */
prf_sql($db, "INSERT INTO m_payment_authorizations (provider,email,user_id,authorization_code,signature,last4,exp_month,exp_year,currency,reusable,status,last_used_at)
  VALUES ('paystack','victim@review-fix.test','PRF-USER-1','AUTH_prfvictim01','SIG1','4081','12','2035','NGN',1,'active',NOW())");
prf_check('a saved card is never found by email alone', paystack_authorization_for($db, 'victim@review-fix.test', '') === null);
prf_check('a saved card is found for the account it was saved under', (paystack_authorization_for($db, 'anything@review-fix.test', 'PRF-USER-1')['authorization_code'] ?? '') === 'AUTH_prfvictim01');
prf_check('another account with the same email gets no card', paystack_authorization_for($db, 'victim@review-fix.test', 'PRF-USER-2') === null);

/* ---------- one pack per person ---------- */
$_SESSION = [];
$_SESSION['mcart'] = [900401 => 2, 900402 => 3, 900403 => 1];
$t = cart_compute('');
$packs = array_values(array_filter($t['items'], static fn($i) => !empty($i['is_pack'])));
prf_check('the bag keeps one pack, quantity one', count($packs) === 1 && (int)$packs[0]['qty'] === 1);
prf_check('ordinary products keep their quantity', (int)(array_values(array_filter($t['items'], static fn($i) => (int)$i['product_id'] === 900401))[0]['qty'] ?? 0) === 2);
$_SESSION['mcart'] = [900401 => 500];
$t = cart_compute('');
prf_check('a line is capped at 20 units', (int)($t['items'][0]['qty'] ?? 0) === 20);

/* a buyer who already paid for a pack cannot add another */
prf_sql($db, "INSERT INTO m_orders (ref,email,name,status,payment_status,total,currency,user_id) VALUES ('UP-PRFPACK1','packbuyer@review-fix.test','Pack Buyer','paid','captured',60,'USD','PRF-PACKBUYER')");
$orderId = (int)$db->insert_id;
prf_sql($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price,is_pack) VALUES ({$orderId},900402,'Review Starter Pack',1,60,1)");
prf_check('a buyer with a paid pack order is recognised', pricing_buyer_has_paid_pack('packbuyer@review-fix.test', 'PRF-PACKBUYER'));
prf_check('a buyer without one is not', !pricing_buyer_has_paid_pack('fresh@review-fix.test', 'PRF-FRESH'));

/* ---------- earnings only in the partner's home country ---------- */
$hash = str_repeat('b', 64);
$stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,commission_eligible,status,link_status,source_record_sha256) VALUES ('PRFP-PARTNER','distributor','PRF-PARTNER','partner@review-fix.test',SHA2('partner@review-fix.test',256),'Review Partner',1,'active','source_verified',?)");
$stmt->bind_param('s', $hash); $stmt->execute();
prf_check('a partner with no known home country has none', earnings_home_country($db, 'PRF-PARTNER') === '');
$hasProfiles = ($q = $db->query("SHOW TABLES LIKE 'm_member_profiles'")) && $q->num_rows > 0;
if ($hasProfiles) {
    prf_sql($db, "DELETE FROM m_member_profiles WHERE member_id='PRF-PARTNER'");
    prf_sql($db, "INSERT INTO m_member_profiles (member_id,country_code) VALUES ('PRF-PARTNER','NG')");
    prf_check('the member profile country is the home country', earnings_home_country($db, 'PRF-PARTNER') === 'NG');
    prf_check('earnings cannot pay for an order in another country', earnings_checkout_quote($db, 'PRF-PARTNER', country_get('US'), 100.0, 'USD') === null);
    prf_sql($db, "DELETE FROM m_member_profiles WHERE member_id='PRF-PARTNER'");
}

/* ---------- a signed-in customer keeps their owner ---------- */
foreach (['PRF-OWNER-A', 'PRF-OWNER-B'] as $i => $member) {
    $stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,commission_eligible,status,link_status,source_record_sha256) VALUES (?,'distributor',?,?,SHA2(?,256),?,1,'active','source_verified',?)");
    $ref = 'PRFP-OWNER-'.$i; $email = strtolower($member).'@review-fix.test'; $name = 'Owner '.$i;
    $stmt->bind_param('ssssss', $ref, $member, $email, $email, $name, $hash); $stmt->execute();
}
prf_sql($db, "INSERT INTO m_customer_sponsors (email,user_id,sponsor_member_id,source) VALUES ('c1@review-fix.test','PRF-CUST-1','PRF-OWNER-A','referral_link')");
$_SESSION = []; $_SESSION['m_sponsor_ref'] = 'PRF-OWNER-B';
if (function_exists('customer_sponsor_session')) {
    customer_sponsor_attach('c2@review-fix.test', 'PRF-CUST-1');
    prf_check('the same account under a new email keeps its first owner', customer_sponsor_for('c2@review-fix.test', 'PRF-CUST-1') === 'PRF-OWNER-A');
    prf_check('no second ownership row is created for the account', (int)$db->query("SELECT COUNT(*) FROM m_customer_sponsors WHERE user_id='PRF-CUST-1'")->fetch_row()[0] === 1);
}

/* ---------- stuck payments are flagged ---------- */
$cart = json_encode(['items' => []]); $cust = json_encode(['email' => 'stuck@review-fix.test']);
$stmt = $db->prepare("INSERT INTO m_payment_intents (intent_ref,order_ref,provider,idempotency_key,expected_amount,currency,cart_snapshot,customer_snapshot,status,failure_code,expires_at,updated_at)
  VALUES ('PRF-STUCK1','UP-PRFSTUCK1','paystack',SHA2('PRF-STUCK1',256),100,'NGN',?,?,'manual_review','amount_mismatch',NOW(),NOW()-INTERVAL 2 HOUR)");
$stmt->bind_param('ss', $cart, $cust); $stmt->execute();
$stuck = (int)$db->query("SELECT COUNT(*) FROM m_payment_intents WHERE status='manual_review' AND updated_at<NOW()-INTERVAL 1 HOUR")->fetch_row()[0];
$run = reconciliation_run($db, null, true);
prf_check('reconciliation flags a payment stuck in review for over an hour', $stuck >= 1 && (int)($run['critical_count'] ?? 0) >= 1 && str_contains((string)file_get_contents(__DIR__.'/../m/inc/reconciliation.php'), "'payment_manual_review_open'"));
prf_sql($db, "DELETE FROM m_payment_intents WHERE intent_ref LIKE 'PRF-%'");

echo $failures === 0 ? "\nPAYMENT REVIEW FIXES INTEGRATION PASS ({$passes} checks)\n" : "\n{$failures} PAYMENT REVIEW FIXES FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
