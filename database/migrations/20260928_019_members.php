<?php
declare(strict_types=1);

/*
 * Admin members, genealogy and staff access (package ADMIN-MEMBERS).
 *
 * m_member_profiles         admin-maintained profile details for a Brand Partner (address, country,
 *                           date of birth, nominee) and the reason for the latest status change.
 * m_member_audit            every admin change to a member, customer or operator: who, when, what
 *                           changed (before/after) and why. Nothing here is ever deleted.
 * m_member_change_requests  two-person changes: sponsor moves, placement moves and terminations
 *                           (status changes to or from "terminated"). One named operator requests,
 *                           a different named operator approves; tree moves rebuild the closure
 *                           tables in the approving transaction. pending_key allows only one
 *                           pending request per member and change type.
 * m_customer_admin_profiles admin notes and phone for retail customers (keyed by email).
 * m_admin_operators         gains optional per-page permissions and a country scope, like the
 *                           original sub-admin screen.
 * m_admin_operator_invites  gains cancelled_at so an invitation can be withdrawn or replaced.
 */

return [
    'version' => '20260928_019',
    'description' => 'admin members: profiles, audit, two-person member changes, customer notes, operator page permissions and country scope',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_member_profiles (
  member_id VARCHAR(110) NOT NULL PRIMARY KEY,
  date_of_birth DATE NULL,
  address_line1 VARCHAR(190) NOT NULL DEFAULT '',
  address_line2 VARCHAR(190) NOT NULL DEFAULT '',
  city VARCHAR(120) NOT NULL DEFAULT '',
  state VARCHAR(120) NOT NULL DEFAULT '',
  postal_code VARCHAR(32) NOT NULL DEFAULT '',
  country_code CHAR(2) NOT NULL DEFAULT '',
  nominee_name VARCHAR(190) NOT NULL DEFAULT '',
  nominee_relationship VARCHAR(80) NOT NULL DEFAULT '',
  status_reason VARCHAR(255) NOT NULL DEFAULT '',
  status_changed_by VARCHAR(110) NOT NULL DEFAULT '',
  status_changed_at DATETIME NULL,
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_member_profile_country (country_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_member_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  subject_type VARCHAR(16) NOT NULL,
  subject_id VARCHAR(190) NOT NULL,
  action VARCHAR(48) NOT NULL,
  detail_json TEXT NOT NULL,
  reason VARCHAR(500) NOT NULL DEFAULT '',
  operator_id VARCHAR(110) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_member_audit_subject (subject_type, subject_id, id),
  KEY k_member_audit_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_member_change_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_ref VARCHAR(80) NOT NULL,
  member_id VARCHAR(110) NOT NULL,
  change_type VARCHAR(16) NOT NULL,
  from_sponsor_id VARCHAR(110) NOT NULL DEFAULT '',
  from_parent_id VARCHAR(110) NOT NULL DEFAULT '',
  from_leg VARCHAR(8) NOT NULL DEFAULT '',
  from_status VARCHAR(24) NOT NULL DEFAULT '',
  to_sponsor_id VARCHAR(110) NOT NULL DEFAULT '',
  to_parent_id VARCHAR(110) NOT NULL DEFAULT '',
  to_leg VARCHAR(8) NOT NULL DEFAULT '',
  to_status VARCHAR(24) NOT NULL DEFAULT '',
  reason VARCHAR(500) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'pending',
  requested_by VARCHAR(110) NOT NULL,
  decided_by VARCHAR(110) NOT NULL DEFAULT '',
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  result_json TEXT NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  pending_key VARCHAR(140) GENERATED ALWAYS AS (CASE WHEN status='pending' THEN CONCAT(member_id,':',change_type) ELSE NULL END) STORED,
  UNIQUE KEY uq_member_change_ref (request_ref),
  UNIQUE KEY uq_member_change_pending (pending_key),
  KEY k_member_change_status (status, requested_at),
  KEY k_member_change_member (member_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_customer_admin_profiles (
  email VARCHAR(190) NOT NULL PRIMARY KEY,
  phone VARCHAR(60) NOT NULL DEFAULT '',
  notes TEXT NULL,
  updated_by VARCHAR(110) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        if (migration_table_exists($db, 'm_admin_operators')) {
            /* JSON list of admin page scripts; empty means "every page the role allows". */
            migration_add_column($db, 'm_admin_operators', 'page_permissions', 'TEXT NULL');
            /* Comma-separated ISO country codes; empty means "all countries". */
            migration_add_column($db, 'm_admin_operators', 'country_scope', "VARCHAR(255) NOT NULL DEFAULT ''");
        }
        if (migration_table_exists($db, 'm_admin_operator_invites')) {
            migration_add_column($db, 'm_admin_operator_invites', 'cancelled_at', 'DATETIME NULL');
        }
    },
];
