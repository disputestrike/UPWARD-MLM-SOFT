<?php
ob_start();
include("lib/config.php");
$user_id=$_SESSION['customerr_id'];
mysqli_query($GLOBALS["___mysqli_ston"], "update guest_registration set last_login_date=NOW(),current_login_status='Logout' where user_id='$user_id'");
unset($_SESSION['customerr_id']);
unset($_SESSION['customer_name']);
unset($_SESSION['fullname']);
unset($_SESSION['User_Type']);
unset($_SESSION['cart_eshop_products']);
session_destroy();
header("location:dashboard/login.php?msg=You are logged out!");
?>