# Upward Compensation Plan V2 — the 50% plan

> **Superseded (2026-09-27)** by the Upward 40 Weekly plan (`tools/plan_upward40_weekly_v4.json`). Product list and prices: `docs/LAUNCH-CATALOGUE.md`.

Status: PROPOSAL for owner review. Not implemented. Supersedes nothing until approved.
Design rule: **total commissions never exceed 50% of commissionable sales.**

---

## 1. The one rule

> Every dollar of commissionable sales pays out **at most 50 cents** in total
> commissions — across every stream, every level, every rank, combined.

Guaranteed two ways:
1. **By design** — the rate tables below sum to 50%.
2. **By enforcement** — the weekly close totals all awards and, if they exceed
   50% of that period's sales, scales every award pro-rata so the ceiling holds.

Layer 2 exists because the binary pays at *every* qualified upline center.
Rates alone can never guarantee a ceiling in a binary. The close-level cap can.

---

## 2. The money structure — one number, not three

| Term | Definition |
|---|---|
| **Price** | What the customer pays. |
| **CV** (Commissionable Volume) | Product subtotal, **excluding shipping and tax**. All commissions are a % of CV. |
| **PV** (Personal Volume) | The CV of your *own* purchases. Used **only** for qualification thresholds — never for payout math. |

**CV = the product subtotal. PV = your share of it.** That is the whole system.

No separate BV table, no price-to-BV conversion ratio, no catalog policing.
"50% of CV" *is* "50% of sales", because CV is the sale.

### Catalog example

| Product | Price | CV | PV |
|---|---:|---:|---:|
| Apple Cider Vinegar Gummies | $24.95 | 24.95 | 25 |
| Daily Nutrition Multivitamin | $27.95 | 27.95 | 28 |
| Boost & Recovery Gummies | $29.95 | 29.95 | 30 |
| Blood Pressure Support | $39.95 | 39.95 | 40 |

---

## 3. Where the 50% goes

Two order types. They never both fire on the same order.

### A. Customer order (a retail customer buys)

| Stream | % of CV | Share of the 50% |
|---|---:|---:|
| Retail commission (to the sponsoring distributor) | 20.0% | 40% |
| Unilevel (depth, levels 1–7) | 15.0% | 30% |
| Binary team commission | 10.0% | 20% |
| Leadership Match | 3.0% | 6% |
| Rank award reserve | 1.5% | 3% |
| Global Leadership Pool | 0.5% | 1% |
| **TOTAL** | **50.0%** | **100%** |

### B. Distributor order (personal / autoship)

| Stream | First order | Reorder |
|---|---:|---:|
| Fast Start (to sponsor) | 15.0% | — |
| Fast Start Mentorship (3 levels up) | 5.0% | — |
| Unilevel (levels 1–7) | 15.0% | 15.0% |
| Binary team commission | 10.0% | 10.0% |
| Leadership Match | 3.0% | 3.0% |
| Rank award reserve | 1.5% | 1.5% |
| Global Leadership Pool | 0.5% | 0.5% |
| **TOTAL** | **50.0%** | **30.0%** |

**Reorders cost 30%, not 50%.** That 20-point gap is the margin engine:
recruiting is expensive once, retention is profitable forever.

---

## 4. Stream detail

### Unilevel — 15% over 7 levels

| Level | Rate | Requires |
|---|---:|---|
| 1 | 5.0% | Active (50 PV) |
| 2 | 3.0% | Rank 2 — Star |
| 3 | 2.0% | Rank 3 — Star Maker |
| 4 | 2.0% | Rank 4 — Manager |
| 5 | 1.0% | Rank 5 — Senior Manager |
| 6 | 1.0% | Rank 6 — Director |
| 7 | 1.0% | Rank 7 — Senior Director |
| | **15.0%** | |

(Down from 52% over 10 levels. Depth is now earned by rank, and the tail is finite.)

### Binary — 10% of the weaker leg

| Personal Volume | Rate on weaker leg |
|---|---:|
| 50 – 99 PV | 6% |
| 100 – 199 PV | 8% |
| 200+ PV | 10% |

Qualification: **250 CV in both legs + one active direct on each side.**
Unmatched volume carries forward. Weekly cap per center by rank
(Rank 1 $250 → Rank 10 $25,000). **No rank is uncapped** — the current plan
removes the cap at Rank 11+, which is the single largest tail risk; V2 caps
every rank.

### Fast Start — 15% + 5% mentorship

Paid once, on a new distributor's first order.

| Recipient | Rate |
|---|---:|
| Sponsor | 15.0% |
| Mentorship level 1 | 2.5% |
| Mentorship level 2 | 1.5% |
| Mentorship level 3 | 1.0% |
| | **20.0%** |

(Down from 30.01%. Recruiting weight reduced deliberately — income should
follow product movement, not signups.)

### Leadership Match — 3%

25% of the unilevel earned by your personal downline (generation 1, requires Rank 5),
10% (generation 2, requires Rank 9). Lands at ~3% of CV.

### Rank award reserve — 1.5%

Rank awards are **paid from this accrued reserve only.** An award vests when the
reserve covers it. This makes the rank program self-funding by construction —
today's $60,000 top award has nothing behind it.

### Global Leadership Pool — 0.5%

Shared monthly across Ranks 10–14, weighted 1 / 2 / 4 / 6 / 10.

---

## 5. Qualification thresholds (PV)

| Status | Requirement | Unlocks |
|---|---|---|
| Active | 50 PV / month | Unilevel level 1, retail commission |
| Qualified | 100 PV / month | Unilevel to your rank depth, binary at 8% |
| Leadership | 200 PV / month + 1 active direct per leg | Binary at 10%, leadership match |

---

## 6. Worked example — a $100 CV order

### Customer order, mature organisation

| Who | Stream | Amount |
|---|---|---:|
| Sponsor | Retail commission 20% | $20.00 |
| Upline L1 | Unilevel 5% | $5.00 |
| Upline L2 | Unilevel 3% | $3.00 |
| Upline L3 | Unilevel 2% | $2.00 |
| Upline L4 | Unilevel 2% | $2.00 |
| Uplines L5–L7 | Unilevel 1% each | $3.00 |
| Binary centers | Team commission | $10.00 |
| Gen 1 + Gen 2 leaders | Leadership match | $3.00 |
| (reserve) | Rank awards | $1.50 |
| (pool) | Global leadership | $0.50 |
| **TOTAL OUT** | | **$50.00** |
| **COMPANY KEEPS** | | **$50.00** |

Out of that $50 the company covers product cost (~$20–25), shipping (~$8),
payment processing (~$3) — leaving roughly **$14–19 for overhead and profit.**

### Distributor reorder, $100 CV

Total out **$30.00** — company keeps **$70.00**. This is where the business makes money.

---

## 7. What changes from the current plan

| | Current | V2 |
|---|---:|---:|
| Theoretical max payout | **105.81% of BV** | **50% of CV — hard ceiling** |
| Unilevel | 52% over 10 levels | 15% over 7 levels |
| Fast start + mentorship | 30.01% | 20% |
| Binary | 14%, **uncapped at Rank 11+** | 10%, **capped at every rank** |
| Rank awards | Unfunded promise | Funded from a 1.5% reserve |
| Solvency guarantee | None | Pro-rata cap at the weekly close |
| BV policing needed | Yes (unenforced) | **No — CV is the sale** |

---

## 8. Legal note

1,701 existing distributors are on the current plan. Rate changes are a
contract and disclosure matter — grandfather existing members and apply V2 to
new enrollments, or re-paper with a notice period. Route through the counsel
already engaged on the incident.

---

# PART 2 — Packs, caps, and moving the existing distributors

## 9. Packs — the simplification

Stop explaining percentages. Sell **four things**. Each has a fixed price, a
fixed CV, and a fixed, printable payout.

| Pack | Price | CV | PV | Status it grants |
|---|---:|---:|---:|---|
| **Starter** | $99 | 99 | 99 | Active + Qualified |
| **Builder** | $249 | 249 | 249 | Qualified |
| **Pro** | $499 | 499 | 499 | Leadership qualified immediately |
| **Monthly Autoship** | $99 | 99 | 99 | Keeps you Qualified every month |

Because CV = price, every payout is a fixed dollar amount you can print on a card:

| Stream | Starter | Builder | Pro |
|---|---:|---:|---:|
| Fast Start → sponsor | **$14.85** | **$37.35** | **$74.85** |
| Mentorship (3 levels up) | $4.95 | $12.45 | $24.95 |
| Unilevel (7 levels) | $14.85 | $37.35 | $74.85 |
| Binary team | $9.90 | $24.90 | $49.90 |
| Leadership Match | $2.97 | $7.47 | $14.97 |
| Rank reserve | $1.48 | $3.74 | $7.48 |
| Global pool | $0.50 | $1.25 | $2.50 |
| **TOTAL OUT** | **$49.50** | **$124.50** | **$249.50** |
| **COMPANY KEEPS** | **$49.50** | **$124.50** | **$249.50** |

**Monthly Autoship $99** → $29.70 out, **$69.30 kept (30%)**.

### Why packs make it simple

- **One sentence to a recruit:** "Enroll someone on Builder, you earn $37.35."
- **No PV math.** The pack sets your status. Buy Starter → you're Qualified.
- **No catalog drift.** Four price points to govern instead of 43 products.
- **Fixed cards.** The payout table is printable and never needs recalculating.

Individual products still sell at retail (20% to the sponsor) — packs are the
*distributor* path, products are the *customer* path.

---

## 10. The caps — all four layers

The ceiling is enforced four times, innermost to outermost. Any one failing
still leaves three.

### Layer 1 — Binary cap per center, per week, by rank

Today Ranks 11–14 are **uncapped**. That is the single largest tail risk in the
current plan. V2 caps every rank:

| Rank | Title | Weekly binary cap |
|---:|---|---:|
| 1 | Distributor | $250 |
| 2 | Star | $500 |
| 3 | Star Maker | $1,000 |
| 4 | Manager | $2,000 |
| 5 | Senior Manager | $3,000 |
| 6 | Director | $5,000 |
| 7 | Senior Director | $7,500 |
| 8 | Executive | $10,000 |
| 9 | Senior Executive | $15,000 |
| 10 | Diamond | $20,000 |
| 11 | Blue Diamond | $25,000 |
| 12 | Black Diamond | $35,000 |
| 13 | Crown Diamond | $50,000 |
| 14 | Crown Ambassador | **$75,000** |

### Layer 2 — Stream rates
The tables in Part 1. They sum to exactly 50%.

### Layer 3 — Per-order ceiling
No single order may pay out more than 50% of its own CV, regardless of how many
upline centers it passes through.

### Layer 4 — Period pool cap (the backstop)
At the weekly close: `pool = period sales × 50%`. If total awards exceed it,
**every award is scaled pro-rata** and the factor is stamped on the period
record and shown on the finance dashboard.

**Layer 4 is the only one that is mathematically unbeatable**, because binary
pays at every qualified upline center — ten centers could each pay 10%. Rates
can never guarantee a ceiling in a binary. A total can.

---

## 11. Moving the 1,701 existing distributors

### The number that decides everything

Before choosing a path, pull one figure: **how many of the 1,701 earned
anything in the last 90 days?** In most legacy MLM books it is under 5%. The
migration is only as hard as the count of *active earners* — everyone else
simply enrolls into V2 with nothing to lose.

### The three options

**Option 1 — Grandfather (do not do this).** Existing members keep the old plan,
new members get V2. You then run two engines forever, and the one you keep
running is the insolvent one. It leaves the entire legacy base uncapped.

**Option 2 — Hard cutover.** Everyone moves on a date with contractual notice.
One plan, solvency fixed immediately — but maximum backlash and legal exposure.

**Option 3 — Hold-harmless transition. ← recommended**

1. Everyone moves to V2 on a set date.
2. For a **6-month window**, the close calculates **both** plans in shadow.
3. If a distributor would have earned more under V1, the difference is paid from
   a **transition reserve**.
4. The window sunsets. V1 is switched off permanently.

Nobody loses money on day one, so backlash stays small; you get to one plan
immediately; and the cost is bounded, budgeted, and visible every week.

**The engine already supports this.** `compensation_close_calculate()` resolves
rules via `compensation_plan_rules_for_period()` and stamps `plan_version` on
every period — so running V1 and V2 side by side is a supported operation, not
a rewrite.

### Sequence

| Step | Action | Owner |
|---|---|---|
| 1 | Count active earners, last 90 days | Data |
| 2 | Size the transition reserve from that count | Finance |
| 3 | Counsel reviews V2 + notice period | Legal |
| 4 | Ship V2 behind a flag; run shadow-only for 4 weeks | Engineering |
| 5 | Compare V1 vs V2 per distributor; publish the delta | Finance |
| 6 | Notice period, then activate V2 + hold-harmless | Owner |
| 7 | Sunset V1 at month 6 | Owner |

Step 4 is the important one: **shadow mode means you see every distributor's
V1-vs-V2 delta before a single person is affected.**

---

# PART 3 — Nigeria launch (grounded in real supplier cost)

*Supersedes the earlier Part 3, which used a guessed FX rate and invented pack prices.*

## 12. The real inputs

**Exchange rate:** plan at **₦1,815/USD** (conservative end of the ₦1,715–1,815
working band). Price in Naira; hold USD costs at the high end so FX moves
against us don't break the model.

**Supplier — Shandong Health Biotech Co., Ltd.** (PI H20260730-S, 2026-07-30,
FOB Qingdao, 50% T/T advance + 50% before shipment, lead time 30–45 days):

| Product | Caps/bottle | FOB cost |
|---|---:|---:|
| CardioFlow | 60 | $3.00 |
| CellifeIQ | 30 | $2.00 |
| UroBalance | 60 | $2.00 |
| PressBalance | 60 | $3.00 |
| VitaMale | 60 | $3.00 |

MOQ 500 bottles per SKU. Order total $6,500 / 2,500 bottles. **Average $2.60.**
All modelling below uses **$3.00 (worst case)**.

## 13. The PV anchor — derived, not invented

Starter at ₦70,000 for 2 bottles = **₦35,000 per bottle**. Entry qualification
at 50 PV = one bottle. Therefore:

> **1 PV = ₦700.  One bottle = 50 PV = ₦35,000.**

Both owner constraints resolve to the same anchor. Nothing here is arbitrary.

## 14. The pack ladder

The **business kit is non-commissionable** — commissions are paid on product PV
only. This is industry standard and keeps commission off the signup fee.

| Pack | PV | Bottles | Product ₦ | Kit ₦ | **Price** |
|---|---:|---:|---:|---:|---:|
| **Starter** | 100 | 2 | ₦70,000 | ₦5,000 | **₦75,000** |
| **Builder** | 250 | 5 | ₦175,000 | ₦5,000 | **₦180,000** |
| **Pro** | 500 | 10 | ₦350,000 | ₦5,000 | **₦355,000** |
| **Monthly Autoship** | 50 | 1 | ₦35,000 | — | **₦35,000** |

### Commission paid per pack (on product PV only)

| Stream | Starter | Builder | Pro |
|---|---:|---:|---:|
| **Fast Start → sponsor** | **₦10,500** | **₦26,250** | **₦52,500** |
| Mentorship (3 up) | ₦3,500 | ₦8,750 | ₦17,500 |
| Unilevel (7 levels) | ₦10,500 | ₦26,250 | ₦52,500 |
| Binary team | ₦7,000 | ₦17,500 | ₦35,000 |
| Leadership Match | ₦2,100 | ₦5,250 | ₦10,500 |
| Rank reserve | ₦1,050 | ₦2,625 | ₦5,250 |
| Global pool | ₦350 | ₦875 | ₦1,750 |
| **TOTAL OUT** | **₦35,000** | **₦87,500** | **₦175,000** |

## 15. Qualification — two tiers only

| Status | PV/month | ₦/month | Bottles | Unlocks |
|---|---:|---:|---:|---|
| **Active** | 50 | ₦35,000 | 1 | Retail commission, unilevel L1–L3, binary 6% |
| **Qualified** | 100 | ₦70,000 | 2 | Full unilevel depth, binary 10%, leadership match |

Binary rate: **50–99 PV → 6% · 100+ PV → 10%.** Two tiers, not three.
The Starter pack makes you Qualified in month one.

## 16. Margin check — does 50% survive?

Conservative: FOB $3.00 × 1.8 landed multiplier × ₦1,815.

| | Starter ₦75,000 | Autoship ₦35,000 |
|---|---:|---:|
| Landed product cost | ₦19,602 (26%) | ₦9,801 (28%) |
| Commission | ₦35,000 (47%) | ₦10,500 (30%) |
| **Contribution left** | **₦20,398 (27%)** | **₦14,699 (42%)** |

**Yes — 50% survives, because Chinese FOB cost is only ~26% of the Nigerian
retail price.** Note the shape:

- **Enrollment leaves 27%** — the growth cost.
- **Reorder leaves 42%** — the profit engine.

The business gets *more* profitable as reorder volume outgrows enrollment
volume. That is the correct direction, and it is the opposite of the current
plan, which gets *less* solvent as the org matures.

Out of the remaining contribution: NAFDAC amortisation, Lagos warehousing and
last-mile delivery, Paystack/Flutterwave fees (~1.5%), admin, and profit.

## 17. Landed multiplier — the one number to confirm

Everything above rests on **FOB × 1.8** for freight, duty, VAT, clearing and
inland transport to Lagos. Sensitivity on the Starter pack:

| Landed multiplier | Landed cost (2 btl) | Contribution left |
|---|---:|---:|
| × 1.6 | ₦17,424 | ₦22,576 (30%) |
| × 1.8 | ₦19,602 | ₦20,398 (27%) |
| × 2.0 | ₦21,780 | ₦18,220 (24%) |

Even at ×2.0 the model holds. **Get the real figure from a Lagos clearing agent
against the actual HS code** — it is the last variable that can move the plan.
