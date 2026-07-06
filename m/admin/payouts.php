<?php
/* Admin payouts — fulfil ambassador cash-out requests (m_payout_requests).
   "Mark paid" debits the member's real wallet + writes a Payout ledger row (audited),
   then records paid_at. "Reject" releases the hold (payout.php only holds requested/approved). */
require_once __DIR__.'/inc.php';
require_once __DIR__.'/../inc/commission.php';   // commission_user_type / commission_wallet_for
admin_guard();

$msg = ''; $msgClass = 'ok';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $l = db();
  if (!csrf_ok($_POST['csrf'] ?? '')) { $msg = 'Session expired — please retry.'; $msgClass = 'bad'; }
  else {
    $do = $_POST['do'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $st = mysqli_prepare($l, "SELECT * FROM m_payout_requests WHERE id=? LIMIT 1");
    $req = null; if ($st) { mysqli_stmt_bind_param($st, 'i', $id); mysqli_stmt_execute($st); $req = mysqli_fetch_assoc(mysqli_stmt_get_result($st)); }
    if (!$req) { $msg = 'Request not found.'; $msgClass = 'bad'; }
    elseif (!in_array($req['status'], ['requested','approved'], true)) { $msg = 'Already '.$req['status'].'.'; $msgClass = 'bad'; }
    elseif ($do === 'reject') {
      $st = mysqli_prepare($l, "UPDATE m_payout_requests SET status='rejected' WHERE id=?");
      mysqli_stmt_bind_param($st, 'i', $id); @mysqli_stmt_execute($st);
      $msg = 'Request rejected — the amount is back in their available balance.';
    } elseif ($do === 'paid') {
      $uid = (string)$req['user_id']; $amt = (float)$req['amount'];
      $w = commission_wallet_for(commission_user_type($uid) ?: 'guest');
      $eU = mysqli_real_escape_string($l, $uid);
      $bal = 0.0; if (($q = @mysqli_query($l, "SELECT IFNULL(SUM(amount),0) FROM {$w['wallet']} WHERE user_id='$eU'")) && ($r = mysqli_fetch_row($q))) $bal = (float)$r[0];
      if ($bal + 0.001 < $amt) { $msg = 'Wallet balance ('.money($bal).') is below the requested '.money($amt).' — reject or wait.'; $msgClass = 'bad'; }
      else {
        @mysqli_query($l, "UPDATE {$w['wallet']} SET amount=amount-$amt WHERE user_id='$eU'");
        $txn = 'PO'.strtoupper(substr(md5($uid.$id.$amt), 0, 10));
        $pp  = mysqli_real_escape_string($l, (string)$req['paypal_email']);
        $desc= mysqli_real_escape_string($l, 'Payout to PayPal '.$req['paypal_email'].' (request #'.$id.')');
        $today = date('Y-m-d');
        $cols = "transaction_no,user_id,credit_amt,debit_amt,admin_charge,receiver_id,sender_id,receive_date,ttype,TranDescription,Cause,Remark,invoice_no,product_name,status,ewallet_used_by,current_url";
        $vals = "'$txn','$eU','0','$amt','0','$eU','ADMIN','$today','Payout','$desc','cash-out','$pp','PO-$id','','0','{$w['label']}','/m/admin/'";
        if ($w['ledger'] === 'credit_debit') { $cols = str_replace('admin_charge,', 'admin_charge,tds,', $cols); $vals = str_replace("'0','$eU'", "'0','','$eU'", $vals); }
        @mysqli_query($l, "INSERT INTO {$w['ledger']} ($cols) VALUES ($vals)");
        $st = mysqli_prepare($l, "UPDATE m_payout_requests SET status='paid', paid_at=NOW() WHERE id=?");
        mysqli_stmt_bind_param($st, 'i', $id); @mysqli_stmt_execute($st);
        $msg = 'Marked paid: '.money($amt).' debited from '.esc($uid).'\'s wallet. Now send the money via PayPal to '.esc($req['paypal_email']).'.';
      }
    }
  }
}

$rows = a_rows("SELECT * FROM m_payout_requests ORDER BY FIELD(status,'requested','approved','paid','rejected'), id DESC LIMIT 200");
$csrf = csrf_token();
admin_head('Payouts', 'payouts');
admin_pagehead('Payout requests', count($rows).' on file. Mark paid AFTER sending the PayPal payment — it debits the wallet and writes the ledger row.');
if ($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.$msg.'</div>';
?>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>#</th><th>Member</th><th>PayPal email</th><th class="r">Amount</th><th>Requested</th><th>Status</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="7" class="adm-empty">No payout requests yet. They appear when members cash out from /m/payout.php.</td></tr>
    <?php else: foreach ($rows as $r): ?>
      <tr>
        <td class="adm-muted">#<?= (int)$r['id'] ?></td>
        <td><a href="/m/admin/customers.php?id=<?= urlencode($r['user_id']) ?>"><?= esc($r['user_id']) ?></a><br><span class="adm-muted"><?= esc($r['email']) ?></span></td>
        <td><?= esc($r['paypal_email']) ?></td>
        <td class="r"><b><?= money($r['amount']) ?></b></td>
        <td class="adm-muted"><?= esc(date('M j, Y', strtotime($r['created_at']))) ?></td>
        <td><?= a_pill($r['status']) ?></td>
        <td class="r adm-actions">
          <?php if (in_array($r['status'], ['requested','approved'], true)): ?>
          <form method="post" action="/m/admin/payouts.php" style="display:inline" onsubmit="return confirm('Confirm you have SENT <?= money($r['amount']) ?> to <?= esc($r['paypal_email']) ?> — this debits their wallet.')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="paid"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="abtn ok" type="submit">Mark paid</button></form>
          <form method="post" action="/m/admin/payouts.php" style="display:inline" onsubmit="return confirm('Reject this request?')"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="do" value="reject"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="abtn bad" type="submit">Reject</button></form>
          <?php elseif ($r['status'] === 'paid' && $r['paid_at']): ?><span class="adm-muted">paid <?= esc(date('M j', strtotime($r['paid_at']))) ?></span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
