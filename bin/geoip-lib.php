<?php
declare(strict_types=1);

/*
 * Loading an IP-to-country list into m_geo_ip_ranges. Lives outside m/ because it creates and swaps a
 * table, and web requests never change the schema: only bin/geoip-import.php and the scheduled job
 * m/cron.d/70-geoip.php (through m/inc/geoip.php) use it.
 */
$upwardRoot = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $upwardRoot.'/m/inc/lib.php';
require_once $upwardRoot.'/m/inc/countries.php';

/* Load a start,end,country CSV (plain or .gz) into a staging table and swap it in with one rename, so a
   lookup never sees a half-loaded list. Returns ['loaded' => n, 'skipped' => n]; throws when nothing loads. */
function geoip_import_file(mysqli $db, string $file): array
{
    if ($file === '' || !is_readable($file)) throw new RuntimeException('Cannot read '.$file);
    $db->query('DROP TABLE IF EXISTS m_geo_ip_ranges_load');
    if (!$db->query('CREATE TABLE m_geo_ip_ranges_load LIKE m_geo_ip_ranges')) throw new RuntimeException('Run migrations first: '.$db->error);
    $gz = str_ends_with(strtolower($file), '.gz');
    $handle = $gz ? gzopen($file, 'rb') : fopen($file, 'rb');
    if (!$handle) throw new RuntimeException('Cannot open '.$file);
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
    while (($line = $gz ? gzgets($handle) : fgets($handle)) !== false) {
        $cols = str_getcsv(trim((string)$line), ',', '"', '');
        if (count($cols) < 3) { $skipped++; continue; }
        $start = country_ip_key((string)$cols[0]); $end = country_ip_key((string)$cols[1]); $code = strtoupper(trim((string)$cols[2]));
        if ($start === '' || $end === '' || !preg_match('/^[A-Z]{2}$/', $code) || $code === 'ZZ') { $skipped++; continue; }
        $rows[] = [$start, $end, $code];
        if (count($rows) >= 2000) $flush();
    }
    $flush();
    $gz ? gzclose($handle) : fclose($handle);
    if ($loaded === 0) { $db->query('DROP TABLE m_geo_ip_ranges_load'); throw new RuntimeException('No ranges found; the live list is unchanged.'); }
    $db->query('DROP TABLE IF EXISTS m_geo_ip_ranges_old');
    if (!$db->query('RENAME TABLE m_geo_ip_ranges TO m_geo_ip_ranges_old, m_geo_ip_ranges_load TO m_geo_ip_ranges')) throw new RuntimeException('Swap failed: '.$db->error);
    $db->query('DROP TABLE m_geo_ip_ranges_old');
    return ['loaded' => $loaded, 'skipped' => $skipped];
}
