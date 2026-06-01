<?php
ob_start();
include("../lib/config.php");

$id=$_GET['id'];
$status=$_GET['status'];

if($id!='' && $status!=''){
    mysqli_query($GLOBALS["___mysqli_ston"], "update eshop_products set status='$status' where product_id='$id'");

    header("location:eshop-manage-product.php?msg=Product Status Upadated Successfully!");
}
?>