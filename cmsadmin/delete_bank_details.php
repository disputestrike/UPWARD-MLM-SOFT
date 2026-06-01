<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from admin_bank where id='".$_GET['id']."'");
header("location:manage-bank-details.php?msg=Bank Details Deleted Successfully!");
?>