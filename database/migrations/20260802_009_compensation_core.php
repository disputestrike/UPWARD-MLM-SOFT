<?php
declare(strict_types=1);

return [
    'version' => '20260802_009',
    'description' => 'additive legacy preservation and modern compensation core',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_legacy_import_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_ref VARCHAR(80) NOT NULL,
  mode VARCHAR(16) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'running',
  source_schema_name VARCHAR(128) NOT NULL,
  source_counts JSON NOT NULL,
  target_counts JSON NULL,
  source_digest CHAR(64) NOT NULL DEFAULT '',
  target_digest CHAR(64) NOT NULL DEFAULT '',
  exception_count INT UNSIGNED NOT NULL DEFAULT 0,
  started_by VARCHAR(110) NOT NULL DEFAULT 'system',
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  UNIQUE KEY uq_legacy_import_run (run_ref),
  KEY k_legacy_import_status (status, started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_legacy_record_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_ref VARCHAR(80) NOT NULL,
  source_table VARCHAR(80) NOT NULL,
  source_pk VARCHAR(190) NOT NULL,
  subject_id VARCHAR(110) NOT NULL DEFAULT '',
  record_sha256 CHAR(64) NOT NULL,
  payload_json JSON NOT NULL,
  captured_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_legacy_record_version (source_table, source_pk, record_sha256),
  KEY k_legacy_record_run (run_ref, source_table),
  KEY k_legacy_record_subject (subject_id, source_table)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_people (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  person_ref VARCHAR(40) NOT NULL,
  account_kind VARCHAR(24) NOT NULL,
  legacy_distributor_id VARCHAR(110) NULL,
  legacy_customer_source VARCHAR(24) NULL,
  legacy_customer_id VARCHAR(110) NULL,
  canonical_email VARCHAR(190) NOT NULL DEFAULT '',
  email_sha256 CHAR(64) NOT NULL DEFAULT '',
  display_name VARCHAR(190) NOT NULL DEFAULT '',
  phone VARCHAR(60) NOT NULL DEFAULT '',
  current_rank INT UNSIGNED NOT NULL DEFAULT 0,
  commission_eligible TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(24) NOT NULL DEFAULT 'active',
  link_status VARCHAR(24) NOT NULL DEFAULT 'source_verified',
  source_record_sha256 CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_people_ref (person_ref),
  UNIQUE KEY uq_people_distributor (legacy_distributor_id),
  UNIQUE KEY uq_people_customer (legacy_customer_source, legacy_customer_id),
  KEY k_people_email_hash (email_sha256),
  KEY k_people_kind_status (account_kind, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_account_credentials (
  person_ref VARCHAR(40) NOT NULL PRIMARY KEY,
  password_hash VARCHAR(255) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'active',
  email_verified_at DATETIME NOT NULL,
  password_changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_account_credentials_status (status, locked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_account_claim_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  claim_ref VARCHAR(80) NOT NULL,
  person_ref VARCHAR(40) NOT NULL,
  token_sha256 CHAR(64) NOT NULL,
  requested_ip_sha256 CHAR(64) NOT NULL DEFAULT '',
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_account_claim_ref (claim_ref),
  UNIQUE KEY uq_account_claim_token (token_sha256),
  KEY k_account_claim_person (person_ref, used_at, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_sponsor_relationships (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  member_id VARCHAR(110) NOT NULL,
  sponsor_id VARCHAR(110) NOT NULL DEFAULT '',
  source_row_id VARCHAR(190) NOT NULL,
  source_record_sha256 CHAR(64) NOT NULL,
  relationship_status VARCHAR(24) NOT NULL DEFAULT 'active',
  effective_at DATETIME NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sponsor_member (member_id),
  UNIQUE KEY uq_sponsor_source (source_row_id),
  KEY k_sponsor_parent (sponsor_id, member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_sponsor_closure (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  source_row_id VARCHAR(190) NOT NULL,
  member_id VARCHAR(110) NOT NULL,
  ancestor_id VARCHAR(110) NOT NULL,
  depth INT UNSIGNED NOT NULL,
  legacy_leg VARCHAR(24) NOT NULL DEFAULT '',
  source_record_sha256 CHAR(64) NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sponsor_closure_source (source_row_id),
  UNIQUE KEY uq_sponsor_closure_path (member_id, ancestor_id, depth),
  KEY k_sponsor_closure_ancestor (ancestor_id, depth)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_binary_positions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  member_id VARCHAR(110) NOT NULL,
  parent_id VARCHAR(110) NOT NULL DEFAULT '',
  leg VARCHAR(8) NOT NULL DEFAULT '',
  source_row_id VARCHAR(190) NOT NULL,
  source_record_sha256 CHAR(64) NOT NULL,
  position_status VARCHAR(24) NOT NULL DEFAULT 'active',
  effective_at DATETIME NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_binary_member (member_id),
  UNIQUE KEY uq_binary_source (source_row_id),
  KEY k_binary_parent_leg (parent_id, leg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_binary_closure (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  source_row_id VARCHAR(190) NOT NULL,
  member_id VARCHAR(110) NOT NULL,
  ancestor_id VARCHAR(110) NOT NULL,
  leg VARCHAR(8) NOT NULL DEFAULT '',
  depth INT UNSIGNED NOT NULL,
  source_record_sha256 CHAR(64) NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_binary_closure_source (source_row_id),
  UNIQUE KEY uq_binary_closure_path (member_id, ancestor_id, depth),
  KEY k_binary_closure_ancestor (ancestor_id, leg, depth)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_legacy_orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(80) NOT NULL,
  source_table VARCHAR(80) NOT NULL,
  source_row_id VARCHAR(190) NOT NULL,
  legacy_invoice_no VARCHAR(190) NOT NULL,
  purchaser_id VARCHAR(110) NOT NULL DEFAULT '',
  person_ref VARCHAR(40) NOT NULL DEFAULT '',
  channel VARCHAR(24) NOT NULL,
  merchandise_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  shipping_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  total_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  payment_status VARCHAR(32) NOT NULL DEFAULT 'legacy_unknown',
  fulfillment_status VARCHAR(32) NOT NULL DEFAULT 'legacy_unknown',
  tracking_number VARCHAR(190) NOT NULL DEFAULT '',
  purchased_at DATETIME NULL,
  source_record_sha256 CHAR(64) NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_legacy_order_ref (order_ref),
  UNIQUE KEY uq_legacy_order_source (source_table, source_row_id),
  KEY k_legacy_order_invoice (legacy_invoice_no),
  KEY k_legacy_order_purchaser (purchaser_id, purchased_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_legacy_order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  item_ref VARCHAR(80) NOT NULL,
  order_ref VARCHAR(80) NOT NULL,
  source_table VARCHAR(80) NOT NULL,
  source_row_id VARCHAR(190) NOT NULL,
  product_id VARCHAR(110) NOT NULL DEFAULT '',
  product_name VARCHAR(190) NOT NULL DEFAULT '',
  quantity DECIMAL(14,4) NOT NULL DEFAULT 0,
  unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  line_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  line_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  source_record_sha256 CHAR(64) NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_legacy_order_item_ref (item_ref),
  UNIQUE KEY uq_legacy_order_item_source (source_table, source_row_id),
  KEY k_legacy_order_item_order (order_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_legacy_shipments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  shipment_ref VARCHAR(80) NOT NULL,
  source_row_id VARCHAR(190) NOT NULL,
  legacy_invoice_no VARCHAR(190) NOT NULL,
  purchaser_id VARCHAR(110) NOT NULL DEFAULT '',
  carrier VARCHAR(120) NOT NULL DEFAULT '',
  tracking_number VARCHAR(190) NOT NULL DEFAULT '',
  tracking_url VARCHAR(500) NOT NULL DEFAULT '',
  fulfillment_status VARCHAR(32) NOT NULL DEFAULT 'legacy_unknown',
  status_at DATETIME NULL,
  source_record_sha256 CHAR(64) NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_legacy_shipment_ref (shipment_ref),
  UNIQUE KEY uq_legacy_shipment_source (source_row_id),
  KEY k_legacy_shipment_invoice (legacy_invoice_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_legacy_financial_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_ref VARCHAR(80) NOT NULL,
  source_table VARCHAR(80) NOT NULL,
  source_row_id VARCHAR(190) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  transaction_no VARCHAR(190) NOT NULL DEFAULT '',
  entry_type VARCHAR(120) NOT NULL DEFAULT '',
  credit_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  debit_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  legacy_status VARCHAR(24) NOT NULL DEFAULT '',
  occurred_at DATETIME NULL,
  source_record_sha256 CHAR(64) NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_legacy_financial_ref (event_ref),
  UNIQUE KEY uq_legacy_financial_source (source_table, source_row_id),
  KEY k_legacy_financial_participant (participant_id, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_legacy_balances (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  balance_ref VARCHAR(80) NOT NULL,
  source_table VARCHAR(80) NOT NULL,
  source_row_id VARCHAR(190) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  balance_type VARCHAR(40) NOT NULL,
  amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  legacy_status VARCHAR(24) NOT NULL DEFAULT '',
  source_record_sha256 CHAR(64) NOT NULL,
  imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_legacy_balance_ref (balance_ref),
  UNIQUE KEY uq_legacy_balance_source (source_table, source_row_id),
  KEY k_legacy_balance_participant (participant_id, balance_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_compensation_periods (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  period_ref VARCHAR(80) NOT NULL,
  period_type VARCHAR(16) NOT NULL DEFAULT 'weekly',
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  plan_version VARCHAR(80) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'draft',
  source_digest CHAR(64) NOT NULL DEFAULT '',
  award_digest CHAR(64) NOT NULL DEFAULT '',
  gross_awards DECIMAL(14,2) NOT NULL DEFAULT 0,
  award_count INT UNSIGNED NOT NULL DEFAULT 0,
  calculated_by VARCHAR(110) NOT NULL DEFAULT '',
  approved_by VARCHAR(110) NOT NULL DEFAULT '',
  posted_by VARCHAR(110) NOT NULL DEFAULT '',
  calculated_at DATETIME NULL,
  approved_at DATETIME NULL,
  posted_at DATETIME NULL,
  closed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comp_period_ref (period_ref),
  UNIQUE KEY uq_comp_period_window (period_type, starts_at, ends_at, plan_version),
  KEY k_comp_period_status (status, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_rank_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rank_event_ref VARCHAR(100) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  previous_rank INT UNSIGNED NOT NULL DEFAULT 0,
  achieved_rank INT UNSIGNED NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'verified',
  evidence_sha256 CHAR(64) NOT NULL,
  achieved_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rank_event_ref (rank_event_ref),
  UNIQUE KEY uq_rank_participant_level (participant_id, achieved_rank),
  KEY k_rank_event_period (achieved_at, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_compensation_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_ref VARCHAR(100) NOT NULL,
  order_ref VARCHAR(80) NOT NULL DEFAULT '',
  purchaser_id VARCHAR(110) NOT NULL DEFAULT '',
  sponsor_id VARCHAR(110) NOT NULL DEFAULT '',
  event_type VARCHAR(32) NOT NULL,
  commissionable_sales DECIMAL(14,2) NOT NULL DEFAULT 0,
  commissionable_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  status VARCHAR(24) NOT NULL DEFAULT 'captured',
  related_event_ref VARCHAR(100) NOT NULL DEFAULT '',
  source VARCHAR(32) NOT NULL DEFAULT 'modern_order',
  source_digest CHAR(64) NOT NULL,
  occurred_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comp_event_ref (event_ref),
  KEY k_comp_event_order (order_ref, status),
  KEY k_comp_event_period (occurred_at, status),
  KEY k_comp_event_purchaser (purchaser_id, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_compensation_awards (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  award_ref VARCHAR(120) NOT NULL,
  period_ref VARCHAR(80) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  source_event_ref VARCHAR(100) NOT NULL DEFAULT '',
  source_participant_id VARCHAR(110) NOT NULL DEFAULT '',
  bonus_type VARCHAR(40) NOT NULL,
  bonus_level INT UNSIGNED NOT NULL DEFAULT 0,
  base_amount DECIMAL(14,4) NOT NULL DEFAULT 0,
  rate DECIMAL(9,6) NOT NULL DEFAULT 0,
  gross_amount DECIMAL(14,2) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'held',
  available_at DATETIME NULL,
  metadata_json JSON NULL,
  metadata_sha256 CHAR(64) NOT NULL DEFAULT '',
  reversed_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comp_award_ref (award_ref),
  KEY k_comp_award_period (period_ref, status),
  KEY k_comp_award_participant (participant_id, status, available_at),
  KEY k_comp_award_event (source_event_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_compensation_ledger (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entry_ref VARCHAR(120) NOT NULL,
  award_ref VARCHAR(120) NOT NULL DEFAULT '',
  period_ref VARCHAR(80) NOT NULL DEFAULT '',
  participant_id VARCHAR(110) NOT NULL,
  event_type VARCHAR(32) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  held_delta DECIMAL(14,2) NOT NULL DEFAULT 0,
  available_delta DECIMAL(14,2) NOT NULL DEFAULT 0,
  reserved_delta DECIMAL(14,2) NOT NULL DEFAULT 0,
  liability_delta DECIMAL(14,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  related_entry_ref VARCHAR(120) NOT NULL DEFAULT '',
  operator_id VARCHAR(110) NOT NULL DEFAULT 'system',
  occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comp_ledger_entry (entry_ref),
  KEY k_comp_ledger_participant (participant_id, occurred_at),
  KEY k_comp_ledger_period (period_ref, event_type),
  KEY k_comp_ledger_award (award_ref, event_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_compensation_balances (
  participant_id VARCHAR(110) NOT NULL PRIMARY KEY,
  held DECIMAL(14,2) NOT NULL DEFAULT 0,
  available DECIMAL(14,2) NOT NULL DEFAULT 0,
  reserved DECIMAL(14,2) NOT NULL DEFAULT 0,
  lifetime_earned DECIMAL(14,2) NOT NULL DEFAULT 0,
  lifetime_reversed DECIMAL(14,2) NOT NULL DEFAULT 0,
  lifetime_paid DECIMAL(14,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  row_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_binary_carry (
  participant_id VARCHAR(110) NOT NULL,
  period_ref VARCHAR(80) NOT NULL,
  opening_left_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  opening_right_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  earned_left_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  earned_right_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  consumed_left_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  consumed_right_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  closing_left_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  closing_right_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  calculation_sha256 CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (participant_id, period_ref),
  KEY k_binary_carry_period (period_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_volume_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  volume_ref VARCHAR(120) NOT NULL,
  source_event_ref VARCHAR(100) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  source_participant_id VARCHAR(110) NOT NULL DEFAULT '',
  volume_type VARCHAR(24) NOT NULL,
  leg VARCHAR(8) NOT NULL DEFAULT '',
  depth INT UNSIGNED NOT NULL DEFAULT 0,
  bv DECIMAL(14,4) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'captured',
  related_volume_ref VARCHAR(120) NOT NULL DEFAULT '',
  occurred_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_volume_ref (volume_ref),
  KEY k_volume_participant (participant_id, occurred_at, status),
  KEY k_volume_event (source_event_ref, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_compensation_payout_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_ref VARCHAR(100) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  status VARCHAR(24) NOT NULL DEFAULT 'requested',
  requested_by VARCHAR(110) NOT NULL,
  approved_by VARCHAR(110) NOT NULL DEFAULT '',
  paid_by VARCHAR(110) NOT NULL DEFAULT '',
  rejected_by VARCHAR(110) NOT NULL DEFAULT '',
  provider VARCHAR(32) NOT NULL DEFAULT '',
  provider_ref VARCHAR(190) NOT NULL DEFAULT '',
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  approved_at DATETIME NULL,
  paid_at DATETIME NULL,
  rejected_at DATETIME NULL,
  UNIQUE KEY uq_comp_payout_request (request_ref),
  KEY k_comp_payout_participant (participant_id, status, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_add_column($db, 'm_orders', 'commissionable_subtotal', 'DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER subtotal');
        migration_add_column($db, 'm_orders', 'commissionable_bv', 'DECIMAL(14,4) NOT NULL DEFAULT 0 AFTER commissionable_subtotal');
        migration_add_column($db, 'm_orders', 'purchaser_person_ref', "VARCHAR(40) NOT NULL DEFAULT '' AFTER user_id");
        migration_add_column($db, 'm_orders', 'compensation_sponsor_id', "VARCHAR(110) NOT NULL DEFAULT '' AFTER purchaser_person_ref");
        migration_add_column($db, 'm_order_items', 'unit_bv', 'DECIMAL(14,4) NOT NULL DEFAULT 0 AFTER price');
        migration_add_column($db, 'm_order_items', 'line_bv', 'DECIMAL(14,4) NOT NULL DEFAULT 0 AFTER unit_bv');
        migration_add_column($db, 'm_order_items', 'net_line_sales', 'DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER line_bv');
        migration_add_index($db, 'm_orders', 'uq_m_order_ref', 'UNIQUE KEY uq_m_order_ref (ref)');
    },
];
