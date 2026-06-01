<?php
die; exit;
include("lib/config.php");

$invoice_no='TWM-INV/2023-24/7104';
$refids='US428032';
$userid='US145072';
$total_amount='103.72';
$total_dp1='90.5';
$bv=120;
$bv_totals=$bv*20/100;
$date=date('Y-m-d');

$urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];   
mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$bv_totals) where user_id='$refids");
mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$refids','$bv_totals','0','0','0','$refids','$userid','$date','Retail Bonus','0','$total_amount','$total_dp1','$invoice_no','$bv','1','Income Wallet',CURRENT_TIMESTAMP,'20')");


echo "Closing Done";
?>