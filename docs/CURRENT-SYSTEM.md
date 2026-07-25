# Current system

Status date: 2026-07-24

## What is deployed

- Railway web service built from the restricted root `Dockerfile`.
- PHP 8.4/Apache application runtime.
- Managed MySQL 9.4 database.
- Versioned, checksum-locked migrations run as a blocking pre-deploy command.
- GitHub Actions PHP lint, unit, security-invariant, production-image, clean
  MySQL migration replay, and reconciliation integration tests.
- Immutable payment intents, verified-capture reconciliation, inventory
  reservations, refund/dispute reconciliation, and maker-checker authorization.
- Named least-privilege operator roles when `ADMIN_OPERATORS_JSON` is valid.
- Versioned lifecycle outbox, canonical CRM projection, suppression ledger,
  signed unsubscribe, verified Resend webhook processing, and aggregate CRM
  operations dashboard.
- Approval-only partner profiles with exact terms/disclosure version matching,
  first-party attribution, and no default rate or discount.
- Immutable partner earnings/reversal events, atomic balance projection,
  reserved payout requests, and two-person provider-payment completion.
- A read-only admin release matrix that separates evidence readiness from
  feature activation.
- All modern support-table DDL moved to blocking pre-deploy migrations; web
  requests perform no `CREATE TABLE` or `ALTER TABLE`.

## Public state

The complete modern brand/storefront surface is public at `/` and `/m`. Checkout,
subscriptions, commissions, payouts, concierge, and lifecycle scans remain
disabled. Public browsing is intentionally separate from permission to create
orders or capture payments.

Saleable production catalog access is fail-closed twice:

1. `STOREFRONT_ENABLED=1` must be explicit.
2. `PUBLIC_PRODUCT_IDS` must contain an explicit approved allowlist.

An empty allowlist keeps products out of the commerce path even if someone
toggles the storefront flag by mistake. The public brand experience remains
available.

## System boundary

The production image contains only:

- the canonical public entry point;
- the complete modern `/m` brand/storefront application;
- health and security configuration;
- the migration runner and reviewed migrations.

The historical root application, database exports, legacy upload trees,
obsolete gateways, backup pages, and commission cron scripts remain in Git for
forensics but are excluded from the runtime image.

## Release flags

These remain off until their individual evidence gates pass:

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

Marketing also requires an exact `APPROVED_MARKETING_PROGRAMS` allowlist.
Partner eligibility also requires exact current terms/disclosure versions and
an explicit `COMMISSION_RATE`.

The admin readiness matrix additionally expects stable evidence references for
product, claims, pricing, fulfillment, legal, tax, support, payment sandbox,
email, partners, payouts, and subscriptions. A reference never enables a flag.

## External blockers

- At least two real named operator identities and password hashes.
- Verified product formula, final label, manufacturer records, COAs, and claim
  substantiation.
- Landed COGS, pick/pack, shipping, return, and spoilage economics.
- PayPal live credentials, merchant ID, webhook ID, and sandbox evidence.
- Verified sending domain, Resend credentials, and approved email copy.
- Resend webhook signing secret plus seed-list delivery, unsubscribe,
  bounce/complaint, and replay evidence.
- Legal review of supplement, privacy, returns, subscription, affiliate, and
  income-disclosure materials.

No missing credential is permission to insert a placeholder or enable revenue.
