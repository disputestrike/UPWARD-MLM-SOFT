<?php
ob_start();
include("../lib/config.php");
mysqli_query($GLOBALS["___mysqli_ston"],"delete from eshop_categories where category_id='".$_GET['id']."'");
mysqli_query($GLOBALS["___mysqli_ston"],"delete from eshop_categories where parent_cat='".$_GET['id']."'");
mysqli_query($GLOBALS["___mysqli_ston"],"delete from products where category='".$_GET['id']."'");
mysqli_query($GLOBALS["___mysqli_ston"],"delete from products where sub_category='".$_GET['id']."'");
if($_GET['type'] == '0'){
    mysqli_query($GLOBALS["___mysqli_ston"], "delete from parent_sub_cat where parent_id='".$_GET['id']."'");
}else{
    mysqli_query($GLOBALS["___mysqli_ston"], "delete from parent_sub_cat where sub_id='".$_GET['id']."'");
    
}
header("location:eshop-manage-category.php?msg=Category Deleted Successfully!");
?>