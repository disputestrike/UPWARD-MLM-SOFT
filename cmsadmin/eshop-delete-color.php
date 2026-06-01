<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from eshop_color where id='".$_GET['id']."'");
header("location:eshop-manage-color.php?msg=Color Deleted Successfully!");
?>