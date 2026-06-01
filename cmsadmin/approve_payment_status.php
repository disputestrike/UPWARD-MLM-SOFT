<?php
require('../lib/config.php');

 if(isset($_GET['status'])){

        global $mxDb;
        $date=date("Y-m-d");
                $order_id = $_GET['invoice_no'];
     if($_GET['status']==1){ 
        $payment_type='Online Payment';
        $ewallet_table1='Online Payment';
  

        
      
           $find_data = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pending_payment where invoice_no='".$order_id."'"));
        
           $total_amount = $find_data['amount'];
        mysqli_query($GLOBALS["___mysqli_ston"], "update pending_payment set status='1' where invoice_no='".$order_id."'"); 
        
    
            if($find_data['amount']!= '' && $order_id!=''){
                $invoice_no=$find_data['invoice_no'];
        $date=date("Y-m-d");
        
            if($find_data['pay_type']=='self_pickup_online'){
                $mode11='Self Pickup';
               // $total_amount = $_SESSION['dp_amount']-100;
                $delivery_charge='';
            }else{
                $delivery_charge=100;
              //  $total_amount = $_SESSION['dp_amount'];
                $mode11='Home Delivery';
            }
             
             $pucself = $find_data['puc'];
         
            $id = $find_data['user_id'];
            $f['user_id']=$id;
     
                $ewallet_table1= 'Online Payment';
          
                $detail = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$id'"));
                $match_wallet1 = $total_amount;
                $invoice_no = $find_data['invoice_no'];
                $final_discount = 0;

 $stringRepresentation=$find_data['cart'];   
                    $stringRepresentation_array[]=json_decode($stringRepresentation, true);
                   
                    $_SESSION["cart_products"]=$stringRepresentation_array[0];  

                foreach ($_SESSION["cart_products"] as $cart_itm){
                    $product_qty = $cart_itm["quantity"];
                    $product_name = $cart_itm["product_name"];
                    $product_id = $cart_itm["product_id"];
                    $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$product_id'"));
                                
                   // if($nepro){
                        $product_price = $cart_itm["dp_price"];
                        $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                        $gst_percent=$nepro["product_gst"];
                        $gst=$subtotal*$gst_percent/100;
                        $price = $cart_itm["price"];
                        
                        $product_points = $nepro["points"];
                        $total_points = ($product_points * $product_qty); //calculate PP x Qty
                        $final_pp = ($final_pp + $total_points);
                       
                        $basic_dp = $cart_itm["wholesale_price"];
                        $total_dp = ($basic_dp * $product_qty); //calculate Price x Qty
                        $total_dp1=$total_dp1+$total_dp;
                        $discount = 0;
                        if(isset($f['user_id']) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                            $discount = ($subtotal * $cart_itm['discount'] / 100);
                        }
                        $final_discount = $final_discount + $discount;
                        $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$cart_itm['product_color'],'p_size'=>$cart_itm['product_size'],'p_image'=>$nepro['actual_image'],'user_id'=>$f['user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1, 'pay_type2'=>$mode11,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>'100','pv'=>$total_points,'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$cart_itm["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent,'pay_status'=>'1');
                        $mxDb->insert_record('eshop_purchase_detail', $insert_array);
                        $product_quantity = $nepro['qty'];
                        $now_qty=$product_quantity-$product_qty;
                    //     $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");
                    // }else{
                    //     header('location:approve_payment.php?msg='.$product_name.' is less than your desired quantity!');
                    //     exit;
                    // }
                }
                $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'payment_mode2'=>$mode11, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'1', 'purchase_date'=>$date, 'date'=>$date,'dp'=>$total_dp1,'mrp'=>$find_data['mrp_amount'],'pp'=>$final_pp,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$pucself,'delivery_charge'=>$delivery_charge); 
                $mxDb->insert_record('amount_detail', $insert_array1);
                $amount=$total_amount;
              

                $recipient=$detail['mobile'];
                
                 $ref = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$detail['user_id']."'"));
                 $userid=$f['user_id'];
     $check_bv1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as pps from eshop_purchase_detail where invoice_no='$invoice_no' and (product_type='Activation Product' || product_type='Upgrade Product')"));


$check_capping=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as pps from eshop_purchase_detail where invoice_no='$invoice_no' and (product_type='Activation Product' || product_type='Upgrade Product')"));

  $check_bv3=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as pps from eshop_purchase_detail where invoice_no='$invoice_no' and product_type='Repurchase Product'"));


  $message=urlencode("Dear Customer Thank you for shopping with Rootpure marketing pvt.Ltd.You have purchased products of ".$final_pp." PV worth Rs.".$total_amount);
                         $curl11=curl_init();
                       curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=d2d2154a15fd7ad3e2df2b74fc7a7b0&message=$message&senderId=ROOTPU&routeId=1&mobileNos=$recipient&smsContentType=english");
                         curl_exec($curl11);
                         curl_close($curl11);

           $start=date("Y-m-d");     
 
if ($check_bv1['pps']!='' && $check_bv1['pps']>0) {

if($check_bv1['pps']>=25 && $detail['user_rank_name']=='Free User') {
 $final = date("Y-m-d", strtotime("+12 months", strtotime($start)));
  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set designation='Affiliate',user_rank_name='Affiliate',activation_date='$start',repurchase_status='1', next_repurchase_date='$final' where user_id='".$ref['user_id']."'");


}


if($check_capping['pps']>=100 && $ref['capping_slab']=='0') {

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set capping_slab='3' where user_id='".$ref['user_id']."'");

}elseif($check_capping['pps']>=75 && $ref['capping_slab']=='1') {

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set capping_slab='3' where user_id='".$ref['user_id']."'");

}elseif($check_capping['pps']>=50 && $ref['capping_slab']=='2') {

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set capping_slab='3' where user_id='".$ref['user_id']."'");

}elseif($check_capping['pps']>=50 && $ref['capping_slab']=='0') {

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set capping_slab='2' where user_id='".$ref['user_id']."'");

}elseif($check_capping['pps']>=25 && $ref['capping_slab']=='1') {

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set capping_slab='2' where user_id='".$ref['user_id']."'");

}elseif($check_capping['pps']>=25 && $check_capping['pps']<50 && $ref['capping_slab']=='0') {

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set capping_slab='1' where user_id='".$ref['user_id']."'");

}else{

}


  $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$userid'");
	while($upline=mysqli_fetch_array($upliners))
	{
		$income_id=$upline['income_id'];
	$leg=$upline['leg'];
    if ($upline['group_type']==1) {
     $position='left';
    }else{
      $position='right';
    }
		$user_level=$upline['level'];
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$user_level','".$check_bv1['pps']."','$position','$leg','Product Purchase Amount','$start',CURRENT_TIMESTAMP,'0','".$check_bv1['pps']."')");
    //  paring_bonus($income_id);

	}
 
}

               
                
                
                
 if ($check_bv3['pps']!='' && $check_bv3['pps']>0) {




$check_bv3['pps']=$check_bv3['pps']*100;
 $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$userid'");
  while($upline=mysqli_fetch_array($upliners))
  {
    $income_id=$upline['income_id'];
  $leg=$upline['leg'];
    if ($upline['group_type']==1) {
     $position='left';
    }else{
      $position='right';
    }
    $user_level=$upline['level'];
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_repurchase values(NULL,'$income_id','$userid','$user_level','".$check_bv3['pps']."','$position','$leg','Product Purchase Amount','$start',CURRENT_TIMESTAMP,'0','".$check_bv3['pps']."')");
  

  }
 
}




















                unset($_SESSION['cart_products']);
                unset($_SESSION['dp_amount']);
                unset($_SESSION['mrp_amount']);
                unset($_SESSION['bv_total']);
                header('location:approve_payment.php?msg=Updated Successfully');
           	     exit;
         
            }
          }    

           if($_GET['status']==2){ 
           	  mysqli_query($GLOBALS["___mysqli_ston"], "update pending_payment set status='2' where invoice_no='".$order_id."'"); 
           	     header('location:approve_payment.php?msg=Updated Successfully');
           	     exit;
}
            
 }
    


