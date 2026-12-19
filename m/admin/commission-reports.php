<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/compensation_close.php';
require_once __DIR__.'/../inc/ranks.php';
require_once __DIR__.'/../inc/activity.php';
admin_guard();
if (!admin_role_allows(['finance', 'admin', 'viewer'])) { http_response_code(403); exit('Finance, admin or viewer role required.'); }

$db = db();
$streams = ['customer' => 'Customer commission', 'fast_start' => 'Fast Start', 'mentorship' => 'Mentorship', 'binary' => 'Team (binary)', 'unilevel' => 'Unilevel',
    'lifestyle' => 'Lifestyle', 'leadership_match' => 'Leadership Match', 'diamond_pool' => 'Diamond pool', 'rank_award' => 'Rank awards', 'delivery_fee' => 'Stockist delivery fee'];
$central = new DateTimeZone('America/Chicago');
$ct = static function (string $at) use ($central): string { return $at === '' ? '' : (new DateTimeImmutable($at))->setTimezone($central)->format('D j M Y'); };
$weekLabel = static function (array $p) use ($ct): string { return $ct((string)$p['starts_at']).' – '.$ct(date('Y-m-d H:i:s', strtotime((string)$p['ends_at']) - 1)); };

/* Per-week, per-stream totals for the most recent Upward 40 weeks. */
function commission_report_weeks(mysqli $db, int $limit): array
{
    $limit = max(1, min(104, $limit));
    $periods = [];
    $res = $db->query("SELECT period_ref,starts_at,ends_at,status,plan_version,sales_points,cap_points,gross_awards,trimmed_points,deferred_points,clawback_points FROM m_compensation_periods WHERE period_ref LIKE 'WEEK2-%' ORDER BY ends_at DESC LIMIT {$limit}");
    while ($res && ($row = $res->fetch_assoc())) { $row['streams'] = []; $row['reversed'] = 0.0; $periods[(string)$row['period_ref']] = $row; }
    if (!$periods) return [];
    $refs = array_keys($periods);
    $marks = implode(',', array_fill(0, count($refs), '?'));
    /* a country-limited operator: the pay streams of their countries' Brand Partners only, and none of the week-wide
       figures (sales, the 40% limit, trimmed, deferred), which cover every country */
    $limited = admin_country_limited();
    if ($limited) foreach ($periods as $ref => $row) { $periods[$ref]['gross_awards'] = 0.0; foreach (['sales_points', 'cap_points', 'trimmed_points', 'deferred_points'] as $k) $periods[$ref][$k] = null; }
    $st = $db->prepare("SELECT period_ref,bonus_type,SUM(gross_amount) gross,SUM(reversed_amount) reversed FROM m_compensation_awards ca WHERE period_ref IN ({$marks}) AND ".admin_member_scope_sql('ca.participant_id')." GROUP BY period_ref,bonus_type");
    $st->bind_param(str_repeat('s', count($refs)), ...$refs); $st->execute();
    $res = $st->get_result();
    while ($row = $res->fetch_assoc()) {
        $periods[(string)$row['period_ref']]['streams'][(string)$row['bonus_type']] = round((float)$row['gross'], 2);
        $periods[(string)$row['period_ref']]['reversed'] += (float)$row['reversed'];
        if ($limited) $periods[(string)$row['period_ref']]['gross_awards'] += round((float)$row['gross'], 2);
    }
    return array_values($periods);
}

/* Every award in one week, one row per partner and stream. */
function commission_report_period(mysqli $db, string $periodRef): array
{
    $st = $db->prepare("SELECT a.participant_id,COALESCE(person.display_name,'') display_name,a.bonus_type,COUNT(*) lines_count,SUM(a.base_amount) base,SUM(a.gross_amount) gross,SUM(a.reversed_amount) reversed,MIN(a.status) status
        FROM m_compensation_awards a LEFT JOIN m_people person ON person.legacy_distributor_id=a.participant_id AND person.account_kind='distributor'
        WHERE a.period_ref=? AND ".admin_member_scope_sql('a.participant_id')." GROUP BY a.participant_id,person.display_name,a.bonus_type ORDER BY a.participant_id,a.bonus_type");
    $st->bind_param('s', $periodRef); $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}

function commission_report_csv(string $name, array $header, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.preg_replace('/[^A-Za-z0-9._-]/', '-', $name).'.csv"');
    header('Cache-Control: no-store, private');
    $out = fopen('php://output', 'wb');
    fputcsv($out, $header);
    foreach ($rows as $row) fputcsv($out, csv_safe_row($row));
    fclose($out);
    exit;
}

$weeksBack = max(1, min(104, (int)($_GET['weeks'] ?? 12)));
$periodRef = substr(trim((string)($_GET['period'] ?? '')), 0, 120);
$memberId = substr(trim((string)($_GET['member'] ?? '')), 0, 110);
$csv = (string)($_GET['csv'] ?? '');
/* a Brand Partner outside a country-limited operator's countries reads as not found, on screen and in the CSV */
$memberHidden = $memberId !== '' && !admin_member_in_scope($db, $memberId);
$fmt = static fn($v): string => $v === null ? '' : number_format((float)$v, 2, '.', '');
$show = static fn($v): string => $v === null ? '—' : number_format((float)$v, 2);

$weeks = commission_report_weeks($db, $weeksBack);
$period = null;
if ($periodRef !== '') {
    $st = $db->prepare('SELECT * FROM m_compensation_periods WHERE period_ref=? LIMIT 1');
    $st->bind_param('s', $periodRef); $st->execute();
    $period = $st->get_result()->fetch_assoc() ?: null;
}

if ($csv === 'weeks') {
    $rows = [];
    foreach ($weeks as $w) {
        $line = [$w['period_ref'], substr((string)$w['starts_at'], 0, 10), $w['status'], $fmt($w['sales_points']), $fmt($w['cap_points'])];
        foreach (array_keys($streams) as $k) $line[] = number_format((float)($w['streams'][$k] ?? 0), 2, '.', '');
        $line[] = $fmt($w['gross_awards']); $line[] = $fmt($w['trimmed_points']);
        $line[] = $fmt($w['deferred_points']); $line[] = number_format($w['reversed'], 2, '.', '');
        $rows[] = $line;
    }
    commission_report_csv('upward-commission-weeks', array_merge(['period_ref', 'week_start', 'status', 'sales_points', 'limit_40pct'], array_keys($streams), ['total_paid', 'trimmed', 'deferred', 'clawed_back']), $rows);
}
if ($csv === 'period') {
    if (!$period) { http_response_code(404); exit('Week not found.'); }
    $rows = [];
    $namesInFile = admin_operator_role() !== 'viewer';   /* the read-only viewer's download carries member IDs, not names (audit 2026-11-12, #112) */
    foreach (commission_report_period($db, $periodRef) as $r) $rows[] = [$periodRef, $r['participant_id'], $namesInFile ? $r['display_name'] : '', $r['bonus_type'], (int)$r['lines_count'],
        number_format((float)$r['base'], 2, '.', ''), number_format((float)$r['gross'], 2, '.', ''), number_format((float)$r['reversed'], 2, '.', ''), $r['status']];
    commission_report_csv('upward-commission-'.$periodRef, ['period_ref', 'member_id', 'member_name', 'stream', 'lines', 'base_points', 'paid_points', 'clawed_back_points', 'status'], $rows);
}
$statement = $memberId !== '' && !$memberHidden ? compensation_member_statement($db, $memberId, $weeksBack) : [];
if ($csv === 'member') {
    if ($memberId === '' || $memberHidden) { http_response_code(404); exit('Member not found.'); }
    $rows = [];
    foreach ($statement as $w) {
        $line = [$memberId, $w['period_ref'], substr((string)$w['starts_at'], 0, 10), $w['status']];
        foreach (array_keys($streams) as $k) $line[] = number_format((float)($w['streams'][$k] ?? 0), 2, '.', '');
        $line[] = number_format((float)$w['gross'], 2, '.', ''); $line[] = number_format((float)$w['clawback'], 2, '.', ''); $line[] = number_format((float)$w['net'], 2, '.', '');
        $rows[] = $line;
    }
    commission_report_csv('upward-statement-'.$memberId, array_merge(['member_id', 'period_ref', 'week_start', 'status'], array_keys($streams), ['gross', 'clawed_back', 'net']), $rows);
}

$member = null; $rank = null; $activity = null; $balance = null;
if ($memberId !== '' && !$memberHidden) {
    $st = $db->prepare("SELECT display_name,canonical_email,legacy_distributor_id FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' LIMIT 1");
    $st->bind_param('s', $memberId); $st->execute();
    $member = $st->get_result()->fetch_assoc() ?: null;
    if ($member) {
        try { $rank = rank_status($db, $memberId); } catch (Throwable $e) { $rank = null; }
        try { $activity = activity_status($db, $memberId); } catch (Throwable $e) { $activity = null; }
        $st = $db->prepare('SELECT held,available,reserved,lifetime_paid FROM m_compensation_balances WHERE participant_id=? LIMIT 1');
        $st->bind_param('s', $memberId); $st->execute();
        $balance = $st->get_result()->fetch_assoc() ?: null;
    }
}
$periodRows = $period ? commission_report_period($db, $periodRef) : [];
$totals = array_fill_keys(array_keys($streams), 0.0);
foreach ($weeks as $w) foreach ($w['streams'] as $k => $v) $totals[$k] = ($totals[$k] ?? 0) + $v;
$qs = static function (array $extra) use ($weeksBack, $periodRef, $memberId): string {
    return '?'.http_build_query(array_filter(array_merge(['weeks' => $weeksBack, 'period' => $periodRef, 'member' => $memberId], $extra), static fn($v) => $v !== '' && $v !== null));
};

admin_head('Commission reports', 'commission-reports');
admin_pagehead('Commission reports', 'What each pay stream paid, week by week, with the 40% rule evidence, one week in detail, and any Brand Partner\'s statement. All amounts are points (1 point = $1, paid in local money at the commission rate).');
?>
<div class="adm-panel"><form method="get" style="display:grid;grid-template-columns:1fr 2fr 1.4fr auto;gap:.5rem;align-items:end">
 <div><label>Weeks</label><select name="weeks"><?php foreach ([4, 8, 12, 26, 52, 104] as $n): ?><option value="<?= $n ?>" <?= $n === $weeksBack ? 'selected' : '' ?>><?= $n ?> weeks</option><?php endforeach; ?></select></div>
 <div><label>One week in detail</label><select name="period"><option value="">—</option><?php foreach ($weeks as $w): ?><option value="<?= esc($w['period_ref']) ?>" <?= $w['period_ref'] === $periodRef ? 'selected' : '' ?>><?= esc($weekLabel($w).' · '.$w['status']) ?></option><?php endforeach; ?></select></div>
 <div><label>Brand Partner ID</label><input name="member" value="<?= esc($memberId) ?>" placeholder="Member ID"></div>
 <button class="btn btn-teal">Show</button></form></div>

<div class="dgrid">
<?php foreach ($streams as $k => $label): if (($totals[$k] ?? 0) == 0 && in_array($k, ['delivery_fee', 'diamond_pool'], true)) continue; ?>
 <div class="dstat"><div class="dlab"><?= esc($label) ?></div><div class="dval"><?= esc(number_format((float)$totals[$k], 2)) ?></div></div>
<?php endforeach; ?>
</div>

<div class="dpanel" style="margin-top:18px"><h3>By week and stream <a class="adm-link" style="float:right;font-size:.8rem" href="<?= esc($qs(['csv' => 'weeks'])) ?>">Download CSV</a></h3>
<div style="overflow-x:auto"><table class="dtable"><tr><th>Week (US Central)</th><th>Status</th><th class="r">Sales pts</th><th class="r">40% limit</th><?php foreach ($streams as $label): ?><th class="r"><?= esc($label) ?></th><?php endforeach; ?><th class="r">Total</th><th class="r">Trimmed</th><th class="r">Deferred</th><th class="r">Clawed back</th></tr>
<?php if (!$weeks): ?><tr><td colspan="<?= 8 + count($streams) ?>">No weeks have been calculated yet.</td></tr><?php else: foreach ($weeks as $w): ?>
<tr><td><a class="adm-link" href="<?= esc($qs(['period' => $w['period_ref']])) ?>"><?= esc($weekLabel($w)) ?></a></td><td><?= a_pill($w['status']) ?></td><td class="r"><?= esc($show($w['sales_points'])) ?></td><td class="r"><?= esc($show($w['cap_points'])) ?></td>
<?php foreach (array_keys($streams) as $k): ?><td class="r"><?= isset($w['streams'][$k]) ? esc(number_format((float)$w['streams'][$k], 2)) : '—' ?></td><?php endforeach; ?>
<td class="r"><b><?= esc($show($w['gross_awards'])) ?></b></td><td class="r"><?= esc($show($w['trimmed_points'])) ?></td><td class="r"><?= esc($show($w['deferred_points'])) ?></td><td class="r"><?= esc(number_format($w['reversed'], 2)) ?></td></tr>
<?php endforeach; endif; ?></table></div></div>

<?php if ($period): ?>
<div class="dpanel" style="margin-top:18px"><h3>Week of <?= esc($weekLabel($period)) ?> · <?= a_pill((string)$period['status']) ?> <a class="adm-link" style="float:right;font-size:.8rem" href="<?= esc($qs(['csv' => 'period'])) ?>">Download CSV</a></h3>
<?php if (admin_country_limited()): ?><p class="adm-muted">Plan <?= esc((string)$period['plan_version']) ?>. <?= esc(admin_country_scope_label()) ?> The rows below are your countries' Brand Partners; the week's sales, 40% limit and trims cover every country.</p><?php else: ?>
<p class="adm-muted">Plan <?= esc((string)$period['plan_version']) ?>. Sales <?= esc(number_format((float)$period['sales_points'], 2)) ?> points; 40% limit <?= esc(number_format((float)$period['cap_points'], 2)) ?>; paid <?= esc(number_format((float)$period['gross_awards'], 2)) ?>; trimmed <?= esc(number_format((float)$period['trimmed_points'], 2)) ?>; deferred <?= esc(number_format((float)$period['deferred_points'], 2)) ?>.</p><?php endif; ?>
<table class="dtable"><tr><th>Brand Partner</th><th>Stream</th><th class="r">Lines</th><th class="r">Base pts</th><th class="r">Paid pts</th><th class="r">Clawed back</th><th>Status</th></tr>
<?php if (!$periodRows): ?><tr><td colspan="7">No awards in this week.</td></tr><?php else: foreach ($periodRows as $r): ?>
<tr><td><a class="adm-link" href="<?= esc($qs(['member' => $r['participant_id']])) ?>"><?= esc($r['display_name'] !== '' ? $r['display_name'] : $r['participant_id']) ?></a><br><span class="adm-muted"><?= esc($r['participant_id']) ?></span></td><td><?= esc($streams[$r['bonus_type']] ?? str_replace('_', ' ', $r['bonus_type'])) ?></td><td class="r"><?= (int)$r['lines_count'] ?></td><td class="r"><?= esc(number_format((float)$r['base'], 2)) ?></td><td class="r"><?= esc(number_format((float)$r['gross'], 2)) ?></td><td class="r"><?= esc(number_format((float)$r['reversed'], 2)) ?></td><td><?= a_pill((string)$r['status']) ?></td></tr>
<?php endforeach; endif; ?></table></div>
<?php endif; ?>

<?php if ($memberId !== ''): ?>
<div class="dpanel" style="margin-top:18px"><h3>Statement · <?= esc($member ? ($member['display_name'] ?: $memberId) : $memberId) ?> <?php if ($statement): ?><a class="adm-link" style="float:right;font-size:.8rem" href="<?= esc($qs(['csv' => 'member'])) ?>">Download CSV</a><?php endif; ?></h3>
<?php if (!$member): ?><p>No Brand Partner has that member ID.</p><?php else: ?>
<p class="adm-muted"><?= esc((string)$member['canonical_email']) ?>
<?php if ($rank): ?> · Paid as <b><?= esc((string)$rank['paid_as_name']) ?></b>, title <?= esc((string)$rank['title_name']) ?><?php endif; ?>
<?php if ($activity): ?> · <?= $activity['active'] ? 'Active' : 'Not active' ?> (<?= esc(number_format((float)$activity['pv'], 2)) ?> of <?= esc(number_format((float)$activity['pv_required'], 0)) ?> PV this cycle, <?= (int)$activity['days_left'] ?> days left)<?php endif; ?>
<?php if ($balance): ?> · Held <?= esc(number_format((float)$balance['held'], 2)) ?>, available <?= esc(number_format((float)$balance['available'], 2)) ?>, reserved <?= esc(number_format((float)$balance['reserved'], 2)) ?>, paid to date <?= esc(number_format((float)$balance['lifetime_paid'], 2)) ?><?php endif; ?></p>
<div style="overflow-x:auto"><table class="dtable"><tr><th>Week (US Central)</th><th>Status</th><?php foreach ($streams as $label): ?><th class="r"><?= esc($label) ?></th><?php endforeach; ?><th class="r">Gross</th><th class="r">Clawed back</th><th class="r">Net</th></tr>
<?php if (!$statement): ?><tr><td colspan="<?= 5 + count($streams) ?>">No approved weeks with pay for this Brand Partner.</td></tr><?php else: foreach ($statement as $w): ?>
<tr><td><?= esc($weekLabel($w)) ?></td><td><?= a_pill((string)$w['status']) ?></td><?php foreach (array_keys($streams) as $k): ?><td class="r"><?= isset($w['streams'][$k]) ? esc(number_format((float)$w['streams'][$k], 2)) : '—' ?></td><?php endforeach; ?><td class="r"><?= esc(number_format((float)$w['gross'], 2)) ?></td><td class="r"><?= esc(number_format((float)$w['clawback'], 2)) ?></td><td class="r"><b><?= esc(number_format((float)$w['net'], 2)) ?></b></td></tr>
<?php endforeach; endif; ?></table></div>
<?php endif; ?></div>
<?php endif; ?>
<?php admin_foot(); ?>
