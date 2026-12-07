<?php
/* The blog. /m/blog.php lists every published post, newest first, with a category filter; /m/blog.php?post=<slug>
   shows one post with its author line, picture, the bottle it is about, related posts and the FDA line. Posts are
   written in Admin > Content > Blog posts. The goal guides and ingredient articles stay under /m/learn.php and are
   linked from the bottom of the list. */
require_once __DIR__.'/inc/content.php';
require_once __DIR__.'/inc/learn.php';
require_once __DIR__.'/inc/facts.php';
@include_once __DIR__.'/inc/trust.php';
$ACTIVE = 'blog';
$cats = content_blog_categories();
$slug = (string)($_GET['post'] ?? '');
$post = $slug !== '' ? content_news_published_one($slug) : null;
if ($slug !== '' && !$post) http_response_code(404);

/* The picture for a post: the one set in admin, else the bottle it is about, else nothing (the card shows the category). */
$blog_image = static function (array $p, string $kind = 'life'): string {
    $img = trim((string)($p['image'] ?? ''));
    if ($img !== '') return $img;
    $sku = trim((string)($p['product_sku'] ?? ''));
    if ($sku !== '') foreach (product_lineup() as $e) if ($e['sku'] === $sku) { $art = product_lineup_art($e, $kind === 'bottle' ? '' : $kind); if ($art === '') $art = product_lineup_art($e, 'pack'); if ($art === '') $art = product_lineup_art($e); return $art; }
    return '';
};
$blog_bottle = static function (string $sku): ?array {
    if ($sku === '') return null;
    foreach (products(" where product_name<>'' and status<>'0' and price>0 ") as $row) if (facts_sku($row) === $sku && (!function_exists('catalog_product_row_available') || catalog_product_row_available($row))) return $row;
    return null;
};
/* A post with no picture and no bottle shows the line itself (the six bottles on the table, the home hero's phone
   picture) instead of an empty sand box with its category (mobile build, 2026-12-07). */
$__lineFile = __DIR__.'/assets/products/hero-group-phone.webp';
$blog_line = is_file($__lineFile) ? '/m/assets/products/hero-group-phone.webp?v='.(int)@filemtime($__lineFile) : '';
/* One card picture: the sized WebP copies when the picture has them (m/inc/images.php), else the file as it is. */
$blog_pic = static function (string $img, string $sizes, bool $line): string {
    if ($line) return '<img class="is-line" src="'.esc($img).'" alt="" loading="lazy" decoding="async" width="1340" height="750">';
    if (function_exists('img_html')) return img_html($img, ['alt' => '', 'sizes' => $sizes, 'width' => 800, 'height' => 500]);
    return '<img src="'.esc($img).'" alt="" loading="lazy" width="800" height="500">';
};
$blog_card = static function (array $p, bool $big = false) use ($blog_image, $cats, $blog_line, $blog_pic): string {
    $img = $blog_image($p, $big ? 'life' : ((($__bi = ($__bi ?? -1) + 1) % 2 === 0) ? 'bottle' : 'pack'));
    $line = $img === '' && $blog_line !== '';
    if ($line) $img = $blog_line;
    $cat = (string)($p['category'] ?? ''); $catLabel = $cats[$cat] ?? '';
    $url = '/m/blog.php?post='.rawurlencode((string)$p['slug']);
    $meta = content_display_date($p['published_at']).((int)($p['read_minutes'] ?? 0) > 0 ? ' &middot; '.(int)$p['read_minutes'].' min read' : '');
    $sizes = $big ? '(min-width: 981px) 52vw, calc(100vw - 32px)' : '(min-width: 981px) 380px, (min-width: 561px) 46vw, calc(100vw - 32px)';
    return '<a class="blog-card'.($big ? ' is-big' : '').'" href="'.esc($url).'">'
        .'<span class="blog-pic'.($img === '' ? ' is-empty' : '').($line ? ' is-line' : '').'">'.($img !== '' ? $blog_pic($img, $sizes, $line) : '<b>'.esc($catLabel !== '' ? $catLabel : 'Upward').'</b>').'</span>'
        .'<span class="blog-body">'.($catLabel !== '' ? '<span class="blog-cat">'.esc($catLabel).'</span>' : '')
        .'<h3>'.esc((string)$p['title']).'</h3>'.(trim((string)$p['summary']) !== '' ? '<p>'.esc((string)$p['summary']).'</p>' : '')
        .'<span class="blog-meta">'.$meta.'</span></span></a>';
};

if ($post) {
  $PTITLE = (string)$post['title'];
  if (trim((string)$post['summary']) !== '') $PDESC = (string)$post['summary'];
  $cat = (string)($post['category'] ?? ''); $catLabel = $cats[$cat] ?? '';
  $hero = $blog_image($post, 'life');
  $bottle = $blog_bottle((string)($post['product_sku'] ?? ''));
  $related = content_news_related($post, 3);
  $adjacent = content_news_adjacent($post);
  $author = trim((string)($post['author'] ?? '')) !== '' ? (string)$post['author'] : 'The Upward team';
  $base = canonical_base_url();
  $ld = ['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => (string)$post['title'], 'description' => (string)$post['summary'],
    'author' => ['@type' => 'Organization', 'name' => $author], 'publisher' => ['@type' => 'Organization', 'name' => 'Upward'],
    'datePublished' => date('c', (int)strtotime((string)$post['published_at'])), 'dateModified' => date('c', (int)strtotime((string)($post['updated_at'] ?: $post['published_at']))),
    'mainEntityOfPage' => $base.'/m/blog.php?post='.rawurlencode((string)$post['slug']), 'articleSection' => $catLabel];
  if ($hero !== '' && strncmp($hero, 'data:', 5) !== 0) $ld['image'] = (strpos($hero, 'http') === 0 ? '' : $base).$hero;
  require_once __DIR__.'/inc/header.php';
  ?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?= breadcrumb_ld(['Home' => '/m/index.php', 'Blog' => '/m/blog.php', (string)$post['title'] => '/m/blog.php?post='.rawurlencode((string)$post['slug'])]) ?>
<div class="pagehead post-head"><div class="wrap"><div>
  <div class="crumb"><a href="/m/index.php">Home</a> / <a href="/m/blog.php">Blog</a><?= $catLabel !== '' ? ' / <a href="/m/blog.php?category='.esc($cat).'">'.esc($catLabel).'</a>' : '' ?></div>
  <h1><?= esc((string)$post['title']) ?></h1>
  <?php if (trim((string)$post['summary']) !== ''): ?><p class="pagehead-lead"><?= esc((string)$post['summary']) ?></p><?php endif; ?>
  <p class="learn-meta">By <?= esc($author) ?> &middot; <time datetime="<?= esc(substr((string)$post['published_at'], 0, 10)) ?>"><?= esc(content_display_date($post['published_at'])) ?></time><?= (int)($post['read_minutes'] ?? 0) > 0 ? ' &middot; '.(int)$post['read_minutes'].' min read' : '' ?><?= !empty($post['updated_at']) && substr((string)$post['updated_at'], 0, 10) > substr((string)$post['published_at'], 0, 10) ? ' &middot; Updated '.esc(content_display_date($post['updated_at'])) : '' ?></p>
</div><?php $__heroLine = $hero === '' && $blog_line !== ''; $__heroImg = $__heroLine ? $blog_line : $hero; if ($__heroImg !== ''): /* the post's picture loads first, as the sized WebP copies when it has them (m/inc/images.php) */ ?><div class="post-hero"><?php if ($__heroLine): ?><img class="is-line" src="<?= esc($__heroImg) ?>" alt="" width="1340" height="750" loading="eager"><?php else: ?><?= img_html($__heroImg, ['alt' => '', 'priority' => true, 'sizes' => '(min-width: 981px) 460px, calc(100vw - 32px)', 'width' => 800, 'height' => 600]) ?><?php endif; ?></div><?php endif; ?></div></div>

<section class="post-sec"><div class="wrap post-cols">
  <article class="legal-body post-body"><?= function_exists('learn_autolink') ? learn_autolink((string)$post['body_html']) : $post['body_html'] /* sanitised on save; products, ingredient guides and the quiz are linked on the way out */ ?>
    <p class="pd-fda" style="margin-top:28px">&dagger;These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.</p>
    <?php $__u = canonical_base_url().'/m/blog.php?post='.rawurlencode((string)$post['slug']); if (function_exists('share_buttons')) echo share_buttons($__u, 'Worth a read from Upward: '.$post['title'].' '.$__u, (string)$post['title']); ?>
  </article>
  <aside class="post-side">
    <?php if ($bottle): $__out = function_exists('product_outcome') ? product_outcome(facts_sku($bottle)) : ['outcome' => '']; $__unit = price_unit($bottle, price_channel_current(), country_current()); ?>
    <div class="post-bottle">
      <p class="eyebrow">The bottle for this</p>
      <a href="/m/product.php?id=<?= (int)$bottle['product_id'] ?>"><img src="<?= esc(pphoto($bottle)) ?>" alt="<?= esc($bottle['product_name']) ?>" width="400" height="400" loading="lazy"></a>
      <b><?= esc($bottle['product_name']) ?></b>
      <?php if ($__out['outcome'] !== ''): ?><span><?= esc($__out['outcome']) ?><sup>&dagger;</sup></span><?php endif; ?>
      <em><?= esc(money_in($__unit['local'], $__unit['currency'])) ?></em>
      <a class="btn" href="/m/add.php?id=<?= (int)$bottle['product_id'] ?>">Add to bag</a>
      <a class="post-bottle-more" href="/m/product.php?id=<?= (int)$bottle['product_id'] ?>#facts">Read the label <span aria-hidden="true">&rsaquo;</span></a>
    </div>
    <?php else: ?>
    <div class="post-bottle">
      <p class="eyebrow">Not sure which bottle?</p>
      <b>Sixty seconds, one answer.</b>
      <span>Tell us what is bothering you and the quiz names the bottle built for it, with the printed dose.</span>
      <a class="btn" href="/m/quiz.php">Take the quiz</a>
    </div>
    <?php endif; ?>
    <?php if (function_exists('welcome_offer') && ($__wo = welcome_offer())): ?><p class="post-offer"><a href="#footLead" class="js-join"><?= esc(ucfirst(welcome_offer_line($__wo))) ?></a> when you join the list.</p><?php endif; ?>
  </aside>
</div></section>

<?php if ($related || $adjacent['prev'] || $adjacent['next']): ?>
<section class="post-more"><div class="wrap">
  <?php if ($related): ?>
  <div class="mk-sec-head"><h2>Keep reading</h2><a href="/m/blog.php">All posts <span aria-hidden="true">&rsaquo;</span></a></div>
  <div class="blog-grid"><?php foreach ($related as $r) echo $blog_card($r); ?></div>
  <?php endif; ?>
  <nav class="post-nav" aria-label="Older and newer posts">
    <?php if ($adjacent['prev']): ?><a href="/m/blog.php?post=<?= esc(rawurlencode((string)$adjacent['prev']['slug'])) ?>"><small>Older</small><?= esc((string)$adjacent['prev']['title']) ?></a><?php else: ?><span></span><?php endif; ?>
    <?php if ($adjacent['next']): ?><a class="is-next" href="/m/blog.php?post=<?= esc(rawurlencode((string)$adjacent['next']['slug'])) ?>"><small>Newer</small><?= esc((string)$adjacent['next']['title']) ?></a><?php endif; ?>
  </nav>
</div></section>
<?php endif; ?>
<?= content_body_css() ?>
<?php require_once __DIR__.'/inc/footer.php'; exit; }

/* ---- the list */
$perPage = 12;
$category = (string)($_GET['category'] ?? ''); if (!isset($cats[$category])) $category = '';
$total = content_news_published_count($category);
$pages = max(1, (int)ceil($total / $perPage));
$pageNo = max(1, min($pages, (int)($_GET['page'] ?? 1)));
$posts = content_news_published($perPage, ($pageNo - 1) * $perPage, $category);
$counts = content_news_category_counts();
$featured = ($pageNo === 1 && $category === '' && count($posts) > 1) ? array_shift($posts) : null;
$PTITLE = $category !== '' ? $cats[$category].' · The Upward blog' : 'Supplement guides and answers';
if ($category !== '') $PROBOTS = 'noindex,follow';
$PDESC = $category !== '' ? 'Every Upward post about '.strtolower($cats[$category]).': the science behind the bottle, the ingredients inside it and how to take it.' : 'The science behind every bottle, the ingredients inside it and how to take it, from the team that formulates Upward.';
$ix = learn_index();
require_once __DIR__.'/inc/header.php';
?>
<link rel="alternate" type="application/rss+xml" title="The Upward blog" href="/m/feed.php">
<div class="pagehead<?= people_photo('story-hero') !== '' ? ' has-photo' : '' ?>"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Blog<?= $category !== '' ? ' / '.esc($cats[$category]) : '' ?></div><h1><?= $category !== '' ? esc($cats[$category]) : 'Straight answers, one bottle at a time.' ?></h1>
  <p class="pagehead-lead"><?= $category !== '' ? esc($PDESC) : 'The science behind every bottle, the ingredients inside it and how to take it, from the team that formulates Upward.' ?></p></div><?= people_photo_html('story-hero', 'Two friends talking over coffee at a kitchen table') ?></div></div>

<section class="blog-sec"><div class="wrap">
  <nav class="blog-cats" aria-label="Categories">
    <a href="/m/blog.php" class="<?= $category === '' ? 'on' : '' ?>">All posts</a>
    <?php foreach ($cats as $key => $label): if (empty($counts[$key])) continue; ?><a href="/m/blog.php?category=<?= esc($key) ?>" class="<?= $category === $key ? 'on' : '' ?>"><?= esc($label) ?> <span><?= (int)$counts[$key] ?></span></a><?php endforeach; ?>
  </nav><script>/* on a phone this row scrolls sideways (upward.css section 36): bring the chosen one into view */(function(){var r=document.currentScript.previousElementSibling,a=r&&r.querySelector('a.on');if(a&&r.scrollWidth>r.clientWidth+2)r.scrollLeft=a.getBoundingClientRect().left-r.getBoundingClientRect().left+r.scrollLeft-(r.clientWidth-a.offsetWidth)/2;})();</script>

  <?php if ($slug !== ''): ?><div class="contact-alert" style="border-radius:12px;padding:.9rem 1rem;margin:0 0 1.4rem;background:#fbecea;color:#7c2a1e">That post is not published. Here is the latest.</div><?php endif; ?>
  <?php if (!$posts && !$featured): ?>
    <div class="mk-none" style="margin:18px 0"><h2 style="margin:0 0 6px">The first post is on its way</h2><p style="margin:0">Until then, the <a href="/m/learn.php">guides</a> cover every goal and every ingredient on the labels.</p></div>
  <?php else: ?>
    <?php if ($featured) echo $blog_card($featured, true); ?>
    <div class="blog-grid"><?php foreach ($posts as $p) echo $blog_card($p); ?></div>
    <?php if ($pages > 1): ?>
    <nav class="filters blog-pages" aria-label="Pages">
      <?php for ($n = 1; $n <= $pages; $n++): ?><a href="/m/blog.php?<?= $category !== '' ? 'category='.esc($category).'&amp;' : '' ?>page=<?= $n ?>" class="<?= $n === $pageNo ? 'on' : '' ?>"><?= $n ?></a><?php endfor; ?>
    </nav>
    <?php endif; ?>
  <?php endif; ?>

  <div class="blog-guides">
    <div class="mk-sec-head"><h2>The guides</h2><a href="/m/learn.php">Every guide and every ingredient <span aria-hidden="true">&rsaquo;</span></a></div>
    <div class="learn-grid">
      <?php foreach (array_slice($ix['goal'], 0, 3) as $a): ?><a class="learn-card" href="<?= esc(learn_url($a['slug'])) ?>"><h3><?= esc($a['title']) ?></h3><p><?= esc($a['summary']) ?></p></a><?php endforeach; ?>
    </div>
  </div>
  <p class="blog-rss">Follow along: <a href="/m/feed.php">RSS feed</a> &middot; <a href="/m/press.php">Press &amp; media kit</a></p>
</div></section>
<?= content_body_css() ?>
<?php require_once __DIR__.'/inc/footer.php'; ?>
