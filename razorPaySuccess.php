<?php
//require('database.php');
require_once('lib/config.php');
include('Razorpay.php');

use Razorpay\Api\Api;
$api = new Api(KEY, API_SECRET); //enter your test key credentials here
$payment = $api->payment->fetch($_REQUEST['razorpay_payment_id']); //post variable in index.php checkout.js
$text =  json_encode($payment->toArray());

$contact_number =  $payment->contact;
$contact_email  = $payment->email;
$currency       = $payment->currency;
$totalAmount    = $_POST["totalAmount"];
$payment_method = $payment->method;
$razor_payment_id = $payment->id;
$created_date     = date('Y-m-d',$payment->created_at);


$product_id=$_POST['product_id'];
$product_name=$_POST['product_name'];
$product_quantity=$_POST['product_quantity'];
$currencyCode=$_POST['currencyCode'];

$first_name=$_POST['first_name'];
$last_name=$_POST['last_name'];
$contact=$_POST['contact'];
$email=$_POST['email'];
$state=$_POST['state'];
$country=$_POST['country'];
$address_1=$_POST['address_1'];
$address_2=$_POST['address_2'];
$city=$_POST['city'];
$pincode=$_POST['pincode'];
$duration=$_POST['duration'];
$license=$_POST['license'];

 // print_r($_POST);

   $insert_query = "INSERT INTO payments(first_name, last_name, email, contact, city, state, country, address_1, address_2, pincode, product_id, product_name, product_quantity, duration, license, currency, payment_id, amount, contact_number, contact_email, created_date) 

  VALUES ('".$first_name."', '".$last_name."', '".$email."', '".$contact."','".$city."', '".$state."', '".$country."','".$address_1."','".$address_2."', '".$pincode."',  '".$product_id."','".$product_name."','".$product_quantity."', '".$duration."','".$license."','".$currency."', '".$razor_payment_id."','".$totalAmount."','".$contact_number."','".$contact_email."','".$created_date."')";

  if (mysqli_query($obj, $insert_query)) {
   
    echo "New record created successfully";
    $i++;
    
  } else {
    echo "Error: " . $sql . "" . mysqli_error($conn);
 }

 /**create a database with table name payments which include the following columns

 1.user_id
 2.product_id
 3.payment_id
 4.amount
 5.contact_number
 6.contact_email
 7.created_date

 **/
?>