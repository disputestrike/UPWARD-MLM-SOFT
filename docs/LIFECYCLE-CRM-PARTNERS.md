# Lifecycle CRM and approved-partner system

Status: implemented behind independent release gates  
Reviewed: 2026-07-24

The complete Upward brand/storefront remains public. This system is not a pilot
page and does not replace the public experience. It supplies the consent,
delivery, retention, and approved-partner controls needed before growth
channels can be activated.

## CRM source of truth

`m_crm_contacts` is the canonical contact projection. It stores lifecycle stage,
latest consent state, suppression state, and captured DTC purchase aggregates.
The admin CRM screen is aggregate-only: it does not render a downloadable list
of contact-level personal information.

Marketing eligibility always requires:

1. the latest `m_marketing_consent_events` email action is `granted`;
2. no `m_suppress` record exists;
3. the exact program/version appears in `APPROVED_MARKETING_PROGRAMS`;
4. scanned journeys also require `LIFECYCLE_SCANS=1`;
5. external delivery requires `EMAIL_SENDING_ENABLED=1`;
6. Resend credentials and a verified sending domain are present.

Credentials alone cannot send email.

## Approved lifecycle programs

| Program | Trigger | Timing | Evidence rule |
|---|---|---|---|
| `brand_welcome_v1` | affirmative signup consent | day 0, 3, 10 | no discount, product, manufacturing, or efficacy claims |
| `abandoned_cart_v1` | consented known cart | after 2 hours | current cart only |
| `review_request_v1` | captured DTC order and shipment | 5–21 days after shipment | asks for factual experience; no medical claims |
| `replenishment_v1` | captured one-time DTC order | 28–45 days after payment | no newer captured order |
| `winback_v1` | captured DTC customer | 90–180 days after latest payment | purchase inactivity only; never login inactivity |
| `birthday_v1` | separately approved program | configured journey | no auto-created coupon |
| `broadcast_v1` | named admin action | one-off | also requires `BROADCASTS_ENABLED=1` |

The email worker claims rows with a lock, rechecks consent and program approval
at delivery, uses a durable Resend idempotency key, retries bounded failures,
and records terminal state.

## Provider safety

`POST /m/resend-webhook.php` verifies the Svix signature and five-minute
timestamp tolerance before processing an event. `svix-id` is unique, so replay
is idempotent. Only payload hashes and normalized event metadata are retained;
raw webhook payloads are not stored.

Hard bounce, complaint, and provider suppression events add the matched
recipient to Upward suppression. The recipient is resolved from the provider
message ID in the outbox, not trusted from arbitrary webhook fields.

Marketing messages include a signed `/unsubscribe.php` URL and one-click
unsubscribe headers. Browser GET requests show a confirmation; signed POST
records withdrawal and cancels queued marketing. Transactional account and
order messages remain separate.

## Approved partner system

No customer, distributor, sponsor, or legacy genealogy record receives an
automatic entitlement.

Applications are independently gated by `PARTNER_APPLICATIONS_ENABLED=1`,
current terms/disclosure versions, and `PARTNER_APPROVAL_REF`. A signed-in
applicant records exact-version acceptance and remains `applied` until a named
admin operator approves the profile.

A referral is eligible only when all of the following are true:

- `PARTNER_PROGRAM_ENABLED=1`;
- `COMMISSIONS_ENABLED=1`;
- `COMMISSION_RATE` is explicitly configured and no greater than 50%;
- current partner terms and disclosure versions are configured;
- the profile is `approved`, not suspended, and has accepted both exact
  versions;
- the approving operator and approval time are recorded;
- the referral is not a self-referral.

There is no default commission rate and no default friend discount. A friend
discount additionally requires `PROMOTIONS_ENABLED=1` and an explicit
`AMBASSADOR_WELCOME` value. Eligibility is checked at attribution and again at
payment capture. Pausing the program prevents new earnings but does not prevent
required refund reversals.

Captured earnings and refund reversals are immutable events in
`m_partner_ledger`. `m_partner_balances` is an atomic projection; new commerce
never writes the inherited MLM wallets or genealogy ledgers. Payout requests
move available funds into reserve in the same transaction. One named
finance/admin operator approves, and a different named finance/admin operator
records payment with the provider reference.

## Activation checklist

Do not enable email or partner flags until the responsible owner records:

- approved copy/program version and consent language;
- verified Resend domain, webhook signing secret, seed-list delivery test,
  bounce/complaint test, and unsubscribe test;
- named marketing operator;
- final partner agreement and disclosure policy;
- tax and payout requirements;
- approved rate and contribution-margin model;
- fraud, self-referral, refund, reversal, suspension, and appeal procedures;
- two named finance/admin operators for money movement;
- production smoke evidence with all unrelated gates still off.

## Measurement

The business KPI remains 60-day second-purchase rate. CRM reporting may show a
2+ captured-order proxy, but the cohort KPI must be computed from eligible
first-purchase cohorts and cannot be replaced by opens, clicks, lead count, or
affiliate signups.
