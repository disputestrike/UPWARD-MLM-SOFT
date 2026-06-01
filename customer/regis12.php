<?php
	include("../lib/config.php");

	//check we have username post var
	if(isset($_POST["user_id"]))
	{
	//check if its an ajax request, exit if not

	//try connect to db
	//trim and lowercase username
	$pan =  strtolower(trim($_POST["user_id"])); 
	//sanitize username
	$puc = filter_var($puc, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW|FILTER_FLAG_STRIP_HIGH);
	//check username in db

	$results = mysqli_num_rows(mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM poc_product WHERE puc='$pan' and qty>0 "));
	//return total count
	

	echo $results;
	
	//close db connection
	}
?>