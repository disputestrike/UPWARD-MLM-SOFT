<?php
declare(strict_types=1);

/*
 * One order per Place order click (go-live audit 2026-11-12, payments #6).
 *
 * The checkout form carries a one-time token. The first request that arrives with it claims a row here (the primary
 * key makes the claim atomic; database sessions take no lock, so the session cannot do it) and, once the order
 * exists, records where the shopper goes next: the thank-you page of that order, or Paystack's payment page. A
 * second request with the same token creates nothing and is sent to the same place. token_key is a SHA-256 of the
 * form token and the session's own secret, never the token itself. Rows older than two days are removed as new
 * ones arrive (m/inc/orders.php, checkout_submission_claim).
 */

return [
    'version' => '20261112_045',
    'description' => 'checkout: one order per Place order click',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_checkout_submissions')) return;
        $sql = 'CREATE TABLE m_checkout_submissions (
            token_key CHAR(64) NOT NULL PRIMARY KEY,
            status VARCHAR(12) NOT NULL DEFAULT \'started\',
            result_kind VARCHAR(12) NOT NULL DEFAULT \'\',
            result_ref VARCHAR(64) NOT NULL DEFAULT \'\',
            result_url VARCHAR(500) NOT NULL DEFAULT \'\',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            finished_at DATETIME NULL,
            KEY idx_checkout_submissions_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        if (!$db->query($sql)) throw new RuntimeException('m_checkout_submissions could not be created: '.$db->error);
    },
];
