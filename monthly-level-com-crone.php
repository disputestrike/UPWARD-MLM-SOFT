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
        
        //$first_day_month='2022-07-01';
        //$last_day_month='2022-07-31';
    
        $til=$_REQUEST['end_date'];
       // $til='2022-07-31';
        $date=$til;
        $end=$til;
        
    // echo $first_day_month; echo "<br>"; echo $last_day_month;  echo "<br>"; echo $til;  die;

//$curdate=date('Y-m-d');

/*if($end>$curdate){
     header("location:cmsadmin/monthly-level-closing.php?msg=Selected date is not correct!");exit();
}*/

   
$check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date='$end' and ttype='Repurchase Level Income'"));    
    
if ($check<=0) {  

$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User'");
while($rds=mysqli_fetch_array($rd)){

$uid  = $rds['user_id'];
 
$my_repurchase=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pv) as totalleftamount from eshop_purchase_detail where user_id='".$uid."' and buy_type='Repurchase' and purchase_date>='$first_day_month' and purchase_date<='$last_day_month'"));

if ($my_repurchase['totalleftamount']>0) {

    $my_repurchase_bv=$my_repurchase['totalleftamount'];

}else{

    $my_repurchase_bv=0;
}
 

    if($my_repurchase_bv > 0){

      $income_id=$uid;
     
      $invoice_no = rand(1000000001,9999999999);
      $urls   = "http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
    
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
                                    
                                    if($rank<4){
                                      $target = 200;
                                    }elseif($rank==4){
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
                                    
                                    
                                    if(!empty($my_repurchase_bv) && ($my_repurchase_bv>=$target)) {
                                        $repurchase=1;
                                    }else{
                                        $repurchase=0;  
                                    }
    
                                
                                   /* if(($rank>=4) && !empty($my_repurchase_bv) && ($my_repurchase_bv>=$target)) {
                                        $repurchase=1;
                                    }elseif(($rank<4) && !empty($my_repurchase_bv) && ($my_repurchase_bv>=$target)){
                                        $repurchase=1;
                                    }else{
                                        $repurchase=0;  
                                    }*/
    
    //    
    
      $totalamt=$my_repurchase_dp;    
      $levelspc=10;
      $self_income=$totalamt*$levelspc/100;
      $admin1 = 0;
      $tds1 = $self_income*5/100;
      $deduct1=$admin1+$tds1;
      $self_incomes=$self_income-$deduct1;
      
        if($self_incomes !='' && $self_incomes>0 && $totalamt>0 && $repurchase==1){

          mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$self_incomes) where user_id='".$income_id."'");

          mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$income_id','$self_incomes','0','$admin1','$tds1','$income_id','$useridss','$date','Repurchase Level Income','Self Repurchase Level Income','$totalamt','0','$invoice_no','$levelspc','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");    
        
          rep_commission_of_level($income_id,$totalamt,$invoice_no,$date,$first_day_month,$last_day_month);
          
        }
    
    }


  

}


//code for closing credit debit
                             

                                $data18=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5,sum(tds) as tds_charge from credit_debit where ttype='Repurchase Level Income' and receive_date='$date'")); 
                                 if($data18['leadtot5']!='')
                                {
                                  $tot2 = $data18['leadtot5']+$data18['tds_charge'];
                                }
                                else
                                {
                                  $tot2 = 0;
                                }
                                
                              
                               
                                if($tot2>0)
                                {
                                $total=$tot2;
                                 
                                 $invoice_no=rand(100000,999999);
                                    mysqli_query($GLOBALS["___mysqli_ston"], "insert into level_closing_management_monthly values(NULL,'$invoice_no','$total','$tot2','0','$date')");
                                    
                                }
//close code for closing credit debit

}

header("location:cmsadmin/monthly-level-closing.php?msg=Monthly Level Income Closing Done Successfully !");
}
// echo "Total Matching Done";
 //die;
 
 //repurchase matching income
 
 //level comission
function rep_commission_of_level($user_id,$amount,$invoice_no,$dates,$first_day_month,$last_day_month)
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
         
    
                                    if($rank<4){
                                      $target = 200;
                                    }elseif($rank==4){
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
                                    
                                    
                                    if(!empty($my_repurchase_bv) && ($my_repurchase_bv>=$target)) {
                                        $repurchase=1;
                                    }else{
                                        $repurchase=0;  
                                    }
                                
                                   /* if($rank>=4 && !empty($my_repurchase_bv) && ($my_repurchase_bv>=$target)) {
                                        $repurchase=1;
                                    }elseif($rank<4){
                                        $repurchase=1;
                                    }else{
                                        $repurchase=0;  
                                    }*/
                                    
                                    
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
        
        
                if($rwallet!='' && $rwallet!=0 && $comm['user_rank_name']!='Free User' && $repurchase==1)
                {
                    mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$rwallet) where user_id='".$upid."'");
                    $urls="https://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
                    mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$upid','$rwallet','0','$admin','$tds','$upid','$user','$date','Repurchase Level Income','Earn Repurchase Level Income from $useridss for $amount Package','$amount','$level','$invoice_no','$spc','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");    
                }
                
    }

} //function close here 


?>