<?php
include("../lib/config.php");
$ids=$_GET['id'];
//echo $ids; die;
if($ids!='')
{
    mysqli_query($GLOBALS["___mysqli_ston"], "delete from fund_request where id='$ids'");
  
           header("location:user-cancel-fund-request-report.php?msg=Fund request deleted successfully");
  		exit;


}	
?>