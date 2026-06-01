<?php 
include('lib/config.php');
require_once 'stripe/vendor/autoload.php';

if($_REQUEST['paymentmethod']=='online'){
    $token = $_POST['stripeToken'];
     
    $amount = $_SESSION['final_amount'] * 100;
     
    $pucself=$_POST['puc'];

    $invoice_no     =    _generateInvoiceNo1();
    $session_id     =   session_id();
    $name           =   $_POST['first_name'];
    $lastname       =   $_POST['last_name'];
    $line1          =   $_POST['address'];
    $line2          =   $_POST['address'];
    $email          =   $_POST['email'];
    $mobile         =   $_POST['telephone'];
    $country        =   $_POST['country'];
    $state          =   $_POST['states'];
    $city           =   $_POST['citys'];
    $pin            =   $_POST['zipcode'];
    //$Landmark       =   trim($_POST['Landmark']);
    $Landmark       =   $_POST['address'];

     $name_billing   =   $_POST['first_nameb'];
    $last_nameb     =   $_POST['last_nameb'];
    $emailb         =   $_POST['emailb'];
    $mobileb        =   $_POST['telephoneb'];
    $lin1b          =   $_POST['addressb'];
    $lin2b          =   $_POST['addressb'];
    //$landmarkb      =   trim($_POST['landmarkb']);
    $landmarkb      =   $_POST['addressb'];
    $countryb       =  $_POST['countryb'];
    $stateb         =   $_POST['stateb'];
    $cityb          =   $_POST['cityb'];
    $pincodeb       =   $_POST['zipcodeb'];
    
    
     $shiptype     =    $_POST['shiptype'];
    $_SESSION['email']      =   $email;
    $_SESSION['mobile']     =   $mobile;
    $_SESSION['name']       =   $name." ".$lastname;
    $_SESSION['invoice_no'] =   $invoice_no;
    
    //echo  $_SESSION['invoice_no']; die;
    
    $total_purchase_amount = $_SESSION['final_amount'];
    
    if($_POST['shiptype1']=='2'){ 
        $total_purchase_amount = $_SESSION['final_amount'];
        $dc = $_POST['delivery_charge'];
        $_SESSION['shiptype1']=$_POST['shiptype1'];
    }elseif($_POST['shiptype1']=='1'){
        $total_purchase_amount = $_SESSION['final_amount']-$_POST['delivery_charge'];
        $dc = 0;
        $_SESSION['shiptype1']=$_POST['shiptype1'];
    }else{
        header('location:cart1.php?msg=please choose shipping method');
        exit();
    }
    
    

   if($name!='' && $email!='' && $mobile!='' && $invoice_no!='')
   {
    if($total_purchase_amount>0)
    {
     
        // \Stripe\Stripe::setApiKey('***STRIPE_TEST_SECRET_REMOVED_SET_YOUR_OWN***');
         \Stripe\Stripe::setApiKey('***STRIPE_LIVE_SECRET_REMOVED_SET_YOUR_OWN***');
     try {
        $charge = \Stripe\Charge::create([
            'amount' => $amount,  // Amount in cents
            'currency' => 'usd',
            'description' => 'Payment For Customer Product Purchase',
            'source' => $token,
        ]);

        // Payment successful

        if(isset($_SESSION["cart_eshop_products"])) {
            mysqli_query($GLOBALS["___mysqli_ston"], "insert into guest_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["product_id"]."','','".$_SESSION['customerr_id']."','".$invoice_no."','1')");
        }
        $val = $_POST['paymentmethod'];
        $puc = $_POST['puc'];
     // if($val=='COF'){
        global $mxDb;
        $date=date("Y-m-d");
       $payment_type=$val;
        $ewallet_table1 = "Online";
       $username = $_SESSION['SD_User_Name'];
      $userid = $_SESSION['customerr_id'];
    

        $total_amount = $_SESSION['final_amount'];
       
        $condition1 = " where (username='".$username."' || user_id='$userid')";
        $args_sponsor1 = $mxDb->get_information('guest_registration', 'user_id', $condition1, true, 'assoc');
        $paid_id1 = $args_sponsor1['user_id'];
   
         

          $total_amount = $_SESSION['final_amount'];
         
            $bv_total = $_SESSION['bv_total'];
        
                $invoice_no = $_SESSION['invoice_no'];
            
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into guest_credit_debit values(NULL,'$invoice_no','$userid','0','$total_amount','0','0','$userid','Admin','$date','Product Purchase','Product Purchase','Product Purchase','Product Purchase','$invoice_no','Product Purchase','0','Shopping Wallet',CURRENT_TIMESTAMP,'$urls')");
            
            
                $final_discount = 0;
                
                    foreach ($_SESSION["cart_eshop_products"] as $cart_itm){
                            $product_qty = $cart_itm["quantity"];
                            $product_name = $cart_itm["product_name"];
                            $product_id = $cart_itm["product_id"];
                            
                      $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$product_id'"));       
                                $product_price = $cart_itm["product_price"];
                                $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                $gst_percent=$nepro["product_gst"];
                                $gst=$subtotal*$gst_percent/100;
                              //  $product_color = $cart_itm["product_color"];
                              $product_size = $cart_itm['product_size'];
                                $price = $cart_itm["price"];
                                $product_bv = $nepro["bv"];;
                                $product_rp = $nepro["rp"];
                                $total_bv = ($product_bv * $product_qty); //calculate PP x Qty
                                $total_rp = ($product_rp * $product_qty); 
                                $final_pp = ($final_pp + $total_rp);
                            //    $gp = $nepro["gp"];
                             //   $total_gp = ($gp * $product_qty); //calculate GP x Qty
                             //   $final_gp = ($final_gp + $total_gp);
                                $basic_dp = $nepro["dp"];
                                $total_dp = ($basic_dp * $product_qty); //calculate Price x Qty
                                $total_dp1=$total_dp1+$total_dp;
                                $discount = 0;
                                // if(isset($userid) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                                //     $discount = ($subtotal * $cart_itm['discount'] / 100);
                                // }
                                $final_discount = $final_discount + $discount;
                                $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$cart_itm['product_color'],'p_size'=>$cart_itm['product_size'],'p_image'=>$nepro['actual_image'],'user_id'=>$userid,'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>$delivery_charge,'pv'=>$total_rp,'bv'=>$total_bv,'rp'=>$total_rp, 'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$cart_itm["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent,'ttype'=>$_SESSION['purchase_typess']);
                                $mxDb->insert_record('guest_eshop_purchase_detail', $insert_array);
                                /*$product_quantity = $nepro['qty'];
                                $now_qty=$product_quantity-$product_qty;
                                $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");*/
                      
                        if($nepro['size_ids'] == 29){
                          $ssb= explode(",",$nepro['sub_product']);
                          foreach($ssb as $vallll){
                            $nepro1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select qty from eshop_products where product_id='$vallll'")); 
                            $now_qty=$nepro1['qty']-$product_qty;
                            $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$vallll'");
                              
                          }
                     }else{
                         $now_qty=$nepro['qty']-$product_qty;
                         $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");
                     }
                      
                        }
                        
                        
                        if($dc>0){
                            $dtype = '2';
                        }else{
                            $dtype = '1';
                        }
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$userid,'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_POST['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess']); 
                        $mxDb->insert_record('guest_amount_detail', $insert_array1);
                        
                        
                 

    $income_id1=$userid;
    $position1='right';
    $user_level1='0';
    
    $udata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_buy_status,repurchase_status from guest_registration where user_id='$income_id1'"));
    $first_buy_status  = $udata['first_buy_status'];
    $rep_buy_status  = $udata['repurchase_status'];
    
      $user_ref= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from guest_registration where user_id='$userid'"));
             

         
         if($_SESSION['Ref_id']!=''){
             
          $refid=  $_SESSION['Ref_id'];
         $users1= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_id='$refid' OR username='$refid' )"));
         $refids=$users1['user_id'];
         }else{
             
          $refids=  $user_ref['ref_id'];
         }
         $bv_totals=$bv_total/2;
       $user_status = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set self_repurchase=(self_repurchase+$bv_totals) where (user_id='$refids' OR username='$refids' )");
     
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into self_bv_history values(NULL,'$refids','$bv_totals','Package Repurchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_totals','1')");
    
    
$bv_total3=$total_amount*20/100; 
if($bv_total3>0 && $bv_total3!='' && $refids!=''){
$urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];   
mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$bv_total3) where user_id='$refids");
mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$refids','$bv_total3','0','0','0','$refids','$userid','$date','Retail Bonus','0','$total_amount','$total_dp1','$invoice_no','$bv_total','1','Income Wallet',CURRENT_TIMESTAMP,'$bv_totals')");
}

    
   // unilevel_commission($userid,$userid,$bv_total,$invoice_no,$bv_total);
       

 
 
            $amount=$total_amount;
            $uname = $_SESSION['name'];
            $invoiceno = $_SESSION['invoice_no'];
            $recipient=$_SESSION['mobile'];
                     unset($_SESSION['product_tty']);

                        unset($_SESSION["cart_eshop_products"]);

                         unset($_SESSION['dp_amount']);

                          unset($_SESSION['mrp_amount']);

                           unset($_SESSION['bv_total']);

                           unset($_SESSION['final_amount']);
                           
                            unset($_SESSION['purchase_typess']);

                           unset($_POST['delivery_charge']);
                           
                            unset($_SESSION['holiday_active']);
                           unset($_SESSION['holiday_voucher1']);
                           
                           unset($_SESSION['my_urll']);
                           
                        header('location:customer/eshop-invoice-details.php?inv='.$invoice_no);
                  
        
          
        //echo 'Payment successful';
    } catch (\Stripe\Exception\CardException $e) {
        // Card was declined
        echo "Payment failed: " . $e->getError()->message;
    }
        
        
        
        
    }else{
            $url = 'location:checkout.php?msg=Purchase Amount less';
            if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
                $url = 'location:'.$_POST['last_url'].'?msg=Purchase Amount less';
            }
          header($url);
       }
        
    }else{
        $url = 'location:checkout.php?msg=All fields are mandatory';
        if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
            $url = 'location:'.$_POST['last_url'].'?msg=All fields are mandatory';
        }
      header($url);
   }
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    

// if(isset($_SESSION["cart_eshop_products"])) {
//     $puc = $_POST['puc'];
//     $_SESSION['puc_self']=$_POST['puc'];
   
//     $condition = " where user_id ='".$_SESSION['customerr_id']."'";
//     $f = $mxDb->get_information('guest_registration','username,telephone',$condition,true,'assoc');
                
//     $invoice_no     =    _generateInvoiceNo1();
//     $session_id     =   session_id();
//     $name           =   $_POST['first_name'];
//     $lastname       =   $_POST['last_name'];
//     $line1          =   $_POST['address'];
//     $line2          =   $_POST['address'];
//     $email          =   $_POST['email'];
//     $mobile         =   $_POST['telephone'];
//     $country        =   $_POST['country'];
//     $state          =   $_POST['states'];
//     $city           =   $_POST['citys'];
//     $pin            =   $_POST['zipcode'];
// //$Landmark       =   trim($_POST['Landmark']);
//     $Landmark       =   $_POST['address'];

//      $name_billing   =   $_POST['first_nameb'];
//     $last_nameb     =   $_POST['last_nameb'];
//     $emailb         =   $_POST['emailb'];
//     $mobileb        =   $_POST['telephoneb'];
//     $lin1b          =   $_POST['addressb'];
//     $lin2b          =   $_POST['addressb'];
//     //$landmarkb      =   trim($_POST['landmarkb']);
//     $landmarkb      =   $_POST['addressb'];
//     $countryb       =  $_POST['countryb'];
//     $stateb         =   $_POST['stateb'];
//     $cityb          =   $_POST['cityb'];
//     $pincodeb       =   $_POST['zipcodeb'];
    
    
//     $shiptype     =    $_POST['shiptype'];
//     $_SESSION['email']      =   $email;
//     $_SESSION['mobile']     =   $mobile;
//     $_SESSION['name']       =   $name." ".$lastname;
//     $_SESSION['invoice_no'] =   $invoice_no;
    
//     //echo $invoice_no; die;
    
//     $total_purchase_amount = $_SESSION['final_amount'];
    
//     if($_POST['shiptype1']=='2'){ 
//         $total_purchase_amount = $_SESSION['final_amount'];
//         $_POST['delivery_charge'] = $_POST['delivery_charge'];
//         $_SESSION['shiptype1']=$_POST['shiptype1'];
//     }elseif($_POST['shiptype1']=='1'){
//         $total_purchase_amount = $_SESSION['final_amount']-$_POST['delivery_charge'];
//         $_POST['delivery_charge'] = 0;
//         $_SESSION['shiptype1']=$_POST['shiptype1'];
//     }else{
//         header('location:cart.php?msg=please choose shipping method');
//         exit();
//     }

//     $total_purchase_amount = $_SESSION['final_amount'];
    
//     if($name!='' && $email!='' && $mobile!='' && $invoice_no!='')
//   {
//     if($total_purchase_amount>0)
//     {
        
//         mysqli_query($GLOBALS["___mysqli_ston"], "insert into guest_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["product_id"]."','','".$_SESSION['customerr_id']."','".$invoice_no."','1')");
     
//          $querycheck=mysqli_query($GLOBALS["___mysqli_ston"],"INSERT into guest_payment_status_cart(user_id,amount,name,mobile,invoice_no,status,request_id,paygate_id,paygate_req_id,reference,checksum,cart_details,puc,ag_total,discount,vat) values('".$_SESSION['customerr_id']."','".$_SESSION['final_amount']."','".$f['username']."','".$f['telephone']."','".$invoice_no."','0','','','','','','$stringRepresentation','$puc','','".$_SESSION['discount']."','".$_SESSION['vat']."')");

        
//     }else{
//             $url = 'location:checkout2.php?msg=Purchase Amount less';
//             if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
//                 $url = 'location:'.$_POST['last_url'].'?msg=Purchase Amount less';
//             }
//           header($url);
//       }
        
        
//     }else{
//         $url = 'location:checkout2.php?msg=All fields are mandatory';
//         if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
//             $url = 'location:'.$_POST['last_url'].'?msg=All fields are mandatory';
//         }
//       header($url);
//   }

   
//     //echo "hi"; die();
//   // $amount=$_SESSION['dp_amount'];
//         $amount=$_SESSION['final_amount'];
//   //  header("location:razorpay/index.php?payment_from=eshop&AMOUNT=$amount");
//     exit();

// }else{

//          $url = 'location:checkout2.php?msg=Cart is empty';


//       header($url);
// }

}


/*function _generateInvoiceNo1($userid){

        global $mxDb;

        $rands = mt_rand(1000,9999);
     
       $date=date('Y');
       $newYear = date('y', strtotime($date. ' + 1 years')); 
       
        $rand = $userid.'/DL/'.$date.'-'.$newYear.'/'.$rands;

        $condition = " where invoice_no='".$rand."'";

       $args_invoice = $mxDb->get_information('amount_detail','invoice_no',$condition,true,'assoc');

        if(isset($args_invoice['invoice_no'])){

            if($args_invoice['invoice_no'] == $rand)

                _generateInvoiceNo1();

            else

                return $rand;

        }else

            return $rand;

    }*/
    
    function _generateInvoiceNo1(){

        global $mxDb;
        
        $total=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(am_id) as total_inv FROM `guest_amount_detail` ORDER BY am_id DESC")); 
        $total_inv=$total['total_inv'];
        
        /*$date=date('Y');
        $newYear = date('y', strtotime($date. ' + 1 years')); */
          $date='2022';
          $newYear = '23'; 
        
        $invIDs=$total_inv;
        $invID = str_pad($invIDs+1, 4, '0', STR_PAD_LEFT);
        $rand = 'SL-INV/'.$date.'-'.$newYear.'/'.$invID;
        
        $condition = " where invoice_no='".$rand."'";

        $args_invoice = $mxDb->get_information('guest_amount_detail','invoice_no',$condition,true,'assoc');

        if(isset($args_invoice['invoice_no'])){

            if($args_invoice['invoice_no'] == $rand)

                _generateInvoiceNo1();

            else

                return $rand;

        }else

            return $rand;

    }
    
    


if(isset($_POST['placeorder'])){


$pucself=$_POST['puc'];

// if($pucself!='' && $_POST['paymentmethod1']=='self_pickup'){
//     $pucself=$pucself;

//        $nskt1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "SELECT stock_point from poc_registration where user_id='$pucself'")); 

//        $nskt=$nskt1['stock_point'];

// }else{

//     $nskt="RP4344860";

// }


   // $invoice_no     =    _generateInvoiceNo1($_SESSION['customerr_id'],$nskt);
    $invoice_no     =    _generateInvoiceNo1();
    $session_id     =   session_id();
    $name           =   $_POST['first_name'];
    $lastname       =   $_POST['last_name'];
    $line1          =   $_POST['address'];
    $line2          =   $_POST['address'];
    $email          =   $_POST['email'];
    $mobile         =   $_POST['telephone'];
        $country        =   $_POST['country'];
    $state          =   $_POST['states'];
    $city           =   $_POST['citys'];
    $pin            =   $_POST['zipcode'];
//$Landmark       =   trim($_POST['Landmark']);
$Landmark       =   $_POST['address'];

     $name_billing   =   $_POST['first_nameb'];
    $last_nameb     =   $_POST['last_nameb'];
    $emailb         =   $_POST['emailb'];
    $mobileb        =   $_POST['telephoneb'];
    $lin1b          =   $_POST['addressb'];
    $lin2b          =   $_POST['addressb'];
    //$landmarkb      =   trim($_POST['landmarkb']);
    $landmarkb      =   $_POST['addressb'];
    $countryb       =  $_POST['countryb'];
    $stateb         =   $_POST['stateb'];
    $cityb          =   $_POST['cityb'];
    $pincodeb       =   $_POST['zipcodeb'];
    
    
     $shiptype     =    $_POST['shiptype'];
    $_SESSION['email']      =   $email;
    $_SESSION['mobile']     =   $mobile;
    $_SESSION['name']       =   $name." ".$lastname;
    $_SESSION['invoice_no'] =   $invoice_no;
    
    //echo  $_SESSION['invoice_no']; die;
    
    $total_purchase_amount = $_SESSION['final_amount'];
    
   if($_POST['shiptype1']=='2'){ 
        $total_purchase_amount = $_SESSION['final_amount'];
        $dc = $_POST['delivery_charge'];
        $_SESSION['shiptype1']=$_POST['shiptype1'];
    }elseif($_POST['shiptype1']=='1'){
        $total_purchase_amount = $_SESSION['final_amount']-$_POST['delivery_charge'];
        $dc = 0;
        $_SESSION['shiptype1']=$_POST['shiptype1'];
    }else{
        header('location:cart1.php?msg=please choose shipping method');
        exit();
    }

   if($name!='' && $email!='' && $mobile!='' && $invoice_no!='')
   {
    if($total_purchase_amount>0)
    {

        if(isset($_SESSION["cart_eshop_products"])) {
            mysqli_query($GLOBALS["___mysqli_ston"], "insert into guest_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["product_id"]."','','".$_SESSION['customerr_id']."','".$invoice_no."','1')");
        }
        $val = $_POST['paymentmethod'];
        $puc = $_POST['puc'];
     // if($val=='COF'){
        global $mxDb;
        $date=date("Y-m-d");
       $payment_type=$val;
       $username = $_SESSION['SD_User_Name'];
      $userid = $_SESSION['customerr_id'];
    

        $total_amount = $_SESSION['final_amount'];
        if($payment_type=='Ewallet'){
            $ewallet_table1="Shopping Wallet";
            $wallet_type="guest_e_wallet";
          //  $wallet_type="shopping_e_wallet";
        }
      
        $condition1 = " where (username='".$username."' || user_id='$userid')";
        $args_sponsor1 = $mxDb->get_information('guest_registration', 'user_id', $condition1, true, 'assoc');
        $paid_id1 = $args_sponsor1['user_id'];
   
          $tran212_check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from guest_registration where user_id='$userid' and password='".$_POST['password']."'"));
        if($tran212_check>0){

           $selecting=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from $wallet_type where user_id='$userid'"));
            $request_amount1=$selecting['amount'];
       
        if($request_amount1>=$total_amount)
        {

            $request_amounts1=$request_amount1-$_SESSION['final_amount'];

       mysqli_query($GLOBALS["___mysqli_ston"], "update $wallet_type set amount='$request_amounts1' where user_id='$userid'");

          $total_amount = $_SESSION['final_amount'];
         
            $bv_total = $_SESSION['bv_total'];
        
                $invoice_no = $_SESSION['invoice_no'];
            
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into guest_credit_debit values(NULL,'$invoice_no','$userid','0','$total_amount','0','0','$userid','Admin','$date','Product Purchase','Product Purchase','Product Purchase','Product Purchase','$invoice_no','Product Purchase','0','Shopping Wallet',CURRENT_TIMESTAMP,'$urls')");
            
            
                $final_discount = 0;
                
                    foreach ($_SESSION["cart_eshop_products"] as $cart_itm){
                            $product_qty = $cart_itm["quantity"];
                            $product_name = $cart_itm["product_name"];
                            $product_id = $cart_itm["product_id"];
                            
                      $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$product_id'"));       
                                $product_price = $cart_itm["product_price"];
                                $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                $gst_percent=$nepro["product_gst"];
                                $gst=$subtotal*$gst_percent/100;
                              //  $product_color = $cart_itm["product_color"];
                              $product_size = $cart_itm['product_size'];
                                $price = $cart_itm["price"];
                                $product_bv = $nepro["bv"];;
                                $product_rp = $nepro["rp"];
                                $total_bv = ($product_bv * $product_qty); //calculate PP x Qty
                                $total_rp = ($product_rp * $product_qty); 
                                $final_pp = ($final_pp + $total_rp);
                            //    $gp = $nepro["gp"];
                             //   $total_gp = ($gp * $product_qty); //calculate GP x Qty
                             //   $final_gp = ($final_gp + $total_gp);
                                $basic_dp = $nepro["dp"];
                                $total_dp = ($basic_dp * $product_qty); //calculate Price x Qty
                                $total_dp1=$total_dp1+$total_dp;
                                $discount = 0;
                                // if(isset($userid) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                                //     $discount = ($subtotal * $cart_itm['discount'] / 100);
                                // }
                                $final_discount = $final_discount + $discount;
                                $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$cart_itm['product_color'],'p_size'=>$cart_itm['product_size'],'p_image'=>$nepro['actual_image'],'user_id'=>$userid,'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>$delivery_charge,'pv'=>$total_rp,'bv'=>$total_bv,'rp'=>$total_rp, 'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$cart_itm["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent,'ttype'=>$_SESSION['purchase_typess']);
                                $mxDb->insert_record('guest_eshop_purchase_detail', $insert_array);
                              /*  $product_quantity = $nepro['qty'];
                                $now_qty=$product_quantity-$product_qty;
                                $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");
                        */
                          if($nepro['size_ids'] == 29){
                          $ssb= explode(",",$nepro['sub_product']);
                          foreach($ssb as $vallll){
                            $nepro1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select qty from eshop_products where product_id='$vallll'")); 
                            $now_qty=$nepro1['qty']-$product_qty;
                            $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$vallll'");
                              
                          }
                     }else{
                         $now_qty=$nepro['qty']-$product_qty;
                         $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");
                     }
                        
                        
                    }
                        
                        
                        if($dc>0){
                            $dtype = '2';
                        }else{
                            $dtype = '1';
                        }
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$userid,'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_POST['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess']); 
                        $mxDb->insert_record('guest_amount_detail', $insert_array1);
                        
                        
                 

    $income_id1=$userid;
    $position1='right';
    $user_level1='0';
    
    $udata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_buy_status,repurchase_status from guest_registration where user_id='$income_id1'"));
    $first_buy_status  = $udata['first_buy_status'];
    $rep_buy_status  = $udata['repurchase_status'];
    
      $user_ref= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from guest_registration where user_id='$userid'"));
             
      if($_SESSION['Ref_id']!=''){
             
          $refids=  $_SESSION['Ref_id'];
         }else{
             
          $refids=  $user_ref['ref_id'];
         }
         $bv_totals=$bv_total/2;
         $bv_total20=$bv_total*20/100; 
         
         
         
 $user_status = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set self_repurchase=(self_repurchase+$bv_totals),autoship_pv=(autoship_pv+$bv_totals) where user_id='$refids'");
     
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into self_bv_history values(NULL,'$refids','$bv_totals','Package Repurchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_totals','1')");
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into self_pv_history values(NULL,'$refids','$bv_totals','Package Repurchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_totals','1')");

    
    
  $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$refids'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
       mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$refids','$user_level','$bv_total20','$position','Shopping Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_total20','0')");


    } 
    
    
    
$bv_total3=$total_amount*20/100; 
if($bv_total3>0 && $bv_total3!='' && $refids!=''){
$urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];   
mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$bv_total3) where user_id='$refids");
mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$refids','$bv_total3','0','0','0','$refids','$userid','$date','Retail Bonus','0','$total_amount','$total_dp1','$invoice_no','$bv_total3','1','Income Wallet',CURRENT_TIMESTAMP,'20')");
}


$date=date("Y-m-d");
$user_rank = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$refids'"));
$rank=$user_rank['rank'];
$autoship_status=$user_rank['autoship_status'];
if($autoship_status==0){
$total_smartship_bv1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select autoship_pv from user_registration where user_id='$refids'"));
if($total_smartship_bv1['autoship_pv']>=25){    
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set `autoship_status`='1',`autoship_date`='$date' where user_id='$refids' ");
}  
}

    
 
 
            $amount=$total_amount;
            $uname = $_SESSION['name'];
            $invoiceno = $_SESSION['invoice_no'];
            $recipient=$_SESSION['mobile'];
                     unset($_SESSION['product_tty']);

                        unset($_SESSION["cart_eshop_products"]);

                         unset($_SESSION['dp_amount']);

                          unset($_SESSION['mrp_amount']);

                           unset($_SESSION['bv_total']);

                           unset($_SESSION['final_amount']);
                           
                            unset($_SESSION['purchase_typess']);

                           unset($_POST['delivery_charge']);
                           
                            unset($_SESSION['holiday_active']);
                           unset($_SESSION['holiday_voucher1']);
                           
                           unset($_SESSION['my_urll']);
                           
                        header('location:customer/eshop-invoice-details.php?inv='.$invoice_no);
                    // }else{
                    //     header('location:checkout2.php?msg=Insufficient Credits!!!');
                    // }
                    }else{
                        header('location:checkout2.php?msg=Insufficient Fund In Your Shopping Wallets!');
                    }
                    }else{
                        header('location:checkout2.php?msg=Please Enter Correct  Password!!!');
                }      

      }else{
            $url = 'location:checkout2.php?msg=Purchase Amount less';
            if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
                $url = 'location:'.$_POST['last_url'].'?msg=Purchase Amount less';
            }
          header($url);
       }
    }else{
        $url = 'location:checkout2.php?msg=All fields are mandatory';
        if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
            $url = 'location:'.$_POST['last_url'].'?msg=All fields are mandatory';
        }
      header($url);
   }
}
?>