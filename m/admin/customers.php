<?php
/* Customers — real people from guest_registration, with sponsor, downline, orders, wallet, autoships. */
require __DIR__.'/inc.php'; admin_guard();
function sq($s){ return mysqli_real_escape_string(db(), (string)$s); }
$id = trim($_GET['id'] ?? '');
admin_head('Customers','customers');

if ($id !== '') {
  $cc = a_rows("SELECT * FROM guest_registration WHERE user_id='".sq($id)."' LIMIT 1");
  $c = $cc[0] ?? null;
  if (!$c) { admin_pagehead('Customer not found'); echo '<p><a href="/m/admin/customers.php">&larr; Back</a></p>'; admin_foot(); exit; }
  $rr = $c['ref_id'] ? a_rows("SELECT user_id,first_name,last_name FROM guest_registration WHERE user_id='".sq($c['ref_id'])."' LIMIT 1") : [];
  if (!$rr && $c['ref_id']) $rr = a_rows("SELECT user_id,first_name,last_name FROM user_registration WHERE user_id='".sq($c['ref_id'])."' LIMIT 1");
  $refRow = $rr[0] ?? null;
  $down   = a_rows("SELECT user_id,first_name,last_name,email,registration_date FROM guest_registration WHERE ref_id='".sq($id)."' ORDER BY registration_date DESC");
  $orders = a_rows("SELECT invoice_no,product_name,quantity,price,bv,purchase_date FROM guest_eshop_purchase_detail WHERE user_id='".sq($id)."' ORDER BY pd_id DESC LIMIT 25");
  $wallet = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM guest_e_wallet WHERE user_id='".sq($id)."'");
  $autos  = a_rows("SELECT product_id,quantity,cart_price,pv,created_on FROM cart_autoship WHERE customer_id='".sq($id)."' ORDER BY id DESC");
  admin_pagehead(trim($c['first_name'].' '.$c['last_name']) ?: $c['user_id'], 'Customer · '.$c['user_id']);
  ?>
  <p style="margin-bottom:1rem"><a href="/m/admin/customers.php">&larr; All customers</a></p>
  <div class="dcols">
    <div class="dpanel"><h3>Profile</h3>
      <table class="dtable">
        <tr><th>Customer ID</th><td><?= esc($c['user_id']) ?></td></tr>
        <tr><th>Email</th><td><?= esc($c['email']) ?></td></tr>
        <tr><th>Phone</th><td><?= esc($c['telephone']) ?></td></tr>
        <tr><th>Location</th><td><?= esc(trim($c['city'].' '.$c['state'].' '.$c['country'])) ?></td></tr>
        <tr><th>Sponsor</th><td><?= $refRow ? '<a href="/m/admin/customers.php?id='.urlencode($c['ref_id']).'">'.esc(trim($refRow['first_name'].' '.$refRow['last_name'])).'</a> ('.esc($c['ref_id']).')' : ($c['ref_id']?esc($c['ref_id']):'—') ?></td></tr>
        <tr><th>Rank</th><td><?= esc($c['user_rank_name'] ?: $c['designation'] ?: '—') ?></td></tr>
        <tr><th>Joined</th><td><?= esc($c['registration_date']) ?></td></tr>
        <tr><th>E-wallet</th><td><b><?= money($wallet) ?></b></td></tr>
      </table>
    </div>
    <div class="dpanel"><h3>Referrals — sponsored (<?= count($down) ?>)</h3>
      <table class="dtable"><tr><th>Name</th><th>Email</th><th>Joined</th></tr>
      <?php if($down): foreach($down as $d): ?>
        <tr><td><a href="/m/admin/customers.php?id=<?= urlencode($d['user_id']) ?>"><?= esc(trim($d['first_name'].' '.$d['last_name'])) ?></a></td><td><?= esc($d['email']) ?></td><td><?= esc($d['registration_date']) ?></td></tr>
      <?php endforeach; else: ?><tr><td colspan="3">No referrals yet.</td></tr><?php endif; ?>
      </table>
    </div>
  </div>
  <div class="dpanel" style="margin-top:1.4rem"><h3>Orders (<?= count($orders) ?>)</h3>
    <table class="dtable"><tr><th>Invoice</th><th>Product</th><th>Qty</th><th>Price</th><th>BV</th><th>Date</th></tr>
    <?php if($orders): foreach($orders as $o): ?>
      <tr><td><?= esc($o['invoice_no']) ?></td><td><?= esc($o['product_name']) ?></td><td><?= (int)$o['quantity'] ?></td><td><?= money($o['price']) ?></td><td><?= (int)$o['bv'] ?></td><td><?= esc($o['purchase_date']) ?></td></tr>
    <?php endforeach; else: ?><tr><td colspan="6">No orders.</td></tr><?php endif; ?>
    </table>
  </div>
  <?php if($autos): ?>
  <div class="dpanel" style="margin-top:1.4rem"><h3>Autoship / subscriptions (<?= count($autos) ?>)</h3>
    <table class="dtable"><tr><th>Product</th><th>Qty</th><th>Price</th><th>PV</th><th>Since</th></tr>
    <?php foreach($autos as $a): ?><tr><td><?= (int)$a['product_id'] ?></td><td><?= (int)$a['quantity'] ?></td><td><?= money($a['cart_price']) ?></td><td><?= (int)$a['pv'] ?></td><td><?= esc($a['created_on']) ?></td></tr><?php endforeach; ?>
    </table>
  </div>
  <?php endif;
} else {
  $q = trim($_GET['q'] ?? '');
  $where = $q!=='' ? "WHERE g.user_id LIKE '%".sq($q)."%' OR g.email LIKE '%".sq($q)."%' OR g.first_name LIKE '%".sq($q)."%' OR g.last_name LIKE '%".sq($q)."%'" : '';
  $rows = a_rows("SELECT g.user_id,g.first_name,g.last_name,g.email,g.ref_id,g.registration_date,
    (SELECT IFNULL(SUM(amount),0) FROM guest_e_wallet w WHERE w.user_id=g.user_id COLLATE utf8mb3_general_ci) wallet,
    (SELECT COUNT(*) FROM guest_eshop_purchase_detail o WHERE o.user_id=g.user_id COLLATE utf8mb3_general_ci) orders
    FROM guest_registration g $where ORDER BY g.registration_date DESC LIMIT 300");
  $total = (int)a_scalar("SELECT COUNT(*) FROM guest_registration");
  admin_pagehead('Customers', $total.' customers in your network. Sponsor = who referred them.');
  ?>
  <form class="asearch" method="get"><input name="q" value="<?= esc($q) ?>" placeholder="Search name, email, or ID…"><button class="btn btn-teal" type="submit">Search</button><?php if($q): ?> <a class="btn btn-out" href="/m/admin/customers.php">Clear</a><?php endif; ?></form>
  <div class="dpanel">
    <table class="dtable"><tr><th>ID</th><th>Name</th><th>Email</th><th>Sponsor</th><th>Orders</th><th>Wallet</th><th>Joined</th><th></th></tr>
    <?php if($rows): foreach($rows as $r): ?>
      <tr>
        <td><?= esc($r['user_id']) ?></td>
        <td><?= esc(trim($r['first_name'].' '.$r['last_name'])) ?></td>
        <td><?= esc($r['email']) ?></td>
        <td><?= $r['ref_id'] ? '<a href="/m/admin/customers.php?id='.urlencode($r['ref_id']).'">'.esc($r['ref_id']).'</a>' : '—' ?></td>
        <td><?= (int)$r['orders'] ?></td>
        <td><?= money($r['wallet']) ?></td>
        <td><?= esc($r['registration_date']) ?></td>
        <td><a class="btn btn-out" style="padding:.3rem .7rem;font-size:.78rem" href="/m/admin/customers.php?id=<?= urlencode($r['user_id']) ?>">View</a></td>
      </tr>
    <?php endforeach; else: ?><tr><td colspan="8">No customers match.</td></tr><?php endif; ?>
    </table>
  </div>
  <?php
}
admin_foot();
