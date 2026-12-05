# Scheduled jobs

Each file returns `function (array &$log): void { ... }`. `m/cron.php` runs them in name order
every ~15 minutes; a job must be idempotent and decide for itself whether it is due
(for example the weekly close checks the week has ended and has not been run).

`70-geoip.php` keeps the IP-to-country list loaded (the free DB-IP monthly file) so prices follow the visitor's location when no CDN header gives the country; `GEOIP_SOURCE_URL=off` disables it.

`65-email-campaigns.php` queues the campaigns scheduled in Admin > Campaigns once their send time comes: it checks each one again (code or bundle still live, every merge tag filled), sends a failed one back to draft with an owner alert, and otherwise queues 500 people a run in address order until the audience is done.
