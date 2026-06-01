<?php
ob_start();
include("../lib/config.php");
$id=mysqli_real_escape_string($GLOBALS["___mysqli_ston"],$_GET['id']);
$puc=mysqli_real_escape_string($GLOBALS["___mysqli_ston"],$_GET['puc']);

$q1=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM poc_product WHERE id='".$id."' AND puc='".$puc."'"));

$product_id=$q1['product_id'];
$qty=$q1['qty'];
$type=$q1['type'];

$q2=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM products WHERE product_id='".$product_id."'"));

$product_name=$q2['product_name'];
// $check="INSERT INTO delrecord(product_id,product_name,puc_id,puc_product_qty,type) VALUES('".$product_id."','".$product_name."','".$puc."','".$qty."','".$type."')";echo $check;die;
$q3=mysqli_query($GLOBALS["___mysqli_ston"],"INSERT INTO delrecord(product_id,product_name,puc_id,puc_product_qty,type) VALUES('".$product_id."','".$product_name."','".$puc."','".$qty."','".$type."')");

if ($q3) {
	

mysqli_query($GLOBALS["___mysqli_ston"], "delete from poc_product where id='".$id."' AND puc='".$puc."'");
header("location:all_product_list.php?puc=$puc&msg=Products Deleted Successfully!");
}
else
{
  exit("SOmething Goes Wrong");
}


?>