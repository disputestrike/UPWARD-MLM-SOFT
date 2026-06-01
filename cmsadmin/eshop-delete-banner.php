<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"],"delete from banner where id='".$_GET['id']."'");
header("location:eshop-banner.php?msg=Deleted Successfully!");
?>