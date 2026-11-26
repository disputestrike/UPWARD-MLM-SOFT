# Deploying Upward to Railway

> Authoritative go-live steps are in docs/GO-LIVE.md (section 0c). This file keeps the
> service and variable reference. The owner decided on 2026-10-11 to carry the old data
> forward: the old export IS loaded into the production database before the first deploy
> (the migrations adopt it once); it is never committed to the repository.

## Services

- Web: built from the root `Dockerfile`. The image contains the complete public
  brand/storefront application and the readiness endpoint. Transactional
  commerce remains controlled by separate release flags.
- MySQL 9.4: managed database with private networking.
- Cron: invokes `php m/cron.php` inside the application service. HTTP cron calls,
  if unavoidable, must be POST requests with the secret in `X-Cron-Secret`.

## Database

Apply only reviewed, versioned schema migrations. The old export is loaded by the owner
from their own machine before the first deploy (docs/GO-LIVE.md 0c) and is never committed
to the repository or copied into the image.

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
| `RESEND_WEBHOOK_SECRET` | Svix signing secret for provider events |
| `CRON_SECRET` | At least 32 random bytes |
| `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_ENV`, `PAYPAL_WEBHOOK_ID` | Required before the payment gate can be tested |
| `PAYPAL_MERCHANT_ID`, `PAYMENT_CURRENCY` | Exact capture recipient and currency validation |
| `PUBLIC_PRODUCT_IDS` | Exact evidence-approved production catalog allowlist |
| `SHIPPING_FLAT_RATE`, `FREE_SHIPPING_THRESHOLD` | Explicit approved shipping price; threshold optional |

Optional analytics variables are `GA4_ID`, `META_PIXEL_ID`, and
`META_CAPI_TOKEN`. Analytics remains dormant until a visitor affirmatively
accepts the cookie banner.

## Release flags

Every flag defaults off. Each may be set to `1` only after its named gate
passes and the same commit is smoke-tested:

- `STOREFRONT_ENABLED`
- `CHECKOUT_ENABLED`
- `PROMOTIONS_ENABLED`
- `IMPACT_PROGRAM_ENABLED`
- `SUBSCRIPTIONS_ENABLED`
- `COMMISSIONS_ENABLED`
- `PARTNER_APPLICATIONS_ENABLED`
- `PARTNER_PROGRAM_ENABLED`
- `PAYOUTS_ENABLED`
- `CONCIERGE_ENABLED`
- `LIFECYCLE_SCANS`
- `EMAIL_SENDING_ENABLED`
- `BROADCASTS_ENABLED`

`STOREFRONT_ENABLED=1` is also insufficient by itself. Production requires a
non-empty `PUBLIC_PRODUCT_IDS` allowlist, and each ID needs product, claim,
inventory, pricing, and fulfillment approval.

Marketing requires exact `program_version` entries in
`APPROVED_MARKETING_PROGRAMS`; credentials alone cannot send. Partner earnings
also require current `PARTNER_TERMS_VERSION`,
`PARTNER_DISCLOSURE_VERSION`, and an explicit `COMMISSION_RATE`. Payouts require
an explicit `PAYOUT_MIN` and two different named finance/admin operators.

## Evidence references

The read-only admin readiness matrix treats these values as stable references
to reviewed internal evidence:

- `PRODUCT_APPROVAL_REF`
- `CLAIMS_APPROVAL_REF`
- `PRICING_APPROVAL_REF`
- `FULFILLMENT_APPROVAL_REF`
- `LEGAL_APPROVAL_REF`
- `TAX_APPROVAL_REF`
- `SUPPORT_APPROVAL_REF`
- `PAYMENT_SANDBOX_APPROVAL_REF`
- `EMAIL_APPROVAL_REF`
- `PARTNER_APPROVAL_REF`
- `PAYOUT_APPROVAL_REF`
- `SUBSCRIPTION_APPROVAL_REF`
- `SUBSCRIPTION_PRICING_APPROVAL_REF`

They are not secrets, do not replace the underlying records, and never activate
a feature.

## Readiness

`/health.php` returns HTTP 503 until database connectivity, canonical URL,
application secret, and hashed admin authentication are configured. A deployment
must not be routed to public traffic while readiness is failing.

Railway runs `php /opt/upward/bin/migrate.php` as a pre-deploy command. A
migration failure blocks the release. Applied migration files are immutable:
changing an applied checksum is an error; add a new migration version instead.

Before every deploy, test the image Railway will build. It needs Docker only,
not GitHub Actions:

    docker build --tag upward-containment:test .
    CI_IMAGE_ONLY=1 bash tests/ci_integration.sh

The script runs the pre-deploy command from `railway.json`, starts the site the
way Railway starts it (with an empty volume at `/var/www/data`) and checks the
health endpoint, a product page, a Learn article, the scheduler and the upload
folders. It must end with `PRODUCTION IMAGE PASS`. Leave `CI_IMAGE_ONLY` out to
run every integration test as well.

Run CI and an independent security review on the exact commit to be deployed.
Do not enable revenue features without payment, webhook, concurrency, refund,
permission, consent, and end-to-end tests.
