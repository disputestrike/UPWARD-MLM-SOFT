<?php
	include("../lib/config.php");
	$_SESSION['pan_number']=$_POST['pan_number'];
	//check we have username post var
	if(isset($_POST["pan_number"]))
	{
	//check if its an ajax request, exit if not
	if(!isset($_SERVER['HTTP_X_REQUESTED_WITH']) AND strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
	die();
	}   
	//try connect to db
	//trim and lowercase username
	$username =  strtolower(trim($_POST["pan_number"])); 
	//sanitize username
	$username = filter_var($username, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW|FILTER_FLAG_STRIP_HIGH);
	//check username in db
	$results = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE id_no='$username' and id_no!='' and user_id!='".$_SESSION['userpanel_user_id']."'");
	//return total count
	$username_exist = mysqli_num_rows($results); //total records
	//if value is more than 0, username is not available
	if($username_exist) {
	echo "<font color='#FF0000'><strong>"."  Pan Number Already Exists !"."</strong></font>";
	}else{
	echo "<font color='#FF0000'><strong>"."  Pan Number Available"."</strong></font>";
	}
	//close db connection
	}
?>