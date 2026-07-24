<?php
declare(strict_types=1);

return [
    'version' => '20260724_003',
    'description' => 'consent-first founding pilot waitlist',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_rate (
  rkey VARCHAR(160) NOT NULL PRIMARY KEY,
  hits INT NOT NULL DEFAULT 0,
  reset_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_launch_waitlist (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  cohort_fit VARCHAR(32) NOT NULL,
  routine_friction VARCHAR(32) NOT NULL,
  source VARCHAR(80) NOT NULL DEFAULT 'founding-pilot-v1',
  utm_source VARCHAR(120) NOT NULL DEFAULT '',
  utm_medium VARCHAR(120) NOT NULL DEFAULT '',
  utm_campaign VARCHAR(120) NOT NULL DEFAULT '',
  utm_content VARCHAR(120) NOT NULL DEFAULT '',
  utm_term VARCHAR(120) NOT NULL DEFAULT '',
  referrer VARCHAR(300) NOT NULL DEFAULT '',
  landing VARCHAR(200) NOT NULL DEFAULT '',
  ip_hash CHAR(64) NOT NULL,
  consented_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_launch_waitlist_email (email),
  KEY k_launch_waitlist_cohort (cohort_fit, created_at),
  KEY k_launch_waitlist_friction (routine_friction, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_marketing_consent_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  channel VARCHAR(16) NOT NULL DEFAULT 'email',
  action VARCHAR(16) NOT NULL,
  source VARCHAR(80) NOT NULL,
  legal_version VARCHAR(40) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_marketing_consent_email (email, channel, created_at),
  KEY k_marketing_consent_source (source, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    },
];
