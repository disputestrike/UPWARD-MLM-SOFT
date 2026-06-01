<?php
ob_start();
include("../lib/config.php");

$idd = $_SESSION['puc_user_id'];
$id=$_GET['id'];
$status=$_GET['status'];

$invoice_no=$_GET['inv'];


mysqli_query($GLOBALS["___mysqli_ston"], "update amount_detail set delst='0', puc='',receiver_id='".$idd."' where am_id='$id'");

    
header("location:puc-purchaseinvoice-report.php?msg=Order Status Updated!");

?>