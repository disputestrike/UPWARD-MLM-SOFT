<?php
declare(strict_types=1);

/*
 * The welcome offer: an email address earns a code for the first order. A promo code can now be marked
 * first_order_only (it is refused when the email already has a paid order), and the code WELCOME15 (15% off,
 * no banner label, first order only) is created where it does not exist. The code the site offers is the
 * switch value WELCOME_OFFER_CODE (Admin > Switches); the percent is edited in Admin > Promos.
 */

return [
    'version' => '20261013_036',
    'description' => 'welcome offer: first-order promo codes and the WELCOME15 code',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_promos')) return;
        migration_add_column($db, 'm_promos', 'first_order_only', 'TINYINT(1) NOT NULL DEFAULT 0');
        $has = $db->query("SELECT 1 FROM m_promos WHERE code='WELCOME15' LIMIT 1");
        if ($has && !$has->fetch_row()) {
            migration_exec($db, "INSERT INTO m_promos (code,kind,value,label,min_subtotal,active,first_order_only) VALUES ('WELCOME15','percent',15,'',0,1,1)");
        }
        /* the switch value that names the code, saved where nothing is saved yet (the seed only runs on a fresh database) */
        if (migration_table_exists($db, 'm_settings')) {
            $saved = $db->query("SELECT 1 FROM m_settings WHERE setting_key='ops.welcome_offer_code' LIMIT 1");
            if ($saved && !$saved->fetch_row()) migration_exec($db, "INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('ops.welcome_offer_code','\"WELCOME15\"','migration-036')");
        }
    },
];
