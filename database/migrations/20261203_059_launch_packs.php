<?php
declare(strict_types=1);

/*
 * The three launch packs (owner, 2026-12-02).
 *
 * Joining the Brand Partner program means buying one pack, and the enroll form offers only products marked as packs.
 * A database carried over from the old system holds no pack, so nobody could be enrolled (go-live rehearsal on a copy
 * of the real member data, 2026-12-02: zero packs). This adds the three packs the plan names, with the contents the
 * owner has seen on the demo site:
 *
 *   Starter Pack    50 PV   CardioFlow + PressBalance
 *   Standard Pack  100 PV   PressBalance + GlucoseMax + CardioFlow + CellifeIQ
 *   Premium Pack   150 PV   PressBalance + GlucoseMax + CardioFlow + CellifeIQ + UroBalance + PrimeMax
 *
 * A pack with contents is priced from its bottles (pack_derived_unit() in m/inc/packs.php): retail is the bottles'
 * retail price less the Mix & save level that many bottles reach, and the member price is the bottles' member prices
 * added up, each in the country's own prices. The figures stored on the pack row are only the fallback: the bottles'
 * prices added up. The points on a pack are its pack PV.
 *
 * Each pack is added as a draft. bin/launch-prepare.php, which runs after the migrations on every deploy, publishes it
 * once its bottles are on sale and the approvals are in place, exactly as it publishes the bottles. Everything about
 * a pack can be changed afterwards in Admin > Products.
 *
 * It does nothing when any pack already exists (someone has made their own), when one of the six bottles is missing
 * or has no price, or when the tables are not there. Safe to run again.
 */

return [
    'version' => '20261203_059',
    'description' => 'the three launch packs: Starter (2 bottles, 50 PV), Standard (4, 100 PV), Premium (6, 150 PV)',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'eshop_products') || !migration_table_exists($db, 'm_pack_items')) return;
        foreach (['sku', 'is_pack', 'pack_pv', 'dp', 'bv', 'points', 'qty', 'status', 'description', 'product_type'] as $column) {
            if (!migration_column_exists($db, 'eshop_products', $column)) return;
        }
        $any = $db->query('SELECT COUNT(*) FROM eshop_products WHERE is_pack=1');
        if (!$any) throw new RuntimeException('packs could not be counted: '.$db->error);
        if ((int)$any->fetch_row()[0] > 0) return;

        $packs = [
            'UPW-PACK-STARTER' => ['Starter Pack', 50.0, ['UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60']],
            'UPW-PACK-STANDARD' => ['Standard Pack', 100.0, ['UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-CARDIOFLOW-60', 'UPW-CELLIFEIQ-60']],
            'UPW-PACK-PREMIUM' => ['Premium Pack', 150.0, ['UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-CARDIOFLOW-60', 'UPW-CELLIFEIQ-60', 'UPW-UROBALANCE-60', 'UPW-PRIMEMAX-60']],
        ];
        $needed = $packs['UPW-PACK-PREMIUM'][2];
        $bottles = [];
        $res = $db->query("SELECT * FROM eshop_products WHERE is_pack=0 AND sku IN ('".implode("','", $needed)."') ORDER BY product_id");
        if (!$res) throw new RuntimeException('bottles could not be read: '.$db->error);
        while ($row = $res->fetch_assoc()) if (!isset($bottles[(string)$row['sku']])) $bottles[(string)$row['sku']] = $row;
        foreach ($needed as $sku) {
            if (!isset($bottles[$sku]) || (float)$bottles[$sku]['price'] <= 0 || (float)$bottles[$sku]['dp'] <= 0) return;   /* the line is not complete yet: nothing is created */
        }

        /* the product table carries many columns from the old system that must hold a value. A pack row starts as a
           copy of a bottle's row, then every field that describes the product is replaced. */
        $columns = [];
        $res = $db->query('SHOW COLUMNS FROM eshop_products');
        if (!$res) throw new RuntimeException('product columns could not be read: '.$db->error);
        while ($c = $res->fetch_assoc()) $columns[(string)$c['Field']] = (string)$c['Extra'];
        $template = $bottles['UPW-CELLIFEIQ-60'];
        /* a product table whose id the database does not number itself (a hand-built one) is given the next free id */
        $selfNumbered = isset($columns['product_id']) && stripos($columns['product_id'], 'auto_increment') !== false;
        $nextId = 0;
        if (!$selfNumbered) { $max = $db->query('SELECT COALESCE(MAX(product_id),0) FROM eshop_products'); if (!$max) throw new RuntimeException('product ids could not be read: '.$db->error); $nextId = (int)$max->fetch_row()[0]; }
        $now = date('Y-m-d H:i:s');
        $numberWords = [2 => 'Two', 4 => 'Four', 6 => 'Six'];

        $addItem = $db->prepare('INSERT INTO m_pack_items (pack_product_id, product_id, qty) VALUES (?,?,1)');
        if (!$addItem) throw new RuntimeException('pack contents could not be prepared: '.$db->error);
        foreach ($packs as $packSku => [$name, $packPv, $skus]) {
            $price = 0.0; $member = 0.0; $names = [];
            foreach ($skus as $sku) { $price += (float)$bottles[$sku]['price']; $member += (float)$bottles[$sku]['dp']; $names[] = (string)$bottles[$sku]['product_name']; }
            $last = array_pop($names);
            $description = ($numberWords[count($skus)] ?? count($skus)).' bottles in one order: '.implode(', ', $names).' and '.$last.'.';
            $row = $template;
            foreach ($row as $column => $value) {
                if (stripos((string)$column, 'image') !== false) $row[$column] = '';   /* a pack's picture is drawn from its own bottles (m/pack-art.php) */
            }
            $set = [
                'product_name' => $name, 'price' => (string)round($price, 2), 'rp' => (string)round($price, 2), 'dp' => (string)round($member, 2),
                'wholesale_price' => (string)round($member, 2), 'points' => (string)$packPv, 'bv' => (string)$packPv, 'qty' => '0', 'discount' => '0',
                'description' => $description, 'sku' => $packSku, 'product_code' => $packSku, 'is_pack' => '1', 'pack_pv' => (string)$packPv,
                'product_type' => '1', 'status' => '0', 'date' => substr($now, 0, 10), 'add_date_time' => $now,
            ];
            foreach ($set as $column => $value) if (array_key_exists($column, $row)) $row[$column] = $value;
            $insert = [];
            foreach ($row as $column => $value) {
                if (!isset($columns[$column]) || $column === 'product_id' || $column === 'last_modify') continue;
                if (preg_match('/auto_increment|VIRTUAL GENERATED|STORED GENERATED/i', $columns[$column])) continue;   /* the database fills these itself */
                $insert[$column] = $value === null ? null : (string)$value;
            }
            if (!$selfNumbered) $insert = ['product_id' => (string)(++$nextId)] + $insert;
            $stmt = $db->prepare('INSERT INTO eshop_products (`'.implode('`,`', array_keys($insert)).'`) VALUES ('.implode(',', array_fill(0, count($insert), '?')).')');
            if (!$stmt) throw new RuntimeException('pack could not be prepared: '.$db->error);
            $values = array_values($insert);
            $stmt->bind_param(str_repeat('s', count($values)), ...$values);
            if (!$stmt->execute()) throw new RuntimeException('pack could not be added: '.$name.' ('.$stmt->error.')');
            $packId = $selfNumbered ? (int)$stmt->insert_id : $nextId;
            if ($packId <= 0) throw new RuntimeException('pack was not given an id: '.$name);
            foreach ($skus as $sku) {
                $bottleId = (int)$bottles[$sku]['product_id'];
                $addItem->bind_param('ii', $packId, $bottleId);
                if (!$addItem->execute()) throw new RuntimeException('pack contents could not be saved: '.$name);
            }
        }
    },
];
