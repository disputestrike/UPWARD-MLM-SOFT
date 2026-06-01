<?php
ob_start();
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  
  else{
  
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 
$id=$_GET['id'];
$User=$_GET['user'];
$status=$_GET['status'];
$issue_date=date("Y-m-d");


if ($status=='1') {
	$user_id=$User;
$date=date('Y-m-d');


$l=1;
 $find_bv=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM manage_bv_history_pending WHERE id='$id'"));
 $bv=$find_bv['pair'];
  $upliners=mysqli_query($GLOBALS["___mysqli_ston"], "select * from level_income_binary where down_id='$user_id'");
        while($upline=mysqli_fetch_array($upliners))
        {
        $income_id=$upline['income_id'];
        $position=$upline['leg'];
        
        $six_chk=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT payment_date FROM amount_detail WHERE user_id='".$income_id."' ORDER BY id ASC LIMIT 1"));
        
          $six_date=($six_chk['payment_date']=='')?date('Y-m-d'):$six_chk['payment_date'];
        //  if (strtotime(date('Y-m-d'))<=strtotime('+180 days'.$six_date))
         // {
             mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$l','$bv','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','$bv')");
        //  }
        //  else
        //  {
           //  mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history_expire values(NULL,'$income_id','$user_id','$l','10000','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','10000')");
         // }

         
       // mysqli_query($GLOBALS["___mysqli_ston"], "insert into manage_bv_history values(NULL,'$income_id','$user_id','$l','10000','$position','Package Purchase Amount','$date',CURRENT_TIMESTAMP,'0','10000')");
        $l++;
        }
mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_pending set status='1' where id='$id'");
header("location:pending-shopping-list.php?msg=Updated Successfully!");
exit;
}
if($status=='2') {
mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set user_rank_name='Free User',designation='Free User' where user_id='$User'");
mysqli_query($GLOBALS["___mysqli_ston"], "update manage_bv_history_pending set status='2' where id='$id'");
header("location:pending-shopping-list.php?msg=Updated Successfully!");
exit;
}

?>