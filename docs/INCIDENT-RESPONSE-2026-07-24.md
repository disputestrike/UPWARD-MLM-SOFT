# Upward containment and incident-response runbook

Status: active incident
Started: 2026-07-24
Code workstream: `codex/plan-a-containment`

## Executive decision

Do not launch, advertise, accept payments, pay affiliates, or contact historical
records until the containment and legal gates below are complete.

The repository included production-looking database exports containing personal
data and non-modern password storage. A public Git tag also preserves the
previously compromised vendor delivery and historically exposed credentials.
Removing files from the current branch does not remove them from Git history,
forks, caches, build layers, or existing clones.

## Actions already implemented in the containment branch

- Removed both database exports from the current tree.
- Removed the web database-import and catalog-seed endpoints.
- Excluded database artifacts and environment files from Git and Docker.
- Restricted the production image to the modern `/m` application and health
  endpoint; legacy application trees and gateways are not deployed.
- Upgraded production and local images from PHP 7.4 to PHP 8.4.
- Removed public admin/import/application-secret fallbacks.
- Required hashed admin authentication, login throttling, session rotation, and
  admin session expiry.
- Rejected exposed plaintext/MD5 customer credentials; affected customers must
  use password reset.
- Stored new password-reset tokens as hashes and invalidated older outstanding
  tokens.
- Made production database configuration and readiness checks fail closed.
- Gated browser and server-side advertising analytics on affirmative consent.
- Made marketing delivery recheck consent and atomically claim queue rows.
- Disabled the public storefront, checkout, subscriptions, payouts, and
  concierge by default in production.
- Moved product uploads outside the executable application tree.

## Owner-controlled actions required now

These actions require organization, hosting, payment-provider, DNS, or legal
access and cannot be completed by a source-code patch.

1. Restrict repository access immediately. Preserve a private forensic copy
   before rewriting anything.
2. Disable every public deployment built from the affected repository and purge
   cached build images containing database exports.
3. Rotate or revoke all database, Stripe, PayPal, email, hosting, cron, admin,
   application-signing, analytics, and third-party API credentials ever present
   in the server or repository.
4. Invalidate active application sessions and require password resets for every
   affected account. Do not send passwords by email.
5. Engage privacy counsel and the incident-response owner to determine affected
   people, jurisdictions, notification duties, regulator timelines, and evidence
   preservation requirements.
6. Remove sensitive blobs from every branch and tag, including
   `pristine-delivery`, using a reviewed history-rewrite procedure. Coordinate
   the force update, protected-branch changes, forks, caches, and local clones
   with GitHub Support. Do not treat a normal deletion commit as remediation.
7. Review payment-provider and bank activity for misuse, and preserve audit
   exports before credential rotation where counsel or the incident lead
   requires it.
8. Establish a single incident log recording owner, timestamp, action, evidence,
   and verification for every containment step.

## Release gates

The production storefront flag must remain off until all of these are true:

- Incident counsel and the security owner sign off on containment.
- A clean repository/history and clean production build are verified.
- All affected credentials and passwords are rotated or reset.
- Schema-only migrations and synthetic fixtures replace copied production data.
- An independent security test finds no critical or high-severity launch issue.
- Product formulas, labels, claims, COAs, manufacturing evidence, policies, and
  insurance are approved by accountable owners.

`CHECKOUT_ENABLED` must remain off until immutable cart snapshots, expected
amount/currency validation, PayPal merchant validation, idempotency keys,
transactional order finalization, full webhook reconciliation, refunds,
chargebacks, and integration tests pass.

`SUBSCRIPTIONS_ENABLED` must remain off until real recurring-payment
authorization, retries, notices, cancellation, tax, and customer-portal behavior
are implemented and tested.

`PAYOUTS_ENABLED` must remain off until the commission ledger is transactional,
refund reserves and clawbacks work, maker-checker approval exists, fraud controls
are active, and tax documentation/reporting is operational.

`CONCIERGE_ENABLED` must remain off until data-use consent, rate limits,
approved-claim retrieval, contraindication escalation, provider contracts, and
human compliance review are implemented.

## Evidence and verification

CI must run PHP 8.4 linting, money-math tests, containment invariants, and a
production Docker build. Runtime payment, webhook, concurrency, permission, and
end-to-end tests are still mandatory before enabling any revenue feature.
