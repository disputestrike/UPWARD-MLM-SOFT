<?php
/* Write a review. Three ways in, every review saved as pending and read before it is published (Admin > Reviews):
   - a link from the review request email (?id&o&t[&r]): the signed token names one order and one product
     (review_order_for_token()), so the review is a verified purchase and the email comes from the order, not the form.
     A GET never writes anything, so a mail scanner that opens the link creates no review;
   - a signed-in customer: a verified purchase only when one of their own paid orders, not refunded, holds this product;
   - anyone else: allowed, never marked verified.
   One review per order and product. "Your connection to Upward" follows the FTC Endorsement Guides: a Brand Partner's
   or staff member's review is marked and not counted, a review of a free product is marked. */
$ACTIVE = 'shop';
$PTITLE = 'Write a Review';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/reviews.php';

$pid = (int)($_GET['id'] ?? 0);
$p   = $pid > 0 ? product($pid) : null;

/* the review-request link */
$linkRef = strtoupper(trim((string)($_GET['o'] ?? '')));
$linkToken = trim((string)($_GET['t'] ?? ''));
$fromLink = $linkRef !== '' || $linkToken !== '';
$order = ($p && $fromLink) ? review_order_for_token($linkRef, $pid, $linkToken) : null;
$linkBroken = $p && $fromLink && !$order;

$cu  = current_user();
$err = '';
$done = false;
$dup = false;
/* Prefill: from the order behind the link (first name and last initial), else the signed-in customer. */
$vName  = $order ? review_short_name((string)$order['name']) : ($cu ? trim(($cu['first_name'] ?? '').' '.($cu['last_name'] ?? '')) : '');
$vEmail = $cu ? (string)($cu['email'] ?? '') : '';
$vRating = (int)($_GET['r'] ?? 0); if ($vRating < 1 || $vRating > 5) $vRating = 0;
$vTitle = ''; $vBody = ''; $vConn = 'none';
$connections = ['none' => 'None', 'partner' => 'I am an Upward Brand Partner', 'staff' => 'I work for Upward or am family of someone who does', 'free' => 'I got this product free'];

if ($p && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $vName   = trim((string)($_POST['name'] ?? ''));
  if (!$order) $vEmail = strtolower(trim((string)($_POST['email'] ?? '')));
  $vRating = (int)($_POST['rating'] ?? 0);
  $vTitle  = trim((string)($_POST['title'] ?? ''));
  $vBody   = trim((string)($_POST['body'] ?? ''));
  $vConn   = (string)($_POST['connection'] ?? 'none'); if (!isset($connections[$vConn])) $vConn = 'none';

  if (trim((string)($_POST['website'] ?? '')) !== '') {
    $done = true;   /* the hidden field only a bot fills: it is thanked and nothing is saved */
  } elseif (!csrf_ok($_POST['csrf'] ?? '')) {
    $err = 'Your session expired. Please try again.';
  } elseif ($vRating < 1 || $vRating > 5) {
    $err = 'Please choose a star rating from 1 to 5.';
  } elseif ($vBody === '') {
    $err = 'Please write a few words about your experience.';
  } elseif (!$order && !filter_var($vEmail, FILTER_VALIDATE_EMAIL)) {
    $err = 'Please enter a valid email address.';
  } else {
    $l = db();
    $verified = 0; $orderRef = null; $source = 'site'; $partner = false;
    if ($order) {
      $vEmail = strtolower(trim((string)$order['email']));
      $verified = 1; $orderRef = (string)$order['ref']; $source = 'email';
      $partner = review_is_partner($order, $vEmail);
    } else {
      /* "verified buyer" only for a signed-in customer writing under their own, verified email, with a paid order for
         this product: the email in the form is typed by the visitor, so on its own it proves nothing (audit 2026-10-18,
         gap 4) */
      $ownEmail = $cu ? strtolower(trim((string)($cu['email'] ?? ''))) : '';
      if ($l && $ownEmail !== '' && hash_equals($ownEmail, (string)$vEmail) && customer_email_verified($ownEmail)) {
        $own = review_order_for_customer($ownEmail, (string)($cu['user_id'] ?? ''), $pid);
        if ($own) { $verified = 1; $orderRef = (string)$own['ref']; $partner = review_is_partner($own, $ownEmail); }
      }
      if (!$partner) $partner = review_is_partner([], $vEmail);
    }
    $isPartner = $vConn === 'partner' || $partner ? 1 : ($vConn === 'staff' ? 2 : 0);
    $incentivized = $vConn === 'free' ? 1 : 0;
    if ($orderRef !== null && review_exists_for_order($orderRef, $pid)) {
      $dup = true;
    } elseif (!rate_limit(rate_key('review'), 5, 3600)) {
      $err = 'Too many reviews from this connection. Please try again later.';
    } elseif ($l) {
      $name = $vName !== '' ? mb_substr($vName, 0, 120) : 'Customer';
      $title = mb_substr($vTitle, 0, 190); $body = mb_substr($vBody, 0, 4000);
      $st = mysqli_prepare($l, "insert into m_reviews (product_id,name,email,rating,title,body,status,verified,order_ref,source,is_partner,incentivized)
            values (?,?,?,?,?,?,'pending',?,?,?,?,?)");
      if ($st) {
        mysqli_stmt_bind_param($st, 'issississii', $pid, $name, $vEmail, $vRating, $title, $body, $verified, $orderRef, $source, $isPartner, $incentivized);
        if (mysqli_stmt_execute($st)) { $done = true; }
        elseif (mysqli_stmt_errno($st) === 1062) { $dup = true; }   /* the same order and product, posted twice at once */
        else { $err = 'We could not save your review right now. Please try again.'; }
      } else { $err = 'We could not save your review right now. Please try again.'; }
    } else { $err = 'Service temporarily unavailable. Please try again.'; }
  }
}

$formAction = '/m/review.php?id='.($p ? (int)$p['product_id'] : 0).($order ? '&o='.rawurlencode((string)$order['ref']).'&t='.rawurlencode($linkToken) : '');
$choices = $p ? [] : products(" where product_name<>'' and status<>'0' and price>0 order by product_id ");
require_once __DIR__.'/inc/header.php';
?>
<section><div class="auth-wrap" style="grid-template-columns:1fr;max-width:640px">
  <div class="auth-card">
<?php if (!$p): ?>
    <div class="eyebrow" style="margin-bottom:.5rem">Share your experience</div>
    <h1>Write a review</h1>
    <?php if ($choices): ?>
    <p class="sub">Which product would you like to review?</p>
    <ul class="rv-choose"><?php foreach ($choices as $c): ?><li><a href="/m/review.php?id=<?= (int)$c['product_id'] ?>">Review <?= esc($c['product_name']) ?></a></li><?php endforeach; ?></ul>
    <?php else: ?>
    <p class="sub">There is nothing to review right now.</p>
    <a class="btn" href="/m/shop.php">Back to Shop</a>
    <?php endif; ?>
<?php elseif ($dup): ?>
    <div class="rev-thanks">
      <div class="rev-check" aria-hidden="true">&#10003;</div>
      <h1>You already reviewed this one. Thank you.</h1>
      <div class="rev-thanks-cta">
        <a class="btn" href="/m/product.php?id=<?= (int)$p['product_id'] ?>">Back to product</a>
        <a class="btn btn-out" href="/m/shop.php">Keep shopping</a>
      </div>
    </div>
<?php elseif ($done): ?>
    <div class="rev-thanks">
      <div class="rev-check" aria-hidden="true">&#10003;</div>
      <h1>Thank you!</h1>
      <p class="sub">Your review is pending approval. Once it&rsquo;s approved it&rsquo;ll appear on <b><?= esc($p['product_name']) ?></b>. We appreciate you helping other customers choose honestly.</p>
      <div class="rev-thanks-cta">
        <a class="btn" href="/m/product.php?id=<?= (int)$p['product_id'] ?>">Back to product</a>
        <a class="btn btn-out" href="/m/shop.php">Keep shopping</a>
      </div>
    </div>
    <script>try{if(window.upwEvent)upwEvent('Review');else if(window.upwTrack)upwTrack('Review',{product_id:<?= (int)$p['product_id'] ?>});}catch(e){}</script>
<?php else: ?>
    <div class="eyebrow" style="margin-bottom:.5rem">Share your experience</div>
    <h1>Review <?= esc($p['product_name']) ?></h1>
    <p class="sub">Honest, first-hand reviews help other customers choose what&rsquo;s right for them. Every review is read before it&rsquo;s published.</p>
    <?php if ($linkBroken): ?><div class="auth-alert">This review link has expired or is not valid. You can still write a review below.</div><?php endif; ?>
    <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
    <form method="post" action="<?= esc($formAction) ?>" id="revForm">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <div class="rv-hp" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden"><label>Website <input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label></div>
      <div class="field">
        <label>Your rating</label>
        <div class="star-pick" id="starPick">
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>"<?= $vRating === $i ? ' checked' : '' ?>>
            <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">&#9733;</label>
          <?php endfor; ?>
        </div>
      </div>
      <?php if ($order): ?>
      <div class="field"><label>Your name <span class="opt">(shown with your review)</span></label>
        <input name="name" type="text" maxlength="120" value="<?= esc($vName) ?>" placeholder="e.g. Dana R."></div>
      <?php else: ?>
      <div class="field-row">
        <div class="field"><label>Your name <span class="opt">(optional)</span></label>
          <input name="name" type="text" maxlength="120" value="<?= esc($vName) ?>" placeholder="e.g. Dana R."></div>
        <div class="field"><label>Email</label>
          <input name="email" type="email" maxlength="190" autocomplete="email" value="<?= esc($vEmail) ?>" required></div>
      </div>
      <?php endif; ?>
      <div class="field"><label>Title <span class="opt">(optional)</span></label>
        <input name="title" type="text" maxlength="190" value="<?= esc($vTitle) ?>" placeholder="Sum it up in a few words"></div>
      <div class="field"><label>Your review</label>
        <textarea name="body" rows="5" maxlength="4000" required placeholder="What did you notice? How do you take it? Would you recommend it?"><?= esc($vBody) ?></textarea></div>
      <fieldset class="field rv-conn"><legend>Your connection to Upward</legend>
        <?php foreach ($connections as $k => $label): ?>
        <label class="rv-conn-opt"><input type="radio" name="connection" value="<?= esc($k) ?>"<?= $vConn === $k ? ' checked' : '' ?>> <?= esc($label) ?></label>
        <?php endforeach; ?>
      </fieldset>
      <button class="btn" type="submit">Submit review</button>
    </form>
    <p class="auth-fine">We publish every review that follows our <a href="/m/reviews.php#rules">review rules</a>, good or bad. If a review names a medical condition or a medicine, we show the star rating only.</p>
    <p class="auth-fine"><?= $order ? 'Your email is never published.' : 'Your email is used only to verify your purchase and is never published.' ?> These statements have not been evaluated by the FDA. Products are not intended to diagnose, treat, cure, or prevent any disease.</p>
<?php endif; ?>
  </div>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
