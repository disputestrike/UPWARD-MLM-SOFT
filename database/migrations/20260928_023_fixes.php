<?php
declare(strict_types=1);

return [
    'version' => '20260928_023',
    'description' => 'fixes package: landing, reviews, claims, offers, sms and otp support',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_landing (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL,
  title VARCHAR(190) NOT NULL DEFAULT '',
  headline VARCHAR(190) NOT NULL DEFAULT '',
  subhead TEXT NULL,
  hero_image VARCHAR(255) NOT NULL DEFAULT '',
  product_id INT NOT NULL DEFAULT 0,
  cta VARCHAR(80) NOT NULL DEFAULT 'Shop now',
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_m_landing_slug (slug),
  KEY k_m_landing_status (status, created_at),
  KEY k_m_landing_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL DEFAULT 0,
  name VARCHAR(120) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  rating TINYINT UNSIGNED NOT NULL DEFAULT 0,
  title VARCHAR(190) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  verified TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_m_reviews_product_status (product_id, status, created_at),
  KEY k_m_reviews_status (status, id),
  KEY k_m_reviews_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_claims (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  claim TEXT NOT NULL,
  product_id INT NOT NULL DEFAULT 0,
  category VARCHAR(80) NOT NULL DEFAULT '',
  evidence TEXT NULL,
  placement VARCHAR(120) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  reviewer VARCHAR(110) NOT NULL DEFAULT '',
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_m_claims_status (status, product_id),
  KEY k_m_claims_product (product_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_offers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(24) NOT NULL,
  name VARCHAR(190) NOT NULL DEFAULT '',
  trigger_product INT NOT NULL DEFAULT 0,
  target_product INT NOT NULL DEFAULT 0,
  discount_pct INT NOT NULL DEFAULT 0,
  min_qty INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_m_offers_type_active (type, active, trigger_product),
  KEY k_m_offers_target (target_product)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        /* Rows saved by the earlier admin page under its old type names keep working. */
        migration_exec($db, "UPDATE m_offers SET type='cross_sell' WHERE type IN ('cross-sell','crosssell')");
        migration_exec($db, "UPDATE m_offers SET type='qty_break' WHERE type IN ('volume','qty-break','volume discount','volume_discount')");

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_sms_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(32) NOT NULL,
  purpose VARCHAR(40) NOT NULL DEFAULT '',
  provider VARCHAR(40) NOT NULL DEFAULT 'log',
  status VARCHAR(32) NOT NULL DEFAULT '',
  provider_ref VARCHAR(190) NOT NULL DEFAULT '',
  error TEXT NULL,
  message_redacted TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_m_sms_log_phone (phone, purpose, created_at),
  KEY k_m_sms_log_status (provider, status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_otp_codes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(32) NOT NULL,
  purpose VARCHAR(40) NOT NULL DEFAULT '',
  code_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_m_otp_lookup (phone, purpose, created_at),
  KEY k_m_otp_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_verified_phones (
  phone VARCHAR(32) NOT NULL PRIMARY KEY,
  user_id VARCHAR(110) NOT NULL,
  verified_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_m_verified_phones_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, "INSERT IGNORE INTO m_settings (setting_key,value_json,updated_by)
            VALUES ('auth.require_phone_otp','\"0\"','migration-20260928_023')");

        if (migration_table_exists($db, 'guest_registration')) {
            migration_add_column($db, 'guest_registration', 'phone', "VARCHAR(32) NOT NULL DEFAULT ''");
            migration_add_column($db, 'guest_registration', 'phone_verified_at', 'DATETIME NULL');
            migration_add_index($db, 'guest_registration', 'k_guest_phone', 'KEY k_guest_phone (phone)');
        }
    },
];
