<?php
declare(strict_types=1);

return [
    'version' => '20260829_011',
    'description' => 'operations control layer for operators payments refunds fulfillment and reconciliation',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_admin_operators (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  operator_id VARCHAR(110) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL DEFAULT '',
  role VARCHAR(32) NOT NULL DEFAULT 'viewer',
  warehouse_scope VARCHAR(80) NOT NULL DEFAULT '',
  status VARCHAR(24) NOT NULL DEFAULT 'invited',
  mfa_secret_encrypted TEXT NULL,
  session_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
  invited_by VARCHAR(110) NOT NULL,
  activated_at DATETIME NULL,
  last_login_at DATETIME NULL,
  disabled_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admin_operator_id (operator_id),
  UNIQUE KEY uq_admin_operator_email (email),
  KEY k_admin_operator_status (status,role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_admin_operator_invites (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  operator_id VARCHAR(110) NOT NULL,
  token_sha256 CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admin_invite_token (token_sha256),
  KEY k_admin_invite_operator (operator_id,used_at,expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_manual_payment_submissions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  submission_ref VARCHAR(40) NOT NULL,
  order_ref VARCHAR(24) NOT NULL,
  submitted_by VARCHAR(110) NOT NULL,
  provider VARCHAR(40) NOT NULL,
  transaction_ref VARCHAR(190) NOT NULL,
  transaction_ref_normalized VARCHAR(190) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  payer_name VARCHAR(190) NOT NULL DEFAULT '',
  proof_file VARCHAR(190) NOT NULL,
  proof_sha256 CHAR(64) NOT NULL,
  proof_mime VARCHAR(80) NOT NULL,
  proof_size INT UNSIGNED NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'submitted',
  verification_method VARCHAR(40) NOT NULL DEFAULT '',
  verification_reference VARCHAR(190) NOT NULL DEFAULT '',
  verification_note VARCHAR(500) NOT NULL DEFAULT '',
  verified_by VARCHAR(110) NOT NULL DEFAULT '',
  applied_by VARCHAR(110) NOT NULL DEFAULT '',
  rejected_by VARCHAR(110) NOT NULL DEFAULT '',
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verified_at DATETIME NULL,
  applied_at DATETIME NULL,
  rejected_at DATETIME NULL,
  row_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
  UNIQUE KEY uq_manual_submission_ref (submission_ref),
  UNIQUE KEY uq_manual_provider_transaction (provider,transaction_ref_normalized),
  UNIQUE KEY uq_manual_proof_hash (proof_sha256),
  KEY k_manual_payment_order (order_ref,status),
  KEY k_manual_payment_queue (status,submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_fulfillment_actions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  action_ref VARCHAR(40) NOT NULL,
  order_ref VARCHAR(24) NOT NULL,
  warehouse_scope VARCHAR(80) NOT NULL DEFAULT '',
  action_type VARCHAR(32) NOT NULL,
  from_stage VARCHAR(32) NOT NULL DEFAULT '',
  to_stage VARCHAR(32) NOT NULL DEFAULT '',
  carrier VARCHAR(60) NOT NULL DEFAULT '',
  tracking_number VARCHAR(120) NOT NULL DEFAULT '',
  note VARCHAR(500) NOT NULL DEFAULT '',
  actor_id VARCHAR(110) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_fulfillment_action_ref (action_ref),
  KEY k_fulfillment_order (order_ref,created_at),
  KEY k_fulfillment_scope (warehouse_scope,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_pickup_redemptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(24) NOT NULL,
  warehouse_scope VARCHAR(80) NOT NULL DEFAULT '',
  token_sha256 CHAR(64) NOT NULL,
  issued_by VARCHAR(110) NOT NULL,
  redeemed_by VARCHAR(110) NOT NULL DEFAULT '',
  expires_at DATETIME NOT NULL,
  redeemed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pickup_order (order_ref),
  UNIQUE KEY uq_pickup_token (token_sha256),
  KEY k_pickup_expiry (redeemed_at,expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_return_authorizations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rma_ref VARCHAR(40) NOT NULL,
  order_ref VARCHAR(24) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'requested',
  requested_by VARCHAR(110) NOT NULL,
  approved_by VARCHAR(110) NOT NULL DEFAULT '',
  rejected_by VARCHAR(110) NOT NULL DEFAULT '',
  received_by VARCHAR(110) NOT NULL DEFAULT '',
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  approved_at DATETIME NULL,
  rejected_at DATETIME NULL,
  received_at DATETIME NULL,
  UNIQUE KEY uq_rma_ref (rma_ref),
  KEY k_rma_order (order_ref,status),
  KEY k_rma_queue (status,requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_reconciliation_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_ref VARCHAR(40) NOT NULL,
  business_date DATE NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'running',
  exception_count INT UNSIGNED NOT NULL DEFAULT 0,
  critical_count INT UNSIGNED NOT NULL DEFAULT 0,
  summary_json JSON NOT NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  UNIQUE KEY uq_reconciliation_run_ref (run_ref),
  UNIQUE KEY uq_reconciliation_business_date (business_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_reconciliation_exceptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_ref VARCHAR(40) NOT NULL,
  exception_type VARCHAR(60) NOT NULL,
  severity VARCHAR(16) NOT NULL DEFAULT 'warning',
  entity_ref VARCHAR(190) NOT NULL DEFAULT '',
  detail_json JSON NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'open',
  resolved_by VARCHAR(110) NOT NULL DEFAULT '',
  resolved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_reconciliation_run (run_ref,severity),
  KEY k_reconciliation_open (status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_add_column($db, 'm_orders', 'payment_reference', "VARCHAR(190) NOT NULL DEFAULT '' AFTER paypal_capture_id");
        migration_add_column($db, 'm_orders', 'fulfillment_location', "VARCHAR(80) NOT NULL DEFAULT '' AFTER carrier");
        migration_add_column($db, 'm_orders', 'fulfillment_stage', "VARCHAR(32) NOT NULL DEFAULT 'unassigned' AFTER fulfillment_location");
        migration_add_index($db, 'm_orders', 'k_fulfillment_location', 'KEY k_fulfillment_location (fulfillment_location,fulfillment_stage,created_at)');

        migration_add_column($db, 'm_financial_actions', 'executed_by', "VARCHAR(110) NOT NULL DEFAULT '' AFTER provider_ref");
        migration_add_column($db, 'm_financial_actions', 'execution_error', "VARCHAR(500) NOT NULL DEFAULT '' AFTER executed_by");
        migration_add_column($db, 'm_financial_actions', 'execution_attempts', 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER execution_error');
        migration_add_column($db, 'm_financial_actions', 'row_version', 'BIGINT UNSIGNED NOT NULL DEFAULT 1 AFTER execution_attempts');
        migration_add_index($db, 'm_payment_adjustments', 'uq_payment_adjustment_provider_ref', 'UNIQUE KEY uq_payment_adjustment_provider_ref (provider,provider_adjustment_id)');
    },
];
