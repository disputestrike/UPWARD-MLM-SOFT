<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS['___mysqli_ston'],"delete from manage_color where ID='".$_GET['id']."'");
header("location:manage-color.php?msg=Color Deleted Successfully!");
?>