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


The old Railway address answered "Application not found" on 2026-10-10 and upwardint.com did not resolve, so the service has to be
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
- [ ] The live domain (upwardint.com) serves HTTPS; `APP_URL` matches it.

## 2. Admin setup (in this order)
- [ ] **Countries & rates:** Nigeria sales rate ₦1,500/$ and commission rate ₦1,000/point are seeded;
      confirm VAT 7.5%, shipping, payout minimum (₦25,000 seeded). Set the default country.
- [ ] **Pricing:** online member discount 5%, partner Smartship 10%, customer Smartship 10% (seeded).
- [ ] **Products:** the nine products start with 500 units each (the old CellifeIQ count of 4,394 was the previous formula and is replaced) and are
      published when the deploy runs, if each has its price, member price, PV, label text and the approvals. Change stock in Admin > Launch checklist
      or Admin > Stock. Packs (Starter 50 PV, Standard 100, Premium 150) need the pack flag and pack PV.
- [ ] **Shipping:** Admin > Shipping holds delivery prices by ZIP code, state and city for the United States and Nigeria. The starting prices
      were chosen as a reasonable first set and do not come from a carrier contract: review each one.
- [ ] **Switches:** Admin > Switches. Shop, checkout, promo codes, email and challenges start on; Smartship, commissions and payouts start off
      until you turn them on.
- [ ] **Payment settings:** register the Paystack callback and webhook URLs shown on the page in the
      Paystack dashboard; add each country's bank account (a second operator approves it); switch on
      the methods to offer.
- [ ] **Plan editor:** review every number of the Upward 40 plan; set `comp.cutover_date` (nobody enrolled
      before it creates Fast Start). The defaults match the approved plan file and the simulator
      (tests/plan_crosscheck_test.php).
- [ ] **Company details & content:** legal name, address, support email (confirm support@upwardint.com),
      phone; review every policy page.
- [ ] **Support settings:** ticket categories; KYC required before payout account verification (on).
- [ ] **Stockists:** the programme is off until switched on (Admin › Stockists › settings).

## 2a. Built from the launch audit of 2026-10-11 (five independent reviews; everything below is live in the code)
- **Security**: the visitor address is read from the last proxy hop (`TRUST_PROXY_HEADERS=1` on Railway); admin sign-in counts wrong attempts only (5 from one address, 8 for one email from that address, in 15 minutes), a correct password with a valid authenticator code signs in even during a wait, and admin sign-ins are recorded in the audit trail, so wrong passwords sent by someone else do not keep an operator out; the request filter no longer blocks ordinary searches; HSTS, no server version, branded 404/403 pages, library files not requestable; sessions live in the database so a deploy signs nobody out and empties no bag.
- **Money**: naira totals are whole naira (bank transfers match); promo codes and friend discounts apply to retail only; volume (BV) follows discounts; a partial refund reverses volume against the product money, not shipping and tax; open refund recoveries come off what a partner can withdraw or spend; the person who posts a week cannot be the person who approved it; Smartship renewals price delivery to the saved address; PayPal applies the same address, pickup and phone rules as checkout; "reserve and pay later" appears only when there is no way to pay, reminders go out after 2 days and reservations lapse after 7.
- **Partners**: the Brand Partner Agreement is accepted on first sign-in and before any payout (text editable, version in Admin > Switches); US partners add a taxpayer number (encrypted) and Admin > 1099 report lists who reached $600; carried-over titles count as titles; commissions are held 30 days after posting; self-service setup is refused for an email shared by more than two accounts; the partner email tool sends one email per shared address by default.
- **Site**: canonical URLs, titles, robots.txt, sitemap, branded 404, one analytics event per action, packs hidden until one is on sale, reviews labelled honestly, careful wording on MaxDetox, Thrive and OnFire, real shipping policy and FAQ, mobile trust line, form labels.
- **Operations**: the owner gets an email (OWNER_ALERT_EMAIL, else the support address) when a page breaks, a scheduled job fails or email stops going out; `tools/legacy_data_checks.php` lists the carried-over data to repair.

## 2b. What shoppers see (already built; check it reads the way you want)
- **Money-back guarantee**: 30 days by default, shown in the top bar, home page, product pages, the bag, checkout and the Returns & Refunds page. Change the number with `MONEY_BACK_DAYS` (0 switches it off everywhere). The returns page text is editable in Admin > Content > Pages & policies.
- **Routine savings**: mix any products, 2 save 5%, 3 save 10%, 4 or more save 15% (retail prices; Brand Partner prices, packs and Smartship lines are left out; the volume paid on never changes). Edit or switch off in Admin > Offers (type "Routine saving").
- **Lab reports**: Admin > Lab reports. Upload the laboratory's PDF for a batch, open it to check it, press Publish. The public Quality page and the product page show only published reports, and the site makes no lab claim until one is published.
- **Key ingredients and doses** on each product page come from the product's own approved text (the "Core ingredients" list).
- **Visitor data**: email sign-ups (footer form on every page, plus an exit-intent popup when promotions are on) are stored with the consent tick; every order records its source (UTM tags, referrer, landing page) and any partner referral; GA4 and Meta events (page view, product view, add to bag, begin checkout, search, lead, purchase) start only after a visitor accepts cookies (set `GA4_ID` and/or `META_PIXEL_ID`).

## 3. Data
Rehearsed on 2026-10-08 against the newest copy on file (old database export completed 24 April 2026):
1,701 Brand Partners, 84 customers, every sponsor and placement link (898 left, 802 right), 13,966 money
records, 6,192 wallet balances, 1,617 orders, 84 shipments and 18 old titles (16 Star, 1 Manager,
1 Director) all carried over and reconciled; 1,700 partners got their country. If the old site took
sign-ups or orders after 24 April 2026, export it again before go-live.

Moving the data on go-live day (production database, after the backup):
1. Load the old database export into the production database (it holds the original tables).
2. `php /opt/upward/bin/migrate.php` (adds the new tables beside the old ones; the old ones are never changed).
3. `LEGACY_IMPORT_ENABLED=1 php /opt/upward/bin/legacy-preservation.php` (dry run: every table must show
   `covered` equal to `source`), then the same with `--apply`. The last line must say `"status":"reconciled"`.
   Running it again is safe.
4. Check in admin: Members, Genealogy from `123456`, and "View as" one partner.

**Countries.** Admin > Countries & rates now lists all 246 countries, each with its currency and symbol filled in
and NOT approved. Only the United States and Nigeria are approved. To approve a country: open it (the list
shows how many partners are in each), tick Approved, set the sales rate and the commission rate (the page refuses
the placeholder 1 and 1), give a reason, save. Until a country is approved, visitors and partners from it see the
default country's prices (US dollars) and cannot choose it. Where the 1,701 carried-over partners live: Ghana 613,
Nigeria 596, Togo 220, United States 163, Liberia 32, Namibia 30, Benin 23, Côte d'Ivoire 23. Each approved country
also needs a payment method that works there (Paystack covers Nigeria, Ghana and Côte d'Ivoire; Togo, Benin, Liberia
and Namibia need another route such as bank transfer or mobile money). Togo, Benin and Côte d'Ivoire (266 partners,
16%) are French-speaking: decide whether the site and emails need French at launch.

**Member and customer IDs** are made the original way: the two-letter country code and six digits (GH415964),
checked against every member and customer, the carried-over ones included. Carried-over IDs are unchanged.

**Emailing all partners.** Admin > Email partners (marketing or admin role; needs `PARTNER_EMAIL_ENABLED=1`).
Choose a country and whether the partner has set up their Business Center, download the list as a spreadsheet
(opens in Excel with accents and symbols intact), send yourself a test, queue the email, then "Send the next
batch now" (about 40 seconds of sending per click; the scheduler also sends 100 every 15 minutes). Each partner
gets their own copy with their name, member ID and, with `{setup_link}`, their own link to set a password (valid
7 days). The Upward address and an unsubscribe link are added, and anyone who unsubscribes is skipped for good.
Partners who share one email address each get their own email (tick "One email per address" to send one).
Whether to clear this with privacy counsel first is the owner's call (the incident hold in section 0).

- [ ] Run the legacy import against the real old database (read-only snapshots, reconciled) on a copy
      first; check the reconciliation report is clean.
- [ ] Brand Partners carried over: confirm each has a country (member profile) — earnings can pay for
      orders only in a partner's home country — and invite them to claim their Business Center account.

## 3b. Emails and receipts (what is sent, and when)
All account emails send at once, carry a plain-text version and the company address, show money in the
buyer's own currency, and are sent once per event. Nothing here is marketing.

| Who | Email | When |
|---|---|---|
| Customer | Order confirmed (with receipt link), order reserved, payment link | Checkout, bank-transfer reservation |
| Customer | Payment received (bank transfer), reservation expired | Admin verifies proof; hold runs out |
| Customer | **Payment proof not accepted** (new) | Admin rejects a proof |
| Customer | Shipped with tracking; **Delivered** (new) | Admin changes the order status |
| Customer | **Refund issued with credit note** (new) | A refund is recorded (sent within 15 minutes) |
| Customer | Smartship reminder, paused; **Smartship started, payment did not go through** (new) | Smartship events |
| Customer | Password reset, email verification, birthday note (new schedule, only with marketing consent) | Account events |
| Brand Partner | Business Center setup link, welcome, password changed | Sign-in and enrolment |
| Brand Partner | **Weekly statement posted, payout received/approved/paid/declined, rank reached, new team member, order through my link** (all new) | Weekly close, payout decisions, enrolments, paid orders (sent within 15 minutes) |
| Brand Partner | Support replies, KYC and payout-account results, activity reminder, stockist handover code | As before |

A customer or guest reopens a receipt from the email link with no sign-in (a signed link, valid one year);
refunded orders also get a credit note. Receipts show seller name and address, payment method and
reference, VAT or sales tax, and PV for partner orders.

Still not built: French emails and site for Togo, Benin and Côte d'Ivoire; SMS/WhatsApp order alerts
(SMS exists for codes only); a "back in stock" signup per product; a partner prospect list.

## 4. Before the first commission week
- [ ] One full test week on staging with real-looking orders: calculate → second admin approves →
      post → maturity → payout request → finance approves → second operator records payment.
- [ ] Commission reports and the 40% rule evidence checked for that week.
- [ ] Then set `COMMISSIONS_ENABLED=1`; set `PAYOUTS_ENABLED=1` when finance is ready to pay.

## 5. Every day after launch
- Admin › Payments to review: anything the system would not settle on its own.
- Reconciliation report (runs daily in the scheduled jobs): every critical line resolved.
- Weekly close: the week is calculated automatically after Monday 00:00 US Central; a second admin
  approves and posts it.

## Owner decisions still open (the software works either way; say which)
0. **Where MLM runs: DECIDED 2026-10-19 by the owner: Nigeria only.** Admin > Countries has a "Brand Partner program" switch per country (Nigeria on; the US and every other country retail only). Outside a program country the website shows no MLM (no join links, income disclosure or Business Center link; the Brand Partner page sends visitors to the shop), nobody can enroll, and a sale earns no PV or commission, whoever's link it came through. Old partners there keep their login, team and history and can shop at retail; switching a country on later (Ghana: 613 old partners) needs no code change.
0. **Legacy wallet balances: DECIDED 2026-10-18 by the owner: everything earned under the original plan has been paid.** Partners see their old history (Statements > Your history from the original software) marked as paid in full; the closing wallet values stay visible to the office only (Admin > Brand Partners > View as). **Old PV** (recommended 2026-10-18, and how the software works today; the owner confirms): old PV stays in the history but does not count toward new pay, because it was already paid under the old plan; the team, member ID and title carry over, and pay starts once a partner is active on the new plan (50 PV in a 28-day cycle).
0b. **Fast Start, mentorship and plan numbers**: the engine pays Fast Start at 20% of pack PV and one mentorship generation at 20% of that; docs/COMPENSATION-PLAN-V2.md still describes 15% and three levels. The engine's numbers are what the Business Center shows; confirm them or change the plan editor.
0c. **US sales tax**: nothing is charged until `TAX_STATE`/`TAX_RATE` are set. Texas exempts labelled dietary supplements; confirm with your adviser, including other states where sales reach the economic-nexus threshold.
0d. **Nigeria prices** show ex-VAT with "plus 7.5% VAT at checkout"; say if you want VAT-inclusive prices instead.
0e. **Brand Partner Agreement**: the first version (Admin > Content > Pages & policies > Brand Partner Agreement) is accepted by every partner on first sign-in; have counsel review it and bump BP_AGREEMENT_VERSION in Admin > Switches when the text changes.
1. Team binary leg minimum: implemented as 100 points of unmatched volume earned in the last 4 weeks
   on each leg (editable). Confirm.
2. Stockist-collected orders take company stock at payment and stockist stock at handover. Recommended
   for launch: replenish the stockist with an admin adjustment when the company ships replacement units.
3. Counter sales at a stockist create no PV (Brand Partners buying for PV use admin order entry).
4. Partner prospects list (old franchise panel) was not rebuilt; the admin CRM exists. Needed?
5. GlucoseMax has no supplier quote on file; CellifeIQ quote is for 30-capsule bottles; existing CellifeIQ
   stock is the old formula.

## Prices by location

Visitors see prices in their own currency without choosing. Behind Cloudflare (proxied DNS) the country arrives in the CF-IPCountry header and nothing else is needed. Without a CDN the scheduled job `m/cron.d/70-geoip.php` downloads the free DB-IP country list (about 10 MB, monthly, https://db-ip.com, CC BY 4.0, credited in the footer) on the first cron run and every 35 days; the server needs outbound HTTPS. To load a file by hand: `php /opt/upward/bin/geoip-import.php dbip-country-lite-YYYY-MM.csv.gz`. `GEOIP_SOURCE_URL=off` switches the download off.

