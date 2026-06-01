<?php
include("lib/config.php");

//$date=date('Y-m-d');

function commission_of_leadership_self($useridss,$senderid,$amount,$directrank,$invoice_no,$date){

   // $date=date('Y-m-d');
   
    $date=$date;
   
    $spc=$directrank;
    
    $rwallets = $amount*$spc/100;
    
    $admin=0;
    $tds=0;
    $deduct=$admin+$tds;
    
    $amount1 = $rwallets-$deduct;
   // $invoice_no=$useridss.rand(1001,9999);
   
    $invoice_no=$invoice_no;
	
	if($amount1 != '' && $amount1 != 0){
        $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
        
	    mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$amount1) where user_id='".$useridss."'");

        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$useridss','$amount1','0','$admin','$tds','$useridss','$senderid','$date','Leadership Income Self','$spc','$amount','$directrank','$amount','$directrank','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
       
	  }
}


function commission_of_leadership($useridss,$sender_id,$amount,$percent,$my_rank_slab,$directrank,$total_self,$invoice_no,$date){

    //$date=date('Y-m-d');
    
    $date=$date;
    
    $spc=$percent;
    
    $rwallets = $amount*$spc/100;
    
    $admin=0;
    $tds=0;
    $deduct=$admin+$tds;
    
    $amount1 = $rwallets-$deduct;
   // $invoice_no=$useridss.rand(1001,9999);
   
    $invoice_no=$invoice_no;
	
	if($amount1 != '' && $amount1 != 0){
        $urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
        
	    mysqli_query($GLOBALS["___mysqli_ston"], "update final_e_wallet set amount=(amount+$amount1) where user_id='".$useridss."'");

        mysqli_query($GLOBALS["___mysqli_ston"], "insert into credit_debit values(NULL,'$invoice_no','$useridss','$amount1','0','$admin','$tds','$useridss','$sender_id','$date','Leadership Income','$spc','$amount','$my_rank_slab','$total_self','$directrank','1','Income Wallet',CURRENT_TIMESTAMP,'$urls')");
       
	  }
}

//Generation Bonus close
if (isset($_POST['submits'])) {
    
     // echo "Testing"; die;
        $month=$_REQUEST['end_date'];
    
        $lastMonth = date('m', strtotime($month));
        $datess = new DateTime(date('Y').'-'.$lastMonth.'-01');
        $datess->modify('last day of this month');
        $first_day_month = date('Y-'.$lastMonth.'-01');
        $last_day_month = $datess->format('Y-m-d');
        
        $til=$_REQUEST['end_date'];
     
        $date=$til;
        $end=$til;
        
    // echo $first_day_month; echo "<br>"; echo $last_day_month;  echo "<br>"; echo $til;  die;

        $curdate=date('Y-m-d');
        
        if($end>$curdate){
             header("location:cmsadmin/monthly-closing.php?msg=Selected date is not correct!");exit();
        }


$check=mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "select * from credit_debit where receive_date='$end' and (ttype='Leadership Income Self' || ttype='Leadership Income')"));    
    
if ($check<=0) {
    
$rd = mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_rank_name!='Free User' and rank_slab>0 order by id asc");
while($rds=mysqli_fetch_array($rd)){
    $uid = $rds['user_id'];

    $my_rank_slab = $rds['rank_slab'];
    
    $downlines = mysqli_query($GLOBALS["___mysqli_ston"],"Select down_id from matrix_downline where income_id='$uid' and level='1' order by id asc");
    while($downline = mysqli_fetch_array($downlines)){
        $totdownbusiness = 0;
        $downdowninv = 0;
        $downselfinv = 0;
        $self_svs=0;
        $total_self=0;
        $down_id=$downline['down_id'];
        
        $invoice_no=$down_id.rand(1001,9999);
        
        
        $down_rank = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select rank_slab from user_registration where user_id='$down_id'"));
        $directrank = $down_rank['rank_slab'];
        
        $downselfinvest = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"Select sum(pp) as self_cc from amount_detail where user_id='$down_id' and date>='$first_day_month' and date<='$last_day_month'"));
        $downselfinv = $downselfinvest['self_cc'];
        
        $self_sv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pb) as tot_amount from lifejacket_subscription where user_id='$down_id' and purchase_date>='$first_day_month' and purchase_date<='$last_day_month'"));
        $self_svs=$self_sv['tot_amount'];
        
        $total_self=$downselfinv+$self_svs;
        
        if($directrank>0 && $total_self>0){
            
            if($directrank>0){
                commission_of_leadership_self($down_id,$down_id,$total_self,$directrank,$invoice_no,$date);
            }
            
        }
        
        
        $downdowninvest_sv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select sum(pb) as downbv from lifejacket_subscription where user_id IN (Select down_id from matrix_downline where income_id='$down_id' order by id asc) and date>='$first_day_month' and date<='$last_day_month'"));
        $downdowninv_sv = $downdowninvest_sv['downbv'];
        
        $downdowninvest_rsv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "Select sum(pp) as downbv from amount_detail where user_id IN (Select down_id from matrix_downline where income_id='$down_id' order by id asc) and purchase_date>='$first_day_month' and purchase_date<='$last_day_month'"));
        $downdowninv_rsv = $downdowninvest_rsv['downbv'];
        
        if($directrank<5){
            $totdownbusiness = $downdowninv_sv+$downdowninv_rsv+$total_self;
        }else{
            $totdownbusiness = $downdowninv_sv+$downdowninv_rsv;
        }
        
        
     //   echo $uid; echo "<br>"; echo $down_id; echo "<br>";  echo $downselfinv;  echo "<br>"; echo $downdowninv_sv; echo "<br>"; echo $downdowninv_rsv; die;
        
        if($my_rank_slab>$directrank && $totdownbusiness>0){
            
            $per=$my_rank_slab-$directrank;
    
            if($per>0){
                commission_of_leadership($uid,$down_id,$totdownbusiness,$per,$my_rank_slab,$directrank,$total_self,$invoice_no,$date);
            }
            
        }
       
    }
    //Generation Bonus 
    
}

                        //code for closing credit debit
                        
                              $data11=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot1 from credit_debit where ttype='Leadership Income Self' and receive_date='$date'")); 
                                 if($data11['leadtot1']!='')
                                {
                                  $tot1 = $data11['leadtot1']+$data11['tds_charge'];
                                }
                                else
                                {
                                  $tot1 = 0;
                                }

                               $data18=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as leadtot5 from credit_debit where ttype='Leadership Income' and receive_date='$date'")); 
                                 if($data18['leadtot5']!='')
                                {
                                  $tot2 = $data18['leadtot5']+$data18['tds_charge'];
                                }
                                else
                                {
                                  $tot2 = 0;
                                }
                                
                                
                                if($tot1>0 || $tot2>0)
                                {
                                $total=$tot1+$tot2+$tot3;
                                 
                                    $invoice_no=rand(100000,999999);
                                    mysqli_query($GLOBALS["___mysqli_ston"], "insert into closing_management_monthly values(NULL,'$invoice_no','$total','$tot1','$tot2','$tot3','0','$date')");
                                }

}
    header("location:cmsadmin/monthly-closing.php?msg=Leadership Monthly Closing Done Successfully !");
    exit();

}

echo "Leadership Closing Done";
die;
?>