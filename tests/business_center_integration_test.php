<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=business-center-integration-secret-32-bytes');
require_once __DIR__.'/../m/inc/person_auth.php';
require_once __DIR__.'/../m/inc/network.php';

$db=db();if(!$db){fwrite(STDERR,"FAIL - integration database unavailable\n");exit(1);}$failures=0;
function business_check(string $name,bool $condition):void{global $failures;echo($condition?'PASS':'FAIL')." - {$name}\n";if(!$condition)$failures++;}
function business_exec(mysqli $db,string $sql):void{if(!$db->query($sql))throw new RuntimeException($db->error);}
function business_scalar(mysqli $db,string $sql):mixed{$r=$db->query($sql);if(!$r)throw new RuntimeException($db->error);return $r->fetch_row()[0]??null;}

$ids=['BUS-NEW','BUS-SPONSOR','BUS-UPLINE','BUS-PARENT','BUS-ANCESTOR'];$quoted="'".implode("','",$ids)."'";
business_exec($db,"DELETE FROM m_account_claim_tokens WHERE person_ref='".legacy_person_ref('distributor','BUS-NEW')."'");
business_exec($db,"DELETE FROM m_account_credentials WHERE person_ref='".legacy_person_ref('distributor','BUS-NEW')."'");
business_exec($db,"DELETE FROM m_binary_closure WHERE member_id IN ({$quoted})");
business_exec($db,"DELETE FROM m_sponsor_closure WHERE member_id IN ({$quoted})");
business_exec($db,"DELETE FROM m_binary_positions WHERE member_id IN ({$quoted})");
business_exec($db,"DELETE FROM m_sponsor_relationships WHERE member_id IN ({$quoted})");
business_exec($db,"DELETE FROM m_people WHERE legacy_distributor_id IN ({$quoted})");
foreach(['BUS-SPONSOR','BUS-UPLINE','BUS-PARENT','BUS-ANCESTOR'] as $id){$ref=legacy_person_ref('distributor',$id);$digest=hash('sha256',$id);$stmt=$db->prepare("INSERT INTO m_people (person_ref,account_kind,legacy_distributor_id,canonical_email,email_sha256,display_name,current_rank,commission_eligible,status,source_record_sha256) VALUES (?,'distributor',?,?,?,?,0,1,'active',?)");$email=strtolower($id).'@example.test';$emailHash=hash('sha256',$email);$stmt->bind_param('ssssss',$ref,$id,$email,$emailHash,$id,$digest);$stmt->execute();}
$digest=hash('sha256','business-seed');
business_exec($db,"INSERT INTO m_sponsor_relationships (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status) VALUES ('BUS-SPONSOR','BUS-UPLINE','business-seed-sponsor','{$digest}','active')");
business_exec($db,"INSERT INTO m_sponsor_closure (source_row_id,member_id,ancestor_id,depth,legacy_leg,source_record_sha256) VALUES ('business-seed-sponsor-path','BUS-SPONSOR','BUS-UPLINE',1,'','{$digest}')");
business_exec($db,"INSERT INTO m_binary_positions (member_id,parent_id,leg,source_row_id,source_record_sha256,position_status) VALUES ('BUS-PARENT','BUS-ANCESTOR','R','business-seed-binary','{$digest}','active')");
business_exec($db,"INSERT INTO m_binary_closure (source_row_id,member_id,ancestor_id,leg,depth,source_record_sha256) VALUES ('business-seed-binary-path','BUS-PARENT','BUS-ANCESTOR','R',1,'{$digest}')");

[$created,$member]=network_enroll_distributor($db,['member_id'=>'BUS-NEW','email'=>'new@example.test','name'=>'New Distributor','phone'=>'5550109','sponsor_id'=>'BUS-SPONSOR','parent_id'=>'BUS-PARENT','leg'=>'L'],'admin:test');
business_check('new distributor enrollment commits atomically',$created&&$member==='BUS-NEW');
business_check('new distributor sponsor relationship is correct',business_scalar($db,"SELECT sponsor_id FROM m_sponsor_relationships WHERE member_id='BUS-NEW'")==='BUS-SPONSOR');
business_check('new distributor binary position is correct',business_scalar($db,"SELECT CONCAT(parent_id,':',leg) FROM m_binary_positions WHERE member_id='BUS-NEW'")==='BUS-PARENT:L');
business_check('sponsor closure extends through existing upline',(int)business_scalar($db,"SELECT COUNT(*) FROM m_sponsor_closure WHERE member_id='BUS-NEW' AND ancestor_id='BUS-UPLINE' AND depth=2")===1);
business_check('binary closure preserves ancestor-relative leg',(int)business_scalar($db,"SELECT COUNT(*) FROM m_binary_closure WHERE member_id='BUS-NEW' AND ancestor_id='BUS-ANCESTOR' AND leg='R' AND depth=2")===1);
[$duplicate,$reason]=network_enroll_distributor($db,['member_id'=>'BUS-SECOND','email'=>'second@example.test','name'=>'Second','sponsor_id'=>'BUS-SPONSOR','parent_id'=>'BUS-PARENT','leg'=>'L'],'admin:test');
business_check('occupied binary leg blocks a second enrollment',!$duplicate&&str_contains($reason,'occupied'));
business_check('failed enrollment rolls back the person row',(int)business_scalar($db,"SELECT COUNT(*) FROM m_people WHERE legacy_distributor_id='BUS-SECOND'")===0);

$token=str_repeat('a',64);$tokenHash=hash('sha256',$token);$personRef=legacy_person_ref('distributor','BUS-NEW');
$stmt=$db->prepare("INSERT INTO m_account_claim_tokens (claim_ref,person_ref,token_sha256,requested_ip_sha256,expires_at) VALUES ('BUS-CLAIM-TEST',?,?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))");$ipHash=hash('sha256','test');$stmt->bind_param('sss',$personRef,$tokenHash,$ipHash);$stmt->execute();
[$claimed,$claimMessage]=business_claim_complete($token,'correct horse battery staple');
business_check('verified claim activates modern credentials',$claimed);
$stored=(string)business_scalar($db,"SELECT password_hash FROM m_account_credentials WHERE person_ref='{$personRef}'");
business_check('business password is one-way hashed',$stored!=='correct horse battery staple'&&password_verify('correct horse battery staple',$stored));
business_check('claim token becomes single-use',!business_claim_complete($token,'another secure password')[0]);
unset($_SESSION['m_person_ref'],$_SESSION['m_distributor_id']);
[$loggedIn,$loginMessage]=business_login('BUS-NEW','correct horse battery staple');
business_check('new Business Center login succeeds',$loggedIn&&($_SESSION['m_distributor_id']??'')==='BUS-NEW');
business_check('wrong password remains rejected',!business_login('BUS-NEW','wrong password')[0]);

echo $failures===0?"\nBUSINESS CENTER INTEGRATION PASS\n":"\n{$failures} BUSINESS CENTER FAILURE(S)\n";exit($failures===0?0:1);
