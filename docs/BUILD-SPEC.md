# Upward launch build — specification

Owner direction (2026-09-28): the new system in `m/` must do **everything the original
software did** (cmsadmin, dashboard, customer, franchisepanel, root store), with the
original's defects fixed, and **every business number must be editable in the admin back
end** (country sales and commission rates, discounts, every compensation rate, rank rows,
awards). Ranks are automatic and show in the partner back office.

Read first: `docs/LAUNCH-CATALOGUE.md` (products and prices), `tools/plan_upward40_weekly_v4.json`
(the plan's default numbers), `tools/comp_plan_sim.py` (the reference implementation of the plan),
and the plan summary in section 7 below.

---

## 1. Conventions every package follows

* **PHP 8.4, MySQL 9.4, no framework.** Match the surrounding code. Prepared statements for
  every query with input. CSRF on every POST (`csrf_token()` / `csrf_ok()`). Escape output with `esc()`.
* **Zero runtime DDL.** Schema changes only in `database/migrations/`, additive, idempotent,
  checksum-locked (never edit a migration another package owns). Use your assigned version number.
* **Money.** Catalogue prices are US dollars. 1 PV = 1 point = $1 of commission value.
  Each country (`m_countries`) has `sales_rate` (local per $1 of price) and `commission_rate`
  (local per point of pay). Nigeria: 1,500 and 1,000. Orders freeze `currency`, `country_code`,
  `sales_rate`, `commission_rate`, `price_channel` at creation; totals on an order are in the
  order currency. Commission is calculated in points and converted to local money only at payout,
  at the payout country's commission rate frozen on the payout request.
* **Settings.** Every owner-editable value lives in `m_settings` via `setting($key,$default)` and
  `setting_save($db,$key,$value,$operator,$reason)` (audited). Namespace keys by package
  (`pricing.`, `payments.`, `stockist.`, `content.`, `support.`, `sms.`). Country values live in
  `m_countries`. Compensation numbers live in versioned plan rules (section 7), never in settings.
* **Admin pages.** Start with `require __DIR__.'/inc.php'; admin_guard();` like existing pages,
  use `admin_head()/admin_pagehead()/admin_foot()`. Register menu items and role routes by adding
  ONE file `m/admin/modules/<package>.php` (see `m/admin/modules/README.md`). Do not edit the core
  nav in `m/admin/inc.php`. Money-moving actions keep the existing two-person rule (maker-checker):
  the approver must be a different named operator than the requester.
* **Admin roles.** viewer, support, fulfilment, stockist, finance, marketing, admin. Grant the
  smallest role that needs a page.
* **Shared libraries.** Put new code in new files under `m/inc/`. Add ONE `require_once` line for
  each new shared library at the bottom of `m/inc/lib.php`, below the `MODULE REQUIRES` marker.
* **Scheduled jobs.** Add a file `m/cron.d/<nn>-<name>.php` returning `function(array &$log): void`.
  Jobs must be idempotent and decide for themselves when they are due.
* **Email.** Queue with `mail_enqueue($to,$name,$flow,$subject,$html,$dedupeKey)`. Account service
  messages use a flow name starting `account_` (always transactional). Marketing uses the consent path.
* **Words.** "Brand Partner" (not distributor) in customer- and partner-facing copy; "team", never
  "downline" or "recruit"; never "passive income" or "get rich". Plain, specific, no invented claims,
  no fabricated numbers, no health claims written in code. Company: **Upward International LLC**,
  a global American company; Nigeria is one country, never the identity.
* **Secrets.** Never hard-code or print keys. Read from env (`getenv`). Features that need an
  external account (Paystack, SMS) must work in a disabled/test mode without keys and say so in admin.
  Keep the Stripe reserve stub; do not delete it.
* **Feature flags.** New customer-facing money features are off until switched on in admin
  settings or env, and fail closed.
* **Tests are part of done.** Each package adds `tests/<package>_integration_test.php` (runs
  against a real MySQL; follow the style of `tests/catalog_publication_integration_test.php`:
  `putenv('APP_ENV=test')`, create any fixture rows it needs itself, never depend on another test
  having run, clean up fixed IDs first, print `PASS - `/`FAIL - ` lines and a final summary, exit 1 on
  failure) and static checks in `tests/*.php` where useful. Before finishing, ALL of these must pass:
    * `bash tests/ci_static.sh`
    * `DEV_DB=upward_<package> bash tests/dev_test.sh` (every integration test, on a fresh database,
      migrations applied twice)
* **Git.** Work only in your worktree. Commit your finished work on your branch with a clear message
  ending with the attribution lines. Do not push. Do not merge.

## 2. Foundation already in place (do not rebuild)

* `m/inc/settings.php` — `setting()`, `setting_float()`, `setting_save()`, `settings_audit_recent()`.
* `m/inc/countries.php` — `countries_all()`, `country_get()`, `country_default()`, `country_current()`,
  `country_set_current()`, `price_usd_to_local()`, `points_to_local()`, `money_in($amount,$currency)`.
* Migration `20260928_013`: `m_settings`, `m_settings_audit`, `m_countries` (US at 1/1, NG at
  1500/1000, VAT 7.5%), `m_country_rate_history`; `m_orders.country_code/sales_rate/commission_rate/
  price_channel/fulfillment_stockist_id`.
* Admin module registry (`m/admin/modules/`), grouped sidebar, scheduled-job registry (`m/cron.d/`),
  `account_*` transactional mail flows, `tests/dev_test.sh`, CI runs every `tests/*_integration_test.php`.
* Partner sessions: signed in while active, out after 60 min idle or 12 h (`session_activity_ok()`).

## 3. Packages, ownership and migration numbers

Only the owner of a file edits it. If you need a change in a file you do not own, call a function
through the interface in section 4 (guard with `function_exists` when the provider is another package)
and list the needed change in your report.

| Package | Migration | Owns (may edit) |
|---|---|---|
| PRICING | `20260928_014_pricing` | new `m/inc/pricing.php`, `m/inc/orders.php`, `m/inc/lib.php` money/product helpers, `m/inc/header.php`, `m/admin/products.php`, new `m/admin/countries.php`, `m/admin/pricing.php`, `m/add.php`, `m/cart.php`, `m/product.php`, `m/shop.php`, `m/index.php`, `m/r.php` |
| PAYMENTS | `20260928_015_payments` | new `m/inc/paystack.php`, `m/inc/bank_transfer.php`, `m/checkout.php`, `m/order.php`, `m/thankyou.php`, `m/payment-proof.php`, new `m/paystack-*.php`, `m/admin/manual-payments.php`, `m/admin/manual-proof.php`, `m/admin/financial-actions.php`, new `m/admin/payment-settings.php`, `m/inc/pay.php`, `m/inc/payments.php` |
| ENGINE | `20260928_016_compensation_v2` (+`_017` if needed) | `m/inc/compensation*.php`, `m/inc/commission.php`, new `m/inc/ranks.php`, `m/inc/activity.php`, `m/admin/compensation.php`, new `m/admin/plan-editor.php`, `m/admin/ranks.php`, `m/admin/adjustments.php`, `m/business-payout.php`, `bin/compensation-close.php`, new `m/cron.d/20-*.php` |
| SUPPORT | `20260928_018_support` | new `m/inc/support.php`, `m/inc/kyc.php`, new `m/business-support*.php`, `m/business-kyc.php`, `m/business-profile.php`, `m/business-announcements.php`, new admin `tickets.php`, `kyc.php`, `announcements.php` |
| ADMIN-MEMBERS | `20260928_019_members` | `m/inc/network.php`, `m/admin/customers.php`, `m/admin/distributor-entry.php`, `m/admin/admin-users.php`, `m/admin/activate.php`, new admin `members.php`, `member.php`, `genealogy.php`, `id-card.php`, `view-as.php`, new `m/inc/members.php` |
| REPORTS-STOCK | `20260928_020_reports_stock` | `m/admin/dashboard.php`, `m/admin/finance.php`, `m/admin/orders.php`, new admin `reports.php`, `report-*.php`, `stock.php`, new `m/invoice.php`, new `m/inc/reports.php`, `m/inc/stock.php` |
| CONTENT | `20260928_021_content` | `m/inc/footer.php`, `m/legal.php`, `m/story.php`, new `m/page.php`, `m/faq.php`, `m/contact.php`, `m/news.php`, `m/income-disclosure.php`, new `m/inc/content.php`, new admin `content-*.php`, `site-settings.php` |
| STOCKIST | `20260928_022_stockists` | new `m/inc/stockists.php`, new `m/stockist/*.php`, `m/admin/warehouse.php`, new admin `stockists.php`, `stockist-*.php` |
| FIXES | `20260928_023_fixes` | `m/admin/offers.php`, `m/inc/offers.php`, `m/admin/landing.php`, `m/l.php`, `m/admin/reviews.php`, `m/review.php`, `m/inc/reviews.php`, `m/admin/claims.php`, `m/inc/legacy_preservation.php`, `bin/legacy-preservation.php`, new `m/inc/sms.php`, `m/inc/otp.php`, `m/register.php`, `m/account.php`, `m/login.php` |
| BACKOFFICE (wave 2) | `20260928_024_backoffice` | `m/distributor.php`, `m/business-*.php` not owned above (and new ones), `m/inc/person_auth.php`, `m/inc/auth.php`, new `m/inc/backoffice.php`, new `tests/backoffice_integration_test.php` |
| SMARTSHIP (wave 2) | `20260928_025_smartship` | `m/subscription.php`, `m/admin/subscriptions.php`, new `m/inc/smartship.php`, `m/cron.d/30-smartship.php`, new `tests/smartship_integration_test.php` |

## 4. Interfaces between packages

Providers must implement exactly these signatures. Consumers guard with `function_exists()` when
the provider is a different wave-1 package, and must still work (degrade clearly) without it.

**PRICING**
* Channels: `retail`, `customer_smartship`, `member_placed` (placed for the partner by stockist,
  phone or office — admin order entry), `member_online` (partner orders online, −`pricing.online_discount_percent`, default 5),
  `member_smartship` (−`pricing.smartship_discount_percent`, default 10). Customer Smartship is
  −`pricing.customer_smartship_discount_percent` (default 10) off retail. Member base = `dp`.
* `price_channel_current(bool $subscription=false): string`
* `price_unit(array $product, string $channel, ?array $country=null): array` → `['usd'=>float,'local'=>float,'currency'=>string,'bv'=>float]`
* `money_local(float $usd, ?array $country=null): string` — storefront price display in the shopper's currency.
* `product_is_pack(array $product): bool`; packs have `eshop_products.is_pack=1` and a pack PV.
  Order lines carry `m_order_items.is_pack`.
* `customer_sponsor_for(string $email, string $userId=''): ?string` → the distributor member ID that
  owns this retail customer (first touch, locked after first paid order);
  `customer_sponsor_attach(string $email, string $userId=''): void` (records session referral).
* Referral links: `/m/r.php?u=<member id>` and any page with `?ref=<member id>` store the sponsor in
  session; orders of retail customers get `m_orders.compensation_sponsor_id` = that member ID.

**PAYMENTS**
* Payment methods on checkout: Paystack (NGN and other supported currencies), PayPal (USD only),
  bank transfer (per-country bank accounts from admin), pay from earnings (flag, partners only).
* `payment_methods_for(array $country, float $total, bool $isPartner): array`
* `bank_transfer_instructions(array $order): array` (account details + payment reference).
* Checkout offers pickup from a stockist when `function_exists('stockist_pickup_options')`:
  `stockist_pickup_options(string $countryCode): array` → `[['stockist_id'=>..,'label'=>..,'city'=>..], ...]`;
  store the choice in `m_orders.fulfillment_location` = `stockist:<id>`.

**ENGINE**
* `activity_status(mysqli $db, string $memberId, ?string $asOf=null): array` →
  `['active'=>bool,'cycle_start'=>'Y-m-d','cycle_end'=>'Y-m-d','days_left'=>int,'pv'=>float,'pv_required'=>float,'binary_rate'=>float,'binary_qualified'=>bool]`
* `rank_ladder(?array $rules=null): array` → list of `['rank'=>int,'name'=>string,'ltv'=>float,'stv'=>float,'customers'=>int,...]`
* `rank_status(mysqli $db, string $memberId): array` →
  `['paid_as_rank','paid_as_name','title_rank','title_name','weeks_at_or_above_next','next'=>['rank','name','ltv'=>[have,need],'stv'=>[have,need],'customers'=>[have,need]]]`
* `compensation_member_statement(mysqli $db, string $memberId, int $weeks=12): array` — per week, per stream.
* Stockist delivery fee: for orders with `fulfillment_stockist_id` delivered in the week, pay
  `stockist.delivery_fee_points_per_bottle` (setting, default 1) to that stockist inside the 40% rule.

**SUPPORT**
* `payout_profile_verified(mysqli $db, string $personRef): ?array` →
  `['account_name','account_number','bank_name','bank_code','country_code','verified_at']` (bank account
  in the partner's own name, verified by admin). Payouts require it.
* `kyc_status(mysqli $db, string $personRef): string` → `none|pending|approved|rejected`.

**ADMIN-MEMBERS**
* `network_auto_place(mysqli $db, string $sponsorId, string $preference='auto'): array` → `[$parentId, 'L'|'R']`
  (outermost open slot on the chosen or weaker leg, the original's "Auto Placement").
* `member_find(mysqli $db, string $query, int $limit=50): array`.

**REPORTS-STOCK**
* `stock_movement_record(mysqli $db, int $productId, int $delta, string $reason, string $operator, string $ref=''): void`
* Invoice page `/m/invoice.php?ref=<order ref>` (owner customer, the partner who bought, or admin).

**CONTENT**
* `content_page(string $slug): ?array` (`title`, `body_html`, `updated_at`), `content_site_banner_html(): string`,
  `company_setting(string $key, string $default=''): string` (`legal_name`, `address`, `support_email`, `phone`).

**STOCKIST**
* `stockist_pickup_options(string $countryCode): array` (see PAYMENTS).
* On handover it sets `m_orders.fulfillment_stockist_id`.

**FIXES**
* `sms_send(string $phone, string $message, string $purpose): bool` (drivers: `log` default, `termii`
  when `SMS_PROVIDER=termii` and `TERMII_API_KEY` are set).
* `otp_issue(mysqli $db, string $phone, string $purpose): bool`, `otp_verify(mysqli $db, string $phone, string $purpose, string $code): bool`.

## 5. What each package delivers

### PRICING — prices, countries, channels, packs, referral links
1. Admin **Countries & rates** (`countries.php`): add/edit countries — name, currency, symbol, sales
   rate, commission rate, payout minimum, flat shipping, free-shipping threshold, VAT %, enabled,
   default country. Every rate change writes `m_country_rate_history` and requires a reason.
2. Admin **Pricing** (`pricing.php`): online discount %, Smartship %, customer Smartship %, and
   whether retail customers may buy on the member price (default no). Audited via `setting_save`.
3. Products admin: member price (`dp`) field, pack flag + pack PV, up to 4 photos (gallery), product
   type. Stock changes call `stock_movement_record()` when available.
4. Storefront shows prices in the shopper's country currency (country selector in the header,
   default from settings). Partners signed in to the Business Center see and pay member prices
   by channel. Cart and order use `price_unit()`; orders freeze currency, rates, channel;
   VAT and shipping from the country.
5. Referral links and retail-customer ownership (section 4). Customer orders credit the owning partner.

### PAYMENTS — every way to pay
1. **Bank transfer end to end**: admin enters bank accounts per country (bank, account name,
   number, instructions). Checkout option "Pay by bank transfer" reserves the order and shows the
   account and a unique payment reference; order page and email show the same with a link to upload
   proof. Guests use a signed, expiring link (no login needed). Reserved orders expire after
   `payments.bank_transfer_hold_hours` (default 72) and release. Admin verification keeps the
   existing two-person flow.
2. **Paystack** (`PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY`): initialise, redirect, verify on
   return, webhook with `x-paystack-signature` HMAC-SHA512 verification, idempotent finalisation into
   the same paid-order pipeline as PayPal (stock, compensation, audit), refunds via API. Works in test
   mode; the HTTP layer is injectable so tests use recorded responses.
3. **Pay from earnings** (flag `payments.earnings_checkout_enabled`): a signed-in partner may apply
   available commission balance (points × commission rate) to an order; ledger entry, two-person
   rules not needed for self-spend but fully audited, reversible on refund.
4. **Refunds for non-PayPal orders**: record a manual or Paystack refund through the existing
   two-person financial-actions flow; reconcile order, stock and compensation like PayPal refunds.
5. Checkout: country select, Nigerian states list, phone required, pickup-from-stockist option (interface).

### ENGINE — the Upward 40 compensation plan, ranks, activity, payouts
Implement the plan in section 7 as the default plan version, **every number editable** in a form-based
**Plan editor** (no raw JSON needed; rank rows and unilevel generations can be added or removed).
Plan changes keep versioning, a future effective date and approval by a different admin.
1. Activity: 50 PV per 28-day cycle (own orders + customers' orders), cycle anchored to the partner's
   first qualifying order; binary rate 5% at 50 PV, 10% at 100 PV; binary qualified = active + one
   personally enrolled active partner on each leg.
2. Ranks: weekly, on the last 4 weeks; own PV counts up to 100 per cycle, packs 50; customers in full;
   LTV (lesser binary leg) and STV (sponsor team with max-leg cap), required own customers; promotion
   after 12 consecutive weeks qualified; paid-as rank = qualified rank this week; title = highest
   reached. Write `m_rank_events`, update `m_people.current_rank`. Admin rank override with reason,
   audited, two-person. Legacy titles kept as titles only.
3. Streams, all weekly, in points: customer commission 20%; Fast Start 20% of pack PV to the enroller
   and Mentorship 20% of that to the enroller's enroller — **only on a newly enrolled person's first
   pack order**, never for people enrolled before `comp.cutover_date` (setting) and never on reorders;
   Team Binary (tiers, 100-point leg minimum over 4 weeks, weekly max by rank, flush over max, carry
   expires after 12 weeks); Unilevel 5 generations with rank unlocks and compression; Lifestyle Bonus
   (differential team bonus, weekly cap by rank); Leadership Match; rank awards on promotion in 3
   instalments, skipped ranks paid; Diamond pool with minimum qualifiers; stockist delivery fee.
4. The 40% rule: total payout for the week never exceeds `aggregate_cap` of the week's sales
   (sales in points = order commissionable subtotal ÷ order sales rate × … as defined in the simulator);
   trim order: Diamond pool, then binary at Director and above (`compress_order`); deferred rewards are
   carried, never cancelled.
5. Returns: a refund reverses volume everywhere and takes back pay it created from future earnings
   for 12 months (clawback ledger), no negative payouts.
6. Weekly close runs by itself (cron job) after the week ends, US Central, then waits for approval
   by a second admin before posting; posting and maturity as today.
7. Payouts: requests convert points to local money at the partner's country commission rate (frozen),
   require `payout_profile_verified()`, minimum from the country; export file per country with bank
   details; statuses emailed (`account_payout_status`).
8. Admin: per-stream and per-member commission reports, rank achievers list, rank-wise member counts,
   adjustments (credit/debit points with reason, two-person), activity reminders at 7 and 2 days
   (`account_activity_reminder`).
9. Cross-check the PHP engine against `tools/comp_plan_sim.py` on a small deterministic scenario and
   keep that check as a test.

### SUPPORT — tickets, KYC, payout profile, announcements
Member side (Business Center pages) and admin side: support tickets (open with category and
attachment, threaded replies, close, reopen; admin queue with assignment and status); KYC (upload ID
and proof of address; admin approve/reject with reason; no BVN/NIN required); payout profile (bank
account in own name, bank from a list, nominee/beneficiary) verified by admin before first payout;
partner announcements (admin writes, back office shows, read receipts).

### ADMIN-MEMBERS — members, genealogy, staff access
Member list with search and filters (rank, status, country, joined date, active), member detail
(profile, sponsor, placement, rank history, orders, earnings, KYC status, tickets), edit profile,
activate/deactivate/terminate (with reason, audited, never hard delete), change sponsor or placement
(two-person, rebuilds closure tables safely), "view as" read-only back office, printable member ID
card, admin genealogy viewer (binary and sponsor, drill down, search, per-node volume), auto-placement
in `network.php`, customer detail editing. Admin users: change role, re-send/cancel invite, re-invite
disabled email, optional per-page permissions and country scope like the original sub-admin screen.

### REPORTS-STOCK — reports, invoices, stock
Date-range reports with CSV export: sales by day/month/product/country/channel, orders, partner
sales, team volume, joining report, commission by stream, payouts, refunds, VAT, stock movements,
low stock. Orders list: search, filters, date range, pagination (no 300 cap). Printable invoice
page. Stock receiving (goods in with supplier/batch/expiry), adjustments with reason, movement
history, low-stock threshold alerts on the dashboard.

### CONTENT — website content management
Editable homepage banners, public news/announcements, FAQ, contact page and details, policy and legal
pages (privacy, terms, returns, shipping, partner disclosure, income disclosure) with version history,
company details used across the site (legal name Upward International LLC, address, support email,
phone), footer links. Replace hard-coded legal text with editable pages seeded from the current text
(fix the entity name).

### STOCKIST — the stockist programme (original franchise panel)
Stockist accounts (a Brand Partner approved as stockist, with location and country), stockist
inventory per product, stock purchase requests at member price paid by bank transfer/Paystack with
admin approval that moves company stock to the stockist, stockist panel (`/m/stockist/`) showing
stock, routed orders, handovers, sales; handover of an order to its named buyer confirmed by a code
the buyer receives (SMS/email), which records `fulfillment_stockist_id` and delivery; counter sales
from stockist stock; transfers between stockists (admin approved); damage write-off; per-stockist
reports; pickup options for checkout (interface).

### FIXES — gaps and defects
Migrations for `m_landing`, `m_reviews`, `m_claims`, `m_offers` (derive columns from the code that
uses them); fix offer types (`cross_sell`, `qty_break`) and add the missing edit form; storefront
reads approved claims only; extend legacy preservation to the tables it skips (withdraw_request,
fund_request, pins, pin_request, tickets, user_smartship, customer_smartship, franchise tables,
KYC tables) as read-only snapshots; SMS module and phone OTP (customer phone verification at
registration, one account per phone); account page profile card shown regardless of subscriptions;
reserved-order payment link email; fix any other defect found on the way and list it.

### BACKOFFICE (wave 2) — the Brand Partner Business Center
Wave 1 is merged on branch `wave1-integration`; build on it. Everything a partner saw in the original
back office (folder `dashboard/`, reference only), except e-pins, wallet-to-wallet transfers, fund
requests and share schemes, which the plan excludes. Use the wave-1 interfaces; do not re-implement them.
1. Home (`m/distributor.php`): rank card from `rank_status()` (paid-as, title, next rank with progress
   bars for LTV, STV, own customers, weeks qualified); activity card from `activity_status()` with a
   28-day countdown (days left, PV this cycle vs required, cycle dates, binary rate 5%/10%, binary
   qualified, active personally enrolled partner left/right); balances in local money and points
   (`compensation_payout_context()` for the rate) with a payout link; prompts for missing KYC
   (`kyc_status()`), payout account (`payout_profile_verified()`) and unread announcements
   (`announcements_unread_count()`); stockist panel / become-a-stockist link (`stockist_panel_stockist()`
   or `m_stockists`); referral links (`pricing_referral_link()`) with copy buttons.
2. Statements: `compensation_member_statement()` per week and stream, drill-down to the award lines
   of a week, CSV; the preserved legacy financial record stays visible.
3. Team: graphical binary tree (own downline only, a few levels, drill-down, search by member ID),
   sponsor tree, downline list (active, rank, joined date, leg) with filters and pagination, personally
   enrolled list with each one's activity, left/right team counts and volume.
4. My customers: retail customers attached to the partner (`m_customer_sponsors`) with their orders.
5. My orders: own orders with status, tracking and the invoice link (`/m/invoice.php?ref=`).
6. Enrollment with a pack: the sponsor enrolls a new partner (details, country, pack from products with
   `product_is_pack()`, placement by `network_auto_place()` or a chosen open slot in the sponsor's own
   organisation). It creates the partner (activation email through the existing claim flow) and a
   reserved first-pack order at the member price in the new partner's currency, and emails the
   payment link (`order_payment_link_email()`). The new partner must be able to pay that reserved
   order: bank transfer via the existing order page, and Paystack where available (add a page owned
   by BACKOFFICE that uses the PAYMENTS functions if the order page cannot take Paystack for a
   reserved order). Fast Start is paid by the engine when that order is paid; nothing here pays it.
7. Profile and security: name, phone, address, country, password change; links to KYC, payout account,
   support tickets and announcements.
8. Rank achievers (recent promotions, `rank_achievers()`), printable partner ID card and rank
   certificate (title rank), the live business plan rendered from `comp_rules_current()` with a link to
   the income disclosure (no earnings claims), and a calendar of the 28-day cycle and the next
   Smartship date.
9. One Business Center navigation on every business page. Wording: "Brand Partner", never "distributor".

### SMARTSHIP (wave 2) — 28-day renewals
1. `m/inc/smartship.php` + `m/cron.d/30-smartship.php`: each due subscription (28-day interval by
   default, `smartship.interval_days` setting) renews as a real order priced through
   `price_unit()` — `customer_smartship` for retail customers, `member_smartship` for Brand Partners —
   in the subscriber's country and currency, with VAT and shipping from the country. Paystack
   subscribers are charged with `paystack_pay_with_saved_authorization()` (card saved at the first
   Paystack payment, `m_payment_authorizations`); bank-transfer subscribers get a reserved order and
   the bank-transfer instructions email. Failed charges retry (day 0, +2, +4) and then pause the
   subscription with an email. A notice goes out 3 days before each renewal
   (`account_smartship_notice`) with links to skip, change or pause. Renewals never run twice for
   the same subscription and date (unique run key), and every attempt is logged.
2. `m/subscription.php`: start a Smartship from products (Brand Partners from the Business Center too),
   choose quantity and next date, payment method on file, skip next, change products/quantity/date,
   pause, resume, cancel. Keep the existing legal gate `subscriptions_enabled()`; the discount shown and
   charged comes from the PRICING settings.
3. `m/admin/subscriptions.php`: list with filters, failed-renewal queue, retry now, pause/cancel with a
   reason (audited), run log.
4. A partner's Smartship orders count toward the 50 PV activity like any own order (the engine does
   this already from paid orders).

## 6. Report back

Return: branch name and final commit hash; files added/changed; migration(s); functions provided;
tests added and their PASS counts; exact results of `ci_static.sh` and `dev_test.sh`; anything you
could not finish; changes needed in files you do not own.

## 7. The plan (Upward 40 Weekly v4) — defaults

Paid weekly from week one, in points (1 point = $1 of commission value = the country commission rate
in local money, ₦1,000 in Nigeria). Never more than 40% of sales.

* Price per bottle: $30 retail, $25 member, 25 PV. Channel discounts as in PRICING.
* Packs: Starter 50 PV (2 bottles), Standard 100 PV (4), Premium 150 PV (6). One pack per person.
  Any pack counts 50 PV toward rank; the rest pays Fast Start and binary.
* Active: 50 PV every 28 days (own + customers). 50 PV → binary 5%; 100 PV → 10%.
  Binary qualified: active + one personally enrolled active partner on the left and one on the right.
* Customer commission 20% of customers' volume. Fast Start 20% of pack PV to the enroller;
  Mentorship 20% of that to the enroller's enroller.
* Team Binary 5%/10% of the smaller team's volume; each team needs 100 points over 4 weeks;
  weekly max by rank (points): 0–1: 4.5, 2: 13.5, 3: 45, 4: 135, 5: 360, 6: 900, 7: 2,250, 8: 5,625;
  volume over the max is used up; carry-forward expires after 12 weeks.
* Unilevel on the enrollment tree: 10%, 10%, 7%, 5%, 5%; generations unlock at ranks 1, 1, 2, 3, 4.
* Lifestyle Bonus (differential team bonus): rank 2 4.5%, 3 9%, 4 13.5%, 5 18%, 6 21%, 7 22.5%, 8 24%;
  weekly cap (points) 1: 2.25, 2: 6.75, 3: 22.5, 4: 67.5, 5: 180, 6: 450, 7: 1,125, 8: 2,812.5.
* Leadership Match 10% of the unilevel of personally sponsored partners (rank 4+), 5% one more
  generation (rank 5+).
* Ranks (LTV, STV, own customers): 1 Qualified Brand Partner 20/40/—; 2 Star 60/120/—; 3 Manager
  200/400/1; 4 Director 600/1,200/1; 5 Executive 1,600/3,200/2; 6 Diamond 4,000/8,000/2;
  7 Crown Diamond 10,000/20,000/3; 8 Upward Crown Ambassador 24,000/50,000/3. Checked weekly on the
  last 4 weeks; promotion after 12 weeks in a row; own PV counts up to 100 per cycle, packs 50;
  "own customers" = customers who ordered in the last 3 cycles.
* Rank awards (points) on promotion, 3 instalments, skipped ranks paid: 2: 36, 3: 120, 4: 360, 5: 960,
  6: 2,400, 7: 6,000, 8: 15,000.
* Diamond pool 2% of worldwide volume shared by rank 6+, only once 3 or more qualify.
* 40% rule: aggregate cap 0.40 of sales (0.56 of CV at the plan's price mix — see simulator
  `aggregate_cap_all`); trim order pool, then binary at rank 4+; deferred awards carried.
* Returns reverse volume and claw back pay from future earnings for 12 months.
