# Currency architecture — USD base, per-market point value

> **Superseded (2026-09-27).** The single ₦700 point value below was replaced by the two-rate model: a sales rate (Nigeria ₦1,500 per $1) for prices and a commission rate (₦1,000 per $1) for pay, with 1 PV = $1. Product prices and PV are in `docs/LAUNCH-CATALOGUE.md`. The code changes listed in section 6 are still required.

Decision (owner, 2026-09-24): the plan is denominated in USD; Nigeria gets a conversion rate.

This document records how that is implemented, and the one trap that must not be walked into.

---

## 1. The unit of the plan is a POINT, not a currency

One bottle = **25 PV = 25 CV**, in every market, forever. Points never convert.

Everything structural in the plan is expressed in points:
qualification thresholds, leg minimums, personal-volume tiers, binary rank caps, rank
qualification volume. Because these are points, they bind identically in every market
without a single FX lookup.

Only two things are cash, and they need a per-market table: **rank award amounts** and the
**minimum payout threshold**.

## 2. Each market has a price list and a POINT VALUE

| | USA | Nigeria |
|---|---:|---:|
| Retail per bottle | $39.95 | ₦25,000 |
| Member per bottle | $29.95 | ₦21,600 |
| Points per bottle | 25 | 25 |
| **Point value** | **$1.00** | **₦700** |
| CV in cash | $25.00 | ₦17,500 |
| CV as % of member price | 83% | 81% |

The CV/price ratio matching across markets is what makes one plan work in both.

## 3. THE TRAP — the point value is NOT the FX rate

The market FX rate is ~₦1,450/$1. The point value is **₦700**. These are different numbers
and conflating them is fatal:

| | Point value ₦700 (correct) | Point value ₦1,450 (FX rate) |
|---|---:|---:|
| CV per bottle | ₦17,500 | ₦36,250 |
| CV as % of a ₦21,600 sale | 81% | **168%** |
| Commission at a 50% cap | ₦8,750 | ₦18,125 |
| Margin after ₦7,600 landed cost | **+₦5,250** | **−₦4,125** |

Insolvent on the first sale. The point value is a **policy rate derived from the local price
list**, reviewed quarterly by the owner. It is not a feed, it does not track the naira, and
it must never be wired to one.

Nigerian prices are set for Nigerian purchasing power, roughly half the US price in real
terms. The commission per point must fall by the same factor, or the plan pays US-sized
commissions on Nigeria-sized revenue.

## 4. Caps must be in points

The coded caps are dollar amounts ($250 … $25,000) applied against naira CV. Simulated over
8,191 distributors, **zero centres hit a cap** — a rank-4 cap of $2,000 is ₦2.9m, or 166
bottles of matched leg volume. The rank caps are decorative at Nigerian price points.

Restated in points they bind identically everywhere:

| Rank | Cap (points) | = USA | = Nigeria |
|---|---:|---:|---:|
| 1 | 250 | $250 | ₦175,000 |
| 4 | 2,000 | $2,000 | ₦1,400,000 |
| 10 | 25,000 | $25,000 | ₦17,500,000 |
| 14 | 150,000 | $150,000 | ₦105,000,000 |

Ranks 11–14 are currently `null` (uncapped). They must be given finite values.

## 5. Pack ladder

| Pack | Bottles | Points | USA | Nigeria |
|---|---:|---:|---:|---:|
| Starter Kit | 0 | 0 | $19 | ₦5,000 |
| Essential | 3 | 75 | $89 | ₦64,800 |
| Builder | 6 | 150 | $179 | ₦129,600 |
| Business | 12 | 300 | $359 | ₦259,200 |
| Executive | 24 | 600 | $719 | ₦518,400 |
| Director | 48 | 1,200 | $1,439 | ₦1,036,800 |

## 6. Code changes required

`m/inc/compensation_close.php:387` and `:432` hardcode `$currency = 'USD'`. Every ledger row
and balance is written USD with no conversion layer. `compensation_payout_min()` defaults to
`50.0` — $50, which is ₦72,500 before a Nigerian distributor can withdraw anything.

Required:
1. A `m_markets` table: market code, currency, point value, payout minimum, effective_from,
   approved_by. Versioned like the plan — a point-value change is a plan change and needs
   maker-checker.
2. Orders store the naira amount, the point total, AND the point value in force at order
   time. The rate is frozen per order and never recomputed.
3. Compensation calculates entirely in **points**. Cash conversion happens once, at payout.
4. Binary caps and all thresholds re-expressed in points in `compensation_plan_rules()`.
5. Ranks 11–14 given finite caps.
6. `compensation_payout_min()` becomes per-market.

Hard invariant preserved: zero runtime DDL. All of the above ships as versioned,
checksum-locked migrations.
