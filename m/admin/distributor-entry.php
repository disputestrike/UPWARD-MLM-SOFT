<?php
declare(strict_types=1);
/* Add a Brand Partner from the admin: sponsor, placement (exact parent and leg, or the
   original's Auto Placement), country, and optionally the Business Center activation email. */
require_once __DIR__.'/inc.php';
admin_guard();
if(admin_operator_auth_requested()&&admin_operator_role()!=='admin'){http_response_code(403);exit('Admin role required.');}
require_once __DIR__.'/../inc/members.php';
require_once __DIR__.'/../inc/person_auth.php';
members_page_guard();
$db=db();
$error='';$message='';$created='';
$form=['member_id'=>'','email'=>'','name'=>'','phone'=>'','sponsor_id'=>'','parent_id'=>'','leg'=>'L','placement'=>'auto','country_code'=>'','send_activation'=>'1'];
if($_SERVER['REQUEST_METHOD']==='POST'){
  foreach($form as $key=>$default)$form[$key]=trim((string)($_POST[$key]??($key==='send_activation'?'':$default)));
  $form['sponsor_id']=strtoupper($form['sponsor_id']);$form['parent_id']=strtoupper($form['parent_id']);
  if(!csrf_ok($_POST['csrf']??''))$error='Your session expired. Please retry.';
  elseif(!$db)$error='Database unavailable.';
  elseif($form['country_code']!==''&&!members_valid_country($db,$form['country_code']))$error='Choose a country from Countries & rates.';
  elseif($form['country_code']!==''&&function_exists('country_mlm')&&!country_mlm($form['country_code']))$error='The Brand Partner program is not switched on for that country (Countries & rates). People there buy retail.';
  else{
    [$ok,$result]=network_enroll_distributor($db,$form,members_operator());
    if($ok){
      $created=$result;
      $message='Brand Partner '.$result.' created with sponsor and placement paths.';
      if($form['send_activation']==='1'){
        $message.=business_claim_request($result,$form['email'])?' A Business Center activation email was queued.':' The activation email could not be queued; send it from the Business Center sign-in page.';
      }
      $form=['member_id'=>'','email'=>'','name'=>'','phone'=>'','sponsor_id'=>$form['sponsor_id'],'parent_id'=>'','leg'=>'L','placement'=>$form['placement'],'country_code'=>$form['country_code'],'send_activation'=>'1'];
    }else $error=$result;
  }
}
$lookup=trim((string)($_GET['find']??''));
$matches=$lookup!==''&&$db?member_find($db,$lookup,15):[];
$preview=null;
if($db&&$form['sponsor_id']!==''&&$form['placement']!=='manual'){
  try{$preview=network_auto_place($db,$form['sponsor_id'],['auto'=>'auto','auto_L'=>'L','auto_R'=>'R'][$form['placement']]??'auto');}catch(Throwable $e){$preview=null;}
}
$countries=countries_all(true);
$input='width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px';
admin_head('Add Brand Partner','distributor-entry');
admin_pagehead('Add Brand Partner','Creates a Brand Partner with sponsor and binary placement. Sponsor and placement closure paths are added in one transaction; existing members are never moved by this form.');
?>
<?php if($message): ?><div class="auth-alert adm-ok"><?= esc($message) ?> <?php if($created!==''): ?><a href="/m/admin/member.php?id=<?= rawurlencode($created) ?>">Open the record</a><?php endif; ?></div><?php endif; ?><?php if($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
<div class="adm-cols">
<div class="adm-panel"><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
  <div class="adm-cols" style="margin-bottom:0"><div><label>Member ID (optional; generated if blank)</label><input name="member_id" value="<?= esc($form['member_id']) ?>" style="<?= $input ?>"></div><div><label>Email</label><input name="email" type="email" required value="<?= esc($form['email']) ?>" style="<?= $input ?>"></div></div>
  <div class="adm-cols" style="margin-bottom:0"><div><label>Full name</label><input name="name" required value="<?= esc($form['name']) ?>" style="<?= $input ?>"></div><div><label>Phone</label><input name="phone" value="<?= esc($form['phone']) ?>" style="<?= $input ?>"></div></div>
  <div class="adm-cols" style="margin-bottom:0"><div><label>Sponsor member ID</label><input name="sponsor_id" required value="<?= esc($form['sponsor_id']) ?>" style="<?= $input ?>"></div>
    <div><label>Country</label><select name="country_code" style="<?= $input ?>"><option value="">Not recorded</option><?php foreach($countries as $code=>$country): ?><option value="<?= esc($code) ?>"<?= $form['country_code']===$code?' selected':'' ?>><?= esc($country['name']) ?></option><?php endforeach; ?></select></div></div>
  <div class="adm-cols" style="margin-bottom:0"><div><label>Placement</label><select name="placement" style="<?= $input ?>">
      <?php foreach(['auto'=>'Automatic: weaker leg under the sponsor','auto_L'=>'Automatic: outermost left under the sponsor','auto_R'=>'Automatic: outermost right under the sponsor','manual'=>'Exact parent and leg (below)'] as $value=>$label): ?><option value="<?= esc($value) ?>"<?= $form['placement']===$value?' selected':'' ?>><?= esc($label) ?></option><?php endforeach; ?></select></div>
    <div><label>Exact binary parent (for exact placement)</label><input name="parent_id" value="<?= esc($form['parent_id']) ?>" style="<?= $input ?>"></div></div>
  <div style="margin-top:12px"><label>Exact leg</label><select name="leg" style="width:180px;padding:.65rem;border:1px solid var(--line);border-radius:8px"><option value="L"<?= $form['leg']==='L'?' selected':'' ?>>Left</option><option value="R"<?= $form['leg']==='R'?' selected':'' ?>>Right</option></select></div>
  <label style="display:block;margin-top:12px"><input type="checkbox" name="send_activation" value="1"<?= $form['send_activation']==='1'?' checked':'' ?>> Email the Business Center activation link</label>
  <?php if($preview): ?><p class="adm-note" style="margin-top:10px">The next automatic placement under this sponsor would use the <?= $preview[1]==='L'?'left':'right' ?> slot under <?= esc($preview[0]) ?>.</p><?php endif; ?>
  <p class="adm-muted" style="margin:14px 0">With exact placement the chosen leg must be empty. Automatic placement finds the outermost open slot, as the original software did.</p><button class="btn btn-teal" type="submit">Create Brand Partner</button>
</form></div>
<div class="adm-panel"><h2 class="adm-panel-h">Look up a member ID</h2>
  <form method="get" class="asearch"><input name="find" value="<?= esc($lookup) ?>" placeholder="Name, email, phone or ID"><button class="btn btn-out" type="submit">Find</button></form>
  <?php if($lookup!==''): ?><table class="adm-table"><tr><th>Member</th><th>Name</th><th>Status</th></tr>
  <?php if(!$matches): ?><tr><td colspan="3" class="adm-empty">No match.</td></tr><?php endif; ?>
  <?php foreach($matches as $row): ?><tr><td><?= esc($row['member_id']) ?></td><td><?= esc($row['display_name']) ?></td><td><?= a_pill($row['status']) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
</div>
</div>
<?php admin_foot(); ?>
