<?php
$PTITLE='Upward Challenges';
if (!(function_exists('challenge_enrollment_enabled') && challenge_enrollment_enabled())) $PROBOTS = 'noindex,follow';   /* nothing to join yet */
$PDESC='Free Upward wellness challenges with daily tracking, accountability, supportive community, and participant-reported results.';
$ACTIVE='challenges';
$EXTRA_CSS='/m/inc/challenge.css?v='.(int)@filemtime(__DIR__.'/inc/challenge.css');
require_once __DIR__.'/inc/challenges.php';
$templates=challenge_templates();
if(!$templates)$templates=[
  ['slug'=>'reset-transformation-30','title'=>'Upward 30-Day Weight & Habit Reset','summary'=>'A practical 30-day challenge that supports weight goals through meal awareness, daily movement, simple tracking, and real accountability.','duration_days'=>30],
  ['slug'=>'move-nourish-14','title'=>'Upward 14-Day Meal & Movement Kickstart','summary'=>'A focused two-week start for people who want to make meal tracking and daily movement easier to repeat.','duration_days'=>14],
];
$results=challenge_public_results(3);
require_once __DIR__.'/inc/header.php';
?>
<main class="ch-shell">
  <section class="ch-hero">
    <div class="ch-wrap ch-hero-grid">
      <div>
        <div class="ch-eyebrow">Upward Together</div>
        <h1>Thirty days. <br><em>A routine you keep.</em></h1>
        <p class="ch-lede">Log your meals, move every day, check in with a small group, and look back on day 30 with a record you can trust. Free, no purchase needed, and your numbers stay private unless you choose otherwise.</p>
        <div class="ch-actions">
          <a class="ch-btn primary" href="#programs">Choose your challenge <span aria-hidden="true">→</span></a>
          <a class="ch-btn outline" href="/m/challenge-preview.php">See inside first</a>
          <a class="ch-btn outline" href="/m/challenge-results.php">See participant results</a>
        </div>
      </div>
      <?php if (($__chPhoto = people_photo_html('challenge', 'Three friends walking together in the morning', 'ch-hero-photo')) !== ''): echo $__chPhoto; else: ?>
      <aside class="ch-hero-card" aria-label="Daily progress preview">
        <div class="ch-ring"></div>
        <div class="ch-day"><div><b>Nourish</b><br><span>Meals and food awareness</span></div><strong>✓</strong></div>
        <div class="ch-day"><div><b>Move</b><br><span>Workout, walk, or steps</span></div><strong>✓</strong></div>
        <div class="ch-day"><div><b>Reflect</b><br><span>Personal development + gratitude</span></div><strong>○</strong></div>
        <div class="ch-day"><div><b>Connect</b><br><span>Accountability group check-in</span></div><strong>✓</strong></div>
      </aside>
      <?php endif; ?>
    </div>
  </section>

  <div class="ch-proof"><div class="ch-wrap ch-proof-grid">
    <div class="ch-proof-item"><b>Free to join</b><span>No purchase required</span></div>
    <div class="ch-proof-item"><b>18+ community</b><span>Verified account to post</span></div>
    <div class="ch-proof-item"><b>Your data, your choice</b><span>Measurements stay private by default</span></div>
    <div class="ch-proof-item"><b>Real accountability</b><span>Cohort, buddy, and daily prompts</span></div>
  </div></div>

  <section class="ch-section" id="programs"><div class="ch-wrap">
    <div class="ch-head">
      <div><div class="ch-eyebrow" style="color:var(--ch-orange)">Choose your starting line</div><h2>Pick the length that fits your month.</h2></div>
      <p>Fourteen days to get the habit started, or thirty to make it stick. Both come with the daily tracker, a cohort and a buddy.</p>
    </div>
    <div class="ch-cards">
      <?php foreach($templates as $i=>$t): ?>
      <article class="ch-program">
        <div class="ch-program-no"><?= $i===0?'Flagship challenge':'Fast-start challenge' ?> · <?= (int)$t['duration_days'] ?> days</div>
        <h3><?= esc($t['title']) ?></h3>
        <p><?= esc($t['summary']) ?></p>
        <ul>
          <li>Daily meal log</li><li>Water check-in</li><li>Movement + steps</li><li>Personal development</li><li>Gratitude practice</li><li>Cohort community</li><li>Accountability buddy</li><li>Private progress tracking</li>
        </ul>
        <div class="ch-actions">
          <?php if(challenge_enrollment_enabled()): ?>
            <a class="ch-btn <?= $i===0?'primary':'dark' ?>" href="/m/challenge-enroll.php?challenge=<?= rawurlencode($t['slug']) ?>">Join free</a>
          <?php else: ?>
            <span class="ch-btn <?= $i===0?'primary':'dark' ?>" aria-disabled="true">Enrollment opens soon</span>
          <?php endif; ?>
          <a class="ch-btn outline" href="/m/challenge-preview.php?challenge=<?= rawurlencode($t['slug']) ?>">Preview inside</a>
          <a class="ch-btn outline" href="/m/challenge-results.php">View results</a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="ch-card" style="margin-top:22px;display:flex;justify-content:space-between;align-items:center;gap:24px;background:#fffaf1">
      <div><div class="ch-eyebrow" style="color:var(--ch-orange)">Challenge first. Products optional.</div><h3 style="font-size:1.45rem;margin-top:9px">Take the challenge with or without a bottle.</h3><p class="ch-muted" style="margin:5px 0 0">Nothing here needs a purchase. If you add an Upward bottle to the routine, the tracker has a line for it, and the label is on its product page.</p></div>
      <a class="ch-btn dark" style="flex-shrink:0" href="/m/index.php#bestsellers">See the line</a>
    </div>
  </div></section>

  <section class="ch-section tint"><div class="ch-wrap">
    <div class="ch-head">
      <div><div class="ch-eyebrow" style="color:var(--ch-green)">How it works</div><h2>A tracker for you. A group for the hard days.</h2></div>
      <p>What you log is yours. The cohort is where you check in, cheer someone on, and get picked back up after a bad week.</p>
    </div>
    <div class="ch-how">
      <div class="ch-step"><div class="num">01</div><h3>Create a free Challenge Pass</h3><p>Anyone 18+ can participate. An account keeps your daily progress private and secures the community.</p></div>
      <div class="ch-step"><div class="num">02</div><h3>Track the day that happened</h3><p>Log meals, water, movement, reflection, gratitude, and optional product routine, without perfection scoring.</p></div>
      <div class="ch-step"><div class="num">03</div><h3>Show up together</h3><p>Post to your cohort, react, comment, connect with a buddy, and use report, mute, or block controls when needed.</p></div>
      <div class="ch-step"><div class="num">04</div><h3>Choose what becomes public</h3><p>Measurements are private by default. Eligible results appear publicly only after you opt in and moderation approves them.</p></div>
    </div>
  </div></section>

  <section class="ch-section"><div class="ch-wrap">
    <div class="ch-head">
      <div><div class="ch-eyebrow" style="color:var(--ch-orange)">Results leaderboard</div><h2>Results people chose to share.</h2></div>
      <p>Every entry is a participant's own number, with the challenge length beside it. Sharing is optional and every entry is reviewed first.</p>
    </div>
    <?php if($results): ?>
    <div class="ch-card ch-board"><table class="ch-table"><thead><tr><th>Rank</th><th>Participant</th><th>Challenge</th><th>Weight change</th><th>Days logged</th></tr></thead><tbody>
      <?php foreach($results as $i=>$r): ?><tr><td class="ch-rank">#<?= $i+1 ?></td><td><b><?= esc($r['display_name']) ?></b></td><td><?= esc($r['title']) ?></td><td><b><?= esc(number_format((float)$r['pounds_lost'],1)) ?> lb</b></td><td><?= (int)$r['days_completed'] ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?>
    <div class="ch-card" style="text-align:center;padding:44px"><h3>The first results go up when the first cohort finishes.</h3><p class="ch-muted">Join a challenge, complete your daily check-ins, and choose whether to submit your result.</p></div>
    <?php endif; ?>
    <div class="ch-disclosure">Leaderboard entries are participant-reported individual results from a program that includes food awareness and movement. No product is required, no product causation is claimed, and individual results vary. Entries are reviewed and may be withdrawn by the participant.</div>
  </div></section>
</main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
