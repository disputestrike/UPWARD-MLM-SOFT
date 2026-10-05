<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/stockists.php';

if (!admin_role_allows(['fulfilment', 'finance', 'admin'])) {
    http_response_code(403);
    exit('A named fulfilment, finance or admin operator is required.');
}
$db = db();
$operator = admin_operator_id();
$canDecide = admin_role_allows(['fulfilment', 'admin']);
$canConfigure = admin_role_allows(['admin']);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } elseif ($action === 'decide') {
        if (!$canDecide) $error = 'A fulfilment or admin operator decides stockist accounts.';
        else {
            [$ok, $result] = stockist_decide($db, (string)($_POST['stockist_id'] ?? ''), (string)($_POST['decision'] ?? ''), $operator, (string)($_POST['note'] ?? ''));
            if ($ok) $message = $result; else $error = $result;
        }
    } elseif ($action === 'settings') {
        if (!$canConfigure) $error = 'Only an admin can change stockist settings.';
        else {
            [$ok, $result] = stockist_settings_save($db, $_POST, $operator, (string)($_POST['reason'] ?? ''));
            if ($ok) $message = $result; else $error = $result;
        }
    } else {
        $error = 'Choose a valid action.';
    }
}

$statuses = ['pending', 'active', 'suspended', 'rejected', 'closed'];
$status = (string)($_GET['status'] ?? '');
if (!in_array($status, $statuses, true)) $status = '';
$countries = countries_all();
$country = strtoupper((string)($_GET['country'] ?? ''));
if (!isset($countries[$country])) $country = '';
$rows = stockist_list($db, $status, $country);
$counts = array_fill_keys($statuses, 0);
foreach (stockist_list($db) as $row) if (isset($counts[$row['status']])) $counts[$row['status']]++;
$audit = settings_audit_recent(10, 'stockist.');
$decisions = [
    'pending' => ['approve' => 'Approve', 'reject' => 'Reject'],
    'active' => ['suspend' => 'Suspend', 'close' => 'Close'],
    'suspended' => ['reactivate' => 'Reactivate', 'close' => 'Close'],
];

admin_head('Stockists', 'stockists');
admin_pagehead('Stockists', 'Brand Partners approved to hold stock, hand over collected orders and sell over the counter.');
if ($message) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="dgrid">
  <div class="dstat"><div class="dlab">Programme</div><div class="dval"><?= stockist_enabled() ? 'On' : 'Off' ?></div><div class="dsub">Checkout pickup and stock purchases</div></div>
  <div class="dstat"><div class="dlab">Applications waiting</div><div class="dval"><?= number_format($counts['pending']) ?></div></div>
  <div class="dstat"><div class="dlab">Active stockists</div><div class="dval"><?= number_format($counts['active']) ?></div></div>
  <div class="dstat"><div class="dlab">Suspended</div><div class="dval"><?= number_format($counts['suspended']) ?></div></div>
</div>

<div class="dpanel" style="margin-top:18px">
  <h3>Stockist accounts</h3>
  <form class="asearch" method="get">
    <select name="status"><option value="">All statuses</option><?php foreach ($statuses as $option): ?><option value="<?= esc($option) ?>"<?= $status === $option ? ' selected' : '' ?>><?= esc(ucfirst($option)) ?></option><?php endforeach; ?></select>
    <select name="country"><option value="">All countries</option><?php foreach ($countries as $code => $row): ?><option value="<?= esc($code) ?>"<?= $country === $code ? ' selected' : '' ?>><?= esc($row['name']) ?></option><?php endforeach; ?></select>
    <button class="btn btn-teal">Filter</button>
  </form>
  <table class="dtable">
    <tr><th>Stockist</th><th>Brand Partner</th><th>Location</th><th class="r">Units</th><th>Status</th><th>Decision</th></tr>
    <?php if (!$rows): ?>
      <tr><td colspan="6">No stockists match.</td></tr>
    <?php else: foreach ($rows as $row): ?>
      <tr>
        <td><a href="/m/admin/stockist-view.php?id=<?= rawurlencode((string)$row['stockist_id']) ?>"><?= esc($row['name']) ?></a><br><span class="adm-muted"><?= esc($row['stockist_id']) ?></span></td>
        <td><?= esc($row['member_id']) ?><br><span class="adm-muted"><?= esc($row['email']) ?> &middot; <?= esc($row['phone']) ?></span></td>
        <td><?= esc($row['address']) ?><br><?= esc(trim($row['city'].', '.$row['state'], ', ')) ?> <?= esc($row['country_code']) ?></td>
        <td class="r"><?= number_format((int)$row['units']) ?></td>
        <td><?= a_pill($row['status']) ?><?php if ($row['decided_by'] !== ''): ?><br><span class="adm-muted"><?= esc($row['decided_by']) ?></span><?php endif; ?><?php if ($row['decision_note'] !== ''): ?><br><span class="adm-muted"><?= esc($row['decision_note']) ?></span><?php endif; ?></td>
        <td>
          <?php if ($canDecide && isset($decisions[$row['status']])): ?>
            <form method="post" style="display:flex;gap:6px;flex-wrap:wrap">
              <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
              <input type="hidden" name="action" value="decide">
              <input type="hidden" name="stockist_id" value="<?= esc($row['stockist_id']) ?>">
              <input name="note" maxlength="500" placeholder="Reason (needed to reject, suspend or close)">
              <?php foreach ($decisions[$row['status']] as $decision => $label): ?>
                <button class="abtn <?= in_array($decision, ['approve', 'reactivate'], true) ? 'ok' : 'bad' ?>" name="decision" value="<?= esc($decision) ?>"><?= esc($label) ?></button>
              <?php endforeach; ?>
            </form>
          <?php else: ?>&mdash;<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>

<div class="dcols">
  <section class="dpanel">
    <h3>Programme settings</h3>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <input type="hidden" name="action" value="settings">
      <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="enabled" value="1"<?= stockist_enabled() ? ' checked' : '' ?><?= $canConfigure ? '' : ' disabled' ?>> Offer pickup from stockists at checkout and accept stock purchase requests</label>
      <label>Buyer code lifetime (minutes)</label>
      <input type="number" name="handover_code_minutes" min="5" max="10080" value="<?= (int)stockist_handover_minutes() ?>"<?= $canConfigure ? '' : ' disabled' ?>>
      <label>Delivery fee to the stockist (points per bottle handed over)</label>
      <input type="number" name="delivery_fee_points_per_bottle" min="0" max="100" step="0.01" value="<?= esc((string)setting('stockist.delivery_fee_points_per_bottle', 1)) ?>"<?= $canConfigure ? '' : ' disabled' ?>>
      <label>Reason for the change</label>
      <input name="reason" maxlength="255"<?= $canConfigure ? ' required' : ' disabled' ?>>
      <p class="adm-muted">The weekly commission run pays the delivery fee for each order a stockist hands over, inside the 40% limit. Changes are recorded with your name and reason.</p>
      <button class="btn btn-teal"<?= $canConfigure ? '' : ' disabled' ?>>Save settings</button>
    </form>
  </section>
  <section class="dpanel">
    <h3>Settings history</h3>
    <table class="dtable">
      <tr><th>Setting</th><th>Change</th><th>By</th></tr>
      <?php if (!$audit): ?>
        <tr><td colspan="3">No changes yet.</td></tr>
      <?php else: foreach ($audit as $row): ?>
        <tr><td><?= esc($row['setting_key']) ?></td><td><?= esc((string)$row['old_value_json']) ?> &rarr; <?= esc($row['new_value_json']) ?><br><span class="adm-muted"><?= esc($row['reason']) ?></span></td><td><?= esc($row['changed_by']) ?><br><span class="adm-muted"><?= esc($row['changed_at']) ?></span></td></tr>
      <?php endforeach; endif; ?>
    </table>
  </section>
</div>
<?php admin_foot(); ?>
