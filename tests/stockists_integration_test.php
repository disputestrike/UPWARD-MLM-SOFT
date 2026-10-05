<?php
declare(strict_types=1);

putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
$db=db();if(!$db){fwrite(STDERR,"FAIL - integration database unavailable\n");exit(1);}
$failures=0;function stockist_check(string $name,bool $ok):void{global$failures;echo($ok?'PASS':'FAIL')." - {$name}\n";if(!$ok)$failures++;}
function stockist_col(mysqli $db,string $table,string $name,string $definition):void{$t=$db->real_escape_string($table);$n=$db->real_escape_string($name);$r=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$t}' AND COLUMN_NAME='{$n}'");if((int)$r->fetch_row()[0]===0&&!$db->query("ALTER TABLE `{$table}` ADD COLUMN `{$name}` {$definition}"))throw new RuntimeException($db->error);}

$tag='TST'.substr(strtoupper(bin2hex(random_bytes(4))),0,8);$sid='STK-'.$tag;$sid2='STK-'.$tag.'B';$member='MBR-'.$tag;$pid=910000+random_int(1,999);$orderRef='UP'.substr($tag,0,8);
stockist_col($db,'eshop_products','dp','DECIMAL(14,2) NOT NULL DEFAULT 0');
$db->query("INSERT IGNORE INTO m_countries (country_code,name,currency,currency_symbol,sales_rate,commission_rate,enabled,sort_order,updated_by) VALUES ('NG','Nigeria','NGN','NGN ',1500,1000,1,20,'stockist-test')");
$db->query("DELETE FROM m_stockist_movements WHERE stockist_id IN ('{$sid}','{$sid2}')");
$db->query("DELETE FROM m_stockist_inventory WHERE stockist_id IN ('{$sid}','{$sid2}')");
$db->query("DELETE FROM m_stockist_purchase_items WHERE request_ref LIKE 'SPR-%'");
$db->query("DELETE FROM m_stockist_purchase_requests WHERE stockist_id IN ('{$sid}','{$sid2}')");
$db->query("DELETE FROM m_stockist_transfers WHERE from_stockist_id IN ('{$sid}','{$sid2}') OR to_stockist_id IN ('{$sid}','{$sid2}')");
$db->query("DELETE FROM m_stockist_counter_sale_items WHERE sale_ref IN (SELECT sale_ref FROM m_stockist_counter_sales WHERE stockist_id IN ('{$sid}','{$sid2}'))");
$db->query("DELETE FROM m_stockist_counter_sales WHERE stockist_id IN ('{$sid}','{$sid2}')");
$db->query("DELETE FROM m_stockist_handover_codes WHERE stockist_id IN ('{$sid}','{$sid2}')");
$db->query("DELETE FROM m_stockists WHERE stockist_id IN ('{$sid}','{$sid2}') OR member_id='{$member}'");
$db->query("DELETE FROM eshop_products WHERE product_id={$pid}");
$db->query("INSERT INTO eshop_products (product_id,product_name,price,dp,points,bv,qty,status,sku) VALUES ({$pid},'Stockist Test Product',30,25,25,25,20,'1','STK-TEST')");

[$ok,$res]=stockist_apply(['legacy_distributor_id'=>$member,'person_ref'=>'P-'.$tag,'display_name'=>'Test Stockist','canonical_email'=>'stockist@example.test'],['name'=>'Test Stockist','email'=>'stockist@example.test','phone'=>'0800','address'=>'1 Test','city'=>'Lagos','state'=>'Lagos','country_code'=>'NG']);
stockist_check('apply creates a pending stockist application',$ok);
$applied=(string)$res;$db->query("UPDATE m_stockists SET stockist_id='{$sid}' WHERE stockist_id='".$db->real_escape_string($applied)."'");
[$ok,$msg]=stockist_decide($sid,'approve','admin-test');stockist_check('admin approval activates stockist',$ok&&stockist_for_member($member)['stockist_id']===$sid);
$db->query("INSERT INTO m_stockists (stockist_id,member_id,person_ref,name,email,city,country_code,status) VALUES ('{$sid2}','{$member}B','P-{$tag}B','Second Stockist','s2@example.test','Abuja','NG','active')");
$opts=stockist_pickup_options('NG');stockist_check('pickup options include active stockists by country',count(array_filter($opts,fn($o)=>$o['stockist_id']===$sid))===1);

[$ok,$request]=stockist_purchase_create($sid,[$pid=>2],'bank_transfer','test proof');$req=(string)$request;
$row=$db->query("SELECT * FROM m_stockist_purchase_requests WHERE request_ref='".$db->real_escape_string($req)."'")->fetch_assoc();
stockist_check('purchase request uses member price in local currency',$ok&&(float)$row['total_usd']===50.0&&(float)$row['total_local']===75000.0&&$row['currency']==='NGN');
stockist_purchase_decide($req,'approve','admin-test');[$ok,$msg]=stockist_purchase_fulfil($req,'fulfil-test');
$prod=$db->query("SELECT qty FROM eshop_products WHERE product_id={$pid}")->fetch_assoc();$inv=$db->query("SELECT qty FROM m_stockist_inventory WHERE stockist_id='{$sid}' AND product_id={$pid}")->fetch_assoc();
stockist_check('fulfil moves company stock to stockist atomically',$ok&&(int)$prod['qty']===18&&(int)$inv['qty']===2);
[$ok,$short]=stockist_purchase_create($sid,[$pid=>999],'bank_transfer','short');$shortRef=(string)$short;stockist_purchase_decide($shortRef,'approve','admin-test');[$ok,$msg]=stockist_purchase_fulfil($shortRef,'fulfil-test');
stockist_check('fulfil refuses when company stock is short',!$ok&&str_contains($msg,'short'));

$db->begin_transaction();stockist_movement($db,$sid,$pid,5,'adjust','test','seed');$db->commit();
$stmt=$db->prepare("INSERT INTO m_orders (ref,email,name,phone,address,subtotal,total,currency,amount_expected,amount_captured,payment_provider,payment_status,paid_at,status,fulfillment_location,fulfillment_stage) VALUES (?,?,?,?,?,30,30,'NGN',45000,45000,'manual','captured',NOW(),'paid',?,'packed')");
$email='buyer@example.test';$name='Buyer';$phone='0801';$addr='Lagos';$loc='stockist:'.$sid;$stmt->bind_param('ssssss',$orderRef,$email,$name,$phone,$addr,$loc);$stmt->execute();$oid=(int)$db->insert_id;
$stmt=$db->prepare('INSERT INTO m_order_items (order_id,product_id,name,qty,price) VALUES (?,?,?,?,25)');$pname='Stockist Test Product';$qty=2;$stmt->bind_param('iisi',$oid,$pid,$pname,$qty);$stmt->execute();
[$ok,$msg]=stockist_handover_issue($orderRef,$sid,'test');stockist_check('handover code can be issued for paid stockist-routed order',$ok);
[$ok,$msg]=stockist_handover_confirm($orderRef,$sid,'000000','test');$attempts=$db->query("SELECT attempts FROM m_stockist_handover_codes WHERE order_ref='{$orderRef}'")->fetch_assoc();
stockist_check('wrong handover code is refused and attempts counted',!$ok&&(int)$attempts['attempts']===1);
$db->query("UPDATE m_stockist_handover_codes SET expires_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE order_ref='{$orderRef}'");
[$ok,$msg]=stockist_handover_confirm($orderRef,$sid,'123456','test');stockist_check('expired handover code is refused',!$ok&&str_contains($msg,'expired'));
$hash=password_hash('123456',PASSWORD_DEFAULT);$stmt=$db->prepare("UPDATE m_stockist_handover_codes SET code_hash=?,expires_at=DATE_ADD(NOW(),INTERVAL 1 HOUR),attempts=0,used_at=NULL WHERE order_ref=?");$stmt->bind_param('ss',$hash,$orderRef);$stmt->execute();
[$ok,$msg]=stockist_handover_confirm($orderRef,$sid,'123456','test');$after=$db->query("SELECT fulfillment_stockist_id FROM m_orders WHERE ref='{$orderRef}'")->fetch_assoc();$inv=$db->query("SELECT qty FROM m_stockist_inventory WHERE stockist_id='{$sid}' AND product_id={$pid}")->fetch_assoc();
stockist_check('right handover code decrements stock and marks fulfillment stockist',$ok&&$after['fulfillment_stockist_id']===$sid&&(int)$inv['qty']===5);

[$ok,$sale]=stockist_counter_sale($sid,['name'=>'Walk In','phone'=>'0802','email'=>'walk@example.test','member_id'=>null],[$pid=>1],'test');
stockist_check('counter sale records and decrements stock',$ok&&(int)$db->query("SELECT qty FROM m_stockist_inventory WHERE stockist_id='{$sid}' AND product_id={$pid}")->fetch_assoc()['qty']===4);
[$ok,$tr]=stockist_transfer_request($sid,$sid2,$pid,2,'test');[$ok2,$msg]=stockist_transfer_decide((string)$tr,'approve','admin-test');
$from=(int)$db->query("SELECT qty FROM m_stockist_inventory WHERE stockist_id='{$sid}' AND product_id={$pid}")->fetch_assoc()['qty'];$to=(int)$db->query("SELECT qty FROM m_stockist_inventory WHERE stockist_id='{$sid2}' AND product_id={$pid}")->fetch_assoc()['qty'];
stockist_check('transfer approve moves stock atomically',$ok&&$ok2&&$from===2&&$to===2);
[$ok,$tr]=stockist_transfer_request($sid,$sid2,$pid,99,'test');[$ok2,$msg]=stockist_transfer_decide((string)$tr,'approve','admin-test');stockist_check('transfer cannot move stock below zero',!$ok2&&str_contains($msg,'short'));
[$ok,$dmg]=stockist_damage_writeoff($sid,$pid,1,'broken seal','admin-test');stockist_check('damage write-off requires reason and decrements stock',$ok&&(int)$db->query("SELECT qty FROM m_stockist_inventory WHERE stockist_id='{$sid}' AND product_id={$pid}")->fetch_assoc()['qty']===1);
try{$db->begin_transaction();stockist_movement($db,$sid,$pid,-99,'adjust','test','negative');$db->commit();$never=false;}catch(Throwable$e){$db->rollback();$never=str_contains($e->getMessage(),'short');}
stockist_check('stockist inventory never goes negative',$never);
echo$failures===0?"\nSTOCKISTS INTEGRATION PASS\n":"\n{$failures} STOCKISTS INTEGRATION FAILURE(S)\n";exit($failures===0?0:1);
