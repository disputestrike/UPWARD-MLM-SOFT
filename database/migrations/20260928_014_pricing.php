<?php
declare(strict_types=1);

/*
 * Pricing: channel prices, packs, retail-customer ownership, country audit.
 *
 * Catalogue prices stay in US dollars. A line's price depends on who buys and how:
 *   retail              price ($30)
 *   customer_smartship  price less the customer Smartship percent (setting)
 *   member_placed       dp, the member price ($25), placed for a Brand Partner by the office
 *   member_online       dp less the online percent (setting)
 *   member_smartship    dp less the Smartship percent (setting)
 * The local amount is the dollar price times the country's sales rate.
 *
 * eshop_products gains is_pack and pack_pv. A pack is one product (Starter, Standard,
 * Premium) whose PV is pack_pv. The member price (dp), the extra photos and product_type
 * already exist in the imported catalogue; they are added only when a catalogue lacks them.
 * A fresh database has no eshop_products (products are added in admin), so those steps skip.
 *
 * m_order_items gains is_pack and the line's price channel, frozen at order time.
 *
 * m_customer_sponsors records which Brand Partner owns a retail customer: the first
 * referral (link /m/r.php?u=<member id> or ?ref=<member id>) wins, and the row is locked
 * when the customer's first paid order is credited to that Brand Partner.
 *
 * m_country_rate_history gains the previous rates and a JSON list of every field changed,
 * so one history row explains each saved change, with its required reason.
 */

return [
    'version' => '20260928_014',
    'description' => 'pricing channels, packs, retail customer ownership, country change history',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_customer_sponsors (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  user_id VARCHAR(110) NOT NULL DEFAULT '',
  sponsor_member_id VARCHAR(110) NOT NULL,
  source VARCHAR(24) NOT NULL DEFAULT 'referral_link',
  first_touch_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  locked_at DATETIME NULL,
  locked_order_ref VARCHAR(24) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_customer_sponsor_email (email),
  KEY k_customer_sponsor_user (user_id),
  KEY k_customer_sponsor_member (sponsor_member_id, first_touch_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        if (migration_table_exists($db, 'm_country_rate_history')) {
            migration_add_column($db, 'm_country_rate_history', 'old_sales_rate', 'DECIMAL(14,4) NULL');
            migration_add_column($db, 'm_country_rate_history', 'old_commission_rate', 'DECIMAL(14,4) NULL');
            migration_add_column($db, 'm_country_rate_history', 'changes_json', 'TEXT NULL');
        }

        if (migration_table_exists($db, 'm_orders')) {
            migration_add_index($db, 'm_orders', 'k_orders_comp_sponsor', 'KEY k_orders_comp_sponsor (compensation_sponsor_id, created_at)');
        }

        if (migration_table_exists($db, 'm_order_items')) {
            migration_add_column($db, 'm_order_items', 'is_pack', 'TINYINT(1) NOT NULL DEFAULT 0');
            migration_add_column($db, 'm_order_items', 'price_channel', "VARCHAR(24) NOT NULL DEFAULT ''");
        }

        if (migration_table_exists($db, 'eshop_products')) {
            migration_add_column($db, 'eshop_products', 'is_pack', 'TINYINT(1) NOT NULL DEFAULT 0');
            migration_add_column($db, 'eshop_products', 'pack_pv', 'DECIMAL(14,4) NOT NULL DEFAULT 0');
            migration_add_column($db, 'eshop_products', 'dp', 'DOUBLE NOT NULL DEFAULT 0');
            migration_add_column($db, 'eshop_products', 'image_2', "VARCHAR(225) NOT NULL DEFAULT ''");
            migration_add_column($db, 'eshop_products', 'image_3', "VARCHAR(225) NOT NULL DEFAULT ''");
            migration_add_column($db, 'eshop_products', 'image_4', "VARCHAR(225) NOT NULL DEFAULT ''");
            migration_add_column($db, 'eshop_products', 'product_type', 'INT NOT NULL DEFAULT 0');
        }
    },
];
