<?php 
ob_start();
include("../lib/config.php");

unset($_SESSION['otp']);
unset($_SESSION['flash_msg']);

$idd = $_SESSION['puc_user_id'];
$f=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from poc_registration where (user_id='$idd' OR username='$idd')"));
$userid=$f['user_id'];

$id=$_GET['id'];
$status=$_GET['status'];
$issue_date=date("Y-m-d");

$urls = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
if($status==1){
//echo $status; die;
    mysqli_query($GLOBALS["___mysqli_ston"], "update lifejacket_subscription set delst='2',delivery_date='$issue_date' where id='$id'");

header("location:puc-purchaseinvoice-report.php?msg=Status Updated!");
}else{
    header("location:puc-pending-package-report.php?msg=Status Not Updated!");
}
?>