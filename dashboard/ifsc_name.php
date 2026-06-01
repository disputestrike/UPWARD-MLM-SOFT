<?php
	include("../lib/config.php");



	//check we have username post var

	if(isset($_POST["ifsc_name"]))

	{


	$sponsorid =  strtolower(trim($_POST["ifsc_name"])); 

	//sanitize username

	$sponsorid = filter_var($sponsorid, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW|FILTER_FLAG_STRIP_HIGH);

	//check username in db

	$results = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM bank_datails WHERE ifsc='$sponsorid'");

	//return total count

	$username_exist = mysqli_fetch_array($results); //total records

	if ($username_exist!='') {
		echo json_encode($username_exist);
	}else{
		echo "0";
	}

    
	

	

	//close db connection

	}

	

	
	

	 //total records

	
	
	// print_r($username_exist);die;
	// $row_ref=mysql_fetch_assoc($results);
?>