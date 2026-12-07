<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/compensation_close.php';
require_once __DIR__.'/../inc/ranks.php';
require_once __DIR__.'/../inc/activity.php';
admin_guard();

$db = db();
$operator = admin_operator_id();
$canDecide = $operator !== '' && admin_role_allows(['finance', 'admin']);
$message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canDecide) $error = 'A named finance or admin operator is required.';
    elseif (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif (admin_country_limited() && !admin_member_in_scope($db, (string)($_POST['action'] ?? '') === 'request'
        ? trim((string)($_POST['member_id'] ?? ''))
        : (string)a_scalar('SELECT participant_id FROM m_rank_overrides WHERE id='.(int)($_POST['override_id'] ?? 0), ''))) {
        /* a Brand Partner outside this operator's countries (admin_country_scope() in inc.php), as in Admin > Point adjustments */
        http_response_code(404);
        $error = 'Brand Partner not found.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'request') {
            $rankRaw = trim((string)($_POST['rank'] ?? ''));
            [$ok, $result] = rank_override_request($db, (string)($_POST['member_id'] ?? ''), $rankRaw === 'clear' ? null : (int)$rankRaw, (string)($_POST['reason'] ?? ''), $operator);
            $ok ? $message = 'Override requested. A different admin must approve it.' : $error = $result;
        } elseif ($action === 'decide') {
            [$ok, $result] = rank_override_decide($db, (int)($_POST['override_id'] ?? 0), $operator, (string)($_POST['decision'] ?? ''), (string)($_POST['note'] ?? ''));
            $ok ? $message = $result : $error = $result;
        } else $error = 'Choose a valid action.';
    }
}

$rules = comp_rules_current($db);
$counts = rank_counts($db);
$achievers = rank_achievers($db, 1, 100);
if (admin_country_limited()) $achievers = array_values(array_filter($achievers, static fn($r) => admin_member_in_scope($db, (string)$r['participant_id'])));
/* a country-limited operator sees their countries' Brand Partners only (admin_member_scope_sql() in inc.php) */
$open = a_rows("SELECT o.*,p.display_name FROM m_rank_overrides o LEFT JOIN m_people p ON p.legacy_distributor_id=o.participant_id WHERE o.status='requested' AND ".admin_member_scope_sql('o.participant_id')." ORDER BY o.id");
$recent = a_rows("SELECT o.*,p.display_name FROM m_rank_overrides o LEFT JOIN m_people p ON p.legacy_distributor_id=o.participant_id WHERE o.status<>'requested' AND ".admin_member_scope_sql('o.participant_id')." ORDER BY o.id DESC LIMIT 20");
$lookup = strtoupper(trim((string)($_GET['member'] ?? '')));
$status = null; $activity = null; $lookupHidden = false;
if ($lookup !== '' && admin_country_limited() && !admin_member_in_scope($db, $lookup)) $lookupHidden = true;
elseif ($lookup !== '') { $status = rank_status($db, $lookup); $activity = activity_status($db, $lookup); }
$fieldStyle = 'style="width:100%;padding:.45rem .5rem;border:1px solid var(--line);border-radius:6px;font-family:inherit"';

admin_head('Ranks', 'ranks');
admin_pagehead('Ranks', 'Worked out every week by the close: paid-as rank sets rates and caps; the title is the highest rank held '.(int)$rules['rank_hold_weeks'].' weeks in a row.');
if ($message) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dpanel"><h3>Brand Partners by rank</h3>
 <table class="dtable"><tr><th>#</th><th>Rank</th><th class="r">Paid as this week</th><th class="r">Title</th></tr>
 <?php foreach ($counts as $rank => $c): ?><tr><td><?= (int)$rank ?></td><td><?= esc($c['name']) ?></td><td class="r"><?= number_format($c['paid_as']) ?></td><td class="r"><?= number_format($c['title']) ?></td></tr><?php endforeach; ?>
 </table></div>

<div class="dcols">
 <section class="dpanel"><h3>Look up a Brand Partner</h3>
  <form method="get" class="asearch"><input name="member" value="<?= esc($lookup) ?>" placeholder="Member ID"><button class="btn btn-out">Show</button></form>
  <?php if ($lookupHidden): ?><p class="adm-muted">Brand Partner not found.</p><?php endif; ?>
  <?php if ($status): ?>
   <p><b><?= esc($lookup) ?></b>: paid as <b><?= esc($status['paid_as_name']) ?></b>, title <b><?= esc($status['title_name']) ?></b><?= $status['override_rank'] !== null ? ' (override floor: rank '.(int)$status['override_rank'].')' : '' ?>.</p>
   <?php if ($status['next']): $nx = $status['next']; ?>
    <p>Next: <b><?= esc($nx['name']) ?></b> — LTV <?= esc(number_format($nx['ltv'][0], 2)) ?> of <?= esc(number_format($nx['ltv'][1])) ?>, STV <?= esc(number_format($nx['stv'][0], 2)) ?> of <?= esc(number_format($nx['stv'][1])) ?>, own customers <?= (int)$nx['customers'][0] ?> of <?= (int)$nx['customers'][1] ?>, <?= (int)$nx['weeks'][0] ?> of <?= (int)$nx['weeks'][1] ?> weeks.</p>
   <?php endif; ?>
   <p>Activity: <?= $activity['active'] ? 'active until '.esc($activity['active_until']).' ('.(int)$activity['days_left'].' days)' : 'not active' ?> — <?= esc(number_format($activity['pv'], 2)) ?> of <?= esc(number_format($activity['pv_required'])) ?> PV this cycle; binary rate <?= esc(number_format($activity['binary_rate'] * 100, 1)) ?>%<?= $activity['binary_qualified'] ? ', binary qualified' : '' ?>.</p>
  <?php endif; ?>
 </section>
 <section class="dpanel"><h3>Request a rank override</h3>
  <p class="adm-muted">An override is a floor under the paid-as rank and title until cleared. It affects pay, so a different admin must approve it, and it applies from the next weekly close.</p>
  <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="request">
   <label>Member ID</label><input name="member_id" value="<?= esc($lookup) ?>" required <?= $fieldStyle ?>>
   <label>Rank</label><select name="rank" <?= $fieldStyle ?>><?php foreach ($rules['ranks'] as $row): ?><option value="<?= (int)$row['rank'] ?>"><?= (int)$row['rank'] ?> — <?= esc($row['name']) ?></option><?php endforeach; ?><option value="clear">Clear the override</option></select>
   <label>Reason</label><input name="reason" required minlength="10" <?= $fieldStyle ?>>
   <button class="btn btn-teal" style="margin-top:.8rem" <?= $canDecide ? '' : 'disabled' ?>>Request override</button>
  </form>
 </section>
</div>

<div class="dpanel" style="margin-top:18px"><h3>Overrides waiting for approval</h3>
 <table class="dtable"><tr><th>Brand Partner</th><th>Requested rank</th><th>Reason</th><th>Requested by</th><th>Decide</th></tr>
 <?php if (!$open): ?><tr><td colspan="5">None.</td></tr><?php endif; ?>
 <?php foreach ($open as $o): ?><tr><td><?= esc($o['display_name'] ?: $o['participant_id']) ?><br><span class="adm-muted"><?= esc($o['participant_id']) ?></span></td>
  <td><?= (int)$o['requested_rank'] === 9999 ? 'Clear override' : esc(comp_rank_name($rules, (int)$o['requested_rank'])) ?></td><td><?= esc($o['reason']) ?></td><td><?= esc($o['requested_by']) ?></td>
  <td><?php if ($canDecide && $o['requested_by'] !== $operator): ?><form method="post" style="display:flex;gap:.3rem"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="decide"><input type="hidden" name="override_id" value="<?= (int)$o['id'] ?>"><button class="btn btn-teal" name="decision" value="approve">Approve</button><button class="btn btn-out" name="decision" value="reject">Reject</button></form><?php else: ?><span class="adm-muted">Waiting for a different admin</span><?php endif; ?></td></tr>
 <?php endforeach; ?>
 </table></div>

<div class="dcols">
 <section class="dpanel"><h3>Recent promotions</h3>
  <table class="dtable"><tr><th>When</th><th>Brand Partner</th><th>Rank</th></tr>
  <?php if (!$achievers): ?><tr><td colspan="3">No promotions under the current plan yet.</td></tr><?php endif; ?>
  <?php foreach ($achievers as $r): ?><tr><td><?= esc(substr((string)$r['achieved_at'], 0, 10)) ?></td><td><?= esc($r['display_name'] ?: $r['participant_id']) ?></td><td><?= esc(comp_rank_name($rules, (int)$r['achieved_rank'])) ?></td></tr><?php endforeach; ?>
  </table>
 </section>
 <section class="dpanel"><h3>Override history</h3>
  <table class="dtable"><tr><th>Brand Partner</th><th>Rank</th><th>Status</th><th>By</th></tr>
  <?php foreach ($recent as $o): ?><tr><td><?= esc($o['participant_id']) ?></td><td><?= (int)$o['requested_rank'] === 9999 ? 'clear' : (int)$o['requested_rank'] ?></td><td><?= a_pill($o['status']) ?></td><td><?= esc($o['requested_by']) ?> / <?= esc($o['decided_by']) ?></td></tr><?php endforeach; ?>
  </table>
 </section>
</div>
<?php admin_foot(); ?>
