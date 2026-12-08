<?php require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/track_php.php';   /* analytics_consent_granted(): the LandingView row needs consent */
/* ---------------------------------------------------------------------------
   l.php — Campaign LANDING-PAGE template
   Renders a single campaign landing page by ?slug= from the m_landing table:
     full-bleed sunrise hero (headline, subhead, hero_image OR a product photo),
     a trust row, ONE primary CTA, a single product/offer focus, a benefit band
     and the FDA disclaimer.
   Captures UTM params into $_SESSION['utm'] and, with cookie consent, logs a 'LandingView' m_event.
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

/* ---- log the LandingView event (props = utm + slug), prepared statement ----
   Only with consent, like every other event (m/track.php): a visitor who has not pressed Accept, or whose browser sends
   the Global Privacy Control signal, is not logged. The campaign tags above stay in the session either way: they are
   the order's own record of where it came from, not tracking. */
if ($l && analytics_consent_granted()) {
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
        <li>Clinically studied ingredients</li>
        <?php if (lab_tested_claim_ok()): ?><li>Third-party lab tested</li><?php endif; ?>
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
    <div class="lp-trust-i"><b>Clinically studied</b><span>ingredients in every formula</span></div>
    <?php if (lab_tested_claim_ok()): ?><div class="lp-trust-i"><b>Third-party</b><span>lab tested</span></div><?php endif; ?>
    <?php if (money_back_days() > 0): ?><div class="lp-trust-i"><b><?= (int)money_back_days() ?>-day</b><span>money-back guarantee</span></div><?php endif; ?>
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
        <?php /* the product's pitch (the first sentence of its copy, as on its own page and in its search snippet); with no
                 copy, the bottle's own promise and outcome line (database/seed/outcomes.php). A weight-loss line always
                 carries its diet-and-exercise wording. */
              $d = product_summary($prod); $__dag = (bool)preg_match('/[*†]$/u', $d); $d = trim((string)preg_replace('/[*†]+$/u', '', $d));
              $__lo = function_exists('product_outcome') ? product_outcome(facts_sku($prod)) : ['promise' => '', 'outcome' => ''];
              $__lout = trim((string)$__lo['outcome']);
              if ($__lout !== '' && stripos($__lout, 'weight') !== false && stripos($__lout, 'diet and exercise') === false) $__lout .= ' as part of a diet and exercise program';
              if ($d !== '') echo esc($d).($__dag ? '<sup>&dagger;</sup>' : '');
              elseif ($__lout !== '') echo esc(trim(trim((string)$__lo['promise']).' '.$__lout)).'.<sup>&dagger;</sup>';
              else echo lab_tested_claim_ok((string)($prod['sku'] ?? '')) ? 'Clinically studied ingredients, third-party lab tested.' : 'Clinically studied ingredients.'; ?>
      </p>
      <div class="cta2"><a class="btn" href="<?= esc($ctaHref) ?>" data-lp-cta><?= esc($ctaText) ?></a></div>
    </div>
  </div>
</div></section>
<?php endif; ?>

<!-- ======================= BENEFIT BAND ======================= -->
<section class="band reveal" style="--la:var(--forest);--lad:var(--forest-d)">
  <div class="wrap">
    <div class="band-head"><p class="eyebrow light">Why Upward</p><h2 class="h2 light">Science you can feel.</h2></div>
    <div class="cols3">
      <div class="band-card"><h3>Clinically studied ingredients</h3><p>Every formula is built on ingredients tested in published human trials.</p></div>
      <div class="band-card"><h3>Built for your goal</h3><p>A focused formula for the goal you care about, from healthy circulation to cellular energy.<sup>&dagger;</sup></p></div>
      <?php if (money_back_days() > 0): ?><div class="band-card"><h3><?= (int)money_back_days() ?>-day money-back guarantee</h3><p>Not right for you? Our money-back guarantee has you covered for <?= (int)money_back_days() ?> days.</p></div>
      <?php elseif (lab_tested_claim_ok()): ?><div class="band-card"><h3>Third-party lab tested</h3><p>Every Upward bottle is tested by an independent laboratory.</p></div><?php endif; ?>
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
<p class="disc">*These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.</p>

<script>
/* Fire a browser-side LandingView so GA4 / Meta Pixel see the campaign too. */
(function(){ if(window.upwTrack) window.upwTrack('LandingView', <?= json_encode(array_merge(['slug'=>$slug], $utm), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
  document.querySelectorAll('[data-lp-cta]').forEach(function(a){
    a.addEventListener('click',function(){ if(window.upwTrack) window.upwTrack('LandingCTA', {slug:<?= json_encode($slug) ?>}); });
  });
})();
</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
