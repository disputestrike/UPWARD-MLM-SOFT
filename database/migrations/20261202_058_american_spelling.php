<?php
declare(strict_types=1);

/*
 * American spelling for wording that earlier migrations wrote into the database (2026-12-02). Upward is an American
 * brand; the site's files were brought to American spelling in the same change. An applied migration is never edited
 * (bin/migrate.php checks each one's sha256), so the stored rows are corrected here:
 *
 *   1. the delivery zone "Texas and neighbouring states" (migration 031);
 *   2. two product descriptions migrations 033 and 034 wrote ("fibre" for MaxDetox, "signalling" for OnFire); the
 *      product's publication record moves with the text, so the product stays on sale;
 *   3. policy pages that carry "we honour the Global Privacy Control" or "paused, skipped or cancelled from your
 *      account" (the Privacy choices and Promotions pages).
 *
 * Each row is changed only where the exact earlier wording is still there, so a zone an operator renamed is left
 * alone and a page an operator rewrote keeps everything else it says. A page change writes a version, like any other
 * save. Safe to run again: the second run finds nothing to change.
 */

return [
    'version' => '20261202_058',
    'description' => 'American spelling in stored wording: one delivery zone name, two product descriptions and two policy pages',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_shipping_zones') && migration_column_exists($db, 'm_shipping_zones', 'name')) {
            migration_exec($db, "UPDATE m_shipping_zones SET name='Texas and neighboring states' WHERE name='Texas and neighbouring states'");
        }

        /* Product text that migrations 033 and 034 wrote (MaxDetox, OnFire). The description is part of what a product
           was published with, so the publication record moves with it, in both forms the site accepts (as migration
           050 does): a spelling correction must never take a product off sale. A record that did not match the row
           before is left as it is, for a person to look at. */
        if (migration_table_exists($db, 'eshop_products') && migration_column_exists($db, 'eshop_products', 'description')) {
            $productPhrases = [
                'a source of fibre that supports digestive comfort' => 'a source of fiber that supports digestive comfort',
                'soluble fibre that supports regularity' => 'soluble fiber that supports regularity',
                'supports healthy insulin signalling' => 'supports healthy insulin signaling',
            ];
            /* the same snapshot as catalog_product_digest() in m/inc/lib.php; $withMember=false is its earlier form */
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
            $found = $db->query("SELECT * FROM eshop_products WHERE description LIKE '%a source of fibre that supports digestive comfort%' OR description LIKE '%soluble fibre that supports regularity%' OR description LIKE '%supports healthy insulin signalling%'");
            if (!$found) throw new RuntimeException('product text could not be read: '.$db->error);
            foreach ($found->fetch_all(MYSQLI_ASSOC) as $row) {
                $text = str_replace(array_keys($productPhrases), array_values($productPhrases), (string)$row['description']);
                if ($text === (string)$row['description']) continue;
                $productId = (int)$row['product_id'];
                $beforeNow = $digest($row); $beforeEarlier = $digest($row, false);
                $setText = $db->prepare('UPDATE eshop_products SET description=? WHERE product_id=?');
                if (!$setText) throw new RuntimeException('product text update could not be prepared: '.$db->error);
                $setText->bind_param('si', $text, $productId);
                if (!$setText->execute()) throw new RuntimeException('product text update failed: '.$productId);
                if (!$hasPublications) continue;
                $row['description'] = $text;
                $afterNow = $digest($row); $afterEarlier = $digest($row, false);
                foreach ([[$beforeNow, $afterNow], [$beforeEarlier, $afterEarlier]] as [$was, $now]) {
                    $move = $db->prepare('UPDATE m_catalog_publications SET product_sha256=? WHERE product_id=? AND product_sha256=?');
                    if (!$move) throw new RuntimeException('publication record could not be prepared: '.$db->error);
                    $move->bind_param('sis', $now, $productId, $was);
                    if (!$move->execute()) throw new RuntimeException('publication record could not be moved: '.$productId);
                }
            }
        }

        if (!migration_table_exists($db, 'm_content_pages')) return;
        $phrases = [
            'we honour the Global Privacy Control' => 'we honor the Global Privacy Control',
            'paused, skipped or cancelled from your account' => 'paused, skipped or canceled from your account',
        ];
        $hasVersions = migration_table_exists($db, 'm_content_page_versions');
        $pages = [];
        $res = $db->query("SELECT id,slug,title,body_html,status,current_version FROM m_content_pages WHERE body_html LIKE '%we honour the Global Privacy Control%' OR body_html LIKE '%paused, skipped or cancelled from your account%'");
        if (!$res) throw new RuntimeException('policy pages could not be read: '.$db->error);
        while ($row = $res->fetch_assoc()) $pages[] = $row;
        if (!$pages) return;

        $write = $db->prepare("UPDATE m_content_pages SET body_html=?,current_version=?,updated_by='migration:058' WHERE id=?");
        $version = $hasVersions ? $db->prepare("INSERT INTO m_content_page_versions (page_id,version_no,slug,title,body_html,status,saved_by,note) VALUES (?,?,?,?,?,?,'migration:058','American spelling')") : null;
        if (!$write || ($hasVersions && !$version)) throw new RuntimeException('policy update could not be prepared: '.$db->error);
        foreach ($pages as $row) {
            $body = str_replace(array_keys($phrases), array_values($phrases), (string)$row['body_html']);
            if ($body === (string)$row['body_html']) continue;
            $pageId = (int)$row['id']; $next = (int)$row['current_version'] + 1;
            $slug = (string)$row['slug']; $title = (string)$row['title']; $status = (string)$row['status'];
            $write->bind_param('sii', $body, $next, $pageId);
            if (!$write->execute()) throw new RuntimeException('policy update failed: '.$slug);
            if ($version) {
                $version->bind_param('iissss', $pageId, $next, $slug, $title, $body, $status);
                if (!$version->execute()) throw new RuntimeException('policy version failed: '.$slug);
            }
        }
    },
];
