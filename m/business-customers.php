<?php
declare(strict_types=1);
/* My customers: retail customers who belong to the partner through their referral link, and
   the orders credited to the partner. A customer's other orders are not shown. */
$PTITLE = 'My customers';
require_once __DIR__.'/inc/person_auth.php';
business_require_login();
$person = business_current_person();
$db = db();
$memberId = (string)$person['legacy_distributor_id'];
$page = max(1, (int)($_GET['page'] ?? 1));
$email = strtolower(trim((string)($_GET['c'] ?? '')));
$error = '';
$detail = null;
if ($email !== '') {
    $detail = backoffice_customer_orders($db, $memberId, $email);
    if (!$detail) $error = 'That customer is not one of yours.';
}
$list = ['rows' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
try { $list = backoffice_customers($db, $memberId, $page, 25); } catch (Throwable $e) { $error = 'Your customers cannot be loaded right now. Please try again shortly.'; }
$link = function_exists('pricing_referral_link') ? pricing_referral_link($memberId) : '';
$ACTIVE = 'business';
require_once __DIR__.'/inc/header.php';
echo backoffice_styles();
?>
<main class="bo"><div class="wrap">
  <?= backoffice_top('My customers', 'Retail customers who came to Upward through your link. A customer is yours from their first referral and stays yours after their first paid order.') ?>
  <?= backoffice_nav('customers', $person) ?>
  <?php if ($error): ?><div class="bo-err" role="alert"><?= esc($error) ?></div><?php endif; ?>

  <?php if ($detail): ?>
    <section class="bo-card" aria-labelledby="cust-h"><h2 id="cust-h"><?= esc($detail['email']) ?></h2>
      <p class="bo-muted bo-small"><?= $detail['owned'] ? 'Your customer.' : 'Orders credited to you.' ?> <a href="/m/business-customers.php">All customers</a></p>
      <?php if (!$detail['orders']): ?><p class="bo-empty">No orders credited to you yet.</p>
      <?php else: ?><table class="bo-table"><thead><tr><th>Order</th><th>Items</th><th>Status</th><th class="bo-r">Total</th><th class="bo-r">PV</th></tr></thead><tbody>
        <?php foreach ($detail['orders'] as $order): ?><tr><td data-label="Order"><?= esc((string)$order['ref']) ?><br><small><?= esc(backoffice_date((string)$order['created_at'])) ?></small></td>
          <td data-label="Items"><?= esc((string)$order['items']) ?></td>
          <td data-label="Status"><span class="bo-pill <?= esc(backoffice_pill_class((string)$order['status'])) ?>"><?= esc(backoffice_status_label((string)$order['status'])) ?></span></td>
          <td data-label="Total" class="bo-r"><?= esc(money_in((float)$order['total'], (string)$order['currency'])) ?></td>
          <td data-label="PV" class="bo-r"><?= esc(number_format((float)$order['commissionable_bv'], 2)) ?></td></tr><?php endforeach; ?>
      </tbody></table><?php endif; ?>
    </section>
  <?php endif; ?>

  <section class="bo-card" aria-labelledby="list-h"><h2 id="list-h">Customers<?= $list['total'] ? ' &middot; '.number_format((int)$list['total']) : '' ?></h2>
    <?php if (!$list['rows']): ?>
      <p class="bo-empty">No customers yet. Share your shop link; people who order through it become your customers.</p>
      <?php if ($link !== ''): ?><div class="bo-copy"><input id="cust-link" readonly value="<?= esc($link) ?>"><button class="btn btn-out bo-sm" type="button" data-copy="cust-link">Copy</button></div><?php endif; ?>
    <?php else: ?>
      <table class="bo-table"><thead><tr><th>Customer</th><th>Since</th><th class="bo-r">Orders</th><th class="bo-r">Paid PV</th><th>Last order</th></tr></thead><tbody>
      <?php foreach ($list['rows'] as $row): ?>
        <tr><td data-label="Customer"><a href="/m/business-customers.php?c=<?= esc(rawurlencode((string)$row['email'])) ?>"><?= esc((string)$row['name'] !== '' ? (string)$row['name'] : (string)$row['email']) ?></a><br><small><?= esc((string)$row['email']) ?><?= $row['locked_at'] ? ' &middot; confirmed by first paid order' : '' ?></small></td>
          <td data-label="Since"><?= esc(backoffice_date((string)$row['first_touch_at'])) ?></td>
          <td data-label="Orders" class="bo-r"><?= (int)$row['orders'] ?></td>
          <td data-label="Paid PV" class="bo-r"><?= esc(number_format((float)$row['pv'], 2)) ?></td>
          <td data-label="Last order"><?= esc(backoffice_date((string)$row['last_order_at'])) ?: '&mdash;' ?></td></tr>
      <?php endforeach; ?>
      </tbody></table>
      <?= backoffice_pager([], (int)$list['page'], (int)$list['pages'], '/m/business-customers.php') ?>
    <?php endif; ?>
  </section>
</div></main>
<?php require_once __DIR__.'/inc/footer.php'; ?>
