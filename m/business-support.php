<?php
declare(strict_types=1);
$PTITLE = 'Support';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$personRef = (string)$person['person_ref'];
$memberId = (string)$person['legacy_distributor_id'];
$settings = support_settings();
$error = '';
$values = ['category' => '', 'subject' => '', 'body' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = ['category' => (string)($_POST['category'] ?? ''), 'subject' => (string)($_POST['subject'] ?? ''), 'body' => (string)($_POST['body'] ?? '')];
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif (!rate_limit('support-open:'.$personRef, 10, 3600)) {
        $error = 'You have opened several tickets in the last hour. Please add to an existing ticket or try again later.';
    } else {
        $attachment = null;
        if (support_upload_present($_FILES['attachment'] ?? null)) {
            [$stored, $attachment] = support_store_upload($db, $_FILES['attachment'], 'ticket', $personRef, $personRef);
            if (!$stored) { $error = (string)$attachment; $attachment = null; }
        }
        if ($error === '') {
            $result = support_ticket_open($db, $personRef, $values['category'], $values['subject'], $values['body'], $attachment);
            if ($result['ok']) {
                header('Location: /m/business-support-ticket.php?ref='.rawurlencode((string)$result['ticket_ref']).'&opened=1');
                exit;
            }
            $error = $result['message'];
            if ($attachment) support_file_discard($db, $attachment);
        }
    }
}

$tickets = support_tickets_for_person($db, $personRef, 100);
$statusLabel = ['open' => 'With support', 'answered' => 'Support replied', 'closed' => 'Closed'];
$unread = announcements_unread_count($db, $person);
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo support_business_styles();
?>
<main class="biz"><div class="wrap">
  <div class="biz-hero"><div><div class="eyebrow">Upward Business Center</div><h1>Support</h1><p>Ask our support team about orders, payments, commissions or your account. We reply here and by email.</p></div></div>
  <?= support_business_nav('support', $unread) ?>
  <?php if ($error): ?><div class="sup-err" role="alert"><?= esc($error) ?></div><?php endif; ?>
  <div class="biz-panels">
    <section class="biz-panel"><h2>Your tickets</h2>
      <?php if (!$tickets): ?><p class="biz-empty">You have not opened a ticket yet.</p>
      <?php else: ?>
        <table class="biz-table"><thead><tr><th>Ticket</th><th>Status</th><th class="biz-r">Updated</th></tr></thead><tbody>
          <?php foreach ($tickets as $ticket): ?>
            <tr>
              <td><a href="/m/business-support-ticket.php?ref=<?= esc(rawurlencode((string)$ticket['ticket_ref'])) ?>"><?= esc($ticket['subject']) ?></a><br><small><?= esc($ticket['ticket_ref']) ?> &middot; <?= esc($ticket['category']) ?></small></td>
              <td><span class="biz-pill"><?= esc($statusLabel[$ticket['status']] ?? $ticket['status']) ?></span></td>
              <td class="biz-r"><?= esc(date('M j, Y', strtotime((string)$ticket['last_reply_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody></table>
      <?php endif; ?>
    </section>
    <section class="biz-panel"><h2>Open a ticket</h2>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <label class="field"><span>Category</span><select name="category" required><option value="">Choose a category</option>
          <?php foreach ($settings['ticket_categories'] as $category): ?><option<?= $values['category'] === $category ? ' selected' : '' ?>><?= esc($category) ?></option><?php endforeach; ?>
        </select></label>
        <label class="field"><span>Subject</span><input name="subject" maxlength="160" required value="<?= esc($values['subject']) ?>"></label>
        <label class="field"><span>How can we help?</span><textarea name="body" rows="6" maxlength="5000" required><?= esc($values['body']) ?></textarea><small>Include an order number or payout reference if it is about one.</small></label>
        <label class="field"><span>Attachment (optional)</span><input type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf"><small>JPEG, PNG, WebP or PDF, up to <?= (int)$settings['attachment_max_mb'] ?> MB. Only you and our support team can open it.</small></label>
        <button class="btn btn-teal">Send to support</button>
      </form>
    </section>
  </div>
  <p style="margin-top:24px"><a href="/m/distributor.php" style="color:var(--muted)">Back to Business Center</a> &nbsp;&middot;&nbsp; Member <?= esc($memberId) ?></p>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
