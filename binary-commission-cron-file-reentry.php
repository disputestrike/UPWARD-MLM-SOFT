<?php
die;exit;
include("lib/config.php");

$invoice_no1 = rand(0001,9000);
$date='2024-09-04';
                
                          
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_plan>0 ");  //and user_id='GH924447' 
while($rds=mysqli_fetch_array($rd)){
$uid = $rds['user_id'];
$capping = $rds['capping'];
$rank=$rds['rank_name'];
$rankid=$rds['rank'];
$uid_ref=$rds['ref_id'];
$active_date=$rds['activation_date'];
$autoship_pv=$rds['autoship_pv'];

      
  $querys1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where status='0' and income_id='$uid' and position='left' and date<='$date'"));
  $leftamt1  = $querys1['totalleftamount'];

  $querys12   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where status='0' and income_id='$uid' and position='right' and date<='$date'"));
  $rightamt1   = $querys12['totalrightamount'];
  
  if($leftamt1 <= $rightamt1){
    $lesser_bv  = $leftamt1;
    $carry    = $rightamt1-$leftamt1;
    $pos    = 'right';
  }else{
    $lesser_bv  = $rightamt1;
    $carry    = $leftamt1-$rightamt1;
    $pos    = 'left';
  }
	
 $weaker_leg = $lesser_bv;
  
 $direct_left_active=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User' and binary_pos='left'"));
                            
 $direct_right_inactive=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User' and binary_pos='right'"));
                            
 if($leftamt1>=250 && $rightamt1>=250 && $direct_left_active>=1 && $direct_right_inactive>=1)
 {

    if($lesser_bv>0){

      $queryspv=$autoship_pv;
      
     $match=$lesser_bv;
   
   $rank_current=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from rank_achiever where user_id='$uid' and status=0 order by reward_id desc"));

      $rankid=  $rank_current['reward_id'];  
     
    
   if ($rankid==1 || $rankid=="") {
       if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
          $capping=250;  
           
     }elseif($rankid==2) {
         
    if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
          $capping=1000;  
           
     }elseif ($rankid==3) {
        if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=1500;
           
     }elseif ($rankid==4) {
       if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=2000;
           
     }elseif ($rankid==5) {
       if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=3000;
           
     }elseif ($rankid==6) {
        if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=4000;
           
     }elseif ($rankid==7) {
       
          if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=6000;
           
     }elseif ($rankid==8) {
      if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=8000;
           
     }elseif ($rankid==9) {
       if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=12500;
           
     }elseif ($rankid==10) {
     if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping=25000;
           
     }elseif ($rankid==11) {
        if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping='Unlimited';
           
     }elseif ($rankid==12) {
          if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping='Unlimited';
           
     }elseif ($rankid==13) {
         if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping='Unlimited';
           
     }elseif ($rankid==14) {
          if($queryspv>=25 && $queryspv<=49){
           $per=4;
         }elseif($queryspv>=50 && $queryspv<=99){
           $per=6;
         }elseif($queryspv>=100 && $queryspv<=199){
           $per=10;
         }elseif($queryspv>=200){
           $per=14;
         }else{
             $per=0;
         }
           $capping='Unlimited';
     }else{
          $per=0;
           $capping='0';
           
     }
     
       if($uid=='NG815163' || $uid=='NG647380'){
            
          $per=6; 
        }else{
          $per=$per;
        } 
        
        
     $amount=$lesser_bv*$per/100;
     
   
     
    if($amount>$capping){
        $amount=$capping;
        $capping1=1;
     }else{
        $amount=$amount; 
         $capping1=0;
     }
     
      $admin=0;
      $tds=0;
      
      $deduct=$admin+$tds;
      
      $amount1 = $amount-$deduct;

      $invoice_no=$uid.rand(1001,9999);
      $rwallet=$amount1;
      
 
    
    if($rwallet!='' && $rwallet!=0){
        
        $urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
        
      
      mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history set status='1' where date<='$date' and income_id='$uid'");
      
      if($carry>0){
    
      mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$uid','$uid','1','$carry','$pos','Carry Forward BV','$date',CURRENT_TIMESTAMP,'0','$carry','1')");
      }
echo "insert into credit_debit values(NULL,'$invoice_no','$uid','$rwallet','0','$admin','$tds','$uid','Admin','$date','Binary Income','$per','$amount','$lesser_bv','$invoice_no','$rank','1','Income Wallet',CURRENT_TIMESTAMP,'$capping1')<br>";
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$rwallet','0','$admin','$tds','$uid','Admin','$date','Binary Income','$per','$amount','$lesser_bv','$invoice_no','$rank','1','Income Wallet',CURRENT_TIMESTAMP,'$capping1')");
       
       if($rankid!=''){
 mysqli_query($GLOBALS["___mysqli_ston"], "update rank_achiever set status='1' where user_id='$uid'");
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds='0'  where user_id='$uid'");
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds='0',`rank`='0' where `rank`>0  and user_id='$uid'");
mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_direct  set status='1' where income_id='$uid'");
       }
    }
  
  }
}
 
}
echo "Matching Closing Done";
//die;
?>