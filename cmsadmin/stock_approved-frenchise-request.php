<?php
include("../lib/config.php");
// manage secure login of user account
if(!isset($_SESSION['token_id'])){
  header("Location:login.php");
}
else if(isset($_SESSION['token_id'])){
  if($_SESSION['token_id'] != md5($_SESSION['user_id'])){
    header("Location:login.php");
  }
  
  else{
  
    $condition = " where user_id ='".$_SESSION['user_id']."'";
    $args_user = $mxDb->get_information('admin', '*', $condition,true, 'assoc');
  }
}
// store random no for security
$_SESSION['rand'] = mt_rand(1111111,9999999); 

$invoice_no = $_GET['invoice_no'];
$uid = $_GET['user_id'];
$date=date("Y-m-d");
if($_GET['status']==1){
//  $data=mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM `request_purchase_detail` where (invoice_no='".$invoice_no."' and user_id='".$_GET['user_id']."' and status=0)");
//  while($datarow = mysqli_fetch_array($data)){
//     mysqli_query($GLOBALS["___mysqli_ston"],"update `eshop_products` set qty=qty- '".$datarow['quantity']."' where product_id='".$datarow['product_id']."'");  

//         mysqli_query($GLOBALS["___mysqli_ston"],"insert into `stock_point_product_quantity_historty` set product_id='".$datarow['p_id']."',qty='".$datarow['quantity']."',invoive_no='".$datarow['invoice_no']."',puc='".$datarow['user_id']."',puc_type='1',date='$date'");
// }

mysqli_query($GLOBALS["___mysqli_ston"],"update `request_amount_detail` set status=1 where invoice_no='".$invoice_no."' and puc='".$uid."'");
}
if($_GET['status']==2){

mysqli_query($GLOBALS["___mysqli_ston"],"update `request_purchase_detail` set status=2 where invoice_no='".$invoice_no."'");
mysqli_query($GLOBALS["___mysqli_ston"],"update `request_amount_detail` set status=2 where invoice_no='".$invoice_no."' and puc='".$uid."'");
}
header("Location:master_requested-product.php");
?>