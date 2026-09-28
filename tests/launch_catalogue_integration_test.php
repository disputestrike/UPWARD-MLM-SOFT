<?php
declare(strict_types=1);

/*
 * Runs the launch catalogue migration against a throwaway schema shaped like the
 * legacy catalogue (eshop_products as dumped from production, plus the sku column
 * added by migration 005). The CI database starts empty, so without this test the
 * conversion itself would never execute before production.
 */

putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
mysqli_report(MYSQLI_REPORT_OFF);
$db=db();if(!$db){fwrite(STDERR,"FAIL - integration database unavailable\n");exit(1);}
$failures=0;
function launch_check(string $name,bool $condition):void{global $failures;echo($condition?'PASS':'FAIL')." - {$name}\n";if(!$condition)$failures++;}
function launch_sql(mysqli $db,string $sql):void{if(!$db->query($sql))throw new RuntimeException('Fixture statement failed: '.$db->error);}

/* The two runner helpers the migration uses, as defined in bin/migrate.php. */
if(!function_exists('migration_exec')){function migration_exec(mysqli $db,string $sql):void{if(!$db->query($sql))throw new RuntimeException('Migration statement failed (MySQL errno '.$db->errno.').');}}
if(!function_exists('migration_ident')){function migration_ident(string $name):string{if(!preg_match('/^[A-Za-z0-9_]+$/',$name))throw new InvalidArgumentException('Unsafe SQL identifier.');return '`'.$name.'`';}}
if(!function_exists('migration_column_exists')){function migration_column_exists(mysqli $db,string $table,string $column):bool{$stmt=$db->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=? LIMIT 1');$stmt->bind_param('ss',$table,$column);$stmt->execute();return(bool)$stmt->get_result()->fetch_row();}}
if(!function_exists('migration_add_column')){function migration_add_column(mysqli $db,string $table,string $column,string $definition):void{if(migration_column_exists($db,$table,$column))return;migration_exec($db,'ALTER TABLE '.migration_ident($table).' ADD COLUMN '.migration_ident($column).' '.$definition);}}
if(!function_exists('migration_table_exists')){function migration_table_exists(mysqli $db,string $table):bool{$stmt=$db->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1');$stmt->bind_param('s',$table);$stmt->execute();return(bool)$stmt->get_result()->fetch_row();}}

$migration=require __DIR__.'/../database/migrations/20260925_012_launch_catalogue.php';
$main=(string)$db->query('SELECT DATABASE()')->fetch_row()[0];
$fixture=$main.'_lc_fixture';
$empty=$main.'_lc_empty';
$nosku=$main.'_lc_nosku';

try{
  foreach([$fixture,$empty,$nosku] as $schema){launch_sql($db,"DROP DATABASE IF EXISTS `{$schema}`");launch_sql($db,"CREATE DATABASE `{$schema}`");}
  launch_sql($db,"CREATE TABLE `{$fixture}`.m_catalog_publications LIKE `{$main}`.m_catalog_publications");
  launch_sql($db,"CREATE TABLE `{$nosku}`.m_catalog_publications LIKE `{$main}`.m_catalog_publications");

  /* A fresh database has no catalogue: the migration must be a quiet no-op. */
  $db->select_db($empty);
  $quiet=true;try{($migration['up'])($db);}catch(Throwable $e){$quiet=false;}
  launch_check('fresh database without eshop_products is left alone',$quiet);

  $legacyTable="CREATE TABLE eshop_products (
    product_id int NOT NULL AUTO_INCREMENT PRIMARY KEY, hsn_code varchar(255) NOT NULL, product_brand varchar(255) NOT NULL,
    product_name varchar(255) NOT NULL, size_ids varchar(255) NOT NULL, size text NOT NULL, color_ids varchar(255) NOT NULL,
    qty int NOT NULL, price double NOT NULL, discount double NOT NULL, points double NOT NULL, bv double NOT NULL DEFAULT '0',
    rp double NOT NULL, dp double NOT NULL, gp double NOT NULL DEFAULT '0', weight varchar(200) NOT NULL,
    product_gst double NOT NULL DEFAULT '0', actual_image varchar(255) NOT NULL, image varchar(225) NOT NULL,
    m_image varchar(225) NOT NULL, l_image varchar(225) NOT NULL, f_image varchar(225) NOT NULL, image_2 varchar(225) NOT NULL,
    small_image2 varchar(225) NOT NULL, image_3 varchar(225) NOT NULL, small_image3 varchar(225) NOT NULL,
    image_4 varchar(225) NOT NULL, small_image4 varchar(225) NOT NULL, product_type int NOT NULL, description longtext NOT NULL,
    date date NOT NULL, add_date_time datetime NOT NULL, last_modify timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status int NOT NULL, category varchar(1100) NOT NULL, mode text NOT NULL, sub_category varchar(1100) NOT NULL,
    wholesale_price double NOT NULL, sub_sub_category varchar(1000) NOT NULL, shipping_charge varchar(100) NOT NULL,
    tax varchar(100) NOT NULL, product_code varchar(100) NOT NULL, level1 varchar(100) NOT NULL, level2 varchar(100) NOT NULL,
    level3 varchar(100) NOT NULL, level4 varchar(100) NOT NULL, level5 varchar(100) NOT NULL, sub_product varchar(255) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3";
  $legacyInsert="INSERT INTO eshop_products (product_id,hsn_code,product_brand,product_name,size_ids,size,color_ids,qty,price,discount,points,bv,rp,dp,gp,weight,product_gst,actual_image,image,m_image,l_image,f_image,image_2,small_image2,image_3,small_image3,image_4,small_image4,product_type,description,date,add_date_time,status,category,mode,sub_category,wholesale_price,sub_sub_category,shipping_charge,tax,product_code,level1,level2,level3,level4,level5,sub_product) VALUES (?,'','Legacy',?,'3','','',?,?,0,0,?,0,?,0,'',7,'',?,'','','','','','','','','',0,'<p>Legacy copy</p>',CURDATE(),NOW(),1,'5','','0',0,'0','','','','','','','','','')";

  /* A catalogue imported after migration 005 has no sku column: the migration adds it. */
  $db->select_db($nosku);launch_sql($db,$legacyTable);
  $one=$db->prepare($legacyInsert);$id=28;$name='CellifeIQ (60 Count)';$qty=10;$price=34.5;$bv=30.0;$dp=30.0;$image='';$one->bind_param('isiddds',$id,$name,$qty,$price,$bv,$dp,$image);$one->execute();
  $added=true;try{($migration['up'])($db);}catch(Throwable $e){$added=false;}
  launch_check('a catalogue without the sku column gets it and converts',$added&&(int)$db->query("SELECT COUNT(*) FROM eshop_products WHERE sku LIKE 'UPW-%'")->fetch_row()[0]===6);

  $db->select_db($fixture);
  launch_sql($db,$legacyTable);
  launch_sql($db,'ALTER TABLE eshop_products ADD COLUMN sku VARCHAR(64) NULL');

  $legacy=[
    [3,'Max Detox and Cleanse  (60 Count)',158,35.78,15,25.19,'maxdetox.jpg'],
    [13,'Upward Master Bundle',20,149.00,60,119.00,'master.jpg'],
    [22,'PB-30 Probiotics',0,29.95,12,21.00,''],
    [28,'CellifeIQ (60 Count)',4394,59.95,30,44.95,'cellife.jpg'],
  ];
  $insert=$db->prepare($legacyInsert);
  $legacy[]=[40,'PressBalance',12,32.00,20,24.00,'press.jpg'];
  foreach($legacy as [$id,$name,$qty,$price,$bv,$dp,$image]){$insert->bind_param('isiddds',$id,$name,$qty,$price,$bv,$dp,$image);if(!$insert->execute())throw new RuntimeException('Fixture insert failed: '.$insert->error);}
  launch_sql($db,"UPDATE eshop_products SET sku='UPW-PRESSBALANCE-60' WHERE product_id=40");
  launch_sql($db,"INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at)
    VALUES (3,'published',35.78,0,15,158,REPEAT('a',64),'catalog:test',NOW()),(28,'published',59.95,0,30,4394,REPEAT('b',64),'catalog:test',NOW())");
  launch_sql($db,"INSERT INTO m_catalog_publications (product_id,publication_status,product_sha256,retired_by,retired_at) VALUES (22,'retired',REPEAT('c',64),'ops-operator-7','2026-09-01 10:00:00')");
  $before=(int)$db->query('SELECT COUNT(*) FROM eshop_products')->fetch_row()[0];

  ($migration['up'])($db);
  ($migration['up'])($db);   /* the runner may retry; a second pass must change nothing */

  $six=['CardioFlow'=>'UPW-CARDIOFLOW-60','CellifeIQ'=>'UPW-CELLIFEIQ-60','GlucoseMax'=>'UPW-GLUCOSEMAX-60','PressBalance'=>'UPW-PRESSBALANCE-60','PrimeMax'=>'UPW-PRIMEMAX-60','UroBalance'=>'UPW-UROBALANCE-60'];
  $rows=[];$q=$db->query("SELECT p.*,c.publication_status FROM eshop_products p LEFT JOIN m_catalog_publications c ON c.product_id=p.product_id WHERE p.sku LIKE 'UPW-%' ORDER BY p.product_name");
  while($row=$q->fetch_assoc())$rows[$row['product_name']]=$row;

  launch_check('exactly the six launch products exist after two runs',array_keys($rows)===array_keys($six)&&count($rows)===6);
  $priced=true;$coded=true;$drafts=true;
  foreach($six as $name=>$sku){$r=$rows[$name]??null;if(!$r){$priced=$coded=$drafts=false;continue;}
    $priced=$priced&&(float)$r['price']===30.0&&(float)$r['rp']===30.0&&(float)$r['dp']===25.0&&(float)$r['wholesale_price']===25.0&&(float)$r['points']===25.0&&(float)$r['bv']===25.0;
    $coded=$coded&&$r['sku']===$sku&&$r['product_code']===$sku&&$r['product_brand']==='Upward';
    $drafts=$drafts&&$r['publication_status']==='draft';}
  launch_check('one USD price: retail $30, member $25, 25 PV and BV',$priced);
  launch_check('each product carries its SKU as sku and product_code',$coded);
  launch_check('all six are drafts; nothing is published by the migration',$drafts&&(int)$db->query("SELECT COUNT(*) FROM m_catalog_publications WHERE publication_status='published'")->fetch_row()[0]===0);

  $cellife=$rows['CellifeIQ']??[];
  launch_check('CellifeIQ keeps its row, stock and image',(int)($cellife['product_id']??0)===28&&(int)($cellife['qty']??0)===4394&&($cellife['image']??'')==='cellife.jpg');
  $blank=true;foreach(['CardioFlow','GlucoseMax','PrimeMax','UroBalance'] as $name){$r=$rows[$name]??[];$blank=$blank&&(int)($r['qty']??-1)===0&&($r['image']??'x')===''&&($r['description']??'x')===''&&(string)($r['status']??'')==='0';}
  launch_check('new products start with no stock, image or copy, hidden',$blank);

  $retired=(int)$db->query("SELECT COUNT(*) FROM eshop_products p JOIN m_catalog_publications c ON c.product_id=p.product_id WHERE p.product_id IN (3,13,22) AND p.status=0 AND c.publication_status='retired'")->fetch_row()[0];
  launch_check('every other product is retired, including a previously published one',$retired===3);
  $stock=[];$q=$db->query('SELECT product_id,qty FROM eshop_products WHERE product_id IN (3,13,22)');while($row=$q->fetch_row())$stock[(int)$row[0]]=(int)$row[1];ksort($stock);
  launch_check('retired products keep their stock count on record',$stock===[3=>158,13=>20,22=>0]);
  launch_check('no product row is deleted',(int)$db->query('SELECT COUNT(*) FROM eshop_products')->fetch_row()[0]===$before+4);
  $press=$rows['PressBalance']??[];
  launch_check('a PressBalance already entered in admin is adopted, not duplicated or retired',(int)($press['product_id']??0)===40&&($press['image']??'')==='press.jpg'&&(int)($press['qty']??0)===12&&($press['publication_status']??'')==='draft');
  $stamp=$db->query('SELECT retired_by,retired_at FROM m_catalog_publications WHERE product_id=22')->fetch_assoc();
  launch_check('an earlier retirement keeps who retired it and when',($stamp['retired_by']??'')==='ops-operator-7'&&($stamp['retired_at']??'')==='2026-09-01 10:00:00');
  $draftClean=(int)$db->query("SELECT COUNT(*) FROM m_catalog_publications WHERE publication_status='draft' AND retired_at IS NULL AND retired_by=''")->fetch_row()[0];
  launch_check('drafts carry no retirement stamp',$draftClean===6);

  /* The storefront gate hides drafts and retired products alike. */
  catalog_publications(true);
  launch_check('storefront shows none of them until an admin publishes',!catalog_product_allowed(28)&&!catalog_product_allowed(3)&&products(" where product_id=28 ")===[]);
}catch(Throwable $e){
  launch_check('launch catalogue fixture ran: '.$e->getMessage(),false);
}finally{
  $db->select_db($main);catalog_publications(true);
  foreach([$fixture,$empty,$nosku] as $schema)$db->query("DROP DATABASE IF EXISTS `{$schema}`");
}

echo $failures===0?"\nLAUNCH CATALOGUE INTEGRATION PASS\n":"\n{$failures} LAUNCH CATALOGUE FAILURE(S)\n";
exit($failures===0?0:1);
