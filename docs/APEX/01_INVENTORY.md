# 01 — INVENTORY OF REALITY (evidence sweep, 2026-07-06, HEAD 5671f61)
> **HISTORICAL SNAPSHOT.** Current state: [`../CURRENT-SYSTEM.md`](../CURRENT-SYSTEM.md).


## Identity & state
- Repo: `disputestrike/UPWARD-MLM-SOFT` (private), branch `main`, clean tree at audit time.
- Deploy: Railway via GitHub `main`; root `Dockerfile` (php:7.4-apache) + `start.sh` (binds $PORT, forces single mpm_prefork) + `railway.json` (healthcheckPath `/health.php` — file exists at repo root ✓).
- Local: Docker `upward-web` + `upward-db` (MySQL 8), http://localhost:8080. NOTE: host Docker Desktop 4.67 crash-loops after hard stops — repair via `C:\Users\benxp\fix-docker.ps1` (documented, out-of-repo).

## File census
| Scope | Count |
|---|---|
| Tracked files | 9,837 |
| PHP files (all) | 2,793 |
| Modern storefront `m/` (the live product) | 70 PHP (38 pages + 18 admin + 14 shared libs) |
| Legacy MLM `dashboard/` (inherited, NOT the D2C product) | 1,698 files |

## Environment variables (all referenced in `m/`; documented in `.env.example` ✓ created this run)
`ADMIN_PASS · AMBASSADOR_WELCOME · APP_SECRET · APP_URL · COMMISSION_RATE · CRON_SECRET · GA4_ID · IMPORT_KEY · IMPORT_SQL_URL · LIFECYCLE_SCANS · META_CAPI_TOKEN · META_PIXEL_ID · PAYMENT_PROVIDER · PAYOUT_MIN · PAYPAL_CLIENT_ID · PAYPAL_ENV · PAYPAL_SECRET · RESEND_API_KEY · RESEND_FROM · STRIPE_SECRET_KEY` — plus DB resolution (DB_* → MYSQL* → DATABASE_URL/MYSQL_URL → local defaults, m/inc/lib.php `db_config()`).
- All degrade safely when unset (features dormant, never fatal). No fail-fast validator → Gap G-10 (P3).

## Route map (storefront `m/`)
**Shop:** index · shop · collection · bundles · product · add · cart · checkout · paypal (JSON API) · thankyou
**Account:** login · register · logout · account · order · reorder · addresses · subscription · payout · verify · forgot · reset · unsub
**Growth:** quiz · free (squeeze) · lead · refer · review · l (landing renderer) · revive · story · legal · sitemap
**Infra:** cron (queue worker, CRON_SECRET-gated) · img (image proxy) · seed-products / setup-db (IMPORT_KEY-gated) · track_php (server events)
**Admin (18, session+CSRF):** index(login) · dashboard · finance · customers · affiliates · commission · orders · products · reviews · claims · offers · promos · subscriptions · leads · broadcast · landing · inc · logout

## Data layer (created/managed by the app, all InnoDB utf8mb4)
`m_orders` (+items, tracking, UTM attribution, paypal ids, stock_applied) · `m_order_items` · `m_subscriptions` · `m_commissions` · `m_email_queue` (scheduled_at) · `m_email_verify` · `m_suppress` · `m_consent` · `m_carts` · `m_leads` · `m_reviews` · `m_offers` · `m_promos` · `m_addresses` · `m_rate` · `m_payout_requests` · `m_landing` · `m_pw_resets` · `m_events`. Legacy (shared with MLM Foundation): `eshop_products` (+sku added) · `guest_registration` · `user_registration` · `guest_e_wallet` / `final_e_wallet` (balances) · `guest_credit_debit` / `credit_debit` (ledgers).

## Integrations
| Provider | Status | Evidence |
|---|---|---|
| PayPal (orders v2) | LIVE code, keys absent | m/inc/pay.php, m/paypal.php; idempotent capture keyed on paypal_order_id |
| Resend (email) | LIVE code, key absent | m/inc/mailer.php `resend_send`; queue holds until key |
| Stripe | RESERVE only | env referenced; no active checkout path |
| GA4 / Meta Pixel / CAPI | LIVE code, consent-gated, ids absent | m/inc/analytics.php, track_php.php |
| Razorpay (legacy) | Neutralized | razorpay/config.php gitignored + env-driven; ROTATE old key (G-01) |

## Jobs / queue / webhooks
- `m/cron.php` (CRON_SECRET) → `lifecycle_generate` (abandoned-cart 2h, review-request 5–21d post-ship, replenishment 28–45d, win-back, birthday −5d) + `mail_process_queue` (respects scheduled_at, 4-attempt retry → failed).
- Webhooks: **none inbound** (PayPal webhook → Gap G-04).

## Hidden layers inspected
- **Tenant/ownership isolation:** single-tenant D2C; every customer-facing read is ownership-checked (order.php, thankyou.php `owns`, addresses `address_owned`, subscription `subs_owned`, payout by user_id). ✓
- **TODO census:** 1 in `m/` (trivial). Legacy dashboard/ not audited (out of product scope).
- **Secrets in history:** Google API key WAS committed in `dashboard/extras-contact.php` history (now env-driven; **rotate — G-01**). razorpay/config.php & lib/config.php are gitignored (working-tree only exposure; rotate too). Presence-only reporting; no values here.
- **Raw SQL writes in m/:** 24 non-prepared statements — all admin-side or internal with cast/escaped inputs; hygiene item G-11 (P3).
- **N+1 / loops:** product cards run one query per listing (products()) ✓; commission/name resolution loops bounded to ≤8 rows.
- **Error surfaces:** display_errors off (lib.php:8); friendly empty/error states on cart/product/thankyou; PHP error-leak check on key pages = 0 (Proof doc).
- **Tests & CI:** **zero automated tests, no CI workflows** → G-05/G-06. All verification this run was live E2E over HTTP + DB assertions (Proof doc).
