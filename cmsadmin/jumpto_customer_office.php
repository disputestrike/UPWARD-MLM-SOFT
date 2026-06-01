<?php 
include("../lib/config.php");
$uid=$_GET['id'];
$_SESSION['customerr_id']=$uid;
  $_SESSION['login_time'] = time();
// $_SESSION['usertype']='Distributor';
// $_SESSION['SD_User_Name']=$result['username'];
                                        


header("location:../customer/index.php");
exit();
?>