<?php
declare(strict_types=1);

/*
 * Packs against a real MySQL: what is in a pack (m_pack_items), availability and stock that follow the bottles,
 * stock lines that expand a pack into its bottles for a sale and a refund, the admin rules (bottles only, never a pack
 * in a pack), and the product page that lists the contents instead of calling a pack a capsule format.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/packs.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function pk_check(string $name, bool $condition): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n"; if (!$condition) $failures++; }
function pk_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }

/* ---- fixture: a catalogue with two bottles and two packs */
pk_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) pk_sql($db, "ALTER TABLE eshop_products ADD COLUMN `{$col}` {$def}");
pk_check('m_pack_items exists (migration 040)', pack_items_table_exists());
pk_sql($db, 'DELETE FROM m_pack_items WHERE pack_product_id IN (900110,900111) OR product_id IN (900101,900102)');
/* a photo for each test bottle, in the folder uploaded product photos are read from outside production: a dark bottle
   shape on a white ground, so the pack picture has real pictures to draw */
$photoDir = rtrim((string)(getenv('UPLOAD_DIR') ?: ''), '/'); if ($photoDir === '') $photoDir = sys_get_temp_dir().'/upward-product-images';   /* the folder pimg() and pack_art_files() read */
if (!is_dir($photoDir)) mkdir($photoDir, 0777, true);
foreach (['packtest-a.jpg' => [150, 60, 40], 'packtest-b.jpg' => [40, 90, 150]] as $photoName => [$r, $g, $bl]) {
    $im = imagecreatetruecolor(400, 400); imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
    imagefilledrectangle($im, 140, 60, 260, 360, imagecolorallocate($im, $r, $g, $bl)); imagejpeg($im, $photoDir.'/'.$photoName, 90);
}
pk_sql($db, 'DELETE FROM eshop_products WHERE product_id IN (900101,900102,900110,900111)');
pk_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES
 (900101,'PACKTEST Bottle A',30.00,25.00,25,25,10,'packtest-a.jpg','A bottle','Heart & Circulation','1','PACKTEST-A',0,0,0),
 (900102,'PACKTEST Bottle B',30.00,25.00,25,25,3,'packtest-b.jpg','A bottle','Healthy Blood Sugar','1','PACKTEST-B',0,0,0),
 (900110,'PACKTEST Starter Pack',57.00,50.00,50,50,0,'','','Packs','1','PACKTEST-PACK',1,50,1),
 (900111,'PACKTEST Empty Pack',99.00,80.00,50,50,0,'','','Packs','1','PACKTEST-EMPTY',1,50,1)");
if ($db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0) {
    pk_sql($db, 'DELETE FROM m_catalog_publications WHERE product_id IN (900101,900102,900110,900111)');
    foreach ([900101, 900102, 900110, 900111] as $pid) {
        $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();
        $digest = catalog_product_digest($row); $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
        $st = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'packs:test',NOW())");
        $st->bind_param('idddis', $pid, $price, $points, $bv, $qty, $digest); $st->execute();
    }
    if (function_exists('catalog_publications')) catalog_publications(true);
}

/* ---- contents */
pack_items_save($db, 900110, [900101 => 1, 900102 => 1, 900111 => 1, 999999 => 2]);
$items = pack_items(900110, true);
pk_check('a pack holds bottles only: a pack inside a pack and an unknown product are dropped', count($items) === 2 && $items[0]['product_id'] === 900101 && $items[1]['product_id'] === 900102);
$contents = pack_contents($db->query('SELECT * FROM eshop_products WHERE product_id=900110')->fetch_assoc());
pk_check('the contents count the bottles and price them one by one', $contents['bottles'] === 2 && abs($contents['retail_usd'] - 60.0) < 0.001 && $contents['names'] === ['PACKTEST Bottle A', 'PACKTEST Bottle B']);
pk_check('the contents label names the bottles', pack_contents_label(['product_id' => 900110]) === 'PACKTEST Bottle A, PACKTEST Bottle B');

/* ---- availability follows the bottles */
$packRow = $db->query('SELECT * FROM eshop_products WHERE product_id=900110')->fetch_assoc();
pk_check('a pack is on sale while every bottle in it is in stock', pack_available($packRow) && pack_stock($packRow) === 3);
pk_check('the catalogue agrees', catalog_product_row_available($packRow));
pk_sql($db, 'UPDATE eshop_products SET qty=0 WHERE product_id=900102');
pack_items(900110, true);
pk_check('one bottle out of stock takes the pack off sale', !pack_available($packRow) && pack_stock($packRow) === 0 && !catalog_product_row_available($packRow));
pk_sql($db, 'UPDATE eshop_products SET qty=3 WHERE product_id=900102');
pack_items(900110, true);
$emptyRow = $db->query('SELECT * FROM eshop_products WHERE product_id=900111')->fetch_assoc();
pk_check('a pack with no contents and no stock of its own is not on sale', !pack_available($emptyRow) && !catalog_product_row_available($emptyRow));
pk_sql($db, 'UPDATE eshop_products SET qty=5 WHERE product_id=900111');
$emptyRow = $db->query('SELECT * FROM eshop_products WHERE product_id=900111')->fetch_assoc();
pk_check('a pack with no contents still sells on its own stock count, as before', pack_available($emptyRow) && pack_stock($emptyRow) === 5);

/* ---- stock lines */
pk_check('a sale of two packs and one loose bottle moves three of A and two of B', pack_expand_map([900110 => 2, 900101 => 1]) === [900101 => 3, 900102 => 2]);
pk_check('order lines expand the same way', pack_sale_lines([['product_id' => 900110, 'qty' => 1, 'is_pack' => 1], ['product_id' => 900102, 'qty' => 2]]) === [900101 => 1, 900102 => 3]);
pk_check('a pack with no contents still moves as itself (nothing is silently lost)', pack_expand_map([900111 => 1]) === [900111 => 1]);
pk_check('the three stock paths expand packs', strpos((string)file_get_contents(__DIR__.'/../m/inc/payments.php'), 'pack_expand_map') !== false && strpos((string)file_get_contents(__DIR__.'/../m/inc/operations_control.php'), 'pack_expand_map') !== false && strpos((string)file_get_contents(__DIR__.'/../m/inc/orders.php'), 'pack_expand_map') !== false);

/* ---- the page */
$runner = sys_get_temp_dir().'/packs_render_'.getmypid().'.php';
file_put_contents($runner, '<?php $_GET = json_decode((string)getenv("PK_GET"), true) ?: []; $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = "/m/product.php"; $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; require (string)getenv("PK_SCRIPT");');
putenv('PK_SCRIPT='.dirname(__DIR__).'/m/product.php'); putenv('PK_GET='.json_encode(['id' => 900110]));
$out = []; exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($runner).' 2>&1', $out); $page = implode("\n", $out);
@unlink($runner);
pk_check('the pack page lists what is in it', strpos($page, 'What is in the pack') !== false && strpos($page, 'PACKTEST Bottle A') !== false && strpos($page, 'PACKTEST Bottle B') !== false);
/* a saving is printed only when the pack is cheaper than its bottles loose in one bag (pack_saving(), go-live audit 2026-11-12 #21): this pack costs
   57.00 and two 30.00 bottles cost 57.00 in one bag with Mix & save on, so it claims none */
$packClaims = pack_saving(product(900110)) > 0;
pk_check('the pack page says two bottles, not capsule format, and claims a saving only when the bag would give one', strpos($page, '2 bottles') !== false && strpos($page, 'Capsule format') === false && (strpos($page, 'so you keep') !== false) === $packClaims && strpos($page, 'Bought one by one:') === false);
pk_check('the pack page does not give capsule directions', strpos($page, '2 capsules daily with food') === false);

/* ---- the picture of a pack shows every bottle in it (owner, 1 December 2026: "premium pack is 6 bottles but it is showing 3") */
$packRow = product(900110); $artFiles = pack_art_files($packRow); $artUrl = pack_art_url($packRow);
pk_check('a pack picture is made from the photo of each bottle in the pack, in order', count($artFiles) === 2 && basename($artFiles[0]) === 'packtest-a.jpg' && basename($artFiles[1]) === 'packtest-b.jpg');
pk_check('the pack photo is that picture, not the supplied three-bottle group photo', (bool)preg_match('~^/m/pack-art\.php\?id=900110&v=[a-f0-9]{12}$~', $artUrl) && pphoto($packRow) === $artUrl);
pk_sql($db, 'UPDATE m_pack_items SET qty=3 WHERE pack_product_id=900110 AND product_id=900101'); pack_items(900110, true);
$more = pack_art_files(product(900110));
pk_check('three of one bottle in a pack are three bottles in its picture, and the picture address changes with the contents', count($more) === 4 && pack_art_url(product(900110)) !== $artUrl);
pk_sql($db, 'UPDATE m_pack_items SET qty=1 WHERE pack_product_id=900110 AND product_id=900101'); pack_items(900110, true);
pk_check('a pack with no contents has no drawn picture and keeps the fallback', pack_art_files($emptyRow) === [] && pack_art_url($emptyRow) === '');
$artRunner = sys_get_temp_dir().'/packs_art_'.getmypid().'.php';
file_put_contents($artRunner, '<?php $_GET = ["id" => 900110]; $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; require (string)getenv("PK_SCRIPT");');
putenv('PK_SCRIPT='.dirname(__DIR__).'/m/pack-art.php');
$jpeg = (string)shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($artRunner).' 2>/dev/null'); @unlink($artRunner);
$drawn = $jpeg !== '' ? @imagecreatefromstring($jpeg) : false;
$ink = static function ($im, int $x, int $y): bool { $c = imagecolorat($im, $x, $y); return ((($c >> 16) & 255) + (($c >> 8) & 255) + ($c & 255)) < 600; };
pk_check('m/pack-art.php answers with a square JPEG that holds both bottles side by side', $drawn !== false && imagesx($drawn) === 1000 && imagesy($drawn) === 1000 && $ink($drawn, 270, 500) && $ink($drawn, 730, 500) && !$ink($drawn, 500, 500));
/* the smaller copies for a shop card or the bag (&w=, PACK_ART_WIDTHS); any other width is the full picture */
$artAt = static function (string $w): array {
    $runner = sys_get_temp_dir().'/packs_art_w_'.getmypid().'.php';
    file_put_contents($runner, '<?php $_GET = ["id" => 900110, "w" => '.var_export($w, true).']; $_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REMOTE_ADDR"] = "198.51.100.10"; require (string)getenv("PK_SCRIPT");');
    $bytes = (string)shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($runner).' 2>/dev/null'); @unlink($runner);
    $im = $bytes !== '' ? @imagecreatefromstring($bytes) : false;
    return $im ? [imagesx($im), imagesy($im)] : [0, 0];
};
pk_check('m/pack-art.php draws a 320 px copy for &w=320 and a 160 px copy for &w=160', $artAt('320') === [320, 320] && $artAt('160') === [160, 160]);
pk_check('m/pack-art.php answers an unknown width with the full 1000 px picture (never a size it was not asked to keep)', $artAt('999') === [1000, 1000] && $artAt('4000') === [1000, 1000]);

/* ---- clean up */
pk_sql($db, 'DELETE FROM m_pack_items WHERE pack_product_id IN (900110,900111)');
if ($db->query("SHOW TABLES LIKE 'm_catalog_publications'")->num_rows > 0) pk_sql($db, 'DELETE FROM m_catalog_publications WHERE product_id IN (900101,900102,900110,900111)');
pk_sql($db, 'DELETE FROM eshop_products WHERE product_id IN (900101,900102,900110,900111)');
@unlink($photoDir.'/packtest-a.jpg'); @unlink($photoDir.'/packtest-b.jpg');
echo $failures === 0 ? "\nPACKS PASS\n" : "\nPACKS FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
