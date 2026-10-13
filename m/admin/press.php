<?php
declare(strict_types=1);
/*
 * Admin > Press logos: the "As seen in" band on the home page. Upload a logo (PNG, JPEG or WebP, ideally a
 * dark mark on a transparent or white background), give it the outlet's name and, if you like, the article
 * link. The band shows only while at least one logo is on.
 */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/content.php';
admin_guard();
$db = db();
$canEdit = admin_role_allows(['admin', 'marketing']);
$operator = function_exists('admin_operator_id') ? (string)admin_operator_id() : '';
$message = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    if (!$canEdit) { http_response_code(403); exit('Your role cannot change press logos.'); }
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    else {
        $act = (string)($_POST['act'] ?? '');
        try {
            if ($act === 'add') {
                $image = content_banner_store_upload('image_file');
                if ($image === null) throw new InvalidArgumentException('Choose a logo image.');
                $id = content_press_logo_save($db, ['name' => (string)($_POST['name'] ?? ''), 'url' => (string)($_POST['url'] ?? ''), 'sort_order' => (int)($_POST['sort_order'] ?? 0)], $image);
                $message = 'Logo added.';
            } elseif ($act === 'toggle' || $act === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($act === 'delete') { content_press_logo_delete($db, $id); $message = 'Logo removed.'; }
                else { content_press_logo_toggle($db, $id); $message = 'Saved.'; }
            }
        } catch (InvalidArgumentException|RuntimeException $e) { $error = $e->getMessage(); }
    }
}
$logos = $db ? content_press_logos_all($db) : [];
$csrf = csrf_token();
admin_head('Press logos', 'press');
admin_pagehead('Press logos', 'The "As seen in" band on the home page. It shows only while at least one logo is on; nothing is shown until you add a real one.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">Add a logo</h2>
  <form method="post" action="/m/admin/press.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="add">
    <div class="field-row">
      <label class="field"><span>Outlet or partner name</span><input type="text" name="name" maxlength="120" required placeholder="e.g. Dallas Morning News"></label>
      <label class="field"><span>Link (optional)</span><input type="url" name="url" maxlength="255" placeholder="https://"></label>
    </div>
    <div class="field-row">
      <label class="field"><span>Logo image (PNG, JPEG or WebP, up to 6 MB)</span><input type="file" name="image_file" accept="image/png,image/jpeg,image/webp" required></label>
      <label class="field"><span>Order (lower first)</span><input type="number" name="sort_order" value="<?= count($logos) + 1 ?>" min="0" max="999"></label>
    </div>
    <?php if ($canEdit): ?><div class="adm-form-actions"><button class="btn bo-sm" type="submit">Add logo</button></div><?php endif; ?>
  </form>
</div>
<div class="adm-panel">
  <h2 class="adm-panel-h">Logos</h2>
  <table class="adm-table"><thead><tr><th>Logo</th><th>Name</th><th>Link</th><th>Order</th><th>Shown</th><th></th></tr></thead><tbody>
  <?php if (!$logos): ?><tr><td colspan="6" class="adm-muted">No logos yet. The band stays hidden.</td></tr>
  <?php else: foreach ($logos as $l): ?>
    <tr>
      <td><img src="<?= esc(content_image_url((string)$l['image'])) ?>" alt="" style="height:34px;max-width:140px;object-fit:contain;background:#fff;border:1px solid var(--line);border-radius:6px;padding:4px"></td>
      <td><?= esc((string)$l['name']) ?></td><td><?= $l['url'] !== '' ? '<a href="'.esc((string)$l['url']).'" target="_blank" rel="noopener">link</a>' : '<span class="adm-muted">none</span>' ?></td>
      <td><?= (int)$l['sort_order'] ?></td><td><?= (int)$l['active'] === 1 ? 'Yes' : 'No' ?></td>
      <td style="white-space:nowrap">
        <?php if ($canEdit): ?>
        <form method="post" action="/m/admin/press.php" style="display:inline"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="btn btn-out bo-sm" type="submit"><?= (int)$l['active'] === 1 ? 'Hide' : 'Show' ?></button></form>
        <form method="post" action="/m/admin/press.php" style="display:inline" onsubmit="return confirm('Remove this logo?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><button class="btn btn-out bo-sm" type="submit">Remove</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; endif; ?>
  </tbody></table>
</div>
<?php admin_foot(); ?>
