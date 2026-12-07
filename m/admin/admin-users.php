<?php
/* Admin users: invite named operators (authenticator MFA required), resend or cancel an
   invitation, re-invite a disabled email, change roles, revoke sessions, disable, and the
   optional per-page permissions and country scope of the original sub-admin screen.
   Teams: a named group (for example "Shipping - Nigeria") with a role, pages and countries;
   a person on a team takes its access, and editing the team changes its members' access.
   Every change is recorded in the audit trail (Admin > Audit log). */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/members.php';
$db=db(); $msg=''; $error=''; $inviteUrl='';
$activeDb=(int)a_scalar("SELECT COUNT(*) FROM m_admin_operators WHERE status='active'",0);
$bootstrap=admin_operator_role()==='legacy' && $activeDb===0;
if(!$bootstrap && !admin_role_allows('admin')){http_response_code(403);exit('Admin role required.');}
$actor=admin_operator_id()?:'legacy-bootstrap';
$roles=MEMBERS_OPERATOR_ROLES;
$selectable=members_operator_selectable_pages(a_nav_sections());
$selectableFlat=[];foreach($selectable as $items)foreach($items as $script=>$label)$selectableFlat[]=$script;

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok($_POST['csrf']??''))$error='Session expired. Please retry.';
  elseif(!$db)$error='Database unavailable.';
  else{
    $act=(string)($_POST['act']??'');
    $id=trim((string)($_POST['operator_id']??''));
    if($act==='invite'){
      $inviteTeam=(int)($_POST['team_id']??0);$team=$inviteTeam>0?members_team_get($db,$inviteTeam):null;
      if($inviteTeam>0&&(!$team||$team['status']!=='active'))$error='Team not found.';
      else{
        /* invited into a team: the team's role and warehouse, then its pages and countries once the person exists */
        [$ok,$out,$url]=members_operator_invite($db,(string)($_POST['email']??''),$team?(string)$team['role']:(string)($_POST['role']??''),$team?(string)$team['warehouse_scope']:(string)($_POST['warehouse_scope']??''),$actor);
        if($ok){
          $msg=$out;$inviteUrl=$url;
          if($team){
            $found=$db->prepare('SELECT operator_id FROM m_admin_operators WHERE email=? LIMIT 1');$invEmail=strtolower(trim((string)($_POST['email']??'')));$found->bind_param('s',$invEmail);$found->execute();
            [$okTeam,$outTeam]=members_team_assign($db,(string)(($found->get_result()->fetch_row()?:[''])[0]),(int)$team['id'],$actor);
            if($okTeam)$msg.=' '.$outTeam;else $error=$outTeam;
          }
        }else $error=$out;
      }
    }elseif($act==='team_save'){
      [$ok,$out]=members_team_save($db,(int)($_POST['team_id']??0),$_POST,$selectableFlat,$actor); if($ok)$msg=$out; else $error=$out;
    }elseif($act==='team_archive'){
      [$ok,$out]=members_team_archive($db,(int)($_POST['team_id']??0),$actor); if($ok)$msg=$out; else $error=$out;
    }elseif($act==='team_assign'){
      [$ok,$out]=members_team_assign($db,$id,(int)($_POST['team_id']??0),$actor); if($ok)$msg=$out; else $error=$out;
    }elseif($act==='resend'){
      [$ok,$out,$url]=members_operator_resend_invite($db,$id,$actor);
      if($ok){$msg=$out;$inviteUrl=$url;}else $error=$out;
    }elseif($act==='cancel'){
      [$ok,$out]=members_operator_cancel_invite($db,$id,$actor); if($ok)$msg=$out; else $error=$out;
    }elseif($act==='role'){
      [$ok,$out]=members_operator_set_role($db,$id,(string)($_POST['role']??''),(string)($_POST['warehouse_scope']??''),$actor); if($ok)$msg=$out; else $error=$out;
    }elseif($act==='access'){
      [$ok,$out]=members_operator_access_save($db,$id,(array)($_POST['pages']??[]),(array)($_POST['countries']??[]),$selectableFlat,$actor); if($ok)$msg=$out; else $error=$out;
    }elseif(in_array($act,['disable','revoke'],true)){
      [$ok,$out]=members_operator_disable_check($db,$id,$act==='disable',$actor);
      if(!$ok)$error=$out;
      else{
        try{
          $db->begin_transaction();
          if($act==='disable'){
            $stmt=$db->prepare("UPDATE m_admin_operators SET status='disabled',disabled_at=NOW(),session_version=session_version+1 WHERE operator_id=? AND status IN ('active','invited')");
            $stmt->bind_param('s',$id);$stmt->execute();
            if($stmt->affected_rows!==1)throw new RuntimeException('Operator was not changed.');
            $cancel=$db->prepare('UPDATE m_admin_operator_invites SET cancelled_at=NOW() WHERE operator_id=? AND used_at IS NULL AND cancelled_at IS NULL');
            $cancel->bind_param('s',$id);$cancel->execute();
            members_audit($db,'operator',$id,'disabled',[],'Operator disabled',$actor);
            $msg='Operator disabled and all sessions revoked.';
          }else{
            $stmt=$db->prepare("UPDATE m_admin_operators SET session_version=session_version+1 WHERE operator_id=? AND status='active'");
            $stmt->bind_param('s',$id);$stmt->execute();
            if($stmt->affected_rows!==1)throw new RuntimeException('Operator was not changed.');
            members_audit($db,'operator',$id,'sessions_revoked',[],'Sessions revoked',$actor);
            $msg='All operator sessions revoked.';
          }
          $db->commit();
        }catch(Throwable $e){$db->rollback();$error=$e->getMessage()?:'Operator was not changed.';}
      }
    }else $error='Unknown action.';
  }
}
$teamsReady=$db&&members_team_ready($db);
$rows=a_rows("SELECT operator_id,email,role,warehouse_scope,status,invited_by,last_login_at,created_at,page_permissions,country_scope".($teamsReady?',team_id':'')." FROM m_admin_operators ORDER BY FIELD(status,'active','invited','disabled','cancelled'),id DESC");
$editId=trim((string)($_GET['access']??''));
$editRow=null;foreach($rows as $row)if($editId!==''&&hash_equals($row['operator_id'],$editId))$editRow=$row;
$countries=countries_all();
$teams=$teamsReady?members_teams($db):[];
$teamNames=[];foreach($teams as $t)$teamNames[(int)$t['id']]=(string)$t['name'];
$teamEdit=null;$teamEditId=(int)($_GET['team']??0);foreach($teams as $t)if($teamEditId>0&&(int)$t['id']===$teamEditId)$teamEdit=$t;
$teamPages=$teamEdit?members_operator_pages(['page_permissions'=>(string)$teamEdit['page_permissions']]):[];
$teamCountries=$teamEdit?members_clean_countries(explode(',',(string)$teamEdit['country_scope'])):[];
admin_head('Admin users','admin-users'); echo members_admin_styles(); admin_pagehead('Admin users','Invite named operators, require authenticator MFA, set roles, teams, page permissions and country scope, and revoke access.');
if(admin_session_setup_only())echo '<div class="auth-alert" role="status">'.esc(admin_password_only_notice()).'</div>';
if($msg)echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>'; if($error)echo '<div class="auth-alert">'.esc($error).'</div>';
if($inviteUrl)echo '<div class="adm-panel"><b>One-time activation link</b><p style="overflow-wrap:anywhere"><code>'.esc($inviteUrl).'</code></p><p class="mnote">Send it to the operator yourself. It works once, expires in 48 hours, and asks them to set a password and add an authenticator.</p></div>';
?>
<div class="adm-panel"><h2 class="adm-panel-h">Invite operator</h2><form method="post" style="display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:.7rem;align-items:end">
<input type="hidden" name="csrf" value="<?=esc(csrf_token())?>"><input type="hidden" name="act" value="invite">
<label class="field"><span>Email</span><input type="email" name="email" required></label>
<label class="field"><span>Role</span><select name="role"><?php foreach($roles as $r)echo '<option>'.esc($r).'</option>';?></select></label>
<label class="field"><span>Warehouse scope (required for stockist)</span><input name="warehouse_scope" maxlength="80" placeholder="LAGOS-01"></label><button class="btn btn-teal">Invite</button>
<?php if($teams):?><label class="field" style="grid-column:1/3"><span>Or invite into a team (its role, pages and countries)</span><select name="team_id"><option value="0">No team: use the role above</option><?php foreach($teams as $t):?><option value="<?=(int)$t['id']?>"><?=esc($t['name'].' ('.$t['role'].')')?></option><?php endforeach;?></select></label><?php endif;?></form>
<p class="mnote">A disabled or canceled email can be invited again here; it starts over with no password, a new authenticator and default page access.</p></div>

<?php if($teamsReady): ?>
<div class="adm-panel" id="teams"><h2 class="adm-panel-h">Teams</h2>
<p class="adm-muted" style="margin-bottom:.6rem">A team is a department or unit, for example "Shipping - Nigeria" or "Commission team": a role, the pages of that role it may open and the countries it covers. Everyone on a team gets exactly that access, and editing the team changes it for all of them. The admin role is never a team role, so Switches, Admin users and the other admin-only pages stay with admins.</p>
<table class="adm-table"><tr><th>Team</th><th>Role</th><th>Pages</th><th>Countries</th><th>People</th><th>Control</th></tr>
<?php if(!$teams):?><tr><td colspan="6" class="adm-empty">No teams yet. Create one below.</td></tr><?php else:foreach($teams as $t): $tp=members_operator_pages(['page_permissions'=>(string)$t['page_permissions']]); ?><tr>
<td><b><?=esc($t['name'])?></b></td><td><?=esc($t['role'])?><?=$t['warehouse_scope']!==''?'<br><span class="adm-muted">'.esc($t['warehouse_scope']).'</span>':''?></td>
<td><span class="adm-muted"><?=$tp?esc(count($tp).' page'.(count($tp)===1?'':'s')):'All role pages'?></span></td><td><span class="adm-muted"><?=esc($t['country_scope']!==''?$t['country_scope']:'All countries')?></span></td>
<td><?=(int)$t['members']?></td>
<td><a class="adm-link" href="/m/admin/admin-users.php?team=<?=(int)$t['id']?>#team-form">Edit team</a><?php if((int)$t['members']===0):?>
<form method="post" style="display:inline;margin-left:.4rem"><input type="hidden" name="csrf" value="<?=esc(csrf_token())?>"><input type="hidden" name="act" value="team_archive"><input type="hidden" name="team_id" value="<?=(int)$t['id']?>"><button class="btn btn-out">Archive</button></form><?php endif;?></td></tr><?php endforeach;endif;?></table>
<form method="post" id="team-form" style="margin-top:1rem"><input type="hidden" name="csrf" value="<?=esc(csrf_token())?>"><input type="hidden" name="act" value="team_save"><input type="hidden" name="team_id" value="<?=$teamEdit?(int)$teamEdit['id']:0?>">
<h3 class="dsec-label"><?=$teamEdit?'Edit team '.esc($teamEdit['name']):'New team'?></h3>
<div style="display:grid;grid-template-columns:2fr 1fr 1fr;gap:.7rem;align-items:end">
<label class="field"><span>Name</span><input name="name" maxlength="120" required value="<?=esc($teamEdit['name']??'')?>" placeholder="Shipping - Nigeria"></label>
<label class="field"><span>Role</span><select name="role"><?php foreach(MEMBERS_TEAM_ROLES as $r):?><option<?=($teamEdit['role']??'')===$r?' selected':''?>><?=esc($r)?></option><?php endforeach;?></select></label>
<label class="field"><span>Warehouse scope (stockist teams)</span><input name="warehouse_scope" maxlength="80" value="<?=esc($teamEdit['warehouse_scope']??'')?>" placeholder="LAGOS-01"></label></div>
<p class="adm-muted" style="margin:.7rem 0 .4rem">Pages: tick nothing for every page the role allows. A page the role does not allow is dropped when you save, so a team is never wider than its role.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.4rem 1.2rem;margin-bottom:1rem">
<?php foreach($selectable as $section=>$items):?><div><div class="dsec-label" style="margin:.6rem 0 .3rem"><?=esc($section)?></div>
<?php foreach($items as $script=>$label):?><label style="display:block;font-size:.86rem;margin:.15rem 0"><input type="checkbox" name="pages[]" value="<?=esc($script)?>"<?=in_array($script,$teamPages,true)?' checked':''?>> <?=esc($label)?><?php if($teamEdit&&!admin_operator_route_allowed($script,(string)$teamEdit['role'])):?> <span class="adm-muted">(role does not allow)</span><?php endif;?></label><?php endforeach;?></div><?php endforeach;?>
</div>
<p class="adm-muted" style="margin-bottom:.4rem">Countries: tick nothing for all countries. A team limited to some countries sees only their orders, payments, refunds, returns, payouts, commissions, Smartships and Brand Partners, on every page and in every download.</p>
<div style="display:flex;flex-wrap:wrap;gap:.4rem 1.2rem;margin-bottom:1rem"><?php foreach($countries as $code=>$country):?><label style="font-size:.86rem"><input type="checkbox" name="countries[]" value="<?=esc($code)?>"<?=in_array($code,$teamCountries,true)?' checked':''?>> <?=esc($country['name'])?> (<?=esc($code)?>)</label><?php endforeach;?></div>
<div style="display:flex;gap:.5rem"><button class="btn btn-teal"><?=$teamEdit?'Save team':'Create team'?></button><?php if($teamEdit):?><a class="btn btn-out" href="/m/admin/admin-users.php#teams">Close</a><?php endif;?></div>
</form></div>
<?php endif; ?>

<?php if($editRow): $pages=members_operator_pages($editRow); $scope=members_clean_countries(explode(',',(string)$editRow['country_scope'])); $editTeam=(int)($editRow['team_id']??0); ?>
<div class="adm-panel"><h2 class="adm-panel-h">Page permissions and countries for <?=esc($editRow['email'])?></h2>
<?php if($editTeam>0&&isset($teamNames[$editTeam])):?><p class="adm-note">This person is on the team <b><?=esc($teamNames[$editTeam])?></b>, so their role, pages and countries come from the team (<?=esc($editRow['role'])?>, <?=$pages?esc(count($pages).' page'.(count($pages)===1?'':'s')):'all role pages'?>, <?=esc($editRow['country_scope']!==''?$editRow['country_scope']:'all countries')?>). <a class="adm-link" href="/m/admin/admin-users.php?team=<?=$editTeam?>#team-form">Edit the team</a>, or take them off it in the list below to set their access person by person.</p><p><a class="btn btn-out" href="/m/admin/admin-users.php">Close</a></p></div>
<?php else: ?>
<?php if($editRow['role']==='admin'):?><p class="adm-note">This operator has the admin role, which always opens every page. A page list only takes effect for other roles.</p><?php endif;?>
<form method="post"><input type="hidden" name="csrf" value="<?=esc(csrf_token())?>"><input type="hidden" name="act" value="access"><input type="hidden" name="operator_id" value="<?=esc($editRow['operator_id'])?>">
<p class="adm-muted" style="margin-bottom:.6rem">Tick nothing to keep every page the <b><?=esc($editRow['role'])?></b> role allows. Ticked pages narrow access further; a page the role does not allow stays closed even if ticked. Dashboard is always available.</p>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.4rem 1.2rem;margin-bottom:1rem">
<?php foreach($selectable as $section=>$items):?><div><div class="dsec-label" style="margin:.6rem 0 .3rem"><?=esc($section)?></div>
<?php foreach($items as $script=>$label):?><label style="display:block;font-size:.86rem;margin:.15rem 0"><input type="checkbox" name="pages[]" value="<?=esc($script)?>"<?=in_array($script,$pages,true)?' checked':''?>> <?=esc($label)?> <span class="adm-muted"><?=admin_operator_route_allowed($script,$editRow['role'])?'':'(role does not allow)'?></span></label><?php endforeach;?></div><?php endforeach;?>
</div>
<div class="dsec-label">Countries</div>
<p class="adm-muted" style="margin-bottom:.4rem">Check nothing for all countries. A scoped operator sees only Brand Partners recorded in these countries.</p>
<div style="display:flex;flex-wrap:wrap;gap:.4rem 1.2rem;margin-bottom:1rem"><?php foreach($countries as $code=>$country):?><label style="font-size:.86rem"><input type="checkbox" name="countries[]" value="<?=esc($code)?>"<?=in_array($code,$scope,true)?' checked':''?>> <?=esc($country['name'])?> (<?=esc($code)?>)</label><?php endforeach;?><?php if(!$countries):?><span class="adm-muted">No countries set up yet.</span><?php endif;?></div>
<div style="display:flex;gap:.5rem"><button class="btn btn-teal">Save access</button><a class="btn btn-out" href="/m/admin/admin-users.php">Close</a></div>
</form></div>
<?php endif;?>
<?php endif;?>

<div class="adm-panel"><h2 class="adm-panel-h">Database operators</h2><table class="adm-table"><tr><th>Email</th><th>Role / scope</th><th>Access</th><th>Status</th><th>Last login</th><th>Control</th></tr>
<?php if(!$rows):?><tr><td colspan="6" class="adm-empty">No database operators yet.</td></tr><?php else:foreach($rows as $row): $self=hash_equals($row['operator_id'],admin_operator_id()); $rowPages=members_operator_pages($row); ?><tr>
<td><?=esc($row['email'])?><br><span class="adm-muted"><?=esc($row['operator_id'])?></span></td>
<td><?=esc($row['role'])?><br><span class="adm-muted"><?=esc($row['warehouse_scope'])?></span></td>
<td><?php $rowTeam=(int)($row['team_id']??0); if($rowTeam>0&&isset($teamNames[$rowTeam])):?><span class="apill ok">Team: <?=esc($teamNames[$rowTeam])?></span><br><?php endif;?><span class="adm-muted"><?=$rowPages?esc(count($rowPages).' page'.(count($rowPages)===1?'':'s')):'All role pages'?> · <?=esc($row['country_scope']!==''?$row['country_scope']:'All countries')?></span><?php if(in_array($row['status'],['active','invited'],true)):?><br><a class="adm-link" href="/m/admin/admin-users.php?access=<?=rawurlencode($row['operator_id'])?>">Edit access</a>
  <?php if($teams&&!$self):?><form method="post" style="display:flex;gap:.3rem;flex-wrap:wrap;margin-top:.3rem"><input type="hidden" name="csrf" value="<?=esc(csrf_token())?>"><input type="hidden" name="act" value="team_assign"><input type="hidden" name="operator_id" value="<?=esc($row['operator_id'])?>"><select name="team_id" style="border:1px solid var(--line);border-radius:8px;padding:.3rem"><option value="0"><?=$rowTeam>0?'Take off the team':'No team'?></option><?php foreach($teams as $t):?><option value="<?=(int)$t['id']?>"<?=$rowTeam===(int)$t['id']?' selected':''?>><?=esc($t['name'])?></option><?php endforeach;?></select><button class="btn btn-out">Set team</button></form><?php endif;?>
<?php endif;?></td>
<td><?=a_pill($row['status'])?></td><td><?=esc($row['last_login_at']?:'Never')?></td>
<td><?php if($self):?><span class="adm-muted">You</span><?php else:?>
  <?php if(in_array($row['status'],['active','invited'],true)&&!(($row['team_id']??0)>0&&isset($teamNames[(int)$row['team_id']]))):?>
  <form method="post" style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.4rem"><input type="hidden" name="csrf" value="<?=esc(csrf_token())?>"><input type="hidden" name="operator_id" value="<?=esc($row['operator_id'])?>"><input type="hidden" name="act" value="role">
    <select name="role" style="border:1px solid var(--line);border-radius:8px;padding:.35rem"><?php foreach($roles as $r):?><option<?=$r===$row['role']?' selected':''?>><?=esc($r)?></option><?php endforeach;?></select>
    <input name="warehouse_scope" value="<?=esc($row['warehouse_scope'])?>" maxlength="80" placeholder="Warehouse" style="border:1px solid var(--line);border-radius:8px;padding:.35rem;width:110px"><button class="btn btn-out">Change role</button></form>
  <?php endif;?>
  <form method="post" style="display:flex;gap:.4rem;flex-wrap:wrap"><input type="hidden" name="csrf" value="<?=esc(csrf_token())?>"><input type="hidden" name="operator_id" value="<?=esc($row['operator_id'])?>">
  <?php if($row['status']==='active'):?><button class="btn btn-out" name="act" value="revoke">Revoke sessions</button><button class="btn btn-out" name="act" value="disable">Disable</button>
  <?php elseif($row['status']==='invited'):?><button class="btn btn-out" name="act" value="resend">Resend invite</button><button class="btn btn-out" name="act" value="cancel">Cancel invite</button>
  <?php else:?><input type="hidden" name="email" value="<?=esc($row['email'])?>"><input type="hidden" name="role" value="<?=esc($row['role'])?>"><input type="hidden" name="warehouse_scope" value="<?=esc($row['warehouse_scope'])?>"><button class="btn btn-out" name="act" value="invite">Re-invite as <?=esc($row['role'])?></button><?php endif;?>
  </form>
<?php endif;?></td></tr><?php endforeach;endif;?></table>
<p class="mnote">Role changes end that operator's sessions so the new role applies at their next sign-in; so does a team whose role changes. Page and country changes apply at once. Operators configured in ADMIN_OPERATORS_JSON are managed in the environment, not here. Every change here is listed in <a class="adm-link" href="/m/admin/audit.php">Admin &gt; Audit log</a>.</p></div>
<?php admin_foot();
