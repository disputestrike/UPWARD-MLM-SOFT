<?php
declare(strict_types=1);
/*
 * Reward Plan Friday pay, the rules without a database (build step 8, m/inc/plan_pay.php): the pay day and the holiday
 * rule, the decision for one partner (minimum, refunds held back, no account, held, bank country off, owed), the local
 * amount and the tax line to the kobo, and the guard: the new files never name the payout, ledger, balance or email
 * tables, write only the two pay tables, and the page is finance or admin only.
 */
date_default_timezone_set('UTC');
$hash = password_hash('pay-test-password', PASSWORD_BCRYPT, ['cost' => 4]);
putenv('APP_ENV=test');
putenv('ADMIN_OPERATORS_JSON='.json_encode([['id' => 'finance-pay', 'email' => 'finance-pay@example.test', 'password_hash' => $hash, 'role' => 'finance']]));
require_once __DIR__.'/../m/admin/inc.php';
require_once __DIR__.'/../m/inc/plan_pay.php';

$fails = 0;
function pp(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? 'PASS' : 'FAIL').' - '.$name.($ok || $detail === '' ? '' : ' ['.$detail.']')."\n"; if (!$ok) $fails++; }
$rules = plan_engine_rules_default();

/* ---------- the pay day ---------- */
$cases = [
    ['2026-12-21 22:00:00', [], '2026-12-24', '25 Dec is a Friday: paid Thursday 24 Dec'],
    ['2026-12-28 22:00:00', [], '2026-12-31', '1 Jan 2027 is a Friday: paid Thursday 31 Dec (the month-end close)'],
    ['2027-01-04 22:00:00', [], '2027-01-08', 'an ordinary week is paid on the Friday'],
    ['2027-03-22 22:00:00', ['2027-03-26'], '2027-03-25', 'Good Friday: paid Thursday'],
    ['2027-03-22 22:00:00', ['2027-03-25', '2027-03-26'], '2027-03-24', 'Thursday and Friday closed: paid Wednesday'],
    ['2027-03-22 22:00:00', ['2027-03-23', '2027-03-24', '2027-03-25', '2027-03-26'], '2027-03-29', 'Tuesday to Friday all closed: the first working day after (Monday 29 Mar)'],
    ['2426-12-21 22:00:00', [], '2426-12-24', '400 years on the calendar repeats: Friday 25 Dec 2426 is a holiday too'],
];
foreach ($cases as [$close, $holidays, $want, $label]) {
    $got = plan_pay_day($close, $holidays, $rules);
    pp('pay day: '.$label, $got === $want, $got);
}
$bad = '';
try { plan_pay_day('2026-12-21 21:59:60', [], $rules); } catch (Throwable $e) { $bad = get_class($e); }
pp('a time that is not a real UTC time is refused (only stored closes reach the pay day)', $bad === 'PlanEngineInputError', $bad);
pp('25 Dec and 1 Jan are holidays every year, with an empty list', plan_pay_is_holiday('2031-12-25', []) && plan_pay_is_holiday('2032-01-01', []) && !plan_pay_is_holiday('2031-12-26', []));

/* ---------- one partner's Friday ---------- */
$ng = ['program' => true, 'rate' => '1000.0000'];
$d = plan_pay_decide(0, 499, 0, 'active', $ng, 500, 0);
pp('$4.99 waits: under the minimum, carried, nothing paid', $d['outcome'] === 'under_min' && $d['pay'] === 0 && $d['carry'] === 499, json_encode($d));
$d = plan_pay_decide(0, 500, 0, 'active', $ng, 500, 0);
pp('$5.00 is paid, nothing carried; 500 cents at 1000 = 500,000 kobo', $d['outcome'] === 'paid' && $d['pay'] === 500 && $d['carry'] === 0 && $d['gross'] === 500000 && $d['net'] === 500000, json_encode($d));
$d = plan_pay_decide(-900, 300, 0, 'active', $ng, 500, 0);
pp('a negative due is owed and carried as a debt, never paid as a negative', $d['outcome'] === 'owed' && $d['pay'] === 0 && $d['carry'] === -600 && $d['held'] === 0, json_encode($d));
$d = plan_pay_decide(400, 600, 0, 'active', null, 500, 0);
pp('no verified account: kept, never lost', $d['outcome'] === 'no_account' && $d['carry'] === 1000 && $d['pay'] === 0);
$d = plan_pay_decide(0, 1000, 0, null, $ng, 500, 0);
pp('no m_people row: no account, kept', $d['outcome'] === 'no_account' && $d['carry'] === 1000);
$d = plan_pay_decide(0, 1000, 0, 'suspended', $ng, 500, 0);
pp('an account that is not active is held, the money carried', $d['outcome'] === 'held' && $d['carry'] === 1000 && $d['pay'] === 0);
$d = plan_pay_decide(0, 1000, 0, 'active', ['program' => false, 'rate' => null], 500, 0);
pp('a bank account in a country that does not run the program waits', $d['outcome'] === 'bank_country_off' && $d['carry'] === 1000 && $d['pay'] === 0);
$d = plan_pay_decide(0, 2000, 0, 'active', $ng, 500, 500);
pp('5% tax on N20,000.00: gross 2,000,000, tax 100,000, net 1,900,000 kobo; the balance moves by the gross',
    $d['gross'] === 2000000 && $d['tax'] === 100000 && $d['net'] === 1900000 && $d['pay'] === 2000 && $d['carry'] === 0, json_encode($d));
$d = plan_pay_decide(0, 1000, 300, 'active', $ng, 500, 0);
pp('a refund found after the close is held back: pays 700, carries 300', $d['outcome'] === 'paid' && $d['pay'] === 700 && $d['held'] === 300 && $d['carry'] === 300 && $d['gross'] === 700000, json_encode($d));
$d = plan_pay_decide(0, 1000, 600, 'active', $ng, 500, 0);
pp('when what is left after the hold is under the minimum, it all waits', $d['outcome'] === 'under_min' && $d['pay'] === 0 && $d['carry'] === 1000 && $d['held'] === 600, json_encode($d));
$d = plan_pay_decide(0, 400, 900, 'active', $ng, 100, 0);
pp('the hold is never more than what is due', $d['held'] === 400 && $d['carry'] === 400);

/* ---------- rounding ---------- */
pp('local amount: half up at the kobo (333 cents at 1000.5 = 333,166.5 -> 333,167)', plan_pay_local_minor(333, '1000.5000') === 333167);
pp('local amount: 1 cent at 1000.5 = 1,000.5 -> 1,001; 1 cent at 0.0004 = 0.0004 -> 0', plan_pay_local_minor(1, '1000.5000') === 1001 && plan_pay_local_minor(1, '0.0004') === 0);
pp('local amount: big amounts stay exact (bcmath)', plan_pay_local_minor(123456789012, '1500.2500') === 185216047715253);
$bad = '';
try { plan_pay_local_minor(100, '1e3'); } catch (Throwable $e) { $bad = get_class($e); }
pp('a rate that is not a plain decimal is refused', $bad === 'InvalidArgumentException');
pp('tax: half up at the kobo, 0 when the rate is 0', plan_pay_tax_minor(333167, 750) === 24988 && plan_pay_tax_minor(10, 500) === 1 && plan_pay_tax_minor(9, 500) === 0 && plan_pay_tax_minor(500000, 0) === 0);
pp('tax rate: percent to basis points, clamped to 0..50, more than 2 decimals refused',
    plan_pay_tax_bp('5') === 500 && plan_pay_tax_bp('7.5') === 750 && plan_pay_tax_bp('7.25') === 725 && plan_pay_tax_bp(5) === 500 && plan_pay_tax_bp('80') === 5000
    && plan_pay_tax_bp('7.125') === null && plan_pay_tax_bp('-1') === null && plan_pay_tax_bp('abc') === null && plan_pay_tax_bp('0') === 0);
pp('money text without floats', plan_pay_money(941000) === '$9,410.00' && plan_pay_money(-1200) === '-$12.00' && plan_pay_money(5) === '$0.05'
    && plan_pay_minor_text(1900000) === '19000.00' && plan_pay_minor_text(-5) === '-0.05');
pp('the batch reference is fixed per family, close and mode and starts PLANDRY-',
    (bool)preg_match('/^PLANDRY-[A-F0-9]{16}$/', plan_pay_ref('f', '2026-12-21 22:00:00', 'dry_run')) && plan_pay_ref('f', '2026-12-21 22:00:00', 'dry_run') === plan_pay_ref('f', '2026-12-21 22:00:00', 'dry_run')
    && plan_pay_ref('f', '2026-12-21 22:00:00', 'dry_run') !== plan_pay_ref('g', '2026-12-21 22:00:00', 'dry_run'));
pp('outcomes: held is one of them; step 8 writes dry runs only', in_array('held', PLAN_PAY_OUTCOMES, true) && PLAN_PAY_MODE === 'dry_run');
pp('counts read as English: 1 partner, 2 partners, 2 dry-run batches', plan_pay_count(1, 'partner') === '1 partner' && plan_pay_count(2, 'partner') === '2 partners'
    && plan_pay_count(2, 'dry-run batch', 'dry-run batches') === '2 dry-run batches');
pp('the outcome labels are plain: account not active, bank in a country not paid yet', PLAN_PAY_LABELS['held'] === 'account not active' && PLAN_PAY_LABELS['bank_country_off'] === 'bank in a country not paid yet');
pp('no unused single-account lookup is left', !function_exists('plan_pay_account'));

/* ---------- the guard ---------- */
/* Every table a source writes: INSERT/REPLACE INTO t, UPDATE t, DELETE FROM t, the multi-table DELETE a FROM t, and the
   JOIN (and, for UPDATE, comma) targets of an UPDATE or DELETE. SELECT ... FOR UPDATE and ON DUPLICATE KEY UPDATE are
   not writes to another table. */
function pp_written_tables(string $src): array
{
    $out = [];
    preg_match_all('/(?<!FOR )(?<!KEY )\b(?:INSERT\s+(?:IGNORE\s+)?INTO|REPLACE\s+(?:INTO\s+)?|UPDATE\s+(?:LOW_PRIORITY\s+)?(?:IGNORE\s+)?|DELETE\s+(?:LOW_PRIORITY\s+)?(?:QUICK\s+)?(?:IGNORE\s+)?FROM\s+)`?(\w+)/i', $src, $m);
    array_push($out, ...$m[1]);
    preg_match_all('/\bDELETE\s+`?\w+`?(?:\s*,\s*`?\w+`?)*\s+FROM\s+`?(\w+)/i', $src, $m);
    array_push($out, ...$m[1]);
    preg_match_all('/(?<!FOR )(?<!KEY )\b(UPDATE|DELETE)\b(.{0,400}?)\b(?:SET|WHERE)\b/is', $src, $m, PREG_SET_ORDER);
    foreach ($m as $w) {
        preg_match_all(strtoupper($w[1]) === 'UPDATE' ? '/(?:\bJOIN|,)\s*`?(\w+)/i' : '/\b(?:JOIN|USING)\s+`?(\w+)/i', $w[2], $j);
        array_push($out, ...$j[1]);
    }
    return array_values(array_unique($out));
}
$sample = "DELETE l FROM m_compensation_ledger l WHERE 1; UPDATE m_plan_pay_lines l JOIN m_people p ON p.id=l.x SET p.status='x'; delete from m_email_queue where 1;
    UPDATE m_plan_pay_batches b, m_partner_facts f SET b.x=1 WHERE 1; DELETE b FROM m_plan_pay_batches b JOIN m_payout_profiles pr ON pr.id=b.x WHERE 1;
    INSERT INTO m_plan_pay_lines (a) VALUES (1) ON DUPLICATE KEY UPDATE a=1; SELECT * FROM m_plan_pay_batches WHERE id=1 FOR UPDATE";
$found = pp_written_tables($sample);
sort($found, SORT_STRING);
pp('the write guard finds multi-table and lowercase writes, not FOR UPDATE or ON DUPLICATE KEY UPDATE',
    $found === ['m_compensation_ledger', 'm_email_queue', 'm_partner_facts', 'm_payout_profiles', 'm_people', 'm_plan_pay_batches', 'm_plan_pay_lines'], implode(',', $found));
$files = ['m/inc/plan_pay.php', 'm/cron.d/49.5-plan-pay.php', 'm/admin/plan-pay.php', 'm/admin/modules/plan_pay.php'];
$hits = [];
$writes = [];
foreach ($files as $f) {
    $src = (string)file_get_contents(__DIR__.'/../'.$f);
    foreach (['m_compensation_payout_requests', 'm_compensation_ledger', 'm_compensation_balances', 'm_email_queue', 'notify_', 'mail_queue', 'mail_send', 'ops_alert', 'paystack', 'flutterwave'] as $name) {
        if (stripos($src, $name) !== false) $hits[] = $f.': '.$name;
    }
    foreach (pp_written_tables($src) as $table) if (!in_array($table, ['m_plan_pay_batches', 'm_plan_pay_lines'], true)) $writes[] = $f.': '.$table;
}
pp('the new files never name the payout, ledger, balance or email tables, nor send anything', $hits === [], implode('; ', $hits));
pp('the new files write only the two pay tables (settings go through setting_save and the audit trail)', $writes === [], implode('; ', $writes));
pp('the page is finance or admin only: a viewer, support or marketing operator cannot open it',
    admin_operator_route_allowed('plan-pay.php', 'finance') && admin_operator_route_allowed('plan-pay.php', 'admin')
    && !admin_operator_route_allowed('plan-pay.php', 'viewer') && !admin_operator_route_allowed('plan-pay.php', 'support') && !admin_operator_route_allowed('plan-pay.php', 'marketing'));
$page = (string)file_get_contents(__DIR__.'/../m/admin/plan-pay.php');
pp('every page action checks CSRF, a named finance or admin operator and no country limit',
    str_contains($page, "csrf_ok(\$_POST['csrf'] ?? '')") && str_contains($page, "admin_role_allows(['finance', 'admin'])") && str_contains($page, 'admin_country_limited()') && str_contains($page, 'http_response_code(403)'));
pp('the page says on every view that it is a dry run and nothing is sent', str_contains($page, 'Shadow: dry run, nothing is sent.') && !str_contains($page, '—'));
require_once __DIR__.'/../m/inc/cron_runner.php';
pp('the job runs after the weeks job and before the emails', (static function (): bool {
    $files = array_map('basename', glob(__DIR__.'/../m/cron.d/*.php') ?: []);
    sort($files, SORT_STRING);
    $i = array_search('49.5-plan-pay.php', $files, true);
    return $i !== false && $files[$i - 1] === '49-plan-weeks.php' && $files[$i + 1] === '50-notifications.php';
})());
pp('its failure lines reach the owner, its ordinary lines do not',
    count(cron_failure_lines(['Reward Plan pay: not built (x)', 'Reward Plan pay: comp.engine is live but live Friday pay is not built yet (steps 10-11); dry run only, nothing is paid',
        'Reward Plan pay (dry run, nothing is sent): nothing new', 'Reward Plan pay: off (comp.engine is v4)', 'Reward Plan pay: 2 older closes have no batch. Their money is in what the next Friday brings forward.'])) === 2);

echo $fails === 0 ? "plan_pay_test: all passed\n" : "plan_pay_test: {$fails} failed\n";
exit($fails === 0 ? 0 : 1);
