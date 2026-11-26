<?php
declare(strict_types=1);

/*
 * Development only: put every bottle in the lineup on sale in a demo database that lacks some of them. Adds the
 * missing product rows (the six Shandong bottles at $30, the three older bottles at their real prices), publishes
 * them, and sets opening stock to the launch targets. Idempotent. Run inside the app container:
 *
 *   php tools/dev_seed_lineup.php
 */
$appRoot = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $appRoot.'/m/inc/lib.php';
require_once $appRoot.'/m/inc/facts.php';
require_once $appRoot.'/m/inc/stock.php';
require_once $appRoot.'/m/inc/offers.php';
require_once $appRoot.'/m/inc/packs.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (function_exists('app_is_production') && app_is_production()) { fwrite(STDERR, "Not for production.\n"); exit(2); }
$db = db();
if (!$db) { fwrite(STDERR, "Database is unavailable.\n"); exit(3); }
$prices = ['UPW-MAXDETOX-60' => [34.99, 25.19, 15.0], 'UPW-ONFIRE-60' => [49.99, 40.00, 30.0], 'UPW-THRIVE-60' => [49.99, 40.00, 40.0]];
$stockFor = static fn(string $sku): int => 500;   /* 500 of each bottle (owner, 2026-10-17) */
$nextId = 9107; $added = 0; $stocked = 0;
foreach (product_lineup() as $entry) {
    $sku = (string)$entry['sku'];
    $st = $db->prepare('SELECT * FROM eshop_products WHERE sku=? LIMIT 1'); $st->bind_param('s', $sku); $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if (!$row) {   /* demo rows carry demo SKUs; the lineup matches them by name */
        $byName = $db->prepare('SELECT * FROM eshop_products WHERE product_name=? AND is_pack=0 LIMIT 1'); $byName->bind_param('s', $entry['name']); $byName->execute();
        $row = $byName->get_result()->fetch_assoc();
    }
    if (!$row) {
        [$price, $dp, $bv] = $prices[$sku] ?? [30.0, 25.0, 25.0];
        $f = supplement_facts($sku);
        $desc = $entry['name'].' dietary supplement. '.($f['count'] ?? '').($f && !empty($f['use']) ? ' '.$f['use'] : ' Take as directed on the label.');
        $goal = $GLOBALS['GOAL_LABELS'][$entry['goal']] ?? '';
        while ($db->query("SELECT 1 FROM eshop_products WHERE product_id={$nextId}")->fetch_row()) $nextId++;
        $qty = $stockFor($sku);
        $ins = $db->prepare("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,image,description,category,status,sku,is_pack,pack_pv,product_type) VALUES (?,?,?,?,?,?,?,'',?,?,'1',?,0,0,0)");
        $ins->bind_param('isddddisss', $nextId, $entry['name'], $price, $dp, $bv, $bv, $qty, $desc, $goal, $sku);
        if (!$ins->execute()) { fwrite(STDERR, "insert failed for {$sku}: ".$db->error."\n"); exit(4); }
        $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$nextId}")->fetch_assoc();
        $added++;
    } else {
        $target = $stockFor($sku); $delta = $target - (int)$row['qty'];
        if ($delta !== 0) { stock_movement_record_tx($db, (int)$row['product_id'], $delta, 'Opening stock set to '.$target.' (owner instruction)', 'dev-seed', 'seed:'.$sku); $row['qty'] = $target; $stocked++; }
        if ((string)$row['status'] !== '1') { $db->query("UPDATE eshop_products SET status='1' WHERE product_id=".(int)$row['product_id']); $row['status'] = '1'; }
    }
    $pid = (int)$row['product_id'];
    $pub = $db->query("SELECT publication_status FROM m_catalog_publications WHERE product_id={$pid}")->fetch_assoc();
    if (!$pub || $pub['publication_status'] !== 'published') {
        $db->query("DELETE FROM m_catalog_publications WHERE product_id={$pid}");
        $digest = catalog_product_digest($row);
        $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $qty = (int)$row['qty'];
        $p = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'demo:seed',NOW())");
        $p->bind_param('idddis', $pid, $price, $points, $bv, $qty, $digest); $p->execute();
    }
}
if (function_exists('catalog_publications')) catalog_publications(true);
/* the demo packs: which bottles, and the price the routine tiers would give those bottles bought together */
$packContents = ['Starter Pack' => ['CardioFlow' => 1, 'PressBalance' => 1], 'Standard Pack' => ['PressBalance' => 1, 'GlucoseMax' => 1, 'CardioFlow' => 1, 'CellifeIQ' => 1],
    'Premium Pack' => ['PressBalance' => 1, 'GlucoseMax' => 1, 'CardioFlow' => 1, 'CellifeIQ' => 1, 'UroBalance' => 1, 'PrimeMax' => 1]];
$packsDone = 0;
if (function_exists('pack_items_table_exists') && pack_items_table_exists()) {
    foreach ($packContents as $packName => $bottles) {
        $pr = $db->prepare('SELECT * FROM eshop_products WHERE product_name=? AND is_pack=1 LIMIT 1'); $pr->bind_param('s', $packName); $pr->execute();
        $packRow = $pr->get_result()->fetch_assoc(); if (!$packRow) continue;
        $items = []; $retail = 0.0; $dp = 0.0; $pv = 0.0; $count = 0;
        foreach ($bottles as $bottleName => $qty) {
            $br = $db->prepare('SELECT product_id,price,dp,points FROM eshop_products WHERE product_name=? AND is_pack=0 LIMIT 1'); $br->bind_param('s', $bottleName); $br->execute();
            $b = $br->get_result()->fetch_assoc(); if (!$b) continue;
            $items[(int)$b['product_id']] = $qty; $retail += (float)$b['price'] * $qty; $dp += (float)$b['dp'] * $qty; $pv += (float)$b['points'] * $qty; $count += $qty;
        }
        if (!$items) continue;
        pack_items_save($db, (int)$packRow['product_id'], $items);
        $pct = function_exists('routine_pct') ? (float)routine_pct($count) : 0.0;
        $price = round($retail * (1 - $pct / 100), 2); $zero = 0;
        $pid = (int)$packRow['product_id'];
        $cols = []; $cr = $db->query('SHOW COLUMNS FROM eshop_products'); while ($cr && ($c = $cr->fetch_assoc())) $cols[$c['Field']] = true;
        $set = ['price' => [$price, 'd'], 'dp' => [$dp, 'd'], 'points' => [$pv, 'd'], 'bv' => [$pv, 'd'], 'pack_pv' => [$pv, 'd'], 'qty' => [$zero, 'i']];
        if (isset($cols['rp'])) $set['rp'] = [$price, 'd']; if (isset($cols['wholesale_price'])) $set['wholesale_price'] = [$dp, 'd'];
        $desc = $packName.': '.$count.' bottles of the line in one order, '.implode(', ', array_keys($bottles)).'.'; $set['description'] = [$desc, 's'];
        $up = $db->prepare('UPDATE eshop_products SET '.implode(', ', array_map(static fn($k) => "`{$k}`=?", array_keys($set))).", status='1' WHERE product_id=?");
        $types = implode('', array_column($set, 1)).'i'; $params = array_column($set, 0); $params[] = $pid;
        $up->bind_param($types, ...$params);
        if (!$up->execute()) { fwrite(STDERR, "pack update failed: ".$db->error."\n"); exit(5); }
        $row = $db->query("SELECT * FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();
        $db->query("DELETE FROM m_catalog_publications WHERE product_id={$pid}");
        $digest = catalog_product_digest($row); $p1 = (float)$row['price']; $p2 = (float)$row['points']; $p3 = (float)$row['bv']; $q1 = (int)$row['qty'];
        $pub = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,'demo:seed',NOW())");
        $pub->bind_param('idddis', $pid, $p1, $p2, $p3, $q1, $digest); $pub->execute();
        $packsDone++;
    }
    if (function_exists('catalog_publications')) catalog_publications(true);
}
echo "lineup: added {$added}, restocked {$stocked}, packs {$packsDone}\n";
