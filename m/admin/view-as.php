<?php
declare(strict_types=1);
/* "View as": what a Brand Partner sees on their Business Center dashboard, read-only, inside
   the admin. No partner session is created, nothing on this page can change anything, and
   every opening is recorded in the member audit trail. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/members.php';
members_page_guard();

$db = db();
if (!$db) { http_response_code(503); exit('Database unavailable.'); }
$member = members_require_visible(member_get($db, trim((string)($_GET['id'] ?? ''))));
$memberId = (string)$member['member_id'];
try {
    members_audit($db, 'member', $memberId, 'viewed_as', ['page' => 'business_center_dashboard'], 'Read-only view as', members_operator());
} catch (Throwable $e) {
    http_response_code(503);
    exit('The view could not be recorded in the audit trail, so it was not opened.');
}
$snap = member_backoffice_snapshot($db, $member);
$pts = static fn($n): string => number_format((float)$n, 2);

admin_head('View as '.$memberId, 'members');
echo members_admin_styles();
admin_pagehead('Viewing as '.($member['display_name'] ?: $memberId), 'Read-only. This is the Business Center dashboard as this Brand Partner sees it. You are not signed in as them and nothing here can be changed.');
?>
<div class="auth-alert" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
  <span>Read-only view of <?= esc($memberId) ?>. This visit is recorded with your operator name.</span>
  <a class="btn btn-out" href="/m/admin/member.php?id=<?= rawurlencode($memberId) ?>">Back to the admin record</a>
</div>

<div class="adm-stats">
  <div class="adm-stat"><span class="adm-stat-k">Member</span><b style="font-size:1.2rem"><?= esc($memberId) ?></b><span class="adm-stat-s">Sponsor <?= esc($member['sponsor_id'] ?: 'Company') ?> · <?= esc(ucfirst((string)$member['status'])) ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Title</span><b style="font-size:1.2rem"><?= esc(is_array($snap['rank']) && isset($snap['rank']['title_name']) ? (string)$snap['rank']['title_name'] : member_rank_name((int)$member['current_rank'])) ?></b><?php if (is_array($snap['rank'])): ?><span class="adm-stat-s">Paid as <?= esc((string)($snap['rank']['paid_as_name'] ?? '')) ?></span><?php endif; ?></div>
  <div class="adm-stat"><span class="adm-stat-k">Available balance</span><b><?= $pts($snap['balance']['available']) ?></b><span class="adm-stat-s">points · held <?= $pts($snap['balance']['held']) ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Lifetime earned</span><b><?= $pts($snap['balance']['lifetime_earned']) ?></b><span class="adm-stat-s">points · paid <?= $pts($snap['balance']['lifetime_paid']) ?></span></div>
</div>
<div class="adm-stats">
  <div class="adm-stat"><span class="adm-stat-k">7-day own PV</span><b><?= $pts($snap['week_volume']['personal_bv']) ?></b></div>
  <div class="adm-stat"><span class="adm-stat-k">7-day left / right</span><b style="font-size:1.3rem"><?= $pts($snap['week_volume']['left_bv']) ?> / <?= $pts($snap['week_volume']['right_bv']) ?></b></div>
  <div class="adm-stat"><span class="adm-stat-k">Carry left / right</span><b style="font-size:1.3rem"><?= $pts($snap['carry']['closing_left_bv']) ?> / <?= $pts($snap['carry']['closing_right_bv']) ?></b><span class="adm-stat-s"><?= $snap['carry']['ends_at'] ? 'after week ending '.esc(members_date((string)$snap['carry']['ends_at'])) : 'no posted week yet' ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Sponsor / binary team</span><b><?= number_format($snap['sponsor_team']) ?> / <?= number_format($snap['binary_team']) ?></b></div>
</div>
<?php if (is_array($snap['activity'])): $a = $snap['activity']; ?>
<p class="adm-note">This cycle (<?= esc(($a['cycle_start'] ?? '').' to '.($a['cycle_end'] ?? '')) ?>): <?= !empty($a['active']) ? 'active' : 'not yet active' ?>, <?= $pts($a['pv'] ?? 0) ?> of <?= number_format((float)($a['pv_required'] ?? 0), 0) ?> PV, <?= (int)($a['days_left'] ?? 0) ?> days left.</p>
<?php endif; ?>
<?php require_once __DIR__.'/../inc/backoffice.php'; $legacyRecord = backoffice_legacy_record($db, $memberId, max(1, (int)($_GET['lpage'] ?? 1)), 25); ?>
<div class="adm-panel"><h2 class="adm-panel-h">Record from the original software</h2>
  <p>Wallet value when the original software closed: <b><?= money($snap['legacy_balance']['amount']) ?></b> <span class="adm-muted">(office only; the partner sees the history below, marked as paid in full under the original plan)</span></p>
  <table class="adm-table"><tr><th>Entry</th><th>Status</th><th>Credit</th><th>Debit</th><th>Weekly payout</th><th>Date</th></tr>
  <?php if (!$legacyRecord['entries']): ?><tr><td colspan="6" class="adm-empty">No history from the original software for this member.</td></tr><?php endif; ?>
  <?php foreach ($legacyRecord['entries'] as $entry): $weekly = backoffice_legacy_is_weekly_total($entry); ?><tr><td><?= $weekly ? 'Weekly payout total' : esc((string)$entry['entry_type']) ?><?= (string)$entry['transaction_no'] !== '' ? '<br><span class="adm-muted">'.esc((string)$entry['transaction_no']).'</span>' : '' ?></td><td><?= esc((string)$entry['legacy_status']) ?></td><td><?= $weekly ? '' : money($entry['credit_amount']) ?></td><td><?= $weekly ? '' : money($entry['debit_amount']) ?></td><td><?= $weekly ? money($entry['credit_amount']) : '' ?></td><td><?= esc(members_date((string)$entry['occurred_at'])) ?></td></tr><?php endforeach; ?>
  </table>
  <?php if ($legacyRecord['pages'] > 1): ?><p class="adm-muted">Page <?= (int)$legacyRecord['page'] ?> of <?= (int)$legacyRecord['pages'] ?> (<?= number_format((int)$legacyRecord['total']) ?> entries)<?php if ($legacyRecord['page'] > 1): ?> · <a class="adm-link" href="?id=<?= rawurlencode($memberId) ?>&amp;lpage=<?= (int)$legacyRecord['page'] - 1 ?>">Newer</a><?php endif; ?><?php if ($legacyRecord['page'] < $legacyRecord['pages']): ?> · <a class="adm-link" href="?id=<?= rawurlencode($memberId) ?>&amp;lpage=<?= (int)$legacyRecord['page'] + 1 ?>">Older</a><?php endif; ?></p><?php endif; ?>
</div>
<div class="adm-cols">
  <div class="adm-panel"><h2 class="adm-panel-h">Commission statement</h2>
    <table class="adm-table"><tr><th>Bonus</th><th>Status</th><th>Points</th><th>Date</th></tr>
    <?php if (!$snap['awards']): ?><tr><td colspan="4" class="adm-empty">No weekly awards have posted yet.</td></tr><?php endif; ?>
    <?php foreach ($snap['awards'] as $award): ?><tr><td><?= esc(str_replace('_', ' ', ucwords((string)$award['bonus_type'], '_'))) ?><?= (int)$award['bonus_level'] > 0 ? ' L'.(int)$award['bonus_level'] : '' ?></td><td><?= a_pill($award['status']) ?></td><td><?= $pts($award['gross_amount']) ?></td><td><?= esc(members_date($award['created_at'])) ?></td></tr><?php endforeach; ?>
    </table>
  </div>
  <div class="adm-panel"><h2 class="adm-panel-h">Binary position</h2>
    <dl class="mkv">
      <dt>Left</dt><dd><?= $snap['binary']['L'] ? esc($snap['binary']['L']['display_name'] ?: $snap['binary']['L']['member_id']).' ('.esc($snap['binary']['L']['member_id']).')' : '<span class="adm-muted">open</span>' ?></dd>
      <dt>Right</dt><dd><?= $snap['binary']['R'] ? esc($snap['binary']['R']['display_name'] ?: $snap['binary']['R']['member_id']).' ('.esc($snap['binary']['R']['member_id']).')' : '<span class="adm-muted">open</span>' ?></dd>
    </dl>
  </div>
</div>
<div class="adm-cols">
  <div class="adm-panel"><h2 class="adm-panel-h">Personally enrolled team</h2>
    <table class="adm-table"><tr><th>Member</th><th>Name</th><th>Rank</th><th>Status</th></tr>
    <?php if (!$snap['directs']): ?><tr><td colspan="4" class="adm-empty">No one enrolled yet.</td></tr><?php endif; ?>
    <?php foreach ($snap['directs'] as $row): ?><tr><td><?= esc($row['member_id']) ?></td><td><?= esc($row['display_name'] ?: 'Brand Partner') ?></td><td><?= esc(member_rank_name((int)$row['current_rank'])) ?></td><td><?= a_pill($row['status'] ?: 'preserved') ?></td></tr><?php endforeach; ?>
    </table>
  </div>
  <div class="adm-panel"><h2 class="adm-panel-h">Orders and tracking</h2>
    <table class="adm-table"><tr><th>Order</th><th>Status</th><th>Tracking</th><th>Total</th></tr>
    <?php if (!$snap['modern_orders'] && !$snap['legacy_orders']): ?><tr><td colspan="4" class="adm-empty">No linked orders.</td></tr><?php endif; ?>
    <?php foreach ($snap['modern_orders'] as $order): ?><tr><td><?= esc($order['ref']) ?><br><span class="adm-muted"><?= esc(members_date($order['created_at'])) ?></span></td><td><?= a_pill($order['status']) ?></td><td><?= esc($order['tracking_number'] ?: 'Not shipped') ?></td><td><?= esc($order['currency'].' '.number_format((float)$order['total'], 2)) ?></td></tr><?php endforeach; ?>
    <?php foreach ($snap['legacy_orders'] as $order): ?><tr><td><?= esc($order['legacy_invoice_no']) ?><br><span class="adm-muted">Preserved <?= esc(members_date((string)$order['purchased_at'])) ?></span></td><td><?= a_pill($order['fulfillment_status']) ?></td><td><?= esc($order['tracking_number'] ?: 'No tracking recorded') ?></td><td><?= money($order['total_amount']) ?></td></tr><?php endforeach; ?>
    </table>
  </div>
</div>
<?php admin_foot();
