<?php
declare(strict_types=1);

/*
 * Launch catalogue: the six Shandong Health capsules.
 *
 *   CellifeIQ, CardioFlow, PressBalance, GlucoseMax, PrimeMax, UroBalance
 *
 * RepairDaily is the old working name for CellifeIQ and is not a separate SKU.
 * PrimeMax was VitaMale in the supplier quotes; GlucoseMax was GlucoBalance.
 * Every other product and pack (Max Detox, Onfire, Thrive, the bundles, the
 * devotional, the course, the old enrollment pack) is retired.
 *
 * Prices are stored in US dollars, the plan's base currency. Local prices come
 * from each country's sales rate (Nigeria: NGN1,500 per $1), applied outside
 * this table. One price across the range:
 *   retail $30.00 (price, rp) · member $25.00 (dp, wholesale_price) · 25 PV/BV
 *
 * Supplier cost is not stored here; see docs/LAUNCH-CATALOGUE.md.
 *
 * Products are left in DRAFT with no stock, image or copy. Publishing is a
 * separate, gated action in m/admin/products.php that requires stock, the
 * product/claims/pricing/fulfillment approval references and the owner's
 * sign-off. This migration must never publish anything. No row is deleted, and
 * retired products keep their stock count: the legacy catalogue holds real
 * inventory (including a second, 30-capsule CellifeIQ row, product_id 31) that
 * must stay on record until it is sold through or written off.
 */

return [
    'version' => '20260925_012',
    'description' => 'Launch catalogue: six Shandong capsules in USD, everything else retired',
    'up' => static function (mysqli $db): void {

        /* A fresh database has no legacy catalogue to convert; products are added in admin. */
        if (!migration_table_exists($db, 'eshop_products')) return;

        /* Migration 005 adds sku only when eshop_products already existed; a catalogue
           imported later would lack it, and the storefront and this migration need it. */
        migration_add_column($db, 'eshop_products', 'sku', 'VARCHAR(64) NULL');

        $RETAIL = 30.0;
        $MEMBER = 25.0;
        $POINTS = 25.0;

        /* CellifeIQ keeps its existing row, stock and order history. */
        $CELLIFEIQ_ID = 28;

        /* name, code - cloned from the CellifeIQ row */
        $NEW = [
            ['CardioFlow',   'UPW-CARDIOFLOW-60'],
            ['PressBalance', 'UPW-PRESSBALANCE-60'],
            ['GlucoseMax',   'UPW-GLUCOSEMAX-60'],
            ['PrimeMax',     'UPW-PRIMEMAX-60'],
            ['UroBalance',   'UPW-UROBALANCE-60'],
        ];

        $check = $db->prepare('SELECT product_id FROM eshop_products WHERE product_id=? LIMIT 1');
        if (!$check) throw new RuntimeException('Could not prepare the CellifeIQ lookup.');
        $check->bind_param('i', $CELLIFEIQ_ID);
        $check->execute();
        if (!$check->get_result()->fetch_assoc()) {
            throw new RuntimeException('CellifeIQ (product_id 28) not found; launch catalogue not applied.');
        }
        $check->close();

        /* ---- 1. clone the five new SKUs from CellifeIQ ----
           Cloning guarantees every NOT NULL column without a default is populated.
           Images and copy are blanked: each product needs its own before publishing. */
        $cols = 'hsn_code,product_brand,product_name,size_ids,size,color_ids,qty,price,discount,points,bv,'
              . 'rp,dp,gp,weight,product_gst,actual_image,image,m_image,l_image,f_image,image_2,small_image2,'
              . 'image_3,small_image3,image_4,small_image4,product_type,description,date,add_date_time,status,'
              . 'category,mode,sub_category,wholesale_price,sub_sub_category,shipping_charge,tax,product_code,'
              . 'level1,level2,level3,level4,level5,sub_product,sku';

        foreach ($NEW as [$name, $code]) {
            /* A product already entered in admin under this SKU is adopted, not duplicated:
               it gets the launch code and price and keeps its own name, copy, photo and stock. */
            $exists = $db->prepare('SELECT product_id FROM eshop_products WHERE product_code=? OR sku=? ORDER BY product_id LIMIT 1');
            if (!$exists) throw new RuntimeException('Could not prepare the lookup for '.$code);
            $exists->bind_param('ss', $code, $code);
            $exists->execute();
            $found = $exists->get_result()->fetch_assoc();
            $exists->close();
            if ($found) {
                $foundId = (int)$found['product_id'];
                $adopt = $db->prepare(
                    "UPDATE eshop_products SET product_brand='Upward',price=?,rp=?,dp=?,wholesale_price=?,"
                    . 'points=?,bv=?,product_code=?,sku=? WHERE product_id=?'
                );
                if (!$adopt) throw new RuntimeException('Could not prepare the update for '.$code);
                $adopt->bind_param('ddddddssi',
                    $RETAIL, $RETAIL, $MEMBER, $MEMBER, $POINTS, $POINTS, $code, $code, $foundId);
                if (!$adopt->execute()) throw new RuntimeException('Could not update '.$code);
                $adopt->close();
                continue;
            }

            $sql = 'INSERT INTO eshop_products ('.$cols.') SELECT '
                 . "hsn_code,'Upward',?,size_ids,size,color_ids,0,?,0,?,?,"
                 . "?,?,gp,weight,product_gst,'','','','','','','','','','','',product_type,'',"
                 . "CURDATE(),NOW(),'0',category,mode,sub_category,?,sub_sub_category,shipping_charge,tax,?,"
                 . 'level1,level2,level3,level4,level5,sub_product,? '
                 . 'FROM eshop_products WHERE product_id=? LIMIT 1';
            $ins = $db->prepare($sql);
            if (!$ins) throw new RuntimeException('Could not prepare catalogue insert for '.$code);
            $ins->bind_param('sddddddssi',
                $name, $RETAIL, $POINTS, $POINTS, $RETAIL, $MEMBER, $MEMBER, $code, $code, $CELLIFEIQ_ID);
            if (!$ins->execute()) throw new RuntimeException('Could not insert '.$code);
            $ins->close();
        }

        /* ---- 2. reprice CellifeIQ; stock and image are left as they are ---- */
        $name = 'CellifeIQ';
        $code = 'UPW-CELLIFEIQ-60';
        $up = $db->prepare(
            "UPDATE eshop_products SET product_name=?,product_brand='Upward',price=?,rp=?,dp=?,wholesale_price=?,"
            . 'points=?,bv=?,product_code=?,sku=? WHERE product_id=?'
        );
        if (!$up) throw new RuntimeException('Could not prepare the CellifeIQ update.');
        $up->bind_param('sddddddssi',
            $name, $RETAIL, $RETAIL, $MEMBER, $MEMBER, $POINTS, $POINTS, $code, $code, $CELLIFEIQ_ID);
        if (!$up->execute()) throw new RuntimeException('Could not reprice CellifeIQ');
        $up->close();

        $codes   = array_merge(['UPW-CELLIFEIQ-60'], array_column($NEW, 1));
        $inCodes = "'".implode("','", array_map([$db, 'real_escape_string'], $codes))."'";
        /* COALESCE: legacy rows have a NULL sku, and NOT(... OR NULL) is NULL, which would
           silently exclude them from the retire step instead of retiring them. */
        $keep    = "(product_id = {$CELLIFEIQ_ID} OR product_code IN ({$inCodes}) OR COALESCE(sku,'') IN ({$inCodes}))";

        /* ---- 3. retire everything else: off the website; rows and stock counts kept ---- */
        migration_exec($db, "UPDATE eshop_products SET status='0' WHERE NOT {$keep}");

        migration_exec($db, "INSERT INTO m_catalog_publications
                (product_id, publication_status, product_sha256, retired_by, retired_at)
             SELECT product_id, 'retired', SHA2(CONCAT('retired|',product_id,'|launch-catalogue-2026-09'),256),
                    'migration-20260925_012', NOW()
               FROM eshop_products
              WHERE NOT {$keep}
             ON DUPLICATE KEY UPDATE
                    retired_by=IF(publication_status='retired', retired_by, VALUES(retired_by)),
                    retired_at=IF(publication_status='retired', retired_at, NOW()),
                    publication_status='retired'");

        /* ---- 4. the six launch products become DRAFTS, never published here ---- */
        migration_exec($db, "INSERT INTO m_catalog_publications
                (product_id, publication_status, approved_price, approved_points, approved_bv,
                 approved_stock, product_sha256)
             SELECT product_id, 'draft', price, points, bv, qty,
                    SHA2(CONCAT('draft|',product_id,'|',price,'|',points),256)
               FROM eshop_products
              WHERE {$keep}
             ON DUPLICATE KEY UPDATE publication_status='draft',
                    approved_price=VALUES(approved_price), approved_points=VALUES(approved_points),
                    approved_bv=VALUES(approved_bv), approved_stock=VALUES(approved_stock),
                    product_sha256=VALUES(product_sha256), retired_by='', retired_at=NULL");
    },
];
