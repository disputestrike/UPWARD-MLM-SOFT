<?php
declare(strict_types=1);
require_once __DIR__.'/_guard.php';

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $orderRef = (string)($_POST['order_ref'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } elseif ($action === 'send_code') {
        [$ok, $result] = stockist_handover_issue($db, $orderRef, $stockistId, $actor);
        if ($ok) $message = $result; else $error = $result;
    } elseif ($action === 'confirm') {
        [$ok, $result] = stockist_handover_confirm($db, $orderRef, $stockistId, (string)($_POST['code'] ?? ''), $actor);
        if ($ok) $message = $result; else $error = $result;
    } else {
        $error = 'Choose an action.';
    }
}

$orders = stockist_routed_orders($db, $stockistId, 150);

$PTITLE = 'Orders & handover';
$ACTIVE = 'business';
require_once __DIR__.'/../inc/header.php';
?>
<main class="biz"><div class="wrap">
<?php stockist_panel_top($stockist, 'orders.php', 'Orders & handover', 'Paid orders that buyers chose to collect from you. When the buyer arrives, send them a code, hand over the order, and enter the code they read back to you.', $message, $error); ?>
<section class="biz-panel">
  <p class="biz-empty">The code goes to the buyer's phone and email, never to you. It works once, expires after <?= (int)stockist_handover_minutes() ?> minutes and allows <?= STOCKIST_HANDOVER_MAX_ATTEMPTS ?> tries. The stock comes from your stock on hand.</p>
  <table class="biz-table">
    <tr><th>Order</th><th>Buyer</th><th>Items</th><th>Status</th><th>Handover</th></tr>
    <?php if (!$orders): ?>
      <tr><td colspan="5" class="biz-empty">No orders have been routed to you yet.</td></tr>
    <?php else: foreach ($orders as $order):
        $blocker = stockist_handover_blocker($order, $stockistId);
        $handedOver = (string)$order['fulfillment_stockist_id'] !== '';
        $codeLive = !empty($order['code_expires_at']) && empty($order['code_used_at']) && strtotime((string)$order['code_expires_at']) > time();
        $attemptsLeft = STOCKIST_HANDOVER_MAX_ATTEMPTS - (int)($order['code_attempts'] ?? 0);
    ?>
      <tr>
        <td><?= esc($order['ref']) ?><br><small><?= esc(date('M j, Y', strtotime((string)$order['created_at']))) ?></small></td>
        <td><?= esc($order['name']) ?></td>
        <td><?= esc($order['items']) ?></td>
        <td><span class="biz-pill"><?= esc($handedOver ? 'handed over' : $order['payment_status']) ?></span></td>
        <td>
          <?php if ($handedOver): ?>
            Handed over
          <?php elseif ($blocker !== ''): ?>
            <span class="biz-empty"><?= esc($blocker) ?></span>
          <?php else: ?>
            <?php if ($codeLive): ?>
              <small>Code sent. <?= (int)max(0, $attemptsLeft) ?> tries left.</small>
            <?php elseif (!empty($order['code_expires_at'])): ?>
              <small>Last code expired or used up.</small>
            <?php endif; ?>
            <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;margin:6px 0">
              <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
              <input type="hidden" name="order_ref" value="<?= esc($order['ref']) ?>">
              <button class="btn btn-out" name="action" value="send_code"><?= $codeLive ? 'Send a new code' : 'Send code to buyer' ?></button>
            </form>
            <?php if ($codeLive && $attemptsLeft > 0): ?>
              <form method="post" style="display:flex;gap:6px;flex-wrap:wrap">
                <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="order_ref" value="<?= esc($order['ref']) ?>">
                <input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="6-digit code" required style="max-width:9rem">
                <button class="btn btn-teal" name="action" value="confirm">Confirm handover</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </table>
</section>
</div></main>
<?php require_once __DIR__.'/../inc/footer.php'; ?>
