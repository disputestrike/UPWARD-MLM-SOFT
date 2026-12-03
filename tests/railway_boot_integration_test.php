<?php
declare(strict_types=1);

/*
 * Production on Railway, 2026-12-03: every deploy reached the live site without the pre-deploy step and health check
 * (Railway ignores railway.json for services created after 2026-08-28), so the database stayed empty, /health.php still said the database was fine, and
 * the scheduler stopped every 15 minutes on "bind_param() on false". This test holds the four fixes:
 *   1. schema_status() tells an applied schema from a missing or half-applied one;
 *   2. /health.php reports "schema" and answers not-ok while a migration is missing;
 *   3. the scheduler stops with a plain sentence on such a database and writes nothing;
 *   4. start.sh runs the migrations itself before Apache, never stops the site when they fail;
 * plus the one-address redirect between livingupward.com and www.livingupward.com.
 */
putenv('APP_ENV=test');
if ((string)getenv('APP_URL') === '') putenv('APP_URL=http://upward.test');
require_once __DIR__.'/../m/inc/lib.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function rb_check(string $name, bool $condition, string $detail = ''): void { global $failures; echo ($condition ? 'PASS' : 'FAIL')." - {$name}".(!$condition && $detail !== '' ? " [{$detail}]" : '')."\n"; if (!$condition) $failures++; }
function rb_scalar(mysqli $db, string $sql) { $r = $db->query($sql); return $r ? ($r->fetch_row()[0] ?? null) : null; }
$root = dirname(__DIR__);

/* ---------- 1. schema_status ---------- */
$files = glob($root.'/database/migrations/*.php') ?: [];
$status = schema_status($db);
rb_check('a fully migrated database counts as installed', $status['installed'] === true && $status['pending'] === 0, json_encode($status));
rb_check('every migration file is counted ('.count($files).')', $status['total'] === count($files) && count($files) >= 50, json_encode($status));

/* one migration missing: take the newest row out, look, put it back exactly as it was */
$newest = $db->query('SELECT version,description,checksum,applied_at FROM schema_migrations ORDER BY version DESC LIMIT 1')->fetch_assoc();
$stmt = $db->prepare('DELETE FROM schema_migrations WHERE version=?'); $stmt->bind_param('s', $newest['version']); $stmt->execute();
$half = schema_status($db);
rb_check('one migration not applied: not installed, one pending', $half['installed'] === false && $half['pending'] === 1, json_encode($half));

/* /health.php as Railway reads it, while that migration is missing */
$php = PHP_BINARY;
$health = (string)shell_exec(escapeshellarg($php).' '.escapeshellarg($root.'/health.php').' 2>&1');
$healthJson = (array)json_decode($health, true);
rb_check('health.php reports schema:false and ok:false while a migration is missing', ($healthJson['checks']['schema'] ?? null) === false && ($healthJson['ok'] ?? null) === false, substr($health, 0, 300));

/* the scheduler on that database: one plain sentence, nothing written */
require_once $root.'/m/inc/cron_runner.php';
$runsBefore = (int)rb_scalar($db, 'SELECT COUNT(*) FROM m_cron_runs');
$run = cron_run_all('scheduler');
$text = implode("\n", $run['log']);
rb_check('the scheduler stops with a plain sentence instead of bind_param() on false', $run['status'] === 'failed' && str_contains($text, 'the database schema is not installed (1 of ') && str_contains($text, 'bin/migrate.php') && !str_contains($text, 'bind_param'), $text);
rb_check('the stopped run touched nothing (no m_cron_runs row)', (int)rb_scalar($db, 'SELECT COUNT(*) FROM m_cron_runs') === $runsBefore);

$stmt = $db->prepare('INSERT INTO schema_migrations (version,description,checksum,applied_at) VALUES (?,?,?,?)');
$stmt->bind_param('ssss', $newest['version'], $newest['description'], $newest['checksum'], $newest['applied_at']); $stmt->execute();
rb_check('with the row back the schema is installed again', schema_status($db)['installed'] === true);
$health = (string)shell_exec(escapeshellarg($php).' '.escapeshellarg($root.'/health.php').' 2>&1');
$healthJson = (array)json_decode($health, true);
rb_check('health.php reports schema:true on the migrated database', ($healthJson['checks']['schema'] ?? null) === true, substr($health, 0, 300));

/* an empty database, as production was: connected, no tables */
$cfg = db_config();
$emptyName = substr((string)$cfg['name'], 0, 40).'_rbempty';
$db->query('DROP DATABASE IF EXISTS `'.$db->real_escape_string($emptyName).'`');
if ($db->query('CREATE DATABASE `'.$db->real_escape_string($emptyName).'`')) {
    $empty = @new mysqli((string)$cfg['host'], (string)$cfg['user'], (string)$cfg['pass'], $emptyName, (int)$cfg['port']);
    $e = schema_status($empty);
    rb_check('an empty database is not installed and every migration is pending', $e['installed'] === false && $e['pending'] === $e['total'] && $e['total'] === count($files), json_encode($e));
    $empty->close();
    $db->query('DROP DATABASE IF EXISTS `'.$db->real_escape_string($emptyName).'`');
} else {
    rb_check('an empty database can be created for the check', false, $db->error);
}
rb_check('no database connection is not installed', schema_status(null)['installed'] === false);

/* ---------- 4. start.sh ---------- */
$start = (string)file_get_contents($root.'/start.sh');
$migrateAt = strpos($start, 'php /opt/upward/bin/migrate.php');
$prepareAt = strpos($start, 'php /opt/upward/bin/launch-prepare.php');
$apacheAt = strpos($start, 'exec apache2-foreground');
$cronAt = strpos($start, 'Starting in-container scheduler');
rb_check('start.sh runs the migrations, then launch-prepare, before the scheduler and Apache', $migrateAt !== false && $prepareAt !== false && $migrateAt < $prepareAt && $prepareAt < $cronAt && $cronAt < $apacheAt);
rb_check('a failed migration never stops the start (set -e is held off with ||)', str_contains($start, 'php /opt/upward/bin/migrate.php || migrate_rc=$?') && str_contains($start, 'php /opt/upward/bin/launch-prepare.php || echo'));
rb_check('launch-prepare runs only after the migrations succeeded', (bool)preg_match('/if \[ "\$\{migrate_rc\}" = "0" \]; then\s+php \/opt\/upward\/bin\/launch-prepare\.php/', $start));
rb_check('MIGRATE_ON_BOOT=0 turns it off, on by default', str_contains($start, 'if [ "${MIGRATE_ON_BOOT:-1}" = "1" ]; then'));
$railway = (array)json_decode((string)file_get_contents($root.'/railway.json'), true);
rb_check('start.sh runs the very scripts railway.json names as the pre-deploy step', ($railway['deploy']['preDeployCommand'] ?? '') === 'php /opt/upward/bin/migrate.php && php /opt/upward/bin/launch-prepare.php');

/* ---------- 5. one address ---------- */
$t = 'canonical_host_redirect_target';
rb_check('www twin goes to the bare APP_URL host, path and query kept', $t('https://livingupward.com', 'www.livingupward.com', '/m/shop.php?goal=heart') === 'https://livingupward.com/m/shop.php?goal=heart');
rb_check('bare host goes to a www APP_URL host', $t('https://www.livingupward.com/', 'livingupward.com', '/') === 'https://www.livingupward.com/');
rb_check('the APP_URL host itself is never redirected (any case, any port)', $t('https://www.livingupward.com', 'WWW.LivingUpward.com:443', '/x') === '');
rb_check('Railway health checks and other hosts are left alone', $t('https://livingupward.com', 'healthcheck.railway.app', '/health.php') === '' && $t('https://livingupward.com', 'upward-mlm-soft-production.up.railway.app', '/') === '' && $t('https://livingupward.com', 'evil-livingupward.com', '/') === '');
rb_check('a path that is not a path becomes /', $t('https://livingupward.com', 'www.livingupward.com', 'http://evil.example/') === 'https://livingupward.com/');
rb_check('no https APP_URL, no redirect', $t('', 'www.livingupward.com', '/') === '' && $t('http://livingupward.com', 'www.livingupward.com', '/') === '');
$lib = (string)file_get_contents($root.'/m/inc/lib.php');
$redirectAt = strpos($lib, '$__canon = canonical_host_redirect_target(');
$sessionAt = strpos($lib, '@session_start();');
rb_check('the redirect runs in production only, for GET and HEAD, before the session starts', $redirectAt !== false && $sessionAt !== false && $redirectAt < $sessionAt && str_contains($lib, "if (PHP_SAPI !== 'cli' && app_is_production() && in_array(strtoupper((string)(\$_SERVER['REQUEST_METHOD'] ?? 'GET')), ['GET', 'HEAD'], true))"));

/* ---------- the go-live script names the live project ---------- */
$goLive = (string)file_get_contents($root.'/tools/railway_go_live.py');
rb_check('the go-live script defaults to the live project (intelligent-courage), not the old UPWARD project', str_contains($goLive, "'2d3d6eb3-35af-4b6d-a606-cb7cddc081be'") && !str_contains($goLive, "'e7425b56-03b2-4c62-a666-0d806aca993a'"));

echo $failures === 0 ? "\nRAILWAY BOOT PASS\n" : "\n{$failures} RAILWAY BOOT FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
