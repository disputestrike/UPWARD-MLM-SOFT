<?php
declare(strict_types=1);
/*
 * The Reward Plan's weeks through the database (build step 5: m/inc/plan_loader.php, m/inc/plan_weeks.php, migration
 * 20261218_101, job 49).
 *
 *   1. The migration, and the small rules of the loader.
 *   2. The job does nothing while comp.engine is v4, or before plan.first_close is set or reached.
 *   3. The S1 business of the plan's simulator (8,191 partners, 35,140 orders, 26 weeks) written into the shop's own
 *      tables as people, a tree and paid orders; partner facts worked out from them; the job run after every close, twice
 *      each: every week, partner and way of earning equal to the cent to the approved rules, and the second run of
 *      each week stores nothing.
 *   4. The 60 random businesses (customers, free sign-ups who join late, capped weeks) the same way, all weeks in one run.
 *   5. Hand-made cases: refunds inside and outside the 30 days, a part refund, a Smartship paid late inside and outside
 *      7 days, bank-transfer proofs (paid after the deadline, waiting at the close), a second Starter, a price under the
 *      floor, an order with no points, customers (one email is one customer, no partner behind), a guest order on a
 *      partner's email, naira prices, a country switched on, old members (title, a fresh 28 days), and a week worked
 *      out again equal to working everything out fresh.
 *   6. The step 5 audit's cases: refund clocks to the hour (delivery, shipping), a refund 13 closes late, part refunds
 *      (a repeat pack, a naira bottle at the floor), disputes, proofs from the shop's proof records, a terminated
 *      partner, old buyers and Superstar, shared emails, a sign-up and an office move after a week is stored (the week
 *      keeps its buyers and tree), slots freed and taken again, a sponsor-placement loop, same-second orders, discard,
 *      and the partner-facts gate.
 *   7. The re-verify's cases, in a second business run for 18 weeks: an email fixed after a week is stored (an earlier
 *      joiner's first pack stays a pack), a Smartship counted two closes back and refunded long after, old members'
 *      Superstar from a site pack in the plan, an inactive old member's links (no link, as the shop pays and places)
 *      and a partner the shop places later on their slot, a placement with no side, a customer's first order of two
 *      products, an email an active and an inactive partner share, a rework stopped half way past the 12 closes (its
 *      line to the cent), a delivery stamped late on a part-refunded order, packs bought before the plan refunded after
 *      week 1 is stored (inside and outside their 30 days, in full and in part) and before a partner joins on one, and
 *      plan.first_close saved as a number.
 *   8. The export for the independent recount (build step 6, m/inc/plan_export.php): no member ID, email, customer key or
 *      order number is in it; the codes turn back into exactly what was stored, every revision of every week, the
 *      corrections, what each week carries into the next and the shop's records of the orders; the same weeks give the
 *      same text; its checks find an order in no week, an order a week counts that the shop no longer lists as paid and
 *      a correction that does not add up; it waits for the weeks job's lock. With PLAN_EXPORT_DIR set, every business is
 *      also written out there before it is cleared, with a manifest, for tools/plan_recount/recount.py.
 *   9. Cases the recount must see: a capped week in which a partner whose country is off also earns, a cart with one
 *      line under the floor, an order of no points never refunded, and Fast Start held past the 28 days by a proof
 *      uploaded inside them, then paid.
 *
 * Everything the test writes carries the prefix PW and is removed at the end (the job commits as it goes, so the test
 * cannot run inside one transaction). It refuses to run over shadow weeks it did not make.
 *
 * Its dates are 400 years ahead (2426 to 2427, and the simulator's first close moved the same way): the calendar repeats
 * exactly every 400 years, weekdays and month lengths included, so the weeks pay the same, and no order another test in
 * the suite writes with today's date can ever fall into them. The suite shares one database, so the partners other tests
 * leave behind join these weeks too; every check looks only at the test's own partners.
 */
putenv('APP_ENV=test'); putenv('APP_SECRET=plan-weeks-test-secret-at-least-32-characters'); putenv('APP_URL=https://upward.test');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test'; $_SERVER['REQUEST_URI'] = '/';
ini_set('memory_limit', '1536M');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/partner_facts.php';
require_once __DIR__.'/../m/inc/plan_weeks.php';
require_once __DIR__.'/../m/inc/plan_export.php';
require_once __DIR__.'/../m/inc/cron_runner.php';

$failures = 0; $passes = 0;
function pw_ok(string $label, bool $ok, string $detail = ''): void { global $failures, $passes; echo ($ok ? 'PASS - ' : 'FAIL - ').$label.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; $ok ? $passes++ : $failures++; }
function pw_q(mysqli $db, string $sql): void { if (!$db->query($sql)) { fwrite(STDERR, 'FAIL - fixture: '.$db->error.' :: '.substr($sql, 0, 240)."\n"); exit(1); } }
function pw_one(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
function pw_e(mysqli $db, ?string $v): string { return $v === null ? 'NULL' : "'".$db->real_escape_string($v)."'"; }
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$rules = plan_engine_rules_default();
$family = (string)$rules['plan_family'];

/* ---------- 1. the migration ---------- */
if (!function_exists('migration_exec')) {
    function migration_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('Migration statement failed: '.$db->error); }
}
$migration = require __DIR__.'/../database/migrations/20261218_101_plan_weeks.php';
$again = ''; try { $migration['up']($db); $shape = json_encode([$db->query('SHOW COLUMNS FROM m_plan_weeks')->fetch_all(), $db->query('SHOW COLUMNS FROM m_plan_week_lines')->fetch_all()]); $migration['up']($db); } catch (Throwable $error) { $again = $error->getMessage(); }
pw_ok('migration 101 makes the three tables and is safe to run again', plan_weeks_ready($db) && $again === ''
    && $shape === json_encode([$db->query('SHOW COLUMNS FROM m_plan_weeks')->fetch_all(), $db->query('SHOW COLUMNS FROM m_plan_week_lines')->fetch_all()]), $again);
$uniq = [];
foreach ($db->query('SHOW INDEX FROM m_plan_weeks WHERE Non_unique=0')->fetch_all(MYSQLI_ASSOC) as $ix) $uniq[$ix['Key_name']][(int)$ix['Seq_in_index']] = $ix['Column_name'];
pw_ok('one standing revision per close and one row per revision: the unique keys are there',
    ($uniq['uq_plan_week_current'] ?? []) === [1 => 'plan_family', 2 => 'current_close'] && ($uniq['uq_plan_week_revision'] ?? []) === [1 => 'plan_family', 2 => 'close_at', 3 => 'revision'], json_encode($uniq));
if ((int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks') > 0 || (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_corrections') > 0) {
    fwrite(STDERR, "FAIL - this database already holds Reward Plan weeks; the test will not touch them (if a stopped run of this test left them, php bin/plan-weeks-discard.php --yes empties them)\n"); exit(1);
}

/* settings and countries as they were, and every PW row gone, whatever happens below */
$savedSettings = $db->query("SELECT setting_key, value_json FROM m_settings WHERE setting_key IN ('comp.engine','plan.first_close')")->fetch_all(MYSQLI_ASSOC);
$savedCountries = $db->query("SELECT country_code, enabled, brand_partner_program FROM m_countries WHERE country_code IN ('NG','US')")->fetch_all(MYSQLI_ASSOC);
/* Before a business is cleared: its export for the recount, checked (E8 at the end) and, with PLAN_EXPORT_DIR set,
   written there for tools/plan_recount/recount.py. */
$pwExported = [];
$pwAfterSeen = [];
/* What each standing week carries into the next, read straight from its stored state, field by field, against the export
   built at the same moment: the fields that differ, how often each field held something, and the fields compared. E4b runs
   it on section 8's business; pw_export runs it on every business before it is cleared (E8 and E4f). */
function pw_after_check(mysqli $db, array $built): array
{
    $back = [];
    foreach (['partners', 'customers', 'orders'] as $kind) $back[$kind] = array_flip(array_map('strval', $built['map'][$kind]));
    $Pb = static fn (string $c): string => (string)$back['partners'][$c];
    $Ob = static fn (string $c): string => $c === '' ? '' : (string)$back['orders'][$c];
    $closeOf = static fn (int $wk): string => pw_close((string)$built['export']['first_close'], $wk);
    $byP = static function (array $m, callable $f): array { $o = []; foreach ($m as $k => $v) { $x = $f($v, (string)$k); if ($x !== null && $x !== [] && $x !== 0) $o[(string)$k] = $x; } ksort($o, SORT_STRING); return $o; };
    $keyP = static function (array $m, callable $back): array { $o = []; foreach ($m as $k => $v) { [$id, $rest] = explode('|', (string)$k, 2); $o[$back($id).'|'.$rest] = $v; } ksort($o, SORT_STRING); return $o; };
    $heldL = static function (array $l, callable $ob): ?array { $o = array_map(static fn ($h) => [(int)$h[0], $ob((string)$h[1])], $l); usort($o, static fn ($x, $y) => [$x[1], $x[0]] <=> [$y[1], $y[0]]); return $o ?: null; };
    $afterBad = []; $afterSeen = [];
    foreach (plan_weeks_current($db, (string)$GLOBALS['family']) as $i => $meta) {
        $st = plan_weeks_unpack((string)plan_weeks_row($db, (int)$meta['id'])['state_gz']);
        $af = json_decode(json_encode($built['export']['weeks'][$i]['after']), true);
        $want = [
            'bought' => array_map('strval', array_keys($st['bought'])),
            'country_off' => array_map('strval', array_keys(array_filter($st['p'], static fn ($p) => empty($p['on'])))),
            'superstar_from' => $byP($st['fpw'], static fn ($w) => $w === null ? 'old' : $closeOf((int)$w)),
            'hold_until' => $byP($st['p'], static fn ($p) => $p['dl'] ?? null),
            'enrolled_bought' => $byP($st['kb'], static fn ($k) => array_filter(['left' => (int)($k['left'] ?? 0), 'right' => (int)($k['right'] ?? 0)]) ?: null),
            'own' => $byP($st['own'], static function ($w) use ($closeOf) { $o = []; foreach ($w as $k => $v) if ((int)$v) $o[$closeOf((int)$k)] = (int)$v; ksort($o); return $o ?: null; }),
            'carry' => $byP($st['carry'], static function ($sides) use ($closeOf) { $o = []; foreach (['left', 'right'] as $sd) foreach ($sides[$sd] ?? [] as $e) $o[$sd][] = [$closeOf((int)$e[0]), (int)$e[1], (int)$e[2]]; return $o ?: null; }),
            'held' => $byP($st['held'], static fn ($l) => $heldL($l, static fn ($r) => $r)),
            'held_mentorship' => $byP($st['heldm'], static fn ($l) => $heldL($l, static fn ($r) => $r)),
            'customers_seen' => array_map('strval', array_keys($st['seen'])),
            'month_customer_points' => $byP($st['mcust'], static fn ($v) => (int)$v),
            'month_customer_bonus_paid' => $byP($st['cbpaid'], static fn ($v) => (int)$v),
            'reached' => $byP($st['reached'], static fn ($v) => (int)$v),
            'title' => $byP($st['title'], static fn ($v) => (int)$v),
            'second_half_month' => $keyP($st['halves'], static fn ($id) => $id),
            'month_levels' => $byP($st['mlevels'], static fn ($l) => array_map('intval', $l) ?: null),
            'lifestyle_paid' => $keyP(array_filter($st['lived']), static fn ($id) => $id),
            'owed' => $byP($st['owed'], static function ($w) { $o = array_filter(array_map('intval', $w)); ksort($o); return $o ?: null; }),
        ];
        sort($want['bought'], SORT_STRING); sort($want['country_off'], SORT_STRING); sort($want['customers_seen'], SORT_STRING);
        $got = [];
        foreach ($want as $k => $_) {
            $v = $af[$k] ?? null;
            if (in_array($k, ['bought', 'country_off'], true)) { $g = array_map($Pb, $v); sort($g, SORT_STRING); }
            elseif ($k === 'customers_seen') { $g = array_map(static fn ($c) => (string)$back['customers'][$c], $v); sort($g, SORT_STRING); }
            elseif (in_array($k, ['second_half_month', 'lifestyle_paid'], true)) $g = $keyP($v, $Pb);
            elseif (in_array($k, ['held', 'held_mentorship'], true)) $g = $byP(array_combine(array_map($Pb, array_keys($v)), array_values($v)) ?: [], static fn ($l) => $heldL($l, $Ob));
            else { $g = []; foreach ($v as $c => $x) $g[$Pb((string)$c)] = $x; ksort($g, SORT_STRING); }
            $got[$k] = $g;
            if (json_encode($g) !== json_encode($want[$k])) $afterBad[] = $meta['close_at'].' '.$k;
            if ($want[$k] !== []) $afterSeen[$k] = ($afterSeen[$k] ?? 0) + 1;
        }
        if (array_keys($af) != array_keys($want) && array_diff(array_keys($af), array_keys($want))) $afterBad[] = $meta['close_at'].' keys '.implode(',', array_diff(array_keys($af), array_keys($want)));
    }
    return ['bad' => $afterBad, 'seen' => $afterSeen, 'fields' => array_keys($want ?? [])];
}
function pw_export(mysqli $db, string $why): void
{
    static $n = 0, $last = '';
    if ((int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks WHERE is_current=1') === 0) return;
    $built = plan_export_build($db);
    $json = plan_export_json($built['export']);
    if ($json === $last) return;       // the same weeks as the export before (the clean-up at the end)
    $last = $json;
    $x = $built['export'];
    $x['rules_fingerprint'] = '';
    $plain = json_encode($x, PLAN_LOADER_JSON);
    $bad = $built['problems'];
    /* what each standing week carries into the next, field by field against its stored state (E4f counts the fields seen) */
    try { $ac = pw_after_check($db, $built); } catch (Throwable $err) { $ac = ['bad' => ['the after check failed: '.$err->getMessage()], 'seen' => [], 'fields' => []]; }
    foreach (array_slice($ac['bad'], 0, 3) as $b) $bad[] = 'what a week carries differs from its stored state: '.$b;
    foreach ($ac['seen'] as $k => $c) $GLOBALS['pwAfterSeen'][$k] = ($GLOBALS['pwAfterSeen'][$k] ?? 0) + $c;
    if ($ac['fields']) $GLOBALS['pwAfterFields'] = $ac['fields'];
    if (str_contains($plain, 'PW') || str_contains($plain, '@') || preg_match('/(?=[0-9a-f]*[a-f])[0-9a-f]{64}/', $plain)) $bad[] = 'a member ID, order number, email or customer key is in the export';
    $lines = 0; $revisions = 0;
    foreach ($x['weeks'] as $w) {
        $revisions += 1 + count($w['earlier']);
        foreach (array_merge($w['lines'], ...array_column($w['earlier'], 'lines')) as $l) {
            $lines++;
            $note = match ($l[1]) { 'FS', 'Mentorship', 'Retail' => '/^O\d{6}$/', 'Match' => '/^P\d{6} gen \d+$/', default => '/^/' };
            if (!preg_match('/^P\d{6}$/', (string)$l[0]) || !preg_match($note, (string)$l[4])) { $bad[] = "a line not coded: {$l[1]} {$l[4]}"; break 2; }
        }
    }
    /* with PLAN_EXPORT_DIR set: the file, and a line for it in the manifest CI checks the files against */
    $dir = (string)getenv('PLAN_EXPORT_DIR');
    if ($dir !== '') {
        $name = sprintf('pw-%02d-%s.json.gz', ++$n, $why);
        $gz = (string)gzencode($json, 9);
        if (file_put_contents($dir.'/'.$name, $gz) !== strlen($gz)
            || file_put_contents($dir.'/manifest.txt', $name."\t".count($x['weeks'])."\t".$revisions."\t".hash('sha256', $json)."\n", FILE_APPEND) === false) $bad[] = "could not write {$name} to {$dir}";
    }
    $GLOBALS['pwExported'][] = ['why' => $why, 'weeks' => count($x['weeks']), 'revisions' => $revisions, 'lines' => $lines, 'bad' => $bad];
}
function pw_clean(mysqli $db, string $family): void
{
    /* the clean-up runs whatever the export does (it also runs at shutdown, after a stopped run) */
    try { pw_export($db, 'business'); } catch (Throwable $err) { $GLOBALS['pwExported'][] = ['why' => 'business', 'weeks' => 0, 'revisions' => 0, 'lines' => 0, 'bad' => ['the export failed: '.$err->getMessage()]]; }
    plan_weeks_discard($db, $family);
    @$db->query("DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.ref LIKE 'PW%'");
    foreach (["DELETE FROM m_orders WHERE ref LIKE 'PW%'", "DELETE FROM m_people WHERE person_ref LIKE 'PWREF-%'", "DELETE FROM m_member_profiles WHERE member_id LIKE 'PW-%'",
        "DELETE FROM m_sponsor_relationships WHERE source_row_id LIKE 'pw-%'", "DELETE FROM m_binary_positions WHERE source_row_id LIKE 'pw-%'",
        "DELETE FROM m_partner_facts WHERE member_id LIKE 'PW-%'", "DELETE FROM m_customer_first_orders WHERE order_ref LIKE 'PW%'",
        "DELETE FROM m_payment_adjustments WHERE order_ref LIKE 'PW%'", "DELETE FROM m_smartship_runs WHERE run_key LIKE 'pw-%'",
        "DELETE FROM m_bank_transfer_events WHERE order_ref LIKE 'PW%'", "DELETE FROM m_bank_transfer_orders WHERE order_ref LIKE 'PW%'",
        "DELETE FROM m_manual_payment_submissions WHERE order_ref LIKE 'PW%'",
        "DELETE FROM m_rank_status WHERE participant_id LIKE 'PW-%'", "DELETE FROM m_legacy_record_versions WHERE run_ref='pw-run'"] as $sql) @$db->query($sql);
}
register_shutdown_function(static function () use ($db, $family, $savedSettings, $savedCountries): void {
    pw_clean($db, $family);
    @$db->query("DELETE FROM m_settings WHERE setting_key IN ('comp.engine','plan.first_close')");
    foreach ($savedSettings as $s) @$db->query('INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('.pw_e($db, $s['setting_key']).','.pw_e($db, $s['value_json']).",'test')");
    foreach ($savedCountries as $c) @$db->query('UPDATE m_countries SET enabled='.(int)$c['enabled'].',brand_partner_program='.(int)$c['brand_partner_program'].' WHERE country_code='.pw_e($db, $c['country_code']));
});
/* A payment proof as the shop keeps it (payment_proof_record(), then verified and applied or rejected by staff). */
function pw_proof(mysqli $db, string $ref, string $submittedAt, string $status = 'submitted', ?string $appliedAt = null, ?string $rejectedAt = null, string $provider = 'bank_transfer'): void
{
    static $n = 0;
    $n++;
    pw_q($db, 'INSERT INTO m_manual_payment_submissions (submission_ref,order_ref,submitted_by,provider,transaction_ref,transaction_ref_normalized,amount,currency,payer_name,
        proof_file,proof_sha256,proof_mime,proof_size,status,submitted_at,applied_at,rejected_at) VALUES ('
        .pw_e($db, 'PWMP-'.$ref.'-'.$n).','.pw_e($db, $ref).",'pw',".pw_e($db, $provider).','.pw_e($db, 'PWTX'.$n.$ref).','.pw_e($db, 'PWTX'.$n.$ref).",120.00,'USD','PW Payer',"
        .pw_e($db, 'pw-proof-'.$n).",'".hash('sha256', 'pw-proof-'.$n.$ref)."','image/png',10,".pw_e($db, $status).','.pw_e($db, $submittedAt).','.pw_e($db, $appliedAt).','.pw_e($db, $rejectedAt).')');
}
function pw_setting(mysqli $db, string $key, $value): void
{
    pw_q($db, 'DELETE FROM m_settings WHERE setting_key='.pw_e($db, $key));
    if ($value !== null) pw_q($db, 'INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('.pw_e($db, $key).','.pw_e($db, json_encode($value)).",'test')");
    settings_all(true);
}
pw_q($db, "UPDATE m_countries SET enabled=1, brand_partner_program=1 WHERE country_code='NG'");
pw_q($db, "UPDATE m_countries SET brand_partner_program=0 WHERE country_code='US'");
countries_all(false, true);
pw_clean($db, $family);

/* ---------- the small rules ---------- */
pw_ok('points are kept to 2 decimals, rounded down; a share of them too; nothing left is no order',
    plan_loader_points_text('25.0000') === '25.00' && plan_loader_points_text('12.3456') === '12.34' && plan_loader_points_text('25', 1, 2) === '12.50'
    && plan_loader_points_text('100', 2, 3) === '66.66' && plan_loader_points_text('0.004') === '' && plan_loader_points_text('abc') === '');
pw_ok('amounts are read as whole cents, exactly', plan_loader_hundredths('45000.00') === 4500000 && plan_loader_hundredths('29.99') === 2999 && plan_loader_hundredths('-6.5') === -650);
pw_setting($db, 'plan.first_close', null);
$firstUnset = plan_loader_first_close($rules);
pw_setting($db, 'plan.first_close', '2427-01-05 22:00:00');
$firstWrong = plan_loader_first_close($rules);
pw_setting($db, 'plan.first_close', '2427-01-04 22:00:00');
pw_ok('plan.first_close must be a Monday 22:00:00 UTC', $firstUnset === null && $firstWrong === null && plan_loader_first_close($rules) === '2427-01-04 22:00:00');

/* ---------- 2. off and waiting ---------- */
pw_setting($db, 'comp.engine', null);
$r = plan_weeks_run($db, '2427-03-01 00:00:00');
pw_ok('with comp.engine not set (v4) the job does nothing', $r['status'] === 'off' && (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks') === 0, $r['line']);
pw_setting($db, 'comp.engine', 'shadow');
pw_setting($db, 'plan.first_close', null);
$r = plan_weeks_run($db, '2427-03-01 00:00:00');
pw_ok('in shadow, without plan.first_close it waits', $r['status'] === 'waiting' && str_contains($r['line'], 'plan.first_close'), $r['line']);
pw_setting($db, 'plan.first_close', '2427-01-05 22:00:00');
$r = plan_weeks_run($db, '2427-03-01 00:00:00');
pw_ok('a mistyped plan.first_close (a Tuesday) is a failure the owner is told about, not a silent wait',
    $r['status'] === 'failed' && str_contains($r['line'], 'not a Monday 22:00:00 UTC') && cron_failure_lines([$r['line']]) === [$r['line']], $r['line']);
pw_setting($db, 'plan.first_close', '2427-01-04 22:00:00');
$r = plan_weeks_run($db, '2427-01-04 21:59:59');
pw_ok('before the first close has passed it waits', $r['status'] === 'waiting' && str_contains($r['line'], 'first close'), $r['line']);

/* ---------- writing a business into the shop's tables ---------- */
function pw_insert(mysqli $db, string $table, string $cols, array $rows): void
{
    foreach (array_chunk($rows, 800) as $chunk) pw_q($db, "INSERT INTO {$table} ({$cols}) VALUES ".implode(',', $chunk));
}
/* partners: [[id, enroller, parent, side, signup_at UTC, country], ...] (ids already prefixed) */
function pw_partners(mysqli $db, array $partners): void
{
    $people = []; $profiles = []; $sponsors = []; $positions = [];
    foreach ($partners as [$id, $e, $par, $side, $at, $country]) {
        $sha = hash('sha256', 'pw'.$id);
        $people[] = '('.pw_e($db, 'PWREF-'.$id).",'distributor',".pw_e($db, $id).','.pw_e($db, strtolower($id).'@weeks.test').','.pw_e($db, hash('sha256', strtolower($id).'@weeks.test')).",'Weeks','active',1,'{$sha}',".pw_e($db, $at).')';
        $profiles[] = '('.pw_e($db, $id).','.pw_e($db, $country).')';
        if ($e !== null) $sponsors[] = '('.pw_e($db, $id).','.pw_e($db, $e).','.pw_e($db, 'pw-s-'.$id).",'{$sha}','active')";
        if ($par !== null) $positions[] = '('.pw_e($db, $id).','.pw_e($db, $par).','.pw_e($db, $side === 'left' ? 'L' : 'R').','.pw_e($db, 'pw-b-'.$id).",'{$sha}','active')";
    }
    /* a Brand Partner as the shop writes one at sign-up (network.php) and at import: active and allowed to earn */
    pw_insert($db, 'm_people', 'person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,commission_eligible,source_record_sha256,created_at', $people);
    pw_insert($db, 'm_member_profiles', 'member_id,country_code', $profiles);
    if ($sponsors) pw_insert($db, 'm_sponsor_relationships', 'member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status', $sponsors);
    if ($positions) pw_insert($db, 'm_binary_positions', 'member_id,parent_id,leg,source_row_id,source_record_sha256,position_status', $positions);
}
/* orders: [[ref, user_id, email, paid_at, [[is_pack, points, net], ...], options], ...]; options: sponsor, currency, rate, country,
   status (payment_status), state (the order's status), shipped, delivered, created (a reserved order has paid_at null) */
function pw_orders(mysqli $db, array $orders): void
{
    $rows = [];
    foreach ($orders as [$ref, $user, $email, $paid, $lines, $opt]) {
        $sum = 0; foreach ($lines as $l) $sum += plan_loader_hundredths((string)$l[2]);
        $sub = intdiv($sum, 100).'.'.str_pad((string)($sum % 100), 2, '0', STR_PAD_LEFT);
        $rows[] = '('.pw_e($db, $ref).','.pw_e($db, $user).','.pw_e($db, $email).','.pw_e($db, $opt['sponsor'] ?? '').",{$sub},{$sub},{$sub},".pw_e($db, $opt['currency'] ?? 'USD').','
            .pw_e($db, (string)($opt['rate'] ?? '1')).','.pw_e($db, $opt['country'] ?? 'NG').','.pw_e($db, $opt['status'] ?? 'captured').','.pw_e($db, $opt['state'] ?? 'paid').','
            .pw_e($db, $paid).','.pw_e($db, $opt['shipped'] ?? null).','.pw_e($db, $opt['delivered'] ?? null).','.pw_e($db, $opt['created'] ?? $paid).')';
    }
    pw_insert($db, 'm_orders', 'ref,user_id,email,compensation_sponsor_id,subtotal,commissionable_subtotal,total,currency,sales_rate,country_code,payment_status,status,paid_at,shipped_at,delivered_at,created_at', $rows);
    $ids = [];
    foreach (array_chunk(array_column($orders, 0), 800) as $chunk) {
        foreach ($db->query('SELECT id, ref FROM m_orders WHERE ref IN ('.implode(',', array_map(static fn ($r) => pw_e($db, $r), $chunk)).')')->fetch_all() as [$id, $ref]) $ids[$ref] = (int)$id;
    }
    $items = [];
    foreach ($orders as [$ref, , , , $lines]) {
        foreach ($lines as [$pack, $pts, $net]) $items[] = '('.$ids[$ref].",9,'Weeks line',1,{$net},{$pts},{$pts},{$net},".($pack ? 1 : 0).')';
    }
    pw_insert($db, 'm_order_items', 'order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_pack', $items);
}
/* a simulator business: ids prefixed, orders on the Tuesday of their week at 14:00 UTC, sign-ups at 12:00 */
function pw_business(mysqli $db, array $fx, string $tag): void
{
    $first = plan_engine_ts($fx['first_close']);
    $tue = static fn (int $wk, int $h): string => plan_engine_utc($first + ($wk - 1) * 7 * 86400 - 7 * 86400 + $h * 3600);
    $id = static fn ($x) => $x === null ? null : 'PW-'.$tag.'-'.$x;
    $partners = [];
    foreach ($fx['partners'] as [$p, $e, $par, $side, $joinWeek]) $partners[] = [$id($p), $id($e), $id($par), $side, $tue((int)$joinWeek, 12), 'NG'];
    pw_partners($db, $partners);
    $orders = []; $n = 0;
    foreach ($fx['orders'] as [$wk, $kind, $who, $cust, $price, $pts]) {
        $ref = sprintf('PW%s-%06d', $tag, ++$n);   // zero-padded: orders paid in the same second keep the simulator's order
        if ($kind === 'customer') $orders[] = [$ref, '', strtolower('pw-c-'.$tag.'-'.$cust).'@weeks.test', $tue((int)$wk, 14), [[false, $pts, $price]], ['sponsor' => $id($who)]];
        else $orders[] = [$ref, $id($who), strtolower($id($who)).'@weeks.test', $tue((int)$wk, 14), [[$kind === 'pack', $pts, $price]], []];
    }
    pw_orders($db, $orders);
}
/* the standing pay of every stored close: "week\tpartner\tway" => cents (the prefix taken off; owed money as Rank, as the simulator writes it) */
function pw_cells(mysqli $db, string $family, string $prefix): array
{
    $weeks = []; $cells = [];
    foreach (plan_weeks_current($db, $family) as $i => $w) $weeks[(int)$w['id']] = $i + 1;
    if (!$weeks) return [];
    $q = $db->query('SELECT week_id, participant_id, way, cents, note FROM m_plan_week_lines WHERE week_id IN ('.implode(',', array_keys($weeks)).')');
    while ($r = $q->fetch_assoc()) {
        if ($prefix !== '' && !str_starts_with((string)$r['participant_id'], $prefix)) continue;   // partners other tests left behind
        $way = (string)$r['note'] === 'owed from a capped week' ? 'Rank' : (string)$r['way'];
        $k = $weeks[(int)$r['week_id']]."\t".substr((string)$r['participant_id'], strlen($prefix))."\t".$way;
        $cells[$k] = ($cells[$k] ?? 0) + (int)$r['cents'];
    }
    return array_filter($cells);
}
function pw_expected(array $rows): array
{
    $cells = [];
    foreach ($rows as [$wk, $who, $way, $amount]) $cells[$wk."\t".$who."\t".$way] = plan_engine_cents($amount);
    return $cells;
}
function pw_diff(array $mine, array $want): array
{
    $d = [];
    foreach ($want + $mine as $k => $_) if (($mine[$k] ?? 0) !== ($want[$k] ?? 0)) $d[$k] = [$mine[$k] ?? 0, $want[$k] ?? 0];
    return $d;
}
/* A time 400 years later: the same weekday, the same calendar. */
function pw_y(string $utc): string { return ((int)substr($utc, 0, 4) + 400).substr($utc, 4); }
function pw_close(string $first, int $wk): string { return plan_engine_utc(plan_engine_ts($first) + ($wk - 1) * 7 * 86400); }

/* ---------- 3. S1 through the database, every week run twice ---------- */
$t0 = microtime(true);
$fx = json_decode((string)gzdecode((string)file_get_contents(__DIR__.'/fixtures/plan_engine/S1.json.gz')), true);
$fx['first_close'] = pw_y($fx['first_close']);
pw_business($db, $fx, 'S1');
partner_facts_refresh($db);
pw_setting($db, 'plan.first_close', $fx['first_close']);
$twice = true; $once = true; $lines = [];
for ($wk = 1; $wk <= (int)$fx['weeks']; $wk++) {
    $now = plan_engine_utc(plan_engine_ts(pw_close($fx['first_close'], $wk)) + 60);
    $a = plan_weeks_run($db, $now);
    $b = plan_weeks_run($db, $now);
    if ($a['status'] !== 'ok' || $a['new'] !== [pw_close($fx['first_close'], $wk)] || $a['again'] !== []) { $once = false; $lines[] = $a['line']; }
    if ($b['status'] !== 'ok' || $b['new'] !== [] || $b['again'] !== [] || !str_contains($b['line'], 'nothing new')) { $twice = false; $lines[] = $b['line']; }
}
pw_ok('S1: each run after a close works out exactly that close', $once, implode(' | ', array_slice($lines, 0, 3)));
pw_ok('S1: the second run after every close stores nothing', $twice && (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks') === (int)$fx['weeks']
    && (int)pw_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE status<>'shadow' OR is_current<>1 OR revision<>1") === 0 && (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_corrections') === 0);
$want = pw_expected($fx['expected_final']);
$d = pw_diff(pw_cells($db, $family, 'PW-S1-'), $want);
pw_ok(sprintf('S1 through the database: %d partners, %d orders, %d cells, $%s, equal to the approved rules in every cell',
    count($fx['partners']), count($fx['orders']), count($want), plan_engine_money(array_sum($want))), !$d, count($d).' cells differ, e.g. '.json_encode(array_slice($d, 0, 4, true)));
$paidSum = (int)pw_one($db, 'SELECT COALESCE(SUM(paid_cents),0) FROM m_plan_weeks WHERE is_current=1');
pw_ok('S1: each stored week\'s total is the sum of its lines', $paidSum === (int)pw_one($db, 'SELECT COALESCE(SUM(l.cents),0) FROM m_plan_week_lines l JOIN m_plan_weeks w ON w.id=l.week_id WHERE w.is_current=1'));
$current = plan_weeks_current($db, $family);
$last = plan_weeks_row($db, (int)end($current)['id']);
$state = plan_weeks_unpack($last['state_gz']);
$mine = array_filter(array_keys($state['p']), static fn ($id) => str_starts_with((string)$id, 'PW-S1-'));
pw_ok('S1: the stored state reads back whole (its fingerprint matches) and holds all 8,191 partners', hash('sha256', (string)gzuncompress($last['state_gz'])) === (string)$last['state_sha256'] && count($mine) === 8191, (string)count($mine));
echo sprintf("      (%.1f s, %.0f MB at most so far)\n", microtime(true) - $t0, memory_get_peak_usage() / 1e6);
unset($fx, $state, $last);
pw_clean($db, $family);

/* ---------- 4. the 60 random businesses, all weeks in one run ---------- */
$t0 = microtime(true);
$bundle = json_decode((string)gzdecode((string)file_get_contents(__DIR__.'/fixtures/plan_engine/random_teams.json.gz')), true);
$bad = []; $teams = 0; $cellsAll = 0; $kinds = [];
foreach ($bundle['teams'] as $t => $fx) {
    pw_clean($db, $family);
    $fx['first_close'] = pw_y($fx['first_close']);
    $tag = 'R'.$t;
    pw_business($db, $fx, $tag);
    partner_facts_refresh($db);
    pw_setting($db, 'plan.first_close', $fx['first_close']);
    $now = plan_engine_utc(plan_engine_ts(pw_close($fx['first_close'], (int)$fx['weeks'])) + 60);
    $a = plan_weeks_run($db, $now);
    $b = plan_weeks_run($db, $now);
    $d = pw_diff(pw_cells($db, $family, 'PW-'.$tag.'-'), pw_expected($fx['expected_final']));
    foreach ($fx['orders'] as $o) $kinds[$o[1]] = true;
    $cellsAll += count($fx['expected_final']);
    if ($d || count($a['new']) !== (int)$fx['weeks'] || $b['new'] !== [] || $b['again'] !== []) $bad[] = $fx['scenario'].': '.count($d).' cells differ '.json_encode(array_slice($d, 0, 2, true)).' '.$a['line'].' / '.$b['line'];
    $teams++;
}
pw_ok("the 60 random businesses through the database ({$cellsAll} cells; packs, reorders and customer orders): equal in every cell, and a second run stores nothing",
    $teams === 60 && !$bad && isset($kinds['customer'], $kinds['pack'], $kinds['reorder']), implode(' | ', array_slice($bad, 0, 3)));
echo sprintf("      (%.1f s)\n", microtime(true) - $t0);
unset($bundle);
pw_clean($db, $family);

/* ---------- 5. hand-made cases ---------- */
$F = '2427-01-04 22:00:00';   // week 1 is 28 Dec 22:00 to 4 Jan 22:00 (UTC)
$at = static fn (int $wk, string $dayTime): string => plan_engine_utc(plan_engine_ts(pw_close($F, $wk)) - 7 * 86400 + (int)strtotime('1970-01-01 '.$dayTime.' UTC'));
/* the tree: Z bought before the plan; A under Z; B, C, P, F under A; G under F; H under A; I under H; D, K under Z */
pw_partners($db, [
    ['PW-HZ', null, null, null, '2426-11-02 09:00:00', 'NG'],
    ['PW-HA', 'PW-HZ', 'PW-HZ', 'left', '2426-12-29 10:00:00', 'NG'],
    ['PW-HB', 'PW-HA', 'PW-HA', 'left', '2426-12-29 11:00:00', 'NG'],
    ['PW-HC', 'PW-HA', 'PW-HA', 'right', '2426-12-29 11:00:00', 'NG'],
    ['PW-HF', 'PW-HA', 'PW-HB', 'left', '2426-12-29 10:00:00', 'NG'],
    ['PW-HG', 'PW-HF', 'PW-HF', 'left', '2427-01-05 10:00:00', 'NG'],
    ['PW-HH', 'PW-HA', 'PW-HC', 'left', '2427-01-05 10:00:00', 'NG'],
    ['PW-HI', 'PW-HH', 'PW-HH', 'left', '2427-01-12 10:00:00', 'NG'],
    ['PW-HP', 'PW-HA', 'PW-HC', 'right', '2427-01-12 10:00:00', 'NG'],
    ['PW-HD', 'PW-HZ', 'PW-HZ', 'right', '2426-12-29 10:00:00', 'NG'],
    ['PW-HK', 'PW-HZ', 'PW-HD', 'left', '2426-12-30 10:00:00', 'US'],
    ['PW-HL', 'PW-HZ', 'PW-HD', 'right', '2419-05-01 08:00:00', 'NG'],
]);
/* L came over from the old system, never bought, and holds an old Manager title */
pw_q($db, "INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json) VALUES ('pw-run','user_registration','PW-HL','PW-HL','".hash('sha256', 'pwl')."','{\"user_plan\":\"0\",\"registration_date\":\"2419-05-01\"}')");
pw_q($db, "INSERT INTO m_rank_status (participant_id,legacy_title_rank,trail_json) VALUES ('PW-HL',3,'[]')");
/* a customer account (not a partner) */
pw_q($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256,created_at)
    VALUES ('PWREF-PW-HCUST','customer','PW-HCUST','pw-cust1@weeks.test','".hash('sha256', 'pw-cust1@weeks.test')."','Weeks customer','active','".hash('sha256', 'pwcust')."','2426-12-01 00:00:00')");
$pack = static fn ($pts = '100', $net = '120.00') => [[true, $pts, $net]];
$bottle = static fn ($pts = '25', $net = '30.00') => [[false, $pts, $net]];
pw_orders($db, [
    ['PWH-ZPACK', 'PW-HZ', 'pw-hz@weeks.test', '2426-12-20 10:00:00', $pack(), []],                       // before the plan
    ['PWH-CUST0', '', 'pw-cust1@weeks.test', '2426-12-21 10:00:00', $bottle('25', '36.00'), ['sponsor' => 'PW-HZ']],   // a customer before the plan
    ['PWH-A1', 'PW-HA', 'pw-ha@weeks.test', $at(1, '10:00:00'), $pack(), []],
    ['PWH-ZSTART', 'PW-HZ', 'pw-hz@weeks.test', $at(1, '11:00:00'), [[true, '25', '30.00']], []],          // a second Starter: a reorder
    ['PWH-ZLOW', 'PW-HZ', 'pw-hz@weeks.test', $at(1, '12:00:00'), $bottle('25', '29.00'), []],             // under the floor
    ['PWH-US', 'PW-HZ', 'pw-hz@weeks.test', $at(1, '13:00:00'), $bottle('0', '30.00'), ['country' => 'US']],   // no points
    ['PWH-NOBODY', '', 'pw-nobody@weeks.test', $at(1, '14:00:00'), $bottle('25', '36.00'), []],            // nobody behind it
    ['PWH-NGN', 'PW-HD', 'pw-hd@weeks.test', $at(1, '15:00:00'), $bottle('25', '45000.00'), ['currency' => 'NGN', 'rate' => '1500']],
    ['PWH-B2', 'PW-HB', 'pw-hb@weeks.test', $at(2, '10:00:00'), $pack(), ['delivered' => $at(2, '20:00:00')]],
    ['PWH-G2', 'PW-HG', 'pw-hg@weeks.test', $at(2, '23:00:00'), $pack(), []],
    ['PWH-CUST1', '', 'pw-cust1@weeks.test', $at(2, '12:00:00'), $bottle('25', '36.00'), ['sponsor' => 'PW-HA']],
    ['PWH-C3', 'PW-HC', 'pw-hc@weeks.test', $at(3, '10:00:00'), $pack(), ['delivered' => $at(3, '20:00:00')]],
    ['PWH-I3', 'PW-HI', 'pw-hi@weeks.test', $at(3, '23:00:00'), $pack(), []],
    ['PWH-CUST2', 'PW-HCUST', 'PW-HCUST@weeks.test', $at(3, '12:00:00'), $bottle('25', '36.00'), ['sponsor' => 'PW-HA']],
    ['PWH-GUEST', '', 'pw-ha@weeks.test', $at(3, '13:00:00'), $bottle(), []],
    ['PWH-P4', 'PW-HP', 'pw-hp@weeks.test', $at(4, '10:00:00'), $pack(), []],
    ['PWH-F5', 'PW-HF', 'pw-hf@weeks.test', '2427-01-28 10:00:00', $pack(), []],                          // applied on day 31, proof on day 29
    ['PWH-D6', 'PW-HD', 'pw-hd@weeks.test', '2427-02-03 09:00:00', $bottle(), []],                        // a Smartship due Monday 1 Feb, paid 2 days late
    ['PWH-D7', 'PW-HD', 'pw-hd@weeks.test', '2427-02-13 09:00:00', $bottle(), []],                        // a Smartship due 1 Feb, paid 12 days late
    ['PWH-H7', 'PW-HH', 'pw-hh@weeks.test', '2427-02-09 10:00:00', $pack(), []],
]);
pw_q($db, "UPDATE m_orders SET email='pw-cust1@weeks.test' WHERE ref='PWH-CUST2'");   // the customer's account orders on the same email
/* refunds: B's pack inside the 30 days, C's pack 31 days after delivery, half of P's pack inside them */
pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
    ('PWH-B2','test','pw-rb','pw-rb','refund_full',120.00,'USD','".$at(3, '09:00:00')."'),
    ('PWH-C3','test','pw-rc','pw-rc','refund_full',120.00,'USD','".plan_engine_utc(plan_engine_ts($at(3, '20:00:00')) + 31 * 86400 + 3600)."'),
    ('PWH-P4','test','pw-rp','pw-rp','refund_partial',60.00,'USD','".$at(4, '12:00:00')."')");
/* Smartship runs: D's renewals due Monday 1 Feb (Lagos), one paid 2 days late (counts on 1 Feb), one 12 days late */
pw_q($db, "INSERT INTO m_smartship_runs (subscription_id,run_date,due_date,run_key,outcome,order_ref) VALUES
    (990001,'2427-02-03','2427-02-01','pw-ss1','success','PWH-D6'),(990002,'2427-02-13','2427-02-01','pw-ss2','success','PWH-D7')");
/* bank transfers: F's pack, proof on 26 Jan 12:00 (inside F's 28 days), applied 28 Jan; H's pack, proof 2 Feb 12:00 (inside
   H's 28 days), still waiting at the 8 Feb close, applied 9 Feb */
pw_q($db, "INSERT INTO m_bank_transfer_orders (order_ref,payment_reference,bank_account_id,bank_snapshot_json,amount,currency,status,hold_expires_at,created_at) VALUES
    ('PWH-F5','PWREF-F5',1,'{}',120.00,'USD','paid','2427-01-30 10:00:00','2427-01-25 10:00:00'),
    ('PWH-H7','PWREF-H7',1,'{}',120.00,'USD','paid','2427-02-12 10:00:00','2427-02-01 10:00:00')");
pw_q($db, "INSERT INTO m_bank_transfer_events (order_ref,event_type,detail,actor_id,created_at) VALUES
    ('PWH-F5','proof_submitted','pw','pw','2427-01-26 12:00:00'),('PWH-H7','proof_submitted','pw','pw','2427-02-02 12:00:00')");
pw_proof($db, 'PWH-F5', '2427-01-26 12:00:00', 'applied', '2427-01-28 10:00:00');
pw_proof($db, 'PWH-H7', '2427-02-02 12:00:00', 'applied', '2427-02-09 10:00:00');
partner_facts_refresh($db);
pw_setting($db, 'plan.first_close', $F);
$runs = [];
for ($wk = 1; $wk <= 9; $wk++) {
    $now = plan_engine_utc(plan_engine_ts(pw_close($F, $wk)) + 60);
    if ($wk === 4) { pw_q($db, "UPDATE m_member_profiles SET country_code='NG' WHERE member_id='PW-HK'"); }
    $runs[$wk] = plan_weeks_run($db, $now);
    $runs[$wk . 'b'] = plan_weeks_run($db, $now);
}
$week = static function (int $wk) use ($db, $family, $F): array {
    $row = plan_loader_rows($db, 'SELECT * FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND is_current=1', 'ss', [$family, pw_close($F, $wk)])[0] ?? null;
    if (!$row) return ['input' => [], 'lines' => [], 'revision' => 0, 'skipped' => [], 'notes' => []];
    return ['input' => plan_weeks_unpack($row['input_gz']), 'lines' => plan_weeks_lines($db, (int)$row['id']), 'revision' => (int)$row['revision'],
        'skipped' => json_decode((string)$row['skipped_json'], true), 'notes' => json_decode((string)$row['notes_json'], true)];
};
$own = static fn (array $byId): array => array_filter($byId, static fn ($id) => str_starts_with((string)$id, 'PW-H'), ARRAY_FILTER_USE_KEY);
$cents = static fn (array $w, string $who, string $way, ?string $note = null): int => array_sum(array_map(static fn ($l) => $l[0] === $who && $l[1] === $way && ($note === null || $l[4] === $note) ? $l[2] : 0, $w['lines']));
$order = static function (array $w, string $ref): ?array { foreach ($w['input']['orders'] ?? [] as $o) if ($o['ref'] === $ref) return $o; return null; };
$failed = array_filter($runs, static fn ($r) => $r['status'] !== 'ok');
pw_ok('the hand-made weeks all run', !$failed, implode(' | ', array_map(static fn ($r) => $r['line'], $failed)));
$w1 = $week(1); $w2 = $week(2); $w3 = $week(3); $w4 = $week(4); $w5 = $week(5); $w6 = $week(6); $w7 = $week(7);
$join = []; foreach ($w1['input']['partners'] ?? [] as $p) $join[$p['id']] = $p;
pw_ok('Z, whose first pack was paid before the plan, joins as having bought; A, B, C, D, F, K and L join at the first close, G and H the week they sign up',
    !empty($join['PW-HZ']['bought_before']) && empty($join['PW-HA']['bought_before']) && isset($join['PW-HA'], $join['PW-HB'], $join['PW-HC'], $join['PW-HD'], $join['PW-HF'], $join['PW-HK'], $join['PW-HL'])
    && !isset($join['PW-HG']) && !isset($join['PW-HH']) && in_array('PW-HG', array_column($w2['input']['partners'] ?? [], 'id'), true)
    && in_array('PW-HH', array_column($w2['input']['partners'] ?? [], 'id'), true));
pw_ok('the enroller, parent and side come from the tree: F is enrolled by A and placed on B\'s left', ($join['PW-HF']['enroller'] ?? '') === 'PW-HA' && ($join['PW-HF']['parent'] ?? '') === 'PW-HB' && ($join['PW-HF']['side'] ?? '') === 'left');
pw_ok('L, an old member who never bought, keeps the old Manager title and gets 28 days from the plan\'s start; A signed up inside week 1 and keeps their own date',
    ($join['PW-HL']['title'] ?? 0) === 3 && ($join['PW-HL']['hold_from'] ?? '') === '2426-12-28 22:00:00' && !isset($join['PW-HA']['hold_from']) && ($join['PW-HA']['signup_at'] ?? '') === '2426-12-29 10:00:00');
pw_ok('K lives in the US: joins with the country off; switched to Nigeria before the week 4 close, that week turns K on',
    ($join['PW-HK']['country_on'] ?? null) === false && ($join['PW-HA']['country_on'] ?? null) === true && $own($w4['input']['country'] ?? []) === ['PW-HK' => true]);
$zs = $order($w1, 'PWH-ZSTART');
pw_ok('a Starter from Z, who has bought, is counted as a reorder, and the week says so', ($zs['kind'] ?? '') === 'reorder' && ($zs['points'] ?? '') === '25.00'
    && (bool)array_filter($w1['notes'], static fn ($n) => str_contains((string)$n, 'PWH-ZSTART')));
$skip = array_column($w1['skipped'], 'why', 'ref');
pw_ok('a bottle at $29.00 is left out and listed; an order with no points is no order; a customer order with no partner behind it is left out and listed',
    str_contains($skip['PWH-ZLOW'] ?? '', 'under $30') && $order($w1, 'PWH-ZLOW') === null && $order($w1, 'PWH-US') === null && !isset($skip['PWH-US'])
    && str_contains($skip['PWH-NOBODY'] ?? '', 'no partner') && $order($w1, 'PWH-NOBODY') === null);
pw_ok('a naira order is counted in dollars: 45,000 at 1,500 to the dollar is $30.00', ($order($w1, 'PWH-NGN')['price'] ?? '') === '30.00');
$c1 = $order($w2, 'PWH-CUST1'); $c2 = $order($w3, 'PWH-CUST2');
pw_ok('one email is one customer: the guest order before the plan, the guest order in week 2 and the account order in week 3 are the same customer, of the partner frozen on each order',
    ($c1['kind'] ?? '') === 'customer' && ($c1['buyer'] ?? '') === 'PW-HA' && ($c2['customer'] ?? 'x') === ($c1['customer'] ?? 'y') && ($c2['buyer'] ?? '') === 'PW-HA');
$start = plan_weeks_unpack(plan_weeks_row($db, (int)plan_weeks_current($db, $family)[0]['id'])['start_state_gz']);
pw_ok('the customer who bought before the plan starts as already seen, so their first order in the plan counts toward the customer bonus', isset($start['seen'][$c1['customer'] ?? '']) && count($start['seen']) >= 1);
pw_ok('a guest order on A\'s email is A\'s reorder', ($order($w3, 'PWH-GUEST')['buyer'] ?? '') === 'PW-HA' && ($order($w3, 'PWH-GUEST')['kind'] ?? '') === 'reorder');
pw_ok('B\'s pack, refunded inside the 30 days, takes week 2 out again: A\'s Fast Start and Z\'s mentorship on it are gone from the standing week 2',
    $w2['revision'] === 2 && $order($w2, 'PWH-B2') === null && $cents($w2, 'PW-HA', 'FS', 'PWH-B2') === 0 && $cents($w2, 'PW-HZ', 'Mentorship', 'PWH-B2') === 0
    && str_contains($runs[3]['line'], 'worked out again'));
$fix = plan_loader_rows($db, "SELECT participant_id, way, cents, from_revision, to_revision, pay_close FROM m_plan_corrections WHERE for_close=? ORDER BY participant_id, way", 's', [pw_close($F, 2)]);
$fixBy = []; foreach ($fix as $f) $fixBy[$f['participant_id'].'|'.$f['way']] = (int)$f['cents'];
pw_ok('... and the difference is stored as corrections, found at the week 3 run and paid with the next close (week 4): A Fast Start -$20.00, Z mentorship -$4.00',
    ($fixBy['PW-HA|FS'] ?? 0) === -2000 && ($fixBy['PW-HZ|Mentorship'] ?? 0) === -400 && $fix
    && !array_filter($fix, static fn ($f) => (string)$f['pay_close'] !== pw_close($F, 4) || (int)$f['from_revision'] !== 1 || (int)$f['to_revision'] !== 2), json_encode($fix));
pw_ok('C\'s pack, refunded 31 days after delivery, stays in week 3 and is still paid', $w3['revision'] === 1 && $order($w3, 'PWH-C3') !== null && $cents($w3, 'PW-HA', 'FS', 'PWH-C3') === 2000);
$p4 = $order($w4, 'PWH-P4');
pw_ok('half of P\'s pack refunded inside the 30 days: 50 points at $60.00, and A\'s Fast Start is $10.00', ($p4['points'] ?? '') === '50.00' && ($p4['price'] ?? '') === '60.00' && $cents($w4, 'PW-HA', 'FS', 'PWH-P4') === 1000);
$f5 = $order($w5, 'PWH-F5');
pw_ok('F\'s pack, applied on 28 Jan with the proof uploaded on 26 Jan, carries that upload time; F\'s held $20 Fast Start on G is paid, and A\'s $4 mentorship on it',
    ($f5['activated_at'] ?? '') === '2427-01-26 12:00:00' && $cents($w5, 'PW-HF', 'FS', 'PWH-G2') === 2000 && $cents($w5, 'PW-HA', 'Mentorship', 'PWH-G2') === 400);
pw_ok('H\'s proof, uploaded 2 Feb inside the 28 days and still waiting at the 8 Feb close, keeps H\'s held Fast Start that week',
    $own($w6['input']['pending'] ?? []) === ['PW-HH' => '2427-02-02 12:00:00'] && !empty($w6['input']) && ($order($w7, 'PWH-H7')['activated_at'] ?? '') === '2427-02-02 12:00:00'
    && $cents($w7, 'PW-HH', 'FS', 'PWH-I3') === 2000);
$d6in5 = $order($w5, 'PWH-D6');
pw_ok('D\'s Smartship due Monday 1 Feb, paid 2 days late, counts on 1 Feb (00:00 Lagos) in week 5, worked out again; not in week 6',
    $w5['revision'] === 2 && ($d6in5['paid_at'] ?? '') === '2427-01-31 23:00:00' && $order($w6, 'PWH-D6') === null && str_contains($runs[6]['line'], 'worked out again'));
pw_ok('the one paid 12 days late counts when it was paid (week 7)', $order($w7, 'PWH-D7') !== null && $order($w5, 'PWH-D7') === null && ($order($w7, 'PWH-D7')['paid_at'] ?? '') === '2427-02-13 09:00:00');
$secondRuns = array_filter($runs, static fn ($r, $k) => is_string($k) && ($r['new'] !== [] || $r['again'] !== []), ARRAY_FILTER_USE_BOTH);
pw_ok('every second run stored nothing', !$secondRuns, implode(' | ', array_map(static fn ($r) => $r['line'], $secondRuns)));

/* a refund found after later weeks are stored, and a run that stops half way through working them out again */
pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at)
    VALUES ('PWH-H7','test','pw-rh','pw-rh','refund_full',120.00,'USD','2427-02-20 10:00:00')");
$late = plan_engine_utc(plan_engine_ts(pw_close($F, 9)) + 3600);
$fixQuery = 'SELECT for_close, participant_id, way, SUM(cents) c FROM m_plan_corrections GROUP BY for_close, participant_id, way HAVING c<>0 ORDER BY 1,2,3';
$full = plan_weeks_run($db, $late);
$cellsFull = pw_cells($db, $family, '');
$fixFull = $db->query($fixQuery)->fetch_all();
pw_ok('H\'s pack, refunded inside the 30 days and found after the week 9 close: weeks 7, 8 and 9 are worked out again',
    $full['status'] === 'ok' && $full['again'] === [pw_close($F, 7), pw_close($F, 8), pw_close($F, 9)] && $full['new'] === [], $full['line']);
foreach ([pw_close($F, 8), pw_close($F, 9)] as $c) {      // as if the run had stopped after storing week 7 again
    $top = plan_loader_rows($db, 'SELECT id, revision FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND is_current=1', 'ss', [$family, $c])[0];
    pw_q($db, 'DELETE FROM m_plan_week_lines WHERE week_id='.(int)$top['id']);
    pw_q($db, 'DELETE FROM m_plan_weeks WHERE id='.(int)$top['id']);
    pw_q($db, "DELETE FROM m_plan_corrections WHERE for_close='{$c}' AND to_revision=".(int)$top['revision']);
    pw_q($db, 'UPDATE m_plan_weeks SET is_current=1 WHERE plan_family='.pw_e($db, $family)." AND close_at='{$c}' AND revision=".((int)$top['revision'] - 1));
}
$resume = plan_weeks_run($db, $late);
$after2 = plan_weeks_run($db, $late);
pw_ok('a run that stopped after storing week 7 again: the next run finds weeks 8 and 9 were worked out from the old week 7, works them out again, and ends with the same pay and corrections',
    $resume['again'] === [pw_close($F, 8), pw_close($F, 9)] && !pw_diff(pw_cells($db, $family, ''), $cellsFull) && $db->query($fixQuery)->fetch_all() === $fixFull
    && $after2['again'] === [] && $after2['new'] === [] && str_contains((string)pw_one($db, "SELECT reason FROM m_plan_weeks WHERE is_current=1 AND close_at='".pw_close($F, 8)."'"), 'no longer stands'),
    $resume['line'].' / '.$after2['line']);

/* the standing weeks are what working everything out fresh gives */
$before = pw_cells($db, $family, '');
$revs = (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks');
pw_export($db, 'reworked');
plan_weeks_discard($db, $family);
$fresh = plan_weeks_run($db, $late);
$after = pw_cells($db, $family, '');
pw_ok('the weeks worked out again (after three refunds, a late Smartship and a stopped run) equal the same weeks worked out fresh in one run, cell for cell', $fresh['status'] === 'ok' && count($fresh['new']) === 9 && $before && !pw_diff($after, $before) && $revs > 9,
    json_encode(array_slice(pw_diff($after, $before), 0, 4, true)));

/* one run at a time per database; another database's run on the same server does not block this one */
$other = mysqli_init();
$cfg = db_config();
$other->real_connect((string)$cfg['host'], (string)$cfg['user'], (string)$cfg['pass'], (string)$cfg['name'], (int)($cfg['port'] ?? 3306));
$other->query("SELECT GET_LOCK('".$other->real_escape_string(plan_weeks_lock_name($other))."', 0)");
$busy = plan_weeks_run($db, $late);
$other->query('SELECT RELEASE_ALL_LOCKS()');
$other->query("SELECT GET_LOCK('upward_plan_weeks.".substr(hash('sha256', 'another_shop_db'), 0, 32)."', 0)");
$free = plan_weeks_run($db, $late);
$other->query('SELECT RELEASE_ALL_LOCKS()');
$other->close();
pw_ok('while a run holds this database\'s lock another run is skipped; a run for another database on the same server does not block it',
    $busy['status'] === 'skipped' && $free['status'] === 'ok' && str_contains($free['line'], 'nothing new'), $busy['line'].' / '.$free['line']);

/* the settings and the rules cannot change under stored weeks */
pw_setting($db, 'plan.first_close', '2427-01-11 22:00:00');
$r = plan_weeks_run($db, plan_engine_utc(plan_engine_ts($late) + 60));
pw_ok('plan.first_close changed after weeks are stored: the run stops and says how to start again', $r['status'] === 'failed' && str_contains($r['line'], 'discard the shadow weeks to start again (php bin/plan-weeks-discard.php --yes)'), $r['line']);
pw_setting($db, 'plan.first_close', $F);
$changed = $rules; $changed['cap_percent'] = 50;
$r = plan_weeks_run($db, plan_engine_utc(plan_engine_ts($late) + 60), $changed);
pw_ok('the rules changed after weeks are stored: the run stops and says how to start again', $r['status'] === 'failed' && str_contains($r['line'], 'rules changed')
    && str_contains($r['line'], '(php bin/plan-weeks-discard.php --yes)'), $r['line']);
pw_ok('a failed run is a failure line for the scheduler (the owner is told)', cron_failure_lines([$r['line']]) === [$r['line']] && cron_failure_lines(['Reward Plan weeks (shadow, paid to nobody): nothing new']) === []);
$job = require __DIR__.'/../m/cron.d/49-plan-weeks.php';
$jobLog = [];
$job($jobLog);
pw_ok('the job file runs the weeks and logs one line (today is before the test\'s first close, so it waits)', count($jobLog) === 1 && str_starts_with((string)$jobLog[0], 'Reward Plan weeks: the first close is '.$F)
    && (bool)array_filter(cron_job_list(), static fn ($j) => $j['file'] === '49-plan-weeks.php' && str_contains($j['about'], 'Paid to nobody')), json_encode($jobLog));

/* ---------- 6. the audit's cases (step 5 audit, 18 December 2026): each check names what it pins ---------- */
pw_clean($db, $family);
pw_setting($db, 'comp.engine', 'shadow');
$at = static fn (int $wk, string $dayTime): string => plan_engine_utc(plan_engine_ts(pw_close($F, $wk)) - 7 * 86400 + (int)strtotime('1970-01-01 '.$dayTime.' UTC'));
$plus = static fn (string $t, int $sec): string => plan_engine_utc(plan_engine_ts($t) + $sec);
pw_partners($db, [
    ['PW-XO', null, null, null, '2419-03-01 08:00:00', 'NG'],
    ['PW-XA', 'PW-XO', 'PW-XO', 'left', '2426-12-29 10:00:00', 'NG'],
    ['PW-XK', 'PW-XO', 'PW-XO', 'right', '2426-12-01 10:00:00', 'US'],
    ['PW-XB', 'PW-XA', 'PW-XA', 'left', '2426-12-29 11:00:00', 'NG'],
    ['PW-XC', 'PW-XA', 'PW-XA', 'right', '2426-12-29 11:00:00', 'NG'],
    ['PW-XD', 'PW-XA', 'PW-XB', 'left', '2426-12-29 12:00:00', 'NG'],
    ['PW-XE', 'PW-XA', 'PW-XB', 'right', '2426-12-29 12:00:00', 'NG'],
    ['PW-XR', 'PW-XA', 'PW-XC', 'left', '2426-12-29 12:00:00', 'NG'],
    ['PW-XS1', 'PW-XA', 'PW-XC', 'right', '2426-12-30 10:00:00', 'NG'],
    ['PW-XS2', 'PW-XA', 'PW-XD', 'right', '2426-12-30 10:00:00', 'NG'],
    ['PW-XT1', 'PW-XA', 'PW-XD', 'left', '2426-12-30 10:00:00', 'NG'],
    ['PW-XT2', 'PW-XA', 'PW-XD', 'left', '2426-12-30 11:00:00', 'NG'],
    ['PW-XM', 'PW-XK', 'PW-XK', 'left', '2426-12-29 10:00:00', 'NG'],
    ['PW-XN', 'PW-XK', 'PW-XK', 'right', '2427-01-05 10:00:00', 'NG'],
    ['PW-XL1', 'PW-XL2', 'PW-XE', 'left', '2426-12-30 12:00:00', 'NG'],      // enrolled by L2, who is placed under L1: a loop
    ['PW-XL2', 'PW-XA', 'PW-XL1', 'left', '2426-12-30 12:00:00', 'NG'],
    ['PW-XTM', 'PW-XA', null, null, '2426-12-30 13:00:00', 'NG'],             // terminated
    ['PW-XTR', 'PW-XTM', null, null, '2426-12-30 13:00:00', 'NG'],
    ['PW-XE2', 'PW-XA', null, null, '2426-12-30 14:00:00', 'NG'],
    ['PW-XQ', 'PW-XA', null, null, '2427-01-12 10:00:00', 'NG'],             // signs up in week 3, an order of theirs in week 2
    ['PW-XP1', 'PW-XA', null, null, '2426-12-30 15:00:00', 'NG'],
    ['PW-XP2', 'PW-XA', null, null, '2426-12-30 15:00:00', 'NG'],
    ['PW-XP4', 'PW-XA', null, null, '2426-12-30 15:00:00', 'NG'],
]);
pw_q($db, "UPDATE m_people SET canonical_email='pw-shared@weeks.test' WHERE person_ref IN ('PWREF-PW-XS1','PWREF-PW-XS2')");
pw_q($db, "UPDATE m_people SET status='terminated', commission_eligible=0 WHERE person_ref='PWREF-PW-XTM'");
pw_q($db, "INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json) VALUES ('pw-run','user_registration','PW-XO','PW-XO','".hash('sha256', 'pwxo')."','{\"user_plan\":\"1\",\"registration_date\":\"2419-03-01\"}')");
pw_q($db, "INSERT INTO m_rank_status (participant_id,legacy_title_rank,title_rank,override_rank,trail_json) VALUES ('PW-XT1',3,5,8,'[]')");
pw_q($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256,created_at)
    VALUES ('PWREF-PW-XCUST','customer','PW-XCUST','pw-xcust@weeks.test','".hash('sha256', 'pw-xcust@weeks.test')."','X customer','active','".hash('sha256', 'pwxcust')."','2426-12-01 00:00:00')");
pw_q($db, "INSERT INTO m_sponsor_relationships (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status) VALUES ('PW-XCUST','PW-XA','pw-s-PW-XCUST','".hash('sha256', 'pwxcust')."','active')");
$pack = [[true, '100', '120.00']];
$bottle = [[false, '25', '30.00']];
$cbottle = [[false, '25', '36.00']];
$B2 = $at(2, '10:00:00'); $E2d = $at(2, '20:00:00'); $C3d = $at(3, '20:00:00'); $D4d = $at(4, '20:00:00'); $SHP = $at(3, '09:00:00');
pw_orders($db, [
    ['PWX-KPACK', 'PW-XK', 'pw-xk@weeks.test', '2426-12-20 10:00:00', $pack, []],
    ['PWX-A1', 'PW-XA', 'pw-xa@weeks.test', $at(1, '10:00:00'), $pack, []],
    ['PWX-M1', 'PW-XM', 'pw-xm@weeks.test', $at(1, '11:00:00'), $pack, []],
    ['PWX-R1', 'PW-XR', 'pw-xr@weeks.test', $at(1, '12:00:00'), $pack, ['status' => 'refunded']],
    ['PWX-OSS', 'PW-XO', 'pw-xo@weeks.test', '2426-12-30 10:00:00', $bottle, []],
    ['PWX-WK1C', '', 'pw-wk1cust@weeks.test', $at(1, '13:00:00'), $cbottle, ['sponsor' => 'PW-XA']],
    ['PWX-B2', 'PW-XB', 'pw-xb@weeks.test', $B2, $pack, ['status' => 'refunded', 'delivered' => $plus($B2, 10 * 86400)]],
    ['PWX-E2', 'PW-XE', 'pw-xe@weeks.test', $at(2, '12:00:00'), $pack, ['delivered' => $E2d]],
    ['PWX-E2B', 'PW-XE', 'pw-xe@weeks.test', $at(2, '12:30:00'), $pack, ['status' => 'refunded', 'delivered' => $E2d]],
    ['PWX-SHARED', '', 'pw-shared@weeks.test', $at(2, '13:00:00'), $cbottle, ['sponsor' => 'PW-XA']],
    ['PWX-XCUST', 'PW-XCUST', 'pw-xcust@weeks.test', $at(2, '14:00:00'), $cbottle, []],
    ['PWX-GUESTG', '', 'pw-xg@weeks.test', $at(2, '15:00:00'), $cbottle, ['sponsor' => 'PW-XA']],
    ['PWX-LOWER', 'pw-xa', 'someone-else@weeks.test', $at(2, '16:00:00'), $bottle, []],
    ['PWX-Q2', 'PW-XQ', 'pw-xq@weeks.test', $at(2, '17:00:00'), $bottle, []],
    ['PWX-MG', '', 'pw-xm@weeks.test', $at(2, '17:30:00'), $bottle, ['sponsor' => 'PW-XK']],   // a guest order on M's email: M's reorder
    ['PWX-LATE', 'PW-XB', 'pw-xb@weeks.test', $at(2, '18:00:00'), $bottle, ['status' => 'refunded', 'delivered' => $at(11, '10:00:00')]],
    ['PWX-TR2', 'PW-XTR', 'pw-xtr@weeks.test', $at(2, '19:00:00'), $pack, []],
    ['PWX-C3', 'PW-XC', 'pw-xc@weeks.test', $at(3, '10:00:00'), $pack, ['status' => 'refunded', 'delivered' => $C3d]],
    ['PWX-ASTART', 'PW-XA', 'pw-xa@weeks.test', $at(3, '11:00:00'), [[true, '25', '30.00']], []],
    ['PWX-N3', 'PW-XN', 'pw-xn@weeks.test', $at(3, '12:00:00'), $pack, []],
    ['PWX-SHP', 'PW-XM', 'pw-xm@weeks.test', $SHP, $bottle, ['status' => 'refunded', 'shipped' => $plus($SHP, 10 * 86400)]],
    ['PWX-DSP', 'PW-XS2', 'pw-xs2@weeks.test', $at(3, '13:00:00'), $pack, ['status' => 'disputed']],
    ['PWX-NGP', 'PW-XD', 'pw-xd@weeks.test', $at(3, '14:00:00'), [[false, '25', '45000.00']], ['status' => 'partially_refunded', 'currency' => 'NGN', 'rate' => '1500']],
    ['PWX-LOWP', 'PW-XD', 'pw-xd@weeks.test', $at(3, '14:30:00'), [[false, '25', '29.99']], ['status' => 'partially_refunded']],
    ['PWX-SS-B', 'PW-XE2', 'pw-xe2@weeks.test', $at(3, '15:00:00'), $pack, []],                     // inserted first: the lower row id
    ['PWX-SS-A', 'PW-XE2', 'pw-xe2@weeks.test', $at(3, '15:00:00'), [[true, '25', '30.00']], []],  // same second, the earlier ref
    ['PWX-P2', 'PW-XP2', 'pw-xp2@weeks.test', '2427-01-14 10:00:00', $pack, []],
    ['PWX-P1', 'PW-XP1', 'pw-xp1@weeks.test', null, $pack, ['status' => 'unpaid', 'state' => 'reserved', 'created' => '2427-01-07 10:00:00']],
    ['PWX-P4', 'PW-XP4', 'pw-xp4@weeks.test', null, $pack, ['status' => 'unpaid', 'state' => 'reserved', 'created' => '2427-01-05 10:00:00']],
    ['PWX-D4', 'PW-XD', 'pw-xd@weeks.test', $at(4, '10:00:00'), $pack, ['status' => 'partially_refunded', 'delivered' => $D4d]],
    ['PWX-A4', 'PW-XA', 'pw-xa@weeks.test', $at(4, '11:00:00'), $pack, ['status' => 'partially_refunded', 'delivered' => $D4d]],
    ['PWX-ASS', 'PW-XA', 'pw-xa@weeks.test', '2427-02-09 09:00:00', $bottle, []],
    ['PWX-ASS7', 'PW-XA', 'pw-xa@weeks.test', '2427-02-08 21:00:00', $bottle, []],
]);
pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
    ('PWX-R1','test','pw-x1','pw-x1','refund_full',120.00,'USD','".$at(2, '10:00:00')."'),
    ('PWX-B2','test','pw-x2','pw-x2','refund_full',120.00,'USD','".$plus($B2, 35 * 86400)."'),
    ('PWX-E2B','test','pw-x2b','pw-x2b','refund_full',120.00,'USD','".$plus($E2d, 30 * 86400 - 3600)."'),
    ('PWX-E2','test','pw-x3','pw-x3','refund_full',120.00,'USD','".$plus($E2d, 30 * 86400 + 3600)."'),
    ('PWX-C3','test','pw-x4','pw-x4','refund_full',120.00,'USD','".$plus($C3d, 40 * 86400)."'),
    ('PWX-SHP','test','pw-x6','pw-x6','refund_full',30.00,'USD','".$plus($SHP, 35 * 86400)."'),
    ('PWX-NGP','test','pw-x7','pw-x7','refund_partial',2500.00,'NGN','".$at(3, '15:00:00')."'),
    ('PWX-LOWP','test','pw-x7b','pw-x7b','refund_partial',0.30,'USD','".$at(3, '15:00:00')."'),
    ('PWX-A4','test','pw-x8','pw-x8','refund_partial',60.00,'USD','".$at(4, '12:00:00')."'),
    ('PWX-D4','test','pw-x5','pw-x5','refund_partial',60.00,'USD','".$at(6, '10:00:00')."'),
    ('PWX-LATE','test','pw-x9','pw-x9','refund_full',30.00,'USD','".$at(15, '10:00:00')."')");
pw_q($db, "UPDATE m_orders SET payment_status='refunded' WHERE ref='PWX-E2'");   // the shop marks it refunded, made 30 days and an hour after delivery
pw_q($db, "INSERT INTO m_smartship_runs (subscription_id,run_date,due_date,run_key,outcome,order_ref) VALUES
    (990101,'2426-12-30','2426-12-28','pw-x-ss1','success','PWX-OSS'),(990102,'2427-02-09','2427-02-01','pw-x-ss2','success','PWX-ASS'),
    (990103,'2427-02-08','2427-02-01','pw-x-ss3','success','PWX-ASS7')");
/* proofs: P1 a mobile-money proof on a reserved pack (no bank transfer); P2 a first upload rejected, the second applied;
   P4 a proof on a transfer that expired before the close */
pw_proof($db, 'PWX-P1', '2427-01-07 12:00:00', 'submitted', null, null, 'opay');
pw_proof($db, 'PWX-P2', '2427-01-06 09:00:00', 'rejected', null, '2427-01-07 09:00:00');
pw_proof($db, 'PWX-P2', '2427-01-13 09:00:00', 'applied', '2427-01-14 10:00:00');
pw_proof($db, 'PWX-P4', '2427-01-06 12:00:00');
pw_q($db, "INSERT INTO m_bank_transfer_orders (order_ref,payment_reference,bank_account_id,bank_snapshot_json,amount,currency,status,hold_expires_at,closed_reason,closed_at,created_at) VALUES
    ('PWX-P4','PWREF-P4',1,'{}',120.00,'USD','expired','2427-01-09 10:00:00','expired','2427-01-09 10:00:00','2427-01-05 10:00:00')");
partner_facts_refresh($db);
pw_setting($db, 'plan.first_close', $F);
$xweek = static function (int $wk) use ($db, $family, $F): array {
    $row = plan_loader_rows($db, 'SELECT * FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND is_current=1', 'ss', [$family, pw_close($F, $wk)])[0] ?? null;
    if (!$row) return ['input' => [], 'lines' => [], 'revision' => 0, 'skipped' => [], 'notes' => [], 'start' => null, 'reason' => ''];
    return ['input' => plan_weeks_unpack($row['input_gz']), 'lines' => plan_weeks_lines($db, (int)$row['id']), 'revision' => (int)$row['revision'],
        'skipped' => json_decode((string)$row['skipped_json'], true), 'notes' => json_decode((string)$row['notes_json'], true), 'start' => $row['start_state_gz'], 'reason' => (string)$row['reason']];
};
$xc = static fn (array $w, string $who, string $way, ?string $note = null): int => array_sum(array_map(static fn ($l) => $l[0] === $who && $l[1] === $way && ($note === null || $l[4] === $note) ? $l[2] : 0, $w['lines']));
$xo = static function (array $w, string $ref): ?array { foreach ($w['input']['orders'] ?? [] as $o) if ($o['ref'] === $ref) return $o; return null; };
$xj = static function (array $w): array { $j = []; foreach ($w['input']['partners'] ?? [] as $p) $j[$p['id']] = $p; return $j; };
$xown = static fn (array $byId): array => array_filter($byId, static fn ($id) => str_starts_with((string)$id, 'PW-X'), ARRAY_FILTER_USE_KEY);
$xruns = []; $snap = [];
for ($wk = 1; $wk <= 15; $wk++) {
    if ($wk === 2) pw_q($db, "UPDATE m_member_profiles SET country_code='NG' WHERE member_id='PW-XK'");
    if ($wk === 3) pw_q($db, "UPDATE m_binary_positions SET parent_id='PW-XM', leg='L' WHERE member_id='PW-XN'");   // an office move after N joined
    if ($wk === 4) {                                                                                                  // K back in the US; M's email changed by the office
        pw_q($db, "UPDATE m_member_profiles SET country_code='US' WHERE member_id='PW-XK'");
        pw_q($db, "UPDATE m_people SET canonical_email='pw-xm-new@weeks.test' WHERE person_ref='PWREF-PW-XM'");
        partner_facts_refresh($db);
    }
    if ($wk === 5) {                                                                                                  // G signs up on the guest's email; W takes the slot N left
        pw_partners($db, [['PW-XG', 'PW-XA', 'PW-XS1', 'left', '2427-01-27 10:00:00', 'NG'], ['PW-XW', 'PW-XK', 'PW-XK', 'right', '2427-01-27 11:00:00', 'NG']]);
        partner_facts_refresh($db);
    }
    $xruns[$wk] = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, $wk)) + 60));
    if ($wk === 2) $snap['w2_after2'] = $xweek(2);
    if ($wk === 3) $snap['w3_after3'] = $xweek(3);
    if ($wk === 6) $snap['w4_after6'] = $xweek(4);
}
$failedX = array_filter($xruns, static fn ($r) => $r['status'] !== 'ok');
pw_ok('X0 every weekly run is ok: a Starter after a pack in the plan, a second partner on a taken slot, a slot freed by an office move and taken again, a sponsor and a placement that loop, week 1 worked out again',
    !$failedX, implode(' | ', array_map(static fn ($r) => $r['line'], $failedX)));
$x = []; for ($wk = 1; $wk <= 15; $wk++) $x[$wk] = $xweek($wk);
$j1 = $xj($x[1]);
pw_ok('X1 an old member the old system marked as bought joins as bought, with Superstar counting from their first pack on this site, and gets the $20 Fast Start on A\'s week 1 pack',
    !empty($j1['PW-XO']['bought_before']) && !empty($j1['PW-XO']['first_site_pack_next']) && !isset($j1['PW-XO']['first_site_pack_at']) && $xc($x[1], 'PW-XO', 'FS', 'PWX-A1') === 2000,
    json_encode([$j1['PW-XO'] ?? null, $xc($x[1], 'PW-XO', 'FS', 'PWX-A1')]));
pw_ok('X1b K, whose first pack on this site was paid before the plan, joins with that time for Superstar',
    !empty($j1['PW-XK']['bought_before']) && ($j1['PW-XK']['first_site_pack_at'] ?? '') === '2426-12-20 10:00:00', json_encode($j1['PW-XK'] ?? null));
pw_ok('X2 B\'s pack refunded 35 days after payment but 25 days after delivery, found 5 closes later: week 2 loses it and A\'s $20 Fast Start',
    $xo($x[2], 'PWX-B2') === null && $xc($x[2], 'PW-XA', 'FS', 'PWX-B2') === 0
    && (int)pw_one($db, "SELECT COALESCE(SUM(cents),0) FROM m_plan_corrections WHERE for_close='".pw_close($F, 2)."' AND participant_id='PW-XA' AND way='FS' AND pay_close='".pw_close($F, 8)."'") === -2000
    && in_array(pw_close($F, 2), $xruns[7]['again'], true),
    json_encode([$xo($x[2], 'PWX-B2'), $xc($x[2], 'PW-XA', 'FS', 'PWX-B2')]));
pw_ok('X2b a refund timed from shipping when there is no delivery: 35 days after payment, 25 after shipping, takes the bottle out of week 3',
    $xo($x[3], 'PWX-SHP') === null && $xo($snap['w3_after3'], 'PWX-SHP') !== null && ($xruns[8]['again'][0] ?? '') === pw_close($F, 3), $xruns[8]['line']);
pw_ok('X3 the 30 days to the hour: E\'s pack refunded 30 days and 1 hour after delivery stays in week 2 (the shop marks it refunded), the other refunded an hour inside them goes',
    $xo($x[2], 'PWX-E2') !== null && $xc($x[2], 'PW-XA', 'FS', 'PWX-E2') === 2000 && $xo($x[2], 'PWX-E2B') === null && $xo($snap['w2_after2'], 'PWX-E2B') !== null);
pw_ok('X4 C\'s pack, marked refunded by the shop 40 days after delivery, stays in week 3 and A keeps $20',
    $xo($x[3], 'PWX-C3') !== null && $xc($x[3], 'PW-XA', 'FS', 'PWX-C3') === 2000);
$d4 = $xo($snap['w4_after6'], 'PWX-D4');
pw_ok('X5 half of D\'s pack refunded in week 6 (partially_refunded): the week 6 run works week 4 out again at 50 points, $60, A\'s Fast Start $10, and the -$10 correction is paid with the next close (week 7)',
    ($d4['points'] ?? '') === '50.00' && ($d4['price'] ?? '') === '60.00' && $xc($snap['w4_after6'], 'PW-XA', 'FS', 'PWX-D4') === 1000
    && (int)pw_one($db, "SELECT COALESCE(SUM(cents),0) FROM m_plan_corrections WHERE for_close='".pw_close($F, 4)."' AND participant_id='PW-XA' AND way='FS' AND pay_close='".pw_close($F, 7)."'") === -1000,
    json_encode([$d4, $snap['w4_after6']['revision']]));
pw_ok('X6 Smartships due Monday 1 Feb: paid on day 7 (8 Feb, 22:00 Lagos) it counts from 1 Feb in week 5; paid on day 8 (9 Feb) it counts when paid, in week 7',
    ($xo($x[5], 'PWX-ASS7')['paid_at'] ?? '') === '2427-01-31 23:00:00' && ($xo($x[7], 'PWX-ASS')['paid_at'] ?? '') === '2427-02-09 09:00:00' && $xo($x[5], 'PWX-ASS') === null);
pw_ok('X7 a Smartship due 28 Dec (before the plan) paid 30 Dec counts in week 1 at its paid time, not lost', ($xo($x[1], 'PWX-OSS')['paid_at'] ?? '') === '2426-12-30 10:00:00');
pw_ok('X8 a Starter from A, who bought a pack in week 1, is a reorder in week 3', ($xo($x[3], 'PWX-ASTART')['kind'] ?? '') === 'reorder');
$skip2 = array_column($x[2]['skipped'], 'why', 'ref');
pw_ok('X9 a guest order on an email two active partners share is nobody\'s: left out and listed',
    $xo($x[2], 'PWX-SHARED') === null && str_contains($skip2['PWX-SHARED'] ?? '', 'the email belongs to 2 partners'), json_encode([$skip2['PWX-SHARED'] ?? null]));
pw_ok('X10 a second partner on a slot already taken joins with no parent and the week says so',
    array_key_exists('PW-XT2', $j1) && ($j1['PW-XT2']['parent'] ?? null) === null && (bool)array_filter($x[1]['notes'], static fn ($n) => str_contains((string)$n, 'PW-XT2 is placed on PW-XD')));
$startX = plan_weeks_unpack((string)$x[1]['start']);
pw_ok('X11 a customer whose first order is in week 1 is not "seen" before the plan', !isset($startX['seen']['C'.substr(hash('sha256', 'pw-wk1cust@weeks.test'), 0, 32)]));
pw_ok('X12 a customer account with a sponsor and no owner frozen on the order is a customer order of that sponsor',
    ($xo($x[2], 'PWX-XCUST')['kind'] ?? '') === 'customer' && ($xo($x[2], 'PWX-XCUST')['buyer'] ?? '') === 'PW-XA', json_encode($xo($x[2], 'PWX-XCUST')));
pw_ok('X13 week 1 worked out again (R\'s refund) keeps its start state, and the later runs read it', $x[1]['revision'] >= 2 && $x[1]['start'] !== null && $xruns[3]['status'] === 'ok');
pw_ok('X14 K, in the US when week 1 was worked out, stays off in week 1 when it is worked out again after K moved to Nigeria: no Fast Start on M\'s pack',
    $x[1]['revision'] >= 2 && $xc($x[1], 'PW-XK', 'FS', 'PWX-M1') === 0, (string)$xc($x[1], 'PW-XK', 'FS', 'PWX-M1'));
pw_ok('X15 K was on in weeks 2 and 3 (Nigeria) and back in the US from week 4: weeks 2 and 3 worked out again keep K on, $20 Fast Start on N\'s pack',
    $x[3]['revision'] >= 2 && $xc($x[3], 'PW-XK', 'FS', 'PWX-N3') === 2000, (string)$xc($x[3], 'PW-XK', 'FS', 'PWX-N3'));
pw_ok('X16 a member ID on an order in other letter case is that partner\'s', ($xo($x[2], 'PWX-LOWER')['buyer'] ?? '') === 'PW-XA', json_encode($xo($x[2], 'PWX-LOWER')));
$jn2 = $xj($x[2]);
pw_ok('X17 a guest order paid before its email\'s owner signed up stays a customer order of the partner frozen on it, and the sign-up works no stored week out again',
    $xruns[5]['again'] === [] && ($xo($x[2], 'PWX-GUESTG')['kind'] ?? '') === 'customer' && ($xo($x[2], 'PWX-GUESTG')['buyer'] ?? '') === 'PW-XA'
    && $x[2]['revision'] >= 2 && !isset($jn2['PW-XG']), $xruns[5]['line'].' '.json_encode($xo($x[2], 'PWX-GUESTG')));
pw_ok('X17b a guest order matched to a partner by email stays theirs when the week is worked out again after the office changed that partner\'s email',
    $x[2]['revision'] >= 2 && ($xo($x[2], 'PWX-MG')['kind'] ?? '') === 'reorder' && ($xo($x[2], 'PWX-MG')['buyer'] ?? '') === 'PW-XM', json_encode($xo($x[2], 'PWX-MG')));
pw_ok('X18 the tree of a week worked out again stays as it was: N, placed under K on the right in week 2, is still there after an office move',
    $x[2]['revision'] >= 2 && ($jn2['PW-XN']['parent'] ?? '') === 'PW-XK' && ($jn2['PW-XN']['side'] ?? '') === 'right', json_encode($jn2['PW-XN'] ?? null));
$j5 = $xj($x[5]);
pw_ok('X18b W, placed in the slot the office move freed, which N still holds in the plan\'s tree, joins with no parent and the week says so',
    array_key_exists('PW-XW', $j5) && array_key_exists('parent', $j5['PW-XW']) && $j5['PW-XW']['parent'] === null && (bool)array_filter($x[5]['notes'], static fn ($n) => str_contains((string)$n, 'PW-XW is placed on PW-XK\'s right side, which PW-XN holds')));
pw_ok('X18c a sponsor and a placement that loop through each other: one link is dropped with a note, nothing stops',
    array_key_exists('PW-XL1', $j1) && array_key_exists('PW-XL2', $j1) && array_key_exists('parent', $j1['PW-XL2']) && $j1['PW-XL2']['parent'] === null && ($j1['PW-XL1']['enroller'] ?? '') === 'PW-XL2'
    && (bool)array_filter($x[1]['notes'], static fn ($n) => str_contains((string)$n, 'PW-XL2\'s parent PW-XL1 sits under PW-XL2')), json_encode([$j1['PW-XL1'] ?? null, $j1['PW-XL2'] ?? null]));
pw_ok('X19 a partner an order of theirs needs joins the week of the order, before their sign-up', array_key_exists('PW-XQ', $jn2) && !array_key_exists('PW-XQ', $xj($x[3])) && $xo($x[2], 'PWX-Q2') !== null);
$a4 = $xo($x[4], 'PWX-A4');
pw_ok('X21 A\'s second Standard, half refunded inside the 30 days, stays a pack (50 points of the 100 sold): A\'s enroller gets $10 Fast Start',
    ($a4['kind'] ?? '') === 'pack' && ($a4['points'] ?? '') === '50.00' && ($a4['sold_points'] ?? '') === '100.00' && $xc($x[4], 'PW-XO', 'FS', 'PWX-A4') === 1000, json_encode($a4));
pw_ok('X22 an order under a payment dispute, with no refund, counts: S2\'s pack pays A $20 Fast Start', ($xo($x[3], 'PWX-DSP')['kind'] ?? '') === 'pack' && $xc($x[3], 'PW-XA', 'FS', 'PWX-DSP') === 2000);
pw_ok('X23 a terminated partner joins off and is paid nothing, not even on a recruit\'s pack',
    ($j1['PW-XTM']['country_on'] ?? null) === false && !array_filter($x[2]['lines'], static fn ($l) => $l[0] === 'PW-XTM') && $xo($x[2], 'PWX-TR2') !== null, json_encode($j1['PW-XTM'] ?? null));
$ngp = $xo($x[3], 'PWX-NGP');
pw_ok('X24 2,500 naira refunded on a 45,000 naira bottle: 23.61 points at $28.34, the floor rounded up, and the run goes on',
    ($ngp['points'] ?? '') === '23.61' && ($ngp['price'] ?? '') === '28.34', json_encode($ngp));
$skip3 = array_column($x[3]['skipped'], 'why', 'ref');
pw_ok('X24b a bottle sold at $29.99 stays out after 30 cents of it is refunded, though its share would sit on the floor', $xo($x[3], 'PWX-LOWP') === null
    && ($skip3['PWX-LOWP'] ?? '') === '$29.99 for 25.00 points is under $30 a bottle', json_encode($skip3['PWX-LOWP'] ?? null));
pw_ok('X25 old titles come from the old system only: T1 joins with 3, not v4\'s 5 or the office\'s 8', ($j1['PW-XT1']['title'] ?? 0) === 3, json_encode($j1['PW-XT1'] ?? null));
$ssA = $xo($x[3], 'PWX-SS-A'); $ssB = $xo($x[3], 'PWX-SS-B');
pw_ok('X26 two orders in the same second are taken by ref: E2\'s Starter (the earlier ref, the later row) is the first pack, the Standard a pack too',
    ($ssA['kind'] ?? '') === 'pack' && ($ssB['kind'] ?? '') === 'pack', json_encode([$ssA, $ssB]));
$p2 = $xo($x[3], 'PWX-P2');
pw_ok('X27 proofs from the shop\'s proof records: a mobile-money proof on a reserved pack waits at the week 2 close; a first upload rejected before it does not; a proof on a transfer that expired before it does not',
    $xown($x[2]['input']['pending'] ?? []) === ['PW-XP1' => '2427-01-07 12:00:00'], json_encode($xown($x[2]['input']['pending'] ?? [])));
pw_ok('X28 the pack paid on the second upload carries that upload\'s time, not the rejected one\'s', ($p2['activated_at'] ?? '') === '2427-01-13 09:00:00', json_encode($p2));
pw_ok('X29 a refund 13 closes after its week, outside the 12 always looked at (delivered late, refunded inside 30 days of delivery): the week 15 run goes back to week 2 for it',
    $xo($x[2], 'PWX-LATE') === null && ($xruns[15]['again'][0] ?? '') === pw_close($F, 2) && $xo($snap['w2_after2'], 'PWX-LATE') !== null
    && ($xruns[14]['again'] ?? null) === [], $xruns[15]['line']);
pw_ok('X30 each week worked out again says why: week 2 for its orders, week 3 for the week before it',
    str_contains($x[2]['reason'], 'its orders changed') && str_contains($x[3]['reason'], 'the week before it changed'), $x[2]['reason'].' / '.$x[3]['reason']);
pw_ok('X31 the run line shows the corrections both ways', (bool)preg_match('/corrections \+\$[\d.,]+ and -\$[\d.,]+ \(net [+-]\$[\d.,]+, paid with the close of '.preg_quote(pw_close($F, 16), '/').'\)/', $xruns[15]['line']), $xruns[15]['line']);
pw_ok('X32 a revision that stops standing keeps its input, lines and notes (the first week its start too, for the recount) and lets its state go',
    (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks WHERE is_current=0') > 0
    && (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks WHERE is_current=0 AND (state_gz IS NOT NULL OR input_gz IS NULL)') === 0
    && (int)pw_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE is_current=0 AND close_at<>'".pw_close($F, 1)."' AND start_state_gz IS NOT NULL") === 0
    && (int)pw_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE is_current=0 AND close_at='".pw_close($F, 1)."'") > 0
    && (int)pw_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE is_current=0 AND close_at='".pw_close($F, 1)."' AND start_state_gz IS NULL") === 0
    && (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks WHERE is_current=1 AND state_gz IS NULL') === 0);
$dupe = '';
try { $db->query("INSERT INTO m_plan_weeks (plan_family,close_at,revision,is_current,status,reason,rules_fingerprint,orders_digest,as_of,input_gz,state_gz,state_sha256,prev_state_sha256,summary_json,skipped_json,notes_json,paid_cents,line_count,calculated_at)
    SELECT plan_family,close_at,revision+100,1,status,'dupe',rules_fingerprint,orders_digest,as_of,input_gz,state_gz,state_sha256,prev_state_sha256,summary_json,skipped_json,notes_json,paid_cents,line_count,calculated_at FROM m_plan_weeks WHERE is_current=1 AND close_at='".pw_close($F, 3)."'") ?: $dupe = $db->error; }
catch (Throwable $e) { $dupe = $e->getMessage(); }
pw_ok('X33 the database refuses a second standing revision of a close', str_contains($dupe, 'uq_plan_week_current'), $dupe);

/* discard: not while a run holds the lock; then all of it, from the command line */
$other = mysqli_init();
$other->real_connect((string)$cfg['host'], (string)$cfg['user'], (string)$cfg['pass'], (string)$cfg['name'], (int)($cfg['port'] ?? 3306));
$other->query("SELECT GET_LOCK('".$other->real_escape_string(plan_weeks_lock_name($other))."', 0)");
$held = '';
$t1 = microtime(true);
try { plan_weeks_discard($db, $family); } catch (Throwable $e) { $held = $e->getMessage(); }
$other->query('SELECT RELEASE_ALL_LOCKS()');
$other->close();
pw_ok('X34 discard waits for a running job and gives up with a message, removing nothing', str_contains($held, 'a Reward Plan weeks run is working') && (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks') > 0, $held);
$cli = static function (string $args): array {
    $out = []; $code = -1;
    exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../bin/plan-weeks-discard.php').($args !== '' ? ' '.$args : '').' 2>&1', $out, $code);
    return [implode("\n", $out), $code];
};
pw_export($db, 'audit');
[$noYes, $noYesCode] = $cli('');
[$yes, $yesCode] = $cli('--yes');
pw_ok('X35 bin/plan-weeks-discard.php needs --yes, then empties the shadow weeks and their corrections',
    $noYesCode === 2 && str_contains($noYes, 'add --yes') && $yesCode === 0 && str_contains($yes, 'removed')
    && (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks') === 0 && (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_corrections') === 0, $noYes.' / '.$yes);

/* a fresh start over the same records, then comp.engine live */
$freshX = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, 15)) + 60));
$fresh2 = $xweek(2);
pw_ok('X36 a fresh run over the same records works out all 15 weeks; the guest order paid before G signed up is still a customer order, not G\'s',
    $freshX['status'] === 'ok' && count($freshX['new']) === 15 && ($xo($fresh2, 'PWX-GUESTG')['kind'] ?? '') === 'customer' && !isset($xj($fresh2)['PW-XG']), $freshX['line']);
pw_setting($db, 'comp.engine', 'live');
$liveX = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, 16)) + 60));
pw_ok('X37 comp.engine live still works the week out and stores it as shadow', $liveX['status'] === 'ok' && $liveX['new'] === [pw_close($F, 16)]
    && (int)pw_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE status<>'shadow'") === 0, $liveX['line']);
pw_setting($db, 'comp.engine', 'shadow');

/* the partner facts must include everyone who signed up before the close */
pw_q($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,commission_eligible,source_record_sha256,created_at)
    VALUES ('PWREF-PW-XFG','distributor','PW-XFG','pw-xfg@weeks.test','".hash('sha256', 'pw-xfg@weeks.test')."','Weeks','active',1,'".hash('sha256', 'pwxfg')."','2427-02-17 10:00:00')");
$gate = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, 17)) + 60));
partner_facts_refresh($db);
$gateOk = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, 17)) + 60));
pw_ok('X38 a Brand Partner not yet in the partner facts stops the run with a message the owner is told about; once job 47 has them, it goes on',
    $gate['status'] === 'failed' && str_contains($gate['line'], 'partner facts are behind: 1 Brand Partner') && cron_failure_lines([$gate['line']]) === [$gate['line']]
    && $gateOk['status'] === 'ok' && $gateOk['new'] === [pw_close($F, 17)], $gate['line'].' / '.$gateOk['line']);
$off = (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks w LEFT JOIN (SELECT week_id, SUM(cents) c, COUNT(*) n FROM m_plan_week_lines GROUP BY week_id) l ON l.week_id=w.id
    WHERE w.paid_cents<>COALESCE(l.c,0) OR w.line_count<>COALESCE(l.n,0)');
pw_ok('X39 every stored revision\'s paid total and line count are its own lines, week by week', $off === 0 && (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks') > 0, (string)$off);

/* ---------- 7. the re-verify's cases (step 5 re-verify, 18 December 2026): each check names what it pins ---------- */
pw_clean($db, $family);
pw_setting($db, 'comp.engine', 'shadow');
pw_setting($db, 'plan.first_close', 20270104);
$num = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, 2)) + 60));
pw_ok('Y0 a plan.first_close saved as a number, not text, is a failure the owner is told about, not a silent wait',
    $num['status'] === 'failed' && str_contains($num['line'], 'not a Monday 22:00:00 UTC') && cron_failure_lines([$num['line']]) === [$num['line']], $num['line']);
pw_partners($db, [
    ['PW-YU', null, null, null, '2419-03-01 08:00:00', 'NG'],                // old members
    ['PW-YI', 'PW-YU', 'PW-YU', 'left', '2419-03-02 08:00:00', 'NG'],        // inactive in the old system, with a team under them
    ['PW-YR', 'PW-YU', 'PW-YU', 'right', '2426-12-29 05:00:00', 'NG'],
    ['PW-YD', 'PW-YU', 'PW-YI', 'left', '2426-12-29 05:00:00', 'NG'],
    ['PW-YI2', 'PW-YU', 'PW-YR', 'left', '2419-03-03 08:00:00', 'NG'],       // inactive, on the slot the shop then gave N
    ['PW-YN', 'PW-YU', 'PW-YR', 'left', '2426-12-29 05:10:00', 'NG'],
    ['PW-YC', 'PW-YU', 'PW-YU', 'left', '2426-12-29 05:20:00', 'NG'],        // a placement with no side (leg '')
    ['PW-YL', null, null, null, '2419-03-04 08:00:00', 'NG'],
    ['PW-YL2', null, null, null, '2419-03-05 08:00:00', 'NG'],
    ['PW-YL3', null, null, null, '2419-03-06 08:00:00', 'NG'],
    ['PW-YZ', null, null, null, '2426-12-29 05:00:00', 'NG'],
    ['PW-YA', 'PW-YZ', 'PW-YZ', 'left', '2426-12-29 06:00:00', 'NG'],
    ['PW-YX', 'PW-YZ', 'PW-YZ', 'right', '2426-12-29 06:00:00', 'NG'],
    ['PW-YY', 'PW-YX', 'PW-YX', 'left', '2426-12-29 07:00:00', 'NG'],
    ['PW-YH', 'PW-YZ', 'PW-YA', 'left', '2426-12-29 07:00:00', 'NG'],
    ['PW-YS', 'PW-YZ', 'PW-YX', 'right', '2426-12-29 05:00:00', 'NG'],
    ['PW-YV1', 'PW-YZ', null, null, '2426-12-29 08:00:00', 'NG'],            // two partners on one email, one of them inactive
    ['PW-YV2', 'PW-YZ', null, null, '2426-12-29 08:30:00', 'NG'],
    ['PW-YP', 'PW-YZ', null, null, '2426-12-15 08:00:00', 'NG'],            // a pack before the plan, refunded inside its 30 days after week 1
    ['PW-YQ', 'PW-YZ', null, null, '2426-11-15 08:00:00', 'NG'],            // a pack before the plan, refunded after its 30 days
    ['PW-YM', 'PW-YZ', null, null, '2426-12-15 09:00:00', 'NG'],            // a pack before the plan, half refunded inside its 30 days
    ['PW-YO', null, null, null, '2419-03-07 08:00:00', 'NG'],               // an old member whose first site pack (before the plan) is refunded
    ['PW-YB', 'PW-YZ', null, null, '2426-12-01 08:00:00', 'NG'],            // two packs before the plan; the first one's products refunded inside its 30 days after week 1
    ['PW-YT', null, null, null, '2419-03-08 08:00:00', 'NG'],               // an old member with two site packs before the plan; the first one's products refunded in week 7
    ['PW-YK', 'PW-YZ', null, null, '2426-12-01 09:00:00', 'NG'],            // a pack before the plan delivered in week 12, refunded in full when week 1 is outside the 12
    ['PW-YJ', null, null, null, '2426-12-29 05:30:00', 'NG'],               // on their own: two customers' orders refunded in the second a run read up to (Y21, Y22)
    ['PW-Y7', 'PW-YZ', null, null, '2426-12-01 10:00:00', 'NG'],            // a first pack before the plan refunded; next, a shopper pack on their email before their own (Y23)
    ['PW-Y8', 'PW-YZ', null, null, '2426-12-01 10:30:00', 'NG'],            // the same, the shopper pack in the same second as their own
]);
/* a shop customer account (not a Brand Partner) whose member ID is on an order with Y7's email */
pw_q($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,commission_eligible,source_record_sha256,created_at)
    VALUES ('PWREF-PW-Y7C','retail_customer','PW-Y7C','pw-y7c@weeks.test','".hash('sha256', 'pw-y7c@weeks.test')."','Weeks','active',0,'".hash('sha256', 'pwy7c')."','2426-11-01 10:00:00')");
foreach (['PW-YU', 'PW-YI', 'PW-YI2', 'PW-YL', 'PW-YL2', 'PW-YL3', 'PW-YO', 'PW-YT'] as $old) {
    pw_q($db, "INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json) VALUES ('pw-run','user_registration','{$old}','{$old}','"
        .hash('sha256', 'pw'.$old)."','{\"user_plan\":\"1\",\"registration_date\":\"2419-03-01\"}')");
}
/* the old system's import writes an inactive member's person, sponsor row and position as 'inactive' (legacy_preservation.php) */
pw_q($db, "UPDATE m_people SET status='inactive' WHERE person_ref IN ('PWREF-PW-YI','PWREF-PW-YI2','PWREF-PW-YV2')");
pw_q($db, "UPDATE m_sponsor_relationships SET relationship_status='inactive' WHERE member_id IN ('PW-YI','PW-YI2')");
pw_q($db, "UPDATE m_binary_positions SET position_status='inactive' WHERE member_id IN ('PW-YI','PW-YI2')");
pw_q($db, "UPDATE m_binary_positions SET leg='' WHERE member_id='PW-YC'");
pw_q($db, "UPDATE m_people SET canonical_email='pw-yv@weeks.test' WHERE person_ref IN ('PWREF-PW-YV1','PWREF-PW-YV2')");
$pack = [[true, '100', '120.00']];
$bottle = [[false, '25', '30.00']];
$yorders = [
    ['PWY-GA0', '', 'pw-ya-old@weeks.test', '2426-12-10 10:00:00', $pack, []],                // a guest pack before the plan, on the email A gets later
    ['PWY-U1', 'PW-YU', 'pw-yu@weeks.test', $at(1, '08:00:00'), $pack, []],
    ['PWY-S1', 'PW-YS', 'pw-ys@weeks.test', $at(1, '08:30:00'), $pack, []],
    ['PWY-Z1', 'PW-YZ', 'pw-yz@weeks.test', $at(1, '10:00:00'), $pack, []],
    ['PWY-X1', 'PW-YX', 'pw-yx@weeks.test', $at(1, '13:00:00'), $pack, ['delivered' => '2427-03-24 10:00:00']],
    ['PWY-L1S', 'PW-YL', 'pw-yl@weeks.test', $at(1, '14:00:00'), [[true, '25', '30.00']], []],  // L's first pack on this site: a Starter, in the plan
    ['PWY-H1', 'PW-YH', 'pw-yh@weeks.test', $at(1, '14:30:00'), $pack, ['status' => 'partially_refunded']],
    ['PWY-L2', 'PW-YL2', 'pw-yl2@weeks.test', $at(1, '15:00:00'), $pack, ['delivered' => $at(1, '20:00:00')]],
    ['PWY-L3', 'PW-YL3', 'pw-yl3@weeks.test', $at(1, '15:30:00'), $pack, []],
    ['PWY-C5', '', 'pw-yc5@weeks.test', $at(1, '16:00:00'), [[false, '25', '36.00'], [false, '25', '36.00']], ['sponsor' => 'PW-YS']],   // a first order of two products
    ['PWY-Y2', 'PW-YY', 'pw-yy@weeks.test', $at(2, '10:00:00'), $pack, []],
    ['PWY-V2', '', 'pw-yv@weeks.test', $at(2, '11:00:00'), $bottle, []],
    ['PWY-SS', '', 'pw-ysc@weeks.test', '2427-01-18 22:30:00', [[false, '25', '36.00']], ['sponsor' => 'PW-YS', 'delivered' => '2427-04-12 10:00:00']],
    ['PWY-A3', 'PW-YA', 'pw-ya@weeks.test', $at(3, '08:00:00'), [[true, '50', '60.00']], []],   // A's Personal: their first pack
    ['PWY-Z3', 'PW-YZ', 'pw-yz@weeks.test', $at(3, '09:00:00'), $bottle, ['delivered' => $at(3, '20:00:00')]],
    ['PWY-P0', 'PW-YP', 'pw-yp@weeks.test', '2426-12-20 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00']],
    ['PWY-O0', 'PW-YO', 'pw-yo@weeks.test', '2426-12-21 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00']],
    ['PWY-Q0', 'PW-YQ', 'pw-yq@weeks.test', '2426-11-20 10:00:00', $pack, ['delivered' => '2426-11-25 10:00:00']],
    ['PWY-M0', 'PW-YM', 'pw-ym@weeks.test', '2426-12-20 11:00:00', $pack, ['delivered' => '2426-12-24 10:00:00']],
    ['PWY-G0', '', 'pw-yg@weeks.test', '2426-12-22 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00']],   // a guest pack before the plan, on the email G signs up with in week 2
    ['PWY-P3', 'PW-YP', 'pw-yp@weeks.test', $at(3, '11:00:00'), [[true, '50', '60.00']], []],   // P's Personal
    ['PWY-O3', 'PW-YO', 'pw-yo@weeks.test', $at(3, '11:30:00'), [[true, '150', '180.00']], []], // O's Premium
    ['PWY-Q3', 'PW-YQ', 'pw-yq@weeks.test', $at(3, '12:00:00'), [[true, '50', '60.00']], []],   // Q's Personal
    ['PWY-G3', 'PW-YG', 'pw-yg@weeks.test', $at(3, '12:30:00'), [[true, '50', '60.00']], []],   // G's Personal
    ['PWY-B1', 'PW-YB', 'pw-yb@weeks.test', '2426-12-05 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00', 'status' => 'partially_refunded']],
    ['PWY-B2', 'PW-YB', 'pw-yb@weeks.test', '2426-12-16 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00']],
    ['PWY-B3', 'PW-YB', 'pw-yb@weeks.test', $at(3, '14:00:00'), [[true, '50', '60.00']], []],   // B's Personal
    ['PWY-E0', '', 'pw-ye@weeks.test', '2426-12-18 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00', 'status' => 'partially_refunded']],   // two guest packs before the plan on the email E signs up with in week 2
    ['PWY-E1', '', 'pw-ye@weeks.test', '2426-12-23 10:00:00', $pack, ['delivered' => '2426-12-26 10:00:00']],
    ['PWY-E3', 'PW-YE', 'pw-ye@weeks.test', $at(3, '14:30:00'), [[true, '50', '60.00']], []],   // E's Personal
    ['PWY-T1', 'PW-YT', 'pw-yt@weeks.test', '2426-12-20 10:00:00', $pack, ['delivered' => '2427-01-20 10:00:00', 'status' => 'partially_refunded']],
    ['PWY-T2', 'PW-YT', 'pw-yt@weeks.test', '2426-12-22 10:00:00', $pack, ['delivered' => '2426-12-26 10:00:00']],
    ['PWY-K0', 'PW-YK', 'pw-yk@weeks.test', '2426-12-21 10:00:00', $pack, ['delivered' => '2427-03-20 10:00:00']],
    ['PWY-K5', 'PW-YK', 'pw-yk@weeks.test', $at(5, '10:00:00'), [[true, '50', '60.00']], []],   // K's Personal in the plan: a reorder while K0 stands
    ['PWY-F1', '', 'pw-yf@weeks.test', $at(1, '17:00:00'), $pack, ['status' => 'partially_refunded']],   // a guest pack in the plan on the email F signs up with in week 3
    ['PWY-CF0', '', 'pw-ycf@weeks.test', '2426-12-20 12:00:00', [[false, '25', '36.00']], ['sponsor' => 'PW-YQ', 'delivered' => '2426-12-24 10:00:00']],
    ['PWY-CQ0', '', 'pw-ycq@weeks.test', '2426-11-01 12:00:00', [[false, '25', '36.00']], ['sponsor' => 'PW-YQ', 'delivered' => '2426-11-05 10:00:00', 'status' => 'refunded']],   // refunded after its 30 days
    ['PWY-CK0', '', 'pw-yck@weeks.test', '2426-12-20 12:30:00', [[false, '25', '36.00']], ['sponsor' => 'PW-YQ']],
    ['PWY-CL0', '', 'pw-ycl@weeks.test', '2426-12-20 13:00:00', [[false, '25', '36.00']], ['sponsor' => 'PW-YQ', 'delivered' => '2427-03-25 10:00:00']],
    ['PWY-CF3', '', 'pw-ycf@weeks.test', $at(3, '15:00:00'), [[false, '25', '36.00']], ['sponsor' => 'PW-YQ']],
    ['PWY-CK3', '', 'pw-yck@weeks.test', $at(3, '15:30:00'), [[false, '25', '36.00']], ['sponsor' => 'PW-YQ']],
    ['PWY-CQ3', '', 'pw-ycq@weeks.test', $at(3, '16:00:00'), [[false, '25', '36.00']], ['sponsor' => 'PW-YQ']],
    ['PWY-J1', 'PW-YJ', 'pw-yj@weeks.test', $at(1, '11:00:00'), $pack, []],
    ['PWY-JW2', '', 'pw-yjw@weeks.test', $at(2, '12:00:00'), [[false, '25', '36.00']], ['sponsor' => 'PW-YJ', 'delivered' => '2427-04-20 10:00:00']],   // refunded after the week 18 run (Y21)
    ['PWY-JR0', '', 'pw-yjr@weeks.test', '2426-12-20 14:00:00', [[false, '25', '36.00']], ['sponsor' => 'PW-YJ', 'delivered' => '2427-04-25 10:00:00']],   // a customer's only order before the plan, refunded after the week 19 run (Y22)
    ['PWY-JR3', '', 'pw-yjr@weeks.test', $at(3, '16:30:00'), [[false, '25', '36.00']], ['sponsor' => 'PW-YJ']],
    ['PWY-70', 'PW-Y7', 'pw-y7@weeks.test', '2426-12-10 10:00:00', $pack, ['delivered' => '2426-12-20 10:00:00', 'status' => 'partially_refunded']],
    ['PWY-71', 'PW-Y7C', 'pw-y7@weeks.test', '2426-12-11 10:00:00', $pack, []],   // the customer account's member ID: not Y7's pack, as the partner facts read it
    ['PWY-72', '', 'pw-y7@weeks.test', '2426-12-12 10:00:00', $pack, []],         // a shopper pack on Y7's email
    ['PWY-73', 'PW-Y7', 'pw-y7@weeks.test', '2426-12-14 10:00:00', $pack, []],
    ['PWY-80', 'PW-Y8', 'pw-y8@weeks.test', '2426-12-10 10:00:00', $pack, ['delivered' => '2426-12-20 10:00:00', 'status' => 'partially_refunded']],
    ['PWY-82', '', 'pw-y8@weeks.test', '2426-12-14 10:00:00', $pack, []],         // a shopper pack in the same second as Y8's own
    ['PWY-83', 'PW-Y8', 'pw-y8@weeks.test', '2426-12-14 10:00:00', $pack, []],
];
foreach (['D' => ['09:00:00', '09:10:00', '09:20:00'], 'R' => ['09:30:00', '09:40:00', '09:50:00']] as $who => $times) {
    foreach ($times as $k => $t) $yorders[] = ['PWY-'.$who.($k + 1), 'PW-Y'.$who, 'pw-y'.strtolower($who).'@weeks.test', $at(1, $t), $pack, []];
}
pw_orders($db, $yorders);
pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
    ('PWY-X1','test','pw-y1','pw-y1','refund_full',120.00,'USD','2427-04-14 10:00:00'),
    ('PWY-H1','test','pw-y2','pw-y2','refund_partial',60.00,'USD','2427-02-07 10:00:00'),
    ('PWY-L2','test','pw-y3','pw-y3','refund_full',120.00,'USD','".$at(3, '10:00:00')."'),
    ('PWY-Z3','test','pw-y4','pw-y4','refund_full',30.00,'USD','".$at(5, '10:00:00')."'),
    ('PWY-SS','test','pw-y5','pw-y5','refund_full',36.00,'USD','2427-05-01 10:00:00'),
    ('PWY-P0','test','pw-y6','pw-y6','refund_full',120.00,'USD','2427-01-10 10:00:00'),   -- recorded for a time after the week 1 run
    ('PWY-B1','test','pw-y11','pw-y11','refund_partial',120.00,'USD','2427-01-10 12:00:00'),   -- the products of each, the shipping kept (partially_refunded)
    ('PWY-E0','test','pw-y12','pw-y12','refund_partial',120.00,'USD','2427-01-10 13:00:00'),
    ('PWY-T1','test','pw-y13','pw-y13','refund_partial',120.00,'USD','2427-02-14 10:00:00'),
    ('PWY-F1','test','pw-y14','pw-y14','refund_partial',120.00,'USD','".$at(1, '20:00:00')."'),   -- before the week 1 run: week 1's orders do not change later
    ('PWY-CF0','test','pw-y15','pw-y15','refund_full',36.00,'USD','2427-01-10 11:00:00'),   -- a customer's only order before the plan
    ('PWY-CL0','test','pw-y16','pw-y16','refund_full',36.00,'USD','2427-04-04 10:00:00'),
    ('PWY-CQ0','test','pw-y18','pw-y18','refund_full',36.00,'USD','2426-12-20 10:00:00'),
    ('PWY-70','test','pw-y20','pw-y20','refund_partial',120.00,'USD','2426-12-28 10:00:00'),   -- Y7's and Y8's first packs: the products refunded before the plan, the shipping kept
    ('PWY-80','test','pw-y21','pw-y21','refund_partial',120.00,'USD','2426-12-28 10:00:00')");   // the same, delivered late and refunded when week 1 is outside the 12
pw_q($db, "INSERT INTO m_smartship_runs (subscription_id,run_date,due_date,run_key,outcome,order_ref) VALUES (990201,'2427-01-18','2427-01-11','pw-y-ss1','success','PWY-SS')");
partner_facts_refresh($db);
pw_setting($db, 'plan.first_close', $F);
register_shutdown_function(static function () use ($db): void { @$db->query('DROP TRIGGER IF EXISTS pw_weeks_stop'); });
$yruns = []; $ysnap = []; $trigger = false; $gFacts = '';
for ($wk = 1; $wk <= 18; $wk++) {
    $runAt = plan_engine_utc(plan_engine_ts(pw_close($F, $wk)) + 60);
    if ($wk === 2) {                       // after week 1 is stored: three packs bought before the plan refunded in full (P's and O's inside their 30 days, Q's after); W signs up on inactive I's slot
        pw_q($db, "UPDATE m_orders SET payment_status='refunded' WHERE ref IN ('PWY-P0','PWY-O0','PWY-Q0','PWY-CF0')");
        pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
            ('PWY-O0','test','pw-y7','pw-y7','refund_full',120.00,'USD','2427-01-10 10:00:00'),
            ('PWY-Q0','test','pw-y8','pw-y8','refund_full',120.00,'USD','2427-01-10 10:00:00'),
            ('PWY-M0','test','pw-y10','pw-y10','refund_partial',60.00,'USD','2427-01-10 10:00:00')");
        pw_q($db, "UPDATE m_orders SET payment_status='partially_refunded' WHERE ref='PWY-M0'");
        pw_partners($db, [['PW-YW', 'PW-YU', 'PW-YU', 'left', $at(2, '09:00:00'), 'NG'], ['PW-YG', 'PW-YZ', null, null, $at(2, '09:30:00'), 'NG'],
            ['PW-YE', 'PW-YZ', null, null, $at(2, '09:40:00'), 'NG']]);
        partner_facts_refresh($db);
        /* G's guest pack refunded in full after the partner facts were last worked out: they still count it */
        pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
            ('PWY-G0','test','pw-y9','pw-y9','refund_full',120.00,'USD','2427-01-11 10:00:00')");
        pw_q($db, "UPDATE m_orders SET payment_status='refunded' WHERE ref='PWY-G0'");
        $gFacts = (string)pw_one($db, "SELECT first_pack_ref FROM m_partner_facts WHERE member_id='PW-YG'");
    }
    if ($wk === 3) {                       // F signs up on the email of a guest pack bought in week 1, its products refunded the same week
        pw_partners($db, [['PW-YF', 'PW-YZ', null, null, $at(3, '09:00:00'), 'NG']]);
        partner_facts_refresh($db);
    }
    if ($wk === 14) pw_q($db, "UPDATE m_orders SET payment_status='refunded' WHERE ref='PWY-CL0'");
    if ($wk === 15) {                      // K's pack refunded in full in the second the week 14 run read up to, recorded after it read
        pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
            ('PWY-K0','test','pw-y17','pw-y17','refund_full',120.00,'USD','".plan_engine_utc(plan_engine_ts(pw_close($F, 14)) + 60)."')");
        pw_q($db, "UPDATE m_orders SET payment_status='refunded' WHERE ref='PWY-K0'");
    }
    if ($wk === 4) {                       // after week 3 is stored: the office gives A the email a guest pack was bought on before the plan
        pw_q($db, "UPDATE m_people SET canonical_email='pw-ya-old@weeks.test' WHERE person_ref='PWREF-PW-YA'");
        partner_facts_refresh($db);
    }
    if ($wk === 16) {                      // the rework X's late refund starts stops at week 2
        $trigger = (bool)@$db->query("CREATE TRIGGER pw_weeks_stop BEFORE INSERT ON m_plan_weeks FOR EACH ROW BEGIN IF NEW.close_at='".pw_close($F, 2)."' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='pw: stopped half way'; END IF; END");
        $yruns['16a'] = plan_weeks_run($db, $runAt);
        $c16a = plan_loader_rows($db, 'SELECT COALESCE(SUM(CASE WHEN cents>0 THEN cents END),0) plus, COALESCE(SUM(CASE WHEN cents<0 THEN cents END),0) minus FROM m_plan_corrections WHERE plan_family=? AND found_at=?',
            'ss', [$family, $runAt])[0];
        @$db->query('DROP TRIGGER IF EXISTS pw_weeks_stop');
        $runAt = plan_engine_utc(plan_engine_ts(pw_close($F, $wk)) + 960);
    }
    if ($wk === 17) pw_q($db, "UPDATE m_orders SET delivered_at='".$at(17, '10:00:00')."' WHERE ref='PWY-H1'");   // staff mark H's order delivered at last
    $yruns[$wk] = plan_weeks_run($db, $runAt);
    if ($wk === 1) $ysnap['start_after1'] = plan_weeks_unpack((string)$xweek(1)['start']);
    if (in_array($wk, [7, 14, 15], true)) $ysnap['w1_after'.$wk] = $xweek(1);
    if ($wk === 4) $ysnap['w2_after4'] = $xweek(2);
    if ($wk === 5) $ysnap['w3_after5'] = $xweek(3);
    if ($wk === 17) $ysnap['w1_after17'] = $xweek(1);
}
$failedY = array_filter($yruns, static fn ($r, $k) => $r['status'] !== 'ok' && $k !== '16a', ARRAY_FILTER_USE_BOTH);
pw_ok('Y every weekly run of the second business is ok (but the one stopped on purpose)', !$failedY, implode(' | ', array_map(static fn ($r) => $r['line'], $failedY)));
$y = []; for ($wk = 1; $wk <= 18; $wk++) $y[$wk] = $xweek($wk);
$yj1 = $xj($y[1]);
$w3 = $ysnap['w3_after5'];
pw_ok('Y1 A\'s first pack, a Personal, stays a pack when week 3 is worked out again after the office gave A an email with a pack before the plan: Z keeps the $10 Fast Start',
    in_array(pw_close($F, 3), $yruns[5]['again'], true) && $w3['revision'] >= 2 && ($xo($w3, 'PWY-A3')['kind'] ?? '') === 'pack' && $xc($w3, 'PW-YZ', 'FS', 'PWY-A3') === 1000,
    json_encode([$yruns[5]['line'], $xo($w3, 'PWY-A3'), $xc($w3, 'PW-YZ', 'FS', 'PWY-A3')]));
$w2 = $ysnap['w2_after4'];
pw_ok('Y2 a Smartship due Monday 11 Jan paid on day 7 at 22:30 UTC counts two closes back, in week 2; refunded 19 days after a late delivery when week 2 is outside the 12, the week 18 run goes back to week 2 and takes the $6 Retail back',
    ($xo($w2, 'PWY-SS')['paid_at'] ?? '') === '2427-01-10 23:00:00' && $xc($w2, 'PW-YS', 'Retail', 'PWY-SS') === 600
    && ($yruns[18]['again'][0] ?? '') === pw_close($F, 2) && $xo($y[2], 'PWY-SS') === null && $xc($y[2], 'PW-YS', 'Retail', 'PWY-SS') === 0
    && (int)pw_one($db, "SELECT COALESCE(SUM(cents),0) FROM m_plan_corrections WHERE for_close='".pw_close($F, 2)."' AND participant_id='PW-YS' AND way='Retail' AND pay_close='".pw_close($F, 19)."'") === -600,
    $yruns[18]['line']);
$yst = plan_weeks_unpack((string)plan_loader_rows($db, 'SELECT state_gz FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND is_current=1', 'ss', [$family, pw_close($F, 18)])[0]['state_gz']);
$fpw = $yst['fpw'] ?? [];
pw_ok('Y3 old members whose first site pack was bought in the plan join with Superstar waiting for a pack the plan counts: a Starter (a reorder for them) and a pack refunded inside the 30 days start nothing; a pack kept does',
    !empty($yj1['PW-YL']['first_site_pack_next']) && !isset($yj1['PW-YL']['first_site_pack_at']) && !empty($yj1['PW-YL2']['first_site_pack_next']) && !isset($yj1['PW-YL2']['first_site_pack_at'])
    && array_key_exists('PW-YL', $fpw) && $fpw['PW-YL'] === null && array_key_exists('PW-YL2', $fpw) && $fpw['PW-YL2'] === null && is_int($fpw['PW-YL3'] ?? null)
    && $xo($y[1], 'PWY-L2') === null,
    json_encode([$yj1['PW-YL'] ?? null, $yj1['PW-YL2'] ?? null, array_intersect_key($fpw, ['PW-YL' => 1, 'PW-YL2' => 1, 'PW-YL3' => 1])]));
$hasNote = static fn (array $w, string $text): bool => (bool)array_filter($w['notes'], static fn ($n) => str_contains((string)$n, $text));
/* a week's notes as it was first worked out (later runs worked every week out again) */
$rev1Input = static fn (int $wk): array => ['input' => plan_weeks_unpack((string)pw_one($db, "SELECT input_gz FROM m_plan_weeks WHERE plan_family='{$family}' AND close_at='".pw_close($F, $wk)."' AND revision=1"))];
$rev1Notes = static fn (int $wk): array => json_decode((string)pw_one($db, "SELECT notes_json FROM m_plan_weeks WHERE plan_family='{$family}' AND close_at='".pw_close($F, $wk)."' AND revision=1"), true) ?: [];
pw_ok('Y4 an old member the import marked inactive is no link, as the shop pays (comp2_network) and places: no enroller, no parent, said in their week; the 300 points of D under them do not reach U, who is paid no binary',
    array_key_exists('PW-YI', $yj1) && $yj1['PW-YI']['enroller'] === null && $yj1['PW-YI']['parent'] === null && ($yj1['PW-YI']['country_on'] ?? null) === false
    && ($yj1['PW-YD']['parent'] ?? '') === 'PW-YI' && $xc($y[1], 'PW-YU', 'Binary') === 0 && !array_filter($y[1]['lines'], static fn ($l) => $l[0] === 'PW-YI')
    && $hasNote($y[1], "PW-YI's placement under PW-YU is inactive in the shop: joined with no parent")
    && $hasNote($y[1], "PW-YI's link to their sponsor PW-YU is inactive in the shop: joined with no enroller"),
    json_encode([$yj1['PW-YI'] ?? null, $xc($y[1], 'PW-YU', 'Binary'), $y[1]['notes']]));
pw_ok('Y5 a slot an inactive member holds in the shop is free, as the shop\'s placement treats it: the active member the shop put there holds it; a placement with no side joins with no parent; each is said in the week they join, not again',
    ($yj1['PW-YN']['parent'] ?? '') === 'PW-YR' && array_key_exists('PW-YI2', $yj1) && $yj1['PW-YI2']['parent'] === null && array_key_exists('PW-YC', $yj1) && $yj1['PW-YC']['parent'] === null
    && $hasNote($y[1], "PW-YI2's placement under PW-YR is inactive in the shop: joined with no parent")
    && $hasNote($y[1], 'PW-YC is placed under PW-YU on no left or right side: joined with no parent') && !$hasNote($y[1], 'already holds')
    && !$hasNote($y[2], "PW-YI2's placement") && !$hasNote($y[2], 'PW-YC is placed') && !$hasNote($y[5], "PW-YI2's placement")
    && !array_filter(array_merge($rev1Notes(2), $rev1Notes(5)), static fn ($n) => (bool)preg_match("/^PW-Y(I|I2|C)('s| )/", (string)$n)),
    json_encode([$y[1]['notes'], $y[2]['notes'], $rev1Notes(2), $rev1Notes(5)]));
$c5 = array_values(array_filter($y[1]['input']['orders'] ?? [], static fn ($o) => $o['ref'] === 'PWY-C5'));
pw_ok('Y6 a customer\'s first order of two products is one customer order: one $12 Retail, no customer bonus',
    count($c5) === 1 && ($c5[0]['points'] ?? '') === '50.00' && ($c5[0]['price'] ?? '') === '72.00' && $xc($y[1], 'PW-YS', 'Retail', 'PWY-C5') === 1200
    && count(array_filter($y[1]['lines'], static fn ($l) => $l[0] === 'PW-YS' && $l[1] === 'Retail')) === 1 && $xc($y[1], 'PW-YS', 'CustBonus') === 0,
    json_encode([$c5, array_values(array_filter($y[1]['lines'], static fn ($l) => $l[0] === 'PW-YS'))]));
pw_ok('Y7 a guest order on an email an active and an inactive partner share is the active one\'s', ($xo($y[2], 'PWY-V2')['buyer'] ?? '') === 'PW-YV1', json_encode($xo($y[2], 'PWY-V2')));
$chain = plan_weeks_current($db, $family);
$broken = 0;
for ($i = 1; $i < count($chain); $i++) if ((string)$chain[$i]['prev_state_sha256'] !== (string)$chain[$i - 1]['state_sha256']) $broken++;
pw_ok('Y8 a rework that reached back past the 12 closes and stopped half way: the failed run\'s line says what it stored, the next run finishes it from week 2, and every week stands on the one before',
    $trigger && $yruns['16a']['status'] === 'failed' && str_contains($yruns['16a']['line'], 'pw: stopped half way')
    && (int)$c16a['minus'] < 0 && str_contains($yruns['16a']['line'], 'stored before it stopped: 1 close(s) worked out again, corrections +$'.plan_engine_money((int)$c16a['plus'])
        .' and -$'.plan_engine_money(-(int)$c16a['minus']).' (')
    && ($yruns[16]['again'][0] ?? '') === pw_close($F, 2) && $yruns[16]['new'] === [pw_close($F, 16)] && $broken === 0
    && $xo($y[1], 'PWY-X1') === null && $xc($y[2], 'PW-YX', 'FS', 'PWY-Y2') === 0,
    json_encode([$trigger, $yruns['16a']['line'], $c16a, $yruns[16]['line'], $broken]));
$w1 = $ysnap['w1_after17'];
pw_ok('Y9 half of H\'s pack refunded 40 days after payment while unshipped does not count; staff mark it delivered when week 1 is outside the 12, and the week 17 run takes the half out: Z\'s Fast Start $10',
    ($yruns[17]['again'][0] ?? '') === pw_close($F, 1) && ($xo($w1, 'PWY-H1')['points'] ?? '') === '50.00' && $xc($w1, 'PW-YZ', 'FS', 'PWY-H1') === 1000,
    json_encode([$yruns[17]['line'], $xo($w1, 'PWY-H1')]));
$r1j1 = $xj($rev1Input(1));
pw_ok('Y10 packs bought before the plan, refunded in full inside their 30 days after week 1 is stored: week 1 as first worked out still counts P\'s pack (its refund is recorded for a later time), the week 2 run goes back to week 1; P joins as not bought and their first Personal is a pack (Z: $10 Fast Start); old member O\'s Superstar starts from their Premium in the plan; Q\'s pack, refunded after its 30 days, and M\'s, half refunded inside them, still count (Q\'s Personal is a reorder)',
    ($yruns[2]['again'][0] ?? '') === pw_close($F, 1) && ($r1j1['PW-YP']['bought_before_ref'] ?? '') === 'PWY-P0' && !empty($r1j1['PW-YP']['bought_before'])
    && ($r1j1['PW-YO']['first_site_pack_ref'] ?? '') === 'PWY-O0' && array_key_exists('PW-YP', $yj1) && empty($yj1['PW-YP']['bought_before']) && !isset($yj1['PW-YP']['first_site_pack_at'])
    && ($yj1['PW-YP']['hold_from'] ?? '') !== '' && $hasNote($y[1], "PW-YP's pack PWY-P0, bought before the plan, was refunded within 30 days: joined as not bought")
    && $hasNote($y[1], "PW-YO's first site pack PWY-O0, bought before the plan, was refunded within 30 days: joined with Superstar from their first pack in the plan")
    && ($xo($y[3], 'PWY-P3')['kind'] ?? '') === 'pack' && $xc($y[3], 'PW-YZ', 'FS', 'PWY-P3') === 1000
    && !empty($yj1['PW-YO']['bought_before']) && !empty($yj1['PW-YO']['first_site_pack_next']) && !isset($yj1['PW-YO']['first_site_pack_at'])
    && is_int($fpw['PW-YO'] ?? null) && is_int($fpw['PW-YL3'] ?? null) && $fpw['PW-YO'] === $fpw['PW-YL3'] + 2
    && !empty($yj1['PW-YQ']['bought_before']) && ($xo($y[3], 'PWY-Q3')['kind'] ?? '') === 'reorder'
    && !empty($yj1['PW-YM']['bought_before']) && ($yj1['PW-YM']['bought_before_ref'] ?? '') === 'PWY-M0',
    json_encode([$yruns[2]['line'], $yj1['PW-YP'] ?? null, $yj1['PW-YO'] ?? null, $yj1['PW-YQ'] ?? null, $xo($y[3], 'PWY-P3'), $xc($y[3], 'PW-YZ', 'FS', 'PWY-P3'), $xo($y[3], 'PWY-Q3'),
        array_intersect_key($fpw, ['PW-YO' => 1, 'PW-YL3' => 1]), array_values(array_filter($y[1]['notes'], static fn ($n) => str_contains((string)$n, 'before the plan')))]));
$yj2 = $xj($y[2]);
pw_ok('Y11 a partner who signs up after the pack bought before the plan on their email is refunded in full inside its 30 days, while the partner facts still count it, joins as not bought: their first Personal is a pack (Z: $10 Fast Start)',
    $gFacts === 'PWY-G0' && array_key_exists('PW-YG', $yj2) && empty($yj2['PW-YG']['bought_before']) && !isset($yj2['PW-YG']['bought_before_ref'])
    && $hasNote($y[2], "PW-YG's pack PWY-G0, bought before the plan, was refunded within 30 days: joined as not bought")
    && in_array("PW-YG's pack PWY-G0, bought before the plan, was refunded within 30 days: joined as not bought", $rev1Notes(2), true)
    && ($xo($y[3], 'PWY-G3')['kind'] ?? '') === 'pack' && $xc($y[3], 'PW-YZ', 'FS', 'PWY-G3') === 1000,
    json_encode([$gFacts, $yj2['PW-YG'] ?? null, $xo($y[3], 'PWY-G3'), $xc($y[3], 'PW-YZ', 'FS', 'PWY-G3'), $rev1Notes(2)]));
pw_ok('Y12 a partner the shop places after week 1 on the slot an inactive old member had joins under that slot\'s parent: the shop treats the slot as free, and the plan\'s tree is the shop\'s',
    ($yj2['PW-YW']['parent'] ?? '') === 'PW-YU' && ($yj2['PW-YW']['side'] ?? '') === 'left' && ($yj2['PW-YW']['enroller'] ?? '') === 'PW-YU',
    json_encode([$yj2['PW-YW'] ?? null, $y[2]['notes']]));

$r1j2 = $xj($rev1Input(2));
pw_ok('Y13 two packs bought before the plan, the first one\'s products refunded inside its 30 days after week 1 is stored (the shop keeps the shipping, the order stays partially_refunded and the partner facts keep naming it): week 1 worked out again joins B on the second pack, Superstar from it; B\'s first Personal is a reorder (Z: no Fast Start)',
    ($r1j1['PW-YB']['bought_before_ref'] ?? '') === 'PWY-B1' && !empty($yj1['PW-YB']['bought_before']) && ($yj1['PW-YB']['bought_before_ref'] ?? '') === 'PWY-B2'
    && ($yj1['PW-YB']['first_site_pack_at'] ?? '') === '2426-12-16 10:00:00' && ($yj1['PW-YB']['first_site_pack_ref'] ?? '') === 'PWY-B2' && !isset($yj1['PW-YB']['hold_from'])
    && $hasNote($y[1], "PW-YB's pack PWY-B1, bought before the plan, was refunded within 30 days; their pack PWY-B2 stands: joined as bought on another pack")
    && ($xo($y[3], 'PWY-B3')['kind'] ?? '') === 'reorder' && $xc($y[3], 'PW-YZ', 'FS', 'PWY-B3') === 0,
    json_encode([$r1j1['PW-YB'] ?? null, $yj1['PW-YB'] ?? null, $xo($y[3], 'PWY-B3'), array_values(array_filter($y[1]['notes'], static fn ($n) => str_contains((string)$n, 'PW-YB')))]));
pw_ok('Y14 a partner who signs up after the first of two guest packs before the plan on their email had its products refunded inside its 30 days joins on the second, in the week they join as first worked out; E\'s first Personal is a reorder; G\'s join as first worked out has no pack before the plan',
    !empty($r1j2['PW-YE']['bought_before']) && ($r1j2['PW-YE']['bought_before_ref'] ?? '') === 'PWY-E1'
    && ($r1j2['PW-YE']['first_site_pack_at'] ?? '') === '2426-12-23 10:00:00' && ($r1j2['PW-YE']['first_site_pack_ref'] ?? '') === 'PWY-E1'
    && in_array("PW-YE's pack PWY-E0, bought before the plan, was refunded within 30 days; their pack PWY-E1 stands: joined as bought on another pack", $rev1Notes(2), true)
    && ($xo($y[3], 'PWY-E3')['kind'] ?? '') === 'reorder' && $xc($y[3], 'PW-YZ', 'FS', 'PWY-E3') === 0
    && array_key_exists('PW-YG', $r1j2) && empty($r1j2['PW-YG']['bought_before']) && !isset($r1j2['PW-YG']['bought_before_ref']) && !isset($r1j2['PW-YG']['first_site_pack_at']),
    json_encode([$r1j2['PW-YE'] ?? null, $r1j2['PW-YG'] ?? null, $xo($y[3], 'PWY-E3'), $rev1Notes(2)]));
$w1a7 = $ysnap['w1_after7'];
$why = 'worked out again: a pack bought before the plan that a partner joined on was refunded within 30 days';
pw_ok('Y15 an old member\'s first site pack before the plan, its products refunded in week 7 (nothing else changed): the week 7 run goes back to week 1 for it alone, says why, and starts T\'s Superstar from their second site pack before the plan',
    ($r1j1['PW-YT']['first_site_pack_ref'] ?? '') === 'PWY-T1' && ($yruns[7]['again'][0] ?? '') === pw_close($F, 1) && $w1a7['reason'] === $why
    && ($xj($w1a7)['PW-YT']['first_site_pack_at'] ?? '') === '2426-12-22 10:00:00' && ($xj($w1a7)['PW-YT']['first_site_pack_ref'] ?? '') === 'PWY-T2' && !empty($xj($w1a7)['PW-YT']['bought_before'])
    && $hasNote($w1a7, "PW-YT's first site pack PWY-T1, bought before the plan, was refunded within 30 days; their pack PWY-T2 stands: joined with Superstar from another site pack"),
    json_encode([$yruns[7]['line'], $w1a7['reason'], $xj($w1a7)['PW-YT'] ?? null]));
$w1a15 = $ysnap['w1_after15'];
pw_ok('Y16 a pack before the plan delivered in week 12 and refunded in full in the very second the week 14 run read up to, recorded after it read: the week 15 run (14 weeks stored) still sees it and goes back to week 1, past the 12; K joins as not bought (their pack in the plan is no pack before it), and their Personal in week 5, a reorder as first worked out, is their first pack (Z: $10 Fast Start)',
    ($r1j1['PW-YK']['bought_before_ref'] ?? '') === 'PWY-K0' && ($yruns[15]['again'][0] ?? '') === pw_close($F, 1) && $w1a15['reason'] === $why
    && array_key_exists('PW-YK', $xj($w1a15)) && empty($xj($w1a15)['PW-YK']['bought_before']) && ($xj($w1a15)['PW-YK']['hold_from'] ?? '') !== ''
    && $hasNote($w1a15, "PW-YK's pack PWY-K0, bought before the plan, was refunded within 30 days: joined as not bought")
    && ($xo($rev1Input(5), 'PWY-K5')['kind'] ?? '') === 'reorder' && ($xo($y[5], 'PWY-K5')['kind'] ?? '') === 'pack' && $xc($y[5], 'PW-YZ', 'FS', 'PWY-K5') === 1000,
    json_encode([$yruns[15]['line'], $w1a15['reason'], $xj($w1a15)['PW-YK'] ?? null, $xo($y[5], 'PWY-K5'), $xc($y[5], 'PW-YZ', 'FS', 'PWY-K5')]));
$cust = static fn (string $email): string => plan_loader_customer_key('', $email);
$start1 = plan_weeks_unpack((string)$y[1]['start']);
$w1a14 = $ysnap['w1_after14'];
$whyC = 'worked out again: a customer\'s orders before the plan were refunded within 30 days';
pw_ok('Y17 a customer whose only order before the plan is refunded in full inside its 30 days after week 1 is stored is no longer one who bought before: their next order is a first order; one refunded after its 30 days still is (Q\'s customer bonus is on the other two customers\' 50 repeat points, $2.50); one delivered late and refunded when week 1 is outside the 12 sends the week 14 run back to week 1',
    isset($ysnap['start_after1']['seen'][$cust('pw-ycf@weeks.test')], $ysnap['start_after1']['seen'][$cust('pw-yck@weeks.test')], $ysnap['start_after1']['seen'][$cust('pw-ycl@weeks.test')], $ysnap['start_after1']['seen'][$cust('pw-ycq@weeks.test')])
    && !isset($start1['seen'][$cust('pw-ycf@weeks.test')]) && isset($start1['seen'][$cust('pw-yck@weeks.test')]) && !isset($start1['seen'][$cust('pw-ycl@weeks.test')]) && isset($start1['seen'][$cust('pw-ycq@weeks.test')])
    && (string)pw_one($db, "SELECT reason FROM m_plan_weeks WHERE plan_family='{$family}' AND close_at='".pw_close($F, 1)."' AND revision=2") === $whyC
    && $xc($y[3], 'PW-YQ', 'CustBonus') === 250
    && in_array(pw_close($F, 1), $yruns[14]['again'], true) && $w1a14['reason'] === $whyC && !isset(plan_weeks_unpack((string)$w1a14['start'])['seen'][$cust('pw-ycl@weeks.test')]),
    json_encode([array_keys($ysnap['start_after1']['seen'] ?? []), array_keys($start1['seen'] ?? []), $xc($y[3], 'PW-YQ', 'CustBonus'), $yruns[14]['line'], $w1a14['reason']]));
$r1j3 = $xj($rev1Input(3));
pw_ok('Y18 a first site pack paid in the plan and refunded is the week\'s own order: the partner who joins on its email later is not said to have a pack before the plan refunded',
    array_key_exists('PW-YF', $r1j3) && empty($r1j3['PW-YF']['bought_before']) && !array_filter($rev1Notes(3), static fn ($n) => str_contains((string)$n, "PW-YF's"))
    && !array_filter($y[3]['notes'], static fn ($n) => str_contains((string)$n, "PW-YF's")),
    json_encode([$r1j3['PW-YF'] ?? null, $rev1Notes(3)]));
$y7n = "PW-Y7's pack PWY-70, bought before the plan, was refunded within 30 days; their pack PWY-72 stands: joined as bought on another pack";
$y8n = "PW-Y8's pack PWY-80, bought before the plan, was refunded within 30 days; their pack PWY-83 stands: joined as bought on another pack";
pw_ok('Y23 the next pack that stands is found as the partner facts find a first pack: a shopper pack on the partner\'s email wins over their own only when strictly earlier, and an order carrying another member\'s ID (a shop customer account) is not theirs',
    !empty($r1j1['PW-Y7']['bought_before']) && ($r1j1['PW-Y7']['bought_before_ref'] ?? '') === 'PWY-72' && ($r1j1['PW-Y7']['first_site_pack_at'] ?? '') === '2426-12-12 10:00:00'
    && ($r1j1['PW-Y7']['first_site_pack_ref'] ?? '') === 'PWY-72' && in_array($y7n, $rev1Notes(1), true)
    && !empty($r1j1['PW-Y8']['bought_before']) && ($r1j1['PW-Y8']['bought_before_ref'] ?? '') === 'PWY-83' && ($r1j1['PW-Y8']['first_site_pack_at'] ?? '') === '2426-12-14 10:00:00'
    && ($r1j1['PW-Y8']['first_site_pack_ref'] ?? '') === 'PWY-83' && in_array($y8n, $rev1Notes(1), true)
    && ($yj1['PW-Y7']['bought_before_ref'] ?? '') === 'PWY-72' && ($yj1['PW-Y8']['bought_before_ref'] ?? '') === 'PWY-83',
    json_encode([$r1j1['PW-Y7'] ?? null, $r1j1['PW-Y8'] ?? null, array_values(array_filter($rev1Notes(1), static fn ($n) => str_contains((string)$n, 'PW-Y7') || str_contains((string)$n, 'PW-Y8')))]));
$runAt18 = plan_engine_utc(plan_engine_ts(pw_close($F, 18)) + 60);
pw_ok('Y19 after a run every standing week says it was read up to that run, the weeks older than the ones looked at again too, so a refund already seen never sends a later run back through them',
    (int)pw_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE plan_family='{$family}' AND is_current=1 AND as_of<>'{$runAt18}'") === 0
    && (int)pw_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE plan_family='{$family}' AND is_current=1") === 18,
    (string)pw_one($db, "SELECT GROUP_CONCAT(CONCAT(close_at,'@',as_of)) FROM m_plan_weeks WHERE plan_family='{$family}' AND is_current=1 AND as_of<>'{$runAt18}'"));
/* the 30 days and the refund in full, on their own (plan_loader_refunded_in_full) */
pw_orders($db, [
    ['PWT-DLV', '', 'pw-t@weeks.test', '2426-12-01 10:00:00', $pack, ['delivered' => '2426-12-20 10:00:00']],
    ['PWT-SHP', '', 'pw-t@weeks.test', '2426-12-01 10:00:00', $pack, ['shipped' => '2426-12-20 10:00:00']],
    ['PWT-DVS', '', 'pw-t@weeks.test', '2426-12-01 10:00:00', $pack, ['shipped' => '2426-12-02 10:00:00', 'delivered' => '2426-12-20 10:00:00']],
    ['PWT-PAY', '', 'pw-t@weeks.test', '2426-12-01 10:00:00', $pack, []],
    ['PWT-TWO', '', 'pw-t@weeks.test', '2426-12-20 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00']],
    ['PWT-ONE', '', 'pw-t@weeks.test', '2426-12-20 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00']],
    ['PWT-LTE', '', 'pw-t@weeks.test', '2426-12-20 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00']],
    ['PWT-NOW', '', 'pw-t@weeks.test', '2426-12-20 10:00:00', $pack, ['delivered' => '2426-12-24 10:00:00']],
]);
pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
    ('PWT-DLV','test','pw-t1','pw-t1','refund_full',120.00,'USD','2427-01-10 10:00:00'), ('PWT-SHP','test','pw-t2','pw-t2','refund_full',120.00,'USD','2427-01-10 10:00:00'),
    ('PWT-DVS','test','pw-t3','pw-t3','refund_full',120.00,'USD','2427-01-10 10:00:00'), ('PWT-PAY','test','pw-t4','pw-t4','refund_full',120.00,'USD','2427-01-10 10:00:00'),
    ('PWT-TWO','test','pw-t5','pw-t5','refund_partial',60.00,'USD','2427-01-05 10:00:00'), ('PWT-TWO','test','pw-t6','pw-t6','refund_partial',60.00,'USD','2427-01-06 10:00:00'),
    ('PWT-ONE','test','pw-t7','pw-t7','refund_partial',60.00,'USD','2427-01-05 10:00:00'), ('PWT-LTE','test','pw-t8','pw-t8','refund_full',120.00,'USD','2427-01-30 10:00:00'),
    ('PWT-NOW','test','pw-t9','pw-t9','refund_full',120.00,'USD','2427-01-10 10:00:00')");
$tRefs = ['PWT-DLV', 'PWT-SHP', 'PWT-DVS', 'PWT-PAY', 'PWT-TWO', 'PWT-ONE', 'PWT-LTE', 'PWT-NOW'];
$inFull = array_keys(plan_loader_refunded_in_full($db, $tRefs, '2427-02-11 00:00:00'));
sort($inFull);
$early = plan_loader_refunded_in_full($db, ['PWT-NOW', 'PWT-TWO'], '2427-01-05 12:00:00');
pw_ok('Y20 a refund in full counts within 30 days of delivery, else of shipping, else of payment (21 days after a delivery 19 days late counts; 40 days after payment with no stamp does not; 37 days after delivery does not); part refunds add up to a refund in full; a refund recorded after the time read up to does not count yet',
    $inFull === ['PWT-DLV', 'PWT-DVS', 'PWT-NOW', 'PWT-SHP', 'PWT-TWO'] && $early === [],
    json_encode([$inFull, $early]));
/* the 120 s margin on its other two paths, each in a run of its own (the runs up to week 18 all reach back to week 1 or 2 anyway):
   a refund recorded in the very second the run before read up to, recorded after it read */
$fixOf = static fn (int $wk, string $way, string $found): int => (int)pw_one($db, "SELECT COALESCE(SUM(cents),0) FROM m_plan_corrections WHERE plan_family='{$family}' AND for_close='"
    .pw_close($F, $wk)."' AND participant_id='PW-YJ' AND way='{$way}' AND found_at='{$found}'");
$jw2Before = $xc($y[2], 'PW-YJ', 'Retail', 'PWY-JW2');
pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
    ('PWY-JW2','test','pw-y22','pw-y22','refund_full',36.00,'USD','{$runAt18}')");
pw_q($db, "UPDATE m_orders SET payment_status='refunded' WHERE ref='PWY-JW2'");
$runAt19 = plan_engine_utc(plan_engine_ts(pw_close($F, 19)) + 60);
$yruns[19] = plan_weeks_run($db, $runAt19);
$w2a19 = $xweek(2);
pw_ok('Y21 a customer order of week 2, delivered late and refunded in full in the very second the week 18 run read up to (recorded after it read), when week 2 is outside the 12: the week 19 run still sees it, works week 2 out again and takes J\'s $6 Retail back',
    $yruns[19]['status'] === 'ok' && $jw2Before === 600 && ($yruns[19]['again'][0] ?? '') === pw_close($F, 2)
    && $w2a19['reason'] === 'worked out again: its orders changed (a refund, a late Smartship or a payment recorded late)'
    && $xo($w2a19, 'PWY-JW2') === null && $xc($w2a19, 'PW-YJ', 'Retail', 'PWY-JW2') === 0 && $fixOf(2, 'Retail', $runAt19) === -600,
    json_encode([$yruns[19]['line'], $jw2Before, $w2a19['reason'], $fixOf(2, 'Retail', $runAt19)]));
$jr3Before = $xc($xweek(3), 'PW-YJ', 'CustBonus');
$jrSeen = isset(plan_weeks_unpack((string)$xweek(1)['start'])['seen'][$cust('pw-yjr@weeks.test')]);
pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
    ('PWY-JR0','test','pw-y23','pw-y23','refund_full',36.00,'USD','{$runAt19}')");
pw_q($db, "UPDATE m_orders SET payment_status='refunded' WHERE ref='PWY-JR0'");
$runAt20 = plan_engine_utc(plan_engine_ts(pw_close($F, 20)) + 60);
$yruns[20] = plan_weeks_run($db, $runAt20);
$w1a20 = $xweek(1);
pw_ok('Y22 a customer\'s only order before the plan, delivered late and refunded in full in the very second the week 19 run read up to (recorded after it read): the week 20 run still sees it and goes back to week 1; their order in week 3 is a first order (J\'s $1.25 customer bonus taken back)',
    $yruns[20]['status'] === 'ok' && $jrSeen && $jr3Before === 125 && ($yruns[20]['again'][0] ?? '') === pw_close($F, 1) && $w1a20['reason'] === $whyC
    && !isset(plan_weeks_unpack((string)$w1a20['start'])['seen'][$cust('pw-yjr@weeks.test')]) && $xc($xweek(3), 'PW-YJ', 'CustBonus') === 0 && $fixOf(3, 'CustBonus', $runAt20) === -125,
    json_encode([$yruns[20]['line'], $jrSeen, $jr3Before, $w1a20['reason'], $xc($xweek(3), 'PW-YJ', 'CustBonus'), $fixOf(3, 'CustBonus', $runAt20)]));

/* ---------- 8. the export for the independent recount (build step 6), on the business of section 7 as it stands ---------- */
pw_orders($db, [['PWE-TINY', 'PW-YJ', 'pw-yj@weeks.test', $at(21, '10:00:00'), [[false, '25', '30.00']], ['status' => 'partially_refunded']]]);
pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES
    ('PWE-TINY','test','pw-e1','pw-e1','refund_partial',29.99,'USD','".$at(21, '11:00:00')."')");
$tiny = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, 21)) + 60));
$w21 = $xweek(21);
$tinyWhy = array_values(array_filter($w21['skipped'] ?? [], static fn ($s) => $s['ref'] === 'PWE-TINY'));
pw_ok('E0 an order refunded inside its 30 days down to less than a hundredth of a point is listed as left out, never silently lost (the export finds every paid order in one week)',
    $tiny['status'] === 'ok' && $tiny['new'] === [pw_close($F, 21)] && $xo($w21, 'PWE-TINY') === null
    && array_column($tinyWhy, 'why') === ['refunded within 30 days down to no points'], json_encode([$tiny['line'], $tinyWhy]));
$built = plan_export_build($db);
$json = plan_export_json($built['export']);
$stood = plan_weeks_current($db, $family);
$revised = (int)pw_one($db, "SELECT COUNT(DISTINCT close_at) FROM m_plan_weeks WHERE plan_family='{$family}' AND revision>1 AND is_current=1");
pw_ok('E1 the export holds every standing week (some worked out again, with their corrections) and its checks find nothing: every paid order with points is counted or listed in one week, each week stands on the one before, first worked out plus corrections equals each week as it stands',
    $built['problems'] === [] && $built['export']['closes'] === count($stood) && count($stood) >= 20 && $revised >= 2
    && $built['export']['checks']['orders']['missing'] === 0 && $built['export']['checks']['orders']['in_weeks'] > 0
    && $built['export']['format'] === 'upward-plan-recount/2', json_encode([$built['problems'], $built['export']['closes'], $revised, $built['export']['checks']['orders']]));
$leaks = [];
foreach (['partners', 'customers', 'orders'] as $kind) {
    foreach (array_keys($built['map'][$kind]) as $key) {
        $key = (string)$key;
        if (str_contains($json, '"'.$key.'"') || str_contains($json, '"'.$key.' gen ')) $leaks[] = $key;
    }
}
$emails = array_column($db->query("SELECT canonical_email FROM m_people WHERE canonical_email<>''")->fetch_all(), 0);
foreach ($emails as $email) if (str_contains($json, (string)$email)) $leaks[] = $email;
pw_ok('E2 no member ID, customer key, order number or email is in the export (' . count($built['map']['partners']) . ' partners, ' . count($built['map']['orders']) . ' orders, ' . count($built['map']['customers']) . ' customers coded)',
    !$leaks && !str_contains($json, 'PW') && !str_contains($json, '@') && count($built['map']['partners']) > 0 && count($built['map']['customers']) > 0, json_encode(array_slice($leaks, 0, 5)));
pw_ok('E3 the same weeks give the same export, byte for byte', plan_export_json(plan_export_build($db)['export']) === $json);
$back = [];
foreach (['partners', 'customers', 'orders'] as $kind) $back[$kind] = array_flip(array_map('strval', $built['map'][$kind]));
$un = static function (array $wk) use ($back): array {
    $P = static fn ($c) => $c === null ? null : (string)$back['partners'][$c];
    $O = static fn ($c) => (string)$back['orders'][$c];
    $in = $wk['input'];
    $in['partners'] = array_map(static function ($p) use ($P, $O) {
        foreach (['id', 'enroller', 'parent'] as $k) if (array_key_exists($k, $p)) $p[$k] = $P($p[$k]);
        foreach (['bought_before_ref', 'first_site_pack_ref'] as $k) if (isset($p[$k])) $p[$k] = $O($p[$k]);
        return $p;
    }, $in['partners']);
    $map = static fn ($a) => array_combine(array_map($P, array_keys((array)$a)), array_values((array)$a)) ?: [];
    $in['country'] = $map($in['country']);
    $in['pending'] = $map($in['pending']);
    $in['orders'] = array_map(static function ($o) use ($P, $O, $back) {
        $o['ref'] = $O($o['ref']);
        $o['buyer'] = $P($o['buyer']);
        if (isset($o['customer'])) $o['customer'] = (string)$back['customers'][$o['customer']];
        return $o;
    }, $in['orders']);
    $lines = array_map(static function ($l) use ($P, $O, $back) {
        $l[0] = $P($l[0]);
        if (isset($back['orders'][$l[4]])) $l[4] = $O($l[4]);
        elseif ($l[1] === 'Match' && preg_match('/^(P\d{6}) gen (\d+)$/', $l[4], $m)) $l[4] = $P($m[1]).' gen '.$m[2];
        return $l;
    }, $wk['lines']);
    $skipped = array_map(static fn ($x) => ['ref' => $O($x['ref']), 'why' => $x['why']], $wk['skipped']);
    return [$in, $lines, $skipped];
};
$norm = static function (array $x): array { ksort($x); foreach ($x['partners'] as &$p) ksort($p); foreach ($x['orders'] as &$o) ksort($o); return json_decode(json_encode($x), true); };
$same = true; $why = ''; $revsSeen = 0;
$check = static function (array $wk, array $row) use ($db, $un, $norm, &$same, &$why): void {
    if (!$same) return;
    [$in, $lines, $skipped] = $un(json_decode(json_encode($wk), true));
    $tag = $wk['input']['close_at'].' revision '.$row['revision'];
    if ($norm($in) !== $norm(plan_weeks_unpack((string)$row['input_gz']))) { $same = false; $why = 'input of '.$tag; return; }
    if ($lines !== plan_weeks_lines($db, (int)$row['id'])) { $same = false; $why = 'lines of '.$tag; return; }
    if ($skipped !== (json_decode((string)$row['skipped_json'], true) ?: [])) { $same = false; $why = 'left out of '.$tag; return; }
    if ($wk['reason'] !== (string)$row['reason'] || $wk['read_up_to'] !== (string)$row['as_of']) { $same = false; $why = 'reason or time of '.$tag; return; }
    $keys = ['week', 'month', 'month_end', 'sales_hundredth_cents', 'sales', 'points', 'customer_points', 'never_cut_cents', 'cuttable_cents', 'before_cut_cents', 'paid_cents', 'cut', 'factor'];
    $sum = json_decode((string)$row['summary_json'], true) ?: [];
    if (array_diff($keys, array_keys($wk['summary'])) || json_encode($wk['summary']) !== json_encode(array_intersect_key($sum, array_flip($keys)))
        || $wk['notes'] !== count(json_decode((string)$row['notes_json'], true) ?: [])) { $same = false; $why = 'summary or notes of '.$tag; }
};
foreach ($built['export']['weeks'] as $i => $wk) {
    $check($wk, plan_weeks_row($db, (int)$stood[$i]['id']));
    foreach ($wk['earlier'] as $old) {
        $id = (int)pw_one($db, "SELECT id FROM m_plan_weeks WHERE plan_family='{$family}' AND close_at='{$wk['close_at']}' AND revision=".(int)$old['revision']);
        $check($old, plan_weeks_row($db, $id));
        $revsSeen++;
    }
    $fixWant = array_map(static fn ($c) => [(int)$c[0], (int)$c[1], (string)$c[2], (string)$c[3], (int)$c[4], (string)$c[5]],
        $db->query("SELECT from_revision, to_revision, participant_id, way, cents, pay_close FROM m_plan_corrections WHERE plan_family='{$family}' AND for_close='{$wk['close_at']}' ORDER BY to_revision, id")->fetch_all());
    $fixBack = array_map(static fn ($c) => [$c[0], $c[1], (string)$back['partners'][$c[2]], $c[3], $c[4], $c[5]], $wk['corrections']);
    if ($same && $fixBack !== $fixWant) { $same = false; $why = 'corrections of '.$wk['close_at']; }
}
$revsWant = (int)pw_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE plan_family='{$family}' AND is_current=0");
$startBack = array_map(static fn ($c) => (string)($back['customers'][$c] ?? '?'), $built['export']['start']['customers_seen']);
$startWant = array_map('strval', array_keys(plan_weeks_unpack((string)plan_weeks_row($db, (int)$stood[0]['id'])['start_state_gz'])['seen'] ?? []));
sort($startBack, SORT_STRING); sort($startWant, SORT_STRING);
pw_ok('E4 the codes turn back into exactly what was stored, value for value: every revision of every week (who joined, switches, waiting proofs, orders, pay lines, orders left out and why), the corrections between them, and the customers who bought before the plan',
    $same && count($built['export']['weeks']) === count($stood) && $revsSeen === $revsWant && $revsWant > 0 && $startWant !== [] && $startBack === $startWant,
    $why.' '.json_encode([$revsSeen, $revsWant, count($startBack), count($startWant)]));
/* what each week carries into the next, read straight from each standing week's stored state, field by field (pw_after_check) */
$ac = pw_after_check($db, $built);
$afterBad = $ac['bad'];
$afterSeen = $ac['seen'];
pw_ok('E4b what every week carries into the next is in the export exactly as the engine stored it, every field (carry entries in order, own points, held money by order, owed by way, holds, Superstar start, enrollees who bought, customers, the month\'s counts, ranks, titles, halves, month levels, Lifestyle counts, partners off)',
    $afterBad === [] && ($afterSeen['carry'] ?? 0) > 0 && ($afterSeen['own'] ?? 0) > 0 && ($afterSeen['hold_until'] ?? 0) > 0 && ($afterSeen['customers_seen'] ?? 0) > 0,
    json_encode([array_slice($afterBad, 0, 5), $afterSeen]));
/* the shop's records of every order the weeks can hold, as they stand, read here with the test's own queries */
$pwRecords = static function (array $built) use ($db): array {
    $back = array_flip(array_map('strval', $built['map']['orders']));
    $open = plan_engine_utc(plan_engine_ts((string)$built['export']['first_close']) - 7 * 86400);
    $until = plan_engine_utc(plan_engine_ts((string)$built['export']['last_close']) + 8 * 86400);
    $want = [];
    foreach ($db->query("SELECT o.ref, o.paid_at, o.delivered_at, o.shipped_at, o.commissionable_subtotal, o.sales_rate, i.is_pack, i.line_bv, i.net_line_sales
        FROM m_orders o JOIN m_order_items i ON i.order_id=o.id WHERE o.paid_at>='{$open}' AND o.paid_at<'{$until}'
        AND o.payment_status IN ('captured','partially_refunded','refunded','disputed') AND i.line_bv>0 ORDER BY o.paid_at, o.ref, i.id")->fetch_all(MYSQLI_ASSOC) as $r) {
        $want[$r['ref']] ??= ['paid_at' => $r['paid_at'], 'delivered_at' => $r['delivered_at'], 'shipped_at' => $r['shipped_at'], 'subtotal' => $r['commissionable_subtotal'],
            'sales_rate' => $r['sales_rate'], 'smartship_due' => null, 'refunds' => [], 'proof_applied' => null, 'lines' => []];
        $want[$r['ref']]['lines'][] = [(int)$r['is_pack'] === 1, $r['line_bv'], $r['net_line_sales']];
    }
    foreach (array_keys($want) as $ref) {
        $e = $db->real_escape_string((string)$ref);
        $due = pw_one($db, "SELECT MIN(due_date) FROM m_smartship_runs WHERE order_ref='{$e}' AND due_date IS NOT NULL");
        $want[$ref]['smartship_due'] = $due === null ? null : substr((string)$due, 0, 10);
        $want[$ref]['refunds'] = array_map(static fn ($x) => [(string)$x[0], (string)$x[1], (string)$x[2]],
            $db->query("SELECT kind, amount, created_at FROM m_payment_adjustments WHERE order_ref='{$e}' AND kind IN ('refund_full','refund_partial') ORDER BY created_at, id")->fetch_all());
        $proof = pw_one($db, "SELECT MIN(submitted_at) FROM m_manual_payment_submissions WHERE order_ref='{$e}' AND status='applied'");
        $want[$ref]['proof_applied'] = $proof === null ? null : (string)$proof;
    }
    $got = [];
    foreach ($built['export']['order_records'] as $r) { $ref = (string)($back[$r['ref']] ?? '?'); unset($r['ref']); $got[$ref] = $r; }
    $inWeeks = [];
    foreach ($built['export']['weeks'] as $wk) foreach (array_merge(array_column($wk['input']['orders'], 'ref'), array_column($wk['skipped'], 'ref')) as $c) $inWeeks[(string)$back[$c]] = true;
    $diff = [];
    foreach ($want + $got as $ref => $_) if (($got[$ref] ?? null) !== ($want[$ref] ?? null)) $diff[] = $ref;
    return ['diff' => $diff, 'records' => count($got), 'uncovered' => array_keys(array_diff_key($inWeeks, $got)),
        'refunds' => count(array_filter($got, static fn ($r) => $r['refunds'] !== [])), 'due' => count(array_filter($got, static fn ($r) => $r['smartship_due'] !== null)),
        'proofs' => count(array_filter($got, static fn ($r) => $r['proof_applied'] !== null)), 'delivered' => count(array_filter($got, static fn ($r) => $r['delivered_at'] !== null))];
};
$rc = $pwRecords($built);
pw_ok('E4c the shop\'s records of every order the weeks can hold are in the export exactly as the shop\'s tables hold them (times, delivery and shipping stamps, subtotal, rate, Smartship due day, refunds with their times, the applied proof, every line), for the recount to judge each order itself',
    $rc['diff'] === [] && $rc['uncovered'] === [] && $rc['refunds'] > 0 && $rc['due'] > 0 && $rc['delivered'] > 0,
    json_encode(['diff' => array_slice($rc['diff'], 0, 4)] + $rc));
$linked = true; $startsDiffer = false; $onOlder = false;
foreach ($built['export']['weeks'] as $i => $wk) {
    $want = $wk['revision'] > 1 ? range(1, $wk['revision'] - 1) : [];
    if (array_column($wk['earlier'], 'revision') !== $want) $linked = false;
    foreach ($wk['earlier'] as $old) {
        $orow = plan_loader_rows($db, 'SELECT prev_state_sha256, start_state_gz FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND revision=?', 'ssi', [$family, $wk['close_at'], (int)$old['revision']])[0];
        if ($i === 0) {
            $own = array_map('strval', array_keys(plan_weeks_unpack((string)$orow['start_state_gz'])['seen'] ?? [])); sort($own, SORT_STRING);
            $got = array_map(static fn ($c) => (string)$back['customers'][$c], (array)$old['start_customers_seen']); sort($got, SORT_STRING);
            if ($old['stands_on'] !== 'start' || $got !== $own) $linked = false;
            if ($own !== $startWant) $startsDiffer = true;
        } else {
            $first = (int)pw_one($db, "SELECT MIN(revision) FROM m_plan_weeks WHERE plan_family='{$family}' AND close_at='".pw_close((string)$built['export']['first_close'], $i)."' AND state_sha256='".$db->real_escape_string((string)$orow['prev_state_sha256'])."'");
            if ($old['stands_on'] !== $first || $first === 0) $linked = false;
            if ($first < (int)$built['export']['weeks'][$i - 1]['revision']) $onOlder = true;
        }
    }
}
$w1revs = count($built['export']['weeks'][0]['earlier']);
pw_ok('E4d every earlier revision of every week is in the export with the revision of the week before that it stood on (the first week\'s with the start it stood on), so the recount can work every revision out again, the ones that would have been paid first included',
    $linked && $w1revs >= 1 && $revsWant > 0 && $startsDiffer && $onOlder, json_encode([$w1revs, $revsWant, $startsDiffer, $onOlder]));
$readMax = max(array_column($built['export']['weeks'], 'read_up_to'));
$firstId = (int)$stood[0]['id'];
$firstAsOf = (string)pw_one($db, "SELECT as_of FROM m_plan_weeks WHERE id={$firstId}");
pw_q($db, "UPDATE m_plan_weeks SET as_of=as_of - INTERVAL 1 DAY WHERE id={$firstId}");   // every run reads every week again, so make the first one older for the check
$early = plan_export_build($db)['export'];
pw_q($db, 'UPDATE m_plan_weeks SET as_of='.pw_e($db, $firstAsOf)." WHERE id={$firstId}");
pw_ok('E4e the export reads up to the latest time any of its weeks was read to, not the first week\'s (checked with the first week read a day earlier)',
    $built['export']['read_up_to'] === $readMax && $early['read_up_to'] === $readMax && $early['weeks'][0]['read_up_to'] < $readMax
    && (string)pw_one($db, "SELECT as_of FROM m_plan_weeks WHERE id={$firstId}") === $firstAsOf,
    json_encode([$built['export']['read_up_to'], $readMax, $early['read_up_to'], $early['weeks'][0]['read_up_to']]));
pw_orders($db, [['PWE-NOWEEK', 'PW-YJ', 'pw-yj@weeks.test', $at(3, '12:00:00'), [[false, '25', '30.00']], []]]);
$noWeek = plan_export_build($db)['problems'];
$probOut = []; $probCode = -1;
exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../bin/plan-weeks-export.php').' '.escapeshellarg('--out='.sys_get_temp_dir().'/pw-problem-'.getmypid().'.json.gz').' 2>&1', $probOut, $probCode);
@unlink(sys_get_temp_dir().'/pw-problem-'.getmypid().'.json.gz');
pw_q($db, "DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.ref='PWE-NOWEEK'");
pw_q($db, "DELETE FROM m_orders WHERE ref='PWE-NOWEEK'");
$fix = $db->query("SELECT id, cents FROM m_plan_corrections WHERE plan_family='{$family}' ORDER BY id LIMIT 1")->fetch_assoc();
pw_q($db, 'UPDATE m_plan_corrections SET cents=cents+1 WHERE id='.(int)$fix['id']);
$badFix = plan_export_build($db)['problems'];
pw_q($db, 'UPDATE m_plan_corrections SET cents='.(int)$fix['cents'].' WHERE id='.(int)$fix['id']);
pw_ok('E5 the export\'s checks find a paid order that is in no week, and a correction that no longer adds up to the week as it stands',
    count($noWeek) === 1 && str_contains($noWeek[0], '1 paid order(s) with points are in no week') && $probCode === 3 && str_contains(implode("\n", $probOut), 'PROBLEM: 1 paid order(s) with points are in no week')
    && count($badFix) === 1 && str_contains($badFix[0], 'plus the corrections is not the week as it stands') && plan_export_build($db)['problems'] === [],
    json_encode([$noWeek, $badFix, $probCode]));
/* its other checks, each on a copy of one fact put back straight after */
$stand = plan_weeks_current($db, $family);
$i = 1;   // never the first week (it holds the start)
while ($i < count($stand) - 2 && !(plan_weeks_unpack((string)plan_weeks_row($db, (int)$stand[$i]['id'])['input_gz'])['orders'] ?? [])) $i++;
$wa = plan_weeks_row($db, (int)$stand[$i]['id']);
$wb = plan_weeks_row($db, (int)$stand[$i + 1]['id']);
$refA = (string)(plan_weeks_unpack((string)$wa['input_gz'])['orders'][0]['ref'] ?? '');
pw_q($db, "UPDATE m_plan_weeks SET prev_state_sha256=REPEAT('0',64) WHERE id=".(int)$wb['id']);
$chain = plan_export_build($db)['problems'];
pw_q($db, 'UPDATE m_plan_weeks SET prev_state_sha256='.pw_e($db, $wb['prev_state_sha256']).' WHERE id='.(int)$wb['id']);
pw_q($db, 'UPDATE m_plan_weeks SET paid_cents=paid_cents+1 WHERE id='.(int)$wa['id']);
$total = plan_export_build($db)['problems'];
pw_q($db, 'UPDATE m_plan_weeks SET paid_cents='.(int)$wa['paid_cents'].' WHERE id='.(int)$wa['id']);
pw_q($db, 'UPDATE m_plan_weeks SET skipped_json='.pw_e($db, json_encode(array_merge(json_decode((string)$wb['skipped_json'], true) ?: [], [['ref' => $refA, 'why' => 'test']]))).' WHERE id='.(int)$wb['id']);
$twice = plan_export_build($db)['problems'];
pw_q($db, 'UPDATE m_plan_weeks SET skipped_json='.pw_e($db, $wb['skipped_json']).' WHERE id='.(int)$wb['id']);
pw_q($db, 'UPDATE m_plan_weeks SET is_current=0 WHERE id='.(int)$wa['id']);
$gap = plan_export_build($db)['problems'];
pw_q($db, 'UPDATE m_plan_weeks SET is_current=1 WHERE id='.(int)$wa['id']);
$other = plan_export_build($db, ['cap_percent' => 46] + $rules)['problems'];
$w1 = plan_weeks_row($db, (int)$stand[0]['id']);
pw_q($db, "UPDATE m_plan_weeks SET prev_state_sha256=REPEAT('0',64) WHERE id=".(int)$w1['id']);
$own = plan_export_build($db)['problems'];
pw_q($db, 'UPDATE m_plan_weeks SET prev_state_sha256='.pw_e($db, $w1['prev_state_sha256']).' WHERE id='.(int)$w1['id']);
pw_q($db, 'UPDATE m_plan_weeks SET start_state_gz=NULL WHERE id='.(int)$w1['id']);
$noStart = plan_export_build($db)['problems'];
pw_q($db, 'UPDATE m_plan_weeks SET start_state_gz='.pw_e($db, $w1['start_state_gz']).' WHERE id='.(int)$w1['id']);
$w1old = plan_loader_rows($db, "SELECT id, start_state_gz FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND is_current=0 ORDER BY revision LIMIT 1", 'ss', [$family, (string)$stand[0]['close_at']])[0] ?? null;
if ($w1old) pw_q($db, 'UPDATE m_plan_weeks SET start_state_gz='.pw_e($db, (string)gzcompress('{"seen":{}}')).' WHERE id='.(int)$w1old['id']);
$oldStart = plan_export_build($db)['problems'];
if ($w1old) pw_q($db, 'UPDATE m_plan_weeks SET start_state_gz='.pw_e($db, $w1old['start_state_gz']).' WHERE id='.(int)$w1old['id']);
$once = end($stand);
pw_q($db, "INSERT INTO m_plan_corrections (plan_family,for_close,pay_close,found_at,from_revision,to_revision,participant_id,way,cents) VALUES ('{$family}',"
    .pw_e($db, $once['close_at']).','.pw_e($db, $once['close_at']).','.pw_e($db, $once['close_at']).",1,2,'PW-YJ','Retail',100)");
$stray = plan_export_build($db)['problems'];
pw_q($db, "DELETE FROM m_plan_corrections WHERE plan_family='{$family}' AND for_close=".pw_e($db, $once['close_at'])." AND participant_id='PW-YJ' AND cents=100");
$lastAt = pw_close($F, count($stand));
pw_orders($db, [['PWE-ATCLOSE', 'PW-YJ', 'pw-yj@weeks.test', $lastAt, [[false, '25', '30.00']], []]]);
$atClose = plan_export_build($db);
pw_q($db, "DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.ref='PWE-ATCLOSE'");
pw_q($db, "DELETE FROM m_orders WHERE ref='PWE-ATCLOSE'");
$has = static fn (array $ps, string $s): bool => count(array_filter($ps, static fn ($p) => str_contains($p, $s))) > 0;
pw_ok('E5b and its other checks: the first week stored without its start or not standing on it (an earlier revision of it too), corrections on a week never worked out again, a week that does not stand on the one before, a week total that is not its lines, an order counted in one week and listed in another, a close missing between two weeks, weeks worked out on other rules; an order paid at the very second of the last close belongs to the next week (not a problem)',
    $refA !== '' && $has($chain, 'does not stand on the week before it') && $has($total, 'its total or line count does not match its lines') && $has($twice, ' is in the weeks of ')
    && $has($gap, 'a close is missing before') && count($other) === count($stand) && $has($other, 'was worked out on other rules') && $has($own, 'the first week does not stand on its own start')
    && $has($noStart, 'the first week keeps no start') && $w1old !== null && $has($oldStart, 'of the first week does not stand on its own start') && (int)$once['revision'] === 1 && $has($stray, 'has corrections but was never worked out again')
    && $atClose['problems'] === [] && $atClose['export']['checks']['orders']['later'] === 1 && plan_export_build($db)['problems'] === [],
    json_encode([$refA, $chain, $total, $twice, $gap, count($other), $own, $noStart, $oldStart, $stray, $atClose['problems'], $atClose['export']['checks']['orders']]));
/* an order a week counts that the shop no longer lists as a paid order (an office edit), and the weeks job's lock */
$statusA = (string)pw_one($db, 'SELECT payment_status FROM m_orders WHERE ref='.pw_e($db, $refA));
pw_q($db, "UPDATE m_orders SET payment_status='pending' WHERE ref=".pw_e($db, $refA));
$gone = plan_export_build($db);
pw_q($db, 'UPDATE m_orders SET payment_status='.pw_e($db, $statusA).' WHERE ref='.pw_e($db, $refA));
$c = db_config();
$other = @mysqli_connect($c['host'], $c['user'], $c['pass'], $c['name'], $c['port']);
$held = $other ? (int)($other->query("SELECT GET_LOCK('".$other->real_escape_string(plan_weeks_lock_name($other))."', 0)")->fetch_row()[0] ?? 0) : 0;
$locked = '';
try { plan_export_build($db, null, 0); } catch (Throwable $err) { $locked = $err->getMessage(); }
if ($other) { $other->query("DO RELEASE_LOCK('".$other->real_escape_string(plan_weeks_lock_name($other))."')"); $other->close(); }
pw_ok('E5c an order a week counts that the shop no longer lists as a paid order with points is a problem (it was counted, then dropped without a word); and while the weeks job holds its lock the export waits, then stops rather than read a week half worked out again',
    $statusA !== '' && $gone['export']['checks']['orders']['in_weeks_only'] === 1 && $has($gone['problems'], 'order(s) in the weeks are no longer paid orders with points in the shop')
    && $held === 1 && str_contains($locked, 'the weeks job is working weeks out') && plan_export_build($db)['problems'] === [],
    json_encode([$statusA, $gone['problems'], $held, $locked]));
$reworked = '';
foreach ($built['export']['weeks'] as $wk) if ($wk['earlier'] !== []) { $reworked = (string)$wk['close_at']; break; }
pw_q($db, "UPDATE m_plan_weeks SET revision=revision+100 WHERE plan_family='{$family}' AND close_at='{$reworked}' AND revision=1");
$noFirst = plan_export_build($db)['problems'];
pw_q($db, "UPDATE m_plan_weeks SET revision=revision-100 WHERE plan_family='{$family}' AND close_at='{$reworked}' AND revision=101");
pw_ok('E5d a week worked out again that no longer keeps its first revision is a problem (the recount could not start from what was worked out at the close)',
    $reworked !== '' && in_array("the week of {$reworked} keeps no first revision", $noFirst, true) && plan_export_build($db)['problems'] === [], json_encode([$reworked, $noFirst]));
$tmp = sys_get_temp_dir().'/pw-export-'.getmypid();
$out = []; $code = -1;
exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../bin/plan-weeks-export.php').' '.escapeshellarg('--out='.$tmp.'.json.gz').' '.escapeshellarg('--map='.$tmp.'.map.json').' 2>&1', $out, $code);
$file = is_file($tmp.'.json.gz') ? (string)gzdecode((string)file_get_contents($tmp.'.json.gz')) : '';
$mapFile = is_file($tmp.'.map.json') ? json_decode((string)file_get_contents($tmp.'.map.json'), true) : null;
@unlink($tmp.'.json.gz'); @unlink($tmp.'.map.json');
pw_ok('E6 bin/plan-weeks-export.php writes the export and, only when asked, the codes back to IDs in a file of their own that names the export it decodes (its sha256 and last close); it names the content by its sha256',
    $code === 0 && $file === $json && str_contains(implode("\n", $out), 'content sha256 '.hash('sha256', $json)) && str_contains(implode("\n", $out), 'every check passed')
    && is_array($mapFile) && ($mapFile['partners'] ?? null) == $built['map']['partners'] && ($mapFile['customers'] ?? null) == $built['map']['customers'] && ($mapFile['orders'] ?? null) == $built['map']['orders'] && ($mapFile['export_sha256'] ?? '') === hash('sha256', $json)
    && ($mapFile['last_close'] ?? '') === $built['export']['last_close'], implode(' / ', $out));
$raw = (string)shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../bin/plan-weeks-export.php').' --out=- 2>/dev/null');
$wrongOut = []; $wrongCode = -1;
exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/../bin/plan-weeks-export.php').' --out=- --map /tmp/x.json 2>/dev/null', $wrongOut, $wrongCode);
pw_ok('E7 with --out=- the export goes to standard output (the report to standard error); an option it does not know stops it with exit 2 and nothing on standard output',
    @gzdecode($raw) === $json && $wrongCode === 2 && $wrongOut === [], strlen($raw).' bytes; '.$wrongCode.' '.json_encode($wrongOut));
$failOut = []; $failCode = -1; $failAll = []; $failCode2 = -1;
$failCmd = escapeshellarg(PHP_BINARY).' -d display_errors=stderr '.escapeshellarg(__DIR__.'/../bin/plan-weeks-export.php').' '.escapeshellarg('--out='.$tmp.'-fail.json.gz').' '.escapeshellarg('--map='.sys_get_temp_dir());
exec($failCmd.' 2>/dev/null', $failOut, $failCode);
exec($failCmd.' 2>&1', $failAll, $failCode2);
@unlink($tmp.'-fail.json.gz');
pw_ok('E7b when it cannot finish (here the code file cannot be written: the path is a folder) it says why on standard error only and exits 1',
    $failCode === 1 && $failOut === [] && $failCode2 === 1 && str_contains(implode("\n", $failAll), 'plan-weeks-export: not done (could not write'), json_encode([$failCode, $failOut, $failCode2, $failAll]));
pw_export($db, 'reverify');
$badExports = array_filter($pwExported, static fn ($x) => $x['bad'] !== []);
$exportLines = array_sum(array_column($pwExported, 'lines'));
pw_ok(sprintf('E8 the export of every business above (%d exports, %d weeks, %d pay lines; S1, the 60 random businesses, the hand-made cases, the audit\'s and the re-verify\'s) holds no member ID, order number, email or customer key, every line\'s partner and note are codes, and its own checks find nothing',
    count($pwExported), array_sum(array_column($pwExported, 'weeks')), $exportLines), count($pwExported) >= 65 && !$badExports && $exportLines > 30000,
    json_encode(array_slice(array_values($badExports), 0, 3)));

/* ---------- 9. cases the recount must see (step 6 review, 18 December 2026): a capped week in which a partner whose country is
   off also earns, a cart with one line under the floor, an order of no points that was never refunded, and Fast Start held past
   the 28 days by a proof uploaded inside them, then paid ---------- */
pw_clean($db, $family);
pw_setting($db, 'comp.engine', 'shadow');
$zp = [['PW-ZA', null, null, null, '2426-12-01 08:00:00', 'NG'], ['PW-ZG', 'PW-ZA', 'PW-ZA', 'left', '2426-12-01 09:00:00', 'NG'],
    ['PW-ZH', 'PW-ZA', 'PW-ZA', 'right', '2426-12-01 09:00:00', 'US']];                  // US: the plan is off there in this test
$zo = [['PWZ-A1', 'PW-ZA', 'pw-za@weeks.test', $at(1, '09:00:00'), [[true, '100', '120.00']], []]];
foreach (['G', 'H'] as $k => $x) {
    /* under G and H: four Premiums down each side in week 1; the left's first enrolled by them, the right's all by A, so neither has
       an enrollee who bought on the right (no binary) until their own enrollee R5 buys a Starter in week 3 and two weeks of carry match */
    $top = 'PW-Z'.$x;
    $zo[] = ["PWZ-{$x}1", $top, strtolower($top).'@weeks.test', $at(1, sprintf('%02d:00:00', 10 + $k)), [[true, '100', '120.00']], []];
    foreach (['L', 'R'] as $side) {
        for ($n = 1; $n <= 4; $n++) {
            $id = "PW-Z{$x}{$side}{$n}";
            $zp[] = [$id, $side === 'L' && $n === 1 ? $top : 'PW-ZA', $n === 1 ? $top : "PW-Z{$x}{$side}".($n - 1), $n === 1 ? ($side === 'L' ? 'left' : 'right') : 'left', '2426-12-01 10:00:00', 'NG'];
            $zo[] = ["PWZ-{$x}{$side}{$n}", $id, strtolower($id).'@weeks.test', $at(1, sprintf('%02d:%02d:00', 12 + $k, $n * 5 + ($side === 'R' ? 30 : 0))), [[true, '150', '180.00']], []];
        }
    }
    $zp[] = ["PW-Z{$x}R5", $top, "PW-Z{$x}R4", 'left', '2426-12-01 10:00:00', 'NG'];
    $zo[] = ["PWZ-{$x}R5", "PW-Z{$x}R5", strtolower("pw-z{$x}r5").'@weeks.test', $at(3, sprintf('%02d:00:00', 10 + $k)), [[true, '25', '30.00']], []];
}
$zp[] = ['PW-ZS', 'PW-ZA', null, null, $at(1, '10:00:00'), 'NG'];      // a free sign-up on 29 Dec (Lagos): 28 days to 27 Jan 00:00 Lagos (26 Jan 23:00 UTC)
$zp[] = ['PW-ZE', 'PW-ZS', null, null, $at(1, '11:00:00'), 'NG'];
$zo[] = ['PWZ-PART', 'PW-ZG', 'pw-zg@weeks.test', $at(2, '10:00:00'), [[false, '25', '30.00'], [false, '25', '25.00']], []];
$zo[] = ['PWZ-DUST', 'PW-ZG', 'pw-zg@weeks.test', $at(2, '11:00:00'), [[false, '0.0040', '1.00']], []];
$zo[] = ['PWZ-E5', 'PW-ZE', 'pw-ze@weeks.test', '2427-01-27 10:00:00', [[true, '100', '120.00']], []];
$zo[] = ['PWZ-SP', 'PW-ZS', 'pw-zs@weeks.test', null, [[true, '100', '120.00']], ['status' => 'unpaid', 'state' => 'reserved', 'created' => '2427-01-24 10:00:00']];
pw_partners($db, $zp);
pw_orders($db, $zo);
pw_proof($db, 'PWZ-SP', '2427-01-25 10:00:00', 'submitted', null, null, 'opay');
partner_facts_refresh($db);
pw_setting($db, 'plan.first_close', $F);
$zruns = [];
for ($wk = 1; $wk <= 6; $wk++) {
    if ($wk === 6) {                                                     // S's pack is paid in week 6, the proof applied
        pw_q($db, "UPDATE m_orders SET paid_at='2427-02-02 10:00:00', payment_status='captured', status='paid' WHERE ref='PWZ-SP'");
        pw_q($db, "UPDATE m_manual_payment_submissions SET status='applied', applied_at='2427-02-02 09:30:00' WHERE order_ref='PWZ-SP'");
    }
    $zruns[$wk] = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, $wk)) + 60));
}
$z = []; for ($wk = 1; $wk <= 6; $wk++) $z[$wk] = $xweek($wk);
pw_ok('Z0 every weekly run of the coverage business is ok', !array_filter($zruns, static fn ($r) => $r['status'] !== 'ok'), implode(' | ', array_column($zruns, 'line')));
$zs = plan_loader_rows($db, 'SELECT summary_json FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND is_current=1', 'ss', [$family, pw_close($F, 3)]);
$z3 = json_decode((string)($zs[0]['summary_json'] ?? '{}'), true);
$cuttable3 = 0; foreach ($z[3]['lines'] as $l) if (!in_array($l[1], $rules['never_cut'], true)) $cuttable3 += $l[3];
$hLines = array_filter($z[3]['lines'], static fn ($l) => $l[0] === 'PW-ZH');
$gBin = array_values(array_filter($z[3]['lines'], static fn ($l) => $l[0] === 'PW-ZG' && $l[1] === 'Binary'))[0] ?? null;
pw_ok('Z1 week 3 is capped, worked out on the partners who are paid: H (country off) earns nothing and takes no room, so the cut is on what the paid partners earned (G\'s two weeks of carry matched at 10%)',
    !empty($z3['cut']) && !$hLines && $gBin !== null && $gBin[3] === 3000 && $gBin[2] < $gBin[3] && (int)($z3['cuttable_cents'] ?? -1) === $cuttable3,
    json_encode([$z3['cut'] ?? null, $z3['factor'] ?? null, $z3['cuttable_cents'] ?? null, $cuttable3, $gBin, count($hLines)]));
$partOrder = $xo($z[2], 'PWZ-PART');
$z2why = array_column(array_filter($z[2]['skipped'], static fn ($x) => in_array($x['ref'], ['PWZ-PART', 'PWZ-DUST'], true)), 'why', 'ref');
pw_ok('Z2 a cart with one line under the floor: the order is counted with its other line, and the line left out is listed under the same order number in the same week',
    $partOrder !== null && $partOrder['price'] === '30.00' && $partOrder['points'] === '25.00' && ($z2why['PWZ-PART'] ?? '') === '$25.00 for 25.00 points is under $30 a bottle',
    json_encode([$partOrder, $z2why]));
pw_ok('Z3 an order of less than a hundredth of a point that was never refunded is listed as that, not as a refund', $xo($z[2], 'PWZ-DUST') === null && ($z2why['PWZ-DUST'] ?? '') === 'under a hundredth of a point on every line',
    json_encode($z2why));
pw_ok('Z4 E\'s Standard after S\'s 28 days, with S\'s proof uploaded inside them and waiting: the $20 Fast Start is held at the week 5 close (not dropped), and paid to S when S\'s pack is applied in week 6, with A\'s $4 mentorship on it',
    isset($z[5]['input']['pending']['PW-ZS']) && $xc($z[5], 'PW-ZS', 'FS') === 0 && $xc($z[6], 'PW-ZS', 'FS', 'PWZ-E5') === 2000 && $xc($z[6], 'PW-ZA', 'Mentorship', 'PWZ-E5') === 400
    && ($xo($z[6], 'PWZ-SP')['activated_at'] ?? '') === '2427-01-25 10:00:00',
    json_encode([$z[5]['input']['pending'] ?? null, $xc($z[6], 'PW-ZS', 'FS', 'PWZ-E5'), $xc($z[6], 'PW-ZA', 'Mentorship', 'PWZ-E5'), $xo($z[6], 'PWZ-SP')]));
/* a Smartship due in week 6, paid two days after the week 6 close: the run after it works week 6 out again with it at 00:00 Lagos on its due day */
pw_orders($db, [['PWZ-SS6', 'PW-ZG', 'pw-zg@weeks.test', '2427-02-10 10:00:00', [[false, '25', '30.00']], []]]);
pw_q($db, "INSERT INTO m_smartship_runs (subscription_id,run_date,due_date,run_key,outcome,order_ref) VALUES (990901,'2427-02-10','2427-02-07','pw-z-ss6','success','PWZ-SS6')");
$late = plan_weeks_run($db, '2427-02-10 12:00:00');
$z6 = $xweek(6);
pw_ok('Z7 a Smartship due in the last week and paid after its close is counted back into it at 00:00 Lagos on its due day when the job runs again (the week worked out again, its orders changed)',
    $late['status'] === 'ok' && $late['again'] === [pw_close($F, 6)] && ($xo($z6, 'PWZ-SS6')['paid_at'] ?? '') === '2427-02-06 23:00:00' && $z6['revision'] === 2,
    json_encode([$late['line'], $xo($z6, 'PWZ-SS6'), $z6['revision']]));
$zx = plan_export_build($db);
$zrc = $pwRecords($zx);
$zc = $zx['map']['partners'];
$zw = json_decode(json_encode($zx['export']['weeks']), true);
$hCarry = static function (array $after) use ($zc): int { $t = 0; foreach (($after['carry'][$zc['PW-ZH']] ?? []) as $side) foreach ($side as $b) $t += $b[1]; return $t; };
$sHeld = $zw[4]['after']['held'][$zc['PW-ZS']] ?? null;
pw_ok('Z5 the export of the coverage business: its checks find nothing, its order records are the shop\'s (the applied proof, the late Smartship paid after the last close); H\'s carry is used up in week 3 though nothing is paid to H; S\'s held $20 is carried out of week 5 under E\'s order',
    $zx['problems'] === [] && $zrc['diff'] === [] && $zrc['uncovered'] === [] && $zrc['proofs'] >= 1 && $zrc['due'] >= 1 && $zx['export']['checks']['orders']['later'] === 0
    && $hCarry($zw[1]['after']) > 0 && ($zw[2]['after']['carry'][$zc['PW-ZH']] ?? null) === ['right' => [[pw_close($F, 3), 12500, 25000]]]
    && ($zw[0]['after']['hold_until'][$zc['PW-ZS']] ?? '') === '2427-01-26 23:00:00' && in_array($zc['PW-ZH'], $zw[0]['after']['country_off'], true)
    && $sHeld === [[2000, $zx['map']['orders']['PWZ-E5']]], json_encode([$zx['problems'], $zrc, $hCarry($zw[1]['after']), $hCarry($zw[2]['after']), $sHeld]));
pw_export($db, 'coverage');
$cov = end($pwExported);
pw_ok('Z6 the coverage business is written out for the recount like every other, with nothing in it that is not a code', $cov['why'] === 'coverage' && $cov['bad'] === [] && $cov['weeks'] === 6, json_encode($cov));

/* ---------- 10. the second coverage business (step 6, 18 December 2026): the rules that must move money in a business the
   recount sees. Old members with titles (no award for a rank already held, the award for the first rank above it, Lifestyle
   on the title), Superstar from an old member's first pack on this site and none from a site pack long before the plan, a
   capped week that cuts two partners' Lifestyle and one partner's Rank and Superstar, paid back pro rata in the next week
   (Rank first) and in full the week after, a free sign-up whose customer points before their pack count in the month they
   buy it, a partner switched off for a week (their Fast Start and the mentorship on it lost) and one whose country is off
   while their customers order (the month's customer bonus lost but counted as paid), and leadership pool shares that
   leave a cent. Eight weeks, the job run after each close ---------- */
pw_clean($db, $family);
pw_setting($db, 'comp.engine', 'shadow');
$wOld = '2419-03-01 08:00:00';
$wNew = '2426-12-29 10:00:00';                   // in week 1: a free sign-up's 28 days run to 27 Jan 00:00 Lagos (26 Jan 23:00 UTC)
pw_partners($db, [
    /* R1, R8 and the capped week: old members N and M, both with the old Manager title (3); M on N's left, NR on N's right */
    ['PW-WN', null, null, null, $wOld, 'NG'], ['PW-WM', 'PW-WN', 'PW-WN', 'left', $wOld, 'NG'],
    ['PW-WML', 'PW-WM', 'PW-WM', 'left', $wNew, 'NG'], ['PW-WMR', 'PW-WM', 'PW-WM', 'right', $wNew, 'NG'], ['PW-WNR', 'PW-WN', 'PW-WN', 'right', $wNew, 'NG'],
    /* R3: S, an old member with no pack on this site yet; T, an old member whose first site pack was in June 2426 */
    ['PW-WS', null, null, null, $wOld, 'NG'], ['PW-WSL', 'PW-WS', 'PW-WS', 'left', $wNew, 'NG'], ['PW-WSR', 'PW-WS', 'PW-WS', 'right', $wNew, 'NG'],
    ['PW-WT', null, null, null, $wOld, 'NG'], ['PW-WTL', 'PW-WT', 'PW-WT', 'left', $wNew, 'NG'], ['PW-WTR', 'PW-WT', 'PW-WT', 'right', $wNew, 'NG'],
    /* R6: FR, a free sign-up enrolled by the old member FE, with a recruit FK; none of them placed */
    ['PW-WFE', null, null, null, $wOld, 'NG'], ['PW-WFR', 'PW-WFE', null, null, $wNew, 'NG'], ['PW-WFK', 'PW-WFR', null, null, $wNew, 'NG'],
    /* R2: E (old, enrolled by the old member EU) and E's recruit EK; R5: C, an old member with customers */
    ['PW-WEU', null, null, null, $wOld, 'NG'], ['PW-WE', 'PW-WEU', null, null, $wOld, 'NG'], ['PW-WEK', 'PW-WE', null, null, $wNew, 'NG'],
    ['PW-WC', null, null, null, $wOld, 'NG'],
    /* R7: three old members with the old Diamond title (6): DB on DA's left, DC on DA's right, two partners under each */
    ['PW-WDA', null, null, null, $wOld, 'NG'], ['PW-WDB', 'PW-WDA', 'PW-WDA', 'left', $wOld, 'NG'], ['PW-WDC', 'PW-WDA', 'PW-WDA', 'right', $wOld, 'NG'],
    ['PW-WDB1', 'PW-WDB', 'PW-WDB', 'left', $wNew, 'NG'], ['PW-WDB2', 'PW-WDB', 'PW-WDB', 'right', $wNew, 'NG'],
    ['PW-WDC1', 'PW-WDC', 'PW-WDC', 'left', $wNew, 'NG'], ['PW-WDC2', 'PW-WDC', 'PW-WDC', 'right', $wNew, 'NG'],
]);
foreach (['PW-WN', 'PW-WM', 'PW-WS', 'PW-WT', 'PW-WFE', 'PW-WEU', 'PW-WE', 'PW-WC', 'PW-WDA', 'PW-WDB', 'PW-WDC'] as $old) {
    pw_q($db, "INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json) VALUES ('pw-run','user_registration','{$old}','{$old}','"
        .hash('sha256', 'pw10'.$old)."','{\"user_plan\":\"1\",\"registration_date\":\"2419-03-01\"}')");
}
pw_q($db, "INSERT INTO m_rank_status (participant_id,legacy_title_rank,trail_json) VALUES ('PW-WN',3,'[]'),('PW-WM',3,'[]'),('PW-WDA',6,'[]'),('PW-WDB',6,'[]'),('PW-WDC',6,'[]')");
$wp = static fn (string $pts, string $net): array => [[true, $pts, $net]];
$wr = static fn (string $pts, string $net): array => [[false, $pts, $net]];
$wo = static fn (string $ref, string $who, string $paid, array $lines): array => [$ref, $who, strtolower($who).'@weeks.test', $paid, $lines, []];
$wc = static fn (string $ref, string $cust, string $partner, string $paid, string $pts, string $net): array => [$ref, '', 'pw-w'.$cust.'@weeks.test', $paid, [[false, $pts, $net]], ['sponsor' => $partner]];
pw_orders($db, [
    $wo('PWW-T0', 'PW-WT', '2426-06-01 10:00:00', $wp('100', '120.00')),                     // T's first site pack, long before the plan
    /* four customers who bought before the plan: their orders in it are repeat orders */
    $wc('PWW-FC1P', 'fc1', 'PW-WFE', '2426-12-10 10:00:00', '25', '36.00'), $wc('PWW-FC2P', 'fc2', 'PW-WFE', '2426-12-10 11:00:00', '25', '36.00'),
    $wc('PWW-CC1P', 'cc1', 'PW-WC', '2426-12-10 12:00:00', '25', '36.00'), $wc('PWW-CC2P', 'cc2', 'PW-WC', '2426-12-10 13:00:00', '25', '36.00'),
    /* week 1: M's team 500 a side (Star), N's right 500 */
    $wo('PWW-M1', 'PW-WM', $at(1, '09:00:00'), $wr('100', '120.00')), $wo('PWW-N1', 'PW-WN', $at(1, '09:10:00'), $wr('100', '120.00')),
    $wo('PWW-ML1', 'PW-WML', $at(1, '10:00:00'), $wp('500', '600.00')), $wo('PWW-MR1', 'PW-WMR', $at(1, '10:10:00'), $wp('500', '600.00')),
    $wo('PWW-NR1', 'PW-WNR', $at(1, '10:20:00'), $wp('500', '600.00')),
    /* weeks 2 and 3: M's team 3,000 a side (Manager), N's right 3,000; FK's pack (FR's Fast Start held), FR's customers */
    $wo('PWW-ML2', 'PW-WML', $at(2, '10:00:00'), $wr('3000', '3600.00')), $wo('PWW-MR2', 'PW-WMR', $at(2, '10:10:00'), $wr('3000', '3600.00')),
    $wo('PWW-NR2', 'PW-WNR', $at(2, '10:20:00'), $wr('3000', '3600.00')), $wo('PWW-FK2', 'PW-WFK', $at(2, '11:00:00'), $wp('1000', '1200.00')),
    $wc('PWW-FC1', 'fc1', 'PW-WFR', $at(2, '12:00:00'), '100', '120.00'),
    $wo('PWW-ML3', 'PW-WML', $at(3, '10:00:00'), $wr('3000', '3600.00')), $wo('PWW-MR3', 'PW-WMR', $at(3, '10:10:00'), $wr('3000', '3600.00')),
    $wo('PWW-NR3', 'PW-WNR', $at(3, '10:20:00'), $wr('3000', '3600.00')), $wc('PWW-FC2', 'fc2', 'PW-WFR', $at(3, '12:00:00'), '100', '120.00'),
    /* week 4, the last of January: S's first site pack and S's team 500 a side; FR's first pack */
    $wo('PWW-S4', 'PW-WS', $at(4, '09:00:00'), $wp('100', '120.00')), $wo('PWW-SL4', 'PW-WSL', $at(4, '10:00:00'), $wp('500', '600.00')),
    $wo('PWW-SR4', 'PW-WSR', $at(4, '10:10:00'), $wp('500', '600.00')), $wo('PWW-FR4', 'PW-WFR', $at(4, '11:00:00'), $wp('100', '120.00')),
    /* week 5: one bottle order */
    $wo('PWW-M5', 'PW-WM', $at(5, '09:00:00'), $wr('100', '120.00')),
    /* week 6: M's team 7,500 a side (Director); T's team 500 a side; EK's pack; C's customer while C's country is off */
    $wo('PWW-ML6', 'PW-WML', $at(6, '10:00:00'), $wr('7500', '15000.00')), $wo('PWW-MR6', 'PW-WMR', $at(6, '10:10:00'), $wr('7500', '15000.00')),
    $wo('PWW-T6', 'PW-WT', $at(6, '09:00:00'), $wr('100', '120.00')), $wo('PWW-TL6', 'PW-WTL', $at(6, '11:00:00'), $wp('500', '600.00')),
    $wo('PWW-TR6', 'PW-WTR', $at(6, '11:10:00'), $wp('500', '600.00')), $wo('PWW-EK6', 'PW-WEK', $at(6, '12:00:00'), $wp('100', '120.00')),
    $wc('PWW-CC1', 'cc1', 'PW-WC', $at(6, '13:00:00'), '100', '120.00'),
    /* week 7: DA, DB and DC each at Diamond (31,000 a side under DB and DC); EK's pack while E is off; C's customer, C on */
    $wo('PWW-DA7', 'PW-WDA', $at(7, '09:00:00'), $wr('100', '120.00')), $wo('PWW-DB7', 'PW-WDB', $at(7, '09:10:00'), $wr('100', '120.00')),
    $wo('PWW-DC7', 'PW-WDC', $at(7, '09:20:00'), $wr('100', '120.00')),
    $wo('PWW-DB17', 'PW-WDB1', $at(7, '10:00:00'), $wr('31000', '37200.00')), $wo('PWW-DB27', 'PW-WDB2', $at(7, '10:10:00'), $wr('31000', '37200.00')),
    $wo('PWW-DC17', 'PW-WDC1', $at(7, '10:20:00'), $wr('31000', '37200.00')), $wo('PWW-DC27', 'PW-WDC2', $at(7, '10:30:00'), $wr('31000', '37200.00')),
    $wo('PWW-EK7', 'PW-WEK', $at(7, '12:00:00'), $wp('100', '120.00')), $wc('PWW-CC2', 'cc2', 'PW-WC', $at(7, '13:00:00'), '100', '120.00'),
    /* week 8, the last of February: EK's pack, E on again */
    $wo('PWW-EK8', 'PW-WEK', $at(8, '12:00:00'), $wp('100', '120.00')),
]);
partner_facts_refresh($db);
pw_setting($db, 'plan.first_close', $F);
$wruns = [];
for ($wk = 1; $wk <= 8; $wk++) {
    if ($wk === 6) pw_q($db, "UPDATE m_member_profiles SET country_code='US' WHERE member_id='PW-WC'");            // C's country off (the plan is off in the US here)
    if ($wk === 7) {
        pw_q($db, "UPDATE m_member_profiles SET country_code='NG' WHERE member_id='PW-WC'");
        pw_q($db, "UPDATE m_people SET commission_eligible=0 WHERE person_ref='PWREF-PW-WE'");                   // E's account may not earn this week
    }
    if ($wk === 8) pw_q($db, "UPDATE m_people SET commission_eligible=1 WHERE person_ref='PWREF-PW-WE'");
    $wruns[$wk] = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, $wk)) + 60));
}
$w = []; for ($wk = 1; $wk <= 8; $wk++) $w[$wk] = $xweek($wk);
$wRow = static fn (int $wk): array => plan_loader_rows($db, 'SELECT * FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND is_current=1', 'ss', [$family, pw_close($F, $wk)])[0] ?? [];
$wState = static fn (int $wk): array => plan_weeks_unpack($wRow($wk)['state_gz'] ?? null);
$wSum = static fn (int $wk): array => json_decode((string)($wRow($wk)['summary_json'] ?? '{}'), true);
/* a stored week worked out again by the engine from the state before it: the partner figures (rank hit, active) the job does not keep */
$wAgain = static function (int $wk) use ($wRow, $wState, $rules): array {
    $start = $wk === 1 ? plan_weeks_unpack($wRow(1)['start_state_gz'] ?? null) : $wState($wk - 1);
    return plan_engine_close($start, plan_weeks_unpack($wRow($wk)['input_gz'] ?? null), $rules);
};
/* a partner's lines of one way in a week: [[paid, before the cut, note], ...] */
$wl = static fn (array $wkr, string $who, string $way): array => array_values(array_map(static fn ($l) => [$l[2], $l[3], $l[4]], array_filter($wkr['lines'], static fn ($l) => $l[0] === $who && $l[1] === $way)));
$wj = []; foreach ($w[1]['input']['partners'] ?? [] as $p) $wj[$p['id']] = $p;
pw_ok('W0 every weekly run of the second coverage business is ok and works out exactly its close',
    !array_filter($wruns, static fn ($r) => $r['status'] !== 'ok') && array_map(static fn ($r) => $r['new'], $wruns) === array_combine(range(1, 8), array_map(static fn ($k) => [pw_close($F, $k)], range(1, 8))),
    implode(' | ', array_column($wruns, 'line')));
$again = []; for ($wk = 1; $wk <= 8; $wk++) $again[$wk] = $wAgain($wk);
pw_ok('W0b each stored week is what the engine gives again from the state before it (its lines, line for line)',
    !array_filter(range(1, 8), static fn ($k) => array_map(static fn ($l) => [$l[0], $l[1], $l[2], $l[3], $l[4]], $again[$k]['lines']) !== $w[$k]['lines']));
/* R1: an old member with the Manager title gets no award for Star or Manager, and the Director award at the first Director close */
$mFig = static fn (int $wk): array => [$again[$wk]['partners']['PW-WM']['rank'] ?? -1, $again[$wk]['partners']['PW-WM']['active'] ?? null];
pw_ok('W1 M joins as an old member who has bought, with the Manager title (3); M\'s team hits Star in week 1 and Manager in weeks 2 and 3 while M is active: no Rank award (nor for N, also a Manager, at Star then Manager); at Director in week 6 M gets the $1,000 award, uncut',
    !empty($wj['PW-WM']['bought_before']) && ($wj['PW-WM']['title'] ?? 0) === 3 && ($wj['PW-WN']['title'] ?? 0) === 3
    && $mFig(1) === [2, true] && $mFig(2) === [3, true] && $mFig(3) === [3, true] && $mFig(6) === [4, true]
    && ($again[1]['partners']['PW-WN']['rank'] ?? 0) === 2 && ($again[2]['partners']['PW-WN']['rank'] ?? 0) === 3
    && !array_filter([1, 2, 3, 4, 5], static fn ($k) => $wl($w[$k], 'PW-WM', 'Rank') !== [] || $wl($w[$k], 'PW-WN', 'Rank') !== [])
    && $wl($w[6], 'PW-WM', 'Rank') === [[100000, 100000, 'rank 4']],
    json_encode([$wj['PW-WM'] ?? null, $mFig(1), $mFig(2), $mFig(3), $mFig(6), $wl($w[6], 'PW-WM', 'Rank')]));
/* R8: the title counts as reached, so Manager at two active closes of January is $100 Lifestyle at the month's last close */
$s4 = $wSum(4);
pw_ok('W2 M and N, old Managers active at Manager in weeks 2 and 3 (January), each earn the $100 Lifestyle (rank 3) at January\'s last close (week 4); nothing in February, where neither is at Manager twice',
    !empty($s4['month_end']) && $wl($w[4], 'PW-WM', 'Lifestyle')[0][1] === 10000 && $wl($w[4], 'PW-WN', 'Lifestyle')[0][1] === 10000
    && $wl($w[4], 'PW-WM', 'Lifestyle')[0][2] === 'rank 3' && $wl($w[8], 'PW-WM', 'Lifestyle') === [] && $wl($w[8], 'PW-WN', 'Lifestyle') === [] && !empty($wSum(8)['month_end']),
    json_encode([$wl($w[4], 'PW-WM', 'Lifestyle'), $wl($w[4], 'PW-WN', 'Lifestyle'), $wl($w[8], 'PW-WM', 'Lifestyle')]));
/* R3: Superstar from an old member's first site pack in the plan; none from a site pack long before it */
$st4 = $wState(4);
pw_ok('W3 S, an old member with no site pack yet, buys a Standard in week 4 (Superstar counts from that week) and is at Star the same week: $25 Rank and $25 Superstar before the cut; T, whose first site pack was in June 2426, is at Star in week 6: $25 Rank, no Superstar',
    !empty($wj['PW-WS']['bought_before']) && !empty($wj['PW-WS']['first_site_pack_next']) && ($st4['fpw']['PW-WS'] ?? null) === 4
    && $wl($w[4], 'PW-WS', 'Rank')[0][1] === 2500 && $wl($w[4], 'PW-WS', 'Superstar')[0][1] === 2500 && $wl($w[4], 'PW-WS', 'Rank')[0][2] === 'rank 2'
    && ($wj['PW-WT']['first_site_pack_at'] ?? '') === '2426-06-01 10:00:00' && ($again[6]['partners']['PW-WT']['rank'] ?? 0) === 2
    && $wl($w[6], 'PW-WT', 'Rank') === [[2500, 2500, 'rank 2']] && !array_filter(range(1, 8), static fn ($k) => $wl($w[$k], 'PW-WT', 'Superstar') !== []),
    json_encode([$wj['PW-WS'] ?? null, $st4['fpw']['PW-WS'] ?? null, $wl($w[4], 'PW-WS', 'Rank'), $wl($w[4], 'PW-WS', 'Superstar'), $wj['PW-WT']['first_site_pack_at'] ?? null, $wl($w[6], 'PW-WT', 'Rank')]));
/* R4: week 4's sales are $1,440.00, so the cap is $648.00. Never cut: S's Fast Start on SL's and SR's Premiums ($100 + $100), FE's on FR's
   Standard ($20), FR's held $200 on FK's pack paid when FR buys and FE's $40 mentorship on it, FR's $30 customer bonus: $490.00. Room
   $158.00 for $325.00 that can be cut (Lifestyle $100 + $100, S's Rank $25, Superstar $25, binary $25 and unilevel $50), so each is
   floor(before x 158 / 325): $48.61 of $100, $12.15 of $25, $24.30 of $50; what Rank, Superstar and Lifestyle lose is owed */
$cutOf = static fn (int $before): int => intdiv($before * 15800, 32500);
$wsort = static function (array $a): array { ksort($a); return $a; };
$own4 = $wsort(array_intersect_key($st4['owed'], array_flip(['PW-WM', 'PW-WN', 'PW-WS'])));
pw_ok('W4 week 4 is capped: $648.00 of room less $490.00 never cut leaves $158.00 for $325.00, every line that can be cut is floor(before x 158 / 325) (Lifestyle $48.61, Rank and Superstar $12.15), and M and N are owed $51.39 of Lifestyle, S $12.85 of Rank and $12.85 of Superstar',
    !empty($s4['cut']) && ($s4['factor'] ?? '') === '158000000/325000000' && (int)$s4['sales_hundredth_cents'] === 14400000 && (int)$s4['never_cut_cents'] === 49000 && (int)$s4['cuttable_cents'] === 32500
    && $cutOf(10000) === 4861 && $cutOf(2500) === 1215
    && $wl($w[4], 'PW-WM', 'Lifestyle') === [[4861, 10000, 'rank 3']] && $wl($w[4], 'PW-WN', 'Lifestyle') === [[4861, 10000, 'rank 3']]
    && $wl($w[4], 'PW-WS', 'Rank') === [[1215, 2500, 'rank 2']] && $wl($w[4], 'PW-WS', 'Superstar') === [[1215, 2500, 'rank 2']]
    && $wl($w[4], 'PW-WS', 'Binary') === [[1215, 2500, '10% of 250']] && $wl($w[4], 'PW-WS', 'Unilevel') === [[$cutOf(5000), 5000, 'gen 1']]
    && $own4 === ['PW-WM' => ['Lifestyle' => 5139], 'PW-WN' => ['Lifestyle' => 5139], 'PW-WS' => ['Rank' => 1285, 'Superstar' => 1285]],
    json_encode([$s4['factor'] ?? null, $s4['never_cut_cents'] ?? null, $s4['cuttable_cents'] ?? null, $own4, array_values(array_filter($w[4]['lines'], static fn ($l) => !in_array($l[1], $rules['never_cut'], true)))]));
/* week 5: one $120.00 bottle, nothing else to pay: $54.00 of room for $128.48 owed. Each partner gets floor(balance x 5400 / 12848),
   taken from Rank first, then Superstar */
$back = static fn (int $bal): int => intdiv($bal * 5400, 12848);
$s5 = $wSum(5);
$st5 = $wState(5);
$owed5 = static fn (string $who): array => array_values(array_map(static fn ($l) => [$l[1], $l[2]], array_filter($w[5]['lines'], static fn ($l) => $l[0] === $who && $l[4] === 'owed from a capped week')));
pw_ok('W5 week 5 is not capped and has room for only part of the $128.48 owed: M and N are each paid back $21.59 of Lifestyle (floor(5139 x 5400 / 12848)), S $10.80 (floor(2570 x 5400 / 12848)), all of it to Rank first and none to Superstar; still owed: M and N $29.80, S $2.05 of Rank and $12.85 of Superstar',
    empty($s5['cut']) && (int)$s5['sales_hundredth_cents'] === 1200000 && (int)$s5['cuttable_cents'] === 0 && $back(5139) === 2159 && $back(2570) === 1080
    && $owed5('PW-WM') === [['Lifestyle', 2159]] && $owed5('PW-WN') === [['Lifestyle', 2159]] && $owed5('PW-WS') === [['Rank', 1080]]
    && $wsort(array_intersect_key($st5['owed'], array_flip(['PW-WM', 'PW-WN', 'PW-WS']))) === ['PW-WM' => ['Lifestyle' => 2980], 'PW-WN' => ['Lifestyle' => 2980], 'PW-WS' => ['Rank' => 205, 'Superstar' => 1285]],
    json_encode([$s5, $owed5('PW-WM'), $owed5('PW-WN'), $owed5('PW-WS'), $st5['owed']]));
$owed6 = []; foreach ($w[6]['lines'] as $l) if ($l[4] === 'owed from a capped week') $owed6[] = [$l[0], $l[1], $l[2]];
sort($owed6);
pw_ok('W6 week 6 has room for everything still owed and pays it back in full ($29.80, $29.80, S\'s $2.05 Rank and $12.85 Superstar); nothing is owed after it',
    empty($wSum(6)['cut']) && $owed6 === [['PW-WM', 'Lifestyle', 2980], ['PW-WN', 'Lifestyle', 2980], ['PW-WS', 'Rank', 205], ['PW-WS', 'Superstar', 1285]]
    && !array_filter(array_keys($wState(6)['owed']), static fn ($id) => str_starts_with((string)$id, 'PW-W')), json_encode($owed6));
/* R6: a free sign-up's customer points before their first pack count in the month they buy it */
pw_ok('W7 FR, a free sign-up, has repeat customers order 100 points in week 2 and 100 in week 3 (no customer bonus or retail while FR has not bought); FR buys a Standard in week 4, still January: the customer bonus counts all 200 points at 15% ($30.00), and FR\'s $200 Fast Start held on FK\'s week 2 pack is paid, with FE\'s $40 mentorship on it',
    empty($wj['PW-WFR']['bought_before']) && $wl($w[2], 'PW-WFR', 'CustBonus') === [] && $wl($w[3], 'PW-WFR', 'CustBonus') === [] && $wl($w[2], 'PW-WFR', 'Retail') === [] && $wl($w[3], 'PW-WFR', 'Retail') === []
    && ($wState(3)['mcust']['PW-WFR'] ?? 0) === 200000 && $wl($w[4], 'PW-WFR', 'CustBonus') === [[3000, 3000, '200 points']]
    && $wl($w[4], 'PW-WFR', 'FS') === [[20000, 20000, 'PWW-FK2']] && $wl($w[4], 'PW-WFE', 'Mentorship') === [[4000, 4000, 'PWW-FK2']] && $wl($w[2], 'PW-WFR', 'FS') === [],
    json_encode([$wl($w[4], 'PW-WFR', 'CustBonus'), $wl($w[4], 'PW-WFR', 'FS'), $wl($w[4], 'PW-WFE', 'Mentorship'), $wState(3)['mcust']['PW-WFR'] ?? null]));
/* R2: a partner switched off for one close (their account may not earn) loses that week's Fast Start, and the mentorship on it */
$eLines = static fn (int $k): array => array_values(array_filter($w[$k]['lines'], static fn ($l) => in_array($l[0], ['PW-WE', 'PW-WEU'], true)));
pw_ok('W8 E earns $20 Fast Start on EK\'s Standard in week 6 (EU $4 mentorship); made not eligible before the week 7 close, E is switched off that week and the $20 and the $4 on EK\'s week 7 Standard are lost; switched on again for week 8, E is paid $20 and EU $4',
    $wl($w[6], 'PW-WE', 'FS') === [[2000, 2000, 'PWW-EK6']] && $wl($w[6], 'PW-WEU', 'Mentorship') === [[400, 400, 'PWW-EK6']]
    && ($w[7]['input']['country']['PW-WE'] ?? null) === false && $eLines(7) === [] && $xo($w[7], 'PWW-EK7') !== null
    && ($w[8]['input']['country']['PW-WE'] ?? null) === true && $wl($w[8], 'PW-WE', 'FS') === [[2000, 2000, 'PWW-EK8']] && $wl($w[8], 'PW-WEU', 'Mentorship') === [[400, 400, 'PWW-EK8']],
    json_encode([$eLines(6), $w[7]['input']['country'] ?? null, $eLines(7), $w[8]['input']['country'] ?? null, $eLines(8)]));
/* R5: the customer bonus of a week a partner's country is off is lost, and still counts as paid for the month */
pw_ok('W9 C\'s country is off for week 6 while a repeat customer orders 100 points: no customer bonus or retail (the $10.00 is lost but counted as paid for February); back on in week 7, another 100 points make 200 at 15% = $30.00, less the $10.00: $20.00, and retail $24.00',
    ($w[6]['input']['country']['PW-WC'] ?? null) === false && array_values(array_filter($w[6]['lines'], static fn ($l) => $l[0] === 'PW-WC')) === []
    && ($wState(6)['cbpaid']['PW-WC'] ?? 0) === 1000 && ($wState(6)['mcust']['PW-WC'] ?? 0) === 100000
    && ($w[7]['input']['country']['PW-WC'] ?? null) === true && $wl($w[7], 'PW-WC', 'CustBonus') === [[2000, 2000, '200 points']] && $wl($w[7], 'PW-WC', 'Retail') === [[2400, 2400, 'PWW-CC2']],
    json_encode([$w[6]['input']['country'] ?? null, $wState(6)['cbpaid']['PW-WC'] ?? null, $wl($w[7], 'PW-WC', 'CustBonus'), $wl($w[7], 'PW-WC', 'Retail')]));
/* R7: the pool is 2% of the week's points less customer orders, in dollars: 124,400 points (124,000 + DA's, DB's and DC's 300 + EK's 100;
   C's customer's 100 left out) is $2,488.00; three shares of 1 are floor(124,400,000 / 1,500) = 82,933 cents each, a cent left */
$s7 = $wSum(7);
$pool = array_values(array_filter($w[7]['lines'], static fn ($l) => $l[1] === 'Pool'));
pw_ok('W10 week 7: DA, DB and DC, old Diamonds (title 6), active at Diamond, take one pool share each (no award for a rank they hold): each is paid $829.33 of the $2,488.00 pool, 1 cent not paid out',
    (int)$s7['points'] - (int)$s7['customer_points'] === 124400000 && count($pool) === 3 && intdiv(124400000, 1500) === 82933
    && !array_filter($pool, static fn ($l) => !in_array($l[0], ['PW-WDA', 'PW-WDB', 'PW-WDC'], true) || $l[2] !== 82933 || $l[3] !== 82933 || $l[4] !== '1 of 3 shares')
    && array_sum(array_column($pool, 2)) === intdiv(124400000, 500) - 1 && !array_filter($w[7]['lines'], static fn ($l) => $l[1] === 'Rank' && str_starts_with($l[0], 'PW-WD'))
    && ($again[7]['partners']['PW-WDA']['rank'] ?? 0) === 6 && ($again[7]['partners']['PW-WDB']['rank'] ?? 0) === 6 && ($again[7]['partners']['PW-WDC']['rank'] ?? 0) === 6,
    json_encode([$s7['points'] ?? null, $s7['customer_points'] ?? null, $pool]));
$wx = plan_export_build($db);
pw_export($db, 'coverage2');
$cov2 = end($pwExported);
pw_ok('W11 the second coverage business is written out for the recount: the export\'s own checks find nothing, and nothing in it is not a code',
    $wx['problems'] === [] && $cov2['why'] === 'coverage2' && $cov2['bad'] === [] && $cov2['weeks'] === 8, json_encode([$wx['problems'], $cov2]));

/* ---------- 11. the third coverage business (step 6, 18 December 2026): four rules that must go the right way in a business
   the recount sees. C1: a capped week leaves three partners owed (Rank, and Superstar for two of them); the next week is not
   capped and has room for only part of it while one of the three is off: each partner who is on gets floor(balance x room /
   what is owed to the partners who are on), the one who is off keeps all of it and is paid back in full the week after, on
   again. C2: an order with points and a subtotal of 0, never refunded, goes on to the floor test (not "refunded"), and a
   refund of 0.00 inside the 30 days leaves an order whole. C3: a held Fast Start released by the free sign-up's first pack
   carries its mentorship judged at that pack's hold time: lost to an enroller whose 28 days are over by then, held for one
   whose 28 days still run, paid to one who bought in between. C4: an old member who joins with title 1, and a partner with no
   title, each hit rank 1 at an active close (a hit of rank 1 is not recorded as reached; the joined title is), then the
   title-1 member hits Star while on and is paid the award. Six weeks, the job run after each close ---------- */
pw_clean($db, $family);
pw_setting($db, 'comp.engine', 'shadow');
$vOld = '2419-03-01 08:00:00';
$vNew = '2426-12-29 10:00:00';                   // in week 1
pw_partners($db, [
    /* C1, the ladder: A (an old member who bought before the plan) on top, B on A's left, C on B's left; AQ, BQ and CQ on the
       right of A, B and C, CL on C's left, each enrolled by the partner they sit under */
    ['PW-VA', null, null, null, $vOld, 'NG'],
    ['PW-VB', 'PW-VA', 'PW-VA', 'left', $vNew, 'NG'], ['PW-VAQ', 'PW-VA', 'PW-VA', 'right', $vNew, 'NG'],
    ['PW-VC', 'PW-VB', 'PW-VB', 'left', $vNew, 'NG'], ['PW-VBQ', 'PW-VB', 'PW-VB', 'right', $vNew, 'NG'],
    ['PW-VCL', 'PW-VC', 'PW-VC', 'left', $vNew, 'NG'], ['PW-VCQ', 'PW-VC', 'PW-VC', 'right', $vNew, 'NG'],
    /* C1's cap: H, a free sign-up from before the plan (28 days from its start), and H's recruit HK; not placed */
    ['PW-VH', null, null, null, '2426-12-01 10:00:00', 'NG'], ['PW-VHK', 'PW-VH', null, null, '2426-12-01 11:00:00', 'NG'],
    /* C2: R, an old member who bought before the plan */
    ['PW-VR', null, null, null, $vOld, 'NG'],
    /* C3: three free sign-ups E (29 Dec: 28 days to 26 Jan 23:00 UTC), E2 and E3 (5 Jan: to 2 Feb 23:00 UTC), each with a
       free sign-up F, F2, F3 (12 Jan) who enrolls K, K2, K3; none of them placed */
    ['PW-VE', null, null, null, $at(1, '10:00:00'), 'NG'], ['PW-VE2', null, null, null, $at(2, '10:00:00'), 'NG'], ['PW-VE3', null, null, null, $at(2, '10:00:00'), 'NG'],
    ['PW-VF', 'PW-VE', null, null, $at(3, '10:00:00'), 'NG'], ['PW-VF2', 'PW-VE2', null, null, $at(3, '10:00:00'), 'NG'], ['PW-VF3', 'PW-VE3', null, null, $at(3, '10:00:00'), 'NG'],
    ['PW-VK', 'PW-VF', null, null, $at(3, '11:00:00'), 'NG'], ['PW-VK2', 'PW-VF2', null, null, $at(3, '11:00:00'), 'NG'], ['PW-VK3', 'PW-VF3', null, null, $at(3, '11:00:00'), 'NG'],
    /* C4: T, an old member with the old title 1 (Brand Partner), and N, a new partner with no title; two free sign-ups under
       each, placed left and right, who only ever buy bottles */
    ['PW-VT', null, null, null, $vOld, 'NG'], ['PW-VTL', 'PW-VT', 'PW-VT', 'left', $vNew, 'NG'], ['PW-VTR', 'PW-VT', 'PW-VT', 'right', $vNew, 'NG'],
    ['PW-VN', null, null, null, $vNew, 'NG'], ['PW-VNL', 'PW-VN', 'PW-VN', 'left', $vNew, 'NG'], ['PW-VNR', 'PW-VN', 'PW-VN', 'right', $vNew, 'NG'],
]);
foreach (['PW-VA', 'PW-VR', 'PW-VT'] as $old) {
    pw_q($db, "INSERT INTO m_legacy_record_versions (run_ref,source_table,source_pk,subject_id,record_sha256,payload_json) VALUES ('pw-run','user_registration','{$old}','{$old}','"
        .hash('sha256', 'pw11'.$old)."','{\"user_plan\":\"1\",\"registration_date\":\"2419-03-01\"}')");
}
pw_q($db, "INSERT INTO m_rank_status (participant_id,legacy_title_rank,trail_json) VALUES ('PW-VT',1,'[]')");
$vp = static fn (string $pts, string $net): array => [[true, $pts, $net]];
$vr = static fn (string $pts, string $net): array => [[false, $pts, $net]];
$vo = static fn (string $ref, string $who, string $paid, array $lines): array => [$ref, $who, strtolower($who).'@weeks.test', $paid, $lines, []];
pw_orders($db, [
    /* week 1: A's bottle order (A active, no pack: no Superstar), a Standard from each of the others in the ladder; HK's
       5,000-point pack, whose $1,000 Fast Start is held for H */
    $vo('PWV-A1', 'PW-VA', $at(1, '09:00:00'), $vr('100', '120.00')),
    $vo('PWV-B1', 'PW-VB', $at(1, '09:10:00'), $vp('100', '120.00')), $vo('PWV-AQ1', 'PW-VAQ', $at(1, '09:20:00'), $vp('100', '120.00')),
    $vo('PWV-C1', 'PW-VC', $at(1, '09:30:00'), $vp('100', '120.00')), $vo('PWV-BQ1', 'PW-VBQ', $at(1, '09:40:00'), $vp('100', '120.00')),
    $vo('PWV-CL1', 'PW-VCL', $at(1, '09:50:00'), $vp('100', '120.00')), $vo('PWV-CQ1', 'PW-VCQ', $at(1, '10:00:00'), $vp('100', '120.00')),
    $vo('PWV-HK1', 'PW-VHK', $at(1, '11:00:00'), $vp('5000', '6000.00')),
    /* week 2: 500 points on each side of C, B and A (Star for all three); H's Starter releases the $1,000 */
    $vo('PWV-CL2', 'PW-VCL', $at(2, '10:00:00'), $vr('500', '600.00')), $vo('PWV-CQ2', 'PW-VCQ', $at(2, '10:10:00'), $vr('500', '600.00')),
    $vo('PWV-BQ2', 'PW-VBQ', $at(2, '10:20:00'), $vr('500', '600.00')), $vo('PWV-AQ2', 'PW-VAQ', $at(2, '10:30:00'), $vr('500', '600.00')),
    $vo('PWV-H2', 'PW-VH', $at(2, '12:00:00'), $vp('25', '30.00')),
    /* week 3: the week's only sale, R's bottle at $32.50 (a refund of 0.00 recorded two days later); R's bottle bought with a
       code that took its whole price (a subtotal of 0, its 25 points kept, as the shop stores it) */
    $vo('PWV-R3', 'PW-VR', $at(3, '12:00:00'), $vr('25', '32.50')), $vo('PWV-R3Z', 'PW-VR', $at(3, '13:00:00'), $vr('25', '0.00')),
    /* week 4: 250 points each side of T (with T's own 50) and of N (with N's first pack): rank 1 for both; K, K2 and K3 buy */
    $vo('PWV-T4', 'PW-VT', $at(4, '09:00:00'), $vr('50', '60.00')),
    $vo('PWV-TL4', 'PW-VTL', $at(4, '09:10:00'), $vr('250', '300.00')), $vo('PWV-TR4', 'PW-VTR', $at(4, '09:20:00'), $vr('250', '300.00')),
    $vo('PWV-N4', 'PW-VN', $at(4, '09:30:00'), $vp('100', '120.00')),
    $vo('PWV-NL4', 'PW-VNL', $at(4, '09:40:00'), $vr('250', '300.00')), $vo('PWV-NR4', 'PW-VNR', $at(4, '09:50:00'), $vr('250', '300.00')),
    $vo('PWV-K4', 'PW-VK', $at(4, '10:00:00'), $vp('100', '120.00')), $vo('PWV-K24', 'PW-VK2', $at(4, '10:10:00'), $vp('100', '120.00')),
    $vo('PWV-K34', 'PW-VK3', $at(4, '10:20:00'), $vp('100', '120.00')),
    /* week 5, after E's 28 days ended (26 Jan 23:00 UTC): E3's first pack, then F's, F2's and F3's */
    $vo('PWV-E35', 'PW-VE3', '2427-01-27 09:00:00', $vp('100', '120.00')),
    $vo('PWV-F5', 'PW-VF', '2427-01-27 10:00:00', $vp('100', '120.00')), $vo('PWV-F25', 'PW-VF2', '2427-01-27 11:00:00', $vp('100', '120.00')),
    $vo('PWV-F35', 'PW-VF3', '2427-01-27 12:00:00', $vp('100', '120.00')),
    /* week 6: 500 points each side of T: Star */
    $vo('PWV-TL6', 'PW-VTL', $at(6, '09:10:00'), $vr('500', '600.00')), $vo('PWV-TR6', 'PW-VTR', $at(6, '09:20:00'), $vr('500', '600.00')),
]);
pw_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at)
    VALUES ('PWV-R3','test','pw-v-r0','pw-v-r0','refund_partial',0.00,'USD','2427-01-14 10:00:00')");
partner_facts_refresh($db);
pw_setting($db, 'plan.first_close', $F);
$vruns = [];
for ($wk = 1; $wk <= 6; $wk++) {
    if ($wk === 3) pw_q($db, "UPDATE m_member_profiles SET country_code='US' WHERE member_id='PW-VC'");            // C's country off for week 3
    if ($wk === 4) pw_q($db, "UPDATE m_member_profiles SET country_code='NG' WHERE member_id='PW-VC'");
    $vruns[$wk] = plan_weeks_run($db, plan_engine_utc(plan_engine_ts(pw_close($F, $wk)) + 60));
}
$v = []; for ($wk = 1; $wk <= 6; $wk++) $v[$wk] = $xweek($wk);
$vRow = static fn (int $wk): array => plan_loader_rows($db, 'SELECT * FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND is_current=1', 'ss', [$family, pw_close($F, $wk)])[0] ?? [];
$vState = static fn (int $wk): array => plan_weeks_unpack($vRow($wk)['state_gz'] ?? null);
$vSum = static fn (int $wk): array => json_decode((string)($vRow($wk)['summary_json'] ?? '{}'), true);
$vAgain = static function (int $wk) use ($vRow, $vState, $rules): array {
    $start = $wk === 1 ? plan_weeks_unpack($vRow(1)['start_state_gz'] ?? null) : $vState($wk - 1);
    return plan_engine_close($start, plan_weeks_unpack($vRow($wk)['input_gz'] ?? null), $rules);
};
/* a partner's lines of one way in a week: [[paid, before the cut, note], ...] */
$vl = static fn (array $wkr, string $who, string $way): array => array_values(array_map(static fn ($l) => [$l[2], $l[3], $l[4]], array_filter($wkr['lines'], static fn ($l) => $l[0] === $who && $l[1] === $way)));
$vmine = static fn (array $byId): array => array_filter($byId, static fn ($id) => str_starts_with((string)$id, 'PW-V'), ARRAY_FILTER_USE_KEY);
$vsort = static function (array $a): array { ksort($a); return $a; };
$vj = []; foreach ($v[1]['input']['partners'] ?? [] as $p) $vj[$p['id']] = $p;
pw_ok('V0 every weekly run of the third coverage business is ok and works out exactly its close',
    !array_filter($vruns, static fn ($r) => $r['status'] !== 'ok') && array_map(static fn ($r) => $r['new'], $vruns) === array_combine(range(1, 6), array_map(static fn ($k) => [pw_close($F, $k)], range(1, 6))),
    implode(' | ', array_column($vruns, 'line')));
$vagain = []; for ($wk = 1; $wk <= 6; $wk++) $vagain[$wk] = $vAgain($wk);
pw_ok('V0b each stored week is what the engine gives again from the state before it (its lines, line for line)',
    !array_filter(range(1, 6), static fn ($k) => array_map(static fn ($l) => [$l[0], $l[1], $l[2], $l[3], $l[4]], $vagain[$k]['lines']) !== $v[$k]['lines']));

/* C1, week 2. Sales: four bottle orders of 500 points at $600.00 and H's $30.00 Starter, $2,430.00; the cap is $1,093.50. Never
   cut: H's $1,000.00 Fast Start held on HK's pack and released by H's Starter. Room $93.50 for $390.00 that can be cut: Rank $25
   for A, B and C (Star: 500 points on each smaller side, 1,000 in the enrollment line after the leg cap), Superstar $25 for B
   and C (their first pack was in week 1; A, an old member with no pack on this site, has none), binary 10% of 550 ($55) for
   each (week 1's pack points at half and week 2's 500 on the right), unilevel 5% of generation 1 (C $50, B $25, A $25). Every
   line that can be cut is floor(before x 93.5 / 390): $5.99 of $25, $13.18 of $55, $11.98 of $50; $19.01 of each award is owed */
$vs2 = $vSum(2);
$vCut = static fn (int $before): int => intdiv($before * 93500000, 390000000);
$vOwed2 = $vsort($vmine($vState(2)['owed']));
pw_ok('V1 week 2 is capped: $1,093.50 of room less H\'s $1,000.00 released Fast Start leaves $93.50 for $390.00, every line that can be cut is floor(before x 93.5 / 390) (Rank and Superstar $5.99, binary $13.18, unilevel $11.98 and $5.99), and A is owed $19.01 of Rank, B and C $19.01 of Rank and $19.01 of Superstar',
    !empty($vs2['cut']) && ($vs2['factor'] ?? '') === '93500000/390000000' && (int)$vs2['sales_hundredth_cents'] === 24300000 && (int)$vs2['never_cut_cents'] === 100000 && (int)$vs2['cuttable_cents'] === 39000
    && $vCut(2500) === 599 && $vCut(5500) === 1318 && $vCut(5000) === 1198
    && $vl($v[2], 'PW-VH', 'FS') === [[100000, 100000, 'PWV-HK1']]
    && $vl($v[2], 'PW-VA', 'Rank') === [[599, 2500, 'rank 2']] && $vl($v[2], 'PW-VB', 'Rank') === [[599, 2500, 'rank 2']] && $vl($v[2], 'PW-VC', 'Rank') === [[599, 2500, 'rank 2']]
    && $vl($v[2], 'PW-VA', 'Superstar') === [] && $vl($v[2], 'PW-VB', 'Superstar') === [[599, 2500, 'rank 2']] && $vl($v[2], 'PW-VC', 'Superstar') === [[599, 2500, 'rank 2']]
    && $vl($v[2], 'PW-VA', 'Binary') === [[1318, 5500, '10% of 550']] && $vl($v[2], 'PW-VB', 'Binary') === [[1318, 5500, '10% of 550']] && $vl($v[2], 'PW-VC', 'Binary') === [[1318, 5500, '10% of 550']]
    && $vl($v[2], 'PW-VC', 'Unilevel') === [[1198, 5000, 'gen 1']] && $vl($v[2], 'PW-VB', 'Unilevel') === [[599, 2500, 'gen 1']] && $vl($v[2], 'PW-VA', 'Unilevel') === [[599, 2500, 'gen 1']]
    && $vOwed2 === ['PW-VA' => ['Rank' => 1901], 'PW-VB' => ['Rank' => 1901, 'Superstar' => 1901], 'PW-VC' => ['Rank' => 1901, 'Superstar' => 1901]],
    json_encode([$vs2['factor'] ?? null, $vs2['never_cut_cents'] ?? null, $vs2['cuttable_cents'] ?? null, $vOwed2, array_values(array_filter($v[2]['lines'], static fn ($l) => str_starts_with($l[0], 'PW-V')))]));
/* C1, week 3: C's country is off. R's $32.50 is the week's only sale and nothing else pays, so the room left is 45% of it,
   $14.625, for $57.03 owed to A and B (C's $38.02 waits): A gets floor(1901 x 14.625 / 57.03) = $4.87, B
   floor(3802 x 14.625 / 57.03) = $9.75, all of it Rank (Rank first). Dividing by all $95.05 owed would give $2.92 and $5.85 */
$vs3 = $vSum(3);
$vBack = static fn (int $bal, int $tot): int => intdiv($bal * 325000 * 45, $tot * 10000);
$vOwedLines = static function (array $wkr): array {
    $o = []; foreach ($wkr['lines'] as $l) if (str_starts_with($l[0], 'PW-V') && $l[4] === 'owed from a capped week') $o[] = [$l[0], $l[1], $l[2], $l[3]];
    sort($o);
    return $o;
};
$vOwed3 = $vsort($vmine($vState(3)['owed']));
pw_ok('V2 week 3 is not capped and has room ($14.625, 45% of its one $32.50 sale) for only part of what is owed, while C\'s country is off: A is paid back $4.87 = floor(1901 x 14.625 / 57.03) and B $9.75 = floor(3802 x 14.625 / 57.03), both as Rank; C nothing and keeps $19.01 of Rank and $19.01 of Superstar (dividing by all $95.05 owed would pay $2.92 and $5.85)',
    ($v[3]['input']['country']['PW-VC'] ?? null) === false && empty($vs3['cut']) && (int)$vs3['sales_hundredth_cents'] === 325000 && (int)$vs3['cuttable_cents'] === 0 && (int)$vs3['never_cut_cents'] === 0
    && $vBack(1901, 5703) === 487 && $vBack(3802, 5703) === 975 && $vBack(1901, 9505) === 292 && $vBack(3802, 9505) === 585
    && $vOwedLines($v[3]) === [['PW-VA', 'Rank', 487, 487], ['PW-VB', 'Rank', 975, 975]] && (int)$vs3['paid_cents'] === 1462
    && array_values(array_filter($v[3]['lines'], static fn ($l) => $l[0] === 'PW-VC')) === []
    && $vOwed3 === ['PW-VA' => ['Rank' => 1414], 'PW-VB' => ['Rank' => 926, 'Superstar' => 1901], 'PW-VC' => ['Rank' => 1901, 'Superstar' => 1901]],
    json_encode([$v[3]['input']['country'] ?? null, $vs3, $vOwedLines($v[3]), $vOwed3]));
$vs4 = $vSum(4);
pw_ok('V3 week 4, C on again and room for everything owed ($1,740.00 of sales, nothing else that can be cut): C is paid back $19.01 of Rank and $19.01 of Superstar, A the $14.14 left and B $9.26 of Rank and $19.01 of Superstar; nothing is owed after it',
    ($v[4]['input']['country']['PW-VC'] ?? null) === true && empty($vs4['cut']) && (int)$vs4['sales_hundredth_cents'] === 17400000 && (int)$vs4['cuttable_cents'] === 0
    && $vOwedLines($v[4]) === [['PW-VA', 'Rank', 1414, 1414], ['PW-VB', 'Rank', 926, 926], ['PW-VB', 'Superstar', 1901, 1901], ['PW-VC', 'Rank', 1901, 1901], ['PW-VC', 'Superstar', 1901, 1901]]
    && $vmine($vState(4)['owed']) === [],
    json_encode([$v[4]['input']['country'] ?? null, $vs4, $vOwedLines($v[4]), $vmine($vState(4)['owed'])]));

/* C2, week 3: the loader keeps the share (subtotal - refunded) / subtotal, the whole line when the subtotal is 0; an order is
   left out as refunded only when a refund_full counts or the refunds counted are more than 0 and reach the subtotal */
$vw3why = array_column(array_filter($v[3]['skipped'], static fn ($x) => str_starts_with((string)$x['ref'], 'PWV-')), 'why', 'ref');
$vR3 = $xo($v[3], 'PWV-R3');
pw_ok('V4 an order of 25 points with a subtotal of 0 and no refund is not "refunded within 30 days": it goes on to the floor test, and is listed as $0.00 for 25.00 points under $30 a bottle',
    $xo($v[3], 'PWV-R3Z') === null && $vw3why === ['PWV-R3Z' => '$0.00 for 25.00 points is under $30 a bottle'], json_encode($v[3]['skipped']));
pw_ok('V5 a part refund of 0.00 recorded inside the 30 days leaves the order whole: R\'s bottle counts in full, $32.50 for 25 points, the week\'s whole sales',
    $vR3 !== null && $vR3['price'] === '32.50' && $vR3['points'] === '25.00' && $vR3['kind'] === 'reorder' && !isset($vR3['sold_points']) && (int)$vs3['points'] === 25000
    && count($v[3]['input']['orders']) === 1, json_encode([$vR3, $vs3['points'] ?? null]));

/* C3: K's, K2's and K3's packs in week 4 (E's 28 days still run) hold $20 Fast Start for F, F2 and F3; in week 5 each of them
   buys a first pack inside their own 28 days, releasing it, and the $4 mentorship on it is judged at the releasing pack's hold
   time (its paid time, no proof): E's 28 days ended at 26 Jan 23:00 UTC and E has no proof waiting, so E's is lost (as is the
   $20 Fast Start on F's own pack); E2's still run, so E2's is held, with the $20 on F2's pack; E3 bought at 09:00, before F3's
   pack at 12:00, so E3 is paid both.
   What the recount can and cannot see of C3: judging the released mentorship at the recruit's pack time instead would give a
   different answer only when E has no proof waiting from before E's deadline d and d falls between the two times. Both times
   are before the close of the releasing week (a pack's hold time is never after its paid time), so that close is after d and
   drops whatever is held for E either way; and E's own first pack later that week could only release it with a hold time
   before d, which is itself a waiting proof that opens E's hold at both times. So no lines, summary or "after" of any
   business differ between the two readings; V7 pins the rule as written and V8 the cases that do move money */
$vx = plan_export_build($db);
$vc = $vx['map']['partners'];
$vO = $vx['map']['orders'];
$vw = json_decode(json_encode($vx['export']['weeks']), true);
$vAfter = static fn (int $wk, string $key, string $who) => $vw[$wk - 1]['after'][$key][$vc[$who]] ?? null;
$vNone = static fn (array $wkr, array $who): bool => !array_filter($wkr['lines'], static fn ($l) => in_array($l[0], $who, true));
pw_ok('V6 K\'s, K2\'s and K3\'s packs in week 4 hold $20 Fast Start each for the free sign-ups F, F2 and F3 (carried out of week 4 under each pack), and nothing is paid on them that week',
    $vAfter(4, 'held', 'PW-VF') === [[2000, $vO['PWV-K4']]] && $vAfter(4, 'held', 'PW-VF2') === [[2000, $vO['PWV-K24']]] && $vAfter(4, 'held', 'PW-VF3') === [[2000, $vO['PWV-K34']]]
    && $vNone($v[4], ['PW-VF', 'PW-VF2', 'PW-VF3', 'PW-VE', 'PW-VE2', 'PW-VE3']),
    json_encode([$vAfter(4, 'held', 'PW-VF'), $vAfter(4, 'held', 'PW-VF2'), $vAfter(4, 'held', 'PW-VF3')]));
pw_ok('V7 F\'s first pack (27 Jan 10:00) releases F\'s $20; the $4 mentorship on it is judged at that pack\'s time, after E\'s 28 days ended (26 Jan 23:00 UTC) with no proof of E\'s waiting: lost, neither paid nor held for E, although E\'s 28 days still ran when K\'s pack was bought (19 Jan); the $20 on F\'s own pack is lost too',
    $vl($v[5], 'PW-VF', 'FS') === [[2000, 2000, 'PWV-K4']] && $vNone($v[5], ['PW-VE']) && $vAfter(5, 'held_mentorship', 'PW-VE') === null && $vAfter(5, 'held', 'PW-VE') === null
    && $vAfter(1, 'hold_until', 'PW-VE') === '2427-01-26 23:00:00' && ($xo($v[4], 'PWV-K4')['paid_at'] ?? '') === '2427-01-19 08:00:00' && ($xo($v[5], 'PWV-F5')['paid_at'] ?? '') === '2427-01-27 10:00:00'
    && empty($v[5]['input']['pending']['PW-VE']) && !in_array($vc['PW-VE'], $vw[4]['after']['bought'], true),
    json_encode([$vl($v[5], 'PW-VF', 'FS'), $vAfter(5, 'held_mentorship', 'PW-VE'), $vAfter(1, 'hold_until', 'PW-VE')]));
pw_ok('V8 the contrast: E2\'s 28 days still run when F2\'s pack releases F2\'s $20, so the $4 mentorship on it is held for E2 with the $20 on F2\'s own pack (both carried out of week 5), and dropped at the week 6 close, E2\'s 28 days over; E3, who bought a pack before F3\'s, is paid the $4 mentorship and the $20 Fast Start on F3\'s pack',
    $vl($v[5], 'PW-VF2', 'FS') === [[2000, 2000, 'PWV-K24']] && $vl($v[5], 'PW-VF3', 'FS') === [[2000, 2000, 'PWV-K34']] && $vNone($v[5], ['PW-VE2'])
    && $vAfter(5, 'held_mentorship', 'PW-VE2') === [[400, $vO['PWV-K24']]] && $vAfter(5, 'held', 'PW-VE2') === [[2000, $vO['PWV-F25']]] && $vAfter(1, 'hold_until', 'PW-VE2') === null
    && $vAfter(2, 'hold_until', 'PW-VE2') === '2427-02-02 23:00:00' && $vAfter(6, 'held_mentorship', 'PW-VE2') === null && $vAfter(6, 'held', 'PW-VE2') === null
    && $vl($v[5], 'PW-VE3', 'Mentorship') === [[400, 400, 'PWV-K34']] && $vl($v[5], 'PW-VE3', 'FS') === [[2000, 2000, 'PWV-F35']]
    && $vAfter(5, 'held_mentorship', 'PW-VE3') === null && $vAfter(5, 'held', 'PW-VE3') === null,
    json_encode([$vAfter(5, 'held_mentorship', 'PW-VE2'), $vAfter(5, 'held', 'PW-VE2'), $vl($v[5], 'PW-VE3', 'Mentorship'), $vl($v[5], 'PW-VE3', 'FS')]));

/* C4: T joins as an old member who has bought, with title 1; the joined title counts as reached ("or the title they joined
   with"), so reached holds 1 for T from the first close. A hit of rank 1 is never recorded as reached: N, who has no title,
   hits rank 1 at an active close in week 4 (250 points each side, N's first pack: active) and has title 1 and no reached;
   T hits rank 1 the same week (active on T's own 50) and stays at 1. In week 6 T hits Star, active and on: reached 2, the $25
   award (no Superstar: no pack on this site) and 5% unilevel on generation 1's 1,000 points */
$vT4 = [$vagain[4]['partners']['PW-VT']['rank'] ?? -1, $vagain[4]['partners']['PW-VT']['active'] ?? null];
$vN4 = [$vagain[4]['partners']['PW-VN']['rank'] ?? -1, $vagain[4]['partners']['PW-VN']['active'] ?? null];
pw_ok('V9 T joins with title 1 and has bought (title 1 and reached 1, from the title, after week 1); at week 4 T and N (no title) each hit rank 1 at an active close while on: nothing is paid, both have title 1, T keeps reached 1 and N has no reached (rank 1 is not recorded as reached)',
    !empty($vj['PW-VT']['bought_before']) && ($vj['PW-VT']['title'] ?? 0) === 1 && !isset($vj['PW-VN']['title'])
    && $vAfter(1, 'title', 'PW-VT') === 1 && $vAfter(1, 'reached', 'PW-VT') === 1
    && $vT4 === [1, true] && $vN4 === [1, true] && $vNone($v[4], ['PW-VT', 'PW-VN', 'PW-VTL', 'PW-VTR', 'PW-VNL', 'PW-VNR'])
    && $vAfter(4, 'title', 'PW-VT') === 1 && $vAfter(4, 'reached', 'PW-VT') === 1 && $vAfter(4, 'title', 'PW-VN') === 1 && $vAfter(4, 'reached', 'PW-VN') === null
    && $vAfter(6, 'reached', 'PW-VN') === null && $vAfter(6, 'title', 'PW-VN') === 1,
    json_encode([$vj['PW-VT'] ?? null, $vT4, $vN4, $vw[3]['after']['title'] ?? null, $vw[3]['after']['reached'] ?? null]));
pw_ok('V10 week 6: T hits Star, active and on: reached and title 2, the $25 Star award paid uncut, no Superstar, and $50 unilevel (5% of 1,000)',
    ($vagain[6]['partners']['PW-VT']['rank'] ?? 0) === 2 && empty($vSum(6)['cut'])
    && $vl($v[6], 'PW-VT', 'Rank') === [[2500, 2500, 'rank 2']] && $vl($v[6], 'PW-VT', 'Superstar') === [] && $vl($v[6], 'PW-VT', 'Unilevel') === [[5000, 5000, 'gen 1']]
    && $vAfter(6, 'reached', 'PW-VT') === 2 && $vAfter(6, 'title', 'PW-VT') === 2 && $vAfter(6, 'superstar_from', 'PW-VT') === 'old',
    json_encode([$vl($v[6], 'PW-VT', 'Rank'), $vl($v[6], 'PW-VT', 'Unilevel'), $vAfter(6, 'reached', 'PW-VT'), $vAfter(6, 'title', 'PW-VT')]));
/* the export's own records of C2's orders: what the recount judges them from */
$vrec = []; foreach ($vx['export']['order_records'] as $r) $vrec[$r['ref']] = $r;
$vRz = $vrec[$vO['PWV-R3Z']] ?? []; $vRr = $vrec[$vO['PWV-R3']] ?? [];
pw_ok('V11 the third coverage business is written out for the recount: its own checks find nothing; the order records hold the subtotal of 0 with no refund and the 0.00 refund inside the 30 days; nothing in it is not a code',
    $vx['problems'] === [] && ($vRz['subtotal'] ?? '') === '0.00' && ($vRz['refunds'] ?? null) === [] && ($vRz['lines'] ?? null) === [[false, '25.0000', '0.00']]
    && ($vRr['subtotal'] ?? '') === '32.50' && ($vRr['refunds'] ?? null) === [['refund_partial', '0.00', '2427-01-14 10:00:00']],
    json_encode([$vx['problems'], $vRz, $vRr]));
pw_export($db, 'coverage3');
$cov3 = end($pwExported);
pw_ok('V12 the export file of the third coverage business is written like every other', $cov3['why'] === 'coverage3' && $cov3['bad'] === [] && $cov3['weeks'] === 6, json_encode($cov3));

/* every field of what a week carries into the next was compared with its stored state on every business written out */
$afterFields = $GLOBALS['pwAfterFields'] ?? [];
$afterNever = array_values(array_diff($afterFields, array_keys(array_filter($pwAfterSeen))));
pw_ok('E4f what each week carries into the next was compared field by field with its stored state on every business written out (E8, Z6, W and V12 find no difference), and each of the 18 fields held something in some week',
    count($afterFields) === 18 && $afterNever === [] && count($pwExported) >= 69, json_encode([count($afterFields), $afterNever, $pwAfterSeen, count($pwExported)]));

echo $failures === 0 ? "All plan weeks checks passed ({$passes}).\n" : "{$failures} plan weeks check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
