<?php
declare(strict_types=1);

return [
    'version' => '20260724_005',
    'description' => 'move remaining modern runtime tables out of request traffic',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_addresses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id VARCHAR(110) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  label VARCHAR(60) NOT NULL DEFAULT '',
  name VARCHAR(190) NOT NULL DEFAULT '',
  line1 VARCHAR(190) NOT NULL DEFAULT '',
  line2 VARCHAR(120) NOT NULL DEFAULT '',
  city VARCHAR(120) NOT NULL DEFAULT '',
  state VARCHAR(80) NOT NULL DEFAULT '',
  zip VARCHAR(30) NOT NULL DEFAULT '',
  country VARCHAR(60) NOT NULL DEFAULT 'US',
  phone VARCHAR(60) NOT NULL DEFAULT '',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_address_user (user_id),
  KEY k_address_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_payout_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id VARCHAR(110) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  paypal_email VARCHAR(190) NOT NULL DEFAULT '',
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'requested',
  note VARCHAR(190) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  KEY k_payout_user (user_id, status),
  KEY k_payout_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NULL,
  event_id VARCHAR(64) NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  product_id INT NOT NULL DEFAULT 0,
  value DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency VARCHAR(8) NOT NULL DEFAULT 'USD',
  props_json TEXT NULL,
  source VARCHAR(10) NOT NULL DEFAULT 'web',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_event_name (name, created_at),
  KEY k_event_email (email, created_at),
  KEY k_event_dedupe (event_id, source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_errors (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(300) NULL,
  message VARCHAR(500) NULL,
  file VARCHAR(300) NULL,
  line INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_error_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        foreach ([
            'cancel_reason' => 'VARCHAR(500) NULL AFTER provider_ref',
            'canceled_at' => 'DATETIME NULL AFTER cancel_reason',
            'updated_at' => 'DATETIME NULL AFTER canceled_at',
        ] as $column => $definition) {
            migration_add_column($db, 'm_subscriptions', $column, $definition);
        }

        if (migration_table_exists($db, 'eshop_products')) {
            migration_add_column($db, 'eshop_products', 'sku', 'VARCHAR(64) NULL');
        }
    },
];
