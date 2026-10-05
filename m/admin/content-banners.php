<?php
/* Admin: homepage banners (image, headline, link, schedule, order). The storefront shows the
   published banners inside their schedule through content_site_banner_html(). */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/content.php';

$db = db();
$error = '';
$editId = (int)($_GET['id'] ?? 0);
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (!$db) throw new RuntimeException('The database is not available.');
    if (!csrf_ok($_POST['csrf'] ?? '')) throw new InvalidArgumentException('Your session expired. Please try again.');
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'delete') {
      content_banner_delete($db, (int)($_POST['id'] ?? 0));
      header('Location: /m/admin/content-banners.php?deleted=1');
      exit;
    }
    if ($act === 'save') {
      $form = ['id'=>(int)($_POST['id'] ?? 0), 'remove_image'=>!empty($_POST['remove_image'])];
      foreach (['headline','subline','image_alt','link_url','link_label','starts_at','ends_at','sort_order','status'] as $key) $form[$key] = (string)($_POST[$key] ?? '');
      $image = content_banner_store_upload('image_file');
      try {
        $saved = content_banner_save($db, $form, content_operator(), $image);
      } catch (Throwable $failure) {
        if ($image !== null) content_banner_discard_upload($image);
        throw $failure;
      }
      header('Location: /m/admin/content-banners.php?id='.$saved.'&saved=1');
      exit;
    }
    throw new InvalidArgumentException('Unknown action.');
  } catch (InvalidArgumentException|RuntimeException $failure) {
    $error = $failure->getMessage();
    if ($form) $editId = $form['id'];
  }
}
$message = isset($_GET['saved']) ? 'Saved.' : (isset($_GET['deleted']) ? 'Banner deleted.' : '');
$now = $db ? content_db_now($db) : date('Y-m-d H:i:s');

$banner = ['id'=>0, 'headline'=>'', 'subline'=>'', 'image'=>'', 'image_alt'=>'', 'link_url'=>'', 'link_label'=>'', 'starts_at'=>'', 'ends_at'=>'', 'sort_order'=>100, 'status'=>'draft'];
if ($editId > 0 && $db && ($found = content_banner_find($db, $editId))) {
  $banner = $found;
  $banner['starts_at'] = content_datetime_local($found['starts_at']);
  $banner['ends_at'] = content_datetime_local($found['ends_at']);
}
if ($form) $banner = array_merge($banner, array_diff_key($form, ['remove_image'=>1]));
$all = $db ? content_banners_all($db) : [];

function content_banner_state(array $row, string $now): string {
  if ($row['status'] !== 'published') return 'draft';
  if ($row['starts_at'] && $row['starts_at'] > $now) return 'scheduled';
  if ($row['ends_at'] && $row['ends_at'] <= $now) return 'ended';
  return 'live';
}

$csrf = csrf_token();
admin_head('Homepage banners', 'content-banners');
admin_pagehead('Homepage banners', 'Banners at the top of the homepage. Published banners show between their start and end; lower sort numbers show first (up to 6 at once).');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-panel adm-form">
  <div class="adm-panel-bar">
    <h2 class="adm-panel-h"><?= (int)$banner['id'] ? 'Edit banner #'.(int)$banner['id'] : 'Add a banner' ?></h2>
    <?php if ((int)$banner['id']): ?><a class="adm-link" href="/m/admin/content-banners.php">+ New banner</a><?php endif; ?>
  </div>
  <form method="post" enctype="multipart/form-data" action="/m/admin/content-banners.php<?= (int)$banner['id'] ? '?id='.(int)$banner['id'] : '' ?>">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)$banner['id'] ?>">
    <label class="field"><span>Headline</span><input type="text" name="headline" maxlength="140" required value="<?= esc($banner['headline']) ?>"></label>
    <label class="field"><span>Supporting line (optional)</span><input type="text" name="subline" maxlength="255" value="<?= esc($banner['subline']) ?>"></label>
    <div class="field-row">
      <label class="field"><span>Link (optional)</span><input type="text" name="link_url" maxlength="255" value="<?= esc($banner['link_url']) ?>" placeholder="/m/shop.php or https://..."></label>
      <label class="field"><span>Link label</span><input type="text" name="link_label" maxlength="60" value="<?= esc($banner['link_label']) ?>" placeholder="Find out more"></label>
    </div>
    <?php if ((int)$banner['id'] && trim((string)$banner['image']) !== ''): ?>
      <div class="field"><span>Current image</span><div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap"><img src="<?= esc(content_image_url((string)$banner['image'])) ?>" alt="" style="width:160px;height:90px;object-fit:cover;border:1px solid var(--line);border-radius:10px;background:#fff"><label style="display:flex;align-items:center;gap:7px"><input type="checkbox" name="remove_image" value="1"> Remove image</label></div></div>
    <?php endif; ?>
    <div class="field-row">
      <label class="field"><span><?= (int)$banner['id'] && trim((string)$banner['image']) !== '' ? 'Replace image' : 'Image (optional)' ?></span><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"><small class="adm-muted">JPEG, PNG or WebP, up to 6 MB. A wide image (about 3:2) fits best.</small></label>
      <label class="field"><span>Image description (for screen readers)</span><input type="text" name="image_alt" maxlength="190" value="<?= esc($banner['image_alt']) ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Start (server time, now <?= esc(substr($now, 0, 16)) ?>; blank = now)</span><input type="datetime-local" name="starts_at" value="<?= esc((string)$banner['starts_at']) ?>"></label>
      <label class="field"><span>End (blank = no end)</span><input type="datetime-local" name="ends_at" value="<?= esc((string)$banner['ends_at']) ?>"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Sort order</span><input type="number" name="sort_order" min="-9999" max="9999" value="<?= (int)$banner['sort_order'] ?>"></label>
      <label class="field"><span>Status</span>
        <select name="status">
          <option value="draft"<?= $banner['status']==='draft'?' selected':'' ?>>Draft</option>
          <option value="published"<?= $banner['status']==='published'?' selected':'' ?>>Published</option>
        </select></label>
    </div>
    <div class="adm-form-actions"><button class="btn" type="submit"><?= (int)$banner['id'] ? 'Save changes' : 'Add banner' ?></button></div>
  </form>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">All banners</h2>
  <table class="adm-table">
    <thead><tr><th>Image</th><th>Headline</th><th>Link</th><th>Schedule</th><th class="r">Sort</th><th>State</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$all): ?>
      <tr><td colspan="7" class="adm-empty">No banners yet. With none live, the homepage shows no banner.</td></tr>
    <?php else: foreach ($all as $row): $state = content_banner_state($row, $now); ?>
      <tr>
        <td><?php if (trim((string)$row['image']) !== ''): ?><img src="<?= esc(content_image_url((string)$row['image'])) ?>" alt="" style="width:72px;height:44px;object-fit:cover;border-radius:6px;border:1px solid var(--line)"><?php else: ?><span class="adm-muted">&mdash;</span><?php endif; ?></td>
        <td><a class="adm-link" href="/m/admin/content-banners.php?id=<?= (int)$row['id'] ?>"><?= esc($row['headline']) ?></a></td>
        <td class="adm-muted"><?= esc($row['link_url'] ?: '—') ?></td>
        <td class="adm-muted"><?= esc($row['starts_at'] ? substr((string)$row['starts_at'], 0, 16) : 'now') ?> &rarr; <?= esc($row['ends_at'] ? substr((string)$row['ends_at'], 0, 16) : 'no end') ?></td>
        <td class="r"><?= (int)$row['sort_order'] ?></td>
        <td><?= a_pill($state === 'live' ? 'active' : $state) ?></td>
        <td class="r"><a class="adm-link" href="/m/admin/content-banners.php?id=<?= (int)$row['id'] ?>">Edit</a>
          <form method="post" action="/m/admin/content-banners.php" style="display:inline" onsubmit="return confirm('Delete this banner?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="abtn" type="submit">Delete</button></form></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php $live = content_site_banner_html(); if ($live !== ''): ?>
<div class="adm-panel">
  <h2 class="adm-panel-h">Live now (as shown on the homepage)</h2>
  <div><?= $live ?></div>
</div>
<?php endif; ?>
<?php admin_foot(); ?>
