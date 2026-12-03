<?php 
// Include configuration file  
require_once 'lib/config.php'; 

function _generateInvoiceNo1(){

        global $mxDb;
        
        $total=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT COUNT(am_id) as total_inv FROM `amount_detail` ORDER BY am_id DESC")); 
        $total_inv=$total['total_inv'];
        
        /*$date=date('Y');
        $newYear = date('y', strtotime($date. ' + 1 years')); */
          $date='2023';
          $newYear = '24'; 
        
        $invIDs=$total_inv;
        //$invID = str_pad($invIDs+1, 4, '0', STR_PAD_LEFT);
        $invID = rand(0000,9999);
        $rand = 'TWM-INV/'.$date.'-'.$newYear.'/'.$invID;
        
        $condition = " where invoice_no='".$rand."'";

        $args_invoice = $mxDb->get_information('amount_detail','invoice_no',$condition,true,'assoc');

        if(isset($args_invoice['invoice_no'])){

            if($args_invoice['invoice_no'] == $rand)

                _generateInvoiceNo1();

            else

                return $rand;

        }else

            return $rand;

    }


//$payment_id = $statusMsg = ''; 
$status = 'error'; 
 
// Check whether stripe checkout session is not empty 
if(!empty($_GET['session_id'])){ 
    $session_id = $_GET['session_id']; 
    
    
    
    $query1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from transactions where stripe_checkout_session_id='$session_id'"));
     
    
    if($query1 > 0){ 
        // Transaction details 
        // $transData = $result->fetch_assoc(); 
        // $payment_id = $transData['id']; 
        // $transactionID = $transData['txn_id']; 
        // $paidAmount = $transData['paid_amount']; 
        // $paidCurrency = $transData['paid_amount_currency']; 
        // $payment_status = $transData['payment_status']; 
         
        // $customer_name = $transData['customer_name']; 
        // $customer_email = $transData['customer_email']; 
         
        $status = 'success'; 
        echo $statusMsg = 'Your Payment has been Successful!'; 
        
        
        
    }else{ 
        // Include the Stripe PHP library 
        require_once 'stripe-php-master/init.php'; 
         
        // Set API key 
        //$stripe = new \Stripe\StripeClient('***STRIPE_TEST_SECRET_REMOVED_SET_YOUR_OWN***');
        
        $stripe = new \Stripe\StripeClient(STRIPE_API_KEY);
         
        // Fetch the Checkout Session to display the JSON result on the success page 
        try { 
            $checkout_session = $stripe->checkout->sessions->retrieve($session_id); 
        } catch(Exception $e) {  
            $api_error = $e->getMessage();  
        } 
         
        if(empty($api_error) && $checkout_session){ 
            // Get customer details 
            $customer_details = $checkout_session->customer_details; 
 
            // Retrieve the details of a PaymentIntent 
            try { 
                $paymentIntent = $stripe->paymentIntents->retrieve($checkout_session->payment_intent); 
            } catch (\Stripe\Exception\ApiErrorException $e) { 
                $api_error = $e->getMessage(); 
            } 
             
            if(empty($api_error) && $paymentIntent){ 
                // Check whether the payment was successful 
                if(!empty($paymentIntent) && $paymentIntent->status == 'succeeded'){ 
                    // Transaction details  
                    $transactionID = $paymentIntent->id; 
                    $paidAmount = $paymentIntent->amount; 
                    $paidAmount = ($paidAmount/100); 
                    $paidCurrency = $paymentIntent->currency; 
                    $payment_status = $paymentIntent->status; 
                     
                    // Customer info 
                    $customer_name = $customer_email = ''; 
                    if(!empty($customer_details)){ 
                        $customer_name = !empty($customer_details->name)?$customer_details->name:''; 
                        $customer_email = !empty($customer_details->email)?$customer_details->email:''; 
                    } 
                     
                    // Check if any transaction data is exists already with the same TXN ID 
                    
                    $query2=mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "select id from transactions where txn_id='$transactionID'"));
                    
                   
                    if(!empty($query2)){ 
                        $payment_id = $query2['id']; 
                    }else{ 
                        // Insert transaction data into the database 
                        
                        $query2=mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO transactions (customer_name,customer_email,item_name,item_number,item_price,item_price_currency,paid_amount,paid_amount_currency,txn_id,payment_status,stripe_checkout_session_id,created,modified) VALUES 
                        ('$customer_name','$customer_email','Main Checkout','$productID','$productPrice','$currency','$paidAmount','$paidCurrency','$transactionID','$payment_status','$session_id',NOW(),NOW())"));
                        
                       
                       
                       $amount = $_SESSION['final_amount'] * 100;
     
    $pucself=$_SESSION['puc'];

    $invoice_no     =    _generateInvoiceNo1();
    //$session_id     =   session_id();
    $name           =   $_SESSION['first_name'];
    $lastname       =   $_SESSION['last_name'];
    $line1          =   $_SESSION['address'];
    $line2          =   $_SESSION['address'];
    $email          =   $_SESSION['email'];
    $mobile         =   $_SESSION['telephone'];
    $country        =   $_SESSION['country'];
    $state          =   $_SESSION['states'];
    $city           =   $_SESSION['citys'];
    $pin            =   $_SESSION['zipcode'];
    $Landmark       =   $_SESSION['address'];

    $name_billing   =   $_SESSION['first_nameb'];
    $last_nameb     =   $_SESSION['last_nameb'];
    $emailb         =   $_SESSION['emailb'];
    $mobileb        =   $_SESSION['telephoneb'];
    $lin1b          =   $_SESSION['addressb'];
    $lin2b          =   $_SESSION['addressb'];
    $landmarkb      =   $_SESSION['addressb'];
    $countryb       =  $_SESSION['countryb'];
    $stateb         =   $_SESSION['stateb'];
    $cityb          =   $_SESSION['cityb'];
    $pincodeb       =   $_SESSION['zipcodeb'];
    
    
     $shiptype     =    $_SESSION['shiptype'];
    $_SESSION['email']      =   $email;
    $_SESSION['mobile']     =   $mobile;
    $_SESSION['name']       =   $name." ".$lastname;
    $_SESSION['invoice_no'] =   $invoice_no;
    
    $bv_total = $_SESSION['bv_total'];
    
    //echo  $_SESSION['invoice_no']; die;
    
    $total_purchase_amount = $_SESSION['final_amount'];
    
    if($_SESSION['shiptype1']=='2'){ 
        $total_purchase_amount = $_SESSION['final_amount'];
        $dc = $_SESSION['delivery_charge'];
        $_SESSION['shiptype1']=$_SESSION['shiptype1'];
    }elseif($_SESSION['shiptype1']=='1'){
        $total_purchase_amount = $_SESSION['final_amount']-$_SESSION['delivery_charge'];
        $dc = 0;
        $_SESSION['shiptype1']=$_SESSION['shiptype1'];
   
    }


        if(isset($_SESSION["cart_eshop_products"])) {
            mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$cart_itm["product_id"]."','','".$_SESSION['userpanel_user_id']."','".$invoice_no."','1')");
        }
        $val = $_SESSION['paymentmethod'];
        $puc = $_SESSION['puc'];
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
                        
                        if($cart_itm["quantity"]!=0){
                        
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
                }     
                          if($dc>0){
                            $dtype = '2';
                        }else{
                            $dtype = '1';
                        }
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'bv'=>$total_bv,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_SESSION['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess'],'voucher'=>$_SESSION['holiday_voucher1'],'autoship'=>'0'); 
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
                        
                        $insert_array1= array('invoice_no'=>$invoice_no,'user_id'=>$f['user_id'],'net_amount'=>$total_amount,'payment_mode'=>$ewallet_table1, 'purchase_type'=>'1','total_amount'=>$total_amount, 'payment_date'=>$date, 'status'=>'0', 'purchase_date'=>$date, 'date'=>$date,'bv'=>$total_bv,'dp'=>$total_dp1,'mrp'=>$_SESSION['mrp_amount'],'pp'=>$bv_total,'discount'=>$final_discount,'pin_no'=>$pincodes,'puc'=>$puc,'delivery_charge'=>$_SESSION['delivery_charge'],'delivery_type'=>$_SESSION['shiptype1'],'ttype'=>$_SESSION['purchase_typess'],'buy_type'=>$_SESSION['purchase_typess'],'voucher'=>$_SESSION['holiday_voucher1'],'autoship'=>'1'); 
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

                           unset($_SESSION['delivery_charge']);
                           
                            unset($_SESSION['holiday_active']);
                           unset($_SESSION['holiday_voucher1']);
                           
                           unset($_SESSION['my_urll']);
                           unset($_SESSION['first_name']);
                            unset($_SESSION['last_name']);
                             unset($_SESSION['address']);
                              unset($_SESSION['email']);
                               unset($_SESSION['telephone']);
                                unset($_SESSION['country']);
                                 unset($_SESSION['states']);
                                  unset($_SESSION['citys']);
                                   unset($_SESSION['zipcode']);
                                    unset($_SESSION['address']);
                                     unset($_SESSION['first_nameb']);
                                      unset($_SESSION['last_nameb']);
                                       unset($_SESSION['emailb']);
                                        unset($_SESSION['telephoneb']);
                                         unset($_SESSION['addressb']);
                                          unset($_SESSION['countryb']);
                                           unset($_SESSION['stateb']);
                                            unset($_SESSION['cityb']);
                                             unset($_SESSION['zipcodeb']);
                                              unset($_SESSION['shiptype']);
                                               unset($_SESSION['shiptype1']);
                                                unset($_SESSION['paymentmethod']);
                                                unset($_SESSION['puc']);
                  
            header('location:dashboard/eshop-invoice-details.php?inv='.$invoice_no);
        
              
                       
                       
                       
                       
                       
                       
                       
                    } 
                     
                    $status = 'success'; 
                   echo $statusMsg = 'Your Payment has been Successful!'; 
                }else{ 
                    echo $statusMsg = "Transaction has been failed!"; 
                } 
            }else{ 
                echo $statusMsg = "Unable to fetch the transaction details! $api_error";  
            } 
        }else{ 
            echo $statusMsg = "Invalid Transaction! $api_error";  
        } 
    } 
}else{ 
    echo $statusMsg = "Invalid Request!"; 
} 
?>

