<?php
include("lib/config.php");
$date=date('Y-m-d');


$resdt=mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM `manage_bv_history_pending` where status='0'");
while($resdt1=mysqli_fetch_array($resdt))
{
    if (strtotime($resdt1['active_date'])<=strtotime($date))
    {
        $user_id=$resdt1['downline_id'];
        $bv=$resdt1['pair'];
        $active_date=$resdt1['active_date'];
        $invoice_no=rand(100000,999999);
        $id=$resdt1['id'];
        $date=date('Y-m-d');
        $l=1;
        $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$user_id'");
        while($upline=mysqli_fetch_array($upliners))
        {
            $income_id=$upline['income_id'];
            $position=$upline['leg'];
            
             $six_chk=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT payment_date FROM amount_detail WHERE user_id='".$income_id."' ORDER BY id ASC LIMIT 1"));
        
          $six_date=($six_chk['payment_date']=='')?date('Y-m-d'):$six_chk['payment_date'];
          //if (strtotime(date('Y-m-d'))<=strtotime('+180 days'.$six_date))
         // {
             mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$l','$bv','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv')");
         // }
        //  else
         // {
         //    mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_expire values(NULL,'$income_id','$user_id','$l','10000','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','10000')");
         // }
           // mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$l','10000','$position','Package Purchase Amount','$active_date',CURRENT_TIMESTAMP,'0','10000')");
            $l++;
        }
        mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_pending set status='1' where id='$id'");    
    }	
}
echo "closing Done";
?>