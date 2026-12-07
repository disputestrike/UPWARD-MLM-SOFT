<?php
$PROBOTS='noindex,follow';$PTITLE='Challenge Results Leaderboard';$PDESC='Opt-in, moderated, participant-reported results from Upward wellness challenges.';$ACTIVE='challenges';$EXTRA_CSS='/m/inc/challenge.css?v='.(int)@filemtime(__DIR__.'/inc/challenge.css');
require_once __DIR__.'/inc/challenges.php';
$results=challenge_public_results(100);
require_once __DIR__.'/inc/header.php';
?>
<main class="ch-shell">
  <section class="ch-hero" style="padding:62px 0 48px"><div class="ch-wrap">
    <div class="ch-eyebrow">Community Results</div><h1 style="max-width:900px">The Results <br><em>Leaderboard.</em></h1>
    <p class="ch-lede">A public celebration of opt-in, participant-reported weight changes from Upward challenges. Entries are reviewed before publication and can be withdrawn at any time.</p>
    <div class="ch-actions"><a class="ch-btn primary" href="/m/challenges.php#programs">Join a challenge</a><a class="ch-btn outline" href="#method">How the board works</a></div>
  </div></section>
  <section class="ch-section"><div class="ch-wrap">
    <div class="ch-head"><div><div class="ch-eyebrow" style="color:var(--ch-orange)">Public ranking</div><h2>Completed work, made visible.</h2></div><p>Ranked by participant-reported pounds lost. Percentage change and challenge context are shown so one number never stands alone.</p></div>
    <?php if(!challenge_public_results_enabled()):?>
      <div class="ch-alert warn">Results will appear here after the first challenge finishes.</div>
    <?php elseif(!$results):?>
      <div class="ch-card" style="text-align:center;padding:54px 25px"><div style="font:500 3.2rem var(--font);color:var(--ch-orange)">01</div><h2>The next transformation could start here.</h2><p class="ch-muted">No moderated public entries yet. Participants can still save all measurements privately.</p><a class="ch-btn orange" style="margin-top:15px" href="/m/challenges.php#programs">Choose a challenge</a></div>
    <?php else:?>
      <div class="ch-card ch-board"><table class="ch-table"><thead><tr><th>Rank</th><th>Participant</th><th>Challenge</th><th>Reported weight change</th><th>% of start weight</th><th>Days completed</th></tr></thead><tbody>
      <?php foreach($results as $i=>$r):?><tr><td class="ch-rank">#<?=$i+1?></td><td><b><?=esc($r['display_name'])?></b></td><td><?=esc($r['title'])?><br><span class="ch-muted"><?= (int)$r['duration_days'] ?>-day program</span></td><td><b><?=number_format((float)$r['pounds_lost'],1)?> lb</b></td><td><?=number_format((float)$r['percent_lost'],1)?>%</td><td><?= (int)$r['days_completed'] ?></td></tr><?php endforeach;?>
      </tbody></table></div>
    <?php endif;?>
    <div class="ch-disclosure">Participant-reported individual results. Each challenge includes food awareness and movement. No purchase or product use is required, no product is identified with an entry, and no product causation is claimed. Individual results vary. Weight change alone is not a complete measure of health.</div>
  </div></section>
  <section class="ch-section tint" id="method"><div class="ch-wrap">
    <div class="ch-head"><div><div class="ch-eyebrow" style="color:var(--ch-green)">Publication standard</div><h2>Motivating and accountable.</h2></div><p>The board is useful because people can see progress. It is trustworthy because publishing is a choice with context and controls.</p></div>
    <div class="ch-how">
      <div class="ch-step"><div class="num">01</div><h3>Complete the work</h3><p>A minimum number of completed daily check-ins is required before a result can be submitted.</p></div>
      <div class="ch-step"><div class="num">02</div><h3>Attest to the result</h3><p>The participant confirms the start and finish measurements are their own self-reported numbers.</p></div>
      <div class="ch-step"><div class="num">03</div><h3>Opt in + review</h3><p>Private is the default. A moderator reviews each public submission before it appears here.</p></div>
      <div class="ch-step"><div class="num">04</div><h3>Withdraw anytime</h3><p>The participant can remove the result from public display without leaving the challenge.</p></div>
    </div>
  </div></section>
</main>
<?php require_once __DIR__.'/inc/footer.php';?>
