<?php
include("../lib/config.php");

// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 
$user_id=$_GET['id'];
$status=$_GET['status'];
$date1=date('Y-m-d');
//echo "select * from  pin_request where user_id='$user_id' and status='0'";die();
$details= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from  pin_request where user_id='$user_id' and status='0'"));
$amnt=$details['amount'];
$date=$details['date'];
if($status=='1'){
mysqli_query($GLOBALS["___mysqli_ston"], "update pins set receiver_id='$user_id',t_date='$date1' where (amount='$amnt' and sender_id='$user_id' and crt_date='$date')");
}
mysqli_query($GLOBALS["___mysqli_ston"], "update pin_request set status='$status' where user_id='$user_id'");

    header("location:fresh-epin-reports.php?msg=Pin Approved Successfully!");
  
?>
