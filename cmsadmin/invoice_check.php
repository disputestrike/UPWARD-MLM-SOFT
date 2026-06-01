<?php
	include("../lib/config.php");

	if(isset($_POST["invoice"]))
	{

	if(!isset($_SERVER['HTTP_X_REQUESTED_WITH']) AND strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
	die();
	}   
	
	$invoice =  strtolower(trim($_POST["invoice"])); 

	$invoice = filter_var($invoice, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW|FILTER_FLAG_STRIP_HIGH);

	$results = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM amount_detail WHERE invoice_no='$invoice' and delst=0");

    $user_details= mysqli_fetch_array($results);
//	$name=$user_details['puc'];

	$username_exist = mysqli_num_rows($results); 

	if($username_exist) {
	echo "<font color='#009999'><strong>"." Invoice Number is Available"."</strong></font>";

	}else{
	echo "<font color='#FF0000'><strong>"." Invoice Number Not Available"."</strong></font>";
	}

	}
?>