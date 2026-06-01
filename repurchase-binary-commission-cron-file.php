<?php
include("lib/config.php");

/*$til=date('Y-m-d');

$date=date('Y-m-d');

$end=date('Y-m-d');

$curdate=date('Y-m-d');*/


if (isset($_POST['submits'])) {
    
$til=$_REQUEST['end_date'];

//$dednd=explode("/",$til);
//$edate=$dednd[2]."-".$dednd[0]."-".$dednd[1];

$date=$til;

$end=$til;

$curdate=date('Y-m-d');

//echo $curdate; die;

//echo "select * from credit_debit where receive_date='$end' and ttype='Binary Income'"; die;
$check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date='$end' and ttype='Repurchase Matching Income'"));    
    
if ($check<=0) {   


$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User'");
while($rds=mysqli_fetch_array($rd)){
  $uid = $rds['user_id'];
  
  $capping = $rds['capping'];

  $right_carry_total=0;
  $left_carry_total=0;

  $uid_ref=$rds['ref_id'];
  
  $querys1   = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where status='0' and income_id='$uid' and position='left' and date<='$end'"));
  $leftamt1  = $querys1['totalleftamount'];

  $querys12   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where status='0' and income_id='$uid' and position='right' and date<='$end'"));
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
  
 $direct_total=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User'"));

 if($leftamt1>=1 && $rightamt1>=1 && $direct_total>=2)
 {

  //echo $lesser_bv; die;

    if($lesser_bv>0){

        mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_repurchase set status='1' where date<='$end' and income_id='$uid'");
      
      if($carry>0){
    
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_repurchase values(NULL,'$uid','$uid','1','$carry','$pos','Lost BV','$date',CURRENT_TIMESTAMP,'0','$carry','0')");
      }
     
     $match=$lesser_bv;
     $per=5;
     
     $amount=$lesser_bv*$per/100;
     
     $capping=20000;
     
     if($amount>$capping){
        $amount=$capping;
     }else{
        $amount=$amount; 
     }
     
     // $admin = $amount*5/100;
      $admin = 0;
      $tds = $amount*5/100;
      
      $deduct=$admin+$tds;
      
      $amount1 = $amount-$deduct;

      $invoice_no=$uid.rand(1001,9999);
      $rwallet=$amount1;
      
    // echo $uid; echo "<br>"; echo $amount; echo "<br>"; echo $match; die;
    
    if($rwallet!='' && $rwallet!=0){
        
        $urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
        
        mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='".$uid."'");

        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$uid','$rwallet','0','$admin','$tds','$uid','Admin','$date','Repurchase Matching Income','$per','$amount','$lesser_bv','$invoice_no','$match','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
       
    }
  
  }
}

}

//code for closing credit debit
                                $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot1,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Matching Income' and receive_date='$date'")); 
                                 if($data11['leadtot1']!='')
                                {
                                  $tot1 = $data11['leadtot1']+$data11['tds_charge'];
                                }
                                else
                                {
                                  $tot1 = 0;
                                }
                                
                                if($tot1>0)
                                {
                                  $total=$tot1+$tot2+$tot3+$tot5+$tot6+$tot7;
                                 
                                  $invoice_no=rand(100000,999999);
                                  mysqli_query($GLOBALS["___mysqli_ston"], "insert into closing_management_weekly values(NULL,'$invoice_no','$total','$tot8','$tot1','$tot2','$tot3','$tot5','$tot6','$tot7','0','$date')");
                                  //mysqli_query($GLOBALS["___mysqli_ston"], "insert into closing_management_monthly values(NULL,'$invoice_no','$total','$tot1','$tot2','$tot3','0','$date')");
                                    
                                }
//close code for closing credit debit


}
    
header("location:cmsadmin/weekly-closing-reports.php?msg=Weekly Closing Done Successfully !");    
    
}

echo "Repurchase Matching Closing Done";
die;
?>