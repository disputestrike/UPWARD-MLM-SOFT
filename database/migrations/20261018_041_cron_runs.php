<?php
declare(strict_types=1);

/*
 * A record of every scheduled-jobs run (m/inc/cron_runner.php), so Admin > Scheduled jobs shows that the weekly
 * commission close, payment expiry, Smartship renewals and the email queue are actually running. Kept 30 days.
 */

return [
    'version' => '20261018_041',
    'description' => 'scheduled jobs: a log of each run',
    'up' => static function (mysqli $db): void {
        if (migration_table_exists($db, 'm_cron_runs')) return;
        $sql = 'CREATE TABLE m_cron_runs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            trigger_source VARCHAR(120) NOT NULL DEFAULT \'scheduler\',
            started_at DATETIME NOT NULL,
            finished_at DATETIME NOT NULL,
            status VARCHAR(16) NOT NULL,
            log_text MEDIUMTEXT NOT NULL,
            failures TEXT NOT NULL,
            KEY idx_cron_runs_started (started_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        if (!$db->query($sql)) throw new RuntimeException('m_cron_runs could not be created: '.$db->error);
    },
];
