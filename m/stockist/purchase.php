<?php
declare(strict_types=1);
require_once __DIR__.'/_guard.php';

$message = '';
$error = '';
$country = stockist_country($stockist);
$currency = $country ? strtoupper((string)$country['currency']) : '';

/* Back from Paystack (it adds ?reference=...). Paystack itself is asked whether the payment
   succeeded; the amount and currency must match the request exactly. */
$paystackReference = trim((string)($_GET['reference'] ?? $_GET['trxref'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $paystackReference !== '' && preg_match('/^[A-Za-z0-9.=-]{6,100}$/', $paystackReference)) {
    [$ok, $result] = stockist_purchase_paystack_return($db, $paystackReference);
    if ($ok) $message = $result; else $error = $result;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if (!csrf_ok($_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please retry.';
    } elseif ($action === 'create') {
        $quantities = is_array($_POST['qty'] ?? null) ? $_POST['qty'] : [];
        [$ok, $result] = stockist_purchase_create($db, $stockistId, $quantities, (string)($_POST['payment_method'] ?? ''), (string)($_POST['note'] ?? ''), $actor);
        if ($ok) $message = 'Request '.$result.' created. Pay the amount shown below using the reference '.$result.'.'; else $error = $result;
    } elseif ($action === 'cancel') {
        [$ok, $result] = stockist_purchase_cancel($db, (string)($_POST['request_ref'] ?? ''), $stockistId, $actor);
        if ($ok) $message = $result; else $error = $result;
    } elseif ($action === 'paystack') {
        $callback = canonical_base_url().'/m/stockist/purchase.php';
        [$ok, $result] = stockist_purchase_paystack_start($db, (string)($_POST['request_ref'] ?? ''), $stockistId, (string)$stockist['email'], $callback);
        if ($ok) { header('Location: '.$result); exit; }
        $error = $result;
    } else {
        $error = 'Choose an action.';
    }
}

$products = [];
if ($country) {
    foreach (stockist_purchasable_products($country) as $listed) {
        $product = stockist_product($db, (int)$listed['product_id']);
        $price = $product ? stockist_unit_price($product, $country, 'member_placed') : null;
        if ($price) $products[] = ['product_id' => (int)$listed['product_id'], 'name' => (string)$listed['product_name'], 'price' => $price];
    }
}
$requests = stockist_purchases($db, $stockistId, '', 50);
$enabled = stockist_enabled();
$paystackOn = $currency !== '' && stockist_paystack_available($currency);

$PTITLE = 'Buy stock';
$ACTIVE = 'business';
require_once __DIR__.'/../inc/header.php';
?>
<main class="biz"><div class="wrap">
<?php stockist_panel_top($stockist, 'purchase.php', 'Buy stock from Upward', 'Order stock at the member price in '.($currency ?: 'your currency').'. Upward releases it to your stock once your payment is confirmed and the request is fulfilled.', $message, $error); ?>
<div class="biz-panels">
  <section class="biz-panel">
    <h2>New request</h2>
    <?php if (!$enabled): ?>
      <p class="biz-empty">Stock purchases are switched off by Upward at the moment.</p>
    <?php elseif (!$country): ?>
      <p class="biz-empty">Your country is not set up for pricing yet. Contact support.</p>
    <?php elseif (!$products): ?>
      <p class="biz-empty">No products are available to order right now.</p>
    <?php else: ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <table class="biz-table">
          <tr><th>Product</th><th class="biz-r">Member price</th><th class="biz-r">Units</th></tr>
          <?php foreach ($products as $product): ?>
            <tr>
              <td><?= esc($product['name']) ?></td>
              <td class="biz-r"><?= esc(money_in((float)$product['price']['local'], $product['price']['currency'])) ?></td>
              <td class="biz-r"><input type="number" name="qty[<?= (int)$product['product_id'] ?>]" min="0" max="<?= STOCKIST_LINE_MAX_QTY ?>" step="1" value="0" style="max-width:6rem"></td>
            </tr>
          <?php endforeach; ?>
        </table>
        <div class="field"><label>How you will pay</label>
          <select name="payment_method">
            <option value="bank_transfer">Bank transfer</option>
            <?php if ($paystackOn): ?><option value="paystack">Paystack (card or bank)</option><?php endif; ?>
          </select>
        </div>
        <div class="field"><label>Note for Upward (optional)</label><input name="note" maxlength="500"></div>
        <button class="btn btn-teal">Create request</button>
      </form>
    <?php endif; ?>
  </section>
  <section class="biz-panel">
    <h2>Your requests</h2>
    <?php if (!$requests): ?>
      <p class="biz-empty">No stock purchases yet.</p>
    <?php else: foreach ($requests as $request): ?>
      <div style="border-bottom:1px solid var(--line);padding:10px 0">
        <b><?= esc($request['request_ref']) ?></b> <span class="biz-pill"><?= esc(us_label($request['status'])) ?></span>
        <span style="float:right"><?= esc(money_in((float)$request['total_local'], (string)$request['currency'])) ?></span>
        <div><small><?= esc(date('M j, Y', strtotime((string)$request['requested_at']))) ?> &middot; <?= esc($request['payment_method'] === 'paystack' ? 'Paystack' : 'Bank transfer') ?></small></div>
        <ul style="margin:6px 0 0 18px;font-size:.85rem">
          <?php foreach (stockist_purchase_items($db, (string)$request['request_ref']) as $item): ?>
            <li><?= (int)$item['qty'] ?> &times; <?= esc($item['product_name']) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php if ($request['status'] === 'requested'): ?>
          <?php if ($request['payment_method'] === 'bank_transfer'):
              $pay = stockist_purchase_payment_instructions($request); ?>
            <div style="background:var(--bone);border-radius:10px;padding:10px;margin-top:8px;font-size:.85rem">
              <?php if ($pay['available']): ?>
                Transfer <b><?= esc(money_in($pay['amount'], $pay['currency'])) ?></b> to <?= esc($pay['bank_name']) ?>, <?= esc($pay['account_name']) ?>, account <b><?= esc($pay['account_number']) ?></b><?= $pay['bank_code'] !== '' ? ' (bank code '.esc($pay['bank_code']).')' : '' ?>.
                <?php if ($pay['instructions'] !== ''): ?><br><?= nl2br(esc($pay['instructions'])) ?><?php endif; ?>
              <?php else: ?>
                Transfer <b><?= esc(money_in($pay['amount'], $pay['currency'])) ?></b> to the Upward account for your country. Contact support for the bank details if you do not have them.
              <?php endif; ?>
              <br>Write <b><?= esc($pay['payment_reference']) ?></b> in the transfer narration so finance can match it.
            </div>
          <?php elseif ($paystackOn): ?>
            <form method="post" style="margin-top:8px">
              <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
              <input type="hidden" name="request_ref" value="<?= esc($request['request_ref']) ?>">
              <button class="btn btn-teal" name="action" value="paystack">Pay with Paystack</button>
            </form>
          <?php else: ?>
            <p class="biz-empty">Paystack is not available right now. Cancel this request and create one paid by bank transfer.</p>
          <?php endif; ?>
          <form method="post" style="margin-top:8px">
            <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
            <input type="hidden" name="request_ref" value="<?= esc($request['request_ref']) ?>">
            <button class="btn btn-out" name="action" value="cancel">Cancel request</button>
          </form>
        <?php elseif ($request['status'] === 'paid'): ?>
          <p class="biz-empty">Payment confirmed. Waiting for Upward to release the stock.</p>
        <?php elseif ($request['status'] === 'rejected' && $request['decision_note'] !== ''): ?>
          <p class="biz-empty">Not approved: <?= esc($request['decision_note']) ?></p>
        <?php endif; ?>
      </div>
    <?php endforeach; endif; ?>
  </section>
</div>
</div></main>
<?php require_once __DIR__.'/../inc/footer.php'; ?>
