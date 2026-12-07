<?php
$PTITLE='Challenge Progress';$ACTIVE='challenges';$EXTRA_CSS='/m/inc/challenge.css?v='.(int)@filemtime(__DIR__.'/inc/challenge.css');
require_once __DIR__.'/inc/challenges.php';require_once __DIR__.'/inc/challenge-ui.php';
challenge_require_login('/m/challenge-progress.php');
$u=current_user();$ref=$_GET['e']??($_POST['e']??'');$enrollment=$ref?challenge_enrollment($ref,$u['user_id']):challenge_current_enrollment($u['user_id']);
if(!$enrollment){header('Location:/m/challenges.php');exit;}
$msg='';$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok($_POST['csrf']??''))$err='Your session expired. Please try again.';
  elseif(($_POST['do']??'')==='measurement'){[$ok,$text]=challenge_save_measurement($enrollment,$_POST);$ok?$msg=$text:$err=$text;}
  elseif(($_POST['do']??'')==='photo'){[$ok,$text]=challenge_save_photo($enrollment,$_FILES['photo']??[],$_POST['phase']??'baseline');$ok?$msg=$text:$err=$text;}
  elseif(($_POST['do']??'')==='photo_delete'){challenge_delete_photo($enrollment,$_POST['phase']??'baseline');$msg='Private photo deleted.';}
  elseif(($_POST['do']??'')==='result'){[$ok,$text]=challenge_submit_result($enrollment,!empty($_POST['public_opt_in']));$ok?$msg=$text:$err=$text;}
  elseif(($_POST['do']??'')==='withdraw'){challenge_withdraw_result($enrollment);$msg='Your result has been removed from public display.';}
}
$checkins=challenge_checkins($enrollment['id']);$measure=challenge_measurements($enrollment['id']);$media=challenge_media_for($enrollment['id']);$result=challenge_result_for($enrollment['id']);
$completed=0;foreach($checkins as $c)if((int)$c['completion_percent']>=70)$completed++;
$dayNow=challenge_day_number($enrollment);
require_once __DIR__.'/inc/header.php';challenge_dashboard_open($enrollment,'progress');
?>
<div class="ch-top"><div><div class="ch-eyebrow" style="color:var(--ch-green)">Your progress</div><h1>See the work adding up.</h1><p>Only you can see this page. Public sharing is a separate, optional action.</p></div></div>
<?php if($msg):?><div class="ch-alert"><?=esc($msg)?></div><?php endif;?><?php if($err):?><div class="ch-alert bad"><?=esc($err)?></div><?php endif;?>
<section class="ch-card">
  <div style="display:flex;justify-content:space-between;gap:20px;align-items:start"><div><h2><?= $completed ?> of <?= (int)$enrollment['duration_days'] ?> days completed</h2><p class="ch-muted">A day counts when at least five of the seven core areas are checked in.</p></div><b style="font:600 1.5rem var(--font);color:var(--ch-orange)"><?=round(($completed/max(1,(int)$enrollment['duration_days']))*100)?>%</b></div>
  <div class="ch-calendar" style="margin-top:22px"><?php for($i=1;$i<=(int)$enrollment['duration_days'];$i++):$done=isset($checkins[$i])&&(int)$checkins[$i]['completion_percent']>=70;?><a class="ch-cal-day <?=$done?'done':''?> <?=$i===$dayNow?'today':''?>" href="/m/challenge.php?e=<?=rawurlencode($enrollment['enrollment_ref'])?>&amp;day=<?=$i?>" title="Open day <?=$i?>"><?=$i?></a><?php endfor;?></div>
</section>
<div class="ch-cards">
  <?php foreach(['baseline'=>'Start','final'=>'Finish'] as $phase=>$label):$m=$measure[$phase]??[];?>
  <section class="ch-card">
    <h2><?=$label?> measurements</h2><p class="ch-muted">Optional and private. Use the same method each time so your comparison is meaningful.</p>
    <form method="post" style="margin-top:18px">
      <input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="do" value="measurement"><input type="hidden" name="phase" value="<?=$phase?>">
      <div class="ch-form-grid">
        <div class="ch-field"><label>Weight (lb)</label><input type="number" step=".1" min="1" max="1500" name="weight" value="<?=esc($m['weight']??'')?>"></div>
        <div class="ch-field"><label>Body fat % (optional)</label><input type="number" step=".1" min="1" max="100" name="body_fat" value="<?=esc($m['body_fat']??'')?>"></div>
        <div class="ch-field"><label>Jean size</label><input name="jean_size" maxlength="20" value="<?=esc($m['jean_size']??'')?>"></div>
        <?php foreach(['neck'=>'Neck','shoulders'=>'Shoulders','chest'=>'Chest','arm_r'=>'Right arm','arm_l'=>'Left arm','waist'=>'Waist','hips'=>'Hips','thigh_r'=>'Right thigh','thigh_l'=>'Left thigh','calf_r'=>'Right calf','calf_l'=>'Left calf'] as $key=>$lab):?><div class="ch-field"><label><?=$lab?> (in)</label><input type="number" step=".1" min="1" max="200" name="<?=$key?>" value="<?=esc($m[$key]??'')?>"></div><?php endforeach;?>
      </div>
      <button class="ch-btn dark" type="submit" style="margin-top:18px">Save <?=$label?></button>
    </form>
  </section>
  <?php endforeach;?>
</div>
<?php if(challenge_photos_enabled()):?>
<section class="ch-card">
  <h2>Private progress photos</h2><p class="ch-muted">Before and after photos are optional, reprocessed to remove embedded image metadata, and private to your account. They are never placed on the public leaderboard.</p>
  <div class="ch-cards" style="margin-top:18px">
    <?php foreach(['baseline'=>'Start photo','final'=>'Finish photo'] as $phase=>$label):$photo=$media[$phase]??null;?>
    <div style="background:#f7f3ec;border-radius:14px;padding:16px">
      <h3><?=$label?></h3>
      <?php if($photo):?><img src="/m/challenge-media.php?ref=<?=rawurlencode($photo['media_ref'])?>" alt="<?=esc($label)?>" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:10px;margin:10px 0"><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="do" value="photo_delete"><input type="hidden" name="phase" value="<?=$phase?>"><button class="ch-linkbtn" type="submit">Delete photo</button></form>
      <?php else:?><form method="post" enctype="multipart/form-data" style="margin-top:12px"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="do" value="photo"><input type="hidden" name="phase" value="<?=$phase?>"><div class="ch-field"><label>JPG, PNG, or WebP · max 8 MB</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></div><button class="ch-btn dark" type="submit" style="margin-top:10px">Upload privately</button></form><?php endif;?>
    </div>
    <?php endforeach;?>
  </div>
</section>
<?php endif;?>
<section class="ch-card">
  <h2>Submit a result</h2><p class="ch-muted">When you have a baseline, final measurement, and enough completed days, you can save your result privately or opt into the public leaderboard. Public entries are manually reviewed.</p>
  <?php if($result):?><div class="ch-statrow"><div class="ch-stat"><b><?=number_format((float)$result['pounds_lost'],1)?> lb</b><span>reported change</span></div><div class="ch-stat"><b><?=number_format((float)$result['percent_lost'],1)?>%</b><span>start weight</span></div><div class="ch-stat"><b><?=esc($result['moderation_status'])?></b><span>review status</span></div></div><?php endif;?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="do" value="result">
    <label class="ch-check" style="border-radius:12px;align-items:flex-start"><input type="checkbox" name="public_opt_in" value="1" <?=!empty($result['public_opt_in'])?'checked':''?>><span>Show my display name, weight change, challenge name, and completed-day count on the public Results Leaderboard after review. I confirm the numbers are my own self-reported result.</span></label>
    <div class="ch-actions"><button class="ch-btn orange" type="submit">Submit result for review</button><?php if(!empty($result['public_opt_in'])):?><button class="ch-btn outline" style="color:#8b3f2e" name="do" value="withdraw" type="submit">Withdraw public result</button><?php endif;?></div>
  </form>
  <div class="ch-disclosure" style="margin-top:18px">Public results are participant-reported individual outcomes. The challenge includes food awareness and movement. No product is required, no product causation is claimed, and individual results vary.</div>
</section>
<?php challenge_dashboard_close();require_once __DIR__.'/inc/footer.php';?>
