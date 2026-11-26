<?php
declare(strict_types=1);

/*
 * A product's price in one country, when it differs from the catalogue's US-dollar price.
 *
 * The catalogue holds one retail and one member price in US dollars, converted at each country's sales rate. On
 * 2026-11-26 the US prices changed (migration 050); the owner then said Nigeria stays at the prices it was selling at.
 * m_product_country_prices holds, per product and country, the retail and member price in US dollars that country is
 * priced from (NULL = use the catalogue's). price_unit() in m/inc/pricing.php reads it; points and BV are untouched.
 *
 * This seeds Nigeria with the prices from before migration 050:
 *   the six launch bottles  retail $30.00 (member $25.00 is the catalogue's, unchanged)
 *   MaxDetox                retail $35.78
 *   OnFire                  retail $69.90, member $45.25
 *   Thrive                  retail $79.90, member $55.23
 */

return [
    'version' => '20261126_051',
    'description' => 'a price per country where it differs: Nigeria keeps the prices it had before 2026-11-26',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_product_country_prices')) {
            $sql = 'CREATE TABLE m_product_country_prices (
                product_id INT NOT NULL,
                country_code CHAR(2) NOT NULL,
                retail_usd DECIMAL(12,2) NULL,
                member_usd DECIMAL(12,2) NULL,
                updated_by VARCHAR(120) NOT NULL DEFAULT \'\',
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (product_id, country_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
            if (!$db->query($sql)) throw new RuntimeException('m_product_country_prices could not be created: '.$db->error);
        }
        if (!migration_table_exists($db, 'eshop_products') || !migration_column_exists($db, 'eshop_products', 'sku')) return;
        /* sku => [retail, member or null] */
        $ng = [
            'UPW-PRESSBALANCE-60' => [30.00, null], 'UPW-GLUCOSEMAX-60' => [30.00, null], 'UPW-CARDIOFLOW-60' => [30.00, null],
            'UPW-CELLIFEIQ-60' => [30.00, null], 'UPW-UROBALANCE-60' => [30.00, null], 'UPW-PRIMEMAX-60' => [30.00, null],
            'UPW-MAXDETOX-60' => [35.78, null], 'UPW-ONFIRE-60' => [69.90, 45.25], 'UPW-THRIVE-60' => [79.90, 55.23],
        ];
        $find = $db->prepare('SELECT product_id FROM eshop_products WHERE sku=?');
        foreach ($ng as $sku => [$retail, $member]) {
            $find->bind_param('s', $sku);
            $find->execute();
            foreach ($find->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
                migration_exec($db, 'INSERT IGNORE INTO m_product_country_prices (product_id,country_code,retail_usd,member_usd,updated_by) VALUES ('
                    .(int)$row['product_id'].",'NG',".number_format($retail, 2, '.', '').','.($member === null ? 'NULL' : number_format($member, 2, '.', '')).",'owner-2026-11-26')");
            }
        }
    },
];
