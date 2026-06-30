<?php
/* Admin reviews — moderate customer reviews. Approve / reject sets m_reviews.status. */
require_once __DIR__.'/inc.php';
admin_guard();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (csrf_ok($_POST['csrf'] ?? '')) {
    $rid = (int)($_POST['id'] ?? 0);
    $act = $_POST['action'] ?? '';
    $statusMap = ['approve'=>'approved','reject'=>'rejected','pending'=>'pending'];
    if ($rid > 0 && isset($statusMap[$act])) {
      $new = $statusMap[$act];
      $l = db();
      $st = mysqli_prepare($l, "UPDATE m_reviews SET status=? WHERE id=?");
      mysqli_stmt_bind_param($st, 'si', $new, $rid); @mysqli_stmt_execute($st);
    } elseif ($rid > 0 && $act === 'delete') {
      $l = db();
      $st = mysqli_prepare($l, "DELETE FROM m_reviews WHERE id=?");
      mysqli_stmt_bind_param($st, 'i', $rid); @mysqli_stmt_execute($st);
    }
  }
  $f = isset($_GET['f']) ? '?f='.urlencode($_GET['f']) : '';
  header('Location: /m/admin/reviews.php'.$f); exit;
}

$filter = $_GET['f'] ?? 'pending';
$allowed = ['pending','approved','rejected','all'];
if (!in_array($filter, $allowed, true)) $filter = 'pending';

$l = db(); $reviews = [];
if ($l) {
  if ($filter === 'all') {
    $res = @mysqli_query($l, "SELECT * FROM m_reviews ORDER BY id DESC LIMIT 300");
  } else {
    $st = mysqli_prepare($l, "SELECT * FROM m_reviews WHERE status=? ORDER BY id DESC LIMIT 300");
    mysqli_stmt_bind_param($st, 's', $filter); mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st);
  }
  if ($res) while ($x = mysqli_fetch_assoc($res)) $reviews[] = $x;
}
$counts = [];
foreach (a_rows("SELECT status, COUNT(*) c FROM m_reviews GROUP BY status") as $r) $counts[$r['status']] = (int)$r['c'];
$pending = $counts['pending'] ?? 0;
$csrf = csrf_token();

admin_head('Reviews', 'reviews');
admin_pagehead('Reviews', $pending.' awaiting moderation. Approved reviews are eligible to show on the storefront.');
?>
<div class="adm-filters">
  <?php foreach (['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','all'=>'All'] as $k=>$lab):
    $c = $k==='all' ? array_sum($counts) : ($counts[$k] ?? 0); ?>
    <a href="/m/admin/reviews.php?f=<?= $k ?>" class="<?= $filter===$k?'on':'' ?>"><?= $lab ?> <span class="adm-count"><?= (int)$c ?></span></a>
  <?php endforeach; ?>
</div>

<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Product</th><th>Rating</th><th>Review</th><th>By</th><th>Status</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$reviews): ?>
      <tr><td colspan="6" class="adm-empty">Nothing here.</td></tr>
    <?php else: foreach ($reviews as $rv):
      $stars = str_repeat('★', max(0,min(5,(int)$rv['rating']))).str_repeat('☆', 5-max(0,min(5,(int)$rv['rating']))); ?>
      <tr>
        <td class="adm-muted">#<?= (int)$rv['product_id'] ?></td>
        <td class="adm-stars"><?= $stars ?></td>
        <td>
          <?php if (!empty($rv['title'])): ?><b><?= esc($rv['title']) ?></b><br><?php endif; ?>
          <span class="adm-muted"><?= esc(mb_strimwidth((string)$rv['body'], 0, 160, '…')) ?></span>
          <?php if ((int)($rv['verified'] ?? 0)): ?> <span class="apill ok">verified</span><?php endif; ?>
        </td>
        <td><?= esc($rv['name'] ?: '—') ?><br><span class="adm-muted"><?= esc($rv['email'] ?: '') ?></span></td>
        <td><?= a_pill($rv['status']) ?></td>
        <td class="r adm-actions">
          <?php if ($rv['status'] !== 'approved'): ?>
          <form method="post" action="/m/admin/reviews.php?f=<?= esc($filter) ?>"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$rv['id'] ?>"><button class="abtn ok" name="action" value="approve">Approve</button></form>
          <?php endif; ?>
          <?php if ($rv['status'] !== 'rejected'): ?>
          <form method="post" action="/m/admin/reviews.php?f=<?= esc($filter) ?>" style="display:inline"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$rv['id'] ?>"><button class="abtn bad" name="action" value="reject">Reject</button></form>
          <?php endif; ?>
          <form method="post" action="/m/admin/reviews.php?f=<?= esc($filter) ?>" style="display:inline" onsubmit="return confirm('Delete this review permanently?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$rv['id'] ?>"><button class="abtn" name="action" value="delete">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
