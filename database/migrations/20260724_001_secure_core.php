<?php
declare(strict_types=1);

return [
    'version' => '20260724_001',
    'description' => 'secure order and payment reconciliation core',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_orders (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ref VARCHAR(24) NOT NULL,
  user_id VARCHAR(110) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL,
  name VARCHAR(190) NOT NULL DEFAULT '',
  phone VARCHAR(60) NOT NULL DEFAULT '',
  address TEXT,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  shipping DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax DECIMAL(12,2) NOT NULL DEFAULT 0,
  tax_state VARCHAR(8) NOT NULL DEFAULT '',
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  code VARCHAR(40) NOT NULL DEFAULT '',
  is_subscription TINYINT(1) NOT NULL DEFAULT 0,
  source VARCHAR(60) NOT NULL DEFAULT 'web',
  status VARCHAR(20) NOT NULL DEFAULT 'reserved',
  tracking_number VARCHAR(120) NOT NULL DEFAULT '',
  carrier VARCHAR(60) NOT NULL DEFAULT '',
  shipped_at DATETIME NULL,
  utm_source VARCHAR(120) NOT NULL DEFAULT '',
  utm_medium VARCHAR(120) NOT NULL DEFAULT '',
  utm_campaign VARCHAR(120) NOT NULL DEFAULT '',
  utm_content VARCHAR(120) NOT NULL DEFAULT '',
  utm_term VARCHAR(120) NOT NULL DEFAULT '',
  referrer VARCHAR(300) NOT NULL DEFAULT '',
  landing VARCHAR(200) NOT NULL DEFAULT '',
  paypal_order_id VARCHAR(80) NOT NULL DEFAULT '',
  paypal_capture_id VARCHAR(80) NOT NULL DEFAULT '',
  stock_applied TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_email (email),
  KEY k_ref (ref),
  KEY k_ppoid (paypal_order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_order_items (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL DEFAULT 0,
  name VARCHAR(190) NOT NULL DEFAULT '',
  qty INT NOT NULL DEFAULT 1,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_sub TINYINT(1) NOT NULL DEFAULT 0,
  KEY k_order (order_id),
  CONSTRAINT fk_m_order_items_order
    FOREIGN KEY (order_id) REFERENCES m_orders(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_add_column($db, 'm_orders', 'currency', "CHAR(3) NOT NULL DEFAULT 'USD' AFTER total");
        migration_add_column($db, 'm_orders', 'amount_expected', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER currency');
        migration_add_column($db, 'm_orders', 'amount_captured', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER amount_expected');
        migration_add_column($db, 'm_orders', 'payment_provider', "VARCHAR(32) NOT NULL DEFAULT '' AFTER amount_captured");
        migration_add_column($db, 'm_orders', 'payment_status', "VARCHAR(32) NOT NULL DEFAULT 'unpaid' AFTER payment_provider");
        migration_add_column($db, 'm_orders', 'paid_at', 'DATETIME NULL AFTER payment_status');
        migration_add_column($db, 'm_orders', 'row_version', 'INT UNSIGNED NOT NULL DEFAULT 1 AFTER paid_at');
        migration_add_index($db, 'm_orders', 'k_payment_status', 'KEY k_payment_status (payment_status, created_at)');
        migration_add_index($db, 'm_orders', 'k_capture_id', 'KEY k_capture_id (paypal_capture_id)');

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_payment_intents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  intent_ref VARCHAR(40) NOT NULL,
  order_ref VARCHAR(24) NOT NULL,
  provider VARCHAR(32) NOT NULL,
  provider_order_id VARCHAR(80) NULL,
  provider_capture_id VARCHAR(80) NULL,
  idempotency_key CHAR(64) NOT NULL,
  expected_amount DECIMAL(12,2) NOT NULL,
  captured_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL,
  cart_snapshot JSON NOT NULL,
  customer_snapshot JSON NOT NULL,
  attribution_snapshot JSON NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'created',
  failure_code VARCHAR(80) NOT NULL DEFAULT '',
  expires_at DATETIME NOT NULL,
  captured_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payment_intent_ref (intent_ref),
  UNIQUE KEY uq_payment_order_ref (order_ref),
  UNIQUE KEY uq_payment_idempotency (idempotency_key),
  UNIQUE KEY uq_payment_provider_order (provider, provider_order_id),
  UNIQUE KEY uq_payment_provider_capture (provider, provider_capture_id),
  KEY k_payment_intent_status (status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_payment_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  provider VARCHAR(32) NOT NULL,
  event_id VARCHAR(127) NOT NULL,
  event_type VARCHAR(80) NOT NULL,
  provider_order_id VARCHAR(80) NOT NULL DEFAULT '',
  provider_capture_id VARCHAR(80) NOT NULL DEFAULT '',
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT '',
  payload_sha256 CHAR(64) NOT NULL,
  outcome VARCHAR(40) NOT NULL DEFAULT 'received',
  detail_code VARCHAR(80) NOT NULL DEFAULT '',
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at DATETIME NULL,
  UNIQUE KEY uq_payment_event (provider, event_id),
  KEY k_payment_event_order (provider, provider_order_id),
  KEY k_payment_event_capture (provider, provider_capture_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_order_state_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(24) NOT NULL,
  from_status VARCHAR(32) NOT NULL DEFAULT '',
  to_status VARCHAR(32) NOT NULL,
  reason VARCHAR(80) NOT NULL,
  actor_type VARCHAR(32) NOT NULL DEFAULT 'system',
  actor_id VARCHAR(110) NOT NULL DEFAULT '',
  payment_event_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_order_state_ref (order_ref, created_at),
  KEY k_order_state_payment_event (payment_event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_subscriptions (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id VARCHAR(110) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  interval_days INT NOT NULL DEFAULT 30,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  next_ship DATE NULL,
  provider VARCHAR(40) NOT NULL DEFAULT '',
  provider_ref VARCHAR(120) NOT NULL DEFAULT '',
  cancel_reason VARCHAR(500) NULL,
  canceled_at DATETIME NULL,
  updated_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_subscription_user (user_id, status),
  KEY k_subscription_due (status, next_ship)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_commissions (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(24) NOT NULL,
  buyer_id VARCHAR(110) NOT NULL DEFAULT '',
  buyer_email VARCHAR(190) NOT NULL DEFAULT '',
  referrer_id VARCHAR(110) NOT NULL DEFAULT '',
  referrer_type VARCHAR(20) NOT NULL DEFAULT '',
  base DECIMAL(12,2) NOT NULL DEFAULT 0,
  rate DECIMAL(6,4) NOT NULL DEFAULT 0,
  amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(16) NOT NULL DEFAULT 'none',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  UNIQUE KEY uq_commission_order (order_ref),
  KEY k_commission_ref (referrer_id),
  KEY k_commission_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    },
];
