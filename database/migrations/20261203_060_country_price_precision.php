<?php
declare(strict_types=1);

/*
 * A country's own price is now typed in Admin > Products in that country's currency (what its shoppers see) and
 * stored in US dollars at the country's sales rate. Two decimal places would move a typed ₦47,500 to ₦47,505 on the
 * way back, so the two price columns keep six. Values already stored are unchanged. Safe to run again.
 */

return [
    'version' => '20261203_060',
    'description' => 'country prices keep six decimal places, so a price typed in naira is shown exactly',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_product_country_prices')) return;
        $res = $db->query("SELECT COLUMN_NAME, NUMERIC_SCALE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='m_product_country_prices' AND COLUMN_NAME IN ('retail_usd','member_usd')");
        if (!$res) throw new RuntimeException('country price columns could not be read: '.$db->error);
        $change = false;
        while ($row = $res->fetch_assoc()) if ((int)$row['NUMERIC_SCALE'] < 6) $change = true;
        if (!$change) return;
        migration_exec($db, 'ALTER TABLE m_product_country_prices MODIFY retail_usd DECIMAL(16,6) NULL, MODIFY member_usd DECIMAL(16,6) NULL');
    },
];
