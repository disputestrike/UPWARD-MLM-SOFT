<?php
declare(strict_types=1);

/*
 * IP-to-country ranges (m_geo_ip_ranges), so a visitor sees prices for where they are without picking
 * anything. A CDN header wins when one is present (country_visitor_location()); these ranges are the
 * fallback for a server with no CDN in front. The list is the free DB-IP "IP to Country Lite" file
 * (https://db-ip.com, CC BY 4.0; the footer carries the attribution while a list is loaded), refreshed
 * by m/cron.d/70-geoip.php once a month. bin/geoip-import.php loads a file by hand. The import itself
 * (bin/geoip-lib.php) creates and swaps a table, so it is never loaded by a web request.
 */
require_once __DIR__.'/lib.php';
require_once __DIR__.'/settings.php';
require_once __DIR__.'/countries.php';
require_once dirname(__DIR__, 2).'/bin/geoip-lib.php';   /* geoip_import_file(): schema work stays outside m/ */

/* A fresh list is wanted monthly; DB-IP publishes one each month. */
function geoip_refresh_due(): bool { return geoip_loaded_at() < time() - 35 * 86400; }

/* The files to try, newest first: this month's, then last month's (the new one appears a few days in).
   GEOIP_SOURCE_URL overrides the list with one address; 'off' disables the automatic refresh. */
function geoip_source_urls(): array
{
    $env = trim((string)(getenv('GEOIP_SOURCE_URL') ?: ''));
    if (strtolower($env) === 'off') return [];
    if ($env !== '') return [$env];
    $urls = [];
    foreach ([0, 1] as $back) $urls[] = 'https://download.db-ip.com/free/dbip-country-lite-'.date('Y-m', strtotime('-'.$back.' month', strtotime(date('Y-m-01')))).'.csv.gz';
    return $urls;
}

/* Download one file to disk (at most 150 MB, 4 minutes). */
function geoip_download(string $url, string $to): bool
{
    if (!function_exists('curl_init')) return false;
    $fh = fopen($to, 'wb'); if (!$fh) return false;
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_TIMEOUT => 240, CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_USERAGENT => 'Upward storefront (geoip refresh)', CURLOPT_FAILONERROR => true, CURLOPT_MAXFILESIZE => 150 * 1024 * 1024]);
    $ok = curl_exec($ch) !== false && (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 200;
    fclose($fh);
    if (!$ok || filesize($to) < 1024) { @unlink($to); return false; }
    return true;
}

/* Fetch the newest list and load it. At most one attempt a day, so a download that keeps failing does
   not hammer anyone. $fetch(url, path): bool replaces the download (the test hands in a fixture). */
function geoip_refresh(mysqli $db, array &$log, ?callable $fetch = null): bool
{
    $urls = geoip_source_urls();
    if (!$urls) { $log[] = 'GeoIP: automatic refresh is off (GEOIP_SOURCE_URL=off)'; return false; }
    $tried = (int)setting_float('geoip.tried_at', 0.0, 0.0);
    if ($tried > time() - 86400) { $log[] = 'GeoIP: tried within the last day, waiting'; return false; }
    setting_save($db, 'geoip.tried_at', (float)time(), 'cron', 'GeoIP refresh attempt');
    $fetch = $fetch ?: 'geoip_download';
    foreach ($urls as $url) {
        $tmp = tempnam(sys_get_temp_dir(), 'geoip').(str_ends_with(strtolower($url), '.gz') ? '.gz' : '.csv');
        if (!$fetch($url, $tmp)) { @unlink($tmp); $log[] = 'GeoIP: no file at '.$url; continue; }
        try {
            $r = geoip_import_file($db, $tmp);
            setting_save($db, 'geoip.loaded_at', (float)time(), 'cron', 'GeoIP list loaded from '.basename($url));
            $log[] = 'GeoIP: loaded '.number_format($r['loaded']).' ranges from '.basename($url).' ('.number_format($r['skipped']).' rows skipped)';
            @unlink($tmp);
            return true;
        } catch (Throwable $e) {
            @unlink($tmp);
            $log[] = 'GeoIP: '.basename($url).' could not be loaded: '.$e->getMessage();
        }
    }
    return false;
}
