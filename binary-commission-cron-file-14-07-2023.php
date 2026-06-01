<?php
include("lib/config.php");

$date=date('Y-m-d');
function rank_update($user_id,$rank){
    $userid=$user_id;



$uid=$userid;


 if($rank==1) {
              $date = date('Y-m-d');
                  $rank_id=1;
                  $rank_name='ASSOCIATE';
                   $recom='100';
           
     
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
                        }
}
 if($rank==2) {
              $date = date('Y-m-d');
                  $rank_id=2;
                  $rank_name='Supervisor';
                   $recom='250';
           
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       } 
     
}
 if($rank==3) {
              $date = date('Y-m-d');
                  $rank_id=3;
                  $rank_name='Consultant';
                   $recom='500';
           
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       } 
     
}
 if($rank==4) {
              $date = date('Y-m-d');
                  $rank_id=4;
                  $rank_name='Platinum';
                   $recom='750';
           
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       } 
     
}
 if($rank==5) {
              $date = date('Y-m-d');
                  $rank_id=5;
                  $rank_name='Elite';
                   $recom='1000';
           
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       } 
     
}

  if($rank==6) {
              $date = date('Y-m-d');
                  $rank_id=6;
                  $rank_name='Sapphire';
                   $recom='1250';
           
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       } 
     
}        


  if($rank==7) {
              $date = date('Y-m-d');
                  $rank_id=7;
                  $rank_name='Ruby';
                   $recom='1500';
           
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       } 
     
}    
  

  if($rank==8) {
              $date = date('Y-m-d');
                  $rank_id=8;
                  $rank_name='Emerald';
                   $recom='2500';
           
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       } 
     
}  
  if($rank==9) {
              $date = date('Y-m-d');
                  $rank_id=9;
                  $rank_name='Diamond';
                   $recom='7500';
           
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       } 
     
}  
          
  if($rank==10) {
              $date = date('Y-m-d');
                  $rank_id=10;
                  $rank_name='Blue Diamond';
                   $recom='7500';
           
                $recom1=$recom*2;
                     $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from credit_debit where user_id='".$uid."' and ttype='Rank Achievement Bonus' and Remark='$rank_id'"));
                   if($check1==0)
                        {
                       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','0','$rank_id','0','0','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  

                       } 
     
}  
        
         

         
         
        
}
                  
                            
                          
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where rank>0");
while($rds=mysqli_fetch_array($rd)){
  $uid = $rds['user_id'];
  
  $capping = $rds['capping'];
$rank=$rds['rank_name'];
$rankid=$rds['rank'];
  $uid_ref=$rds['ref_id'];
    rank_update($rankid,$rankid);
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
  
 //$direct_total=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User'"));


 $direct_left_active=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User' and binary_pos='left'"));
                            
 $direct_right_inactive=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User' and binary_pos='right'"));
                            
//echo $direct_left_active; echo "<br>"; echo $direct_right_inactive; echo "<br>"; echo $uid; die;

 if($leftamt1>=100 && $rightamt1>=100 && $direct_left_active>=1 && $direct_right_inactive>=1)
 {

  //echo $lesser_bv; die;

    if($lesser_bv>0){

        mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history set status='1' where date<='$date' and income_id='$uid'");
      
      if($carry>0){
    
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$uid','$uid','1','$carry','$pos','Carry Forward BV','$date',CURRENT_TIMESTAMP,'0','$carry','1')");
      }
     
     $match=$lesser_bv;
     if ($rankid==1) {
           $per=10;
           $capping=2000;
     }elseif ($rankid==2) {
           $per=10;
           $capping=3000;
     }elseif ($rankid==3) {
           $per=10;
           $capping=4000;
     }elseif ($rankid==4) {
           $per=10;
           $capping=5000;
     }elseif ($rankid==5) {
           $per=15;
           $capping=7000;
     }elseif ($rankid==6) {
           $per=15;
           $capping=8000;
     }elseif ($rankid==7) {
           $per=15;
           $capping=10000;
     }elseif ($rankid==8) {
           $per=15;
           $capping=12000;
     }elseif ($rankid==9) {
           $per=20;
           $capping=20000;
     }elseif ($rankid==10) {
           $per=20;
           $capping=30000;
     }elseif ($rankid==11) {
           $per=20;
           $capping=40000;
     }elseif ($rankid==12) {
           $per=20;
           $capping=50000;
     }elseif ($rankid==13) {
           $per=20;
           $capping=75000;
           
     }else{
           $per=20;
           $capping=75000;
           
     }
   
     $amount=$lesser_bv*$per/100;
         $amount2=$amount1;
   
     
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
        
      

        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$rwallet','0','$admin','$tds','$uid','Admin','$date','Binary Income','$per','$amount2','$lesser_bv','$invoice_no','$rank','1','Income Wallet',CURRENT_TIMESTAMP,'$capping1')");
       
    }
  
  }
}
 
}

//code for closing credit debit
     mysqli_query($GLOBALS["___mysqli_ston"], "update rank_achiever set status='1'");
    mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds='0'");
     mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set direct_bv_ds='0',rank='0' where rank>0");
     mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_direct  set status='1'");
echo "Matching Closing Done";
//die;
?>