<?php
declare(strict_types=1);

/*
 * Trust and savings (real MySQL): the money-back setting and its wording, lab reports (only published
 * ones are visible), key ingredients read from a product's text, routine savings in the bag (tiers,
 * who gets them, no stacking with a quantity break), and the zero-is-a-value rule for settings.
 * Creates every fixture it needs and removes it afterwards.
 */
putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=trust-savings-ci-secret-at-least-32-characters');
require_once __DIR__.'/../m/inc/orders.php';
require_once __DIR__.'/../m/inc/content.php';
require_once __DIR__.'/../m/inc/offers.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function ts_check(string $name, bool $condition): void
{
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function ts_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }

/* ---------- the money-back setting ---------- */
putenv('MONEY_BACK_DAYS');
ts_check('the guarantee defaults to 30 days', money_back_days() === 30 && money_back_line() === '30-day money-back guarantee');
putenv('MONEY_BACK_DAYS=14');
ts_check('the number of days follows the setting', money_back_days() === 14 && money_back_line() === '14-day money-back guarantee');
putenv('MONEY_BACK_DAYS=0');
ts_check('zero switches the guarantee off everywhere (a zero is a value, not a missing setting)', money_back_days() === 0 && money_back_line() === '');
putenv('MONEY_BACK_DAYS=500');
ts_check('a silly number is capped at 90', money_back_days() === 90);
putenv('MONEY_BACK_DAYS=soon');
ts_check('text falls back to the default', money_back_days() === 30);
putenv('MONEY_BACK_DAYS=21');
ts_check('policy text prints the same number of days', strpos(content_render('Tell us within {{money_back_days}} days.'), 'within 21 days') !== false);
$returns = (string)($db->query("SELECT body_html FROM m_content_pages WHERE slug='returns'")->fetch_row()[0] ?? '');
ts_check('the returns page carries the guarantee wording and the placeholder', strpos($returns, 'Money-back guarantee') !== false && strpos($returns, '{{money_back_days}}') !== false);
ts_check('the built-in returns text says the same', strpos((string)(content_builtin_pages()['returns']['body_html'] ?? ''), '{{money_back_days}}') !== false);
ts_check('three FAQ answers were added (guarantee, lab results, saving more)', (int)$db->query("SELECT COUNT(*) FROM m_content_faq WHERE question IN ('Is there a money-back guarantee?','Can I see independent lab results?','How do I save when I buy more than one product?')")->fetch_row()[0] === 3);
putenv('MONEY_BACK_DAYS');

/* ---------- zero is a real value in settings ---------- */
putenv('SHIPPING_FLAT_RATE=0');
ts_check('SHIPPING_FLAT_RATE=0 is free shipping, which counts as set', shipping_flat_rate() === 0.0);
putenv('SHIPPING_FLAT_RATE');
ts_check('no value is still unset', shipping_flat_rate() === null);

/* ---------- key ingredients ---------- */
$text = "A line.\n\n## What it supports\n- one\n\n## Core ingredients\n- **Aged garlic extract**, 400 mg: SAC-standardized support.*\n- **Hibiscus sabdariffa extract**, 300 mg: botanical support.*\n- **Garlic complex:** high-allicin garlic powder\n- **Orthosiphon stamineus (cat's whiskers) extract**, 150 mg: urinary flow.*\n- **Dandelion leaf**, 75 mg, **and corn-silk extract**, 75 mg: fluid balance.*\n\n## Why it works\n- **Not an ingredient**, 5 mg: nope\n";
$ing = product_key_ingredients($text, 8);
ts_check('key ingredients read the name and the dose from the approved text', $ing[0] === ['Aged garlic extract', '400 mg'] && $ing[1] === ['Hibiscus sabdariffa extract', '300 mg']);
ts_check('a group line without a dose is skipped, brackets are dropped, a two-dose line takes the first, and a second heading is not read', $ing[2] === ['Orthosiphon stamineus extract', '150 mg'] && $ing[3] === ['Dandelion leaf', '75 mg'] && count($ing) === 4);
ts_check('a product with no ingredient section gets none', product_key_ingredients("Just text.\n\n## What it supports\n- x\n") === []);

/* ---------- lab reports ---------- */
ts_check('the lab reports table exists after migration', lab_reports_table_ready());
$db->query("DELETE FROM m_lab_reports WHERE lab_name='Test Lab'");
$ins = $db->prepare("INSERT INTO m_lab_reports (product_sku,batch_code,lab_name,tested_on,result_note,file_name,stored_name,mime,size_bytes,status) VALUES (?,?,'Test Lab','2026-09-30','Heavy metals and microbes',?,?,'application/pdf',100,?)");
foreach ([['UPW-PRESSBALANCE-60', 'PB-001', 'pb.pdf', str_repeat('a', 32).'.pdf', 'published'], ['UPW-PRESSBALANCE-60', 'PB-002', 'pb2.pdf', str_repeat('b', 32).'.pdf', 'hidden'], ['', 'ALL-1', 'all.pdf', str_repeat('c', 32).'.pdf', 'published']] as [$sku, $batch, $file, $stored, $status]) {
    $ins->bind_param('sssss', $sku, $batch, $file, $stored, $status); $ins->execute();
}
$pb = lab_reports_published('UPW-PRESSBALANCE-60');
$gm = lab_reports_published('UPW-GLUCOSEMAX-60');
ts_check('only published reports are visible, and one marked for all products shows on every product', count($pb) === 2 && count($gm) === 1 && $gm[0]['batch_code'] === 'ALL-1' && !in_array('PB-002', array_column($pb, 'batch_code'), true));
ts_check('a stored name that is not one of ours is never served', !lab_report_send(['stored_name' => '../../etc/passwd', 'mime' => 'application/pdf']) && !lab_report_send(['stored_name' => str_repeat('d', 32).'.pdf', 'mime' => 'text/html']));
$db->query("DELETE FROM m_lab_reports WHERE lab_name='Test Lab'");

/* ---------- routine savings ---------- */
ts_sql($db, "UPDATE m_offers SET active=1 WHERE type='routine'"); routine_tiers(true);
ts_check('the default tiers are 2 units 5%, 3 units 10%, 4 or more 15%', routine_tiers() === [2 => 5, 3 => 10, 4 => 15]);
ts_check('the percent for a number of units', routine_pct(1) === 0 && routine_pct(2) === 5 && routine_pct(3) === 10 && routine_pct(4) === 15 && routine_pct(9) === 15);
$next = routine_next(1);
ts_check('the next tier is named for the nudge in the bag', $next && $next['need'] === 1 && $next['discount_pct'] === 5 && routine_next(4) === null && routine_next(2)['need'] === 1);
ts_check('one line describes every tier', routine_line() === 'Mix & save: any 2 bottles save 5%, 3 save 10%, 4 or more save 15%. Applied in your bag.' && routine_statement() === 'Mix & save: any 2 bottles save 5%, 3 save 10%, 4 or more save 15%');

ts_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0)");
foreach (['price'=>'DECIMAL(14,2) NOT NULL DEFAULT 0','points'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','bv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image'=>"VARCHAR(190) NOT NULL DEFAULT ''",
  'description'=>'TEXT NULL','category'=>"VARCHAR(80) NOT NULL DEFAULT ''",'status'=>"VARCHAR(24) NOT NULL DEFAULT '0'",'sku'=>"VARCHAR(80) NOT NULL DEFAULT ''",
  'dp'=>'DOUBLE NOT NULL DEFAULT 0','is_pack'=>'TINYINT(1) NOT NULL DEFAULT 0','pack_pv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image_2'=>"VARCHAR(225) NOT NULL DEFAULT ''",
  'image_3'=>"VARCHAR(225) NOT NULL DEFAULT ''",'image_4'=>"VARCHAR(225) NOT NULL DEFAULT ''",'product_type'=>'INT NOT NULL DEFAULT 0'] as $col => $definition) {
    $safe = $db->real_escape_string($col);
    if ((int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND COLUMN_NAME='{$safe}'")->fetch_row()[0] === 0) ts_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$definition}");
}
ts_sql($db, "UPDATE m_countries SET sales_rate=1,commission_rate=1,shipping_flat_local=0,free_shipping_threshold_local=0,vat_rate=0,enabled=1 WHERE country_code='US'");
settings_all(true); countries_all(false, true);
ts_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN (900701,900702,900703)");
ts_sql($db, "DELETE FROM eshop_products WHERE product_id IN (900701,900702,900703)");
ts_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
  (900701,'Savings Bottle A',30,25,25,25,500,'','Test product','capsules','1','TEST-900701',0,0,0),
  (900702,'Savings Bottle B',30,25,25,25,500,'','Test product','capsules','1','TEST-900702',0,0,0),
  (900703,'Savings Pack',120,100,100,100,20,'','Test pack','capsules','1','TEST-900703',1,100,1)");
foreach ([900701, 900702, 900703] as $productId) {
    $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$productId}")->fetch_assoc();
    $digest = catalog_product_digest($row);
    $stmt = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'trust-test',NOW())");
    $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
    $stmt->bind_param('idddis', $productId, $price, $points, $bv, $qty, $digest); $stmt->execute();
}
catalog_publications(true);

$_SESSION = ['m_country' => 'US'];
$_SESSION['mcart'] = [900701 => 1];
$t = cart_compute();
ts_check('one product: no routine saving', abs($t['qty_savings']) < 0.001 && abs($t['subtotal'] - 30) < 0.001);
$_SESSION['mcart'] = [900701 => 1, 900702 => 1];
$t = cart_compute();
ts_check('two different products save 5%', abs($t['qty_savings'] - 3.0) < 0.001 && abs($t['subtotal'] - 60) < 0.001 && abs(($t['total'] - $t['shipping']) - 57) < 0.001);
$_SESSION['mcart'] = [900701 => 2, 900702 => 1];
$t = cart_compute();
ts_check('three units across products save 10%', abs($t['qty_savings'] - 9.0) < 0.001);
$_SESSION['mcart'] = [900701 => 3, 900702 => 2];
$t = cart_compute();
ts_check('five units save 15%', abs($t['qty_savings'] - 22.5) < 0.001);
ts_check('the volume (BV) follows the money: 15% off five units leaves 106.25 of 125 BV', abs($t['commissionable_bv'] - 106.25) < 0.001);
$_SESSION['mcart'] = [900701 => 1, 900703 => 1];
$t = cart_compute();
ts_check('a pack does not count toward a routine and gets no saving', abs($t['qty_savings']) < 0.001);
ts_sql($db, "INSERT INTO m_offers (type,name,trigger_product,target_product,discount_pct,min_qty,active) VALUES ('qty_break','test break',900701,0,20,2,1)");
$_SESSION['mcart'] = [900701 => 2, 900702 => 1];
$t = cart_compute();
ts_check('where a quantity break is larger it applies to that line instead (20% of 60) and the routine saving covers the rest (10% of 30), never both on one line', abs($t['qty_savings'] - 15.0) < 0.001);
ts_sql($db, "DELETE FROM m_offers WHERE name='test break'");
ts_sql($db, "UPDATE m_offers SET active=0 WHERE type='routine'"); routine_tiers(true);
$_SESSION['mcart'] = [900701 => 3];
$t = cart_compute();
ts_check('switched off in Admin > Offers, the saving stops', abs($t['qty_savings']) < 0.001);
ts_sql($db, "UPDATE m_offers SET active=1 WHERE type='routine'"); routine_tiers(true);

ts_sql($db, "DELETE FROM m_catalog_publications WHERE product_id IN (900701,900702,900703)");
ts_sql($db, "DELETE FROM eshop_products WHERE product_id IN (900701,900702,900703)");

if ($failures) { echo "\nTRUST AND SAVINGS FAILURES: {$failures}\n"; exit(1); }
echo "\nTRUST AND SAVINGS INTEGRATION PASS\n";
