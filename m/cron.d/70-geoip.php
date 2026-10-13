<?php
declare(strict_types=1);

/* Prices follow the visitor's location. A CDN header gives the country directly; without one the
   IP-to-country list in m_geo_ip_ranges does, and this job keeps that list loaded: the free DB-IP
   monthly file, fetched when the list is missing or older than 35 days, at most one try a day.
   GEOIP_SOURCE_URL=off switches it off (for a site that always sits behind a CDN). */
return static function (array &$log): void {
    $db = db();
    if (!$db) {
        $log[] = 'GeoIP: database unavailable';
        return;
    }
    require_once __DIR__.'/../inc/geoip.php';
    if (!geoip_refresh_due()) {
        $log[] = 'GeoIP: list is current (loaded '.date('Y-m-d', geoip_loaded_at()).')';
        return;
    }
    geoip_refresh($db, $log);
};
