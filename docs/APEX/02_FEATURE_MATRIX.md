# 02 — FEATURE MATRIX (vs. the Phase-0 vision) — HEAD 5671f61
> **SUPERSEDED.** Current state: [`../CURRENT-SYSTEM.md`](../CURRENT-SYSTEM.md).


**LIVE** = working now, proven this run. **LIVE\*** = working code, dormant until an env key is set. **PARTIAL** = works with a named gap. **MISSING** = not built (see Gap Ledger).

## Commerce core
| Feature | Status | Evidence |
|---|---|---|
| Catalog (43 shoppable, real prices $13.80–$525) | LIVE | seeder run proof; gummies $24.95–29.95, capsules $39.95 |
| PDP (subscribe-default, qty-breaks nudge, stock badges, JSON-LD) | LIVE | m/product.php; E2E proofs |
| Cart math (S&S 20%, qty-breaks 2/3/6, promos, ambassador, free-ship $99) | LIVE | cart_compute() single source; $23.15 qty-3 proof |
| Checkout — reserve path (honest, unpaid) | LIVE | "won't be charged yet" copy proof |
| Checkout — PayPal capture (idempotent, captured-amount truth) | LIVE\* (needs PAYPAL_* keys) | m/paypal.php; idempotency lookup proof |
| Sales tax | MISSING | G-02 (owner) |
| Inventory (decrement-on-paid, low/out-of-stock, admin stock field) | LIVE | 7→5 idempotent proof |
| Orders: status flow + tracking + shipping email | LIVE | admin/orders.php |
| Refund → commission reversal | LIVE | UP-7EA1C6ED lifecycle proof |

## MLM / referral engine
| Feature | Status | Evidence |
|---|---|---|
| Attribution (?ref= link, code-as-ref, sponsor fallback) | LIVE | lib.php:12, commission_referrer |
| Commission 15% → real e-wallet + audited ledger | LIVE | wallet +$7.49 proof |
| Two-sided: friend auto-discount + banner | LIVE | FRIEND10 + header banner proof |
| Wallet on account + payout requests (m_payout_requests) | LIVE | payout.php; admin fulfils manually |
| Admin: commissions view + mark-paid, customers CRUD + wallet adjust | LIVE | +12.50/−12.50 ledger proof |
| Payout auto-send via PayPal Payouts API | MISSING | G-08 (manual fulfilment fine at launch) |

## Lifecycle email (all LIVE\* — queue holds until RESEND_API_KEY)
Welcome 3-touch (0/2/5d) · order/reserved confirmations (transactional bypass suppression — bug fixed e7a98dd) · shipping+tracking · abandoned cart (2h) · review request (5–21d) · replenishment (28–45d) · win-back (60d) · birthday (−5d, self-seeds BIRTHDAY15) · verify + resend · password reset · **admin broadcast/blast with audience picker + test-send** · unsubscribe + suppression + consent ledger.

## Growth & marketing
| Feature | Status |
|---|---|
| Promo codes + sitewide banner (admin-managed) | LIVE |
| UTM first-touch attribution → orders → channel report | LIVE |
| Quiz funnel, squeeze page, landing-page builder (+delete) | LIVE |
| SEO: sitemap, robots, OG/JSON-LD (Org + Product + gated aggregateRating) | LIVE |
| Reviews: submit → moderate → render (real-only) | LIVE |
| Review photos/UGC, SMS channel, loyalty points engine | MISSING (G-07/G-09) |

## Admin & ops
Dashboard (MLM+D2C) · **Finance** (paid vs reserved, AOV, channels, liabilities, run-rate) · products full CRUD + image upload + stock · orders · customers (edit/delete/wallet) · subscriptions (pause/resume/cancel/edit qty-interval-date) · leads (CSV export/delete/suppress) · reviews (moderate/delete) · offers & promos (full CRUD) · broadcast · landing (full CRUD) · claims · affiliates (view-only — G-12 P3).

## Self-service (customer)
Account hub · orders + printable receipt + tracking · one-tap reorder · address book · subscription self-edit · payout/cash-out · birthday capture · verify resend · password reset · unsubscribe. **All ownership-checked.**
