<?php
/* Admin broadcast — compose and send a one-off email blast to an audience.
   Queues to m_email_queue (honours suppression + dedupe); the cron worker sends them. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/mailer.php';
admin_guard();

$audiences = ['all'=>'Everyone','customers'=>'Customers','leads'=>'Email leads','subscribers'=>'Active subscribers'];
$msg = ''; $msgClass = 'ok';
$f = ['audience'=>'customers','subject'=>'','body'=>'','test_email'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach ($f as $k=>$v) $f[$k] = trim($_POST[$k] ?? $v);
  if (getenv('BROADCASTS_ENABLED') !== '1' || !marketing_program_approved('broadcast', 'v1')) { $msg = 'Broadcasts are disabled. Approve broadcast_v1 and enable the broadcast gate first.'; $msgClass = 'bad'; }
  elseif (!csrf_ok($_POST['csrf'] ?? '')) { $msg = 'Session expired — please retry.'; $msgClass = 'bad'; }
  elseif ($f['subject'] === '' || $f['body'] === '') { $msg = 'Add a subject and a message.'; $msgClass = 'bad'; }
  else {
    $which = isset($audiences[$f['audience']]) ? $f['audience'] : 'customers';
    $bodyHtml = (strpos($f['body'], '<') !== false)
      ? $f['body']                                                   // admin pasted HTML
      : '<p style="margin:0 0 14px">'.nl2br(esc($f['body'])).'</p>'; // plain text -> paragraphs
    if (!empty($_POST['send_test'])) {
      $te = strtolower($f['test_email']);
      if (!filter_var($te, FILTER_VALIDATE_EMAIL)) { $msg = 'Enter a valid test email.'; $msgClass = 'bad'; }
      else {
        $html = email_layout($f['subject'], $bodyHtml, null);
        $queued = mail_enqueue($te, 'Test', 'broadcast', '[TEST] '.$f['subject'], $html, 'bctest:'.$te.':'.substr(hash('sha256', $f['subject'].$f['body']), 0, 12));
        $msg = $queued
          ? 'Test email queued. It sends when the independently enabled email worker runs.'
          : 'Test not queued. The address must have active marketing consent and all email gates must be approved.';
        if (!$queued) $msgClass = 'bad';
      }
    } else {
      $tag = date('Ymd').'-'.substr(md5($f['subject'].$f['body']), 0, 8);
      list($q, $total) = mail_broadcast($which, $f['subject'], $bodyHtml, $tag);
      $msg = "Broadcast queued to <b>$q</b> of $total ".$audiences[$which]." (opt-outs &amp; duplicates skipped). They send as the email worker runs.";
    }
  }
}
$counts = []; foreach ($audiences as $k=>$v) $counts[$k] = broadcast_count($k);
$csrf = csrf_token();
admin_head('Broadcast', 'broadcast');
admin_pagehead('Email broadcast', 'Compose a one-off blast. Sends through the email queue — opt-outs are always skipped.');
if ($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.$msg.'</div>';
?>
<div class="adm-panel adm-form">
  <form method="post" action="/m/admin/broadcast.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
    <div class="field-row">
      <label class="field"><span>Audience</span>
        <select name="audience">
          <?php foreach ($audiences as $k=>$v): ?><option value="<?= $k ?>" <?= $f['audience']===$k?'selected':'' ?>><?= esc($v) ?> (<?= (int)$counts[$k] ?>)</option><?php endforeach; ?>
        </select></label>
      <label class="field"><span>Subject</span><input type="text" name="subject" value="<?= esc($f['subject']) ?>" placeholder="New drop: meet our Calm gummies" required></label>
    </div>
    <label class="field"><span>Message <span class="adm-muted">(plain text or paste HTML; an Upward header, footer &amp; unsubscribe link are added automatically)</span></span>
      <textarea name="body" rows="11" placeholder="Hi there,&#10;&#10;We just launched...&#10;&#10;Shop now: https://..." required><?= esc($f['body']) ?></textarea></label>
    <div class="field-row" style="align-items:end">
      <label class="field"><span>Send a test first (optional)</span><input type="email" name="test_email" value="<?= esc($f['test_email']) ?>" placeholder="you@example.com"></label>
      <div class="adm-form-actions" style="display:flex;gap:.6rem">
        <button class="btn btn-out" type="submit" name="send_test" value="1">Send test</button>
        <button class="btn" type="submit" onclick="return confirm('Send this broadcast to the selected audience?')">Send broadcast</button>
      </div>
    </div>
  </form>
  <p class="adm-muted" style="margin-top:14px;font-size:.85rem">&#9888; Nothing actually sends until <code>RESEND_API_KEY</code> is set and the email worker runs. Broadcasts are queued and de-duplicated, so re-submitting the same message won&rsquo;t double-send.</p>
</div>
<?php admin_foot(); ?>
