<?php
declare(strict_types=1);
/* My orders: the partner's own orders with status, tracking and the printable invoice, and
   the orders preserved from the original software. */
$PTITLE = 'My orders';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
$page = max(1, (int)($_GET['page'] ?? 1));
$error = '';
$list = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'legacy' => []];
try { $list = backoffice_orders($db, $person, $page, 20); } catch (Throwable $e) { $error = 'Your orders cannot be loaded right now. Please try again shortly.'; }
$pack = backoffice_enrollment_for_member($db, $memberId);
$payLabels = ['paypal' => 'PayPal', 'paystack' => 'Paystack', 'bank_transfer' => 'Bank transfer', 'manual_verified' => 'Verified manual payment', 'earnings' => 'Earnings balance'];
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('My orders', 'Your own orders, with tracking and a printable invoice for each.', '<a class="btn btn-teal" href="/m/shop.php">Order products</a>') ?>
  <?= backoffice_nav('orders', $person) ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>

  <section class="bo-card" aria-labelledby="ord-h"><h2 id="ord-h">Orders<?= $list['total'] ? ' &middot; '.number_format((int)$list['total']) : '' ?></h2>
    <?php if (!$list['rows']): ?><p class="bo-empty">No orders yet. Orders you place while signed in to the Business Center appear here.</p>
    <?php else: ?>
      <table class="bo-table"><thead><tr><th>Order</th><th>Items</th><th>Status</th><th>Tracking</th><th class="bo-r">Total &middot; PV</th><th></th></tr></thead><tbody>
      <?php foreach ($list['rows'] as $order):
        $ref = (string)$order['ref']; $reserved = (string)$order['status'] === 'reserved' && (string)$order['payment_status'] === 'unpaid';
        $isPack = $pack && in_array($ref, [(string)$pack['order_ref'], (string)$pack['paid_order_ref']], true);
        $bank = $reserved && !$isPack && function_exists('bank_transfer_instructions') ? bank_transfer_instructions($order) : ['available' => false]; ?>
        <tr><td data-label="Order"><?= esc($ref) ?><br><small><?= esc(backoffice_date((string)$order['created_at'])) ?></small></td>
          <td data-label="Items"><?= esc((string)$order['items']) ?></td>
          <td data-label="Status"><span class="bo-pill <?= esc(backoffice_pill_class((string)$order['status'])) ?>"><?= esc(backoffice_status_label((string)$order['status'])) ?></span><?= (string)$order['payment_provider'] !== '' ? '<br><small>'.esc($payLabels[(string)$order['payment_provider']] ?? (string)$order['payment_provider']).'</small>' : '' ?></td>
          <td data-label="Tracking"><?= (string)$order['tracking_number'] !== '' ? esc(trim((string)$order['carrier'].' '.(string)$order['tracking_number'])) : '<span class="bo-muted">'.($reserved ? 'After payment' : 'Not shipped yet').'</span>' ?></td>
          <td data-label="Total &middot; PV" class="bo-r"><?= esc(money_in((float)$order['total'], (string)$order['currency'])) ?><br><small><?= esc(number_format((float)$order['commissionable_bv'], 2)) ?> PV</small></td>
          <td data-label="">
            <a href="/m/invoice.php?ref=<?= esc(rawurlencode($ref)) ?>">Invoice</a>
            <?php if ($reserved && $isPack): ?><br><a href="/m/business-pay.php?e=<?= esc(rawurlencode((string)$pack['enrollment_ref'])) ?>">Pay now</a>
            <?php elseif (!empty($bank['available']) && (string)($bank['proof_url'] ?? '') !== ''): ?><br><a href="<?= esc((string)$bank['proof_url']) ?>">Upload payment proof</a><?php endif; ?>
          </td></tr>
      <?php endforeach; ?>
      </tbody></table>
      <?= backoffice_pager([], (int)$list['page'], (int)$list['pages'], '/m/business-orders.php') ?>
    <?php endif; ?>
  </section>

  <?php if ($list['legacy']): ?>
    <section class="bo-card" aria-labelledby="leg-h"><h2 id="leg-h">Orders from the original software</h2>
      <table class="bo-table"><thead><tr><th>Invoice</th><th>Status</th><th>Tracking</th><th class="bo-r">Total &middot; BV</th></tr></thead><tbody>
      <?php foreach ($list['legacy'] as $order): ?>
        <tr><td data-label="Invoice"><?= esc((string)$order['legacy_invoice_no']) ?><br><small><?= esc(backoffice_date((string)$order['purchased_at'])) ?></small></td>
          <td data-label="Status"><span class="bo-pill"><?= esc(us_label(str_replace('_', ' ', (string)$order['fulfillment_status']))) ?></span></td>
          <td data-label="Tracking"><?= esc((string)$order['tracking_number'] !== '' ? (string)$order['tracking_number'] : '—') ?></td>
          <td data-label="Total &middot; BV" class="bo-r"><?= esc(money_in((float)$order['total_amount'], (string)$order['currency'])) ?><br><small><?= esc(number_format((float)$order['total_bv'], 2)) ?> BV</small></td></tr>
      <?php endforeach; ?>
      </tbody></table>
      <p class="bo-muted bo-small">Preserved as the original software recorded them.</p>
    </section>
  <?php endif; ?>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
