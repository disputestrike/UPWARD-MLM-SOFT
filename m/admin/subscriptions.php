<?php
/* Admin Smartship subscriptions: list, failed queue, manual retry, pause/cancel with audit. */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/smartship.php';
admin_guard();

$db = db();
$operator = admin_operator_id() ?: 'legacy-admin';
$canAct = !admin_operator_auth_requested() || admin_role_allows(['finance', 'admin']);
$canRead = $canAct || admin_role_allows(['support', 'viewer']) || !admin_operator_auth_requested();
if (!$canRead) { http_response_code(403); exit('Subscription access denied.'); }

$msg = '';
$error = '';
/* a country-limited operator sees and changes their countries' Smartships only (admin_country_scope() in inc.php) */
$scope = admin_country_scope_sql('country_code');
$scopeS = admin_country_scope_sql('s.country_code');
if ($db && $_SERVER['REQUEST_METHOD'] === 'POST' && admin_country_limited() && (int)a_scalar('SELECT COUNT(*) FROM m_subscriptions WHERE id='.(int)($_POST['id'] ?? 0).' AND '.$scope, 0) !== 1) {
  http_response_code(404);
  $error = 'Smartship not found.';
} elseif ($db && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $error = 'Your session expired. Please try again.';
  } elseif (!$canAct) {
    $error = 'Your role can read Smartship records but cannot change them.';
  } else {
    $sid = (int)($_POST['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $reason = trim((string)($_POST['reason'] ?? ''));
    if ($action === 'retry') {
      if ($reason === '') $error = 'A reason is required.';
      else {
        smartship_audit($db, $sid, 'admin_retry_requested', 'admin', $operator, $reason);
        $result = smartship_run_one($db, $sid, date('Y-m-d H:i:s'));
        $msg = !empty($result['ok']) ? 'Retry ran: '.(string)($result['code'] ?? 'ok') : 'Retry recorded: '.(string)($result['code'] ?? 'failed');
      }
    } elseif (in_array($action, ['pause', 'resume', 'cancel'], true)) {
      $result = smartship_admin_status($db, $sid, $action, $reason, $operator);
      if (!empty($result['ok'])) $msg = $result['message']; else $error = $result['message'];
    } else {
      $error = 'Unknown action.';
    }
  }
}

$filter = (string)($_GET['f'] ?? 'all');
if (!in_array($filter, ['active', 'paused', 'cancelled', 'failed', 'all'], true)) $filter = 'all';
$subs = [];
if ($db) {
  if ($filter === 'failed') {
    /* a renewal whose payment waits for a person (smartship_needs_review_sql) is in this queue until it is settled */
    $sql = "SELECT s.* FROM m_subscriptions s WHERE (s.failure_count>0 OR ".smartship_needs_review_sql('s.id')." OR EXISTS (SELECT 1 FROM m_smartship_runs r WHERE r.subscription_id=s.id AND r.outcome IN ('failed','paused') AND r.created_at>DATE_SUB(NOW(),INTERVAL 30 DAY))) AND {$scopeS} ORDER BY s.failure_count DESC,s.next_run_at ASC LIMIT 300";
    $res = $db->query($sql);
  } elseif ($filter === 'all') {
    $res = $db->query("SELECT * FROM m_subscriptions WHERE {$scope} ORDER BY id DESC LIMIT 300");
  } elseif ($filter === 'cancelled') {
    $res = $db->query("SELECT * FROM m_subscriptions WHERE status IN ('cancelled','canceled') AND {$scope} ORDER BY COALESCE(next_run_at, CONCAT(next_ship,' 00:00:00')) ASC,id DESC LIMIT 300");
  } else {
    $stmt = $db->prepare('SELECT * FROM m_subscriptions WHERE status=? AND '.$scope.' ORDER BY COALESCE(next_run_at, CONCAT(next_ship," 00:00:00")) ASC,id DESC LIMIT 300');
    $stmt->bind_param('s', $filter);
    $stmt->execute();
    $res = $stmt->get_result();
  }
  if ($res) while ($row = $res->fetch_assoc()) $subs[] = $row;
}
$counts = ['all'=>0,'active'=>0,'paused'=>0,'cancelled'=>0,'failed'=>0];
if ($db) {
  $res = $db->query('SELECT status,COUNT(*) c FROM m_subscriptions WHERE '.$scope.' GROUP BY status');
  if ($res) while ($row = $res->fetch_assoc()) { $counts[smartship_clean_status((string)$row['status'])] = (int)$row['c']; $counts['all'] += (int)$row['c']; }
  $res = $db->query("SELECT COUNT(*) c FROM m_subscriptions s WHERE (s.failure_count>0 OR ".smartship_needs_review_sql('s.id').") AND {$scopeS}");
  if ($res && ($row = $res->fetch_assoc())) $counts['failed'] = (int)$row['c'];
}
$csrf = csrf_token();

admin_head('Smartship', 'subscriptions');
admin_pagehead('Smartship', ($counts['active'] ?? 0).' active automatic reorder subscriptions.');
?>
<?php if ($msg): ?><div class="adm-note"><?= esc($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="adm-note" style="border-color:#f0b8a8;color:#8a2f1d"><?= esc($error) ?></div><?php endif; ?>

<div class="adm-filters">
  <?php foreach (['active'=>'Active','paused'=>'Paused','cancelled'=>'Canceled','failed'=>'Failed queue','all'=>'All'] as $k=>$lab): ?>
    <a href="/m/admin/subscriptions.php?f=<?= esc($k) ?>" class="<?= $filter===$k?'on':'' ?>"><?= esc($lab) ?> <span class="adm-count"><?= (int)($counts[$k] ?? 0) ?></span></a>
  <?php endforeach; ?>
</div>

<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Owner</th><th>Items</th><th>Payment</th><th>Next run</th><th>Status</th><th>Failures</th><th>Recent runs</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$subs): ?>
      <tr><td colspan="8" class="adm-empty">No Smartship subscriptions here.</td></tr>
    <?php else: foreach ($subs as $s):
      $sid = (int)$s['id'];
      $status = smartship_clean_status((string)$s['status']);
      $items = $db ? smartship_items($db, $s) : [];
      $runs = [];
      /* an earlier renewal whose payment only a person can settle (a PayPal renewal that got no answer, or a payment parked
         in Payments to review): it is never charged again until that is done */
      $reviewRef = $db ? smartship_needs_review_ref($db, $sid) : '';
      if ($db) {
        $stmt = $db->prepare('SELECT * FROM m_smartship_runs WHERE subscription_id=? ORDER BY id DESC LIMIT 3');
        $stmt->bind_param('i', $sid); $stmt->execute(); $rr = $stmt->get_result();
        while ($row = $rr->fetch_assoc()) $runs[] = $row;
      }
    ?>
      <tr>
        <td><b><?= esc($s['email'] ?: 'unknown') ?></b><br><span class="adm-muted"><?= esc(($s['owner_kind'] ?? 'customer') === 'partner' ? 'Brand Partner '.($s['member_id'] ?: $s['person_ref']) : ($s['user_id'] ?: 'customer')) ?></span></td>
        <td>
          <?php foreach ($items as $line): $p = product((int)$line['product_id']); ?>
            <div><?= esc($p['product_name'] ?? ('#'.(int)$line['product_id'])) ?> &times; <?= (int)$line['qty'] ?></div>
          <?php endforeach; ?>
        </td>
        <td><?= esc($s['payment_method'] === 'bank_transfer' ? 'Bank transfer' : ($s['payment_method'] === 'paypal' ? 'PayPal saved payments' : 'Paystack')) ?><br><span class="adm-muted"><?= esc($s['country_code'].' '.$s['currency']) ?></span></td>
        <td><?= esc($s['next_run_at'] ?: $s['next_ship'] ?: '—') ?></td>
        <td><?= a_pill($status) ?><?php if ($s['paused_reason']): ?><br><span class="adm-muted"><?= esc($s['paused_reason']) ?></span><?php endif; ?><?php if ($reviewRef !== ''): ?><br><span class="apill warn">payment needs review</span><br><span class="adm-muted">Renewal <?= esc($reviewRef) ?> got no confirmed result and is not charged again. Check it with the provider, then close it in <a href="/m/admin/payment-review.php">Payments to review</a>.</span><?php endif; ?></td>
        <td><?= (int)$s['failure_count'] ?></td>
        <td>
          <?php if (!$runs): ?><span class="adm-muted">No runs</span><?php else: foreach ($runs as $run): ?>
            <div><?= esc($run['run_date'].' '.$run['outcome']) ?><?= $run['order_ref'] ? ' · '.esc($run['order_ref']) : '' ?></div>
          <?php endforeach; endif; ?>
        </td>
        <td class="r adm-actions">
          <?php if ($canAct): ?>
            <form method="post" action="/m/admin/subscriptions.php?f=<?= esc($filter) ?>" style="display:grid;gap:.25rem;min-width:190px">
              <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
              <input type="hidden" name="id" value="<?= $sid ?>">
              <input name="reason" required maxlength="500" placeholder="Reason" style="padding:.4rem;border:1px solid var(--line);border-radius:8px">
              <div style="display:flex;gap:.25rem;justify-content:flex-end;flex-wrap:wrap">
                <?php if ($status === 'active'): ?><button class="abtn" name="action" value="pause">Pause</button><?php endif; ?>
                <?php if ($status === 'paused'): ?><button class="abtn ok" name="action" value="resume">Resume</button><?php endif; ?>
                <?php if ($status !== 'cancelled'): ?><button class="abtn bad" name="action" value="cancel">Cancel</button><?php endif; ?>
                <button class="abtn ok" name="action" value="retry">Retry</button>
              </div>
            </form>
          <?php else: ?>
            <span class="adm-muted">Read only</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<div class="adm-panel" style="margin-top:18px">
  <h3>Audit</h3>
  <table class="adm-table">
    <thead><tr><th>When</th><th>Subscription</th><th>Action</th><th>Actor</th><th>Reason</th></tr></thead>
    <tbody>
      <?php $audit = $db ? $db->query('SELECT a.* FROM m_smartship_audit a WHERE EXISTS (SELECT 1 FROM m_subscriptions s WHERE s.id=a.subscription_id AND '.$scopeS.') OR '.(admin_country_limited() ? '1=0' : '1=1').' ORDER BY a.id DESC LIMIT 30') : null; if (!$audit || $audit->num_rows === 0): ?>
        <tr><td colspan="5" class="adm-empty">No audit entries yet.</td></tr>
      <?php else: while ($row = $audit->fetch_assoc()): ?>
        <tr><td><?= esc($row['created_at']) ?></td><td>#<?= (int)$row['subscription_id'] ?></td><td><?= esc(us_label($row['action'])) ?></td><td><?= esc($row['actor_type'].':'.$row['actor_id']) ?></td><td><?= esc($row['reason']) ?></td></tr>
      <?php endwhile; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
