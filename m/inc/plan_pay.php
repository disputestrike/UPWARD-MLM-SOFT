<?php
declare(strict_types=1);

/*
 * REWARD PLAN FRIDAY PAY, AS A DRY RUN (build step 8, 19 December 2026). Each stored close's Friday gets one batch:
 * for every partner, the money brought forward from earlier Fridays plus this Friday's credit (revision 1 of the close's
 * week, plus the corrections paid with that close) is what is due. Due of $5 or more is paid to a verified bank account
 * in a country that runs the program, at the pay rate in force at the close, with the withholding-tax line split off;
 * everything else is carried to the next Friday and never lost. Two finance people check and approve a batch, and a bank
 * file in the payout-file layout can be downloaded. Nothing is sent and nobody is paid: step 8 writes only
 * m_plan_pay_batches, m_plan_pay_lines and the settings audit trail. v4 keeps paying partners. Live pay is steps 10-11.
 *
 * The money rules, as the code applies them:
 *   - brought(C) = every revision-1 line of the closes from plan.first_close to C-7, plus every correction paid with
 *     those closes (for weeks from plan.first_close on), less what APPROVED batches before C paid. A batch still built
 *     or checked when the next Friday's batch is built is superseded: it paid nothing, so its money flows on.
 *   - credit(C) = week (revision-1 lines of C) + corrections (pay_close = C). Revision 1 plus every correction is the
 *     current week, so a close reworked before its Friday is paid once: revision 1 now, the difference a Friday later.
 *   - A refund found between the close and pay day (corrections for a later Friday that already exist and take money
 *     back in all, netted per partner and Friday) is not paid that Friday: it is held back and carried, and taken when
 *     the correction reaches its own Friday. Check builds again, so a refund found before the check is held too, and
 *     Approve refuses a batch when one has appeared since.
 *   - Due below zero is owed and taken from later Fridays. Due below the minimum waits. No m_people row, or no verified
 *     account, waits. A person whose account is not active is held. An account in a country that does not run the
 *     program waits for the owner's decision. Money is never dropped.
 */

require_once __DIR__.'/plan_loader.php';
require_once __DIR__.'/plan_weeks.php';

const PLAN_PAY_SYSTEM = 'system:plan-pay';
const PLAN_PAY_OUTCOMES = ['paid', 'under_min', 'no_account', 'held', 'bank_country_off', 'owed'];
const PLAN_PAY_MODE = 'dry_run';
const PLAN_PAY_MIN_DEFAULT = 500;
const PLAN_PAY_TAX_MAX = 50;
const PLAN_PAY_HOLIDAYS_MAX = 100;
const PLAN_PAY_FIXED_HOLIDAYS = ['12-25', '01-01'];
/* ISO 4217 currencies whose minor unit is not 1/100: a payable country must use a currency with 2 decimals. */
const PLAN_PAY_NOT_TWO_DECIMALS = ['BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'UYI', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
    'BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND', 'CLF', 'UYW'];
const PLAN_PAY_LABELS = ['paid' => 'paid', 'under_min' => 'under the minimum', 'no_account' => 'no bank account', 'held' => 'account not active',
    'bank_country_off' => 'bank in a country not paid yet', 'owed' => 'owed'];

/* ------------------------------------------------------------------ pure rules */

/* "$1,234.50" or "-$12.00" from integer cents, with no float. */
function plan_pay_money(int $cents): string
{
    $c = abs($cents);
    $whole = (string)intdiv($c, 100);
    $grouped = strrev(implode(',', str_split(strrev($whole), 3)));
    return ($cents < 0 ? '-$' : '$').$grouped.'.'.str_pad((string)($c % 100), 2, '0', STR_PAD_LEFT);
}

/* "1 partner", "2 partners". */
function plan_pay_count(int $n, string $one, string $many = ''): string
{
    return $n.' '.($n === 1 ? $one : ($many !== '' ? $many : $one.'s'));
}

/* Minor units (kobo, cents) as a plain decimal: 1900000 -> "19000.00". */
function plan_pay_minor_text(int $minor): string
{
    $m = abs($minor);
    return ($minor < 0 ? '-' : '').intdiv($m, 100).'.'.str_pad((string)($m % 100), 2, '0', STR_PAD_LEFT);
}

function plan_pay_weekday(string $date): int
{
    return (int)gmdate('N', plan_engine_ts($date.' 00:00:00'));
}

function plan_pay_shift_day(string $date, int $days): string
{
    return gmdate('Y-m-d', plan_engine_ts($date.' 00:00:00') + $days * 86400);
}

/* A Lagos date is a holiday: on the list, or 25 December or 1 January (built in every year, cannot be removed). */
function plan_pay_is_holiday(string $lagosDate, array $holidays): bool
{
    return in_array($lagosDate, $holidays, true) || in_array(substr($lagosDate, 5), PLAN_PAY_FIXED_HOLIDAYS, true);
}

function plan_pay_closed_day(string $date, array $holidays): bool
{
    return plan_pay_weekday($date) >= 6 || plan_pay_is_holiday($date, $holidays);
}

/*
 * The pay day of a close (a Lagos date): the Friday after it, or when that is a holiday the working day before, stepping
 * back past weekends and holidays but never to the close's own Monday. When Tuesday to Friday are all closed, the first
 * working day after the Friday.
 */
function plan_pay_day(string $closeUtc, array $holidays, array $rules): string
{
    $closeTs = plan_engine_ts($closeUtc);
    $monday = plan_engine_lagos_date($closeTs, $rules);
    $friday = plan_engine_lagos_date($closeTs + 4 * 86400, $rules);
    $d = $friday;
    while (plan_pay_closed_day($d, $holidays)) {
        $d = plan_pay_shift_day($d, -1);
        if ($d <= $monday) {
            $d = plan_pay_shift_day($friday, 1);
            while (plan_pay_closed_day($d, $holidays)) $d = plan_pay_shift_day($d, 1);
            break;
        }
    }
    return $d;
}

/* USD cents x local currency per $1 = local minor units, rounded half up to a whole unit (bcmath, never a float). */
function plan_pay_local_minor(int $cents, string $rate): int
{
    if (!preg_match('/^\d{1,10}(\.\d{1,4})?$/', $rate)) throw new InvalidArgumentException("bad pay rate: {$rate}");
    $exact = bcmul((string)abs($cents), $rate, 4);
    $minor = (int)bcadd($exact, '0.5', 0);
    return $cents < 0 ? -$minor : $minor;
}

/* Withholding on a local gross, in basis points (500 = 5%), rounded half up to the kobo. */
function plan_pay_tax_minor(int $grossMinor, int $bp): int
{
    if ($bp <= 0 || $grossMinor <= 0) return 0;
    return intdiv($grossMinor * $bp + 5000, 10000);
}

/* A tax percent as basis points: clamped to 0..50; null when it is not a number or has more than 2 decimals. */
function plan_pay_tax_bp($pct): ?int
{
    if (is_int($pct)) $pct = (string)$pct;
    if (is_float($pct)) $pct = rtrim(rtrim(sprintf('%.6F', $pct), '0'), '.');
    if (!is_string($pct) || !preg_match('/^\d{1,3}(\.\d{1,2})?$/', trim($pct))) return null;
    $value = max(0.0, min((float)PLAN_PAY_TAX_MAX, (float)trim($pct)));
    return (int)round($value * 100);
}

/*
 * One partner's Friday. $heldBack: refunds found since the close for a later Friday (kept back, carried). $personStatus:
 * m_people.status, null when the partner has no m_people row. $account: null when no verified account, else
 * ['program' => the account's country runs the program, 'rate' => pay rate at the close (needed when paid)].
 * Returns outcome, due, held, pay, carry and, when paid, gross/tax/net in local minor units.
 */
function plan_pay_decide(int $brought, int $credit, int $heldBack, ?string $personStatus, ?array $account, int $minCents, int $taxBp): array
{
    $due = $brought + $credit;
    $out = ['outcome' => '', 'due' => $due, 'held' => 0, 'pay' => 0, 'carry' => $due, 'gross' => 0, 'tax' => 0, 'net' => 0];
    if ($due < 0) return ['outcome' => 'owed'] + $out;
    $held = min(max($heldBack, 0), $due);
    $out['held'] = $held;
    if ($due - $held < $minCents) return ['outcome' => 'under_min'] + $out;
    if ($personStatus === null) return ['outcome' => 'no_account'] + $out;
    if ($personStatus !== 'active') return ['outcome' => 'held'] + $out;
    if ($account === null) return ['outcome' => 'no_account'] + $out;
    if (($account['program'] ?? false) !== true) return ['outcome' => 'bank_country_off'] + $out;
    $pay = $due - $held;
    $gross = plan_pay_local_minor($pay, (string)($account['rate'] ?? ''));
    $tax = plan_pay_tax_minor($gross, $taxBp);
    return ['outcome' => 'paid', 'pay' => $pay, 'carry' => $held, 'gross' => $gross, 'tax' => $tax, 'net' => $gross - $tax] + $out;
}

function plan_pay_ref(string $family, string $payClose, string $mode): string
{
    return 'PLANDRY-'.strtoupper(substr(hash('sha256', $family.'|'.$payClose.'|'.$mode), 0, 16));
}

/* ------------------------------------------------------------------ settings */

function plan_pay_min_cents(): int
{
    return (int)setting_float('plan.pay_min_cents', PLAN_PAY_MIN_DEFAULT, 100, 100000);
}

/* The holiday list as saved: valid Y-m-d dates only, sorted (25 Dec and 1 Jan are added by plan_pay_is_holiday). */
function plan_pay_holidays(): array
{
    $raw = setting('plan.pay_holidays', []);
    $out = [];
    foreach (is_array($raw) ? $raw : [] as $d) {
        if (is_string($d) && plan_pay_valid_date($d)) $out[$d] = true;
    }
    $list = array_keys($out);
    sort($list, SORT_STRING);
    return array_slice($list, 0, PLAN_PAY_HOLIDAYS_MAX);
}

function plan_pay_valid_date(string $d): bool
{
    $x = DateTimeImmutable::createFromFormat('!Y-m-d', $d, new DateTimeZone('UTC'));
    return $x !== false && $x->format('Y-m-d') === $d;
}

/* The tax rate set for a country, in basis points; a saved value that is not a percent with at most 2 decimals stops
   the build rather than paying with no tax. */
function plan_pay_tax_bp_for(string $cc): int
{
    $bp = plan_pay_tax_bp(setting('plan.pay_tax_pct.'.strtolower($cc), '0'));
    if ($bp === null) throw new DomainException('The tax setting plan.pay_tax_pct.'.strtolower($cc).' is not a percent with at most 2 decimals.');
    return $bp;
}

/*
 * Save the pay settings present in $in: 'min' (dollars, "5" or "5.00"), 'tax' ([cc => percent, up to 2 decimals,
 * 0 to 50]), 'holidays' (Lagos dates, one per line). One named person and the audit trail (setting_save).
 */
function plan_pay_settings_save(mysqli $db, array $in, string $operator, string $reason): array
{
    $operator = trim($operator);
    $reason = trim($reason);
    if ($operator === '' || $operator === PLAN_PAY_SYSTEM) return ['ok' => false, 'message' => 'A named finance or admin operator is required.'];
    if (mb_strlen($reason) < 3) return ['ok' => false, 'message' => 'Give a reason for the change (at least 3 characters).'];
    $values = [];
    if (array_key_exists('min', $in)) {
        $raw = trim((string)$in['min']);
        if (!preg_match('/^(\d{1,4})(?:\.(\d{1,2}))?$/', $raw, $m)) return ['ok' => false, 'message' => 'Enter the minimum in dollars, for example 5.00.'];
        $cents = (int)$m[1] * 100 + (int)str_pad($m[2] ?? '', 2, '0');
        if ($cents < 100 || $cents > 100000) return ['ok' => false, 'message' => 'The minimum must be from $1.00 to $1,000.00.'];
        $values['plan.pay_min_cents'] = $cents;
    }
    if (array_key_exists('tax', $in)) {
        $program = array_filter(plan_pay_countries($db), static fn ($c) => $c['program']);
        foreach ((array)$in['tax'] as $cc => $pct) {
            $cc = strtolower(trim((string)$cc));
            if (!preg_match('/^[a-z]{2}$/', $cc) || !isset($program[strtoupper($cc)])) return ['ok' => false, 'message' => 'A tax rate can be set only for a country that runs the program.'];
            $text = trim((string)$pct);
            if ($text === '') $text = '0';
            if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $text) || (float)$text > PLAN_PAY_TAX_MAX) {
                return ['ok' => false, 'message' => 'Tax for '.strtoupper($cc).' must be from 0 to '.PLAN_PAY_TAX_MAX.' percent, with at most 2 decimals.'];
            }
            $values['plan.pay_tax_pct.'.$cc] = $text;
        }
    }
    if (array_key_exists('holidays', $in)) {
        $parts = preg_split('/[\s,]+/', trim((string)$in['holidays'])) ?: [];
        $list = [];
        foreach ($parts as $d) {
            if ($d === '') continue;
            if (!plan_pay_valid_date($d)) return ['ok' => false, 'message' => 'Holidays are dates like 2027-03-26, one per line. "'.substr($d, 0, 20).'" is not one.'];
            $list[$d] = true;
        }
        if (count($list) > PLAN_PAY_HOLIDAYS_MAX) return ['ok' => false, 'message' => 'List at most '.PLAN_PAY_HOLIDAYS_MAX.' holidays.'];
        $list = array_keys($list);
        sort($list, SORT_STRING);
        $values['plan.pay_holidays'] = $list;
    }
    if (!$values) return ['ok' => false, 'message' => 'Nothing to save.'];
    try {
        foreach ($values as $key => $value) setting_save($db, $key, $value, $operator, $reason);
    } catch (Throwable $error) {
        return ['ok' => false, 'message' => 'Could not save the settings.'];
    }
    return ['ok' => true, 'message' => 'Pay settings saved. Built batches keep the settings they were built with until they are built again.'];
}

/* ------------------------------------------------------------------ reading */

function plan_pay_ready(mysqli $db): bool
{
    $q = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('m_plan_pay_batches','m_plan_pay_lines')");
    return $q && (int)$q->fetch_row()[0] === 2;
}

/* The close pay starts from: plan.first_close (step 10 decides the switch close). */
function plan_pay_from_close(array $rules): ?string
{
    return plan_loader_first_close($rules);
}

/* Seconds the database session's clock is ahead of UTC (changed_at and verified_at use it; db() sets no time zone). */
function plan_pay_db_offset(mysqli $db): int
{
    return (int)plan_loader_rows($db, 'SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), NOW()) s')[0]['s'];
}

/* Every country: code => [currency, commission_rate, program], read fresh. */
function plan_pay_countries(mysqli $db): array
{
    $out = [];
    foreach (plan_loader_rows($db, 'SELECT country_code, currency, commission_rate, enabled, brand_partner_program FROM m_countries') as $r) {
        $out[strtoupper((string)$r['country_code'])] = ['currency' => strtoupper((string)$r['currency']), 'rate' => (string)$r['commission_rate'],
            'program' => (int)$r['enabled'] === 1 && (int)$r['brand_partner_program'] === 1];
    }
    return $out;
}

/*
 * The pay rate in force at the close for a country: [rate, source]. The newest m_country_rate_history row at or before
 * the close (in the database's clock); else the old rate on the first row after it; else the country's rate now (the
 * seeded countries have no history). [null, ''] when the country is unknown.
 */
function plan_pay_rate_at(mysqli $db, string $cc, string $closeUtc, ?int $offset = null): array
{
    $offset ??= plan_pay_db_offset($db);
    $at = plan_engine_utc(plan_engine_ts($closeUtc) + $offset);
    $cc = strtoupper($cc);
    $before = plan_loader_rows($db, 'SELECT id, commission_rate FROM m_country_rate_history WHERE country_code=? AND changed_at<=? ORDER BY changed_at DESC, id DESC LIMIT 1', 'ss', [$cc, $at]);
    if ($before) return [(string)$before[0]['commission_rate'], 'history:'.$before[0]['id']];
    $after = plan_loader_rows($db, 'SELECT id, old_commission_rate FROM m_country_rate_history WHERE country_code=? AND changed_at>? ORDER BY changed_at, id LIMIT 1', 'ss', [$cc, $at]);
    if ($after && $after[0]['old_commission_rate'] !== null) return [(string)$after[0]['old_commission_rate'], 'history-old:'.$after[0]['id']];
    $now = plan_loader_rows($db, 'SELECT commission_rate FROM m_countries WHERE country_code=?', 's', [$cc]);
    return $now ? [(string)$now[0]['commission_rate'], 'country'] : [null, ''];
}

/* The verified bank account of each person (the newest verified, as payout_profile_verified() picks it): person_ref =>
   [id, country_code, account_number, last4]. */
function plan_pay_accounts(mysqli $db, array $personRefs): array
{
    $out = [];
    $rows = plan_loader_in($db, "SELECT id, person_ref, country_code, account_number FROM m_payout_profiles WHERE status='verified' AND person_ref IN (?)
        ORDER BY person_ref, verified_at DESC, id DESC", array_map('strval', $personRefs));
    foreach ($rows as $r) {
        $ref = (string)$r['person_ref'];
        if (isset($out[$ref])) continue;
        $digits = (string)$r['account_number'];
        $out[$ref] = ['id' => (int)$r['id'], 'country_code' => strtoupper((string)$r['country_code']), 'last4' => substr($digits, -4)];
    }
    return $out;
}

/* Each partner's person: KEY => [person_ref, status]; a partner with no m_people row is left out. */
function plan_pay_people(mysqli $db, array $participants): array
{
    $out = [];
    foreach (plan_loader_in($db, 'SELECT f.member_id, p.person_ref, p.status FROM m_partner_facts f JOIN m_people p ON p.id=f.person_id WHERE f.member_id IN (?)', array_map('strval', $participants)) as $r) {
        $out[plan_loader_key((string)$r['member_id'])] = ['person_ref' => (string)$r['person_ref'], 'status' => (string)$r['status']];
    }
    return $out;
}

function plan_pay_batch(mysqli $db, int $id): ?array
{
    return plan_loader_rows($db, 'SELECT * FROM m_plan_pay_batches WHERE id=?', 'i', [$id])[0] ?? null;
}

function plan_pay_latest(mysqli $db, string $family, string $mode = PLAN_PAY_MODE): ?array
{
    return plan_loader_rows($db, 'SELECT * FROM m_plan_pay_batches WHERE plan_family=? AND mode=? ORDER BY pay_close DESC LIMIT 1', 'ss', [$family, $mode])[0] ?? null;
}

/*
 * Refunds found since close C for a later Friday, per partner: for each later pay close, what its corrections take back
 * in all (a rework that only moves money between ways, or takes back and gives again, nets to nothing and holds nothing).
 */
function plan_pay_held(mysqli $db, string $family, string $from, string $payClose): array
{
    $out = [];
    foreach (plan_loader_rows($db, 'SELECT participant_id, SUM(GREATEST(0, -n)) held FROM (SELECT participant_id, pay_close, SUM(cents) n FROM m_plan_corrections
        WHERE plan_family=? AND for_close>=? AND pay_close>? GROUP BY participant_id, pay_close) x GROUP BY participant_id', 'sss', [$family, $from, $payClose]) as $r) {
        if ((int)$r['held'] > 0) $out[(string)$r['participant_id']] = (int)$r['held'];
    }
    return $out;
}

/*
 * What close C's Friday is built from: per partner [week, correction, brought, held], plus the refusals. Read with no
 * lock of its own (the caller holds the weeks lock). $prev: the batch of C-7 when there is one (for the chain check).
 */
function plan_pay_inputs(mysqli $db, string $family, string $from, string $payClose, string $mode, ?array $prev = null): array
{
    $problems = [];
    $prevClose = plan_engine_utc(plan_engine_ts($payClose) - 7 * 86400);
    if (plan_engine_ts($payClose) < plan_engine_ts($from)) $problems[] = "The close of {$payClose} is before the plan's first close {$from}.";
    $current = plan_loader_rows($db, 'SELECT id FROM m_plan_weeks WHERE plan_family=? AND current_close=?', 'ss', [$family, $payClose]);
    $rev1 = plan_loader_rows($db, 'SELECT id, close_at, calculated_at FROM m_plan_weeks WHERE plan_family=? AND revision=1 AND close_at>=? AND close_at<=? ORDER BY close_at', 'sss', [$family, $from, $payClose]);
    $week = null;
    foreach ($rev1 as $r) if ((string)$r['close_at'] === $payClose) $week = $r;
    if (!$current || $week === null) $problems[] = "The close of {$payClose} is not stored yet.";
    $want = intdiv(plan_engine_ts($payClose) - plan_engine_ts($from), 7 * 86400) + 1;
    if ($want > 0 && count($rev1) !== $want) $problems[] = 'A close between '.$from.' and '.$payClose.' is missing from the stored weeks.';
    $people = [];
    $add = static function (string $who, string $field, int $cents) use (&$people): void {
        $people[$who] ??= ['week' => 0, 'correction' => 0, 'brought' => 0, 'held' => 0];
        $people[$who][$field] += $cents;
    };
    foreach (plan_loader_rows($db, 'SELECT l.participant_id, SUM(IF(w.close_at=?, l.cents, 0)) wk, SUM(IF(w.close_at<?, l.cents, 0)) past
        FROM m_plan_week_lines l JOIN m_plan_weeks w ON w.id=l.week_id
        WHERE w.plan_family=? AND w.revision=1 AND w.close_at>=? AND w.close_at<=? GROUP BY l.participant_id', 'sssss', [$payClose, $payClose, $family, $from, $payClose]) as $r) {
        $add((string)$r['participant_id'], 'week', (int)$r['wk']);
        $add((string)$r['participant_id'], 'brought', (int)$r['past']);
    }
    foreach (plan_loader_rows($db, 'SELECT participant_id, SUM(IF(pay_close=?, cents, 0)) now_c, SUM(IF(pay_close<?, cents, 0)) past
        FROM m_plan_corrections WHERE plan_family=? AND for_close>=? GROUP BY participant_id', 'ssss', [$payClose, $payClose, $family, $from]) as $r) {
        $add((string)$r['participant_id'], 'correction', (int)$r['now_c']);
        $add((string)$r['participant_id'], 'brought', (int)$r['past']);
    }
    foreach (plan_pay_held($db, $family, $from, $payClose) as $who => $cents) $add((string)$who, 'held', $cents);
    foreach (plan_loader_rows($db, "SELECT l.participant_id, SUM(l.pay_cents) paid FROM m_plan_pay_lines l JOIN m_plan_pay_batches b ON b.id=l.batch_id
        WHERE b.plan_family=? AND b.mode=? AND b.status='approved' AND b.pay_close<? GROUP BY l.participant_id", 'sss', [$family, $mode, $payClose]) as $r) {
        $add((string)$r['participant_id'], 'brought', -(int)$r['paid']);
    }
    /* the books chain: what this Friday brings forward is what the Friday before carried (approved) or was due (superseded) */
    if ($prev !== null && (string)$prev['pay_close'] === $prevClose) {
        $field = (string)$prev['status'] === 'approved' ? 'carry_cents' : 'due_cents';
        $expect = [];
        foreach (plan_loader_rows($db, "SELECT participant_id, {$field} v FROM m_plan_pay_lines WHERE batch_id=?", 'i', [(int)$prev['id']]) as $r) {
            if ((int)$r['v'] !== 0) $expect[plan_loader_key((string)$r['participant_id'])] = (int)$r['v'];
        }
        $have = [];
        foreach ($people as $who => $p) if ($p['brought'] !== 0) $have[plan_loader_key((string)$who)] = $p['brought'];
        ksort($expect, SORT_STRING);
        ksort($have, SORT_STRING);
        if ($expect !== $have) {
            $bad = [];
            foreach (array_unique(array_merge(array_map('strval', array_keys($expect)), array_map('strval', array_keys($have)))) as $k) {
                if (($expect[$k] ?? 0) !== ($have[$k] ?? 0)) $bad[] = $k;
            }
            $problems[] = 'The books do not chain for '.plan_pay_count(count($bad), 'partner').': what they bring forward is not what the Friday before carried or was due (the close of '.$prevClose.').';
        }
    }
    return ['people' => $people, 'week' => $week, 'problems' => $problems];
}

/* ------------------------------------------------------------------ building */

function plan_pay_audit(mysqli $db, int $batchId, array $what, string $operator, string $reason): void
{
    if (!settings_audit_record($db, 'plan_pay.batch.'.$batchId, null, $what, $operator, $reason)) throw new RuntimeException('plan_pay_audit_failed');
}

/* Build (or build again) close C's dry-run batch. Takes the weeks lock (waits up to 60 seconds). */
function plan_pay_build(mysqli $db, string $family, string $payClose, string $operator, array $rules, string $nowUtc): array
{
    if (!plan_weeks_lock($db, 60)) return ['ok' => false, 'message' => 'A Reward Plan weeks run is working; try again in a minute.'];
    try {
        return plan_pay_build_locked($db, $family, $payClose, $operator, $rules, $nowUtc, $operator === PLAN_PAY_SYSTEM ? 'build' : 'rebuild');
    } finally {
        plan_weeks_unlock($db);
    }
}

/*
 * $as: 'build' (a close with no batch yet), 'rebuild' (an operator builds the latest batch again: built_by is them) or
 * 'check' (the latest batch is built again and marked checked: built_by stays). All in one transaction.
 */
function plan_pay_build_locked(mysqli $db, string $family, string $payClose, string $operator, array $rules, string $nowUtc, string $as): array
{
    $operator = substr(trim($operator), 0, 110);
    if ($operator === '') return ['ok' => false, 'message' => 'A named operator is required.'];
    if (!plan_pay_ready($db) || !plan_weeks_ready($db)) return ['ok' => false, 'message' => 'The pay tables are not there yet (migration 20261219_102).'];
    $from = plan_pay_from_close($rules);
    if ($from === null) return ['ok' => false, 'message' => 'plan.first_close is not set.'];
    $mode = PLAN_PAY_MODE;
    settings_all(true);
    $db->begin_transaction();
    try {
        $existing = plan_loader_rows($db, 'SELECT * FROM m_plan_pay_batches WHERE plan_family=? AND pay_close=? AND mode=? FOR UPDATE', 'sss', [$family, $payClose, $mode])[0] ?? null;
        if ($as === 'build' && $existing) throw new DomainException('The batch for the close of '.$payClose.' is already built.');
        if ($as !== 'build' && (!$existing || (string)$existing['status'] !== 'built')) throw new DomainException('Only a batch that is built (not checked, approved or superseded) can be built again.');
        /* both batch rows are locked before the first plain read, so the snapshot the inputs are read from is taken after
           an Approve of the Friday before has committed */
        $prevClose = plan_engine_utc(plan_engine_ts($payClose) - 7 * 86400);
        $prev = plan_loader_rows($db, 'SELECT * FROM m_plan_pay_batches WHERE plan_family=? AND mode=? AND pay_close<? ORDER BY pay_close DESC LIMIT 1 FOR UPDATE', 'sss', [$family, $mode, $payClose])[0] ?? null;
        $later = plan_loader_rows($db, 'SELECT id FROM m_plan_pay_batches WHERE plan_family=? AND mode=? AND pay_close>? LIMIT 1', 'sss', [$family, $mode, $payClose]);
        if ($later) throw new DomainException('A later Friday is already built. Only the latest batch can be built again.');
        if ($prev && (string)$prev['pay_close'] !== $prevClose) throw new DomainException('The Friday of the close of '.$prevClose.' has no batch. Fridays are built in order.');
        $superseded = false;
        if ($prev && in_array((string)$prev['status'], ['built', 'checked'], true)) {
            $prevId = (int)$prev['id'];
            $off = $db->prepare("UPDATE m_plan_pay_batches SET status='superseded' WHERE id=? AND status IN ('built','checked')");
            $off->bind_param('i', $prevId);
            if (!$off->execute() || $off->affected_rows !== 1) throw new RuntimeException('plan_pay_supersede_failed');
            plan_pay_audit($db, $prevId, ['status' => 'superseded', 'by_close' => $payClose], PLAN_PAY_SYSTEM, 'superseded: not approved before the next Friday was built; its money is carried to that Friday');
            $prev['status'] = 'superseded';
            $superseded = true;
        }
        $in = plan_pay_inputs($db, $family, $from, $payClose, $mode, $prev);
        if ($in['problems']) throw new DomainException(implode(' ', $in['problems']));
        $people = array_filter($in['people'], static fn ($p) => $p['brought'] !== 0 || $p['week'] + $p['correction'] !== 0);
        ksort($people, SORT_STRING);
        $persons = plan_pay_people($db, array_map('strval', array_keys($people)));
        $accounts = plan_pay_accounts($db, array_values(array_unique(array_column($persons, 'person_ref'))));
        $countries = plan_pay_countries($db);
        $offset = plan_pay_db_offset($db);
        $min = plan_pay_min_cents();
        $holidays = plan_pay_holidays();
        $rates = [];
        $taxes = [];
        $lines = [];
        $summary = ['outcomes' => array_fill_keys(PLAN_PAY_OUTCOMES, ['count' => 0, 'cents' => 0]), 'currencies' => [], 'held_cents' => 0, 'lines' => 0];
        foreach ($people as $who => $p) {
            $who = (string)$who;
            $person = $persons[plan_loader_key($who)] ?? null;
            $acct = $person ? ($accounts[$person['person_ref']] ?? null) : null;
            $cc = $acct['country_code'] ?? '';
            $country = $cc !== '' ? ($countries[$cc] ?? null) : null;
            $decideAccount = null;
            $rate = null;
            $source = '';
            if ($acct !== null) {
                $program = $country !== null && $country['program'];
                if ($program) {
                    if (in_array($country['currency'], PLAN_PAY_NOT_TWO_DECIMALS, true) || !preg_match('/^[A-Z]{3}$/', $country['currency'])) {
                        throw new DomainException('The program country '.$cc.' pays in '.$country['currency'].', which does not have 2 decimals. Friday pay handles 2-decimal currencies only.');
                    }
                    $rates[$cc] ??= plan_pay_rate_at($db, $cc, $payClose, $offset);
                    [$rate, $source] = $rates[$cc];
                    if ($rate === null) throw new DomainException('There is no pay rate for '.$cc.'.');
                }
                $decideAccount = ['program' => $program, 'rate' => $rate];
            }
            $taxBp = 0;
            if ($rate !== null) $taxBp = $taxes[$cc] ??= plan_pay_tax_bp_for($cc);
            $d = plan_pay_decide($p['brought'], $p['week'] + $p['correction'], $p['held'], $person['status'] ?? null, $decideAccount, $min, $taxBp);
            $paid = $d['outcome'] === 'paid';
            $lines[] = [$who, $p['brought'], $p['week'], $p['correction'], $p['week'] + $p['correction'], $d['due'], $d['held'], $d['pay'], $d['carry'], $d['outcome'],
                $cc, $country['currency'] ?? '', $paid ? $rate : null, $paid ? $source : '', $paid ? $taxBp : 0, $d['gross'], $d['tax'], $d['net'],
                $acct['id'] ?? null, $acct['last4'] ?? ''];
            $summary['outcomes'][$d['outcome']]['count']++;
            $summary['outcomes'][$d['outcome']]['cents'] += $paid ? $d['pay'] : $d['carry'];
            $summary['held_cents'] += $d['held'];
            if ($paid) {
                $cur = (string)$country['currency'];
                $summary['currencies'][$cur] ??= ['count' => 0, 'gross_minor' => 0, 'tax_minor' => 0, 'net_minor' => 0];
                $summary['currencies'][$cur]['count']++;
                $summary['currencies'][$cur]['gross_minor'] += $d['gross'];
                $summary['currencies'][$cur]['tax_minor'] += $d['tax'];
                $summary['currencies'][$cur]['net_minor'] += $d['net'];
            }
        }
        $summary['lines'] = count($lines);
        /* older closes with no batch (their money is in brought): counted so the job says so once, when the number changes */
        $summary['skipped_closes'] = (int)plan_loader_rows($db, 'SELECT COUNT(*) n FROM m_plan_weeks w WHERE w.plan_family=? AND w.is_current=1 AND w.close_at>=? AND w.close_at<?
            AND NOT EXISTS (SELECT 1 FROM m_plan_pay_batches b WHERE b.plan_family=w.plan_family AND b.pay_close=w.close_at AND b.mode=?)', 'ssss', [$family, $from, $payClose, $mode])[0]['n'];
        $prevSkipped = $prev ? (int)((json_decode((string)$prev['summary_json'], true) ?: [])['skipped_closes'] ?? 0) : 0;
        $payDay = plan_pay_day($payClose, $holidays, $rules);
        $friday = plan_engine_lagos_date(plan_engine_ts($payClose) + 4 * 86400, $rules);
        $summary['friday'] = $friday;
        $summary['moved'] = $payDay === $friday ? '' : (plan_pay_is_holiday($friday, $holidays) ? 'holiday' : 'weekend');
        $summaryJson = json_encode($summary, PLAN_LOADER_JSON);
        $holidaysJson = json_encode($holidays, PLAN_LOADER_JSON);
        $engine = plan_engine_mode();
        $weekId = (int)$in['week']['id'];
        $calculated = (string)$in['week']['calculated_at'];
        if (!$existing) {
            $ref = plan_pay_ref($family, $payClose, $mode);
            $ins = $db->prepare("INSERT INTO m_plan_pay_batches (batch_ref,plan_family,pay_close,mode,pay_day,status,close_week_id,close_calculated_at,from_close,engine_mode,min_cents,holidays_json,summary_json,build_no,built_by,built_at)
                VALUES (?,?,?,?,?,'built',?,?,?,?,?,?,?,1,?,?)");
            $ins->bind_param('sssssisssissss', $ref, $family, $payClose, $mode, $payDay, $weekId, $calculated, $from, $engine, $min, $holidaysJson, $summaryJson, $operator, $nowUtc);
            if (!$ins->execute()) throw new RuntimeException('plan_pay_batch_insert_failed: '.$ins->error);
            $batchId = (int)$db->insert_id;
            $buildNo = 1;
        } else {
            $batchId = (int)$existing['id'];
            $buildNo = (int)$existing['build_no'] + 1;
            $builtBy = $as === 'rebuild' ? $operator : (string)$existing['built_by'];
            $builtAt = $as === 'rebuild' ? $nowUtc : (string)$existing['built_at'];
            $status = $as === 'check' ? 'checked' : 'built';
            $checkedBy = $as === 'check' ? $operator : '';
            $checkedAt = $as === 'check' ? $nowUtc : null;
            $up = $db->prepare("UPDATE m_plan_pay_batches SET pay_day=?,status=?,close_week_id=?,close_calculated_at=?,from_close=?,engine_mode=?,min_cents=?,holidays_json=?,summary_json=?,build_no=?,built_by=?,built_at=?,checked_by=?,checked_at=?
                WHERE id=? AND status='built'");
            $up->bind_param('ssisssississssi', $payDay, $status, $weekId, $calculated, $from, $engine, $min, $holidaysJson, $summaryJson, $buildNo, $builtBy, $builtAt, $checkedBy, $checkedAt, $batchId);
            if (!$up->execute() || $up->affected_rows !== 1) throw new RuntimeException('plan_pay_batch_update_failed');
            $del = $db->prepare('DELETE FROM m_plan_pay_lines WHERE batch_id=?');
            $del->bind_param('i', $batchId);
            if (!$del->execute()) throw new RuntimeException('plan_pay_lines_delete_failed');
        }
        foreach (array_chunk($lines, 400) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'));
            $args = [];
            foreach ($chunk as $l) array_push($args, $batchId, ...$l);
            $st = $db->prepare("INSERT INTO m_plan_pay_lines (batch_id,participant_id,brought_cents,week_cents,correction_cents,credit_cents,due_cents,held_cents,pay_cents,carry_cents,outcome,
                country_code,local_currency,commission_rate,rate_source,tax_bp,local_gross_minor,local_tax_minor,local_net_minor,payout_profile_id,account_last4) VALUES {$marks}");
            if (!$st) throw new RuntimeException('plan_pay_lines_prepare_failed: '.$db->error);
            $st->bind_param(str_repeat('isiiiiiiiisssssiiiiis', count($chunk)), ...$args);
            if (!$st->execute()) throw new RuntimeException('plan_pay_lines_insert_failed: '.$st->error);
        }
        $audit = ['build_no' => $buildNo, 'close' => $payClose, 'pay_day' => $payDay, 'lines' => count($lines),
            'paid' => $summary['outcomes']['paid']['count'], 'paid_cents' => $summary['outcomes']['paid']['cents']];
        plan_pay_audit($db, $batchId, $audit, $operator, ['build' => 'built', 'rebuild' => 'built again', 'check' => 'checked (built again first)'][$as]);
        $db->commit();
        return ['ok' => true, 'batch_id' => $batchId, 'build_no' => $buildNo, 'pay_day' => $payDay, 'summary' => $summary, 'superseded' => $superseded,
            'new_gap' => $summary['skipped_closes'] > 0 && $summary['skipped_closes'] !== $prevSkipped,
            'message' => ($as === 'check' ? 'Checked: built again with today\'s accounts and settings, then marked checked. A different person approves it.' : 'Batch built.')];
    } catch (DomainException $e) {
        $db->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

/* The batch is the newest of its family and mode (only that one can be checked, sent back or approved). */
function plan_pay_is_latest(mysqli $db, array $batch): bool
{
    $later = plan_loader_rows($db, 'SELECT id FROM m_plan_pay_batches WHERE plan_family=? AND mode=? AND pay_close>? LIMIT 1', 'sss',
        [(string)$batch['plan_family'], (string)$batch['mode'], (string)$batch['pay_close']]);
    return !$later;
}

/* Check (person A): the latest built batch is built again (accounts verified since, a holiday added) and marked checked. */
function plan_pay_check(mysqli $db, int $batchId, string $operator, array $rules, string $nowUtc): array
{
    $operator = trim($operator);
    if ($operator === '' || $operator === PLAN_PAY_SYSTEM) return ['ok' => false, 'message' => 'A named finance or admin operator checks a batch.'];
    $batch = plan_pay_batch($db, $batchId);
    if (!$batch) return ['ok' => false, 'message' => 'Batch not found.'];
    if (!plan_pay_is_latest($db, $batch)) return ['ok' => false, 'message' => 'Only the latest Friday can be checked.'];
    if ((string)$batch['status'] !== 'built') return ['ok' => false, 'message' => 'Only a built batch can be checked.'];
    if (!plan_weeks_lock($db, 60)) return ['ok' => false, 'message' => 'A Reward Plan weeks run is working; try again in a minute.'];
    try {
        return plan_pay_build_locked($db, (string)$batch['plan_family'], (string)$batch['pay_close'], $operator, $rules, $nowUtc, 'check');
    } finally {
        plan_weeks_unlock($db);
    }
}

/* Send back: a checked batch goes back to built (the check is cleared), with a reason. */
function plan_pay_send_back(mysqli $db, int $batchId, string $operator, string $reason): array
{
    $operator = substr(trim($operator), 0, 110);
    $reason = trim($reason);
    if ($operator === '' || $operator === PLAN_PAY_SYSTEM) return ['ok' => false, 'message' => 'A named finance or admin operator sends a batch back.'];
    if (mb_strlen($reason) < 3) return ['ok' => false, 'message' => 'Say why it goes back (at least 3 characters).'];
    $db->begin_transaction();
    try {
        $batch = plan_loader_rows($db, 'SELECT * FROM m_plan_pay_batches WHERE id=? FOR UPDATE', 'i', [$batchId])[0] ?? null;
        if (!$batch) throw new DomainException('Batch not found.');
        if (!plan_pay_is_latest($db, $batch)) throw new DomainException('Only the latest Friday can be sent back.');
        if ((string)$batch['status'] !== 'checked') throw new DomainException('Only a checked batch can be sent back.');
        $up = $db->prepare("UPDATE m_plan_pay_batches SET status='built', checked_by='', checked_at=NULL WHERE id=? AND status='checked'");
        $up->bind_param('i', $batchId);
        if (!$up->execute() || $up->affected_rows !== 1) throw new RuntimeException('plan_pay_send_back_failed');
        plan_pay_audit($db, $batchId, ['status' => 'built', 'was_checked_by' => (string)$batch['checked_by']], $operator, 'sent back: '.substr($reason, 0, 200));
        $db->commit();
        return ['ok' => true, 'message' => 'Sent back. The batch is built again and needs a new check.'];
    } catch (DomainException $e) {
        $db->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

/* Paid lines whose bank account is no longer the partner's verified account (withdrawn, replaced or gone): member IDs. */
function plan_pay_changed_accounts(mysqli $db, int $batchId): array
{
    $paid = plan_loader_rows($db, "SELECT l.participant_id, l.payout_profile_id, pr.person_ref, pr.status FROM m_plan_pay_lines l
        LEFT JOIN m_payout_profiles pr ON pr.id=l.payout_profile_id WHERE l.batch_id=? AND l.outcome='paid' ORDER BY l.participant_id", 'i', [$batchId]);
    $current = plan_pay_accounts($db, array_values(array_unique(array_filter(array_map(static fn ($r) => (string)$r['person_ref'], $paid)))));
    $bad = [];
    foreach ($paid as $r) {
        $ref = (string)$r['person_ref'];
        if ($r['payout_profile_id'] === null || (string)$r['status'] !== 'verified' || ($current[$ref]['id'] ?? 0) !== (int)$r['payout_profile_id']) $bad[] = (string)$r['participant_id'];
    }
    return $bad;
}

/* What changed since a batch was checked that its figures do not show: the week it was built from was worked out
   again from scratch or discarded, a paid partner's account is no longer active, or a refund was found for a paid
   partner. One sentence each; empty when nothing changed. */
function plan_pay_stale(mysqli $db, array $batch): array
{
    $out = [];
    $week = plan_loader_rows($db, 'SELECT id FROM m_plan_weeks WHERE id=? AND plan_family=? AND close_at=? AND revision=1 AND calculated_at=?', 'isss',
        [(int)$batch['close_week_id'], (string)$batch['plan_family'], (string)$batch['pay_close'], (string)$batch['close_calculated_at']]);
    if (!$week) $out[] = 'The week it was built from is no longer stored as it was.';
    $paid = plan_loader_rows($db, "SELECT participant_id, held_cents FROM m_plan_pay_lines WHERE batch_id=? AND outcome='paid' ORDER BY participant_id", 'i', [(int)$batch['id']]);
    $who = array_map(static fn ($r) => (string)$r['participant_id'], $paid);
    $persons = $who ? plan_pay_people($db, $who) : [];
    $held = $who ? plan_pay_held($db, (string)$batch['plan_family'], (string)$batch['from_close'], (string)$batch['pay_close']) : [];
    $inactive = [];
    $refund = [];
    foreach ($paid as $r) {
        $id = (string)$r['participant_id'];
        if ((($persons[plan_loader_key($id)] ?? [])['status'] ?? '') !== 'active') $inactive[] = $id;
        if (($held[$id] ?? 0) > (int)$r['held_cents']) $refund[] = $id;
    }
    $list = static fn (array $ids): string => implode(', ', array_slice($ids, 0, 20)).(count($ids) > 20 ? ' and '.(count($ids) - 20).' more' : '');
    if ($inactive) $out[] = 'The account is no longer active for: '.$list($inactive).'.';
    if ($refund) $out[] = 'A refund was found since the check for: '.$list($refund).'.';
    return $out;
}

/* Approve (person B): not the person who checked it, nor a person who built it; every paid account still verified,
   and nothing changed since the check (plan_pay_stale). */
function plan_pay_approve(mysqli $db, int $batchId, string $operator): array
{
    $operator = substr(trim($operator), 0, 110);
    if ($operator === '' || $operator === PLAN_PAY_SYSTEM) return ['ok' => false, 'message' => 'A named finance or admin operator approves a batch.'];
    $db->begin_transaction();
    try {
        $batch = plan_loader_rows($db, 'SELECT * FROM m_plan_pay_batches WHERE id=? FOR UPDATE', 'i', [$batchId])[0] ?? null;
        if (!$batch) throw new DomainException('Batch not found.');
        if (!plan_pay_is_latest($db, $batch)) throw new DomainException('Only the latest Friday can be approved.');
        if ((string)$batch['status'] !== 'checked') throw new DomainException('Only a checked batch can be approved.');
        if (hash_equals((string)$batch['checked_by'], $operator)) throw new DomainException('You checked this batch, so a different person approves it.');
        $builtBy = (string)$batch['built_by'];
        if ($builtBy !== PLAN_PAY_SYSTEM && hash_equals($builtBy, $operator)) throw new DomainException('You built this batch, so a different person approves it.');
        $bad = plan_pay_changed_accounts($db, $batchId);
        if ($bad) throw new DomainException('The bank account changed since the check for: '.implode(', ', array_slice($bad, 0, 20)).(count($bad) > 20 ? ' and '.(count($bad) - 20).' more' : '').'. Send it back and check it again.');
        $stale = plan_pay_stale($db, $batch);
        if ($stale) throw new DomainException(implode(' ', $stale).' Send it back and check it again.');
        $up = $db->prepare("UPDATE m_plan_pay_batches SET status='approved', approved_by=?, approved_at=UTC_TIMESTAMP() WHERE id=? AND status='checked'");
        $up->bind_param('si', $operator, $batchId);
        if (!$up->execute() || $up->affected_rows !== 1) throw new RuntimeException('plan_pay_approve_failed');
        plan_pay_audit($db, $batchId, ['status' => 'approved', 'checked_by' => (string)$batch['checked_by']], $operator, 'approved (dry run: would be sent; nothing is sent)');
        $db->commit();
        return ['ok' => true, 'message' => 'Approved. This is a dry run: nothing is sent and nobody is paid.'];
    } catch (DomainException $e) {
        $db->rollback();
        return ['ok' => false, 'message' => $e->getMessage()];
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

/* ------------------------------------------------------------------ the bank file (built in memory, never sent) */

/* The paid lines of a batch in the payout-file layout: ['ref', 'status', 'rows' (strings), 'totals' per currency in
   minor units]. Account details are read from m_payout_profiles now; a row whose account changed is marked, has no
   account details and is left out of the totals. No line notes. A superseded batch paid nothing and has no file.
   A dry-run file never carries a full account number or a bank code: the number is **** and its last 4 digits, so a
   dry-run file uploaded to a bank by mistake cannot pay anyone (step 10 design, PR 0).
   Step 11 (the live file): approved batches only. */
function plan_pay_file(mysqli $db, int $batchId): array
{
    $batch = plan_pay_batch($db, $batchId);
    if (!$batch) throw new RuntimeException('plan_pay_batch_missing');
    if ((string)$batch['status'] === 'superseded') throw new DomainException('A superseded batch has no bank file. Its money is in the next Friday.');
    $changed = array_flip(plan_pay_changed_accounts($db, $batchId));
    $dry = (string)$batch['mode'] !== 'live';
    $rows = [];
    $totals = [];
    foreach (plan_loader_rows($db, "SELECT l.*, pr.bank_name, pr.bank_code, pr.account_name, pr.account_number, pe.display_name
        FROM m_plan_pay_lines l LEFT JOIN m_payout_profiles pr ON pr.id=l.payout_profile_id LEFT JOIN m_people pe ON pe.person_ref=pr.person_ref
        WHERE l.batch_id=? AND l.outcome='paid' ORDER BY l.participant_id", 'i', [$batchId]) as $l) {
        $bad = isset($changed[(string)$l['participant_id']]);
        $cur = (string)$l['local_currency'];
        $rows[] = ['batch_ref' => (string)$batch['batch_ref'], 'member_id' => (string)$l['participant_id'], 'member_name' => (string)$l['display_name'],
            'country' => (string)$l['country_code'], 'points' => plan_pay_minor_text((int)$l['pay_cents']), 'commission_rate' => rtrim(rtrim((string)$l['commission_rate'], '0'), '.'),
            'gross_local' => plan_pay_minor_text((int)$l['local_gross_minor']), 'tax_rate' => plan_pay_minor_text((int)$l['tax_bp']),
            'tax_local' => plan_pay_minor_text((int)$l['local_tax_minor']), 'local_amount' => plan_pay_minor_text((int)$l['local_net_minor']), 'local_currency' => $cur,
            'bank_name' => $bad ? '' : (string)$l['bank_name'], 'bank_code' => ($bad || $dry) ? '' : (string)$l['bank_code'], 'account_name' => $bad ? '' : (string)$l['account_name'],
            'account_number' => $bad ? '' : ($dry ? '****'.(string)$l['account_last4'] : (string)$l['account_number']),
            'checked_by' => (string)$batch['checked_by'], 'approved_by' => (string)$batch['approved_by'],
            'status' => $bad ? 'ACCOUNT CHANGED - DO NOT PAY' : 'DRY RUN - '.strtoupper((string)$batch['status'])];
        if ($bad) continue;
        $totals[$cur] ??= ['count' => 0, 'gross_minor' => 0, 'tax_minor' => 0, 'net_minor' => 0];
        $totals[$cur]['count']++;
        $totals[$cur]['gross_minor'] += (int)$l['local_gross_minor'];
        $totals[$cur]['tax_minor'] += (int)$l['local_tax_minor'];
        $totals[$cur]['net_minor'] += (int)$l['local_net_minor'];
    }
    ksort($totals, SORT_STRING);
    return ['ref' => (string)$batch['batch_ref'], 'status' => (string)$batch['status'], 'rows' => $rows, 'totals' => $totals];
}

function plan_pay_file_name(array $file, string $ext): string
{
    return 'upward-payout-DRYRUN-'.$file['ref'].'.'.$ext;
}

/* CSV lines (header first), each cell made safe for a spreadsheet. */
function plan_pay_file_csv_rows(array $file): array
{
    $out = [['batch_ref', 'member_id', 'member_name', 'country', 'points', 'commission_rate', 'gross_local', 'tax_rate', 'tax_local', 'local_amount', 'local_currency',
        'bank_name', 'bank_code', 'account_name', 'account_number', 'checked_by', 'approved_by', 'status']];
    foreach ($file['rows'] as $r) $out[] = csv_safe_row(array_values($r));
    return $out;
}

/* The same file as an Excel workbook (sheet "DRY RUN - NOT SENT"): account numbers stay text, amounts are numbers, a bold
   total per currency at the end. The amounts are exact 2-decimal figures from integer minor units; the float is only the
   cell's number format. */
function plan_pay_file_xlsx(array $file): string
{
    require_once __DIR__.'/xlsx.php';
    $num = static fn (string $s): float => (float)$s;
    $header = ['Batch', 'Member ID', 'Member name', 'Country', 'Points', 'Commission rate', 'Gross (local)', 'Tax rate %', 'Tax (local)', 'Amount to send', 'Currency',
        'Bank', 'Bank code', 'Account name', 'Account number', 'Checked by', 'Approved by', 'Status'];
    $lines = [];
    foreach ($file['rows'] as $r) {
        $lines[] = [$r['batch_ref'], $r['member_id'], $r['member_name'], $r['country'], $num($r['points']), $num($r['commission_rate']), $num($r['gross_local']), $num($r['tax_rate']),
            $num($r['tax_local']), $num($r['local_amount']), $r['local_currency'], $r['bank_name'], $r['bank_code'], $r['account_name'], $r['account_number'], $r['checked_by'], $r['approved_by'], $r['status']];
    }
    $bold = [];
    foreach ($file['totals'] as $cur => $t) {
        $bold[] = count($lines);
        $lines[] = ['Total '.$cur, $t['count'].($t['count'] === 1 ? ' payment' : ' payments'), '', '', '', '', $num(plan_pay_minor_text($t['gross_minor'])), '',
            $num(plan_pay_minor_text($t['tax_minor'])), $num(plan_pay_minor_text($t['net_minor'])), (string)$cur, '', '', '', '', '', '', ''];
    }
    return xlsx_build($header, $lines, 'DRY RUN - NOT SENT', $bold);
}

/* ------------------------------------------------------------------ the tax list */

/*
 * Paid lines with pay day in a Lagos month ('YYYY-MM') of every approved batch (only an approved batch counts as paid):
 * those with tax above 0, or every paid line while no line of the month has tax. ['rows', 'all_zero'].
 */
function plan_pay_tax_list(mysqli $db, string $family, string $month, string $mode = PLAN_PAY_MODE): array
{
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) return ['rows' => [], 'all_zero' => true];
    $start = $month.'-01';
    $end = gmdate('Y-m-d', plan_engine_ts($start.' 00:00:00') + 32 * 86400);
    $end = substr($end, 0, 7).'-01';
    $rows = plan_loader_rows($db, "SELECT l.participant_id, l.country_code, l.local_currency, l.tax_bp, l.local_gross_minor, l.local_tax_minor, l.local_net_minor, b.pay_day, b.batch_ref, b.status,
            pe.display_name
        FROM m_plan_pay_lines l JOIN m_plan_pay_batches b ON b.id=l.batch_id
        LEFT JOIN m_payout_profiles pr ON pr.id=l.payout_profile_id LEFT JOIN m_people pe ON pe.person_ref=pr.person_ref
        WHERE b.plan_family=? AND b.mode=? AND b.status='approved' AND b.pay_day>=? AND b.pay_day<? AND l.outcome='paid'
        ORDER BY b.pay_day, l.participant_id", 'ssss', [$family, $mode, $start, $end]);
    $taxed = array_values(array_filter($rows, static fn ($r) => (int)$r['tax_bp'] > 0));
    return $taxed ? ['rows' => $taxed, 'all_zero' => false] : ['rows' => $rows, 'all_zero' => true];
}

/* The tax list as CSV lines (header first), each cell made safe for a spreadsheet. */
function plan_pay_tax_csv_rows(array $list): array
{
    $out = [['member_id', 'name', 'country', 'pay_day', 'gross_local', 'tax_rate', 'tax_local', 'net_local', 'currency', 'batch_ref']];
    foreach ($list['rows'] as $r) {
        $out[] = csv_safe_row([(string)$r['participant_id'], (string)$r['display_name'], (string)$r['country_code'], (string)$r['pay_day'], plan_pay_minor_text((int)$r['local_gross_minor']),
            plan_pay_minor_text((int)$r['tax_bp']), plan_pay_minor_text((int)$r['local_tax_minor']), plan_pay_minor_text((int)$r['local_net_minor']), (string)$r['local_currency'], (string)$r['batch_ref']]);
    }
    return $out;
}

/* ------------------------------------------------------------------ the job */

/* Every dry-run batch still names revision 1 of its close (same id, family, close and calculated_at): after a discard
   of the shadow weeks, none of the family's dry runs stand, so all of them go. Returns the number removed. */
function plan_pay_discard_check(mysqli $db, string $family): int
{
    $gone = plan_loader_rows($db, "SELECT COUNT(*) n FROM m_plan_pay_batches b WHERE b.plan_family=? AND b.mode=? AND NOT EXISTS (
        SELECT 1 FROM m_plan_weeks w WHERE w.id=b.close_week_id AND w.plan_family=b.plan_family AND w.close_at=b.pay_close AND w.revision=1 AND w.calculated_at=b.close_calculated_at)",
        'ss', [$family, PLAN_PAY_MODE])[0]['n'];
    if ((int)$gone === 0) return 0;
    $ids = array_map(static fn ($r) => (int)$r['id'], plan_loader_rows($db, 'SELECT id FROM m_plan_pay_batches WHERE plan_family=? AND mode=?', 'ss', [$family, PLAN_PAY_MODE]));
    $db->begin_transaction();
    try {
        foreach (array_chunk($ids, 500) as $chunk) {
            $list = implode(',', $chunk);
            if (!$db->query("DELETE FROM m_plan_pay_lines WHERE batch_id IN ({$list})") || !$db->query("DELETE FROM m_plan_pay_batches WHERE id IN ({$list}) AND mode='dry_run'")) {
                throw new RuntimeException('plan_pay_discard_failed: '.$db->error);
            }
        }
        foreach ($ids as $id) plan_pay_audit($db, $id, ['removed' => true], PLAN_PAY_SYSTEM, 'removed: the shadow weeks it was built from were discarded');
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    return count($ids);
}

function plan_pay_summary_text(array $summary): string
{
    $parts = [];
    foreach (PLAN_PAY_OUTCOMES as $o) {
        $s = $summary['outcomes'][$o] ?? ['count' => 0, 'cents' => 0];
        if ($o === 'paid' || $s['count'] > 0) $parts[] = $s['count'].' '.PLAN_PAY_LABELS[$o].' '.plan_pay_money((int)$s['cents']);
    }
    return implode(', ', $parts);
}

/*
 * The job. Builds, oldest first, every stored close after the newest batch of the family (a close older than that with
 * no batch is skipped on purpose: its money is already in what the next Friday brings forward). Returns ['status' =>
 * off|waiting|skipped|ok|failed, 'line' (all lines joined), 'lines', 'built' => closes].
 */
function plan_pay_run(mysqli $db, string $nowUtc, ?array $rules = null): array
{
    $rules ??= plan_engine_rules_default();
    $family = (string)$rules['plan_family'];
    $out = ['status' => 'ok', 'line' => '', 'lines' => [], 'built' => []];
    $finish = static function (array $out): array { $out['line'] = implode("\n", $out['lines']); return $out; };
    $mode = plan_engine_mode();
    if ($mode === 'v4') return $finish(['status' => 'off', 'lines' => ['Reward Plan pay: off (comp.engine is v4)']] + $out);
    if (!plan_pay_ready($db) || !plan_weeks_ready($db)) return $finish(['status' => 'waiting', 'lines' => ['Reward Plan pay: waiting for migration 20261219_102']] + $out);
    $from = plan_pay_from_close($rules);
    if ($from === null) return $finish(['status' => 'waiting', 'lines' => ['Reward Plan pay: waiting for the setting plan.first_close']] + $out);
    if (!plan_weeks_lock($db, 0)) return $finish(['status' => 'skipped', 'lines' => ['Reward Plan pay: a weeks run is working; skipped']] + $out);
    $failed = [];
    $built = [];
    try {
        $removed = plan_pay_discard_check($db, $family);
        if ($removed > 0) $out['lines'][] = 'Reward Plan pay: the shadow weeks were discarded, so '.plan_pay_count($removed, 'dry-run batch', 'dry-run batches').($removed === 1 ? ' was' : ' were').' removed. Building again from '.$from.'.';
        $latest = plan_pay_latest($db, $family);
        $after = $latest ? (string)$latest['pay_close'] : plan_engine_utc(plan_engine_ts($from) - 1);
        $closes = array_map(static fn ($r) => (string)$r['close_at'], plan_loader_rows($db, 'SELECT close_at FROM m_plan_weeks WHERE plan_family=? AND is_current=1 AND close_at>=? AND close_at>? ORDER BY close_at', 'sss', [$family, $from, $after]));
        $gap = 0;
        foreach ($closes as $close) {
            $r = plan_pay_build_locked($db, $family, $close, PLAN_PAY_SYSTEM, $rules, $nowUtc, 'build');
            if (!$r['ok']) { $failed[] = "Reward Plan pay: not built (the close of {$close}: {$r['message']})"; break; }
            $built[] = 'Friday '.$r['pay_day'].' for the close of '.substr($close, 0, 10).': '.plan_pay_summary_text($r['summary']);
            $out['built'][] = $close;
            if ($r['new_gap']) $gap = (int)$r['summary']['skipped_closes'];
        }
        if ($built) {
            $out['lines'][] = 'Reward Plan pay (dry run, nothing is sent): '.implode('; ', $built);
            if ($gap > 0) $out['lines'][] = 'Reward Plan pay: '.plan_pay_count($gap, 'older close').' '.($gap === 1 ? 'has' : 'have').' no batch. Their money is in what the next Friday brings forward.';
        } elseif (!$failed) {
            $out['lines'][] = 'Reward Plan pay (dry run, nothing is sent): nothing new';
        }
        /* the Friday of the latest close that has passed: within 24 hours of its pay day, its batch must be there */
        if (!$failed) {
            $last = plan_engine_utc(plan_engine_ts(plan_engine_close_of($nowUtc, $rules)) - 7 * 86400);
            if (plan_engine_ts($last) >= plan_engine_ts($from)) {
                $day = plan_pay_day($last, plan_pay_holidays(), $rules);
                $dayStart = plan_engine_ts(plan_loader_lagos_midnight($day, $rules));
                $now = plan_engine_ts($nowUtc);
                $has = plan_loader_rows($db, 'SELECT id FROM m_plan_pay_batches WHERE plan_family=? AND pay_close=? AND mode=?', 'sss', [$family, $last, PLAN_PAY_MODE]);
                if (!$has && $now >= $dayStart - 86400 && $now < $dayStart + 86400) {
                    $failed[] = "Reward Plan pay: not built (no batch for the pay day {$day}, the close of {$last}; the weeks job may be behind)";
                }
            }
        }
    } catch (Throwable $e) {
        $failed[] = 'Reward Plan pay: not built ('.$e->getMessage().')';
    } finally {
        plan_weeks_unlock($db);
    }
    if ($mode === 'live') $failed[] = 'Reward Plan pay: comp.engine is live but live Friday pay is not built yet (steps 10-11); dry run only, nothing is paid';
    if ($failed) $out['status'] = 'failed';
    $out['lines'] = array_merge($out['lines'], $failed);
    return $finish($out);
}
