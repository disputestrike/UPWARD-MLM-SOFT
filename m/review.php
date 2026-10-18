<?php
$ACTIVE = 'shop';
$PTITLE = 'Write a Review';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/reviews.php';

$pid = (int)($_GET['id'] ?? 0);
$p   = $pid > 0 ? product($pid) : null;

$cu  = current_user();
$err = '';
$done = false;
/* Prefill from the logged-in customer where we can. */
$vName  = $cu ? trim(($cu['first_name'] ?? '').' '.($cu['last_name'] ?? '')) : '';
$vEmail = $cu ? (string)($cu['email'] ?? '') : '';
$vRating = 0; $vTitle = ''; $vBody = '';

if ($p && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $vName   = trim((string)($_POST['name'] ?? ''));
  $vEmail  = strtolower(trim((string)($_POST['email'] ?? '')));
  $vRating = (int)($_POST['rating'] ?? 0);
  $vTitle  = trim((string)($_POST['title'] ?? ''));
  $vBody   = trim((string)($_POST['body'] ?? ''));

  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $err = 'Your session expired. Please try again.';
  } elseif ($vRating < 1 || $vRating > 5) {
    $err = 'Please choose a star rating from 1 to 5.';
  } elseif ($vBody === '') {
    $err = 'Please write a few words about your experience.';
  } elseif (!filter_var($vEmail, FILTER_VALIDATE_EMAIL)) {
    $err = 'Please enter a valid email address.';
  } elseif (!rate_limit(rate_key('review'), 5, 3600)) {
    $err = 'Too many reviews from this connection. Please try again later.';
  } else {
    $l = db();
    /* Verified buyer = this email has at least one PAID order (a reservation anyone can place does not count). */
    $verified = 0;
    /* "verified buyer" only for a signed-in customer writing under their own, verified email: the email in the form is
       typed by the visitor, so on its own it proves nothing (audit 2026-10-18, gap 4) */
    $ownEmail = $cu ? strtolower(trim((string)($cu['email'] ?? ''))) : '';
    if ($l && $ownEmail !== '' && hash_equals($ownEmail, (string)$vEmail) && customer_email_verified($ownEmail)) {
      $vs = mysqli_prepare($l, "select 1 from m_orders where email=? and payment_status='captured' limit 1");
      if ($vs) { mysqli_stmt_bind_param($vs, 's', $vEmail); mysqli_stmt_execute($vs);
        if (mysqli_fetch_row(mysqli_stmt_get_result($vs))) $verified = 1; }
    }
    $name = $vName !== '' ? $vName : 'Customer';
    if ($l) {
      $st = mysqli_prepare($l, "insert into m_reviews (product_id,name,email,rating,title,body,status,verified)
            values (?,?,?,?,?,?,'pending',?)");
      if ($st) {
        mysqli_stmt_bind_param($st, 'ississi', $pid, $name, $vEmail, $vRating, $vTitle, $vBody, $verified);
        if (mysqli_stmt_execute($st)) { $done = true; }
        else { $err = 'We could not save your review right now. Please try again.'; }
      } else { $err = 'We could not save your review right now. Please try again.'; }
    } else { $err = 'Service temporarily unavailable. Please try again.'; }
  }
}

require_once __DIR__.'/inc/header.php';
?>
<section><div class="auth-wrap" style="grid-template-columns:1fr;max-width:640px">
  <div class="auth-card">
<?php if (!$p): ?>
    <h1>Product not found</h1>
    <p class="sub">We couldn&rsquo;t find that product &mdash; it may have been removed or renamed.</p>
    <a class="btn" href="/m/shop.php">Back to Shop</a>
<?php elseif ($done): ?>
    <div class="rev-thanks">
      <div class="rev-check" aria-hidden="true">&#10003;</div>
      <h1>Thank you!</h1>
      <p class="sub">Thanks &mdash; your review is pending approval. Once it&rsquo;s approved it&rsquo;ll appear on <b><?= esc($p['product_name']) ?></b>. We appreciate you helping other members choose honestly.</p>
      <div class="rev-thanks-cta">
        <a class="btn" href="/m/product.php?id=<?= (int)$p['product_id'] ?>">Back to product</a>
        <a class="btn btn-out" href="/m/shop.php">Keep shopping</a>
      </div>
    </div>
    <script>try{if(window.upwEvent)upwEvent('Review');else if(window.upwTrack)upwTrack('Review',{product_id:<?= (int)$p['product_id'] ?>});}catch(e){}</script>
<?php else: ?>
    <div class="eyebrow" style="margin-bottom:.5rem">Share your experience</div>
    <h1>Review <?= esc($p['product_name']) ?></h1>
    <p class="sub">Honest, first-hand reviews help other members choose what&rsquo;s right for them. Every review is read before it&rsquo;s published.</p>
    <?php if ($err): ?><div class="auth-alert"><?= esc($err) ?></div><?php endif; ?>
    <form method="post" action="/m/review.php?id=<?= (int)$p['product_id'] ?>" id="revForm">
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
      <div class="field">
        <label>Your rating</label>
        <div class="star-pick" id="starPick">
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>"<?= $vRating === $i ? ' checked' : '' ?>>
            <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">&#9733;</label>
          <?php endfor; ?>
        </div>
      </div>
      <div class="field-row">
        <div class="field"><label>Your name <span class="opt">(optional)</span></label>
          <input name="name" type="text" maxlength="120" value="<?= esc($vName) ?>" placeholder="e.g. Dana R."></div>
        <div class="field"><label>Email</label>
          <input name="email" type="email" maxlength="190" autocomplete="email" value="<?= esc($vEmail) ?>" required></div>
      </div>
      <div class="field"><label>Title <span class="opt">(optional)</span></label>
        <input name="title" type="text" maxlength="190" value="<?= esc($vTitle) ?>" placeholder="Sum it up in a few words"></div>
      <div class="field"><label>Your review</label>
        <textarea name="body" rows="5" maxlength="4000" required placeholder="What did you notice? How do you take it? Would you recommend it?"><?= esc($vBody) ?></textarea></div>
      <button class="btn" type="submit">Submit review</button>
    </form>
    <p class="auth-fine">Your email is used only to verify your purchase and is never published. These statements have not been evaluated by the FDA. Products are not intended to diagnose, treat, cure, or prevent any disease.</p>
<?php endif; ?>
  </div>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
