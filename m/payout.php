<?php
$PTITLE = 'Cash Out';
require __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/commission.php';
if (!payouts_enabled()) {
  http_response_code(503);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Affiliate payouts are temporarily unavailable while payout verification is being upgraded.';
  exit;
}
require_login('/m/payout.php');
$cu = current_user();
$uid = (string)($cu['user_id'] ?? ''); $email = (string)($cu['email'] ?? '');

$MIN = (float)(getenv('PAYOUT_MIN') ?: 20);
$l = db();
/* request ledger */
if ($l) @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_payout_requests (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) DEFAULT '', email VARCHAR(190) DEFAULT '',
  paypal_email VARCHAR(190) DEFAULT '', amount DECIMAL(10,2) DEFAULT 0, status VARCHAR(20) DEFAULT 'requested',
  note VARCHAR(190) DEFAULT '', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, paid_at DATETIME NULL,
  KEY k_user(user_id), KEY k_status(status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$amb = commission_customer_stats($uid, $email);
$wallet = (float)($amb['wallet'] ?? 0);

/* amount already requested but not yet paid is held against the balance */
function payout_pending_total($l, $uid) {
  if (!$l) return 0.0; $uid = (string)$uid;
  $st = mysqli_prepare($l, "SELECT IFNULL(SUM(amount),0) FROM m_payout_requests WHERE user_id=? AND status IN ('requested','approved')");
  if (!$st) return 0.0; mysqli_stmt_bind_param($st, 's', $uid); mysqli_stmt_execute($st);
  $r = mysqli_fetch_row(mysqli_stmt_get_result($st)); return $r ? (float)$r[0] : 0.0;
}
$pending = payout_pending_total($l, $uid);
$available = max(0, round($wallet - $pending, 2));

$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $err = 'Your session expired. Please try again.'; }
  elseif (!rate_limit(rate_key('payout'), 6, 3600)) { $err = 'Too many requests. Please wait a bit.'; }
  else {
    $pp = strtolower(trim($_POST['paypal_email'] ?? ''));
    $amt = round((float)($_POST['amount'] ?? 0), 2);
    if (!filter_var($pp, FILTER_VALIDATE_EMAIL)) { $err = 'Enter the PayPal email to send your cash to.'; }
    elseif ($amt < $MIN) { $err = 'Minimum cash-out is '.money($MIN).'.'; }
    elseif ($amt > $available) { $err = 'That is more than your available balance ('.money($available).').'; }
    else {
      $st = mysqli_prepare($l, "INSERT INTO m_payout_requests (user_id,email,paypal_email,amount,status) VALUES (?,?,?,?,'requested')");
      mysqli_stmt_bind_param($st, 'sssd', $uid, $email, $pp, $amt);
      if (@mysqli_stmt_execute($st)) { $msg = 'Cash-out request received for '.money($amt).'. We&rsquo;ll send it to '.esc($pp).' within 3&ndash;5 business days.'; $pending += $amt; $available = max(0, round($wallet - $pending, 2)); }
      else { $err = 'Could not submit your request. Please try again.'; }
    }
  }
}

/* recent requests */
$rows = [];
if ($l && ($st = mysqli_prepare($l, "SELECT amount,status,paypal_email,created_at FROM m_payout_requests WHERE user_id=? ORDER BY id DESC LIMIT 10"))) {
  mysqli_stmt_bind_param($st, 's', $uid); mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st);
  while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
}
require __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/account.php">My Account</a> / Cash out</div><h1>Cash out your rewards</h1></div></div>
<section><div class="wrap">
  <?php if ($msg): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem;background:#edf6ee;color:#15573e;border-color:#bfe0c8"><?= $msg ?></div><?php endif; ?>
  <?php if ($err): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem"><?= esc($err) ?></div><?php endif; ?>
  <div class="acct-grid" style="grid-template-columns:1fr 1fr;align-items:start">
    <div class="acct-card">
      <h3>Your wallet</h3>
      <div style="display:flex;gap:.5rem;margin:.4rem 0 1rem">
        <div style="flex:1;text-align:center;background:var(--bone);border-radius:10px;padding:.7rem .3rem"><b style="display:block;font-family:Fraunces,serif;font-size:1.3rem;color:var(--forest)"><?= money($wallet) ?></b><span style="font-size:.7rem;color:var(--muted)">total earned</span></div>
        <div style="flex:1;text-align:center;background:var(--bone);border-radius:10px;padding:.7rem .3rem"><b style="display:block;font-family:Fraunces,serif;font-size:1.3rem;color:var(--clay-d)"><?= money($pending) ?></b><span style="font-size:.7rem;color:var(--muted)">pending payout</span></div>
        <div style="flex:1;text-align:center;background:var(--bone);border-radius:10px;padding:.7rem .3rem"><b style="display:block;font-family:Fraunces,serif;font-size:1.3rem;color:var(--ink)"><?= money($available) ?></b><span style="font-size:.7rem;color:var(--muted)">available</span></div>
      </div>
      <?php if ($available >= $MIN): ?>
        <form method="post" action="/m/payout.php">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <div class="field"><label>PayPal email (where we send your cash)</label><input name="paypal_email" type="email" value="<?= esc($email) ?>" required></div>
          <div class="field"><label>Amount (min <?= money($MIN) ?>)</label><input name="amount" type="number" step="0.01" min="<?= $MIN ?>" max="<?= $available ?>" value="<?= $available ?>" required></div>
          <button class="btn btn-teal" type="submit" style="width:100%;justify-content:center">Request cash-out</button>
        </form>
      <?php else: ?>
        <p style="color:var(--muted);font-size:.92rem">You need at least <b><?= money($MIN) ?></b> available to cash out. Keep sharing your link &mdash; you&rsquo;re at <?= money($available) ?>.</p>
        <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.6rem" href="/m/refer.php">Share &amp; earn</a>
      <?php endif; ?>
      <p style="font-size:.78rem;color:var(--muted);margin-top:.8rem">Payouts are sent to PayPal within 3&ndash;5 business days. You can also use your balance as store credit at checkout.</p>
    </div>
    <div class="acct-card">
      <h3>Payout history</h3>
      <?php if (!$rows): ?>
        <p style="color:var(--muted);font-size:.92rem">No cash-out requests yet.</p>
      <?php else: foreach ($rows as $r): ?>
        <div class="acct-row"><span><?= esc(date('M j, Y', strtotime($r['created_at']))) ?> &middot; <span style="color:var(--muted)"><?= esc(ucfirst($r['status'])) ?></span></span><b><?= money($r['amount']) ?></b></div>
      <?php endforeach; endif; ?>
      <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.8rem" href="/m/account.php">Back to account</a>
    </div>
  </div>
</div></section>
<?php require __DIR__.'/inc/footer.php'; ?>
