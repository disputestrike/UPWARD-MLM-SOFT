<?php
die;exit;
include("lib/config.php");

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
        $rank_id=1;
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
        $rank_id=2;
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
        $rank_id=3;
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
        $rank_id=4;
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
        $rank_id=5;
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
        $rank_id=6;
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
        $rank_id=7;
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
        $rank_id=8;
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
        $rank_id=9;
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
        $rank_id=10;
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
        $rank_id=11;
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
        $rank_id=12;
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
        $rank_id=13;
        $rank_name='Upward Crown Ambassador';
        $recom='60000';
        $recom1=$recom;
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$recom1','0','0','0','$uid','Admin','$date','Rank Achievement Bonus','Rank Achievement Bonus From $rank_name Rank','Rank Achievement Bonus','$rank_name','0','$rank_id','1','Income Wallet',CURRENT_TIMESTAMP,'0')");  
        mysqli_query($GLOBALS["___mysqli_ston"],"UPDATE `my_rank` SET rank_count13=(rank_count13-1) where user_id='".$uid."'" );
        }
                  
}                          
                          
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_plan>0 ");
while($rds=mysqli_fetch_array($rd)){
$uid = $rds['user_id'];
$capping = $rds['capping'];
$rank=$rds['rank_name'];
$rankid=$rds['rank'];
$uid_ref=$rds['ref_id'];
$active_date=$rds['activation_date'];
rank_update($uid,$rankid,$active_date);


}


echo "Monthly Rank Closing Done";
//die;
?>