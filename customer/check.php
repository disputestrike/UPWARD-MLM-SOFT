<?php
include("../lib/config.php");

function commission_level($user1,$invoice_no)
{
 $user_id=$user1;
$date=date('Y-m-d');
$urls="http://".$_SERVER["SERVER_NAME"].$_SERVER["REQUEST_URI"];
$invoice_no=$invoice_no;

$l= 1;

  $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$user1'");
        while($upline=mysqli_fetch_array($upliners))
        {
        $income_id=$upline['income_id'];
        $position=$upline['leg'];
         
        mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$l','10000','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','10000')");
        $l++;
        }

  
  
    
  


}
//insert commission in user ewallet by fetching from level income table code start here
$rd=mysqli_query($GLOBALS["___mysqli_ston"],"select * from user_registration where id>16");
while($rds=mysqli_fetch_array($rd))
{
$total_dp=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select Sum(pp) as totldp from amount_detail where user_id='".$rds['user_id']."'"));

if($total_dp['totldp']>=10000){
$userid=$rds['user_id'];
 $invoice_no = rand(100000000000000,99999999999999999);
  commission_level($userid,$invoice_no);
$qur = mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Affiliate',designation='Associate' where user_id='".$rds['user_id']."'");

}
}

?>