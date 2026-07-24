# 06 — CHANGE LOG (Phase 4 executions, this Apex run + the audit run feeding it)
> **HISTORICAL SNAPSHOT.** Git, CI, and Railway deployment records are the
> current evidence.


Format: [item] — [files] — [proof] — [result]. All commits on `main`, deployed to Railway.

## Audit-fix wave (commits 77fde54 → 079a219, earlier this engagement)
Quantity-break discounts · replenishment reminders · rate limiting · address book · UTM attribution → orders + admin channels · marketing consent ledger · review-request email · promos + banner + admin · birthday capture/email · 3-touch welcome series — each with its own E2E proof at commit time.

## Go-live P0 wave (63d7023, 61c6a4e, 262ce9f, 2673b03, e7a98dd)
| Item | Files | Proof | Result |
|---|---|---|---|
| Honest reserve path + PII gate | checkout/thankyou/inc/orders | K2-2/K2-3 (07) | unpaid orders say so; strangers blocked |
| CTA contrast + palette repair | theme.css, lib.php | served-CSS grep | dark AA-safe buy button everywhere |
| Fabricated social proof removed | index.php, reviews.php | homepage grep = 0 fakes | real reviews or honest trust band |
| sku column + real prices + catalog hygiene | seed-products, admin/products, storefront queries | seeder output; DB price table | 11 DTC SKUs $24.95–39.95; junk hidden/purged |
| Product image upload | admin/products.php | (UI form; upload path validated by finfo) | admin attaches photos |
| Email blast + leads export/suppress + offers/reviews/customers CRUD | admin/* | E2E admin session tests | full back-office control |
| Transactional emails bypass marketing suppression | inc/mailer.php | opt-out checkout still got order email | receipts always send |

## Money-integrity wave (4cd4c1e, 3d001ba)
| Item | Files | Proof | Result |
|---|---|---|---|
| commission_reverse + admin wiring | inc/commission.php, admin/orders.php | full lifecycle: +$7.49 then −$7.49 + ledger row; idempotent both ways | ToS promise now real |
| PayPal idempotent capture + captured-amount truth | inc/orders.php, paypal.php | duplicate-capture lookup returns existing order | no double orders; totals = money moved |
| Finance dashboard | admin/finance.php, admin/inc.php | authenticated render, all sections | money picture in one place |
| Inventory engine | inc/orders.php, paypal.php, admin/orders.php, product.php, admin/products.php | 7→5 exactly once; PDP badges at 5 and 0 | stock truth end-to-end |

## Completeness wave (5671f61) + Apex wave (this commit)
| Item | Files | Proof | Result |
|---|---|---|---|
| Subscription self-edit (qty/cadence/date) | subscription.php | HTTP edit 1×/30d → 3×/60d + date | "skip, swap, cancel" promise kept |
| Verification resend + status | account.php | verify email queued on resend | verify.php promise kept |
| Admin wallet adjust (audited) | admin/customers.php | +12.50 ledger row, −12.50 to zero | support ops without SQL |
| Landing delete | admin/landing.php | create → delete → 0 rows | full CRUD |
| .env.example (all 20 vars, shape only) | .env.example | file exists; no values | Phase-4 standing law met |
| APEX docs pack 00–09 | docs/APEX/* | this pack | protocol deliverables complete |
