<?php
require_once __DIR__.'/inc.php'; admin_guard();
/* Partner announcements: write, schedule, publish and archive notices for the Business Center,
   optionally only for Brand Partners at or above a rank, and see who has read each one. */
if (!admin_role_allows(['marketing', 'admin'])) { http_response_code(403); exit('Marketing or admin role required.'); }
$db = db();
$operator = admin_operator_id();
$msg = '';
$error = '';
$editId = (int)($_GET['edit'] ?? 0);
$form = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = (string)($_POST['act'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $result = null;
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please retry.';
    } elseif ($act === 'save') {
        $form = [
            'title' => (string)($_POST['title'] ?? ''), 'body' => (string)($_POST['body'] ?? ''), 'min_rank' => (int)($_POST['min_rank'] ?? 0),
            'pinned' => !empty($_POST['pinned']), 'publish_at' => (string)($_POST['publish_at'] ?? ''), 'expires_at' => (string)($_POST['expires_at'] ?? ''),
        ];
        $result = announcement_save($db, $id, $form, $operator);
        if ($result['ok']) { $form = null; $editId = 0; } else { $editId = $id; }
    } elseif (in_array($act, ['published', 'draft', 'archived'], true)) {
        $result = announcement_set_status($db, $id, $act, $operator);
    } else {
        $error = 'Unknown action.';
    }
    if (is_array($result)) { if ($result['ok']) $msg = $result['message']; else $error = $result['message']; }
}

/* Rank names from the compensation plan when it is installed; plain numbers otherwise. */
$ranks = [0 => 'All Brand Partners'];
if (function_exists('rank_ladder')) {
    try {
        foreach ((array)rank_ladder() as $rank) {
            if (isset($rank['rank']) && (int)$rank['rank'] > 0) $ranks[(int)$rank['rank']] = 'Rank '.(int)$rank['rank'].' '.(string)($rank['name'] ?? '').' and above';
        }
    } catch (Throwable $e) {
    }
}
if (count($ranks) === 1) for ($rank = 1; $rank <= 8; $rank++) $ranks[$rank] = 'Rank '.$rank.' and above';
$when = static fn($value) => $value ? esc(date('M j, Y H:i', strtotime((string)$value))) : '&mdash;';
$local = static fn($value) => $value ? date('Y-m-d\TH:i', strtotime((string)$value)) : '';

admin_head('Partner announcements', 'announcements');

$receiptsId = (int)($_GET['receipts'] ?? 0);
if ($receiptsId > 0 && ($announcement = announcement_get($db, $receiptsId))) {
    $receipts = announcement_read_receipts($db, $receiptsId, 2000);
    admin_pagehead('Read receipts', (string)$announcement['title']);
    ?>
    <p><a class="adm-link" href="/m/admin/announcements.php">&larr; All announcements</a></p>
    <div class="adm-stats">
      <div class="adm-stat"><span class="adm-stat-k">Read by</span><b><?= (int)$receipts['read'] ?></b><span class="adm-stat-s">Brand Partners</span></div>
      <div class="adm-stat"><span class="adm-stat-k">Audience</span><b><?= (int)$receipts['audience'] ?></b><span class="adm-stat-s"><?= esc($ranks[(int)$announcement['min_rank']] ?? 'Rank '.(int)$announcement['min_rank'].' and above') ?>, active today</span></div>
      <div class="adm-stat"><span class="adm-stat-k">Status</span><b style="font-size:1.2rem"><?= esc($announcement['status']) ?></b><span class="adm-stat-s">from <?= $when($announcement['publish_at']) ?></span></div>
    </div>
    <div class="adm-panel"><table class="adm-table">
      <tr><th>Brand Partner</th><th>Member ID</th><th>Read</th></tr>
      <?php if (!$receipts['rows']): ?><tr><td colspan="3" class="adm-empty">Nobody has opened it yet.</td></tr>
      <?php else: foreach ($receipts['rows'] as $row): ?><tr><td><?= esc($row['display_name'] ?: 'Brand Partner') ?></td><td><?= esc($row['legacy_distributor_id'] ?? '') ?></td><td><?= $when($row['read_at']) ?></td></tr><?php endforeach; endif; ?>
    </table></div>
    <?php
    admin_foot();
    exit;
}

$editing = $editId > 0 ? announcement_get($db, $editId) : null;
$values = $form ?? ($editing ? [
    'title' => $editing['title'], 'body' => $editing['body'], 'min_rank' => (int)$editing['min_rank'], 'pinned' => (int)$editing['pinned'] === 1,
    'publish_at' => $local($editing['publish_at']), 'expires_at' => $local($editing['expires_at']),
] : ['title' => '', 'body' => '', 'min_rank' => 0, 'pinned' => false, 'publish_at' => '', 'expires_at' => '']);
$status = (string)($_GET['status'] ?? '');
$rows = announcements_admin_list($db, $status);
admin_pagehead('Partner announcements', 'Notices shown in every Brand Partner\'s Business Center, with read receipts.');
if ($msg) echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-cols">
  <div class="adm-panel">
    <div class="adm-panel-h"><?= $editId > 0 ? 'Edit announcement' : 'New announcement' ?></div>
    <form method="post" class="adm-form">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)$editId ?>">
      <label class="field"><span>Title</span><input name="title" maxlength="160" required value="<?= esc($values['title']) ?>"></label>
      <label class="field"><span>Message (plain text; line breaks are kept)</span><textarea name="body" rows="8" maxlength="10000" required><?= esc($values['body']) ?></textarea></label>
      <label class="field"><span>Who sees it</span><select name="min_rank"><?php foreach ($ranks as $rank => $label): ?><option value="<?= (int)$rank ?>"<?= (int)$values['min_rank'] === (int)$rank ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span>Show from (optional; server time <?= esc(date('T')) ?>)</span><input type="datetime-local" name="publish_at" value="<?= esc($values['publish_at']) ?>"></label>
      <label class="field"><span>Show until (optional)</span><input type="datetime-local" name="expires_at" value="<?= esc($values['expires_at']) ?>"></label>
      <label class="field" style="display:flex;gap:.4rem;align-items:center"><input type="checkbox" name="pinned" value="1" style="width:auto"<?= !empty($values['pinned']) ? ' checked' : '' ?>> Pin to the top</label>
      <div class="adm-form-actions"><button class="btn btn-teal"><?= $editId > 0 ? 'Save changes' : 'Save draft' ?></button><?php if ($editId > 0): ?><a class="btn btn-out" href="/m/admin/announcements.php">Cancel</a><?php endif; ?></div>
    </form>
    <div class="adm-note">New announcements are saved as drafts. Publish one to show it in the Business Center from its start date. Words Upward does not use with Brand Partners (downline, recruit, passive income, get rich, distributor) are refused.</div>
  </div>
  <div class="adm-panel">
    <div class="adm-panel-bar"><div class="adm-panel-h">Announcements</div>
      <div class="adm-filters" style="margin:0"><?php foreach (['' => 'All', 'published' => 'Published', 'draft' => 'Drafts', 'archived' => 'Archived'] as $key => $label): ?><a href="/m/admin/announcements.php<?= $key !== '' ? '?status='.esc($key) : '' ?>"<?= $status === $key ? ' class="on"' : '' ?>><?= esc($label) ?></a><?php endforeach; ?></div></div>
    <table class="adm-table">
      <tr><th>Announcement</th><th>Status</th><th>Read</th><th></th></tr>
      <?php if (!$rows): ?><tr><td colspan="4" class="adm-empty">No announcements yet.</td></tr>
      <?php else: foreach ($rows as $row): ?>
        <tr>
          <td><b><?= esc($row['title']) ?></b><?= (int)$row['pinned'] === 1 ? ' <span class="adm-muted">(pinned)</span>' : '' ?><br><span class="adm-muted"><?= esc($ranks[(int)$row['min_rank']] ?? 'Rank '.(int)$row['min_rank'].' and above') ?> &middot; <?= $when($row['publish_at']) ?><?= $row['expires_at'] ? ' to '.$when($row['expires_at']) : '' ?></span></td>
          <td><?= a_pill($row['status']) ?></td>
          <td><a class="adm-link" href="/m/admin/announcements.php?receipts=<?= (int)$row['id'] ?>"><?= (int)$row['read_count'] ?></a></td>
          <td><div class="adm-actions">
            <a class="btn btn-out" href="/m/admin/announcements.php?edit=<?= (int)$row['id'] ?>">Edit</a>
            <?php foreach ($row['status'] === 'published' ? ['draft' => 'Unpublish', 'archived' => 'Archive'] : ($row['status'] === 'draft' ? ['published' => 'Publish', 'archived' => 'Archive'] : ['draft' => 'Restore as draft']) as $next => $label): ?>
              <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="<?= esc($next) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn <?= $next === 'published' ? 'btn-teal' : 'btn-out' ?>"><?= esc($label) ?></button></form>
            <?php endforeach; ?>
          </div></td>
        </tr>
      <?php endforeach; endif; ?>
    </table>
  </div>
</div>
<?php admin_foot();
