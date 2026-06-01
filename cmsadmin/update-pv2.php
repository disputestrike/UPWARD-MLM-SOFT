<?php
ob_start();
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  
  else{
  
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}



if(($_GET['am_id']!='') && ($_GET['status']!=''))
{
	
if ($_GET['status']=='1') {
    $details=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where am_id='".$_GET['am_id']."'"));
	$userid=$details['user_id'];
	$cure=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='".$userid."'"));

   
    $pbs1=$details['pp'];
    $dp=$details['dp'];
    $mrp=$details['mrp'];
    $amount=$details['total_amount'];
   $invoice_no=$details['invoice_no'];
    $walls="Activation Wallet";
    $rand = rand(0000000001,9000000000);
    $start=date('Y-m-d');
    $end = date('Y-m-d', strtotime('+12 months'));
    $ref=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid'"));
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    $pv=$pbs1;
    $lfid="LJ".$userid.$rand;
	$end_date=date('Y-m-d', strtotime($subs_date. ' + 7 days'));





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
		mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_repurchase values(NULL,'$income_id','$userid','$user_level','$pv','$position','$leg','Product Purchase Amount','$start',CURRENT_TIMESTAMP,'0','$pv')");
    //  paring_bonus($income_id);

	}

  mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET status='1' WHERE am_id='".$details['am_id']."'");

  
    
   
    header("Location:eshop-manage-orders2.php?msg=Thank You! You have Successfully Activated");
			exit;
			}

 

if ($_GET['status']=='2') {

 mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET status='2' WHERE am_id='".$details['am_id']."'");

header("location:eshop-manage-orders2.php?msg=Status Updated!");

  }
}



?>




