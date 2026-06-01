<?php 
 ob_start();
include("includes/header.php");
require_once '../stripe/vendor/autoload.php'; 

   function level_commission($useridss,$purchaser,$amount,$invoice_no,$package)
  {

	$date=date('Y-m-d');

	$quta=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$useridss' and level<=3");
	while($quta1=mysqli_fetch_array($quta))
	{
	    $income_id=$quta1['income_id'];
		$level=$quta1['level'];
	    
	    $direct_dwnId=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$income_id'"));
	    
                	    if($level==1){
            
                             $spc=20; 
                               
                            }else if($level==2){
                                
                                $spc=10; 
                    
                             }else if($level==3){
                                        
                                $spc=5; 
                                        
                             }else{
                                
                                $spc=0;
                             }
                    		
                        	$withdrawal_commission=$amount*$spc/100;
                        	
                        	if($withdrawal_commission!='' && $withdrawal_commission!=0 && $direct_dwnId['user_plan']>0)
                        	{
                        
                            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                        
                        
                        	
                            mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Fast Mentorship Bonus','Fast Mentorship Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");	
                        
                           	}else{
                                 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit_leps values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Fast Mentorship Bonus','Fast Mentorship Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$purchaser')");  
                            }
                	    
		

        
       	
      }
       
	}


   function commission_of_referal($ref,$useridss,$amount,$invoice_no,$spon_comm,$package)
    {
    	$date=date('Y-m-d');
    	$spon_comms=$amount*$spon_comm/100;
    	$withdrawal_commission=$spon_comms;
    	
    	if($withdrawal_commission!='' && $withdrawal_commission!=0)
    	{
    
        $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
      $direct_dwnId=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$ref'"));
        if ($direct_dwnId['user_plan']>0) {
         
    
    
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$withdrawal_commission','0','0','0','$ref','$useridss','$date','Fast Start Income','$package','$amount','Fast Start Income','$invoice_no','$spon_comm','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");	
        
        }else{
             mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit_leps values(NULL,'$invoice_no','$ref','$withdrawal_commission','0','0','0','$ref','$useridss','$date','Fast Start Income','$package','$amount','Fast Start Income','$invoice_no','$spon_comm','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");  
        }
      level_commission($ref,$useridss,$withdrawal_commission,$invoice_no,$package);
       	}
    
    }
    
    


//$payment_id = $statusMsg = ''; 
$status = 'error'; 
 
// Check whether stripe checkout session is not empty 
if(!empty($_GET['session_id'])){ 
    $session_id = $_GET['session_id']; 
    
    
    
    $query1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select id from transactions where stripe_checkout_session_id='$session_id'"));
     
    
    if($query1 > 0){ 
       
        $status = 'success'; 
        echo $statusMsg = 'Your Payment has been Successful!'; 
        
        
        
    }else{ 
      

if(($_SESSION['package_id']!='') && ($_SESSION['amount']!='') && ($_SESSION['tax']!='') && ($_SESSION['pay_pb']!=''))
{
    $amount     =  $_SESSION['amount'];
    $tax        =  $_SESSION['tax'];
    $package    =  $_SESSION['package_id'];
    $shiptype   =  $_SESSION['shiptype'];
    $discount   =  $_SESSION['discount'];
    

    if($shiptype=='1'){ 
        $total_purchase_amount = $amount+$tax;
        $dc = 0;
    }elseif($shiptype=='2'){
        $total_purchase_amount = $amount+$_SESSION['delivery_charge']+$_SESSION['tax'];;
        $dc = $_SESSION['delivery_charge'];
    }else{
        header('location:upgrade_package.php?msg=please choose shipping method');
        exit();
    }
    
    // echo $total_purchase_amount;
    // echo '<br>';
    // echo $shiptype;
    // echo '<br>';
    // echo $dc;
    // echo '<br>';

        
        // Include the Stripe PHP library 
    require_once '../stripe-php-master/init.php'; 
         
        // Set API key 
       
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
                        
                        $query2=mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO transactions (user_id,customer_name,customer_email,item_name,item_number,item_price,item_price_currency,paid_amount,paid_amount_currency,txn_id,payment_status,stripe_checkout_session_id,created,modified) VALUES 
                        ('$userid','$customer_name','$customer_email','Package Buy','$productID','$productPrice','$currency','$paidAmount','$paidCurrency','$transactionID','$payment_status','$session_id',NOW(),NOW())"));
                        
                       


    $date=date('Y-m-d');
	$password=$_SESSION['password'];
    $payment_type='Online';
    $pincodes=$_SESSION['pin'];
    $puc=$_SESSION['puc'];

	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$userid."'"));
	
    $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$_SESSION['package_id']."'"));
    $package_name=$comm['name'];
     $req_pb=$comm['req_pb'];
    $category=$comm['category'];
    //$amount=$comm['amount']+$comm['tax'];
    $tax=$comm['tax'];
    $binary_bonus=$comm['binary_bonus'];
    $sponsor_bonus=$comm['sponsor_commission'];
    
    
    $pay_pb = $_SESSION['pay_pb'];
   
    
    $rand = rand(0000000001,9000000000);
    $start=date('Y-m-d');
    $end = date('Y-m-d', strtotime('+12 months'));
    
    
		
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
   

    $lfid=$userid.$rand;
    $invoice_no=$rand;
	  
    mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, tax, `amount_diff`,`discount`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`,`pb_diff`,`category`,`puc`) 
    VALUES (NULL, '$userid', '".$_SESSION['package_id']."', '$amount', '$tax', '$amount','$discount', 'Online', '$token', '$invoice_no', '$start', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','".$userid."','".$cure['ref_id']."','$pay_pb','$pay_pb','$category','$puc')");
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) 
    values('$invoice_no','$userid','0','$amount','0','$userid','$userid','$start','Package Purchase','$category','Package Purchase by $userid ','Package Purchase $userid','$rand','Package Purchase by $userid','0','Online','$urls')");

    if($cure['designation']=='Free User' || $cure['user_rank_name']=='Free User'){
      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Affiliate',designation='Affiliate',`rank_name`='Affiliate',activation_date='$start',req_pb='$req_pb' where user_id='$userid'");
   
    }
    
    $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$user_level','$pay_pb','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$pay_pb','0')");


    } 
    
  $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_direct values(NULL,'$income_id','$userid','$user_level','$pay_pb','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$pay_pb','0')");
    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds=(direct_bv_ds+$pay_pb) where user_id='$income_id'");

    } 

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds=(direct_bv_ds+$pay_pb),req_pb='$req_pb' where user_id='$userid'");

    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_plan='".$_SESSION['package_id']."',self_repurchase=(self_repurchase+$pay_pb) where user_id='$userid'");

    $package=$_SESSION['package_id'];
    

    if($cure['ref_id']!='cmp'){      
       
        commission_of_referal($cure['ref_id'],$userid,$pay_pb,$invoice_no,$sponsor_bonus,$_SESSION['package_id']);
    }
    
    
    
    if($package==5){
         mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`date`,`status`) VALUES ('$userid','1','MANAGER','5','$date','0')");
        
         mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='1',`rank_name`='',`rank_slab`='5' where user_id='$userid'");
    }
    
  // commission_of_personal($userid,$pay_amount,$invoice_no,$package);
   
   
    
  
    
    //shipping details
    
    $name           =   $_SESSION['first_name'];
    $lastname       =   $_SESSION['last_name'];
    $line1          =   $_SESSION['address'];
    $line2          =   $_SESSION['address'];
    $email          =   $_SESSION['email'];
    $mobile         =   $_SESSION['telephone'];
    $state          =   $_SESSION['state'];
    $city           =   $_SESSION['city'];
    $pin            =   $_SESSION['zipcode'];
    $Landmark       =   $_SESSION['address'];

    $name_billing   =   $_SESSION['first_nameb'];
    $last_nameb     =   $_SESSION['last_nameb'];
    $emailb         =   $_SESSION['emailb'];
    $mobileb        =   $_SESSION['telephoneb'];
    $lin1b          =   $_SESSION['addressb'];
    $lin2b          =   $_SESSION['addressb'];
    $landmarkb      =   $_SESSION['addressb'];
    $stateb         =   $_SESSION['stateb'];
    $cityb          =   $_SESSION['cityb'];
    $pincodeb       =   $_SESSION['zipcodeb'];
    
    $session_id     =   session_id();
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address_package (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$_SESSION['package_id']."','','$userid','".$lfid."','1')");
   
   
    $i=0;
                foreach($_SESSION['cart_products'] as $cart_productss){
                $insert_parcel = array(
                     'product_id'=> $cart_productss['product_id'],
                	 'invoice_no'  =>	$lfid, 
                     'product_name'  =>  $cart_productss['product_name'], 
                     'product_qty'  =>  $cart_productss['product_qty'],
                     'user_id'  =>  $f['user_id'],
                     'p_amount'  =>  $cart_productss['product_dp'],
                     'pv'  =>  $cart_productss['product_pv'],
                     'package_amount' =>    $amount,
                     'total_amt' =>    $total_purchase_amount,
                     'delivery_charge' =>    $dc,
                     'package_id' =>    $cart_productss['pack_id'],
                      'type' =>    "Upgrade"
                      );
                      $mxDb->insert_record('parcel', $insert_parcel);
                     $i++;
                     $product_id = $cart_productss['product_id'];
                     $nepro=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select qty from eshop_products where product_id='$product_id'")); 
                     $now_qty=$nepro['qty']-$cart_productss['product_qty'];
                     $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");
                }
                
                $i=0;
                
                $rand1 = rand(0000000001,9000000000);
                $lfid1=$userid.$rand1;
                
               // $total_smartship_amount = 
               
               if($_SESSION['scart_products']){
                   
                foreach($_SESSION['scart_products'] as $scart_productss){
                    
                    $totalautoshipamt += $scart_productss['sproduct_dp']*$scart_productss['sproduct_qty'];
                    
                    
                $insert_parcel = array(
                     'product_id'=> $scart_productss['sproduct_id'],
                	 'invoice_no'  =>	$lfid1, 
                     'product_name'  =>  $scart_productss['sproduct_name'], 
                     'product_qty'  =>  $scart_productss['sproduct_qty'],
                     'user_id'  =>  $f['user_id'],
                     'p_amount'  =>  $scart_productss['sproduct_dp'],
                    
                     'delivery_charge' =>    $dc,
                     'tax' =>    $scart_productss['sproduct_gst'],
                     'package_id' =>    $scart_productss['spack_id'],
                      'type' =>    "Upgrade"
                      );
                      $mxDb->insert_record('smartship_parcel', $insert_parcel);
                     $i++;
                }
                
                
                
                //create Stripe Subscription
                
            
                // \Stripe\Stripe::setApiKey(SSTRIPE_API_KEY);
                
                // $planPriceCents = round($totalautoshipamt*100); 
               
                // // Add customer to stripe 
                //     try {   
                //         //$customer = $stripe->customer->create([
                //         $customer = \Stripe\Customer::create([ 
                //             'name' => $name . ' ' . $lastname,  
                //             'email' => $email 
                //         ]);  
                //     }catch(Exception $e) {   
                //         $api_error = $e->getMessage();   
                //     } 
                     
                //     if(empty($api_error) && $customer){ 
                //         try { 
                //             // Create price with subscription info and interval 
                //             $price = \Stripe\Price::create([ 
                //                 'unit_amount' => $planPriceCents, 
                //                 'currency' => 'usd', 
                //                 'recurring' => ['interval' => 'month', 'interval_count' => '1'], 
                //                 'product_data' => ['name' => 'packname'], 
                //             ]); 
                //         } catch (Exception $e) {  
                //             $api_error = $e->getMessage(); 
                //         } 
                         
                //         if(empty($api_error) && $price){ 
                //             // Create a new subscription 
                //             try { 
                //                 $subscription = \Stripe\Subscription::create([ 
                //                     'customer' => $customer->id, 
                //                     'items' => [[ 
                //                         'price' => $price->id, 
                //                     ]], 
                //                     'payment_behavior' => 'default_incomplete', 
                //                     'payment_settings' => ['save_default_payment_method' => 'on_subscription'], 
                //                     'expand' => ['latest_invoice.payment_intent'], 
                //                 ]); 
                //             }catch(Exception $e) { 
                //                 $api_error = $e->getMessage(); 
                //             } 
                             
                //             if(empty($api_error) && $subscription){ 
                //                 $output = [ 
                //                     'subscriptionId' => $subscription->id, 
                //                     'clientSecret' => $subscription->latest_invoice->payment_intent->client_secret, 
                //                     'customerId' => $customer->id 
                //                 ]; 
                             
                //                 //echo json_encode($output); 
                //             }else{ 
                //                 echo json_encode(['3error' => $api_error]); 
                //             } 
                //         }else{ 
                //             echo json_encode(['2error' => $api_error]); 
                //         } 
                //     }else{ 
                //         echo json_encode(['1error' => $api_error]); 
                //     }
                
                
                \Stripe\Stripe::setApiKey(STRIPE_API_KEY);
                
                $TaxAmount = ($totalautoshipamt * 7/100);
                
                $ttttoooo = $totalautoshipamt + $dc + $TaxAmount;

                $planPriceCents = round($ttttoooo * 100);
                
                // Add customer to stripe
                try {
                    $customer = \Stripe\Customer::create([
                        'name' => $name . ' ' . $lastname,
                        'email' => $email
                    ]);
                } catch (Exception $e) {
                    $api_error = $e->getMessage();
                }
                
                if (empty($api_error) && $customer) {
                    try {
                        // Create price with subscription info and interval
                        $price = \Stripe\Price::create([
                            'unit_amount' => $planPriceCents,
                            'currency' => 'usd',
                            'recurring' => ['interval' => 'day', 'interval_count' => 28],
                            'product_data' => ['name' => 'Smartship'],
                        ]);
                    } catch (Exception $e) {
                        $api_error = $e->getMessage();
                    }
                
                    if (empty($api_error) && $price) {
                        // Create a new subscription with a trial period of 28 days
                        try {
                            $subscription = \Stripe\Subscription::create([
                                'customer' => $customer->id,
                                'items' => [[
                                    'price' => $price->id,
                                ]],
                                'trial_end' => strtotime("+28 days"), // Trial period of 28 days
                                'expand' => ['latest_invoice.payment_intent'],
                            ]);
                        } catch (Exception $e) {
                            $api_error = $e->getMessage();
                        }
                
                        if (empty($api_error) && $subscription) {
                           
                            $customerId = $customer->id;
                            $subscriptionId = $subscription->id;
                            $paymentIntentId = $subscription->latest_invoice->payment_intent->id;
                            $packageId = $_SESSION['package_id']; // Replace with the actual package ID
                            $smart_name = $_SESSION['smart_name'];
                            $planPriceId = $price->id; // Replace with the actual price ID
                            $defaultPaymentMethod = $customer->invoice_settings->default_payment_method;
                            $defaultSource = $customer->default_source;
                            //$paidAmount = $totalautoshipamt;
                            $customerName = $name . ' ' . $lastname;
                            $customerEmail = $email;
                            $planPeriodStart = date('Y-m-d H:i:s', $subscription->current_period_start);
                            $planPeriodEnd = date('Y-m-d H:i:s', $subscription->current_period_end);
                            $created = date('Y-m-d H:i:s');
                            $status = 'active';
                            $dateee= date('Y-m-d');
                            
                            $query2=mysqli_fetch_assoc(mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO user_smartship (user_id, smart_name,package_id,invoice_no, stripe_customer_id, stripe_plan_price_id, stripe_payment_intent_id, stripe_subscription_id, default_payment_method, default_source, paid_amount, customer_name, customer_email, plan_period_start, plan_period_end, created, status)
                            VALUES ('$userid','$smart_name', '$packageId', '$lfid1','$customerId', '$planPriceId', '$paymentIntentId', '$subscriptionId', '$defaultPaymentMethod', '$defaultSource', '$ttttoooo', '$customerName', '$customerEmail', '$planPeriodStart', '$planPeriodEnd', '$created', '$status')"));
                                
                            mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set autoship_status='1',autoship_date='$dateee' where user_id='$userid'");    
                
                       
                        $name_billings  =   $_SESSION['sfirst_name'];
                        $last_names     =   $_SESSION['slast_name'];
                        $emails         =   $_SESSION['semail'];
                        $mobiles        =   $_SESSION['stelephone'];
                        $lin1s          =   $_SESSION['saddress'];
                        $lin2s          =   $_SESSION['saddress'];
                        $landmarks      =   $_SESSION['saddress'];
                        $states         =   $_SESSION['sstate'];
                        $citys          =   $_SESSION['scity'];
                        $pincodes       =   $_SESSION['szipcode'];
                        
                        
                        //mysqli_query($GLOBALS["___mysqli_ston"], "insert into smartship_shipping_billing_address (FirstName,LastName,EmailID,MobileNumber,Line1,Line2,LandMark,Country,state,City,PinCode,Status,userid) values('".$name_billings."','".$last_names."','".$emails."','".$mobiles."','".$lin1s."','".$lin2s."','".$landmarks."','".$countrys."','".$states."','".$citys."','".$pincodes."','1','$userid')");
                       
                           
                          mysqli_query($GLOBALS["___mysqli_ston"], "insert into smartship_shipping_billing_address (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,
                            FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,Status,userid,invoiceno) 
                            values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billings."','".$last_names."','".$emails."','".$mobiles."','".$lin1s."','".$lin2s."','".$landmarks."','".$countrys."','".$states."','".$citys."','".$pincodes."','1','$userid','".$lfid1."')");
                            
                           
                           
                            //echo json_encode($output);
                        } else {
                            echo json_encode(['error' => $api_error]);
                        }
                    } else {
                        echo json_encode(['error' => $api_error]);
                    }
                } else {
                    echo json_encode(['error' => $api_error]);
                }
                
               }

                
                //exit;
                
                    unset($_SESSION['package_id']);
                    unset($_SESSION['scart_products']);
                    unset($_SESSION['cart_products']);

                           unset($_SESSION['amount']);
                           
                            unset($_SESSION['tax']);
                           unset($_SESSION['pay_pb']);
                           
                           unset($_SESSION['pin']);
                           unset($_SESSION['last_url']);
                           unset($_SESSION['first_name']);
                            unset($_SESSION['last_name']);
                             unset($_SESSION['address']);
                              unset($_SESSION['email']);
                               unset($_SESSION['telephone']);
                                unset($_SESSION['country']);
                                 unset($_SESSION['state']);
                                  unset($_SESSION['city']);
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
                                                
                                                unset($_SESSION['sfirst_name']);
                                                unset($_SESSION['slast_name']);
                                                unset($_SESSION['semail']);
                                                unset($_SESSION['stelephone']);
                                                unset($_SESSION['saddress']);
                                                unset($_SESSION['saddress']);
                                                unset($_SESSION['saddress']);
                                                unset($_SESSION['sstate']);
                                                unset($_SESSION['scity']);
                                                unset($_SESSION['szipcode']);
                                                unset($_SESSION['smart_name']);
   
    header('location:package_purchase_invoice.php?inv='.$lfid);
        
                        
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
    }
}else{ 
    echo $statusMsg = "Invalid Request!"; 
} 
?>

