<?php
/* The reviews wall: every approved customer review, newest first, filterable by product. A review is marked
   "Verified buyer" only when it was written through an order. Nothing appears here until a customer writes it. */
$ACTIVE = 'reviews';
$PTITLE = 'Customer reviews';
if (function_exists('recent_reviews') ? !recent_reviews(1) : true) $PROBOTS = 'noindex,follow';   /* an empty reviews page is not worth a search result */
$PDESC = 'What customers say about Upward supplements, in their own words. Only approved reviews from real customers appear here.';
require_once __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/reviews.php';
$db = db();
$pid = (int)($_GET['product'] ?? 0);
$live = products(" where product_name<>'' and status<>'0' and price>0 order by product_id ");
$byId = []; foreach ($live as $r) $byId[(int)$r['product_id']] = $r;
$rows = []; $total = 0; $avg = 0.0;
if ($db) {
    $q = $db->prepare("SELECT r.*, p.product_name FROM m_reviews r LEFT JOIN eshop_products p ON p.product_id=r.product_id WHERE r.status='approved'".($pid > 0 ? ' AND r.product_id=?' : '')." ORDER BY r.created_at DESC LIMIT 200");
    if ($pid > 0) $q->bind_param('i', $pid);
    $q->execute(); $rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
    $s = $db->query("SELECT COUNT(*) c, AVG(rating) a FROM m_reviews WHERE status='approved'");
    if ($s && ($x = $s->fetch_assoc())) { $total = (int)$x['c']; $avg = (float)$x['a']; }
}
?>
<div class="pagehead"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Reviews</div><h1>In their own words</h1>
  <p class="pagehead-lead"><?= $total > 0 ? number_format($total).' approved review'.($total === 1 ? '' : 's').', averaging '.number_format($avg, 1).' out of 5. ' : '' ?>Every review here was written by a customer and approved as written; we do not edit them, and a star only appears when someone gives it.</p></div></div></div>

<section><div class="wrap">
  <?php if (count($live) > 1): ?>
  <nav class="rv-filter" aria-label="Filter by product"><a href="/m/reviews.php" class="<?= $pid === 0 ? 'on' : '' ?>">All products</a><?php foreach ($live as $r): ?><a href="/m/reviews.php?product=<?= (int)$r['product_id'] ?>" class="<?= $pid === (int)$r['product_id'] ? 'on' : '' ?>"><?= esc($r['product_name']) ?></a><?php endforeach; ?></nav>
  <?php endif; ?>

  <?php if (!$rows): ?>
  <div class="mk-none" style="margin-top:18px">
    <h2 style="margin:0 0 6px">Reviews appear here as customers write them</h2>
    <p style="margin:0">Upward's new store opened in <?= date('F Y') ?>. We ask every customer for a review a week or two after their order ships, and publish each one as written once it is approved. <?php if ($live): ?>Bought something? <a href="/m/review.php">Write the first review</a>.<?php endif; ?></p>
  </div>
  <?php else: ?>
  <div class="rv-grid">
    <?php foreach ($rows as $r): $stars = max(1, min(5, (int)round((float)$r['rating']))); ?>
    <article class="rcard rv-card">
      <div class="s" aria-label="<?= $stars ?> out of 5"><?= str_repeat('&#9733;', $stars).str_repeat('&#9734;', 5 - $stars) ?></div>
      <?php if (!empty($r['title'])): ?><h3><?= esc($r['title']) ?></h3><?php endif; ?>
      <p><?= nl2br(esc($r['body'])) ?></p>
      <footer><b><?= esc($r['name'] !== '' ? $r['name'] : 'Customer') ?></b><?php if (!empty($r['verified'])): ?> <span class="rv-verified">Verified buyer</span><?php endif; ?><?php if (!empty($r['product_name'])): ?> &middot; <a href="/m/product.php?id=<?= (int)$r['product_id'] ?>"><?= esc($r['product_name']) ?></a><?php endif; ?> &middot; <time datetime="<?= esc(substr((string)$r['created_at'], 0, 10)) ?>"><?= esc(date('M Y', strtotime((string)$r['created_at']))) ?></time></footer>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
