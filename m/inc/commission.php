<?php
/* Commission bridge — connects the NEW D2C store to the EXISTING MLM engine.
 *
 * Model (Goli-style ambassador, running on YOUR own engine):
 *   When a referred customer buys, their referrer earns a flat % commission,
 *   credited to the referrer's REAL e-wallet (guest_e_wallet / final_e_wallet)
 *   and logged to the REAL ledger (guest_credit_debit / credit_debit) — the same
 *   tables the legacy distributor dashboard already reads.
 *
 * A clean D2C view lives in m_commissions (one row per order) so the admin can
 * see attribution + pending/earned at a glance, while the wallet credit makes it
 * real inside the engine.
 *
 * Everything here is defensive: a commission failure must NEVER break an order.
 */
require_once __DIR__.'/lib.php';
require_once __DIR__.'/partners.php';

/* No default entitlement: an exact approved program rate is mandatory. */
function commission_rate(){
  return partner_program_enabled() ? partner_commission_rate() : 0.0;
}

/* Ensure the D2C commission ledger table exists. Returns the connection or null. */
function commission_db(){
  /* Provisioned by the versioned pre-deploy migration runner. */
  return db();
}

/* Does this id exist as a customer (guest) or distributor? Returns 'guest'|'distributor'|''. */
function commission_user_type($id){
  return partner_user_type($id);
}

/* Which wallet + ledger does a referrer get paid into? */
function commission_wallet_for($type){
  if ($type === 'distributor') return ['wallet'=>'final_e_wallet', 'ledger'=>'credit_debit',       'label'=>'Income Wallet'];
  return                              ['wallet'=>'guest_e_wallet', 'ledger'=>'guest_credit_debit', 'label'=>'Income Wallet'];
}

/* Resolve a currently approved partner. Legacy sponsor trees grant no entitlement. */
function commission_referrer($order){
  if (!partner_program_enabled()) return ['','',''];
  $buyer = trim((string)($order['buyer_id'] ?? $order['user_id'] ?? ''));
  $cand = trim((string)($order['referrer_id'] ?? ''));
  if ($cand === '') $cand = trim((string)($_SESSION['mref'] ?? ''));
  $profile = partner_profile_for_candidate($cand);
  if (!$profile) return ['','',''];
  if ($buyer !== '' && strcasecmp($profile['user_id'], $buyer) === 0) return ['','',''];
  $type = partner_user_type($profile['user_id']);
  if ($type === '') return ['','',''];
  return [$profile['user_id'], $type, $profile['partner_ref']];
}

/* Credit a referrer's real wallet + write the real ledger row. Idempotency is the
 * caller's job (m_commissions.status). Returns true on a successful wallet update. */
function commission_credit($c){
  $l = db(); if (!$l) return false;
  $rid = trim((string)$c['referrer_id']); if ($rid === '') return false;
  $amt = (float)$c['amount']; if ($amt <= 0) return false;
  $w   = commission_wallet_for($c['referrer_type']);
  $eR  = mysqli_real_escape_string($l, $rid);

  /* wallet: update existing balance, else create the row */
  $q = @mysqli_query($l, "SELECT id FROM {$w['wallet']} WHERE user_id='$eR' LIMIT 1");
  if ($q && mysqli_num_rows($q)) {
    @mysqli_query($l, "UPDATE {$w['wallet']} SET amount=amount+$amt WHERE user_id='$eR'");
  } else {
    @mysqli_query($l, "INSERT INTO {$w['wallet']} (user_id,amount,status) VALUES ('$eR',$amt,0)");
  }

  /* ledger: real credit_debit / guest_credit_debit row (named columns; guest table has no `tds`) */
  $txn  = 'RC'.strtoupper(substr(md5($c['order_ref'].$rid), 0, 10));
  $buy  = mysqli_real_escape_string($l, (string)$c['buyer_id']);
  $ref  = mysqli_real_escape_string($l, (string)$c['order_ref']);
  $amtS = mysqli_real_escape_string($l, (string)$amt);
  $desc = mysqli_real_escape_string($l, 'Referral commission ('.round($c['rate']*100).'%) on order '.$c['order_ref']);
  $today= date('Y-m-d');
  $cols = "transaction_no,user_id,credit_amt,debit_amt,admin_charge,receiver_id,sender_id,receive_date,ttype,TranDescription,Cause,Remark,invoice_no,product_name,status,ewallet_used_by,current_url";
  $vals = "'$txn','$eR','$amtS','0','0','$eR','$buy','$today','Referral Commission','$desc','D2C referral','','$ref','Upward order','0','{$w['label']}','/m/'";
  if ($w['ledger'] === 'credit_debit') { $cols = str_replace('admin_charge,', 'admin_charge,tds,', $cols); $vals = str_replace("'0','$eR'", "'0','','$eR'", $vals); }
  @mysqli_query($l, "INSERT INTO {$w['ledger']} ($cols) VALUES ($vals)");
  return true;
}

/* Record commission for an order. $order needs: ref, user_id/buyer_id, email/buyer_email, subtotal/base.
 * $paid=true credits the wallet immediately (use on confirmed payment); otherwise it stays pending.
 * Idempotent on order_ref. Returns the m_commissions row (array) or null. */
function commission_record($order, $paid=false){
  if (!partner_program_enabled() || commission_rate() <= 0) return null;
  try {
    $l = commission_db(); if (!$l) return null;
    $ref = trim((string)($order['ref'] ?? $order['order_ref'] ?? '')); if ($ref === '') return null;

    $eRef = mysqli_real_escape_string($l, $ref);
    $ex = @mysqli_query($l, "SELECT * FROM m_commissions WHERE order_ref='$eRef' LIMIT 1");
    if ($ex && ($row=mysqli_fetch_assoc($ex))) {            // already recorded
      if ($paid && $row['status'] === 'pending') return commission_capture($ref);
      return $row;
    }

    $buyer = trim((string)($order['buyer_id'] ?? $order['user_id'] ?? ''));
    $email = strtolower(trim((string)($order['buyer_email'] ?? $order['email'] ?? '')));
    $base  = (float)($order['base'] ?? $order['subtotal'] ?? $order['total'] ?? 0);
    list($rid, $rtype, $partnerRef) = commission_referrer($order);
    $rate  = commission_rate();
    $amt   = $rid !== '' ? round($base * $rate, 2) : 0;
    $status= $rid === '' ? 'none' : ($paid ? 'earned' : 'pending');

    $terms = partner_terms_version();
    $st = mysqli_prepare($l, "INSERT INTO m_commissions
      (order_ref,buyer_id,buyer_email,referrer_id,referrer_type,partner_ref,terms_version,base,rate,amount,status,paid_at)
      VALUES (?,?,?,?,?,?,?,?,?,?,?, ".($status==='earned'?'NOW()':'NULL').")");
    mysqli_stmt_bind_param($st, 'sssssssddds', $ref,$buyer,$email,$rid,$rtype,$partnerRef,$terms,$base,$rate,$amt,$status);
    if (!mysqli_stmt_execute($st)) return null;

    $rowArr = ['order_ref'=>$ref,'buyer_id'=>$buyer,'buyer_email'=>$email,'referrer_id'=>$rid,'referrer_type'=>$rtype,'partner_ref'=>$partnerRef,'terms_version'=>$terms,'base'=>$base,'rate'=>$rate,'amount'=>$amt,'status'=>$status];
    if ($status === 'earned') commission_credit($rowArr);
    return $rowArr;
  } catch (\Throwable $e) { return null; }
}

/* Confirm payment for an already-recorded order: flip pending -> earned and credit the wallet. */
function commission_capture($ref){
  if (!partner_program_enabled()) return null;
  try {
    $l = commission_db(); if (!$l) return null;
    $ref = trim((string)$ref); if ($ref === '') return null;
    $eRef = mysqli_real_escape_string($l, $ref);
    $q = @mysqli_query($l, "SELECT * FROM m_commissions WHERE order_ref='$eRef' LIMIT 1");
    if (!$q || !($row=mysqli_fetch_assoc($q))) return null;
    if ($row['status'] !== 'pending') return $row;           // none or already earned
    $profile = partner_profile_for_candidate($row['partner_ref'] ?: $row['referrer_id']);
    if (!$profile || !hash_equals((string)$row['terms_version'], partner_terms_version())) return $row;
    if (commission_credit($row)) {
      @mysqli_query($l, "UPDATE m_commissions SET status='earned', paid_at=NOW() WHERE order_ref='$eRef'");
      $row['status'] = 'earned';
    }
    return $row;
  } catch (\Throwable $e) { return null; }
}

/* Reverse a commission when its order is refunded or cancelled (the Terms promise this).
 * pending -> just mark 'reversed' (nothing was credited); earned -> debit the wallet,
 * write a reversal ledger row, mark 'reversed'. Idempotent via m_commissions.status. */
function commission_reverse($ref){
  /* Reversals remain available after a program is paused. */
  try {
    $l = commission_db(); if (!$l) return null;
    $ref = trim((string)$ref); if ($ref === '') return null;
    $eRef = mysqli_real_escape_string($l, $ref);
    $q = @mysqli_query($l, "SELECT * FROM m_commissions WHERE order_ref='$eRef' LIMIT 1");
    if (!$q || !($row=mysqli_fetch_assoc($q))) return null;
    if ($row['status'] === 'pending') {
      @mysqli_query($l, "UPDATE m_commissions SET status='reversed' WHERE order_ref='$eRef'");
      $row['status'] = 'reversed'; return $row;
    }
    if ($row['status'] !== 'earned') return $row;            // none / already reversed
    $rid = trim((string)$row['referrer_id']); $amt = (float)$row['amount'];
    if ($rid === '' || $amt <= 0) return $row;
    $w  = commission_wallet_for($row['referrer_type'] ?: commission_user_type($rid));
    $eR = mysqli_real_escape_string($l, $rid);
    @mysqli_query($l, "UPDATE {$w['wallet']} SET amount=amount-$amt WHERE user_id='$eR'");
    /* reversal ledger row (debit) — mirrors commission_credit's insert */
    $txn  = 'RV'.strtoupper(substr(md5($row['order_ref'].$rid), 0, 10));
    $buy  = mysqli_real_escape_string($l, (string)$row['buyer_id']);
    $oref = mysqli_real_escape_string($l, (string)$row['order_ref']);
    $amtS = mysqli_real_escape_string($l, (string)$amt);
    $desc = mysqli_real_escape_string($l, 'Commission reversed — order '.$row['order_ref'].' refunded/cancelled');
    $today= date('Y-m-d');
    $cols = "transaction_no,user_id,credit_amt,debit_amt,admin_charge,receiver_id,sender_id,receive_date,ttype,TranDescription,Cause,Remark,invoice_no,product_name,status,ewallet_used_by,current_url";
    $vals = "'$txn','$eR','0','$amtS','0','$eR','$buy','$today','Commission Reversal','$desc','D2C refund','','$oref','Upward order','0','{$w['label']}','/m/'";
    if ($w['ledger'] === 'credit_debit') { $cols = str_replace('admin_charge,', 'admin_charge,tds,', $cols); $vals = str_replace("'0','$eR'", "'0','','$eR'", $vals); }
    @mysqli_query($l, "INSERT INTO {$w['ledger']} ($cols) VALUES ($vals)");
    @mysqli_query($l, "UPDATE m_commissions SET status='reversed' WHERE order_ref='$eRef'");
    $row['status'] = 'reversed';
    return $row;
  } catch (\Throwable $e) { return null; }
}

/* Stats for a customer/ambassador's own account view. */
function commission_customer_stats($uid, $email=''){
  $out = ['referred'=>0,'earned'=>0.0,'pending'=>0.0,'wallet'=>0.0];
  if (!partner_profile_for_user($uid)) return $out;
  $l = db(); if (!$l) return $out;
  $uid = trim((string)$uid); if ($uid === '') return $out;
  $e = mysqli_real_escape_string($l, $uid);
  if ($r=@mysqli_query($l, "SELECT COUNT(*) c FROM guest_registration WHERE ref_id='$e'")) { $out['referred'] = (int)(mysqli_fetch_row($r)[0] ?? 0); }
  if (commission_db()) {
    if ($r=@mysqli_query($l, "SELECT status, IFNULL(SUM(amount),0) s FROM m_commissions WHERE referrer_id='$e' GROUP BY status")) {
      while ($x=mysqli_fetch_assoc($r)) { if ($x['status']==='earned') $out['earned']=(float)$x['s']; elseif ($x['status']==='pending') $out['pending']=(float)$x['s']; }
    }
  }
  $wb = 0.0;
  if ($r=@mysqli_query($l, "SELECT IFNULL(SUM(amount),0) FROM guest_e_wallet WHERE user_id='$e'")) $wb += (float)(mysqli_fetch_row($r)[0] ?? 0);
  if ($r=@mysqli_query($l, "SELECT IFNULL(SUM(amount),0) FROM final_e_wallet WHERE user_id='$e'")) $wb += (float)(mysqli_fetch_row($r)[0] ?? 0);
  $out['wallet'] = $wb;
  return $out;
}
