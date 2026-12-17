<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/orders.php';
admin_head('Enter order','order-entry');
$db=db(); $message=''; $error='';
$catalog=products();
/* "$39.99, or in Nigeria ₦54,000 (partner ₦45,000)": the prices an order is entered at, for the list of products. A pack of
   program countries shows only those. */
function order_entry_prices(array $product):string{
  static $program=null;if($program===null)$program=array_filter(countries_all(true),static fn($c)=>plan_shop($c));
  $where=product_is_enrollment_pack($product)?pack_rule($product)['where']:'all';
  $text=$where==='program'?'':money($product['price']);
  if($where!=='retail')foreach($program as$c){$r=price_unit($product,'retail',$c);$m=price_unit($product,'member_placed',$c);
    $text.=($text!==''?', or in ':'in ').(string)$c['name'].' '.(product_is_enrollment_pack($product)?'':money_in((float)$r['local'],(string)$r['currency']).' (partner ').money_in((float)$m['local'],(string)$m['currency']).(product_is_enrollment_pack($product)?'':')');}
  return$text;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!(admin_role_allows(['fulfilment','admin'])||!admin_operator_auth_requested()))$error='Your role cannot enter orders.';
  elseif(!csrf_ok($_POST['csrf']??''))$error='Your session expired. Please retry.';
  else{
    $memberId=trim((string)($_POST['member_id']??''));$email=strtolower(trim((string)($_POST['email']??'')));$name=trim((string)($_POST['name']??''));$personRef='';
    if($memberId!==''){$lookup=$db->prepare("SELECT person_ref,canonical_email,display_name,account_kind,legacy_distributor_id FROM m_people WHERE legacy_distributor_id=? OR legacy_customer_id=? LIMIT 1");$lookup->bind_param('ss',$memberId,$memberId);$lookup->execute();$person=$lookup->get_result()->fetch_assoc();if($person){$personRef=(string)$person['person_ref'];$email=$person['canonical_email']?:$email;$name=$person['display_name']?:$name;}}
    if(!empty($person)&&strcasecmp((string)($person['legacy_distributor_id']??''),$memberId)===0)$memberId=(string)$person['legacy_distributor_id'];   /* the ID as it is on file, whatever case it was typed in */
    /* Orders placed for a Brand Partner (stockist, phone, office) are at the member price; others at retail. In the chosen country's currency. */
    $isPartner=!empty($person)&&(string)($person['account_kind']??'')==='distributor'&&hash_equals((string)$person['legacy_distributor_id'],$memberId);
    $channel=$isPartner?'member_placed':'retail';
    $country=function_exists('country_get')?(country_get((string)($_POST['country_code']??''))?:country_default()):null;
    $productId=(int)($_POST['product_id']??0);$qty=max(1,min(20,(int)($_POST['qty']??1)));$product=product($productId);
    if(admin_country_limited()&&(!$country||!admin_country_allowed((string)$country['country_code'])))$error='Choose one of your countries: '.implode(', ',admin_country_scope()).'.';   /* a country-limited operator enters orders in their own countries only */
    elseif(!$product||!catalog_product_row_available($product))$error='Choose an approved active product.';
    elseif(!filter_var($email,FILTER_VALIDATE_EMAIL))$error='A valid customer email is required.';
    /* the pack and offer rules of that country, the same as the shop's (inc/plan_shop.php) */
    elseif($country&&product_is_enrollment_pack($product)&&!pack_sold_in($product,$country))$error=$product['product_name'].' is not sold in '.$country['name'].'.';
    elseif($country&&product_is_enrollment_pack($product)&&plan_shop($country)&&!$isPartner)$error='In '.$country['name'].' a pack is sold to a Brand Partner. Enter their member ID.';
    elseif($country&&product_is_enrollment_pack($product)&&($packRefused=pack_order_refusal([['product_id'=>$productId,'is_pack'=>1,'name'=>(string)$product['product_name']]],$country,$email,$memberId))!=='')$error=$packRefused;   /* '' in a retail country */
    elseif($country&&product_is_bundle($product)&&!retail_offers_on($country))$error='Retail bundles are switched off in '.$country['name'].' (Admin > Pricing).';
    else{
      if($country&&function_exists('price_unit')){
        $unit=price_unit($product,$channel,$country);$price=(float)$unit['local'];$unitBv=max(0,(float)$unit['bv']);$currency=(string)$unit['currency'];
      }else{$price=(float)$product['price'];$unitBv=max(0,(float)($product['bv']??0));$currency='USD';}
      $subtotal=round($price*$qty,2);$bv=round($unitBv*$qty,4);
      $shipping=($country&&function_exists('pricing_shipping_for'))?pricing_shipping_for($country,$subtotal):null;
      if($shipping===null)$shipping=$currency==='USD'?shipping_for_subtotal($subtotal):0.0;
      $tax=($country&&function_exists('pricing_vat_rate'))?round($subtotal*pricing_vat_rate($country)/100,2):0.0;
      $isPack=function_exists('product_is_enrollment_pack')&&product_is_enrollment_pack($product)?1:0;   /* a retail bundle is entered like a bottle */
      if($isPack&&$qty>pack_max_quantity($product,$country)){$qty=1;$subtotal=round($price,2);$bv=round($unitBv,4);$shipping=($country&&function_exists('pricing_shipping_for'))?(pricing_shipping_for($country,$subtotal)??($currency==='USD'?shipping_for_subtotal($subtotal):0.0)):shipping_for_subtotal($subtotal);$tax=($country&&function_exists('pricing_vat_rate'))?round($subtotal*pricing_vat_rate($country)/100,2):0.0;}
      $input=['email'=>$email,'name'=>$name,'phone'=>'','address'=>'','user_id'=>$memberId,'purchaser_person_ref'=>$personRef,'items'=>[['product_id'=>$productId,'name'=>$product['product_name'],'qty'=>$qty,'price'=>$price,'sub'=>0,'line'=>$subtotal,'unit_bv'=>$unitBv,'line_bv'=>$bv,'net_line_sales'=>$subtotal,'is_pack'=>$isPack,'price_channel'=>$channel]],'subtotal'=>$subtotal,'commissionable_subtotal'=>$subtotal,'commissionable_bv'=>$bv,'discount'=>0,'shipping'=>$shipping,'tax'=>$tax,'tax_state'=>'','total'=>$subtotal+$shipping+$tax,'code'=>'','is_subscription'=>0,'source'=>'admin_reserved','status'=>'reserved','price_channel'=>$channel];
      if($country)$input+=['currency'=>$currency,'country_code'=>(string)$country['country_code'],'sales_rate'=>(float)$country['sales_rate'],'commission_rate'=>(float)$country['commission_rate']];
      $order=create_order($input);if($order){queue_order_confirmation($email,$name,$order['ref'],$input['items'],$input,false);$message='Reserved order '.$order['ref'].' entered at the '.($isPartner?'member':'retail').' price, '.(function_exists('money_in')?money_in((float)$input['total'],$currency):money($input['total'])).'. No payment was captured and no commission was created.';}else $error='The order could not be entered.';
    }
  }
}
admin_pagehead('Enter a reserved order','Server-priced product entry for phone/support orders. This records no payment and creates no compensation event.');
?>
<?php if($message): ?><div class="auth-alert adm-ok"><?= esc($message) ?></div><?php endif; ?><?php if($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
<div class="adm-panel" style="max-width:760px"><form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <div class="adm-cols"><div><label>Existing member/customer ID (optional)</label><input name="member_id" style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div><div><label>Email</label><input name="email" type="email" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div></div>
  <?php if(function_exists('countries_all')):?><div style="margin-top:12px"><label>Country (sets currency, price and VAT)</label><select name="country_code" style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"><?php $defCountry=(string)country_default()['country_code'];foreach(countries_all(true) as $c):if(!admin_country_allowed((string)$c['country_code']))continue;?><option value="<?= esc($c['country_code']) ?>" <?= $c['country_code']===$defCountry?'selected':'' ?>><?= esc($c['name'].' ('.$c['currency'].')') ?></option><?php endforeach;?></select></div><?php endif;?>
  <div style="margin-top:12px"><label>Customer name</label><input name="name" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div>
  <div class="adm-cols" style="margin-top:12px"><div><label>Approved product</label><select name="product_id" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"><?php foreach($catalog as $product)if(catalog_product_row_available($product)): ?><option value="<?= (int)$product['product_id'] ?>"><?= esc($product['product_name'].(product_is_enrollment_pack($product)?['all'=>'','program'=>' (Brand Partner countries only)','retail'=>' (retail countries only)'][pack_rule($product)['where']]:'')) ?> &mdash; <?= esc(order_entry_prices($product)) ?> &middot; <?= number_format((float)($product['bv']??0),2) ?> BV</option><?php endif; ?></select></div><div><label>Quantity</label><input name="qty" type="number" min="1" max="20" value="1" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div></div>
  <p class="adm-muted" style="margin:14px 0">Prices and BV are read from the approved catalog; staff cannot override them. A Brand Partner's member ID gets the member price; anyone else pays retail. The customer receives a reserved-order notice, not a receipt.</p><button class="btn btn-teal" type="submit">Enter reserved order</button>
</form></div>
<?php admin_foot(); ?>
