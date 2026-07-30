# Upward

Upward is being rebuilt as a product-first, consent-first supplement brand. The complete
modern brand and storefront experience is public at `/`; catalog, checkout,
subscriptions, commissions, and other revenue capabilities retain independent
evidence gates.

The restricted production image deliberately excludes the compromised legacy
application, historical gateways, database exports, legacy upload trees, and
commission cron scripts.

## Current safety posture

- PHP 8.4 and managed MySQL 9.4.
- Production configuration fails closed.
- The public site is independent from revenue activation. Saleable production
  catalog access requires an explicit `PUBLIC_PRODUCT_IDS` allowlist, and
  checkout remains disabled until its separate payment gate passes.
- Production data is prohibited from Git, Docker, local fixtures, and CI.
- Customer credentials using exposed plaintext/MD5 storage are rejected and
  require reset.
- Advertising analytics requires affirmative consent.

See [the incident-response runbook](docs/INCIDENT-RESPONSE-2026-07-24.md) for
the owner actions and release gates.

## Local verification

```bash
docker compose up -d --build
docker compose exec web php bin/migrate.php
docker compose exec web php tests/lint_test.php
docker compose exec web php tests/unit_test.php
docker compose exec web php tests/payment_integrity_test.php
docker compose exec web php tests/admin_access_test.php
docker compose exec web php tests/launch_test.php
docker compose exec web php tests/security_invariants.php
docker compose exec web php tests/lifecycle_partner_integration_test.php
```

Docker starts an empty database. The migration runner is repeatable and records
immutable checksums in `schema_migrations`. Use only reviewed migrations and
synthetic fixtures. See [RUNNING-LOCALLY.md](RUNNING-LOCALLY.md).

## Documentation

| Document | Purpose |
|---|---|
| [Documentation index](docs/README.md) | Current sources of truth vs. historical inputs |
| [Current system](docs/CURRENT-SYSTEM.md) | What is deployed, closed, and externally blocked |
| [Modern target architecture](docs/MODERN-TARGET-ARCHITECTURE.md) | TypeScript replacement architecture and migration sequence |
| [Plan A brand and GTM](docs/PLAN-A-BRAND-GTM.md) | Wedge, pricing hypothesis, KPI, and 90-day route |
| [Product-first consumer brand V3](docs/CONSUMER-BRAND-V2.md) | Supplement storefront, product discovery, optional challenge, proof policy, and commerce boundary |
| [Lifecycle CRM and partners](docs/LIFECYCLE-CRM-PARTNERS.md) | Consent-safe email, CRM, and approved-partner controls |
| [Brand and growth operating system](docs/BRAND-GROWTH-OPERATING-SYSTEM.md) | Marketing, pricing, email, win-back, CRM, partners, PR, KPIs, and owner questions |
| [Production evidence](docs/PRODUCTION-EVIDENCE-2026-07-24.md) | Same-commit CI, Railway, database, HTTP, and browser proof |
| [Incident response](docs/INCIDENT-RESPONSE-2026-07-24.md) | Active containment actions and release gates |
| [Secure checkout](docs/SECURE-CHECKOUT.md) | Payment invariants, architecture, and activation gates |
| [Security findings](SECURITY-FINDINGS.md) | Historical compromise findings |
| [Local setup](RUNNING-LOCALLY.md) | Safe local environment |
| [Deployment hold](DEPLOY-RAILWAY.md) | Containment-aware deployment configuration |

Older `UPWARD-*`, `THE-UPWARD-INTERROGATION.md`, and `docs/APEX/*` documents are
historical inputs, not evidence that a feature is safe, compliant, tested, or
approved for release.
