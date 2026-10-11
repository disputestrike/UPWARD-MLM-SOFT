> **Superseded 2026-09-25.** This fixes the plan *as coded*. The 2024 published deck shows
> the code is not the plan the field was sold — see `COMP-PLAN-DECK-VS-CODE.md`.

# The plan you have, fixed — side by side

Recommendation: **keep the plan.** Every stream, every rate, every rank name and every
award amount your distributors know stays exactly as it is. Four changes stop it from
ever paying out more than 50% of sales.

None of the four touches any of your 1,701 existing distributors today. The rank-award
and binary-cap changes start at Diamond (rank 10), and the highest rank anyone has ever
reached is Senior Director (rank 7).

Every number here comes from `tools/comp_plan_sim.py`, which runs the whole plan — all
streams at once — on a growing synthetic organisation using the coded rates and the
legacy rank engine's real qualification rule. Reproduce any row with the commands at the
end.

---

## The plan, stream by stream

| Stream | Today | Fixed |
|---|---|---|
| Fast start | 22.23% of activation volume | **same** |
| Mentorship | 20% / 10% / 5% of fast start, 3 generations | **same** |
| Retail | 20% | **same** |
| Binary | 4 / 6 / 10 / 14% by personal PV, weaker leg, 250/250, one active direct each side | **same** |
| Binary cap, ranks 1–10 | 250 → 25,000 points/week | **same** |
| Binary cap, ranks 11–14 | **none — unlimited** | 30,000 / 35,000 / 40,000 / 50,000 points/week |
| Unilevel | 10 levels, 52%, depth unlocked by rank | **same** |
| Leadership match | 10% (rank 5+), 5% (rank 9+) | **same** |
| Rank ladder | 14 ranks, Brand Partner → Upward Crown Ambassador | **same** |
| Rank awards, Star → Senior Executive | $25 → $3,000, lump sum | **same** |
| Rank awards, Diamond → Ambassador | $6,000 → $60,000, lump sum | **same amounts**, paid monthly while you hold the rank (see change 2) |
| Global pool | 2%, ranks 10–14 | **same** |
| Ceiling on total payout | **none** | 50% of sales, every stream included (see change 3) |
| Pricing | USD, BV = dollars | ₦1,500 per point to buy, ₦1,000 per point in commission |

---

## The four changes

### 1. Cap the binary at ranks 11–14

Today ranks 11–14 have no binary cap at all, so one leader's weekly binary can be any
size. Give them a ceiling like every other rank: 30,000 / 35,000 / 40,000 / 50,000
points a week.

### 2. Pay the top five awards while the rank is held

The Diamond-and-above awards keep their exact amounts. They are paid monthly instead of
in one lump, and each month's payment requires still holding the rank on the last 36
months of volume:

| Rank | Award | Paid over |
|---|---:|---:|
| Diamond | $6,000 | 6 months |
| Blue Diamond | $10,000 | 8 months |
| Black Diamond | $15,000 | 12 months |
| Crown Diamond | $30,000 | 12 months |
| Upward Crown Ambassador | $60,000 | 12 months |

Someone who hits Crown Diamond and keeps building collects all $30,000. Someone who hits
it and stops collects what they earned while they held it.

**Why this is the change that matters.** Rank awards are the single largest cost in the
plan: **27–43% of commissionable volume at maturity**, more than binary and unilevel
combined. Ranks are earned on lifetime volume, which only grows, so the awards keep
arriving forever — including after a business has stopped growing. That is exactly how
the plan pays more than it takes in. A 36-month window forfeits about half as much as a
12-month window at identical safety, so it is the gentlest version that works.

### 3. A hard ceiling: total payout never exceeds 50% of sales

Every stream, rank awards included, capped at 50% of sales in every period.
Commissions — fast start, mentorship, binary, unilevel, leadership, pool — **always pay
in full.** Rank-award instalments pay from whatever room is left under the ceiling, and
any remainder waits, in order, for the next period.

An earlier version scaled everyone's commission down when the ceiling was hit. In a
small organisation — Upward's situation at restart — one Diamond instalment against a
thin month cut everyone's cheque to 56% that week. Letting awards wait instead of
cutting commissions removed that entirely: **zero commission cuts in all 35 runs.**

### 4. Two-rate pricing (already decided)

Products are priced at ₦1,500 per point; commissions are paid at ₦1,000 per point.
Commissionable volume is two-thirds of what the company collects, so a plan paying 60%
of volume is paying 40% of sales. This alone brings today's plan to roughly 38–53% of
sales on average. Changes 1–3 deal with the spikes and the unbounded tail.

---

## Side by side, eleven organisations

Payout as % of **sales**. "Earn less" and "middle" compare the same people under both
plans. "Middle" is the band between the top 10% and the median of earners. "Cuts" is
the number of periods in which anyone's commission was reduced.

| Organisation | Today: lifetime | Today: worst month | Fixed: lifetime | Fixed: worst month | Earn less | Middle | Top 1% | Cuts |
|---|---:|---:|---:|---:|---:|---:|---:|---:|
| Legacy (the real, low-activity business) | 20.7 | 86.7 | 18.9 | 35.3 | 0.1% | 0% | −18% | 0 |
| Healthy — 5,000 people | 40.0 | 56.2 | 33.7 | 40.3 | 1.4% | 0% | −28% | 0 |
| Mature — 10,000, 3 years | 46.7 | 61.1 | 40.6 | 47.0 | 1.9% | 0% | −18% | 0 |
| Deep outer-edge placement | 37.7 | 49.9 | 31.2 | 36.1 | 1.5% | 0% | −31% | 0 |
| Heavy autoship | 49.3 | 60.9 | 41.3 | 46.5 | 3.5% | 0% | −22% | 0 |
| Explosive growth | 51.2 | 66.5 | 44.4 | 49.7 | 1.6% | 0% | −20% | 0 |
| **Boom, then bust** | 42.3 | **108.5** | 37.5 | 50.0 | 1.3% | 0% | −16% | 0 |
| Five-year horizon | 37.5 | 62.2 | 26.7 | 37.2 | 2.0% | 0% | −42% | 0 |
| Small org, few whales | 37.4 | 57.9 | 31.1 | 39.3 | 4.1% | 0% | −45% | 0 |
| Autoship + deepest placement | 44.9 | 53.8 | 37.1 | 41.0 | 4.4% | 0% | −19% | 0 |
| Hyperspike — 15,000 in 14 months | 59.6 | 70.5 | 49.4 | 50.0 | 21.2% | −5.7% | −21% | 0 |

Across four different random organisations for each of the six standard scenarios, the
fixed plan's worst lifetime was 46.0% of sales and its worst month exactly 50.0%. Today's
plan reached **164.5% of sales** in one month on one of them.

### What "boom, then bust" shows

This is the bankruptcy pattern, made concrete. Recruiting stops and activity collapses,
but lifetime titles are already banked, so awards keep firing against a shrinking month.
Today's plan pays **108.5% of that month's sales** — more money out than came in. The
fixed plan pays 50.0%, with nobody's commission cut.

---

## Who pays for the fix

**The top 1% — nobody else.** Their earnings fall 16–45%, because they are the people who
collected the large lump awards. 96–99% of earners earn the same or more, and the middle
is untouched in ten of eleven organisations.

The exception is the hyperspike: 15,000 people in 14 months with 90% buying every month.
There, every commission still pays in full, but so many people reach the upper ranks at
once that some awards queue. The middle's earnings fall 5.7%, mostly small awards
waiting. Run for 30 months, that queue peaks at about $156,000 and settles to a steady
$60–75,000 — roughly a month of awards rolling through. It is a wait, not a growing debt.

---

## What the field is told

> Nothing about how you earn changes. Every rate, every rank, every award amount stays.
> The top five awards — Diamond and up — are now paid monthly while you hold the rank,
> so the company can always afford them.

The leaders who will feel it are the handful who reach Diamond. Nobody is there today.

---

## Honest limits

- **This is a model, not a forecast.** It uses synthetic organisations. The legacy
  scenario runs about 2.7× more active than Upward actually was ($231,000 of simulated
  volume against $84,718 real), so treat it as directional.
- **The rank rule has to be rebuilt before any of this runs.** The modern engine reads
  rank as an input and has no qualification logic. The legacy engine,
  `user_rank_new.php`, is in debug state: its query is hardcoded to one user (line 6),
  every lesser leg is overwritten with 1,860 (line 50), and it stops at `die;` (line 190)
  before writing any rank. Rank 6's threshold also reads 7,000 while its cap reads 5,000.
- **The rank rule was reconstructed from that debug file.** Where the legacy code was
  ambiguous — mainly whether "lesser leg" meant lifetime or unflushed volume — the
  simulator uses lifetime, the reading under which today's plan is most expensive.
- **A correction to earlier figures.** The "75,556 rank achievement records" cited in
  `STATE-OF-THE-BUSINESS.md` are 75,299 duplicate Manager rows for the root admin account
  `123456`, created by a runaway loop from November 2023 to April 2025. Real rank history
  is 71 people across about 257 rows.
- **Retail commission is not modelled** — historically every sale went out at
  distributor price, so it was effectively zero.

---

## Reproduce

```
python tools/comp_plan_sim.py --plan old --scenario all
python tools/comp_plan_sim.py --plan-file tools/plan_fixed_final.json --scenario all --compare old
python tools/comp_plan_sim.py --plan-file tools/plan_fixed_final.json \
    --scenario bust,long60,whales,autodeep,hyperspike \
    --scenario-file tools/scenarios_hostile.json --compare old
```

Add `--seed N` to test a different random organisation, `--json` for machine-readable
output.
