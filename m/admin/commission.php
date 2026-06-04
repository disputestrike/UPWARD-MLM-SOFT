<?php
/* Referral commission — D2C sales attributed to an ambassador/referrer, credited to their
   REAL e-wallet on payment. "Mark paid" flips a pending commission to earned + credits the wallet. */
require __DIR__.'/inc.php'; admin_guard();
require_once __DIR__.'/../inc/commission.php';
commission_db();

$msg=''; $msgOk=true;
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['act']??'')==='pay') {
  if (csrf_ok($_POST['csrf']??'')) {
    $r = commission_capture($_POST['ref']??'');
    if ($r && $r['status']==='earned') { $msg='Commission of '.money($r['amount']).' credited to '.esc($r['referrer_id']).'\'s wallet.'; }
    else { $msg='Nothing to credit — already settled or no referrer on that order.'; $msgOk=false; }
  } else { $msg='Session expired — please retry.'; $msgOk=false; }
}

$earned  = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='earned'");
$pending = (float)a_scalar("SELECT IFNULL(SUM(amount),0) FROM m_commissions WHERE status='pending'");
$attrib  = (int)a_scalar("SELECT COUNT(*) FROM m_commissions WHERE referrer_id<>''");
$rate    = commission_rate();
$rows = a_rows("SELECT * FROM m_commissions ORDER BY id DESC LIMIT 200");
/* Resolve referrer names in PHP (avoids a utf8mb4<->utf8mb3 collation clash in SQL). */
$names = [];
$ids = array_values(array_unique(array_filter(array_map(function($r){ return $r['referrer_id']; }, $rows))));
if ($ids) { $l=db(); $in=implode(',', array_map(function($x) use($l){ return "'".mysqli_real_escape_string($l,$x)."'"; }, $ids));
  foreach (['guest_registration','user_registration'] as $tbl) {
    if ($q=@mysqli_query($l, "SELECT user_id, TRIM(CONCAT(first_name,' ',last_name)) nm FROM $tbl WHERE user_id IN ($in)")) {
      while ($x=mysqli_fetch_assoc($q)) { if (empty($names[$x['user_id']]) && trim($x['nm'])!=='') $names[$x['user_id']]=$x['nm']; }
    }
  }
}
$csrf = csrf_token();

admin_head('Commission','commission');
admin_pagehead('Referral commission', 'Goli-style ambassador commission, on your own engine. Default rate '.round($rate*100).'% of order subtotal — credited to the referrer\'s real e-wallet when the order is paid.');
if ($msg) echo '<div class="auth-alert" style="margin-bottom:1rem;'.($msgOk?'background:#e9f5ee;border-color:#bfe3cc;color:#16613f':'').'">'.$msg.'</div>';
?>
<div class="dgrid">
  <div class="dstat"><div class="dlab">Earned (credited)</div><div class="dval"><?= money($earned) ?></div></div>
  <div class="dstat"><div class="dlab">Pending payout</div><div class="dval"><?= money($pending) ?></div></div>
  <div class="dstat"><div class="dlab">Attributed orders</div><div class="dval"><?= number_format($attrib) ?></div></div>
  <div class="dstat"><div class="dlab">Commission rate</div><div class="dval"><?= round($rate*100) ?>%</div></div>
</div>
<div class="dpanel" style="margin-top:1.4rem">
  <h3>Commission ledger</h3>
  <table class="dtable">
    <tr><th>Order</th><th>Buyer</th><th>Referrer</th><th>Base</th><th>Rate</th><th>Commission</th><th>Status</th><th></th></tr>
    <?php if($rows): foreach($rows as $c): ?>
      <tr>
        <td><?= esc($c['order_ref']) ?></td>
        <td><?= esc($c['buyer_email'] ?: $c['buyer_id'] ?: '—') ?></td>
        <td><?= $c['referrer_id'] ? '<a href="/m/admin/customers.php?id='.urlencode($c['referrer_id']).'">'.esc(($names[$c['referrer_id']] ?? '') ?: $c['referrer_id']).'</a> <span style="color:var(--muted);font-size:.78rem">'.esc($c['referrer_type']).'</span>' : '<span style="color:var(--muted)">no referrer</span>' ?></td>
        <td><?= money($c['base']) ?></td>
        <td><?= round($c['rate']*100) ?>%</td>
        <td><b><?= money($c['amount']) ?></b></td>
        <td><?= a_pill($c['status']==='none'?'—':$c['status']) ?></td>
        <td><?php if($c['status']==='pending'): ?>
          <form method="post" style="margin:0"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="pay"><input type="hidden" name="ref" value="<?= esc($c['order_ref']) ?>"><button class="btn btn-teal" style="padding:.3rem .7rem;font-size:.78rem" type="submit">Mark paid &amp; credit</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="8">No commission recorded yet. As referred customers buy, attributed orders appear here.</td></tr>
    <?php endif; ?>
  </table>
</div>
<?php admin_foot(); ?>
