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
require_once __DIR__.'/email_flows.php';
require_once __DIR__.'/email_data.php';
require_once __DIR__.'/email_ui.php';
require_once __DIR__.'/journeys.php';
require_once __DIR__.'/email_tpl_leads.php';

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
  /* Any other email the person asked for (kind 'requested' in m/inc/email_flows.php) follows the same rule, plus its own
     gate, and the owner switch only when the registry asks for it. */
  if (email_flow_kind((string)$flow) === 'requested') {
    $entry = email_flow((string)$flow) ?? [];
    foreach ((array)($entry['flags'] ?? []) as $flag) if (!ops_flag((string)$flag)) return false;
    if (is_suppressed(email_normalize($email)) || !email_flow_gate_ok((string)$email, (string)$flow)) return false;
    return empty($entry['needs_approval']) || marketing_program_approved($programKey, $programVersion);
  }
  /* Any other company message to its own Brand Partners (kind 'partner' in m/inc/email_flows.php: onboarding, the
     partner birthday note) follows the partner_notice rule: no opt-in, an unsubscribe link, never to an address that
     unsubscribed, and only while its switches (PARTNER_EMAIL_ENABLED) are on; plus its own gate and owner switch. */
  if (email_flow_kind((string)$flow) === 'partner') {
    $entry = email_flow((string)$flow) ?? [];
    foreach ((array)($entry['flags'] ?? []) as $flag) if (!ops_flag((string)$flag)) return false;
    if (is_suppressed(email_normalize($email)) || !email_flow_gate_ok((string)$email, (string)$flow)) return false;
    return empty($entry['needs_approval']) || marketing_program_approved($programKey, $programVersion);
  }
  /* A subscriber who let the list check run out (sunset_status 'sunset', m/inc/journeys.php) gets no more marketing email
     until they open or click one, or sign up again. The question itself and a reminder about a bag they just left still go. */
  $sunsetExempt = (string)$flow === 'sunset_ask' || strncmp((string)$flow, 'abandoned_cart', 14) === 0;
  /* A review request (one per order, one reminder) goes to buyers who opted in, and also, in the countries the owner
     lists in REVIEW_REQUEST_COUNTRIES, to buyers who simply did not tick the checkout box (review_request_open()). */
  if ((string)$flow === 'review_request') {
    if (!marketing_program_approved($programKey, $programVersion) || !email_flow_gate_ok((string)$email, (string)$flow)) return false;
    return (consent_ok($email) && !email_contact_sunset((string)$email)) || review_request_open($email);
  }
  return consent_ok($email) && marketing_program_approved($programKey, $programVersion) && email_flow_gate_ok((string)$email, (string)$flow)
    && ($sunsetExempt || !email_contact_sunset((string)$email));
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
  /* An unticked "email me offers" box at checkout or sign-up is not a request to unsubscribe: an existing subscriber stays
     subscribed, and an unticked checkout box records nothing. Only the unsubscribe page, the account preference and
     admin actions unsubscribe. (Checkout, PayPal and Paystack all pass 'checkout'; the sign-up page passes 'register'.)
     An unticked sign-up box from anyone who has not said yes is still main's "no" for review requests: it records the
     withdrawal from 'register' that review_request_open() never sets aside, with no suppression, so it unsubscribes nobody.
     The one consent an unticked checkout box takes back is the one m/save-bag.php recorded earlier in this same visit
     for an address that had none ($_SESSION['m_bag_saved'] granted): unticking the box on the page takes it back as
     'checkout_untick', and an order placed with the box unticked does the same, so the shopper's last answer counts even
     when that untick never reached save-bag.php. An order placed with the box ticked makes that consent the shopper's
     own: no later unticked box in the visit takes it back. */
  $checkoutBox = in_array(strtolower($source), ['checkout', 'paypal', 'paystack'], true);
  $bagSaved = $checkoutBox && is_array($_SESSION['m_bag_saved'] ?? null) ? $_SESSION['m_bag_saved'] : [];
  if ($bagSaved && !empty($bagSaved['granted']) && email_normalize($bagSaved['email'] ?? '') === $email) {
    if ($granted) $_SESSION['m_bag_saved']['granted'] = false;
    else { unset($_SESSION['m_bag_saved']); $source = 'checkout_untick'; }
  }
  if (!$granted && in_array(strtolower($source), ['checkout', 'paypal', 'paystack'], true)) return true;
  $signUpNo = !$granted && strtolower($source) === 'register';
  if ($signUpNo && consent_ok($email)) return true;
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
    /* Signing up again answers the yearly list check. */
    $reset = mysqli_prepare($l, "UPDATE m_crm_contacts SET sunset_status='', sunset_at=NULL WHERE email=? AND sunset_status<>''");
    if ($reset) {
      mysqli_stmt_bind_param($reset, 's', $email);
      mysqli_stmt_execute($reset);
    }
  } else {
    if (!$signUpNo) suppress_email($email, 'withdrawn', $source);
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
  /* the head (title, fonts, styles), the hidden preview text with its spacer characters, the header band and the small
     eyebrow are for the HTML view only, so the text version starts with the heading */
  $t = preg_replace('~<head\b.*?</head>~is', '', (string)$html);
  $t = preg_replace('~<(script|style)\b.*?</\1>~is', '', $t);
  $t = preg_replace('~<!--eu:(head|eyebrow)-->.*?<!--/eu:\1-->~s', '', $t);
  $t = preg_replace('~<div\b[^>]*display:\s*none[^>]*>.*?</div>~is', '', $t);
  $t = str_replace(['&#847;', '&#x34f;', '&#x34F;', '&zwnj;', '&#8204;'], '', $t);
  $t = preg_replace_callback('~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', static function($m){
    $label = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'));
    $url = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    return ($label === '' || $label === $url) ? $url : $label.' ('.$url.')';
  }, $t);
  $t = preg_replace('~<br\s*/?>~i', "\n", $t);
  $t = preg_replace('~</(p|h[1-6]|tr|table|div|li)>~i', "\n", $t);
  $t = preg_replace('~</t[dh]>~i', ' ', $t);
  $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
  $t = str_replace(["\u{034F}", "\u{200C}"], '', $t);
  $t = str_replace("\xC2\xA0", ' ', $t);
  $t = preg_replace('~[ \t]+~', ' ', $t);
  $t = preg_replace('~ ?\n ?~', "\n", $t);
  $t = preg_replace('~\n{3,}~', "\n\n", $t);
  return trim($t);
}

function resend_send($to, $name, $subject, $html, $messageRef='', $unsubscribeUrl='', $replyTo=''){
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
  /* a reply reaches the support mailbox from Site settings, not the sending address (go-live audit 2026-11-12, #121);
     a message queued with its own reply-to (the contact form: the person who wrote) replies there instead */
  $support = function_exists('company_setting') ? strtolower(trim((string)company_setting('support_email'))) : '';
  $replyTo = strtolower(trim((string)$replyTo));
  if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $payload['reply_to'] = $replyTo;
  elseif ($support !== '' && filter_var($support, FILTER_VALIDATE_EMAIL) && $support !== strtolower(trim((string)$to))) $payload['reply_to'] = $support;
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

/* Queue one email. The registry (m/inc/email_flows.php) gives each flow its kind, priority and send window; $opts can
   set, for this message: country (2 letters; else the contact's), check_ref (truths confirmed at send time, see
   email_send_checks()), expires_at (DateTimeImmutable or a database time: held past it, the message is dropped),
   priority, scheduled_at (DateTimeImmutable or a database time; replaces $delayDays), reply_to, window ('instant',
   'day' or 'none'), campaign (the utm_campaign of a broadcast) and step_key. A message in the 'day' window that would
   fall in the reader's quiet hours is scheduled for their morning. Marketing never goes out without a postal address in
   the footer (CAN-SPAM). */
function mail_enqueue($to, $name, $flow, $subject, $html, $dedupe=null, $delayDays=0, array $opts=[]){
  /* the Admin preview and the gallery (m/inc/email_samples.php) set $GLOBALS['upward_email_capture'] to an array: the
     email is recorded there as built, nothing is written and nothing is sent */
  if (is_array($GLOBALS['upward_email_capture'] ?? null)) {
    $GLOBALS['upward_email_capture'][] = ['to' => (string)$to, 'name' => (string)$name, 'flow' => (string)$flow, 'subject' => (string)$subject, 'html' => (string)$html, 'opts' => $opts];
    return true;
  }
  $l = mailer_db();
  $to = email_normalize($to);
  $flow = substr(preg_replace('/[^a-z0-9_]/', '', strtolower((string)$flow)), 0, 40);
  if (!$l || $to === '' || $flow === '' || app_url() === '') return false;
  list($programKey, $programVersion, $stepKey) = email_program_for($flow);
  $optStep = substr(preg_replace('/[^a-z0-9_]/', '', strtolower((string)($opts['step_key'] ?? ''))), 0, 40);
  if ($optStep !== '') $stepKey = $optStep;
  $transactional = mail_is_transactional($flow);
  $kind = $transactional ? 'transactional' : email_flow_kind($flow);
  if ($kind === 'transactional' && !$transactional) $kind = 'marketing';
  $entry = email_flow($flow);
  if (!$transactional) {
    if (!mail_marketing_allowed($to, $flow, $programKey, $programVersion)) return false;
    if (trim((string)(function_exists('company_setting') ? company_setting('address') : '')) === '') {
      error_log('email: postal address missing');
      return false;
    }
  }
  $unsubscribe = $transactional ? '' : unsub_url($to);
  if (!$transactional && $unsubscribe === '') return false;
  $html = str_replace('{{UNSUB}}', $unsubscribe, (string)$html);
  $html = str_replace('{{FOOTER_NOTICE}}', email_footer_notice($flow, $kind, $to, $unsubscribe), $html);
  $clickToken = bin2hex(random_bytes(6));
  $html = email_tag_links($html, $flow, $kind, $clickToken, (string)($opts['campaign'] ?? ''));
  $messageKind = $transactional ? 'transactional' : 'marketing';
  $delayDays = max(0, min(365, (int)$delayDays));
  $priority = isset($opts['priority']) ? (int)$opts['priority'] : ($entry ? (int)$entry['priority'] : ($transactional ? 0 : 5));
  $priority = max(0, min(255, $priority));
  $country = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)($opts['country'] ?? '')), 0, 2));
  if (strlen($country) !== 2) $country = email_contact_country($to);
  $window = (string)($opts['window'] ?? ($entry ? $entry['window'] : ($transactional ? 'instant' : 'day')));
  if (!in_array($window, ['instant', 'day', 'none'], true)) $window = $transactional ? 'instant' : 'day';
  $dbFormat = static function ($when): ?string {
    $moment = email_moment($when);
    return $moment ? $moment->setTimezone(email_db_zone())->format('Y-m-d H:i:s') : null;
  };
  /* null lets MySQL schedule it at NOW() plus the delay, on the same clock the queue reads */
  $scheduledAt = isset($opts['scheduled_at']) ? $dbFormat($opts['scheduled_at']) : null;
  if ($scheduledAt === null && $window === 'day') {
    $due = email_now()->modify('+'.$delayDays.' days');
    if (email_in_quiet_hours($country, $due)) $scheduledAt = email_next_send_at($country, $due)->format('Y-m-d H:i:s');
  }
  $expiresAt = isset($opts['expires_at']) ? $dbFormat($opts['expires_at']) : null;
  $checkRef = substr(trim((string)($opts['check_ref'] ?? '')), 0, 190);
  $replyTo = email_normalize((string)($opts['reply_to'] ?? ''));
  $dedupe = $dedupe === null ? null : substr((string)$dedupe, 0, 190);
  $messageRef = $dedupe === null
    ? 'em_'.bin2hex(random_bytes(16))
    : 'em_'.substr(hash('sha256', $dedupe), 0, 32);
  $payloadHash = hash('sha256', (string)$subject."\0".$html);
  $stmt = mysqli_prepare($l, "INSERT IGNORE INTO m_email_queue
    (message_ref,to_email,to_name,flow,program_key,program_version,step_key,message_kind,
     subject,html,payload_sha256,status,delivery_status,dedupe_key,scheduled_at,
     priority,country_code,expires_at,check_ref,reply_to,click_token)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,'queued','pending',?,COALESCE(?,DATE_ADD(NOW(),INTERVAL ? DAY)),?,?,?,?,?,?)");
  if (!$stmt) return false;
  $name = substr(trim((string)$name), 0, 190);
  $subject = substr(trim((string)$subject), 0, 255);
  mysqli_stmt_bind_param(
    $stmt,
    'sssssssssssssiisssss',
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
    $scheduledAt,
    $delayDays,
    $priority,
    $country,
    $expiresAt,
    $checkRef,
    $replyTo,
    $clickToken
  );
  if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) return false;
  lifecycle_event($to, $programKey, $programVersion, $stepKey, 'queued', 'queue:'.$messageRef);
  if ($delayDays === 0 && $scheduledAt === null && ($transactional || $window === 'instant')) mail_send_now($messageRef, $window === 'instant');
  return true;
}

/* Account emails (setup links, password resets, receipts) and instant marketing (the welcome email) go out at once
   instead of waiting for the next scheduled run, so a person who asks for a link gets it while they wait. A marketing
   message passes the same checks the queue run applies (mail_send_gate()). If this send fails the message stays queued
   and the scheduler retries it as before. $instant: the caller queued it in the instant window. */
function mail_send_now($messageRef, $instant=false){
  $l = mailer_db();
  if (!$l || !email_sending_enabled()) return false;
  if (trim((string)(getenv('RESEND_API_KEY') ?: '')) === '' || trim((string)(getenv('RESEND_FROM') ?: '')) === '') return false;
  mysqli_begin_transaction($l);
  $stmt = mysqli_prepare($l, "SELECT * FROM m_email_queue WHERE message_ref=? AND status='queued'
    AND scheduled_at<=NOW() LIMIT 1 FOR UPDATE SKIP LOCKED");
  mysqli_stmt_bind_param($stmt, 's', $messageRef);
  mysqli_stmt_execute($stmt);
  $message = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  $pickable = $message && ($message['message_kind'] === 'transactional' || $instant || (string)(email_flow((string)$message['flow'])['window'] ?? '') === 'instant');
  if (!$pickable) { mysqli_commit($l); return false; }
  $claim = mysqli_prepare($l, "UPDATE m_email_queue SET status='processing',claimed_at=NOW() WHERE id=? AND status='queued'");
  mysqli_stmt_bind_param($claim, 'i', $message['id']);
  mysqli_stmt_execute($claim);
  if (mysqli_stmt_affected_rows($claim) !== 1) { mysqli_rollback($l); return false; }
  mysqli_commit($l);
  $gate = mail_send_gate($l, $message, true);
  if ($gate['action'] !== 'send') return false;
  $unsubscribe = $message['message_kind'] === 'marketing' ? unsub_url($message['to_email']) : '';
  list($ok, $result) = resend_send($message['to_email'], $message['to_name'], $message['subject'], $gate['html'], $message['message_ref'], $unsubscribe, (string)($message['reply_to'] ?? ''));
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

/* Everything a claimed message ('processing') must pass just before it is sent, in this order: marketing permission
   (consent, the owner switch, suppression), quiet hours in the reader's zone, the marketing frequency cap, then the
   truth checks in check_ref. Returns ['action' => 'send', 'html' => ...] or ['action' => 'held'|'skipped'|'deferred',
   'html' => ''] after updating the row. $instant: sent the moment it was queued, so quiet hours do not apply. */
function mail_send_gate(mysqli $l, array $message, bool $instant=false): array {
  $id = (int)$message['id'];
  $flow = (string)$message['flow'];
  $entry = email_flow($flow);
  $kind = $message['message_kind'] === 'transactional' ? 'transactional' : email_flow_kind($flow);
  if ($kind === 'transactional' && $message['message_kind'] !== 'transactional') $kind = 'marketing';
  $set = static function (string $sql, string $types, ...$values) use ($l): void {
    $stmt = mysqli_prepare($l, $sql);
    if (!$stmt) return;
    mysqli_stmt_bind_param($stmt, $types, ...$values);
    mysqli_stmt_execute($stmt);
  };
  if ($message['message_kind'] === 'marketing'
      && !mail_marketing_allowed($message['to_email'], $flow, $message['program_key'], $message['program_version'])) {
    $set("UPDATE m_email_queue SET status='suppressed',delivery_status='suppressed',error='consent or program approval missing',claimed_at=NULL
      WHERE id=? AND status='processing'", 'i', $id);
    return ['action' => 'held', 'html' => ''];
  }
  $country = (string)($message['country_code'] ?? '');
  if ($country === '' && $kind !== 'transactional') $country = email_contact_country((string)$message['to_email']);
  $window = (string)($entry['window'] ?? ($kind === 'transactional' ? 'instant' : 'day'));
  $now = email_now();
  if (!$instant && $kind !== 'transactional' && $window === 'day' && email_in_quiet_hours($country, $now)) {
    $later = email_next_send_at($country, $now)->format('Y-m-d H:i:s');
    $set("UPDATE m_email_queue SET status='queued',claimed_at=NULL,scheduled_at=?,error='quiet hours: deferred' WHERE id=? AND status='processing'", 'si', $later, $id);
    return ['action' => 'deferred', 'html' => ''];
  }
  if ($kind === 'marketing' && empty($entry['cap_exempt'])) {
    $until = mail_cap_until($l, (string)$message['to_email'], $now);
    if ($until !== null) {
      $later = email_next_send_at($country, $until);
      $limit = null;
      if (!empty($message['expires_at'])) $limit = email_moment((string)$message['expires_at']);
      elseif ((int)($entry['max_delay_days'] ?? 0) > 0 && !empty($message['created_at'])) $limit = email_moment((string)$message['created_at'])?->modify('+'.(int)$entry['max_delay_days'].' days');
      if ($limit !== null && $later > $limit) {
        $set("UPDATE m_email_queue SET status='capped',delivery_status='capped',error='frequency cap: expired',claimed_at=NULL WHERE id=? AND status='processing'", 'i', $id);
        return ['action' => 'skipped', 'html' => ''];
      }
      $at = $later->format('Y-m-d H:i:s');
      $set("UPDATE m_email_queue SET status='queued',claimed_at=NULL,scheduled_at=?,error='capped: deferred' WHERE id=? AND status='processing'", 'si', $at, $id);
      return ['action' => 'deferred', 'html' => ''];
    }
  }
  $checks = email_send_checks($message);
  if (!$checks['ok']) {
    $error = substr('check failed: '.$checks['reason'], 0, 500);
    $set("UPDATE m_email_queue SET status='skipped',delivery_status='skipped',error=?,claimed_at=NULL WHERE id=? AND status='processing'", 'si', $error, $id);
    return ['action' => 'skipped', 'html' => ''];
  }
  if ($checks['html'] !== (string)$message['html']) {
    /* the row keeps what was actually sent (an ended code taken out) */
    $set("UPDATE m_email_queue SET html=? WHERE id=? AND status='processing'", 'si', $checks['html'], $id);
  }
  return ['action' => 'send', 'html' => $checks['html']];
}

/* A test of any email to an address an operator types: it goes out at once (flow account_email_test, transactional, so
   no consent is needed), with '[TEST]' in the subject and the footer notice of the email being tested. Its unsubscribe
   link carries no token, so a test can never unsubscribe anyone. 20 tests per operator per hour; each is written to
   the settings audit trail with the address masked. Returns [bool ok, string message for the operator]. */
function mail_send_test(string $to, string $flow, string $subject, string $html, string $operatorRef): array {
  $to = email_normalize($to);
  $flow = substr(preg_replace('/[^a-z0-9_]/', '', strtolower($flow)), 0, 40);
  $operatorRef = substr(trim($operatorRef), 0, 110);
  if ($to === '') return [false, 'Enter a valid email address for the test.'];
  if ($flow === '' || $operatorRef === '') return [false, 'The test could not be sent: the email or the operator is missing.'];
  if (!rate_limit('email-test:'.$operatorRef, 20, 3600)) return [false, 'You have sent 20 tests in the last hour. Try again later.'];
  $kind = mail_is_transactional($flow) ? 'transactional' : email_flow_kind($flow);
  $subject = trim($subject);
  if (stripos($subject, '[TEST]') !== 0) $subject = '[TEST] '.$subject;
  $unsubscribe = $kind === 'transactional' ? '' : app_url().'/unsubscribe.php';
  $html = str_replace('{{FOOTER_NOTICE}}', email_footer_notice($flow, $kind, $to, $unsubscribe), str_replace('{{UNSUB}}', $unsubscribe, $html));
  $ok = mail_enqueue($to, 'Test', 'account_email_test', $subject, $html, null, 0, ['step_key' => $flow]);
  $db = mailer_db();
  if ($ok && $db && function_exists('settings_audit_record')) {
    settings_audit_record($db, 'email.test_send', '', json_encode(['to' => email_mask($to), 'flow' => $flow]), $operatorRef, 'test send');
  }
  if (!$ok) return [false, 'The test could not be queued. Check Admin > Emails for what is switched off.'];
  return [true, mail_can_send() ? 'Test sent to '.$to.'.' : 'Test queued to '.$to.'. It goes out once email sending is switched on.'];
}

/* The marketing frequency cap (Admin > Emails > Settings: per day and per week). Counts the marketing emails sent to
   this address (registry kind 'marketing'; order, account, requested and partner emails never count). null when one
   more may go now, else the earliest moment both caps allow one. */
function mail_cap_until(mysqli $l, string $to, DateTimeImmutable $now): ?DateTimeImmutable {
  $capDay = (int)email_setting_value('cap_day');
  $capWeek = (int)email_setting_value('cap_week');
  if ($capDay <= 0 && $capWeek <= 0) return null;
  $flows = [];
  foreach (email_flows() as $key => $flowEntry) if ($flowEntry['kind'] === 'marketing') $flows[] = "'".mysqli_real_escape_string($l, $key)."'";
  if (!$flows) return null;
  $stmt = mysqli_prepare($l, "SELECT sent_at FROM m_email_queue WHERE to_email=? AND message_kind='marketing' AND status='sent'
    AND sent_at>=NOW()-INTERVAL 7 DAY AND flow IN (".implode(',', $flows).") ORDER BY sent_at DESC LIMIT 20");
  if (!$stmt) return null;
  mysqli_stmt_bind_param($stmt, 's', $to);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $sent = [];
  while ($result && ($row = mysqli_fetch_row($result))) { $m = email_moment((string)$row[0]); if ($m) $sent[] = $m; }
  $until = null;
  $dayAgo = $now->modify('-24 hours');
  $inDay = array_values(array_filter($sent, static fn($m) => $m > $dayAgo));
  if ($capDay > 0 && count($inDay) >= $capDay) $until = $inDay[$capDay - 1]->modify('+24 hours');
  if ($capWeek > 0 && count($sent) >= $capWeek) {
    $week = $sent[$capWeek - 1]->modify('+7 days');
    if ($until === null || $week > $until) $until = $week;
  }
  return ($until !== null && $until > $now) ? $until : null;
}

/* The first line of every email's footer: how to reach a person (the support mailbox from Site settings), or ''. */
function email_support_line(){
  $support = function_exists('company_setting') ? trim((string)company_setting('support_email')) : '';
  if ($support === '' || !filter_var($support, FILTER_VALIDATE_EMAIL)) return '';
  return '<p style="margin:0 0 10px;color:#f3ebdc">Questions? Reply to this email or write to <a href="mailto:'.esc($support).'" style="color:#ecd27a;text-decoration:underline">'.esc($support).'</a>.</p>';
}

/* The older way to build an email, kept so every caller still works: a heading, a body of HTML and an optional button,
   in the one layout every email shares (m/inc/email_ui.php). $heading is plain text: an entity a caller wrote is turned
   into its character before it is escaped, so no email shows a literal entity (go-live audit 2026-11-12, #56). */
function email_layout($heading, $bodyHtml, $cta=null){
  return email_render(['heading' => (string)$heading, 'blocks' => [(string)$bodyHtml], 'cta' => is_array($cta) ? $cta : null]);
}

/* The day-0 welcome: [subject, html, check_ref] (m/inc/email_tpl_leads.php). $email (optional) is the reader's, so the
   code is offered only when they may use it and the goal tiles follow their country. */
function tpl_welcome($name, $email=''){
  $email = email_normalize($email);
  return email_tpl_welcome((string)$name, $email, $email !== '' ? email_contact_country($email) : '');
}

function tpl_welcome2($name){
  $hello = $name ? ' '.esc($name) : '';
  $body = '<p style="margin:0 0 14px">Hi'.$hello.'. Not sure which bottle is yours? Seven questions, sixty seconds.</p>'
    .'<p style="margin:0 0 14px">Tell us what is bothering you and when it shows. You get the one bottle built for it, the printed dose, the guide to read, and a straight answer to whatever stopped you last time.</p>';
  return ['Not sure which bottle? Sixty seconds.', email_layout('Stop guessing. Get the one bottle built for you.', $body, ['label'=>'Find my bottle','url'=>app_url().'/m/quiz.php'])];
}

function tpl_welcome3($name, $email=''){
  @include_once __DIR__.'/offers.php';
  $hello = $name ? ' '.esc($name) : '';
  /* Smartship's saving is named only where it is offered and applies, in the reader's country (none when it is unknown) */
  $email = email_normalize((string)$email);
  $cc = ($email !== '' && function_exists('email_contact_country')) ? email_contact_country($email) : '';
  $line = function_exists('routine_statement_in') ? routine_statement_in($cc) : '';   /* and Mix & save only where it runs */
  if ($line !== '') $line .= '. Applied in your bag.';
  $country = ($cc !== '' && function_exists('country_get')) ? country_get($cc) : null;
  $pct = ($country && function_exists('smartship_offered') && smartship_offered($country) && function_exists('smartship_display_percent')) ? smartship_display_percent($country) : null;
  $body = '<p style="margin:0 0 14px">Hi'.$hello.'. '.($pct ? 'Two ways the price comes down.' : 'Here is how the price comes down.').'</p>'
    .($line !== '' ? '<p style="margin:0 0 14px"><b>Build a routine.</b> '.esc($line).'</p>' : '')
    .($pct ? '<p style="margin:0 0 14px"><b>Smartship.</b> '.esc(rtrim(rtrim(number_format((float)$pct, 1), '0'), '.')).'% off every delivery, a reminder before each one, pause or cancel online any time.</p>' : '')
    .'<p style="margin:0 0 14px">Either way, the full label is on every product page before you buy.</p>';
  return ['How the saving works.', email_layout('Two bottles, one saving.', $body, ['label'=>'Build my routine','url'=>app_url().'/m/shop.php'])];
}

/* The bag as the abandoned-bag emails show it: each line still on sale with its photo, name, quantity and the price it was
   saved at (a bundle with when its bundle price ends), the Mix & save saving, and the subtotal, in the bag's currency. */
function abandoned_bag_table(array $items, float $subtotal, string $currency): string {
  $fmt = static function ($n) use ($currency) { return function_exists('money_in') ? money_in((float)$n, $currency) : money($n); };
  $cell = 'padding:10px 0;border-bottom:1px solid #e8dfca;font-family:'.EU_SANS.';font-size:15px;line-height:1.4;color:#2f2208;vertical-align:middle';
  $rows = ''; $gross = 0.0;
  foreach ($items as $item) {
    $line = (float)($item['line'] ?? 0); $gross += $line;
    $ends = trim((string)($item['ends'] ?? ''));
    $view = (!empty($item['id']) && function_exists('email_product_view')) ? email_product_view((int)$item['id'], '') : [];
    $img = trim((string)($view['img'] ?? ''));
    $name = (string)($item['name'] ?? 'Item');
    $photo = $img !== '' ? '<img src="'.esc(eu_url($img)).'" width="56" height="56" alt="'.esc($name).'" style="display:block;width:56px;height:56px;border:0;border-radius:6px">' : '';
    $rows .= '<tr>'.($photo !== '' ? '<td width="68" style="'.$cell.';width:68px">'.$photo.'</td>' : '<td width="1" style="'.$cell.';width:1px"></td>')
      .'<td style="'.$cell.'">'.esc($name).' &times; '.max(1, (int)($item['qty'] ?? 1))
      .($ends !== '' ? '<br><span style="font-size:13px;color:#8a6420">Bundle price until '.esc($ends).'</span>' : '')
      .'</td><td align="right" style="'.$cell.';white-space:nowrap;padding-left:12px;text-align:right">'.esc($fmt($line)).'</td></tr>';
  }
  $foot = 'padding:10px 0 0;font-family:'.EU_SANS.';font-size:15px;line-height:1.4;color:#2f2208';
  $saving = round($gross - $subtotal, 2);
  if ($saving >= 0.01) $rows .= '<tr><td></td><td style="'.$foot.';color:#8a6420">You save</td><td align="right" style="'.$foot.';color:#8a6420;white-space:nowrap;text-align:right">&minus;'.esc($fmt($saving)).'</td></tr>';
  $rows .= '<tr><td></td><td style="'.$foot.'"><b>Subtotal</b></td><td align="right" style="'.$foot.';white-space:nowrap;text-align:right"><b>'.esc($fmt($subtotal)).'</b></td></tr>';
  return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 16px">'.$rows.'</table>';
}

/* The abandoned-bag emails (copy: docs/email-after-merge.md, section A): reminder 1 two hours after the bag was saved,
   2 after a day, 3 after three days (lifecycle_generate()). Each shows the bag with its prices in the shopper's own
   currency, as the bag showed them, and one button that brings the bag back. $items are the lines still on sale
   (abandoned_cart_lines()): id, name, qty, line, and for a bundle inside its dates 'ends' (when its bundle price ends,
   in words). $opts: url (the button), dropped (lines no longer on sale: [name, bundle]), code and code_line (reminder 3
   only: the welcome code and what it takes, or ''; the code panel carries the whole offer, so the send check
   promo:CODE takes it all out when the code ends). The code is offered as new: a shopper whose bag was saved at
   checkout (m/save-bag.php) never got the welcome email. */
function tpl_abandoned($name, $items, $subtotal, $currency = 'USD', $step = 1, array $opts = []){
  @include_once __DIR__.'/trust.php';
  $currency = strtoupper((string)$currency) ?: 'USD';
  $table = abandoned_bag_table(array_values((array)$items), (float)$subtotal, $currency);
  $gone = '';
  foreach ((array)($opts['dropped'] ?? []) as $d) {
    $gone .= eui_note(!empty($d[1])
      ? 'The '.esc($d[0]).' offer has ended, so it is no longer in your bag.'
      : esc($d[0]).' is not available right now, so we left it out.');
  }
  $url = (string)($opts['url'] ?? '') ?: app_url().'/m/cart.php';
  $guarantee = function_exists('money_back_line') ? money_back_line() : '';
  $guaranteeLine = $guarantee !== '' ? 'Your order comes with our '.$guarantee.'.' : '';
  $first = email_first_name((string)$name);
  $step = max(1, min(3, (int)$step));
  if ($step === 2) {
    $faq = [
      ['title' => 'How do I take it?', 'text' => 'The directions are printed on every label and on every product page.'],
      ['title' => 'What is in it?', 'text' => 'Every ingredient is named on the label, and the full Supplement Facts panel is on each product page.'],
    ];
    if ($guaranteeLine !== '') $faq[] = ['title' => 'What if it is not for me?', 'text' => $guaranteeLine];
    $html = email_render(['heading' => 'Questions before you order?', 'preheader' => 'Answers to what people ask before they order.', 'greeting' => $first,
      'blocks' => [eui_p('Your bag is still saved:'), $table, $gone, eui_p(count($faq) === 3 ? 'Three things people ask us:' : 'What people ask us:'), eui_steps($faq)],
      'cta' => ['label' => 'Back to my bag', 'url' => $url], 'signoff' => true]);
    return ['Still thinking it over?', $html];
  }
  if ($step === 3) {
    $code = strtoupper(trim((string)($opts['code'] ?? '')));
    $codeLine = trim((string)($opts['code_line'] ?? ''));
    $offer = '';
    if ($code !== '' && $codeLine !== '') {
      $offer = str_replace('<!--eu:code-->', '<!--eu:code-->'.eui_p('Code '.esc($code).' gives you '.esc($codeLine).'.'),
        eui_code($code, 'Enter it in your bag. It comes off the single bottles; a bundle or pack keeps its own price.'));
    }
    $html = email_render(['heading' => 'One last reminder', 'preheader' => 'We will not email about this bag again.', 'greeting' => $first,
      'blocks' => [eui_p('Your bag is still saved. This is the last email we will send about it.'), $table, $gone, $offer],
      'cta' => ['label' => 'Finish my order', 'url' => $url], 'signoff' => true]);
    return ['Last reminder about your bag', $html];
  }
  $html = email_render(['heading' => 'Your bag is saved', 'preheader' => 'Your bag is saved. Pick up where you left off.', 'greeting' => $first,
    'blocks' => [eui_p('You left these in your bag:'), $table, $gone, eui_p('Your bag is saved, so checkout takes a minute.'), $guaranteeLine !== '' ? eui_p(esc($guaranteeLine)) : ''],
    'cta' => ['label' => 'Back to my bag', 'url' => $url], 'signoff' => true]);
  return ['You left something in your bag', $html];
}

function tpl_replenishment($name, $what){
  $body = '<p style="margin:0 0 14px">Hi'.($name ? ' '.esc($name) : '').'. It may be time to review your supply of <b>'.esc($what).'</b>.</p>'
    .'<p style="margin:0 0 14px">Check the current label and your routine before deciding whether to reorder.</p>';
  return ['Time to review your Upward routine?', email_layout('A simple routine check-in.', $body, ['label'=>'Review the collection','url'=>app_url().'/m/shop.php'])];
}

/* The first win-back email: [subject, html, check_ref] (m/inc/email_tpl_leads.php). $order is journey_winback_order()
   plus the reader's 'email'; without an order it speaks of the last order in general. */
function tpl_winback($name, array $order = []){
  $email = email_normalize((string)($order['email'] ?? ''));
  return email_tpl_winback((string)$name, $email, $email !== '' ? email_contact_country($email) : '', $order);
}

/* The review request (copy: docs/email-after-merge.md, section C): up to three bottles of one order
   (review_request_items() in inc/reviews.php), each with five stars that open the review form for that order with the
   rating chosen, and a button to the form for the first. No discount, no pitch. The reminder sends the same email. */
function tpl_review_request($name, array $items, $ref){
  @include_once __DIR__.'/reviews.php';
  $rows = '';
  $names = [];
  foreach ($items as $item) {
    $names[] = (string)$item['name'];
    $stars = '';
    for ($n = 1; $n <= 5; $n++) {
      $link = function_exists('review_link') ? review_link($ref, (int)$item['pid'], $n) : '';
      if ($link !== '') $stars .= '<a href="'.esc($link).'" aria-label="'.$n.' star'.($n > 1 ? 's' : '').'" style="color:#b8862b;text-decoration:none;font-size:28px;line-height:1;padding:0 2px">&#9733;</a>';
    }
    $rows .= '<tr><td style="padding:10px 0;border-bottom:1px solid #e8dfca;font-family:'.EU_SANS.';font-size:15px;line-height:1.4;color:#2f2208"><b>'.esc((string)$item['name']).'</b><br>'.$stars.'</td></tr>';
  }
  $what = (string)($items[0]['name'] ?? 'your order');
  $all = count($names) > 1 ? implode(', ', array_slice($names, 0, -1)).' and '.end($names) : $what;
  $cta = function_exists('review_link') ? review_link($ref, (int)($items[0]['pid'] ?? 0)) : '';
  $html = email_render([
    'heading' => 'How is it going?',
    'preheader' => 'Two minutes, in your own words.',
    'greeting' => email_first_name((string)$name),
    'blocks' => [
      eui_p('You have had '.esc($all).' for a few weeks now. Would you tell other people how it is going for you? Tap a star to rate it.'),
      $rows !== '' ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 16px">'.$rows.'</table>' : '',
      eui_p('Share your own experience. If you name a medical condition or medicine, we show your star rating only.'),
    ],
    'cta' => $cta !== '' ? ['label' => 'Write a review', 'url' => $cta] : null,
    'signoff' => true,
  ]);
  return ['How is '.$what.' going?', $html];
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

/* The birthday note: [subject, html, check_ref] (m/inc/email_tpl_leads.php). With a gift code, what it takes off and
   until when come from the code itself; a code that is not live leaves the gift out. */
function tpl_birthday($name, $code='', $zone=''){
  @include_once __DIR__.'/offers.php';
  $code = strtoupper(trim((string)$code));
  $promo = ($code !== '' && function_exists('promo_lookup')) ? promo_lookup($code) : null;
  return email_tpl_birthday((string)$name, $promo ?: null, (string)$zone !== '' ? (string)$zone : (string)email_setting_value('zone_default'));
}

/* The reset link m/forgot.php makes lives one hour (time() + 3600 on the m_pw_resets row), so the email says one hour. */
function tpl_password_reset($name, $link){
  $html = email_render([
    'heading' => 'Reset your password',
    'preheader' => 'This link works for one hour.',
    'greeting' => email_first_name((string)$name),
    'blocks' => [
      eui_p('We got a request to reset the password for your Upward account. The button below works for one hour.'),
      eui_p('Did not ask for this? You can ignore this email and your password stays the same.'),
    ],
    'cta' => ['label' => 'Choose a new password', 'url' => (string)$link],
    'signoff' => true,
  ]);
  return ['Reset your Upward password', $html];
}

/* A sign-up starts the welcome series (m/inc/journeys.php): the day-0 email now, the rest on their days. The branch
   follows where the person joined: the free guide page (squeeze: the guide at once, then find your formula on day 3),
   the quiz (no take-the-quiz email) or anywhere else. The series is for people who have not bought: a checkout sign-up
   or an address with a paid order is kept in the CRM but gets no welcome emails. Returns whether the day-0 email was
   queued. */
function queue_welcome($email, $name='', $source=''){
  $email = email_normalize($email);
  if ($email === '') return false;
  $source = (string)$source;
  crm_sync_contact($email, $name, $source);
  /* the country the person signed up from, for their time zone and prices, when the contact has none yet */
  $db = mailer_db();
  if ($db && function_exists('country_current') && email_contact_country($email) === '') {
    $here = country_current();
    $code = strtoupper(substr((string)($here['country_code'] ?? ''), 0, 2));
    $currency = strtoupper(substr((string)($here['currency'] ?? ''), 0, 3));
    if (preg_match('/^[A-Z]{2}$/', $code)) {
      $stmt = mysqli_prepare($db, "UPDATE m_crm_contacts SET country_code=?, currency=? WHERE email=? AND country_code=''");
      if ($stmt) { mysqli_stmt_bind_param($stmt, 'sss', $code, $currency, $email); mysqli_stmt_execute($stmt); }
    }
  }
  if ($source === 'checkout' || email_has_paid_order($email)) return false;
  $branch = $source === 'squeeze' ? 'squeeze' : ($source === 'quiz' ? 'quiz' : 'generic');
  $country = email_contact_country($email);
  $context = ['source' => substr($source, 0, 40), 'country' => $country];
  if ($branch === 'squeeze') {
    /* the guide was asked for: it goes whether or not the welcome series is switched on */
    list($subject, $html, $check) = email_tpl_free_guide((string)$name, $email, $country);
    $sent = mail_enqueue($email, $name, 'free_guide', $subject, $html, 'free-guide-v1:'.$email.':'.date('Y-m-d'), 0, ['check_ref' => $check]);
    if (consent_ok($email) && marketing_program_approved('brand_welcome', 'v1')) journey_enroll($email, 'brand_welcome', '', 'squeeze', $context, null, 'free_guide');
    return $sent;
  }
  if (!consent_ok($email) || !marketing_program_approved('brand_welcome', 'v1')) return false;
  list($subject, $html, $check) = tpl_welcome($name, $email);
  $first = mail_enqueue($email, $name, 'welcome', $subject, $html, 'brand-welcome-v1:day0:'.$email, 0, ['check_ref' => $check]);
  journey_enroll($email, 'brand_welcome', '', $branch, $context, null, 'welcome');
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
  $code = ''; $codeLine = '';
  if ($step === 3) {
    @include_once __DIR__.'/offers.php';
    $retail = !(function_exists('pricing_is_member_channel') && pricing_is_member_channel((string)($cart['price_channel'] ?? 'retail')));
    $bottle = false; foreach ($items as $it) if (empty($it['bundle']) && empty($it['pack'])) $bottle = true;
    $welcome = ($retail && $bottle && function_exists('welcome_offer')) ? welcome_offer() : null;
    /* the welcome code only for a first order, never to a Brand Partner (email_welcome_code_for()) */
    $cartCountry = country_get((string)($cart['country_code'] ?? ''));
    if ($welcome && $cartCountry && !promo_works_in($welcome, $cartCountry)) $welcome = null;   /* the bag's country does not take the code (plan_shop.php) */
    if ($welcome && function_exists('promo_first_order_blocked') && !promo_first_order_blocked($welcome, $email, '') && welcome_offer_line($welcome) !== ''
        && email_welcome_code_for($email) !== null) {
      $code = strtoupper((string)$welcome['code']);
      $codeLine = welcome_offer_line($welcome);
    }
  }
  list($subject, $html) = tpl_abandoned((string)$cart['name'], $items, $subtotal, (string)($cart['currency'] ?? 'USD'), $step,
    ['url' => bag_restore_url($cart), 'dropped' => $dropped, 'code' => $code, 'code_line' => $codeLine]);
  $flow = $step === 1 ? 'abandoned_cart' : 'abandoned_cart'.$step;
  $dedupe = 'abandoned-v1:'.$id.':r'.$step.':'.(string)$cart['saved_at'];
  /* the send check promo:CODE takes the code panel out if the code ends before the reminder goes */
  $queued = mail_enqueue($email, (string)$cart['name'], $flow, $subject, $html, $dedupe, 0,
    ['country' => (string)($cart['country_code'] ?? ''), 'check_ref' => $code !== '' ? 'promo:'.$code : '']);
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

/* The first reorder reminder for one product, named as on the order line ($what), for the order whose ref is $key:
   email_tpl_replenishment() (m/inc/email_tpl_customers.php), queued once per order. With the order on file (and the
   same address) it says what the order held, when it was paid and when the bottle runs out; it is held at send when that
   product was ordered again, an active Smartship sends it, or it is off sale. The reorder series sends the reminders
   itself (journey_scan_replenishment() in m/inc/journeys.php); this stays for a caller that names a product. */
function queue_replenishment($email, $name, $what, $key){
  $l = mailer_db();
  $what = trim((string)$what);
  $email = email_normalize($email);
  if (!$l || $what === '' || $email === '') return false;
  $stmt = mysqli_prepare($l, "SELECT * FROM eshop_products WHERE product_name=? ORDER BY status='1' DESC, product_id LIMIT 1");
  if (!$stmt) return false;
  mysqli_stmt_bind_param($stmt, 's', $what);
  if (!mysqli_stmt_execute($stmt)) return false;
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  if (!$row || product_program($row)) return false;
  $pid = (int)$row['product_id'];
  $line = ['pid' => $pid, 'name' => (string)$row['product_name'], 'qty' => 1, 'row' => $row];
  $ref = strtoupper(trim((string)$key));
  $order = $ref !== '' ? email_order_row($ref) : null;
  if ($order && email_normalize((string)$order['email']) !== $email) $order = null;
  $paid = null; $end = null;
  $checks = [];
  if ($order) {
    foreach (journey_order_lines($l, (int)$order['id']) as $orderLine) if ((int)$orderLine['pid'] === $pid) $line['qty'] = (int)$orderLine['qty'];
    $paid = email_moment((string)(($order['paid_at'] ?? '') ?: ($order['created_at'] ?? '')));
    $start = email_order_delivered_at($order) ?? ($paid ? $paid->modify('+5 days') : null);
    if ($start) $end = $start->modify('+'.email_supply_days($row, (int)$line['qty']).' days');
    $checks[] = 'reorder:'.$pid.':'.$ref;
  }
  $country = email_contact_country($email);
  if ($country === '' && $order) $country = strtoupper(trim((string)($order['country_code'] ?? '')));
  $tpl = email_tpl_replenishment((string)$name, $country, $line, $paid, $end);
  if (!$tpl) return false;
  $checks[] = 'smartship:'.$pid;
  $checks[] = 'stock:'.$pid;
  return mail_enqueue($email, $name, 'replenishment', $tpl[0], $tpl[1], 'replenishment-v1:'.$key, 0,
    ['check_ref' => implode('|', $checks), 'country' => $country, 'step_key' => 'reminder_1']);
}

/* One win-back per last order: the key carries the ref of the person's latest paid order, so the same lapse is never
   written to twice, and a new order that lapses in turn can be. The month is the key only when no ref is known. */
function queue_winback($email, $name, $lastOrderRef=''){
  $ref = strtoupper(trim((string)$lastOrderRef));
  $db = mailer_db();
  $order = ($db && $ref !== '') ? (journey_winback_order($db, $ref) ?? []) : [];
  list($subject, $html, $check) = array_pad(tpl_winback($name, $order + ['email' => (string)$email]), 3, '');
  $opts = ['step_key' => 'wb1'];
  if ($check !== '') $opts['check_ref'] = $check;
  return mail_enqueue($email, $name, 'winback', $subject, $html, 'winback-v1:'.strtolower($email).':'.($ref !== '' ? $ref : date('Ym')), 0, $opts);
}

/* The quiz follow-up (day 1 after the quiz): [subject, html, check_ref] (m/inc/email_tpl_leads.php). It repeats what
   they told us and shows the one formula for it, priced in the reader's own currency, or with no price when their
   country is not known (never a guessed dollar price). $row is the m_quiz_answers record. */
function tpl_quiz_followup($row, $rec){
  $email = email_normalize((string)($row['email'] ?? ''));
  return email_tpl_quiz_followup((array)$row, (array)$rec, $email !== '' ? email_contact_country($email) : '');
}

/* A quiz taker who opted in starts the quiz follow-up series (m/inc/journeys.php): the follow-up on day 1 and the
   straight answer to what held them back on day 4, counted from when they took the quiz. Returns true once they are in
   the series for this quiz answer. */
function queue_quiz_followup($row){
  @include_once __DIR__.'/quiz_engine.php';
  $email = email_normalize((string)($row['email'] ?? ''));
  $id = (int)($row['id'] ?? 0);
  $goal = (string)($row['goal'] ?? '');
  if ($email === '' || $id <= 0 || !function_exists('quiz_problems') || !isset(quiz_problems()[$goal])) return false;
  $taken = email_moment((string)($row['created_at'] ?? '')) ?? email_now();
  $context = ['quiz_id' => $id, 'goal' => $goal, 'detail' => (string)($row['detail'] ?? ''), 'objection' => (string)($row['objection'] ?? ''),
    'quiz_at' => journey_db_time($taken), 'country' => email_contact_country($email)];
  if (journey_enroll($email, 'quiz_followup', (string)$id, 'default', $context, $taken)) return true;
  return journey_enrolled($email, 'quiz_followup', (string)$id);
}

/* The restock notice. $email (optional) is the reader's, so the product card can show the price in their country. */
function tpl_back_in_stock($what, $pid, $email = ''){
  $what = (string)$what;
  $view = function_exists('email_product_view') ? email_product_view((int)$pid, $email !== '' ? email_contact_country((string)$email) : '') : [];
  if (trim((string)($view['name'] ?? '')) === '') $view['name'] = $what;
  if (trim((string)($view['url'] ?? '')) === '') $view['url'] = app_url().'/m/product.php?id='.(int)$pid;
  $html = email_render([
    'heading' => $what.' is back',
    'preheader' => 'You asked us to tell you. It is ready to order.',
    'eyebrow' => 'Back in stock',
    'greeting' => '',
    'blocks' => [
      eui_p('You asked us to email you when '.esc($what).' was back. It is in stock now.'),
      eui_product($view),
      eui_p('Stock is not held, so it is first come, first served.'),
    ],
    'cta' => ['label' => 'Shop '.$what, 'url' => (string)$view['url']],
    'kind' => 'requested',
  ]);
  return [$what.' is back in stock', $html];
}

/* The send check stock:{pid} drops the notice if the product sold out again before it went. */
function queue_back_in_stock($email, $what, $pid, $requestId){
  list($subject, $html) = tpl_back_in_stock($what, $pid, (string)$email);
  return mail_enqueue($email, '', 'back_in_stock', $subject, $html, 'back-in-stock-v1:'.(int)$requestId, 0, ['check_ref' => 'stock:'.(int)$pid]);
}

/* One request per order ('review-v1:'.ref) and one reminder ('review-v1:r2:'.ref); the keys make a third impossible. */
function queue_review_request($email, $name, array $items, $ref, $reminder = false){
  if (!$items) return false;
  list($subject, $html) = tpl_review_request($name, $items, $ref);
  return mail_enqueue($email, $name, 'review_request', $subject, $html, ($reminder ? 'review-v1:r2:' : 'review-v1:').$ref);
}

/* One birthday note a year. $opts go to mail_enqueue (scheduled_at, country, expires_at); a gift code adds its check, so
   an ended code stops the note (the registry marks it code_required). */
function queue_birthday($email, $name, $code, $year, array $opts = []){
  $country = strtoupper((string)($opts['country'] ?? ''));
  list($subject, $html, $check) = array_pad(tpl_birthday($name, $code, $country !== '' ? email_country_zone($country) : ''), 3, '');
  if ($check !== '') $opts['check_ref'] = $check;
  return mail_enqueue($email, $name, 'birthday', $subject, $html, 'birthday-v1:'.strtolower($email).':'.$year, 0, $opts);
}

function broadcast_audience($which){
  $l = mailer_db();
  if (!$l || !ops_flag('BROADCASTS_ENABLED') || !marketing_program_approved('broadcast', 'v1')) return [];
  $which = in_array($which, ['all','customers','leads','subscribers'], true) ? $which : 'all';
  $where = "consent_status='granted' AND suppressed=0 AND sunset_status<>'sunset'";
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

/* A broadcast message as email blocks: pasted HTML as it is, plain text as one paragraph per blank-line block. */
function broadcast_body_html($body){
  $body = trim((string)$body);
  if (strpos($body, '<') !== false) return $body;
  $out = '';
  foreach (preg_split('/\r?\n\s*\r?\n/', $body) as $part) if (trim($part) !== '') $out .= eui_p(nl2br(esc(trim($part)), false));
  return $out;
}

/* A broadcast in the shared layout; the footer (consent line, unsubscribe link, postal address) is filled per reader at send time. */
function broadcast_html($subject, $bodyHtml){
  return email_render(['heading' => (string)$subject, 'blocks' => [(string)$bodyHtml], 'kind' => 'marketing']);
}

function mail_broadcast($which, $subject, $bodyHtml, $tag){
  if (!ops_flag('BROADCASTS_ENABLED') || !marketing_program_approved('broadcast', 'v1')) return [0,0];
  $recipients = broadcast_audience($which);
  $html = broadcast_html($subject, $bodyHtml);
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
  list($subject, $html) = tpl_verify($name, $link);
  return mail_enqueue($email, $name, 'verify', $subject, $html, 'verify:'.hash('sha256', $email.'|'.$token));
}

/* The confirm-your-email message: [subject, html] for this name and link. */
function tpl_verify($name, $link){
  $html = email_render([
    'heading' => 'Confirm your email',
    'preheader' => 'One click and you are set.',
    'greeting' => email_first_name((string)$name),
    'blocks' => [
      eui_p('Please confirm this is your email address so your order and account emails reach you.'),
      eui_p('If you did not create an Upward account, you can ignore this email.'),
    ],
    'cta' => ['label' => 'Confirm my email', 'url' => (string)$link],
    'signoff' => true,
  ]);
  return ['Confirm your Upward email', $html];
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

  /* the reorder reminders are an email series now, timed from when each bottle runs out: journey_scan_replenishment() */
  $log[] = 'reorder reminders: see the email journeys job';

  /* win-back, the quiz follow-up and birthdays are email series now: m/cron.d/52-email-journeys.php (m/inc/journeys.php) */
  $log[] = 'win-back, quiz follow-up and birthday emails: see the email journeys job';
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
      $lines .= '<tr><td style="padding:4px 12px 4px 0;white-space:nowrap;color:#6b5a3a;vertical-align:top">'.esc(substr((string)$alert['created_at'], 0, 16)).'</td><td style="padding:4px 0">'.esc((string)$subject).'</td></tr>';
    }
    $more = count($alerts) - 60;
    $first = substr((string)$alerts[0]['created_at'], 0, 16); $last = substr((string)$alerts[count($alerts) - 1]['created_at'], 0, 16);
    $body = '<p style="margin:0 0 14px">'.count($alerts).' alerts were waiting while email was off, from '.esc($first).' to '.esc($last).' (UTC). They are listed here once, oldest first, in place of '.count($alerts).' separate emails.</p>'
      .'<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.45;margin:0 0 14px">'.$lines.'</table>'
      .($more > 0 ? '<p style="margin:0 0 14px">And '.$more.' more.</p>' : '')
      .'<p style="margin:0 0 6px">Page errors are listed in Admin &gt; Errors, job failures in Admin &gt; Scheduled jobs, payments to check in Admin &gt; Payments to review. New alerts arrive one by one from now on.</p>';
    $base = app_url();
    $html = email_layout(count($alerts).' alerts while email was off', $body, $base !== '' ? ['label' => 'Open the admin', 'url' => rtrim($base, '/').'/m/admin/dashboard.php'] : null);
    $html = str_replace('{{FOOTER_NOTICE}}', email_footer_notice('account_ops_alert', 'transactional', $to, ''), $html);
    $subject = '[Upward] '.count($alerts).' alerts while email was off';
    $dedupe = 'owner-alert-digest:'.substr(hash('sha256', $to.'|'.implode(',', $ids)), 0, 40);
    $messageRef = 'em_'.substr(hash('sha256', $dedupe), 0, 32);
    $payloadHash = hash('sha256', $subject."\0".$html);
    $insert = mysqli_prepare($l, "INSERT IGNORE INTO m_email_queue
      (message_ref,to_email,to_name,flow,program_key,program_version,step_key,message_kind,subject,html,payload_sha256,status,delivery_status,dedupe_key,scheduled_at,priority)
      VALUES (?,?,'Upward owner','account_ops_alert','transactional','v1','account_ops_alert','transactional',?,?,?,'queued','pending',?,NOW(),0)");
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
      ORDER BY (created_at<NOW()-INTERVAL 1 HOUR),priority,id LIMIT 1 FOR UPDATE SKIP LOCKED");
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

    /* marketing permission (as before), then quiet hours, the frequency cap and the truth checks: mail_send_gate() */
    $gate = mail_send_gate($l, $message);
    if ($gate['action'] !== 'send') {
      $held++;
      continue;
    }
    $unsubscribe = $message['message_kind'] === 'marketing' ? unsub_url($message['to_email']) : '';
    list($ok, $result) = resend_send(
      $message['to_email'],
      $message['to_name'],
      $message['subject'],
      $gate['html'],
      $message['message_ref'],
      $unsubscribe,
      (string)($message['reply_to'] ?? '')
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
  /* An open or a click says the person read it: the contact is marked engaged and the delivery status stays what it
     was. Any other event this list does not know leaves the delivery status alone too. */
  $engagement = ['email.opened' => 'opened', 'email.clicked' => 'clicked'];
  $deliveryStatus = $statusMap[$type] ?? null;
  $queue = null;
  if ($providerId !== '') {
    $find = mysqli_prepare($l, "SELECT * FROM m_email_queue WHERE provider_id=? LIMIT 1");
    mysqli_stmt_bind_param($find, 's', $providerId);
    mysqli_stmt_execute($find);
    $queue = mysqli_fetch_assoc(mysqli_stmt_get_result($find));
    if ($deliveryStatus !== null) {
      $update = mysqli_prepare($l, "UPDATE m_email_queue SET delivery_status=? WHERE provider_id=?");
      mysqli_stmt_bind_param($update, 'ss', $deliveryStatus, $providerId);
      mysqli_stmt_execute($update);
    }
  }
  if ($queue && isset($engagement[$type])) email_mark_engaged((string)$queue['to_email']);
  if ($queue) {
    lifecycle_event(
      $queue['to_email'],
      $queue['program_key'],
      $queue['program_version'],
      $queue['step_key'],
      $deliveryStatus ?? ($engagement[$type] ?? 'received'),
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
