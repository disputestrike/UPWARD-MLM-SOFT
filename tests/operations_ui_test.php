<?php
declare(strict_types=1);

$failures=0;
function operations_check(string $name,bool $condition):void{global$failures;echo($condition?'PASS':'FAIL')." — {$name}\n";if(!$condition)$failures++;}

$products=(string)file_get_contents(__DIR__.'/../m/admin/products.php');
$orders=(string)file_get_contents(__DIR__.'/../m/admin/orders.php');
$orderCore=(string)file_get_contents(__DIR__.'/../m/inc/orders.php');
$warehouse=(string)file_get_contents(__DIR__.'/../m/admin/warehouse.php');
$manual=(string)file_get_contents(__DIR__.'/../m/admin/manual-payments.php');
$operators=(string)file_get_contents(__DIR__.'/../m/admin/admin-users.php');
$returns=(string)file_get_contents(__DIR__.'/../m/admin/returns.php');
$reconciliation=(string)file_get_contents(__DIR__.'/../m/admin/reconciliation.php');

operations_check('admin can add draft products',str_contains($products,'Add draft product')&&str_contains($products,'name="image_file"'));
operations_check('admin can preview, replace, or remove a product image',str_contains($products,'Current product image')&&str_contains($products,'name="remove_image"')&&str_contains($products,'Replacement image'));
operations_check('admin publishes catalog changes to website and ordering',str_contains($products,'Publish to website &amp; ordering')&&str_contains($products,"publication_status='published'"));
operations_check('admin retires products while retaining history',str_contains($products,'Historical orders stay intact')&&str_contains($products,"publication_status='retired'"));
operations_check('orders expose carrier and tracking controls',str_contains($orders,'name="carrier"')&&str_contains($orders,'name="tracking_number"'));
operations_check('orders support operational CSV export',str_contains($orders,'upward-orders-')&&str_contains($orders,"(\$_GET['export'] ?? '') === 'csv'"));
operations_check('admin uses the atomic fulfillment service',str_contains($orders,'order_fulfillment_update(')&&str_contains($orderCore,'FOR UPDATE')&&str_contains($orderCore,"fulfilment_audit_failed"));
operations_check('shipment notifications only follow a committed state change',str_contains($orders,"!empty(\$result['status_changed'])")&&str_contains($orders,"in_array(\$ns, ['shipped','out_for_delivery','delivered'], true)"));
operations_check('manual payments expose verify and second-operator apply controls',str_contains($manual,'Verify independently')&&str_contains($manual,'Apply paid order')&&str_contains($manual,'Different operator required'));
operations_check('warehouse exposes pickup and sequential shipment controls',str_contains($warehouse,'issue_pickup')&&str_contains($warehouse,'redeem_pickup')&&str_contains($warehouse,"'pick','pack','label','ship','out','deliver','return'"));
operations_check('admin users expose invitations roles and session revocation',str_contains($operators,'Invite operator')&&str_contains($operators,'Revoke sessions')&&str_contains($operators,'stockist'));
operations_check('RMA page separates return authorization from refund and inventory',str_contains($returns,'Maker-checker')&&str_contains($returns,'does not automatically refund or restock'));
operations_check('reconciliation has a runnable evidence screen',str_contains($reconciliation,'Run reconciliation now')&&str_contains($reconciliation,'Open exceptions'));

echo$failures===0?"\nOPERATIONS UI PASS\n":"\n{$failures} OPERATIONS UI FAILURE(S)\n";
exit($failures===0?0:1);
