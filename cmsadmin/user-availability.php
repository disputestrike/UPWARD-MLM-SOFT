<?php
	include("../lib/config.php");
	$_SESSION['username']=$_POST['username'];
	//check we have username post var
	if(isset($_POST["username"]))
	{
	//check if its an ajax request, exit if not
	if(!isset($_SERVER['HTTP_X_REQUESTED_WITH']) AND strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
	die();
	}   
	//try connect to db
	//trim and lowercase username
	$username =  strtolower(trim($_POST["username"])); 
	//sanitize username
	$username = filter_var($username, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW|FILTER_FLAG_STRIP_HIGH);
	//check username in db
	$results = mysqli_query($GLOBALS["___mysqli_ston"], "SELECT * FROM user_registration WHERE (username='$username' || user_id='$username') and user_rank_name!='Free User'");

	// if($results['first_buy_status']==1){
	// 	$status=$results['user_rank_name'];
	// }else{
	// 	$status=$results['user_rank_name'];
	// }
$user_details= mysqli_fetch_array($results);
	$status=$user_details['user_rank_name'];
	$name=$user_details['first_name']." ".$user_details['last_name'];
	//return total count
	$username_exist = mysqli_num_rows($results); //total records
	//if value is more than 0, username is not available
	if($username_exist) {
	echo "<font color='#009999'><strong>"."  Username is "."".$name."</strong></font>";
	echo "<font color='#009999'><strong>[".$status."]</strong></font>";

	}else{
	echo "<font color='#FF0000'><strong>"."  User Not Found or User is inactive!"."</strong></font>";
	}
	//close db connection
	}
?>