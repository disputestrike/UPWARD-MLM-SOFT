<?php
declare(strict_types=1);

putenv('APP_ENV=test');
putenv('APP_URL=http://upward.test');
putenv('APP_SECRET=fulfillment-ci-secret-at-least-32-characters');

require_once __DIR__.'/../m/inc/orders.php';

$failures=0;
function fulfillment_check(string $name,bool $condition):void{global$failures;echo($condition?'PASS':'FAIL')." — {$name}\n";if(!$condition)$failures++;}

$db=db();
if(!$db){fwrite(STDERR,"FAIL — integration database unavailable\n");exit(1);}
$paidRef='UP-F1F2F3F4';
$reservedRef='UP-A1A2A3A4';
$escapedPaid=$db->real_escape_string($paidRef);
$escapedReserved=$db->real_escape_string($reservedRef);
$db->query("DELETE FROM m_order_state_events WHERE order_ref IN ('{$escapedPaid}','{$escapedReserved}')");
$db->query("DELETE FROM m_orders WHERE ref IN ('{$escapedPaid}','{$escapedReserved}')");

$insert=$db->prepare("INSERT INTO m_orders (ref,email,name,status,payment_status,total,currency,amount_expected,amount_captured) VALUES (?,'fulfillment@example.test','Fulfillment Test',?,'paid',49.95,'USD',49.95,49.95)");
$paid='paid';$insert->bind_param('ss',$paidRef,$paid);$insert->execute();$paidId=(int)$insert->insert_id;
$reserved='reserved';$insert->bind_param('ss',$reservedRef,$reserved);$insert->execute();$reservedId=(int)$insert->insert_id;

$processing=order_fulfillment_update($db,$paidId,'processing','','','operator-ci');
fulfillment_check('paid order moves to processing',!empty($processing['ok'])&&!empty($processing['status_changed']));
$row=$db->query("SELECT status,row_version FROM m_orders WHERE id={$paidId}")->fetch_assoc();
fulfillment_check('processing state is persisted with a version increment',$row['status']==='processing'&&(int)$row['row_version']===2);
$events=(int)$db->query("SELECT COUNT(*) FROM m_order_state_events WHERE order_ref='{$escapedPaid}'")->fetch_row()[0];
fulfillment_check('processing transition writes one audit event',$events===1);

$missingShipment=order_fulfillment_update($db,$paidId,'shipped','','','operator-ci');
fulfillment_check('shipment requires carrier and tracking',empty($missingShipment['ok']));
$row=$db->query("SELECT status,carrier,tracking_number FROM m_orders WHERE id={$paidId}")->fetch_assoc();
fulfillment_check('failed shipment leaves the order unchanged',$row['status']==='processing'&&$row['carrier']===''&&$row['tracking_number']==='');

$shipped=order_fulfillment_update($db,$paidId,'shipped','UPS','1Z999CI','operator-ci');
fulfillment_check('processing order moves to shipped with tracking',!empty($shipped['ok'])&&!empty($shipped['status_changed']));
$row=$db->query("SELECT status,carrier,tracking_number,shipped_at FROM m_orders WHERE id={$paidId}")->fetch_assoc();
fulfillment_check('shipment metadata and timestamp are stored',$row['status']==='shipped'&&$row['carrier']==='UPS'&&$row['tracking_number']==='1Z999CI'&&!empty($row['shipped_at']));
$events=(int)$db->query("SELECT COUNT(*) FROM m_order_state_events WHERE order_ref='{$escapedPaid}'")->fetch_row()[0];
fulfillment_check('shipping transition writes one additional audit event',$events===2);

$correction=order_fulfillment_update($db,$paidId,'shipped','UPS','1Z999CORRECTED','operator-ci');
fulfillment_check('tracking can be corrected without replaying the state change',!empty($correction['ok'])&&empty($correction['status_changed']));
$events=(int)$db->query("SELECT COUNT(*) FROM m_order_state_events WHERE order_ref='{$escapedPaid}'")->fetch_row()[0];
$tracking=(string)$db->query("SELECT tracking_number FROM m_orders WHERE id={$paidId}")->fetch_row()[0];
fulfillment_check('tracking correction does not duplicate the shipment event',$events===2&&$tracking==='1Z999CORRECTED');

$delivered=order_fulfillment_update($db,$paidId,'delivered','UPS','1Z999CORRECTED','operator-ci');
fulfillment_check('shipped order moves to delivered',!empty($delivered['ok']));
$backward=order_fulfillment_update($db,$paidId,'processing','UPS','1Z999CORRECTED','operator-ci');
fulfillment_check('delivered order cannot move backward',empty($backward['ok']));
$finalStatus=(string)$db->query("SELECT status FROM m_orders WHERE id={$paidId}")->fetch_row()[0];
fulfillment_check('blocked backward transition preserves delivered status',$finalStatus==='delivered');

$manualPaid=order_fulfillment_update($db,$reservedId,'paid','','','operator-ci');
fulfillment_check('fulfilment cannot manually mark a reserved order paid',empty($manualPaid['ok']));

$db->query("DELETE FROM m_order_state_events WHERE order_ref IN ('{$escapedPaid}','{$escapedReserved}')");
$db->query("DELETE FROM m_orders WHERE ref IN ('{$escapedPaid}','{$escapedReserved}')");
echo$failures===0?"\nFULFILLMENT INTEGRATION PASS\n":"\n{$failures} FULFILLMENT FAILURE(S)\n";
exit($failures===0?0:1);
