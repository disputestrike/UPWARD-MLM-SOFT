<?php
/* Admin leads — the captured email list (m_leads). Read-only. */
require_once __DIR__.'/inc.php';
admin_guard();

$leads = a_rows("SELECT id,email,source,code,created_at FROM m_leads ORDER BY id DESC LIMIT 500");
$total = (int) a_scalar("SELECT COUNT(*) FROM m_leads");
$bySource = a_rows("SELECT COALESCE(NULLIF(source,''),'unknown') AS source, COUNT(*) c FROM m_leads GROUP BY source ORDER BY c DESC");

admin_head('Leads', 'leads');
admin_pagehead('Leads', number_format($total).' emails captured. Newest first (showing up to 500).');
?>
<section class="adm-stats">
  <div class="adm-stat"><span class="adm-stat-k">Total leads</span><b><?= number_format($total) ?></b><span class="adm-stat-s">all sources</span></div>
  <?php foreach (array_slice($bySource, 0, 4) as $s): ?>
  <div class="adm-stat"><span class="adm-stat-k"><?= esc($s['source']) ?></span><b><?= number_format((int)$s['c']) ?></b><span class="adm-stat-s">via this source</span></div>
  <?php endforeach; ?>
</section>

<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Email</th><th>Source</th><th>Code</th><th class="r">Captured</th></tr></thead>
    <tbody>
    <?php if (!$leads): ?>
      <tr><td colspan="4" class="adm-empty">No leads captured yet.</td></tr>
    <?php else: foreach ($leads as $l): ?>
      <tr>
        <td><?= esc($l['email']) ?></td>
        <td><?= esc($l['source'] ?: '—') ?></td>
        <td><?= $l['code']!=='' ? '<span class="apill neu">'.esc($l['code']).'</span>' : '—' ?></td>
        <td class="r"><?= esc($l['created_at']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
