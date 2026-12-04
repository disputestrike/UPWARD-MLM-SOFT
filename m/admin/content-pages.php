<?php
/* Admin: content pages and policies with version history.
   Every save is a new version; restoring an old version saves it again as the newest one. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/content.php';

$db = db();
$error = '';
$id = (int)($_GET['id'] ?? 0);
$new = isset($_GET['new']);
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (!$db) throw new RuntimeException('The database is not available.');
    if (!csrf_ok($_POST['csrf'] ?? '')) throw new InvalidArgumentException('Your session expired. Please try again.');
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'save') {
      $form = ['id'=>(int)($_POST['id'] ?? 0), 'slug'=>(string)($_POST['slug'] ?? ''), 'title'=>(string)($_POST['title'] ?? ''), 'body'=>(string)($_POST['body'] ?? ''), 'status'=>(string)($_POST['status'] ?? 'draft')];
      $saved = content_page_save($db, $form, content_operator(), (string)($_POST['note'] ?? ''));
      header('Location: /m/admin/content-pages.php?id='.$saved['id'].'&'.($saved['changed'] ? 'saved='.$saved['version'] : 'unchanged=1'));
      exit;
    }
    if ($act === 'restore') {
      $pageId = (int)($_POST['id'] ?? 0);
      $restored = content_page_restore($db, $pageId, (int)($_POST['version'] ?? 0), content_operator());
      header('Location: /m/admin/content-pages.php?id='.$pageId.'&restored='.(int)$_POST['version'].'&saved='.$restored['version']);
      exit;
    }
    throw new InvalidArgumentException('Unknown action.');
  } catch (InvalidArgumentException|RuntimeException $failure) {
    $error = $failure->getMessage();
    if ($form) { $id = $form['id']; $new = $form['id'] === 0; }
  }
}

function content_pages_public_url(string $slug): string {
  if (isset(content_builtin_pages()[$slug])) return '/m/legal.php?doc='.rawurlencode($slug);
  if ($slug === 'our-story') return '/m/story.php';
  return '/m/page.php?slug='.rawurlencode($slug);
}

$message = '';
if (isset($_GET['saved'])) $message = 'Saved as version '.(int)$_GET['saved'].'.';
if (isset($_GET['restored'])) $message = 'Version '.(int)$_GET['restored'].' restored as version '.(int)($_GET['saved'] ?? 0).'.';
if (isset($_GET['unchanged'])) $message = 'No changes to save.';

$csrf = csrf_token();
admin_head('Pages & policies', 'content-pages');

$page = ($id > 0 && $db) ? content_page_find($db, $id) : null;
if ($id > 0 && !$page && !$form) {
  http_response_code(404);
  admin_pagehead('Page not found');
  echo '<div class="adm-panel">That page does not exist. <a class="adm-link" href="/m/admin/content-pages.php">Back to pages</a></div>';
  admin_foot();
  exit;
}

if ($page || $new) {
  $values = $form ?? ($page ? ['id'=>(int)$page['id'], 'slug'=>$page['slug'], 'title'=>$page['title'], 'body'=>$page['body_html'], 'status'=>$page['status']] : ['id'=>0, 'slug'=>'', 'title'=>'', 'body'=>'', 'status'=>'draft']);
  admin_pagehead($page ? 'Edit page: '.$page['title'] : 'New page', 'Each save keeps a version you can restore. Unsafe markup (scripts, event handlers, styles, javascript: links) is removed when you save.');
  if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
  if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
  $preview = null;
  if ($page && isset($_GET['v'])) $preview = content_page_version($db, (int)$page['id'], (int)$_GET['v']);
  ?>
  <?php if ($preview): ?>
  <div class="adm-panel">
    <div class="adm-panel-bar"><h2 class="adm-panel-h">Version <?= (int)$preview['version_no'] ?> &middot; <?= esc($preview['title']) ?></h2>
      <span><?= a_pill($preview['status']) ?> &nbsp; <span class="adm-muted"><?= esc($preview['created_at']) ?> by <?= esc($preview['saved_by']) ?></span></span></div>
    <div class="legal-body" style="border:1px solid var(--line);border-radius:12px;padding:16px 20px;max-height:520px;overflow:auto;background:#fff"><?= content_render((string)$preview['body_html']) ?></div>
    <form method="post" action="/m/admin/content-pages.php?id=<?= (int)$page['id'] ?>" style="margin-top:12px" onsubmit="return confirm('Restore version <?= (int)$preview['version_no'] ?>? It becomes the newest version; nothing is deleted.')">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="restore"><input type="hidden" name="id" value="<?= (int)$page['id'] ?>"><input type="hidden" name="version" value="<?= (int)$preview['version_no'] ?>">
      <button class="btn btn-teal" type="submit">Restore this version</button> <a class="adm-link" href="/m/admin/content-pages.php?id=<?= (int)$page['id'] ?>">Close preview</a>
    </form>
  </div>
  <?= content_body_css() ?>
  <?php endif; ?>

  <div class="adm-panel adm-form">
    <div class="adm-panel-bar">
      <h2 class="adm-panel-h"><?= $page ? 'Current version '.(int)$page['current_version'] : 'Create a page' ?></h2>
      <span>
        <?php if ($page && $page['status'] === 'published'): ?><a class="btn btn-teal" style="padding:.4rem .9rem;font-size:.82rem" href="<?= esc(content_pages_public_url($page['slug'])) ?>" target="_blank" rel="noopener">View live page &#8599;</a> &nbsp;<?php endif; ?>
        <a class="adm-link" href="/m/admin/content-pages.php">All pages</a>
      </span>
    </div>
    <form method="post" action="/m/admin/content-pages.php<?= $page ? '?id='.(int)$page['id'] : '?new=1' ?>">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
      <input type="hidden" name="act" value="save">
      <input type="hidden" name="id" value="<?= (int)$values['id'] ?>">
      <div class="field-row">
        <label class="field"><span>Title</span><input type="text" name="title" maxlength="190" required value="<?= esc($values['title']) ?>"></label>
        <label class="field"><span>Address (slug)</span><input type="text" name="slug" maxlength="80" value="<?= esc($values['slug']) ?>" placeholder="made from the title when blank"></label>
      </div>
      <label class="field"><span>Body</span>
        <textarea name="body" rows="22" style="font-family:ui-monospace,Consolas,monospace;font-size:.86rem"><?= esc($values['body']) ?></textarea>
        <small class="adm-muted">Plain text works: a blank line starts a new paragraph. HTML allowed: p, h2&ndash;h4, ul/ol/li, b/strong, i/em, a (http, https, mailto, tel or /m/... links), img (http(s) or /m/... images), table, blockquote, code. Company placeholders filled from Site settings: {{legal_name}}, {{support_email}}, {{phone}}. The street address is not printed on the website.</small>
      </label>
      <div class="field-row">
        <label class="field"><span>Status</span>
          <select name="status">
            <option value="draft"<?= $values['status']==='draft'?' selected':'' ?>>Draft (not shown on the site)</option>
            <option value="published"<?= $values['status']==='published'?' selected':'' ?>>Published</option>
          </select></label>
        <label class="field"><span>Note for the version history (optional)</span><input type="text" name="note" maxlength="255" placeholder="e.g. Updated returns window after counsel review"></label>
      </div>
      <?php if ($page && isset(content_builtin_pages()[$page['slug']])): ?><p class="adm-muted" style="font-size:.84rem">This is a policy page shown at <?= esc(content_pages_public_url($page['slug'])) ?>. While it is a draft, the site shows the built-in policy text instead.</p><?php endif; ?>
      <?php if (!$page): ?><p class="adm-muted" style="font-size:.84rem">Published pages appear at /m/page.php?slug=&lt;address&gt;. A page with the address <code>our-story</code> replaces the built-in Our Story page.</p><?php endif; ?>
      <div class="adm-form-actions"><button class="btn" type="submit"><?= $page ? 'Save new version' : 'Create page' ?></button></div>
    </form>
  </div>

  <?php if ($page): $versions = content_page_versions($db, (int)$page['id']); ?>
  <div class="adm-panel">
    <h2 class="adm-panel-h">Version history</h2>
    <table class="adm-table">
      <thead><tr><th>Version</th><th>Saved</th><th>By</th><th>Title</th><th>Status</th><th>Note</th><th class="r">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($versions as $v): ?>
        <tr>
          <td><b><?= (int)$v['version_no'] ?></b><?= (int)$v['version_no'] === (int)$page['current_version'] ? ' <span class="adm-muted">(current)</span>' : '' ?></td>
          <td class="adm-muted"><?= esc($v['created_at']) ?></td>
          <td><?= esc($v['saved_by']) ?></td>
          <td><?= esc($v['title']) ?></td>
          <td><?= a_pill($v['status']) ?></td>
          <td class="adm-muted"><?= esc($v['note']) ?></td>
          <td class="r"><a class="adm-link" href="/m/admin/content-pages.php?id=<?= (int)$page['id'] ?>&amp;v=<?= (int)$v['version_no'] ?>">View<?= (int)$v['version_no'] === (int)$page['current_version'] ? '' : ' / restore' ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?php
  admin_foot();
  exit;
}

admin_pagehead('Pages & policies', 'Legal and policy pages, Our Story and any other page. Every save is kept as a version.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
$pages = $db ? content_pages_list($db) : [];
?>
<div class="adm-panel">
  <div class="adm-panel-bar"><h2 class="adm-panel-h">All pages</h2><a class="btn" style="padding:.45rem 1rem;font-size:.85rem" href="/m/admin/content-pages.php?new=1">+ New page</a></div>
  <table class="adm-table">
    <thead><tr><th>Title</th><th>Address</th><th>Status</th><th class="r">Version</th><th>Last saved</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$pages): ?>
      <tr><td colspan="6" class="adm-empty">No pages yet. Run the database migrations to seed the policy pages, or create one.</td></tr>
    <?php else: foreach ($pages as $p): ?>
      <tr>
        <td><a class="adm-link" href="/m/admin/content-pages.php?id=<?= (int)$p['id'] ?>"><?= esc($p['title']) ?></a></td>
        <td><code class="adm-code"><?= esc($p['slug']) ?></code></td>
        <td><?= a_pill($p['status']) ?></td>
        <td class="r"><?= (int)$p['current_version'] ?></td>
        <td class="adm-muted"><?= esc($p['updated_at']) ?> &middot; <?= esc($p['updated_by']) ?></td>
        <td class="r"><?php if ($p['status'] === 'published'): ?><a class="adm-link" href="<?= esc(content_pages_public_url($p['slug'])) ?>" target="_blank" rel="noopener">View &#8599;</a> &nbsp; <?php endif; ?><a class="adm-link" href="/m/admin/content-pages.php?id=<?= (int)$p['id'] ?>">Edit</a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
