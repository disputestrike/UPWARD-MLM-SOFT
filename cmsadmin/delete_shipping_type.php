<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from shipping_type where id='".$_GET['id']."'");
header("location:shipping_type.php?msg=Shipping Type Deleted Successfully!");
?>