<?php
include("lib/config.php");

$date=date('Y-m-d');
$rank_amount=0;                       
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where `rank`>0");  //user_id='123456' and
while($rds=mysqli_fetch_array($rd)){
  $uid = $rds['user_id'];
 $invoice_no=$uid.rand(1001,9999); 
$capping = $rds['capping'];
$rank=$rds['rank_name'];
$rankid=$rds['rank'];
$uid_ref=$rds['ref_id'];
$active_date=$rds['activation_date'];
$activation_date=date('Y-m-d', strtotime('+28 days', strtotime($active_date)));
 

 $check= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where user_id='".$uid."' and status=0"));
 
  $rankuser= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"select user_id,reward_id from rank_achiever where user_id='".$uid."' and status=0 order by id desc LIMIT 1 OFFSET 1"));
  $reward_id=$rankuser['reward_id'];

if($date<=$activation_date){
if($reward_id==1){   
$rank_amount='50';
}else if($reward_id==2){ 
$rank_amount='100'; 
}else if($reward_id==3){ 
$rank3='200';
}else if($reward_id==4){ 
$rank_amount='300';
}else if($reward_id==5){ 
$rank_amount='500';
}else if($reward_id==6){ 
$rank_amount='600';
}else if($reward_id==7){ 
$rank_amount='700';
}else if($reward_id==8){ 
$rank_amount='1000';
}else{
$rank_amount='0';  
}

}else{
  $rank_amount=0;
}
 

if($check>=2)
 {
     if($rank_amount>0 && $rank_amount!=''){
         
  $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Lifestyle Leadership Bonus' and Remark='$reward_id'"));
        if($check1==0)
        {         
         
 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$rank_amount','0','0','0','$uid','Admin','$date','Lifestyle Leadership Bonus','Lifestyle Leadership Bonus From $rank_name Rank','0','$reward_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

        }
            
        }
         
     }
 
}
//code for closing credit debit

echo "Lifestyle Leader Closing Done";
//die;
?>