# Testing everything on this computer

Two copies of the site run on this computer, in Docker, with the scheduled jobs on (every 15 minutes, as on the server).
Nothing here can email a real person or take a real payment: no email or payment keys are set locally.
**Never add email keys to the real-data copy.** Its outbox holds account emails addressed to real members. When email
is switched on, waiting link emails older than 48 hours are marked expired and owner alerts go out as one digest, but
every other waiting email would be sent.

| Copy | Open | What is in it |
|---|---|---|
| Demo | http://localhost:8095 | A made-up team (Ada Okafor and six partners), orders every week, posted commission weeks |
| Real data | http://127.0.0.1:8096 | The April 2026 export of the original software: 1,701 partners, their teams and history |

Open the real-data copy at **127.0.0.1**, not localhost. Browsers share sign-ins between localhost:8095 and
localhost:8096, so signing in to one signs you out of the other ("Your session expired").

## Sign-ins (local only; the server has its own)

| Who | Where | Sign in | Password |
|---|---|---|---|
| Admin | /m/admin/ on either copy | admin@demo.test | demo-admin-2026 |
| Finance (the second person) | /m/admin/ on either copy | finance@demo.test | demo-admin-2026 |
| Brand Partner Ada Okafor | /m/business-login.php on the demo | UP1001 | demo-partner-2026 |
| Brand Partner and stockist Chidi Eze | /m/business-login.php on the demo | UP1002 | demo-partner-2026 |
| Customer Kemi Lawal | /m/login.php on the demo | customer@demo.test | demo-customer-2026 |
| Any real old partner | the real-data copy | their member ID | the one you set from their setup link (below) |

**See any real partner without signing in as them:** Admin > Brand Partners > open the partner > View as. It shows their
dashboard, title, team and their history from the original software, read-only, and records that you looked.

**Sign in as a real old partner** (their first sign-in, as they will do it): in a terminal run

    docker exec -u www-data upward-legacy php tools/dev_setup_link.php GH311365

and open the link it prints (one use, one hour). Set a password and you are in their Business Center.

## Run a commission week from start to finish (demo copy)

Every approval needs a second person, so keep two windows: one signed in as admin, one as finance.

1. **Admin > Scheduled jobs.** The scheduler calculates each finished week (Monday to Sunday, US Central) by itself.
   "Run all jobs now" does it at once. Each run is listed with what it did.
2. **Admin > MLM compensation.** The week shows *Calculated*. Admin approves it. A week with no sales, volume or
   awards needs no approval: the scheduler closes it and it shows *Closed*.
3. Finance posts it (the person who approved cannot post). Pay goes to *held*.
4. *Mature return-cleared awards* moves it to *available* (the demo has no return hold; the server uses the plan's).
5. **Partner (UP1001) > Payouts.** Available balance in naira. To be paid, the partner needs approved KYC and a verified
   bank account: **Admin > KYC** (approve the documents), the partner adds a bank account under *Payout account*,
   finance clicks *Mark checked*, admin clicks *Verify*.
6. The partner requests a payout. Admin approves it in **MLM compensation > Payout requests**.
7. **Create payout file from approved requests**, then download **Excel** (or CSV). Account numbers keep their leading
   zeros; there is a total per currency.
8. Pay the people in the file from the bank, then finance clicks **Record paid** with the bank reference (the person who
   approved cannot). The partner's page shows *Paid*.

More demo sales for the next week: `docker exec -u www-data upward-preview php tools/dev_demo_week.php`
(adds an order per partner for each open week; safe to run again).
