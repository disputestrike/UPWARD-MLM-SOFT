# Scheduled jobs

Each file returns `function (array &$log): void { ... }`. `m/cron.php` runs them in name order
every ~15 minutes; a job must be idempotent and decide for itself whether it is due
(for example the weekly close checks the week has ended and has not been run).

`70-geoip.php` keeps the IP-to-country list loaded (the free DB-IP monthly file) so prices follow the visitor's location when no CDN header gives the country; `GEOIP_SOURCE_URL=off` disables it.

`65-email-campaigns.php` queues the campaigns scheduled in Admin > Campaigns once their send time comes: it checks each one again (code or bundle still live, every merge tag filled), sends a failed one back to draft with an owner alert, and otherwise queues 500 people a run in address order until the audience is done.

`47-partner-facts.php` keeps the Reward Plan's partner facts current (m/inc/partner_facts.php): for each Brand Partner, old system or this site, the day they joined and where and when they bought their first pack (or never), and each customer's first order, which the customer bonus leaves out. It works both tables out again from the records every run, in one transaction, and writes only rows that changed. Nothing reads them yet.
