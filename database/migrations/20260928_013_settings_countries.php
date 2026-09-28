<?php
declare(strict_types=1);

/*
 * Admin-editable settings and Country Management.
 *
 * m_settings holds every value the owner changes from the admin back end (discounts,
 * bank details, feature choices); every change is written to m_settings_audit with
 * who, when, the old value and the new one.
 *
 * m_countries is Country Management: each country has its currency, a SALES rate
 * (local currency per US dollar of price) and a COMMISSION rate (local currency per
 * point / US dollar of commission). They are deliberately separate numbers: Nigeria
 * sells at NGN1,500 per $1 and pays commission at NGN1,000 per point.
 *
 * m_orders gains the country, both rates and the price channel in force when the order
 * was placed. They are frozen on the order and never recomputed.
 */

return [
    'version' => '20260928_013',
    'description' => 'admin settings with audit, country management rates, frozen order rates',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_settings (
  setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
  value_json TEXT NOT NULL,
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_settings_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(80) NOT NULL,
  old_value_json TEXT NULL,
  new_value_json TEXT NOT NULL,
  changed_by VARCHAR(110) NOT NULL,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_settings_audit_key (setting_key,changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_countries (
  country_code CHAR(2) NOT NULL PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  currency CHAR(3) NOT NULL,
  currency_symbol VARCHAR(8) NOT NULL DEFAULT '',
  sales_rate DECIMAL(14,4) NOT NULL DEFAULT 1,
  commission_rate DECIMAL(14,4) NOT NULL DEFAULT 1,
  payout_minimum_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  shipping_flat_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  free_shipping_threshold_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  vat_rate DECIMAL(6,3) NOT NULL DEFAULT 0,
  enabled TINYINT NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 100,
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_country_enabled (enabled,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_country_rate_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  country_code CHAR(2) NOT NULL,
  sales_rate DECIMAL(14,4) NOT NULL,
  commission_rate DECIMAL(14,4) NOT NULL,
  changed_by VARCHAR(110) NOT NULL,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_country_rate_history (country_code,changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        /* Seed: the United States at par, Nigeria at the owner's two rates. Existing rows are left alone. */
        migration_exec($db, "INSERT IGNORE INTO m_countries
            (country_code,name,currency,currency_symbol,sales_rate,commission_rate,payout_minimum_local,vat_rate,enabled,sort_order,updated_by)
            VALUES ('US','United States','USD','$',1,1,50,0,1,10,'migration-20260928_013'),
                   ('NG','Nigeria','NGN','₦',1500,1000,25000,7.5,1,20,'migration-20260928_013')");
        migration_exec($db, "INSERT IGNORE INTO m_settings (setting_key,value_json,updated_by)
            VALUES ('default_country','\"US\"','migration-20260928_013')");

        if (migration_table_exists($db, 'm_orders')) {
            migration_add_column($db, 'm_orders', 'country_code', "CHAR(2) NOT NULL DEFAULT 'US'");
            migration_add_column($db, 'm_orders', 'sales_rate', 'DECIMAL(14,4) NOT NULL DEFAULT 1');
            migration_add_column($db, 'm_orders', 'commission_rate', 'DECIMAL(14,4) NOT NULL DEFAULT 1');
            migration_add_column($db, 'm_orders', 'price_channel', "VARCHAR(24) NOT NULL DEFAULT 'retail'");
            /* The Brand Partner (stockist) who handed the order to its buyer, when a stockist delivered it. */
            migration_add_column($db, 'm_orders', 'fulfillment_stockist_id', "VARCHAR(110) NOT NULL DEFAULT ''");
        }
    },
];
