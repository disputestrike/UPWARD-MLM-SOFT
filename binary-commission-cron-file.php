<?php
include("lib/config.php");

###  Start Unilevel Closing ###

function unilevel_commission($useridss,$rank,$invoice_no1)
  {

    $date=date('Y-m-d');

$data=mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as asasas,level,income_id  from manage_bv_history_direct where income_id='$useridss' and status=0 group by level");
                      while($data1=mysqli_fetch_array($data))
                      {
    $income_id=$data1['income_id'];
        $level=$data1['level'];
         $amount=$data1['asasas'];
        $direct_dwnId=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$useridss'"));
        
            
                  $invoice_no = rand(0000000001,9000000000);
             
                
                        
                        
                        if($level==1 && $rank>=3){ $spc=5;}
                        else if($level==2 && $rank>=4){ $spc=5; }
                        else if($level==3 && $rank>=5){ $spc=7; }
                        else if($level==4 && $rank>=6){ $spc=5; }
                        else if($level==5 && $rank>=7){ $spc=5; }
                        else if($level==6 && $rank>=8){ $spc=5; }
                        else if($level==7 && $rank>=9){ $spc=5; }
                        else if($level==8 && $rank>=10){ $spc=5; }
                        else if($level==9 && $rank>=11){ $spc=5; }
                        else if($level==10 && $rank>=12){ $spc=5; }
                        else{ $spc=0; }
                            
                            $withdrawal_commission=$amount*$spc/100;
                            unilevel_leadership_commission($income_id,$withdrawal_commission,$invoice_no);
                            if($withdrawal_commission!='' && $withdrawal_commission!=0 && $direct_dwnId['user_plan']>0)
                            {
                        
                            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                        
                            mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");
                            
                           mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Bonus','Unilevel Bonus From Level $level','$amount','$spc','$rank','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$invoice_no1')");  

                        
                            }else{
                                 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit_leps values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Bonus','Unilevel Bonus From Level $level','$amount','$spc','$rank','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$invoice_no1')");  
                            }
                        
        

        
        
      }
       
    }
 function unilevel_leadership_commission($useridss,$amount,$invoice_no)
  {

    $date=date('Y-m-d');

    $quta=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$useridss' and level<=3");
    while($quta1=mysqli_fetch_array($quta))
    {
        $income_id=$quta1['income_id'];
        $level=$quta1['level'];
        
        $direct_dwnId=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$income_id'"));
        
            
                
             
                
                        
                        
                        if($level==1 && $direct_dwnId['rank']>=5){ $spc=10;}
                        else if($level==2 && $direct_dwnId['rank']>=9){ $spc=5; }
                         else{ $spc=0; }
                         
                       // else if($level==3 && $direct_dwnId['rank']>=7){ $spc=5; }
                      
                       
                            
                            $withdrawal_commission=$amount*$spc/100;
                            
                            if($withdrawal_commission!='' && $withdrawal_commission!=0 && $direct_dwnId['user_plan']>0)
                            {
                        
                            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                        
                            mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");
                            
                            mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Leadership Match Bonus','Unilevel Leadership Match Bonus From Level $level','$amount','$spc','$package','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$invoice_no1')");   
                        
                            }else{
                                 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit_leps values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$useridss','$date','Unilevel Leadership Match Bonus','Unilevel Leadership Match Bonus From Level $level','$amount','$spc','".$direct_dwnId['rank']."','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$invoice_no1')");  
                            }
                        
        

        
        
      }
       
    }


$invoice_no1 = rand(0001,9000);
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration  where `rank`>=1");

while ($rds = mysqli_fetch_array($rd)) {
    $uid  = $rds['user_id'];
  $rank = $rds['rank'];
 
   
    unilevel_commission($uid,$rank,$invoice_no1);
     
}
    mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_direct  set status='1', purchase_type='$invoice_no1'");



###  End Unilevel Closing ###

### Start  Unilevel Closing ###

$date=date('Y-m-d');
function rank_update($user_id,$rank,$active_date){
$userid=$user_id;
$uid=$userid;
$invoice_no=$uid.rand(1001,9999);
$activation_date=date('Y-m-d', strtotime('+28 days', strtotime($active_date)));

if($date<=$activation_date){
$rank1=1; 
$rank2=1; 
$rank3=1; 
$rank4=1; 

}else{
  $rank1=0;$rank2=0;$rank3=0;$rank4=0;
}
         
        $check1= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count1>0"));
        if($check1>0)
        {
        $date = date('Y-m-d');
        $rank_id=2;
        $rank_name='Star';
        $recom='25';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
       if($rank1==1){
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Superstar Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
       }
       mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count1=(rank_count1-1) where user_id='".$uid."'" );
       }   
       
       
         
        $check2= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count2>0"));
        if($check2>0)
        {
        $date = date('Y-m-d');
        $rank_id=3;
        $rank_name='Star Marker';
        $recom='50';
        $recom1=$recom;   
        
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        if($rank2==1){
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Superstar Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
         }
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count2=(rank_count2-1) where user_id='".$uid."'" );
         } 
            
         
        $check3= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count3>0"));
        if($check3>0)
        {
        $date = date('Y-m-d');
        $rank_id=4;
        $rank_name='Manager';
        $recom='100';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
         if($rank3==1){
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Superstar Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
       }
       mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count3=(rank_count3-1) where user_id='".$uid."'" );

        } 
        
        
            
        $check4= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count4>0"));
        if($check4>0)
        {
        $date = date('Y-m-d');
        $rank_id=5;
        $rank_name='Senior Manager';
        $recom='250';
        $recom1=$recom;
       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
       if($rank4==1){
       mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Superstar Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
       }
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count4=(rank_count4-1) where user_id='".$uid."'" );
        } 
        
                     
        $check5= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count5>0"));
        if($check5>0)
        {
        $date = date('Y-m-d');
        $rank_id=6;
        $rank_name='Director';
        $recom='1000';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count5=(rank_count5-1) where user_id='".$uid."'" );    
        } 
        
        
        $check6= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count6>0"));
        if($check6>0)
        {
        $date = date('Y-m-d');
        $rank_id=7;
        $rank_name='Senior Director';
        $recom='1250';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
         mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count6=(rank_count6-1) where user_id='".$uid."'" );  
         }   
         
        
        $check7= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count7>0"));
        if($check7>0)
        {
        $date = date('Y-m-d');
        $rank_id=8;
        $rank_name='Excecutive';
        $recom='2000';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count7=(rank_count7-1) where user_id='".$uid."'" ); 
        }    
        
        
        
        $check8= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count8>0"));
        if($check8>0)
        {
        $date = date('Y-m-d');
        $rank_id=9;
        $rank_name='Senior Excecutive';
        $recom='3000';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count8=(rank_count8-1) where user_id='".$uid."'" ); 
        }  
             
                     
        $check9= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count9>0"));
        if($check9>0)
        {
        $date = date('Y-m-d');
        $rank_id=10;
        $rank_name='Diamond';
        $recom='6000';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count9=(rank_count9-1) where user_id='".$uid."'" ); 
            
        }  
        
        
        
        $check10= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count10>0"));
        if($check10>0)
        {
        $date = date('Y-m-d');
        $rank_id=11;
        $rank_name='Blue Diamond';
        $recom='10000';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count10=(rank_count10-1) where user_id='".$uid."'" );         

         }  
         
         
                      
        $check11= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count11>0"));
        if($check11>0)
        {
        $date = date('Y-m-d');
        $rank_id=12;
        $rank_name='Black Diamond';
        $recom='15000';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count11=(rank_count11-1) where user_id='".$uid."'" );  
            
        }
        
        
        
        $check12= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count12>0"));
        if($check12>0)
        {
        $date = date('Y-m-d');
        $rank_id=13;
        $rank_name='Crown Diamond';
        $recom='30000';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count12=(rank_count12-1) where user_id='".$uid."'" );
        }
        
        
                       
        $check13= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select id from my_rank where user_id='".$uid."' and rank_count13>0"));
        if($check13>0)
        {
        $date = date('Y-m-d');
        $rank_id=14;
        $rank_name='Upward Crown Ambassador';
        $recom='60000';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count13=(rank_count13-1) where user_id='".$uid."'" );
        }
                  
}                          
                          
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_plan>0  ");
while($rds=mysqli_fetch_array($rd)){
$uid = $rds['user_id'];
$capping = $rds['capping'];
$rank=$rds['rank_name'];
$rankid=$rds['rank'];
$uid_ref=$rds['ref_id'];
$active_date=$rds['activation_date'];
rank_update($uid,$rankid,$active_date);
}           
                            
                          
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_plan>0 ");  //and user_id='GH924447' 
while($rds=mysqli_fetch_array($rd)){
$uid = $rds['user_id'];
$capping = $rds['capping'];
$rank=$rds['rank_name'];
$rankid=$rds['rank'];
$uid_ref=$rds['ref_id'];
$active_date=$rds['activation_date'];
$autoship_pv=$rds['autoship_pv'];

if($rankid>8){
commision_global_leadership($uid,$rankid);
} 
      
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

 if($leftamt1>=250 && $rightamt1>=250 && $direct_left_active>=1 && $direct_right_inactive>=1)
 {

  //echo $lesser_bv; die;

    if($lesser_bv>0){

      
 // $queryspvd   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(self_repurchase) as total_pv from user_registration where user_id='$uid' "));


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
   
     
   //echo $rankid; echo "<br>"; echo $per; echo "<br>"; echo $capping; die;

     
       if($uid=='NG815163' || $uid=='NG647380'){
            
          $per=1; 
        }else{
          $per=$per;
        } 
        
        
     $amount=$lesser_bv*$per/100;
       //  $amount2=$amount;
   
     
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

function commision_global_leadership($uid,$rankid){
    
$date=date('Y-m-d');
$st_date = date('Y-m-01');
$ed_date= date('Y-m-t');
$invoice_no=$uid.rand(1001,9999);
//echo $st_date.'--'.$ed_date;die;
  
  
$que_bv  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(bv) as totpair FROM `manage_bv_history` WHERE (date BETWEEN '$st_date' AND '$ed_date') and description!='Carry Forward BV'"));
 
$que_pv  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pv) as totpair FROM `manage_pv_history` WHERE (date BETWEEN '$st_date' AND '$ed_date') and description!='Carry Forward PV'")); 

$this_month_bv_total=$que_bv['totpair'];  
$this_month_pv_total=$que_pv['totpair'];
$total_business=$this_month_bv_total+$this_month_pv_total;
$percentage=$total_business*2/100;
//echo 'total busines='.$total_business.'----- percentage(2%)='.$percentage.'<br>';

$rank9= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='10' and status='0' "));
$rank10= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='11' and status='0' "));
$rank11= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='12' and status='0' "));
$rank12= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='13' and status='0'  "));
$rank13= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"],"select * from rank_achiever where reward_id='14' and status='0'  "));

//echo 'rank9='.$rank9.'-- rank10='.$rank10.'-- rank11='.$rank11.'-- rank12='.$rank12.'-- rank13='.$rank13.'<br>';

$total_rank=$rank9+($rank10*2)+($rank11*4)+($rank12*6)+($rank13*10);

//echo 'totalrank='.$total_rank;die;

$share_amount=$percentage/$total_rank;

if($rankid=='10')
{
  $rwallet_rank=$share_amount;  
}else if($rankid=='11'){
     $rwallet_rank=$share_amount*2; 
}else if($rankid=='12'){
  $rwallet_rank=$share_amount*4;
}else if($rankid=='13'){
      $rwallet_rank=$share_amount*6;
}else if($rankid=='14'){    
  $rwallet_rank=$share_amount*10;
}else{
    
}

$admin=0;
$tds=0;
//echo '1 share value='.$share_amount;die;
if($rwallet_rank>0 && $rwallet_rank!=''){
  mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$rwallet_rank','0','$admin','$tds','$uid','Admin','$date','Global Leadership Bonus','$total_business','$percentage','$share_amount','$invoice_no','$rankid','1','Income Wallet',CURRENT_TIMESTAMP,'$total_rank')");
}            
}


//code for closing credit debit
     
echo "Matching Closing Done";
//die;
?>