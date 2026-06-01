<?php
ob_start();
include("../lib/config.php");
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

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
// store random no for security
 $_SESSION['rand'] = mt_rand(1111111,9999999); 
 $User=$_GET['user'];
 $status=$_GET['status'];
 $amount=$_GET['amt'];
 $userid=$_GET['userid'];
 $rann=$_GET['rann'];
 $issue_date=date("Y-m-d");
 $date = date('Y-m-d');
    if($status==1){
         mysql_query("update franchise_paymentproof set status='$status',admin_date='$date' where id='$User'");
         mysql_query("update poc_e_wallet set amount=(amount+$amount) where user_id='$userid'");
         mysql_query("INSERT INTO credit_debit (`transaction_no`,`user_id`,`credit_amt`,`debit_amt`,`admin_charge`,`receiver_id`,`sender_id`,`receive_date`,`ttype`,`TranDescription`,`Cause`,`Remark`,`invoice_no`,`product_name`,`status`,`ewallet_used_by`,`current_url`) VALUES ('$rann','$userid','$amount','0','0','$userid','123456','$date','Franchise Wallet','Franchise Wallet','Franchise Wallet','0','$rann','','0','Franchise Wallet','$urls')");
    }
    if($status==2){
         mysql_query("update franchise_paymentproof set status='$status',admin_date='$date' where id='$User'");
    }
header("location:franchise-fund-request.php?msg=Payment Success");
?>