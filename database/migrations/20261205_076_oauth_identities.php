<?php
declare(strict_types=1);

/*
 * "Continue with Google" for shoppers (gap plan, December 2026). Never the Business Center or the admin.
 *
 *   m_oauth_identities   one row per outside sign-in linked to a shopper account (guest_registration.user_id):
 *                        provider ('google'), subject (Google's stable account id, the ID token's "sub"), the email
 *                        Google gave when it was linked, when it was linked and when it was last used.
 *                        One provider account opens one shopper account (unique provider + subject).
 *
 * Creates the table only when it is missing. Safe to run again.
 */

return [
    'version' => '20261205_076',
    'description' => 'shopper sign-in with Google: m_oauth_identities links a Google account to a shopper account',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_oauth_identities')) return;
        $sql = 'CREATE TABLE m_oauth_identities (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            provider VARCHAR(20) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            user_id VARCHAR(110) NOT NULL,
            email VARCHAR(190) NOT NULL DEFAULT \'\',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_used_at DATETIME NULL,
            UNIQUE KEY uq_oauth_provider_subject (provider, subject),
            KEY idx_oauth_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        if (!$db->query($sql)) throw new RuntimeException('m_oauth_identities could not be created: '.$db->error);
    },
];
