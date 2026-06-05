# UPWARD

**Feel the lift.** A direct-to-consumer (D2C) wellness storefront sitting on top of a real, owned **MLM / affiliate engine** — customers buy direct *and* refer for commission (the Goli model, but we own the distribution engine instead of renting one).

The system is **one business, two engines**:
- **Commerce** — multi-line storefront (capsules / gummies / skincare), cart, discount codes, orders, lifecycle email, PayPal checkout.
- **Distribution** — the existing MLM engine (187 tables: referral tree, commissions, e-wallets, ranks, autoship). Every D2C sale flows referral commission into a real e-wallet + ledger.

> ⚠️ **Status: pre-launch.** Core commerce + the commission engine are verified working; **payments and lifecycle email are BLOCKED pending API keys** (PayPal, Resend). See **[UPWARD-STATUS.md](UPWARD-STATUS.md)** for the strict, evidence-based capability matrix before any launch. Review **[SECURITY-FINDINGS.md](SECURITY-FINDINGS.md)** first — this repo has documented security caveats.

## Quick start (local Docker)

```bash
# PHP 7.4 + MySQL 8 via Docker
docker compose up -d
# then open the modern storefront at /m/  (see RUNNING-LOCALLY.md for ports, DB import, env)
```

Full setup (env vars, database import, seed data) is in **[RUNNING-LOCALLY.md](RUNNING-LOCALLY.md)**. Deployment is in **[DEPLOY-RAILWAY.md](DEPLOY-RAILWAY.md)**.

## Documentation

| Doc | What it covers |
|---|---|
| [UPWARD-STATUS.md](UPWARD-STATUS.md) | Current build status & crosswalk (strict WORKING/PARTIAL/BLOCKED statuses) |
| [RUNNING-LOCALLY.md](RUNNING-LOCALLY.md) | Local Docker dev environment + run instructions |
| [DEPLOY-RAILWAY.md](DEPLOY-RAILWAY.md) | Production deployment (Railway) |
| [SECURITY-FINDINGS.md](SECURITY-FINDINGS.md) | Security review findings & remediation status |
| [UPWARD-REVENUE-SYSTEM.md](UPWARD-REVENUE-SYSTEM.md) | Revenue system directive & decision register |
| [UPWARD-FORENSIC-AUDIT.md](UPWARD-FORENSIC-AUDIT.md) | Evidence-based build/integration/readiness audit |
| [UPWARD-GAP-ANALYSIS.md](UPWARD-GAP-ANALYSIS.md) | Honest gap analysis & variance report (DMAIC) |
| [UPWARD-CROSSWALK.md](UPWARD-CROSSWALK.md) | Engineering crosswalk & pre-release gates |
| [THE-UPWARD-INTERROGATION.md](THE-UPWARD-INTERROGATION.md) | Benjamin-Framework, first-principles interrogation of the build |
| [CHANGELOG.md](CHANGELOG.md) | Notable changes |

## Stack

PHP (7.4) · MySQL 8 · Docker · PayPal (Stripe in reserve) · Resend (email) · provider-agnostic LLM endpoint (AI Wellness Concierge). The storefront lives under `/m/` (real PHP, DB-backed); the MLM engine and admin/CMS sit alongside it.

## Repository

Private — [`disputestrike/UPWARD-MLM-SOFT`](https://github.com/disputestrike/UPWARD-MLM-SOFT).
