<?php

ob_start();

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

   /*$pr_tot= mysqli_num_rows(mysqli_query($GLOBALS['___mysqli_ston'],"select * from product_shipping_billing_address WHERE invoiceno='".$_GET['am_id']."' "));
   if($pr_tot>0){*/






if(($_GET['am_id']!='') && ($_GET['status']!=''))

{
  mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE product_shipping_billing_address SET product_size='".$_GET['status']."' WHERE invoiceno='".$_GET['am_id']."'");

  mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE amount_detail SET delst='".$_GET['status']."',status='1' WHERE am_id='".$_GET['am_id']."'");
//   $pr_tot= mysqli_fetch_array(mysqli_query($GLOBALS['___mysqli_ston'],"select * from poc_product WHERE product_id='".$_GET['p_id']."' and puc='".$_GET['puc']."' "));
//   $product_remain=$pr_tot['qty']-$_GET['qty'];

 // mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE poc_product SET qty='".$product_remain."' WHERE product_id='".$_GET['p_id']."' and puc='".$_GET['puc']."' ");

header("location:deliver-manage-orders.php?msg=Status Updated!");

  }
/*}else {
  header("location:processed-manage-orders.php");
  
}*/
?>

