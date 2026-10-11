<?php
declare(strict_types=1);
$PTITLE = 'Announcements';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$message = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please try again.';
    elseif ((string)($_POST['act'] ?? '') === 'read_all') $message = announcements_mark_all_read($db, $person) > 0 ? 'All announcements marked as read.' : 'Nothing new to mark.';
}

/* Opening one announcement records the read receipt (once). */
$openId = (int)($_GET['id'] ?? 0);
if ($openId > 0) announcement_mark_read($db, $openId, $person);
$rows = announcements_for_member($db, $person, 100);
$open = null;
foreach ($rows as $row) if ((int)$row['id'] === $openId) $open = $row;
$unread = 0;
foreach ($rows as $row) if ($row['read_at'] === null) $unread++;
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo support_business_styles();
?>
<main class="biz"><div class="wrap">
  <div class="biz-hero"><div><div class="eyebrow">Upward Business Center</div><h1>Announcements</h1><p>News from Upward for Brand Partners.</p></div>
    <?php if ($unread > 0): ?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="read_all"><button class="btn btn-out">Mark all as read</button></form><?php endif; ?></div>
  <?= support_business_nav('announcements', $unread) ?>
  <?php if ($message): ?><div class="biz-welcome"><?= esc($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="sup-err" role="alert"><?= esc($error) ?></div><?php endif; ?>
  <?php if ($open): ?>
    <article class="biz-panel" style="margin-bottom:18px">
      <span class="biz-id"><?= $open['publish_at'] ? esc(date('M j, Y', strtotime((string)$open['publish_at']))) : '' ?></span>
      <h2 style="margin-top:.3rem"><?= esc($open['title']) ?></h2>
      <div class="sup-body"><?= esc($open['body']) ?></div>
      <p style="margin-top:14px"><a href="/m/business-announcements.php">All announcements</a></p>
    </article>
  <?php elseif ($openId > 0): ?>
    <div class="sup-err">That announcement is no longer available.</div>
  <?php endif; ?>
  <section class="biz-panel">
    <?php if (!$rows): ?><p class="biz-empty">There are no announcements right now.</p>
    <?php else: ?><table class="biz-table"><tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><a href="/m/business-announcements.php?id=<?= (int)$row['id'] ?>"><?= (int)$row['pinned'] === 1 ? '&#9650; ' : '' ?><?= esc($row['title']) ?></a><?= $row['read_at'] === null ? '<span class="sup-unread">New</span>' : '' ?><br>
            <small><?= esc(mb_strimwidth(preg_replace('/\s+/', ' ', (string)$row['body']) ?? '', 0, 160, '…')) ?></small></td>
          <td class="biz-r"><?= $row['publish_at'] ? esc(date('M j, Y', strtotime((string)$row['publish_at']))) : '' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
  <p style="margin-top:24px"><a href="/m/distributor.php" style="color:var(--muted)">Back to Business Center</a></p>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
