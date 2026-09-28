#!/usr/bin/env python3
"""
Upward compensation plan simulator. Synthetic organisations only - no PII.

Runs the FULL plan - every stream at once - on an organisation that grows month by
month, and reports what the company pays out as a share of commissionable volume.

Every stream is modelled from the code and the legacy engine:
  fast start + 3-generation mentorship    m/inc/compensation_plan.php
  binary: PV-tiered rate, 250/250 legs,
          one active direct each side,
          rank cap, carry-forward            compensation_binary()
  unilevel: 10 levels, rank-gated depth    compensation_unilevel()
  leadership match on unilevel earnings    compensation_leadership_match()
  rank awards on achievement               compensation_rank_award()
  global leadership pool, ranks 10-14       compensation_global_leadership_pool()
  rank ladder (lesser/strong leg volume)   user_rank_new.php (legacy)

Points = dollars (legacy: CellifeIQ dp $30, BV 30). One bottle = 30 points.

Usage:
  python tools/comp_plan_sim.py --plan old --scenario healthy
  python tools/comp_plan_sim.py --plan fixed --scenario all
  python tools/comp_plan_sim.py --plan-file my_plan.json --scenario all --json
"""
import argparse
import json
import math
import random

BOTTLE = 30
WEEKS_PER_MONTH = 4.33

# (rank, name, lesser-leg volume, strong-leg volume) - legacy user_rank_new.php
RANK_LADDER = [
    (1, "Brand Partner", 250, 250), (2, "Star", 500, 1000), (3, "Star Maker", 1500, 2000),
    (4, "Manager", 3000, 4000), (5, "Senior Manager", 5000, 7000), (6, "Director", 7500, 11500),
    (7, "Senior Director", 10000, 15000), (8, "Executive", 15000, 20000),
    (9, "Senior Executive", 20000, 35000), (10, "Diamond", 30000, 50000),
    (11, "Blue Diamond", 40000, 75000), (12, "Black Diamond", 40000, 150000),
    (13, "Crown Diamond", 50000, 300000), (14, "Upward Crown Ambassador", 50000, 500000),
]

# Legacy max-leg rule (user_rank_new.php): for rank N, if your biggest sponsor-tree
# leg is >= THRESH[N], it counts as at most CAP[N] toward team volume. Rank 6 carries
# the legacy file's own threshold/cap mismatch (7000 / 5000), reproduced faithfully.
MAXLEG_THRESH = [250, 500, 1500, 3000, 5000, 7000, 10000, 13000, 15000, 20000, 25000, 50000, 100000, 125000]
MAXLEG_CAP = [250, 500, 1500, 3000, 5000, 5000, 10000, 13000, 15000, 20000, 25000, 50000, 100000, 125000]

OLD_CAPS = {0: 250, 1: 250, 2: 1000, 3: 1500, 4: 2000, 5: 3000, 6: 4000, 7: 6000,
            8: 8000, 9: 12500, 10: 25000, 11: None, 12: None, 13: None, 14: None}
AWARDS = {2: 25, 3: 50, 4: 100, 5: 250, 6: 1000, 7: 1250, 8: 2000, 9: 3000, 10: 6000,
          11: 10000, 12: 15000, 13: 30000, 14: 60000}

PLANS = {
    "fixed": {
        "name": "Minimal-change fix (same streams, same names)",
        "fast_start_rate": 0.2223,
        "mentorship_rates": [0.20, 0.10, 0.05],
        "binary_tiers": [[25, 0.04], [50, 0.06], [100, 0.10], [200, 0.14]],
        "binary_leg_min": 250,
        "binary_caps_weekly": {**OLD_CAPS, 11: 40000, 12: 60000, 13: 90000, 14: 150000},
        "unilevel": [[3, .05], [4, .05], [5, .07], [6, .05], [7, .05],
                     [8, .05], [9, .05], [10, .05], [11, .05], [12, .05]],
        "leadership_match": [[5, 0.10], [9, 0.05]],
        "rank_awards": AWARDS,
        "rank_award_reserve_rate": 0.03,   # awards vest from a funded reserve
        "pool_rate": 0.02, "pool_min_rank": 10,
        "aggregate_cap": 0.72,             # + 3% reserve = 75% of CV = 50% of sales
    },
    "old": {
        "name": "Current plan (as coded)",
        "fast_start_rate": 0.2223,
        "mentorship_rates": [0.20, 0.10, 0.05],
        "binary_tiers": [[25, 0.04], [50, 0.06], [100, 0.10], [200, 0.14]],
        "binary_leg_min": 250,
        "binary_caps_weekly": OLD_CAPS,
        "unilevel": [[3, .05], [4, .05], [5, .07], [6, .05], [7, .05],
                     [8, .05], [9, .05], [10, .05], [11, .05], [12, .05]],
        "leadership_match": [[5, 0.10], [9, 0.05]],
        "rank_awards": AWARDS,
        "rank_award_reserve_rate": None,   # None = paid on achievement, unfunded
        "pool_rate": 0.02, "pool_min_rank": 10,
        "aggregate_cap": None,
    },
}

SCENARIOS = {
    # members target, months, monthly active prob, monthly churn,
    # bottles per active member, activation pack BV, binary placement style
    "legacy": dict(target=1700, months=26, p_active=0.22, churn=0.12,
                   bottles={1: .80, 2: .15, 4: .05}, packs={30: .3, 90: .5, 180: .2},
                   placement="balanced"),
    "healthy": dict(target=5000, months=24, p_active=0.70, churn=0.03,
                    bottles={1: .55, 2: .25, 4: .12, 8: .08},
                    packs={90: .5, 180: .3, 360: .15, 720: .05}, placement="balanced"),
    "mature": dict(target=10000, months=36, p_active=0.75, churn=0.02,
                   bottles={1: .45, 2: .30, 4: .15, 8: .10},
                   packs={90: .45, 180: .30, 360: .17, 720: .08}, placement="balanced"),
    "deep": dict(target=5000, months=24, p_active=0.70, churn=0.03,
                 bottles={1: .55, 2: .25, 4: .12, 8: .08},
                 packs={90: .5, 180: .3, 360: .15, 720: .05}, placement="outer"),
    # stress: heavy autoship pushes everyone up the binary PV-rate tiers
    "autoship": dict(target=5000, months=24, p_active=0.85, churn=0.02,
                     bottles={4: .50, 8: .50},
                     packs={180: .4, 360: .4, 720: .2}, placement="balanced"),
    # stress: explosive growth - many people crossing rank thresholds at once
    "spike": dict(target=8000, months=18, p_active=0.80, churn=0.02,
                  bottles={1: .40, 2: .30, 4: .20, 8: .10},
                  packs={90: .35, 180: .35, 360: .20, 720: .10}, placement="balanced"),
}

# Two-rate model (owner decision 2026-09-25): products priced at NGN1,500 per point,
# commissions paid at NGN1,000 per point. So CV is 2/3 of what the company collects,
# and "payout as % of sales" = "payout as % of CV" x 1000/1500.
SALES_RATE = 1500.0
COMMISSION_RATE = 1000.0


def pick(rng, dist):
    r, acc = rng.random(), 0.0
    for k, p in dist.items():
        acc += p
        if r <= acc:
            return k
    return list(dist)[-1]


def default_ladder():
    return [(rk, nm, lo, hi, MAXLEG_THRESH[i], MAXLEG_CAP[i])
            for i, (rk, nm, lo, hi) in enumerate(RANK_LADDER)]


def rank_for(lesser, team, maxleg, ladder=None):
    """Binary lesser leg (LTV) >= L[N] and sponsor-tree volume (STV), with the single
    biggest leg counted at most CAP[N], >= S[N]."""
    r = 0
    for rk, _, lo, hi, thr, cap in (ladder or default_ladder()):
        stv = team - (maxleg - cap) if maxleg >= thr else team
        if lesser >= lo and stv >= hi:
            r = rk
    return r


def binary_rate(plan, pv):
    rate = 0.0
    for thr, rt in plan["binary_tiers"]:
        if pv >= thr:
            rate = rt
    return rate


def simulate(plan, sc, seed=20260925):
    rng = random.Random(seed)
    months_n = sc["months"]
    cap_rank = {int(k): v for k, v in plan["binary_caps_weekly"].items()}
    awards = {int(k): v for k, v in plan["rank_awards"].items()}
    uni = plan["unilevel"]
    lm = plan["leadership_match"]

    # node 0 = company root; never earns (its share is breakage)
    sponsor, bpar, bl, br, size = [-1], [-1], [-1], [-1], [1]
    joined, churned = [0], [False]
    dir_l, dir_r = [[]], [[]]
    rank, cum_l, cum_r, car_l, car_r = [14], [0.0], [0.0], [0.0], [0.0]
    title = [14]                     # highest rank ever achieved (drives one-time awards)
    life_rank, roll_rank = [14], [14]
    # "all": rolling rank gates every stream. "awards_only": streams keep the lifetime
    # rank exactly as today; the rolling rank is used only to decide whether an
    # installment is paid (you must still hold the rank on current volume).
    scope = plan.get("rank_window_scope", "all")
    # months of ordering that keep you commission-eligible: 3 = ordered in any of the last
    # 3 months (default); 1 = must order every month (a monthly minimum order)
    act_back = max(1, int(plan.get("active_months", 3))) - 1
    amin = float(plan.get("active_min_pv", 0))      # personal PV needed this period to earn
    hold_n = max(1, int(plan.get("awards_hold_periods", 1)))  # periods a rank must be held before its award
    rank_trail = [[]]                # per node: its last hold_n paid-as ranks
    crng = random.Random(seed + 7919)                # customers draw from their own stream
    n_cust = [0]                     # retail / preferred customers each distributor has
    cust_dist = {int(k): v for k, v in sc["customers"].items()} if sc.get("customers") else None
    cust_p = float(sc.get("cust_p", 0.6))            # chance a customer orders in a period
    cust_personal = bool(plan.get("customer_counts_personal"))  # customer PV counts toward your PV
    retail_rate = float(plan.get("retail_rate", 0.0))
    pv_cap = plan.get("rank_pv_cap")                 # most of a person's own orders that count toward rank
    pack_cap = plan.get("rank_pack_cap")             # most of a pack that counts toward rank
    cust_req = {int(k): int(v) for k, v in (plan.get("rank_customer_req") or {}).items()}
    tb_rates = {int(k): v for k, v in (plan.get("team_bonus_rates") or {}).items()}
    tb_caps = {int(k): v for k, v in (plan.get("team_bonus_caps_weekly") or {}).items()}
    tb_max = max(tb_rates.values()) if tb_rates else 0.0
    pool_min_q = int(plan.get("pool_min_qualifiers", 1))
    bottle = float(sc.get("bottle_pv", BOTTLE))       # points in one bottle
    cust_win = max(1, int(plan.get("rank_customer_window", 1)))   # customers active in the last N periods
    cust_last = [[]]                 # per node, per customer: last period that customer ordered
    # behavioural response: people who build a team also pick up customers - one per
    # `per` personal enrollees, up to `cap` - because the rank rule asks for them
    lead_c = sc.get("leader_customers")
    # optional plan-specific ladder: [[rank, name, LTV, STV, max-leg threshold, max-leg cap], ...]
    ladder = [tuple(x) for x in plan["rank_ladder"]] if plan.get("rank_ladder") else default_ladder()
    accumulate = plan.get("awards_accumulate", True)     # False: paid only on the rank landed on
    lifestyle = {int(k): v for k, v in (plan.get("lifestyle") or {}).items()}
    life_cap = plan.get("lifestyle_payments_per_year", 12)
    life_paid = {}                   # (node, year) -> weekly payments made
    prev_rank = [14]                 # rank held at the end of the previous period
    defer_fixed = bool(plan.get("aggregate_cap_all")) and plan.get("cap_mode") == "defer_awards"
    life_queue = []                  # fixed-dollar lifestyle payments waiting for headroom
    own_cum, team_cum = [0.0], [0.0]
    last_active = [10 ** 9]
    earned = [0.0]
    reserve, award_queue = 0.0, []
    installments = []                # [node, rank, amount_per_month, months_left]
    forfeited = 0.0
    window = plan.get("rank_window_months")      # None = lifetime (legacy) basis
    hist = []                        # per month: (lv, rv, team_add, pbv) arrays
    inst_plan = {int(k): int(v) for k, v in (plan.get("rank_award_installments") or {}).items()}

    def sz(i):
        return size[i] if i >= 0 else 0

    def add_node(s, t):
        n = len(sponsor)
        # sponsor places into the weaker leg (by volume, then by headcount)
        if cum_l[s] != cum_r[s]:
            leg = "L" if cum_l[s] < cum_r[s] else "R"
        else:
            leg = "L" if sz(bl[s]) <= sz(br[s]) else "R"
        cur, side = s, leg
        while True:
            child = bl[cur] if side == "L" else br[cur]
            if child < 0:
                break
            cur = child
            if sc["placement"] == "outer":
                side = leg                      # spill down the outside edge
            else:                               # spill into the lighter branch
                if bl[cur] < 0:
                    side = "L"
                elif br[cur] < 0:
                    side = "R"
                else:
                    side = "L" if sz(bl[cur]) <= sz(br[cur]) else "R"
        sponsor.append(s); bpar.append(cur); bl.append(-1); br.append(-1); size.append(1)
        joined.append(t); churned.append(False); dir_l.append([]); dir_r.append([])
        rank.append(0); cum_l.append(0.0); cum_r.append(0.0); car_l.append(0.0); car_r.append(0.0)
        title.append(0); own_cum.append(0.0); team_cum.append(0.0)
        life_rank.append(0); roll_rank.append(0); prev_rank.append(0); rank_trail.append([])
        n_cust.append(int(pick(crng, cust_dist)) if cust_dist else 0)
        cust_last.append([-99] * n_cust[-1])
        last_active.append(t); earned.append(0.0)
        if side == "L":
            bl[cur] = n
        else:
            br[cur] = n
        (dir_l if leg == "L" else dir_r)[s].append(n)
        p = cur
        while p >= 0:
            size[p] += 1
            p = bpar[p]
        return n

    seeds = 20
    for _ in range(seeds):
        add_node(0, 0)
    k = 10.0 / months_n
    target = sc["target"]

    def members_at(t):
        return seeds + (target - seeds) / (1 + math.exp(-k * (t - months_n / 2)))

    months = []
    for t in range(1, months_n + 1):
        # ---- recruit
        busted = bool(sc.get("bust_month")) and t > sc["bust_month"]
        p_act = sc.get("bust_p_active", sc["p_active"]) if busted else sc["p_active"]
        churn = sc.get("bust_churn", sc["churn"]) if busted else sc["churn"]
        new_n = 0 if busted else max(0, int(round(members_at(t) - members_at(t - 1))))
        cands = [i for i in range(1, len(sponsor)) if not churned[i] and last_active[i] >= t - 2]
        weights = [1.0 + 0.6 * (len(dir_l[i]) + len(dir_r[i])) for i in cands]
        new_ids = []
        for _ in range(new_n):
            s = rng.choices(cands, weights=weights)[0] if cands else 0
            new_ids.append(add_node(s, t))
        n_all = len(sponsor)

        # ---- orders
        pbv = [0.0] * n_all
        act_bv = [0.0] * n_all
        for i in range(1, n_all):
            if churned[i]:
                continue
            if joined[i] == t:
                v = float(pick(rng, sc["packs"]))
                act_bv[i] = v
                pbv[i] = v
                last_active[i] = t
                continue
            if rng.random() < churn:
                churned[i] = True
                continue
            if rng.random() < p_act:
                pbv[i] = bottle * pick(rng, sc["bottles"])
                last_active[i] = t
        cust_v = [0.0] * n_all
        cust_n = [0] * n_all
        if cust_dist:
            for i in range(1, n_all):
                if lead_c:
                    want = min(int(lead_c["cap"]), (len(dir_l[i]) + len(dir_r[i])) // int(lead_c["per"]))
                    if want > n_cust[i]:
                        cust_last[i].extend([-99] * (want - n_cust[i])); n_cust[i] = want
                if churned[i] or not n_cust[i]:
                    continue
                for _c in range(n_cust[i]):
                    if crng.random() < cust_p:
                        cust_n[i] += 1
                        cust_v[i] += bottle
                        cust_last[i][_c] = t
        vol = [pbv[i] + cust_v[i] for i in range(n_all)]          # your orders + your customers
        pv_eff = vol if cust_personal else pbv                     # what counts for activity / level

        def rank_share(i):
            own = pbv[i]
            if act_bv[i] > 0 and pack_cap is not None:
                own = min(own, float(pack_cap))
            elif pv_cap is not None:
                own = min(own, float(pv_cap))
            return own + cust_v[i]
        rvol = [rank_share(i) for i in range(n_all)]                # volume that counts toward rank
        cv = sum(vol)

        def eligible(i):
            return (i > 0 and not churned[i] and last_active[i] >= t - act_back
                    and (amin <= 0 or pv_eff[i] >= amin))

        pay = {"retail": 0.0, "fast_start": 0.0, "mentorship": 0.0, "binary": 0.0, "unilevel": 0.0, "lifestyle": 0.0,
               "leadership": 0.0, "pool": 0.0, "rank_awards": 0.0}
        per = {}

        def credit(i, stream, amt):
            if amt <= 0 or not eligible(i):
                return
            pay[stream] += amt
            d = per.setdefault(i, {})
            d[stream] = d.get(stream, 0.0) + amt

        # ---- binary: period leg volumes via one reverse pass (children have higher ids)
        sub = vol[:]
        for i in range(n_all - 1, 0, -1):
            if bpar[i] >= 0:
                sub[bpar[i]] += sub[i]
        sub_r = rvol[:]                                   # same, on rank-counting volume
        for i in range(n_all - 1, 0, -1):
            if bpar[i] >= 0:
                sub_r[bpar[i]] += sub_r[i]
        rank_lv = [0.0] * n_all
        rank_rv = [0.0] * n_all
        period_lv = [0.0] * n_all
        period_rv = [0.0] * n_all
        for i in range(1, n_all):
            lv = sub[bl[i]] if bl[i] >= 0 else 0.0
            rv = sub[br[i]] if br[i] >= 0 else 0.0
            period_lv[i], period_rv[i] = lv, rv
            rank_lv[i] = sub_r[bl[i]] if bl[i] >= 0 else 0.0
            rank_rv[i] = sub_r[br[i]] if br[i] >= 0 else 0.0
            cum_l[i] += lv
            cum_r[i] += rv
            left, right = car_l[i] + lv, car_r[i] + rv
            has_l = any(last_active[d] >= t - act_back and not churned[d] and (amin <= 0 or pv_eff[d] >= amin) for d in dir_l[i])
            has_r = any(last_active[d] >= t - act_back and not churned[d] and (amin <= 0 or pv_eff[d] >= amin) for d in dir_r[i])
            rate = binary_rate(plan, pv_eff[i])
            if (left >= plan["binary_leg_min"] and right >= plan["binary_leg_min"]
                    and has_l and has_r and rate > 0 and eligible(i)):
                matched = min(left, right)
                gross = rate * matched
                c = cap_rank.get(rank[i])
                credit(i, "binary", gross if c is None else min(gross, c * WEEKS_PER_MONTH))
                left -= matched
                right -= matched
            car_l[i], car_r[i] = left, right

        # ---- unilevel + leadership match, per order
        if retail_rate:
            for i in range(1, n_all):
                if cust_v[i]:
                    credit(i, "retail", retail_rate * cust_v[i])
        for i in range(1, n_all):
            v = vol[i]
            if v <= 0:
                continue
            u, lvl = sponsor[i], 0
            while u > 0 and lvl < len(uni):
                min_rank, rt = uni[lvl]
                if rank[u] >= min_rank and eligible(u):
                    a = rt * v
                    credit(u, "unilevel", a)
                    g, gen = sponsor[u], 0
                    while g > 0 and gen < len(lm):
                        mr, mrt = lm[gen]
                        if rank[g] >= mr:
                            credit(g, "leadership", mrt * a)
                        g, gen = sponsor[g], gen + 1
                u, lvl = sponsor[u], lvl + 1

        # ---- fast start + mentorship on activations
        for i in new_ids:
            fs = plan["fast_start_rate"] * act_bv[i]
            s = sponsor[i]
            credit(s, "fast_start", fs)
            g = sponsor[s] if s > 0 else -1
            for mr in plan["mentorship_rates"]:
                if g <= 0:
                    break
                credit(g, "mentorship", mr * fs)
                g = sponsor[g]

        # ---- global leadership pool
        quals = [i for i in range(1, n_all) if rank[i] >= plan["pool_min_rank"] and eligible(i)]
        if quals and plan["pool_rate"] and len(quals) >= pool_min_q:
            share = plan["pool_rate"] * cv / len(quals)
            for i in quals:
                credit(i, "pool", share)

        # ---- lifestyle multiplier (2024 deck): weekly amount for the rank carried into this
        # period - i.e. hit at least once before - capped at N weekly payments per year
        if lifestyle:
            yr = (t - 1) // 12
            for i in range(1, n_all):
                amt = lifestyle.get(prev_rank[i])
                if not amt or not eligible(i):
                    continue
                done_n = life_paid.get((i, yr), 0.0)
                n_w = min(plan.get("lifestyle_payments_per_month", WEEKS_PER_MONTH), life_cap - done_n)
                if n_w > 0:
                    if defer_fixed:          # fixed-dollar reward: paid from headroom, may wait
                        life_queue.append((i, amt * n_w))
                    else:
                        credit(i, "lifestyle", amt * n_w)
                    life_paid[(i, yr)] = done_n + n_w

        # ---- team bonus: a % of all team volume by paid-as rank, DIFFERENTIAL - each upline
        # earns only its rate minus the rate already paid below it on that same volume
        if tb_rates:
            tb = {}
            for i in range(1, n_all):
                v = vol[i]
                if v <= 0:
                    continue
                u, paid = i, 0.0
                while u > 0 and paid < tb_max:
                    if eligible(u):
                        r = tb_rates.get(rank[u], 0.0)
                        if r > paid:
                            tb[u] = tb.get(u, 0.0) + (r - paid) * v
                            paid = r
                    u = sponsor[u]
            for u, amt in tb.items():
                c = tb_caps.get(rank[u])
                credit(u, "lifestyle", amt if c is None else min(amt, c * WEEKS_PER_MONTH))

        # ---- aggregate cap: pro-rata scale-down of every capped stream
        capped = ("retail", "fast_start", "mentorship", "binary", "unilevel", "leadership", "pool", "lifestyle")
        scale = 1.0
        if plan.get("aggregate_cap"):
            tot = sum(pay[s] for s in capped)
            limit = plan["aggregate_cap"] * cv
            if tot > limit > 0:
                scale = limit / tot
                for s in capped:
                    pay[s] *= scale
        month_earn = {}
        for i, d in per.items():
            month_earn[i] = scale * sum(d.values())

        # ---- ranks (legacy rule: lesser binary leg + max-leg-adjusted team volume)
        # Lifetime basis (legacy): volumes accumulate forever and rank only rises.
        # Rolling basis: volumes over the last N months; the paid-as rank that gates
        # every stream can fall, while the title (for one-time awards) is kept.
        team_add = pbv[:]                       # sponsor ids are always lower than recruits
        for i in range(n_all - 1, 0, -1):
            if sponsor[i] > 0:
                team_add[sponsor[i]] += team_add[i]
        for i in range(1, n_all):
            own_cum[i] += pbv[i]
            team_cum[i] += team_add[i] - pbv[i]
        def ranks_from(lesser, team, legval):
            mx = [0.0] * n_all
            for j in range(1, n_all):
                s = sponsor[j]
                if s > 0 and legval[j] > mx[s]:
                    mx[s] = legval[j]
            return [rank_for(lesser[j], team[j], mx[j], ladder) if j else 14 for j in range(n_all)]

        life = ranks_from([min(cum_l[i], cum_r[i]) for i in range(n_all)], team_cum,
                          [own_cum[i] + team_cum[i] for i in range(n_all)])
        for i in range(1, n_all):
            life_rank[i] = max(life_rank[i], life[i])
        team_add_r = rvol[:]
        for i in range(n_all - 1, 0, -1):
            if sponsor[i] > 0:
                team_add_r[sponsor[i]] += team_add_r[i]
        if window:
            hist.append((rank_lv, rank_rv, team_add_r, rvol))
            recent = hist[-window:]

            def rsum(idx, i):
                return sum(h[idx][i] for h in recent if i < len(h[idx]))
            r_l = [rsum(0, i) for i in range(n_all)]
            r_r = [rsum(1, i) for i in range(n_all)]
            r_ta = [rsum(2, i) for i in range(n_all)]
            r_pv = [rsum(3, i) for i in range(n_all)]
            roll = ranks_from([min(r_l[i], r_r[i]) for i in range(n_all)],
                              [r_ta[i] - r_pv[i] for i in range(n_all)], r_ta)
            for i in range(1, n_all):
                r = roll[i]
                act_c = sum(1 for x in cust_last[i] if x >= t - (cust_win - 1)) if cust_win > 1 else cust_n[i]
                while r > 0 and cust_req.get(r, 0) > act_c:
                    r -= 1
                roll_rank[i] = r
        else:
            for i in range(1, n_all):
                roll_rank[i] = life_rank[i]

        new_awards = []
        for i in range(1, n_all):
            rank[i] = roll_rank[i] if (window and scope == "all") else life_rank[i]
            tr = rank_trail[i]; tr.append(rank[i])
            if len(tr) > hold_n: tr.pop(0)
            held = min(tr) if len(tr) >= hold_n else 0     # rank held every one of the last hold_n periods
            adv = held if hold_n > 1 else rank[i]
            if adv > title[i]:
                for rk in (range(title[i] + 1, adv + 1) if accumulate else [adv]):
                    amt = awards.get(rk)
                    if amt:
                        if rk in inst_plan:
                            n_m = inst_plan[rk]
                            installments.append([i, rk, float(amt) / n_m, n_m])
                        else:
                            new_awards.append((i, float(amt)))
                title[i] = adv

        for i in range(1, n_all):
            prev_rank[i] = rank[i]

        # installments fall due only while the rank is held on current volume
        due = []
        for ins in installments:
            i, rk, per_m, left = ins
            if left <= 0:
                continue
            ins[3] -= 1
            if roll_rank[i] >= rk and eligible(i):
                due.append((i, per_m))
            else:
                forfeited += per_m
        installments = [x for x in installments if x[3] > 0]
        new_awards.extend(due)

        if plan.get("aggregate_cap_all") and plan.get("cap_mode") == "defer_awards":
            # Commissions always pay in full. Rank awards pay only from the headroom left
            # under the all-in ceiling; any remainder waits, in order, for the next month.
            nonaward = sum(v for k2, v in pay.items() if k2 != "rank_awards")
            headroom = max(0.0, plan["aggregate_cap_all"] * cv - nonaward)
            while life_queue and headroom > 0.005:      # recurring lifestyle first
                i, amt = life_queue[0]
                x = min(amt, headroom)
                pay["lifestyle"] += x
                month_earn[i] = month_earn.get(i, 0.0) + x
                headroom -= x
                if x >= amt - 1e-9:
                    life_queue.pop(0)
                else:
                    life_queue[0] = (i, amt - x)
            award_queue.extend(new_awards)
            while award_queue and headroom > 0.005:
                i, amt = award_queue[0]
                x = min(amt, headroom)
                pay["rank_awards"] += x
                month_earn[i] = month_earn.get(i, 0.0) + x
                headroom -= x
                if x >= amt - 1e-9:
                    award_queue.pop(0)
                else:
                    award_queue[0] = (i, amt - x)
        elif plan.get("rank_award_reserve_rate"):
            reserve += plan["rank_award_reserve_rate"] * cv
            award_queue.extend(new_awards)
            while award_queue and reserve >= award_queue[0][1]:
                i, amt = award_queue.pop(0)
                reserve -= amt
                pay["rank_awards"] += amt
                month_earn[i] = month_earn.get(i, 0.0) + amt
        else:
            for i, amt in new_awards:
                pay["rank_awards"] += amt
                month_earn[i] = month_earn.get(i, 0.0) + amt

        # all-in ceiling: every stream INCLUDING rank awards. With a compression order the
        # excess is taken first from the named top-end pay (the Diamond pool, then binary
        # earned at or above compress_min_rank); only what is left is scaled pro-rata.
        scale_all = 1.0
        top_trim = 0.0
        if plan.get("aggregate_cap_all"):
            limit = plan["aggregate_cap_all"] * cv
            tot = sum(pay.values())
            order = plan.get("compress_order") or []
            if tot > limit > 0 and order:
                min_r = int(plan.get("compress_min_rank", 4))
                excess = tot - limit
                for stream in order:
                    if excess <= 0:
                        break
                    if stream == "pool":
                        who = [(i, d.get("pool", 0.0) * scale) for i, d in per.items()]
                        key = "pool"
                    elif stream == "binary_top":
                        who = [(i, d.get("binary", 0.0) * scale) for i, d in per.items() if rank[i] >= min_r]
                        key = "binary"
                    else:
                        continue
                    avail = sum(a for _, a in who)
                    if avail <= 0:
                        continue
                    take = min(excess, avail)
                    f = take / avail
                    for i, a in who:
                        month_earn[i] = month_earn.get(i, 0.0) - a * f
                    pay[key] -= take
                    excess -= take
                    top_trim += take
                tot = sum(pay.values())
            if tot > limit > 0:
                scale_all = limit / tot
                for k2 in pay:
                    pay[k2] *= scale_all
        for i, v in month_earn.items():
            earned[i] += v * scale_all
        scale = min(scale, scale_all)
        total = sum(pay.values())
        rank_hist = {}
        for i in range(1, n_all):
            rank_hist[title[i]] = rank_hist.get(title[i], 0) + 1
        months.append(dict(t=t, members=n_all - 1, cv=cv, pay=pay, total=total,
                           pct=(100 * total / cv if cv else 0.0), scale=scale,
                           top_rank=max(title[1:]), ranks=rank_hist, reserve=reserve,
                           award_backlog=sum(a for _, a in award_queue) + sum(a for _, a in life_queue),
                           top_trim=top_trim, cust_cv=sum(cust_v), pack_cv=sum(act_bv),
                           forfeited=forfeited,
                           installments_owed=sum(x[2] * x[3] for x in installments)))
    return dict(months=months, earned=earned[1:], plan=plan["name"])


def summarise(res):
    ms = res["months"]
    cv = sum(m["cv"] for m in ms)
    tot = sum(m["total"] for m in ms)
    by, tail_by = {}, {}
    for m in ms:
        for s, v in m["pay"].items():
            by[s] = by.get(s, 0.0) + v
    tail = ms[-6:]
    tail_cv = sum(m["cv"] for m in tail)
    tail_tot = sum(m["total"] for m in tail)
    for m in tail:
        for s, v in m["pay"].items():
            tail_by[s] = tail_by.get(s, 0.0) + v
    peak = max(ms, key=lambda m: m["pct"])
    earners = sorted(x for x in res["earned"] if x > 0)

    def pct(q):
        return earners[min(len(earners) - 1, int(len(earners) * q))] if earners else 0.0

    return dict(
        plan=res["plan"], months=len(ms), members=ms[-1]["members"], cv=cv, total=tot,
        pct_lifetime=100 * tot / cv if cv else 0, pct_mature=100 * tail_tot / tail_cv if tail_cv else 0,
        peak_month=peak["t"], peak_pct=peak["pct"],
        streams_lifetime={s: round(100 * v / cv, 2) for s, v in by.items()},
        streams_mature={s: round(100 * v / tail_cv, 2) for s, v in tail_by.items()},
        top_rank=ms[-1]["top_rank"], ranks=ms[-1]["ranks"],
        cap_bound_months=sum(1 for m in ms if m["scale"] < 0.999),
        min_scale=min(m["scale"] for m in ms),
        top_trim_months=sum(1 for m in ms if m.get("top_trim", 0) > 0.005),
        earners=len(earners), p50=pct(.5), p90=pct(.9), p99=pct(.99),
        award_backlog=ms[-1]["award_backlog"],
        forfeited=ms[-1]["forfeited"],
        installments_owed=ms[-1]["installments_owed"],
        pct_sales_lifetime=(100 * tot / cv if cv else 0) * COMMISSION_RATE / SALES_RATE,
        pct_sales_mature=(100 * tail_tot / tail_cv if tail_cv else 0) * COMMISSION_RATE / SALES_RATE,
        pct_sales_peak=peak["pct"] * COMMISSION_RATE / SALES_RATE,
        curve=[round(m["pct"], 1) for m in ms],
    )


def compare(new_earned, old_earned):
    """Same seed + scenario => identical organisation, so earnings compare person by person."""
    pairs = [(n, o) for n, o in zip(new_earned, old_earned) if o > 0 or n > 0]
    if not pairs:
        return {}
    worse = [(n, o) for n, o in pairs if n < o - 0.005]
    top = sorted(pairs, key=lambda p: -p[1])[:max(1, len(pairs) // 100)]
    mid = sorted(pairs, key=lambda p: -p[1])[len(pairs) // 10:len(pairs) // 2]

    def chg(ps):
        o = sum(p[1] for p in ps)
        return 100 * (sum(p[0] for p in ps) - o) / o if o else 0.0
    return dict(earners=len(pairs), earn_less=len(worse), earn_less_pct=100 * len(worse) / len(pairs),
                total_change_pct=chg(pairs), top1pct_change_pct=chg(top), middle_change_pct=chg(mid))


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--plan", default="old")
    ap.add_argument("--plan-file")
    ap.add_argument("--scenario", default="healthy")
    ap.add_argument("--seed", type=int, default=20260925)
    ap.add_argument("--json", action="store_true")
    ap.add_argument("--scenario-file", help="JSON object of extra named scenarios")
    ap.add_argument("--compare", help="plan name to compare person-by-person (e.g. old)")
    a = ap.parse_args()
    if a.plan_file:
        with open(a.plan_file, encoding="utf-8") as fh:
            plan = json.load(fh)
    else:
        plan = PLANS[a.plan]
    scenarios = dict(SCENARIOS)
    if a.scenario_file:
        with open(a.scenario_file, encoding="utf-8") as fh:
            for name, sc in json.load(fh).items():
                sc["bottles"] = {int(k): v for k, v in sc["bottles"].items()}
                sc["packs"] = {int(k): v for k, v in sc["packs"].items()}
                scenarios[name] = sc
    scs = list(scenarios) if a.scenario == "all" else a.scenario.split(",")
    out = {}
    for s in scs:
        res = simulate(plan, scenarios[s], a.seed)
        out[s] = summarise(res)
        if a.compare:
            base = simulate(PLANS[a.compare], scenarios[s], a.seed)
            out[s]["vs_" + a.compare] = compare(res["earned"], base["earned"])
    if a.json:
        print(json.dumps(out, indent=1))
        return
    for s, r in out.items():
        print("\n=== %s | scenario %s | %d members, %d months ===" % (r["plan"], s, r["members"], r["months"]))
        fx = COMMISSION_RATE / SALES_RATE
        print("  payout, lifetime      %6.1f%% of CV  = %5.1f%% of sales" % (r["pct_lifetime"], r["pct_lifetime"] * fx))
        print("  payout, last 6 months %6.1f%% of CV  = %5.1f%% of sales   (mature)" % (r["pct_mature"], r["pct_mature"] * fx))
        print("  peak month            %6.1f%% of CV  = %5.1f%% of sales   (month %d)"
              % (r["peak_pct"], r["peak_pct"] * fx, r["peak_month"]))
        if r["award_backlog"]:
            print("  rank awards owed, not yet vested: $%s" % f"{r['award_backlog']:,.0f}")
        if r["forfeited"] or r["installments_owed"]:
            print("  installments: forfeited $%s | still scheduled $%s"
                  % (f"{r['forfeited']:,.0f}", f"{r['installments_owed']:,.0f}"))
        for key, c in r.items():
            if key.startswith("vs_") and c:
                print("  %s: %d of %d earners earn less (%.0f%%) | total %+.0f%% | top 1%% %+.0f%% | middle %+.0f%%"
                      % (key, c["earn_less"], c["earners"], c["earn_less_pct"], c["total_change_pct"],
                         c["top1pct_change_pct"], c["middle_change_pct"]))
        print("  by stream, mature:    " + "  ".join("%s %.1f" % (k, v) for k, v in r["streams_mature"].items()))
        print("  top rank %d | cap bound %d months (min scale %.2f) | earners %d | median $%.0f p90 $%.0f p99 $%.0f"
              % (r["top_rank"], r["cap_bound_months"], r["min_scale"], r["earners"], r["p50"], r["p90"], r["p99"]))
        print("  lifetime CV $%s (avg $%s/month) | ranks at end: %s"
              % (f"{r['cv']:,.0f}", f"{r['cv'] / r['months']:,.0f}",
                 ", ".join("r%d=%d" % (k, v) for k, v in sorted(r["ranks"].items()))))
        print("  curve: " + " ".join(str(x) for x in r["curve"]))


if __name__ == "__main__":
    main()
