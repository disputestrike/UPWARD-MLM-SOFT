<?php
declare(strict_types=1);

/*
 * Go-live support fixes (2026-12-03) against a real MySQL:
 *   - a country's own price is typed in its currency in Admin > Products and shown exactly as typed;
 *   - support can send one Brand Partner a set-password link, and sees whether they have set up;
 *   - an address on more than two accounts gets no link from the member-ID-and-email form;
 *   - the launch checklist asks for the bounce webhook before the first email.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=launch-support-ci-secret-at-least-32-characters');
putenv('EMAIL_SENDING_ENABLED=0');
putenv('RESEND_API_KEY'); putenv('RESEND_FROM'); putenv('RESEND_WEBHOOK_SECRET');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/mailer.php';
require_once __DIR__.'/../m/inc/person_auth.php';
require_once __DIR__.'/../m/inc/members.php';
require_once __DIR__.'/../m/inc/launch.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function ls_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function ls_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function ls_scalar(mysqli $db, string $sql) { $r = $db->query($sql); return $r ? ($r->fetch_row()[0] ?? null) : null; }

/* ---------------- 1. a country's own price, typed in naira ---------------- */
ls_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) ls_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$def}");
ls_sql($db, 'DELETE FROM eshop_products WHERE product_id IN (9800001,9800002)');
ls_sql($db, 'DELETE FROM m_product_country_prices WHERE product_id IN (9800001,9800002)');
ls_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (9800001,'LSTEST Bottle',39.99,25.00,25,25,10,'','A bottle','9','1','LSTEST-1',0,0,0),
  (9800002,'LSTEST Pack',79.98,50.00,50,50,0,'','A pack','9','1','LSTEST-PACK',1,50,1)");
ls_check('the country price columns keep six decimal places (migration 060)', (int)ls_scalar($db, "SELECT NUMERIC_SCALE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='m_product_country_prices' AND COLUMN_NAME='retail_usd'") === 6);
$ng = country_get('NG');
$bottle = $db->query('SELECT * FROM eshop_products WHERE product_id=9800001')->fetch_assoc(); $pack = $db->query('SELECT * FROM eshop_products WHERE product_id=9800002')->fetch_assoc();
if ($ng && (float)$ng['sales_rate'] > 0 && $bottle) {
    [$ok, $msg] = pricing_country_price_save($db, $bottle, $ng, 57500.0, 48000.0, 'ls-test');
    $unitR = price_unit($bottle, 'retail', $ng); $unitM = price_unit($bottle, 'member_placed', $ng);
    ls_check('a price typed in naira is the price Nigerian shoppers see, to the naira', $ok && abs((float)$unitR['local'] - 57500) < 0.5 && abs((float)$unitM['local'] - 48000) < 0.5, $msg.' '.json_encode([$unitR['local'], $unitM['local']]));
    ls_check('the change is in the price history with who made it', (int)ls_scalar($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='product.9800001.country.ng' AND changed_by='ls-test'") === 1);
    ls_check('the United States price is not touched', abs((float)price_unit($bottle, 'retail', country_get('US') ?: country_default())['usd'] - 39.99) < 0.001);
    [$ok, $msg] = pricing_country_price_save($db, $bottle, $ng, 46000.0, 48000.0, 'ls-test');
    ls_check('a member price above the retail price is refused and nothing changes', !$ok && abs((float)price_unit($bottle, 'retail', $ng)['local'] - 57500) < 0.5 && strpos($msg, 'higher than the retail price') !== false, $msg);
    [$ok, $msg] = pricing_country_price_save($db, $bottle, $ng, 57500.0, 38000.0, 'ls-test');
    ls_check('a price under the lowest bottle price ($30, 45,000 naira) is refused and nothing changes', !$ok && abs((float)price_unit($bottle, 'member_placed', $ng)['local'] - 48000) < 0.5, $msg);
    [$ok, $msg] = pricing_country_price_save($db, $bottle, $ng, null, null, 'ls-test');
    ls_check('clearing both boxes goes back to the catalogue price at the sales rate', $ok && (int)ls_scalar($db, 'SELECT COUNT(*) FROM m_product_country_prices WHERE product_id=9800001') === 0
        && abs((float)price_unit($bottle, 'retail', $ng)['local'] - price_usd_to_local(39.99, $ng)) < 0.5);
    [$ok, $msg] = pricing_country_price_save($db, $pack, $ng, 90000.0, null, 'ls-test');
    ls_check('a pack has no price of its own: it is priced from its bottles', !$ok && (int)ls_scalar($db, 'SELECT COUNT(*) FROM m_product_country_prices WHERE product_id=9800002') === 0);
} else {
    ls_check('Nigeria is in the countries table with a sales rate', false);
}
$productsPage = (string)file_get_contents(__DIR__.'/../m/admin/products.php');
ls_check('the product page has the "Price in each country" form for finance and admin', strpos($productsPage, 'Price in each country') !== false && strpos($productsPage, "\$action==='country_prices'") !== false && strpos($productsPage, "admin_role_allows(['finance','admin'])") !== false);
ls_sql($db, 'DELETE FROM m_product_country_prices WHERE product_id IN (9800001,9800002)');
ls_sql($db, 'DELETE FROM eshop_products WHERE product_id IN (9800001,9800002)');
ls_sql($db, "DELETE FROM m_settings_audit WHERE setting_key LIKE 'product.98000%'");

/* ---------------- 2. support sends one member a link; 3. the stacked-address rule ---------------- */
$people = [['LS900001', 'solo@support.test'], ['LS900002', 'stack@support.test'], ['LS900003', 'stack@support.test'], ['LS900004', 'stack@support.test']];
$refs = array_map(static fn($p) => 'PER-'.$p[0], $people);
$inRefs = "'".implode("','", $refs)."'";
ls_sql($db, "DELETE FROM m_account_claim_tokens WHERE person_ref IN ({$inRefs})");
ls_sql($db, "DELETE FROM m_account_credentials WHERE person_ref IN ({$inRefs})");
ls_sql($db, "DELETE FROM m_people WHERE person_ref IN ({$inRefs})");
ls_sql($db, "DELETE FROM m_email_queue WHERE to_email IN ('solo@support.test','stack@support.test')");
ls_sql($db, "DELETE FROM m_member_audit WHERE subject_id LIKE 'LS9000%'");
foreach ($people as [$mid, $mail]) {
    $stmt = $db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256) VALUES (?,'distributor',?,?,?,'Support Test','active','x')");
    $ref = 'PER-'.$mid; $h = hash('sha256', $mail); $stmt->bind_param('ssss', $ref, $mid, $mail, $h); $stmt->execute();
}
$queued = static fn(string $to): int => (int)ls_scalar($db, "SELECT COUNT(*) FROM m_email_queue WHERE flow='business_claim' AND to_email='".$db->real_escape_string($to)."'");

[$ok, $msg] = business_setup_send_by_support($db, 'LS900001', 'ls-operator');
ls_check('while email cannot be sent, support is told so and no link is made', !$ok && strpos($msg, 'Email cannot be sent yet') === 0 && $queued('solo@support.test') === 0 && (int)ls_scalar($db, "SELECT COUNT(*) FROM m_account_claim_tokens WHERE person_ref='PER-LS900001'") === 0, $msg);

putenv('EMAIL_SENDING_ENABLED=1'); putenv('RESEND_API_KEY=re_test_only'); putenv('RESEND_FROM=Upward <orders@livingupward.com>');
if (function_exists('ops_cache_clear')) ops_cache_clear();
if (mail_can_send()) {
    [$ok, $msg] = business_setup_send_by_support($db, 'LS900003', 'ls-operator');
    ls_check('support can send a link to a member on a shared address, after checking who they are', $ok && $queued('stack@support.test') === 1 && (int)ls_scalar($db, "SELECT COUNT(*) FROM m_account_claim_tokens WHERE person_ref='PER-LS900003' AND used_at IS NULL AND expires_at > NOW() + INTERVAL 47 HOUR") === 1, $msg);
    ls_check('the member\'s history says a link was sent, by whom, to a masked address', (int)ls_scalar($db, "SELECT COUNT(*) FROM m_member_audit WHERE subject_id='LS900003' AND action='setup_link_sent' AND operator_id='ls-operator' AND detail_json LIKE '%s****%'") === 1);
    ls_check('the member-ID-and-email form sends nothing to an address on more than two accounts', business_claim_request('LS900002', 'stack@support.test') === true && $queued('stack@support.test') === 1 && (int)ls_scalar($db, "SELECT COUNT(*) FROM m_account_claim_tokens WHERE person_ref='PER-LS900002'") === 0);
    ls_check('the same form still sends a link to an address with one account', business_claim_request('LS900001', 'solo@support.test') === true && $queued('solo@support.test') === 1);
} else {
    ls_check('email can be switched on for the test', false);
}
putenv('EMAIL_SENDING_ENABLED=0'); putenv('RESEND_API_KEY'); putenv('RESEND_FROM');

$state = business_setup_state($db, 'LS900001');
ls_check('a member with no password on the new site shows as not set up', $state['set_up'] === false && $state['last_login'] === '');
$hash = password_hash('a-long-test-password', PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at,last_login_at) VALUES ('PER-LS900001',?,'active',NOW(),NOW())");
$stmt->bind_param('s', $hash); $stmt->execute();
$state = business_setup_state($db, 'LS900001');
ls_check('once they set a password, it shows when, and their last sign-in', $state['set_up'] === true && $state['since'] !== '' && $state['last_login'] !== '');
$memberPage = (string)file_get_contents(__DIR__.'/../m/admin/member.php');
ls_check('the member page shows the set-up state and the support button', strpos($memberPage, "act\" value=\"setup_link\"") !== false && strpos($memberPage, 'business_setup_state($db, $memberId)') !== false);
$partnerEmail = (string)file_get_contents(__DIR__.'/../m/admin/partner-email.php');
ls_check('Email partners gives a shared address the sign-in page, not personal links', strpos($partnerEmail, "business_email_account_count(\$db, (string)\$r['email']) <= 2") !== false);
ls_sql($db, "DELETE FROM m_account_claim_tokens WHERE person_ref IN ({$inRefs})");
ls_sql($db, "DELETE FROM m_account_credentials WHERE person_ref IN ({$inRefs})");
ls_sql($db, "DELETE FROM m_people WHERE person_ref IN ({$inRefs})");
ls_sql($db, "DELETE FROM m_email_queue WHERE to_email IN ('solo@support.test','stack@support.test')");
ls_sql($db, "DELETE FROM m_member_audit WHERE subject_id LIKE 'LS9000%'");

/* ---------------- 4. the launch checklist asks for the bounce webhook ---------------- */
$row = launch_row_email_bounces();
ls_check('without the webhook secret the bounce row is red and says where to point the webhook', $row[1] === false && strpos($row[2], '/m/resend-webhook.php') !== false);
putenv('RESEND_WEBHOOK_SECRET=whsec_test_only');
ls_check('with it the row is green', launch_row_email_bounces()[1] === true);
putenv('RESEND_WEBHOOK_SECRET');
ls_check('the row is on the Launch checklist', strpos((string)file_get_contents(__DIR__.'/../m/admin/launch.php'), 'launch_row_email_bounces()') !== false);

echo $failures === 0 ? "\nLAUNCH SUPPORT PASS\n" : "\nLAUNCH SUPPORT FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
