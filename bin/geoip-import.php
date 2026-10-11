<?php
declare(strict_types=1);

/*
 * Load an IP-to-country list into m_geo_ip_ranges, which sets each storefront visitor's prices
 * to where they are (see country_visitor_location()).
 *
 *   php bin/geoip-import.php dbip-country-lite-2026-10.csv[.gz]
 *
 * Takes the free DB-IP "IP to Country Lite" CSV (start,end,country; https://db-ip.com, CC BY 4.0,
 * refreshed monthly) or any CSV with those three columns. Rows load into a staging table that
 * replaces the live one in a single rename, so lookups never see a half-loaded list.
 */

$appRoot = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $appRoot.'/m/inc/lib.php';

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$file = (string)($argv[1] ?? '');
if ($file === '' || !is_readable($file)) { fwrite(STDERR, "Usage: php bin/geoip-import.php <ip-to-country.csv[.gz]>\n"); exit(2); }
$db = db();
if (!$db) { fwrite(STDERR, "Database is unavailable.\n"); exit(3); }

$db->query('DROP TABLE IF EXISTS m_geo_ip_ranges_load');
if (!$db->query('CREATE TABLE m_geo_ip_ranges_load LIKE m_geo_ip_ranges')) { fwrite(STDERR, "Run migrations first.\n"); exit(4); }

$handle = str_ends_with(strtolower($file), '.gz') ? gzopen($file, 'rb') : fopen($file, 'rb');
if (!$handle) { fwrite(STDERR, "Cannot open {$file}.\n"); exit(5); }
$rows = []; $loaded = 0; $skipped = 0;
$flush = static function () use ($db, &$rows, &$loaded): void {
    if (!$rows) return;
    $sql = 'INSERT IGNORE INTO m_geo_ip_ranges_load (ip_start,ip_end,country_code) VALUES '.implode(',', array_fill(0, count($rows), '(?,?,?)'));
    $stmt = $db->prepare($sql);
    $values = array_merge(...$rows);
    $stmt->bind_param(str_repeat('s', count($values)), ...$values);
    if (!$stmt->execute()) throw new RuntimeException('Insert failed: '.$db->error);
    $loaded += count($rows);
    $rows = [];
};
while (($line = fgets($handle)) !== false) {
    $cols = str_getcsv(trim($line), ',', '"', '');
    if (count($cols) < 3) { $skipped++; continue; }
    $start = country_ip_key((string)$cols[0]); $end = country_ip_key((string)$cols[1]); $code = strtoupper(trim((string)$cols[2]));
    if ($start === '' || $end === '' || !preg_match('/^[A-Z]{2}$/', $code) || $code === 'ZZ') { $skipped++; continue; }
    $rows[] = [$start, $end, $code];
    if (count($rows) >= 2000) $flush();
}
$flush();
fclose($handle);
if ($loaded === 0) { $db->query('DROP TABLE m_geo_ip_ranges_load'); fwrite(STDERR, "No ranges found; the live list is unchanged.\n"); exit(6); }
$db->query('DROP TABLE IF EXISTS m_geo_ip_ranges_old');
if (!$db->query('RENAME TABLE m_geo_ip_ranges TO m_geo_ip_ranges_old, m_geo_ip_ranges_load TO m_geo_ip_ranges')) { fwrite(STDERR, "Swap failed.\n"); exit(7); }
$db->query('DROP TABLE m_geo_ip_ranges_old');
echo json_encode(['loaded' => $loaded, 'skipped' => $skipped]), "\n";
