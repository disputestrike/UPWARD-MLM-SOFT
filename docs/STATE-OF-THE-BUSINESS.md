# State of the business

Audited 2026-09-25 against the production database (commit `8c2ffda`). Every figure
below is counted from the data, not estimated.

---

## The one-line answer

**The structure survived. The business didn't.**

The genealogy, the placements, the ranks and the commission history are all intact
and reconcilable. They describe an organisation of 1,701 people that generated
**$84,718 in 26 months** and was down to **$280/month** by the end.

You can restart exactly what you had. It will reproduce exactly what you had.

---

## What you have — intact and usable

| | |
|---|---:|
| Registered distributors | **1,701** |
| Distinct sponsors | 423 (every user has a `ref_id` — no orphans) |
| Placement records (`matrix_downline`) | 9,824 |
| Binary income records | 29,698 |
| Rank achievement records | 75,556 rows — but 75,299 are duplicate Manager rows for the root admin account `123456` (a runaway loop, Nov 2023–Apr 2025). Real history: 71 people, ~257 rows |
| PV history rows | 1,718 |
| Sales lines | 1,926 |
| Product stock on hand | 5,009 units across the four retained SKUs |

The sponsor tree is **complete** — no orphaned nodes. Placement, legs, levels and
rank history all survive. Nothing needs rebuilding.

## What the business actually did

| | |
|---|---:|
| Lifetime gross revenue | **$84,718** |
| Over | 26 active months |
| Average | **$3,258/month** |
| Units sold | 5,634 |
| Distributors who ever bought anything | **367 of 1,701 — 22%** |

| Period | Revenue |
|---|---:|
| Nov 2023 (launch) | $15,362 |
| Jan 2025 | $6,498 |
| Feb 2025 | $7,178 |
| Oct 2025 | $60 |
| Nov 2025 | $270 |
| Dec 2025 | $510 |

One launch spike, one second push in early 2025, then flat-line.

## Where everyone actually is

**This is a West Africa business, not a Nigeria business.**

| Country | Distributors |
|---|---:|
| **Ghana** | **609 (36%)** |
| **Nigeria** | **592 (35%)** |
| Togo | 219 (13%) |
| United States | 118 (7%) |
| Liberia | 31 |
| Namibia | 30 |
| Benin | 23 |

Ghana is the largest single market. A Nigeria-first launch leaves a slightly larger
Ghanaian base untouched.

## What was problematic

**Nobody bought anything.** 78% of registered distributors never placed a single
order. That is the whole story, and everything below is a symptom of it.

**Nobody ranked.** Of 1,701 people:

| Rank | Count |
|---|---:|
| Affiliate | 1,624 (95.5%) |
| Brand Partner | 53 |
| Star | 14 |
| Star Maker | 2 |
| Manager | **1** |
| Senior Director | **1** |

Exactly one person reached Manager. The plan's upper ranks were never tested by
anyone.

**Everyone is switched off.** `user_status`, `admin_status` and `fully_active` are
`0` for all 1,701 records. Only 53% ever got an activation date at all.

**Autoship was built and never fired.** 385 users (23%) carry `autoship_status=1`
and there are 496 `cart_autoship` rows — but `eshop_autoship_purchase_detail` is
**empty** and `user_smartship` has **9 rows**. It was configured, switched on for a
quarter of the base, and never charged anyone.

**Two corrupt wallet rows.** `register_e_wallet` holds a single balance of
**$9,992,565** and `guest_e_wallet` a single **$111,000** — against $84,718 of
lifetime revenue. Excluding those two rows, total real distributor balances across
all four wallets are under **$13,000**. The two need writing off explicitly, not
silently.

**A rank-name casing bug.** `Affiliate` (830) and `affiliate` (794) are stored as
distinct values. Any rank logic doing a string comparison split the population in
half.

## Should you change the compensation plan?

Yes — but understand what it did and did not cause.

The plan pays up to **105% of CV** on activation and ~80% recurring. That is
genuinely insolvent and it will bankrupt the business **at scale**. But it did not
bankrupt this one, because on $84,718 of lifetime revenue with one Manager and no
Senior Executives, the expensive parts of the plan never engaged. The deep unilevel
needs rank-qualified uplines; there weren't any.

So: **the comp plan is a real future risk, not the cause of the past failure.** The
cause of the past failure is that 78% of the people who joined never bought a
product.

Fixing the plan without fixing that reproduces the same result more safely.

## Can you run what you had?

Technically, yes. The data supports it. Practically, these must be resolved first —
none is optional:

1. **NAFDAC registration per SKU.** Unchanged, still the critical path, still
   ₦19–27m and 9–18 months. Nothing ships in Nigeria legally without it.
2. **Nigeria pays by Paystack and bank transfer.** Both are built: Paystack takes
   cards and transfers in naira, and bank transfer works against an approved
   account. Live Paystack keys (PAYSTACK_SECRET_KEY and PAYSTACK_PUBLIC_KEY) are a
   launch requirement: on the live site the Launch checklist keeps the Paystack
   row red until live keys are set and Paystack is switched on in Payment settings.
3. **The incident hold is still in force.** `docs/INCIDENT-RESPONSE-2026-07-24.md`
   prohibits launching, advertising, accepting payments or contacting historical
   records until the containment and legal gates close.
4. **The production dump is still in git history.** Customer PII is readable by
   anyone who can clone the repo. Owner action #6, requires GitHub Support.
5. **Every distributor is `status=0`.** Reactivation is a deliberate act with
   consent implications for 1,701 people across seven countries.

## What actually needs to change

In priority order, by impact:

| | Why |
|---|---|
| **1. Find out why 78% never ordered** | It is the entire problem. Nothing else matters until it is understood. Ask the 367 who did buy, and the Star-and-above 18. |
| **2. Live Paystack keys** | Paystack and bank transfer are built. Without live keys there is still no business in Nigeria regardless of the plan. |
| **3. The 50%-of-CV aggregate cap** | The only control that can bound the plan. Rates cannot. |
| **4. NAFDAC** | Long lead time — start now, it gates everything. |
| **5. Catalogue and pricing** | Built. Awaiting the USD list-price decision. |
| **6. Comp plan V2** | Real, but it is a scale risk, not the current bottleneck. |

The first item has no code in it at all.
