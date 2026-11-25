# Secure checkout architecture and release gates

Status: built and switched on by the owner per country. PayPal takes US-dollar
orders; Paystack and bank transfer take the currencies turned on in
Admin > Payment settings. Last brought up to date 2026-11-20 (go-live audit
2026-11-12, finding 142).

## Invariants

1. An immutable internal payment intent exists before any provider order.
2. Cart lines, discounts, shipping, tax, total, currency, customer checkout
   details, and attribution are snapshotted with the intent.
3. Browser retries use provider idempotency keys.
4. A capture is accepted only when status, finality, amount to the cent,
   currency, provider order, capture ID, and merchant recipient all match.
5. Browser capture and webhook capture use the same validation and transaction
   path (`payment_finalize_capture` for PayPal, `payment_finalize_paystack` for
   Paystack).
6. Provider event IDs are unique and payloads are represented by SHA-256 hashes;
   raw provider payloads containing personal data are not retained.
7. A payment that cannot become an order is parked for a person
   (Admin > Payments to review), never dropped and never turned into an
   incomplete paid order. The owner is emailed once and the customer is told
   the payment is being checked.
8. Request traffic performs no order/payment DDL. Railway runs versioned,
   checksum-locked migrations before deploying.
9. Inventory is held transactionally before the provider order is created,
   consumed exactly once after a verified capture, and released after a failed
   or expired intent.
10. Refund and dispute webhooks are idempotent, preserve a cumulative refunded
    amount, reject over-refunds/currency mismatches, and quarantine unmatched
    provider money for manual review.
11. A refund needs two named finance/admin operators: one requests, a different
    one approves. Money moves only when an approved refund is executed.
12. A webhook answers 200 only for work that was done or written down. When the
    database cannot be reached, a lookup cannot run or the event cannot be
    recorded, it answers with an error so the provider sends the event again
    (PayPal 503, Paystack 500).

## State flow

`initiating -> awaiting_capture -> captured` (PayPal, Paystack)

`awaiting_transfer -> captured` (bank transfer, after two people check the proof)

Failure before capture records `failed` plus a non-sensitive reason code.
Duplicate browser or webhook delivery resolves to the already-created order.
Verified provider refunds update `captured -> partially_refunded -> refunded`.
Disputes set `payment_status=disputed` and remain in manual review.

## Unpaid holds

Starting a payment takes the bag's stock off sale until it is paid or released.

- A PayPal or Paystack attempt holds for 60 minutes
  (`payments.card_hold_minutes`). Closing the PayPal window releases the hold at
  once. A new attempt from the same browser closes that browser's previous open
  attempt first, so retries do not stack holds.
- A bank-transfer reservation holds for 48 hours before proof
  (`payments.bank_transfer_hold_hours`, editable in Admin > Payment settings).
- A hold carries at most 12 of one product (`payments.hold_max_per_product`).
- At most two open bank-transfer reservations per email, per phone number and
  per network address.
- Before an unpaid Paystack attempt is expired, the scheduled job asks Paystack
  whether it was paid. Paid: it becomes the order.
- A Paystack payment that arrives after its attempt was closed becomes the
  order when the products are still in stock. Otherwise it is parked for
  review, the owner is alerted and the customer is emailed.
- A bank-transfer order with a proof of payment waiting is never cancelled or
  expired by a job. It waits for staff. The owner is emailed when a proof
  arrives and once a day while any proof has waited more than 24 hours.
- Every automatic release or cancellation, and every cancellation by staff,
  emails the customer once.

Holds are released by the scheduled jobs (`m/cron.php`, every 15 minutes).
`/health.php` reports when they last ran, the Launch checklist shows a red row
when that is more than 45 minutes ago, and the owner is emailed once when they
stop.

## Reserved orders

An order placed while no payment method was open is `reserved`. "Pay now" on it
(`/m/order.php?pay=1`, also the button in its reminder email) pays that order
at the total saved on it. It never creates a second order.

## Financial operations

Configure `ADMIN_OPERATORS_JSON` with unique operator IDs, individual email
addresses, password hashes, and least-privilege roles. Supported roles are
`viewer`, `support`, `fulfilment`, `stockist`, `finance`, `marketing`, and
`admin`. When that variable is present, malformed configuration fails closed
and the legacy shared login is disabled. Route access is centrally allowlisted
by role; only `admin` can access every admin module.

`/m/admin/financial-actions.php` implements a maker-checker queue:

1. A finance/admin operator requests a refund against the remaining captured
   balance and records a reason.
2. A different finance/admin operator approves or rejects it.
3. A finance/admin operator then executes the approved refund. For a PayPal or
   Paystack order this calls the provider's refund API with an idempotency key,
   so a repeated click cannot refund twice. For a bank-transfer order the
   operator sends the money back by hand and records the bank reference.
4. The signed provider webhook confirms the refund and is the source of truth
   for financial state, the cumulative refund amount, and exactly-once
   restocking.

Commission wallet writes are fail-closed behind `COMMISSIONS_ENABLED=1`.

## Checkout activation gate

`CHECKOUT_ENABLED=1` is necessary but not sufficient. Checkout also needs
delivery zones and a pricing approval reference (Admin > Launch checklist shows
each one). Per payment method:

- PayPal: `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_WEBHOOK_ID`, the exact
  `PAYPAL_MERCHANT_ID` (a capture that names another merchant is parked for
  review), `PAYPAL_ENV=live`, and an explicit ISO-4217 `PAYMENT_CURRENCY`.
- Paystack: `PAYSTACK_SECRET_KEY` and `PAYSTACK_PUBLIC_KEY` from the same mode
  (test keys are refused in production), the callback and webhook URLs from
  Admin > Payment settings registered in the Paystack dashboard, and the
  Paystack switch on.
- Bank transfer: a bank account for the country and currency, proposed by one
  operator and approved by another, and the bank-transfer switch on.
- Successful migrations, and the scheduled jobs running.

## What is proved without live keys

The automated tests replay each provider's documented replies through a
stand-in gateway (`tests/fixtures/checkout_gateway_stub.php`, and the
`paypal_http_set()` / `paystack_http_set()` hooks). They prove this site's side
of every rule above. They do not prove the provider's side. Before the first
real customer, make one sandbox (or small live) payment per provider and check:
the capture lands as a paid order, the webhook arrives and is answered 200, and
a refund executed from Admin > Financial actions reaches the provider.

The delivery address typed at checkout is not sent to PayPal. PayPal shows and
records the address saved in the buyer's PayPal account; the order ships to
the address typed on this site.
