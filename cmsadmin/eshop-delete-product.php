<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from eshop_products where product_id='".$_GET['id']."'");
mysqli_query($GLOBALS["___mysqli_ston"], "delete from eshop_products_filter_cat where productid='".$_GET['id']."'");

header("location:eshop-manage-product.php?msg=Product Deleted Successfully!");
?>