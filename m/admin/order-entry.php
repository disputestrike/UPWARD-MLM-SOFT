<?php
declare(strict_types=1);
require_once __DIR__.'/inc.php';
admin_guard();
require_once __DIR__.'/../inc/orders.php';
admin_head('Enter order','order-entry');
$db=db(); $message=''; $error='';
$catalog=products();
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!(admin_role_allows(['fulfilment','admin'])||!admin_operator_auth_requested()))$error='Your role cannot enter orders.';
  elseif(!csrf_ok($_POST['csrf']??''))$error='Your session expired. Please retry.';
  else{
    $memberId=trim((string)($_POST['member_id']??''));$email=strtolower(trim((string)($_POST['email']??'')));$name=trim((string)($_POST['name']??''));$personRef='';
    if($memberId!==''){$lookup=$db->prepare("SELECT person_ref,canonical_email,display_name FROM m_people WHERE legacy_distributor_id=? OR legacy_customer_id=? LIMIT 1");$lookup->bind_param('ss',$memberId,$memberId);$lookup->execute();$person=$lookup->get_result()->fetch_assoc();if($person){$personRef=(string)$person['person_ref'];$email=$person['canonical_email']?:$email;$name=$person['display_name']?:$name;}}
    $productId=(int)($_POST['product_id']??0);$qty=max(1,min(20,(int)($_POST['qty']??1)));$product=product($productId);
    if(!$product||!catalog_product_row_available($product))$error='Choose an approved active product.';
    elseif(!filter_var($email,FILTER_VALIDATE_EMAIL))$error='A valid customer email is required.';
    else{
      $price=(float)$product['price'];$unitBv=max(0,(float)($product['bv']??0));$subtotal=round($price*$qty,2);$bv=round($unitBv*$qty,4);$shipping=shipping_for_subtotal($subtotal);
      $input=['email'=>$email,'name'=>$name,'phone'=>'','address'=>'','user_id'=>$memberId,'purchaser_person_ref'=>$personRef,'items'=>[['product_id'=>$productId,'name'=>$product['product_name'],'qty'=>$qty,'price'=>$price,'sub'=>0,'line'=>$subtotal,'unit_bv'=>$unitBv,'line_bv'=>$bv,'net_line_sales'=>$subtotal]],'subtotal'=>$subtotal,'commissionable_subtotal'=>$subtotal,'commissionable_bv'=>$bv,'discount'=>0,'shipping'=>$shipping,'tax'=>0,'tax_state'=>'','total'=>$subtotal+$shipping,'code'=>'','is_subscription'=>0,'source'=>'admin_reserved','status'=>'reserved'];
      $order=create_order($input);if($order){queue_order_confirmation($email,$name,$order['ref'],$input['items'],$input,false);$message='Reserved order '.$order['ref'].' entered. No payment was captured and no commission was created.';}else $error='The order could not be entered.';
    }
  }
}
admin_pagehead('Enter a reserved order','Server-priced product entry for phone/support orders. This records no payment and creates no compensation event.');
?>
<?php if($message): ?><div class="auth-alert adm-ok"><?= esc($message) ?></div><?php endif; ?><?php if($error): ?><div class="auth-alert"><?= esc($error) ?></div><?php endif; ?>
<div class="adm-panel" style="max-width:760px"><form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <div class="adm-cols"><div><label>Existing member/customer ID (optional)</label><input name="member_id" style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div><div><label>Email</label><input name="email" type="email" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div></div>
  <div style="margin-top:12px"><label>Customer name</label><input name="name" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div>
  <div class="adm-cols" style="margin-top:12px"><div><label>Approved product</label><select name="product_id" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"><?php foreach($catalog as $product)if(catalog_product_row_available($product)): ?><option value="<?= (int)$product['product_id'] ?>"><?= esc($product['product_name']) ?> &mdash; <?= money($product['price']) ?> &middot; <?= number_format((float)($product['bv']??0),2) ?> BV</option><?php endif; ?></select></div><div><label>Quantity</label><input name="qty" type="number" min="1" max="20" value="1" required style="width:100%;padding:.65rem;border:1px solid var(--line);border-radius:8px"></div></div>
  <p class="adm-muted" style="margin:14px 0">Prices and BV are read from the approved catalog; staff cannot override them. The customer receives a reserved-order notice, not a receipt.</p><button class="btn btn-teal" type="submit">Enter reserved order</button>
</form></div>
<?php admin_foot(); ?>
