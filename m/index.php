<?php
$ACTIVE = 'home';
$PTITLE = 'Build Better Habits in 30 Days';
$PDESC = 'Join a free Upward challenge to track meals, movement, habits, and measurable progress with community accountability. No product purchase required.';
require __DIR__.'/inc/header.php';
require_once __DIR__.'/inc/reviews.php';

$best = products(" where product_name<>'' and product_name<>'aa' and status<>'0' and price>0 order by product_id desc limit 4 ");
$homeReviews = function_exists('recent_reviews') ? recent_reviews(3) : [];
$homeResults = function_exists('challenge_public_results') && challenge_public_results_enabled()
  ? challenge_public_results(3)
  : [];
$challengeJoin = challenge_enrollment_enabled()
  ? (logged_in() ? '/m/challenge-enroll.php?challenge=reset-transformation-30' : '/m/challenge-access.php?next='.urlencode('/m/challenge-enroll.php?challenge=reset-transformation-30'))
  : '/m/challenges.php';
?>

<main class="v2-home">
  <section class="v2-hero">
    <div class="wrap v2-hero-grid">
      <div class="v2-hero-copy">
        <div class="v2-kicker"><span></span> Free 30-day guided experience</div>
        <h1>Build better habits.<br>Track real progress.<br><em>Feel the lift.</em></h1>
        <p>Turn food awareness, daily movement, and community accountability into a routine you can actually repeat. Join free—whether or not you use an Upward product.</p>
        <div class="v2-actions">
          <a class="btn v2-btn-primary" href="/m/challenge-preview.php">See inside the challenge <span aria-hidden="true">→</span></a>
          <a class="btn btn-out" href="<?= esc($challengeJoin) ?>">Join the 30-day reset</a>
        </div>
        <div class="v2-micro-proof">
          <span><b>30</b> guided days</span>
          <span><b>7</b> daily check-in areas</span>
          <span><b>0</b> required purchases</span>
        </div>
      </div>

      <div class="v2-hero-visual">
        <div class="v2-photo-wrap">
          <img src="/m/assets/challenge-accountability-hero.webp" alt="Three friends reviewing challenge progress together after a walk" width="1718" height="948" loading="eager">
        </div>
        <div class="v2-float-card v2-float-top">
          <span class="v2-float-icon">✓</span>
          <div><b>Today is logged</b><small>Meals · movement · gratitude</small></div>
        </div>
        <div class="v2-float-card v2-float-bottom">
          <div class="v2-avatar-stack" aria-hidden="true"><i>AT</i><i>JM</i><i>KL</i></div>
          <div><b>Accountability built in</b><small>Cohort + buddy support</small></div>
        </div>
      </div>
    </div>
    <div class="wrap v2-assurance-row" aria-label="Challenge assurances">
      <span><i>01</i><b>Free to join</b><small>No product purchase required</small></span>
      <span><i>02</i><b>Private by default</b><small>You choose what becomes public</small></span>
      <span><i>03</i><b>Designed for real life</b><small>Short, honest daily check-ins</small></span>
      <span><i>04</i><b>Supportive community</b><small>Moderated cohorts and buddies</small></span>
    </div>
  </section>

  <section class="v2-goals" id="goals">
    <div class="wrap">
      <div class="v2-section-head">
        <div><p class="v2-kicker"><span></span> Start with the outcome</p><h2>What would you like to work on?</h2></div>
        <p>Choose a clear starting point. Product formats come second; the routine and the goal come first.</p>
      </div>
      <div class="v2-goal-grid">
        <a class="v2-goal-card featured" href="/m/challenge-preview.php">
          <span class="v2-goal-no">01</span>
          <div class="v2-goal-icon" aria-hidden="true">↗</div>
          <h3>Weight &amp; habits</h3>
          <p>Use a guided 30-day structure for meal awareness, movement, private measurements, and accountability.</p>
          <b>Preview the free reset <span aria-hidden="true">→</span></b>
        </a>
        <a class="v2-goal-card" href="/m/shop.php?goal=reset">
          <span class="v2-goal-no">02</span>
          <div class="v2-goal-icon" aria-hidden="true">◎</div>
          <h3>Daily foundations</h3>
          <p>Review approved everyday products and build a simpler label-led routine.</p>
          <b>Explore daily products <span aria-hidden="true">→</span></b>
        </a>
        <a class="v2-goal-card" href="/m/shop.php?goal=gut">
          <span class="v2-goal-no">03</span>
          <div class="v2-goal-icon" aria-hidden="true">◌</div>
          <h3>Digestion &amp; gut</h3>
          <p>Compare currently approved products associated with digestion-focused routines.</p>
          <b>Explore the collection <span aria-hidden="true">→</span></b>
        </a>
        <a class="v2-goal-card" href="/m/shop.php?goal=energy">
          <span class="v2-goal-no">04</span>
          <div class="v2-goal-icon" aria-hidden="true">✦</div>
          <h3>Energy &amp; focus</h3>
          <p>Review available options and their current labels without an overwhelming wall of choices.</p>
          <b>Explore the collection <span aria-hidden="true">→</span></b>
        </a>
      </div>
    </div>
  </section>

  <section class="v2-rhythm">
    <div class="wrap v2-rhythm-grid">
      <div class="v2-rhythm-copy">
        <p class="v2-kicker light"><span></span> The Upward difference</p>
        <h2>A product is not a plan.<br><em>A repeatable rhythm is.</em></h2>
        <p>Upward brings the daily work into one place, so you can see what happened, notice patterns, and return tomorrow without perfection scoring.</p>
        <a class="v2-text-link" href="/m/challenge-preview.php">Walk through every screen <span aria-hidden="true">→</span></a>
      </div>
      <div class="v2-rhythm-steps">
        <article><span>01</span><div><h3>Nourish</h3><p>Write down meals in plain language and keep a flexible food-category guide nearby.</p></div></article>
        <article><span>02</span><div><h3>Move</h3><p>Track a workout, a walk, mobility, minutes, or optional steps.</p></div></article>
        <article><span>03</span><div><h3>Reflect</h3><p>Capture personal development, gratitude, and what made the day harder.</p></div></article>
        <article><span>04</span><div><h3>Connect</h3><p>Check in with a moderated cohort and an accountability buddy.</p></div></article>
      </div>
    </div>
  </section>

  <section class="v2-challenge-detail">
    <div class="wrap">
      <div class="v2-section-head">
        <div><p class="v2-kicker"><span></span> Your 30-day starting line</p><h2>Specific enough to act on.<br>Flexible enough to live with.</h2></div>
        <p>The challenge shows exactly what to do each day while keeping measurements, photos, and participation choices under your control.</p>
      </div>
      <div class="v2-experience-grid">
        <article class="v2-experience-main">
          <div class="v2-ui-top"><span>Day 6 of 30</span><b>Today’s check-in</b><i>72%</i></div>
          <div class="v2-ui-progress"><i></i></div>
          <div class="v2-ui-list">
            <div><span>✓</span><p><b>Meals</b><small>Breakfast, lunch, snack, dinner</small></p><em>Complete</em></div>
            <div><span>✓</span><p><b>Water &amp; movement</b><small>6 check-ins · 32 minute walk</small></p><em>Complete</em></div>
            <div><span>○</span><p><b>Reflection</b><small>Personal development + gratitude</small></p><em>Continue</em></div>
          </div>
          <a href="/m/challenge-preview.php">Open interactive preview <span aria-hidden="true">→</span></a>
        </article>
        <div class="v2-experience-side">
          <article><span>Private</span><h3>Measurements and photos</h3><p>Starting and finish data stays private unless the participant explicitly submits a result.</p></article>
          <article><span>Social</span><h3>Cohort community</h3><p>Post updates, celebrate wins, connect with a buddy, and use reporting and blocking controls.</p></article>
          <article><span>Optional</span><h3>Public results</h3><p>Eligible, opted-in results are moderated before they can appear on the public leaderboard.</p></article>
        </div>
      </div>
    </div>
  </section>

  <section class="v2-products">
    <div class="wrap">
      <div class="v2-section-head">
        <div><p class="v2-kicker"><span></span> Products, made easier to choose</p><h2><?= $best ? 'Approved products for your routine.' : 'A focused routine—when you want one.' ?></h2></div>
        <p>Only products that pass Upward’s product, pricing, inventory, and claims gates appear as purchasable. The challenge always works without them.</p>
      </div>
      <?php if ($best): ?>
        <div class="row v2-product-row"><?php foreach ($best as $p) pcard($p); ?></div>
        <div class="v2-center-action"><a class="btn btn-out" href="/m/shop.php">Shop all approved products</a></div>
      <?php else: ?>
        <div class="v2-product-preview-grid">
          <a href="/m/collection.php?line=capsules">
            <div class="v2-product-photo"><img src="/m/assets/thrive.jpg" alt="Upward capsule product presentation" loading="lazy"></div>
            <div><span>Familiar daily format</span><h3>Capsules</h3><p>Review current product information, directions, and availability in one place.</p><b>Explore capsules →</b></div>
          </a>
          <a href="/m/collection.php?line=gummies">
            <div class="v2-product-photo"><img src="/m/assets/acv.jpg" alt="Upward gummy product presentation" loading="lazy"></div>
            <div><span>Approachable daily format</span><h3>Gummies</h3><p>Review the available format without any required connection to challenge participation.</p><b>Explore gummies →</b></div>
          </a>
        </div>
      <?php endif; ?>
      <div class="v2-product-principles">
        <span><b>Clear selection</b><small>Goal first, format second</small></span>
        <span><b>Current information</b><small>Label and limitations before purchase</small></span>
        <span><b>Full control</b><small>One-time purchase unless an approved plan is chosen</small></span>
        <span><b>Separate evidence gates</b><small>No product appears merely because a page exists</small></span>
      </div>
    </div>
  </section>

  <section class="v2-results">
    <div class="wrap">
      <div class="v2-results-head">
        <div><p class="v2-kicker light"><span></span> Participant-reported progress</p><h2>See what consistency can look like.</h2></div>
        <a href="/m/challenge-results.php">View the full leaderboard <span aria-hidden="true">→</span></a>
      </div>
      <?php if ($homeResults): ?>
        <div class="v2-result-grid">
          <?php foreach ($homeResults as $i=>$result): ?>
            <article>
              <span>#<?= $i+1 ?></span>
              <div><b><?= esc($result['display_name']) ?></b><small><?= esc($result['title']) ?></small></div>
              <strong><?= esc(number_format((float)$result['pounds_lost'],1)) ?> lb</strong>
              <em><?= (int)$result['days_completed'] ?> days logged</em>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="v2-results-empty">
          <div class="v2-results-mark">↗</div>
          <div><h3>The community will build this proof honestly.</h3><p>No fabricated before-and-after stories or inflated counters. Participants decide whether to submit a result, and every public entry is reviewed first.</p></div>
          <a class="btn v2-btn-light" href="/m/challenge-results.php">How results work</a>
        </div>
      <?php endif; ?>
      <p class="v2-results-disclosure">Leaderboard entries are participant-reported individual results from a program that includes food awareness and movement. No product is required, no product causation is claimed, and individual results vary.</p>
    </div>
  </section>

  <?php if (count($homeReviews) >= 3): ?>
  <section class="v2-reviews">
    <div class="wrap">
      <div class="v2-section-head"><div><p class="v2-kicker"><span></span> Verified product reviews</p><h2>What customers are saying.</h2></div><p>Reviews appear only when a real approved review record exists.</p></div>
      <div class="rev3">
        <?php foreach ($homeReviews as $review): $stars=max(1,min(5,(int)round($review['rating']))); ?>
          <article class="rcard"><div class="s"><?= str_repeat('&#9733;',$stars).str_repeat('&#9734;',5-$stars) ?></div><?php if(!empty($review['pname'])):?><div class="pn"><?= esc($review['pname']) ?></div><?php endif; ?><?php if(!empty($review['title'])):?><h4>&ldquo;<?= esc($review['title']) ?>&rdquo;</h4><?php endif; ?><p><?= esc(mb_strimwidth((string)$review['body'],0,180,'…')) ?></p><div class="by"><b><?= esc($review['name'] ?: 'Verified customer') ?></b>Verified buyer</div></article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="v2-standard">
    <div class="wrap">
      <div class="v2-section-head">
        <div><p class="v2-kicker"><span></span> The Upward standard</p><h2>Trust is built in the details.</h2></div>
        <p>A billion-dollar ambition raises the standard of proof. It does not give us permission to invent it.</p>
      </div>
      <div class="v2-standard-grid">
        <article><span>01</span><h3>Clarity before claims</h3><p>Understand what a product is, how its current label directs use, and what has not been established.</p></article>
        <article><span>02</span><h3>Choice without pressure</h3><p>Join challenges without purchasing. Choose one-time products unless an approved recurring plan is clearly selected.</p></article>
        <article><span>03</span><h3>Progress with context</h3><p>Public results are optional, participant-reported, moderated, and never presented as guaranteed outcomes.</p></article>
      </div>
    </div>
  </section>

  <section class="v2-final-cta">
    <div class="wrap v2-final-inner">
      <div><p class="v2-kicker light"><span></span> Your next 30 days can start here</p><h2>Build the routine behind measurable progress.</h2><p>Preview every screen before creating your free Challenge Pass.</p></div>
      <div class="v2-actions"><a class="btn v2-btn-light" href="/m/challenge-preview.php">See inside first</a><a class="btn v2-btn-ghost" href="<?= esc($challengeJoin) ?>">Join free</a></div>
    </div>
  </section>

  <section class="v2-disclosure"><div class="wrap">*These statements have not been evaluated by the Food and Drug Administration. Products are not intended to diagnose, treat, cure, or prevent any disease. Challenge participation does not guarantee weight change or another outcome.</div></section>
</main>

<?php require __DIR__.'/inc/footer.php'; ?>
