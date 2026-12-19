<?php
require_once __DIR__.'/inc.php';
admin_guard();

$type = (string)($_GET['type'] ?? 'sales-day');
$catalog = reports_catalog();
if (!isset($catalog[$type])) { http_response_code(404); echo 'Report not found.'; exit; }
if (!report_allowed_for_role($type)) { http_response_code(403); echo 'Your operator role does not permit this report.'; exit; }
$db = db();
if (!$db) { http_response_code(503); echo 'Database unavailable.'; exit; }
$rows = report_rows_display(report_rows($db, $type, $_GET));   /* US-dollar values to the cent, on screen and in the CSV */
$columns = report_columns($type);
[$fromTs,$toTs,$from,$to] = reports_date_range($_GET);
$undated = !empty($catalog[$type]['undated']);   /* a report of who holds what now: no dates to choose */
if (($_GET['csv'] ?? '') === '1') {
  report_csv_download('upward-'.$type.($undated ? '-'.date('Y-m-d') : '-'.$from.'-'.$to).'.csv', $columns, $rows);
  exit;
}

admin_head(report_label($type),'reports');
admin_pagehead(report_label($type), $undated ? 'As of today' : $from.' to '.$to);
?>
<p style="margin:-6px 0 16px;display:flex;gap:.5rem;flex-wrap:wrap">
  <a class="btn btn-out" href="/m/admin/reports.php?from=<?= rawurlencode($from) ?>&to=<?= rawurlencode($to) ?>">Back to reports</a>
  <a class="btn btn-teal" href="/m/admin/report.php?type=<?= rawurlencode($type) ?>&from=<?= rawurlencode($from) ?>&to=<?= rawurlencode($to) ?>&csv=1">Download CSV</a>
</p>
<div class="adm-panel">
  <?php if (!$undated): ?><form method="get" class="asearch" style="max-width:none;flex-wrap:wrap">
    <input type="hidden" name="type" value="<?= esc($type) ?>">
    <label>From <input type="date" name="from" value="<?= esc($from) ?>"></label>
    <label>To <input type="date" name="to" value="<?= esc($to) ?>"></label>
    <button class="btn btn-teal" type="submit">Apply</button>
  </form><?php endif; ?>
  <table class="adm-table">
    <thead><tr><?php foreach ($columns as $column): ?><th><?= esc(report_column_label($type, $column)) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="<?= count($columns) ?>" class="adm-empty">No rows for this report.</td></tr>
    <?php else: foreach ($rows as $row): ?>
      <tr><?php foreach ($columns as $column): ?><td><?php if (in_array($column, ['member_ids', 'master_id'], true)): /* each member ID opens its record */
        echo implode(', ', array_map(static fn($memberId) => '<a class="adm-link" href="/m/admin/member.php?id='.rawurlencode($memberId).'">'.esc($memberId).'</a>', array_filter(explode(', ', (string)($row[$column] ?? '')), 'strlen')));
        else: ?><?= esc($row[$column] ?? '') ?><?php endif; ?></td><?php endforeach; ?></tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
