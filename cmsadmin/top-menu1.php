 <?php
$d = strtotime("today");
$start_week = strtotime("last sunday midnight",$d);
$end_week = strtotime("next saturday",$d);
$start = date("Y-m-d",$start_week); 
$end = date("Y-m-d",$end_week);  
$dt=date('m');
$dt1=date('Y');
$ms1=$dt1."-".$dt."-".'01';
$ms2=$dt1."-".$dt."-".'31';
$ms3=$dt1."-".'01'."-".'01';
$ms4=$dt1."-".'12'."-".'31';


                        //$start_week = strtotime("last sunday midnight",$d);
                        
                        //$end_week = strtotime("next saturday",$d);
                        
                        $start_week = strtotime("last thursday midnight",$d);
                        
                        $end_week = strtotime("next wednesday",$d);
                        
                        $start = date("Y-m-d",$start_week); //First Day of Week
                        
                        $end = date("Y-m-d",$end_week);  // Last day of week
                        
                        $thursday = date("Y-m-d", strtotime("last thursday"));
                        $current=date('Y-m-d');
                        //echo $thursday; die;
                        
                        
                        $d = strtotime("today");

                        $thurdaysss = strtotime("last thursday midnight",$d);
                        
                        $wednesdayss = strtotime("next wednesday",$d);
                        
                        $starting = date("Y-m-d",$thurdaysss); //First Day of Week
                        
                        $ending = date("Y-m-d",$wednesdayss);  // Last day of week
                        
                        
                        /*$this_week_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Perfomers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date between '$start' and '$end'"));
                    
                        $this_year_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Perfomers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date between '$ms3' and '$ms4'"));
                        
                        $this_month_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Perfomers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date between '$ms1' and '$ms2'"));
   
                        $today_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Perfomers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date='".date('Y-m-d')."'"));                 
*/

                        $this_week_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Perfomers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date between '$start' and '$end'"));
                    
                        $this_year_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Perfomers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date between '$ms3' and '$ms4'"));
                        
                        $this_month_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Perfomers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date between '$ms1' and '$ms2'"));
   
                        $today_payout=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(credit_amt) as total66,sum(admin_charge) as ad_charge,sum(tds) as tds_charge from credit_debit where (ttype='Binary Income' || ttype='Level Income' || ttype='Loality Income' || ttype='Royality Income' || ttype='BIKE FUND' || ttype='CAR FUND' || ttype='HOME FUND' || ttype='Perfomers Income' || ttype='Repurchase Matching Income' || ttype='Repurchase Level Income') and receive_date='".date('Y-m-d')."'"));
?>
 <?php $queryBV5=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as total_pv from amount_detail where payment_date='".date('Y-m-d')."' and buy_type='Repurchase'"));?>
          
 <?php $query5=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as total_pv from amount_detail where payment_date='".date('Y-m-d')."' and buy_type='First Buy'"));?>
<?php
    $d = strtotime("today");

   // $start_week = strtotime("last wednesday midnight",$d);
    
   // $end_week = strtotime("next wednesday",$d);
   
   $start_week = strtotime("last thursday midnight",$d);
    
   $end_week = strtotime("next thursday",$d);
    
    $start = date("Y-m-d",$start_week); //First Day of Week
    
    $end = date("Y-m-d",$end_week);  // Last day of week
   
   $query6=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as total_pv from amount_detail where payment_date between '$start' and '$end' and buy_type='First Buy'"));
   
    //$query6=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as total_pv from amount_detail where payment_date between '$starting' and '$ending' and buy_type='First Buy'"));
?>
<?php $query7=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as total_pv from amount_detail where payment_date between '$ms1' and '$ms2' and buy_type='First Buy'"));?>
<?php $query8=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as total_pv from amount_detail where payment_date between '$ms3' and '$ms4' and buy_type='First Buy'"));?>
<?php $query9=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select sum(pp) as total_pv from amount_detail"));?>
   
                <span class="sub-title">Welcome <?php echo $uer['username']; ?> into <?=WEBSITE?> Admin dashboard</span>

                 <?php if($_SESSION['user_id']=='123456'){ ?>

                <!--<div class="state-information">
                    <div class="state-graph">
                        <div id="balance" class="chart"></div>
                      
                        <div class="info">This Year SV (<?php echo $query8['total_pv'];?> )</div>
                    </div>
                    
                    <div class="state-graph">
                        <div id="balance1" class="chart"></div>
                        <div class="info">This Month SV (<?php echo $query7['total_pv'];?> )</div>
                    </div>
                    <div class="state-graph">
                        <div id="item-sold" class="chart"></div>
                        <div class="info">This Week SV (<?php echo $query6['total_pv'];?> )</div>
                    </div>
                    
                     <div class="state-graph">
                        <div id="item-sold1" class="chart"></div>
                        <div class="info">Today SV (<?php  echo $query5['total_pv'];?> )</div>
                    </div>
                </div>-->

            <?php } ?>
            </div>