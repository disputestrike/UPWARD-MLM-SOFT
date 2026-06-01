<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from eshop_size where id='".$_GET['id']."'");
header("location:eshop-manage-size.php?msg=Size Deleted Successfully!");
?>