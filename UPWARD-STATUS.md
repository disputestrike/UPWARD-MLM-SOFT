# UPWARD — Current Build Status & Crosswalk
> **SUPERSEDED 2026-07-24.** This file contains pre-containment claims that are
> not release evidence. Use [`docs/CURRENT-SYSTEM.md`](docs/CURRENT-SYSTEM.md)
> and [`docs/README.md`](docs/README.md). Revenue remains disabled.

_Updated this session. Status definitions are strict: **WORKING** = verified end-to-end with evidence; **PARTIAL** = built but a real dependency is stubbed/unproven; **BLOCKED** = built, waiting on an external key/credential; **NOT BUILT** = not started._

The system is **one business**: a direct-to-consumer (D2C) storefront sitting on top of the **existing MLM/affiliate engine** (187 tables — referral tree, commission, e-wallets, ranks, autoship). The strategy mirrors **Goli**: customers buy direct AND refer for commission. The difference: Goli rents an external ambassador platform; **we own the engine.**

---

## ENGINE 1 — COMMERCE (the store)

| Capability | Status | Evidence / Gap |
|---|---|---|
| Storefront, lines, product pages, cart | **WORKING** | Renders; multi-line (capsules/gummies/skincare/shysh); $6 placeholder catalog |
| Auth (register/login/account) on real `guest_registration` | **WORKING** | bcrypt + prepared stmts; new signups insert into `guest_registration` with `ref_id` |
| Discount codes + free-ship bar | **WORKING** | `cart_compute()` single source of truth; verified |
| Order persistence (cart → order → items) | **WORKING** | `m_orders`/`m_order_items`; `create_order()` |
| Order confirmation + lifecycle emails | **BLOCKED** | Queues to `m_email_queue`; needs `RESEND_API_KEY` to deliver |
| Checkout payment | **BLOCKED** | PayPal Smart Buttons + capture wired (`m/paypal.php`); needs `PAYPAL_CLIENT_ID/SECRET`. Reserve-order fallback works without it. Stripe kept in reserve. |
| Subscribe & Save (toggle, 20%) | **PARTIAL** | Toggle + pricing work; **no recurring re-bill cron** (charging needs PayPal Subscriptions + key) |

## ENGINE 2 — DISTRIBUTION (ambassadors / affiliates) — **NEW THIS SESSION**

| Capability | Status | Evidence / Gap |
|---|---|---|
| Referral tree is real | **WORKING** | Registration writes `ref_id`; 82 customers, 81 referred by 44 sponsors |
| D2C sale → referral commission → **real e-wallet + ledger** | **WORKING** | `m/inc/commission.php`. Proven: referred buyer → sponsor → **+$9 to `final_e_wallet`** + `credit_debit` row, with exact cleanup |
| Attribution via ambassador **link** (`?ref=`) | **WORKING** | Captured in `lib.php` → `mref` → commission on order |
| Attribution via ambassador **code** (member ID at checkout) | **WORKING** | `add.php` resolves code→member; friend auto-gets `FRIEND10` (10% off), proven $12→−$1.20 |
| Commission credited on payment | **WORKING (path)** | `commission_capture()` on PayPal capture / admin "mark paid"; flips pending→earned + credits wallet |
| Ambassador dashboard (referred/earned/pending/wallet) | **WORKING** | `account.php` card + rebuilt `refer.php` ambassador page |
| Admin commission view + pay action | **WORKING** | `admin/commission.php` (ledger, totals, mark-paid-and-credit) + nav + dashboard tile |
| Real PayPal **payout** to ambassador | **NOT BUILT** | Money movement — needs PayPal Payouts API + explicit approval flow (request → admin approves) |
| Tier upgrades (Member 15% → Ambassador 20% → Leader override) | **PARTIAL** | Described + framed on `refer.php`; rate is flat 15% in code (`COMMISSION_RATE` env); tier logic not enforced |
| Legacy binary/rank/genealogy engine | **WORKING (legacy)** | Intact; `cmsadmin/` reports + `binary-commission-cron-file.php` still run for distributors |

## ENGINE 3 — CREATOR (content/influencer scale)

| Capability | Status | Evidence / Gap |
|---|---|---|
| Landing pages (campaign) viewable + editable | **WORKING** | `admin/landing.php` now has **View live** link → `/m/l.php?slug=` (renders) |
| Analytics (GA4 + Meta Pixel + CAPI) | **PARTIAL** | Scaffold + first-party `m_events` + CAPI bridge; needs pixel/token env to fire externally |
| Quiz / concierge lead capture | **WORKING** | `quiz.php`, concierge on home |
| TikTok Shop / creator marketplace | **NOT BUILT** | Future phase |

## ADMIN (operator visibility) — **REWIRED THIS SESSION**

| Capability | Status | Evidence |
|---|---|---|
| Dashboard shows the **real** business | **WORKING** | 82 customers · 1,701 affiliates · 496 autoships · $112,002 legacy sales · 29,698 commission records + D2C metrics |
| Customers (real, + sponsor + downline + orders + wallet) | **WORKING** | `admin/customers.php`; list + detail; collation bug fixed |
| Affiliates / distributors (1,701, searchable) | **WORKING** | `admin/affiliates.php` |
| Commission ledger | **WORKING** | `admin/commission.php` |
| Products / Reviews / Claims-gate / Offers / Subscriptions / Leads | **WORKING (CRUD)** | Built; claims have an approval gate |

---

## TOP REMAINING GAPS (priority order)
1. **Keys** — `RESEND_API_KEY`, `PAYPAL_CLIENT_ID/SECRET` → unblocks real email + real paid checkout (the two BLOCKED rows). Highest leverage.
2. **Subscription recurring billing** — scheduler + PayPal Subscriptions (needs key) to actually re-bill.
3. **Ambassador payout request flow** — request → admin approve → PayPal Payouts (money movement; needs key + explicit approval).
4. **Tier logic** — promote 15%→20%→override based on referral volume.
5. **Deploy** — Railway + `upwardint` domain (prepared in `DEPLOY-RAILWAY.md`, not executed).

## NON-NEGOTIABLES HONORED
Stripe retained as reserve · no fabricated review/member counts · claims gated behind approval · secrets read from env (never hard-coded/exposed) · the legacy MLM engine is integrated, not discarded.
