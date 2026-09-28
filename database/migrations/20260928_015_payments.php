<?php
declare(strict_types=1);

/*
 * Every way to pay.
 *
 * m_bank_accounts          company bank accounts per country that customers transfer to.
 *                          Account details only go live after a second admin approves them.
 * m_bank_account_changes   every proposal, approval, rejection and disable, with before/after.
 * m_bank_transfer_orders   one row per order reserved for bank transfer: the unique payment
 *                          reference, the account shown to the customer (frozen), the amount,
 *                          and when the reservation expires.
 * m_earnings_payments      orders a Brand Partner paid from their commission balance, the
 *                          points taken, the commission rate used and what was returned on refund.
 *
 * m_financial_actions gains the refund channel (paypal, paystack, manual, earnings) and the
 * reference of a refund that was sent outside a payment provider.
 * m_orders gains the shipping country and state chosen at checkout.
 */

return [
    'version' => '20260928_015',
    'description' => 'bank transfer, Paystack, pay from earnings, refunds for every payment method',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_bank_accounts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  country_code CHAR(2) NOT NULL,
  currency CHAR(3) NOT NULL,
  bank_name VARCHAR(120) NOT NULL DEFAULT '',
  account_name VARCHAR(190) NOT NULL DEFAULT '',
  account_number VARCHAR(64) NOT NULL DEFAULT '',
  bank_code VARCHAR(40) NOT NULL DEFAULT '',
  instructions TEXT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'pending_approval',
  sort_order INT NOT NULL DEFAULT 100,
  created_by VARCHAR(110) NOT NULL DEFAULT '',
  approved_by VARCHAR(110) NOT NULL DEFAULT '',
  approved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_bank_account_country (country_code,currency,status,sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_bank_account_changes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  change_ref VARCHAR(40) NOT NULL,
  bank_account_id INT UNSIGNED NOT NULL DEFAULT 0,
  action VARCHAR(24) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'pending',
  before_json TEXT NULL,
  proposed_json TEXT NULL,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  requested_by VARCHAR(110) NOT NULL,
  decided_by VARCHAR(110) NOT NULL DEFAULT '',
  decision_note VARCHAR(255) NOT NULL DEFAULT '',
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  UNIQUE KEY uq_bank_change_ref (change_ref),
  KEY k_bank_change_account (bank_account_id,requested_at),
  KEY k_bank_change_queue (status,requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_bank_transfer_orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(24) NOT NULL,
  payment_reference VARCHAR(24) NOT NULL,
  bank_account_id INT UNSIGNED NOT NULL,
  bank_snapshot_json TEXT NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  currency CHAR(3) NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  status VARCHAR(24) NOT NULL DEFAULT 'awaiting_payment',
  hold_expires_at DATETIME NOT NULL,
  extended_count INT UNSIGNED NOT NULL DEFAULT 0,
  closed_reason VARCHAR(80) NOT NULL DEFAULT '',
  closed_by VARCHAR(110) NOT NULL DEFAULT '',
  closed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_bank_transfer_order (order_ref),
  UNIQUE KEY uq_bank_transfer_reference (payment_reference),
  KEY k_bank_transfer_hold (status,hold_expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_bank_transfer_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(24) NOT NULL,
  event_type VARCHAR(40) NOT NULL,
  detail VARCHAR(500) NOT NULL DEFAULT '',
  actor_id VARCHAR(110) NOT NULL DEFAULT 'system',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_bank_transfer_event_order (order_ref,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_earnings_payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(24) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  person_ref VARCHAR(40) NOT NULL DEFAULT '',
  points DECIMAL(14,2) NOT NULL,
  points_returned DECIMAL(14,2) NOT NULL DEFAULT 0,
  commission_rate DECIMAL(14,4) NOT NULL,
  local_amount DECIMAL(14,2) NOT NULL,
  currency CHAR(3) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'applied',
  ledger_entry_ref VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_earnings_payment_order (order_ref),
  KEY k_earnings_payment_participant (participant_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        if (migration_table_exists($db, 'm_financial_actions')) {
            migration_add_column($db, 'm_financial_actions', 'refund_channel', "VARCHAR(24) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_financial_actions', 'manual_refund_reference', "VARCHAR(190) NOT NULL DEFAULT ''");
            migration_add_index($db, 'm_financial_actions', 'k_financial_action_provider_ref', 'KEY k_financial_action_provider_ref (provider_ref)');
        }
        if (migration_table_exists($db, 'm_orders')) {
            migration_add_column($db, 'm_orders', 'ship_country', "CHAR(2) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_orders', 'ship_state', "VARCHAR(80) NOT NULL DEFAULT ''");
        }
    },
];
