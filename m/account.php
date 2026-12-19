<?php
$PTITLE = 'My Account';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/commission.php';
require_once __DIR__.'/inc/addresses.php';
require_once __DIR__.'/inc/challenges.php';
require_once __DIR__.'/inc/mailer.php';
require_login('/m/account.php');
$cu = current_user();
$addrList = addresses_for($cu['user_id'] ?? '', $cu['email'] ?? '');
$addrDefault = $addrList ? $addrList[0] : null;

/* What a customer can change about their own account (go-live audit 2026-11-12, #31): name and phone, the password (the
   current one is required, and every other session ends), and marketing email on or off. Each form posts here, the
   result is kept for one page view, and the page reloads so it shows what was saved. */
$acctDo = (string)($_POST['do'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($acctDo, ['profile', 'password', 'marketing'], true)) {
  if (!csrf_ok($_POST['csrf'] ?? '')) $acctResult = [false, 'Your session expired. Please try again.'];
  elseif (!rate_limit(rate_key('account-edit'), 30, 3600)) $acctResult = [false, 'Too many changes at once. Please wait a while.'];
  elseif ($acctDo === 'profile') {
    /* a phone confirmed by text message stays as confirmed; the others can be changed here */
    $phone = !empty($cu['phone_verified_at']) ? (string)($cu['telephone'] ?? '') : (string)($_POST['phone'] ?? '');
    $acctResult = auth_update_profile((string)$cu['user_id'], (string)($_POST['first_name'] ?? ''), (string)($_POST['last_name'] ?? ''), $phone);
  } elseif ($acctDo === 'password') {
    $acctResult = auth_change_password((string)$cu['user_id'], (string)($_POST['current_password'] ?? ''), (string)($_POST['new_password'] ?? ''), (string)($_POST['confirm_password'] ?? ''));
  } else {
    $wantOn = ($_POST['marketing'] ?? '') === 'on';
    /* switching ON needs a confirmed address (anyone can register with someone else's email); switching off never does */
    if ($wantOn && !customer_email_verified((string)$cu['email'])) $acctResult = [false, 'Please confirm your email first. Then you can turn these emails on.'];
    elseif (consent_record((string)$cu['email'], $wantOn, 'account')) $acctResult = [true, $wantOn ? 'Emails about offers and news are on.' : 'Emails about offers and news are off. Order and account emails still reach you.'];
    else $acctResult = [false, 'Your choice could not be saved right now. Please try again.'];
  }
  $_SESSION['m_acct_flash'] = $acctResult;
  header('Location: /m/account.php'); exit;
}
$acctFlash = null;
if (!empty($_SESSION['m_acct_flash']) && is_array($_SESSION['m_acct_flash'])) { $acctFlash = $_SESSION['m_acct_flash']; unset($_SESSION['m_acct_flash']); }
$marketingOn = consent_ok((string)($cu['email'] ?? ''));

/* Email verification: show status; let the customer resend the link (verify.php promises this). */
$verifyMsg = ''; $isVerified = false;
if ($vl = db()) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'resendverify' && csrf_ok($_POST['csrf'] ?? '')) {
    if (customer_email_verified((string)$cu['email'])) { $verifyMsg = 'Your email is already confirmed.'; }
    elseif (rate_limit(rate_key('resendverify'), 3, 3600)) {
      if (function_exists('queue_verify') && @queue_verify($cu['email'], $cu['first_name'] ?? '')) $verifyMsg = 'We sent the link again. Check your inbox.';
      else $verifyMsg = 'We could not send the link right now. Please try again shortly.';
    } else { $verifyMsg = 'Too many requests. Please wait a while.'; }
  }
  $st = mysqli_prepare($vl, "select verified from m_email_verify where email=? limit 1");
  if ($st) { $ve = strtolower((string)($cu['email'] ?? '')); mysqli_stmt_bind_param($st, 's', $ve); @mysqli_stmt_execute($st);
    $r = @mysqli_fetch_assoc(@mysqli_stmt_get_result($st)); $isVerified = $r ? ((int)$r['verified'] === 1) : false; }
}

/* Birthday: load it, and let the customer add or change it. It is kept on the account and, as month and day, on the
   contact record, where the birthday note reads it (m/inc/journeys.php). */
$bdayMsg = ''; $dob = '';
/* the note goes only while the birthday note is switched on and to someone who said yes to marketing email
   (journey_scan_birthday() in m/inc/journeys.php), so only they are promised one */
$bdayNote = function_exists('marketing_program_approved') && marketing_program_approved('birthday', 'v1')
  && function_exists('consent_ok') && consent_ok((string)($cu['email'] ?? ''));
if ($bl = db()) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'bday' && csrf_ok($_POST['csrf'] ?? '')) {
    $raw = trim($_POST['dob'] ?? ''); $ts = $raw ? strtotime($raw) : 0;
    if ($ts) {
      $bd = date('Y-m-d', $ts);
      $st = mysqli_prepare($bl, "update guest_registration set dob=? where user_id=?");
      if ($st) { mysqli_stmt_bind_param($st, 'ss', $bd, $cu['user_id']); @mysqli_stmt_execute($st); }
      if (function_exists('journey_save_birthday')) journey_save_birthday((string)($cu['email'] ?? ''), (int)date('n', $ts), (int)date('j', $ts));
      $bdayMsg = $bdayNote ? 'Birthday saved. Watch your inbox on the day.' : 'Birthday saved.';
    }
  }
  $st = mysqli_prepare($bl, "select dob from guest_registration where user_id=? limit 1");
  if ($st) { mysqli_stmt_bind_param($st, 's', $cu['user_id']); mysqli_stmt_execute($st);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    $dob = ($r && !empty($r['dob']) && $r['dob'] !== '0000-00-00') ? $r['dob'] : ''; }
  if ($dob === '' && function_exists('journey_contact') && ($bc = journey_contact((string)($cu['email'] ?? ''))) && !empty($bc['birth_month']) && !empty($bc['birth_day'])) $dob = sprintf('2000-%02d-%02d', (int)$bc['birth_month'], (int)$bc['birth_day']);
}

/* Recent orders for this member: match on user_id, fall back to email. Prepared statements. */
$recentOrders = [];
$legacyOrders = [];
$legacyWallet = 0.0;
$ol = orders_db();
if ($ol) {
  $uid = (string)($cu['user_id'] ?? '');
  /* The account's own orders, and the orders placed with its email once that email is verified (the same rule as
     m/order.php). Both show together, so "those orders appear here once you confirm your email" is true for a customer
     who also ordered while signed in (audit 2026-11-12, #32). */
  $em = (!empty($cu['email']) && customer_email_verified((string)$cu['email'])) ? (string)$cu['email'] : '';
  if ($uid !== '' || $em !== '') {
    $st = mysqli_prepare($ol, "select ref,total,currency,status,created_at,is_subscription from m_orders where (?<>'' and user_id=?) or (?<>'' and email=?) order by id desc limit 8");
    if ($st) { mysqli_stmt_bind_param($st, 'ssss', $uid, $uid, $em, $em); mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st); while ($r = mysqli_fetch_assoc($res)) $recentOrders[] = $r; }
  }
  if ($uid !== '') {
    $st = mysqli_prepare($ol, "SELECT legacy_invoice_no,total_amount,total_bv,payment_status,fulfillment_status,tracking_number,purchased_at
      FROM m_legacy_orders WHERE purchaser_id=? ORDER BY purchased_at DESC,id DESC LIMIT 8");
    if ($st) { mysqli_stmt_bind_param($st, 's', $uid); mysqli_stmt_execute($st); $res=mysqli_stmt_get_result($st); while($r=mysqli_fetch_assoc($res))$legacyOrders[]=$r; }
    /* A customer-wallet balance from the original software (its newest record), held for review the way the Business
       Center shows a partner's (backoffice_legacy_held in m/inc/backoffice.php): shown, never spent here. */
    $st = mysqli_prepare($ol, "SELECT amount FROM m_legacy_balances WHERE participant_id=? AND balance_type='guest' ORDER BY id DESC LIMIT 1");
    if ($st) { mysqli_stmt_bind_param($st, 's', $uid); mysqli_stmt_execute($st); $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st)); $legacyWallet = $r ? (float)$r['amount'] : 0.0; }
  }
}

$partnerProfile = partner_profile_for_user($cu['user_id'] ?? '');
$refLink = $partnerProfile ? canonical_base_url().'/m/register.php?ref='.rawurlencode($partnerProfile['partner_ref']) : '';
$amb = commission_customer_stats($cu['user_id'] ?? '', $cu['email'] ?? '');

$name = trim(($cu['first_name'] ?? '').' '.($cu['last_name'] ?? '')) ?: ($cu['username'] ?? 'there');
$since = '';
if (!empty($cu['registration_date'])) { $t = strtotime($cu['registration_date']); if ($t) $since = date('M Y', $t); }
$welcome = isset($_GET['welcome']);
$challengeEnrollment = challenges_enabled() ? challenge_current_enrollment($cu['user_id'] ?? '') : null;
/* the line under the greeting names only what this customer has on this page (audit #106): no "rewards" for a retail
   customer, no Smartship where Smartship is off */
$acctManage = ['orders', 'addresses'];
if (smartship_offered() || smartship_account_has((string)($cu['user_id'] ?? ''))) $acctManage[] = 'Smartship';   /* the same rule as the Smartship card below */
if ($partnerProfile) $acctManage[] = 'partner earnings';
$acctManageLine = 'Manage your '.implode(', ', array_slice($acctManage, 0, -1)).' and '.end($acctManage).'.';
require_once __DIR__.'/inc/header.php';
?>
<div class="wrap acct-head">
  <h1><?= $welcome ? 'Welcome to Upward, '.esc($cu['first_name'] ?: 'friend').'!' : 'Hi, '.esc($cu['first_name'] ?: $name) ?></h1>
  <p><?= $welcome ? 'Your account is ready. Here\'s everything in one place.' : esc($acctManageLine) ?></p>
</div>
<section><div class="wrap">
  <?php if ($acctFlash): ?><div class="auth-alert" role="status" style="max-width:none;margin-bottom:1rem<?= !empty($acctFlash[0]) ? ';background:#edf6ee;color:#15573e;border-color:#bfe0c8' : '' ?>"><?= esc((string)($acctFlash[1] ?? '')) ?></div><?php endif; ?>
  <div class="acct-grid">

    <?php if (challenges_enabled()): ?><div class="acct-card">
      <h3>Upward Challenges</h3>
      <?php if ($challengeEnrollment): ?>
        <p style="color:var(--muted);font-size:.92rem;margin-bottom:.5rem"><b style="color:var(--forest)"><?= esc($challengeEnrollment['title']) ?></b><br>Day <?= challenge_day_number($challengeEnrollment) ?> of <?= (int)$challengeEnrollment['duration_days'] ?> · your tracker and cohort are ready.</p>
        <a class="btn" style="width:100%;justify-content:center;margin-top:.6rem" href="/m/challenge.php?e=<?= rawurlencode($challengeEnrollment['enrollment_ref']) ?>">Continue challenge</a>
      <?php else: ?>
        <p style="color:var(--muted);font-size:.92rem;margin-bottom:.5rem">Join a free guided challenge for food awareness, movement, reflection, and accountability. No purchase required.</p>
        <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.6rem" href="/m/challenges.php">Explore challenges</a>
      <?php endif; ?>
    </div><?php endif; ?>

    <div class="acct-card">
      <h3>Profile</h3>
      <div class="acct-row"><span>Name</span><b><?= esc($name) ?></b></div>
      <div class="acct-row"><span>Email</span><b><?= esc($cu['email']) ?> <?= $isVerified ? '<span style="color:var(--forest);font-size:.78rem">&#10003; verified</span>' : '' ?></b></div>
      <?php if ($verifyMsg): ?><div style="margin:.4rem 0;font-size:.85rem;color:var(--forest);font-weight:600"><?= esc($verifyMsg) ?></div><?php endif; ?>
      <?php if (!$isVerified): ?>
        <form method="post" action="/m/account.php" style="margin:.3rem 0 .5rem">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="do" value="resendverify">
          <button type="submit" style="background:none;border:0;color:var(--forest);font-weight:600;font-size:.84rem;cursor:pointer;padding:0;text-decoration:underline">Confirm your email: send the link again</button>
        </form>
      <?php endif; ?>
      <?php if (!empty($cu['telephone'])): ?><div class="acct-row"><span>Phone</span><b><?= esc($cu['telephone']) ?></b></div><?php endif; ?>
      <?php if ($since): ?><div class="acct-row"><span>Member since</span><b><?= esc($since) ?></b></div><?php endif; ?>
      <div class="acct-row"><span>Customer ID</span><b><?= esc($cu['user_id']) ?></b></div>
      <div class="acct-row"><span>Emails about offers and news</span><b><?= $marketingOn ? 'On' : 'Off' ?></b></div>
      <form method="post" action="/m/account.php" style="margin:.2rem 0 .6rem">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="do" value="marketing"><input type="hidden" name="marketing" value="<?= $marketingOn ? 'off' : 'on' ?>">
        <button type="submit" style="background:none;border:0;color:var(--forest);font-weight:600;font-size:.84rem;cursor:pointer;padding:0;text-decoration:underline"><?= $marketingOn ? 'Turn these emails off' : 'Turn these emails on' ?></button>
        <span style="color:var(--muted);font-size:.8rem"> Order and account emails are always sent.</span>
      </form>
      <details class="acct-edit" style="margin:.5rem 0"><summary style="cursor:pointer;color:var(--forest);font-weight:600;font-size:.9rem">Change name or phone</summary>
        <form method="post" action="/m/account.php" style="margin-top:.6rem">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="do" value="profile">
          <div class="field-row">
            <div class="field"><label for="acct_first">First name</label><input id="acct_first" name="first_name" autocomplete="given-name" maxlength="80" value="<?= esc($cu['first_name'] ?? '') ?>" required></div>
            <div class="field"><label for="acct_last">Last name</label><input id="acct_last" name="last_name" autocomplete="family-name" maxlength="80" value="<?= esc($cu['last_name'] ?? '') ?>"></div>
          </div>
          <?php if (empty($cu['phone_verified_at'])): ?><div class="field"><label for="acct_phone">Phone</label><input id="acct_phone" name="phone" type="tel" autocomplete="tel" maxlength="32" value="<?= esc($cu['telephone'] ?? '') ?>"></div>
          <?php else: ?><p style="color:var(--muted);font-size:.84rem;margin:0 0 .6rem">Your phone was confirmed by text message. To change it, <a href="/m/contact.php">contact support</a>.</p><?php endif; ?>
          <button class="btn btn-out" type="submit">Save details</button>
        </form>
      </details>
      <?php if ((string)($cu['password'] ?? '') === ''): /* opened with "Continue with Google": no password yet, so there is none to type here */ ?>
      <p style="color:var(--muted);font-size:.84rem;margin:.5rem 0">You sign in with Google. To sign in with a password as well, <a href="/m/forgot.php">set one by email</a>.</p>
      <?php else: ?>
      <details class="acct-edit" style="margin:.5rem 0"><summary style="cursor:pointer;color:var(--forest);font-weight:600;font-size:.9rem">Change password</summary>
        <form method="post" action="/m/account.php" style="margin-top:.6rem">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="do" value="password">
          <div class="field"><label for="acct_pw_now">Current password</label><input id="acct_pw_now" name="current_password" type="password" autocomplete="current-password" required></div>
          <div class="field"><label for="acct_pw_new">New password</label><input id="acct_pw_new" name="new_password" type="password" autocomplete="new-password" minlength="12" required>
            <span style="font-size:.76rem;color:var(--muted)">At least 12 characters.</span></div>
          <div class="field"><label for="acct_pw_again">New password again</label><input id="acct_pw_again" name="confirm_password" type="password" autocomplete="new-password" minlength="12" required></div>
          <button class="btn btn-out" type="submit">Change password</button>
          <p style="color:var(--muted);font-size:.8rem;margin:.5rem 0 0">Your other phones and browsers are signed out when the password changes.</p>
        </form>
      </details>
      <?php endif; ?>
      <?php if ($bdayMsg): ?><div style="margin-top:.6rem;font-size:.85rem;color:var(--forest);font-weight:600"><?= esc($bdayMsg) ?></div><?php endif; ?>
      <?php if ($dob): ?>
        <div class="acct-row"><span>Birthday</span><b><?= esc(date('M j', strtotime($dob))) ?></b></div>
      <?php else: ?>
        <form method="post" action="/m/account.php" style="margin-top:.7rem">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="do" value="bday">
          <label style="font-size:.82rem;color:var(--muted)"><?= $bdayNote ? 'Add your birthday and we will send you a note on the day.' : 'Add your birthday.' ?></label>
          <div style="display:flex;gap:.4rem;margin-top:.3rem"><input type="date" name="dob" max="<?= date('Y-m-d') ?>" required style="flex:1;padding:.5rem;border:1px solid var(--line,#e7e0d2);border-radius:8px"><button class="btn btn-out" type="submit">Save</button></div>
        </form>
      <?php endif; ?>
    </div>

    <div class="acct-card">
      <h3>Addresses</h3>
      <?php if ($addrDefault): ?>
        <p style="color:var(--muted);font-size:.85rem;margin-bottom:.3rem">Default shipping address</p>
        <div style="line-height:1.5;font-size:.92rem">
          <b><?= esc($addrDefault['name'] ?: ($addrDefault['label'] ?: 'Address')) ?></b><br>
          <?= esc($addrDefault['line1']) ?><?= $addrDefault['line2'] !== '' ? ', '.esc($addrDefault['line2']) : '' ?><br>
          <?= esc(trim($addrDefault['city'].', '.$addrDefault['state'].' '.$addrDefault['zip'], ', ')) ?>
        </div>
        <p style="color:var(--muted);font-size:.82rem;margin-top:.5rem"><?= count($addrList) ?> saved address<?= count($addrList) === 1 ? '' : 'es' ?></p>
        <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.6rem" href="/m/addresses.php">Manage addresses</a>
      <?php else: ?>
        <p style="color:var(--muted);font-size:.92rem;margin-bottom:.4rem">Save a shipping address for faster, one-tap checkout next time.</p>
        <a class="btn" style="width:100%;justify-content:center;margin-top:.6rem" href="/m/addresses.php">Add an address</a>
      <?php endif; ?>
    </div>

    <?php $__ssOffered = smartship_offered();   /* shown where Smartship is offered, and to a customer who already has one (to manage or cancel it), even with the switch off */
    if ($__ssOffered || smartship_account_has((string)($cu['user_id'] ?? ''))): ?><div class="acct-card">
      <h3>Smartship</h3>
      <p style="color:var(--muted);font-size:.92rem;margin-bottom:.4rem">Review your approved recurring price, next date, notices, and cancellation controls<?= (smartship_display_percent() ?? 0) > 0 ? ' · current savings <b style="color:var(--forest)">'.esc(number_format(smartship_display_percent(),0)).'%</b>' : '' ?>.</p>
      <a class="btn" style="width:100%;justify-content:center;margin-top:.6rem" href="/m/subscription.php">Manage subscriptions</a>
      <?php if ($__ssOffered): ?><a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.5rem" href="/m/shop.php">Start a Smartship</a><?php endif; ?>
    </div><?php endif; ?>

    <?php if ($partnerProfile): ?><div class="acct-card">
      <h3>Refer &amp; Earn</h3>
      <p style="color:var(--muted);font-size:.92rem;margin-bottom:.6rem">Your approved partner profile is active at a <b style="color:var(--forest)"><?= round(commission_rate()*100) ?>%</b> configured commission rate, subject to the current partner terms.</p>
      <div style="display:flex;align-items:center;justify-content:space-between;background:var(--forest);color:#fff;border-radius:12px;padding:.7rem 1rem;margin-bottom:.7rem">
        <span style="font-size:.82rem;opacity:.92">Wallet balance</span>
        <b style="font-family:var(--font);font-size:1.4rem"><?= money($amb['available'] ?? 0) ?></b>
      </div>
      <div style="display:flex;gap:.5rem;margin-bottom:.7rem">
        <div style="flex:1;text-align:center;background:var(--bone);border-radius:10px;padding:.6rem .3rem"><b style="display:block;font-family:var(--font);font-size:1.2rem;color:var(--ink)"><?= (int)$amb['referred'] ?></b><span style="font-size:.7rem;color:var(--muted)">referred</span></div>
        <div style="flex:1;text-align:center;background:var(--bone);border-radius:10px;padding:.6rem .3rem"><b style="display:block;font-family:var(--font);font-size:1.2rem;color:var(--forest)"><?= money($amb['earned']) ?></b><span style="font-size:.7rem;color:var(--muted)">earned</span></div>
        <div style="flex:1;text-align:center;background:var(--bone);border-radius:10px;padding:.6rem .3rem"><b style="display:block;font-family:var(--font);font-size:1.2rem;color:var(--clay)"><?= money($amb['pending']) ?></b><span style="font-size:.7rem;color:var(--muted)">pending</span></div>
      </div>
      <div class="reflink">
        <input id="refLink" value="<?= esc($refLink) ?>" readonly>
        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',1600)">Copy</button>
      </div>
      <p style="margin-top:.7rem;font-size:.85rem;display:flex;justify-content:space-between"><a href="/m/refer.php" style="color:var(--forest);font-weight:600">How partner earnings work &rarr;</a><?php if (($amb['available'] ?? 0) > 0 && payouts_enabled()): ?><a href="/m/payout.php" style="color:var(--clay-d);font-weight:600">Request payout &rarr;</a><?php endif; ?></p>
    </div><?php endif; ?>

    <div class="acct-card">
      <h3>Recent orders</h3>
      <?php if ($recentOrders): ?>
        <?php foreach ($recentOrders as $o):
          $when = ''; if (!empty($o['created_at'])) { $t = strtotime($o['created_at']); if ($t) $when = date('M j, Y', $t); }
        ?>
          <div class="acct-row"><span><a href="/m/order.php?ref=<?= rawurlencode($o['ref']) ?>" style="color:var(--forest);font-weight:600"><?= esc($o['ref']) ?></a><?= $when ? ' &middot; <span style="color:var(--muted)">'.esc($when).'</span>' : '' ?><?php $__rl = notify_doc_link('receipt', (string)$o['ref']); if ($__rl !== ''): ?> &middot; <a href="<?= esc($__rl) ?>" style="color:var(--link);font-weight:600">Receipt</a><?php endif; ?><?= !empty($o['is_subscription']) ? ' <span class="subtag" style="font-size:.6rem">&#8635; Sub</span>' : '' ?></span><b><?= esc(money_in((float)$o['total'], (string)($o['currency'] ?? 'USD'))) ?></b></div>
        <?php endforeach; ?>
        <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.8rem" href="/m/reorder.php?ref=<?= rawurlencode($recentOrders[0]['ref']) ?>&amp;t=<?= esc(csrf_token()) ?>">Reorder last order</a>
      <?php else: ?>
        <?php if(!$legacyOrders): ?><p style="color:var(--muted);font-size:.92rem"><?= $isVerified ? 'You have no orders yet.' : 'No orders on this account yet.' ?></p><?php endif; ?>
        <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.8rem" href="/m/shop.php">Browse the shop</a>
      <?php endif; ?>
      <?php if (!$isVerified): /* orders placed with this email before the account existed stay hidden until the email is confirmed (audit #32) */ ?>
        <div class="acct-unverified" style="margin-top:.9rem;padding:.75rem .9rem;border:1px solid var(--line);border-left:4px solid var(--gold);border-radius:10px;font-size:.88rem;line-height:1.45">
          <b>Ordered with this email before you had an account?</b> Those orders appear here once you confirm your email. We sent a link to <?= esc($cu['email']) ?>.
          <form method="post" action="/m/account.php" style="margin:.5rem 0 0">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="do" value="resendverify">
            <button class="btn btn-out" type="submit">Send the link again</button>
          </form>
        </div>
      <?php endif; ?>
      <?php if($legacyOrders): ?><h4 style="margin:1rem 0 .45rem;font-size:.78rem;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)">Preserved order history</h4>
        <?php foreach($legacyOrders as $o): ?><div class="acct-row"><span><b style="color:var(--forest)"><?= esc($o['legacy_invoice_no']) ?></b><?php if($o['purchased_at']): ?> &middot; <span style="color:var(--muted)"><?= esc(date('M j, Y',strtotime($o['purchased_at']))) ?></span><?php endif; ?><br><small><?= esc(us_label(ucwords(str_replace('_',' ',$o['fulfillment_status'])))) ?><?= $o['tracking_number']?' &middot; Tracking '.esc($o['tracking_number']):'' ?> &middot; <?= number_format((float)$o['total_bv'],2) ?> BV</small></span><b><?= money($o['total_amount']) ?></b></div><?php endforeach; ?>
      <?php endif; ?>
      <?php if ($legacyWallet > 0.004): $heldSupport = function_exists('company_setting') ? company_setting('support_email') : ''; ?>
        <p class="acct-held" style="margin-top:.9rem;padding:.75rem .9rem;border:1px solid var(--line);border-left:4px solid var(--gold);border-radius:10px;font-size:.88rem;line-height:1.45"><b>A balance from the original software is held for review.</b> The original software shows Customer wallet <b><?= esc(number_format($legacyWallet, 2)) ?></b> on your account, in its own units. Nothing has been removed from your record and there is nothing you need to do.<?= $heldSupport !== '' ? ' Questions go to <a href="mailto:'.esc($heldSupport).'">'.esc($heldSupport).'</a>.' : '' ?></p>
      <?php endif; ?>
    </div>

  </div>
  <p style="padding-bottom:60px"><a href="/m/logout.php?t=<?= esc(csrf_token()) ?>" style="color:var(--muted)">Sign out</a></p>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
