<?php
/* Proof of payment for a reserved order. Two ways in:
     - the signed, expiring link from the order email or thank-you page (no sign-in needed;
       the link names one order and stops working when the reservation's hold ends), or
     - signed in, choosing one of your own reserved unpaid orders.
   A receipt image alone never confirms payment: one operator checks the bank, a different
   operator applies it. */
$PTITLE = 'Submit payment proof';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/operations_control.php';
require_once __DIR__.'/inc/bank_transfer.php';

$db = db();
$linkOrder = strtoupper(trim((string)($_REQUEST['o'] ?? '')));
$linkExpires = trim((string)($_REQUEST['x'] ?? ''));
$linkSignature = strtolower(trim((string)($_REQUEST['s'] ?? '')));
$viaLink = $linkOrder !== '' || $linkSignature !== '';
$linkValid = $viaLink && bank_transfer_proof_link_valid($linkOrder, $linkExpires, $linkSignature);
if (!$viaLink) require_login('/m/payment-proof.php');
$user = current_user();
$uid = (string)($user['user_id'] ?? '');
$email = strtolower((string)($user['email'] ?? ''));
$msg = ''; $error = '';

/* The orders this visitor may submit proof for. */
$orders = [];
if ($linkValid && $db) {
  $stmt = $db->prepare("SELECT ref,total,currency,email,created_at FROM m_orders WHERE ref=? AND status='reserved' AND payment_status='unpaid' LIMIT 1");
  $stmt->bind_param('s', $linkOrder);
  $stmt->execute();
  if ($row = $stmt->get_result()->fetch_assoc()) $orders[] = $row;
} elseif (!$viaLink && $db) {
  /* an order placed under an email is this account's only once the account has proved it owns that email, the same rule
     as the order page (security review 2026-12-03) */
  $matchEmail = (function_exists('customer_email_verified') && customer_email_verified($email)) ? $email : '';
  $stmt = $db->prepare("SELECT ref,total,currency,email,created_at FROM m_orders WHERE status='reserved' AND payment_status='unpaid' AND (user_id=? OR (?<>'' AND LOWER(email)=?)) ORDER BY id DESC");
  $stmt->bind_param('sss', $uid, $matchEmail, $matchEmail);
  $stmt->execute();
  $res = $stmt->get_result();
  while ($row = $res->fetch_assoc()) $orders[] = $row;
}
$allowed = array_column($orders, null, 'ref');
foreach ($allowed as $ref => $row) {
  $info = bank_transfer_instructions($row);
  $allowed[$ref]['bt'] = $info;
  $allowed[$ref]['due'] = !empty($info['available']) ? (float)$info['amount'] : (float)$row['total'];
  $allowed[$ref]['due_currency'] = !empty($info['available']) ? (string)$info['currency'] : (string)$row['currency'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Session expired. Please retry.';
  elseif ($viaLink && !$linkValid) $error = 'This payment link has expired or is not valid.';
  elseif (!rate_limit(rate_key('payment-proof'), 5, 3600)) $error = 'Too many submissions. Please wait before trying again.';
  else {
    $orderRef = $linkValid ? $linkOrder : strtoupper(trim((string)($_POST['order_ref'] ?? '')));
    if (!isset($allowed[$orderRef])) $error = 'Choose one of your reserved unpaid orders.';
    else {
      [$stored, $proof] = manual_payment_store_upload($_FILES['proof'] ?? []);
      if (!$stored) $error = (string)$proof;
      else {
        $provider = !empty($allowed[$orderRef]['bt']['available']) ? 'bank_transfer' : strtolower(trim((string)($_POST['provider'] ?? '')));
        $submitter = $uid !== '' ? $uid : ($email !== '' ? $email : 'guest:'.strtolower((string)$allowed[$orderRef]['email']));
        [$ok, $result] = payment_proof_record($db, $orderRef, $submitter, $provider, (string)($_POST['transaction_ref'] ?? ''), (string)($_POST['amount'] ?? ''), (string)($_POST['payer_name'] ?? ''), $proof);
        if ($ok) {
          $msg = 'Proof submitted as '.$result.'. Your payment is confirmed once two members of our team have checked it with the bank. We will email you.';
          $allowed[$orderRef]['bt'] = bank_transfer_instructions($allowed[$orderRef]);
        } else {
          @unlink(manual_payment_upload_dir().DIRECTORY_SEPARATOR.basename((string)($proof['file'] ?? '')));
          $error = (string)$result;
        }
      }
    }
  }
}

$single = count($allowed) === 1 ? reset($allowed) : null;
require_once __DIR__.'/inc/header.php';
?>
<section><div class="wrap" style="max-width:760px">
  <h1>Submit payment proof</h1>
  <p>Upload the receipt for your bank transfer. A receipt alone never confirms payment: we check every transfer with the bank before the order ships.</p>
  <?php if ($msg): ?><div class="auth-alert adm-ok"><?= esc($msg) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
  <?php if ($viaLink && !$linkValid): ?>
    <div class="auth-alert">This payment link has expired or is not valid. If you still need to pay, <a href="/m/login.php?next=<?= rawurlencode('/m/payment-proof.php') ?>">sign in</a> or contact support with your order number.</div>
  <?php elseif (!$allowed): ?>
    <p class="acct-card">There is no reserved order waiting for payment<?= $viaLink ? ' on this link' : ' on your account' ?>.</p>
  <?php else: ?>
    <?php if ($single && !empty($single['bt']['available'])): ?>
      <p style="margin:1rem 0 .4rem"><b>Order <?= esc($single['ref']) ?></b></p>
      <?= bank_transfer_instructions_html($single['bt'], false) ?>
    <?php endif; ?>
    <?php if (!$single || empty($single['bt']['available']) || $single['bt']['status'] === 'awaiting_payment'): ?>
    <form method="post" enctype="multipart/form-data" class="acct-card">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <?php if ($linkValid): ?>
        <input type="hidden" name="o" value="<?= esc($linkOrder) ?>"><input type="hidden" name="x" value="<?= esc($linkExpires) ?>"><input type="hidden" name="s" value="<?= esc($linkSignature) ?>">
      <?php else: ?>
        <label class="field"><span>Reserved order</span><select name="order_ref" required>
          <?php foreach ($allowed as $o): ?><option value="<?= esc($o['ref']) ?>"><?= esc($o['ref'].' · amount due '.money_in((float)$o['due'], (string)$o['due_currency'])) ?></option><?php endforeach; ?>
        </select></label>
      <?php endif; ?>
      <?php if (!$single || empty($single['bt']['available'])): ?>
        <label class="field"><span>Payment method</span><select name="provider"><option value="bank_transfer">Bank transfer</option><option value="mobile_money">Mobile money</option><option value="cash_deposit">Cash deposit</option></select></label>
      <?php endif; ?>
      <label class="field"><span>Transaction reference from your bank</span><input name="transaction_ref" minlength="6" maxlength="190" required></label>
      <label class="field"><span>Exact amount paid</span><input name="amount" inputmode="decimal" required value="<?= $single ? esc(number_format((float)$single['due'], 2, '.', '')) : '' ?>"></label>
      <label class="field"><span>Name on the payment</span><input name="payer_name" maxlength="190" required></label>
      <label class="field"><span>Receipt or proof (JPEG, PNG, WebP or PDF; max 8 MB)</span><input type="file" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" required></label>
      <button class="btn btn-teal">Submit securely</button>
    </form>
    <?php endif; ?>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__.'/inc/footer.php';
