# Scheduled jobs

Each file returns `function (array &$log): void { ... }`. `m/cron.php` runs them in name order
every ~15 minutes; a job must be idempotent and decide for itself whether it is due
(for example the weekly close checks the week has ended and has not been run).

`70-geoip.php` keeps the IP-to-country list loaded (the free DB-IP monthly file) so prices follow the visitor's location when no CDN header gives the country; `GEOIP_SOURCE_URL=off` disables it.
