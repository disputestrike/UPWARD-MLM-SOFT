<?php
/* Any published content page: /m/page.php?slug=<slug> (admin: Content > Pages & policies). */
require_once __DIR__.'/inc/content.php';
$slug = content_slug((string)($_GET['slug'] ?? ''));
$page = $slug !== '' ? content_page_or_builtin($slug) : null;
if (!$page) {
  http_response_code(404);
  $PTITLE = 'Page not found';
  require_once __DIR__.'/inc/header.php';
  ?>
  <div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a></div><h1>Page not found</h1></div></div>
  <section><div class="wrap" style="max-width:820px;text-align:center">
    <p class="lead">This page is not published. Try the <a href="/m/faq.php" style="color:var(--forest);font-weight:600">FAQ</a> or <a href="/m/contact.php" style="color:var(--forest);font-weight:600">contact us</a>.</p>
  </div></section>
  <?php
  require_once __DIR__.'/inc/footer.php';
  exit;
}
$PTITLE = $page['title'];
require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / <?= esc($page['title']) ?></div><h1><?= esc($page['title']) ?></h1></div></div>
<section><div class="wrap" style="max-width:820px">
  <div class="legal-body">
    <p class="content-meta">Last updated: <?= esc(content_display_date($page['updated_at'])) ?></p>
    <?= $page['body_html'] /* sanitised on save; company placeholders escaped on render */ ?>
  </div>
</div></section>
<?= content_body_css() ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
