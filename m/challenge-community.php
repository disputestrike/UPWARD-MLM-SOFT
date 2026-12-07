<?php
$PTITLE='Challenge Community';$ACTIVE='challenges';$EXTRA_CSS='/m/inc/challenge.css?v='.(int)@filemtime(__DIR__.'/inc/challenge.css');
require_once __DIR__.'/inc/challenges.php';require_once __DIR__.'/inc/challenge-ui.php';
challenge_require_login('/m/challenge-community.php');
$u=current_user();$ref=$_GET['e']??($_POST['e']??'');$enrollment=$ref?challenge_enrollment($ref,$u['user_id']):challenge_current_enrollment($u['user_id']);
if(!$enrollment){header('Location:/m/challenges.php');exit;}
$msg='';$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok($_POST['csrf']??''))$err='Your session expired. Please try again.';
  else{
    $do=$_POST['do']??'';
    if($do==='post')[$ok,$text]=challenge_add_post($enrollment,$_POST['body']??'',$_POST['post_type']??'update');
    elseif($do==='buddy')[$ok,$text]=challenge_buddy_action($enrollment,$_POST['email']??'',0);
    elseif($do==='buddy_accept')[$ok,$text]=challenge_buddy_action($enrollment,'',(int)($_POST['buddy_id']??0));
    else[$ok,$text]=challenge_post_action($enrollment,$do,(int)($_POST['post_id']??0),$_POST);
    $ok?$msg=$text:$err=$text;
  }
}
$feed=challenge_feed($enrollment);$buddies=challenge_buddies($enrollment);
require_once __DIR__.'/inc/header.php';challenge_dashboard_open($enrollment,'community');
?>
<div class="ch-top"><div><div class="ch-eyebrow" style="color:var(--ch-orange)">Your accountability circle</div><h1>We keep showing up together.</h1><p><?=esc($enrollment['cohort_title'])?> · visible only to enrolled participants.</p></div></div>
<?php if($msg):?><div class="ch-alert"><?=esc($msg)?></div><?php endif;?><?php if($err):?><div class="ch-alert bad"><?=esc($err)?></div><?php endif;?>
<div class="ch-grid">
  <div>
    <section class="ch-card ch-feed-form">
      <h2>What’s happening today?</h2><p class="ch-muted">Share a win, ask a question, or tell the group what kind of accountability you need.</p>
      <?php if(challenge_community_enabled()):?>
      <form method="post" style="margin-top:16px"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="do" value="post">
        <textarea name="body" maxlength="1600" placeholder="Example: I got my walk in even though today was busy. My plan for dinner is…"></textarea>
        <div style="display:flex;justify-content:space-between;gap:10px;align-items:center;margin-top:10px"><select name="post_type" style="border:1px solid #ddd8ce;border-radius:999px;padding:9px 12px"><option value="update">Daily update</option><option value="win">Celebrate a win</option><option value="question">Ask the group</option><option value="chat">Quick chat</option></select><button class="ch-btn orange" type="submit">Post to cohort</button></div>
      </form>
      <?php else:?><div class="ch-alert warn">Community posting is temporarily paused. Your private tracker remains available.</div><?php endif;?>
    </section>
    <section class="ch-card">
      <h2>Cohort feed</h2>
      <?php if(!$feed):?><div style="text-align:center;padding:38px 10px"><h3>Be the first to check in.</h3><p class="ch-muted">This group starts with one honest update.</p></div><?php endif;?>
      <?php foreach($feed as $post):?>
      <article class="ch-post">
        <div class="ch-post-head"><div class="ch-author"><div class="ch-avatar"><?=esc(challenge_initials($post['display_name']))?></div><div><b><?=esc($post['display_name'])?></b><br><span><?=esc(ucfirst($post['post_type']))?></span></div></div><span class="ch-time"><?=esc(challenge_relative_time($post['created_at']))?></span></div>
        <div class="ch-post-body"><?=esc($post['body'])?></div>
        <div class="ch-post-actions">
          <form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="post_id" value="<?=(int)$post['id']?>"><button class="ch-linkbtn" name="do" value="react" type="submit">↗ Lift <?= (int)$post['reaction_count'] ?></button></form>
          <?php if(!hash_equals((string)$enrollment['user_id'],(string)$post['user_id'])):?>
          <form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="post_id" value="<?=(int)$post['id']?>"><button class="ch-linkbtn" name="do" value="mute" type="submit">Mute</button><button class="ch-linkbtn" name="do" value="block" type="submit">Block</button><button class="ch-linkbtn" name="do" value="report" type="submit">Report</button><input type="hidden" name="reason" value="other"></form>
          <?php endif;?>
        </div>
        <?php foreach($post['comments'] as $c):?><div class="ch-comment"><b><?=esc($c['display_name'])?></b> <?=esc($c['body'])?></div><?php endforeach;?>
        <form method="post" class="ch-comment-form"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="post_id" value="<?=(int)$post['id']?>"><input name="body" maxlength="800" placeholder="Add encouragement or a helpful reply" required><button class="ch-linkbtn" name="do" value="comment">Reply</button></form>
      </article>
      <?php endforeach;?>
    </section>
  </div>
  <aside>
    <section class="ch-card"><h3>Accountability buddy</h3><p class="ch-muted">Connect with someone already enrolled in this cohort. Only their challenge display name appears here.</p>
      <?php foreach($buddies as $b):?><div style="border-top:1px solid #eee8dd;padding:11px 0;font-size:.8rem"><b><?=esc($b['buddy_name']?:'Challenge participant')?></b> · <?=esc($b['status'])?><?php if($b['status']==='pending'&&!empty($b['incoming'])):?><form method="post" style="margin-top:7px"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="do" value="buddy_accept"><input type="hidden" name="buddy_id" value="<?=(int)$b['id']?>"><button class="ch-linkbtn">Accept</button></form><?php endif;?></div><?php endforeach;?>
      <form method="post" style="margin-top:14px"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="e" value="<?=esc($enrollment['enrollment_ref'])?>"><input type="hidden" name="do" value="buddy"><div class="ch-field"><label>Buddy’s account email</label><input type="email" name="email" required></div><button class="ch-btn dark" style="width:100%;margin-top:10px" type="submit">Invite buddy</button></form>
    </section>
    <section class="ch-card"><h3>Community promise</h3><div class="ch-muted" style="display:grid;gap:9px"><span>Be encouraging, not prescriptive.</span><span>No medical, guaranteed result, or product-causation claims.</span><span>No harassment, spam, or recruiting pressure.</span><span>Report concerns; mute or block anyone you do not want to see.</span></div><a href="/m/legal.php?doc=challenge-terms" style="display:inline-block;margin-top:14px;color:var(--ch-blue);font-weight:700;font-size:.78rem">Read all community rules →</a></section>
    <div class="ch-disclosure">If you believe someone is in immediate danger, contact local emergency services. The community feed is not monitored as a crisis or medical service.</div>
  </aside>
</div>
<?php challenge_dashboard_close();require_once __DIR__.'/inc/footer.php';?>
