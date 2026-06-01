<?php
 ob_start();
include("includes/header.php");

// echo '<pre>';
// print_r($_POST);
// echo '</pre>';
// exit;

/* Personal Sales Income */

/*   function commission_of_personal($useridss,$amount,$invoice_no,$package)
  {
    	$date=date('Y-m-d');
    	
    	$spc=10;
    	
    	$withdrawal_commission=$amount*$spc/100;
    	
    	if($withdrawal_commission!='' && $withdrawal_commission!=0)
    	{
    
        $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    	mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$useridss."'");
    	
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$useridss','$withdrawal_commission','0','0','0','$useridss','$useridss','$date','Personal Sales Income','Earn Personal Sales Income from $useridss for $amount Package','$amount','$spc','$invoice_no','$package','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");	
    
       	}
    
  }*/

/* Level Commission Code Starts Here*/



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
    
   /* Sponsor Commission Code Ends Here*/
   
   //echo  '<pre>';print_r($_POST);die;

if(($_POST['package_id']!='') && ($_POST['amount']!='') && ($_POST['pay_pb']!=''))
{
 // print_r($_POST);die;
    $date=date('Y-m-d');
	$password=$_POST['password'];
    $payment_type=$_POST['pay_mode'];
    $pincodes=$_POST['pin'];
    
    $puc=$_POST['puc'];
    $amount=$_POST['amount'];
    
	
	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$userid."'"));
	
    $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$_POST['package_id']."'"));
    $package_name=$comm['name'];
    $pv=$comm['pb'];
    $req_pb=$comm['req_pb'];
    $category=$comm['id'];
   // $amount=$comm['amount'];
    $enrollment_fee=$comm['enrollment_fee'];
     $binary_bonus=$comm['binary_bonus'];
     $sponsor_bonus=$comm['sponsor_commission'];
    
    
    $pay_pb = $_POST['pay_pb'];
    $tax = 0;
    
     $shiptype     =    $_POST['shiptype'];
    
   if($shiptype=='1'){ 
        $total_purchase_amount = $amount + $tax +$enrollment_fee;
        $dc = 0;
    }elseif($shiptype=='2'){
        $total_purchase_amount = $amount+$_POST['delivery_charge'] + $tax +$enrollment_fee;
        $dc = $_POST['delivery_charge'];
    }else{
        header('location:upgrade_package2.php?msg=please choose shipping method');
        exit();
    }
    
    $pay_amount = $total_purchase_amount;
   
    if($payment_type=='Activation Wallet')
    {
        $payment_mode=$_POST['pay_mode'];
        $ewa='register_e_wallet';
        $walls="Activation Wallet";
    }
     
    if($payment_type=='ROI Wallet')
    {
        $payment_mode=$_POST['pay_mode'];
        $ewa='roi_e_wallet';
        $walls="ROI Wallet";
    }
     
    $rand = rand(0000000001,9000000000);
    $start=date('Y-m-d');
    $end = date('Y-m-d', strtotime('+12 months'));
    
    //echo $_POST['package_id']; echo "<br>"; echo $_POST['pay_mode']; echo "<br>"; echo $_POST['amount']; echo "<br>"; echo $_POST['pay_pb']; echo "<br>"; echo $_puc; die;
   
     if ($payment_type=='Activation Wallet') {

     $t_code1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid' and password='$password'"));

	 if($t_code1>0)
	 {

     }
     else
     {
	    header("Location:upgrade_package2.php?msg=Wrong Password");
	    exit;
     }
    
        $ewalletdetail=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from $ewa where user_id='$userid'"));
		$user_ewalletamt=$ewalletdetail['amount'];
		
// 		echo $user_ewalletamt;
// 		echo '<br>';
// 		echo $pay_amount;
		
// 		echo '<br>';
		
	
		
		$rest_amt = round($user_ewalletamt) - round($pay_amount);
		
		$minus_amt = round($pay_amount);

        if($rest_amt >= '0')
        {
 	        mysqli_query($GLOBALS["___mysqli_ston"], "update $ewa set amount=(amount-$minus_amt) where user_id='$userid'");
        }
        else
        {
            header("Location:upgrade_package2.php?msg=Insufficient Fund");
			exit;
	    }
	    
    }
    

    if ($payment_type=='pin') {
    	$pincodes=$_POST['pin'];
    	$walls="E PIN";
    	$password=$pincodes;
    
    	 $condition = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pins where pin_no='".$pincodes."' and amount='$pay_amount' and status='0' "));
                  
          if($condition>0){
    
          }else{
          	header("Location:upgrade_package2.php?msg=Wrong Pin Number !!!");
            exit;
          }
    
          $pin=mysqli_query($GLOBALS["___mysqli_ston"], "update pins set status='1',used_by='$userid',t_date='$date' where pin_no='".$pincodes."'");
    }

		
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
   

    $lfid=$userid.$rand;
    $invoice_no=$rand;
	  
    mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`,`tax`, `amount_diff`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`,`pb_diff`,`category`,`puc`,`enrollment_fee`) 
    VALUES (NULL, '$userid', '".$_POST['package_id']."', '$amount','$tax', '$pay_amount', '$walls', '$password', '$invoice_no', '$start', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','".$userid."','".$cure['ref_id']."','$pv','$pay_pb','$category','$puc','$enrollment_fee')");
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) 
    values('$invoice_no','$userid','0','$pay_amount','0','$userid','$userid','$start','Package Purchase','$category','Package Purchase by $userid ','Package Purchase $userid','$rand','Package Purchase by $userid','0','$walls','$urls')");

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


    mysqli_query($GLOBALS["___mysqli_ston"], "insert into self_pv_history_activation values(NULL,'$userid','$pay_pb','Package Activation Amount','$date',CURRENT_TIMESTAMP,'0','$pay_pb','1')");



    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_plan='".$_POST['package_id']."',self_repurchase=(self_repurchase+$pay_pb),autoship_pv=(autoship_pv+$pay_pb) where user_id='$userid'");


 $user_rank = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select autoship_status from user_registration where user_id='$userid'"));
 $autoship_status=$user_rank['autoship_status'];
if($autoship_status==0){
$total_smartship_bv1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select autoship_pv from user_registration where user_id='$userid'"));
if($total_smartship_bv1['autoship_pv']>=25){    
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set `autoship_status`='1',`autoship_date`='$date' where user_id='$userid'");
}  
}    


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
    $country        =   $_POST['countrys'];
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
    $countryb       =   $_POST['countryb'];
    $pincodeb       =   $_POST['zipcodeb'];
    
    $session_id     =   session_id();
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into product_shipping_billing_address_package (FirstName, LastName, EmailID, MobileNumber, Line1, Line2, Landmark, Country, state, City, Pincode, FirstNameB, LastNameB, EmailIDB, MobileNumberB, Line1B, Line2B, LandMarkB, CountryB, stateB, CityB, PinCodeB, SessionID, Status, product_id, prodcut_color, userid, invoiceno, payment_status) values('".$name."','".$lastname."','".$email."','".$mobile."','".$line1."','".$line2."','".$Landmark."','".$country."','".$state."','".$city."','".$pin."','".$name_billing."','".$last_nameb."','".$emailb."','".$mobileb."','".$lin1b."','".$lin2b."','".$landmarkb."','".$countryb."','".$stateb."','".$cityb."','".$pincodeb."','".$session_id."','1','".$_POST['package_id']."','','$userid','".$lfid."','1')");
    
    //close shipping details
    
    //header("Location:package-purchase-report.php?msg=Thank You! You have Successfully Purchase Your Package");
    
    
    $i=0;
                foreach($_SESSION['cart_products'] as $cart_productss){
                    
                    if($cart_productss['product_qty']>0){
                $insert_parcel = array(
                     'product_id'=> $cart_productss['product_id'],
                	 'invoice_no'  =>	$lfid, 
                	 'pv'  =>	$pay_pb, 
                     'product_name'  =>  $cart_productss['product_name'], 
                     'product_qty'  =>  $cart_productss['product_qty'],
                     'user_id'  =>  $f['user_id'],
                     'p_amount'  =>  $cart_productss['product_dp'],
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
                }
    
    
    header('location:package_purchase_invoice.php?inv='.$lfid);
    exit;
			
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
