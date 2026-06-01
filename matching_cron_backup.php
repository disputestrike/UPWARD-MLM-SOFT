<?php
include("lib/config.php");
$date=date('Y-m-d');

$total_pair=0;
$per_pair=0;

$tptal_repurchase11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where buy_type='Repurchase'"));

if ($tptal_repurchase11['totalleftamount']>0) {

    $totalsale=$tptal_repurchase11['totalleftamount'];

}else{

    $totalsale=0;
}

$bv_rate_value=$totalsale*40/100;

$total_activation= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User' and activation_date!=''"));

$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User' and user_status=0");
while($rds=mysqli_fetch_array($rd)){
  $uid  = $rds['user_id'];

  $lesser_bv=0;

  $uid_ref=$rds['ref_id'];
  
  $querys1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where income_id='$uid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date<='$date'"));
  $leftamt1  = $querys1['totalleftamount'];

  $querys12   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where income_id='$uid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date<='$date'"));
  $rightamt1   = $querys12['totalrightamount'];
  
  if($leftamt1 <= $rightamt1){
	$lesser_bv = $leftamt1;
		
  }else{
	$lesser_bv = $rightamt1;
  }
	
	$lesser_bv = $lesser_bv;
	
if($leftamt1>=1 && $rightamt1>=1)
{

  if($lesser_bv>0){

       mysqli_query($GLOBALS["___mysqli_ston"], "insert into matching_binary values(NULL,'$total_activation','$bv_rate_value','$date','$lesser_bv','$uid','0')");

    }

      $total_pair=$total_pair+$lesser_bv;
}
}

 //$total_binary_amount=$total_activation*$binary_income_value;
 
 $per_pairs=($bv_rate_value / $total_pair);
 $per_pair=number_format($per_pairs,2);

 mysqli_query($GLOBALS["___mysqli_ston"], "insert into matching values(NULL,'$total_activation','$bv_rate_value','$date','$total_pair','$total_binary_amount','$per_pair','0')");

 echo "Closing Done";
 die;

?>