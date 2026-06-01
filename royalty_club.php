<?php
include("lib/config.php");


function unilevel_commission($useridss,$rank,$invoice_no1)
  {

    $date=date('Y-m-d');

$data=mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as asasas,level,income_id  from manage_bv_history_direct where income_id='$useridss' and status=0 group by level");
                      while($data1=mysqli_fetch_array($data))
                      {
     echo   $income_id=$data1['income_id'];
        $level=$data1['level'];
         $amount=$data1['asasas'];
        $direct_dwnId=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$useridss'"));
        
            
                  $invoice_no = rand(0000000001,9000000000);
             
                
                        
                        
                        if($level==1 && $rank>=2){ $spc=7;}
                        else if($level==2 && $rank>=3){ $spc=7; }
                        else if($level==3 && $rank>=4){ $spc=10; }
                        else if($level==4 && $rank>=5){ $spc=7; }
                        else if($level==5 && $rank>=8){ $spc=7; }
                        else if($level==6 && $rank>=9){ $spc=7; }
                        else if($level==7 && $rank>=10){ $spc=7; }
                        else if($level==8 && $rank>=11){ $spc=7; }
                        else if($level==9 && $rank>=12){ $spc=7; }
                        else if($level==10 && $rank>=13){ $spc=7; }
                        else{ $spc=0; }
                            
                            $withdrawal_commission=$amount*$spc/100;
                            unilevel_leadership_commission($income_id,$withdrawal_commission,$invoice_no);
                            if($withdrawal_commission!='' && $withdrawal_commission!=0 && $direct_dwnId['user_plan']>0)
                            {
                        
                            $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                        
                            mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$withdrawal_commission) where user_id='".$income_id."'");
                            
                           mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$income_id','$date','Unilevel Bonus','Unilevel Bonus From Level $level','$amount','$spc','$rank','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$invoice_no1')");  

                        
                            }else{
                                 mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit_leps values(NULL,'$invoice_no','$income_id','$withdrawal_commission','0','0','0','$income_id','$income_id','$date','Unilevel Bonus','Unilevel Bonus From Level $level','$amount','$spc','$rank','$level','1','Income Wallet',CURRENT_TIMESTAMP,'$invoice_no1')");  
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
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration  where rank>=1");

while ($rds = mysqli_fetch_array($rd)) {
    $uid                = $rds['user_id'];
  $rank = $rds['rank'];
 
   
    unilevel_commission($uid,$rank,$invoice_no1);
     
}
    mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_direct  set status='1', purchase_type='$invoice_no1'");
echo "Unilevel Closing Done";
?>