<?php
declare(strict_types=1);

/*
 * Load an IP-to-country list into m_geo_ip_ranges by hand, which sets each storefront visitor's prices
 * to where they are (see country_visitor_location()). The scheduled job m/cron.d/70-geoip.php does the
 * same once a month on its own; this is for a first load or a file of your own.
 *
 *   php bin/geoip-import.php dbip-country-lite-2026-10.csv[.gz]
 *
 * Takes the free DB-IP "IP to Country Lite" CSV (start,end,country; https://db-ip.com, CC BY 4.0,
 * refreshed monthly) or any CSV with those three columns.
 */

$appRoot = is_dir(dirname(__DIR__).'/m') ? dirname(__DIR__) : '/var/www/html';
require_once $appRoot.'/m/inc/geoip.php';

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$file = (string)($argv[1] ?? '');
if ($file === '' || !is_readable($file)) { fwrite(STDERR, "Usage: php bin/geoip-import.php <ip-to-country.csv[.gz]>\n"); exit(2); }
$db = db();
if (!$db) { fwrite(STDERR, "Database is unavailable.\n"); exit(3); }
try {
    $r = geoip_import_file($db, $file);
    setting_save($db, 'geoip.loaded_at', (float)time(), 'cli', 'GeoIP list loaded from '.basename($file));
    echo json_encode($r), "\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    exit(6);
}
