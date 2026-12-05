<?php
/* Admin > Reviews (admin role only): moderate customer reviews.
   Approve, approve the rating only (the words named a medical condition or medicine), reject for one of the listed
   reasons (never for the rating), put back to pending, or delete a rejected review. Every step records who and when;
   a deletion is written to the audit trail. A reply is shown under the review as "Reply from Upward". The strip at the
   top shows the last 90 days by star, so it is plain that low ratings are published like high ones. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/reviews.php';

$filter = $_GET['f'] ?? 'pending';
$allowed = ['pending','approved','rejected','all'];
if (!in_array($filter, $allowed, true)) $filter = 'pending';

$msg = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $l = db();
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $error = 'Your session expired. Please try again.';
  } elseif (!$l) {
    $error = 'The database is not available.';
  } else {
    $rid = (int)($_POST['id'] ?? 0);
    $act = (string)($_POST['action'] ?? '');
    $result = $act === 'reply'
      ? review_reply_save($l, $rid, (string)($_POST['reply_body'] ?? ''), admin_operator_id())
      : review_moderate($l, $rid, $act, (string)($_POST['reason'] ?? ''), admin_operator_id());
    if (!empty($result['ok'])) $msg = (string)$result['message']; else $error = (string)$result['message'];
  }
}

$l = db(); $reviews = [];
if ($l) {
  $sql = "SELECT r.*, p.product_name FROM m_reviews r LEFT JOIN eshop_products p ON p.product_id=r.product_id".($filter === 'all' ? '' : ' WHERE r.status=?')." ORDER BY r.id DESC LIMIT 300";
  $st = mysqli_prepare($l, $sql);
  if ($st) {
    if ($filter !== 'all') mysqli_stmt_bind_param($st, 's', $filter);
    mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st);
    while ($res && ($x = mysqli_fetch_assoc($res))) $reviews[] = $x;
  }
}
$counts = [];
foreach (a_rows("SELECT status, COUNT(*) c FROM m_reviews GROUP BY status") as $r) $counts[$r['status']] = (int)$r['c'];
$pending = $counts['pending'] ?? 0;
$stats = [];
foreach (a_rows("SELECT rating, COUNT(*) submitted, SUM(status='approved' AND text_hidden=0) approved, SUM(status='approved' AND text_hidden=1) rating_only, SUM(status='rejected') rejected
    FROM m_reviews WHERE created_at>=NOW()-INTERVAL 90 DAY GROUP BY rating") as $r) $stats[(int)$r['rating']] = $r;
$csrf = csrf_token();

admin_head('Reviews', 'reviews');
admin_pagehead('Reviews', $pending.' awaiting moderation. Approved reviews show on the storefront; Brand Partner and staff reviews are marked and not counted in the average.');
if ($msg) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="adm-panel" style="margin-bottom:1rem">
  <table class="adm-table rv-stats">
    <caption style="text-align:left;padding:.4rem 0;font-weight:700">Last 90 days, by star</caption>
    <thead><tr><th>Stars</th><th class="r">Submitted</th><th class="r">Approved</th><th class="r">Rating only</th><th class="r">Rejected</th></tr></thead>
    <tbody>
    <?php foreach ([5, 4, 3, 2, 1] as $n): $s = $stats[$n] ?? []; ?>
      <tr><td class="adm-stars"><?= str_repeat('★', $n).str_repeat('☆', 5 - $n) ?></td><td class="r"><?= (int)($s['submitted'] ?? 0) ?></td><td class="r"><?= (int)($s['approved'] ?? 0) ?></td><td class="r"><?= (int)($s['rating_only'] ?? 0) ?></td><td class="r"><?= (int)($s['rejected'] ?? 0) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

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
      $rating = max(0, min(5, (int)$rv['rating']));
      $stars = str_repeat('★', $rating).str_repeat('☆', 5 - $rating);
      $partner = (int)($rv['is_partner'] ?? 0);
      $action = '/m/admin/reviews.php?f='.esc($filter);
      $hidden = '<input type="hidden" name="csrf" value="'.esc($csrf).'"><input type="hidden" name="id" value="'.(int)$rv['id'].'">'; ?>
      <tr id="review-<?= (int)$rv['id'] ?>">
        <td><?= esc((string)($rv['product_name'] ?? '') !== '' ? (string)$rv['product_name'] : '#'.(int)$rv['product_id']) ?>
          <br><span class="adm-muted">Order <?= esc((string)($rv['order_ref'] ?? '') !== '' ? (string)$rv['order_ref'] : 'none') ?> &middot; from <?= esc((string)($rv['source'] ?? 'site') === 'email' ? 'the review email' : 'the site') ?></span></td>
        <td class="adm-stars"><?= $stars ?></td>
        <td>
          <?php if (!empty($rv['title'])): ?><b><?= esc($rv['title']) ?></b><br><?php endif; ?>
          <span class="adm-muted"><?= esc(mb_strimwidth((string)$rv['body'], 0, 400, '...')) ?></span>
          <div style="margin-top:.3rem">
            <?php if ((int)($rv['verified'] ?? 0)): ?><span class="apill ok">verified buyer</span><?php endif; ?>
            <?php if ($partner === 1): ?> <span class="apill warn">Brand Partner</span><?php elseif ($partner === 2): ?> <span class="apill warn">staff or family</span><?php endif; ?>
            <?php if ((int)($rv['incentivized'] ?? 0)): ?> <span class="apill warn">got it free</span><?php endif; ?>
            <?php if ((int)($rv['text_hidden'] ?? 0)): ?> <span class="apill">rating only</span><?php endif; ?>
          </div>
          <?php if ((string)($rv['reject_reason'] ?? '') !== ''): ?><div class="adm-muted">Rejected: <?= esc(REVIEW_REJECT_REASONS[(string)$rv['reject_reason']] ?? (string)$rv['reject_reason']) ?></div><?php endif; ?>
          <?php if ((string)($rv['moderated_by'] ?? '') !== ''): ?><div class="adm-muted">Last step by <?= esc((string)$rv['moderated_by']) ?> on <?= esc(substr((string)($rv['moderated_at'] ?? ''), 0, 16)) ?></div><?php endif; ?>
          <form method="post" action="<?= $action ?>" style="margin-top:.5rem"><?= $hidden ?><input type="hidden" name="action" value="reply">
            <label class="adm-muted" style="display:block">Reply from Upward <span>(Plain words. No medical claims. Signed as Upward.)</span>
            <textarea name="reply_body" rows="2" maxlength="2000" style="width:100%"><?= esc((string)($rv['reply_body'] ?? '')) ?></textarea></label>
            <button class="abtn">Save reply</button></form>
        </td>
        <td><?= esc($rv['name'] ?: 'Customer') ?><br><span class="adm-muted"><?= esc($rv['email'] ?: '') ?></span></td>
        <td><?= a_pill($rv['status']) ?></td>
        <td class="r adm-actions">
          <?php if ($rv['status'] !== 'approved' || (int)($rv['text_hidden'] ?? 0)): ?>
          <form method="post" action="<?= $action ?>"><?= $hidden ?><button class="abtn ok" name="action" value="approve">Approve</button></form>
          <?php endif; ?>
          <?php if ($rv['status'] !== 'approved' || !(int)($rv['text_hidden'] ?? 0)): ?>
          <form method="post" action="<?= $action ?>"><?= $hidden ?><button class="abtn" name="action" value="approve_rating">Approve rating only</button></form>
          <?php endif; ?>
          <?php if ($rv['status'] !== 'rejected'): ?>
          <form method="post" action="<?= $action ?>"><?= $hidden ?><select name="reason" required aria-label="Reason"><option value="">Reason...</option><?php foreach (REVIEW_REJECT_REASONS as $k => $label): ?><option value="<?= esc($k) ?>"><?= esc($label) ?></option><?php endforeach; ?></select> <button class="abtn bad" name="action" value="reject">Reject</button></form>
          <?php endif; ?>
          <?php if ($rv['status'] !== 'pending'): ?>
          <form method="post" action="<?= $action ?>"><?= $hidden ?><button class="abtn" name="action" value="pending">Back to pending</button></form>
          <?php endif; ?>
          <?php if ($rv['status'] === 'rejected'): ?>
          <form method="post" action="<?= $action ?>" onsubmit="return confirm('Delete this rejected review permanently?')"><?= $hidden ?><button class="abtn" name="action" value="delete">Delete</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
