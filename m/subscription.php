<?php
$ACTIVE = 'account';
$PTITLE = 'My Subscriptions';
require __DIR__.'/inc/auth.php';
public_storefront_guard();
if (!subscriptions_enabled()) {
  http_response_code(404);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'Subscriptions are not currently offered.';
  exit;
}
require_login('/m/subscription.php');
$cu = current_user();

$uid   = (string)($cu['user_id'] ?? '');
$email = strtolower((string)($cu['email'] ?? ''));

/* Ensure the optional columns this page writes exist (idempotent no-op if present).
   Additive only — never alters columns owned by the Foundation/other modules. */
function subs_ensure_cols($l){
  static $done = false; if ($done || !$l) return; $done = true;
  $have = [];
  $q = @mysqli_query($l, "SELECT COLUMN_NAME FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='m_subscriptions'");
  if ($q) while ($r = mysqli_fetch_assoc($q)) $have[strtolower($r['COLUMN_NAME'])] = 1;
  if (!isset($have['cancel_reason'])) @mysqli_query($l, "ALTER TABLE m_subscriptions ADD COLUMN cancel_reason VARCHAR(500) DEFAULT NULL");
  if (!isset($have['canceled_at']))   @mysqli_query($l, "ALTER TABLE m_subscriptions ADD COLUMN canceled_at DATETIME DEFAULT NULL");
  if (!isset($have['updated_at']))    @mysqli_query($l, "ALTER TABLE m_subscriptions ADD COLUMN updated_at DATETIME DEFAULT NULL");
}

/* Fetch one of THIS customer's subscriptions by id (ownership-checked). */
function subs_owned($l, $id, $uid, $email){
  $id = (int)$id; if ($id <= 0) return null;
  $st = mysqli_prepare($l, "select * from m_subscriptions where id=? and ((user_id<>'' and user_id=?) or email=?) limit 1");
  if (!$st) return null;
  mysqli_stmt_bind_param($st, 'iss', $id, $uid, $email); mysqli_stmt_execute($st);
  return mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
}

$flash = ''; $flashType = 'ok';
$l = db();
if ($l) subs_ensure_cols($l);

if ($l && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok($_POST['csrf'] ?? '')) {
    $flash = 'Your session expired. Please try again.'; $flashType = 'err';
  } else {
    $action = (string)($_POST['action'] ?? '');
    $sub = subs_owned($l, $_POST['id'] ?? 0, $uid, $email);
    if (!$sub) {
      $flash = 'That subscription could not be found.'; $flashType = 'err';
    } else {
      $sid = (int)$sub['id'];
      if ($action === 'skip') {
        /* push the next shipment forward by one interval */
        $iv = max(1, (int)($sub['interval_days'] ?: 30));
        $st = mysqli_prepare($l, "update m_subscriptions
              set next_ship = DATE_ADD(COALESCE(next_ship, CURDATE()), INTERVAL ? DAY), updated_at = NOW()
              where id=?");
        mysqli_stmt_bind_param($st, 'ii', $iv, $sid); mysqli_stmt_execute($st);
        $flash = 'Your next shipment has been skipped &mdash; we&rsquo;ll send the one after instead.';
      } elseif ($action === 'pause') {
        $st = mysqli_prepare($l, "update m_subscriptions set status='paused', updated_at=NOW() where id=?");
        mysqli_stmt_bind_param($st, 'i', $sid); mysqli_stmt_execute($st);
        $flash = 'Subscription paused. Resume anytime &mdash; nothing will ship while it&rsquo;s paused.';
      } elseif ($action === 'resume') {
        $st = mysqli_prepare($l, "update m_subscriptions
              set status='active', next_ship = CASE WHEN next_ship IS NULL OR next_ship < CURDATE()
                THEN DATE_ADD(CURDATE(), INTERVAL ? DAY) ELSE next_ship END, updated_at=NOW()
              where id=?");
        $iv = max(1, (int)($sub['interval_days'] ?: 30));
        mysqli_stmt_bind_param($st, 'ii', $iv, $sid); mysqli_stmt_execute($st);
        $flash = 'Welcome back &mdash; your subscription is active again.';
      } elseif ($action === 'cancel') {
        $reason = trim((string)($_POST['reason'] ?? ''));
        if (strlen($reason) > 500) $reason = substr($reason, 0, 500);
        $st = mysqli_prepare($l, "update m_subscriptions set status='canceled', cancel_reason=?, canceled_at=NOW(), updated_at=NOW() where id=?");
        mysqli_stmt_bind_param($st, 'si', $reason, $sid); mysqli_stmt_execute($st);
        $flash = 'Your subscription has been canceled. You can start a new one anytime.';
      } elseif ($action === 'edit') {
        /* customer-editable: quantity, cadence, next shipment date */
        $q  = max(1, min(10, (int)($_POST['qty'] ?? 1)));
        $ivN = (int)($_POST['interval_days'] ?? 30); if (!in_array($ivN, [30,45,60,90], true)) $ivN = 30;
        $nsRaw = trim((string)($_POST['next_ship'] ?? '')); $ns = null;
        if ($nsRaw !== '') { $t = strtotime($nsRaw); if ($t && $t >= strtotime('today')) $ns = date('Y-m-d', $t); }
        if ($ns !== null) {
          $st = mysqli_prepare($l, "update m_subscriptions set qty=?, interval_days=?, next_ship=?, updated_at=NOW() where id=?");
          mysqli_stmt_bind_param($st, 'iisi', $q, $ivN, $ns, $sid);
        } else {
          $st = mysqli_prepare($l, "update m_subscriptions set qty=?, interval_days=?, updated_at=NOW() where id=?");
          mysqli_stmt_bind_param($st, 'iii', $q, $ivN, $sid);
        }
        mysqli_stmt_execute($st);
        $flash = 'Subscription updated &mdash; '.$q.'&times; every '.$ivN.' days'.($ns ? ', next shipment '.esc(date('M j, Y', strtotime($ns))) : '').'.';
      } else {
        $flash = 'Unknown action.'; $flashType = 'err';
      }
    }
  }
  /* PRG: avoid resubmits on refresh */
  if ($flashType === 'ok') { $_SESSION['sub_flash'] = $flash; }
  else { $_SESSION['sub_flash_err'] = $flash; }
  header('Location: /m/subscription.php'); exit;
}

if (!empty($_SESSION['sub_flash']))     { $flash = $_SESSION['sub_flash'];     $flashType = 'ok';  unset($_SESSION['sub_flash']); }
elseif (!empty($_SESSION['sub_flash_err'])) { $flash = $_SESSION['sub_flash_err']; $flashType = 'err'; unset($_SESSION['sub_flash_err']); }

/* Load this customer's subscriptions (active/paused first, then the rest). */
$subs = [];
if ($l) {
  $st = mysqli_prepare($l, "select * from m_subscriptions where (user_id<>'' and user_id=?) or email=?
        order by FIELD(status,'active','paused','canceled','expired'), next_ship asc, id desc");
  if ($st) {
    mysqli_stmt_bind_param($st, 'ss', $uid, $email); mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) $subs[] = $r;
  }
}

function sub_status_label($s){
  $map = ['active'=>'Active','paused'=>'Paused','canceled'=>'Canceled','expired'=>'Expired'];
  $k = strtolower((string)$s);
  return $map[$k] ?? ucfirst($k ?: 'Active');
}

require __DIR__.'/inc/header.php';
?>
<div class="wrap acct-head">
  <h1>Your subscriptions</h1>
  <p>Manage your Subscribe &amp; Save shipments &mdash; skip, pause, resume, or cancel anytime. No commitment, ever.</p>
  <p style="margin-top:.3rem;font-size:.9rem"><a href="/m/account.php" style="color:var(--muted)">&larr; Back to My Account</a></p>
</div>
<section><div class="wrap" style="padding-bottom:60px">
  <?php if ($flash): ?>
    <div class="<?= $flashType === 'ok' ? 'sub-flash' : 'auth-alert' ?>"><?= $flash /* messages above are our own safe HTML */ ?></div>
  <?php endif; ?>

  <?php if (!$subs): ?>
    <div class="acct-card" style="max-width:560px">
      <h3>No active subscriptions</h3>
      <p style="color:var(--muted);font-size:.92rem;margin-bottom:.3rem">You don&rsquo;t have any subscriptions yet. Put your essentials on autopilot and save <b style="color:var(--forest)">20%</b> on every order &mdash; skip or cancel anytime.</p>
      <a class="btn" style="width:100%;justify-content:center;margin-top:.8rem" href="/m/shop.php">Start a subscription</a>
    </div>
  <?php else: ?>
    <div class="acct-grid">
      <?php foreach ($subs as $s):
        $sid    = (int)$s['id'];
        $prod   = product((int)$s['product_id']);
        $pname  = $prod ? $prod['product_name'] : ('Product #'.(int)$s['product_id']);
        $status = strtolower((string)$s['status']);
        $isActive = $status === 'active';
        $isPaused = $status === 'paused';
        $isLive   = $isActive || $isPaused;        // skip/cancel allowed; resume only if paused
        $qty    = max(1, (int)($s['qty'] ?: 1));
        $iv     = max(1, (int)($s['interval_days'] ?: 30));
        $price  = (float)($s['price'] ?? 0);
        $next   = '';
        if (!empty($s['next_ship']) && $s['next_ship'] !== '0000-00-00') { $t = strtotime($s['next_ship']); if ($t) $next = date('M j, Y', $t); }
      ?>
      <div class="acct-card sub-card">
        <div class="sub-card-top">
          <h3><?= esc($pname) ?></h3>
          <span class="sub-badge sub-<?= esc($status) ?>"><?= esc(sub_status_label($status)) ?></span>
        </div>
        <div class="acct-row"><span>Quantity</span><b><?= (int)$qty ?></b></div>
        <div class="acct-row"><span>Ships every</span><b><?= (int)$iv ?> days</b></div>
        <?php if ($price > 0): ?><div class="acct-row"><span>Price</span><b><?= money($price * $qty) ?></b></div><?php endif; ?>
        <div class="acct-row"><span>Next shipment</span><b><?= $isActive ? ($next !== '' ? esc($next) : '&mdash;') : ($isPaused ? 'Paused' : '&mdash;') ?></b></div>

        <?php if ($isLive): ?>
        <div class="sub-actions">
          <?php if ($isActive): ?>
            <form method="post" action="/m/subscription.php" class="sub-act-form">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="id" value="<?= $sid ?>">
              <input type="hidden" name="action" value="skip">
              <button class="btn btn-out" type="submit">Skip next</button>
            </form>
            <form method="post" action="/m/subscription.php" class="sub-act-form">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="id" value="<?= $sid ?>">
              <input type="hidden" name="action" value="pause">
              <button class="btn btn-out" type="submit">Pause</button>
            </form>
          <?php else: /* paused */ ?>
            <form method="post" action="/m/subscription.php" class="sub-act-form">
              <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="id" value="<?= $sid ?>">
              <input type="hidden" name="action" value="resume">
              <button class="btn btn-teal" type="submit">Resume</button>
            </form>
          <?php endif; ?>
          <button class="btn btn-out" type="button" data-edit="<?= $sid ?>">Edit</button>
          <button class="btn btn-out sub-cancel-btn" type="button" data-cancel="<?= $sid ?>">Cancel</button>
        </div>
        <form method="post" action="/m/subscription.php" class="sub-cancel-box" id="edit<?= $sid ?>" hidden>
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="id" value="<?= $sid ?>">
          <input type="hidden" name="action" value="edit">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin:.4rem 0">
            <label style="font-size:.82rem;color:var(--muted)">Quantity
              <input type="number" name="qty" min="1" max="10" value="<?= (int)$qty ?>" style="width:100%;padding:.5rem;border:1px solid var(--line);border-radius:8px"></label>
            <label style="font-size:.82rem;color:var(--muted)">Ships every
              <select name="interval_days" style="width:100%;padding:.5rem;border:1px solid var(--line);border-radius:8px">
                <?php foreach ([30,45,60,90] as $opt): ?><option value="<?= $opt ?>" <?= $iv===$opt?'selected':'' ?>><?= $opt ?> days</option><?php endforeach; ?>
              </select></label>
          </div>
          <label style="font-size:.82rem;color:var(--muted)">Next shipment <span class="opt">(optional — leave to keep <?= $next !== '' ? esc($next) : 'current' ?>)</span>
            <input type="date" name="next_ship" min="<?= date('Y-m-d') ?>" style="width:100%;padding:.5rem;border:1px solid var(--line);border-radius:8px"></label>
          <div class="sub-cancel-actions" style="margin-top:.6rem">
            <button class="btn btn-teal" type="submit">Save changes</button>
            <button class="btn btn-out" type="button" data-edit-close="<?= $sid ?>">Never mind</button>
          </div>
        </form>
        <form method="post" action="/m/subscription.php" class="sub-cancel-box" id="cancel<?= $sid ?>" hidden>
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="id" value="<?= $sid ?>">
          <input type="hidden" name="action" value="cancel">
          <label class="sub-cancel-label">We&rsquo;re sorry to see you go. What&rsquo;s the main reason? <span class="opt">(optional)</span></label>
          <textarea name="reason" rows="2" maxlength="500" placeholder="Too much product, too expensive, taking a break&hellip;"></textarea>
          <div class="sub-cancel-actions">
            <button class="btn btn-clay" type="submit">Confirm cancellation</button>
            <button class="btn btn-out" type="button" data-cancel-close="<?= $sid ?>">Keep subscription</button>
          </div>
        </form>
        <?php elseif ($status === 'canceled'): ?>
          <p class="sub-note">This subscription was canceled<?= !empty($s['canceled_at']) && strtotime($s['canceled_at']) ? ' on '.esc(date('M j, Y', strtotime($s['canceled_at']))) : '' ?>. <a href="/m/product.php?id=<?= (int)$s['product_id'] ?>" style="color:var(--forest);font-weight:600">Reactivate &rarr;</a></p>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="acct-card" style="max-width:560px;margin-top:6px">
      <h3>Want to add another?</h3>
      <p style="color:var(--muted);font-size:.92rem;margin-bottom:.3rem">Pick any product, choose Subscribe &amp; Save at checkout, and it&rsquo;ll show up here.</p>
      <a class="btn btn-out" style="width:100%;justify-content:center;margin-top:.6rem" href="/m/shop.php">Browse the shop</a>
    </div>
  <?php endif; ?>
</div></section>
<script>
(function(){
  document.querySelectorAll('[data-cancel]').forEach(function(b){
    b.addEventListener('click',function(){ var f=document.getElementById('cancel'+b.getAttribute('data-cancel')); if(f){ f.hidden=false; b.style.display='none'; var t=f.querySelector('textarea'); if(t) t.focus(); } });
  });
  document.querySelectorAll('[data-cancel-close]').forEach(function(b){
    b.addEventListener('click',function(){ var id=b.getAttribute('data-cancel-close'); var f=document.getElementById('cancel'+id); if(f) f.hidden=true; var ob=document.querySelector('[data-cancel="'+id+'"]'); if(ob) ob.style.display=''; });
  });
  document.querySelectorAll('[data-edit]').forEach(function(b){
    b.addEventListener('click',function(){ var f=document.getElementById('edit'+b.getAttribute('data-edit')); if(f){ f.hidden=!f.hidden; } });
  });
  document.querySelectorAll('[data-edit-close]').forEach(function(b){
    b.addEventListener('click',function(){ var f=document.getElementById('edit'+b.getAttribute('data-edit-close')); if(f) f.hidden=true; });
  });
})();
</script>
<?php require __DIR__.'/inc/footer.php'; ?>
