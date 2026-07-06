# 05 — GAP LEDGER (complete; everything found in Phases 0–3)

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
| G-02 | No sales tax collected | Owner decision: home-state table now, TaxJar at scale; add tax field to cart_compute + m_orders + PayPal breakdown | 0.5–2 d | **OWNER decision, then build** |
| G-04 | No PayPal webhook — browser death between capture and redirect loses the receipt UX (order itself is idempotent-safe) | PAYMENT.CAPTURE.COMPLETED endpoint, signature-verified, calls same create/lookup path | 0.5 d | OPEN |
| G-05 | Zero automated tests | Start: smoke script (curl matrix) + cart_compute unit tests in CI | 1 d | OPEN |
| G-06 | No load test / p95 budget | k6 or ab at 10× day-one (est. 50 rps browse, 5 rps checkout) vs localhost; index gaps → fix | 0.5 d | OPEN |

## P2 — growth & hardening
| ID | Gap | Status |
|---|---|---|
| G-06b | Error tracking (Sentry/log table + alert) | OPEN |
| G-07 | Real loyalty/points ledger (earn on paid orders, redeem as credit) — copy already honest without it | OPEN (Roadmap #2) |
| G-08 | Payout auto-fulfilment via PayPal Payouts API (manual admin fulfilment works now) | OPEN |
| G-09 | Review photo upload (UGC) + SMS channel (Twilio, channel='sms' consent exists) | OPEN |
| G-14 | Social-proof toasts wired to REAL m_orders (engine exists, off) | OPEN |
| G-16 | Supplement Facts panel — needs real label data from owner first (build after data exists; empty panel = vaporware) | **OWNER data, then build** |

## P3 — polish & debt
| ID | Gap |
|---|---|
| G-10 | /health.php?deep=1 env-presence report (✓/✗ per key, no values) |
| G-11 | Wrap create_order in a transaction; convert 24 escaped-SQL admin writes to prepared statements |
| G-12 | Affiliates admin edit (view-only today; distributor edits via legacy dashboard) |
| G-13 | Quarantine/remove legacy dashboard/ from the deploy image (1,698 files; distributor portal decision needed) |
| G-15 | Orders CSV export |
| G-17 | Se-Rene mojibake + product_brand backfill in the BUNDLED DUMP (runtime seeder already fixes live DBs) |
| G-18 | Legacy distributor dashboard timeout page (pre-existing; separate task task_961462a3) |
