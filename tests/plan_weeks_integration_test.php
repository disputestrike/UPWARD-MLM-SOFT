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
if ((int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_weeks') > 0 || (int)pw_one($db, 'SELECT COUNT(*) FROM m_plan_corrections') > 0) {
    fwrite(STDERR, "FAIL - this database already holds Reward Plan weeks; the test will not touch them\n"); exit(1);
}

/* settings and countries as they were, and every PW row gone, whatever happens below */
$savedSettings = $db->query("SELECT setting_key, value_json FROM m_settings WHERE setting_key IN ('comp.engine','plan.first_close')")->fetch_all(MYSQLI_ASSOC);
$savedCountries = $db->query("SELECT country_code, enabled, brand_partner_program FROM m_countries WHERE country_code IN ('NG','US')")->fetch_all(MYSQLI_ASSOC);
function pw_clean(mysqli $db, string $family): void
{
    plan_weeks_discard($db, $family);
    @$db->query("DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.ref LIKE 'PW%'");
    foreach (["DELETE FROM m_orders WHERE ref LIKE 'PW%'", "DELETE FROM m_people WHERE person_ref LIKE 'PWREF-%'", "DELETE FROM m_member_profiles WHERE member_id LIKE 'PW-%'",
        "DELETE FROM m_sponsor_relationships WHERE source_row_id LIKE 'pw-%'", "DELETE FROM m_binary_positions WHERE source_row_id LIKE 'pw-%'",
        "DELETE FROM m_partner_facts WHERE member_id LIKE 'PW-%'", "DELETE FROM m_customer_first_orders WHERE order_ref LIKE 'PW%'",
        "DELETE FROM m_payment_adjustments WHERE order_ref LIKE 'PW%'", "DELETE FROM m_smartship_runs WHERE run_key LIKE 'pw-%'",
        "DELETE FROM m_bank_transfer_events WHERE order_ref LIKE 'PW%'", "DELETE FROM m_bank_transfer_orders WHERE order_ref LIKE 'PW%'",
        "DELETE FROM m_rank_status WHERE participant_id LIKE 'PW-%'", "DELETE FROM m_legacy_record_versions WHERE run_ref='pw-run'"] as $sql) @$db->query($sql);
}
register_shutdown_function(static function () use ($db, $family, $savedSettings, $savedCountries): void {
    pw_clean($db, $family);
    @$db->query("DELETE FROM m_settings WHERE setting_key IN ('comp.engine','plan.first_close')");
    foreach ($savedSettings as $s) @$db->query('INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('.pw_e($db, $s['setting_key']).','.pw_e($db, $s['value_json']).",'test')");
    foreach ($savedCountries as $c) @$db->query('UPDATE m_countries SET enabled='.(int)$c['enabled'].',brand_partner_program='.(int)$c['brand_partner_program'].' WHERE country_code='.pw_e($db, $c['country_code']));
});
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
$ev = [[100, 'proof_submitted'], [200, 'proof_rejected'], [300, 'proof_submitted']];
pw_ok('the proof that counts is the last one sent before the time and not rejected before it',
    plan_loader_proof_before($ev, 150) === 100 && plan_loader_proof_before($ev, 250) === null && plan_loader_proof_before($ev, 350) === 300 && plan_loader_proof_before($ev, 100) === null);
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
        $people[] = '('.pw_e($db, 'PWREF-'.$id).",'distributor',".pw_e($db, $id).','.pw_e($db, strtolower($id).'@weeks.test').','.pw_e($db, hash('sha256', strtolower($id).'@weeks.test')).",'Weeks','active','{$sha}',".pw_e($db, $at).')';
        $profiles[] = '('.pw_e($db, $id).','.pw_e($db, $country).')';
        if ($e !== null) $sponsors[] = '('.pw_e($db, $id).','.pw_e($db, $e).','.pw_e($db, 'pw-s-'.$id).",'{$sha}','active')";
        if ($par !== null) $positions[] = '('.pw_e($db, $id).','.pw_e($db, $par).','.pw_e($db, $side === 'left' ? 'L' : 'R').','.pw_e($db, 'pw-b-'.$id).",'{$sha}','active')";
    }
    pw_insert($db, 'm_people', 'person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,source_record_sha256,created_at', $people);
    pw_insert($db, 'm_member_profiles', 'member_id,country_code', $profiles);
    if ($sponsors) pw_insert($db, 'm_sponsor_relationships', 'member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status', $sponsors);
    if ($positions) pw_insert($db, 'm_binary_positions', 'member_id,parent_id,leg,source_row_id,source_record_sha256,position_status', $positions);
}
/* orders: [[ref, user_id, email, paid_at, [[is_pack, points, net], ...], options], ...] */
function pw_orders(mysqli $db, array $orders): void
{
    $rows = [];
    foreach ($orders as [$ref, $user, $email, $paid, $lines, $opt]) {
        $sum = 0; foreach ($lines as $l) $sum += plan_loader_hundredths((string)$l[2]);
        $sub = intdiv($sum, 100).'.'.str_pad((string)($sum % 100), 2, '0', STR_PAD_LEFT);
        $rows[] = '('.pw_e($db, $ref).','.pw_e($db, $user).','.pw_e($db, $email).','.pw_e($db, $opt['sponsor'] ?? '').",{$sub},{$sub},{$sub},".pw_e($db, $opt['currency'] ?? 'USD').','
            .pw_e($db, (string)($opt['rate'] ?? '1')).','.pw_e($db, $opt['country'] ?? 'NG').','.pw_e($db, $opt['status'] ?? 'captured').",'paid',".pw_e($db, $paid).','.pw_e($db, $opt['delivered'] ?? null).','.pw_e($db, $paid).')';
    }
    pw_insert($db, 'm_orders', 'ref,user_id,email,compensation_sponsor_id,subtotal,commissionable_subtotal,total,currency,sales_rate,country_code,payment_status,status,paid_at,delivered_at,created_at', $rows);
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
    && !isset($join['PW-HG'], $join['PW-HH']) && in_array('PW-HG', array_column($w2['input']['partners'] ?? [], 'id'), true));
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
$fix = plan_loader_rows($db, "SELECT participant_id, way, cents, from_revision, to_revision, found_close FROM m_plan_corrections WHERE for_close=? ORDER BY participant_id, way", 's', [pw_close($F, 2)]);
$fixBy = []; foreach ($fix as $f) $fixBy[$f['participant_id'].'|'.$f['way']] = (int)$f['cents'];
pw_ok('... and the difference is stored as corrections at the week 3 close: A Fast Start -$20.00, Z mentorship -$4.00',
    ($fixBy['PW-HA|FS'] ?? 0) === -2000 && ($fixBy['PW-HZ|Mentorship'] ?? 0) === -400 && (string)($fix[0]['found_close'] ?? '') === pw_close($F, 3)
    && (int)($fix[0]['from_revision'] ?? 0) === 1 && (int)($fix[0]['to_revision'] ?? 0) === 2, json_encode($fix));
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
pw_ok('plan.first_close changed after weeks are stored: the run stops and says so', $r['status'] === 'failed' && str_contains($r['line'], 'discard the shadow weeks'), $r['line']);
pw_setting($db, 'plan.first_close', $F);
$changed = $rules; $changed['cap_percent'] = 50;
$r = plan_weeks_run($db, plan_engine_utc(plan_engine_ts($late) + 60), $changed);
pw_ok('the rules changed after weeks are stored: the run stops and says so', $r['status'] === 'failed' && str_contains($r['line'], 'rules changed'), $r['line']);
pw_ok('a failed run is a failure line for the scheduler (the owner is told)', cron_failure_lines([$r['line']]) === [$r['line']] && cron_failure_lines(['Reward Plan weeks (shadow, paid to nobody): nothing new']) === []);
pw_ok('the job file runs the weeks and logs one line', str_contains((string)file_get_contents(__DIR__.'/../m/cron.d/49-plan-weeks.php'), 'plan_weeks_run($db, gmdate(')
    && (bool)array_filter(cron_job_list(), static fn ($j) => $j['file'] === '49-plan-weeks.php' && str_contains($j['about'], 'Paid to nobody')));

echo $failures === 0 ? "All plan weeks checks passed ({$passes}).\n" : "{$failures} plan weeks check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
