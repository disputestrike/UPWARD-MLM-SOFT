<?php
declare(strict_types=1);
/* One Brand Partner: profile, sponsor and placement, rank history, orders, earnings, KYC and
   tickets, with audited edits. Activate/deactivate is direct; terminations, reinstatements,
   sponsor moves and placement moves are requested here and approved by a second operator. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/members.php';
require_once __DIR__.'/../inc/person_auth.php';
require_once __DIR__.'/../inc/mailer.php';
members_page_guard();

$db = db();
if (!$db) { http_response_code(503); exit('Database unavailable.'); }
$operator = members_operator();
$memberId = trim((string)($_GET['id'] ?? $_POST['id'] ?? ''));
$member = members_require_visible(member_get($db, $memberId));
$memberId = (string)$member['member_id'];
$canEdit = members_can(['support']);
$canApprove = members_can([]) && members_named_operator($operator);
$self = '/m/admin/member.php?id='.rawurlencode($memberId);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $act = (string)($_POST['act'] ?? '');
    $reason = (string)($_POST['reason'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        members_flash([false, 'Your session expired. Please retry.']);
    } elseif ($act === 'decide') {
        $ref = trim((string)($_POST['ref'] ?? ''));
        $decision = (string)($_POST['decision'] ?? '');
        $request = $ref !== '' ? member_change_get($db, $ref) : null;
        if (!$request || (string)$request['member_id'] !== $memberId) members_flash([false, 'Change request not found.']);
        elseif ($decision !== 'cancel' && !members_can([])) members_flash([false, 'Only the admin role can approve or reject member changes.']);
        else members_flash(member_change_decide($db, $ref, $decision, $operator, (string)($_POST['note'] ?? '')));
    } elseif (!$canEdit) {
        members_flash([false, 'Your role can view Brand Partners but not change them.']);
    } elseif ($act === 'setup_link') {
        /* support has checked who is asking: the link goes to the email on the record (owner, 2026-12-03) */
        members_flash(business_setup_send_by_support($db, $memberId, $operator));
    } elseif ($act === 'profile') {
        $fields = ['display_name', 'canonical_email', 'phone', 'date_of_birth', 'address_line1', 'address_line2', 'city', 'state', 'postal_code', 'country_code', 'nominee_name', 'nominee_relationship'];
        $input = [];
        foreach ($fields as $field) $input[$field] = (string)($_POST[$field] ?? '');
        /* the email is the key to the account (the set-password link goes there): only the admin role changes it, never
           support alone (security review 2026-12-03) */
        if (!members_can([]) && strtolower(trim($input['canonical_email'])) !== strtolower((string)$member['canonical_email'])) {
            members_flash([false, 'Only the admin role can change the email of a Brand Partner. Nothing was saved.']);
        } else {
            members_flash(member_profile_save($db, $memberId, $input, $operator, $reason));
        }
    } elseif ($act === 'status') {
        $to = (string)($_POST['to_status'] ?? '');
        if ($to === 'terminated' || (string)$member['status'] === 'terminated') {
            [$ok, $out] = member_change_request($db, $memberId, 'status', ['to_status' => $to], $reason, $operator);
            members_flash([$ok, $ok ? 'Request '.$out.' recorded. A second operator must approve it before the status changes.' : $out]);
        } else {
            members_flash(member_set_status($db, $memberId, $to, $reason, $operator));
        }
    } elseif ($act === 'sponsor') {
        [$ok, $out] = member_change_request($db, $memberId, 'sponsor', ['to_sponsor_id' => strtoupper(trim((string)($_POST['to_sponsor_id'] ?? '')))], $reason, $operator);
        members_flash([$ok, $ok ? 'Request '.$out.' recorded. Nothing moves until a second operator approves it.' : $out]);
    } elseif ($act === 'placement') {
        $to = ((string)($_POST['mode'] ?? 'manual')) === 'auto'
            ? ['auto_under' => strtoupper(trim((string)($_POST['auto_under'] ?? ''))), 'auto_leg' => (string)($_POST['auto_leg'] ?? 'auto')]
            : ['to_parent_id' => strtoupper(trim((string)($_POST['to_parent_id'] ?? ''))), 'to_leg' => (string)($_POST['to_leg'] ?? '')];
        [$ok, $out] = member_change_request($db, $memberId, 'placement', $to, $reason, $operator);
        members_flash([$ok, $ok ? 'Request '.$out.' recorded. Nothing moves until a second operator approves it.' : $out]);
    } else {
        members_flash([false, 'Unknown action.']);
    }
    header('Location: '.$self);
    exit;
}

$flash = members_flash();
$countries = countries_all();
$children = member_binary_children($db, $memberId);
$stats = member_node_stats($db, [$memberId])[$memberId];
$sponsorUpline = member_upline($db, 'sponsor', $memberId, 8);
$binaryUpline = member_upline($db, 'binary', $memberId, 8);
$rankHistory = member_rank_history($db, $memberId);
$orders = member_orders($db, $member, 25);
$earnings = member_earnings($db, $memberId, 15);
$kyc = member_kyc($db, $member);
$tickets = member_tickets($db, $member, 10);
$activity = member_activity($db, $memberId);
$rankStatus = member_rank_status($db, $memberId);
$changes = member_change_list($db, '', $memberId, 20);
$audit = members_audit_rows($db, 'member', $memberId, 40);
$pendingTypes = array_column(array_filter($changes, static fn($r) => $r['status'] === 'pending'), 'change_type');
$legName = static fn(string $leg): string => $leg === 'L' ? 'left' : ($leg === 'R' ? 'right' : '—');
$pts = static fn($n): string => number_format((float)$n, 2).' pts';

admin_head($member['display_name'] ?: $memberId, 'members');
echo members_admin_styles();
admin_pagehead(($member['display_name'] ?: 'Brand Partner').' · '.$memberId, 'Brand Partner since '.members_date($member['joined_at']).'. Every change here is recorded with your name and reason.');
if ($flash) echo '<div class="auth-alert'.($flash[0] ? ' adm-ok' : '').'">'.esc($flash[1]).'</div>';
?>
<p class="mnoprint" style="margin-bottom:1rem;display:flex;gap:.5rem;flex-wrap:wrap">
  <a class="btn btn-out" href="/m/admin/members.php">&larr; Brand Partners</a>
  <a class="btn btn-out" href="/m/admin/genealogy.php?view=binary&amp;root=<?= rawurlencode($memberId) ?>">Binary tree</a>
  <a class="btn btn-out" href="/m/admin/genealogy.php?view=sponsor&amp;root=<?= rawurlencode($memberId) ?>">Sponsor tree</a>
  <?php if (admin_operator_route_allowed('view-as.php', admin_operator_role()) || !admin_operator_auth_requested()): ?><a class="btn btn-out" href="/m/admin/view-as.php?id=<?= rawurlencode($memberId) ?>">View as (read-only)</a><?php endif; ?>
  <?php if (admin_operator_route_allowed('id-card.php', admin_operator_role()) || !admin_operator_auth_requested()): ?><a class="btn btn-out" href="/m/admin/id-card.php?id=<?= rawurlencode($memberId) ?>">Print ID card</a><?php endif; ?>
  <?php if (admin_role_allows(['finance', 'admin', 'viewer']) && admin_operator_route_allowed('plan-weeks.php', admin_operator_role())): ?><a class="btn btn-out" href="/m/admin/plan-weeks.php?member=<?= rawurlencode($memberId) ?>">Reward Plan weeks</a><?php endif; ?>
</p>

<div class="adm-stats">
  <div class="adm-stat"><span class="adm-stat-k">Status</span><b style="font-size:1.3rem"><?= esc(ucfirst((string)$member['status'])) ?></b><span class="adm-stat-s"><?= (int)$member['commission_eligible'] === 1 ? 'Commission eligible' : 'Not commission eligible' ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Rank</span><b style="font-size:1.3rem"><?= esc(member_rank_name((int)$member['current_rank'])) ?></b><span class="adm-stat-s">Rank <?= (int)$member['current_rank'] ?></span></div>
  <div class="adm-stat"><span class="adm-stat-k">Team (left / right)</span><b><?= number_format($stats['left_count']) ?> / <?= number_format($stats['right_count']) ?></b><span class="adm-stat-s"><?= number_format($stats['sponsored']) ?> personally enrolled · <?= number_format($stats['team']) ?> in sponsor team</span></div>
  <div class="adm-stat"><span class="adm-stat-k">28-day volume</span><b><?= number_format($stats['personal_pv'], 0) ?></b><span class="adm-stat-s">own PV · left <?= number_format($stats['left_pv'], 0) ?> · right <?= number_format($stats['right_pv'], 0) ?></span></div>
</div>
<?php $__setup = business_setup_state($db, $memberId); ?>
<div class="adm-panel" style="display:flex;flex-wrap:wrap;gap:12px 24px;align-items:center;justify-content:space-between">
  <div><b>Business Center:</b> <?= $__setup['set_up'] ? 'set up'.($__setup['since'] !== '' ? ' on '.esc(date('M j, Y', strtotime($__setup['since']))) : '').'; last sign-in '.($__setup['last_login'] !== '' ? esc(date('M j, Y g:i a', strtotime($__setup['last_login']))) : 'never') : 'not set up yet (no password on the new site)' ?>.
    <br><span class="adm-muted">The link goes to the email on this record. Check who is asking, and correct the email below first if it is wrong.</span></div>
  <?php if ($canEdit && (string)$member['status'] === 'active'): ?><form method="post" style="margin:0"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= esc($memberId) ?>"><input type="hidden" name="act" value="setup_link"><button class="btn btn-teal"><?= $__setup['set_up'] ? 'Send a new-password link' : 'Send set-password link' ?></button></form><?php endif; ?>
</div>
<?php if ((string)$member['status_reason'] !== ''): ?><p class="adm-note">Latest status change: <?= esc($member['status_reason']) ?> (<?= esc($member['status_changed_by']) ?>, <?= esc((string)$member['status_changed_at']) ?>)</p><?php endif; ?>

<div class="adm-cols">
  <div class="adm-panel"><h2 class="adm-panel-h">Profile</h2>
    <dl class="mkv">
      <dt>Name</dt><dd><?= esc($member['display_name'] ?: '—') ?></dd>
      <dt>Email</dt><dd><?= esc($member['canonical_email'] ?: '—') ?></dd>
      <dt>Phone</dt><dd><?= esc($member['phone'] ?: '—') ?></dd>
      <dt>Date of birth</dt><dd><?= esc(members_date($member['date_of_birth'])) ?></dd>
      <dt>Address</dt><dd><?= esc(trim(implode(', ', array_filter([$member['address_line1'], $member['address_line2'], $member['city'], $member['state'], $member['postal_code']]))) ?: '—') ?></dd>
      <dt>Country</dt><dd><?= esc($member['country_code'] !== '' ? (($countries[$member['country_code']]['name'] ?? $member['country_code']).' ('.$member['country_code'].')') : 'Not recorded') ?></dd>
      <dt>Nominee</dt><dd><?= esc($member['nominee_name'] !== '' ? $member['nominee_name'].($member['nominee_relationship'] !== '' ? ' ('.$member['nominee_relationship'].')' : '') : '—') ?></dd>
      <dt>KYC</dt><dd><?= $kyc === null ? '<span class="adm-muted">KYC module not installed</span>' : a_pill($kyc) ?></dd>
      <dt>Person ref</dt><dd><span class="adm-muted"><?= esc($member['person_ref']) ?></span></dd>
    </dl>
  </div>
  <div class="adm-panel"><h2 class="adm-panel-h">Sponsor and placement</h2>
    <dl class="mkv">
      <dt>Sponsor</dt><dd><?= $member['sponsor_id'] !== '' ? '<a class="adm-link" href="/m/admin/member.php?id='.rawurlencode($member['sponsor_id']).'">'.esc($member['sponsor_id']).'</a> '.esc($member['sponsor_name']) : 'None (top of the sponsor tree)' ?></dd>
      <dt>Placed under</dt><dd><?= $member['parent_id'] !== '' ? '<a class="adm-link" href="/m/admin/member.php?id='.rawurlencode($member['parent_id']).'">'.esc($member['parent_id']).'</a> '.esc($member['parent_name']).' · '.esc($legName((string)$member['leg'])).' leg' : 'None (top of the binary tree)' ?></dd>
      <dt>Left child</dt><dd><?= $children['L'] ? '<a class="adm-link" href="/m/admin/member.php?id='.rawurlencode($children['L']['member_id']).'">'.esc($children['L']['member_id']).'</a> '.esc($children['L']['display_name']) : '<span class="adm-muted">open</span>' ?></dd>
      <dt>Right child</dt><dd><?= $children['R'] ? '<a class="adm-link" href="/m/admin/member.php?id='.rawurlencode($children['R']['member_id']).'">'.esc($children['R']['member_id']).'</a> '.esc($children['R']['display_name']) : '<span class="adm-muted">open</span>' ?></dd>
      <dt>Sponsor upline</dt><dd><?= $sponsorUpline ? esc(implode(' → ', array_column($sponsorUpline, 'member_id'))) : '—' ?></dd>
      <dt>Binary upline</dt><dd><?= $binaryUpline ? esc(implode(' → ', array_column($binaryUpline, 'member_id'))) : '—' ?></dd>
    </dl>
  </div>
</div>

<div class="adm-cols">
  <div class="adm-panel"><h2 class="adm-panel-h">Activity and rank</h2>
    <?php if ($activity === null && $rankStatus === null): ?><p class="adm-empty">Activity and rank qualification come from the compensation engine, which is not installed in this build.</p><?php endif; ?>
    <?php if ($activity !== null): ?>
      <dl class="mkv">
        <dt>This cycle</dt><dd><?= !empty($activity['active']) ? a_pill('active') : a_pill('blocked') ?> <?= esc(($activity['cycle_start'] ?? '').' to '.($activity['cycle_end'] ?? '')) ?></dd>
        <dt>PV this cycle</dt><dd><?= number_format((float)($activity['pv'] ?? 0), 2) ?> of <?= number_format((float)($activity['pv_required'] ?? 0), 0) ?> (<?= (int)($activity['days_left'] ?? 0) ?> days left)</dd>
        <dt>Team binary</dt><dd><?= number_format(100 * (float)($activity['binary_rate'] ?? 0), 0) ?>% · <?= !empty($activity['binary_qualified']) ? 'qualified' : 'not qualified' ?></dd>
      </dl>
    <?php endif; ?>
    <?php if ($rankStatus !== null): ?>
      <dl class="mkv" style="margin-top:.6rem">
        <dt>Paid as</dt><dd><?= esc((string)($rankStatus['paid_as_name'] ?? '')) ?></dd>
        <dt>Title</dt><dd><?= esc((string)($rankStatus['title_name'] ?? '')) ?></dd>
        <?php if (!empty($rankStatus['next'])): $next = $rankStatus['next']; ?>
        <dt>Next rank</dt><dd><?= esc((string)($next['name'] ?? '')) ?>: LTV <?= esc(implode(' / ', array_map('strval', (array)($next['ltv'] ?? [])))) ?>, STV <?= esc(implode(' / ', array_map('strval', (array)($next['stv'] ?? [])))) ?>, customers <?= esc(implode(' / ', array_map('strval', (array)($next['customers'] ?? [])))) ?></dd>
        <?php endif; ?>
      </dl>
    <?php endif; ?>
    <h3 style="font-size:.95rem;margin:1rem 0 .4rem">Rank history</h3>
    <table class="adm-table"><tr><th>Date</th><th>From</th><th>To</th><th>Status</th></tr>
      <?php if (!$rankHistory): ?><tr><td colspan="4" class="adm-empty">No rank changes recorded.</td></tr><?php endif; ?>
      <?php foreach ($rankHistory as $row): ?><tr><td><?= esc(members_date($row['achieved_at'])) ?></td><td><?= esc(member_rank_name((int)$row['previous_rank'])) ?></td><td><?= esc(member_rank_name((int)$row['achieved_rank'])) ?></td><td><?= a_pill($row['status']) ?></td></tr><?php endforeach; ?>
    </table>
  </div>
  <div class="adm-panel"><h2 class="adm-panel-h">Earnings</h2>
    <?php $balance = $earnings['balance']; ?>
    <dl class="mkv">
      <dt>Available</dt><dd><?= $pts($balance['available'] ?? 0) ?></dd>
      <dt>Held</dt><dd><?= $pts($balance['held'] ?? 0) ?></dd>
      <dt>Lifetime earned</dt><dd><?= $pts($balance['lifetime_earned'] ?? 0) ?></dd>
      <dt>Lifetime paid</dt><dd><?= $pts($balance['lifetime_paid'] ?? 0) ?></dd>
    </dl>
    <?php if (is_array($earnings['statement']) && $earnings['statement']): ?>
      <h3 style="font-size:.95rem;margin:1rem 0 .4rem">Weekly statement</h3>
      <table class="adm-table"><tr><th>Week</th><th>Streams</th><th>Net</th></tr>
      <?php foreach ($earnings['statement'] as $week): ?><tr><td><?= esc(members_date($week['ends_at'] ?? '')) ?><br><span class="adm-muted"><?= esc((string)($week['status'] ?? '')) ?></span></td>
        <td><?php foreach ((array)($week['streams'] ?? []) as $stream => $amount): ?><?= esc(str_replace('_', ' ', (string)$stream)).' '.esc(number_format((float)$amount, 2)) ?><br><?php endforeach; ?></td><td><?= $pts($week['net'] ?? 0) ?></td></tr><?php endforeach; ?></table>
    <?php endif; ?>
    <h3 style="font-size:.95rem;margin:1rem 0 .4rem">Ledger</h3>
    <table class="adm-table"><tr><th>Date</th><th>Entry</th><th>Amount</th></tr>
      <?php if (!$earnings['ledger']): ?><tr><td colspan="3" class="adm-empty">No ledger entries.</td></tr><?php endif; ?>
      <?php foreach ($earnings['ledger'] as $row): ?><tr><td><?= esc(members_date($row['occurred_at'])) ?></td><td><?= esc(str_replace('_', ' ', (string)$row['event_type'])) ?><br><span class="adm-muted"><?= esc($row['period_ref']) ?></span></td><td><?= $pts($row['amount']) ?></td></tr><?php endforeach; ?>
    </table>
  </div>
</div>

<div class="adm-cols">
  <div class="adm-panel"><h2 class="adm-panel-h">Orders</h2>
    <table class="adm-table"><tr><th>Order</th><th>Whose</th><th>Total</th><th>PV</th><th>Payment</th><th>Date</th></tr>
      <?php if (!$orders): ?><tr><td colspan="6" class="adm-empty">No orders linked to this Brand Partner.</td></tr><?php endif; ?>
      <?php foreach ($orders as $row): ?><tr><td><a class="adm-link" href="/m/admin/orders.php?id=<?= rawurlencode($row['ref']) ?>"><?= esc($row['ref']) ?></a></td><td><?= esc($row['relation'] === 'own' ? 'Own' : 'Customer') ?><br><span class="adm-muted"><?= esc((string)$row['price_channel']) ?></span></td>
        <td><?= esc($row['currency'].' '.number_format((float)$row['total'], 2)) ?></td><td><?= number_format((float)$row['commissionable_bv'], 2) ?></td><td><?= a_pill($row['payment_status']) ?></td><td><?= esc(members_date($row['created_at'])) ?></td></tr><?php endforeach; ?>
    </table>
  </div>
  <div class="adm-panel"><h2 class="adm-panel-h">Support tickets</h2>
    <?php if ($tickets === null): ?><p class="adm-empty">Support tickets are not installed in this build.</p><?php else: ?>
    <table class="adm-table"><tr><th>Ticket</th><th>Subject</th><th>Status</th><th>Last reply</th></tr>
      <?php if (!$tickets): ?><tr><td colspan="4" class="adm-empty">No tickets.</td></tr><?php endif; ?>
      <?php foreach ($tickets as $row): ?><tr><td><a class="adm-link" href="/m/admin/tickets.php?ref=<?= rawurlencode((string)$row['ticket_ref']) ?>"><?= esc((string)$row['ticket_ref']) ?></a></td><td><?= esc((string)$row['subject']) ?><br><span class="adm-muted"><?= esc((string)$row['category']) ?></span></td><td><?= a_pill((string)$row['status']) ?></td><td><?= esc(members_date((string)($row['last_reply_at'] ?? ''))) ?></td></tr><?php endforeach; ?>
    </table><?php endif; ?>
  </div>
</div>

<div class="adm-panel"><h2 class="adm-panel-h">Change requests</h2>
  <table class="adm-table"><tr><th>Request</th><th>Change</th><th>Reason</th><th>Asked by</th><th>Status</th><th></th></tr>
  <?php if (!$changes): ?><tr><td colspan="6" class="adm-empty">No sponsor, placement or termination requests.</td></tr><?php endif; ?>
  <?php foreach ($changes as $row): $mine = hash_equals((string)$row['requested_by'], $operator); ?>
    <tr><td><?= esc($row['request_ref']) ?><br><span class="adm-muted"><?= esc($row['requested_at']) ?></span></td><td><?= esc(member_change_summary($row)) ?></td><td><?= esc($row['reason']) ?></td>
      <td><?= esc($row['requested_by']) ?><?= $row['decided_by'] !== '' ? '<br><span class="adm-muted">decided by '.esc($row['decided_by']).'</span>' : '' ?></td>
      <td><?= a_pill($row['status']) ?><?= $row['decision_note'] !== '' ? '<br><span class="adm-muted">'.esc($row['decision_note']).'</span>' : '' ?></td>
      <td><?php if ($row['status'] === 'pending'): ?>
        <form method="post" class="adm-actions" style="justify-content:flex-start"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= esc($memberId) ?>"><input type="hidden" name="act" value="decide"><input type="hidden" name="ref" value="<?= esc($row['request_ref']) ?>">
          <?php if ($mine): ?><button class="btn btn-out" name="decision" value="cancel">Withdraw</button>
          <?php elseif ($canApprove): ?><input name="note" maxlength="500" placeholder="Note (required to reject)" style="border:1px solid var(--line);border-radius:8px;padding:.45rem .6rem"><button class="btn btn-teal" name="decision" value="approve">Approve</button><button class="btn btn-out" name="decision" value="reject">Reject</button>
          <?php else: ?><span class="adm-muted">Waiting for an admin operator</span><?php endif; ?>
        </form><?php endif; ?></td></tr>
  <?php endforeach; ?></table>
</div>

<?php if ($canEdit): ?>
<div class="adm-cols mnoprint">
  <div class="adm-panel"><h2 class="adm-panel-h">Edit profile</h2>
    <form method="post" class="mform"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= esc($memberId) ?>"><input type="hidden" name="act" value="profile">
      <label>Full name<input name="display_name" required maxlength="190" value="<?= esc($member['display_name']) ?>"></label>
      <label>Email<input type="email" name="canonical_email" required maxlength="190" value="<?= esc($member['canonical_email']) ?>"></label>
      <label>Phone<input name="phone" maxlength="60" value="<?= esc($member['phone']) ?>"></label>
      <label>Date of birth<input type="date" name="date_of_birth" value="<?= esc((string)$member['date_of_birth']) ?>"></label>
      <label class="wide">Address line 1<input name="address_line1" maxlength="190" value="<?= esc($member['address_line1']) ?>"></label>
      <label class="wide">Address line 2<input name="address_line2" maxlength="190" value="<?= esc($member['address_line2']) ?>"></label>
      <label>City<input name="city" maxlength="120" value="<?= esc($member['city']) ?>"></label>
      <label>State / region<input name="state" maxlength="120" value="<?= esc($member['state']) ?>"></label>
      <label>Postal code<input name="postal_code" maxlength="32" value="<?= esc($member['postal_code']) ?>"></label>
      <label>Country<select name="country_code"><option value="">Not recorded</option><?php foreach ($countries as $code => $country): ?><option value="<?= esc($code) ?>"<?= $member['country_code'] === $code ? ' selected' : '' ?>><?= esc($country['name']) ?></option><?php endforeach; ?></select></label>
      <label>Nominee<input name="nominee_name" maxlength="190" value="<?= esc($member['nominee_name']) ?>"></label>
      <label>Nominee relationship<input name="nominee_relationship" maxlength="80" value="<?= esc($member['nominee_relationship']) ?>"></label>
      <label class="wide">Reason for the change<input name="reason" required minlength="3" maxlength="500" placeholder="For example: Brand Partner emailed new address"></label>
      <div class="wide"><button class="btn btn-teal" type="submit">Save profile</button></div>
    </form>
  </div>
  <div>
    <div class="adm-panel"><h2 class="adm-panel-h">Account status</h2>
      <form method="post" class="mform"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= esc($memberId) ?>"><input type="hidden" name="act" value="status">
        <label>New status<select name="to_status" required><?php foreach (MEMBER_STATUSES as $status): if ($status === $member['status']) continue; ?><option value="<?= esc($status) ?>"><?= esc(['active' => 'Activate', 'inactive' => 'Deactivate', 'terminated' => 'Terminate (needs a second operator)'][$status]) ?></option><?php endforeach; ?></select></label>
        <label class="wide">Reason<input name="reason" required minlength="5" maxlength="500"></label>
        <div class="wide"><button class="btn btn-out" type="submit"<?= in_array('status', $pendingTypes, true) ? ' disabled' : '' ?>>Change status</button></div>
      </form>
      <p class="mnote">Nothing is deleted. Inactive and terminated Brand Partners cannot sign in to the Business Center and earn no commission; their team, orders and history stay. <?= (string)$member['status'] === 'terminated' ? 'Reinstating a terminated account needs a second operator.' : '' ?></p>
    </div>
    <div class="adm-panel"><h2 class="adm-panel-h">Move to a new sponsor</h2>
      <form method="post" class="mform"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= esc($memberId) ?>"><input type="hidden" name="act" value="sponsor">
        <label>New sponsor member ID<input name="to_sponsor_id" required maxlength="110" placeholder="Member ID"></label>
        <label class="wide">Reason<input name="reason" required minlength="5" maxlength="500"></label>
        <div class="wide"><button class="btn btn-out" type="submit"<?= in_array('sponsor', $pendingTypes, true) ? ' disabled' : '' ?>>Request sponsor change</button></div>
      </form>
      <p class="mnote">Their whole sponsor team moves with them. A second operator must approve.</p>
    </div>
    <div class="adm-panel"><h2 class="adm-panel-h">Move to a new placement</h2>
      <form method="post" class="mform"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= esc($memberId) ?>"><input type="hidden" name="act" value="placement">
        <label>How<select name="mode"><option value="manual">Exact parent and leg</option><option value="auto">Automatic: outermost open slot under…</option></select></label>
        <label>Parent member ID (exact)<input name="to_parent_id" maxlength="110"></label>
        <label>Leg (exact)<select name="to_leg"><option value="L">Left</option><option value="R">Right</option></select></label>
        <label>Start under (automatic)<input name="auto_under" maxlength="110" value="<?= esc((string)$member['sponsor_id']) ?>"></label>
        <label>Leg (automatic)<select name="auto_leg"><option value="auto">Weaker leg</option><option value="L">Left</option><option value="R">Right</option></select></label>
        <label class="wide">Reason<input name="reason" required minlength="5" maxlength="500"></label>
        <div class="wide"><button class="btn btn-out" type="submit"<?= in_array('placement', $pendingTypes, true) ? ' disabled' : '' ?>>Request placement change</button></div>
      </form>
      <p class="mnote">Their whole binary team moves with them. Volume events already recorded are not rewritten by the move.</p>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="adm-panel"><h2 class="adm-panel-h">Audit trail</h2>
  <table class="adm-table"><tr><th>When</th><th>What</th><th>Details</th><th>Reason</th><th>Operator</th></tr>
  <?php if (!$audit): ?><tr><td colspan="5" class="adm-empty">No admin changes recorded yet.</td></tr><?php endif; ?>
  <?php foreach ($audit as $row): ?><tr><td><?= esc($row['created_at']) ?></td><td><?= esc(us_label(str_replace('_', ' ', (string)$row['action']))) ?></td><td><code style="font-size:.72rem;overflow-wrap:anywhere"><?= esc(strlen((string)$row['detail_json']) > 400 ? substr((string)$row['detail_json'], 0, 400).'…' : (string)$row['detail_json']) ?></code></td><td><?= esc($row['reason']) ?></td><td><?= esc($row['operator_id']) ?></td></tr><?php endforeach; ?>
  </table>
</div>
<?php admin_foot();
