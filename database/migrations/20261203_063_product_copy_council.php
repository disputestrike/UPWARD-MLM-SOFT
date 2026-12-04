<?php
declare(strict_types=1);

/*
 * The nine product descriptions, rewritten to sell (2026-12-03).
 *
 * The owner: the descriptions are weak. CellifeIQ, the flagship, opened with "CellifeIQ is a daily dietary supplement for
 * cellular renewal and antioxidant support", which names a category and gives no reason to buy; OnFire's label prints
 * "Supports weight loss" and the page never led with it. A copy council (five advisors on different models, blind
 * reviews, label-checked by the chair) settled the pattern used here, the way Seed, IM8 and UMZU write theirs:
 *
 *   the pitch   the outcome and the facts a shopper can check on the Supplement Facts panel (the ingredient count, the
 *               printed amounts and standardizations, the routine), in at most 200 characters;
 *   the story   who the bottle is for and how the formula is built, in plain words (the About section);
 *   benefits    the label's own claims, four or five, each a structure/function statement;
 *   the cards   four "How it works" cards, each naming the ingredients behind one benefit;
 *   the rest    core ingredients with the label's amounts, why this bottle, the label's directions and warnings.
 *
 * Every amount and standardization is the printed label's (database/seed/supplement_facts.php); a blend is given with
 * its label name and total, never as one ingredient's amount. Weight loss is claimed only for OnFire and MaxDetox, whose
 * labels print it, and always with the label's "as part of a diet and exercise program". The text also corrects what the
 * old text had wrong against the labels: CellifeIQ's directions ("with or without food", not "with food"), PrimeMax's
 * ginseng (12% ginsenosides, not 10%), Thrive's minerals (three chelates, not "most") and its facility line ("may also
 * process"), and the six newer bottles' directions and cautions as printed.
 *
 * A description is replaced only where it is still the text earlier migrations wrote (the digests in the seed file: the
 * text on the live site on 2026-12-03; a fresh install has no product rows). Any other text is the owner's own, typed in
 * admin, and is left alone. The description is part of what a product was published with, so its publication record moves with it,
 * in both digest forms the site accepts (as migrations 058 and 061 do): new words never take a product off sale. Safe to
 * run again: the second run finds nothing to change.
 */

return [
    'version' => '20261203_063',
    'description' => 'product descriptions that sell: outcome and label facts first, as the copy council settled (nine bottles)',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'eshop_products')) return;
        if (!migration_column_exists($db, 'eshop_products', 'sku') || !migration_column_exists($db, 'eshop_products', 'description')) return;
        $copy = (require __DIR__.'/../seed/product_copy_063.php');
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
