<?php
/* Upward lifecycle email engine.
   - Sends via Resend (env RESEND_API_KEY + RESEND_FROM). No key => emails stay queued (held), nothing lost.
   - MySQL-backed outbox (m_email_queue) + cart snapshots (m_carts) + suppression (m_suppress) + resets (m_pw_resets).
   - Always-on flows: welcome, abandoned-cart, password reset.
   - Scan flows (replenishment, win-back) run only when env LIFECYCLE_SCANS=1, so we never blast the legacy test accounts by accident. */
require_once __DIR__.'/lib.php';

function app_url(){
  return canonical_base_url();
}
function _app_secret(){
  $secret = (string)(getenv('APP_SECRET') ?: '');
  return strlen($secret) >= 32 ? $secret : '';
}
function unsub_token($email){
  $secret = _app_secret();
  return $secret === '' ? '' : substr(hash_hmac('sha256', strtolower($email), $secret), 0, 20);
}
function unsub_url($email){
  $base = app_url(); $token = unsub_token($email);
  return ($base === '' || $token === '') ? '' : $base.'/m/unsub.php?e='.rawurlencode($email).'&t='.$token;
}
function mail_is_transactional($flow){
  return in_array((string)$flow, ['order_confirmation','order_reserved','shipping','password_reset','verify','payout'], true);
}

function mailer_db(){
  static $ready = false; $l = db(); if (!$l) return null;
  if ($ready) return $l;
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_email_queue (
    id INT AUTO_INCREMENT PRIMARY KEY, to_email VARCHAR(190) NOT NULL, to_name VARCHAR(190) DEFAULT '',
    flow VARCHAR(40) NOT NULL, subject VARCHAR(255) NOT NULL, html MEDIUMTEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'queued', attempts INT DEFAULT 0, dedupe_key VARCHAR(190) DEFAULT NULL,
    provider_id VARCHAR(190) DEFAULT NULL, error VARCHAR(500) DEFAULT NULL, claimed_at DATETIME DEFAULT NULL,
    scheduled_at DATETIME DEFAULT CURRENT_TIMESTAMP, sent_at DATETIME DEFAULT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_dedupe (dedupe_key), KEY k_status (status)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $queueCols = []; if (($qc = @mysqli_query($l, "SHOW COLUMNS FROM m_email_queue"))) while ($qr = mysqli_fetch_assoc($qc)) $queueCols[$qr['Field']] = 1;
  if (!isset($queueCols['claimed_at'])) @mysqli_query($l, "ALTER TABLE m_email_queue ADD COLUMN claimed_at DATETIME DEFAULT NULL");
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_carts (
    id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL, name VARCHAR(190) DEFAULT '',
    items_json TEXT NOT NULL, subtotal DECIMAL(10,2) DEFAULT 0, status VARCHAR(20) DEFAULT 'active', reminded TINYINT DEFAULT 0,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email (email)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_suppress (
    email VARCHAR(190) NOT NULL PRIMARY KEY, created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_pw_resets (
    id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL, token CHAR(64) NOT NULL,
    used TINYINT DEFAULT 0, expires_at DATETIME NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, KEY k_token (token)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $ready = true; return $l;
}

function is_suppressed($email){
  $l = mailer_db(); if (!$l) return false;
  $st = mysqli_prepare($l, "select 1 from m_suppress where email=? limit 1");
  $e = strtolower(trim($email)); mysqli_stmt_bind_param($st, 's', $e); mysqli_stmt_execute($st);
  return (bool)mysqli_fetch_row(mysqli_stmt_get_result($st));
}
function suppress_email($email){
  $l = mailer_db(); if (!$l) return; $e = strtolower(trim($email));
  $st = mysqli_prepare($l, "insert ignore into m_suppress (email) values (?)"); mysqli_stmt_bind_param($st, 's', $e); @mysqli_stmt_execute($st);
  $flows = "'order_confirmation','order_reserved','shipping','password_reset','verify','payout'";
  $cancel = mysqli_prepare($l, "update m_email_queue set status='suppressed', error='recipient opted out' where to_email=? and status in ('queued','processing') and flow not in ($flows)");
  if ($cancel) { mysqli_stmt_bind_param($cancel, 's', $e); @mysqli_stmt_execute($cancel); }
}
function unsuppress_email($email){
  $l = mailer_db(); if (!$l) return; $e = strtolower(trim($email));
  $st = mysqli_prepare($l, "delete from m_suppress where email=?"); mysqli_stmt_bind_param($st, 's', $e); @mysqli_stmt_execute($st);
}

/* ---------------- marketing consent (GDPR/CCPA audit trail) ----------------
   Append-only ledger of every opt-in / opt-out, with source + IP + timestamp.
   Reflects the latest choice into m_suppress so sends honour it automatically. */
function consent_record($email, $granted, $source=''){
  $l = mailer_db(); if (!$l) return false;
  $e = strtolower(trim((string)$email)); if ($e === '' || strpos($e, '@') === false) return false;
  /* Shares the m_consent ledger already used by the quiz (email, channel, source, consented). */
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_consent (
    id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NULL, channel VARCHAR(10) NULL,
    source VARCHAR(80) NULL, consented TINYINT DEFAULT 1, created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $have = []; if (($c = @mysqli_query($l, "SHOW COLUMNS FROM m_consent"))) while ($r = mysqli_fetch_assoc($c)) $have[$r['Field']] = 1;
  if (!isset($have['ip'])) @mysqli_query($l, "ALTER TABLE m_consent ADD COLUMN ip VARCHAR(45) DEFAULT ''");
  $g = $granted ? 1 : 0; $src = substr((string)$source, 0, 80);
  $ip = substr(client_ip(), 0, 45);
  $st = mysqli_prepare($l, "insert into m_consent (email,channel,source,consented,ip) values (?,'email',?,?,?)");
  if ($st) { mysqli_stmt_bind_param($st, 'ssis', $e, $src, $g, $ip); @mysqli_stmt_execute($st); }
  if ($g) unsuppress_email($e); else suppress_email($e);   // honour the latest choice on future sends
  return true;
}
/* Marketing requires an affirmative latest consent record and no suppression. */
function consent_ok($email){
  $l = mailer_db(); if (!$l || is_suppressed($email)) return false;
  $e = strtolower(trim((string)$email));
  $st = mysqli_prepare($l, "select consented from m_consent where email=? and channel='email' order by id desc limit 1");
  if (!$st) return false;
  mysqli_stmt_bind_param($st, 's', $e); @mysqli_stmt_execute($st);
  $row = mysqli_fetch_row(mysqli_stmt_get_result($st));
  return $row && (int)$row[0] === 1;
}

/* Low-level Resend send. Returns [bool ok, string id-or-error]. 'NO_KEY' => caller should hold the message. */
function resend_send($to, $name, $subject, $html){
  $key = getenv('RESEND_API_KEY'); if (!$key) return [false, 'NO_KEY'];
  $from = trim((string)(getenv('RESEND_FROM') ?: ''));
  if ($from === '') return [false, 'NO_KEY'];
  $payload = json_encode(['from'=>$from, 'to'=>[$to], 'subject'=>$subject, 'html'=>$html]);
  $ch = curl_init('https://api.resend.com/emails');
  curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20,
    CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key, 'Content-Type: application/json'], CURLOPT_POSTFIELDS=>$payload]);
  $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $cerr = curl_error($ch); curl_close($ch);
  if ($res === false) return [false, 'curl:'.$cerr];
  $j = json_decode($res, true);
  if ($code >= 200 && $code < 300 && !empty($j['id'])) return [true, $j['id']];
  return [false, 'http'.$code.':'.substr((string)$res, 0, 180)];
}

/* Queue a message (idempotent on dedupe_key). Returns true if newly queued.
   $delayDays > 0 schedules the send for the future (multi-touch sequences).
   TRANSACTIONAL flows (receipts, order/shipping updates, password reset, verify)
   always send — a marketing opt-out must never block them. Suppression applies
   to marketing flows only (welcome, winback, broadcast, etc.). */
function mail_enqueue($to, $name, $flow, $subject, $html, $dedupe=null, $delayDays=0){
  $l = mailer_db(); if (!$l) return false;
  if (app_url() === '') return false;
  $to = strtolower(trim($to));
  if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
  if (!mail_is_transactional($flow) && !consent_ok($to)) return false;
  $unsub = unsub_url($to);
  if (!mail_is_transactional($flow) && $unsub === '') return false;
  $html = str_replace('{{UNSUB}}', $unsub ?: '#', $html);
  $delayDays = max(0, (int)$delayDays);
  $st = mysqli_prepare($l, "insert ignore into m_email_queue (to_email,to_name,flow,subject,html,dedupe_key,scheduled_at) values (?,?,?,?,?,?, DATE_ADD(NOW(), INTERVAL ? DAY))");
  mysqli_stmt_bind_param($st, 'ssssssi', $to, $name, $flow, $subject, $html, $dedupe, $delayDays);
  @mysqli_stmt_execute($st);
  return mysqli_stmt_affected_rows($st) > 0;
}

/* ---------------- templates (inline CSS for email clients) ---------------- */
function email_layout($heading, $bodyHtml, $cta=null){
  $ctaHtml = $cta ? '<a href="'.$cta['url'].'" style="display:inline-block;background:#175c43;color:#fffdf8;text-decoration:none;font-weight:bold;font-size:15px;padding:14px 32px;border-radius:999px;font-family:Arial,Helvetica,sans-serif">'.$cta['label'].'</a>' : '';
  return '<!doctype html><html><body style="margin:0;background:#f4eee2"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4eee2"><tr><td align="center" style="padding:30px 14px">'
    .'<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fffdf8;border-radius:18px;overflow:hidden;border:1px solid #e8e0d0">'
    .'<tr><td style="padding:26px 36px 6px"><span style="font-family:Georgia,serif;font-size:22px;font-weight:bold;color:#1d2a23;letter-spacing:.5px">&#9650; UPWARD</span></td></tr>'
    .'<tr><td style="padding:6px 36px 0"><h1 style="font-family:Georgia,serif;font-weight:normal;font-size:27px;line-height:1.15;color:#1d2a23;margin:0 0 14px">'.$heading.'</h1></td></tr>'
    .'<tr><td style="padding:0 36px 6px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.65;color:#3a463d">'.$bodyHtml.'</td></tr>'
    .($ctaHtml ? '<tr><td style="padding:6px 36px 30px">'.$ctaHtml.'</td></tr>' : '<tr><td style="height:18px"></td></tr>')
    .'<tr><td style="padding:20px 36px;background:#f4eee2;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.6;color:#6e776e">'
    .'Upward Biotechnology International<br>You are receiving this because you have an account or joined our list. <a href="{{UNSUB}}" style="color:#6e776e">Unsubscribe</a>.<br>'
    .'These statements have not been evaluated by the FDA. Products are not intended to diagnose, treat, cure, or prevent any disease.'
    .'</td></tr></table></td></tr></table></body></html>';
}
function tpl_welcome($name){
  $n = $name ? (' '.esc($name)) : '';
  $body = '<p style="margin:0 0 14px">Welcome to Upward'.$n.' &mdash; we are so glad you are here.</p>'
    .'<p style="margin:0 0 14px">We make clinically-informed supplements with real doses and third-party testing &mdash; and we only ever recommend what you actually need. No hype.</p>'
    .'<p style="margin:0 0 8px">Here is <b>10% off</b> your first order to get started:</p>'
    .'<p style="margin:0 0 16px;font-family:Georgia,serif;font-size:24px;color:#175c43;font-weight:bold;letter-spacing:3px">WELCOME10</p>';
  return ['Welcome to Upward &mdash; here is 10% off', email_layout('Feel the difference, daily.', $body, ['label'=>'Shop the collection', 'url'=>app_url().'/m/shop.php'])];
}
function tpl_welcome2($name){   // day 2 — the brand story / why it works
  $n = $name ? (' '.esc($name)) : '';
  $body = '<p style="margin:0 0 14px">Hi'.$n.' &mdash; a quick note on what makes Upward different.</p>'
    .'<p style="margin:0 0 12px"><b>Real doses.</b> Clinically-informed amounts &mdash; no fairy-dust sprinkles just to list an ingredient.</p>'
    .'<p style="margin:0 0 12px"><b>Third-party tested.</b> Every batch verified for purity and potency, made in a GMP-certified US facility.</p>'
    .'<p style="margin:0 0 14px"><b>Only what you need.</b> Our concierge helps you build a routine around your goals &mdash; not our margins.</p>';
  return ['What makes Upward different', email_layout('Honest wellness, made to feel.', $body, ['label'=>'Find my routine', 'url'=>app_url().'/m/index.php#concierge'])];
}
function tpl_welcome3($name){   // day 5 — gentle nudge + Subscribe & Save
  $n = $name ? (' '.esc($name)) : '';
  $body = '<p style="margin:0 0 14px">Still thinking it over'.$n.'? Your <b>10% off</b> is waiting &mdash; and there is an easy way to save even more.</p>'
    .'<p style="margin:0 0 12px">Put your essentials on <b>Subscribe &amp; Save</b> for <b>20% off every order</b>, on your schedule. Skip, swap, or cancel anytime &mdash; no commitment.</p>'
    .'<p style="margin:0 0 16px;font-family:Georgia,serif;font-size:24px;color:#175c43;font-weight:bold;letter-spacing:3px">WELCOME10</p>';
  return ['Your 10% off is still waiting', email_layout('Ready when you are.', $body, ['label'=>'Shop &amp; save', 'url'=>app_url().'/m/shop.php'])];
}
function tpl_abandoned($name, $items, $subtotal){
  $li = '';
  foreach ($items as $it) $li .= '<tr><td style="padding:7px 0;border-bottom:1px solid #efe7d6;font-family:Arial;font-size:14px;color:#3a463d">'.esc($it['name']).' &times; '.(int)$it['qty'].'</td><td align="right" style="padding:7px 0;border-bottom:1px solid #efe7d6;font-family:Arial;font-size:14px;color:#1d2a23">$'.number_format($it['line'],2).'</td></tr>';
  $body = '<p style="margin:0 0 14px">You left something behind'.($name?(', '.esc($name)):'').'. Good news &mdash; your bag is saved, so you can pick up right where you left off.</p>'
    .'<table role="presentation" width="100%" style="margin:6px 0 12px">'.$li.'</table>'
    .'<p style="margin:0 0 14px">Subtotal: <b>$'.number_format($subtotal,2).'</b> &middot; Free shipping over $99.</p>';
  return ['You left something in your bag', email_layout('Still thinking it over?', $body, ['label'=>'Return to your bag', 'url'=>app_url().'/m/cart.php'])];
}
function tpl_replenishment($name, $what){
  $body = '<p style="margin:0 0 14px">Hi'.($name?(' '.esc($name)):'').' &mdash; you are probably running low on <b>'.esc($what).'</b>. Reorder in one tap so you never miss a day.</p>'
    .'<p style="margin:0 0 14px">Put it on <b>Subscribe &amp; Save</b> and take 20% off every future order &mdash; skip or cancel anytime.</p>';
  return ['Time to restock '.$what.'?', email_layout('Running low?', $body, ['label'=>'Reorder now', 'url'=>app_url().'/m/shop.php'])];
}
function tpl_birthday($name, $code){
  $body = '<p style="margin:0 0 14px">Happy birthday'.($name?(', '.esc($name)):'').'! &#127881;</p>'
    .'<p style="margin:0 0 12px">From all of us at Upward &mdash; here&rsquo;s a little gift to celebrate you. Enjoy <b>15% off</b> anything in the shop, on us:</p>'
    .'<p style="margin:0 0 16px;font-family:Georgia,serif;font-size:24px;color:#c06a4e;font-weight:bold;letter-spacing:3px">'.esc($code).'</p>'
    .'<p style="margin:0 0 8px;font-size:13px;color:#6e776e">Just enter it at checkout. Have the best day.</p>';
  return ['A birthday gift from Upward &#127873;', email_layout('Happy birthday!', $body, ['label'=>'Treat yourself', 'url'=>app_url().'/m/shop.php'])];
}
function tpl_review_request($name, $what, $pid){
  $body = '<p style="margin:0 0 14px">Hi'.($name?(' '.esc($name)):'').' &mdash; how are you liking your <b>'.esc($what).'</b>?</p>'
    .'<p style="margin:0 0 12px">A quick, honest review helps other people find what actually works &mdash; it takes about 30 seconds, and it means the world to a small team like ours.</p>'
    .'<p style="margin:0 0 16px;font-size:22px;letter-spacing:4px;color:#d9a441">&#9733; &#9733; &#9733; &#9733; &#9733;</p>';
  return ['How are you liking '.$what.'?', email_layout('Mind sharing a quick review?', $body, ['label'=>'Write a review', 'url'=>app_url().'/m/review.php?id='.(int)$pid])];
}
function tpl_winback($name){
  $body = '<p style="margin:0 0 14px">We have missed you'.($name?(', '.esc($name)):'').'. A lot has changed at Upward &mdash; new formulas, honest guidance, and a smarter way to stock up.</p>'
    .'<p style="margin:0 0 8px">Come back with <b>15% off</b>:</p>'
    .'<p style="margin:0 0 16px;font-family:Georgia,serif;font-size:24px;color:#c06a4e;font-weight:bold;letter-spacing:3px">COMEBACK15</p>';
  return ['We saved your spot &mdash; 15% off', email_layout('It has been a while.', $body, ['label'=>'See what is new', 'url'=>app_url().'/m/shop.php'])];
}
function tpl_password_reset($name, $link){
  $body = '<p style="margin:0 0 14px">Hi'.($name?(' '.esc($name)):'').', we received a request to reset your password. Click below &mdash; this link expires in 1 hour.</p>'
    .'<p style="margin:0 0 14px;font-size:13px;color:#6e776e">If you did not request this, you can safely ignore this email.</p>';
  return ['Reset your Upward password', email_layout('Reset your password', $body, ['label'=>'Choose a new password', 'url'=>$link])];
}

/* ---------------- flow triggers ---------------- */
function queue_welcome($email, $name='', $source=''){
  $e = strtolower($email);
  /* 3-touch onboarding series: day 0 welcome, day 2 brand story, day 5 nudge. */
  list($s1,$h1) = tpl_welcome($name);
  $first = mail_enqueue($email, $name, 'welcome',  $s1, $h1, 'welcome:'.$e,  0);
  list($s2,$h2) = tpl_welcome2($name);
  mail_enqueue($email, $name, 'welcome2', $s2, $h2, 'welcome2:'.$e, 2);
  list($s3,$h3) = tpl_welcome3($name);
  mail_enqueue($email, $name, 'welcome3', $s3, $h3, 'welcome3:'.$e, 5);
  return $first;
}
function queue_password_reset($email, $name, $link){
  list($subj,$html) = tpl_password_reset($name, $link);
  return mail_enqueue($email, $name, 'password_reset', $subj, $html, null); // allow multiple resets
}
function queue_abandoned($email, $name, $items, $subtotal, $cartId){
  list($subj,$html) = tpl_abandoned($name, $items, $subtotal);
  return mail_enqueue($email, $name, 'abandoned_cart', $subj, $html, 'ab:'.$cartId.':'.date('Ymd'));
}
function queue_replenishment($email, $name, $what, $key){
  list($subj,$html) = tpl_replenishment($name, $what);
  return mail_enqueue($email, $name, 'replenishment', $subj, $html, 'rep:'.$key);
}
function queue_winback($email, $name){
  list($subj,$html) = tpl_winback($name);
  return mail_enqueue($email, $name, 'winback', $subj, $html, 'wb:'.strtolower($email).':'.date('Ym'));
}
function queue_review_request($email, $name, $what, $pid, $ref){
  list($subj,$html) = tpl_review_request($name, $what, $pid);
  return mail_enqueue($email, $name, 'review_request', $subj, $html, 'rev:'.$ref);
}
function queue_birthday($email, $name, $code, $year){
  list($subj,$html) = tpl_birthday($name, $code);
  return mail_enqueue($email, $name, 'birthday', $subj, $html, 'bday:'.strtolower($email).':'.$year);
}

/* ---------------- broadcast / blast (admin one-off sends) ---------------- */
/* Distinct, non-suppressed recipients for an audience: customers | leads | subscribers | all.
   Returns [email => name]. Honours the suppression list so opt-outs never get a blast. */
function broadcast_audience($which){
  $l = mailer_db(); if (!$l) return [];
  $emails = [];
  $add = function($sql) use ($l, &$emails){
    if (($r = @mysqli_query($l, $sql))) while ($x = mysqli_fetch_row($r)) {
      $e = strtolower(trim((string)$x[0]));
      if ($e !== '' && strpos($e, '@') !== false && !isset($emails[$e])) $emails[$e] = trim((string)($x[1] ?? ''));
    }
  };
  if ($which === 'customers' || $which === 'all')   $add("SELECT email, first_name FROM guest_registration WHERE email LIKE '%@%'");
  if ($which === 'leads' || $which === 'all')        $add("SELECT email, '' FROM m_leads WHERE email LIKE '%@%'");
  if ($which === 'subscribers' || $which === 'all')  $add("SELECT email, '' FROM m_subscriptions WHERE email LIKE '%@%' AND status='active'");
  $out = [];
  foreach ($emails as $e => $n) { if (!is_suppressed($e)) $out[$e] = $n; }
  return $out;
}
function broadcast_count($which){ return count(broadcast_audience($which)); }

/* Enqueue a broadcast to an audience. $tag makes it idempotent (no double-send). Returns [queued,total]. */
function mail_broadcast($which, $subject, $bodyHtml, $tag){
  $rcpts = broadcast_audience($which);
  $html = email_layout($subject, $bodyHtml, null);
  $queued = 0;
  foreach ($rcpts as $e => $n) { if (mail_enqueue($e, $n, 'broadcast', $subject, $html, 'bc:'.$tag.':'.$e)) $queued++; }
  return [$queued, count($rcpts)];
}
/* Double opt-in: store a token + send a "confirm your email" message. verify.php confirms it. */
function queue_verify($email, $name=''){
  $l = db(); if (!$l) return false;
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_email_verify (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190), token VARCHAR(64), verified TINYINT DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, verified_at DATETIME NULL, UNIQUE KEY uq_email(email)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $token = bin2hex(random_bytes(16)); $e = mysqli_real_escape_string($l, strtolower($email)); $t = mysqli_real_escape_string($l, $token);
  @mysqli_query($l, "INSERT INTO m_email_verify (email,token,verified) VALUES ('$e','$t',0) ON DUPLICATE KEY UPDATE token='$t', verified=0, created_at=NOW()");
  $link = app_url().'/m/verify.php?e='.rawurlencode(strtolower($email)).'&t='.$token;
  $body = '<p style="margin:0 0 14px">Welcome to Upward'.($name?(', '.htmlspecialchars($name, ENT_QUOTES)):'').'! Tap below to confirm your email &mdash; it activates your account, secures your rewards, and makes sure your order updates reach you.</p>';
  $html = email_layout('Confirm your email', $body, ['label'=>'Verify my email', 'url'=>$link]);
  return mail_enqueue($email, $name, 'verify', 'Confirm your Upward email', $html, 'verify:'.$e.':'.substr($token,0,6));
}

/* ---------------- cart snapshot (abandoned-cart source) ---------------- */
function known_email(){
  if (function_exists('current_user')) { $u = current_user(); if ($u && !empty($u['email'])) return [$u['email'], ($u['first_name'] ?? '')]; }
  if (!empty($_SESSION['m_lead_email'])) return [$_SESSION['m_lead_email'], ''];
  return [null, null];
}
function snapshot_cart_if_known(){
  $l = mailer_db(); if (!$l) return;
  list($email, $name) = known_email(); if (!$email) return;
  $cart = $_SESSION['mcart'] ?? [];
  if (!$cart) {
    $st = mysqli_prepare($l, "update m_carts set status='recovered' where email=?");
    mysqli_stmt_bind_param($st, 's', $email); @mysqli_stmt_execute($st); return;
  }
  $items = []; $sub = 0;
  foreach ($cart as $id=>$q) { $p = product($id); if (!$p) continue; $line = (float)$p['price']*(int)$q; $sub += $line; $items[] = ['id'=>(int)$id,'name'=>$p['product_name'],'qty'=>(int)$q,'line'=>$line]; }
  if (!$items) return;
  $json = json_encode($items);
  $st = mysqli_prepare($l, "insert into m_carts (email,name,items_json,subtotal,status,reminded) values (?,?,?,?,'active',0)
        on duplicate key update name=values(name),items_json=values(items_json),subtotal=values(subtotal),status='active',reminded=0,updated_at=current_timestamp");
  mysqli_stmt_bind_param($st, 'sssd', $email, $name, $json, $sub); @mysqli_stmt_execute($st);
}

/* ---------------- cron: generation + sending ---------------- */
function lifecycle_generate(&$log){
  $l = mailer_db(); if (!$l) return;
  // Abandoned carts: active, not yet reminded, idle > 2h
  $n = 0;
  $q = @mysqli_query($l, "select * from m_carts where status='active' and reminded=0 and updated_at < (now() - interval 2 hour) limit 100");
  if ($q) while ($c = mysqli_fetch_assoc($q)) {
    $items = json_decode($c['items_json'], true) ?: [];
    if (queue_abandoned($c['email'], $c['name'], $items, (float)$c['subtotal'], $c['id'])) $n++;
    $up = mysqli_prepare($l, "update m_carts set reminded=1, status='emailed' where id=?");
    mysqli_stmt_bind_param($up, 'i', $c['id']); @mysqli_stmt_execute($up);
  }
  $log[] = "abandoned-cart queued: $n";

  // Post-purchase review requests: orders shipped 5-21 days ago (likely delivered).
  // One ask per order (deduped on ref). D2C orders only, so safe to run always.
  $rv = 0;
  $q = @mysqli_query($l, "select o.id, o.ref, o.email, o.name,
        (select oi.name from m_order_items oi where oi.order_id=o.id and oi.name<>'' order by oi.price desc limit 1) item,
        (select oi.product_id from m_order_items oi where oi.order_id=o.id and oi.name<>'' order by oi.price desc limit 1) pid
        from m_orders o
        where o.email like '%@%' and o.shipped_at is not null
          and o.shipped_at between (now() - interval 21 day) and (now() - interval 5 day)
        order by o.shipped_at desc limit 50");
  if ($q) while ($row = mysqli_fetch_assoc($q)) {
    $what = ($row['item'] !== null && $row['item'] !== '') ? $row['item'] : 'your Upward order';
    if (queue_review_request($row['email'], $row['name'], $what, (int)$row['pid'], $row['ref'])) $rv++;
  }
  $log[] = "review-request queued: $rv";

  if (getenv('LIFECYCLE_SCANS') !== '1') { $log[] = "scan flows (replenishment/win-back): OFF (set LIFECYCLE_SCANS=1 to enable)"; return; }
  // Win-back: customers inactive (no login) and registered > 60d ago. Capped, deduped per month.
  $w = 0;
  $q = @mysqli_query($l, "select email, first_name from guest_registration
        where email like '%@%' and user_status='0'
        and (current_login_date='' or current_login_date is null)
        and registration_date < (now() - interval 60 day) limit 25");
  if ($q) while ($r = mysqli_fetch_assoc($q)) { if (queue_winback($r['email'], $r['first_name'])) $w++; }
  $log[] = "win-back queued: $w";
  // Replenishment: one-time buyers ~30 days out from their LATEST order (a typical 30-day
  // supply) who haven't reordered and aren't on Subscribe & Save (those auto-ship already).
  // 28–45d window gives a generous catch range; deduped to one reminder per order ref.
  $r = 0;
  $q = @mysqli_query($l, "select o.id, o.ref, o.email, o.name,
        (select oi.name from m_order_items oi where oi.order_id=o.id and oi.name<>'' order by oi.price desc limit 1) as item
        from m_orders o
        where o.email like '%@%' and o.is_subscription=0
          and o.created_at between (now() - interval 45 day) and (now() - interval 28 day)
          and not exists (select 1 from m_orders o2 where o2.email=o.email and o2.created_at > o.created_at)
        order by o.created_at desc limit 50");
  if ($q) while ($row = mysqli_fetch_assoc($q)) {
    $what = ($row['item'] !== null && $row['item'] !== '') ? $row['item'] : 'your Upward routine';
    if (queue_replenishment($row['email'], $row['name'], $what, $row['ref'])) $r++;
  }
  $log[] = "replenishment queued: $r";

  // Birthdays: customers whose dob (month+day) lands 5 days from now get a gift code.
  // Deduped per email per year. Self-seeds the BIRTHDAY15 promo so the code always works.
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_promos (id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) NOT NULL, kind VARCHAR(12) DEFAULT 'percent', value INT DEFAULT 0, label VARCHAR(160) DEFAULT '', min_subtotal DECIMAL(10,2) DEFAULT 0, active TINYINT DEFAULT 1, starts_at DATETIME NULL, ends_at DATETIME NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_code(code)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  @mysqli_query($l, "INSERT IGNORE INTO m_promos (code,kind,value,label,active) VALUES ('BIRTHDAY15','percent',15,'',1)");
  $b = 0; $yr = date('Y');
  $q = @mysqli_query($l, "select email, first_name from guest_registration
        where email like '%@%' and dob is not null and dob<>'' and dob<>'0000-00-00'
          and STR_TO_DATE(dob,'%Y-%m-%d') is not null
          and MONTH(STR_TO_DATE(dob,'%Y-%m-%d')) = MONTH(CURDATE() + INTERVAL 5 DAY)
          and DAY(STR_TO_DATE(dob,'%Y-%m-%d'))   = DAY(CURDATE() + INTERVAL 5 DAY)
        limit 200");
  if ($q) while ($row = mysqli_fetch_assoc($q)) { if (queue_birthday($row['email'], $row['first_name'], 'BIRTHDAY15', $yr)) $b++; }
  $log[] = "birthday queued: $b";
}

function mail_process_queue($limit=50, &$log=null){
  $l = mailer_db(); if (!$l) { if(is_array($log)) $log[]='no DB'; return [0,0,0]; }
  $sent=0; $fail=0; $held=0;
  $limit = max(1, min(100, (int)$limit));
  @mysqli_query($l, "update m_email_queue set status='queued', claimed_at=null where status='processing' and claimed_at < now() - interval 15 minute");
  for ($i=0; $i<$limit; $i++) {
    @mysqli_begin_transaction($l);
    $q = @mysqli_query($l, "select * from m_email_queue where status='queued' and (scheduled_at is null or scheduled_at <= now()) order by id asc limit 1 for update skip locked");
    $m = $q ? mysqli_fetch_assoc($q) : null;
    if (!$m) { @mysqli_commit($l); break; }
    $claim = mysqli_prepare($l, "update m_email_queue set status='processing', claimed_at=now() where id=? and status='queued'");
    mysqli_stmt_bind_param($claim, 'i', $m['id']); @mysqli_stmt_execute($claim);
    if (mysqli_stmt_affected_rows($claim) !== 1) { @mysqli_rollback($l); continue; }
    @mysqli_commit($l);

    /* Consent is rechecked at delivery time so an opt-out cancels already
       queued marketing. Transactional messages remain deliverable. */
    if (!mail_is_transactional($m['flow']) && !consent_ok($m['to_email'])) {
      $st = mysqli_prepare($l, "update m_email_queue set status='suppressed', error='recipient has no active consent', claimed_at=null where id=? and status='processing'");
      mysqli_stmt_bind_param($st, 'i', $m['id']); @mysqli_stmt_execute($st);
      $held++;
      continue;
    }

    list($ok, $idOrErr) = resend_send($m['to_email'], $m['to_name'], $m['subject'], $m['html']);
    if ($ok) {
      $st = mysqli_prepare($l, "update m_email_queue set status='sent', provider_id=?, sent_at=now(), attempts=attempts+1, claimed_at=null where id=? and status='processing'");
      mysqli_stmt_bind_param($st, 'si', $idOrErr, $m['id']); @mysqli_stmt_execute($st); $sent++;
    } elseif ($idOrErr === 'NO_KEY') {
      $st = mysqli_prepare($l, "update m_email_queue set status='queued', claimed_at=null where id=? and status='processing'");
      mysqli_stmt_bind_param($st, 'i', $m['id']); @mysqli_stmt_execute($st);
      $held++;
      break;
    } else {
      $att = (int)$m['attempts'] + 1; $status = $att >= 4 ? 'failed' : 'queued';
      $delay = min(360, 5 * (2 ** max(0, $att - 1)));
      $st = mysqli_prepare($l, "update m_email_queue set status=?, attempts=?, error=?, scheduled_at=date_add(now(), interval ? minute), claimed_at=null where id=? and status='processing'");
      mysqli_stmt_bind_param($st, 'sisii', $status, $att, $idOrErr, $delay, $m['id']); @mysqli_stmt_execute($st); $fail++;
    }
  }
  if (is_array($log)) $log[] = "queue: sent=$sent failed=$fail held(no key)=$held";
  return [$sent, $fail, $held];
}
