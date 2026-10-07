<?php
/* Public news: /m/news.php lists posts whose publish date has passed; /m/news.php?post=<slug>
   shows one (admin: Content > News). */
require_once __DIR__.'/inc/content.php';
$ACTIVE = 'news';
$slug = (string)($_GET['post'] ?? '');
$post = $slug !== '' ? content_news_published_one($slug) : null;

if ($slug !== '' && !$post) http_response_code(404);
if ($post) {
  $PTITLE = $post['title'];
  if (trim((string)$post['summary']) !== '') $PDESC = (string)$post['summary'];
  require_once __DIR__.'/inc/header.php';
  ?>
  <div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / <a href="/m/news.php">News</a></div><h1><?= esc($post['title']) ?></h1></div></div>
  <section><div class="wrap" style="max-width:780px">
    <article class="legal-body">
      <p class="content-meta"><time datetime="<?= esc(substr((string)$post['published_at'], 0, 10)) ?>"><?= esc(content_display_date($post['published_at'])) ?></time></p>
      <?php if (trim((string)$post['summary']) !== ''): ?><p class="news-lead"><?= esc($post['summary']) ?></p><?php endif; ?>
      <?= $post['body_html'] /* sanitised on save */ ?>
    </article>
    <p style="margin-top:2rem"><a class="btn btn-out" href="/m/news.php">All news</a></p>
  </div></section>
  <?= content_body_css() ?>
  <style>.news-lead{font-size:1.12rem;color:var(--ink)}</style>
  <?php
  require_once __DIR__.'/inc/footer.php';
  exit;
}

$perPage = 10;
$total = content_news_published_count();
$pages = max(1, (int)ceil($total / $perPage));
$pageNo = max(1, min($pages, (int)($_GET['page'] ?? 1)));
$posts = content_news_published($perPage, ($pageNo - 1) * $perPage);
$PTITLE = 'News';
$PDESC = 'News and announcements from Upward International LLC.';
require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/index.php">Home</a> / News</div><h1>News</h1></div></div>
<section><div class="wrap" style="max-width:780px">
  <?php if ($slug !== ''): ?><div class="contact-alert" style="border-radius:12px;padding:.9rem 1rem;margin-bottom:1.4rem;background:#fbecea;color:#7c2a1e">That post is not published. Here is the latest news.</div><?php endif; ?>
  <?php if (!$posts): ?>
    <p class="lead" style="text-align:center">No news has been published yet.</p>
  <?php else: foreach ($posts as $item): ?>
    <article class="news-card">
      <p class="content-meta"><time datetime="<?= esc(substr((string)$item['published_at'], 0, 10)) ?>"><?= esc(content_display_date($item['published_at'])) ?></time></p>
      <h2><a href="/m/news.php?post=<?= esc(rawurlencode((string)$item['slug'])) ?>"><?= esc($item['title']) ?></a></h2>
      <?php if (trim((string)$item['summary']) !== ''): ?><p><?= esc($item['summary']) ?></p><?php endif; ?>
      <a class="news-more" href="/m/news.php?post=<?= esc(rawurlencode((string)$item['slug'])) ?>">Read more <span aria-hidden="true">&rarr;</span></a>
    </article>
  <?php endforeach; endif; ?>
  <?php if ($pages > 1): ?>
    <nav class="filters" aria-label="News pages">
      <?php for ($n = 1; $n <= $pages; $n++): ?><a href="/m/news.php?page=<?= $n ?>" class="<?= $n===$pageNo?'on':'' ?>"><?= $n ?></a><?php endfor; ?>
    </nav>
  <?php endif; ?>
</div></section>
<?= content_body_css() ?>
<style>
.news-card{border-bottom:1px solid var(--line);padding:1.4rem 0}
.news-card h2{font-family:Fraunces,Georgia,serif;font-weight:600;font-size:1.45rem;margin:.2rem 0 .5rem}
.news-card h2 a{color:var(--ink)}.news-card h2 a:hover{color:var(--forest)}
.news-card p{color:#454f47;line-height:1.6}
.news-more{display:inline-block;margin-top:.5rem;color:var(--forest);font-weight:600;font-size:.9rem}
</style>
<?php require_once __DIR__.'/inc/footer.php'; ?>
