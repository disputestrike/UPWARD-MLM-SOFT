<?php
declare(strict_types=1);

return [
    'version' => '20260724_002',
    'description' => 'inventory reservations and financial reconciliation',
    'up' => static function (mysqli $db): void {
        migration_add_column($db, 'm_orders', 'amount_refunded', 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER amount_captured');
        migration_add_column($db, 'm_orders', 'stock_reversed', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER stock_applied');
        migration_add_column($db, 'm_orders', 'payment_capture_key', "VARCHAR(120) GENERATED ALWAYS AS (CASE WHEN payment_provider<>'' AND paypal_capture_id<>'' THEN CONCAT(payment_provider,':',paypal_capture_id) ELSE NULL END) STORED AFTER stock_reversed");
        migration_add_index($db, 'm_orders', 'uq_order_ref', 'UNIQUE KEY uq_order_ref (ref)');
        migration_add_index($db, 'm_orders', 'uq_payment_capture_key', 'UNIQUE KEY uq_payment_capture_key (payment_capture_key)');
        migration_add_index($db, 'm_orders', 'k_financial_review', 'KEY k_financial_review (payment_status, amount_refunded, created_at)');

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_inventory_reservations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_intent_id BIGINT UNSIGNED NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'held',
  held_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  consumed_at DATETIME NULL,
  released_at DATETIME NULL,
  UNIQUE KEY uq_inventory_intent_product (payment_intent_id, product_id),
  KEY k_inventory_expiry (status, expires_at),
  KEY k_inventory_product (product_id, status),
  CONSTRAINT fk_inventory_payment_intent
    FOREIGN KEY (payment_intent_id) REFERENCES m_payment_intents(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_payment_adjustments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(24) NOT NULL,
  provider VARCHAR(32) NOT NULL,
  provider_event_id VARCHAR(127) NOT NULL,
  provider_adjustment_id VARCHAR(80) NOT NULL DEFAULT '',
  kind VARCHAR(32) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL,
  outcome VARCHAR(40) NOT NULL DEFAULT 'recorded',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payment_adjustment_event (provider, provider_event_id),
  KEY k_payment_adjustment_order (order_ref, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_financial_actions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  action_ref VARCHAR(40) NOT NULL,
  order_ref VARCHAR(24) NOT NULL,
  action_type VARCHAR(32) NOT NULL,
  requested_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  reason VARCHAR(500) NOT NULL DEFAULT '',
  status VARCHAR(24) NOT NULL DEFAULT 'requested',
  requested_by VARCHAR(110) NOT NULL,
  approved_by VARCHAR(110) NOT NULL DEFAULT '',
  rejected_by VARCHAR(110) NOT NULL DEFAULT '',
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  provider_ref VARCHAR(127) NOT NULL DEFAULT '',
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  approved_at DATETIME NULL,
  executed_at DATETIME NULL,
  rejected_at DATETIME NULL,
  UNIQUE KEY uq_financial_action_ref (action_ref),
  KEY k_financial_action_order (order_ref, status),
  KEY k_financial_action_queue (status, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    },
];
