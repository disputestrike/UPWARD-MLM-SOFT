<?php
ob_start();
include("../lib/config.php");
 mysqli_query($GLOBALS["___mysqli_ston"], "delete from status_maintenance where id='".$_GET['id']."'");
// mysqli_query($GLOBALS["___mysqli_ston"], "UPDATE products SET status='".$_GET['status']."' WHERE product_id='".$_GET['id']."'");
header("location:manage-package.php?msg=Delete Package Successfully!");
?>