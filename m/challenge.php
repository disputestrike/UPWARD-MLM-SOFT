<?php
$PTITLE='My Challenge';$ACTIVE='challenges';$EXTRA_CSS='/m/inc/challenge.css?v='.(int)@filemtime(__DIR__.'/inc/challenge.css');
require_once __DIR__.'/inc/challenges.php';require_once __DIR__.'/inc/challenge-ui.php';
challenge_require_login('/m/challenge.php');
$u=current_user();$ref=$_GET['e']??($_POST['e']??'');
$enrollment=$ref?challenge_enrollment($ref,$u['user_id']):challenge_current_enrollment($u['user_id']);
if(!$enrollment){header('Location: /m/challenges.php#programs');exit;}
$day=max(1,min((int)$enrollment['duration_days'],(int)($_GET['day']??challenge_day_number($enrollment))));
$msg='';$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok($_POST['csrf']??''))$err='Your session expired. Please try again.';
  elseif(!rate_limit(rate_key('challenge-checkin'),20,900))$err='Too many saves. Please pause for a moment.';
  else{[$ok,$text]=challenge_save_checkin($enrollment,$_POST);if($ok)$msg=$text;else$err=$text;$day=(int)($_POST['challenge_day']??$day);}
}
$checkins=challenge_checkins($enrollment['id']);$today=$checkins[$day]??[];
$completed=0;foreach($checkins as $c)if((int)$c['completion_percent']>=70)$completed++;
$percent=(int)round(($completed/max(1,(int)$enrollment['duration_days']))*100);
$products=json_decode((string)($today['product_routine_json']??'[]'),true)?:[];
require_once __DIR__.'/inc/header.php';challenge_dashboard_open($enrollment,'today');
?>
<div class="ch-top">
  <div><div class="ch-eyebrow" style="color:var(--ch-orange)"><?=esc($enrollment['cohort_title'])?></div><h1>Day <?= $day ?>: show up as you are.</h1><p>Progress comes from returning, not from making every day perfect.</p></div>
  <div class="ch-actions" style="margin:0"><a class="ch-btn outline" style="color:var(--ch-blue)" href="/m/challenge-community.php?e=<?=rawurlencode($enrollment['enrollment_ref'])?>">Check in with the group</a></div>
</div>
<?php if(isset($_GET['welcome'])):?><div class="ch-alert">You’re in. Start with today’s check-in, then say hello to your cohort.</div><?php endif;?>
<?php if($msg):?><div class="ch-alert"><?=esc($msg)?></div><?php endif;?><?php if($err):?><div class="ch-alert bad"><?=esc($err)?></div><?php endif;?>
<div class="ch-grid">
  <div>
    <section class="ch-card">
      <div style="display:flex;justify-content:space-between;gap:15px;align-items:start"><div><h2>Daily Guide</h2><p class="ch-muted">Log what happened. Meal notes can be short—“chicken, greens, brown rice” is enough.</p></div><b style="font:600 1.4rem var(--font);color:var(--ch-orange)"><?= (int)($today['completion_percent']??0) ?>%</b></div>
      <form method="post" style="margin-top:22px">
        <input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="challenge_day" value="<?=$day?>">
        <div class="ch-form-grid">
          <div class="ch-field"><label>Breakfast</label><textarea name="breakfast_note" placeholder="What did you eat?"><?=esc($today['breakfast_note']??'')?></textarea><small>Guide: protein, carb, vegetables/fruit, healthy fat.</small></div>
          <div class="ch-field"><label>Lunch</label><textarea name="lunch_note" placeholder="What did you eat?"><?=esc($today['lunch_note']??'')?></textarea><small>Guide: protein, carb, vegetables, healthy fat.</small></div>
          <div class="ch-field"><label>Snack</label><textarea name="snack_note" placeholder="Optional snack"><?=esc($today['snack_note']??'')?></textarea><small>Guide: fruit or vegetable + protein.</small></div>
          <div class="ch-field"><label>Dinner</label><textarea name="dinner_note" placeholder="What did you eat?"><?=esc($today['dinner_note']??'')?></textarea><small>Guide: protein, carb, vegetables, healthy fat.</small></div>
          <div class="ch-field"><label>Water check-ins</label><input type="number" name="water_servings" min="0" max="30" value="<?=esc($today['water_servings']??0)?>"><small>Count your own usual cup/bottle. Needs vary; this does not prescribe an amount.</small></div>
          <div class="ch-field"><label>Movement</label><select name="movement_type"><option value="">Choose one</option><?php foreach(['Workout','Walk','Mobility','Sport','Other'] as $v):?><option <?=$v===($today['movement_type']??'')?'selected':''?>><?=esc($v)?></option><?php endforeach;?></select></div>
          <div class="ch-field"><label>Minutes</label><input type="number" name="movement_minutes" min="0" max="600" value="<?=esc($today['movement_minutes']??0)?>"></div>
          <div class="ch-field"><label>Steps (optional)</label><input type="number" name="steps" min="0" max="100000" value="<?=esc($today['steps']??0)?>"></div>
          <div class="ch-field full"><label>Optional product routine</label><div class="ch-checks">
            <?php foreach(['Morning label routine','With-meal label routine','Evening label routine'] as $p):?><label class="ch-check"><input type="checkbox" name="products[]" value="<?=esc($p)?>" <?=in_array($p,$products,true)?'checked':''?>><?=esc($p)?></label><?php endforeach;?>
          </div><small>No product is required. Use only as directed on the current label and check with a qualified professional when appropriate.</small></div>
          <div class="ch-field"><label>Personal development</label><textarea name="personal_development" placeholder="What did you read, learn, practice, or reflect on?"><?=esc($today['personal_development']??'')?></textarea></div>
          <div class="ch-field"><label>Daily gratitude</label><textarea name="gratitude" placeholder="Today I’m grateful for…"><?=esc($today['gratitude']??'')?></textarea></div>
          <div class="ch-field full"><label>What made today harder?</label><select name="friction_code"><option value="">Nothing to add</option><?php $fs=['time'=>'Not enough time','energy'=>'Low energy','food_access'=>'Food access or preparation','motivation'=>'Motivation','travel'=>'Travel or schedule','other'=>'Something else'];foreach($fs as $k=>$v):?><option value="<?=esc($k)?>" <?=$k===($today['friction_code']??'')?'selected':''?>><?=esc($v)?></option><?php endforeach;?></select></div>
        </div>
        <button class="ch-btn orange" type="submit" style="margin-top:20px">Save day <?=$day?></button>
      </form>
    </section>
  </div>
  <aside>
    <section class="ch-card"><h3>Your momentum</h3><div class="ch-statrow"><div class="ch-stat"><b><?=$completed?></b><span>days complete</span></div><div class="ch-stat"><b><?=$percent?>%</b><span>challenge</span></div><div class="ch-stat"><b><?=max(0,(int)$enrollment['duration_days']-$completed)?></b><span>days left</span></div></div><div class="ch-progress"><i style="width:<?=$percent?>%"></i></div><a class="ch-btn outline" style="color:var(--ch-blue);width:100%;margin-top:15px" href="/m/challenge-progress.php?e=<?=rawurlencode($enrollment['enrollment_ref'])?>">View all progress</a></section>
    <section class="ch-card"><h3>Food category guide</h3><p class="ch-muted">Build meals from foods that fit your needs and culture.</p><div class="ch-muted" style="display:grid;gap:10px;margin-top:13px"><div><b style="color:var(--ch-ink)">Proteins</b><br>Beans/lentils, eggs, fish, poultry, yogurt, other suitable choices.</div><div><b style="color:var(--ch-ink)">Vegetables + fruit</b><br>Leafy greens, broccoli, peppers, squash, berries, apples, citrus, other produce.</div><div><b style="color:var(--ch-ink)">Carbohydrates</b><br>Oats, quinoa, brown or wild rice, sweet potato, beans, other whole-food choices.</div><div><b style="color:var(--ch-ink)">Healthy fats</b><br>Avocado, olive oil, nuts, seeds, and other suitable choices.</div></div></section>
    <div class="ch-disclosure">This tracker is for education and accountability. It does not set a medical diet, water prescription, exercise prescription, or product recommendation.</div>
  </aside>
</div>
<?php challenge_dashboard_close();require_once __DIR__.'/inc/footer.php';?>
