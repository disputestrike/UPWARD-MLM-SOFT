<?php
include("lib/config.php");
//$date=date('Y-m-d');

if (isset($_POST['submits'])) {
  // echo "Testing"; die;
        $month=$_REQUEST['end_date'];
    
        $lastMonth = date('m', strtotime($month));
        $datess = new DateTime(date('Y').'-'.$lastMonth.'-01');
        $datess->modify('last day of this month');
        $first_day_month = date('Y-'.$lastMonth.'-01');
        $last_day_month = $datess->format('Y-m-d');
        
      //  $first_day_month='2022-07-01';
      //  $last_day_month='2022-07-31';
    
       $til=$_REQUEST['end_date'];
       // $til='2022-07-31';
        $date=$til;
        $end=$til;
        
     //echo $first_day_month; echo "<br>"; echo $last_day_month;  echo "<br>"; echo $til;  die;

$curdate=date('Y-m-d');

if($end>$curdate){
     header("location:cmsadmin/monthly-closing.php?msg=Selected date is not correct!");exit();
}

   
$check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date='$end' and ttype='Repurchase Matching Income'"));    
    
if ($check<=0) {  

$total_pair=0;
$per_pair=0;

//$tptal_repurchase11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where buy_type='Repurchase' and purchase_date<='$end'"));

$tptal_repurchase11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where buy_type='Repurchase' and purchase_date>='$first_day_month' and purchase_date<='$last_day_month'"));

if ($tptal_repurchase11['totalleftamount']>0) {

    $totalsale=$tptal_repurchase11['totalleftamount'];

}else{

    $totalsale=0;
}

if($totalsale>0){

$bv_rate_value=$totalsale*40/100;

$total_activation= mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User' and activation_date!=''"));

$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User'");
while($rds=mysqli_fetch_array($rd)){
  $uid  = $rds['user_id'];

  $lesser_bv=0;
//echo "select sum(pair) as totalleftamount from manage_bv_history_repurchase where purchase_type='0' and income_id='$uid' and position='left' and date>='$first_day_month' and date<='$last_day_month'"; die;
  //$querys1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where status='0' and income_id='$uid' and position='left' and date<='$date'"));
  $querys1  = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history_repurchase where purchase_type='0' and income_id='$uid' and position='left' and date>='$first_day_month' and date<='$last_day_month'"));
  $leftamt  = $querys1['totalleftamount'];

  $querys12   =   mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history_repurchase where purchase_type='0' and income_id='$uid' and position='right' and date>='$first_day_month' and date<='$last_day_month'"));
  $rightamt   = $querys12['totalrightamount'];

 $direct_left=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User' and binary_pos='left'"));
 $direct_right=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where ref_id='$uid' and user_rank_name!='Free User' and binary_pos='right'"));

// echo $totalsale; echo "<br>"; echo $leftamt;  echo "<br>"; echo $rightamt;  die;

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

 // mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_repurchase set status='1' where date<='$date' and income_id='$uid'");
 
  mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_repurchase set purchase_type='1' where date<='$end' and income_id='$uid'");
 
  if($carry>0){
    
    mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_repurchase values(NULL,'$uid','$uid','1','$carry','$pos','Lost BV','$date',CURRENT_TIMESTAMP,'0','$carry','2')");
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
 
 mysqli_query($GLOBALS["___mysqli_ston"], "insert into monthly_bv_rate_status values(NULL,'$date','$totalsale','$bv_rate_value','$total_pair','$per_pair')");
 
 $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
 $useridss="Admin";

$rdddd= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from matching where status='0' and date='$date'"));
$per_pair=$rdddd['per_pair'];

$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from matching_binary where status='0'");
while($rds=mysqli_fetch_array($rd)){
    
$uid  = $rds['user_id'];
 
$my_repurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='".$uid."' and buy_type='Repurchase' and purchase_date>='$first_day_month' and purchase_date<='$last_day_month'"));

if ($my_repurchase['totalleftamount']>0) {

    $my_repurchase_bv=$my_repurchase['totalleftamount'];

}else{

    $my_repurchase_bv=0;
}
 
 //$rdasas=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date='$date' and ttype='Repurchase Matching Income' and user_id='".$uid."'"));

 //if($rdasas==0){

    $pair=$rds['pair'];
    $amount=$per_pair * $rds['pair'];
    
    if($amount > 0){

      $income_id=$uid;
      $invoice_no = rand(1000000001,9999999999);
      $urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
      
      $admin = 0;
      $tds = $amount*5/100;
      
      $deduct=$admin+$tds;
      $amount1 = $amount-$deduct;
      $income  = $amount1;
      
      if($income !='' && $income>0){

          mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$income) where user_id='".$income_id."'");

          mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$income','0','$admin','$tds','$income_id','$useridss','$date','Repurchase Matching Income','Binary income of $amount for $pair pair matching','$per_pair','$pair','$invoice_no','$per_pair','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
          
        }
        
        
    //rank
       $my_repurchase_dp=0;
        $rdwww = mysqli_query($GLOBALS["___mysqli_ston"], "select * from eshop_purchase_detail where user_id='$income_id' and buy_type='Repurchase' and purchase_date>='$first_day_month' and purchase_date<='$last_day_month'");
        while($row_config=mysqli_fetch_array($rdwww)){
                $gst = $row_config['gst_percent'];
                $netamount=$row_config['dp'];
                $totgst=(100+$gst);
                $unit_amount=($netamount * 100 / $totgst);
                $my_repurchase_dp=$my_repurchase_dp+$unit_amount;
        }
        
                $user_rank = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select rank from user_registration where user_id='$income_id'"));
                $rank=$user_rank['rank'];
    
                                    if($rank==4){
                                      $target = 200;
                                    }elseif($rank==5){
                                      $target = 400;
                                    }elseif($rank==6){
                                      $target = 400;
                                    }elseif($rank==7){
                                      $target = 800;
                                    }elseif($rank==8){
                                      $target = 800;
                                    }elseif($rank==9){
                                      $target = 1500;
                                    }elseif($rank==10){
                                      $target = 1500;
                                    }elseif($rank==11){
                                      $target = 2500;
                                    }elseif($rank==12){
                                      $target = 2500;
                                    }elseif($rank==13){
                                      $target = 3000;
                                    }elseif($rank==14){
                                      $target = 3000;
                                    }elseif($rank==15){
                                      $target = 3500;
                                    }elseif($rank==16){
                                      $target = 3500;
                                    }else{
                                      $target=0; 
                                    }
    
                                
                                    if($rank>=4 && !empty($my_repurchase_bv) && ($my_repurchase_bv>=$target)) {
                                        $repurchase=1;
                                    }elseif($rank<4){
                                        $repurchase=1;
                                    }else{
                                        $repurchase=0;  
                                    }
    
    //    
    
      $totalamt=$my_repurchase_dp;    
      $levelspc=10;
      $self_income=$totalamt*$levelspc/100;
      $admin1 = 0;
      $tds1 = $self_income*5/100;
      $deduct1=$admin1+$tds1;
      $self_incomes=$self_income-$deduct1;
      
       /* if($self_incomes !='' && $self_incomes>0 && $totalamt>0 && $repurchase==1){

          mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$self_incomes) where user_id='".$income_id."'");

          mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$self_incomes','0','$admin1','$tds1','$income_id','$useridss','$date','Repurchase Level Income','Self Repurchase Level Income','$totalamt','0','$invoice_no','$levelspc','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");    
        
          rep_commission_of_level($income_id,$totalamt,$invoice_no,$date,$first_day_month,$last_day_month);
          
          mysqli_query($GLOBALS["___mysqli_ston"], "update matching_binary set status=1  where user_id='".$income_id."' and date<='$date'");
          
        }*/
    
    }

//}
  
}

mysqli_query($GLOBALS["___mysqli_ston"], "update matching set status=1 where date<='$date'");

royality_bonus($dates,$first_day_month,$last_day_month);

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

                               /* $data18=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Level Income' and receive_date='$date'")); 
                                 if($data18['leadtot5']!='')
                                {
                                  $tot2 = $data18['leadtot5']+$data18['tds_charge'];
                                }
                                else
                                {
                                  $tot2 = 0;
                                }*/
                                
                                 $data19=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5,sum(tds) as tds_charge from credit_debit where ttype='Roality Income' and receive_date='$date'")); 
                                 if($data19['leadtot5']!='')
                                {
                                  $tot3 = $data19['leadtot5']+$data19['tds_charge'];
                                }
                                else
                                {
                                  $tot3 = 0;
                                }
                               
                                
                               
                                if($tot1>0 || $tot2>0 || $tot3>0)
                                {
                                $total=$tot1+$tot2+$tot3;
                                 
                                 $invoice_no=rand(100000,999999);
                                    mysqli_query($GLOBALS["___mysqli_ston"], "insert into closing_management_monthly values(NULL,'$invoice_no','$total','$tot1','$tot2','$tot3','0','$date')");
                                    
                                }
//close code for closing credit debit

}

}

header("location:cmsadmin/monthly-closing.php?msg=Monthly Closing Done Successfully !");
}
// echo "Total Matching Done";
 //die;
 
 //repurchase matching income
 
 //level comission
function rep_commission_of_level12($user_id,$amount,$invoice_no,$dates,$first_day_month,$last_day_month)
{
	 // $date=date('Y-m-d');
	  $date=$dates;
	  $user=$user_id;

      $select_upl=mysqli_query($GLOBALS["___mysqli_ston"], "select * from matrix_downline where down_id='$user_id' and level<=10");
      while($select_upl1=mysqli_fetch_array($select_upl))
      {
         $upid=$select_upl1['income_id'];
         $level=$select_upl1['level'];
         
         $my_repurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='".$upid."' and buy_type='Repurchase' and purchase_date>='$first_day_month' and purchase_date<='$last_day_month'"));

        if ($my_repurchase['totalleftamount']>0) {
        
            $my_repurchase_bv=$my_repurchase['totalleftamount'];
        
        }else{
        
            $my_repurchase_bv=0;
        }

         $comm=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$upid'"));
         $rank=$comm['rank'];
    
                                    if($rank==4){
                                      $target = 200;
                                    }elseif($rank==5){
                                      $target = 400;
                                    }elseif($rank==6){
                                      $target = 400;
                                    }elseif($rank==7){
                                      $target = 800;
                                    }elseif($rank==8){
                                      $target = 800;
                                    }elseif($rank==9){
                                      $target = 1500;
                                    }elseif($rank==10){
                                      $target = 1500;
                                    }elseif($rank==11){
                                      $target = 2500;
                                    }elseif($rank==12){
                                      $target = 2500;
                                    }elseif($rank==13){
                                      $target = 3000;
                                    }elseif($rank==14){
                                      $target = 3000;
                                    }elseif($rank==15){
                                      $target = 3500;
                                    }elseif($rank==16){
                                      $target = 3500;
                                    }else{
                                      $target=0; 
                                    }
    
                                
                                    if($rank>=4 && !empty($my_repurchase_bv) && ($my_repurchase_bv>=$target)) {
                                        $repurchase=1;
                                    }elseif($rank<4){
                                        $repurchase=1;
                                    }else{
                                        $repurchase=0;  
                                    }
                                    
                                    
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
            
            $admin = 0;
            $tds = $withdrawal_commission*5/100;
      
            $deduct=$admin+$tds;
            $amount1 = $withdrawal_commission-$deduct;
            $rwallet=$amount1;
            
            $invoice_no=$upid.rand(10000,99999);
        
           // if($repurchase==1){  
        
                if($rwallet!='' && $rwallet!=0 && $comm['user_rank_name']!='Free User' && $repurchase==1)
                {
                mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='".$upid."'");
                $urls="https://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$upid','$rwallet','0','$admin','$tds','$upid','$user','$date','Repurchase Level Income','Earn Repurchase Level Income from $useridss for $amount Package','$amount','$level','$invoice_no','$spc','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");    
                }
                
           // }
    }

} //function close here 


 //royality comission
function royality_bonus($dates,$first_day_month,$last_day_month)
{
   
$til=$dates;

$date=$til;

$end=$til;

$check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date='$end' and ttype='Roality Income'"));

if ($check<=0) {

//$comapany_turn= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pp) as tbv FROM `amount_detail` where payment_date<='$end'"));
$comapany_turn= mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT sum(pp) as tbv FROM `amount_detail` where payment_date>='$first_day_month' and payment_date<='$last_day_month'"));
$comapany_turn_over_bv = $comapany_turn['tbv'];

if ($comapany_turn_over_bv == '') {
    $comapany_turn_over_bv = 0;
} else {
    $comapany_turn_over_bv = $comapany_turn_over_bv;
}

   $two_percent=$comapany_turn_over_bv * 2 / 100;
   $three_percent=$comapany_turn_over_bv * 3 / 100;
   $five_percent=$comapany_turn_over_bv * 5 / 100;

   $te_rank=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where rank IN(8,9)"));  
   $te_rank_point=$two_percent/$te_rank;
   
   $rp_rank=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where rank IN(10,11)"));  
   $rp_rank_point=$three_percent/$rp_rank;
   
   $da_rank=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where rank>=12"));  
   $da_rank_point=$five_percent/$da_rank;


$rd=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `user_registration` where rank>='8'");

while ($rds = mysqli_fetch_array($rd)) {
    
    $uid=$rds['user_id'];
    $rank=$rds['rank'];
    
    $my_rp_status=$rds['repurchase_status'];
    $my_auto_status=$rds['autoship_status'];
    
    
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

//$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$uid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date<='$end'"));

$querys1_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalleftamount from manage_bv_history where income_id='$uid' and position='left' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date>='$first_day_month' and date<='$last_day_month'"));

$leftamt_rank=$querys1_rank['totalleftamount'];

if ($leftamt_rank>0) {

   $leftamt=$leftamt_rank;

}else{

   $leftamt=0; 

}

$querys12_rank=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pair) as totalrightamount from manage_bv_history where income_id='$uid' and position='right' and description!='Next Pair Forwarded' and description!='Carry Forward BV' and description!='Royalty PV Distribution' and description!='Carry Forword PV Edit By Admin' and date>='$first_day_month' and date<='$last_day_month'"));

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
    
    
    $admin = 0;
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

} //royality close here 

?>