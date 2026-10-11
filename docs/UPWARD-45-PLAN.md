> **Superseded by Upward 40** (40% ceiling, one monthly order, flat 8% binary, 5 unilevel
> generations, 2 mentorship levels). Plan file: `tools/plan_upward40.json`.

# Upward 45 — the recommended plan

The 2024 Infinity Reward System, kept intact, with five settings changed so total payout
never exceeds **45% of sales**. Plan file: `tools/plan_upward45.json`.

## Kept exactly as published

All 11 ways to earn. Every rank and rank name. Fast start 22%. Mentorship 20/10/5%.
Binary 4/6/10/14% by Smartship PV, weekly caps, UNLIMITED from Blue Diamond up.
Leadership match 10%/5%. Rank Advancement Bonus Star $25 → Senior Manager $250, paid
once, on the rank landed on. Lifestyle Multiplier $50 → $1,000. 2% Diamond pool. The
deck's rank thresholds (LTV / STV / max single leg).

## The five changes

| # | Setting | Published / coded | Upward 45 |
|---|---|---|---|
| 1 | How rank is earned | not stated (engine: lifetime) | **Re-qualified on the last 6 months of volume.** Highest rank kept as a title. |
| 2 | Unilevel depth | Gen 1 at Star Maker … gen 10 at Ambassador | **Unlocks 2–5 ranks sooner.** Gens 1–2 at Qualified Brand Partner, 3 at Star … 10 at Senior Executive. |
| 3 | Lifestyle Multiplier timing | 12 payments, reset 1 January | **One payment a month**, 12 a year |
| 4 | Ceiling | none | **Total payout ≤ 45% of sales, every period.** Volume commissions always pay in full; fixed-dollar rewards (Lifestyle, rank bonuses) wait for room. |
| 5 | Pricing | USD | ₦1,500/point to buy, ₦1,000/point in commission (decided) |

Also removed: the $1,000–$60,000 Director→Ambassador one-time awards that are in the old
engine but not in the published plan.

## What it pays (% of sales)

| Organisation | Lifetime | Worst month |
|---|---:|---:|
| Legacy (real, low activity) | 15.0 | 18.8 |
| Healthy, 5,000 people | 33.2 | 38.8 |
| Mature, 10,000, 3 years | 36.6 | 43.7 |
| Deep placement | 31.0 | 34.6 |
| Heavy autoship | 37.0 | 41.5 |
| Explosive growth | 41.1 | 45.0 |
| Boom, then bust | 35.9 | 45.0 |
| Five years | 23.8 | 33.0 |
| Small org, whales | 30.4 | 41.3 |
| Autoship + deep placement | 30.9 | 33.9 |
| 15,000 in 14 months | 44.4 | 45.0 |

Zero periods with a commission cut, in all runs including three extra random seeds.
Rewards wait only in the 15,000-in-14-months boom: the queue peaks near $279,000 at month
24 and drains after.

## Who gains

Compared with what the code pays today: **middle earners +63% to +72%**, the top 1%
−44% to −47%, total paid out −17% to −22%. The money that went to a handful of people as
unpublished big awards goes to the people doing the work, through earlier unilevel and
the Lifestyle Multiplier.

## Other markets

The ceiling is one number. South Korea caps payout at 35% of sales: set it to 35%. At that
level fixed-dollar rewards will wait more often; volume commissions still pay in full.

## Before it can run

Rank qualification must be built. The modern engine reads rank as an input, and the legacy
`user_rank_new.php` is in debug state. The model understates small, pack-heavy
organisations (real history paid about 64% of recorded sales), which is why the ceiling
is enforced in code rather than assumed.
