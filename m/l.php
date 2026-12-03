<?php require_once __DIR__.'/inc/auth.php';
/* ---------------------------------------------------------------------------
   l.php — Campaign LANDING-PAGE template
   Renders a single campaign landing page by ?slug= from the m_landing table:
     full-bleed sunrise hero (headline, subhead, hero_image OR a product photo),
     a trust row, ONE primary CTA, a single product/offer focus, a benefit band
     and the FDA disclaimer.
   Captures UTM params into $_SESSION['utm'] and logs a 'LandingView' m_event.
   Missing / unknown / unpublished slug  ->  redirect to /m/.
   Mobile-first; reuses the existing .line-hero / .band sunrise styling.
--------------------------------------------------------------------------- */

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') { header('Location: /m/'); exit; }

/* ---- fetch the campaign (published only) via a prepared statement ---- */
$LP = null;
if ($l = db()) {
  $st = mysqli_prepare($l, "select * from m_landing where slug=? and status='published' limit 1");
  if ($st) {
    mysqli_stmt_bind_param($st, 's', $slug);
    mysqli_stmt_execute($st);
    $LP = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
  }
}
if (!$LP) { header('Location: /m/'); exit; }

/* ---- capture UTM params into the session (persist across the visit) ---- */
$utm = [];
foreach (['utm_source','utm_medium','utm_campaign','utm_content','utm_term'] as $k) {
  /* campaign tags are plain words: the same cleaning the site uses for its own attribution (lib.php), so no markup is
     kept, logged or printed (security review 2026-12-03) */
  $v = trim((string)preg_replace('~[^\w .,\-/+|@:]~u', '', (string)($_GET[$k] ?? '')));
  if ($v !== '') $utm[$k] = mb_substr($v, 0, 120);
}
if ($utm) {
  $_SESSION['utm'] = array_merge($_SESSION['utm'] ?? [], $utm);
} else {
  $utm = $_SESSION['utm'] ?? [];
}

/* ---- resolve the focus product (for the hero photo + CTA target) ---- */
$pid  = (int)($LP['product_id'] ?? 0);
$prod = $pid > 0 ? product($pid) : null;

/* ---- ONE primary CTA: product page if a product is bound, else checkout ---- */
$ctaText = trim((string)($LP['cta'] ?? '')) ?: 'Shop now';
$ctaHref = $prod ? ('/m/product.php?id='.(int)$prod['product_id']) : '/m/checkout.php';

/* ---- hero visual: explicit hero_image wins, otherwise the product photo ---- */
$heroImg = trim((string)($LP['hero_image'] ?? ''));
if ($heroImg === '' && $prod) $heroImg = pphoto($prod);

/* ---- log the LandingView event (props = utm + slug), prepared statement ---- */
if ($l) {
  $props = json_encode(array_merge(['slug' => $slug], $utm), JSON_UNESCAPED_SLASHES);
  $eid   = bin2hex(random_bytes(8));
  $em    = ($cu = current_user()) ? (string)($cu['email'] ?? '') : '';
  $ev    = 'LandingView';
  if ($st = mysqli_prepare($l,
        "insert into m_events (name,event_id,email,product_id,props_json,source) values (?,?,?,?,?,'web')")) {
    mysqli_stmt_bind_param($st, 'sssis', $ev, $eid, $em, $pid, $props);
    @mysqli_stmt_execute($st);
  }
}

$PTITLE = trim((string)($LP['title'] ?? '')) ?: 'Upward';
$ACTIVE = '';
require_once __DIR__.'/inc/header.php';
?>
<!-- ======================= HERO (full-bleed sunrise) ======================= -->
<section class="line-hero" style="--la:var(--forest);--lad:var(--forest-d);--lt:var(--t-clay)">
  <div class="wrap line-hero-in">
    <div class="lh-copy">
      <p class="eyebrow light">Upward &middot; Feel the lift</p>
      <h1><?= esc($LP['headline'] ?: 'Feel the lift.') ?></h1>
      <?php if (trim((string)($LP['subhead'] ?? '')) !== ''): ?>
        <p class="lead"><?= esc($LP['subhead']) ?></p>
      <?php endif; ?>
      <div class="cta2">
        <a class="btn" href="<?= esc($ctaHref) ?>" data-lp-cta><?= esc($ctaText) ?></a>
      </div>
      <ul class="lh-icons">
        <li>Full label on every product page</li>
        <li>One standard in every country</li>
        <?php if (money_back_days() > 0): ?><li><?= (int)money_back_days() ?>-day money-back</li><?php endif; ?>
      </ul>
    </div>
    <div class="lh-art">
      <?php if ($heroImg !== ''): ?>
        <div class="lh-frame"><img src="<?= esc($heroImg) ?>" alt="<?= esc($LP['headline'] ?: $PTITLE) ?>" loading="eager"></div>
      <?php else: ?>
        <div class="lh-soon-badge"><span><?= esc($PTITLE) ?></span><small>Upward</small></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ======================= TRUST ROW ======================= -->
<section class="lp-trust"><div class="wrap">
  <div class="lp-trustrow">
    <div class="lp-trust-i"><b>Clear</b><span>plain-language information</span></div>
    <div class="lp-trust-i"><b>Current</b><span>price and availability</span></div>
    <div class="lp-trust-i"><b>Reviewed</b><span>approved product language only</span></div>
    <div class="lp-trust-i"><b>Direct</b><span>customer support</span></div>
  </div>
</div></section>

<?php if ($prod): ?>
<!-- ======================= SINGLE PRODUCT / OFFER FOCUS ======================= -->
<section class="lp-offer"><div class="wrap">
  <div class="lp-offer-grid">
    <div class="lp-offer-art cover">
      <img src="<?= esc(pphoto($prod)) ?>" alt="<?= esc($prod['product_name']) ?>" loading="lazy">
    </div>
    <div class="lp-offer-copy">
      <p class="eyebrow">The one to start with</p>
      <h2 class="h2"><?= esc($prod['product_name']) ?></h2>
      <div class="price"><?php $__lu = price_unit($prod, price_channel_current()); echo esc(money_in($__lu['local'], $__lu['currency'])); ?></div>
      <p class="lp-offer-desc">
        <?php $d = trim(strip_tags($prod['description'] ?? ''));
              echo $d !== '' ? esc(mb_substr($d, 0, 240)) : 'Review the current product label, price, availability, and warnings before choosing this item.'; ?>
      </p>
      <div class="cta2"><a class="btn" href="<?= esc($ctaHref) ?>" data-lp-cta><?= esc($ctaText) ?></a></div>
    </div>
  </div>
</div></section>
<?php endif; ?>

<!-- ======================= BENEFIT BAND ======================= -->
<section class="band reveal" style="--la:var(--forest);--lad:var(--forest-d)">
  <div class="wrap">
    <div class="band-head"><p class="eyebrow light">Why Upward</p><h2 class="h2 light">Clarity before claims.</h2></div>
    <div class="cols3">
      <div class="band-card"><h3>Read the label</h3><p>Use the current serving information, ingredients, warnings, and directions.</p></div>
      <div class="band-card"><h3>Check the evidence</h3><p>Rely only on quality and product claims approved for the exact item and batch.</p></div>
      <div class="band-card"><h3>Ask when unsure</h3><p>Talk with a qualified health professional when you have questions about suitability.</p></div>
    </div>
  </div>
</section>

<!-- ======================= CLOSING CTA ======================= -->
<section class="lp-final"><div class="wrap">
  <p class="eyebrow">Ready when you are</p>
  <h2 class="h2"><?= esc($LP['headline'] ?: 'Feel the lift.') ?></h2>
  <div class="cta2" style="justify-content:center;margin-top:1.2rem"><a class="btn" href="<?= esc($ctaHref) ?>" data-lp-cta><?= esc($ctaText) ?></a></div>
</div></section>

<!-- ======================= FDA DISCLAIMER ======================= -->
<p class="disc">*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease. Results may vary.</p>

<script>
/* Fire a browser-side LandingView so GA4 / Meta Pixel see the campaign too. */
(function(){ if(window.upwTrack) window.upwTrack('LandingView', <?= json_encode(array_merge(['slug'=>$slug], $utm), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
  document.querySelectorAll('[data-lp-cta]').forEach(function(a){
    a.addEventListener('click',function(){ if(window.upwTrack) window.upwTrack('LandingCTA', {slug:<?= json_encode($slug) ?>}); });
  });
})();
</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
