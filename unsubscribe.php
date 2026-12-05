<?php
require __DIR__.'/m/inc/mailer.php';

$email = email_normalize($_REQUEST['e'] ?? '');
$token = (string)($_REQUEST['t'] ?? '');
$valid = $email !== '' && $token !== '' && hash_equals(unsub_token($email), $token);
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
  $done = consent_record($email, false, 'unsubscribe_link');
  if (!$done) $done = suppress_email($email, 'recipient_request', 'unsubscribe_link');
}

$support = function_exists('company_setting') ? trim((string)company_setting('support_email')) : '';
$masked = $email !== '' ? email_mask($email) : '';

http_response_code($valid ? 200 : 400);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Unsubscribe · Upward</title>
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
  <style>
    :root{color-scheme:light}*{box-sizing:border-box}
    body{margin:0;background:#faf6ee;color:#2f2208;font:16px/1.6 'DM Sans',Helvetica,Arial,sans-serif}
    .band{background:#3b2a0a;border-top:4px solid #ecd27a;padding:16px 24px}
    .band a{display:inline-flex;align-items:center;gap:10px;color:#fff;text-decoration:none;font-weight:700;font-size:17px;letter-spacing:.2em}
    .band svg{width:24px;height:24px;color:#ecd27a}
    main{display:grid;place-items:center;padding:48px 20px}
    .card{width:min(560px,100%);background:#fff;border:1px solid #e8dfca;border-radius:12px;padding:40px 32px;text-align:center}
    h1{font-weight:700;font-size:28px;line-height:1.2;color:#3b2a0a;margin:0 0 14px}
    p{color:#2f2208;margin:0 0 24px}
    p a{color:#8a6420}
    .btn{display:inline-block;border:0;border-radius:999px;padding:14px 28px;background:#3b2a0a;color:#fff;text-decoration:none;font:600 15px 'DM Sans',Helvetica,Arial,sans-serif;cursor:pointer}
    .btn.secondary{background:transparent;color:#3b2a0a;border:1px solid #3b2a0a}
  </style>
</head>
<body>
<header class="band"><a href="/m/index.php" aria-label="Upward home">
  <svg viewBox="0 0 40 40" aria-hidden="true">
    <g stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
      <line x1="20" y1="3.5" x2="20" y2="9"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(30 20 20)"/>
      <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(60 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(90 20 20)"/>
      <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(120 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(150 20 20)"/>
      <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(180 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(210 20 20)"/>
      <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(240 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(270 20 20)"/>
      <line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(300 20 20)"/><line x1="20" y1="3.5" x2="20" y2="9" transform="rotate(330 20 20)"/>
    </g>
    <circle cx="20" cy="20" r="5.6" fill="currentColor"/>
  </svg>
  <span>UPWARD</span>
</a></header>
<main><section class="card">
  <?php if (!$valid): ?>
    <h1>That link did not work</h1>
    <p>The unsubscribe link is incomplete or has expired. Reply to any Upward email<?= $support !== '' ? ' or write to <a href="mailto:'.esc($support).'">'.esc($support).'</a>' : '' ?> and we will take you off the list.</p>
    <a class="btn secondary" href="/m/index.php">Back to Upward</a>
  <?php elseif ($done): ?>
    <h1>You are unsubscribed</h1>
    <p>We will not send marketing email to <?= esc($masked) ?> again. Order and account emails will still reach you.</p>
    <a class="btn secondary" href="/m/index.php">Back to Upward</a>
  <?php else: ?>
    <h1>Stop marketing email?</h1>
    <p>Confirm and we will stop sending marketing email to <?= esc($masked) ?>. Order and account emails will still reach you.</p>
    <form method="post">
      <input type="hidden" name="e" value="<?= esc($email) ?>">
      <input type="hidden" name="t" value="<?= esc($token) ?>">
      <button class="btn" type="submit">Unsubscribe</button>
    </form>
  <?php endif; ?>
</section></main>
</body></html>
