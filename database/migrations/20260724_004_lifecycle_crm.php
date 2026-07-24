<?php
declare(strict_types=1);

return [
    'version' => '20260724_004',
    'description' => 'consent first CRM lifecycle outbox and partner gates',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_email_queue (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  message_ref VARCHAR(120) NULL,
  to_email VARCHAR(190) NOT NULL,
  to_name VARCHAR(190) NOT NULL DEFAULT '',
  flow VARCHAR(40) NOT NULL,
  program_key VARCHAR(80) NOT NULL DEFAULT '',
  program_version VARCHAR(40) NOT NULL DEFAULT '',
  step_key VARCHAR(80) NOT NULL DEFAULT '',
  message_kind VARCHAR(20) NOT NULL DEFAULT 'marketing',
  subject VARCHAR(255) NOT NULL,
  html MEDIUMTEXT NOT NULL,
  payload_sha256 CHAR(64) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'queued',
  delivery_status VARCHAR(32) NOT NULL DEFAULT 'pending',
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  dedupe_key VARCHAR(190) NULL,
  provider_id VARCHAR(190) NULL,
  error VARCHAR(500) NULL,
  claimed_at DATETIME NULL,
  scheduled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_message_ref (message_ref),
  UNIQUE KEY uq_email_dedupe (dedupe_key),
  KEY k_email_queue_status (status, scheduled_at),
  KEY k_email_queue_provider (provider_id),
  KEY k_email_queue_program (program_key, program_version, step_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        foreach ([
            'message_ref' => 'VARCHAR(120) NULL AFTER id',
            'program_key' => "VARCHAR(80) NOT NULL DEFAULT '' AFTER flow",
            'program_version' => "VARCHAR(40) NOT NULL DEFAULT '' AFTER program_key",
            'step_key' => "VARCHAR(80) NOT NULL DEFAULT '' AFTER program_version",
            'message_kind' => "VARCHAR(20) NOT NULL DEFAULT 'marketing' AFTER step_key",
            'payload_sha256' => "CHAR(64) NOT NULL DEFAULT '' AFTER html",
            'delivery_status' => "VARCHAR(32) NOT NULL DEFAULT 'pending' AFTER status",
            'claimed_at' => 'DATETIME NULL AFTER error',
        ] as $column => $definition) {
            migration_add_column($db, 'm_email_queue', $column, $definition);
        }
        migration_add_index($db, 'm_email_queue', 'uq_email_message_ref', 'UNIQUE KEY uq_email_message_ref (message_ref)');
        migration_add_index($db, 'm_email_queue', 'k_email_queue_provider', 'KEY k_email_queue_provider (provider_id)');
        migration_add_index($db, 'm_email_queue', 'k_email_queue_program', 'KEY k_email_queue_program (program_key, program_version, step_key)');

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_carts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  name VARCHAR(190) NOT NULL DEFAULT '',
  items_json JSON NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  reminded TINYINT(1) NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cart_email (email),
  KEY k_cart_scan (status, reminded, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        migration_add_index($db, 'm_carts', 'k_cart_scan', 'KEY k_cart_scan (status, reminded, updated_at)');

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_suppress (
  email VARCHAR(190) NOT NULL PRIMARY KEY,
  reason VARCHAR(80) NOT NULL DEFAULT 'recipient_request',
  source VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        migration_add_column($db, 'm_leads', 'updated_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
        migration_add_column($db, 'm_suppress', 'reason', "VARCHAR(80) NOT NULL DEFAULT 'recipient_request' AFTER email");
        migration_add_column($db, 'm_suppress', 'source', "VARCHAR(80) NOT NULL DEFAULT '' AFTER reason");
        migration_add_column($db, 'm_suppress', 'updated_at', 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at');

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_pw_resets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  token CHAR(64) NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_pw_reset_token (token),
  KEY k_pw_reset_email (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_email_verify (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  token VARCHAR(64) NOT NULL,
  verified TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  verified_at DATETIME NULL,
  UNIQUE KEY uq_email_verify_email (email),
  KEY k_email_verify_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_leads (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  source VARCHAR(60) NOT NULL DEFAULT '',
  code VARCHAR(40) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lead_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_promos (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  kind VARCHAR(12) NOT NULL DEFAULT 'percent',
  value INT NOT NULL DEFAULT 0,
  label VARCHAR(160) NOT NULL DEFAULT '',
  min_subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 0,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_promo_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_crm_contacts (
  email VARCHAR(190) NOT NULL PRIMARY KEY,
  first_name VARCHAR(120) NOT NULL DEFAULT '',
  last_name VARCHAR(120) NOT NULL DEFAULT '',
  source VARCHAR(80) NOT NULL DEFAULT '',
  cohort_fit VARCHAR(32) NOT NULL DEFAULT '',
  routine_friction VARCHAR(32) NOT NULL DEFAULT '',
  stage VARCHAR(32) NOT NULL DEFAULT 'lead',
  consent_status VARCHAR(20) NOT NULL DEFAULT 'unknown',
  consent_updated_at DATETIME NULL,
  first_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  first_paid_at DATETIME NULL,
  last_paid_at DATETIME NULL,
  last_order_ref VARCHAR(24) NOT NULL DEFAULT '',
  paid_order_count INT UNSIGNED NOT NULL DEFAULT 0,
  lifetime_value DECIMAL(12,2) NOT NULL DEFAULT 0,
  suppressed TINYINT(1) NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_crm_stage (stage, last_seen_at),
  KEY k_crm_consent (consent_status, suppressed),
  KEY k_crm_purchase (last_paid_at, paid_order_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_lifecycle_enrollments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  program_key VARCHAR(80) NOT NULL,
  program_version VARCHAR(40) NOT NULL,
  anchor_ref VARCHAR(80) NOT NULL DEFAULT '',
  current_step VARCHAR(80) NOT NULL DEFAULT '',
  status VARCHAR(24) NOT NULL DEFAULT 'active',
  enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  next_action_at DATETIME NULL,
  completed_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lifecycle_enrollment (email, program_key, program_version, anchor_ref),
  KEY k_lifecycle_due (status, next_action_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_lifecycle_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  program_key VARCHAR(80) NOT NULL,
  program_version VARCHAR(40) NOT NULL,
  step_key VARCHAR(80) NOT NULL DEFAULT '',
  event_type VARCHAR(40) NOT NULL,
  event_ref VARCHAR(120) NOT NULL,
  detail_code VARCHAR(80) NOT NULL DEFAULT '',
  occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lifecycle_event_ref (event_ref),
  KEY k_lifecycle_event_contact (email, occurred_at),
  KEY k_lifecycle_event_program (program_key, program_version, event_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_email_provider_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  svix_id VARCHAR(190) NOT NULL,
  provider_message_id VARCHAR(190) NOT NULL DEFAULT '',
  event_type VARCHAR(80) NOT NULL,
  payload_sha256 CHAR(64) NOT NULL,
  outcome VARCHAR(40) NOT NULL DEFAULT 'received',
  occurred_at DATETIME NULL,
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at DATETIME NULL,
  UNIQUE KEY uq_email_provider_svix (svix_id),
  KEY k_email_provider_message (provider_message_id, received_at),
  KEY k_email_provider_type (event_type, received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_partner_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_ref VARCHAR(40) NOT NULL,
  user_id VARCHAR(110) NOT NULL,
  partner_type VARCHAR(24) NOT NULL DEFAULT 'affiliate',
  status VARCHAR(24) NOT NULL DEFAULT 'applied',
  terms_version VARCHAR(40) NOT NULL DEFAULT '',
  disclosure_version VARCHAR(40) NOT NULL DEFAULT '',
  terms_accepted_at DATETIME NULL,
  disclosure_accepted_at DATETIME NULL,
  approved_by VARCHAR(110) NOT NULL DEFAULT '',
  approved_at DATETIME NULL,
  suspended_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_partner_ref (partner_ref),
  UNIQUE KEY uq_partner_user (user_id),
  KEY k_partner_status (status, approved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_partner_terms_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_ref VARCHAR(40) NOT NULL,
  event_type VARCHAR(32) NOT NULL,
  terms_version VARCHAR(40) NOT NULL DEFAULT '',
  disclosure_version VARCHAR(40) NOT NULL DEFAULT '',
  actor_id VARCHAR(110) NOT NULL DEFAULT '',
  ip_hash CHAR(64) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_partner_terms_ref (partner_ref, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_referral_attributions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  attribution_ref VARCHAR(40) NOT NULL,
  partner_ref VARCHAR(40) NOT NULL,
  visitor_token_hash CHAR(64) NOT NULL,
  order_ref VARCHAR(24) NOT NULL DEFAULT '',
  status VARCHAR(24) NOT NULL DEFAULT 'captured',
  captured_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  converted_at DATETIME NULL,
  UNIQUE KEY uq_referral_attribution (attribution_ref),
  KEY k_referral_partner (partner_ref, captured_at),
  KEY k_referral_order (order_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_add_column($db, 'm_commissions', 'partner_ref', "VARCHAR(40) NOT NULL DEFAULT '' AFTER referrer_type");
        migration_add_column($db, 'm_commissions', 'terms_version', "VARCHAR(40) NOT NULL DEFAULT '' AFTER partner_ref");
        migration_add_index($db, 'm_commissions', 'k_commission_partner', 'KEY k_commission_partner (partner_ref, status, created_at)');
    },
];
