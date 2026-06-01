<?php
ob_start();
include("../lib/config.php");
  
$username=$_GET['Ref'];

$query=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from user_registration where (user_status='0' && admin_status='0') && (email = '$username' || username='$username' || user_id='$username')"));
$_SESSION['Ref_Name']=$query['username'];
$_SESSION['Ref_id']=$query['user_id'];
$_SESSION['fullname']=$query['first_name'].' '.$query['last_name'];
?>
<script type="text/javascript">
 window.location.href='../index.php';
</script>	