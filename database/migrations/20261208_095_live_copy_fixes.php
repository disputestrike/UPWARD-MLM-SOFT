<?php
declare(strict_types=1);

/*
 * The live-copy fixes the owner approved on 2026-12-08 ("all approved - proceed"), for the three descriptions that
 * carried them:
 *   - GlucoseMax: chromium credited in the EU register's words ("contributes to the maintenance of normal blood glucose
 *     levels"), never with "the normal action of insulin"; gymnema credited with the sweet tooth, never with sugar after
 *     meals; the benefit "insulin function and sensitivity" becomes "insulin function and antioxidant defense".
 *   - UroBalance: every "bladder lining" line, every "flush" and "settled nights" are gone; the pitch, the About story
 *     and the first "Why" line are the approved ones.
 *   - MaxDetox: the Warnings print the label caution word for word, then the label's own closing lines, in place of a
 *     paraphrase that dropped two label sentences and added one the label does not print.
 * The text is frozen in database/seed/product_copy_095.php. Directions and every other bottle stay as 064 left them.
 *
 * A description is replaced only where it is still text a migration wrote (the digests in the seed file: 064's text,
 * and every text 064 itself accepted). Any other text is the owner's own, typed in admin, and is left alone. The
 * publication record moves with the text in both digest forms (as 058, 061, 063 and 064 do), so nothing leaves sale.
 * Safe to run again: the second run finds nothing to change.
 */

return [
    'version' => '20261208_095',
    'description' => 'live copy fixes: GlucoseMax chromium and gymnema wording, UroBalance without lining or flush, MaxDetox label caution word for word',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'eshop_products')) return;
        if (!migration_column_exists($db, 'eshop_products', 'sku') || !migration_column_exists($db, 'eshop_products', 'description')) return;
        $copy = (require __DIR__.'/../seed/product_copy_095.php');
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
