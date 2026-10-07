<?php
declare(strict_types=1);
require_once __DIR__.'/_guard.php';

$kinds = stockist_report_kinds();
$kind = (string)($_GET['kind'] ?? 'movements');
if (!isset($kinds[$kind])) $kind = 'movements';
$from = (string)($_GET['from'] ?? date('Y-m-01'));
$to = (string)($_GET['to'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');
$rows = stockist_report_rows($db, $stockistId, $kind, $from, $to);
if (($_GET['csv'] ?? '') === '1') {
    stockist_csv_send('stockist-'.$stockistId.'-'.$kind.'-'.$from.'-'.$to.'.csv', $rows);
}
$csvUrl = '/m/stockist/reports.php?'.http_build_query(['kind' => $kind, 'from' => $from, 'to' => $to, 'csv' => '1']);

$PTITLE = 'Stockist reports';
$ACTIVE = 'business';
require_once __DIR__.'/../inc/header.php';
?>
<main class="biz"><div class="wrap">
<?php stockist_panel_top($stockist, 'reports.php', 'Reports', 'Your stock, purchases, handovers, sales and transfers for any dates, with a CSV download.'); ?>
<section class="biz-panel">
  <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end;margin-bottom:14px">
    <div class="field" style="margin:0"><label>Report</label><select name="kind"><?php foreach ($kinds as $key => $label): ?><option value="<?= esc($key) ?>"<?= $key === $kind ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></div>
    <div class="field" style="margin:0"><label>From</label><input type="date" name="from" value="<?= esc($from) ?>"></div>
    <div class="field" style="margin:0"><label>To</label><input type="date" name="to" value="<?= esc($to) ?>"></div>
    <button class="btn btn-teal">Show</button>
    <a class="btn btn-out" href="<?= esc($csvUrl) ?>">Download CSV</a>
  </form>
  <?php if ($kind === 'inventory'): ?><p class="biz-empty">Stock on hand is today's count; the dates do not apply.</p><?php endif; ?>
  <div style="overflow-x:auto">
    <table class="biz-table">
      <?php if (!$rows): ?>
        <tr><td class="biz-empty">Nothing for these dates.</td></tr>
      <?php else: ?>
        <tr><?php foreach (array_keys($rows[0]) as $heading): ?><th><?= esc(str_replace('_', ' ', (string)$heading)) ?></th><?php endforeach; ?></tr>
        <?php foreach ($rows as $row): ?>
          <tr><?php foreach ($row as $value): ?><td><?= esc((string)$value) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </table>
  </div>
</section>
</div></main>
<?php require_once __DIR__.'/../inc/footer.php'; ?>
