# Secure checkout architecture and release gates

Status: implemented foundation; checkout remains disabled

## Invariants

1. An immutable internal payment intent exists before any provider order.
2. Cart lines, discounts, shipping, tax, total, currency, customer checkout
   details, and attribution are snapshotted with the intent.
3. Browser retries use provider idempotency keys.
4. A capture is accepted only when status, finality, amount to the cent,
   currency, provider order, capture ID, and merchant recipient all match.
5. Browser capture and webhook capture use the same validation and transaction
   path.
6. Provider event IDs are unique and payloads are represented by SHA-256 hashes;
   raw provider payloads containing personal data are not retained.
7. An unmatched capture creates a manual-review event, never an incomplete paid
   order.
8. Request traffic performs no order/payment DDL. Railway runs versioned,
   checksum-locked migrations before deploying.
9. Inventory is held transactionally before the provider order is created,
   consumed exactly once after a verified capture, and released after a failed
   or expired intent.
10. Refund and dispute webhooks are idempotent, preserve a cumulative refunded
    amount, reject over-refunds/currency mismatches, and quarantine unmatched
    provider money for manual review.
11. Internal refund authorization requires named finance/admin operators and a
    different requester and approver. Approval records authorization only and
    does not move provider money.

## State flow

`initiating -> awaiting_capture -> captured`

Failure before capture records `failed` plus a non-sensitive reason code.
Duplicate browser or webhook delivery resolves to the already-created order.
Verified provider refunds update `captured -> partially_refunded -> refunded`.
Disputes set `payment_status=disputed` and remain in manual review.

## Financial operations

Configure `ADMIN_OPERATORS_JSON` with unique operator IDs, individual email
addresses, password hashes, and least-privilege roles. Supported roles are
`viewer`, `support`, `fulfilment`, `finance`, and `admin`.
When that variable is present, malformed configuration fails closed and the
legacy shared login is disabled. Route access is centrally allowlisted by role;
only `admin` can access every admin module.

`/m/admin/financial-actions.php` implements a maker-checker queue:

1. A finance/admin operator requests a refund against the remaining captured
   balance and records a reason.
2. A different finance/admin operator approves or rejects it.
3. Approval does not call PayPal. Provider execution remains a separate,
   disabled release gate until credentials and sandbox integration tests exist.
4. The signed provider webhook is the source of truth for financial state,
   cumulative refund amount, and exactly-once restocking. Commission wallet
   mutation remains disabled pending its own ledger release.

Commission wallet writes are additionally fail-closed behind
`COMMISSIONS_ENABLED=1`. That flag must remain off until the atomic commission
ledger, tax handling, reversal worker, and payout approval gates pass.

## Checkout activation gate

`CHECKOUT_ENABLED=1` is necessary but not sufficient. Production also requires:

- live PayPal client credentials;
- `PAYPAL_WEBHOOK_ID`;
- exact `PAYPAL_MERCHANT_ID`;
- an explicit ISO-4217 `PAYMENT_CURRENCY`;
- successful migrations;
- sandbox integration tests for success, decline, duplicate capture, browser
  death, webhook replay, amount mismatch, currency mismatch, merchant mismatch,
  timeout, and database retry;
- implemented and tested refund, partial-refund, reversal, dispute, inventory
  reservation, and reconciliation operations;
- compliance/security owner approval.

Until every gate passes, the production checkout flag must remain `0`.
