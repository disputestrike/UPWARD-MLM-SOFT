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
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 

$id=$_GET['id'];
$invoice_no=$_GET['invoice_no'];
 $issue_date=date("Y-m-d");
$status=$_GET['status'];
if ($id!='' && $status!='') {

mysqli_query($GLOBALS['___mysqli_ston'],"update request_amount_detail set shipping_status='$status',delst='$status',delivery_date='$issue_date' where am_id='$id'");
header("location:requested-product.php?msg=Status Updated!");

}
?>