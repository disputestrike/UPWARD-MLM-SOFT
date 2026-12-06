<?php
/* Payment settings: which payment methods customers see, how long a bank-transfer
   reservation holds stock, Paystack status, and the company bank accounts customers pay into.
   Every setting change is audited with a reason. A new bank account or a change to one only
   goes live after a different named operator approves it. Keys are never shown here. */
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/pay.php';
require_once __DIR__.'/../inc/payments.php';
require_once __DIR__.'/../inc/paystack.php';
require_once __DIR__.'/../inc/bank_transfer.php';
require_once __DIR__.'/../inc/paypal_vault.php';

$operator = admin_operator_id();
if ($operator === '' || !admin_role_allows(['finance','admin'])) {
  http_response_code(403);
  admin_head('Payment settings', 'payment-settings');
  admin_pagehead('Payment settings', 'A named finance or admin operator is required.');
  echo '<div class="adm-panel"><p class="adm-empty">Sign in as a named finance or admin operator to manage payment settings.</p></div>';
  admin_foot();
  exit;
}

$db = db();
$msg = ''; $error = '';
$flagKeys = [
  'payments.bank_transfer_enabled' => 'Offer "Pay by bank transfer" at checkout',
  'payments.paystack_enabled' => 'Offer Paystack (card, bank, USSD) at checkout',
  'payments.earnings_checkout_enabled' => 'Let signed-in Brand Partners pay from their earnings balance',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $error = 'Session expired. Please retry.';
  } elseif (!$db) {
    $error = 'Database unavailable.';
  } else {
    $act = (string)($_POST['act'] ?? '');
    $reason = trim((string)($_POST['reason'] ?? ''));
    if ($act === 'settings') {
      $hours = trim((string)($_POST['bank_transfer_hold_hours'] ?? ''));
      $currencies = array_values(array_intersect(paystack_supported_currencies(), array_map('strtoupper', (array)($_POST['paystack_currencies'] ?? []))));
      if (strlen($reason) < 5) $error = 'Give a reason of at least 5 characters for the change.';
      elseif (!preg_match('/^[0-9]{1,3}$/', $hours) || (int)$hours < 1 || (int)$hours > 336) $error = 'The bank-transfer hold must be between 1 and 336 hours.';
      else {
        try {
          $changes = 0;
          $before = settings_all();
          foreach ($flagKeys as $key => $label) {
            $value = !empty($_POST[str_replace('payments.', '', $key)]);
            if (setting($key, false) !== $value) { setting_save($db, $key, $value, $operator, $reason); $changes++; }
          }
          if ((int)setting('payments.bank_transfer_hold_hours', 72) !== (int)$hours || !array_key_exists('payments.bank_transfer_hold_hours', $before)) {
            setting_save($db, 'payments.bank_transfer_hold_hours', (int)$hours, $operator, $reason); $changes++;
          }
          if (paystack_currencies() !== $currencies || !array_key_exists('payments.paystack_currencies', $before)) {
            setting_save($db, 'payments.paystack_currencies', $currencies, $operator, $reason); $changes++;
          }
          $msg = $changes > 0 ? 'Payment settings saved and audited.' : 'Nothing changed.';
        } catch (Throwable $e) {
          $error = 'Settings could not be saved: '.$e->getMessage();
        }
      }
    } elseif ($act === 'paypal_vault_check') {
      /* asks PayPal whether this app may save PayPal accounts; only a pass is saved (with the date and the mode) */
      $probe = paypal_vault_probe($db, $operator);
      if (!empty($probe['ok'])) $msg = (string)$probe['message']; else $error = (string)$probe['message'];
    } elseif (in_array($act, ['account_create','account_update','account_disable'], true)) {
      [$ok, $text] = bank_account_propose($db, substr($act, 8), (int)($_POST['account_id'] ?? 0), $_POST, $reason, $operator);
      if ($ok) $msg = 'Change '.$text.' recorded. A different finance or admin operator must approve it before customers see it.';
      else $error = $text;
    } elseif (in_array($act, ['change_approve','change_reject'], true)) {
      [$ok, $text] = bank_account_decide($db, (int)($_POST['change_id'] ?? 0), substr($act, 7), (string)($_POST['decision_note'] ?? ''), $operator);
      if ($ok) $msg = $text; else $error = $text;
    }
  }
}

$accounts = a_rows("SELECT * FROM m_bank_accounts ORDER BY FIELD(status,'active','pending_approval','disabled','rejected'),country_code,currency,sort_order,id");
$changes = a_rows("SELECT c.*,a.country_code,a.currency,a.bank_name current_bank FROM m_bank_account_changes c LEFT JOIN m_bank_accounts a ON a.id=c.bank_account_id ORDER BY FIELD(c.status,'pending','approved','rejected'),c.id DESC LIMIT 60");
$audit = settings_audit_recent(30, 'payments.');
$countries = countries_all();
$paystackMode = paystack_mode();
$paystackReason = paystack_unavailable_reason();
$editId = (int)($_GET['edit'] ?? 0);
$editing = null;
foreach ($accounts as $account) if ((int)$account['id'] === $editId && $account['status'] === 'active') $editing = $account;
$yes = static function (bool $value): string { return $value ? '<span class="apill ok">yes</span>' : '<span class="apill warn">no</span>'; };

admin_head('Payment settings', 'payment-settings');
admin_pagehead('Payment settings', 'Payment methods, bank-transfer hold, Paystack status and the bank accounts customers pay into. Account changes need a second operator.');
if ($msg) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($msg).'</div>';
if ($error) echo '<div class="auth-alert" style="margin-bottom:1rem">'.esc($error).'</div>';
?>
<div class="adm-panel">
  <h2 class="adm-panel-h">Payment providers</h2>
  <table class="adm-table">
    <tr><th>Provider</th><th>Status</th><th>Notes</th></tr>
    <tr>
      <td><b>Paystack</b></td>
      <td><?= $paystackReason === '' ? '<span class="apill ok">taking payments ('.esc($paystackMode).' mode)</span>' : '<span class="apill warn">not taking payments</span>' ?></td>
      <td>
        <?php if ($paystackReason !== ''): ?><?= esc($paystackReason) ?><br><?php endif; ?>
        Secret key set: <?= $yes(paystack_secret_key() !== '') ?> &middot; Public key set: <?= $yes(paystack_public_key() !== '') ?> &middot; Mode: <?= esc($paystackMode) ?><br>
        <span class="adm-muted">Keys are read from the environment (PAYSTACK_SECRET_KEY, PAYSTACK_PUBLIC_KEY) and never shown. Test keys (sk_test_) run in test mode; production refuses them.</span><br>
        <span class="adm-muted">Register in the Paystack dashboard &mdash; callback URL: <code><?= esc(paystack_callback_url() ?: 'set APP_URL first') ?></code>, webhook URL: <code><?= esc(paystack_webhook_url() ?: 'set APP_URL first') ?></code></span>
      </td>
    </tr>
    <tr>
      <td><b>PayPal</b></td>
      <td><?= payment_release_ready() ? '<span class="apill ok">taking payments</span>' : '<span class="apill warn">not taking payments</span>' ?></td>
      <td><span class="adm-muted">US dollar orders only. Needs PAYPAL_CLIENT_ID, PAYPAL_SECRET, PAYPAL_WEBHOOK_ID and PAYPAL_MERCHANT_ID; live mode in production.</span>
        <?php $vaultState = paypal_vault_check_state(); $vaultSaved = paypal_vault_verified(); ?>
        <br><b>Saved payments (Smartship renewals in the United States):</b>
        <?php if ($vaultState === 'current'): ?><span class="apill ok">checked</span> on <?= esc((string)$vaultSaved['at']) ?> with the <?= esc((string)$vaultSaved['env']) ?> keys.
        <?php elseif ($vaultState === 'stale'): ?><span class="apill warn">check again</span> The last pass (<?= esc((string)$vaultSaved['at']) ?>, <?= esc((string)($vaultSaved['env'] ?? '')) ?> keys) was for other PayPal keys, so the United States is offered one-time purchase only.
        <?php else: ?><span class="apill warn">not checked</span> The United States is offered one-time purchase only until this check passes.<?php endif; ?>
        <form method="post" action="/m/admin/payment-settings.php" style="margin-top:.45rem">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="act" value="paypal_vault_check">
          <button class="btn btn-out" type="submit">Check PayPal saved payments</button>
        </form>
        <span class="adm-muted">Asks PayPal whether this app may save PayPal accounts (Vault). Nothing is charged. Add VAULT.PAYMENT-TOKEN.CREATED and VAULT.PAYMENT-TOKEN.DELETED to the PayPal webhook.</span>
      </td>
    </tr>
    <tr>
      <td><b>Bank transfer</b></td>
      <td><?= bank_transfer_enabled() ? '<span class="apill ok">on</span>' : '<span class="apill warn">off</span>' ?></td>
      <td><span class="adm-muted">Offered for a country only when it has an approved bank account in the order's currency. Reservations hold stock for <?= (int)bank_transfer_hold_hours() ?> hours.</span></td>
    </tr>
    <tr>
      <td><b>Earnings balance</b></td>
      <td><?= earnings_checkout_enabled() ? '<span class="apill ok">on</span>' : '<span class="apill warn">off</span>' ?></td>
      <td><span class="adm-muted">Points convert at the order country's commission rate. Every use is in the compensation ledger; refunds return it.</span></td>
    </tr>
    <tr>
      <td><b>Stripe</b></td>
      <td><span class="apill neu">reserve</span></td>
      <td><span class="adm-muted">Kept in reserve for a future switch; not offered at checkout.</span></td>
    </tr>
  </table>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">Checkout settings</h2>
  <form method="post" action="/m/admin/payment-settings.php" style="display:grid;gap:.7rem;max-width:720px">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="act" value="settings">
    <?php foreach ($flagKeys as $key => $label): $field = str_replace('payments.', '', $key); ?>
      <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="<?= esc($field) ?>" value="1"<?= payment_setting_flag($key) ? ' checked' : '' ?>> <?= esc($label) ?></label>
    <?php endforeach; ?>
    <label class="field"><span>Bank-transfer hold (hours a reservation keeps its stock)</span><input name="bank_transfer_hold_hours" type="number" min="1" max="336" value="<?= (int)bank_transfer_hold_hours() ?>" required></label>
    <div class="field"><span>Currencies enabled on the Paystack account</span>
      <div style="display:flex;gap:.9rem;flex-wrap:wrap">
        <?php foreach (paystack_supported_currencies() as $code): ?>
          <label style="display:flex;gap:.35rem;align-items:center"><input type="checkbox" name="paystack_currencies[]" value="<?= esc($code) ?>"<?= in_array($code, paystack_currencies(), true) ? ' checked' : '' ?>> <?= esc($code) ?></label>
        <?php endforeach; ?>
      </div>
      <span class="adm-muted">Only check currencies Paystack has enabled for the merchant account.</span>
    </div>
    <label class="field"><span>Reason for the change</span><input name="reason" minlength="5" maxlength="255" required></label>
    <button class="btn btn-teal" type="submit">Save settings</button>
  </form>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">Bank accounts customers pay into</h2>
  <table class="adm-table">
    <tr><th>Country / currency</th><th>Account</th><th>Instructions</th><th>Status</th><th></th></tr>
    <?php if (!$accounts): ?>
      <tr><td colspan="5" class="adm-empty">No bank accounts yet. Bank transfer is not offered until an account is approved.</td></tr>
    <?php else: foreach ($accounts as $account): ?>
      <tr>
        <td><?= esc(($countries[$account['country_code']]['name'] ?? $account['country_code']).' · '.$account['currency']) ?></td>
        <td><b><?= esc($account['bank_name']) ?></b><br><?= esc($account['account_name']) ?><br><?= esc($account['account_number']) ?><?= $account['bank_code'] !== '' ? ' · code '.esc($account['bank_code']) : '' ?></td>
        <td><span class="adm-muted"><?= nl2br(esc((string)$account['instructions'])) ?></span></td>
        <td><?= a_pill($account['status']) ?><br><span class="adm-muted">by <?= esc($account['created_by']) ?><?= $account['approved_by'] !== '' ? ', approved by '.esc($account['approved_by']) : '' ?></span></td>
        <td><?php if ($account['status'] === 'active'): ?><a class="adm-link" href="/m/admin/payment-settings.php?edit=<?= (int)$account['id'] ?>#account-form">Change</a><?php endif; ?></td>
      </tr>
    <?php endforeach; endif; ?>
  </table>

  <h3 id="account-form" style="font-family:var(--font);margin:1.4rem 0 .6rem"><?= $editing ? 'Propose a change to '.esc($editing['bank_name']).' ('.esc($editing['country_code'].' · '.$editing['currency']).')' : 'Propose a new bank account' ?></h3>
  <form method="post" action="/m/admin/payment-settings.php" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:.7rem;align-items:end">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <?php if ($editing): ?><input type="hidden" name="account_id" value="<?= (int)$editing['id'] ?>"><input type="hidden" name="country_code" value="<?= esc($editing['country_code']) ?>"><input type="hidden" name="currency" value="<?= esc($editing['currency']) ?>"><?php else: ?>
    <label class="field"><span>Country</span><select name="country_code" required>
      <?php foreach ($countries as $country): ?><option value="<?= esc($country['country_code']) ?>"><?= esc($country['name'].' ('.$country['currency'].')') ?></option><?php endforeach; ?>
    </select></label>
    <label class="field"><span>Currency</span><input name="currency" maxlength="3" placeholder="NGN" required></label>
    <?php endif; ?>
    <label class="field"><span>Bank</span><input name="bank_name" maxlength="120" required value="<?= esc((string)($editing['bank_name'] ?? '')) ?>"></label>
    <label class="field"><span>Account name</span><input name="account_name" maxlength="190" required value="<?= esc((string)($editing['account_name'] ?? '')) ?>"></label>
    <label class="field"><span>Account number</span><input name="account_number" maxlength="64" required value="<?= esc((string)($editing['account_number'] ?? '')) ?>"></label>
    <label class="field"><span>Bank code / sort code (optional)</span><input name="bank_code" maxlength="40" value="<?= esc((string)($editing['bank_code'] ?? '')) ?>"></label>
    <label class="field"><span>Display order</span><input name="sort_order" type="number" min="0" max="10000" value="<?= (int)($editing['sort_order'] ?? 100) ?>"></label>
    <label class="field" style="grid-column:1/-1"><span>Instructions shown to the customer (optional)</span><textarea name="instructions" rows="3" maxlength="1000"><?= esc((string)($editing['instructions'] ?? '')) ?></textarea></label>
    <label class="field" style="grid-column:1/-1"><span>Reason</span><input name="reason" minlength="5" maxlength="255" required></label>
    <div style="display:flex;gap:.5rem">
      <button class="btn btn-teal" type="submit" name="act" value="<?= $editing ? 'account_update' : 'account_create' ?>"><?= $editing ? 'Propose change' : 'Propose account' ?></button>
      <?php if ($editing): ?><button class="btn btn-out" type="submit" name="act" value="account_disable">Propose switching it off</button><a class="btn btn-out" href="/m/admin/payment-settings.php">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">Bank account changes</h2>
  <table class="adm-table">
    <tr><th>Change</th><th>What</th><th>Requested</th><th>Status</th><th>Second operator</th></tr>
    <?php if (!$changes): ?>
      <tr><td colspan="5" class="adm-empty">No bank account changes yet.</td></tr>
    <?php else: foreach ($changes as $change):
      $proposed = json_decode((string)$change['proposed_json'], true) ?: [];
      $before = json_decode((string)$change['before_json'], true) ?: []; ?>
      <tr>
        <td><?= esc($change['change_ref']) ?><br><span class="adm-muted"><?= esc($change['action']) ?> · <?= esc($change['country_code'].' '.$change['currency']) ?></span></td>
        <td>
          <?php if ($change['action'] === 'disable'): ?>Switch off <?= esc((string)$change['current_bank']) ?>
          <?php else: foreach (['bank_name'=>'Bank','account_name'=>'Name','account_number'=>'Number','bank_code'=>'Code','instructions'=>'Instructions'] as $field => $label):
            $new = (string)($proposed[$field] ?? ''); $old = (string)($before[$field] ?? '');
            if ($change['action'] === 'update' && $new === $old) continue; ?>
            <?= esc($label) ?>: <?= $change['action'] === 'update' ? '<s class="adm-muted">'.esc($old).'</s> &rarr; ' : '' ?><b><?= esc($new) ?></b><br>
          <?php endforeach; endif; ?>
          <span class="adm-muted">Reason: <?= esc($change['reason']) ?></span>
        </td>
        <td><?= esc($change['requested_by']) ?><br><span class="adm-muted"><?= esc($change['requested_at']) ?></span></td>
        <td><?= a_pill($change['status']) ?><?php if ($change['decision_note'] !== ''): ?><br><span class="adm-muted"><?= esc($change['decision_note']) ?></span><?php endif; ?></td>
        <td>
          <?php if ($change['status'] === 'pending' && !hash_equals((string)$change['requested_by'], $operator)): ?>
            <form method="post" action="/m/admin/payment-settings.php" style="display:grid;gap:.35rem;min-width:190px">
              <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="change_id" value="<?= (int)$change['id'] ?>">
              <input name="decision_note" maxlength="255" placeholder="Note (required to reject)">
              <div style="display:flex;gap:.35rem"><button class="btn btn-teal" name="act" value="change_approve">Approve</button><button class="btn btn-out" name="act" value="change_reject">Reject</button></div>
            </form>
          <?php elseif ($change['status'] === 'pending'): ?>
            <span class="adm-muted">Different operator required</span>
          <?php else: ?>
            <span class="adm-muted"><?= esc($change['decided_by']) ?></span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</div>

<div class="adm-panel">
  <h2 class="adm-panel-h">Recent payment setting changes</h2>
  <table class="adm-table">
    <tr><th>When</th><th>Setting</th><th>From</th><th>To</th><th>Who / why</th></tr>
    <?php if (!$audit): ?><tr><td colspan="5" class="adm-empty">No payment settings have been changed yet.</td></tr>
    <?php else: foreach ($audit as $row): ?>
      <tr><td><?= esc($row['changed_at']) ?></td><td><?= esc($row['setting_key']) ?></td><td><code><?= esc((string)$row['old_value_json']) ?></code></td><td><code><?= esc($row['new_value_json']) ?></code></td><td><?= esc($row['changed_by']) ?><br><span class="adm-muted"><?= esc($row['reason']) ?></span></td></tr>
    <?php endforeach; endif; ?>
  </table>
</div>
<?php admin_foot();
