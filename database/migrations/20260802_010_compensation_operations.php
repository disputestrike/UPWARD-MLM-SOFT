<?php
declare(strict_types=1);

return [
    'version' => '20260802_010',
    'description' => 'versioned compensation controls and payout export evidence',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_compensation_plan_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  plan_version VARCHAR(80) NOT NULL,
  effective_from DATETIME NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'draft',
  rules_json JSON NOT NULL,
  rules_sha256 CHAR(64) NOT NULL,
  created_by VARCHAR(110) NOT NULL,
  approved_by VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  approved_at DATETIME NULL,
  retired_at DATETIME NULL,
  UNIQUE KEY uq_comp_plan_version (plan_version),
  KEY k_comp_plan_effective (status,effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_catalog_publications (
  product_id BIGINT NOT NULL PRIMARY KEY,
  publication_status VARCHAR(24) NOT NULL DEFAULT 'draft',
  approved_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  approved_points DECIMAL(14,4) NOT NULL DEFAULT 0,
  approved_bv DECIMAL(14,4) NOT NULL DEFAULT 0,
  approved_stock INT UNSIGNED NOT NULL DEFAULT 0,
  product_sha256 CHAR(64) NOT NULL,
  published_by VARCHAR(110) NOT NULL DEFAULT '',
  retired_by VARCHAR(110) NOT NULL DEFAULT '',
  published_at DATETIME NULL,
  retired_at DATETIME NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY k_catalog_publication_status (publication_status,product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_add_column($db, 'm_compensation_payout_requests', 'destination_email', "VARCHAR(190) NOT NULL DEFAULT '' AFTER currency");
        migration_add_column($db, 'm_compensation_payout_requests', 'batch_ref', "VARCHAR(100) NOT NULL DEFAULT '' AFTER provider_ref");
        migration_add_column($db, 'm_compensation_payout_requests', 'exported_by', "VARCHAR(110) NOT NULL DEFAULT '' AFTER batch_ref");
        migration_add_column($db, 'm_compensation_payout_requests', 'exported_at', 'DATETIME NULL AFTER exported_by');
        migration_add_column($db, 'm_compensation_payout_requests', 'row_version', 'BIGINT UNSIGNED NOT NULL DEFAULT 1 AFTER exported_at');
        migration_add_index($db, 'm_compensation_payout_requests', 'k_comp_payout_batch', 'KEY k_comp_payout_batch (batch_ref,status)');
    },
];
