<?php
$ACTIVE = 'account';
$PTITLE = 'My Smartship';
require_once __DIR__.'/inc/auth.php';
require_once __DIR__.'/inc/person_auth.php';
require_once __DIR__.'/inc/smartship.php';
public_storefront_guard();

$cu = current_user();
$bp = business_current_person();
$actor = $bp
  ? ['owner_kind'=>'partner','person_ref'=>(string)$bp['person_ref'],'member_id'=>(string)$bp['legacy_distributor_id'],'email'=>strtolower((string)$bp['canonical_email']),'name'=>(string)$bp['display_name'],'user_id'=>(string)$bp['legacy_distributor_id']]
  /* a Smartship started as a guest is matched to this account by email only once that email is verified, as on m/order.php */
  : ['owner_kind'=>'customer','user_id'=>(string)($cu['user_id'] ?? ''),'email'=>strtolower((string)($cu['email'] ?? '')),'email_verified'=>customer_email_verified((string)($cu['email'] ?? '')),'name'=>trim((string)($cu['first_name'] ?? '').' '.(string)($cu['last_name'] ?? ''))];
$db = db();
/* With the Smartship switch off, the page still opens for anyone who owns an active or paused Smartship, so it can always
   be managed and canceled online. Everyone else gets a 404, as before. */
if (!subscriptions_enabled() && !(($cu || $bp) && $db && smartship_actor_has($db, $actor))) {
  http_response_code(404);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Subscriptions are not currently offered.';
  exit;
}
if (!$cu && !$bp) require_login('/m/subscription.php');
$flash = '';
$flashType = 'ok';

if ($db && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $result = ['ok'=>false,'message'=>'Your session expired. Please try again.'];
  } else {
    $action = (string)($_POST['action'] ?? '');
    $sid = (int)($_POST['id'] ?? 0);
    if ($action === 'create') {
      $lineProducts = (array)($_POST['product_id'] ?? []);
      $lineQty = (array)($_POST['qty'] ?? []);
      $lines = [];
      foreach ($lineProducts as $i => $productId) $lines[] = ['product_id'=>(int)$productId, 'qty'=>(int)($lineQty[$i] ?? 0)];
      $profile = [
        'name' => trim((string)($_POST['name'] ?? $actor['name'] ?? '')),
        'phone' => trim((string)($_POST['phone'] ?? '')),
        'address' => trim((string)($_POST['address'] ?? '')),
        'country_code' => (string)(country_current()['country_code'] ?? ''),   /* the visitor's own country; it is not chosen on this page */
      ];
      /* a new Smartship only while it is offered; with the switch off an existing one is managed and canceled, nothing more */
      $result = smartship_offered() ? smartship_create($db, $actor, $lines, (string)($_POST['payment_method'] ?? 'paystack'), (string)($_POST['next_run_at'] ?? ''), $profile)
        : ['ok'=>false,'message'=>smartship_unoffered_text().' Every bottle can be ordered one-time from the shop.'];
    } elseif ($action === 'skip') {
      $result = smartship_skip_next($db, $sid, $actor);
    } elseif ($action === 'pause') {
      $result = smartship_pause($db, $sid, $actor, 'Paused from subscription page');
    } elseif ($action === 'resume') {
      $result = smartship_resume($db, $sid, $actor);
    } elseif ($action === 'cancel') {
      $result = smartship_cancel($db, $sid, $actor, (string)($_POST['reason'] ?? ''));
    } elseif ($action === 'date') {
      $result = smartship_change_date($db, $sid, $actor, (string)($_POST['next_run_at'] ?? ''));
    } elseif ($action === 'interval') {
      $result = smartship_change_interval($db, $sid, $actor, (int)($_POST['interval_days'] ?? 0));
    } elseif ($action === 'payment') {
      $result = smartship_change_payment($db, $sid, $actor, (string)($_POST['payment_method'] ?? ''));
    } elseif ($action === 'items') {
      $lineProducts = (array)($_POST['product_id'] ?? []);
      $lineQty = (array)($_POST['qty'] ?? []);
      $lines = [];
      foreach ($lineProducts as $i => $productId) $lines[] = ['product_id'=>(int)$productId, 'qty'=>(int)($lineQty[$i] ?? 0)];
      $result = smartship_change_items($db, $sid, $actor, $lines);
    } else {
      $result = ['ok'=>false,'message'=>'Unknown action.'];
    }
  }
  $_SESSION[$result['ok'] ? 'sub_flash' : 'sub_flash_err'] = $result['message'];
  header('Location: /m/subscription.php'); exit;
}

if (!empty($_SESSION['sub_flash'])) { $flash = $_SESSION['sub_flash']; unset($_SESSION['sub_flash']); }
if (!empty($_SESSION['sub_flash_err'])) { $flash = $_SESSION['sub_flash_err']; $flashType = 'err'; unset($_SESSION['sub_flash_err']); }

$subs = [];
if ($db) {
  [$clause, $types, $params] = smartship_owner_clause($actor);
  $stmt = $db->prepare('SELECT * FROM m_subscriptions WHERE '.$clause." ORDER BY FIELD(status,'active','paused','cancelled'), COALESCE(next_run_at, CONCAT(next_ship,' 00:00:00')) ASC, id DESC");
  if ($stmt) {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $subs[] = $row;
  }
}
$products = array_values(array_filter(products(" where price>0 and status<>'0' and product_name<>'' and product_name<>'aa' order by product_name"), static function($p) { return !product_is_pack($p) && smartship_eligible($p); }));   /* packs and short-program bottles are one-time only */
$country = country_current();
$channel = smartship_channel_for(['owner_kind' => (string)$actor['owner_kind'], 'country_code' => (string)$country['country_code']]);   /* what a renewal here is charged */
$discount = pricing_channel_percent($channel, $country);   /* 0 for a customer where the Smartship saving does not apply */
$hasSavedCard = $db ? (bool)paystack_authorization_for($db, (string)$actor['email'], (string)($actor['user_id'] ?? '')) : false;
$renewalRoute = smartship_renewal_method($country);   /* 'paystack' (Nigeria), 'paypal' (the United States) or '' */
$hasSavedPaypal = $db && $renewalRoute === 'paypal' ? (bool)paypal_vault_for($db, (string)($actor['user_id'] ?? '')) : false;

require_once __DIR__.'/inc/header.php';
?>
<div class="wrap acct-head">
  <h1>Smartship</h1>
  <p>A delivery every <?= (int)smartship_interval_days($country) ?> days at the Smartship price<?= $discount > 0 ? ', '.esc(number_format($discount, 0)).'% off' : '' ?>. <?= plan_shop($country) ? esc(plan_smartship_day_text($country)).' ' : '' ?>Skip, change, pause or cancel before a renewal runs.</p>
  <p style="margin-top:.3rem;font-size:.9rem"><a href="<?= $bp ? '/m/distributor.php' : '/m/account.php' ?>" style="color:var(--muted)">&larr; Back to <?= $bp ? 'Business Center' : 'My Account' ?></a></p>
</div>

<section><div class="wrap">
  <?php if ($flash): ?><div class="<?= $flashType === 'ok' ? 'sub-flash' : 'auth-alert' ?>"><?= esc($flash) ?></div><?php endif; ?>

  <?php $canStart = smartship_offered($country);   /* a new Smartship only where a renewal can be charged; an existing one can always be managed and cancelled below */
  if (!$canStart): ?><div class="acct-card" style="margin-bottom:18px"><h3>Smartship</h3><p style="color:var(--muted)"><?= esc(smartship_unoffered_text($country)) ?> Every bottle can be ordered one-time from the <a href="/m/shop.php">shop</a>.</p></div>
  <?php elseif ($renewalRoute === 'paypal' && !$hasSavedPaypal): /* a PayPal account is saved only when a Smartship order is paid with it */ ?><div class="acct-card" style="margin-bottom:18px"><h3>Start a Smartship</h3><p style="color:var(--muted)">Smartship renews through your PayPal account. To start one, choose Subscribe &amp; save on a <a href="/m/shop.php">product page</a> and pay with PayPal while signed in.</p></div><?php else: ?>
  <div class="acct-card" style="margin-bottom:18px">
    <h3>Start a Smartship</h3>
    <form method="post" action="/m/subscription.php">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <input type="hidden" name="action" value="create">
      <div style="display:grid;grid-template-columns:2fr 100px;gap:.6rem;margin:.8rem 0">
        <label>Product
          <select name="product_id[]" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px">
            <?php foreach ($products as $p): $u = price_unit($p, $channel, $country); ?>
              <option value="<?= (int)$p['product_id'] ?>"><?= esc($p['product_name'].' - '.money_in($u['local'], $u['currency'])) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Qty <input type="number" name="qty[]" min="1" max="20" value="1" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></label>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.6rem">
        <label>Next renewal <input type="date" name="next_run_at" min="<?= esc(date('Y-m-d')) ?>" value="<?= esc(date('Y-m-d', strtotime(smartship_first_renewal($country)))) ?>" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></label>
        <label>Payment method
          <select name="payment_method" style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px">
            <?php if ($renewalRoute === 'paypal'): ?><option value="paypal" selected>Saved PayPal</option><?php else: ?>
            <option value="paystack"<?= $hasSavedCard ? '' : ' disabled' ?>>Saved Paystack card<?= $hasSavedCard ? '' : ' (pay once with Paystack first)' ?></option>
            <option value="bank_transfer">Bank transfer reserve</option>
            <?php endif; ?>
          </select>
        </label>
        <label>Country
          <span style="display:block;width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px;background:var(--bone,#f6f1e7);font-weight:600"><?= esc((string)$country['name']) ?></span>
        </label>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.6rem;margin-top:.6rem">
        <label>Name <input name="name" maxlength="190" value="<?= esc($actor['name'] ?? '') ?>" style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></label>
        <label>Phone <input name="phone" maxlength="60" style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></label>
        <label>Delivery address <input name="address" maxlength="500" style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></label>
      </div>
      <button class="btn btn-teal" type="submit" style="margin-top:.9rem">Start Smartship</button>
    </form>
  </div>
  <?php endif; ?>

  <?php if (!$subs): ?>
    <?php if ($canStart): ?><div class="acct-card"><h3>No Smartship yet</h3><p style="color:var(--muted)">Choose a product above to schedule your first automatic reorder.</p></div><?php endif; ?>
  <?php else: ?>
    <div class="acct-grid">
    <?php foreach ($subs as $s):
      $sid = (int)$s['id'];
      $items = $db ? smartship_items($db, $s) : [];
      $status = smartship_clean_status((string)$s['status']);
      $next = $s['next_run_at'] ?: (($s['next_ship'] ?? '') !== '' ? $s['next_ship'].' 00:00:00' : '');
    ?>
      <div class="acct-card sub-card" id="sub-<?= $sid ?>">
        <div class="sub-card-top"><h3>Smartship #<?= $sid ?></h3><span class="sub-badge sub-<?= esc($status) ?>"><?= esc(us_label(ucfirst($status))) ?></span></div>
        <?php foreach ($items as $line): $p = product((int)$line['product_id']); if (!$p) continue; ?>
          <div class="acct-row"><span><?= esc($p['product_name']) ?></span><b>&times; <?= (int)$line['qty'] ?></b></div>
        <?php endforeach; ?>
        <?php $perDelivery = null; try { $__t = smartship_build_totals($db, $s); $perDelivery = money_in((float)$__t['total'], (string)$__t['currency']); } catch (Throwable $e) { $perDelivery = null; } ?>
        <?php if ($perDelivery !== null): ?><div class="acct-row"><span>Each delivery</span><b><?= esc($perDelivery) ?> <small style="font-weight:400;color:var(--muted)">delivery and tax included</small></b></div><?php endif; ?>
        <div class="acct-row"><span>How often</span><b>Every <?= smartship_interval_of($s) ?> days</b></div>
        <div class="acct-row"><span>Payment</span><b><?= esc(smartship_payment_text($db, $s)) ?></b></div>
        <div class="acct-row"><span>Next renewal</span><b><?= $status === 'active' && $next ? esc(date('M j, Y', strtotime($next))) : esc(us_label(ucfirst($status))) ?></b></div>

        <?php if ($status !== 'cancelled'): ?>
        <div class="sub-actions">
          <?php if ($status === 'active'): ?>
            <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $sid ?>"><button class="btn btn-out" name="action" value="skip">Skip next</button></form>
            <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $sid ?>"><button class="btn btn-out" name="action" value="pause">Pause</button></form>
          <?php else: ?>
            <?php $resumeOn = $db ? smartship_resume_date($db, $s) : '';   /* the date Resume will set: the one already chosen while it is still ahead */ ?>
            <form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $sid ?>"><button class="btn btn-teal" name="action" value="resume">Resume<?= $resumeOn !== '' ? ', next renewal '.esc(date('M j, Y', strtotime($resumeOn))) : '' ?></button></form>
          <?php endif; ?>
        </div>
        <form method="post" style="margin-top:.7rem">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $sid ?>"><input type="hidden" name="action" value="date">
          <label>Change next date <input type="date" name="next_run_at" min="<?= esc(date('Y-m-d')) ?>" value="<?= $next ? esc(date('Y-m-d', strtotime($next))) : esc(date('Y-m-d')) ?>" style="width:100%;padding:.55rem;border:1px solid var(--line);border-radius:8px"></label>
          <button class="btn btn-out" type="submit" style="margin-top:.45rem">Save date</button>
        </form>
        <form method="post" style="margin-top:.7rem">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $sid ?>"><input type="hidden" name="action" value="items">
          <?php foreach ($items as $line): ?>
            <div style="display:grid;grid-template-columns:2fr 88px;gap:.5rem;margin:.35rem 0">
              <select name="product_id[]" style="padding:.55rem;border:1px solid var(--line);border-radius:8px"><?php foreach ($products as $p): ?><option value="<?= (int)$p['product_id'] ?>"<?= (int)$line['product_id']===(int)$p['product_id']?' selected':'' ?>><?= esc($p['product_name']) ?></option><?php endforeach; ?></select>
              <input type="number" name="qty[]" min="0" max="20" value="<?= (int)$line['qty'] ?>" style="padding:.55rem;border:1px solid var(--line);border-radius:8px">
            </div>
          <?php endforeach; ?>
          <?php /* an empty row to add a bottle (a quantity of 0 is ignored) */ ?>
          <div style="display:grid;grid-template-columns:2fr 88px;gap:.5rem;margin:.35rem 0" data-add-bottle>
            <select name="product_id[]" aria-label="Add a bottle" style="padding:.55rem;border:1px solid var(--line);border-radius:8px"><option value="0">Add a bottle</option><?php foreach ($products as $p): ?><option value="<?= (int)$p['product_id'] ?>"><?= esc($p['product_name']) ?></option><?php endforeach; ?></select>
            <input type="number" name="qty[]" min="0" max="20" value="0" aria-label="How many" style="padding:.55rem;border:1px solid var(--line);border-radius:8px">
          </div>
          <button class="btn btn-out" type="submit">Save items</button>
        </form>
        <?php if (smartship_interval_choices($s) !== [smartship_interval_of($s)]): /* a Brand Partner's Smartship where the Reward Plan runs has one rhythm */ ?>
        <form method="post" style="margin-top:.7rem">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $sid ?>"><input type="hidden" name="action" value="interval">
          <?php $__curInterval = smartship_interval_of($s); $__choices = smartship_interval_choices($s); ?>
          <label>Deliver every <select name="interval_days" style="width:100%;padding:.55rem;border:1px solid var(--line);border-radius:8px">
            <?php if (!in_array($__curInterval, $__choices, true)): ?><option value="<?= $__curInterval ?>" selected disabled><?= $__curInterval ?> days (now)</option><?php endif; ?>
            <?php foreach ($__choices as $__d): ?><option value="<?= (int)$__d ?>"<?= $__d === $__curInterval ? ' selected' : '' ?>><?= (int)$__d ?> days</option><?php endforeach; ?>
          </select></label>
          <button class="btn btn-out" type="submit" style="margin-top:.45rem">Save how often</button>
        </form>
        <?php endif; ?>
        <?php if (smartship_payment_choice_offered($s)): $__hasCard = (bool)paystack_authorization_for($db, '', (string)$s['user_id']); ?>
        <form method="post" style="margin-top:.7rem">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $sid ?>"><input type="hidden" name="action" value="payment">
          <label>Pay each delivery by <select name="payment_method" style="width:100%;padding:.55rem;border:1px solid var(--line);border-radius:8px">
            <?php if ($__hasCard || $s['payment_method'] === 'paystack'): ?><option value="paystack"<?= $s['payment_method'] === 'paystack' ? ' selected' : '' ?><?= $__hasCard ? '' : ' disabled' ?>>Saved card</option><?php endif; ?>
            <option value="bank_transfer"<?= $s['payment_method'] === 'bank_transfer' ? ' selected' : '' ?>>Bank transfer</option>
          </select></label>
          <button class="btn btn-out" type="submit" style="margin-top:.45rem">Save payment</button>
        </form>
        <?php endif; ?>
        <form method="post" style="margin-top:.7rem">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $sid ?>"><input type="hidden" name="action" value="cancel">
          <button class="btn btn-clay" type="submit" onclick="return confirm('Cancel this Smartship? No more deliveries will be sent.')">Cancel Smartship</button>
        </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
