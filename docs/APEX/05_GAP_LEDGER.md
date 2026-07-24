# 05 — GAP LEDGER (complete; everything found in Phases 0–3)
> **SUPERSEDED.** Current blockers: [`../CURRENT-SYSTEM.md`](../CURRENT-SYSTEM.md).


Status: OPEN = not done · OWNER = only the owner can do it · DONE-THIS-RUN = closed with evidence (see 06).

## P0 — blocks taking real money safely
| ID | Gap | File/where | Fix | Effort | Status |
|---|---|---|---|---|---|
| G-00a | No PayPal live keys → cannot collect a dollar | Railway env | Set PAYPAL_CLIENT_ID/SECRET + PAYPAL_ENV=live; one real $1 test order | 30 min | **OWNER** |
| G-00b | RESEND_API_KEY absent → no email actually sends | Railway env | Set key + RESEND_FROM; verify one send | 15 min | **OWNER** |
| G-00c | ADMIN_PASS + IMPORT_KEY defaults are public | Railway env | Set strong values | 5 min | **OWNER** |
| G-00d | Production DB still has $6 prices/junk until seeder runs | Railway | Open /m/seed-products.php?key=NEW_IMPORT_KEY once | 2 min | **OWNER** |
| G-01 | Exposed keys need rotation (Google key in git history via dashboard/extras-contact.php; Razorpay in local files/zips) | Google Cloud / Razorpay consoles | Rotate; old values die | 20 min | **OWNER** |

## P1 — needed shortly after real traffic
| ID | Gap | Fix | Effort | Status |
|---|---|---|---|---|
| G-02 | Sales tax | **ENGINE BUILT** (tax_rate_for + cart_compute($state) + m_orders.tax/tax_state + checkout/PayPal/thankyou/order/email/finance surfaces; dormant-safe, unit-tested). Owner sets TAX_STATE + TAX_RATE to activate | env only | **DONE-THIS-RUN (owner flips switch)** |
| G-04 | PayPal webhook | **BUILT**: m/paypal-webhook.php — signature-verified (verify-webhook-signature API), idempotent settle, recovers browser-death captures as paid orders; dormant until PAYPAL_WEBHOOK_ID | env only | **DONE-THIS-RUN (owner registers webhook)** |
| G-05 | Automated tests + CI | **BUILT**: tests/unit_test.php (11 money-math assertions, ALL PASS), tests/smoke.sh (17 checks, ALL PASS), .github/workflows/ci.yml (php-7.4 lint sweep + unit on every push/PR) | — | **DONE-THIS-RUN** |
| G-06 | Load test / p95 | **MEASURED** (ab in-container): homepage 300req c=10 → 0 errors, p95 1.97s; PDP 200req c=10 → p95 0.91s ("failures" = benign Length variance from rand() related-products). First fix at scale: opcache verify + product() cache. Re-run on Railway before ad spend | — | **DONE-THIS-RUN** |

## P2 — growth & hardening
| ID | Gap | Status |
|---|---|---|
| G-06b | Error tracking | **DONE-THIS-RUN**: fatal-error shutdown handler → m_errors + "Fatal errors (7d)" finance tile |
| G-07 | Real loyalty/points ledger (earn on paid orders, redeem as credit) — copy already honest without it | OPEN (Roadmap #2) |
| G-08 | Payout fulfilment | **Admin fulfilment DONE-THIS-RUN** (admin/payouts.php: mark-paid debits wallet + Payout ledger row, double-pay guarded, reject releases hold). Auto-send via PayPal Payouts API still OPEN |
| G-09 | Review photo upload (UGC) + SMS channel (Twilio, channel='sms' consent exists) | OPEN |
| G-14 | Social-proof toasts wired to REAL m_orders (engine exists, off) | OPEN |
| G-16 | Supplement Facts panel — needs real label data from owner first (build after data exists; empty panel = vaporware) | **OWNER data, then build** |

## P3 — polish & debt
| ID | Gap |
|---|---|
| G-10 | ~~/health.php?deep=1 env-presence report~~ **DONE-THIS-RUN** (✓/✗ per key + launch warnings + app/db ping) |
| G-11 | ~~create_order transaction~~ **DONE-THIS-RUN** (atomic header+items, DDL moved out); converting the 24 escaped-SQL admin writes to prepared statements still open |
| G-12 | Affiliates admin edit (view-only today; distributor edits via legacy dashboard) |
| G-13 | Quarantine/remove legacy dashboard/ from the deploy image (1,698 files; distributor portal decision needed) |
| G-15 | ~~Orders CSV export~~ **DONE-THIS-RUN** (admin/orders.php?export=csv incl. tax + UTM columns) |
| G-17 | Se-Rene mojibake + product_brand backfill in the BUNDLED DUMP (runtime seeder already fixes live DBs) |
| G-18 | Legacy distributor dashboard timeout page (pre-existing; separate task task_961462a3) |
