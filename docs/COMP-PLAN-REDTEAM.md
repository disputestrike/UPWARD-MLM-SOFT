# Upward 40 Weekly — red-team findings

Two independent adversarial reviews of `tools/plan_upward40_weekly.json` (2026-09-25): a
field-leader loophole hunt and a regulator/CFO review. Both concluded: **do not launch as
drafted.** Central figures were checked against the plan tables. Each finding below has a
fix; items marked **Owner decision** reverse or change something the owner proposed.

## What the simulator cannot see

`tools/comp_plan_sim.py` models honest members buying at random, in monthly steps. It has
no retail customers, no returns or buybacks, no multi-account families, no deliberate
threshold engineering, and no 30-day lag between a sale and its payout. Every "never above
40%" result holds only inside those assumptions. The 40% rule bounds **cash paid per
period**; any reward that is deferred is still a cost, and must be accrued and time-limited
or the true cost can exceed 40%.

## Critical

| Finding | Fix |
|---|---|
| **No customer sales are required anywhere.** Distributors' own orders meet every rank; the plan's economics depend on internal buying — the central pyramid-scheme test (Koscot; FTC v. Vemma; ISA 2025). | Rank volume = customer and preferred-customer volume plus personal volume capped at 50 PV per cycle. Verified unique customers per rank (e.g. Star 3, Manager 5, Director 10). Retail-weighting gate on rank rewards. Weekly retail/internal split reported. |
| **The Smartship ladder sells a higher commission rate** (50/75/100 PV → 5/8/10%), and the upgrade cannot pay back its own cost below Executive. | **Owner decision:** delete the ladder. One flat binary rate for everyone binary-qualified. Smartship earns a price discount or free delivery, never a higher rate. |
| **Nested fixed rewards.** The same points pay lifestyle and awards at every rank above them. A 7-account family returns ~40% of its spend in cash each cycle plus discounted stock to dump. | Lifestyle and awards become **differential**: you receive your rank's amount minus what downline ranks were already paid on volume inside your team. One business per NIN/BVN and per household; payouts only to a BVN-matched account; qualifying legs must be distinct verified people. |
| **Qualify-then-return.** Rank, lifestyle and the 3-cycle hold count volume that can still be refunded. | Rank decided on **cleared** volume only. Any return removes the volume everywhere it counted, recomputes rank, and claws back commissions **and** fixed rewards. |
| **"Your reward is waiting" hits the middle.** Lifestyle is 52–64% of a Star's or Manager's income, and it is what gets deferred. In Nigeria a frozen-reward screen reads as MMM or CBEX and starts a run. | Lifestyle becomes **sales-based** (a share of the person's own cleared group sales, limited to the table amount) and pays with commissions. Awards paid in funded instalments. If the ceiling binds, trim binary above the Director max and the pool first — never the middle. |

## High

| Finding | Fix |
|---|---|
| 50 PV costs ₦75–90k per cycle — about 13 orders and more than a year of minimum wage annually. Below Manager, nobody's earnings cover their own order. | **Owner decision:** two-tier activity — 25 PV keeps Fast Start, mentorship and unilevel gen 1–2; 50 PV for binary, rank rewards and deeper generations. Set bottle PV so thresholds are whole bottles. |
| Rolling weekly rank lets people dump volume into one window to satisfy the 3-cycle hold, and makes honest ranks flicker. | Rank decided **once per fixed calendar 4-week cycle**, on that cycle's cleared volume; it applies for the next cycle. Commissions still paid weekly. |
| Rank and rate can be timed to the payout week. | Every rank-, rate- and eligibility-dependent term is the one in force when the **sale** occurred. |
| Capped binary volume carries forward and pays for months with no new sales. | Matched volume is flushed whether paid or capped. Carry-forward capped and expires after 12 weeks. |
| Pack dumping: recruits' packs push the enroller up a rank, then never reorder. | A pack counts at most 50 PV toward rank. One pack per person. |
| The ceiling breaks in a decline, because payouts relate to sales from ~5 weeks earlier. | Measure the ceiling against the cleared sales that generated the payout; write the compression order into Policies & Procedures; hold a small smoothing reserve. |
| Deferred rewards are an unaccrued debt (IAS 37 / IFRS 15). Legacy wallets, e-pins, transfers and share pages amount to holding distributor money (CBN). | Accrue deferred rewards weekly; cap any wait (e.g. 8 weeks). Remove wallet transfers, e-pins and wallet-funded purchases before launch. |
| Published reward amounts mislead: in the healthy simulation 76% earned nothing and the median earner's lifetime total was less than one qualifying order. | Income disclosure statement from real data before launch, net of required purchases; show median by paid-as rank instead of maximum tables. |
| Stockists as volume conduits and PV sellers. | Stockist purchases create no PV for anyone; PV is credited on OTP-confirmed delivery to a named buyer; flat per-delivery fee counted inside total payout; consignment and monthly reconciliation. |

## Medium and low

- **Existing distributors were promised the opposite** (`COMP-PLAN-PRESENTATION.md`: no monthly requirement, 50% ceiling, hold-harmless). Written notice, opt-in consent, keep titles, carry the hold-harmless forward.
- **Two-rate disclosure:** state every rate both ways ("10% of CV = 6.7% of price"); lock the ratio in Policies & Procedures.
- **28-day window vs monthly Smartship** leaves loyal autoshippers inactive for 0–3 days most months. Ship every 28 days, or add a 7-day grace.
- **Skipped-rank awards** make leaders park volume. Use a cumulative table and pay the difference.
- **Titles bought with one dump.** A title comes only from promotion; show paid-as rank beside it.
- **Diamond pool monopoly.** Open only with 3+ qualifiers; weight and cap shares.
- **Vanishing Smartship will run on fake customers.** Verify each preferred customer (distinct person, own payment); lower their order to 25 PV.
- **Naira-fixed rewards** shrink with the currency. Denominate caps and rewards in points.
- **"Paid weekly" but the first payment lands in week 5–6** because of the 30-day hold. Release Fast Start after 14 days with a reserve, or say so plainly.
- **Refund windows run 12 months** (buyback rules, chargebacks); clawback must run 12 months.
