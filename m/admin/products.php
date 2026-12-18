<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
admin_guard();

/* Products: retail price and member price (US dollars), PV/BV, packs and their PV, product
   type, up to four photos, stock. Saving makes a draft; publishing puts the reviewed snapshot
   (including member price and pack PV) on the website and into ordering. Stock changes need a
   reason and are written to the stock movement log when REPORTS-STOCK provides it. */

$db=db();$id=(int)($_GET['id']??0);$new=isset($_GET['new']);$message='';$error='';

function product_required_columns(mysqli $db):array{$columns=[];$q=$db->query("SELECT COLUMN_NAME,DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND IS_NULLABLE='NO' AND COLUMN_DEFAULT IS NULL AND EXTRA NOT LIKE '%auto_increment%'");if($q)while($row=$q->fetch_assoc())$columns[$row['COLUMN_NAME']]=strtolower($row['DATA_TYPE']);return $columns;}
function product_blank_value(string $type):string{if(in_array($type,['int','bigint','tinyint','smallint','double','decimal','float'],true))return'0';if($type==='date')return date('Y-m-d');if(in_array($type,['datetime','timestamp'],true))return date('Y-m-d H:i:s');return'';}
/* The catalogue's columns: member price, pack and photo columns exist only where the catalogue has them. */
function product_admin_columns(mysqli $db):array{static $columns=null;if($columns!==null)return $columns;$columns=[];$q=$db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products'");if($q)while($row=$q->fetch_row())$columns[(string)$row[0]]=true;return $columns;}
function product_has(mysqli $db,string $column):bool{return isset(product_admin_columns($db)[$column]);}
function product_photo_slots():array{return[1=>['image','image_file','remove_image'],2=>['image_2','image_file_2','remove_image_2'],3=>['image_3','image_file_3','remove_image_3'],4=>['image_4','image_file_4','remove_image_4']];}
function product_types():array{return[0=>'Repurchase product',1=>'Activation pack',2=>'Upgrade pack',3=>'Retail bundle (a dated offer for shoppers)'];}
/* A retail bundle's offer, as typed: percent off each bottle's retail price, start and end (date and time) and the zone
   they are read in. Saved to the setting bundle.<id> (bundle_offer() in m/inc/packs.php). */
function product_bundle_input():array{
  $at=static function(string $date,string $time):string{$date=trim($date);$time=trim($time);if($date==='')return'';if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))return'!';if($time!==''&&!preg_match('/^\d{2}:\d{2}$/',$time))return'!';return $date.' '.($time!==''?$time:'00:00').':00';};
  $zone=trim((string)($_POST['bundle_zone']??''))?:'America/Chicago';
  return['percent'=>(int)($_POST['bundle_percent']??0),'starts_at'=>$at((string)($_POST['bundle_start_date']??''),(string)($_POST['bundle_start_time']??'')),'ends_at'=>$at((string)($_POST['bundle_end_date']??''),(string)($_POST['bundle_end_time']??'')),'zone'=>$zone];
}
/* Where an enrollment pack is sold and whether it is a first pack only, as typed. Saved to the setting pack.<id>
   (pack_rule() in m/inc/plan_shop.php). */
function product_pack_rule_input():array{
  $where=(string)($_POST['pack_where']??'all');
  return['where'=>isset(pack_rule_places()[$where])?$where:'all','first_only'=>(string)($_POST['pack_first_only']??'')==='1'];
}
function product_pack_rule_save(mysqli $db,int $productId,array $input,string $operator):void{
  if($input['is_pack']===1&&$input['product_type']!==3&&isset($_POST['pack_where']))setting_save($db,'pack.'.$productId,product_pack_rule_input(),$operator,'Pack rule saved: '.$input['name']);
}
function product_pack_rule_fields(array $p):string{
  $rule=pack_rule(['product_id'=>(int)($p['product_id']??0)]);if(isset($_POST['pack_where']))$rule=product_pack_rule_input();$html='<label class="field"><span>Countries</span><select name="pack_where">';
  foreach(pack_rule_places()as$place=>$label)$html.='<option value="'.esc($place).'"'.($rule['where']===$place?' selected':'').'>'.esc($label).'</option>';
  return $html.'</select></label><label style="display:flex;gap:.6rem;align-items:center"><input type="checkbox" name="pack_first_only" value="1" style="width:auto"'.($rule['first_only']?' checked':'').'> <span style="margin:0">First pack only: a Brand Partner can buy one, once, as the pack they join with. Not ticked, they can buy it again at any time (where the program runs; elsewhere it is one pack per person).</span></label>';
}
function product_bundle_validate(array $offer):string{
  if($offer['percent']<1||$offer['percent']>60)return'A bundle needs its percent off each bottle (1 to 60).';
  if($offer['starts_at']==='!'||$offer['ends_at']==='!')return'Bundle dates are a date and an optional time (hours:minutes).';
  if($offer['ends_at']==='')return'A bundle needs the date its price ends.';
  if(!in_array($offer['zone'],DateTimeZone::listIdentifiers(),true))return'Choose the time zone the bundle dates are read in.';
  if($offer['starts_at']!==''&&$offer['starts_at']>=$offer['ends_at'])return'A bundle must end after it starts.';
  return'';
}
function product_upload_image(string $field='image_file'):?string{if(empty($_FILES[$field])||($_FILES[$field]['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)return null;$file=$_FILES[$field];if((int)$file['size']<=0||(int)$file['size']>6*1024*1024)return null;$finfo=finfo_open(FILEINFO_MIME_TYPE);$mime=$finfo?finfo_file($finfo,$file['tmp_name']):'';if($finfo)finfo_close($finfo);$extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];$extension=$extensions[$mime]??null;if(!$extension)return null;$directory=rtrim((string)(getenv('UPLOAD_DIR')?:''),'/\\');if($directory===''&&!app_is_production())$directory=sys_get_temp_dir().'/upward-product-images';if(!is_dir($directory))@mkdir($directory,0775,true);if(!is_dir($directory)||!is_writable($directory))return null;$name='upw_'.bin2hex(random_bytes(8)).'.'.$extension;return @move_uploaded_file($file['tmp_name'],$directory.'/'.$name)?$name:null;}
function product_admin_find(mysqli $db,int $id):?array{$stmt=$db->prepare('SELECT * FROM eshop_products WHERE product_id=? LIMIT 1');$stmt->bind_param('i',$id);$stmt->execute();return $stmt->get_result()->fetch_assoc()?:null;}
function product_release_evidence_ready():bool{if(!app_is_production())return true;foreach(['PRODUCT_APPROVAL_REF','CLAIMS_APPROVAL_REF','PRICING_APPROVAL_REF','FULFILLMENT_APPROVAL_REF']as$key)if(ops_ref($key)==='')return false;return true;}
function product_input():array{
  $type=(int)($_POST['product_type']??0);
  return['name'=>trim((string)($_POST['product_name']??'')),'price'=>(float)($_POST['price']??0),'dp'=>(float)($_POST['dp']??0),'points'=>max(0,(float)($_POST['points']??0)),'bv'=>max(0,(float)($_POST['bv']??0)),
    'stock'=>max(0,(int)($_POST['qty']??0)),'stock_reason'=>substr(trim((string)($_POST['stock_reason']??'')),0,190),'sku'=>substr(trim((string)($_POST['sku']??'')),0,80),'category'=>substr(trim((string)($_POST['category']??'')),0,80),
    'description'=>substr(trim((string)($_POST['description']??'')),0,10000),'is_pack'=>(string)($_POST['is_pack']??'')==='1'?1:0,'pack_pv'=>max(0,(float)($_POST['pack_pv']??0)),'product_type'=>array_key_exists($type,product_types())?$type:-1,'pack_items'=>array_map('intval',(array)($_POST['pack_qty']??[]))];
}
function product_validate(array $input):string{
  if($input['name']==='')return'Product name is required.';
  if($input['price']<=0)return'Retail price must be greater than zero.';
  if($input['dp']<=0)return'Member price must be greater than zero.';
  if($input['dp']>$input['price'])return'Member price cannot be higher than the retail price.';
  if($input['bv']<=0)return'BV must be greater than zero.';
  if($input['product_type']<0)return'Choose a product type.';
  if($input['is_pack']===1&&$input['product_type']!==3&&$input['pack_pv']<=0)return'A pack needs its pack PV (for example 50, 100 or 150).';
  if($input['is_pack']===1&&$input['product_type']===0)return'A pack is an activation or upgrade pack, or a retail bundle: choose that product type.';
  if($input['is_pack']===0&&$input['product_type']!==0)return'Packs and retail bundles must be ticked as a pack and given their bottles.';
  if($input['product_type']===3&&($problem=product_bundle_validate(product_bundle_input())))return$problem;
  return'';
}
/* Set a product's stock to $target inside the caller's transaction. The change is written to
   the stock movement log (stock_movement_record) when that module is installed; if it does not
   move the stock itself, the stock is set here. Anything else rolls the change back. */
function product_stock_set(mysqli $db,int $productId,int $target,string $reason,string $operator,string $ref):int{
  $lock=$db->prepare('SELECT CAST(qty AS SIGNED) qty FROM eshop_products WHERE product_id=? LIMIT 1 FOR UPDATE');
  $lock->bind_param('i',$productId);
  if(!$lock->execute())throw new RuntimeException('Stock could not be locked.');
  $row=$lock->get_result()->fetch_assoc();
  if(!$row)throw new RuntimeException('Product not found.');
  $old=(int)$row['qty'];$delta=$target-$old;
  if($delta===0)return 0;
  if(trim($reason)==='')throw new RuntimeException('Give a reason for the stock change.');
  if(function_exists('stock_movement_record')){
    stock_movement_record($db,$productId,$delta,$reason,$operator,$ref);
    $check=$db->prepare('SELECT CAST(qty AS SIGNED) qty FROM eshop_products WHERE product_id=? LIMIT 1');
    $check->bind_param('i',$productId);$check->execute();$after=(int)($check->get_result()->fetch_assoc()['qty']??$old);
    if($after===$target)return $delta;
    if($after!==$old)throw new RuntimeException('The stock log moved the stock by an unexpected amount. Nothing was changed.');
  }
  $update=$db->prepare('UPDATE eshop_products SET qty=? WHERE product_id=?');
  $update->bind_param('ii',$target,$productId);
  if(!$update->execute())throw new RuntimeException('Stock could not be saved.');
  return $delta;
}
/* The numbers a price change is about: retail and member price, PV, BV and pack PV. */
function product_price_fields(array $row):array{return['price'=>round((float)($row['price']??0),2),'member_price'=>round((float)($row['dp']??0),2),'pv'=>round((float)($row['points']??0),4),'bv'=>round((float)($row['bv']??0),4),'pack_pv'=>round((float)($row['pack_pv']??0),4)];}
/* Write a change to those numbers to the audit trail (who, when, old and new), inside the caller's transaction: a price
   that cannot be recorded is not saved (go-live audit 2026-11-12, #44). $old is null for a new product. */
function product_price_audit(mysqli $db,int $productId,?array $old,array $new,string $operator,string $what):void{
  $before=$old===null?null:product_price_fields($old);$after=product_price_fields($new);
  if($before!==null){foreach($after as$field=>$value)if(abs($value-$before[$field])<0.00005){unset($after[$field],$before[$field]);}if(!$after)return;}
  if(!settings_audit_record($db,'product.'.$productId.'.price',$before,$after,$operator,$what))throw new RuntimeException('The change could not be recorded, so nothing was saved.');
}
/* Save the photo slots: an upload replaces a slot, the remove box clears it. */
function product_photo_changes(mysqli $db):array{
  $changes=[];
  foreach(product_photo_slots() as [$column,$field,$remove]){
    if(!product_has($db,$column))continue;
    $uploaded=product_upload_image($field);
    if($uploaded)$changes[$column]=$uploaded;
    elseif((string)($_POST[$remove]??'')==='1')$changes[$column]='';
  }
  return $changes;
}

if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_ok($_POST['csrf']??''))$error='Your session expired. Please retry.';
 elseif(!$db)$error='The database is unavailable.';
 else{$action=(string)($_POST['act']??'save');$productId=(int)($_POST['product_id']??0);$operator=admin_operator_id()?:'legacy-admin';
  try{
   if($action==='add'){
    $input=product_input();if($problem=product_validate($input))throw new RuntimeException($problem);
    $values=[];foreach(product_required_columns($db)as$column=>$type)$values[$column]=product_blank_value($type);
    $values=array_merge($values,['product_name'=>$input['name'],'product_brand'=>'Upward','price'=>(string)$input['price'],'points'=>(string)$input['points'],'bv'=>(string)$input['bv'],'rp'=>(string)$input['price'],'dp'=>(string)$input['dp'],'wholesale_price'=>(string)$input['dp'],'discount'=>'0','qty'=>'0','product_type'=>(string)$input['product_type'],'status'=>'0','category'=>$input['category'],'description'=>$input['description'],'image'=>'','date'=>date('Y-m-d'),'add_date_time'=>date('Y-m-d H:i:s'),'sku'=>$input['sku']?:'UPW-'.strtoupper(substr(hash('sha256',$input['name']),0,8)),'is_pack'=>(string)$input['is_pack'],'pack_pv'=>(string)(($input['is_pack']&&$input['product_type']!==3)?$input['pack_pv']:0)]);
    if(!product_has($db,'is_pack')&&$input['is_pack'])throw new RuntimeException('This catalog has no pack columns yet. Run the database migrations, then add the pack.');
    foreach(product_photo_changes($db)as$column=>$photo)$values[$column]=$photo;
    $values=array_filter($values,static function($column)use($db){return product_has($db,(string)$column);},ARRAY_FILTER_USE_KEY);
    if(!$db->begin_transaction())throw new RuntimeException('Could not start adding the product.');
    try{
      $columns=array_keys($values);$stmt=$db->prepare("INSERT INTO eshop_products (`".implode('`,`',$columns)."`) VALUES (".implode(',',array_fill(0,count($columns),'?')).")");
      if(!$stmt)throw new RuntimeException('Product could not be added.');
      $types=str_repeat('s',count($columns));$params=array_values($values);$stmt->bind_param($types,...$params);if(!$stmt->execute())throw new RuntimeException('Product could not be added.');
      $newId=(int)$stmt->insert_id;
      if($input['is_pack']&&function_exists('pack_items_save'))pack_items_save($db,$newId,$input['pack_items']);
      if($input['product_type']===3)setting_save($db,'bundle.'.$newId,product_bundle_input(),$operator,'Bundle offer saved: '.$input['name']);
      product_pack_rule_save($db,$newId,$input,$operator);
      /* on record as a draft from the start, so the job that puts the launch packs on sale (packs_publish_once()) never takes it: only Publish does */
      $draft=$db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256) SELECT product_id,'draft',price,points,bv,0,SHA2(CONCAT('draft|',product_id),256) FROM eshop_products WHERE product_id=?");
      if(!$draft)throw new RuntimeException('Product could not be added.');
      $draft->bind_param('i',$newId);if(!$draft->execute())throw new RuntimeException('Product could not be added.');
      if($input['stock']>0)product_stock_set($db,$newId,$input['stock'],$input['stock_reason']!==''?$input['stock_reason']:'Opening stock',$operator,'product:'.$newId);
      product_price_audit($db,$newId,null,$values,$operator,'Product added as a draft: '.$input['name']);
      if(!$db->commit())throw new RuntimeException('Product could not be added.');
    }catch(Throwable $failure){@$db->rollback();throw$failure;}
    header('Location: /m/admin/products.php?id='.$newId.'&added=1');exit;
   }
   if($action==='save'){
     if($productId<=0)throw new RuntimeException('Product not found.');$input=product_input();if($problem=product_validate($input))throw new RuntimeException($problem);
     if(!product_has($db,'is_pack')&&$input['is_pack'])throw new RuntimeException('This catalog has no pack columns yet. Run the database migrations, then mark the pack.');
     $fields=['product_name'=>[$input['name'],'s'],'price'=>[$input['price'],'d'],'points'=>[$input['points'],'d'],'bv'=>[$input['bv'],'d'],'sku'=>[$input['sku'],'s'],'description'=>[$input['description'],'s'],'category'=>[$input['category'],'s'],
       'rp'=>[$input['price'],'d'],'dp'=>[$input['dp'],'d'],'wholesale_price'=>[$input['dp'],'d'],'is_pack'=>[$input['is_pack'],'i'],'pack_pv'=>[($input['is_pack']&&$input['product_type']!==3)?$input['pack_pv']:0.0,'d'],'product_type'=>[$input['product_type'],'i']];
     foreach(product_photo_changes($db)as$column=>$photo)$fields[$column]=[$photo,'s'];
     $fields=array_filter($fields,static function($column)use($db){return product_has($db,(string)$column);},ARRAY_FILTER_USE_KEY);
     if(!$db->begin_transaction())throw new RuntimeException('Could not start product update.');
     try{
       $before=product_admin_find($db,$productId);if(!$before)throw new RuntimeException('Product not found.');
       $sql='UPDATE eshop_products SET '.implode(',',array_map(static function($column){return '`'.$column.'`=?';},array_keys($fields))).' WHERE product_id=?';
       $stmt=$db->prepare($sql);if(!$stmt)throw new RuntimeException('Product could not be saved.');
       $types=implode('',array_column($fields,1)).'i';$params=array_column($fields,0);$params[]=$productId;$stmt->bind_param($types,...$params);
       if(!$stmt->execute())throw new RuntimeException('Product could not be saved.');
       if(function_exists('pack_items_save'))pack_items_save($db,$productId,$input['is_pack']?$input['pack_items']:[]);
       if($input['product_type']===3)setting_save($db,'bundle.'.$productId,product_bundle_input(),$operator,'Bundle offer saved: '.$input['name']);   /* takes effect once the bundle is published */
       /* the number typed is the on-hand count; what is held for unpaid orders is taken off it, never counted twice */
       $moved=product_stock_set($db,$productId,stock_available_for_on_hand($db,$productId,(int)$input['stock']),$input['stock_reason'],$operator,'product:'.$productId);
       $saved=product_admin_find($db,$productId);if(!$saved)throw new RuntimeException('Product not found.');
       product_price_audit($db,$productId,$before,$saved,$operator,'Saved as a draft: '.(string)$saved['product_name']);
       $digest=catalog_product_digest($saved);$price=(float)$saved['price'];$points=(float)$saved['points'];$bv=(float)$saved['bv'];$stock=(int)$saved['qty'];
       $draft=$db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,retired_by,retired_at) VALUES (?,'draft',?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE publication_status='draft',approved_price=VALUES(approved_price),approved_points=VALUES(approved_points),approved_bv=VALUES(approved_bv),approved_stock=VALUES(approved_stock),product_sha256=VALUES(product_sha256),retired_by=VALUES(retired_by),retired_at=NOW()");
       $draft->bind_param('idddiss',$productId,$price,$points,$bv,$stock,$digest,$operator);if(!$draft->execute())throw new RuntimeException('Draft publication could not be saved.');
       if(!$db->commit())throw new RuntimeException('Product update could not be committed.');
       catalog_publications(true);$message='Saved as draft'.($moved!==0?' (stock '.($moved>0?'+':'').$moved.')':'').'. Review and publish to update the website and ordering engine.';$id=$productId;
     }catch(Throwable $failure){@$db->rollback();throw$failure;}
   }elseif($action==='publish'){
    $row=product_admin_find($db,$productId);if(!$row)throw new RuntimeException('Product not found.');if(!product_release_evidence_ready())throw new RuntimeException('Production publication requires product, claims, pricing, and fulfillment approval references.');$packWithItems=product_is_pack($row)&&function_exists('pack_items')&&pack_items($productId,true);   /* a pack with contents sells from its bottles' stock, never a count typed on the pack */
    if((float)$row['price']<=0||(float)$row['bv']<=0||(!$packWithItems&&(int)$row['qty']<=0))throw new RuntimeException('Publishing requires positive price, BV, and stock.');
    if($packWithItems&&function_exists('pack_stock')&&pack_stock($row)<=0)throw new RuntimeException('Every bottle in this pack needs stock before it is published.');
    if(product_is_bundle($row)&&($problem=product_bundle_validate((array)setting('bundle.'.$productId,[])+['percent'=>0,'starts_at'=>'','ends_at'=>'','zone'=>'America/Chicago'])))throw new RuntimeException($problem.' Save it on the bundle first.');
    if(array_key_exists('dp',$row)&&(float)$row['dp']<=0)throw new RuntimeException('Publishing requires a member price.');
    if(($problem=plan_points_problem($row))!=='')throw new RuntimeException($problem);
    if(product_is_enrollment_pack($row)&&product_pack_pv($row)<=0)throw new RuntimeException('Publishing a pack requires its pack PV.');
    if(product_is_pack($row)&&function_exists('pack_items')&&!pack_items($productId,true))throw new RuntimeException('A pack needs its contents (which bottles, how many) before it is published.');
    $previous=catalog_publication($productId);$wasPublished=($previous&&(string)$previous['publication_status']==='published')?['price'=>round((float)$previous['approved_price'],2),'pv'=>round((float)$previous['approved_points'],4),'bv'=>round((float)$previous['approved_bv'],4)]:null;
    $row['status']='1';$digest=catalog_product_digest($row);$operator=admin_operator_id()?:'legacy-admin';$price=(float)$row['price'];$points=(float)$row['points'];$bv=(float)$row['bv'];$stock=(int)$row['qty'];if(!$db->begin_transaction())throw new RuntimeException('Could not start publication.');try{$active=$db->prepare("UPDATE eshop_products SET status='1' WHERE product_id=?");$active->bind_param('i',$productId);if(!$active->execute())throw new RuntimeException('Activation failed.');$pub=$db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,approved_price,approved_points,approved_bv,approved_stock,product_sha256,published_by,published_at) VALUES (?,'published',?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE publication_status='published',approved_price=VALUES(approved_price),approved_points=VALUES(approved_points),approved_bv=VALUES(approved_bv),approved_stock=VALUES(approved_stock),product_sha256=VALUES(product_sha256),published_by=VALUES(published_by),published_at=NOW(),retired_by='',retired_at=NULL");$pub->bind_param('idddiss',$productId,$price,$points,$bv,$stock,$digest,$operator);if(!$pub->execute())throw new RuntimeException('Publication failed.');if(!settings_audit_record($db,'product.'.$productId.'.published',$wasPublished,product_price_fields($row),$operator,'Published to the website: '.(string)$row['product_name']))throw new RuntimeException('The publication could not be recorded, so nothing was published.');$db->commit();catalog_publications(true);header('Location: /m/admin/products.php?id='.$productId.'&published=1');exit;}catch(Throwable $failure){$db->rollback();throw$failure;}
   }elseif($action==='pack_rule'){
    /* where a pack is sold and whether it is a first pack only (pack_rule() in m/inc/plan_shop.php): its own form, so the
       pack stays on sale; applies at once, logged */
    $row=product_admin_find($db,$productId);if(!$row)throw new RuntimeException('Product not found.');
    if(!product_is_enrollment_pack($row))throw new RuntimeException('Only an activation or upgrade pack has this rule.');
    $rule=product_pack_rule_input();$was=pack_rule($row);
    if((string)(catalog_publication($productId)['publication_status']??'')==='published'&&($problem=plan_points_problem($row,$rule['where']))!=='')throw new RuntimeException($problem);   /* it would be on sale there at once */
    if($rule!==$was)setting_save($db,'pack.'.$productId,$rule,$operator,'Pack rule: '.pack_rule_places()[$rule['where']].($rule['first_only']?', first pack only':', can be bought again'));   /* throws when it cannot be saved */
    $message=$rule===$was?'Nothing changed.':'Saved. It applies now.';$id=$productId;
   }elseif($action==='country_prices'){
    /* a country's own price (pricing_country_price_save() in m/inc/pricing.php): finance or admin, applies at once, logged */
    if(!(admin_role_allows(['finance','admin'])||!admin_operator_auth_requested()))throw new RuntimeException('Changing a price needs the finance or admin role.');
    $row=product_admin_find($db,$productId);if(!$row)throw new RuntimeException('Product not found.');
    $default=(string)country_default()['country_code'];$posted=is_array($_POST['cp']??null)?$_POST['cp']:[];$said=[];
    $parse=static function($v):?float{$v=trim(str_replace([',',' '],'',(string)$v));if($v==='')return null;if(!is_numeric($v))throw new RuntimeException('Prices are numbers, for example 45000.');return(float)$v;};
    if(!$db->begin_transaction())throw new RuntimeException('Could not start saving the prices.');
    try{
      foreach(countries_all(true)as$code=>$c){$code=(string)$c['country_code'];if($code===$default||!isset($posted[$code])||!is_array($posted[$code]))continue;
        [$ok,$msg]=pricing_country_price_save($db,$row,$c,$parse($posted[$code]['retail']??''),$parse($posted[$code]['member']??''),$operator);
        if(!$ok)throw new RuntimeException($msg);if($msg!=='')$said[]=$msg;}
      if(!$db->commit())throw new RuntimeException('The prices could not be saved.');
    }catch(Throwable $failure){@$db->rollback();throw$failure;}
    $message=$said?implode(' ',$said).' Shoppers there see it now.':'Nothing changed.';$id=$productId;
   }elseif($action==='retire'){
    if(!$db->begin_transaction())throw new RuntimeException('Could not start retirement.');try{$retire=$db->prepare("UPDATE eshop_products SET status='0' WHERE product_id=?");$retire->bind_param('i',$productId);if(!$retire->execute())throw new RuntimeException('Product retirement failed.');product_stock_set($db,$productId,0,'Product retired: remaining stock taken off sale',$operator,'product:'.$productId);$digest=hash('sha256','retired|'.$productId.'|'.$operator);$pub=$db->prepare("INSERT INTO m_catalog_publications (product_id,publication_status,product_sha256,retired_by,retired_at) VALUES (?,'retired',?,?,NOW()) ON DUPLICATE KEY UPDATE publication_status='retired',product_sha256=VALUES(product_sha256),retired_by=VALUES(retired_by),retired_at=NOW()");$pub->bind_param('iss',$productId,$digest,$operator);if(!$pub->execute())throw new RuntimeException('Publication retirement failed.');$db->commit();catalog_publications(true);header('Location: /m/admin/products.php?retired=1');exit;}catch(Throwable $failure){$db->rollback();throw$failure;}
   }
  }catch(Throwable $failure){$error=$failure instanceof mysqli_sql_exception?'The product could not be saved. Nothing was changed.':$failure->getMessage();$id=$productId?:$id;$new=$action==='add';}
 }
}
if(isset($_GET['added']))$message='Product added as a draft.';if(isset($_GET['published']))$message='Product published. Approved price, member price, PV, BV, pack PV, stock, copy, and photos now drive the website and orders.';if(isset($_GET['retired']))$message='Product removed from the website. Historical order lines remain intact.';

/* The shared form body for add and edit. */
function product_form_fields(mysqli $db,array $p,bool $isNew):void{
  $val=static function(string $key,string $default='')use($p){return esc((string)($_POST[$key]??($p[$key]??$default)));};
  $isPack=(string)($_POST['is_pack']??((int)($p['is_pack']??0)===1?'1':''))==='1';
  $type=(int)($_POST['product_type']??($p['product_type']??0));
  echo '<label class="field"><span>Product name</span><input name="product_name" value="'.$val('product_name').'" required></label>';
  echo '<div class="field-row"><label class="field"><span>Retail price (USD)</span><input type="number" name="price" step="0.01" min="0.01" value="'.$val('price').'" required></label>'
     .'<label class="field"><span>Member price, dp (USD)</span><input type="number" name="dp" step="0.01" min="0.01" value="'.$val('dp').'" required></label></div>';
  echo '<div class="field-row"><label class="field"><span>PV / points</span><input type="number" name="points" step="0.0001" min="0" value="'.$val('points','0').'" required></label>'
     .'<label class="field"><span>BV</span><input type="number" name="bv" step="0.0001" min="0.0001" value="'.$val('bv').'" required></label></div>';
  /* On hand = available + held for unpaid orders. The operator counts the shelf and types that; the held units are
     taken off when it is saved, so they are not counted twice when their holds are released. */
  $heldNow=(!$isNew&&(int)($p['product_id']??0)>0)?stock_held($db,(int)$p['product_id']):0;$availableNow=(int)($p['qty']??0);
  $onHandValue=esc((string)($_POST['qty']??($availableNow+$heldNow)));
  echo '<div class="field-row"><label class="field"><span>On hand <span class="adm-muted">the unsold stock on the shelf'.($isNew?'':'. Now: '.number_format($availableNow+$heldNow).' on hand, '.number_format($heldNow).' held for unpaid orders, '.number_format($availableNow).' available to sell').'</span></span><input type="number" name="qty" min="0" value="'.$onHandValue.'" required></label>'
     .'<label class="field"><span>Reason for a stock change <span class="adm-muted">required when the stock number changes</span></span><input name="stock_reason" maxlength="190" value="'.$val('stock_reason').'" placeholder="Goods received, count correction, damage"></label></div>';
  echo '<div class="field-row"><label class="field"><span>SKU</span><input name="sku" value="'.$val('sku').'"></label><label class="field"><span>Category</span><input name="category" value="'.$val('category',$isNew?'capsules':'').'"></label></div>';
  echo '<div class="field-row"><label class="field"><span>Product type</span><select name="product_type">';
  foreach(product_types()as$key=>$label)echo '<option value="'.(int)$key.'"'.($type===$key?' selected':'').'>'.esc($label).'</option>';
  echo '</select></label>';
  if(product_has($db,'is_pack')){
    echo '<label class="field"><span>Pack PV <span class="adm-muted">packs only: Starter 25, Personal 50, Standard 100, Premium 150</span></span><input type="number" name="pack_pv" step="0.0001" min="0" value="'.$val('pack_pv','0').'"></label></div>';
    echo '<label class="field" style="display:flex;gap:.6rem;align-items:center"><input type="checkbox" name="is_pack" value="1" style="width:auto"'.($isPack?' checked':'').'> <span style="margin:0">This product is a pack or a retail bundle (never on Smartship)</span></label>';
    if($isNew)echo '<fieldset class="field" style="border:1px solid var(--line);border-radius:10px;padding:12px 14px"><legend style="padding:0 6px">Where this pack is sold <span class="adm-muted">Activation and upgrade packs only. Change it later on the pack\'s own page.</span></legend>'.product_pack_rule_fields([]).'</fieldset>';
    /* a retail bundle's offer: shown for every pack, used only when the type is Retail bundle */
    $offer=(array)setting('bundle.'.(int)($p['product_id']??0),[]);
    $bv=static function(string $post,string $key,int $part)use($offer):string{if(isset($_POST[$post]))return esc((string)$_POST[$post]);$v=trim((string)($offer[$key]??''));if($v==='')return'';$bits=explode(' ',$v);return esc($part===0?$bits[0]:substr((string)($bits[1]??''),0,5));};
    $zoneNow=esc((string)($_POST['bundle_zone']??($offer['zone']??'America/Chicago')));
    echo '<fieldset class="field" style="border:1px solid var(--line);border-radius:10px;padding:12px 14px"><legend style="padding:0 6px">Retail bundle offer <span class="adm-muted">Retail bundle type only. The bundle sells at this percent off each bottle\'s retail price (or the Mix &amp; save level, if that is more) from the start to the end, and is off sale outside those times. No promo code or friend discount comes off it, it carries no pack PV, and it never enrolls anyone. Member prices are unchanged.</span></legend>'
       .'<div class="field-row"><label class="field"><span>Percent off each bottle</span><input type="number" name="bundle_percent" min="0" max="60" value="'.esc((string)($_POST['bundle_percent']??($offer['percent']??''))).'"></label>'
       .'<label class="field"><span>Time zone the dates are read in</span><input name="bundle_zone" value="'.$zoneNow.'" placeholder="America/Chicago"></label></div>'
       .'<div class="field-row"><label class="field"><span>Starts (date, time)</span><span style="display:flex;gap:6px"><input type="date" name="bundle_start_date" value="'.$bv('bundle_start_date','starts_at',0).'"><input type="time" name="bundle_start_time" value="'.$bv('bundle_start_time','starts_at',1).'"></span></label>'
       .'<label class="field"><span>Ends (date, time)</span><span style="display:flex;gap:6px"><input type="date" name="bundle_end_date" value="'.$bv('bundle_end_date','ends_at',0).'"><input type="time" name="bundle_end_time" value="'.$bv('bundle_end_time','ends_at',1).'"></span></label></div></fieldset>';
    if(function_exists('pack_items_table_exists')&&pack_items_table_exists()){
      $packId=(int)($p['product_id']??0);$current=[];if($packId>0)foreach(pack_items($packId,true)as$it)$current[$it['product_id']]=$it['qty'];
      $posted=(array)($_POST['pack_qty']??[]);
      echo '<div class="field"><span>What is in the pack <span class="adm-muted">packs only. How many of each bottle ship in one pack; 0 leaves a bottle out. A pack with nothing in it is not on sale, its price is yours to set, and a paid pack takes these bottles out of stock.</span></span>'
         .'<table class="adm-table" style="margin-top:6px"><thead><tr><th>Bottle</th><th class="r">Retail</th><th class="r">Member</th><th class="r">Stock</th><th class="r">In this pack</th></tr></thead><tbody>';
      foreach(a_rows("SELECT product_id,product_name,price,".(product_has($db,'dp')?'dp':'price dp').",qty FROM eshop_products WHERE ".(product_has($db,'is_pack')?'is_pack=0 AND ':'')."product_name<>'' AND product_name<>'aa' AND status<>'0' ORDER BY product_name")as$b){
        $bid=(int)$b['product_id'];$q=(int)($posted[$bid]??($current[$bid]??0));
        echo '<tr><td>'.esc($b['product_name']).'</td><td class="r">'.money($b['price']).'</td><td class="r">'.money($b['dp']).'</td><td class="r">'.(int)$b['qty'].'</td><td class="r"><input type="number" name="pack_qty['.$bid.']" min="0" max="50" value="'.$q.'" style="width:84px"></td></tr>';
      }
      echo '</tbody></table></div>';
    }
  }else{
    echo '</div><p class="adm-muted">Pack fields appear after the pricing migration adds them to this catalog.</p>';
  }
  echo '<label class="field"><span>Description and label <span class="adm-muted">shown on the product page</span></span><textarea name="description" rows="14">'.$val('description').'</textarea><small class="adm-muted">Start with a sentence about what the product is. Then add sections with a line starting <b>## </b> (for example <b>## Ingredients</b>, <b>## Directions</b>, <b>## Warnings</b>), bullets with <b>- </b>, and <b>**bold**</b> for emphasis. Leave a blank line between paragraphs. Only approved label wording belongs here.</small></label>';
}
function product_photo_fields(mysqli $db,array $p):void{
  foreach(product_photo_slots()as$slot=>[$column,$field,$remove]){
    if(!product_has($db,$column))continue;
    $current=trim((string)($p[$column]??''));
    $fileAttr=$slot===1?'name="image_file"':'name="'.$field.'"';$removeAttr=$slot===1?'name="remove_image"':'name="'.$remove.'"';
    if($current!==''&&strtoupper($current)!=='N/A'){
      echo '<div class="field"><span>'.($slot===1?'Current product image':'Current photo '.$slot).'</span><div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap"><img src="/m/img.php?f='.rawurlencode($current).'" alt="'.($slot===1?'Current product image':'Photo '.$slot).'" style="width:96px;height:96px;object-fit:contain;border:1px solid var(--line);border-radius:10px;background:#fff"><code>'.esc($current).'</code><label style="display:flex;align-items:center;gap:7px"><input type="checkbox" '.$removeAttr.' value="1" style="width:auto"> Remove '.($slot===1?'current image':'this photo').'</label></div></div>';
    }
    echo '<label class="field"><span>'.($slot===1?($current!==''?'Replacement image':'Main image'):'Photo '.$slot.($current!==''?' (replacement)':'')).'</span><input type="file" '.$fileAttr.' accept="image/jpeg,image/png,image/webp"></label>';
  }
  echo '<p class="adm-muted" style="margin-top:-.4rem">Up to four photos (JPEG, PNG or WebP, 6 MB each). A replacement upload takes priority over the remove checkbox.</p>';
}

admin_head('Products','products');$csrf=csrf_token();
if(!$db){admin_pagehead('Products');echo'<div class="adm-panel">The database is unavailable.</div>';admin_foot();exit;}
if($new){admin_pagehead('Add product','Create a draft with its retail and member price, PV, BV, pack details, stock, copy, and photos.');if($error)echo'<div class="auth-alert">'.esc($error).'</div>';?>
<div class="adm-panel adm-form"><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="add"><?php product_form_fields($db,[],true); product_photo_fields($db,[]); ?><button class="btn btn-teal">Add draft product</button> <a class="btn btn-out" href="/m/admin/products.php">Cancel</a></form></div><?php admin_foot();exit;}
if($id>0){$product=product_admin_find($db,$id);if(!$product){http_response_code(404);admin_pagehead('Product not found');echo'<div class="adm-panel">No product found.</div>';admin_foot();exit;}$publication=catalog_publication($id);admin_pagehead('Edit product #'.$id,'Save changes as a draft, then publish the reviewed retail and member price, PV, BV, pack PV, stock, copy, and photos.');if($message)echo'<div class="auth-alert adm-ok">'.esc($message).'</div>';if($error)echo'<div class="auth-alert">'.esc($error).'</div>';?>
<div class="dgrid" style="margin-bottom:16px"><div class="dstat"><div class="dlab">Website status</div><div class="dval"><?= esc($publication['publication_status']??'draft') ?></div></div><div class="dstat"><div class="dlab">Retail / member</div><div class="dval"><?= money($product['price']) ?> / <?= money(pricing_product_member_usd($product)) ?></div></div><div class="dstat"><div class="dlab">PV / BV</div><div class="dval"><?= number_format((float)$product['points'],2) ?> / <?= number_format((float)$product['bv'],2) ?></div><?php if(product_is_pack($product)): ?><div class="dsub">Pack &middot; <?= number_format(product_pack_pv($product),2) ?> pack PV</div><?php endif; ?></div><?php $heldStat=stock_held($db,(int)$product['product_id']); ?><div class="dstat"><div class="dlab">On hand</div><div class="dval"><?= number_format((int)$product['qty']+$heldStat) ?></div><div class="dsub"><?= number_format($heldStat) ?> held for unpaid orders &middot; <?= number_format((int)$product['qty']) ?> available to sell</div></div></div>
<div class="adm-panel adm-form"><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="product_id" value="<?= $id ?>"><?php product_form_fields($db,$product,false); product_photo_fields($db,$product); ?><button class="btn">Save draft</button></form>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;padding-top:16px;border-top:1px solid var(--line)"><form method="post"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="publish"><input type="hidden" name="product_id" value="<?= $id ?>"><button class="btn btn-teal">Publish to website &amp; ordering</button></form><form method="post" onsubmit="return confirm('Remove this product from the website? Historical orders stay intact.');"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="retire"><input type="hidden" name="product_id" value="<?= $id ?>"><button class="btn" style="background:#a3382b;border-color:#a3382b">Retire product</button></form></div></div>
<div class="adm-panel"><h2 class="adm-panel-h">Prices by channel</h2><table class="adm-table"><thead><tr><th>Channel</th><?php foreach(countries_all(true)as$c): ?><th class="r"><?= esc($c['name'].' ('.$c['currency'].')') ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach(pricing_channels()as$channel): ?><tr><td><?= esc(pricing_channel_label($channel)) ?></td><?php foreach(countries_all(true)as$c): $unit=price_unit($product,$channel,$c); ?><td class="r"><?= esc(money_in($unit['local'],$unit['currency'])) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table><p class="adm-muted">From the saved row, before publication. Discounts are set on the Pricing page and rates on Countries &amp; rates.</p></div>
<?php /* a country's own price, typed in its currency (owner, 2026-12-03: Nigerian prices are changed here, not in the database) */
$cpDefault=(string)country_default()['country_code'];$cpCountries=array_filter(countries_all(true),static fn($c)=>(string)$c['country_code']!==$cpDefault&&(float)$c['sales_rate']>0);
$cpCanEdit=admin_role_allows(['finance','admin'])||!admin_operator_auth_requested();
if($cpCountries&&!product_is_pack($product)): ?>
<div class="adm-panel adm-form"><h2 class="adm-panel-h">Price in each country</h2>
<p class="adm-muted">The retail and member prices above are the <?= esc((string)country_default()['name']) ?> prices. Another country can have its own, typed in its own currency: what its shoppers see. Leave a box blank to use the price above at that country's sales rate. A change here applies straight away (no publishing needed) and is listed under Price history.<?= $cpCanEdit?'':' Changing a price needs the finance or admin role.' ?></p>
<form method="post"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="country_prices"><input type="hidden" name="product_id" value="<?= $id ?>">
<table class="adm-table"><thead><tr><th>Country</th><th>Retail price</th><th>Member price</th><th>Shoppers see now</th></tr></thead><tbody>
<?php foreach($cpCountries as$c): $code=(string)$c['country_code'];$cur=strtoupper((string)$c['currency']);$own=pricing_country_price($id,$code);
  $r=$own&&$own['retail_usd']!==null?(string)price_usd_to_local($own['retail_usd'],$c):'';$m=$own&&$own['member_usd']!==null?(string)price_usd_to_local($own['member_usd'],$c):'';
  $nowR=price_unit($product,'retail',$c);$nowM=price_unit($product,'member_placed',$c);
  $low=plan_bottle_floor_local($c);if($r!==''&&(float)$r<$low)$r=(string)$low;if($m!==''&&(float)$m<$low)$m=(string)$low;   /* the lowest bottle price was raised above what is stored: the box holds the price in force, so the other box can be saved */ ?>
<tr><td><b><?= esc((string)$c['name']) ?></b><br><span class="adm-muted"><?= esc($cur) ?> &middot; <?= esc(rtrim(rtrim(number_format((float)$c['sales_rate'],4),'0'),'.')) ?> per $1</span></td>
<td><input name="cp[<?= esc($code) ?>][retail]" inputmode="decimal" value="<?= esc($r) ?>" placeholder="<?= esc(money_in(max(plan_bottle_floor_local($c),price_usd_to_local(pricing_product_retail_usd($product),$c)),$cur)) ?>"<?= $cpCanEdit?'':' disabled' ?> style="max-width:11rem"></td>
<td><input name="cp[<?= esc($code) ?>][member]" inputmode="decimal" value="<?= esc($m) ?>" placeholder="<?= esc(money_in(max(plan_bottle_floor_local($c),price_usd_to_local(pricing_product_member_usd($product),$c)),$cur)) ?>"<?= $cpCanEdit?'':' disabled' ?> style="max-width:11rem"></td>
<td><?= esc(money_in((float)$nowR['local'],$cur)) ?> retail<br><?= esc(money_in((float)$nowM['local'],$cur)) ?> member</td></tr>
<?php endforeach; ?></tbody></table>
<?php if($cpCanEdit): ?><button class="btn" style="margin-top:12px">Save country prices</button><?php endif; ?></form></div>
<?php endif; ?>
<?php if(product_is_enrollment_pack($product)): ?>
<div class="adm-panel adm-form"><h2 class="adm-panel-h">Where this pack is sold</h2><p class="adm-muted">A change applies straight away and the pack stays on sale. It is listed under Price history.</p>
<form method="post"><input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="pack_rule"><input type="hidden" name="product_id" value="<?= $id ?>"><?= product_pack_rule_fields($product) ?><button class="btn" style="margin-top:12px">Save pack rule</button></form></div>
<?php endif; ?>
<?php $priceHistory=array_merge(settings_audit_recent(20,'product.'.$id.'.'),array_filter(settings_audit_recent(20,'pack.'.$id),static fn($h)=>(string)$h['setting_key']==='pack.'.$id));
usort($priceHistory,static fn($a,$b)=>strcmp((string)$b['changed_at'],(string)$a['changed_at'])); ?>
<div class="adm-panel"><h2 class="adm-panel-h">Price history</h2><table class="adm-table"><thead><tr><th>When</th><th>What</th><th>From</th><th>To</th><th>By</th></tr></thead><tbody>
<?php if(!$priceHistory): ?><tr><td colspan="5" class="adm-empty">No price change recorded yet. Every change to the price, member price, PV or BV, and every publication, is listed here with who made it.</td></tr><?php else: foreach($priceHistory as$h): ?>
<tr><td><?= esc((string)$h['changed_at']) ?></td><td><?= esc((string)$h['reason']) ?></td><td><?= esc(settings_audit_text($h['old_value_json'])?:'—') ?></td><td><?= esc(settings_audit_text($h['new_value_json'])) ?></td><td><?= esc((string)$h['changed_by']) ?></td></tr>
<?php endforeach; endif; ?></tbody></table></div>
<?php admin_foot();exit;}
$hasPack=product_has($db,'is_pack');$hasDp=product_has($db,'dp');
$products=a_rows("SELECT product.product_id,product.product_name,product.price,".($hasDp?'product.dp':'0 dp').",product.points,product.bv,product.qty,product.sku,".($hasPack?'product.is_pack,product.pack_pv':'0 is_pack,0 pack_pv').",COALESCE(publication.publication_status,'draft') publication_status FROM eshop_products product LEFT JOIN m_catalog_publications publication ON publication.product_id=product.product_id WHERE product.product_name<>'' AND product.product_name<>'aa' ORDER BY product.product_id");admin_pagehead('Products',count($products).' products. Published snapshots drive the website, cart, orders, PV, and BV.');if($message)echo'<div class="auth-alert adm-ok">'.esc($message).'</div>';if($error)echo'<div class="auth-alert">'.esc($error).'</div>';?>
<p><a class="btn btn-teal" href="?new=1">Add product</a></p><div class="adm-panel"><table class="adm-table"><thead><tr><th>ID</th><th>Product</th><th>SKU</th><th class="r">Retail</th><th class="r">Member</th><th class="r">PV / BV</th><th class="r">On hand</th><th class="r">Held</th><th class="r">Available</th><th>Status</th><th></th></tr></thead><tbody><?php $heldAll=$db?stock_held_map($db):[]; if(!$products):?><tr><td colspan="11">No products.</td></tr><?php else:foreach($products as$product):$heldRow=(int)($heldAll[(int)$product['product_id']]??0);?><tr><td><?= (int)$product['product_id'] ?></td><td><?= esc($product['product_name']) ?><?= (int)$product['is_pack']===1?' <span class="apill neu">pack '.esc(number_format((float)$product['pack_pv'],0)).' PV</span>':'' ?></td><td><?= esc($product['sku']) ?></td><td class="r"><?= money($product['price']) ?></td><td class="r"><?= money(pricing_product_member_usd($product)) ?></td><td class="r"><?= number_format((float)$product['points'],2) ?> / <?= number_format((float)$product['bv'],2) ?></td><td class="r"><?= number_format((int)$product['qty']+$heldRow) ?></td><td class="r"><?= number_format($heldRow) ?></td><td class="r"><?= number_format((int)$product['qty']) ?></td><td><?= a_pill($product['publication_status']) ?></td><td><a class="adm-link" href="?id=<?= (int)$product['product_id'] ?>">Edit</a></td></tr><?php endforeach;endif;?></tbody></table></div><?php admin_foot(); ?>
