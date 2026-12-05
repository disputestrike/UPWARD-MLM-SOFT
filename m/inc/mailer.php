<?php
/*
 * Consent-first lifecycle email and CRM foundation.
 *
 * Safety model:
 * - Tables are provisioned only by versioned migrations.
 * - Marketing requires a latest affirmative consent event, no suppression,
 *   LIFECYCLE_SCANS for scanned journeys, and an explicitly approved program.
 * - External delivery requires EMAIL_SENDING_ENABLED=1 plus valid Resend config.
 * - Transactional messages bypass marketing consent, but not the master send gate.
 * - Provider idempotency and webhook replay protection are durable in MySQL.
 */
require_once __DIR__.'/lib.php';

function app_url(){
  return canonical_base_url();
}

function _app_secret(){
  $secret = (string)(getenv('APP_SECRET') ?: '');
  return strlen($secret) >= 32 ? $secret : '';
}

function email_normalize($email){
  $email = strtolower(trim((string)$email));
  return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
}

function unsub_token($email){
  $secret = _app_secret();
  $email = email_normalize($email);
  return ($secret === '' || $email === '') ? '' : hash_hmac('sha256', 'unsubscribe|'.$email, $secret);
}

function unsub_url($email){
  $base = app_url();
  $email = email_normalize($email);
  $token = unsub_token($email);
  return ($base === '' || $email === '' || $token === '')
    ? ''
    : $base.'/unsubscribe.php?e='.rawurlencode($email).'&t='.rawurlencode($token);
}

function mailer_db(){
  /* All schema is owned by database/migrations. Request traffic performs no DDL. */
  return db();
}

function mail_is_transactional($flow){
  /* Account service messages (statements, payout status, activity reminders, ticket replies,
     verification results) are named 'account_*' and are always transactional. */
  if (strncmp((string)$flow, 'account_', 8) === 0) return true;
  return in_array((string)$flow, [
    'order_confirmation',
    'order_reserved',
    'shipping',
    'password_reset',
    'verify',
    'payout',
    'business_claim',
    'account_payment_link',
  ], true);
}

function mail_program($flow){
  $programs = [
    'welcome' => ['brand_welcome','v1','day_0'],
    'welcome2' => ['brand_welcome','v1','day_3'],
    'welcome3' => ['brand_welcome','v1','day_10'],
    'abandoned_cart' => ['abandoned_cart','v1','reminder_1'],
    'abandoned_cart2' => ['abandoned_cart','v1','reminder_2'],
    'abandoned_cart3' => ['abandoned_cart','v1','reminder_3'],
    'replenishment' => ['replenishment','v1','reminder_1'],
    'winback' => ['winback','v1','return_1'],
    'quiz_followup' => ['quiz_followup','v1','routine_1'],
    'review_request' => ['review_request','v1','request_1'],
    'back_in_stock' => ['back_in_stock','v1','notice_1'],
    'birthday' => ['birthday','v1','note_1'],
    'broadcast' => ['broadcast','v1','one_off'],
    'partner_notice' => ['partner_notice','v1','one_off'],
  ];
  return $programs[(string)$flow] ?? ['transactional','v1',(string)$flow];
}

/* May this address get this marketing-kind message? Ordinary marketing needs the person's own opt-in
   (consent_ok) and an approved program. A message from the company to its own Brand Partners
   (flow partner_notice) is a business-relationship message: it needs no opt-in, always carries an
   unsubscribe link, never goes to anyone who unsubscribed, and only works once the owner switches
   it on with PARTNER_EMAIL_ENABLED=1. */
function mail_marketing_allowed($email, $flow, $programKey, $programVersion){
  if ((string)$flow === 'partner_notice') return ops_flag('PARTNER_EMAIL_ENABLED') && !is_suppressed(email_normalize($email));
  /* A restock notice is one email the shopper asked for on the sold-out product's page (m/notify-me.php). The request
     is the permission for that one message; it carries an unsubscribe link and never goes to a suppressed address. */
  if ((string)$flow === 'back_in_stock') return !is_suppressed(email_normalize($email));
  /* A review request (one per order, one reminder) goes to buyers who opted in, and also, in the countries the owner
     lists in REVIEW_REQUEST_COUNTRIES, to buyers who simply did not tick the checkout box (review_request_open()). */
  if ((string)$flow === 'review_request') return marketing_program_approved($programKey, $programVersion) && (consent_ok($email) || review_request_open($email));
  return consent_ok($email) && marketing_program_approved($programKey, $programVersion);
}

function mail_program_identifier($programKey, $programVersion){
  return strtolower(trim((string)$programKey)).'_'.strtolower(trim((string)$programVersion));
}

function approved_marketing_programs(){
  $raw = strtolower(ops_value('APPROVED_MARKETING_PROGRAMS'));
  $out = [];
  foreach (preg_split('/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) as $item) {
    $item = preg_replace('/[^a-z0-9_:-]/', '', $item);
    if ($item !== '') $out[$item] = true;
  }
  return $out;
}

function marketing_program_approved($programKey, $programVersion='v1'){
  $approved = approved_marketing_programs();
  $key = strtolower(trim((string)$programKey));
  $version = strtolower(trim((string)$programVersion));
  return isset($approved[$key.'_'.$version])
    || isset($approved[$key.':'.$version]);
}

function email_sending_enabled(){
  return ops_flag('EMAIL_SENDING_ENABLED');
}

/* Can an email leave the site right now? The sending switch is on and both email keys are set. The sign-in help pages
   ask this before they say "check your email" (go-live audit 2026-11-12, #15). */
function mail_can_send(){
  return email_sending_enabled() && trim((string)(getenv('RESEND_API_KEY') ?: '')) !== '' && trim((string)(getenv('RESEND_FROM') ?: '')) !== '';
}

/* What a sign-in help page says in place of "check your email" while no email can be sent (trusted HTML). */
function mail_unavailable_notice(){
  $support = function_exists('company_setting') ? trim((string)company_setting('support_email')) : '';
  return '<b>Sign-in emails are not available yet.</b> '.($support !== ''
    ? 'Write to <a href="mailto:'.esc($support).'">'.esc($support).'</a> and we will help you sign in.'
    : 'Please <a href="/m/contact.php">contact us</a> and we will help you sign in.');
}

function crm_sync_contact($email, $name='', $source='', $stage='lead'){
  $l = mailer_db();
  $email = email_normalize($email);
  if (!$l || $email === '') return false;
  $name = trim((string)$name);
  $parts = preg_split('/\s+/', $name, 2);
  $first = substr((string)($parts[0] ?? ''), 0, 120);
  $last = substr((string)($parts[1] ?? ''), 0, 120);
  $source = substr(trim((string)$source), 0, 80);
  $stage = in_array($stage, ['lead','customer','subscriber','lapsed'], true) ? $stage : 'lead';
  $stmt = mysqli_prepare($l, "INSERT INTO m_crm_contacts
    (email,first_name,last_name,source,stage,first_seen_at,last_seen_at)
    VALUES (?,?,?,?,?,NOW(),NOW())
    ON DUPLICATE KEY UPDATE
      first_name=IF(VALUES(first_name)<>'',VALUES(first_name),first_name),
      last_name=IF(VALUES(last_name)<>'',VALUES(last_name),last_name),
      source=IF(source='',VALUES(source),source),
      stage=CASE
        WHEN stage IN ('customer','subscriber') THEN stage
        WHEN VALUES(stage) IN ('customer','subscriber') THEN VALUES(stage)
        ELSE stage
      END,
      last_seen_at=NOW()");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'sssss', $email, $first, $last, $source, $stage);
  return (bool)mysqli_stmt_execute($stmt);
}

function crm_set_consent($email, $status){
  $l = mailer_db();
  $email = email_normalize($email);
  $status = in_array($status, ['granted','withdrawn','suppressed','complained'], true) ? $status : 'unknown';
  if (!$l || $email === '') return false;
  crm_sync_contact($email);
  $suppressed = $status === 'granted' ? 0 : 1;
  $stmt = mysqli_prepare($l, "UPDATE m_crm_contacts
    SET consent_status=?, consent_updated_at=NOW(), suppressed=?, last_seen_at=NOW()
    WHERE email=?");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'sis', $status, $suppressed, $email);
  return (bool)mysqli_stmt_execute($stmt);
}

function is_suppressed($email){
  $l = mailer_db();
  $email = email_normalize($email);
  if (!$l || $email === '') return true;
  $stmt = mysqli_prepare($l, "SELECT 1 FROM m_suppress WHERE email=? LIMIT 1");
  if (!$stmt) return true;
  mysqli_stmt_bind_param($stmt, 's', $email);
  if (!mysqli_stmt_execute($stmt)) return true;
  return (bool)mysqli_fetch_row(mysqli_stmt_get_result($stmt));
}

function suppress_email($email, $reason='recipient_request', $source=''){
  $l = mailer_db();
  $email = email_normalize($email);
  if (!$l || $email === '') return false;
  $reason = substr(preg_replace('/[^a-z0-9_.-]/', '_', strtolower((string)$reason)), 0, 80);
  $source = substr(preg_replace('/[^a-zA-Z0-9_.:-]/', '_', (string)$source), 0, 80);
  if ($reason === '') $reason = 'recipient_request';
  /* A 'withdrawn' (an unticked box, at checkout or elsewhere) never replaces a stronger suppression already on file (a
     bounce, a complaint, an unsubscribe request): review_request_open() sets aside only a checkout 'withdrawn', so a
     complaint overwritten by one would let a review request through. source is assigned before reason because MySQL
     applies these left to right, and both tests must read the reason on file. */
  $stmt = mysqli_prepare($l, "INSERT INTO m_suppress (email,reason,source,created_at,updated_at)
    VALUES (?,?,?,NOW(),NOW())
    ON DUPLICATE KEY UPDATE
      source=IF(VALUES(reason)='withdrawn' AND reason<>'withdrawn',source,VALUES(source)),
      reason=IF(VALUES(reason)='withdrawn' AND reason<>'withdrawn',reason,VALUES(reason)),
      updated_at=NOW()");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'sss', $email, $reason, $source);
  $ok = (bool)mysqli_stmt_execute($stmt);
  $cancel = mysqli_prepare($l, "UPDATE m_email_queue
    SET status='suppressed',delivery_status='suppressed',error='marketing suppressed',claimed_at=NULL
    WHERE to_email=? AND message_kind='marketing' AND status IN ('queued','processing')");
  if ($cancel) {
    mysqli_stmt_bind_param($cancel, 's', $email);
    mysqli_stmt_execute($cancel);
  }
  crm_set_consent($email, in_array($reason, ['complaint','complained'], true) ? 'complained' : 'suppressed');
  return $ok;
}

function unsuppress_email($email){
  $l = mailer_db();
  $email = email_normalize($email);
  if (!$l || $email === '') return false;
  /*
   * A new opt-in may reverse a recipient-request suppression. Provider safety
   * suppressions (bounce/complaint) require an operator/provider resolution.
   */
  $stmt = mysqli_prepare($l, "DELETE FROM m_suppress
    WHERE email=? AND reason IN ('recipient_request','withdrawn','legacy_opt_out')");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 's', $email);
  return (bool)mysqli_stmt_execute($stmt);
}

function consent_record($email, $granted, $source=''){
  $l = mailer_db();
  $email = email_normalize($email);
  $secret = _app_secret();
  if (!$l || $email === '' || $secret === '') return false;
  $source = substr(preg_replace('/[^a-zA-Z0-9_.:-]/', '_', (string)$source), 0, 80);
  if ($source === '') $source = 'unspecified';
  $action = $granted ? 'granted' : 'withdrawn';
  $legal = substr(trim((string)(getenv('MARKETING_LEGAL_VERSION') ?: 'privacy-2026-07')), 0, 40);
  $ipHash = hash_hmac('sha256', client_ip(), $secret);
  $stmt = mysqli_prepare($l, "INSERT INTO m_marketing_consent_events
    (email,channel,action,source,legal_version,ip_hash,created_at)
    VALUES (?,'email',?,?,?,?,NOW())");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'sssss', $email, $action, $source, $legal, $ipHash);
  if (!mysqli_stmt_execute($stmt)) return false;
  crm_sync_contact($email, '', $source);
  if ($granted) {
    unsuppress_email($email);
    crm_set_consent($email, is_suppressed($email) ? 'suppressed' : 'granted');
  } else {
    suppress_email($email, 'withdrawn', $source);
    crm_set_consent($email, 'withdrawn');
  }
  return true;
}

function consent_ok($email){
  $l = mailer_db();
  $email = email_normalize($email);
  if (!$l || $email === '' || is_suppressed($email)) return false;
  $stmt = mysqli_prepare($l, "SELECT action FROM m_marketing_consent_events
    WHERE email=? AND channel='email' ORDER BY id DESC LIMIT 1");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 's', $email);
  if (!mysqli_stmt_execute($stmt)) return false;
  $row = mysqli_fetch_row(mysqli_stmt_get_result($stmt));
  return $row && hash_equals('granted', (string)$row[0]);
}

function lifecycle_event($email, $programKey, $programVersion, $stepKey, $type, $eventRef, $detail=''){
  $l = mailer_db();
  $email = email_normalize($email);
  if (!$l || $email === '' || $eventRef === '') return false;
  $stmt = mysqli_prepare($l, "INSERT IGNORE INTO m_lifecycle_events
    (email,program_key,program_version,step_key,event_type,event_ref,detail_code,occurred_at)
    VALUES (?,?,?,?,?,?,?,NOW())");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'sssssss', $email, $programKey, $programVersion, $stepKey, $type, $eventRef, $detail);
  return (bool)mysqli_stmt_execute($stmt);
}

function lifecycle_enroll($email, $programKey, $programVersion, $anchorRef=''){
  $l = mailer_db();
  $email = email_normalize($email);
  if (!$l || $email === '' || !consent_ok($email)) return false;
  $anchorRef = substr((string)$anchorRef, 0, 80);
  $stmt = mysqli_prepare($l, "INSERT IGNORE INTO m_lifecycle_enrollments
    (email,program_key,program_version,anchor_ref,status,enrolled_at)
    VALUES (?,?,?,?,'active',NOW())");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'ssss', $email, $programKey, $programVersion, $anchorRef);
  $ok = (bool)mysqli_stmt_execute($stmt);
  lifecycle_event(
    $email,
    $programKey,
    $programVersion,
    '',
    'enrolled',
    'enroll:'.hash('sha256', $email.'|'.$programKey.'|'.$programVersion.'|'.$anchorRef)
  );
  return $ok;
}

/* The plain-text twin of an HTML email (links kept as "label (url)"). Mail without a text part is
   more often filtered as spam and cannot be read by text-only apps. */
function mail_html_to_text($html){
  $t = preg_replace('~<(script|style)\b.*?</\1>~is', '', (string)$html);
  $t = preg_replace_callback('~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', static function($m){
    $label = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'));
    $url = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    return ($label === '' || $label === $url) ? $url : $label.' ('.$url.')';
  }, $t);
  $t = preg_replace('~<br\s*/?>~i', "\n", $t);
  $t = preg_replace('~</(p|h[1-6]|tr|table|div|li)>~i', "\n", $t);
  $t = preg_replace('~</t[dh]>~i', ' ', $t);
  $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
  $t = str_replace("\xC2\xA0", ' ', $t);
  $t = preg_replace('~[ \t]+~', ' ', $t);
  $t = preg_replace('~ ?\n ?~', "\n", $t);
  $t = preg_replace('~\n{3,}~', "\n\n", $t);
  return trim($t);
}

function resend_send($to, $name, $subject, $html, $messageRef='', $unsubscribeUrl=''){
  if (!email_sending_enabled()) return [false, 'SENDING_DISABLED'];
  $key = trim((string)(getenv('RESEND_API_KEY') ?: ''));
  $from = trim((string)(getenv('RESEND_FROM') ?: ''));
  if ($key === '' || $from === '') return [false, 'NO_KEY'];
  $payload = [
    'from' => $from,
    'to' => [$to],
    'subject' => $subject,
    'html' => $html,
    'text' => mail_html_to_text((string)$html),
  ];
  /* a reply reaches the support mailbox from Site settings, not the sending address (go-live audit 2026-11-12, #121) */
  $support = function_exists('company_setting') ? strtolower(trim((string)company_setting('support_email'))) : '';
  if ($support !== '' && filter_var($support, FILTER_VALIDATE_EMAIL) && $support !== strtolower(trim((string)$to))) $payload['reply_to'] = $support;
  if ($unsubscribeUrl !== '') {
    $payload['headers'] = [
      'List-Unsubscribe' => '<'.$unsubscribeUrl.'>',
      'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
    ];
  }
  $headers = [
    'Authorization: Bearer '.$key,
    'Content-Type: application/json',
  ];
  if ($messageRef !== '') $headers[] = 'Idempotency-Key: '.$messageRef;
  /* Tests replay the email service through this hook (callable(string $to, string $subject, string $messageRef):
     [bool, string]); nothing in the application sets it. Same idea as paystack_http_set(). */
  $transport = $GLOBALS['upward_resend_transport'] ?? null;
  if (is_callable($transport)) return $transport((string)$to, (string)$subject, (string)$messageRef);
  $ch = curl_init('https://api.resend.com/emails');
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
  ]);
  $response = curl_exec($ch);
  $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $curlError = curl_error($ch);
  if ($response === false) return [false, 'curl:'.substr($curlError, 0, 120)];
  $decoded = json_decode((string)$response, true);
  if ($code >= 200 && $code < 300 && !empty($decoded['id'])) return [true, (string)$decoded['id']];
  return [false, 'http'.$code];
}

function mail_enqueue($to, $name, $flow, $subject, $html, $dedupe=null, $delayDays=0){
  $l = mailer_db();
  $to = email_normalize($to);
  $flow = substr(preg_replace('/[^a-z0-9_]/', '', strtolower((string)$flow)), 0, 40);
  if (!$l || $to === '' || $flow === '' || app_url() === '') return false;
  list($programKey, $programVersion, $stepKey) = mail_program($flow);
  $transactional = mail_is_transactional($flow);
  if (!$transactional) {
    if (!mail_marketing_allowed($to, $flow, $programKey, $programVersion)) return false;
  }
  $unsubscribe = $transactional ? '' : unsub_url($to);
  if (!$transactional && $unsubscribe === '') return false;
  $html = str_replace('{{UNSUB}}', $unsubscribe, (string)$html);
  $notice = $transactional
    ? 'You are receiving this essential account or order message because you used Upward.'
    : (((string)$flow === 'partner_notice')
        ? 'You are receiving this because you are an Upward Brand Partner. <a href="'.$unsubscribe.'" style="color:#6e776e">Unsubscribe</a>.'
        : (((string)$flow === 'back_in_stock')
            ? 'You asked us to tell you when this product was back in stock. This is the only email that request sends. <a href="'.$unsubscribe.'" style="color:#6e776e">Unsubscribe</a>.'
            : (((string)$flow === 'review_request')
                ? 'You are receiving this because you ordered from Upward. We ask once per order, with one reminder. <a href="'.$unsubscribe.'" style="color:#6e776e">Unsubscribe</a>.'
                : 'You opted in to Upward email. <a href="'.$unsubscribe.'" style="color:#6e776e">Unsubscribe</a>.')));
  $html = str_replace('{{FOOTER_NOTICE}}', $notice, $html);
  $messageKind = $transactional ? 'transactional' : 'marketing';
  $delayDays = max(0, min(365, (int)$delayDays));
  $dedupe = $dedupe === null ? null : substr((string)$dedupe, 0, 190);
  $messageRef = $dedupe === null
    ? 'em_'.bin2hex(random_bytes(16))
    : 'em_'.substr(hash('sha256', $dedupe), 0, 32);
  $payloadHash = hash('sha256', (string)$subject."\0".$html);
  $stmt = mysqli_prepare($l, "INSERT IGNORE INTO m_email_queue
    (message_ref,to_email,to_name,flow,program_key,program_version,step_key,message_kind,
     subject,html,payload_sha256,status,delivery_status,dedupe_key,scheduled_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,'queued','pending',?,DATE_ADD(NOW(),INTERVAL ? DAY))");
  if (!$stmt) return false;
  $name = substr(trim((string)$name), 0, 190);
  $subject = substr(trim((string)$subject), 0, 255);
  mysqli_stmt_bind_param(
    $stmt,
    'ssssssssssssi',
    $messageRef,
    $to,
    $name,
    $flow,
    $programKey,
    $programVersion,
    $stepKey,
    $messageKind,
    $subject,
    $html,
    $payloadHash,
    $dedupe,
    $delayDays
  );
  if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) return false;
  lifecycle_event($to, $programKey, $programVersion, $stepKey, 'queued', 'queue:'.$messageRef);
  if ($transactional && $delayDays === 0) mail_send_now($messageRef);
  return true;
}

/* Account emails (setup links, password resets, receipts) go out at once instead of waiting for
   the next scheduled run, so a member who asks for a link gets it while they wait. If this send
   fails the message stays queued and the scheduler retries it as before. */
function mail_send_now($messageRef){
  $l = mailer_db();
  if (!$l || !email_sending_enabled()) return false;
  if (trim((string)(getenv('RESEND_API_KEY') ?: '')) === '' || trim((string)(getenv('RESEND_FROM') ?: '')) === '') return false;
  mysqli_begin_transaction($l);
  $stmt = mysqli_prepare($l, "SELECT * FROM m_email_queue WHERE message_ref=? AND status='queued' AND message_kind='transactional'
    AND scheduled_at<=NOW() LIMIT 1 FOR UPDATE SKIP LOCKED");
  mysqli_stmt_bind_param($stmt, 's', $messageRef);
  mysqli_stmt_execute($stmt);
  $message = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  if (!$message) { mysqli_commit($l); return false; }
  $claim = mysqli_prepare($l, "UPDATE m_email_queue SET status='processing',claimed_at=NOW() WHERE id=? AND status='queued'");
  mysqli_stmt_bind_param($claim, 'i', $message['id']);
  mysqli_stmt_execute($claim);
  if (mysqli_stmt_affected_rows($claim) !== 1) { mysqli_rollback($l); return false; }
  mysqli_commit($l);
  list($ok, $result) = resend_send($message['to_email'], $message['to_name'], $message['subject'], $message['html'], $message['message_ref'], '');
  if ($ok) {
    $done = mysqli_prepare($l, "UPDATE m_email_queue SET status='sent',delivery_status='submitted',provider_id=?,sent_at=NOW(),
      attempts=attempts+1,error=NULL,claimed_at=NULL WHERE id=? AND status='processing'");
    mysqli_stmt_bind_param($done, 'si', $result, $message['id']);
    mysqli_stmt_execute($done);
    lifecycle_event($message['to_email'], $message['program_key'], $message['program_version'], $message['step_key'], 'submitted', 'submitted:'.$message['message_ref']);
    return true;
  }
  $back = mysqli_prepare($l, "UPDATE m_email_queue SET status='queued',claimed_at=NULL,error=? WHERE id=? AND status='processing'");
  $error = substr((string)$result, 0, 500);
  mysqli_stmt_bind_param($back, 'si', $error, $message['id']);
  mysqli_stmt_execute($back);
  return false;
}

/* The support mailbox from Site settings, as the last line every email carries ("Questions? Write to ..."), or ''. */
function email_support_line(){
  $support = function_exists('company_setting') ? trim((string)company_setting('support_email')) : '';
  if ($support === '' || !filter_var($support, FILTER_VALIDATE_EMAIL)) return '';
  return '<span style="font-size:13px;color:#39413c">Questions? Write to <a href="mailto:'.esc($support).'" style="color:#8a6420">'.esc($support).'</a>.</span><br>';
}

/* One layout for every email. $heading is plain text: an entity a caller wrote ("&mdash;") is turned into its character
   before the heading is escaped, so no email shows a literal "&mdash;" (go-live audit 2026-11-12, #56). The footer gives
   the support address, so every order email ends with how to reach a person (#121). */
function email_layout($heading, $bodyHtml, $cta=null){
  $heading = html_entity_decode((string)$heading, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $ctaHtml = '';
  if (is_array($cta) && !empty($cta['url']) && !empty($cta['label'])) {
    $ctaHtml = '<a href="'.esc($cta['url']).'" style="display:inline-block;background:#1c1a16;color:#ffffff;text-decoration:none;font-weight:bold;font-size:16px;padding:14px 30px;border-radius:8px;font-family:Arial,Helvetica,sans-serif">'.esc($cta['label']).'</a>';
  }
  /* Same look as the site: a green band with the Upward name, white body, plain sans-serif. */
  return '<!doctype html><html><body style="margin:0;background:#faf6ef"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf6ef"><tr><td align="center" style="padding:30px 14px">'
    .'<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e8e1d4">'
    .'<tr><td style="padding:18px 32px;background:#1c1a16"><span style="font-family:Arial,Helvetica,sans-serif;font-size:22px;font-weight:bold;color:#ffffff"><span style="color:#b8862b">&#9728;</span> Upward</span></td></tr>'
    .'<tr><td style="padding:26px 32px 0"><h1 style="font-family:Arial,Helvetica,sans-serif;font-weight:bold;font-size:24px;line-height:1.25;color:#1c1a16;margin:0 0 14px">'.esc($heading).'</h1></td></tr>'
    .'<tr><td style="padding:0 32px 6px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;color:#39413c">'.$bodyHtml.'</td></tr>'
    .($ctaHtml !== '' ? '<tr><td style="padding:8px 32px 30px">'.$ctaHtml.'</td></tr>' : '<tr><td style="height:18px"></td></tr>')
    .'<tr><td style="padding:18px 32px;background:#faf6ef;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.6;color:#6b655c">'
    .email_support_line()
    .esc(function_exists('company_setting') ? company_setting('legal_name', 'Upward Biotechnology International') : 'Upward Biotechnology International')
    .(function_exists('company_setting') && company_setting('address') !== '' ? '<br>'.esc(company_setting('address')) : '').'<br>{{FOOTER_NOTICE}}'
    .'</td></tr></table></td></tr></table></body></html>';
}

function tpl_welcome($name){
  @include_once __DIR__.'/offers.php';
  $offer = function_exists('welcome_offer') ? welcome_offer() : null;
  $hello = $name ? ' '.esc($name) : '';
  if ($offer) {
    $code = strtoupper((string)$offer['code']); $pct = (int)$offer['value'];
    $body = '<p style="margin:0 0 14px">Welcome to Upward'.$hello.'. Here is your code: <b style="font-size:18px">'.esc($code).'</b>, '.esc(welcome_offer_line($offer)).'.</p>'
      .'<p style="margin:0 0 14px">Enter it in your bag. It comes off the single bottles in that order; a pack keeps its own price. Every bottle does one job, and every ingredient is named on the label where you can read it.</p>';
    return ['Your '.$pct.'% is inside.', email_layout('One bottle. One job. The whole label.', $body, ['label'=>'Pick your bottle','url'=>app_url().'/m/shop.php'])];
  }
  $body = '<p style="margin:0 0 14px">Welcome to Upward'.$hello.'. Pick the thing that is bothering you, and we show you the one bottle built for it, with every ingredient named on the label.</p>';
  return ['Welcome to Upward.', email_layout('One bottle. One job. The whole label.', $body, ['label'=>'Pick your bottle','url'=>app_url().'/m/shop.php'])];
}

function tpl_welcome2($name){
  $hello = $name ? ' '.esc($name) : '';
  $body = '<p style="margin:0 0 14px">Hi'.$hello.'. Not sure which bottle is yours? Seven questions, sixty seconds.</p>'
    .'<p style="margin:0 0 14px">Tell us what is bothering you and when it shows. You get the one bottle built for it, the printed dose, the guide to read, and a straight answer to whatever stopped you last time.</p>';
  return ['Not sure which bottle? Sixty seconds.', email_layout('Stop guessing. Get the one bottle built for you.', $body, ['label'=>'Find my bottle','url'=>app_url().'/m/quiz.php'])];
}

function tpl_welcome3($name){
  @include_once __DIR__.'/offers.php';
  $hello = $name ? ' '.esc($name) : '';
  $line = function_exists('routine_line') ? routine_line() : '';
  /* Smartship is named only where it is offered (smartship_offered() in inc/smartship.php) */
  $pct = (function_exists('smartship_offered') && smartship_offered() && function_exists('subscription_discount_percent')) ? subscription_discount_percent() : null;
  $body = '<p style="margin:0 0 14px">Hi'.$hello.'. '.($pct ? 'Two ways the price comes down.' : 'Here is how the price comes down.').'</p>'
    .($line !== '' ? '<p style="margin:0 0 14px"><b>Build a routine.</b> '.esc($line).'</p>' : '')
    .($pct ? '<p style="margin:0 0 14px"><b>Smartship.</b> '.esc(rtrim(rtrim(number_format((float)$pct, 1), '0'), '.')).'% off every delivery, a reminder before each one, pause or cancel online any time.</p>' : '')
    .'<p style="margin:0 0 14px">Either way, the full label is on every product page before you buy.</p>';
  return ['How the saving works.', email_layout('Two bottles, one saving.', $body, ['label'=>'Build my routine','url'=>app_url().'/m/shop.php'])];
}

/* The abandoned-bag emails: reminder 1 two hours after the bag was saved, 2 after a day, 3 after three days
   (lifecycle_generate()). Each shows the bag with its prices in the shopper's own currency, as the bag showed them, and
   one button that brings the bag back. $items are the lines still on sale (abandoned_cart_lines()): name, qty, line, and
   for a bundle inside its dates 'ends' (when its bundle price ends, in words). $opts: url (the button), dropped (lines
   no longer on sale: [name, bundle]), offer (reminder 3 only: the welcome code sentence, or ''). */
function tpl_abandoned($name, $items, $subtotal, $currency = 'USD', $step = 1, array $opts = []){
  $currency = strtoupper((string)$currency) ?: 'USD';
  $fmt = static function ($n) use ($currency) { return function_exists('money_in') ? money_in((float)$n, $currency) : money($n); };
  $cell = 'padding:9px 0;border-bottom:1px solid #efe7d6;vertical-align:top';
  $rows = ''; $gross = 0.0;
  foreach ((array)$items as $item) {
    $line = (float)($item['line'] ?? 0); $gross += $line;
    $ends = trim((string)($item['ends'] ?? ''));
    $rows .= '<tr><td style="'.$cell.'">'.esc($item['name'] ?? 'Item').' &times; '.max(1, (int)($item['qty'] ?? 1))
      .($ends !== '' ? '<br><span style="font-size:13px;color:#8a6420">Bundle price until '.esc($ends).'</span>' : '')
      .'</td><td align="right" style="'.$cell.';white-space:nowrap;padding-left:12px">'.esc($fmt($line)).'</td></tr>';
  }
  $saving = round($gross - (float)$subtotal, 2);
  if ($saving >= 0.01) $rows .= '<tr><td style="padding:9px 0 0;color:#2f6b4f">You save</td><td align="right" style="padding:9px 0 0;color:#2f6b4f;white-space:nowrap">&minus;'.esc($fmt($saving)).'</td></tr>';
  $rows .= '<tr><td style="padding:9px 0 0"><b>Subtotal</b></td><td align="right" style="padding:9px 0 0;white-space:nowrap"><b>'.esc($fmt($subtotal)).'</b></td></tr>';
  $table = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:4px 0 16px">'.$rows.'</table>';
  $gone = '';
  foreach ((array)($opts['dropped'] ?? []) as $d) {
    $gone .= '<p style="margin:0 0 14px;font-size:14px;color:#6b655c">'.(!empty($d[1])
      ? 'The '.esc($d[0]).' offer has ended, so it is no longer in your bag.'
      : esc($d[0]).' is not available right now, so we left it out.').'</p>';
  }
  $hi = 'Hi '.($name ? esc($name) : 'there').'.';
  $cta = ['label' => 'Back to my bag', 'url' => (string)($opts['url'] ?? '') ?: app_url().'/m/cart.php'];
  $step = max(1, min(3, (int)$step));
  if ($step === 2) {
    $guarantee = function_exists('money_back_line') ? money_back_line() : '';
    $body = '<p style="margin:0 0 14px">'.$hi.' Your bag is still saved, just as you left it.</p>'.$table.$gone
      .'<p style="margin:0 0 14px">Each bottle does one job, and every ingredient is named on the label.'.($guarantee !== '' ? ' Your order comes with our '.esc($guarantee).'.' : '').'</p>';
    return ['Your bag is still here', email_layout('Your picks are still in your bag.', $body, $cta)];
  }
  if ($step === 3) {
    $offer = trim((string)($opts['offer'] ?? ''));
    $body = '<p style="margin:0 0 14px">'.$hi.' This is the last email we will send about this bag.</p>'.$table.$gone
      .($offer !== '' ? '<p style="margin:0 0 14px">'.$offer.'</p>' : '')
      .'<p style="margin:0 0 14px">If now is not the right time, that is fine. The button below brings your bag back whenever you are ready.</p>';
    return ['One last note about your bag', email_layout('One last note about your bag.', $body, $cta)];
  }
  $body = '<p style="margin:0 0 14px">'.$hi.' We saved your bag, so it is ready when you are.</p>'.$table.$gone
    .'<p style="margin:0 0 14px">The full label is on every product page, so you can check each dose before you order.</p>';
  return ['You left something in your bag', email_layout('Your bag is saved.', $body, $cta)];
}

function tpl_replenishment($name, $what){
  $body = '<p style="margin:0 0 14px">Hi'.($name ? ' '.esc($name) : '').'. It may be time to review your supply of <b>'.esc($what).'</b>.</p>'
    .'<p style="margin:0 0 14px">Check the current label and your routine before deciding whether to reorder.</p>';
  return ['Time to review your Upward routine?', email_layout('A simple routine check-in.', $body, ['label'=>'Review the collection','url'=>app_url().'/m/shop.php'])];
}

function tpl_winback($name){
  $body = '<p style="margin:0 0 14px">Hi'.($name ? ' '.esc($name) : '').'. It has been a while since your last Upward order.</p>'
    .'<p style="margin:0 0 14px">If your needs have changed, review the current collection and product information before choosing your next step.</p>';
  return ['A check-in from Upward', email_layout('Your routine may have changed.', $body, ['label'=>'See what is current','url'=>app_url().'/m/shop.php'])];
}

/* The review request: up to three bottles of one order (review_request_items() in inc/reviews.php), each with five
   stars that open the review form for that order with the rating chosen. No discount, no pitch. */
function tpl_review_request($name, array $items, $ref){
  @include_once __DIR__.'/reviews.php';
  $first = trim((string)(preg_split('/\s+/', trim((string)$name))[0] ?? ''));
  $rows = '';
  foreach ($items as $item) {
    $stars = '';
    for ($n = 1; $n <= 5; $n++) {
      $link = function_exists('review_link') ? review_link($ref, (int)$item['pid'], $n) : '';
      if ($link !== '') $stars .= '<a href="'.esc($link).'" aria-label="'.$n.' star'.($n > 1 ? 's' : '').'" style="color:#b8862b;text-decoration:none;font-size:28px;line-height:1;padding:0 2px">&#9733;</a>';
    }
    $rows .= '<tr><td style="padding:10px 0;border-bottom:1px solid #efe7d6"><b>'.esc((string)$item['name']).'</b><br>'.$stars.'</td></tr>';
  }
  $what = (string)($items[0]['name'] ?? 'your order');
  $body = '<p style="margin:0 0 14px">Hi'.($first !== '' ? ' '.esc($first) : '').'. How is '.esc($what).' working for you? Tap a star to rate it, then add a few words if you like.</p>'
    .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 14px">'.$rows.'</table>'
    .'<p style="margin:0 0 14px">Share your own experience. If you name a medical condition or medicine, we show your star rating only.</p>';
  $cta = function_exists('review_link') ? review_link($ref, (int)($items[0]['pid'] ?? 0)) : '';
  return ['How is '.$what.' working for you?', email_layout('Tell us how it is going.', $body, $cta !== '' ? ['label'=>'Write a review','url'=>$cta] : null)];
}

/* Buyers who did not tick the checkout box may still get a review request where the owner allows it: the email has a
   paid order shipped to a country in REVIEW_REQUEST_COUNTRIES, and has never unsubscribed, opted out in the account,
   bounced or complained. Not ticking the box at checkout (a 'withdrawn' event and suppression from 'checkout') is the
   only "no" this sets aside, with its other form: ticking the box and unticking it again before paying (save-bag.php
   takes its own grant back as 'checkout_untick'). Blank countries: nobody without opt-in. */
function review_request_countries(){
  $out = [];
  foreach (preg_split('/[\s,;]+/', strtoupper(function_exists('ops_value') ? ops_value('REVIEW_REQUEST_COUNTRIES') : ''), -1, PREG_SPLIT_NO_EMPTY) as $code) if (preg_match('/^[A-Z]{2}$/', $code)) $out[$code] = $code;
  return array_values($out);
}
function review_request_open($email){
  $l = mailer_db();
  $email = email_normalize($email);
  $countries = review_request_countries();
  if (!$l || $email === '' || !$countries) return false;
  $in = "'".implode("','", $countries)."'";   /* two capital letters each, checked above */
  $order = mysqli_prepare($l, "SELECT 1 FROM m_orders WHERE email=? AND payment_status='captured'
    AND (CASE WHEN ship_country<>'' THEN ship_country ELSE country_code END) IN ({$in}) LIMIT 1");
  if (!$order) return false;
  mysqli_stmt_bind_param($order, 's', $email);
  if (!mysqli_stmt_execute($order) || !mysqli_fetch_row(mysqli_stmt_get_result($order))) return false;
  $suppressed = mysqli_prepare($l, "SELECT reason,source FROM m_suppress WHERE email=? LIMIT 1");
  if (!$suppressed) return false;
  mysqli_stmt_bind_param($suppressed, 's', $email);
  if (!mysqli_stmt_execute($suppressed)) return false;
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($suppressed));
  if ($row && !((string)$row['reason'] === 'withdrawn' && in_array((string)$row['source'], ['checkout', 'checkout_untick'], true))) return false;
  $withdrawn = mysqli_prepare($l, "SELECT 1 FROM m_marketing_consent_events WHERE email=? AND channel='email' AND action='withdrawn' AND source NOT IN ('checkout','checkout_untick') LIMIT 1");
  if (!$withdrawn) return false;
  mysqli_stmt_bind_param($withdrawn, 's', $email);
  if (!mysqli_stmt_execute($withdrawn)) return false;
  return !mysqli_fetch_row(mysqli_stmt_get_result($withdrawn));
}

function tpl_birthday($name, $code=''){
  $body = '<p style="margin:0 0 14px">Happy birthday'.($name ? ', '.esc($name) : '').'. We hope the year ahead brings more clarity and more good days.</p>';
  return ['A birthday note from Upward', email_layout('Happy birthday.', $body, ['label'=>'Visit Upward','url'=>app_url().'/m/index.php'])];
}

function tpl_password_reset($name, $link){
  $body = '<p style="margin:0 0 14px">Hi'.($name ? ' '.esc($name) : '').'. We received a request to reset your password. This link expires in one hour.</p>'
    .'<p style="margin:0 0 14px">If you did not request this, you can ignore this email.</p>';
  return ['Reset your Upward password', email_layout('Reset your password.', $body, ['label'=>'Choose a new password','url'=>$link])];
}

function queue_welcome($email, $name='', $source=''){
  $email = email_normalize($email);
  if ($email === '' || !consent_ok($email) || !marketing_program_approved('brand_welcome', 'v1')) return false;
  crm_sync_contact($email, $name, $source);
  lifecycle_enroll($email, 'brand_welcome', 'v1', substr((string)$source, 0, 80));
  list($subject1, $html1) = tpl_welcome($name);
  $first = mail_enqueue($email, $name, 'welcome', $subject1, $html1, 'brand-welcome-v1:day0:'.$email, 0);
  list($subject2, $html2) = tpl_welcome2($name);
  mail_enqueue($email, $name, 'welcome2', $subject2, $html2, 'brand-welcome-v1:day3:'.$email, 3);
  list($subject3, $html3) = tpl_welcome3($name);
  mail_enqueue($email, $name, 'welcome3', $subject3, $html3, 'brand-welcome-v1:day10:'.$email, 10);
  return $first;
}

function queue_password_reset($email, $name, $link){
  list($subject, $html) = tpl_password_reset($name, $link);
  return mail_enqueue($email, $name, 'password_reset', $subject, $html, null);
}

/* ---------- abandoned bags ----------
   A bag is saved (m_carts, one row per address) only for someone who agreed to marketing email, when their address
   becomes known: an add to the bag, the email sign-up, the quiz, the free guide, sign-in, a new account, or the email
   typed at checkout with "Email me offers" ticked (m/save-bag.php). lifecycle_generate() then sends up to three
   reminders, timed from saved_at. */

/* The signed link in an abandoned-bag email that brings the saved bag back in any browser (m/add.php?restore=). It names
   the saved bag (its id and when it was saved), so a bag saved again gets a new link. '' without APP_SECRET. */
function bag_restore_token($cartId, $savedAt){
  $secret = _app_secret();
  return $secret === '' ? '' : substr(hash_hmac('sha256', 'bag-restore|'.(int)$cartId.'|'.(string)$savedAt, $secret), 0, 32);
}
function bag_restore_url(array $cart){
  $token = bag_restore_token($cart['id'] ?? 0, $cart['saved_at'] ?? '');
  return $token === '' ? app_url().'/m/cart.php' : app_url().'/m/add.php?restore='.(int)$cart['id'].'&t='.$token;
}
/* What a restore link puts back: [product_id => qty] of the saved bag, or [] when the link is not one this site signed
   for that bag. m/add.php adds only what is still on sale. */
function bag_restore_items($cartId, $token){
  $l = mailer_db();
  $cartId = (int)$cartId; $token = (string)$token;
  if (!$l || $cartId <= 0 || !preg_match('/^[a-f0-9]{32}$/', $token)) return [];
  $st = mysqli_prepare($l, "SELECT id,items_json,saved_at FROM m_carts WHERE id=? LIMIT 1");
  if (!$st) return [];
  mysqli_stmt_bind_param($st, 'i', $cartId);
  if (!mysqli_stmt_execute($st)) return [];
  $cart = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  if (!$cart) return [];
  $want = bag_restore_token($cart['id'], (string)$cart['saved_at']);
  if ($want === '' || !hash_equals($want, $token)) return [];
  $out = [];
  foreach ((array)(json_decode((string)$cart['items_json'], true) ?: []) as $item) {
    $id = (int)($item['id'] ?? 0); $qty = max(1, min(20, (int)($item['qty'] ?? 1)));
    if ($id > 0) $out[$id] = $qty;
  }
  return $out;
}

/* The saved lines an email may still show: each line still on sale keeps the price it was saved with (a bundle keeps its
   bundle price, with when that price ends). A line no longer on sale, a bundle past its dates among them, is left out
   and named in $dropped ([name, is_bundle]), so no email offers an ended price. Returns [lines, dropped]. */
function abandoned_cart_lines(array $cart){
  $kept = []; $dropped = [];
  foreach ((array)(json_decode((string)($cart['items_json'] ?? ''), true) ?: []) as $item) {
    $id = (int)($item['id'] ?? 0);
    $row = $id > 0 ? product($id) : null;
    $bundle = !empty($item['bundle']) || ($row && function_exists('product_is_bundle') && product_is_bundle($row));
    if (!$row) {
      $stored = $id > 0 && function_exists('product_row') ? product_row($id) : null;
      $dropped[] = [(string)($stored['product_name'] ?? ($item['name'] ?? 'An item')), $bundle || ($stored && function_exists('product_is_bundle') && product_is_bundle($stored))];
      continue;
    }
    $line = ['id'=>$id, 'name'=>(string)($item['name'] ?? $row['product_name']), 'qty'=>max(1, (int)($item['qty'] ?? 1)), 'line'=>(float)($item['line'] ?? 0),
             'bundle'=>$bundle ? 1 : 0, 'pack'=>!empty($item['pack']) ? 1 : 0];
    if ($bundle && function_exists('bundle_offer')) { $offer = bundle_offer($row); $line['ends'] = $offer['live'] ? bundle_ends_text($offer) : ''; }
    $kept[] = $line;
  }
  return [$kept, $dropped];
}

/* Has a message with this dedupe key been queued already? */
function mail_dedupe_exists($dedupe){
  $l = mailer_db();
  if (!$l) return false;
  $dedupe = substr((string)$dedupe, 0, 190);
  $st = mysqli_prepare($l, "SELECT 1 FROM m_email_queue WHERE dedupe_key=? LIMIT 1");
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 's', $dedupe);
  if (!mysqli_stmt_execute($st)) return false;
  return (bool)mysqli_fetch_row(mysqli_stmt_get_result($st));
}

/* Queue the next reminder for one saved bag that lifecycle_generate() found due. The bag's row is marked whether or not
   an email could go, so the scan moves on: 'no_consent' when the person unsubscribed or withdrew, 'expired' when
   nothing in it is on sale any more. Returns true when a reminder was queued. */
function abandoned_cart_remind(mysqli $l, array $cart){
  $step = (int)$cart['reminded'] + 1;
  if ($step < 1 || $step > 3) return false;
  $id = (int)$cart['id']; $was = $step - 1;
  $mark = static function (string $sql, string $types, ...$args) use ($l) {
    $st = mysqli_prepare($l, $sql);
    if (!$st) return false;
    mysqli_stmt_bind_param($st, $types, ...$args);
    return (bool)mysqli_stmt_execute($st);
  };
  $email = email_normalize($cart['email'] ?? '');
  /* bought: an order from this address since the bag was saved (any letter case; asked with a bound value, so the two
     tables' collations never meet) */
  $bought = mysqli_prepare($l, "SELECT 1 FROM m_orders WHERE email=? AND created_at>=? LIMIT 1");
  if (!$bought) return false;
  $savedAt = (string)$cart['saved_at'];
  mysqli_stmt_bind_param($bought, 'ss', $email, $savedAt);
  if (!mysqli_stmt_execute($bought)) return false;
  if (mysqli_fetch_row(mysqli_stmt_get_result($bought))) { $mark("UPDATE m_carts SET status='recovered' WHERE id=? AND reminded=?", 'ii', $id, $was); return false; }
  if ($email === '' || !consent_ok($email)) { $mark("UPDATE m_carts SET status='no_consent' WHERE id=? AND reminded=?", 'ii', $id, $was); return false; }
  list($items, $dropped) = abandoned_cart_lines($cart);
  if (!$items) { $mark("UPDATE m_carts SET status='expired' WHERE id=? AND reminded=?", 'ii', $id, $was); return false; }
  /* the saved subtotal holds the Mix & save of the whole bag; with a line gone it is the lines that are left */
  $subtotal = $dropped ? round(array_sum(array_column($items, 'line')), 2) : (float)$cart['subtotal'];
  $offer = '';
  if ($step === 3) {
    @include_once __DIR__.'/offers.php';
    $retail = !(function_exists('pricing_is_member_channel') && pricing_is_member_channel((string)($cart['price_channel'] ?? 'retail')));
    $bottle = false; foreach ($items as $it) if (empty($it['bundle']) && empty($it['pack'])) $bottle = true;
    $welcome = ($retail && $bottle && function_exists('welcome_offer')) ? welcome_offer() : null;
    if ($welcome && function_exists('promo_first_order_blocked') && !promo_first_order_blocked($welcome, $email, '') && welcome_offer_line($welcome) !== '') {
      $offer = 'First order with us? Code <b>'.esc(strtoupper((string)$welcome['code'])).'</b> gives you '.esc(welcome_offer_line($welcome))
        .'. Enter it in your bag. It comes off the single bottles; a bundle or pack keeps its own price.';
    }
  }
  list($subject, $html) = tpl_abandoned((string)$cart['name'], $items, $subtotal, (string)($cart['currency'] ?? 'USD'), $step,
    ['url' => bag_restore_url($cart), 'dropped' => $dropped, 'offer' => $offer]);
  $flow = $step === 1 ? 'abandoned_cart' : 'abandoned_cart'.$step;
  $dedupe = 'abandoned-v1:'.$id.':r'.$step.':'.(string)$cart['saved_at'];
  $queued = mail_enqueue($email, (string)$cart['name'], $flow, $subject, $html, $dedupe);
  if ($queued || mail_dedupe_exists($dedupe)) {
    $mark("UPDATE m_carts SET reminded=?,status='emailed',last_reminded_at=NOW() WHERE id=? AND reminded=?", 'iii', $step, $id, $was);
  }
  return $queued;
}

/* The item a reorder reminder names for an order: its dearest line, leaving out any bottle whose label sets a short
   program (product_program() in facts.php). Such a bottle is not a supply to top up, and its label sets a wait before it
   is taken again. '' when the order has no lines on record; null when every line is such a bottle, so nothing is sent. */
function replenishment_item(mysqli $l, int $orderId): ?string {
  $q = mysqli_query($l, "SELECT oi.name line_name,p.* FROM m_order_items oi LEFT JOIN eshop_products p ON p.product_id=oi.product_id WHERE oi.order_id=".$orderId." ORDER BY oi.price DESC,oi.id");
  if (!$q || mysqli_num_rows($q) === 0) return '';
  while ($line = mysqli_fetch_assoc($q)) {
    if ((string)($line['product_name'] ?? '') === '') $line['product_name'] = $line['line_name'];   /* a product since removed: go by the name on the order line */
    if (!product_program($line)) return (string)$line['line_name'];
  }
  return null;
}

function queue_replenishment($email, $name, $what, $key){
  list($subject, $html) = tpl_replenishment($name, $what);
  return mail_enqueue($email, $name, 'replenishment', $subject, $html, 'replenishment-v1:'.$key);
}

function queue_winback($email, $name){
  list($subject, $html) = tpl_winback($name);
  return mail_enqueue($email, $name, 'winback', $subject, $html, 'winback-v1:'.strtolower($email).':'.date('Ym'));
}

/* The quiz follow-up: a day after the quiz, to someone who opted in and has not bought. It repeats what they
   told us and shows the one bottle for it with its printed doses. $row is the m_quiz_answers record. */
function tpl_quiz_followup($row, $rec){
  @include_once __DIR__.'/offers.php';
  $problem = quiz_problems()[$row['goal']]['echo'] ?? 'your goal';
  $detail = quiz_answer_label('detail', (string)$row['detail'], (string)$row['goal']);
  $name = (string)($rec['entry']['name'] ?? 'the bottle for it');
  $o = (function_exists('product_outcome') && !empty($rec['entry']['sku'])) ? product_outcome((string)$rec['entry']['sku']) : ['promise' => '', 'outcome' => '', 'lead' => ''];
  $doses = $rec['doses'] ? implode(', ', array_map(static fn($d) => $d[0].' '.$d[1], $rec['doses'])) : '';
  $pid = $rec['primary'] ? (int)$rec['primary']['product_id'] : 0;
  $price = $rec['primary'] ? money((float)$rec['primary']['price']) : '';
  $offer = function_exists('welcome_offer') ? welcome_offer() : null;
  $body = '<p style="margin:0 0 14px">Yesterday you told us '.esc($problem).esc(quiz_detail_clause((string)$row['goal'], (string)$row['detail'])).'. Here is where we would start.</p>'
    .'<p style="margin:0 0 14px"><b>'.esc($name).'</b>'.($o['lead'] !== '' ? ': '.esc($o['lead']) : ($doses !== '' ? ' prints '.esc($doses).' on the label.' : '.')).($o['outcome'] !== '' ? ' '.esc($o['outcome']).'&dagger;' : '').'</p>';
  if ($offer) $body .= '<p style="margin:0 0 14px">Your welcome code <b>'.esc(strtoupper((string)$offer['code'])).'</b> takes '.esc(welcome_offer_line($offer)).'.</p>';
  if (!empty($rec['learn'])) $body .= '<p style="margin:0 0 14px;color:#6e776e;font-size:13px">Read how it works first: <a href="'.esc(app_url().learn_url($rec['learn']['slug'])).'">'.esc($rec['learn']['title']).'</a>.'.(!empty($rec['money_back']) ? ' '.esc(ucfirst((string)$rec['money_back'])).'.' : '').'</p>';
  $body .= '<p style="margin:0;color:#6e776e;font-size:12px">&dagger; These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure, or prevent any disease.</p>';
  $cta = $pid ? ['label'=>'Get '.$name.($price !== '' ? ' · '.$price : ''), 'url'=>app_url().'/m/product.php?id='.$pid] : ['label'=>'Find your routine', 'url'=>app_url().'/m/quiz.php'];
  $subject = ($o['promise'] !== '' ? $o['promise'].' ' : 'Here is the bottle for it. ').$name.'.';
  return [$subject, email_layout($o['promise'] !== '' ? $o['promise'] : 'The one bottle for what you told us.', $body, $cta)];
}

function queue_quiz_followup($row){
  @include_once __DIR__.'/quiz_engine.php';
  if (!function_exists('quiz_recommend')) return false;
  $rec = quiz_recommend(['goal'=>(string)$row['goal'], 'detail'=>(string)$row['detail']]);
  if (!$rec['entry']) return false;
  list($subject, $html) = tpl_quiz_followup($row, $rec);
  return mail_enqueue($row['email'], '', 'quiz_followup', $subject, $html, 'quiz-followup-v1:'.strtolower((string)$row['email']).':'.(int)$row['id']);
}

function tpl_back_in_stock($what, $pid){
  $body = '<p style="margin:0 0 14px"><b>'.esc($what).'</b> is back in stock.</p>'
    .'<p style="margin:0 0 14px">You asked us to let you know. Stock is not held for you, so it is first come, first served.</p>';
  return [$what.' is back in stock', email_layout('It is back.', $body, ['label'=>'See it','url'=>app_url().'/m/product.php?id='.(int)$pid])];
}

function queue_back_in_stock($email, $what, $pid, $requestId){
  list($subject, $html) = tpl_back_in_stock($what, $pid);
  return mail_enqueue($email, '', 'back_in_stock', $subject, $html, 'back-in-stock-v1:'.(int)$requestId);
}

/* One request per order ('review-v1:'.ref) and one reminder ('review-v1:r2:'.ref); the keys make a third impossible. */
function queue_review_request($email, $name, array $items, $ref, $reminder = false){
  if (!$items) return false;
  list($subject, $html) = tpl_review_request($name, $items, $ref);
  return mail_enqueue($email, $name, 'review_request', $subject, $html, ($reminder ? 'review-v1:r2:' : 'review-v1:').$ref);
}

function queue_birthday($email, $name, $code, $year){
  list($subject, $html) = tpl_birthday($name, $code);
  return mail_enqueue($email, $name, 'birthday', $subject, $html, 'birthday-v1:'.strtolower($email).':'.$year);
}

function broadcast_audience($which){
  $l = mailer_db();
  if (!$l || !ops_flag('BROADCASTS_ENABLED') || !marketing_program_approved('broadcast', 'v1')) return [];
  $which = in_array($which, ['all','customers','leads','subscribers'], true) ? $which : 'all';
  $where = "consent_status='granted' AND suppressed=0";
  if ($which === 'customers') $where .= ' AND paid_order_count>0';
  if ($which === 'leads') $where .= ' AND paid_order_count=0';
  if ($which === 'subscribers') $where .= " AND stage='subscriber'";
  $query = mysqli_query($l, "SELECT email,TRIM(CONCAT(first_name,' ',last_name)) name
    FROM m_crm_contacts WHERE $where ORDER BY email LIMIT 10000");
  $out = [];
  if ($query) while ($row = mysqli_fetch_assoc($query)) {
    if (consent_ok($row['email'])) $out[$row['email']] = $row['name'];
  }
  return $out;
}

function broadcast_count($which){
  return count(broadcast_audience($which));
}

function mail_broadcast($which, $subject, $bodyHtml, $tag){
  if (!ops_flag('BROADCASTS_ENABLED') || !marketing_program_approved('broadcast', 'v1')) return [0,0];
  $recipients = broadcast_audience($which);
  $html = email_layout($subject, $bodyHtml, null);
  $queued = 0;
  foreach ($recipients as $email => $name) {
    if (mail_enqueue($email, $name, 'broadcast', $subject, $html, 'broadcast-v1:'.$tag.':'.$email)) $queued++;
  }
  return [$queued, count($recipients)];
}

function queue_verify($email, $name=''){
  $l = mailer_db();
  $email = email_normalize($email);
  if (!$l || $email === '' || app_url() === '') return false;
  $token = bin2hex(random_bytes(24));
  $stmt = mysqli_prepare($l, "INSERT INTO m_email_verify (email,token,verified,created_at,verified_at)
    VALUES (?,?,0,NOW(),NULL)
    ON DUPLICATE KEY UPDATE token=VALUES(token),verified=0,created_at=NOW(),verified_at=NULL");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'ss', $email, $token);
  if (!mysqli_stmt_execute($stmt)) return false;
  $link = app_url().'/m/verify.php?e='.rawurlencode($email).'&t='.rawurlencode($token);
  $body = '<p style="margin:0 0 14px">Confirm this email address to finish securing your Upward account.</p>';
  $html = email_layout('Confirm your email.', $body, ['label'=>'Confirm email','url'=>$link]);
  return mail_enqueue($email, $name, 'verify', 'Confirm your Upward email', $html, 'verify:'.hash('sha256', $email.'|'.$token));
}

function known_email(){
  if (function_exists('current_user')) {
    $user = current_user();
    if ($user && !empty($user['email'])) return [$user['email'], (string)($user['first_name'] ?? '')];
  }
  if (!empty($_SESSION['m_lead_email'])) return [$_SESSION['m_lead_email'], ''];
  return [null, null];
}

/* This session's bag as the bag page shows it: every line priced in the shopper's own currency and at their own price
   level by cart_compute() (orders.php), a bundle at its bundle price, and the subtotal after Mix & save (before any code,
   delivery or tax). A Smartship line is kept at its one-time price: the email's link brings it back as a one-time line.
   null when the bag is empty or nothing in it is on sale. */
function cart_snapshot(){
  if (empty($_SESSION['mcart'])) return null;
  @include_once __DIR__.'/orders.php';
  if (!function_exists('cart_compute')) return null;
  $t = cart_compute();
  $items = [];
  foreach ((array)($t['items'] ?? []) as $it) {
    $items[] = ['id'=>(int)$it['product_id'], 'name'=>(string)$it['name'], 'qty'=>(int)$it['qty'], 'price'=>(float)$it['price'], 'line'=>(float)$it['line'],
                'bundle'=>!empty($it['is_bundle']) ? 1 : 0, 'pack'=>!empty($it['is_pack']) ? 1 : 0];
  }
  if (!$items) return null;
  $currency = strtoupper((string)($t['currency'] ?? 'USD')) ?: 'USD';
  return ['items'=>$items, 'subtotal'=>round(max(0, (float)$t['subtotal'] - (float)($t['qty_savings'] ?? 0)), $currency === 'USD' ? 2 : 0),
          'currency'=>$currency, 'country_code'=>substr(strtoupper((string)($t['country_code'] ?? '')), 0, 2), 'price_channel'=>substr((string)($t['price_channel'] ?? 'retail'), 0, 32)];
}

/* Save this session's bag for an address so the abandoned-bag reminders can bring the shopper back. $email defaults to
   the one this visit knows (the signed-in account, else the address given on a form). Saved only for someone with
   marketing consent: without it nothing is stored. Saving the same bag again leaves its reminders where they are; a
   changed bag starts them again. An empty bag marks the saved one as done. */
function snapshot_cart_if_known($email = null, $name = ''){
  $l = mailer_db();
  if (!$l) return false;
  if ($email === null) list($email, $name) = known_email();
  $email = email_normalize($email);
  if ($email === '') return false;
  $name = substr(trim((string)$name), 0, 190);
  $bag = cart_snapshot();
  if (!$bag) {
    $stmt = mysqli_prepare($l, "UPDATE m_carts SET status='recovered' WHERE email=? AND status IN ('active','emailed')");
    if ($stmt) { mysqli_stmt_bind_param($stmt, 's', $email); mysqli_stmt_execute($stmt); }
    return false;   /* nothing was saved */
  }
  if (!consent_ok($email)) return false;
  $json = json_encode($bag['items'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  if ($json === false) return false;
  $subtotal = (float)$bag['subtotal'];
  /* MySQL applies these left to right: the "same bag" test reads the old status and items, so it comes before them */
  $same = "(status IN ('active','emailed') AND items_json=CAST(VALUES(items_json) AS JSON) AND currency=VALUES(currency))";
  $stmt = mysqli_prepare($l, "INSERT INTO m_carts
    (email,name,items_json,subtotal,currency,country_code,price_channel,status,reminded,saved_at,updated_at,created_at)
    VALUES (?,?,?,?,?,?,?,'active',0,NOW(),NOW(),NOW())
    ON DUPLICATE KEY UPDATE
      saved_at=IF($same,saved_at,NOW()),
      reminded=IF($same,reminded,0),
      status=IF($same,status,'active'),
      name=IF(VALUES(name)<>'',VALUES(name),name),
      items_json=VALUES(items_json),subtotal=VALUES(subtotal),currency=VALUES(currency),
      country_code=VALUES(country_code),price_channel=VALUES(price_channel)");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 'sssdsss', $email, $name, $json, $subtotal, $bag['currency'], $bag['country_code'], $bag['price_channel']);
  return (bool)mysqli_stmt_execute($stmt);
}

/* The abandoned-bag reminders, run by lifecycle_generate(): reminder 1 two hours after the bag was saved, 2 after 24
   hours, 3 after 72 hours. Each only while the bag was not bought (no order from that address since it was saved), the
   person has not unsubscribed (both asked in abandoned_cart_remind()), and no other abandoned-bag email went to them in
   the last 24 hours. A bag saved more than 7 days ago gets none: when Reminders is first switched on, nobody is emailed
   about a bag they left weeks ago. Returns how many were queued. */
function abandoned_carts_scan(mysqli $l): int {
  if (!marketing_program_approved('abandoned_cart', 'v1')) return 0;
  $queued = 0;
  $query = mysqli_query($l, "SELECT c.* FROM m_carts c
    WHERE c.status IN ('active','emailed') AND c.reminded<3 AND c.saved_at IS NOT NULL
      AND c.saved_at>NOW()-INTERVAL 7 DAY
      AND c.saved_at<=NOW()-INTERVAL (CASE c.reminded WHEN 0 THEN 2 WHEN 1 THEN 24 ELSE 72 END) HOUR
      AND (c.last_reminded_at IS NULL OR c.last_reminded_at<=NOW()-INTERVAL 24 HOUR)
    ORDER BY c.saved_at LIMIT 100");
  if ($query) while ($cart = mysqli_fetch_assoc($query)) {
    if (abandoned_cart_remind($l, $cart)) $queued++;
  }
  return $queued;
}

/* At sign-in: the bag filled before signing in is saved for the account's address. By user id, because the page asked
   current_user() before the sign-in and that answer is kept for the rest of the request. */
function snapshot_cart_for_user($userId){
  $l = mailer_db();
  $userId = trim((string)$userId);
  if (!$l || $userId === '') return false;
  $st = mysqli_prepare($l, "SELECT email,first_name FROM guest_registration WHERE user_id=? LIMIT 1");
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 's', $userId);
  if (!mysqli_stmt_execute($st)) return false;
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
  return $row ? snapshot_cart_if_known((string)$row['email'], (string)($row['first_name'] ?? '')) : false;
}

function crm_refresh_purchase_summaries(){
  $l = mailer_db();
  if (!$l) return false;
  return (bool)mysqli_query($l, "INSERT INTO m_crm_contacts
    (email,first_name,source,stage,first_seen_at,last_seen_at,first_paid_at,last_paid_at,
     last_order_ref,paid_order_count,lifetime_value)
    SELECT LOWER(o.email),
      SUBSTRING_INDEX(MAX(o.name),' ',1),
      'store_order',
      'customer',
      MIN(o.created_at),
      MAX(o.created_at),
      MIN(COALESCE(o.paid_at,o.created_at)),
      MAX(COALESCE(o.paid_at,o.created_at)),
      SUBSTRING_INDEX(GROUP_CONCAT(o.ref ORDER BY COALESCE(o.paid_at,o.created_at) DESC),',',1),
      COUNT(*),
      SUM(o.amount_captured)
    FROM m_orders o
    WHERE o.email LIKE '%@%'
      AND o.payment_status='captured'
      AND o.amount_captured>0
    GROUP BY LOWER(o.email)
    ON DUPLICATE KEY UPDATE
      first_name=IF(first_name='',VALUES(first_name),first_name),
      stage=IF(stage='subscriber','subscriber','customer'),
      last_seen_at=GREATEST(last_seen_at,VALUES(last_seen_at)),
      first_paid_at=VALUES(first_paid_at),
      last_paid_at=VALUES(last_paid_at),
      last_order_ref=VALUES(last_order_ref),
      paid_order_count=VALUES(paid_order_count),
      lifetime_value=VALUES(lifetime_value)");
}

function lifecycle_generate(&$log){
  $l = mailer_db();
  if (!$l) {
    $log[] = 'lifecycle: database unavailable';
    return;
  }
  crm_refresh_purchase_summaries();
  if (!ops_flag('LIFECYCLE_SCANS')) {
    $log[] = 'lifecycle scans: OFF';
    return;
  }

  if (!marketing_program_approved('abandoned_cart', 'v1')) $log[] = 'abandoned-cart: program not approved';
  $log[] = 'abandoned-cart queued: '.abandoned_carts_scan($l);

  /* Review request: some weeks after the order arrives (delivered_at, or 7 days after shipping when no delivery was
     recorded), timed by its first bottle (review_delay_days() in inc/reviews.php). Only arrivals in the last 60 days, so
     switching this on never emails old buyers; never once the order has a review; one reminder when the request was
     sent 7 or more days ago, then nothing. Ages are worked out by MySQL, so PHP's time zone cannot shift them. */
  $reviews = 0; $reminders = 0;
  @include_once __DIR__.'/reviews.php';
  $firstRef = "CONCAT('em_',LEFT(SHA2(CONCAT('review-v1:',o.ref),256),32))";   /* the message_ref mail_enqueue() gives that dedupe key */
  $query = function_exists('review_request_items') ? mysqli_query($l, "SELECT o.id,o.ref,o.email,o.name,
      TIMESTAMPDIFF(SECOND,COALESCE(o.delivered_at,o.shipped_at+INTERVAL 7 DAY),NOW()) since_arrival,
      (SELECT TIMESTAMPDIFF(SECOND,q.sent_at,NOW()) FROM m_email_queue q WHERE q.message_ref={$firstRef} AND q.status='sent' LIMIT 1) since_first,
      EXISTS(SELECT 1 FROM m_email_queue q WHERE q.message_ref={$firstRef}) first_queued
    FROM m_orders o
    WHERE o.payment_status='captured' AND o.amount_refunded=0 AND o.status IN ('shipped','out_for_delivery','delivered')
      AND COALESCE(o.delivered_at,o.shipped_at+INTERVAL 7 DAY) BETWEEN NOW()-INTERVAL 60 DAY AND NOW()
      AND NOT EXISTS (SELECT 1 FROM m_reviews r WHERE r.order_ref=o.ref)
      AND NOT EXISTS (SELECT 1 FROM m_email_queue q WHERE q.message_ref=CONCAT('em_',LEFT(SHA2(CONCAT('review-v1:r2:',o.ref),256),32)))
    ORDER BY since_arrival DESC LIMIT 500") : false;
  if ($query) while ($order = mysqli_fetch_assoc($query)) {
    if ((int)$order['first_queued'] === 0) {
      $items = review_request_items($l, (int)$order['id']);
      if (!$items || (int)$order['since_arrival'] < review_delay_days($items[0]['row']) * 86400) continue;
      if (queue_review_request($order['email'], $order['name'], $items, $order['ref'])) $reviews++;
    } elseif ($order['since_first'] !== null && (int)$order['since_first'] >= 7 * 86400) {
      $items = review_request_items($l, (int)$order['id']);
      if ($items && queue_review_request($order['email'], $order['name'], $items, $order['ref'], true)) $reminders++;
    }
  }
  $log[] = 'review-request queued: '.$reviews.', reminders: '.$reminders;

  $replenishment = 0;
  $query = mysqli_query($l, "SELECT o.id,o.ref,o.email,o.name
    FROM m_orders o
    WHERE o.payment_status='captured' AND o.amount_captured>0 AND o.is_subscription=0
      AND COALESCE(o.paid_at,o.created_at) BETWEEN NOW()-INTERVAL 45 DAY AND NOW()-INTERVAL 28 DAY
      AND NOT EXISTS (
        SELECT 1 FROM m_orders newer
        WHERE newer.email=o.email AND newer.payment_status='captured' AND newer.amount_captured>0
          AND COALESCE(newer.paid_at,newer.created_at)>COALESCE(o.paid_at,o.created_at)
      )
    ORDER BY COALESCE(o.paid_at,o.created_at) DESC LIMIT 50");
  if ($query) while ($order = mysqli_fetch_assoc($query)) {
    $what = replenishment_item($l, (int)$order['id']);
    if ($what === null) continue;   /* the order holds only short-program bottles: there is no supply to review */
    if (queue_replenishment($order['email'], $order['name'], $what !== '' ? $what : 'your Upward routine', $order['ref'])) $replenishment++;
  }
  $log[] = 'replenishment queued: '.$replenishment;

  $winback = 0;
  $query = mysqli_query($l, "SELECT c.email,c.first_name
    FROM m_crm_contacts c
    WHERE c.paid_order_count>0
      AND c.last_paid_at BETWEEN NOW()-INTERVAL 180 DAY AND NOW()-INTERVAL 90 DAY
      AND c.consent_status='granted' AND c.suppressed=0
    ORDER BY c.last_paid_at ASC LIMIT 25");
  if ($query) while ($contact = mysqli_fetch_assoc($query)) {
    if (queue_winback($contact['email'], $contact['first_name'])) $winback++;
  }
  $log[] = 'win-back queued: '.$winback;

  /* Quiz follow-up: a day after the quiz, opted in, no order since. Marked followed up whether or not a
     message could be queued, so nobody is scanned twice. */
  $quizFollow = 0;
  @include_once __DIR__.'/quiz_engine.php';
  if (function_exists('quiz_followup_due')) foreach (quiz_followup_due($l, 50) as $row) {
    if (queue_quiz_followup($row)) $quizFollow++;
    quiz_mark_followed($l, (int)$row['id']);
  }
  $log[] = 'quiz follow-up queued: '.$quizFollow;

  /* Birthdays: customers who gave a date of birth in their account. mail_enqueue() sends only to
     people with marketing consent when the birthday program is approved; the year in the key
     means one note a year. The date is stored as text, so it is matched on month and day. */
  $birthdays = 0;
  $query = mysqli_query($l, "SELECT email,first_name FROM guest_registration
    WHERE dob IS NOT NULL AND dob<>'' AND email<>'' AND DATE_FORMAT(STR_TO_DATE(dob,'%Y-%m-%d'),'%m-%d')=DATE_FORMAT(CURDATE(),'%m-%d')
    ORDER BY id LIMIT 200");
  if ($query) while ($customer = mysqli_fetch_assoc($query)) {
    if (queue_birthday($customer['email'], $customer['first_name'], '', date('Y'))) $birthdays++;
  }
  $log[] = 'birthdays queued: '.$birthdays;
}

/* After a send fails: ['queued', minutes to wait] or ['failed', 0]. $attempts counts this failure. The waits grow
   5, 10, 20, 40, 80 and 160 minutes, then 3 hours each, and the thirteenth failure is the last: about 23 hours of
   trying (it used to stop after 35 minutes; go-live audit 2026-11-12, #58). That is inside the 24 hours Resend keeps
   an Idempotency-Key, and every try of a message carries the same key (its message_ref), so a message that did go
   out on a try we counted as failed is not sent a second time. */
function mail_retry_plan(int $attempts): array {
  if ($attempts >= 13) return ['failed', 0];
  return ['queued', (int)min(180, 5 * (2 ** max(0, $attempts - 1)))];
}

/* Messages that have waited more than an hour (email was switched off, the keys were missing, the service was down)
   go out this many per run, after the fresh ones, so a backlog drains a batch at a time and not in one burst. */
const MAIL_BACKLOG_BATCH = 50;

/* ---------- what is sent when email is switched on (go-live audit 2026-11-12, #69 and #131) ----------
   While email is off (the switch, or no keys) account emails and owner alerts wait in the queue. Sent days later, a
   password or setup link is dead by the time it reaches the inbox, and a stack of alerts arrives all at once. So at
   the start of every queue run, before anything goes out:
     1. a waiting account email that answers a request with a link, older than 48 hours, is marked expired and is
        never sent (the person asks again and gets a working link);
     2. owner alerts that have waited more than an hour are folded into one digest email per alert address. */
const MAIL_LINK_FLOWS = ['password_reset', 'verify', 'business_claim', 'account_member_ids'];
const MAIL_LINK_MAX_AGE_HOURS = 48;

/* Step 1. Returns how many messages were marked expired. */
function mail_expire_stale_links(mysqli $l): int {
  $flows = "'".implode("','", MAIL_LINK_FLOWS)."'";
  $ok = mysqli_query($l, "UPDATE m_email_queue SET status='expired',delivery_status='expired',claimed_at=NULL,
      error='not sent: its link was more than ".MAIL_LINK_MAX_AGE_HOURS." hours old when email was switched on'
    WHERE status='queued' AND flow IN ({$flows}) AND created_at<NOW()-INTERVAL ".MAIL_LINK_MAX_AGE_HOURS." HOUR");
  return $ok ? max(0, (int)mysqli_affected_rows($l)) : 0;
}

/* Step 2. Two or more waiting alerts to one address become one email that lists them, oldest first; the originals are
   marked 'digested' and never sent on their own. One waiting alert is left to go out as it is. The digest is an
   ordinary queued message, so the run that made it sends it. Returns how many alerts were folded in. */
function mail_digest_owner_alerts(mysqli $l): int {
  $folded = 0;
  $addresses = mysqli_query($l, "SELECT to_email,COUNT(*) n FROM m_email_queue WHERE status='queued' AND flow='account_ops_alert'
    AND scheduled_at<=NOW() AND created_at<NOW()-INTERVAL 1 HOUR GROUP BY to_email HAVING n>=2");
  if (!$addresses) return 0;
  $list = [];
  while ($row = mysqli_fetch_assoc($addresses)) $list[] = (string)$row['to_email'];
  foreach ($list as $to) {
    mysqli_begin_transaction($l);
    $stmt = mysqli_prepare($l, "SELECT id,subject,created_at FROM m_email_queue WHERE status='queued' AND flow='account_ops_alert' AND to_email=?
      AND scheduled_at<=NOW() AND created_at<NOW()-INTERVAL 1 HOUR ORDER BY id FOR UPDATE SKIP LOCKED");
    if (!$stmt) { mysqli_rollback($l); continue; }
    mysqli_stmt_bind_param($stmt, 's', $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $alerts = [];
    while ($result && ($row = mysqli_fetch_assoc($result))) $alerts[] = $row;
    if (count($alerts) < 2) { mysqli_rollback($l); continue; }
    $ids = array_map(static fn($a) => (int)$a['id'], $alerts);
    $lines = '';
    foreach (array_slice($alerts, 0, 60) as $alert) {
      $subject = preg_replace('/^\[Upward\]\s*/', '', (string)$alert['subject']);
      $lines .= '<tr><td style="padding:4px 12px 4px 0;white-space:nowrap;color:#6b655c;vertical-align:top">'.esc(substr((string)$alert['created_at'], 0, 16)).'</td><td style="padding:4px 0">'.esc((string)$subject).'</td></tr>';
    }
    $more = count($alerts) - 60;
    $first = substr((string)$alerts[0]['created_at'], 0, 16); $last = substr((string)$alerts[count($alerts) - 1]['created_at'], 0, 16);
    $body = '<p style="margin:0 0 14px">'.count($alerts).' alerts were waiting while email was off, from '.esc($first).' to '.esc($last).' (UTC). They are listed here once, oldest first, in place of '.count($alerts).' separate emails.</p>'
      .'<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.45;margin:0 0 14px">'.$lines.'</table>'
      .($more > 0 ? '<p style="margin:0 0 14px">And '.$more.' more.</p>' : '')
      .'<p style="margin:0 0 6px">Page errors are listed in Admin &gt; Errors, job failures in Admin &gt; Scheduled jobs, payments to check in Admin &gt; Payments to review. New alerts arrive one by one from now on.</p>';
    $base = app_url();
    $html = email_layout(count($alerts).' alerts while email was off', $body, $base !== '' ? ['label' => 'Open the admin', 'url' => rtrim($base, '/').'/m/admin/dashboard.php'] : null);
    $html = str_replace('{{FOOTER_NOTICE}}', 'You are receiving this essential account or order message because you used Upward.', $html);
    $subject = '[Upward] '.count($alerts).' alerts while email was off';
    $dedupe = 'owner-alert-digest:'.substr(hash('sha256', $to.'|'.implode(',', $ids)), 0, 40);
    $messageRef = 'em_'.substr(hash('sha256', $dedupe), 0, 32);
    $payloadHash = hash('sha256', $subject."\0".$html);
    $insert = mysqli_prepare($l, "INSERT IGNORE INTO m_email_queue
      (message_ref,to_email,to_name,flow,program_key,program_version,step_key,message_kind,subject,html,payload_sha256,status,delivery_status,dedupe_key,scheduled_at)
      VALUES (?,?,'Upward owner','account_ops_alert','transactional','v1','account_ops_alert','transactional',?,?,?,'queued','pending',?,NOW())");
    if (!$insert) { mysqli_rollback($l); continue; }
    mysqli_stmt_bind_param($insert, 'ssssss', $messageRef, $to, $subject, $html, $payloadHash, $dedupe);
    if (!mysqli_stmt_execute($insert) || mysqli_stmt_affected_rows($insert) !== 1) { mysqli_rollback($l); continue; }
    $note = 'sent as part of one digest: '.$messageRef;
    $mark = mysqli_prepare($l, "UPDATE m_email_queue SET status='digested',delivery_status='digested',claimed_at=NULL,error=? WHERE status='queued' AND id IN (".implode(',', $ids).")");
    if (!$mark) { mysqli_rollback($l); continue; }
    mysqli_stmt_bind_param($mark, 's', $note);
    if (!mysqli_stmt_execute($mark) || mysqli_stmt_affected_rows($mark) !== count($ids)) { mysqli_rollback($l); continue; }
    mysqli_commit($l);
    $folded += count($ids);
  }
  return $folded;
}

function mail_process_queue($limit=50, &$log=null, array $kinds=[]){
  $l = mailer_db();
  if (!$l) {
    if (is_array($log)) $log[] = 'email queue: database unavailable';
    return [0,0,0];
  }
  if (!email_sending_enabled()) {
    if (is_array($log)) $log[] = 'email delivery: OFF';
    return [0,0,0];
  }
  $limit = max(1, min(100, (int)$limit));
  $sent = 0;
  $failed = 0;
  $held = 0;
  $backlog = 0;
  /* Before anything is sent: dead links are expired and waiting owner alerts become one digest. Only once the keys
     are there too, so nothing is folded or expired while the queue cannot send anyway. A run limited to some flows
     (the partner email page) leaves this to the scheduler's run. */
  if (!$kinds && trim((string)(getenv('RESEND_API_KEY') ?: '')) !== '' && trim((string)(getenv('RESEND_FROM') ?: '')) !== '') {
    $expired = mail_expire_stale_links($l);
    $digested = mail_digest_owner_alerts($l);
    if (is_array($log) && ($expired > 0 || $digested > 0)) $log[] = "email queue: expired old link emails={$expired}, owner alerts folded into a digest={$digested}";
  }
  mysqli_query($l, "UPDATE m_email_queue SET status='queued',claimed_at=NULL
    WHERE status='processing' AND claimed_at<NOW()-INTERVAL 15 MINUTE");
  for ($i = 0; $i < $limit; $i++) {
    mysqli_begin_transaction($l);
    /* $kinds limits a run to those flows (the partner email page sends partner mail only) */
    $kindSql = '';
    if ($kinds) { $quoted = array_map(static fn($k) => "'".mysqli_real_escape_string($l, (string)$k)."'", $kinds); $kindSql = ' AND flow IN ('.implode(',', $quoted).')'; }
    $freshSql = $backlog >= MAIL_BACKLOG_BATCH ? ' AND created_at>=NOW()-INTERVAL 1 HOUR' : '';
    $query = mysqli_query($l, "SELECT *,(created_at<NOW()-INTERVAL 1 HOUR) is_backlog FROM m_email_queue
      WHERE status='queued' AND scheduled_at<=NOW()".$kindSql.$freshSql."
      ORDER BY (created_at<NOW()-INTERVAL 1 HOUR),id LIMIT 1 FOR UPDATE SKIP LOCKED");
    $message = $query ? mysqli_fetch_assoc($query) : null;
    if (!$message) {
      mysqli_commit($l);
      break;
    }
    if ((int)$message['is_backlog'] === 1) $backlog++;
    $stmt = mysqli_prepare($l, "UPDATE m_email_queue
      SET status='processing',claimed_at=NOW() WHERE id=? AND status='queued'");
    mysqli_stmt_bind_param($stmt, 'i', $message['id']);
    mysqli_stmt_execute($stmt);
    if (mysqli_stmt_affected_rows($stmt) !== 1) {
      mysqli_rollback($l);
      continue;
    }
    mysqli_commit($l);

    if ($message['message_kind'] === 'marketing') {
      if (!mail_marketing_allowed($message['to_email'], $message['flow'], $message['program_key'], $message['program_version'])) {
        $stmt = mysqli_prepare($l, "UPDATE m_email_queue
          SET status='suppressed',delivery_status='suppressed',
              error='consent or program approval missing',claimed_at=NULL
          WHERE id=? AND status='processing'");
        mysqli_stmt_bind_param($stmt, 'i', $message['id']);
        mysqli_stmt_execute($stmt);
        $held++;
        continue;
      }
    }
    $unsubscribe = $message['message_kind'] === 'marketing' ? unsub_url($message['to_email']) : '';
    list($ok, $result) = resend_send(
      $message['to_email'],
      $message['to_name'],
      $message['subject'],
      $message['html'],
      $message['message_ref'],
      $unsubscribe
    );
    if ($ok) {
      $stmt = mysqli_prepare($l, "UPDATE m_email_queue
        SET status='sent',delivery_status='submitted',provider_id=?,sent_at=NOW(),
            attempts=attempts+1,error=NULL,claimed_at=NULL
        WHERE id=? AND status='processing'");
      mysqli_stmt_bind_param($stmt, 'si', $result, $message['id']);
      mysqli_stmt_execute($stmt);
      lifecycle_event(
        $message['to_email'],
        $message['program_key'],
        $message['program_version'],
        $message['step_key'],
        'submitted',
        'submitted:'.$message['message_ref']
      );
      $sent++;
      continue;
    }
    if (in_array($result, ['NO_KEY','SENDING_DISABLED'], true)) {
      $stmt = mysqli_prepare($l, "UPDATE m_email_queue
        SET status='queued',claimed_at=NULL,error=? WHERE id=? AND status='processing'");
      mysqli_stmt_bind_param($stmt, 'si', $result, $message['id']);
      mysqli_stmt_execute($stmt);
      $held++;
      break;
    }
    $attempts = (int)$message['attempts'] + 1;
    [$status, $delay] = mail_retry_plan($attempts);
    $stmt = mysqli_prepare($l, "UPDATE m_email_queue
      SET status=?,delivery_status='failed',attempts=?,error=?,
          scheduled_at=DATE_ADD(NOW(),INTERVAL ? MINUTE),claimed_at=NULL
      WHERE id=? AND status='processing'");
    mysqli_stmt_bind_param($stmt, 'sisii', $status, $attempts, $result, $delay, $message['id']);
    mysqli_stmt_execute($stmt);
    $failed++;
  }
  if (is_array($log)) {
    $line = "email queue: sent=$sent failed=$failed held=$held";
    if ($backlog >= MAIL_BACKLOG_BATCH) {
      $left = mysqli_query($l, "SELECT COUNT(*) FROM m_email_queue WHERE status='queued' AND scheduled_at<=NOW() AND created_at<NOW()-INTERVAL 1 HOUR");
      $line .= ' older messages still waiting='.($left ? (int)mysqli_fetch_row($left)[0] : 0).' (they go out '.MAIL_BACKLOG_BATCH.' per run)';
    }
    $log[] = $line;
  }
  return [$sent,$failed,$held];
}

function resend_webhook_signature_valid($body, $svixId, $svixTimestamp, $svixSignature, $now=null){
  $secret = trim((string)(getenv('RESEND_WEBHOOK_SECRET') ?: ''));
  if ($secret === '' || $svixId === '' || !ctype_digit((string)$svixTimestamp) || $svixSignature === '') return false;
  $now = $now === null ? time() : (int)$now;
  if (abs($now - (int)$svixTimestamp) > 300) return false;
  if (strpos($secret, 'whsec_') === 0) $secret = substr($secret, 6);
  $key = base64_decode($secret, true);
  if ($key === false || $key === '') return false;
  $expected = base64_encode(hash_hmac('sha256', $svixId.'.'.$svixTimestamp.'.'.$body, $key, true));
  foreach (preg_split('/\s+/', trim((string)$svixSignature)) as $candidate) {
    $parts = explode(',', $candidate, 2);
    if (count($parts) === 2 && $parts[0] === 'v1' && hash_equals($expected, $parts[1])) return true;
  }
  return false;
}

function resend_webhook_process($body, $svixId){
  $l = mailer_db();
  $event = json_decode((string)$body, true);
  if (!$l || !is_array($event) || empty($event['type']) || empty($svixId)) return [false, 'invalid_event'];
  $type = substr((string)$event['type'], 0, 80);
  $providerId = substr((string)($event['data']['email_id'] ?? $event['data']['id'] ?? ''), 0, 190);
  $occurredAt = trim((string)($event['created_at'] ?? ''));
  $occurredSql = $occurredAt !== '' ? date('Y-m-d H:i:s', strtotime($occurredAt) ?: time()) : null;
  $hash = hash('sha256', (string)$body);
  $stmt = mysqli_prepare($l, "INSERT IGNORE INTO m_email_provider_events
    (svix_id,provider_message_id,event_type,payload_sha256,outcome,occurred_at,received_at)
    VALUES (?,?,?,?,'received',?,NOW())");
  if (!$stmt) return [false, 'event_prepare_failed'];
  mysqli_stmt_bind_param($stmt, 'sssss', $svixId, $providerId, $type, $hash, $occurredSql);
  if (!mysqli_stmt_execute($stmt)) return [false, 'event_store_failed'];
  if (mysqli_stmt_affected_rows($stmt) !== 1) return [true, 'duplicate'];

  $statusMap = [
    'email.sent' => 'sent',
    'email.delivered' => 'delivered',
    'email.delivery_delayed' => 'delayed',
    'email.bounced' => 'bounced',
    'email.complained' => 'complained',
    'email.failed' => 'failed',
    'email.suppressed' => 'suppressed',
  ];
  $deliveryStatus = $statusMap[$type] ?? 'received';
  $queue = null;
  if ($providerId !== '') {
    $find = mysqli_prepare($l, "SELECT * FROM m_email_queue WHERE provider_id=? LIMIT 1");
    mysqli_stmt_bind_param($find, 's', $providerId);
    mysqli_stmt_execute($find);
    $queue = mysqli_fetch_assoc(mysqli_stmt_get_result($find));
    $update = mysqli_prepare($l, "UPDATE m_email_queue SET delivery_status=? WHERE provider_id=?");
    mysqli_stmt_bind_param($update, 'ss', $deliveryStatus, $providerId);
    mysqli_stmt_execute($update);
  }
  if ($queue) {
    lifecycle_event(
      $queue['to_email'],
      $queue['program_key'],
      $queue['program_version'],
      $queue['step_key'],
      $deliveryStatus,
      'provider:'.$svixId
    );
    if (in_array($deliveryStatus, ['bounced','complained','suppressed'], true)) {
      suppress_email($queue['to_email'], $deliveryStatus, 'resend_webhook');
    }
  }
  $outcome = $queue ? 'processed' : 'unmatched';
  $finish = mysqli_prepare($l, "UPDATE m_email_provider_events
    SET outcome=?,processed_at=NOW() WHERE svix_id=?");
  mysqli_stmt_bind_param($finish, 'ss', $outcome, $svixId);
  mysqli_stmt_execute($finish);
  return [true, $outcome];
}
