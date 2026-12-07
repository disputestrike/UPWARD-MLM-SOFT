<?php
declare(strict_types=1);

/*
 * Emails for customers, Brand Partners and events (owner, 2026-12-05: the whole program a top supplement brand runs).
 *
 * m_partner_interest keeps each person who asks about the Brand Partner program on the contact form in a country where
 * the program runs: their address, name and country, whether they ticked "Send me information about the Brand Partner
 * program by email" (consent), where their question stands ('new', 'joined' once a Brand Partner record with that address
 * appears, 'closed' when staff close it) and a fingerprint of their message (never the message itself, which goes to
 * the support mailbox).
 *
 * email.partner_onboarding_from is the moment this migration ran. The Brand Partner onboarding emails enroll only
 * partners created after it, so switching that program on never writes to the partners who joined before (1,785 on
 * 2026-12-05). INSERT IGNORE keeps the first moment on a second run.
 */

return [
    'version' => '20261206_092',
    'description' => 'emails: partner interest, onboarding start date',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_partner_interest (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  name VARCHAR(190) NOT NULL DEFAULT '',
  country_code CHAR(2) NOT NULL DEFAULT '',
  consent TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(16) NOT NULL DEFAULT 'new',
  message_sha256 CHAR(64) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_partner_interest_email (email),
  KEY k_partner_interest_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        if (migration_table_exists($db, 'm_settings')) {
            migration_exec($db, "INSERT IGNORE INTO m_settings (setting_key, value_json, updated_by)
                VALUES ('email.partner_onboarding_from', JSON_QUOTE(DATE_FORMAT(NOW(),'%Y-%m-%d %H:%i:%s')), 'migration 092')");
        }
    },
];
