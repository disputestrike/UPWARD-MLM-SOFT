<?php
/* Orders: persistence + confirmation email. The spine that connects cart -> order -> first-party data -> lifecycle email. */
require_once __DIR__.'/mailer.php';   // pulls lib (db/esc) + mailer (email_layout, mail_enqueue, app_url)

function orders_db(){
  /* Schema changes belong to versioned pre-deploy migrations. Request traffic
     must never acquire DDL locks or silently mutate production. */
  return db();
}
function order_ref(){ return 'UP-'.strtoupper(bin2hex(random_bytes(4))); }

/* The stages an order moves through, in order, as staff and the customer see them:
   Order received (paid) > Processing > Shipped > Out for delivery > Delivered. "Out for delivery" is the day the
   courier has the parcel on the van; it can be skipped (shipped > delivered) when a carrier does not report it. */
function order_admin_statuses(): array { return ['reserved','paid','processing','shipped','out_for_delivery','delivered','cancelled','refunded']; }
function order_status_label(string $status): string {
  $labels = ['paid'=>'Paid','out_for_delivery'=>'Out for delivery'];
  $status = strtolower(trim($status));
  return $labels[$status] ?? us_label(ucfirst(str_replace('_', ' ', $status)));
}

function order_transition_allowed($current, $next){
  $current = strtolower(trim((string)$current));
  $next = strtolower(trim((string)$next));
  if ($current === $next) return true;
  $allowed = [
    'reserved'=>['cancelled'],
    'paid'=>['processing'],
    'processing'=>['shipped'],
    'shipped'=>['out_for_delivery','delivered'],
    'out_for_delivery'=>['delivered'],
    'delivered'=>[],
    'cancelled'=>[],
    'refunded'=>[],
  ];
  return in_array($next, $allowed[$current]??[], true);
}

/* Atomically update fulfilment state, shipment metadata, and its audit event.
   Payment/refund states remain provider-controlled through the transition map. */
function order_fulfillment_update(mysqli $db, int $orderId, string $nextStatus, string $carrier, string $trackingNumber, string $operatorId): array {
  $nextStatus=strtolower(trim($nextStatus));
  $carrier=trim($carrier); $trackingNumber=trim($trackingNumber); $operatorId=trim($operatorId);
  $statuses=order_admin_statuses();
  if($orderId<=0 || !in_array($nextStatus,$statuses,true))return['ok'=>false,'message'=>'Invalid order or status.'];
  if($operatorId==='')$operatorId='legacy-admin';
  if(strlen($carrier)>60 || strlen($trackingNumber)>120 || strlen($operatorId)>110)return['ok'=>false,'message'=>'Carrier, tracking number, or operator ID is too long.'];
  if($nextStatus==='shipped' && ($carrier==='' || $trackingNumber===''))return['ok'=>false,'message'=>'Carrier and tracking number are required before an order can be marked shipped.'];
  if(!$db->begin_transaction())return['ok'=>false,'message'=>'Could not start the fulfillment update.'];
  try{
    $lock=$db->prepare('SELECT id,ref,status,email,name,carrier,tracking_number,shipped_at FROM m_orders WHERE id=? LIMIT 1 FOR UPDATE');
    if(!$lock)throw new RuntimeException('fulfilment_prepare_failed');
    $lock->bind_param('i',$orderId);
    if(!$lock->execute())throw new RuntimeException('fulfilment_lock_failed');
    $order=$lock->get_result()->fetch_assoc();
    if(!$order)throw new RuntimeException('fulfilment_order_missing');
    $current=(string)$order['status'];
    if(!order_transition_allowed($current,$nextStatus))throw new RuntimeException('fulfilment_transition_blocked');
    $changed=$current!==$nextStatus;
    $update=$db->prepare("UPDATE m_orders SET status=?,tracking_number=?,carrier=?,shipped_at=CASE WHEN ?='shipped' THEN COALESCE(shipped_at,NOW()) ELSE shipped_at END,row_version=row_version+1 WHERE id=?");
    if(!$update)throw new RuntimeException('fulfilment_update_prepare_failed');
    $update->bind_param('ssssi',$nextStatus,$trackingNumber,$carrier,$nextStatus,$orderId);
    if(!$update->execute() || $update->affected_rows!==1)throw new RuntimeException('fulfilment_update_failed');
    if($changed){
      $audit=$db->prepare("INSERT INTO m_order_state_events (order_ref,from_status,to_status,reason,actor_type,actor_id) VALUES (?,?,?,'fulfilment_update','admin',?)");
      if(!$audit)throw new RuntimeException('fulfilment_audit_prepare_failed');
      $audit->bind_param('ssss',$order['ref'],$current,$nextStatus,$operatorId);
      if(!$audit->execute())throw new RuntimeException('fulfilment_audit_failed');
    }
    if(!$db->commit())throw new RuntimeException('fulfilment_commit_failed');
    $order['status']=$nextStatus; $order['carrier']=$carrier; $order['tracking_number']=$trackingNumber;
    return['ok'=>true,'message'=>'Order updated to "'.us_label($nextStatus).'".','order'=>$order,'status_changed'=>$changed];
  }catch(Throwable $error){
    @$db->rollback();
    $messages=[
      'fulfilment_order_missing'=>'Order not found.',
      'fulfilment_transition_blocked'=>'Blocked: financial states are provider-controlled and fulfillment states cannot move backward.',
    ];
    return['ok'=>false,'message'=>$messages[$error->getMessage()]??'The fulfillment update could not be saved. Nothing was changed.'];
  }
}

/* Sales tax: home-state nexus model. Set TAX_STATE (e.g. "TX") + TAX_RATE (e.g. "8.25")
   and orders shipping to that state get taxed on the discounted product total (not shipping).
   Both unset (the default) => 0 tax everywhere: identical behavior to before. */
function tax_rate_for($state){
  $cfgState = strtoupper(trim((string)getenv('TAX_STATE')));
  $rate = (float)getenv('TAX_RATE');
  if ($cfgState === '' || $rate <= 0) return 0.0;
  return (strtoupper(trim((string)$state)) === $cfgState) ? $rate : 0.0;
}

/* Single source of truth for cart math — used by cart, checkout and PayPal.
   Every amount is in the shopper's country currency: each line is priced with price_unit()
   on the shopper's channel (retail, or the member price for a signed-in Brand Partner).
   Each line also carries the frozen pricing context (currency, country, both rates,
   channel) so the order keeps it however the cart reaches order_insert().
   Smartship lines are priced on the Smartship channel from the admin Pricing page, the same
   saved percent the release gate inside subscriptions_enabled() reads.
   $state = destination state (2-letter) when known; '' computes without US sales tax. */
function cart_compute($state='',$zip='',$city=''){
  @include_once __DIR__.'/offers.php';
  @include_once __DIR__.'/partners.php';
  $country=country_current();
  $currency=strtoupper((string)$country['currency']); $countryCode=strtoupper((string)$country['country_code']);
  $salesRate=(float)$country['sales_rate']; $commissionRate=(float)$country['commission_rate'];
  $baseChannel=price_channel_current(false); $subChannel=price_channel_current(true);
  $cart=$_SESSION['mcart']??[]; $subs=subscriptions_enabled() ? smartship_bag_lines() : [];   /* a short-program bottle is never a Smartship line (inc/smartship.php) */
  $items=[]; $sub=0; $sav=0; $qsav=0; $allSub=true;
  /* One pack per person (Fast Start is paid on the first pack): at most one pack line, quantity one,
     and none when this buyer already has a paid pack order. A pack is never Smartship. Where the Brand Partner program
     runs, the Reward Plan's rules hold instead (bag_packs() in plan_shop.php): a first pack once, Standard and Premium
     as often as the partner likes, no bottle under the lowest price, and a discount never lowers points. */
  $planShop=plan_shop($country); $lineFloor=[]; $lineNet=[]; $lineCut=[];
  $packSeen=false; $packBuyer=function_exists('pricing_partner_person') ? pricing_partner_person() : null; $packUser=function_exists('current_user') ? current_user() : null;
  $packBlocked=function_exists('pricing_buyer_has_paid_pack') && pricing_buyer_has_paid_pack((string)($packBuyer['canonical_email']??($packUser['email']??'')),(string)($packBuyer['legacy_distributor_id']??($packUser['user_id']??'')));
  $bagPacks=bag_packs($cart,$country,$packBlocked,...pack_buyer());
  /* Mix & save: every retail-priced single bottle that is not a Smartship line counts, and so does each bottle inside the
     pack in the bag, so a pack never leaves the bottles beside it on a lower tier than the same bottles bought loose
     (go-live audit 2026-11-12, #21). A pack's own price already holds the saving its own bottles reach; when the bag reaches
     a higher level, the pack takes the difference too (below), so a pack and loose bottles together cost exactly what the
     same bottles cost loose. */
  $routinePct=0; $mixUnits=0; $mixLoose=0;
  if($baseChannel==='retail' && function_exists('routine_pct')){
    $multi=0;   /* lines that each hold several bottles: the pack once, every bundle in the bag */
    foreach($cart as $rid=>$rq){ $rp=product($rid); $rq=(int)$rq; if(!$rp || $rq<=0) continue;
      if(function_exists('product_is_bundle') && product_is_bundle($rp)){ $mixUnits+=(function_exists('pack_contents') ? (int)pack_contents($rp)['bottles'] : 0)*min($rq,20); $multi+=min($rq,20); continue; }   /* a bundle's bottles count too, every bundle in the bag */
      if(product_is_pack($rp)){ $held=(int)($bagPacks[(int)$rid]??0); $multi+=$held; $mixUnits+=(function_exists('pack_contents') ? (int)pack_contents($rp)['bottles'] : 0)*$held; continue; }
      if(isset($subs[$rid])) continue;
      $mixLoose+=min($rq,20); }
    $mixUnits+=$mixLoose;
    /* one pack or one bundle alone already holds the level its own bottles reach; a loose bottle, or a second pack or
       bundle beside it, opens the level of every bottle in the bag (review 2026-12-04: a Starter Pack beside the
       Christmas Trio otherwise cost more than the same two bottles loose in that bag) */
    $routinePct=($mixLoose>0 || $multi>=2) ? routine_pct($mixUnits,$country) : 0;
  }
  $packNet=0.0; $packOwn=0.0;   /* what the pack line costs after its own saving, and that saving (the Mix & save level of the bag) */
  $bundleNet=0.0; $bundleOwn=0.0;   /* the same for retail bundles, which no code or friend discount reduces */
  foreach($cart as $id=>$qty){ $p=product($id); $qty=(int)$qty; if(!$p || $qty<=0) continue;
    /* a retail bundle is a pack for its price, picture and stock, but none of the Brand Partner pack rules apply: any
       number of them, beside a pack or not, stored as is_pack=0 so no pack PV, Fast Start or one-pack rule reads it */
    $isBundle=function_exists('product_is_bundle') && product_is_bundle($p); $isPack=product_is_pack($p) && !$isBundle;
    if($isPack){ if(!isset($bagPacks[(int)$id])) continue; $packSeen=true; $qty=$bagPacks[(int)$id]; unset($subs[$id]); }
    if($isBundle) unset($subs[$id]);
    $qty=min($qty,20);
    $isSub=isset($subs[$id]);
    $unit=price_unit($p,$baseChannel,$country); $line=pricing_round($unit['local']*$qty); $own=0.0;
    if($isSub){ $subUnit=price_unit($p,$subChannel,$country); $own=pricing_round(max(0,$unit['local']-$subUnit['local'])*$qty); $sav+=$own; }
    elseif(!$isBundle && function_exists('qty_break')){ $qb=qty_break($id,$qty); $pct=$qb?(int)$qb['discount_pct']:0; if($routinePct>$pct && !$isPack) $pct=$routinePct; if($pct>0){ $own=round($line*$pct/100,2); $qsav+=$own; } }  // quantity break or Mix & save, the larger one (doesn't stack with Smartship)
    /* a pack or bundle beside single bottles: its bottles get the bag's Mix & save level, not only the level they reach
       alone (for every bundle of that kind in the bag; a bundle's own price is usually below it already) */
    if(($isPack || $isBundle) && $routinePct>0 && function_exists('pack_price_at_tier')){ $atTier=round(pack_price_at_tier($p,$country,(int)$routinePct)*$qty,2); if($atTier>0 && $atTier<$line-$own-0.004){ $extra=round($line-$own-$atTier,2); $own+=$extra; $qsav+=$extra; if($isPack) $packOwn+=$extra; else $bundleOwn+=$extra; } }
    /* under the Reward Plan the saving on a line stops at the lowest bottle price, and each line keeps its own figures so
       a code below can stop there too */
    if($planShop){
      $lineFloor[]=min($line,plan_line_floor_local($p,$qty,$country));
      $allowed=min(round($own,$currency==='USD' ? 2 : 0),max(0.0,$line-end($lineFloor)));
      $change=round($allowed-$own,2); $own=$allowed;
      if($isSub) $sav+=$change; else $qsav+=$change;
      $lineNet[]=round($line-$own,2);
    }
    if(!$isSub) $allSub=false;
    if($isPack) $packNet+=$line-$own;
    if($isBundle) $bundleNet+=$line-$own;
    $unitBv=(float)$unit['bv']; $lineBv=round($unitBv*$qty,4);
    $sub+=$line;
    $items[]=['product_id'=>(int)$id,'name'=>substr($p['product_name'].((($isPack||$isBundle)&&function_exists('pack_contents_label')&&pack_contents_label($p)!=='')?' ('.pack_contents_label($p).')':''),0,190),'qty'=>$qty,'price'=>$unit['local'],'sub'=>$isSub?1:0,'line'=>$line,'unit_bv'=>$unitBv,'line_bv'=>$lineBv,
      'is_pack'=>$isPack?1:0,'is_bundle'=>$isBundle?1:0,'unit_usd'=>$unit['usd'],'price_channel'=>$isSub?$subChannel:$baseChannel,
      'currency'=>$currency,'country_code'=>$countryCode,'sales_rate'=>$salesRate,'commission_rate'=>$commissionRate]; }
  /* Dollars keep cents; every other currency (naira, CFA) is whole units, as the unit prices already are, so a bank
     transfer can match the total exactly. */
  $dp=$currency==='USD' ? 2 : 0;
  $sub=round($sub,$dp); $sav=round($sav,$dp); $qsav=round($qsav,$dp);
  $net=$sub-$sav-$qsav; $code=promotions_enabled() ? ($_SESSION['mcode']??'') : ''; $disc=0;
  $packNet=round(min($packNet,$net),$dp); $bundleNet=round(min($bundleNet,max(0,$net-$packNet)),$dp);
  /* Promo codes and the friend discount are retail offers: a Brand Partner already pays the member price. A first-order
     (welcome) code takes its percent off the single bottles, at their price after Mix & save or the Smartship price, and
     never off a pack. It is refused for an email address or an account that has bought before. No code and no friend
     discount comes off a retail bundle: its price is already the offer (bundle_offer() in packs.php). */
  $retailBag=!(function_exists('pricing_is_member_channel') && pricing_is_member_channel($baseChannel));
  $promoEmail=(string)(($packUser['email'] ?? '') ?: ($_SESSION['m_lead_email'] ?? ''));
  $discOnPacks=false; $freeShipCode=false; $codeNote='';
  if($retailBag && $code!=='' && promotions_enabled() && function_exists('promo_lookup') && ($pr=promo_lookup($code))){
    if(function_exists('promo_first_order_blocked') && promo_first_order_blocked($pr,$promoEmail)) $codeNote='Code '.strtoupper((string)$code).' is for a first order with us, so it is not applied.';
    else {
      /* Promo minimums are entered in US dollars; compare the cart's dollar value. */
      $netUsd=$salesRate>0 ? $net/$salesRate : $net;
      if((float)$pr['min_subtotal']<=0 || $netUsd>=(float)$pr['min_subtotal']){
        if($pr['kind']==='freeship') $freeShipCode=true;
        else {
          $firstOrder=!empty($pr['first_order_only']);
          $disc=round(max(0,$net-$bundleNet-($firstOrder ? $packNet : 0))*max(0,(int)$pr['value'])/100,$dp); $discOnPacks=!$firstOrder;
          if($planShop){ $lineCut=plan_line_cuts($items,$lineNet,$lineFloor,(int)$pr['value'],!$firstOrder,$dp); $disc=round(array_sum($lineCut),$dp); }
          if($firstOrder && $disc<=0 && $packNet>0) $codeNote='Code '.strtoupper((string)$code).' takes '.(int)$pr['value'].'% off single bottles. It does not apply to packs.';
          elseif($disc<=0 && $bundleNet>0) $codeNote='Code '.strtoupper((string)$code).' does not apply to a bundle: its price is already the offer.';
          elseif($planShop && $disc<=0 && $items) $codeNote='Code '.strtoupper((string)$code).' is not applied: these bottles are already at their lowest price.';
        }
      }
    }
  }
  if(!$retailBag) $code='';
  /* Approved partner discount: explicit, capped, and separately promotion-gated. */
  $ambPct=function_exists('partner_friend_discount_percent') ? partner_friend_discount_percent() : 0;
  if($retailBag && !empty($_SESSION['mref']) && $ambPct>0 && function_exists('partner_profile_for_candidate') && partner_profile_for_candidate($_SESSION['mref'])){ $ambDisc=round(max(0,$net-$bundleNet)*$ambPct/100,$dp);
    $ambCut=$planShop ? plan_line_cuts($items,$lineNet,$lineFloor,(float)$ambPct,true,$dp) : []; if($planShop) $ambDisc=round(array_sum($ambCut),$dp);
    if($ambDisc>$disc){ $disc=$ambDisc; $lineCut=$ambCut; $code='FRIEND'.$ambPct; $discOnPacks=true; $codeNote=''; } }
  /* What the shopper pays for the products: after every saving and code, before delivery and tax. Free shipping is
     measured on this one figure, and the bag, the drawer and checkout read it from here (audit 2026-11-12, #100). */
  $paid=max(0,$net-$disc);
  /* Delivery: by zone (ZIP, state or city) where the country has zones, else the country's flat rate; a dollar country
     with none set keeps the environment rate. The destination is what was typed on the page, else what the shopper last
     entered at checkout. */
  $dest=['state'=>trim((string)$state),'zip'=>trim((string)$zip),'city'=>trim((string)$city)];
  if($dest['state']===''&&$dest['zip']===''&&$dest['city']===''&&function_exists('shipping_session_destination')) $dest=shipping_session_destination();
  $shipInfo=function_exists('shipping_for_destination') ? shipping_for_destination($country,$paid,(int)array_sum(array_column($items,'qty')),$dest) : null;
  if($shipInfo!==null){ $ship=(float)$shipInfo['amount']; $freeOver=(float)($shipInfo['free_over']??0); }
  else {
    $ship=pricing_shipping_for($country,$paid);
    if($ship===null) $ship=pricing_country_uses_env_shipping($country) ? shipping_for_subtotal($paid) : 0.0;
    $freeOver=(float)(pricing_free_shipping_threshold($country) ?? 0);
  }
  if($freeShipCode) $ship=0;
  /* The country's VAT, else (dollar orders only) the home-state sales tax from the environment. */
  $vatRate=pricing_vat_rate($country);
  if($vatRate>0){ $taxRate=$vatRate; $taxState='VAT'; $taxLabel='VAT'; }
  else{ $taxRate=$currency==='USD' ? tax_rate_for($state) : 0.0; $taxState=strtoupper(trim((string)$state)); $taxLabel='Sales tax'; }
  $tax=$taxRate>0 ? round($paid*$taxRate/100,$dp) : 0.0;
  $ship=round((float)$ship,$dp);
  $grand=round($paid+$ship+$tax,$dp);
  $commissionable=round($paid,2);
  /* Each line keeps what was paid for it. A pack is reduced only by a discount that was taken on packs (the friend
     discount, a general code), never by Mix & save or a first-order code on the bottles beside it; the single bottles
     share the rest in proportion, as before. Volume follows the money the same way (Smartship keeps its own price
     channel and full BV), so a pack's PV is not cut by a saving on another line. */
  $discBase=$net-$bundleNet;   /* what a code or the friend discount was taken on: everything but bundles */
  $packPaid=max(0,round($packNet-(($discOnPacks && $discBase>0) ? $disc*$packNet/$discBase : 0),2));
  $packPaidC=min($packPaid,$commissionable); $bundlePaid=min(max(0,round($bundleNet,2)),max(0,round($commissionable-$packPaidC,2)));
  $paidBy=['pack'=>$packPaidC,'bundle'=>$bundlePaid,'bottle'=>max(0,round($commissionable-$packPaidC-$bundlePaid,2))];
  $group=static fn(array $item): string => !empty($item['is_pack']) ? 'pack' : (!empty($item['is_bundle']) ? 'bundle' : 'bottle');
  $gross=['pack'=>0.0,'bundle'=>0.0,'bottle'=>0.0]; $lines=['pack'=>0,'bundle'=>0,'bottle'=>0];
  foreach($items as $item){ $g=$group($item); $gross[$g]+=(float)$item['line']; $lines[$g]++; }
  /* a pack's points are the pack PV set on it: Mix & save on its bottles does not cut them (only a discount taken on packs does) */
  $bvBase=['pack'=>$gross['pack']-$packOwn,'bundle'=>$gross['bundle'],'bottle'=>$gross['bottle']-$sav];   /* a bundle's BV follows its price: a Mix & save top-up on it cuts its BV in step (its unit BV already holds its own offer) */ $seen=['pack'=>0,'bundle'=>0,'bottle'=>0]; $given=['pack'=>0.0,'bundle'=>0.0,'bottle'=>0.0];
  foreach($items as &$item){
    $g=$group($item); $seen[$g]++;
    $itemNet=$seen[$g]===$lines[$g]
      ? round($paidBy[$g]-$given[$g],2)
      : round($gross[$g]>0 ? $paidBy[$g]*((float)$item['line']/$gross[$g]) : 0,2);
    $item['net_line_sales']=max(0,$itemNet); $given[$g]+=max(0,$itemNet);
    $bvScale=$bvBase[$g]>0 ? min(1.0,$paidBy[$g]/$bvBase[$g]) : 1.0;
    if($bvScale<1.0 && !$planShop) $item['line_bv']=round((float)$item['line_bv']*$bvScale,4);
  }
  unset($item);
  /* under the Reward Plan every line carries exactly what was paid for it, and its points are never cut */
  if($planShop) foreach($items as $i=>$item) $items[$i]['net_line_sales']=max(0,round($lineNet[$i]-($lineCut[$i]??0),2));
  $commissionableBv=round(array_sum(array_column($items,'line_bv')),4);
  $orderChannel=($items && $allSub) ? $subChannel : $baseChannel;
  return ['items'=>$items,'subtotal'=>$sub,'commissionable_subtotal'=>$commissionable,'commissionable_bv'=>$commissionableBv,'savings'=>$sav,'qty_savings'=>$qsav,'discount'=>$disc,'shipping'=>$ship,'shipping_zone'=>(string)($shipInfo['zone']??''),'shipping_estimated'=>(bool)($shipInfo['estimated']??false),'shipping_unmatched'=>(bool)($shipInfo['unmatched']??false),'shipping_eta'=>(string)($shipInfo['eta']??''),'tax'=>$tax,'tax_state'=>($tax>0?$taxState:''),'tax_label'=>$taxLabel,'vat_rate'=>$vatRate,'total'=>$grand,'is_subscription'=>!empty($subs)?1:0,'code'=>$code,
    'currency'=>$currency,'country_code'=>$countryCode,'sales_rate'=>$salesRate,'commission_rate'=>$commissionRate,'price_channel'=>$orderChannel,
    /* for the pages that explain the numbers: what is paid for the products (the free-shipping figure), the level that
       ships free for this address (0 = none), and the Mix & save count (single bottles, and those plus pack bottles) */
    'products_total'=>$commissionable,'free_shipping_over'=>$freeOver,'mix_units'=>$mixUnits,'mix_loose_units'=>$mixLoose,'mix_pct'=>$routinePct,'has_pack'=>$packSeen?1:0,'code_note'=>$codeNote];
}

/* ---------- The checkout quote: one set of numbers for the summary, the button and the charge ---------- */

/* cart_compute() for a destination, as checkout charges it: an order collected from a stockist carries no delivery
   charge. The checkout page, each re-quote, the order it places and the PayPal order all take their total from here,
   so the amount on the button cannot differ from the amount charged (go-live audit 2026-11-12, payments #2). */
function checkout_quote(array $dest, bool $pickup=false): array {
  $t=cart_compute((string)($dest['state']??''),(string)($dest['zip']??''),(string)($dest['city']??''));
  if($pickup){
    if((float)($t['shipping']??0)>0){ $t['total']=round((float)$t['total']-(float)$t['shipping'],2); $t['shipping']=0.0; }
    $t['shipping_unmatched']=false;
  }
  return $t;
}

/* Is the total on the page only an estimate? Delivery is an estimate until the shopper's state is known: before that
   the price is the "rest of the country" rate. Once the state is in, the price for that address is the price charged,
   whichever zone it falls in. A pickup order has no delivery charge to estimate. */
function checkout_quote_is_estimate(array $t, array $dest, bool $pickup=false): bool {
  return !$pickup && !empty($t['shipping_estimated']) && trim((string)($dest['state']??''))==='';
}

/* A posted amount as whole minor units, or null when it is not a plain amount ("46.00"). */
function checkout_amount_minor($value): ?int {
  if(!is_string($value) && !is_int($value) && !is_float($value)) return null;
  $value=trim((string)$value);
  if(!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/',$value)) return null;
  return (int)round((float)$value*100);
}

/* The order must cost what the page showed. $shownTotal and $shownShipping are the figures the page posted back with
   the form (plain decimals). Returns '' when the total computed now is the same, else plain words saying that it
   changed and why; the caller then places no order and starts no payment, and shows the page again with the new
   total. A form that posted no total is out of date and is treated as changed. $again names the button to press. */
function checkout_total_changed($shownTotal, $shownShipping, array $t, string $destinationName='', bool $pickup=false, string $again='place your order'): string {
  $currency=strtoupper((string)($t['currency']??'')); if(!preg_match('/^[A-Z]{3}$/',$currency)) $currency='USD';
  $money=static function($amount) use ($currency){ return money_in((float)$amount,$currency); };
  $total=(int)round((float)($t['total']??0)*100); $shipping=(int)round((float)($t['shipping']??0)*100);
  $shown=checkout_amount_minor($shownTotal);
  $tail=' Nothing was ordered or charged. Check the total, then '.$again.'.';
  if($shown===null) return 'This page was out of date, so your total was worked out again: it is '.$money($total/100).'.'.$tail;
  if($shown===$total) return '';
  $shownShip=checkout_amount_minor($shownShipping);
  $destinationName=trim($destinationName);
  if($shownShip!==null && $shownShip!==$shipping){
    if($pickup) $why='there is no delivery charge when you pick up your order';
    elseif($shipping===0) $why='delivery'.($destinationName!==''?' to '.$destinationName:'').' is free';
    else $why='delivery'.($destinationName!==''?' to '.$destinationName:'').' costs '.$money($shipping/100);
  } else $why='the items or prices in your bag changed after this page loaded';
  return 'Your total changed from '.$money($shown/100).' to '.$money($total/100).' because '.$why.'.'.$tail;
}

/* ---------- One order per Place order click ----------
   The checkout form carries a one-time token. The first request to arrive with it claims a row in
   m_checkout_submissions (the primary key makes the claim atomic; sessions here take no lock) and, once the order
   exists, records where the shopper goes next. A second request with the same token (a double click, a resubmitted
   page) creates nothing and is sent to the same place (go-live audit 2026-11-12, payments #6). A new page load gets a
   new token, so a shopper's next order is a new order. */
function checkout_token_new(): string { return bin2hex(random_bytes(16)); }

/* The stored key for a form token. It is derived from the session's own secret too, so a token copied into another
   session finds nothing. '' when the token is not one this site issues. */
function checkout_submission_key(string $token, string $sessionSecret): string {
  if(!preg_match('/^[a-f0-9]{32}$/',$token) || $sessionSecret==='') return '';
  return hash('sha256','checkout-submission|'.$sessionSecret.'|'.$token);
}

/* 'claimed': this request places the order. 'duplicate': another request holds the token. 'unavailable': the table
   is not there or the database refused, and the order goes ahead as it did before tokens existed. */
function checkout_submission_claim($db, string $key): string {
  if(!$db || !preg_match('/^[a-f0-9]{64}$/',$key)) return 'unavailable';
  try {
    $st=mysqli_prepare($db,'INSERT IGNORE INTO m_checkout_submissions (token_key) VALUES (?)');
    if(!$st) return 'unavailable';
    mysqli_stmt_bind_param($st,'s',$key);
    if(!mysqli_stmt_execute($st)) return 'unavailable';
    $claimed=mysqli_stmt_affected_rows($st)===1;
    if($claimed) @mysqli_query($db,'DELETE FROM m_checkout_submissions WHERE created_at < NOW() - INTERVAL 2 DAY LIMIT 50');
    return $claimed ? 'claimed' : 'duplicate';
  } catch (Throwable $error) {
    return 'unavailable';
  }
}

/* The row for a token key, or null when there is none (or it could not be read). */
function checkout_submission_get($db, string $key): ?array {
  if(!$db || !preg_match('/^[a-f0-9]{64}$/',$key)) return null;
  try {
    $st=mysqli_prepare($db,'SELECT status,result_kind,result_ref,result_url FROM m_checkout_submissions WHERE token_key=? LIMIT 1');
    if(!$st) return null;
    mysqli_stmt_bind_param($st,'s',$key);
    if(!mysqli_stmt_execute($st)) return null;
    $result=mysqli_stmt_get_result($st);
    return $result ? (mysqli_fetch_assoc($result) ?: null) : null;
  } catch (Throwable $error) {
    return null;
  }
}

/* The order exists: record where the shopper goes ($kind 'order' with the order ref, or 'paystack' with the payment
   reference and Paystack's own payment page). */
function checkout_submission_finish($db, string $key, string $kind, string $ref, string $url=''): bool {
  if(!$db || !preg_match('/^[a-f0-9]{64}$/',$key) || !in_array($kind,['order','paystack'],true)) return false;
  try {
    $st=mysqli_prepare($db,"UPDATE m_checkout_submissions SET status='done',result_kind=?,result_ref=?,result_url=?,finished_at=NOW() WHERE token_key=? AND status='started'");
    if(!$st) return false;
    $ref=substr($ref,0,64); $url=substr($url,0,500);
    mysqli_stmt_bind_param($st,'ssss',$kind,$ref,$url,$key);
    return mysqli_stmt_execute($st) && mysqli_stmt_affected_rows($st)===1;
  } catch (Throwable $error) {
    return false;
  }
}

/* Nothing was ordered (the attempt failed): give the token back so the shopper can try again with the same page. */
function checkout_submission_release($db, string $key): void {
  if(!$db || !preg_match('/^[a-f0-9]{64}$/',$key)) return;
  try {
    $st=mysqli_prepare($db,"DELETE FROM m_checkout_submissions WHERE token_key=? AND status='started'");
    if($st){ mysqli_stmt_bind_param($st,'s',$key); mysqli_stmt_execute($st); }
  } catch (Throwable $error) { /* the row ages out */ }
}

/* Wait for the request that holds the token. Returns its row once it is done, null when it gave the token back
   (nothing was ordered), or the row still marked 'started' when it has not finished within $seconds. */
function checkout_submission_wait($db, string $key, float $seconds=20.0): ?array {
  $deadline=microtime(true)+max(0.0,$seconds);
  do {
    $row=checkout_submission_get($db,$key);
    if($row===null || (string)$row['status']==='done') return $row;
    usleep(200000);
  } while(microtime(true)<$deadline);
  return $row;
}

/* ---------- The shopper's details, checked before anything is ordered ----------
   Lengths are counted in characters, never bytes. Cutting by bytes split accented letters, emoji and the curly
   apostrophe phones type, and the broken text then stopped the order from saving with only "please try again"
   (go-live audit 2026-11-12, #71, #133, #134). A field that is too long is refused with a message that names it,
   before any order or payment starts; nothing is cut silently. */

/* Longest value each checkout field may hold, in characters (what the orders and address tables store). */
function checkout_field_limits(): array {
  return ['email'=>190,'fname'=>90,'lname'=>90,'address'=>190,'city'=>120,'state'=>80,'zip'=>20,'phone'=>30];
}

/* '' when every posted field fits and is readable text, else one sentence naming the first field that is not. */
function checkout_fields_error(array $in): string {
  $labels=['email'=>'email address','fname'=>'first name','lname'=>'last name','address'=>'address','city'=>'city','state'=>'state','zip'=>'ZIP or postal code','phone'=>'phone number'];
  foreach(checkout_field_limits() as $field=>$max){
    $value=$in[$field]??'';
    if(!is_string($value)) return 'Please type your '.$labels[$field].' again.';
    $value=trim($value);
    if($value==='') continue;
    if(!mb_check_encoding($value,'UTF-8')) return 'Your '.$labels[$field].' has characters we could not read. Please type it again.';
    $length=mb_strlen($value,'UTF-8');
    if($length>$max) return 'Your '.$labels[$field].' is too long: it has '.$length.' characters and the most we can take is '.$max.'. Please shorten it.';
  }
  return '';
}

/* Text cut to $max characters without ever splitting one. */
function text_cut(string $value, int $max): string {
  return mb_substr(mb_scrub($value,'UTF-8'),0,max(0,$max),'UTF-8');
}

/* The one-line address saved on an order: the street line, then city, state, postal code and country. The city,
   state and country are always all there; if anything has to give, it is the end of the street line. */
function checkout_address_line(string $line1, string $city, string $state, string $zip, string $country=''): string {
  $tail=trim(text_cut(trim($city),120).' '.text_cut(trim($state),80).' '.text_cut(trim($zip),20));
  if(trim($country)!=='') $tail=trim($tail.', '.text_cut(trim($country),60),', ');
  $line1=text_cut(trim($line1),min(190,max(0,1000-mb_strlen($tail,'UTF-8')-2)));
  return trim($line1.', '.$tail,', ');
}

/* Admin > Orders can correct an order's delivery address (the old admin's edit address, owner 2026-12-18) until the
   parcel ships or a stockist hands it over, and never on a closed order. '' while it can, else the line staff see.
   An order keeps one address (m_orders.address); there is no separate billing address to correct. */
function order_address_blocker(array $order): string {
  $status=(string)($order['status']??'');
  if(trim((string)($order['fulfillment_stockist_id']??''))!=='') return 'A stockist has handed this order over, so its address can no longer be changed.';
  if(in_array((string)($order['fulfillment_stage']??''),['shipped','out_for_delivery','delivered','returned'],true)) return 'This order has left the warehouse, so its address can no longer be changed.';
  if((string)($order['payment_status']??'')==='refunded') return 'This order was refunded, so its address can no longer be changed.';
  if(!in_array($status,['reserved','paid','processing'],true)) return 'This order is '.strtolower(order_status_label($status)).', so its address can no longer be changed.';
  return '';
}

/* Save a corrected delivery address: street, city, state and postal code, checked the way checkout checks them, in the
   order's own country, refused (as checkout refuses it) when no delivery zone covers a courier order's new address.
   The price is not worked out again. The old and new address go to the audit trail with the
   reason, in the same transaction. Returns ['ok'=>bool,'message'=>string]. */
function order_address_correct(mysqli $db, int $orderId, array $in, string $operator, string $reason): array {
  $operator=substr(trim($operator),0,110); $reason=trim($reason);
  if($orderId<=0 || $operator==='') return ['ok'=>false,'message'=>'Order not found.'];
  if(strlen($reason)<3) return ['ok'=>false,'message'=>'Give a reason for the change.'];
  $fields=[];
  foreach(['address','city','state','zip'] as $field) $fields[$field]=is_string($in[$field]??'') ? (string)($in[$field]??'') : null;
  if(($fieldError=checkout_fields_error($fields))!=='') return ['ok'=>false,'message'=>$fieldError];
  $line1=trim((string)$fields['address']); $city=trim((string)$fields['city']); $state=trim((string)$fields['state']); $zip=trim((string)$fields['zip']);
  if($line1==='' || $city==='' || $state==='') return ['ok'=>false,'message'=>'Enter the street address, city and state.'];
  if(!function_exists('checkout_states_for')) require_once __DIR__.'/payments.php';
  if(!$db->begin_transaction()) return ['ok'=>false,'message'=>'Could not start the change.'];
  try{
    $lock=$db->prepare('SELECT id,status,payment_status,fulfillment_location,fulfillment_stage,fulfillment_stockist_id,country_code,ship_country,ship_state,address FROM m_orders WHERE id=? LIMIT 1 FOR UPDATE');
    if(!$lock) throw new RuntimeException('Order not found.');
    $lock->bind_param('i',$orderId); $lock->execute();
    $order=$lock->get_result()->fetch_assoc();
    if(!$order) throw new RuntimeException('Order not found.');
    if(($blocker=order_address_blocker($order))!=='') throw new RuntimeException($blocker);
    $countryCode=strtoupper((string)($order['country_code']?:$order['ship_country']));
    if($countryCode==='US' && ($code=shipping_us_state_code($state))!=='') $state=$code;
    $states=checkout_states_for($countryCode);
    if($states && !in_array($state,$states,true)) throw new RuntimeException('Choose the state from the list.');
    if($countryCode==='US' && $zip==='') throw new RuntimeException('Enter the ZIP code.');
    if(!str_starts_with((string)$order['fulfillment_location'],'stockist:') && function_exists('shipping_zone_for') && shipping_zones_for($countryCode) && !shipping_zone_for($countryCode,['state'=>$state,'zip'=>$zip,'city'=>$city])) throw new RuntimeException('We do not deliver to that address yet. Check the state and ZIP code.');
    $country=function_exists('country_get') ? country_get($countryCode) : null;
    $address=checkout_address_line($line1,$city,$state,$zip,(string)($country['name']??''));
    $old=['address'=>(string)$order['address'],'state'=>(string)$order['ship_state']];
    $new=['address'=>$address,'state'=>text_cut($state,80)];
    if($old===$new) throw new RuntimeException('Nothing was changed. That is the address already on the order.');
    $update=$db->prepare('UPDATE m_orders SET address=?,ship_state=?,row_version=row_version+1 WHERE id=?');
    if(!$update) throw new RuntimeException('The address could not be saved. Nothing was changed.');
    $update->bind_param('ssi',$new['address'],$new['state'],$orderId);
    if(!$update->execute() || $update->affected_rows!==1) throw new RuntimeException('The address could not be saved. Nothing was changed.');
    if(!settings_audit_record($db,'order.'.$orderId.'.address',$old,$new,$operator,$reason)) throw new RuntimeException('The change could not be recorded, so it was not saved.');
    if(!$db->commit()) throw new RuntimeException('The address could not be saved. Nothing was changed.');
  }catch(Throwable $e){
    @$db->rollback();
    return ['ok'=>false,'message'=>$e instanceof mysqli_sql_exception ? 'The address could not be saved. Nothing was changed.' : $e->getMessage()];
  }
  return ['ok'=>true,'message'=>'Address saved. If a shipping label was printed, print it again.'];
}

/* The Brand Partner credited with a retail customer's order (m_orders.compensation_sponsor_id).
   Partner purchases are credited through the sponsor tree instead, so they carry none here. */
function order_compensation_sponsor(array $o, string $email, string $userId, string $personRef, string $channel): string {
  $explicit=substr(trim((string)($o['compensation_sponsor_id']??'')),0,110);
  if($explicit!=='') return $explicit;
  if($personRef!=='' || !in_array($channel,['retail','customer_smartship'],true)) return '';
  customer_sponsor_attach($email,$userId);
  $owner=customer_sponsor_for($email,$userId);
  if($owner!==null && $owner!=='') return $owner;
  /* A referral captured into the session's mref before checkout still counts when it is an active member ID. */
  $legacy=trim((string)($o['ambassador_ref']??''));
  if($legacy!=='' && strcasecmp($legacy,$userId)!==0 && !pricing_identity_is_partner($email,$userId)){
    $member=pricing_member_lookup($legacy);
    if($member!==null) return $member;
  }
  return '';
}

/* Insert an order inside an existing transaction. No external side effects. */
function order_insert($l, $o, $ref){
  if (!$l || !is_array($o)) return null;
  $ref = strtoupper(trim((string)$ref));
  if (!preg_match('/^UP-[A-F0-9]{8}$/', $ref)) return null;
  $uid=(string)($o['user_id']??''); $em=strtolower(trim($o['email'])); $nm=(string)($o['name']??''); $ph=(string)($o['phone']??''); $ad=(string)($o['address']??'');
  if (!filter_var($em, FILTER_VALIDATE_EMAIL)) return null;
  /* Currency, country, both rates and the channel are frozen on the order here. */
  try { $ctx = pricing_order_context($o); } catch (Throwable $error) { return null; }
  $currency=$ctx['currency']; $countryCode=$ctx['country_code']; $salesRate=(float)$ctx['sales_rate']; $commissionRate=(float)$ctx['commission_rate']; $channel=$ctx['price_channel'];
  $sub=(float)$o['subtotal']; $commissionable=max(0,(float)($o['commissionable_subtotal']??($sub-(float)($o['discount']??0))));
  $commissionableBv=max(0,(float)($o['commissionable_bv']??0));
  /* PV follows the program: an order in a country without the Brand Partner program stores 0 PV, on the order and on
     every line. The commission engine already counts it as 0 when the order is paid (go-live audit 2026-11-12, #59, #77). */
  $pvCounts=!function_exists('country_pv_counts') || country_pv_counts($countryCode);
  if(!$pvCounts) $commissionableBv=0.0;
  $personRef=(string)($o['purchaser_person_ref']??'');
  $sponsorId=order_compensation_sponsor($o,$em,$uid,$personRef,$channel);
  $dis=(float)($o['discount']??0); $shp=(float)($o['shipping']??0); $tax=(float)($o['tax']??0); $txs=(string)($o['tax_state']??''); $tot=(float)$o['total'];
  $code=(string)($o['code']??''); $isSub=(int)($o['is_subscription']??0); $src=(string)($o['source']??'web');
  $status=(string)($o['status']??'reserved');
  if (!in_array($status, ['reserved','paid'], true)) return null;
  $st=mysqli_prepare($l,"insert into m_orders (ref,user_id,purchaser_person_ref,compensation_sponsor_id,email,name,phone,address,subtotal,commissionable_subtotal,commissionable_bv,discount,shipping,tax,tax_state,total,currency,country_code,sales_rate,commission_rate,price_channel,code,is_subscription,source,status) values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
  if (!$st) return null;
  mysqli_stmt_bind_param($st,'ssssssssddddddsdssddssiss',$ref,$uid,$personRef,$sponsorId,$em,$nm,$ph,$ad,$sub,$commissionable,$commissionableBv,$dis,$shp,$tax,$txs,$tot,$currency,$countryCode,$salesRate,$commissionRate,$channel,$code,$isSub,$src,$status);
  if(!mysqli_stmt_execute($st)) return null;
  $oid=mysqli_insert_id($l);
  foreach(($o['items']??[]) as $it){
    $pid=(int)($it['product_id']??0); $inm=(string)($it['name']??''); $q=(int)($it['qty']??1); $pr=(float)($it['price']??0); $is=(int)($it['sub']??0);
    $unitBv=max(0,(float)($it['unit_bv']??0)); $lineBv=max(0,(float)($it['line_bv']??($unitBv*$q))); $netLine=max(0,(float)($it['net_line_sales']??($pr*$q)));
    if(!$pvCounts){ $unitBv=0.0; $lineBv=0.0; }
    $isPack=!empty($it['is_pack'])?1:0; $lineChannel=(string)($it['price_channel']??$channel);
    if(!in_array($lineChannel, pricing_channels(), true)) $lineChannel=$channel;
    if ($pid <= 0 || $q <= 0 || $q > 100 || $pr < 0) return null;
    $is2=mysqli_prepare($l,"insert into m_order_items (order_id,product_id,name,qty,price,unit_bv,line_bv,net_line_sales,is_sub,is_pack,price_channel) values (?,?,?,?,?,?,?,?,?,?,?)");
    if (!$is2) return null;
    mysqli_stmt_bind_param($is2,'iisiddddiis',$oid,$pid,$inm,$q,$pr,$unitBv,$lineBv,$netLine,$is,$isPack,$lineChannel);
    if(!mysqli_stmt_execute($is2)) return null;
  }
  /* A paid order credited to the customer's owner locks the ownership (first paid order). */
  if ($status === 'paid' && $sponsorId !== '' && $personRef === '') {
    try { customer_sponsor_lock($l, $em, $ref); } catch (Throwable $error) { /* customer_sponsor_for() locks lazily */ }
  }
  /* Persist first-touch marketing attribution onto the order (which channel earned this sale). */
  $a = is_array($o['attribution']??null)
    ? $o['attribution']
    : (function_exists('attribution') ? attribution() : []);
  if ($a) {
    $us=(string)($a['source']??''); $um=(string)($a['medium']??''); $uc=(string)($a['campaign']??'');
    $uco=(string)($a['content']??''); $ut=(string)($a['term']??''); $rf=(string)($a['referrer']??''); $ld=(string)($a['landing']??'');
    $ua=mysqli_prepare($l,"update m_orders set utm_source=?,utm_medium=?,utm_campaign=?,utm_content=?,utm_term=?,referrer=?,landing=? where id=?");
    if($ua){ mysqli_stmt_bind_param($ua,'sssssssi',$us,$um,$uc,$uco,$ut,$rf,$ld,$oid); @mysqli_stmt_execute($ua); }
    /* and the ad click ids of that first touch (fbclid, gclid, gbraid, wbraid, ttclid, msclkid), in their own columns */
    if (function_exists('attribution_save_click_ids')) attribution_save_click_ids($l, 'm_orders', 'id', (int)$oid, $a);
  }
  /* Smartship lines start a Smartship only once the order is paid (smartship_start_from_order). */

  return ['id'=>$oid,'ref'=>$ref,'currency'=>$currency,'sales_rate'=>$salesRate];
}

function order_post_create($o, $order){
  if (!$order || empty($order['ref'])) return;
  /* Record the pending entitlement only after the order transaction commits. */
  @include_once __DIR__.'/commission.php';
  if (function_exists('commission_record')) {
    @commission_record([
      'ref'=>$order['ref'],
      'user_id'=>(string)($o['user_id']??''),
      'email'=>strtolower(trim((string)($o['email']??''))),
      /* Partner-program commission is in US dollars: convert at the order's frozen sales rate. */
      'subtotal'=>round((float)($o['subtotal']??0)/max(0.0001,(float)($order['sales_rate']??1)),2),
      'referrer_id'=>(string)($o['ambassador_ref']??''),
    ], false);
  }
  @include_once __DIR__.'/partners.php';
  if (function_exists('partner_attach_order')) @partner_attach_order($order['ref']);
}

/* $o: email,name,phone,address,user_id,items[{product_id,name,qty,price,sub,line}],
   subtotal,discount,shipping,total,code,is_subscription,source */
function create_order($o){
  $l = orders_db(); if (!$l) return null;
  $ref = (string)($o['ref']??order_ref());
  if (!mysqli_begin_transaction($l)) return null;
  try {
    $order = order_insert($l, $o, $ref);
    if (!$order) throw new RuntimeException('order_insert_failed');
    if (!mysqli_commit($l)) throw new RuntimeException('order_commit_failed');
  } catch (Throwable $error) {
    @mysqli_rollback($l);
    return null;
  }
  order_post_create($o, $order);
  return $order;
}

/* $paid=true => a real confirmed/paid order. $paid=false => a reserved (not-yet-charged)
   order, e.g. the pre-PayPal reserve path — never call it "confirmed" or a "receipt". */
/* Decrement product stock for a PAID order — exactly once (m_orders.stock_applied guard).
   Never lets qty go below 0. Call whenever an order transitions to paid. */
function inventory_apply($ref){
  $l = orders_db(); if (!$l) return false;
  $ref = trim((string)$ref); if ($ref === '') return false;
  if (!mysqli_begin_transaction($l)) return false;
  try {
    $lock = mysqli_prepare($l, "SELECT id,status,stock_applied FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE");
    if (!$lock) throw new RuntimeException('inventory_order_prepare');
    mysqli_stmt_bind_param($lock, 's', $ref);
    if (!mysqli_stmt_execute($lock)) throw new RuntimeException('inventory_order_lock');
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
    if (!$order || !in_array($order['status'], ['paid','processing','shipped','out_for_delivery','delivered'], true) || (int)$order['stock_applied'] === 1) {
      mysqli_rollback($l);
      return false;
    }
    $items = mysqli_prepare($l, "SELECT product_id,qty FROM m_order_items WHERE order_id=? ORDER BY id FOR UPDATE");
    $oid = (int)$order['id'];
    mysqli_stmt_bind_param($items, 'i', $oid);
    if (!mysqli_stmt_execute($items)) throw new RuntimeException('inventory_items_lock');
    $result = mysqli_stmt_get_result($items);
    while ($row = mysqli_fetch_assoc($result)) {
      $pid=(int)$row['product_id']; $qty=(int)$row['qty'];
      if ($pid <= 0 || $qty <= 0) throw new RuntimeException('inventory_item_invalid');
      $update = mysqli_prepare($l, "UPDATE eshop_products SET qty=GREATEST(0,CAST(qty AS SIGNED)-?) WHERE product_id=?");
      mysqli_stmt_bind_param($update, 'ii', $qty, $pid);
      if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) < 1) {
        throw new RuntimeException('inventory_product_missing');
      }
    }
    $claim = mysqli_prepare($l, "UPDATE m_orders SET stock_applied=1,row_version=row_version+1 WHERE id=? AND stock_applied=0");
    mysqli_stmt_bind_param($claim, 'i', $oid);
    if (!mysqli_stmt_execute($claim) || mysqli_stmt_affected_rows($claim) !== 1) {
      throw new RuntimeException('inventory_claim_failed');
    }
    mysqli_commit($l);
    return true;
  } catch (Throwable $error) {
    @mysqli_rollback($l);
    return false;
  }
}

/* Restore inventory inside the caller's transaction. The order row must already
   be locked when this is called from payment reconciliation. */
function inventory_restock_tx(mysqli $l, array $order): void {
  if ((int)($order['stock_applied'] ?? 0) !== 1) {
    throw new RuntimeException('restock_stock_not_applied');
  }
  if ((int)($order['stock_reversed'] ?? 0) === 1) return;

  $oid = (int)($order['id'] ?? 0);
  if ($oid <= 0) throw new RuntimeException('restock_order_invalid');
  $items = mysqli_prepare($l, 'SELECT product_id,qty FROM m_order_items WHERE order_id=? ORDER BY id FOR UPDATE');
  if (!$items) throw new RuntimeException('restock_items_prepare');
  mysqli_stmt_bind_param($items, 'i', $oid);
  if (!mysqli_stmt_execute($items)) throw new RuntimeException('restock_items_lock');
  $rows = mysqli_stmt_get_result($items);
  $itemCount = 0; $lines = [];
  while ($row = mysqli_fetch_assoc($rows)) { $lines[(int)$row['product_id']] = ($lines[(int)$row['product_id']] ?? 0) + (int)$row['qty']; }
  if (function_exists('pack_expand_map')) $lines = pack_expand_map($lines);   /* a refunded pack puts its bottles back */
  foreach ($lines as $productId => $qty) {
    if ($productId <= 0 || $qty <= 0) throw new RuntimeException('restock_item_invalid');
    $restore = mysqli_prepare($l, 'UPDATE eshop_products SET qty=CAST(qty AS SIGNED)+? WHERE product_id=?');
    if (!$restore) throw new RuntimeException('restock_product_prepare');
    mysqli_stmt_bind_param($restore, 'ii', $qty, $productId);
    if (!mysqli_stmt_execute($restore) || mysqli_stmt_affected_rows($restore) !== 1) {
      throw new RuntimeException('restock_product_missing');
    }
    if (function_exists('stock_movement_log_tx')) stock_movement_log_tx($l, $productId, $qty, 'refund_restock', 'system:refund', (string)($order['ref'] ?? ''));
    $itemCount++;
  }
  if ($itemCount < 1) throw new RuntimeException('restock_items_missing');
  $mark = mysqli_prepare($l, 'UPDATE m_orders SET stock_reversed=1,row_version=row_version+1 WHERE id=? AND stock_reversed=0');
  if (!$mark) throw new RuntimeException('restock_mark_prepare');
  mysqli_stmt_bind_param($mark, 'i', $oid);
  if (!mysqli_stmt_execute($mark) || mysqli_stmt_affected_rows($mark) !== 1) {
    throw new RuntimeException('restock_mark_failed');
  }
}

/* Restore inventory exactly once after a fully refunded/reversed paid order. */
function inventory_restock($ref){
  $l = orders_db(); if (!$l) return false;
  $ref = trim((string)$ref); if ($ref === '') return false;
  if (!mysqli_begin_transaction($l)) return false;
  try {
    $lock = mysqli_prepare($l, "SELECT id,stock_applied,stock_reversed FROM m_orders WHERE ref=? LIMIT 1 FOR UPDATE");
    if (!$lock) throw new RuntimeException('restock_order_prepare');
    mysqli_stmt_bind_param($lock, 's', $ref);
    if (!mysqli_stmt_execute($lock)) throw new RuntimeException('restock_order_lock');
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($lock));
    if (!$order || (int)$order['stock_applied'] !== 1 || (int)$order['stock_reversed'] === 1) {
      mysqli_rollback($l);
      return false;
    }
    inventory_restock_tx($l, $order);
    if (!mysqli_commit($l)) throw new RuntimeException('restock_commit_failed');
    return true;
  } catch (Throwable $error) {
    @mysqli_rollback($l);
    return false;
  }
}

/* The currency an order was placed in: the caller's totals when they carry it, else the
   frozen order row, else US dollars. */
function order_currency_for($ref, $t=[]){
  $currency=strtoupper(trim((string)(is_array($t)?($t['currency']??''):'')));
  if($currency==='' && ($l=orders_db())){
    $st=mysqli_prepare($l,'SELECT currency FROM m_orders WHERE ref=? LIMIT 1');
    if($st){ $r=(string)$ref; mysqli_stmt_bind_param($st,'s',$r); if(mysqli_stmt_execute($st)){ $row=mysqli_fetch_assoc(mysqli_stmt_get_result($st)); $currency=strtoupper((string)($row['currency']??'')); } }
  }
  return preg_match('/^[A-Z]{3}$/',$currency) ? $currency : 'USD';
}

function queue_order_confirmation($email,$name,$ref,$items,$t,$paid=true,$dedupe=null){
  $currency=order_currency_for($ref,$t);
  $m=function($amount)use($currency){ return money_in((float)$amount,$currency); };
  $minus="\u{2212}";
  $lines=[];
  foreach($items as $it){ $lines[]=['name'=>(string)$it['name'],'qty'=>(int)$it['qty'],'amount'=>(float)$it['line'],'smartship'=>!empty($it['sub'])]; }
  $code=strtoupper(trim((string)($t['code']??'')));
  $rows=[['label'=>'Subtotal','value'=>$m($t['subtotal'])]];
  if(($t['savings']??0)>0) $rows[]=['label'=>'Smartship saving','value'=>$minus.$m($t['savings'])];
  if(($t['qty_savings']??0)>0) $rows[]=['label'=>'Mix & save','value'=>$minus.$m($t['qty_savings'])];
  if(($t['discount']??0)>0) $rows[]=['label'=>'Discount'.($code!==''?' ('.$code.')':''),'value'=>$minus.$m($t['discount'])];
  $rows[]=['label'=>'Shipping','value'=>((float)$t['shipping']==0.0?'Free':$m($t['shipping']))];
  if(($t['tax']??0)>0) $rows[]=['label'=>((($t['tax_state']??'')==='VAT')?'VAT':'Sales tax'.(!empty($t['tax_state'])?' ('.$t['tax_state'].')':'')),'value'=>$m($t['tax'])];
  $rows[]=['label'=>'Total','value'=>$m($t['total']),'total'=>true];
  $eta=function_exists('email_order_eta')?email_order_eta((string)$ref,is_array($t)?$t:[]):'';
  /* Checkout creates no account, so "view your order" opens the signed order-status page (m/inc/order_mail.php), not the sign-in page. */
  $statusUrl = function_exists('order_status_url') ? order_status_url((string)$ref) : app_url().'/m/account.php';
  $receipt = ($paid && function_exists('notify_doc_link')) ? notify_doc_link('receipt', (string)$ref) : '';
  if($paid){
    $blocks=[eui_p('Thanks for your order. It is paid and in line to be packed. We pack orders within 2 business days and email you the tracking number when it ships.'),
      eui_lines($lines,$currency), eui_rows($rows)];
    if($eta!=='') $blocks[]=eui_p('Most orders arrive in '.esc($eta).'.');
    $blocks[]=eui_p('When it arrives, the directions are on every label. We will email them to you too.');
    $html=email_render(['heading'=>'Order confirmed','preheader'=>'Thanks for your order. We pack it within 2 business days and email tracking when it ships.',
      'eyebrow'=>'Order '.$ref,'greeting'=>email_first_name((string)$name),'blocks'=>$blocks,
      'cta'=>['label'=>'View your order','url'=>$statusUrl],'cta2'=>($receipt!==''?['label'=>'Open your receipt','url'=>$receipt]:null),'signoff'=>true]);
    $subj='Your Upward order '.$ref.' is confirmed';
  } else {
    $blocks=[eui_p('We reserved your order at the prices below. Nothing has been charged.'),
      eui_lines($lines,$currency), eui_rows($rows),
      eui_p('We will email you a secure link to complete payment. Once it is paid, we pack it within 2 business days.')];
    $html=email_render(['heading'=>'Your order is reserved','preheader'=>'Nothing has been charged. Your price is held while you complete payment.',
      'eyebrow'=>'Order '.$ref,'greeting'=>email_first_name((string)$name),'blocks'=>$blocks,
      'cta'=>['label'=>'View your order','url'=>$statusUrl],'signoff'=>true]);
    $subj='We reserved your Upward order '.$ref;
  }
  return mail_enqueue($email, $name, $paid?'order_confirmation':'order_reserved', $subj, $html, $dedupe!==null ? (string)$dedupe : 'oc:'.$ref);
}

/* A Code 128 (set B) barcode as inline SVG, for the printed shipping label (m/admin/label.php): a warehouse or courier
   scanner reads the order number or tracking number off the label. Printable ASCII only; anything else returns ''.
   The pattern table was checked symbol by symbol against ReportLab's Code 128 table (2026-12-03). */
function code128_widths(string $text): array
{
    if ($text === '' || strlen($text) > 60 || preg_match('/[^\x20-\x7E]/', $text)) return [];
    static $patterns = ['212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222','123122','123221','223211','221132','221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321','232121','111323','131123','131321','112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121','313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111','314111','221411','431111','111224','111422','121124','121421','141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111','111242','121142','121241','114212','124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113','114311','411113','411311','113141','114131','311141','411131','211412','211214','211232','2331112'];
    $codes = [104];
    foreach (str_split($text) as $char) $codes[] = ord($char) - 32;
    $sum = 104;
    foreach (array_slice($codes, 1) as $position => $value) $sum += ($position + 1) * $value;
    $codes[] = $sum % 103;
    $codes[] = 106;
    $widths = [];
    foreach ($codes as $code) foreach (str_split($patterns[$code]) as $width) $widths[] = (int)$width;
    return $widths;
}

function code128_svg(string $text, int $height = 60): string
{
    $widths = code128_widths($text);
    if (!$widths) return '';
    $x = 10; $bars = '';   /* a quiet zone of ten modules on each side */
    foreach ($widths as $index => $width) {
        if ($index % 2 === 0) $bars .= '<rect x="'.$x.'" y="0" width="'.$width.'" height="'.$height.'"/>';
        $x += $width;
    }
    $total = $x + 10;
    return '<svg xmlns="http://www.w3.org/2000/svg" class="bc" viewBox="0 0 '.$total.' '.$height.'" preserveAspectRatio="none" role="img" aria-label="Barcode '.esc($text).'"><rect width="'.$total.'" height="'.$height.'" fill="#fff"/><g fill="#000">'.$bars.'</g></svg>';
}
