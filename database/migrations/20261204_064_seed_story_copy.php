<?php
declare(strict_types=1);

/*
 * The nine product descriptions, rewritten the way Seed writes DS-01's (2026-12-04).
 *
 * The owner, who formulates these bottles, rejected the 063 text as a list of facts: "Look at how Seed describes its
 * product. That's what we need to be doing... Tell the story." Each description now opens with the pitch and the
 * bottle's story (how its forms work together and why they were chosen), then the label's benefits, the four How it
 * works points, core ingredients with the label's amounts, why the bottle, and the label's own directions and warnings,
 * unchanged from 063. CellifeIQ names its formulator-confirmed forms: Opitac® reduced L-glutathione, Emothion®
 * S-acetyl glutathione and TetraSOD®. The page's visible story section, comparison rows and the studies behind each
 * story come from database/seed/product_pages.php.
 *
 * A description is replaced only where it is still text a migration wrote (the digests in the seed file: 063's text,
 * and the live text 063 replaced). Any other text is the owner's own, typed in admin, and is left alone. The
 * publication record moves with the text in both digest forms (as 058, 061 and 063 do), so nothing leaves sale. Safe to
 * run again: the second run finds nothing to change.
 */

return [
    'version' => '20261204_064',
    'description' => 'product descriptions that tell the story of each bottle the way Seed does (nine bottles; CellifeIQ names Opitac, Emothion and TetraSOD)',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'eshop_products')) return;
        if (!migration_column_exists($db, 'eshop_products', 'sku') || !migration_column_exists($db, 'eshop_products', 'description')) return;
        $copy = (require __DIR__.'/../seed/product_copy_064.php');
        $digest = static function (array $row, bool $withMember = true): string {
            /* the same snapshot as catalog_product_digest() in m/inc/lib.php; $withMember=false is its earlier form */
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

        $find = $db->prepare('SELECT * FROM eshop_products WHERE sku=? ORDER BY product_id');
        $setText = $db->prepare('UPDATE eshop_products SET description=? WHERE product_id=?');
        $move = $hasPublications ? $db->prepare('UPDATE m_catalog_publications SET product_sha256=? WHERE product_id=? AND product_sha256=?') : null;
        if (!$find || !$setText || ($hasPublications && !$move)) throw new RuntimeException('product copy could not be prepared: '.$db->error);

        foreach ($copy['text'] as $sku => $text) {
            $text = trim(str_replace("\r\n", "\n", $text));
            $was = (array)($copy['was'][$sku] ?? []);
            $find->bind_param('s', $sku);
            if (!$find->execute()) throw new RuntimeException('product text could not be read: '.$sku);
            foreach ($find->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                $current = (string)($row['description'] ?? '');
                if (!in_array(hash('sha256', trim(str_replace("\r\n", "\n", $current))), $was, true)) continue;   /* the owner's own text, or already this one */
                $productId = (int)$row['product_id'];
                $beforeNow = $digest($row); $beforeEarlier = $digest($row, false);
                $setText->bind_param('si', $text, $productId);
                if (!$setText->execute()) throw new RuntimeException('product copy failed for '.$sku);
                if (!$move) continue;
                $row['description'] = $text;
                $afterNow = $digest($row); $afterEarlier = $digest($row, false);
                foreach ([[$beforeNow, $afterNow], [$beforeEarlier, $afterEarlier]] as [$from, $to]) {
                    $move->bind_param('sis', $to, $productId, $from);
                    if (!$move->execute()) throw new RuntimeException('publication record could not be moved: '.$productId);
                }
            }
        }
    },
];
