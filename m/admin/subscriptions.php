<?php
/* Admin subscriptions — list SmartShip subscriptions; pause / resume / cancel. */
require_once __DIR__.'/inc.php';
admin_guard();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (csrf_ok($_POST['csrf'] ?? '')) {
    $sid = (int)($_POST['id'] ?? 0);
    $act = $_POST['action'] ?? '';
    $map = ['pause'=>'paused','resume'=>'active','cancel'=>'cancelled'];
    if ($sid > 0 && isset($map[$act])) {
      $new = $map[$act];
      $l = db();
      $st = mysqli_prepare($l, "UPDATE m_subscriptions SET status=? WHERE id=?");
      mysqli_stmt_bind_param($st, 'si', $new, $sid); @mysqli_stmt_execute($st);
    }
  }
  $f = isset($_GET['f']) ? '?f='.urlencode($_GET['f']) : '';
  header('Location: /m/admin/subscriptions.php'.$f); exit;
}

$filter = $_GET['f'] ?? 'all';
$allowed = ['active','paused','cancelled','all'];
if (!in_array($filter, $allowed, true)) $filter = 'all';

$l = db(); $subs = [];
if ($l) {
  if ($filter === 'all') {
    $res = @mysqli_query($l, "SELECT * FROM m_subscriptions ORDER BY id DESC LIMIT 300");
  } else {
    $st = mysqli_prepare($l, "SELECT * FROM m_subscriptions WHERE status=? ORDER BY id DESC LIMIT 300");
    mysqli_stmt_bind_param($st, 's', $filter); mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st);
  }
  if ($res) while ($x = mysqli_fetch_assoc($res)) $subs[] = $x;
}
$counts = [];
foreach (a_rows("SELECT status, COUNT(*) c FROM m_subscriptions GROUP BY status") as $r) $counts[$r['status']] = (int)$r['c'];

/* product name lookup */
$pname = [];
foreach (a_rows("SELECT product_id,product_name FROM eshop_products") as $p) $pname[(int)$p['product_id']] = $p['product_name'];

$csrf = csrf_token();
admin_head('Subscriptions', 'subscriptions');
admin_pagehead('Subscriptions', ($counts['active'] ?? 0).' active SmartShip subscriptions.');
?>
<div class="adm-filters">
  <?php foreach (['active'=>'Active','paused'=>'Paused','cancelled'=>'Cancelled','all'=>'All'] as $k=>$lab):
    $c = $k==='all' ? array_sum($counts) : ($counts[$k] ?? 0); ?>
    <a href="/m/admin/subscriptions.php?f=<?= $k ?>" class="<?= $filter===$k?'on':'' ?>"><?= $lab ?> <span class="adm-count"><?= (int)$c ?></span></a>
  <?php endforeach; ?>
</div>

<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Customer</th><th>Product</th><th class="r">Qty</th><th class="r">Every</th><th class="r">Price</th><th>Next ship</th><th>Status</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$subs): ?>
      <tr><td colspan="8" class="adm-empty">No subscriptions here.</td></tr>
    <?php else: foreach ($subs as $s): ?>
      <tr>
        <td><?= esc($s['email'] ?: '—') ?><br><span class="adm-muted"><?= esc($s['user_id'] ?: 'guest') ?></span></td>
        <td><?= esc($pname[(int)$s['product_id']] ?? ('#'.(int)$s['product_id'])) ?></td>
        <td class="r"><?= (int)$s['qty'] ?></td>
        <td class="r"><?= (int)$s['interval_days'] ?>d</td>
        <td class="r"><?= money($s['price']) ?></td>
        <td><?= esc($s['next_ship'] ?: '—') ?></td>
        <td><?= a_pill($s['status']) ?></td>
        <td class="r adm-actions">
          <?php if ($s['status'] === 'active'): ?>
          <form method="post" action="/m/admin/subscriptions.php?f=<?= esc($filter) ?>"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="abtn" name="action" value="pause">Pause</button></form>
          <?php elseif ($s['status'] === 'paused'): ?>
          <form method="post" action="/m/admin/subscriptions.php?f=<?= esc($filter) ?>"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="abtn ok" name="action" value="resume">Resume</button></form>
          <?php endif; ?>
          <?php if ($s['status'] !== 'cancelled'): ?>
          <form method="post" action="/m/admin/subscriptions.php?f=<?= esc($filter) ?>" onsubmit="return confirm('Cancel this subscription?');"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="abtn bad" name="action" value="cancel">Cancel</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
