<?php
declare(strict_types=1);

/*
 * "Tell me when it is back": a shopper on a sold-out product page leaves an email address and gets one email when
 * the bottle is on the shelf again (m/notify-me.php takes the request, m/cron.d/55-back-in-stock.php sends it).
 * One row per product and address; notified_at is set when the email is queued, so it is sent once.
 */

return [
    'version' => '20261126_049',
    'description' => 'back in stock: one-time restock notices a shopper asked for',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_stock_alerts')) return;
        $sql = 'CREATE TABLE m_stock_alerts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            email VARCHAR(190) NOT NULL,
            created_at DATETIME NOT NULL,
            notified_at DATETIME NULL,
            UNIQUE KEY uq_stock_alert (product_id, email),
            KEY idx_stock_alert_waiting (notified_at, product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        if (!$db->query($sql)) throw new RuntimeException('m_stock_alerts could not be created: '.$db->error);
    },
];
