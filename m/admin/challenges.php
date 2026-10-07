<?php
require_once __DIR__.'/inc.php';admin_guard();require_once __DIR__.'/../inc/challenges.php';
$msg='';$err='';$canModerate=!admin_operator_auth_requested()||admin_role_allows(['admin','marketing']);
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok($_POST['csrf']??''))$err='Session expired.';
  elseif(!$canModerate)$err='Your role is read-only for challenge moderation.';
  else{
    $l=db();$do=$_POST['do']??'';$id=(int)($_POST['id']??0);$operator=admin_operator_id()?:'legacy-admin';
    if(in_array($do,['result_approve','result_reject','result_withdraw'],true)){
      $status=$do==='result_approve'?'approved':($do==='result_reject'?'rejected':'withdrawn');
      $public=$status==='approved'?1:0;$withdrawn=$status==='withdrawn'?'NOW()':'NULL';
      $st=mysqli_prepare($l,"UPDATE m_challenge_results SET moderation_status=?,public_opt_in=?,reviewed_by=?,reviewed_at=NOW(),withdrawn_at=".$withdrawn.",updated_at=NOW() WHERE id=?");
      mysqli_stmt_bind_param($st,'sisi',$status,$public,$operator,$id);mysqli_stmt_execute($st);$msg='Result updated.';
    }elseif(in_array($do,['post_publish','post_hide'],true)){
      $status=$do==='post_publish'?'published':'hidden';$st=mysqli_prepare($l,"UPDATE m_challenge_posts SET moderation_status=?,updated_at=NOW() WHERE id=?");
      mysqli_stmt_bind_param($st,'si',$status,$id);mysqli_stmt_execute($st);$msg='Post updated.';
    }elseif($do==='report_resolve'){
      $st=mysqli_prepare($l,"UPDATE m_challenge_reports SET status='resolved',reviewed_by=?,reviewed_at=NOW() WHERE id=?");
      mysqli_stmt_bind_param($st,'si',$operator,$id);mysqli_stmt_execute($st);$msg='Report resolved.';
    }
  }
}
$stats=[
  'Enrolled'=>a_scalar("SELECT COUNT(*) FROM m_challenge_enrollments"),
  'Active'=>a_scalar("SELECT COUNT(*) FROM m_challenge_enrollments WHERE status='active'"),
  'Daily check-ins'=>a_scalar("SELECT COUNT(*) FROM m_challenge_checkins"),
  'Community posts'=>a_scalar("SELECT COUNT(*) FROM m_challenge_posts"),
  'Pending results'=>a_scalar("SELECT COUNT(*) FROM m_challenge_results WHERE moderation_status='pending'"),
  'Open reports'=>a_scalar("SELECT COUNT(*) FROM m_challenge_reports WHERE status='open'"),
];
$results=a_rows("SELECT r.*,e.enrollment_ref,t.title FROM m_challenge_results r JOIN m_challenge_enrollments e ON e.id=r.enrollment_id JOIN m_challenge_templates t ON t.id=e.template_id WHERE r.moderation_status='pending' ORDER BY r.created_at ASC LIMIT 50");
$posts=a_rows("SELECT p.* FROM m_challenge_posts p WHERE p.moderation_status='pending' OR p.report_count>0 ORDER BY p.created_at DESC LIMIT 50");
$reports=a_rows("SELECT r.*,p.post_ref,p.body FROM m_challenge_reports r JOIN m_challenge_posts p ON p.id=r.post_id WHERE r.status='open' ORDER BY r.created_at ASC LIMIT 50");
admin_head('Challenges','challenges');admin_pagehead('Challenges','Enrollment, accountability, community safety, and public-result moderation.');
?>
<?php if($msg):?><div class="ch-alert" style="padding:10px;background:#edf6ef"><?=esc($msg)?></div><?php endif;?><?php if($err):?><div style="padding:10px;background:#fbece7;color:#943d29"><?=esc($err)?></div><?php endif;?>
<div class="dgrid"><?php foreach($stats as $label=>$value):?><div class="dstat"><div class="dlab"><?=esc($label)?></div><div class="dval"><?=number_format((int)$value)?></div></div><?php endforeach;?></div>
<div class="dcols">
  <section class="dpanel"><h3>Pending public results</h3><table class="dtable"><thead><tr><th>Participant</th><th>Result</th><th>Challenge</th><th>Action</th></tr></thead><tbody>
  <?php if(!$results):?><tr><td colspan="4">No pending results.</td></tr><?php endif;?>
  <?php foreach($results as $r):?><tr><td><b><?=esc($r['display_name'])?></b><br><small><?=esc($r['enrollment_ref'])?></small></td><td><?=number_format((float)$r['pounds_lost'],1)?> lb<br><?=number_format((float)$r['percent_lost'],1)?>% · <?= (int)$r['days_completed'] ?> days</td><td><?=esc($r['title'])?></td><td><?php if($canModerate):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button name="do" value="result_approve">Approve</button> <button name="do" value="result_reject">Reject</button></form><?php else:?>Read only<?php endif;?></td></tr><?php endforeach;?>
  </tbody></table></section>
  <section class="dpanel"><h3>Content requiring review</h3><table class="dtable"><thead><tr><th>Post</th><th>Signals</th><th>Action</th></tr></thead><tbody>
  <?php if(!$posts):?><tr><td colspan="3">No flagged posts.</td></tr><?php endif;?>
  <?php foreach($posts as $p):?><tr><td><b><?=esc($p['display_name'])?></b><br><?=esc(mb_substr($p['body'],0,180))?></td><td><?=a_pill($p['moderation_status'])?><br><?= (int)$p['report_count'] ?> report(s)</td><td><?php if($canModerate):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><button name="do" value="post_publish">Publish</button> <button name="do" value="post_hide">Hide</button></form><?php else:?>Read only<?php endif;?></td></tr><?php endforeach;?>
  </tbody></table></section>
</div>
<section class="dpanel" style="margin-top:18px"><h3>Open member reports</h3><table class="dtable"><thead><tr><th>Reason</th><th>Post</th><th>Detail</th><th>Action</th></tr></thead><tbody>
<?php if(!$reports):?><tr><td colspan="4">No open reports.</td></tr><?php endif;?>
<?php foreach($reports as $r):?><tr><td><?=esc($r['reason'])?></td><td><?=esc(mb_substr($r['body'],0,180))?></td><td><?=esc($r['detail'])?></td><td><?php if($canModerate):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button name="do" value="report_resolve">Resolve</button></form><?php else:?>Read only<?php endif;?></td></tr><?php endforeach;?>
</tbody></table></section>
<?php admin_foot();?>
