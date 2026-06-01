<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS['___mysqli_ston'],"delete from Manage_Size where ID='".$_GET['id']."'");
header("location:manage-size.php?msg=Size Deleted Successfully!");
?>