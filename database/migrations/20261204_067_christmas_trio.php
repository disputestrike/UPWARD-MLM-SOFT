<?php
declare(strict_types=1);

/*
 * The Christmas Trio (owner, 4 December 2026: "do a Christmas deal ... bundle some products ... one bundle or so").
 *
 *   Christmas Trio   CellifeIQ + GlucoseMax + CardioFlow   25% off each bottle's retail price   until 25 December 2026,
 *                                                                                                  11:59 PM US Central
 *
 * It is a retail bundle (product type 3; product_is_bundle() in m/inc/pricing.php): a pack for its price, picture and
 * stock, with none of the Brand Partner pack rules. It never enrolls anyone, carries no pack PV, earns no Fast Start, is
 * not limited to one per person, and takes no promo code or friend discount. Its price is worked out from its bottles in
 * each country (pack_derived_unit() in m/inc/packs.php): 25% off each bottle's retail price there, or the Mix & save level
 * if that is ever more. Member prices are unchanged. The offer lives in the setting bundle.<id> and the bundle is off sale
 * outside its dates (bundle_offer()). Everything, the percent and the dates included, can be changed in Admin > Products.
 *
 * Only the six bottles of the new design are used, so the bundle's picture never shows an old label. The row is added as
 * a draft; bin/launch-prepare.php publishes it with the same approvals a bottle needs, once its bottles are on sale.
 *
 * It does nothing when the bundle already exists, when one of its bottles is missing or has no price, or when the tables
 * are not there. Safe to run again.
 */

return [
    'version' => '20261204_067',
    'description' => 'the Christmas Trio: CellifeIQ, GlucoseMax and CardioFlow at 25% off each bottle until 25 December, a retail bundle',
    'up' => static function (mysqli $db): void {
        foreach (['eshop_products', 'm_pack_items', 'm_settings'] as $table) if (!migration_table_exists($db, $table)) return;
        foreach (['sku', 'is_pack', 'pack_pv', 'dp', 'bv', 'points', 'qty', 'status', 'description', 'product_type'] as $column) {
            if (!migration_column_exists($db, 'eshop_products', $column)) return;
        }
        $sku = 'UPW-BUNDLE-CHRISTMAS';
        $exists = $db->query("SELECT COUNT(*) FROM eshop_products WHERE sku='".$db->real_escape_string($sku)."'");
        if (!$exists) throw new RuntimeException('the bundle could not be looked up: '.$db->error);
        if ((int)$exists->fetch_row()[0] > 0) return;

        $skus = ['UPW-CELLIFEIQ-60', 'UPW-GLUCOSEMAX-60', 'UPW-CARDIOFLOW-60'];
        $bottles = [];
        $res = $db->query("SELECT * FROM eshop_products WHERE is_pack=0 AND sku IN ('".implode("','", $skus)."') ORDER BY product_id");
        if (!$res) throw new RuntimeException('bottles could not be read: '.$db->error);
        while ($row = $res->fetch_assoc()) if (!isset($bottles[(string)$row['sku']])) $bottles[(string)$row['sku']] = $row;
        foreach ($skus as $one) {
            if (!isset($bottles[$one]) || (float)$bottles[$one]['price'] <= 0 || (float)$bottles[$one]['dp'] <= 0) return;   /* the line is not complete yet: nothing is created */
        }

        $columns = [];
        $res = $db->query('SHOW COLUMNS FROM eshop_products');
        if (!$res) throw new RuntimeException('product columns could not be read: '.$db->error);
        while ($c = $res->fetch_assoc()) $columns[(string)$c['Field']] = (string)$c['Extra'];
        $selfNumbered = isset($columns['product_id']) && stripos($columns['product_id'], 'auto_increment') !== false;
        $nextId = 0;
        if (!$selfNumbered) { $max = $db->query('SELECT COALESCE(MAX(product_id),0) FROM eshop_products'); if (!$max) throw new RuntimeException('product ids could not be read: '.$db->error); $nextId = (int)$max->fetch_row()[0]; }
        $now = date('Y-m-d H:i:s');

        $price = 0.0; $member = 0.0; $points = 0.0; $bv = 0.0;
        foreach ($skus as $one) { $price += (float)$bottles[$one]['price']; $member += (float)$bottles[$one]['dp']; $points += (float)$bottles[$one]['points']; $bv += (float)$bottles[$one]['bv']; }
        /* the stored figures are only the fallback: a bundle with contents is priced from its bottles */
        $row = $bottles['UPW-CELLIFEIQ-60'];
        foreach ($row as $column => $value) if (stripos((string)$column, 'image') !== false) $row[$column] = '';   /* the picture is drawn from its own bottles */
        $set = [
            'product_name' => 'Christmas Trio', 'price' => (string)round($price, 2), 'rp' => (string)round($price, 2), 'dp' => (string)round($member, 2),
            'wholesale_price' => (string)round($member, 2), 'points' => (string)$points, 'bv' => (string)$bv, 'qty' => '0', 'discount' => '0',
            'description' => "Three bottles for the season, at a Christmas price: CellifeIQ for healthy cells, GlucoseMax for healthy blood sugar and CardioFlow for healthy circulation.\u{2020} Each is the same bottle sold on its own, with its own label.",
            'sku' => $sku, 'product_code' => $sku, 'is_pack' => '1', 'pack_pv' => '0', 'product_type' => '3', 'status' => '0',
            'category' => 'Packs', 'date' => substr($now, 0, 10), 'add_date_time' => $now,
        ];
        foreach ($set as $column => $value) if (array_key_exists($column, $row)) $row[$column] = $value;
        $insert = [];
        foreach ($row as $column => $value) {
            if (!isset($columns[$column]) || $column === 'product_id' || $column === 'last_modify') continue;
            if (preg_match('/auto_increment|VIRTUAL GENERATED|STORED GENERATED/i', $columns[$column])) continue;
            $insert[$column] = $value === null ? null : (string)$value;
        }
        if (!$selfNumbered) $insert = ['product_id' => (string)(++$nextId)] + $insert;
        $stmt = $db->prepare('INSERT INTO eshop_products (`'.implode('`,`', array_keys($insert)).'`) VALUES ('.implode(',', array_fill(0, count($insert), '?')).')');
        if (!$stmt) throw new RuntimeException('the bundle could not be prepared: '.$db->error);
        $values = array_values($insert);
        $stmt->bind_param(str_repeat('s', count($values)), ...$values);
        if (!$stmt->execute()) throw new RuntimeException('the bundle could not be added: '.$stmt->error);
        $bundleId = $selfNumbered ? (int)$stmt->insert_id : $nextId;
        if ($bundleId <= 0) throw new RuntimeException('the bundle was not given an id');

        $addItem = $db->prepare('INSERT INTO m_pack_items (pack_product_id, product_id, qty) VALUES (?,?,1)');
        if (!$addItem) throw new RuntimeException('bundle contents could not be prepared: '.$db->error);
        foreach ($skus as $one) {
            $bottleId = (int)$bottles[$one]['product_id'];
            $addItem->bind_param('ii', $bundleId, $bottleId);
            if (!$addItem->execute()) throw new RuntimeException('bundle contents could not be saved');
        }

        /* the offer: 25% off each bottle, from now until Christmas Day 11:59 PM US Central */
        $key = 'bundle.'.$bundleId;
        $offer = json_encode(['percent' => 25, 'starts_at' => '2026-12-04 00:00:00', 'ends_at' => '2026-12-25 23:59:59', 'zone' => 'America/Chicago'], JSON_UNESCAPED_SLASHES);
        $by = 'migration:067';
        $put = $db->prepare('INSERT IGNORE INTO m_settings (setting_key,value_json,updated_by) VALUES (?,?,?)');
        if (!$put) throw new RuntimeException('the bundle offer could not be prepared: '.$db->error);
        $put->bind_param('sss', $key, $offer, $by);
        if (!$put->execute()) throw new RuntimeException('the bundle offer could not be saved');
    },
];
