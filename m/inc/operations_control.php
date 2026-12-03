<?php
declare(strict_types=1);
require_once __DIR__.'/orders.php';
require_once __DIR__.'/payments.php';
require_once __DIR__.'/compensation.php';

function manual_payment_normalize_reference(string $value): string {
  return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($value)));
}

function manual_payment_upload_dir(): string {
  $configured = trim((string)(getenv('MANUAL_PAYMENT_UPLOAD_DIR') ?: ''));
  if ($configured !== '') return rtrim($configured, '/\\');
  $productDir = trim((string)(getenv('UPLOAD_DIR') ?: ''));
  return $productDir !== '' ? dirname($productDir).DIRECTORY_SEPARATOR.'manual-payments' : sys_get_temp_dir().DIRECTORY_SEPARATOR.'upward-manual-payments';
}

function manual_payment_store_upload(array $file): array {
  if (($file['error']??UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) return [false,'Choose a receipt or payment proof file.'];
  $size=(int)($file['size']??0);
  if($size<1||$size>8*1024*1024)return[false,'Proof files must be between 1 byte and 8 MB.'];
  $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=(string)$finfo->file((string)$file['tmp_name']);
  $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
  if(!isset($allowed[$mime]))return[false,'Use a JPEG, PNG, WebP, or PDF proof file.'];
  $hash=hash_file('sha256',(string)$file['tmp_name']);
  if(!preg_match('/^[a-f0-9]{64}$/',$hash))return[false,'Could not fingerprint the proof file.'];
  $dir=manual_payment_upload_dir();
  if(!is_dir($dir)&&!@mkdir($dir,0700,true))return[false,'Private proof storage is unavailable.'];
  @chmod($dir,0700);
  $name=bin2hex(random_bytes(20)).'.'.$allowed[$mime];$path=$dir.DIRECTORY_SEPARATOR.$name;
  if(!move_uploaded_file((string)$file['tmp_name'],$path))return[false,'Could not store the proof securely.'];
  @chmod($path,0600);
  return [true,['file'=>$name,'sha256'=>$hash,'mime'=>$mime,'size'=>$size]];
}

function manual_payment_finalize(mysqli $db, int $submissionId, string $operatorId): array {
  if($submissionId<=0||$operatorId==='')return['ok'=>false,'message'=>'Invalid payment submission or operator.'];
  if(!$db->begin_transaction())return['ok'=>false,'message'=>'Could not start payment finalization.'];
  $orderRef='';
  try{
    $submissionStmt=$db->prepare('SELECT * FROM m_manual_payment_submissions WHERE id=? LIMIT 1 FOR UPDATE');
    $submissionStmt->bind_param('i',$submissionId);$submissionStmt->execute();$submission=$submissionStmt->get_result()->fetch_assoc();
    if(!$submission||$submission['status']!=='verified')throw new RuntimeException('Only a verified submission can be applied.');
    if(hash_equals((string)$submission['verified_by'],$operatorId))throw new RuntimeException('Maker-checker blocked: the verifier cannot apply the same payment.');
    $orderRef=(string)$submission['order_ref'];
    $orderStmt=$db->prepare('SELECT * FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');$orderStmt->bind_param('s',$orderRef);$orderStmt->execute();$order=$orderStmt->get_result()->fetch_assoc();
    if(!$order||$order['status']!=='reserved'||$order['payment_status']!=='unpaid')throw new RuntimeException('Order is no longer reserved and unpaid.');
    /* A bank-transfer order is settled only through its own two-person flow (it holds stock and a payment reference). */
    $bt=$db->query("SHOW TABLES LIKE 'm_bank_transfer_orders'");
    if($bt&&$bt->num_rows>0){$btStmt=$db->prepare('SELECT 1 FROM m_bank_transfer_orders WHERE order_ref=? LIMIT 1');$btStmt->bind_param('s',$orderRef);$btStmt->execute();if($btStmt->get_result()->fetch_row())throw new RuntimeException('This is a bank-transfer order: apply it from its bank-transfer reservation instead.');}
    $expected=payment_minor_units((string)$order['total']);$received=payment_minor_units((string)$submission['amount']);
    if($expected===null||$received===null||$expected!==$received||!hash_equals((string)$order['currency'],(string)$submission['currency']))throw new RuntimeException('Verified payment does not exactly match the order total and currency.');
    $items=$db->prepare('SELECT product_id,qty FROM m_order_items WHERE order_id=? ORDER BY id');$orderId=(int)$order['id'];$items->bind_param('i',$orderId);$items->execute();$result=$items->get_result();
    $lines=[];while($item=$result->fetch_assoc()){$lines[(int)$item['product_id']]=($lines[(int)$item['product_id']]??0)+(int)$item['qty'];}
    if(function_exists('pack_expand_map'))$lines=pack_expand_map($lines);   /* a pack is its bottles in stock terms */
    foreach($lines as $productId=>$qty){
      $stock=$db->prepare('SELECT qty FROM eshop_products WHERE product_id=? LIMIT 1 FOR UPDATE');$stock->bind_param('i',$productId);$stock->execute();$product=$stock->get_result()->fetch_assoc();
      if(!$product||(int)$product['qty']<$qty)throw new RuntimeException('Insufficient inventory; payment requires manual review.');
      $decrement=$db->prepare('UPDATE eshop_products SET qty=CAST(qty AS SIGNED)-? WHERE product_id=? AND CAST(qty AS SIGNED)>=?');$decrement->bind_param('iii',$qty,$productId,$qty);$decrement->execute();
      if($decrement->affected_rows!==1)throw new RuntimeException('Inventory changed during payment finalization.');
      if(function_exists('stock_movement_log_tx'))stock_movement_log_tx($db,$productId,-$qty,'sale',$operatorId,$orderRef);
    }
    $amount=$received/100;$reference=(string)$submission['transaction_ref'];
    $update=$db->prepare("UPDATE m_orders SET status='paid',payment_provider='manual_verified',payment_status='captured',payment_reference=?,amount_expected=total,amount_captured=?,paid_at=NOW(),stock_applied=1,row_version=row_version+1 WHERE id=? AND status='reserved' AND payment_status='unpaid'");
    $update->bind_param('sdi',$reference,$amount,$orderId);$update->execute();if($update->affected_rows!==1)throw new RuntimeException('Order payment state changed during finalization.');
    $event=$db->prepare("INSERT INTO m_payment_events (provider,event_id,event_type,provider_order_id,provider_capture_id,amount,currency,payload_sha256,outcome,detail_code,processed_at) VALUES ('manual',?,'MANUAL.PAYMENT.VERIFIED',?,?,?,? ,?,'processed','bank_verified',NOW())");
    $eventId='manual:'.(string)$submission['submission_ref'];$payloadHash=hash('sha256',(string)$submission['submission_ref'].'|'.$reference.'|'.number_format($amount,2,'.',''));$blank='';$currency=(string)$submission['currency'];
    $event->bind_param('sssdss',$eventId,$orderRef,$blank,$amount,$currency,$payloadHash);$event->execute();$paymentEventId=(int)$db->insert_id;
    $state=$db->prepare("INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,actor_type,actor_id,payment_event_id) VALUES (?,'reserved','paid','verified_manual_payment','admin',?,?)");$state->bind_param('ssi',$orderRef,$operatorId,$paymentEventId);$state->execute();
    compensation_capture_order_tx($db,$orderRef);
    $applied=$db->prepare("UPDATE m_manual_payment_submissions SET status='applied',applied_by=?,applied_at=NOW(),row_version=row_version+1 WHERE id=? AND status='verified'");$applied->bind_param('si',$operatorId,$submissionId);$applied->execute();if($applied->affected_rows!==1)throw new RuntimeException('Payment submission state changed.');
    if(!$db->commit())throw new RuntimeException('Could not commit payment finalization.');
  }catch(Throwable $e){@$db->rollback();return['ok'=>false,'message'=>$e->getMessage()];}
  @include_once __DIR__.'/commission.php';if(function_exists('commission_capture'))@commission_capture($orderRef);
  return['ok'=>true,'message'=>'Payment applied. Order is paid, inventory and compensation were updated once.','order_ref'=>$orderRef];
}

/* Where an order really is in fulfilment. The Orders page can mark an order shipped or delivered too; its status then
   says more than the warehouse stage, and the later of the two counts. Without this, an order already delivered from the
   Orders page still read "unassigned" here and could be picked, packed and shipped a second time, while its return could
   not be received (go-live audit 2026-11-12). */
function fulfillment_effective_stage(string $stage, string $status): string {
  $rank=['unassigned'=>0,'assigned'=>1,'picked'=>2,'packed'=>3,'label_created'=>4,'shipped'=>5,'out_for_delivery'=>6,'delivered'=>7,'returned'=>8];
  return isset($rank[$status])&&$rank[$status]>($rank[$stage]??0)?$status:$stage;
}

function fulfillment_stage_action(mysqli $db, string $orderRef, string $action, string $operatorId, string $scope='', array $data=[]): array {
  $map=['assign'=>['unassigned','assigned'],'pick'=>['assigned','picked'],'pack'=>['picked','packed'],'label'=>['packed','label_created'],'ship'=>['label_created','shipped'],'out'=>['shipped','out_for_delivery'],'deliver'=>['shipped','delivered'],'return'=>['delivered','returned']];
  if(!isset($map[$action])||$operatorId==='')return['ok'=>false,'message'=>'Invalid fulfillment action.'];
  if(!$db->begin_transaction())return['ok'=>false,'message'=>'Could not start fulfillment action.'];
  try{
    $stmt=$db->prepare('SELECT id,ref,status,payment_status,fulfillment_location,fulfillment_stage FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE');$stmt->bind_param('s',$orderRef);$stmt->execute();$order=$stmt->get_result()->fetch_assoc();if(!$order)throw new RuntimeException('Order not found.');
    if($scope!==''&&$order['fulfillment_location']!==''&&!hash_equals((string)$order['fulfillment_location'],$scope))throw new RuntimeException('Order belongs to a different warehouse.');
    [$from,$to]=$map[$action];$current=fulfillment_effective_stage((string)$order['fulfillment_stage'],(string)$order['status']);
    if($action==='assign'&&$scope==='')throw new RuntimeException('A warehouse scope is required.');
    $returnAfterRefund=$action==='return'&&(string)$order['payment_status']==='refunded';   /* a return can arrive after its refund */
    if($action!=='assign'&&!$returnAfterRefund&&!in_array((string)$order['payment_status'],['captured','partially_refunded'],true))throw new RuntimeException('Unpaid or fully refunded orders cannot move through fulfillment.');
    /* goods refunded while still in transit can come back without a delivery scan: a refunded return may start from shipped */
    if($returnAfterRefund&&in_array($current,['shipped','out_for_delivery'],true))$from=$current;
    /* "Out for delivery" is optional: a parcel can be marked delivered from shipped or from out for delivery */
    if($action==='deliver'&&$current==='out_for_delivery')$from='out_for_delivery';
    if(!hash_equals($from,$current))throw new RuntimeException('Action is out of sequence. Current stage: '.$current.'.');
    $carrier=substr(trim((string)($data['carrier']??'')),0,60);$tracking=substr(trim((string)($data['tracking_number']??'')),0,120);$note=substr(trim((string)($data['note']??'')),0,500);
    if(in_array($action,['label','ship'],true)&&($carrier===''||$tracking===''))throw new RuntimeException('Carrier and tracking are required.');
    $location=$scope!==''?$scope:(string)$order['fulfillment_location'];
    $orderId=(int)$order['id'];
    $update=$db->prepare("UPDATE m_orders SET fulfillment_location=?,fulfillment_stage=?,carrier=CASE WHEN ?<>'' THEN ? ELSE carrier END,tracking_number=CASE WHEN ?<>'' THEN ? ELSE tracking_number END,status=CASE WHEN ?='ship' THEN 'shipped' WHEN ?='out' THEN 'out_for_delivery' WHEN ?='deliver' THEN 'delivered' WHEN ?='return' THEN 'returned' WHEN ?='pick' AND status='paid' THEN 'processing' ELSE status END,shipped_at=CASE WHEN ?='ship' THEN COALESCE(shipped_at,NOW()) ELSE shipped_at END,row_version=row_version+1 WHERE id=?");
    $update->bind_param('ssssssssssssi',$location,$to,$carrier,$carrier,$tracking,$tracking,$action,$action,$action,$action,$action,$action,$orderId);$update->execute();if($update->affected_rows!==1)throw new RuntimeException('Fulfillment state was not updated.');
    if($action==='return'){$rma=$db->prepare("SELECT id FROM m_return_authorizations WHERE order_ref=? AND status='approved' ORDER BY id DESC LIMIT 1 FOR UPDATE");$rma->bind_param('s',$orderRef);$rma->execute();$rmaRow=$rma->get_result()->fetch_assoc();if(!$rmaRow)throw new RuntimeException('An independently approved RMA is required before receiving a return.');$rmaId=(int)$rmaRow['id'];$receive=$db->prepare("UPDATE m_return_authorizations SET status='received',received_by=?,received_at=NOW() WHERE id=? AND status='approved'");$receive->bind_param('si',$operatorId,$rmaId);$receive->execute();
      /* the refund came first, so the goods were left out of stock until now: they are back on the shelf (gap 11) */
      if($returnAfterRefund){$flags=$db->prepare('SELECT id,stock_applied,stock_reversed FROM m_orders WHERE id=? LIMIT 1 FOR UPDATE');$flags->bind_param('i',$orderId);$flags->execute();$stockRow=$flags->get_result()->fetch_assoc();if($stockRow&&(int)$stockRow['stock_applied']===1)inventory_restock_tx($db,$stockRow);}}
    $actionRef='WH-'.strtoupper(bin2hex(random_bytes(8)));$audit=$db->prepare('INSERT INTO m_fulfillment_actions (action_ref,order_ref,warehouse_scope,action_type,from_stage,to_stage,carrier,tracking_number,note,actor_id) VALUES (?,?,?,?,?,?,?,?,?,?)');$audit->bind_param('ssssssssss',$actionRef,$orderRef,$location,$action,$from,$to,$carrier,$tracking,$note,$operatorId);$audit->execute();
    $db->commit();
  }catch(Throwable $e){@$db->rollback();return['ok'=>false,'message'=>$e->getMessage()];}
  $message='Fulfillment action recorded: '.$to.'.';
  /* Shipped or delivered: the customer is told by the same function the Orders page uses (m/inc/order_mail.php), from
     the order as saved, so the tracking number in the email is the one on the order. */
  if(in_array($action,['ship','out','deliver'],true)){
    $told=order_shipment_recorded($db,(string)$order['ref'],$to,$operatorId);
    if(!empty($told['emailed']))$message.=['ship'=>' Shipping email queued.','out'=>' Out-for-delivery email queued.','deliver'=>' Delivery email queued.'][$action];
  }
  return['ok'=>true,'message'=>$message];
}

function pickup_issue(mysqli $db, string $orderRef, string $operatorId, string $scope): array {
  if($orderRef===''||$operatorId===''||$scope==='')return['ok'=>false,'message'=>'Order, operator, and warehouse are required.'];
  $code=strtoupper(substr(bin2hex(random_bytes(6)),0,10));$hash=hash('sha256',$code);
  try{
    $stmt=$db->prepare("INSERT INTO m_pickup_redemptions (order_ref,warehouse_scope,token_sha256,issued_by,expires_at) SELECT ref,?, ?,?,DATE_ADD(NOW(),INTERVAL 7 DAY) FROM m_orders WHERE ref=? AND fulfillment_location=? AND fulfillment_stage='packed'");
    $stmt->bind_param('sssss',$scope,$hash,$operatorId,$orderRef,$scope);$stmt->execute();
    if($stmt->affected_rows!==1)return['ok'=>false,'message'=>'Pickup code requires a packed order in your warehouse and can only be issued once.'];
    return['ok'=>true,'message'=>'One-time pickup code: '.$code.' (shown only now; expires in 7 days).','code'=>$code];
  }catch(Throwable $e){return['ok'=>false,'message'=>'A pickup code already exists for this order.'];}
}

function pickup_redeem(mysqli $db, string $orderRef, string $code, string $operatorId, string $scope): array {
  $hash=hash('sha256',strtoupper(preg_replace('/[^A-Fa-f0-9]/','',$code)));
  if(!$db->begin_transaction())return['ok'=>false,'message'=>'Could not start pickup redemption.'];
  try{
    $stmt=$db->prepare('SELECT * FROM m_pickup_redemptions WHERE order_ref=? AND warehouse_scope=? LIMIT 1 FOR UPDATE');$stmt->bind_param('ss',$orderRef,$scope);$stmt->execute();$row=$stmt->get_result()->fetch_assoc();
    if(!$row||$row['redeemed_at']!==null||strtotime((string)$row['expires_at'])<time()||!hash_equals((string)$row['token_sha256'],$hash))throw new RuntimeException('Pickup code is invalid, expired, or already redeemed.');
    $id=(int)$row['id'];$update=$db->prepare('UPDATE m_pickup_redemptions SET redeemed_by=?,redeemed_at=NOW() WHERE id=? AND redeemed_at IS NULL');$update->bind_param('si',$operatorId,$id);$update->execute();if($update->affected_rows!==1)throw new RuntimeException('Pickup was already redeemed.');
    $stage=fulfillment_stage_action_in_transaction($db,$orderRef,'delivered',$operatorId,$scope,'pickup_redeemed');
    if(!$stage)throw new RuntimeException('Order is not ready for pickup redemption.');
    $db->commit();
  }catch(Throwable $e){@$db->rollback();return['ok'=>false,'message'=>$e->getMessage()];}
  order_shipment_recorded($db,$orderRef,'delivered',$operatorId);   /* a collected order is a delivered order: same email */
  return['ok'=>true,'message'=>'Pickup redeemed once and order marked delivered.'];
}

function fulfillment_stage_action_in_transaction(mysqli $db,string $orderRef,string $to,string $operatorId,string $scope,string $note): bool {
  $stmt=$db->prepare("SELECT id,fulfillment_stage FROM m_orders WHERE ref=? AND fulfillment_location=? LIMIT 1 FOR UPDATE");$stmt->bind_param('ss',$orderRef,$scope);$stmt->execute();$order=$stmt->get_result()->fetch_assoc();
  if(!$order||!in_array((string)$order['fulfillment_stage'],['packed','label_created'],true)||$to!=='delivered')return false;
  $from=(string)$order['fulfillment_stage'];$id=(int)$order['id'];$update=$db->prepare("UPDATE m_orders SET fulfillment_stage='delivered',status='delivered',row_version=row_version+1 WHERE id=?");$update->bind_param('i',$id);$update->execute();
  $ref='WH-'.strtoupper(bin2hex(random_bytes(8)));$action='pickup_redeem';$audit=$db->prepare('INSERT INTO m_fulfillment_actions (action_ref,order_ref,warehouse_scope,action_type,from_stage,to_stage,note,actor_id) VALUES (?,?,?,?,?,?,?,?)');$audit->bind_param('ssssssss',$ref,$orderRef,$scope,$action,$from,$to,$note,$operatorId);$audit->execute();return true;
}
