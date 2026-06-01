<?php
ob_start();
include("includes/header.php");




/* Sponsor Commission Code Starts Here*/
function commission_of_referal($ref,$useridss,$amount,$invoice_no,$packages)
{
	$date=date('Y-m-d');
	$commpac=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from lifejacket_subscription where user_id='".$ref."' order by id desc limit 0,1"));
	$commpac1=$commpac['package'];

	$comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$commpac1."'"));
	$spc=$comm['sponsor_commission'];
	
	$withdrawal_commission=$spc*$amount/100;

	$rwallets=$withdrawal_commission*60/100;
	$rwallets1=$withdrawal_commission*20/100;
	$rwallets2=$withdrawal_commission*10/100;
	$rwallets3=$withdrawal_commission*10/100;

	$rwalletss=$rwallets*0/100;
	$rwalletss1=$rwallets1*0/100;
	$rwalletss2=$rwallets2*0/100;
	$rwalletss3=$rwallets3*0/100;

	$rwallet=$rwallets-$rwalletss;
	$rwallet1=$rwallets1-$rwalletss1;
	$rwallet2=$rwallets2-$rwalletss2;
	$rwallet3=$rwallets3-$rwalletss3;


	if($withdrawal_commission!='' && $withdrawal_commission!=0)
	{

		
    	$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

	mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='".$ref."'");
	mysqli_query($GLOBALS["___mysqli_ston"], "update final_compounding_wallet set amount=(amount+$rwallet1) where user_id='".$ref."'");
	mysqli_query($GLOBALS["___mysqli_ston"], "update final_forex_wallet set amount=(amount+$rwallet2) where user_id='".$ref."'");
	mysqli_query($GLOBALS["___mysqli_ston"], "update final_lotto_wallet set amount=(amount+$rwallet3) where user_id='".$ref."'");

    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet','0','$rwalletss','$ref','$useridss','$date','Referral Income','Earn Referral Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Referral Income','$invoice_no','Referral Income','0','E Wallet',CURRENT_TIMESTAMP,'$urls')");	


    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet1','0','$rwalletss1','$ref','$useridss','$date','Referral Income','Earn Referral Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Referral Income','$invoice_no','Referral Income','0','Compound Wallet',CURRENT_TIMESTAMP,'$urls')");	

    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet2','0','$rwalletss2','$ref','$useridss','$date','Referral Income','Earn Referral Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Referral Income','$invoice_no','Referral Income','0','Forex Wallet',CURRENT_TIMESTAMP,'$urls')");	

    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet3','0','$rwalletss3','$ref','$useridss','$date','Referral Income','Earn Referral Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Referral Income','$invoice_no','Referral Income','0','Lotto Wallet',CURRENT_TIMESTAMP,'$urls')");	


       spill_over_binary_income_level1($ref,$useridss,$amount,$invoice_no,$packages);


   	}

}
/* Sponsor Commission Code Ends Here*/




function spill_over_binary_income_level1($ref,$useridss,$amount,$invoice_no,$packages)
{
	$refcount=0;
	$date=date('Y-m-d');
	$refcount=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where ref_id='$ref'"));
	if($refcount>2)
	{
		$withdrawal_commission=$amount*3/100;

		$rwallets=$withdrawal_commission*60/100;
		$rwallets1=$withdrawal_commission*20/100;
		$rwallets2=$withdrawal_commission*10/100;
		$rwallets3=$withdrawal_commission*10/100;

		$rwalletss=$rwallets*0/100;
		$rwalletss1=$rwallets1*0/100;
		$rwalletss2=$rwallets2*0/100;
		$rwalletss3=$rwallets3*0/100;

		$rwallet=$rwallets-$rwalletss;
		$rwallet1=$rwallets1-$rwalletss1;
		$rwallet2=$rwallets2-$rwalletss2;
		$rwallet3=$rwallets3-$rwalletss3;


		if($withdrawal_commission!='' && $withdrawal_commission!=0)
		{

			
	    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

		mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='".$ref."'");
		mysqli_query($GLOBALS["___mysqli_ston"], "update final_compounding_wallet set amount=(amount+$rwallet1) where user_id='".$ref."'");
		mysqli_query($GLOBALS["___mysqli_ston"], "update final_forex_wallet set amount=(amount+$rwallet2) where user_id='".$ref."'");
		mysqli_query($GLOBALS["___mysqli_ston"], "update final_lotto_wallet set amount=(amount+$rwallet3) where user_id='".$ref."'");

	    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet','0','$rwalletss','$ref','$useridss','$date','Leadership Income','Earn Leadership Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Leadership Income','$invoice_no','Leadership Income','0','E Wallet',CURRENT_TIMESTAMP,'$urls')");	


	    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet1','0','$rwalletss1','$ref','$useridss','$date','Leadership Income','Earn Leadership Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Leadership Income','$invoice_no','Leadership Income','0','Compound Wallet',CURRENT_TIMESTAMP,'$urls')");	

	    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet2','0','$rwalletss2','$ref','$useridss','$date','Leadership Income','Earn Leadership Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Leadership Income','$invoice_no','Leadership Income','0','Forex Wallet',CURRENT_TIMESTAMP,'$urls')");	

	    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$ref','$rwallet3','0','$rwalletss3','$ref','$useridss','$date','Leadership Income','Earn Leadership Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Leadership Income','$invoice_no','Leadership Income','0','Lotto Wallet',CURRENT_TIMESTAMP,'$urls')");	

	 
	    spill_over_binary_income_level2($ref,$useridss,$amount,$invoice_no,$packages);

	   	}
	}
	else
	{
		spill_over_binary_income_level2($ref,$useridss,$amount,$invoice_no,$packages);
	}

}



function spill_over_binary_income_level2($ref,$useridss,$amount,$invoice_no,$packages)
{
	$date=date('Y-m-d');
	$quta=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$useridss' and level>1");
	while($quta1=mysqli_fetch_array($quta))
	{
		$income_id=$quta1['income_id'];

	$refcount=0;
	$refcount=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select user_id from user_registration where ref_id='$income_id'"));
	if($refcount>2)
	{
		$withdrawal_commission=$amount*2/100;

		$rwallets=$withdrawal_commission*60/100;
		$rwallets1=$withdrawal_commission*20/100;
		$rwallets2=$withdrawal_commission*10/100;
		$rwallets3=$withdrawal_commission*10/100;

		$rwalletss=$rwallets*0/100;
		$rwalletss1=$rwallets1*0/100;
		$rwalletss2=$rwallets2*0/100;
		$rwalletss3=$rwallets3*0/100;

		$rwallet=$rwallets-$rwalletss;
		$rwallet1=$rwallets1-$rwalletss1;
		$rwallet2=$rwallets2-$rwalletss2;
		$rwallet3=$rwallets3-$rwalletss3;


		if($withdrawal_commission!='' && $withdrawal_commission!=0)
		{

			
	    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

		mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='".$income_id."'");
		mysqli_query($GLOBALS["___mysqli_ston"], "update final_compounding_wallet set amount=(amount+$rwallet1) where user_id='".$income_id."'");
		mysqli_query($GLOBALS["___mysqli_ston"], "update final_forex_wallet set amount=(amount+$rwallet2) where user_id='".$income_id."'");
		mysqli_query($GLOBALS["___mysqli_ston"], "update final_lotto_wallet set amount=(amount+$rwallet3) where user_id='".$income_id."'");

	    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$rwallet','0','$rwalletss','$income_id','$useridss','$date','Leadership Income','Earn Leadership Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Leadership Income','$invoice_no','Leadership Income','0','E Wallet',CURRENT_TIMESTAMP,'$urls')");	


	    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$rwallet1','0','$rwalletss1','$income_id','$useridss','$date','Leadership Income','Earn Leadership Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Leadership Income','$invoice_no','Leadership Income','0','Compound Wallet',CURRENT_TIMESTAMP,'$urls')");	

	    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$rwallet2','0','$rwalletss2','$income_id','$useridss','$date','Leadership Income','Earn Leadership Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Leadership Income','$invoice_no','Leadership Income','0','Forex Wallet',CURRENT_TIMESTAMP,'$urls')");	

	    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$rwallet3','0','$rwalletss3','$income_id','$useridss','$date','Leadership Income','Earn Leadership Income from $useridss for $packages Package','Commission of USD $rwallet For Package ".$_SESSION['platform']." ','Leadership Income','$invoice_no','Leadership Income','0','Lotto Wallet',CURRENT_TIMESTAMP,'$urls')");	

	    

	   	}
	   	
	}

	if($refcount>2)
	   	{
	   		break;
	   	}

	}


}






if(($_POST['package_id']!='') && ($_POST['password']!='') && ($_POST['amount']!=''))
{
	$password=$_POST['password'];
	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$userid."'"));
    $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from status_maintenance where id='".$_POST['package_id']."'"));
    $package_name=$comm['name'];
     $pbs1=$_POST['pb'];
    $amount=$_POST['amount'];
$cashback=$_POST['cashback'];


	$ewa='final_e_wallet';
	$walls="E Wallet";
    $rand = rand(0000000001,9000000000);
    $start=date('Y-m-d');
    $end = date('Y-m-d', strtotime('+12 months'));
    $t_code1=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid' and t_code='$password'"));

       $ref=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid'"));

	if($t_code1>0)
	{

		$ewalletdetail=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from $ewa where user_id='$userid'"));
		$user_ewalletamt=$ewalletdetail['amount'];
		$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
        if($user_ewalletamt>=$amount)
        {



             $pv=$pbs1;


	    $lfid="LJ".$userid.$rand;
	   	$yes=mysqli_query($GLOBALS["___mysqli_ston"], "update $ewa set amount=(amount-$amount) where user_id='$userid'");
		if($yes)
        {

		mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `lifejacket_subscription` (`id`, `user_id`, `package`, `amount`, `pay_type`, `pin_no`, `transaction_no`, `date`, `expire_date`, `remark`, `ts`, `status`, `invoice_no`,`lifejacket_id`,`username`,`sponsor`,`pb`) VALUES (NULL, '$userid', '".$_POST['package_id']."', '$amount', '$walls', '$password', '$rand', '$start', '$end', 'Package Upgrade', CURRENT_TIMESTAMP, 'Active', '$rand','$lfid','".$userid."','".$ref['ref_id']."','$pv')");
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) values('$rand','$userid','0','$amount','0','$userid','$userid','$start','Package Upgrade','Package Upgrade by $userid','Package Upgrade by $userid ','Package Upgrade $userid','$rand','Package Upgrade by $userid','0','$walls','$urls')");


	
	/*Inserting Record of BV in manage bv table for all upliners code starts here*/
	$upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$userid'");
	while($upline=mysqli_fetch_array($upliners))
	{
		$income_id=$upline['income_id'];
		$position=$upline['leg'];
		$user_level=$upline['level'];
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$userid','$user_level','$pv','$position','Package Purchase Amount','$start',CURRENT_TIMESTAMP,'0','$pv')");
	}
   /*Inserting Record of BV in manage bv table for all upliners code ends here*/
  
   mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_plan='".$_POST['package_id']."' where user_id='$userid'");

   	$invoice_no=rand(1111111111,9999999999);

    commission_of_referal($ref['ref_id'],$userid,$amount,$invoice_no,$_POST['package_id']);

	}
?>
<script type="text/javascript">
window.location.href='upgrade_package.php?msg=Thank You! You have Successfully Upgraded to Premium Membership';
</script>
<?php
exit;
}
else
{
?>
<script type="text/javascript">

						   window.location.href='upgrade_package.php?msg=Insufficient Fund In your e-Wallet ';

						   </script>

                        <?php

						

					}

			}

		

			else

			{

				?>

                 <script type="text/javascript">

						   window.location.href='upgrade_package.php?msg=Wrong Transaction Password';

						   </script>

                

                <?php

				

			}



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

