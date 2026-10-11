<?php
require_once __DIR__.'/inc.php';
$db=db(); $token=(string)($_REQUEST['token']??''); $hash=hash('sha256',$token); $error=''; $done=false; $operator=null; $secret='';
if($db && preg_match('/^[a-f0-9]{64}$/',$token)){
  $stmt=$db->prepare("SELECT o.*,i.id invite_id FROM m_admin_operator_invites i JOIN m_admin_operators o ON o.operator_id=i.operator_id WHERE i.token_sha256=? AND i.used_at IS NULL AND i.cancelled_at IS NULL AND i.expires_at>NOW() AND o.status='invited' LIMIT 1");
  $stmt->bind_param('s',$hash);$stmt->execute();$operator=$stmt->get_result()->fetch_assoc();
  if($operator)$secret=totp_secret_decrypt((string)$operator['mfa_secret_encrypted']);
}
if($_SERVER['REQUEST_METHOD']==='POST'&&$operator){
  $password=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm']??'');$otp=(string)($_POST['mfa_code']??'');
  if(strlen($password)<12)$error='Use at least 12 characters for the password.';
  elseif(!hash_equals($password,$confirm))$error='Passwords do not match.';
  elseif($secret===''||!totp_verify($secret,$otp))$error='Authenticator code is incorrect.';
  else{
    try{$db->begin_transaction();$passwordHash=password_hash($password,PASSWORD_DEFAULT);$id=(string)$operator['operator_id'];
      $up=$db->prepare("UPDATE m_admin_operators SET password_hash=?,status='active',activated_at=NOW(),session_version=session_version+1 WHERE operator_id=? AND status='invited'");$up->bind_param('ss',$passwordHash,$id);$up->execute();if($up->affected_rows!==1)throw new RuntimeException('Activation was already used.');
      $inviteId=(int)$operator['invite_id'];$used=$db->prepare('UPDATE m_admin_operator_invites SET used_at=NOW() WHERE id=? AND used_at IS NULL AND cancelled_at IS NULL');$used->bind_param('i',$inviteId);$used->execute();if($used->affected_rows!==1)throw new RuntimeException('This invitation was withdrawn.');$db->commit();$done=true;
    }catch(Throwable $e){@$db->rollback();$error=$e->getMessage();}
  }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Activate operator · Upward</title><link rel="stylesheet" href="/m/inc/theme.css"></head><body class="adm adm-login"><div class="adm-login-wrap"><div class="adm-login-card"><div class="adm-login-brand">▲ UPWARD <small>Admin</small></div>
<?php if($done):?><h1>Account activated</h1><p>MFA is required on every login.</p><a class="btn" href="/m/admin/index.php">Sign in</a>
<?php elseif(!$operator||$secret===''):?><h1>Invitation unavailable</h1><div class="auth-alert">This invitation is invalid, expired, or already used.</div>
<?php else:?><h1>Secure your account</h1><p>Add this secret to an authenticator app for <b><?=esc($operator['email'])?></b>, then enter its six-digit code.</p><p><code style="overflow-wrap:anywhere"><?=esc($secret)?></code></p><?php if($error):?><div class="auth-alert"><?=esc($error)?></div><?php endif;?><form method="post"><input type="hidden" name="token" value="<?=esc($token)?>"><label class="field"><span>New password</span><input type="password" name="password" minlength="12" required></label><label class="field"><span>Confirm password</span><input type="password" name="confirm" minlength="12" required></label><label class="field"><span>Authenticator code</span><input name="mfa_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label><button class="btn">Activate account</button></form><?php endif;?></div></div></body></html>
