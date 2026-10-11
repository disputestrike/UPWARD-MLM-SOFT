<?php
declare(strict_types=1);
/* Brand Partners: searchable, filterable, paginated list, plus the queue of two-person
   member changes (sponsor moves, placement moves, terminations) waiting for a second operator. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/members.php';
members_page_guard();

$db = db();
if (!$db) { http_response_code(503); exit('Database unavailable.'); }
$operator = members_operator();
$scope = members_current_scope();
$tab = (string)($_GET['tab'] ?? 'list') === 'changes' ? 'changes' : 'list';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        members_flash([false, 'Your session expired. Please retry.']);
    } else {
        $ref = trim((string)($_POST['ref'] ?? ''));
        $decision = (string)($_POST['decision'] ?? '');
        $request = $ref !== '' ? member_change_get($db, $ref) : null;
        $target = $request ? member_get($db, (string)$request['member_id']) : null;
        if (!$request || !$target || !member_visible($target, $scope)) members_flash([false, 'Change request not found.']);
        elseif ($decision === 'cancel') members_flash(member_change_decide($db, $ref, 'cancel', $operator, (string)($_POST['note'] ?? '')));
        elseif (!members_can([])) members_flash([false, 'Only the admin role can approve or reject member changes.']);
        else members_flash(member_change_decide($db, $ref, $decision, $operator, (string)($_POST['note'] ?? '')));
    }
    header('Location: /m/admin/members.php?tab=changes');
    exit;
}

$flash = members_flash();
$filters = [
    'q' => trim((string)($_GET['q'] ?? '')),
    'rank' => trim((string)($_GET['rank'] ?? '')),
    'status' => trim((string)($_GET['status'] ?? '')),
    'country' => strtoupper(trim((string)($_GET['country'] ?? ''))),
    'joined_from' => trim((string)($_GET['joined_from'] ?? '')),
    'joined_to' => trim((string)($_GET['joined_to'] ?? '')),
    'active' => trim((string)($_GET['active'] ?? '')),
];
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = (int)($_GET['per'] ?? 50);
$result = member_search($db, $filters, $page, $perPage, $scope);
$countries = countries_all();
$ranks = member_rank_options($db);
$pending = member_change_list($db, 'pending', '', 200);
$pending = array_values(array_filter($pending, static function ($row) use ($db, $scope) {
    if (!$scope) return true;
    $m = member_get($db, (string)$row['member_id']);
    return $m && member_visible($m, $scope);
}));
$recent = $tab === 'changes' ? array_values(array_filter(member_change_list($db, '', '', 60), static function ($r) use ($db, $scope) {
    if ($r['status'] === 'pending') return false;
    if (!$scope) return true;
    $m = member_get($db, (string)$r['member_id']);
    return $m && member_visible($m, $scope);
})) : [];
$canApprove = members_can([]) && members_named_operator($operator);

admin_head('Brand Partners', 'members');
echo members_admin_styles();
admin_pagehead('Brand Partners', 'Search, filter and open any Brand Partner. Sponsor and placement moves and terminations need a second operator.');
if ($flash) echo '<div class="auth-alert'.($flash[0] ? ' adm-ok' : '').'">'.esc($flash[1]).'</div>';
if ($scope) echo '<p class="adm-note">Your operator account sees Brand Partners in: '.esc(implode(', ', $scope)).'.</p>';
?>
<div class="adm-filters">
  <a href="/m/admin/members.php" class="<?= $tab === 'list' ? 'on' : '' ?>">All Brand Partners <span class="adm-count"><?= number_format($result['total']) ?></span></a>
  <a href="/m/admin/members.php?tab=changes" class="<?= $tab === 'changes' ? 'on' : '' ?>">Waiting for approval <span class="adm-count"><?= count($pending) ?></span></a>
  <a href="/m/admin/genealogy.php">Genealogy</a>
  <?php if (members_can([])): ?><a href="/m/admin/distributor-entry.php">Add Brand Partner</a><?php endif; ?>
</div>

<?php if ($tab === 'changes'): ?>
<div class="adm-panel">
  <h2 class="adm-panel-h">Waiting for a second operator</h2>
  <?php if (!$pending): ?><p class="adm-empty">Nothing is waiting for approval.</p><?php else: ?>
  <table class="adm-table"><tr><th>Request</th><th>Brand Partner</th><th>Change</th><th>Reason</th><th>Asked by</th><th>Decision</th></tr>
  <?php foreach ($pending as $row): $mine = hash_equals((string)$row['requested_by'], $operator); ?>
    <tr>
      <td><?= esc($row['request_ref']) ?><br><span class="adm-muted"><?= esc($row['requested_at']) ?></span></td>
      <td><a class="adm-link" href="/m/admin/member.php?id=<?= rawurlencode($row['member_id']) ?>"><?= esc($row['member_id']) ?></a></td>
      <td><?= esc(member_change_summary($row)) ?></td>
      <td><?= esc($row['reason']) ?></td>
      <td><?= esc($row['requested_by']) ?></td>
      <td>
        <form method="post" class="adm-actions" style="justify-content:flex-start">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="ref" value="<?= esc($row['request_ref']) ?>">
          <?php if ($mine): ?>
            <span class="adm-muted">You asked; another operator decides.</span>
            <button class="btn btn-out" name="decision" value="cancel">Withdraw</button>
          <?php elseif ($canApprove): ?>
            <input name="note" maxlength="500" placeholder="Note (required to reject)" style="border:1px solid var(--line);border-radius:8px;padding:.45rem .6rem">
            <button class="btn btn-teal" name="decision" value="approve">Approve</button>
            <button class="btn btn-out" name="decision" value="reject">Reject</button>
          <?php else: ?>
            <span class="adm-muted">An admin operator decides.</span>
          <?php endif; ?>
        </form>
      </td>
    </tr>
  <?php endforeach; ?></table><?php endif; ?>
</div>
<div class="adm-panel">
  <h2 class="adm-panel-h">Recently decided</h2>
  <?php if (!$recent): ?><p class="adm-empty">No decided requests yet.</p><?php else: ?>
  <table class="adm-table"><tr><th>Request</th><th>Brand Partner</th><th>Change</th><th>Outcome</th><th>Asked / decided by</th><th>Decided</th></tr>
  <?php foreach ($recent as $row): ?>
    <tr><td><?= esc($row['request_ref']) ?></td><td><a class="adm-link" href="/m/admin/member.php?id=<?= rawurlencode($row['member_id']) ?>"><?= esc($row['member_id']) ?></a></td>
      <td><?= esc(member_change_summary($row)) ?></td><td><?= a_pill($row['status']) ?><?= $row['decision_note'] !== '' ? '<br><span class="adm-muted">'.esc($row['decision_note']).'</span>' : '' ?></td>
      <td><?= esc($row['requested_by']) ?> / <?= esc($row['decided_by']) ?></td><td><?= esc((string)$row['decided_at']) ?></td></tr>
  <?php endforeach; ?></table><?php endif; ?>
</div>
<?php else: ?>
<form method="get" class="mf" action="/m/admin/members.php">
  <label>Search<input name="q" value="<?= esc($filters['q']) ?>" placeholder="ID, name, email or phone"></label>
  <label>Rank<select name="rank"><option value="">Any rank</option><?php foreach ($ranks as $rank => $label): ?><option value="<?= (int)$rank ?>"<?= $filters['rank'] !== '' && (int)$filters['rank'] === (int)$rank ? ' selected' : '' ?>><?= esc($rank.' · '.$label) ?></option><?php endforeach; ?></select></label>
  <label>Status<select name="status"><option value="">Any status</option><?php foreach (MEMBER_STATUSES as $status): ?><option<?= $filters['status'] === $status ? ' selected' : '' ?>><?= esc($status) ?></option><?php endforeach; ?></select></label>
  <label>Country<select name="country"><option value="">Any country</option><?php foreach ($countries as $code => $country): if ($scope && !in_array($code, $scope, true)) continue; ?><option value="<?= esc($code) ?>"<?= $filters['country'] === $code ? ' selected' : '' ?>><?= esc($country['name']) ?></option><?php endforeach; ?><?php if (!$scope): ?><option value="NONE"<?= $filters['country'] === 'NONE' ? ' selected' : '' ?>>Not recorded</option><?php endif; ?></select></label>
  <label>Joined from<input type="date" name="joined_from" value="<?= esc($filters['joined_from']) ?>"></label>
  <label>Joined to<input type="date" name="joined_to" value="<?= esc($filters['joined_to']) ?>"></label>
  <label>Active this cycle<select name="active"<?= $result['activity_available'] ? '' : ' disabled' ?>><option value="">Either</option><option value="yes"<?= $filters['active'] === 'yes' ? ' selected' : '' ?>>Active</option><option value="no"<?= $filters['active'] === 'no' ? ' selected' : '' ?>>Not active</option></select></label>
  <label>Per page<select name="per"><?php foreach ([25, 50, 100, 200] as $n): ?><option<?= $result['per_page'] === $n ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label>
  <div style="display:flex;gap:.4rem"><button class="btn btn-teal" type="submit">Filter</button><a class="btn btn-out" href="/m/admin/members.php">Clear</a></div>
</form>
<?php if (!$result['activity_available']): ?><p class="adm-note">The "active this cycle" filter needs the compensation engine's activity rules, which are not installed in this build.</p><?php endif; ?>
<?php if ($result['capped']): ?><p class="adm-note">The active filter checked the first 3,000 matches only. Narrow the search to see everyone.</p><?php endif; ?>
<div class="adm-panel">
  <div class="adm-panel-bar"><h2 class="adm-panel-h"><?= number_format($result['total']) ?> Brand Partner<?= $result['total'] === 1 ? '' : 's' ?></h2><span class="adm-muted">Page <?= $result['page'] ?> of <?= $result['pages'] ?></span></div>
  <table class="adm-table"><tr><th>Member</th><th>Contact</th><th>Rank</th><th>Country</th><th>Sponsor</th><th>Placement</th><th>Joined</th><th>Status</th></tr>
  <?php if (!$result['rows']): ?><tr><td colspan="8" class="adm-empty">No Brand Partners match these filters.</td></tr><?php endif; ?>
  <?php foreach ($result['rows'] as $row): ?>
    <tr>
      <td><a class="adm-link" href="/m/admin/member.php?id=<?= rawurlencode($row['member_id']) ?>"><?= esc($row['display_name'] ?: $row['member_id']) ?></a><br><span class="adm-muted"><?= esc($row['member_id']) ?></span></td>
      <td><?= esc($row['canonical_email']) ?><br><span class="adm-muted"><?= esc($row['phone']) ?></span></td>
      <td><?= esc(member_rank_name((int)$row['current_rank'])) ?></td>
      <td><?= esc($row['country_code'] ?: '—') ?></td>
      <td><?= $row['sponsor_id'] !== '' ? '<a class="adm-link" href="/m/admin/member.php?id='.rawurlencode($row['sponsor_id']).'">'.esc($row['sponsor_id']).'</a>' : '—' ?></td>
      <td><?= $row['parent_id'] !== '' ? esc($row['parent_id'].' · '.($row['leg'] === 'L' ? 'left' : ($row['leg'] === 'R' ? 'right' : $row['leg']))) : '—' ?></td>
      <td><?= esc(members_date($row['joined_at'])) ?></td>
      <td><?= a_pill($row['status']) ?><?php if (isset($row['activity'])): ?><br><span class="adm-muted"><?= !empty($row['activity']['active']) ? 'active this cycle' : 'not active this cycle' ?></span><?php endif; ?></td>
    </tr>
  <?php endforeach; ?></table>
  <?= members_pager(array_filter($filters + ['per' => $result['per_page']], static fn($v) => $v !== '' && $v !== null), $result['page'], $result['pages'], '/m/admin/members.php') ?>
</div>
<?php endif; ?>
<?php admin_foot();
