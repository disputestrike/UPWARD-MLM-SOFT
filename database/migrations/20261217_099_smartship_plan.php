<?php
declare(strict_types=1);

/*
 * Smartship under the Reward Plan (owner, 2026-12-17; m/inc/plan_smartship.php).
 *
 *   m_smartship_runs.due_date          the day a renewal was due, whichever try the run is: a failed payment is tried again on
 *                                      later days, and the plan measures "paid within 7 days" from the due day
 *   m_subscriptions.quoted_total       the most the next renewal may be charged without a new reminder: what the last
 *                                      reminder said, or what the customer agreed to since on their Smartship page. In a
 *                                      program country nobody is charged more than that (plan_smartship_hold()); a paid
 *                                      renewal clears it, and while it is empty the last delivery's price stands in
 *   m_smartship_notices.quoted_total   what each reminder named, for the record
 *
 * All three are empty on rows from before this change and nothing else is touched. Safe to run again.
 */

return [
    'version' => '20261217_099',
    'description' => 'Smartship: the due day of each renewal and the most its next renewal may cost',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_smartship_runs') && !migration_column_exists($db, 'm_smartship_runs', 'due_date')) {
            migration_exec($db, 'ALTER TABLE m_smartship_runs ADD COLUMN due_date DATE NULL AFTER run_date');
        }
        if (migration_table_exists($db, 'm_smartship_notices') && !migration_column_exists($db, 'm_smartship_notices', 'quoted_total')) {
            migration_exec($db, 'ALTER TABLE m_smartship_notices ADD COLUMN quoted_total DECIMAL(14,2) NULL AFTER email');
        }
        if (migration_table_exists($db, 'm_subscriptions') && !migration_column_exists($db, 'm_subscriptions', 'quoted_total')) {
            migration_exec($db, 'ALTER TABLE m_subscriptions ADD COLUMN quoted_total DECIMAL(14,2) NULL AFTER price');
        }
    },
];
