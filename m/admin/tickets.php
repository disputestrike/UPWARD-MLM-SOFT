<?php
require_once __DIR__.'/inc.php'; admin_guard();
/* Support tickets: queue with filters and assignment, threaded replies with private
   attachments and internal notes, close / reopen. Settings (admin role only) at the bottom. */
if (!admin_role_allows(['support', 'admin'])) { http_response_code(403); exit('Support or admin role required.'); }
$db = db();
$operator = admin_operator_id();
$role = admin_operator_role();
$isAdmin = $role === 'admin';
$settings = support_settings();

/* Private attachment viewer: ticket files only, for support and admin. */
if (isset($_GET['file'])) {
    $file = support_file_by_ref($db, (string)$_GET['file']);
    if (!$file || !support_file_staff_can_view($file, $role) || !support_person_visible($db, (string)$file['person_ref'])) { http_response_code(404); exit('File not found.'); }
    support_file_send($file);
}

$msg = '';
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = (string)($_POST['act'] ?? '');
    $ref = (string)($_POST['ref'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please retry.';
    } elseif ($ref !== '' && !support_ticket_visible($db, $ref)) {
        $error = 'Ticket not found.';
    } elseif ($act === 'reply') {
        $ticket = support_ticket_get($db, $ref);
        $internal = !empty($_POST['internal']);
        $attachment = null;
        if (!$ticket) {
            $error = 'Ticket not found.';
        } elseif (support_upload_present($_FILES['attachment'] ?? null)) {
            [$stored, $attachment] = support_store_upload($db, $_FILES['attachment'], 'ticket', (string)$ticket['person_ref'], 'staff:'.$operator);
            if (!$stored) { $error = (string)$attachment; $attachment = null; }
        }
        if ($error === '') {
            $result = support_ticket_reply($db, $ref, 'staff', $operator, (string)($_POST['body'] ?? ''), $internal, $attachment);
            if ($result['ok']) $msg = $result['message'];
            else { $error = $result['message']; if ($attachment) support_file_discard($db, $attachment); }
        }
    } elseif ($act === 'assign') {
        $result = support_ticket_assign($db, $ref, (string)($_POST['assignee'] ?? ''), (string)($_POST['priority'] ?? 'normal'), $operator);
        if ($result['ok']) $msg = $result['message']; else $error = $result['message'];
    } elseif ($act === 'close') {
        $result = support_ticket_close($db, $ref, 'staff', $operator, (string)($_POST['note'] ?? ''));
        if ($result['ok']) $msg = $result['message']; else $error = $result['message'];
    } elseif ($act === 'reopen') {
        $result = support_ticket_reopen($db, $ref, 'staff', $operator, (string)($_POST['reason'] ?? ''));
        if ($result['ok']) $msg = $result['message']; else $error = $result['message'];
    } elseif ($act === 'settings') {
        if (!$isAdmin) {
            $error = 'Only the admin role can change support settings.';
        } else {
            $result = support_settings_save($db, [
                'ticket_categories' => (string)($_POST['ticket_categories'] ?? ''),
                'attachment_max_mb' => (string)($_POST['attachment_max_mb'] ?? ''),
                'ticket_reopen_days' => (string)($_POST['ticket_reopen_days'] ?? ''),
                'ticket_auto_close_days' => (string)($_POST['ticket_auto_close_days'] ?? ''),
            ], $operator, (string)($_POST['reason'] ?? ''));
            if ($result['ok']) $msg = $result['message']; else $error = $result['message'];
            $settings = support_settings();
        }
    } else {
        $error = 'Unknown action.';
    }
}

$staff = array_values(array_filter(admin_operators(), static fn($o) => in_array((string)$o['role'], ['support', 'admin'], true)));
$when = static fn($value) => $value ? esc(date('M j, Y H:i', strtotime((string)$value))) : '&mdash;';
$authorLabel = static function (array $message) {
    if ($message['author_type'] === 'member') return 'Brand Partner';
    if ($message['author_type'] === 'system') return 'System';
    return 'Support · '.(string)$message['author_id'];
};
$viewRef = (string)($_GET['ref'] ?? ($_POST['ref'] ?? ''));
$ticket = $viewRef !== '' ? support_ticket_get($db, $viewRef) : null;
if ($ticket && !support_person_visible($db, (string)$ticket['person_ref'])) $ticket = null;

admin_head('Support tickets', 'tickets');
if ($ticket) {
    $person = support_person($db, (string)$ticket['person_ref']);
    $messages = support_ticket_messages($db, (int)$ticket['id'], true);
    $audit = support_audit_for($db, 'ticket', (int)$ticket['id'], 30);
    $others = array_filter(support_tickets_for_person($db, (string)$ticket['person_ref'], 11), static fn($t) => $t['ticket_ref'] !== $ticket['ticket_ref']);
    admin_pagehead('Ticket '.$ticket['ticket_ref'], (string)$ticket['subject']);
    if ($msg) echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>';
    if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
    ?>
    <p><a class="adm-link" href="/m/admin/tickets.php">&larr; Back to the queue</a></p>
    <div class="adm-cols">
      <div class="adm-panel">
        <div class="adm-panel-h">Conversation</div>
        <?php foreach ($messages as $message): ?>
          <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;margin-bottom:10px;<?= $message['is_internal'] ? 'background:#fff8e6;border-style:dashed' : ($message['author_type'] === 'system' ? 'background:transparent' : 'background:#fff') ?>">
            <div class="adm-muted" style="font-size:.78rem;margin-bottom:6px"><?= esc($authorLabel($message)) ?> &middot; <?= $when($message['created_at']) ?><?= $message['is_internal'] ? ' &middot; <b>Internal note (not shown to the Brand Partner)</b>' : '' ?></div>
            <div style="white-space:pre-wrap;overflow-wrap:anywhere"><?= esc($message['body']) ?></div>
            <?php if (!empty($message['file_ref'])): ?><div style="margin-top:8px"><a class="adm-link" href="/m/admin/tickets.php?file=<?= esc(rawurlencode((string)$message['file_ref'])) ?>" target="_blank" rel="noopener">Attachment: <?= esc($message['original_name'] ?: $message['file_ref']) ?></a></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <form method="post" enctype="multipart/form-data" class="adm-form" style="margin-top:14px">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="reply"><input type="hidden" name="ref" value="<?= esc($ticket['ticket_ref']) ?>">
          <label class="field"><span><?= $ticket['status'] === 'closed' ? 'Internal note (the ticket is closed; reopen it to reply to the Brand Partner)' : 'Reply to the Brand Partner' ?></span><textarea name="body" rows="5" maxlength="5000" required></textarea></label>
          <label class="field"><span>Attachment (optional; JPEG, PNG, WebP or PDF, up to <?= (int)$settings['attachment_max_mb'] ?> MB)</span><input type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf"></label>
          <?php if ($ticket['status'] === 'closed'): ?><input type="hidden" name="internal" value="1">
          <?php else: ?><label class="field" style="display:flex;gap:.4rem;align-items:center"><input type="checkbox" name="internal" value="1" style="width:auto"> Internal note only (the Brand Partner will not see it)</label><?php endif; ?>
          <div class="adm-form-actions"><button class="btn btn-teal"><?= $ticket['status'] === 'closed' ? 'Save internal note' : 'Send' ?></button></div>
        </form>
      </div>
      <div>
        <div class="adm-panel" style="margin-bottom:18px">
          <div class="adm-panel-h">Details</div>
          <table class="adm-table">
            <tr><td>Status</td><td><?= a_pill($ticket['status']) ?></td></tr>
            <tr><td>Category</td><td><?= esc($ticket['category']) ?></td></tr>
            <tr><td>Priority</td><td><?= esc($ticket['priority']) ?></td></tr>
            <tr><td>Assigned to</td><td><?= esc($ticket['assigned_to'] ?: 'Nobody') ?></td></tr>
            <tr><td>Brand Partner</td><td><?= esc($person['display_name'] ?? '') ?><br><span class="adm-muted"><?= esc($ticket['member_id'] ?: $ticket['person_ref']) ?> &middot; <?= esc($person['canonical_email'] ?? '') ?></span></td></tr>
            <?php if (function_exists('kyc_status')): ?><tr><td>KYC</td><td><?= a_pill(kyc_status($db, (string)$ticket['person_ref'])) ?></td></tr><?php endif; ?>
            <tr><td>Opened</td><td><?= $when($ticket['created_at']) ?></td></tr>
            <tr><td>Last reply</td><td><?= $when($ticket['last_reply_at']) ?> by <?= esc($ticket['last_reply_by'] === 'staff' ? 'support' : 'Brand Partner') ?></td></tr>
            <?php if ((int)$ticket['reopened_count'] > 0): ?><tr><td>Reopened</td><td><?= (int)$ticket['reopened_count'] ?> time(s)</td></tr><?php endif; ?>
            <?php if ($ticket['status'] === 'closed'): ?><tr><td>Closed</td><td><?= $when($ticket['closed_at']) ?> <span class="adm-muted"><?= esc($ticket['closed_by']) ?></span></td></tr><?php endif; ?>
          </table>
        </div>
        <div class="adm-panel" style="margin-bottom:18px">
          <div class="adm-panel-h">Assignment</div>
          <form method="post" class="adm-form">
            <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="assign"><input type="hidden" name="ref" value="<?= esc($ticket['ticket_ref']) ?>">
            <label class="field"><span>Assign to</span><select name="assignee"><option value="">Nobody</option>
              <?php foreach ($staff as $member): ?><option value="<?= esc($member['id']) ?>"<?= $ticket['assigned_to'] === $member['id'] ? ' selected' : '' ?>><?= esc($member['id'].' ('.$member['role'].')') ?></option><?php endforeach; ?>
            </select></label>
            <label class="field"><span>Priority</span><select name="priority"><?php foreach (SUPPORT_TICKET_PRIORITIES as $priority): ?><option value="<?= esc($priority) ?>"<?= $ticket['priority'] === $priority ? ' selected' : '' ?>><?= esc(ucfirst($priority)) ?></option><?php endforeach; ?></select></label>
            <div class="adm-form-actions"><button class="btn btn-out">Save</button></div>
          </form>
        </div>
        <div class="adm-panel" style="margin-bottom:18px">
          <?php if ($ticket['status'] !== 'closed'): ?>
            <div class="adm-panel-h">Close ticket</div>
            <form method="post" class="adm-form"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="close"><input type="hidden" name="ref" value="<?= esc($ticket['ticket_ref']) ?>">
              <label class="field"><span>Closing note for the Brand Partner (optional)</span><input name="note" maxlength="500"></label>
              <div class="adm-form-actions"><button class="btn btn-out">Close ticket</button></div></form>
          <?php else: ?>
            <div class="adm-panel-h">Reopen ticket</div>
            <form method="post" class="adm-form"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="reopen"><input type="hidden" name="ref" value="<?= esc($ticket['ticket_ref']) ?>">
              <label class="field"><span>Reason (shown in the conversation)</span><input name="reason" maxlength="2000"></label>
              <div class="adm-form-actions"><button class="btn btn-out">Reopen ticket</button></div></form>
          <?php endif; ?>
        </div>
        <?php if ($others): ?><div class="adm-panel" style="margin-bottom:18px"><div class="adm-panel-h">Other tickets from this Brand Partner</div><table class="adm-table">
          <?php foreach ($others as $other): ?><tr><td><a class="adm-link" href="/m/admin/tickets.php?ref=<?= esc(rawurlencode((string)$other['ticket_ref'])) ?>"><?= esc($other['ticket_ref']) ?></a><br><span class="adm-muted"><?= esc($other['subject']) ?></span></td><td><?= a_pill($other['status']) ?></td></tr><?php endforeach; ?>
        </table></div><?php endif; ?>
        <div class="adm-panel"><div class="adm-panel-h">History</div><table class="adm-table">
          <?php foreach ($audit as $entry): ?><tr><td><?= $when($entry['created_at']) ?></td><td><?= esc($entry['action']) ?><br><span class="adm-muted"><?= esc($entry['actor_type'].' '.$entry['actor_id'].($entry['detail'] !== '' ? ' · '.$entry['detail'] : '')) ?></span></td></tr><?php endforeach; ?>
        </table></div>
      </div>
    </div>
    <?php
    admin_foot();
    exit;
}

/* ---------- queue ---------- */
$filters = [
    'status' => (string)($_GET['status'] ?? 'active'),
    'category' => (string)($_GET['category'] ?? ''),
    'priority' => (string)($_GET['priority'] ?? ''),
    'assigned' => (string)($_GET['assigned'] ?? ''),
    'q' => trim((string)($_GET['q'] ?? '')),
];
if (!in_array($filters['status'], ['active', 'open', 'answered', 'closed', 'all'], true)) $filters['status'] = 'active';
if ($filters['assigned'] === 'me') $filters['assigned'] = $operator;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$queue = support_ticket_queue($db, array_merge($filters, ['status' => $filters['status'] === 'all' ? '' : $filters['status']]), $perPage, ($page - 1) * $perPage);
$counts = support_ticket_counts($db);
$link = static function (array $over) use ($filters): string {
    $query = array_filter(array_merge($filters, ['page' => ''], $over), static fn($v) => $v !== '' && $v !== null);
    return '/m/admin/tickets.php'.($query ? '?'.http_build_query($query) : '');
};
admin_pagehead('Support tickets', 'Brand Partner tickets: answer, assign, close and reopen. Partners are emailed when support replies or closes a ticket.');
if ($msg) echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-stats">
  <div class="adm-stat"><span class="adm-stat-k">Waiting for support</span><b><?= (int)$counts['open'] ?></b><span class="adm-stat-s">open tickets</span></div>
  <div class="adm-stat"><span class="adm-stat-k">Waiting for partner</span><b><?= (int)$counts['answered'] ?></b><span class="adm-stat-s">answered</span></div>
  <div class="adm-stat<?= $counts['unassigned'] > 0 ? ' flag' : '' ?>"><span class="adm-stat-k">Unassigned</span><b><?= (int)$counts['unassigned'] ?></b><span class="adm-stat-s"><a href="<?= esc($link(['assigned' => 'none', 'status' => 'active'])) ?>">show</a></span></div>
  <div class="adm-stat<?= $counts['urgent'] > 0 ? ' flag' : '' ?>"><span class="adm-stat-k">Urgent</span><b><?= (int)$counts['urgent'] ?></b><span class="adm-stat-s"><a href="<?= esc($link(['priority' => 'urgent', 'status' => 'active'])) ?>">show</a></span></div>
</div>
<div class="adm-filters">
  <?php foreach (['active' => 'Open & answered', 'open' => 'Waiting for support', 'answered' => 'Waiting for partner', 'closed' => 'Closed', 'all' => 'All'] as $key => $label): ?>
    <a href="<?= esc($link(['status' => $key])) ?>"<?= $filters['status'] === $key ? ' class="on"' : '' ?>><?= esc($label) ?></a>
  <?php endforeach; ?>
  <a href="<?= esc($link(['assigned' => $operator])) ?>"<?= $filters['assigned'] === $operator && $operator !== '' ? ' class="on"' : '' ?>>Assigned to me</a>
</div>
<form method="get" class="asearch" style="max-width:none;flex-wrap:wrap">
  <input type="hidden" name="status" value="<?= esc($filters['status']) ?>">
  <input name="q" value="<?= esc($filters['q']) ?>" placeholder="Ticket ref, member ID, name or subject" style="min-width:240px">
  <select name="category"><option value="">Any category</option><?php foreach ($settings['ticket_categories'] as $category): ?><option<?= $filters['category'] === $category ? ' selected' : '' ?>><?= esc($category) ?></option><?php endforeach; ?></select>
  <select name="priority"><option value="">Any priority</option><?php foreach (SUPPORT_TICKET_PRIORITIES as $priority): ?><option value="<?= esc($priority) ?>"<?= $filters['priority'] === $priority ? ' selected' : '' ?>><?= esc(ucfirst($priority)) ?></option><?php endforeach; ?></select>
  <select name="assigned"><option value="">Anyone</option><option value="none"<?= $filters['assigned'] === 'none' ? ' selected' : '' ?>>Unassigned</option><?php foreach ($staff as $member): ?><option value="<?= esc($member['id']) ?>"<?= $filters['assigned'] === $member['id'] ? ' selected' : '' ?>><?= esc($member['id']) ?></option><?php endforeach; ?></select>
  <button class="btn btn-out">Filter</button>
</form>
<div class="adm-panel">
  <table class="adm-table">
    <tr><th>Ticket</th><th>Brand Partner</th><th>Category</th><th>Priority</th><th>Assigned</th><th>Status</th><th>Last reply</th></tr>
    <?php if (!$queue['rows']): ?><tr><td colspan="7" class="adm-empty">No tickets match these filters.</td></tr>
    <?php else: foreach ($queue['rows'] as $row): ?>
      <tr>
        <td><a class="adm-link" href="/m/admin/tickets.php?ref=<?= esc(rawurlencode((string)$row['ticket_ref'])) ?>"><?= esc($row['ticket_ref']) ?></a><br><span class="adm-muted"><?= esc($row['subject']) ?></span></td>
        <td><?= esc($row['display_name'] ?: 'Brand Partner') ?><br><span class="adm-muted"><?= esc($row['member_id'] ?: $row['person_ref']) ?></span></td>
        <td><?= esc($row['category']) ?></td>
        <td><?= esc(ucfirst((string)$row['priority'])) ?></td>
        <td><?= esc($row['assigned_to'] ?: '—') ?></td>
        <td><?= a_pill($row['status']) ?></td>
        <td><?= $when($row['last_reply_at']) ?><br><span class="adm-muted"><?= esc($row['last_reply_by'] === 'staff' ? 'support' : 'Brand Partner') ?></span></td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
  <?php $pages = max(1, (int)ceil($queue['total'] / $perPage)); if ($pages > 1): ?>
    <div class="adm-filters" style="margin:14px 0 0">
      <?php if ($page > 1): ?><a href="<?= esc($link(['page' => (string)($page - 1)])) ?>">&larr; Previous</a><?php endif; ?>
      <span class="adm-muted" style="align-self:center">Page <?= $page ?> of <?= $pages ?> &middot; <?= (int)$queue['total'] ?> tickets</span>
      <?php if ($page < $pages): ?><a href="<?= esc($link(['page' => (string)($page + 1)])) ?>">Next &rarr;</a><?php endif; ?>
    </div>
  <?php else: ?><p class="adm-muted" style="margin-top:10px"><?= (int)$queue['total'] ?> ticket(s)</p><?php endif; ?>
</div>
<?php if (support_upload_dir_is_temporary()): ?>
  <div class="adm-note">Attachments are being stored in the server's temporary folder and can be lost on redeploy. Set <code class="adm-code">SUPPORT_UPLOAD_DIR</code> (or <code class="adm-code">UPLOAD_DIR</code>) to a persistent private volume.</div>
<?php endif; ?>
<?php if ($isAdmin): ?>
  <div class="adm-panel" style="margin-top:18px">
    <div class="adm-panel-h">Support settings</div>
    <form method="post" class="adm-form">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="settings">
      <label class="field"><span>Ticket categories (one per line)</span><textarea name="ticket_categories" rows="8"><?= esc(implode("\n", $settings['ticket_categories'])) ?></textarea></label>
      <label class="field"><span>Largest upload, MB (tickets, KYC and payout documents; 1 to 20)</span><input name="attachment_max_mb" inputmode="numeric" value="<?= (int)$settings['attachment_max_mb'] ?>"></label>
      <label class="field"><span>Days a Brand Partner may reopen a closed ticket (0 = never)</span><input name="ticket_reopen_days" inputmode="numeric" value="<?= (int)$settings['ticket_reopen_days'] ?>"></label>
      <label class="field"><span>Close answered tickets after this many days without a reply (0 = never)</span><input name="ticket_auto_close_days" inputmode="numeric" value="<?= (int)$settings['ticket_auto_close_days'] ?>"></label>
      <label class="field"><span>Reason for the change (kept in the settings audit)</span><input name="reason" maxlength="255" required></label>
      <div class="adm-form-actions"><button class="btn btn-teal">Save settings</button></div>
    </form>
  </div>
<?php endif; ?>
<?php admin_foot();
