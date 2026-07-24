# 03 — THREE-LENS AUDIT (evidence-based verdicts)
> **HISTORICAL SNAPSHOT.** It is not a release verdict. See
> [`../CURRENT-SYSTEM.md`](../CURRENT-SYSTEM.md).


## Lens 1 — The Builder
1. **Serving the job?** The 70-file `m/` storefront serves it end-to-end. The 1,698-file legacy `dashboard/` does NOT serve the D2C job — it's the inherited MLM back office (distributor logins). Kept for the 1,701 distributors; explicitly out of the D2C surface. *Delete-candidate at the repo level, deferred: G-13.*
2. **Knowledge at contact:** session captures ?ref= + UTM first-touch on arrival (lib.php:12–38); logged-in checkout prefills identity + saved address; quiz personalizes recommendations. Could know more (browse history → PDP recs) — roadmap.
3. **Adapts to the individual?** Partially — quiz-driven recs, referral-aware pricing banner, per-product brand theming. No per-user model. Roadmap item, not launch-gating.
4. **Latency/friction/dead-ends:** every "no" path leads somewhere (empty cart → concierge/shop; canceled sub → reactivate link; declined verify → resend; refund → honest ledger). Dead-end sweep in Proof doc — none found on critical journeys.
5. **Learning loop:** m_events + UTM + consent ledger accumulate first-party data nightly via cron; no model training (single-tenant, no leakage risk). Honest: this is *data accumulation*, not yet *learning* — roadmap.
6. **Manual→auto:** shipping emails auto-queue on status change; commission auto-credits/reverses; replenishment/review/birthday emails self-generate. Still manual: payout fulfilment (G-08), tax (G-02).
7. **1000× load:** UNSURE — no load test run (G-06). Mitigations present: single mpm_prefork tuned container, indexed keys on hot tables, no N+1 on listings. First bottleneck likely MySQL on cart_compute product() calls; plan in ledger.
8. **Harder to copy with use:** payout graph + attribution history + first-party consent/event data compound; brand + 1,701-distributor network is the true moat.

**Builder verdict:** *Alive at the commerce layer (self-generating lifecycle, self-crediting money flow), data-accumulating but not yet self-learning. Far beyond "static tool"; short of "compounding AI."*

## Lens 2 — The Strategist
1. **Optimizing for:** collected revenue + LTV (finance dashboard separates paid vs reserved; subscription run-rate on admin/finance.php) — not vanity counts.
2. **Really hired to do:** autopilot wellness + side income. Both engines wired.
3. **Incrementality:** UNSURE — no holdouts; UTM attribution gives channel ROI only. Acceptable pre-launch.
4. **Post-sale loop engineered:** yes — 3-touch welcome, replenishment, review-request, win-back, birthday, referral card on thankyou, subscription default. This is the strongest part of the build.
5. **Unit economics today:** retail − 60% wholesale − 15% commission ≈ 25% gross before shipping subsidy; free-ship threshold $99 protects it. Healthy at seeded prices.
6. **Pricing ethical & value-tied:** market-band prices; 20% S&S rewards commitment; no fake urgency, no fake scarcity (toasts disabled until real data).
7. **Copy-resistance:** the richest competitor can copy the store in a week — they cannot copy 1,701 distributors with real wallet balances and a payout history. The moat is the *paid network*.
8. **Truth out-earning:** fabricated testimonials removed; unpaid orders say so; refunds reverse commissions. Trust compounds with the distributor network — they only stay if the wallet is real.

**Strategist verdict:** *Pointed at real money with the loop engineered; needs live payment keys + tax decision to start proving LTV:CAC.*

## Lens 3 — The Human (fears + proof per cast member: see 00_VISION.md table)
Battery highlights:
- **Feel understood, not processed:** quiz asks goals before selling; cancel flow asks "what's the main reason?" and offers keep-subscription; out-of-stock says "back soon," not an error.
- **Smallest trust-builder:** the reserved-order email that says *you have NOT been charged*. **Smallest trust-killer (removed):** fake "Paula D." testimonials.
- **After yes:** confirmation → tracking → review ask → replenishment. **After no:** abandoned email (2h) → win-back (60d); cancel → reactivate path; every one lands somewhere.

**Human verdict:** *Every cast member has a served path; the regulator-facing surfaces (FDA/FTC/CAN-SPAM/consent) are the most complete part of the product.*

## The Twelve Gates
| Gate | Verdict | Evidence |
|---|---|---|
| G1 irreducible need | YES | 00_VISION |
| G2 exponential value exchange | YES | 20% S&S + 15% real cash vs. market prices |
| G3 Working Backwards | YES | press release + honest FAQs written |
| G4 structural gap | YES | Continuity + Democratization |
| G5 every requirement questioned | YES | supplement-facts, SMS, points DEFERRED with reasons (not built empty) |
| G6 non-essential deleted | PARTIAL | storefront yes (junk SKUs hidden, dead copy stripped); repo carries 1,698 legacy files (G-13) |
| G7 simplified | YES | one cart_compute source of truth; 30-second store comprehension |
| G8 accelerated | YES | quiz→rec < 2 min; shop→reserved order < 5 min (K2 #1) |
| G9 automated last | YES | lifecycle automation sits on proven manual flows; all reversible |
| G10 marketing matches reality | YES | drift table fully resolved (00_VISION) |
| G11 value < 5 min | YES | K2 journey 1 |
| G12 unit economics healthy | YES (at seeded prices) | Strategist #5 |

## Score: **78/100 — YELLOW (GO once owner keys land)**
Conception 34/40 · Engineering 31/40 (−tests/CI, −tax, −load-proof) · Launch 13/20 (−payment keys, −email key, −rotation).

## Lens disagreements mined → resolutions
1. *Builder wants points/loyalty engine; Human bans dead promises; Strategist wants retention lift.* → **Resolution:** dead copy removed NOW; real points ledger is Roadmap #2 — honest + lifetime value.
2. *Strategist wants subscribe-default (LTV); Human fears trap-feeling.* → **Resolution:** default ON + "skip or cancel anytime" adjacent + genuinely 1-click cancel online. Honest + instant.
3. *Builder wants social-proof toasts (conversion); Human/regulator ban fabricated data.* → **Resolution:** engine stays OFF until wired to real m_orders (G-14).
4. *Strategist wants reserve orders (capture demand pre-keys); Human bans fake receipts.* → **Resolution:** reserve stays but says "not charged" everywhere — demand capture without deception.
