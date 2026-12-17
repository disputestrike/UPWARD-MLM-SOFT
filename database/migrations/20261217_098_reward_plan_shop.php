<?php
declare(strict_types=1);

/*
 * The shop of the approved Reward Plan (owner, 2026-12-17): four enrollment packs and the Nigerian prices.
 * Retail countries (the United States) keep every price, pack and offer they have.
 *
 *   Prices in Nigeria   the six launch bottles and MaxDetox: partner $30, customer $36. A price already higher stays;
 *                       nothing is ever lowered (OnFire and Thrive are above both figures and do not change).
 *   Points              every bottle of the line carries 25 (MaxDetox had 15, OnFire 30, Thrive 40). Points are not used
 *                       in retail countries.
 *   Packs               Starter    1 bottle    25 points   CardioFlow                  Nigeria, first pack only   NEW
 *                       Personal   2 bottles   50 points   CardioFlow + PressBalance   Nigeria, first pack only   NEW
 *                       Standard   4 bottles  100 points   unchanged                   every country
 *                       Premium    6 bottles  150 points   unchanged                   every country
 *                       The 2-bottle Starter Pack sold today stays exactly as it is, in retail countries only. It is not
 *                       turned into the 1-bottle Starter: orders already placed ship what the pack held.
 *   Partner discounts   a percent saved earlier for ordering online or for a partner's Smartship becomes 0: the partner
 *                       price is the price. The customer Smartship saving is not touched.
 *
 * Where a pack is sold, and whether it is a first pack only, is the setting pack.<id> (pack_rule() in
 * m/inc/plan_shop.php), editable on the pack in Admin > Products. The new packs are added as drafts; the scheduler
 * (m/cron.d/48-program-packs.php) puts them on sale once the new code is running, because the code it replaces knows
 * nothing of pack.<id> and would sell them in every country. Going back to that code: retire the two packs first.
 *
 * A published product whose record matched its row before this change keeps its place on sale (the record is moved with
 * it, as migration 050 did); drafts and retired products stay as they are. Safe to run again.
 */

return [
    'version' => '20261217_098',
    'description' => 'Reward Plan shop: four packs (1, 2, 4 and 6 bottles), $30 and $36 in Nigeria, 25 points a bottle',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'eshop_products')) return;
        foreach (['sku', 'price', 'dp', 'bv', 'points'] as $column) if (!migration_column_exists($db, 'eshop_products', $column)) return;
        $by = 'reward-plan-2026-12-17';
        $hasAudit = migration_table_exists($db, 'm_settings_audit');
        $audit = static function (string $key, $old, $new, string $reason) use ($db, $hasAudit, $by): void {
            if (!$hasAudit) return;
            $oldJson = $old === null ? null : json_encode($old); $newJson = json_encode($new);
            $stmt = $db->prepare('INSERT INTO m_settings_audit (setting_key,old_value_json,new_value_json,changed_by,reason) VALUES (?,?,?,?,?)');
            if (!$stmt) throw new RuntimeException('price history could not be prepared: '.$db->error);
            $stmt->bind_param('sssss', $key, $oldJson, $newJson, $by, $reason);
            if (!$stmt->execute()) throw new RuntimeException('price history could not be written: '.$stmt->error);
        };

        /* ---------- 25 points on every bottle of the line ---------- */
        /* the same snapshot as catalog_product_digest() in m/inc/lib.php; $withMember=false is its legacy form */
        $digest = static function (array $row, bool $withMember = true): string {
            $s = [
                'product_id' => (int)($row['product_id'] ?? 0), 'product_name' => trim((string)($row['product_name'] ?? '')),
                'price' => number_format((float)($row['price'] ?? 0), 2, '.', ''), 'points' => number_format((float)($row['points'] ?? 0), 4, '.', ''),
                'bv' => number_format((float)($row['bv'] ?? 0), 4, '.', ''),
                'status' => (string)($row['status'] ?? '0'), 'sku' => trim((string)($row['sku'] ?? '')),
                'category' => trim((string)($row['category'] ?? '')), 'description' => (string)($row['description'] ?? ''), 'image' => trim((string)($row['image'] ?? '')),
            ];
            if ($withMember) {
                if (array_key_exists('dp', $row)) $s['dp'] = number_format((float)$row['dp'], 2, '.', '');
                if (array_key_exists('is_pack', $row)) $s['is_pack'] = (string)(int)$row['is_pack'];
                if (array_key_exists('pack_pv', $row)) $s['pack_pv'] = number_format((float)$row['pack_pv'], 4, '.', '');
            }
            return hash('sha256', json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        };
        $hasPublications = migration_table_exists($db, 'm_catalog_publications');
        $line = ['UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-CARDIOFLOW-60', 'UPW-CELLIFEIQ-60', 'UPW-UROBALANCE-60', 'UPW-PRIMEMAX-60', 'UPW-MAXDETOX-60', 'UPW-ONFIRE-60', 'UPW-THRIVE-60'];
        $res = $db->query("SELECT * FROM eshop_products WHERE sku IN ('".implode("','", $line)."') ORDER BY product_id");
        if (!$res) throw new RuntimeException('bottles could not be read: '.$db->error);
        $bottles = $res->fetch_all(MYSQLI_ASSOC);
        foreach ($bottles as $row) {
            if (abs((float)$row['bv'] - 25) < 0.00001 && abs((float)$row['points'] - 25) < 0.00001) continue;
            $id = (int)$row['product_id'];
            $before = [$digest($row), $digest($row, false)];
            migration_exec($db, 'UPDATE eshop_products SET points=25, bv=25 WHERE product_id='.$id);
            $audit('product.'.$id.'.price', ['pv' => (float)$row['points'], 'bv' => (float)$row['bv']], ['pv' => 25.0, 'bv' => 25.0], 'Reward Plan: every bottle carries 25 points');
            if (!$hasPublications) continue;
            $pub = $db->query('SELECT publication_status, product_sha256 FROM m_catalog_publications WHERE product_id='.$id);
            $pub = $pub ? $pub->fetch_assoc() : null;
            if (!$pub) continue;
            $after = $db->query('SELECT * FROM eshop_products WHERE product_id='.$id)->fetch_assoc();
            /* a record that did not match the row before (edited since it was approved) is left for a person */
            $matched = in_array((string)$pub['product_sha256'], $before, true);
            $sha = ($pub['publication_status'] !== 'published' || $matched) ? ", product_sha256='".$db->real_escape_string($digest($after))."'" : '';
            migration_exec($db, 'UPDATE m_catalog_publications SET approved_points=25, approved_bv=25'.$sha.' WHERE product_id='.$id);
        }

        /* ---------- prices in Nigeria: partner $30, customer $36, raised where lower and never lowered ---------- */
        if (migration_table_exists($db, 'm_product_country_prices')) {
            $read = $db->prepare("SELECT retail_usd, member_usd FROM m_product_country_prices WHERE product_id=? AND country_code='NG'");
            $save = $db->prepare("INSERT INTO m_product_country_prices (product_id,country_code,retail_usd,member_usd,updated_by) VALUES (?,'NG',?,?,?)
                ON DUPLICATE KEY UPDATE retail_usd=VALUES(retail_usd), member_usd=VALUES(member_usd), updated_by=VALUES(updated_by)");
            if (!$read || !$save) throw new RuntimeException('country prices could not be prepared: '.$db->error);
            foreach ($bottles as $row) {
                $id = (int)$row['product_id'];
                $read->bind_param('i', $id);
                if (!$read->execute()) throw new RuntimeException('country prices could not be read: '.$read->error);
                $own = $read->get_result()->fetch_assoc();
                /* what Nigeria charges today: its own price, else the catalogue price */
                $retailNow = $own && $own['retail_usd'] !== null ? (float)$own['retail_usd'] : (float)$row['price'];
                $memberNow = $own && $own['member_usd'] !== null ? (float)$own['member_usd'] : (float)$row['dp'];
                /* a bottle that already sells above both figures by its own price (OnFire, Thrive) is the owner's choice */
                $retail = max(36.0, $retailNow); $member = max(30.0, $memberNow);
                $dearer = in_array((string)$row['sku'], ['UPW-ONFIRE-60', 'UPW-THRIVE-60'], true);
                if (!$own && $dearer) continue;   /* no Nigerian price: the catalogue price stands */
                if (!$dearer && (!$own || $own['retail_usd'] === null)) $retail = 36.0;   /* a launch bottle with no Nigerian customer price would otherwise sell at the US price there */
                if ($own && abs($retail - $retailNow) < 0.000001 && $own['member_usd'] !== null && abs($member - $memberNow) < 0.000001) continue;
                $save->bind_param('idds', $id, $retail, $member, $by);
                if (!$save->execute()) throw new RuntimeException('Nigerian price could not be saved: '.$save->error);
                $audit('product.'.$id.'.country.ng', $own ? ['retail_usd' => $own['retail_usd'] === null ? null : (float)$own['retail_usd'], 'member_usd' => $own['member_usd'] === null ? null : (float)$own['member_usd']] : null,
                    ['retail_usd' => $retail, 'member_usd' => $member], 'Reward Plan: partner $30, customer $36 a bottle');
            }
        }

        if (!migration_table_exists($db, 'm_settings')) return;

        /* ---------- no partner discounts: only a percent someone saved needs changing (the default is now 0) ---------- */
        foreach (['pricing.online_discount_percent', 'pricing.smartship_discount_percent'] as $key) {
            $stored = $db->query("SELECT value_json FROM m_settings WHERE setting_key='".$key."'");
            $stored = $stored ? $stored->fetch_row() : null;
            if (!$stored || (float)json_decode((string)$stored[0], true) == 0.0) continue;
            migration_exec($db, "UPDATE m_settings SET value_json='0', updated_by='".$by."' WHERE setting_key='".$key."'");
            $audit($key, json_decode((string)$stored[0], true), 0, 'Reward Plan: the partner price is the price');
        }

        /* ---------- the packs ---------- */
        if (!migration_column_exists($db, 'eshop_products', 'is_pack')) return;
        $rule = static function (int $packId, string $where, bool $firstOnly) use ($db, $by, $audit): void {
            $key = 'pack.'.$packId;
            $value = ['where' => $where, 'first_only' => $firstOnly];
            $json = json_encode($value);
            $put = $db->prepare('INSERT IGNORE INTO m_settings (setting_key,value_json,updated_by) VALUES (?,?,?)');
            if (!$put) throw new RuntimeException('pack rule could not be prepared: '.$db->error);
            $put->bind_param('sss', $key, $json, $by);
            if (!$put->execute()) throw new RuntimeException('pack rule could not be saved: '.$put->error);
            if ($put->affected_rows === 1) $audit($key, null, $value, 'Reward Plan: where this pack is sold');
        };
        $packId = static function (string $sku) use ($db): int {
            $stmt = $db->prepare('SELECT product_id FROM eshop_products WHERE sku=? AND is_pack=1 ORDER BY product_id LIMIT 1');
            $stmt->bind_param('s', $sku);
            $stmt->execute();
            return (int)($stmt->get_result()->fetch_row()[0] ?? 0);
        };
        /* the 2-bottle Starter sold until today: retail countries only, because the Reward Plan has its own Starter and
           Personal. First, so it holds even where the new packs cannot be made below. */
        if (($old = $packId('UPW-PACK-STARTER')) > 0) $rule($old, 'retail', false);

        foreach (['pack_pv', 'qty', 'status', 'description', 'product_type'] as $column) if (!migration_column_exists($db, 'eshop_products', $column)) { echo "WARNING: the Starter and Personal packs were not made: eshop_products has no {$column} column. Add them in Admin > Products.\n"; return; }
        if (!migration_table_exists($db, 'm_pack_items')) { echo "WARNING: the Starter and Personal packs were not made: there is no pack contents table. Add them in Admin > Products.\n"; return; }
        $bySku = [];
        foreach ($bottles as $row) if (!isset($bySku[(string)$row['sku']])) $bySku[(string)$row['sku']] = $row;
        $packs = [
            'UPW-PACK-STARTER-1' => ['Starter Pack', 25.0, 1, 'One bottle to start with: %s.'],
            'UPW-PACK-PERSONAL-2' => ['Personal Pack', 50.0, 2, 'Two bottles in one order: %s.'],
        ];
        /* what goes in them: CardioFlow, then PressBalance; where one of the two is not in the catalogue with its prices,
           the next launch bottle that is */
        $fill = array_values(array_filter(['UPW-CARDIOFLOW-60', 'UPW-PRESSBALANCE-60', 'UPW-GLUCOSEMAX-60', 'UPW-CELLIFEIQ-60', 'UPW-UROBALANCE-60', 'UPW-PRIMEMAX-60'],
            static fn(string $sku): bool => isset($bySku[$sku]) && (float)$bySku[$sku]['price'] > 0 && (float)$bySku[$sku]['dp'] > 0));

        $columns = [];
        $res = $db->query('SHOW COLUMNS FROM eshop_products');
        if (!$res) throw new RuntimeException('product columns could not be read: '.$db->error);
        while ($c = $res->fetch_assoc()) $columns[(string)$c['Field']] = (string)$c['Extra'];
        /* a product table whose id the database does not number itself (a hand-built one) is given the next free id */
        $selfNumbered = isset($columns['product_id']) && stripos($columns['product_id'], 'auto_increment') !== false;
        $now = date('Y-m-d H:i:s');
        foreach ($packs as $packSku => [$name, $packPv, $bottlesIn, $sentence]) {
            $id = $packId($packSku);
            if ($id === 0) {
                $skus = array_slice($fill, 0, $bottlesIn);
                if (count($skus) < $bottlesIn) { echo "WARNING: the {$name} was not made: the catalogue has ".count($skus)." of its {$bottlesIn} bottle(s) with prices. Add it in Admin > Products.\n"; continue; }
                $price = 0.0; $member = 0.0; $names = [];
                foreach ($skus as $sku) { $price += (float)$bySku[$sku]['price']; $member += (float)$bySku[$sku]['dp']; $names[] = (string)$bySku[$sku]['product_name']; }
                /* the product table carries many columns from the old system that must hold a value: the row starts as a copy
                   of a bottle's, then every field that describes the product is replaced (migration 059) */
                $row = $bySku[$skus[0]];
                foreach ($row as $column => $value) if (stripos((string)$column, 'image') !== false) $row[$column] = '';   /* a pack's picture is drawn from its bottles */
                $set = [
                    'product_name' => $name, 'price' => (string)round($price, 2), 'rp' => (string)round($price, 2), 'dp' => (string)round($member, 2),
                    'wholesale_price' => (string)round($member, 2), 'points' => (string)$packPv, 'bv' => (string)$packPv, 'qty' => '0', 'discount' => '0',
                    'description' => sprintf($sentence, implode(' and ', $names)), 'sku' => $packSku, 'product_code' => $packSku, 'is_pack' => '1', 'pack_pv' => (string)$packPv,
                    'product_type' => '1', 'status' => '0', 'date' => substr($now, 0, 10), 'add_date_time' => $now,
                ];
                foreach ($set as $column => $value) if (array_key_exists($column, $row)) $row[$column] = $value;
                $insert = [];
                foreach ($row as $column => $value) {
                    if (!isset($columns[$column]) || $column === 'product_id' || $column === 'last_modify') continue;
                    if (preg_match('/auto_increment|VIRTUAL GENERATED|STORED GENERATED/i', $columns[$column])) continue;   /* the database fills these itself */
                    $insert[$column] = $value === null ? null : (string)$value;
                }
                $next = 0;
                if (!$selfNumbered) { $next = (int)$db->query('SELECT COALESCE(MAX(product_id),0)+1 FROM eshop_products')->fetch_row()[0]; $insert = ['product_id' => (string)$next] + $insert; }
                $stmt = $db->prepare('INSERT INTO eshop_products (`'.implode('`,`', array_keys($insert)).'`) VALUES ('.implode(',', array_fill(0, count($insert), '?')).')');
                if (!$stmt) throw new RuntimeException('pack could not be prepared: '.$db->error);
                $values = array_values($insert);
                $stmt->bind_param(str_repeat('s', count($values)), ...$values);
                if (!$stmt->execute()) throw new RuntimeException('pack could not be added: '.$name.' ('.$stmt->error.')');
                $id = $selfNumbered ? (int)$stmt->insert_id : $next;
                if ($id <= 0) throw new RuntimeException('pack was not given an id: '.$name);
                $addItem = $db->prepare('INSERT INTO m_pack_items (pack_product_id, product_id, qty) VALUES (?,?,1)');
                if (!$addItem) throw new RuntimeException('pack contents could not be prepared: '.$db->error);
                foreach ($skus as $sku) {
                    $bottleId = (int)$bySku[$sku]['product_id'];
                    $addItem->bind_param('ii', $id, $bottleId);
                    if (!$addItem->execute()) throw new RuntimeException('pack contents could not be saved: '.$name);
                }
            }
            $rule($id, 'program', true);
        }
    },
];
