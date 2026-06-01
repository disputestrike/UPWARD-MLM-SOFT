<?php
include('../lib/config.php');
$code = $_POST['code'];

$code=mysqli_fetch_array(mysqli_query($GLOBALS["___mysqli_ston"], "select * from discount_codes where code='$code'"));

if($code['id'] != ''){
    echo $code['amount'];
}else{
    echo "Invalid Discount Code !";
}