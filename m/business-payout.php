<?php
declare(strict_types=1);
$PTITLE='Business payout';
require_once __DIR__.'/inc/person_auth.php';
require_once __DIR__.'/inc/compensation_operations.php';
business_require_login();
$person=business_current_person();$db=db();$memberId=(string)$person['legacy_distributor_id'];
$context=compensation_payout_context($db,$memberId);$minimum=$context['min_points'];$rate=(float)$context['rate'];$cur=(string)$context['currency'];
$local=static function(float $points)use($rate,$cur):string{return function_exists('money_in')?money_in(round($points*$rate,2),$cur):money($points);};
$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!payouts_enabled())$error='Payout requests are not open yet.';
  elseif(!csrf_ok($_POST['csrf']??''))$error='Your session expired. Please retry.';
  else{$points=floor(((float)($_POST['amount_local']??0)/$rate)*100)/100;[$ok,$result]=compensation_payout_request($db,$memberId,$points,(string)($_POST['destination_email']??''),$memberId);if($ok)$message='Payout request '.$result.' for '.$local($points).' is reserved for finance review.';else$error=$result;}
}
$stmt=$db->prepare('SELECT held,available,reserved,lifetime_earned,lifetime_paid,currency FROM m_compensation_balances WHERE participant_id=? LIMIT 1');$stmt->bind_param('s',$memberId);$stmt->execute();$balance=$stmt->get_result()->fetch_assoc()?:['held'=>0,'available'=>0,'reserved'=>0,'lifetime_earned'=>0,'lifetime_paid'=>0,'currency'=>'USD'];
$stmt=$db->prepare('SELECT request_ref,amount,currency,destination_email,status,batch_ref,provider_ref,requested_at,paid_at FROM m_compensation_payout_requests WHERE participant_id=? ORDER BY id DESC LIMIT 25');$stmt->bind_param('s',$memberId);$stmt->execute();$requests=[];$result=$stmt->get_result();while($row=$result->fetch_assoc())$requests[]=$row;
$ACTIVE='business';require __DIR__.'/inc/header.php';
?>
<main class="biz"><div class="wrap"><div class="biz-hero"><div><div class="eyebrow">Upward Business Center</div><h1>Commissions &amp; payouts</h1><p>Only posted awards that have cleared the return hold become available.</p></div><a class="btn btn-out" href="/m/distributor.php">Back to dashboard</a></div>
<?php if($message):?><div class="biz-welcome"><?= esc($message) ?></div><?php endif;?><?php if($error):?><div class="auth-alert"><?= esc($error) ?></div><?php endif;?>
<div class="biz-grid"><div class="biz-stat"><span>Held</span><b><?= money($balance['held']) ?></b></div><div class="biz-stat"><span>Available</span><b><?= money($balance['available']) ?></b></div><div class="biz-stat"><span>Reserved</span><b><?= money($balance['reserved']) ?></b></div><div class="biz-stat"><span>Lifetime paid</span><b><?= money($balance['lifetime_paid']) ?></b></div></div>
<div class="biz-panels"><section class="biz-panel"><h2>Request payout</h2><?php if(!payouts_enabled()):?><p class="biz-empty">Payout processing is currently disabled while finance configuration is completed. Your balances remain intact.</p><?php elseif((float)$balance['available']<$minimum):?><p class="biz-empty">The minimum payout is <?= money($minimum) ?>. Your available balance is <?= money($balance['available']) ?>.</p><?php else:?><form method="post"><input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>"><div class="field"><label>Destination email</label><input type="email" name="destination_email" value="<?= esc($person['canonical_email']) ?>" required></div><div class="field"><label>Amount (minimum <?= money($minimum) ?>)</label><input type="number" name="amount" min="<?= esc((string)$minimum) ?>" max="<?= esc((string)$balance['available']) ?>" step="0.01" value="<?= esc((string)$balance['available']) ?>" required></div><button class="btn btn-teal">Reserve payout request</button></form><?php endif;?><p class="biz-empty" style="margin-top:12px">A finance operator reviews the request, a second operator records payment, and every movement is written to the immutable ledger.</p></section>
<section class="biz-panel"><h2>Payout history</h2><table class="biz-table"><tr><th>Request</th><th>Status</th><th class="biz-r">Amount</th><th class="biz-r">Date</th></tr><?php if(!$requests):?><tr><td colspan="4">No payout requests.</td></tr><?php else:foreach($requests as $row):?><tr><td><?= esc($row['request_ref']) ?><br><small><?= esc($row['destination_email']) ?></small></td><td><span class="biz-pill"><?= esc($row['status']) ?></span><?= $row['batch_ref']?'<br><small>'.esc($row['batch_ref']).'</small>':'' ?></td><td class="biz-r"><?= money($row['amount']) ?></td><td class="biz-r"><?= esc(date('M j, Y',strtotime($row['requested_at']))) ?></td></tr><?php endforeach;endif;?></table></section></div>
</div></main>
<?php require __DIR__.'/inc/footer.php'; ?>
