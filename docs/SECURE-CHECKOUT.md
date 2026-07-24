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

## State flow

`initiating -> awaiting_capture -> captured`

Failure before capture records `failed` plus a non-sensitive reason code.
Duplicate browser or webhook delivery resolves to the already-created order.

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
