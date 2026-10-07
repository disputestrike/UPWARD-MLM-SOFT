<?php
$ACTIVE = 'home';
$PTITLE = 'Supplements for Everyday Wellness';
$PDESC = 'Upward makes six focused supplements: PressBalance, GlucoseMax, CardioFlow, CellifeIQ, UroBalance and PrimeMax. One outcome each, one standard in every country.';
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
?>

<main class="v3-home">
  <section class="v3-hero">
    <div class="wrap v3-hero-grid">
      <div class="v3-hero-copy">
        <div class="v3-kicker">Feel the lift</div>
        <h1>Six formulas.<br><em>One outcome</em><br>each.</h1>
        <p>PressBalance, GlucoseMax, CardioFlow, CellifeIQ, UroBalance and PrimeMax. Each one does one job, so choosing takes a sentence.</p>
        <div class="v3-actions">
          <a class="btn v3-btn-primary" href="#bestsellers">Shop the line <span aria-hidden="true">&rarr;</span></a>
          <a class="btn v3-btn-secondary" href="#goals">Shop by goal</a>
        </div>
        <div class="v3-hero-categories" aria-label="Product goals">
          <?php foreach ($GOAL_LABELS as $label): ?><span><?= esc($label) ?></span><?php endforeach; ?>
        </div>
      </div>
      <div class="v3-hero-product">
        <div class="v3-hero-orbit" aria-hidden="true"></div>
        <div style="position:relative;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;max-width:466px">
          <?php foreach (product_lineup() as $entry): ?><img src="<?= esc(product_label_svg($entry['name'], $entry['color'], '60 capsules')) ?>" alt="<?= esc($entry['name']) ?>" width="150" height="188" loading="eager" style="width:100%;height:auto;border-radius:12px"><?php endforeach; ?>
        </div>
        <div class="v3-product-note v3-product-note-top"><b>One standard</b><small>Every country</small></div>
        <div class="v3-product-note v3-product-note-bottom"><b>One outcome each</b><small>Six products, no overlap</small></div>
      </div>
    </div>
    <div class="wrap v3-fast-paths" aria-label="Fast shopping paths">
      <a href="#bestsellers"><span>01</span><b>See the line</b><small>All six products first</small></a>
      <a href="#goals"><span>02</span><b>Choose a goal</b><small>Filter the line instantly</small></a>
      <?php if ($storeActive): ?>
      <a href="/m/quiz.php"><span>03</span><b>Take the quiz</b><small>Four questions, one match</small></a>
      <?php else: ?>
      <a href="#availability"><span>03</span><b>Check availability</b><small>When ordering opens</small></a>
      <?php endif; ?>
      <a href="/m/challenge-preview.php"><span>04</span><b>Add accountability</b><small>The free challenge is optional</small></a>
    </div>
  </section>

  <section class="v3-bestsellers" id="bestsellers">
    <div class="wrap">
      <div class="v3-section-head">
        <div><p class="v3-kicker">Start with the products</p><h2>The Upward line.</h2></div>
        <div class="v3-head-side"><p>Use the goal filters to narrow the line. When a product passes the live catalog and checkout gates, its action becomes a direct one-click add to bag.</p><a href="/m/shop.php">View full shop &rarr;</a></div>
      </div>

      <div class="v3-filter-row" id="goals" role="group" aria-label="Filter products by wellness goal">
        <button class="on" type="button" data-product-filter="all" aria-pressed="true">All products</button>
        <?php foreach ($GOAL_LABELS as $goalKey => $goalLabel): ?>
        <button type="button" data-product-filter="<?= esc($goalKey) ?>" aria-pressed="false"><?= esc($goalLabel) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="v3-product-grid" data-product-grid>
        <?php foreach ($cards as $cardIndex => $card):
          $entry = $card['entry'];
          $liveProduct = $card['row'];
          $productId = $liveProduct ? (int)$liveProduct['product_id'] : 0;
          $available = $storeActive && is_array($liveProduct);
          $productName = $liveProduct ? (string)$liveProduct['product_name'] : (string)$entry['name'];
          $detailsHref = $available ? '/m/product.php?id='.$productId : '#availability';
          $goal = $liveProduct ? product_goal($liveProduct) : $entry['goal'];
          $summary = $liveProduct ? product_summary($liveProduct) : 'Coming soon. The full label and details appear here when it goes on sale.';
          $image = $liveProduct ? pphoto($liveProduct) : product_label_svg($entry['name'], $entry['color'], '60 capsules');
        ?>
        <article class="v3-product-card" data-product-card data-goals="<?= esc(trim('all '.$goal)) ?>">
          <a class="v3-product-image" href="<?= esc($detailsHref) ?>" aria-label="View <?= esc($productName) ?>">
            <img src="<?= esc($image) ?>" alt="<?= esc($productName) ?>" loading="<?= $cardIndex<3?'eager':'lazy' ?>">
            <span><?= esc($GOAL_LABELS[$goal] ?? 'Upward') ?></span>
          </a>
          <div class="v3-product-body">
            <div class="v3-product-meta">
              <span><?= $available ? 'Available now' : 'Coming soon' ?></span>
              <?php if ($available): ?><strong><?= esc(pricing_display_price($liveProduct)) ?></strong><?php endif; ?>
            </div>
            <h3><a href="<?= esc($detailsHref) ?>"><?= esc($productName) ?></a></h3>
            <p><?= esc($summary) ?></p>
            <div class="v3-product-actions">
              <?php if ($available): ?>
                <a class="v3-quick-add" href="/m/add.php?id=<?= $productId ?>">Add to bag <span aria-hidden="true">&rarr;</span></a>
                <a class="v3-details-link" href="/m/product.php?id=<?= $productId ?>">Details</a>
              <?php else: ?>
                <a class="v3-details-link" href="#availability">Check availability <span aria-hidden="true">&darr;</span></a>
              <?php endif; ?>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <p class="v3-filter-empty" data-filter-empty hidden>No products match this filter yet. Choose another goal or view all products.</p>
    </div>
  </section>

  <section class="v3-editorial">
    <div class="wrap v3-editorial-grid">
      <div class="v3-editorial-image">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <?php foreach (array_slice(product_lineup(), 0, 2) as $entry): ?><img src="<?= esc(product_label_svg($entry['name'], $entry['color'], '60 capsules')) ?>" alt="<?= esc($entry['name']) ?>" loading="lazy" style="width:100%;height:auto;border-radius:12px"><?php endforeach; ?>
        </div>
        <span>Always read the current label before you buy.</span>
      </div>
      <div class="v3-editorial-copy">
        <p class="v3-kicker">One product, one promise</p>
        <h2>A short line you can explain in a sentence.</h2>
        <p>No two Upward products compete for the same job. Pick the outcome that matters to you, read that product's label, and add it to your bag.</p>
        <div class="v3-editorial-steps">
          <span><b>01</b><i>Choose a wellness goal</i></span>
          <span><b>02</b><i>Read the label</i></span>
          <span><b>03</b><i>Check availability</i></span>
          <span><b>04</b><i>Add directly to your bag</i></span>
        </div>
        <a class="btn v3-btn-light" href="#bestsellers">See the line</a>
      </div>
    </div>
  </section>

  <section class="v3-standard">
    <div class="wrap">
      <div class="v3-section-head compact">
        <div><p class="v3-kicker">The Upward standard</p><h2>Product confidence comes from clarity.</h2></div>
        <p>Every live product must clear separate catalog, pricing, inventory, claims, fulfillment, and checkout requirements before the site presents it as purchasable.</p>
      </div>
      <div class="v3-standard-grid">
        <article><span>01</span><h3>Goal-led discovery</h3><p>Products are organized around the customer’s starting point instead of internal product codes or compensation language.</p></article>
        <article><span>02</span><h3>Label-first details</h3><p>Directions, ingredients, warnings, availability, and limitations belong close to the buying decision.</p></article>
        <article><span>03</span><h3>Fast, controlled checkout</h3><p>Direct add-to-bag actions reduce clicks while verified payment and inventory controls remain intact.</p></article>
        <article><span>04</span><h3>No invented proof</h3><p>Reviews, awards, claims, savings, and customer counts appear only when Upward has evidence for them.</p></article>
      </div>
    </div>
  </section>

  <?php if (count($homeReviews) >= 3): ?>
  <section class="v3-reviews">
    <div class="wrap">
      <div class="v3-section-head compact"><div><p class="v3-kicker">Verified product reviews</p><h2>Real feedback, when available.</h2></div><p>Only approved review records are shown—never fabricated counters or imported competitor proof.</p></div>
      <div class="rev3">
        <?php foreach ($homeReviews as $review): $stars=max(1,min(5,(int)round($review['rating']))); ?>
          <article class="rcard"><div class="s"><?= str_repeat('&#9733;',$stars).str_repeat('&#9734;',5-$stars) ?></div><?php if(!empty($review['pname'])):?><div class="pn"><?= esc($review['pname']) ?></div><?php endif; ?><?php if(!empty($review['title'])):?><h4>&ldquo;<?= esc($review['title']) ?>&rdquo;</h4><?php endif; ?><p><?= esc(mb_strimwidth((string)$review['body'],0,180,'&hellip;')) ?></p><div class="by"><b><?= esc($review['name'] ?: 'Verified customer') ?></b>Verified buyer</div></article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="v3-challenge">
    <div class="wrap v3-challenge-grid">
      <div class="v3-challenge-copy">
        <p class="v3-kicker">More than products</p>
        <h2>The free challenge adds accountability.</h2>
        <p>The Upward 30-Day Weight &amp; Habit Reset is one optional program inside the larger supplement brand. Members and non-members can track meals, movement, routines, gratitude, and private progress without purchasing a product.</p>
        <div class="v3-actions">
          <a class="btn v3-btn-primary" href="/m/challenge-preview.php">See every challenge screen</a>
          <a class="btn v3-btn-secondary" href="<?= esc($challengeJoin) ?>">Join free</a>
        </div>
      </div>
      <div class="v3-challenge-visual">
        <img src="/m/assets/challenge-accountability-hero.webp" alt="Friends using Upward accountability tools after a walk" loading="lazy">
        <div class="v3-challenge-ui"><span>Day 6 of 30</span><b>Meals &middot; movement &middot; reflection</b><i>72%</i></div>
      </div>
    </div>
  </section>

  <section class="v3-availability" id="availability">
    <div class="wrap v3-availability-inner">
      <?php if ($storeActive): ?>
        <div><p class="v3-kicker">Ready when you are</p><h2>Choose a routine and add it directly to your bag.</h2><p>Purchasable products have passed the active catalog checks. Review the current product page before checkout.</p></div>
        <a class="btn v3-btn-light" href="/m/shop.php">Shop all available products</a>
      <?php else: ?>
        <div><p class="v3-kicker">Catalog preview</p><h2>See the brand now. Purchase only after verification.</h2><p>The product experience is ready, but public ordering remains unavailable until Upward records the final product, pricing, fulfillment, and payment approvals.</p></div>
        <a class="btn v3-btn-light" href="/m/challenge-preview.php">Explore the free program</a>
      <?php endif; ?>
    </div>
  </section>

  <section class="v3-disclosure"><div class="wrap">*These statements have not been evaluated by the Food and Drug Administration. Products are not intended to diagnose, treat, cure, or prevent any disease. Always review the current product label and consult an appropriate professional when needed.</div></section>
</main>

<script>
(function(){
  var buttons=[].slice.call(document.querySelectorAll('[data-product-filter]'));
  var cards=[].slice.call(document.querySelectorAll('[data-product-card]'));
  var empty=document.querySelector('[data-filter-empty]');
  buttons.forEach(function(button){
    button.addEventListener('click',function(){
      var goal=button.getAttribute('data-product-filter')||'all';
      var visible=0;
      buttons.forEach(function(item){var on=item===button;item.classList.toggle('on',on);item.setAttribute('aria-pressed',on?'true':'false');});
      cards.forEach(function(card){var match=goal==='all'||(' '+card.getAttribute('data-goals')+' ').indexOf(' '+goal+' ')!==-1;card.hidden=!match;if(match)visible++;});
      if(empty)empty.hidden=visible!==0;
    });
  });
})();
</script>

<?php require_once __DIR__.'/inc/footer.php'; ?>
