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
| stockist | A stockist's own warehouse view. |
| viewer | Read-only dashboards and reports. |

A person can be narrowed below their role (page by page, or to some countries) but never given pages outside it; for a wider job give the
role that fits, or the admin role. The money switches (commissions, payouts) and Admin users are admin only.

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
