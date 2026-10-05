"""Write tests/fixtures/sim_crosscheck.json: expected rank and binary-rate answers from the
plan simulator (tools/comp_plan_sim.py) for the approved plan (tools/plan_upward40_weekly_v4.json).
tests/plan_crosscheck_test.php checks the PHP engine gives the same answers.
Run from the repo root:  python tools/sim_crosscheck_fixture.py"""
import json, os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import comp_plan_sim as sim

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
plan = json.load(open(os.path.join(root, 'tools', 'plan_upward40_weekly_v4.json'), encoding='utf-8'))
ladder = [tuple(row) for row in plan['rank_ladder']]

ranks = []
for lesser in (0, 19, 20, 59, 60, 199, 200, 599, 600, 1599, 1600, 3999, 4000, 9999, 10000, 23999, 24000, 50000):
    for team in (0, 39, 40, 119, 120, 399, 400, 1199, 1200, 3199, 3200, 7999, 8000, 19999, 20000, 49999, 50000, 90000):
        for maxleg in (0, 15, 30, 100, 500, 2000, 6000, 30000):
            if maxleg > team:
                continue
            ranks.append([lesser, team, maxleg, sim.rank_for(lesser, team, maxleg, ladder)])
rates = [[pv, sim.binary_rate(plan, pv)] for pv in (0, 25, 49.99, 50, 75, 99.99, 100, 150, 500)]
out = {'source': 'tools/comp_plan_sim.py rank_for() and binary_rate() on tools/plan_upward40_weekly_v4.json',
       'ranks': ranks, 'binary_rates': rates}
path = os.path.join(root, 'tests', 'fixtures', 'sim_crosscheck.json')
json.dump(out, open(path, 'w', encoding='utf-8', newline='\n'), indent=0)
print('wrote', path, len(ranks), 'rank cases', len(rates), 'rate cases')
