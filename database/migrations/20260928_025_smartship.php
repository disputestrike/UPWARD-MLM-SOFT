<?php
declare(strict_types=1);

/*
 * SMARTSHIP wave 2: 28-day automatic renewals.
 *
 * Existing m_subscriptions rows are extended in place so older Subscribe & Save rows keep
 * working, while m_subscription_items stores the renewal lines for multi-product Smartship.
 * Runs and notices are append-only/idempotent; no request path performs DDL.
 */

return [
    'version' => '20260928_025',
    'description' => 'Smartship subscriptions, line items, renewal run log, notices and audit',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_subscriptions')) {
            migration_add_column($db, 'm_subscriptions', 'owner_kind', "VARCHAR(16) NOT NULL DEFAULT 'customer'");
            migration_add_column($db, 'm_subscriptions', 'member_id', "VARCHAR(110) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_subscriptions', 'person_ref', "VARCHAR(40) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_subscriptions', 'name', "VARCHAR(190) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_subscriptions', 'phone', "VARCHAR(60) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_subscriptions', 'address', "TEXT NULL");
            migration_add_column($db, 'm_subscriptions', 'country_code', "CHAR(2) NOT NULL DEFAULT 'US'");
            migration_add_column($db, 'm_subscriptions', 'currency', "CHAR(3) NOT NULL DEFAULT 'USD'");
            migration_add_column($db, 'm_subscriptions', 'payment_method', "VARCHAR(24) NOT NULL DEFAULT 'paystack'");
            migration_add_column($db, 'm_subscriptions', 'authorization_id', 'BIGINT UNSIGNED NULL');
            migration_add_column($db, 'm_subscriptions', 'next_run_at', 'DATETIME NULL');
            migration_add_column($db, 'm_subscriptions', 'failure_count', 'INT UNSIGNED NOT NULL DEFAULT 0');
            migration_add_column($db, 'm_subscriptions', 'paused_reason', "VARCHAR(500) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_subscriptions', 'created_by', "VARCHAR(110) NOT NULL DEFAULT ''");
            migration_add_column($db, 'm_subscriptions', 'source_order_ref', "VARCHAR(24) NULL");
            migration_add_index($db, 'm_subscriptions', 'uq_smartship_source_order', 'UNIQUE KEY uq_smartship_source_order (source_order_ref)');
            /* Rows from the earlier Subscribe & Save have no payment method on file and a 30-day
               date: they wait, paused, until the customer restarts them from My Smartship. */
            migration_exec($db, "UPDATE m_subscriptions SET status='paused',paused_reason='Carried over from the earlier subscription system. Restart it from My Smartship to choose how to pay.' WHERE status='active' AND next_run_at IS NULL");
            migration_add_index($db, 'm_subscriptions', 'k_smartship_due', 'KEY k_smartship_due (status,next_run_at)');
            migration_add_index($db, 'm_subscriptions', 'k_smartship_owner', 'KEY k_smartship_owner (owner_kind,user_id,email,member_id,person_ref)');
        }

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_subscription_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  subscription_id INT NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_subscription_product (subscription_id,product_id),
  KEY k_subscription_items_sub (subscription_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_smartship_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  subscription_id INT NOT NULL,
  run_date DATE NOT NULL,
  run_key VARCHAR(80) NOT NULL,
  attempt_no INT UNSIGNED NOT NULL DEFAULT 1,
  outcome VARCHAR(32) NOT NULL DEFAULT 'started',
  order_ref VARCHAR(24) NOT NULL DEFAULT '',
  error VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_smartship_run_key (run_key),
  KEY k_smartship_runs_sub (subscription_id,created_at),
  KEY k_smartship_runs_outcome (outcome,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_smartship_notices (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  subscription_id INT NOT NULL,
  scheduled_date DATE NOT NULL,
  notice_key VARCHAR(80) NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_smartship_notice_key (notice_key),
  KEY k_smartship_notice_sub (subscription_id,scheduled_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_smartship_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  subscription_id INT NOT NULL,
  action VARCHAR(40) NOT NULL,
  actor_type VARCHAR(24) NOT NULL DEFAULT 'system',
  actor_id VARCHAR(110) NOT NULL DEFAULT '',
  reason VARCHAR(500) NOT NULL DEFAULT '',
  before_json TEXT NULL,
  after_json TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_smartship_audit_sub (subscription_id,created_at),
  KEY k_smartship_audit_action (action,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, "INSERT IGNORE INTO m_settings (setting_key,value_json,updated_by)
            VALUES ('smartship.interval_days','28','migration-20260928_025'),
                   ('smartship.notice_days','3','migration-20260928_025'),
                   ('smartship.retry_days','\"0,2,4\"','migration-20260928_025')");
        if (migration_table_exists($db, 'm_subscriptions')) {
            migration_exec($db, "UPDATE m_subscriptions SET status='cancelled' WHERE status='canceled'");
        }
    },
];
