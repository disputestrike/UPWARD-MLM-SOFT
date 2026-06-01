<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"],"delete from discount_codes where id='".$_GET['id']."'");
header("location:discount-codes.php?msg=Deleted Successfully!");
?>