<?php
declare(strict_types=1);

putenv('APP_ENV=test');
require_once __DIR__.'/../m/inc/lib.php';
$db=db();if(!$db){fwrite(STDERR,"FAIL - integration database unavailable\n");exit(1);}$failures=0;
function catalog_check(string $name,bool $condition):void{global$failures;echo($condition?'PASS':'FAIL')." - {$name}\n";if(!$condition)$failures++;}
function catalog_column(mysqli $db,string $name,string $definition):void{$safe=$db->real_escape_string($name);$result=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND COLUMN_NAME='{$safe}'");if((int)$result->fetch_row()[0]===0&& !$db->query("ALTER TABLE eshop_products ADD COLUMN `{$name}` {$definition}"))throw new RuntimeException($db->error);}
$db->query("CREATE TABLE IF NOT EXISTS eshop_products (product_id BIGINT NOT NULL PRIMARY KEY,product_name VARCHAR(190) NOT NULL DEFAULT '',qty INT NOT NULL DEFAULT 0)");
foreach(['price'=>'DECIMAL(14,2) NOT NULL DEFAULT 0','points'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','bv'=>'DECIMAL(14,4) NOT NULL DEFAULT 0','image'=>"VARCHAR(190) NOT NULL DEFAULT ''",'description'=>'TEXT NULL','category'=>"VARCHAR(80) NOT NULL DEFAULT ''",'status'=>"VARCHAR(24) NOT NULL DEFAULT '0'",'sku'=>"VARCHAR(80) NOT NULL DEFAULT ''"]as$name=>$definition)catalog_column($db,$name,$definition);
$db->query("DELETE FROM m_catalog_publications WHERE product_id=900002");
$db->query("DELETE FROM eshop_products WHERE product_id=900002");
$db->query("INSERT INTO eshop_products (product_id,product_name,price,points,bv,qty,image,description,category,status,sku) VALUES (900002,'Publication Test',49.95,40,35,25,'','Test product','test','1','TEST-900002')");
$row=$db->query('SELECT * FROM eshop_products WHERE product_id=900002')->fetch_assoc();$digest=catalog_product_digest($row);
$stmt=$db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (900002,'published',49.95,40,35,25,?,'catalog:test',NOW())");$stmt->bind_param('s',$digest);$stmt->execute();catalog_publications(true);
catalog_check('published snapshot is visible to catalog and ordering',catalog_product_row_available($row));
catalog_check('published product appears in the storefront list query',count(products(' where product_id=900002 '))===1);
$added=array_values(array_filter(storefront_cards(products(' where product_id=900002 ')),function($card){return $card['entry']===null&&(int)($card['row']['product_id']??0)===900002;}));
catalog_check('a product published in admin gets its own homepage card with no code change',count($added)===1&&count(storefront_cards([]))===6);
$db->query('UPDATE eshop_products SET qty=qty-1 WHERE product_id=900002');$sold=$db->query('SELECT * FROM eshop_products WHERE product_id=900002')->fetch_assoc();
catalog_check('a sale that reduces stock keeps the published product on the site',catalog_product_row_available($sold)&&product(900002)!==null&&count(products(' where product_id=900002 '))===1);
$db->query('UPDATE eshop_products SET price=59.95 WHERE product_id=900002');$changed=$db->query('SELECT * FROM eshop_products WHERE product_id=900002')->fetch_assoc();
catalog_check('editing an approved price invalidates the published snapshot',!catalog_product_row_available($changed));
$newDigest=catalog_product_digest($changed);$stmt=$db->prepare("UPDATE m_catalog_publications SET approved_price=59.95,product_sha256=? WHERE product_id=900002");$stmt->bind_param('s',$newDigest);$stmt->execute();catalog_publications(true);
catalog_check('reviewed price and PV/BV snapshot can be republished',catalog_product_row_available($changed));
$db->query("UPDATE m_catalog_publications SET publication_status='retired' WHERE product_id=900002");catalog_publications(true);
catalog_check('retired product disappears without deleting order history',!catalog_product_allowed(900002));
echo$failures===0?"\nCATALOG PUBLICATION INTEGRATION PASS\n":"\n{$failures} CATALOG PUBLICATION FAILURE(S)\n";exit($failures===0?0:1);
