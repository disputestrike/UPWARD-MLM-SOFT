<?php
/*
 * Approved-partner eligibility and first-party attribution.
 *
 * No legacy customer or distributor is implicitly eligible. The program remains
 * inert until every explicit gate is configured and a profile has accepted the
 * current terms and disclosure versions.
 */
require_once __DIR__.'/lib.php';

function partner_terms_version(){
  return substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)(getenv('PARTNER_TERMS_VERSION') ?: '')), 0, 40);
}

function partner_disclosure_version(){
  return substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)(getenv('PARTNER_DISCLOSURE_VERSION') ?: '')), 0, 40);
}

function partner_program_enabled(){
  return ops_flag('PARTNER_PROGRAM_ENABLED')
    && commissions_enabled()
    && partner_terms_version() !== ''
    && partner_disclosure_version() !== ''
    && partner_commission_rate() > 0;
}

function partner_applications_enabled(){
  return ops_flag('PARTNER_APPLICATIONS_ENABLED')
    && partner_terms_version() !== ''
    && partner_disclosure_version() !== ''
    && ops_ref('PARTNER_APPROVAL_REF') !== '';
}

function partner_commission_rate(){
  $raw = trim((string)(getenv('COMMISSION_RATE') ?: ''));
  if ($raw === '' || !is_numeric($raw)) return 0.0;
  $rate = (float)$raw;
  if ($rate > 1) $rate /= 100;
  return ($rate > 0 && $rate <= 0.50) ? $rate : 0.0;
}

function partner_friend_discount_percent(){
  if (!partner_program_enabled() || !promotions_enabled()) return 0;
  if (function_exists('retail_offers_on') && !retail_offers_on()) return 0;   /* an offer, so off where the Reward Plan's shop rules hold (plan_shop.php) */
  $raw = trim((string)(getenv('AMBASSADOR_WELCOME') ?: ''));
  if ($raw === '' || !ctype_digit($raw)) return 0;
  $percent = (int)$raw;
  return ($percent > 0 && $percent <= 30) ? $percent : 0;
}

function partner_profile_for_candidate($candidate){
  if (!partner_program_enabled()) return null;
  $candidate = substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$candidate), 0, 110);
  if ($candidate === '') return null;
  $l = db();
  if (!$l) return null;
  $terms = partner_terms_version();
  $disclosure = partner_disclosure_version();
  $stmt = mysqli_prepare($l, "SELECT id,partner_ref,user_id,partner_type,status,terms_version,disclosure_version
    FROM m_partner_profiles
    WHERE (partner_ref=? OR user_id=?)
      AND status='approved'
      AND terms_version=?
      AND disclosure_version=?
      AND terms_accepted_at IS NOT NULL
      AND disclosure_accepted_at IS NOT NULL
      AND approved_at IS NOT NULL
      AND suspended_at IS NULL
    LIMIT 1");
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 'ssss', $candidate, $candidate, $terms, $disclosure);
  if (!mysqli_stmt_execute($stmt)) return null;
  $profile = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  return $profile ?: null;
}

function partner_user_type($userId){
  $userId = substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$userId), 0, 110);
  if ($userId === '') return '';
  $profile = partner_profile_for_candidate($userId);
  if ($profile) return trim((string)$profile['partner_type']) ?: 'affiliate';
  $l = db();
  if (!$l) return '';
  $stmt = mysqli_prepare($l, "SELECT
    EXISTS(SELECT 1 FROM guest_registration WHERE user_id=? LIMIT 1) guest_exists,
    EXISTS(SELECT 1 FROM user_registration WHERE user_id=? LIMIT 1) distributor_exists");
  if (!$stmt) return '';
  mysqli_stmt_bind_param($stmt, 'ss', $userId, $userId);
  if (!mysqli_stmt_execute($stmt)) return '';
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  if (!empty($row['distributor_exists'])) return 'distributor';
  if (!empty($row['guest_exists'])) return 'guest';
  return '';
}

function partner_capture_referral($candidate){
  $profile = partner_profile_for_candidate($candidate);
  if (!$profile) return false;
  $_SESSION['mref'] = $profile['partner_ref'];
  $secret = (string)(getenv('APP_SECRET') ?: '');
  if (strlen($secret) < 32) return true;
  $visitorToken = bin2hex(random_bytes(24));
  $visitorHash = hash_hmac('sha256', $visitorToken, $secret);
  $attributionRef = 'atr_'.substr(hash('sha256', $profile['partner_ref'].'|'.$visitorHash), 0, 32);
  $l = db();
  $stmt = $l ? mysqli_prepare($l, "INSERT IGNORE INTO m_referral_attributions
    (attribution_ref,partner_ref,visitor_token_hash,status,captured_at)
    VALUES (?,?,?,'captured',NOW())") : null;
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'sss', $attributionRef, $profile['partner_ref'], $visitorHash);
    mysqli_stmt_execute($stmt);
    $_SESSION['mref_attribution'] = $attributionRef;
    $_SESSION['mref_visitor'] = $visitorToken;
  }
  return true;
}

function partner_attach_order($orderRef){
  $attributionRef = substr((string)($_SESSION['mref_attribution'] ?? ''), 0, 40);
  $orderRef = substr((string)$orderRef, 0, 24);
  if ($attributionRef === '' || $orderRef === '') return false;
  $l = db();
  if (!$l) return false;
  $stmt = mysqli_prepare($l, "UPDATE m_referral_attributions
    SET order_ref=?,status='converted',converted_at=NOW()
    WHERE attribution_ref=? AND status='captured' AND order_ref=''");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'ss', $orderRef, $attributionRef);
  return (bool)mysqli_stmt_execute($stmt);
}

function partner_profile_for_user($userId){
  return partner_profile_for_candidate($userId);
}

function partner_application_for_user($userId){
  $userId = substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$userId), 0, 110);
  $db = db();
  if ($userId === '' || !$db) return null;
  $stmt = mysqli_prepare($db, "SELECT id,partner_ref,user_id,partner_type,status,terms_version,disclosure_version,
      terms_accepted_at,disclosure_accepted_at,approved_by,approved_at,suspended_at,created_at,updated_at
    FROM m_partner_profiles WHERE user_id=? LIMIT 1");
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $userId);
  if (!mysqli_stmt_execute($stmt)) return null;
  return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function partner_reference_for_user($userId){
  $userId = substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$userId), 0, 110);
  $secret = (string)(getenv('APP_SECRET') ?: '');
  if ($userId === '' || strlen($secret) < 32) return '';
  return 'UP'.strtoupper(substr(hash_hmac('sha256', $userId, $secret), 0, 12));
}

function partner_apply($userId, $email){
  if (!partner_applications_enabled()) return null;
  $userId = substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$userId), 0, 110);
  $email = strtolower(trim((string)$email));
  if ($userId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return null;
  $db = db();
  if (!$db || !mysqli_begin_transaction($db)) return null;
  try {
    $stmt = mysqli_prepare($db, "SELECT * FROM m_partner_profiles WHERE user_id=? LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 's', $userId);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('partner_application_lock_failed');
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($existing && $existing['status'] === 'suspended') {
      mysqli_commit($db);
      return $existing;
    }
    $terms = partner_terms_version();
    $disclosure = partner_disclosure_version();
    if ($existing && $existing['status'] === 'approved'
        && hash_equals((string)$existing['terms_version'], $terms)
        && hash_equals((string)$existing['disclosure_version'], $disclosure)) {
      mysqli_commit($db);
      return $existing;
    }
    $partnerRef = $existing ? (string)$existing['partner_ref'] : partner_reference_for_user($userId);
    if ($partnerRef === '') throw new RuntimeException('partner_reference_failed');
    if ($existing) {
      $profileId = (int)$existing['id'];
      $update = mysqli_prepare($db, "UPDATE m_partner_profiles
        SET partner_type='affiliate',status='applied',terms_version=?,disclosure_version=?,
            terms_accepted_at=NOW(),disclosure_accepted_at=NOW(),
            approved_by='',approved_at=NULL,suspended_at=NULL,updated_at=NOW()
        WHERE id=?");
      mysqli_stmt_bind_param($update, 'ssi', $terms, $disclosure, $profileId);
      if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
        throw new RuntimeException('partner_reapplication_failed');
      }
    } else {
      $insert = mysqli_prepare($db, "INSERT INTO m_partner_profiles
        (partner_ref,user_id,partner_type,status,terms_version,disclosure_version,
         terms_accepted_at,disclosure_accepted_at,created_at,updated_at)
        VALUES (?,?,'affiliate','applied',?,?,NOW(),NOW(),NOW(),NOW())");
      mysqli_stmt_bind_param($insert, 'ssss', $partnerRef, $userId, $terms, $disclosure);
      if (!mysqli_stmt_execute($insert)) throw new RuntimeException('partner_application_failed');
      $profileId = (int)mysqli_insert_id($db);
    }
    $ipHash = hash_hmac('sha256', client_ip(), (string)getenv('APP_SECRET'));
    $event = mysqli_prepare($db, "INSERT INTO m_partner_terms_events
      (partner_ref,event_type,terms_version,disclosure_version,actor_id,ip_hash,created_at)
      VALUES (?,'accepted',?,?,?,?,NOW())");
    mysqli_stmt_bind_param($event, 'sssss', $partnerRef, $terms, $disclosure, $userId, $ipHash);
    if (!mysqli_stmt_execute($event)) throw new RuntimeException('partner_acceptance_event_failed');
    if (!mysqli_commit($db)) throw new RuntimeException('partner_application_commit_failed');
    return [
      'id'=>$profileId,
      'partner_ref'=>$partnerRef,
      'user_id'=>$userId,
      'partner_type'=>'affiliate',
      'status'=>'applied',
      'terms_version'=>$terms,
      'disclosure_version'=>$disclosure,
    ];
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return null;
  }
}

function partner_admin_decide($profileId, $operatorId, $decision){
  $db = db();
  $profileId = (int)$profileId;
  $operatorId = substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$operatorId), 0, 110);
  $decision = strtolower(trim((string)$decision));
  if (!$db || $profileId <= 0 || $operatorId === '' || !in_array($decision, ['approve','reject','suspend'], true)) return null;
  if (!mysqli_begin_transaction($db)) return null;
  try {
    $stmt = mysqli_prepare($db, "SELECT * FROM m_partner_profiles WHERE id=? LIMIT 1 FOR UPDATE");
    mysqli_stmt_bind_param($stmt, 'i', $profileId);
    if (!mysqli_stmt_execute($stmt)) throw new RuntimeException('partner_decision_lock_failed');
    $profile = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$profile) throw new RuntimeException('partner_profile_missing');
    if ($decision === 'approve') {
      if (ops_ref('PARTNER_APPROVAL_REF') === ''
          || $profile['status'] !== 'applied'
          || $profile['terms_accepted_at'] === null
          || $profile['disclosure_accepted_at'] === null
          || !hash_equals((string)$profile['terms_version'], partner_terms_version())
          || !hash_equals((string)$profile['disclosure_version'], partner_disclosure_version())) {
        throw new RuntimeException('partner_approval_evidence_missing');
      }
      $update = mysqli_prepare($db, "UPDATE m_partner_profiles
        SET status='approved',approved_by=?,approved_at=NOW(),suspended_at=NULL,updated_at=NOW()
        WHERE id=? AND status='applied'");
      mysqli_stmt_bind_param($update, 'si', $operatorId, $profileId);
      $eventType = 'approved';
    } elseif ($decision === 'reject') {
      if ($profile['status'] !== 'applied') throw new RuntimeException('partner_reject_state_invalid');
      $update = mysqli_prepare($db, "UPDATE m_partner_profiles
        SET status='rejected',approved_by='',approved_at=NULL,updated_at=NOW()
        WHERE id=? AND status='applied'");
      mysqli_stmt_bind_param($update, 'i', $profileId);
      $eventType = 'rejected';
    } else {
      if ($profile['status'] !== 'approved') throw new RuntimeException('partner_suspend_state_invalid');
      $update = mysqli_prepare($db, "UPDATE m_partner_profiles
        SET status='suspended',suspended_at=NOW(),updated_at=NOW()
        WHERE id=? AND status='approved'");
      mysqli_stmt_bind_param($update, 'i', $profileId);
      $eventType = 'suspended';
    }
    if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
      throw new RuntimeException('partner_decision_failed');
    }
    $event = mysqli_prepare($db, "INSERT INTO m_partner_terms_events
      (partner_ref,event_type,terms_version,disclosure_version,actor_id,created_at)
      VALUES (?,?,?,?,?,NOW())");
    mysqli_stmt_bind_param($event, 'sssss', $profile['partner_ref'], $eventType, $profile['terms_version'], $profile['disclosure_version'], $operatorId);
    if (!mysqli_stmt_execute($event)) throw new RuntimeException('partner_decision_event_failed');
    if (!mysqli_commit($db)) throw new RuntimeException('partner_decision_commit_failed');
    $profile['status'] = $decision === 'approve' ? 'approved' : ($decision === 'suspend' ? 'suspended' : 'rejected');
    return $profile;
  } catch (Throwable $error) {
    @mysqli_rollback($db);
    return null;
  }
}
