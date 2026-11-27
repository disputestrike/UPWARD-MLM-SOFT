<?php
declare(strict_types=1);

/*
 * Development only: give the demo bottles their real product descriptions.
 *
 * On a real database the product text is written by three migrations (028 product copy, 033 launch copy, 034 label
 * truth), each of which only replaces text it recognises as an earlier version. A demo database made by
 * tools/dev_seed.php carries a one-line placeholder ("PressBalance dietary supplement.") those migrations never
 * touch, so the product pages look bare. This runs the same three steps, in order, over the nine bottles of the line
 * and then puts each bottle back on sale with its publication record matching the new text. Idempotent. Run inside
 * the app container:
 *
 *   php tools/dev_seed_copy.php
 */
$appRoot = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $appRoot.'/m/inc/lib.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (function_exists('app_is_production') && app_is_production()) { fwrite(STDERR, "Not for production.\n"); exit(2); }
$db = db();
if (!$db) { fwrite(STDERR, "Database is unavailable.\n"); exit(3); }

/* the helpers a migration file expects from bin/migrate.php */
if (!function_exists('migration_exec')) {
    function migration_ident(string $name): string { if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) throw new InvalidArgumentException('Unsafe SQL identifier.'); return '`'.$name.'`'; }
    function migration_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('Statement failed: '.$db->error); }
    function migration_table_exists(mysqli $db, string $table): bool { $s = $db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1'); $s->bind_param('s', $table); $s->execute(); return (bool)$s->get_result()->fetch_row(); }
    function migration_column_exists(mysqli $db, string $table, string $column): bool { $s = $db->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=? LIMIT 1'); $s->bind_param('ss', $table, $column); $s->execute(); return (bool)$s->get_result()->fetch_row(); }
    function migration_index_exists(mysqli $db, string $table, string $index): bool { $s = $db->prepare('SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=? LIMIT 1'); $s->bind_param('ss', $table, $index); $s->execute(); return (bool)$s->get_result()->fetch_row(); }
    function migration_add_column(mysqli $db, string $table, string $column, string $definition): void { if (!migration_column_exists($db, $table, $column)) migration_exec($db, 'ALTER TABLE '.migration_ident($table).' ADD COLUMN '.migration_ident($column).' '.$definition); }
    function migration_add_index(mysqli $db, string $table, string $index, string $definition): void { if (!migration_index_exists($db, $table, $index)) migration_exec($db, 'ALTER TABLE '.migration_ident($table).' ADD '.$definition); }
}

$skus = array_map(static fn($e) => (string)$e['sku'], product_lineup());
$in = "'".implode("','", array_map([$db, 'real_escape_string'], $skus))."'";
$placeholder = 0;
$res = $db->query("SELECT product_id,product_name,description FROM eshop_products WHERE sku IN ({$in})");
$ids = [];
while ($row = $res->fetch_assoc()) {
    $ids[] = (int)$row['product_id'];
    $text = trim((string)$row['description']);
    /* only a placeholder is replaced: text someone wrote in admin is left as it is */
    if ($text === '' || strlen($text) < 80 || strcasecmp($text, $row['product_name'].' dietary supplement.') === 0) {
        $db->query("UPDATE eshop_products SET description='', status='0' WHERE product_id=".(int)$row['product_id']);
        $placeholder++;
    }
}
if (!$ids) { echo "No bottles of the line are in this database. Run tools/dev_seed_lineup.php first.\n"; exit(0); }
if ($placeholder === 0) { echo "Every bottle already has its description. Nothing to do.\n"; exit(0); }

foreach (['20261010_028_product_copy.php', '20261011_033_launch_copy.php', '20261012_034_label_truth.php'] as $file) {
    $migration = require $appRoot.'/database/migrations/'.$file;
    ($migration['up'])($db);
}

/* back on sale, each publication record matching the row as it now reads */
$done = 0;
foreach ($ids as $id) {
    $db->query("UPDATE eshop_products SET status='1' WHERE product_id=".$id);
    $row = $db->query('SELECT * FROM eshop_products WHERE product_id='.$id)->fetch_assoc();
    if (trim((string)$row['description']) === '') { echo "  no description on file for ".$row['product_name']."\n"; continue; }
    $digest = $db->real_escape_string(catalog_product_digest($row));
    $price = number_format((float)$row['price'], 2, '.', ''); $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
    $db->query("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at)
        VALUES ({$id},'published',{$price},{$points},{$bv},{$qty},'{$digest}','dev-seed-copy',NOW())
        ON DUPLICATE KEY UPDATE publication_status='published',approved_price=VALUES(approved_price),product_sha256=VALUES(product_sha256),retired_by='',retired_at=NULL");
    $done++;
}
echo "Descriptions written for {$done} bottle(s).\n";
