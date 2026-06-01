<?php
include("lib/config.php");

	$date=date('Y-m-d');
$st_date = date('Y-m-01');
$ed_date= date('Y-m-t');

//echo $st_date.'--'.$ed_date;die;
  
  
$que_bv  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(bv) as totpair FROM `manage_bv_history` WHERE (date BETWEEN '$st_date' AND '$ed_date') and description!='Carry Forward BV'"));
 
$que_pv  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pv) as totpair FROM `manage_pv_history` WHERE (date BETWEEN '$st_date' AND '$ed_date') and description!='Carry Forward PV'")); 

$this_month_bv_total=$que_bv['totpair'];  
$this_month_pv_total=$que_pv['totpair'];
$total_business=$this_month_bv_total+$this_month_pv_total;
$percentage=$total_business*2/100;
//echo 'total busines='.$total_business.'----- percentage(2%)='.$percentage.'<br>';

$rank9= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='9' and status='0' "));
$rank10= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='10' and status='0' "));
$rank11= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='11' and status='0' "));
$rank12= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='12' and status='0'  "));
$rank13= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='13' and status='0'  "));

//echo 'rank9='.$rank9.'-- rank10='.$rank10.'-- rank11='.$rank11.'-- rank12='.$rank12.'-- rank13='.$rank13.'<br>';

$total_rank=$rank9+($rank10*2)+($rank11*4)+($rank12*6)+($rank13*10);

//echo 'totalrank='.$total_rank;die;

$share_amount=$percentage/$total_rank;


//echo '1 share value='.$share_amount;die;

if($date==$weak_date){
 
  $que11  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(bv) as totpair FROM `manage_bv_history` WHERE (date BETWEEN '$st_date' AND '$ed_date') and description!='Carry Forward PV'"));
   
  $que  = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `manage_bv_history` WHERE (date BETWEEN '$st_date' AND '$ed_date') and description!='Carry Forward PV' group by date order by date;"));

   if($que>=6){
       $tott = $que11['totpair'];
     
           $tot_perform = $tott/6;
             $total_performance = $tott+$tot_perform;

      //  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$rwallet','0','$admin','$tds','$uid','Admin','$date','Binary Income','$per','$amount2','$lesser_bv','$invoice_no','$rank','1','Income Wallet',CURRENT_TIMESTAMP,'$capping1')");
            
   }    
}

echo "Global Leader Closing Done";
?>