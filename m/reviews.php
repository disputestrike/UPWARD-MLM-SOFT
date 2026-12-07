<?php
/* The reviews wall: every approved review, newest first, filterable by product and by star, 10 a page. A review is
   marked "Verified buyer" only when it was written through a paid order for that product. Brand Partner and staff
   reviews are shown and marked, and left out of the average. Nothing appears here until a customer writes it. */
$ACTIVE = 'reviews';
$PTITLE = 'Customer reviews';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/reviews.php';
if (reviews_shown_count(0) < 1) $PROBOTS = 'noindex,follow';   /* an empty reviews page is not worth a search result */
$PDESC = 'What customers say about Upward supplements, in their own words. Only approved reviews from real customers appear here.';
require_once __DIR__.'/inc/header.php';
$pid = (int)($_GET['product'] ?? 0);
$live = products(" where product_name<>'' and status<>'0' and price>0 order by product_id ");
$byId = []; foreach ($live as $r) $byId[(int)$r['product_id']] = $r;
if ($pid > 0 && !isset($byId[$pid])) $pid = 0;
$list = reviews_list($pid, $_GET);
$sum = $pid > 0 ? reviews_summary($pid) : reviews_summary_total();
$base = '/m/reviews.php'.($pid > 0 ? '?product='.$pid : '');
?>
<div class="pagehead"><div class="wrap"><div><div class="crumb"><a href="/m/index.php">Home</a> / Reviews</div><h1>In their own words</h1>
  <p class="pagehead-lead">Every review here was written by a customer and approved as written; we do not edit them, and a star only appears when someone gives it. We publish every review that follows our rules, good or bad, and never hide one for its rating.</p></div></div></div>

<section id="reviews"><div class="wrap">
  <?php if (count($live) > 1): ?>
  <nav class="rv-filter" aria-label="Filter by product"><a href="/m/reviews.php" class="<?= $pid === 0 ? 'on' : '' ?>">All products</a><?php foreach ($live as $r): ?><a href="/m/reviews.php?product=<?= (int)$r['product_id'] ?>" class="<?= $pid === (int)$r['product_id'] ? 'on' : '' ?>"><?= esc($r['product_name']) ?></a><?php endforeach; ?></nav><script>/* on a phone this row scrolls sideways (upward.css section 36): bring the chosen one into view */(function(){var r=document.currentScript.previousElementSibling,a=r&&r.querySelector('a.on');if(a&&r.scrollWidth>r.clientWidth+2)r.scrollLeft=a.getBoundingClientRect().left-r.getBoundingClientRect().left+r.scrollLeft-(r.clientWidth-a.offsetWidth)/2;})();</script>
  <?php endif; ?>

  <?php if (reviews_shown_count($pid) < 1): ?>
  <div class="mk-none" style="margin-top:18px">
    <h2 style="margin:0 0 6px">Reviews appear here as customers write them</h2>
    <p style="margin:0">We ask customers for a review a few weeks after their order arrives, and publish each one as written once it is approved.</p>
    <?php $toReview = $pid > 0 ? [$byId[$pid]] : $live; if ($toReview): ?>
    <p style="margin:10px 0 0">Bought something? Write the first review:</p>
    <ul class="rv-choose"><?php foreach ($toReview as $r): ?><li><a href="/m/review.php?id=<?= (int)$r['product_id'] ?>">Review <?= esc($r['product_name']) ?></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </div>
  <?php else: ?>
  <?= render_review_summary($sum, $base, $pid) ?>
  <?= render_review_controls($list, $base) ?>
  <div class="rv-grid">
    <?php foreach ($list['rows'] as $r): ?>
    <div class="rv-card"><?= render_review_item($r, true) ?></div>
    <?php endforeach; ?>
  </div>
  <?php if (!$list['rows']): ?><p class="rv-none"><?= $list['rf'] > 0 ? 'No '.(int)$list['rf'].'-star reviews yet.' : 'No reviews on this page.' ?></p><?php endif; ?>
  <?= render_review_pager($list, $base) ?>
  <?php endif; ?>

  <div class="rv-rules" id="rules">
    <h2>Our review rules</h2>
    <p>We publish every review that follows these rules, good or bad, and never hide one for its rating. We do not publish a review that is:</p>
    <ul>
      <li>fake, or not from a real customer</li>
      <li>not about the product</li>
      <li>abusive, obscene or discriminatory</li>
      <li>sharing someone else&rsquo;s private information</li>
      <li>spam or a duplicate</li>
      <li>clearly false or misleading</li>
    </ul>
    <p>If a review names a medical condition or a medicine, we publish its star rating only.</p>
    <p>Reviews from Upward Brand Partners, who earn commission on sales, and from Upward staff and their families are shown and marked, and are not counted in the average. A review of a product the reviewer got free is marked.</p>
    <p>Nobody is paid or rewarded for writing a review.</p>
  </div>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
