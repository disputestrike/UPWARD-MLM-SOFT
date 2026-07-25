# Plan A brand and growth operating system

Decision owner: founder/CEO

Operating date: 2026-07-24

Strategic choice: **deep, narrow, defensible**

This is the single operating specification for brand, pricing, acquisition,
CRM, lifecycle email, retention, partners, PR, and measurement. It does not
authorize a product claim, price, payment, message, commission, or payout.
Those capabilities activate only when their evidence and release gates pass.

## The company we are building

Upward is a clear daily-wellness brand, not a broad MLM catalog. The first
customer is a Dallas–Fort Worth woman aged 40–54 who wants a daily routine but
is tired of too many products, too many decisions, and vague promises.

The promise is **One routine. Full clarity.** The enemy is overwhelm. The
contrarian belief is that restraint, understandable evidence, and consistency
create more durable value than more SKUs, more claims, or more promotions.

The full public brand experience stays live. Commerce is a separate permission:
only evidence-approved products may enter the allowlist and checkout.

## Message architecture

| Layer | Approved direction |
|---|---|
| Category | Understandable daily-wellness routine |
| Audience problem | “I do not know what to choose or how to stay consistent.” |
| Brand promise | One routine. Full clarity. |
| Functional value | Less decision friction and clear product information |
| Emotional value | Confidence without pressure |
| Proof posture | Show what is known, what is uncertain, and the supporting evidence |
| Primary CTA before commerce | Explore the collection / understand the approach |
| Primary CTA after commerce approval | Start the 30-day routine |

Voice is calm, exact, warm, and plain-language. Never use clinical theater,
income hype, artificial urgency, or an unsupported quality, manufacturing,
health, environmental, or outcome claim.

## Customer journey and CRM

The canonical contact record is `m_crm_contacts`. Consent events, lifecycle
events, orders, provider events, and partner events remain separate auditable
sources.

| Stage | Entry rule | Next useful action | Exit signal |
|---|---|---|---|
| Visitor | first-party page view | understand the collection | affirmative signup or approved checkout |
| Consented lead | latest email consent is granted | welcome education | approved first captured order |
| Customer | first captured DTC order | clear onboarding and routine support | second captured order |
| Repeat customer | 2+ captured DTC orders | retention and service | 90-day purchase inactivity |
| At risk | 90–180 days since latest capture | one respectful check-in | capture, withdrawal, or 180 days |
| Suppressed | withdrawal, hard bounce, complaint, or provider suppression | no marketing | explicit lawful re-consent only |
| Approved partner | exact current terms/disclosure acceptance plus operator approval | compliant first-party attribution | suspension or terms-version change |

Contact-level personal information is not exposed on the aggregate CRM
dashboard. Opens and clicks are diagnostics, not the business KPI.

## Lifecycle programs

Every marketing message requires current consent, no suppression, an exact
`program_version` allowlist entry, the delivery master switch, and provider
credentials. The worker rechecks eligibility at delivery.

| Program | Timing | Job | Public offer rule |
|---|---:|---|---|
| `brand_welcome_v1` | day 0 | set expectations and introduce clarity | no discount |
| `brand_welcome_v1` | day 3 | explain why one clear routine matters | no product outcome claim |
| `brand_welcome_v1` | day 10 | explain proof-before-promises | no invented evidence |
| `abandoned_cart_v1` | 2 hours | help a consented shopper resume | current price/availability only |
| `review_request_v1` | 5–21 days after shipment | request a factual experience | no medical-claim prompting |
| `replenishment_v1` | 28–45 days after capture | prompt a supply check | no automatic renewal |
| `winback_v1` | 90–180 days after latest capture | acknowledge changed needs | no login-inactivity targeting |
| `broadcast_v1` | named one-off | approved announcement | separate broadcast gate |

Win-back success is a captured return order, not an open or click. Withdrawal,
complaint, hard bounce, provider suppression, and replay behavior must be
tested before external delivery is enabled.

## Pricing and value capture

The provisional test is $44 for a one-time 30-day routine and $39 for a
controlled refill. These are not approved public prices.

For each candidate price, record:

`net revenue – landed COGS – pick/pack – shipping subsidy – payment fees –
expected refunds/returns – quality/compliance allocation – partner commission
= contribution`

Required decision rules:

- non-promotional contribution margin is at least 55% before acquisition;
- the first order cannot become contribution-negative after a discount;
- shipping thresholds use zone/weight evidence;
- partner commission is paid only on an approved base and remains reversible;
- subscription pricing waits for recurring-billing, cancellation, notice, and
  support evidence;
- price approval is recorded in `PRICING_APPROVAL_REF`.

The customer should feel value immediately as decision relief and a complete,
understandable experience—not points, BV, rank, or a discount maze.

## Partner and affiliate system

No legacy distributor, sponsor, customer, or genealogy record is automatically
eligible. An approved profile must accept the exact current partner terms and
disclosure versions. The commission rate has no default.

Captured payment creates one immutable `commission_earned` event. A refund
creates one immutable `commission_reversed` event. Neither path writes the
inherited MLM wallets. The balance projection must reconcile exactly to ledger
liability before activation.

Payout requests reserve available funds atomically. One named finance/admin
operator approves; a different named finance/admin operator records payment
with the external provider reference. Rejection releases the reservation.

Launch the partner channel only after direct customer conversion, contribution,
support burden, complaint rate, and 60-day repeat behavior are understood.
Partners are a scale channel, not the initial wedge.

## Fastest credible GTM

Use one channel first: founder-led direct recruitment in DFW.

1. Recruit 25 qualified interviews/signups from the exact segment.
2. Reach 100 qualified, consented prospects without paid acquisition.
3. After product and commerce approval, invite the first 30 customers.
4. Observe onboarding, adherence, support, refunds, safety reports, margin, and
   repeat behavior.
5. Scale only after two consecutive cohorts pass the operating gates.

Do not split the first learning cycle across national paid media, creators,
affiliates, associations, retail, and multiple product families.

## Founder outreach and PR

Founder outreach:

> I am building Upward for women who want a daily wellness routine but are
> exhausted by too many choices and vague promises. I would value 20 minutes
> to understand how you choose, what makes consistency hard, and what clear
> product information would look like to you. This is research—not a sales
> pitch.

PR narrative:

> Upward is betting that the next durable wellness brand will win through
> restraint: fewer decisions, plain-language information, and proof before
> promises.

The first media list should be local DFW wellness, business, women’s lifestyle,
and founder outlets. A press release waits for verified product evidence,
real availability, approved claims, final price, and a support contact. No
testimonial, customer count, outcome, manufacturing claim, or income example
is publishable without its evidence and permission record.

Press-kit minimum:

- founder biography and approved headshot;
- one-sentence company description and fact sheet;
- final product/label images;
- formula, manufacturer, and quality claims cleared for publication;
- approved price and availability;
- media contact and response owner;
- dated claim-evidence register.

## Scorecard

The primary KPI is **60-day second-purchase rate**:

`customers with a second captured order within 60 days of first capture ÷
customers whose first capture is at least 60 days old`

Initial internal scale threshold: 35%. It is a management threshold, not a
public claim.

Guardrails:

- contribution margin before acquisition;
- first-order conversion by qualified cohort;
- 30-day routine adherence;
- refund and dispute rate;
- adverse-event count and closure time;
- support contacts per order and first-response time;
- hard-bounce, complaint, suppression, and unsubscribe rate;
- ledger reconciliation variance;
- fulfillment on-time rate.

## Questions that were previously missing

1. Who owns each go/no-go decision by name, and who is the backup?
2. What exact evidence proves formula, identity, potency, contamination, lot,
   label, manufacturer, and claim readiness?
3. What is the adverse-event intake, escalation, reporting, and recall process?
4. What landed unit economics hold after returns, fraud, tax, support, and
   partner commission?
5. Which jurisdictions are saleable, taxable, shippable, and supportable?
6. What inventory, reorder point, shelf-life, lot traceability, and recall
   capacity exist?
7. Which words, images, testimonials, and partner statements require approval?
8. What are the payment dispute, refund, partial-refund, and chargeback SLAs?
9. What customer-service hours and response commitments can actually be kept?
10. What privacy requests, retention schedules, cookie choices, and deletion
    obligations apply?
11. What trademark, domain, image, label, and copy rights are documented?
12. What insurance covers product liability, cyber risk, and operations?
13. What failure triggers a launch pause, customer notice, or product recall?
14. How is the 60-day cohort denominator frozen and independently reconciled?
15. What capital and inventory exposure is acceptable before evidence supports
    a second cohort?

## Evidence references and activation

The release-readiness screen recognizes these non-secret evidence references:

- `PRODUCT_APPROVAL_REF`
- `CLAIMS_APPROVAL_REF`
- `PRICING_APPROVAL_REF`
- `FULFILLMENT_APPROVAL_REF`
- `LEGAL_APPROVAL_REF`
- `TAX_APPROVAL_REF`
- `SUPPORT_APPROVAL_REF`
- `PAYMENT_SANDBOX_APPROVAL_REF`
- `EMAIL_APPROVAL_REF`
- `PARTNER_APPROVAL_REF`
- `PAYOUT_APPROVAL_REF`
- `SUBSCRIPTION_APPROVAL_REF`
- `SUBSCRIPTION_PRICING_APPROVAL_REF`

A reference is a stable internal document or ticket identifier, not a secret
and not a substitute for the underlying evidence. Evidence readiness never
changes a feature flag. Activation is a separate, intentional production
release with smoke tests and a recorded owner decision.
