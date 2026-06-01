<?php
ob_start();
include("../lib/config.php");
 

$id=$_GET['id'];

$status=$_GET['status'];
if ($id!='' && $status!='') {

mysqli_query($GLOBALS['___mysqli_ston'],"update lifejacket_subscription set delivery_status='$status' where id='$id'");
header("location:member-package-reports.php?msg=Package Delivered !");

}
?>