<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('CHALLENGES_ENABLED=1');
putenv('CHALLENGE_ENROLLMENT_ENABLED=1');
putenv('CHALLENGE_COMMUNITY_ENABLED=1');
putenv('CHALLENGE_PUBLIC_RESULTS_ENABLED=1');
putenv('CHALLENGE_PHOTOS_ENABLED=0');
putenv('CHALLENGE_APPROVAL_REF=OWNER-APPROVED-2026-07-28');
putenv('CHALLENGE_PRIVACY_REF=challenge-privacy-2026-07-28');
putenv('CHALLENGE_COMMUNITY_APPROVAL_REF=community-2026-07-28');
putenv('CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF=results-2026-07-28');

require_once dirname(__DIR__).'/m/inc/challenges.php';

$failures=0;
function challenge_assert(string $name,bool $condition):void{
  global $failures;
  echo($condition?'PASS':'FAIL')." — {$name}\n";
  if(!$condition)$failures++;
}
$db=db();
if(!$db){fwrite(STDERR,"Challenge integration database unavailable.\n");exit(2);}

$db->query("CREATE TABLE IF NOT EXISTS guest_registration (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id VARCHAR(110) NOT NULL,
  ref_id VARCHAR(110) NOT NULL DEFAULT '',
  nom_id VARCHAR(110) NOT NULL DEFAULT '',
  username VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL,
  first_name VARCHAR(100) NOT NULL DEFAULT '',
  last_name VARCHAR(100) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL,
  telephone VARCHAR(60) NOT NULL DEFAULT '',
  dob DATE NULL,
  admin_status VARCHAR(10) NOT NULL DEFAULT '0',
  user_status VARCHAR(10) NOT NULL DEFAULT '0',
  registration_date DATETIME NOT NULL,
  reg_from VARCHAR(40) NOT NULL DEFAULT '',
  UNIQUE KEY uq_guest_user_id(user_id),
  UNIQUE KEY uq_guest_email(email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$email='challenge-'.bin2hex(random_bytes(4)).'@example.com';
[$registered,$registrationMessage]=auth_register([
  'first_name'=>'Taylor','last_name'=>'Test','email'=>$email,
  'password'=>'ChallengePass!2345','source'=>'challenge',
]);
challenge_assert('free Challenge Pass account registers',$registered);
$user=current_user();
challenge_assert('challenge account source is isolated from storefront commerce',($user['reg_from']??'')==='challenge');

$commissionBefore=(int)($db->query("SELECT COUNT(*) FROM m_commissions")->fetch_row()[0]??0);
$ledgerBefore=(int)($db->query("SELECT COUNT(*) FROM m_partner_ledger")->fetch_row()[0]??0);
[$enrolled,$enrollMessage,$enrollment]=challenge_enroll('reset-transformation-30','Taylor T.',true,true);
challenge_assert('non-customer can enroll without purchase',$enrolled&&is_array($enrollment));
challenge_assert('flagship remains exactly 30 days',(int)($enrollment['duration_days']??0)===30);

for($day=1;$day<=18;$day++){
  [$saved]=$enrollment?challenge_save_checkin($enrollment,[
    'challenge_day'=>$day,
    'breakfast_note'=>'Eggs and vegetables',
    'lunch_note'=>'Beans, greens, and brown rice',
    'dinner_note'=>'Fish and vegetables',
    'water_servings'=>6,
    'movement_type'=>'Walk',
    'movement_minutes'=>30,
    'steps'=>6000,
    'personal_development'=>'Read and reflected',
    'gratitude'=>'Grateful for support',
  ]):[false];
  if(!$saved)break;
}
$checkins=$enrollment?challenge_checkins($enrollment['id']):[];
challenge_assert('daily food movement water reflection and gratitude check-ins persist',count($checkins)===18);

[$baselineSaved]=$enrollment?challenge_save_measurement($enrollment,['phase'=>'baseline','weight'=>'200','waist'=>'40']):[false];
[$finalSaved]=$enrollment?challenge_save_measurement($enrollment,['phase'=>'final','weight'=>'190','waist'=>'38']):[false];
challenge_assert('private baseline and finish measurements persist',$baselineSaved&&$finalSaved);

[$safePost,$safePostMessage]=$enrollment?challenge_add_post($enrollment,'I made time for my walk and planned dinner.','win'):[false,''];
[$riskyPost,$riskyPostMessage]=$enrollment?challenge_add_post($enrollment,'This product is guaranteed to cure everything.','update'):[false,''];
challenge_assert('safe accountability update publishes',$safePost);
$pending=(int)($db->query("SELECT COUNT(*) FROM m_challenge_posts WHERE moderation_status='pending'")->fetch_row()[0]??0);
challenge_assert('medical or guaranteed-result community claim is held for moderation',$riskyPost&&$pending>=1);
$feed=$enrollment?challenge_feed($enrollment):[];
challenge_assert('pending unsafe post is absent from cohort feed',count($feed)===1);

[$resultSubmitted,$resultMessage]=$enrollment?challenge_submit_result($enrollment,true):[false,''];
challenge_assert('eligible participant can opt into leaderboard review',$resultSubmitted);
challenge_assert('public result is private until moderator approval',count(challenge_public_results())===0);
$eid=(int)($enrollment['id']??0);
$db->query("UPDATE m_challenge_results SET moderation_status='approved',reviewed_by='integration-admin',reviewed_at=NOW() WHERE enrollment_id=".$eid);
$board=challenge_public_results();
challenge_assert('approved opt-in result appears on public leaderboard',count($board)===1&&(float)$board[0]['pounds_lost']===10.0);
challenge_withdraw_result($enrollment);
challenge_assert('participant can immediately withdraw public result',count(challenge_public_results())===0);

$commissionAfter=(int)($db->query("SELECT COUNT(*) FROM m_commissions")->fetch_row()[0]??0);
$ledgerAfter=(int)($db->query("SELECT COUNT(*) FROM m_partner_ledger")->fetch_row()[0]??0);
challenge_assert('enrollment check-ins community and results create no commission',$commissionAfter===$commissionBefore&&$ledgerAfter===$ledgerBefore);

echo $failures===0?"\nCHALLENGE INTEGRATION TESTS PASS\n":"\n{$failures} CHALLENGE INTEGRATION TEST FAILURE(S)\n";
exit($failures===0?0:1);
