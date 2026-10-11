<?php
/* Admin leads — the captured email list (m_leads): view, export CSV, delete, unsubscribe. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/mailer.php';   // suppress_email
admin_guard();

/* CSV export — stream before any HTML output */
if (($_GET['export'] ?? '') === 'csv') {
  $l = db();
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="upward-leads-'.date('Ymd').'.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, ['email','source','code','captured_at']);
  if ($l && ($q = @mysqli_query($l, "SELECT email,source,code,created_at FROM m_leads ORDER BY id DESC"))) {
    while ($r = mysqli_fetch_assoc($q)) fputcsv($out, csv_safe_row([$r['email'],$r['source'],$r['code'],$r['created_at']]));
  }
  fclose($out); exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $l = db();
  if (!csrf_ok($_POST['csrf'] ?? '')) { $msg = 'Session expired — please retry.'; }
  else {
    $do = $_POST['do'] ?? ''; $id = (int)($_POST['id'] ?? 0); $em = strtolower(trim($_POST['email'] ?? ''));
    if ($do === 'delete' && $id > 0) { $st = mysqli_prepare($l, "DELETE FROM m_leads WHERE id=?"); mysqli_stmt_bind_param($st, 'i', $id); @mysqli_stmt_execute($st); $msg = 'Lead deleted.'; }
    elseif ($do === 'suppress' && $em !== '') { if (function_exists('suppress_email')) suppress_email($em); $msg = 'Unsubscribed '.$em.' (added to the suppression list).'; }
  }
  if ($msg === '') { header('Location: /m/admin/leads.php'); exit; }
}

$leads = a_rows("SELECT id,email,source,code,created_at FROM m_leads ORDER BY id DESC LIMIT 500");
$total = (int) a_scalar("SELECT COUNT(*) FROM m_leads");
$bySource = a_rows("SELECT COALESCE(NULLIF(source,''),'unknown') AS source, COUNT(*) c FROM m_leads GROUP BY source ORDER BY c DESC");
$csrf = csrf_token();

admin_head('Leads', 'leads');
admin_pagehead('Leads', number_format($total).' emails captured. Newest first (showing up to 500).');
if ($msg) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($msg).'</div>';
?>
<p style="margin:-6px 0 16px"><a class="btn btn-out" href="/m/admin/leads.php?export=csv">&#8681; Export all as CSV</a></p>
<section class="adm-stats">
  <div class="adm-stat"><span class="adm-stat-k">Total leads</span><b><?= number_format($total) ?></b><span class="adm-stat-s">all sources</span></div>
  <?php foreach (array_slice($bySource, 0, 4) as $s): ?>
  <div class="adm-stat"><span class="adm-stat-k"><?= esc($s['source']) ?></span><b><?= number_format((int)$s['c']) ?></b><span class="adm-stat-s">via this source</span></div>
  <?php endforeach; ?>
</section>

<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Email</th><th>Source</th><th>Code</th><th class="r">Captured</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$leads): ?>
      <tr><td colspan="5" class="adm-empty">No leads captured yet.</td></tr>
    <?php else: foreach ($leads as $l): ?>
      <tr>
        <td><?= esc($l['email']) ?></td>
        <td><?= esc($l['source'] ?: '—') ?></td>
        <td><?= $l['code']!=='' ? '<span class="apill neu">'.esc($l['code']).'</span>' : '—' ?></td>
        <td class="r"><?= esc($l['created_at']) ?></td>
        <td class="r adm-actions">
          <form method="post" action="/m/admin/leads.php" style="display:inline"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="suppress"><input type="hidden" name="email" value="<?= esc($l['email']) ?>"><button class="abtn" type="submit" title="Add to suppression list">Unsubscribe</button></form>
          <form method="post" action="/m/admin/leads.php" style="display:inline" onsubmit="return confirm('Delete this lead?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="abtn" type="submit">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
