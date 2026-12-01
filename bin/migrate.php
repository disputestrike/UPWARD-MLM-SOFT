<?php
declare(strict_types=1);

/*
 * Versioned schema migration runner.
 *
 * Production invokes this from Railway's pre-deploy command. Migrations must be
 * additive and retry-safe because MySQL DDL can commit independently of the
 * surrounding transaction.
 */

/* Command line only. Where the web root is the whole repository, a browser request must never run this. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

mysqli_report(MYSQLI_REPORT_OFF);

function migration_env_first(string ...$names): string {
    foreach ($names as $name) {
        $value = getenv($name);
        if ($value !== false && $value !== '') return (string)$value;
    }
    return '';
}

function migration_db_config(): array {
    $url = migration_env_first('DB_URL', 'MYSQL_URL', 'DATABASE_URL');
    $parts = $url !== '' ? @parse_url($url) : false;
    if (!is_array($parts)) $parts = [];

    return [
        'host' => migration_env_first('DB_HOST', 'MYSQLHOST', 'MYSQL_HOST') ?: (string)($parts['host'] ?? ''),
        'user' => migration_env_first('DB_USER', 'MYSQLUSER', 'MYSQL_USER') ?: rawurldecode((string)($parts['user'] ?? '')),
        'pass' => migration_env_first('DB_PASS', 'DB_PASSWORD', 'MYSQLPASSWORD', 'MYSQL_PASSWORD') ?: rawurldecode((string)($parts['pass'] ?? '')),
        'name' => migration_env_first('DB_NAME', 'MYSQLDATABASE', 'MYSQL_DATABASE') ?: ltrim((string)($parts['path'] ?? ''), '/'),
        'port' => (int)(migration_env_first('DB_PORT', 'MYSQLPORT', 'MYSQL_PORT') ?: ($parts['port'] ?? 3306)),
    ];
}

function migration_ident(string $name): string {
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new InvalidArgumentException('Unsafe SQL identifier.');
    }
    return '`'.$name.'`';
}

function migration_exec(mysqli $db, string $sql): void {
    if (!$db->query($sql)) {
        throw new RuntimeException('Migration statement failed (MySQL errno '.$db->errno.').');
    }
}

function migration_table_exists(mysqli $db, string $table): bool {
    $stmt = $db->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1'
    );
    $stmt->bind_param('s', $table);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

function migration_column_exists(mysqli $db, string $table, string $column): bool {
    $stmt = $db->prepare(
        'SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=? LIMIT 1'
    );
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

function migration_index_exists(mysqli $db, string $table, string $index): bool {
    $stmt = $db->prepare(
        'SELECT 1 FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=? LIMIT 1'
    );
    $stmt->bind_param('ss', $table, $index);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

function migration_add_column(mysqli $db, string $table, string $column, string $definition): void {
    if (migration_column_exists($db, $table, $column)) return;
    migration_exec(
        $db,
        'ALTER TABLE '.migration_ident($table).' ADD COLUMN '.migration_ident($column).' '.$definition
    );
}

function migration_add_index(mysqli $db, string $table, string $index, string $definition): void {
    if (migration_index_exists($db, $table, $index)) return;
    migration_exec(
        $db,
        'ALTER TABLE '.migration_ident($table).' ADD '.$definition
    );
}

$config = migration_db_config();
foreach (['host', 'user', 'pass', 'name'] as $required) {
    if ($config[$required] === '') {
        fwrite(STDERR, "Migration database configuration is incomplete.\n");
        exit(2);
    }
}

$db = @new mysqli(
    $config['host'],
    $config['user'],
    $config['pass'],
    $config['name'],
    $config['port']
);
if ($db->connect_errno) {
    fwrite(STDERR, 'Migration database connection failed (MySQL errno '.$db->connect_errno.").\n");
    exit(3);
}
$db->set_charset('utf8mb4');

migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(64) NOT NULL PRIMARY KEY,
  description VARCHAR(190) NOT NULL,
  checksum CHAR(64) NOT NULL,
  applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

/* The one-time product migrations (012, 028) skip silently when the old catalogue is not there, and the shop would
   open empty. A production deploy therefore refuses to run until the old export is loaded, unless FRESH_DB=1 says
   this is deliberately a fresh install with no old data. */
if ((getenv('APP_ENV') ?: '') === 'production' && (getenv('FRESH_DB') ?: '') !== '1') {
    $hasCatalogue = $db->query("SHOW TABLES LIKE 'eshop_products'");
    $adopted = $db->query("SELECT 1 FROM schema_migrations WHERE version='20260925_012' LIMIT 1");
    if ((!$hasCatalogue || $hasCatalogue->num_rows === 0) && (!$adopted || $adopted->num_rows === 0)) {
        fwrite(STDERR, "Migration refused: this database does not hold the old Upward export (no eshop_products table). Load the export first (DEPLOY-RAILWAY.md, Services), or set FRESH_DB=1 for a deliberately fresh install.\n");
        exit(6);
    }
}

$lockResult = $db->query("SELECT GET_LOCK('upward_schema_migrations', 30)");
$lockRow = $lockResult ? $lockResult->fetch_row() : null;
if (!$lockRow || (int)$lockRow[0] !== 1) {
    fwrite(STDERR, "Could not acquire the migration lock.\n");
    exit(4);
}

try {
    $directory = getenv('MIGRATIONS_DIR') ?: dirname(__DIR__).'/database/migrations';
    $files = glob(rtrim($directory, '/\\').'/*.php') ?: [];
    sort($files, SORT_STRING);

    foreach ($files as $file) {
        $migration = require $file;
        if (!is_array($migration) || !isset($migration['version'], $migration['description'], $migration['up'])) {
            throw new RuntimeException('Invalid migration definition: '.basename($file));
        }
        $version = (string)$migration['version'];
        $description = (string)$migration['description'];
        $checksum = hash_file('sha256', $file);

        $stmt = $db->prepare('SELECT checksum FROM schema_migrations WHERE version=? LIMIT 1');
        $stmt->bind_param('s', $version);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        if ($existing) {
            if (!hash_equals((string)$existing['checksum'], $checksum)) {
                throw new RuntimeException('Applied migration checksum changed: '.$version);
            }
            echo "SKIP {$version} {$description}\n";
            continue;
        }

        $db->begin_transaction();
        try {
            $migration['up']($db);
            $insert = $db->prepare(
                'INSERT INTO schema_migrations (version,description,checksum) VALUES (?,?,?)'
            );
            $insert->bind_param('sss', $version, $description, $checksum);
            if (!$insert->execute()) {
                throw new RuntimeException('Could not record migration '.$version.'.');
            }
            $db->commit();
            echo "APPLY {$version} {$description}\n";
        } catch (Throwable $error) {
            $db->rollback();
            throw $error;
        }
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Migration failed: '.$error->getMessage()."\n");
    $db->query("SELECT RELEASE_LOCK('upward_schema_migrations')");
    exit(5);
}

$db->query("SELECT RELEASE_LOCK('upward_schema_migrations')");
echo "MIGRATIONS OK\n";
