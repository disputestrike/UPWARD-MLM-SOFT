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

  $querys1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where status='0' and income_id='$uid' and position='left' and date<='$date'"));
  $leftamt  = $querys1['totalleftamount'];

  $querys12   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where status='0' and income_id='$uid' and position='right' and date<='$date'"));
  $rightamt   = $querys12['totalrightamount'];

 $direct_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User' and binary_pos='left'"));
 $direct_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User' and binary_pos='right'"));

if($leftamt>=1 && $rightamt>=1)
{

 if($leftamt <= $rightamt){
    $lesser_bv  = $leftamt;
    $carry    = $rightamt-$leftamt;
    $pos    = 'right';
  }else{
    $lesser_bv  = $rightamt;
    $carry    = $leftamt-$rightamt;
    $pos    = 'left';
  }

  $match = $lesser_bv;
  $carry = $carry;

  mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_repurchase set status='1' where date<='$date' and income_id='$uid'");
  if($carry>0){
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_repurchase values(NULL,'$uid','$uid','1','$carry','$pos','Carry Forward BV','$date',CURRENT_TIMESTAMP,'0','$carry','1')");
  }


  if($lesser_bv>0)
  {
       mysqli_query($GLOBALS["___mysqli_ston"], "insert into matching_binary values(NULL,'$total_activation','$bv_rate_value','$date','$lesser_bv','$uid','0')");
  }
  
  $total_pair=$total_pair+$lesser_bv;

}

}


 $per_pairs=($bv_rate_value / $total_pair);
 $per_pair=number_format($per_pairs,2);
 $total_binary_amount=$bv_rate_value*$per_pair;

 mysqli_query($GLOBALS["___mysqli_ston"], "insert into matching values(NULL,'$total_activation','$bv_rate_value','$date','$total_pair','$total_binary_amount','$per_pair','0')");

// echo "Total Matching Done";
 //die;
 
 //repurchase matching income
 //level comission
function rep_commission_of_level($user_id,$amount,$invoice_no)
{
	  $date=date('Y-m-d');
	  $user=$user_id;

      $select_upl=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$user_id' and level<=10");
      while($select_upl1=mysqli_fetch_array($select_upl))
      {
         $upid=$select_upl1['income_id'];
         $level=$select_upl1['level'];

         $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$upid'"));
         
         if($level=='1'){
            $spc=5;
            
         }else if($level=='2'){
            $spc=4;  
            
         }else if($level=='3'){
            $spc=3;   
            
         }else if($level=='4'){
            $spc=2;   
            
         }else if($level=='5'){
            $spc=1;   
            
         }else if($level=='6'){
            $spc=1;  
            
         }else if($level=='7'){
            $spc=1;   
            
         }else if($level=='8'){
            $spc=1;   
            
         }else if($level=='9'){
            $spc=1;   
            
         }else if($level=='10'){
            $spc=1;  
            
         }
         
         else{
            $spc=0; 
         }

            $withdrawal_commission=$amount*$spc/100;
            $rwallet=$withdrawal_commission;
            $invoice_no=$upid.rand(10000,99999);
        
            if($withdrawal_commission!='' && $withdrawal_commission!=0 && $comm['user_rank_name']!='Free User')
            {
            mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='".$upid."'");
            $urls="https://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
            mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$upid','$rwallet','0','0','$upid','$user','$date','Repurchase Level Income','Earn Repurchase Level Income from $useridss for $amount Package','$amount','$level','$invoice_no','$spc','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");    
        }
    }

} //function close here 


$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
$useridss="Admin";

$rdddd= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from matching where status='0' and date='$date'"));

$per_pair=$rdddd['per_pair'];

$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from matching_binary where status='0'");
while($rds=mysqli_fetch_array($rd)){
    
 $uid  = $rds['user_id'];
 
 $rdasas=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date='$date' and ttype='Repurchase Matching Income' and user_id='".$uid."'"));

 if($rdasas==0){

    $pair=$rds['pair'];
    $amount=$per_pair * $rds['pair'];
    
    if($amount > 0){

      $income_id=$uid;
      $invoice_no = rand(1000000001,9999999999);
      $urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
      $deduct=0;
      $income  = $amount;
      $levelspc=10;
      $self_income=$income*$levelspc/100;
     
      if($income !='' && $income>0 && $self_income !='' && $self_income>0){

          mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$income_id."'");

          mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$income','0','$deduct','$income_id','$useridss','$date','Repurchase Matching Income','Binary income of $amount for $pair pair matching','$per_pair','$pair','$invoice_no','$per_pair','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
          
          mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$self_income) where user_id='".$income_id."'");

          mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$self_income','0','0','$income_id','$useridss','$date','Repurchase Level Income','Self Repurchase Level Income','$income','0','$invoice_no','$levelspc','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");    
         
          mysqli_query($GLOBALS["___mysqli_ston"], "update matching_binary set status=1  where user_id='".$income_id."' and date<='$date'");
          
          rep_commission_of_level($income_id,$income,$invoice_no);
          
        }

    }

}
  
}

mysqli_query($GLOBALS["___mysqli_ston"], "update matching set status=1 where date<='$date'");
echo "Repurchase Matching Closing Done";

?>