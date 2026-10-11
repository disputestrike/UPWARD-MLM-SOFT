# The published plan vs the code

Source of truth: `UPWARD TRAINING/Infinity Reward System 2024.pptx` (22 slides), the plan
the field was shown. Compared against `m/inc/compensation_plan.php` (the modern engine)
and the legacy crons it was copied from. Every payout figure comes from
`tools/comp_plan_sim.py`.

**This supersedes the recommendation in `COMP-PLAN-SIDE-BY-SIDE.md`.** That document fixed
the plan *as coded*. The deck shows the code is not the plan the field was sold.

---

## 1. What the deck confirms

- **The rank rule.** LTV = lesser team volume of the two binary teams; STV = sponsor-tree
  volume; "Max STV single leg" caps how much one leg can count. This is the rule
  reconstructed from `user_rank_new.php`, and it is right in structure.
- **The rank-6 typo is resolved.** Director's max single leg is **7,000**. The legacy
  code's cap of 5,000 was the bug.
- **Weekly maximum commission = the binary caps.** Star $1,000 → Diamond $25,000, and
  **UNLIMITED from Blue Diamond up** — published, not a code error.
- **Leadership match, mentorship, binary PV tiers, the 2% Diamond pool** all match.

## 2. Where the code disagrees with the deck

| Item | Deck (published) | Code |
|---|---|---|
| Director STV | 10,500 | 11,500 |
| Senior Director LTV | 11,000 | 10,000 |
| Crown Diamond max single leg | 50,000 | 100,000 |
| Fast start | 22% | 22.23% |
| Retail | 25% retail/guest, 20% preferred | 20% flat |
| One-time rank awards | Star $25, Star Maker $50, Manager $100, Senior Manager $250 (+ matching Superstar bonus within 28 days, local trips) — **nothing above** | adds Director $1,000 → Ambassador $60,000 |
| Skipped ranks | "NOT accumulated … lesser ranks are not paid on" | pays every rank passed |
| Lifestyle Multiplier ×12 | Star $50 → Senior Executive $1,000, weekly, from the 2nd time a rank is hit, resets 1 January | **not implemented** |
| Smartship (autoship) | "required to participate in the entire compensation plan"; 4 preferred customers on 50+ PV Smartship makes it vanish | not enforced |

The $1,000–$60,000 awards came from the legacy `rank-commission-cron-file.php` and were
carried into the modern code in commit `3f053c0`. They are in the old engine but not in
the 2024 deck.

Historically the business paid **about $54,200 in commissions** — binary $19,831, fast
start $16,596, rank bonuses $11,158, mentorship $4,032, unilevel $1,913, retail $691 —
against $84,718 of recorded product sales: **roughly 64%**. The true ratio is lower if
enrollment-pack revenue was recorded outside the product table.

## 3. The setting that decides solvency

The deck never says whether rank is earned on **lifetime** volume or **re-qualified**
each period. Nothing else in the plan matters as much. The published plan, run both ways:

| Rank earned on… | Lifetime payout (% of sales) | Worst single month |
|---|---:|---:|
| Last 1 month | 11–28% | 39.5% |
| Last 3 months | 14–40% | 65.3% |
| Last 6 months | 17–49% | 120.3% |
| Last 12 months | 20–52% | 203.0% |
| **Lifetime** | 21–52% | **212.6%** |

On lifetime volume, the published plan is *worse* than the code in a boom-then-bust:
**212.6% of sales in one month**, because the Lifestyle Multiplier pays every ranked
person every year, forever. If "×12" means paid every week rather than capped at 12
payments a year, it reaches 78–115% of sales lifetime and 296% in a month.

**The deck's own wording implies re-qualification.** Lifestyle is paid on "the rank they
hit during the week" and starts "after the second time of hitting the rank." A rank can
only be hit a second time if it is re-qualified and can be missed.

## 4. Recommendation

Run the plan **as published**, read the safe way, with one guarantee added:

1. **Rank re-qualified on the last 3 months of volume** (the paid-as rank). The highest
   rank ever reached is kept as a title for recognition.
2. **Lifestyle Multiplier paid 12 times a year, one per month** — not twelve weeks in a
   row after 1 January, which creates a cash spike every January.
3. **A ceiling: total payout never above 50% of sales**, every stream included.
   Commissions always pay in full; rank awards wait for room if needed.

Everything else stays as published — every rate, award, rank name, and UNLIMITED binary
at Blue Diamond and up.

Result across 11 organisations (including boom-then-bust, five-year, whales, deepest
placement, and 15,000 people in 14 months) and 3 additional random seeds:

| | |
|---|---|
| Lifetime payout | 12–43% of sales |
| Worst single month | 47.3% |
| Periods where anyone's commission was cut | **0** |
| Rank awards left waiting | **$0** |

The ceiling never activates in any run. It is insurance for what the model gets wrong.

## 5. The trade-off to decide

**Against what the code pays today**, this pays about 36–44% less in total. The top 1% lose
46–81%, because the unpublished $1,000–$60,000 awards go. Middle earners lose 5–15%,
because quarterly ranks unlock less unilevel depth than lifetime ranks.

Against what the field was *promised*, the change is small: nothing published is removed,
and the two ambiguous items are read the way the deck's own wording supports.

There is headroom. The plan pays roughly 25–35% of sales in a healthy business and the
ceiling allows 50%. If the middle needs more, the cleanest lever is the unilevel rank
gates (Star Maker currently needed for level 1), not higher awards.

**Owner decisions:**

1. **Which plan is canonical — the 2024 deck or the old engine?** Recommended: the deck.
   It is what distributors were shown and what the company can defend.
2. **Rank re-qualification window** — 1 month (safest, pays least) to 3 months
   (recommended).
3. **Confirm what "×12" and "resets January 01" meant** for the Lifestyle Multiplier.
4. **Amounts already paid under the engine stay paid.** The published table applies going
   forward.

## 6. Limits

- The model understates payout in small, pack-heavy organisations. Its legacy scenario
  puts the coded plan at 21% of sales, while the real business paid about 64% of
  recorded sales. The ceiling is the only control that holds regardless of model error.
- Retail commission and the Superstar bonus are not modelled.
- The unilevel table on slide 13 is built from separate text boxes, so its cells could
  not be read one by one. The coded rates (5%/7% pattern, depth by rank) were kept.

## Reproduce

```
python tools/comp_plan_sim.py --plan-file tools/plan_deck2024.json --scenario all
python tools/comp_plan_sim.py --plan-file tools/plan_recommended.json --scenario all --compare old
python tools/comp_plan_sim.py --plan-file tools/plan_recommended.json \
    --scenario bust,long60,whales,autodeep,hyperspike --scenario-file tools/scenarios_hostile.json
```
