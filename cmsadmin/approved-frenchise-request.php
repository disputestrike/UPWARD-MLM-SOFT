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

if($_GET['status']==1){

  $data=mysqli_query($GLOBALS["___mysqli_ston"],"SELECT * FROM `request_purchase_detail` where (invoice_no='".$invoice_no."' and user_id='".$_GET['user_id']."' and status=0)");
  while($datarow = mysqli_fetch_array($data)){
    
    $poc_product = mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"],"SELECT product_id FROM `poc_product` where puc='".$datarow['user_id']."' and product_id='".$datarow['p_id']."'"));
    
    if($datarow['p_id']==$poc_product['product_id']){
       mysqli_query($GLOBALS["___mysqli_ston"],"update `poc_product` set qty=qty+ '".$datarow['quantity']."' where product_id='".$poc_product['product_id']."' and puc='".$datarow['user_id']."'");  
    }else{
      
       mysqli_query($GLOBALS["___mysqli_ston"],"insert into `poc_product` set product_id='".$datarow['p_id']."',qty='".$datarow['quantity']."',price='".$datarow['price']."',puc='".$datarow['user_id']."',type='Fresh'");  
    }

      //mysqli_query($GLOBALS["___mysqli_ston"],"update `eshop_products` set qty=qty- '".$datarow['quantity']."' where product_id='".$poc_product['product_id']."'");  
    }

   mysqli_query($GLOBALS["___mysqli_ston"],"update `request_amount_detail` set status=1 where invoice_no='".$invoice_no."' and puc='".$uid."'"); 
   header("Location:requested-product.php");
   exit();
}
elseif($_GET['status']==2){
   mysqli_query($GLOBALS["___mysqli_ston"],"update `request_amount_detail` set status=2 where invoice_no='".$invoice_no."' and puc='".$uid."'"); 
   header("Location:requested-product.php");
   exit();
}else{
   header("Location:requested-product.php");
   exit(); 
}


//header("Location:requested-product.php");
?>