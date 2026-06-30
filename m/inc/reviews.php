<?php
/* Customer reviews — read-only helpers for the storefront.
   Source of truth: m_reviews (id, product_id, name, email, rating, title, body,
   status, verified, created_at). We ONLY ever read status='approved' rows, so a
   product with no approved reviews shows NOTHING (never a fabricated "5.0 (0)").
   All queries use prepared statements. */
require_once __DIR__.'/lib.php';

/* All APPROVED reviews for a product, newest first. Returns [] if none / no DB. */
function reviews_for($pid){
  $out = []; $l = db(); if (!$l) return $out; $pid = (int)$pid; if ($pid <= 0) return $out;
  $st = mysqli_prepare($l, "select name,rating,title,body,verified,created_at
      from m_reviews where product_id=? and status='approved' order by created_at desc, id desc limit 200");
  if (!$st) return $out;
  mysqli_stmt_bind_param($st, 'i', $pid); mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  while ($r = mysqli_fetch_assoc($res)) $out[] = $r;
  return $out;
}

/* Aggregate from APPROVED only: ['count'=>N,'avg'=>X(1dp)] or NULL when none exist. */
function reviews_summary($pid){
  $l = db(); if (!$l) return null; $pid = (int)$pid; if ($pid <= 0) return null;
  $st = mysqli_prepare($l, "select count(*) c, avg(rating) a from m_reviews
      where product_id=? and status='approved' and rating is not null");
  if (!$st) return null;
  mysqli_stmt_bind_param($st, 'i', $pid); mysqli_stmt_execute($st);
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  $c = (int)($row['c'] ?? 0);
  if ($c < 1) return null;                       // no approved reviews => no number
  return ['count'=>$c, 'avg'=>round((float)$row['a'], 1)];
}

/* Recent APPROVED reviews across the whole catalog — for homepage social proof.
   Returns [] when there are none, so the homepage can fall back to honest copy. */
function recent_reviews($limit=3){
  $out = []; $l = db(); if (!$l) return $out; $limit = max(1, (int)$limit);
  $q = @mysqli_query($l, "select r.name, r.rating, r.title, r.body, r.product_id,
        (select product_name from eshop_products p where p.product_id=r.product_id limit 1) pname
        from m_reviews r where r.status='approved' order by r.created_at desc, r.id desc limit ".$limit);
  if ($q) while ($x = mysqli_fetch_assoc($q)) $out[] = $x;
  return $out;
}

/* Render N filled + empty stars (out of 5) for an average. */
function _rev_stars($avg){
  $full = (int)floor($avg + 0.5); if ($full < 0) $full = 0; if ($full > 5) $full = 5;
  return '<span class="s" aria-hidden="true">'.str_repeat('&#9733;', $full).str_repeat('&#9734;', 5-$full).'</span>';
}

/* Tiny inline stars + count, e.g. for the product hero. '' when no approved reviews. */
function render_summary($pid){
  $s = reviews_summary($pid); if (!$s) return '';
  $label = $s['count'] === 1 ? '1 review' : ($s['count'].' reviews');
  return '<span class="rev-summary" title="'.esc($s['avg']).' out of 5 from '.esc($label).'">'
       . _rev_stars($s['avg'])
       . '<span class="rev-num">'.esc(number_format($s['avg'], 1)).'</span>'
       . '<span class="rev-cnt">('.esc($label).')</span></span>';
}

/* Full reviews list HTML. Gentle "be the first" prompt (with a link to the form)
   when there are no approved reviews yet. */
function render_reviews($pid){
  $pid = (int)$pid;
  $reviews = reviews_for($pid);
  $writeUrl = '/m/review.php?id='.$pid;

  if (!$reviews) {
    return '<div class="rev-empty">'
         . '<p>No reviews yet &mdash; be the first to share your experience.</p>'
         . '<a class="btn btn-out" href="'.esc($writeUrl).'">Write a review</a>'
         . '</div>';
  }

  $s = reviews_summary($pid);
  $h  = '<div class="rev-block">';
  if ($s) {
    $label = $s['count'] === 1 ? '1 review' : ($s['count'].' reviews');
    $h .= '<div class="rev-head">'
        . '<div class="rev-avg">'._rev_stars($s['avg']).'<b>'.esc(number_format($s['avg'], 1)).'</b>'
        . '<span>out of 5 &middot; '.esc($label).'</span></div>'
        . '<a class="btn btn-out rev-write" href="'.esc($writeUrl).'">Write a review</a>'
        . '</div>';
  }
  $h .= '<div class="rev-list">';
  foreach ($reviews as $r) {
    $rt   = (int)$r['rating']; if ($rt < 1) $rt = 1; if ($rt > 5) $rt = 5;
    $stars= '<span class="s" aria-hidden="true">'.str_repeat('&#9733;', $rt).str_repeat('&#9734;', 5-$rt).'</span>';
    $who  = trim((string)$r['name']) !== '' ? esc($r['name']) : 'Verified member';
    $when = '';
    if (!empty($r['created_at'])) { $t = strtotime($r['created_at']); if ($t) $when = date('M j, Y', $t); }
    $h .= '<div class="rev-item">'
        . '<div class="rev-stars">'.$stars.'</div>';
    if (trim((string)$r['title']) !== '') $h .= '<h4 class="rev-title">'.esc($r['title']).'</h4>';
    $body = trim((string)$r['body']);
    if ($body !== '') $h .= '<p class="rev-body">'.nl2br(esc($body)).'</p>';
    $h .= '<div class="rev-by"><b>'.$who.'</b>'
        . (!empty($r['verified']) ? '<span class="rev-vbadge">&#10003; Verified buyer</span>' : '')
        . ($when ? '<span class="rev-date">'.esc($when).'</span>' : '')
        . '</div></div>';
  }
  $h .= '</div></div>';
  return $h;
}
