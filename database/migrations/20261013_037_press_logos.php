<?php
declare(strict_types=1);

/*
 * "As seen in": the press and partner logos the owner uploads in Admin > Press logos. The home page shows the
 * band only while at least one logo is switched on, so nothing invented ever appears.
 */

return [
    'version' => '20261013_037',
    'description' => 'press logos for the "as seen in" band',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_press_logos')) return;
        migration_exec($db, "CREATE TABLE m_press_logos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            url VARCHAR(255) NOT NULL DEFAULT '',
            image VARCHAR(120) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    },
];
