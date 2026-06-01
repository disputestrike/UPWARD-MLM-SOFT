<?php 
include("../lib/config.php");
$uid=$_GET['id'];
$_SESSION['userpanel_user_id']=$uid;
$_SESSION['login_time'] = time();
// $_SESSION['usertype']='Distributor';
// $_SESSION['SD_User_Name']=$result['username'];
                                        
header("location:../dashboard/index.php");
exit();
?>