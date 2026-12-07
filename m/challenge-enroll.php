<?php
$PTITLE='Join a Challenge';$ACTIVE='challenges';$EXTRA_CSS='/m/inc/challenge.css?v='.(int)@filemtime(__DIR__.'/inc/challenge.css');
require_once __DIR__.'/inc/challenges.php';
$slug=$_GET['challenge']??($_POST['challenge']??'reset-transformation-30');
$template=challenge_template($slug);
if(!$template){http_response_code(404);echo 'Challenge not found.';exit;}
challenge_require_login('/m/challenge-enroll.php?challenge='.urlencode($slug));
$u=current_user();$err='';$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok($_POST['csrf']??''))$err='Your session expired. Please try again.';
  elseif(!rate_limit(rate_key('challenge-enroll'),5,900))$err='Please wait before trying again.';
  else{
    [$ok,$text,$enrollment]=challenge_enroll($slug,$_POST['display_name']??'',!empty($_POST['age_confirmed']),!empty($_POST['rules']));
    if($ok){header('Location: /m/challenge.php?e='.urlencode($enrollment['enrollment_ref']).'&welcome=1');exit;}
    $err=$text;
  }
}
require_once __DIR__.'/inc/header.php';
?>
<main class="ch-shell ch-dashboard"><div class="ch-wrap" style="max-width:880px">
  <div class="ch-top"><div><div class="ch-eyebrow" style="color:var(--ch-orange)">Join free</div><h1><?=esc($template['title'])?></h1><p><?=esc($template['summary'])?></p></div></div>
  <?php if($err):?><div class="ch-alert bad"><?=esc($err)?></div><?php endif;?>
  <div class="ch-grid">
    <section class="ch-card">
      <h2>Choose how your group sees you</h2><p class="ch-muted">Use a first name or nickname. Your email and measurements are never shown to your cohort.</p>
      <form method="post" style="margin-top:20px">
        <input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="challenge" value="<?=esc($slug)?>">
        <div class="ch-field"><label>Community display name</label><input name="display_name" maxlength="80" value="<?=esc($u['first_name']??'')?>" required></div>
        <div style="display:grid;gap:12px;margin:20px 0">
          <label class="ch-check" style="border-radius:12px;align-items:flex-start"><input type="checkbox" name="age_confirmed" value="1" required><span>I confirm I am at least 18 years old.</span></label>
          <label class="ch-check" style="border-radius:12px;align-items:flex-start"><input type="checkbox" name="rules" value="1" required><span>I accept the <a href="/m/legal.php?doc=challenge-terms">community rules</a> and <a href="/m/legal.php?doc=challenge-privacy">challenge privacy notice</a>. I understand products are optional and this is not medical care.</span></label>
        </div>
        <button class="ch-btn orange" type="submit">Start my <?= (int)$template['duration_days'] ?> days →</button>
      </form>
    </section>
    <aside>
      <div class="ch-card"><h3>What you get</h3><div class="ch-muted" style="display:grid;gap:10px;margin-top:13px"><span>✓ Daily digital guide</span><span>✓ Food and movement tracking</span><span>✓ Cohort accountability feed</span><span>✓ Optional accountability buddy</span><span>✓ Private measurements</span><span>✓ Optional results leaderboard</span></div></div>
      <div class="ch-disclosure">This challenge is educational and motivational, not medical advice. Stop and seek qualified care if you feel unwell. Product use is optional; follow current labels and your clinician’s advice.</div>
    </aside>
  </div>
</div></main>
<?php require_once __DIR__.'/inc/footer.php';?>
