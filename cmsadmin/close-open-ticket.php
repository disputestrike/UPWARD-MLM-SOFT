<?php
ob_start();
include("../lib/config.php");
$nex=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'], "SELECT user_id FROM ticket WHERE ticket_no='".$_GET['id']."'"));
$hex=mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'], "SELECT telephone,email FROM user_registration WHERE user_id='".$nex['user_id']."'"));
mysqli_query($GLOBALS['___mysqli_ston'], "update tickets set status='1' where ticket_no='".$_GET['id']."'");

header("location:close-ticket-manage.php?msg=Ticket Closed Successfully!");
?>