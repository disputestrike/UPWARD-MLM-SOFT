<?php
/* Abandoned checkout. The checkout page posts here once the shopper has typed their email and ticked "Email me offers"
   (m/checkout.php). With that tick the address is kept as a lead, its marketing consent is recorded, and the bag is saved
   for it (snapshot_cart_if_known() in inc/mailer.php), so the abandoned-bag reminders can bring them back. Without the
   tick nothing is saved. Unticking, or changing the address, takes back what this page saved in this visit: that bag
   gets no reminders, and a consent this page recorded is withdrawn. It takes the visitor's own session token, like the
   email sign-up, and one network address may save 30 times an hour (an untick is never refused). */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
@ini_set('display_errors', '0');
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/mailer.php';
public_storefront_guard();

$reply = static function (int $status, array $body): void {
  http_response_code($status);
  echo json_encode($body, JSON_UNESCAPED_SLASHES);
  exit;
};
if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') $reply(405, ['ok' => false]);
if (!csrf_ok((string)($_POST['csrf'] ?? ''))) $reply(403, ['ok' => false, 'error' => 'Please reload the page and try again.']);
$email = email_normalize($_POST['email'] ?? '');
$consent = (string)($_POST['marketing_consent'] ?? '') === '1';
if ($email === '') $reply(422, ['ok' => false, 'error' => 'Please enter a valid email address.']);
$l = db();
if (!$l) $reply(503, ['ok' => false]);

/* Take back what this page saved for an address in this visit: its bag gets no reminders, and a consent this page
   recorded (the address had none before) is withdrawn. Anything the person agreed to elsewhere stays as it was. */
$takeBack = static function (array $mine) use ($l): void {
  $was = email_normalize($mine['email'] ?? '');
  if ($was === '') return;
  $st = mysqli_prepare($l, "UPDATE m_carts SET status='withdrawn' WHERE email=? AND status IN ('active','emailed')");
  if ($st) { mysqli_stmt_bind_param($st, 's', $was); mysqli_stmt_execute($st); }
  if (!empty($mine['granted'])) consent_record($was, false, 'checkout_untick');
};
$mine = is_array($_SESSION['m_bag_saved'] ?? null) ? $_SESSION['m_bag_saved'] : [];

if (!$consent) {
  if (($mine['email'] ?? '') === $email) { $takeBack($mine); unset($_SESSION['m_bag_saved']); }
  $reply(200, ['ok' => true, 'saved' => false]);
}
/* Only saves are throttled. A withdrawal (above) acts only on what this visit saved and is never refused, so an untick
   always takes effect even when many shoppers share one network address. */
if (!rate_limit(rate_key('save_bag'), 30, 3600)) $reply(429, ['ok' => false, 'error' => 'Please try again in a little while.']);
if (disposable_email($email)) $reply(422, ['ok' => false, 'error' => 'Please use a permanent email address.']);
if (empty($_SESSION['mcart'])) $reply(200, ['ok' => true, 'saved' => false]);   /* nothing to save, so nothing is recorded */
/* a corrected address: the one saved before it (a typo, most often) gets nothing */
if ($mine && ($mine['email'] ?? '') !== $email) { $takeBack($mine); $mine = []; }

$had = consent_ok($email);
$attr = function_exists('attribution') ? attribution() : [];
$aSource = substr((string)($attr['source'] ?? ''), 0, 120); $aMedium = substr((string)($attr['medium'] ?? ''), 0, 120); $aCampaign = substr((string)($attr['campaign'] ?? ''), 0, 120);
$aRef = substr((string)($attr['referrer'] ?? ''), 0, 300); $aLanding = substr((string)($attr['landing'] ?? ''), 0, 200);
/* the first touch is kept: an address we already had keeps where it first came from */
$st = mysqli_prepare($l, "INSERT INTO m_leads (email,source,code,utm_source,utm_medium,utm_campaign,referrer,landing,created_at,updated_at)
  VALUES (?,'checkout','',?,?,?,?,?,NOW(),NOW())
  ON DUPLICATE KEY UPDATE updated_at=NOW()");
if (!$st) $reply(503, ['ok' => false]);
mysqli_stmt_bind_param($st, 'ssssss', $email, $aSource, $aMedium, $aCampaign, $aRef, $aLanding);
if (!mysqli_stmt_execute($st)) $reply(503, ['ok' => false]);
if (mysqli_stmt_affected_rows($st) === 1) { attribution_save_click_ids($l, 'm_leads', 'email', $email, $attr); attribution_save_lead_content($l, $email, $attr); }
if (!$had && !consent_record($email, true, 'checkout_email')) $reply(503, ['ok' => false]);
crm_sync_contact($email, '', 'checkout', 'lead');
$saved = snapshot_cart_if_known($email);
$_SESSION['m_lead_email'] = $email;
$_SESSION['m_bag_saved'] = ['email' => $email, 'granted' => !$had || !empty($mine['granted'])];
$reply(200, ['ok' => true, 'saved' => (bool)$saved]);
