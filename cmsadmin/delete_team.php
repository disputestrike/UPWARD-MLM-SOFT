<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from core_team where id='".$_GET['id']."'");
header("location:manage_core_team.php?msg= Deleted Successfully!");
?>