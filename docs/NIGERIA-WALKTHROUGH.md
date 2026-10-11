# Upward Nigeria — the complete walkthrough

> **Superseded (2026-09-27).** The products and prices here are out of date. The launch line is the six Shandong products in `docs/LAUNCH-CATALOGUE.md` ($30 retail / $25 member / 25 PV; Nigeria ₦45,000 / ₦37,500).

From what exists today, to what we propose, to how a distributor actually orders
and how we know the money is real.

---

# PART 1 — The compensation plan TODAY

Reverse-engineered from the legacy commission cron and historical ledger. Eight streams:

| Stream | What it pays |
|---|---|
| Fast Start | 22.23% of activation BV to the sponsor |
| Fast Start Mentorship | 20% / 10% / 5% **of the fast start**, 3 levels up |
| Retail | 20% of net merchandise sales |
| Binary | 4 / 6 / 10 / 14% of the **weaker leg**, by personal PV |
| Unilevel | 10 levels: 5,5,**7**,5,5,5,5,5,5,5 = **52%** |
| Leadership Match | 10% (gen 1) / 5% (gen 2) of downline unilevel |
| Rank Awards | $25 (Star) to **$60,000** (Crown Ambassador), 14 ranks |
| Global Pool | 2% of monthly BV across ranks 10-14 |

## Why it cannot go live

**1. It can pay more than it earns.** Measured off the actual rule table:

    Unilevel 52% + Leadership 7.8% + Binary 14% + Pool 2%   = 75.80% of BV
    + Fast start 22.23% + Mentorship 7.78%                  = 105.81% of BV

**2. It is back-loaded — it breaks exactly when you succeed.**

| Organisation maturity | Unilevel + Leadership cost |
|---|---:|
| Early (most uplines rank 0-2) | **0%** |
| Growing (a few leaders) | **17%** |
| Mature (deep rank stack) | **59.5%** |

You look profitable for a year or two, then the plan eats the company.

**3. Binary is uncapped at Rank 11+.** Every other rank has a weekly ceiling. The
top four do not. Unlimited liability.

**4. BV is unguarded.** `product_validate()` requires only `bv > 0`. Nothing ties
BV to price — and the legacy catalog had **BV = price**, meaning payout up to
105% of revenue.

**5. Rank awards are unfunded.** $60,000 promised at the top, no reserve behind it.

**6. No solvency guard anywhere.** No ceiling, no breakage, nothing.

---

# PART 2 — The proposed plan

## The one rule

> **Total commissions never exceed 50% of CV (Commissionable Volume).**

**Not 50% of retail.** This is the highest-stakes definition in the plan:

| Reading | On a 64,800 pack | Verdict |
|---|---|---|
| 50% of **CV** | 26,250 = **40.5%** of money received | Industry standard (40-45%) |
| 50% of **retail** | 37,500 = **57.9%** of money received | Impossible |

Benchmarks: Nu Skin ~42% of commissionable sales (10-K); Herbalife 32.7% of net
sales (FY2024); MLM.com: 40-45% standard, above 50% "very hard to sustain."

## The money words, defined once

| Term | Meaning |
|---|---|
| **Retail price** | What a non-distributor customer pays. N25,000. |
| **Member price** | What a distributor pays. N21,600 (20% off). |
| **PV** (Point Value) | Qualification unit. 35 PV per bottle. Never expires. |
| **CV** (Commissionable Volume) | What commission is calculated on. PV x N500 = N17,500. |

## How the 50% is enforced — four layers

1. **Binary cap per centre, per week, by rank** — and unlike today, **every rank
   is capped**, including the top four.
2. **Stream rates** summing to 50% on paper.
3. **Per-order ceiling** — no single order pays more than 50% of its own CV.
4. **Period pool cap at the weekly close** — total awards vs CV x 50%; if over,
   every award scales pro-rata and the factor is recorded and displayed.

Layer 4 is the only mathematically unbeatable one, because the binary pays at
*every* qualified upline centre. Rates can never guarantee a ceiling in a
binary. A total can.

## Allocation of the 50%

| Stream | % of CV |
|---|---:|
| Fast Start (sponsor) | 10% |
| Fast Start Mentorship (3 / 1.5 / 0.5) | 5% |
| Binary team | 10% |
| Unilevel (7 levels) | 15% |
| Leadership Match | 5% |
| Rank award reserve | 2% |
| Global Leadership Pool | 3% |
| **TOTAL** | **50%** |

Retail profit sits **outside** the 50% — funded by the 20% retail-to-member
spread, not by the commission pool.

---

# PART 3 — Products and prices

Five SKUs from Shandong Health Biotech (PI H20260730-S, FOB Qingdao, MOQ 500 per
SKU, 30-45 day lead time, 50% T/T advance + 50% before shipment).

**Order all five at 60 capsules.** The quotation prices CellifeIQ at both
30ct/$2.00 and 60ct/$3.00. Taking 60ct across the board gives **one price for the
entire catalogue** and removes every pricing conversation.

| SKU | Focus | Caps | FOB | Retail N | Member N | PV | CV N |
|---|---|---:|---:|---:|---:|---:|---:|
| CardioFlow | Cardiovascular | 60 | $3.00 | 25,000 | 21,600 | 35 | 17,500 |
| PressBalance | Blood pressure | 60 | $3.00 | 25,000 | 21,600 | 35 | 17,500 |
| VitaMale | Male vitality | 60 | $3.00 | 25,000 | 21,600 | 35 | 17,500 |
| CellifeIQ | Cellular / longevity | 60 | $3.00 | 25,000 | 21,600 | 35 | 17,500 |
| UroBalance | Urinary / prostate | 60 | $2.00 | 25,000 | 21,600 | 35 | 17,500 |

**Why N25,000:** the Nigerian ceiling for an MLM-positioned 30-day bottle is
N25,000-35,000 (NeoLife 60ct N28,000-35,550 on Jumia; Norland's own July 2026
list clusters N27,000-32,250; HealthPlus multivitamins N15,730-29,510). N25,000
sits deliberately at the accessible end.

**Unit economics per bottle** (FOB $3.00 x 1.60 landed x N1,450):

| | N |
|---|---:|
| Member price | 21,600 |
| Landed cost | (6,960) |
| Commission (50% of 17,500 CV) | (8,750) |
| **Contribution** | **5,890 (27%)** |

---

# PART 4 — The pack ladder

Six tiers, clean 2x doubling (Norland's proven pattern), entry deliberately
**below AIM Global's live N80,000**.

| # | Tier | Price N | Bottles | PV | CV N | Commission N |
|---|---|---:|---:|---:|---:|---:|
| 0 | **Starter Kit** | 5,000 | 0 | 0 | 0 | 0 |
| 1 | **Essential** | 64,800 | 3 | 105 | 52,500 | 26,250 |
| 2 | **Builder** | 129,600 | 6 | 210 | 105,000 | 52,500 |
| 3 | **Business** | 259,200 | 12 | 420 | 210,000 | 105,000 |
| 4 | **Executive** | 518,400 | 24 | 840 | 420,000 | 210,000 |
| 5 | **Director** | 1,036,800 | 48 | 1,680 | 840,000 | 420,000 |

The **Starter Kit (N5,000)** is a token entry — catalogue, back office, member ID,
no product. It competes directly with Oriflame N4,490, Greenlife N4,200 and Kedi
N4,000 for the same recruits instead of ceding them. The kit carries **no PV and
pays no commission**, which keeps commission off the signup fee.

**PV price is flat at every tier.** No PV discount at the top — if PV gets cheaper
as packs get bigger, commission stays fixed in naira while revenue per PV falls,
and the ceiling silently breaks at exactly the tiers carrying the most volume.
Bigger packs buy *more product and a higher rank start*, never cheaper points.

## Qualification — no monthly maintenance

The Nigerian market norm is decisive: Longrich, Tiens and Kedi have **no monthly
requirement** and PV never expires; AIM, Norland and Greenlife state no monthly
fee. A US-style monthly target would mark us an outlier and read as punitive.

| Status | Requirement | Window | Unlocks |
|---|---|---|---|
| Enrolled | 0 PV | — | Retail profit only |
| **Active** | 35 PV (one bottle) | rolling 90 days | Retail + fast start + unilevel L1-3 |
| **Binary qualified** | 70 PV + 2 sponsored, one per leg | rolling 90 days | Binary at 10% |
| **Leader** | 200 PV + 3 qualified legs | rolling 90 days | Leadership match, pool |

**In plain language: one bottle per quarter keeps you Active.**

---

# PART 5 — How people make money

### 1. Retail profit — same day, no waiting
Buy at member price, sell at retail. **N25,000 - N21,600 = N3,400 per bottle**, in
your pocket immediately. Outside the 50% pool.

### 2. Fast Start — when you enrol someone
10% of their pack CV:

| They join on | You earn |
|---|---:|
| Essential (64,800) | **N5,250** |
| Builder (129,600) | **N10,500** |
| Business (259,200) | **N21,000** |
| Executive (518,400) | **N42,000** |
| Director (1,036,800) | **N84,000** |

Your sponsor and their two uplines share a further 5% (3% / 1.5% / 0.5%).

### 3. Team commissions — every order, every month
- **Unilevel 15%** across 7 levels, gated by rank
- **Binary 10%** of the weaker leg, capped weekly by rank
- **Leadership Match 5%** on downline leaders' unilevel

### 4. Recognition
2% of all CV accrues to a **rank award reserve**; awards vest only when the
reserve covers them (self-funding). 3% forms the **Global Leadership Pool**.

---

# PART 6 — How a distributor orders, by themselves

The core operational requirement: self-serve on the website. No WhatsApp orders,
no manual receipts, no admin in the middle.

## The flow

1. **Log in** with member ID or email.
2. **Dashboard** — rank, PV this quarter, wallet balance, team snapshot.
3. **Shop** — sees **member prices** (N21,600), not retail. Packs and singles.
4. **Cart** — the server recalculates every price and PV from the catalogue. The
   browser never sends a price.
5. **Checkout** — creates an **immutable payment intent** recording the exact
   expected amount, currency and contents. Payment is later validated against this.
6. **Pay** — Paystack, four ways (below).
7. **Confirmed automatically** — no screenshot, no admin approval.
8. **Commission posts as PENDING**, matures after the hold period.

## The four ways to pay

| Method | How it works |
|---|---|
| **Dedicated Virtual Account** | Each distributor gets a **permanent NUBAN account number**. They transfer from any Nigerian bank app. Auto-detected, auto-confirmed. |
| **Card** | Verve, Mastercard, Visa |
| **Bank transfer (one-off)** | Generated account per transaction |
| **USSD** | *737#, *901# etc. — feature phones and the unbanked |

The Dedicated Virtual Account is the single most important piece. It is how we
delete receipt fraud entirely.

---

# PART 7 — How we know the money is real

## The problem with how Nigerian MLMs usually do this

The normal pattern: distributor transfers money, uploads a **screenshot**, an
admin eyeballs it and approves. That is where the fraud lives — edited amounts,
recycled screenshots from old transfers, outright Photoshop, and a tired admin
approving 200 of them on a Friday.

**We never accept a screenshot. Not once.**

## What replaces it

With a Dedicated Virtual Account there is no receipt to verify. The distributor
transfers to *their own* Upward account number. Either the money arrived in that
account or it did not. Paystack tells us within seconds.

## The verification chain — never trust the client

Every payment passes four checks before an order is marked paid:

1. **Signature** — the webhook carries `x-paystack-signature`, an HMAC-SHA512 of
   the raw body using our secret key. Recompute it; mismatch = reject. This stops
   anyone forging a "payment succeeded" call to our endpoint.
2. **Server-side re-verify** — never trust the webhook body. Call the provider's
   verify endpoint for that reference and use **that** response as truth.
3. **Amount and currency must match the intent** — compared in kobo against the
   immutable intent created at checkout. A tampered amount fails here.
4. **Idempotency** — the provider reference is unique. A replayed webhook returns
   the existing order and changes nothing.

**Money that arrives matching no intent is quarantined for manual review. It never
silently creates a paid order.**

## This architecture already exists

The PayPal path in this codebase already does exactly this: signature verify,
server-side verify, amount check, idempotent finalise, unmatched-money
quarantine. **Nigeria does not need a new architecture, only a new adapter.**

---

# PART 8 — Fraud prevention

| Attack | How it works | Control | Built? |
|---|---|---|---|
| **Fake receipt** | Photoshopped transfer screenshot | DVA — screenshots never accepted | Needs Paystack |
| **Forged webhook** | POST a fake success event | HMAC signature + server re-verify | Pattern exists |
| **Price tampering** | Client edits the amount | Server recomputes; immutable intent | Built |
| **Replay** | Resubmit the same reference | Idempotency on provider reference | Built |
| **Chargeback farming** | Pay by card, earn, reverse | 30-day commission hold | Built |
| **Refund abuse** | Buy, earn commission, refund | Automatic commission reversal | Built |
| **Fake downlines** | Many accounts to farm fast start | BVN/NIN + phone OTP uniqueness | **To build** |
| **Self-sponsoring** | Sponsor yourself | Sponsor not equal to purchaser check | Built |
| **Payout diversion** | Change bank details before payout | Resolve Account — bank name must match member name; cooling-off on changes | **To build** |
| **Payout insider fraud** | Staff pays a friend | Two-person maker-checker approval | Built |
| **Position stacking** | Buy binary centres to game the tree | Each centre independently qualifies | Policy |

**Identity is the gap.** Everything downstream of money is well controlled; what
is missing is proving a *person* is one person. For Nigeria that means **BVN or
NIN verification at enrolment**, one verified identity per member account, and
the payout bank account name matching the verified name.

---

# PART 9 — What has to be built

| # | Item | Why |
|---|---|---|
| 1 | **Paystack collection adapter** — init, webhook, verify | No Nigerian payments exist at all today |
| 2 | **Dedicated Virtual Accounts** per distributor | Deletes receipt fraud |
| 3 | **Paystack Transfers** for payouts + Resolve Account | `m/payout.php` asks for a **PayPal email** — unusable in Nigeria |
| 4 | **BVN/NIN verification** at enrolment | The one real fraud gap |
| 5 | **50%-of-CV pool cap** at the weekly close | The solvency guarantee |
| 6 | **Binary caps on ranks 11-14** | Currently unlimited liability |
| 7 | **New catalogue** — 5 capsule SKUs at N25,000 | Storefront still lists gummies we do not make |
| 8 | **Rank award reserve** | Currently an unfunded $60,000 promise |

## Owner-blocking, in parallel

- **NAFDAC registration per SKU** — N19-27m upfront, **9-18 months**. This is the
  real critical path, longer than any software work.
- **Binding HS classification** from a Lagos customs broker — 20% vs 35% duty
  moves landed cost ~18%.
- **Ratify 50%-of-CV in writing** before anything is built.
- **Minimum advertised price policy** in the distributor agreement. NeoLife's
  single SKU sells across a 50% spread on Jumia from uncontrolled resale — that
  destroys the price integrity a PV-anchored plan depends on.
