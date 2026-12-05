<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/compensation_adjustments.php';
admin_guard();

$db = db();
$operator = admin_operator_id();
$canOperate = $operator !== '' && admin_role_allows(['finance', 'admin']);
$message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canOperate) $error = 'A named finance or admin operator is required.';
    elseif (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif (admin_country_limited() && !admin_member_in_scope($db, (string)($_POST['action'] ?? '') === 'request'
        ? strtoupper(trim((string)($_POST['member_id'] ?? '')))
        : (string)a_scalar('SELECT participant_id FROM m_comp_adjustments WHERE id='.(int)($_POST['adjustment_id'] ?? 0), ''))) {
        /* a Brand Partner outside this operator's countries (admin_country_scope() in inc.php) */
        http_response_code(404);
        $error = 'Brand Partner not found.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'request') {
            $points = (float)($_POST['points'] ?? 0) * ((string)($_POST['direction'] ?? 'credit') === 'debit' ? -1 : 1);
            [$ok, $result] = compensation_adjustment_request($db, strtoupper(trim((string)($_POST['member_id'] ?? ''))), $points, (string)($_POST['reason'] ?? ''), $operator);
            $ok ? $message = 'Adjustment requested. A different admin must approve it.' : $error = $result;
        } elseif ($action === 'decide') {
            [$ok, $result] = compensation_adjustment_decide($db, (int)($_POST['adjustment_id'] ?? 0), $operator, (string)($_POST['decision'] ?? ''), (string)($_POST['note'] ?? ''));
            $ok ? $message = $result : $error = $result;
        } else $error = 'Choose a valid action.';
    }
}
$open = a_rows("SELECT a.*,p.display_name FROM m_comp_adjustments a LEFT JOIN m_people p ON p.legacy_distributor_id=a.participant_id WHERE a.status='requested' AND ".admin_member_scope_sql('a.participant_id')." ORDER BY a.id");
$done = a_rows("SELECT a.*,p.display_name FROM m_comp_adjustments a LEFT JOIN m_people p ON p.legacy_distributor_id=a.participant_id WHERE a.status<>'requested' AND ".admin_member_scope_sql('a.participant_id')." ORDER BY a.id DESC LIMIT 50");
$fieldStyle = 'style="width:100%;padding:.45rem .5rem;border:1px solid var(--line);border-radius:6px;font-family:inherit"';

admin_head('Point adjustments', 'adjustments');
admin_pagehead('Point adjustments', 'Credit or debit a Brand Partner\'s earnings in points, with a reason. A different admin approves every adjustment.');
if ($message) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dcols">
 <section class="dpanel"><h3>Request an adjustment</h3>
  <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="request">
   <label>Member ID</label><input name="member_id" required <?= $fieldStyle ?>>
   <label>Direction</label><select name="direction" <?= $fieldStyle ?>><option value="credit">Credit (add to available)</option><option value="debit">Debit (take back)</option></select>
   <label>Points</label><input name="points" inputmode="decimal" required <?= $fieldStyle ?>>
   <label>Reason</label><input name="reason" required minlength="10" <?= $fieldStyle ?>>
   <button class="btn btn-teal" style="margin-top:.8rem" <?= $canOperate ? '' : 'disabled' ?>>Request</button>
  </form>
  <p class="adm-muted" style="margin-top:.6rem">A debit larger than the available balance takes what is there and recovers the rest from future pay for up to 12 months. Balances never go negative.</p>
 </section>
 <section class="dpanel"><h3>Waiting for approval</h3>
  <table class="dtable"><tr><th>Brand Partner</th><th class="r">Points</th><th>Reason</th><th>By</th><th>Decide</th></tr>
  <?php if (!$open): ?><tr><td colspan="5">None.</td></tr><?php endif; ?>
  <?php foreach ($open as $a): ?><tr><td><?= esc($a['display_name'] ?: $a['participant_id']) ?><br><span class="adm-muted"><?= esc($a['participant_id']) ?></span></td><td class="r"><?= esc(number_format((float)$a['points'], 2)) ?></td><td><?= esc($a['reason']) ?></td><td><?= esc($a['requested_by']) ?></td>
   <td><?php if ($canOperate && $a['requested_by'] !== $operator): ?><form method="post" style="display:flex;gap:.3rem"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="action" value="decide"><input type="hidden" name="adjustment_id" value="<?= (int)$a['id'] ?>"><button class="btn btn-teal" name="decision" value="approve">Approve</button><button class="btn btn-out" name="decision" value="reject">Reject</button></form><?php else: ?><span class="adm-muted">Waiting for a different admin</span><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </table>
 </section>
</div>
<div class="dpanel" style="margin-top:18px"><h3>History</h3>
 <table class="dtable"><tr><th>When</th><th>Brand Partner</th><th class="r">Points</th><th>Applied</th><th>Status</th><th>Requested / decided</th><th>Reason</th></tr>
 <?php foreach ($done as $a): ?><tr><td><?= esc(substr((string)($a['decided_at'] ?: $a['requested_at']), 0, 16)) ?></td><td><?= esc($a['participant_id']) ?></td><td class="r"><?= esc(number_format((float)$a['points'], 2)) ?></td>
  <td><?= esc(number_format((float)$a['applied_available'], 2)) ?><?= (float)$a['applied_clawback'] > 0 ? ' + '.esc(number_format((float)$a['applied_clawback'], 2)).' to recover' : '' ?></td><td><?= a_pill($a['status']) ?></td><td><?= esc($a['requested_by']) ?> / <?= esc($a['decided_by']) ?></td><td><?= esc($a['reason']) ?></td></tr><?php endforeach; ?>
 </table></div>
<?php admin_foot(); ?>
