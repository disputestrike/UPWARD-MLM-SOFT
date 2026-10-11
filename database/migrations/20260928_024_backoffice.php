<?php
declare(strict_types=1);

/*
 * The Brand Partner Business Center (package BACKOFFICE, wave 2).
 *
 * A sponsor enrolls a new Brand Partner with a pack from the Business Center. The partner is
 * created through network_enroll_distributor() and the first-pack order through the PAYMENTS
 * pipeline (a bank-transfer reservation, or a reserved order when no bank account is set up
 * for the country). These tables remember which order is that partner's first pack, so the
 * partner can pay it later (bank transfer, or Paystack through m/business-pay.php) and the
 * sponsor can follow it.
 *
 *   m_backoffice_enrollments        one row per Brand Partner enrolled with a pack: sponsor, pack,
 *                                   country and currency, the reserved order, the open Paystack
 *                                   attempt for it, and the order that paid it.
 *                                   status: awaiting_payment | paid | no_order (nothing reserved
 *                                   right now: the reservation could not be made or it lapsed)
 *   m_backoffice_enrollment_events  every step on that pack order (reserved, Paystack started,
 *                                   paid, reservation replaced or lapsed), who took it and when.
 *                                   Rows are only ever added.
 */

return [
    'version' => '20260928_024',
    'description' => 'business center: pack enrollments and their payment steps',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_backoffice_enrollments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enrollment_ref VARCHAR(40) NOT NULL,
  member_id VARCHAR(110) NOT NULL,
  person_ref VARCHAR(40) NOT NULL,
  sponsor_id VARCHAR(110) NOT NULL,
  product_id INT NOT NULL,
  country_code CHAR(2) NOT NULL,
  currency CHAR(3) NOT NULL,
  ship_state VARCHAR(80) NOT NULL DEFAULT '',
  fulfillment VARCHAR(80) NOT NULL DEFAULT '',
  order_ref VARCHAR(24) NOT NULL DEFAULT '',
  paystack_reference VARCHAR(40) NOT NULL DEFAULT '',
  paystack_order_ref VARCHAR(24) NOT NULL DEFAULT '',
  paid_order_ref VARCHAR(24) NOT NULL DEFAULT '',
  status VARCHAR(24) NOT NULL DEFAULT 'no_order',
  created_by VARCHAR(110) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  UNIQUE KEY uq_bo_enrollment_ref (enrollment_ref),
  UNIQUE KEY uq_bo_enrollment_member (member_id),
  KEY k_bo_enrollment_sponsor (sponsor_id, created_at),
  KEY k_bo_enrollment_status (status, updated_at),
  KEY k_bo_enrollment_order (order_ref),
  KEY k_bo_enrollment_paystack (paystack_reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_backoffice_enrollment_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enrollment_ref VARCHAR(40) NOT NULL,
  event_type VARCHAR(40) NOT NULL,
  order_ref VARCHAR(24) NOT NULL DEFAULT '',
  detail VARCHAR(500) NOT NULL DEFAULT '',
  actor VARCHAR(110) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_bo_enrollment_events (enrollment_ref, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    },
];
