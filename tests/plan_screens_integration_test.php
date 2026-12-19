<?php
declare(strict_types=1);
/*
 * The Reward Plan's shadow weeks on admin screens (build step 7: m/inc/plan_screens.php, m/admin/plan-weeks.php).
 *
 * A small business is written into the shop's tables and the weeks job (m/inc/plan_weeks.php) stores four shadow weeks, as
 * tests/plan_weeks_integration_test.php does: week 1 normal and worked out again after a refund inside the 30 days (so it
 * has corrections and an earlier revision), week 2 a customer order (12.5 of the partner's own points), week 3 capped
 * (two Starters, 12.5 binary points each), week 4 a repeat customer (customer bonus). Then, for every partner and week:
 *   1. every statement line (paid, before the cut, the cut) equals m_plan_week_lines and the export the independent
 *      recount checks (plan_export_build(), step 6), for the standing revisions and the earlier one;
 *   2. the cap sentence is there only in the capped week, at floor(100 x room / cuttable) cents on the dollar;
 *   3. the week page's totals equal m_plan_weeks.paid_cents and the sum of the lines; 12.5 prints as 12.5;
 *   4. the pages themselves, rendered in their own PHP process: an admin and a viewer see the figures, a session with no
 *      admin login and a role without the page are refused, a country-limited operator does not see a partner of another
 *      country (not in the list's totals, not in a statement's From column) nor the week-wide cap, a made-up member ID is
 *      not found, a week worked out with other rules shows no figures read from the rules, the member page links to the
 *      statement, and the partner pages (business-statements, business-account) carry no plan text.
 * Everything it writes carries the prefix PS and is removed at the end. Dates are 400 years ahead, like the weeks test.
 */
putenv('APP_ENV=test'); putenv('APP_SECRET=plan-screens-test-secret-at-least-32-characters'); putenv('APP_URL=https://upward.test');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test'; $_SERVER['REQUEST_URI'] = '/';
ini_set('memory_limit', '1024M');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/partner_facts.php';
require_once __DIR__.'/../m/inc/plan_weeks.php';
require_once __DIR__.'/../m/inc/plan_export.php';
$screens = is_file(__DIR__.'/../m/inc/plan_screens.php');
if ($screens) require_once __DIR__.'/../m/inc/plan_screens.php';

$failures = 0; $passes = 0;
function ps_ok(string $label, bool $ok, string $detail = ''): void { global $failures, $passes; echo ($ok ? 'PASS - ' : 'FAIL - ').$label.($ok || $detail === '' ? '' : ' ['.substr($detail, 0, 600).']')."\n"; $ok ? $passes++ : $failures++; }
function ps_q(mysqli $db, string $sql): void { if (!$db->query($sql)) { fwrite(STDERR, 'FAIL - fixture: '.$db->error.' :: '.substr($sql, 0, 240)."\n"); exit(1); } }
function ps_one(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
function ps_e(mysqli $db, ?string $v): string { return $v === null ? 'NULL' : "'".$db->real_escape_string($v)."'"; }
function ps_money(int $cents): string { return ($cents < 0 ? '-$' : '$').plan_engine_money(abs($cents)); }
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$rules = plan_engine_rules_default();
$family = (string)$rules['plan_family'];
if (!plan_weeks_ready($db)) { fwrite(STDERR, "FAIL - migration 20261218_101 has not run\n"); exit(1); }
if ((int)ps_one($db, 'SELECT COUNT(*) FROM m_plan_weeks') > 0 || (int)ps_one($db, 'SELECT COUNT(*) FROM m_plan_corrections') > 0) {
    fwrite(STDERR, "FAIL - this database already holds Reward Plan weeks; the test will not touch them\n"); exit(1);
}

/* Render one page in its own PHP process with a session and GET, as members_integration_test.php does. Warnings and
   fatals are written into the output with a PHP-ERROR / PHP-FATAL marker. */
function ps_page(string $page, array $get, array $session): string
{
    $path = realpath(__DIR__.'/../'.$page);
    if ($path === false) return 'PHP-FATAL: no such page '.$page;
    $config = base64_encode(json_encode(['page' => $path, 'root' => realpath(__DIR__.'/..'), 'script' => '/'.$page, 'get' => $get, 'session' => $session], JSON_UNESCAPED_SLASHES));
    $code = <<<'PHP'
error_reporting(E_ALL);
set_error_handler(static function (int $no, string $message, string $file, int $line): bool { echo PHP_EOL.'PHP-ERROR: '.$message.' @ '.basename($file).':'.$line.PHP_EOL; return true; });
register_shutdown_function(static function (): void { $e = error_get_last(); if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) echo PHP_EOL.'PHP-FATAL: '.$e['message'].' @ '.basename($e['file']).':'.$e['line'].PHP_EOL; });
$c = json_decode(base64_decode($argv[1]), true);
$_GET = $c['get']; $_POST = []; $_REQUEST = $_GET;
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
$_SERVER['SCRIPT_NAME'] = $c['script']; $_SERVER['PHP_SELF'] = $c['script']; $_SERVER['REQUEST_URI'] = $c['script'];
require $c['root'].'/m/inc/auth.php';
foreach ($c['session'] as $k => $v) $_SESSION[$k] = $v;
chdir(dirname($c['page']));
try { require $c['page']; } catch (Throwable $e) { echo PHP_EOL.'PHP-FATAL: '.get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine().PHP_EOL; }
PHP;
    $out = [];
    exec(escapeshellarg(PHP_BINARY).' -d display_errors=0 -r '.escapeshellarg($code).' '.escapeshellarg($config).' 2>&1', $out);
    return implode("\n", $out);
}
function ps_clean(string $html): bool { return $html !== '' && preg_match('/PHP-(ERROR|FATAL)|Fatal error|Warning:|Notice:|Deprecated:/', $html) !== 1; }
function ps_snip(string $html): string
{
    if (preg_match('/PHP-(ERROR|FATAL)[^\r\n]*/', $html, $m)) return $m[0];
    $t = trim((string)preg_replace('/\s+/', ' ', strip_tags($html)));
    return $t === '' ? '(no output: redirect or exit)' : substr($t, 0, 300);
}
/* The page's text: every tag a space, runs of spaces one. */
function ps_text(string $html): string { return (string)preg_replace('/\s+/', ' ', html_entity_decode((string)preg_replace('/<[^>]+>/', ' ', $html), ENT_QUOTES)); }

/* ---------- settings, countries and every PS row as they were, whatever happens below ---------- */
$savedSettings = $db->query("SELECT setting_key, value_json FROM m_settings WHERE setting_key IN ('comp.engine','plan.first_close')")->fetch_all(MYSQLI_ASSOC);
$savedCountries = $db->query("SELECT country_code, enabled, brand_partner_program FROM m_countries WHERE country_code IN ('NG','US')")->fetch_all(MYSQLI_ASSOC);
function ps_cleanup(mysqli $db, string $family): void
{
    try { plan_weeks_discard($db, $family); } catch (Throwable $e) { /* nothing stored */ }
    @$db->query("DELETE i FROM m_order_items i JOIN m_orders o ON o.id=i.order_id WHERE o.ref LIKE 'PS%'");
    foreach (["DELETE FROM m_orders WHERE ref LIKE 'PS%'", "DELETE FROM m_account_credentials WHERE person_ref LIKE 'PSREF-%'", "DELETE FROM m_people WHERE person_ref LIKE 'PSREF-%'",
        "DELETE FROM m_member_profiles WHERE member_id LIKE 'PS-%'", "DELETE FROM m_sponsor_relationships WHERE source_row_id LIKE 'ps-%'",
        "DELETE FROM m_binary_positions WHERE source_row_id LIKE 'ps-%'", "DELETE FROM m_partner_facts WHERE member_id LIKE 'PS-%'",
        "DELETE FROM m_customer_first_orders WHERE order_ref LIKE 'PS%'", "DELETE FROM m_payment_adjustments WHERE order_ref LIKE 'PS%'",
        "DELETE FROM m_rank_status WHERE participant_id LIKE 'PS-%'", "DELETE FROM m_admin_operators WHERE email LIKE '%@plan-screens.test'"] as $sql) @$db->query($sql);
}
function ps_setting(mysqli $db, string $key, $value): void
{
    ps_q($db, 'DELETE FROM m_settings WHERE setting_key='.ps_e($db, $key));
    if ($value !== null) ps_q($db, 'INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('.ps_e($db, $key).','.ps_e($db, json_encode($value)).",'test')");
    settings_all(true);
}
register_shutdown_function(static function () use ($db, $family, $savedSettings, $savedCountries): void {
    ps_cleanup($db, $family);
    @$db->query("DELETE FROM m_settings WHERE setting_key IN ('comp.engine','plan.first_close')");
    foreach ($savedSettings as $s) @$db->query('INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('.ps_e($db, $s['setting_key']).','.ps_e($db, $s['value_json']).",'test')");
    foreach ($savedCountries as $c) @$db->query('UPDATE m_countries SET enabled='.(int)$c['enabled'].',brand_partner_program='.(int)$c['brand_partner_program'].' WHERE country_code='.ps_e($db, $c['country_code']));
});
ps_cleanup($db, $family);
/* Nigeria and the US both run the plan here, so a partner of each country earns and the country limit has something to hide */
ps_q($db, "UPDATE m_countries SET enabled=1, brand_partner_program=1 WHERE country_code IN ('NG','US')");
countries_all(false, true);

/* ---------- the business ---------- */
function ps_partners(mysqli $db, array $partners): void
{
    foreach ($partners as [$id, $e, $par, $side, $at, $country]) {
        $sha = hash('sha256', 'ps'.$id);
        ps_q($db, 'INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,commission_eligible,source_record_sha256,created_at) VALUES ('
            .ps_e($db, 'PSREF-'.$id).",'distributor',".ps_e($db, $id).','.ps_e($db, strtolower($id).'@screens.test').','.ps_e($db, hash('sha256', strtolower($id).'@screens.test')).",'Screens','active',1,'{$sha}',".ps_e($db, $at).')');
        ps_q($db, 'INSERT INTO m_member_profiles (member_id,country_code) VALUES ('.ps_e($db, $id).','.ps_e($db, $country).')');
        if ($e !== null) ps_q($db, 'INSERT INTO m_sponsor_relationships (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status) VALUES ('.ps_e($db, $id).','.ps_e($db, $e).','.ps_e($db, 'ps-s-'.$id).",'{$sha}','active')");
        if ($par !== null) ps_q($db, 'INSERT INTO m_binary_positions (member_id,parent_id,leg,source_row_id,source_record_sha256,position_status) VALUES ('.ps_e($db, $id).','.ps_e($db, $par).','.ps_e($db, $side === 'left' ? 'L' : 'R').','.ps_e($db, 'ps-b-'.$id).",'{$sha}','active')");
    }
}
/* orders: [[ref, user_id, email, paid_at, is_pack, points, net, sponsor], ...] */
function ps_orders(mysqli $db, array $orders): void
{
    foreach ($orders as [$ref, $user, $email, $paid, $pack, $pts, $net, $sponsor]) {
        ps_q($db, 'INSERT INTO m_orders (ref,user_id,email,compensation_sponsor_id,subtotal,commissionable_subtotal,total,currency,sales_rate,country_code,payment_status,status,paid_at,created_at) VALUES ('
            .ps_e($db, $ref).','.ps_e($db, $user).','.ps_e($db, $email).','.ps_e($db, $sponsor).",{$net},{$net},{$net},'USD','1','NG','captured','paid',".ps_e($db, $paid).','.ps_e($db, $paid).')');
        $id = (int)$db->insert_id;
        ps_q($db, "INSERT INTO m_order_items (order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_pack) VALUES ({$id},9,'Screens line',1,{$net},{$pts},{$pts},{$net},".($pack ? 1 : 0).')');
    }
}
$F = '2427-01-04 22:00:00';   // week 1 is 28 Dec 22:00 to 4 Jan 22:00 (UTC)
$close = static fn (int $wk): string => plan_engine_utc(plan_engine_ts($F) + ($wk - 1) * 7 * 86400);
$at = static fn (int $wk, string $time): string => plan_engine_utc(plan_engine_ts($close($wk)) - 7 * 86400 + (int)strtotime('1970-01-01 '.$time.' UTC'));
/* A on top; G on A's left (Nigeria), H on A's right (the US). Four Premiums down each side of G and H in week 1, the left's
   first enrolled by them and the rest by A; in week 3 G's and H's own enrollee R5 buys a Starter (12.5 binary points). */
$pp = [['PS-A', null, null, null, '2426-12-01 08:00:00', 'NG'], ['PS-G', 'PS-A', 'PS-A', 'left', '2426-12-01 09:00:00', 'NG'], ['PS-H', 'PS-A', 'PS-A', 'right', '2426-12-01 09:00:00', 'US']];
$oo = [['PS-A1', 'PS-A', 'ps-a@screens.test', $at(1, '09:00:00'), true, '100', '120.00', '']];
foreach (['G', 'H'] as $k => $x) {
    $top = 'PS-'.$x;
    $oo[] = ["PS-{$x}1", $top, strtolower($top).'@screens.test', $at(1, sprintf('%02d:00:00', 10 + $k)), true, '100', '120.00', ''];
    foreach (['L', 'R'] as $side) {
        for ($n = 1; $n <= 4; $n++) {
            $id = "PS-{$x}{$side}{$n}";
            $pp[] = [$id, $side === 'L' && $n === 1 ? $top : 'PS-A', $n === 1 ? $top : "PS-{$x}{$side}".($n - 1), $n === 1 ? ($side === 'L' ? 'left' : 'right') : 'left', '2426-12-01 10:00:00', $x === 'H' ? 'US' : 'NG'];
            $oo[] = ["PS-{$x}{$side}{$n}", $id, strtolower($id).'@screens.test', $at(1, sprintf('%02d:%02d:00', 12 + $k, $n * 5 + ($side === 'R' ? 30 : 0))), true, '150', '180.00', ''];
        }
    }
    $pp[] = ["PS-{$x}R5", $top, "PS-{$x}R4", 'left', '2426-12-01 10:00:00', $x === 'H' ? 'US' : 'NG'];
    $oo[] = ["PS-{$x}R5", "PS-{$x}R5", strtolower("ps-{$x}r5").'@screens.test', $at(3, sprintf('%02d:00:00', 10 + $k)), true, '25', '30.00', ''];
}
/* a customer of G: a first bottle in week 2 (half its points are G's own: 12.5), a repeat in week 4 (customer bonus) */
$oo[] = ['PS-CUST1', '', 'ps-cust1@screens.test', $at(2, '10:00:00'), false, '25', '36.00', 'PS-G'];
$oo[] = ['PS-CUST2', '', 'ps-cust1@screens.test', $at(4, '10:00:00'), false, '25', '36.00', 'PS-G'];
ps_partners($db, $pp);
ps_orders($db, $oo);
/* HR4's Premium (week 1) refunded in full in week 2: week 1 is worked out again at the week 2 run, with corrections */
ps_q($db, "INSERT INTO m_payment_adjustments (order_ref,provider,provider_event_id,provider_adjustment_id,kind,amount,currency,created_at) VALUES ('PS-HR4','test','ps-r1','ps-r1','refund_full',180.00,'USD','".$at(2, '09:00:00')."')");
partner_facts_refresh($db);
ps_setting($db, 'comp.engine', 'shadow');
ps_setting($db, 'plan.first_close', $F);
$runs = [];
for ($wk = 1; $wk <= 4; $wk++) $runs[$wk] = plan_weeks_run($db, plan_engine_utc(plan_engine_ts($close($wk)) + 60));

$current = plan_weeks_current($db, $family);
$rows = []; $sums = [];
foreach ($current as $i => $c) { $rows[$i + 1] = plan_weeks_row($db, (int)$c['id']); $sums[$i + 1] = json_decode((string)$rows[$i + 1]['summary_json'], true); }
$fixCount = (int)ps_one($db, "SELECT COUNT(*) FROM m_plan_corrections WHERE participant_id='PS-A' AND for_close=".ps_e($db, $close(1)));
ps_ok('fixture: four weeks run; week 1 worked out again after the refund (revision 2, corrections for A); week 3 capped and the others not',
    !array_filter($runs, static fn ($r) => $r['status'] !== 'ok') && count($current) === 4 && (int)$current[0]['revision'] === 2 && $fixCount > 0
    && !empty($sums[3]['cut']) && empty($sums[1]['cut']) && empty($sums[2]['cut']) && empty($sums[4]['cut']),
    json_encode([array_column($runs, 'line'), count($current), $fixCount, array_map(static fn ($s) => $s['cut'] ?? null, $sums)]));

/* ---------- 1 to 3: the screens' figures against the stored lines and the step 6 export ---------- */
$built = plan_export_build($db);
$code = $built['map']['partners'];
$exp = json_decode(json_encode($built['export']['weeks']), true);
/* every revision of every close: [row, export lines] */
$revs = [];
foreach ($current as $i => $c) {
    $revs[] = [$rows[$i + 1], $exp[$i]['lines']];
    foreach ($exp[$i]['earlier'] as $e) {
        $old = plan_loader_rows($db, 'SELECT * FROM m_plan_weeks WHERE plan_family=? AND close_at=? AND revision=?', 'ssi', [$family, (string)$c['close_at'], (int)$e['revision']])[0];
        $revs[] = [$old, $e['lines']];
    }
}
$lineBad = []; $sentenceBad = []; $weekBad = []; $checked = 0; $capped = 0; $starred = 0;
foreach ($revs as [$row, $expLines]) {
    $lines = plan_weeks_lines($db, (int)$row['id']);
    $summary = json_decode((string)$row['summary_json'], true);
    $input = plan_weeks_unpack((string)$row['input_gz']);
    $n = null;
    if (!empty($summary['cut'])) { [$room, $cut] = array_map('intval', explode('/', (string)$summary['factor'])); $n = intdiv(100 * $room, $cut); }
    $byWho = [];
    foreach ($lines as $l) $byWho[$l[0]][] = $l;
    foreach ($byWho as $who => $mine) {
        $who = (string)$who;
        $checked++;
        $st = $screens ? plan_screens_statement($mine, $summary, $input, $rules) : ['lines' => [], 'earned' => -1, 'paid' => -1, 'sentence' => ''];
        $theirs = array_values(array_map(static fn ($l) => [$l[1], $l[2], $l[3]], array_filter($expLines, static fn ($l) => $l[0] === ($code[$who] ?? '?'))));
        $db3 = array_map(static fn ($l) => [$l[1], $l[2], $l[3]], $mine);
        $scr = array_map(static fn ($l) => [$l['way'], $l['paid'], $l['before']], $st['lines']);
        $cuts = array_map(static fn ($l) => $l['cut'], $st['lines']);
        if ($scr !== $db3 || $db3 !== $theirs || $cuts !== array_map(static fn ($l) => $l[3] - $l[2], $mine)) $lineBad[] = $row['close_at'].' r'.$row['revision'].' '.$who.' '.json_encode([$scr, $db3, $theirs]);
        $earned = array_sum(array_column($mine, 3)); $paid = array_sum(array_column($mine, 2));
        $hasCuttable = (bool)array_filter($mine, static fn ($l) => !in_array($l[1], $rules['never_cut'], true));
        $want = 'Earned '.ps_money($earned).'. '.($n !== null && $hasCuttable ? 'The weekly cap was reached: lines marked * were paid at '.$n.' cents on the dollar. ' : '').'Paid '.ps_money($paid).'.';
        if ($st['sentence'] !== $want || $st['earned'] !== $earned || $st['paid'] !== $paid) $sentenceBad[] = $who.' '.$st['sentence'].' / '.$want;
        if ($n !== null && $hasCuttable) {
            $capped++;
            foreach ($st['lines'] as $k => $l) {
                if (!$l['star']) continue;
                $starred++;
                if ($l['paid'] !== intdiv($l['before'] * $room, $cut)) $sentenceBad[] = $who.' a starred line is not paid at the week\'s cut';
            }
        }
    }
    if ($screens) {
        $wk = plan_screens_week($row, $lines, $rules);
        $sum = (int)ps_one($db, 'SELECT COALESCE(SUM(cents),0) FROM m_plan_week_lines WHERE week_id='.(int)$row['id']);
        if ($wk['lines_paid'] !== (int)$row['paid_cents'] || $wk['lines_paid'] !== $sum || array_sum(array_column($wk['ways'], 'paid')) !== $sum
            || array_sum(array_column($wk['partners'], 'paid')) !== $sum || $wk['cents_on_dollar'] !== $n || $wk['sales_cents'] * 100 !== (int)$summary['sales_hundredth_cents']) $weekBad[] = $row['close_at'].' r'.$row['revision'];
    } else {
        $weekBad[] = 'plan_screens.php is missing';
    }
}
ps_ok("1. every statement line (paid, before the cut, the cut) equals m_plan_week_lines and the step 6 export, for every partner and every revision ({$checked} statements)",
    $screens && $checked >= 8 && !$lineBad && $built['problems'] === [], json_encode([array_slice($lineBad, 0, 2), $built['problems']]));
ps_ok("2. the week sentence: earned and paid to the cent, and the cap only in the capped week, at floor(100 x room / cuttable) cents on the dollar ({$capped} capped statements, {$starred} starred lines)",
    $screens && !$sentenceBad && $capped >= 2 && $starred >= 2, json_encode(array_slice($sentenceBad, 0, 3)));
ps_ok('3. each week\'s totals (per way, per partner, in all) equal m_plan_weeks.paid_cents and the sum of its lines', $screens && !$weekBad, json_encode(array_slice($weekBad, 0, 3)));

/* the figures at the close, from the week worked out again: 12.5 stays 12.5 */
$fig = null; $againAll = $screens;
if ($screens) {
    foreach ($rows as $k => $r) {
        $again = plan_screens_again(plan_screens_load_state_before($db, $r, $family), plan_weeks_unpack((string)$r['input_gz']), $rules, plan_weeks_lines($db, (int)$r['id']), (string)$r['state_sha256']);
        if ($again === null) { $againAll = false; continue; }
        if ($k === 3) $fig = plan_screens_close_figures($again, 'PS-G', $rules, $F);
    }
}
ps_ok('3b. every standing week worked out again gives back its stored lines and state; G at the week 3 close: 112.5 own points (a customer bottle adds 12.5), binary at 10%, 300 used a side, 12.5 left on the right',
    $againAll && $fig !== null && $fig['own'] === 112500 && plan_engine_points_text($fig['own']) === '112.5' && $fig['rate'] === 10 && $fig['used'] === 300000
    && $fig['right'] === 12500 && plan_engine_points_text($fig['right']) === '12.5' && $fig['left'] === 0 && !$fig['cleared'], json_encode($fig));
$wrong = $screens ? plan_screens_again(plan_screens_load_state_before($db, $rows[2], $family), plan_weeks_unpack((string)$rows[3]['input_gz']), $rules, plan_weeks_lines($db, (int)$rows[3]['id']), (string)$rows[3]['state_sha256']) : 'x';
ps_ok('3c. figures worked out from a state the week did not stand on are not shown', $screens && $wrong === null);
$cards = $screens ? plan_screens_cards(plan_weeks_unpack((string)$rows[4]['state_gz']), 'PS-G', $rules, $F, ['before' => 0, 'paid' => 0, 'weeks' => 0]) : [];
$cb = $screens ? array_values(array_filter(plan_screens_statement(array_values(array_filter(plan_weeks_lines($db, (int)$rows[4]['id']), static fn ($l) => $l[0] === 'PS-G')),
    $sums[4], plan_weeks_unpack((string)$rows[4]['input_gz']), $rules)['lines'], static fn ($l) => $l['way'] === 'CustBonus')) : [];
ps_ok('3d. G\'s cards from the week 4 state: 125 own points at 10%, 12.5 unpaid on the right (25 full of the 250); week 4 pays the customer bonus on 25 repeat points ($1.25 at 5%) and, as January\'s last close, starts the month again (0 points, any points for 5%)',
    $screens && $cards['points']['own'] === 125000 && $cards['points']['rate'] === 10 && $cards['unpaid']['right'] === ['pay' => 12500, 'full' => 25000]
    && !empty($sums[4]['month_end']) && $cards['customers']['points'] === 0 && $cards['customers']['next'] === ['from' => 0, 'rate' => 5]
    && count($cb) === 1 && $cb[0]['points'] === '25' && $cb[0]['rate'] === '5%' && $cb[0]['paid'] === 125 && $cb[0]['label'] === 'Customer bonus, repeat customers this month'
    && array_column($cards['points']['marks'], 1) === [4, 6, 10], json_encode([$cards, $cb]));

/* other partners' IDs: hidden when the operator may not see them; a binary line held to the rank's weekly maximum says so;
   figures read from the rules are left out of a week worked out with other rules; the Lifestyle rank comes from the rules */
$aLines = array_values(array_filter(plan_weeks_lines($db, (int)$rows[1]['id']), static fn ($l) => $l[0] === 'PS-A'));
$aLines[] = ['PS-A', 'Match', 100, 100, 'PS-HX gen 1'];
$hidden = $screens ? plan_screens_statement($aLines, $sums[1], plan_weeks_unpack((string)$rows[1]['input_gz']), $rules, static fn (string $id): bool => !str_starts_with($id, 'PS-H')) : ['lines' => []];
$open = $screens ? plan_screens_statement($aLines, $sums[1], plan_weeks_unpack((string)$rows[1]['input_gz']), $rules) : ['lines' => []];
$fromH = static fn (array $st): array => array_values(array_filter(array_column($st['lines'], 'from'), static fn ($f) => str_contains($f, 'PS-H')));
ps_ok('3e. a country-limited operator does not see another country\'s partner in the From column (Fast Start buyers, the Match partner); others do',
    $screens && !$fromH($hidden) && count($fromH($open)) >= 2 && in_array('PS-HX', array_column($open['lines'], 'from'), true)
    && in_array('PS-GL1, order PS-GL1', array_column($hidden['lines'], 'from'), true), json_encode([$fromH($hidden), array_column($open['lines'], 'from')]));
$bin = $screens ? plan_screens_statement([['PS-X', 'Binary', 100, 100, '10% of 300'], ['PS-X', 'Binary', 3000, 3000, '10% of 300'], ['PS-X', 'Binary', 125, 125, '10% of 12.5']], [], [], $rules)['lines'] : [];
ps_ok('3f. a binary line paid under its points x rate (the rank\'s weekly maximum) says so; a full one does not',
    $screens && $bin[0]['label'] === 'Team binary, weekly maximum' && $bin[1]['label'] === 'Team binary' && $bin[2]['label'] === 'Team binary', json_encode(array_column($bin, 'label')));
$other = $rows[3]; $other['rules_fingerprint'] = 'other-rules';
$wkSame = $screens ? plan_screens_week($rows[3], [], $rules) : []; $wkOther = $screens ? plan_screens_week($other, [], $rules) : [];
$fsOther = $screens ? array_column(plan_screens_statement($aLines, $sums[1], plan_weeks_unpack((string)$rows[1]['input_gz']), $rules, null, false)['lines'], 'rate', 'way') : [];
$rules2 = $rules; unset($rules2['lifestyle'][3]);
$ls2 = $screens ? plan_screens_cards(plan_weeks_unpack((string)$rows[4]['state_gz']), 'PS-G', $rules2, $F, ['before' => 0, 'paid' => 0, 'weeks' => 0])['lifestyle'] : [];
ps_ok('3g. a week worked out with other rules shows no cap and no rates read from the rules; the Lifestyle card\'s lowest rank is read from the rules',
    $screens && $wkSame['cap_micro'] === (int)$sums[3]['sales_hundredth_cents'] * 45 && $wkOther['cap_micro'] === null && $wkOther['cap_percent'] === null
    && ($fsOther['FS'] ?? 'x') === '' && ($ls2['from'] ?? 0) === 4 && $cards['lifestyle']['from'] === 3, json_encode([$wkOther['cap_micro'] ?? 'x', $fsOther, $ls2['from'] ?? null]));

/* ---------- 4. the pages ---------- */
$ops = [];
foreach (['admin' => ['admin', ''], 'ng' => ['finance', 'NG'], 'us' => ['finance', 'US'], 'support' => ['support', ''], 'viewer' => ['viewer', '']] as $k => [$role, $scope]) {
    $id = 'ps-op-'.$k; $email = 'ps-'.$k.'@plan-screens.test';
    $st = $db->prepare("INSERT INTO m_admin_operators (operator_id,email,password_hash,role,warehouse_scope,status,mfa_secret_encrypted,session_version,invited_by,country_scope) VALUES (?,?,'set',?,'','active','',1,'test-plan-screens',?)");
    $st->bind_param('ssss', $id, $email, $role, $scope); $st->execute();
    $ops[$k] = ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $id, 'm_admin_role' => $role,
        'm_admin_email' => $email, 'm_admin_session_version' => 1, 'm_admin_mfa' => true];
}
$page = static fn (array $get, string $who) => ps_page('m/admin/plan-weeks.php', $get, $ops[$who]);
$n3 = intdiv(100 * (int)explode('/', (string)$sums[3]['factor'])[0], (int)explode('/', (string)$sums[3]['factor'])[1]);
$o = $page([], 'admin');
ps_ok('4a. the list: every standing week in Lagos time, its paid total, the cap reached only in week 3 at its cents on the dollar, and the page in the menu',
    ps_clean($o) && substr_count($o, 'plan-weeks.php?week=') === 4 && str_contains($o, 'Mon 4 Jan 2427, 11 pm') && substr_count($o, 'Reached: paid at') === 1
    && str_contains($o, 'Reached: paid at '.$n3.' cents on the dollar') && str_contains($o, ps_money((int)$rows[1]['paid_cents'])) && str_contains($o, '>Reward Plan weeks</a>'), ps_snip($o));
$o = $page(['week' => (int)$rows[3]['id']], 'admin');
ps_ok('4b. the capped week\'s page: its paid total from m_plan_weeks, the sales, the cap and its cents on the dollar, and each partner with a statement link',
    ps_clean($o) && str_contains($o, 'data-q="week-paid">'.ps_money((int)$rows[3]['paid_cents']).'<') && str_contains($o, 'data-q="lines-paid">'.ps_money((int)$rows[3]['paid_cents']).'<')
    && str_contains($o, ps_money(intdiv((int)$sums[3]['sales_hundredth_cents'], 100))) && str_contains($o, $n3.' cents on the dollar') && str_contains($o, 'member=PS-G'), ps_snip($o));
$o = $page(['week' => (int)$rows[1]['id']], 'admin');
$old = (int)ps_one($db, "SELECT id FROM m_plan_weeks WHERE close_at=".ps_e($db, $close(1))." AND revision=1");
$oldPage = $page(['week' => $old], 'admin');
ps_ok('4c. week 1 links to its earlier revision, which opens read-only with its own total', ps_clean($o) && str_contains($o, 'Revisions of this close') && str_contains($o, 'week='.$old)
    && ps_clean($oldPage) && str_contains($oldPage, 'revision 1 (replaced)') && str_contains($oldPage, ps_money((int)ps_one($db, "SELECT paid_cents FROM m_plan_weeks WHERE id={$old}"))) && substr_count($oldPage, '<form') === 1, ps_snip($o.$oldPage));
$o = $page(['week' => (int)$rows[3]['id'], 'member' => 'PS-G'], 'admin');
$gLines = plan_weeks_lines($db, (int)$rows[3]['id']);
$gLines = array_values(array_filter($gLines, static fn ($l) => $l[0] === 'PS-G'));
$gEarned = array_sum(array_column($gLines, 3)); $gPaid = array_sum(array_column($gLines, 2));
$t = ps_text($o);
ps_ok('4d. G\'s statement for the capped week: the sentence, each line with its mark, the shadow note, 112.5 own points and 12.5 carry, and the cards preview',
    ps_clean($o) && str_contains($t, 'Earned '.ps_money($gEarned).'. The weekly cap was reached: lines marked * were paid at '.$n3.' cents on the dollar. Paid '.ps_money($gPaid).'.')
    && substr_count($o, 'data-q="line"') === count($gLines) && str_contains($t, 'Team binary *') && str_contains($t, 'Shadow week. Nothing is paid from it.')
    && str_contains($t, 'Own points in the 28 days 112.5') && str_contains($t, 'right 12.5') && str_contains($t, 'Preview from shadow weeks. Partners do not see this yet.')
    && substr_count($o, '<form') === 1 && !str_contains($o, '@screens.test') && !str_contains($o, '(s)'), ps_snip($o));
$o = $page(['week' => (int)$rows[1]['id'], 'member' => 'PS-G'], 'admin');
ps_ok('4e. G\'s statement for week 1 (not capped) says nothing about the cap', ps_clean($o) && !str_contains($o, 'weekly cap') && !str_contains($o, ' *<') && str_contains(ps_text($o), 'Earned '), ps_snip($o));
$o = $page(['week' => (int)$rows[1]['id'], 'member' => 'PS-A'], 'admin');
$aFix = (int)ps_one($db, "SELECT cents FROM m_plan_corrections WHERE participant_id='PS-A' AND way='FS' AND for_close=".ps_e($db, $close(1)));
ps_ok('4f. A\'s statement for week 1 lists the corrections the refund made: Fast Start taken back', ps_clean($o) && $aFix === -3000 && str_contains($o, 'data-q="correction"')
    && str_contains(ps_text($o), 'Fast Start Taken back -$30.00'), ps_snip($o));
$o = $page(['member' => 'PS-G'], 'admin');
ps_ok('4g. from the member page link (no week given) the statement opens on the latest week', ps_clean($o) && str_contains(ps_text($o), 'week closing Mon 25 Jan 2427, 11 pm'), ps_snip($o));
$o = ps_page('m/admin/member.php', ['id' => 'PS-G'], $ops['admin']);
$o2 = ps_page('m/admin/member.php', ['id' => 'PS-G'], $ops['support']);
ps_ok('4h. the admin member page links to the partner\'s Reward Plan weeks; not for a role without the page (support)', ps_clean($o) && str_contains($o, '/m/admin/plan-weeks.php?member=PS-G')
    && ps_clean($o2) && str_contains($o2, 'PS-G') && !str_contains($o2, 'plan-weeks.php'), ps_snip($o).' / '.ps_snip($o2));
$o = $page([], 'viewer');
ps_ok('4h2. the viewer role opens the list', ps_clean($o) && substr_count($o, 'plan-weeks.php?week=') === 4, ps_snip($o));
$o = $page(['member' => 'PS-NOPE'], 'admin');
$o2 = $page(['member' => ['x'], 'week' => ['y']], 'admin');
ps_ok('4h3. a member ID that is no one is not found (no zeros for a made-up partner); a list in the query string is ignored without a warning',
    str_contains($o, 'Brand Partner not found.') && !str_contains($o, 'Own points') && ps_clean($o2) && substr_count($o2, 'plan-weeks.php?week=') === 4, ps_snip($o).' / '.ps_snip($o2));
$o = ps_page('m/admin/plan-weeks.php', [], []);
$o2 = ps_page('m/admin/plan-weeks.php', ['week' => (int)$rows[3]['id'], 'member' => 'PS-G'], $ops['support']);
ps_ok('4i. a session with no admin login and a role without the page are refused', !str_contains($o, 'Reward Plan') && !str_contains($o, '$') && str_contains($o2, 'does not permit this admin route') && !str_contains($o2, 'Earned'), ps_snip($o).' / '.ps_snip($o2));
$ng = $page(['week' => (int)$rows[3]['id']], 'ng');
$us = $page(['week' => (int)$rows[3]['id']], 'us');
$ngH = $page(['week' => (int)$rows[3]['id'], 'member' => 'PS-H'], 'ng');
$usG = $page(['member' => 'PS-G'], 'us');
ps_ok('4j. a country-limited operator sees only their countries\' partners: NG sees G and not H, the US sees H and not G; the other country\'s statement is not found; no week-wide totals',
    ps_clean($ng) && ps_clean($us) && str_contains($ng, 'member=PS-G') && !str_contains($ng, 'PS-H') && str_contains($us, 'member=PS-H') && !str_contains($us, 'PS-G')
    && str_contains($ngH, 'Brand Partner not found.') && !str_contains($ngH, 'Earned') && str_contains($usG, 'Brand Partner not found.') && !str_contains($ng, 'data-q="week-paid"'), ps_snip($ng).' / '.ps_snip($ngH));
$ngA = $page(['week' => (int)$rows[1]['id'], 'member' => 'PS-A'], 'ng');
ps_ok('4j2. the NG operator\'s statement of A (in Nigeria) names no partner of the US, not even as who bought an order', ps_clean($ngA) && str_contains($ngA, 'data-q="line"') && str_contains($ngA, 'PS-GL1, order PS-GL1') && !str_contains($ngA, 'PS-H'), ps_snip($ngA));
/* the list for each country: partners paid and the paid total of that country's partners only, and no week-wide cap */
$listBad = [];
foreach (['ng' => 'NG', 'us' => 'US'] as $who => $cc) {
    $o = $page([], $who);
    preg_match_all('/data-q="list-paid">([^<]*)</', $o, $paidM); preg_match_all('/data-q="list-partners">([^<]*)</', $o, $partM);
    $wantPaid = []; $wantPart = [];
    foreach (array_reverse($current) as $c) {
        $q = 'FROM m_plan_week_lines l JOIN m_member_profiles p ON p.member_id=l.participant_id WHERE l.week_id='.(int)$c['id'].' AND p.country_code='.ps_e($db, $cc);
        $wantPaid[] = ps_money((int)ps_one($db, 'SELECT COALESCE(SUM(l.cents),0) '.$q));
        $wantPart[] = (string)(int)ps_one($db, 'SELECT COUNT(DISTINCT l.participant_id) '.$q.' AND l.cents>0');
    }
    if (!ps_clean($o) || $paidM[1] !== $wantPaid || $partM[1] !== $wantPart || str_contains($o, 'cents on the dollar') || str_contains($o, 'Weekly cap')) $listBad[] = $who.' '.json_encode([$paidM[1], $wantPaid, $partM[1], $wantPart]).' '.ps_snip($o);
}
$all = $page([], 'admin');
preg_match_all('/data-q="list-paid">([^<]*)</', $all, $paidAll);
ps_ok('4j3. the list for a country-limited operator: partners paid and paid cover their country only, and the week-wide cap is not shown',
    !$listBad && $paidAll[1] === array_map(static fn ($c) => ps_money((int)$c['paid_cents']), array_reverse($current)), json_encode($listBad));
/* a week worked out with other rules: no cap, no figures at the close, no cards */
ps_q($db, "UPDATE m_plan_weeks SET rules_fingerprint='".str_repeat('0', 64)."' WHERE id IN (".(int)$rows[3]['id'].','.(int)$rows[4]['id'].')');
$o = $page(['week' => (int)$rows[3]['id']], 'admin');
$o2 = $page(['week' => (int)$rows[3]['id'], 'member' => 'PS-G'], 'admin');
foreach ([3, 4] as $k) ps_q($db, 'UPDATE m_plan_weeks SET rules_fingerprint='.ps_e($db, (string)$rows[$k]['rules_fingerprint']).' WHERE id='.(int)$rows[$k]['id']);
ps_ok('4m. a week worked out with other rules shows no cap; its statement says the figures at the close cannot be checked and leaves out the cards',
    ps_clean($o) && str_contains($o, 'This week was worked out with earlier rules.') && !str_contains($o, 'Weekly cap (') && ps_clean($o2)
    && str_contains($o2, 'The figures at the close cannot be checked for this revision, so they are not shown.') && !str_contains($o2, 'data-q="close-figures"')
    && str_contains($o2, 'cards preview is not shown') && !str_contains($o2, 'data-q="cards"'), ps_snip($o).' / '.ps_snip($o2));
/* the partner pages: G signed in to the Business Center */
$st = $db->prepare("INSERT INTO m_account_credentials (person_ref,password_hash,status,email_verified_at,password_changed_at) VALUES ('PSREF-PS-G',?,'active',NOW(),DATE_SUB(NOW(),INTERVAL 1 DAY))");
$hash = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT); $st->bind_param('s', $hash); $st->execute();
$asG = ['m_person_ref' => 'PSREF-PS-G', 'm_distributor_id' => 'PS-G', 'm_business_login_at' => time(), 'm_last_seen' => time()];
$plain = true; $pages = [];
foreach (['m/business-statements.php' => 'Weekly statements', 'm/business-account.php' => 'Change password'] as $p => $mark) {
    $o = ps_page($p, [], $asG);
    $pages[] = ps_snip($o);
    if (!ps_clean($o) || !str_contains($o, $mark) || preg_match('/Reward Plan|Shadow week|shadow weeks|cents on the dollar|plan-weeks/i', $o)) $plain = false;
}
ps_ok('4k. the partner pages render as before for a partner who has shadow weeks: no plan text, no link to the admin screens', $plain, implode(' / ', $pages));
/* no weeks: one line with the first close in Lagos time */
plan_weeks_discard($db, $family);
$o = $page([], 'admin');
ps_ok('4l. with no weeks stored, the list says when the first close is, in Lagos time, and that weeks appear after it',
    ps_clean($o) && str_contains($o, 'The first close is Mon 4 Jan 2427, 11 pm Lagos time. Weeks appear here after it.'), ps_snip($o));

echo "\n{$passes} passed, {$failures} failed\n";
exit($failures ? 1 : 0);
