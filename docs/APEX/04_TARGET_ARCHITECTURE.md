# 04 — TARGET ARCHITECTURE (the perfect version, concretely) + delta

Stack reality: procedural PHP 7.4 + MySQL 8 on Railway. The target below is the best *honest* version of THAT stack — not a rewrite fantasy. (A rewrite was Questioned and Deleted: it would delay revenue by months for zero customer-visible value.)

## Modern architecture bar → current delta
| Bar | Target | Now | Delta |
|---|---|---|---|
| Input validation at boundaries | every public POST validated + CSRF + rate-limited | CSRF on all POSTs; rate limits on login/register/forgot/lead/checkout/payout/addr/resend; filter_var email checks | ✓ met |
| Single source of truth per concern | cart math = cart_compute; email = mail_enqueue; money = m_commissions/ledgers | same | ✓ met |
| Multi-step writes | transactions | sequential writes with idempotency guards (stock_applied claim, dedupe keys, status guards) instead of transactions | G-11: wrap create_order in a transaction (P3) |
| Ownership isolation at data layer | every customer read scoped | subs_owned/address_owned/order own-check/thankyou owns-gate | ✓ met |
| Side effects retried + idempotent | queue with retries/dead-letter; idempotent webhooks | m_email_queue 4-attempt→failed (dead-letter=status), dedupe keys everywhere; PayPal capture idempotent; **no inbound webhook** | G-04: PayPal PAYMENT.CAPTURE.COMPLETED webhook (P1 once live) |
| Fail-fast env validation | startup validator | graceful-degrade instead (deliberate: features dormant, site never down) | G-10: add /health.php?deep=1 env report (P3) |
| Observability | structured logs, error tracking, alerts | Railway logs + /health.php + finance dashboard; no error tracker | G-06b: Sentry-for-PHP or log-to-table (P2) |
| CI gates | lint+tests on PR | none | G-05: GitHub Action `php -l` sweep + smoke curl (P2, 1 hr) |
| Reversible migrations | idempotent | all schema changes are idempotent ALTER-if-missing at boot | ✓ met (pattern: orders_db) |
| Rollback | documented | Railway redeploy of previous commit; DB additive-only | ✓ acceptable |

## Modern experience bar → ✓ met (evidence in Proof doc)
Value <5 min ✓ · no card wall ✓ · no dead ends ✓ · loading/empty/error states ✓ · honest copy ✓ · mobile-responsive theme ✓ · **speed budget UNSURE** (no p95 measurement — G-06).

## Modern AI/agent bar
Product uses no runtime AI today (quiz is rules-based — deliberate, deterministic, zero hallucinated health claims). AI concierge = Roadmap #3 with compliance guardrails (structure/function claims only, human-reviewable templates).

## Future-proof bar
- Payments behind `PAYMENT_PROVIDER` + pay.php interface (Stripe reserve exists) ✓
- Email behind resend_send() single function — swappable ✓
- Data exportable: leads CSV ✓; orders export → G-15 (P3)
- Docs current: this APEX pack + .env.example ✓
- 10× load headroom: UNSURE → G-06 plan (P2)
