<?php
 ob_start();
include("includes/header.php");

/* Personal Sales Income */

   function commission_of_personal($useridss,$amount,$invoice_no,$package)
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
    
  }

/* Level Commission Code Starts Here*/
      
   function level_commission($useridss,$amount,$invoice_no,$package)
  {
	$date=date('Y-m-d');

	$quta=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$useridss' and level<=5");
	while($quta1=mysqli_fetch_array($quta))
	{
		$income_id=$quta1['income_id'];
		$level=$quta1['level'];
		
		//$ref_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id,rank,ref_id from user_registration where user_id='$income_id'"));
	
    	$der=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select package from lifejacket_subscription where user_id='$income_id' order by id desc limit 1"));
        $current_pack=$der['package'];
        
        $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sponsor_commission from status_maintenance where id='$current_pack'"));
        $direct_per=$comm['sponsor_commission'];
      
        if($level==1){
            
           $spc=$direct_per; 
           
        }else if($level==2){
            
            $spc=5; 

         }else if($level==3 && $current_pack>=2){
                    
            $spc=5; 
                    
         }else if($level==4 && $current_pack>=3){
                    
            $spc=5;
                    
         }else if($level==5 && $current_pack>=4){
                    
            $spc=5;
            
         }else{
            
            $spc=0;
         }
		
    	$withdrawal_commission=$amount*$spc/100;
    	
    	if($withdrawal_commission!='' && $withdrawal_commission!=0 && $current_pack>0)
    	{
    
        $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    	mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");
    	
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Level Income','$current_pack','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");	
    
       	}
       	
      }
       
	}


   /*function commission_of_referal($ref,$useridss,$amount,$invoice_no,$rank)
    {
    	$date=date('Y-m-d');
    	
    	$withdrawal_commission=$rank*$amount/100;
    	
    	if($withdrawal_commission!='' && $withdrawal_commission!=0 && $rank>0)
    	{
    
        $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
    	mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$ref."'");
    	
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$withdrawal_commission','0','0','0','$ref','$useridss','$date','Referral Income','Earn Referral Income from $useridss for $amount Package','$amount','Referral Income','$invoice_no','$rank','0','Income Wallet',CURRENT_TIMESTAMP,'$urls')");	
    
       	}
    
    }*/
    
   /* Sponsor Commission Code Ends Here*/

if(($_POST['package_id']!='') && ($_POST['amount']!='') && ($_POST['pay_pb']!=''))
{
  
    $date=date('Y-m-d');
	$password=$_POST['password'];
    $payment_type=$_POST['pay_mode'];
    $pincodes=$_POST['pin'];
	
	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$userid."'"));
	
    $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$_POST['package_id']."'"));
    $package_name=$comm['name'];
    $pv=$comm['pb'];
    $category=$comm['category'];
    $amount=$comm['amount'];
    
    $pay_amount = $_POST['amount'];
    $pay_pb = $_POST['pay_pb'];
   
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
   
    if ($payment_type=='Activation Wallet') {

	     $t_code1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid' and password='$password'"));
	
    	 if($t_code1>0)
    	 {
    
         }
         else
         {
		    header("Location:upgrade_package.php?msg=Wrong Password");
		    exit;
	     }
    
        $ewalletdetail=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from $ewa where user_id='$userid'"));
		$user_ewalletamt=$ewalletdetail['amount'];
		
        if($user_ewalletamt>=$pay_amount)
        {
 	        mysqli_query($GLOBALS["___mysqli_ston"], "update $ewa set amount=(amount-$pay_amount) where user_id='$userid'");
        }
        else
        {
            header("Location:upgrade_package.php?msg=Insufficient Fund");
			exit;
	    }

    }

//echo $payment_type; die;

    if ($payment_type=='pin') {
    	$pincodes=$_POST['pin'];
    	$walls="E PIN";
    	$password=$pincodes;
    
    	 $condition = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from pins where pin_no='".$pincodes."' and amount='$pay_amount' and status='0' "));
                  
          if($condition>0){
    
          }else{
          	header("Location:upgrade_package.php?msg=Wrong Pin Number !!!");
            exit;
          }
    
          $pin=mysqli_query($GLOBALS["___mysqli_ston"], "update pins set status='1',used_by='$userid',t_date='$date' where pin_no='".$pincodes."'");
    }

		
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
   

    $lfid="LJ".$userid.$rand;
    $invoice_no=$rand;
	  
    mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `amount_diff`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`,`pb_diff`,`category`) VALUES (NULL, '$userid', '".$_POST['package_id']."', '$amount', '$pay_amount', '$walls', '$password', '$invoice_no', '$start', '$end', 'Package Purchase', CURRENT_TIMESTAMP, 'Active', '$invoice_no','$lfid','".$userid."','".$cure['ref_id']."','$pv','$pay_pb','$category')");
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) values('$invoice_no','$userid','0','$pay_amount','0','$userid','$userid','$start','Package Purchase','$category','Package Purchase by $userid ','Package Purchase $userid','$rand','Package Purchase by $userid','0','$walls','$urls')");

    if($cure['designation']=='Free User' || $cure['user_rank_name']=='Free User'){
      mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Paid Member',designation='Paid Member',activation_date='$start' where user_id='$userid'");
   
    }
    
    $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$userid'");
    while($upline=mysqli_fetch_array($upliners))
    {
        $income_id=$upline['income_id'];
    
        $position=$upline['leg'];
    
        $user_level=$upline['level'];
    
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$user_level','$pay_pb','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$pay_pb','0')");
    } 
    
    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_plan='".$_POST['package_id']."',self_repurchase=(self_repurchase+$pv) where user_id='$userid'");

    $package=$_POST['package_id'];

    /*if($cure['ref_id']!='cmp' && $ref_ranks>0){        
        commission_of_referal($ref['ref_id'],$userid,$pay_pb,$invoice_no,$package);
    }*/
    
    if($package==5){
         mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO rank_achiever(`user_id`, `reward_id`,`reward`,`leader_bonus`,`date`,`status`) VALUES ('$userid','1','MANAGER','5','$date','0')");
        
         mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `user_registration` SET `rank`='1',`rank_name`='MANAGER',`rank_slab`='5' where user_id='$userid'");
    }
    
    commission_of_personal($userid,$pay_pb,$invoice_no,$package);
    
    level_commission($userid,$pay_pb,$invoice_no,$package);

    header("Location:package-purchase-report.php?msg=Thank You! You have Successfully Purchase Your Package");
    exit;
			
}

else

{

	?>

     <script type="text/javascript">
        window.location.href='upgrade_package.php?msg=Validation Error Occurs';
     </script>

    <?php

}

?>
