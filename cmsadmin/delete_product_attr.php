<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS['___mysqli_ston'],"delete from manage_product_attribute where ID='".$_GET['id']."'");
header("location:manage-attribute.php?msg=Attribute Deleted Successfully!");
?>