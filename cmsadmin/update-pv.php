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



  $check_bv1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as pps from eshop_purchase_detail where invoice_no='$invoice_no' and (product_type='Activation Product' || product_type='Upgrade Product')"));


$check_capping=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as pps from eshop_purchase_detail where invoice_no='$invoice_no' and (product_type='Activation Product' || product_type='Upgrade Product')"));

  $check_bv3=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as pps from eshop_purchase_detail where invoice_no='$invoice_no' and product_type='Repurchase Product'"));

$recipient=$ref['telephone'];
  $message=urlencode("Dear Customer Thank you for shopping with Rootpure marketing pvt.Ltd.You have purchased products of ".$pbs1." PV worth Rs.".$amount);
                         $curl11=curl_init();
                       curl_setopt($curl11, CURLOPT_URL, "http://msg.msgclub.net/rest/services/sendSMS/sendGroupSms?AUTH_KEY=d2d2154a15fd7ad3e2df2b74fc7a7b0&message=$message&senderId=ROOTPU&routeId=1&mobileNos=$recipient&smsContentType=english");
                         curl_exec($curl11);
                         curl_close($curl11);

  

if ($check_bv1['pps']!='' && $check_bv1['pps']>0) {

if($check_bv1['pps']>=25 && $ref['user_rank_name']=='Free User') {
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



if ($cure['repurchase_status']==0) {
 
// mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set repurchase_status='1', next_repurchase_date='$final' where user_id='$userid'");

}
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
    //  paring_bonus($income_id);

  }
 
}

  mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET status='1' WHERE am_id='".$details['am_id']."'");
  mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE eshop_purchase_detail SET pay_status='1' WHERE invoice_no='$invoice_no'");
  
    
   
    header("Location:eshop-manage-orders-admin.php?msg=Thank You! You have Successfully Activated");
			exit;
			}

 

if ($_GET['status']=='2') {

 mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET status='2' WHERE am_id='".$_GET['am_id']."'");

header("location:eshop-manage-orders-admin.php?msg=Status Updated!");

  }
}



?>




