<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from achievers where id='".$_GET['id']."'");
header("location:manage_achievers.php?msg=Achievers Deleted Successfully!");
?>