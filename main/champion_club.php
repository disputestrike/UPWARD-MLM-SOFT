<?php
include("lib/config.php");
if (isset($_POST['submits'])) {

$leftamt1=0;
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name='Affiliate' ");

while ($rds = mysqli_fetch_array($rd)) {
   $rdasas_left1=0;
    $rdasas_left2=0;
    $rdasas_left=0;
  $leftamt1=0;
  $lesser_bv=0;
  $left_carry_total=0;
    $uid                = $rds['user_id'];
    $finder             = $rds['user_id'];
    $leftamt1= $rds['direct_bv_ds'];



$rdasas_left1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(user_plan) as trst from user_registration where user_rank_name='Affiliate' and binary_pos='left' and ref_id='".$rds['user_id']."'"));
 $rdasas_left2 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(product_name) as trst1 from credit_debit where user_id='$uid' and Remark='left' and ttype='Direct Bonus'"));
 $rdasas_left=$rdasas_left1['trst']-$rdasas_left2['trst1'];

if (100<=$rdasas_left) {

 $rdasas_left=$rdasas_left1['trst']-$rdasas_left2['trst1'];
    while(($rdasas_left>=100)) {
if (100<=$rdasas_left) {

$left_carry_total=$rdasas_left-100;
$rdasas_left=$left_carry_total;
$lesser_bv=$lesser_bv+100;

}
$invoice_no=rand(10000000,99999999);
 $total_amount2=$lesser_bv*10;
$tds=$total_amount2*10/100;
$total_amount2=$total_amount2-$tds;
$date=date('Y-m-d');

      }
mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$finder','$total_amount2','0','$tds','$finder','Admin','$date','Direct Bonus','Direct Bonus','$comm','left','$invoice_no','$lesser_bv','1','Payout Wallet',CURRENT_TIMESTAMP,'$urls')");

       
 }
   }



$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name='Affiliate' ");



while ($rds = mysqli_fetch_array($rd)) {
   $rdasas_left1=0;
    $rdasas_left2=0;
    $rdasas_left=0;
  $leftamt1=0;
  $lesser_bv=0;
  $left_carry_total=0;
    $uid                = $rds['user_id'];
    $finder             = $rds['user_id'];


$rdasas_left1 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(user_plan) as trst from user_registration where user_rank_name='Affiliate' and binary_pos='right' and ref_id='".$rds['user_id']."'"));
$rdasas_left2 = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(product_name) as trst1 from credit_debit where user_id='$uid' and Remark='right' and ttype='Direct Bonus'"));
 $rdasas_left=$rdasas_left1['trst']-$rdasas_left2['trst1'];

if (100<=$rdasas_left) {


    while(($rdasas_left>=100)) {
if (100<=$rdasas_left) {

$left_carry_total=$rdasas_left-100;
$rdasas_left=$left_carry_total;
$lesser_bv=$lesser_bv+100;

}
$invoice_no=rand(10000000,99999999);
$total_amount2=$lesser_bv*10;
$tds=$total_amount2*10/100;
$total_amount2=$total_amount2-$tds;
$date=date('Y-m-d');

  }
mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$finder','$total_amount2','0','$tds','$finder','Admin','$date','Direct Bonus','Direct Bonus','$comm','right','$invoice_no','$lesser_bv','1','Payout Wallet',CURRENT_TIMESTAMP,'$urls')");
}
       
 
   }


header("location:cmsadmin/repurchase-matching-income-closing-report.php?msg=Successfully !");
}
?>