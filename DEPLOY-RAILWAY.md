# Deploying Upward to Railway

> **CONTAINMENT HOLD:** This is not a go-live authorization. Complete and sign
> off every gate in `docs/INCIDENT-RESPONSE-2026-07-24.md` first. Never deploy
> from the affected historical refs or import a production database export.

## Services

- Web: built from the root `Dockerfile`. The image contains the complete public
  brand/storefront application and the readiness endpoint. Transactional
  commerce remains controlled by separate release flags.
- MySQL 9.4: managed database with private networking.
- Cron: invokes `php m/cron.php` inside the application service. HTTP cron calls,
  if unavoidable, must be POST requests with the secret in `X-Cron-Secret`.

## Database

Apply only reviewed, versioned schema migrations and synthetic fixtures. The
clean migration package is a release gate and is not part of the containment
patch. Database exports containing customer data are prohibited.

## Required variables

| Variable | Requirement |
|---|---|
| `APP_ENV` | `production` |
| `APP_URL` | Canonical HTTPS origin |
| `APP_SECRET` | At least 32 random bytes |
| `ADMIN_PASSWORD_HASH` | Output from PHP `password_hash()` |
| `ADMIN_OPERATORS_JSON` | At least two distinct named operators before financial action execution |
| `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME` | Managed MySQL credentials |
| `RESEND_API_KEY`, `RESEND_FROM` | Verified transactional-email sender |
| `CRON_SECRET` | At least 32 random bytes |
| `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_ENV`, `PAYPAL_WEBHOOK_ID` | Required before the payment gate can be tested |
| `PAYPAL_MERCHANT_ID`, `PAYMENT_CURRENCY` | Exact capture recipient and currency validation |

Optional analytics variables are `GA4_ID`, `META_PIXEL_ID`, and
`META_CAPI_TOKEN`. Analytics remains dormant until a visitor affirmatively
accepts the cookie banner.

## Release flags

All flags below must remain unset during containment. Each may be set to `1`
only after its named gate passes:

- `STOREFRONT_ENABLED`
- `CHECKOUT_ENABLED`
- `PROMOTIONS_ENABLED`
- `SUBSCRIPTIONS_ENABLED`
- `PAYOUTS_ENABLED`
- `CONCIERGE_ENABLED`
- `LIFECYCLE_SCANS`

`STOREFRONT_ENABLED=1` is also insufficient by itself. Production requires a
non-empty `PUBLIC_PRODUCT_IDS` allowlist, and each ID needs product, claim,
inventory, pricing, and fulfillment approval.

## Readiness

`/health.php` returns HTTP 503 until database connectivity, canonical URL,
application secret, and hashed admin authentication are configured. A deployment
must not be routed to public traffic while readiness is failing.

Railway runs `php /opt/upward/bin/migrate.php` as a pre-deploy command. A
migration failure blocks the release. Applied migration files are immutable:
changing an applied checksum is an error; add a new migration version instead.

Run CI and an independent security review on the exact commit to be deployed.
Do not enable revenue features without payment, webhook, concurrency, refund,
permission, consent, and end-to-end tests.
