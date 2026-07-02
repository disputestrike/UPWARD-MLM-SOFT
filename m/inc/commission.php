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

/* Commission rate (fraction of order subtotal). Env override, Goli-style default 15%. */
function commission_rate(){
  $r = getenv('COMMISSION_RATE');
  if ($r !== false && is_numeric($r)) { $r = (float)$r; if ($r > 1) $r = $r/100; if ($r >= 0 && $r <= 1) return $r; }
  return 0.15;
}

/* Ensure the D2C commission ledger table exists. Returns the connection or null. */
function commission_db(){
  static $ready = false; $l = db(); if (!$l) return null;
  if ($ready) return $l;
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_commissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_ref VARCHAR(24) NOT NULL UNIQUE,
    buyer_id VARCHAR(110) DEFAULT '', buyer_email VARCHAR(190) DEFAULT '',
    referrer_id VARCHAR(110) DEFAULT '', referrer_type VARCHAR(20) DEFAULT '',
    base DECIMAL(10,2) DEFAULT 0, rate DECIMAL(6,4) DEFAULT 0, amount DECIMAL(10,2) DEFAULT 0,
    status VARCHAR(16) DEFAULT 'none',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, paid_at DATETIME NULL,
    KEY k_ref(referrer_id), KEY k_status(status)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $ready = true; return $l;
}

/* Does this id exist as a customer (guest) or distributor? Returns 'guest'|'distributor'|''. */
function commission_user_type($id){
  $id = trim((string)$id); if ($id === '') return '';
  $l = db(); if (!$l) return '';
  $e = mysqli_real_escape_string($l, $id);
  if (($r=@mysqli_query($l,"SELECT 1 FROM guest_registration WHERE user_id='$e' LIMIT 1")) && mysqli_num_rows($r)) return 'guest';
  if (($r=@mysqli_query($l,"SELECT 1 FROM user_registration  WHERE user_id='$e' LIMIT 1")) && mysqli_num_rows($r)) return 'distributor';
  return '';
}

/* Which wallet + ledger does a referrer get paid into? */
function commission_wallet_for($type){
  if ($type === 'distributor') return ['wallet'=>'final_e_wallet', 'ledger'=>'credit_debit',       'label'=>'Income Wallet'];
  return                              ['wallet'=>'guest_e_wallet', 'ledger'=>'guest_credit_debit', 'label'=>'Income Wallet'];
}

/* Resolve who earns commission on this order.
 * Priority: the ambassador link/code captured this session (mref),
 *           else the buyer's own sponsor (their ref_id). Returns [id,type] or ['',''. */
function commission_referrer($order){
  $l = db(); if (!$l) return ['',''];
  $buyer = trim((string)($order['buyer_id'] ?? $order['user_id'] ?? ''));
  $email = strtolower(trim((string)($order['buyer_email'] ?? $order['email'] ?? '')));

  // 1) explicit ambassador attribution captured from a ?ref= link visit
  $cand = trim((string)($_SESSION['mref'] ?? ''));

  // 2) otherwise the buyer's sponsor
  if ($cand === '' && $buyer !== '') {
    $e = mysqli_real_escape_string($l, $buyer);
    $row = @mysqli_query($l, "SELECT ref_id FROM guest_registration WHERE user_id='$e' LIMIT 1");
    if ($row && ($x=mysqli_fetch_assoc($row))) $cand = trim((string)$x['ref_id']);
  }
  if ($cand === '' && $email !== '') {
    $e = mysqli_real_escape_string($l, $email);
    $row = @mysqli_query($l, "SELECT ref_id FROM guest_registration WHERE email='$e' ORDER BY id ASC LIMIT 1");
    if ($row && ($x=mysqli_fetch_assoc($row))) $cand = trim((string)$x['ref_id']);
  }
  if ($cand === '') return ['',''];
  // never pay the buyer for their own purchase
  if ($buyer !== '' && strcasecmp($cand, $buyer) === 0) return ['',''];
  $type = commission_user_type($cand);
  if ($type === '') return ['',''];
  return [$cand, $type];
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
    list($rid, $rtype) = commission_referrer($order);
    $rate  = commission_rate();
    $amt   = $rid !== '' ? round($base * $rate, 2) : 0;
    $status= $rid === '' ? 'none' : ($paid ? 'earned' : 'pending');

    $st = mysqli_prepare($l, "INSERT INTO m_commissions (order_ref,buyer_id,buyer_email,referrer_id,referrer_type,base,rate,amount,status,paid_at) VALUES (?,?,?,?,?,?,?,?,?, ".($status==='earned'?'NOW()':'NULL').")");
    mysqli_stmt_bind_param($st, 'sssssddds', $ref,$buyer,$email,$rid,$rtype,$base,$rate,$amt,$status);
    if (!mysqli_stmt_execute($st)) return null;

    $rowArr = ['order_ref'=>$ref,'buyer_id'=>$buyer,'buyer_email'=>$email,'referrer_id'=>$rid,'referrer_type'=>$rtype,'base'=>$base,'rate'=>$rate,'amount'=>$amt,'status'=>$status];
    if ($status === 'earned') commission_credit($rowArr);
    return $rowArr;
  } catch (\Throwable $e) { return null; }
}

/* Confirm payment for an already-recorded order: flip pending -> earned and credit the wallet. */
function commission_capture($ref){
  try {
    $l = commission_db(); if (!$l) return null;
    $ref = trim((string)$ref); if ($ref === '') return null;
    $eRef = mysqli_real_escape_string($l, $ref);
    $q = @mysqli_query($l, "SELECT * FROM m_commissions WHERE order_ref='$eRef' LIMIT 1");
    if (!$q || !($row=mysqli_fetch_assoc($q))) return null;
    if ($row['status'] !== 'pending') return $row;           // none or already earned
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
