<?php
$PTITLE = 'Cash Out';
require_once __DIR__.'/inc/auth.php';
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

$MIN = partner_payout_min();
if ($MIN <= 0) {
  http_response_code(503);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Affiliate payouts are unavailable until an approved minimum is configured.';
  exit;
}
$l = db();

$partnerProfile = partner_profile_for_user($uid);
if (!$partnerProfile) {
  http_response_code(403);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'An approved partner profile is required.';
  exit;
}
$amb = commission_customer_stats($uid, $email);
$wallet = (float)($amb['lifetime_earned'] ?? $amb['earned'] ?? 0);
$pending = (float)($amb['reserved'] ?? 0);
$available = (float)($amb['available'] ?? 0);

$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) { $err = 'Your session expired. Please try again.'; }
  elseif (!rate_limit(rate_key('payout'), 6, 3600)) { $err = 'Too many requests. Please wait a bit.'; }
  else {
    $pp = strtolower(trim($_POST['paypal_email'] ?? ''));
    $amt = round((float)($_POST['amount'] ?? 0), 2);
    if (!filter_var($pp, FILTER_VALIDATE_EMAIL)) { $err = 'Enter the PayPal email to send your cash to.'; }
    /* cash goes to the account's own email, or to another address only once that address is verified (security review 2026-12-03) */
    elseif (!partner_payout_destination_ok($email, $pp)) { $__support = trim((string)company_setting('support_email')); $err = 'We send cash-outs to your account email, '.$email.'. A different PayPal address can be used only after it has been verified with us.'.($__support !== '' ? ' To set one up, write to '.$__support.'.' : ''); }
    elseif ($amt < $MIN) { $err = 'Minimum cash-out is '.money($MIN).'.'; }
    elseif ($amt > $available) { $err = 'That is more than your available balance ('.money($available).').'; }
    else {
      $request = partner_payout_request($uid, $email, $pp, $amt);
      if ($request) { $msg = 'Cash-out request received for '.money($amt).'. It is reserved until two-person review is complete.'; $pending += $amt; $available = max(0, round($available - $amt, 2)); }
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
require_once __DIR__.'/inc/header.php';
?>
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/m/account.php">My Account</a> / Cash out</div><h1>Cash out your rewards</h1></div></div>
<section><div class="wrap">
  <?php if ($msg): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem;background:#edf6ee;color:#15573e;border-color:#bfe0c8"><?= $msg ?></div><?php endif; ?>
  <?php if ($err): ?><div class="auth-alert" style="max-width:none;margin-bottom:1rem"><?= esc($err) ?></div><?php endif; ?>
  <div class="acct-grid" style="grid-template-columns:1fr 1fr;align-items:start">
    <div class="acct-card">
      <h3>Your wallet</h3>
      <div style="display:flex;gap:.5rem;margin:.4rem 0 1rem">
        <div style="flex:1;text-align:center;background:var(--bone);border-radius:10px;padding:.7rem .3rem"><b style="display:block;font-family:var(--font);font-size:1.3rem;color:var(--forest)"><?= money($wallet) ?></b><span style="font-size:.7rem;color:var(--muted)">total earned</span></div>
        <div style="flex:1;text-align:center;background:var(--bone);border-radius:10px;padding:.7rem .3rem"><b style="display:block;font-family:var(--font);font-size:1.3rem;color:var(--clay-d)"><?= money($pending) ?></b><span style="font-size:.7rem;color:var(--muted)">pending payout</span></div>
        <div style="flex:1;text-align:center;background:var(--bone);border-radius:10px;padding:.7rem .3rem"><b style="display:block;font-family:var(--font);font-size:1.3rem;color:var(--ink)"><?= money($available) ?></b><span style="font-size:.7rem;color:var(--muted)">available</span></div>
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
      <p style="font-size:.78rem;color:var(--muted);margin-top:.8rem">Payout requests are reserved immediately, reviewed by two different named operators, and marked paid only with a provider reference.</p>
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
<?php require_once __DIR__.'/inc/footer.php'; ?>
