<?php
require_once __DIR__.'/inc.php';
admin_guard();
$db=db(); $msg=''; $error=''; $inviteUrl='';
$activeDb=(int)a_scalar("SELECT COUNT(*) FROM m_admin_operators WHERE status='active'",0);
$bootstrap=admin_operator_role()==='legacy' && $activeDb===0;
if(!$bootstrap && !admin_role_allows('admin')){http_response_code(403);exit('Admin role required.');}

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok($_POST['csrf']??''))$error='Session expired. Please retry.';
  elseif(!$db)$error='Database unavailable.';
  else{
    $act=(string)($_POST['act']??'');
    if($act==='invite'){
      $email=strtolower(trim((string)($_POST['email']??''))); $role=strtolower(trim((string)($_POST['role']??'')));
      $scope=substr(trim((string)($_POST['warehouse_scope']??'')),0,80);
      $roles=['viewer','support','fulfilment','stockist','finance','marketing','admin'];
      if(!filter_var($email,FILTER_VALIDATE_EMAIL))$error='Enter a valid operator email.';
      elseif(!in_array($role,$roles,true))$error='Select a valid role.';
      elseif($role==='stockist' && $scope==='')$error='Stockists require a warehouse scope.';
      else{
        try{
          $secret=totp_generate_secret(); $encrypted=totp_secret_encrypt($secret);
          if($encrypted==='')throw new RuntimeException('APP_SECRET must be at least 32 bytes before inviting operators.');
          $operatorId='OP-'.strtoupper(bin2hex(random_bytes(8))); $token=bin2hex(random_bytes(32)); $tokenHash=hash('sha256',$token);
          $invitedBy=admin_operator_id()?:'legacy-bootstrap';
          $db->begin_transaction();
          $stmt=$db->prepare("INSERT INTO m_admin_operators (operator_id,email,role,warehouse_scope,status,mfa_secret_encrypted,invited_by) VALUES (?,?,?,?,'invited',?,?)");
          $stmt->bind_param('ssssss',$operatorId,$email,$role,$scope,$encrypted,$invitedBy); $stmt->execute();
          $invite=$db->prepare("INSERT INTO m_admin_operator_invites (operator_id,token_sha256,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 48 HOUR))");
          $invite->bind_param('ss',$operatorId,$tokenHash); $invite->execute(); $db->commit();
          $inviteUrl=canonical_base_url().'/m/admin/activate.php?token='.rawurlencode($token);
          $msg='Invitation created. Copy the one-time link now; it expires in 48 hours.';
        }catch(Throwable $e){@$db->rollback();$error=$e->getMessage()===''?'Could not create invitation.':$e->getMessage();}
      }
    }elseif(in_array($act,['disable','revoke'],true)){
      $id=trim((string)($_POST['operator_id']??''));
      if($id===''||hash_equals($id,admin_operator_id()))$error='You cannot modify your own active session here.';
      elseif($act==='disable'){
        $stmt=$db->prepare("UPDATE m_admin_operators SET status='disabled',disabled_at=NOW(),session_version=session_version+1 WHERE operator_id=? AND status<>'disabled'");
        $stmt->bind_param('s',$id);$stmt->execute();$msg=$stmt->affected_rows===1?'Operator disabled and all sessions revoked.':'Operator was not changed.';
      }else{
        $stmt=$db->prepare("UPDATE m_admin_operators SET session_version=session_version+1 WHERE operator_id=? AND status='active'");
        $stmt->bind_param('s',$id);$stmt->execute();$msg=$stmt->affected_rows===1?'All operator sessions revoked.':'Operator was not changed.';
      }
    }
  }
}
$rows=a_rows("SELECT operator_id,email,role,warehouse_scope,status,invited_by,last_login_at,created_at FROM m_admin_operators ORDER BY id DESC");
admin_head('Admin users','admin-users'); admin_pagehead('Admin users','Invite named operators, require authenticator MFA, scope stockists, and revoke access.');
if($msg)echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>'; if($error)echo '<div class="auth-alert">'.esc($error).'</div>';
if($inviteUrl)echo '<div class="adm-panel"><b>One-time activation link</b><p style="overflow-wrap:anywhere"><code>'.esc($inviteUrl).'</code></p></div>';
?>
<div class="adm-panel"><h2 class="adm-panel-h">Invite operator</h2><form method="post" style="display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:.7rem;align-items:end">
<input type="hidden" name="csrf" value="<?=esc(csrf_token())?>"><input type="hidden" name="act" value="invite">
<label class="field"><span>Email</span><input type="email" name="email" required></label>
<label class="field"><span>Role</span><select name="role"><?php foreach(['viewer','support','fulfilment','stockist','finance','marketing','admin'] as $r)echo '<option>'.esc($r).'</option>';?></select></label>
<label class="field"><span>Warehouse scope</span><input name="warehouse_scope" maxlength="80" placeholder="LAGOS-01"></label><button class="btn btn-teal">Invite</button></form></div>
<div class="adm-panel"><h2 class="adm-panel-h">Database operators</h2><table class="adm-table"><tr><th>Email</th><th>Role / scope</th><th>Status</th><th>Last login</th><th>Control</th></tr>
<?php if(!$rows):?><tr><td colspan="5" class="adm-empty">No database operators yet.</td></tr><?php else:foreach($rows as $row):?><tr><td><?=esc($row['email'])?><br><span class="adm-muted"><?=esc($row['operator_id'])?></span></td><td><?=esc($row['role'])?><br><span class="adm-muted"><?=esc($row['warehouse_scope'])?></span></td><td><?=a_pill($row['status'])?></td><td><?=esc($row['last_login_at']?:'Never')?></td><td><?php if($row['status']==='active'&&!hash_equals($row['operator_id'],admin_operator_id())):?><form method="post" style="display:flex;gap:.4rem"><input type="hidden" name="csrf" value="<?=esc(csrf_token())?>"><input type="hidden" name="operator_id" value="<?=esc($row['operator_id'])?>"><button class="btn btn-out" name="act" value="revoke">Revoke sessions</button><button class="btn btn-out" name="act" value="disable">Disable</button></form><?php endif;?></td></tr><?php endforeach;endif;?></table></div>
<?php admin_foot();
