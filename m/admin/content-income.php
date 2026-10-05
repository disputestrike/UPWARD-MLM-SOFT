<?php
/* Admin: income disclosure statements. Figures come only from what is typed here, from the
   company's pay records. A published statement is never edited: withdraw it, or copy it to a
   new draft. /m/income-disclosure.php shows the latest published statement, or says the
   statement is being prepared when none is published. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/content.php';

$db = db();
$error = '';
$editId = (int)($_GET['id'] ?? 0);
$new = isset($_GET['new']);
$form = null;
$formRows = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (!$db) throw new RuntimeException('The database is not available.');
    if (!csrf_ok($_POST['csrf'] ?? '')) throw new InvalidArgumentException('Your session expired. Please try again.');
    $act = (string)($_POST['act'] ?? '');
    $targetId = (int)($_POST['id'] ?? 0);
    if ($act === 'save') {
      $form = ['id'=>$targetId];
      foreach (['title','period_start','period_end','currency','total_partners','notes'] as $key) $form[$key] = (string)($_POST[$key] ?? '');
      $formRows = [];
      foreach ((array)($_POST['row_label'] ?? []) as $i => $label) {
        $formRows[$i] = ['label'=>(string)$label];
        foreach (array_keys(content_income_columns()) as $column) $formRows[$i][$column] = (string)(((array)($_POST['row_'.$column] ?? []))[$i] ?? '');
      }
      $rows = content_income_rows_from_input($_POST);
      $saved = content_income_statement_save($db, $form, $rows, content_operator());
      header('Location: /m/admin/content-income.php?id='.$saved.'&saved=1');
      exit;
    }
    if ($act === 'publish' || $act === 'withdraw') {
      content_income_statement_set_status($db, $targetId, $act, content_operator());
      header('Location: /m/admin/content-income.php?id='.$targetId.($act === 'publish' ? '&published=1' : '&withdrawn=1'));
      exit;
    }
    if ($act === 'copy') {
      $copy = content_income_statement_copy($db, $targetId, content_operator());
      header('Location: /m/admin/content-income.php?id='.$copy.'&copied=1');
      exit;
    }
    throw new InvalidArgumentException('Unknown action.');
  } catch (InvalidArgumentException|RuntimeException $failure) {
    $error = $failure->getMessage();
    if ($form) { $editId = $form['id']; $new = $form['id'] === 0; }
  }
}
$message = '';
if (isset($_GET['saved'])) $message = 'Draft saved. It is not on the website until you publish it.';
if (isset($_GET['published'])) $message = 'Published. The statement now shows on /m/income-disclosure.php.';
if (isset($_GET['withdrawn'])) $message = 'Withdrawn. It no longer shows on the website.';
if (isset($_GET['copied'])) $message = 'Copied to a new draft.';

$csrf = csrf_token();
$columns = content_income_columns();
admin_head('Income disclosure', 'content-income');

if ($editId > 0 || $new) {
  $statement = ($editId > 0 && $db) ? content_income_statement_find($db, $editId) : null;
  if ($editId > 0 && !$statement) {
    http_response_code(404);
    admin_pagehead('Statement not found');
    echo '<div class="adm-panel">That statement does not exist. <a class="adm-link" href="/m/admin/content-income.php">Back</a></div>';
    admin_foot();
    exit;
  }
  $editable = !$statement || $statement['status'] === 'draft';
  admin_pagehead($statement ? $statement['title'] : 'New income disclosure statement', 'Enter only figures taken from actual Brand Partner pay records for the period. Leave a cell blank when you do not have the figure; the website shows a dash.');
  if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
  if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
  $values = $form ?? ($statement ? ['id'=>(int)$statement['id'], 'title'=>$statement['title'], 'period_start'=>$statement['period_start'], 'period_end'=>$statement['period_end'], 'currency'=>$statement['currency'], 'total_partners'=>(string)($statement['total_partners'] ?? ''), 'notes'=>$statement['notes_html']]
    : ['id'=>0, 'title'=>'', 'period_start'=>'', 'period_end'=>'', 'currency'=>'USD', 'total_partners'=>'', 'notes'=>'']);
  $rows = $formRows ?? array_map(static function($row) use ($columns) {
    $out = ['label'=>(string)($row['label'] ?? '')];
    foreach (array_keys($columns) as $column) $out[$column] = isset($row[$column]) && $row[$column] !== null ? (string)$row[$column] : '';
    return $out;
  }, (array)($statement['rows'] ?? []));
  if ($editable) { $blanks = max(4, 8 - count($rows)); for ($i = 0; $i < $blanks; $i++) $rows[] = array_merge(['label'=>''], array_fill_keys(array_keys($columns), '')); }
  ?>
  <div class="adm-panel">
    <div class="adm-panel-bar">
      <h2 class="adm-panel-h"><?= $statement ? 'Status: '.a_pill($statement['status']) : 'Draft' ?></h2>
      <span>
      <?php if ($statement && $statement['status'] === 'draft'): ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Publish this statement on the website? Published statements cannot be edited.')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="publish"><input type="hidden" name="id" value="<?= (int)$statement['id'] ?>"><button class="btn btn-teal" style="padding:.4rem .9rem;font-size:.82rem" type="submit">Publish</button></form>
      <?php elseif ($statement && $statement['status'] === 'published'): ?>
        <a class="adm-link" href="/m/income-disclosure.php?id=<?= (int)$statement['id'] ?>" target="_blank" rel="noopener">View live &#8599;</a> &nbsp;
        <form method="post" style="display:inline" onsubmit="return confirm('Withdraw this statement from the website?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="withdraw"><input type="hidden" name="id" value="<?= (int)$statement['id'] ?>"><button class="abtn" type="submit">Withdraw</button></form>
      <?php endif; ?>
      <?php if ($statement): ?>
        <form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="copy"><input type="hidden" name="id" value="<?= (int)$statement['id'] ?>"><button class="abtn" type="submit">Copy to new draft</button></form>
      <?php endif; ?>
      &nbsp; <a class="adm-link" href="/m/admin/content-income.php">All statements</a>
      </span>
    </div>
    <?php if ($statement && !$editable): ?>
      <p class="adm-muted"><?= $statement['status'] === 'published' ? 'Published '.esc((string)$statement['published_at']).' by '.esc($statement['published_by']).'.' : 'Withdrawn '.esc((string)$statement['withdrawn_at']).' by '.esc($statement['withdrawn_by']).'.' ?> To change figures, copy it to a new draft.</p>
    <?php endif; ?>
  </div>

  <div class="adm-panel adm-form">
    <form method="post" action="/m/admin/content-income.php<?= $statement ? '?id='.(int)$statement['id'] : '?new=1' ?>">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)$values['id'] ?>">
      <fieldset <?= $editable ? '' : 'disabled' ?> style="border:0;padding:0;margin:0">
      <div class="field-row">
        <label class="field"><span>Title</span><input type="text" name="title" maxlength="190" required value="<?= esc($values['title']) ?>" placeholder="Income disclosure statement 2027"></label>
        <label class="field"><span>Currency of the figures</span><input type="text" name="currency" maxlength="3" required value="<?= esc($values['currency']) ?>" style="text-transform:uppercase"></label>
      </div>
      <div class="field-row">
        <label class="field"><span>Period start</span><input type="date" name="period_start" required value="<?= esc($values['period_start']) ?>"></label>
        <label class="field"><span>Period end</span><input type="date" name="period_end" required value="<?= esc($values['period_end']) ?>"></label>
      </div>
      <label class="field"><span>Total Brand Partners in the period (optional)</span><input type="text" name="total_partners" inputmode="numeric" value="<?= esc($values['total_partners']) ?>"></label>
      <div class="field"><span>Figures by rank or group</span>
        <div style="overflow-x:auto">
        <table class="adm-table" style="min-width:860px">
          <thead><tr><th>Rank or group</th><?php foreach ($columns as $label): ?><th><?= esc($label) ?></th><?php endforeach; ?></tr></thead>
          <tbody>
          <?php foreach ($rows as $row): ?>
            <tr>
              <td><input type="text" name="row_label[]" maxlength="80" value="<?= esc($row['label']) ?>" style="width:100%;min-width:150px"></td>
              <?php foreach (array_keys($columns) as $column): ?><td><input type="text" name="row_<?= esc($column) ?>[]" inputmode="decimal" value="<?= esc($row[$column]) ?>" style="width:100%;min-width:90px"></td><?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <small class="adm-muted">Numbers only (commas allowed, up to 2 decimals). Earnings are per Brand Partner for the whole period, in the currency above. Blank rows are ignored.</small>
      </div>
      <label class="field"><span>Notes shown under the table (how the figures were calculated, what they include)</span><textarea name="notes" rows="6"><?= esc($values['notes']) ?></textarea></label>
      <?php if ($editable): ?><div class="adm-form-actions"><button class="btn" type="submit">Save draft</button></div><?php endif; ?>
      </fieldset>
    </form>
  </div>
  <?php
  admin_foot();
  exit;
}

admin_pagehead('Income disclosure', 'Statements of actual Brand Partner earnings. Nothing shows on the website until a statement with figures is published here.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
$statements = $db ? content_income_statements($db) : [];
$live = content_income_statement_published();
?>
<div class="adm-panel">
  <p style="margin:0"><?= $live ? 'The website shows: <b>'.esc($live['title']).'</b>.' : 'The website currently says the statement is being prepared and shows no figures.' ?> <a class="adm-link" href="/m/income-disclosure.php" target="_blank" rel="noopener">View page &#8599;</a></p>
</div>
<div class="adm-panel">
  <div class="adm-panel-bar"><h2 class="adm-panel-h">Statements</h2><a class="btn" style="padding:.45rem 1rem;font-size:.85rem" href="/m/admin/content-income.php?new=1">+ New statement</a></div>
  <table class="adm-table">
    <thead><tr><th>Title</th><th>Period</th><th>Currency</th><th>Status</th><th>Last saved</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$statements): ?>
      <tr><td colspan="6" class="adm-empty">No statements yet.</td></tr>
    <?php else: foreach ($statements as $s): ?>
      <tr>
        <td><a class="adm-link" href="/m/admin/content-income.php?id=<?= (int)$s['id'] ?>"><?= esc($s['title']) ?></a></td>
        <td class="adm-muted"><?= esc($s['period_start']) ?> &rarr; <?= esc($s['period_end']) ?></td>
        <td><?= esc($s['currency']) ?></td>
        <td><?= a_pill($s['status']) ?></td>
        <td class="adm-muted"><?= esc($s['updated_at']) ?> &middot; <?= esc($s['updated_by']) ?></td>
        <td class="r"><a class="adm-link" href="/m/admin/content-income.php?id=<?= (int)$s['id'] ?>"><?= $s['status']==='draft' ? 'Edit' : 'View' ?></a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
