# Scheduled jobs

Each file returns `function (array &$log): void { ... }`. `m/cron.php` runs them in name order
every ~15 minutes; a job must be idempotent and decide for itself whether it is due
(for example the weekly close checks the week has ended and has not been run).

`70-geoip.php` keeps the IP-to-country list loaded (the free DB-IP monthly file) so prices follow the visitor's location when no CDN header gives the country; `GEOIP_SOURCE_URL=off` disables it.

`65-email-campaigns.php` queues the campaigns scheduled in Admin > Campaigns once their send time comes: it checks each one again (code or bundle still live, every merge tag filled), sends a failed one back to draft with an owner alert, and otherwise queues 500 people a run in address order until the audience is done.

`47-partner-facts.php` keeps the Reward Plan's partner facts current (m/inc/partner_facts.php): for each Brand Partner, old system or this site, the day they joined and where and when they bought their first pack (or never), and each customer's first order, which the customer bonus leaves out. It works both tables out again from the records every run, in one transaction, and writes only rows that changed. Nothing reads them yet.


`49-plan-weeks.php` works out each week of the Reward Plan with the new pay engine (m/inc/plan_weeks.php), beside the current engine and paid to nobody, while comp.engine is `shadow` and plan.first_close is set. It runs after job 47 and waits until the partner facts include everyone who signed up before the close. Each run it looks again at the last 12 weeks, and at any older week a refund recorded since could change: a refund within 30 days of delivery, a Smartship paid within 7 days of its due day, or a payment recorded late works that week and the ones after it out again and stores the difference as a correction, paid with the next close. A week worked out again keeps its partners, tree and matched buyers as they were. Run twice with nothing new, it stores nothing. After a change of plan.first_close or the rules, `php bin/plan-weeks-discard.php --yes` empties the shadow weeks to start again.

`49.5-plan-pay.php` builds the Reward Plan's Friday pay as a dry run (m/inc/plan_pay.php), after job 49 in the same pass, while comp.engine is `shadow` (or `live`) and plan.first_close is set. For each stored close after the newest batch it builds one batch: brought forward plus that Friday's credit is due; $5 or more to a verified account in a program country would be paid at the rate in force at the close, with the withholding-tax line split off; the rest waits and is never lost. Nothing is paid or sent and no partner sees it. Finance checks, a different person approves, and the bank file is built in memory on download (Admin > Reward Plan pay). A batch not approved before the next close is superseded and its money moves to the next Friday. It reports a failure when a batch cannot be built, when a pay day is a day away with no batch, and while comp.engine is `live` (live pay is steps 10-11). After the shadow weeks are discarded, it removes the family's dry-run batches and builds again.
