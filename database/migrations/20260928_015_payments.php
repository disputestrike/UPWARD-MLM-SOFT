<?php
declare(strict_types=1);

/*
 * Every way to pay.
 *
 * m_bank_accounts          company bank accounts per country and currency that customers
 *                          transfer to. A new account, or a change to one, only goes live
 *                          after a second named operator approves it.
 * m_bank_account_changes   every proposal, approval and rejection, with before/after values.
 * m_bank_transfer_orders   one row per order reserved for bank transfer: the unique payment
 *                          reference, the account shown to the customer (frozen), the amount
 *                          to transfer, the stock hold (payment intent) and when it expires.
 * m_bank_transfer_events   what happened to each reservation (reserved, proof, extended,
 *                          paid, expired), for support and audit.
 * m_earnings_payments      orders a Brand Partner paid (fully or partly) from their commission
 *                          balance: points taken, the commission rate used, what was returned.
 * m_payment_authorizations reusable Paystack card authorisations, kept so a later Smartship
 *                          order can be charged without the card being entered again.
 *
 * m_financial_actions gains the refund channel and the split between the provider part and
 * the earnings part. m_orders gains the delivery country and state chosen at checkout and the
 * provider's own transaction id.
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
  payment_intent_id BIGINT UNSIGNED NULL,
  bank_account_id INT UNSIGNED NOT NULL,
  bank_snapshot_json TEXT NOT NULL,
  country_code CHAR(2) NOT NULL DEFAULT '',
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
  local_returned DECIMAL(14,2) NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'reserved',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_earnings_payment_order (order_ref),
  KEY k_earnings_payment_participant (participant_id,created_at),
  KEY k_earnings_payment_status (status,updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        /* authorization_code is only usable together with the merchant's secret key and is
           never shown on any page. */
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_payment_authorizations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  provider VARCHAR(24) NOT NULL,
  email VARCHAR(190) NOT NULL,
  user_id VARCHAR(110) NOT NULL DEFAULT '',
  person_ref VARCHAR(40) NOT NULL DEFAULT '',
  authorization_code VARCHAR(120) NOT NULL,
  signature VARCHAR(120) NOT NULL DEFAULT '',
  card_type VARCHAR(40) NOT NULL DEFAULT '',
  bank VARCHAR(120) NOT NULL DEFAULT '',
  last4 CHAR(4) NOT NULL DEFAULT '',
  exp_month CHAR(2) NOT NULL DEFAULT '',
  exp_year CHAR(4) NOT NULL DEFAULT '',
  channel VARCHAR(40) NOT NULL DEFAULT '',
  currency CHAR(3) NOT NULL DEFAULT '',
  reusable TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(24) NOT NULL DEFAULT 'active',
  source_order_ref VARCHAR(24) NOT NULL DEFAULT '',
  last_used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payment_authorization (provider,email,signature,authorization_code),
  KEY k_payment_authorization_owner (provider,email,status),
  KEY k_payment_authorization_user (provider,user_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        if (migration_table_exists($db, 'm_financial_actions')) {
            migration_add_column($db, 'm_financial_actions', 'refund_channel', "VARCHAR(24) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_financial_actions', 'manual_refund_reference', "VARCHAR(190) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_financial_actions', 'provider_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
            migration_add_column($db, 'm_financial_actions', 'earnings_amount', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
            migration_add_index($db, 'm_financial_actions', 'k_financial_action_provider_ref', 'KEY k_financial_action_provider_ref (provider_ref)');
        }
        if (migration_table_exists($db, 'm_payment_adjustments')) {
            migration_add_index($db, 'm_payment_adjustments', 'k_payment_adjustment_provider_id', 'KEY k_payment_adjustment_provider_id (provider,provider_adjustment_id)');
        }
        if (migration_table_exists($db, 'm_orders')) {
            migration_add_column($db, 'm_orders', 'ship_country', "CHAR(2) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_orders', 'ship_state', "VARCHAR(80) NOT NULL DEFAULT ''");
            /* The provider's own transaction id (Paystack transaction id). NULL for providers
               that keep theirs elsewhere, so the unique key only binds real ids. */
            migration_add_column($db, 'm_orders', 'provider_transaction_id', 'VARCHAR(80) NULL');
            migration_add_index($db, 'm_orders', 'uq_order_provider_transaction', 'UNIQUE KEY uq_order_provider_transaction (payment_provider,provider_transaction_id)');
        }
    },
];
