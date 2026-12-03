<?php 
include('lib/config.php');
require_once 'stripe/vendor/autoload.php';

// echo 564644;
// exit;

//echo '<pre>';print_r($_SESSION);die();
 function unilevel_commission($useridss,$purchaser,$amount,$invoice_no,$package)
  {

    $date=date('Y-m-d');

    $quta=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$useridss' and level<=10");
    while($quta1=mysqli_fetch_array($quta))
    {
        $income_id=$quta1['income_id'];
        $level=$quta1['level'];
        
        $direct_dwnId=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$income_id'"));
        
                        if($level==1){ $spc=5;}
                        else if($level==2){ $spc=5; }
                        else if($level==3){ $spc=5; }
                        else if($level==4){ $spc=5; }
                        else if($level==5){ $spc=5; }
                        else if($level==6){ $spc=5; }
                        else if($level==7){ $spc=5; }
                        else if($level==8){ $spc=5; }
                        else if($level==9){ $spc=5; }
                        else if($level==10){ $spc=5; }
                        else{ $spc=0; }
                            
                            $withdrawal_commission=$amount*$spc/100;
                            unilevel_leadership_commission($income_id,$purchaser,$withdrawal_commission,$invoice_no,$package);
                            if($withdrawal_commission!='' && $withdrawal_commission!=0 && $direct_dwnId['user_plan']>0)
                            {
                        
                            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                        
                            mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");
                            
                           mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Bonus','Unilevel Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");  

                        
                            }else{
                                 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit_leps values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Bonus','Unilevel Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");  
                            }
                        
        

        
        
      }
       
    }
 function unilevel_leadership_commission($useridss,$purchaser,$amount,$invoice_no,$package)
  {

    $date=date('Y-m-d');

    $quta=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$useridss' and level<=3");
    while($quta1=mysqli_fetch_array($quta))
    {
        $income_id=$quta1['income_id'];
        $level=$quta1['level'];
        
        $direct_dwnId=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$income_id'"));
        
            
                
             
                
                        
                        
                        if($level==1){ $spc=10;}
                        else if($level==2){ $spc=5; }
                        else if($level==3){ $spc=5; }
                      
                        else{ $spc=0; }
                            
                            $withdrawal_commission=$amount*$spc/100;
                            
                            if($withdrawal_commission!='' && $withdrawal_commission!=0 && $direct_dwnId['user_plan']>0)
                            {
                        
                            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                        
                            mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");
                            
                            mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Leadership Match Bonus','Unilevel Leadership Match Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");   
                        
                            }else{
                                 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit_leps values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Leadership Match Bonus','Unilevel Leadership Match Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");  
                            }
                        
        

        
        
      }
       
    }
if($_POST['paymentmethod']=='online'){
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
        header('location:cart.php?msg=please choose shipping method');
        exit();
    }

   if($name!='' && $email!='' && $mobile!='' && $invoice_no!='')
   {
    if($total_purchase_amount>0)
    {
     
         //\Stripe\Stripe::setApiKey('***STRIPE_TEST_SECRET_REMOVED_SET_YOUR_OWN***');
         \Stripe\Stripe::setApiKey('***STRIPE_LIVE_SECRET_REMOVED_SET_YOUR_OWN***');
     try {
        $charge = \Stripe\Charge::create([
            'amount' => $amount,  // Amount in cents
            'currency' => 'usd',
            'description' => 'Payment For Main Product Purchase',
            'source' => $token,
        ]);

        // Payment successful

        if(isset($_SESSION["cart_eshop_products"])) {
            mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["product_id"]."','','".$_SESSION['userpanel_user_id']."','".$invoice_no."','1')");
        }
        $val = $_POST['paymentmethod'];
        $puc = $_POST['puc'];
     // if($val=='COF'){
        global $mxDb;
        $date=date("Y-m-d");
       $payment_type=$val;
       $ewallet_table1 = "Online";
       $username = $_SESSION['SD_User_Name'];
      $id = $_SESSION['userpanel_user_id'];
      $f['user_id']=$id;

        $total_amount = $_SESSION['final_amount'];
        
        
        $final_discount = 0;
                if($_SESSION["cart_eshop_products"]!=''){
                    foreach ($_SESSION["cart_eshop_products"] as $cart_itm){
                            $product_qty = $cart_itm["quantity"];
                            $product_name = $cart_itm["product_name"];
                            $product_id = $cart_itm["product_id"];
                            
                      $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$product_id'"));       
                                $product_price = $cart_itm["product_dp"];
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
                                // if(isset($f['user_id']) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                                //     $discount = ($subtotal * $cart_itm['discount'] / 100);
                                // }
                                $final_discount = $final_discount + $discount;
                                $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$cart_itm['product_color'],'p_size'=>$cart_itm['product_size'],'p_image'=>$nepro['actual_image'],'user_id'=>$f['user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>$delivery_charge,'pv'=>$total_rp,'bv'=>$total_bv,'rp'=>$total_rp, 'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$cart_itm["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent,'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess']);
                                $mxDb->insert_record('eshop_purchase_detail', $insert_array);
                               /* $product_quantity = $nepro['qty'];
                                $now_qty=$product_quantity-$product_qty;
                                $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'"); */
                       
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
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'bv'=>$total_bv,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_POST['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess'],'voucher'=>$_SESSION['holiday_voucher1'],'autoship'=>'0'); 
                        $mxDb->insert_record('amount_detail', $insert_array1);
                        
                        
                }else{
                    $statements =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM cart_autoship WHERE customer_id='".$_SESSION['userpanel_user_id']."' and status='1'");
while($statementdata=mysqli_fetch_array($statements)){
           $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='".$statementdata['product_id']."'"));       
                                 $product_qty = $statementdata["quantity"];
                            $product_name = $nepro["product_name"];
                            $product_id = $nepro["product_id"];
                                $product_price = $nepro["dp"];
                                $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                $gst_percent=$nepro["product_gst"];
                                $gst=$subtotal*$gst_percent/100;
                              //  $product_color = $cart_itm["product_color"];
                              $product_size = $nepro['size_ids'];
                                $price = $nepro["price"];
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
                                // if(isset($f['user_id']) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                                //     $discount = ($subtotal * $cart_itm['discount'] / 100);
                                // }
                                $final_discount = $final_discount + $discount;
                                $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$nepro['color_ids'],'p_size'=>$nepro['size_ids'],'p_image'=>$nepro['actual_image'],'user_id'=>$f['user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>$delivery_charge,'pv'=>$total_rp,'bv'=>$total_bv,'rp'=>$total_rp, 'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$nepro["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent,'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess']);
                                $mxDb->insert_record('eshop_purchase_detail', $insert_array);
                               /* $product_quantity = $nepro['qty'];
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
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'bv'=>$total_bv,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_POST['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess'],'voucher'=>$_SESSION['holiday_voucher1'],'autoship'=>'1'); 
                        $mxDb->insert_record('amount_detail', $insert_array1);
                        
                
                }     
                      
                        
                 

    $income_id1=$f['user_id'];
    $position1='right';
    $user_level1='0';
    
    $udata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_buy_status,repurchase_status from user_registration where user_id='$income_id1'"));
    $first_buy_status  = $udata['first_buy_status'];
    $rep_buy_status  = $udata['repurchase_status'];
    
    
$userid=$f['user_id'];
    
      $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
       mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$user_level','$bv_total','$position','Shopping Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_total','0')");


    } 
    
   $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
 //       mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_direct values(NULL,'$income_id','$userid','$user_level','$bv_total','$position','Shopping Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_total','0')");
 //   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds=(direct_bv_ds+$bv_total) where user_id='$income_id'");

    } 

             $user_status = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set self_repurchase=(self_repurchase+$bv_total),autoship_pv=(autoship_pv+$bv_total) where user_id='".$f['user_id']."'");
     
 
        $user_rank = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select rank,autoship_status from user_registration where user_id='".$f['user_id']."'"));
      $rank=$user_rank['rank'];
      $autoship_status=$user_rank['autoship_status'];
    

if($autoship_status==0){
$total_smartship_bv1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select autoship_pv from user_registration where user_id='".$f['user_id']."'"));
if($total_smartship_bv1['autoship_pv']>=25){    
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set `autoship_status`='1',`autoship_date`='$date' where user_id='".$f['user_id']."'");
}  
}
  
  
   // unilevel_commission($f['user_id'],$f['user_id'],$bv_total,$invoice_no,$bv_total);
       
  require 'mailer/PHPMailerAutoload.php';

                    //Create a new PHPMailer instance
                    $mail = new PHPMailer;
                    //Tell PHPMailer to use SMTP
                    $mail->isSMTP();
                    //Enable SMTP debugging
                    // 0 = off (for production use)
                    // 1 = client messages
                    // 2 = client and server messages
                    $mail->SMTPDebug = 0;
                    
                    //Ask for HTML-friendly debug output
                    $mail->Debugoutput = 'html';
                    
                    //Set the hostname of the mail server
                    $mail->Host = "mail.smtp2go.com";
                    
                    //Set the SMTP port number - likely to be 25, 465 or 587
                    $mail->Port = 2525;
                    
                    //Whether to use SMTP authentication
                    $mail->SMTPAuth = true;
                    
                    //Username to use for SMTP authentication
                       $mail->Username = "REMOVED-rotate-this-credential";
                    
                    //Password to use for SMTP authentication
                     $mail->Password = "REMOVED-rotate-this-credential";
                    
                    $mail->SMTPSecure = 'tls';
                    
                    //Set who the message is to be sent from
                    $mail->setFrom('welcome@upwardint.com', 'Upward International');
                    //Set an alternative reply-to address
                    //Set who the message is to be sent to
                    $mail->addAddress($email, 'Upward International');
                    // $mail->addAddress('ellen@example.com');               // Name is optional
                    $mail->addReplyTo($email, 'Upward International');
                    
                    
                    $mail->WordWrap = 50;                                 // Set word wrap to 50 characters
                    $mail->isHTML(true);                                  // Set email format to HTML
                    
                    $mail->Subject = 'Order Details';
                    $mail->Body    = '<!doctype html>
                <html>
                
                <head>
                    
                    <title>PURCHASE DETAILS INFO</title>
                    <link href="https://fonts.googleapis.com/css?family=Expletus+Sans" rel="stylesheet" type="text/css">
                    <link href="https://fonts.googleapis.com/css?family=Lato" rel="stylesheet" type="text/css">
                </head>
                
                <body style="margin:0px; padding:0px; font-family: Open Sans, Tahoma, Times, serif; background: rgb(77, 158, 185) none repeat scroll 0% 0%; width: 100%; float: left;">
                    <div class="container" style="width:590px; margin:auto;margin-top:50px;margin-bottom:50px;">
                        <div class="container1" style="background: #fff;width: 100%;float: left;margin-bottom:50px;">
                            <div class="cont" style="width: 490px;float: left;text-align: center;margin: 25px 0px 0px 43px;">
                                <img src="" style="margin:0 0 20px 0;width:300px;  "><br/><br/>
                                <div class="header" style="font-weight: 600;color: rgb(255, 255, 255);font-size: 30px;
                line-height: 30px;padding: 18px 0px 12px;background-color: rgb(255, 114, 67); font-family: Arial, cursive;">
                                   Purchase Details Info
                                </div>
                                <div class="pay-head" style="font-family: Lato;font-weight: 400;color: rgb(72, 72, 72);font-size: 25px;line-height: 35px; margin-top: 13px;">
                                    Hello '.$_SESSION['firstname']." ".$_SESSION['lastname'].' thanks for purchasing with us.
                                </div>
                                <div class="border" style="width: 500px;text-align: left;height: 1px;background-color: #000;float: left;">
                                </div>
                                <div class="txt" style="font-family: Lato,Arial;font-weight: 400;font-size: 15px;line-height: 23px;
                color: rgb(38, 38, 38);width: 100%;margin-top: 24px;">
                                   <p style="margin: 0px !important;"></p>
                                </div>
                                <div class="amount" style="color: rgb(72, 72, 72);line-height: 35px;font-family: Lato;">
                                    
                                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"> '.$_SESSION['firstname']." ".$_SESSION['lastname'].'thanks for purchasing</h3>
                                    
                                    <h3 style="margin: 8px 0px 10px !important;font-weight: 300;font-size: 20px"><a href="https://upwardint.com/dashboard/eshop-invoice-details.php?inv=<?=$invoice_no;?>"> Invoice No: '.$invoice_no.' </a></h3>
                                  
                                  </div>
                                  
                                   <div class="ttl" style="margin: 14px 0px 0px 69px;width: 357px;font-family: Lato;font-weight: 400;color: rgb(255, 255, 255);font-size: 25px;line-height: 35px;padding: 6px 0px;background-color: rgb(230, 67, 60);">
                   <a href="https://upwardint.com/dashboard/login.php" style="text-decoration:none;color:#fff;"> Login Now </a>
                </div>
                                
                                <div class="line" style="height: 1px;background: rgb(218, 218, 218) none repeat scroll 0% 0%;margin-top: 20px;">
                                </div>
                                <p style="font-family: Lato, Arial; font-weight: 400; font-size: 15px; line-height: 24px; color: #0c0b0c; -webkit-font-smoothing: antialiased; margin: 26px 0px 0px !important;">
                                  Copyrights@Upward International. All Rights Reserved. </p>
                                
                            </div>
                        </div>
                    </div>
                
                </body>
                
                </html>';
                    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';
                    
                //   print_r($email.''.$mail->ErrorInfo);die;
                    
                    if(!$mail->send()) {
                        echo 'Message could not be sent.';
                        echo 'Mailer Error: ' . $mail->ErrorInfo;
                    } else {
                        echo 'Message has been sent';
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
                           
                  
            header('location:dashboard/eshop-invoice-details.php?inv='.$invoice_no);
        
        
        
          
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
   
//     $condition = " where user_id ='".$_SESSION['userpanel_user_id']."'";
//     $f = $mxDb->get_information('user_registration','username,telephone',$condition,true,'assoc');
                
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
        
//         mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["product_id"]."','','".$_SESSION['userpanel_user_id']."','".$invoice_no."','1')");
     
//          $querycheck=mysqli_query($GLOBALS["___mysqli_ston"],"INSERT into payment_status_cart(user_id,amount,name,mobile,invoice_no,status,request_id,paygate_id,paygate_req_id,reference,checksum,cart_details,puc,ag_total,discount,vat) values('".$_SESSION['userpanel_user_id']."','".$_SESSION['final_amount']."','".$f['username']."','".$f['telephone']."','".$invoice_no."','0','','','','','','$stringRepresentation','$puc','','".$_SESSION['discount']."','".$_SESSION['vat']."')");

        
//     }else{
//             $url = 'location:checkout.php?msg=Purchase Amount less';
//             if(isset($_POST['last_url']) && $_POST['last_url'] != ''){
//                 $url = 'location:'.$_POST['last_url'].'?msg=Purchase Amount less';
//             }
//           header($url);
//       }
        
        
//     }else{
//         $url = 'location:checkout.php?msg=All fields are mandatory';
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

//          $url = 'location:checkout.php?msg=Cart is empty';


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
    
    // function _generateInvoiceNo1(){

    //     global $mxDb;
        
    //     $total=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(am_id) as total_inv FROM `amount_detail` ORDER BY am_id DESC")); 
    //     $total_inv=$total['total_inv'];
        
    //     /*$date=date('Y');
    //     $newYear = date('y', strtotime($date. ' + 1 years')); */
    //       $date='2023';
    //       $newYear = '24'; 
        
    //     $invIDs=$total_inv;
    //     $invID = str_pad($invIDs+1, 4, '0', STR_PAD_LEFT);
    //     $rand = 'TWM-INV/'.$date.'-'.$newYear.'/'.$invID;
        
    //     $condition = " where invoice_no='".$rand."'";

    //     $args_invoice = $mxDb->get_information('amount_detail','invoice_no',$condition,true,'assoc');

    //     if(isset($args_invoice['invoice_no'])){

    //         if($args_invoice['invoice_no'] == $rand)

    //             _generateInvoiceNo1();

    //         else

    //             return $rand;

    //     }else

    //         return $rand;

    // }
    
    
function _generateInvoiceNo1() {
    global $mxDb;

    // Get the total count of invoices
    $total = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(am_id) AS total_inv FROM `amount_detail`"));
    $total_inv = $total['total_inv'];
    
    // Get the current year and the next year suffix (e.g., '23' for 2023)
    $date = date('Y'); // Current year in full (e.g., 2023)
    $newYear = date('y', strtotime('+1 year')); // Next year (e.g., '24' for 2024)

    // Generate the invoice ID
    $invIDs = $total_inv;
    $invID = str_pad($invIDs + 1, 4, '0', STR_PAD_LEFT); // Pad the ID with leading zeros

    // Generate the invoice number format
    $rand = 'TWM-INV/'.$date.'-'.$newYear.'/'.$invID;

    // Check if the generated invoice number already exists
    $condition = "WHERE invoice_no='".$rand."'";
    $args_invoice = $mxDb->get_information('amount_detail', 'invoice_no', $condition, true, 'assoc');

    // If the invoice number already exists, generate a new one by looping
    while (isset($args_invoice['invoice_no']) && $args_invoice['invoice_no'] == $rand) {
        $invIDs++;
        $invID = str_pad($invIDs + 1, 4, '0', STR_PAD_LEFT);
        $rand = 'TWM-INV/'.$date.'-'.$newYear.'/'.$invID;
        $args_invoice = $mxDb->get_information('amount_detail', 'invoice_no', $condition, true, 'assoc');
    }

    // Return the unique invoice number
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


   // $invoice_no     =    _generateInvoiceNo1($_SESSION['userpanel_user_id'],$nskt);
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
        header('location:cart.php?msg=please choose shipping method');
        exit();
    }

   if($name!='' && $email!='' && $mobile!='' && $invoice_no!='')
   {
    if($total_purchase_amount>0)
    {

        if(isset($_SESSION["cart_eshop_products"])) {
            mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["product_id"]."','','".$_SESSION['userpanel_user_id']."','".$invoice_no."','1')");
        }
        $val = $_POST['paymentmethod'];
        $puc = $_POST['puc'];
     // if($val=='COF'){
        global $mxDb;
        $date=date("Y-m-d");
       $payment_type=$val;
       $username = $_SESSION['SD_User_Name'];
      $id = $_SESSION['userpanel_user_id'];
      $f['user_id']=$id;

        $total_amount = $_SESSION['final_amount'];
        if($payment_type=='Ewallet'){
            $ewallet_table1="Register Wallet";
            $wallet_type="register_e_wallet";
          //  $wallet_type="shopping_e_wallet";
        }
      
        $condition1 = " where (username='".$username."' || user_id='".$id."')";
        $args_sponsor1 = $mxDb->get_information('user_registration', 'user_id', $condition1, true, 'assoc');
        $paid_id1 = $args_sponsor1['user_id'];
     //  $tran=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select password from user_registration where user_id='".$_SESSION['userpanel_user_id']."'"));
          $tran212_check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where user_id='".$_SESSION['userpanel_user_id']."' and password='".$_POST['transactionpass']."'"));
        if($tran212_check>0){

           $selecting=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select amount from $wallet_type where user_id='".$f['user_id']."'"));
            $request_amount1=$selecting['amount'];
       
        if($request_amount1>=$total_amount)
        {

            $request_amounts1=$request_amount1-$_SESSION['final_amount'];

       mysqli_query($GLOBALS["___mysqli_ston"], "update $wallet_type set amount='$request_amounts1' where user_id='".$f['user_id']."'");

          $total_amount = $_SESSION['final_amount'];
         
            $bv_total = $_SESSION['bv_total'];
        
                $invoice_no = $_SESSION['invoice_no'];
                                   $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
     
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','".$f['user_id']."','0','$total_amount','0','0','".$f['user_id']."','Admin','$date','Product Purchase','Product Purchase','Product Purchase','Product Purchase','$invoice_no','Product Purchase','0','Shopping Wallet',CURRENT_TIMESTAMP,'$urls')");
            
            
                $final_discount = 0;
                if($_SESSION["cart_eshop_products"]!=''){
                    foreach ($_SESSION["cart_eshop_products"] as $cart_itm){
                            $product_qty = $cart_itm["quantity"];
                            $product_name = $cart_itm["product_name"];
                            $product_id = $cart_itm["product_id"];
                            
                      $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='$product_id'"));       
                                $product_price = $cart_itm["product_dp"];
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
                                // if(isset($f['user_id']) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                                //     $discount = ($subtotal * $cart_itm['discount'] / 100);
                                // }
                                $final_discount = $final_discount + $discount;
                                $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$cart_itm['product_color'],'p_size'=>$cart_itm['product_size'],'p_image'=>$nepro['actual_image'],'user_id'=>$f['user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>$delivery_charge,'pv'=>$total_rp,'bv'=>$total_bv,'rp'=>$total_rp, 'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$cart_itm["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent,'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess']);
                                $mxDb->insert_record('eshop_purchase_detail', $insert_array);
                               /* $product_quantity = $nepro['qty'];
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
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'bv'=>$total_bv,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_POST['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess'],'voucher'=>$_SESSION['holiday_voucher1'],'autoship'=>'0'); 
                        $mxDb->insert_record('amount_detail', $insert_array1);
                        
                        
                }else{
                    $statements =mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM cart_autoship WHERE customer_id='".$_SESSION['userpanel_user_id']."' and status='1'");
while($statementdata=mysqli_fetch_array($statements)){
           $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_products where product_id='".$statementdata['product_id']."'"));       
                                 $product_qty = $statementdata["quantity"];
                            $product_name = $nepro["product_name"];
                            $product_id = $nepro["product_id"];
                                $product_price = $nepro["dp"];
                                $subtotal = ($product_price * $product_qty); //calculate Price x Qty
                                $gst_percent=$nepro["product_gst"];
                                $gst=$subtotal*$gst_percent/100;
                              //  $product_color = $cart_itm["product_color"];
                              $product_size = $nepro['size_ids'];
                                $price = $nepro["price"];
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
                                // if(isset($f['user_id']) && $f['user_rank_name'] == 'Affiliate' && $cart_itm['discount'] > 0){
                                //     $discount = ($subtotal * $cart_itm['discount'] / 100);
                                // }
                                $final_discount = $final_discount + $discount;
                                $insert_array = array('invoice_no'=>$invoice_no,'product_name'=>$product_name,'p_color'=>$nepro['color_ids'],'p_size'=>$nepro['size_ids'],'p_image'=>$nepro['actual_image'],'user_id'=>$f['user_id'],'p_id'=>$product_id,'quantity'=>$product_qty,'net_price'=>$subtotal,'price'=>$product_price,'pay_mode'=>$ewallet_table1, 'pay_type'=>$ewallet_table1,'purchase_date'=>$date,'discount'=> $discount,'shipping'=>$delivery_charge,'pv'=>$total_rp,'bv'=>$total_bv,'rp'=>$total_rp, 'gp'=>$total_gp, 'dp'=>$product_price,'basic_dp'=>$basic_dp,'product_type'=>$nepro["product_type"],'gst'=>$gst, 'gst_percent'=>$gst_percent,'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess']);
                                $mxDb->insert_record('eshop_purchase_detail', $insert_array);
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
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'bv'=>$total_bv,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_POST['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess'],'voucher'=>$_SESSION['holiday_voucher1'],'autoship'=>'1'); 
                        $mxDb->insert_record('amount_detail', $insert_array1);
                        
                
                }     
                      
                        
                 

    $income_id1=$f['user_id'];
    $position1='right';
    $user_level1='0';
    
    $udata=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select first_buy_status,repurchase_status from user_registration where user_id='$income_id1'"));
    $first_buy_status  = $udata['first_buy_status'];
    $rep_buy_status  = $udata['repurchase_status'];
    
    
$userid=$f['user_id'];
    
      $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
       mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$user_level','$bv_total','$position','Shopping Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_total','0')");


    } 
    
   $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
     mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_direct values(NULL,'$income_id','$userid','$user_level','$bv_total','$position','Shopping Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_total','0')");
  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds=(direct_bv_ds+$bv_total) where user_id='$income_id'");

    } 

  $user_status = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set self_repurchase=(self_repurchase+$bv_total),autoship_pv=(autoship_pv+$bv_total) where user_id='".$f['user_id']."'");
     
 
        $user_rank = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select rank,autoship_status from user_registration where user_id='".$f['user_id']."'"));
      $rank=$user_rank['rank'];
      $autoship_status=$user_rank['autoship_status'];
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into self_pv_history values(NULL,'".$f['user_id']."','$bv_total','Package Repurchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv_total','1')");
    
   // unilevel_commission($f['user_id'],$f['user_id'],$bv_total,$invoice_no,$bv_total);
       
    $UsDate = date('m-d-Y', strtotime($date));
    $useraddress=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address where invoiceno='$invoice_no' ORDER BY id desc LIMIT 1"));




if($autoship_status==0){
$total_smartship_bv1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select autoship_pv from user_registration where user_id='".$f['user_id']."'"));
if($total_smartship_bv1['autoship_pv']>=25){    
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set `autoship_status`='1',`autoship_date`='$date' where user_id='".$f['user_id']."'");
}  
}

   require 'mailer/PHPMailerAutoload.php';

                    //Create a new PHPMailer instance
                    $mail = new PHPMailer;
                    //Tell PHPMailer to use SMTP
                    $mail->isSMTP();
                    //Enable SMTP debugging
                    // 0 = off (for production use)
                    // 1 = client messages
                    // 2 = client and server messages
                    $mail->SMTPDebug = 0;
                    
                    //Ask for HTML-friendly debug output
                    $mail->Debugoutput = 'html';
                    
                    //Set the hostname of the mail server
                    $mail->Host = "mail.smtp2go.com";
                    
                    //Set the SMTP port number - likely to be 25, 465 or 587
                    $mail->Port = 2525;
                    
                    //Whether to use SMTP authentication
                    $mail->SMTPAuth = true;
                    
                    //Username to use for SMTP authentication
                       $mail->Username = "REMOVED-rotate-this-credential";
                    
                    //Password to use for SMTP authentication
                     $mail->Password = "REMOVED-rotate-this-credential";
                    
                    $mail->SMTPSecure = 'tls';
                    
                    //Set who the message is to be sent from
                    $mail->setFrom('welcome@upwardint.com', 'Upward International');
                    //Set an alternative reply-to address
                    //Set who the message is to be sent to
                    $mail->addAddress($email, 'Upward International');
                    // $mail->addAddress('ellen@example.com');               // Name is optional
                    $mail->addReplyTo($email, 'Upward International');
                    
                    
                    $mail->WordWrap = 50;                                 // Set word wrap to 50 characters
                    $mail->isHTML(true);                                  // Set email format to HTML
                    
                    $mail->Subject = 'ORDER DETAILS';
                    $mail->Body    = '<!DOCTYPE html>
                    <html>
                      <head>
                        <title>Purchase Invoice</title>
                        <link rel="stylesheet" href="styles.css" />
                      </head>
                      <body>
                          <table style="max-width:600px">
                    <tbody>
                    
                    <tr style="background-color:#ffffff" cellpadding="20px">
                    <td colspan="2">
                    <center>
                    <a href="https://upwardint.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://upwardint.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw0AkezBeHrBKeuAtKfq_Q43"><img src="https://upwardint.com/images/Email_logo.png" width="30%" class="CToWUd" data-bit="iit"></a>
                    </center>
                    </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <h4>We Appreciate Your Business!</h4>
                            
                            <p>Dear '.$name." ".$lastname.',</p>
                           
                            <p>Thank you for being part of UPWARD Biotechnology International family. We&#39;re excited to inform you
                                that we&#39;ve received your order placed, and it will be shipped out promptly.</p>
                        </td>
                      </tr>
                    	
                    <td>
                    	<p>
                    	    Your business is invaluable to us, and for that, we extend our sincere THANK YOU. Here are UPWARD order details:
                    	</p>
                    	</td>	
                    <tr>
                    <td colspan="2">
                    <center>
                    <hr>
                    </center>	
                    </td>	
                    </tr>
                    	
                    <tr>
                    <td colspan="2">
                    <center>
                    	
                    	<p style="line-height:1.5em">
                    		Upward Biotechnology International<br>
                    		<a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">support@upwardint.com</a> <br>
                    	</p>
                    	<h2>Products Ordered</h2>
                    	<h3>Invoice Number<br>
                    	<span style="font-weight:500">'.$invoice_no.'</span>
                    	</h2>
                    	<p style="line-height:1.5em">
                    		Invoice Date :  '.$UsDate.'
                    	</p>
                    	<p style="line-height:1.5em">
                    		PV Total : '.$bv_total.'
                    	</p>
                    </center>	
                    </td>	
                    </tr>
                    	
                    <tr>
                    <td colspan="2">
                    <center>
                    	<p></p>
                    	<table style="text-align:left" width="100%">
                    			<tbody>
                    			<tr>
                    				<th>#</th>
                    				<th>Item</th>
                    				<th>$</th>
                    				<th>PV</th>
                    				<th>Qty</th>
                    			</tr>';
     $query1=mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_purchase_detail where invoice_no='$invoice_no'");
    while($upli=mysqli_fetch_array($query1))
    {
        $i++;
        $product_name=$upli['product_name'];
        $product_price=$upli['net_price'];
        $product_pv=$upli['bv'];
        $product_qty=$upli['quantity'];
         $mail->Body  .='<tr>
            <td>'.$i.'</td>
            <td>'.$product_name.'</td>
            <td>'.$product_price.'</td>
            <td>'.$product_pv.'</td>
            <td>'.$product_qty.'</td>
            </tr>';

    }   
                    $mail->Body  .='</tbody>
                    	</table>
                    	<p>For any questions or assistance with your order, please contact support@upwardint.com.</p>
                    </center>	
                    </td>
                    </tr>
                    	
                    <tr style="background-color:#f8f8f8">
                    <td colspan="2">
                    <center>
                    <br>
                    <strong><h5 style="font-family:roboto,sans-serif;font-weight:500;font-size:14px">Reach Out to Us<br>
                    	+1 (469) 269-2082<br>
                    <a href="mailto:support@upwardint.com" rel="noreferrer" target="_blank">support@upwardint.com</a></h5></strong>
                    <br>
                    <p style="font-family:roboto,sans-serif;font-size:14px;font-weight:350;line-height:1.3">© 2023 All rights Reserved<br>
                    	Upward Biotechnology International, LLC<br>
                    	13030 Strike Gold Boulevard,<br>
                    	Frisco, TX 75035<br>
                    	United States</p>
                    <br>
                    <a href="https://www.facebook.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.facebook.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw1ZXckMTL2tHLI6jeMaq6VT"><img src="https://ci4.googleusercontent.com/proxy/eQGT5ACUs7CX3JVCstzjHPzpBzd48hU32645fMAwzGY0bpsAwmcPrm017IBX8O6IroK-IS_8fFyW_5KMLiFrcZSYg4UCXw=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/59/59439.png" alt="Facebook" style="width:20px" class="CToWUd" data-bit="iit"></a> &nbsp;&nbsp;&nbsp;
                    <a href="https://www.instagram.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.instagram.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3YviylsPe8sOiUnvgDlit2"><img src="https://ci6.googleusercontent.com/proxy/GIk5nq64XcU_-L9UveOFe58voIUpADWzc4hqOI6-oINo7MwrJDLoUIWA86BEOdokhXPQQzxCO6M5JHq0ZVarZGpdWZ1TMA=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/87/87390.png" alt="Instagram" style="width:20px" class="CToWUd" data-bit="iit"></a>&nbsp;&nbsp;&nbsp;
                    <a href="https://www.youtube.com/" rel="noreferrer" target="_blank" data-saferedirecturl="https://www.google.com/url?q=https://www.youtube.com/&amp;source=gmail&amp;ust=1699107184321000&amp;usg=AOvVaw3K_xDP1Z6TVPSmV2jTHVnc"><img src="https://ci5.googleusercontent.com/proxy/y41nUJb9gVyu37jOAbTsMnd03JyFmq-g7hX6AyBQ7bF0d6Bd6DW2zb2rwundtlGDloDGtfTpMFS-IA0nKpon_yozBfhyRRC1O24=s0-d-e1-ft#https://cdn-icons-png.flaticon.com/512/1384/1384028.png" alt="Youtube" style="width:20px" class="CToWUd" data-bit="iit"></a><font color="#888888"><br>
                    
                    <p></p>
                    </font>
                    </center>
                    </td>
                    </tr>
                    </tbody>
                    </table>
                    </body>
                    </html>';
                    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';
                    
                //   print_r($email.''.$mail->ErrorInfo);die;
                    
                    if(!$mail->send()) {
                        echo 'Message could not be sent.';
                        echo 'Mailer Error: ' . $mail->ErrorInfo;
                    } else {
                        echo 'Message has been sent';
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
                           
                        header('location:dashboard/eshop-invoice-details.php?inv='.$invoice_no);
                    // }else{
                    //     header('location:checkout.php?msg=Insufficient Credits!!!');
                    // }
                    }else{
                        header('location:checkout.php?msg=Insufficient Fund In Your Shopping Wallets!');
                    }
                    }else{
                        header('location:checkout.php?msg=Please Enter Correct  Password!!!');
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
}


?>

