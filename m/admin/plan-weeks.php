<?php
declare(strict_types=1);
/* Reward Plan weeks (build step 7): the shadow weeks the new engine stores every Monday close, one week in detail, a
   Brand Partner's statement for a week and a preview of their back office cards. Read only; nothing is paid from them.
   The figures come from m/inc/plan_screens.php. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/plan_screens.php';
admin_guard();
if (!admin_role_allows(['finance', 'admin', 'viewer'])) { http_response_code(403); exit('Finance, admin or viewer role required.'); }

$db = db();
$rules = plan_engine_rules_default();
$family = (string)$rules['plan_family'];
$limited = admin_country_limited();
$scope = static fn (string $column): string => admin_member_scope_sql($column);
$ready = plan_weeks_ready($db);
$weekId = is_scalar($_GET['week'] ?? null) ? max(0, (int)$_GET['week']) : 0;
$memberId = is_scalar($_GET['member'] ?? null) ? substr(trim((string)$_GET['member']), 0, 110) : '';
$usd = static fn (int $cents): string => plan_screens_usd($cents);
$pts = static fn (int $mp): string => plan_engine_points_text($mp);
$lagos = static fn (string $utc): string => plan_screens_lagos($utc, $rules);
$self = static fn (array $q): string => '/m/admin/plan-weeks.php'.($q ? '?'.http_build_query($q) : '');

$current = $ready ? plan_weeks_current($db, $family) : [];
$firstClose = $current ? (string)$current[0]['close_at'] : '';
$row = null;
if ($ready && $weekId > 0) {
    $found = plan_loader_rows($db, 'SELECT * FROM m_plan_weeks WHERE id=? AND plan_family=?', 'is', [$weekId, $family]);
    $row = $found[0] ?? null;
} elseif ($ready && $memberId !== '' && $current) {
    $row = plan_weeks_row($db, (int)end($current)['id']);
}
/* an ID that is no one, or a Brand Partner outside a country-limited operator's countries, reads as not found */
if ($memberId !== '' && (!plan_loader_rows($db, 'SELECT 1 FROM m_people WHERE legacy_distributor_id=? LIMIT 1', 's', [$memberId]) || !admin_member_in_scope($db, $memberId))) { http_response_code(404); exit('Brand Partner not found.'); }
if ($weekId > 0 && !$row) { http_response_code(404); exit('Week not found.'); }

admin_head('Reward Plan weeks', 'plan-weeks');
admin_pagehead('Reward Plan weeks', 'The new pay plan is worked out at each Monday close, 11 pm Lagos time, next to the current plan. Nothing is paid from these weeks. Amounts in US dollars.');
if ($limited) echo '<p class="adm-muted">'.esc(admin_country_scope_label()).' Partner rows and totals cover your countries only.</p>';

if (!$ready) {
    echo '<div class="dpanel"><p>The Reward Plan weeks tables are not there yet (migration 20261218_101).</p></div>';
} elseif (!$row) {
    /* ---------- every standing week ---------- */
    $weeks = plan_screens_load_weeks($db, $family, $scope);
    echo '<div class="dpanel"><h3>Weeks</h3>';
    if (!$weeks) {
        $first = plan_loader_first_close($rules);
        echo '<p>'.esc($first !== null ? 'The first close is '.$lagos($first).' Lagos time. Weeks appear here after it.' : 'The first close is not set yet (the setting plan.first_close). Weeks appear here after it.').'</p>';
    } else {
        /* the weekly cap is week-wide, so a country-limited operator does not see it (as on the week page) */
        echo '<div style="overflow-x:auto"><table class="dtable"><tr><th>Close (Lagos time)</th><th class="r">Revision</th><th>Status</th><th class="r">Partners paid</th><th class="r">Paid</th>'.($limited ? '' : '<th>Weekly cap</th>').'<th>Corrections</th></tr>';
        foreach ($weeks as $w) {
            $s = json_decode((string)$w['summary_json'], true) ?: [];
            $n = plan_screens_cents_on_dollar($s);
            echo '<tr><td><a class="adm-link" href="'.esc($self(['week' => (int)$w['id']])).'">'.esc($lagos((string)$w['close_at'])).'</a></td><td class="r">'.(int)$w['revision'].'</td><td>'.a_pill((string)$w['status']).'</td>'
                .'<td class="r" data-q="list-partners">'.(int)$w['partners'].'</td><td class="r" data-q="list-paid">'.esc($usd((int)$w['lines_paid'])).'</td>'
                .($limited ? '' : '<td>'.esc($n !== null ? 'Reached: paid at '.$n.' cents on the dollar' : 'Not reached').'</td>')
                .'<td>'.esc((int)$w['fixes'] > 0 ? (int)$w['fixes'].', net '.($w['fixes_net'] < 0 ? '' : '+').$usd((int)$w['fixes_net']) : 'None').'</td></tr>';
        }
        echo '</table></div>';
    }
    echo '</div>';
} elseif ($memberId === '') {
    /* ---------- one week ---------- */
    $week = plan_screens_week($row, plan_screens_load_lines($db, (int)$row['id'], $scope), $rules);
    echo '<p><a class="adm-link" href="'.esc($self([])).'">&larr; All weeks</a></p>';
    echo '<div class="dpanel"><h3>Week closing '.esc($week['lagos']).' Lagos time · revision '.(int)$week['revision'].($week['current'] ? '' : ' (replaced)').'</h3>';
    echo '<p class="adm-muted">'.esc(ucfirst($week['reason'])).'.</p>';
    if (!$limited) {
        echo '<div class="dgrid">'
            .'<div class="dstat"><div class="dlab">Sales the cap is measured on</div><div class="dval">'.esc($usd($week['sales_cents'])).'</div></div>'
            .($week['cap_micro'] === null
                ? '<div class="dstat"><div class="dlab">Weekly cap</div><div class="dval">Not shown</div>'
                    .'<div class="dsub">This week was worked out with earlier rules.</div>'
                : '<div class="dstat"><div class="dlab">Weekly cap ('.(int)$week['cap_percent'].'% of sales)</div><div class="dval">'.esc(plan_screens_usd_micro($week['cap_micro'])).'</div>')
            .'<div class="dsub">'.esc($week['cents_on_dollar'] !== null ? 'Reached: lines that can be cut were paid at '.$week['cents_on_dollar'].' cents on the dollar' : 'Not reached').'</div></div>'
            .'<div class="dstat"><div class="dlab">Earned before the cut</div><div class="dval">'.esc($usd($week['before_cut_cents'])).'</div></div>'
            .'<div class="dstat"><div class="dlab">Paid</div><div class="dval" data-q="week-paid">'.esc($usd($week['paid_cents'])).'</div></div>'
            .'</div>';
    }
    echo '<h3 style="margin-top:1.2rem">By way of earning</h3><table class="dtable"><tr><th>Way</th><th class="r">Lines</th><th class="r">Earned</th><th class="r">Paid</th></tr>';
    if (!$week['ways']) echo '<tr><td colspan="4">No pay lines in this week.</td></tr>';
    foreach ($week['ways'] as $w) echo '<tr><td>'.esc($w['label']).'</td><td class="r">'.(int)$w['lines'].'</td><td class="r">'.esc($usd($w['before'])).'</td><td class="r">'.esc($usd($w['paid'])).'</td></tr>';
    echo '<tr><td><b>Total</b></td><td></td><td class="r"><b>'.esc($usd($week['lines_before'])).'</b></td><td class="r"><b data-q="lines-paid">'.esc($usd($week['lines_paid'])).'</b></td></tr></table>';
    echo '<h3 style="margin-top:1.2rem">Brand Partners</h3><table class="dtable"><tr><th>Brand Partner</th><th class="r">Earned</th><th class="r">Paid</th><th></th></tr>';
    if (!$week['partners']) echo '<tr><td colspan="4">No pay lines in this week.</td></tr>';
    foreach ($week['partners'] as $p) {
        echo '<tr><td>'.esc($p['id']).'</td><td class="r">'.esc($usd($p['before'])).'</td><td class="r">'.esc($usd($p['paid'])).'</td>'
            .'<td><a class="adm-link" href="'.esc($self(['week' => $week['id'], 'member' => $p['id']])).'">Statement</a></td></tr>';
    }
    echo '</table>';
    $revisions = plan_screens_load_revisions($db, $family, $week['close_at']);
    if (count($revisions) > 1) {
        echo '<h3 style="margin-top:1.2rem">Revisions of this close</h3><table class="dtable"><tr><th>Revision</th><th>Worked out (UTC)</th><th>Why</th></tr>';
        foreach ($revisions as $r) {
            $label = 'Revision '.(int)$r['revision'].((int)$r['is_current'] === 1 ? ' (standing)' : '');
            echo '<tr><td>'.((int)$r['id'] === $week['id'] ? '<b>'.esc($label).'</b>' : '<a class="adm-link" href="'.esc($self(['week' => (int)$r['id']])).'">'.esc($label).'</a>').'</td>'
                .'<td>'.esc((string)$r['calculated_at']).'</td><td>'.esc(ucfirst((string)$r['reason'])).'</td></tr>';
        }
        echo '</table>';
    }
    echo '</div>';
} else {
    /* ---------- one Brand Partner's statement for the week, and the cards preview ---------- */
    $summary = json_decode((string)$row['summary_json'], true) ?: [];
    $input = plan_weeks_unpack((string)$row['input_gz']);
    $sameRules = plan_screens_same_rules($row, $rules);
    /* a country-limited operator sees other partners' IDs only inside their countries */
    $shown = $limited ? static fn (string $id): bool => admin_member_in_scope($db, $id) : null;
    $statement = plan_screens_statement(plan_screens_load_lines($db, (int)$row['id'], $scope, $memberId), $summary, $input, $rules, $shown, $sameRules);
    $again = $sameRules ? plan_screens_again(plan_screens_load_state_before($db, $row, $family), $input, $rules, plan_weeks_lines($db, (int)$row['id']), (string)$row['state_sha256']) : null;
    $close = (string)$row['close_at'];
    echo '<p><a class="adm-link" href="'.esc($self(['week' => (int)$row['id']])).'">&larr; The week</a> · <a class="adm-link" href="/m/admin/member.php?id='.esc(rawurlencode($memberId)).'">Brand Partner '.esc($memberId).'</a></p>';
    echo '<div class="dpanel"><h3>Statement · '.esc($memberId).' · week closing '.esc($lagos($close)).' Lagos time · revision '.(int)$row['revision'].((int)$row['is_current'] === 1 ? '' : ' (replaced)').'</h3>';
    echo '<p><b>Shadow week. Nothing is paid from it.</b></p>';
    echo '<p data-q="sentence">'.esc($statement['sentence']).'</p>';
    echo '<div style="overflow-x:auto"><table class="dtable"><tr><th>For</th><th>From</th><th class="r">Points</th><th class="r">Rate</th><th class="r">Earned</th><th class="r">Cut</th><th class="r">Paid</th></tr>';
    if (!$statement['lines']) echo '<tr><td colspan="7">No pay lines in this week.</td></tr>';
    foreach ($statement['lines'] as $l) {
        echo '<tr data-q="line"><td>'.esc($l['label']).($l['star'] ? ' *' : '').'</td><td>'.esc($l['from']).'</td><td class="r">'.esc($l['points']).'</td><td class="r">'.esc($l['rate']).'</td>'
            .'<td class="r">'.esc($usd($l['before'])).'</td><td class="r">'.esc($usd($l['cut'])).'</td><td class="r">'.esc($usd($l['paid'])).'</td></tr>';
    }
    echo '</table></div>';

    echo '<h3 style="margin-top:1.2rem">At the close</h3>';
    if ($again === null) {
        echo '<p class="adm-muted">The figures at the close cannot be checked for this revision, so they are not shown.</p>';
    } else {
        $f = plan_screens_close_figures($again, $memberId, $rules, $firstClose);
        $exp = array_map(static fn ($e) => ucfirst($e[0]).' '.$pts($e[1]).' at the close of '.$lagos($e[3]), $f['expiring']);
        echo '<table class="dtable" data-q="close-figures">'
            .'<tr><td>Own points in the 28 days</td><td>'.esc($pts($f['own'])).'</td></tr>'
            .'<tr><td>Binary rate they gave</td><td>'.esc($f['rate'] > 0 ? $f['rate'].'%' : 'None (under '.$pts((int)end($rules['binary_rates'])[0] * 1000).' points)').'</td></tr>'
            .'<tr><td>Rank hit</td><td>'.esc($f['rank'] > 0 ? plan_screens_rank_name($f['rank'], $rules) : 'None').'</td></tr>'
            .'<tr><td>Carry used by the binary</td><td>'.esc($pts($f['used'])).' a side</td></tr>'
            .'<tr><td>Carry after the close</td><td>Left '.esc($pts($f['left'])).', right '.esc($pts($f['right'])).'</td></tr>'
            .'<tr><td>Carry cleared</td><td>'.esc($f['cleared'] ? 'Yes: under '.$pts((int)$rules['carry_points'] * 1000).' own points, all carry was cleared' : 'No').'</td></tr>'
            .'<tr><td>Carry expiring within 4 weeks</td><td>'.esc($exp ? implode('; ', $exp) : 'None').'</td></tr>'
            .'</table>';
    }

    $fixes = plan_screens_load_corrections($db, $family, $memberId, $close);
    echo '<h3 style="margin-top:1.2rem">Corrections</h3>';
    if (!$fixes) {
        echo '<p class="adm-muted">None.</p>';
    } else {
        echo '<table class="dtable"><tr><th>Week changed</th><th>For</th><th>Change</th><th class="r">Amount</th><th>With the close of</th><th>Why</th></tr>';
        foreach ($fixes as $c) {
            echo '<tr data-q="correction"><td>'.esc($lagos((string)$c['for_close'])).'</td><td>'.esc(plan_screens_way_label((string)$c['way'])).'</td><td>'.((int)$c['cents'] < 0 ? 'Taken back' : 'Added').'</td>'
                .'<td class="r">'.esc($usd((int)$c['cents'])).'</td><td>'.esc($lagos((string)$c['pay_close'])).'</td><td>'.esc(ucfirst((string)$c['reason'])).'</td></tr>';
        }
        echo '</table>';
    }

    $mine = plan_screens_load_partner_weeks($db, $family, $memberId);
    if ($mine) {
        echo '<h3 style="margin-top:1.2rem">Weeks with pay lines</h3><p>';
        foreach ($mine as $i => $w) echo ($i ? ' · ' : '').'<a class="adm-link" href="'.esc($self(['week' => (int)$w['id'], 'member' => $memberId])).'">'.esc($lagos((string)$w['close_at']).': '.$usd((int)$w['paid'])).'</a>';
        echo '</p>';
    }
    echo '</div>';

    /* ---------- the back office cards, from the latest standing week ---------- */
    $latest = $current ? plan_weeks_row($db, (int)end($current)['id']) : null;
    if ($latest && $latest['state_gz'] !== null && !plan_screens_same_rules($latest, $rules)) {
        echo '<div class="dpanel" style="margin-top:18px"><p class="adm-muted">The back office cards preview is not shown: the latest week was worked out with earlier rules.</p></div>';
    } elseif ($latest && $latest['state_gz'] !== null) {
        $earned = ['before' => 0, 'paid' => 0, 'weeks' => count($mine)];
        foreach ($mine as $w) { $earned['before'] += (int)$w['before_cents']; $earned['paid'] += (int)$w['paid']; }
        $c = plan_screens_cards(plan_weeks_unpack((string)$latest['state_gz']), $memberId, $rules, $firstClose, $earned);
        $p = $c['points'];
        $width = min(100, intdiv($p['own'], 1000));
        echo '<div class="dpanel" style="margin-top:18px" data-q="cards"><h3>Preview from shadow weeks. Partners do not see this yet.</h3>';
        echo '<p class="adm-muted">As at the close of '.esc($lagos($c['close_at'])).' Lagos time.</p><div class="dgrid">';
        echo '<div class="dstat"><div class="dlab">Points this cycle</div><div class="dval">'.esc($pts($p['own'])).'</div>'
            .'<div style="position:relative;height:10px;background:var(--line);border-radius:5px;margin:.5rem 0"><div style="width:'.$width.'%;height:100%;background:var(--ink);border-radius:5px"></div>';
        foreach ($p['marks'] as [$at]) echo '<span style="position:absolute;top:-3px;left:'.min(100, intdiv($at, 1000)).'%;width:2px;height:16px;background:var(--muted)"></span>';
        echo '</div><div class="dsub">'.esc(implode(' · ', array_map(static fn ($m) => $pts($m[0]).' ('.$m[1].'%)', $p['marks']))).'</div>'
            .'<div class="dsub">'.esc($p['rate'] > 0 ? 'Binary at '.$p['rate'].'%.' : 'Binary not paid yet.').'</div></div>';
        $exp = array_map(static fn ($e) => ucfirst($e[0]).' '.$pts($e[1]).' by '.$lagos($e[3]), $c['expiring']);
        echo '<div class="dstat"><div class="dlab">Carry expiring within 4 weeks</div><div class="dsub">'.esc($exp ? implode('; ', $exp) : 'None').'</div></div>';
        $u = $c['unpaid'];
        echo '<div class="dstat"><div class="dlab">Unpaid binary points</div><div class="dsub">'
            .esc('Left '.$pts($u['left']['full']).' of '.$pts($c['leg_minimum']).' needed (paid on '.$pts($u['left']['pay']).')').'<br>'
            .esc('Right '.$pts($u['right']['full']).' of '.$pts($c['leg_minimum']).' needed (paid on '.$pts($u['right']['pay']).')').'</div></div>';
        $r = $c['rank'];
        echo '<div class="dstat"><div class="dlab">Rank</div><div class="dsub">'.esc('Title: '.plan_screens_rank_name($r['title'], $rules).'. Highest at an active close: '.plan_screens_rank_name($r['reached'], $rules).'.')
            .($r['next'] ? '<br>'.esc('Next, '.$r['next']['name'].': '.$pts($r['next']['small']).' points on the smaller side and '.$pts($r['next']['line']).' in the enrollment line in one week.') : '').'</div></div>';
        if ($c['halves']) {
            echo '<div class="dstat"><div class="dlab">Second award half</div><div class="dsub">';
            foreach ($c['halves'] as $h) echo esc($h['name'].' '.$usd($h['cents']).': '.$h['have'].' of '.$h['need'].' active closes in '.$h['month'].', '.$h['closes_left'].($h['closes_left'] === 1 ? ' close left.' : ' closes left.')).'<br>';
            echo '</div></div>';
        }
        $ls = $c['lifestyle'];
        echo '<div class="dstat"><div class="dlab">Lifestyle this month</div><div class="dsub">'.esc($ls['closes'].($ls['closes'] === 1 ? ' active close' : ' active closes').' at '.plan_screens_rank_name($ls['from'], $rules).' or above ('.$ls['need'].' needed).')
            .implode('', array_map(static fn ($x) => '<br>'.esc('Paid this year at '.$x['name'].': '.$x['paid'].' of '.$x['most'].'.'), $ls['paid'])).'</div></div>';
        $cu = $c['customers'];
        echo '<div class="dstat"><div class="dlab">Customer reorder points this month</div><div class="dval">'.esc($pts($cu['points'])).'</div><div class="dsub">'
            .esc(($cu['rate'] > 0 ? 'Customer bonus at '.$cu['rate'].'%. ' : '').($cu['next'] ? ($cu['next']['from'] > 0 ? $pts($cu['next']['from']).' for '.$cu['next']['rate'].'%.' : 'Any repeat customer points for '.$cu['next']['rate'].'%.') : 'Top tier.')).'</div></div>';
        $e = $c['earned'];
        echo '<div class="dstat"><div class="dlab">Earned since the first shadow week</div><div class="dval">'.esc($usd($e['before'])).'</div><div class="dsub">'.esc('Paid in shadow '.$usd($e['paid']).', over '.$e['weeks'].($e['weeks'] === 1 ? ' week.' : ' weeks.')).'</div></div>';
        echo '</div></div>';
    }
}
admin_foot();
