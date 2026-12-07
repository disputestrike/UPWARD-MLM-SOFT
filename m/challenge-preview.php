<?php
$PTITLE = 'Inside the Upward Challenge';
$PROBOTS = 'noindex,follow';   /* a walk-through with sample data, not a page to rank */
$PDESC = 'Preview every part of the Upward challenge experience before creating a free Challenge Pass.';
$ACTIVE = 'challenges';
$EXTRA_CSS = '/m/inc/challenge.css?v='.(int)@filemtime(__DIR__.'/inc/challenge.css');
require_once __DIR__.'/inc/challenges.php';

$programs = [
  'reset-transformation-30' => [
    'slug' => 'reset-transformation-30',
    'short' => '30-Day Weight & Habit Reset',
    'title' => 'Upward 30-Day Weight & Habit Reset',
    'duration' => 30,
    'preview_day' => 6,
    'phases' => [
      ['Days 1–7', 'Set your rhythm', 'Learn the daily check-in and establish a realistic routine.'],
      ['Days 8–14', 'Build consistency', 'Notice patterns in meals, water, movement, and follow-through.'],
      ['Days 15–21', 'Use accountability', 'Lean on the cohort and your buddy when motivation changes.'],
      ['Days 22–29', 'Finish with intention', 'Keep returning, review friction, and protect the habits that help.'],
      ['Day 30', 'Reflect and choose', 'Save final progress and decide whether to submit an optional public result.'],
    ],
  ],
  'move-nourish-14' => [
    'slug' => 'move-nourish-14',
    'short' => '14-Day Meal & Movement Kickstart',
    'title' => 'Upward 14-Day Meal & Movement Kickstart',
    'duration' => 14,
    'preview_day' => 4,
    'phases' => [
      ['Days 1–3', 'Learn the rhythm', 'Use the daily tracker and make your first cohort check-in.'],
      ['Days 4–7', 'Build momentum', 'Repeat the basics and notice what makes follow-through easier.'],
      ['Days 8–13', 'Stay connected', 'Use your buddy and community to keep returning.'],
      ['Day 14', 'Review and continue', 'Save progress and choose your next Upward challenge.'],
    ],
  ],
];
$slug = (string)($_GET['challenge'] ?? 'reset-transformation-30');
$program = $programs[$slug] ?? $programs['reset-transformation-30'];
$joinUrl = '/m/challenge-enroll.php?challenge='.rawurlencode($program['slug']);
$day = (int)$program['preview_day'];
$duration = (int)$program['duration'];

require_once __DIR__.'/inc/header.php';
?>
<main class="ch-shell ch-preview-page">
  <section class="ch-preview-hero">
    <div class="ch-wrap ch-preview-hero-grid">
      <div>
        <div class="ch-preview-badges">
          <span class="ch-preview-badge live"><i aria-hidden="true"></i> Public walkthrough</span>
          <span class="ch-preview-badge">No sign-in required</span>
        </div>
        <div class="ch-eyebrow">Inside the challenge</div>
        <h1>Build the routine behind <em>real weight progress.</em></h1>
        <p class="ch-lede">The <?=$duration?>-day challenge makes the work behind a weight goal easier to repeat: notice your meals, move daily, track progress, and stay accountable. See the exact experience before you join.</p>
        <div class="ch-actions">
          <a class="ch-btn primary" href="#walkthrough">Explore every screen <span aria-hidden="true">↓</span></a>
          <?php if(challenge_enrollment_enabled()): ?>
            <a class="ch-btn outline" href="<?=esc($joinUrl)?>">Create a free Challenge Pass</a>
          <?php endif; ?>
        </div>
      </div>
      <aside class="ch-preview-summary" aria-label="Challenge preview summary">
        <div class="ch-preview-lifestyle">
          <img src="/m/assets/challenge-accountability-hero.webp" alt="Three friends checking their challenge progress together after a walk" width="1718" height="948">
          <span>Real support. Repeatable routines.</span>
        </div>
        <div class="ch-preview-summary-top">
          <span>Previewing</span>
          <strong><?=esc($program['short'])?></strong>
        </div>
        <div class="ch-preview-score">
          <div class="ch-ring" aria-label="Sample daily completion 72 percent"></div>
          <div><b>Day <?=$day?> of <?=$duration?></b><span>Sample day, not participant data</span></div>
        </div>
        <div class="ch-preview-mini-grid">
          <div><b>7</b><span>core areas</span></div>
          <div><b>70%</b><span>completes a day</span></div>
          <div><b>Private</b><span>by default</span></div>
        </div>
      </aside>
    </div>
  </section>

  <section class="ch-preview-program-bar" aria-label="Choose a challenge preview">
    <div class="ch-wrap">
      <span>Choose a walkthrough:</span>
      <?php foreach($programs as $item): ?>
        <a href="/m/challenge-preview.php?challenge=<?=rawurlencode($item['slug'])?>"
           class="<?= $item['slug']===$program['slug'] ? 'on' : '' ?>"
           aria-current="<?= $item['slug']===$program['slug'] ? 'page' : 'false' ?>">
          <?=esc($item['short'])?>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="ch-section ch-preview-intro">
    <div class="ch-wrap">
      <div class="ch-head">
        <div><div class="ch-eyebrow" style="color:var(--ch-orange)">Nothing hidden</div><h2>The complete experience, screen by screen.</h2></div>
        <p>One simple daily screen does most of the work. The account is only required to save private progress, join the protected cohort, connect with a buddy, or submit a result.</p>
      </div>
      <div class="ch-preview-map">
        <a href="#walkthrough" data-open-panel="today"><span>01</span><b>Today</b><small>Meals, water, movement, routines, reflection</small></a>
        <a href="#walkthrough" data-open-panel="food"><span>02</span><b>Food guide</b><small>Meal pattern and category examples</small></a>
        <a href="#walkthrough" data-open-panel="progress"><span>03</span><b>Progress</b><small>Calendar, measurements, private photos</small></a>
        <a href="#walkthrough" data-open-panel="community"><span>04</span><b>Community</b><small>Posts, buddy, reactions, safety tools</small></a>
        <a href="#walkthrough" data-open-panel="results"><span>05</span><b>Results</b><small>Opt-in review and public leaderboard</small></a>
      </div>
    </div>
  </section>

  <section class="ch-preview-workspace" id="walkthrough">
    <div class="ch-wrap">
      <div class="ch-preview-note" role="note">
        <span aria-hidden="true">◎</span>
        <div><b>Interactive preview mode</b><small>Try the controls. Changes stay in this browser tab and are not saved.</small></div>
      </div>
      <div class="ch-preview-app" data-ch-preview>
        <aside class="ch-preview-nav" aria-label="Challenge screens">
          <div class="ch-preview-brand">
            <span class="ch-preview-logo" aria-hidden="true">U</span>
            <div><b><?=esc($program['short'])?></b><small>Day <?=$day?> of <?=$duration?></small></div>
          </div>
          <div role="tablist" aria-label="Challenge preview screens">
            <button type="button" class="on" role="tab" aria-selected="true" aria-controls="preview-today" data-preview-tab="today"><span>01</span>Today</button>
            <button type="button" role="tab" aria-selected="false" aria-controls="preview-food" data-preview-tab="food"><span>02</span>Food guide</button>
            <button type="button" role="tab" aria-selected="false" aria-controls="preview-progress" data-preview-tab="progress"><span>03</span>Progress</button>
            <button type="button" role="tab" aria-selected="false" aria-controls="preview-community" data-preview-tab="community"><span>04</span>Community</button>
            <button type="button" role="tab" aria-selected="false" aria-controls="preview-results" data-preview-tab="results"><span>05</span>Results & privacy</button>
          </div>
          <div class="ch-preview-nav-foot">
            <b>Nothing is saved here.</b>
            <span>Your signed-in tracker is private to your account.</span>
          </div>
        </aside>

        <div class="ch-preview-screen">
          <section id="preview-today" class="ch-preview-panel" role="tabpanel" data-preview-panel="today">
            <div class="ch-preview-screen-head">
              <div><span>Today’s check-in</span><h2>Day <?=$day?>: show up as you are.</h2><p>Log the day that happened. Short, honest entries are enough.</p></div>
              <div class="ch-preview-complete"><b>72%</b><span>sample completion</span></div>
            </div>
            <div class="ch-preview-layout">
              <form class="ch-preview-form" id="challengePreviewForm">
                <section class="ch-card">
                  <div class="ch-preview-section-title"><div><span>01</span><h3>What did you eat?</h3></div><small>Free-text notes, not calorie counting</small></div>
                  <p class="ch-muted">Type a simple meal description. The category guide stays beside the tracker to help you remember the meal pattern.</p>
                  <div class="ch-form-grid" style="margin-top:18px">
                    <div class="ch-field"><label for="previewBreakfast">Breakfast</label><textarea id="previewBreakfast" placeholder="What did you eat?">Eggs, oats, berries, and yogurt</textarea><small>Guide: protein, carb, vegetables/fruit, healthy fat.</small></div>
                    <div class="ch-field"><label for="previewLunch">Lunch</label><textarea id="previewLunch" placeholder="What did you eat?">Chicken, brown rice, peppers, and avocado</textarea><small>Guide: protein, carb, vegetables, healthy fat.</small></div>
                    <div class="ch-field"><label for="previewSnack">Snack (optional)</label><textarea id="previewSnack" placeholder="Optional snack">Apple and unsweetened nut butter</textarea><small>Guide: fruit or vegetable + protein.</small></div>
                    <div class="ch-field"><label for="previewDinner">Dinner</label><textarea id="previewDinner" placeholder="What did you eat?">Salmon, sweet potato, and mixed greens</textarea><small>Guide: protein, carb, vegetables, healthy fat.</small></div>
                  </div>
                </section>

                <section class="ch-card">
                  <div class="ch-preview-section-title"><div><span>02</span><h3>Water and movement</h3></div><small>Numbers + dropdown</small></div>
                  <div class="ch-form-grid" style="margin-top:18px">
                    <div class="ch-field"><label for="previewWater">Water check-ins</label><input id="previewWater" type="number" min="0" max="30" value="6"><small>Count your own usual cup or bottle. Needs vary.</small></div>
                    <div class="ch-field"><label for="previewMovement">Movement</label><select id="previewMovement"><option>Choose one</option><option selected>Workout</option><option>Walk</option><option>Mobility</option><option>Sport</option><option>Other</option></select><small>Pick the activity that best matches your day.</small></div>
                    <div class="ch-field"><label for="previewMinutes">Minutes</label><input id="previewMinutes" type="number" min="0" max="600" value="32"></div>
                    <div class="ch-field"><label for="previewSteps">Steps (optional)</label><input id="previewSteps" type="number" min="0" max="100000" value="7240"></div>
                  </div>
                </section>

                <section class="ch-card">
                  <div class="ch-preview-section-title"><div><span>03</span><h3>Routine and reflection</h3></div><small>Checkboxes + notes</small></div>
                  <div class="ch-field" style="margin-top:18px">
                    <label>Optional product routine</label>
                    <div class="ch-checks">
                      <label class="ch-check"><input type="checkbox" checked>Morning label routine</label>
                      <label class="ch-check"><input type="checkbox" checked>With-meal label routine</label>
                      <label class="ch-check"><input type="checkbox">Evening label routine</label>
                    </div>
                    <small>No product is required. Participants use only current label directions.</small>
                  </div>
                  <div class="ch-form-grid" style="margin-top:18px">
                    <div class="ch-field"><label for="previewDevelopment">Personal development</label><textarea id="previewDevelopment" placeholder="What did you read, learn, practice, or reflect on?">Read for 15 minutes and wrote down one idea to use tomorrow.</textarea></div>
                    <div class="ch-field"><label for="previewGratitude">Daily gratitude</label><textarea id="previewGratitude" placeholder="Today I’m grateful for…">A friend who checked in on me.</textarea></div>
                    <div class="ch-field full"><label for="previewFriction">What made today harder?</label><select id="previewFriction"><option>Nothing to add</option><option>Not enough time</option><option>Low energy</option><option selected>Food access or preparation</option><option>Motivation</option><option>Travel or schedule</option><option>Something else</option></select><small>This helps the participant see patterns; it is not a failure score.</small></div>
                  </div>
                  <button class="ch-btn orange" type="submit" style="margin-top:20px">Try “Save day <?=$day?>”</button>
                  <div class="ch-preview-save-status" id="previewSaveStatus" role="status" aria-live="polite"></div>
                </section>
              </form>
              <aside>
                <section class="ch-card ch-preview-momentum">
                  <h3>Your momentum</h3>
                  <div class="ch-statrow"><div class="ch-stat"><b>5</b><span>days complete</span></div><div class="ch-stat"><b>17%</b><span>challenge</span></div><div class="ch-stat"><b><?=max(0,$duration-5)?></b><span>days left</span></div></div>
                  <div class="ch-progress"><i style="width:17%"></i></div>
                  <p class="ch-muted">A day counts when at least five of the seven core areas have an entry.</p>
                </section>
                <section class="ch-card">
                  <h3>Food category guide</h3>
                  <p class="ch-muted">Build meals from foods that fit your needs and culture.</p>
                  <div class="ch-food-quick">
                    <div><b>Protein</b><span>Eggs, fish, poultry, beans, yogurt</span></div>
                    <div><b>Produce</b><span>Greens, peppers, squash, berries, citrus</span></div>
                    <div><b>Carbs</b><span>Oats, quinoa, rice, sweet potato, beans</span></div>
                    <div><b>Fats</b><span>Avocado, olive oil, nuts, seeds</span></div>
                  </div>
                  <button class="ch-linkbtn" type="button" data-open-panel="food">Open the full food guide →</button>
                </section>
                <div class="ch-disclosure">This tracker supports education and accountability. It does not prescribe a medical diet, water amount, exercise plan, or product routine.</div>
              </aside>
            </div>
          </section>

          <section id="preview-food" class="ch-preview-panel" role="tabpanel" data-preview-panel="food" hidden>
            <div class="ch-preview-screen-head">
              <div><span>Reference screen</span><h2>Food guide</h2><p>A simple meal-building reference, never a diagnosis or personalized medical diet.</p></div>
              <span class="ch-preview-badge dark">Visible beside daily log</span>
            </div>
            <section class="ch-card">
              <div class="ch-preview-section-title"><div><span>01</span><h3>Meal pattern</h3></div><small>Flexible serving framework</small></div>
              <div class="ch-meal-pattern">
                <div class="head">Meal</div><div class="head">Protein</div><div class="head">Carb</div><div class="head">Vegetables / fruit</div><div class="head">Healthy fat</div>
                <b>Breakfast</b><span>2 servings</span><span>1 serving</span><span>2 servings</span><span>1 serving</span>
                <b>Lunch</b><span>2 servings</span><span>1 serving</span><span>2 servings</span><span>1 serving</span>
                <b>Snack</b><span>1 serving</span><span>–</span><span>1 fruit or vegetable</span><span>Optional</span>
                <b>Dinner</b><span>2 servings</span><span>1 serving</span><span>2 servings</span><span>1 serving</span>
              </div>
            </section>
            <div class="ch-food-library">
              <section class="ch-card"><span class="ch-food-icon protein" aria-hidden="true">P</span><h3>Proteins</h3><p>Beans or lentils, lean beef, chicken, eggs, fresh fish, pork, turkey, protein shake, Greek yogurt, and other suitable choices.</p></section>
              <section class="ch-card"><span class="ch-food-icon produce" aria-hidden="true">V</span><h3>Vegetables</h3><p>Asparagus, beets, mushrooms, carrots, cauliflower, cucumbers, zucchini, leafy greens, peppers, squash, green beans, and other vegetables.</p></section>
              <section class="ch-card"><span class="ch-food-icon fruit" aria-hidden="true">F</span><h3>Fruit</h3><p>Apple, berries, cantaloupe, cherries, kiwi, plum, raspberries, strawberries, tangerine, and other fruits that fit the participant’s needs.</p></section>
              <section class="ch-card"><span class="ch-food-icon carbs" aria-hidden="true">C</span><h3>Carbohydrates</h3><p>Amaranth, barley, buckwheat, bulgur, corn, millet, quinoa, brown or wild rice, sweet potato, oats, squash, beans, and lentils.</p></section>
              <section class="ch-card"><span class="ch-food-icon fats" aria-hidden="true">H</span><h3>Healthy fats</h3><p>Avocado, extra virgin olive oil, unsweetened nut butter, almonds, cashews, nuts, seeds, macadamia, pecans, walnuts, and other suitable choices.</p></section>
              <section class="ch-card ch-food-help"><span class="ch-food-icon neutral" aria-hidden="true">?</span><h3>How it is used</h3><p>The guide offers examples, while the daily log captures what the person actually ate. It does not grade foods, calculate calories, or replace professional guidance.</p></section>
            </div>
            <div class="ch-preview-next"><span>Next screen</span><button type="button" class="ch-btn dark" data-open-panel="progress">See the progress tracker →</button></div>
          </section>

          <section id="preview-progress" class="ch-preview-panel" role="tabpanel" data-preview-panel="progress" hidden>
            <div class="ch-preview-screen-head">
              <div><span>Private progress screen</span><h2>See the work adding up.</h2><p>Daily completion, optional measurements, and progress photos stay private unless the participant separately opts in to a result.</p></div>
              <span class="ch-preview-lock">🔒 Private by default</span>
            </div>
            <section class="ch-card">
              <div class="ch-preview-section-title"><div><span>01</span><h3>Progress calendar</h3></div><small>Green = complete · orange outline = today</small></div>
              <div class="ch-calendar ch-preview-calendar" style="margin-top:20px">
                <?php for($i=1;$i<=$duration;$i++): ?>
                  <span class="ch-cal-day <?= $i<=$day-1?'done':'' ?> <?= $i===$day?'today':'' ?>" aria-label="Day <?=$i?><?= $i<=$day-1?', complete':($i===$day?', today':'') ?>"><?=$i?></span>
                <?php endfor; ?>
              </div>
              <p class="ch-muted" style="margin-top:16px">A participant can open any available day. Five of seven core areas completes the day; perfection is not required.</p>
            </section>
            <section class="ch-card">
              <div class="ch-preview-section-title"><div><span>02</span><h3>Start and finish measurements</h3></div><small>Optional numeric fields</small></div>
              <div class="ch-measure-grid">
                <?php foreach(['Weight (lb)','Body fat % (optional)','Jean size','Neck (in)','Shoulders (in)','Chest (in)','Right arm (in)','Left arm (in)','Waist (in)','Hips (in)','Right thigh (in)','Left thigh (in)','Right calf (in)','Left calf (in)'] as $label): ?>
                  <div class="ch-field"><label><?=esc($label)?></label><div class="ch-measure-pair"><input type="<?= $label==='Jean size'?'text':'number' ?>" placeholder="Start" aria-label="<?=esc($label)?> start"><input type="<?= $label==='Jean size'?'text':'number' ?>" placeholder="Finish" aria-label="<?=esc($label)?> finish"></div></div>
                <?php endforeach; ?>
              </div>
            </section>
            <section class="ch-card">
              <div class="ch-preview-section-title"><div><span>03</span><h3>Private progress photos</h3></div><small>Optional JPG, PNG, or WebP</small></div>
              <div class="ch-photo-grid">
                <div class="ch-photo-slot"><span aria-hidden="true">＋</span><b>Start photo</b><small>Private upload · metadata removed</small></div>
                <div class="ch-photo-slot"><span aria-hidden="true">＋</span><b>Finish photo</b><small>Private upload · metadata removed</small></div>
              </div>
              <div class="ch-preview-privacy-row"><span>🔒 Photos are never placed on the public leaderboard.</span><span>Participant can delete either photo.</span></div>
            </section>
            <div class="ch-preview-next"><span>Next screen</span><button type="button" class="ch-btn dark" data-open-panel="community">See accountability & community →</button></div>
          </section>

          <section id="preview-community" class="ch-preview-panel" role="tabpanel" data-preview-panel="community" hidden>
            <div class="ch-preview-screen-head">
              <div><span>Protected cohort screen</span><h2>Accountability has a place to live.</h2><p>Only enrolled adults can post. The examples below demonstrate the interface; they are not real participant testimonials.</p></div>
              <span class="ch-preview-badge dark">Enrolled participants only</span>
            </div>
            <div class="ch-preview-layout">
              <div>
                <section class="ch-card ch-feed-form">
                  <div class="ch-preview-section-title"><div><span>01</span><h3>Post to the cohort</h3></div><small>Up to 1,600 characters</small></div>
                  <textarea maxlength="1600" placeholder="Example: I got my walk in even though today was busy. My plan for dinner is…"></textarea>
                  <div class="ch-preview-post-controls"><select aria-label="Post type"><option>Daily update</option><option>Celebrate a win</option><option>Ask the group</option><option>Quick chat</option></select><button class="ch-btn orange" type="button" data-preview-action="post">Try “Post to cohort”</button></div>
                </section>
                <section class="ch-card">
                  <div class="ch-preview-section-title"><div><span>02</span><h3>Cohort feed</h3></div><small>Demonstration examples</small></div>
                  <article class="ch-post">
                    <div class="ch-post-head"><div class="ch-author"><div class="ch-avatar">CG</div><div><b>Challenge Guide</b><br><span>Daily prompt · example</span></div></div><span class="ch-time">Today</span></div>
                    <p class="ch-post-body">Day <?=$day?> check-in: what is one choice you can make easier for tomorrow?</p>
                    <div class="ch-post-actions"><button class="ch-linkbtn" type="button" data-preview-action="lift">△ Lift · 8</button><button class="ch-linkbtn" type="button" data-preview-action="comment">Comment</button><button class="ch-linkbtn" type="button" data-preview-action="report">Report</button></div>
                    <div class="ch-comment"><b>Preview participant</b><br>I can prep breakfast tonight so the morning is simpler. <small>· example, not a testimonial</small></div>
                  </article>
                  <article class="ch-post">
                    <div class="ch-post-head"><div class="ch-author"><div class="ch-avatar">PP</div><div><b>Preview participant</b><br><span>Celebrate a win · example</span></div></div><span class="ch-time">2 hours</span></div>
                    <p class="ch-post-body">Busy day, but I logged it honestly and took a short walk. Returning still counts.</p>
                    <div class="ch-post-actions"><button class="ch-linkbtn" type="button" data-preview-action="lift">△ Lift · 4</button><button class="ch-linkbtn" type="button" data-preview-action="comment">Comment</button><button class="ch-linkbtn" type="button" data-preview-action="mute">Mute</button><button class="ch-linkbtn" type="button" data-preview-action="block">Block</button></div>
                  </article>
                </section>
              </div>
              <aside>
                <section class="ch-card">
                  <div class="ch-preview-section-title"><div><span>03</span><h3>Accountability buddy</h3></div></div>
                  <p class="ch-muted">Invite someone already enrolled in this cohort. They can accept or decline, and only their challenge display name is shown.</p>
                  <div class="ch-field" style="margin-top:14px"><label for="previewBuddy">Buddy’s account email</label><input id="previewBuddy" type="email" placeholder="buddy@example.com"></div>
                  <button class="ch-btn dark" type="button" data-preview-action="buddy" style="width:100%;margin-top:12px">Send buddy invite</button>
                </section>
                <section class="ch-card">
                  <h3>Community safety</h3>
                  <ul class="ch-safety-list"><li>Report content for moderator review</li><li>Mute a participant’s posts</li><li>Block direct visibility</li><li>No medical or guaranteed-result claims</li><li>No harassment, spam, or recruiting pressure</li></ul>
                </section>
                <div class="ch-disclosure">Preview content is fictional interface copy, not a participant result, endorsement, or testimonial.</div>
              </aside>
            </div>
            <div class="ch-preview-next"><span>Next screen</span><button type="button" class="ch-btn dark" data-open-panel="results">See results & privacy →</button></div>
          </section>

          <section id="preview-results" class="ch-preview-panel" role="tabpanel" data-preview-panel="results" hidden>
            <div class="ch-preview-screen-head">
              <div><span>Completion and sharing screen</span><h2>The participant controls what becomes public.</h2><p>Private tracking and public leaderboard participation are separate choices.</p></div>
              <a class="ch-btn outline" style="color:var(--ch-blue)" href="/m/challenge-results.php">Open live leaderboard</a>
            </div>
            <div class="ch-results-flow">
              <section class="ch-card"><span>01</span><h3>Track privately</h3><p>Daily entries, measurements, and progress photos live in the signed-in account.</p><b>Default: private</b></section>
              <section class="ch-card"><span>02</span><h3>Meet eligibility</h3><p>A baseline, final measurement, and enough completed days are required before submission.</p><b>System checked</b></section>
              <section class="ch-card"><span>03</span><h3>Choose public opt-in</h3><p>The participant explicitly chooses whether to send a result for review.</p><b>Never automatic</b></section>
              <section class="ch-card"><span>04</span><h3>Moderation review</h3><p>Upward reviews the entry before it can appear on the public board.</p><b>Pending → approved/rejected</b></section>
            </div>
            <section class="ch-card">
              <div class="ch-preview-section-title"><div><span>05</span><h3>Exactly what the opt-in says</h3></div><small>Unchecked by default</small></div>
              <label class="ch-check ch-result-optin"><input type="checkbox"><span>Show my display name, weight change, challenge name, and completed-day count on the public Results Leaderboard after review. I confirm the numbers are my own self-reported result.</span></label>
              <div class="ch-preview-public-fields">
                <div><span>Public</span><b>Display name</b></div><div><span>Public</span><b>Weight change</b></div><div><span>Public</span><b>Challenge name</b></div><div><span>Public</span><b>Days completed</b></div>
                <div class="private"><span>Private</span><b>Meal notes</b></div><div class="private"><span>Private</span><b>Measurements</b></div><div class="private"><span>Private</span><b>Progress photos</b></div><div class="private"><span>Private</span><b>Friction notes</b></div>
              </div>
              <div class="ch-actions"><button class="ch-btn orange" type="button" data-preview-action="result">Try “Submit for review”</button><button class="ch-btn outline" style="color:#8b3f2e" type="button" data-preview-action="withdraw">Withdraw public result</button></div>
            </section>
            <section class="ch-card">
              <div class="ch-preview-section-title"><div><span>06</span><h3>Public weight-change leaderboard</h3></div><small>Opt-in · moderated · withdrawable</small></div>
              <div class="ch-preview-board-example">
                <div><span>Rank</span><b>#–</b></div><div><span>Participant</span><b>Your display name</b></div><div><span>Challenge</span><b><?=esc($program['short'])?></b></div><div><span>Weight change</span><b>Self-reported</b></div><div><span>Days logged</span><b>Verified count</b></div>
              </div>
              <p class="ch-muted">This row illustrates the fields only. It is not a participant result. The live leaderboard displays only approved, participant-submitted entries.</p>
            </section>
            <div class="ch-disclosure">Public entries are participant-reported individual outcomes. No product is required, no product causation is claimed, and individual results vary. Weight change alone is not a complete measure of health.</div>
          </section>
        </div>
      </div>
    </div>
  </section>

  <section class="ch-section tint">
    <div class="ch-wrap">
      <div class="ch-head">
        <div><div class="ch-eyebrow" style="color:var(--ch-green)"><?=$duration?>-day structure</div><h2>What changes across the challenge.</h2></div>
        <p>The daily tracker stays familiar. The emphasis shifts from learning the rhythm to using accountability and completing the reflection.</p>
      </div>
      <div class="ch-preview-phases">
        <?php foreach($program['phases'] as $i=>$phase): ?>
          <article><span><?=str_pad((string)($i+1),2,'0',STR_PAD_LEFT)?></span><small><?=esc($phase[0])?></small><h3><?=esc($phase[1])?></h3><p><?=esc($phase[2])?></p></article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="ch-preview-cta">
    <div class="ch-wrap">
      <div><div class="ch-eyebrow">You’ve seen every screen</div><h2>Ready to make the tracker yours?</h2><p>Anyone 18+ can create a free Challenge Pass. No product purchase or membership is required.</p></div>
      <div class="ch-actions">
        <?php if(challenge_enrollment_enabled()): ?><a class="ch-btn primary" href="<?=esc($joinUrl)?>">Join the <?=esc($program['short'])?> free</a><?php endif; ?>
        <a class="ch-btn outline" href="/m/challenges.php">Compare both challenges</a>
      </div>
    </div>
  </section>
</main>

<script>
(function(){
  var root=document.querySelector('[data-ch-preview]');
  if(!root)return;
  var tabs=[].slice.call(root.querySelectorAll('[data-preview-tab]'));
  var panels=[].slice.call(root.querySelectorAll('[data-preview-panel]'));
  function openPanel(name,scroll){
    tabs.forEach(function(tab){var on=tab.getAttribute('data-preview-tab')===name;tab.classList.toggle('on',on);tab.setAttribute('aria-selected',on?'true':'false');tab.setAttribute('tabindex',on?'0':'-1');});
    panels.forEach(function(panel){panel.hidden=panel.getAttribute('data-preview-panel')!==name;});
    if(scroll)document.getElementById('walkthrough').scrollIntoView({behavior:'smooth',block:'start'});
  }
  tabs.forEach(function(tab,i){
    tab.addEventListener('click',function(){openPanel(tab.getAttribute('data-preview-tab'),false);});
    tab.addEventListener('keydown',function(e){if(e.key!=='ArrowRight'&&e.key!=='ArrowLeft')return;e.preventDefault();var next=(i+(e.key==='ArrowRight'?1:-1)+tabs.length)%tabs.length;tabs[next].focus();openPanel(tabs[next].getAttribute('data-preview-tab'),false);});
  });
  document.querySelectorAll('[data-open-panel]').forEach(function(el){el.addEventListener('click',function(){openPanel(el.getAttribute('data-open-panel'),true);});});
  var form=document.getElementById('challengePreviewForm'),status=document.getElementById('previewSaveStatus');
  if(form)form.addEventListener('submit',function(e){e.preventDefault();status.textContent='Preview complete: this is where Day <?=$day?> would be saved to the participant’s private account.';status.classList.add('show');});
  document.querySelectorAll('[data-preview-action]').forEach(function(button){button.addEventListener('click',function(){
    var labels={post:'A signed-in post would now appear in the protected cohort.',lift:'A Lift reaction would be recorded.',comment:'A comment field would open here.',report:'The post would be sent to moderator review.',mute:'This participant’s posts would be hidden.',block:'This participant would be blocked from your view.',buddy:'A buddy invitation would be sent to an enrolled participant.',result:'An eligible result would move to pending moderator review.',withdraw:'An approved public result would be removed from the leaderboard.'};
    var old=button.textContent;button.textContent=labels[button.getAttribute('data-preview-action')]||'Preview action';button.classList.add('is-demo');setTimeout(function(){button.textContent=old;button.classList.remove('is-demo');},2600);
  });});
  openPanel('today',false);
})();
</script>
<?php require_once __DIR__.'/inc/footer.php'; ?>
