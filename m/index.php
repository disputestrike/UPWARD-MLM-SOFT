<?php
$ACTIVE = 'home';
$PTITLE = 'Supplements for Everyday Wellness';
$PDESC = 'Explore Upward supplements, targeted bundles, capsules, gummies, and goal-based routines for everyday wellness. The free challenge is available as an optional support program.';
require __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/reviews.php';

$merchandise = merchandising_catalog();
$merchandiseIds = array_map(function($item){ return (int)$item['id']; }, $merchandise);
$catalogRows = products(" where product_id in (".implode(',', $merchandiseIds).") order by field(product_id,".implode(',', $merchandiseIds).") ");
$catalogById = [];
foreach ($catalogRows as $catalogRow) $catalogById[(int)$catalogRow['product_id']] = $catalogRow;
$storeActive = storefront_enabled();
$homeReviews = function_exists('recent_reviews') ? recent_reviews(3) : [];
$challengeJoin = challenge_enrollment_enabled()
  ? (logged_in() ? '/m/challenge-enroll.php?challenge=reset-transformation-30' : '/m/challenge-access.php?next='.urlencode('/m/challenge-enroll.php?challenge=reset-transformation-30'))
  : '/m/challenges.php';
?>

<main class="v3-home">
  <section class="v3-hero">
    <div class="wrap v3-hero-grid">
      <div class="v3-hero-copy">
        <div class="v3-kicker">The Upward supplement collection</div>
        <h1>Daily wellness,<br><em>made easier</em><br>to choose.</h1>
        <p>Explore capsules, gummies, hydration support, and targeted bundles across energy, digestion, daily foundations, joints, focus, and weight-management routines.</p>
        <div class="v3-actions">
          <a class="btn v3-btn-primary" href="#bestsellers">Shop the lineup <span aria-hidden="true">&rarr;</span></a>
          <a class="btn v3-btn-secondary" href="#goals">Shop by goal</a>
        </div>
        <div class="v3-hero-categories" aria-label="Product formats">
          <span>Capsules</span><span>Gummies</span><span>Powders</span><span>Bundles</span>
        </div>
      </div>
      <div class="v3-hero-product">
        <div class="v3-hero-orbit" aria-hidden="true"></div>
        <img src="/m/assets/catalog/master-bundle.png" alt="A selection of Upward supplement bottles" width="466" height="748" loading="eager">
        <div class="v3-product-note v3-product-note-top"><b>One brand</b><small>Multiple wellness goals</small></div>
        <div class="v3-product-note v3-product-note-bottom"><b>Clearer routines</b><small>Products, bundles, and guidance</small></div>
      </div>
    </div>
    <div class="wrap v3-fast-paths" aria-label="Fast shopping paths">
      <a href="#bestsellers"><span>01</span><b>Shop bestsellers</b><small>See the product range first</small></a>
      <a href="#goals"><span>02</span><b>Choose a goal</b><small>Filter the lineup instantly</small></a>
      <a href="#formats"><span>03</span><b>Browse formats</b><small>Capsules, gummies, and bundles</small></a>
      <a href="/m/challenge-preview.php"><span>04</span><b>Add accountability</b><small>The free challenge is optional</small></a>
    </div>
  </section>

  <section class="v3-bestsellers" id="bestsellers">
    <div class="wrap">
      <div class="v3-section-head">
        <div><p class="v3-kicker">Start with the products</p><h2>Explore Upward routines.</h2></div>
        <div class="v3-head-side"><p>Use the goal filters to narrow the range. When a product passes the live catalog and checkout gates, its action becomes a direct one-click add to bag.</p><a href="/m/shop.php">View full shop &rarr;</a></div>
      </div>

      <div class="v3-filter-row" id="goals" role="group" aria-label="Filter products by wellness goal">
        <button class="on" type="button" data-product-filter="all" aria-pressed="true">All routines</button>
        <button type="button" data-product-filter="foundations" aria-pressed="false">Daily foundations</button>
        <button type="button" data-product-filter="energy" aria-pressed="false">Energy &amp; hydration</button>
        <button type="button" data-product-filter="focus" aria-pressed="false">Focus</button>
        <button type="button" data-product-filter="joints" aria-pressed="false">Joints &amp; mobility</button>
        <button type="button" data-product-filter="weight" aria-pressed="false">Weight &amp; habits</button>
      </div>

      <div class="v3-product-grid" data-product-grid>
        <?php foreach ($merchandise as $item):
          $productId = (int)$item['id'];
          $liveProduct = $catalogById[$productId] ?? null;
          $available = $storeActive && is_array($liveProduct);
          $productName = $available ? (string)$liveProduct['product_name'] : (string)$item['name'];
          $detailsHref = $available ? '/m/product.php?id='.$productId : '#availability';
          $goalData = implode(' ', $item['goals']);
        ?>
        <article class="v3-product-card" data-product-card data-goals="<?= esc($goalData) ?>">
          <a class="v3-product-image" href="<?= esc($detailsHref) ?>" aria-label="View <?= esc($productName) ?>">
            <img src="<?= esc($item['image']) ?>" alt="<?= esc($productName) ?>" loading="<?= $productId===13?'eager':'lazy' ?>">
            <span><?= esc($item['eyebrow']) ?></span>
          </a>
          <div class="v3-product-body">
            <div class="v3-product-meta">
              <span><?= $available ? 'Available now' : 'Product preview' ?></span>
              <?php if ($available): ?><strong><?= money($liveProduct['price']) ?></strong><?php endif; ?>
            </div>
            <h3><a href="<?= esc($detailsHref) ?>"><?= esc($productName) ?></a></h3>
            <p><?= esc($item['summary']) ?></p>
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
      <p class="v3-filter-empty" data-filter-empty hidden>No routines match this filter yet. Choose another goal or view all routines.</p>
    </div>
  </section>

  <section class="v3-collections" id="formats">
    <div class="wrap">
      <div class="v3-section-head compact">
        <div><p class="v3-kicker">Shop your way</p><h2>Formats for different routines.</h2></div>
        <p>Start with the format you prefer, then review current labels, directions, warnings, price, and availability before adding anything to your bag.</p>
      </div>
      <div class="v3-collection-grid">
        <a class="v3-collection-card light" href="#bestsellers">
          <div><span>Daily format</span><h3>Capsules</h3><p>Familiar, measured formats across several Upward categories.</p><b>Explore capsule routines &rarr;</b></div>
          <img src="/m/assets/thrive.jpg" alt="Upward capsule product presentation" loading="lazy">
        </a>
        <a class="v3-collection-card orange" href="#bestsellers">
          <div><span>Approachable format</span><h3>Gummies</h3><p>A visual, easy-to-recognize format for selected everyday routines.</p><b>Explore gummy formats &rarr;</b></div>
          <img src="/m/assets/acv.jpg" alt="Upward gummy product presentation" loading="lazy">
        </a>
        <a class="v3-collection-card green" href="/m/bundles.php">
          <div><span>Fewer decisions</span><h3>Targeted bundles</h3><p>Multi-product groupings organized around a clearer starting point.</p><b>Explore Upward bundles &rarr;</b></div>
          <img src="/m/assets/catalog/reset-recharge-bundle.png" alt="Upward supplement bundle" loading="lazy">
        </a>
      </div>
    </div>
  </section>

  <section class="v3-editorial">
    <div class="wrap v3-editorial-grid">
      <div class="v3-editorial-image">
        <img src="/m/assets/catalog/weight-reset-bundle.png" alt="Four-product Upward routine" loading="lazy">
        <span>Products shown for routine discovery. Always review the current label.</span>
      </div>
      <div class="v3-editorial-copy">
        <p class="v3-kicker">Build a routine, not a shelf</p>
        <h2>A clearer path from product discovery to daily use.</h2>
        <p>Upward should help customers understand what they are choosing, how the pieces fit together, and what to verify before purchase—without an overwhelming catalog wall.</p>
        <div class="v3-editorial-steps">
          <span><b>01</b><i>Choose a wellness goal</i></span>
          <span><b>02</b><i>Compare product formats</i></span>
          <span><b>03</b><i>Review labels and availability</i></span>
          <span><b>04</b><i>Add directly to your bag</i></span>
        </div>
        <a class="btn v3-btn-light" href="#bestsellers">Browse routines</a>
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

<?php require __DIR__.'/inc/footer.php'; ?>
