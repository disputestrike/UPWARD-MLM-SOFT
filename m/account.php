<?php
$PTITLE = 'My Account';
require_once __DIR__.'/inc/auth.php';
public_storefront_guard();
require_once __DIR__.'/inc/orders.php';
require_once __DIR__.'/inc/commission.php';
require_once __DIR__.'/inc/addresses.php';
require_once __DIR__.'/inc/challenges.php';
require_login('/m/account.php');
$cu = current_user();
$addrList = addresses_for($cu['user_id'] ?? '', $cu['email'] ?? '');
$addrDefault = $addrList ? $addrList[0] : null;

/* Email verification: show status; let the customer resend the link (verify.php promises this). */
$verifyMsg = ''; $isVerified = false;
if ($vl = db()) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'resendverify' && csrf_ok($_POST['csrf'] ?? '')) {
    if (rate_limit(rate_key('resendverify'), 3, 3600)) {
      @include_once __DIR__.'/inc/mailer.php';
      if (function_exists('queue_verify') && @queue_verify($cu['email'], $cu['first_name'] ?? '')) $verifyMsg = 'Verification email sent — check your inbox.';
      else $verifyMsg = 'Could not send right now — try again shortly.';
    } else { $verifyMsg = 'Too many requests — please wait a while.'; }
  }
  $st = mysqli_prepare($vl, "select verified from m_email_verify where email=? limit 1");
  if ($st) { $ve = strtolower((string)($cu['email'] ?? '')); mysqli_stmt_bind_param($st, 's', $ve); @mysqli_stmt_execute($st);
    $r = @mysqli_fetch_assoc(@mysqli_stmt_get_result($st)); $isVerified = $r ? ((int)$r['verified'] === 1) : false; }
}

/* Birthday: load it, and let the customer add/update it for a birthday gift. */
$bdayMsg = ''; $dob = '';
if ($bl = db()) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'bday' && csrf_ok($_POST['csrf'] ?? '')) {
    $raw = trim($_POST['dob'] ?? ''); $ts = $raw ? strtotime($raw) : 0;
    if ($ts) {
      $bd = date('Y-m-d', $ts);
      $st = mysqli_prepare($bl, "update guest_registration set dob=? where user_id=?");
      mysqli_stmt_bind_param($st, 'ss', $bd, $cu['user_id']); @mysqli_stmt_execute($st);
      $bdayMsg = 'Birthday saved — watch for a gift! 🎁';
    }
  }
  $st = mysqli_prepare($bl, "select dob from guest_registration where user_id=? limit 1");
  if ($st) { mysqli_stmt_bind_param($st, 's', $cu['user_id']); mysqli_stmt_execute($st);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    $dob = ($r && !empty($r['dob']) && $r['dob'] !== '0000-00-00') ? $r['dob'] : ''; }
}

/* Recent orders for this member: match on user_id, fall back to email. Prepared statements. */
$recentOrders = [];
$legacyOrders = [];
$ol = orders_db();
if ($ol) {
  $uid = (string)($cu['user_id'] ?? '');
  if ($uid !== '') {
    $st = mysqli_prepare($ol, "select ref,total,currency,status,created_at,is_subscription from m_orders where user_id=? order by id desc limit 8");
    if ($st) { mysqli_stmt_bind_param($st, 's', $uid); mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st); while ($r = mysqli_fetch_assoc($res)) $recentOrders[] = $r; }
  }
  if (!$recentOrders && !empty($cu['email']) && customer_email_verified((string)$cu['email'])) {   /* guest orders by email only once the email is verified */
    $em = (string)$cu['email'];
    $st = mysqli_prepare($ol, "select ref,total,currency,status,created_at,is_subscription from m_orders where email=? order by id desc limit 8");
    if ($st) { mysqli_stmt_bind_param($st, 's', $em); mysqli_stmt_execute($st); $res = mysqli_stmt_get_result($st); while ($r = mysqli_fetch_assoc($res)) $recentOrders[] = $r; }
  }
  if ($uid !== '') {
    $st = mysqli_prepare($ol, "SELECT legacy_invoice_no,total_amount,total_bv,payment_status,fulfillment_status,tracking_number,purchased_at
      FROM m_legacy_orders WHERE purchaser_id=? ORDER BY purchased_at DESC,id DESC LIMIT 8");
    if ($st) { mysqli_stmt_bind_param($st, 's', $uid); mysqli_stmt_execute($st); $res=mysqli_stmt_get_result($st); while($r=mysqli_fetch_assoc($res))$legacyOrders[]=$r; }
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
require_once __DIR__.'/inc/header.php';
?>
<div class="wrap acct-head">
  <h1><?= $welcome ? 'Welcome to Upward, '.esc($cu['first_name'] ?: 'friend').'!' : 'Hi, '.esc($cu['first_name'] ?: $name) ?></h1>
  <p><?= $welcome ? 'Your account is ready. Here\'s everything in one place.' : 'Manage your orders, subscription, and rewards.' ?></p>
</div>
<section><div class="wrap">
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
          <button type="submit" style="background:none;border:0;color:var(--forest);font-weight:600;font-size:.84rem;cursor:pointer;padding:0;text-decoration:underline">Verify your email &mdash; resend the link</button>
        </form>
      <?php endif; ?>
      <?php if (!empty($cu['telephone'])): ?><div class="acct-row"><span>Phone</span><b><?= esc($cu['telephone']) ?></b></div><?php endif; ?>
      <?php if ($since): ?><div class="acct-row"><span>Member since</span><b><?= esc($since) ?></b></div><?php endif; ?>
      <div class="acct-row"><span>Customer ID</span><b><?= esc($cu['user_id']) ?></b></div>
      <?php if ($bdayMsg): ?><div style="margin-top:.6rem;font-size:.85rem;color:var(--forest);font-weight:600"><?= esc($bdayMsg) ?></div><?php endif; ?>
      <?php if ($dob): ?>
        <div class="acct-row"><span>Birthday</span><b><?= esc(date('M j', strtotime($dob))) ?></b></div>
      <?php else: ?>
        <form method="post" action="/m/account.php" style="margin-top:.7rem">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="do" value="bday">
          <label style="font-size:.82rem;color:var(--muted)">🎂 Add your birthday for a gift</label>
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

    <?php if (subscriptions_enabled()): ?><div class="acct-card">
      <h3>Subscribe &amp; Save</h3>
      <p style="color:var(--muted);font-size:.92rem;margin-bottom:.4rem">Review your approved recurring price, next date, notices, and cancellation controls<?= (smartship_display_percent() ?? 0) > 0 ? ' · current savings <b style="color:var(--forest)">'.esc(number_format(smartship_display_percent(),0)).'%</b>' : '' ?>.</p>
      <a class="btn" style="width:100%;justify-content:center;margin-top:.6rem" href="/m/subscription.php">Manage subscriptions</a>
      <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.5rem" href="/m/shop.php">Start a subscription</a>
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
        <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.8rem" href="/m/reorder.php?ref=<?= rawurlencode($recentOrders[0]['ref']) ?>">Reorder last order</a>
      <?php else: ?>
        <?php if(!$legacyOrders): ?><p style="color:var(--muted);font-size:.92rem">You have no orders yet.</p><?php endif; ?>
        <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.8rem" href="/m/shop.php">Browse the shop</a>
      <?php endif; ?>
      <?php if($legacyOrders): ?><h4 style="margin:1rem 0 .45rem;font-size:.78rem;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)">Preserved order history</h4>
        <?php foreach($legacyOrders as $o): ?><div class="acct-row"><span><b style="color:var(--forest)"><?= esc($o['legacy_invoice_no']) ?></b><?php if($o['purchased_at']): ?> &middot; <span style="color:var(--muted)"><?= esc(date('M j, Y',strtotime($o['purchased_at']))) ?></span><?php endif; ?><br><small><?= esc(ucwords(str_replace('_',' ',$o['fulfillment_status']))) ?><?= $o['tracking_number']?' &middot; Tracking '.esc($o['tracking_number']):'' ?> &middot; <?= number_format((float)$o['total_bv'],2) ?> BV</small></span><b><?= money($o['total_amount']) ?></b></div><?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>
  <p style="padding-bottom:60px"><a href="/m/logout.php" style="color:var(--muted)">Sign out</a></p>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
