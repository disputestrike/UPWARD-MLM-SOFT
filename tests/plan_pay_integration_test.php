<?php
declare(strict_types=1);
/*
 * Reward Plan Friday pay as a dry run, through the database (build step 8: m/inc/plan_pay.php, migration 20261219_102,
 * job 49.5). Weeks are stored with the real plan_weeks_store() for a test plan family (pp-test-v5), with small handmade
 * lines; partners, people, partner facts and bank accounts are written straight into the shop's tables; the job runs as
 * the scheduler runs it, at chosen times.
 *
 * Closes F1..F7 are Mondays 7 Dec 2426 to 18 Jan 2427, 22:00 UTC (400 years on: the calendar repeats, so Friday 25 Dec 2426
 * is a holiday and Friday 1 Jan 2427 too, and no order another test writes falls in them). The test pays partners in its
 * own program country XQ (naira, 1000 per $1), so no rate history another test leaves can change the rate it sees.
 *
 * Everything it writes carries the prefix PP (pp-test-v5, PP-, PPREF-, XQ, pp-op-) and is removed at the end, also when it
 * stops early; the settings it touches are put back.
 */
putenv('APP_ENV=test'); putenv('APP_SECRET=plan-pay-test-secret-at-least-32-characters'); putenv('APP_URL=https://upward.test');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test'; $_SERVER['REQUEST_URI'] = '/';
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/plan_pay.php';
require_once __DIR__.'/../m/inc/cron_runner.php';
require_once __DIR__.'/../m/inc/pricing.php';
require_once __DIR__.'/../m/inc/notify.php';

$failures = 0; $passes = 0;
function pp_ok(string $label, bool $ok, string $detail = ''): void { global $failures, $passes; echo ($ok ? 'PASS - ' : 'FAIL - ').$label.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; $ok ? $passes++ : $failures++; }
function pp_q(mysqli $db, string $sql): void { if (!$db->query($sql)) { fwrite(STDERR, 'FAIL - fixture: '.$db->error.' :: '.substr($sql, 0, 240)."\n"); exit(1); } }
function pp_one(mysqli $db, string $sql) { $r = $db->query($sql); $row = $r ? $r->fetch_row() : null; return $row ? $row[0] : null; }
function pp_e(mysqli $db, ?string $v): string { return $v === null ? 'NULL' : "'".$db->real_escape_string($v)."'"; }
$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }

const PP_FAMILY = 'pp-test-v5';
const PP_OPS = ['pp-op-1', 'pp-op-2', 'pp-op-3'];
$rules = plan_engine_rules_default();
$rules['plan_family'] = PP_FAMILY;
[$F1, $F2, $F3, $F4, $F5, $F6, $F7] = ['2426-12-07 22:00:00', '2426-12-14 22:00:00', '2426-12-21 22:00:00', '2426-12-28 22:00:00', '2427-01-04 22:00:00', '2427-01-11 22:00:00', '2427-01-18 22:00:00'];
$at = static fn (string $close, int $hours): string => plan_engine_utc(plan_engine_ts($close) + $hours * 3600);

/* ---------- the migration ---------- */
if (!function_exists('migration_exec')) {
    function migration_exec(mysqli $db, string $sql): void { if (!$db->query($sql)) throw new RuntimeException('Migration statement failed: '.$db->error); }
}
$migration = require __DIR__.'/../database/migrations/20261219_102_plan_pay.php';
$again = '';
try { $migration['up']($db); $shape = json_encode([$db->query('SHOW COLUMNS FROM m_plan_pay_batches')->fetch_all(), $db->query('SHOW COLUMNS FROM m_plan_pay_lines')->fetch_all()]); $migration['up']($db); } catch (Throwable $e) { $again = $e->getMessage(); }
pp_ok('migration 102 makes the two tables and is safe to run again', plan_pay_ready($db) && $again === ''
    && $shape === json_encode([$db->query('SHOW COLUMNS FROM m_plan_pay_batches')->fetch_all(), $db->query('SHOW COLUMNS FROM m_plan_pay_lines')->fetch_all()]), $again);
$uniq = [];
foreach ($db->query('SHOW INDEX FROM m_plan_pay_batches WHERE Non_unique=0')->fetch_all(MYSQLI_ASSOC) as $ix) $uniq[$ix['Key_name']][(int)$ix['Seq_in_index']] = $ix['Column_name'];
pp_ok('one batch per family, Friday and mode', ($uniq['uq_plan_pay_close'] ?? []) === [1 => 'plan_family', 2 => 'pay_close', 3 => 'mode'], json_encode($uniq));

/* ---------- what is there before, and the clean-up whatever happens ---------- */
$watch = ['m_compensation_payout_requests', 'm_compensation_ledger', 'm_compensation_balances', 'm_email_queue'];
$countWatched = static function () use ($db, $watch): array {
    $out = [];
    foreach ($watch as $t) $out[$t] = (int)pp_one($db, "SELECT COUNT(*) FROM {$t}");
    $out['other weeks'] = (int)pp_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE plan_family<>'".PP_FAMILY."'");
    $out['other batches'] = (int)pp_one($db, "SELECT COUNT(*) FROM m_plan_pay_batches WHERE plan_family<>'".PP_FAMILY."'");
    return $out;
};
$settingKeys = ['comp.engine', 'plan.first_close', 'plan.pay_min_cents', 'plan.pay_holidays', 'plan.pay_tax_pct.xq', 'pricing.pending_commission.xq'];
$savedSettings = $db->query("SELECT setting_key, value_json FROM m_settings WHERE setting_key IN ('".implode("','", $settingKeys)."')")->fetch_all(MYSQLI_ASSOC);
$savedUs = $db->query("SELECT enabled, brand_partner_program FROM m_countries WHERE country_code='US'")->fetch_assoc();
function pp_clean(mysqli $db): void
{
    $f = "'".PP_FAMILY."'";
    foreach (["DELETE l FROM m_plan_pay_lines l JOIN m_plan_pay_batches b ON b.id=l.batch_id WHERE b.plan_family={$f}", "DELETE FROM m_plan_pay_batches WHERE plan_family={$f}",
        "DELETE l FROM m_plan_week_lines l JOIN m_plan_weeks w ON w.id=l.week_id WHERE w.plan_family={$f}", "DELETE FROM m_plan_corrections WHERE plan_family={$f}",
        "DELETE FROM m_plan_weeks WHERE plan_family={$f}", "DELETE FROM m_payout_profiles WHERE person_ref LIKE 'PPREF-%'", "DELETE FROM m_partner_facts WHERE member_id LIKE 'PP-%'",
        "DELETE FROM m_people WHERE person_ref LIKE 'PPREF-%'", "DELETE FROM m_country_rate_history WHERE country_code='XQ'", "DELETE FROM m_countries WHERE country_code='XQ'",
        "DELETE FROM m_settings_audit WHERE changed_by IN ('".implode("','", PP_OPS)."','".PLAN_PAY_SYSTEM."') OR setting_key LIKE 'plan\\_pay.batch.%'"] as $sql) @$db->query($sql);
}
/* the admin page shows the real plan family: the page section writes it only into a database that holds none of it, and
   removes exactly that */
function pp_clean_real(mysqli $db): void
{
    if (empty($GLOBALS['ppRealOwned'])) return;
    $f = "'".PLAN_ENGINE_FAMILY."'";
    foreach (["DELETE l FROM m_plan_pay_lines l JOIN m_plan_pay_batches b ON b.id=l.batch_id WHERE b.plan_family={$f}", "DELETE FROM m_plan_pay_batches WHERE plan_family={$f}",
        "DELETE l FROM m_plan_week_lines l JOIN m_plan_weeks w ON w.id=l.week_id WHERE w.plan_family={$f}", "DELETE FROM m_plan_corrections WHERE plan_family={$f}",
        "DELETE FROM m_plan_weeks WHERE plan_family={$f}"] as $sql) @$db->query($sql);
    $GLOBALS['ppRealOwned'] = false;
}
register_shutdown_function(static function () use ($db, $settingKeys, $savedSettings, $savedUs): void {
    pp_clean_real($db);
    pp_clean($db);
    @$db->query("DELETE FROM m_settings WHERE setting_key IN ('".implode("','", $settingKeys)."')");
    foreach ($savedSettings as $s) @$db->query('INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('.pp_e($db, $s['setting_key']).','.pp_e($db, $s['value_json']).",'test')");
    if ($savedUs) @$db->query('UPDATE m_countries SET enabled='.(int)$savedUs['enabled'].',brand_partner_program='.(int)$savedUs['brand_partner_program']." WHERE country_code='US'");
    putenv('COMMISSIONS_ENABLED'); putenv('PAYOUTS_ENABLED');
});
pp_clean($db);
$before = $countWatched();
function pp_setting(mysqli $db, string $key, $value): void
{
    pp_q($db, 'DELETE FROM m_settings WHERE setting_key='.pp_e($db, $key));
    if ($value !== null) pp_q($db, 'INSERT INTO m_settings (setting_key,value_json,updated_by) VALUES ('.pp_e($db, $key).','.pp_e($db, json_encode($value)).",'test')");
    settings_all(true);
}
foreach (['plan.pay_min_cents', 'plan.pay_holidays', 'plan.pay_tax_pct.xq', 'pricing.pending_commission.xq'] as $k) pp_setting($db, $k, null);

/* ---------- partners, people and bank accounts ---------- */
pp_q($db, "INSERT INTO m_countries (country_code,name,currency,currency_symbol,sales_rate,commission_rate,payout_minimum_local,vat_rate,enabled,brand_partner_program,sort_order,updated_by)
    VALUES ('XQ','Pay Test Land','NGN','N',1500,1000,0,0,1,1,999,'pp-test')");
pp_q($db, "UPDATE m_countries SET brand_partner_program=0 WHERE country_code='US'");
countries_all(false, true);
/* [member, status ('' = no m_people row), account country ('' = none), account number] */
$partners = [['PP-A', 'active', 'XQ', '1000000001'], ['PP-B', 'active', '', ''], ['PP-C', 'active', 'XQ', '0123456789'], ['PP-D', 'active', 'XQ', '1000000004'],
    ['PP-E', 'active', 'US', '1000000005'], ['PP-G', 'active', 'XQ', '1000000007'], ['PP-H', 'active', 'XQ', '1000000008'], ['PP-K', 'active', 'XQ', '1000000011'],
    ['PP-N', '', '', ''], ['PP-S', 'suspended', 'XQ', '1000000019'], ['PP-W', 'active', 'XQ', '1000000023']];
function pp_profile(mysqli $db, string $member, string $cc, string $number): int
{
    pp_q($db, "INSERT INTO m_payout_profiles (profile_ref,person_ref,country_code,bank_name,bank_code,account_name,account_number,status,verified_by,verified_at)
        VALUES (".pp_e($db, 'PPP-'.$member.'-'.substr(md5($number.microtime()), 0, 6)).','.pp_e($db, 'PPREF-'.$member).','.pp_e($db, $cc).",'Pay Test Bank','058','Pay Test Holder',".pp_e($db, $number).",'verified','pp-kyc',NOW())");
    return (int)$db->insert_id;
}
$profile = [];
foreach ($partners as [$id, $status, $cc, $number]) {
    if ($status === '') continue;
    pp_q($db, "INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,status,commission_eligible,source_record_sha256)
        VALUES (".pp_e($db, 'PPREF-'.$id).",'distributor',".pp_e($db, $id).','.pp_e($db, strtolower($id).'@pay.test').",'".hash('sha256', strtolower($id).'@pay.test')."','Pay Test',".pp_e($db, $status).",1,'".hash('sha256', 'pp'.$id)."')");
    $personId = (int)$db->insert_id;
    pp_q($db, 'INSERT INTO m_partner_facts (member_id,person_id,origin,signed_up_on) VALUES ('.pp_e($db, $id).",{$personId},'site','2426-11-02')");
    if ($cc !== '') $profile[$id] = pp_profile($db, $id, $cc, $number);
}

/* ---------- weeks, stored as job 49 stores them ---------- */
/* $lines: [[who, way, cents, before_cut], ...]; corrections are worked out against the standing revision */
function pp_store(mysqli $db, string $close, array $lines, ?string $payClose = null, string $family = PP_FAMILY): int
{
    $result = ['lines' => array_map(static fn ($l) => [$l[0], $l[1], $l[2], $l[3] ?? $l[2], 'pp note ORD-'.$l[0]], $lines), 'state' => ['close' => $close], 'summary' => ['close_at' => $close]];
    $fix = [];
    $cur = plan_loader_rows($db, 'SELECT id FROM m_plan_weeks WHERE plan_family=? AND current_close=?', 'ss', [$family, $close]);
    if ($cur) $fix = plan_engine_settle([['close_at' => $close, 'lines' => plan_weeks_lines($db, (int)$cur[0]['id'])]], [['close_at' => $close, 'lines' => $result['lines']]]);
    return plan_weeks_store($db, $family, ['close_at' => $close], $result, ['digest' => hash('sha256', $close.count($lines)), 'skipped' => [], 'notes' => []],
        str_repeat('a', 64), $cur ? 'worked out again' : 'worked out at the close', null, $fix, $payClose ?? $close, str_repeat('b', 64), $close);
}
function pp_batch(mysqli $db, string $close): ?array
{
    return plan_loader_rows($db, "SELECT * FROM m_plan_pay_batches WHERE plan_family=? AND pay_close=? AND mode='dry_run'", 'ss', [PP_FAMILY, $close])[0] ?? null;
}
function pp_line(mysqli $db, string $close, string $who): ?array
{
    return plan_loader_rows($db, "SELECT l.* FROM m_plan_pay_lines l JOIN m_plan_pay_batches b ON b.id=l.batch_id WHERE b.plan_family=? AND b.pay_close=? AND l.participant_id=?", 'sss', [PP_FAMILY, $close, $who])[0] ?? null;
}
function pp_shape(?array $l): string
{
    return $l === null ? 'none' : implode(',', [$l['outcome'], $l['brought_cents'], $l['week_cents'], $l['correction_cents'], $l['credit_cents'], $l['due_cents'], $l['held_cents'], $l['pay_cents'], $l['carry_cents']]);
}
$batchCount = static fn (): int => (int)pp_one($db, "SELECT COUNT(*) FROM m_plan_pay_batches WHERE plan_family='".PP_FAMILY."'");

/* ---------- 16. gates: off and waiting ---------- */
pp_setting($db, 'comp.engine', null);
pp_setting($db, 'plan.first_close', $F1);
$r = plan_pay_run($db, $at($F1, 1), $rules);
pp_ok('16. comp.engine v4 (not set): the job is off and writes nothing', $r['status'] === 'off' && $batchCount() === 0, $r['line']);
pp_setting($db, 'comp.engine', 'shadow');
pp_setting($db, 'plan.first_close', null);
$r = plan_pay_run($db, $at($F1, 1), $rules);
pp_ok('16. shadow without plan.first_close: waiting, nothing written', $r['status'] === 'waiting' && $batchCount() === 0 && cron_failure_lines($r['lines']) === [], $r['line']);
pp_setting($db, 'plan.first_close', $F1);
pp_setting($db, 'plan.pay_tax_pct.xq', '5');

/* ---------- F1 ---------- */
pp_store($db, $F1, [['PP-A', 'FS', 400], ['PP-B', 'FS', 1000], ['PP-C', 'Binary', 300, 500], ['PP-C', 'FS', 700], ['PP-D', 'FS', 2000], ['PP-E', 'FS', 800],
    ['PP-G', 'FS', 900], ['PP-N', 'FS', 700], ['PP-S', 'FS', 900]]);
$r = plan_pay_run($db, $at($F1, 1), $rules);
$b1 = pp_batch($db, $F1);
pp_ok('16. shadow: the job builds the Friday of F1, as a dry run', $r['status'] === 'ok' && $b1 !== null && $b1['mode'] === 'dry_run' && $b1['status'] === 'built' && $b1['built_by'] === PLAN_PAY_SYSTEM
    && str_starts_with($r['line'], 'Reward Plan pay (dry run, nothing is sent): Friday 2426-12-11 for the close of 2426-12-07'), $r['line']);
pp_ok('1. a capped week pays what the week paid after the cut (300 + 700), not before it (500 + 700)', pp_shape(pp_line($db, $F1, 'PP-C')) === 'paid,0,1000,0,1000,1000,0,1000,0', pp_shape(pp_line($db, $F1, 'PP-C')));
pp_ok('2. $4.00 waits: under the minimum, carried', pp_shape(pp_line($db, $F1, 'PP-A')) === 'under_min,0,400,0,400,400,0,0,400', pp_shape(pp_line($db, $F1, 'PP-A')));
pp_ok('3. no verified bank account: kept and carried', pp_shape(pp_line($db, $F1, 'PP-B')) === 'no_account,0,1000,0,1000,1000,0,0,1000', pp_shape(pp_line($db, $F1, 'PP-B')));
$e = pp_line($db, $F1, 'PP-E');
pp_ok('4. a verified account in a country that does not run the program waits, and every batch shows it', pp_shape($e) === 'bank_country_off,0,800,0,800,800,0,0,800' && $e['country_code'] === 'US'
    && (json_decode((string)$b1['summary_json'], true)['outcomes']['bank_country_off'] ?? null) === ['count' => 1, 'cents' => 800], pp_shape($e));
pp_ok('6. no m_people row: no account, kept', pp_shape(pp_line($db, $F1, 'PP-N')) === 'no_account,0,700,0,700,700,0,0,700', pp_shape(pp_line($db, $F1, 'PP-N')));
pp_ok('6. an account that is not active is held, never lost', pp_shape(pp_line($db, $F1, 'PP-S')) === 'held,0,900,0,900,900,0,0,900', pp_shape(pp_line($db, $F1, 'PP-S')));
$d = pp_line($db, $F1, 'PP-D');
pp_ok('6. tax 5%: D 2000 cents at 1000 = gross 2,000,000, tax 100,000, net 1,900,000 kobo', $d['outcome'] === 'paid' && (int)$d['local_gross_minor'] === 2000000 && (int)$d['local_tax_minor'] === 100000
    && (int)$d['local_net_minor'] === 1900000 && (int)$d['tax_bp'] === 500 && $d['commission_rate'] === '1000.0000' && $d['rate_source'] === 'country' && $d['local_currency'] === 'NGN' && $d['account_last4'] === '0004', json_encode($d));
pp_ok('the account line keeps the profile id and the last four digits only', (int)$d['payout_profile_id'] === $profile['PP-D'] && strlen((string)$d['account_last4']) === 4);
$r2 = plan_pay_run($db, $at($F1, 2), $rules);
pp_ok('17. run again: nothing new, nothing written (build 1 stays)', $r2['status'] === 'ok' && str_contains($r2['line'], 'nothing new') && (int)pp_batch($db, $F1)['build_no'] === 1 && $batchCount() === 1, $r2['line']);

/* ---------- 13. the people, on F1 ---------- */
$x = plan_pay_approve($db, (int)$b1['id'], 'pp-op-2');
pp_ok('13. a built batch cannot be approved before it is checked', !$x['ok'], $x['message']);
$x = plan_pay_check($db, (int)$b1['id'], 'pp-op-1', $rules, $at($F1, 30));
$b1 = pp_batch($db, $F1);
pp_ok('13. person A checks: built again, checked, built_by unchanged', $x['ok'] && $b1['status'] === 'checked' && $b1['checked_by'] === 'pp-op-1' && $b1['built_by'] === PLAN_PAY_SYSTEM && (int)$b1['build_no'] === 2, $x['message']);
$x = plan_pay_approve($db, (int)$b1['id'], 'pp-op-1');
pp_ok('13. A cannot approve what A checked', !$x['ok'] && str_contains($x['message'], 'different person') && pp_batch($db, $F1)['status'] === 'checked', $x['message']);
$x = plan_pay_approve($db, (int)$b1['id'], 'pp-op-2');
$b1 = pp_batch($db, $F1);
pp_ok('13. person B approves', $x['ok'] && $b1['status'] === 'approved' && $b1['approved_by'] === 'pp-op-2', $x['message']);

/* ---------- 14. the bank file of F1 ---------- */
$file = plan_pay_file($db, (int)$b1['id']);
$members = array_column($file['rows'], 'member_id');
$csv = plan_pay_file_csv_rows($file);
$flat = json_encode($csv);
pp_ok('14. only paid lines are in the bank file', $members === ['PP-C', 'PP-D', 'PP-G'], json_encode($members));
pp_ok('14. the CSV columns are the payout layout with the tax line', $csv[0] === ['batch_ref', 'member_id', 'member_name', 'country', 'points', 'commission_rate', 'gross_local', 'tax_rate', 'tax_local',
    'local_amount', 'local_currency', 'bank_name', 'bank_code', 'account_name', 'account_number', 'checked_by', 'approved_by', 'status'] && count($csv[2]) === 18
    && array_slice($csv[2], 4, 7) === ['20.00', '1000', '20000.00', '5.00', '1000.00', '19000.00', 'NGN'], json_encode($csv[2] ?? []));
pp_ok('14. no line notes in it, the ref starts PLANDRY- and the file is named DRYRUN', !str_contains($flat, 'pp note') && !str_contains($flat, 'ORD-') && str_starts_with($file['ref'], 'PLANDRY-')
    && plan_pay_file_name($file, 'xlsx') === 'upward-payout-DRYRUN-'.$file['ref'].'.xlsx');
$xlsx = plan_pay_file_xlsx($file);
$tmp = tempnam(sys_get_temp_dir(), 'pp');
file_put_contents($tmp, $xlsx);
$zip = new ZipArchive();
$zip->open($tmp);
$sheet = (string)$zip->getFromName('xl/worksheets/sheet1.xml');
$book = (string)$zip->getFromName('xl/workbook.xml');
$zip->close();
@unlink($tmp);
pp_ok('14. the workbook sheet is "DRY RUN - NOT SENT" and the account number is text, masked to its last 4 digits', str_contains($book, 'name="DRY RUN - NOT SENT"') && str_contains($sheet, '<t xml:space="preserve">****6789</t>')
    && !str_contains($sheet, '0123456789'));
$cRow = array_values(array_filter($file['rows'], static fn ($row) => $row['member_id'] === 'PP-C'))[0] ?? [];
pp_ok('14. a dry-run file carries no full account number and no bank code, only **** and the last 4 digits', ($cRow['account_number'] ?? '') === '****6789' && ($cRow['bank_code'] ?? 'x') === ''
    && !str_contains($flat, '0123456789') && !str_contains($flat, '1000000004') && !str_contains($flat, '"058"'), json_encode([$cRow['account_number'] ?? null, $cRow['bank_code'] ?? null]));
pp_ok('14. the totals per currency are exact (C 1,000,000 + D 2,000,000 + G 900,000 gross)', ($file['totals']['NGN'] ?? null) === ['count' => 3, 'gross_minor' => 3900000, 'tax_minor' => 195000, 'net_minor' => 3705000], json_encode($file['totals']));
pp_q($db, "UPDATE m_payout_profiles SET status='withdrawn' WHERE id=".$profile['PP-C']);
$file = plan_pay_file($db, (int)$b1['id']);
$c = array_values(array_filter($file['rows'], static fn ($row) => $row['member_id'] === 'PP-C'))[0] ?? [];
pp_ok('14. an account withdrawn since: the row says ACCOUNT CHANGED - DO NOT PAY and is left out of the totals', ($c['status'] ?? '') === 'ACCOUNT CHANGED - DO NOT PAY'
    && ($file['totals']['NGN'] ?? null) === ['count' => 2, 'gross_minor' => 2900000, 'tax_minor' => 145000, 'net_minor' => 2755000], json_encode($file['totals']));
pp_ok('14. a DO NOT PAY row carries no bank code, account name or account number', ($c['account_number'] ?? 'x') === '' && ($c['bank_code'] ?? 'x') === '' && ($c['account_name'] ?? 'x') === ''
    && !str_contains(json_encode(plan_pay_file_csv_rows($file)), '0123456789'));
pp_q($db, "UPDATE m_payout_profiles SET status='verified' WHERE id=".$profile['PP-C']);

/* ---------- F2: a rework before its Friday, a refund held back, a rate change after the close ---------- */
pp_store($db, $F2, [['PP-A', 'FS', 150], ['PP-K', 'FS', 1000], ['PP-H', 'FS', 1000], ['PP-W', 'FS', 1000]]);
/* found before F2's batch: revision 2 of F2, the corrections paid with F3 (W's 300 only moves from FS to Binary) */
pp_store($db, $F2, [['PP-A', 'FS', 150], ['PP-K', 'FS', 1200], ['PP-H', 'FS', 700], ['PP-W', 'FS', 700], ['PP-W', 'Binary', 300]], $F3);
/* the rate goes to 1100 the Tuesday after the close, through the two-person approval */
$req = pricing_country_save($db, ['country_code' => 'XQ', 'name' => 'Pay Test Land', 'currency' => 'NGN', 'currency_symbol' => 'N', 'sales_rate' => '1500', 'commission_rate' => '1100',
    'payout_minimum_local' => '0', 'shipping_flat_local' => '0', 'free_shipping_threshold_local' => '0', 'vat_rate' => '0', 'sort_order' => '999', 'enabled' => '1', 'brand_partner_program' => '1'],
    'pp-op-1', 'pp test rate change', false);
$dec = pricing_commission_rate_decide($db, 'XQ', 'pp-op-2', true);
$hist = (int)pp_one($db, "SELECT MAX(id) FROM m_country_rate_history WHERE country_code='XQ' AND commission_rate=1100");
$offset = plan_pay_db_offset($db);
pp_q($db, 'UPDATE m_country_rate_history SET changed_at='.pp_e($db, plan_engine_utc(plan_engine_ts($F2) + 12 * 3600 + $offset))." WHERE id={$hist}");
pp_ok('7. the XQ rate change to 1100 is approved by a second person', !empty($req['ok']) && !empty($dec['ok']) && $hist > 0 && (int)pp_one($db, "SELECT COUNT(*) FROM m_country_rate_history WHERE country_code='XQ'") === 1,
    json_encode([$req['message'] ?? '', $dec['message'] ?? '']));
/* change 9. a database clock 5 hours ahead of UTC: changed_at is written in that clock */
$tz = (string)pp_one($db, 'SELECT @@session.time_zone');
$histAt = (string)pp_one($db, "SELECT changed_at FROM m_country_rate_history WHERE id={$hist}");
pp_q($db, "SET time_zone='+05:00'");
pp_q($db, 'UPDATE m_country_rate_history SET changed_at='.pp_e($db, plan_engine_utc(plan_engine_ts($F3) + 3 * 3600))." WHERE id={$hist}");
$tzOffset = plan_pay_db_offset($db);
[$rateTz] = plan_pay_rate_at($db, 'XQ', $F3);
[$rateNoOffset] = plan_pay_rate_at($db, 'XQ', $F3, 0);
pp_q($db, 'UPDATE m_country_rate_history SET changed_at='.pp_e($db, $histAt)." WHERE id={$hist}");
pp_q($db, 'SET time_zone='.pp_e($db, $tz));
pp_ok('change 9. a database clock at +05:00: a rate changed at 01:00 Tuesday in that clock (20:00 UTC, before the 22:00 close) is in force at the close; read as UTC it would not be',
    $tzOffset === 18000 && $rateTz === '1100.0000' && $rateNoOffset === '1000.0000' && plan_pay_db_offset($db) === $offset, json_encode([$tzOffset, $rateTz, $rateNoOffset]));
/* 9. the chain check: F1's carry tampered */
pp_q($db, "UPDATE m_plan_pay_lines SET carry_cents=401 WHERE batch_id=".(int)$b1['id']." AND participant_id='PP-A'");
$r = plan_pay_run($db, $at($F2, 1), $rules);
pp_ok('9. what F2 brings forward must be what F1 carried: tampered, the build is refused and the owner is told', $r['status'] === 'failed' && str_contains($r['line'], 'do not chain') && pp_batch($db, $F2) === null
    && cron_failure_lines($r['lines']) !== [], $r['line']);
pp_q($db, "UPDATE m_plan_pay_lines SET carry_cents=400 WHERE batch_id=".(int)$b1['id']." AND participant_id='PP-A'");
$r = plan_pay_run($db, $at($F2, 1), $rules);
$b2 = pp_batch($db, $F2);
pp_ok('F2 is built once the books chain', $r['status'] === 'ok' && $b2 !== null && $b2['pay_day'] === '2426-12-18', $r['line']);
pp_ok('2. the $4.00 brought forward is paid with the next Friday: 400 + 150 = 550', pp_shape(pp_line($db, $F2, 'PP-A')) === 'paid,400,150,0,150,550,0,550,0', pp_shape(pp_line($db, $F2, 'PP-A')));
pp_ok('10. a week reworked before its Friday pays revision 1 (1000), the difference waits for F3', pp_shape(pp_line($db, $F2, 'PP-K')) === 'paid,0,1000,0,1000,1000,0,1000,0', pp_shape(pp_line($db, $F2, 'PP-K')));
pp_ok('change 2. a refund found after the close is not paid that Friday: H due 1000, 300 held back, 700 paid, 300 carried', pp_shape(pp_line($db, $F2, 'PP-H')) === 'paid,0,1000,0,1000,1000,300,700,300', pp_shape(pp_line($db, $F2, 'PP-H')));
pp_ok('change 2. a rework that only moves money between ways (FS -300, Binary +300) holds nothing back: W is paid 1000', pp_shape(pp_line($db, $F2, 'PP-W')) === 'paid,0,1000,0,1000,1000,0,1000,0', pp_shape(pp_line($db, $F2, 'PP-W')));
pp_ok('7. F2 is paid at the rate in force at its close (1000), not the one approved after it', pp_line($db, $F2, 'PP-A')['commission_rate'] === '1000.0000' && (int)pp_line($db, $F2, 'PP-A')['local_gross_minor'] === 550000);
pp_ok('3. F2: B still has no verified account, the 1000 is carried again', pp_shape(pp_line($db, $F2, 'PP-B')) === 'no_account,1000,0,0,0,1000,0,0,1000', pp_shape(pp_line($db, $F2, 'PP-B')));
pp_ok('a partner fully paid with nothing new has no line', pp_line($db, $F2, 'PP-C') === null && pp_line($db, $F2, 'PP-D') === null);

/* ---------- 13 and change 4. the people, on F2 ---------- */
$x = plan_pay_check($db, (int)$b2['id'], 'pp-op-1', $rules, $at($F2, 30));
$y = plan_pay_send_back($db, (int)$b2['id'], 'pp-op-2', 'no');
$z = plan_pay_send_back($db, (int)$b2['id'], 'pp-op-2', 'recount after the holiday');
$b2 = pp_batch($db, $F2);
pp_ok('change 4. send back needs a reason of 3 characters or more, then the check is cleared', $x['ok'] && !$y['ok'] && $z['ok'] && $b2['status'] === 'built' && $b2['checked_by'] === '' && $b2['checked_at'] === null,
    json_encode([$x['message'], $y['message'], $z['message']]));
pp_ok('change 4. sending back is audited', (int)pp_one($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='plan_pay.batch.".(int)$b2['id']."' AND changed_by='pp-op-2' AND reason LIKE 'sent back:%'") === 1);
$x = plan_pay_build($db, PP_FAMILY, $F2, 'pp-op-2', $rules, $at($F2, 31));
$y = plan_pay_check($db, (int)$b2['id'], 'pp-op-1', $rules, $at($F2, 32));
$b2 = pp_batch($db, $F2);
pp_ok('change 4. built again by a person: built_by is them, and a check after leaves it', $x['ok'] && $y['ok'] && $b2['built_by'] === 'pp-op-2' && $b2['checked_by'] === 'pp-op-1' && $b2['status'] === 'checked', json_encode([$x['message'], $y['message']]));
$x = plan_pay_approve($db, (int)$b2['id'], 'pp-op-2');
pp_ok('change 4. the person who built it cannot approve it', !$x['ok'] && str_contains($x['message'], 'built this batch'), $x['message']);
pp_q($db, "UPDATE m_payout_profiles SET status='withdrawn' WHERE id=".$profile['PP-A']);
$x = plan_pay_approve($db, (int)$b2['id'], 'pp-op-3');
pp_ok('13. a paid line\'s account withdrawn after the check: approval is refused and names the line', !$x['ok'] && str_contains($x['message'], 'PP-A') && pp_batch($db, $F2)['status'] === 'checked', $x['message']);
pp_q($db, "UPDATE m_payout_profiles SET status='verified' WHERE id=".$profile['PP-A']);
pp_q($db, "UPDATE m_people SET status='suspended' WHERE person_ref='PPREF-PP-A'");
$x = plan_pay_approve($db, (int)$b2['id'], 'pp-op-3');
pp_q($db, "UPDATE m_people SET status='active' WHERE person_ref='PPREF-PP-A'");
pp_ok('approve. a paid partner whose account is suspended after the check: approval is refused and names the line', !$x['ok'] && str_contains($x['message'], 'no longer active for: PP-A') && pp_batch($db, $F2)['status'] === 'checked', $x['message']);
pp_q($db, "INSERT INTO m_plan_corrections (plan_family,for_close,pay_close,found_at,from_revision,to_revision,participant_id,way,cents) VALUES ('".PP_FAMILY."','{$F2}','{$F4}','{$F3}',2,3,'PP-K','FS',-200)");
$x = plan_pay_approve($db, (int)$b2['id'], 'pp-op-3');
pp_q($db, "DELETE FROM m_plan_corrections WHERE plan_family='".PP_FAMILY."' AND pay_close='{$F4}' AND participant_id='PP-K'");
pp_ok('approve. a refund for a paid partner found after the check: approval is refused', !$x['ok'] && str_contains($x['message'], 'refund was found since the check for: PP-K') && pp_batch($db, $F2)['status'] === 'checked', $x['message']);
$calc = (string)$b2['close_calculated_at'];
pp_q($db, "UPDATE m_plan_pay_batches SET close_calculated_at='2001-01-01 00:00:00' WHERE id=".(int)$b2['id']);
$x = plan_pay_approve($db, (int)$b2['id'], 'pp-op-3');
pp_q($db, 'UPDATE m_plan_pay_batches SET close_calculated_at='.pp_e($db, $calc).' WHERE id='.(int)$b2['id']);
pp_ok('approve. a batch whose week is no longer stored as it was built: approval is refused', !$x['ok'] && str_contains($x['message'], 'no longer stored as it was') && pp_batch($db, $F2)['status'] === 'checked', $x['message']);
$x = plan_pay_approve($db, (int)$b2['id'], 'pp-op-3');
pp_ok('13. a third person approves once the account is back', $x['ok'] && pp_batch($db, $F2)['status'] === 'approved', $x['message']);

/* ---------- 8. week F1 reworked after its Friday; B's account verified; F3 ---------- */
$b1Before = pp_batch($db, $F1);
$b2Before = pp_batch($db, $F2);
pp_store($db, $F1, [['PP-A', 'FS', 400], ['PP-B', 'FS', 1000], ['PP-C', 'Binary', 300, 500], ['PP-C', 'FS', 700], ['PP-C', 'Retail', 200], ['PP-D', 'FS', 1500], ['PP-E', 'FS', 800],
    ['PP-N', 'FS', 700], ['PP-S', 'FS', 900]], $F3);
$profile['PP-B'] = pp_profile($db, 'PP-B', 'XQ', '1000000002');
pp_store($db, $F3, [['PP-D', 'FS', 300]]);
$r = plan_pay_run($db, $at($F3, 1), $rules);
$b3 = pp_batch($db, $F3);
pp_ok('8. the batches of F1 and F2 are not touched by the rework', pp_batch($db, $F1) == $b1Before && pp_batch($db, $F2) == $b2Before && (int)$b1Before['build_no'] === 2);
pp_ok('5. the Friday of F3 is 25 Dec, a holiday: paid Thursday 24 Dec', $r['status'] === 'ok' && $b3 !== null && $b3['pay_day'] === '2426-12-24'
    && (json_decode((string)$b3['summary_json'], true)['moved'] ?? '') === 'holiday', $r['line']);
pp_ok('8. F3: D\'s credit holds the -500 correction (300 - 500), owed', pp_shape(pp_line($db, $F3, 'PP-D')) === 'owed,0,300,-500,-200,-200,0,0,-200', pp_shape(pp_line($db, $F3, 'PP-D')));
pp_ok('8. F3: C\'s +200 correction is under the minimum and waits', pp_shape(pp_line($db, $F3, 'PP-C')) === 'under_min,0,0,200,200,200,0,0,200', pp_shape(pp_line($db, $F3, 'PP-C')));
pp_ok('8. F3: G (paid 900 in F1, all taken back) owes 900', pp_shape(pp_line($db, $F3, 'PP-G')) === 'owed,0,0,-900,-900,-900,0,0,-900', pp_shape(pp_line($db, $F3, 'PP-G')));
pp_ok('10. F3: K\'s difference (+200) is carried once', pp_shape(pp_line($db, $F3, 'PP-K')) === 'under_min,0,0,200,200,200,0,0,200', pp_shape(pp_line($db, $F3, 'PP-K')));
pp_ok('change 2. F3: H\'s held 300 meets its -300 correction: nothing due, 700 paid in all (revision 2)', pp_shape(pp_line($db, $F3, 'PP-H')) === 'under_min,300,0,-300,-300,0,0,0,0', pp_shape(pp_line($db, $F3, 'PP-H')));
pp_ok('change 2. F3: W\'s way shuffle nets to nothing, so W has no line', pp_line($db, $F3, 'PP-W') === null, pp_shape(pp_line($db, $F3, 'PP-W')));
$bl = pp_line($db, $F3, 'PP-B');
pp_ok('3. F3: B\'s account is verified now: the 1000 brought forward is paid', pp_shape($bl) === 'paid,1000,0,0,0,1000,0,1000,0', pp_shape($bl));
pp_ok('7. F3 is paid at the rate in force at its close (1100): gross 1,100,000, tax 55,000, net 1,045,000', $bl['commission_rate'] === '1100.0000' && (int)$bl['local_gross_minor'] === 1100000
    && (int)$bl['local_tax_minor'] === 55000 && (int)$bl['local_net_minor'] === 1045000, json_encode($bl));
pp_ok('F3 for E, N and S: still waiting, never lost', pp_shape(pp_line($db, $F3, 'PP-E')) === 'bank_country_off,800,0,0,0,800,0,0,800' && pp_shape(pp_line($db, $F3, 'PP-N')) === 'no_account,700,0,0,0,700,0,0,700'
    && pp_shape(pp_line($db, $F3, 'PP-S')) === 'held,900,0,0,0,900,0,0,900');

/* ---------- change 1. F3 checked but not approved when F4 is built ---------- */
$x = plan_pay_check($db, (int)$b3['id'], 'pp-op-1', $rules, $at($F3, 40));
pp_store($db, $F4, [['PP-G', 'FS', 1500], ['PP-A', 'FS', 100]]);
$r = plan_pay_run($db, $at($F4, 1), $rules);
$b3 = pp_batch($db, $F3);
$b4 = pp_batch($db, $F4);
pp_ok('change 1. a batch not approved before the next Friday is built is superseded', $x['ok'] && $r['status'] === 'ok' && $b3['status'] === 'superseded' && $b4 !== null && $b4['pay_day'] === '2426-12-31', $r['line']);
pp_ok('change 1. a superseded batch paid nothing: B\'s 1000 is brought into F4 and paid there', pp_shape(pp_line($db, $F4, 'PP-B')) === 'paid,1000,0,0,0,1000,0,1000,0', pp_shape(pp_line($db, $F4, 'PP-B')));
$bad = '';
try { plan_pay_file($db, (int)$b3['id']); } catch (DomainException $e) { $bad = $e->getMessage(); }
pp_ok('change 1. a superseded batch paid nothing and has no bank file', str_contains($bad, 'superseded batch has no bank file'), $bad);
pp_ok('8. F4: G earns 1500 on its -900: 600 paid', pp_shape(pp_line($db, $F4, 'PP-G')) === 'paid,-900,1500,0,1500,600,0,600,0', pp_shape(pp_line($db, $F4, 'PP-G')));
pp_ok('8. F4: D still owes 200', pp_shape(pp_line($db, $F4, 'PP-D')) === 'owed,-200,0,0,0,-200,0,0,-200', pp_shape(pp_line($db, $F4, 'PP-D')));
$x = plan_pay_check($db, (int)$b3['id'], 'pp-op-1', $rules, $at($F4, 2));
$y = plan_pay_approve($db, (int)$b3['id'], 'pp-op-2');
$z = plan_pay_build($db, PP_FAMILY, $F3, 'pp-op-2', $rules, $at($F4, 2));
$w = plan_pay_send_back($db, (int)$b3['id'], 'pp-op-2', 'too late now');
pp_ok('change 1. a batch that is not the latest cannot be checked, approved, built again or sent back', !$x['ok'] && !$y['ok'] && !$z['ok'] && !$w['ok'] && pp_batch($db, $F3)['status'] === 'superseded',
    json_encode([$x['message'], $y['message'], $z['message'], $w['message']]));

/* ---------- change 6. a person whose account is not active at check time ---------- */
pp_q($db, "UPDATE m_people SET status='suspended' WHERE person_ref='PPREF-PP-G'");
$x = plan_pay_check($db, (int)$b4['id'], 'pp-op-1', $rules, $at($F4, 30));
$held = pp_shape(pp_line($db, $F4, 'PP-G'));
pp_q($db, "UPDATE m_people SET status='active' WHERE person_ref='PPREF-PP-G'");
$y = plan_pay_send_back($db, (int)$b4['id'], 'pp-op-2', 'G is active again');
$z = plan_pay_check($db, (int)$b4['id'], 'pp-op-1', $rules, $at($F4, 31));
pp_ok('change 6. suspended at check time: G is held, the 600 carried; active again and checked again: paid', $x['ok'] && $held === 'held,-900,1500,0,1500,600,0,0,600' && $y['ok'] && $z['ok']
    && pp_shape(pp_line($db, $F4, 'PP-G')) === 'paid,-900,1500,0,1500,600,0,600,0', $held);

/* ---------- 6. the tax list of December 2426 ---------- */
$list = plan_pay_tax_list($db, PP_FAMILY, '2426-12');
$dRow = array_values(array_filter($list['rows'], static fn ($row) => $row['participant_id'] === 'PP-D'))[0] ?? [];
$days = array_values(array_unique(array_column($list['rows'], 'pay_day')));
pp_ok('6. the December tax list holds D\'s line (gross 2,000,000, tax 100,000, net 1,900,000); only approved Fridays (F1, F2), not the superseded F3 or the checked F4',
    !$list['all_zero'] && ($dRow['pay_day'] ?? '') === '2426-12-11' && (int)($dRow['local_tax_minor'] ?? 0) === 100000 && (int)($dRow['local_net_minor'] ?? 0) === 1900000
    && $days === ['2426-12-11', '2426-12-18'] && pp_batch($db, $F4)['status'] === 'checked', json_encode($days));
$taxCsv = plan_pay_tax_csv_rows($list);
$dCsv = array_values(array_filter($taxCsv, static fn ($row) => $row[0] === 'PP-D'))[0] ?? [];
pp_ok('6. the tax list CSV columns', $taxCsv[0] === ['member_id', 'name', 'country', 'pay_day', 'gross_local', 'tax_rate', 'tax_local', 'net_local', 'currency', 'batch_ref']
    && array_slice($dCsv, 2, 7) === ['XQ', '2426-12-11', '20000.00', '5.00', '1000.00', '19000.00', 'NGN'], json_encode($dCsv));

/* ---------- the settings ---------- */
$x = plan_pay_settings_save($db, ['holidays' => ''], 'pp-op-1', 'no extra holidays');
pp_ok('25 Dec and 1 Jan cannot be removed by saving an empty holiday list', $x['ok'] && plan_pay_holidays() === [] && plan_pay_is_holiday('2426-12-25', plan_pay_holidays()) && plan_pay_is_holiday('2427-01-01', plan_pay_holidays()), $x['message']);
$bad = [plan_pay_settings_save($db, ['tax' => ['xq' => '7.125']], 'pp-op-1', 'three decimals'), plan_pay_settings_save($db, ['tax' => ['xq' => '60']], 'pp-op-1', 'too high'),
    plan_pay_settings_save($db, ['min' => '0.50'], 'pp-op-1', 'too low'), plan_pay_settings_save($db, ['holidays' => '2427-02-30'], 'pp-op-1', 'not a date'),
    plan_pay_settings_save($db, ['min' => '5.00'], 'pp-op-1', 'no'), plan_pay_settings_save($db, ['min' => '5.00'], '', 'no operator'),
    plan_pay_settings_save($db, ['tax' => ['zz' => '5']], 'pp-op-1', 'not a country'), plan_pay_settings_save($db, ['tax' => ['us' => '5']], 'pp-op-1', 'not a program country')];
pp_ok('settings: more than 2 decimals, over 50%, under $1, a date that does not exist, a short reason, no operator and a country that does not run the program are refused', !array_filter(array_column($bad, 'ok')), json_encode(array_column($bad, 'message')));
$x = plan_pay_settings_save($db, ['min' => '6.50', 'tax' => ['xq' => '7.5'], 'holidays' => "2427-03-26\n2427-03-25"], 'pp-op-1', 'Good Friday and a new minimum');
pp_ok('settings: saved with an audit row each', $x['ok'] && plan_pay_min_cents() === 650 && plan_pay_tax_bp_for('XQ') === 750 && plan_pay_holidays() === ['2427-03-25', '2427-03-26']
    && (int)pp_one($db, "SELECT COUNT(*) FROM m_settings_audit WHERE changed_by='pp-op-1' AND setting_key IN ('plan.pay_min_cents','plan.pay_tax_pct.xq','plan.pay_holidays')") === 4, $x['message']);
pp_setting($db, 'plan.pay_min_cents', null);
pp_setting($db, 'plan.pay_tax_pct.xq', '5');
pp_setting($db, 'plan.pay_holidays', null);

/* ---------- 11. a missing close ---------- */
$x = plan_pay_build($db, PP_FAMILY, $F5, PLAN_PAY_SYSTEM, $rules, $at($F5, 1));
pp_ok('11. a close with no revision 1 stored is refused', !$x['ok'] && str_contains($x['message'], 'not stored yet') && pp_batch($db, $F5) === null, $x['message']);
$r = plan_pay_run($db, '2427-01-07 12:00:00', $rules);
pp_ok('11. a day before the pay day with no batch, the job reports a failure the owner is told about', $r['status'] === 'failed' && str_contains($r['line'], 'Reward Plan pay: not built (no batch for the pay day 2427-01-08')
    && count(cron_failure_lines($r['lines'])) === 1, $r['line']);

/* ---------- change 9. a currency without 2 decimals, a bad stored tax rate ---------- */
pp_store($db, $F5, [['PP-A', 'FS', 600]]);
pp_q($db, "UPDATE m_countries SET currency='JPY' WHERE country_code='XQ'");
$x = plan_pay_build($db, PP_FAMILY, $F5, PLAN_PAY_SYSTEM, $rules, $at($F5, 1));
pp_q($db, "UPDATE m_countries SET currency='NGN' WHERE country_code='XQ'");
pp_ok('change 9. a program country paying in a currency without 2 decimals (JPY): the build is refused, F4 is not superseded', !$x['ok'] && str_contains($x['message'], 'does not have 2 decimals')
    && pp_batch($db, $F5) === null && pp_batch($db, $F4)['status'] === 'checked', $x['message']);
pp_setting($db, 'plan.pay_tax_pct.xq', '7.125');
$x = plan_pay_build($db, PP_FAMILY, $F5, PLAN_PAY_SYSTEM, $rules, $at($F5, 1));
pp_setting($db, 'plan.pay_tax_pct.xq', '5');
pp_ok('change 9. a stored tax rate with 3 decimals: the build is refused, not built at 0%', !$x['ok'] && str_contains($x['message'], 'plan.pay_tax_pct.xq') && pp_batch($db, $F5) === null, $x['message']);

/* ---------- 16. live: still a dry run, and the owner is told ---------- */
pp_setting($db, 'comp.engine', 'live');
putenv('COMMISSIONS_ENABLED=1'); putenv('PAYOUTS_ENABLED=1');
$r = plan_pay_run($db, $at($F5, 1), $rules);
putenv('COMMISSIONS_ENABLED'); putenv('PAYOUTS_ENABLED');
pp_setting($db, 'comp.engine', 'shadow');
$b5 = pp_batch($db, $F5);
pp_ok('16. comp.engine live with both flags on: the batch is still a dry run, and the line is a failure the owner sees', $b5 !== null && $b5['mode'] === 'dry_run' && $b5['engine_mode'] === 'live'
    && $r['status'] === 'failed' && (int)pp_one($db, "SELECT COUNT(*) FROM m_plan_pay_batches WHERE mode<>'dry_run'") === 0
    && cron_failure_lines($r['lines']) === ['Reward Plan pay: comp.engine is live but live Friday pay is not built yet (steps 10-11); dry run only, nothing is paid'], $r['line']);
pp_ok('16. F5 brings A\'s 100 under the minimum from F4 and pays 700; F4 (checked, not approved) is superseded', pp_shape(pp_line($db, $F5, 'PP-A')) === 'paid,100,600,0,600,700,0,700,0' && pp_batch($db, $F4)['status'] === 'superseded',
    pp_shape(pp_line($db, $F5, 'PP-A')));

/* ---------- change 5. older closes with no batch are skipped, and said once, not as a failure ---------- */
pp_q($db, "DELETE l FROM m_plan_pay_lines l JOIN m_plan_pay_batches b ON b.id=l.batch_id WHERE b.plan_family='".PP_FAMILY."' AND b.pay_close IN ('{$F3}','{$F4}')");
pp_q($db, "DELETE FROM m_plan_pay_batches WHERE plan_family='".PP_FAMILY."' AND pay_close IN ('{$F3}','{$F4}')");
pp_store($db, $F6, [['PP-K', 'FS', 300]]);
$r = plan_pay_run($db, $at($F6, 1), $rules);
pp_ok('change 5. the job builds only after the newest batch: F6, not F3 or F4', $r['status'] === 'ok' && $r['built'] === [$F6] && pp_batch($db, $F3) === null && pp_batch($db, $F4) === null
    && str_contains($r['line'], 'Reward Plan pay: 2 older closes have no batch.') && cron_failure_lines($r['lines']) === [], $r['line']);
pp_ok('change 5. K\'s 200 carried since F3 is brought into F6: 200 + 300 = 500 paid', pp_shape(pp_line($db, $F6, 'PP-K')) === 'paid,200,300,0,300,500,0,500,0', pp_shape(pp_line($db, $F6, 'PP-K')));
pp_store($db, $F7, [['PP-K', 'FS', 100]]);
$r = plan_pay_run($db, $at($F7, 1), $rules);
pp_ok('change 5. the next Friday (F7) is built without saying it again', $r['status'] === 'ok' && $r['built'] === [$F7] && !str_contains($r['line'], 'older close'), $r['line']);

/* ---------- 12. discard ---------- */
$oldId = (int)pp_batch($db, $F1)['id'];
pp_q($db, "UPDATE m_plan_pay_batches SET close_calculated_at='2001-01-01 00:00:00' WHERE plan_family='".PP_FAMILY."' AND pay_close='{$F6}'");
$r = plan_pay_run($db, $at($F7, 2), $rules);
$n1 = pp_batch($db, $F1);
pp_ok('12. a batch whose close no longer matches revision 1 (same id, other calculated_at): every dry run of the family is removed and built again',
    str_contains($r['line'], '5 dry-run batches were removed.') && $n1 !== null && (int)$n1['id'] !== $oldId && (int)$n1['build_no'] === 1 && $batchCount() === 7 && pp_batch($db, $F7)['status'] === 'built'
    && (int)pp_one($db, "SELECT COUNT(*) FROM m_plan_pay_batches WHERE plan_family='".PP_FAMILY."' AND status='superseded'") === 6 && !str_contains($r['line'], 'older close'), $r['line']);
plan_weeks_discard($db, PP_FAMILY);
$r = plan_pay_run($db, $at($F7, 3), $rules);
pp_ok('12. after plan_weeks_discard the next run removes the family\'s dry-run batches', str_contains($r['line'], '7 dry-run batches were removed.') && $batchCount() === 0
    && (int)pp_one($db, 'SELECT COUNT(*) FROM m_plan_pay_lines l LEFT JOIN m_plan_pay_batches b ON b.id=l.batch_id WHERE b.id IS NULL') === 0 && $r['status'] === 'ok', $r['line']);


/* ---------- the admin page (finance or admin, named, CSRF, audited) ---------- */
$real = PLAN_ENGINE_FAMILY;
if ((int)pp_one($db, "SELECT COUNT(*) FROM m_plan_weeks WHERE plan_family='{$real}'") + (int)pp_one($db, "SELECT COUNT(*) FROM m_plan_pay_batches WHERE plan_family='{$real}'") > 0) {
    echo "SKIP - the admin page (not run: this database already holds weeks or pay of the real plan family, which the test leaves alone)\n";
} else {
    $GLOBALS['ppRealOwned'] = true;
    pp_store($db, $F1, [['PP-D', 'FS', 2000], ['PP-A', 'FS', 300]], null, $real);
    $r = plan_pay_run($db, $at($F1, 1));
    $rb = plan_loader_rows($db, "SELECT * FROM m_plan_pay_batches WHERE plan_family=? AND pay_close=?", 'ss', [$real, $F1])[0] ?? null;
    $csrf = 'ppcsrf0123456789abcdef0123456789';
    $operators = (string)json_encode([['id' => 'pp-op-1', 'email' => 'pp-op-1@example.test', 'password_hash' => password_hash('pp-op-1-pass', PASSWORD_BCRYPT, ['cost' => 4]), 'role' => 'finance'],
        ['id' => 'pp-op-2', 'email' => 'pp-op-2@example.test', 'password_hash' => password_hash('pp-op-2-pass', PASSWORD_BCRYPT, ['cost' => 4]), 'role' => 'finance'],
        ['id' => 'pp-viewer', 'email' => 'pp-viewer@example.test', 'password_hash' => password_hash('pp-viewer-pass', PASSWORD_BCRYPT, ['cost' => 4]), 'role' => 'viewer']], JSON_UNESCAPED_SLASHES);
    $harness = sys_get_temp_dir().'/plan_pay_page_'.getmypid().'.php';
    file_put_contents($harness, <<<'PHP'
<?php
$spec = json_decode((string)file_get_contents($argv[1]), true);
foreach ($spec['env'] as $key => $value) putenv($key.'='.$value);
$_SERVER['REQUEST_METHOD'] = $spec['post'] ? 'POST' : 'GET'; $_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['HTTP_HOST'] = 'upward.test';
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $_SERVER['REQUEST_URI'] = '/m/admin/plan-pay.php';
$_GET = $spec['get']; $_POST = $spec['post']; $_REQUEST = array_merge($_GET, $_POST); $_FILES = [];
require $spec['root'].'/m/inc/lib.php';
foreach ($spec['session'] as $key => $value) $_SESSION[$key] = $value;
chdir($spec['root'].'/m/admin');
require $spec['root'].'/m/admin/plan-pay.php';
PHP);
    $page = static function (string $who, string $role, array $get = [], array $post = [], ?string $token = null) use ($harness, $operators, $csrf): string {
        $spec = tempnam(sys_get_temp_dir(), 'ppp');
        file_put_contents($spec, json_encode(['root' => dirname(__DIR__), 'get' => $get, 'post' => $post ? $post + ['csrf' => $token ?? $csrf] : [],
            'session' => ['m_admin' => 1, 'm_admin_last_seen' => time(), 'm_admin_authenticated_at' => time(), 'm_admin_operator_id' => $who, 'm_admin_role' => $role, 'm_admin_email' => $who.'@example.test',
                'm_admin_session_version' => 1, 'm_csrf' => $csrf],
            'env' => ['APP_ENV' => 'test', 'APP_URL' => (string)getenv('APP_URL'), 'APP_SECRET' => (string)getenv('APP_SECRET'), 'ADMIN_OPERATORS_JSON' => $operators]], JSON_UNESCAPED_SLASHES));
        $out = [];
        exec(escapeshellarg(PHP_BINARY).' -d display_errors=1 '.escapeshellarg($harness).' '.escapeshellarg($spec).' 2>&1', $out);
        @unlink($spec);
        return implode("\n", $out);
    };
    $clean = static fn (string $html): bool => $html !== '' && !preg_match('/Fatal error|Warning:|Uncaught|Notice:|Deprecated:/', $html);
    $rid = (int)($rb['id'] ?? 0);
    $list = $page('pp-op-1', 'finance');
    pp_ok('page: the list shows the Friday, the dry-run banner and the settings', $rb !== null && $clean($list) && str_contains($list, 'Shadow: dry run, nothing is sent.') && str_contains($list, 'plan-pay.php?batch='.$rid)
        && str_contains($list, 'Fri 11 Dec 2426') && str_contains($list, 'Pay settings') && !str_contains($list, '—'), substr(strip_tags($list), 0, 400));
    $one = $page('pp-op-1', 'finance', ['batch' => (string)$rid]);
    pp_ok('page: one batch shows its lines, and Check for a built batch', $clean($one) && str_contains($one, 'PP-D') && str_contains($one, 'value="check"') && str_contains($one, '20000.00 / 1000.00 / 19000.00'), substr(strip_tags($one), 0, 400));
    $viewer = $page('pp-viewer', 'viewer', ['batch' => (string)$rid]);
    pp_ok('page: a viewer is turned away', str_contains($viewer, 'does not permit this admin route') && !str_contains($viewer, 'PP-D'), substr($viewer, 0, 200));
    $bad = $page('pp-op-1', 'finance', ['batch' => (string)$rid], ['action' => 'check', 'batch' => (string)$rid], 'wrong-token');
    pp_ok('page: a POST without the right CSRF token changes nothing', $clean($bad) && str_contains($bad, 'Your session expired') && plan_pay_batch($db, $rid)['status'] === 'built');
    $chk = $page('pp-op-1', 'finance', ['batch' => (string)$rid], ['action' => 'check', 'batch' => (string)$rid]);
    pp_ok('page: Check by a finance operator marks it checked, audited', $clean($chk) && plan_pay_batch($db, $rid)['status'] === 'checked' && plan_pay_batch($db, $rid)['checked_by'] === 'pp-op-1'
        && (int)pp_one($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='plan_pay.batch.{$rid}' AND changed_by='pp-op-1'") === 1, substr(strip_tags($chk), 0, 300));
    $same = $page('pp-op-1', 'finance', ['batch' => (string)$rid], ['action' => 'approve', 'batch' => (string)$rid]);
    $ok = $page('pp-op-2', 'finance', ['batch' => (string)$rid], ['action' => 'approve', 'batch' => (string)$rid]);
    pp_ok('page: the checker cannot approve; a second finance operator can', str_contains($same, 'different person approves') && $clean($ok) && plan_pay_batch($db, $rid)['status'] === 'approved'
        && plan_pay_batch($db, $rid)['approved_by'] === 'pp-op-2');
    $csvOut = $page('pp-op-2', 'finance', ['batch' => (string)$rid, 'download' => 'csv']);
    pp_ok('page: the bank file downloads as CSV with no PHP notices in it, paid lines only, and each download is audited', $clean($csvOut) && str_starts_with($csvOut, 'batch_ref,member_id,member_name') && str_contains($csvOut, 'PP-D') && !str_contains($csvOut, 'PP-A,')
        && (int)pp_one($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='plan_pay.batch.{$rid}' AND reason='bank file downloaded (dry run)' AND changed_by='pp-op-2'") === 1, substr($csvOut, 0, 300));
    $tax = $page('pp-op-1', 'finance', ['tax' => '2426-12']);
    pp_ok('page: the tax list of a month', $clean($tax) && str_contains($tax, 'Withholding tax, pay days in 2426-12') && str_contains($tax, 'PP-D') && str_contains($tax, '100000') === false && str_contains($tax, '1000.00'));
    $taxOut = $page('pp-op-1', 'finance', ['tax' => '2426-12', 'csv' => '1']);
    pp_ok('page: the tax list downloads as CSV with no PHP notices in it, and each download is audited', $clean($taxOut) && str_starts_with($taxOut, 'member_id,name,country,pay_day') && str_contains($taxOut, 'PP-D')
        && (int)pp_one($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='plan_pay.tax.2426_12' AND changed_by='pp-op-1' AND reason='tax list downloaded (dry run)'") === 1, substr($taxOut, 0, 300));
    $set = $page('pp-op-1', 'finance', [], ['action' => 'settings', 'min' => '5.00', 'holidays' => "2427-03-26", 'tax' => ['xq' => '5'], 'reason' => 'Good Friday 2027']);
    settings_all(true);
    pp_ok('page: settings saved by a named operator, audited', $clean($set) && str_contains($set, 'Pay settings saved') && plan_pay_holidays() === ['2427-03-26'] && (int)pp_one($db, "SELECT COUNT(*) FROM m_settings_audit WHERE setting_key='plan.pay_holidays' AND changed_by='pp-op-1' AND reason='Good Friday 2027'") === 1, substr(strip_tags($set), 0, 300));
    pp_setting($db, 'plan.pay_holidays', null);
    @unlink($harness);
    pp_clean_real($db);
}

/* ---------- 15. nothing reaches partners or v4 ---------- */
$after = $countWatched();
pp_ok('15. no row was written to payout requests, the ledger, balances, the email queue, or other plan families', $after === $before, json_encode([$before, $after]));
$db->begin_transaction();
try {
    notify_scan_payouts($db);
    $queued = (int)pp_one($db, "SELECT COUNT(*) FROM m_email_queue WHERE to_email LIKE '%@pay.test'");
} finally {
    $db->rollback();
}
pp_ok('15. the payout emails find nothing to send to the test partners', $queued === 0);

echo "\nplan_pay_integration_test: {$passes} passed, {$failures} failed\n";
exit($failures === 0 ? 0 : 1);
