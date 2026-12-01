# Upward documentation source of truth

Last reviewed: 2026-11-25

Only the documents in the **Current** table are release inputs. Older strategy,
revenue, and APEX documents are retained as historical discovery material; they
do not prove that a feature exists, works, is compliant, or is approved.

## Current

| Document | Authority |
|---|---|
| [Current system](CURRENT-SYSTEM.md) | Deployed architecture, controls, flags, and known gaps |
| [Modern target architecture](MODERN-TARGET-ARCHITECTURE.md) | Approved replacement architecture and migration sequence |
| [Plan A brand and GTM](PLAN-A-BRAND-GTM.md) | Wedge, positioning, pricing hypothesis, KPI, and 90-day route |
| [Lifecycle CRM and approved partners](LIFECYCLE-CRM-PARTNERS.md) | Consent, email journeys, provider safety, CRM, and affiliate gates |
| [Brand and growth operating system](BRAND-GROWTH-OPERATING-SYSTEM.md) | Single operating spec for branding, marketing, CRM, pricing, partners, PR, KPIs, and unanswered questions |
| [Secure checkout](SECURE-CHECKOUT.md) | Financial invariants and activation gate |
| [Production evidence](PRODUCTION-EVIDENCE-2026-07-24.md) | Commit, CI, deployment, migration, HTTP, database, and browser proof |
| [Incident response](INCIDENT-RESPONSE-2026-07-24.md) | Containment evidence and owner actions |
| [Go-live checklist](GO-LIVE.md) | What must be true before real orders, in order: the release, day one, switches, admin setup, data |
| [Railway deployment](../DEPLOY-RAILWAY.md) | The server side of the go-live checklist: the image check, services and every server setting |
| [Testing on this computer](LOCAL-TESTING.md) | The two local copies, their sign-ins and a commission week from start to finish |
| [Local setup](../RUNNING-LOCALLY.md) | Safe local development |

## Historical only

The root-level `UPWARD-*`, `THE-UPWARD-INTERROGATION.md`, and `docs/APEX/*`
files predate the containment rebuild. Some contain unsafe or disproven claims,
including live-wallet writes, placeholder pricing, broad-catalog positioning,
runtime DDL, and unverified launch readiness. They are evidence of prior
thinking—not instructions.

When a historical document conflicts with a Current document, the Current
document wins.
