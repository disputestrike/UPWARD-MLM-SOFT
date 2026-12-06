<?php
/* Customer reviews: reading, verifying, moderating and showing them.
   Source of truth: m_reviews. Only status='approved' rows are ever shown, so a product with no approved reviews shows
   NOTHING (never a fabricated "5.0 (0)"). The average, the star bars, the card stars and the search-result rating count
   customers only. A review by a Brand Partner (is_partner=1) or by Upward staff or their family (is_partner=2) is shown
   and marked but never counted; a review of a product the reviewer got free (incentivized) is shown, marked and counted.
   A review approved as a rating only (text_hidden) shows its stars and never its words, on the page or in search data.
   A review is never hidden for its rating: Admin > Reviews rejects only for one of REVIEW_REJECT_REASONS.
   All queries use prepared statements or whitelisted values. */
require_once __DIR__.'/lib.php';

/* The only reasons a review may be rejected. They are about the review, never about its rating. */
const REVIEW_REJECT_REASONS = [
  'fake'      => 'Fake or not a real customer',
  'unrelated' => 'Not about the product',
  'abusive'   => 'Abusive, obscene or discriminatory',
  'private'   => "Someone else's personal information",
  'duplicate' => 'Spam or duplicate',
  'false'     => 'Clearly false or misleading',
];
const REVIEWS_PER_PAGE = 10;
const REVIEW_LINK_MAX_DAYS = 180;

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

/* The customer summary of every product in one grouped query, kept for the rest of the request (product cards ask for
   it once per card). pid => ['count'=>N, 'avg'=>X (1 decimal), 'dist'=>[5=>n,...,1=>n], 'texts'=>reviews whose words
   show]. Approved customer reviews only: Brand Partner and staff reviews are not counted. $fresh re-reads it. */
function reviews_summary_all(bool $fresh = false): array {
  static $all = null;
  if ($all !== null && !$fresh) return $all;
  $all = [];
  $l = db(); if (!$l) return $all;
  $q = @mysqli_query($l, "select product_id, rating, count(*) c, sum(case when text_hidden=0 and trim(body)<>'' then 1 else 0 end) t
      from m_reviews where status='approved' and is_partner=0 and rating between 1 and 5 group by product_id, rating");
  if (!$q) return $all;
  $raw = [];
  while ($r = mysqli_fetch_assoc($q)) {
    $pid = (int)$r['product_id']; $rt = (int)$r['rating']; $c = (int)$r['c'];
    if (!isset($raw[$pid])) $raw[$pid] = ['count' => 0, 'sum' => 0, 'texts' => 0, 'dist' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]];
    $raw[$pid]['count'] += $c; $raw[$pid]['sum'] += $rt * $c; $raw[$pid]['texts'] += (int)$r['t']; $raw[$pid]['dist'][$rt] += $c;
  }
  foreach ($raw as $pid => $s) if ($s['count'] > 0) $all[$pid] = ['count' => $s['count'], 'avg' => round($s['sum'] / $s['count'], 1), 'dist' => $s['dist'], 'texts' => $s['texts']];
  return $all;
}

/* Aggregate from APPROVED customer reviews: ['count'=>N,'avg'=>X(1dp),'dist'=>[5..1],'texts'=>N] or NULL when none exist. */
function reviews_summary($pid){
  $pid = (int)$pid; if ($pid <= 0) return null;
  $s = reviews_summary_all()[$pid] ?? null;
  $c = (int)($s['count'] ?? 0);
  if ($c < 1) return null;                       // no approved reviews => no number
  return $s;
}

/* The customer summary across every product (the reviews wall), same shape, or null. */
function reviews_summary_total(): ?array {
  $count = 0; $sum = 0.0; $texts = 0; $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
  foreach (reviews_summary_all() as $s) { $count += $s['count']; $texts += $s['texts']; foreach ($s['dist'] as $rt => $n) { $dist[$rt] += $n; $sum += $rt * $n; } }
  return $count > 0 ? ['count' => $count, 'avg' => round($sum / $count, 1), 'dist' => $dist, 'texts' => $texts] : null;
}

/* How many approved reviews a product has, Brand Partner and staff reviews included; 0 means all products. It decides
   whether a reviews section shows at all. */
function reviews_shown_count(int $pid): int {
  $l = db(); if (!$l) return 0;
  if ($pid > 0) {
    $st = mysqli_prepare($l, "select count(*) from m_reviews where product_id=? and status='approved'");
    if (!$st) return 0;
    mysqli_stmt_bind_param($st, 'i', $pid); mysqli_stmt_execute($st);
    $row = mysqli_fetch_row(mysqli_stmt_get_result($st));
  } else {
    $q = @mysqli_query($l, "select count(*) from m_reviews where status='approved'");
    $row = $q ? mysqli_fetch_row($q) : null;
  }
  return (int)($row[0] ?? 0);
}

/* One page of approved reviews. $q: rf = star filter 1-5, rs = new|high|low (default new), rp = page (10 a page).
   $pid 0 means every product. Returns ['rows','total','rf','rs','rp','pages']. */
function reviews_list(int $pid, array $q): array {
  $rf = (int)($q['rf'] ?? 0); if ($rf < 1 || $rf > 5) $rf = 0;
  $rs = (string)($q['rs'] ?? 'new'); if (!in_array($rs, ['new', 'high', 'low'], true)) $rs = 'new';
  $rp = max(1, min(1000, (int)($q['rp'] ?? 1)));
  $out = ['rows' => [], 'total' => 0, 'rf' => $rf, 'rs' => $rs, 'rp' => $rp, 'pages' => 0];
  $l = db(); if (!$l) return $out;
  $where = "r.status='approved'"; $types = ''; $args = [];
  if ($pid > 0) { $where .= ' and r.product_id=?'; $types .= 'i'; $args[] = $pid; }
  if ($rf > 0) { $where .= ' and r.rating=?'; $types .= 'i'; $args[] = $rf; }
  $count = mysqli_prepare($l, "select count(*) from m_reviews r where {$where}");
  if (!$count) return $out;
  if ($types !== '') mysqli_stmt_bind_param($count, $types, ...$args);
  mysqli_stmt_execute($count);
  $out['total'] = (int)(mysqli_fetch_row(mysqli_stmt_get_result($count))[0] ?? 0);
  $out['pages'] = (int)ceil($out['total'] / REVIEWS_PER_PAGE);
  if ($out['total'] < 1) return $out;
  $order = ['new' => 'r.created_at desc, r.id desc', 'high' => 'r.rating desc, r.created_at desc, r.id desc', 'low' => 'r.rating asc, r.created_at desc, r.id desc'][$rs];
  $offset = ($rp - 1) * REVIEWS_PER_PAGE;
  $st = mysqli_prepare($l, "select r.id, r.product_id, r.name, r.rating, r.title, r.body, r.verified, r.is_partner, r.incentivized, r.text_hidden,
      r.reply_body, r.reply_at, r.created_at, p.product_name
      from m_reviews r left join eshop_products p on p.product_id=r.product_id
      where {$where} order by {$order} limit ".REVIEWS_PER_PAGE." offset ".(int)$offset);
  if (!$st) return $out;
  if ($types !== '') mysqli_stmt_bind_param($st, $types, ...$args);
  mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  while ($res && ($r = mysqli_fetch_assoc($res))) $out['rows'][] = $r;
  return $out;
}

/* Up to $limit newest approved customer reviews whose words show, for the product's search data. */
function reviews_schema_items(int $pid, int $limit = 5): array {
  $out = []; $l = db(); if (!$l || $pid <= 0) return $out;
  $limit = max(1, min(10, $limit));
  $st = mysqli_prepare($l, "select name, rating, title, body, created_at from m_reviews
      where product_id=? and status='approved' and is_partner=0 and text_hidden=0 and trim(body)<>'' and rating between 1 and 5
      order by created_at desc, id desc limit ".$limit);
  if (!$st) return $out;
  mysqli_stmt_bind_param($st, 'i', $pid); mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  while ($res && ($r = mysqli_fetch_assoc($res))) {
    $item = ['@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => trim((string)$r['name']) !== '' ? (string)$r['name'] : 'Customer'],
      'datePublished' => substr((string)$r['created_at'], 0, 10),
      'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (string)(int)$r['rating'], 'bestRating' => '5', 'worstRating' => '1'],
      'reviewBody' => mb_substr(trim((string)$r['body']), 0, 500)];
    if (trim((string)$r['title']) !== '') $item['name'] = (string)$r['title'];
    $out[] = $item;
  }
  return $out;
}

/* Recent approved customer reviews across the whole catalog, for the home page's "What customers say". The home page
   prints each one's words with no label, so only reviews whose words may show without one: a customer's (never a Brand
   Partner's or staff review, is_partner, nor one of a product the reviewer got free, incentivized, which is shown
   marked "Got this product free" on the product page and the reviews wall only), with its words shown (never a
   rating-only review, text_hidden) and words to show. Returns [] when there are none, so the home page can fall back to
   honest copy. */
function recent_reviews($limit=3){
  $out = []; $l = db(); if (!$l) return $out; $limit = max(1, (int)$limit);
  $q = @mysqli_query($l, "select r.name, r.rating, r.title, r.body, r.product_id,
        (select product_name from eshop_products p where p.product_id=r.product_id limit 1) pname
        from m_reviews r where r.status='approved' and r.is_partner=0 and r.incentivized=0 and r.text_hidden=0 and trim(r.body)<>''
        order by r.created_at desc, r.id desc limit ".$limit);
  if ($q) while ($x = mysqli_fetch_assoc($q)) $out[] = $x;
  return $out;
}

/* ---------- order-verified reviews ---------- */

/* The signed token in a review link: one order, one product. It holds no email address. '' without APP_SECRET. */
function review_token($ref, $pid): string {
  if (!function_exists('_app_secret')) require_once __DIR__.'/mailer.php';
  $secret = _app_secret();
  if ($secret === '') return '';
  return substr(hash_hmac('sha256', 'review|'.strtoupper(trim((string)$ref)).'|'.(int)$pid, $secret), 0, 32);
}

/* The review form for one product of one order, with a star already chosen when $rating is 1-5. '' when no link can
   be signed. */
function review_link($ref, $pid, $rating = 0): string {
  $ref = strtoupper(trim((string)$ref)); $pid = (int)$pid; $rating = (int)$rating;
  $token = review_token($ref, $pid);
  $base = rtrim((string)canonical_base_url(), '/');
  if ($token === '' || $base === '' || $pid <= 0 || $ref === '') return '';
  return $base.'/m/review.php?id='.$pid.'&o='.rawurlencode($ref).'&t='.$token.($rating >= 1 && $rating <= 5 ? '&r='.$rating : '');
}

/* Is $pid on this order, as a line of its own or as a bottle inside a pack or bundle line? */
function review_order_has_product(int $orderId, int $pid): bool {
  $l = db(); if (!$l || $orderId <= 0 || $pid <= 0) return false;
  $st = mysqli_prepare($l, 'select product_id from m_order_items where order_id=?');
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 'i', $orderId); mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $lines = [];
  while ($res && ($r = mysqli_fetch_row($res))) $lines[] = (int)$r[0];
  if (in_array($pid, $lines, true)) return true;
  foreach (array_unique($lines) as $line) {
    $row = function_exists('product_row') ? product_row($line) : null;
    if (!$row || (int)($row['is_pack'] ?? 0) !== 1 || !function_exists('pack_contents')) continue;
    foreach (pack_contents($row)['items'] as $it) if ((int)$it['product_id'] === $pid) return true;
  }
  return false;
}

/* Paid, kept and not too old: captured, nothing refunded, not refunded or cancelled, and (when $maxDays > 0) placed in
   the last $maxDays days. */
function review_order_counts(array $order, int $maxDays): bool {
  if ((string)($order['payment_status'] ?? '') !== 'captured') return false;
  if ((float)($order['amount_refunded'] ?? 0) > 0) return false;
  if (in_array(strtolower((string)($order['status'] ?? '')), ['refunded', 'cancelled', 'canceled'], true)) return false;
  if ($maxDays > 0 && (int)($order['age_days'] ?? 99999) > $maxDays) return false;
  return true;
}

const REVIEW_ORDER_COLUMNS = 'id,ref,email,name,user_id,status,payment_status,amount_refunded,price_channel,created_at,DATEDIFF(NOW(),created_at) age_days';

/* The order behind a review link, or null: the token must match, the order must be paid and kept, at most 180 days
   old, and hold this product (directly or inside a pack). */
function review_order_for_token($ref, $pid, $t): ?array {
  $ref = strtoupper(trim((string)$ref)); $pid = (int)$pid; $t = (string)$t;
  if ($pid <= 0 || !preg_match('/^[A-Z0-9-]{4,24}$/', $ref) || !preg_match('/^[a-f0-9]{32}$/', $t)) return null;
  $expected = review_token($ref, $pid);
  if ($expected === '' || !hash_equals($expected, $t)) return null;
  $l = db(); if (!$l) return null;
  $st = mysqli_prepare($l, 'select '.REVIEW_ORDER_COLUMNS.' from m_orders where ref=? limit 1');
  if (!$st) return null;
  mysqli_stmt_bind_param($st, 's', $ref); mysqli_stmt_execute($st);
  $order = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if (!$order || !review_order_counts($order, REVIEW_LINK_MAX_DAYS) || !review_order_has_product((int)$order['id'], $pid)) return null;
  return $order;
}

/* A signed-in customer's own paid, kept order that holds this product, or null. The newest one not reviewed yet for
   this product comes first; when every one has been, the newest is returned (the form then says it was reviewed). */
function review_order_for_customer($email, $userId, $pid): ?array {
  $email = strtolower(trim((string)$email)); $userId = trim((string)$userId); $pid = (int)$pid;
  $l = db(); if (!$l || $pid <= 0 || ($email === '' && $userId === '')) return null;
  $st = mysqli_prepare($l, 'select '.REVIEW_ORDER_COLUMNS." from m_orders where (email=? or (?<>'' and user_id=?)) and payment_status='captured' order by id desc limit 50");
  if (!$st) return null;
  mysqli_stmt_bind_param($st, 'sss', $email, $userId, $userId); mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $first = null;
  while ($res && ($order = mysqli_fetch_assoc($res))) {
    if (!review_order_counts($order, 0) || !review_order_has_product((int)$order['id'], $pid)) continue;
    if ($first === null) $first = $order;
    if (!review_exists_for_order((string)$order['ref'], $pid)) return $order;
  }
  return $first;
}

function review_exists_for_order(string $ref, int $pid): bool {
  $l = db(); if (!$l || $ref === '') return false;
  $st = mysqli_prepare($l, 'select 1 from m_reviews where order_ref=? and product_id=? limit 1');
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 'si', $ref, $pid); mysqli_stmt_execute($st);
  return (bool)mysqli_fetch_row(mysqli_stmt_get_result($st));
}

/* A Brand Partner wrote it: the order was placed at a Brand Partner price, or the email belongs to a Brand Partner. */
function review_is_partner(array $order, string $email): bool {
  if (function_exists('pricing_is_member_channel') && pricing_is_member_channel((string)($order['price_channel'] ?? ''))) return true;
  $email = strtolower(trim($email));
  $l = db(); if (!$l || $email === '') return false;
  $st = mysqli_prepare($l, "select 1 from m_people where canonical_email=? and account_kind='distributor' limit 1");
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 's', $email); mysqli_stmt_execute($st);
  return (bool)mysqli_fetch_row(mysqli_stmt_get_result($st));
}

/* How long after arrival to ask for a review: a short-program bottle a few days after its program ends (MaxDetox 10),
   any other bottle two thirds of the way through its supply, between 10 and 21 days (30 servings: 20; 15: 10).
   A pack is timed by its first bottle. */
function review_delay_days(array $product): int {
  if ((int)($product['is_pack'] ?? 0) === 1 && function_exists('pack_contents')) {
    $items = pack_contents($product)['items'];
    if ($items) $product = $items[0]['row'];
  }
  $program = function_exists('product_program') ? product_program($product) : null;
  if ($program) return (int)$program['max_days'] + 3;
  $facts = (function_exists('facts_sku') && function_exists('supplement_facts')) ? supplement_facts(facts_sku($product)) : null;
  $servings = (int)($facts['servings'] ?? 30); if ($servings < 1) $servings = 30;
  return max(10, min(21, (int)round($servings * 2 / 3)));
}

/* What the review request asks about: up to 3 different bottles of the order, dearest line first, a pack opened into
   its bottles. Each ['pid','name','row']. Only bottles still on sale (the form reviews those). */
function review_request_items(mysqli $l, int $orderId): array {
  $out = []; if ($orderId <= 0) return $out;
  $st = mysqli_prepare($l, 'select product_id from m_order_items where order_id=? order by price desc, id asc');
  if (!$st) return $out;
  mysqli_stmt_bind_param($st, 'i', $orderId); mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st);
  $lines = [];
  while ($res && ($r = mysqli_fetch_row($res))) $lines[] = (int)$r[0];
  $add = static function (int $pid) use (&$out): void {
    if (count($out) >= 3 || isset($out[$pid])) return;
    $row = product($pid);
    if ($row) $out[$pid] = ['pid' => $pid, 'name' => (string)$row['product_name'], 'row' => $row];
  };
  foreach ($lines as $pid) {
    $row = function_exists('product_row') ? product_row($pid) : null;
    if ($row && (int)($row['is_pack'] ?? 0) === 1 && function_exists('pack_contents')) { foreach (pack_contents($row)['items'] as $it) $add((int)$it['product_id']); }
    else $add($pid);
  }
  return array_values($out);
}

/* "Ada L." from "Ada Lovelace": the name a review is signed with, never the full surname. */
function review_short_name(string $name): string {
  $parts = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
  if (!$parts) return '';
  $first = mb_substr($parts[0], 0, 40);
  $last = count($parts) > 1 ? mb_strtoupper(mb_substr($parts[count($parts) - 1], 0, 1)).'.' : '';
  return trim($first.' '.$last);
}

/* ---------- moderation (Admin > Reviews) ---------- */

/* One moderation step: approve, approve_rating (stars only), reject (needs a reason from REVIEW_REJECT_REASONS),
   pending, or delete (a rejected review only). Each records who and when. Returns ['ok'=>bool,'message'=>string]. */
function review_moderate(mysqli $db, int $id, string $action, string $reason, string $operator): array {
  $operator = substr($operator !== '' ? $operator : 'legacy-admin', 0, 110);
  $st = $db->prepare('SELECT id,status,product_id,rating FROM m_reviews WHERE id=? LIMIT 1');
  if (!$st) return ['ok' => false, 'message' => 'Reviews are not installed; run migrations.'];
  $st->bind_param('i', $id); $st->execute();
  $row = $st->get_result()->fetch_assoc();
  if (!$row) return ['ok' => false, 'message' => 'That review was not found.'];
  if ($action === 'delete') {
    if ((string)$row['status'] !== 'rejected') return ['ok' => false, 'message' => 'Only a rejected review can be deleted.'];
    $del = $db->prepare("DELETE FROM m_reviews WHERE id=? AND status='rejected'");
    if (!$del) return ['ok' => false, 'message' => 'The review could not be deleted.'];
    $del->bind_param('i', $id);
    if (!$del->execute() || $del->affected_rows !== 1) return ['ok' => false, 'message' => 'The review could not be deleted.'];
    if (function_exists('members_audit')) { try { members_audit($db, 'review', (string)$id, 'review_deleted', ['product_id' => (int)$row['product_id'], 'rating' => (int)$row['rating']], 'rejected review deleted', $operator); } catch (Throwable $e) {} }
    return ['ok' => true, 'message' => 'Review deleted.'];
  }
  $set = ['approve' => ['approved', 0, ''], 'approve_rating' => ['approved', 1, ''], 'pending' => ['pending', 0, '']][$action] ?? null;
  if ($action === 'reject') {
    if (!array_key_exists($reason, REVIEW_REJECT_REASONS)) return ['ok' => false, 'message' => 'Choose why the review is rejected. A review is never rejected for its rating.'];
    $set = ['rejected', 0, $reason];
  }
  if ($set === null) return ['ok' => false, 'message' => 'Unknown action.'];
  [$status, $hidden, $why] = $set;
  $up = $db->prepare('UPDATE m_reviews SET status=?, text_hidden=?, reject_reason=?, moderated_by=?, moderated_at=NOW() WHERE id=?');
  if (!$up) return ['ok' => false, 'message' => 'The review could not be saved.'];
  $up->bind_param('sissi', $status, $hidden, $why, $operator, $id);
  if (!$up->execute()) return ['ok' => false, 'message' => 'The review could not be saved.'];
  return ['ok' => true, 'message' => ['approve' => 'Approved.', 'approve_rating' => 'Approved as a rating only: its words are not shown.', 'pending' => 'Back to pending.', 'reject' => 'Rejected: '.(REVIEW_REJECT_REASONS[$reason] ?? '').'.'][$action]];
}

/* Save or clear (blank) the public reply from Upward. */
function review_reply_save(mysqli $db, int $id, string $body, string $operator): array {
  $body = trim(str_replace("\r\n", "\n", $body));
  if (mb_strlen($body) > 2000) return ['ok' => false, 'message' => 'Keep the reply under 2,000 characters.'];
  $operator = substr($operator !== '' ? $operator : 'legacy-admin', 0, 110);
  $st = $body === ''
    ? $db->prepare("UPDATE m_reviews SET reply_body=NULL, reply_by='', reply_at=NULL WHERE id=?")
    : $db->prepare('UPDATE m_reviews SET reply_body=?, reply_by=?, reply_at=NOW() WHERE id=?');
  if (!$st) return ['ok' => false, 'message' => 'The reply could not be saved.'];
  if ($body === '') $st->bind_param('i', $id); else $st->bind_param('ssi', $body, $operator, $id);
  if (!$st->execute() || $st->affected_rows < 0) return ['ok' => false, 'message' => 'The reply could not be saved.'];
  return ['ok' => true, 'message' => $body === '' ? 'Reply removed.' : 'Reply saved.'];
}

/* ---------- display ---------- */

/* Render N filled + empty stars (out of 5) for an average. */
function _rev_stars($avg){
  $full = (int)floor($avg + 0.5); if ($full < 0) $full = 0; if ($full > 5) $full = 5;
  return '<span class="s" aria-hidden="true">'.str_repeat('&#9733;', $full).str_repeat('&#9734;', 5-$full).'</span>';
}

/* Tiny inline stars + count, e.g. for the product hero. '' when no approved customer reviews. */
function render_summary($pid){
  $s = reviews_summary($pid); if (!$s) return '';
  $label = $s['count'] === 1 ? '1 review' : ($s['count'].' reviews');
  return '<span class="rev-summary" title="'.esc(number_format($s['avg'], 1)).' out of 5 from '.esc($label).'">'
       . _rev_stars($s['avg'])
       . '<span class="rev-num">'.esc(number_format($s['avg'], 1)).'</span>'
       . '<span class="rev-cnt">('.esc($label).')</span></span>';
}

/* The marks a review carries: how it was bought and any connection to Upward. Never the reviewer's country. */
function review_badges_html(array $r): string {
  $h = '';
  if (!empty($r['verified'])) $h .= '<span class="rev-vbadge">&#10003; Verified buyer</span>';
  $partner = (int)($r['is_partner'] ?? 0);
  if ($partner === 1) $h .= '<span class="rv-badge">Upward Brand Partner, earns commission on sales</span>';
  elseif ($partner === 2) $h .= '<span class="rv-badge">Works for Upward or is family of someone who does</span>';
  if (!empty($r['incentivized'])) $h .= '<span class="rv-badge">Got this product free</span>';
  return $h;
}

/* The words of a review, or the rating-only note; then Upward's reply when there is one. */
function review_text_html(array $r): string {
  if (!empty($r['text_hidden'])) $h = '<p class="rev-body rv-hidden">This review mentioned a medical condition or medicine, so we show the rating only.</p>';
  else { $body = trim((string)($r['body'] ?? '')); $h = $body !== '' ? '<p class="rev-body">'.nl2br(esc($body)).'</p>' : ''; }
  $reply = trim((string)($r['reply_body'] ?? ''));
  if ($reply !== '') $h .= '<div class="rv-reply"><b>Reply from Upward</b><p>'.nl2br(esc($reply)).'</p></div>';
  return $h;
}

/* One review. $withProduct adds a link to the product (the reviews wall). */
function render_review_item(array $r, bool $withProduct = false): string {
  $rt = max(1, min(5, (int)$r['rating']));
  $who = trim((string)$r['name']) !== '' ? esc($r['name']) : 'Customer';
  $when = ''; $iso = '';
  if (!empty($r['created_at'])) { $t = strtotime((string)$r['created_at']); if ($t) { $when = date('M j, Y', $t); $iso = date('Y-m-d', $t); } }
  $h = '<article class="rev-item">'
     . '<div class="rev-stars" aria-label="'.$rt.' out of 5 stars"><span class="s" aria-hidden="true">'.str_repeat('&#9733;', $rt).str_repeat('&#9734;', 5 - $rt).'</span></div>';
  if (trim((string)$r['title']) !== '' && empty($r['text_hidden'])) $h .= '<h3 class="rev-title">'.esc($r['title']).'</h3>';
  $h .= review_text_html($r);
  $h .= '<div class="rev-by"><b>'.$who.'</b>'.review_badges_html($r)
      . ($withProduct && !empty($r['product_name']) ? '<a href="/m/product.php?id='.(int)$r['product_id'].'">'.esc($r['product_name']).'</a>' : '')
      . ($when !== '' ? '<time class="rev-date" datetime="'.esc($iso).'">'.esc($when).'</time>' : '')
      . '</div></article>';
  return $h;
}

/* The customer summary block: the average, the stars, the count and a bar per star that filters to it. $base is the
   page's own address with its query string (links add &rf=N#reviews). */
function render_review_summary(?array $s, string $base, int $writePid = 0): string {
  $write = $writePid > 0 ? '<a class="btn btn-out rev-write" href="/m/review.php?id='.$writePid.'">Write a review</a>' : '';
  if (!$s) return '<div class="rv-sum"><p class="rv-note">No customer reviews are counted yet. Reviews from Brand Partners and Upward staff are shown and marked, but not counted.</p>'.$write.'</div>';
  $label = $s['count'] === 1 ? '1 review' : number_format($s['count']).' reviews';
  $sep = strpos($base, '?') === false ? '?' : '&';
  $bars = '';
  foreach ([5, 4, 3, 2, 1] as $n) {
    $c = (int)($s['dist'][$n] ?? 0); $pct = $s['count'] > 0 ? (int)round($c * 100 / $s['count']) : 0;
    $bars .= '<a class="rv-bar" href="'.esc($base.$sep.'rf='.$n).'#reviews" aria-label="'.$n.' star'.($n > 1 ? 's' : '').': '.$c.'">'
           . '<span class="rv-bar-n">'.$n.' &#9733;</span><span class="rv-track"><i style="width:'.$pct.'%"></i></span><span class="rv-bar-c">'.$c.'</span></a>';
  }
  return '<div class="rv-sum">'
       . '<div class="rv-avg"><b>'.esc(number_format($s['avg'], 1)).'</b>'._rev_stars($s['avg']).'<span>'.esc($label).'</span></div>'
       . '<div class="rv-bars">'.$bars.'</div>'.$write
       . '<p class="rv-note">Average of '.esc(number_format($s['count'])).' customer review'.($s['count'] === 1 ? '' : 's').'. Reviews from Brand Partners and Upward staff are shown and marked, but not counted.</p>'
       . '</div>';
}

/* The sort and star chips, and the pager, for a list from reviews_list(). $base is the page address with only the
   parameters to keep (id or product). */
function render_review_controls(array $list, string $base): string {
  $sep = strpos($base, '?') === false ? '?' : '&';
  $link = static function (array $q) use ($base, $sep): string { $q = array_filter($q, static fn($v) => $v !== '' && $v !== 0 && $v !== 'new'); return esc($q ? $base.$sep.http_build_query($q) : $base).'#reviews'; };
  $h = '<nav class="rv-chips" aria-label="Sort and filter reviews">';
  $h .= '<a href="'.$link(['rs' => $list['rs']]).'"'.($list['rf'] === 0 ? ' class="on" aria-current="true"' : '').'>All</a>';
  foreach (['new' => 'Newest', 'high' => 'Highest', 'low' => 'Lowest'] as $k => $label) {
    $h .= '<a href="'.$link(['rf' => $list['rf'], 'rs' => $k]).'"'.($list['rs'] === $k ? ' class="on" aria-current="true"' : '').'>'.$label.'</a>';
  }
  if ($list['rf'] > 0) $h .= '<span class="rv-chip-note">Showing '.$list['rf'].'-star reviews</span>';
  return $h.'</nav>';
}
function render_review_pager(array $list, string $base): string {
  if ($list['pages'] <= 1) return '';
  $sep = strpos($base, '?') === false ? '?' : '&';
  $q = array_filter(['rf' => $list['rf'], 'rs' => $list['rs'] !== 'new' ? $list['rs'] : ''], static fn($v) => $v !== '' && $v !== 0);
  $h = '<div class="rv-pager">';
  if ($list['rp'] > 1) $h .= '<a class="btn btn-out" href="'.esc($base.$sep.http_build_query($q + ['rp' => $list['rp'] - 1])).'#reviews">Previous</a>';
  if ($list['rp'] < $list['pages']) $h .= '<a class="btn btn-out" href="'.esc($base.$sep.http_build_query($q + ['rp' => $list['rp'] + 1])).'#reviews">Show more</a>';
  return $h.'</div>';
}

/* The product page's reviews: the customer summary, the chips, 10 reviews and Show more. $q is the request ($_GET). */
function render_reviews($pid, array $q = []){
  $pid = (int)$pid;
  $writeUrl = '/m/review.php?id='.$pid;
  if (reviews_shown_count($pid) < 1) {
    return '<div class="rev-empty">'
         . '<p>No reviews yet. Be the first to share your experience.</p>'
         . '<a class="btn btn-out" href="'.esc($writeUrl).'">Write a review</a>'
         . '</div>';
  }
  $base = '/m/product.php?id='.$pid;
  $list = reviews_list($pid, $q);
  $h  = '<div class="rev-block">'.render_review_summary(reviews_summary($pid), $base, $pid).render_review_controls($list, $base);
  $h .= '<div class="rev-list">';
  foreach ($list['rows'] as $r) $h .= render_review_item($r);
  if (!$list['rows']) $h .= '<p class="rv-none">'.($list['rf'] > 0 ? 'No '.$list['rf'].'-star reviews yet.' : 'No reviews on this page.').'</p>';
  $h .= '</div>'.render_review_pager($list, $base).'</div>';
  return $h;
}
