# Go-live checklist

What has to be true before Upward takes real orders and pays real commissions. Work top to bottom.
The software is built and tested on branch `wave1-integration` (nothing is deployed). Items marked
**Owner** need a decision or an account only the company can provide.

## 0. Hold — do these first (from the containment notice)
- [ ] **Owner/counsel:** containment and legal gates complete. Until then: no launch, no advertising,
      no payments, no affiliate payouts, no contact with historical records.
- [ ] Production database dump removed from git history (commit 8c2ffda) and the history rewrite pushed.
- [ ] Every key that was ever in the repo or the old server rotated (database, PayPal, email, admin).
- [ ] **Counsel:** the Terms section "Approved partner program" rewritten for the Upward 40 plan; income
      disclosure statement approved before it is published (Admin › Content › Income disclosure).

## 0b. The fast path (Admin > Launch checklist)

One page shows what stands between built and selling: the nine products (what each is missing, a box to enter the stock you hold,
Publish all ready products), the server settings only you can supply shown as set or missing, and shipping per approved country.
The order that works: (1) set the server settings in section 1 below, (2) enter stock, (3) Publish all, (4) approve your countries.

## 0c. Day-one order (Railway)

The old Railway address answered "Application not found" on 2026-10-10 and upwardint.com did not resolve, so the service has to be
stood up (or re-pointed) from the `main` branch. In this order, because the first deploy runs the migrations once:
1. **MySQL first.** Create the MySQL 9.4 service and load the old export into it from your computer
   (`mysql -h HOST -P PORT -u USER -p DATABASE < export.sql`, with the values Railway shows). The migrations adopt the old products and
   carry the old data forward, so the export has to be there before the first deploy.
2. **Web service** from the repo (the `Dockerfile`; `railway.json` runs the migrations, then the launch setup, and checks `/health.php`) and a volume at `/var/www/data`.
3. **Server variables, only these:** `APP_ENV=production`, `APP_URL`, `APP_SECRET` (`openssl rand -hex 32`), the `DB_*` values,
   `ADMIN_PASSWORD_HASH` (`php -r 'echo password_hash("your-password", PASSWORD_DEFAULT);'`), `ADMIN_OPERATORS_JSON` (two named admins), `CRON_SECRET`,
   and the keys: `PAYSTACK_SECRET_KEY` + `PAYSTACK_PUBLIC_KEY`; `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_WEBHOOK_ID`, `PAYPAL_MERCHANT_ID`, `PAYPAL_ENV=live`;
   `RESEND_API_KEY`, `RESEND_FROM`, `RESEND_WEBHOOK_SECRET`; optionally `GA4_ID`, `META_PIXEL_ID`. Nothing else is needed on the server:
   the switches, approvals, delivery prices and stock are in the admin.
4. **Deploy.** The pre-deploy step migrates, sets opening stock to 500 for each of the nine products and publishes the ones that are ready.
   `/health.php` must answer 200. Point the domain at it (HTTPS) and set `APP_URL` to it.
5. **Data** (section 3): run the preservation import and check the reconciliation line says `reconciled`.
6. **Sign in** and open Admin > Launch checklist (everything green but the keys you have not added), Admin > Shipping (review the starting prices),
   Admin > Switches (turn Smartship, commissions and payouts on when you want them).
7. **One real small order** with a live card, then refund it. Then invite partners (Admin > Email partners).

## 1. Accounts and keys (Railway environment variables)

Only the keys and infrastructure values (the first block of section 0c) must be on the server. Every switch, approval reference and the Smartship saving can also be set in Admin > Switches; a server variable of the same name, if set, wins over the admin value. Delivery prices are in Admin > Shipping, so `SHIPPING_FLAT_RATE` and `FREE_SHIPPING_THRESHOLD` are no longer needed.
| Variable | Purpose |
|---|---|
| `APP_ENV=production`, `APP_URL` | Production mode and the public address used in emails and links |
| `APP_SECRET` (32+ characters) | Signs proof links, OTP codes, unsubscribe links |
| `PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY` | Live Paystack keys (test keys are refused in production) |
| `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_WEBHOOK_ID`, `PAYPAL_ENV=live` | PayPal for US-dollar orders |
| `RESEND_API_KEY`, `RESEND_FROM`, `RESEND_WEBHOOK_SECRET`, `EMAIL_SENDING_ENABLED=1` | Email. **Required for login**: members carried over from the old system set their new password from an emailed link, and account emails now send the moment they are requested |
| `SMS_PROVIDER=termii`, `TERMII_API_KEY`, `TERMII_SENDER_ID` | SMS (phone codes, stockist handover codes); without them SMS is only logged |
| `ADMIN_OPERATORS_JSON` or named operators in the database | At least **two** admins and one finance operator: approvals, payouts, plan changes and rank overrides need a second person |
| `CRON_IN_CONTAINER` (default on), `CRON_INTERVAL_SECONDS` (default 900) | Scheduled jobs run inside the container every 15 minutes, one run at a time |
| `PARTNER_EMAIL_ENABLED=1` | Switches on Admin > Email partners (campaigns to Brand Partners, including the carried-over ones). Off by default. Needs the email keys above to deliver |
| `TRUST_PROXY_HEADERS=1` only if Railway's proxy overwrites X-Forwarded-For | Rate limits and the visitor's location use the client address |
| Visitor location (pick one) | Prices follow where each visitor is. Either put the site behind **Cloudflare** (free plan; it sends the visitor's country with every request, nothing else to set up), or load a free IP-to-country list monthly: download DB-IP "IP to Country Lite" CSV and run `php bin/geoip-import.php <file.csv.gz>` (credit DB-IP on the site, CC BY 4.0). Without either, every visitor sees the default country (US dollars) and can change it in the footer |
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
2. `php bin/migrate.php` (adds the new tables beside the old ones; the old ones are never changed).
3. `LEGACY_IMPORT_ENABLED=1 php bin/legacy-preservation.php` (dry run: every table must show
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

## Owner decisions still open
1. Team binary leg minimum: implemented as 100 points of unmatched volume earned in the last 4 weeks
   on each leg (editable). Confirm.
2. Stockist-collected orders take company stock at payment and stockist stock at handover. Recommended
   for launch: replenish the stockist with an admin adjustment when the company ships replacement units.
3. Counter sales at a stockist create no PV (Brand Partners buying for PV use admin order entry).
4. Partner prospects list (old franchise panel) was not rebuilt; the admin CRM exists. Needed?
5. GlucoseMax has no supplier quote on file; CellifeIQ quote is for 30-capsule bottles; existing CellifeIQ
   stock is the old formula.
