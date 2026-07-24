# 09 — THE COMPOUNDING ROADMAP
> **SUPERSEDED.** Use [`../MODERN-TARGET-ARCHITECTURE.md`](../MODERN-TARGET-ARCHITECTURE.md)
> and [`../PLAN-A-BRAND-GTM.md`](../PLAN-A-BRAND-GTM.md).


## The three highest-leverage next builds
1. **Sales-tax engine (G-02)** — Lens: Strategist · Gate G12 · Cast: Owner ("am I accruing liability on every sale?"). Home-state table week 1, TaxJar when >200 orders/mo. *Measured by: $0 untracked tax liability.*
2. **Real loyalty points ledger (G-07)** — Lens: Human · Gate G2 · Cast: Buyer ("why stay subscribed?"). Earn on paid orders, redeem as checkout credit via cart_compute; reuses the wallet pattern already proven. *Measured by: 90-day repeat-purchase rate.*
3. **UGC + review photos, then AI concierge (G-09 → roadmap)** — Lens: Builder · Gate G4 · Cast: Skeptic ("show me real people"). Photos on m_reviews; then a compliant AI recommender on quiz + order history. *Measured by: PDP conversion delta.*

## What compounds (the moat, and how it's measured)
- **The payout graph**: every referred paid order deepens distributor lock-in. *Metric: active earners/month, wallet balances paid out.*
- **First-party lifecycle data**: m_events + UTM + consent — retargeting and replenishment timing get sharper with every order. *Metric: replenishment email → reorder rate.*
- **Review corpus**: real-only reviews + (next) photos feed JSON-LD stars → free organic CTR. *Metric: approved reviews, organic sessions.*
- **The learning loop today is data-accumulation, not yet model-driven — honest.** The AI concierge (build #3) turns it into one.

## Management cadence
- **Weekly:** finance.php paid-revenue vs plan; top-3 drop-offs (add→checkout, checkout→paid, welcome→first reorder); payout requests fulfilled.
- **Monthly:** run the 5-Step Algorithm on our own ops — what do we DELETE this month? (First candidates: legacy dashboard/ G-13, unused admin panels.)
- **Quarterly:** are we still solving "never run out + get paid for friends," or drifting into features? Re-run the Twelve Gates.
- **Annually:** structural-gap scan — does SMS/subscription-commerce/creator-economy shift open a new gap to own?

## Standing rule
Re-run the Apex Protocol before every major feature and every launch. Evidence over confidence. UNSURE over fiction. Delete before you optimize.
