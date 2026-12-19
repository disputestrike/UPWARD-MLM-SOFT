<?php
declare(strict_types=1);

/*
 * Reward Plan Friday pay, as a dry run (build step 8, m/inc/plan_pay.php). Nothing here is paid or sent: the batches
 * show what each Friday would pay from the stored weeks, and v4 keeps paying partners.
 *
 *   m_plan_pay_batches  one row per plan family, Friday and mode ('dry_run' only in step 8; 'live' is kept for step 11):
 *                       the close it pays, the pay day after the holiday rule, who built, checked and approved it.
 *                       status built -> checked -> approved; a batch still built or checked when the next Friday's
 *                       batch is built becomes superseded, and its money flows into that next Friday. close_week_id and
 *                       close_calculated_at name revision 1 of the close it was built from, so a discard of the weeks
 *                       is found.
 *   m_plan_pay_lines    one line per partner with money in it: brought forward, this Friday's credit (the week's
 *                       revision-1 lines and the corrections paid with it), due, paid, held back for a refund found
 *                       after the close, carried, the outcome, the pay rate at the close, the local amount, the tax
 *                       line and the account used (its id and last four digits; the full number stays in
 *                       m_payout_profiles).
 *
 * New tables only, no seeds. Safe to run again.
 */

return [
    'version' => '20261219_102',
    'description' => 'Reward Plan Friday pay as a dry run: one batch per Friday and its lines; nothing is paid or sent',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_plan_pay_batches (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  batch_ref VARCHAR(40) NOT NULL,
  plan_family VARCHAR(40) NOT NULL,
  pay_close DATETIME NOT NULL,
  mode VARCHAR(8) NOT NULL DEFAULT 'dry_run',
  pay_day DATE NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'built',
  close_week_id BIGINT UNSIGNED NOT NULL,
  close_calculated_at DATETIME NOT NULL,
  from_close DATETIME NOT NULL,
  engine_mode VARCHAR(8) NOT NULL,
  min_cents INT NOT NULL,
  holidays_json TEXT NOT NULL,
  summary_json MEDIUMTEXT NOT NULL,
  build_no INT UNSIGNED NOT NULL DEFAULT 1,
  built_by VARCHAR(110) NOT NULL,
  built_at DATETIME NOT NULL,
  checked_by VARCHAR(110) NOT NULL DEFAULT '',
  checked_at DATETIME NULL,
  approved_by VARCHAR(110) NOT NULL DEFAULT '',
  approved_at DATETIME NULL,
  UNIQUE KEY uq_plan_pay_ref (batch_ref),
  UNIQUE KEY uq_plan_pay_close (plan_family, pay_close, mode),
  KEY k_plan_pay_day (plan_family, mode, pay_day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_plan_pay_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  batch_id BIGINT UNSIGNED NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  brought_cents BIGINT NOT NULL,
  week_cents BIGINT NOT NULL,
  correction_cents BIGINT NOT NULL,
  credit_cents BIGINT NOT NULL,
  due_cents BIGINT NOT NULL,
  held_cents BIGINT NOT NULL DEFAULT 0,
  pay_cents BIGINT NOT NULL DEFAULT 0,
  carry_cents BIGINT NOT NULL,
  outcome VARCHAR(16) NOT NULL,
  country_code CHAR(2) NOT NULL DEFAULT '',
  local_currency CHAR(3) NOT NULL DEFAULT '',
  commission_rate DECIMAL(14,4) NULL,
  rate_source VARCHAR(40) NOT NULL DEFAULT '',
  tax_bp INT NOT NULL DEFAULT 0,
  local_gross_minor BIGINT NOT NULL DEFAULT 0,
  local_tax_minor BIGINT NOT NULL DEFAULT 0,
  local_net_minor BIGINT NOT NULL DEFAULT 0,
  payout_profile_id BIGINT UNSIGNED NULL,
  account_last4 CHAR(4) NOT NULL DEFAULT '',
  UNIQUE KEY uq_plan_pay_line (batch_id, participant_id),
  KEY k_plan_pay_participant (participant_id, batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    },
];
