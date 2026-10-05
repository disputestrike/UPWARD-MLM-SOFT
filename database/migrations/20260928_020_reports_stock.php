<?php
declare(strict_types=1);

return [
    'version' => '20260928_020',
    'description' => 'reports and stock movement ledger',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stock_receipts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  receipt_ref VARCHAR(80) NOT NULL,
  supplier VARCHAR(190) NOT NULL DEFAULT '',
  reference VARCHAR(120) NOT NULL DEFAULT '',
  received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  operator VARCHAR(110) NOT NULL DEFAULT '',
  note VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_stock_receipt_ref (receipt_ref),
  KEY k_stock_receipt_supplier (supplier, received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stock_movements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  delta INT NOT NULL,
  qty_after INT NOT NULL,
  reason VARCHAR(120) NOT NULL,
  reference VARCHAR(120) NOT NULL DEFAULT '',
  supplier VARCHAR(190) NOT NULL DEFAULT '',
  batch VARCHAR(120) NOT NULL DEFAULT '',
  expiry DATE NULL,
  operator VARCHAR(110) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_stock_product_created (product_id, created_at),
  KEY k_stock_reason_created (reason, created_at),
  KEY k_stock_reference (reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        if (migration_table_exists($db, 'm_settings')) {
            migration_exec($db, "INSERT IGNORE INTO m_settings (setting_key,value_json,updated_by)
                VALUES ('stock.low_threshold','20','migration-20260928_020')");
        }
    },
];
