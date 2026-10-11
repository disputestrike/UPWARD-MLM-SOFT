<?php
declare(strict_types=1);

/*
 * Visitor location for prices: IP ranges to countries.
 *
 * The storefront shows each visitor prices for where they are. Behind a CDN the country comes
 * from a request header; without one it comes from these ranges, loaded (and refreshed) by
 * bin/geoip-import.php from a free IP-to-country list. Addresses are stored as 16 bytes, IPv4
 * as ::ffff:a.b.c.d, so one ordered lookup covers both families. Empty until imported, in
 * which case visitors simply see the default country.
 */

return [
    'version' => '20261008_026',
    'description' => 'visitor location: IP ranges to countries for local prices',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_geo_ip_ranges (
  ip_start VARBINARY(16) NOT NULL PRIMARY KEY,
  ip_end VARBINARY(16) NOT NULL,
  country_code CHAR(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    },
];
