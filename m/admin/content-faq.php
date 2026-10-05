<?php
/* Admin: FAQ entries, grouped. Public page: /m/faq.php */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/content.php';

$db = db();
$error = '';
$editId = (int)($_GET['id'] ?? 0);
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (!$db) throw new RuntimeException('The database is not available.');
    if (!csrf_ok($_POST['csrf'] ?? '')) throw new InvalidArgumentException('Your session expired. Please try again.');
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'delete') {
      content_faq_delete($db, (int)($_POST['id'] ?? 0));
      header('Location: /m/admin/content-faq.php?deleted=1');
      exit;
    }
    if ($act === 'save') {
      $form = ['id'=>(int)($_POST['id'] ?? 0), 'group_name'=>(string)($_POST['group_name'] ?? ''), 'question'=>(string)($_POST['question'] ?? ''), 'answer'=>(string)($_POST['answer'] ?? ''), 'sort_order'=>(string)($_POST['sort_order'] ?? '100'), 'status'=>(string)($_POST['status'] ?? 'draft')];
      $saved = content_faq_save($db, $form, content_operator());
      header('Location: /m/admin/content-faq.php?id='.$saved.'&saved=1');
      exit;
    }
    throw new InvalidArgumentException('Unknown action.');
  } catch (InvalidArgumentException|RuntimeException $failure) {
    $error = $failure->getMessage();
    if ($form) $editId = $form['id'];
  }
}
$message = isset($_GET['saved']) ? 'Saved.' : (isset($_GET['deleted']) ? 'Entry deleted.' : '');

$entry = ['id'=>0, 'group_name'=>'', 'question'=>'', 'answer'=>'', 'sort_order'=>100, 'status'=>'draft'];
if ($editId > 0 && $db && ($found = content_faq_find($db, $editId))) {
  $entry = ['id'=>(int)$found['id'], 'group_name'=>$found['group_name'], 'question'=>$found['question'], 'answer'=>$found['answer_html'], 'sort_order'=>(int)$found['sort_order'], 'status'=>$found['status']];
}
if ($form) $entry = $form;
$all = $db ? content_faq_all($db) : [];
$groups = array_values(array_unique(array_map(static fn($r) => (string)$r['group_name'], $all)));

$csrf = csrf_token();
admin_head('FAQ', 'content-faq');
admin_pagehead('FAQ', 'Questions and answers shown on /m/faq.php, grouped by the group name. Lower sort numbers show first.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-panel adm-form">
  <div class="adm-panel-bar">
    <h2 class="adm-panel-h"><?= (int)$entry['id'] ? 'Edit entry #'.(int)$entry['id'] : 'Add an entry' ?></h2>
    <span><a class="adm-link" href="/m/faq.php" target="_blank" rel="noopener">View FAQ page &#8599;</a><?php if ((int)$entry['id']): ?> &nbsp; <a class="adm-link" href="/m/admin/content-faq.php">+ New entry</a><?php endif; ?></span>
  </div>
  <form method="post" action="/m/admin/content-faq.php<?= (int)$entry['id'] ? '?id='.(int)$entry['id'] : '' ?>">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)$entry['id'] ?>">
    <div class="field-row">
      <label class="field"><span>Group</span><input type="text" name="group_name" maxlength="80" required list="faq-groups" value="<?= esc($entry['group_name']) ?>" placeholder="e.g. Orders and shipping"></label>
      <label class="field"><span>Sort order</span><input type="number" name="sort_order" min="-9999" max="9999" value="<?= (int)$entry['sort_order'] ?>"></label>
    </div>
    <datalist id="faq-groups"><?php foreach ($groups as $group): ?><option value="<?= esc($group) ?>"><?php endforeach; ?></datalist>
    <label class="field"><span>Question</span><input type="text" name="question" maxlength="255" required value="<?= esc($entry['question']) ?>"></label>
    <label class="field"><span>Answer</span><textarea name="answer" rows="7"><?= esc($entry['answer']) ?></textarea>
      <small class="adm-muted">Plain text or simple HTML (p, b, i, a, ul/ol/li). Unsafe markup is removed on save. {{support_email}} and the other company placeholders are filled in.</small></label>
    <label class="field"><span>Status</span>
      <select name="status">
        <option value="draft"<?= $entry['status']==='draft'?' selected':'' ?>>Draft</option>
        <option value="published"<?= $entry['status']==='published'?' selected':'' ?>>Published</option>
      </select></label>
    <div class="adm-form-actions"><button class="btn" type="submit"><?= (int)$entry['id'] ? 'Save changes' : 'Add entry' ?></button></div>
  </form>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">All entries</h2>
  <table class="adm-table">
    <thead><tr><th>Group</th><th class="r">Sort</th><th>Question</th><th>Status</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$all): ?>
      <tr><td colspan="5" class="adm-empty">No FAQ entries yet.</td></tr>
    <?php else: foreach ($all as $row): ?>
      <tr>
        <td><?= esc($row['group_name']) ?></td>
        <td class="r adm-muted"><?= (int)$row['sort_order'] ?></td>
        <td><a class="adm-link" href="/m/admin/content-faq.php?id=<?= (int)$row['id'] ?>"><?= esc($row['question']) ?></a></td>
        <td><?= a_pill($row['status']) ?></td>
        <td class="r"><a class="adm-link" href="/m/admin/content-faq.php?id=<?= (int)$row['id'] ?>">Edit</a>
          <form method="post" action="/m/admin/content-faq.php" style="display:inline" onsubmit="return confirm('Delete this FAQ entry?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="abtn" type="submit">Delete</button></form></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
