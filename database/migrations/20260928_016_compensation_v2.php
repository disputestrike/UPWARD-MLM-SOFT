<?php
declare(strict_types=1);

/*
 * Upward 40 Weekly compensation engine (plan v4).
 *
 *  m_comp_week_members      one row per partner per weekly close: activity, volumes, ranks
 *  m_rank_status            paid-as rank, title (highest reached), the 12-week qualification trail
 *  m_rank_overrides         admin title overrides, requested and approved by different operators
 *  m_comp_award_installments rank awards: three instalments per promoted rank, skipped ranks included
 *  m_comp_deferrals         award money that did not fit under the 40% rule, carried FIFO
 *  m_comp_clawbacks         pay taken back from future earnings after a refund (12 months)
 *  m_comp_adjustments       manual point credits/debits, two-person
 *  m_comp_delivery_fees     stockist delivery fee, one row per delivered order
 *
 * Columns are added to periods (40% rule evidence), binary carry (aged carry buckets),
 * payout requests (points converted to local money at a frozen commission rate, bank
 * details snapshot) and order lines (pack flag, also added by PRICING; the add is
 * idempotent whichever migration runs first).
 */

return [
    'version' => '20260928_016',
    'description' => 'Upward 40 weekly compensation: ranks, activity, instalments, deferrals, clawbacks, adjustments, local payouts',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_comp_week_members (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  period_ref VARCHAR(80) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  week_ends_at DATETIME NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 0,
  cycle_pv DECIMAL(14,4) NOT NULL DEFAULT 0,
  binary_rate DECIMAL(9,6) NOT NULL DEFAULT 0,
  binary_qualified TINYINT(1) NOT NULL DEFAULT 0,
  own_pv DECIMAL(14,4) NOT NULL DEFAULT 0,
  customer_pv DECIMAL(14,4) NOT NULL DEFAULT 0,
  left_pv DECIMAL(14,4) NOT NULL DEFAULT 0,
  right_pv DECIMAL(14,4) NOT NULL DEFAULT 0,
  ltv DECIMAL(14,4) NOT NULL DEFAULT 0,
  stv DECIMAL(14,4) NOT NULL DEFAULT 0,
  own_customers INT UNSIGNED NOT NULL DEFAULT 0,
  qualified_rank INT UNSIGNED NOT NULL DEFAULT 0,
  paid_as_rank INT UNSIGNED NOT NULL DEFAULT 0,
  title_rank INT UNSIGNED NOT NULL DEFAULT 0,
  gross_points DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comp_week_member (period_ref, participant_id),
  KEY k_comp_week_member (participant_id, week_ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_rank_status (
  participant_id VARCHAR(110) NOT NULL PRIMARY KEY,
  paid_as_rank INT UNSIGNED NOT NULL DEFAULT 0,
  title_rank INT UNSIGNED NOT NULL DEFAULT 0,
  legacy_title_rank INT UNSIGNED NOT NULL DEFAULT 0,
  trail_json TEXT NOT NULL,
  last_period_ref VARCHAR(80) NOT NULL DEFAULT '',
  last_week_ends_at DATETIME NULL,
  override_rank INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_rank_status_title (title_rank),
  KEY k_rank_status_paid (paid_as_rank)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_rank_overrides (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  override_ref VARCHAR(100) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  previous_rank INT UNSIGNED NOT NULL DEFAULT 0,
  requested_rank INT UNSIGNED NOT NULL,
  reason VARCHAR(500) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'requested',
  requested_by VARCHAR(110) NOT NULL,
  decided_by VARCHAR(110) NOT NULL DEFAULT '',
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  UNIQUE KEY uq_rank_override_ref (override_ref),
  KEY k_rank_override_status (status, requested_at),
  KEY k_rank_override_member (participant_id, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_comp_award_installments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  installment_ref VARCHAR(120) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  award_rank INT UNSIGNED NOT NULL,
  installment_no INT UNSIGNED NOT NULL,
  installments_total INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  due_at DATETIME NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'scheduled',
  created_period_ref VARCHAR(80) NOT NULL,
  decided_period_ref VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comp_installment_ref (installment_ref),
  UNIQUE KEY uq_comp_installment (participant_id, award_rank, installment_no),
  KEY k_comp_installment_due (status, due_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_comp_deferrals (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  deferral_ref VARCHAR(120) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  source_ref VARCHAR(120) NOT NULL,
  bonus_type VARCHAR(40) NOT NULL DEFAULT 'rank_award',
  original_amount DECIMAL(14,2) NOT NULL,
  remaining_amount DECIMAL(14,2) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'open',
  created_period_ref VARCHAR(80) NOT NULL,
  last_period_ref VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comp_deferral_ref (deferral_ref),
  KEY k_comp_deferral_open (status, id),
  KEY k_comp_deferral_member (participant_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_comp_clawbacks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  clawback_ref VARCHAR(120) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  source_type VARCHAR(24) NOT NULL DEFAULT 'refund',
  source_award_ref VARCHAR(120) NOT NULL DEFAULT '',
  source_event_ref VARCHAR(100) NOT NULL DEFAULT '',
  amount DECIMAL(14,2) NOT NULL,
  recovered DECIMAL(14,2) NOT NULL DEFAULT 0,
  status VARCHAR(24) NOT NULL DEFAULT 'open',
  expires_at DATETIME NOT NULL,
  created_period_ref VARCHAR(80) NOT NULL DEFAULT '',
  note VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comp_clawback_ref (clawback_ref),
  KEY k_comp_clawback_member (participant_id, status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_comp_adjustments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  adjustment_ref VARCHAR(100) NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  points DECIMAL(14,2) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'requested',
  requested_by VARCHAR(110) NOT NULL,
  decided_by VARCHAR(110) NOT NULL DEFAULT '',
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  applied_available DECIMAL(14,2) NOT NULL DEFAULT 0,
  applied_clawback DECIMAL(14,2) NOT NULL DEFAULT 0,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  UNIQUE KEY uq_comp_adjustment_ref (adjustment_ref),
  KEY k_comp_adjustment_status (status, requested_at),
  KEY k_comp_adjustment_member (participant_id, requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_comp_delivery_fees (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_ref VARCHAR(80) NOT NULL,
  stockist_id VARCHAR(110) NOT NULL,
  bottles INT UNSIGNED NOT NULL DEFAULT 0,
  points DECIMAL(14,2) NOT NULL DEFAULT 0,
  period_ref VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comp_delivery_order (order_ref),
  KEY k_comp_delivery_period (period_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        /* What posting a week will change. Calculating writes these; posting applies them in
           order; discarding a calculated week deletes them. Live state never changes at
           calculate time, so a discarded or recalculated week leaves no trace. */
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_comp_period_effects (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  period_ref VARCHAR(80) NOT NULL,
  seq INT UNSIGNED NOT NULL,
  effect_type VARCHAR(40) NOT NULL,
  target_ref VARCHAR(120) NOT NULL DEFAULT '',
  payload_json JSON NOT NULL,
  applied_at DATETIME NULL,
  UNIQUE KEY uq_comp_effect (period_ref, seq),
  KEY k_comp_effect_type (effect_type, target_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_add_column($db, 'm_compensation_periods', 'sales_points', 'DECIMAL(14,2) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_compensation_periods', 'volume_points', 'DECIMAL(14,2) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_compensation_periods', 'cap_points', 'DECIMAL(14,2) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_compensation_periods', 'trimmed_points', 'DECIMAL(14,2) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_compensation_periods', 'deferred_points', 'DECIMAL(14,2) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_compensation_periods', 'clawback_points', 'DECIMAL(14,2) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_compensation_periods', 'summary_json', 'JSON NULL');

        migration_add_column($db, 'm_binary_carry', 'closing_buckets_json', 'JSON NULL');
        migration_add_column($db, 'm_binary_carry', 'expired_left_bv', 'DECIMAL(14,4) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_binary_carry', 'expired_right_bv', 'DECIMAL(14,4) NOT NULL DEFAULT 0');

        migration_add_column($db, 'm_compensation_payout_requests', 'points_amount', 'DECIMAL(14,2) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_compensation_payout_requests', 'country_code', "CHAR(2) NOT NULL DEFAULT ''");
        migration_add_column($db, 'm_compensation_payout_requests', 'commission_rate', 'DECIMAL(14,4) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_compensation_payout_requests', 'local_amount', 'DECIMAL(16,2) NOT NULL DEFAULT 0');
        migration_add_column($db, 'm_compensation_payout_requests', 'local_currency', "CHAR(3) NOT NULL DEFAULT ''");
        migration_add_column($db, 'm_compensation_payout_requests', 'bank_name', "VARCHAR(160) NOT NULL DEFAULT ''");
        migration_add_column($db, 'm_compensation_payout_requests', 'bank_code', "VARCHAR(40) NOT NULL DEFAULT ''");
        migration_add_column($db, 'm_compensation_payout_requests', 'account_name', "VARCHAR(190) NOT NULL DEFAULT ''");
        migration_add_column($db, 'm_compensation_payout_requests', 'account_number', "VARCHAR(60) NOT NULL DEFAULT ''");
        migration_add_index($db, 'm_compensation_payout_requests', 'k_comp_payout_country', 'KEY k_comp_payout_country (country_code,status)');

        if (migration_table_exists($db, 'm_order_items')) {
            migration_add_column($db, 'm_order_items', 'is_pack', 'TINYINT(1) NOT NULL DEFAULT 0');
        }

        /* The Fast Start cutover: people enrolled before this moment never create Fast Start
           or Mentorship pay. It is set once, to the time the new plan is installed; the owner
           can change it in the plan editor (audited). */
        migration_exec($db, "INSERT IGNORE INTO m_settings (setting_key,value_json,updated_by)
            VALUES ('comp.cutover_date', JSON_QUOTE(DATE_FORMAT(NOW(),'%Y-%m-%d %H:%i:%s')), 'migration-20260928_016')");
    },
];
