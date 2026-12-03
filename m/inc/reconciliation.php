<?php
declare(strict_types=1);
require_once __DIR__.'/lib.php';

function reconciliation_query_count(mysqli $db,string $sql): int {
  $result=$db->query($sql);if(!$result)throw new RuntimeException('Reconciliation query failed.');$row=$result->fetch_row();return(int)($row[0]??0);
}

function reconciliation_run(?mysqli $db=null,?string $businessDate=null,bool $force=false): array {
  $db=$db?:db();if(!$db)return['ok'=>false,'status'=>'failed','message'=>'Database unavailable.'];
  $date=$businessDate?:date('Y-m-d');if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))return['ok'=>false,'status'=>'failed','message'=>'Invalid business date.'];
  if(!$force){$stmt=$db->prepare("SELECT run_ref,status,exception_count,critical_count FROM m_reconciliation_runs WHERE business_date=? AND status IN ('clean','exceptions') LIMIT 1");$stmt->bind_param('s',$date);$stmt->execute();$existing=$stmt->get_result()->fetch_assoc();if($existing)return array_merge(['ok'=>true,'skipped'=>true],$existing);}
  $runRef='RC-'.strtoupper(bin2hex(random_bytes(8)));$empty='{}';
  $db->begin_transaction();try{$find=$db->prepare('SELECT run_ref FROM m_reconciliation_runs WHERE business_date=? LIMIT 1 FOR UPDATE');$find->bind_param('s',$date);$find->execute();$old=$find->get_result()->fetch_assoc();if($old){$oldRef=(string)$old['run_ref'];$delete=$db->prepare('DELETE FROM m_reconciliation_exceptions WHERE run_ref=?');$delete->bind_param('s',$oldRef);$delete->execute();$update=$db->prepare("UPDATE m_reconciliation_runs SET run_ref=?,status='running',exception_count=0,critical_count=0,summary_json=?,started_at=NOW(),completed_at=NULL WHERE business_date=?");$update->bind_param('sss',$runRef,$empty,$date);$update->execute();}else{$insert=$db->prepare("INSERT INTO m_reconciliation_runs (run_ref,business_date,status,summary_json) VALUES (?,?,'running',?)");$insert->bind_param('sss',$runRef,$date,$empty);$insert->execute();}$db->commit();}catch(Throwable $e){@$db->rollback();return['ok'=>false,'status'=>'failed','message'=>$e->getMessage()];}
  $checks=[
    ['captured_total_mismatch','critical',"SELECT COUNT(*) FROM m_orders WHERE payment_status IN ('captured','partially_refunded','refunded') AND ABS(amount_captured-amount_expected)>0.004"],
    ['captured_missing_reference','critical',"SELECT COUNT(*) FROM m_orders WHERE payment_status IN ('captured','partially_refunded','refunded') AND ((payment_provider='paypal' AND paypal_capture_id='') OR (payment_provider='manual_verified' AND payment_reference='') OR (payment_provider='paystack' AND (payment_reference='' OR provider_transaction_id IS NULL OR provider_transaction_id='')) OR (payment_provider IN ('bank_transfer','earnings') AND payment_reference=''))"],
    ['payment_manual_review_open','critical',"SELECT COUNT(*) FROM m_payment_intents WHERE status='manual_review' AND updated_at<NOW()-INTERVAL 1 HOUR"],
    ['paid_inventory_not_applied','critical',"SELECT COUNT(*) FROM m_orders WHERE payment_status='captured' AND stock_applied<>1"],
    ['refund_projection_mismatch','critical',"SELECT COUNT(*) FROM m_orders o WHERE ABS(o.amount_refunded-COALESCE((SELECT SUM(a.amount) FROM m_payment_adjustments a WHERE a.order_ref=o.ref),0))>0.004"],
    ['captured_intent_missing_order','critical',"SELECT COUNT(*) FROM m_payment_intents i LEFT JOIN m_orders o ON o.ref=i.order_ref WHERE i.status='captured' AND o.id IS NULL"],
    ['duplicate_compensation_capture','critical',"SELECT COUNT(*) FROM (SELECT order_ref FROM m_compensation_events WHERE event_type='product_sale' GROUP BY order_ref HAVING COUNT(*)>1) x"],
    ['expired_inventory_hold','warning',"SELECT COUNT(*) FROM m_inventory_reservations WHERE status='held' AND expires_at<NOW()"],
    ['shipment_missing_tracking','critical',"SELECT COUNT(*) FROM m_orders WHERE status IN ('shipped','out_for_delivery') AND (carrier='' OR tracking_number='')"],
    ['manual_payment_review_backlog','warning',"SELECT COUNT(*) FROM m_manual_payment_submissions WHERE status IN ('submitted','verified') AND submitted_at<DATE_SUB(NOW(),INTERVAL 24 HOUR)"],
    ['financial_action_stuck','critical',"SELECT COUNT(*) FROM m_financial_actions WHERE status='executing' AND requested_at<DATE_SUB(NOW(),INTERVAL 1 HOUR)"],
    ['payout_missing_provider_reference','critical',"SELECT COUNT(*) FROM m_compensation_payout_requests WHERE status='paid' AND provider_ref=''"],
  ];
  $exceptions=[];$summary=[];$critical=0;
  try{foreach($checks as [$type,$severity,$sql]){$count=reconciliation_query_count($db,$sql);$summary[$type]=$count;if($count>0){$exceptions[]=[$type,$severity,$count];if($severity==='critical')$critical+=$count;}}
    $db->begin_transaction();foreach($exceptions as [$type,$severity,$count]){$entity=(string)$count;$detail=json_encode(['count'=>$count],JSON_UNESCAPED_SLASHES);$insert=$db->prepare('INSERT INTO m_reconciliation_exceptions (run_ref,exception_type,severity,entity_ref,detail_json) VALUES (?,?,?,?,?)');$insert->bind_param('sssss',$runRef,$type,$severity,$entity,$detail);$insert->execute();}
    $exceptionCount=array_sum(array_column($exceptions,2));$status=$exceptionCount===0?'clean':'exceptions';$summaryJson=json_encode($summary,JSON_UNESCAPED_SLASHES);$done=$db->prepare('UPDATE m_reconciliation_runs SET status=?,exception_count=?,critical_count=?,summary_json=?,completed_at=NOW() WHERE run_ref=?');$done->bind_param('siiss',$status,$exceptionCount,$critical,$summaryJson,$runRef);$done->execute();$db->commit();return['ok'=>$critical===0,'status'=>$status,'run_ref'=>$runRef,'exception_count'=>$exceptionCount,'critical_count'=>$critical,'summary'=>$summary];
  }catch(Throwable $e){@$db->rollback();$fail=$db->prepare("UPDATE m_reconciliation_runs SET status='failed',completed_at=NOW() WHERE run_ref=?");$fail->bind_param('s',$runRef);@$fail->execute();return['ok'=>false,'status'=>'failed','run_ref'=>$runRef,'message'=>$e->getMessage()];}
}
