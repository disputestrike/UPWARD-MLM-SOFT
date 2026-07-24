# Modern target architecture

Decision: replace the legacy presentation and application surface
incrementally; do not rewrite the verified financial ledger in one cutover.

## Definition of modern

“Modern” is an operating standard, not a visual theme or framework badge:

- typed request/response contracts;
- explicit domain boundaries;
- versioned migrations only;
- immutable financial events and idempotent side effects;
- no schema changes during web requests;
- least-privilege operator identities;
- consent and claim evidence as data;
- automated unit, integration, browser, accessibility, and deployment checks;
- structured telemetry with sensitive-field redaction;
- reversible, independently deployable releases.

## Target stack

| Layer | Target |
|---|---|
| Web | TypeScript, React, Next.js App Router, server-rendered by default |
| API | TypeScript service with schema-validated HTTP contracts |
| Data access | Explicit repositories and SQL migrations; no ORM auto-sync |
| System of record | Existing managed MySQL during migration |
| Jobs | Dedicated worker with durable queue semantics and idempotency keys |
| Payments | Provider adapter; PayPal first, Stripe reserve |
| Email | Outbox-driven provider adapter; Resend first |
| Observability | Structured JSON logs, request IDs, OpenTelemetry-compatible traces |
| Testing | Unit, contract, MySQL integration, Playwright journeys, accessibility checks |
| Delivery | Separate Railway web/API/worker services, preview deployments, gated production promotion |

Exact dependency versions are selected and locked when each service is
scaffolded. The architecture must not depend on “latest” floating versions.

## Target boundaries

```mermaid
flowchart LR
  V["Visitor / customer"] --> W["Next.js web"]
  W --> A["Commerce API"]
  A --> C["Catalog + claims"]
  A --> O["Orders + payment intents"]
  A --> I["Identity + consent"]
  O --> DB[("MySQL system of record")]
  C --> DB
  I --> DB
  A --> Q["Durable outbox"]
  Q --> WK["Worker"]
  WK --> PP["PayPal"]
  WK --> EM["Resend"]
  WK --> OBS["Telemetry + alerts"]
  OP["Named operators"] --> ADM["Admin application"]
  ADM --> A
```

Public clients never write financial tables directly. Provider webhooks enter
through the API, are authenticated, deduplicated, reconciled, and recorded
before any order state changes.

## Migration sequence

### 0. Public replacement shell

Serve the complete modern brand/storefront experience at `/` and keep public
browsing independent from transactional flags. Catalog saleability, cart
mutation, checkout, subscriptions, and commissions stay fail-closed until each
evidence gate passes. This replaces the Apache error without reopening the
compromised legacy application.

### 1. Contract extraction

Define catalog, claim, price, availability, identity, cart, order, payment,
consent, and operator contracts. Add contract tests around the verified PHP
behavior before replacing an endpoint.

### 2. TypeScript web

Introduce the new Next.js service for public pages. It may read only approved
catalog/claim projections. It cannot enable checkout or bypass the catalog
allowlist.

### 3. Commerce API

Move non-financial capabilities first: waitlist, consent, approved catalog,
content, and attribution. Compare new and old responses in shadow mode.

### 4. Financial parity

Port payment-intent, reservation, capture, refund, dispute, and maker-checker
logic behind the same integration scenarios. Cut over only after both
implementations produce identical state transitions under replay, concurrency,
provider mismatch, timeout, and recovery cases.

### 5. Worker separation

Move email, lifecycle, expiration, reconciliation, and payout preparation out
of request traffic. Every job uses an outbox record, retry policy, dedupe key,
and terminal failure state.

### 6. Legacy retirement

Remove a PHP route from the production image only after traffic is zero,
replacement parity is proven, rollback is documented, and financial/data
retention requirements are met. Preserve signed release artifacts for audit.

## Non-negotiable cutover gates

- zero unsupported claims in public content;
- explicit catalog allowlist;
- no payment or subscription flag enabled by migration;
- accessibility and responsive browser evidence;
- same-commit CI and production artifact;
- clean migration replay on MySQL 9.4;
- rollback exercise;
- named owners for security, compliance, finance, fulfillment, and support.

This is a strangler migration: each release replaces a bounded capability. A
big-bang rewrite of money movement is rejected because it would discard the
controls already proven in production.
