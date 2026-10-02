<?php
declare(strict_types=1);

/*
 * SUPPORT package: Brand Partner support tickets, KYC documents, payout profiles
 * (bank account in the partner's own name, verified by admin before the first payout),
 * partner announcements with read receipts, and a single audit trail for all of it.
 *
 * Uploaded files are stored outside the web root; m_support_files keeps the private
 * file name, fingerprint and type. No BVN, NIN or other national identity number is
 * collected.
 */

return [
    'version' => '20260928_018',
    'description' => 'support tickets, KYC documents, payout profiles, partner announcements',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_support_files (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  file_ref VARCHAR(40) NOT NULL,
  purpose VARCHAR(24) NOT NULL,
  person_ref VARCHAR(40) NOT NULL DEFAULT '',
  uploaded_by VARCHAR(110) NOT NULL DEFAULT '',
  stored_file VARCHAR(80) NOT NULL,
  original_name VARCHAR(190) NOT NULL DEFAULT '',
  mime VARCHAR(60) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_support_file_ref (file_ref),
  KEY k_support_file_person (person_ref,purpose)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_support_tickets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ticket_ref VARCHAR(24) NOT NULL,
  person_ref VARCHAR(40) NOT NULL,
  member_id VARCHAR(110) NOT NULL DEFAULT '',
  category VARCHAR(60) NOT NULL,
  subject VARCHAR(160) NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'open',
  priority VARCHAR(12) NOT NULL DEFAULT 'normal',
  assigned_to VARCHAR(110) NOT NULL DEFAULT '',
  last_reply_by VARCHAR(12) NOT NULL DEFAULT 'member',
  last_reply_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  closed_by VARCHAR(110) NOT NULL DEFAULT '',
  reopened_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_support_ticket_ref (ticket_ref),
  KEY k_support_ticket_person (person_ref,status),
  KEY k_support_ticket_queue (status,last_reply_at),
  KEY k_support_ticket_assignee (assigned_to,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_support_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ticket_id BIGINT UNSIGNED NOT NULL,
  author_type VARCHAR(12) NOT NULL,
  author_id VARCHAR(110) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  file_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_support_message_ticket (ticket_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_kyc_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  person_ref VARCHAR(40) NOT NULL,
  doc_type VARCHAR(24) NOT NULL,
  doc_subtype VARCHAR(40) NOT NULL DEFAULT '',
  file_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'pending',
  reason VARCHAR(255) NOT NULL DEFAULT '',
  reviewed_by VARCHAR(110) NOT NULL DEFAULT '',
  reviewed_at DATETIME NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_kyc_person (person_ref,doc_type,status),
  KEY k_kyc_queue (status,submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_payout_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  profile_ref VARCHAR(24) NOT NULL,
  person_ref VARCHAR(40) NOT NULL,
  country_code CHAR(2) NOT NULL,
  bank_name VARCHAR(120) NOT NULL,
  bank_code VARCHAR(40) NOT NULL DEFAULT '',
  account_name VARCHAR(190) NOT NULL,
  account_number VARCHAR(40) NOT NULL,
  nominee_name VARCHAR(190) NOT NULL DEFAULT '',
  nominee_relationship VARCHAR(60) NOT NULL DEFAULT '',
  nominee_phone VARCHAR(40) NOT NULL DEFAULT '',
  proof_file_id BIGINT UNSIGNED NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'pending',
  checked_by VARCHAR(110) NOT NULL DEFAULT '',
  checked_at DATETIME NULL,
  verified_by VARCHAR(110) NOT NULL DEFAULT '',
  verified_at DATETIME NULL,
  rejected_by VARCHAR(110) NOT NULL DEFAULT '',
  rejected_at DATETIME NULL,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payout_profile_ref (profile_ref),
  KEY k_payout_profile_person (person_ref,status),
  KEY k_payout_profile_queue (status,submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_payout_banks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  country_code CHAR(2) NOT NULL,
  bank_name VARCHAR(120) NOT NULL,
  bank_code VARCHAR(40) NOT NULL DEFAULT '',
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payout_bank (country_code,bank_name),
  KEY k_payout_bank_country (country_code,enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_announcements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  min_rank INT UNSIGNED NOT NULL DEFAULT 0,
  status VARCHAR(16) NOT NULL DEFAULT 'draft',
  pinned TINYINT(1) NOT NULL DEFAULT 0,
  publish_at DATETIME NULL,
  expires_at DATETIME NULL,
  created_by VARCHAR(110) NOT NULL DEFAULT '',
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_announcement_live (status,publish_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_announcement_reads (
  announcement_id BIGINT UNSIGNED NOT NULL,
  person_ref VARCHAR(40) NOT NULL,
  read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (announcement_id,person_ref),
  KEY k_announcement_read_person (person_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_support_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(24) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  person_ref VARCHAR(40) NOT NULL DEFAULT '',
  action VARCHAR(40) NOT NULL,
  actor_type VARCHAR(12) NOT NULL,
  actor_id VARCHAR(110) NOT NULL DEFAULT '',
  detail VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_support_audit_entity (entity_type,entity_id),
  KEY k_support_audit_person (person_ref,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        /* Nigerian banks with their NIBSS/CBN sort codes, editable (and extendable) in admin. */
        $banks = [
            ['Access Bank', '044'], ['Citibank Nigeria', '023'], ['Ecobank Nigeria', '050'],
            ['Fidelity Bank', '070'], ['First Bank of Nigeria', '011'], ['First City Monument Bank', '214'],
            ['Guaranty Trust Bank', '058'], ['Jaiz Bank', '301'], ['Keystone Bank', '082'],
            ['Polaris Bank', '076'], ['Providus Bank', '101'], ['Stanbic IBTC Bank', '221'],
            ['Standard Chartered Bank', '068'], ['Sterling Bank', '232'], ['Union Bank of Nigeria', '032'],
            ['United Bank for Africa', '033'], ['Unity Bank', '215'], ['Wema Bank', '035'], ['Zenith Bank', '057'],
        ];
        $insert = $db->prepare("INSERT IGNORE INTO m_payout_banks (country_code,bank_name,bank_code,enabled,updated_by) VALUES ('NG',?,?,1,'migration-20260928_018')");
        foreach ($banks as [$name, $code]) {
            $insert->bind_param('ss', $name, $code);
            if (!$insert->execute()) throw new RuntimeException('Migration statement failed (MySQL errno '.$db->errno.').');
        }
    },
];
