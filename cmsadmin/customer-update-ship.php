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


if(($_GET['am_id']!='') && ($_GET['status']!=''))

{
  mysqli_query($GLOBALS['___mysqli_ston'],"UPDATE customer_amount_detail SET delst='".$_GET['status']."' WHERE am_id='".$_GET['am_id']."'");

header("location:customer-new-manage-order.php?msg=Status Updated!");

  }

?>

