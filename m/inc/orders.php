<?php
/* Orders: persistence + confirmation email. The spine that connects cart -> order -> first-party data -> lifecycle email. */
require_once __DIR__.'/mailer.php';   // pulls lib (db/esc) + mailer (email_layout, mail_enqueue, app_url)

function orders_db(){
  /* Schema changes belong to versioned pre-deploy migrations. Request traffic
     must never acquire DDL locks or silently mutate production. */
  return db();
}
function order_ref(){ return 'UP-'.strtoupper(bin2hex(random_bytes(4))); }

function order_transition_allowed($current, $next){
  $current = strtolower(trim((string)$current));
  $next = strtolower(trim((string)$next));
  if ($current === $next) return true;
  $allowed = [
    'reserved'=>['cancelled'],
    'paid'=>['processing'],
    'processing'=>['shipped'],
    'shipped'=>['delivered'],
    'delivered'=>[],
    'cancelled'=>[],
    'refunded'=>[],
  ];
  return in_array($next, $allowed[$current]??[], true);
}

/* Atomically update fulfilment state, shipment metadata, and its audit event.
   Payment/refund states remain provider-controlled through the transition map. */
function order_fulfillment_update(mysqli $db, int $orderId, string $nextStatus, string $carrier, string $trackingNumber, string $operatorId): array {
  $nextStatus=strtolower(trim($nextStatus));
  $carrier=trim($carrier); $trackingNumber=trim($trackingNumber); $operatorId=trim($operatorId);
  $statuses=['reserved','processing','paid','shipped','delivered','cancelled','refunded'];
  if($orderId<=0 || !in_array($nextStatus,$statuses,true))return['ok'=>false,'message'=>'Invalid order or status.'];
  if($operatorId==='')$operatorId='legacy-admin';
  if(strlen($carrier)>60 || strlen($trackingNumber)>120 || strlen($operatorId)>110)return['ok'=>false,'message'=>'Carrier, tracking number, or operator ID is too long.'];
  if($nextStatus==='shipped' && ($carrier==='' || $trackingNumber===''))return['ok'=>false,'message'=>'Carrier and tracking number are required before an order can be marked shipped.'];
  if(!$db->begin_transaction())return['ok'=>false,'message'=>'Could not start the fulfilment update.'];
  try{
    $lock=$db->prepare('SELECT id,ref,status,email,name,carrier,tracking_number,shipped_at FROM m_orders WHERE id=? LIMIT 1 FOR UPDATE');
    if(!$lock)throw new RuntimeException('fulfilment_prepare_failed');
    $lock->bind_param('i',$orderId);
    if(!$lock->execute())throw new RuntimeException('fulfilment_lock_failed');
    $order=$lock->get_result()->fetch_assoc();
    if(!$order)throw new RuntimeException('fulfilment_order_missing');
    $current=(string)$order['status'];
    if(!order_transition_allowed($current,$nextStatus))throw new RuntimeException('fulfilment_transition_blocked');
    $changed=$current!==$nextStatus;
    $update=$db->prepare("UPDATE m_orders SET status=?,tracking_number=?,carrier=?,shipped_at=CASE WHEN ?='shipped' THEN COALESCE(shipped_at,NOW()) ELSE shipped_at END,row_version=row_version+1 WHERE id=?");
    if(!$update)throw new RuntimeException('fulfilment_update_prepare_failed');
    $update->bind_param('ssssi',$nextStatus,$trackingNumber,$carrier,$nextStatus,$orderId);
    if(!$update->execute() || $update->affected_rows!==1)throw new RuntimeException('fulfilment_update_failed');
    if($changed){
      $audit=$db->prepare("INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,actor_type,actor_id) VALUES (?,?,?,'fulfilment_update','admin',?)");
      if(!$audit)throw new RuntimeException('fulfilment_audit_prepare_failed');
      $audit->bind_param('ssss',$order['ref'],$current,$nextStatus,$operatorId);
      if(!$audit->execute())throw new RuntimeException('fulfilment_audit_failed');
    }
    if(!$db->commit())throw new RuntimeException('fulfilment_commit_failed');
    $order['status']=$nextStatus; $order['carrier']=$carrier; $order['tracking_number']=$trackingNumber;
    return['ok'=>true,'message'=>'Order updated to "'.$nextStatus.'".','order'=>$order,'status_changed'=>$changed];
  }catch(Throwable $error){
    @$db->rollback();
    $messages=[
      'fulfilment_order_missing'=>'Order not found.',
      'fulfilment_transition_blocked'=>'Blocked: financial states are provider-controlled and fulfilment states cannot move backward.',
    ];
    return['ok'=>false,'message'=>$messages[$error->getMessage()]??'The fulfilment update could not be saved. Nothing was changed.'];
  }
}

/* Sales tax: home-state nexus model. Set TAX_STATE (e.g. "TX") + TAX_RATE (e.g. "8.25")
   and orders shipping to that state get taxed on the discounted product total (not shipping).
   Both unset (the default) => 0 tax everywhere: identical behavior to before. */
function tax_rate_for($state){
  $cfgState = strtoupper(trim((string)getenv('TAX_STATE')));
  $rate = (float)getenv('TAX_RATE');
  if ($cfgState === '' || $rate <= 0) return 0.0;
  return (strtoupper(trim((string)$state)) === $cfgState) ? $rate : 0.0;
}

/* Single source of truth for cart math — used by checkout, PayPal, and (future) cart.
   $state = destination state (2-letter) when known; '' computes without tax. */
function cart_compute($state=''){
  @include_once __DIR__.'/offers.php';
  @include_once __DIR__.'/partners.php';
  $cart=$_SESSION['mcart']??[]; $subs=subscriptions_enabled() ? ($_SESSION['msub']??[]) : [];
  $items=[]; $sub=0; $sav=0; $qsav=0;
  foreach($cart as $id=>$qty){ $p=product($id); if(!$p) continue; $isSub=isset($subs[$id]); $line=(float)$p['price']*(int)$qty;
    $unitBv=max(0,(float)($p['bv']??0)); $lineBv=round($unitBv*(int)$qty,4);
    if($isSub){ $sav+=round($line*subscription_discount_rate(),2); }
    elseif(function_exists('qty_break')){ $qb=qty_break($id,$qty); if($qb){ $qsav+=round($line*$qb['discount_pct']/100,2); } }  // bulk qty-break (doesn't stack with S&S)
    $sub+=$line;
    $items[]=['product_id'=>(int)$id,'name'=>$p['product_name'],'qty'=>(int)$qty,'price'=>(float)$p['price'],'sub'=>$isSub?1:0,'line'=>$line,'unit_bv'=>$unitBv,'line_bv'=>$lineBv]; }
  $net=$sub-$sav-$qsav; $code=promotions_enabled() ? ($_SESSION['mcode']??'') : ''; $disc=0; $ship=shipping_for_subtotal($net);
  if($code!=='' && promotions_enabled() && function_exists('promo_lookup') && ($pr=promo_lookup($code))){
    if((float)$pr['min_subtotal']<=0 || $net>=(float)$pr['min_subtotal']){
      if($pr['kind']==='freeship') $ship=0; else $disc=round($net*max(0,(int)$pr['value'])/100,2);
    }
  }
  /* Approved partner discount: explicit, capped, and separately promotion-gated. */
  $ambPct=function_exists('partner_friend_discount_percent') ? partner_friend_discount_percent() : 0;
  if(!empty($_SESSION['mref']) && $ambPct>0 && function_exists('partner_profile_for_candidate') && partner_profile_for_candidate($_SESSION['mref'])){ $ambDisc=round($net*$ambPct/100,2);
    if($ambDisc>$disc){ $disc=$ambDisc; $code='FRIEND'.$ambPct; } }
  $taxRate=tax_rate_for($state);
  $tax=$taxRate>0 ? round(max(0,$net-$disc)*$taxRate/100,2) : 0.0;
  $grand=max(0,$net-$disc)+$ship+$tax;
  $commissionable=round(max(0,$net-$disc),2); $allocated=0.0; $itemCount=count($items);
  foreach($items as $index=>&$item){
    $itemNet=$index===$itemCount-1
      ? round($commissionable-$allocated,2)
      : round($sub>0 ? $commissionable*((float)$item['line']/$sub) : 0,2);
    $item['net_line_sales']=max(0,$itemNet); $allocated+=max(0,$itemNet);
  }
  unset($item);
  $commissionableBv=round(array_sum(array_column($items,'line_bv')),4);
  return ['items'=>$items,'subtotal'=>$sub,'commissionable_subtotal'=>$commissionable,'commissionable_bv'=>$commissionableBv,'savings'=>$sav,'qty_savings'=>$qsav,'discount'=>$disc,'shipping'=>$ship,'tax'=>$tax,'tax_state'=>($tax>0?strtoupper(trim((string)$state)):''),'total'=>$grand,'is_subscription'=>!empty($subs)?1:0,'code'=>$code];
}

/* Insert an order inside an existing transaction. No external side effects. */
function order_insert($l, $o, $ref){
  if (!$l || !is_array($o)) return null;
  $ref = strtoupper(trim((string)$ref));
  if (!preg_match('/^UP-[A-F0-9]{8}$/', $ref)) return null;
  $uid=(string)($o['user_id']??''); $em=strtolower(trim($o['email'])); $nm=(string)($o['name']??''); $ph=(string)($o['phone']??''); $ad=(string)($o['address']??'');
  if (!filter_var($em, FILTER_VALIDATE_EMAIL)) return null;
  $sub=(float)$o['subtotal']; $commissionable=max(0,(float)($o['commissionable_subtotal']??($sub-(float)($o['discount']??0))));
  $commissionableBv=max(0,(float)($o['commissionable_bv']??0));
  $personRef=(string)($o['purchaser_person_ref']??''); $sponsorId=(string)($o['ambassador_ref']??$o['compensation_sponsor_id']??'');
  $dis=(float)($o['discount']??0); $shp=(float)($o['shipping']??0); $tax=(float)($o['tax']??0); $txs=(string)($o['tax_state']??''); $tot=(float)$o['total'];
  $code=(string)($o['code']??''); $isSub=(int)($o['is_subscription']??0); $src=(string)($o['source']??'web');
  $status=(string)($o['status']??'reserved');
  if (!in_array($status, ['reserved','paid'], true)) return null;
  $st=mysqli_prepare($l,"insert into m_orders (ref,user_id,purchaser_person_ref,compensation_sponsor_id,email,name,phone,address,subtotal,commissionable_subtotal,commissionable_bv,discount,shipping,tax,tax_state,total,code,is_subscription,source,status) values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
  if (!$st) return null;
  mysqli_stmt_bind_param($st,'ssssssssddddddsdsiss',$ref,$uid,$personRef,$sponsorId,$em,$nm,$ph,$ad,$sub,$commissionable,$commissionableBv,$dis,$shp,$tax,$txs,$tot,$code,$isSub,$src,$status);
  if(!mysqli_stmt_execute($st)) return null;
  $oid=mysqli_insert_id($l);
  foreach(($o['items']??[]) as $it){
    $pid=(int)($it['product_id']??0); $inm=(string)($it['name']??''); $q=(int)($it['qty']??1); $pr=(float)($it['price']??0); $is=(int)($it['sub']??0);
    $unitBv=max(0,(float)($it['unit_bv']??0)); $lineBv=max(0,(float)($it['line_bv']??($unitBv*$q))); $netLine=max(0,(float)($it['net_line_sales']??($pr*$q)));
    if ($pid <= 0 || $q <= 0 || $q > 100 || $pr < 0) return null;
    $is2=mysqli_prepare($l,"insert into m_order_items (order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub) values (?,?,?,?,?,?,?,?,?)");
    if (!$is2) return null;
    mysqli_stmt_bind_param($is2,'iisiddddi',$oid,$pid,$inm,$q,$pr,$unitBv,$lineBv,$netLine,$is);
    if(!mysqli_stmt_execute($is2)) return null;
  }
  /* Persist first-touch marketing attribution onto the order (which channel earned this sale). */
  $a = is_array($o['attribution']??null)
    ? $o['attribution']
    : (function_exists('attribution') ? attribution() : []);
  if ($a) {
    $us=(string)($a['source']??''); $um=(string)($a['medium']??''); $uc=(string)($a['campaign']??'');
    $uco=(string)($a['content']??''); $ut=(string)($a['term']??''); $rf=(string)($a['referrer']??''); $ld=(string)($a['landing']??'');
    $ua=mysqli_prepare($l,"update m_orders set utm_source=?,utm_medium=?,utm_campaign=?,utm_content=?,utm_term=?,referrer=?,landing=? where id=?");
    if($ua){ mysqli_stmt_bind_param($ua,'sssssssi',$us,$um,$uc,$uco,$ut,$rf,$ld,$oid); @mysqli_stmt_execute($ua); }
  }
  /* Subscribe & Save -> create real recurring subscription records (one per sub item).
     Table is ensured in orders_db(); the reusable payment token attaches on capture. */
  foreach (($o['items']??[]) as $it) { if (!subscriptions_enabled() || empty($it['sub'])) continue;
    $sp=(int)($it['product_id']??0); $sq=(int)($it['qty']??1); $spr=(float)($it['price']??0);
    $ss=mysqli_prepare($l,"INSERT INTO m_subscriptions (user_id,email,product_id,qty,interval_days,price,status,next_ship,provider) VALUES (?,?,?,?,30,?,'active',DATE_ADD(CURDATE(),INTERVAL 30 DAY),?)");
    if($ss){ mysqli_stmt_bind_param($ss,'ssiids',$uid,$em,$sp,$sq,$spr,$src); @mysqli_stmt_execute($ss); } }

  return ['id'=>$oid,'ref'=>$ref];
}

function order_post_create($o, $order){
  if (!$order || empty($order['ref'])) return;
  /* Record the pending entitlement only after the order transaction commits. */
  @include_once __DIR__.'/commission.php';
  if (function_exists('commission_record')) {
    @commission_record([
      'ref'=>$order['ref'],
      'user_id'=>(string)($o['user_id']??''),
      'email'=>strtolower(trim((string)($o['email']??''))),
      'subtotal'=>(float)($o['subtotal']??0),
      'referrer_id'=>(string)($o['ambassador_ref']??''),
    ], false);
  }
  @include_once __DIR__.'/partners.php';
  if (function_exists('partner_attach_order')) @partner_attach_order($order['ref']);
}

/* $o: email,name,phone,address,user_id,items[{product_id,name,qty,price,sub,line}],
   subtotal,discount,shipping,total,code,is_subscription,source */
function create_order($o){
  $l = orders_db(); if (!$l) return null;
  $ref = (string)($o['ref']??order_ref());
  if (!mysqli_begin_transaction($l)) return null;
  try {
    $order = order_insert($l, $o, $ref);
    if (!$order) throw new RuntimeException('order_insert_failed');
    if (!mysqli_commit($l)) throw new RuntimeException('order_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($l);
    return null;
  }
  order_post_create($o, $order);
  return $order;
}

/* $paid=true => a real confirmed/paid order. $paid=false => a reserved (not-yet-charged)
   order, e.g. the pre-PayPal reserve path — never call it "confirmed" or a "receipt". */
/* Decrement product stock for a PAID order — exactly once (m_orders.stock_applied guard).
   Never lets qty go below 0. Call whenever an order transitions to paid. */
function inventory_apply($ref){
  $l = orders_db(); if (!$l) return false;
  $ref = trim((string)$ref); if ($ref === '') return false;
  if (!mysqli_begin_transaction($l)) return false;
  try {
    $lock = mysqli_prepare($l, "SELECT id,status,stock_applied FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE");
    if (!$lock) throw new RuntimeException('inventory_order_prepare');
    mysqli_stmt_bind_param($lock, 's', $ref);
    if (!mysqli_stmt_execute($lock)) throw new RuntimeException('inventory_order_lock');
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
    if (!$order || !in_array($order['status'], ['paid','processing','shipped','delivered'], true) || (int)$order['stock_applied'] === 1) {
      mysqli_rollback($l);
      return false;
    }
    $items = mysqli_prepare($l, "SELECT product_id,qty FROM m_order_items WHERE order_id=? ORDER BY id FOR UPDATE");
    $oid = (int)$order['id'];
    mysqli_stmt_bind_param($items, 'i', $oid);
    if (!mysqli_stmt_execute($items)) throw new RuntimeException('inventory_items_lock');
    $result = mysqli_stmt_get_result($items);
    while ($row = mysqli_fetch_assoc($result)) {
      $pid=(int)$row['product_id']; $qty=(int)$row['qty'];
      if ($pid <= 0 || $qty <= 0) throw new RuntimeException('inventory_item_invalid');
      $update = mysqli_prepare($l, "UPDATE eshop_products SET qty=GREATEST(0,CAST(qty AS SIGNED)-?) WHERE product_id=?");
      mysqli_stmt_bind_param($update, 'ii', $qty, $pid);
      if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) < 1) {
        throw new RuntimeException('inventory_product_missing');
      }
    }
    $claim = mysqli_prepare($l, "UPDATE m_orders SET stock_applied=1,row_version=row_version+1 WHERE id=? AND stock_applied=0");
    mysqli_stmt_bind_param($claim, 'i', $oid);
    if (!mysqli_stmt_execute($claim) || mysqli_stmt_affected_rows($claim) !== 1) {
      throw new RuntimeException('inventory_claim_failed');
    }
    mysqli_commit($l);
    return true;
  } catch (Throwable $error) {
    @mysqli_rollback($l);
    return false;
  }
}

/* Restore inventory inside the caller's transaction. The order row must already
   be locked when this is called from payment reconciliation. */
function inventory_restock_tx(mysqli $l, array $order): void {
  if ((int)($order['stock_applied'] ?? 0) !== 1) {
    throw new RuntimeException('restock_stock_not_applied');
  }
  if ((int)($order['stock_reversed'] ?? 0) === 1) return;

  $oid = (int)($order['id'] ?? 0);
  if ($oid <= 0) throw new RuntimeException('restock_order_invalid');
  $items = mysqli_prepare($l, 'SELECT product_id,qty FROM m_order_items WHERE order_id=? ORDER BY id FOR UPDATE');
  if (!$items) throw new RuntimeException('restock_items_prepare');
  mysqli_stmt_bind_param($items, 'i', $oid);
  if (!mysqli_stmt_execute($items)) throw new RuntimeException('restock_items_lock');
  $rows = mysqli_stmt_get_result($items);
  $itemCount = 0;
  while ($row = mysqli_fetch_assoc($rows)) {
    $productId = (int)$row['product_id'];
    $qty = (int)$row['qty'];
    if ($productId <= 0 || $qty <= 0) throw new RuntimeException('restock_item_invalid');
    $restore = mysqli_prepare($l, 'UPDATE eshop_products SET qty=CAST(qty AS SIGNED)+? WHERE product_id=?');
    if (!$restore) throw new RuntimeException('restock_product_prepare');
    mysqli_stmt_bind_param($restore, 'ii', $qty, $productId);
    if (!mysqli_stmt_execute($restore) || mysqli_stmt_affected_rows($restore) !== 1) {
      throw new RuntimeException('restock_product_missing');
    }
    $itemCount++;
  }
  if ($itemCount < 1) throw new RuntimeException('restock_items_missing');
  $mark = mysqli_prepare($l, 'UPDATE m_orders SET stock_reversed=1,row_version=row_version+1 WHERE id=? AND stock_reversed=0');
  if (!$mark) throw new RuntimeException('restock_mark_prepare');
  mysqli_stmt_bind_param($mark, 'i', $oid);
  if (!mysqli_stmt_execute($mark) || mysqli_stmt_affected_rows($mark) !== 1) {
    throw new RuntimeException('restock_mark_failed');
  }
}

/* Restore inventory exactly once after a fully refunded/reversed paid order. */
function inventory_restock($ref){
  $l = orders_db(); if (!$l) return false;
  $ref = trim((string)$ref); if ($ref === '') return false;
  if (!mysqli_begin_transaction($l)) return false;
  try {
    $lock = mysqli_prepare($l, "SELECT id,stock_applied,stock_reversed FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE");
    if (!$lock) throw new RuntimeException('restock_order_prepare');
    mysqli_stmt_bind_param($lock, 's', $ref);
    if (!mysqli_stmt_execute($lock)) throw new RuntimeException('restock_order_lock');
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
    if (!$order || (int)$order['stock_applied'] !== 1 || (int)$order['stock_reversed'] === 1) {
      mysqli_rollback($l);
      return false;
    }
    inventory_restock_tx($l, $order);
    if (!mysqli_commit($l)) throw new RuntimeException('restock_commit_failed');
    return true;
  } catch (Throwable $error) {
    @mysqli_rollback($l);
    return false;
  }
}

function queue_order_confirmation($email,$name,$ref,$items,$t,$paid=true){
  $li='';
  foreach($items as $it){ $li.='<tr><td style="padding:7px 0;border-bottom:1px solid #efe7d6;font-family:Arial;font-size:14px;color:#3a463d">'.esc($it['name']).' &times; '.(int)$it['qty'].(!empty($it['sub'])?' <span style="color:#15573e">&middot; Subscribe &amp; Save</span>':'').'</td><td align="right" style="padding:7px 0;border-bottom:1px solid #efe7d6;font-family:Arial;font-size:14px;color:#1d2a23">$'.number_format($it['line'],2).'</td></tr>'; }
  $lead = $paid
    ? 'Thanks'.($name?(', '.esc($name)):'').'! Your Upward order <b>'.esc($ref).'</b> is confirmed and paid.'
    : 'Thanks'.($name?(', '.esc($name)):'').'! Your Upward order <b>'.esc($ref).'</b> is <b>reserved</b> at this price &mdash; you have not been charged yet. We&rsquo;ll send a secure link to complete payment, then it ships.';
  $body='<p style="margin:0 0 14px">'.$lead.'</p>'
    .'<table role="presentation" width="100%" style="margin:6px 0 14px">'.$li.'</table>'
    .'<p style="margin:0 0 5px;font-size:14px">Subtotal: $'.number_format($t['subtotal'],2).'</p>'
    .(($t['savings']??0)>0?'<p style="margin:0 0 5px;font-size:14px;color:#15573e">Subscribe &amp; Save: &minus;$'.number_format($t['savings'],2).'</p>':'')
    .(($t['discount']??0)>0?'<p style="margin:0 0 5px;font-size:14px;color:#a8623f">Discount: &minus;$'.number_format($t['discount'],2).'</p>':'')
    .'<p style="margin:0 0 5px;font-size:14px">Shipping: '.($t['shipping']==0?'FREE':'$'.number_format($t['shipping'],2)).'</p>'
    .(($t['tax']??0)>0?'<p style="margin:0 0 5px;font-size:14px">Sales tax'.(!empty($t['tax_state'])?' ('.esc($t['tax_state']).')':'').': $'.number_format($t['tax'],2).'</p>':'')
    .'<p style="margin:0 0 16px;font-weight:bold;font-size:16px;color:#1d2a23">Total: $'.number_format($t['total'],2).'</p>'
    .($paid
      ? '<p style="margin:0 0 14px">We&rsquo;ll email tracking as soon as the order ships.</p>'
      : '<p style="margin:0 0 14px">No payment has been taken. We&rsquo;ll be in touch shortly with a secure way to complete your order at this reserved price.</p>');
  $subj = $paid ? ('Your Upward order '.$ref.' is confirmed') : ('We reserved your Upward order '.$ref);
  $head = $paid ? 'Order confirmed &mdash; feel the lift.' : 'Order reserved &mdash; not yet charged.';
  $cta  = $paid ? ['label'=>'View your account', 'url'=>app_url().'/m/account.php'] : ['label'=>'View your order', 'url'=>app_url().'/m/account.php'];
  $html=email_layout($head, $body, $cta);
  return mail_enqueue($email, $name, $paid?'order_confirmation':'order_reserved', $subj, $html, 'oc:'.$ref);
}
