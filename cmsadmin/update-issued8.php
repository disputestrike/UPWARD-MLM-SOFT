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


$User=$_GET['user'];
$status=$_GET['status'];
$issue_date=date("Y-m-d");
//echo $status; die;
if($status==0){
   mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE user_registration SET user_status='$status',unblock_date='$issue_date' WHERE user_id='$User'"); 
}

if($status==1){
   mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE user_registration SET user_status='$status',block_date='$issue_date' WHERE user_id='$User'"); 
}

header("location:update-list.php?msg=Status Updated!");

?>