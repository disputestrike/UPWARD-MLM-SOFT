<?php
/*
 * Approved-partner payout control.
 *
 * Customer requests reserve funds atomically. One named finance/admin operator
 * approves; a different named finance/admin operator records an externally
 * verified provider payment. Rejection releases the reservation.
 */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/commission.php';
admin_guard();

$operatorId = admin_operator_id();
if (!payouts_enabled() || $operatorId === '' || !admin_role_allows(['finance','admin'])) {
  http_response_code(403);
  admin_head('Payouts', 'payouts');
  admin_pagehead('Payouts', 'Named finance/admin access and the payout release gate are required.');
  echo '<div class="adm-panel"><p class="adm-empty">Payout processing is disabled.</p></div>';
  admin_foot();
  exit;
}

$msg = '';
$error = '';
/* A referral payout request records no country, so an operator limited to some countries neither sees nor decides one;
   an operator without a country limit, or the admin role, does. */
$limited = admin_country_limited();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $error = 'Session expired. Please retry.';
  } elseif ($limited) {
    http_response_code(404);
    $error = 'Payout not found.';
  } else {
    $decision = strtolower(trim((string)($_POST['decision'] ?? '')));
    $requestId = (int)($_POST['id'] ?? 0);
    $note = trim((string)($_POST['note'] ?? ''));
    $providerRef = trim((string)($_POST['provider_ref'] ?? ''));
    if (!in_array($decision, ['approve','reject','paid'], true) || $requestId <= 0) {
      $error = 'Choose a valid payout action.';
    } elseif ($decision === 'reject' && ($note === '' || strlen($note) > 500)) {
      $error = 'A rejection note is required.';
    } elseif ($decision === 'paid' && (strlen($providerRef) < 6 || strlen($providerRef) > 120)) {
      $error = 'Enter the provider payment reference.';
    } else {
      $result = partner_payout_decide($requestId, $operatorId, $decision, $note, $providerRef);
      if (!$result) {
        $error = 'The payout action was blocked. Check its status, balance, and two-person control.';
      } else {
        $msg = 'Payout '.$result['request_ref'].' is now '.$result['status'].'.';
      }
    }
  }
}

/* last_paid_email: where this partner's most recent paid cash-out made before this one went. A request to a different
   address is flagged in the Destination column (security review 2026-12-03). */
$rows = a_rows("SELECT p.*,b.available,b.reserved,
    (SELECT q.paypal_email FROM m_payout_requests q
      WHERE q.status='paid' AND q.id<p.id
        AND (q.partner_profile_id=p.partner_profile_id OR (p.partner_profile_id IS NULL AND q.user_id=p.user_id))
      ORDER BY q.paid_at DESC,q.id DESC LIMIT 1) AS last_paid_email
  FROM m_payout_requests p
  LEFT JOIN m_partner_balances b ON b.partner_profile_id=p.partner_profile_id
  WHERE ".($limited ? '1=0' : '1=1')."
  ORDER BY FIELD(p.status,'requested','approved','paid','rejected'),p.id DESC LIMIT 200");

admin_head('Payouts', 'payouts');
admin_pagehead('Referral program payouts', 'The approved-partner (affiliate) referral program only. Brand Partner commissions and payouts are in Admin > Compensation.');
if ($msg) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
if ($limited) echo '<div class="adm-panel"><p class="adm-note">'.esc(admin_country_scope_label()).' Referral payout requests record no country, so an operator without a country limit handles them.</p></div>';
?>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>Request</th><th>Partner</th><th>Destination</th><th class="r">Amount</th><th>Status</th><th>Controls</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="6" class="adm-empty">No payout requests.</td></tr>
    <?php else: foreach ($rows as $row): ?>
      <tr>
        <td><?= esc($row['request_ref'] ?: '#'.$row['id']) ?><br><span class="adm-muted"><?= esc($row['created_at']) ?></span></td>
        <td><?= esc($row['user_id']) ?><br><span class="adm-muted">available <?= money($row['available'] ?? 0) ?> · reserved <?= money($row['reserved'] ?? 0) ?></span></td>
        <td><?= esc($row['paypal_email']) ?>
          <?php $lastPaid = strtolower(trim((string)($row['last_paid_email'] ?? ''))); $payTo = strtolower(trim((string)$row['paypal_email'])); $account = strtolower(trim((string)($row['email'] ?? '')));
          if ($lastPaid !== '' && $lastPaid !== $payTo): ?>
            <br><span class="apill bad" data-q="payout-new-destination">New PayPal address</span>
            <br><span class="adm-muted">Last paid to <?= esc($lastPaid) ?>. Confirm with the partner before paying.</span>
          <?php elseif ($lastPaid === '' && $account !== '' && $account !== $payTo): ?>
            <br><span class="apill bad" data-q="payout-new-destination">Not the account email</span>
            <br><span class="adm-muted">First cash-out, and the account email is <?= esc($account) ?>. Confirm with the partner before paying.</span>
          <?php endif; ?>
        </td>
        <td class="r"><b><?= esc($row['currency']).' '.number_format((float)$row['amount'], 2) ?></b></td>
        <td><?= a_pill($row['status']) ?>
          <?php if ($row['approved_by'] !== ''): ?><br><span class="adm-muted">approved by <?= esc($row['approved_by']) ?></span><?php endif; ?>
          <?php if ($row['paid_by'] !== ''): ?><br><span class="adm-muted">paid by <?= esc($row['paid_by']) ?></span><?php endif; ?>
          <?php if ($row['provider_ref'] !== ''): ?><br><span class="adm-muted">provider <?= esc($row['provider_ref']) ?></span><?php endif; ?>
        </td>
        <td>
          <?php if ($row['status'] === 'requested'): ?>
            <form method="post" action="/m/admin/payouts.php" style="display:grid;gap:.35rem;min-width:210px">
              <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <input name="note" maxlength="500" placeholder="Decision note">
              <div style="display:flex;gap:.35rem">
                <button class="abtn ok" name="decision" value="approve" type="submit">Approve reserve</button>
                <button class="abtn bad" name="decision" value="reject" type="submit">Reject</button>
              </div>
            </form>
          <?php elseif ($row['status'] === 'approved'): ?>
            <?php if (!hash_equals((string)$row['approved_by'], $operatorId)): ?>
              <form method="post" action="/m/admin/payouts.php" style="display:grid;gap:.35rem;min-width:210px">
                <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                <input name="provider_ref" maxlength="120" placeholder="Provider payment reference" required>
                <input name="note" maxlength="500" placeholder="Optional payment note">
                <div style="display:flex;gap:.35rem">
                  <button class="abtn ok" name="decision" value="paid" type="submit">Record paid</button>
                  <button class="abtn bad" name="decision" value="reject" type="submit">Release</button>
                </div>
              </form>
            <?php else: ?>
              <span class="adm-muted">A different finance/admin operator must record payment.</span>
            <?php endif; ?>
          <?php else: ?>
            <span class="adm-muted"><?= esc($row['decision_note'] ?: 'Complete') ?></span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
