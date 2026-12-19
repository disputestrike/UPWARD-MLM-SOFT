# Old software vs new: feature parity

What the original Upward software (legacy `cmsadmin/` admin, `dashboard/` partner back office,
`franchisepanel/` stockist panel) could do, and where each capability lives now. Status:
**Done** = built and tested on branch `wave1-integration`; **Replaced** = the new plan or system does it differently on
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
| Master accounts report (one person, several IDs) | Reports > IDs by owner: each email holding more than one member ID, with the IDs linked to their records; Reports > Old master accounts: the original software's own grouping, read from the preserved import (a group shows only when its master is a preserved ID the operator may see). If the import holds no master links (a reviewer found none in the rehearsal imports), Old master accounts is empty and IDs by owner is the working list. CSV, operator roles and country limits as the other reports | Done |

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
| Edit order address (shipping / billing) | Order detail: correct the delivery address until the order ships or a stockist hands it over, checked as checkout checks it, in the order's country, with a reason; old and new go to the audit log. An order keeps one address, so there is no separate billing address. The delivery price and tax are not worked out again: a new state in a dearer zone keeps the price paid, and `tax_state` stays as charged | Done (open point for the owner: reprice on a state change?) |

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
| Change delivering stockist | Order detail: move a pickup order to another active stockist in the order's country before handover, with a reason, audited. The stockist is chosen at checkout (`fulfillment_location`) and stock leaves its shelf only at handover (`stockist_handover_confirm`), so nothing but the routing moves. A pickup code already sent is deleted, so the new stockist can send their own. The order shows who it is collected from and who handed it over. Nothing tells the buyer of the new stockist; staff are asked to | Done (open point for the owner: email the buyer?) |
| Counter sales, damage products, transfers | Counter sales, damage write-off, admin-approved transfers between stockists | Done |
| Franchise wallet, fund requests | Not carried over | Excluded (plan) |
| Franchise reports | Per-stockist reports with CSV | Done |

## Brand Partner back office (old dashboard)
| Old | New | Status |
|---|---|---|
| Dashboard, rank check, designation achievers | Business Center home: rank progress, 28-day activity countdown, balances in local money | Done |
| Binary tree, direct member tree, downline / direct reports | Team: graphical tree, downline list, personally enrolled list | Done |
| Income reports per stream, e-wallet history | Statements by week and stream, CSV | Done |
| Invoices, order history | My orders with invoices | Done |
| Enrol new member with package | Enrolment with a pack, reserved first-pack order and payment link | Done |
| Profile, password, KYC status | Profile and security; KYC and payout account pages | Done |
| ID card, certificate, business plan, calendar | Printable ID card and rank certificate, live business plan, 28-day calendar | Done |
| Tickets, compose/inbox | Support tickets, announcements | Done |
| Withdrawal | Payout request in local currency | Done |
| Smartship billing, create/edit smartship | Smartship: 28-day renewals, skip/change/pause, saved card (own account only) or bank transfer, retries then pause, notices 3 days before, admin queue | Done |
| E-pins, fund transfers, shares, coins | Not in the new plan | Excluded (plan) |
| Prospects (franchise panel) | Admin CRM (`crm.php`) covers it; no separate stockist prospects list | Replaced (owner decision 2026-12-18) |

## Customer account (old customer panel)
| Old | New | Status |
|---|---|---|
| Customer wallet | My account shows an old customer-wallet balance as the original software recorded it, held for review, nothing to do; nothing is shown when there is none | Done (owner decision 2026-12-18) |

## Owner decisions, 2026-12-18
| Old | New | Status |
|---|---|---|
| Autoship Deduction (a % taken from weekly payouts) | No deduction: weekly payouts are paid in full | Excluded (owner decision 2026-12-18) |
| Hand-editing volume (add BV to a leg, power leg, add or delete carry) and its carry-change log | Not offered. Corrections go through point adjustments (`adjustments.php`), approved by a second admin, because hand-edited volume cannot be recounted independently. With no hand edits there is no carry-change log | Excluded (owner decision 2026-12-18) |
| Master franchise / stock point tier for stockists | One stockist level | Excluded (owner decision 2026-12-18) |
| Enrolment fee | No fee: people join by buying a pack | Excluded (owner decision 2026-12-18) |
| Stockist prospects list | Admin CRM covers it | Replaced (owner decision 2026-12-18) |
| Old wallet balances | Preserved and held for review: partners see them in Statements, customers on My account | Done (owner decision 2026-12-18) |
