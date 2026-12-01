<?php
require_once __DIR__.'/inc.php';
admin_guard();

[$fromTs,$toTs,$from,$to] = reports_date_range($_GET);
$catalog = reports_catalog();
admin_head('Reports','reports');
admin_pagehead('Reports','Choose the dates, then open a report or download it as a spreadsheet (CSV).');
?>
<div class="adm-panel">
  <form method="get" class="asearch" style="max-width:none;flex-wrap:wrap">
    <label>From <input type="date" name="from" value="<?= esc($from) ?>"></label>
    <label>To <input type="date" name="to" value="<?= esc($to) ?>"></label>
    <button class="btn btn-teal" type="submit">Apply</button>
  </form>
</div>
<div class="dcols">
<?php foreach ($catalog as $type => $meta): if (!report_allowed_for_role($type)) continue; ?>
  <div class="dpanel">
    <h3><?= esc($meta['label']) ?></h3>
    <p class="adm-muted" style="min-height:2.2em"><?= esc(implode(', ', array_map(static fn($column) => report_column_label($type, (string)$column), $meta['columns']))) ?></p>
    <p style="margin-top:.9rem;display:flex;gap:.5rem;flex-wrap:wrap">
      <a class="btn btn-out" href="/m/admin/report.php?type=<?= rawurlencode($type) ?>&from=<?= rawurlencode($from) ?>&to=<?= rawurlencode($to) ?>">Open</a>
      <a class="btn btn-teal" href="/m/admin/report.php?type=<?= rawurlencode($type) ?>&from=<?= rawurlencode($from) ?>&to=<?= rawurlencode($to) ?>&csv=1">Download CSV</a>
    </p>
  </div>
<?php endforeach; ?>
</div>
<?php admin_foot(); ?>
