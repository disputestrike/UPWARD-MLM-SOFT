<?php

include("lib/config.php");
ini_set('max_execution_time', '-1');
ini_set("memory_limit", "-1");

$date=date('Y-m-d');


$end = date('Y-m-d');


$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_plan!='0'");



while($rds=mysqli_fetch_array($rd)){

  $uid  = $rds['user_id'];

  $date=$rds['date'];

  $rank_id=$rds['last_rank'];

//  $first_day_this_month = "2021-12-1";

//  $last_day_this_month  = "2021-12-31";
 
 $first_day_this_month = date('Y-m-01'); 

$last_day_this_month  = date('Y-m-t');
 //$first_day_this_month= date("Y-n-j", strtotime("first day of previous month"));
//$last_day_this_month= date("Y-n-j", strtotime("last day of previous month"));

  $querys21  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$uid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date between '$first_day_this_month' and '$last_day_this_month'"));

   $totleftamt1  = $querys21['totalleftamount'];

  $querys22  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$uid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date between '$first_day_this_month' and '$last_day_this_month'"));

   $totrightamt1 = $querys22['totalrightamount'];

//echo "select sum(pair) as totalleftamount from manage_bv_history where  description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date between '$first_day_this_month' and '$last_day_this_month' where income_id='123456'"));"
  $querys212  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where  description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and date between '$first_day_this_month' and '$last_day_this_month' and income_id='123456'"));
  $totleftamt12  = $querys212['totalleftamount'];

//echo $totleftamt12;die();
    $rand1 = rand(0000000001,9000000000);

    $invoice_no1=$rand1;
    $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];

if ($totleftamt1>=40000 &&$totrightamt1>=40000) {
    $reward=$totleftamt12*2/100;
     $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
$deduct=$reward*5/100;
$credit=$reward-$deduct;
      mysqli_query($GLOBALS["___mysqli_ston"], "INSERT INTO `credit_debit` (`id`, `transaction_no`, `user_id`, `credit_amt`, `debit_amt`, `admin_charge`, `receiver_id`, `sender_id`, `receive_date`, `ttype`, `TranDescription`, `Cause`, `Remark`, `invoice_no`, `product_name`, `status`, `ewallet_used_by`,`current_url`) VALUES (NULL, '$invoice_no1','$uid', '$credit', '0', '$deduct', '$uid', 'Admin', '$date', 'Pool Bonus', '$reward', '$reward', '$cto % POOL Bonus between $start and $end for rank $rank_id', '$achieve_date', '$rank_id', '0', '$totleftamt12','$urls')");
    
}

echo "<br>";



}









mysqli_query($GLOBALS["___mysqli_ston"], "insert into test_cron values(NULL,'Richa','$date','Pool Bonus')");


echo "closing done";

exit;






?>



