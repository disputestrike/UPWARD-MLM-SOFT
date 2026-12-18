<?php
declare(strict_types=1);

/*
 * The Reward Plan's weeks (build step 5, m/inc/plan_weeks.php). Kept apart from the v4 engine's m_compensation_periods,
 * so v4 never takes a week of the new plan for one of its own: v4 finds last week's carry by the latest closed week of
 * any kind, and its re-check before approve and post passes any week that is not v4 (CODE-MAP 2.3).
 *
 *   m_plan_weeks        one row each time a close is worked out: revision 1 at the close, 2, 3 ... when a refund, a
 *                       late Smartship or a payment recorded late changes the week's orders. current_close is set only
 *                       on the revision that stands, so a close has exactly one. status 'shadow': worked out beside the
 *                       current engine, paid to nobody and shown to admins only. The engine's input and the state after
 *                       the close are kept compressed, so any week can be worked out again from the one before it; a
 *                       revision that stops standing keeps its input, lines and notes and lets its state go.
 *                       orders_digest is the fingerprint of the week's order facts as read from the shop (times, refund
 *                       shares, prices, proofs), before anyone is matched to them; as_of is the time up to which the
 *                       shop's records had been read when the week was worked out or last looked at again.
 *                       prev_state_sha256 names the state it was worked out from, so a week worked out from a week
 *                       that no longer stands is found and worked out again.
 *   m_plan_week_lines   the pay lines of a week: partner, way of earning, cents paid, cents before the cap's cut, note.
 *   m_plan_corrections  what working a week out again changed, per week, partner and way: the new figure less the old,
 *                       to be paid, or taken back, with the pay of the close named in pay_close (the first close after
 *                       the run that found it, found_at).
 *
 * New tables only. Safe to run again.
 */

return [
    'version' => '20261218_101',
    'description' => 'Reward Plan weeks: each close the new engine works out, its pay lines and the corrections after refunds and late Smartships',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_plan_weeks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  plan_family VARCHAR(40) NOT NULL,
  close_at DATETIME NOT NULL,
  revision INT UNSIGNED NOT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  current_close DATETIME GENERATED ALWAYS AS (IF(is_current=1, close_at, NULL)) STORED,
  status VARCHAR(16) NOT NULL DEFAULT 'shadow',
  reason VARCHAR(190) NOT NULL DEFAULT '',
  rules_fingerprint CHAR(64) NOT NULL,
  orders_digest CHAR(64) NOT NULL,
  as_of DATETIME NOT NULL,
  input_gz LONGBLOB NOT NULL,
  state_gz LONGBLOB NULL,
  state_sha256 CHAR(64) NOT NULL,
  prev_state_sha256 CHAR(64) NOT NULL,
  start_state_gz LONGBLOB NULL,
  summary_json MEDIUMTEXT NOT NULL,
  skipped_json MEDIUMTEXT NOT NULL,
  notes_json MEDIUMTEXT NOT NULL,
  paid_cents BIGINT NOT NULL DEFAULT 0,
  line_count INT UNSIGNED NOT NULL DEFAULT 0,
  calculated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_plan_week_revision (plan_family, close_at, revision),
  UNIQUE KEY uq_plan_week_current (plan_family, current_close),
  KEY k_plan_week_close (plan_family, is_current, close_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_plan_week_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  week_id BIGINT UNSIGNED NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  way VARCHAR(24) NOT NULL,
  cents BIGINT NOT NULL,
  before_cut_cents BIGINT NOT NULL,
  note VARCHAR(190) NOT NULL DEFAULT '',
  KEY k_plan_lines_week (week_id),
  KEY k_plan_lines_participant (participant_id, week_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_plan_corrections (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  plan_family VARCHAR(40) NOT NULL,
  for_close DATETIME NOT NULL,
  pay_close DATETIME NOT NULL,
  found_at DATETIME NOT NULL,
  from_revision INT UNSIGNED NOT NULL,
  to_revision INT UNSIGNED NOT NULL,
  participant_id VARCHAR(110) NOT NULL,
  way VARCHAR(24) NOT NULL,
  cents BIGINT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_plan_corrections_pay (plan_family, pay_close),
  KEY k_plan_corrections_participant (participant_id, for_close)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    },
];
