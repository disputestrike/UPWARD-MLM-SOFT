<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
admin_guard();
if(admin_operator_auth_requested()&&admin_operator_role()!=='admin'){http_response_code(403);exit('Admin role required.');}
require_once __DIR__.'/../inc/network.php';
admin_head('Add distributor','distributor-entry');
$error='';$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok($_POST['csrf']??''))$error='Your session expired. Please retry.';
  else{[$ok,$result]=network_enroll_distributor(db(),$_POST,admin_operator_id()?:'legacy-admin');if($ok)$message='Distributor '.$result.' created with sponsor and binary paths. Send them to Business Center activation.';else$error=$result;}
}
$distributors=a_rows("SELECT legacy_distributor_id,display_name FROM m_people WHERE account_kind='distributor' AND status='active' ORDER BY display_name,legacy_distributor_id LIMIT 5000");
admin_pagehead('Add distributor','Creates a modern distributor without changing legacy rows. Sponsor and binary closure paths are added atomically.');
?>
<?php if($message): ?><div class="auth-alert adm-ok"><?= esc($message) ?></div><?php endif; ?><?php if($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
<div class="adm-panel" style="max-width:800px"><form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <div class="adm-cols"><div><label>Member ID (optional; generated if blank)</label><input name="member_id" style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div><div><label>Email</label><input name="email" type="email" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div></div>
  <div class="adm-cols" style="margin-top:12px"><div><label>Full name</label><input name="name" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div><div><label>Phone</label><input name="phone" style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div></div>
  <div class="adm-cols" style="margin-top:12px"><div><label>Personal sponsor</label><select name="sponsor_id" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"><option value="">Choose sponsor</option><?php foreach($distributors as $d): ?><option value="<?= esc($d['legacy_distributor_id']) ?>"><?= esc($d['display_name']?:$d['legacy_distributor_id']) ?> &middot; <?= esc($d['legacy_distributor_id']) ?></option><?php endforeach; ?></select></div><div><label>Binary parent</label><select name="parent_id" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"><option value="">Choose parent</option><?php foreach($distributors as $d): ?><option value="<?= esc($d['legacy_distributor_id']) ?>"><?= esc($d['display_name']?:$d['legacy_distributor_id']) ?> &middot; <?= esc($d['legacy_distributor_id']) ?></option><?php endforeach; ?></select></div></div>
  <div style="margin-top:12px"><label>Binary leg</label><select name="leg" required style="width:180px;padding:.65rem;border:1px solid var(--line);border-radius:8px"><option value="L">Left</option><option value="R">Right</option></select></div>
  <p class="adm-muted" style="margin:14px 0">The selected parent leg must be empty. No existing member can be moved by this form.</p><button class="btn btn-teal" type="submit">Create distributor &amp; paths</button>
</form></div>
<?php admin_foot(); ?>
