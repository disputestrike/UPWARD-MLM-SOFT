<?php
	include("../lib/config.php");

	//check we have username post var
	if(isset($_POST["number"]))
	{
	//check if its an ajax request, exit if not
	if(!isset($_SERVER['HTTP_X_REQUESTED_WITH']) AND strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
	die();
	}   
	//try connect to db
	//trim and lowercase username
	$phone =  strtolower(trim($_POST["number"])); 
	//sanitize username
	$phone = filter_var($phone, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW|FILTER_FLAG_STRIP_HIGH);
	//check username in db
	$results = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE telephone='$phone'");
	//return total count
	$username_exist = mysqli_num_rows($results); //total records
	//if value is more than 0, username is not available
	if($username_exist) {
	    echo "1";
//	echo "<font color='#FF0000'><strong>"."You can not use this PAN Number"."</strong></font>";
	}else{
	     echo "0";
//	echo "<font color='#009999'><strong>"."You can use this PAN Number"."</strong></font>";
	}
	//close db connection
	}
?>