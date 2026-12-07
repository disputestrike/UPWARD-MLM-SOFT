# Admin people and what each role can do

Add people in **Admin > Admin users**: enter their email and pick a role. They get an invite link (the page also shows the link, so you can
send it yourself if email is not set up yet) and set up an authenticator app the first time they sign in. You can change a role, narrow a
person to some pages only, limit them to some countries, put them on a team, sign them out everywhere, or disable them; every change is
recorded and listed in Admin > Audit log.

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

## Teams (departments and units)

A team is a named group you create in **Admin > Admin users > Teams**, for example "Shipping - Nigeria", "Inventory",
"Commission team" or "Support - United States". It has:

- a **role** (finance, fulfilment, marketing, support, stockist or viewer; a stockist team also has a warehouse scope),
- the **pages** of that role the team may open (tick nothing for all of the role's pages; a page the role does not allow is
  dropped when you save, so a team is never wider than its role),
- the **countries** it covers (tick nothing for all countries).

Put a person on a team from the list of people (the "Set team" box), or invite them straight into one. On a team, the
person gets exactly the team's role, pages and countries; their own role and access boxes are replaced by "comes from the
team". Edit the team and everyone on it changes at once. A new role ends their sessions, so they sign in again; new pages
or countries apply on their next click. Take someone off a team and they keep the same access until you change it, so
nobody gains pages by leaving a team. A team nobody is on can be archived. The admin role is never a team role: Switches
(the money switches), Admin users, Audit log and the other admin-only pages stay with admins. Every team change, and every
person put on or taken off a team, is recorded.

## Country limits

A person or a team limited to some countries sees only those countries' records, on every page that has them, in every
download and in every total:

- **Orders:** the list, the order page, the CSV, the invoice and the shipping label. Another country's order answers "Order
  not found". The order counts on the Orders page and the Dashboard count their countries only. **Enter order** offers only
  their countries, and the server refuses any other.
- **Warehouse:** their countries' orders only, and no step on another country's order.
- **Money:** Manual payments (proofs and bank-transfer holds), Payments to review, Financial actions (refunds), Finance and
  the Dashboard money figures, the 1099 report (only for a limit that includes the United States).
- **Returns:** the list, new return requests and decisions.
- **Brand Partners and pay:** Brand Partners, Genealogy, Brand Partner detail, KYC and payout accounts, Point adjustments,
  Ranks (the look-up, rank override requests and decisions, the override lists and recent promotions), Compensation (awards, balances, payout requests and payout files), Commission reports (the week-by-week streams, one week
  in detail and a partner's statement). A Brand Partner's country is their profile country, or the country of their newest
  verified payout account; a Brand Partner payout request counts in the country it is paid in.
- **Smartship:** the list, the counts and the audit, and pause, cancel and retry.
- **Reports:** every report except stock (stock is one shared stock).
- **Support tickets:** as before.

Every save checks the record's country on the server too: approving, rejecting or paying out a payout, recording a
refund, applying a payment, moving an order, deciding a return or changing a Smartship from another country is refused with
"not found", whatever the form sent.

Some things cover every country, so a country-limited person does not do them: the weekly commission run and plan
versions (calculate, approve, post, mature), the Plan editor (drafts, approving a plan version, and the plan settings:
Fast Start cutover, hold days, stockist delivery fee; the page is read-only for them), referral payouts (a referral payout request records no country),
Growth numbers (carried-over orders, visits, sign-ups and quiz answers record no country, and the cost to win a customer is one
company figure, so the page shows them nothing but a line saying so), and the company-wide email and partner-balance figures on
the Dashboard. A record with no country recorded is outside every limit.
The admin role always sees every country, even if countries are ticked for that person. Customers, Leads and Partner
earnings are admin-only pages, so they always show every country. Leads and the CRM record no country.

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
"operator", actions "signin" and "signin_failed"). **Admin > Audit log** lists them.

Two sign-ins have no authenticator code: an operator listed in the `ADMIN_OPERATORS_JSON` server variable without a `"totp_secret"`, and
the single shared password (`ADMIN_PASSWORD_HASH`). **On the live site each of them opens Admin > Admin users and nothing else**, so the
owner can invite named people; every other admin page, and every customer invoice, refuses them. Admin > Launch checklist shows "Every
admin sign-in needs an authenticator code" in red while one exists.

The single shared password is a setup login, not a role. It is accepted only while no named operator exists (none in
`ADMIN_OPERATORS_JSON`, none active in Admin > Admin users). On a development copy it opens the pages that ask for no named role, and is
refused wherever one is required: manual payments, payments to review, payment settings, KYC, support tickets, warehouse,
reconciliation, the 1099 report, stockists, email partners and announcements, and the saves on Switches, Shipping, Lab reports and the
Launch checklist stock form. Whatever it changes is recorded as "legacy-admin". Do not run the live site on it.

## Audit log

**Admin > Audit log** (admin role only) lists what the site already records about the admin:

- sign-ins and refused sign-ins, with the email, the reason and the network address,
- Admin users changes: invitations, roles, page and country access, teams (created, edited, archived), people put on or
  taken off a team, sessions ended, people disabled,
- switch, setting, price and payment-setting changes, with the old and new value, and closed payment reviews,
- Brand Partner and customer changes, and staff decisions on KYC documents, payout accounts and private files.

Filter by person (email or operator ID), area, action and dates, and download the same entries as a CSV. Values whose name
says password, secret, token, code, hash, key, tax ID or account number are shown as [hidden]; no password, authenticator
secret or sign-in link is ever in it.

The table is generated from the live route map (`php tools/admin_roles_matrix.php`):

| Page | admin | finance | fulfilment | marketing | support | stockist | viewer |
|---|---|---|---|---|---|---|---|
| Admin users (`admin-users.php`) | yes |  |  |  |  |  |  |
| Affiliates (`affiliates.php`) | yes |  |  |  |  |  |  |
| Audit (`audit.php`) | yes |  |  |  |  |  |  |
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
| Growth (`growth.php`) | yes | yes |  | yes |  |  |  |
| Label (`label.php`) | yes |  | yes |  |  | yes |  |
| Landing (`landing.php`) | yes |  |  |  |  |  |  |
| Leads (`leads.php`) | yes |  |  |  |  |  |  |
| Manual payments (`manual-payments.php`) | yes | yes |  |  |  |  |  |
| Member (`member.php`) | yes | yes |  |  | yes |  | yes |
| Offers (`offers.php`) | yes |  |  |  |  |  |  |
| Operations (`operations.php`) | yes | yes | yes |  | yes | yes | yes |
| Order entry (`order-entry.php`) | yes |  | yes |  |  |  |  |
| Orders (`orders.php`) | yes | yes | yes |  | yes | yes |  |
| Payouts (`payouts.php`) | yes | yes |  |  |  |  |  |
| Press (`press.php`) | yes |  |  | yes |  |  |  |
| Products (`products.php`) | yes |  |  |  |  |  |  |
| Promos (`promos.php`) | yes |  |  |  |  |  |  |
| Readiness (`readiness.php`) | yes | yes | yes | yes | yes | yes | yes |
| Reconciliation (`reconciliation.php`) | yes | yes |  |  |  |  |  |
| Report (`report.php`) | yes | yes | yes |  | yes | yes | yes |
| Returns (`returns.php`) | yes | yes | yes |  | yes |  |  |
| Reviews (`reviews.php`) | yes |  |  |  |  |  |  |
| Scheduled jobs (`scheduled-jobs.php`) | yes | yes |  |  |  |  |  |
| Stockist view (`stockist-view.php`) | yes | yes | yes |  |  |  |  |
| Subscriptions (`subscriptions.php`) | yes | yes |  |  | yes |  | yes |
| Warehouse (`warehouse.php`) | yes |  | yes |  |  | yes |  |
| FAQ (`content-faq.php`) | yes |  |  | yes |  |  |  |
| Homepage banners (`content-banners.php`) | yes |  |  | yes |  |  |  |
| Income disclosure (`content-income.php`) | yes | yes |  |  |  |  |  |
| Lab reports (`lab-reports.php`) | yes |  |  | yes |  |  |  |
| News (`content-news.php`) | yes |  |  | yes |  |  |  |
| Pages & policies (`content-pages.php`) | yes |  |  | yes |  |  |  |
| Campaigns (`campaigns.php`) | yes |  |  | yes |  |  |  |
| Email partners (`partner-email.php`) | yes |  |  | yes |  |  |  |
| Emails (`emails.php`) | yes |  |  | yes |  |  |  |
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
| Errors (`errors.php`) | yes |  |  |  |  |  |  |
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
