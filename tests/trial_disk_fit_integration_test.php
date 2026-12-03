<?php
declare(strict_types=1);

/*
 * The legacy history tables stored compressed (migration 20261203_062), against a real MySQL. Production's volume is
 * 434 MB on Railway's free trial, and the full legacy member import fits only with these tables compressed. This test
 * holds what the migration promises:
 *   1. on the migrated integration database the import's own tables are compressed in the right page size, the tables
 *      the live site writes are not, and running it again rebuilds nothing;
 *   2. on a scratch database shaped like the old data (zero dates included, under the server's strict mode) every
 *      listed table that is there ends compressed in its page size with every row unchanged, a table already right
 *      is left alone, a table compressed in another page size is redone, a MyISAM table and a table not on the list
 *      are left alone, and a missing table is skipped without an error;
 *   3. a second run on that database changes nothing.
 * The scratch database is dropped at the end.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/inc/lib.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function tf_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function tf_sql(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('fixture failed: '.$db->error.' :: '.$sql); }
function tf_scalar(mysqli $db, string $sql) { $r = $db->query($sql); return $r ? ($r->fetch_row()[0] ?? null) : null; }
/* engine, row format, page size in KB (0 when not compressed) and tablespace id; a rebuild gives a table a new tablespace */
function tf_format(mysqli $db, string $table): ?array {
    $t = $db->real_escape_string($table);
    $r = $db->query("SELECT TABLE_SCHEMA, ENGINE, ROW_FORMAT, CREATE_OPTIONS FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$t}'");
    $row = $r ? $r->fetch_assoc() : null;
    if (!$row) return null;
    $compressed = strtolower((string)$row['ROW_FORMAT']) === 'compressed';
    $kb = !$compressed ? 0 : (preg_match('/KEY_BLOCK_SIZE=(\d+)/i', (string)$row['CREATE_OPTIONS'], $m) ? (int)$m[1] : 8);
    /* by name, in INNODB_TABLESPACES: INNODB_TABLES reads every table on the server and takes minutes on a busy one */
    $space = (int)tf_scalar($db, "SELECT SPACE FROM information_schema.INNODB_TABLESPACES WHERE NAME='".$db->real_escape_string($row['TABLE_SCHEMA'].'/'.$table)."'");
    return ['engine' => strtolower((string)$row['ENGINE']), 'format' => strtolower((string)$row['ROW_FORMAT']), 'kb' => $kb, 'space' => $space];
}
/* every row, in key order, as one digest: the same digest means the same data */
function tf_digest(mysqli $db, string $table): string {
    $r = $db->query('SELECT * FROM `'.$table.'` ORDER BY 1');
    if (!$r) throw new RuntimeException('could not read '.$table.': '.$db->error);
    return hash('sha256', json_encode($r->fetch_all(MYSQLI_NUM), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR));
}
if (!function_exists('migration_ident')) {
    function migration_ident(string $name): string { if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) throw new InvalidArgumentException('Unsafe SQL identifier.'); return '`'.$name.'`'; }
}
if (!function_exists('migration_exec')) {
    function migration_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('Migration statement failed (MySQL errno '.$db->errno.'): '.$db->error); }
}

/* the file runs the way bin/migrate.php runs every migration */
$file = __DIR__.'/../database/migrations/20261203_062_compress_legacy_tables.php';
$migration = require $file;
tf_check('migration 062 has the shape bin/migrate.php reads (version from its file name, a description that fits, an up function)',
    is_array($migration) && ($migration['version'] ?? '') === '20261203_062' && str_starts_with(basename($file), '20261203_062_')
    && is_string($migration['description'] ?? null) && strlen($migration['description']) <= 190 && ($migration['up'] ?? null) instanceof Closure);
$up = $migration['up'];

$canCompress = (int)tf_scalar($db, 'SELECT @@innodb_file_per_table') === 1 && (int)tf_scalar($db, 'SELECT @@innodb_page_size') <= 16384;
tf_check('this server can hold compressed tables (innodb_file_per_table on, 16 KB pages or smaller)', $canCompress);

/* ---------- 1. the migrated integration database ---------- */
tf_check('bin/migrate.php applied migration 062 here', (int)tf_scalar($db, "SELECT COUNT(*) FROM schema_migrations WHERE version='20261203_062'") === 1);
$own = ['m_legacy_record_versions' => 4, 'm_legacy_financial_entries' => 8, 'm_legacy_balances' => 8, 'm_legacy_orders' => 8, 'm_legacy_order_items' => 8];
foreach ($own as $table => $kb) {
    $f = tf_format($db, $table);
    tf_check("{$table} (migration 009) is compressed in {$kb} KB pages", $f !== null && $f['format'] === 'compressed' && $f['kb'] === $kb, json_encode($f));
}
foreach (['m_people', 'm_orders', 'm_sponsor_closure', 'm_binary_closure'] as $table) {
    $f = tf_format($db, $table);
    tf_check("{$table}, written by the live site, is not compressed", $f !== null && $f['format'] !== 'compressed', json_encode($f));
}
$spaces = []; foreach (array_keys($own) as $table) $spaces[$table] = tf_format($db, $table)['space'] ?? null;
$counts = []; foreach (array_keys($own) as $table) $counts[$table] = (int)tf_scalar($db, "SELECT COUNT(*) FROM `{$table}`");
$error = '';
try { $up($db); } catch (Throwable $e) { $error = $e->getMessage(); }
$same = true; foreach (array_keys($own) as $table) $same = $same && (tf_format($db, $table)['space'] ?? null) === $spaces[$table] && (int)tf_scalar($db, "SELECT COUNT(*) FROM `{$table}`") === $counts[$table];
tf_check('running it again on the integration database rebuilds nothing and changes no row', $error === '' && $same, $error);

/* ---------- 2. a scratch database shaped like the old data ---------- */
$cfg = db_config();
$scratchName = substr((string)$cfg['name'], 0, 40).'_tdfit';
$db->query('DROP DATABASE IF EXISTS `'.$db->real_escape_string($scratchName).'`');
if (!$db->query('CREATE DATABASE `'.$db->real_escape_string($scratchName).'` CHARACTER SET utf8mb4')) {
    tf_check('a scratch database can be created for the check', false, $db->error);
} else {
    $s = @new mysqli((string)$cfg['host'], (string)$cfg['user'], (string)$cfg['pass'], $scratchName, (int)$cfg['port']);
    try {
        if ($s->connect_errno) throw new RuntimeException('scratch database connection failed: '.$s->connect_error);
        $s->set_charset('utf8mb4');

        /* the snapshot table exactly as migration 009 creates it */
        tf_sql($s, <<<'SQL'
CREATE TABLE m_legacy_record_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  run_ref VARCHAR(80) NOT NULL,
  source_table VARCHAR(80) NOT NULL,
  source_pk VARCHAR(190) NOT NULL,
  subject_id VARCHAR(110) NOT NULL DEFAULT '',
  record_sha256 CHAR(64) NOT NULL,
  payload_json JSON NOT NULL,
  captured_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_legacy_record_version (source_table, source_pk, record_sha256),
  KEY k_legacy_record_run (run_ref, source_table),
  KEY k_legacy_record_subject (subject_id, source_table)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        /* an old-system table holding zero dates, as the real export does */
        tf_sql($s, "CREATE TABLE user_registration (id BIGINT NOT NULL PRIMARY KEY, user_id VARCHAR(110) NOT NULL, first_name VARCHAR(100) NOT NULL DEFAULT '', issue_date DATE NULL, registration_date DATETIME NULL, KEY k_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        /* already compressed, but in 16 KB pages: must be redone in 8 */
        tf_sql($s, "CREATE TABLE credit_debit (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) NOT NULL, credit_amt DECIMAL(14,2) NOT NULL DEFAULT 0, remark VARCHAR(255) NOT NULL DEFAULT '', KEY k_cd_user (user_id)) ENGINE=InnoDB ROW_FORMAT=COMPRESSED KEY_BLOCK_SIZE=16 DEFAULT CHARSET=utf8mb4");
        /* already right: explicitly 8 KB, and compressed without a page size of its own (half of 16 KB) */
        tf_sql($s, "CREATE TABLE m_legacy_orders (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, order_ref VARCHAR(100) NOT NULL, total DECIMAL(14,2) NOT NULL DEFAULT 0, UNIQUE KEY uq_o (order_ref)) ENGINE=InnoDB ROW_FORMAT=COMPRESSED KEY_BLOCK_SIZE=8 DEFAULT CHARSET=utf8mb4");
        tf_sql($s, "CREATE TABLE m_legacy_balances (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, balance_ref VARCHAR(100) NOT NULL, amount DECIMAL(14,2) NOT NULL DEFAULT 0, UNIQUE KEY uq_b (balance_ref)) ENGINE=InnoDB ROW_FORMAT=COMPRESSED DEFAULT CHARSET=utf8mb4");
        /* on the list but not InnoDB, and an InnoDB table that is not on the list */
        tf_sql($s, "CREATE TABLE visitor (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(64) NOT NULL DEFAULT '') ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        tf_sql($s, "CREATE TABLE m_orders (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, ref VARCHAR(64) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $insert = $s->prepare('INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json) VALUES (?,?,?,?,?,?)');
        for ($i = 1; $i <= 600; $i++) {
            $run = 'LEGACY-TEST'; $source = $i % 3 ? 'user_registration' : 'credit_debit'; $pk = (string)$i; $subject = 'UPW'.(100000 + $i % 97);
            $payload = json_encode(['id' => $i, 'user_id' => $subject, 'note' => str_repeat('legacy history row '.$i.' ', 8), 'amount' => $i * 1.25]);
            $sha = hash('sha256', $payload);
            $insert->bind_param('ssssss', $run, $source, $pk, $subject, $sha, $payload);
            if (!$insert->execute()) throw new RuntimeException('snapshot fixture failed: '.$s->error);
        }
        /* the old export's zero dates go in the way the export loaded them, with strict mode off for this one statement */
        tf_sql($s, "SET SESSION sql_mode=''");
        tf_sql($s, "INSERT INTO user_registration VALUES (1,'UPW100001','Ada','0000-00-00','0000-00-00 00:00:00'),(2,'UPW100002','Bola','2019-04-02','2019-04-02 10:11:12'),(3,'UPW100003','Chidi','0000-00-00','2020-01-05 08:00:00')");
        tf_sql($s, 'SET SESSION sql_mode=DEFAULT');
        $strict = str_contains((string)tf_scalar($s, 'SELECT @@SESSION.sql_mode'), 'NO_ZERO_DATE');
        for ($i = 1; $i <= 50; $i++) tf_sql($s, "INSERT INTO credit_debit (user_id,credit_amt,remark) VALUES ('UPW".(100000 + $i)."',".($i * 10).",'weekly bonus {$i}')");
        tf_sql($s, "INSERT INTO m_legacy_orders (order_ref,total) VALUES ('LO-1',30.00),('LO-2',55.00)");
        tf_sql($s, "INSERT INTO m_legacy_balances (balance_ref,amount) VALUES ('LB-1',12.50)");
        tf_sql($s, "INSERT INTO visitor (ip) VALUES ('203.0.113.7'),('198.51.100.9')");
        tf_sql($s, "INSERT INTO m_orders (ref) VALUES ('UPW-ORDER-1')");

        $tables = ['m_legacy_record_versions', 'user_registration', 'credit_debit', 'm_legacy_orders', 'm_legacy_balances', 'visitor', 'm_orders'];
        $before = []; foreach ($tables as $t) $before[$t] = ['rows' => (int)tf_scalar($s, "SELECT COUNT(*) FROM `{$t}`"), 'digest' => tf_digest($s, $t), 'format' => tf_format($s, $t)];

        $error = '';
        try { $up($s); } catch (Throwable $e) { $error = $e->getMessage(); }
        tf_check('the migration runs under the server\'s strict mode, with tables missing, without an error', $error === '' && $strict, $error);
        $after = []; foreach ($tables as $t) $after[$t] = ['rows' => (int)tf_scalar($s, "SELECT COUNT(*) FROM `{$t}`"), 'digest' => tf_digest($s, $t), 'format' => tf_format($s, $t)];

        $f = $after['m_legacy_record_versions']['format'];
        tf_check('the record snapshots are compressed in 4 KB pages', $f['format'] === 'compressed' && $f['kb'] === 4, json_encode($f));
        $f = $after['user_registration']['format'];
        tf_check('an old-system table is compressed in 8 KB pages', $f['format'] === 'compressed' && $f['kb'] === 8, json_encode($f));
        tf_check('its zero dates are kept as they were', (int)tf_scalar($s, "SELECT COUNT(*) FROM user_registration WHERE CAST(issue_date AS CHAR)='0000-00-00'") === 2);
        $f = $after['credit_debit']['format'];
        tf_check('a table compressed in 16 KB pages is redone in 8 KB pages', $f['format'] === 'compressed' && $f['kb'] === 8 && $f['space'] !== $before['credit_debit']['format']['space'], json_encode($f));
        tf_check('a table already compressed in 8 KB pages is left alone (not rebuilt)', $after['m_legacy_orders']['format'] === $before['m_legacy_orders']['format'], json_encode($after['m_legacy_orders']['format']));
        tf_check('a table compressed without a page size of its own (8 KB here) is left alone', $after['m_legacy_balances']['format'] === $before['m_legacy_balances']['format'], json_encode($after['m_legacy_balances']['format']));
        tf_check('a MyISAM table on the list is left as it is', $after['visitor']['format'] === $before['visitor']['format'] && $after['visitor']['format']['engine'] === 'myisam', json_encode($after['visitor']['format']));
        tf_check('a table that is not on the list is not touched', $after['m_orders']['format'] === $before['m_orders']['format'] && $after['m_orders']['format']['format'] !== 'compressed', json_encode($after['m_orders']['format']));
        $unchanged = true; $detail = '';
        foreach ($tables as $t) if ($after[$t]['rows'] !== $before[$t]['rows'] || $after[$t]['digest'] !== $before[$t]['digest']) { $unchanged = false; $detail .= $t.' '; }
        tf_check('every row of every table is unchanged (600 snapshots, 3 members, 50 ledger lines, ...)', $unchanged && $before['m_legacy_record_versions']['rows'] === 600, $detail);
        $missing = 0; foreach (['manage_bv_history', 'level_income_binary', 'manage_bv_history_direct', 'matrix_downline', 'credit_debit_leps', 'm_legacy_financial_entries', 'm_legacy_order_items'] as $t) if (tf_format($s, $t) === null) $missing++;
        tf_check('the listed tables that were not there are still not there (skipped, not created)', $missing === 7);

        /* ---------- 3. again ---------- */
        $error = '';
        try { $up($s); } catch (Throwable $e) { $error = $e->getMessage(); }
        $again = true; $detail = '';
        foreach ($tables as $t) {
            $now = ['rows' => (int)tf_scalar($s, "SELECT COUNT(*) FROM `{$t}`"), 'digest' => tf_digest($s, $t), 'format' => tf_format($s, $t)];
            if ($now !== $after[$t]) { $again = false; $detail .= $t.' '; }
        }
        tf_check('a second run rebuilds nothing and changes nothing', $error === '' && $again, $error.$detail);
    } catch (Throwable $e) {
        tf_check('the scratch database check ran to the end', false, $e->getMessage());
    } finally {
        if (!$s->connect_errno) $s->close();
        $db->query('DROP DATABASE IF EXISTS `'.$db->real_escape_string($scratchName).'`');
    }
}

echo $failures === 0 ? "\nTRIAL DISK FIT PASS\n" : "\n{$failures} TRIAL DISK FIT FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
