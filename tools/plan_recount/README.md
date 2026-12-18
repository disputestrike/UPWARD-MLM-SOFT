# The parallel run (build step 6)

Nothing from the Reward Plan pays until two pay engines, written apart, agree to the cent on real weeks. One is the
shop's PHP engine (`m/inc/plan_engine.php`, run each week by job 49 and stored as shadow weeks). The other is
`recount.py` here, written in Python from the plan text and `FORMAT.md` without the PHP code. The recount also judges
every order from the shop's own records (refunds inside 30 days, the $30 floor, packs and reorders, late Smartships), so
the PHP loader is checked too. What it takes from the shop as given is listed in `FORMAT.md`: who each order belongs to,
the partners and their facts, country switches and waiting proofs.

## What is in this folder

- `FORMAT.md`: the export file, how the shop turns its records into a week's orders, and the rules settled while
  building that the plan text leaves open.
- `recount.py`: the second engine. Python 3, standard library only.
  `python3 -I tools/plan_recount/recount.py FILE.json.gz [...]` works every revision of every week out again and prints
  one line per revision, a `GATE` line per file and a `TOTAL` line. It exits 0 when everything agrees to the cent, 1
  when anything differs, and 2 when a file cannot be read.

CI runs it on every pull request. The plan weeks test writes each business it works out (`PLAN_EXPORT_DIR`) with a
manifest, and `tests/ci_integration.sh` recounts every file the manifest lists, week for week and revision for revision.

## Going live in shadow

Steps 1 to 6 go live together (merged in order), with `comp.engine` set to `shadow` and `plan.first_close` set. If
weeks were ever stored by step 5 without step 6, empty them in a Railway shell right after the deploy, before job 49's
next pass (`php /opt/upward/bin/plan-weeks-discard.php --yes`; shadow weeks pay nobody). Step 6 lists an order refunded down to no points where step 5 dropped it, and keeps the first week's start
on every revision, so weeks stored before it would be worked out again or could not be recounted in full.

## The five real weeks

Do this each week after the Monday 11 pm Lagos close, once job 49 has stored the week:

1. On the server, write the export and the private code table in one run:
   `php /opt/upward/bin/plan-weeks-export.php --out=/tmp/weeks.json.gz --map=/tmp/weeks-map.json; echo "exit $?"`.
   The command reports the weeks, the revisions, the paid orders it found and the content sha256. It exits 3 if one
   of its own checks found a problem: a paid order in no week, an order a week counts that is no longer a paid order,
   a week that does not stand on the one before it, or corrections that do not add up. Stop there and find out why.
2. Copy `/tmp/weeks.json.gz` to your own computer. Where files cannot be copied off (Railway's shell), print it as
   text with `base64 -w0 /tmp/weeks.json.gz; echo` and turn it back with `base64 -d > weeks.json.gz`. The sha256
   the recount reports must equal the one the server printed. Leave the code table on the server, or keep it private.
   It turns codes back into member IDs and order numbers, and only the table written in the same run fits the file
   (its `export_sha256` says which).
3. Run `python3 -I tools/plan_recount/recount.py weeks.json.gz` and keep the report.

Each export holds every week from the first close, and every revision of each, so one export recounts the whole run so
far, including the revisions that would have been paid on their Friday. The run passes only when all three hold: the recount
exits 0, its `TOTAL` line ends `differences=0`, and its `GATE` line says `MET` (at least 5 closes in a row up to the
last one, including a month end, agree in every check). A `GATE` line can say `MET` while an earlier close differs, so
never sign on the `GATE` line alone. Any difference stops the count. Find which engine is wrong against the plan text, fix it, work the weeks out again, and count again.

## The sign-off

When the gate is met, two people each run the recount on the same file and check its sha256, then record it in
`tools/plan_recount/signoff/<last close date>.md` in this repository, by pull request:

```
# Parallel run sign-off: <first close> to <last close>
Export sha256:      <the content sha256 the server printed and the recount reported>
Shop commit:        <git commit live on the server when the weeks were worked out>
recount.py commit:  <git commit of tools/plan_recount/recount.py used>
GATE line:          <copied from the report>
TOTAL line:         <copied from the report>
Signed:             <name>, <date>
Signed:             <name>, <date>
```

Attach the report (it holds codes only). Never commit the code table. Step 10, the switch to live, does not start
without this record.
