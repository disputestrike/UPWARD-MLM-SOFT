<?php
declare(strict_types=1);
$PTITLE = 'Support ticket';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$personRef = (string)$person['person_ref'];
$settings = support_settings();
$ref = (string)($_GET['ref'] ?? ($_POST['ref'] ?? ''));
$ticket = $ref !== '' ? support_ticket_get($db, $ref, $personRef) : null;
$message = isset($_GET['opened']) && $ticket ? 'Ticket '.$ticket['ticket_ref'].' is open. We have emailed you a copy and will reply here.' : '';
$error = '';

if ($ticket && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = (string)($_POST['act'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif (!rate_limit('support-reply:'.$personRef, 40, 3600)) {
        $error = 'Too many messages in the last hour. Please try again later.';
    } elseif ($act === 'reply') {
        $attachment = null;
        if (support_upload_present($_FILES['attachment'] ?? null)) {
            [$stored, $attachment] = support_store_upload($db, $_FILES['attachment'], 'ticket', $personRef, $personRef);
            if (!$stored) { $error = (string)$attachment; $attachment = null; }
        }
        if ($error === '') {
            $result = support_ticket_reply($db, (string)$ticket['ticket_ref'], 'member', $personRef, (string)($_POST['body'] ?? ''), false, $attachment);
            if ($result['ok']) $message = 'Your reply was sent to our support team.';
            else { $error = $result['message']; if ($attachment) support_file_discard($db, $attachment); }
        }
    } elseif ($act === 'close') {
        $result = support_ticket_close($db, (string)$ticket['ticket_ref'], 'member', $personRef);
        if ($result['ok']) $message = 'Ticket closed. Thank you.'; else $error = $result['message'];
    } elseif ($act === 'reopen') {
        $result = support_ticket_reopen($db, (string)$ticket['ticket_ref'], 'member', $personRef, (string)($_POST['reason'] ?? ''));
        if ($result['ok']) $message = 'Ticket reopened. Our support team will reply here.'; else $error = $result['message'];
    } else {
        $error = 'Unknown action.';
    }
    $ticket = support_ticket_get($db, (string)$ticket['ticket_ref'], $personRef);
}

$statusLabel = ['open' => 'With support', 'answered' => 'Support replied', 'closed' => 'Closed'];
$unread = announcements_unread_count($db, $person);
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo support_business_styles();
?>
<main class="biz"><div class="wrap">
<?php if (!$ticket): ?>
  <div class="biz-hero"><div><div class="eyebrow">Upward Business Center</div><h1>Ticket not found</h1><p>This ticket does not exist or belongs to another account.</p></div></div>
  <?= support_business_nav('support', $unread) ?>
<?php else:
  $messages = support_ticket_messages($db, (int)$ticket['id'], false);
  $canReopen = $ticket['status'] === 'closed' && support_ticket_reopen_allowed($db, (int)$ticket['id']); ?>
  <div class="biz-hero"><div><div class="eyebrow">Ticket <?= esc($ticket['ticket_ref']) ?> &middot; <?= esc($ticket['category']) ?></div><h1><?= esc($ticket['subject']) ?></h1><p><span class="biz-pill"><?= esc($statusLabel[$ticket['status']] ?? $ticket['status']) ?></span> Opened <?= esc(date('M j, Y', strtotime((string)$ticket['created_at']))) ?></p></div></div>
  <?= support_business_nav('support', $unread) ?>
  <?php if ($message): ?><div class="biz-welcome"><?= esc($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="sup-err" role="alert"><?= esc($error) ?></div><?php endif; ?>
  <section class="biz-panel" style="margin-bottom:18px"><h2>Conversation</h2>
    <?php foreach ($messages as $entry): $who = $entry['author_type'] === 'member' ? 'You' : ($entry['author_type'] === 'staff' ? 'Upward support' : 'Update'); ?>
      <div class="sup-msg <?= esc($entry['author_type']) ?>"><header><?= esc($who) ?> &middot; <?= esc(date('M j, Y H:i', strtotime((string)$entry['created_at']))) ?></header><div class="sup-body"><?= esc($entry['body']) ?></div>
        <?php if (!empty($entry['file_ref'])): ?><div style="margin-top:8px"><a href="/m/business-support-file.php?ref=<?= esc(rawurlencode((string)$entry['file_ref'])) ?>" target="_blank" rel="noopener">Attachment: <?= esc($entry['original_name'] ?: $entry['file_ref']) ?></a></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </section>
  <?php if ($ticket['status'] !== 'closed'): ?>
    <div class="biz-panels">
      <section class="biz-panel"><h2>Reply</h2>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="reply"><input type="hidden" name="ref" value="<?= esc($ticket['ticket_ref']) ?>">
          <label class="field"><span>Your message</span><textarea name="body" rows="5" maxlength="5000" required></textarea></label>
          <label class="field"><span>Attachment (optional)</span><input type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf"><small>JPEG, PNG, WebP or PDF, up to <?= (int)$settings['attachment_max_mb'] ?> MB.</small></label>
          <button class="btn btn-teal">Send reply</button>
        </form>
      </section>
      <section class="biz-panel"><h2>Problem solved?</h2><p class="biz-empty">Close the ticket when you no longer need help.<?= $settings['ticket_reopen_days'] > 0 ? ' You can reopen it within '.(int)$settings['ticket_reopen_days'].' days.' : '' ?></p>
        <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="close"><input type="hidden" name="ref" value="<?= esc($ticket['ticket_ref']) ?>"><button class="btn btn-out">Close ticket</button></form>
      </section>
    </div>
  <?php elseif ($canReopen): ?>
    <section class="biz-panel"><h2>Still need help?</h2>
      <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="reopen"><input type="hidden" name="ref" value="<?= esc($ticket['ticket_ref']) ?>">
        <label class="field"><span>Tell us what is still wrong</span><textarea name="reason" rows="4" maxlength="2000" required minlength="5"></textarea></label>
        <button class="btn btn-teal">Reopen ticket</button></form>
    </section>
  <?php else: ?>
    <section class="biz-panel"><p class="biz-empty">This ticket is closed. <a href="/m/business-support.php">Open a new ticket</a> if you need more help.</p></section>
  <?php endif; ?>
<?php endif; ?>
  <p style="margin-top:24px"><a href="/m/business-support.php" style="color:var(--muted)">All your tickets</a></p>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
