# Upward

Upward is in security containment and is **not approved for public launch,
advertising, payments, subscriptions, payouts, affiliate recruitment, or
historical-customer marketing**.

The modern application is under `/m`. The production Docker image deliberately
excludes the compromised legacy application, historical gateways, database
exports, and legacy upload trees.

## Current safety posture

- PHP 8.4 and MySQL 8.
- Production configuration fails closed.
- Storefront and revenue features are disabled by default.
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
php tests/unit_test.php
php tests/payment_integrity_test.php
php tests/security_invariants.php
```

Docker starts an empty database. The migration runner is repeatable and records
immutable checksums in `schema_migrations`. Use only reviewed migrations and
synthetic fixtures. See [RUNNING-LOCALLY.md](RUNNING-LOCALLY.md).

## Documentation

| Document | Purpose |
|---|---|
| [Incident response](docs/INCIDENT-RESPONSE-2026-07-24.md) | Active containment actions and release gates |
| [Secure checkout](docs/SECURE-CHECKOUT.md) | Payment invariants, architecture, and activation gates |
| [Security findings](SECURITY-FINDINGS.md) | Historical compromise findings |
| [Local setup](RUNNING-LOCALLY.md) | Safe local environment |
| [Deployment hold](DEPLOY-RAILWAY.md) | Containment-aware deployment configuration |

Older product and revenue documents are historical inputs, not evidence that a
feature is safe, compliant, tested, or approved for release.
