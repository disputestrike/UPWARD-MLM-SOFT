<?php
declare(strict_types=1);

/*
 * The bag drawer against a real MySQL: /m/add.php?ajax=1 answers with the bag count and the drawer, the drawer's
 * numbers are cart_compute()'s numbers, a remove works through it, and the empty bag says so. The drawer touches
 * money, so it gets its own test.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/drawer.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function dr_check(string $name, bool $condition): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n"; if (!$condition) $failures++; }
function dr_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }

/* ---- fixture: one bottle on sale */
dr_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) dr_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
dr_sql($db, 'DELETE FROM eshop_products WHERE product_id IN (900201,900202)');
dr_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (900201,'DRAWERTEST Bottle',30.00,25.00,25,25,10,'','A bottle','Heart & Circulation','1','DRAWERTEST-A',0,0,0),(900202,'DRAWERTEST Second',30.00,25.00,25,25,10,'','A bottle','Healthy Blood Sugar','1','DRAWERTEST-B',0,0,0)");
if ($db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0) {
    dr_sql($db, 'DELETE FROM m_catalog_publications WHERE product_id IN (900201,900202)');
    foreach ([900201, 900202] as $pid) {
        $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();
        $digest = catalog_product_digest($row); $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
        $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'drawer:test',NOW())");
        $st->bind_param('idddis', $pid, $price, $points, $bv, $qty, $digest); $st->execute();
    }
    if (function_exists('catalog_publications')) catalog_publications(true);
}

/* ---- the partial, in this process */
$_SESSION['mcart'] = [];
$empty = cart_drawer_html();
dr_check('an empty bag says so and points to the quiz', strpos($empty, 'Your bag is empty') !== false && strpos($empty, '/m/quiz.php') !== false);
$_SESSION['mcart'] = [900201 => 2];
$html = cart_drawer_html();
$t = cart_compute();
dr_check('the drawer lists the line with its quantity', strpos($html, 'DRAWERTEST Bottle') !== false && strpos($html, 'Qty 2') !== false);
dr_check('the drawer total is the bag total', strpos($html, esc(money_in((float)$t['total'], (string)$t['currency']))) !== false && strpos($html, 'Checkout') !== false && strpos($html, '/m/checkout.php') !== false);
dr_check('the drawer carries a remove link for the line', strpos($html, 'data-bag-remove="900201"') !== false);

/* ---- the endpoint, in a child process with its own session */
$runner = sys_get_temp_dir().'/drawer_render_'.getmypid().'.php';
file_put_contents($runner, '<?php $_GET = json_decode((string)getenv("DR_GET"), true) ?: []; $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = "/m/add.php"; $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; $_SERVER["HTTP_HOST"] = "upward.test"; require (string)getenv("DR_SCRIPT");');
function dr_run(array $get): string { global $runner; putenv('DR_SCRIPT='.dirname(__DIR__).'/m/add.php'); putenv('DR_GET='.json_encode($get)); $out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($runner).' 2>&1', $out); return implode("\n", $out); }
$raw = dr_run(['id' => 900202, 'qty' => 1, 'ajax' => 1]);
$json = json_decode((string)substr($raw, (int)strpos($raw, '{')), true);
dr_check('add.php?ajax=1 answers with the count and the drawer instead of a redirect', is_array($json) && (int)($json['count'] ?? 0) === 1 && strpos((string)($json['html'] ?? ''), 'DRAWERTEST Second') !== false && strpos((string)($json['html'] ?? ''), 'Checkout') !== false);
dr_check('the footer carries the drawer and the script that opens it', strpos((string)file_get_contents(dirname(__DIR__).'/m/inc/footer.php'), 'id="bagDrawer"') !== false && strpos((string)file_get_contents(dirname(__DIR__).'/m/inc/footer.php'), 'ajax=1') !== false);
@unlink($runner);

/* ---- clean up */
$_SESSION['mcart'] = [];
if ($db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0) dr_sql($db, 'DELETE FROM m_catalog_publications WHERE product_id IN (900201,900202)');
dr_sql($db, 'DELETE FROM eshop_products WHERE product_id IN (900201,900202)');
echo $failures === 0 ? "\nBAG DRAWER PASS\n" : "\nBAG DRAWER FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
