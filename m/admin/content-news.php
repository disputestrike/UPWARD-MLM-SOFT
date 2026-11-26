<?php
/* Admin: blog posts. A published post appears on /m/blog.php from its publish date. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/content.php';

$db = db();
$error = '';
$editId = (int)($_GET['id'] ?? 0);
$new = isset($_GET['new']);
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    if (!$db) throw new RuntimeException('The database is not available.');
    if (!csrf_ok($_POST['csrf'] ?? '')) throw new InvalidArgumentException('Your session expired. Please try again.');
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'delete') {
      content_news_delete($db, (int)($_POST['id'] ?? 0));
      header('Location: /m/admin/content-news.php?deleted=1');
      exit;
    }
    if ($act === 'save') {
      $form = ['id'=>(int)($_POST['id'] ?? 0)];
      foreach (['title','slug','summary','body','status','published_at','category','author','image','product_sku'] as $key) $form[$key] = (string)($_POST[$key] ?? '');
      $saved = content_news_save($db, $form, content_operator());
      header('Location: /m/admin/content-news.php?id='.$saved.'&saved=1');
      exit;
    }
    throw new InvalidArgumentException('Unknown action.');
  } catch (InvalidArgumentException|RuntimeException $failure) {
    $error = $failure->getMessage();
    if ($form) { $editId = $form['id']; $new = $form['id'] === 0; }
  }
}
$message = isset($_GET['saved']) ? 'Saved.' : (isset($_GET['deleted']) ? 'Post deleted.' : '');
$now = $db ? content_db_now($db) : date('Y-m-d H:i:s');

$csrf = csrf_token();
admin_head('Blog posts', 'content-news');

if ($editId > 0 || $new) {
  $post = ($editId > 0 && $db) ? content_news_find($db, $editId) : null;
  if ($editId > 0 && !$post && !$form) {
    http_response_code(404);
    admin_pagehead('Post not found');
    echo '<div class="adm-panel">That post does not exist. <a class="adm-link" href="/m/admin/content-news.php">Back to news</a></div>';
    admin_foot();
    exit;
  }
  $values = $form ?? ($post ? ['id'=>(int)$post['id'], 'title'=>$post['title'], 'slug'=>$post['slug'], 'summary'=>$post['summary'], 'body'=>$post['body_html'], 'status'=>$post['status'], 'published_at'=>content_datetime_local($post['published_at']),
      'category'=>(string)($post['category'] ?? ''), 'author'=>(string)($post['author'] ?? ''), 'image'=>(string)($post['image'] ?? ''), 'product_sku'=>(string)($post['product_sku'] ?? '')]
    : ['id'=>0, 'title'=>'', 'slug'=>'', 'summary'=>'', 'body'=>'', 'status'=>'draft', 'published_at'=>'', 'category'=>'', 'author'=>'The Upward label team', 'image'=>'', 'product_sku'=>'']);
  $categories = content_blog_categories();
  admin_pagehead($post ? 'Edit post' : 'New post', 'Published posts show on /m/blog.php once the publish date has passed. Leave the date blank to publish now.');
  if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
  if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
  ?>
  <div class="adm-panel adm-form">
    <div class="adm-panel-bar"><h2 class="adm-panel-h"><?= $post ? esc($post['title']) : 'Write a post' ?></h2>
      <span><?php if ($post && $post['status']==='published' && $post['published_at'] && $post['published_at'] <= $now): ?><a class="btn btn-teal" style="padding:.4rem .9rem;font-size:.82rem" href="/m/blog.php?post=<?= esc(rawurlencode($post['slug'])) ?>" target="_blank" rel="noopener">View live &#8599;</a> &nbsp;<?php endif; ?><a class="adm-link" href="/m/admin/content-news.php">All posts</a></span></div>
    <form method="post" action="/m/admin/content-news.php<?= $post ? '?id='.(int)$post['id'] : '?new=1' ?>">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)$values['id'] ?>">
      <div class="field-row">
        <label class="field"><span>Title</span><input type="text" name="title" maxlength="190" required value="<?= esc($values['title']) ?>"></label>
        <label class="field"><span>Address (slug)</span><input type="text" name="slug" maxlength="100" value="<?= esc($values['slug']) ?>" placeholder="made from the title when blank"></label>
      </div>
      <label class="field"><span>Summary <span class="adm-muted">one sentence under the title and on the card</span></span><textarea name="summary" rows="2" maxlength="400"><?= esc($values['summary']) ?></textarea></label>
      <div class="field-row">
        <label class="field"><span>Category</span><select name="category"><option value="">None</option><?php foreach ($categories as $key => $label): ?><option value="<?= esc($key) ?>"<?= $values['category']===$key?' selected':'' ?>><?= esc($label) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>The bottle it is about <span class="adm-muted">shown beside the post with Add to bag</span></span><select name="product_sku"><option value="">None</option><?php foreach (product_lineup() as $e): ?><option value="<?= esc($e['sku']) ?>"<?= $values['product_sku']===$e['sku']?' selected':'' ?>><?= esc($e['name']) ?></option><?php endforeach; ?></select></label>
      </div>
      <div class="field-row">
        <label class="field"><span>Author line</span><input type="text" name="author" maxlength="80" value="<?= esc($values['author']) ?>" placeholder="The Upward label team"></label>
        <label class="field"><span>Picture <span class="adm-muted">address of an image under /m/ or https://; blank uses the bottle's photo</span></span><input type="text" name="image" maxlength="255" value="<?= esc($values['image']) ?>" placeholder="/m/assets/people/blog-sleep.webp"></label>
      </div>
      <label class="field"><span>Body</span><textarea name="body" rows="14"><?= esc($values['body']) ?></textarea>
        <small class="adm-muted">Plain text or HTML (p, h2&ndash;h4, lists, links, images from http(s) or /m/...). Unsafe markup is removed on save.</small></label>
      <div class="field-row">
        <label class="field"><span>Status</span>
          <select name="status">
            <option value="draft"<?= $values['status']==='draft'?' selected':'' ?>>Draft</option>
            <option value="published"<?= $values['status']==='published'?' selected':'' ?>>Published</option>
          </select></label>
        <label class="field"><span>Publish date (server time, now <?= esc(substr($now, 0, 16)) ?>)</span><input type="datetime-local" name="published_at" value="<?= esc($values['published_at']) ?>"></label>
      </div>
      <div class="adm-form-actions"><button class="btn" type="submit"><?= $post ? 'Save changes' : 'Create post' ?></button></div>
    </form>
  </div>
  <?php
  admin_foot();
  exit;
}

admin_pagehead('Blog posts', 'Every post on /m/blog.php, newest first. A category puts the post under its filter; a bottle shows beside it with Add to bag.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
$posts = $db ? content_news_all($db) : [];
?>
<div class="adm-panel">
  <div class="adm-panel-bar"><h2 class="adm-panel-h">All posts</h2><a class="btn" style="padding:.45rem 1rem;font-size:.85rem" href="/m/admin/content-news.php?new=1">+ New post</a></div>
  <table class="adm-table">
    <thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Publish date</th><th>Last saved</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$posts): ?>
      <tr><td colspan="6" class="adm-empty">No posts yet.</td></tr>
    <?php else: foreach ($posts as $p): $scheduled = $p['status']==='published' && $p['published_at'] && $p['published_at'] > $now; ?>
      <tr>
        <td><a class="adm-link" href="/m/admin/content-news.php?id=<?= (int)$p['id'] ?>"><?= esc($p['title']) ?></a><br><code class="adm-code"><?= esc($p['slug']) ?></code></td>
        <td class="adm-muted"><?= esc(content_blog_categories()[(string)($p['category'] ?? '')] ?? '') ?></td>
        <td><?= $scheduled ? a_pill('scheduled') : a_pill($p['status']) ?></td>
        <td class="adm-muted"><?= esc((string)$p['published_at']) ?></td>
        <td class="adm-muted"><?= esc($p['updated_at']) ?> &middot; <?= esc($p['updated_by']) ?></td>
        <td class="r"><a class="adm-link" href="/m/admin/content-news.php?id=<?= (int)$p['id'] ?>">Edit</a>
          <form method="post" action="/m/admin/content-news.php" style="display:inline" onsubmit="return confirm('Delete this post?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="abtn" type="submit">Delete</button></form></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
