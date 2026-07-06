<?php
/* Admin landing pages — list / create / edit m_landing rows.
   Fields: slug, title, headline, subhead, product_id, cta, status. */
require_once __DIR__.'/inc.php';
admin_guard();

$msg = ''; $msgClass = 'ok';
$editId = (int)($_GET['id'] ?? 0);

/* slugify: lowercase, dashes, [a-z0-9-] only. */
function l_slug($s){
  $s = strtolower(trim($s));
  $s = preg_replace('~[^a-z0-9]+~', '-', $s);
  return trim($s, '-');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $msg = 'Session expired — please retry.'; $msgClass = 'bad';
  } else {
    $l = db();
    $rid      = (int)($_POST['id'] ?? 0);
    if (($_POST['do'] ?? '') === 'delete' && $rid > 0) {
      $st = mysqli_prepare($l, "DELETE FROM m_landing WHERE id=?");
      mysqli_stmt_bind_param($st, 'i', $rid); @mysqli_stmt_execute($st);
      header('Location: /m/admin/landing.php?deleted=1'); exit;
    }
    $slug     = l_slug($_POST['slug'] ?? '');
    $title    = trim($_POST['title'] ?? '');
    $headline = trim($_POST['headline'] ?? '');
    $subhead  = trim($_POST['subhead'] ?? '');
    $pid      = (int)($_POST['product_id'] ?? 0);
    $cta      = trim($_POST['cta'] ?? '') ?: 'Shop now';
    $status   = in_array(($_POST['status'] ?? ''), ['draft','published'], true) ? $_POST['status'] : 'draft';

    if ($slug === '' || $title === '') {
      $msg = 'Slug and title are required.'; $msgClass = 'bad'; $editId = $rid;
    } else {
      /* slug uniqueness (excluding self) */
      $clash = 0;
      $st = mysqli_prepare($l, "SELECT COUNT(*) FROM m_landing WHERE slug=? AND id<>?");
      mysqli_stmt_bind_param($st, 'si', $slug, $rid); mysqli_stmt_execute($st);
      mysqli_stmt_bind_result($st, $clash); mysqli_stmt_fetch($st); mysqli_stmt_close($st);
      if ($clash > 0) {
        $msg = 'That slug is already in use — choose another.'; $msgClass = 'bad'; $editId = $rid;
      } elseif ($rid > 0) {
        $st = mysqli_prepare($l, "UPDATE m_landing SET slug=?, title=?, headline=?, subhead=?, product_id=?, cta=?, status=? WHERE id=?");
        mysqli_stmt_bind_param($st, 'ssssissi', $slug, $title, $headline, $subhead, $pid, $cta, $status, $rid);
        mysqli_stmt_execute($st);
        header('Location: /m/admin/landing.php?id='.$rid.'&saved=1'); exit;
      } else {
        $st = mysqli_prepare($l, "INSERT INTO m_landing (slug,title,headline,subhead,product_id,cta,status) VALUES (?,?,?,?,?,?,?)");
        mysqli_stmt_bind_param($st, 'ssssiss', $slug, $title, $headline, $subhead, $pid, $cta, $status);
        if (mysqli_stmt_execute($st)) { $nid = mysqli_insert_id($l); header('Location: /m/admin/landing.php?id='.$nid.'&saved=1'); exit; }
        $msg = 'Could not create the page.'; $msgClass = 'bad';
      }
    }
  }
}
if (isset($_GET['saved'])) $msg = 'Saved.';
if (isset($_GET['deleted'])) $msg = 'Landing page deleted.';

$prods = a_rows("SELECT product_id,product_name FROM eshop_products WHERE product_name<>'' AND product_name<>'aa' ORDER BY product_name ASC");

admin_head('Landing', 'landing');

/* ---- edit / create form ---- */
$row = ['id'=>0,'slug'=>'','title'=>'','headline'=>'','subhead'=>'','product_id'=>0,'cta'=>'Shop now','status'=>'draft'];
if ($editId > 0) {
  $l = db();
  $st = mysqli_prepare($l, "SELECT * FROM m_landing WHERE id=? LIMIT 1");
  mysqli_stmt_bind_param($st, 'i', $editId); mysqli_stmt_execute($st);
  $found = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if ($found) $row = $found;
}
$csrf = csrf_token();
admin_pagehead('Landing pages', 'Campaign landing pages. Create and edit slug, copy, product and status.');
if ($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.esc($msg).'</div>';
?>

<div class="adm-panel adm-form">
  <div class="adm-panel-bar">
    <h2 class="adm-panel-h"><?= ((int)$row['id']) ? 'Edit page #'.(int)$row['id'] : 'Create a landing page' ?></h2>
    <span>
      <?php if ((int)$row['id'] && $row['slug']): ?><a class="btn btn-teal" style="padding:.4rem .9rem;font-size:.82rem" href="/m/l.php?slug=<?= urlencode($row['slug']) ?>" target="_blank" rel="noopener">View live page &#8599;</a> &nbsp;<?php endif; ?>
      <?php if ((int)$row['id']): ?><a class="adm-link" href="/m/admin/landing.php">+ New page</a><?php endif; ?>
    </span>
  </div>
  <form method="post" action="/m/admin/landing.php<?= ((int)$row['id'])?'?id='.(int)$row['id']:'' ?>">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
    <div class="field-row">
      <label class="field"><span>Slug (URL)</span>
        <input type="text" name="slug" value="<?= esc($row['slug']) ?>" placeholder="summer-reset" required></label>
      <label class="field"><span>Title (internal / SEO)</span>
        <input type="text" name="title" value="<?= esc($row['title']) ?>" placeholder="Summer Reset Campaign" required></label>
    </div>
    <label class="field"><span>Headline</span>
      <input type="text" name="headline" value="<?= esc($row['headline']) ?>" placeholder="Feel the lift this summer"></label>
    <label class="field"><span>Subhead</span>
      <textarea name="subhead" rows="2" placeholder="Short supporting line shown under the headline."><?= esc($row['subhead']) ?></textarea></label>
    <div class="field-row">
      <label class="field"><span>Featured product</span>
        <select name="product_id">
          <option value="0">— None —</option>
          <?php foreach ($prods as $p): ?>
            <option value="<?= (int)$p['product_id'] ?>" <?= ((int)$row['product_id']===(int)$p['product_id'])?'selected':'' ?>>#<?= (int)$p['product_id'] ?> · <?= esc($p['product_name']) ?></option>
          <?php endforeach; ?>
        </select></label>
      <label class="field"><span>CTA label</span>
        <input type="text" name="cta" value="<?= esc($row['cta'] ?: 'Shop now') ?>"></label>
    </div>
    <label class="field"><span>Status</span>
      <select name="status">
        <option value="draft" <?= $row['status']==='draft'?'selected':'' ?>>Draft</option>
        <option value="published" <?= $row['status']==='published'?'selected':'' ?>>Published</option>
      </select></label>
    <div class="adm-form-actions"><button class="btn" type="submit"><?= ((int)$row['id'])?'Save changes':'Create page' ?></button></div>
  </form>
</div>

<?php
$pages = a_rows("SELECT id,slug,title,headline,product_id,status,created_at FROM m_landing ORDER BY id DESC LIMIT 300");
?>
<div class="adm-panel">
  <h2 class="adm-panel-h">All pages</h2>
  <table class="adm-table">
    <thead><tr><th>Slug</th><th>Title</th><th>Headline</th><th class="r">Product</th><th>Status</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$pages): ?>
      <tr><td colspan="6" class="adm-empty">No landing pages yet.</td></tr>
    <?php else: foreach ($pages as $pg): ?>
      <tr>
        <td><code class="adm-code"><?= esc($pg['slug']) ?></code></td>
        <td><a class="adm-link" href="/m/admin/landing.php?id=<?= (int)$pg['id'] ?>"><?= esc($pg['title']) ?></a></td>
        <td class="adm-muted"><?= esc(mb_strimwidth((string)$pg['headline'], 0, 60, '…')) ?></td>
        <td class="r adm-muted"><?= (int)$pg['product_id'] ? '#'.(int)$pg['product_id'] : '—' ?></td>
        <td><?= a_pill($pg['status']) ?></td>
        <td class="r"><a class="adm-link" href="/m/l.php?slug=<?= urlencode($pg['slug']) ?>" target="_blank" rel="noopener">View &#8599;</a> &nbsp; <a class="adm-link" href="/m/admin/landing.php?id=<?= (int)$pg['id'] ?>">Edit</a>
          <form method="post" action="/m/admin/landing.php" style="display:inline" onsubmit="return confirm('Delete this landing page?')"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$pg['id'] ?>"><button class="abtn" type="submit">Delete</button></form></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
