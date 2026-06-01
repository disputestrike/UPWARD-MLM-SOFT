<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS['___mysqli_ston'],"update tickets set status='1' where ticket_no='".$_GET['id']."'");
header("location:view_raise_ticket_report.php?msg=Ticket Closed Successfully!");
?>