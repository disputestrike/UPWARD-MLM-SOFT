<?php
declare(strict_types=1);

/*
 * Retail prices and US delivery, as the owner set them on 2026-11-26:
 *
 *   The six launch bottles   retail $39.99   member $25.00 (unchanged)   25 PV/BV (unchanged)
 *   MaxDetox                 retail $34.99   member $25.19 (unchanged)   15 PV/BV (unchanged)
 *   OnFire                   retail $49.99   member $40.00 (was $45.25)  30 PV/BV (unchanged)
 *   Thrive                   retail $49.99   member $40.00 (was $55.23)  40 PV/BV (unchanged)
 *
 *   Every US delivery zone ships free on every order.
 *
 * No product costs more than $49.99. Points are untouched, so the compensation plan pays exactly what it paid before;
 * only the gap between retail and the member price (a Brand Partner's retail profit) changes. Retail is one US-dollar
 * price converted at each country's sales rate, so retail in other countries moves with it; their delivery prices do not.
 *
 * A product's publication record carries the approved price and a digest of the row. A published product whose record
 * matched the row before this change is moved to the new price with it, so it stays on sale; drafts and retired
 * products stay drafts and retired (this publishes nothing).
 */

return [
    'version' => '20261126_050',
    'description' => 'retail prices of 2026-11-26 ($39.99 launch bottles, nothing above $49.99) and free US shipping',
    'up' => static function (mysqli $db): void {
        /* sku => [retail, member price or null to leave it] */
        $prices = [
            'UPW-PRESSBALANCE-60' => [39.99, null], 'UPW-GLUCOSEMAX-60' => [39.99, null], 'UPW-CARDIOFLOW-60' => [39.99, null],
            'UPW-CELLIFEIQ-60' => [39.99, null], 'UPW-UROBALANCE-60' => [39.99, null], 'UPW-PRIMEMAX-60' => [39.99, null],
            'UPW-MAXDETOX-60' => [34.99, null], 'UPW-ONFIRE-60' => [49.99, 40.00], 'UPW-THRIVE-60' => [49.99, 40.00],
        ];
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

        if (migration_table_exists($db, 'eshop_products') && migration_column_exists($db, 'eshop_products', 'sku')) {
            $hasRp = migration_column_exists($db, 'eshop_products', 'rp');
            $hasDp = migration_column_exists($db, 'eshop_products', 'dp');
            $hasWholesale = migration_column_exists($db, 'eshop_products', 'wholesale_price');
            $hasPublications = migration_table_exists($db, 'm_catalog_publications');
            foreach ($prices as $sku => [$retail, $member]) {
                $find = $db->prepare('SELECT * FROM eshop_products WHERE sku=?');
                $find->bind_param('s', $sku);
                $find->execute();
                $rows = $find->get_result()->fetch_all(MYSQLI_ASSOC);
                foreach ($rows as $row) {
                    $id = (int)$row['product_id'];
                    $before = [$digest($row), $digest($row, false)];
                    $set = ['price=' . number_format($retail, 2, '.', '')];
                    if ($hasRp) $set[] = 'rp=' . number_format($retail, 2, '.', '');
                    if ($member !== null && $hasDp) $set[] = 'dp=' . number_format($member, 2, '.', '');
                    if ($member !== null && $hasWholesale) $set[] = 'wholesale_price=' . number_format($member, 2, '.', '');
                    migration_exec($db, 'UPDATE eshop_products SET ' . implode(',', $set) . ' WHERE product_id=' . $id);
                    if (!$hasPublications) continue;
                    $pub = $db->query('SELECT publication_status, product_sha256 FROM m_catalog_publications WHERE product_id=' . $id);
                    $pub = $pub ? $pub->fetch_assoc() : null;
                    if (!$pub) continue;
                    $after = $db->query('SELECT * FROM eshop_products WHERE product_id=' . $id)->fetch_assoc();
                    /* a record that did not match the row before (edited since it was approved) is left for a person */
                    $matched = in_array((string)$pub['product_sha256'], $before, true);
                    $sha = ($pub['publication_status'] !== 'published' || $matched) ? ", product_sha256='" . $db->real_escape_string($digest($after)) . "'" : '';
                    migration_exec($db, 'UPDATE m_catalog_publications SET approved_price=' . number_format($retail, 2, '.', '') . $sha . ' WHERE product_id=' . $id);
                }
            }
        }

        if (migration_table_exists($db, 'm_shipping_zones')) {
            migration_exec($db, "UPDATE m_shipping_zones SET rate_local=0, per_extra_unit_local=0, free_over_local=0, updated_by='owner-2026-11-26' WHERE country_code='US'");
        }
    },
];
