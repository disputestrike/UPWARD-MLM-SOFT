<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from eshop_brands where id='".$_GET['id']."'");
header("location:eshop-manage-brands.php?msg=Brand Deleted Successfully!");
?>