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
    
 
if(($_POST['package_id']!='') && ($_POST['amount']!='') && ($_POST['tax']!='') && ($_POST['pay_pb']!=''))
{ 

    $token = $_POST['stripeToken'];
    $amount = $_POST['amount'];
    $tax = $_POST['tax'];
    $package = $_POST['package_id'];
    $shiptype     =    $_POST['shiptype'];
    $enrollment_fee     =    $_POST['enrollment_fee'];
    
    
    if($f['country']=='UNITED STATES'){
    
    if($shiptype=='1'){ 
        $total_purchase_amount = $amount+$tax +$enrollment_fee;
        $dc = 0;
    }elseif($shiptype=='2'){
        $total_purchase_amount = $amount+$_POST['delivery_charge']+$_POST['tax']+$enrollment_fee;
        $dc = $_POST['delivery_charge'];
    }else{
        header('location:upgrade_package2.php?msg=please choose shipping method');
        exit();
    }
    
    }
    
    
    // echo $total_purchase_amount;
    // echo '<br>';
    // echo $shiptype;
    // echo '<br>';
    // echo $dc;
    // echo '<br>';
    
$taxcal = $tax + $total_purchase_amount;
    
    $total_amount = $taxcal * 100;
   
   \Stripe\Stripe::setApiKey('***STRIPE_LIVE_SECRET_REMOVED_SET_YOUR_OWN***');
    //\Stripe\Stripe::setApiKey('***STRIPE_TEST_SECRET_REMOVED_SET_YOUR_OWN***');
   
    
     try {
        $charge = \Stripe\Charge::create([
            'amount' => $total_amount,  // Amount in cents
            'currency' => 'usd',
            'description' => 'Payment for package',
            'source' => $token,
        ]);

        $date=date('Y-m-d');
	$password=$_POST['password'];
    $payment_type='Online';
    $pincodes=$_POST['pin'];
    
    $puc=$_POST['puc'];
    
	
	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$userid."'"));
	
    $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$_POST['package_id']."'"));
    $package_name=$comm['name'];
    $pv=$comm['pb'];
    $enrollment_fee=$comm['enrollment_fee'];
    $req_pb=$comm['req_pb'];
    $category=$comm['category'];
    $amount=$comm['amount']+$comm['tax']+$enrollment_fee;
    $tax=$comm['tax'];
     $binary_bonus=$comm['binary_bonus'];
     $sponsor_bonus=$comm['sponsor_commission'];
    
    
    $pay_pb = $_POST['pay_pb'];
   
    
    $rand = rand(0000000001,9000000000);
    $start=date('Y-m-d');
    $end = date('Y-m-d', strtotime('+12 months'));
    
    
		
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
   

    $lfid=$userid.$rand;
    $invoice_no=$rand;
	  
    mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, tax, `amount_diff`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`,`pb_diff`,`category`,`puc`,`enrollment_fee`) 
    VALUES (NULL, '$userid', '".$_POST['package_id']."', '$amount', '$tax', '$amount', 'Online', '$token', '$invoice_no', '$start', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','".$userid."','".$cure['ref_id']."','$pv','$pay_pb','$category','$puc','$enrollment_fee')");
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) 
    values('$invoice_no','$userid','0','$amount','0','$userid','$userid','$start','Package Purchase','$category','Package Purchase by $userid ','Package Purchase $userid','$rand','Package Purchase by $userid','0','Online','$urls')");

    if($cure['designation']=='Free User' || $cure['user_rank_name']=='Free User'){
      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set autoship_status='1',user_rank_name='Affiliate',designation='Affiliate',`rank_name`='Affiliate',activation_date='$start',req_pb='$req_pb' where user_id='$userid'");
   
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

    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_plan='".$_POST['package_id']."',self_repurchase=(self_repurchase+$pay_pb) where user_id='$userid'");

    $package=$_POST['package_id'];
    

    if($cure['ref_id']!='cmp'){      
       
        commission_of_referal($cure['ref_id'],$userid,$pay_pb,$invoice_no,$sponsor_bonus,$_POST['package_id']);
    }
    
    
    
    if($package==5){
         mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`date`,`status`) VALUES ('$userid','1','MANAGER','5','$date','0')");
        
         mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='1',`rank_name`='',`rank_slab`='5' where user_id='$userid'");
    }
    
   // commission_of_personal($userid,$pay_amount,$invoice_no,$package);
   
   
    
  
    
    //shipping details
    
    $name           =   $_POST['first_name'];
    $lastname       =   $_POST['last_name'];
    $line1          =   $_POST['address'];
    $line2          =   $_POST['address'];
    $email          =   $_POST['email'];
    $mobile         =   $_POST['telephone'];
    $state          =   $_POST['states'];
    $city           =   $_POST['citys'];
    $pin            =   $_POST['zipcode'];
    $Landmark       =   $_POST['address'];

    $name_billing   =   $_POST['first_nameb'];
    $last_nameb     =   $_POST['last_nameb'];
    $emailb         =   $_POST['emailb'];
    $mobileb        =   $_POST['telephoneb'];
    $lin1b          =   $_POST['addressb'];
    $lin2b          =   $_POST['addressb'];
    $landmarkb      =   $_POST['addressb'];
    $stateb         =   $_POST['stateb'];
    $cityb          =   $_POST['cityb'];
    $pincodeb       =   $_POST['zipcodeb'];
    
    $session_id     =   session_id();
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address_package (FirstName,LastName, EmailID,MobileNumber,Line1,Line2,Landmark,Country,state,City,Pincode,FirstNameB,LastNameB,EmailIDB,MobileNumberB,Line1B,Line2B,LandMarkB,CountryB,stateB,CityB,PinCodeB,SessionID,Status,product_id,prodcut_color,userid,invoiceno,payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$_POST['package_id']."','','$userid','".$lfid."','1')");
   
   
    $i=0;
                foreach($_SESSION['cart_products'] as $cart_productss){
                    
                        if($cart_productss['product_qty']>0){
                    
                $insert_parcel = array(
                     'product_id'=> $cart_productss['product_id'],
                	 'invoice_no'  =>	$lfid, 
                     'product_name'  =>  $cart_productss['product_name'], 
                     'product_qty'  =>  $cart_productss['product_qty'],
                     'user_id'  =>  $f['user_id'],
                     'p_amount'  =>  $cart_productss['product_price'],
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
                     
                     if($nepro['size_ids'] == 29){
                          $ssb= explode(",",$nepro['sub_product']);
                          foreach($ssb as $vallll){
                            $nepro1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select qty from eshop_products where product_id='$vallll'")); 
                            $now_qty=$nepro1['qty']-$cart_productss['product_qty'];
                            $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$vallll'");
                              
                          }
                     }else{
                         $now_qty=$nepro['qty']-$cart_productss['product_qty'];
                         $qur_product = mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set qty='$now_qty' where  product_id='$product_id'");
                     }
                }
                    
                }
   
    header('location:package_purchase_invoice.php?inv='.$lfid);
    //exit;
    } catch (\Stripe\Exception\CardException $e) {
        header('location:upgrade_package2.php?msg="Payment Failed"');
    exit;
    }
    
  
   
			
}

else

{

	?>

     <script type="text/javascript">
        window.location.href='upgrade_package2.php?msg=Validation Error Occurs';
     </script>

    <?php

}

?>
