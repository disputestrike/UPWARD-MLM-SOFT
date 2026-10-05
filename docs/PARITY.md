# Old software vs new: feature parity

What the original Upward software (legacy `cmsadmin/` admin, `dashboard/` partner back office,
`franchisepanel/` stockist panel) could do, and where each capability lives now. Status:
**Done** = built and tested on branch `wave1-integration`; **Wave 2** = being built
(`wave2-backoffice`, `wave2-smartship`); **Replaced** = the new plan or system does it differently on
purpose; **Excluded** = deliberately not carried over (reason given).

## Admin: members and network
| Old | New | Status |
|---|---|---|
| Member list, search, paid/free/active/inactive lists, member report | Admin > Brand Partners (`m/admin/members.php`): filters for rank, status, country, joined, active; CSV | Done |
| Edit member profile, change status, block | Member detail (`member.php`): edit, active/inactive; nothing is ever deleted | Done |
| Delete member | Not offered: members are deactivated, never deleted (audit and commission history) | Replaced |
| Add member / registration, auto placement | Add Brand Partner (`distributor-entry.php`) with auto placement (`network_auto_place`) and activation email | Done |
| Binary tree, direct member tree, downline / direct sponsor reports | Genealogy (`genealogy.php`): binary and sponsor views, drill-down, search; left/right counts and volume | Done |
| Change sponsor / placement | Two-person move requests (sponsor, placement, termination), tree verified before commit | Done |
| Jump to member / customer office | View-as (`view-as.php`), read-only, every opening audited | Done |
| ID card download | Printable ID card (`id-card.php`) | Done |
| Sub-admins, password change | Admin users: invite, roles, per-page permissions, country scope, re-invite, last-admin protection | Done |
| Password tracker (viewing members' passwords) | Not carried over: passwords are hashed and never viewable | Excluded (security) |
| Rank management, rank-wise users, rank achievers | Ranks (`ranks.php`): achievers list, counts by rank, two-person rank override with reason | Done |

## Admin: orders, products, stock
| Old | New | Status |
|---|---|---|
| E-shop orders by status (new, processed, delivered, cancelled, failed, self-pickup), guest / customer / preferred orders | Orders (`orders.php`): search, filters (status, payment, country, channel, dates), pagination, detail, status updates with tracking; warehouse pick/pack/ship/deliver | Done |
| Invoices (member, guest, customer, smartship) | Printable invoice (`/m/invoice.php`) for the buyer, the partner who bought, or admin | Done |
| Order exports | Orders CSV with the same filters; reports CSV | Done |
| Add/edit product, categories, packages | Products (`products.php`): member price, pack flag and pack PV, product type, four photos, publication approval | Done |
| Colours, sizes, brands, attributes, sub-sub-categories | Not needed for the six-capsule catalogue | Excluded (catalogue) |
| Stock lists, stock added, quantity history, edit stock | Stock (`stock.php`): goods in with supplier/batch/expiry, adjustments with reason, full movement log incl. every sale and refund restock, low-stock alerts | Done |
| Purchase invoices (supplier) | Goods-in receipts | Done |
| Country price, manage country | Countries & rates (`countries.php`): sales rate, commission rate, payout minimum, VAT, shipping, rate history | Done |
| Discount codes | Promos (`promos.php`) | Done |
| Shipping types | Country flat shipping and free-shipping threshold | Replaced |
| Payment modes, PayPal manage | Payment settings (`payment-settings.php`): Paystack, PayPal, bank transfer, earnings; bank accounts per country with two-person approval | Done |
| Approve payment / payment proofs | Manual payments and bank-transfer proofs, two-person verify then apply | Done |
| Phone/office order entry | Enter order (`order-entry.php`): member price for a Brand Partner's ID, retail otherwise, in the chosen country's currency | Done |

## Admin: commissions and payouts
| Old | New | Status |
|---|---|---|
| Weekly / monthly closing (open, close, pending, excel) | Weekly close runs automatically each Monday (US Central) for the finished week; a second admin approves; posting; maturity | Done |
| Binary rate, BV rate | Plan editor: every percentage, cap, tier, rank requirement and award, versioned, future-dated, second-admin approval | Done |
| Income reports per stream (binary, matching, leadership, sponsor, fast start, mentorship, lifestyle, unilevel, retail, rank, ...) | Commission reports (`commission-reports.php`): every stream by week, one week in detail, any partner's statement, CSV | Done |
| Old plan streams (car/house/property fund, loyalty, royalty, holiday voucher, out-performers, profit share, repurchase matching, CTO) | Upward 40 Weekly plan streams: customer commission, Fast Start, Mentorship, Team Binary, Unilevel, Lifestyle, Leadership Match, Diamond pool, rank awards, stockist delivery fee | Replaced (plan) |
| Carry forward, BV/PV history | Binary carry with 12-week buckets per week; team volume report | Done |
| Withdrawal requests (open, close, import) | Payout requests in local currency to a verified bank account; finance approves, a second operator records payment; payout CSV per batch with bank details | Done |
| Award / reward management | Rank awards in 3 instalments, deferred (never cancelled) under the 40% rule | Done |
| Manual credit/debit | Point adjustments (`adjustments.php`), two-person, debits recovered from future pay | Done |
| TDS / GST reports | VAT report by country (TDS/GST were Indian taxes) | Replaced |
| E-wallet management, preferred / franchise wallets | Commission balances (held / available / reserved) with full ledger | Done |
| E-pins, fund requests, wallet-to-wallet transfers, share schemes | Not in the new plan | Excluded (plan) |

## Admin: KYC, support, content, communication
| Old | New | Status |
|---|---|---|
| KYC: ID, PAN, address, bank, signature, agreement proofs; pending/approved/complete lists; reset KYC | KYC (`kyc.php`) and payout-account verification (two-person) | Done |
| Tickets (open, close, respond, delete) | Tickets (`tickets.php`) with categories and replies | Done |
| Official announcements | Announcements with unread counts in the Business Center | Done |
| CMS, footer, news, FAQ, contact us | Content pages with version history, FAQ, news, banners, company details, footer links (`content-*.php`, `site-settings.php`) | Done |
| Gallery, videos, core team, directors, clients, services, slider, logo, popup, menu editor | The redesigned brand site; homepage banners are editable | Replaced (site design) |
| Send email, email templates | Broadcast (`broadcast.php`) and transactional emails in code | Done |
| OTP details | SMS log (`m_sms_log`, codes never stored in clear) | Done |
| Import CSV (bulk members) | Legacy preservation import of the old database (read-only snapshots, reconciled) | Replaced |

## Stockists (old franchise panel / POC / PUC)
| Old | New | Status |
|---|---|---|
| Franchise requests, approval | Stockists (`stockists.php`): apply, approve, suspend, close | Done |
| Franchise stock, requested products, stock orders | Stock purchase requests at member price in local currency, paid by bank transfer or Paystack, admin fulfils from company stock | Done |
| Franchise orders, deliveries | Orders routed to a stockist for pickup; handover confirmed by a code sent to the buyer; delivery fee paid to the stockist weekly | Done |
| Counter sales, damage products, transfers | Counter sales, damage write-off, admin-approved transfers between stockists | Done |
| Franchise wallet, fund requests | Not carried over | Excluded (plan) |
| Franchise reports | Per-stockist reports with CSV | Done |

## Brand Partner back office (old dashboard)
| Old | New | Status |
|---|---|---|
| Dashboard, rank check, designation achievers | Business Center home: rank progress, 28-day activity countdown, balances in local money | Wave 2 |
| Binary tree, direct member tree, downline / direct reports | Team: graphical tree, downline list, personally enrolled list | Wave 2 |
| Income reports per stream, e-wallet history | Statements by week and stream, CSV | Wave 2 |
| Invoices, order history | My orders with invoices | Wave 2 |
| Enrol new member with package | Enrolment with a pack, reserved first-pack order and payment link | Wave 2 |
| Profile, password, KYC status | Profile and security; KYC and payout account pages | KYC/payout Done; profile Wave 2 |
| ID card, certificate, business plan, calendar | Printable ID card and rank certificate, live business plan, 28-day calendar | Wave 2 |
| Tickets, compose/inbox | Support tickets, announcements | Done |
| Withdrawal | Payout request in local currency | Done |
| Smartship billing, create/edit smartship | Smartship: 28-day renewals, skip/change/pause, saved card (own account only) or bank transfer, retries then pause, notices 3 days before, admin queue | Done |
| E-pins, fund transfers, shares, coins | Not in the new plan | Excluded (plan) |
| Prospects (franchise panel) | Not built; admin CRM exists | Open question for the owner |
