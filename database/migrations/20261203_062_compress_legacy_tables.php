<?php
declare(strict_types=1);

/*
 * The full legacy member import fits on the Railway trial disk (2026-12-03).
 *
 * Production's MySQL volume is 434 MB on Railway's free trial and cannot grow. MySQL's own files (system tablespace,
 * undo, doublewrite, redo, temporary) take about 129 MB of it. With the import fully applied, the data takes 389 MB on
 * disk (measured on a copy of the real member data), so bin/legacy-preservation.php --apply stopped when the disk
 * filled, with 14.5k of its 195k record snapshots written.
 *
 * Most of that space is history that is written once and seldom read: the import's record snapshots
 * (m_legacy_record_versions, 164 MB alone), the old system's own tables, and the ledgers the import builds from them.
 * The new site writes none of these (it only looks a member ID up in user_registration). This rebuilds them in
 * InnoDB's compressed row format: the snapshots in 4 KB pages, the others in 8 KB pages. Measured on that copy, the
 * thirteen tables drop from 312 MB to 100 MB, and all the data together from 389 MB to 177 MB. In production's order
 * (compressed with 14.5k snapshots and the ledgers empty, then filled by the import) on MySQL 8.4 the data ends at
 * 193 MB, about 322 MB of the 434 with MySQL's own files. The rows are not changed, only how InnoDB stores them. The
 * tables the live site writes on every enrolment, sign-in and order (m_people, the sponsor and binary closures,
 * m_orders) are left as they are.
 *
 * A table that is missing (a fresh install has none of the old system's tables), is not an InnoDB table, or is
 * already compressed in the wanted page size is skipped, so this is safe to run again. Each table is rebuilt in place
 * (ALGORITHM=INPLACE): that needs free disk only for the new, smaller copy, lets reads and writes go on meanwhile, and
 * does not re-check old values such as the zero dates in the old tables. A server that cannot hold compressed tables
 * (innodb_file_per_table off, or pages larger than 16 KB) is left as it is. MySQL 8.4 and 9.x.
 */

return [
    'version' => '20261203_062',
    'description' => 'legacy history tables stored compressed, so the full member import fits the 434 MB trial disk',
    'up' => static function (mysqli $db): void {
        /* table => compressed page size in KB */
        $tables = [
            'm_legacy_record_versions' => 4,
            /* the old system's tables, loaded from its export */
            'manage_bv_history' => 8,
            'level_income_binary' => 8,
            'credit_debit' => 8,
            'visitor' => 8,
            'manage_bv_history_direct' => 8,
            'user_registration' => 8,
            'matrix_downline' => 8,
            'credit_debit_leps' => 8,
            /* the ledgers bin/legacy-preservation.php builds from them */
            'm_legacy_financial_entries' => 8,
            'm_legacy_balances' => 8,
            'm_legacy_orders' => 8,
            'm_legacy_order_items' => 8,
        ];

        $server = $db->query('SELECT @@innodb_file_per_table, @@innodb_page_size');
        $settings = $server ? $server->fetch_row() : null;
        if (!$settings) throw new RuntimeException('InnoDB settings could not be read: '.$db->error);
        if ((int)$settings[0] !== 1 || (int)$settings[1] > 16384) return;

        $find = $db->prepare("SELECT ENGINE, ROW_FORMAT, CREATE_OPTIONS FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND TABLE_TYPE='BASE TABLE' LIMIT 1");
        if (!$find) throw new RuntimeException('table formats could not be read: '.$db->error);

        foreach ($tables as $table => $kb) {
            $find->bind_param('s', $table);
            if (!$find->execute()) throw new RuntimeException('table format could not be read: '.$table);
            $row = $find->get_result()->fetch_assoc();
            if (!$row) continue;   /* not there: nothing to compress */
            if (strtolower((string)$row['ENGINE']) !== 'innodb') continue;
            if (strtolower((string)$row['ROW_FORMAT']) === 'compressed') {
                /* without a KEY_BLOCK_SIZE of its own a compressed table uses half the server's page size */
                $have = preg_match('/\bKEY_BLOCK_SIZE=(\d+)\b/i', (string)$row['CREATE_OPTIONS'], $m) ? (int)$m[1] : intdiv((int)$settings[1], 2048);
                if ($have === $kb) continue;
            }
            migration_exec($db, 'ALTER TABLE '.migration_ident($table).' ROW_FORMAT=COMPRESSED KEY_BLOCK_SIZE='.$kb.', ALGORITHM=INPLACE');
        }
    },
];
