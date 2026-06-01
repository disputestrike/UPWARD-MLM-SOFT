<?php
ob_start();
include("../lib/config.php");
$userid=$_GET['id'];

    $start=date('Y-m-d');

    $ref=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where user_id='$userid'"));
if($ref['user_rank_name']=='Affiliate' && $userid!='') {

  mysqli_query($GLOBALS["___mysqli_ston"], "update user_registration set designation='Free User',user_rank_name='Free User',activation_date='',repurchase_status='0', next_repurchase_date='',capping_slab='',user_plan='',self_purchase='0',direct_bv_ds='' where user_id='".$ref['user_id']."'");

$l= 1;

 mysqli_query($GLOBALS["___mysqli_ston"], "DELETE FROM `manage_bv_history` WHERE downline_id='".$ref['user_id']."'");

}

header("location:update-list.php?msg=User Activated Successfully!");
?>