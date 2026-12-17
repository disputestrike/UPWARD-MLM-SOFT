<?php
declare(strict_types=1);

/*
 * Launch setup, run after the migrations on every deploy (railway.json) and safe to run by hand.
 * Each step runs once per product and then leaves the product alone, so later changes made in the admin stay:
 *   1. Opening stock: every bottle in the line starts at 500 units (owner, 2026-10-17: "500 bottles of each"; this
 *      replaces the earlier 100 for MaxDetox, Thrive and OnFire, and the new marker applies it once more to a database
 *      that ran the old step); a ledger entry records each change.
 *   2. Publish: every Upward product that has a price, a member price, PV, stock, label text and the product,
 *      claims, pricing and fulfilment approvals is published, so the shop shows the line without anyone pressing
 *      Publish. A product the owner later retires is not published again.
 *   3. Packs: the three launch packs (migration 059) and the Christmas Trio bundle (migration 067) are published the
 *      same way, once every bottle in a pack is on sale. A pack keeps no stock of its own.
 * Nothing here ever fails a deploy: problems are printed and the script exits 0.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = is_file(__DIR__.'/../m/inc/lib.php') ? (string)realpath(__DIR__.'/..') : '/var/www/html';
if (!is_file($root.'/m/inc/lib.php')) { echo "launch-prepare: application code not found, skipped\n"; exit(0); }
putenv('LAUNCH_PREPARE=1');
try {
    require_once $root.'/m/inc/lib.php';
    require_once $root.'/m/inc/stock.php';
    $GLOBALS['upward_catalog_everything'] = true;   /* every country's packs (inc/plan_shop.php) */
    $db = db();
    if (!$db) { echo "launch-prepare: no database, skipped\n"; exit(0); }
    $has = $db->query("SHOW TABLES LIKE 'eshop_products'");
    if (!$has || $has->num_rows === 0) { echo "launch-prepare: no catalog yet, skipped\n"; exit(0); }

    $stockTargets = [];   /* every bottle 500 (owner, 2026-10-17) */
    $evidence = ['PRODUCT_APPROVAL_REF', 'CLAIMS_APPROVAL_REF', 'PRICING_APPROVAL_REF', 'FULFILLMENT_APPROVAL_REF'];
    $published = 0; $stocked = 0; $waiting = [];
    foreach (product_lineup() as $entry) {
        $sku = (string)$entry['sku'];
        $st = $db->prepare('SELECT * FROM eshop_products WHERE sku=? LIMIT 1');
        $st->bind_param('s', $sku); $st->execute();
        $row = $st->get_result()->fetch_assoc();
        if (!$row) { $waiting[] = $entry['name'].' (not in the catalog)'; continue; }
        $pid = (int)$row['product_id'];

        $slug = strtolower(str_replace('-', '_', $sku));
        $stockTarget = $stockTargets[$sku] ?? 500;
        $stockKey = 'launch.stock.all500.'.$slug;   /* a marker never used before: the 500-of-each instruction (2026-10-17) runs once on every database, including one that ran the 100-unit step of 2026-10-13 */
        if (setting($stockKey, '') !== '1') {
            $delta = $stockTarget - (int)$row['qty'];
            /* the stock change and its "done once" marker commit together, so a later run can never repeat the change */
            $db->begin_transaction();
            try {
                if ($delta !== 0) stock_movement_record_tx($db, $pid, $delta, 'Opening stock set to '.$stockTarget.' for launch (owner instruction)', 'launch-setup', 'launch:'.$sku);
                setting_save($db, $stockKey, '1', 'launch-setup', 'Opening stock '.$stockTarget);
                $db->commit();
            } catch (Throwable $e) { $db->rollback(); throw $e; }
            $stocked++;
            $row['qty'] = $stockTarget;
        }

        $pubKey = 'launch.published.'.$slug;
        if (setting($pubKey, '') === '1') continue;
        $pq = $db->prepare("SELECT publication_status FROM m_catalog_publications WHERE product_id=? LIMIT 1");
        $pq->bind_param('i', $pid); $pq->execute();
        $current = (string)($pq->get_result()->fetch_assoc()['publication_status'] ?? '');
        if ($current === 'published') { setting_save($db, $pubKey, '1', 'launch-setup', 'Already published'); continue; }
        $missing = [];
        foreach ($evidence as $ref) if (ops_ref($ref) === '') $missing[] = $ref;
        if ((float)$row['price'] <= 0) $missing[] = 'price';
        if (array_key_exists('dp', $row) && (float)$row['dp'] <= 0) $missing[] = 'member price';
        if ((float)$row['bv'] <= 0) $missing[] = 'BV';
        if ((int)$row['qty'] <= 0) $missing[] = 'stock';
        if (trim((string)($row['description'] ?? '')) === '') $missing[] = 'label text';
        if ($missing) { $waiting[] = $entry['name'].' (needs '.implode(', ', $missing).')'; continue; }

        $row['status'] = '1';
        $digest = catalog_product_digest($row);
        $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $stock = (int)$row['qty']; $op = 'launch-setup';
        $db->begin_transaction();
        try {
            $on = $db->prepare("UPDATE eshop_products SET status='1' WHERE product_id=?"); $on->bind_param('i', $pid); $on->execute();
            $pub = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE publication_status='published',approved_price=VALUES(approved_price),approved_points=VALUES(approved_points),approved_bv=VALUES(approved_bv),approved_stock=VALUES(approved_stock),product_sha256=VALUES(product_sha256),published_by=VALUES(published_by),published_at=NOW(),retired_by='',retired_at=NULL");
            $pub->bind_param('idddiss', $pid, $price, $points, $bv, $stock, $digest, $op); $pub->execute();
            setting_save($db, $pubKey, '1', 'launch-setup', 'Published at launch');   /* marker in the same transaction */
            $db->commit();
        } catch (Throwable $e) { $db->rollback(); throw $e; }
        $published++;
    }
    /* 3. The launch packs (migration 059: Starter, Standard and Premium). A pack is published once every bottle in it
          is on sale, with the same approvals a bottle needs. It keeps no stock of its own: it sells from its bottles
          (pack_available() in m/inc/packs.php). Like the bottles, each pack is published once and then left alone. */
    if (function_exists('pack_items') && function_exists('catalog_product_row_available')) {
        catalog_publications(true);   /* the bottles published a moment ago count */
        $packRows = $db->query("SELECT * FROM eshop_products WHERE is_pack=1 AND (sku LIKE 'UPW-PACK-%' OR sku='UPW-BUNDLE-CHRISTMAS') ORDER BY product_id");   /* the Christmas Trio of migration 067 only: a bundle added in the admin is published there, by a person (review 2026-12-04) */
        while ($packRows && ($row = $packRows->fetch_assoc())) {
            $pid = (int)$row['product_id'];
            $pubKey = 'launch.published.'.strtolower(str_replace('-', '_', (string)$row['sku']));
            if (setting($pubKey, '') === '1') continue;
            $pq = $db->prepare("SELECT publication_status FROM m_catalog_publications WHERE product_id=? LIMIT 1");
            $pq->bind_param('i', $pid); $pq->execute();
            $current = (string)($pq->get_result()->fetch_assoc()['publication_status'] ?? '');
            if ($current === 'published') { setting_save($db, $pubKey, '1', 'launch-setup', 'Already published'); continue; }
            if ($current !== '') continue;   /* someone has already decided about this pack in the admin (retired, draft): leave it */
            $missing = [];
            foreach ($evidence as $ref) if (ops_ref($ref) === '') $missing[] = $ref;
            if ((float)$row['price'] <= 0) $missing[] = 'price';
            if ((float)$row['dp'] <= 0) $missing[] = 'member price';
            if ((float)$row['bv'] <= 0) $missing[] = 'BV';
            if (trim((string)($row['description'] ?? '')) === '') $missing[] = 'label text';
            $items = pack_items($pid, true);
            if (!$items) $missing[] = 'its bottles';
            foreach ($items as $it) if (!catalog_product_row_available($it['row'])) $missing[] = (string)$it['row']['product_name'].' on sale';
            if ($missing) { $waiting[] = (string)$row['product_name'].' (needs '.implode(', ', $missing).')'; continue; }

            $row['status'] = '1';
            $digest = catalog_product_digest($row);
            $price = (float)$row['price']; $points = (float)$row['points']; $bv = (float)$row['bv']; $stock = (int)$row['qty']; $op = 'launch-setup';
            $db->begin_transaction();
            try {
                $on = $db->prepare("UPDATE eshop_products SET status='1' WHERE product_id=?"); $on->bind_param('i', $pid); $on->execute();
                $pub = $db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE publication_status='published',approved_price=VALUES(approved_price),approved_points=VALUES(approved_points),approved_bv=VALUES(approved_bv),approved_stock=VALUES(approved_stock),product_sha256=VALUES(product_sha256),published_by=VALUES(published_by),published_at=NOW(),retired_by='',retired_at=NULL");
                $pub->bind_param('idddiss', $pid, $price, $points, $bv, $stock, $digest, $op); $pub->execute();
                setting_save($db, $pubKey, '1', 'launch-setup', 'Published at launch');
                $db->commit();
            } catch (Throwable $e) { $db->rollback(); throw $e; }
            $published++;
        }
    }
    echo "launch-prepare: stocked {$stocked}, published {$published}".($waiting ? '; waiting: '.implode('; ', $waiting) : '')."\n";
} catch (Throwable $e) {
    echo 'launch-prepare: stopped without finishing ('.get_class($e).': '.$e->getMessage().")\n";
}
exit(0);
