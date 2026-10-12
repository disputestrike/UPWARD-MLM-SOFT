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
    <section class="mk-banners<?= packs_on_sale() ? '' : ' no-packs' ?>" aria-label="Featured">
      <div class="mk-banner main">
        <div>
          <p class="eyebrow">Feel the Lift</p>
          <h1>Feel the lift, every day.</h1>
          <p>Blood pressure, blood sugar, heart, energy and more: one focused formula for each, with the whole label next to the price<?= money_back_days() > 0 ? ', and your money back within '.(int)money_back_days().' days if it is not right for you' : '' ?>.</p>
          <div class="mk-acts">
            <a class="btn" href="/m/shop.php">Shop the line</a>
            <?php if ($storeActive): ?><a class="btn btn-out" href="/m/quiz.php">Find your match</a><?php endif; ?>
          </div>
        </div>
        <?php if (people_photo('home-hero') !== ''): ?>
        <?= people_photo_html('home-hero', 'A woman in her kitchen in the morning, holding a glass of water', 'mk-hero-photo', 1536, 1024, true) ?>
        <?php elseif (is_file(__DIR__.'/assets/products/lineup.jpg')): ?>
        <div class="mk-lineup"><img src="/m/assets/products/lineup.jpg?v=<?= (int)@filemtime(__DIR__.'/assets/products/lineup.jpg') ?>" alt="The nine Upward supplements: PressBalance, GlucoseMax, CardioFlow, CellifeIQ, UroBalance, PrimeMax, MaxDetox, Thrive and OnFire" width="900" height="1200"></div>
        <?php else: ?>
        <div class="mk-bottles">
          <?php foreach (product_lineup() as $entry): ?><img src="<?= esc(product_label_svg($entry['name'], $entry['color'], product_lineup_count($entry))) ?>" alt="<?= esc($entry['name']) ?>" width="160" height="200"><?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php if (packs_on_sale()): ?><a class="mk-banner side" href="/m/bundles.php">
        <p class="eyebrow">Packs</p>
        <h2>Several formulas in one order.</h2>
        <p>See what each pack holds and its price in your currency.</p>
        <span class="mk-btn-link">Shop packs <span aria-hidden="true">&rsaquo;</span></span>
      </a><?php endif; ?>
    </section>

    <?php $__n = brand_numbers(); $__minDay = 0.0;
      foreach ($cards as $__c) { if (!is_array($__c['row'])) continue; $__sk = facts_sku($__c['row']); if ($__sk === '') continue; $__u = price_unit($__c['row'], price_channel_current()); $__sv = (int)(supplement_facts($__sk)['servings'] ?? 0); if ($__sv > 0 && $__u['local'] > 0) { $__d = $__u['local'] / $__sv; if ($__minDay === 0.0 || $__d < $__minDay) $__minDay = $__d; } }
      $__nums = [];
      if ($__n['partners'] >= 100) $__nums[] = [number_format($__n['partners']).'+', 'Brand Partners who take it'];
      if ($__n['orders'] >= 100) $__nums[] = [number_format($__n['orders']).'+', 'orders'.($__n['since'] > 0 ? ' since '.$__n['since'] : '')];
      $__nums[] = [(string)$__n['formulas'], 'focused formulas'];
      if ($__minDay > 0 && $storeActive) $__nums[] = ['from '.money_in($__minDay, (string)$__shopCountry['currency']), 'a day'];
      elseif (money_back_days() > 0) $__nums[] = [money_back_days().'-day', 'money-back guarantee'];
    ?>
    <section class="mk-nums" aria-label="Upward in numbers">
      <?php foreach ($__nums as [$__big, $__small]): ?><div><b><?= esc($__big) ?></b><span><?= esc($__small) ?></span></div><?php endforeach; ?>
    </section>

    <section class="mk-sec" id="goals" aria-labelledby="goals-h">
      <div class="mk-sec-head"><h2 id="goals-h">What do you want to support?</h2><a href="/m/quiz.php">Not sure? Take the quiz <span aria-hidden="true">&rsaquo;</span></a></div>
      <div class="mk-goalchips">
        <?php foreach (product_lineup() as $entry): ?><a href="/m/shop.php?goal=<?= esc($entry['goal']) ?>" style="--pc:<?= esc($entry['color']) ?>"><i aria-hidden="true"></i><?= esc($GOAL_LABELS[$entry['goal']] ?? $entry['name']) ?></a><?php endforeach; ?>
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
          <a class="pic cover" href="#availability"><img<?= strncmp($image, 'data:', 5) !== 0 ? ' class="ph"' : '' ?> src="<?= esc($image) ?>" alt="<?= esc($productName) ?>" width="800" height="800"><span class="pbadge soon">Coming soon</span></a>
          <div class="pb"><a class="pname" href="#availability"><h3><?= esc($productName.(isset($GOAL_LABELS[$goal]) ? ', '.$GOAL_LABELS[$goal] : '')) ?></h3></a>
            <div class="pmeta">The full label and price appear here when it goes on sale.</div>
            <a class="btn btn-out add" href="#availability">Check availability</a></div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <?php /* four phone-style photos of the products in use: the home strip first, then the product-page "life" photos */
      $__ugc = array_values(array_filter(array_map(static fn($n) => people_photo('ugc-'.$n), [1, 2, 3, 4])));
      foreach (product_lineup() as $__le) { if (count($__ugc) >= 4) break; $__lp = product_lineup_art($__le, 'life'); if ($__lp !== '') $__ugc[] = $__lp; }
      if (count($__ugc) >= 3): ?>
    <section class="mk-sec" aria-labelledby="ugc-h">
      <div class="mk-sec-head"><h2 id="ugc-h">In real routines</h2><a href="/m/reviews.php">What customers say <span aria-hidden="true">&rsaquo;</span></a></div>
      <div class="mk-ugc">
        <?php $__alts = ['A breakfast table with an Upward bottle beside the oatmeal', 'A man taking PressBalance with a glass of water in his kitchen', 'A woman reading the CardioFlow label on her sofa', 'A man at breakfast with GlucoseMax beside his plate']; foreach ($__ugc as $__i => $__u): ?>
        <figure><img src="<?= esc($__u) ?>" alt="<?= esc($__alts[$__i] ?? 'Upward in daily life') ?>" width="720" height="720" loading="lazy"></figure>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php $__buzz = buzz_ingredients(); if ($__buzz): ?>
    <section class="mk-sec mk-buzz" aria-labelledby="buzz-h">
      <div class="mk-buzz-in">
        <div class="mk-buzz-head"><p class="eyebrow">On the label. On the record.</p><h2 id="buzz-h">The ingredients people are asking about, at the dose that is printed.</h2><p>Nattokinase, NMN, glutathione, dihydroberberine: the names you keep hearing are in these bottles, and the amount of each is on the panel. <a href="/m/ingredients.php">See every ingredient</a></p></div>
        <div class="mk-buzz-row">
          <?php foreach (array_slice($__buzz, 0, 8) as $__b): ?>
          <a class="mk-buzz-chip" href="/m/ingredients.php#ing-<?= esc($__b['key']) ?>"><?= ingredient_icon_html($__b['key'], $__b['name'], 44) ?><span><b><?= esc($__b['name']) ?></b><small><?= esc(implode(', ', array_map(static fn($x) => $x['name'], $__b['in']))) ?></small></span></a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <?php @include_once __DIR__.'/inc/offers.php'; $__tiers = (storefront_enabled() && function_exists('routine_tiers')) ? routine_tiers() : []; ?>
    <?php if ($__tiers): ?>
    <section class="mk-sec mk-routine" aria-labelledby="routine-h">
      <div>
        <h2 id="routine-h">Build your routine and save</h2>
        <p>Pick the formulas that fit you. The more you take in one order, the more you save, and it is applied for you in the bag.</p>
        <a class="btn" href="/m/shop.php">Choose your formulas</a>
      </div>
      <ul class="mk-tiers">
        <?php foreach ($__tiers as $__min => $__disc): ?><li><b><?= (int)$__disc ?>%</b><span>off with <?= (int)$__min ?><?= $__min === array_key_last($__tiers) ? ' or more' : '' ?> products</span></li><?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <?php
      $__mbDays = money_back_days();
      $__trust = [];
      if ($__mbDays > 0) $__trust[] = ['M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6zM9 12l2 2 4-4', $__mbDays.'-day money-back guarantee', 'Not right for you? Ask within '.$__mbDays.' days and we refund the product.'];
      if ($__freeShip) $__trust[] = ['M3 6h11v9H3zM14 9h4l3 3v3h-7M7 17.5h.01M17 17.5h.01', 'Free shipping over '.money_in((float)$__freeShip, (string)$__shopCountry['currency']), 'Added to your bag automatically.'];
      else $__trust[] = ['M3 6h11v9H3zM14 9h4l3 3v3h-7M7 17.5h.01M17 17.5h.01', 'Delivered where you live', 'Shown in your own currency before you pay.'];
      if (lab_report_count() > 0) $__trust[] = ['M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-9V3', 'Independent lab reports', 'Published for the batches we release. <a href="/m/quality.php">See them</a>.'];
      else $__trust[] = ['M7 3h10v18H7zM10 8h4M10 12h4M10 16h2', 'The full label up front', 'Ingredients, doses and warnings sit beside the price.'];
      $__trust[] = ['m12 3 2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6-4.5-4.2 6.1-.7z', 'Reviews from real buyers', 'Stars and quotes appear only after a customer leaves them.'];
    ?>
    <section class="mk-sec" aria-label="Why shop with Upward">
      <div class="mk-promise">
        <?php foreach ($__trust as [$__d, $__h, $__t]): ?>
        <div><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= esc($__d) ?>"/></svg><span><b><?= esc($__h) ?></b><small><?= $__t /* fixed text above, one link at most */ ?></small></span></div>
        <?php endforeach; ?>
      </div>
    </section>

    <?php if (count($homeReviews) >= 3): ?>
    <section class="mk-sec" aria-labelledby="rev-h">
      <div class="mk-sec-head"><h2 id="rev-h">What customers say</h2></div>
      <div class="rev3">
        <?php foreach ($homeReviews as $review): $stars=max(1,min(5,(int)round($review['rating']))); ?>
          <article class="rcard"><div class="s"><?= str_repeat('&#9733;',$stars).str_repeat('&#9734;',5-$stars) ?></div><?php if(!empty($review['pname'])):?><div class="pn"><?= esc($review['pname']) ?></div><?php endif; ?><?php if(!empty($review['title'])):?><h4>&ldquo;<?= esc($review['title']) ?>&rdquo;</h4><?php endif; ?><p><?= esc(mb_strimwidth((string)$review['body'],0,180,'&hellip;')) ?></p><div class="by"><b><?= esc($review['name'] ?: 'Verified customer') ?></b><?= !empty($review['verified']) ? 'Verified buyer' : 'Customer' ?></div></article>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="mk-sec" aria-labelledby="story-h">
      <div class="mk-story">
        <?php /* the story photo; until it exists, the line itself when the hero already shows people, else the walk photo */
          $__storyImg = people_photo('story');
          if ($__storyImg === '' && people_photo('home-hero') !== '' && is_file(__DIR__.'/assets/products/lineup.jpg')) $__storyImg = '/m/assets/products/lineup.jpg?v='.(int)@filemtime(__DIR__.'/assets/products/lineup.jpg');
          if ($__storyImg === '') $__storyImg = '/m/assets/challenge-accountability-hero.webp?v='.(int)@filemtime(__DIR__.'/assets/challenge-accountability-hero.webp'); ?>
        <img src="<?= esc($__storyImg) ?>" alt="<?= strpos($__storyImg, 'lineup') !== false ? 'The nine Upward supplements' : 'Friends together after a morning walk' ?>" width="1200" height="800" loading="lazy">
        <div>
          <p class="eyebrow">Our story</p>
          <h2 id="story-h">Made for people who want to feel better, not buy more.</h2>
          <p>Upward is an American wellness company. We make a small line of focused supplements, print the whole label beside the price, and pay the people who share them.</p>
          <div class="mk-acts"><a class="btn" href="/m/story.php">Read our story</a><a class="btn btn-out" href="/m/brand-partners.php">Become a Brand Partner</a></div>
          <small>Want a routine, not a product? The <a href="/m/challenges.php">free 30-day challenge</a> is open to everyone.</small>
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
