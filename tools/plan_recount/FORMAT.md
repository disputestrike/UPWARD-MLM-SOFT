# The parallel-run export (`upward-plan-recount/2`)

Build step 6 of the Upward Reward Plan. The shop works each week out with its PHP pay engine and stores it as a
*shadow week* (nothing is paid). `php bin/plan-weeks-export.php` writes those weeks to one file without names.
`tools/plan_recount/recount.py` works every revision of every week out again on its own, from the plan text and this
file. It compares each partner, line and carried balance to the cent, and judges every order from the shop's own
records. Nothing pays until the two agree on real weeks: at least 5 weeks in a row, including a month end, then two
people sign.

This file says what is in the export, how the shop turns its order records into a week's orders, and which rules were
settled while building that the plan text does not spell out. The pay rules themselves are the plan document's ("Exact
rules for the builder" and the sections before it). Where the plan text and this file seem to disagree, the recount
reports it and does not guess.

## The file

A gzip of one UTF-8 JSON document. The recount's report names it by the sha256 of the JSON text, not of the gzip. That
sha256 names one export: two exports of the same weeks differ as soon as the shop reads further or takes another order,
so the people who sign recount the one file.

| key | what it is |
|---|---|
| `format` | `"upward-plan-recount/2"`. Refuse anything else. |
| `family` | `"upward-reward-v5"`, the plan. |
| `rules_fingerprint` | The shop's fingerprint of the rules it used (sha256 of its own encoding; for reference, not for checking). |
| `rules` | Every number the shop's engine used, by name (see *Rules* below). Check them against the plan text before counting. |
| `first_close`, `last_close` | The first and last close in the file, UTC `YYYY-MM-DD HH:MM:SS`. |
| `closes` | How many weeks follow. |
| `read_up_to` | The latest time the shop read its records up to for any week. |
| `start.customers_seen` | Customer codes of everyone who had ordered before the plan's first week, as the standing first week starts from. Their first order in the plan is a repeat order. |
| `weeks` | One entry per close, oldest first, every close from `first_close` to `last_close` with none missing. |
| `order_records` | The shop's own records of every order that can fall in a week (see *Order records*). |
| `checks` | What the shop's own export checks found: `orders` and `problems` (an empty list when everything was accounted for). `orders` counts: `paid`, every paid order with points from the first week's open on, with no end (it can include orders after the last of `order_records`); `in_weeks`, those counted or listed in a standing week; `later`, the others paid at or after `last_close`; `missing`, the others (paid before `last_close` and in no week); `in_weeks_only`, orders a standing week counts or lists that are no longer such orders. The recount repeats what the records allow and reports these as given. |

No member ID, email, name or real order number is in the file. Every partner is `P` + 6 digits, every customer `C` + 6
digits and every order `O` + 6 digits, numbered in the order each first appears. The same code means the same partner,
customer or order everywhere in the file. Codes are numbered afresh on every export.

## A week

Each entry of `weeks` is the close's *standing revision* (the one that stands now), with every earlier revision of the
same close inside it.

| key | what it is |
|---|---|
| `close_at` | The close, UTC, always a Monday 22:00:00 (11 pm in Lagos). |
| `revision` | 1 when the week was worked out once; higher when it was worked out again (a refund, a late payment, an earlier week changed). |
| `reason` | Why this revision was made, in words. |
| `read_up_to` | The time the shop read its records up to for this revision. |
| `input` | Exactly what the shop's engine was given for this revision (below). |
| `lines` | What the revision pays: `[partner, way, cents, before_cut_cents, note]`. |
| `summary` | The revision's totals (below). |
| `skipped` | What the shop left out of the week, with why: `{"ref": "O000123", "why": "..."}` (see *Order records* for every reason). An entry is a line or a whole order: an order with one line under the floor and another line kept is in `input.orders` and in `skipped` in the same week. An order code is never in two weeks. |
| `notes` | How many notes the shop kept for the week (the notes are free text and are not exported). |
| `after` | What the engine carries out of this close into the next (see *After a close*). Standing revisions only. |
| `earlier` | Every earlier revision of this close, revision 1 first, each with `revision`, `stands_on`, `reason`, `read_up_to`, `input`, `lines`, `summary`, `skipped`, `notes` as above (no `after`). `[]` when the week was worked out once. |
| `corrections` | `[from_revision, to_revision, partner, way, cents, pay_close]`: the money paid or taken back on a later Friday when the week changed. For each step from one revision to the next, the corrections of that step are the new revision's cents less the old revision's, per partner and way, for every partner and way where they differ. `pay_close` is the close whose pay carries them (from the time the shop worked the week out again; not checked). |

**`stands_on`**: the state an earlier revision was worked out from. For the first close it is `"start"` and the revision
also has `start_customers_seen`: the customers who had bought before the plan as that revision started from (the start
can lose customers whose only order before the plan was later refunded inside its 30 days). For any other close it is
a revision number of the close before whose state this revision was worked out from (it may itself be one of that
close's `earlier` revisions). When several revisions of the close before end in the same state, the first of them is
given: their states are the same, so any of them gives the same figures. `null` when the shop no longer keeps what it stood on: such a revision, and any that
stood on it, cannot be worked out again; report it, and count it as a difference. A standing revision always stands on the standing revision of the
close before (and the first close on `start.customers_seen`).

### `input`

```
{
  "close_at": "2027-01-04 22:00:00",
  "partners": [ ...partners who join this week, in the order they join... ],
  "country":  { "P000012": false, ... },     changes to a partner's country switch this week
  "orders":   [ ...the week's orders... ],
  "pending":  { "P000044": "2027-01-02 09:15:00", ... }
}
```

**A partner who joins** (keys can be missing; a missing key and `null` mean the same). A partner joins at the first
close after they signed up, or earlier when an order of theirs, or of anyone under them, needs them in the tree: their
`signup_at` can be after the close they join at, and their 28 days are open before it (rule 7). Everyone above a joiner
(enroller and parent) has joined by the same close; old members join at the first close.

| key | what it is |
|---|---|
| `id` | The partner's code. |
| `enroller` | Who enrolled them (their sponsor), already joined. `null` for the top. |
| `parent`, `side` | Where they sit in the binary tree: under `parent` on `side` (`"left"` or `"right"`). A slot holds one partner. `null` when not placed. |
| `country_on` | `true` when the partner may be paid: their country runs the plan **and** their account is active and allowed to earn. `false` otherwise: paid nothing (rule 12). The `country` switches later in the file change it the same way. |
| `signup_at` | When they signed up, UTC. |
| `hold_from` | When their 28 days start, if not at `signup_at` (old members who never bought get a fresh 28 days from the plan's start). |
| `bought_before` | `true` for an old member who bought a pack before the plan: they count as having bought from the start. |
| `bought_before_ref` | The order that made them a buyer before they joined, when there was one on this site (for reference). |
| `title` | Partner → the highest rank hit at any close, on or off, or the `title` they joined with when that is higher (shown as their title). |
| `first_site_pack_at`, `first_site_pack_ref` | Only with `bought_before`: when they bought their first pack on this site, if before this close. Superstar counts from it. |
| `first_site_pack_next` | Only with `bought_before`: `true` when they have not bought a pack on this site yet; their first pack in the plan starts Superstar's count. A partner who never bought (no `bought_before`, old member or not) is a new buyer: Superstar counts from their first pack, as for anyone. |

**An order:**

| key | what it is |
|---|---|
| `ref` | The order's code. One order can appear as several lines with the same code (a pack and a reorder bottle in one cart). |
| `kind` | `pack` (an enrollment pack line: Starter 25 points, Personal 50, Standard 100, Premium 150, times how many the line holds, so a pack line can carry any number of points: two Standards in one line are one pack of 200 points; Fast Start and binary follow the points), `reorder` (the partner's own reorder or Smartship), or `customer` (a retail customer's order, credited to the partner in `buyer`). |
| `buyer` | The partner who bought, or whose customer bought. |
| `customer` | For a customer order: the customer's code. |
| `price` | What was paid in dollars, `"d.cc"`. The week's sales are the sum of every order's price, all three kinds. |
| `points` | The order's points, at most 2 decimals, `"n.nn"`. A part refund inside 30 days scales price and points down. |
| `paid_at` | The time it counts at, UTC. It decides the week: a week runs from the last close up to, not including, this close. A Smartship paid late but within 7 days counts at 00:00 Lagos on its due day, and `paid_at` is that time. |
| `activated_at` | For a pack paid by bank transfer: when the proof was uploaded. The 28-day hold is judged on it ("a proof uploaded before the deadline counts"); `paid_at` still decides the week. |
| `sold_points` | For a pack a part refund cut: its points as sold. The first-pack-only rule reads this, not `points`. |

**`pending`**: partners whose pack is waiting for a bank transfer to be applied, with the time their proof was
uploaded (always before the close). Sent every week until the order is paid or refused.

### `lines` and their notes

Each line is `[partner, way, cents, before_cut_cents, note]`. `before_cut_cents` is the amount before the weekly cap;
`cents` after it (equal in an uncut week). The ways and their notes:

| way | note |
|---|---|
| `FS` (Fast Start) | the pack's order code |
| `Mentorship` | the order code of the Fast Start it is paid on |
| `Retail` | the customer order's code |
| `CustBonus` (customer bonus) | `"<points> points"`: this month's repeat customer points so far |
| `Binary` | `"<rate>% of <points>"`: the rate and the points matched |
| `Unilevel` | `"gen <g>"` |
| `Match` | `"<partner code> gen <g>"`: whose unilevel generation it matches |
| `Rank` | `"rank <r>"`, or `"rank <r> first half"` / `"rank <r> second half"` for ranks paid in two halves |
| `Superstar` | `"rank <r>"` |
| `Lifestyle` | `"rank <r>"` |
| `Pool` | `"<shares> of <total> shares"` |
| `Rank`, `Superstar`, `Lifestyle` paid back | `"owed from a capped week"` (the way it was earned is kept) |

Points in notes are written with no trailing zeros and no trailing point: `25`, `12.5`, `0.25`. Lines with 0 cents
before and after the cut are left out. Several lines can share a partner, a way and a note (two Fast Starts on two
lines of one order).

### `summary`

`week` (1 for the first close), `month` (`YYYY-MM`, the Lagos month of the close), `month_end` (`true` when the next
close falls in another Lagos month), `sales_hundredth_cents` (the week's sales in hundredths of a cent), `sales`
(dollars as text `"d.cc"`: `sales_hundredth_cents` cut to whole cents), `points` (every order's points, in thousandths of a point), `customer_points` (customer orders' points, in
thousandths), `never_cut_cents` and `cuttable_cents` (the paid partners' lines, before the cut; `cuttable_cents` leaves
out owed money paid back), `before_cut_cents`, `paid_cents`, `cut` (`true` in a capped week), `factor`
(`"room/cuttable"`, both in millionths of a dollar, in a capped week; `null` otherwise).

### After a close (`after`)

What the engine carries into the next close, in plan terms and whole numbers: points in **thousandths of a point**,
money in **cents**, a week named by the time of its close. Every map is keyed by partner code (or `"P000001|..."`), in
code order. Nothing empty, zero or false is written: a partner missing from a map has none.

| key | what it is |
|---|---|
| `bought` | Partners who have bought (a pack, or `bought_before`), as a sorted list. |
| `country_off` | Partners whose country is off at this close (`country_on` false when they joined, or switched off since and not back on), as a sorted list. |
| `superstar_from` | Partner → the close of the week of their first pack on this site, which Superstar counts from (it can be before the plan's first close), or `"old"` for an old member whose first pack on this site is still to come. A partner who has bought and has neither never gets Superstar; a partner who has not bought yet gets an entry with their first pack. |
| `hold_until` | Partner → the end of their 28 days, UTC (rule 7), for every partner who joined with `hold_from` or `signup_at`. |
| `enrolled_bought` | Partner → `{"left": n, "right": n}`: how many partners they enrolled who have bought, by the side of their binary team the enrollee sits in (where the enrollee was placed when they joined). An enrollee placed outside their binary team is not counted. |
| `own` | Partner → `{close: points}`: their own points by the week they came in, for this close and the three before it (rule 16; the oldest drops at the next close). Half of a customer order's points count here. Kept whether or not they have bought. |
| `carry` | Partner → `{"left": [[close, pay, full], ...], "right": [...]}`: the points waiting on each side after this close's binary, as the engine keeps them: a list of entries in the order the points arrived, each with the close of the week they came in. `pay` are the points binary pays on (half of a pack's points, all of a reorder's, a fifth of a customer order's); `full` the points they stand for (a pack's in full, a reorder's, a customer order's fifth). A new entry is merged into the last one only when both came in the same week at the same full:pay ratio (a pack's 2:1, otherwise 1:1), so one week can hold several entries. Binary uses each side's entries in order, oldest first; an entry used in part keeps `full` x (pay left) / pay, which always comes out whole. Entries from weeks more than 15 closes back (`carry_closes`) drop at the close. A partner who has not bought, or whose own points at the close are under `carry_points`, keeps no carry: it is cleared at the close. |
| `held` | Partner → `[[cents, order code], ...]`: Fast Start held for a free sign-up, by the pack it was earned on, sorted by order code, then cents. |
| `held_mentorship` | Partner → the same, for mentorship held for an enroller who has not bought. |
| `customers_seen` | Every customer who has ordered, before the plan or in it, as a sorted list. |
| `month_customer_points` | Partner → their repeat customers' points this Lagos month so far. |
| `month_customer_bonus_paid` | Partner → the customer bonus counted as paid this Lagos month (a bonus lost while off counts, rule 12). This and `month_customer_points` are emptied at the month's last close. |
| `reached` | Partner → the highest of: each rank of 2 or more hit at an active close while on (a hit of rank 1 carries no award and is never recorded here), and the `title` they joined with, recorded as it is at join (a joining title of 1 is recorded as 1). |
| `title` | Partner → the highest rank hit at any close (shown as their title), on or off. |
| `second_half_month` | `"P000001|r"` → `YYYY-MM`: the month whose last close decides the second half of rank r's award. |
| `month_levels` | Partner → one number per close of this Lagos month at which they were active (bought, and own points at least `active_points`): the rank they hit at that close, capped at the highest rank they had reached before it, when that is 3 or more. Country on or off. They decide Lifestyle and second halves at the month's last close, which empties them. |
| `lifestyle_paid` | `"P000001|r|YYYY"` → how many Lifestyle payments at rank r they have had in that calendar year. |
| `owed` | Partner → `{way: cents}`: Rank, Superstar and Lifestyle money cut by the cap and not yet paid back. |

### Order records (`order_records`)

The shop's records of every order paid from the first week's open up to 8 days after the last close, in a status the
plan counts (captured, partly refunded, refunded, disputed), with at least one line that has points. They are as the
records stand at the export: a refund carries its own time, but a delivery or shipping stamp does not.

| key | what it is |
|---|---|
| `ref` | The order's code. |
| `paid_at` | When it was paid, UTC. |
| `delivered_at`, `shipped_at` | When it was delivered and shipped, UTC, or `null`. |
| `subtotal` | The order's commissionable subtotal, in the order's currency, as text (2 decimals). |
| `sales_rate` | The order's currency units per dollar, as text (`"1.000000"` for dollars). |
| `smartship_due` | For a Smartship order: its due day, `YYYY-MM-DD` (the earliest, should there be two), else `null`. |
| `refunds` | `[[kind, amount, created_at], ...]` in time order: `refund_full` or `refund_partial`, the amount in the order's currency as text, and when it was recorded, UTC. |
| `proof_applied` | When the payment proof applied to it was uploaded, UTC (the earliest applied one), or `null`. |
| `lines` | `[[is_pack, line_points, line_sales], ...]` in the shop's line order: whether the line is an enrollment pack, its points as text (up to 4 decimals), and its sales in the order's currency as text. Only lines with points. |

## Judging the orders (how the shop turns its records into a week's orders)

For each standing revision, the shop read its records as they stood at the revision's `read_up_to`, and did this:

1. **Seen.** An order counts only if `paid_at` is at or before `read_up_to`. A refund counts only if recorded at or
   before `read_up_to`.
2. **The time it counts at.** `paid_at`, except a Smartship order: let D be 00:00 Lagos on `smartship_due` (the day
   before at 23:00 UTC). If D is at or after the first week's open and `paid_at` is after D and before D + 8 days, the
   order counts at D.
3. **The week.** The order belongs to the week whose open (the close before) is at or before that time and whose close
   is after it.
4. **Refunds inside 30 days.** The 30 days run from `delivered_at`, else `shipped_at`, else `paid_at` (the real payment
   time, not the time it counts at): a refund recorded at or before that time + 30 x 24 hours counts. Add up the counted refunds, each cut to whole cents
   of the order's currency (2 decimals, any further digits dropped). If any counted
   refund is `refund_full`, or the counted refunds are more than 0 and reach the subtotal, the order is left out:
   `refunded within 30 days`.
   Otherwise the order keeps the share (subtotal - refunded) / subtotal of every line (the whole line when the
   subtotal is 0).
5. **Each line, in order:**
   - Points as sold: the line's points cut to hundredths (any further digits dropped). Points kept:
     floor(hundredths x kept share) hundredths. If no hundredth is kept, the line is dropped and not listed.
   - Its sales in dollars as sold: line sales (whole cents, further digits dropped) / `sales_rate` (1 when it is 0 or
     less), rounded to the nearest cent, half away from zero.
   - The floor for p points: $30 for every 25 points, rounded up to the cent (the least whole number of cents c with
     c x 25 >= p x 3000). If the dollars as sold are under the floor for the points as sold, the line is listed:
     `$D for P points is under $30 a bottle` with D the dollars as sold (`d.cc`) and P the points as sold (`n.nn`).
   - The dollars kept: line sales x kept share / `sales_rate`, rounded the same way. For a part-refunded order only, a
     result exactly one cent under the floor for the points kept is raised to the floor. If still under the floor, the
     line is listed the same way with the dollars and points kept.
   - Otherwise the line is kept: whether it is a pack, its points as sold, its points kept, its dollars kept.
6. **Nothing kept.** If no line is kept and no line was listed, the order is listed: `refunded within 30 days down to
   no points` when some line had points as sold, else `under a hundredth of a point on every line`.
7. **The proof.** A pack's `activated_at` is `proof_applied` when that is earlier than `paid_at`.
8. **Whose it is** (taken from the shop, not judged: see below). An order matched to a partner gives one input order
   per kept line, in line order: `price` the dollars kept, `points` the points kept, `paid_at` the time it counts at,
   `kind` `pack` or `reorder` by the line, and for a pack its `activated_at` and, when the points kept differ from the
   points as sold, `sold_points`. A pack line of 25 or 50 points as sold, bought by a partner who has already bought
   (in the plan, or `bought_before` when they join at this close), counts as a `reorder` (the shop keeps a note);
   packs earlier in the same week count. A customer order is one input order: its kept lines' dollars and points
   added up, `kind` `customer`.
9. **Order of the list.** Input orders follow the times they count at. Orders at the same second are in the order of
   their real order numbers, which the file does not carry: take the input's order for them. The `skipped` list holds
   the week's orders left out by steps 4 to 6 in the same order (same-second ties as the shop listed them), then those
   left out by the match (below).

**Taken from the shop, not judged.** The recount cannot see names, emails or member IDs, so it takes these as the shop
wrote them: who each order belongs to (the partner in `buyer`, or the customer and the partner behind them), and the
two reasons an order is left out at the match: `the email belongs to N partners` and `a customer order with no
partner behind it`; the partners who join and every fact about them (`input.partners`); the country switches; the
waiting proofs (`pending`); and the customers who had bought before the plan. Everything else in a week's orders the
recount judges from `order_records`.

Earlier revisions are worked out again from their own input, but their orders are not judged from the records: the
records have moved on since (a payment applied, a delivery stamped). A standing week older than the last 12 closes is
judged like any other; if the shop's records changed after the week was last worked out (a delivery stamped months
late), the difference is real and staff look into it.

## Rules

`rules` holds the shop's numbers, by name. Read them, check every one you use against the plan text, and report any
difference before counting. Rank numbers run 0 to 8: 0 no rank yet, 1 Brand Partner, 2 Star, 3 Manager, 4 Director,
5 Executive, 6 Diamond, 7 Crown Diamond, 8 Upward Crown Ambassador. `ranks` rows are
`[rank, name, smaller side points, enrollment line points, most the biggest leg adds, binary weekly maximum dollars]`.
Fractions are `[numerator, denominator]`.

## Rules settled while building

The plan text decides; these say how the shop read the parts it leaves open. Each one changes money, so the recount
must do the same or report where it cannot.

1. **The week.** Monday 22:00:00 UTC to the next Monday 22:00:00 UTC, the end not included. Nigeria keeps UTC+1 all
   year. Every order in a week's input is paid inside it; report any that is not.
2. **Order of work.** A week's orders are worked out in the order of the input list (by the time they count at;
   same-second orders as the shop listed them).
3. **Partners join first.** A week's joiners, then its country switches, are taken before its orders.
4. **The floor.** Every order in the engine's input is at least $30 for every 25 points. The engine refuses a week
   that breaks this; so should the recount. (The shop leaves such lines out before the engine: see *Judging the
   orders*.)
5. **First packs only.** A Starter (25 points) or Personal (50) is a first pack only: in the engine's input a pack of
   25 or 50 points (`sold_points` when given) by a partner who has already bought is an error (the shop turns such a
   line into a reorder first). A Standard or Premium can be bought again and pays Fast Start again.
6. **Bought.** A partner has bought once they pay any pack (or `bought_before`). Partners who never bought earn
   nothing but held Fast Start and held mentorship. Their orders still add to their own points (rule 16) and their
   customers' orders to the month's repeat customer points from the week they are paid, before they buy: having
   bought is checked at each close, so a first pack unlocks what came before it in the same 28 days and month.
7. **The 28 days.** A free sign-up's 28 days end at 00:00 Lagos time 29 days after the Lagos date of `hold_from`
   (`signup_at` when there is no `hold_from`): signed up any time on 1 March in Lagos, the 28 days end at 00:00 Lagos
   on 30 March, so all of 29 March counts. Their hold is **open** at a time t when t is before the end of the 28 days,
   **or** a proof they uploaded before the end is waiting: a `pending` entry for them, or a pack of theirs paid this
   week whose `activated_at` is earlier than its `paid_at` (it counts as waiting from its upload for the whole week).
   There is no lower bound: the hold is open before `signup_at` too.
   - Fast Start a free sign-up earns on an enrollee's pack is held when their hold is open at the time the hold is
     judged on (the enrollee pack's `activated_at`, else its `paid_at`) and their country is on. Otherwise it is lost.
   - Mentorship works the same way: mentorship due to an enroller who has not bought is held when that enroller's
     hold is open and their country is on.
   - When the free sign-up pays their first pack and its hold time (its `activated_at`, else its `paid_at`) is before
     the end of their 28 days, everything held is paid in that week: each held Fast Start as a Fast Start line (with
     its own mentorship to their enroller, by the usual rules, judged at the hold time of the pack that releases it: a
     mentorship due to an enroller who has not bought is held if that enroller's hold is open at that time), and each held mentorship as a mentorship line. Their
     first pack drops anything held otherwise.
   - At each close, held money of a partner whose hold is no longer open at the close is dropped.
8. **Mentorship** is paid only on Fast Start that is actually paid (the Fast Start earner's country is on).
9. **Old members.** `bought_before` partners count as bought from the start (their next pack is not a first pack).
   `title` counts as the rank already reached: no award for that rank or below, and it counts as reached for the
   Lifestyle and pool. Superstar for a `bought_before` partner counts only from their first pack on this site
   (`first_site_pack_at`, or their first pack in the plan when `first_site_pack_next`); without either, no Superstar.
   An old member who never bought is not `bought_before`: their first pack in the plan is a first pack like anyone's
   (Fast Start, and Superstar counts from it); `title` still counts as reached for them.
10. **Superstar** pays a Star (2) or Manager (3) award again when the award is reached within 4 closes counting the
    close of the first pack's week (that week and the next three).
11. **Customers.** A customer's first order ever is not a repeat order; every later order is, including the first
    order in the plan of a customer in `start.customers_seen`. A customer order gives the partner half its points as
    their own points and a fifth of its points to the binary team. Retail is paid to a partner who has bought by the
    close. The customer bonus works on repeat customers' points in the Lagos month so far, every week: the rate is the
    one for the month's total so far and applies to all of it (5% under 100 points, 10% from 100, 15% from 200: 150
    points pay 10% of 150), less what the month already paid, paid only while the partner is active; the month starts
    again after its last close.
12. **Country off.** A partner whose country is off (`country_on` false) is paid nothing that week, and the points under
    them still pass up. What they would have earned is lost: Fast Start, mentorship, retail, customer bonus, binary,
    unilevel, pool, Lifestyle, a second award half, and the mentorship and match on their unpaid Fast Start and
    unilevel. Their binary is still matched and its carry used up as if paid. What can be paid only once or a few times
    is not used up while off: a rank hit while off is not reached (its award and Superstar wait for a hit while on),
    the Lifestyle count counts only payments made, and they take no pool shares. A close while off still counts as an
    active close at a rank already reached (for the month's Lifestyle and second-half count); only the month's last
    close needs the country on. A customer bonus lost while off still counts as paid for the month. Money owed from a
    capped week waits until their country is on again.
13. **Rounding.** Every payment is worked out on exact figures and rounded to the nearest cent on its own, half up.
    Pool shares round down. In a capped week every line that can be cut becomes floor(before x room / cuttable),
    worked out exactly.
14. **The cap.** 45% of the week's sales. The cap is worked out on what is actually paid: lines of partners whose
    country is off are dropped first and count in neither total. Fast Start, mentorship, retail and the customer bonus
    are never cut; the room for the rest is 45% of sales less those. Rank, Superstar and Lifestyle money cut is owed by
    way of earning and paid back in a later uncut week, out of the room left after that week's own pay: in full when it
    covers everyone owed whose country is on; otherwise each such partner gets floor(their balance x room left /
    the total owed to partners whose country is on), taken from Rank first, then Superstar, then Lifestyle.
15. **Month end.** A close is a month end when the next close falls in another Lagos month. Second award halves,
    Lifestyle and the customer bonus's month all turn there. The Lifestyle limit (12 a year, 6 at Manager) counts
    payments per rank per calendar year of the close's Lagos month: January starts a new count.
16. **Own points** at a close are the points of the close's own week and the three weeks before it (`own_points_closes`
    weeks in all). An order paid exactly 28 days before the close (at the open of the earliest of those weeks) still
    counts.
17. **Binary weekly maximum.** A partner's binary is capped at the binary weekly maximum of the `ranks` row of the rank they hit
    at this close (row 0, $250, when none), active or not; `title` and `reached` do not raise it. The points matched are used up in full even when the
    pay is capped.

## What the recount checks

1. The format, and the rules against the plan text.
2. Every revision of every week, worked out from the file alone: the standing revisions in order from
   `start.customers_seen`, carrying their own state week to week; each earlier revision from the state of the revision
   it stood on (`stands_on`), the first week's from its own `start_customers_seen`.
3. For each revision: every line equal (partner, way, note, cents and before-cut cents, as a multiset); then the totals
   per partner and way, the week's sales, points, paid and before-cut totals, cut or not and the factor.
4. For each standing revision: `after` equal, key by key, to what the recount carries into the next close.
5. For each week worked out again: the corrections of each step equal the new revision's lines less the old one's, per
   partner and way, and revision 1 plus every correction equals the week as it stands.
6. For each standing week: the orders judged from `order_records` (*Judging the orders*) equal `input.orders` and
   `skipped`, with the match taken from the shop.
7. Every order record paid before the last close is counted or listed in exactly one week, every order a week counts
   or lists has a record, and no order code is in two weeks.
8. `checks.problems` is empty.

It prints one line per revision (`OK` or the differences), then a gate line for each file:
`GATE <file>: MET (<first> to <last>: <n> closes in a row agree, month end <close>)` when the closes up to the last one
that agree in every check above number at least 5 and include a month end, else `GATE <file>: NOT MET (<why>)`. The gate counts only the run of agreeing closes that ends at the last close: a
file with a difference in an earlier close can still say `MET`, and then exits 1; the exit code and the `TOTAL` line
decide. Its
last line is `TOTAL files=<n> weeks=<w> revisions=<r> differences=<d>` (weeks and revisions it worked out, and the
checks that differed). It exits 0 when everything agrees to the cent, 1 when anything differs, 2 when a file cannot be
read.
