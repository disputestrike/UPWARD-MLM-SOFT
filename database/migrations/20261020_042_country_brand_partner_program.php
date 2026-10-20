<?php
declare(strict_types=1);

/*
 * Which countries run the Brand Partner (MLM) program. The owner, 2026-10-19: MLM only in Nigeria; the United States and
 * every other country buy retail, and the website shows no MLM except to visitors in a program country. A sale in a
 * country without the program earns no PV and no commission. Switched per country in Admin > Countries.
 */

return [
    'version' => '20261020_042',
    'description' => 'countries: the Brand Partner program per country (Nigeria on, all others off)',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_countries')) return;
        if (!migration_column_exists($db, 'm_countries', 'brand_partner_program')) {
            migration_add_column($db, 'm_countries', 'brand_partner_program', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER enabled');
            if (!$db->query("UPDATE m_countries SET brand_partner_program=1 WHERE country_code='NG'")) throw new RuntimeException('Could not switch the Brand Partner program on for Nigeria: '.$db->error);
        }
    },
];
