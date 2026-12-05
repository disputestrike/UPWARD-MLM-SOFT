<?php
declare(strict_types=1);

/*
 * Abandoned-bag emails that reach people (ads funnel, group 4).
 *
 *  1. saved_at: when the bag was last saved. The three reminders are timed from it (2 hours, 24 hours, 72 hours).
 *     updated_at cannot be used: it moves on every change to the row, the reminder marks included.
 *  2. currency, country_code, price_channel: the bag is saved in the shopper's own currency and price level, as the bag
 *     page showed it (cart_compute() in m/inc/orders.php), so a Nigerian bag is emailed in naira.
 *  3. last_reminded_at: when the last abandoned-bag email was queued for this address, so nobody gets more than one a
 *     day. reminded now counts the reminders sent (0 to 3).
 *
 * Existing rows: saved_at takes the row's updated_at; a row already reminded takes it as last_reminded_at too. Every
 * column and the index are added only when missing; a missing table is skipped. Safe to run again.
 */

return [
    'version' => '20261205_069',
    'description' => 'abandoned bags: saved time, currency and price level, last reminder time for three timed reminders',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_carts')) return;
        migration_add_column($db, 'm_carts', 'saved_at', 'DATETIME NULL DEFAULT NULL');
        migration_add_column($db, 'm_carts', 'currency', "VARCHAR(3) NOT NULL DEFAULT 'USD'");
        migration_add_column($db, 'm_carts', 'country_code', "VARCHAR(2) NOT NULL DEFAULT ''");
        migration_add_column($db, 'm_carts', 'price_channel', "VARCHAR(32) NOT NULL DEFAULT 'retail'");
        migration_add_column($db, 'm_carts', 'last_reminded_at', 'DATETIME NULL DEFAULT NULL');
        /* updated_at=updated_at keeps ON UPDATE CURRENT_TIMESTAMP from moving it */
        migration_exec($db, 'UPDATE m_carts SET saved_at=updated_at, updated_at=updated_at WHERE saved_at IS NULL');
        migration_exec($db, 'UPDATE m_carts SET last_reminded_at=updated_at, updated_at=updated_at WHERE reminded>0 AND last_reminded_at IS NULL');
        migration_add_index($db, 'm_carts', 'k_cart_saved', 'KEY k_cart_saved (status, reminded, saved_at)');
    },
];
