<?php 
ob_start();
include("../lib/config.php");

$id=$_GET['id'];
$status=$_GET['status'];

$issue_date=date("Y-m-d");

$urls = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
if($status==1){
    
$amts11a =mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from amount_detail where am_id='$id'"));
$uid=$amts11a['puc'];
$senderid=$amts11a['user_id'];
$invoice_no=$amts11a['invoice_no'];

$urls =	"http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
$per=3;
$amts11=$amts11a['pp']*$per/100;
$tds = $amts11*5/100;
$deduct=$tds;
$amount1 = $amts11-$deduct;

//echo $amount1; die;

mysqli_query($GLOBALS["___mysqli_ston"], "update amount_detail set delst='2',dtdcno='1',delivery_date='$issue_date',delivery_type='1',status='1' where am_id='$id'");

mysqli_query($GLOBALS["___mysqli_ston"], "insert into puc_credit_debit values(NULL,'$invoice_no','$uid','$amount1','0','$deduct','$uid','$senderid','$issue_date','Sales Income','Sales Income','Sales Income','$per','$invoice_no','".$amts11a['pp']."','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
header("location:puc-pending-purchaseinvoice-report.php?msg=Stockist Product Delivered Successfully!");  
  
}else{
    header("location:puc-pending-purchaseinvoice-report.php?msg=Status Not Updated!");
}

?>