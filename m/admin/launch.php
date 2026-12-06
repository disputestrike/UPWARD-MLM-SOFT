<?php
declare(strict_types=1);
/*
 * Launch checklist: everything standing between "built" and "selling", on one page.
 *   1. The nine products: what each is missing (text, prices, stock), a form to enter opening stock for
 *      all of them at once, and Publish (one product, or every product that is ready).
 *   2. Server settings only the owner can supply (payment keys, email key, approval references), shown as
 *      set or missing, never with their values.
 *   3. Countries: which approved countries have shipping set.
 * Publishing itself is done by Admin > Products (same checks: approval references, price, member price, PV
 * and stock all present); this page sends each product there.
 */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/pay.php';
require_once __DIR__.'/../inc/payments.php';
require_once __DIR__.'/../inc/paystack.php';
require_once __DIR__.'/../inc/bank_transfer.php';
require_once __DIR__.'/../inc/launch.php';
require_once __DIR__.'/../inc/operations_control.php';   /* the payment-proof folder */
@include_once __DIR__.'/../inc/support.php';             /* the support-file folder */
@include_once __DIR__.'/../inc/trust.php';               /* the lab-report folder */
admin_guard();
$canEdit = admin_role_allows(['admin', 'finance', 'fulfilment']);
if (!$canEdit && $_SERVER['REQUEST_METHOD'] === 'POST') { http_response_code(403); exit('Sign in as a named admin, finance or fulfillment operator (ADMIN_OPERATORS_JSON) to save changes.'); }
$db = db();
$operator = admin_operator_id();
$message = ''; $error = '';

/* ---------- opening stock ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'stock') {
    if (!csrf_ok($_POST['csrf'] ?? '')) $error = 'Your session expired. Please retry.';
    else {
        $changed = 0;
        foreach ((array)($_POST['qty'] ?? []) as $pid => $value) {
            $pid = (int)$pid;
            if ($pid <= 0 || trim((string)$value) === '' || !preg_match('/^[0-9]{1,7}$/', trim((string)$value))) continue;
            $target = (int)$value;
            $old = (int)($db->query('SELECT CAST(qty AS SIGNED) FROM eshop_products WHERE product_id='.$pid)->fetch_row()[0] ?? 0);
            if ($target === $old) continue;
            try { stock_movement_record($db, $pid, $target - $old, 'Opening stock set from the launch checklist', $operator ?: 'legacy-admin', 'launch:'.$pid); $changed++; }
            catch (Throwable $e) { $error = 'Stock could not be saved for product '.$pid.'.'; }
        }
        if ($error === '') $message = $changed ? 'Stock saved for '.$changed.' product'.($changed === 1 ? '' : 's').'. Every change is in the stock log with your name.' : 'No stock numbers were changed.';
    }
}

/* ---------- the nine products ---------- */
$products = [];
foreach (product_lineup() as $entry) {
    $cols = 'product_id,product_name,status,price,dp,bv,points,qty,description,sku';
    /* product_code exists only on catalogues that came from the old system */
    $stmt = false;
    try { $stmt = $db->prepare('SELECT '.$cols.' FROM eshop_products WHERE sku=? OR product_code=? LIMIT 1'); } catch (Throwable $e) { $stmt = false; }
    if ($stmt) { $stmt->bind_param('ss', $entry['sku'], $entry['sku']); $stmt->execute(); }
    else { $stmt = $db->prepare('SELECT '.$cols.' FROM eshop_products WHERE sku=? LIMIT 1'); $stmt->bind_param('s', $entry['sku']); $stmt->execute(); }
    $row = $stmt->get_result()->fetch_assoc();
    /* A catalogue that carries the product under another SKU (the demo's UPW-9101...) is matched by its name, the way
       the shop itself matches it (product_lineup_entry() in inc/lib.php; go-live audit 2026-11-12, #107). */
    if (!$row) {
        $byName = $db->prepare('SELECT '.$cols.' FROM eshop_products WHERE LOWER(product_name)=LOWER(?) ORDER BY (status=\'1\') DESC,product_id LIMIT 1');
        if ($byName) { $byName->bind_param('s', $entry['name']); if ($byName->execute()) $row = $byName->get_result()->fetch_assoc() ?: null; }
    }
    $pub = $row ? (catalog_publication((int)$row['product_id'])['publication_status'] ?? '') : '';
    $needs = [];
    if (!$row) $needs[] = 'not in the catalog';
    else {
        if (trim((string)$row['description']) === '') $needs[] = 'label text';
        if ((float)$row['price'] <= 0 || (float)$row['dp'] <= 0) $needs[] = 'price and member price';
        if ((float)$row['bv'] <= 0) $needs[] = 'PV';
        if ((int)$row['qty'] <= 0) $needs[] = 'stock';
    }
    $products[] = ['entry' => $entry, 'row' => $row, 'published' => $pub === 'published' && $row && (string)$row['status'] === '1', 'needs' => $needs];
}
$readyIds = array_values(array_map(static fn($p) => (int)$p['row']['product_id'], array_filter($products, static fn($p) => $p['row'] && !$p['published'] && !$p['needs'])));
$publishedCount = count(array_filter($products, static fn($p) => $p['published']));

/* ---------- settings only the owner can supply ---------- */
$flag = static fn(string $name): bool => ops_flag($name);
/* Getting paid: every row asks the same functions checkout asks when it decides which methods to offer
   (launch_payment_rows in inc/payments.php), so this page cannot show green while checkout offers nothing. */
$paymentRows = launch_payment_rows(countries_all(true, true));
/* Every other row is green only when the thing is truly ready (launch_row_* in inc/launch.php; go-live audit
   2026-11-12, #36 and #37). An approval that still holds the starting placeholder shows amber, not green. */
$groups = [
    'Selling at all' => [
        launch_row_shop_open(),
        launch_row_checkout_open(),
        launch_row_site_address(),
        launch_row_visitor_location(),
        ['APP_SECRET (32 characters or more)', strlen((string)(getenv('APP_SECRET') ?: '')) >= 32, 'Signs receipt links, proof links and codes.'],
        launch_row_approvers(),
        launch_row_uploads(),
    ],
    'Approvals (Admin > Switches)' => [
        launch_row_approval('PRODUCT_APPROVAL_REF', 'Products and label text', 'The products and their label text are approved.'),
        launch_row_approval('CLAIMS_APPROVAL_REF', 'Health claims', 'The health claims are approved.'),
        launch_row_approval('PRICING_APPROVAL_REF', 'Prices', 'The prices are approved.'),
        launch_row_approval('FULFILLMENT_APPROVAL_REF', 'Shipping and fulfillment', 'Shipping and fulfillment are ready.'),
        launch_row_sales_tax(),
    ],
    'Getting paid' => $paymentRows,
    'Email (receipts, password links, alerts, campaigns)' => [
        launch_row_email(),
        launch_row_email_bounces(),
        launch_row_alert_address(),
        ['Email partners tool (Admin > Switches)', $flag('PARTNER_EMAIL_ENABLED'), 'Admin > Email partners.'],
    ],
    'Text messages (order updates and pickup codes)' => [
        launch_row_sms(),
    ],
    'Shipping' => [
        ['Delivery zones (Admin > Shipping)', shipping_zones_exist(), 'Delivery is priced by ZIP code, state or city. The United States and Nigeria start with zones; the prices are starting values, so check them there.'],
    ],
];
/* red until no operator can sign in with a password alone (go-live audit 2026-11-12, #9) */
$passwordOnly = admin_password_only_signins();
$groups['Selling at all'][] = ['Every admin sign-in needs an authenticator code', !$passwordOnly, $passwordOnly
    ? 'Still a password alone: '.implode('; ', $passwordOnly).'. Invite each person in Admin > Admin users (they add an authenticator app), or add a totp_secret to each ADMIN_OPERATORS_JSON operator, then remove the password-only logins.'
    : 'Every operator signs in with a password and a six-digit code from an authenticator app.'];
/* red when the scheduler has not finished a run in the last 45 minutes: it releases unpaid stock holds and sends
   queued email (go-live audit 2026-11-12, #66) */
if (function_exists('scheduler_launch_row')) $groups['Selling at all'][] = scheduler_launch_row($db);
@include_once __DIR__.'/../inc/offers.php';
$groups['What shoppers see, and how visits are measured'] = [
    [money_back_days() > 0 ? 'Money-back guarantee: '.money_back_days().' days' : 'Money-back guarantee: off', money_back_days() > 0, 'Top bar, product pages, the bag, checkout and the returns policy. Set the days with MONEY_BACK_DAYS (0 turns it off).'],
    [function_exists('routine_line') && routine_line() !== '' ? 'Mix & save: '.preg_replace('/^Mix & save: |\. Applied in your bag\.$/', '', routine_line()) : 'Mix & save: none', function_exists('routine_tiers') && (bool)routine_tiers(), 'Home page, shop, product pages and the bag. Edit or switch off in Admin > Offers.'],
    ['Lab reports published: '.lab_report_count(), lab_report_count() > 0, 'Add them in Admin > Lab reports. Until one is published the site makes no lab claim.'],
];
/* Google Analytics, the Meta pixel, Google Ads and TikTok: the IDs the pages print, read the way the pages read them (launch_rows_tracking in inc/launch.php) */
foreach (launch_rows_tracking() as $__trackRow) $groups['What shoppers see, and how visits are measured'][] = $__trackRow;
$groups['What shoppers see, and how visits are measured'][] = launch_row_google_signin();   /* optional: "Continue with Google" */
/* the product feed's address, for Meta Commerce Manager and Google Merchant Center (launch_row_catalog_feed in inc/launch.php) */
$groups['What shoppers see, and how visits are measured'][] = launch_row_catalog_feed();
$approved = array_filter(countries_all(false, true), static fn($c) => (int)$c['enabled'] === 1);

$csrf = csrf_token();
admin_head('Launch checklist', 'launch');
admin_pagehead('Launch checklist', 'What stands between built and selling. Nothing here changes a setting for you: you enter the numbers, the server holds the keys.');
if ($message) echo '<div class="auth-alert adm-ok">'.esc($message).'</div>';
if ($error) echo '<div class="auth-alert">'.esc($error).'</div>';
?>
<div class="adm-panel adm-form">
  <h2 class="adm-panel-h">1. Products: <?= (int)$publishedCount ?> of <?= count($products) ?> on sale</h2>
  <form method="post" action="/m/admin/launch.php">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="stock">
    <table class="adm-table"><thead><tr><th></th><th>Product</th><th class="r">Retail</th><th class="r">Member</th><th class="r">PV</th><th class="r">Stock now</th><th>Set stock</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($products as $p): $row = $p['row']; $e = $p['entry']; $art = product_lineup_art($e); ?>
      <tr>
        <td style="width:54px"><?php if ($art !== ''): ?><img src="<?= esc($art) ?>" alt="" width="46" height="46" style="border-radius:8px;display:block"><?php endif; ?></td>
        <td><b><?= esc($e['name']) ?></b><br><span class="adm-muted"><?= esc(product_lineup_count($e, true)) ?></span><?php if ($e['sku'] === 'UPW-CELLIFEIQ-60' && $row && (int)$row['qty'] >= 1000): ?><br><span class="apill warn" style="font-size:.75rem">The <?= (int)$row['qty'] ?> on record are the OLD formula: set the stock you hold of the new one</span><?php endif; ?></td>
        <?php if ($row): ?>
          <td class="r"><?= esc(money_in((float)$row['price'], 'USD')) ?></td><td class="r"><?= esc(money_in((float)$row['dp'], 'USD')) ?></td>
          <td class="r"><?= esc(rtrim(rtrim(number_format((float)($row['points'] > 0 ? $row['points'] : $row['bv']), 2), '0'), '.')) ?></td>
          <td class="r"><?= (int)$row['qty'] ?></td>
          <td><input type="number" name="qty[<?= (int)$row['product_id'] ?>]" min="0" step="1" placeholder="<?= (int)$row['qty'] ?>" style="width:90px;padding:.4rem .5rem;border:1px solid var(--line);border-radius:8px"></td>
          <td><?php if ($p['published']): ?><?= a_pill('active') ?> on sale<?php elseif ($p['needs']): ?><?= a_pill('blocked') ?> needs <?= esc(implode(', ', $p['needs'])) ?><?php else: ?><?= a_pill('ready') ?> ready to publish<?php endif; ?></td>
          <td><a class="adm-link" href="/m/admin/products.php?id=<?= (int)$row['product_id'] ?>">Open</a></td>
        <?php else: ?><td colspan="7" class="adm-muted">Not in the catalog. Add it in Admin &gt; Products.</td><td></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody></table>
    <p style="margin-top:.8rem"><button class="btn" type="submit">Save stock numbers</button> <span class="adm-muted">Type the number you actually hold for each product. Leave a box empty to keep it as is.</span></p>
  </form>
  <p style="margin-top:1rem">
    <button class="btn btn-teal" type="button" id="publish-all"<?= $readyIds ? '' : ' disabled' ?>>Publish all <?= count($readyIds) ?> ready product<?= count($readyIds) === 1 ? '' : 's' ?></button>
    <span class="adm-muted" id="publish-note"><?= $readyIds ? 'Each one is published exactly as in Products > Publish. Publishing needs the four approvals below to be filled in.' : 'Nothing is ready yet: enter stock above, or fix what the Status column says.' ?></span></p>
</div>

<?php foreach ($groups as $title => $items): ?>
<div class="adm-panel"><h2 class="adm-panel-h">2. <?= esc($title) ?></h2>
  <table class="adm-table"><tbody>
  <?php foreach ($items as [$name, $ok, $why]): ?>
    <tr><td style="width:110px"><?= $ok === 'amber' ? '<span class="apill warn">replace</span>' : ($ok === 'warn' ? '<span class="apill neu">warning</span>' : ($ok === 'optional' ? '<span class="apill neu">optional</span>' : ($ok === 'info' ? '<span class="apill neu">info</span>' : a_pill($ok ? 'ready' : 'blocked')))) ?></td><td><code><?= esc($name) ?></code></td><td class="adm-muted"><?= esc($why) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endforeach; ?>

<div class="adm-panel"><h2 class="adm-panel-h">3. Countries that can buy</h2>
  <table class="adm-table"><thead><tr><th>Country</th><th>Currency</th><th>Shipping</th><th></th></tr></thead><tbody>
  <?php foreach ($approved as $code => $c):
      /* delivery zones decide once a country has them; the country's own flat rate is only what applies without zones (#109) */
      $zones = shipping_zones_for((string)$code); $ship = $zones || pricing_country_shipping_configured($c) || pricing_country_uses_env_shipping($c);
      if ($zones) { $rates = array_map(static fn($z) => (float)$z['rate_local'], $zones); $shipText = count($zones).' delivery zone'.(count($zones) === 1 ? '' : 's').', '.money_in(min($rates), (string)$c['currency']).(max($rates) > min($rates) ? ' to '.money_in(max($rates), (string)$c['currency']) : ''); }
      else $shipText = pricing_country_shipping_configured($c) ? money_in((float)$c['shipping_flat_local'], (string)$c['currency']).' flat' : 'the flat rate set on the server'; ?>
    <tr><td><?= esc($c['name']) ?></td><td><?= esc($c['currency']) ?></td>
      <td><?= $ship ? a_pill('ready').' '.esc($shipText) : a_pill('blocked').' not set' ?></td>
      <td><a class="adm-link" href="<?= $zones ? '/m/admin/shipping.php?c='.esc((string)$code) : '/m/admin/countries.php?code='.esc((string)$code) ?>">Edit</a></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <p class="adm-muted" style="margin-top:.6rem">More countries: Admin &gt; Countries &amp; rates, then Approve.</p></div>

<script>
(function(){
  var btn=document.getElementById('publish-all'), note=document.getElementById('publish-note'); if(!btn) return;
  var ids=<?= json_encode($readyIds) ?>, csrf=<?= json_encode($csrf) ?>;
  btn.addEventListener('click',function(){
    btn.disabled=true; var done=0, failed=[];
    (function next(i){
      if(i>=ids.length){ note.textContent='Published '+done+' of '+ids.length+(failed.length?'. Not published: '+failed.join(', ')+' (open the product to see why).':'.'); setTimeout(function(){location.reload();},1800); return; }
      note.textContent='Publishing '+(i+1)+' of '+ids.length+'...';
      var body=new URLSearchParams({csrf:csrf,act:'publish',product_id:String(ids[i])});
      fetch('/m/admin/products.php?id='+ids[i],{method:'POST',body:body,credentials:'same-origin'}).then(function(r){ if(r.url.indexOf('published=1')!==-1) done++; else failed.push('#'+ids[i]); next(i+1); }).catch(function(){ failed.push('#'+ids[i]); next(i+1); });
    })(0);
  });
})();
</script>
<?php admin_foot(); ?>
