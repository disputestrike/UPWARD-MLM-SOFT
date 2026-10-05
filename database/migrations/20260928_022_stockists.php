<?php
declare(strict_types=1);

/*
 * The stockist programme (the original software's franchise panel).
 *
 * A stockist is a Brand Partner approved to hold stock in a city. They buy stock from the
 * company at the member price in their country's currency, hand routed orders to the named
 * buyer against a one-time code the buyer receives, sell over the counter, move stock to other
 * stockists with admin approval and write off damaged stock with a reason.
 *
 *   m_stockists                    accounts and applications (one open record per Brand Partner)
 *   m_stockist_inventory           stock on hand per stockist and product, never below zero
 *   m_stockist_movements           every change to stockist stock, with the reason and who made it
 *   m_stockist_purchases (+items)  stock purchase requests, frozen prices, payment and fulfilment
 *   m_stockist_transfers           stockist-to-stockist transfers awaiting admin approval
 *   m_stockist_handover_codes      hashed, expiring, attempt-limited buyer codes per routed order
 *   m_stockist_counter_sales (+items)  walk-in sales from stockist stock
 *
 * m_orders.fulfillment_stockist_id already exists (migration 20260928_013).
 */

return [
    'version' => '20260928_022',
    'description' => 'stockist programme: accounts, inventory, purchases, transfers, handover codes, counter sales',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stockists (
  stockist_id VARCHAR(40) NOT NULL PRIMARY KEY,
  member_id VARCHAR(110) NOT NULL,
  person_ref VARCHAR(40) NOT NULL DEFAULT '',
  name VARCHAR(190) NOT NULL,
  phone VARCHAR(60) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  address VARCHAR(500) NOT NULL DEFAULT '',
  city VARCHAR(120) NOT NULL DEFAULT '',
  state VARCHAR(120) NOT NULL DEFAULT '',
  country_code CHAR(2) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'pending',
  open_member_id VARCHAR(110) GENERATED ALWAYS AS (CASE WHEN status IN ('pending','active','suspended') THEN member_id ELSE NULL END) STORED,
  decided_by VARCHAR(110) NOT NULL DEFAULT '',
  decided_at DATETIME NULL,
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_stockist_open_member (open_member_id),
  KEY k_stockist_member (member_id,status),
  KEY k_stockist_country (country_code,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stockist_inventory (
  stockist_id VARCHAR(40) NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (stockist_id,product_id),
  KEY k_stockist_inventory_product (product_id),
  CONSTRAINT chk_stockist_inventory_not_negative CHECK (qty >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stockist_movements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  stockist_id VARCHAR(40) NOT NULL,
  product_id INT NOT NULL,
  delta INT NOT NULL,
  qty_after INT NOT NULL,
  reason VARCHAR(24) NOT NULL,
  reference VARCHAR(80) NOT NULL DEFAULT '',
  note VARCHAR(255) NOT NULL DEFAULT '',
  operator VARCHAR(110) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_stockist_movement_stockist (stockist_id,created_at),
  KEY k_stockist_movement_reference (reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stockist_purchases (
  request_ref VARCHAR(40) NOT NULL PRIMARY KEY,
  stockist_id VARCHAR(40) NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'requested',
  country_code CHAR(2) NOT NULL,
  currency CHAR(3) NOT NULL,
  sales_rate DECIMAL(14,4) NOT NULL DEFAULT 1,
  total_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
  total_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  payment_method VARCHAR(24) NOT NULL DEFAULT 'bank_transfer',
  payment_reference VARCHAR(40) NOT NULL,
  paystack_reference VARCHAR(100) NOT NULL DEFAULT '',
  stockist_note VARCHAR(500) NOT NULL DEFAULT '',
  requested_by VARCHAR(110) NOT NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_reference VARCHAR(120) NOT NULL DEFAULT '',
  paid_by VARCHAR(110) NOT NULL DEFAULT '',
  paid_at DATETIME NULL,
  fulfilled_by VARCHAR(110) NOT NULL DEFAULT '',
  fulfilled_at DATETIME NULL,
  decided_by VARCHAR(110) NOT NULL DEFAULT '',
  decided_at DATETIME NULL,
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  UNIQUE KEY uq_stockist_purchase_payment_ref (payment_reference),
  KEY k_stockist_purchase_stockist (stockist_id,status,requested_at),
  KEY k_stockist_purchase_status (status,requested_at),
  KEY k_stockist_purchase_paystack (paystack_reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stockist_purchase_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_ref VARCHAR(40) NOT NULL,
  product_id INT NOT NULL,
  product_name VARCHAR(190) NOT NULL DEFAULT '',
  qty INT NOT NULL,
  unit_usd DECIMAL(14,2) NOT NULL DEFAULT 0,
  unit_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  KEY k_stockist_purchase_items (request_ref,product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stockist_transfers (
  transfer_ref VARCHAR(40) NOT NULL PRIMARY KEY,
  from_stockist_id VARCHAR(40) NOT NULL,
  to_stockist_id VARCHAR(40) NOT NULL,
  product_id INT NOT NULL,
  qty INT NOT NULL,
  status VARCHAR(24) NOT NULL DEFAULT 'requested',
  note VARCHAR(500) NOT NULL DEFAULT '',
  requested_by VARCHAR(110) NOT NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_by VARCHAR(110) NOT NULL DEFAULT '',
  decided_at DATETIME NULL,
  decision_note VARCHAR(500) NOT NULL DEFAULT '',
  KEY k_stockist_transfer_from (from_stockist_id,status,requested_at),
  KEY k_stockist_transfer_to (to_stockist_id,status,requested_at),
  KEY k_stockist_transfer_status (status,requested_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stockist_handover_codes (
  order_ref VARCHAR(24) NOT NULL PRIMARY KEY,
  stockist_id VARCHAR(40) NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  attempts INT NOT NULL DEFAULT 0,
  issue_count INT NOT NULL DEFAULT 0,
  issued_by VARCHAR(110) NOT NULL DEFAULT '',
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  used_by VARCHAR(110) NOT NULL DEFAULT '',
  used_at DATETIME NULL,
  KEY k_stockist_handover_stockist (stockist_id,issued_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stockist_counter_sales (
  sale_ref VARCHAR(40) NOT NULL PRIMARY KEY,
  stockist_id VARCHAR(40) NOT NULL,
  buyer_name VARCHAR(190) NOT NULL DEFAULT '',
  buyer_phone VARCHAR(60) NOT NULL DEFAULT '',
  buyer_email VARCHAR(190) NOT NULL DEFAULT '',
  buyer_member_id VARCHAR(110) NOT NULL DEFAULT '',
  price_channel VARCHAR(24) NOT NULL DEFAULT 'retail',
  currency CHAR(3) NOT NULL,
  total_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  operator VARCHAR(110) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_stockist_counter_stockist (stockist_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_stockist_counter_sale_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  sale_ref VARCHAR(40) NOT NULL,
  product_id INT NOT NULL,
  product_name VARCHAR(190) NOT NULL DEFAULT '',
  qty INT NOT NULL,
  unit_local DECIMAL(14,2) NOT NULL DEFAULT 0,
  KEY k_stockist_counter_items (sale_ref,product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        /* Defaults. The programme (checkout pickup, purchase requests) stays off until an admin
           switches it on. Existing values are left alone. */
        migration_exec($db, "INSERT IGNORE INTO m_settings (setting_key,value_json,updated_by) VALUES
            ('stockist.enabled','false','migration-20260928_022'),
            ('stockist.handover_code_minutes','60','migration-20260928_022'),
            ('stockist.delivery_fee_points_per_bottle','1','migration-20260928_022')");
    },
];
