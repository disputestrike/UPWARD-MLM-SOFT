<?php
include("lib/config.php");
if (isset($_POST['submits'])) {
	
$frm=$_REQUEST['from'];
$til=$_REQUEST['to'];

$dfrom=explode("/",$frm);

$fdate=$dfrom[2]."-".$dfrom[0]."-".$dfrom[1]; 

$dednd=explode("/",$til);
$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];

$date=$edate;

$start=$fdate;

$end = $edate;

$curdate=date('Y-m-d');

if($end>$curdate){
     header("location:cmsadmin/royalty-income.php?msg=Selected date is not correct!");exit();
}

$check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date between '$start' and '$end' and ttype='Roality Income'"));

if ($check<=0) {

$comapany_turn= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pp) as tbv FROM `amount_detail` where payment_date between '$start' and '$end'"));
$comapany_turn_over_bv = $comapany_turn['tbv'];

if ($comapany_turn_over_bv == '') {
    $comapany_turn_over_bv = 0;
} else {
    $comapany_turn_over_bv = $comapany_turn_over_bv;
}

   $two_percent=$comapany_turn_over_bv * 2 / 100;
   $three_percent=$comapany_turn_over_bv * 3 / 100;
   $five_percent=$comapany_turn_over_bv * 5 / 100;

   $te_rank=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where rank IN(8,9) and user_status=0"));  
   $te_rank_point=$two_percent/$te_rank;
   
   $rp_rank=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where rank IN(10,11) and user_status=0"));  
   $rp_rank_point=$three_percent/$rp_rank;
   
   $da_rank=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where rank>=12 and user_status=0"));  
   $da_rank_point=$five_percent/$da_rank;


$rd=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where rank>='8' and user_status=0");

while ($rds = mysqli_fetch_array($rd)) {
    
    $uid=$rds['user_id'];
    $rank=$rds['rank'];
    
    
    if ($rank==8) {
    
    $per=$two_percent;
    $amount=$te_rank_point;
    $matching=1000;
    $rankcount=$te_rank;
    $rankper=2;

    }elseif ($rank==9) {
     
    $per=$two_percent;
    $amount=$te_rank_point;
    $matching=1000;
    $rankcount=$te_rank;
    $rankper=2;
    
    }elseif ($rank==10) {
    
    $per=$three_percent;
    $amount=$rp_rank_point;
    $matching=4000;
    $rankcount=$rp_rank;
    $rankper=3;
    
    }elseif ($rank==11) {
    
    $per=$three_percent;
    $amount=$rp_rank_point;
    $matching=4000;
    $rankcount=$rp_rank;
    $rankper=3;
    
    }elseif ($rank>=12) {
    
    $per=$five_percent;
    $amount=$da_rank_point;
    $matching=10000;
    $rankcount=$da_rank;
    $rankper=5;
    
    }else{
     
    $per=0;
    $amount=0;
    $matching=0;
    $rankper=0;
    }
    
    
$strong_leg=0;

$weaker_leg=0;

$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$uid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date>='$start' and date<='$end'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

if ($leftamt_rank>0) {

   $leftamt=$leftamt_rank;

}else{

   $leftamt=0; 

}

$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$uid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date>='$start' and date<='$end'"));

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
    
    
      $admin = $amount*5/100;
      $tds = $amount*5/100;
      
      $deduct=$admin+$tds;
      
      $amount1 = $amount-$deduct;
    
    $invoice_no=rand(10000000,99999999);
    $income=$amount1;
    
    $urls = "http://" . $_SERVER["SERVER_NAME"] . $_SERVER["REQUEST_URI"];
  if (($weaker_leg>=$matching) && ($income>0 && $weaker_leg>0)) {
        
    mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE final_e_wallet set amount=(amount+$income) where user_id='".$uid."'");
    mysqli_query($GLOBALS["___mysqli_ston"],"INSERT into credit_debit values(NULL,'$invoice_no','$uid','$income','0','$admin','$tds','$uid','Admin','$date','Roality Income','$comapany_turn_over_bv','$rankper','$rankcount','$invoice_no','$rank','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");    
    
    mysqli_query($GLOBALS["___mysqli_ston"],"INSERT into credit_debit_temp values(NULL,'$invoice_no','$uid','$income','$uid','Admin','$start','$date','Roality Income','$invoice_no',CURRENT_TIMESTAMP)");
        
       }   
   }
}
header("location:cmsadmin/royalty-income.php?msg=Royalty Closing Done Successfully !");
}
?>