<?php
include("lib/config.php");
$date=date('Y-m-d');
$start_date=date('Y-m-d', strtotime($date. ' -1 months'));
$end_date=date('Y-m-d', strtotime($date. ' -1 days'));

$first_day_this_month = date('Y-m-01'); 
$last_day_this_month  = date('Y-m-t');

$total_purchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],  "select sum(pair) as totalleftamount from manage_bv_history where description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin'"));
$totalBv=$total_purchase['totalPurchase'];

$resdt11=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where rank>='8' and user_status=0");

 while($resdt1=mysqli_fetch_array($resdt11))
{

$user_id=$resdt1['user_id'];
$uid=$user_id;
$rank=$resdt1['rank'];

if ($rank==8) {
    
    $per=2;
    $matching=1000;

}elseif ($rank==9) {
 
    $per=2;
    $matching=1000;

}elseif ($rank==10) {

    $per=3;
    $matching=4000;

}elseif ($rank==11) {

    $per=3;
    $matching=4000;

}elseif ($rank>=12) {

    $per=5;
    $matching=10000;

}else{
 
    $per=0;
    $matching=0;
}


$strong_leg=0;

$weaker_leg=0;

$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$uid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date>='$first_day_this_month' and date<='$last_day_this_month'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

if ($leftamt_rank>0) {

   $leftamt=$leftamt_rank;

}else{

   $leftamt=0; 

}

$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$uid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date>='$first_day_this_month' and date<='$last_day_this_month'"));

$rightamt_rank=$querys12_rank['totalrightamount'];

if ($rightamt_rank>0) {

   $rightamt=$rightamt_rank;

}else{

   $rightamt=0; 

}


    if($leftamt <= $rightamt){
		$lesser_bv 	=	$leftamt;
    }else{
		$lesser_bv 	=	$rightamt;
	}
	
       $weaker_leg=$lesser_bv;

if(($matching>=$weaker_leg) && ($weaker_leg>0 && $matching>0)){

     $rwallet11=$totalBv*$per/100; //per month
     $amount=$rwallet11;

     $rand = rand(0000000001,9000000000);
    
     $income           = $amount;

     $admin_charge     = $amount*0/100;
   
  $rdasas=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date='$date' and ttype='Roality Income' and user_id='".$uid."'"));

  if($rdasas==0){

    if($income!='' && $income>0 && $per>0)
    {
    
      mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");

      mysqli_query($GLOBALS["___mysqli_ston"],"INSERT into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin_charge','$uid','Admin','$date','Roality Income','$totalBv','$per','$rank','$invoice_no','$weaker_leg','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");    

     }

    }
       
}

}
echo "Closing Done";

?>