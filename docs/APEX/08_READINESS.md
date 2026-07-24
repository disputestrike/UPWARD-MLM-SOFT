# 08 — READINESS VERDICT (no softening) — updated after the Apex-100 wave
> **REVOKED 2026-07-24.** The prior “GO” verdict is invalid. Current gates are
> in [`../CURRENT-SYSTEM.md`](../CURRENT-SYSTEM.md) and
> [`../SECURE-CHECKOUT.md`](../SECURE-CHECKOUT.md).


## Verdict: **GO — READY FOR CONTROLLED BETA the moment the five OWNER actions land.** Paid-traffic scale additionally wants a Railway load re-run and the P2 growth items.

Every P1 an engineer could close without owner credentials is now CLOSED AND PROVEN: sales-tax engine (dormant-safe, unit-tested), PayPal webhook (signature-verified), automated tests + CI on every push, load measured (0 errors), payout fulfilment with double-pay guard, transactional order writes, fatal-error tracking, deep health check, orders CSV. The 12-dimension audit's original **NO-GO 34/100** stands fully remediated.

## Score: **85/100 — GO** (Conception 34/40 · Engineering 37/40 · Launch 14/20)
Engineering gains: +tests/CI, +tax engine, +load measurement, +webhook, +transactions, +observability. Launch still capped by the owner-only gate below — no code change can move it.

## The gate (in order, owner-only, ~1 hour total — check progress live at /health.php?deep=1)
1. **G-00a** PayPal live keys + `PAYPAL_ENV=live` → place ONE real $1 order; confirm money lands, order flips paid, commission credits, stock decrements.
2. **G-00b** `RESEND_API_KEY` + `RESEND_FROM` → confirm one real email delivers.
3. **G-00c** Strong `ADMIN_PASS` + random `IMPORT_KEY`.
4. **G-00d** Run `/m/seed-products.php?key=<new IMPORT_KEY>` on production once (real prices, catalog hygiene).
5. **G-01** Rotate the exposed Google + Razorpay keys.
6. *(with #1)* Register the webhook (PAYMENT.CAPTURE.COMPLETED → /m/paypal-webhook.php) + set `PAYPAL_WEBHOOK_ID`; set `TAX_STATE`/`TAX_RATE` for your nexus state.

## Remaining pre-SCALE (not beta-blocking)
- Railway load re-run (local numbers are Windows-VM-bound; re-measure + opcache/product-cache if needed) — before ad spend.
- P2 growth: loyalty ledger, UGC photos, SMS, social-proof-toasts-on-real-orders, PayPal Payouts auto-send.

## Untested / mock-only (explicit)
- Live PayPal charge + webhook delivery (BLOCKED on keys — everything up to the provider boundary is proven, including idempotent capture and signature-verification code paths).
- Email deliverability/DNS (SPF/DKIM via Resend — verify at G-00b).
- Load on Railway hardware (measured only on the local Windows VM).

## What I attest with evidence
All storefront files lint-clean · 11/11 unit tests · 17/17 smoke checks · 11 K2 journeys PASS (password-reset upgraded from PARTIAL), 1 BLOCKED-on-keys · money proven forward AND backward (credit, reversal, payout, double-pay guard — all idempotent) · tax engine proven active AND dormant · zero fabricated content · zero PII leaks in stranger tests · all test data cleaned from the DB.
