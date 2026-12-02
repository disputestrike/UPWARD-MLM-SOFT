# Go-live checklist

What has to be true before Upward takes real orders and pays real commissions. Work top to bottom.
The software is built and tested on branch `wave1-integration` (nothing is deployed). Items marked
**Owner** need a decision or an account only the company can provide.

## 0. Hold — do these first (from the containment notice)
- [x] **Owner/counsel:** containment and legal gates complete. Until then: no launch, no advertising,
      no payments, no affiliate payouts, no contact with historical records.
      _Confirmed complete by the owner on 2026-11-25._
- [ ] Production database dump removed from git history (commit 8c2ffda) and the history rewrite pushed.
      _2026-11-25: the two exports (`databse/*.sql`, 27 MB each, in the first commit) were removed from every branch and the tag and the rewrite was pushed; every commit ID changed. Still open: GitHub serves the old commits and the exports by their IDs (closed pull requests still point at them) until GitHub Support removes them, and any older clone or backup still holds them._
- [ ] Every key that was ever in the repo or the old server rotated (database, PayPal, email, admin).
- [x] **Counsel:** the Terms section "Approved partner program" rewritten for the Upward 40 plan; income
      disclosure statement approved before it is published (Admin › Content › Income disclosure).
      _Reported approved by the owner on 2026-11-25._

## 0b. The fast path (Admin > Launch checklist)

One page shows what stands between built and selling: the nine products (what each is missing, a box to enter the stock you hold,
Publish all ready products), the server settings only you can supply shown as set or missing, and shipping per approved country.
The order that works: (1) set the server settings in section 1 below, (2) enter stock, (3) Publish all, (4) approve your countries.

## 0c. Day-one order (Railway)

**One run does all of it:** `python tools/railway_go_live.py --export "<path to the old export .sql>"` (needs the Railway CLI logged in, this folder
linked to the UPWARD project, and an ACTIVE Railway plan: on 2026-10-11 the API answered "Your trial has expired. Please select a plan", which is
why the old site disappeared). It sets the web service's variables (`APP_URL` to the address Railway gives the service, database references, secrets and the two admin logins from
`C:/Users/benxp/upward-launch-secrets.json`, written by the launch session), starts the MySQL service, loads the export, deploys, waits for
/health.php, then runs the preservation import, the network repair and the data checks inside the container. After it: set the payment and
email keys (`railway variable set ...`), point the domain, and sign in with the admin login from `C:/Users/benxp/upward-launch-credentials.txt`.
**Every admin sign-in on the live site needs an authenticator code.** The run gives each of the two admins an authenticator secret and adds
their setup links to that same credentials file (nothing is shown on screen). Before the first sign-in, each admin adds their link to an
authenticator app (Google Authenticator, Microsoft Authenticator, Authy, 1Password); the sign-in page then asks for email, password and the six-digit code.
The manual steps below are the same thing by hand.


The old Railway address answered "Application not found" on 2026-10-10 and the earlier domain (upwardint.com) no longer exists; the site lives at www.livingupward.com (owner, December 2026), so the service has to be
stood up (or re-pointed) from the `main` branch. In this order, because the first deploy runs the migrations once:
1. **MySQL first.** Create the MySQL 9.4 service and load the old export into it from your computer
   (`mysql -h HOST -P PORT -u USER -p DATABASE < export.sql`, with the values Railway shows). The migrations adopt the old products and
   carry the old data forward, so the export has to be there before the first deploy.
2. **Web service** from the repo (the `Dockerfile`; `railway.json` runs the migrations, then the launch setup, and checks `/health.php`) and a volume at `/var/www/data`.
3. **Server variables, only these:** `APP_ENV=production`, `APP_URL` (the https address Railway gives the service, BEFORE the first deploy: the health check needs it; change it to the real domain later), `TRUST_PROXY_HEADERS=1` (required on Railway: without it every visitor shares one address, so the sign-in limits count the whole site as one visitor and prices cannot follow the visitor's country), `APP_SECRET` (`openssl rand -hex 32`), the `DB_*` values,
   `ADMIN_OPERATORS_JSON` (two named admins, each with a `"totp_secret"`; `tools/railway_go_live.py` adds the secrets and writes the setup links to the credentials file), `CRON_SECRET`,
   and the keys: `PAYSTACK_SECRET_KEY` + `PAYSTACK_PUBLIC_KEY`; `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_WEBHOOK_ID`, `PAYPAL_MERCHANT_ID`, `PAYPAL_ENV=live`;
   `RESEND_API_KEY`, `RESEND_FROM`, `RESEND_WEBHOOK_SECRET`; optionally `GA4_ID`, `META_PIXEL_ID`. Nothing else is needed on the server:
   the switches, approvals, delivery prices and stock are in the admin.
4. **Backup first, then deploy.** Take a `mysqldump --single-transaction` of the database right after the export is loaded and before every later deploy that carries a new migration; switch on Railway's own database backups. The pre-deploy step refuses to run against a database without the old export (set `FRESH_DB=1` only for a deliberately fresh install), then migrates, sets opening stock to 500 for each of the nine products and publishes the ones that are ready.
   `/health.php` must answer 200. Point the domain at it (HTTPS) and set `APP_URL` to it.
5. **Data** (section 3): run the preservation import and check the reconciliation line says `reconciled`.
6. **Two named operators.** Every money action needs two different people (approve and pay, approve and post a week, verify a bank account). Invite at least two people with the admin or finance role in Admin > Admin users before the first weekly close; each sets a password and adds an authenticator app from their invite link. Do not set `ADMIN_PASSWORD_HASH` (the go-live run removes it). It is a setup login for a site with no named operators: on the live site it opens Admin > Admin users only, to invite the first named person, and it stops working once a named operator exists. An `ADMIN_OPERATORS_JSON` operator with no `"totp_secret"` is held to the same single page. Admin > Launch checklist shows "Every admin sign-in needs an authenticator code" in red until no password-only sign-in is left.
7. **Sign in** and open Admin > Launch checklist (everything green but the keys you have not added), Admin > Shipping (review the starting prices),
   Admin > Switches (turn Smartship, commissions and payouts on when you want them).
8. **Run `php /opt/upward/tools/legacy_data_checks.php`** from a Railway shell and repair what it lists before inviting partners: a binary parent that does not exist (NG643482 points to US351582), one slot holding three members (TG959256:R), 92 email addresses shared by 315 accounts (set a unique email per account, or those partners are set up through support), two unusable emails (NG869214, GH952868), and the US911001 legacy balance of ₦9,992,565 (a data error).
9. **One real small order** with a live card, then refund it. Then invite partners (Admin > Email partners).

## 1. Accounts and keys (Railway environment variables)

Only the keys and infrastructure values (the first block of section 0c) must be on the server. Every switch, approval reference and the Smartship saving can also be set in Admin > Switches; a server variable of the same name, if set, wins over the admin value. Delivery prices are in Admin > Shipping, so `SHIPPING_FLAT_RATE` and `FREE_SHIPPING_THRESHOLD` are no longer needed.
| Variable | Purpose |
|---|---|
| `APP_ENV=production`, `APP_URL` | Production mode and the public address used in emails and links |
| `APP_SECRET` (32+ characters) | Signs proof links, OTP codes, unsubscribe links |
| `PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY` | Live Paystack keys (test keys are refused in production) |
| `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_WEBHOOK_ID`, `PAYPAL_MERCHANT_ID`, `PAYPAL_ENV=live` | PayPal for US-dollar orders. `PAYPAL_MERCHANT_ID` is the account that must receive the money: a payment that names another merchant is parked for review |
| `RESEND_API_KEY`, `RESEND_FROM`, `RESEND_WEBHOOK_SECRET`, `EMAIL_SENDING_ENABLED=1` | Email. **Required for login**: members carried over from the old system set their new password from an emailed link, and account emails now send the moment they are requested |
| `SMS_PROVIDER=termii`, `TERMII_API_KEY`, `TERMII_SENDER_ID` | SMS (phone codes, stockist handover codes); without them SMS is only logged |
| `ADMIN_OPERATORS_JSON` or named operators in the database | At least **two** admins and one finance operator: approvals, payouts, plan changes and rank overrides need a second person. Every sign-in needs an authenticator code: operators invited in Admin > Admin users always, `ADMIN_OPERATORS_JSON` operators through a `"totp_secret"` field (base32) |
| `CRON_IN_CONTAINER` (default on), `CRON_INTERVAL_SECONDS` (default 900) | Scheduled jobs run inside the container every 15 minutes, one run at a time |
| `PARTNER_EMAIL_ENABLED=1` | Switches on Admin > Email partners (campaigns to Brand Partners, including the carried-over ones). Off by default. Needs the email keys above to deliver |
| `TRUST_PROXY_HEADERS=1` (required on Railway) | Rate limits and the visitor's location use the client address. Without it every visitor shares one address, and the limits on sign-in, registration and password resets apply to the whole site at once |
| Visitor location (pick one) | Prices follow where each visitor is. Either put the site behind **Cloudflare** (free plan; it sends the visitor's country with every request, nothing else to set up), or load a free IP-to-country list monthly: download DB-IP "IP to Country Lite" CSV and run `php /opt/upward/bin/geoip-import.php <file.csv.gz>` (credit DB-IP on the site, CC BY 4.0). Without either, every visitor sees the default country (US dollars) and can change it in the footer |
| `COMMISSIONS_ENABLED=1` | Only after section 4 is done: posting weekly commissions |
| `PAYOUTS_ENABLED=1` | Only after section 4 is done: paying commissions out |
| `SUBSCRIPTIONS_ENABLED=1`, `SUBSCRIPTION_APPROVAL_REF`, `SUBSCRIPTION_PRICING_APPROVAL_REF` | Smartship stays off until the legal/pricing approval references are set |
| `STOREFRONT_ENABLED=1`, `CHECKOUT_ENABLED=1`, `PRICING_APPROVAL_REF`, `FULFILLMENT_APPROVAL_REF`, `SHIPPING_FLAT_RATE` | The shop shows products and checkout opens only when all of these are set (the flat rate is the US-dollar fallback; countries use their own shipping) |
- [ ] Railway volume mounted at `/var/www/data` so product photos and uploads survive deploys.
- [ ] The live domain (www.livingupward.com) serves HTTPS; `APP_URL` is `https://www.livingupward.com`; livingupward.com without www redirects to it.

## 2. Admin setup (in this order)
- [ ] **Countries & rates:** Nigeria sales rate ₦1,500/$ and commission rate ₦1,000/point are seeded;
      confirm VAT 7.5%, shipping, payout minimum (₦25,000 seeded). Set the default country.
- [ ] **Pricing:** online member discount 5%, partner Smartship 10%, customer Smartship 10% (seeded).
- [ ] **Products:** the nine products start with 500 units each and are published by the deploy when each has its
      price, member price, PV, label text and stock. Change stock in Admin > Launch checklist or Admin > Stock.
- [ ] **Shipping:** Admin > Shipping holds the delivery price and the free-delivery level for each zone of each
      country, and is the only place they are edited. The starting prices are not from a carrier contract: review each.
- [ ] **Payment settings:** register the Paystack callback and webhook addresses shown on the page; add each
      country's bank account (a second person approves it); switch on the methods to offer.
- [ ] **Plan editor:** review every number of the Upward 40 plan and set the cutover date.
- [ ] **Company details and content:** legal name, address, support email, phone; read every policy page.

## 5. Data
The old export is loaded before the first deploy; the migrations add the new tables beside the old ones and never
change the old ones. One thing does change them: once an import run is reconciled, the import blanks the old system's
passwords and transaction codes in `user_registration`, `customer_registration` and `guest_registration` (the old
system kept them unprotected and the new site never accepts them; a password a customer set on the new site is kept).
Old bank details are left unless you add `--blank-bank-details`; `--keep-old-secrets` leaves everything. Rehearsed on 2026-10-08 against the export of 24 April 2026: 1,701 Brand Partners, 84 customers
and every sponsor and placement link carried over and reconciled. If the old site took sign-ups or orders after
24 April 2026, export it again first.
1. `LEGACY_IMPORT_ENABLED=1 php /opt/upward/bin/legacy-preservation.php` is a dry run: every table must show `covered`
   equal to `source`. Then the same with `--apply`. The last line must say `"status":"reconciled"`. Safe to run again: a member, a sponsor
   link and a tree position are rewritten only when the old system's own record has changed since the last import, so
   an email you corrected, a person you deactivated or a member you moved on the new site stays as you left it. For a
   database imported before 2026-12-03, `LEGACY_IMPORT_ENABLED=1 php /opt/upward/bin/legacy-preservation.php
   --blank-old-secrets` blanks the old passwords without importing again.
2. Check in the admin: Members, Genealogy from `123456`, and "View as" one partner.

The Brand Partner program runs in Nigeria only (owner decision, 2026-10-19): Admin > Countries has the switch per
country. Elsewhere the site is retail, shows no program pages, and a sale earns no PV or commission.

## 6. Before the first commission week
- [ ] One full week rehearsed with real-looking orders: calculate, a second person approves, post, release, payout
      request, finance approves, a second person records the payment.
- [ ] Then turn on **Weekly commissions** in Admin > Switches, and **Payouts** when finance is ready to pay.

## 7. Every day after launch
- **Admin > Dashboard:** paid orders, sales after refunds, emails waiting, page errors (the counter opens the list).
- **Admin > Payments to review:** anything the site would not settle by itself.
- **Admin > Reconciliation:** runs daily; resolve every critical line.
- **Weekly close:** each finished week (Monday to Sunday, US Central) is calculated by the scheduler. A week with a
  sale waits for one person to approve it and another to post it. A week with no activity closes by itself.
- **Email switched on late:** account emails with a link older than 48 hours are marked expired and not sent (the
  person asks again), and owner alerts that waited arrive as one digest.

## Owner decisions still open
1. **Old PV:** stays in the history and does not count toward new pay (how the software works today). Confirm.
2. **Fast Start and mentorship:** the engine pays Fast Start at 20% of pack PV and one mentorship generation at 20%
   of that; docs/COMPENSATION-PLAN-V2.md still describes 15% and three levels. Confirm the engine or change the plan.
3. **Nigeria prices** show before VAT with "plus 7.5% VAT at checkout". Say if you want VAT-inclusive prices.
4. **Brand Partner Agreement:** have counsel review it; change the version in Admin > Switches when the text changes.
5. **Team binary leg minimum:** 100 points of unmatched volume earned in the last 4 weeks on each leg. Confirm.
6. **French** for Togo, Benin and Côte d'Ivoire (266 carried-over partners) is not built. Needed at launch?
7. **Supply:** GlucoseMax has no supplier quote on file; the CellifeIQ quote is for 30-capsule bottles.
