<?php
declare(strict_types=1);
require_once __DIR__.'/_guard.php';

$inventory = stockist_inventory($db, $stockistId);
$unitsOnHand = array_sum(array_map(static fn(array $row): int => (int)$row['qty'], $inventory));
$productsStocked = count(array_filter($inventory, static fn(array $row): bool => (int)$row['qty'] > 0));
$waiting = array_values(array_filter(
    stockist_routed_orders($db, $stockistId, 200),
    static fn(array $order): bool => stockist_handover_blocker($order, $stockistId) === ''
));
$openPurchases = array_filter(stockist_purchases($db, $stockistId, '', 100), static fn(array $row): bool => in_array($row['status'], ['requested', 'paid'], true));
$recentSales = stockist_report_rows($db, $stockistId, 'sales', date('Y-m-d', strtotime('-30 days')), date('Y-m-d'));
$salesByCurrency = [];
foreach ($recentSales as $sale) $salesByCurrency[$sale['currency']] = ($salesByCurrency[$sale['currency']] ?? 0) + (float)$sale['total_local'];

$PTITLE = 'Stockist panel';
$ACTIVE = 'business';
require_once __DIR__.'/../inc/header.php';
?>
<main class="biz"><div class="wrap">
<?php stockist_panel_top($stockist, 'index.php', 'Stockist panel', 'Your stock, the orders buyers collect from you, and your sales.'); ?>
<?php if (!stockist_enabled()): ?>
  <div class="biz-welcome">Checkout pickup and new stock purchases are switched off by Upward at the moment. Handovers of orders already routed to you still work.</div>
<?php endif; ?>
<div class="biz-grid">
  <div class="biz-stat"><span>Units on hand</span><b><?= number_format($unitsOnHand) ?></b></div>
  <div class="biz-stat"><span>Products stocked</span><b><?= number_format($productsStocked) ?></b></div>
  <div class="biz-stat"><span>Orders to hand over</span><b><?= number_format(count($waiting)) ?></b></div>
  <div class="biz-stat"><span>Open stock purchases</span><b><?= number_format(count($openPurchases)) ?></b></div>
</div>
<div class="biz-panels">
  <section class="biz-panel">
    <h2>Waiting for collection</h2>
    <?php if (!$waiting): ?>
      <p class="biz-empty">No paid orders are waiting for you.</p>
    <?php else: ?>
      <table class="biz-table">
        <tr><th>Order</th><th>Buyer</th><th>Items</th></tr>
        <?php foreach (array_slice($waiting, 0, 8) as $order): ?>
          <tr><td><?= esc($order['ref']) ?></td><td><?= esc($order['name']) ?></td><td><?= esc($order['items']) ?></td></tr>
        <?php endforeach; ?>
      </table>
      <p style="margin-top:12px"><a class="btn btn-teal" href="/m/stockist/orders.php">Hand over orders</a></p>
    <?php endif; ?>
  </section>
  <section class="biz-panel">
    <h2>Last 30 days</h2>
    <table class="biz-table">
      <tr><th>Counter sales</th><td class="biz-r"><?= number_format(count($recentSales)) ?></td></tr>
      <?php foreach ($salesByCurrency as $currency => $total): ?>
        <tr><th>Sales value (<?= esc($currency) ?>)</th><td class="biz-r"><?= esc(money_in((float)$total, (string)$currency)) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <p class="biz-empty" style="margin-top:12px">Stockist account <?= esc($stockistId) ?> for Brand Partner <?= esc($memberId) ?>.</p>
  </section>
</div>
</div></main>
<?php require_once __DIR__.'/../inc/footer.php'; ?>
