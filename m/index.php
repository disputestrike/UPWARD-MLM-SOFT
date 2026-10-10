<?php
$ACTIVE = 'home';
$PTITLE = 'Supplements for Everyday Wellness';
$PDESC = 'Upward makes nine focused supplements: PressBalance, GlucoseMax, CardioFlow, CellifeIQ, UroBalance, PrimeMax, MaxDetox, Thrive and OnFire. One job each, one standard in every country.';
require_once __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/reviews.php';

/* The grid: the launch line in order, then any other published product (see storefront_cards). */
$storeActive = storefront_enabled();
$liveProducts = products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by product_id desc ");
$cards = storefront_cards($liveProducts);
$homeReviews = function_exists('recent_reviews') ? recent_reviews(3) : [];
$challengeJoin = challenge_enrollment_enabled()
  ? (logged_in() ? '/m/challenge-enroll.php?challenge=reset-transformation-30' : '/m/challenge-access.php?next='.urlencode('/m/challenge-enroll.php?challenge=reset-transformation-30'))
  : '/m/challenges.php';
$anyComingSoon = false;
?>

<main class="mk-home">
  <div class="wrap">
    <section class="mk-banners" aria-label="Featured">
      <div class="mk-banner main">
        <div>
          <p class="eyebrow">Feel the Lift</p>
          <h1>Nine supplements. One job each.</h1>
          <p>Blood pressure, blood sugar, heart, cells, urinary, male vitality, cleansing, daily nutrition and energy. Pick the one that matters to you, so choosing takes a sentence.</p>
          <div class="mk-acts">
            <a class="btn" href="/m/shop.php">Shop all products</a>
            <?php if ($storeActive): ?><a class="btn btn-out" href="/m/quiz.php">Find your match</a><?php endif; ?>
          </div>
        </div>
        <?php if (is_file(__DIR__.'/assets/products/lineup.jpg')): ?>
        <div class="mk-lineup"><img src="/m/assets/products/lineup.jpg?v=<?= (int)@filemtime(__DIR__.'/assets/products/lineup.jpg') ?>" alt="The nine Upward supplements: PressBalance, GlucoseMax, CardioFlow, CellifeIQ, UroBalance, PrimeMax, MaxDetox, Thrive and OnFire" width="900" height="1200"></div>
        <?php else: ?>
        <div class="mk-bottles">
          <?php foreach (product_lineup() as $entry): ?><img src="<?= esc(product_label_svg($entry['name'], $entry['color'], product_lineup_count($entry))) ?>" alt="<?= esc($entry['name']) ?>" width="160" height="200"><?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <a class="mk-banner side" href="/m/bundles.php">
        <p class="eyebrow">Packs</p>
        <h2>Several formulas in one order.</h2>
        <p>See what each pack holds and its price in your currency.</p>
        <span class="mk-btn-link">Shop packs <span aria-hidden="true">&rsaquo;</span></span>
      </a>
    </section>

    <section class="mk-sec" id="goals" aria-labelledby="goals-h">
      <div class="mk-sec-head"><h2 id="goals-h">Shop by goal</h2><a href="/m/shop.php">See all products <span aria-hidden="true">&rsaquo;</span></a></div>
      <div class="mk-goals">
        <?php foreach (product_lineup() as $entry): ?>
        <a class="mk-goal" href="/m/shop.php?goal=<?= esc($entry['goal']) ?>" style="--pc:<?= esc($entry['color']) ?>;--pct:<?= esc(ptint_hex($entry['color'], 0.13)) ?>">
          <?php $__art = product_lineup_art($entry); ?><span class="c"><img<?= $__art !== '' ? ' class="ph"' : '' ?> src="<?= esc($__art !== '' ? $__art : product_label_svg($entry['name'], $entry['color'])) ?>" alt=""></span>
          <b><?= esc($GOAL_LABELS[$entry['goal']] ?? $entry['name']) ?></b>
        </a>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="mk-sec" id="bestsellers" aria-labelledby="line-h">
      <div class="mk-sec-head"><h2 id="line-h">The Upward line</h2><a href="/m/shop.php">Shop all <span aria-hidden="true">&rsaquo;</span></a></div>
      <div class="mk-grid">
        <?php foreach ($cards as $card):
          $entry = $card['entry'];
          $liveProduct = $card['row'];
          $available = $storeActive && is_array($liveProduct);
          if ($available) { pcard($liveProduct); continue; }
          $anyComingSoon = true;
          $productName = $liveProduct ? (string)$liveProduct['product_name'] : (string)$entry['name'];
          $goal = $liveProduct ? product_goal($liveProduct) : $entry['goal'];
          $image = $liveProduct ? pphoto($liveProduct) : (product_lineup_art($entry) ?: product_label_svg($entry['name'], $entry['color'], product_lineup_count($entry)));
        ?>
        <div class="pcard is-soon">
          <a class="pic cover" href="#availability"><img<?= strncmp($image, 'data:', 5) !== 0 ? ' class="ph"' : '' ?> src="<?= esc($image) ?>" alt="<?= esc($productName) ?>"><span class="pbadge soon">Coming soon</span></a>
          <div class="pb"><a class="pname" href="#availability"><h3><?= esc($productName.(isset($GOAL_LABELS[$goal]) ? ', '.$GOAL_LABELS[$goal] : '')) ?></h3></a>
            <div class="pmeta">The full label and price appear here when it goes on sale.</div>
            <a class="btn btn-out add" href="#availability">Check availability</a></div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="mk-sec" aria-label="The Upward standard">
      <div class="mk-promise">
        <div><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.7 2.5 15.3 0 18M12 3c-2.5 2.7-2.5 15.3 0 18"/></svg><span><b>One standard, every country</b><small>The same formulas wherever you buy them.</small></span></div>
        <div><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h10v18H7z"/><path d="M10 8h4M10 12h4M10 16h2"/></svg><span><b>Label beside the price</b><small>Directions, ingredients and warnings sit next to Add to bag.</small></span></div>
        <div><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><span><b>Checked checkout</b><small>Stock and payment are confirmed before an order goes through.</small></span></div>
        <div><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6-4.5-4.2 6.1-.7z"/></svg><span><b>Only real reviews</b><small>Stars and reviews appear only when real customers leave them.</small></span></div>
      </div>
    </section>

    <?php if (count($homeReviews) >= 3): ?>
    <section class="mk-sec" aria-labelledby="rev-h">
      <div class="mk-sec-head"><h2 id="rev-h">What customers say</h2></div>
      <div class="rev3">
        <?php foreach ($homeReviews as $review): $stars=max(1,min(5,(int)round($review['rating']))); ?>
          <article class="rcard"><div class="s"><?= str_repeat('&#9733;',$stars).str_repeat('&#9734;',5-$stars) ?></div><?php if(!empty($review['pname'])):?><div class="pn"><?= esc($review['pname']) ?></div><?php endif; ?><?php if(!empty($review['title'])):?><h4>&ldquo;<?= esc($review['title']) ?>&rdquo;</h4><?php endif; ?><p><?= esc(mb_strimwidth((string)$review['body'],0,180,'&hellip;')) ?></p><div class="by"><b><?= esc($review['name'] ?: 'Verified customer') ?></b>Verified buyer</div></article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="mk-sec" aria-labelledby="prog-h">
      <div class="mk-program">
        <img src="/m/assets/challenge-accountability-hero.webp" alt="Friends using Upward accountability tools after a walk">
        <div>
          <p class="eyebrow">More than products</p>
          <h2 id="prog-h">The free challenge adds accountability.</h2>
          <p>The Upward 30-Day Weight &amp; Habit Reset is one optional program inside the larger supplement brand. Members and non-members can track meals, movement, routines, gratitude, and private progress without purchasing a product.</p>
          <div class="mk-acts">
            <a class="btn" href="/m/challenge-preview.php">See the challenge</a>
            <a class="btn btn-out" href="<?= esc($challengeJoin) ?>">Join free</a>
          </div>
        </div>
      </div>
    </section>

    <section class="mk-sec" id="availability" aria-label="Availability">
      <?php if (!$storeActive): ?>
      <div class="mk-notice"><div><h2>See the brand now. Ordering opens after verification.</h2><p>Public ordering stays closed until Upward records the final product, pricing, fulfillment and payment approvals.</p></div><a class="btn btn-out" href="/m/challenge-preview.php">Explore the free program</a></div>
      <?php elseif ($anyComingSoon): ?>
      <div class="mk-notice"><div><h2>Coming soon</h2><p>Formulas marked Coming soon are not on sale yet. Their label and price appear here when they are.</p></div><a class="btn btn-out" href="/m/shop.php">Shop what is available</a></div>
      <?php endif; ?>
    </section>

    <p class="mk-fine">*These statements have not been evaluated by the Food and Drug Administration. Products are not intended to diagnose, treat, cure, or prevent any disease. Always review the current product label and consult an appropriate professional when needed.</p>
  </div>
</main>

<?php require_once __DIR__.'/inc/footer.php'; ?>
