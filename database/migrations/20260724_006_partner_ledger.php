<?php
declare(strict_types=1);

return [
    'version' => '20260724_006',
    'description' => 'immutable partner earnings ledger and atomic balance projection',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_partner_ledger (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entry_ref VARCHAR(80) NOT NULL,
  partner_profile_id BIGINT UNSIGNED NOT NULL,
  partner_ref VARCHAR(40) NOT NULL,
  order_ref VARCHAR(24) NOT NULL DEFAULT '',
  event_type VARCHAR(24) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  available_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
  reserved_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
  liability_delta DECIMAL(12,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'USD',
  related_entry_ref VARCHAR(80) NOT NULL DEFAULT '',
  operator_id VARCHAR(110) NOT NULL DEFAULT '',
  occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_partner_ledger_entry (entry_ref),
  KEY k_partner_ledger_partner (partner_profile_id, occurred_at),
  KEY k_partner_ledger_order (order_ref, event_type),
  KEY k_partner_ledger_type (event_type, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_partner_balances (
  partner_profile_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  partner_ref VARCHAR(40) NOT NULL,
  available DECIMAL(12,2) NOT NULL DEFAULT 0,
  reserved DECIMAL(12,2) NOT NULL DEFAULT 0,
  lifetime_earned DECIMAL(12,2) NOT NULL DEFAULT 0,
  lifetime_reversed DECIMAL(12,2) NOT NULL DEFAULT 0,
  lifetime_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_partner_balance_ref (partner_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_add_column($db, 'm_commissions', 'partner_profile_id', "BIGINT UNSIGNED NULL AFTER id");
        migration_add_column($db, 'm_commissions', 'currency', "CHAR(3) NOT NULL DEFAULT 'USD' AFTER amount");
        migration_add_column($db, 'm_commissions', 'ledger_entry_ref', "VARCHAR(80) NOT NULL DEFAULT '' AFTER currency");
        migration_add_column($db, 'm_commissions', 'reversal_entry_ref', "VARCHAR(80) NOT NULL DEFAULT '' AFTER ledger_entry_ref");
        migration_add_column($db, 'm_commissions', 'reversed_at', "DATETIME NULL AFTER paid_at");
        migration_add_index($db, 'm_commissions', 'k_commission_profile', 'KEY k_commission_profile (partner_profile_id, status, created_at)');

        migration_add_column($db, 'm_payout_requests', 'partner_profile_id', "BIGINT UNSIGNED NULL AFTER id");
        migration_add_column($db, 'm_payout_requests', 'request_ref', "VARCHAR(80) NOT NULL DEFAULT '' AFTER partner_profile_id");
        migration_add_column($db, 'm_payout_requests', 'currency', "CHAR(3) NOT NULL DEFAULT 'USD' AFTER amount");
        migration_add_column($db, 'm_payout_requests', 'requested_by', "VARCHAR(110) NOT NULL DEFAULT '' AFTER status");
        migration_add_column($db, 'm_payout_requests', 'approved_by', "VARCHAR(110) NOT NULL DEFAULT '' AFTER requested_by");
        migration_add_column($db, 'm_payout_requests', 'paid_by', "VARCHAR(110) NOT NULL DEFAULT '' AFTER approved_by");
        migration_add_column($db, 'm_payout_requests', 'rejected_by', "VARCHAR(110) NOT NULL DEFAULT '' AFTER paid_by");
        migration_add_column($db, 'm_payout_requests', 'provider_ref', "VARCHAR(120) NOT NULL DEFAULT '' AFTER rejected_by");
        migration_add_column($db, 'm_payout_requests', 'decision_note', "VARCHAR(500) NOT NULL DEFAULT '' AFTER provider_ref");
        migration_add_column($db, 'm_payout_requests', 'approved_at', "DATETIME NULL AFTER created_at");
        migration_add_column($db, 'm_payout_requests', 'rejected_at', "DATETIME NULL AFTER approved_at");
        migration_add_index($db, 'm_payout_requests', 'uq_payout_request_ref', 'UNIQUE KEY uq_payout_request_ref (request_ref)');
        migration_add_index($db, 'm_payout_requests', 'k_payout_profile', 'KEY k_payout_profile (partner_profile_id, status, created_at)');
    },
];
