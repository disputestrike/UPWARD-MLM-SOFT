<?php
declare(strict_types=1);

/*
 * The three launch packs (migration 20261203_059) against a real MySQL: what it creates from the six bottles, that it
 * leaves a catalogue with a pack of its own alone, and that it creates nothing while a bottle is missing. Everything
 * runs inside one transaction that is rolled back, so the catalogue other tests use is not touched.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/packs.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function lp_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function lp_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function lp_scalar(mysqli $db, string $sql) { $r = $db->query($sql); return $r ? ($r->fetch_row()[0] ?? null) : null; }
if (!function_exists('migration_table_exists')) {
    function migration_table_exists(mysqli $db, string $table): bool { $q = $db->query("SHOW TABLES LIKE '".$db->real_escape_string($table)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_column_exists')) {
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $q = $db->query("SHOW COLUMNS FROM `".$db->real_escape_string($table)."` LIKE '".$db->real_escape_string($column)."'"); return $q && $q->num_rows > 0; }
}
if (!function_exists('migration_exec')) {
    function migration_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('Migration statement failed: '.$db->error); }
}

/* the catalogue as the other tests build it (a hand-numbered product table), with every column the migration reads */
lp_sql($db, "CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY, product_name VARCHAR(190) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL DEFAULT 0, dp DECIMAL(10,2) NOT NULL DEFAULT 0, points DECIMAL(12,4) NOT NULL DEFAULT 0, bv DECIMAL(12,4) NOT NULL DEFAULT 0, qty INT NOT NULL DEFAULT 0, image VARCHAR(255) NOT NULL DEFAULT '', description TEXT NULL, category VARCHAR(80) NOT NULL DEFAULT '', status VARCHAR(4) NOT NULL DEFAULT '1', sku VARCHAR(80) NOT NULL DEFAULT '', is_pack TINYINT NOT NULL DEFAULT 0, pack_pv DECIMAL(12,4) NOT NULL DEFAULT 0, product_type TINYINT NOT NULL DEFAULT 0)");
$cols = []; $r = $db->query('SHOW COLUMNS FROM eshop_products'); while ($r && ($c = $r->fetch_assoc())) $cols[$c['Field']] = true;
foreach (['dp' => 'DECIMAL(10,2) NOT NULL DEFAULT 0', 'is_pack' => 'TINYINT NOT NULL DEFAULT 0', 'pack_pv' => 'DECIMAL(12,4) NOT NULL DEFAULT 0', 'product_type' => 'TINYINT NOT NULL DEFAULT 0', 'sku' => "VARCHAR(80) NOT NULL DEFAULT ''"] as $col => $def) if (!isset($cols[$col])) lp_sql($db, "ALTER TABLE eshop_products ADD COLUMN {$col} {$def}");
lp_check('m_pack_items exists (migration 040)', pack_items_table_exists());

$migration = require __DIR__.'/../database/migrations/20261203_059_launch_packs.php';
$six = ['UPW-CELLIFEIQ-60' => 'CellifeIQ', 'UPW-CARDIOFLOW-60' => 'CardioFlow', 'UPW-PRESSBALANCE-60' => 'PressBalance', 'UPW-GLUCOSEMAX-60' => 'GlucoseMax', 'UPW-PRIMEMAX-60' => 'PrimeMax', 'UPW-UROBALANCE-60' => 'UroBalance'];
$packsNow = static fn(): int => (int)lp_scalar($db, "SELECT COUNT(*) FROM eshop_products WHERE sku LIKE 'UPW-PACK-%'");

$db->begin_transaction();
try {
    /* a clean stage inside the transaction: no pack of any kind, and the six bottles under their real SKUs */
    lp_sql($db, 'DELETE FROM m_pack_items');
    lp_sql($db, 'UPDATE eshop_products SET is_pack=0 WHERE is_pack=1');
    lp_sql($db, "UPDATE eshop_products SET sku=CONCAT('LPT-OLD-',product_id) WHERE sku IN ('".implode("','", array_keys($six))."') OR sku LIKE 'UPW-PACK-%'");
    $id = 9700100;
    foreach ($six as $sku => $name) {
        $id++;
        lp_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES ({$id},'{$name}',39.99,25.00,25,25,500,'bottle.jpg','A bottle','9','1','{$sku}',0,0,0)");
    }

    /* 1. a bottle is missing: nothing is created */
    lp_sql($db, "UPDATE eshop_products SET sku='LPT-HIDDEN' WHERE sku='UPW-UROBALANCE-60'");
    $migration['up']($db);
    lp_check('with one of the six bottles missing, no pack is created', $packsNow() === 0);
    lp_sql($db, "UPDATE eshop_products SET sku='UPW-UROBALANCE-60' WHERE sku='LPT-HIDDEN'");

    /* 2. the six bottles are there: three packs */
    $migration['up']($db);
    $rows = [];
    $res = $db->query("SELECT * FROM eshop_products WHERE sku LIKE 'UPW-PACK-%' ORDER BY pack_pv");
    while ($res && ($row = $res->fetch_assoc())) $rows[(string)$row['sku']] = $row;
    lp_check('the three launch packs are created', array_keys($rows) === ['UPW-PACK-STARTER', 'UPW-PACK-STANDARD', 'UPW-PACK-PREMIUM'], implode(',', array_keys($rows)));
    $shape = true; $detail = '';
    foreach (['UPW-PACK-STARTER' => ['Starter Pack', 2, 50.0], 'UPW-PACK-STANDARD' => ['Standard Pack', 4, 100.0], 'UPW-PACK-PREMIUM' => ['Premium Pack', 6, 150.0]] as $sku => [$name, $bottles, $pv]) {
        $row = $rows[$sku] ?? null;
        if (!$row) { $shape = false; continue; }
        $items = (int)lp_scalar($db, 'SELECT COUNT(*) FROM m_pack_items WHERE pack_product_id='.(int)$row['product_id']);
        $ok = $row['product_name'] === $name && (int)$row['is_pack'] === 1 && (int)$row['product_type'] === 1 && abs((float)$row['pack_pv'] - $pv) < 0.001 && abs((float)$row['bv'] - $pv) < 0.001
            && abs((float)$row['price'] - 39.99 * $bottles) < 0.011 && abs((float)$row['dp'] - 25.0 * $bottles) < 0.011 && (string)$row['status'] === '0' && (string)$row['image'] === '' && $items === $bottles;
        if (!$ok) { $shape = false; $detail .= $sku.': '.json_encode([$row['product_name'], $row['is_pack'], $row['product_type'], $row['pack_pv'], $row['price'], $row['dp'], $row['status'], $row['image'], $items]).' '; }
    }
    lp_check('each pack is a draft activation pack with its PV, its bottles, the bottles\' prices added up and no photo of its own', $shape, $detail);
    $starter = $rows['UPW-PACK-STARTER'] ?? ['product_id' => 0];
    $names = [];
    $res = $db->query('SELECT p.product_name FROM m_pack_items i JOIN eshop_products p ON p.product_id=i.product_id WHERE i.pack_product_id='.(int)$starter['product_id'].' ORDER BY i.id');
    while ($res && ($n = $res->fetch_row())) $names[] = (string)$n[0];
    lp_check('the Starter Pack holds CardioFlow and PressBalance', $names === ['CardioFlow', 'PressBalance'], implode(',', $names));
    lp_check('a pack says in words what it holds', strpos((string)($rows['UPW-PACK-PREMIUM']['description'] ?? ''), 'Six bottles in one order') === 0 && strpos((string)$rows['UPW-PACK-PREMIUM']['description'], 'PrimeMax') !== false);
    $country = country_get('US');
    if ($country && isset($rows['UPW-PACK-STARTER'])) {
        pack_items((int)$rows['UPW-PACK-STARTER']['product_id'], true);
        $member = price_unit($rows['UPW-PACK-STARTER'], 'member_placed', $country);
        lp_check('the pack is priced from its bottles: the member price is the two member prices added up, and the points are the pack PV', abs((float)$member['local'] - 50.0) < 0.011 && abs((float)$member['bv'] - 50.0) < 0.001, json_encode([$member['local'], $member['bv']]));
    }

    /* 3. run again, and with a pack someone made: nothing more is created */
    $migration['up']($db);
    lp_check('running it again creates nothing more', $packsNow() === 3 && (int)lp_scalar($db, 'SELECT COUNT(*) FROM m_pack_items') === 12);
    lp_sql($db, "DELETE i FROM m_pack_items i JOIN eshop_products p ON p.product_id=i.pack_product_id WHERE p.sku LIKE 'UPW-PACK-%'");
    lp_sql($db, "DELETE FROM eshop_products WHERE sku LIKE 'UPW-PACK-%'");
    lp_sql($db, "INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (9700199,'Owner Pack',60,50,50,50,0,'','Their own pack','9','1','OWNER-PACK',1,50,1)");
    $migration['up']($db);
    lp_check('a catalogue that already has a pack of its own is left alone', $packsNow() === 0);
} finally {
    $db->rollback();
}
lp_check('nothing the test made is left behind', (int)lp_scalar($db, "SELECT COUNT(*) FROM eshop_products WHERE product_id BETWEEN 9700100 AND 9700199") === 0);

$prepare = (string)file_get_contents(__DIR__.'/../bin/launch-prepare.php').(string)file_get_contents(__DIR__.'/../m/inc/packs.php');   /* packs_publish_once() */
lp_check('the deploy step publishes the launch packs once their bottles are on sale, and only once', strpos($prepare, 'packs_publish_once($db, static fn') !== false && strpos($prepare, "sku LIKE 'UPW-PACK-%'") !== false && strpos($prepare, 'catalog_product_row_available($it[\'row\'])') !== false && strpos($prepare, "'launch.published.'.strtolower(str_replace('-', '_', (string)\$row['sku']))") !== false);

echo $failures === 0 ? "\nLAUNCH PACKS PASS\n" : "\nLAUNCH PACKS FAIL ({$failures})\n";
exit($failures === 0 ? 0 : 1);
