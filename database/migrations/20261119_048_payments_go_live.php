<?php
declare(strict_types=1);

/*
 * Payments go-live fixes (go-live audit 2026-11-12, findings 86, 60 and 42).
 *
 *  1. A rejected proof of payment no longer blocks its own receipt (86). The two unique keys on
 *     m_manual_payment_submissions (the bank reference, and the hash of the proof file) counted rejected rows, so a
 *     customer whose proof was rejected could not send the same receipt or reference again. Uniqueness now covers only
 *     rows that are not rejected: two generated columns are NULL for a rejected row, and the unique keys sit on those.
 *     The old keys stay as plain indexes.
 *  2. A bank-transfer reservation records a one-way key of the network address it was placed from (60), so checkout can
 *     allow at most two open reservations per address as well as per email and phone. The address itself is not stored.
 *  3. The "New order alerts" switch (Admin > Switches) starts ON (42). A value an operator already saved is kept.
 */

return [
    'version' => '20261119_048',
    'description' => 'payments: a rejected proof can be sent again, bank-transfer reservations per network address, new order alerts on',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_manual_payment_submissions')) {
            migration_add_column($db, 'm_manual_payment_submissions', 'live_transaction_ref',
                "VARCHAR(190) GENERATED ALWAYS AS (IF(`status`='rejected',NULL,`transaction_ref_normalized`)) VIRTUAL");
            migration_add_column($db, 'm_manual_payment_submissions', 'live_proof_sha256',
                "CHAR(64) GENERATED ALWAYS AS (IF(`status`='rejected',NULL,`proof_sha256`)) VIRTUAL");
            migration_add_index($db, 'm_manual_payment_submissions', 'uq_manual_live_transaction', 'UNIQUE KEY `uq_manual_live_transaction` (`provider`,`live_transaction_ref`)');
            migration_add_index($db, 'm_manual_payment_submissions', 'uq_manual_live_proof', 'UNIQUE KEY `uq_manual_live_proof` (`live_proof_sha256`)');
            migration_add_index($db, 'm_manual_payment_submissions', 'k_manual_provider_transaction', 'KEY `k_manual_provider_transaction` (`provider`,`transaction_ref_normalized`)');
            migration_add_index($db, 'm_manual_payment_submissions', 'k_manual_proof_hash', 'KEY `k_manual_proof_hash` (`proof_sha256`)');
            if (migration_index_exists($db, 'm_manual_payment_submissions', 'uq_manual_provider_transaction')) {
                migration_exec($db, 'ALTER TABLE `m_manual_payment_submissions` DROP INDEX `uq_manual_provider_transaction`');
            }
            if (migration_index_exists($db, 'm_manual_payment_submissions', 'uq_manual_proof_hash')) {
                migration_exec($db, 'ALTER TABLE `m_manual_payment_submissions` DROP INDEX `uq_manual_proof_hash`');
            }
        }
        if (migration_table_exists($db, 'm_bank_transfer_orders')) {
            migration_add_column($db, 'm_bank_transfer_orders', 'client_key', "CHAR(40) NOT NULL DEFAULT '' AFTER `email`");
            migration_add_index($db, 'm_bank_transfer_orders', 'k_bank_transfer_client', 'KEY `k_bank_transfer_client` (`client_key`,`status`)');
        }
        if (migration_table_exists($db, 'm_settings')) {
            migration_exec($db, "INSERT IGNORE INTO `m_settings` (`setting_key`,`value_json`,`updated_by`) VALUES ('ops.new_order_alerts','\"1\"','migration:20261119_048')");
        }
    },
];
