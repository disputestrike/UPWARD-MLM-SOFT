<?php
declare(strict_types=1);
/*
 * Admin > Lab reports: upload the independent laboratory report for a batch, check it, publish it.
 * Only published reports appear on the public Quality page and on the product page. A new upload is
 * hidden until someone presses Publish, so a wrong file never reaches the site by accident.
 */
require_once __DIR__.'/inc.php';
admin_guard();
$db = db();
$canEdit = admin_role_allows(['admin', 'marketing']);
$message = ''; $error = '';

/* an admin can look at any report, published or not */
if (isset($_GET['view']) && $db) {
    $st = $db->prepare('SELECT * FROM m_lab_reports WHERE id=? LIMIT 1');
    $id = (int)$_GET['view']; $st->bind_param('i', $id); $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if ($row && lab_report_send($row)) exit;
    http_response_code(404); exit('Report not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canEdit) { http_response_code(403); exit('Sign in as a named admin or marketing operator (ADMIN_OPERATORS_JSON) to save changes.'); }
    $act = (string)($_POST['act'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    elseif (!$db || !lab_reports_table_ready()) $error = 'The lab reports table is not set up yet. Run the database migrations first.';
    elseif ($act === 'upload') {
        $sku = trim((string)($_POST['product_sku'] ?? ''));
        $skus = array_column(product_lineup(), 'sku');
        $batch = mb_substr(trim((string)($_POST['batch_code'] ?? '')), 0, 64);
        $lab = mb_substr(trim((string)($_POST['lab_name'] ?? '')), 0, 160);
        $date = trim((string)($_POST['tested_on'] ?? ''));
        $note = mb_substr(trim((string)($_POST['result_note'] ?? '')), 0, 255);
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        if ($sku !== '' && !in_array($sku, $skus, true)) $error = 'Choose one of the nine products, or all products.';
        elseif ($lab === '') $error = 'Enter the name of the laboratory.';
        elseif (!$dt || $dt->format('Y-m-d') !== $date || $dt > new DateTime('today')) $error = 'Enter the date the batch was tested (not in the future).';
        else {
            try {
                [$stored, $mime, $size, $original] = lab_report_store_upload($_FILES['report'] ?? []);
                $by = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
                $st = $db->prepare("INSERT INTO m_lab_reports (product_sku,batch_code,lab_name,tested_on,result_note,file_name,stored_name,mime,size_bytes,status,uploaded_by) VALUES (?,?,?,?,?,?,?,?,?,'hidden',?)");
                $st->bind_param('ssssssssis', $sku, $batch, $lab, $date, $note, $original, $stored, $mime, $size, $by);
                $st->execute();
                $message = 'Report uploaded. Open it to check it, then press Publish to show it on the site.';
            } catch (Throwable $e) { $error = $e instanceof RuntimeException ? $e->getMessage() : 'The report could not be saved.'; }
        }
    } elseif (in_array($act, ['publish', 'hide', 'delete'], true)) {
        $id = (int)($_POST['id'] ?? 0);
        if ($act === 'delete') {
            $st = $db->prepare('SELECT stored_name FROM m_lab_reports WHERE id=?'); $st->bind_param('i', $id); $st->execute();
            $row = $st->get_result()->fetch_assoc();
            if ($row) {
                $del = $db->prepare('DELETE FROM m_lab_reports WHERE id=?'); $del->bind_param('i', $id); $del->execute();
                if (preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', (string)$row['stored_name'])) @unlink(lab_report_dir().'/'.$row['stored_name']);
                $message = 'Report deleted.';
            }
        } else {
            $status = $act === 'publish' ? 'published' : 'hidden';
            $st = $db->prepare('UPDATE m_lab_reports SET status=? WHERE id=?'); $st->bind_param('si', $status, $id); $st->execute();
            $message = $act === 'publish' ? 'Published. It now shows on the Quality page.' : 'Hidden from the site.';
        }
    }
}

$rows = ($db && lab_reports_table_ready()) ? a_rows('SELECT * FROM m_lab_reports ORDER BY tested_on DESC,id DESC LIMIT 300') : [];
$names = ['' => 'All products'];
foreach (product_lineup() as $e) $names[$e['sku']] = $e['name'];
$csrf = csrf_token();

admin_head('Lab reports', 'lab-reports');
admin_pagehead('Lab reports', 'Independent laboratory results, one file per batch. Only published reports are shown to shoppers.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
if (!$canEdit) echo '<div class="auth-alert">You can read this page. To upload or publish, sign in as a named admin or marketing operator.</div>';
?>
<?php if ($canEdit): ?>
<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Upload a report</h2>
  <form method="post" action="/m/admin/lab-reports.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="upload">
    <div class="adm-grid">
      <label class="field"><span>Product</span><select name="product_sku"><?php foreach ($names as $k => $v): ?><option value="<?= esc($k) ?>"><?= esc($v) ?></option><?php endforeach; ?></select></label>
      <label class="field"><span>Batch / lot number</span><input type="text" name="batch_code" maxlength="64"></label>
      <label class="field"><span>Laboratory</span><input type="text" name="lab_name" maxlength="160" required></label>
      <label class="field"><span>Tested on</span><input type="date" name="tested_on" max="<?= esc(date('Y-m-d')) ?>" required></label>
    </div>
    <label class="field"><span>One line shoppers will see (optional, for example &ldquo;Tested for heavy metals and microbes&rdquo;)</span><input type="text" name="result_note" maxlength="255"></label>
    <label class="field"><span>Report file (PDF, JPG or PNG, up to 10 MB)</span><input type="file" name="report" accept="application/pdf,image/jpeg,image/png" required></label>
    <div class="adm-form-actions"><button class="btn" type="submit">Upload</button></div>
  </form>
</div>
<?php endif; ?>

<div class="adm-panel">
  <h2 class="adm-panel-h">Reports (<?= count($rows) ?>)</h2>
  <table class="adm-table"><thead><tr><th>Product</th><th>Batch</th><th>Laboratory</th><th>Tested</th><th>Status</th><th></th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="adm-muted">No reports yet. The public Quality page says reports are published as batches are released until you add one.</td></tr>
  <?php else: foreach ($rows as $r): ?>
    <tr>
      <td><?= esc($names[$r['product_sku']] ?? $r['product_sku']) ?></td>
      <td><?= esc($r['batch_code'] ?: '—') ?></td>
      <td><?= esc($r['lab_name']) ?><?php if ($r['result_note']): ?><br><span class="adm-muted"><?= esc($r['result_note']) ?></span><?php endif; ?></td>
      <td><?= esc((string)$r['tested_on']) ?></td>
      <td><span class="apill <?= $r['status'] === 'published' ? 'ok' : 'warn' ?>"><?= $r['status'] === 'published' ? 'Published' : 'Hidden' ?></span></td>
      <td style="white-space:nowrap">
        <a class="btn btn-out bo-sm" href="/m/admin/lab-reports.php?view=<?= (int)$r['id'] ?>" target="_blank" rel="noopener">Open</a>
        <?php if ($canEdit): ?>
        <form method="post" action="/m/admin/lab-reports.php" style="display:inline"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="act" value="<?= $r['status'] === 'published' ? 'hide' : 'publish' ?>"><button class="btn bo-sm" type="submit"><?= $r['status'] === 'published' ? 'Hide' : 'Publish' ?></button></form>
        <form method="post" action="/m/admin/lab-reports.php" style="display:inline" onsubmit="return confirm('Delete this report and its file permanently?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="act" value="delete"><button class="btn btn-out bo-sm" type="submit">Delete</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>
<?php admin_foot(); ?>
