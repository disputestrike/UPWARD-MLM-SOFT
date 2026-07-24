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
  return getenv('PARTNER_PROGRAM_ENABLED') === '1'
    && commissions_enabled()
    && partner_terms_version() !== ''
    && partner_disclosure_version() !== ''
    && partner_commission_rate() > 0;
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
  $stmt = mysqli_prepare($l, "SELECT partner_ref,user_id,partner_type,status,terms_version,disclosure_version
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
  $type = partner_user_type($profile['user_id']);
  if ($type === '') return false;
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
