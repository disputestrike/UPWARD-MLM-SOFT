<?php
declare(strict_types=1);

/*
 * Partner facts for the Reward Plan (owner, 2026-12-17; build step 3): two tables the weekly close reads instead of working
 * the same facts out again from old and new records each week.
 *
 *   m_partner_facts           one row per Brand Partner: old system or this site, the day they joined, where and when they
 *                             bought their first pack (or never), and their first pack on this site.
 *   m_customer_first_orders   the first order of each customer: the customer bonus pays on reorders only.
 *
 * Tables only. They are filled, and kept current, by m/inc/partner_facts.php (the scheduler job 47-partner-facts). Nothing
 * reads them yet, so nobody's pay changes. Safe to run again.
 */

return [
    'version' => '20261217_100',
    'description' => "Reward Plan partner facts: sign-up, first pack (old system or this site), each customer's first order",
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_partner_facts (
  member_id VARCHAR(110) NOT NULL PRIMARY KEY,
  person_id BIGINT UNSIGNED NOT NULL,
  origin VARCHAR(8) NOT NULL,
  signed_up_on DATE NOT NULL,
  signed_up_at DATETIME NULL,
  first_pack_where VARCHAR(12) NULL,
  first_pack_on DATE NULL,
  first_pack_at DATETIME NULL,
  first_pack_ref VARCHAR(120) NOT NULL DEFAULT '',
  site_first_pack_at DATETIME NULL,
  site_first_pack_ref VARCHAR(80) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_partner_facts_person (person_id),
  KEY k_partner_facts_pack (first_pack_where, origin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_customer_first_orders (
  customer_id VARCHAR(110) NOT NULL PRIMARY KEY,
  order_ref VARCHAR(80) NOT NULL,
  ordered_at DATETIME NOT NULL,
  sponsor_id VARCHAR(110) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_customer_first_orders_order (order_ref),
  KEY k_customer_first_orders_sponsor (sponsor_id, ordered_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    },
];
