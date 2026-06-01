<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "update credit_debit set status='1' where id='".$_GET['id']."'");
header("location:leps-income-reports.php?msg=Updated Successfully!");
?>