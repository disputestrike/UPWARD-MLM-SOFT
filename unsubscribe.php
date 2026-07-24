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
  <style>
    :root{color-scheme:light}*{box-sizing:border-box}body{margin:0;background:#f4eee2;color:#1d2a23;font:16px/1.6 Arial,sans-serif}
    main{min-height:100vh;display:grid;place-items:center;padding:24px}.card{width:min(560px,100%);background:#fffdf8;border:1px solid #e3dac8;border-radius:22px;padding:42px;text-align:center;box-shadow:0 18px 50px rgba(29,42,35,.08)}
    .mark{font:700 20px Georgia,serif;letter-spacing:.08em}h1{font:400 34px/1.15 Georgia,serif;margin:28px 0 12px}p{color:#626c65;margin:0 0 24px}
    button,a{display:inline-block;border:0;border-radius:999px;padding:13px 24px;background:#175c43;color:#fff;text-decoration:none;font-weight:700;cursor:pointer}
    a.secondary{background:transparent;color:#175c43;border:1px solid #175c43}
  </style>
</head>
<body><main><section class="card">
  <div class="mark">&#9650; UPWARD</div>
  <?php if (!$valid): ?>
    <h1>Link not recognized</h1>
    <p>Use the unsubscribe link in a recent Upward email.</p>
    <a class="secondary" href="/">Return to Upward</a>
  <?php elseif ($done): ?>
    <h1>You are unsubscribed</h1>
    <p><?= esc($email) ?> will no longer receive marketing email. Essential account and order messages are unaffected.</p>
    <a class="secondary" href="/">Return to Upward</a>
  <?php else: ?>
    <h1>Stop marketing email?</h1>
    <p>Confirm that <?= esc($email) ?> should no longer receive Upward marketing email.</p>
    <form method="post">
      <input type="hidden" name="e" value="<?= esc($email) ?>">
      <input type="hidden" name="t" value="<?= esc($token) ?>">
      <button type="submit">Unsubscribe</button>
    </form>
  <?php endif; ?>
</section></main></body></html>
