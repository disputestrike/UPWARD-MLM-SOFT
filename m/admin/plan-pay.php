<?php
declare(strict_types=1);
/*
 * Admin > Reward Plan pay (build step 8): the Friday pay batches of the Reward Plan, as a dry run. One person checks a
 * batch, a different person approves it, and the bank file can be downloaded to review; nothing is sent and nobody is
 * paid. Finance or admin, named, with no country limit (a batch covers every country). Every action is audited.
 */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/plan_pay.php';
admin_guard();

$operator = admin_operator_id();
if ($operator === '' || !admin_role_allows(['finance', 'admin']) || admin_country_limited()) {
    http_response_code(403);
    exit('A named finance or admin operator with no country limit is required.');
}
$db = db();
$rules = plan_engine_rules_default();
$family = (string)$rules['plan_family'];
$now = gmdate('Y-m-d H:i:s');
$message = '';
$error = '';
$ready = $db && plan_pay_ready($db);
$day = static fn (string $date): string => $date === '' ? '' : gmdate('D j M Y', plan_engine_ts(substr($date, 0, 10).' 00:00:00'));
$ownBatch = static function (int $id) use ($db, $family): ?array {
    $b = plan_pay_batch($db, $id);
    return $b && (string)$b['plan_family'] === $family ? $b : null;
};

/* downloads: the bank file (built now, never stored or sent) and the monthly tax list */
if ($ready && isset($_GET['download'])) {
    $batch = $ownBatch((int)($_GET['batch'] ?? 0));
    $format = (string)$_GET['download'] === 'csv' ? 'csv' : 'xlsx';
    if (!$batch) { http_response_code(404); exit('Batch not found.'); }
    try {
        $file = plan_pay_file($db, (int)$batch['id']);
    } catch (DomainException $e) {
        http_response_code(409);
        exit(esc($e->getMessage()));
    }
    plan_pay_audit($db, (int)$batch['id'], ['download' => $format], $operator, 'bank file downloaded (dry run)');
    header('Cache-Control: no-store, private');
    header('Content-Disposition: attachment; filename="'.plan_pay_file_name($file, $format).'"');
    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        $out = fopen('php://output', 'wb');
        foreach (plan_pay_file_csv_rows($file) as $row) fputcsv($out, $row, ',', '"', '');
        fclose($out);
        exit;
    }
    $bytes = plan_pay_file_xlsx($file);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Length: '.strlen($bytes));
    echo $bytes;
    exit;
}
$taxMonth = (string)($_GET['tax'] ?? '');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $taxMonth)) $taxMonth = '';
if ($ready && $taxMonth !== '' && ($_GET['csv'] ?? '') === '1') {
    $list = plan_pay_tax_list($db, $family, $taxMonth);
    if (!settings_audit_record($db, 'plan_pay.tax.'.str_replace('-', '_', $taxMonth), null, ['download' => 'csv', 'lines' => count($list['rows'])], $operator, 'tax list downloaded (dry run)')) {
        http_response_code(500);
        exit('Could not record the download.');
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="upward-plan-tax-DRYRUN-'.$taxMonth.'.csv"');
    header('Cache-Control: no-store, private');
    $out = fopen('php://output', 'wb');
    foreach (plan_pay_tax_csv_rows($list) as $row) fputcsv($out, $row, ',', '"', '');
    fclose($out);
    exit;
}

if ($ready && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    else {
        $action = (string)($_POST['action'] ?? '');
        $result = ['ok' => false, 'message' => 'Choose a valid action.'];
        if ($action === 'settings') {
            $in = ['min' => (string)($_POST['min'] ?? ''), 'holidays' => (string)($_POST['holidays'] ?? '')];
            $tax = [];
            foreach ((array)($_POST['tax'] ?? []) as $cc => $pct) if (is_string($pct)) $tax[(string)$cc] = $pct;
            if ($tax) $in['tax'] = $tax;
            $result = plan_pay_settings_save($db, $in, $operator, (string)($_POST['reason'] ?? ''));
        } elseif (in_array($action, ['rebuild', 'check', 'send_back', 'approve'], true)) {
            $batch = $ownBatch((int)($_POST['batch'] ?? 0));
            if (!$batch) $result = ['ok' => false, 'message' => 'Batch not found.'];
            elseif ($action === 'rebuild') {
                $result = plan_pay_is_latest($db, $batch) ? plan_pay_build($db, $family, (string)$batch['pay_close'], $operator, $rules, $now) : ['ok' => false, 'message' => 'Only the latest Friday can be built again.'];
                if ($result['ok']) $result['message'] = 'Built again.';
            } elseif ($action === 'check') $result = plan_pay_check($db, (int)$batch['id'], $operator, $rules, $now);
            elseif ($action === 'send_back') $result = plan_pay_send_back($db, (int)$batch['id'], $operator, (string)($_POST['reason'] ?? ''));
            else $result = plan_pay_approve($db, (int)$batch['id'], $operator);
        }
        if ($result['ok']) $message = (string)$result['message']; else $error = (string)$result['message'];
    }
}

$batchId = (int)($_GET['batch'] ?? 0);
$batch = $ready && $batchId > 0 ? $ownBatch($batchId) : null;
admin_head('Reward Plan pay', 'plan-pay');
admin_pagehead('Reward Plan pay', 'The Friday pay of each Reward Plan week: who would be paid, who waits and what is owed.');
echo '<div class="auth-alert" style="margin-bottom:1rem"><b>Shadow: dry run, nothing is sent.</b> These Fridays show what the Reward Plan would pay; v4 still pays partners.</div>';
if ($message !== '') echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error !== '') echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
if (!$ready) { echo '<div class="dpanel">The pay tables are not there yet (migration 20261219_102).</div>'; admin_foot(); exit; }

$moneyCell = static function (array $summary, string $outcome): string {
    $s = $summary['outcomes'][$outcome] ?? ['count' => 0, 'cents' => 0];
    return (int)$s['count'].'<br><span class="adm-muted">'.esc(plan_pay_money((int)$s['cents'])).'</span>';
};
$currencyCell = static function (array $summary): string {
    $parts = [];
    foreach ($summary['currencies'] ?? [] as $cur => $t) {
        $parts[] = esc($cur.' gross '.plan_pay_minor_text((int)$t['gross_minor']).', tax '.plan_pay_minor_text((int)$t['tax_minor']).', net '.plan_pay_minor_text((int)$t['net_minor']));
    }
    return $parts ? implode('<br>', $parts) : '<span class="adm-muted">none</span>';
};
$people = static function (array $b): string {
    return 'Built '.esc((string)$b['built_by']).' (build '.(int)$b['build_no'].')<br>Checked '.esc((string)$b['checked_by'] ?: '-').'<br>Approved '.esc((string)$b['approved_by'] ?: '-');
};
$payDayText = static function (array $b, array $summary) use ($day): string {
    $text = esc($day((string)$b['pay_day']));
    if (($summary['moved'] ?? '') !== '') $text .= '<br><span class="adm-muted">moved from '.esc($day((string)$summary['friday'])).': '.esc((string)$summary['moved']).'</span>';
    return $text;
};
$hidden = static fn (array $b, string $action): string => '<input type="hidden" name="csrf" value="'.esc(csrf_token()).'"><input type="hidden" name="batch" value="'.(int)$b['id'].'"><input type="hidden" name="action" value="'.esc($action).'">';

if ($batch) {
    /* ---------- one batch ---------- */
    $summary = json_decode((string)$batch['summary_json'], true) ?: [];
    $latest = plan_pay_is_latest($db, $batch);
    $status = (string)$batch['status'];
    $filter = array_values(array_intersect(explode(',', (string)($_GET['outcome'] ?? '')), PLAN_PAY_OUTCOMES));
    $sql = 'SELECT * FROM m_plan_pay_lines WHERE batch_id='.(int)$batch['id'].($filter ? " AND outcome IN ('".implode("','", $filter)."')" : '').' ORDER BY participant_id LIMIT 2000';
    $lines = plan_loader_rows($db, $sql);
    $events = plan_loader_rows($db, 'SELECT * FROM m_settings_audit WHERE setting_key=? ORDER BY id DESC LIMIT 30', 's', ['plan_pay.batch.'.(int)$batch['id']]);
    $base = '/m/admin/plan-pay.php?batch='.(int)$batch['id'];
    $heading = $filter === ['no_account', 'held', 'bank_country_off'] ? 'Waiting partners: money kept, never expires'
        : ($filter === ['under_min', 'owed'] ? 'Rollovers: amounts waiting for a later Friday, and amounts still to be taken back' : 'Lines');
    ?>
<p><a class="adm-link" href="/m/admin/plan-pay.php">All Fridays</a></p>
<div class="dgrid">
 <div class="dstat"><div class="dlab">Pay day</div><div class="dval" style="font-size:1.2rem"><?= $payDayText($batch, $summary) ?></div><div class="dsub">Close <?= esc((string)$batch['pay_close']) ?> UTC</div></div>
 <div class="dstat"><div class="dlab">Status</div><div class="dval" style="font-size:1.2rem"><?= a_pill($status) ?></div><div class="dsub"><?= esc((string)$batch['batch_ref']) ?></div></div>
 <div class="dstat"><div class="dlab">Paid</div><div class="dval" style="font-size:1.2rem"><?= $moneyCell($summary, 'paid') ?></div><div class="dsub"><?= $currencyCell($summary) ?></div></div>
 <div class="dstat"><div class="dlab">Bank in a country not paid yet</div><div class="dval" style="font-size:1.2rem"><?= $moneyCell($summary, 'bank_country_off') ?></div><div class="dsub">Waiting for the owner's decision</div></div>
</div>
<div class="dgrid" style="margin-top:12px">
 <div class="dstat"><div class="dlab">Under the minimum</div><div class="dval" style="font-size:1.2rem"><?= $moneyCell($summary, 'under_min') ?></div></div>
 <div class="dstat"><div class="dlab">No bank account</div><div class="dval" style="font-size:1.2rem"><?= $moneyCell($summary, 'no_account') ?></div></div>
 <div class="dstat"><div class="dlab">Account not active</div><div class="dval" style="font-size:1.2rem"><?= $moneyCell($summary, 'held') ?></div></div>
 <div class="dstat"><div class="dlab">Owed</div><div class="dval" style="font-size:1.2rem"><?= $moneyCell($summary, 'owed') ?></div></div>
 <div class="dstat"><div class="dlab">Held back for a refund</div><div class="dval" style="font-size:1.2rem"><?= esc(plan_pay_money((int)($summary['held_cents'] ?? 0))) ?></div><div class="dsub">Part of paid lines, carried</div></div>
</div>
<div class="dpanel" style="margin-top:18px"><h3>Who</h3><p><?= $people($batch) ?></p>
<?php if ($status === 'superseded'): ?><p class="adm-muted">Superseded: it was not approved before the next Friday was built, so its money is in that Friday's brought forward.</p>
<?php elseif ($status === 'built' || $status === 'checked'): ?><p class="adm-muted">Approve it before the next close is built (Monday night). If it is not approved by then, it is superseded and its money moves to the next Friday.</p><?php endif; ?>
<?php if ($latest && $status === 'built'): ?>
 <form method="post" style="display:inline"><?= $hidden($batch, 'rebuild') ?><button class="abtn">Build again</button></form>
 <form method="post" style="display:inline"><?= $hidden($batch, 'check') ?><button class="abtn ok">Check</button></form>
 <p class="adm-muted">Check builds the batch again with today's accounts and settings, then marks it checked. A different person approves it.</p>
<?php elseif ($latest && $status === 'checked'): ?>
 <form method="post" style="display:inline"><?= $hidden($batch, 'approve') ?><button class="abtn ok">Approve</button></form>
 <form method="post" style="display:inline"><?= $hidden($batch, 'send_back') ?><input name="reason" required minlength="3" maxlength="200" placeholder="Why it goes back"><button class="abtn bad">Send back</button></form>
 <p class="adm-muted">Approve means "would be sent". This is a dry run: nothing is sent and nobody is paid.</p>
<?php endif; ?>
<?php if ($status !== 'superseded'): ?>
 <p><a class="adm-link" href="<?= esc($base.'&download=xlsx') ?>">Bank file (Excel)</a> · <a class="adm-link" href="<?= esc($base.'&download=csv') ?>">Bank file (CSV)</a> <span class="adm-muted">Dry run, not sent. Each download is recorded.</span></p>
<?php endif; ?>
</div>
<div class="dpanel" style="margin-top:18px"><h3><?= esc($heading) ?></h3>
 <p><a class="adm-link" href="<?= esc($base) ?>">All</a><?php foreach (PLAN_PAY_OUTCOMES as $o): ?> · <a class="adm-link" href="<?= esc($base.'&outcome='.$o) ?>"><?= esc(PLAN_PAY_LABELS[$o]) ?> (<?= (int)($summary['outcomes'][$o]['count'] ?? 0) ?>)</a><?php endforeach; ?>
 · <a class="adm-link" href="<?= esc($base.'&outcome=no_account,held,bank_country_off') ?>">waiting partners</a> · <a class="adm-link" href="<?= esc($base.'&outcome=under_min,owed') ?>">rollovers</a></p>
 <table class="dtable"><tr><th>Member</th><th class="r">Brought forward</th><th class="r">Week</th><th class="r">Corrections</th><th class="r">Due</th><th class="r">Held back for a refund</th><th class="r">Paid</th><th class="r">Carried</th><th>Rate</th><th class="r">Local gross / tax / net</th><th>Account</th><th>Outcome</th></tr>
 <?php if (!$lines): ?><tr><td colspan="12" class="adm-muted">No lines.</td></tr>
 <?php else: foreach ($lines as $l): ?>
  <tr><td><?= esc((string)$l['participant_id']) ?></td><td class="r"><?= esc(plan_pay_money((int)$l['brought_cents'])) ?></td><td class="r"><?= esc(plan_pay_money((int)$l['week_cents'])) ?></td>
   <td class="r"><?= esc(plan_pay_money((int)$l['correction_cents'])) ?></td><td class="r"><?= esc(plan_pay_money((int)$l['due_cents'])) ?></td><td class="r"><?= esc(plan_pay_money((int)$l['held_cents'])) ?></td>
   <td class="r"><?= esc(plan_pay_money((int)$l['pay_cents'])) ?></td><td class="r"><?= esc(plan_pay_money((int)$l['carry_cents'])) ?></td>
   <td><?= $l['commission_rate'] !== null ? esc(rtrim(rtrim((string)$l['commission_rate'], '0'), '.').' '.$l['local_currency']).'<br><span class="adm-muted">'.esc((string)$l['rate_source']).'</span>' : '-' ?></td>
   <td class="r"><?= (string)$l['outcome'] === 'paid' ? esc(plan_pay_minor_text((int)$l['local_gross_minor']).' / '.plan_pay_minor_text((int)$l['local_tax_minor']).' / '.plan_pay_minor_text((int)$l['local_net_minor'])) : '-' ?></td>
   <td><?= (string)$l['account_last4'] !== '' ? esc((string)$l['country_code'].' ending '.$l['account_last4']) : '-' ?></td><td><?= esc(PLAN_PAY_LABELS[(string)$l['outcome']] ?? (string)$l['outcome']) ?></td></tr>
 <?php endforeach; endif; ?>
 </table><?php if (count($lines) >= 2000): ?><p class="adm-muted">The first 2,000 lines are shown. The bank file has every paid line.</p><?php endif; ?></div>
<div class="dpanel" style="margin-top:18px"><h3>What happened</h3><table class="dtable"><tr><th>When</th><th>Who</th><th>What</th><th>Details</th></tr>
 <?php foreach ($events as $e): ?><tr><td><?= esc((string)$e['changed_at']) ?></td><td><?= esc((string)$e['changed_by']) ?></td><td><?= esc((string)$e['reason']) ?></td><td><?= esc(settings_audit_text($e['new_value_json'])) ?></td></tr><?php endforeach; ?>
 </table></div>
<?php
} elseif ($taxMonth !== '') {
    /* ---------- the tax list of a month ---------- */
    $list = plan_pay_tax_list($db, $family, $taxMonth);
    ?>
<p><a class="adm-link" href="/m/admin/plan-pay.php">All Fridays</a></p>
<div class="dpanel"><h3>Withholding tax, pay days in <?= esc($taxMonth) ?></h3>
 <p class="adm-muted"><?= $list['all_zero'] ? 'Every tax rate is 0%, so every paid line is listed.' : 'Paid lines with tax.' ?> Only approved Fridays are listed. Each download is recorded. <a class="adm-link" href="<?= esc('/m/admin/plan-pay.php?tax='.$taxMonth.'&csv=1') ?>">Download CSV</a></p>
 <table class="dtable"><tr><th>Member</th><th>Name</th><th>Country</th><th>Pay day</th><th class="r">Gross</th><th class="r">Tax %</th><th class="r">Tax</th><th class="r">Net</th><th>Currency</th></tr>
 <?php if (!$list['rows']): ?><tr><td colspan="9" class="adm-muted">No paid lines in <?= esc($taxMonth) ?>.</td></tr>
 <?php else: foreach ($list['rows'] as $r): ?><tr><td><?= esc((string)$r['participant_id']) ?></td><td><?= esc((string)$r['display_name']) ?></td><td><?= esc((string)$r['country_code']) ?></td><td><?= esc($day((string)$r['pay_day'])) ?></td>
  <td class="r"><?= esc(plan_pay_minor_text((int)$r['local_gross_minor'])) ?></td><td class="r"><?= esc(plan_pay_minor_text((int)$r['tax_bp'])) ?></td><td class="r"><?= esc(plan_pay_minor_text((int)$r['local_tax_minor'])) ?></td>
  <td class="r"><?= esc(plan_pay_minor_text((int)$r['local_net_minor'])) ?></td><td><?= esc((string)$r['local_currency']) ?></td></tr><?php endforeach; endif; ?>
 </table></div>
<?php
} else {
    /* ---------- every Friday, the settings and their history ---------- */
    $batches = plan_loader_rows($db, 'SELECT * FROM m_plan_pay_batches WHERE plan_family=? ORDER BY pay_close DESC LIMIT 30', 's', [$family]);
    $program = array_filter(plan_pay_countries($db), static fn ($c) => $c['program']);
    ksort($program, SORT_STRING);
    $audit = settings_audit_recent(30, 'plan.pay');
    ?>
<div class="dpanel"><h3>Fridays</h3>
 <table class="dtable"><tr><th>Pay day</th><th>Close (UTC)</th><th>Status</th><th class="r">Paid</th><th>Per currency</th><th class="r">Under the minimum</th><th class="r">No bank account</th><th class="r">Account not active</th><th class="r">Bank in a country not paid yet</th><th class="r">Owed</th><th class="r">Held back for a refund</th><th>Who</th></tr>
 <?php if (!$batches): ?><tr><td colspan="12" class="adm-muted">No Fridays yet. The scheduler builds one after each stored close while comp.engine is shadow.</td></tr>
 <?php else: foreach ($batches as $b): $s = json_decode((string)$b['summary_json'], true) ?: []; ?>
  <tr><td><a href="/m/admin/plan-pay.php?batch=<?= (int)$b['id'] ?>"><?= $payDayText($b, $s) ?></a></td><td><?= esc((string)$b['pay_close']) ?></td><td><?= a_pill((string)$b['status']) ?></td>
   <td class="r"><?= $moneyCell($s, 'paid') ?></td><td><?= $currencyCell($s) ?></td><td class="r"><?= $moneyCell($s, 'under_min') ?></td><td class="r"><?= $moneyCell($s, 'no_account') ?></td>
   <td class="r"><?= $moneyCell($s, 'held') ?></td><td class="r"><?= $moneyCell($s, 'bank_country_off') ?><br><span class="adm-muted">waiting for the owner's decision</span></td><td class="r"><?= $moneyCell($s, 'owed') ?></td><td class="r"><?= esc(plan_pay_money((int)($s['held_cents'] ?? 0))) ?></td><td><?= $people($b) ?></td></tr>
 <?php endforeach; endif; ?>
 </table>
 <form method="get" action="/m/admin/plan-pay.php" style="display:flex;gap:10px;align-items:center;margin-top:12px"><label class="field" style="margin:0"><span>Tax list for a month</span><input type="month" name="tax" value="<?= esc(gmdate('Y-m')) ?>"></label><button class="btn btn-out bo-sm" type="submit">Show</button></form>
</div>
<div class="dcols">
 <section class="dpanel"><h3>Pay settings</h3>
  <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="settings">
   <label>Minimum payout (dollars)</label><input name="min" value="<?= esc(plan_pay_minor_text(plan_pay_min_cents())) ?>" required>
   <?php foreach ($program as $cc => $c): ?><label>Withholding tax for <?= esc($cc) ?> (percent, 0 to <?= PLAN_PAY_TAX_MAX ?>)</label><input name="tax[<?= esc(strtolower($cc)) ?>]" value="<?= esc((string)setting('plan.pay_tax_pct.'.strtolower($cc), '0')) ?>"><?php endforeach; ?>
   <label>Holidays (Lagos dates, one per line; 25 Dec and 1 Jan are always holidays)</label><textarea name="holidays" rows="5"><?= esc(implode("\n", plan_pay_holidays())) ?></textarea>
   <label>Reason</label><input name="reason" required minlength="3" maxlength="255">
   <button class="btn btn-teal" type="submit">Save</button>
   <p class="adm-muted">A built batch keeps the settings it was built with until it is built again or checked.</p>
  </form></section>
 <section class="dpanel"><h3>Settings history</h3><table class="dtable"><tr><th>When</th><th>Who</th><th>Setting</th><th>Old</th><th>New</th><th>Reason</th></tr>
  <?php if (!$audit): ?><tr><td colspan="6" class="adm-muted">No changes yet.</td></tr>
  <?php else: foreach ($audit as $a): ?><tr><td><?= esc((string)$a['changed_at']) ?></td><td><?= esc((string)$a['changed_by']) ?></td><td><?= esc((string)$a['setting_key']) ?></td><td><?= esc(settings_audit_text($a['old_value_json'])) ?></td><td><?= esc(settings_audit_text($a['new_value_json'])) ?></td><td><?= esc((string)$a['reason']) ?></td></tr><?php endforeach; endif; ?>
 </table></section>
</div>
<?php
}
admin_foot();
