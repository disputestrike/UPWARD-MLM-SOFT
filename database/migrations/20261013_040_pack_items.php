<?php
declare(strict_types=1);

/*
 * What is in a pack. A pack (eshop_products.is_pack=1) is sold as one line, but it ships as bottles: this table says
 * which bottles and how many. The product page lists them, the shop hides a pack with no contents, availability
 * follows the bottles' stock, and a paid pack order takes the bottles out of stock, not a separate "pack" count.
 * Edited in Admin > Products on the pack itself.
 */

return [
    'version' => '20261013_040',
    'description' => 'pack contents: which bottles and how many are in each pack',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_pack_items')) return;
        $sql = 'CREATE TABLE m_pack_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            pack_product_id INT NOT NULL,
            product_id INT NOT NULL,
            qty INT UNSIGNED NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_pack_item (pack_product_id, product_id),
            KEY idx_pack_item_product (product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        if (!$db->query($sql)) throw new RuntimeException('m_pack_items could not be created: '.$db->error);
    },
];
