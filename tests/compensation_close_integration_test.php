<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('COMPENSATION_HOLD_DAYS=0');
putenv('COMPENSATION_PAYOUT_MIN=10');
require_once __DIR__.'/../m/inc/lib.php';
require_once __DIR__.'/../m/inc/legacy_preservation.php';
require_once __DIR__.'/../m/inc/compensation_close.php';
require_once __DIR__.'/../m/inc/compensation_operations.php';

$db = db();
if (!$db) { fwrite(STDERR, "FAIL - integration database unavailable\n"); exit(1); }
$failures = 0;
function close_check(string $name, bool $condition): void {
    global $failures;
    echo ($condition ? 'PASS' : 'FAIL')." - {$name}\n";
    if (!$condition) $failures++;
}
function close_exec(mysqli $db, string $sql): void {
    if (!$db->query($sql)) throw new RuntimeException('Close fixture SQL failed: '.$db->error);
}
function close_scalar(mysqli $db, string $sql): mixed {
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException('Close fixture query failed: '.$db->error);
    return $result->fetch_row()[0] ?? null;
}

$start = '2026-07-20 00:00:00';
$end = '2026-07-27 00:00:00';
$periodRef = compensation_close_period_ref($start, $end);
$participants = ['CLOSE-SPONSOR','CLOSE-MENTOR-1','CLOSE-MENTOR-2','CLOSE-MENTOR-3','CLOSE-BUYER','CLOSE-LEFT','CLOSE-RIGHT'];
$quoted = "'".implode("','", $participants)."'";
close_exec($db, "DELETE FROM m_compensation_ledger WHERE period_ref='".$db->real_escape_string($periodRef)."'");
close_exec($db, "DELETE FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."'");
close_exec($db, "DELETE FROM m_binary_carry WHERE period_ref='".$db->real_escape_string($periodRef)."'");
close_exec($db, "DELETE FROM m_compensation_periods WHERE period_ref='".$db->real_escape_string($periodRef)."'");
close_exec($db, "DELETE FROM m_compensation_balances WHERE participant_id IN ({$quoted})");
close_exec($db, "DELETE FROM m_volume_events WHERE volume_ref LIKE 'CLOSE-%'");
close_exec($db, "DELETE FROM m_compensation_events WHERE event_ref LIKE 'CLOSE-%'");
close_exec($db, "DELETE FROM m_binary_positions WHERE member_id IN ({$quoted})");
close_exec($db, "DELETE FROM m_sponsor_relationships WHERE member_id IN ({$quoted})");
close_exec($db, "DELETE FROM m_people WHERE legacy_distributor_id IN ({$quoted}) OR legacy_customer_id='CLOSE-RETAIL'");

$people = [
    ['CLOSE-SPONSOR',12], ['CLOSE-MENTOR-1',9], ['CLOSE-MENTOR-2',9], ['CLOSE-MENTOR-3',9],
    ['CLOSE-BUYER',0], ['CLOSE-LEFT',0], ['CLOSE-RIGHT',0],
];
foreach ($people as [$id, $rank]) {
    $personRef = legacy_person_ref('distributor', $id);
    $digest = hash('sha256', $id);
    $stmt = $db->prepare("INSERT INTO m_people
      (person_ref,account_kind,legacy_distributor_id,current_rank,commission_eligible,status,source_record_sha256)
      VALUES (?,'distributor',?,?,1,'active',?)");
    $stmt->bind_param('ssis', $personRef, $id, $rank, $digest);
    if (!$stmt->execute()) throw new RuntimeException('Could not seed close participant.');
}
$retailRef = legacy_person_ref('retail_customer', 'CLOSE-RETAIL');
$retailDigest = hash('sha256', 'CLOSE-RETAIL');
$stmt = $db->prepare("INSERT INTO m_people
  (person_ref,account_kind,legacy_customer_source,legacy_customer_id,current_rank,commission_eligible,status,source_record_sha256)
  VALUES (?,'retail_customer','retail_customer','CLOSE-RETAIL',0,0,'active',?)");
$stmt->bind_param('ss', $retailRef, $retailDigest);
$stmt->execute();

$relationships = [
    ['CLOSE-BUYER','CLOSE-SPONSOR'], ['CLOSE-SPONSOR','CLOSE-MENTOR-1'],
    ['CLOSE-MENTOR-1','CLOSE-MENTOR-2'], ['CLOSE-MENTOR-2','CLOSE-MENTOR-3'],
    ['CLOSE-LEFT','CLOSE-SPONSOR'], ['CLOSE-RIGHT','CLOSE-SPONSOR'],
];
foreach ($relationships as $index => [$member, $sponsor]) {
    $source = 'close-test-rel-'.$index; $digest = hash('sha256', $source);
    $stmt = $db->prepare("INSERT INTO m_sponsor_relationships
      (member_id,sponsor_id,source_row_id,source_record_sha256,relationship_status)
      VALUES (?,?,?,?,'active')");
    $stmt->bind_param('ssss', $member, $sponsor, $source, $digest);
    $stmt->execute();
}
foreach ([['CLOSE-LEFT','L'],['CLOSE-RIGHT','R']] as $index => [$member, $leg]) {
    $source = 'close-test-pos-'.$index; $digest = hash('sha256', $source);
    $stmt = $db->prepare("INSERT INTO m_binary_positions
      (member_id,parent_id,leg,source_row_id,source_record_sha256,position_status)
      VALUES (?,'CLOSE-SPONSOR',?,?,?,'active')");
    $stmt->bind_param('ssss', $member, $leg, $source, $digest);
    $stmt->execute();
}

$events = [
    ['CLOSE-SALE-ACTIVATION','CLOSE-ORDER-ACTIVATION','CLOSE-BUYER','CLOSE-SPONSOR',525.08,220.0,'2026-07-21 10:00:00'],
    ['CLOSE-SALE-RETAIL','CLOSE-ORDER-RETAIL','CLOSE-RETAIL','CLOSE-SPONSOR',265.48,110.0,'2026-07-22 10:00:00'],
];
foreach ($events as [$eventRef,$orderRef,$buyer,$sponsor,$sales,$bv,$at]) {
    $digest = hash('sha256', implode('|', [$eventRef,$sales,$bv]));
    $stmt = $db->prepare("INSERT INTO m_compensation_events
      (event_ref,order_ref,purchaser_id,sponsor_id,event_type,commissionable_sales,commissionable_bv,currency,status,source,source_digest,occurred_at)
      VALUES (?,?,?,?,'product_sale',?,?,'USD','captured','test',?,?)");
    $stmt->bind_param('ssssddss', $eventRef, $orderRef, $buyer, $sponsor, $sales, $bv, $digest, $at);
    $stmt->execute();
}

$volumes = [
    ['CLOSE-VOL-PERSONAL','CLOSE-VOLUME-P','CLOSE-SPONSOR','CLOSE-SPONSOR','personal','',0,100.0],
    ['CLOSE-VOL-LEFT','CLOSE-VOLUME-L','CLOSE-SPONSOR','CLOSE-LEFT','binary','L',1,300.0],
    ['CLOSE-VOL-RIGHT','CLOSE-VOLUME-R','CLOSE-SPONSOR','CLOSE-RIGHT','binary','R',1,400.0],
];
foreach ($volumes as [$ref,$source,$participant,$from,$type,$leg,$depth,$bv]) {
    $stmt = $db->prepare("INSERT INTO m_volume_events
      (volume_ref,source_event_ref,participant_id,source_participant_id,volume_type,leg,depth,bv,status,occurred_at)
      VALUES (?,?,?,?,?,?,?,?, 'captured','2026-07-23 10:00:00')");
    $stmt->bind_param('ssssssid', $ref, $source, $participant, $from, $type, $leg, $depth, $bv);
    $stmt->execute();
}

$result = compensation_close_calculate_v1($db, $start, $end, 'calculator:test');
close_check('weekly close calculates deterministic awards', $result['status'] === 'calculated' && $result['award_count'] > 0 && $result['gross_awards'] > 0);
close_check('fast-start award is created', (int)close_scalar($db, "SELECT COUNT(*) FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."' AND bonus_type='fast_start'") === 1);
close_check('three-level fast mentorship is created', (int)close_scalar($db, "SELECT COUNT(*) FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."' AND bonus_type='fast_mentorship'") === 3);
close_check('retail award uses net merchandise sales', (float)close_scalar($db, "SELECT gross_amount FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."' AND bonus_type='retail'") === 53.10);
close_check('binary award applies personal-volume rate and matched leg', (float)close_scalar($db, "SELECT gross_amount FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."' AND bonus_type='binary'") === 30.00);
close_check('unilevel and leadership awards are present', (int)close_scalar($db, "SELECT COUNT(DISTINCT bonus_type) FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."' AND bonus_type IN ('unilevel','leadership_match')") === 2);
close_check('binary carry preserves unmatched right volume', close_scalar($db, "SELECT CONCAT(closing_left_bv,':',closing_right_bv) FROM m_binary_carry WHERE period_ref='".$db->real_escape_string($periodRef)."' AND participant_id='CLOSE-SPONSOR'") === '0.0000:100.0000');

$awardCount = (int)close_scalar($db, "SELECT COUNT(*) FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."'");
$replay = compensation_close_calculate_v1($db, $start, $end, 'calculator:test');
close_check('weekly close replay is idempotent', !empty($replay['replay']) && (int)close_scalar($db, "SELECT COUNT(*) FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."'") === $awardCount);
close_check('calculator cannot approve own period', !compensation_close_approve($db, $periodRef, 'calculator:test'));
close_check('separate finance operator can approve', compensation_close_approve($db, $periodRef, 'finance:test'));
close_check('approved period posts immutable held ledger entries', compensation_close_post($db, $periodRef, 'poster:test'));
$gross = (float)close_scalar($db, "SELECT gross_awards FROM m_compensation_periods WHERE period_ref='".$db->real_escape_string($periodRef)."'");
close_check('posted held balances reconcile to period gross', abs((float)close_scalar($db, "SELECT COALESCE(SUM(held),0) FROM m_compensation_balances WHERE participant_id IN ({$quoted})") - $gross) < 0.001);
close_check('hold-complete awards mature to available', compensation_mature_awards($db, 'maturity:test') >= $awardCount && (int)close_scalar($db, "SELECT COUNT(*) FROM m_compensation_awards WHERE period_ref='".$db->real_escape_string($periodRef)."' AND status='available'") === $awardCount);
close_check('available balances reconcile to period gross', abs((float)close_scalar($db, "SELECT COALESCE(SUM(available),0) FROM m_compensation_balances WHERE participant_id IN ({$quoted})") - $gross) < 0.001);
close_check('each award has held and availability ledger evidence', (int)close_scalar($db, "SELECT COUNT(*) FROM m_compensation_ledger WHERE period_ref='".$db->real_escape_string($periodRef)."'") === $awardCount * 2);

close_exec($db, "DELETE FROM m_compensation_payout_requests WHERE participant_id='CLOSE-SPONSOR'");
/* With the support module, payouts go only to a verified bank account in the partner's name:
   submit one and have two different operators check and verify it. */
if (function_exists('payout_profile_submit')) {
    $sponsorRef = legacy_person_ref('distributor', 'CLOSE-SPONSOR');
    close_exec($db, "DELETE FROM m_payout_profiles WHERE person_ref='".$db->real_escape_string($sponsorRef)."'");
    close_exec($db, "UPDATE m_people SET display_name='Close Sponsor' WHERE person_ref='".$db->real_escape_string($sponsorRef)."'");
    $submitted = payout_profile_submit($db, $sponsorRef, ['country_code' => (string)country_default()['country_code'], 'bank_id' => (int)(payout_banks_for($db, (string)country_default()['country_code'])[0]['id'] ?? 0),
        'bank_name' => 'Test Bank', 'bank_code' => 'TEST001', 'account_name' => 'Close Sponsor', 'account_number' => '0123456789', 'own_name' => 1]);
    /* KYC review belongs to the support tests; here only the bank-account rule matters. */
    $kycRule = setting('support.payout_profile_requires_kyc', true);
    setting_save($db, 'support.payout_profile_requires_kyc', '0', 'test:close', 'compensation close test fixture');
    $checked = !empty($submitted['ok']) && payout_profile_review($db, (int)$submitted['id'], 'check', 'finance:test')['ok'];
    $verified = $checked && payout_profile_review($db, (int)$submitted['id'], 'verify', 'poster:test')['ok'];
    setting_save($db, 'support.payout_profile_requires_kyc', $kycRule, 'test:close', 'restore after compensation close test fixture');
    close_check('the sponsor has a verified payout account', $verified && payout_profile_verified($db, $sponsorRef) !== null);
}
/* The payout minimum comes from the partner's country (admin Countries page); set the default country's to 10 for this test. */
$defaultCountry=(string)country_default()['country_code'];$oldMinimum=(string)close_scalar($db,"SELECT payout_minimum_local FROM m_countries WHERE country_code='".$db->real_escape_string($defaultCountry)."'");
close_exec($db,"UPDATE m_countries SET payout_minimum_local=10 WHERE country_code='".$db->real_escape_string($defaultCountry)."'");countries_all(false,true);
[$payoutCreated,$payoutRef]=compensation_payout_request($db,'CLOSE-SPONSOR',10.00,'close-sponsor@example.test','CLOSE-SPONSOR');
close_exec($db,"UPDATE m_countries SET payout_minimum_local='".$db->real_escape_string($oldMinimum)."' WHERE country_code='".$db->real_escape_string($defaultCountry)."'");countries_all(false,true);
close_check('distributor payout request reserves available balance',$payoutCreated&&str_starts_with($payoutRef,'PAYREQ-'));
$payoutId=(int)close_scalar($db,"SELECT id FROM m_compensation_payout_requests WHERE request_ref='".$db->real_escape_string($payoutRef)."'");
close_check('requester cannot approve own payout',!compensation_payout_decide($db,$payoutId,'CLOSE-SPONSOR','approve')[0]);
close_check('independent finance operator approves payout',compensation_payout_decide($db,$payoutId,'finance:test','approve','Reviewed')[0]);
close_check('approver cannot record own payment',!compensation_payout_decide($db,$payoutId,'finance:test','paid','Paid','PROVIDER-TEST-1')[0]);
close_check('second finance operator records provider payment',compensation_payout_decide($db,$payoutId,'poster:test','paid','Paid','PROVIDER-TEST-1')[0]);
close_check('paid payout clears reservation and records lifetime paid',(float)close_scalar($db,"SELECT lifetime_paid FROM m_compensation_balances WHERE participant_id='CLOSE-SPONSOR'")===10.0&&(float)close_scalar($db,"SELECT reserved FROM m_compensation_balances WHERE participant_id='CLOSE-SPONSOR'")===0.0);
close_check('payout ledger carries reservation and payment evidence',(int)close_scalar($db,"SELECT COUNT(*) FROM m_compensation_ledger WHERE participant_id='CLOSE-SPONSOR' AND event_type IN ('payout_reserved','payout_paid')")===2);

$planVersion='close-plan-'.strtolower(bin2hex(random_bytes(4)));$effective=date('Y-m-d H:i:s',time()+7200);$rulesJson=json_encode(compensation_plan_rules(),JSON_UNESCAPED_SLASHES);
[$planCreated,$planResult]=compensation_plan_create_draft($db,$planVersion,$effective,$rulesJson,'plan-maker:test');
close_check('future compensation plan can be drafted',$planCreated&&$planResult===$planVersion);
$planId=(int)close_scalar($db,"SELECT id FROM m_compensation_plan_versions WHERE plan_version='".$db->real_escape_string($planVersion)."'");
close_check('plan maker cannot approve own version',!compensation_plan_approve($db,$planId,'plan-maker:test'));
close_check('different operator activates future plan',compensation_plan_approve($db,$planId,'plan-checker:test'));
$planRow=$db->query("SELECT status,rules_json,rules_sha256 FROM m_compensation_plan_versions WHERE id={$planId}")->fetch_assoc();$storedRules=compensation_plan_validate(json_decode((string)$planRow['rules_json'],true));$storedCanonical=json_encode($storedRules,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
close_check('plan version stores tamper-evident digest',$planRow['status']==='active'&&hash_equals((string)$planRow['rules_sha256'],hash('sha256',$storedCanonical)));

echo $failures === 0 ? "\nCOMPENSATION CLOSE INTEGRATION PASS\n" : "\n{$failures} COMPENSATION CLOSE FAILURE(S)\n";
exit($failures === 0 ? 0 : 1);
