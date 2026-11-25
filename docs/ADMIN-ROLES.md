# Admin people and what each role can do

Add people in **Admin > Admin users**: enter their email and pick a role. They get an invite link (the page also shows the link, so you can
send it yourself if email is not set up yet) and set up an authenticator app the first time they sign in. You can change a role, narrow a
person to some pages only, limit them to some countries, sign them out everywhere, or disable them; every change is recorded.

| Role | Meant for |
|---|---|
| admin | You. Everything, including Switches, Admin users and Site settings. |
| finance | Payments, payouts, commissions, prices, countries, shipping, stock purchases, reports. |
| fulfilment | Orders, order entry, warehouse, stock, returns, shipping, stockists. |
| marketing | Email partners, lab reports, content (FAQ, news, banners, pages), leads, challenges. |
| support | Orders, returns, tickets, brand partner lookup, challenges. |
| stockist | An outside depot partner. The orders routed to their own depot only (the list, the CSV, the order page and the invoice), the Warehouse steps for that depot, and a view of stock and its movements. They cannot record goods in or change the stock the website sells from. |
| viewer | Read-only dashboards, Brand Partner lookup on screen, and the reports of totals. No report or download that lists people by name or email. |

A person can be narrowed below their role (page by page, or to some countries) but never given pages outside it; for a wider job give the
role that fits, or the admin role. The money switches (commissions, payouts) and Admin users are admin only.

**Inside a page, a "yes" in the table can be narrower than the page:**

- **stockist, Orders:** only orders whose depot matches the "warehouse scope" set for that person in Admin > Admin users. Another depot's
  order, or one not routed to a depot yet, answers "Order not found", and its invoice does not open. A stockist sign-in with no warehouse
  scope opens no orders at all.
- **stockist, Stock:** the stock table and movement history, without the "Goods in" and "Adjustment" forms. Goods in belongs to the
  fulfilment and admin roles, adjustments to admin and finance.
- **viewer, Reports:** sales by day, month, product, country and price channel, team volume, commission by stream, payouts, refunds,
  VAT, stock movements and low stock. The Orders list, the Joining report and Brand Partner sales are refused, on screen and as CSV.
- **viewer, Commission reports:** the weekly download carries member IDs without names.

## Signing in

Everyone invited in Admin > Admin users signs in with their email, their password and a six-digit code from an authenticator app. A code
works once. Wrong attempts are counted, never correct ones: 5 from one network address, or 8 for one email from that address, in 15
minutes, then that address waits; a correct password with a valid code still signs in during the wait. Sign-ins and refused attempts are
recorded in the audit trail with the email, the reason and the network address (database table `m_member_audit`, subject type
"operator", actions "signin" and "signin_failed"). No admin page lists them yet.

Two sign-ins have no authenticator code: an operator listed in the `ADMIN_OPERATORS_JSON` server variable without a `"totp_secret"`, and
the single shared password (`ADMIN_PASSWORD_HASH`). **On the live site each of them opens Admin > Admin users and nothing else**, so the
owner can invite named people; every other admin page, and every customer invoice, refuses them. Admin > Launch checklist shows "Every
admin sign-in needs an authenticator code" in red while one exists.

The single shared password is a setup login, not a role. It is accepted only while no named operator exists (none in
`ADMIN_OPERATORS_JSON`, none active in Admin > Admin users). On a development copy it opens the pages that ask for no named role, and is
refused wherever one is required: manual payments, payments to review, payment settings, KYC, support tickets, warehouse,
reconciliation, the 1099 report, stockists, email partners and announcements, and the saves on Switches, Shipping, Lab reports and the
Launch checklist stock form. Whatever it changes is recorded as "legacy-admin". Do not run the live site on it.

The table is generated from the live route map (`php tools/admin_roles_matrix.php`):

| Page | admin | finance | fulfilment | marketing | support | stockist | viewer |
|---|---|---|---|---|---|---|---|
| Admin users (`admin-users.php`) | yes |  |  |  |  |  |  |
| Affiliates (`affiliates.php`) | yes |  |  |  |  |  |  |
| Broadcast (`broadcast.php`) | yes |  |  |  |  |  |  |
| Challenges (`challenges.php`) | yes |  |  | yes | yes |  |  |
| Claims (`claims.php`) | yes |  |  |  |  |  |  |
| Commission (`commission.php`) | yes |  |  |  |  |  |  |
| Compensation (`compensation.php`) | yes | yes |  |  |  |  |  |
| Crm (`crm.php`) | yes |  |  | yes |  |  |  |
| Customers (`customers.php`) | yes |  |  |  |  |  |  |
| Dashboard (`dashboard.php`) | yes | yes | yes | yes | yes | yes | yes |
| Distributor entry (`distributor-entry.php`) | yes |  |  |  |  |  |  |
| Finance (`finance.php`) | yes | yes |  |  |  |  |  |
| Financial actions (`financial-actions.php`) | yes | yes |  |  |  |  |  |
| Landing (`landing.php`) | yes |  |  |  |  |  |  |
| Leads (`leads.php`) | yes |  |  |  |  |  |  |
| Manual payments (`manual-payments.php`) | yes | yes |  |  |  |  |  |
| Member (`member.php`) | yes | yes |  |  | yes |  | yes |
| Offers (`offers.php`) | yes |  |  |  |  |  |  |
| Operations (`operations.php`) | yes | yes | yes |  | yes | yes | yes |
| Order entry (`order-entry.php`) | yes |  | yes |  |  |  |  |
| Orders (`orders.php`) | yes | yes | yes |  | yes | yes |  |
| Payouts (`payouts.php`) | yes | yes |  |  |  |  |  |
| Products (`products.php`) | yes |  |  |  |  |  |  |
| Promos (`promos.php`) | yes |  |  |  |  |  |  |
| Readiness (`readiness.php`) | yes | yes | yes | yes | yes | yes | yes |
| Reconciliation (`reconciliation.php`) | yes | yes |  |  |  |  |  |
| Report (`report.php`) | yes | yes | yes |  | yes | yes | yes |
| Returns (`returns.php`) | yes | yes | yes |  | yes |  |  |
| Reviews (`reviews.php`) | yes |  |  |  |  |  |  |
| Stockist view (`stockist-view.php`) | yes | yes | yes |  |  |  |  |
| Subscriptions (`subscriptions.php`) | yes | yes |  |  | yes |  | yes |
| Warehouse (`warehouse.php`) | yes |  | yes |  |  | yes |  |
| FAQ (`content-faq.php`) | yes |  |  | yes |  |  |  |
| Homepage banners (`content-banners.php`) | yes |  |  | yes |  |  |  |
| Income disclosure (`content-income.php`) | yes | yes |  |  |  |  |  |
| Lab reports (`lab-reports.php`) | yes |  |  | yes |  |  |  |
| News (`content-news.php`) | yes |  |  | yes |  |  |  |
| Pages & policies (`content-pages.php`) | yes |  |  | yes |  |  |  |
| Email partners (`partner-email.php`) | yes |  |  | yes |  |  |  |
| Partner announcements (`announcements.php`) | yes |  |  | yes |  |  |  |
| 1099 report (`tax-1099.php`) | yes | yes |  |  |  |  |  |
| Countries & rates (`countries.php`) | yes | yes |  |  |  |  |  |
| Payment settings (`payment-settings.php`) | yes | yes |  |  |  |  |  |
| Payments to review (`payment-review.php`) | yes | yes |  |  |  |  |  |
| Plan editor (`plan-editor.php`) | yes | yes |  |  |  |  |  |
| Point adjustments (`adjustments.php`) | yes | yes |  |  |  |  |  |
| Pricing (`pricing.php`) | yes | yes |  |  |  |  |  |
| Ranks (`ranks.php`) | yes | yes |  |  |  |  |  |
| Shipping (`shipping.php`) | yes | yes | yes |  |  |  |  |
| Stock (`stock.php`) | yes | yes | yes |  |  | yes |  |
| Launch checklist (`launch.php`) | yes | yes | yes |  |  |  |  |
| Switches (`switches.php`) | yes |  |  |  |  |  |  |
| Brand Partners (`members.php`) | yes | yes |  |  | yes |  | yes |
| Genealogy (`genealogy.php`) | yes | yes |  |  | yes |  | yes |
| KYC & payout accounts (`kyc.php`) | yes | yes |  |  |  |  |  |
| Support tickets (`tickets.php`) | yes |  |  |  | yes |  |  |
| Commission reports (`commission-reports.php`) | yes | yes |  |  |  |  | yes |
| Reports (`reports.php`) | yes | yes | yes |  | yes | yes | yes |
| Site settings (`site-settings.php`) | yes |  |  |  |  |  |  |
| Stock purchases (`stockist-purchases.php`) | yes | yes | yes |  |  |  |  |
| Stock transfers (`stockist-transfers.php`) | yes |  | yes |  |  |  |  |
| Stockists (`stockists.php`) | yes | yes | yes |  |  |  |  |
