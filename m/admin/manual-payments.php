<?php
/* Proof-of-payment queue (bank transfer, mobile money, cash deposit) and open bank-transfer
   reservations. One operator verifies a payment against the bank or provider; a different
   operator applies it to the paid-order pipeline. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/operations_control.php';
require_once __DIR__.'/../inc/bank_transfer.php';
if (!admin_role_allows(['finance','admin'])) { http_response_code(403); exit('Finance or admin role required.'); }

$db = db();
$operator = admin_operator_id();
$msg = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $error = 'Session expired. Please retry.';
  } else {
    $act = (string)($_POST['act'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    /* the order behind the proof or the reservation must be in a country this operator may see (admin_country_scope()) */
    $outOfScope = false;
    if (admin_country_limited() && in_array($act, ['verify','reject','apply','extend'], true)) {
      $scopeRef = strtoupper(trim((string)($_POST['order_ref'] ?? '')));
      if ($act !== 'extend') {
        $refStmt = $db->prepare('SELECT order_ref FROM m_manual_payment_submissions WHERE id=? LIMIT 1');
        $refStmt->bind_param('i', $id); $refStmt->execute();
        $scopeRef = (string)(($refStmt->get_result()->fetch_row() ?: [''])[0]);
      }
      $outOfScope = !admin_order_in_scope($db, $scopeRef);
    }
    if ($outOfScope) {
      http_response_code(404);
      $error = 'Payment not found.';
    } elseif ($act === 'verify') {
      [$ok, $text] = payment_proof_verify($db, $id, $operator, (string)($_POST['verification_method'] ?? ''), (string)($_POST['verification_reference'] ?? ''), (string)($_POST['note'] ?? ''));
      if ($ok) $msg = $text; else $error = $text;
    } elseif ($act === 'reject') {
      [$ok, $text] = payment_proof_reject($db, $id, $operator, (string)($_POST['note'] ?? ''));
      if ($ok) $msg = $text; else $error = $text;
    } elseif ($act === 'apply') {
      $stmt = $db->prepare('SELECT order_ref FROM m_manual_payment_submissions WHERE id=? LIMIT 1');
      $stmt->bind_param('i', $id);
      $stmt->execute();
      $row = $stmt->get_result()->fetch_assoc();
      /* Bank-transfer orders consume the stock held at reservation; older reserved orders
         take stock at this point. Both keep the verifier and applier different people. */
      $result = ($row && bank_transfer_order($db, (string)$row['order_ref']))
        ? bank_transfer_apply_verified_payment($db, $id, $operator)
        : manual_payment_finalize($db, $id, $operator);
      if ($result['ok']) $msg = $result['message']; else $error = $result['message'];
    } elseif ($act === 'extend') {
      [$ok, $text] = bank_transfer_extend_hold($db, strtoupper(trim((string)($_POST['order_ref'] ?? ''))), (int)($_POST['hours'] ?? 24), $operator);
      if ($ok) $msg = $text; else $error = $text;
    }
  }
}

$rows = a_rows("SELECT s.*,o.total order_total,o.payment_status,o.email,b.payment_reference bt_reference,b.amount bt_amount,b.status bt_status
  FROM m_manual_payment_submissions s
  LEFT JOIN m_orders o ON o.ref=s.order_ref
  LEFT JOIN m_bank_transfer_orders b ON b.order_ref=s.order_ref
  WHERE ".admin_order_scope_sql('s.order_ref')."
  ORDER BY FIELD(s.status,'submitted','verified','applied','rejected'),s.id DESC LIMIT 250");
$search = strtoupper(trim((string)($_GET['q'] ?? '')));
$reservations = [];
if ($db) {
  if ($search !== '') {
    $like = '%'.$search.'%';
    $stmt = $db->prepare("SELECT b.*,o.name,o.total FROM m_bank_transfer_orders b LEFT JOIN m_orders o ON o.ref=b.order_ref WHERE (b.payment_reference LIKE ? OR b.order_ref LIKE ? OR UPPER(b.email) LIKE ?) AND ".admin_order_scope_sql('b.order_ref')." ORDER BY b.id DESC LIMIT 100");
    $stmt->bind_param('sss', $like, $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $reservations[] = $row;
  } else {
    $reservations = a_rows("SELECT b.*,o.name,o.total FROM m_bank_transfer_orders b LEFT JOIN m_orders o ON o.ref=b.order_ref WHERE b.status IN ('awaiting_payment','proof_submitted') AND ".admin_order_scope_sql('b.order_ref')." ORDER BY b.hold_expires_at LIMIT 200");
  }
}

admin_head('Manual payments', 'manual-payments');
admin_pagehead('Manual payment verification', 'Private proof storage, duplicate detection, bank/provider verification, and two-person application to the paid-order pipeline.');
if ($msg) echo '<div class="auth-alert adm-ok">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-panel">
  <h2 class="adm-panel-h">Proofs of payment</h2>
  <table class="adm-table">
    <tr><th>Submission</th><th>Order / payer</th><th>Payment</th><th>Status</th><th>Control</th></tr>
    <?php if (!$rows): ?>
      <tr><td colspan="5" class="adm-empty">No manual payment proofs.</td></tr>
    <?php else: foreach ($rows as $row): ?>
      <tr>
        <td><?= esc($row['submission_ref']) ?><br><a class="adm-link" href="/m/admin/manual-proof.php?id=<?= (int)$row['id'] ?>">View private proof</a></td>
        <td><a class="adm-link" href="/m/admin/orders.php?id=<?= rawurlencode($row['order_ref']) ?>"><?= esc($row['order_ref']) ?></a><br><span class="adm-muted"><?= esc($row['email']) ?></span><br><span class="adm-muted">Payer: <?= esc($row['payer_name']) ?></span></td>
        <td><?= esc($row['provider'].' · '.$row['currency'].' '.number_format((float)$row['amount'], 2)) ?><br><span class="adm-muted">Bank ref: <?= esc($row['transaction_ref']) ?></span>
          <?php if ($row['bt_reference']): ?><br><span class="adm-muted">Look for narration <b><?= esc($row['bt_reference']) ?></b>, amount due <?= esc(number_format((float)$row['bt_amount'], 2)) ?></span><?php endif; ?></td>
        <td><?= a_pill($row['status']) ?><br><span class="adm-muted"><?= esc($row['verification_method'].' '.$row['verification_reference']) ?></span><?php if ($row['verified_by']): ?><br><span class="adm-muted">Verified by <?= esc($row['verified_by']) ?></span><?php endif; ?></td>
        <td>
        <?php if ($row['status'] === 'submitted'): ?>
          <form method="post" style="display:grid;gap:.35rem;min-width:220px">
            <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <select name="verification_method"><option value="bank_portal">Bank portal</option><option value="provider_api">Provider API</option><option value="bank_statement">Bank statement</option></select>
            <input name="verification_reference" placeholder="Verification reference" required>
            <input name="note" placeholder="Verification note (required to reject)">
            <button class="btn btn-teal" name="act" value="verify">Verify independently</button>
            <button class="btn btn-out" name="act" value="reject" formnovalidate>Reject</button>
          </form>
        <?php elseif ($row['status'] === 'verified' && !hash_equals((string)$row['verified_by'], $operator)): ?>
          <form method="post" style="display:grid;gap:.35rem"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <button class="btn btn-teal" name="act" value="apply">Apply paid order</button>
            <input name="note" placeholder="Rejection note"><button class="btn btn-out" name="act" value="reject">Reject</button>
          </form>
        <?php elseif ($row['status'] === 'verified'): ?>
          <span class="adm-muted">Different operator required</span>
        <?php else: ?>
          <span class="adm-muted"><?= esc($row['applied_by'] ?: $row['rejected_by']) ?></span>
        <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">Bank-transfer reservations</h2>
  <p class="adm-muted">Orders reserved for bank transfer hold their stock for <?= (int)bank_transfer_hold_hours() ?> hours (Payment settings). Unpaid reservations with no proof under review are released automatically when the hold ends.</p>
  <form method="get" class="asearch"><input name="q" value="<?= esc($search) ?>" placeholder="Payment reference, order or email"><button class="btn btn-out" type="submit">Find</button></form>
  <table class="adm-table">
    <tr><th>Reference</th><th>Order</th><th>Amount due</th><th>Status</th><th>Hold until</th><th>Control</th></tr>
    <?php if (!$reservations): ?>
      <tr><td colspan="6" class="adm-empty"><?= $search !== '' ? 'No reservation matches.' : 'No open bank-transfer reservations.' ?></td></tr>
    <?php else: foreach ($reservations as $row): ?>
      <tr>
        <td><b><?= esc($row['payment_reference']) ?></b></td>
        <td><a class="adm-link" href="/m/admin/orders.php?id=<?= rawurlencode($row['order_ref']) ?>"><?= esc($row['order_ref']) ?></a><br><span class="adm-muted"><?= esc(trim(($row['name'] ?? '').' '.$row['email'])) ?></span></td>
        <td><?= esc($row['currency'].' '.number_format((float)$row['amount'], 2)) ?><?php if ((float)$row['total'] > (float)$row['amount'] + 0.004): ?><br><span class="adm-muted">Order total <?= esc(number_format((float)$row['total'], 2)) ?> (rest from earnings)</span><?php endif; ?></td>
        <td><?= a_pill($row['status']) ?><?php if ((int)$row['extended_count'] > 0): ?><br><span class="adm-muted">Extended <?= (int)$row['extended_count'] ?>&times;</span><?php endif; ?></td>
        <td><?= esc($row['hold_expires_at']) ?></td>
        <td>
          <?php if (in_array($row['status'], ['awaiting_payment','proof_submitted'], true)): ?>
          <form method="post" style="display:flex;gap:.35rem;align-items:center"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="order_ref" value="<?= esc($row['order_ref']) ?>">
            <select name="hours"><option value="24">+24 h</option><option value="48">+48 h</option><option value="72">+72 h</option></select>
            <button class="btn btn-out" name="act" value="extend">Extend hold</button>
          </form>
          <?php else: ?><span class="adm-muted"><?= esc($row['closed_reason']) ?></span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>
<?php admin_foot();
